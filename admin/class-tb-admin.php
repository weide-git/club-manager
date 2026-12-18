<?php
/**
 * TB_Admin – WordPress-Backend-Verwaltung (vollständig)
 * PHP 8.0+ kompatibel
 */
if ( ! defined( 'ABSPATH' ) ) exit;

class TB_Admin {

    public function __construct() {
        add_action( 'admin_menu',            [ $this, 'register_menus' ] );
        // Nach der Helfer-Rechtefilterung (Priorität 999) gruppieren, damit nur
        // Überschriften für Gruppen mit sichtbaren Einträgen erscheinen.
        // Menü-Ordnung: TB_Menu (Gruppen mit Reitern)
        add_action( 'admin_head',            [ $this, 'menu_heading_css' ] );
        add_action( 'admin_enqueue_scripts', [ $this, 'enqueue' ] );
        add_action( 'admin_notices',         [ $this, 'admin_notices' ] );

        // Buchungs-Aktionen
        add_action( 'admin_post_tb_save_settings',          [ $this, 'save_settings' ] );
        add_action( 'admin_post_tb_reset_rate_limits',      [ $this, 'reset_rate_limits' ] );
        add_action( 'admin_post_tb_repair_database',        [ $this, 'repair_database' ] );
        add_action( 'admin_post_tb_send_test_mail',         [ $this, 'send_test_mail' ] );
        add_action( 'admin_post_tb_save_court',             [ $this, 'save_court' ] );
        add_action( 'admin_post_tb_delete_court',           [ $this, 'delete_court' ] );
        add_action( 'admin_post_tb_hard_delete_court',      [ $this, 'hard_delete_court' ] );
        add_action( 'admin_post_tb_update_booking_status',  [ $this, 'update_booking_status' ] );
        add_action( 'admin_post_tb_update_booking',         [ $this, 'update_booking' ] );
        add_action( 'admin_post_tb_create_single_booking',  [ $this, 'create_single_booking' ] );
        add_action( 'admin_post_tb_delete_booking',         [ $this, 'delete_booking' ] );
        add_action( 'admin_post_tb_delete_recurring',       [ $this, 'delete_recurring' ] );
        add_action( 'admin_post_tb_recalc_recurring_prices', [ $this, 'recalc_recurring_prices' ] );
        add_action( 'admin_post_tb_recalc_all_prices',        [ $this, 'recalc_all_prices' ] );
        add_action( 'admin_post_tb_block_slot',             [ $this, 'block_slot' ] );
        add_action( 'admin_post_tb_delete_block',           [ $this, 'delete_block' ] );
        add_action( 'admin_post_tb_create_recurring',       [ $this, 'create_recurring' ] );
        add_action( 'admin_post_tb_update_recurring',       [ $this, 'update_recurring' ] );
        add_action( 'admin_post_tb_cancel_recurring',       [ $this, 'cancel_recurring' ] );

        // Mitglieder-Aktionen
        add_action( 'admin_post_tb_save_member',            [ $this, 'save_member' ] );
        add_action( 'admin_post_tb_approve_member_now',     [ $this, 'approve_member_now' ] );
        add_action( 'admin_post_tb_delete_member',          [ $this, 'delete_member' ] );
        add_action( 'admin_post_tb_hard_delete_member',     [ $this, 'hard_delete_member' ] );
        add_action( 'admin_post_tb_bulk_members',           [ $this, 'bulk_members' ] );
        add_action( 'admin_post_tb_import_members',         [ $this, 'import_members' ] );
        add_action( 'admin_post_tb_excel_import',           [ $this, 'excel_import' ] );
        add_action( 'admin_post_tb_toggle_import',          [ $this, 'toggle_import' ] );
        add_action( 'admin_post_tb_generate_fees',          [ $this, 'generate_fees' ] );
        add_action( 'admin_post_tb_mark_fee_paid',          [ $this, 'mark_fee_paid' ] );
        add_action( 'admin_post_tb_waive_fee',              [ $this, 'waive_fee' ] );
        add_action( 'admin_post_tb_add_work_hours',         [ $this, 'add_work_hours' ] );
        add_action( 'admin_post_tb_save_categories',        [ $this, 'save_categories' ] );
        add_action( 'admin_post_tb_add_category',           [ $this, 'add_category' ] );

        // CSV/SEPA-Exports
        add_action( 'admin_post_tb_export_bookings',        [ $this, 'export_bookings' ] );
        add_action( 'admin_post_tb_export_members',         [ $this, 'export_members' ] );
        add_action( 'admin_post_tb_export_fees',            [ $this, 'export_fees' ] );
        add_action( 'admin_post_tb_export_sepa',            [ $this, 'export_sepa' ] );
        add_action( 'admin_post_tb_export_sepa_beitrag',      [ $this, 'export_sepa_beitrag' ] );
        add_action( 'admin_post_tb_export_sepa_test',  [ $this, 'export_sepa_test' ] );
        add_action( 'admin_post_tb_sepa_probe',        [ $this, 'sepa_probe_download' ] );
        add_action( 'admin_post_tb_sepa_redownload',   [ $this, 'sepa_redownload' ] );
        add_action( 'admin_post_tb_sepa_withdraw',     [ $this, 'sepa_withdraw' ] );
        add_action( 'admin_post_tb_export_sepa_arbeitsstunden', [ $this, 'export_sepa_arbeitsstunden' ] );
        add_action( 'admin_post_tb_generate_work_hours_dues', [ $this, 'generate_work_hours_dues_action' ] );
        add_action( 'admin_post_tb_set_paid_via', [ $this, 'set_paid_via' ] );
        add_action( 'admin_post_tb_email_create_campaign', [ $this, 'email_create_campaign' ] );
        add_action( 'wp_ajax_tb_email_send_test',          [ $this, 'ajax_email_send_test' ] );
        add_action( 'wp_ajax_tb_email_send_batch',          [ $this, 'ajax_email_send_batch' ] );
        add_action( 'wp_ajax_tb_save_email_signature',      [ $this, 'ajax_save_email_signature' ] );
        add_action( 'wp_ajax_tb_smtp_test',                 [ $this, 'ajax_smtp_test' ] );
        add_action( 'admin_post_tb_export_work_hours',      [ $this, 'export_work_hours' ] );
        add_action( 'admin_post_tb_export_work_balance',    [ $this, 'export_work_balance' ] );

        // Berichte & Notizen
        add_action( 'admin_post_tb_save_report',         [ $this, 'save_report' ] );
        add_action( 'admin_post_tb_delete_report',       [ $this, 'delete_report' ] );
        add_action( 'admin_post_tb_save_court_type',     [ $this, 'save_court_type' ] );
        add_action( 'admin_post_tb_save_helper',         [ $this, 'save_helper' ] );
        add_action( 'admin_post_tb_revoke_helper',       [ $this, 'revoke_helper' ] );
        add_action( 'admin_post_tb_save_reminder_rule',   [ $this, 'save_reminder_rule' ] );
        add_action( 'admin_post_tb_delete_reminder_rule', [ $this, 'delete_reminder_rule' ] );
        add_action( 'admin_post_tb_save_member_reason',   [ $this, 'save_member_reason' ] );
        add_action( 'admin_post_tb_delete_member_reason', [ $this, 'delete_member_reason' ] );
        add_action( 'admin_post_tb_save_age_bracket',     [ $this, 'save_age_bracket' ] );
        add_action( 'admin_post_tb_delete_age_bracket',   [ $this, 'delete_age_bracket' ] );
        add_action( 'admin_post_tb_exit_member',          [ $this, 'exit_member' ] );
        add_action( 'admin_post_tb_save_exit_settings',   [ $this, 'save_exit_settings' ] );
        add_action( 'admin_post_tb_privacy_export',       [ $this, 'privacy_export' ] );
        add_action( 'admin_post_tb_anonymize_member',     [ $this, 'anonymize_member' ] );
        add_action( 'admin_post_tb_save_privacy_settings',[ $this, 'save_privacy_settings' ] );
        add_action( 'admin_post_tb_save_portal_settings', [ $this, 'save_portal_settings' ] );
        add_action( 'admin_post_tb_save_modules',         [ $this, 'save_modules' ] );
        add_action( 'admin_post_tb_login_security_save', [ $this, 'save_login_security' ] );
        add_action( 'admin_post_tb_ha_settings', [ $this, 'save_helper_area' ] );
        add_action( 'admin_post_tb_status_testmail',      [ $this, 'status_testmail' ] );
        add_action( 'admin_post_tb_meter_add_reading',    [ $this, 'meter_add_reading' ] );
        add_action( 'admin_post_tb_meter_update_reading', [ $this, 'meter_update_reading' ] );
        add_action( 'admin_post_tb_meter_backfill_upload',[ $this, 'meter_backfill_upload' ] );
        add_action( 'wp_ajax_tb_meter_backfill_file',     [ $this, 'meter_backfill_file' ] );
        add_action( 'wp_ajax_tb_meter_shrink_photos',     [ $this, 'meter_shrink_photos' ] );
        add_action( 'admin_post_tb_meter_gemini_models',  [ $this, 'meter_gemini_models' ] );
        add_action( 'wp_ajax_tb_meter_read_upload',       [ $this, 'meter_read_upload' ] );
        add_action( 'wp_ajax_tb_meter_read_media',        [ $this, 'meter_read_media' ] );
        add_action( 'admin_post_tb_meter_save_ocr',       [ $this, 'meter_save_ocr' ] );
        add_action( 'admin_post_tb_meter_ocr_test',       [ $this, 'meter_ocr_test' ] );
        add_action( 'admin_post_tb_meter_backfill_save',  [ $this, 'meter_backfill_save' ] );
        add_action( 'admin_post_tb_meter_attach_photo',   [ $this, 'meter_attach_photo' ] );
        add_action( 'admin_post_tb_meter_remove_photo',   [ $this, 'meter_remove_photo' ] );
        add_action( 'admin_post_tb_meter_delete_reading', [ $this, 'meter_delete_reading' ] );
        add_action( 'admin_post_tb_meter_save',           [ $this, 'meter_save' ] );
        add_action( 'admin_post_tb_meter_delete',         [ $this, 'meter_delete' ] );
        add_action( 'admin_post_tb_meter_token',          [ $this, 'meter_token' ] );
        add_action( 'admin_post_tb_meter_save_settings',  [ $this, 'meter_save_settings' ] );
        add_action( 'admin_post_tb_meter_csv',            [ $this, 'meter_csv' ] );
        add_action( 'admin_post_tb_meter_zip',            [ $this, 'meter_zip' ] );
        add_action( 'admin_post_tb_save_booking_extras',  [ $this, 'save_booking_extras' ] );
        add_action( 'admin_post_tb_remove_waitlist_entry',[ $this, 'remove_waitlist_entry' ] );
        add_action( 'admin_post_tb_run_waitlist',         [ $this, 'run_waitlist' ] );
        add_action( 'admin_post_tb_create_portal_page',   [ $this, 'create_portal_page' ] );
        add_action( 'admin_post_tb_decide_request',       [ $this, 'decide_request' ] );
        add_action( 'admin_post_tb_save_donor',           [ $this, 'save_donor' ] );
        add_action( 'admin_post_tb_delete_donor',         [ $this, 'delete_donor' ] );
        add_action( 'admin_post_tb_save_donation',        [ $this, 'save_donation' ] );
        add_action( 'admin_post_tb_delete_donation',      [ $this, 'delete_donation' ] );
        add_action( 'admin_post_tb_issue_receipt',        [ $this, 'issue_receipt' ] );
        add_action( 'admin_post_tb_cancel_receipt',       [ $this, 'cancel_receipt' ] );
        add_action( 'admin_post_tb_view_receipt',         [ $this, 'view_receipt' ] );
        add_action( 'admin_post_tb_save_donation_settings',[ $this, 'save_donation_settings' ] );
        add_action( 'admin_post_tb_save_agreement',       [ $this, 'save_agreement' ] );
        add_action( 'admin_post_tb_delete_agreement',     [ $this, 'delete_agreement' ] );
        add_action( 'admin_post_tb_record_waiver',        [ $this, 'record_waiver' ] );
        add_action( 'admin_post_tb_withdraw_waiver',      [ $this, 'withdraw_waiver' ] );
        add_action( 'admin_post_tb_view_agreement',       [ $this, 'view_agreement' ] );
        add_action( 'admin_post_tb_preview_document',     [ $this, 'preview_document' ] );
        add_action( 'admin_post_tb_test_reminder_run',    [ $this, 'test_reminder_run' ] );
        add_action( 'admin_post_tb_save_birthday_greeting', [ $this, 'save_birthday_greeting' ] );
        add_action( 'admin_post_tb_test_birthday_greeting', [ $this, 'test_birthday_greeting' ] );
        add_action( 'admin_post_tb_archive_bulk_delete', [ $this, 'archive_bulk_delete' ] );
        add_action( 'admin_post_tb_merge_members',       [ $this, 'merge_members' ] );
        add_action( 'admin_post_tb_ignore_duplicate',    [ $this, 'ignore_duplicate' ] );
        add_action( 'admin_post_tb_unignore_duplicate',  [ $this, 'unignore_duplicate' ] );
        add_action( 'admin_post_tb_resend_join_confirmation', [ $this, 'resend_join_confirmation' ] );
        add_action( 'admin_post_tb_export_custom_report', [ $this, 'export_custom_report' ] );
        add_action( 'admin_post_tb_delete_court_type',   [ $this, 'delete_court_type' ] );

        // Cleanup-Cron
        add_action( 'tb_cleanup_cron', [ 'TB_Database', 'run_cleanup' ] );

        // Shortcode für Display-Ansicht
        add_shortcode('tennis_display', [ $this, 'display_shortcode' ]);
        add_shortcode( 'club_display', [ $this, 'display_shortcode' ]);
    }

    // ── Menüs ─────────────────────────────────────────────────────

    public function register_menus() {
        add_menu_page( __('Club Manager','club-manager'), __('Club Manager','club-manager'),
            'read', 'tennis-booking', [ $this, 'page_bookings' ], 'dashicons-calendar-alt', 30 );

        add_submenu_page('tennis-booking', __('Übersicht','club-manager'),     __('🏠 Übersicht','club-manager'),  'read', 'tennis-dashboard', [$this,'page_dashboard']);
        add_submenu_page('tennis-booking', __('Erinnerung & Warteliste','club-manager'), __('🔔 Erinnerung & Warteliste','club-manager'), 'manage_options', 'tennis-booking-extras', [$this,'page_booking_extras']);
        add_submenu_page('tennis-booking', __('Einrichtung','club-manager'), __('🧭 Einrichtung','club-manager'), 'manage_options', 'tennis-setup', function () { include TB_PLUGIN_DIR . 'admin/views/setup.php'; } );
        add_submenu_page('tennis-booking', __('Module','club-manager'), __('🧩 Module','club-manager'), 'manage_options', 'tennis-modules', [$this,'page_modules']);
        add_submenu_page('tennis-booking', __('Systemstatus','club-manager'), __('🩺 Systemstatus','club-manager'), 'manage_options', 'tennis-status', [$this,'page_status']);
        add_submenu_page('tennis-booking', __('Helfer-Bereich','club-manager'), __('📱 Helfer-Bereich','club-manager'), 'manage_options', 'tennis-helper-area', function () { include TB_PLUGIN_DIR . 'admin/views/helper-area.php'; } );
        add_submenu_page('tennis-booking', __('Anmeldung & Sicherheit','club-manager'), __('🔒 Anmeldung & Sicherheit','club-manager'), 'manage_options', 'tennis-login-security', function () { include TB_PLUGIN_DIR . 'admin/views/login-security.php'; } );
        if ( TB_Meters::active() ) {   // Modul ausgeschaltet = im Menü unsichtbar
            add_submenu_page('tennis-booking', __('Zählerstände','club-manager'), __('📟 Zählerstände','club-manager'), 'read', 'tennis-meters', [$this,'page_meters']);
        }
        if ( TB_Defects::active() ) {   // Modul ausgeschaltet = im Menü unsichtbar
            $dn = TB_Defects::open_counts()['new'];
            add_submenu_page('tennis-booking', __('Mängel','club-manager'), __('🛠 Mängel','club-manager') . ( $dn ? ' <span class="awaiting-mod">' . (int) $dn . '</span>' : '' ), 'read', 'tennis-defects', [ 'TB_Ops_Admin', 'page_defects' ]);
        }
        if ( TB_Inventory::active() ) {
            add_submenu_page('tennis-booking', __('Inventar','club-manager'), __('📦 Inventar','club-manager'), 'read', 'tennis-inventory', [ 'TB_Ops_Admin', 'page_inventory' ]);
        }
        if ( TB_Events::active() ) {
            add_submenu_page('tennis-booking', __('Veranstaltungen','club-manager'), __('🎉 Veranstaltungen','club-manager'), 'read', 'tennis-events', function () { include TB_PLUGIN_DIR . 'admin/views/events.php'; } );
        }
        if ( TB_Budget::active() ) {
            add_submenu_page('tennis-booking', __('Wirtschaftsplan','club-manager'), __('📊 Wirtschaftsplan','club-manager'), 'read', 'tennis-budget', function () { include TB_PLUGIN_DIR . 'admin/views/budget.php'; } );
        }
        if ( TB_Tab::active() ) {
            add_submenu_page('tennis-booking', __('Getränke & Verzehr','club-manager'), __('🍺 Getränke & Verzehr','club-manager'), 'read', 'tennis-tab', function () { include TB_PLUGIN_DIR . 'admin/views/tab.php'; } );
        }
        if ( TB_Shifts::active() ) {
            add_submenu_page('tennis-booking', __('Dienstpläne','club-manager'), __('🗓 Dienstpläne','club-manager'), 'read', 'tennis-shifts', function () { include TB_PLUGIN_DIR . 'admin/views/shifts.php'; } );
        }
        if ( TB_Payouts::active() ) {
            add_submenu_page('tennis-booking', __('Auszahlungen','club-manager'), __('💸 Auszahlungen','club-manager'), 'read', 'tennis-payouts', function () { include TB_PLUGIN_DIR . 'admin/views/payouts.php'; } );
        }
        if ( TB_Tasks::active() ) {
            add_submenu_page('tennis-booking', __('Aufgaben','club-manager'), __('✅ Aufgaben','club-manager'), 'read', 'tennis-tasks', function () { include TB_PLUGIN_DIR . 'admin/views/tasks.php'; } );
        }
        if ( TB_Minutes::active() ) {
            add_submenu_page('tennis-booking', __('Protokolle','club-manager'), __('📝 Protokolle','club-manager'), 'read', 'tennis-minutes', [ 'TB_Ops_Admin', 'page_minutes' ]);
        }
        if ( TB_Documents::active() ) {
            add_submenu_page('tennis-booking', __('Vereinsdokumente','club-manager'), __('📚 Vereinsdokumente','club-manager'), 'read', 'tennis-documents', [ 'TB_Ops_Admin', 'page_documents' ]);
        }
        add_submenu_page('tennis-booking', __('Mitgliederbereich','club-manager'), __('🌐 Mitgliederbereich','club-manager'), 'manage_options', 'tennis-portal', [$this,'page_portal']);
        if ( TB_Portal::active() ) {   // ausgeschaltet = im Menü komplett unsichtbar
            $req_n = TB_Portal::pending_count_for_user();
            add_submenu_page('tennis-booking', __('Anträge','club-manager'), __('📥 Anträge','club-manager') . ( $req_n ? ' <span class="awaiting-mod">' . (int) $req_n . '</span>' : '' ), 'read', 'tennis-requests', [$this,'page_requests']);
        }
        if ( TB_BSB::active() ) add_submenu_page('tennis-booking', __('BSB-Bestandserhebung','club-manager'), __('📋 BSB-Bestandserhebung','club-manager'), 'manage_options', 'tennis-bsb', function () { include TB_PLUGIN_DIR . 'admin/views/bsb.php'; } );
        add_submenu_page('tennis-booking', __('Spenden','club-manager'), __('🎁 Spenden','club-manager'), 'manage_options', 'tennis-donations', [$this,'page_donations']);
        if ( TB_Modules::enabled( 'booking' ) ) add_submenu_page('tennis-booking', __('Offene Buchungen','club-manager'), __('💳 Offene Buchungen','club-manager'), 'read', 'tennis-open-bookings', function () { include TB_PLUGIN_DIR . 'admin/views/open-bookings.php'; } );
        if ( TB_Bank::active() ) {
            $bn = TB_Bank::can() ? TB_Bank::todo_count() : 0;
            add_submenu_page('tennis-booking', __('Kassierer-Start','club-manager'), __('🧭 Kassierer-Start','club-manager'), 'read', 'tennis-treasurer', function () { include TB_PLUGIN_DIR . 'admin/views/treasurer.php'; } );
            add_submenu_page('tennis-booking', __('Kontoauszug & Kassenbuch','club-manager'), __('🏦 Kontoauszug & Kassenbuch','club-manager') . ( $bn ? ' <span class="awaiting-mod">' . (int) $bn . '</span>' : '' ), 'read', 'tennis-bank', function () { include TB_PLUGIN_DIR . 'admin/views/bank.php'; } );
            add_submenu_page('tennis-booking', __('Kassenprüfung','club-manager'), __('🧾 Kassenprüfung','club-manager'), 'read', 'tennis-cash-audit', function () { include TB_PLUGIN_DIR . 'admin/views/cash-audit.php'; } );
        }
        add_submenu_page('tennis-booking', __('Änderungsprotokoll','club-manager'), __('📜 Änderungsprotokoll','club-manager'),'manage_options','tennis-audit', [$this,'page_audit']);
        add_submenu_page('tennis-booking', __('Buchungen','club-manager'),     __('Buchungen','club-manager'),     'read',   'tennis-booking',          [$this,'page_bookings']);
        add_submenu_page('tennis-booking', __('Wiederkehrend','club-manager'), __('Wiederkehrend','club-manager'), 'read', 'tennis-recurring',         [$this,'page_recurring']);
        add_submenu_page('tennis-booking', __('Plätze','club-manager'),        __('Plätze & Ressourcen','club-manager'),'manage_options','tennis-courts',        [$this,'page_courts']);
        add_submenu_page('tennis-booking', __('Sperrzeiten','club-manager'),   __('Sperrzeiten','club-manager'),   'read', 'tennis-blocked',           [$this,'page_blocked']);
        add_submenu_page('tennis-booking', __('Mitglieder','club-manager'),    __('Mitglieder','club-manager'),    'read',    'tennis-members',           [$this,'page_members']);
        add_submenu_page('tennis-booking', __('Beiträge','club-manager'),      __('Beiträge & Stunden','club-manager'),'manage_options','tennis-fees',           [$this,'page_fees']);
        add_submenu_page('tennis-booking', __('Berichte','club-manager'),        __('Berichte','club-manager'),        'read', 'tennis-reports',           [$this,'page_reports']);
        add_submenu_page('tennis-booking', __('Vorstandsbericht','club-manager'), __('📊 Vorstandsbericht','club-manager'), 'read', 'tennis-board-report', [ 'TB_Ops_Admin', 'page_board_report' ]);
        add_submenu_page('tennis-booking', __('Platzauslastung','club-manager'),  __('🎾 Platzauslastung','club-manager'),  'read', 'tennis-utilization',  [ 'TB_Ops_Admin', 'page_utilization' ]);
        add_submenu_page('tennis-booking', __('Mitglieder-Import','club-manager'),     __('📥 Mitglieder-Import','club-manager'),   'manage_options', 'tennis-import',            [$this,'page_import']);
        add_submenu_page('tennis-booking', __('Helfer & Rechte','club-manager'), __('🔐 Helfer & Rechte','club-manager'),'manage_options', 'tennis-helpers',          [$this,'page_helpers']);
        add_submenu_page('tennis-booking', __('Jubiläen & Geburtstage','club-manager'), __('🎂 Jubiläen & Geburtstage','club-manager'),'manage_options', 'tennis-reminders', [$this,'page_reminders']);
        add_submenu_page('tennis-booking', __('Mitglieder-Einstellungen','club-manager'), __('👤 Mitglieder-Einstellungen','club-manager'),'manage_options', 'tennis-member-settings', [$this,'page_member_settings']);
        add_submenu_page('tennis-booking', __('Antrags-Archiv','club-manager'), __('📋 Antrags-Archiv','club-manager'),'manage_options', 'tennis-join-archive',     [$this,'page_join_archive']);
        add_submenu_page('tennis-booking', __('Dubletten','club-manager'),     __('🔗 Dubletten','club-manager'),'manage_options', 'tennis-duplicates',          [$this,'page_duplicates']);
        add_submenu_page('tennis-booking', __('E-Mail an Mitglieder','club-manager'), __('📧 E-Mail an Mitglieder','club-manager'),'read','tennis-email', [$this,'page_email']);
        add_submenu_page('tennis-booking', __('Einstellungen','club-manager'),   __('Einstellungen','club-manager'),   'manage_options', 'tennis-booking-settings',  [$this,'page_settings']);

        // Ausgeschaltete Module: Menüeinträge entfernen (die Seiten selbst sperrt TB_Modules::guard_admin)
        foreach ( TB_Modules::page_map() as $slug => $mods ) {
            $on = false; foreach ( $mods as $m ) if ( TB_Modules::enabled( $m ) ) $on = true;
            if ( $on ) continue;
            global $submenu;   // alle Einträge entfernen – WordPress legt für das Hauptmenü einen zweiten Eintrag mit demselben Namen an
            if ( ! empty( $submenu['tennis-booking'] ) ) $submenu['tennis-booking'] = array_values( array_filter( $submenu['tennis-booking'], fn( $it ) => $it[2] !== $slug ) );
        }
        // „Beiträge & Stunden“ je nach aktiven Teilen benennen (Kategorien gibt es immer, wenn Mitglieder an sind)
        global $submenu;
        if ( ! empty( $submenu['tennis-booking'] ) ) foreach ( $submenu['tennis-booking'] as &$it ) {
            if ( $it[2] !== 'tennis-fees' ) continue;
            $f = TB_Modules::enabled( 'fees' ); $w = TB_Modules::enabled( 'workhours' );
            $it[0] = $f && $w ? __('Beiträge & Stunden','club-manager') : ( $f ? __('Beiträge','club-manager') : ( $w ? __('Arbeitsstunden & Kategorien','club-manager') : __('Kategorien & Tarife','club-manager') ) );
        }
        unset( $it );
    }

