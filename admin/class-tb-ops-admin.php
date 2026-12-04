<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Backend für die Module Mängelmeldung und Inventarliste: Seiten und admin-post-Handler.
 * Jeder Handler prüft zuerst, ob das Modul eingeschaltet ist und ob der Nutzer berechtigt ist.
 * Löschen und Einstellungen sind Administratoren vorbehalten.
 */
class TB_Ops_Admin {

    public function __construct() {
        foreach ( [
            'tb_defect_create', 'tb_defect_update', 'tb_defect_photo', 'tb_defect_photo_delete', 'tb_defect_delete', 'tb_defects_settings', 'tb_defects_qr',
            'tb_inv_save', 'tb_inv_delete', 'tb_inv_photo', 'tb_inv_doc', 'tb_inv_doc_delete', 'tb_inv_invoice_read', 'tb_inv_invoice_save', 'tb_inv_invoice_discard', 'tb_inv_event', 'tb_inv_event_delete', 'tb_inv_lend', 'tb_inv_return', 'tb_inv_csv', 'tb_inv_settings',
            'tb_board_print', 'tb_board_settings', 'tb_util_settings',
            'tb_minutes_new', 'tb_minutes_import', 'tb_minutes_save', 'tb_minutes_delete', 'tb_minutes_settings', 'tb_minutes_csv', 'tb_minutes_attach', 'tb_minutes_attach_delete',
            'tb_inbox_fetch', 'tb_inbox_status', 'tb_inbox_settings', 'tb_inbox_delete_used', 'tb_work_reminder',
            'tb_doc_save', 'tb_doc_new_draft', 'tb_doc_save_draft', 'tb_doc_import', 'tb_doc_delete_draft', 'tb_doc_delete', 'tb_doc_settings',
        ] as $a ) add_action( 'admin_post_' . $a, [ $this, 'h_' . substr( $a, 3 ) ] );
    }

    // ── Gemeinsames ───────────────────────────────────────────────────

    private static function guard( $module, $admin_only = false ) {
        $ok = $module === 'defects' ? TB_Defects::active() : TB_Inventory::active();
        if ( ! $ok ) wp_die( 'Das Modul ist ausgeschaltet.' );
        if ( current_user_can( 'administrator' ) ) return;
        if ( $admin_only || ! TB_Roles::user_can( $module === 'defects' ? 'tb_manage_defects' : 'tb_manage_inventory' ) ) wp_die( 'Keine Berechtigung' );
    }

    private static function go( $page, array $args, $result = null, $ok = '' ) {
        if ( is_wp_error( $result ) ) $args['error'] = rawurlencode( $result->get_error_message() );
        elseif ( $ok !== '' ) $args['msg'] = rawurlencode( $ok );
        wp_safe_redirect( add_query_arg( array_merge( [ 'page' => $page ], $args ), admin_url( 'admin.php' ) ) );
        exit;
    }

    private static function too_big( $page, array $args ) {
        if ( ! ( empty( $_POST ) && (int) ( $_SERVER['CONTENT_LENGTH'] ?? 0 ) > 0 ) ) return;
        $msg = 'Die Fotos sind zusammen zu groß für den Server. Bitte weniger oder kleinere Fotos wählen.';
        // Formular kam aus dem Helfer-Bereich? (bei zu großem Upload fehlen alle Felder – daher über die Herkunftsseite)
        $ref = wp_get_referer(); $hp = class_exists( 'TB_Helper_Area' ) ? TB_Helper_Area::page_url() : '';
        if ( $hp && $ref && strpos( $ref, untrailingslashit( $hp ) ) === 0 ) { wp_safe_redirect( add_query_arg( 'err', rawurlencode( $msg ), remove_query_arg( [ 'err', 'msg', 'ok' ], $ref ) ) ); exit; }
        self::go( $page, $args, new WP_Error( 'size', $msg ) );
    }

    public static function page_defects() {
        self::guard( 'defects' );
        include TB_PLUGIN_DIR . 'admin/views/defects.php';
    }

    public static function page_inventory() {
        self::guard( 'inventory' );
        include TB_PLUGIN_DIR . 'admin/views/inventory.php';
    }

    // ── Vorstandsbericht & Platzauslastung ────────────────────────────

    private static function guard_reports( $admin_only = false ) {
        if ( current_user_can( 'administrator' ) ) return;
        if ( $admin_only || ! TB_Roles::user_can( 'tb_view_reports' ) ) wp_die( 'Keine Berechtigung' );
    }

    public static function page_board_report() { self::guard_reports(); include TB_PLUGIN_DIR . 'admin/views/board-report.php'; }
    public static function page_utilization()  { self::guard_reports(); include TB_PLUGIN_DIR . 'admin/views/utilization.php'; }

    /** Druckansicht (eigene Seite ohne Backend-Rahmen, Strg+P → „Als PDF speichern“). */
    public function h_board_print() {
        check_admin_referer( 'tb_board_print' );
        self::guard_reports();
        $from = sanitize_text_field( $_GET['from'] ?? '' ); $to = sanitize_text_field( $_GET['to'] ?? '' );
        [ $from, $to ] = TB_Utilization::period( 'custom', null, null, $from, $to );
        $label = sanitize_text_field( rawurldecode( wp_unslash( $_GET['label'] ?? '' ) ) ) ?: 'Zeitraum';
        $sections = array_values( array_intersect( TB_Board_Report::allowed_sections(), array_map( 'sanitize_key', (array) ( $_GET['s'] ?? [] ) ) ) );
        if ( ! $sections ) wp_die( 'Bitte mindestens einen Bereich wählen.' );
        nocache_headers();
        echo '<!DOCTYPE html><html lang="de"><head><meta charset="utf-8"><title>' . esc_html( 'Vorstandsbericht ' . $label ) . '</title>'
           . '<style>@page{size:A4;margin:14mm}body{margin:0;background:#fff}.bar{padding:10px;background:#f3f3f3;border-bottom:1px solid #ddd;font-family:Arial,sans-serif}@media print{.bar{display:none}h2{break-after:avoid}table{break-inside:avoid}}.wrap{padding:16px}</style></head><body>'
           . '<div class="bar"><button onclick="window.print()">🖨 Drucken / als PDF speichern</button></div><div class="wrap">'
           . TB_Board_Report::render( TB_Board_Report::build( $from, $to, $sections ), $label ) . '</div></body></html>';
        exit;
    }

