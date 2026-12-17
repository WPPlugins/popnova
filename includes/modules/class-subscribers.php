<?php
namespace BApopUp\Modules;

if (!defined('ABSPATH')) exit;

/**
 * Subscribers collected by the popup forms: one row per email address, in the table {prefix}bapopup_subscribers.
 */
class Subscribers {
    const DB_VERSION = '3';
    const DB_OPTION  = 'bapopup_pro_db_version';

    public static function table() {
        global $wpdb;
        return $wpdb->prefix . 'bapopup_subscribers';
    }

    public static function init() {
        add_filter('wp_privacy_personal_data_exporters', [self::class, 'register_exporter']);
        add_filter('wp_privacy_personal_data_erasers', [self::class, 'register_eraser']);
    }

    /** Creates or updates the table (activation, or a new version of the plugin). */
    public static function install() {
        global $wpdb;
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $table   = self::table();
        $charset = $wpdb->get_charset_collate();
        dbDelta("CREATE TABLE {$table} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            email varchar(190) NOT NULL,
            name varchar(100) NOT NULL DEFAULT '',
            popup_id bigint(20) unsigned NOT NULL DEFAULT 0,
            consent tinyint(1) NOT NULL DEFAULT 0,
            source_url varchar(255) NOT NULL DEFAULT '',
            fields longtext,
            provider varchar(20) NOT NULL DEFAULT '',
            list_id varchar(64) NOT NULL DEFAULT '',
            sync_status varchar(10) NOT NULL DEFAULT '',
            sync_error varchar(255) NOT NULL DEFAULT '',
            sync_attempts tinyint(3) unsigned NOT NULL DEFAULT 0,
            synced_at datetime DEFAULT NULL,
            created_at datetime NOT NULL,
            updated_at datetime NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY email (email),
            KEY popup_id (popup_id),
            KEY created_at (created_at)
        ) {$charset};");

        update_option(self::DB_OPTION, self::DB_VERSION, false);
    }

    public static function maybe_upgrade() {
        if (get_option(self::DB_OPTION) !== self::DB_VERSION) {
            self::install();
        }
    }

    /**
     * Adds a subscriber, or updates the existing one with the same email (name filled in, consent kept).
     *
     * @return int Subscriber ID, 0 on failure.
     */
    /**
     * @param array $fields Extra form fields: list of ['label', 'tag', 'value'].
     */
    public static function add($email, $name, $popup_id, $consent, $source_url, array $fields = []) {
        global $wpdb;
        $now   = current_time('mysql', true);
        $table = self::table();

        // phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- custom table, write query.
        $done = $wpdb->query($wpdb->prepare(
            "INSERT INTO {$table} (email, name, popup_id, consent, source_url, fields, created_at, updated_at)
             VALUES (%s, %s, %d, %d, %s, %s, %s, %s)
             ON DUPLICATE KEY UPDATE
                id = LAST_INSERT_ID(id),
                name = IF(VALUES(name) <> '', VALUES(name), name),
                consent = GREATEST(consent, VALUES(consent)),
                fields = IF(VALUES(fields) <> '[]', VALUES(fields), fields),
                updated_at = VALUES(updated_at)",
            strtolower($email), $name, (int) $popup_id, $consent ? 1 : 0, $source_url, wp_json_encode(array_values($fields)), $now, $now
        ));
        // phpcs:enable
        return $done === false ? 0 : (int) $wpdb->insert_id;
    }

