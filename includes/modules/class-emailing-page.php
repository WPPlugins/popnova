<?php
namespace BApopUp\Modules;

if (!defined('ABSPATH')) exit;

/**
 * Popnova > Emailing: connect Mailchimp, Brevo or MailerLite and choose the default list.
 * Only administrators (manage_options): the page holds API keys.
 */
class Emailing_Page {
    const SLUG   = 'popnova-emailing';
    const ACTION = 'bapopup_pro_emailing';

    public static function init() {
        add_action('admin_menu', [self::class, 'menu'], 21);
        add_action('admin_post_' . self::ACTION, [self::class, 'handle']);
        add_action('admin_enqueue_scripts', [self::class, 'enqueue']);
    }

    public static function menu() {
        add_submenu_page('popnova', __('Emailing', 'popnova'), __('Emailing', 'popnova'), 'manage_options', self::SLUG, [self::class, 'render']);
    }

    public static function enqueue($hook) {
        if (strpos((string) $hook, self::SLUG) === false) return;
        wp_enqueue_style('popnova-features-admin', BAPOPUP_URL . 'assets/css/pro-admin.css', [], BAPOPUP_VERSION);
    }

    public static function url($args = []) {
        return add_query_arg(array_merge(['page' => self::SLUG], $args), admin_url('admin.php'));
    }

