<?php
namespace BApopUp\Modules;

use BApopUp\Design;

if (!defined('ABSPATH')) exit;

/**
 * Signup form element: design settings, scripts, and the endpoint that saves the subscribers.
 */
class Form {
    const ACTION = 'bapopup_pro_subscribe';

    /** Extra fields a form can ask for (slots field1 … field3). */
    const EXTRA_SLOTS = 3;
    const EXTRA_TYPES = ['text', 'tel', 'number', 'select', 'checkbox'];

    /** Signups allowed per visitor (hashed IP address) and per hour. */
    const RATE_LIMIT = 8;

    public static function init() {
        add_filter('bapopup_design_schema', [self::class, 'schema']);
        add_filter('bapopup_design_content_keys', [self::class, 'content_keys']);
        add_action('bapopup_enqueue_frontend', [self::class, 'enqueue_frontend']);
        add_action('bapopup_admin_enqueue', [self::class, 'enqueue_admin'], 10, 2);
        add_action('wp_ajax_' . self::ACTION, [self::class, 'subscribe']);
        add_action('wp_ajax_nopriv_' . self::ACTION, [self::class, 'subscribe']);
    }

    /** Adds the "form" section and the "form" element to the Popnova design schema. */
    public static function schema($schema) {
        $schema['form'] = [
            'show'              => ['bool', false],
            'fields'            => ['enum', 'email', ['email', 'name_email']],
            'name_placeholder'  => ['text', 'Votre prénom'],
            'email_placeholder' => ['text', 'Votre adresse email'],
            'button_text'       => ['text', 'Je m’inscris'],
            'layout'            => ['enum', 'inline', ['inline', 'stacked']],
            'consent_show'      => ['bool', false],
            'consent_text'      => ['text', 'J’accepte de recevoir des emails. Désinscription en un clic.'],
            'success_text'      => ['text', 'Merci ! Votre inscription est bien enregistrée.'],
            'after_success'     => ['enum', 'message', ['message', 'close', 'redirect']],
            'close_delay'       => ['int', 3, [1, 30]],
            'redirect_url'      => ['url', ''],
            // Email service list: '' = default list (Popnova > Emailing), 'none', or "provider:list_id".
            'list'              => ['text', ''],
            'input_bg'          => ['color', '#ffffff'],
            'input_color'       => ['color', '#0f172a'],
            'input_border'      => ['color', '#cbd5e1'],
            'input_radius'      => ['int', 10, [0, 40]],
        ];

        // Extra fields: what is asked, and the name of the matching field in the email service (e.g. PHONE).
        $defaults = [
            1 => ['tel', 'Votre téléphone', 'PHONE', ''],
            2 => ['text', 'Votre entreprise', 'COMPANY', ''],
            3 => ['select', 'Ce qui vous intéresse', 'INTEREST', 'Promotions, Nouveautés, Conseils'],
        ];
        foreach ($defaults as $n => $d) {
            $schema['form']["field{$n}_show"]     = ['bool', false];
            $schema['form']["field{$n}_type"]     = ['enum', $d[0], self::EXTRA_TYPES];
            $schema['form']["field{$n}_label"]    = ['text', $d[1]];
            $schema['form']["field{$n}_options"]  = ['text', $d[3]];
            $schema['form']["field{$n}_required"] = ['bool', false];
            $schema['form']["field{$n}_tag"]      = ['text', $d[2]];
        }

        // The form takes a place in the element order, before the small print.
        foreach (['order', 'order_t', 'order_m'] as $key) {
            if (isset($schema['elements'][$key][2]) && !in_array('form', $schema['elements'][$key][2], true)) {
                $opts = $schema['elements'][$key][2];
                $at   = array_search('footnote', $opts, true);
                array_splice($opts, $at === false ? count($opts) : $at, 0, ['form']);
                $schema['elements'][$key][2] = $opts;
                if ($schema['elements'][$key][1] !== '') {
                    $schema['elements'][$key][1] = implode(',', $opts);
                }
            }
        }
        $aligns = ['inherit', 'left', 'center', 'right'];
        $schema['elements']['form_align']   = ['enum', 'inherit', $aligns];
        $schema['elements']['form_align_t'] = ['enum', '', array_merge([''], $aligns)];
        $schema['elements']['form_align_m'] = ['enum', '', array_merge([''], $aligns)];

        return $schema;
    }

