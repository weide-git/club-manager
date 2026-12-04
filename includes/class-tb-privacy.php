<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Datenschutz-Funktionen:
 *  - Datenauskunft/-export je Mitglied (Art. 15/20 DSGVO), HTML und JSON
 *  - Anonymisierung ausgetretener Mitglieder (manuell auf Anfrage oder automatisch
 *    nach Ablauf der Aufbewahrungsfrist; Standard AUS)
 *
 * Anonymisieren statt Löschen ist der Standard: Beitragsbuchungen (steuerliche
 * Aufbewahrungsfristen) und Statistik (Kategorie, Eintritt/Austritt, Gründe,
 * Geschlecht) bleiben erhalten, alle direkt personenbezogenen Daten werden entfernt.
 */
class TB_Privacy {

    public static function init() {
        add_action( 'tb_reminder_cron', [ __CLASS__, 'run_retention' ] );
    }

    // ── Einstellungen ─────────────────────────────────────────────────

    public static function retention_enabled() { return TB_Modules::enabled( 'privacy_retention' ); }
    /** Beim Modus „löschen“ gilt mindestens die steuerliche Aufbewahrungsfrist von 10 Jahren. */
    public static function retention_years()   { $y = max( 1, (int) TB_Database::get_setting( 'privacy_retention_years', 10 ) ); return self::retention_mode() === 'delete' ? max( 10, $y ) : $y; }
    public static function retention_mode()    { return TB_Database::get_setting( 'privacy_retention_mode', 'anonymize' ) === 'delete' ? 'delete' : 'anonymize'; }

    // ── Datenauskunft ─────────────────────────────────────────────────

    public static function collect_member_data( $id ) {
        global $wpdb;
        $id = absint( $id );
        $t  = $wpdb->prefix;
        $row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t}tb_members WHERE id = %d", $id ), ARRAY_A );
        if ( ! $row ) return null;

        $member = (array) TB_Security::decrypt_member( (object) $row );
        unset( $member['approval_token'] );

        $user = null;
        if ( ! empty( $member['wp_user_id'] ) && ( $u = get_userdata( (int) $member['wp_user_id'] ) ) ) {
            $user = [ 'Benutzername' => $u->user_login, 'E-Mail' => $u->user_email, 'Registriert am' => $u->user_registered, 'Rollen' => implode( ', ', $u->roles ) ];
        }

