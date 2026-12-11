<?php
/**
 * Plugin Name:  Club Manager
 * Description:  Vereinsverwaltung für Sportvereine jeder Sportart: Platz-/Anlagenbuchung, Mitgliederverwaltung, Beiträge, Arbeitsstunden, SEPA-Export, E-Mail an Mitglieder, iCal, Stripe/PayPal und Kiosk-Display.
 * Version:      2.99.10
 * Requires PHP: 8.0
 * Requires at least: 6.0
 * Author:       weide-git
 * License:      GPL-2.0-or-later
 * License URI:  https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:  club-manager
 * Domain Path:  /languages
 */

if ( ! defined( 'ABSPATH' ) ) exit;

// Kompatibilitätsprüfung
if ( version_compare( PHP_VERSION, '8.0', '<' ) ) {
    add_action('admin_notices', function() {
        echo '<div class="notice notice-error"><p><strong>Club Manager:</strong> PHP 8.0 oder höher erforderlich. Aktuell: ' . PHP_VERSION . '</p></div>';
    });
    return;
}

// Schutz gegen doppelte Installation (alter Ordner „tennis-booking“ und neuer Ordner „club-manager“ gleichzeitig aktiv)
if ( defined( 'TB_PLUGIN_FILE' ) ) {
    add_action( 'admin_notices', function() {
        echo '<div class="notice notice-error"><p><strong>Club Manager:</strong> Das Plugin ist bereits aus einem anderen Ordner aktiv (' . esc_html( basename( dirname( TB_PLUGIN_FILE ) ) ) . '). Bitte die alte Kopie unter Plugins <strong>deaktivieren</strong> (nicht „Löschen“ – das würde die Vereinsdaten entfernen).</p></div>';
    } );
    return;
}

define( 'TB_VERSION',     '2.99.10' );
define( 'TB_PLUGIN_DIR',  plugin_dir_path( __FILE__ ) );
define( 'TB_PLUGIN_URL',  plugin_dir_url( __FILE__ ) );
define( 'TB_PLUGIN_FILE', __FILE__ );

