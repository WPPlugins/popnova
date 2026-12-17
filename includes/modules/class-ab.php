<?php
namespace BApopUp\Modules;

use BApopUp\Design;

if (!defined('ABSPATH')) exit;

/**
 * A/B tests: a popup (version A) and a copy of it (version B), each shown to part of the visitors.
 *
 * Version B is a hidden popup post (status "bapopup_variant", never printed on the site, not listed on the dashboard)
 * edited in the usual visual editor. The test itself is stored on the popup (meta _bapopup_pro_ab):
 *  - variant  ID of the version B post
 *  - status   draft (not started) | running | paused | ended
 *  - split    share of visitors who see version B, in %
 *  - started  'Y-m-d' of the start of the current run (results are counted from that day)
 *  - run      start time, part of each visitor's assignment: a restarted test assigns the visitors again
 */
class Ab {
    const STATUS = 'bapopup_variant';
    const META   = '_bapopup_pro_ab';
    const OF     = '_bapopup_pro_variant_of';

    /** Results become a verdict past this reliability and this number of views per version. */
    const CONFIDENCE = 0.95;
    const MIN_VIEWS  = 100;

    public static function init() {
        add_action('init', [self::class, 'register_status']);
        add_action('bapopup_enqueue_frontend', [self::class, 'enqueue']);
        add_action('before_delete_post', [self::class, 'on_delete']);
    }

    public static function register_status() {
        register_post_status(self::STATUS, [
            'label'                     => _x('Version B (test A/B)', 'post status', 'popnova'),
            'public'                    => false,
            'internal'                  => true,
            'exclude_from_search'       => true,
            'show_in_admin_all_list'    => false,
            'show_in_admin_status_list' => false,
        ]);
    }

    /** Test of a popup, or null. */
    public static function get($popup_id) {
        $test = get_post_meta($popup_id, self::META, true);
        if (!is_array($test) || empty($test['variant']) || !get_post($test['variant'])) return null;
        return wp_parse_args($test, ['status' => 'draft', 'split' => 50, 'started' => '', 'run' => 0]);
    }

    public static function save($popup_id, array $test) {
        update_post_meta($popup_id, self::META, $test);
    }

    /** Every popup that has a test, newest first. */
    public static function all() {
        $ids = get_posts(['post_type' => 'popnova', 'post_status' => ['publish', 'draft', 'pending', 'private', 'future'], 'posts_per_page' => 200,
                          'fields' => 'ids', 'meta_key' => self::META, 'orderby' => 'modified', 'order' => 'DESC']); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- a few popups at most.
        $out = [];
        foreach ($ids as $id) {
            $test = self::get($id);
            if ($test) $out[$id] = $test;
        }
        return $out;
    }

    /**
     * Creates version B as a copy of the popup (design and content).
     *
     * @return int|\WP_Error Version B post ID.
     */
    public static function create($popup_id) {
        $popup = get_post($popup_id);
        if (!$popup || $popup->post_type !== 'popnova') {
            return new \WP_Error('bapopup_ab', __('Popup introuvable.', 'popnova'));
        }
        if (self::get($popup_id)) {
            return new \WP_Error('bapopup_ab', __('Ce popup a déjà un test A/B.', 'popnova'));
        }

        $variant = wp_insert_post([
            'post_type'    => 'popnova',
            'post_status'  => self::STATUS,
            /* translators: %s: popup title */
            'post_title'   => sprintf(__('Version B · %s', 'popnova'), $popup->post_title),
            'post_content' => $popup->post_content,
            'post_parent'  => $popup_id,
        ], true);
        if (is_wp_error($variant)) return $variant;

        // Version B starts as an exact copy of what visitors see today.
        $design = Design::resolve($popup_id) ?: Design::defaults();
        update_post_meta($variant, Design::META_KEY, ['mode' => 'custom', 'design' => $design]);
        update_post_meta($variant, self::OF, (int) $popup_id);

        self::save($popup_id, ['variant' => (int) $variant, 'status' => 'draft', 'split' => 50, 'started' => '', 'run' => 0]);
        return (int) $variant;
    }

    public static function start($popup_id) {
        $test = self::get($popup_id);
        if (!$test) return;
        // A new run (from a draft or an ended test) restarts the counting; resuming a paused test keeps it.
        if ($test['status'] !== 'paused') {
            $test['started'] = current_time('Y-m-d');
            $test['run']     = time();
        }
        $test['status'] = 'running';
        self::save($popup_id, $test);
    }

    public static function set_status($popup_id, $status) {
        $test = self::get($popup_id);
        if (!$test || !in_array($status, ['paused', 'ended'], true)) return;
        $test['status'] = $status;
        self::save($popup_id, $test);
    }

    public static function set_split($popup_id, $split) {
        $test = self::get($popup_id);
        if (!$test) return;
        $test['split'] = max(10, min(90, (int) $split));
        self::save($popup_id, $test);
    }