    /** The form's texts and behaviour belong to each popup; the field colors follow the site design. */
    public static function content_keys($keys) {
        $keys['form'] = ['show', 'fields', 'name_placeholder', 'email_placeholder', 'button_text', 'consent_show', 'consent_text',
                         'success_text', 'after_success', 'close_delay', 'redirect_url', 'list'];
        for ($n = 1; $n <= self::EXTRA_SLOTS; $n++) {
            foreach (['show', 'type', 'label', 'options', 'required', 'tag'] as $k) {
                $keys['form'][] = "field{$n}_{$k}";
            }
        }
        return $keys;
    }

    public static function enqueue_frontend() {
        wp_enqueue_style('popnova-form', BAPOPUP_URL . 'assets/css/form.css', ['popnova-style'], BAPOPUP_VERSION);
        wp_enqueue_script('popnova-form', BAPOPUP_URL . 'assets/js/form.js', ['popnova-render'], BAPOPUP_VERSION, true);
        wp_localize_script('popnova-form', 'bapopupPro', [
            'ajax'   => admin_url('admin-ajax.php'),
            'action' => self::ACTION,
            'i18n'   => [
                'invalid' => __('Saisissez une adresse email valide.', 'popnova'),
                'consent' => __('Merci de cocher la case de consentement.', 'popnova'),
                'required' => __('Merci de remplir les champs obligatoires.', 'popnova'),
                'error'   => __('L’inscription n’a pas pu être enregistrée. Réessayez dans un instant.', 'popnova'),
                'sending' => __('Envoi…', 'popnova'),
            ],
        ]);
    }

    /** Previews in every Popnova screen show the form; the visual editor also gets its "Formulaire" panel. */
    public static function enqueue_admin($hook, $is_designer) {
        wp_enqueue_style('popnova-form', BAPOPUP_URL . 'assets/css/form.css', ['popnova-front'], BAPOPUP_VERSION);
        wp_enqueue_script('popnova-form', BAPOPUP_URL . 'assets/js/form.js', ['popnova-render'], BAPOPUP_VERSION, true);
        if ($is_designer) {
            wp_enqueue_script('popnova-form-designer', BAPOPUP_URL . 'assets/js/form-designer.js', ['popnova-form'], BAPOPUP_VERSION, true);
            // Destination lists offered in the "Formulaire" panel.
            $default = Integrations::all_lists()[(string) get_option(Integrations::DEFAULT_LIST)] ?? '';
            $options = [['', $default !== ''
                /* translators: %s: default list name */
                ? sprintf(__('Liste par défaut (%s)', 'popnova'), $default)
                : __('Liste par défaut (aucune choisie)', 'popnova')]];
            foreach (Integrations::all_lists() as $value => $label) {
                $options[] = [$value, $label];
            }
            $options[] = ['none', __('Aucune : seulement dans « Inscrits »', 'popnova')];
            wp_localize_script('popnova-form-designer', 'bapopupProLists', [
                'options'  => $options,
                'settings' => current_user_can('manage_options') ? admin_url('admin.php?page=popnova-emailing') : '',
            ]);
        }
    }

