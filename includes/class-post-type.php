<?php
namespace BApopUp;

if (!defined('ABSPATH')) exit;

class PostType {
    const TRIGGERS = ['immediate', 'delay', 'scroll', 'exit_intent'];

    public function __construct() {
        add_action('init', [$this, 'register_popup_post_type']);
        add_action('add_meta_boxes', [$this, 'add_popup_meta_boxes']);
        add_action('save_post', [$this, 'save_popup_meta']);

        add_filter('manage_popnova_posts_columns', [$this, 'add_status_columns']);
        add_action('manage_popnova_posts_custom_column', [$this, 'custom_status_content'], 10, 2);
        add_filter('manage_edit-popnova_sortable_columns', [$this, 'sortable_columns']);
        
        add_action('wp_ajax_bapopup_toggle_status', [$this, 'ajax_toggle_status']);
        add_filter('post_row_actions', [$this, 'row_actions'], 10, 2);

    }
    public function register_popup_post_type() {
        register_post_type('popnova', [
            'labels' => [
                'name' => __('Popups', 'popnova'),
                'singular_name' => __('Popup', 'popnova'),
                'add_new' => __('Ajouter', 'popnova'),
                'add_new_item' => __('Ajouter un popup', 'popnova'),
                'edit_item' => __('Modifier le popup', 'popnova'),
            ],
            // Popups are shown inside other pages, never at their own address.
            'public' => false,
            'supports' => [
                'title',
                'editor',
            ],
            'menu_icon' => Admin::menu_icon(),
            'show_in_menu' => false,
            'show_in_rest' => true, // Needed by the block editor.
            'publicly_queryable' => false,
            'hierarchical' => false,
            'show_ui' => true,
            'show_in_nav_menus' => false,
            'exclude_from_search' => true,
            'has_archive' => false,
            'rewrite' => false,
        ]);
    }

    public function add_popup_meta_boxes() {
        add_meta_box(
            'bapopup_design_box',
            __('Design du popup', 'popnova'),
            [$this, 'render_design_box'],
            'popnova',
            'side',
            'high'
        );

        add_meta_box(
            'bapopup_settings',
            __('Réglages du popup', 'popnova'),
            [$this, 'render_popup_settings'],
            'popnova'
        );

        add_meta_box(
            'bapopup_display_location',
            __('Emplacement d’affichage', 'popnova'),
            [$this, 'render_display_location'],
            'popnova'
        );
    }

    public function render_design_box($post) {
        $source = Design::source_label($post->ID);
        $design = Design::resolve($post->ID);
        $labels = [
            'custom'  => __('Design personnalisé pour ce popup', 'popnova'),
            'site'    => __('Utilise le design du site', 'popnova'),
            'classic' => __('Affichage classique (aucun design)', 'popnova'),
        ];
        ?>
        <div class="bap-design-box">
            <div class="bap-thumb" data-design="<?php echo esc_attr(wp_json_encode($design)); ?>" data-source="<?php echo esc_attr($source); ?>"
                 data-editor="<?php echo $design && $design['content']['source'] === 'editor' ? '1' : '0'; ?>"></div>
            <p class="bap-design-box__source"><span class="bap-dot bap-dot--<?php echo esc_attr($source); ?>"></span><?php echo esc_html($labels[$source]); ?></p>
            <?php if ($post->post_status === 'auto-draft') : ?>
                <p class="description"><?php esc_html_e('Enregistrez le brouillon pour ouvrir l’éditeur visuel.', 'popnova'); ?></p>
            <?php else : ?>
                <a class="bap-btn-ui bap-btn-ui--primary bap-btn-ui--block" href="<?php echo esc_url(Admin::designer_url($post->ID)); ?>">
                    <span class="dashicons dashicons-admin-customizer"></span><?php esc_html_e('Ouvrir l’éditeur visuel', 'popnova'); ?>
                </a>
            <?php endif; ?>
        </div>
        <?php
    }