    /** Every button of the page posts here: connect, refresh, disconnect, default list, provider options. */
    public static function handle() {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('Accès refusé.', 'popnova'), 403);
        }
        check_admin_referer(self::ACTION);

        $do       = isset($_POST['do']) ? sanitize_key(wp_unslash($_POST['do'])) : '';
        $provider = isset($_POST['provider']) ? sanitize_key(wp_unslash($_POST['provider'])) : '';
        $notice   = ['ok', ''];

        switch ($do) {
            case 'connect':
                $key    = isset($_POST['api_key']) ? sanitize_text_field(wp_unslash($_POST['api_key'])) : '';
                $result = Integrations::connect($provider, $key);
                $notice = is_wp_error($result) ? ['error', $result->get_error_message()]
                    /* translators: %d: number of lists */
                    : ['ok', sprintf(_n('Connexion réussie : %d liste trouvée.', 'Connexion réussie : %d listes trouvées.', $result, 'popnova'), $result)];
                break;
            case 'refresh':
                $result = Integrations::refresh($provider);
                $notice = is_wp_error($result) ? ['error', $result->get_error_message()]
                    /* translators: %d: number of lists */
                    : ['ok', sprintf(_n('%d liste à jour.', '%d listes à jour.', $result, 'popnova'), $result)];
                break;
            case 'disconnect':
                Integrations::disconnect($provider);
                $notice = ['ok', __('Service déconnecté. Sa clé API a été supprimée de ce site.', 'popnova')];
                break;
            case 'options':
                Integrations::set_option($provider, 'double_optin', !empty($_POST['double_optin']));
                $notice = ['ok', __('Réglage enregistré.', 'popnova')];
                break;
            case 'default':
                $target = isset($_POST['default_list']) ? sanitize_text_field(wp_unslash($_POST['default_list'])) : '';
                if ($target !== '' && !array_key_exists($target, Integrations::all_lists())) {
                    $target = '';
                }
                update_option(Integrations::DEFAULT_LIST, $target, false);
                $notice = ['ok', __('Liste par défaut enregistrée.', 'popnova')];
                break;
        }

        set_transient('bapopup_pro_notice_' . get_current_user_id(), $notice, 60);
        wp_safe_redirect(self::url());
        exit;
    }

    private static function form_open($do, $provider = '') {
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
        echo '<input type="hidden" name="action" value="' . esc_attr(self::ACTION) . '">';
        echo '<input type="hidden" name="do" value="' . esc_attr($do) . '">';
        if ($provider) echo '<input type="hidden" name="provider" value="' . esc_attr($provider) . '">';
        wp_nonce_field(self::ACTION);
    }

    public static function render() {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('Accès refusé.', 'popnova'));
        }
        $notice = get_transient('bapopup_pro_notice_' . get_current_user_id());
        delete_transient('bapopup_pro_notice_' . get_current_user_id());
        $lists   = Integrations::all_lists();
        $default = (string) get_option(Integrations::DEFAULT_LIST);
        ?>
        <div class="wrap bap-pro-mail">
            <h1><?php esc_html_e('Emailing', 'popnova'); ?></h1>
            <p class="bap-pro-subs__lead"><?php esc_html_e('Chaque inscrit de vos formulaires est envoyé dans votre outil d’emailing, en plus de la liste « Inscrits ».', 'popnova'); ?></p>
            <?php if (is_array($notice) && $notice[1] !== '') : ?>
                <div class="notice notice-<?php echo $notice[0] === 'error' ? 'error' : 'success'; ?> is-dismissible"><p><?php echo esc_html($notice[1]); ?></p></div>
            <?php endif; ?>

            <div class="bap-pro-mail__grid">
                <?php foreach (Integrations::providers() as $id => $p) :
                    $account = Integrations::account($id); ?>
                    <section class="bap-pro-card<?php echo $account ? ' is-connected' : ''; ?>">
                        <header>
                            <h2><?php echo esc_html($p->label()); ?></h2>
                            <span class="bap-pro-status"><?php echo $account ? esc_html__('Connecté', 'popnova') : esc_html__('Non connecté', 'popnova'); ?></span>
                        </header>

                        <?php if ($account) : ?>
                            <p class="bap-pro-card__meta">
                                <?php
                                echo esc_html(sprintf(
                                    /* translators: 1: masked API key, 2: number of lists */
                                    _n('Clé %1$s · %2$d liste', 'Clé %1$s · %2$d listes', count($account['lists']), 'popnova'),
                                    Integrations::masked_key($account['key']), count($account['lists'])
                                ));
                                ?>
                            </p>
                            <?php if ($account['lists']) : ?>
                                <ul class="bap-pro-card__lists">
                                    <?php foreach ($account['lists'] as $list_name) : ?><li><?php echo esc_html($list_name); ?></li><?php endforeach; ?>
                                </ul>
                            <?php else : ?>
                                <p><?php esc_html_e('Aucune liste dans ce compte : créez-en une dans le service, puis actualisez.', 'popnova'); ?></p>
                            <?php endif; ?>

                            <?php if ($id === 'mailchimp') : ?>
                                <?php self::form_open('options', $id); ?>
                                    <label class="bap-pro-check"><input type="checkbox" name="double_optin" value="1" <?php checked(!empty($account['double_optin'])); ?> onchange="this.form.submit()">
                                        <?php esc_html_e('Double opt-in : Mailchimp envoie un email de confirmation avant d’inscrire le contact.', 'popnova'); ?></label>
                                </form>
                            <?php endif; ?>

                            <div class="bap-pro-card__actions">
                                <?php self::form_open('refresh', $id); submit_button(__('Actualiser les listes', 'popnova'), 'secondary', 'submit', false); echo '</form>'; ?>
                                <?php self::form_open('disconnect', $id); submit_button(__('Déconnecter', 'popnova'), 'link-delete', 'submit', false); echo '</form>'; ?>
                            </div>
                        <?php else : ?>
                            <?php self::form_open('connect', $id); ?>
                                <label for="bap-key-<?php echo esc_attr($id); ?>"><?php esc_html_e('Clé API', 'popnova'); ?></label>
                                <input type="password" id="bap-key-<?php echo esc_attr($id); ?>" name="api_key" class="regular-text" autocomplete="off" spellcheck="false" required>
                                <p class="description"><?php echo esc_html($p->key_help()); ?></p>
                                <?php submit_button(__('Connecter', 'popnova'), 'primary', 'submit', false); ?>
                            </form>
                        <?php endif; ?>
                    </section>
                <?php endforeach; ?>
            </div>

            <section class="bap-pro-card bap-pro-default">
                <h2><?php esc_html_e('Liste par défaut', 'popnova'); ?></h2>
                <p><?php esc_html_e('Utilisée par les formulaires réglés sur « Liste par défaut ». Chaque popup peut choisir une autre liste dans le panneau « Formulaire » de l’éditeur visuel.', 'popnova'); ?></p>
                <?php if ($lists) : ?>
                    <?php self::form_open('default'); ?>
                        <select name="default_list">
                            <option value=""><?php esc_html_e('Aucune : garder les inscrits seulement sur ce site', 'popnova'); ?></option>
                            <?php foreach ($lists as $value => $label) : ?>
                                <option value="<?php echo esc_attr($value); ?>" <?php selected($default, $value); ?>><?php echo esc_html($label); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php submit_button(__('Enregistrer', 'popnova'), 'primary', 'submit', false); ?>
                    </form>
                <?php else : ?>
                    <p><em><?php esc_html_e('Connectez un service pour choisir une liste.', 'popnova'); ?></em></p>
                <?php endif; ?>
            </section>
        </div>
        <?php
    }
}
