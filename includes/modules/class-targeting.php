<?php
namespace BApopUp\Modules;

use BApopUp\Design;

if (!defined('ABSPATH')) exit;

/**
 * Advanced targeting of each popup ("Ciblage" panel of the visual editor).
 *
 * Rules that only the server knows reliably are checked here (logged-in visitors, WooCommerce pages and cart total).
 * Rules that depend on the visitor are checked in the browser (assets/js/targeting.js), so they also work on
 * cached pages: device, where the visitor comes from, new or returning visitor, pages viewed, cart empty or not.
 */
class Targeting {
    public static function init() {
        add_filter('bapopup_design_schema', [self::class, 'schema']);
        add_filter('bapopup_design_content_keys', [self::class, 'content_keys']);
        add_filter('bapopup_should_display', [self::class, 'should_display'], 10, 2);
        add_action('bapopup_enqueue_frontend', [self::class, 'enqueue']);
        add_action('bapopup_admin_enqueue', [self::class, 'enqueue_admin'], 10, 2);
    }

    public static function schema($schema) {
        $schema['targeting'] = [
            'device_desktop' => ['bool', true],
            'device_tablet'  => ['bool', true],
            'device_mobile'  => ['bool', true],
            'visitor'        => ['enum', 'all', ['all', 'new', 'returning']],
            'login'          => ['enum', 'all', ['all', 'logged_out', 'logged_in']],
            'pages_min'      => ['int', 0, [0, 30]],
            'source'         => ['enum', 'all', ['all', 'search', 'social', 'direct', 'site', 'campaign']],
            'source_value'   => ['text', ''],
            'woo_cart'       => ['enum', 'any', ['any', 'not_empty', 'empty']],
            'woo_cart_min'   => ['int', 0, [0, 1000000]],
            'woo_products'   => ['bool', false],
            'woo_categories' => ['text', ''],
        ];
        return $schema;
    }

    /** Targeting belongs to each popup, never to the site design. */
    public static function content_keys($keys) {
        $keys['targeting'] = array_keys(self::schema([])['targeting']);
        return $keys;
    }

    public static function woocommerce_active() {
        return class_exists('WooCommerce') || function_exists('WC');
    }

    /** Server-side rules: logged-in status and WooCommerce. */
    public static function should_display($show, $popup_id) {
        if (!$show) return false;

        $design = Design::resolve($popup_id);
        $t      = is_array($design) && isset($design['targeting']) ? $design['targeting'] : null;
        if (!$t) return true;

        if ($t['login'] === 'logged_in' && !is_user_logged_in()) return false;
        if ($t['login'] === 'logged_out' && is_user_logged_in()) return false;

        if (self::woocommerce_active()) {
            $on_product = function_exists('is_product') && is_product();

            if (!empty($t['woo_products']) && !$on_product) return false;

            $slugs = array_filter(array_map('sanitize_title', array_map('trim', explode(',', (string) $t['woo_categories']))));
            if ($slugs) {
                $in_category = (function_exists('is_product_category') && is_product_category($slugs))
                    || ($on_product && has_term($slugs, 'product_cat', get_queried_object_id()));
                if (!$in_category) return false;
            }

            if ((int) $t['woo_cart_min'] > 0) {
                $cart  = function_exists('WC') && WC()->cart ? WC()->cart : null;
                $total = $cart ? (float) $cart->get_subtotal() : 0.0;
                if ($total < (int) $t['woo_cart_min']) return false;
            }
        }

        return true;
    }

    public static function enqueue() {
        // In the footer: Popnova opens its popups once the page is ready, after this script has registered its rules.
        wp_enqueue_script('popnova-targeting', BAPOPUP_URL . 'assets/js/targeting.js', ['popnova-script'], BAPOPUP_VERSION, true);
    }

    public static function enqueue_admin($hook, $is_designer) {
        if (!$is_designer) return;
        wp_enqueue_script('popnova-targeting-designer', BAPOPUP_URL . 'assets/js/targeting-designer.js', [], BAPOPUP_VERSION, true);
        wp_localize_script('popnova-targeting-designer', 'bapopupProTargeting', [
            'woocommerce' => self::woocommerce_active(),
            'currency'    => function_exists('get_woocommerce_currency_symbol') ? html_entity_decode(get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8') : '',
        ]);
    }
}