    /**
     * Sortiert das Club-Manager-Menü in Gruppen und fügt nicht klickbare
     * Zwischenüberschriften ein. Rein kosmetisch: Berechtigungen hängen
     * weiterhin an den einzelnen Seiten bzw. am bereits vorher gefilterten
     * $submenu – hier werden nur vorhandene Einträge umsortiert, nie neue
     * Seiten freigeschaltet. Gruppen ohne sichtbare Einträge fallen weg.
     */
    public function organize_menu() {
        global $submenu;
        if ( empty( $submenu['tennis-booking'] ) ) return;

        $groups = [
            __('Betrieb','club-manager')               => ['tennis-dashboard','tennis-booking','tennis-recurring','tennis-blocked','tennis-booking-extras','tennis-meters','tennis-defects','tennis-inventory','tennis-courts'],
            __('Mitglieder','club-manager')            => ['tennis-members','tennis-requests','tennis-join-archive','tennis-duplicates','tennis-email','tennis-reminders','tennis-shifts','tennis-events','tennis-tasks'],
            __('Finanzen & Auswertung','club-manager') => ['tennis-fees','tennis-tab','tennis-payouts','tennis-budget','tennis-donations','tennis-reports','tennis-board-report','tennis-utilization','tennis-bsb'],
            __('Verwaltung','club-manager')            => ['tennis-minutes','tennis-documents','tennis-helper-area','tennis-login-security','tennis-booking-settings','tennis-member-settings','tennis-setup','tennis-modules','tennis-portal','tennis-helpers','tennis-audit','tennis-status','tennis-import'],
        ];

        $by_slug = [];
        foreach ( $submenu['tennis-booking'] as $item ) $by_slug[ $item[2] ] = $item;

        $ordered = [];
        $first   = true;
        $placed  = [];
        foreach ( $groups as $label => $slugs ) {
            $items = [];
            foreach ( $slugs as $slug ) {
                if ( isset($by_slug[$slug]) ) { $items[] = $by_slug[$slug]; $placed[$slug] = true; }
            }
            if ( empty($items) ) continue;
            // Der Hauptmenüpunkt "Club Manager" verlinkt auf den ERSTEN Untereintrag –
            // deshalb steht vor der ersten Gruppe keine Überschrift.
            if ( ! $first ) {
                $ordered[] = [ '<span class="tb-menu-heading">' . esc_html($label) . '</span>', 'read', '#tb-group-' . sanitize_title($label), '' ];
            }
            foreach ( $items as $it ) $ordered[] = $it;
            $first = false;
        }
        // Unbekannte/zusätzlich registrierte Seiten nicht verlieren.
        foreach ( $by_slug as $slug => $item ) {
            if ( ! isset($placed[$slug]) ) $ordered[] = $item;
        }
        $submenu['tennis-booking'] = $ordered;
    }

    public function menu_heading_css() {
        echo '<style>#adminmenu .wp-submenu li:has(.tb-menu-heading){margin-top:6px}'
           . '#adminmenu .wp-submenu a:has(.tb-menu-heading){pointer-events:none;cursor:default;opacity:1!important;padding-bottom:2px}'
           . '#adminmenu .tb-menu-heading{display:block;font-size:10px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:#8c9aa5;border-top:1px solid rgba(255,255,255,.15);padding-top:8px}'
           . '#adminmenu .wp-submenu li:has(.tb-menu-heading) a:hover,#adminmenu .wp-submenu li:has(.tb-menu-heading) a:focus{color:inherit;background:none;box-shadow:none}</style>';
    }

    public function enqueue( $hook ) {
        if ( strpos($hook, 'tennis') === false ) return;
        wp_enqueue_style( 'tb-admin', TB_PLUGIN_URL . 'admin/admin.css', [], TB_VERSION );
        wp_enqueue_script('tb-admin', TB_PLUGIN_URL . 'admin/admin.js', ['jquery'], TB_VERSION, true);
        if ( isset($_GET['page']) && in_array($_GET['page'], ['tennis-email', 'tennis-booking-settings', 'tennis-donations'], true) ) {
            wp_enqueue_media();
        }
    }

    // ── Seiten ────────────────────────────────────────────────────

    public function page_bookings() {
        if ( ! TB_Roles::user_can('tb_view_bookings') ) wp_die('Keine Berechtigung.<br><small style="font-family:monospace">' . esc_html(TB_Roles::debug_string('tb_view_bookings')) . '</small>');
        $status      = sanitize_text_field($_GET['status']    ?? '');
        $date_from   = sanitize_text_field($_GET['date_from'] ?? date('Y-m-01'));
        $date_to     = sanitize_text_field($_GET['date_to']   ?? date('Y-m-t'));
        $court_id    = absint($_GET['court_id'] ?? 0); // Legacy single
        $court_ids   = isset($_GET['courts']) ? array_map('absint',(array)$_GET['courts']) : [];
        $search      = sanitize_text_field( wp_unslash( $_GET['q'] ?? '' ) );

        // Multi-court filter: pass array to get_list
        $bookings = TB_Booking::get_list([
            'status'    => $status    ?: null,
            'date_from' => $date_from,
            'date_to'   => $date_to,
            'court_id'  => $court_id  ?: null, // legacy fallback
            'court_ids' => $court_ids ?: null,  // new multi
            'search'    => $search ?: null,
            'limit'     => 500,
        ]);
        $courts = TB_Courts::get_all();
        $edit_booking = null;
        if ( ! empty($_GET['edit']) && TB_Roles::user_can('tb_manage_bookings') ) {
            $edit_booking = TB_Booking::get( absint($_GET['edit']) );
        }
        include TB_PLUGIN_DIR . 'admin/views/bookings.php';
    }

    public function page_recurring() {
        $can_manage_all = TB_Roles::user_can('tb_manage_bookings');
        $can_manage_own = TB_Roles::user_can('tb_manage_own_recurring');
        if ( ! $can_manage_all && ! $can_manage_own && ! TB_Roles::user_can('tb_view_bookings') ) {
            wp_die('Keine Berechtigung');
        }
        $series = TB_Recurring::get_all();
        $courts = TB_Courts::get_all();
        $edit_series = null;
        $edit_ids    = [];
        if ( ! empty($_GET['edit']) ) {
            $edit_ids = array_filter( array_map('absint', explode(',', sanitize_text_field($_GET['edit']))) );
            // Wer nur "eigene" verwalten darf, darf keine fremde Serie öffnen.
            if ( $edit_ids && ! $can_manage_all && $can_manage_own && ! TB_Recurring::user_owns_series( $edit_ids, get_current_user_id() ) ) {
                wp_die('Keine Berechtigung – das ist keine von dir angelegte Serie.');
            }
            if ( $edit_ids ) {
                $edit_series = TB_Recurring::get_single( $edit_ids[0] ); // gemeinsame Felder vom ersten Datensatz
                $edit_series->all_court_names = array_map(
                    fn($id) => (TB_Recurring::get_single($id))->court_name,
                    $edit_ids
                );
            }
        }
        // Nach einem Validierungsfehler: zuvor eingegebene Werte wiederherstellen.
        $fv = $edit_series ? clone $edit_series : null;
        $draft_court_ids = [];
        $draft = ! empty($_GET['restore']) ? get_transient( 'tb_rec_draft_' . get_current_user_id() ) : null;
        if ( is_array($draft) ) {
            if ( ! $fv ) $fv = new stdClass();
            foreach ( ['title','start_time','end_time','date_start','date_end','member_id','event_type','hosting_fee_per_day','link_url','notes','excluded_dates'] as $k ) {
                if ( isset($draft[$k]) ) $fv->$k = $draft[$k];
            }
            $fv->is_private_event = ! empty($draft['is_private_event']) ? 1 : 0;
            $fv->days_of_week     = implode(',', array_map('absint', (array) ($draft['days_of_week'] ?? [])));
            $draft_court_ids      = array_map('absint', (array) ($draft['court_ids'] ?? []));
        }
        include TB_PLUGIN_DIR . 'admin/views/recurring.php';
    }

    public function page_blocked() {
        if ( ! TB_Roles::user_can('tb_manage_bookings') ) wp_die('Keine Berechtigung');
        global $wpdb;
        // Mehrere Plätze einer gemeinsamen Sperre (block_group) zu EINER Zeile
        // zusammenfassen.
        $blocked = $wpdb->get_results(
            "SELECT MIN(bs.id) AS id, bs.block_date, bs.date_end, bs.start_time, bs.end_time, bs.reason, bs.recurring,
                    GROUP_CONCAT(DISTINCT c.name ORDER BY c.name SEPARATOR ', ') AS court_name
             FROM {$wpdb->prefix}tb_blocked_slots bs
             LEFT JOIN {$wpdb->prefix}tb_courts c ON c.id = bs.court_id
             GROUP BY COALESCE(bs.block_group, CONCAT('single-', bs.id)), bs.block_date, bs.date_end, bs.start_time, bs.end_time, bs.reason, bs.recurring
             ORDER BY bs.block_date DESC LIMIT 200"
        );
        $courts = TB_Courts::get_all();
        include TB_PLUGIN_DIR . 'admin/views/blocked.php';
    }

    public function page_members() {
        if ( ! TB_Roles::user_can('tb_view_members') ) wp_die('Keine Berechtigung');
        include TB_PLUGIN_DIR . 'admin/views/members/members.php';
    }

    public function page_fees() {
        // Reiter nur für eingeschaltete Teile; „Kategorien & Tarife“ gibt es immer (Mitgliedskategorien)
        $allowed = array_merge( TB_Modules::enabled( 'fees' ) ? [ 'fees', 'sepa_archiv' ] : [], TB_Modules::enabled( 'workhours' ) ? [ 'work' ] : [], [ 'categories' ] );
        if ( ! in_array( sanitize_key( $_GET['tab'] ?? '' ), $allowed, true ) ) $_GET['tab'] = $allowed[0];
        $tb_fee_tabs = $allowed;
        include TB_PLUGIN_DIR . 'admin/views/members/fees.php';
    }

    public function page_email() {
        if ( ! TB_Roles::user_can('tb_send_emails') ) wp_die('Keine Berechtigung.<br><small style="font-family:monospace">' . esc_html(TB_Roles::debug_string('tb_send_emails')) . '</small>');
        $view = sanitize_text_field($_GET['view'] ?? 'compose');
        $campaign_id = absint($_GET['campaign_id'] ?? 0);

        if ( $view === 'sending' && $campaign_id ) {
            include TB_PLUGIN_DIR . 'admin/views/email-sending.php';
            return;
        }
        if ( $view === 'inbox' ) {
            include TB_PLUGIN_DIR . 'admin/views/email-inbox.php';
            return;
        }
        if ( $view === 'archive' ) {
            $campaigns = TB_Bulk_Email::get_campaigns();
            $detail_id = absint($_GET['detail'] ?? 0);
            $detail_recipients = $detail_id ? TB_Bulk_Email::get_campaign_recipients($detail_id) : [];
            include TB_PLUGIN_DIR . 'admin/views/email-archive.php';
            return;
        }

        $categories = TB_Members::get_categories(false);
        $groups     = TB_Members::get_groups();
        $prefill    = [];
        // Aus dem Posteingang übernehmen: Betreff, Inhalt und Anhänge vorbelegen, Versand als BCC vorschlagen
        if ( ! empty( $_GET['inbox'] ) && TB_Inbox::enabled() && ( $in = TB_Inbox::get( absint( $_GET['inbox'] ) ) ) ) {
            $pc = TB_Inbox::prepare_compose( $in, ! isset( $_GET['keep_header'] ) );
            $prefill = [ 'subject' => $pc['subject'], 'content' => $pc['content'], 'inbox_id' => (int) $in->id, 'inbox_atts' => $pc['attachments'], 'send_mode' => 'bcc', 'inbox_from' => trim( $in->from_name . ' <' . $in->from_email . '>' ) ];
        }
        include TB_PLUGIN_DIR . 'admin/views/email-compose.php';
    }

    public function page_settings() {
        $keys = [
            'open_time','close_time','slot_duration','max_advance_days',
            'stripe_public_key','stripe_secret_key','stripe_webhook_secret',
            'stripe_methods','paypal_webhook_id','mollie_api_key','mollie_methods','pay_stripe_enabled','pay_paypal_enabled','pay_mollie_enabled','payment_hold_minutes',
            'admin_email','currency','require_login','require_payment',
            'details_require_login','auto_create_wp_user','member_invite_wp_user','default_view','allow_view_switch',
            'ical_require_token','ical_token','ical_preheat_minutes',
            'captcha_enabled','captcha_provider','captcha_site_key','captcha_secret_key',
            'cleanup_enabled','cleanup_after_weeks','cleanup_keep_visible',
            'display_refresh_secs','club_name',
            'sepa_creditor_id','sepa_creditor_name','sepa_creditor_iban','sepa_creditor_bic','sepa_format','default_hosting_fee_per_day','bulk_email_from_name','bulk_email_from','bulk_email_reply_to','smtp_enabled','smtp_host','smtp_port','smtp_encryption','smtp_username','smtp_password','imap_host','imap_port','imap_encryption','imap_sent_folder','work_hours_year',
            'paypal_client_id','paypal_secret','paypal_sandbox','payment_provider',
        ];
        $keys[] = 'join_approver_email';
        $keys[] = 'join_email_subject';
        $keys[] = 'join_email_body';
        $keys[] = 'welcome_email_subject';
        $keys[] = 'welcome_email_body';
        $keys[] = 'bulk_email_signature';
        foreach ( [ 'update_check_enabled', 'update_repo', 'lock_fees_closed_years', 'public_lang', 'form_style', 'form_accent', 'form_border', 'form_radius', 'blog_category', 'blog_ai_provider', 'blog_ai_tone', 'join_work_consent', 'join_work_text' ] as $k ) $keys[] = $k;
        $settings = [];
        foreach ($keys as $k) $settings[$k] = TB_Database::get_setting($k, '');
        include TB_PLUGIN_DIR . 'admin/views/settings.php';
    }

    public function page_reports() {
        if ( ! TB_Roles::user_can('tb_view_reports') ) wp_die('Keine Berechtigung');
        include TB_PLUGIN_DIR . 'admin/views/reports.php';
    }

    public function page_import() {
        include TB_PLUGIN_DIR . 'admin/views/import.php';
    }

    public function page_helpers() {
        include TB_PLUGIN_DIR . 'admin/views/helpers.php';
    }

    public function page_reminders() {
        if ( ! current_user_can('administrator') ) wp_die('Keine Berechtigung');
        $categories = TB_Members::get_categories(false);
        $anniversary_rules = TB_Reminders::get_rules('anniversary');
        $birthday_rules    = TB_Reminders::get_rules('birthday');
        include TB_PLUGIN_DIR . 'admin/views/reminders.php';
    }

    public function page_dashboard() {
        if ( ! TB_Roles::user_can('tb_view_bookings') && ! TB_Roles::user_can('tb_view_members')
          && ! TB_Roles::user_can('tb_manage_members') && ! TB_Roles::user_can('tb_approve_members') ) wp_die('Keine Berechtigung');
        include TB_PLUGIN_DIR . 'admin/views/dashboard.php';
    }

    public function page_audit() {
        if ( ! current_user_can('administrator') ) wp_die('Keine Berechtigung');
        include TB_PLUGIN_DIR . 'admin/views/audit.php';
    }

    public function page_member_settings() {
        if ( ! current_user_can('administrator') ) wp_die('Keine Berechtigung');
        $entry_reasons = TB_Members::get_reasons('entry');
        $exit_reasons  = TB_Members::get_reasons('exit');
        $age_brackets  = TB_Members::get_age_brackets();
        include TB_PLUGIN_DIR . 'admin/views/members/settings.php';
    }

    public function page_join_archive() {
        include TB_PLUGIN_DIR . 'admin/views/join-archive.php';
    }

    public function page_duplicates() {
        include TB_PLUGIN_DIR . 'admin/views/duplicates.php';
    }

    public function page_courts() {
        include TB_PLUGIN_DIR . 'admin/views/court-types.php';
    }

    public function display_shortcode() {
        ob_start();
        include TB_PLUGIN_DIR . 'templates/display.php';
        return ob_get_clean();
    }

    // ── Buchungs-Aktionen ─────────────────────────────────────────

    /**
     * Setzt alle Rate-Limit-Sperren (Buchung, Beitrittsformular, Slot-Abfragen)
     * für alle IP-Adressen zurück. Nützlich nach Tests oder wenn sich jemand
     * versehentlich selbst ausgesperrt hat.
     */
    /**
     * Erzwingt sofort eine vollständige Datenbank-Reparatur: alle Tabellen
     * neu prüfen, fehlende Spalten ergänzen. Nützlich wenn ein Update
     * unvollständig durchgelaufen ist (z.B. "Unknown column"-Fehler).
     */
    /**
     * Sendet eine Test-E-Mail an die hinterlegte Freigeber-Adresse, um
     * wp_mail()-Probleme (SMTP-Plugin-Fehler etc.) sichtbar zu diagnostizieren.
     */
    public function send_test_mail() {
        check_admin_referer('tb_send_test_mail');
        if ( ! current_user_can('manage_options') ) wp_die('Keine Berechtigung');

        $to = TB_Database::get_setting('join_approver_email', get_option('admin_email'));
        if ( ! $to ) {
            wp_redirect(add_query_arg(['page'=>'tennis-booking-settings','error'=>urlencode('Keine Freigeber-E-Mail hinterlegt.')], admin_url('admin.php')));
            exit;
        }

        $capture_error = null;
        $listener = function( $wp_error ) use ( &$capture_error ) { $capture_error = $wp_error; };
        add_action( 'wp_mail_failed', $listener );

        $sent = wp_mail(
            $to,
            '✅ Test-Mail vom Club Manager',
            'Diese Test-E-Mail bestätigt, dass wp_mail() auf diesem Server funktioniert.' . "\n\n" .
            'Gesendet: ' . current_time('mysql') . "\n" .
            'Über: ' . (function_exists('wp_mail') ? get_option('admin_email') : 'unbekannt'),
            ['Content-Type: text/plain; charset=UTF-8']
        );

        remove_action( 'wp_mail_failed', $listener );

        if ( $sent ) {
            delete_option('tb_last_mail_error');
            $msg = "Test-Mail erfolgreich an {$to} gesendet. Bitte Posteingang (auch Spam-Ordner) prüfen.";
        } else {
            $reason = $capture_error instanceof WP_Error ? $capture_error->get_error_message() : 'Unbekannter Fehler (wp_mail() gab false zurück)';
            update_option('tb_last_mail_error', sprintf('[%s] Test-Mail fehlgeschlagen: %s', current_time('mysql'), $reason));
            $msg = "Test-Mail FEHLGESCHLAGEN: {$reason}";
        }

        wp_redirect(add_query_arg([
            'page' => 'tennis-booking-settings',
            'updated' => $sent ? 1 : 0,
            'error' => $sent ? '' : urlencode($msg),
            'msg' => $sent ? urlencode($msg) : '',
        ], admin_url('admin.php')));
        exit;
    }

    public function repair_database() {
        check_admin_referer('tb_repair_database');
        if ( ! current_user_can('manage_options') ) wp_die('Keine Berechtigung');

        TB_Database::install();
        TB_Database::ensure_columns_exist();
        delete_transient('tb_columns_checked');

        wp_redirect(add_query_arg([
            'page' => 'tennis-booking-settings',
            'updated' => 1,
            'msg' => urlencode('Datenbank wurde geprüft und repariert.'),
        ], admin_url('admin.php')));
        exit;
    }

    public function reset_rate_limits() {
        check_admin_referer('tb_reset_rate_limits');
        if ( ! current_user_can('manage_options') ) wp_die('Keine Berechtigung');

        global $wpdb;
        $deleted = $wpdb->query(
            "DELETE FROM {$wpdb->options}
             WHERE option_name LIKE '\_transient\_tb\_rl\_%'
                OR option_name LIKE '\_transient\_timeout\_tb\_rl\_%'"
        );

        wp_redirect(add_query_arg([
            'page' => 'tennis-booking-settings',
            'updated' => 1,
            'msg' => urlencode(sprintf('Rate-Limit-Sperren zurückgesetzt (%d Einträge gelöscht).', (int)($deleted/2))),
        ], admin_url('admin.php')));
        exit;
    }

