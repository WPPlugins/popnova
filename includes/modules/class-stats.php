<?php
namespace BApopUp\Modules;

if (!defined('ABSPATH')) exit;

/**
 * Popup statistics: daily counters per popup (and per variant, for A/B tests), in {prefix}bapopup_stats.
 *
 * Views, clicks and closes come from a small anonymous request sent by the visitor's browser;
 * conversions are counted on the server when a signup is saved. Nothing personal is stored:
 * no cookie, no IP address, only numbers added up per day.
 */
class Stats {
    const DB_VERSION = '1';
    const DB_OPTION  = 'bapopup_pro_stats_db_version';
    const ACTION     = 'bapopup_pro_track';

    /** Events sent by the browser (conversions are recorded by the signup endpoint). */
    const EVENTS = ['view' => 'views', 'click' => 'clicks', 'close' => 'closes'];

    /** Requests accepted per visitor (hashed IP address) and per hour, against inflated counters. */
    const RATE_LIMIT = 300;

    public static function table() {
        global $wpdb;
        return $wpdb->prefix . 'bapopup_stats';
    }

    public static function init() {
        self::maybe_upgrade();
        add_action('bapopup_enqueue_frontend', [self::class, 'enqueue']);
        add_action('wp_ajax_' . self::ACTION, [self::class, 'track']);
        add_action('wp_ajax_nopriv_' . self::ACTION, [self::class, 'track']);
        add_action('bapopup_pro_subscribed', [self::class, 'on_subscribed'], 20, 3);
    }

    public static function install() {
        global $wpdb;
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        $table   = self::table();
        $charset = $wpdb->get_charset_collate();
        dbDelta("CREATE TABLE {$table} (
            day date NOT NULL,
            popup_id bigint(20) unsigned NOT NULL,
            variant varchar(20) NOT NULL DEFAULT '',
            views int(10) unsigned NOT NULL DEFAULT 0,
            clicks int(10) unsigned NOT NULL DEFAULT 0,
            closes int(10) unsigned NOT NULL DEFAULT 0,
            conversions int(10) unsigned NOT NULL DEFAULT 0,
            PRIMARY KEY  (day,popup_id,variant),
            KEY popup_id (popup_id)
        ) {$charset};");
        update_option(self::DB_OPTION, self::DB_VERSION, false);
    }

    public static function maybe_upgrade() {
        if (get_option(self::DB_OPTION) !== self::DB_VERSION) {
            self::install();
        }
    }

    public static function enqueue() {
        wp_enqueue_script('popnova-stats', BAPOPUP_URL . 'assets/js/stats.js', ['popnova-script'], BAPOPUP_VERSION, true);
        wp_localize_script('popnova-stats', 'bapopupProStats', [
            'ajax'   => admin_url('admin-ajax.php'),
            'action' => self::ACTION,
        ]);
    }

    /**
     * Adds 1 to a counter of today.
     *
     * @param string $column views | clicks | closes | conversions
     */
    public static function record($popup_id, $column, $variant = '') {
        global $wpdb;
        if (!in_array($column, ['views', 'clicks', 'closes', 'conversions'], true)) return;
        $table = self::table();
        // phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- custom table; $column is whitelisted above.
        $wpdb->query($wpdb->prepare(
            "INSERT INTO {$table} (day, popup_id, variant, {$column}) VALUES (%s, %d, %s, 1)
             ON DUPLICATE KEY UPDATE {$column} = {$column} + 1",
            current_time('Y-m-d'), (int) $popup_id, substr((string) $variant, 0, 20)
        ));
        // phpcs:enable
    }

    public static function on_subscribed($id, $data, $popup_id) {
        self::record($popup_id, 'conversions', isset($data['variant']) ? (string) $data['variant'] : '');
    }

