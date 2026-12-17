<?php
namespace BApopUp\Modules;

use BApopUp\Admin;

if (!defined('ABSPATH')) exit;

/**
 * Popnova > Statistiques: views, clicks, signups and rates, over a chosen period (quick ranges or
 * any dates), compared with the previous period of the same length, overall or for one popup.
 */
class Stats_Page {
    const SLUG = 'popnova-stats';
    /** Quick ranges: key => number of days (today included). */
    const RANGES = ['today' => 1, '7' => 7, '30' => 30, '90' => 90, '365' => 365];
    /** Longest custom range, in days. */
    const MAX_DAYS = 731;

    public static function init() {
        add_action('admin_menu', [self::class, 'menu'], 19);
        add_action('admin_enqueue_scripts', [self::class, 'enqueue']);
    }

    public static function menu() {
        add_submenu_page('popnova', __('Statistiques', 'popnova'), __('Statistiques', 'popnova'), Admin::cap(), self::SLUG, [self::class, 'render']);
    }

    public static function enqueue($hook) {
        if (strpos((string) $hook, self::SLUG) === false) return;
        wp_enqueue_style('popnova-features-admin', BAPOPUP_URL . 'assets/css/pro-admin.css', [], BAPOPUP_VERSION);
    }

    public static function url($args = []) {
        return add_query_arg(array_merge(['page' => self::SLUG], array_filter($args, function ($v) { return $v !== null && $v !== ''; })), admin_url('admin.php'));
    }

    private static function rate($part, $whole) {
        return $whole > 0 ? $part / $whole : 0;
    }

    private static function pct($value) {
        return number_format_i18n($value * 100, $value > 0 && $value < 0.1 ? 1 : 0) . ' %';
    }

