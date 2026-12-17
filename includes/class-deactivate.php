<?php
namespace BApopUp;

if (!defined('ABSPATH')) exit;

/**
 * "Deactivate" link on the Plugins screen: asks whether the plugin's data should be kept or removed.
 */
class Deactivate {
    public static function init() {
        if (!is_admin()) return;

        add_filter('plugin_action_links_' . plugin_basename(BAPOPUP_FILE), [self::class, 'add_deactivate_link']);
        add_action('admin_enqueue_scripts', [self::class, 'enqueue']);
        add_action('admin_footer-plugins.php', [self::class, 'add_deactivate_popup']);
    }

    public static function add_deactivate_link($links) {
        if (isset($links['deactivate'])) {
            $links['deactivate'] = str_replace('<a', '<a class="bapopup-deactivate-link"', $links['deactivate']);
        }
        return $links;
    }

    public static function enqueue($hook) {
        if ($hook !== 'plugins.php') return;

        wp_enqueue_style('popnova-deactivate', BAPOPUP_URL . 'assets/css/deactivate.css', [], BAPOPUP_VERSION);
        wp_enqueue_script('popnova-deactivate', BAPOPUP_URL . 'assets/js/deactivate.js', ['jquery'], BAPOPUP_VERSION, true);
        wp_localize_script('popnova-deactivate', 'bapopupDeactivate', [
            'ajax'  => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('bapopup_deactivate'),
        ]);
    }

    public static function add_deactivate_popup() {
        ?>
        <div id="bapopup-deactivate-modal" style="display: none;">
            <div class="bapopup-modal-content">
                <h3><?php esc_html_e('Désactiver Popnova', 'popnova'); ?></h3>
                <p><?php esc_html_e('Supprimer toutes les données de Popnova à la désactivation ?', 'popnova'); ?></p>

                <div class="uninstall-options">
                    <label>
                        <input type="radio" name="bapopup_uninstall_type" value="complete">
                        <?php esc_html_e('Oui, supprimer toutes les données', 'popnova'); ?>
                    </label>
                    <label>
                        <input type="radio" name="bapopup_uninstall_type" value="keep" checked>
                        <?php esc_html_e('Non, garder les données', 'popnova'); ?>
                    </label>
                </div>

                <div class="button-group">
                    <button type="button" class="button-primary" id="bapopup-deactivate-submit"><?php esc_html_e('Désactiver', 'popnova'); ?></button>
                    <button type="button" class="button-secondary" id="bapopup-deactivate-cancel"><?php esc_html_e('Annuler', 'popnova'); ?></button>
                </div>
            </div>
        </div>
        <?php
    }



    /** Deletes every popup, setting and cached value of the plugin. */
    public static function force_cleanup() {
        global $wpdb;

        $popups = get_posts([
            'post_type'   => 'popnova',
            'numberposts' => -1,
            'post_status' => ['any', 'trash', 'auto-draft'],
            'fields'      => 'ids',
        ]);
        foreach ($popups as $popup_id) {
            wp_delete_post($popup_id, true);
        }

        // phpcs:disable WordPress.DB.DirectDatabaseQuery -- one-time cleanup of the plugin's own rows, nothing to cache.
        $wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->postmeta} WHERE meta_key LIKE %s", $wpdb->esc_like('_bapopup') . '%'));
        foreach (['bapopup', '_transient_bapopup', '_transient_timeout_bapopup'] as $prefix) {
            $wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like($prefix) . '%'));
        }
        foreach (['bapopup_subscribers', 'bapopup_stats'] as $table) {
            $wpdb->query('DROP TABLE IF EXISTS ' . esc_sql($wpdb->prefix . $table)); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.SchemaChange -- the plugin's own tables, names built from the prefix.
        }
        // phpcs:enable

        wp_cache_flush();
    }
}