    public function save_settings() {
        check_admin_referer('tb_settings');
        if ( ! current_user_can('manage_options') ) wp_die('Keine Berechtigung');
        $fields = [
            'open_time','close_time','slot_duration','max_advance_days',
            'stripe_public_key','stripe_secret_key','stripe_webhook_secret',
            'stripe_methods','paypal_webhook_id','mollie_api_key','mollie_methods','pay_stripe_enabled','pay_paypal_enabled','pay_mollie_enabled','payment_hold_minutes',
            'admin_email','currency','require_login','require_payment',
            'details_require_login','auto_create_wp_user','member_invite_wp_user','default_view','allow_view_switch',
            'ical_require_token','ical_token','ical_preheat_minutes',
            'captcha_enabled','captcha_provider','captcha_site_key','captcha_secret_key',
            'cleanup_enabled','cleanup_after_weeks','cleanup_keep_visible',
            'display_refresh_secs','club_name',
            'sepa_creditor_id','sepa_creditor_name','sepa_creditor_iban','sepa_creditor_bic','sepa_format','default_hosting_fee_per_day','bulk_email_from_name','bulk_email_from','bulk_email_reply_to','smtp_enabled','smtp_host','smtp_port','smtp_encryption','smtp_username','smtp_password','imap_host','imap_port','imap_encryption','imap_sent_folder','work_hours_year',
            'paypal_client_id','paypal_secret','paypal_sandbox',
        ];
        foreach ($fields as $f) TB_Database::update_setting($f, sanitize_text_field($_POST[$f] ?? ''));
        // Zentrale Vereinsangaben für Ausdrucke
        TB_Database::update_setting( 'club_print_name', sanitize_text_field( wp_unslash( $_POST['club_print_name'] ?? '' ) ) );
        TB_Database::update_setting( 'club_logo_id', (string) absint( $_POST['club_logo_id'] ?? 0 ) );

        // Beitritts-/Willkommensmail-Felder: Zeilenumbrüche erhalten
        TB_Database::update_setting('join_approver_email',   sanitize_email($_POST['join_approver_email'] ?? ''));
        TB_Database::update_setting('join_work_consent', ! empty( $_POST['join_work_consent'] ) ? '1' : '0');
        TB_Database::update_setting('join_work_text', mb_substr( sanitize_textarea_field( wp_unslash( $_POST['join_work_text'] ?? '' ) ), 0, 500 ));
        // Sperre für Beiträge/Arbeitsstunden festgeschriebener Jahre (Standard aus)
        if ( isset( $_POST['lock_fees_present'] ) ) TB_Database::update_setting( 'lock_fees_closed_years', ! empty( $_POST['lock_fees_closed_years'] ) ? 1 : 0 );
        // GitHub-Update-Prüfung (Standard aus)
        if ( isset( $_POST['form_style_present'] ) ) {
            TB_Database::update_setting( 'form_style', ( $_POST['form_style'] ?? '' ) === 'theme' ? 'theme' : 'plugin' );
            foreach ( [ 'form_accent', 'form_border' ] as $k ) {
                $v = (string) wp_unslash( $_POST[ $k ] ?? '' );
                TB_Database::update_setting( $k, ( empty( $_POST[ $k . '_reset' ] ) && preg_match( '/^#[0-9a-fA-F]{6}$/', $v ) ) ? strtolower( $v ) : '' );
            }
            $rv = trim( (string) ( $_POST['form_radius'] ?? '' ) );
            TB_Database::update_setting( 'form_radius', $rv !== '' && is_numeric( $rv ) ? (string) max( 0, min( 30, (int) $rv ) ) : '' );
        }
        if ( isset( $_POST['public_lang_present'] ) ) {
            $pl = sanitize_key( wp_unslash( $_POST['public_lang'] ?? 'auto' ) );
            TB_Database::update_setting( 'public_lang', in_array( $pl, [ 'auto', 'de', 'en' ], true ) ? $pl : 'auto' );
        }
        if ( isset( $_POST['update_check_present'] ) ) {
            TB_Database::update_setting( 'update_check_enabled', ! empty( $_POST['update_check_enabled'] ) ? 1 : 0 );
            $ur = trim( sanitize_text_field( wp_unslash( $_POST['update_repo'] ?? '' ) ) );
            TB_Database::update_setting( 'update_repo', ( $ur !== '' && TB_Updater::valid_repo( $ur ) ) ? $ur : '' );
            TB_Updater::clear_cache();
        }
        // Auswahl „Art der Mitgliedschaft“ im Beitrittsformular (leer = bisherige Standardliste)
        if ( isset( $_POST['join_types_present'] ) ) {
            $jt = []; $jin = (array) wp_unslash( $_POST['join_types'] ?? [] );
            if ( empty( $_POST['join_types_reset'] ) ) {
                foreach ( $jin as $row ) {
                    $l = sanitize_text_field( $row['label'] ?? '' ); if ( $l === '' ) continue;
                    $jt[] = [ 'label' => $l, 'category_id' => absint( $row['category_id'] ?? 0 ), 'family' => ! empty( $row['family'] ) ? 1 : 0 ];
                }
            }
            TB_Database::update_setting( 'join_types', $jt ? wp_json_encode( $jt, JSON_UNESCAPED_UNICODE ) : '' );
        }
        TB_Database::update_setting('join_email_subject',    sanitize_text_field($_POST['join_email_subject'] ?? ''));
        TB_Database::update_setting('join_email_body',       sanitize_textarea_field($_POST['join_email_body'] ?? ''));
        TB_Database::update_setting('welcome_email_subject', sanitize_text_field($_POST['welcome_email_subject'] ?? ''));
        TB_Database::update_setting('welcome_email_body',    sanitize_textarea_field($_POST['welcome_email_body'] ?? ''));
        TB_Database::update_setting('bulk_email_signature',  $this->sanitize_signature_html( wp_unslash($_POST['bulk_email_signature'] ?? '') ));

        wp_redirect(add_query_arg(['page'=>'tennis-booking-settings','updated'=>1], admin_url('admin.php')));
        exit;
    }

    public function save_court() {
        check_admin_referer('tb_court');
        if ( ! current_user_can('manage_options') ) wp_die('Keine Berechtigung');
        global $wpdb;
        $id = absint($_POST['court_id'] ?? 0);
        $existing = $id ? TB_Courts::get( $id ) : null;
        // Preisart: früher aus dem Feld „type“, das das Formular gar nicht mehr sendet – dadurch wurde beim Speichern jede
        // Ressource zum „Tennisplatz“ (Clubhaus rechnete dann je Stunde). Jetzt aus dem gewählten Ressourcentyp.
        $type_id = isset( $_POST['type_id'] ) && $_POST['type_id'] !== '' ? absint( $_POST['type_id'] ) : ( $existing->type_id ?? null );
        if ( isset( $_POST['type'] ) && in_array( $_POST['type'], [ 'court', 'clubhouse', 'resource' ], true ) ) $kind = $_POST['type'];
        elseif ( isset( $_POST['type_id'] ) ) $kind = TB_Courts::kind_for_type( $type_id, $existing->type ?? 'court' );
        else $kind = $existing->type ?? 'court';
        $data = [
            'name'           => sanitize_text_field($_POST['name']),
            'type'           => $kind,
            'type_id'        => $type_id ?: null,
            'description'    => sanitize_textarea_field($_POST['description'] ?? ''),
            'price_per_hour' => floatval($_POST['price_per_hour']),
            'price_per_day'  => ( $_POST['price_per_day'] ?? '' ) !== '' ? floatval($_POST['price_per_day']) : null,
            'is_active'      => isset($_POST['is_active']) ? 1 : 0,
            'show_in_calendar' => isset($_POST['show_in_calendar']) ? 1 : 0,
            'sort_order'     => absint($_POST['sort_order'] ?? 0),
            'color'          => sanitize_hex_color($_POST['color'] ?? '#2D6A3F') ?: '#2D6A3F',
        ];
        if ($id) $wpdb->update($wpdb->prefix.'tb_courts', $data, ['id'=>$id]);
        else     $wpdb->insert($wpdb->prefix.'tb_courts', $data);
        wp_redirect(add_query_arg(['page'=>'tennis-courts','updated'=>1], admin_url('admin.php'))); exit;
    }

    public function hard_delete_court() {
        check_admin_referer('tb_hard_delete_court');
        if ( ! current_user_can('manage_options') ) wp_die('Keine Berechtigung');
        global $wpdb;
        $id = absint($_POST['court_id']);

        // Buchungen: court_id auf NULL setzen statt löschen
        $wpdb->update(
            $wpdb->prefix . 'tb_bookings',
            ['court_id' => null],
            ['court_id' => $id]
        );

        // Wiederkehrende Serien: ebenfalls entkoppeln
        $wpdb->update(
            $wpdb->prefix . 'tb_recurring',
            ['court_id' => 0],
            ['court_id' => $id]
        );

        // Sperrzeiten löschen
        $wpdb->delete( $wpdb->prefix . 'tb_blocked_slots', ['court_id' => $id] );

        // Platz löschen
        $wpdb->delete( $wpdb->prefix . 'tb_courts', ['id' => $id] );

        wp_redirect(add_query_arg(['page'=>'tennis-courts','deleted'=>1], admin_url('admin.php')));
        exit;
    }

    public function delete_court() {
        check_admin_referer('tb_delete_court');
        if ( ! current_user_can('manage_options') ) wp_die('Keine Berechtigung');
        global $wpdb;
        $id      = absint($_POST['court_id']);
        $current = (int)$wpdb->get_var($wpdb->prepare(
            "SELECT is_active FROM {$wpdb->prefix}tb_courts WHERE id = %d", $id
        ));
        // Toggle: aktiv → inaktiv, inaktiv → aktiv
        $wpdb->update($wpdb->prefix.'tb_courts', ['is_active' => $current ? 0 : 1], ['id' => $id]);
        wp_redirect(add_query_arg(['page'=>'tennis-courts','updated'=>1], admin_url('admin.php')));
        exit;
    }

    public function update_booking_status() {
        check_admin_referer('tb_booking_status');
        if ( ! TB_Roles::user_can('tb_manage_bookings') ) wp_die('Keine Berechtigung');
        global $wpdb;
        $id     = absint($_POST['booking_id']);
        $status = in_array($_POST['status'],['pending','confirmed','cancelled','refunded'],true) ? $_POST['status'] : 'pending';
        $update = ['status' => $status];
        if ($status === 'cancelled') { $update['cancelled_by'] = get_current_user_id(); $update['cancelled_at'] = current_time('mysql'); }
        $old_b = TB_Booking::get($id);
        $wpdb->update($wpdb->prefix.'tb_bookings', $update, ['id'=>$id]);
        if ( $old_b && $old_b->status !== $status ) TB_Audit::log( 'update', 'booking', $id, TB_Audit::booking_label($old_b), [ 'Status' => [ $old_b->status, $status ] ] );
        if ( $status === 'cancelled' ) TB_Waitlist::process_soon();
        wp_redirect(add_query_arg(['page'=>'tennis-booking','updated'=>1], admin_url('admin.php'))); exit;
    }

    public function update_booking() {
        check_admin_referer('tb_update_booking');
        if ( ! TB_Roles::user_can('tb_manage_bookings') ) wp_die('Keine Berechtigung');
        global $wpdb;

        $id         = absint($_POST['booking_id'] ?? 0);
        $existing   = TB_Booking::get( $id );
        if ( ! $existing ) wp_die('Buchung nicht gefunden.');

        // Leerer Wert = "kein Platz" (Einzeltermin ohne Ressource), NICHT 0 –
        // absint() würde das fälschlich auf 0 statt NULL abbilden.
        $court_id   = isset($_POST['court_id']) && $_POST['court_id'] !== '' ? absint($_POST['court_id']) : null;
        $date       = sanitize_text_field($_POST['booking_date'] ?? $existing->booking_date);
        $start_time = sanitize_text_field($_POST['start_time']   ?? $existing->start_time);
        $end_time   = sanitize_text_field($_POST['end_time']     ?? $existing->end_time);

        // Bei Änderung von Platz/Datum/Zeit erneut auf Kollision prüfen
        // (diese Buchung selbst dabei natürlich ausnehmen).
        $slot_changed = $court_id != $existing->court_id || $date !== $existing->booking_date
                      || $start_time !== $existing->start_time || $end_time !== $existing->end_time;
        if ( $slot_changed && ! TB_Courts::is_slot_available( $court_id, $date, $start_time, $end_time, $id ) ) {
            wp_redirect( add_query_arg( ['page'=>'tennis-booking','edit'=>$id,'error'=>urlencode('Der gewünschte Zeitraum ist bereits belegt.')], admin_url('admin.php') ) ); exit;
        }

        $duration = ( strtotime('1970-01-01 '.$end_time) - strtotime('1970-01-01 '.$start_time) ) / 3600;
        if ( $duration <= 0 ) {
            wp_redirect( add_query_arg( ['page'=>'tennis-booking','edit'=>$id,'error'=>urlencode('Endzeit muss nach Startzeit liegen.')], admin_url('admin.php') ) ); exit;
        }

        $is_private_edit = ! empty($_POST['is_private_event']) ? 1 : 0;
        $price = TB_Courts::calculate_price( $court_id ? TB_Courts::get($court_id) : null, $duration, $is_private_edit, ! empty($existing->is_recurring) );
        // Manueller Preis (z. B. Nachlass): leer = automatisch berechnen, sonst fester Betrag, den Neuberechnungen nicht überschreiben
        $manual = 0; $ov = trim( (string) ( $_POST['price_override'] ?? '' ) );
        if ( $ov !== '' ) {
            $ovn = TB_Meters::parse_value( $ov );
            if ( $ovn === null || $ovn < 0 || $ovn > 100000 ) { wp_redirect( add_query_arg( ['page'=>'tennis-booking','edit'=>$id,'error'=>urlencode('Der Preis ist ungültig. Bitte einen Betrag wie 80 oder 80,50 eingeben (oder das Feld leeren für den automatischen Preis).')], admin_url('admin.php') ) ); exit; }
            $price = round( (float) $ovn, 2 ); $manual = 1;
        }
        $pay_status = $existing->payment_status;
        if ( $price <= 0 ) $pay_status = 'free'; elseif ( $pay_status === 'free' ) $pay_status = 'unpaid';

        $wpdb->update( $wpdb->prefix . 'tb_bookings', [
            'price_manual'     => $manual,
            'payment_status'   => $pay_status,
            'court_id'         => $court_id,
            'booking_date'     => $date,
            'start_time'       => $start_time,
            'end_time'         => $end_time,
            'duration_hours'   => $duration,
            'total_price'      => $price,
            'guest_name'       => sanitize_text_field( $_POST['guest_name'] ?? '' ),
            'guest_email'      => sanitize_email( $_POST['guest_email'] ?? '' ),
            'guest_phone'      => sanitize_text_field( $_POST['guest_phone'] ?? '' ),
            'notes'            => sanitize_textarea_field( $_POST['notes'] ?? '' ),
            'link_url'         => esc_url_raw( $_POST['link_url'] ?? '' ),
            'is_private_event' => $is_private_edit,
            'status'           => in_array($_POST['status'] ?? '', ['pending','confirmed','cancelled','refunded'], true) ? $_POST['status'] : $existing->status,
        ], ['id' => $id] );

        $after = TB_Booking::get( $id );
        if ( $after ) {
            $chg = TB_Audit::diff_objects( $existing, $after, [
                'booking_date' => 'Datum', 'start_time' => 'Beginn', 'end_time' => 'Ende', 'court_id' => 'Platz (ID)',
                'guest_name' => 'Name/Titel', 'status' => 'Status', 'total_price' => 'Preis', 'notes' => 'Notizen',
            ] );
            if ( $manual && $chg && isset( $chg['Preis'] ) && ! empty( $_POST['price_reason'] ) ) $chg['Preis-Grund'] = sanitize_text_field( wp_unslash( $_POST['price_reason'] ) );
            if ( $manual && $chg ) $chg['Preis manuell'] = 'ja';
            if ( $chg ) TB_Audit::log( 'update', 'booking', $id, TB_Audit::booking_label($after), $chg );
        }

        wp_redirect( add_query_arg( ['page'=>'tennis-booking','updated'=>1], admin_url('admin.php') ) ); exit;
    }

    /**
     * Legt einen einmaligen Termin an (kein Wiederholungsmuster wie bei
     * TB_Recurring), bei dem der Platz optional ist – für reine
     * Kalendereinträge wie eine Vereinsversammlung, die keinen Platz
     * blockieren müssen.
     */
    public function create_single_booking() {
        check_admin_referer('tb_create_single_booking');
        if ( ! TB_Roles::user_can('tb_manage_bookings') ) wp_die('Keine Berechtigung');
        global $wpdb;

        $court_id   = ! empty($_POST['court_id']) ? absint($_POST['court_id']) : null;
        $date       = sanitize_text_field($_POST['booking_date'] ?? '');
        $start_time = sanitize_text_field($_POST['start_time'] ?? '');
        $end_time   = sanitize_text_field($_POST['end_time'] ?? '');
        $guest_name = sanitize_text_field($_POST['guest_name'] ?? '');

        if ( ! $date || ! $start_time || ! $end_time || ! $guest_name ) {
            wp_redirect( add_query_arg( ['page'=>'tennis-booking','single'=>1,'error'=>urlencode('Bitte Titel, Datum und Uhrzeit ausfüllen.')], admin_url('admin.php') ) ); exit;
        }

        $duration = ( strtotime('1970-01-01 '.$end_time) - strtotime('1970-01-01 '.$start_time) ) / 3600;
        if ( $duration <= 0 ) {
            wp_redirect( add_query_arg( ['page'=>'tennis-booking','single'=>1,'error'=>urlencode('Endzeit muss nach Startzeit liegen.')], admin_url('admin.php') ) ); exit;
        }

        if ( ! TB_Courts::is_slot_available( $court_id, $date, $start_time, $end_time ) ) {
            wp_redirect( add_query_arg( ['page'=>'tennis-booking','single'=>1,'error'=>urlencode('Der gewünschte Zeitraum ist bei diesem Platz bereits belegt.')], admin_url('admin.php') ) ); exit;
        }

        $is_private_single = ! empty($_POST['is_private_event']) ? 1 : 0;
        $price = TB_Courts::calculate_price( $court_id ? TB_Courts::get($court_id) : null, $duration, $is_private_single, false );

        $wpdb->insert( $wpdb->prefix . 'tb_bookings', [
            'court_id'         => $court_id,
            'booking_date'     => $date,
            'start_time'       => $start_time,
            'end_time'         => $end_time,
            'duration_hours'   => $duration,
            'guest_name'       => $guest_name,
            'total_price'      => $price,
            'status'           => 'confirmed',
            'payment_status'   => $price > 0 ? 'unpaid' : 'free',
            'is_recurring'     => 0,
            'notes'            => sanitize_textarea_field( $_POST['notes'] ?? '' ),
            'link_url'         => esc_url_raw( $_POST['link_url'] ?? '' ),
            'is_private_event' => ! empty($_POST['is_private_event']) ? 1 : 0,
            'user_id'          => get_current_user_id() ?: null,
            'token'            => wp_generate_password(32, false),
        ] );
        TB_Audit::log( 'create', 'booking', $wpdb->insert_id, sprintf( '#%d %s %s %s', $wpdb->insert_id, date_i18n('d.m.Y', strtotime($date)), substr($start_time,0,5), $guest_name ), [ 'Art' => 'Einzeltermin' ] );

        wp_redirect( add_query_arg( ['page'=>'tennis-booking','updated'=>1], admin_url('admin.php') ) ); exit;
    }

    /**
     * Löscht eine Buchung endgültig aus der Datenbank – anders als das
     * bestehende Status-Feld "Storniert", das den Datensatz nur markiert
     * (z.B. für Statistiken/Nachvollziehbarkeit weiterhin sinnvoll). Für
     * echte Karteileichen (Testbuchungen, Fehleingaben) reicht Stornieren
     * nicht aus, wenn sie komplett verschwinden sollen.
     */
    public function delete_booking() {
        check_admin_referer('tb_delete_booking');
        if ( ! TB_Roles::user_can('tb_manage_bookings') ) wp_die('Keine Berechtigung');
        global $wpdb;
        $id = absint($_POST['booking_id'] ?? 0);
        if ( $id ) {
            $old_b = TB_Booking::get($id);
            if ( $old_b ) TB_Audit::log( 'delete', 'booking', $id, TB_Audit::booking_label($old_b) );
            $wpdb->delete( $wpdb->prefix . 'tb_bookings', ['id' => $id] );
            TB_Waitlist::process_soon();
        }
        wp_redirect( add_query_arg( ['page'=>'tennis-booking','deleted'=>1], admin_url('admin.php') ) ); exit;
    }

    /**
     * Löscht eine oder mehrere zusammengehörige wiederkehrende Serien
     * (Bündel) inklusive ALLER zugehörigen Einzelbuchungen endgültig.
     * Anders als "Stornieren" (setzt is_active=0, storniert nur künftige
     * Termine, historische Buchungen bleiben erhalten) verschwindet hier
     * alles vollständig.
     */
    public function delete_recurring() {
        check_admin_referer('tb_delete_recurring');
        global $wpdb;
        $ids = array_filter( array_map('absint', explode(',', sanitize_text_field($_POST['series_id'] ?? ''))) );
        $can_manage_all = TB_Roles::user_can('tb_manage_bookings');
        $can_manage_own = TB_Roles::user_can('tb_manage_own_recurring');
        if ( ! $can_manage_all ) {
            if ( ! $can_manage_own || ! TB_Recurring::user_owns_series( $ids, get_current_user_id() ) ) {
                wp_die('Keine Berechtigung');
            }
        }
        foreach ( $ids as $series_id ) {
            $wpdb->delete( $wpdb->prefix . 'tb_bookings', ['recurring_id' => $series_id] );
            $wpdb->delete( $wpdb->prefix . 'tb_recurring', ['id' => $series_id] );
        }
        wp_redirect( add_query_arg( ['page'=>'tennis-recurring','deleted'=>1], admin_url('admin.php') ) ); exit;
    }

    public function recalc_recurring_prices() {
        check_admin_referer('tb_recalc_recurring_prices');
        $ids = array_filter( array_map('absint', explode(',', sanitize_text_field($_POST['series_id'] ?? ''))) );
        $can_manage_all = TB_Roles::user_can('tb_manage_bookings');
        $can_manage_own = TB_Roles::user_can('tb_manage_own_recurring');
        if ( ! $can_manage_all ) {
            if ( ! $can_manage_own || ! TB_Recurring::user_owns_series( $ids, get_current_user_id() ) ) {
                wp_die('Keine Berechtigung');
            }
        }
        $count = TB_Recurring::recalculate_prices( $ids );
        wp_redirect( add_query_arg( ['page'=>'tennis-recurring','recalculated'=>$count], admin_url('admin.php') ) ); exit;
    }

    public function recalc_all_prices() {
        check_admin_referer('tb_recalc_all_prices');
        if ( ! TB_Roles::user_can('tb_manage_bookings') ) wp_die('Keine Berechtigung');
        $count = TB_Booking::recalculate_all_prices();
        wp_redirect( add_query_arg( ['page'=>'tennis-booking','recalculated'=>$count], admin_url('admin.php') ) ); exit;
    }

    public function block_slot() {
        check_admin_referer('tb_block_slot');
        if ( ! TB_Roles::user_can('tb_manage_bookings') ) wp_die('Keine Berechtigung');
        global $wpdb;

        $date_start = sanitize_text_field( $_POST['block_date'] ?? '' );
        $date_end   = sanitize_text_field( $_POST['block_date_end'] ?? '' );
        $valid_date = fn($d) => (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $d);
        if ( ! $valid_date($date_start) ) wp_die('Ungültiges Datum.');
        if ( ! $valid_date($date_end) || $date_end <= $date_start ) $date_end = null; // einzelner Tag

        // Mehrfachauswahl der Plätze; leer oder "alle" = alle Plätze (court_id NULL).
        $court_ids = array_values( array_filter( array_map('absint', (array) ($_POST['court_ids'] ?? [])) ) );
        $all_courts = ! empty($_POST['all_courts']) || empty($court_ids);
        $targets = $all_courts ? [ null ] : $court_ids;

        $group = count($targets) > 1 ? uniqid('blk_', true) : null;
        foreach ( $targets as $cid ) {
            $wpdb->insert($wpdb->prefix.'tb_blocked_slots', [
                'court_id'    => $cid,
                'block_date'  => $date_start,
                'date_end'    => $date_end,
                'block_group' => $group,
                'start_time'  => sanitize_text_field($_POST['start_time'] ?? '') ?: null,
                'end_time'    => sanitize_text_field($_POST['end_time'] ?? '') ?: null,
                'reason'      => sanitize_text_field($_POST['reason'] ?? ''),
                'recurring'   => in_array($_POST['recurring']??'',['none','weekly','monthly'],true) ? $_POST['recurring'] : 'none',
            ]);
        }
        TB_Audit::log( 'create', 'blocked', 0, ($date_end ? $date_start . ' – ' . $date_end : $date_start) . ' ' . sanitize_text_field($_POST['reason'] ?? ''),
            [ 'Plätze' => $all_courts ? 'alle' : implode(', ', $court_ids) ] );
        // Aus dem Helfer-Bereich (Platzwart): zurück dorthin, mit Hinweis auf betroffene Buchungen
        if ( ! empty( $_POST['tb_ha'] ) && TB_Modules::enabled( 'ha_courts' ) && ( $back = TB_Helper_Area::return_url( [ 'tb_ha' => 'courts', 'datum' => $date_start ] ) ) ) {
            $aff = TB_Helper_Area::affected_bookings( $date_start, $date_end ?: $date_start, $all_courts ? [] : $court_ids, sanitize_text_field( $_POST['start_time'] ?? '' ), sanitize_text_field( $_POST['end_time'] ?? '' ) );
            wp_safe_redirect( add_query_arg( [ 'msg' => rawurlencode( 'Sperre eingetragen.' . ( $aff ? ' ' . sprintf( _n( '%d bestehende Buchung liegt in der Sperrzeit – bitte die Person informieren.', '%d bestehende Buchungen liegen in der Sperrzeit – bitte die Personen informieren.', count( $aff ), 'club-manager' ), count( $aff ) ) : '' ) ), 'aff' => implode( ',', $aff ) ], $back ) ); exit;
        }
        wp_redirect(add_query_arg(['page'=>'tennis-blocked','added'=>1], admin_url('admin.php'))); exit;
    }

