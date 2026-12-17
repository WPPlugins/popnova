<?php
namespace BApopUp\Modules;

use BApopUp\Admin;

if (!defined('ABSPATH')) exit;

/**
 * Popnova > Tests A/B: create a test, edit version B, start / pause it, read the results and pick the winner.
 */
class Ab_Page {
    const SLUG   = 'popnova-ab';
    const ACTION = 'bapopup_pro_ab';

    public static function init() {
        add_action('admin_menu', [self::class, 'menu'], 20);
        add_action('admin_post_' . self::ACTION, [self::class, 'handle']);
        add_action('admin_enqueue_scripts', [self::class, 'enqueue']);
    }

    public static function menu() {
        add_submenu_page('popnova', __('Tests A/B', 'popnova'), __('Tests A/B', 'popnova'), Admin::cap(), self::SLUG, [self::class, 'render']);
    }

    public static function enqueue($hook) {
        if (strpos((string) $hook, self::SLUG) === false) return;
        wp_enqueue_style('popnova-features-admin', BAPOPUP_URL . 'assets/css/pro-admin.css', [], BAPOPUP_VERSION);
    }

    public static function url($args = []) {
        return add_query_arg(array_merge(['page' => self::SLUG], $args), admin_url('admin.php'));
    }

    public static function handle() {
        if (!current_user_can(Admin::cap())) {
            wp_die(esc_html__('Accès refusé.', 'popnova'), 403);
        }
        check_admin_referer(self::ACTION);
        $do       = isset($_POST['do']) ? sanitize_key(wp_unslash($_POST['do'])) : '';
        $popup_id = isset($_POST['popup_id']) ? absint($_POST['popup_id']) : 0;
        if (!$popup_id || get_post_type($popup_id) !== 'popnova' || !current_user_can('edit_post', $popup_id)) {
            wp_die(esc_html__('Popup introuvable.', 'popnova'), 404);
        }

        $notice = '';
        switch ($do) {
            case 'create':
                $variant = Ab::create($popup_id);
                if (is_wp_error($variant)) {
                    $notice = $variant->get_error_message();
                } else {
                    // Straight to the visual editor of version B.
                    wp_safe_redirect(Admin::designer_url($variant));
                    exit;
                }
                break;
            case 'start':
                Ab::start($popup_id);
                $notice = __('Test démarré : chaque visiteur voit désormais la version A ou la version B.', 'popnova');
                break;
            case 'pause':
                Ab::set_status($popup_id, 'paused');
                $notice = __('Test en pause : tout le monde voit la version A.', 'popnova');
                break;
            case 'split':
                Ab::set_split($popup_id, isset($_POST['split']) ? absint($_POST['split']) : 50);
                $notice = __('Répartition enregistrée.', 'popnova');
                break;
            case 'winner_a':
            case 'winner_b':
                Ab::choose($popup_id, $do === 'winner_b' ? 'b' : 'a');
                $notice = $do === 'winner_b'
                    ? __('Version B appliquée au popup. Le test est terminé.', 'popnova')
                    : __('Version A conservée. Le test est terminé.', 'popnova');
                break;
            case 'delete':
                Ab::remove($popup_id);
                $notice = __('Test supprimé. Le popup garde sa version actuelle.', 'popnova');
                break;
        }
        set_transient('bapopup_pro_notice_' . get_current_user_id(), $notice, 60);
        wp_safe_redirect(self::url());
        exit;
    }

    private static function button($do, $popup_id, $label, $class = 'button', $confirm = '') {
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '"' .
            ($confirm ? ' onsubmit="return confirm(\'' . esc_js($confirm) . '\');"' : '') . '>';
        echo '<input type="hidden" name="action" value="' . esc_attr(self::ACTION) . '">';
        echo '<input type="hidden" name="do" value="' . esc_attr($do) . '">';
        echo '<input type="hidden" name="popup_id" value="' . (int) $popup_id . '">';
        wp_nonce_field(self::ACTION);
        echo '<button type="submit" class="' . esc_attr($class) . '">' . esc_html($label) . '</button></form>';
    }

    private static function pct($v) {
        return number_format_i18n($v * 100, 1) . ' %';
    }

