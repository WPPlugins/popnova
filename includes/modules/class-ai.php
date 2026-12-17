<?php
namespace BApopUp\Modules;

use BApopUp\Admin;
use BApopUp\Design;

if (!defined('ABSPATH')) exit;

/**
 * Popnova > Créer avec l'IA: the owner describes a popup in a sentence, the AI creates its design and its
 * settings, shown in a live preview; the owner refines it with more sentences, then creates the popup.
 *
 * The generator uses the owner's own API key (Ai_Own: Claude, OpenAI or Gemini): the request goes straight
 * from the site to that provider, billed to the owner. Nothing is sent until the owner saves a key and sends
 * a request. What is sent: the request, the design schema of Popnova, the titles of the site's pages (to
 * target "the contact page") and, when refining, the current result. Every answer is validated again here
 * (Design::sanitize) before it is shown.
 */
class Ai {
    const SLUG   = 'popnova-ai';
    const NONCE  = 'bapopup_ai';
    const MAX_PROMPT = 1500;

    public static function init() {
        add_action('admin_menu', [self::class, 'menu'], 11);
        add_action('admin_enqueue_scripts', [self::class, 'enqueue']);
        add_action('wp_ajax_bapopup_ai_generate',[self::class, 'ajax_generate']);
        add_action('wp_ajax_bapopup_ai_create', [self::class, 'ajax_create']);
        add_action('wp_ajax_bapopup_ai_key', [self::class, 'ajax_key']);
    }

    public static function menu() {
        // Right after "Nouveau popup".
        add_submenu_page('popnova', __('Créer avec l’IA', 'popnova'), __('Créer avec l’IA', 'popnova'), Admin::cap(), self::SLUG, [self::class, 'render'], 2);
    }

    public static function url() {
        return admin_url('admin.php?page=' . self::SLUG);
    }

    public static function enqueue($hook) {
        if (strpos((string) $hook, self::SLUG) === false) return;
        Admin::enqueue_common(); // Popup renderer and previews (BApopupUI.thumb).
        wp_enqueue_style('popnova-features-admin', BAPOPUP_URL . 'assets/css/pro-admin.css', ['popnova-admin'], BAPOPUP_VERSION);
        wp_enqueue_script('popnova-ai', BAPOPUP_URL . 'assets/js/ai.js', ['popnova-admin'], BAPOPUP_VERSION, true);
        wp_localize_script('popnova-ai', 'BApopupAi', [
            'ajax'   => admin_url('admin-ajax.php'),
            'nonce'  => wp_create_nonce(self::NONCE),
            'pages'  => self::pages(),
            'own'     => Ai_Own::public_state(),
            'providers' => Ai_Own::providers(),
            'canKey'  => current_user_can('manage_options'),
            't'      => self::strings(),
        ]);
    }