    public function render_popup_settings($post) {
        wp_nonce_field('bapopup_settings', 'bapopup_nonce');

        $settings        = get_post_meta($post->ID, '_bapopup_settings', true) ?: [];
        $start_date      = $settings['start_date'] ?? '';
        $end_date        = $settings['end_date'] ?? '';
        $trigger_type    = $settings['trigger_type'] ?? 'immediate';
        $delay           = $settings['delay'] ?? 0;
        $enabled         = isset($settings['enabled']) ? $settings['enabled'] : true;
        $always_show     = !empty($settings['always_show']);
        $override_cookie = !empty($settings['override_cookie']);
        $is_age          = !empty($settings['is_age_verification']);

        $triggers = [
            'immediate'   => ['dashicons-controls-play', __('Immédiat', 'popnova'), __('Dès le chargement de la page', 'popnova')],
            'delay'       => ['dashicons-clock', __('Après un délai', 'popnova'), __('Après X secondes', 'popnova')],
            'scroll'      => ['dashicons-arrow-down-alt', __('Au défilement', 'popnova'), __('À 20 % de la page', 'popnova')],
            'exit_intent' => ['dashicons-migrate', __('Intention de sortie', 'popnova'), __('Quand la souris quitte la page', 'popnova')],
        ];
        $durations = [
            '0' => __('À chaque visite', 'popnova'), '0.021' => __('30 minutes', 'popnova'), '0.042' => __('1 heure', 'popnova'),
            '0.167' => __('4 heures', 'popnova'), '1' => __('1 jour', 'popnova'), '7' => __('1 semaine', 'popnova'),
            '30' => __('1 mois', 'popnova'), '365' => __('1 an', 'popnova'),
        ];
        ?>
        <div class="bap-mb">
            <div class="bap-mb__row bap-mb__row--main">
                <div>
                    <strong><?php esc_html_e('Popup actif', 'popnova'); ?></strong>
                    <p><?php esc_html_e('Désactivez-le pour le masquer sans le supprimer.', 'popnova'); ?></p>
                </div>
                <label class="bap-toggle"><input type="checkbox" name="bapopup_enabled" <?php checked($enabled); ?>><span></span></label>
            </div>

            <div class="bap-mb__section">
                <h4><span class="dashicons dashicons-controls-play"></span><?php esc_html_e('Déclenchement', 'popnova'); ?></h4>
                <div class="bap-choice-grid">
                    <?php foreach ($triggers as $value => $t) : ?>
                        <label class="bap-choice">
                            <input type="radio" name="bapopup_trigger_type" value="<?php echo esc_attr($value); ?>" <?php checked($trigger_type, $value); ?>>
                            <span class="bap-choice__card">
                                <span class="dashicons <?php echo esc_attr($t[0]); ?>"></span>
                                <strong><?php echo esc_html($t[1]); ?></strong>
                                <small><?php echo esc_html($t[2]); ?></small>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <div class="bapopup-delay-field bap-mb__inline" style="<?php echo $trigger_type === 'delay' ? '' : 'display:none;'; ?>">
                    <label for="bapopup_delay"><?php esc_html_e('Délai (secondes)', 'popnova'); ?></label>
                    <input type="number" id="bapopup_delay" class="bap-input bap-input--sm" name="bapopup_delay" value="<?php echo esc_attr($delay); ?>" min="0">
                </div>
            </div>

            <div class="bap-mb__section">
                <h4><span class="dashicons dashicons-calendar-alt"></span><?php esc_html_e('Planification', 'popnova'); ?></h4>
                <div class="bap-mb__row">
                    <div>
                        <strong><?php esc_html_e('Toujours afficher', 'popnova'); ?></strong>
                        <p><?php esc_html_e('Ignorer la période de diffusion.', 'popnova'); ?></p>
                    </div>
                    <label class="bap-toggle"><input type="checkbox" name="bapopup_always_show" id="bapopup-always-show" <?php checked($always_show); ?>><span></span></label>
                </div>
                <div class="date-settings bap-date-grid" style="<?php echo $always_show ? 'display:none;' : ''; ?>">
                    <label><?php esc_html_e('Date de début', 'popnova'); ?>
                        <input type="date" class="bapopup-date-input bap-input" name="bapopup_start_date" value="<?php echo esc_attr($start_date); ?>" <?php disabled($always_show); ?>>
                    </label>
                    <label><?php esc_html_e('Date de fin', 'popnova'); ?>
                        <input type="date" class="bapopup-date-input bap-input" name="bapopup_end_date" value="<?php echo esc_attr($end_date); ?>" <?php disabled($always_show); ?>>
                    </label>
                </div>
            </div>

            <div class="bap-mb__section">
                <h4><span class="dashicons dashicons-backup"></span><?php esc_html_e('Fréquence d’affichage', 'popnova'); ?></h4>
                <div class="bap-mb__row">
                    <div>
                        <strong><?php esc_html_e('Fréquence spécifique', 'popnova'); ?></strong>
                        <p><?php esc_html_e('Remplace le réglage global pour ce popup.', 'popnova'); ?></p>
                    </div>
                    <label class="bap-toggle"><input type="checkbox" name="bapopup_override_cookie" id="bapopup-override-cookie" value="1" <?php checked($override_cookie); ?>><span></span></label>
                </div>
                <div id="individual-cookie-settings" class="bap-mb__inline" style="<?php echo $override_cookie ? '' : 'display:none;'; ?>">
                    <label for="bapopup_cookie_duration"><?php esc_html_e('Réafficher', 'popnova'); ?></label>
                    <select name="bapopup_cookie_duration" id="bapopup_cookie_duration" class="bap-select">
                        <?php foreach ($durations as $value => $label) : ?>
                            <option value="<?php echo esc_attr($value); ?>" <?php selected((float) ($settings['cookie_duration'] ?? 0), (float) $value); ?>><?php echo esc_html($label); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="bap-mb__section">
                <h4><span class="dashicons dashicons-id-alt"></span><?php esc_html_e('Vérification d’âge', 'popnova'); ?></h4>
                <div class="bap-mb__row">
                    <div>
                        <strong><?php esc_html_e('Utiliser comme vérification d’âge', 'popnova'); ?></strong>
                        <p><?php esc_html_e('Le popup s’affiche tant que le visiteur n’a pas confirmé son âge (bouton « Confirmer l’âge »).', 'popnova'); ?></p>
                    </div>
                    <label class="bap-toggle"><input type="checkbox" name="bapopup_is_age_verification" id="bapopup_is_age_verification" <?php checked($is_age); ?>><span></span></label>
                </div>
                <div class="age-verification-settings bap-mb__inline" style="<?php echo $is_age ? '' : 'display:none;'; ?>">
                    <label for="bapopup_minimum_age"><?php esc_html_e('Âge minimum', 'popnova'); ?></label>
                    <input type="number" id="bapopup_minimum_age" class="bap-input bap-input--sm" name="bapopup_minimum_age" value="<?php echo esc_attr($settings['minimum_age'] ?? 18); ?>" min="1" max="100">
                </div>
            </div>
        </div>
        <?php
    }

