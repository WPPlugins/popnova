<?php
namespace BApopUp;

if (!defined('ABSPATH')) exit;

/**
 * Admin interface: menu, dashboard, template gallery, visual designer, settings and AJAX endpoints.
 */
class Admin {
    const NONCE = 'bapopup_nonce';

    private $hooks = [];

    public function __construct() {
        add_action('admin_menu', [$this, 'register_menu']);
        add_filter('parent_file', [$this, 'parent_file']);
        add_filter('submenu_file', [$this, 'submenu_file'], 10, 2);
        add_filter('admin_body_class', [$this, 'body_class']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_assets']);
        add_action('load-post-new.php', [$this, 'redirect_new_popup']);
        add_action('load-edit.php', [$this, 'redirect_popup_list']);
        add_action('admin_menu', [self::class, 'redirect_old_addresses'], 0); // Before WordPress refuses an unknown page.

        add_action('wp_ajax_bapopup_save_design', [$this, 'ajax_save_design']);
        add_action('wp_ajax_bapopup_create_popup', [$this, 'ajax_create_popup']);
        add_action('wp_ajax_bapopup_save_preset', [$this, 'ajax_save_preset']);
        add_action('wp_ajax_bapopup_delete_preset', [$this, 'ajax_delete_preset']);
        add_action('wp_ajax_bapopup_import', [$this, 'ajax_import']);
        add_action('wp_ajax_bapopup_reset_site_design', [$this, 'ajax_reset_site_design']);
        add_action('wp_ajax_bapopup_save_settings', [$this, 'ajax_save_settings']);
    }

    /** "Liste des popups" menu entry: the "Vos popups" section of the plugin dashboard. */
    const LIST_SLUG = 'admin.php?page=popnova#vos-popups';

    /**
     * The WordPress list screen (edit.php?post_type=popnova) is replaced by the dashboard.
     * Filtered views (trash, drafts, search) and bulk actions stay reachable.
     */
    public function redirect_popup_list() {
        $post_type = isset($_GET['post_type']) ? sanitize_key(wp_unslash($_GET['post_type'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification
        // Read-only check of the current screen: nothing is changed, no nonce needed.
        if ($post_type !== 'popnova' || isset($_GET['post_status']) || isset($_GET['action']) || isset($_GET['s'])) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            return;
        }
        wp_safe_redirect(self::url('popnova') . '#vos-popups');
        exit;
    }

    /**
     * Addresses used before Popnova 5.7 (admin.php?page=bapopup…, edit.php?post_type=bapopup):
     * bookmarks and old links lead to the same screen at its new address.
     */
    public static function redirect_old_addresses() {
        // phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only redirect.
        $page = isset($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : '';
        $type = isset($_GET['post_type']) ? sanitize_key(wp_unslash($_GET['post_type'])) : '';
        // phpcs:enable
        if (preg_match('/^bapopup(-[a-z-]+)?$/', $page, $m)) {
            wp_safe_redirect(add_query_arg('page', 'popnova' . ($m[1] ?? '')));
            exit;
        }
        if ($type === 'bapopup') {
            wp_safe_redirect(add_query_arg('post_type', 'popnova'));
            exit;
        }
    }

    /** Popnova logo in colour (header of the plugin screens). */
    public static function logo_svg($size = 34) {
        $id = 'bapl' . wp_rand(100, 999);
        return '<svg width="' . (int) $size . '" height="' . (int) $size . '" viewBox="0 0 64 64" aria-hidden="true" focusable="false">'
            . '<defs><linearGradient id="' . $id . '" x1="6" y1="2" x2="60" y2="64" gradientUnits="userSpaceOnUse"><stop stop-color="#4338ca"/><stop offset=".55" stop-color="#7c3aed"/><stop offset="1" stop-color="#ec4899"/></linearGradient></defs>'
            . '<rect width="64" height="64" rx="16" fill="url(#' . $id . ')"/>'
            . '<rect x="11" y="23" width="30" height="28" rx="6" fill="#fff" fill-opacity=".26"/><rect x="21" y="13" width="32" height="28" rx="6.5" fill="#fff"/>'
            . '<rect x="26.5" y="19.5" width="14" height="3.4" rx="1.7" fill="#4338ca"/><rect x="26.5" y="25.6" width="21" height="2.4" rx="1.2" fill="#c7d2fe"/><rect x="26.5" y="31.8" width="11" height="4.6" rx="2.3" fill="#ec4899"/>'
            . '<path d="M15 8.5c.5 3.1 1.7 4.4 4.8 4.9-3.1.5-4.3 1.8-4.8 4.9-.5-3.1-1.7-4.4-4.8-4.9 3.1-.5 4.3-1.8 4.8-4.9z" fill="#fff"/></svg>';
    }

    /**
     * One-colour logo for the WordPress menu (WordPress paints it in the menu colours):
     * the rounded square with the popup card cut out of it.
     */
    public static function menu_icon($color = 'black') {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><path fill="' . preg_replace('/[^#a-z0-9]/i', '', (string) $color) . '" fill-rule="evenodd" d="M5 1h10a4 4 0 0 1 4 4v10a4 4 0 0 1-4 4H5a4 4 0 0 1-4-4V5a4 4 0 0 1 4-4zm2.6 3.4a1.6 1.6 0 0 0-1.6 1.6v5.2a1.6 1.6 0 0 0 1.6 1.6h7.6a1.6 1.6 0 0 0 1.6-1.6V6a1.6 1.6 0 0 0-1.6-1.6H7.6zm1 2h4.4v1.1H8.6V6.4zm0 2.2h6v.8h-6v-.8zm0 1.8h3v1.3h-3v-1.3zM3.6 8.4v6.2a1.4 1.4 0 0 0 1.4 1.4h7.2v-1.2H5a.3.3 0 0 1-.3-.3V8.4H3.6z"/></svg>';
        // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- data URI of the menu icon, the format WordPress expects.
        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }

    public static function cap() {
        $settings = get_option('bapopup_settings', []);
        return !empty($settings['allow_editors']) ? 'edit_pages' : 'manage_options';
    }

    public static function url($page, $args = []) {
        return add_query_arg(array_merge(['page' => $page], $args), admin_url('admin.php'));
    }

    public static function designer_url($popup_id) {
        return self::url('popnova-designer', ['popup' => (int) $popup_id]);
    }

    /* ------------------------------------------------------------------ */
    /*  Menu                                                               */
    /* ------------------------------------------------------------------ */

    public function register_menu() {
        $cap = self::cap();

        $this->hooks['dashboard'] = add_menu_page(
            'Popnova', 'Popnova', $cap, 'popnova',
            [$this, 'page_dashboard'], self::menu_icon()
        );
        add_submenu_page('popnova', __('Tableau de bord', 'popnova'), __('Tableau de bord', 'popnova'), $cap, 'popnova', [$this, 'page_dashboard']);
        $this->hooks['new'] = add_submenu_page('popnova', __('Nouveau popup', 'popnova'), __('Nouveau popup', 'popnova'), $cap, 'popnova-new', [$this, 'page_new']);
        add_submenu_page('popnova', __('Liste des popups', 'popnova'), __('Liste des popups', 'popnova'), $cap, self::LIST_SLUG);
        $this->hooks['settings'] = add_submenu_page('popnova', __('Réglages', 'popnova'), __('Réglages', 'popnova'), 'manage_options', 'popnova-settings', [$this, 'page_settings']);
        // Hidden page (empty parent): reachable via admin.php?page=popnova-designer but not listed in the menu.
        // Note: removing it with remove_submenu_page() would break WordPress' page lookup ("not allowed" error).
        $this->hooks['designer'] = add_submenu_page('', __('Éditeur visuel', 'popnova'), __('Éditeur visuel', 'popnova'), $cap, 'popnova-designer', [$this, 'page_popup_designer']);
        // Site design: hidden from the menu, still reachable by URL (used by the designer's links).
        $this->hooks['site'] = add_submenu_page('', __('Design du site', 'popnova'), __('Design du site', 'popnova'), $cap, 'popnova-site-design', [$this, 'page_site_design']);

        // Pages without a parent get no title from WordPress (empty <title>, PHP 8.1 deprecation notice).
        $titles = [
            'designer' => __('Éditeur visuel', 'popnova'),
            'site'     => __('Design du site', 'popnova'),
        ];
        foreach ($titles as $key => $page_title) {
            add_action('load-' . $this->hooks[$key], function () use ($page_title) {
                $GLOBALS['title'] = $page_title; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- WordPress leaves it empty for hidden pages.
            });
        }
    }

    public function parent_file($parent_file) {
        global $typenow, $plugin_page;
        if ($typenow === 'popnova' || in_array($plugin_page, ['popnova-designer', 'popnova-site-design'], true)) {
            return 'popnova';
        }
        return $parent_file;
    }

    public function submenu_file($submenu_file, $parent_file) {
        global $typenow, $pagenow, $plugin_page;
        if (in_array($plugin_page, ['popnova-designer', 'popnova-site-design'], true)) return 'popnova';
        if ($typenow === 'popnova') {
            return $pagenow === 'edit.php' ? self::LIST_SLUG : 'popnova';
        }
        return $submenu_file;
    }

    public function body_class($classes) {
        $screen = get_current_screen();
        if (!$screen) return $classes;
        if (in_array($screen->id, [$this->hooks['designer'] ?? '', $this->hooks['site'] ?? ''], true)) {
            $classes .= ' bap-designer-screen';
        }
        if (in_array($screen->id, $this->hooks, true) || $screen->post_type === 'popnova') {
            $classes .= ' bap-screen';
        }
        return $classes;
    }

    /** New popups are created from the template gallery: send the WordPress "Add New" screen there. */
    public function redirect_new_popup() {
        $post_type = isset($_GET['post_type']) ? sanitize_key(wp_unslash($_GET['post_type'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification
        if ($post_type === 'popnova') {
            wp_safe_redirect(self::url('popnova-new'));
            exit;
        }
    }

    /* ------------------------------------------------------------------ */
    /*  Assets                                                             */
    /* ------------------------------------------------------------------ */

    public static function base_data() {
        $fonts = [];
        foreach (Design::fonts() as $key => $f) {
            $fonts[$key] = ['label' => $f['label'], 'stack' => $f['stack'], 'google' => $f['google']];
        }
        return [
            'ajax'       => admin_url('admin-ajax.php'),
            'nonce'      => wp_create_nonce(self::NONCE),
            'defaults'   => Design::defaults(),
            'fonts'      => $fonts,
            'img'        => BAPOPUP_URL . 'assets/img/templates/',
            'siteDesign' => Design::get_site_design(),
            'presets'    => Design::get_presets(),
            'urls'       => [
                'dashboard'  => self::url('popnova'),
                'newPopup'   => self::url('popnova-new'),
                'siteDesign' => self::url('popnova-site-design'),
                'designer'   => self::url('popnova-designer'),
                'settings'   => self::url('popnova-settings'),
            ],
        ];
    }

    public static function enqueue_common() {
        wp_enqueue_style('popnova-front', BAPOPUP_URL . 'assets/css/popnova.css', [], BAPOPUP_VERSION);
        wp_enqueue_style('popnova-admin', BAPOPUP_URL . 'assets/css/admin.css', ['popnova-front'], BAPOPUP_VERSION);
        wp_enqueue_script('popnova-render', BAPOPUP_URL . 'assets/js/popnova-render.js', [], BAPOPUP_VERSION, true);
        wp_enqueue_script('popnova-templates', BAPOPUP_URL . 'assets/js/templates.js', [], BAPOPUP_VERSION, true);
        wp_enqueue_script('popnova-admin', BAPOPUP_URL . 'assets/js/admin.js', ['jquery', 'popnova-render', 'popnova-templates'], BAPOPUP_VERSION, true);
        wp_localize_script('popnova-admin', 'BApopupAdmin', self::base_data());
        // Backward compatibility with the status toggle script.
        wp_localize_script('popnova-admin', 'bapopupVars', ['nonce' => wp_create_nonce(self::NONCE)]);
    }

    public function enqueue_assets($hook) {
        $screen = get_current_screen();
        $is_popup_screen = $screen && $screen->post_type === 'popnova' && in_array($hook, ['post.php', 'post-new.php', 'edit.php'], true);

        if (!$is_popup_screen && !in_array($hook, $this->hooks, true)) {
            return;
        }

        self::enqueue_common();

        // Template gallery: image-only templates let you import the image before creating the popup.
        if ($hook === ($this->hooks['new'] ?? '')) {
            wp_enqueue_media();
        }

        $is_designer = in_array($hook, [$this->hooks['designer'] ?? '', $this->hooks['site'] ?? ''], true);
        if ($is_designer) {
            wp_enqueue_media();
            wp_enqueue_style('popnova-designer', BAPOPUP_URL . 'assets/css/designer.css', ['popnova-admin'], BAPOPUP_VERSION);
            wp_enqueue_script('popnova-designer', BAPOPUP_URL . 'assets/js/designer.js', ['popnova-admin'], BAPOPUP_VERSION, true);
        }

        /**
         * Fires after the plugin's admin scripts are enqueued (they depend on "popnova-render").
         *
         * @param string $hook        Current admin page hook.
         * @param bool   $is_designer Whether the visual editor is shown.
         */
        do_action('bapopup_admin_enqueue', $hook, $is_designer);
    }

    /* ------------------------------------------------------------------ */
    /*  Shared layout                                                      */
    /* ------------------------------------------------------------------ */

    /** "Créer avec l’IA" button. */
    public static function ai_button() {
        return '<a class="bap-btn-ui bap-btn-ui--ai" href="' . esc_url(self::url('popnova-ai')) . '"><span class="dashicons dashicons-superhero-alt"></span>'
            . esc_html__('Créer avec l’IA', 'popnova')
            . '</a>';
    }

    private function header($active, $title, $subtitle = '', $actions = '') {
        $nav = [
            'dashboard' => [__('Tableau de bord', 'popnova'), self::url('popnova'), 'dashicons-screenoptions'],
            'new'       => [__('Modèles', 'popnova'), self::url('popnova-new'), 'dashicons-layout'],
            'settings'  => [__('Réglages', 'popnova'), self::url('popnova-settings'), 'dashicons-admin-generic'],
        ];
        ?>
        <div class="bap-topbar">
            <a class="bap-brand" href="<?php echo esc_url(self::url('popnova')); ?>">
                <span class="bap-brand__mark"><?php echo self::logo_svg(34); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed SVG markup. ?></span>
                <span class="bap-brand__name">Popnova <small>v<?php echo esc_html(BAPOPUP_VERSION); ?></small></span>
            </a>
            <nav class="bap-nav" aria-label="Popnova">
                <?php foreach ($nav as $key => $item) :
                    if ($key === 'settings' && !current_user_can('manage_options')) continue; ?>
                    <a href="<?php echo esc_url($item[1]); ?>" class="<?php echo $active === $key ? 'is-active' : ''; ?>">
                        <span class="dashicons <?php echo esc_attr($item[2]); ?>"></span><?php echo esc_html($item[0]); ?>
                    </a>
                <?php endforeach; ?>
            </nav>
        </div>
        <div class="bap-page-head">
            <div>
                <h1><?php echo esc_html($title); ?></h1>
                <?php if ($subtitle) : ?><p><?php echo esc_html($subtitle); ?></p><?php endif; ?>
            </div>
            <?php if ($actions) : ?><div class="bap-page-head__actions"><?php echo $actions; // phpcs:ignore -- built from escaped parts ?></div><?php endif; ?>
        </div>
        <hr class="wp-header-end">
        <?php
    }

    private static function trigger_label($type) {
        $labels = [
            'immediate'   => __('Immédiat', 'popnova'),
            'delay'       => __('Après un délai', 'popnova'),
            'scroll'      => __('Au défilement', 'popnova'),
            'exit_intent' => __('Intention de sortie', 'popnova'),
        ];
        return $labels[$type] ?? $labels['immediate'];
    }

    private static function location_label($popup_id) {
        $display = get_post_meta($popup_id, '_bapopup_display', true);
        $locations = is_array($display) && isset($display['locations']) ? (array) $display['locations'] : [];
        if (!$locations) return __('Aucun emplacement', 'popnova');
        if (in_array('everywhere', $locations, true)) return __('Tout le site', 'popnova');
        $labels = [];
        $pages = 0;
        foreach ($locations as $loc) {
            if ($loc === 'home') $labels[] = __('Accueil', 'popnova');
            elseif ($loc === 'posts') $labels[] = __('Articles', 'popnova');
            elseif ($loc === 'pages') $labels[] = __('Pages', 'popnova');
            elseif (strpos($loc, 'page_') === 0) $pages++;
        }
        if ($pages) {
            /* translators: %d: number of pages */
            $labels[] = sprintf(_n('%d page', '%d pages', $pages, 'popnova'), $pages);
        }
        return implode(', ', $labels);
    }

    /* ------------------------------------------------------------------ */
    /*  Dashboard                                                          */
    /* ------------------------------------------------------------------ */

    public function page_dashboard() {
        $popups = get_posts([
            'post_type'      => 'popnova',
            'post_status'    => ['publish', 'draft', 'pending', 'future', 'private'],
            'posts_per_page' => -1,
            'orderby'        => 'modified',
            'order'          => 'DESC',
        ]);

        $stats =['total' => count($popups), 'active' => 0, 'draft' => 0];
        foreach ($popups as $p) {
            $s = get_post_meta($p->ID, '_bapopup_settings', true) ?: [];
            $enabled = isset($s['enabled']) ? (bool) $s['enabled'] : true;
            if ($p->post_status === 'publish' && $enabled) $stats['active']++;
            if ($p->post_status !== 'publish') $stats['draft']++;
        }

        $actions = self::ai_button() . '<a class="bap-btn-ui bap-btn-ui--primary" href="' . esc_url(self::url('popnova-new')) . '"><span class="dashicons dashicons-plus-alt2"></span>' . esc_html__('Nouveau popup', 'popnova') . '</a>';
        ?>
        <div class="wrap bap-wrap">
            <?php $this->header('dashboard', __('Tableau de bord', 'popnova'), __('Créez, personnalisez et pilotez tous les popups de ce site.', 'popnova'), $actions); ?>

            <div class="bap-stats">
                <?php
                $cards = [
                    ['total', __('Popups', 'popnova'), 'dashicons-admin-page', 'indigo'],
                    ['active', __('Actifs en ligne', 'popnova'), 'dashicons-visibility', 'green'],
                    ['draft', __('Brouillons', 'popnova'), 'dashicons-edit-page', 'amber'],                ];
                foreach ($cards as $c) : ?>
                    <div class="bap-stat bap-stat--<?php echo esc_attr($c[3]); ?>">
                        <span class="bap-stat__icon dashicons <?php echo esc_attr($c[2]); ?>"></span>
                        <div>
                            <strong><?php echo (int) $stats[$c[0]]; ?></strong>
                            <span><?php echo esc_html($c[1]); ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="bap-section-head" id="vos-popups">
                <h2><?php esc_html_e('Vos popups', 'popnova'); ?></h2>
                <?php if ($popups) : ?>
                    <div class="bap-search">
                        <span class="dashicons dashicons-search"></span>
                        <input type="search" id="bap-popup-search" placeholder="<?php esc_attr_e('Rechercher un popup…', 'popnova'); ?>">
                    </div>
                <?php endif; ?>
            </div>

            <?php if (!$popups) : ?>
                <div class="bap-empty bap-card">
                    <div class="bap-empty__art"><span class="dashicons dashicons-welcome-view-site"></span></div>
                    <h3><?php esc_html_e('Aucun popup pour le moment', 'popnova'); ?></h3>
                    <p><?php esc_html_e('Partez d’un modèle professionnel et personnalisez-le en quelques clics.', 'popnova'); ?></p>
                    <a class="bap-btn-ui bap-btn-ui--primary" href="<?php echo esc_url(self::url('popnova-new')); ?>"><?php esc_html_e('Créer mon premier popup', 'popnova'); ?></a>
                </div>
            <?php else : ?>
                <div class="bap-popups-grid">
                    <?php foreach ($popups as $p) {
                        $this->popup_card($p);
                    } ?>
                </div>
                <?php
                // Pages offered in the settings modal.
                wp_localize_script('popnova-admin', 'BApopupPages', self::pages_list());
                ?>
            <?php endif; ?>
        </div>
        <?php
    }

    private function popup_card($p) {
        $settings = get_post_meta($p->ID, '_bapopup_settings', true) ?: [];
        $enabled  = isset($settings['enabled']) ? (bool) $settings['enabled'] : true;
        $source   = Design::source_label($p->ID);
        $design   = Design::resolve($p->ID);
        $status   = get_post_status_object($p->post_status);
        $title    = $p->post_title !== '' ? $p->post_title : __('(sans titre)', 'popnova');
        $source_labels = [
            'custom'  => __('Design personnalisé', 'popnova'),
            'site'    => __('Design du site', 'popnova'),
            'classic' => __('Affichage classique', 'popnova'),
        ];
        ?>
        <article class="bap-popup-card" data-id="<?php echo (int) $p->ID; ?>" data-search="<?php echo esc_attr(strtolower($title)); ?>"
                 data-settings="<?php echo esc_attr(wp_json_encode(self::settings_payload($p))); ?>">
            <a class="bap-thumb" href="<?php echo esc_url(self::designer_url($p->ID)); ?>"
               data-design="<?php echo esc_attr(wp_json_encode($design)); ?>"
               data-source="<?php echo esc_attr($source); ?>"
               data-editor="<?php echo $design && $design['content']['source'] === 'editor' ? '1' : '0'; ?>">
                <span class="bap-thumb__hover"><span class="dashicons dashicons-admin-customizer"></span><?php esc_html_e('Ouvrir l’éditeur visuel', 'popnova'); ?></span>
            </a>
            <div class="bap-popup-card__body">
                <div class="bap-popup-card__title">
                    <h3><a href="<?php echo esc_url(self::designer_url($p->ID)); ?>" data-card="title"><?php echo esc_html($title); ?></a></h3>
                    <label class="bap-toggle" title="<?php esc_attr_e('Activer / désactiver', 'popnova'); ?>">
                        <input type="checkbox" class="bapopup-status-toggle" data-post-id="<?php echo (int) $p->ID; ?>" <?php checked($enabled); ?>>
                        <span></span>
                    </label>
                </div>
                <div class="bap-chips">
                    <span class="bap-chip bap-chip--<?php echo $p->post_status === 'publish' ? 'green' : 'amber'; ?>" data-card="status"><?php echo esc_html($status ? $status->label : $p->post_status); ?></span>
                    <span class="bap-chip"><span class="dashicons dashicons-controls-play"></span><span data-card="trigger"><?php echo esc_html(self::trigger_label($settings['trigger_type'] ?? 'immediate')); ?></span></span>
                    <span class="bap-chip"><span class="dashicons dashicons-location"></span><span data-card="location"><?php echo esc_html(self::location_label($p->ID)); ?></span></span>
                    <span class="bap-chip bap-chip--<?php echo esc_attr($source); ?>"><span class="dashicons dashicons-admin-appearance"></span><?php echo esc_html($source_labels[$source]); ?></span>
                </div>
            </div>
            <div class="bap-popup-card__actions">
                <a class="bap-btn-ui bap-btn-ui--primary bap-btn-ui--sm" href="<?php echo esc_url(self::designer_url($p->ID)); ?>"><span class="dashicons dashicons-admin-customizer"></span><?php esc_html_e('Design', 'popnova'); ?></a>
                <button type="button" class="bap-btn-ui bap-btn-ui--ghost bap-btn-ui--sm" data-bap-settings><span class="dashicons dashicons-admin-settings"></span><?php esc_html_e('Réglages', 'popnova'); ?></button>
                <span class="bap-popup-card__icons">
                    <a class="bap-icon-btn bap-icon-btn--danger" href="<?php echo esc_url(get_delete_post_link($p->ID)); ?>" title="<?php esc_attr_e('Mettre à la corbeille', 'popnova'); ?>" onclick="return confirm('<?php echo esc_js(__('Mettre ce popup à la corbeille ?', 'popnova')); ?>');"><span class="dashicons dashicons-trash"></span></a>
                </span>
            </div>
        </article>
        <?php
    }

    /* ------------------------------------------------------------------ */
    /*  Template gallery / new popup                                       */
    /* ------------------------------------------------------------------ */

    public function page_new() {
        ?>
        <div class="wrap bap-wrap">
            <?php $this->header('new', __('Bibliothèque de modèles', 'popnova'), __('Choisissez un point de départ, vous pourrez tout personnaliser ensuite dans l’éditeur visuel.', 'popnova'), self::ai_button()); ?>

            <div class="bap-start-row">
                <button type="button" class="bap-start-card" data-bap-create="site">
                    <span class="bap-start-card__icon dashicons dashicons-art"></span>
                    <strong><?php esc_html_e('Utiliser le design du site', 'popnova'); ?></strong>
                    <span><?php esc_html_e('Part du style défini pour ce site, entièrement personnalisable.', 'popnova'); ?></span>
                </button>
            </div>

            <div class="bap-section-head">
                <h2><?php esc_html_e('Modèles prêts à l’emploi', 'popnova'); ?></h2>
                <div class="bap-filters" id="bap-template-filters"></div>
            </div>
            <div class="bap-template-grid" id="bap-template-grid" data-context="create"></div>
        </div>
        <?php
    }

    /* ------------------------------------------------------------------ */
    /*  Designer                                                           */
    /* ------------------------------------------------------------------ */

    public function page_site_design() {
        $this->render_designer('site', 0);
    }

    public function page_popup_designer() {
        $popup_id = isset($_GET['popup']) ? absint($_GET['popup']) : 0; // phpcs:ignore WordPress.Security.NonceVerification
        $popup = $popup_id ? get_post($popup_id) : null;

        if (!$popup || $popup->post_type !== 'popnova' || !current_user_can('edit_post', $popup_id)) {
            echo '<div class="wrap bap-wrap">';
            $this->header('dashboard', __('Éditeur visuel', 'popnova'));
            echo '<div class="bap-empty bap-card"><h3>' . esc_html__('Popup introuvable', 'popnova') . '</h3><p><a class="bap-btn-ui bap-btn-ui--primary" href="' . esc_url(self::url('popnova')) . '">' . esc_html__('Retour au tableau de bord', 'popnova') . '</a></p></div></div>';
            return;
        }
        $this->render_designer('popup', $popup_id);
    }

    private function render_designer($target, $popup_id) {
        $site = Design::get_site_design();
        $data = [
            'target'     => $target,
            'siteDesign' => $site,
        ];

        if ($target === 'popup') {
            $meta = Design::get_popup_meta($popup_id);
            $status = get_post_status_object(get_post_status($popup_id));

            // Popups created before the designer keep their WordPress content.
            $design = $meta['design'] ?: Design::with_content($site ?: Design::defaults(), Design::legacy_content());

            $data += [
                'popupId'       => $popup_id,
                'title'         => get_the_title($popup_id),
                'status'        => $status ? $status->label : '',
                'mode'          => $meta['design'] ? $meta['mode'] : ($site ? 'site' : 'custom'),
                'hasDesign'     => (bool) $meta['design'],
                'design'        => $design,
                'editorContent' => wp_kses_post(Design::editor_content($popup_id)),
                'editUrl'       => get_edit_post_link($popup_id, 'raw'),
                // "Réglages d'affichage du popup" modal (same as the dashboard).
                'settings'      => self::settings_payload(get_post($popup_id)),
            ];
            wp_localize_script('popnova-admin', 'BApopupPages', self::pages_list());
        } else {
            $data += [
                'title'  => __('Design du site', 'popnova'),
                'design' => $site ?: Design::defaults(),
                'isNew'  => !$site,
                'site'   => get_bloginfo('name'),
            ];
        }

        wp_localize_script('popnova-designer', 'BApopupDesigner', $data);
        ?>
        <div id="bap-designer" class="bap-designer" aria-live="polite">
            <div class="bap-designer__loading"><span class="spinner is-active"></span></div>
        </div>
        <?php
    }

    /* ------------------------------------------------------------------ */
    /*  Settings                                                           */
    /* ------------------------------------------------------------------ */

    public function page_settings() {
        $options  = get_option('bapopup_settings', ['cookie_duration' => 0]);
        $duration = isset($options['cookie_duration']) ? (string) $options['cookie_duration'] : '0';
        $durations = [
            '0' => __('À chaque visite', 'popnova'), '0.021' => __('30 minutes', 'popnova'), '0.042' => __('1 heure', 'popnova'),
            '0.167' => __('4 heures', 'popnova'), '1' => __('1 jour', 'popnova'), '7' => __('1 semaine', 'popnova'),
            '30' => __('1 mois', 'popnova'), '365' => __('1 an', 'popnova'),
        ];
        ?>
        <div class="wrap bap-wrap">
            <?php $this->header('settings', __('Réglages', 'popnova'), __('Options générales, langue et outils d’import / export.', 'popnova')); ?>
            <?php settings_errors(); ?>

            <form method="post" action="options.php" id="bapopupSettings" class="bap-settings">
                <?php settings_fields('bapopup_options'); ?>

                <section class="bap-card bap-settings__section">
                    <header><span class="dashicons dashicons-admin-generic"></span><div><h2><?php esc_html_e('Général', 'popnova'); ?></h2><p><?php esc_html_e('Comportement global des popups sur ce site.', 'popnova'); ?></p></div></header>

                    <div class="bap-setting-row">
                        <div>
                            <strong><?php esc_html_e('Langue de l’interface', 'popnova'); ?></strong>
                            <p><?php esc_html_e('Langue des écrans de Popnova dans l’administration. Les textes de vos popups ne changent pas.', 'popnova'); ?></p>
                        </div>
                        <?php $language = isset($options['language']) ? (string) $options['language'] : 'auto'; ?>
                        <select name="bapopup_settings[language]" class="bap-select">
                            <option value="auto" <?php selected($language, 'auto'); ?>><?php esc_html_e('Automatique (langue de WordPress)', 'popnova'); ?></option>
                            <option value="fr" <?php selected($language, 'fr'); ?>>Français</option>
                            <option value="en" <?php selected($language, 'en'); ?>>English</option>
                        </select>
                    </div>

                    <div class="bap-setting-row">
                        <div>
                            <strong><?php esc_html_e('Autoriser les éditeurs', 'popnova'); ?></strong>
                            <p><?php esc_html_e('Les utilisateurs ayant le rôle « Éditeur » peuvent gérer les popups.', 'popnova'); ?></p>
                        </div>
                        <label class="bap-toggle">
                            <input type="checkbox" name="bapopup_settings[allow_editors]" value="1" <?php checked(!empty($options['allow_editors'])); ?>>
                            <span></span>
                        </label>
                    </div>

                    <div class="bap-setting-row">
                        <div>
                            <strong><?php esc_html_e('Fréquence d’affichage', 'popnova'); ?></strong>
                            <p><?php esc_html_e('Délai avant qu’un même visiteur revoie un popup (modifiable par popup).', 'popnova'); ?></p>
                        </div>
                        <select name="bapopup_settings[cookie_duration]" class="bap-select">
                            <?php foreach ($durations as $value => $label) : ?>
                                <option value="<?php echo esc_attr($value); ?>" <?php selected((float) $duration, (float) $value); ?>><?php echo esc_html($label); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </section>

                <div class="bap-settings__save">
                    <button type="submit" class="bap-btn-ui bap-btn-ui--primary"><span class="dashicons dashicons-saved"></span><?php esc_html_e('Enregistrer les réglages', 'popnova'); ?></button>
                </div>
            </form>

            <section class="bap-card bap-settings__section" id="bap-tools">
                <header><span class="dashicons dashicons-migrate"></span><div><h2><?php esc_html_e('Import / export des designs', 'popnova'); ?></h2><p><?php esc_html_e('Transférez le design de ce site et vos designs enregistrés vers un autre site WordPress.', 'popnova'); ?></p></div></header>
                <div class="bap-tools">
                    <div class="bap-tool">
                        <strong><?php esc_html_e('Exporter', 'popnova'); ?></strong>
                        <p><?php esc_html_e('Télécharge un fichier JSON avec le design du site et la bibliothèque « Mes designs ».', 'popnova'); ?></p>
                        <button type="button" class="bap-btn-ui bap-btn-ui--ghost" id="bap-export"><span class="dashicons dashicons-download"></span><?php esc_html_e('Exporter les designs', 'popnova'); ?></button>
                    </div>
                    <div class="bap-tool">
                        <strong><?php esc_html_e('Importer', 'popnova'); ?></strong>
                        <p><?php esc_html_e('Importe un fichier exporté depuis Popnova (design du site et/ou designs enregistrés).', 'popnova'); ?></p>
                        <label class="bap-btn-ui bap-btn-ui--ghost"><span class="dashicons dashicons-upload"></span><?php esc_html_e('Choisir un fichier…', 'popnova'); ?><input type="file" id="bap-import" accept="application/json,.json" hidden></label>
                    </div>
                    <div class="bap-tool">
                        <strong><?php esc_html_e('Réinitialiser', 'popnova'); ?></strong>
                        <p><?php esc_html_e('Supprime le design du site : les popups « Design du site » reviennent à l’affichage classique.', 'popnova'); ?></p>
                        <button type="button" class="bap-btn-ui bap-btn-ui--danger" id="bap-reset-site"><span class="dashicons dashicons-image-rotate"></span><?php esc_html_e('Réinitialiser le design du site', 'popnova'); ?></button>
                    </div>
                </div>
            </section>
        </div>
        <?php
    }

    /* ------------------------------------------------------------------ */
    /*  AJAX                                                               */
    /* ------------------------------------------------------------------ */

    /** Capability check of the AJAX handlers (each one checks the nonce itself first). */
    private function verify($cap = null) {
        if (!current_user_can($cap ?: self::cap())) {
            wp_send_json_error(['message' => __('Action non autorisée.', 'popnova')], 403);
        }
    }

    private function posted_design($key = 'design') {
        // Called by the AJAX handlers right after their nonce check; sanitized by Design::sanitize().
        $raw = isset($_POST[$key]) ? wp_unslash($_POST[$key]) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        return Design::sanitize($raw);
    }

    public function ajax_save_design() {
        check_ajax_referer(self::NONCE, 'nonce');
        $this->verify();
        $target = (isset($_POST['target']) ? sanitize_key(wp_unslash($_POST['target'])) : 'popup');
        $design = $this->posted_design();

        if ($target === 'site') {
            $design['content']['source'] = 'builder'; // The site design always uses the visual editor content.

            update_option(Design::SITE_OPTION, $design);
            wp_send_json_success(['design' => $design, 'message' => __('Design du site enregistré.', 'popnova')]);
        }

        $popup_id = absint($_POST['popup_id'] ?? 0);
        if (!$popup_id || get_post_type($popup_id) !== 'popnova' || !current_user_can('edit_post', $popup_id)) {
            wp_send_json_error(['message' => __('Popup introuvable.', 'popnova')], 404);
        }

        $mode = (isset($_POST['mode']) ? sanitize_key(wp_unslash($_POST['mode'])) : 'custom') === 'site' ? 'site' : 'custom';
        update_post_meta($popup_id, Design::META_KEY, ['mode' => $mode, 'design' => $design]);

        if (isset($_POST['title'])) {
            $title = sanitize_text_field(wp_unslash($_POST['title']));
            if ($title !== '' && $title !== get_the_title($popup_id)) {
                wp_update_post(['ID' => $popup_id, 'post_title' => $title]);
            }
        }

        wp_send_json_success(['design' => $design, 'message' => __('Design enregistré.', 'popnova')]);
    }

    public function ajax_create_popup() {
        check_ajax_referer(self::NONCE, 'nonce');
        $this->verify();
        if (!current_user_can('edit_posts')) {
            wp_send_json_error(['message' => __('Action non autorisée.', 'popnova')], 403);
        }

        $title = sanitize_text_field(wp_unslash($_POST['title'] ?? ''));
        $mode  = (isset($_POST['mode']) ? sanitize_key(wp_unslash($_POST['mode'])) : 'custom') === 'site' ? 'site' : 'custom';

        $popup_id = wp_insert_post([
            'post_type'   => 'popnova',
            'post_status' => 'draft',
            'post_title'  => $title !== '' ? $title : __('Nouveau popup', 'popnova'),
        ], true);

        if (is_wp_error($popup_id)) {
            wp_send_json_error(['message' => $popup_id->get_error_message()], 500);
        }

        update_post_meta($popup_id, '_bapopup_settings', [
            'enabled'             => true,
            'always_show'         => true,
            'override_cookie'     => false,
            'cookie_duration'     => null,
            'start_date'          => '',
            'end_date'            => '',
            'trigger_type'        => 'immediate',
            'delay'               => 0,
            'is_age_verification' => false,
            'minimum_age'         => 18,
        ]);
        update_post_meta($popup_id, '_bapopup_display', ['locations' => ['everywhere']]);

        // "Use the site design" starts from a copy of the site design that is immediately
        // editable (custom mode), so the whole style can be tweaked without an extra click.
        $design = $mode === 'site'
            ? (Design::get_site_design() ?: Design::defaults())
            : $this->posted_design();
        $mode = 'custom';

        // Templates using the "age confirm" action are age gates.
        if (in_array('age_confirm', [$design['buttons']['primary_action'], $design['buttons']['secondary_action']], true)) {
            $settings = get_post_meta($popup_id, '_bapopup_settings', true);
            $settings['is_age_verification'] = true;
            update_post_meta($popup_id, '_bapopup_settings', $settings);
        }

        update_post_meta($popup_id, Design::META_KEY, ['mode' => $mode, 'design' => $design]);

        wp_send_json_success(['id' => $popup_id, 'redirect' => self::designer_url($popup_id)]);
    }

    public function ajax_save_preset() {
        check_ajax_referer(self::NONCE, 'nonce');
        $this->verify();
        $name = sanitize_text_field(wp_unslash($_POST['name'] ?? ''));
        if ($name === '') {
            wp_send_json_error(['message' => __('Donnez un nom à ce design.', 'popnova')], 400);
        }
        $presets = get_option(Design::PRESETS_OPTION, []);
        $presets = is_array($presets) ? $presets : [];
        $id = 'd' . time() . wp_rand(100, 999);
        $presets[$id] = ['name' => $name, 'created' => time(), 'design' => $this->posted_design()];
        update_option(Design::PRESETS_OPTION, $presets, false);
        wp_send_json_success(['presets' => Design::get_presets()]);
    }

    public function ajax_delete_preset() {
        check_ajax_referer(self::NONCE, 'nonce');
        $this->verify();
        $id = (isset($_POST['id']) ? sanitize_key(wp_unslash($_POST['id'])) : '');
        $presets = get_option(Design::PRESETS_OPTION, []);
        if (is_array($presets) && isset($presets[$id])) {
            unset($presets[$id]);
            update_option(Design::PRESETS_OPTION, $presets, false);
        }
        wp_send_json_success(['presets' => Design::get_presets()]);
    }

    public function ajax_import() {
        check_ajax_referer(self::NONCE, 'nonce');
        $this->verify('manage_options');
        $data = json_decode(wp_unslash($_POST['payload'] ?? ''), true); // phpcs:ignore -- every design goes through Design::sanitize
        if (!is_array($data)) {
            wp_send_json_error(['message' => __('Fichier invalide.', 'popnova')], 400);
        }

        $imported = [];
        if (!empty($data['site_design']) && is_array($data['site_design'])) {
            update_option(Design::SITE_OPTION, Design::sanitize($data['site_design']));
            $imported[] = __('design du site', 'popnova');
        }
        if (!empty($data['presets']) && is_array($data['presets'])) {
            $presets = get_option(Design::PRESETS_OPTION, []);
            $presets = is_array($presets) ? $presets : [];
            $count = 0;
            foreach ($data['presets'] as $preset) {
                if (!is_array($preset) || empty($preset['design'])) continue;
                $presets['d' . time() . wp_rand(1000, 9999) . $count] = [
                    'name'    => sanitize_text_field($preset['name'] ?? __('Design importé', 'popnova')),
                    'created' => time(),
                    'design'  => Design::sanitize($preset['design']),
                ];
                $count++;
            }
            update_option(Design::PRESETS_OPTION, $presets, false);
            /* translators: %d: number of designs */
            $imported[] = sprintf(_n('%d design enregistré', '%d designs enregistrés', $count, 'popnova'), $count);
        }
        if (!$imported && isset($data['frame'])) {
            // A single design file exported from the designer.
            update_option(Design::SITE_OPTION, Design::sanitize($data));
            $imported[] = __('design du site', 'popnova');
        }
        if (!$imported) {
            wp_send_json_error(['message' => __('Aucun design trouvé dans ce fichier.', 'popnova')], 400);
        }
        /* translators: %s: list of imported items */
        wp_send_json_success(['message' => sprintf(__('Import terminé : %s.', 'popnova'), implode(', ', $imported))]);
    }

    /** Pages offered in the "Emplacement d'affichage" section of the settings modal. */
    private static function pages_list() {
        $pages = [];
        foreach (get_pages() as $page) {
            $pages[] = ['id' => $page->ID, 'title' => $page->post_title !== '' ? $page->post_title : '#' . $page->ID];
        }
        return $pages;
    }

    /** Popup settings sent to the settings modal (dashboard and designer). */
    private static function settings_payload($p) {
        $s = get_post_meta($p->ID, '_bapopup_settings', true) ?: [];
        $display = get_post_meta($p->ID, '_bapopup_display', true);
        return [
            'title'     => $p->post_title,
            'status'    => $p->post_status,
            'canPublish'=> current_user_can('publish_post', $p->ID) || current_user_can('publish_posts'),
            'editUrl'   => get_edit_post_link($p->ID, 'raw'),
            'locations' => is_array($display) && isset($display['locations']) ? array_values((array) $display['locations']) : [],
            'settings'  => [
                'enabled'             => isset($s['enabled']) ? (bool) $s['enabled'] : true,
                'trigger_type'        => $s['trigger_type'] ?? 'immediate',
                'delay'               => (int) ($s['delay'] ?? 0),
                'always_show'         => !empty($s['always_show']),
                'start_date'          => $s['start_date'] ?? '',
                'end_date'            => $s['end_date'] ?? '',
                'override_cookie'     => !empty($s['override_cookie']),
                'cookie_duration'     => (string) (float) ($s['cookie_duration'] ?? 0),
                'is_age_verification' => !empty($s['is_age_verification']),
                'minimum_age'         => (int) ($s['minimum_age'] ?? 18),
            ],
        ];
    }

    /** Save the popup settings from the dashboard modal (same data as the edit screen meta boxes). */
    public function ajax_save_settings() {
        check_ajax_referer(self::NONCE, 'nonce');
        $this->verify();
        $popup_id = absint($_POST['popup_id'] ?? 0);
        if (!$popup_id || get_post_type($popup_id) !== 'popnova' || !current_user_can('edit_post', $popup_id)) {
            wp_send_json_error(['message' => __('Popup introuvable.', 'popnova')], 404);
        }

        $in = json_decode(wp_unslash($_POST['settings'] ?? ''), true); // phpcs:ignore -- each value is sanitized below
        if (!is_array($in)) {
            wp_send_json_error(['message' => __('Données invalides.', 'popnova')], 400);
        }
        $s = is_array($in['settings'] ?? null) ? $in['settings'] : [];

        $trigger = sanitize_key($s['trigger_type'] ?? 'immediate');
        if (!in_array($trigger, ['immediate', 'delay', 'scroll', 'exit_intent'], true)) $trigger = 'immediate';
        $date = function ($v) { $v = sanitize_text_field((string) $v); return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : ''; };
        $override = !empty($s['override_cookie']);

        $settings = [
            'enabled'             => !empty($s['enabled']),
            'always_show'         => !empty($s['always_show']),
            'override_cookie'     => $override,
            'cookie_duration'     => $override ? floatval($s['cookie_duration'] ?? 0) : null,
            'start_date'          => $date($s['start_date'] ?? ''),
            'end_date'            => $date($s['end_date'] ?? ''),
            'trigger_type'        => $trigger,
            'delay'               => max(0, intval($s['delay'] ?? 0)),
            'is_age_verification' => !empty($s['is_age_verification']),
            'minimum_age'         => max(1, min(100, intval($s['minimum_age'] ?? 18))),
        ];
        update_post_meta($popup_id, '_bapopup_settings', $settings);

        $locations = [];
        foreach ((array) ($in['locations'] ?? []) as $loc) {
            $loc = sanitize_text_field((string) $loc);
            if (in_array($loc, ['everywhere', 'home', 'posts', 'pages'], true)) {
                $locations[] = $loc;
            } elseif (preg_match('/^page_(\d+)$/', $loc, $m)) {
                $locations[] = 'page_' . (int) $m[1];
            }
        }
        update_post_meta($popup_id, '_bapopup_display', ['locations' => array_values(array_unique($locations))]);

        $post = ['ID' => $popup_id];
        $title = sanitize_text_field((string) ($in['title'] ?? ''));
        if ($title !== '') $post['post_title'] = $title;
        $status = sanitize_key($in['status'] ?? '');
        if ($status === 'draft' || ($status === 'publish' && current_user_can('publish_post', $popup_id))) {
            $post['post_status'] = $status;
        }
        if (count($post) > 1) wp_update_post($post);

        $p = get_post($popup_id);
        $status_obj = get_post_status_object($p->post_status);
        wp_send_json_success([
            'message'  => __('Réglages enregistrés.', 'popnova'),
            'title'    => $p->post_title,
            'status'   => $p->post_status,
            'statusLabel' => $status_obj ? $status_obj->label : $p->post_status,
            'trigger'  => self::trigger_label($trigger),
            'location' => self::location_label($popup_id),
            'enabled'  => $settings['enabled'],
            'payload'  => self::settings_payload($p),
        ]);
    }

    public function ajax_reset_site_design() {
        check_ajax_referer(self::NONCE, 'nonce');
        $this->verify('manage_options');
        delete_option(Design::SITE_OPTION);
        wp_send_json_success(['message' => __('Design du site réinitialisé.', 'popnova')]);
    }
}