    public function delete_block() {
        check_admin_referer('tb_delete_block');
        if ( ! TB_Roles::user_can('tb_manage_bookings') ) wp_die('Keine Berechtigung');
        global $wpdb;
        $block_id = absint($_POST['block_id']);
        $blk = $wpdb->get_row( $wpdb->prepare( "SELECT block_date, date_end, reason FROM {$wpdb->prefix}tb_blocked_slots WHERE id = %d", $block_id ) );
        if ( $blk ) TB_Audit::log( 'delete', 'blocked', $block_id, $blk->block_date . ( $blk->date_end ? ' – ' . $blk->date_end : '' ) . ' ' . $blk->reason );
        $group = $wpdb->get_var( $wpdb->prepare( "SELECT block_group FROM {$wpdb->prefix}tb_blocked_slots WHERE id = %d", $block_id ) );
        if ( $group ) $wpdb->delete($wpdb->prefix.'tb_blocked_slots', ['block_group'=>$group]); // ganze Sperre (alle Plätze)
        else          $wpdb->delete($wpdb->prefix.'tb_blocked_slots', ['id'=>$block_id]);
        if ( ! empty( $_POST['tb_ha'] ) && TB_Modules::enabled( 'ha_courts' ) && ( $back = TB_Helper_Area::return_url( [ 'tb_ha' => 'courts', 'datum' => sanitize_text_field( $_POST['datum'] ?? '' ) ] ) ) ) {
            wp_safe_redirect( add_query_arg( 'msg', rawurlencode( 'Sperre aufgehoben.' ), $back ) ); exit;
        }
        wp_redirect(add_query_arg(['page'=>'tennis-blocked','deleted'=>1], admin_url('admin.php'))); exit;
    }

    public function create_recurring() {
        check_admin_referer('tb_create_recurring');
        if ( ! TB_Roles::user_can('tb_manage_bookings') && ! TB_Roles::user_can('tb_manage_own_recurring') ) wp_die('Keine Berechtigung');
        $result = TB_Recurring::create($_POST);
        if ( is_wp_error($result) ) {
            // Eingaben zwischenspeichern, damit das Formular nach der Fehlermeldung
            // nicht leer ist (nur das fehlende Pflichtfeld muss ergänzt werden).
            set_transient( 'tb_rec_draft_' . get_current_user_id(), wp_unslash($_POST), 30 * MINUTE_IN_SECONDS );
            wp_redirect(add_query_arg(['page'=>'tennis-recurring','restore'=>1,'error'=>urlencode($result->get_error_message())], admin_url('admin.php'))); exit;
        }
        delete_transient( 'tb_rec_draft_' . get_current_user_id() );
        TB_Audit::log( 'create', 'recurring', 0, sanitize_text_field( wp_unslash($_POST['title'] ?? '') ), [ 'Anzahl Serien/Plätze' => is_scalar($result) ? $result : '' ] );
        wp_redirect(add_query_arg(['page'=>'tennis-recurring','created'=>$result], admin_url('admin.php'))); exit;
    }

    public function update_recurring() {
        check_admin_referer('tb_update_recurring');
        $series_ids_raw = sanitize_text_field($_POST['series_ids'] ?? '');
        $series_ids = array_filter( array_map('absint', explode(',', $series_ids_raw)) );
        $can_manage_all = TB_Roles::user_can('tb_manage_bookings');
        $can_manage_own = TB_Roles::user_can('tb_manage_own_recurring');
        if ( ! $can_manage_all ) {
            if ( ! $can_manage_own || ! TB_Recurring::user_owns_series( $series_ids, get_current_user_id() ) ) {
                wp_die('Keine Berechtigung');
            }
        }
        $result = TB_Recurring::update($series_ids, $_POST);
        if ( is_wp_error($result) ) {
            set_transient( 'tb_rec_draft_' . get_current_user_id(), wp_unslash($_POST), 30 * MINUTE_IN_SECONDS );
            wp_redirect(add_query_arg(['page'=>'tennis-recurring','restore'=>1,'edit'=>implode(',',$series_ids),'error'=>urlencode($result->get_error_message())], admin_url('admin.php'))); exit;
        }
        delete_transient( 'tb_rec_draft_' . get_current_user_id() );
        TB_Audit::log( 'update', 'recurring', $series_ids ? reset($series_ids) : 0, sanitize_text_field( wp_unslash($_POST['title'] ?? '') ) );
        wp_redirect(add_query_arg(['page'=>'tennis-recurring','updated'=>$result], admin_url('admin.php'))); exit;
    }

    public function cancel_recurring() {
        check_admin_referer('tb_cancel_recurring');
        $ids = array_filter( array_map('absint', explode(',', sanitize_text_field($_POST['series_id'] ?? ''))) );
        $can_manage_all = TB_Roles::user_can('tb_manage_bookings');
        $can_manage_own = TB_Roles::user_can('tb_manage_own_recurring');
        if ( ! $can_manage_all ) {
            if ( ! $can_manage_own || ! TB_Recurring::user_owns_series( $ids, get_current_user_id() ) ) {
                wp_die('Keine Berechtigung');
            }
        }
        foreach ( $ids as $rid ) { $rs = TB_Recurring::get_single($rid); if ( $rs ) TB_Audit::log( 'cancel', 'recurring', $rid, $rs->title ); }
        TB_Recurring::cancel_series( $ids );
        wp_redirect(add_query_arg(['page'=>'tennis-recurring','cancelled'=>1], admin_url('admin.php'))); exit;
    }

    // ── Mitglieder-Aktionen ───────────────────────────────────────

    public function save_member() {
        check_admin_referer('tb_save_member');
        if ( ! TB_Roles::user_can('tb_manage_members') ) wp_die('Keine Berechtigung');

        $post_data = $_POST;

        // Kategorie-Einschränkung: ein auf bestimmte Kategorien
        // beschränkter Helfer darf weder ein bestehendes Mitglied
        // außerhalb dieser Kategorien bearbeiten, noch ein Mitglied per
        // Kategorie-Wechsel aus seinem erlaubten Bereich heraus- oder
        // hineinverschieben.
        $allowed_cats = TB_Roles::get_helper_member_categories();
        if ( ! empty($allowed_cats) ) {
            $id_check = absint($post_data['member_id'] ?? 0);
            if ( $id_check ) {
                $existing = TB_Members::get( $id_check );
                if ( ! $existing || ! in_array( (int) $existing->category_id, $allowed_cats, true ) ) {
                    wp_die('Keine Berechtigung – dieses Mitglied gehört nicht zu den dir zugewiesenen Kategorien.');
                }
            }
            $submitted_cat = absint($post_data['category_id'] ?? 0);
            if ( $submitted_cat && ! in_array( $submitted_cat, $allowed_cats, true ) ) {
                wp_die('Keine Berechtigung – diese Kategorie gehört nicht zu den dir zugewiesenen Kategorien.');
            }
        }

        // Sensible Felder (IBAN/SEPA) dürfen nur Administratoren setzen –
        // selbst wenn ein Helfer sie per direktem POST mitschickt, werden
        // sie hier herausgefiltert.
        if ( ! current_user_can('administrator') ) {
            unset( $post_data['iban'], $post_data['bic'], $post_data['account_holder'],
                   $post_data['sepa_mandate'], $post_data['sepa_signed'], $post_data['paid_via_member_id'] );
        }

        // Datum/PLZ auf Plausibilität prüfen
        if ( $prob = TB_Members::input_problem( wp_unslash( $post_data ) ) ) {
            wp_die( '<p><strong>Nicht gespeichert.</strong> ' . esc_html( $prob ) . '</p><p>Bitte zurückgehen, korrigieren und erneut speichern.</p><p><a href="javascript:history.back()">← Zurück zum Formular</a></p>', 'Eingabe prüfen', [ 'response' => 200 ] );
        }
        // IBAN prüfen (Länge, Prüfziffer) – zurück zum Formular, statt eine kaputte IBAN zu speichern
        if ( isset( $post_data['iban'] ) && trim( (string) $post_data['iban'] ) !== '' ) {
            $chk = strtoupper( preg_replace( '/\s+/', '', (string) wp_unslash( $post_data['iban'] ) ) );
            if ( ! TB_Security::validate_iban( $chk ) ) {
                $why = ( strpos( $chk, 'DE' ) === 0 && strlen( $chk ) !== 22 )
                    ? sprintf( 'Eine deutsche IBAN hat 22 Stellen, die eingegebene hat %d.', strlen( $chk ) )
                    : 'Die Prüfziffer stimmt nicht – vermutlich ein Tippfehler.';
                wp_die( '<p><strong>IBAN nicht gespeichert.</strong> ' . esc_html( $why ) . '</p><p>Das Mitglied wurde <strong>nicht</strong> gespeichert. Bitte zurückgehen, die IBAN prüfen und erneut speichern. (Soll keine IBAN hinterlegt werden, das Feld leeren.)</p><p><a href="javascript:history.back()">← Zurück zum Formular</a></p>', 'IBAN ungültig', [ 'response' => 200 ] );
            }
        }
        $id = absint($post_data['member_id'] ?? 0);
        if ($id) TB_Members::update($id, $post_data);
        else     TB_Members::create($post_data);
        wp_redirect(add_query_arg(['page'=>'tennis-members','updated'=>1], admin_url('admin.php'))); exit;
    }

