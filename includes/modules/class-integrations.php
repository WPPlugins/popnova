<?php
namespace BApopUp\Modules;

use BApopUp\Modules\Providers\Brevo;
use BApopUp\Modules\Providers\MailerLite;
use BApopUp\Modules\Providers\Mailchimp;
use BApopUp\Modules\Providers\Provider;

if (!defined('ABSPATH')) exit;

/**
 * Email services: connected accounts, destination list of each popup, sending of the subscribers and retries.
 *
 * Storage (not autoloaded):
 *  - bapopup_pro_integrations  provider => ['key' => API key, 'lists' => [id => name], 'double_optin' => bool, 'connected_at' => time]
 *  - bapopup_pro_default_list  "provider:list_id" used by the forms set to "default list"
 */
class Integrations {
    const OPTION       = 'bapopup_pro_integrations';
    const DEFAULT_LIST = 'bapopup_pro_default_list';
    const RETRY_HOOK   = 'bapopup_pro_retry_sync';
    const MAX_ATTEMPTS = 3;

    /** @var Provider[] */
    private static $providers = null;

    public static function init() {
        add_action('bapopup_pro_subscribed', [self::class, 'on_subscribed'], 10, 4);
        add_action(self::RETRY_HOOK, [self::class, 'retry']);
    }

    /** @return Provider[] provider ID => provider */
    public static function providers() {
        if (self::$providers === null) {
            self::$providers = [];
            foreach ([new Mailchimp(), new Brevo(), new MailerLite()] as $p) {
                self::$providers[$p->id()] = $p;
            }
        }
        return self::$providers;
    }

    public static function provider($id) {
        $all = self::providers();
        return $all[$id] ?? null;
    }

    public static function accounts() {
        $saved = get_option(self::OPTION, []);
        return is_array($saved) ? $saved : [];
    }

    public static function account($provider) {
        $accounts = self::accounts();
        return isset($accounts[$provider]['key']) ? $accounts[$provider] : null;
    }

    /**
     * Checks the key with the service and saves it with the account's lists.
     *
     * @return int|\WP_Error Number of lists found.
     */
    public static function connect($provider, $key) {
        $p = self::provider($provider);
        if (!$p) return new \WP_Error('bapopup_provider', __('Service inconnu.', 'popnova'));
        $key = trim((string) $key);
        if ($key === '') return new \WP_Error('bapopup_key', __('Collez la clé API du service.', 'popnova'));

        $lists = $p->lists($key);
        if (is_wp_error($lists)) return $lists;

        $accounts = self::accounts();
        $accounts[$provider] = [
            'key'          => $key,
            'lists'        => $lists,
            'double_optin' => !empty($accounts[$provider]['double_optin']),
            'connected_at' => time(),
        ];
        update_option(self::OPTION, $accounts, false);

        // First connected list: becomes the default destination.
        if (!get_option(self::DEFAULT_LIST) && $lists) {
            update_option(self::DEFAULT_LIST, $provider . ':' . array_key_first($lists), false);
        }
        return count($lists);
    }

    /** @return int|\WP_Error */
    public static function refresh($provider) {
        $account = self::account($provider);
        if (!$account) return new \WP_Error('bapopup_provider', __('Ce service n’est pas connecté.', 'popnova'));
        return self::connect($provider, $account['key']);
    }

    public static function disconnect($provider) {
        $accounts = self::accounts();
        unset($accounts[$provider]);
        update_option(self::OPTION, $accounts, false);
        if (strpos((string) get_option(self::DEFAULT_LIST), $provider . ':') === 0) {
            update_option(self::DEFAULT_LIST, '', false);
        }
    }

    public static function set_option($provider, $key, $value) {
        $accounts = self::accounts();
        if (isset($accounts[$provider])) {
            $accounts[$provider][$key] = $value;
            update_option(self::OPTION, $accounts, false);
        }
    }

    /** Lists of every connected account: "provider:id" => "Service · List name". */
    public static function all_lists() {
        $out = [];
        foreach (self::accounts() as $provider => $account) {
            $p = self::provider($provider);
            if (!$p) continue;
            foreach ((array) ($account['lists'] ?? []) as $id => $name) {
                $out[$provider . ':' . $id] = $p->label() . ' · ' . $name;
            }
        }
        return $out;
    }

    /** "provider:id" → [provider, id], or null when it does not point to a connected account. */
    public static function parse_target($target) {
        if (!is_string($target) || strpos($target, ':') === false) return null;
        list($provider, $list) = explode(':', $target, 2);
        if (!self::account($provider) || $list === '') return null;
        return [$provider, $list];
    }

    /** Destination of a popup's form: its own list, the default list, or none. */
    public static function target_for_form(array $form) {
        $choice = (string) ($form['list'] ?? '');
        if ($choice === 'none') return null;
        return self::parse_target($choice !== '' ? $choice : (string) get_option(self::DEFAULT_LIST));
    }

    /* ------------------------------------------------------------------ */
    /*  Sending                                                            */
    /* ------------------------------------------------------------------ */

    public static function on_subscribed($id, $data, $popup_id, $form) {
        $target = self::target_for_form(is_array($form) ? $form : []);
        if (!$target) {
            Subscribers::set_sync($id, '', '', 'none', '', 0);
            return;
        }
        self::send($id, $target[0], $target[1], 1);
    }

    /**
     * Sends a subscriber to a list; on failure, tries again later (up to MAX_ATTEMPTS).
     *
     * @return true|\WP_Error
     */
    public static function send($id, $provider, $list_id, $attempt) {
        $row     = Subscribers::get($id);
        $account = self::account($provider);
        $p       = self::provider($provider);
        if (!$row || !$account || !$p) {
            return new \WP_Error('bapopup_provider', __('Service non connecté.', 'popnova'));
        }

        // Extra form fields that have a field name in the email service.
        $fields = [];
        foreach (Subscribers::fields($row) as $f) {
            if (!empty($f['tag']) && isset($f['value']) && $f['value'] !== '') {
                $fields[$f['tag']] = (string) $f['value'];
            }
        }
        $options = ['double_optin' => !empty($account['double_optin']), 'fields' => $fields];
        $result  = $p->subscribe($account['key'], $list_id, $row['email'], $row['name'], $options);

        if (is_wp_error($result)) {
            Subscribers::set_sync($id, $provider, $list_id, 'failed', $result->get_error_message(), $attempt);
            if ($attempt < self::MAX_ATTEMPTS && !wp_next_scheduled(self::RETRY_HOOK, [(int) $id])) {
                wp_schedule_single_event(time() + 10 * MINUTE_IN_SECONDS * $attempt, self::RETRY_HOOK, [(int) $id]);
            }
            return $result;
        }

        Subscribers::set_sync($id, $provider, $list_id, 'sent', '', $attempt);
        /** Fires after a subscriber was added to an email service list. */
        do_action('bapopup_pro_synced', (int) $id, $provider, $list_id);
        return true;
    }

    /** Scheduled retry of a subscriber whose sending failed. */
    public static function retry($id) {
        $row = Subscribers::get($id);
        if (!$row || $row['sync_status'] !== 'failed' || !$row['provider'] || (int) $row['sync_attempts'] >= self::MAX_ATTEMPTS) {
            return;
        }
        self::send($id, $row['provider'], $row['list_id'], (int) $row['sync_attempts'] + 1);
    }

    /** Masked key for display: only its last 4 characters. */
    public static function masked_key($key) {
        $key = (string) $key;
        return str_repeat('•', 8) . substr($key, -4);
    }
}