        $bookings = $wpdb->get_results( $wpdb->prepare(
            "SELECT booking_date, start_time, end_time, guest_name, guest_email, guest_phone, status, total_price, notes
             FROM {$t}tb_bookings WHERE member_id = %d ORDER BY booking_date DESC", $id ), ARRAY_A );
        $emails = $wpdb->get_results( $wpdb->prepare(
            "SELECT c.subject, r.email, r.status, r.sent_at FROM {$t}tb_email_recipients r
             LEFT JOIN {$t}tb_email_campaigns c ON c.id = r.campaign_id WHERE r.member_id = %d ORDER BY r.id DESC", $id ), ARRAY_A );
        $join = $wpdb->get_results( $wpdb->prepare(
            "SELECT submission_type, first_name, last_name, email, raw_data, ip_address, submitted_at FROM {$t}tb_join_submissions WHERE member_id = %d", $id ), ARRAY_A );
        foreach ( $join as &$j ) {
            $decoded = json_decode( (string) $j['raw_data'], true );
            if ( is_array( $decoded ) ) $j['raw_data'] = $decoded;
        }
        unset( $j );

        return [
            'erstellt_am'      => current_time( 'mysql' ),
            'verein'           => get_bloginfo( 'name' ),
            'stammdaten'       => $member,
            'wordpress_konto'  => $user,
            'beitraege'        => $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t}tb_fee_records WHERE member_id = %d ORDER BY year DESC", $id ), ARRAY_A ),
            'arbeitsstunden'   => $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t}tb_work_hours WHERE member_id = %d ORDER BY id DESC", $id ), ARRAY_A ),
            'notizen'          => $wpdb->get_results( $wpdb->prepare( "SELECT type, title, content, created_at FROM {$t}tb_member_notes WHERE member_id = %d ORDER BY id DESC", $id ), ARRAY_A ),
            'buchungen'        => $bookings,
            'e_mails'          => $emails,
            'beitrittsantrag'  => $join,
            'spenden'          => $wpdb->get_results( $wpdb->prepare( "SELECT d.donation_date, d.amount, d.kind, d.item_description, d.payment_method, d.purpose, r.receipt_number FROM {$t}tb_donations d JOIN {$t}tb_donors o ON o.id = d.donor_id LEFT JOIN {$t}tb_donation_receipts r ON r.id = d.receipt_id WHERE o.member_id = %d ORDER BY d.donation_date DESC", $id ), ARRAY_A ),
            'ehrenamtspauschale' => $wpdb->get_results( $wpdb->prepare( "SELECT a.year, a.activity, a.amount, a.agreement_date, a.board_date, a.waiver_date, a.waiver_amount FROM {$t}tb_honorary_agreements a JOIN {$t}tb_donors o ON o.id = a.donor_id WHERE o.member_id = %d ORDER BY a.year DESC", $id ), ARRAY_A ),
            'mitgliederbereich_antraege' => array_map( function ( $r ) { $p = json_decode( $r['payload'], true ) ?: []; if ( ! empty( $p['bank'] ) ) { $p['bank'] = [ 'IBAN' => TB_Security::decrypt( $p['bank']['iban'] ), 'BIC' => $p['bank']['bic'], 'Kontoinhaber' => TB_Security::decrypt( $p['bank']['holder'] ), 'Einzugsermächtigung am' => $p['bank']['consent_at'] ]; } return [ 'Art' => $r['type'], 'Status' => $r['status'], 'Eingang' => $r['created_at'], 'Inhalt' => $p ]; }, (array) $wpdb->get_results( $wpdb->prepare( "SELECT type, status, created_at, payload FROM {$t}tb_member_requests WHERE member_id = %d ORDER BY id DESC", $id ), ARRAY_A ) ),
            'maengelmeldungen' => $wpdb->get_results( $wpdb->prepare( "SELECT ref, created_at, title, location, status, reporter_name, reporter_email FROM {$t}tb_defects WHERE member_id = %d ORDER BY id DESC", $id ), ARRAY_A ),
            'ausleihen'        => $wpdb->get_results( $wpdb->prepare( "SELECT i.inv_no, i.name, l.quantity, l.lent_at, l.due_at, l.returned_at, l.borrower_email FROM {$t}tb_inventory_loans l JOIN {$t}tb_inventory_items i ON i.id = l.item_id WHERE l.member_id = %d ORDER BY l.id DESC", $id ), ARRAY_A ),
            'aenderungen'      => $wpdb->get_results( $wpdb->prepare( "SELECT created_at, user_name, action, details FROM {$t}tb_audit_log WHERE object_type = 'member' AND object_id = %d ORDER BY id DESC", $id ), ARRAY_A ),
        ];
    }

    public static function render_html( array $d ) {
        $sections = [
            'wordpress_konto' => 'Website-Benutzerkonto', 'beitraege' => 'Beiträge', 'arbeitsstunden' => 'Arbeitsstunden',
            'notizen' => 'Notizen', 'buchungen' => 'Buchungen', 'e_mails' => 'Erhaltene Vereins-E-Mails',
            'beitrittsantrag' => 'Beitrittsantrag', 'mitgliederbereich_antraege' => 'Anträge im Mitgliederbereich', 'spenden' => 'Spenden', 'ehrenamtspauschale' => 'Ehrenamtspauschale', 'aenderungen' => 'Änderungsverlauf',
        ];
        $esc = fn( $v ) => esc_html( is_array( $v ) ? wp_json_encode( $v, JSON_UNESCAPED_UNICODE ) : (string) $v );
        $table = function( array $rows ) use ( $esc ) {
            if ( ! $rows ) return '<p><em>Keine Daten gespeichert.</em></p>';
            if ( isset( $rows[0] ) && is_array( $rows[0] ) ) {
                $h = '<table><tr>' . implode( '', array_map( fn( $k ) => '<th>' . esc_html( $k ) . '</th>', array_keys( $rows[0] ) ) ) . '</tr>';
                foreach ( $rows as $r ) $h .= '<tr>' . implode( '', array_map( fn( $v ) => '<td>' . $esc( $v ) . '</td>', $r ) ) . '</tr>';
                return $h . '</table>';
            }
            $h = '<table>';
            foreach ( $rows as $k => $v ) $h .= '<tr><th>' . esc_html( $k ) . '</th><td>' . $esc( $v ) . '</td></tr>';
            return $h . '</table>';
        };

        $stamm = [];
        foreach ( $d['stammdaten'] as $k => $v ) {
            if ( $v === null || $v === '' ) continue;
            $stamm[ TB_Audit::member_field_label( $k ) ] = $v;
        }

        $html  = '<!DOCTYPE html><html lang="de"><head><meta charset="utf-8"><title>Datenauskunft</title><style>'
               . 'body{font-family:Arial,sans-serif;max-width:900px;margin:30px auto;color:#222;font-size:14px}h1{font-size:22px}h2{font-size:16px;margin-top:28px;border-bottom:1px solid #ccc;padding-bottom:4px}'
               . 'table{border-collapse:collapse;width:100%;font-size:12px}th,td{border:1px solid #ddd;padding:4px 8px;text-align:left;vertical-align:top}th{background:#f3f3f3}</style></head><body>';
        $html .= '<h1>Auskunft über gespeicherte personenbezogene Daten</h1>';
        $html .= '<p>' . esc_html( $d['verein'] ) . ' · erstellt am ' . esc_html( date_i18n( 'd.m.Y H:i', strtotime( $d['erstellt_am'] ) ) ) . ' (Art. 15 DSGVO)</p>';
        $html .= '<h2>Stammdaten</h2>' . $table( $stamm );
        foreach ( $sections as $key => $title ) {
            $rows = $d[ $key ] ?? [];
            if ( $key === 'aenderungen' ) foreach ( $rows as &$r ) { $r['details'] = (string) $r['details']; } unset( $r );
            $html .= '<h2>' . esc_html( $title ) . '</h2>' . $table( (array) $rows );
        }
        return $html . '</body></html>';
    }

    // ── Anonymisierung ────────────────────────────────────────────────

    public static function anonymize_member( $id, $reason = 'Manuell' ) {
        global $wpdb;
        $id = absint( $id );
        $t  = $wpdb->prefix;
        $m  = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t}tb_members WHERE id = %d", $id ) );
        if ( ! $m ) return new WP_Error( 'not_found', 'Mitglied nicht gefunden.' );
        if ( $m->status === 'active' ) return new WP_Error( 'still_active', 'Nur ausgetretene (inaktive) Mitglieder können anonymisiert werden.' );
        if ( ! empty( $m->anonymized_at ) ) return true;

        $wpdb->update( $t . 'tb_members', [
            'first_name' => 'Anonymisiert', 'last_name' => '#' . $id,
            'email' => '', 'email2' => '', 'phone' => '', 'mobile' => '', 'street' => '', 'zip' => '', 'city' => '',
            'iban' => '', 'bic' => '', 'account_holder' => '', 'sepa_mandate' => '', 'notes' => '',
            'sepa_signed' => null, 'birthdate' => null, 'wp_user_id' => null, 'approval_token' => null,
            'anonymized_at' => current_time( 'mysql' ),
        ], [ 'id' => $id ] );

        $wpdb->query( $wpdb->prepare( "UPDATE {$t}tb_bookings SET guest_name = 'Anonymisiert', guest_email = '', guest_phone = '' WHERE member_id = %d", $id ) );
        $wpdb->delete( $t . 'tb_member_notes', [ 'member_id' => $id ] );
        $wpdb->query( $wpdb->prepare( "UPDATE {$t}tb_defects SET reporter_name = 'Anonymisiert', reporter_email = '' WHERE member_id = %d", $id ) );
        $wpdb->query( $wpdb->prepare( "UPDATE {$t}tb_inventory_loans SET borrower_name = 'Anonymisiert', borrower_email = '' WHERE member_id = %d", $id ) );
        $wpdb->delete( $t . 'tb_member_requests', [ 'member_id' => $id ] );
        $wpdb->query( $wpdb->prepare( "UPDATE {$t}tb_join_submissions SET first_name = NULL, last_name = NULL, email = NULL, raw_data = '{}', ip_address = NULL WHERE member_id = %d", $id ) );
        $wpdb->query( $wpdb->prepare( "UPDATE {$t}tb_email_recipients SET email = 'anonymisiert@invalid', name = NULL WHERE member_id = %d", $id ) );
        $wpdb->query( $wpdb->prepare( "UPDATE {$t}tb_audit_log SET object_label = %s, details = NULL WHERE object_type = 'member' AND object_id = %d", 'Anonymisiert (#' . $id . ')', $id ) );

        // Website-Konto entfernen, sofern es ein reines Mitgliedskonto ist (keine Helfer/Admins).
        if ( ! empty( $m->wp_user_id ) && ( $u = get_userdata( (int) $m->wp_user_id ) ) ) {
            $roles = (array) $u->roles;
            if ( ! array_diff( $roles, [ 'tb_member', 'subscriber' ] ) ) {
                require_once ABSPATH . 'wp-admin/includes/user.php';
                wp_delete_user( (int) $m->wp_user_id );
            }
        }

        TB_Audit::log( 'anonymize', 'member', $id, 'Mitglied #' . $id, [ 'Anlass' => $reason ] );
        return true;
    }