    public function h_board_settings() {
        check_admin_referer( 'tb_board_settings' );
        self::guard_reports( true );
        TB_Database::update_setting( 'board_mail_enabled', ! empty( $_POST['board_mail_enabled'] ) ? '1' : '0' );
        $i = sanitize_key( $_POST['board_mail_interval'] ?? 'monthly' );
        TB_Database::update_setting( 'board_mail_interval', isset( TB_Board_Report::INTERVALS[ $i ] ) ? $i : 'monthly' );
        TB_Database::update_setting( 'board_mail_emails', implode( ',', TB_Inventory::parse_emails( wp_unslash( $_POST['board_mail_emails'] ?? '' ) ) ) );
        $sec = array_values( array_intersect( array_keys( TB_Board_Report::SECTIONS ), array_map( 'sanitize_key', (array) ( $_POST['board_mail_sections'] ?? [] ) ) ) );
        TB_Database::update_setting( 'board_mail_sections', implode( ',', $sec ) );
        $msg = 'Einstellungen gespeichert.';
        if ( ! empty( $_POST['test'] ) ) {
            $me = wp_get_current_user()->user_email;
            $p = strtotime( '-1 month', strtotime( current_time( 'Y-m-01' ) ) );
            [ $a, $b, $l ] = TB_Utilization::period( 'month', date( 'Y', $p ), date( 'n', $p ) );
            if ( ! $sec ) self::go( 'tennis-board-report', [ 'tab' => 'mail' ], new WP_Error( 'sec', 'Gespeichert, aber für den Test bitte mindestens einen Bereich wählen.' ) );
            $n = TB_Board_Report::send( $a, $b, $l, [ $me ] );
            $msg .= $n ? ' Testbericht (' . $l . ') an ' . $me . ' gesendet.' : ' Der Testversand ist fehlgeschlagen – bitte den E-Mail-Versand im Systemstatus prüfen.';
        }
        self::go( 'tennis-board-report', [ 'tab' => 'mail' ], null, $msg );
    }

    public function h_util_settings() {
        check_admin_referer( 'tb_util_settings' );
        self::guard_reports( true );
        TB_Database::update_setting( 'season_start_month', (string) max( 1, min( 12, absint( $_POST['season_start_month'] ?? 4 ) ) ) );
        TB_Database::update_setting( 'season_end_month', (string) max( 1, min( 12, absint( $_POST['season_end_month'] ?? 10 ) ) ) );
        self::go( 'tennis-utilization', [ 'ptype' => 'season' ], null, 'Saison gespeichert.' );
    }

    // ── Protokolle ────────────────────────────────────────────────────

    private static function guard_minutes( $admin_only = false ) {
        if ( ! TB_Minutes::active() ) wp_die( 'Das Modul ist ausgeschaltet.' );
        if ( current_user_can( 'administrator' ) ) return;
        if ( $admin_only || ! TB_Roles::user_can( 'tb_manage_minutes' ) ) wp_die( 'Keine Berechtigung' );
    }

    public static function page_minutes() { self::guard_minutes(); include TB_PLUGIN_DIR . 'admin/views/minutes.php'; }

    private static function minutes_defaults( $type ) {
        return [ 'quorum' => 'auto', 'quorum_note' => TB_Minutes::quorum_rule( $type ), 'member_visible' => $type === 'mv' ? 1 : 0 ];
    }

    public function h_minutes_new() {
        check_admin_referer( 'tb_minutes_new' );
        self::guard_minutes();
        $type = sanitize_key( $_POST['type'] ?? 'board' );
        $d = [ 'type' => $type, 'meeting_date' => sanitize_text_field( $_POST['meeting_date'] ?? '' ), 'content' => ! empty( $_POST['use_template'] ) ? TB_Minutes::template( $type ) : '' ] + self::minutes_defaults( $type );
        if ( ! empty( $_POST['use_template'] ) ) $d['items'] = TB_Minutes::items_from_content( $d['content'] );
        $r = TB_Minutes::save( $d );
        if ( is_wp_error( $r ) ) self::go( 'tennis-minutes', [ 'tab' => 'new' ], $r );
        self::go( 'tennis-minutes', [ 'edit' => $r ], null, 'Protokoll angelegt.' );
    }

    public function h_minutes_import() {
        self::too_big( 'tennis-minutes', [ 'tab' => 'new' ] );
        check_admin_referer( 'tb_minutes_import' );
        self::guard_minutes();
        $type = sanitize_key( $_POST['type'] ?? 'board' );
        $r = TB_Minutes::import( $_FILES['file'] ?? [], [ 'type' => $type, 'meeting_date' => sanitize_text_field( $_POST['meeting_date'] ?? '' ) ] + self::minutes_defaults( $type ) );
        if ( is_wp_error( $r ) ) self::go( 'tennis-minutes', [ 'tab' => 'new' ], $r );
        [ $id, $notes ] = $r;
        self::go( 'tennis-minutes', [ 'edit' => $id ], null, 'Datei übernommen. Bitte Text, Tagesordnung und Anwesenheit prüfen.' . ( $notes ? ' ' . implode( ' ', $notes ) : '' ) );
    }

    public function h_minutes_save() {
        $id = absint( $_POST['id'] ?? 0 );
        check_admin_referer( 'tb_minutes_save_' . $id );
        self::guard_minutes();
        $r = TB_Minutes::save( wp_unslash( $_POST ) );
        if ( is_wp_error( $r ) ) self::go( 'tennis-minutes', [ 'edit' => $id ], $r );
        if ( ! empty( $_POST['then_release'] ) ) {
            $rel = TB_Minutes::release( $id );
            self::go( 'tennis-minutes', [ 'edit' => $id ], is_wp_error( $rel ) ? $rel : null, 'Gespeichert und freigegeben.' );
        }
        self::go( 'tennis-minutes', [ 'edit' => $id ], null, 'Gespeichert.' );
    }