    public static function render() {
        if (!current_user_can(Admin::cap())) {
            wp_die(esc_html__('Accès refusé.', 'popnova'));
        }
        $notice = get_transient('bapopup_pro_notice_' . get_current_user_id());
        delete_transient('bapopup_pro_notice_' . get_current_user_id());
        $tests  = Ab::all();
        $popups = get_posts(['post_type' => 'popnova', 'post_status' => ['publish', 'draft', 'pending', 'private', 'future'], 'posts_per_page' => 200, 'orderby' => 'title', 'order' => 'ASC']);
        $labels = ['draft' => __('Pas encore démarré', 'popnova'), 'running' => __('En cours', 'popnova'), 'paused' => __('En pause', 'popnova'), 'ended' => __('Terminé', 'popnova')];
        ?>
        <div class="wrap bap-pro-ab">
            <h1><?php esc_html_e('Tests A/B', 'popnova'); ?></h1>
            <p class="bap-pro-subs__lead"><?php esc_html_e('Comparez deux versions d’un même popup (titre, texte, couleurs, image…) : chaque visiteur voit l’une des deux, et garde la même à chaque visite.', 'popnova'); ?></p>
            <?php if ($notice) : ?>
                <div class="notice notice-success is-dismissible"><p><?php echo esc_html($notice); ?></p></div>
            <?php endif; ?>

            <section class="bap-pro-card bap-pro-ab__new">
                <h2><?php esc_html_e('Nouveau test', 'popnova'); ?></h2>
                <?php $free = array_filter($popups, function ($p) use ($tests) { return !isset($tests[$p->ID]); }); ?>
                <?php if ($free) : ?>
                    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                        <input type="hidden" name="action" value="<?php echo esc_attr(self::ACTION); ?>">
                        <input type="hidden" name="do" value="create">
                        <?php wp_nonce_field(self::ACTION); ?>
                        <select name="popup_id" required>
                            <?php foreach ($free as $p) : ?>
                                <option value="<?php echo (int) $p->ID; ?>"><?php echo esc_html($p->post_title !== '' ? $p->post_title : '#' . $p->ID); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="button button-primary"><?php esc_html_e('Créer la version B', 'popnova'); ?></button>
                    </form>
                    <p class="description"><?php esc_html_e('La version B commence comme une copie exacte du popup : modifiez ce que vous voulez comparer, puis démarrez le test.', 'popnova'); ?></p>
                <?php elseif (!$popups) : ?>
                    <p><?php esc_html_e('Aucun popup pour le moment : créez d’abord un popup, puis revenez ici pour tester une deuxième version.', 'popnova'); ?></p>
                <?php else : ?>
                    <p><?php esc_html_e('Tous vos popups ont déjà un test.', 'popnova'); ?></p>
                <?php endif; ?>
            </section>

            <?php foreach ($tests as $popup_id => $test) :
                $r        = Ab::results($popup_id);
                $has_form = !empty((\BApopUp\Design::resolve($popup_id) ?: [])['form']['show']);
                $metric   = $has_form ? 'conversions' : 'clicks';
                $cmp      = Ab::compare($r['a'][$metric], $r['a']['views'], $r['b'][$metric], $r['b']['views']);
                $enough   = $r['a']['views'] >= Ab::MIN_VIEWS && $r['b']['views'] >= Ab::MIN_VIEWS;
                $title    = get_the_title($popup_id);
                ?>
                <section class="bap-pro-card bap-pro-ab__test">
                    <header>
                        <h2><?php echo esc_html($title !== '' ? $title : '#' . $popup_id); ?></h2>
                        <span class="bap-pro-ab__status is-<?php echo esc_attr($test['status']); ?>"><?php echo esc_html($labels[$test['status']] ?? $test['status']); ?></span>
                    </header>
                    <p class="bap-pro-card__meta">
                        <?php
                        echo esc_html(sprintf(
                            /* translators: 1: share of visitors on version A, 2: share on version B */
                            __('Répartition : %1$d %% version A · %2$d %% version B', 'popnova'), 100 - $test['split'], $test['split']
                        ));
                        if ($test['started']) {
                            /* translators: %s: start date */
                            echo ' · ' . esc_html(sprintf(__('depuis le %s', 'popnova'), wp_date(get_option('date_format'), strtotime($test['started'] . ' 12:00:00'))));
                        }
                        ?>
                    </p>

                    <table class="widefat bap-pro-table bap-pro-ab__table">
                        <thead>
                            <tr>
                                <th scope="col"><?php esc_html_e('Version', 'popnova'); ?></th>
                                <th scope="col" class="num"><?php esc_html_e('Affichages', 'popnova'); ?></th>
                                <th scope="col" class="num"><?php esc_html_e('Clics', 'popnova'); ?></th>
                                <th scope="col" class="num"><?php esc_html_e('Taux de clic', 'popnova'); ?></th>
                                <th scope="col" class="num"><?php esc_html_e('Inscriptions', 'popnova'); ?></th>
                                <th scope="col" class="num"><?php esc_html_e('Conversion', 'popnova'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach (['a' => __('A · actuelle', 'popnova'), 'b' => __('B · nouvelle', 'popnova')] as $v => $name) :
                                $n = $r[$v]; ?>
                                <tr class="<?php echo $cmp['leader'] === $v && $cmp['confidence'] >= Ab::CONFIDENCE && $enough ? 'is-winner' : ''; ?>">
                                    <th scope="row"><?php echo esc_html($name); ?></th>
                                    <td class="num"><?php echo esc_html(number_format_i18n($n['views'])); ?></td>
                                    <td class="num"><?php echo esc_html(number_format_i18n($n['clicks'])); ?></td>
                                    <td class="num"><?php echo esc_html(self::pct($n['views'] ? $n['clicks'] / $n['views'] : 0)); ?></td>
                                    <td class="num"><?php echo esc_html(number_format_i18n($n['conversions'])); ?></td>
                                    <td class="num"><strong><?php echo esc_html(self::pct($n['views'] ? $n['conversions'] / $n['views'] : 0)); ?></strong></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>

                    <p class="bap-pro-ab__verdict">
                        <?php
                        $what = $has_form ? __('le taux de conversion', 'popnova') : __('le taux de clic', 'popnova');
                        if (!$test['started']) {
                            esc_html_e('Modifiez la version B, puis démarrez le test.', 'popnova');
                        } elseif (!$cmp['leader']) {
                            /* translators: %s: compared rate */
                            echo esc_html(sprintf(__('Pas encore de différence sur %s.', 'popnova'), $what));
                        } else {
                            $leader = strtoupper($cmp['leader']);
                            $gap    = $cmp['leader'] === 'b' ? $cmp['lift'] : ($cmp['rate_b'] > 0 ? ($cmp['rate_a'] - $cmp['rate_b']) / $cmp['rate_b'] : 0);
                            echo esc_html(sprintf(
                                /* translators: 1: version letter, 2: compared rate, 3: relative difference, 4: reliability */
                                __('Version %1$s devant sur %2$s (%3$s) · fiabilité %4$s.', 'popnova'),
                                $leader, $what, ($gap >= 0 ? '+' : '') . number_format_i18n($gap * 100, 0) . ' %', number_format_i18n($cmp['confidence'] * 100, 0) . ' %'
                            ));
                            echo ' ';
                            if ($enough && $cmp['confidence'] >= Ab::CONFIDENCE) {
                                echo '<strong>' . esc_html__('Résultat fiable : vous pouvez choisir le gagnant.', 'popnova') . '</strong>';
                            } else {
                                /* translators: %d: minimum number of views per version */
                                echo esc_html(sprintf(__('Attendez au moins %d affichages par version et 95 %% de fiabilité avant de conclure.', 'popnova'), Ab::MIN_VIEWS));
                            }
                        }
                        ?>
                    </p>

                    <div class="bap-pro-ab__actions">
                        <a class="button" href="<?php echo esc_url(Admin::designer_url($test['variant'])); ?>"><?php esc_html_e('Modifier la version B', 'popnova'); ?></a>
                        <a class="button" href="<?php echo esc_url(Admin::designer_url($popup_id)); ?>"><?php esc_html_e('Voir la version A', 'popnova'); ?></a>
                        <?php
                        if ($test['status'] === 'running') {
                            self::button('pause', $popup_id, __('Mettre en pause', 'popnova'));
                        } else {
                            self::button('start', $popup_id, $test['status'] === 'paused' ? __('Reprendre le test', 'popnova') : __('Démarrer le test', 'popnova'), 'button button-primary');
                        }
                        ?>
                        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="bap-pro-ab__split">
                            <input type="hidden" name="action" value="<?php echo esc_attr(self::ACTION); ?>">
                            <input type="hidden" name="do" value="split">
                            <input type="hidden" name="popup_id" value="<?php echo (int) $popup_id; ?>">
                            <?php wp_nonce_field(self::ACTION); ?>
                            <label><?php esc_html_e('Version B pour', 'popnova'); ?>
                                <select name="split" onchange="this.form.submit()">
                                    <?php foreach ([10, 20, 30, 40, 50, 60, 70, 80, 90] as $s) : ?>
                                        <option value="<?php echo (int) $s; ?>" <?php selected((int) $test['split'], $s); ?>><?php echo (int) $s; ?> %</option>
                                    <?php endforeach; ?>
                                </select>
                                <?php esc_html_e('des visiteurs', 'popnova'); ?>
                            </label>
                        </form>
                    </div>
                    <div class="bap-pro-ab__actions bap-pro-ab__end">
                        <?php
                        if ($test['started'] && $test['status'] !== 'ended') {
                            self::button('winner_b', $popup_id, __('Choisir la version B', 'popnova'), 'button', __('La version B remplacera le design du popup et le test se terminera. Continuer ?', 'popnova'));
                            self::button('winner_a', $popup_id, __('Garder la version A', 'popnova'), 'button', __('Le popup garde sa version actuelle et le test se terminera. Continuer ?', 'popnova'));
                        }
                        self::button('delete', $popup_id, __('Supprimer le test', 'popnova'), 'button-link button-link-delete', __('Supprimer ce test et sa version B ? Le popup n’est pas modifié.', 'popnova'));
                        ?>
                    </div>
                </section>
            <?php endforeach; ?>
        </div>
        <?php
    }
}