    /** Ends the test with a winner: version B's design replaces the popup's design when B wins. */
    public static function choose($popup_id, $winner) {
        $test = self::get($popup_id);
        if (!$test) return;
        if ($winner === 'b') {
            $meta = get_post_meta($test['variant'], Design::META_KEY, true);
            if (is_array($meta) && !empty($meta['design'])) {
                update_post_meta($popup_id, Design::META_KEY, ['mode' => 'custom', 'design' => Design::sanitize($meta['design'])]);
            }
        }
        $test['status'] = 'ended';
        $test['winner'] = $winner === 'b' ? 'b' : 'a';
        self::save($popup_id, $test);
    }

    /** Deletes the test and its version B (the popup itself is not touched). */
    public static function remove($popup_id) {
        $test = self::get($popup_id);
        delete_post_meta($popup_id, self::META);
        if ($test) wp_delete_post($test['variant'], true);
    }

    /** A popup deleted for good takes its version B with it. */
    public static function on_delete($post_id) {
        if (get_post_type($post_id) !== 'popnova') return;
        $test = get_post_meta($post_id, self::META, true);
        if (is_array($test) && !empty($test['variant']) && (int) $test['variant'] !== (int) $post_id) {
            wp_delete_post((int) $test['variant'], true);
        }
    }

    /**
     * Version reported by a visitor's browser, kept only while the popup's test is running.
     *
     * @return string 'a', 'b' or '' (no test running)
     */
    public static function valid_variant($popup_id, $variant) {
        $test = self::get($popup_id);
        if (!$test || $test['status'] !== 'running') return '';
        return in_array($variant, ['a', 'b'], true) ? $variant : '';
    }

    /** Running tests of the published popups, with version B's design, for the visitors' browsers. */
    public static function enqueue() {
        $tests = [];
        foreach (self::all() as $popup_id => $test) {
            if ($test['status'] !== 'running' || get_post_status($popup_id) !== 'publish') continue;
            $design = Design::resolve($test['variant']);
            if (!$design) continue;
            $tests[(string) $popup_id] = ['split' => (int) $test['split'], 'run' => (int) $test['run'], 'b' => $design];
        }
        if (!$tests) return;
        wp_enqueue_script('popnova-ab', BAPOPUP_URL . 'assets/js/ab.js', ['popnova-script'], BAPOPUP_VERSION, true);
        wp_localize_script('popnova-ab', 'bapopupProAB', ['tests' => $tests]);
    }

    /* ------------------------------------------------------------------ */
    /*  Results                                                            */
    /* ------------------------------------------------------------------ */

    /** Totals of each version since the start of the current run. */
    public static function results($popup_id) {
        global $wpdb;
        $test  = self::get($popup_id);
        $zero  = ['views' => 0, 'clicks' => 0, 'closes' => 0, 'conversions' => 0];
        $out   = ['a' => $zero, 'b' => $zero];
        if (!$test || !$test['started']) return $out;

        $table = Stats::table();
        // phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- custom table.
        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT variant, SUM(views) views, SUM(clicks) clicks, SUM(closes) closes, SUM(conversions) conversions
             FROM {$table} WHERE popup_id = %d AND day >= %s AND variant IN ('a', 'b') GROUP BY variant",
            (int) $popup_id, $test['started']
        ), ARRAY_A);
        // phpcs:enable
        foreach ((array) $rows as $r) {
            $out[$r['variant']] = array_map('intval', array_intersect_key($r, $zero));
        }
        return $out;
    }

    /**
     * Compares the rates of A and B (two-proportion z-test).
     *
     * @return array rate_a, rate_b, lift (relative change of B), confidence (0…1), leader ('a'|'b'|'')
     */
    public static function compare($success_a, $total_a, $success_b, $total_b) {
        $ra = $total_a ? $success_a / $total_a : 0;
        $rb = $total_b ? $success_b / $total_b : 0;
        $out = ['rate_a' => $ra, 'rate_b' => $rb, 'lift' => $ra > 0 ? ($rb - $ra) / $ra : 0, 'confidence' => 0, 'leader' => ''];
        if (!$total_a || !$total_b || ($success_a + $success_b) === 0) return $out;

        $pool = ($success_a + $success_b) / ($total_a + $total_b);
        $se   = sqrt($pool * (1 - $pool) * (1 / $total_a + 1 / $total_b));
        if ($se <= 0) return $out;
        $z = abs($rb - $ra) / $se;
        $out['confidence'] = 2 * self::normal_cdf($z) - 1;
        $out['leader']     = $rb > $ra ? 'b' : ($ra > $rb ? 'a' : '');
        return $out;
    }

    /** Standard normal distribution function (Abramowitz and Stegun approximation of erf). */
    private static function normal_cdf($z) {
        $x = abs($z) / M_SQRT2;
        $t = 1 / (1 + 0.3275911 * $x);
        $erf = 1 - (((((1.061405429 * $t - 1.453152027) * $t) + 1.421413741) * $t - 0.284496736) * $t + 0.254829592) * $t * exp(-$x * $x);
        return 0.5 * (1 + ($z < 0 ? -$erf : $erf));
    }
}
