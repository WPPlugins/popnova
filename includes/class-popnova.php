<?php
namespace BApopUp;

if (!defined('ABSPATH')) exit;

class BApopUp {
    public function init_plugin() {
        self::maybe_upgrade();
        new PostType();
        new Settings();

        if (is_admin()) {
            new Admin();
        }

        add_action('admin_bar_menu', [$this, 'add_admin_bar_item'], 999);
        add_action('wp_enqueue_scripts', [$this, 'enqueue_frontend_assets']);
        add_action('wp_footer', [$this, 'maybe_display_popups']);
    }

    public function add_admin_bar_item($admin_bar) {
        if (!current_user_can(Admin::cap())) return;

        $admin_bar->add_node([
            'id'    => 'popnova',
            'title' => '<span class="ab-icon" style="width:20px;height:20px;margin-top:6px;background:url(' . esc_attr(Admin::menu_icon('#a7aaad')) . ') center/20px no-repeat"></span>',
            'href'  => Admin::url('popnova'),
        ]);

        $nodes = [
            'popnova-new'      => [__('Nouveau popup', 'popnova'), Admin::url('popnova-new')],
            'popnova-all'      => [__('Tableau de bord', 'popnova'), Admin::url('popnova')],
            'popnova-settings' => [__('Réglages', 'popnova'), Admin::url('popnova-settings')],
        ];
        foreach ($nodes as $id => $node) {
            $admin_bar->add_node(['id' => $id, 'parent' => 'popnova', 'title' => esc_html($node[0]), 'href' => $node[1]]);
        }
    }

    public static function maybe_display_popups() {
        $global_settings = get_option('bapopup_settings', ['cookie_duration' => 0]);

        $popups = get_posts([
            'post_type'      => 'popnova',
            'post_status'    => 'publish',
            'posts_per_page' => -1,
        ]);

        $post_type = new PostType();
        $designs   = [];

        foreach ($popups as $popup) {
            if (!$post_type->should_display_popup($popup->ID)) {
                continue;
            }

            do_action('bapopup_before_show', $popup->ID);

            $popup_settings = get_post_meta($popup->ID, '_bapopup_settings', true) ?: [];

            $cookie_duration = !empty($popup_settings['override_cookie']) && isset($popup_settings['cookie_duration'])
                ? $popup_settings['cookie_duration']
                : ($global_settings['cookie_duration'] ?? 0);

            /**
             * Design used for this popup (null = classic rendering).
             */
            $design     = apply_filters('bapopup_design', Design::resolve($popup->ID), $popup->ID);
            $content    = '';
            $ba_classes = '';

            if ($design) {
                $designs[] = $design;
                if ($design['content']['source'] === 'editor') {
                    $content = Design::editor_content($popup->ID);
                }
            } else {
                $content    = Design::editor_content($popup->ID);
                $ba_classes = 'ba_white';
            }
            ?>
            <div class="bapopup-trigger"
                 data-popup-id="<?php echo esc_attr($popup->ID); ?>"
                 data-trigger-type="<?php echo esc_attr($popup_settings['trigger_type'] ?? 'immediate'); ?>"
                 data-delay="<?php echo esc_attr($popup_settings['delay'] ?? '0'); ?>"
                 data-cookie-duration="<?php echo esc_attr($cookie_duration); ?>"
                 data-bg-classes="<?php echo esc_attr($ba_classes); ?>"
                 <?php if (!empty($popup_settings['is_age_verification'])) : ?>
                 data-age-verification="true"
                 data-min-age="<?php echo esc_attr($popup_settings['minimum_age'] ?? 18); ?>"
                 <?php endif; ?>
                 <?php if ($design) : ?>
                 data-design="<?php echo esc_attr(wp_json_encode($design)); ?>"
                 <?php endif; ?>>
                <div class="bapopup-content" style="display: none;">
                    <?php
                    // Post content rendered through the standard "the_content" filters, like any post.
                    echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                    ?>
                </div>
            </div>
            <?php
            do_action('bapopup_after_show', $popup->ID);
        }

        // Google Fonts used by the displayed designs (printed in the footer).
        if ($designs) {
            $fonts_url = Design::google_fonts_url($designs);
            if ($fonts_url) {
                wp_enqueue_style('popnova-fonts', $fonts_url, [], null); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- the Google Fonts URL is versioned by Google.
            }
        }
    }

    public function enqueue_frontend_assets() {
        wp_enqueue_style('popnova-style', BAPOPUP_URL . 'assets/css/popnova.css', [], BAPOPUP_VERSION);
        wp_enqueue_script('popnova-render', BAPOPUP_URL . 'assets/js/popnova-render.js', [], BAPOPUP_VERSION, true);
        wp_enqueue_script('popnova-script', BAPOPUP_URL . 'assets/js/popnova.js', ['jquery', 'popnova-render'], BAPOPUP_VERSION, true);

        wp_localize_script('popnova-script', 'bapopupVars', [
            'fonts' => array_map(function ($f) { return $f['stack']; }, Design::fonts()),
        ]);

        /** Fires after the front-end popup scripts are enqueued ("popnova-render", "popnova-script"). */
        do_action('bapopup_enqueue_frontend');
    }

    /**
     * Popnova 5.7: popups were stored with the post type "bapopup", now "popnova".
     * Runs once per site; the popups keep their ID, design, settings and statistics.
     */
    public static function maybe_upgrade() {
        if (version_compare((string) get_option('bapopup_db_version', '0'), '5.7', '>=')) return;
        global $wpdb;
        // phpcs:disable WordPress.DB.DirectDatabaseQuery -- one-time rename of the post type, then the post caches are cleared.
        $ids = $wpdb->get_col($wpdb->prepare("SELECT ID FROM {$wpdb->posts} WHERE post_type = %s", 'bapopup'));
        if ($ids) {
            $wpdb->query($wpdb->prepare("UPDATE {$wpdb->posts} SET post_type = %s WHERE post_type = %s", 'popnova', 'bapopup'));
            foreach ($ids as $id) clean_post_cache((int) $id);
        }
        // phpcs:enable
        update_option('bapopup_db_version', '5.7', true);
    }

    public static function activate() {
        self::maybe_upgrade();
        delete_option('bapopup_uninstall_type');

        // add_option() does nothing if the option exists: settings survive a deactivate / reactivate.
        add_option('bapopup_settings', [
            'cookie_duration' => 0,
        ]);
    }
}