    /**
     * @param array $args search, popup_id, orderby (email|name|created_at), order, per_page, page
     * @return array{items: array, total: int}
     */
    public static function query(array $args = []) {
        global $wpdb;
        $table = self::table();
        $args  = wp_parse_args($args, ['search' => '', 'popup_id' => 0, 'orderby' => 'created_at', 'order' => 'DESC', 'per_page' => 20, 'page' => 1]);

        // Always at least one placeholder, so every query goes through $wpdb->prepare().
        $where  = '1=%d';
        $params = [1];
        if ($args['search'] !== '') {
            $like     = '%' . $wpdb->esc_like($args['search']) . '%';
            $where   .= ' AND (email LIKE %s OR name LIKE %s)';
            $params[] = $like;
            $params[] = $like;
        }
        if ($args['popup_id']) {
            $where   .= ' AND popup_id = %d';
            $params[] = (int) $args['popup_id'];
        }

        $orderby = in_array($args['orderby'], ['email', 'name', 'created_at'], true) ? $args['orderby'] : 'created_at';
        $order   = strtoupper($args['order']) === 'ASC' ? 'ASC' : 'DESC';
        $limit   = max(1, (int) $args['per_page']);
        $offset  = max(0, ((int) $args['page'] - 1) * $limit);

        // phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, PluginCheck.Security.DirectDB.UnescapedDBParameter -- custom table; $where holds placeholders only, $orderby / $order are whitelisted.
        $total = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$table} WHERE {$where}", $params));
        $items = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$table} WHERE {$where} ORDER BY {$orderby} {$order}, id {$order} LIMIT %d OFFSET %d",
            array_merge($params, [$limit, $offset])
        ), ARRAY_A);
        // phpcs:enable

        return ['items' => $items ?: [], 'total' => $total];
    }

    public static function count() {
        global $wpdb;
        $table = self::table();
        return (int) $wpdb->get_var("SELECT COUNT(*) FROM {$table}"); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- custom table, no input.
    }

    /** @param int[] $ids */
    public static function delete(array $ids) {
        global $wpdb;
        $ids = array_values(array_filter(array_map('absint', $ids)));
        if (!$ids) return 0;
        $table = self::table();
        $in    = implode(',', array_fill(0, count($ids), '%d'));
        return (int) $wpdb->query($wpdb->prepare("DELETE FROM {$table} WHERE id IN ({$in})", $ids)); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, PluginCheck.Security.DirectDB.UnescapedDBParameter -- custom table, placeholders only.
    }

    public static function get($id) {
        global $wpdb;
        $table = self::table();
        return $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE id = %d", (int) $id), ARRAY_A); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- custom table.
    }

    /**
     * Records where the subscriber was sent (email service) and how it went.
     *
     * @param string $status sent | failed | none (no service chosen)
     */
    public static function set_sync($id, $provider, $list_id, $status, $error = '', $attempts = null) {
        global $wpdb;
        $data = [
            'provider'    => substr((string) $provider, 0, 20),
            'list_id'     => substr((string) $list_id, 0, 64),
            'sync_status' => $status,
            'sync_error'  => mb_substr((string) $error, 0, 255),
            'synced_at'   => current_time('mysql', true),
        ];
        if ($attempts !== null) {
            $data['sync_attempts'] = min(255, (int) $attempts);
        }
        $wpdb->update(self::table(), $data, ['id' => (int) $id]); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- custom table.
    }

    /** Extra fields of a subscriber row: list of ['label', 'tag', 'value']. */
    public static function fields(array $row) {
        $fields = json_decode((string) ($row['fields'] ?? ''), true);
        return is_array($fields) ? array_values(array_filter($fields, 'is_array')) : [];
    }

    public static function find_by_email($email) {
        global $wpdb;
        $table = self::table();
        return $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE email = %s", strtolower($email)), ARRAY_A); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- custom table.
    }

    /* ------------------------------------------------------------------ */
    /*  Personal data (Tools > Export / Erase Personal Data)               */
    /* ------------------------------------------------------------------ */

    public static function register_exporter($exporters) {
        $exporters['popnova'] = [
            'exporter_friendly_name' => __('Inscrits Popnova', 'popnova'),
            'callback'               => [self::class, 'export_personal_data'],
        ];
        return $exporters;
    }

    public static function register_eraser($erasers) {
        $erasers['popnova'] = [
            'eraser_friendly_name' => __('Inscrits Popnova', 'popnova'),
            'callback'             => [self::class, 'erase_personal_data'],
        ];
        return $erasers;
    }

    public static function export_personal_data($email) {
        $row  = self::find_by_email($email);
        $data = [];
        if ($row) {
            $data[] = [
                'group_id'    => 'popnova',
                'group_label' => __('Inscriptions Popnova', 'popnova'),
                'item_id'     => 'popnova-subscriber-' . $row['id'],
                'data'        => [
                    ['name' => __('Email', 'popnova'), 'value' => $row['email']],
                    ['name' => __('Prénom', 'popnova'), 'value' => $row['name']],
                    ['name' => __('Consentement', 'popnova'), 'value' => $row['consent'] ? __('Oui', 'popnova') : __('Non', 'popnova')],
                    ['name' => __('Page d’inscription', 'popnova'), 'value' => $row['source_url']],
                    ['name' => __('Autres champs', 'popnova'), 'value' => implode(' ; ', array_map(function ($f) { return ($f['label'] ?? '') . ' : ' . ($f['value'] ?? ''); }, self::fields($row)))],
                    ['name' => __('Date (UTC)', 'popnova'), 'value' => $row['created_at']],
                ],
            ];
        }
        return ['data' => $data, 'done' => true];
    }

    public static function erase_personal_data($email) {
        $row     = self::find_by_email($email);
        $removed = $row ? (bool) self::delete([(int) $row['id']]) : false;
        return ['items_removed' => $removed, 'items_retained' => false, 'messages' => [], 'done' => true];
    }
}