    /** Texts of the screen built by ai.js (translated here, like every PHP text). */
    private static function strings() {
        return [
            'generate'     => __('Créer le popup', 'popnova'),
            'refine'       => __('Modifier', 'popnova'),
            'working'      => [
                __('Je lis votre demande…', 'popnova'),
                __('Je choisis les couleurs et les polices…', 'popnova'),
                __('J’écris les textes…', 'popnova'),
                __('Je règle le déclenchement et les pages…', 'popnova'),
                __('Dernières finitions…', 'popnova'),
            ],
            'placeholder'  => __('Ex. : popup -20 % pour le Black Friday, fond noir et or, bouton « J’en profite », quand le visiteur veut quitter la page, une fois par jour.', 'popnova'),
            'placeholder2' => __('Ex. : bouton plus grand, texte en anglais, afficher seulement sur la page d’accueil…', 'popnova'),
            'you'          => __('Vous', 'popnova'),
            'ai'           => __('Popnova IA', 'popnova'),
            'restart'      => __('Recommencer', 'popnova'),
            'restartAsk'   => __('Effacer ce popup et recommencer ?', 'popnova'),
            'saveDraft'    => __('Enregistrer en brouillon', 'popnova'),
            'publish'      => __('Créer et publier', 'popnova'),
            'publishAsk'   => __('Publier ce popup ? Il s’affichera aussitôt sur votre site.', 'popnova'),
            'openEditor'   => __('Ouvrir dans l’éditeur visuel', 'popnova'),
            'created'      => __('Popup créé.', 'popnova'),
            'emptyTitle'   => __('Décrivez votre popup', 'popnova'),
            'emptyText'    => __('L’aperçu apparaîtra ici. Vous pourrez ensuite le modifier en une phrase, ou dans l’éditeur visuel.', 'popnova'),
            'trigger'      => [
                'immediate'   => __('Immédiat', 'popnova'),
                /* translators: number of seconds */
                'delay'       => __('Après %d s', 'popnova'),
                'scroll'      => __('Au défilement', 'popnova'),
                'exit_intent' => __('Intention de sortie', 'popnova'),
            ],
            'frequency'    => [
                'global' => __('Fréquence du site', 'popnova'),
                '0'      => __('À chaque visite', 'popnova'),
                '0.021'  => __('Toutes les 30 minutes', 'popnova'),
                '0.042'  => __('Toutes les heures', 'popnova'),
                '0.167'  => __('Toutes les 4 heures', 'popnova'),
                '1'      => __('Une fois par jour', 'popnova'),
                '7'      => __('Une fois par semaine', 'popnova'),
                '30'     => __('Une fois par mois', 'popnova'),
                '365'    => __('Une fois par an', 'popnova'),
            ],
            'locations'    => [
                'everywhere' => __('Tout le site', 'popnova'),
                'home'       => __('Page d’accueil', 'popnova'),
                'posts'      => __('Tous les articles', 'popnova'),
                'pages'      => __('Toutes les pages', 'popnova'),
            ],
            'always'       => __('Toujours', 'popnova'),
            /* translators: start date */
            'from'         => __('Du %s', 'popnova'),
            /* translators: end date */
            'to'           => __('au %s', 'popnova'),
            /* translators: minimum age */
            'age'          => __('Vérification d’âge : %d ans', 'popnova'),
            'lTrigger'     => __('Déclenchement', 'popnova'),
            'lFrequency'   => __('Fréquence', 'popnova'),
            'lWhere'       => __('Pages', 'popnova'),
            'lWhen'        => __('Période', 'popnova'),
            'error'        => __('Une erreur est survenue.', 'popnova'),
            'ownUsage'     => __('Votre clé API', 'popnova'),
            'keySaved'     => __('Clé enregistrée : les popups sont créés avec votre propre compte.', 'popnova'),
            'keyRemoved'   => __('Clé supprimée. Ajoutez une clé pour créer de nouveaux popups avec l’IA.', 'popnova'),
            'keyRemoveAsk' => __('Supprimer votre clé API de ce site ?', 'popnova'),
            /* translators: %s: AI provider and the start and end of the saved API key (Claude · sk-ant-…a1b2) */
            'keyOn'        => __('Votre clé : %s', 'popnova'),
            'modelSaved'   => __('Modèle enregistré.', 'popnova'),
            /* translators: %s: AI model name */
            'modelChanged' => __('Le modèle choisi n’est plus disponible : Popnova utilise maintenant %s.', 'popnova'),
            /* translators: %s: where to create the key (console.anthropic.com › API Keys…) */
            'keyWhere'     => __('Créez la clé dans %s.', 'popnova'),
            'addKey'       => __('Ajouter ma clé API', 'popnova'),
            'keyOff'       => __('Aucune clé enregistrée.', 'popnova'),
            'needKey'      => __('Pour créer un popup avec l’IA, ajoutez d’abord votre clé API Claude, OpenAI ou Gemini (onglet API Keys Agents).', 'popnova'),
            /* translators: %s: AI provider (Claude, OpenAI, Gemini) */
            'noteOwn'      => __('Votre demande et la liste des titres de vos pages sont envoyées directement à %s avec votre clé. Rien n’est publié sans votre accord.', 'popnova'),
        ];
    }