    /**
     * Endpoint of the browser pings (no nonce: popups are shown on cached pages too).
     * Counts only real visitors: no logged-in editors, no bots, a published popup, a sane rate.
     */
    public static function track() {
        // phpcs:disable WordPress.Security.NonceVerification.Missing -- anonymous counter, see above.
        $event    = isset($_POST['event']) ? sanitize_key(wp_unslash($_POST['event'])) : '';
        $popup_id = isset($_POST['popup_id']) ? absint($_POST['popup_id']) : 0;
        $variant  = isset($_POST['variant']) ? sanitize_key(wp_unslash($_POST['variant'])) : '';
        // phpcs:enable
        // Only "a" or "b", and only while the popup's A/B test runs.
        $variant  = Ab::valid_variant($popup_id, $variant);

        if (!isset(self::EVENTS[$event]) || !$popup_id) {
            wp_send_json_error(null, 400);
        }
        // The site's own team testing its popups does not count.
        if (current_user_can('edit_posts') || self::is_bot()) {
            wp_send_json_success(['counted' => false]);
        }
        $popup = get_post($popup_id);
        if (!$popup || $popup->post_type !== 'popnova' || $popup->post_status !== 'publish') {
            wp_send_json_error(null, 404);
        }
        if (!self::within_rate_limit()) {
            wp_send_json_error(null, 429);
        }

        self::record($popup_id, self::EVENTS[$event], $variant);
        wp_send_json_success(['counted' => true]);
    }

    private static function is_bot() {
        $agent = isset($_SERVER['HTTP_USER_AGENT']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_USER_AGENT'])) : '';
        return $agent === '' || (bool) preg_match('/bot|crawl|spider|slurp|preview|headless|lighthouse|facebookexternalhit|curl|wget|python|httpclient/i', $agent);
    }

    private static function within_rate_limit() {
        $ip    = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : '';
        $key   = 'bapopup_pro_st_' . md5($ip . wp_salt('nonce'));
        $count = (int) get_transient($key);
        if ($count >= self::RATE_LIMIT) return false;
        set_transient($key, $count + 1, HOUR_IN_SECONDS);
        return true;
    }

    /* ------------------------------------------------------------------ */
    /*  Reports                                                            */
    /* ------------------------------------------------------------------ */

    /**
     * Totals per popup between two days (inclusive).
     *
     * @return array popup_id => [views, clicks, closes, conversions]
     */
    public static function per_popup($from, $to) {
        global $wpdb;
        $table = self::table();
        // phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- custom table.
        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT popup_id, SUM(views) views, SUM(clicks) clicks, SUM(closes) closes, SUM(conversions) conversions
             FROM {$table} WHERE day BETWEEN %s AND %s GROUP BY popup_id",
            $from, $to
        ), ARRAY_A);
        // phpcs:enable
        $out = [];
        foreach ((array) $rows as $r) {
            $out[(int) $r['popup_id']] = array_map('intval', array_intersect_key($r, array_flip(['views', 'clicks', 'closes', 'conversions'])));
        }
        return $out;
    }

    /**
     * Totals per day (every day of the period, zeros included), for one popup or all of them.
     *
     * @return array 'Y-m-d' => [views, clicks, closes, conversions]
     */
    public static function per_day($from, $to, $popup_id = 0) {
        global $wpdb;
        $table  = self::table();
        $where  = 'day BETWEEN %s AND %s';
        $params = [$from, $to];
        if ($popup_id) {
            $where   .= ' AND popup_id = %d';
            $params[] = (int) $popup_id;
        }
        // phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, PluginCheck.Security.DirectDB.UnescapedDBParameter -- custom table, placeholders only in $where.
        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT day, SUM(views) views, SUM(clicks) clicks, SUM(closes) closes, SUM(conversions) conversions FROM {$table} WHERE {$where} GROUP BY day",
            $params
        ), ARRAY_A);
        // phpcs:enable
        $by_day = [];
        foreach ((array) $rows as $r) {
            $by_day[$r['day']] = array_map('intval', array_intersect_key($r, array_flip(['views', 'clicks', 'closes', 'conversions'])));
        }

        $out  = [];
        $zero = ['views' => 0, 'clicks' => 0, 'closes' => 0, 'conversions' => 0];
        for ($t = strtotime($from . ' 12:00:00'); $t <= strtotime($to . ' 12:00:00'); $t += DAY_IN_SECONDS) {
            $day       = gmdate('Y-m-d', $t);
            $out[$day] = $by_day[$day] ?? $zero;
        }
        return $out;
    }
}
