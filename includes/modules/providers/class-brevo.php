<?php
namespace BApopUp\Modules\Providers;

if (!defined('ABSPATH')) exit;

/**
 * Brevo (ex-Sendinblue) API v3 – contact lists, contacts added or updated with POST /contacts.
 */
class Brevo extends Provider {
    const BASE = 'https://api.brevo.com/v3';

    public function id() {
        return 'brevo';
    }

    public function label() {
        return 'Brevo';
    }

    public function key_help() {
        return __('Brevo › menu du compte › SMTP & API › onglet « Clés API » › Générer une nouvelle clé API.', 'popnova');
    }

    private function headers($key) {
        return ['api-key' => trim($key)];
    }

    public function lists($key) {
        $lists  = [];
        $offset = 0;
        do {
            $data = $this->request('GET', self::BASE . '/contacts/lists?limit=50&offset=' . $offset, $this->headers($key));
            if (is_wp_error($data)) return $data;

            $batch = (array) ($data['lists'] ?? []);
            foreach ($batch as $list) {
                if (isset($list['id'])) {
                    $lists[(string) (int) $list['id']] = sanitize_text_field($list['name'] ?? (string) $list['id']);
                }
            }
            $offset += 50;
        } while (count($batch) === 50 && $offset < 1000);

        return $lists;
    }

    public function subscribe($key, $list_id, $email, $name, array $options = []) {
        $body = [
            'email'         => $email,
            'listIds'       => [(int) $list_id],
            'updateEnabled' => true,
        ];

        // Extra fields as contact attributes (upper case in Brevo).
        $extra = [];
        foreach ((array) ($options['fields'] ?? []) as $tag => $value) {
            $extra[strtoupper($tag)] = $value;
        }

        // The first name attribute is FIRSTNAME in English accounts and PRENOM in French ones: each is tried,
        // with the extra fields, then without them, then the contact is added without any attribute.
        $variants = [];
        foreach ($name !== '' ? [['FIRSTNAME' => $name], ['PRENOM' => $name]] : [[]] as $first) {
            $variants[] = array_merge($first, $extra);
        }
        if ($name !== '') {
            $variants[] = ['FIRSTNAME' => $name];
            $variants[] = ['PRENOM' => $name];
        }
        $variants[] = [];

        return $this->send_with_fallback(function ($attrs) use ($key, $body) {
            if ($attrs) $body['attributes'] = $attrs;
            return $this->request('POST', self::BASE . '/contacts', $this->headers($key), $body);
        }, $variants);
    }
}