    /** Published pages, for "show it on the contact page". */
    private static function pages() {
        $out = [];
        foreach (get_pages(['number' => 150, 'sort_column' => 'menu_order,post_title']) as $page) {
            $out[] = ['id' => (int) $page->ID, 'title' => $page->post_title !== '' ? $page->post_title : '#' . $page->ID];
        }
        return $out;
    }

    /**
     * The design schema in a compact form for the AI, one line per key:
     * "layout.mode: enum, default modal, options modal|fullscreen|bar|slidein".
     */
    public static function schema_text() {
        $lines = [];
        foreach (Design::schema() as $section => $fields) {
            foreach ($fields as $key => $def) {
                $type    = $def[0];
                $default = is_bool($def[1]) ? ($def[1] ? 'true' : 'false') : (string) $def[1];
                $line    = $section . '.' . $key . ': ' . $type . ', default ' . ($default === '' ? '""' : $default);
                if ($type === 'enum' || $type === 'order') {
                    $line .= ', options ' . implode('|', array_map(function ($o) { return $o === '' ? '""' : $o; }, (array) $def[2]));
                } elseif ($type === 'int') {
                    $line .= ', range ' . $def[2][0] . '..' . $def[2][1];
                }
                $lines[] = $line;
            }
        }
        return implode("\n", $lines);
    }

    /** Keys of a full design that differ from the defaults (what the AI needs to know when refining). */
    private static function changed_keys(array $design) {
        $defaults = Design::defaults();
        $out      = [];
        foreach ($design as $section => $values) {
            foreach ((array) $values as $key => $value) {
                if (!array_key_exists($key, $defaults[$section] ?? []) || $defaults[$section][$key] !== $value) {
                    $out[$section][$key] = $value;
                }
            }
        }
        return $out;
    }

    private static function check() {
        check_ajax_referer(self::NONCE, 'nonce');
        if (!current_user_can(Admin::cap())) {
            wp_send_json_error(['message' => __('Action non autorisée.', 'popnova')], 403);
        }
    }

    public static function ajax_generate() {
        self::check();
        // phpcs:disable WordPress.Security.NonceVerification.Missing -- checked in self::check().
        $prompt = isset($_POST['prompt']) ? sanitize_textarea_field(wp_unslash($_POST['prompt'])) : '';
        $prompt = function_exists('mb_substr') ? mb_substr(trim($prompt), 0, self::MAX_PROMPT) : substr(trim($prompt), 0, self::MAX_PROMPT);
        $current = isset($_POST['current']) ? json_decode(wp_unslash($_POST['current']), true) : null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON, validated below.
        // phpcs:enable
        if (strlen($prompt) < 3) {
            wp_send_json_error(['message' => __('Décrivez le popup que vous voulez.', 'popnova')]);
        }

        $base = Design::defaults();
        $payload = [
            'action' => 'generate',
            'prompt' => $prompt,
            'schema' => self::schema_text(),
            'pages'  => self::pages(),
            'lang'   => strpos(get_user_locale(), 'fr') === 0 ? 'fr' : 'en',
        ];
        if (is_array($current) && isset($current['design'])) {
            $base = Design::sanitize($current['design']);
            $payload['current'] = [
                'design'    => self::changed_keys($base),
                'settings'  => self::clean_settings($current['settings'] ?? []),
                'locations' => self::clean_locations($current['locations'] ?? []),
            ];
        }

        if (!Ai_Own::has_key()) {
            wp_send_json_error(['message' => __('Pour créer un popup avec l’IA, ajoutez d’abord votre clé API Claude, OpenAI ou Gemini (onglet API Keys Agents).', 'popnova'), 'code' => 'no_key']);
        }
        // The owner's own key: straight to Claude, OpenAI or Gemini.
        $popup = Ai_Own::generate($payload);
        if (is_wp_error($popup)) wp_send_json_error(['message' => $popup->get_error_message(), 'code' => $popup->get_error_code()]);

        $design = Design::sanitize(self::overlay($base, is_array($popup['design'] ?? null) ? $popup['design'] : []));
        $settings = self::clean_settings($popup['settings'] ?? []);
        // An age gate needs its button.
        if (in_array('age_confirm', [$design['buttons']['primary_action'], $design['buttons']['secondary_action']], true)) {
            $settings['is_age_verification'] = true;
        }

        wp_send_json_success([
            'title'     => sanitize_text_field((string) ($popup['title'] ?? '')),
            'summary'   => sanitize_textarea_field((string) ($popup['summary'] ?? '')),
            'design'    => $design,
            'settings'  => $settings,
            'locations' => self::clean_locations($popup['locations'] ?? []),
            'modelChanged' => isset($popup['model_changed']) ? sanitize_text_field((string) $popup['model_changed']) : '',
        ]);
    }