// ── Autoloader ───────────────────────────────────────────────
spl_autoload_register( function( $class ) {
    if ( strpos($class, 'TB_') !== 0 ) return;
    $map = [
        'TB_Database'   => 'includes/class-tb-database.php',
        'TB_Booking'    => 'includes/class-tb-booking.php',
        'TB_Courts'     => 'includes/class-tb-courts.php',
        'TB_Email'      => 'includes/class-tb-email.php',
        'TB_Stripe'     => 'includes/class-tb-stripe.php',
        'TB_Shortcodes' => 'includes/class-tb-shortcodes.php',
        'TB_Ajax'       => 'includes/class-tb-ajax.php',
        'TB_iCal'       => 'includes/class-tb-ical.php',
        'TB_Recurring'  => 'includes/class-tb-recurring.php',
        'TB_Export'     => 'includes/class-tb-export.php',
        'TB_Members'    => 'includes/members/class-tb-members.php',
        'TB_Roles'      => 'includes/class-tb-roles.php',
        'TB_Captcha'    => 'includes/class-tb-captcha.php',
        'TB_Admin'      => 'admin/class-tb-admin.php',
        'TB_PayPal'     => 'includes/class-tb-paypal.php',
        'TB_Notes'      => 'includes/class-tb-notes.php',
        'TB_Security'   => 'includes/class-tb-security.php',
        'TB_JoinForm'   => 'includes/class-tb-joinform.php',
        'TB_Bulk_Email' => 'includes/class-tb-bulk-email.php',
        'TB_Mailer'     => 'includes/class-tb-mailer.php',
        'TB_Reminders'  => 'includes/class-tb-reminders.php',
        'TB_Audit'      => 'includes/class-tb-audit.php',
        'TB_Privacy'    => 'includes/class-tb-privacy.php',
        'TB_Donations'  => 'includes/class-tb-donations.php',
        'TB_Portal'     => 'includes/class-tb-portal.php',
        'TB_Waitlist'   => 'includes/class-tb-waitlist.php',
        'TB_Modules'    => 'includes/class-tb-modules.php',
        'TB_Media'      => 'includes/class-tb-media.php',
        'TB_Meters'     => 'includes/class-tb-meters.php',
        'TB_Meter_Reader' => 'includes/class-tb-meter-reader.php',
        'TB_Status'     => 'includes/class-tb-status.php',
        'TB_Booking_Reminder' => 'includes/class-tb-booking-reminder.php',
        'TB_Inventory'  => 'includes/class-tb-inventory.php',
        'TB_Defects'    => 'includes/class-tb-defects.php',
        'TB_Ops_Admin'  => 'admin/class-tb-ops-admin.php',
        'TB_Utilization'  => 'includes/class-tb-utilization.php',
        'TB_Board_Report' => 'includes/class-tb-board-report.php',
        'TB_Minutes'      => 'includes/class-tb-minutes.php',
        'TB_Club'         => 'includes/class-tb-club.php',
        'TB_Documents'    => 'includes/class-tb-documents.php',
        'TB_Inbox'        => 'includes/class-tb-inbox.php',
        'TB_Login_Security' => 'includes/class-tb-login-security.php',
        'TB_Helper_Area'  => 'includes/class-tb-helper-area.php',
        'TB_Work_Reminder' => 'includes/class-tb-work-reminder.php',
        'TB_Invoice_Reader' => 'includes/class-tb-invoice-reader.php',
        'TB_Bank_AI' => 'includes/class-tb-bank-ai.php',
        'TB_Blogpost' => 'includes/class-tb-blogpost.php',
        'TB_BSB'          => 'includes/class-tb-bsb.php',
        'TB_Bank'         => 'includes/class-tb-bank.php',
        'TB_Dunning'      => 'includes/class-tb-dunning.php',
        'TB_Shifts'       => 'includes/class-tb-shifts.php',
        'TB_Tab'          => 'includes/class-tb-tab.php',
        'TB_Budget'       => 'includes/class-tb-budget.php',
        'TB_Import'       => 'includes/class-tb-import.php',
        'TB_Updater'      => 'includes/class-tb-updater.php',
        'TB_Tasks'        => 'includes/class-tb-tasks.php',
        'TB_Setup'        => 'includes/class-tb-setup.php',
        'TB_Payouts'      => 'includes/class-tb-payouts.php',
        'TB_Events'       => 'includes/class-tb-events.php',
        'TB_Frontend'     => 'includes/class-tb-frontend.php',
        'TB_Work_Reports' => 'includes/class-tb-work-reports.php',
        'TB_Help'         => 'includes/class-tb-help.php',
        'TB_Labels'       => 'includes/class-tb-labels.php',
        'TB_Menu'         => 'includes/class-tb-menu.php',
        'TB_Toast'        => 'includes/class-tb-toast.php',
        'TB_Payments'     => 'includes/class-tb-payments.php',
        'TB_Mollie'       => 'includes/class-tb-mollie.php',
        'TB_TOTP'         => 'includes/class-tb-login-security.php',
        'TB_Imap_Client'  => 'includes/class-tb-imap.php',
        'TB_Mime'         => 'includes/class-tb-imap.php',
        'TB_Doc_Import'   => 'includes/class-tb-doc-import.php',
    ];
    if ( isset($map[$class]) ) {
        require_once TB_PLUGIN_DIR . $map[$class];
    }
} );

// ── Activation / Deactivation / Uninstall ────────────────────
register_activation_hook( __FILE__, function() {
    TB_Database::install();
    TB_Roles::register();
    // Security headers are set per-request in TB_Ajax and relevant handlers
    // Encrypt any existing plaintext sensitive data
    if ( class_exists('TB_Security') ) TB_Security::migrate_encrypt_existing_ibans();
    flush_rewrite_rules();
});

register_deactivation_hook( __FILE__, function() {
    TB_Database::deactivate();
    flush_rewrite_rules();
});

// ── Bootstrap ────────────────────────────────────────────────
// „Formular-Stil: Theme übernehmen“ → Klasse am body, damit das Plugin die Felder nicht selbst gestaltet
add_filter( 'body_class', function( $c ) { if ( class_exists( 'TB_Database' ) && TB_Database::get_setting( 'form_style', 'plugin' ) === 'theme' ) $c[] = 'tb-style-theme'; return $c; } );

// Sprache der öffentlichen Texte erzwingen (Einstellung „Sprache“); Standard: automatisch = WordPress-/Besuchersprache.
add_filter( 'plugin_locale', function( $locale, $domain ) {
    if ( $domain !== 'club-manager' || ! class_exists( 'TB_Database' ) ) return $locale;
    $f = TB_Database::get_setting( 'public_lang', 'auto' );
    if ( $f === 'de' ) return 'de_DE';
    if ( $f === 'en' ) return ( strpos( (string) $locale, 'en_' ) === 0 ) ? $locale : 'en_US';
    return $locale;
}, 10, 2 );

