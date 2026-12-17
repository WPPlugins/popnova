<?php
namespace BApopUp\Modules\Providers;

if (!defined('ABSPATH')) exit;

/**
 * An email service (Mailchimp, Brevo, MailerLite): checks an API key, lists the audiences, adds a contact.
 */
abstract class Provider {
    /** Seconds to wait for the service before giving up (the signup is saved anyway and retried later). */
    const TIMEOUT = 8;

    abstract public function id();

    abstract public function label();

    /** Where to find the API key in the service's account, shown under the key field. */
    abstract public function key_help();

    /**
     * Checks the key and returns the lists (audiences, groups) of the account.
     *
     * @return array|\WP_Error list ID => list name
     */
    abstract public function lists($key);

    /**
     * Adds the contact to the list, or updates it if it is already there.
     *
     * @param array $options Provider settings (e.g. double opt-in).
     * @return true|\WP_Error
     */
    abstract public function subscribe($key, $list_id, $email, $name, array $options = []);

    /**
     * JSON request to the service.
     *
     * @return array|\WP_Error Decoded body (empty array when the service answers without a body).
     */
    protected function request($method, $url, array $headers, $body = null) {
        $args = [
            'method'  => $method,
            'timeout' => self::TIMEOUT,
            'headers' => array_merge(['Accept' => 'application/json'], $headers),
        ];
        if ($body !== null) {
            $args['headers']['Content-Type'] = 'application/json';
            $args['body'] = wp_json_encode($body);
        }

        $response = wp_remote_request($url, $args);
        if (is_wp_error($response)) {
            return new \WP_Error('bapopup_http', sprintf(
                /* translators: 1: service name, 2: error message */
                __('%1$s ne répond pas : %2$s', 'popnova'), $this->label(), $response->get_error_message()
            ));
        }

        $code = (int) wp_remote_retrieve_response_code($response);
        $data = json_decode(wp_remote_retrieve_body($response), true);
        $data = is_array($data) ? $data : [];

        if ($code < 200 || $code >= 300) {
            return new \WP_Error('bapopup_api', sprintf(
                /* translators: 1: service name, 2: HTTP status code, 3: error message from the service */
                __('%1$s a refusé la demande (%2$d) : %3$s', 'popnova'),
                $this->label(), $code, $this->error_message($data) ?: __('erreur inconnue', 'popnova')
            ), ['status' => $code]);
        }
        return $data;
    }

    /**
     * Sends the same contact with each set of extra data in turn, until the service accepts one.
     * A field the list does not have makes the service refuse the request (400 / 422): the next,
     * smaller set is tried, the last one being the bare contact, so a signup is never lost for a field.
     *
     * @param callable $send     function (array $extra): array|\WP_Error
     * @param array    $variants Sets of extra data, richest first.
     * @return true|\WP_Error
     */
    protected function send_with_fallback(callable $send, array $variants) {
        $variants = array_values(array_unique(array_map('serialize', $variants)));
        $result   = null;
        foreach ($variants as $i => $packed) {
            $result = $send(unserialize($packed)); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize -- our own arrays, used to remove duplicates.
            $status = is_wp_error($result) ? (int) ($result->get_error_data()['status'] ?? 0) : 0;
            if (!is_wp_error($result) || !in_array($status, [400, 422], true) || $i === count($variants) - 1) {
                break;
            }
        }
        return is_wp_error($result) ? $result : true;
    }

    /** Human-readable error returned by the service. */
    protected function error_message(array $data) {
        foreach (['detail', 'message', 'title', 'error'] as $key) {
            if (!empty($data[$key]) && is_string($data[$key])) {
                return sanitize_text_field($data[$key]);
            }
        }
        return '';
    }
}