    /** Saves (after a free check with the provider), or removes, the customer's own API key; or changes its model. */
    public static function ajax_key() {
        check_ajax_referer(self::NONCE, 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('Seul un administrateur peut changer la clé API.', 'popnova')], 403);
        }
        // phpcs:disable WordPress.Security.NonceVerification.Missing -- checked above.
        $op       = isset($_POST['op']) ? sanitize_key(wp_unslash($_POST['op'])) : '';
        $provider = isset($_POST['provider']) ? sanitize_key(wp_unslash($_POST['provider'])) : '';
        $key      = isset($_POST['key']) ? trim(sanitize_text_field(wp_unslash($_POST['key']))) : '';
        $model    = isset($_POST['model']) ? sanitize_text_field(wp_unslash($_POST['model'])) : '';
        // phpcs:enable
        if ($op === 'remove') {
            Ai_Own::remove();
            wp_send_json_success(Ai_Own::public_state());
        }
        if ($op === 'model') {
            $state = Ai_Own::set_model($model);
            if (is_wp_error($state)) wp_send_json_error(['message' => $state->get_error_message()]);
            wp_send_json_success($state);
        }
        $providers = Ai_Own::providers();
        if (!isset($providers[$provider])) {
            wp_send_json_error(['message' => __('Choisissez Claude, OpenAI ou Gemini.', 'popnova')]);
        }
        if (!Ai_Own::valid_format($provider, $key)) {
            wp_send_json_error(['message' => sprintf(
                /* translators: 1: AI provider, 2: where to create the key */
                __('Ce n’est pas une clé API %1$s. Créez-la dans %2$s.', 'popnova'),
                $providers[$provider]['label'],
                $providers[$provider]['console']
            )]);
        }
        $state = Ai_Own::save($provider, $key);
        if (is_wp_error($state)) wp_send_json_error(['message' => $state->get_error_message()]);
        wp_send_json_success($state);
    }

    /** The AI's keys laid over the base design, section by section (unknown sections are dropped by sanitize). */
    private static function overlay(array $base, array $changes) {
        foreach ($changes as $section => $values) {
            if (!is_array($values)) continue;
            foreach ($values as $key => $value) {
                $base[$section][$key] = $value;
            }
        }
        return $base;
    }

    /** Settings as the AI gives them (frequency in days, "global" = the site's setting). */
    private static function clean_settings($s) {
        $s         = is_array($s) ? $s : [];
        $triggers  = ['immediate', 'delay', 'scroll', 'exit_intent'];
        $frequency = (string) ($s['frequency'] ?? 'global');
        $date      = function ($v) { return is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : ''; };
        $out = [
            'trigger_type'        => in_array($s['trigger_type'] ?? '', $triggers, true) ? $s['trigger_type'] : 'immediate',
            'delay'               => max(0, min(600, (int) ($s['delay'] ?? 0))),
            'frequency'           => in_array($frequency, ['global', '0', '0.021', '0.042', '0.167', '1', '7', '30', '365'], true) ? $frequency : 'global',
            'always_show'         => !isset($s['always_show']) || filter_var($s['always_show'], FILTER_VALIDATE_BOOLEAN),
            'start_date'          => $date($s['start_date'] ?? ''),
            'end_date'            => $date($s['end_date'] ?? ''),
            'is_age_verification' => !empty($s['is_age_verification']) && filter_var($s['is_age_verification'], FILTER_VALIDATE_BOOLEAN),
            'minimum_age'         => max(1, min(100, (int) ($s['minimum_age'] ?? 18))),
        ];
        if ($out['start_date'] === '' && $out['end_date'] === '') $out['always_show'] = true;
        return $out;
    }

    /** Known places only; "page_<id>" must be a page of the site. */
    private static function clean_locations($list) {
        $out = [];
        foreach ((array) $list as $loc) {
            $loc = (string) $loc;
            if (in_array($loc, ['everywhere', 'home', 'posts', 'pages'], true)) {
                $out[] = $loc;
            } elseif (preg_match('/^page_(\d+)$/', $loc, $m) && get_post_type((int) $m[1]) === 'page') {
                $out[] = 'page_' . (int) $m[1];
            }
        }
        $out = array_values(array_unique($out));
        if (!$out || in_array('everywhere', $out, true)) $out = ['everywhere'];
        return $out;
    }

    /** Creates the popup (draft or published) with its design, settings and pages. */
    public static function ajax_create() {
        self::check();
        if (!current_user_can('edit_posts')) {
            wp_send_json_error(['message' => __('Action non autorisée.', 'popnova')], 403);
        }
        // phpcs:disable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- checked in self::check(); JSON validated below.
        $title     = isset($_POST['title']) ? sanitize_text_field(wp_unslash($_POST['title'])) : '';
        $design    = isset($_POST['design']) ? Design::sanitize(json_decode(wp_unslash($_POST['design']), true)) : Design::defaults();
        $settings  = self::clean_settings(isset($_POST['settings']) ? json_decode(wp_unslash($_POST['settings']), true) : []);
        $locations = self::clean_locations(isset($_POST['locations']) ? json_decode(wp_unslash($_POST['locations']), true) : []);
        $publish   = !empty($_POST['publish']) && current_user_can('publish_posts');
        // phpcs:enable

        $popup_id = wp_insert_post([
            'post_type'   => 'popnova',
            'post_status' => $publish ? 'publish' : 'draft',
            'post_title'  => $title !== '' ? $title : __('Popup créé avec l’IA', 'popnova'),
        ], true);
        if (is_wp_error($popup_id)) {
            wp_send_json_error(['message' => $popup_id->get_error_message()], 500);
        }

        $override = $settings['frequency'] !== 'global';
        update_post_meta($popup_id, '_bapopup_settings', [
            'enabled'             => true,
            'always_show'         => $settings['always_show'],
            'override_cookie'     => $override,
            'cookie_duration'     => $override ? (float) $settings['frequency'] : null,
            'start_date'          => $settings['always_show'] ? '' : $settings['start_date'],
            'end_date'            => $settings['always_show'] ? '' : $settings['end_date'],
            'trigger_type'        => $settings['trigger_type'],
            'delay'               => $settings['delay'],
            'is_age_verification' => $settings['is_age_verification'],
            'minimum_age'         => $settings['minimum_age'],
        ]);
        update_post_meta($popup_id, '_bapopup_display', ['locations' => $locations]);
        update_post_meta($popup_id, Design::META_KEY, ['mode' => 'custom', 'design' => $design]);

        wp_send_json_success([
            'id'       => $popup_id,
            'designer' => Admin::designer_url($popup_id),
            'edit'     => get_edit_post_link($popup_id, 'raw'),
            'status'   => $publish ? 'publish' : 'draft',
        ]);
    }

    /* ------------------------------------------------------------------ */
    /*  Screen                                                             */
    /* ------------------------------------------------------------------ */

    public static function render() {
        if (!current_user_can(Admin::cap())) {
            wp_die(esc_html__('Accès refusé.', 'popnova'));
        }
        $examples = [
            __('Newsletter élégante, -10 % sur la première commande, après 8 secondes', 'popnova'),
            __('Black Friday -30 %, noir et or, à l’intention de sortie, une fois par jour', 'popnova'),
            __('Vérification d’âge 18 ans pour une cave à vin, plein écran', 'popnova'),
            __('Barre en haut de page : livraison offerte dès 50 €', 'popnova'),
            __('Petite fenêtre en bas à droite pour proposer un rendez-vous gratuit', 'popnova'),
            __('Soldes -50 % avec une image de sacs shopping colorés, fond orange', 'popnova'),
        ];
        ?>
        <div class="wrap bap-ai">
            <!-- Tabs above the header: Studio AI / API Keys Agents -->
            <div class="bap-ai-tabs" role="tablist" aria-label="<?php esc_attr_e('Créer avec l’IA', 'popnova'); ?>">
                <button type="button" class="bap-ai-tab is-active" role="tab" id="bap-ai-tab-studio" aria-controls="bap-ai-panel-studio" aria-selected="true" data-tab="studio"><span class="dashicons dashicons-superhero-alt"></span><?php esc_html_e('Studio AI', 'popnova'); ?></button>
                <button type="button" class="bap-ai-tab" role="tab" id="bap-ai-tab-keys" aria-controls="bap-ai-panel-keys" aria-selected="false" tabindex="-1" data-tab="keys"><span class="dashicons dashicons-admin-network"></span><?php esc_html_e('API Keys Agents', 'popnova'); ?></button>
            </div>
            <div class="bap-ai-head">
                <div>
                    <h1><?php esc_html_e('Créer avec l’IA', 'popnova'); ?></h1>
                    <p><?php esc_html_e('Décrivez votre popup en une phrase : l’IA crée le design, les textes et les réglages. Modifiez-le ensuite en lui parlant, ou dans l’éditeur visuel.', 'popnova'); ?></p>
                </div>
                <span class="bap-ai-usage" data-usage hidden></span>
            </div>
            <hr class="wp-header-end">

            <div class="bap-ai-panel" id="bap-ai-panel-studio" role="tabpanel" aria-labelledby="bap-ai-tab-studio" data-tab-panel="studio">
            <div class="bap-ai-grid">
                <section class="bap-ai-chat" aria-label="<?php esc_attr_e('Votre demande', 'popnova'); ?>">
                    <div class="bap-ai-thread" data-thread aria-live="polite"></div>
                    <div class="bap-ai-examples" data-examples>
                        <p><?php esc_html_e('Exemples', 'popnova'); ?></p>
                        <?php foreach ($examples as $ex) : ?>
                            <button type="button" class="bap-ai-chip"><?php echo esc_html($ex); ?></button>
                        <?php endforeach; ?>
                    </div>
                    <form class="bap-ai-form" data-form>
                        <label for="bap-ai-prompt" class="screen-reader-text"><?php esc_html_e('Décrivez votre popup', 'popnova'); ?></label>
                        <textarea id="bap-ai-prompt" rows="4" maxlength="<?php echo (int) self::MAX_PROMPT; ?>" required></textarea>
                        <div class="bap-ai-form__bar">
                            <small><?php esc_html_e('Entrée pour envoyer · Maj + Entrée pour aller à la ligne', 'popnova'); ?></small>
                            <button type="submit" class="bap-btn-ui bap-btn-ui--primary" data-send><span class="dashicons dashicons-superhero-alt"></span><span data-send-label></span></button>
                        </div>
                    </form>
                    <p class="bap-ai-note" data-note></p>
                </section>

                <section class="bap-ai-result" aria-label="<?php esc_attr_e('Aperçu', 'popnova'); ?>">
                    <div class="bap-ai-preview">
                        <div class="bap-thumb bap-ai-thumb" data-thumb></div>
                        <div class="bap-ai-empty" data-empty></div>
                        <div class="bap-ai-loading" data-loading hidden><span class="bap-ai-spark"></span><strong data-loading-text></strong></div>
                    </div>
                    <div class="bap-ai-meta" data-meta hidden></div>
                    <div class="bap-ai-actions" data-actions hidden>
                        <label class="bap-ai-title"><span><?php esc_html_e('Nom du popup', 'popnova'); ?></span><input type="text" class="bap-input" data-title maxlength="80"></label>
                        <div class="bap-ai-actions__row">
                            <button type="button" class="bap-btn-ui bap-btn-ui--ghost" data-restart></button>
                            <button type="button" class="bap-btn-ui" data-save></button>
                            <button type="button" class="bap-btn-ui bap-btn-ui--primary" data-publish></button>
                        </div>
                    </div>
                </section>
            </div>
            </div>

            <div class="bap-ai-panel" id="bap-ai-panel-keys" role="tabpanel" aria-labelledby="bap-ai-tab-keys" data-tab-panel="keys" hidden>
                <div class="bap-ai-keys">
                    <div class="bap-ai-key bap-ai-key--page" data-key-box>
                        <h2><span class="dashicons dashicons-admin-network"></span><?php esc_html_e('Votre clé API : Claude, OpenAI ou Gemini', 'popnova'); ?></h2>
                        <p><?php esc_html_e('Le générateur utilise votre propre clé : les popups sont créés avec votre compte, facturés par le fournisseur choisi (quelques centimes par popup).', 'popnova'); ?></p>
                        <p class="bap-ai-key__state" data-key-state></p>
                        <div class="bap-ai-key__model" data-key-model hidden>
                            <label for="bap-ai-model"><?php esc_html_e('Modèle', 'popnova'); ?></label>
                            <select id="bap-ai-model" class="bap-select"></select>
                        </div>
                        <div data-key-form>
                            <div class="bap-ai-key__providers" role="radiogroup" aria-label="<?php esc_attr_e('Fournisseur', 'popnova'); ?>">
                                <?php foreach (Ai_Own::providers() as $id => $p) : ?>
                                    <label><input type="radio" name="bap-ai-provider" value="<?php echo esc_attr($id); ?>" <?php checked($id, 'claude'); ?>><span><?php echo esc_html($p['label']); ?></span></label>
                                <?php endforeach; ?>
                            </div>
                            <div class="bap-ai-key__row">
                                <label for="bap-ai-key" class="screen-reader-text"><?php esc_html_e('Clé API', 'popnova'); ?></label>
                                <input type="password" id="bap-ai-key" class="bap-input" autocomplete="off" spellcheck="false">
                                <button type="button" class="bap-btn-ui bap-btn-ui--primary" data-key-save><?php esc_html_e('Enregistrer', 'popnova'); ?></button>
                            </div>
                            <p class="description" data-key-where></p>
                        </div>
                        <button type="button" class="bap-btn-ui bap-btn-ui--ghost" data-key-remove hidden><?php esc_html_e('Supprimer la clé', 'popnova'); ?></button>
                        <p class="description"><?php esc_html_e('La clé est vérifiée gratuitement avant d’être enregistrée. Elle reste sur votre site et n’est envoyée qu’au fournisseur choisi. Pensez à ajouter des crédits sur votre compte.', 'popnova'); ?></p>
                    </div>

                    <aside class="bap-ai-keys__help">
                        <h3><?php esc_html_e('Comment ça marche', 'popnova'); ?></h3>
                        <p><?php esc_html_e('Ajoutez votre clé API Claude, OpenAI ou Gemini : la demande part directement de votre site vers ce fournisseur. Vous choisissez le modèle.', 'popnova'); ?></p>
                        <p><?php esc_html_e('Vous pouvez supprimer la clé à tout moment.', 'popnova'); ?></p>
                    </aside>
                </div>
            </div>
        </div>
        <?php
    }
}