    private static function valid_date($s) {
        $s = (string) $s;
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $s)) return false;
        [$y, $m, $d] = array_map('intval', explode('-', $s));
        return checkdate($m, $d, $y);
    }

    private static function shift($day, $days) {
        return gmdate('Y-m-d', strtotime($day . ' 12:00:00') + $days * DAY_IN_SECONDS);
    }

    private static function span($from, $to) {
        return (int) round((strtotime($to . ' 12:00:00') - strtotime($from . ' 12:00:00')) / DAY_IN_SECONDS) + 1;
    }

    /** Period asked in the address: [range key, from, to]. */
    private static function period() {
        // phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only filters.
        $today = current_time('Y-m-d');
        $range = isset($_GET['range']) ? sanitize_key(wp_unslash($_GET['range'])) : '30';
        $from  = isset($_GET['from']) ? sanitize_text_field(wp_unslash($_GET['from'])) : '';
        $to    = isset($_GET['to']) ? sanitize_text_field(wp_unslash($_GET['to'])) : '';
        // phpcs:enable
        if ($range === 'custom' && self::valid_date($from) && self::valid_date($to)) {
            if ($from > $to) [$from, $to] = [$to, $from];
            if ($to > $today) $to = $today;
            if ($from > $to) $from = $to;
            if (self::span($from, $to) > self::MAX_DAYS) $from = self::shift($to, -(self::MAX_DAYS - 1));
            return ['custom', $from, $to];
        }
        $range = isset(self::RANGES[$range]) ? $range : '30';
        return [$range, self::shift($today, -(self::RANGES[$range] - 1)), $today];
    }

    private static function sum(array $series) {
        $t = ['views' => 0, 'clicks' => 0, 'closes' => 0, 'conversions' => 0];
        foreach ($series as $day) foreach ($t as $k => $v) $t[$k] += $day[$k];
        return $t;
    }

    /** Daily numbers grouped by week or month on long periods, so the chart stays readable. */
    private static function group(array $series) {
        $n = count($series);
        if ($n <= 92) return [$series, 'day'];
        $unit = $n <= 400 ? 'week' : 'month';
        $out  = [];
        foreach ($series as $day => $d) {
            $t   = strtotime($day . ' 12:00:00');
            $key = $unit === 'week' ? gmdate('Y-m-d', $t - ((int) gmdate('N', $t) - 1) * DAY_IN_SECONDS) : gmdate('Y-m-01', $t);
            if (!isset($out[$key])) $out[$key] = ['views' => 0, 'clicks' => 0, 'closes' => 0, 'conversions' => 0];
            foreach ($out[$key] as $k => $v) $out[$key][$k] += $d[$k];
        }
        return [$out, $unit];
    }

    public static function render() {
        if (!current_user_can(Admin::cap())) {
            wp_die(esc_html__('Accès refusé.', 'popnova'));
        }
        [$range, $from, $to] = self::period();
        $popup_id = isset($_GET['popup_id']) ? absint($_GET['popup_id']) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only filter.
        $days     = self::span($from, $to);

        // Previous period of the same length, for the trends.
        $prev_to   = self::shift($from, -1);
        $prev_from = self::shift($prev_to, -($days - 1));

        $series    = Stats::per_day($from, $to, $popup_id);
        $totals    = self::sum($series);
        $previous  = self::sum(Stats::per_day($prev_from, $prev_to, $popup_id));
        $per_popup = Stats::per_popup($from, $to);
        [$grouped, $unit] = self::group($series);

        // Every popup with numbers in the period, plus every published one.
        $ids = array_keys($per_popup);
        foreach (get_posts(['post_type' => 'popnova', 'post_status' => 'publish', 'posts_per_page' => 200, 'fields' => 'ids']) as $pid) {
            if (!in_array($pid, $ids, true)) $ids[] = $pid;
        }
        $rows = [];
        foreach ($ids as $pid) {
            $n      = $per_popup[$pid] ?? ['views' => 0, 'clicks' => 0, 'closes' => 0, 'conversions' => 0];
            $title  = get_the_title($pid);
            $rows[] = ['id' => $pid, 'title' => $title !== '' ? $title : '#' . $pid, 'status' => get_post_status($pid)] + $n;
        }
        usort($rows, function ($a, $b) { return $b['views'] <=> $a['views'] ?: strcmp($a['title'], $b['title']); });
        $best_rate = 0;
        foreach ($rows as $r) $best_rate = max($best_rate, self::rate($r['conversions'], $r['views']));

        $date_fmt = get_option('date_format');
        $label    = wp_date($date_fmt, strtotime($from . ' 12:00:00')) . ' – ' . wp_date($date_fmt, strtotime($to . ' 12:00:00'));
        $quick    = [
            'today' => __('Aujourd’hui', 'popnova'),
            '7'     => __('7 jours', 'popnova'),
            '30'    => __('30 jours', 'popnova'),
            '90'    => __('90 jours', 'popnova'),
            '365'   => __('12 mois', 'popnova'),
        ];
        $keep = ['popup_id' => $popup_id ?: null];
        ?>
        <div class="wrap bap-pro-stats">
            <header class="bap-st-head">
                <div>
                    <h1><?php esc_html_e('Statistiques', 'popnova'); ?></h1>
                    <p>
                        <?php echo esc_html($label); ?>
                        <span class="bap-st-vs">
                            <?php
                            /* translators: %d: number of days of the previous period */
                            echo esc_html(sprintf(_n('comparé aux %d jour précédent', 'comparé aux %d jours précédents', $days, 'popnova'), $days));
                            ?>
                        </span>
                    </p>
                </div>
            </header>

            <form class="bap-st-filters" method="get" action="<?php echo esc_url(admin_url('admin.php')); ?>">
                <input type="hidden" name="page" value="<?php echo esc_attr(self::SLUG); ?>">
                <nav class="bap-st-quick" aria-label="<?php esc_attr_e('Période', 'popnova'); ?>">
                    <?php foreach ($quick as $key => $text) : ?>
                        <a href="<?php echo esc_url(self::url(['range' => $key] + $keep)); ?>" class="<?php echo $range === (string) $key ? 'is-on' : ''; ?>" <?php echo $range === (string) $key ? 'aria-current="true"' : ''; ?>><?php echo esc_html($text); ?></a>
                    <?php endforeach; ?>
                </nav>
                <div class="bap-st-range <?php echo $range === 'custom' ? 'is-on' : ''; ?>">
                    <span class="dashicons dashicons-calendar-alt" aria-hidden="true"></span>
                    <input type="hidden" name="range" value="custom">
                    <label><span class="screen-reader-text"><?php esc_html_e('Du', 'popnova'); ?></span><input type="date" name="from" value="<?php echo esc_attr($from); ?>" max="<?php echo esc_attr(current_time('Y-m-d')); ?>" required></label>
                    <span aria-hidden="true">→</span>
                    <label><span class="screen-reader-text"><?php esc_html_e('Au', 'popnova'); ?></span><input type="date" name="to" value="<?php echo esc_attr($to); ?>" max="<?php echo esc_attr(current_time('Y-m-d')); ?>" required></label>
                </div>
                <label class="bap-st-popup">
                    <span class="screen-reader-text"><?php esc_html_e('Filtrer par popup', 'popnova'); ?></span>
                    <select name="popup_id">
                        <option value=""><?php esc_html_e('Tous les popups', 'popnova'); ?></option>
                        <?php foreach ($rows as $r) : ?>
                            <option value="<?php echo (int) $r['id']; ?>" <?php selected($popup_id, $r['id']); ?>><?php echo esc_html($r['title']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <button type="submit" class="button button-primary"><?php esc_html_e('Appliquer', 'popnova'); ?></button>
            </form>

            <div class="bap-pro-kpis">
                <?php
                self::kpi(__('Affichages', 'popnova'), $totals['views'], $previous['views'],
                    /* translators: %s: average number of views per day */
                    sprintf(__('≈ %s par jour', 'popnova'), number_format_i18n($totals['views'] / max(1, $days), $totals['views'] / max(1, $days) < 10 ? 1 : 0)), 'indigo', 'visibility', $grouped, 'views');
                self::kpi(__('Clics', 'popnova'), $totals['clicks'], $previous['clicks'],
                    /* translators: %s: click rate */
                    sprintf(__('%s des affichages', 'popnova'), self::pct(self::rate($totals['clicks'], $totals['views']))), 'violet', 'admin-links', $grouped, 'clicks');
                self::kpi(__('Inscriptions', 'popnova'), $totals['conversions'], $previous['conversions'],
                    /* translators: %s: conversion rate */
                    sprintf(__('%s de conversion', 'popnova'), self::pct(self::rate($totals['conversions'], $totals['views']))), 'pink', 'email-alt', $grouped, 'conversions');
                self::kpi(__('Fermetures', 'popnova'), $totals['closes'], $previous['closes'],
                    /* translators: %s: share of views closed */
                    sprintf(__('%s des affichages', 'popnova'), self::pct(self::rate($totals['closes'], $totals['views']))), 'slate', 'dismiss', $grouped, 'closes', true);
                ?>
            </div>

            <?php if (!$totals['views'] && !$totals['conversions']) : ?>
                <div class="bap-pro-card bap-pro-empty">
                    <span class="dashicons dashicons-chart-area" aria-hidden="true"></span>
                    <p><strong><?php esc_html_e('Pas encore de données pour cette période.', 'popnova'); ?></strong></p>
                    <p><?php esc_html_e('Les chiffres arrivent dès que des visiteurs voient vos popups. Vos propres visites, connecté comme membre de l’équipe du site, ne sont pas comptées : testez dans une fenêtre de navigation privée.', 'popnova'); ?></p>
                </div>
            <?php else : ?>
                <div class="bap-st-main">
                    <section class="bap-pro-card bap-st-chart">
                        <header>
                            <h2><?php echo esc_html($unit === 'day' ? __('Évolution par jour', 'popnova') : ($unit === 'week' ? __('Évolution par semaine', 'popnova') : __('Évolution par mois', 'popnova'))); ?></h2>
                            <ul class="bap-st-legend">
                                <li style="--c:#4f46e5"><?php esc_html_e('Affichages', 'popnova'); ?></li>
                                <li style="--c:#8b5cf6"><?php esc_html_e('Clics', 'popnova'); ?></li>
                                <li style="--c:#db2777"><?php esc_html_e('Inscriptions', 'popnova'); ?></li>
                            </ul>
                        </header>
                        <?php self::chart($grouped, $unit); ?>
                    </section>
                    <section class="bap-pro-card bap-st-funnel">
                        <h2><?php esc_html_e('Entonnoir', 'popnova'); ?></h2>
                        <?php
                        $steps = [
                            [__('Affichages', 'popnova'), $totals['views'], 1, '#4f46e5'],
                            [__('Clics', 'popnova'), $totals['clicks'], self::rate($totals['clicks'], $totals['views']), '#8b5cf6'],
                            [__('Inscriptions', 'popnova'), $totals['conversions'], self::rate($totals['conversions'], $totals['views']), '#db2777'],
                        ];
                        foreach ($steps as $s) :
                            ?>
                            <div class="bap-st-step">
                                <div class="bap-st-step__top"><span><?php echo esc_html($s[0]); ?></span><strong><?php echo esc_html(number_format_i18n($s[1])); ?></strong></div>
                                <div class="bap-st-step__bar"><span style="width:<?php echo esc_attr(max(2, min(100, $s[2] * 100))); ?>%;background:<?php echo esc_attr($s[3]); ?>"></span></div>
                                <small><?php echo esc_html(self::pct($s[2])); ?></small>
                            </div>
                        <?php endforeach; ?>
                        <p class="description"><?php esc_html_e('Part des affichages qui mènent à un clic, puis à une inscription.', 'popnova'); ?></p>
                    </section>
                </div>
            <?php endif; ?>

            <section class="bap-pro-card">
                <h2><?php esc_html_e('Par popup', 'popnova'); ?></h2>
                <table class="widefat bap-pro-table bap-st-table">
                    <thead>
                        <tr>
                            <th scope="col"><?php esc_html_e('Popup', 'popnova'); ?></th>
                            <th scope="col" class="num"><?php esc_html_e('Affichages', 'popnova'); ?></th>
                            <th scope="col" class="num"><?php esc_html_e('Clics', 'popnova'); ?></th>
                            <th scope="col" class="num"><?php esc_html_e('Taux de clic', 'popnova'); ?></th>
                            <th scope="col" class="num"><?php esc_html_e('Inscriptions', 'popnova'); ?></th>
                            <th scope="col"><?php esc_html_e('Conversion', 'popnova'); ?></th>
                            <th scope="col" class="num"><?php esc_html_e('Fermetures', 'popnova'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$rows) : ?>
                            <tr><td colspan="7"><?php esc_html_e('Aucun popup publié.', 'popnova'); ?></td></tr>
                        <?php endif; ?>
                        <?php foreach ($rows as $r) :
                            $conv = self::rate($r['conversions'], $r['views']); ?>
                            <tr class="<?php echo $popup_id === $r['id'] ? 'is-current' : ''; ?>">
                                <th scope="row">
                                    <a href="<?php echo esc_url(self::url(['range' => $range, 'from' => $range === 'custom' ? $from : null, 'to' => $range === 'custom' ? $to : null, 'popup_id' => $r['id']])); ?>"><?php echo esc_html($r['title']); ?></a>
                                    <?php if ($r['status'] !== 'publish') : ?><span class="bap-pro-no"><?php esc_html_e('hors ligne', 'popnova'); ?></span><?php endif; ?>
                                </th>
                                <td class="num"><?php echo esc_html(number_format_i18n($r['views'])); ?></td>
                                <td class="num"><?php echo esc_html(number_format_i18n($r['clicks'])); ?></td>
                                <td class="num"><?php echo esc_html(self::pct(self::rate($r['clicks'], $r['views']))); ?></td>
                                <td class="num"><?php echo esc_html(number_format_i18n($r['conversions'])); ?></td>
                                <td>
                                    <div class="bap-st-conv">
                                        <span class="bap-st-conv__bar"><span style="width:<?php echo esc_attr($best_rate > 0 ? round($conv / $best_rate * 100) : 0); ?>%"></span></span>
                                        <strong><?php echo esc_html(self::pct($conv)); ?></strong>
                                    </div>
                                </td>
                                <td class="num"><?php echo esc_html(number_format_i18n($r['closes'])); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <p class="description"><?php esc_html_e('Taux de clic : clics sur un bouton ou un lien du popup, par affichage. Conversion : inscriptions par le formulaire, par affichage. Les visites des membres de l’équipe connectés et des robots ne sont pas comptées.', 'popnova'); ?></p>
            </section>
        </div>
        <?php
    }

    /** Indicator: value, trend against the previous period, small curve. */
    private static function kpi($label, $value, $prev, $hint, $tone, $icon, array $series, $key, $lower_is_better = false) {
        $change = $prev > 0 ? ($value - $prev) / $prev : ($value > 0 ? 1 : 0);
        $good   = $lower_is_better ? $change <= 0 : $change >= 0;
        ?>
        <div class="bap-pro-kpi bap-pro-kpi--<?php echo esc_attr($tone); ?>">
            <div class="bap-pro-kpi__top">
                <span class="bap-pro-kpi__icon dashicons dashicons-<?php echo esc_attr($icon); ?>" aria-hidden="true"></span>
                <span class="bap-pro-kpi__label"><?php echo esc_html($label); ?></span>
                <?php if ($value || $prev) : ?>
                    <span class="bap-st-trend <?php echo $change == 0 ? 'is-flat' : ($good ? 'is-up' : 'is-down'); ?>">
                        <?php echo esc_html(($change > 0 ? '▲ ' : ($change < 0 ? '▼ ' : '')) . number_format_i18n(abs($change) * 100, 0) . ' %'); ?>
                    </span>
                <?php endif; ?>
            </div>
            <strong><?php echo esc_html(number_format_i18n($value)); ?></strong>
            <?php if ($hint !== '') : ?><span class="bap-pro-kpi__hint"><?php echo esc_html($hint); ?></span><?php endif; ?>
            <?php self::sparkline($series, $key); ?>
        </div>
        <?php
    }

    private static function sparkline(array $series, $key) {
        $values = array_values(array_map(function ($d) use ($key) { return (int) $d[$key]; }, $series));
        $n      = count($values);
        if ($n < 2) return;
        $max = max(1, max($values));
        $pts = [];
        foreach ($values as $i => $v) $pts[] = round($i / ($n - 1) * 100, 2) . ',' . round(28 - $v / $max * 26, 2);
        echo '<svg class="bap-st-spark" viewBox="0 0 100 30" preserveAspectRatio="none" aria-hidden="true"><polyline points="0,30 ' . esc_attr(implode(' ', $pts)) . ' 100,30" class="area"/><polyline points="' . esc_attr(implode(' ', $pts)) . '" class="line"/></svg>';
    }

    /** Line chart of views, clicks and signups, drawn in SVG (no script, no external library). */
    private static function chart(array $series, $unit) {
        $w = 760; $h = 260; $left = 48; $right = 12; $top = 14; $bottom = 32;
        $lines = ['views' => '#4f46e5', 'clicks' => '#8b5cf6', 'conversions' => '#db2777'];
        $max   = 1;
        foreach ($series as $d) foreach (array_keys($lines) as $k) $max = max($max, (int) $d[$k]);
        $mag  = pow(10, floor(log10($max)));
        $nice = $mag * (($max / $mag) <= 1 ? 1 : ((($max / $mag) <= 2) ? 2 : ((($max / $mag) <= 5) ? 5 : 10)));
        $n    = count($series);
        $x    = function ($i) use ($n, $w, $left, $right) { return $n > 1 ? $left + $i / ($n - 1) * ($w - $left - $right) : ($left + $w - $right) / 2; };
        $y    = function ($v) use ($h, $top, $bottom, $nice) { return $h - $bottom - ($v / $nice) * ($h - $top - $bottom); };
        $fmt  = $unit === 'month' ? 'M Y' : 'j M';
        $every = max(1, (int) ceil($n / 8));

        echo '<svg class="bap-pro-chart bap-st-lines" viewBox="0 0 ' . (int) $w . ' ' . (int) $h . '" role="img" aria-label="' . esc_attr__('Évolution des affichages, clics et inscriptions', 'popnova') . '">';
        echo '<defs><linearGradient id="bapStArea" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#4f46e5" stop-opacity=".22"/><stop offset="1" stop-color="#4f46e5" stop-opacity="0"/></linearGradient></defs>';
        foreach ([0, 0.25, 0.5, 0.75, 1] as $f) {
            $gy = round($y($nice * $f), 1);
            echo '<line x1="' . (int) $left . '" x2="' . (int) ($w - $right) . '" y1="' . esc_attr($gy) . '" y2="' . esc_attr($gy) . '" class="grid"/>';
            echo '<text x="' . (int) ($left - 8) . '" y="' . esc_attr($gy + 4) . '" text-anchor="end">' . esc_html(number_format_i18n($nice * $f)) . '</text>';
        }
        $days = array_keys($series);
        foreach ($lines as $key => $color) {
            $pts = [];
            $i   = 0;
            foreach ($series as $d) { $pts[] = round($x($i), 1) . ',' . round($y((int) $d[$key]), 1); $i++; }
            if ($key === 'views' && $n > 1) {
                echo '<polygon points="' . esc_attr(round($x(0), 1) . ',' . ($h - $bottom) . ' ' . implode(' ', $pts) . ' ' . round($x($n - 1), 1) . ',' . ($h - $bottom)) . '" fill="url(#bapStArea)"/>';
            }
            echo '<polyline points="' . esc_attr(implode(' ', $pts)) . '" fill="none" stroke="' . esc_attr($color) . '" stroke-width="2.4" stroke-linejoin="round" stroke-linecap="round"/>';
        }
        // Hover zones: one per point, with the three numbers.
        $slot = $n > 1 ? ($w - $left - $right) / ($n - 1) : $w;
        foreach ($days as $i => $day) {
            $d   = $series[$day];
            $lab = wp_date($fmt, strtotime($day . ' 12:00:00'));
            $cx  = round($x($i), 1);
            echo '<g class="pt"><rect x="' . esc_attr(round($cx - $slot / 2, 1)) . '" y="' . (int) $top . '" width="' . esc_attr(round($slot, 1)) . '" height="' . (int) ($h - $top - $bottom) . '" fill="transparent"/>';
            echo '<line x1="' . esc_attr($cx) . '" x2="' . esc_attr($cx) . '" y1="' . (int) $top . '" y2="' . (int) ($h - $bottom) . '" class="cursor"/>';
            foreach ($lines as $key => $color) echo '<circle cx="' . esc_attr($cx) . '" cy="' . esc_attr(round($y((int) $d[$key]), 1)) . '" r="3.5" fill="' . esc_attr($color) . '"/>';
            echo '<title>' . esc_html($lab . ' — ' . __('Affichages', 'popnova') . ' : ' . number_format_i18n($d['views']) . ' · ' . __('Clics', 'popnova') . ' : ' . number_format_i18n($d['clicks']) . ' · ' . __('Inscriptions', 'popnova') . ' : ' . number_format_i18n($d['conversions'])) . '</title></g>';
            if (($i % $every === 0 && $n - 1 - $i >= $every / 2) || $i === $n - 1) {
                echo '<text x="' . esc_attr($cx) . '" y="' . (int) ($h - 10) . '" text-anchor="middle">' . esc_html($lab) . '</text>';
            }
        }
        echo '</svg>';
    }
}
