<?php
/**
 * Plugin Name:       Popnova
 * Description:       Create beautiful popups without code: visual editor, ready-made templates, AI popup generator (your own Claude, OpenAI or Gemini key), signup forms with Mailchimp, Brevo and MailerLite, statistics, A/B tests, advanced targeting, scheduling and age verification.
 * Version:           6.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Abdelhay Bennani
 * Author URI:        https://bennani.vercel.app
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       popnova
 *
 * @package Popnova
 */

if (!defined('ABSPATH')) exit;

/**
 * True when the older "BApopup" plugin (installed from a .zip, main file bapopup.php) is active.
 * It uses the same code names and cannot be changed, so Popnova stays off while it runs:
 * WordPress may load either plugin first (alphabetical order of their folders).
 */
function bapopup_old_plugin_active() {
    if (defined('BAPOPUP_VERSION')) {
        return true;
    }
    $active = (array) get_option('active_plugins', []);
    if (is_multisite()) {
        $active = array_merge($active, array_keys((array) get_site_option('active_sitewide_plugins', [])));
    }
    foreach ($active as $plugin) {
        if (strtolower(basename((string) $plugin)) === 'bapopup.php') {
            return true;
        }
    }
    return false;
}

if (bapopup_old_plugin_active()) {
    add_action('admin_notices', function () {
        echo '<div class="notice notice-error"><p>' . esc_html__('Popnova : désactivez d’abord l’ancienne extension « BApopup ». Vos popups et réglages sont conservés et repris par Popnova.', 'popnova') . '</p></div>';
    });
    return;
}

define('BAPOPUP_VERSION', '6.0');
define('BAPOPUP_FILE', __FILE__);
define('BAPOPUP_PATH', plugin_dir_path(__FILE__));
define('BAPOPUP_URL', plugin_dir_url(__FILE__));

require_once BAPOPUP_PATH . 'includes/class-design.php';
require_once BAPOPUP_PATH . 'includes/class-admin.php';
require_once BAPOPUP_PATH . 'includes/class-popnova.php';
require_once BAPOPUP_PATH . 'includes/class-post-type.php';
require_once BAPOPUP_PATH . 'includes/class-settings.php';
require_once BAPOPUP_PATH . 'includes/class-deactivate.php';
require_once BAPOPUP_PATH . 'includes/class-features.php';
require_once BAPOPUP_PATH . 'includes/class-i18n.php';

BApopUp\I18n::init();

function bapopup_init() {
    $bapopup = new BApopUp\BApopUp();
    $bapopup->init_plugin();

    if (is_admin()) {
        BApopUp\Deactivate::init();
    }
}
add_action('plugins_loaded', 'bapopup_init');
// Forms, subscribers, email marketing, statistics, targeting, A/B tests and AI: before the screens are built.
add_action('plugins_loaded', ['BApopUp\\Features', 'boot'], 5);

add_action('wp_ajax_bapopup_deactivate', function () {
    check_ajax_referer('bapopup_deactivate', 'nonce');
    if (!current_user_can('activate_plugins')) {
        wp_send_json_error(null, 403);
    }

    $type = isset($_POST['type']) ? sanitize_key(wp_unslash($_POST['type'])) : 'keep';
    if ($type === 'complete') {
        BApopUp\Deactivate::force_cleanup();
    }
    deactivate_plugins(plugin_basename(__FILE__));
    wp_send_json_success();
});

register_activation_hook(__FILE__, ['BApopUp\\BApopUp', 'activate']);
register_deactivation_hook(__FILE__, function () {
    wp_clear_scheduled_hook('bapopup_license_check');
    wp_clear_scheduled_hook('bapopup_pro_retry_sync');
});