    /**
     * Manuelle Freigabe direkt im Backend (statt per E-Mail-Link).
     * Nutzt dieselbe Logik wie TB_JoinForm::maybe_handle_approval().
     */
    public function approve_member_now() {
        check_admin_referer('tb_approve_member');
        if ( ! TB_Roles::user_can('tb_approve_members') ) wp_die('Keine Berechtigung');
        global $wpdb;

        $member_id = absint($_POST['member_id'] ?? 0);
        $member    = $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}tb_members WHERE id = %d", $member_id
        ) );

        if ( $member && $member->status === 'pending_approval' ) {
            $max = (int) $wpdb->get_var("SELECT MAX(CAST(member_number AS UNSIGNED)) FROM {$wpdb->prefix}tb_members WHERE member_number REGEXP '^[0-9]+$'");
            $member_number = str_pad( $max + 1, 4, '0', STR_PAD_LEFT );

            $wpdb->update( $wpdb->prefix . 'tb_members', [
                'status'         => 'active',
                'member_number'  => $member->member_number ?: $member_number,
                'entry_date'     => $member->entry_date ?: current_time('Y-m-d'),
                'approved_by'    => get_current_user_id(),
                'approved_at'    => current_time('mysql'),
                'approval_token' => null,
            ], [ 'id' => $member_id ] );

            TB_JoinForm::send_welcome_email( $member_id, $member->member_number ?: $member_number );

            $fam_count = 0;
            if ( ! empty($member->family_group_id) ) {
                $fam_count = TB_JoinForm::approve_family_group( $member->family_group_id, $member_id, $member->member_number ?: $member_number );
            }

            $msg = $fam_count > 0
                ? sprintf('Mitglied freigegeben, %d Familienmitglied(er) ebenfalls freigegeben. Willkommensmails versendet.', $fam_count)
                : 'Mitglied freigegeben, Willkommensmail versendet.';
        } else {
            $msg = 'Mitglied konnte nicht freigegeben werden (bereits bearbeitet?).';
        }

        wp_redirect(add_query_arg(['page'=>'tennis-members','updated'=>1,'msg'=>urlencode($msg)], admin_url('admin.php')));
        exit;
    }

    public function delete_member() {
        check_admin_referer('tb_delete_member');
        if ( ! TB_Roles::user_can('tb_manage_members') ) wp_die('Keine Berechtigung');
        TB_Members::delete(absint($_POST['member_id']));
        wp_redirect(add_query_arg(['page'=>'tennis-members','deleted'=>1], admin_url('admin.php'))); exit;
    }

    public function hard_delete_member() {
        check_admin_referer('tb_hard_delete_member');
        if ( ! current_user_can('manage_options') ) wp_die('Keine Berechtigung');
        TB_Members::hard_delete(absint($_POST['member_id']));
        wp_redirect(add_query_arg(['page'=>'tennis-members','deleted'=>1], admin_url('admin.php'))); exit;
    }

    public function bulk_members() {
        check_admin_referer('tb_bulk_members');
        if ( ! current_user_can('manage_options') ) wp_die('Keine Berechtigung');

        $bulk_action = sanitize_text_field($_POST['bulk_action'] ?? '');
        $ids         = array_map('absint', (array)($_POST['member_ids'] ?? []));

        switch ($bulk_action) {
            case 'delete':
                foreach ($ids as $id) TB_Members::hard_delete($id);
                $msg = count($ids) . ' Mitglied(er) gelöscht.';
                break;
            case 'deactivate':
                foreach ($ids as $id) TB_Members::delete($id); // soft delete
                $msg = count($ids) . ' Mitglied(er) deaktiviert.';
                break;
            case 'activate':
                global $wpdb;
                foreach ($ids as $id) {
                    $wpdb->update($wpdb->prefix.'tb_members',
                        ['status'=>'active','exit_date'=>null],
                        ['id'=>$id]
                    );
                }
                $msg = count($ids) . ' Mitglied(er) aktiviert.';
                break;
            case 'fix_numbers':
                $msg = TB_Members::reassign_numbers() . ' Nummern neu vergeben.';
                break;
            default:
                wp_redirect(admin_url('admin.php?page=tennis-members')); exit;
        }

        wp_redirect(add_query_arg([
            'page'    => 'tennis-members',
            'updated' => 1,
            'msg'     => urlencode($msg),
        ], admin_url('admin.php')));
        exit;
    }

    public function toggle_import() {
        check_admin_referer('tb_toggle_import');
        if ( ! current_user_can('manage_options') ) wp_die('Keine Berechtigung');
        $enabled = absint($_POST['enabled'] ?? 0);
        TB_Database::update_setting('tcrw_import_enabled', $enabled);
        $msg = $enabled ? 'Import-Modul aktiviert.' : 'Import-Modul deaktiviert.';
        wp_redirect(add_query_arg(['page'=>'tennis-import','updated'=>1,'msg'=>urlencode($msg)], admin_url('admin.php')));
        exit;
    }

    public function excel_import() {
        check_admin_referer('tb_excel_import');
        if ( ! current_user_can('manage_options') ) wp_die('Keine Berechtigung');

        if ( ! (bool) TB_Database::get_setting('tcrw_import_enabled', 1) ) {
            wp_redirect(add_query_arg(['page'=>'tennis-import','error'=>urlencode('Import ist deaktiviert.')], admin_url('admin.php')));
            exit;
        }

        if ( empty($_FILES['excel_file']['tmp_name']) ) {
            wp_redirect(add_query_arg(['page'=>'tennis-import','error'=>urlencode('Keine Datei hochgeladen.')], admin_url('admin.php')));
            exit;
        }

        // Validate file
        $validation = TB_Security::validate_csv_upload( array_merge($_FILES['excel_file'], ['name' => $_FILES['excel_file']['name']]) );
        $ext = strtolower( pathinfo($_FILES['excel_file']['name'], PATHINFO_EXTENSION) );
        if ( ! in_array($ext, ['xlsx','xls'], true) ) {
            // Override: allow xlsx even if MIME check would fail
            // (xlsx MIME is application/vnd.openxmlformats-officedocument.spreadsheetml.sheet)
        }

        $mode           = sanitize_text_field($_POST['import_mode'] ?? 'update');
        $import_fees    = isset($_POST['import_fees']);
        $import_wh      = isset($_POST['import_workhours']);
        $tmp            = $_FILES['excel_file']['tmp_name'];

        // Use TB_Members::import_excel()
        $result = TB_Members::import_excel($tmp, $mode, $import_fees, $import_wh);

        if ( is_wp_error($result) ) {
            wp_redirect(add_query_arg(['page'=>'tennis-import','error'=>urlencode($result->get_error_message())], admin_url('admin.php')));
            exit;
        }

        $msg = sprintf('%d importiert, %d aktualisiert, %d übersprungen', $result['imported'], $result['updated'], $result['skipped']);
        if ( ! empty($result['errors']) ) $msg .= ', ' . count($result['errors']) . ' Fehler';
        wp_redirect(add_query_arg(['page'=>'tennis-import','updated'=>1,'msg'=>urlencode($msg)], admin_url('admin.php')));
        exit;
    }

    public function import_members() {
        check_admin_referer('tb_import_members');
        if ( ! current_user_can('manage_options') ) wp_die('Keine Berechtigung');
        if ( empty($_FILES['csv_file']['tmp_name']) ) {
            wp_redirect(add_query_arg(['page'=>'tennis-members','action'=>'import','error'=>'no_file'], admin_url('admin.php'))); exit;
        }
        // Validate file type and content
        $validation = TB_Security::validate_csv_upload($_FILES['csv_file']);
        if ( is_wp_error($validation) ) {
            wp_redirect(add_query_arg(['page'=>'tennis-members','action'=>'import','error'=>urlencode($validation->get_error_message())], admin_url('admin.php'))); exit;
        }
        $result = TB_Members::import_csv($_FILES['csv_file']['tmp_name']);
        if ( is_wp_error($result) ) {
            wp_redirect(add_query_arg(['page'=>'tennis-members','error'=>urlencode($result->get_error_message())], admin_url('admin.php'))); exit;
        }
        wp_redirect(add_query_arg(['page'=>'tennis-members','imported'=>$result['imported'],'skipped'=>$result['skipped']], admin_url('admin.php'))); exit;
    }

    public function generate_fees() {
        check_admin_referer('tb_generate_fees');
        if ( ! current_user_can('manage_options') ) wp_die('Keine Berechtigung');
        $year = absint($_POST['year'] ?? date('Y'));
        if ( TB_Bank::fees_locked( $year ) ) { wp_redirect(add_query_arg(['page'=>'tennis-fees','tab'=>'fees','year'=>$year,'locked'=>$year], admin_url('admin.php'))); exit; }
        $n    = TB_Members::generate_fee_records($year);
        wp_redirect(add_query_arg(['page'=>'tennis-fees','tab'=>'fees','year'=>$year,'created'=>$n], admin_url('admin.php'))); exit;
    }

    public function mark_fee_paid() {
        check_admin_referer('tb_mark_paid');
        if ( ! TB_Roles::user_can('tb_confirm_payments') ) wp_die('Keine Berechtigung');
        $ok = TB_Members::mark_fee_paid(absint($_POST['fee_id']));
        wp_redirect(add_query_arg(['page'=>'tennis-fees','tab'=>'fees','year'=>absint($_POST['year'])] + ( $ok === false ? ['locked'=>absint($_POST['year'])] : ['updated'=>1] ), admin_url('admin.php'))); exit;
    }

    public function waive_fee() {
        check_admin_referer('tb_waive_fee');
        if ( ! TB_Roles::user_can('tb_confirm_payments') ) wp_die('Keine Berechtigung');
        $ok = TB_Members::waive_fee( absint($_POST['fee_id']), sanitize_text_field( wp_unslash( $_POST['reason'] ?? '' ) ) );
        $lk = TB_Bank::fees_locked( absint($_POST['year']) );
        wp_redirect(add_query_arg(['page'=>'tennis-fees','tab'=>'fees','year'=>absint($_POST['year'])] + ( ! $ok && $lk ? ['locked'=>absint($_POST['year'])] : ['updated'=>1] ), admin_url('admin.php'))); exit;
    }

    public function add_work_hours() {
        check_admin_referer('tb_add_work_hours');
        if ( ! TB_Roles::user_can('tb_manage_work_hours') ) wp_die('Keine Berechtigung');
        global $wpdb;
        $ly = (int) date('Y', strtotime($_POST['date'] ?? ''));
        if ( TB_Bank::fees_locked( $ly ) ) { wp_redirect(add_query_arg(['page'=>'tennis-fees','tab'=>'work','year'=>$ly,'locked'=>$ly], admin_url('admin.php'))); exit; }
        $wpdb->insert($wpdb->prefix.'tb_work_hours', [
            'member_id'    => absint($_POST['member_id']),
            'date'         => sanitize_text_field($_POST['date']),
            'hours'        => floatval($_POST['hours']),
            'description'  => sanitize_text_field($_POST['description'] ?? ''),
            'confirmed_by' => get_current_user_id(),
            'confirmed_at' => current_time('mysql'),
        ]);
        $year = date('Y', strtotime($_POST['date']));
        wp_redirect(add_query_arg(['page'=>'tennis-fees','tab'=>'work','year'=>$year,'updated'=>1], admin_url('admin.php'))); exit;
    }

    public function save_categories() {
        check_admin_referer('tb_save_categories');
        if ( ! current_user_can('manage_options') ) wp_die('Keine Berechtigung');
        global $wpdb;
        $year = absint($_POST['year'] ?? date('Y'));
        foreach ((array)($_POST['cat']??[]) as $id => $cat) {
            $wpdb->update($wpdb->prefix.'tb_member_categories', [
                'name'       => sanitize_text_field($cat['name']??''),
                'age_from'   => $cat['age_from']!=='' ? absint($cat['age_from']) : null,
                'age_to'     => $cat['age_to']!==''   ? absint($cat['age_to'])   : null,
                'annual_fee' => floatval($cat['annual_fee']??0),
                'is_active'  => isset($cat['is_active']) ? 1 : 0,
                'dual_membership_fee_discount'   => floatval($cat['dual_membership_fee_discount']??0),
                'dual_membership_hours_discount' => floatval($cat['dual_membership_hours_discount']??0),
                'work_hours_halve_age' => ($cat['work_hours_halve_age']??'')!=='' ? absint($cat['work_hours_halve_age']) : null,
                'work_hours_waive_age' => ($cat['work_hours_waive_age']??'')!=='' ? absint($cat['work_hours_waive_age']) : null,
            ], ['id'=>absint($id)]);
        }
        foreach ((array)($_POST['req']??[]) as $cat_id => $req) {
            // Früher legte „replace“ ohne eindeutigen Schlüssel bei jedem Speichern eine NEUE Zeile an; gelesen wurde die älteste.
            // Jetzt: genau eine Zeile je Kategorie und Jahr (vorhandene aktualisieren, Doppelte entfernen).
            $row = [ 'required_hours' => floatval($req['required_hours']??0), 'penalty_per_hour' => floatval($req['penalty_per_hour']??0) ];
            $ids = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM {$wpdb->prefix}tb_work_requirements WHERE category_id = %d AND year = %d ORDER BY id DESC", absint($cat_id), $year ) );
            if ( $ids ) {
                $wpdb->update( $wpdb->prefix.'tb_work_requirements', $row, [ 'id' => (int) array_shift( $ids ) ] );
                foreach ( $ids as $dup ) $wpdb->delete( $wpdb->prefix.'tb_work_requirements', [ 'id' => (int) $dup ] );
            } else {
                $wpdb->insert( $wpdb->prefix.'tb_work_requirements', [ 'category_id' => absint($cat_id), 'year' => $year ] + $row );
            }
        }
        wp_redirect(add_query_arg(['page'=>'tennis-fees','tab'=>'categories','year'=>$year,'updated'=>1], admin_url('admin.php'))); exit;
    }

    public function add_category() {
        check_admin_referer('tb_add_category');
        if ( ! current_user_can('manage_options') ) wp_die('Keine Berechtigung');
        global $wpdb;
        $wpdb->insert($wpdb->prefix.'tb_member_categories', [
            'name'       => sanitize_text_field($_POST['name']),
            'age_from'   => $_POST['age_from']!=='' ? absint($_POST['age_from']) : null,
            'age_to'     => $_POST['age_to']!==''   ? absint($_POST['age_to'])   : null,
            'annual_fee' => floatval($_POST['annual_fee']??0),
            'is_active'  => 1,
        ]);
        wp_redirect(add_query_arg(['page'=>'tennis-fees','tab'=>'categories','updated'=>1], admin_url('admin.php'))); exit;
    }

    // ── Exports ───────────────────────────────────────────────────

    public function export_bookings() {
        check_admin_referer('tb_export');
        if ( ! current_user_can('manage_options') ) wp_die('Keine Berechtigung');
        $year  = absint($_GET['year'] ?? date('Y'));
        $rows  = TB_Export::bookings(['date_from'=>"$year-01-01",'date_to'=>"$year-12-31"]);
        TB_Export::send_csv($rows, "buchungen-{$year}.csv");
    }

    public function export_members() {
        check_admin_referer('tb_export');
        if ( ! current_user_can('manage_options') ) wp_die('Keine Berechtigung');
        TB_Export::send_csv(TB_Members::export_csv(), 'mitglieder.csv');
    }

    public function export_fees() {
        check_admin_referer('tb_export');
        if ( ! current_user_can('manage_options') ) wp_die('Keine Berechtigung');
        $year = absint($_GET['year'] ?? date('Y'));
        TB_Export::send_csv(TB_Export::fee_records($year), "beitraege-{$year}.csv");
    }

    public function export_sepa() {
        check_admin_referer('tb_export');
        if ( ! current_user_can('manage_options') ) wp_die('Keine Berechtigung');
        $year = absint($_GET['year'] ?? date('Y'));
        $xml  = TB_Members::export_sepa_xml($year);
        header('Content-Type: application/xml; charset=UTF-8');
        header('Content-Disposition: attachment; filename="sepa-lastschrift-'.$year.'.xml"');
        echo $xml;
        exit;
    }

    /** Probedatei (nicht archiviert, nichts markiert). */
    /** Bricht SEPA-Export/Probedatei mit klarer Meldung ab, wenn Gläubigerdaten (Gläubiger-ID, Name, IBAN) fehlen. */
    private function sepa_guard_creditor( $type, $year ) {
        $p = TB_Members::sepa_creditor_problems(); if ( ! $p ) return;
        wp_safe_redirect( add_query_arg( [ 'page' => 'tennis-fees', 'tab' => $type === 'arbeitsstunden' ? 'work' : 'fees', 'year' => (int) $year, 'probe' => $type,
            'sepa_msg' => rawurlencode( 'Es fehlen Angaben des Vereins: ' . implode( ', ', $p ) . '. Bitte unter Einstellungen → SEPA eintragen.' ) ], admin_url( 'admin.php' ) ) ); exit;
    }

    public function sepa_probe_download() {
        check_admin_referer( 'tb_export' );
        if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Keine Berechtigung' );
        $type = ( $_GET['type'] ?? '' ) === 'arbeitsstunden' ? 'arbeitsstunden' : 'beitrag'; $year = absint( $_GET['year'] ?? date( 'Y' ) );
        $this->sepa_guard_creditor( $type, $year );
        $fmt = sanitize_text_field( wp_unslash( $_GET['format'] ?? '' ) );
        $b = TB_Members::export_sepa_probe_xml( $type, $year, $fmt );
        nocache_headers(); header( 'Content-Type: application/xml; charset=UTF-8' );
        header( 'Content-Disposition: attachment; filename="PROBE-sepa-' . $type . '-' . $year . ( preg_match( '/^\d{3}\.\d{2}$/', $fmt ) ? '-pain008-' . str_replace( '.', '_', $fmt ) : '' ) . '.xml"' );
        echo $b['xml']; exit;
    }

    /** Export aus dem Archiv erneut herunterladen (gleiche Nachrichten-ID). */
    public function sepa_redownload() {
        check_admin_referer( 'tb_export' );
        if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Keine Berechtigung' );
        $fmt = sanitize_text_field( wp_unslash( $_GET['format'] ?? '' ) );
        $b = TB_Members::rebuild_sepa_export( absint( $_GET['export_id'] ?? 0 ), $fmt );
        if ( is_wp_error( $b ) ) wp_die( esc_html( $b->get_error_message() ) );
        nocache_headers(); header( 'Content-Type: application/xml; charset=UTF-8' );
        header( 'Content-Disposition: attachment; filename="sepa-' . $b['export']->type . '-' . $b['export']->year . '-export' . (int) $b['export']->id . ( preg_match( '/^\d{3}\.\d{2}$/', $fmt ) ? '-pain008-' . str_replace( '.', '_', $fmt ) : '' ) . '.xml"' );
        echo $b['xml']; exit;
    }

    /** Export zurücknehmen (Bank hat abgelehnt): Posten wieder frei. */
    public function sepa_withdraw() {
        $id = absint( $_POST['export_id'] ?? 0 );
        check_admin_referer( 'tb_sepa_withdraw_' . $id );
        if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Keine Berechtigung' );
        $r = TB_Members::withdraw_sepa_export( $id );
        wp_safe_redirect( add_query_arg( [ 'page' => 'tennis-fees', 'tab' => 'sepa_archiv', 'year' => absint( $_POST['year'] ?? date( 'Y' ) ), 'sepa_msg' => rawurlencode( is_wp_error( $r ) ? $r->get_error_message() : sprintf( 'Export #%d zurückgenommen – %d Posten sind wieder frei für einen neuen Export.', $id, $r ) ) ], admin_url( 'admin.php' ) ) ); exit;
    }

    public function export_sepa_test() {
        check_admin_referer( 'tb_sepa_test' );
        if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Keine Berechtigung' );
        $r = TB_Members::export_sepa_test_xml( wp_unslash( $_POST ) );
        if ( is_wp_error( $r ) ) { wp_safe_redirect( add_query_arg( [ 'page' => 'tennis-fees', 'tab' => 'sepa_archiv', 'sepa_test_error' => rawurlencode( $r->get_error_message() ) ], admin_url( 'admin.php' ) ) ); exit; }
        nocache_headers();
        header( 'Content-Type: application/xml; charset=UTF-8' );
        header( 'Content-Disposition: attachment; filename="sepa-testlastschrift-' . current_time( 'Ymd-His' ) . '.xml"' );
        echo $r[0]; exit;
    }

    public function export_sepa_beitrag() {
        check_admin_referer('tb_export');
        if ( ! current_user_can('manage_options') ) wp_die('Keine Berechtigung');
        $year = absint($_GET['year'] ?? date('Y'));
        if ( ! TB_Members::sepa_candidates( 'beitrag', $year )[0] ) { wp_safe_redirect( add_query_arg( [ 'page' => 'tennis-fees', 'tab' => 'fees', 'year' => $year, 'probe' => 'beitrag', 'sepa_msg' => rawurlencode( 'Keine neuen Beiträge zum Einziehen – nichts exportiert.' ) ], admin_url( 'admin.php' ) ) ); exit; }
        $this->sepa_guard_creditor( 'beitrag', $year );
        $xml  = TB_Members::export_sepa_beitrag_xml($year);
        header('Content-Type: application/xml; charset=UTF-8');
        header('Content-Disposition: attachment; filename="sepa-jahresbeitrag-'.$year.'.xml"');
        echo $xml;
        exit;
    }

    public function export_sepa_arbeitsstunden() {
        check_admin_referer('tb_export');
        if ( ! current_user_can('manage_options') ) wp_die('Keine Berechtigung');
        $year = absint($_GET['year'] ?? date('Y'));
        if ( ! TB_Members::sepa_candidates( 'arbeitsstunden', $year )[0] ) { wp_safe_redirect( add_query_arg( [ 'page' => 'tennis-fees', 'tab' => 'work', 'year' => $year, 'probe' => 'arbeitsstunden', 'sepa_msg' => rawurlencode( 'Keine neuen Arbeitsstunden-Posten zum Einziehen – nichts exportiert.' ) ], admin_url( 'admin.php' ) ) ); exit; }
        $this->sepa_guard_creditor( 'arbeitsstunden', $year );
        $xml  = TB_Members::export_sepa_arbeitsstunden_xml($year);
        header('Content-Type: application/xml; charset=UTF-8');
        header('Content-Disposition: attachment; filename="sepa-arbeitsstunden-'.$year.'.xml"');
        echo $xml;
        exit;
    }

    public function generate_work_hours_dues_action() {
        check_admin_referer('tb_export');
        if ( ! current_user_can('manage_options') ) wp_die('Keine Berechtigung');
        $year = absint($_GET['year'] ?? date('Y'));
        if ( TB_Bank::fees_locked( $year ) ) { wp_redirect(add_query_arg(['page'=>'tennis-fees','year'=>$year,'locked'=>$year], admin_url('admin.php'))); exit; }
        $count = TB_Members::generate_work_hours_dues($year);
        wp_redirect(add_query_arg(['page'=>'tennis-fees','year'=>$year,'work_dues_created'=>$count], admin_url('admin.php'))); exit;
    }

    public function set_paid_via() {
        check_admin_referer('tb_set_paid_via');
        if ( ! current_user_can('administrator') ) wp_die('Keine Berechtigung');
        $member_id = absint($_GET['member_id'] ?? 0);
        $paid_via  = absint($_GET['paid_via'] ?? 0);
        if ( $member_id && $paid_via ) {
            TB_Members::update( $member_id, [ 'paid_via_member_id' => $paid_via ] );
        }
        // $ref kommt als relativer Pfad aus $_SERVER['REQUEST_URI'] (z.B.
        // "/wp-admin/admin.php?page=tennis-members&field=iban&op=empty").
        // wp_validate_redirect() prüft korrekt gegen den aktuellen Host, statt
        // ihn (wie zuvor fälschlich) gegen die ABSOLUTE admin_url() zu
        // vergleichen – das schlug immer fehl und hat den Filter beim
        // Zurückspringen verworfen.
        $ref = esc_url_raw( wp_unslash( $_GET['ref'] ?? '' ) );
        wp_redirect( wp_validate_redirect( $ref, admin_url('admin.php?page=tennis-members') ) );
        exit;
    }

    /**
     * Verschiebt hochgeladene Anhang-Dateien in ein sicheres Upload-
     * Unterverzeichnis und gibt die Pfade zurück (für wp_mail attachments).
     */
    /**
     * wp_kses_post() entfernt standardmäßig JEDES style="…"-Attribut, auch
     * von an sich erlaubten Tags (table/td/img/a) – für normale
     * Beitragsinhalte sinnvoll, zerstört aber E-Mail-Signaturen mit
     * Tabellen-Layout (in E-Mails sind Inline-Styles statt CSS-Klassen der
     * einzig zuverlässige Weg, siehe Gmail/Outlook-Rendering). Deshalb hier
     * eine eigene, erweiterte Allow-List statt der generischen Funktion.
     */
    private function sanitize_signature_html( $html ) {
        $allowed = wp_kses_allowed_html('post');
        foreach ( ['table','tr','td','th','tbody','thead','tfoot','div','span','p','a','img','strong','b','em','i'] as $tag ) {
            if ( ! isset($allowed[$tag]) ) $allowed[$tag] = [];
            $allowed[$tag]['style'] = true;
            $allowed[$tag]['width'] = true;
            $allowed[$tag]['height'] = true;
            $allowed[$tag]['cellpadding'] = true;
            $allowed[$tag]['cellspacing'] = true;
            $allowed[$tag]['border'] = true;
            $allowed[$tag]['align'] = true;
            $allowed[$tag]['valign'] = true;
        }
        return wp_kses( $html, $allowed );
    }

    private function handle_email_attachments() {
        if ( empty($_FILES['attachments']) ) return [];
        require_once ABSPATH . 'wp-admin/includes/file.php';

        $paths = [];
        $files = $_FILES['attachments'];
        $count = is_array($files['name']) ? count($files['name']) : 0;
        for ( $i = 0; $i < $count; $i++ ) {
            if ( empty($files['name'][$i]) || $files['error'][$i] !== UPLOAD_ERR_OK ) continue;
            $file = [
                'name'     => $files['name'][$i],
                'type'     => $files['type'][$i],
                'tmp_name' => $files['tmp_name'][$i],
                'error'    => $files['error'][$i],
                'size'     => $files['size'][$i],
            ];
            $upload = wp_handle_upload( $file, [ 'test_form' => false ] );
            if ( ! empty($upload['file']) ) $paths[] = $upload['file'];
        }
        return $paths;
    }

    /**
     * Baut aus den POST-Filterfeldern dieselben get_list()-Argumente wie die
     * Mitgliederliste, damit "E-Mail an Mitglieder" exakt dieselbe Ziel-
     * gruppen-Logik (Status/Kategorie/generischer Feld-Filter) verwendet.
     */
    private function email_recipient_args_from_post() {
        return [
            'status'      => sanitize_text_field($_POST['status'] ?? 'active'),
            'category_id' => absint($_POST['category_id'] ?? 0) ?: null,
            'field'       => sanitize_text_field($_POST['field'] ?? ''),
            'op'          => sanitize_text_field($_POST['op']    ?? ''),
            'value'       => sanitize_text_field($_POST['value'] ?? ''),
        ];
    }

    public function email_create_campaign() {
        check_admin_referer('tb_email_send');
        if ( ! TB_Roles::user_can('tb_send_emails') ) wp_die('Keine Berechtigung');

        $subject = sanitize_text_field( wp_unslash($_POST['subject'] ?? '') );
        $body    = wp_kses_post( wpautop( wp_unslash($_POST['content'] ?? '') ) );
        if ( ! $subject || ! $body ) {
            wp_redirect( add_query_arg(['page'=>'tennis-email','error'=>urlencode('Bitte Betreff und Inhalt ausfüllen.')], admin_url('admin.php')) );
            exit;
        }
        $signature = TB_Database::get_email_signature_for_user( get_current_user_id() );
        if ( $signature ) $body .= '<br><br>' . $signature;

        $recipient_args = $this->email_recipient_args_from_post();
        $recipients = TB_Bulk_Email::get_recipients( $recipient_args );
        if ( empty($recipients) ) {
            wp_redirect( add_query_arg(['page'=>'tennis-email','error'=>urlencode('Keine Empfänger mit gültiger E-Mail-Adresse für diese Auswahl gefunden.')], admin_url('admin.php')) );
            exit;
        }

        $attachments = $this->handle_email_attachments();
        $inbox_id = absint( $_POST['inbox_id'] ?? 0 );
        if ( $inbox_id && TB_Inbox::get( $inbox_id ) ) $attachments = array_merge( $attachments, TB_Inbox::attachment_paths( $inbox_id, array_map( 'absint', (array) ( $_POST['inbox_atts'] ?? [] ) ) ) );
        $send_mode = ( $_POST['send_mode'] ?? 'single' ) === 'bcc' ? 'bcc' : 'single';

        $campaign_id = TB_Bulk_Email::create_campaign( $subject, $body, $recipients, [
            'send_mode'  => $send_mode,
            'inbox_id'   => $inbox_id ?: null,
            'from_name'  => sanitize_text_field($_POST['from_name'] ?? TB_Database::get_setting('bulk_email_from_name','')),
            'from_email' => sanitize_email($_POST['from_email'] ?? TB_Database::get_setting('bulk_email_from','')),
            'reply_to'   => sanitize_email($_POST['reply_to']   ?? TB_Database::get_setting('bulk_email_reply_to','')),
            'attachments'=> $attachments,
            'filter_desc'=> sprintf('Status: %s%s', $recipient_args['status'] ?: 'alle', $recipient_args['category_id'] ? ', Kategorie-ID '.$recipient_args['category_id'] : ''),
        ] );

        if ( $inbox_id ) TB_Inbox::mark_used( $inbox_id, $campaign_id );

        $cc = sanitize_email( wp_unslash($_POST['cc'] ?? '') );
        if ( $cc && is_email($cc) ) {
            // Bewusst NUR eine einzelne Kopie, unabhängig von der Anzahl
            // Empfänger – die eigentliche Kampagne verschickt an jedes
            // Mitglied eine separate Einzelmail (damit niemand die Adressen
            // der anderen sieht), das würde eine CC-Adresse sonst mit
            // ebenso vielen Mails überfluten.
            $cc_headers = ['Content-Type: text/html; charset=UTF-8'];
            $cc_from_name  = sanitize_text_field($_POST['from_name'] ?? '');
            $cc_from_email = sanitize_email($_POST['from_email'] ?? '');
            if ( $cc_from_name || $cc_from_email ) $cc_headers[] = "From: {$cc_from_name} <{$cc_from_email}>";
            TB_Mailer::send_and_archive( $cc, '[Kopie] ' . $subject, $body, $cc_headers, $attachments );
        }

        wp_redirect( admin_url("admin.php?page=tennis-email&view=sending&campaign_id={$campaign_id}") );
        exit;
    }

    /**
     * Testmail an den aktuell eingeloggten Admin, OHNE eine Kampagne
     * anzulegen. Damit der Entwurf dabei nicht verloren geht, wird hier
     * NICHT redirected, sondern die Compose-Ansicht direkt mit den
     * eingegebenen Werten (aus $_POST) erneut gerendert, plus Erfolgs-/
     * Fehlermeldung. Anhänge werden bei der Testmail bewusst nicht
     * mitgeschickt (nur bei der echten Kampagne).
     */
    public function ajax_email_send_test() {
        // Zu große Anhänge: PHP verwirft dann die gesamte Anfrage (leeres $_POST) – verständlich melden statt „-1“
        if ( empty( $_POST ) && (int) ( $_SERVER['CONTENT_LENGTH'] ?? 0 ) > 0 ) wp_send_json_error( [ 'message' => 'Die Anhänge sind zusammen zu groß für den Server (Upload-Limit). Bitte weniger oder kleinere Dateien wählen.' ] );
        check_ajax_referer('tb_email_send_test');
        if ( ! TB_Roles::user_can('tb_send_emails') ) wp_send_json_error(['message'=>'Keine Berechtigung'], 403);

        $subject = sanitize_text_field( wp_unslash($_POST['subject'] ?? '') );
        $body    = wp_kses_post( wpautop( wp_unslash($_POST['content'] ?? '') ) );

        // Optionales Ziel für die Testmail: leer = wie bisher an den
        // aktuell eingeloggten Admin, sonst an die angegebene Adresse.
        $custom_test_to = sanitize_email( wp_unslash($_POST['test_to'] ?? '') );
        if ( $custom_test_to && ! is_email( $custom_test_to ) ) {
            wp_send_json_error(['message' => 'Die eingegebene Test-Adresse ist keine gültige E-Mail-Adresse.']);
        }
        $test_email = $custom_test_to ?: wp_get_current_user()->user_email;

        if ( ! $subject || ! $body ) {
            wp_send_json_error(['message' => 'Bitte Betreff und Inhalt ausfüllen, bevor eine Testmail gesendet wird.']);
        }
        if ( ! $test_email ) {
            wp_send_json_error(['message' => 'Kein E-Mail-Postfach für deinen Admin-Account hinterlegt.']);
        }
        $signature = TB_Database::get_email_signature_for_user( get_current_user_id() );
        if ( $signature ) $body .= '<br><br>' . $signature;

        $from_name  = sanitize_text_field($_POST['from_name'] ?? '');
        $from_email = sanitize_email($_POST['from_email'] ?? '');
        $reply_to   = sanitize_email($_POST['reply_to'] ?? '');
        $cc         = sanitize_email($_POST['cc'] ?? '');
        $headers = [ 'Content-Type: text/html; charset=UTF-8' ];
        if ( $from_name || $from_email ) $headers[] = "From: {$from_name} <{$from_email}>";
        if ( $reply_to ) $headers[] = "Reply-To: {$reply_to}";
        if ( $cc && is_email($cc) ) $headers[] = "Cc: {$cc}";

        // Anhänge wie beim echten Versand: hochgeladene Dateien und die angehakten Anhänge aus dem Posteingang.
        // Es sind nur Arbeitskopien für diese eine Testmail – sie werden danach gelöscht.
        $attachments = $this->handle_email_attachments();
        $inbox_id = absint( $_POST['inbox_id'] ?? 0 );
        if ( $inbox_id && TB_Inbox::get( $inbox_id ) ) $attachments = array_merge( $attachments, TB_Inbox::attachment_paths( $inbox_id, array_map( 'absint', (array) ( $_POST['inbox_atts'] ?? [] ) ) ) );
        $attachments = array_values( array_filter( $attachments, 'is_readable' ) );

        $sent = TB_Mailer::send_and_archive( $test_email, '[TEST] ' . $subject, $body, $headers, $attachments );
        $att_names = array_map( 'basename', $attachments );
        foreach ( $attachments as $f ) @unlink( $f );

        if ( ! $sent ) {
            $err = TB_Mailer::get_last_error();
            $msg = $err instanceof WP_Error ? $err->get_error_message() : 'Testmail konnte nicht gesendet werden. Serverkonfiguration/SMTP prüfen.';
            TB_Bulk_Email::log_test_send( $subject, $body, $test_email, false, $msg, [
                'from_name' => $from_name, 'from_email' => $from_email, 'reply_to' => $reply_to,
            ] );
            wp_send_json_error(['message' => $msg]);
        }

        TB_Bulk_Email::log_test_send( $subject, $body, $test_email, true, null, [
            'from_name' => $from_name, 'from_email' => $from_email, 'reply_to' => $reply_to,
        ] );

        wp_send_json_success(['message' => "Testmail an {$test_email} gesendet" . ( $att_names ? ' – mit ' . count( $att_names ) . ( count( $att_names ) === 1 ? ' Anhang' : ' Anhängen' ) . ': ' . implode( ', ', $att_names ) . '.' : ' (ohne Anhänge).' )]);
    }

    public function ajax_smtp_test() {
        check_ajax_referer('tb_smtp_test');
        if ( ! current_user_can('manage_options') ) wp_send_json_error(['message'=>'Keine Berechtigung'], 403);

        // Aktuelle Formularwerte zuerst speichern, damit der Test auch
        // ungespeicherte Änderungen berücksichtigt.
        $smtp_fields = ['smtp_enabled','smtp_host','smtp_port','smtp_encryption','smtp_username','smtp_password',
                        'imap_host','imap_port','imap_encryption','imap_sent_folder',
                        'bulk_email_from_name','bulk_email_from','bulk_email_reply_to'];
        foreach ($smtp_fields as $f) {
            if ( isset($_POST[$f]) ) TB_Database::update_setting($f, sanitize_text_field(wp_unslash($_POST[$f])));
        }
        // Checkbox: wenn nicht im POST enthalten, wurde sie nicht angehakt
        if ( ! isset($_POST['smtp_enabled']) ) TB_Database::update_setting('smtp_enabled', '');

        $test_email = wp_get_current_user()->user_email;
        if ( ! $test_email ) wp_send_json_error(['message' => 'Kein E-Mail-Postfach für deinen Admin-Account hinterlegt.']);

        $from_name  = TB_Database::get_setting('bulk_email_from_name', get_bloginfo('name'));
        $from_email = TB_Database::get_setting('bulk_email_from', get_option('admin_email'));
        $reply_to   = TB_Database::get_setting('bulk_email_reply_to', $from_email);
        $headers = [
            'Content-Type: text/html; charset=UTF-8',
            "From: {$from_name} <{$from_email}>",
            "Reply-To: {$reply_to}",
        ];

        $sent = TB_Mailer::send_and_archive(
            $test_email,
            '[Test] Club Manager – SMTP-Verbindungstest',
            '<p>Diese Testmail bestätigt, dass der E-Mail-Versand über das hinterlegte Postfach funktioniert.</p>' .
            '<p>Absender-Anzeige: ' . esc_html($from_name) . ' &lt;' . esc_html($from_email) . '&gt;<br>' .
            'Antwort geht an: ' . esc_html($reply_to) . '</p>',
            $headers
        );

        if ( ! $sent ) {
            $err = TB_Mailer::get_last_error();
            $msg = $err instanceof WP_Error ? $err->get_error_message() : 'Versand fehlgeschlagen (unbekannter Fehler). Bitte SMTP-Zugangsdaten und Host/Port prüfen.';
            wp_send_json_error(['message' => $msg]);
        }

        $note = '';
        if ( TB_Database::get_setting('imap_host', '') ) {
            if ( ! function_exists('imap_open') ) {
                $note = ' (Hinweis: PHP-IMAP-Erweiterung ist auf diesem Server nicht installiert, Ablage im Gesendet-Ordner nicht möglich.)';
            } elseif ( ! TB_Mailer::imap_available() ) {
                $note = ' (IMAP-Einstellungen unvollständig, Ablage im Gesendet-Ordner übersprungen.)';
            } else {
                $note = ' Kopie im Gesendet-Ordner abgelegt (falls IMAP-Zugangsdaten korrekt sind).';
            }
        }

        wp_send_json_success(['message' => "Testmail an {$test_email} gesendet.{$note}"]);
    }

    public function ajax_email_send_batch() {
        check_ajax_referer('tb_email_send_batch');
        if ( ! TB_Roles::user_can('tb_send_emails') ) wp_send_json_error(['message'=>'Keine Berechtigung'], 403);

        $campaign_id = absint($_POST['campaign_id'] ?? 0);
        $result = TB_Bulk_Email::send_batch( $campaign_id, 25 );
        if ( is_wp_error($result) ) wp_send_json_error(['message' => $result->get_error_message()]);
        wp_send_json_success($result);
    }

    /**
     * Speichert die persönliche Signatur des aktuell eingeloggten Nutzers
     * (Selbstbedienung – jeder mit E-Mail-Senderecht kann seine eigene
     * Signatur pflegen, auch Helfer ohne Zugriff auf Einstellungen).
     */
    public function ajax_save_email_signature() {
        check_ajax_referer('tb_save_email_signature', 'nonce');
        if ( ! TB_Roles::user_can('tb_send_emails') ) wp_send_json_error(['message'=>'Keine Berechtigung'], 403);

        $signature = $this->sanitize_signature_html( wp_unslash( $_POST['signature'] ?? '' ) );
        update_user_meta( get_current_user_id(), 'tb_email_signature', $signature );
        wp_send_json_success();
    }

    public function export_work_hours() {
        check_admin_referer('tb_export');
        if ( ! current_user_can('manage_options') ) wp_die('Keine Berechtigung');
        $year = absint($_GET['year'] ?? date('Y'));
        TB_Export::send_csv(TB_Export::work_hours($year), "arbeitsstunden-{$year}.csv");
    }

    public function export_work_balance() {
        check_admin_referer('tb_export');
        if ( ! current_user_can('manage_options') ) wp_die('Keine Berechtigung');
        $year = absint($_GET['year'] ?? date('Y'));
        TB_Export::send_csv(TB_Export::work_balance($year), "soll-ist-{$year}.csv");
    }

    public function save_report() {
        check_admin_referer('tb_save_report');
        if (!current_user_can('manage_options')) wp_die('Keine Berechtigung');
        $id  = absint($_POST['report_id'] ?? 0);
        // merge category_new if provided
        if (!empty($_POST['category_new'])) $_POST['category'] = sanitize_text_field($_POST['category_new']);
        if ($id) TB_Notes::update_report($id, $_POST);
        else     TB_Notes::create_report($_POST);
        wp_redirect(add_query_arg(['page'=>'tennis-reports','updated'=>1], admin_url('admin.php'))); exit;
    }

    public function delete_report() {
        check_admin_referer('tb_delete_report');
        if (!current_user_can('manage_options')) wp_die('Keine Berechtigung');
        TB_Notes::delete_report(absint($_POST['report_id']));
        wp_redirect(add_query_arg(['page'=>'tennis-reports','deleted'=>1], admin_url('admin.php'))); exit;
    }

    public function save_court_type() {
        check_admin_referer('tb_save_court_type');
        if (!current_user_can('manage_options')) wp_die('Keine Berechtigung');
        global $wpdb;
        $data = [
            'name'        => sanitize_text_field($_POST['name']),
            'icon'        => sanitize_text_field($_POST['icon'] ?? '🎾'),
            'color'       => sanitize_hex_color($_POST['color'] ?? '#2D6A3F') ?: '#2D6A3F',
            'description' => sanitize_text_field($_POST['description'] ?? ''),
            'sort_order'  => absint($_POST['sort_order'] ?? 0),
            'is_active'   => 1,
        ];
        $id = absint($_POST['type_id'] ?? 0);
        if ($id) $wpdb->update($wpdb->prefix.'tb_court_types', $data, ['id'=>$id]);
        else     $wpdb->insert($wpdb->prefix.'tb_court_types', $data);
        wp_redirect(add_query_arg(['page'=>'tennis-courts','updated'=>1], admin_url('admin.php'))); exit;
    }

    public function delete_court_type() {
        check_admin_referer('tb_delete_court_type');
        if (!current_user_can('manage_options')) wp_die('Keine Berechtigung');
        global $wpdb;
        $wpdb->update($wpdb->prefix.'tb_court_types', ['is_active'=>0], ['id'=>absint($_POST['type_id'])]);
        wp_redirect(add_query_arg(['page'=>'tennis-courts','deleted'=>1], admin_url('admin.php'))); exit;
    }

    /**
     * Ernennt einen bestehenden WP-User zum Vereinshelfer oder aktualisiert
     * dessen granulare Tennis-Berechtigungen. Nur Administratoren dürfen dies.
     */
    public function save_helper() {
        check_admin_referer('tb_save_helper');
        if ( ! current_user_can('administrator') ) wp_die('Keine Berechtigung');

        $user_id = absint($_POST['user_id'] ?? 0);
        $user    = $user_id ? get_user_by('id', $user_id) : null;
        if ( ! $user ) wp_die('Nutzer nicht gefunden.');

        // Nie einen Administrator herabstufen
        if ( in_array('administrator', (array)$user->roles, true) ) {
            wp_die('Administratoren können nicht zu Helfern umgewandelt werden.');
        }

        // Rolle auf Helfer setzen (ersetzt z.B. tb_member)
        $user->set_role('tb_helper');

        // Gewählte Rechte: zwei parallele Speicherorte.
        // 1) Eigenes Meta-Array (tb_helper_permissions) – die tatsächliche
        //    Quelle der Wahrheit für alle TB_Roles::user_can()-Prüfungen,
        //    absichtlich UNABHÄNGIG von WordPress' Capability-System, da
        //    sich current_user_can() für unsere eigenen tb_*-Capabilities
        //    auf diesem Hosting nicht zuverlässig verhalten hat.
        // 2) WordPress-Capabilities (add_cap/remove_cap) – nur noch für
        //    eventuelle Kompatibilität mit anderen Plugins, die vielleicht
        //    current_user_can() für diese Caps abfragen; für unsere eigene
        //    Logik nicht mehr relevant.
        $selected = array_map('sanitize_text_field', (array)($_POST['caps'] ?? []));
        $valid_caps = array_keys(TB_Roles::HELPER_CAPS);
        $selected = array_values( array_intersect($selected, $valid_caps) );

        $prev_perms = get_user_meta( $user_id, 'tb_helper_permissions', true );
        $prev_perms = is_array($prev_perms) ? $prev_perms : [];
        update_user_meta( $user_id, 'tb_helper_permissions', $selected );
        $added = array_diff( $selected, $prev_perms ); $removed = array_diff( $prev_perms, $selected );
        TB_Audit::log( 'permissions', 'helper', $user_id, $user->display_name . ' (' . $user->user_login . ')', array_filter( [
            'Hinzugefügt' => implode(', ', array_map( fn($c) => TB_Roles::HELPER_CAPS[$c] ?? $c, $added )),
            'Entzogen'    => implode(', ', array_map( fn($c) => TB_Roles::HELPER_CAPS[$c] ?? $c, $removed )),
        ] ) ?: [ 'Hinweis' => 'Rechte erneut gespeichert (keine Änderung)' ] );

        // Optionale Einschränkung auf bestimmte Mitglieds-Kategorien (z.B.
        // nur Kinder/Jugendliche) – nur relevant, wenn überhaupt Mitglieder-
        // Zugriff gewählt wurde. Leere Auswahl = kein eingeschränkter
        // Zugriff (voller Zugriff auf alle Kategorien, Standardverhalten).
        $member_cat_ids = array_map('absint', (array)($_POST['member_category_ids'] ?? []));
        $member_cat_ids = array_values( array_filter($member_cat_ids) );
        update_user_meta( $user_id, 'tb_helper_member_categories', $member_cat_ids );

        foreach ( $valid_caps as $cap ) {
            if ( in_array($cap, $selected, true) ) {
                $user->add_cap($cap);
            } else {
                $user->remove_cap($cap);
            }
        }

        // Nutzer-Cache explizit leeren: add_cap()/remove_cap() aktualisieren
        // zwar die Datenbank korrekt, aber falls ein Persistent-Object-Cache
        // (Redis/Memcached, auf manchen Hosting-Setups aktiv) die alten
        // Capabilities noch zwischengespeichert hat, würde die Änderung
        // sonst erst nach Ablauf des Caches wirksam werden.
        clean_user_cache( $user_id );
        wp_cache_delete( $user_id, 'user_meta' );

        wp_redirect(add_query_arg(['page'=>'tennis-helpers','updated'=>1], admin_url('admin.php')));
        exit;
    }

    /**
     * Entfernt die Helfer-Rolle wieder – die Person wird zum normalen
     * Vereinsmitglied zurückgestuft (kein Backend-Zugriff mehr).
     */
    public function revoke_helper() {
        check_admin_referer('tb_revoke_helper');
        if ( ! current_user_can('administrator') ) wp_die('Keine Berechtigung');

        $user_id = absint($_POST['user_id'] ?? 0);
        $user    = $user_id ? get_user_by('id', $user_id) : null;
        if ( $user && in_array('tb_helper', (array)$user->roles, true) ) {
            TB_Audit::log( 'revoke', 'helper', $user_id, $user->display_name . ' (' . $user->user_login . ')' );
            $user->set_role('tb_member');
            delete_user_meta( $user_id, 'tb_helper_permissions' );
            clean_user_cache( $user_id );
        }

        wp_redirect(add_query_arg(['page'=>'tennis-helpers','deleted'=>1], admin_url('admin.php')));
        exit;
    }

    public function save_birthday_greeting() {
        check_admin_referer('tb_save_birthday_greeting');
        if ( ! current_user_can('administrator') ) wp_die('Keine Berechtigung');

        TB_Database::update_setting( 'birthday_greeting_enabled', ! empty($_POST['enabled']) ? '1' : '0' );
        TB_Database::update_setting( 'birthday_greeting_categories', implode( ',', array_filter( array_map( 'absint', (array) ($_POST['category_ids'] ?? []) ) ) ) );
        $subject = sanitize_text_field( wp_unslash($_POST['subject'] ?? '') );
        $body    = sanitize_textarea_field( wp_unslash($_POST['body'] ?? '') );
        $defaults = TB_Reminders::greeting_defaults();
        // Unveränderte Standardtexte nicht fest speichern.
        TB_Database::update_setting( 'birthday_greeting_subject', $subject === $defaults['subject'] ? '' : $subject );
        TB_Database::update_setting( 'birthday_greeting_body', $body === $defaults['body'] ? '' : $body );
        $reply = sanitize_email( wp_unslash($_POST['reply_to'] ?? '') );
        TB_Database::update_setting( 'birthday_greeting_reply_to', is_email($reply) ? $reply : '' );
        wp_redirect( add_query_arg(['page'=>'tennis-reminders','greeting_saved'=>1], admin_url('admin.php')) );
        exit;
    }

    public function test_birthday_greeting() {
        check_admin_referer('tb_test_birthday_greeting');
        if ( ! current_user_can('administrator') ) wp_die('Keine Berechtigung');
        $user = wp_get_current_user();
        $ok = TB_Reminders::send_greeting_test( $user->user_email, $user->first_name ?: $user->display_name );
        wp_redirect( add_query_arg(['page'=>'tennis-reminders', $ok ? 'greeting_test' : 'greeting_test_failed' => 1], admin_url('admin.php')) );
        exit;
    }

    public function save_reminder_rule() {
        check_admin_referer('tb_save_reminder_rule');
        if ( ! current_user_can('administrator') ) wp_die('Keine Berechtigung');

        $result = TB_Reminders::save_rule( $_POST );
        if ( is_wp_error($result) ) {
            wp_redirect( add_query_arg(['page'=>'tennis-reminders','error'=>urlencode($result->get_error_message())], admin_url('admin.php')) );
            exit;
        }
        wp_redirect( add_query_arg(['page'=>'tennis-reminders','updated'=>1], admin_url('admin.php')) );
        exit;
    }

    public function delete_reminder_rule() {
        check_admin_referer('tb_delete_reminder_rule');
        if ( ! current_user_can('administrator') ) wp_die('Keine Berechtigung');

        TB_Reminders::delete_rule( absint($_POST['id'] ?? 0) );
        wp_redirect( add_query_arg(['page'=>'tennis-reminders','deleted'=>1], admin_url('admin.php')) );
        exit;
    }

    public function save_member_reason() {
        check_admin_referer('tb_save_member_reason');
        if ( ! current_user_can('administrator') ) wp_die('Keine Berechtigung');

        $result = TB_Members::save_reason( sanitize_text_field($_POST['type'] ?? 'entry'), $_POST['label'] ?? '' );
        if ( is_wp_error($result) ) {
            wp_redirect( add_query_arg(['page'=>'tennis-member-settings','error'=>urlencode($result->get_error_message())], admin_url('admin.php')) );
            exit;
        }
        wp_redirect( add_query_arg(['page'=>'tennis-member-settings','updated'=>1], admin_url('admin.php')) );
        exit;
    }

    public function delete_member_reason() {
        check_admin_referer('tb_delete_member_reason');
        if ( ! current_user_can('administrator') ) wp_die('Keine Berechtigung');

        TB_Members::delete_reason( absint($_POST['id'] ?? 0) );
        wp_redirect( add_query_arg(['page'=>'tennis-member-settings','deleted'=>1], admin_url('admin.php')) );
        exit;
    }

    /** Datenauskunft (Art. 15/20 DSGVO) als HTML- oder JSON-Download. */
    public function privacy_export() {
        check_admin_referer('tb_privacy_export');
        if ( ! current_user_can('administrator') ) wp_die('Keine Berechtigung');

        $id   = absint($_GET['id'] ?? 0);
        $data = TB_Privacy::collect_member_data( $id );
        if ( ! $data ) wp_die('Mitglied nicht gefunden.');

        $fmt  = ( $_GET['format'] ?? 'html' ) === 'json' ? 'json' : 'html';
        TB_Audit::log( 'export', 'member', $id, trim( ($data['stammdaten']['last_name'] ?? '') . ', ' . ($data['stammdaten']['first_name'] ?? '') ), [ 'Format' => strtoupper($fmt) ] );

        $name = 'datenauskunft-' . $id . '-' . date('Ymd');
        nocache_headers();
        if ( $fmt === 'json' ) {
            header('Content-Type: application/json; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $name . '.json"');
            echo wp_json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT );
        } else {
            header('Content-Type: text/html; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $name . '.html"');
            echo TB_Privacy::render_html( $data );
        }
        exit;
    }

    /** Einzelnes ausgetretenes Mitglied auf Anfrage anonymisieren (Art. 17 DSGVO). */
    public function anonymize_member() {
        check_admin_referer('tb_anonymize_member');
        if ( ! current_user_can('administrator') ) wp_die('Keine Berechtigung');

        $result = TB_Privacy::anonymize_member( absint($_POST['member_id'] ?? 0), 'Löschanfrage / manuell' );
        if ( is_wp_error($result) ) {
            wp_redirect( add_query_arg(['page'=>'tennis-members','privacy_error'=>urlencode($result->get_error_message())], admin_url('admin.php')) );
            exit;
        }
        wp_redirect( add_query_arg(['page'=>'tennis-members','anonymized'=>1], admin_url('admin.php')) );
        exit;
    }

    public function save_privacy_settings() {
        check_admin_referer('tb_save_privacy_settings');
        if ( ! current_user_can('administrator') ) wp_die('Keine Berechtigung');

        TB_Database::update_setting( 'privacy_retention_enabled', ! empty($_POST['retention_enabled']) ? '1' : '0' );
        $rmode = ( $_POST['retention_mode'] ?? '' ) === 'delete' ? 'delete' : 'anonymize';
        TB_Database::update_setting( 'privacy_retention_years', (string) max( $rmode === 'delete' ? 10 : 1, min( 50, absint($_POST['retention_years'] ?? 10) ) ) );
        TB_Database::update_setting( 'privacy_retention_mode', $rmode );
        TB_Database::update_setting( 'delete_data_on_uninstall', ! empty( $_POST['delete_on_uninstall'] ) ? '1' : '0' );
        wp_redirect( add_query_arg(['page'=>'tennis-member-settings','updated'=>1], admin_url('admin.php')) );
        exit;
    }

    // ── Spenden / Zuwendungsbestätigungen ─────────────────────────────

    private function donation_redirect( $tab, $result = null, $ok_flag = 'updated' ) {
        $args = [ 'page' => 'tennis-donations', 'tab' => $tab ];
        if ( is_wp_error( $result ) ) $args['error'] = urlencode( $result->get_error_message() );
        else $args[ $ok_flag ] = 1;
        wp_redirect( add_query_arg( $args, admin_url('admin.php') ) );
        exit;
    }

    public function save_donor() {
        check_admin_referer('tb_save_donor');
        if ( ! current_user_can('administrator') ) wp_die('Keine Berechtigung');
        $this->donation_redirect( 'donors', TB_Donations::save_donor( wp_unslash($_POST) ) );
    }

    public function delete_donor() {
        check_admin_referer('tb_delete_donor');
        if ( ! current_user_can('administrator') ) wp_die('Keine Berechtigung');
        $r = TB_Donations::delete_donor( absint($_POST['id'] ?? 0) );
        $this->donation_redirect( 'donors', $r === true ? null : $r, 'deleted' );
    }

    public function save_donation() {
        check_admin_referer('tb_save_donation');
        if ( ! current_user_can('administrator') ) wp_die('Keine Berechtigung');
        $r = TB_Donations::save_donation( wp_unslash($_POST) );
        if ( ! is_wp_error($r) ) {
            $donor = TB_Donations::get_donor( absint($_POST['donor_id'] ?? 0) );
            $log = [ 'Betrag' => number_format_i18n( TB_Donations::parse_amount($_POST['amount'] ?? ''), 2 ) . ' €', 'Datum' => sanitize_text_field($_POST['donation_date'] ?? '') ];
            if ( ( $_POST['kind'] ?? '' ) === 'goods' ) $log['Sachspende'] = sanitize_text_field( wp_unslash($_POST['item_description'] ?? '') );
            TB_Audit::log( 'create', 'donation', $r, TB_Donations::donor_label($donor), $log );
        }
        $this->donation_redirect( 'donations', $r );
    }

    public function delete_donation() {
        check_admin_referer('tb_delete_donation');
        if ( ! current_user_can('administrator') ) wp_die('Keine Berechtigung');
        global $wpdb;
        $id  = absint($_POST['id'] ?? 0);
        $row = $wpdb->get_row( $wpdb->prepare( "SELECT donor_id, donation_date, amount FROM {$wpdb->prefix}tb_donations WHERE id = %d", $id ) );
        $r   = TB_Donations::delete_donation( $id );
        if ( $r === true && $row ) TB_Audit::log( 'delete', 'donation', $id, TB_Donations::donor_label( TB_Donations::get_donor($row->donor_id) ), [ 'Betrag' => number_format_i18n( (float)$row->amount, 2 ) . ' €', 'Datum' => $row->donation_date ] );
        $this->donation_redirect( 'donations', $r === true ? null : $r, 'deleted' );
    }

    public function issue_receipt() {
        check_admin_referer('tb_issue_receipt');
        if ( ! current_user_can('administrator') ) wp_die('Keine Berechtigung');
        $r = TB_Donations::issue_receipt( absint($_POST['donor_id'] ?? 0), absint($_POST['year'] ?? 0), absint($_POST['donation_id'] ?? 0) );
        $this->donation_redirect( 'receipts', $r, 'issued' );
    }

    public function cancel_receipt() {
        check_admin_referer('tb_cancel_receipt');
        if ( ! current_user_can('administrator') ) wp_die('Keine Berechtigung');
        TB_Donations::cancel_receipt( absint($_POST['id'] ?? 0) );
        $this->donation_redirect( 'receipts', null, 'cancelled' );
    }

    /** Bestätigung anzeigen (druckbar / als PDF speicherbar). */
    public function view_receipt() {
        check_admin_referer('tb_view_receipt');
        if ( ! current_user_can('administrator') ) wp_die('Keine Berechtigung');
        $receipt = TB_Donations::get_receipt( absint($_GET['id'] ?? 0) );
        if ( ! $receipt ) wp_die('Bestätigung nicht gefunden.');
        nocache_headers();
        header('Content-Type: text/html; charset=utf-8');
        echo TB_Donations::render_receipt_html( $receipt );
        exit;
    }

    public function save_donation_settings() {
        check_admin_referer('tb_save_donation_settings');
        if ( ! current_user_can('administrator') ) wp_die('Keine Berechtigung');
        $keys_text = [ 'org_name','org_street','org_zip_city','org_email','org_web','receipt_name','receipt_zip_city','finanzamt','steuer_nr','bescheid_period','purpose','place' ];
        TB_Database::update_setting( 'donation_receipt_logo', ! empty($_POST['receipt_logo']) ? '1' : '0' );
        TB_Database::update_setting( 'donation_max_pauschale', (string) max( 1, TB_Donations::parse_amount( $_POST['max_pauschale'] ?? '960' ) ) );
        TB_Database::update_setting( 'donation_statute_ok', ! empty($_POST['statute_ok']) ? '1' : '0' );
        TB_Database::update_setting( 'donation_goods_extra', ! empty($_POST['goods_extra']) ? '1' : '0' );
        // Logo wird seit 2.49.0 zentral gepflegt (Verwaltung → Einstellungen → Verein) – hier nicht mehr überschreiben
        foreach ( $keys_text as $k ) TB_Database::update_setting( 'donation_' . $k, sanitize_text_field( wp_unslash($_POST[$k] ?? '') ) );
        $date = sanitize_text_field( $_POST['bescheid_date'] ?? '' );
        TB_Database::update_setting( 'donation_bescheid_date', preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ? $date : '' );
        TB_Database::update_setting( 'donation_bescheid_type', ( $_POST['bescheid_type'] ?? '' ) === 'freistellung' ? 'freistellung' : 'bescheinigung' );
        foreach ( [ 'text_bescheid','text_use','text_liability','text_validity','text_origin_business','text_origin_private','text_origin_unknown','text_docs' ] as $k ) {
            $val = sanitize_textarea_field( wp_unslash($_POST[$k] ?? '') );
            // Unveränderte Standardtexte nicht fest speichern, damit sie dem gewählten Bescheid-Typ folgen.
            if ( $k === 'text_bescheid' && in_array( $val, [ TB_Donations::default_bescheid_text('freistellung'), TB_Donations::default_bescheid_text('bescheinigung') ], true ) ) $val = '';
            // Unveränderte Standardtexte nicht fest speichern, damit künftige Textanpassungen greifen.
            $defaults_all = TB_Donations::defaults();
            if ( isset( $defaults_all[ $k ] ) && $k !== 'text_bescheid' && $val === $defaults_all[ $k ] ) $val = '';
            TB_Database::update_setting( 'donation_' . $k, $val );
        }
        $this->donation_redirect( 'settings' );
    }

    // ── Ehrenamtspauschale ────────────────────────────────────────────

    public function save_agreement() {
        check_admin_referer('tb_save_agreement');
        if ( ! current_user_can('administrator') ) wp_die('Keine Berechtigung');
        $this->donation_redirect( 'agreements', TB_Donations::save_agreement( wp_unslash($_POST) ) );
    }

    public function delete_agreement() {
        check_admin_referer('tb_delete_agreement');
        if ( ! current_user_can('administrator') ) wp_die('Keine Berechtigung');
        $r = TB_Donations::delete_agreement( absint($_POST['id'] ?? 0) );
        $this->donation_redirect( 'agreements', $r === true ? null : $r, 'deleted' );
    }

    public function record_waiver() {
        check_admin_referer('tb_record_waiver');
        if ( ! current_user_can('administrator') ) wp_die('Keine Berechtigung');
        $r = TB_Donations::record_waiver( absint($_POST['id'] ?? 0), sanitize_text_field($_POST['waiver_date'] ?? ''), wp_unslash($_POST['waiver_amount'] ?? ''), ! empty($_POST['liquid_ok']) );
        $this->donation_redirect( 'agreements', is_wp_error($r) ? $r : null );
    }

    public function withdraw_waiver() {
        check_admin_referer('tb_withdraw_waiver');
        if ( ! current_user_can('administrator') ) wp_die('Keine Berechtigung');
        $r = TB_Donations::withdraw_waiver( absint($_POST['id'] ?? 0) );
        $this->donation_redirect( 'agreements', $r === true ? null : $r );
    }

    /** Vereinbarung / Verzichtserklärung als druckbare Seite. */
    public function view_agreement() {
        check_admin_referer('tb_view_agreement');
        if ( ! current_user_can('administrator') ) wp_die('Keine Berechtigung');
        $a = TB_Donations::get_agreement( absint($_GET['id'] ?? 0) );
        if ( ! $a ) wp_die('Vereinbarung nicht gefunden.');
        nocache_headers();
        header('Content-Type: text/html; charset=utf-8');
        echo TB_Donations::render_agreement_html( $a, ( $_GET['part'] ?? '' ) === 'waiver' ? 'waiver' : 'agreement' );
        exit;
    }

    /** Muster-Vorschau mit den gespeicherten Einstellungen und Beispieldaten (nichts wird gespeichert). */
    public function preview_document() {
        check_admin_referer('tb_preview_document');
        if ( ! current_user_can('administrator') ) wp_die('Keine Berechtigung');
        $type = sanitize_key( $_GET['type'] ?? 'money' );
        nocache_headers();
        header('Content-Type: text/html; charset=utf-8');
        if ( $type === 'agreement' || $type === 'waiver_form' ) {
            echo TB_Donations::render_agreement_html( TB_Donations::preview_agreement(), $type === 'waiver_form' ? 'waiver' : 'agreement' );
        } else {
            echo TB_Donations::render_receipt_html( TB_Donations::preview_receipt( in_array( $type, [ 'money', 'waiver', 'goods', 'collective' ], true ) ? $type : 'money' ) );
        }
        exit;
    }

    // ── Module, Systemstatus ──────────────────────────────────────────

    public function page_modules() {
        if ( ! current_user_can('administrator') ) wp_die('Keine Berechtigung');
        include TB_PLUGIN_DIR . 'admin/views/modules.php';
    }

    public function save_helper_area() {
        check_admin_referer( 'tb_ha_settings' );
        if ( ! current_user_can( 'administrator' ) ) wp_die( 'Keine Berechtigung' );
        TB_Database::update_setting( 'helper_default_view', ( $_POST['helper_default_view'] ?? '' ) === 'normal' ? 'normal' : 'simple' );
        TB_Database::update_setting( 'helper_site_design', ! empty( $_POST['helper_site_design'] ) ? '1' : '0' );
        TB_Database::update_setting( 'helper_own_header', ! empty( $_POST['helper_own_header'] ) ? '1' : '0' );
        foreach ( array_keys( TB_Helper_Area::tasks() ) as $k ) { $mod = TB_Helper_Area::tasks()[ $k ]['module']; TB_Database::update_setting( TB_Modules::setting_key( $mod ), ! empty( $_POST[ 'module_' . $mod ] ) ? '1' : '0' ); }
        $err = null;
        if ( ! empty( $_POST['create_page'] ) || TB_Helper_Area::page_id() ) {
            $r = TB_Helper_Area::save_page( wp_unslash( $_POST['page_title'] ?? '' ), wp_unslash( $_POST['page_slug'] ?? '' ), wp_unslash( $_POST['page_template'] ?? 'default' ) );
            if ( is_wp_error( $r ) ) $err = $r->get_error_message();
        }
        wp_safe_redirect( add_query_arg( array_filter( [ 'page' => 'tennis-helper-area', 'updated' => $err ? null : 1, 'error' => $err ? rawurlencode( $err ) : null ] ), admin_url( 'admin.php' ) ) ); exit;
    }

    public function save_login_security() {
        check_admin_referer( 'tb_login_security' );
        if ( ! current_user_can( 'administrator' ) ) wp_die( 'Keine Berechtigung' );
        foreach ( [ 'login_captcha', 'login_limit', 'twofa_allow_app', 'twofa_allow_email' ] as $k ) TB_Database::update_setting( $k, ! empty( $_POST[ $k ] ) ? '1' : '0' );
        TB_Database::update_setting( 'login_limit_attempts', (string) max( 3, min( 20, absint( $_POST['login_limit_attempts'] ?? 5 ) ) ) );
        TB_Database::update_setting( 'login_limit_minutes', (string) max( 5, min( 1440, absint( $_POST['login_limit_minutes'] ?? 15 ) ) ) );
        TB_Database::update_setting( 'login_remember_days', (string) max( 1, min( 365, absint( $_POST['login_remember_days'] ?? 14 ) ) ) );
        $mode = sanitize_key( $_POST['twofa_mode'] ?? 'off' );
        TB_Database::update_setting( 'twofa_mode', isset( TB_Login_Security::MODES[ $mode ] ) ? $mode : 'off' );
        if ( empty( $_POST['twofa_allow_app'] ) && empty( $_POST['twofa_allow_email'] ) ) TB_Database::update_setting( 'twofa_allow_email', '1' );   // mindestens ein Verfahren
        TB_Audit::log( 'update', 'settings', 0, 'Anmeldung & Sicherheit', [ 'Zwei-Faktor' => TB_Login_Security::MODES[ TB_Login_Security::mode() ], 'Captcha' => TB_Database::get_setting( 'login_captcha' ) === '1' ? 'an' : 'aus', 'Fehlversuch-Bremse' => TB_Database::get_setting( 'login_limit' ) === '1' ? 'an' : 'aus', 'Angemeldet bleiben (Tage)' => TB_Login_Security::remember_days() ] );
        wp_safe_redirect( admin_url( 'admin.php?page=tennis-login-security&updated=1' ) ); exit;
    }

    public function save_modules() {
        check_admin_referer('tb_save_modules');
        if ( ! current_user_can('administrator') ) wp_die('Keine Berechtigung');
        TB_Modules::save( $_POST );
        wp_redirect( add_query_arg(['page'=>'tennis-modules','updated'=>1], admin_url('admin.php')) );
        exit;
    }

    public function page_status() {
        if ( ! current_user_can('administrator') ) wp_die('Keine Berechtigung');
        include TB_PLUGIN_DIR . 'admin/views/status.php';
    }

    public function status_testmail() {
        check_admin_referer('tb_status_testmail');
        if ( ! current_user_can('administrator') ) wp_die('Keine Berechtigung');
        $ok = TB_Status::send_test_mail( wp_get_current_user()->user_email );
        wp_redirect( add_query_arg(['page'=>'tennis-status', $ok ? 'mail_ok' : 'mail_failed' => 1], admin_url('admin.php')) );
        exit;
    }

    // ── Zählerstände ──────────────────────────────────────────────────

    private function meters_guard( $admin_only = false ) {
        if ( ! TB_Meters::active() ) wp_die('Das Modul Zählerstände ist ausgeschaltet.');
        if ( ! current_user_can('administrator') && ( $admin_only || ! TB_Roles::user_can('tb_manage_meters') ) ) wp_die('Keine Berechtigung');
    }

    private function meters_redirect( $tab, $result = null, array $extra = [] ) {
        $args = array_merge( [ 'page' => 'tennis-meters', 'tab' => $tab ], $extra );
        if ( is_wp_error( $result ) ) $args['error'] = urlencode( $result->get_error_message() ); else $args['saved'] = 1;
        wp_redirect( add_query_arg( $args, admin_url('admin.php') ) );
        exit;
    }

    public function page_meters() {
        $this->meters_guard();
        include TB_PLUGIN_DIR . 'admin/views/meters.php';
    }

    public function meter_add_reading() {
        check_admin_referer('tb_meter_add_reading');
        $this->meters_guard();
        $mid = absint($_POST['meter_id'] ?? 0);
        $res = TB_Meters::add_reading( $mid, wp_unslash($_POST), $_FILES['photo'] ?? null );
        // Aus dem Helfer-Bereich: zurück auf die Helfer-Seite (nur dorthin, nie auf fremde Adressen)
        if ( ! empty( $_POST['tb_ha'] ) && TB_Modules::enabled( 'ha_meters' ) && ( $back = TB_Helper_Area::return_url( [ 'tb_ha' => 'meters' ] ) ) ) {
            $args = is_wp_error( $res ) ? [ 'meter' => $mid, 'err' => $res->get_error_message(), 'v' => sanitize_text_field( wp_unslash( $_POST['value'] ?? '' ) ) ] + ( $res->get_error_code() === 'unusual' ? [ 'unusual' => 1 ] : [] ) : [ 'ok' => (int) $res ];
            wp_safe_redirect( add_query_arg( array_map( 'rawurlencode', $args ), $back ) ); exit;
        }
        $this->meters_redirect( 'capture', $res, [ 'meter' => $mid ] + ( is_wp_error( $res ) ? [ 'v' => rawurlencode( sanitize_text_field( wp_unslash( $_POST['value'] ?? '' ) ) ) ] + ( $res->get_error_code() === 'unusual' ? [ 'unusual' => 1 ] : [] ) : [] ) );
    }

    // ── Zählerstand vom Foto lesen (optional, KI) ─────────────────────

    private function ocr_ajax_guard() {
        if ( ! check_ajax_referer( 'tb_meter_ocr', 'nonce', false ) ) wp_send_json_error( [ 'message' => 'Sitzung abgelaufen – bitte die Seite neu laden.' ], 403 );
        if ( ! TB_Meters::active() || ( ! current_user_can('administrator') && ! TB_Roles::user_can('tb_manage_meters') ) ) wp_send_json_error( [ 'message' => 'Keine Berechtigung.' ], 403 );
        if ( ! TB_Meter_Reader::enabled() ) wp_send_json_error( [ 'message' => 'Die automatische Auslesung ist nicht eingeschaltet.' ] );
    }

    private function ocr_ajax_result( $res ) {
        if ( is_wp_error( $res ) ) wp_send_json_error( [ 'message' => $res->get_error_message() ] );
        wp_send_json_success( $res );
    }

    /** Auslesen eines soeben gewählten Fotos (nicht gespeichert; der Browser sendet eine verkleinerte Kopie). */
    public function meter_read_upload() {
        $this->ocr_ajax_guard();
        $f = $_FILES['photo'] ?? null;
        if ( ! $f || ( $f['error'] ?? 1 ) !== UPLOAD_ERR_OK || ! is_uploaded_file( $f['tmp_name'] ) ) wp_send_json_error( [ 'message' => 'Das Foto konnte nicht übertragen werden.' ] );
        if ( (int) $f['size'] > TB_Meter_Reader::MAX_UPLOAD ) wp_send_json_error( [ 'message' => 'Das Foto ist zu groß.' ] );
        $date = preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) ( $_POST['date'] ?? '' ) ) ? $_POST['date'] : null;
        $this->ocr_ajax_result( TB_Meter_Reader::read_file( $f['tmp_name'], TB_Meters::get_meter( absint( $_POST['meter_id'] ?? 0 ) ), $date ) );
    }

    /** Auslesen eines bereits hochgeladenen, noch nicht zugeordneten Fotos (Nacherfassung). */
    public function meter_read_media() {
        $this->ocr_ajax_guard();
        $mid = absint( $_POST['media_id'] ?? 0 );
        $pm  = TB_Meters::pending_media( [ $mid ] );
        if ( ! isset( $pm[ $mid ] ) ) wp_send_json_error( [ 'message' => 'Foto nicht verfügbar.' ] );
        $date = preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) ( $_POST['date'] ?? '' ) ) ? $_POST['date'] : null;
        $this->ocr_ajax_result( TB_Meter_Reader::read_file( TB_Media::path( $pm[ $mid ] ), TB_Meters::get_meter( absint( $_POST['meter_id'] ?? 0 ) ), $date ) );
    }

    public function meter_save_ocr() {
        check_admin_referer('tb_meter_save_ocr');
        $this->meters_guard( true );
        TB_Database::update_setting( 'meters_ocr_enabled', ! empty($_POST['ocr_enabled']) ? '1' : '0' );
        $prov = sanitize_key( wp_unslash( $_POST['ocr_provider'] ?? '' ) );
        TB_Database::update_setting( 'meters_ocr_provider', isset( TB_Meter_Reader::PROVIDERS[ $prov ] ) ? $prov : 'gemini' );
        $model = sanitize_text_field( wp_unslash( $_POST['ocr_model'] ?? '' ) );
        TB_Database::update_setting( 'meters_ocr_model', isset( TB_Meter_Reader::MODELS[ $model ] ) ? $model : 'claude-sonnet-5-5' );
        $gmodel = sanitize_text_field( wp_unslash( $_POST['ocr_gemini_model'] ?? '' ) );
        TB_Database::update_setting( 'meters_ocr_gemini_model', isset( TB_Meter_Reader::GEMINI_MODELS[ $gmodel ] ) || in_array( $gmodel, TB_Meter_Reader::gemini_available(), true ) ? $gmodel : TB_Meter_Reader::GEMINI_DEFAULT );
        $ou = trim( sanitize_text_field( wp_unslash( $_POST['ocr_openai_url'] ?? '' ) ) );
        TB_Database::update_setting( 'meters_ocr_openai_url', preg_match( '#^https?://[^\s]+$#i', $ou ) ? esc_url_raw( $ou ) : '' );
        $om = trim( sanitize_text_field( wp_unslash( $_POST['ocr_openai_model'] ?? '' ) ) );
        TB_Database::update_setting( 'meters_ocr_openai_model', preg_match( '/^[A-Za-z0-9._:\/\-]{1,100}$/', $om ) ? $om : '' );
        if ( ! empty( $_POST['ocr_openai_key_remove'] ) ) TB_Database::update_setting( 'meters_ocr_openai_key', '' );
        elseif ( trim( (string) ( $_POST['ocr_openai_key'] ?? '' ) ) !== '' ) TB_Database::update_setting( 'meters_ocr_openai_key', trim( sanitize_text_field( wp_unslash( $_POST['ocr_openai_key'] ) ) ) );
        TB_Database::update_setting( 'meters_ocr_daily_limit', (string) max( 1, min( 2000, absint( $_POST['ocr_limit'] ?? 100 ) ) ) );
        $err = null;
        $custom = strtolower( trim( sanitize_text_field( wp_unslash( $_POST['ocr_gemini_custom'] ?? '' ) ) ) );
        $custom = preg_replace( '#^models/#', '', $custom );
        if ( $custom === '' || TB_Meter_Reader::valid_model_id( $custom ) ) TB_Database::update_setting( 'meters_ocr_gemini_custom', $custom );
        else $err = new WP_Error( 'model', 'Die Modell-Bezeichnung hat ein ungültiges Format (z. B. gemini-2.5-flash).' );
        // Schlüssel je Anbieter: leer lassen = behalten
        foreach ( [ 'meters_ocr_api_key' => [ 'ocr_key', 'ocr_key_remove' ], 'meters_ocr_gemini_key' => [ 'ocr_gemini_key', 'ocr_gemini_key_remove' ] ] as $setting => $f ) {
            if ( ! empty( $_POST[ $f[1] ] ) ) {
                TB_Database::update_setting( $setting, '' );
            } elseif ( trim( (string) ( $_POST[ $f[0] ] ?? '' ) ) !== '' ) {
                $key = trim( wp_unslash( $_POST[ $f[0] ] ) );
                if ( ! preg_match( '/^[A-Za-z0-9._~+\/=\-]{20,400}$/', $key ) ) $err = new WP_Error( 'key', 'Ein API-Schlüssel hat ein ungültiges Format (erlaubt sind Buchstaben, Ziffern und . _ - ~ + / =, keine Leerzeichen). Bitte den Schlüssel vollständig und ohne Leerzeichen einfügen.' );
                else TB_Database::update_setting( $setting, $key );
            }
        }
        $this->meters_redirect( 'settings', $err );
    }

    /** Bei Google abfragen, welche Gemini-Modelle der Schlüssel nutzen darf. */
    public function meter_gemini_models() {
        check_admin_referer('tb_meter_gemini_models');
        $this->meters_guard( true );
        $r = TB_Meter_Reader::fetch_gemini_models();
        if ( ! is_wp_error( $r ) && ! $r ) $r = new WP_Error( 'none', 'Google hat für diesen Schlüssel keine passenden Modelle gemeldet.' );
        // Ist das eingestellte Modell nicht dabei, gleich das beste verfügbare übernehmen
        if ( ! is_wp_error( $r ) && TB_Meter_Reader::gemini_custom_model() === '' && ! in_array( TB_Meter_Reader::gemini_model(), $r, true ) && ! in_array( TB_Meter_Reader::gemini_model(), [ 'gemini-flash-latest', 'gemini-flash-lite-latest' ], true ) ) TB_Database::update_setting( 'meters_ocr_gemini_model', $r[0] );
        $this->meters_redirect( 'settings', is_wp_error( $r ) ? $r : null, is_wp_error( $r ) ? [] : [ 'models_ok' => count( $r ) ] );
    }

    public function meter_ocr_test() {
        check_admin_referer('tb_meter_ocr_test');
        $this->meters_guard( true );
        $r = TB_Meter_Reader::test_connection();
        $this->meters_redirect( 'settings', is_wp_error( $r ) ? $r : null, is_wp_error( $r ) ? [] : [ 'ocr_ok' => 1 ] );
    }

    /** Vorhandene Zählerfotos stapelweise verkleinern (nur Administratoren). */
    public function meter_shrink_photos() {
        if ( ! check_ajax_referer( 'tb_meter_shrink', 'nonce', false ) ) wp_send_json_error( [ 'message' => 'Sitzung abgelaufen – bitte die Seite neu laden.' ], 403 );
        if ( ! TB_Meters::active() || ! current_user_can('administrator') ) wp_send_json_error( [ 'message' => 'Keine Berechtigung.' ], 403 );
        if ( TB_Media::level() === 'standard' ) wp_send_json_error( [ 'message' => 'Bitte zuerst eine sparsamere Fotogröße wählen und speichern.' ] );
        if ( function_exists( 'set_time_limit' ) ) @set_time_limit( 60 );
        $r = TB_Media::shrink_existing( 'meter_reading', 15 );
        if ( $r['changed'] || $r['repaired'] ) TB_Audit::log( 'update', 'meter', 0, 'Fotos verkleinert', [ 'Anzahl' => $r['changed'], 'Gespart (KB)' => (int) round( $r['saved_bytes'] / 1024 ), 'Aufnahmedatum wiederhergestellt' => $r['repaired'] ] );
        wp_send_json_success( $r );
    }

    /** Einzel-Upload eines Fotos per Ajax (die Seite lädt viele Fotos nacheinander hoch, mit Fortschrittsanzeige). */
    public function meter_backfill_file() {
        if ( ! check_ajax_referer( 'tb_meter_backfill_ajax', 'nonce', false ) ) wp_send_json_error( [ 'message' => 'Sitzung abgelaufen – bitte die Seite neu laden.' ], 403 );
        if ( ! TB_Meters::active() || ( ! current_user_can('administrator') && ! TB_Roles::user_can('tb_manage_meters') ) ) wp_send_json_error( [ 'message' => 'Keine Berechtigung.' ], 403 );
        if ( empty( $_FILES['photo'] ) ) wp_send_json_error( [ 'message' => 'Es wurde keine Datei übertragen (evtl. zu groß für den Server).' ] );
        $lm = isset( $_POST['lm'] ) && ctype_digit( (string) $_POST['lm'] ) ? (int) ( $_POST['lm'] / 1000 ) : null;
        $r  = TB_Meters::accept_backfill_upload( $_FILES['photo'], $lm );
        if ( is_wp_error( $r ) ) wp_send_json_error( [ 'message' => $r->get_error_message() ] );
        wp_send_json_success( [ 'id' => (int) $r ] );
    }

    /** Schritt 1 der nachträglichen Erfassung (ohne JavaScript): mehrere Fotos in einem Formular hochladen (Aufnahmedatum wird aus den Foto-Daten gelesen). */
    public function meter_backfill_upload() {
        check_admin_referer('tb_meter_backfill_upload');
        $this->meters_guard();
        $mid = absint($_POST['meter_id'] ?? 0);
        if ( empty($_FILES['photos']['name'][0]) ) {
            $too_big = ! empty($_SERVER['CONTENT_LENGTH']) && (int) $_SERVER['CONTENT_LENGTH'] > 0 && empty($_POST);
            $this->meters_redirect( 'backfill', new WP_Error( 'up', $too_big ? 'Die Fotos sind insgesamt zu groß für den Server. Bitte weniger Fotos auf einmal hochladen.' : 'Bitte mindestens ein Foto auswählen.' ), [ 'meter' => $mid ] );
        }
        $lm = array_map( 'trim', explode( ',', (string) ( $_POST['lm'] ?? '' ) ) );
        $ids = []; $errs = [];
        foreach ( array_slice( array_keys( $_FILES['photos']['name'] ), 0, 25 ) as $i => $k ) {
            $file = [ 'name' => $_FILES['photos']['name'][$k], 'type' => $_FILES['photos']['type'][$k], 'tmp_name' => $_FILES['photos']['tmp_name'][$k], 'error' => $_FILES['photos']['error'][$k], 'size' => $_FILES['photos']['size'][$k] ];
            $fb = isset($lm[$i]) && ctype_digit($lm[$i]) ? (int) ( $lm[$i] / 1000 ) : null;
            $r = TB_Media::save_upload( $file, 'meter_reading', 0, $fb );
            if ( is_wp_error($r) ) $errs[] = $file['name'] . ': ' . $r->get_error_message(); elseif ( $r ) $ids[] = $r;
        }
        $extra = [ 'meter' => $mid, 'batch' => implode( ',', $ids ) ];
        $this->meters_redirect( 'backfill', $errs ? new WP_Error( 'up', implode( ' | ', $errs ) ) : ( $ids ? null : new WP_Error( 'up', 'Es wurde kein Foto gespeichert.' ) ), $extra );
    }

    /** Schritt 2: je Foto Datum und Zählerstand bestätigen und als Ablesungen speichern. */
    public function meter_backfill_save() {
        check_admin_referer('tb_meter_backfill_save');
        $this->meters_guard();
        $mid  = absint($_POST['meter_id'] ?? 0);
        $rows = [];
        foreach ( (array) ( $_POST['rows'] ?? [] ) as $media_id => $r ) {
            $r = wp_unslash( (array) $r );
            $rows[ absint($media_id) ] = [ 'date' => sanitize_text_field( $r['date'] ?? '' ), 'value' => sanitize_text_field( $r['value'] ?? '' ), 'note' => sanitize_text_field( $r['note'] ?? '' ), 'discard' => ! empty( $r['discard'] ), 'attach' => absint( $r['attach'] ?? 0 ) ];
        }
        $res = TB_Meters::backfill_save( $mid, $rows );
        $extra = [ 'meter' => $mid, 'batch' => implode( ',', $res['pending'] ), 'done' => $res['saved'] ];
        $err = $res['errors'] ? new WP_Error( 'bf', 'Nicht gespeichert (bitte korrigieren): ' . implode( ' | ', array_map( fn( $id, $m ) => '#' . $id . ': ' . $m, array_keys( $res['errors'] ), $res['errors'] ) ) ) : null;
        $this->meters_redirect( $res['pending'] ? 'backfill' : 'history', $err, $extra );
    }

    /** Foto zu einer bestehenden Ablesung nachreichen (oder – nur Administratoren – ersetzen). */
    public function meter_attach_photo() {
        check_admin_referer('tb_meter_attach_photo');
        $this->meters_guard();
        $rid = absint($_POST['id'] ?? 0);
        $r   = TB_Meters::get_reading( $rid );
        $fb  = isset($_POST['photo_lm']) && ctype_digit((string) $_POST['photo_lm']) ? (int) ( $_POST['photo_lm'] / 1000 ) : null;
        $res = TB_Meters::attach_photo( $rid, $_FILES['photo'] ?? null, $fb );
        $this->meters_redirect( 'history', $res === true ? null : $res, [ 'meter' => $r ? $r->meter_id : 0 ] );
    }

    public function meter_remove_photo() {
        check_admin_referer('tb_meter_remove_photo');
        $this->meters_guard( true );
        $r = TB_Meters::get_reading( absint($_POST['id'] ?? 0) );
        TB_Meters::remove_photo( absint($_POST['id'] ?? 0) );
        $this->meters_redirect( 'history', null, [ 'meter' => $r ? $r->meter_id : 0 ] );
    }

    public function meter_update_reading() {
        check_admin_referer('tb_meter_update_reading');
        $this->meters_guard( true );
        $r = TB_Meters::get_reading( absint($_POST['id'] ?? 0) );
        $res = TB_Meters::update_reading( absint($_POST['id'] ?? 0), wp_unslash($_POST) );
        $this->meters_redirect( 'history', $res === true ? null : $res, [ 'meter' => $r ? $r->meter_id : 0 ] );
    }

    public function meter_delete_reading() {
        check_admin_referer('tb_meter_delete_reading');
        $this->meters_guard( true );
        $r = TB_Meters::get_reading( absint($_POST['id'] ?? 0) );
        TB_Meters::delete_reading( absint($_POST['id'] ?? 0) );
        $this->meters_redirect( 'history', null, [ 'meter' => $r ? $r->meter_id : 0 ] );
    }

    public function meter_save() {
        check_admin_referer('tb_meter_save');
        $this->meters_guard( true );
        $res = TB_Meters::save_meter( wp_unslash($_POST) );
        $this->meters_redirect( 'meters', is_wp_error($res) ? $res : null );
    }

    public function meter_delete() {
        check_admin_referer('tb_meter_delete');
        $this->meters_guard( true );
        $res = TB_Meters::delete_meter( absint($_POST['id'] ?? 0) );
        $this->meters_redirect( 'meters', $res === true ? null : $res );
    }

    public function meter_token() {
        check_admin_referer('tb_meter_token');
        $this->meters_guard( true );
        TB_Meters::set_token( absint($_POST['id'] ?? 0), ( $_POST['mode'] ?? '' ) === 'generate' );
        $this->meters_redirect( 'meters', null, [ 'edit' => absint($_POST['id'] ?? 0) ] );
    }

    public function meter_save_settings() {
        check_admin_referer('tb_meter_save_settings');
        $this->meters_guard( true );
        $size = sanitize_key( wp_unslash( $_POST['photo_size'] ?? '' ) );
        TB_Database::update_setting( 'media_photo_size', isset( TB_Media::LEVELS[ $size ] ) ? $size : 'standard' );
        TB_Database::update_setting( 'meters_photo_purge_enabled', ! empty($_POST['purge_enabled']) ? '1' : '0' );
        TB_Database::update_setting( 'meters_photo_purge_years', (string) max( 1, min( 20, absint($_POST['purge_years'] ?? 3) ) ) );
        TB_Database::update_setting( 'meters_reminder_enabled', ! empty($_POST['reminder_enabled']) ? '1' : '0' );
        TB_Database::update_setting( 'meters_reminder_day', (string) max( 1, min( 28, absint($_POST['reminder_day'] ?? 1) ) ) );
        $mails = []; foreach ( preg_split( '/[,;\s]+/', (string) wp_unslash($_POST['reminder_emails'] ?? '') ) as $e ) { $e = sanitize_email($e); if ( $e && is_email($e) ) $mails[] = $e; }
        TB_Database::update_setting( 'meters_reminder_emails', implode( ',', array_unique( $mails ) ) );
        $this->meters_redirect( 'settings' );
    }

    public function meter_csv() {
        check_admin_referer('tb_meter_csv');
        $this->meters_guard();
        [ $csv ] = TB_Meters::csv( absint($_GET['meter'] ?? 0) );
        nocache_headers();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="zaehlerstaende-' . date('Ymd') . '.csv"');
        echo "\xEF\xBB\xBF" . $csv;
        exit;
    }

    public function meter_zip() {
        check_admin_referer('tb_meter_zip');
        $this->meters_guard( true );
        $d = fn( $k ) => preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) ( $_GET[$k] ?? '' ) ) ? $_GET[$k] : '';
        $path = TB_Meters::photo_zip( absint($_GET['meter'] ?? 0), $d('from'), $d('to') );
        if ( is_wp_error( $path ) ) $this->meters_redirect( 'settings', $path );
        nocache_headers();
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="zaehlerstaende-fotos-' . date('Ymd') . '.zip"');
        header('Content-Length: ' . filesize( $path ));
        readfile( $path );
        @unlink( $path );
        exit;
    }

    // ── Buchungs-Erinnerung & Warteliste ──────────────────────────────

    public function page_booking_extras() {
        if ( ! current_user_can('administrator') ) wp_die('Keine Berechtigung');
        include TB_PLUGIN_DIR . 'admin/views/booking-extras.php';
    }

    public function save_booking_extras() {
        check_admin_referer('tb_save_booking_extras');
        if ( ! current_user_can('administrator') ) wp_die('Keine Berechtigung');
        foreach ( [ 'reminder_enabled', 'reminder_include_recurring', 'waitlist_enabled' ] as $k ) TB_Database::update_setting( $k, ! empty($_POST[$k]) ? '1' : '0' );
        TB_Database::update_setting( 'reminder_hours', (string) max( 1, min( 168, absint($_POST['reminder_hours'] ?? 24) ) ) );
        TB_Database::update_setting( 'waitlist_hold_hours', (string) max( 1, min( 48, absint($_POST['waitlist_hold_hours'] ?? 3) ) ) );
        TB_Database::update_setting( 'waitlist_max_per_email', (string) max( 1, min( 20, absint($_POST['waitlist_max_per_email'] ?? 5) ) ) );
        $url = esc_url_raw( wp_unslash($_POST['waitlist_booking_url'] ?? '') );
        TB_Database::update_setting( 'waitlist_booking_url', $url );
        wp_redirect( add_query_arg(['page'=>'tennis-booking-extras','updated'=>1], admin_url('admin.php')) );
        exit;
    }

    public function remove_waitlist_entry() {
        check_admin_referer('tb_remove_waitlist_entry');
        if ( ! current_user_can('administrator') ) wp_die('Keine Berechtigung');
        TB_Waitlist::remove( absint($_POST['id'] ?? 0) );
        wp_redirect( add_query_arg(['page'=>'tennis-booking-extras','removed'=>1], admin_url('admin.php')) );
        exit;
    }

    public function run_waitlist() {
        check_admin_referer('tb_run_waitlist');
        if ( ! current_user_can('administrator') ) wp_die('Keine Berechtigung');
        $n = TB_Waitlist::process();
        wp_redirect( add_query_arg(['page'=>'tennis-booking-extras','checked'=>$n], admin_url('admin.php')) );
        exit;
    }

    // ── Mitgliederbereich ─────────────────────────────────────────────

    public function page_portal() {
        if ( ! current_user_can('administrator') ) wp_die('Keine Berechtigung');
        include TB_PLUGIN_DIR . 'admin/views/portal.php';
    }

    public function page_requests() {
        if ( ! TB_Portal::active() ) wp_die( 'Der Mitgliederbereich ist ausgeschaltet.' );
        if ( ! current_user_can('administrator') && ! TB_Roles::user_can('tb_manage_members') && ! TB_Roles::user_can('tb_manage_work_hours') ) wp_die('Keine Berechtigung');
        include TB_PLUGIN_DIR . 'admin/views/requests.php';
    }

    public function save_portal_settings() {
        check_admin_referer('tb_save_portal_settings');
        if ( ! current_user_can('administrator') ) wp_die('Keine Berechtigung');
        foreach ( [ 'portal_enabled', 'portal_selfdata_enabled', 'portal_bank_enabled', 'portal_workhours_enabled' ] as $k ) {
            TB_Database::update_setting( $k, ! empty($_POST[$k]) ? '1' : '0' );
        }
        TB_Database::update_setting( 'portal_workhours_max', (string) max( 0.25, min( 24, TB_Donations::parse_amount( $_POST['portal_workhours_max'] ?? '12' ) ) ) );
        $mails = [];
        foreach ( preg_split( '/[,;\s]+/', (string) wp_unslash($_POST['portal_notify_emails'] ?? '') ) as $e ) { $e = sanitize_email( $e ); if ( $e && is_email($e) ) $mails[] = $e; }
        TB_Database::update_setting( 'portal_notify_emails', implode( ',', array_unique( $mails ) ) );
        wp_redirect( add_query_arg(['page'=>'tennis-portal','updated'=>1], admin_url('admin.php')) );
        exit;
    }

    public function create_portal_page() {
        check_admin_referer('tb_create_portal_page');
        if ( ! current_user_can('administrator') ) wp_die('Keine Berechtigung');
        $id = wp_insert_post( [ 'post_title' => 'Mitgliederbereich', 'post_type' => 'page', 'post_status' => 'draft', 'post_content' => '[club_portal]' ] );
        wp_redirect( add_query_arg( ['page'=>'tennis-portal', 'page_created'=> is_wp_error($id) ? 0 : (int) $id ], admin_url('admin.php')) );
        exit;
    }

    /** Antrag eines Mitglieds genehmigen oder ablehnen. */
    public function decide_request() {
        check_admin_referer('tb_decide_request');
        if ( ! TB_Portal::active() ) wp_die('Der Mitgliederbereich ist ausgeschaltet.');
        $r = TB_Portal::get_request( absint($_POST['id'] ?? 0) );
        if ( ! $r || ! TB_Portal::user_can_handle( $r ) ) wp_die('Keine Berechtigung');
        $res = ( $_POST['decision'] ?? '' ) === 'approve'
            ? TB_Portal::approve( $r->id, get_current_user_id() )
            : TB_Portal::reject( $r->id, get_current_user_id(), wp_unslash($_POST['note'] ?? '') );
        $args = ['page'=>'tennis-requests'];
        if ( is_wp_error($res) ) $args['error'] = urlencode( $res->get_error_message() ); else $args['done'] = ( $_POST['decision'] ?? '' ) === 'approve' ? 'approved' : 'rejected';
        wp_redirect( add_query_arg( $args, admin_url('admin.php') ) );
        exit;
    }

    public function page_donations() {
        if ( ! current_user_can('administrator') ) wp_die('Keine Berechtigung');
        include TB_PLUGIN_DIR . 'admin/views/donations.php';
    }

    public function save_exit_settings() {
        check_admin_referer('tb_save_exit_settings');
        if ( ! current_user_can('administrator') ) wp_die('Keine Berechtigung');

        $month = absint($_POST['deadline_month'] ?? 11);
        $day   = absint($_POST['deadline_day'] ?? 30);
        $value = ( ! empty($_POST['no_deadline']) || $month < 1 || $month > 12 || $day < 1 || $day > 31 )
               ? '' : sprintf('%02d-%02d', $month, $day);
        TB_Database::update_setting( 'exit_notice_deadline', $value );
        wp_redirect( add_query_arg(['page'=>'tennis-member-settings','updated'=>1], admin_url('admin.php')) );
        exit;
    }

    public function save_age_bracket() {
        check_admin_referer('tb_save_age_bracket');
        if ( ! current_user_can('administrator') ) wp_die('Keine Berechtigung');

        $result = TB_Members::save_age_bracket( $_POST );
        if ( is_wp_error($result) ) {
            wp_redirect( add_query_arg(['page'=>'tennis-member-settings','error'=>urlencode($result->get_error_message())], admin_url('admin.php')) );
            exit;
        }
        wp_redirect( add_query_arg(['page'=>'tennis-member-settings','updated'=>1], admin_url('admin.php')) );
        exit;
    }

    public function delete_age_bracket() {
        check_admin_referer('tb_delete_age_bracket');
        if ( ! current_user_can('administrator') ) wp_die('Keine Berechtigung');

        TB_Members::delete_age_bracket( absint($_POST['id'] ?? 0) );
        wp_redirect( add_query_arg(['page'=>'tennis-member-settings','deleted'=>1], admin_url('admin.php')) );
        exit;
    }

    /**
     * Ordentlicher Austritt – im Gegensatz zum bisherigen reinen
     * "Löschen"-Button (das nur still den Status umstellte) wird hier
     * bewusst nach Datum und Grund gefragt, damit der
     * Austrittsgründe-Bericht tatsächlich Daten bekommt.
     */
    public function exit_member() {
        check_admin_referer('tb_exit_member');
        if ( ! TB_Roles::user_can('tb_manage_members') ) wp_die('Keine Berechtigung');

        $id = absint($_POST['member_id'] ?? 0);

        // Kategorie-Einschränkung auch hier durchsetzen (siehe save_member).
        $allowed_cats = TB_Roles::get_helper_member_categories();
        if ( ! empty($allowed_cats) ) {
            $existing = TB_Members::get( $id );
            if ( ! $existing || ! in_array( (int) $existing->category_id, $allowed_cats, true ) ) {
                wp_die('Keine Berechtigung – dieses Mitglied gehört nicht zu den dir zugewiesenen Kategorien.');
            }
        }

        if ( ( $_POST['exit_mode'] ?? 'now' ) === 'planned' ) {
            // Kündigung vormerken: Austritt zum Jahresende (bzw. angegebenem Termin).
            TB_Members::schedule_exit(
                $id,
                sanitize_text_field($_POST['cancellation_date'] ?? ''),
                sanitize_text_field($_POST['planned_exit_date'] ?? ''),
                $_POST['exit_reason'] ?? ''
            );
        } else {
            TB_Members::exit_member(
                $id,
                sanitize_text_field($_POST['exit_date'] ?? ''),
                $_POST['exit_reason'] ?? ''
            );
        }
        wp_redirect( add_query_arg(['page'=>'tennis-members','exited'=>1], admin_url('admin.php')) );
        exit;
    }

    /**
     * Führt die tägliche Prüfung manuell einmal aus (z.B. zum Testen einer
     * neu angelegten Regel, ohne bis zum nächsten Cron-Lauf zu warten).
     */
    public function test_reminder_run() {
        check_admin_referer('tb_test_reminder_run');
        if ( ! current_user_can('administrator') ) wp_die('Keine Berechtigung');

        TB_Reminders::run_daily_check();
        wp_redirect( add_query_arg(['page'=>'tennis-reminders','tested'=>1], admin_url('admin.php')) );
        exit;
    }

    /**
     * Löscht ausgewählte Einträge aus dem Beitritts-Antrags-Archiv.
     * Betrifft NUR die archivierten Rohdaten-Snapshots, nicht die
     * eigentlichen Mitgliedsdatensätze.
     */
    public function archive_bulk_delete() {
        check_admin_referer('tb_archive_bulk');
        if ( ! current_user_can('manage_options') ) wp_die('Keine Berechtigung');

        global $wpdb;
        $ids = array_map('absint', (array)($_POST['submission_ids'] ?? []));
        $ids = array_filter($ids);

        if ( ! empty($ids) ) {
            $placeholders = implode(',', array_fill(0, count($ids), '%d'));
            $wpdb->query( $wpdb->prepare(
                "DELETE FROM {$wpdb->prefix}tb_join_submissions WHERE id IN ($placeholders)",
                $ids
            ) );
        }

        wp_redirect(add_query_arg([
            'page' => 'tennis-join-archive',
            'updated' => 1,
            'msg' => urlencode( sprintf('%d Archiveinträge gelöscht.', count($ids)) ),
        ], admin_url('admin.php')));
        exit;
    }

    /**
     * Führt eine vom Admin im Merge-Assistenten zusammengestellte Auswahl
     * zu einem einzigen Mitgliedsdatensatz zusammen.
     */
    public function merge_members() {
        check_admin_referer('tb_merge_members');
        if ( ! current_user_can('manage_options') ) wp_die('Keine Berechtigung');

        $keep_id      = absint($_POST['keep_id'] ?? 0);
        $field_choice = (array)($_POST['field_choice'] ?? []); // field => member_id (welcher Datensatz gewählt wurde)
        $field_values = (array)($_POST['field_values'] ?? []); // field => tatsächlicher Wert (vom JS befüllt)

        // Alle an der Zusammenführung beteiligten IDs kommen jetzt explizit
        // aus einem eigenen hidden field (all_member_ids), nicht mehr indirekt
        // aus den Feld-Auswahlen. Grund: Sind alle Felder zwischen den
        // Datensätzen identisch (typischer Dubletten-Fall!), zeigt die
        // Standardauswahl für jedes Feld automatisch Datensatz 1 – der zweite
        // Datensatz taucht dann in $field_choice nie auf und wurde bisher
        // fälschlich als "nicht Teil der Auswahl" behandelt, was zum Fehler
        // "Ungültige Auswahl" führte, obwohl klar zwei Datensätze gewählt waren.
        $all_ids = array_map( 'absint', explode( ',', (string) ($_POST['all_member_ids'] ?? '') ) );
        $all_ids = array_unique( array_filter( $all_ids ) );
        $remove_ids = array_diff( $all_ids, [ $keep_id ] );

        if ( ! $keep_id || empty($remove_ids) ) {
            wp_redirect(add_query_arg(['page'=>'tennis-duplicates','error'=>urlencode('Ungültige Auswahl für die Zusammenführung.')], admin_url('admin.php')));
            exit;
        }

        // Werte sanitisieren (Freitextfelder), bevor sie übernommen werden
        $clean_values = [];
        foreach ( $field_values as $field => $value ) {
            $clean_values[ sanitize_key($field) ] = sanitize_text_field( wp_unslash($value) );
        }

        $result = TB_Members::merge_members( $keep_id, $remove_ids, $clean_values );

        if ( is_wp_error($result) ) {
            wp_redirect(add_query_arg(['page'=>'tennis-duplicates','error'=>urlencode($result->get_error_message())], admin_url('admin.php')));
            exit;
        }

        wp_redirect(add_query_arg([
            'page' => 'tennis-members',
            'updated' => 1,
            'msg' => urlencode( sprintf('Zusammenführung abgeschlossen: %d Datensatz/Datensätze entfernt, Daten auf #%d übertragen.', count($remove_ids), $keep_id) ),
        ], admin_url('admin.php')));
        exit;
    }

    /**
     * Markiert eine Gruppe dauerhaft als "keine Dubletten" (z.B. Vater/Sohn
     * mit identischem Namen). Wird danach von der automatischen Erkennung
     * nicht mehr vorgeschlagen.
     */
    public function ignore_duplicate() {
        check_admin_referer('tb_ignore_duplicate');
        if ( ! current_user_can('manage_options') ) wp_die('Keine Berechtigung');

        $ids_raw = sanitize_text_field( $_POST['member_ids'] ?? '' );
        $ids     = array_filter( array_map('absint', explode(',', $ids_raw)) );
        $note    = sanitize_text_field( $_POST['note'] ?? '' );

        if ( count($ids) >= 2 ) {
            TB_Members::ignore_duplicate_group( $ids, $note );
        }

        wp_redirect(add_query_arg([
            'page' => 'tennis-duplicates',
            'updated' => 1,
            'msg' => urlencode('Gruppe als "keine Dublette" markiert.'),
        ], admin_url('admin.php')));
        exit;
    }

    /**
     * Entfernt eine "keine Dubletten"-Markierung wieder.
     */
    public function export_custom_report() {
        check_admin_referer('tb_export');
        if ( ! current_user_can('manage_options') ) wp_die('Keine Berechtigung');

        $available_fields = [
            'member_number' => 'Mitgliedsnummer', 'first_name' => 'Vorname', 'last_name' => 'Nachname',
            'email' => 'E-Mail', 'phone' => 'Telefon', 'gender' => 'Geschlecht', 'birthdate' => 'Geburtsdatum',
            'street' => 'Straße', 'zip' => 'PLZ', 'city' => 'Ort', 'category_name' => 'Kategorie',
            'group_name' => 'Gruppe', 'status' => 'Status', 'membership_type' => 'Mitgliedschaftsart',
            'entry_date' => 'Eintrittsdatum', 'exit_date' => 'Austrittsdatum',
            'is_dual_membership' => 'Zweitmitgliedschaft', 'paid_via_name' => 'Bezahlt über', 'notes' => 'Notizen',
        ];
        $selected_fields = array_values( array_intersect( (array)($_GET['fields'] ?? []), array_keys($available_fields) ) );
        if ( empty($selected_fields) ) $selected_fields = ['first_name','last_name'];

        $members = TB_Members::get_list([
            'status'      => sanitize_text_field($_GET['status'] ?? 'active'),
            'category_id' => absint($_GET['cat'] ?? 0) ?: null,
            'field'       => sanitize_text_field($_GET['field'] ?? ''),
            'op'          => sanitize_text_field($_GET['op'] ?? ''),
            'value'       => sanitize_text_field($_GET['value'] ?? ''),
            'limit'       => 9999,
        ]);

        $rows = [];
        $rows[] = array_map( fn($f) => $available_fields[$f], $selected_fields );
        foreach ( $members as $m ) {
            $row = [];
            foreach ( $selected_fields as $f ) {
                $val = $m->$f ?? '';
                if ( $f === 'is_dual_membership' ) $val = $val ? 'Ja' : 'Nein';
                $row[] = $val;
            }
            $rows[] = $row;
        }

        TB_Export::send_csv( $rows, 'mitgliederbericht-' . date('Y-m-d') . '.csv' );
    }

    public function resend_join_confirmation() {
        check_admin_referer('tb_resend_join_confirmation');
        if ( ! current_user_can('manage_options') ) wp_die('Keine Berechtigung');

        global $wpdb;
        $member_id = absint($_GET['member_id'] ?? 0);
        $ref       = wp_get_referer() ?: admin_url('admin.php?page=tennis-join-archive');
        $notice    = '';

        $member = $member_id ? $wpdb->get_row( $wpdb->prepare(
            "SELECT id, status, member_number FROM {$wpdb->prefix}tb_members WHERE id = %d", $member_id
        ) ) : null;

        if ( ! $member ) {
            $notice = 'error:Zugehöriges Mitglied wurde nicht gefunden (evtl. gelöscht).';
        } elseif ( $member->status === 'pending_approval' ) {
            $result = TB_JoinForm::resend_approval_request( $member_id );
            $notice = is_wp_error($result) ? 'error:' . $result->get_error_message() : 'success:Freigabe-Anfrage wurde erneut an den Freigeber gesendet.';
        } else {
            TB_JoinForm::send_welcome_email( $member_id, $member->member_number );
            $notice = 'success:Willkommensmail wurde erneut an das Mitglied gesendet.';
        }

        wp_redirect( add_query_arg( 'tb_resend_notice', urlencode($notice), $ref ) );
        exit;
    }

    public function unignore_duplicate() {
        check_admin_referer('tb_unignore_duplicate');
        if ( ! current_user_can('manage_options') ) wp_die('Keine Berechtigung');

        $ignore_id = absint( $_POST['ignore_id'] ?? 0 );
        if ( $ignore_id ) {
            TB_Members::unignore_duplicate_group( $ignore_id );
        }

        wp_redirect(add_query_arg([
            'page' => 'tennis-duplicates',
            'updated' => 1,
            'msg' => urlencode('Markierung zurückgesetzt.'),
        ], admin_url('admin.php')));
        exit;
    }

    // ── Admin-Notices ─────────────────────────────────────────────

    public function admin_notices() {
        $screen = get_current_screen();
        if ( ! $screen || strpos($screen->id, 'tennis') === false ) return;

        $notices = [
            'updated'  => ['success', 'Gespeichert!'],
            'deleted'  => ['success', 'Gelöscht!'],
            'added'    => ['success', 'Hinzugefügt!'],
            'cancelled'=> ['success', 'Storniert!'],
        ];
        foreach ($notices as $key => [$type, $msg]) {
            if ( isset($_GET[$key]) ) {
                printf('<div class="notice notice-%s is-dismissible"><p>%s</p></div>', $type, esc_html(__($msg,'club-manager')));
            }
        }
        if ( isset($_GET['msg']) ) {
            printf('<div class="notice notice-success is-dismissible"><p>%s</p></div>',
                esc_html(urldecode($_GET['msg'])));
        }
        if ( isset($_GET['imported']) ) {
            printf('<div class="notice notice-success is-dismissible"><p>%d importiert, %d übersprungen.</p></div>',
                absint($_GET['imported']), absint($_GET['skipped']??0));
        }
        if ( isset($_GET['created']) ) {
            printf('<div class="notice notice-success is-dismissible"><p>%d Buchungen erstellt.</p></div>', absint($_GET['created']));
        }
        if ( isset($_GET['error']) ) {
            printf('<div class="notice notice-error is-dismissible"><p>%s</p></div>', esc_html(urldecode($_GET['error'])));
        }
    }
}
