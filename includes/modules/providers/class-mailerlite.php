<?php
namespace BApopUp\Modules\Providers;

if (!defined('ABSPATH')) exit;

/**
 * MailerLite (current API, connect.mailerlite.com) – groups, subscribers added or updated with POST /subscribers.
 */
class MailerLite extends Provider {
    const BASE = 'https://connect.mailerlite.com/api';

    public function id() {
        return 'mailerlite';
    }

    public function label() {
        return 'MailerLite';
    }

    public function key_help() {
        return __('MailerLite › Intégrations › API › Générer un nouveau jeton. Les anciens comptes « MailerLite Classic » ne sont pas pris en charge.', 'popnova');
    }

    private function headers($key) {
        return ['Authorization' => 'Bearer ' . trim($key)];
    }

    public function lists($key) {
        $data = $this->request('GET', self::BASE . '/groups?limit=100&sort=name', $this->headers($key));
        if (is_wp_error($data)) return $data;

        $lists = [];
        foreach ((array) ($data['data'] ?? []) as $group) {
            if (isset($group['id'])) {
                $lists[preg_replace('/[^0-9a-zA-Z_-]/', '', (string) $group['id'])] = sanitize_text_field($group['name'] ?? (string) $group['id']);
            }
        }
        return $lists;
    }

    public function subscribe($key, $list_id, $email, $name, array $options = []) {
        $body = [
            'email'  => $email,
            'groups' => [(string) $list_id],
        ];

        // Fields: "name" for the first name, then the form's extra fields (field keys are lower case in MailerLite).
        $first = $name !== '' ? ['name' => $name] : [];
        $extra = [];
        foreach ((array) ($options['fields'] ?? []) as $tag => $value) {
            $extra[strtolower($tag)] = $value;
        }

        return $this->send_with_fallback(function ($fields) use ($key, $body) {
            if ($fields) $body['fields'] = $fields;
            return $this->request('POST', self::BASE . '/subscribers', $this->headers($key), $body);
        }, [array_merge($first, $extra), $first, []]);
    }
}
