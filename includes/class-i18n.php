<?php
namespace BApopUp;

if (!defined('ABSPATH')) exit;

/**
 * Language of the Popnova admin screens: French (source language) or English.
 *
 * Setting: Popnova › Réglages › Langue (Automatic follows the language of the WordPress user).
 * In English, the texts printed by PHP go through WordPress's gettext filters, and the texts built
 * by the admin scripts are translated on screen by assets/js/i18n.js, using the same dictionary
 * (languages/en.php). The content of the popups shown to visitors is never changed.
 */
class I18n {
    /** @var array<string,string>|null */
    private static $map = null;
    /** @var bool|null */
    private static $en = null;

    public static function init() {
        foreach (['popnova'] as $domain) {
            add_filter("gettext_{$domain}", [self::class, 'gettext'], 10, 2);
            add_filter("gettext_with_context_{$domain}", [self::class, 'gettext_context'], 10, 3);
            add_filter("ngettext_{$domain}", [self::class, 'ngettext'], 10, 4);
        }
        add_action('admin_enqueue_scripts', [self::class, 'scripts'], 20);
    }

    /** English screens? Decided once the user is known (Automatic follows the user's language). */
    public static function is_en() {
        if (self::$en !== null) return self::$en;
        $en = self::lang() === 'en';
        if (did_action('init')) self::$en = $en;
        return $en;
    }

    /** "fr" or "en". */
    public static function lang() {
        $settings = get_option('bapopup_settings', []);
        $choice   = is_array($settings) && isset($settings['language']) ? $settings['language'] : 'auto';
        if ($choice === 'fr' || $choice === 'en') return $choice;
        $locale = function_exists('get_user_locale') ? get_user_locale() : get_locale();
        return strpos((string) $locale, 'fr') === 0 ? 'fr' : 'en';
    }

    /** French text => English text (filter bapopup_i18n_en). */
    public static function map() {
        if (self::$map === null) {
            $map       = include BAPOPUP_PATH . 'languages/en.php';
            self::$map = (array) apply_filters('bapopup_i18n_en', is_array($map) ? $map : []);
        }
        return self::$map;
    }

    public static function gettext($translation, $text) {
        if (!self::is_en()) return $translation;
        $map = self::map();
        return $map[$text] ?? $translation;
    }

    public static function gettext_context($translation, $text, $context) {
        return self::gettext($translation, $text);
    }

    public static function ngettext($translation, $single, $plural, $number) {
        if (!self::is_en()) return $translation;
        $map = self::map();
        $key = ((int) $number === 1) ? $single : $plural;
        return $map[$key] ?? $translation;
    }

    /** On Popnova screens: English templates and the on-screen translator of the admin scripts. */
    public static function scripts($hook) {
        if (!self::is_en()) return;
        $screen = function_exists('get_current_screen') ? get_current_screen() : null;
        $ours   = strpos((string) $hook, 'popnova') !== false || ($screen && $screen->post_type === 'popnova');
        if (!$ours) return;

        if (wp_script_is('popnova-templates', 'enqueued')) {
            wp_enqueue_script('popnova-templates-en', BAPOPUP_URL . 'assets/js/templates-en.js', ['popnova-templates'], BAPOPUP_VERSION, true);
            // The admin scripts read the templates once loaded: they come after the English version.
            foreach (['popnova-admin', 'popnova-designer'] as $handle) {
                $script = wp_scripts()->query($handle, 'registered');
                if ($script && !in_array('popnova-templates-en', $script->deps, true)) $script->deps[] = 'popnova-templates-en';
            }
        }

        wp_enqueue_script('bapopup-i18n', BAPOPUP_URL . 'assets/js/i18n.js', [], BAPOPUP_VERSION, false);
        wp_add_inline_script('bapopup-i18n', 'window.BApopupI18n = ' . wp_json_encode([
            'map'      => self::map(),
            // Texts built from several pieces in the scripts: [pattern, replacement].
            'patterns' => [
                ['^Design « (.+) » enregistré$', 'Design “$1” saved'],
                ['^Design « (.+) » appliqué$', 'Design “$1” applied'],
                ['^Modèle « (.+) » appliqué$', 'Template “$1” applied'],
                ['^Supprimer le design « (.+) » \\?$', 'Delete the design “$1”?'],
                ['^Créé le (.+)$', 'Created on $1'],
                ['^(\\d+) popups?$', '$1 popup(s)'],
            ],
        ]) . ';', 'before');
    }
}