    public function h_minutes_delete() {
        $id = absint( $_POST['id'] ?? 0 );
        check_admin_referer( 'tb_minutes_delete_' . $id );
        self::guard_minutes();
        $r = TB_Minutes::delete( $id, current_user_can( 'administrator' ) );
        self::go( 'tennis-minutes', is_wp_error( $r ) ? [ 'edit' => $id ] : [], is_wp_error( $r ) ? $r : null, 'Protokoll gelöscht.' );
    }

    public function h_minutes_attach() {
        $id = absint( $_POST['id'] ?? 0 );
        self::too_big( 'tennis-minutes', [ 'edit' => $id ] );
        check_admin_referer( 'tb_minutes_attach_' . $id );
        self::guard_minutes();
        if ( ! TB_Minutes::get( $id ) ) wp_die( 'Protokoll nicht gefunden.' );
        [ $n, $errs ] = TB_Minutes::add_attachments( $id, $_FILES['files'] ?? [] );
        self::go( 'tennis-minutes', [ 'edit' => $id ], $errs ? new WP_Error( 'att', ( $n ? $n . ' Anlage(n) gespeichert. ' : '' ) . implode( ' ', $errs ) ) : null, $n . ' Anlage(n) gespeichert.' );
    }

    public function h_minutes_attach_delete() {
        $mid = absint( $_POST['media'] ?? 0 ); $id = absint( $_POST['id'] ?? 0 );
        check_admin_referer( 'tb_minutes_attach_delete_' . $mid );
        self::guard_minutes();
        $a = TB_Media::get( $mid );
        if ( $a && $a->owner_type === 'minutes_attachment' && (int) $a->owner_id === $id ) {
            $m = TB_Minutes::get( $id );
            if ( $m && $m->status === 'released' && ! current_user_can( 'administrator' ) ) self::go( 'tennis-minutes', [ 'edit' => $id ], new WP_Error( 'rel', 'Anlagen freigegebener Protokolle können nur Administratoren löschen.' ) );
            TB_Media::delete( $mid );
            TB_Audit::log( 'update', 'minutes', $id, $m ? $m->title : '', [ 'Anlage gelöscht' => $a->original_name ] );
        }
        self::go( 'tennis-minutes', [ 'edit' => $id ], null, 'Anlage gelöscht.' );
    }

    public function h_minutes_settings() {
        check_admin_referer( 'tb_minutes_settings' );
        self::guard_minutes( true );
        TB_Database::update_setting( 'minutes_portal_enabled', ! empty( $_POST['minutes_portal_enabled'] ) ? '1' : '0' );
        foreach ( [ 'mv', 'board' ] as $k ) {
            $v = trim( (string) ( $_POST[ 'minutes_quorum_' . $k ] ?? '' ) );
            TB_Database::update_setting( 'minutes_quorum_' . $k, $v === '' ? '' : (string) absint( $v ) );
            TB_Database::update_setting( 'minutes_quorum_note_' . $k, substr( sanitize_text_field( wp_unslash( $_POST[ 'minutes_quorum_note_' . $k ] ?? '' ) ), 0, 255 ) );
        }
        self::go( 'tennis-minutes', [ 'tab' => 'settings' ], null, 'Einstellungen gespeichert.' );
    }

    public function h_minutes_csv() {
        check_admin_referer( 'tb_minutes_csv' );
        self::guard_minutes();
        $rows = TB_Minutes::resolutions( [ 'type' => sanitize_key( $_GET['type'] ?? '' ), 'year' => absint( $_GET['year'] ?? 0 ), 'q' => sanitize_text_field( wp_unslash( $_GET['q'] ?? '' ) ), 'released_only' => ! empty( $_GET['released'] ) ] );
        $out = "\xEF\xBB\xBF" . implode( ';', [ 'Datum', 'Sitzung', 'Status', 'TOP', 'Thema', 'Beschluss', 'Ja', 'Nein', 'Enthaltungen', 'Ergebnis' ] ) . "\r\n";
        foreach ( $rows as $r ) {
            $line = [ date( 'd.m.Y', strtotime( $r->meeting_date ) ), TB_Minutes::TYPES[ $r->m_type ] ?? '', $r->m_status === 'released' ? 'freigegeben' : 'Entwurf', $r->top_no, $r->title, preg_replace( '/\s+/', ' ', $r->resolution ), $r->votes_yes, $r->votes_no, $r->votes_abstain, TB_Minutes::result_label( $r ) ];
            $out .= implode( ';', array_map( fn( $v ) => '"' . str_replace( '"', '""', (string) $v ) . '"', $line ) ) . "\r\n";
        }
        nocache_headers();
        header( 'Content-Type: text/csv; charset=utf-8' );
        header( 'Content-Disposition: attachment; filename="beschluesse-' . current_time( 'Y-m-d' ) . '.csv"' );
        echo $out; exit;
    }

    // ── Erinnerung Arbeitsstunden ─────────────────────────────────────