add_action( 'plugins_loaded', function() {
    load_plugin_textdomain( 'club-manager', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );

    // Datenbank-Upgrade prüfen
    if ( get_option('tb_db_version') !== TB_VERSION ) {
        TB_Database::install();
    } else {
        // Sicherheitsnetz: Falls die Versionsnummer bereits aktuell ist
        // (z.B. weil ein vorheriger Upload schon TB_VERSION gesetzt hatte,
        // bevor neue Spalten final im Code waren), trotzdem einmal pro
        // Tag prüfen ob alle erwarteten Spalten existieren. Sehr günstig
        // dank Transient-Cache, verhindert "Unknown column"-Fehler dauerhaft.
        if ( get_transient('tb_columns_checked') === false ) {
            TB_Database::ensure_columns_exist();
            set_transient('tb_columns_checked', '1', DAY_IN_SECONDS);
        }
    }

    TB_Roles::register();
    TB_Mailer::init();
    TB_Reminders::init();
    TB_Privacy::init();
    TB_Portal::init();
    TB_Waitlist::init();
    TB_Media::init();
    TB_Shifts::init();    // Dienstpläne (Modul „shifts“, Standard aus)
    TB_Frontend::init();  // Öffentliche Link-Seiten: optional im Website-Design
    TB_Events::init();    // Veranstaltungen (Modul „events“, Standard aus)
    TB_Setup::init();     // Einrichtungsassistent (nur Administratoren, überspringbar)
    TB_Payouts::init();   // SEPA-Überweisung (Modul „payouts“, Standard aus)
    TB_Tasks::init();     // Aufgabenliste (Modul „tasks“, Standard aus)
    TB_Updater::init();   // GitHub-Update-Prüfung (optional, Standard: aus)
    TB_Import::init();    // Import-Assistent (Spaltenzuordnung)
    TB_Budget::init();    // Wirtschaftsplan (Modul „budget“, Standard aus)
    TB_Tab::init();       // Getränke & Verzehr (Modul „tab“, Standard aus)
    TB_Dunning::init();   // Zahlungserinnerung (standardmäßig aus)
    TB_Bank::init();      // Kontoauszug-Import & Kassenbuch (Modul „bank“), „Offene Buchungen“
    TB_Meters::init();
    TB_Status::init();
    TB_Modules::init();   // zentrale Sperre ausgeschalteter Module (Seiten, Aktionen, Shortcodes)
    TB_Login_Security::init();
    TB_Helper_Area::init();
    TB_Payments::init();   // Online-Zahlung: Rückkehr, Webhooks, Freigabe nicht abgeschlossener Zahlungen
    if ( is_admin() ) { TB_BSB::init(); TB_Help::init(); TB_Menu::init(); TB_Toast::init(); }   // Hilfe & Handbuch; Menü in Gruppen mit Reitern
    add_action( 'tb_cleanup_cron', [ 'TB_Invoice_Reader', 'cleanup' ] );   // nicht übernommene Rechnungen nach 1 Tag entfernen   // Helfer-Bereich auf der Webseite (Modul, standardmäßig aus)   // Captcha, Fehlversuch-Bremse, Anmeldedauer, Zwei-Faktor (alles standardmäßig aus)
    TB_Booking_Reminder::init();
    TB_Inventory::init();
    TB_Defects::init();
    TB_Work_Reports::init();
    TB_Board_Report::init();
    TB_Minutes::init();
    TB_Documents::init();
    TB_Inbox::init();
    TB_Blogpost::init();
    // (plugins_loaded läuft lange vor wp_enqueue_scripts). Stattdessen rufen
    // TB_Shortcodes::enqueue() und TB_JoinForm::enqueue_assets() es jeweils
    // korrekt innerhalb ihres eigenen wp_enqueue_scripts-Hooks auf.
    new TB_Shortcodes();
    new TB_Ajax();
    new TB_iCal();
    new TB_PayPal();
    new TB_JoinForm(); // Öffentliches Beitrittsformular + Freigabe-Workflow

    if ( is_admin() ) {
        new TB_Admin();
        new TB_Ops_Admin();   // Mängel & Inventar (Handler, nur aktiv wenn das jeweilige Modul an ist)
    }
});

// ── DB-Version bei Update aktualisieren ──────────────────────
add_action( 'upgrader_process_complete', function( $upgrader, $options ) {
    if ( $options['action'] === 'update' && $options['type'] === 'plugin' ) {
        $plugins = $options['plugins'] ?? [];
        if ( in_array( plugin_basename( TB_PLUGIN_FILE ), (array)$plugins, true ) ) {
            TB_Database::install();
        }
    }
}, 10, 2 );
