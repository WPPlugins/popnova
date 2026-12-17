<?php
namespace BApopUp;

if (!defined('ABSPATH')) exit;

/**
 * Starts the features built on the popups: signup form, subscriber list, Mailchimp, Brevo and MailerLite,
 * statistics, advanced targeting, A/B tests and "Créer avec l'IA" (with the owner's own API key).
 *
 * They used to be a separate add-on, "Popnova Pro". Its tables and settings are reused as they are.
 * While that old add-on is still active, it already declares the same classes: these features then stay off
 * and a notice asks to deactivate it.
 */
class Features {
    public static function boot() {
        if (defined('BAPOPUP_PRO_VERSION')) {
            add_action('admin_notices', [self::class, 'old_addon_notice']);
            return;
        }

        $dir = BAPOPUP_PATH . 'includes/modules/';
        foreach ([
            'providers/class-provider.php',
            'providers/class-mailchimp.php',
            'providers/class-brevo.php',
            'providers/class-mailerlite.php',
            'class-subscribers.php',
            'class-integrations.php',
            'class-form.php',
            'class-subscribers-page.php',
            'class-emailing-page.php',
            'class-stats.php',
            'class-stats-page.php',
            'class-targeting.php',
            'class-ab.php',
            'class-ab-page.php',
            'class-ai-own.php',
            'class-ai.php',
        ] as $file) {
            require_once $dir . $file;
        }

        Modules\Subscribers::maybe_upgrade();
        Modules\Subscribers::init();
        Modules\Integrations::init();
        Modules\Form::init();
        Modules\Stats::init();
        Modules\Targeting::init();
        Modules\Ab::init();
        if (is_admin()) {
            Modules\Ai::init();
            Modules\Stats_Page::init();
            Modules\Ab_Page::init();
            Modules\Subscribers_Page::init();
            Modules\Emailing_Page::init();
        }
    }

    public static function old_addon_notice() {
        if (!current_user_can('activate_plugins')) return;
        echo '<div class="notice notice-warning"><p>' . esc_html__('Popnova inclut maintenant toutes les fonctions de l’ancienne extension « Popnova Pro » (IA, formulaires, inscrits, emailing, statistiques, tests A/B, ciblage). Désactivez puis supprimez « Popnova Pro » dans Extensions : vos inscrits, statistiques et réglages sont conservés.', 'popnova') . '</p></div>';
    }
}