    public function h_work_reminder() {
        check_admin_referer( 'tb_work_reminder' );
        if ( ! current_user_can( 'administrator' ) && ! TB_Roles::user_can( 'tb_send_emails' ) ) wp_die( 'Keine Berechtigung (E-Mail an Mitglieder senden).' );
        $year = absint( $_POST['year'] ?? date( 'Y' ) );
        $ids = array_map( 'absint', (array) ( $_POST['mids'] ?? [] ) );
        $subject = sanitize_text_field( wp_unslash( $_POST['subject'] ?? '' ) ) ?: TB_Work_Reminder::default_subject();
        $body = wp_kses_post( wp_unslash( $_POST['body'] ?? '' ) ) ?: TB_Work_Reminder::default_body();
        $deadline = preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) ( $_POST['deadline'] ?? '' ) ) ? $_POST['deadline'] : '';
        $back = [ 'tab' => 'work', 'year' => $year, 'work_filter' => 'open' ];
        if ( ! empty( $_POST['test'] ) ) {
            $r = TB_Work_Reminder::test( $year, $ids, $subject, $body, $deadline );
            self::go( 'tennis-fees', $back, is_wp_error( $r ) ? $r : null, is_wp_error( $r ) ? '' : 'Testmail an ' . $r . ' gesendet.' );
        }
        if ( ! $ids ) self::go( 'tennis-fees', $back, new WP_Error( 'none', 'Bitte mindestens ein Mitglied ankreuzen.' ) );
        $r = TB_Work_Reminder::start( $year, $ids, $subject, $body, $deadline );
        if ( is_wp_error( $r ) ) self::go( 'tennis-fees', $back, $r );
        wp_safe_redirect( admin_url( 'admin.php?page=tennis-email&view=sending&campaign_id=' . (int) $r ) ); exit;
    }

    // ── Posteingang für Rundmails ─────────────────────────────────────

    private static function inbox_go( array $args, $err = null, $msg = '' ) { self::go( 'tennis-email', [ 'view' => 'inbox' ] + $args, $err, $msg ); }

    public function h_inbox_fetch() {
        check_admin_referer( 'tb_inbox_fetch' );
        if ( ! TB_Roles::user_can( 'tb_send_emails' ) ) wp_die( 'Keine Berechtigung' );
        $r = TB_Inbox::fetch(); [ $n, $sk, $err ] = $r; $left = (int) ( $r[3] ?? 0 );
        $msg = $n ? sprintf( '%d neue Mail(s) abgerufen.', $n ) : 'Keine neuen Mails.';
        if ( $left ) $msg .= ' ' . sprintf( 'Es warten noch %d ältere – „Jetzt abrufen“ erneut klicken.', $left );
        if ( $sk ) $msg .= ' ' . sprintf( '%d von nicht erlaubten Absendern übergangen.', $sk );
        self::inbox_go( [], $err !== '' ? new WP_Error( 'imap', ( $n ? $msg . ' ' : '' ) . $err ) : null, $msg );
    }

    public function h_inbox_status() {
        $id = absint( $_POST['id'] ?? 0 );
        check_admin_referer( 'tb_inbox_status_' . $id );
        if ( ! TB_Roles::user_can( 'tb_send_emails' ) ) wp_die( 'Keine Berechtigung' );
        $st = sanitize_key( $_POST['status'] ?? '' );
        $back = explode( '|', sanitize_text_field( wp_unslash( $_POST['back'] ?? '' ) ) );
        $list = array_filter( [ 'f' => in_array( $back[0] ?? '', [ 'hidden', 'ignored' ], true ) ? $back[0] : null, 'pg' => absint( $back[1] ?? 0 ) > 1 ? absint( $back[1] ) : null ] );
        if ( $st === 'delete' ) {
            $e = TB_Inbox::delete( $id );
            self::inbox_go( $list, $e !== '' ? new WP_Error( 'imap', $e ) : null, TB_Inbox::delete_on_server() ? 'Gelöscht – auch im Postfach.' : 'Im Club Manager gelöscht (im Postfach bleibt die Mail).' );
        }
        TB_Inbox::set_status( $id, $st );
        $msgs = [ 'hidden' => 'Ausgeblendet.', 'read' => 'Wieder eingeblendet.', 'new' => 'Als ungelesen markiert.' ];
        self::inbox_go( in_array( $st, [ 'hidden', 'new' ], true ) ? [] : [ 'mail' => $id ], null, $msgs[ $st ] ?? '' );
    }

    public function h_inbox_delete_used() {
        check_admin_referer( 'tb_inbox_delete_used' );
        if ( ! TB_Roles::user_can( 'tb_send_emails' ) ) wp_die( 'Keine Berechtigung' );
        $n = TB_Inbox::delete_used();
        if ( is_wp_error( $n ) ) self::inbox_go( [], $n );
        self::inbox_go( [], null, sprintf( '%d verschickte Mail(s) gelöscht%s.', $n, TB_Inbox::delete_on_server() ? ' – auch im Postfach' : ' (im Postfach bleiben sie erhalten)' ) );
    }

    public function h_inbox_settings() {
        check_admin_referer( 'tb_inbox_settings' );
        if ( ! current_user_can( 'administrator' ) ) wp_die( 'Keine Berechtigung' );
        TB_Database::update_setting( 'inbox_enabled', ! empty( $_POST['inbox_enabled'] ) ? '1' : '0' );
        TB_Database::update_setting( 'inbox_auto', ! empty( $_POST['inbox_auto'] ) ? '1' : '0' );
        TB_Database::update_setting( 'inbox_mark_seen', ! empty( $_POST['inbox_mark_seen'] ) ? '1' : '0' );
        TB_Database::update_setting( 'inbox_delete_server', ! empty( $_POST['inbox_delete_server'] ) ? '1' : '0' );
        TB_Database::update_setting( 'inbox_folder', substr( sanitize_text_field( wp_unslash( $_POST['inbox_folder'] ?? 'INBOX' ) ), 0, 100 ) ?: 'INBOX' );
        TB_Database::update_setting( 'inbox_days', (string) max( 1, min( 90, absint( $_POST['inbox_days'] ?? 14 ) ) ) );
        TB_Database::update_setting( 'inbox_keep_days', (string) max( 7, min( 730, absint( $_POST['inbox_keep_days'] ?? 60 ) ) ) );
        TB_Database::update_setting( 'inbox_allowed', implode( ',', array_filter( array_map( fn( $x ) => sanitize_text_field( strtolower( trim( $x ) ) ), preg_split( '/[,;\s]+/', (string) wp_unslash( $_POST['inbox_allowed'] ?? '' ) ) ) ) ) );
        TB_Database::update_setting( 'bulk_email_single_copy', ! empty( $_POST['bulk_email_single_copy'] ) ? '1' : '0' );
        TB_Database::update_setting( 'bulk_email_bcc_size', (string) max( 5, min( 100, absint( $_POST['bulk_email_bcc_size'] ?? 40 ) ) ) );
        if ( ! empty( $_POST['test'] ) ) {
            $c = new TB_Imap_Client();
            $ok = $c->connect( TB_Database::get_setting( 'imap_host', '' ), (int) TB_Database::get_setting( 'imap_port', 993 ), TB_Database::get_setting( 'imap_encryption', 'ssl' ), 10 )
               && $c->login( TB_Database::get_setting( 'smtp_username', '' ), (string) TB_Database::get_setting( 'smtp_password', '' ) )
               && ( $uv = $c->select( TB_Inbox::folder() ) ) !== false;
            $n = $ok ? count( $c->search_since( date( 'Y-m-d', strtotime( '-' . TB_Inbox::days() . ' days' ) ) ) ) : 0;
            $err = $c->last_error; $c->logout();
            self::inbox_go( [], $ok ? null : new WP_Error( 'imap', 'Gespeichert, aber die Verbindung klappt nicht: ' . $err ), $ok ? sprintf( 'Gespeichert. Verbindung in Ordnung – %d Mail(s) der letzten %d Tage im Ordner „%s“.', $n, TB_Inbox::days(), TB_Inbox::folder() ) : '' );
        }
        self::inbox_go( [], null, 'Einstellungen gespeichert.' );
    }

    // ── Vereinsdokumente ──────────────────────────────────────────────

    private static function guard_docs( $admin_only = false ) {
        if ( ! TB_Documents::active() ) wp_die( 'Das Modul ist ausgeschaltet.' );
        if ( current_user_can( 'administrator' ) ) return;
        if ( $admin_only || ! TB_Roles::user_can( 'tb_manage_documents' ) ) wp_die( 'Keine Berechtigung' );
    }

    public static function page_documents() { self::guard_docs(); include TB_PLUGIN_DIR . 'admin/views/documents.php'; }

    public function h_doc_save() {
        check_admin_referer( 'tb_doc_save' );
        self::guard_docs();
        $r = TB_Documents::save_document( wp_unslash( $_POST ) );
        self::go( 'tennis-documents', is_wp_error( $r ) ? [] : [ 'doc' => $r ], is_wp_error( $r ) ? $r : null, 'Gespeichert.' );
    }

    public function h_doc_new_draft() {
        $doc = absint( $_POST['doc'] ?? 0 );
        check_admin_referer( 'tb_doc_new_draft_' . $doc );
        self::guard_docs();
        if ( ! TB_Documents::get( $doc ) ) wp_die( 'Dokument nicht gefunden.' );
        TB_Documents::new_draft( $doc );
        self::go( 'tennis-documents', [ 'doc' => $doc ], null, 'Entwurf angelegt.' );
    }

    public function h_doc_save_draft() {
        $vid = absint( $_POST['vid'] ?? 0 );
        check_admin_referer( 'tb_doc_save_draft_' . $vid );
        self::guard_docs();
        $v = TB_Documents::get_version( $vid ); $doc = $v ? (int) $v->document_id : 0;
        $r = TB_Documents::save_draft( $vid, wp_unslash( $_POST ) );
        if ( ! is_wp_error( $r ) && ! empty( $_POST['then_release'] ) ) {
            $rel = TB_Documents::release( $vid );
            self::go( 'tennis-documents', [ 'doc' => $doc ], is_wp_error( $rel ) ? new WP_Error( 'rel', 'Gespeichert, aber nicht freigegeben: ' . $rel->get_error_message() ) : null, 'Gespeichert und freigegeben.' );
        }
        self::go( 'tennis-documents', [ 'doc' => $doc ], is_wp_error( $r ) ? $r : null, 'Entwurf gespeichert.' );
    }

    public function h_doc_import() {
        $doc = absint( $_POST['doc'] ?? 0 );
        self::too_big( 'tennis-documents', [ 'doc' => $doc ] );
        check_admin_referer( 'tb_doc_import_' . $doc );
        self::guard_docs();
        if ( ! TB_Documents::get( $doc ) ) wp_die( 'Dokument nicht gefunden.' );
        $r = TB_Documents::import( $doc, $_FILES['file'] ?? [] );
        self::go( 'tennis-documents', [ 'doc' => $doc ], is_wp_error( $r ) ? $r : null, is_wp_error( $r ) ? '' : 'Datei übernommen – bitte prüfen, „gültig ab“ eintragen und freigeben.' . ( $r[1] ? ' ' . implode( ' ', $r[1] ) : '' ) );
    }

    public function h_doc_delete_draft() {
        $vid = absint( $_POST['vid'] ?? 0 );
        check_admin_referer( 'tb_doc_delete_draft_' . $vid );
        self::guard_docs();
        $r = TB_Documents::delete_draft( $vid );
        self::go( 'tennis-documents', is_wp_error( $r ) ? [] : [ 'doc' => $r ], is_wp_error( $r ) ? $r : null, 'Entwurf verworfen.' );
    }

    public function h_doc_delete() {
        $id = absint( $_POST['id'] ?? 0 );
        check_admin_referer( 'tb_doc_delete_' . $id );
        self::guard_docs( true );
        $r = TB_Documents::delete_document( $id );
        self::go( 'tennis-documents', [], is_wp_error( $r ) ? $r : null, 'Dokument gelöscht.' );
    }

    public function h_doc_settings() {
        check_admin_referer( 'tb_doc_settings' );
        self::guard_docs( true );
        TB_Database::update_setting( 'documents_portal_enabled', ! empty( $_POST['documents_portal_enabled'] ) ? '1' : '0' );
        TB_Database::update_setting( 'documents_join_link', (string) absint( $_POST['documents_join_link'] ?? 0 ) );
        self::go( 'tennis-documents', [ 'tab' => 'settings' ], null, 'Einstellungen gespeichert.' );
    }

    // ── Mängel ────────────────────────────────────────────────────────

    /** Aus dem Helfer-Bereich: Ergebnis dorthin zurückmelden (nur auf die Helfer-Seite). */
    private static function ha_back( array $args, $result = null, $ok = '', $task = 'defects' ) {
        if ( empty( $_POST['tb_ha'] ) || ! TB_Modules::enabled( 'ha_' . $task ) || ! ( $u = TB_Helper_Area::return_url( [ 'tb_ha' => $task ] + $args ) ) ) return;
        if ( is_wp_error( $result ) ) $u = add_query_arg( 'err', rawurlencode( $result->get_error_message() ), $u );
        elseif ( $ok !== '' ) $u = add_query_arg( 'msg', rawurlencode( $ok ), $u );
        wp_safe_redirect( $u ); exit;
    }

    public function h_defect_create() {
        self::too_big( 'tennis-defects', [ 'tab' => 'new' ] );
        check_admin_referer( 'tb_defect_create' );
        self::guard( 'defects' );
        $r = TB_Defects::create( wp_unslash( $_POST ), ! empty( $_POST['tb_ha'] ) ? 'helper' : 'backend', $_FILES['photos'] ?? null );
        $id = is_int( $r ) ? $r : (int) ( is_wp_error( $r ) ? ( $r->get_error_data()['id'] ?? 0 ) : 0 );
        self::ha_back( $id ? [ 'd' => $id ] : [ 'new' => 1 ], is_wp_error( $r ) ? $r : null, $id && ( $dd = TB_Defects::get( $id ) ) ? 'Mangel ' . $dd->ref . ' gespeichert.' : '' );
        if ( $id ) self::go( 'tennis-defects', [ 'view' => $id ], is_wp_error( $r ) ? $r : null, 'Mangel gespeichert.' );
        self::go( 'tennis-defects', [ 'tab' => 'new' ], $r );
    }

    public function h_defect_update() {
        $id = absint( $_POST['id'] ?? 0 );
        check_admin_referer( 'tb_defect_update_' . $id );
        self::guard( 'defects' );
        $r = TB_Defects::update( $id, wp_unslash( $_POST ) );
        self::ha_back( [ 'd' => $id ], is_wp_error( $r ) ? $r : null, 'Gespeichert.' );
        self::go( 'tennis-defects', [ 'view' => $id ], is_wp_error( $r ) ? $r : null, 'Gespeichert.' );
    }

    public function h_defect_photo() {
        $id = absint( $_REQUEST['id'] ?? 0 );
        self::too_big( 'tennis-defects', [ 'view' => $id ] );
        check_admin_referer( 'tb_defect_photo_' . $id );
        self::guard( 'defects' );
        if ( ! TB_Defects::get( $id ) ) wp_die( 'Meldung nicht gefunden.' );
        $err = TB_Defects::attach_files( $id, $_FILES['photos'] ?? null );
        if ( ! $err ) TB_Defects::add_note( $id, 'Foto(s) ergänzt.' );
        self::ha_back( [ 'd' => $id ], $err ? new WP_Error( 'photo', $err ) : null, 'Foto ergänzt.' );
        self::go( 'tennis-defects', [ 'view' => $id ], $err ? new WP_Error( 'photo', $err ) : null, 'Foto(s) ergänzt.' );
    }

    public function h_defect_photo_delete() {
        $id = absint( $_GET['id'] ?? 0 ); $mid = absint( $_GET['media'] ?? 0 );
        check_admin_referer( 'tb_defect_photo_delete_' . $mid );
        self::guard( 'defects', true );
        $m = TB_Media::get( $mid );
        if ( $m && $m->owner_type === 'defect' && (int) $m->owner_id === $id ) { TB_Media::delete( $mid ); TB_Defects::add_note( $id, 'Ein Foto wurde entfernt.' ); }
        self::go( 'tennis-defects', [ 'view' => $id ], null, 'Foto entfernt.' );
    }

    public function h_defect_delete() {
        $id = absint( $_POST['id'] ?? 0 );
        check_admin_referer( 'tb_defect_delete_' . $id );
        self::guard( 'defects', true );
        $r = TB_Defects::delete( $id );
        self::go( 'tennis-defects', [], is_wp_error( $r ) ? $r : null, 'Meldung gelöscht.' );
    }

    public function h_defects_settings() {
        check_admin_referer( 'tb_defects_settings' );
        self::guard( 'defects', true );
        foreach ( [ 'defects_public_enabled', 'defects_portal_enabled', 'defects_reporter_mail', 'defects_purge_contacts' ] as $k ) TB_Database::update_setting( $k, ! empty( $_POST[ $k ] ) ? '1' : '0' );
        TB_Database::update_setting( 'defects_notify_emails', implode( ',', TB_Inventory::parse_emails( wp_unslash( $_POST['defects_notify_emails'] ?? '' ) ) ) );
        $locs = array_values( array_unique( array_filter( array_map( fn( $l ) => substr( trim( sanitize_text_field( $l ) ), 0, 150 ), preg_split( '/\r?\n/', (string) wp_unslash( $_POST['defects_locations'] ?? '' ) ) ) ) ) );
        TB_Database::update_setting( 'defects_locations', implode( "\n", $locs ) );
        $url = esc_url_raw( trim( (string) wp_unslash( $_POST['defects_page_url'] ?? '' ) ) );
        TB_Database::update_setting( 'defects_page_url', $url );
        self::go( 'tennis-defects', [ 'tab' => 'settings' ], null, 'Einstellungen gespeichert.' );
    }

    /** Druckseite mit QR-Codes je Ort (A4, zum Ausschneiden und Aufhängen). */
    public function h_defects_qr() {
        check_admin_referer( 'tb_defects_qr' );
        self::guard( 'defects' );
        $base = TB_Defects::page_url();
        if ( $base === '' ) wp_die( 'Bitte zuerst unter Mängel → Einstellungen die Adresse der Seite mit dem Meldeformular eintragen.' );
        $locs = isset( $_GET['loc'] ) ? [ sanitize_text_field( wp_unslash( $_GET['loc'] ) ) ] : TB_Defects::locations();
        $club = get_bloginfo( 'name' );
        nocache_headers();
        echo '<!DOCTYPE html><html lang="de"><head><meta charset="utf-8"><title>QR-Codes Mängelmeldung</title>'
           . '<script src="' . esc_url( TB_PLUGIN_URL . 'assets/vendor/qrcodejs/qrcode.min.js' ) . '"></script>'
           . '<style>@page{size:A4;margin:12mm}body{font-family:Arial,Helvetica,sans-serif;margin:0;color:#222}.bar{padding:10px;background:#f3f3f3;border-bottom:1px solid #ddd}@media print{.bar{display:none}}'
           . '.grid{display:grid;grid-template-columns:1fr 1fr;gap:8mm;padding:8mm}.card{border:1.5px dashed #999;border-radius:6px;padding:7mm;text-align:center;break-inside:avoid}'
           . '.card h2{margin:0 0 2mm;font-size:17pt;color:#b01c2e}.card .loc{font-size:15pt;font-weight:bold;margin:3mm 0}.card .qr{display:inline-block;margin:2mm 0}.card .qr img,.card .qr canvas{width:48mm!important;height:48mm!important}.card .hint{font-size:10pt;color:#555}.card .url{font-size:7.5pt;color:#888;word-break:break-all;margin-top:2mm}</style></head><body>'
           . '<div class="bar"><button onclick="window.print()">🖨 Drucken</button> &nbsp; ' . count( $locs ) . ' QR-Code(s). Tipp: laminieren und am Platz bzw. im Clubhaus aufhängen.</div><div class="grid">';
        foreach ( $locs as $i => $l ) {
            $url = add_query_arg( 'ort', rawurlencode( $l ), $base );
            echo '<div class="card"><h2>Etwas kaputt?</h2><div class="hint">Scannen und kurz melden – danke!</div><div class="loc">' . esc_html( $l ) . '</div>'
               . '<div class="qr" id="qr' . (int) $i . '" data-url="' . esc_attr( $url ) . '"></div><div class="hint">' . esc_html( $club ) . '</div><div class="url">' . esc_html( $url ) . '</div></div>';
        }
        echo '</div><script>document.querySelectorAll(".qr").forEach(function(el){ if (window.QRCode) new QRCode(el,{text:el.dataset.url,width:300,height:300,correctLevel:QRCode.CorrectLevel.M}); else el.textContent="QR-Code konnte nicht erzeugt werden (keine Internetverbindung?)."; });</script></body></html>';
        exit;
    }

    // ── Inventar ──────────────────────────────────────────────────────

    public function h_inv_save() {
        $id = absint( $_POST['id'] ?? 0 );
        self::too_big( 'tennis-inventory', $id ? [ 'item' => $id ] : [ 'tab' => 'new' ] );
        check_admin_referer( 'tb_inv_save' );
        self::guard( 'inventory' );
        $r = TB_Inventory::save_item( wp_unslash( $_POST ) );
        if ( is_wp_error( $r ) ) self::go( 'tennis-inventory', $id ? [ 'item' => $id ] : [ 'tab' => 'new' ], $r );
        if ( ! empty( $_FILES['photo']['name'] ) ) {
            $p = TB_Inventory::set_photo( $r, $_FILES['photo'] );
            if ( is_wp_error( $p ) ) self::go( 'tennis-inventory', [ 'item' => $r ], new WP_Error( 'photo', 'Gespeichert, aber das Foto ging nicht: ' . $p->get_error_message() ) );
        }
        self::go( 'tennis-inventory', [ 'item' => $r ], null, $id ? 'Gespeichert.' : 'Gegenstand angelegt.' );
    }

    public function h_inv_delete() {
        $id = absint( $_POST['id'] ?? 0 );
        check_admin_referer( 'tb_inv_delete_' . $id );
        self::guard( 'inventory', true );
        $r = TB_Inventory::delete_item( $id );
        self::go( 'tennis-inventory', [], is_wp_error( $r ) ? $r : null, 'Gegenstand gelöscht.' );
    }

    public function h_inv_photo() {
        $id = absint( $_POST['id'] ?? 0 );
        self::too_big( 'tennis-inventory', [ 'item' => $id ] );
        check_admin_referer( 'tb_inv_photo_' . $id );
        self::guard( 'inventory' );
        $r = TB_Inventory::set_photo( $id, $_FILES['photo'] ?? null );
        self::go( 'tennis-inventory', [ 'item' => $id ], is_wp_error( $r ) ? $r : ( $r ? null : new WP_Error( 'photo', 'Bitte ein Foto auswählen.' ) ), 'Foto gespeichert.' );
    }

    // Rechnung per KI auslesen
    public function h_inv_invoice_read() {
        self::too_big( 'tennis-inventory', [ 'tab' => 'invoice' ] );
        check_admin_referer( 'tb_inv_invoice_read' );
        self::guard( 'inventory' );
        if ( ! TB_Invoice_Reader::enabled() ) self::go( 'tennis-inventory', [ 'tab' => 'invoice' ], new WP_Error( 'off', 'Die Rechnungsauslesung ist nicht eingeschaltet oder der KI-Zugang fehlt.' ) );
        $r = TB_Invoice_Reader::read_upload( $_FILES['invoice'] ?? [] );
        self::go( 'tennis-inventory', is_wp_error( $r ) ? [ 'tab' => 'invoice' ] : [ 'tab' => 'invoice', 'inv' => $r ], is_wp_error( $r ) ? $r : null, is_wp_error( $r ) ? '' : 'Rechnung ausgelesen – bitte prüfen und übernehmen.' );
    }

    public function h_inv_invoice_save() {
        $mid = absint( $_POST['inv'] ?? 0 );
        check_admin_referer( 'tb_inv_invoice_save_' . $mid );
        self::guard( 'inventory' );
        $r = TB_Invoice_Reader::save( $mid, wp_unslash( $_POST['head'] ?? [] ), wp_unslash( (array) ( $_POST['rows'] ?? [] ) ) );
        if ( is_wp_error( $r ) ) self::go( 'tennis-inventory', [ 'tab' => 'invoice', 'inv' => $mid ], $r );
        self::go( 'tennis-inventory', $r[0] === 1 ? [ 'item' => $r[1] ] : [ 'tab' => 'list' ], null, sprintf( '%d Gegenstand/Gegenstände aus der Rechnung übernommen, Rechnung als Beleg angehängt.', $r[0] ) );
    }

    public function h_inv_invoice_discard() {
        $mid = absint( $_POST['inv'] ?? 0 );
        check_admin_referer( 'tb_inv_invoice_save_' . $mid );
        self::guard( 'inventory' );
        TB_Invoice_Reader::discard( $mid );
        self::go( 'tennis-inventory', [ 'tab' => 'invoice' ], null, 'Verworfen.' );
    }

    public function h_inv_doc() {
        $id = absint( $_POST['id'] ?? 0 );
        self::too_big( 'tennis-inventory', [ 'item' => $id ] );
        check_admin_referer( 'tb_inv_doc_' . $id );
        self::guard( 'inventory' );
        [ $n, $errs ] = TB_Inventory::add_documents( $id, $_FILES['docs'] ?? [], sanitize_key( $_POST['doc_type'] ?? 'other' ) );
        self::go( 'tennis-inventory', [ 'item' => $id ], $errs ? new WP_Error( 'doc', ( $n ? $n . ' Beleg(e) gespeichert. ' : '' ) . implode( ' ', $errs ) ) : ( $n ? null : new WP_Error( 'doc', 'Bitte eine Datei auswählen.' ) ), $n . ' Beleg(e) gespeichert.' );
    }

    public function h_inv_doc_delete() {
        $id = absint( $_POST['id'] ?? 0 ); $mid = absint( $_POST['media'] ?? 0 );
        check_admin_referer( 'tb_inv_doc_delete_' . $mid );
        self::guard( 'inventory' );
        $r = TB_Inventory::delete_document( $id, $mid );
        self::go( 'tennis-inventory', [ 'item' => $id ], is_wp_error( $r ) ? $r : null, 'Beleg gelöscht.' );
    }

    public function h_inv_event() {
        $id = absint( $_POST['item_id'] ?? 0 );
        self::too_big( 'tennis-inventory', [ 'item' => $id ] );
        check_admin_referer( 'tb_inv_event_' . $id );
        self::guard( 'inventory' );
        $r = TB_Inventory::add_event( $id, wp_unslash( $_POST ), $_FILES['photo'] ?? null );
        self::ha_back( [ 'i' => $id ], is_wp_error( $r ) ? $r : null, 'Eintrag gespeichert.', 'inventory' );
        self::go( 'tennis-inventory', [ 'item' => $id ], is_wp_error( $r ) ? $r : null, 'Eintrag gespeichert.' );
    }

    public function h_inv_event_delete() {
        $eid = absint( $_POST['event_id'] ?? 0 );
        check_admin_referer( 'tb_inv_event_delete_' . $eid );
        self::guard( 'inventory', true );
        $r = TB_Inventory::delete_event( $eid );
        self::go( 'tennis-inventory', is_wp_error( $r ) ? [] : [ 'item' => $r ], is_wp_error( $r ) ? $r : null, 'Eintrag gelöscht.' );
    }

    public function h_inv_lend() {
        $id = absint( $_POST['item_id'] ?? 0 );
        check_admin_referer( 'tb_inv_lend_' . $id );
        self::guard( 'inventory' );
        $r = TB_Inventory::lend( $id, wp_unslash( $_POST ) );
        self::ha_back( [ 'i' => $id ], is_wp_error( $r ) ? $r : null, 'Ausleihe eingetragen.', 'inventory' );
        self::go( 'tennis-inventory', [ 'item' => $id ], is_wp_error( $r ) ? $r : null, 'Ausleihe eingetragen.' );
    }

    public function h_inv_return() {
        $lid = absint( $_POST['loan_id'] ?? 0 );
        check_admin_referer( 'tb_inv_return_' . $lid );
        self::guard( 'inventory' );
        $r = TB_Inventory::return_loan( $lid, $_POST['returned_at'] ?? null );
        self::ha_back( ( $_POST['back'] ?? '' ) === 'loans' || is_wp_error( $r ) ? [ 'v' => 'loans' ] : [ 'i' => (int) $r ], is_wp_error( $r ) ? $r : null, 'Rückgabe eingetragen.', 'inventory' );
        $back = ( $_POST['back'] ?? '' ) === 'loans' ? [ 'tab' => 'loans' ] : ( is_wp_error( $r ) ? [] : [ 'item' => $r ] );
        self::go( 'tennis-inventory', $back, is_wp_error( $r ) ? $r : null, 'Rückgabe eingetragen.' );
    }

    public function h_inv_csv() {
        check_admin_referer( 'tb_inv_csv' );
        self::guard( 'inventory' );
        $csv = TB_Inventory::csv( ! empty( $_GET['all'] ) );
        nocache_headers();
        header( 'Content-Type: text/csv; charset=utf-8' );
        header( 'Content-Disposition: attachment; filename="inventar-' . current_time( 'Y-m-d' ) . '.csv"' );
        echo $csv;
        exit;
    }

    public function h_inv_settings() {
        check_admin_referer( 'tb_inv_settings' );
        self::guard( 'inventory', true );
        TB_Database::update_setting( 'inventory_reminder_enabled', ! empty( $_POST['inventory_reminder_enabled'] ) ? '1' : '0' );
        TB_Database::update_setting( 'inventory_loan_reminder_enabled', ! empty( $_POST['inventory_loan_reminder_enabled'] ) ? '1' : '0' );
        TB_Database::update_setting( 'inventory_reminder_days', (string) max( 1, min( 90, absint( $_POST['inventory_reminder_days'] ?? 14 ) ) ) );
        TB_Database::update_setting( 'inventory_reminder_emails', implode( ',', TB_Inventory::parse_emails( wp_unslash( $_POST['inventory_reminder_emails'] ?? '' ) ) ) );
        $msg = 'Einstellungen gespeichert.';
        if ( ! empty( $_POST['run_now'] ) ) { $n = TB_Inventory::send_inspection_digest(); $msg .= ' Erinnerung jetzt geprüft: ' . (int) $n . ' Mail(s) gesendet.'; }
        self::go( 'tennis-inventory', [ 'tab' => 'settings' ], null, $msg );
    }
}