    /**
     * Saves a signup sent by a popup form (logged-out visitors included).
     *
     * No nonce: popups are often shown on cached pages, where a nonce would expire and block real signups.
     * The request is checked against the popup itself (published, form enabled), a hidden trap field and a rate limit.
     */
    public static function subscribe() {
        // phpcs:disable WordPress.Security.NonceVerification.Missing -- public signup form, see above.
        $popup_id = isset($_POST['popup_id']) ? absint($_POST['popup_id']) : 0;
        $popup    = $popup_id ? get_post($popup_id) : null;
        if (!$popup || $popup->post_type !== 'popnova' || $popup->post_status !== 'publish') {
            wp_send_json_error(['code' => 'popup'], 404);
        }

        $design = Design::resolve($popup_id);
        $form   = is_array($design) && isset($design['form']) ? $design['form'] : null;
        if (!$form || empty($form['show'])) {
            wp_send_json_error(['code' => 'form'], 400);
        }

        // Trap field, invisible to people: filled in only by bots. Answer as if it worked, save nothing.
        // Its name is one that browsers never auto-fill (an earlier "website" field was filled in by Chrome's autofill).
        if (!empty($_POST['bapf_zx'])) {
            wp_send_json_success(['message' => $form['success_text']]);
        }

        if (!self::within_rate_limit()) {
            wp_send_json_error(['code' => 'rate'], 429);
        }

        $email = isset($_POST['email']) ? sanitize_email(wp_unslash($_POST['email'])) : '';
        if (!is_email($email) || strlen($email) > 190) {
            wp_send_json_error(['code' => 'invalid'], 400);
        }

        $name = '';
        if ($form['fields'] === 'name_email' && isset($_POST['name'])) {
            $name = mb_substr(sanitize_text_field(wp_unslash($_POST['name'])), 0, 100);
        }

        $consent = !empty($_POST['consent']);
        if (!empty($form['consent_show']) && !$consent) {
            wp_send_json_error(['code' => 'consent'], 400);
        }

        $fields = self::posted_fields($form);
        if (is_wp_error($fields)) {
            wp_send_json_error(['code' => 'required', 'field' => $fields->get_error_message()], 400);
        }

        $source  = isset($_POST['page']) ? esc_url_raw(wp_unslash($_POST['page'])) : '';
        $variant = Ab::valid_variant($popup_id, isset($_POST['variant']) ? sanitize_key(wp_unslash($_POST['variant'])) : '');
        // phpcs:enable

        $id = Subscribers::add($email, $name, $popup_id, $consent, substr($source, 0, 255), $fields);
        if (!$id) {
            wp_send_json_error(['code' => 'save'], 500);
        }

        /**
         * Fires after a subscriber is saved (email services, statistics…).
         *
         * @param int   $id       Subscriber ID.
         * @param array $data     email, name, consent, source_url.
         * @param int   $popup_id Popup the form belongs to.
         * @param array $form     The popup's form settings.
         */
        do_action('bapopup_pro_subscribed', $id, ['email' => $email, 'name' => $name, 'consent' => $consent, 'source_url' => $source, 'fields' => $fields, 'variant' => $variant], $popup_id, $form);

        wp_send_json_success(['message' => $form['success_text']]);
    }

    /**
     * Values of the extra fields sent with the form, checked against the popup's settings.
     *
     * @return array|\WP_Error list of ['label', 'tag', 'value'], or an error naming a missing required field.
     */
    private static function posted_fields(array $form) {
        $out = [];
        for ($n = 1; $n <= self::EXTRA_SLOTS; $n++) {
            if (empty($form["field{$n}_show"]) || ($form["field{$n}_label"] ?? '') === '') continue;

            $type = $form["field{$n}_type"];
            $raw  = isset($_POST["f{$n}"]) ? sanitize_text_field(wp_unslash($_POST["f{$n}"])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- public signup form.
            switch ($type) {
                case 'checkbox':
                    $value = $raw !== '' ? __('oui', 'popnova') : '';
                    break;
                case 'select':
                    $choices = array_filter(array_map('trim', explode(',', (string) $form["field{$n}_options"])), 'strlen');
                    $value   = in_array($raw, $choices, true) ? $raw : '';
                    break;
                case 'number':
                    $value = is_numeric(str_replace(',', '.', $raw)) ? mb_substr($raw, 0, 20) : '';
                    break;
                case 'tel':
                    $value = mb_substr(trim(preg_replace('/[^0-9+().\s-]/', '', $raw)), 0, 30);
                    break;
                default:
                    $value = mb_substr($raw, 0, 200);
            }

            if ($value === '') {
                if (!empty($form["field{$n}_required"])) {
                    return new \WP_Error('required', $form["field{$n}_label"]);
                }
                continue;
            }
            $out[] = [
                'label' => mb_substr($form["field{$n}_label"], 0, 100),
                'tag'   => preg_replace('/[^A-Za-z0-9_]/', '', (string) $form["field{$n}_tag"]),
                'value' => $value,
            ];
        }
        return $out;
    }

    /** Counts the signups of this visitor for one hour. The IP address is only kept as a salted hash, for that hour. */
    private static function within_rate_limit() {
        $ip    = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : '';
        $key   = 'bapopup_pro_rl_' . md5($ip . wp_salt('nonce'));
        $count = (int) get_transient($key);
        if ($count >= self::RATE_LIMIT) {
            return false;
        }
        set_transient($key, $count + 1, HOUR_IN_SECONDS);
        return true;
    }
}
