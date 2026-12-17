<?php
namespace BApopUp\Modules;

use BApopUp\Admin;

if (!defined('ABSPATH')) exit;

if (!class_exists('WP_List_Table')) {
    require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

/**
 * Popnova > Inscrits: the list of subscribers, with search, popup filter, deletion and CSV export.
 */
class Subscribers_Page {
    const SLUG = 'popnova-subscribers';

    public static function init() {
        add_action('admin_menu', [self::class, 'menu'], 20);
        add_action('admin_post_bapopup_pro_export', [self::class, 'export']);
        add_action('admin_post_bapopup_pro_resend', [self::class, 'resend']);
        add_action('admin_enqueue_scripts', [self::class, 'enqueue']);
    }

    public static function menu() {
        add_submenu_page('popnova', __('Inscrits', 'popnova'), __('Inscrits', 'popnova'), Admin::cap(), self::SLUG, [self::class, 'render']);
    }

    public static function enqueue($hook) {
        if (strpos((string) $hook, self::SLUG) === false) return;
        wp_enqueue_style('popnova-features-admin', BAPOPUP_URL . 'assets/css/pro-admin.css', [], BAPOPUP_VERSION);
    }

    public static function url($args = []) {
        return add_query_arg(array_merge(['page' => self::SLUG], $args), admin_url('admin.php'));
    }

    public static function render() {
        if (!current_user_can(Admin::cap())) {
            wp_die(esc_html__('Accès refusé.', 'popnova'));
        }

        $table = new Subscribers_Table();
        $notice = $table->process_actions();
        if (!$notice) {
            $notice = (string) get_transient('bapopup_pro_notice_' . get_current_user_id());
            delete_transient('bapopup_pro_notice_' . get_current_user_id());
        }
        $table->prepare_items();

        $export = wp_nonce_url(add_query_arg([
            'action'   => 'bapopup_pro_export',
            'popup_id' => $table->popup_filter(),
            's'        => $table->search_term(),
        ], admin_url('admin-post.php')), 'bapopup_pro_export');
        ?>
        <div class="wrap bap-pro-subs">
            <h1 class="wp-heading-inline"><?php esc_html_e('Inscrits', 'popnova'); ?></h1>
            <a class="page-title-action" href="<?php echo esc_url($export); ?>"><?php esc_html_e('Exporter en CSV', 'popnova'); ?></a>
            <p class="bap-pro-subs__lead">
                <?php
                $total = Subscribers::count();
                echo esc_html(sprintf(
                    /* translators: %s: number of subscribers */
                    _n('%s adresse collectée par vos formulaires de popup.', '%s adresses collectées par vos formulaires de popup.', $total, 'popnova'),
                    number_format_i18n($total)
                ));
                ?>
            </p>
            <hr class="wp-header-end">
            <?php if ($notice) : ?>
                <div class="notice notice-success is-dismissible"><p><?php echo esc_html($notice); ?></p></div>
            <?php endif; ?>
            <form method="get">
                <input type="hidden" name="page" value="<?php echo esc_attr(self::SLUG); ?>">
                <?php
                $table->search_box(__('Rechercher', 'popnova'), 'bap-subscriber');
                $table->display();
                ?>
            </form>
        </div>
        <?php
    }

    /** CSV of the subscribers (current search and popup filter), opened by Excel and Google Sheets. */
    public static function export() {
        if (!current_user_can(Admin::cap())) {
            wp_die(esc_html__('Accès refusé.', 'popnova'), 403);
        }
        check_admin_referer('bapopup_pro_export');

        $popup_id = isset($_GET['popup_id']) ? absint($_GET['popup_id']) : 0;
        $search   = isset($_GET['s']) ? sanitize_text_field(wp_unslash($_GET['s'])) : '';
        $titles   = [];

        nocache_headers();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=inscrits-popnova-' . gmdate('Y-m-d') . '.csv');

        $out = fopen('php://output', 'w'); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- streamed download.
        fwrite($out, "\xEF\xBB\xBF"); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- UTF-8 marker for Excel.
        fputcsv($out, ['email', 'prenom', 'popup', 'autres_champs', 'consentement', 'date_inscription_utc', 'page']);

        $page = 1;
        do {
            $batch = Subscribers::query(['search' => $search, 'popup_id' => $popup_id, 'per_page' => 500, 'page' => $page]);
            foreach ($batch['items'] as $row) {
                $pid = (int) $row['popup_id'];
                if (!isset($titles[$pid])) {
                    $titles[$pid] = $pid ? get_the_title($pid) : '';
                }
                fputcsv($out, array_map([self::class, 'csv_cell'], [
                    $row['email'], $row['name'], $titles[$pid],
                    implode(' ; ', array_map(function ($f) { return ($f['label'] ?? '') . ' : ' . ($f['value'] ?? ''); }, Subscribers::fields($row))),
                    $row['consent'] ? 'oui' : 'non', $row['created_at'], $row['source_url'],
                ]));
            }
            $page++;
        } while (count($batch['items']) === 500);

        fclose($out); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
        exit;
    }

    /** "Renvoyer": sends a subscriber again to its list (after a failure), or to the default list. */
    public static function resend() {
        if (!current_user_can(Admin::cap())) {
            wp_die(esc_html__('Accès refusé.', 'popnova'), 403);
        }
        $id = isset($_GET['subscriber']) ? absint($_GET['subscriber']) : 0;
        check_admin_referer('bapopup_pro_resend_' . $id);

        $row    = Subscribers::get($id);
        $target = $row && $row['provider'] ? [$row['provider'], $row['list_id']] : Integrations::parse_target((string) get_option(Integrations::DEFAULT_LIST));
        if (!$row || !$target) {
            $notice = __('Aucune liste d’emailing à utiliser : connectez un service dans Popnova › Emailing.', 'popnova');
        } else {
            $result = Integrations::send($id, $target[0], $target[1], 1);
            $notice = is_wp_error($result) ? $result->get_error_message() : __('Inscrit envoyé.', 'popnova');
        }
        set_transient('bapopup_pro_notice_' . get_current_user_id(), $notice, 60);
        wp_safe_redirect(wp_get_referer() ?: self::url());
        exit;
    }

    /** A cell starting with = + - @ would run as a formula in a spreadsheet: neutralised with a quote. */
    private static function csv_cell($value) {
        $value = (string) $value;
        return preg_match('/^[=+\-@\t\r]/', $value) ? "'" . $value : $value;
    }
}

/**
 * Table of the subscribers (WordPress list table).
 */
class Subscribers_Table extends \WP_List_Table {
    private $popup_titles = [];

    public function __construct() {
        parent::__construct(['singular' => 'subscriber', 'plural' => 'subscribers', 'ajax' => false]);
    }

    public function search_term() {
        return isset($_REQUEST['s']) ? sanitize_text_field(wp_unslash($_REQUEST['s'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only filter.
    }

    public function popup_filter() {
        return isset($_REQUEST['popup_id']) ? absint($_REQUEST['popup_id']) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only filter.
    }

    public function get_columns() {
        return [
            'cb'         => '<input type="checkbox">',
            'email'      => __('Email', 'popnova'),
            'name'       => __('Prénom', 'popnova'),
            'popup'      => __('Popup', 'popnova'),
            'fields'     => __('Autres champs', 'popnova'),
            'consent'    => __('Consentement', 'popnova'),
            'sync'       => __('Emailing', 'popnova'),
            'created_at' => __('Inscription', 'popnova'),
        ];
    }

    protected function column_fields($item) {
        $fields = Subscribers::fields($item);
        if (!$fields) return '<span aria-hidden="true">—</span>';
        return implode('<br>', array_map(function ($f) {
            return '<span class="bap-pro-field">' . esc_html($f['label'] ?? '') . '</span> ' . esc_html($f['value'] ?? '');
        }, $fields));
    }

    protected function column_sync($item) {
        $p     = $item['provider'] ? Integrations::provider($item['provider']) : null;
        $label = $p ? $p->label() : '';
        $lists = Integrations::all_lists();
        $list  = $lists[$item['provider'] . ':' . $item['list_id']] ?? $label;

        switch ($item['sync_status']) {
            case 'sent':
                return '<span class="bap-pro-yes" title="' . esc_attr($list) . '">' . esc_html(sprintf(
                    /* translators: %s: email service name */
                    __('Envoyé · %s', 'popnova'), $label
                )) . '</span>';
            case 'failed':
                $resend = wp_nonce_url(add_query_arg(['action' => 'bapopup_pro_resend', 'subscriber' => (int) $item['id']], admin_url('admin-post.php')), 'bapopup_pro_resend_' . (int) $item['id']);
                return '<span class="bap-pro-fail" title="' . esc_attr($item['sync_error']) . '">' . esc_html(sprintf(
                    /* translators: %s: email service name */
                    __('Échec · %s', 'popnova'), $label
                )) . '</span><div class="row-actions visible"><a href="' . esc_url($resend) . '">' . esc_html__('Renvoyer', 'popnova') . '</a></div>';
            case 'none':
                return '<span class="bap-pro-no">' . esc_html__('Site seulement', 'popnova') . '</span>';
            default:
                return '<span aria-hidden="true">—</span>';
        }
    }

    protected function get_sortable_columns() {
        return ['email' => ['email', false], 'name' => ['name', false], 'created_at' => ['created_at', true]];
    }

    protected function get_bulk_actions() {
        return ['delete' => __('Supprimer', 'popnova')];
    }

    /** Deletes the subscribers chosen with a row link or the bulk action. Returns the notice to show, if any. */
    public function process_actions() {
        if ($this->current_action() !== 'delete') return '';

        if (isset($_GET['subscriber'])) {
            check_admin_referer('bapopup_pro_delete_' . absint($_GET['subscriber']));
            $ids = [absint($_GET['subscriber'])];
        } else {
            check_admin_referer('bulk-' . $this->_args['plural']);
            $ids = isset($_REQUEST['subscribers']) ? array_map('absint', (array) wp_unslash($_REQUEST['subscribers'])) : [];
        }
        $done = Subscribers::delete($ids);
        /* translators: %d: number of subscribers deleted */
        return sprintf(_n('%d inscrit supprimé.', '%d inscrits supprimés.', $done, 'popnova'), $done);
    }

    public function prepare_items() {
        $per_page = 20;
        // phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only sorting.
        $orderby = isset($_GET['orderby']) ? sanitize_key($_GET['orderby']) : 'created_at';
        $order   = isset($_GET['order']) ? sanitize_key($_GET['order']) : 'desc';
        // phpcs:enable
        $result = Subscribers::query([
            'search'   => $this->search_term(),
            'popup_id' => $this->popup_filter(),
            'orderby'  => $orderby,
            'order'    => $order,
            'per_page' => $per_page,
            'page'     => $this->get_pagenum(),
        ]);
        $this->items = $result['items'];
        $this->_column_headers = [$this->get_columns(), [], $this->get_sortable_columns()];
        $this->set_pagination_args(['total_items' => $result['total'], 'per_page' => $per_page]);
    }

    protected function extra_tablenav($which) {
        if ($which !== 'top') return;
        $popups = get_posts(['post_type' => 'popnova', 'post_status' => 'any', 'posts_per_page' => 200, 'orderby' => 'title', 'order' => 'ASC']);
        ?>
        <div class="alignleft actions">
            <label class="screen-reader-text" for="bap-popup-filter"><?php esc_html_e('Filtrer par popup', 'popnova'); ?></label>
            <select name="popup_id" id="bap-popup-filter">
                <option value="0"><?php esc_html_e('Tous les popups', 'popnova'); ?></option>
                <?php foreach ($popups as $p) : ?>
                    <option value="<?php echo (int) $p->ID; ?>" <?php selected($this->popup_filter(), $p->ID); ?>><?php echo esc_html($p->post_title !== '' ? $p->post_title : '#' . $p->ID); ?></option>
                <?php endforeach; ?>
            </select>
            <?php submit_button(__('Filtrer', 'popnova'), '', 'filter_action', false); ?>
        </div>
        <?php
    }

    public function no_items() {
        esc_html_e('Aucun inscrit pour le moment. Activez le formulaire dans le panneau « Formulaire » de l’éditeur visuel d’un popup.', 'popnova');
    }

    protected function column_cb($item) {
        return '<input type="checkbox" name="subscribers[]" value="' . (int) $item['id'] . '">';
    }

    protected function column_email($item) {
        $delete = wp_nonce_url(Subscribers_Page::url(['action' => 'delete', 'subscriber' => (int) $item['id']]), 'bapopup_pro_delete_' . (int) $item['id']);
        $actions = [
            'delete' => '<a href="' . esc_url($delete) . '" onclick="return confirm(\'' . esc_js(__('Supprimer cet inscrit ?', 'popnova')) . '\');">' . esc_html__('Supprimer', 'popnova') . '</a>',
        ];
        return '<strong><a href="mailto:' . esc_attr($item['email']) . '">' . esc_html($item['email']) . '</a></strong>' . $this->row_actions($actions);
    }

    protected function column_name($item) {
        return $item['name'] !== '' ? esc_html($item['name']) : '<span aria-hidden="true">—</span>';
    }

    protected function column_popup($item) {
        $pid = (int) $item['popup_id'];
        if (!$pid) return '—';
        if (!isset($this->popup_titles[$pid])) {
            $this->popup_titles[$pid] = get_the_title($pid);
        }
        $title = $this->popup_titles[$pid] !== '' ? $this->popup_titles[$pid] : '#' . $pid;
        return '<a href="' . esc_url(Subscribers_Page::url(['popup_id' => $pid])) . '">' . esc_html($title) . '</a>';
    }

    protected function column_consent($item) {
        return $item['consent'] ? '<span class="bap-pro-yes">' . esc_html__('Oui', 'popnova') . '</span>' : '<span class="bap-pro-no">' . esc_html__('Non', 'popnova') . '</span>';
    }

    protected function column_created_at($item) {
        $ts = strtotime($item['created_at'] . ' UTC');
        return esc_html(wp_date(get_option('date_format') . ' ' . get_option('time_format'), $ts));
    }
}