    public function render_display_location($post) {
        $settings = get_post_meta($post->ID, '_bapopup_display', true) ?: [];
        $selected = isset($settings['locations']) ? (array) $settings['locations'] : [];
        $everywhere = in_array('everywhere', $selected, true);
        ?>
        <div class="bap-mb">
            <div class="bap-mb__row bap-mb__row--main">
                <div>
                    <strong><?php esc_html_e('Tout le site', 'popnova'); ?></strong>
                    <p><?php esc_html_e('Afficher le popup sur toutes les pages du site.', 'popnova'); ?></p>
                </div>
                <label class="bap-toggle"><input type="checkbox" name="bapopup_locations[]" value="everywhere" <?php checked($everywhere); ?>><span></span></label>
            </div>

            <div id="specific-locations" class="bap-mb__section" style="<?php echo $everywhere ? 'display:none;' : ''; ?>">
                <h4><span class="dashicons dashicons-location"></span><?php esc_html_e('Emplacements précis', 'popnova'); ?></h4>
                <div class="bap-pill-group">
                    <?php foreach (['home' => __('Page d’accueil', 'popnova'), 'posts' => __('Tous les articles', 'popnova'), 'pages' => __('Toutes les pages', 'popnova')] as $value => $label) : ?>
                        <label class="bap-pill">
                            <input type="checkbox" name="bapopup_locations[]" value="<?php echo esc_attr($value); ?>" <?php checked(in_array($value, $selected, true)); ?>>
                            <span><?php echo esc_html($label); ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>

                <div class="bap-pages">
                    <div class="bap-pages__head">
                        <strong><?php esc_html_e('Pages spécifiques', 'popnova'); ?></strong>
                        <div class="bap-search bap-search--sm">
                            <span class="dashicons dashicons-search"></span>
                            <input type="text" id="specific-pages-input" placeholder="<?php esc_attr_e('Rechercher une page…', 'popnova'); ?>">
                        </div>
                    </div>
                    <div class="bapopup-pages-list bap-pages__list">
                        <?php foreach (get_pages() as $page) : ?>
                            <label class="bap-check">
                                <input type="checkbox" name="bapopup_specific_pages[]" value="<?php echo (int) $page->ID; ?>" <?php checked(in_array('page_' . $page->ID, $selected, true)); ?>>
                                <span class="bapopup-checkbox-text"><?php echo esc_html($page->post_title !== '' ? $page->post_title : '#' . $page->ID); ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }

    public function save_popup_meta($post_id) {
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
        if (!isset($_POST['bapopup_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['bapopup_nonce'])), 'bapopup_settings')) return;
        if (!current_user_can('edit_post', $post_id)) return;

        $field = function ($key, $default = '') {
            return isset($_POST[$key]) ? sanitize_text_field(wp_unslash($_POST[$key])) : $default; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified above.
        };
        $date = function ($value) {
            return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? $value : '';
        };

        $trigger  = $field('bapopup_trigger_type', 'immediate');
        $override = isset($_POST['bapopup_override_cookie']);

        $settings = [
            'enabled'             => isset($_POST['bapopup_enabled']),
            'always_show'         => isset($_POST['bapopup_always_show']),
            'override_cookie'     => $override,
            'cookie_duration'     => $override ? (float) $field('bapopup_cookie_duration', '0') : null,
            'start_date'          => $date($field('bapopup_start_date')),
            'end_date'            => $date($field('bapopup_end_date')),
            'trigger_type'        => in_array($trigger, self::TRIGGERS, true) ? $trigger : 'immediate',
            'delay'               => max(0, (int) $field('bapopup_delay', '0')),
            'is_age_verification' => isset($_POST['bapopup_is_age_verification']),
            'minimum_age'         => max(1, min(100, (int) $field('bapopup_minimum_age', '18'))),
        ];
        update_post_meta($post_id, '_bapopup_settings', $settings);

        $locations = [];
        $posted    = isset($_POST['bapopup_locations']) ? array_map('sanitize_text_field', (array) wp_unslash($_POST['bapopup_locations'])) : [];
        foreach ($posted as $location) {
            if (in_array($location, ['everywhere', 'home', 'posts', 'pages'], true)) {
                $locations[] = $location;
            }
        }
        $pages = isset($_POST['bapopup_specific_pages']) ? array_map('absint', (array) wp_unslash($_POST['bapopup_specific_pages'])) : [];
        foreach ($pages as $page_id) {
            if ($page_id) $locations[] = 'page_' . $page_id;
        }

        update_post_meta($post_id, '_bapopup_display', ['locations' => array_values(array_unique($locations))]);
    }

public function should_display_popup($popup_id) {
    // Get settings and locations
    $display = get_post_meta($popup_id, '_bapopup_display', true);
    $locations = isset($display['locations']) ? $display['locations'] : [];
    $settings = get_post_meta($popup_id, '_bapopup_settings', true);

    // 1. First check - Basic validations
    if (empty($locations)) {
        return false;
    }

    if (!isset($settings['enabled']) || !$settings['enabled']) {
        return false;
    }

    // 2. Get current page info
    $current_page_id = get_queried_object_id();
    $is_front = is_front_page();
    $is_single = is_single();
    $is_page = is_page();

    // 3. Check locations
    $should_display = false;

    if (in_array('everywhere', $locations)) {
        $should_display = true;
    } else {
        foreach ($locations as $location) {
            switch ($location) {
                case 'home':
                    if ($is_front) {
                        $should_display = true;
                    }
                    break;
                
                case 'posts':
                    if ($is_single) {
                        $should_display = true;
                    }
                    break;
                
                case 'pages':
                    if ($is_page) {
                        $should_display = true;
                    }
                    break;
                
                default:
                    if (strpos($location, 'page_') === 0) {
                        $page_id = intval(substr($location, 5));
                        if ($is_page && $current_page_id === $page_id) {
                            $should_display = true;
                        }
                    }
                    break;
            }
            if ($should_display) break;
        }
    }

    // If shouldn't display based on location, return false immediately
    if (!$should_display) {
        return false;
    }

    // 4. Check date conditions if not set to always show
    if (!isset($settings['always_show']) || !$settings['always_show']) {
        // Dates are stored as Y-m-d and compared with today's date in the site's timezone.
        $today = current_time('Y-m-d');

        if (!empty($settings['start_date']) && $today < $settings['start_date']) {
            return false;
        }

        // The end date is inclusive.
        if (!empty($settings['end_date']) && $today > $settings['end_date']) {
            return false;
        }
    }

    /**
     * Filters whether a popup is printed on the current page, after its location and dates were checked.
     *
     * @param bool $show     True: the popup is printed.
     * @param int  $popup_id Popup ID.
     */
    return (bool) apply_filters('bapopup_should_display', true, (int) $popup_id);
}
    public function add_status_columns($columns) {
        $new_columns = array();
        
        foreach($columns as $key => $value) {
            if ($key === 'title') {
                $new_columns[$key] = $value;
                $new_columns['enabled'] = __('Actif', 'popnova');
                $new_columns['bap_design'] = __('Design', 'popnova');
            } else {
                $new_columns[$key] = $value;
            }
        }
        
        return $new_columns;
    }
    
    public function custom_status_content($column, $post_id) {
        if ($column === 'enabled') {
            $settings = get_post_meta($post_id, '_bapopup_settings', true) ?: array();
            $enabled = isset($settings['enabled']) ? $settings['enabled'] : true;
            
            echo '<label class="bap-toggle">';
            echo '<input type="checkbox" class="bapopup-status-toggle" data-post-id="' . esc_attr($post_id) . '" ' . checked($enabled, true, false) . '>';
            echo '<span></span>';
            echo '</label>';
        }

        if ($column === 'bap_design') {
            $labels = [
                'custom'  => __('Personnalisé', 'popnova'),
                'site'    => __('Design du site', 'popnova'),
                'classic' => __('Classique', 'popnova'),
            ];
            $source = Design::source_label($post_id);
            echo '<a class="bap-chip bap-chip--' . esc_attr($source) . '" href="' . esc_url(Admin::designer_url($post_id)) . '">'
                . '<span class="dashicons dashicons-admin-customizer"></span>' . esc_html($labels[$source]) . '</a>';
        }
    }
    
    public function row_actions($actions, $post) {
        if ($post->post_type === 'popnova' && current_user_can('edit_post', $post->ID) && $post->post_status !== 'trash') {
            $actions = ['bap_designer' => '<a href="' . esc_url(Admin::designer_url($post->ID)) . '">' . esc_html__('Éditeur visuel', 'popnova') . '</a>'] + $actions;
        }
        return $actions;
    }

    public function sortable_columns($columns) {
        $columns['enabled'] = 'enabled';
        return $columns;
    }
    
    public function ajax_toggle_status() {
        check_ajax_referer('bapopup_nonce', 'nonce');

        $post_id = isset($_POST['post_id']) ? absint($_POST['post_id']) : 0;
        if (!current_user_can('edit_post', $post_id)) {
            wp_send_json_error();
            return;
        }
        
        $settings = get_post_meta($post_id, '_bapopup_settings', true) ?: array();
        $settings['enabled'] = !isset($settings['enabled']) || !$settings['enabled'];
        
        update_post_meta($post_id, '_bapopup_settings', $settings);
        wp_send_json_success(['enabled' => $settings['enabled']]);
    }

  
}