    // ── Automatische Aufbewahrungsfrist ───────────────────────────────

    public static function get_due_members() {
        global $wpdb;
        $cutoff = date( 'Y-m-d', strtotime( '-' . self::retention_years() . ' years', strtotime( current_time( 'Y-m-d' ) ) ) );
        return $wpdb->get_results( $wpdb->prepare(
            "SELECT id, first_name, last_name, exit_date FROM {$wpdb->prefix}tb_members
             WHERE status = 'inactive' AND exit_date IS NOT NULL AND exit_date <= %s AND anonymized_at IS NULL
             ORDER BY exit_date ASC LIMIT 500", $cutoff ) );
    }

    private static function has_ledger( $id ) { global $wpdb; $t = $wpdb->prefix; return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t}tb_fee_records WHERE member_id = %d", $id ) ) > 0 || (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t}tb_work_hours WHERE member_id = %d", $id ) ) > 0; }

    public static function run_retention() {
        if ( ! self::retention_enabled() ) return;
        $mode = self::retention_mode();
        foreach ( array_slice( self::get_due_members(), 0, 200 ) as $m ) {
            if ( is_wp_error( self::anonymize_member( $m->id, 'Aufbewahrungsfrist abgelaufen (automatisch)' ) ) ) continue;
            // Beitragsbuchungen sind Buchhaltungsbelege: Mitglieder mit solchen Datensätzen bleiben anonymisiert erhalten und werden nicht gelöscht.
            if ( $mode === 'delete' && ! self::has_ledger( $m->id ) ) TB_Members::hard_delete( $m->id );
        }
    }
}
