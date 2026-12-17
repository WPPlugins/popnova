<?php
namespace BApopUp\Modules\Providers;

if (!defined('ABSPATH')) exit;

/**
 * Mailchimp Marketing API 3.0 – audiences, contacts added with PUT /lists/{id}/members/{hash}.
 */
class Mailchimp extends Provider {
    public function id() {
        return 'mailchimp';
    }

    public function label() {
        return 'Mailchimp';
    }

    public function key_help() {
        return __('Mailchimp › Profil › Extras › Clés API › Créer une clé. Elle se termine par le serveur de votre compte, par exemple « -us21 ».', 'popnova');
    }

    /** The key ends with the account's data center ("…-us21"), which is the API host. */
    private function base($key) {
        if (!preg_match('/-([a-z]{2,4}[0-9]{1,3})$/', trim($key), $m)) {
            return new \WP_Error('bapopup_key', __('Clé Mailchimp invalide : elle doit se terminer par le serveur du compte, par exemple « -us21 ».', 'popnova'));
        }
        return 'https://' . $m[1] . '.api.mailchimp.com/3.0';
    }

    private function headers($key) {
        return ['Authorization' => 'Basic ' . base64_encode('bapopup:' . trim($key))]; // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- HTTP Basic authentication.
    }

    public function lists($key) {
        $base = $this->base($key);
        if (is_wp_error($base)) return $base;

        $data = $this->request('GET', $base . '/lists?count=200&fields=lists.id,lists.name', $this->headers($key));
        if (is_wp_error($data)) return $data;

        $lists = [];
        foreach ((array) ($data['lists'] ?? []) as $list) {
            if (!empty($list['id'])) {
                $lists[sanitize_key($list['id'])] = sanitize_text_field($list['name'] ?? $list['id']);
            }
        }
        return $lists;
    }

    public function subscribe($key, $list_id, $email, $name, array $options = []) {
        $base = $this->base($key);
        if (is_wp_error($base)) return $base;

        $url  = $base . '/lists/' . rawurlencode($list_id) . '/members/' . md5(strtolower($email));
        $body = [
            'email_address' => $email,
            // Double opt-in: Mailchimp sends a confirmation email before the contact is subscribed.
            'status_if_new' => !empty($options['double_optin']) ? 'pending' : 'subscribed',
        ];

        // Merge fields: FNAME for the first name, then the form's extra fields (merge tags are upper case).
        $first = $name !== '' ? ['FNAME' => $name] : [];
        $extra = [];
        foreach ((array) ($options['fields'] ?? []) as $tag => $value) {
            $extra[strtoupper(substr($tag, 0, 10))] = $value;
        }

        // An audience without one of these fields refuses the request: then without the extra fields, then without any.
        return $this->send_with_fallback(function ($merge) use ($url, $key, $body) {
            if ($merge) $body['merge_fields'] = $merge;
            return $this->request('PUT', $url, $this->headers($key), $body);
        }, [array_merge($first, $extra), $first, []]);
    }
}
