<?php
namespace BApopUp;

if (!defined('ABSPATH')) exit;

/**
 * Options saved by the settings page (the page itself is drawn by Admin::page_settings()).
 */
class Settings {
    /** Allowed "show again after" values, in days (0 = at every visit). */
    const DURATIONS = [0, 0.021, 0.042, 0.167, 1, 7, 30, 365];

    public function __construct() {
        add_action('admin_init', [$this, 'register_settings']);
    }

    public function register_settings() {
        register_setting('bapopup_options', 'bapopup_settings', [
            'type'              => 'array',
            'sanitize_callback' => [$this, 'sanitize_settings'],
        ]);
    }

    public function sanitize_settings($input) {
        $input    = is_array($input) ? $input : [];
        $duration = isset($input['cookie_duration']) ? (float) $input['cookie_duration'] : 0;

        return [
            'cookie_duration' => in_array($duration, self::DURATIONS, false) ? $duration : 0,
            'allow_editors'   => !empty($input['allow_editors']),
            'language'        => isset($input['language']) && in_array($input['language'], ['auto', 'fr', 'en'], true) ? $input['language'] : 'auto',
        ];
    }
}
