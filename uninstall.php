<?php
if ( ! defined('WP_UNINSTALL_PLUGIN') ) exit;

global $wpdb;

// Sicherheitsnetz: Daten nur löschen, wenn der Administrator es ausdrücklich eingeschaltet hat (Standard: aus).
$tb_del = $wpdb->get_var( "SELECT setting_value FROM {$wpdb->prefix}tb_settings WHERE setting_key = 'delete_data_on_uninstall'" );
if ( $tb_del !== '1' ) { foreach ( [ 'tb_cleanup_cron', 'tb_reminder_cron', 'tb_events_queue' ] as $h ) wp_clear_scheduled_hook( $h ); return; }
$tables = [
    'tb_bookings', 'tb_courts', 'tb_court_types', 'tb_blocked_slots', 'tb_recurring',
    'tb_members', 'tb_member_categories', 'tb_member_groups',
    'tb_fee_records', 'tb_work_hours', 'tb_work_requirements',
    'tb_member_notes', 'tb_reports', 'tb_member_reasons',
    'tb_join_submissions',
    'tb_duplicate_ignores',
    'tb_settings',
    'tb_inventory_items', 'tb_inventory_events', 'tb_inventory_loans', 'tb_defects', 'tb_defect_notes', 'tb_shift_plans', 'tb_shift_slots', 'tb_shift_signups', 'tb_events', 'tb_event_part', 'tb_event_items', 'tb_event_bring', 'tb_budget_items', 'tb_budget_links', 'tb_tasks', 'tb_payouts', 'tb_tab_items', 'tb_tab_invoices', 'tb_tab_entries', 'tb_tab_pins', 'tb_minutes', 'tb_minutes_items', 'tb_minutes_versions', 'tb_documents', 'tb_document_versions', 'tb_inbox',
];
foreach ( $tables as $t ) {
    $wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}{$t}");
}
delete_option('tb_db_version');
delete_option('tb_booking_page_id');
remove_role('tb_member');
remove_role('tb_helper');
wp_clear_scheduled_hook('tb_cleanup_cron');
// Clear any cached/transient data
global $wpdb;
$wpdb->query("DELETE FROM {$wpdb->prefix}options WHERE option_name LIKE '_transient_tb_%'");
$wpdb->query("DELETE FROM {$wpdb->prefix}options WHERE option_name LIKE '_transient_timeout_tb_%'");
delete_option('tb_pwa_icons_generated');
