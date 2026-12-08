<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Mitgliederbereich (Shortcode [club_portal]) mit Selbstauskunft und
 * Arbeitsstunden-Selbstmeldung. ALLES ist standardmäßig ausgeschaltet; solange eine
 * Funktion aus ist, ist sie weder auf der Webseite noch im Backend sichtbar.
 *
 * Mitglieder melden sich mit dem Website-Konto an, das beim Anlegen des Mitglieds
 * (mit E-Mail-Adresse) automatisch entsteht (members.wp_user_id). Haben mehrere
 * Mitglieder dieselbe E-Mail-Adresse (Familie), können sie im Mitgliederbereich
 * zwischen den verknüpften Mitgliedern wechseln.
 *
 * Alle Änderungen laufen über Anträge (tb_member_requests): Das Mitglied stellt den
 * Antrag, ein Berechtigter genehmigt oder lehnt ab. Erst bei Genehmigung wird etwas
 * in den Stammdaten bzw. den Arbeitsstunden geändert.
 */
class TB_Portal {

    const DATA_FIELDS = [ 'street' => 'Straße', 'zip' => 'PLZ', 'city' => 'Ort', 'phone' => 'Telefon', 'mobile' => 'Mobil', 'email' => 'E-Mail', 'email2' => '2. E-Mail' ];

    public static function init() {
        add_shortcode( 'tennis_mitgliederbereich', [ __CLASS__, 'shortcode' ] );
        add_shortcode( 'club_portal', [ __CLASS__, 'shortcode' ] );
        add_action( 'admin_post_tb_portal_submit_data',  [ __CLASS__, 'handle_submit_data' ] );
        add_action( 'admin_post_tb_portal_submit_hours', [ __CLASS__, 'handle_submit_hours' ] );
        add_action( 'admin_post_tb_portal_withdraw',     [ __CLASS__, 'handle_withdraw' ] );
    }

    // ── Schalter (alle standardmäßig AUS) ─────────────────────────────

    public static function enabled()          { return TB_Modules::enabled( 'portal' ); }   // braucht die Mitgliederverwaltung
    public static function selfdata_enabled() { return self::enabled() && TB_Database::get_setting( 'portal_selfdata_enabled', '0' ) === '1'; }
    public static function bank_enabled()     { return self::selfdata_enabled() && TB_Database::get_setting( 'portal_bank_enabled', '0' ) === '1'; }
    public static function hours_enabled()    { return self::enabled() && TB_Database::get_setting( 'portal_workhours_enabled', '0' ) === '1'; }
    public static function active()           { return self::selfdata_enabled() || self::hours_enabled(); }
    public static function hours_max()        { $v = (float) TB_Database::get_setting( 'portal_workhours_max', 12 ); return $v > 0 ? $v : 12.0; }

    public static function notify_emails() {
        $out = [];
        foreach ( preg_split( '/[,;\s]+/', (string) TB_Database::get_setting( 'portal_notify_emails', '' ) ) as $e ) {
            if ( $e && is_email( $e ) ) $out[] = $e;
        }
        return array_unique( $out );
    }

    // ── IBAN-Hilfen ───────────────────────────────────────────────────

    public static function normalize_iban( $s ) { return strtoupper( preg_replace( '/\s+/', '', (string) $s ) ); }

    public static function valid_iban( $iban ) { return TB_Security::validate_iban( (string) $iban ); }   // gemeinsame, vollständige Prüfung

    public static function mask_iban( $iban ) {
        $iban = self::normalize_iban( $iban );
        return strlen( $iban ) > 8 ? substr( $iban, 0, 4 ) . ' **** **** ' . substr( $iban, -4 ) : '';
    }

    // ── Mitglied zum angemeldeten Konto ───────────────────────────────

    /** Alle aktiven, mit dem Konto verknüpften Mitglieder (Familien teilen sich oft eine E-Mail-Adresse). */
    public static function members_for_user( $user_id ) {
        global $wpdb;
        if ( ! $user_id ) return [];
        $rows = $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}tb_members WHERE wp_user_id = %d AND status = 'active' ORDER BY last_name, first_name", $user_id ) );
        return array_map( fn( $r ) => TB_Security::decrypt_member( $r ), $rows ?: [] );
    }

    private static function resolve_member( $wanted_id = 0 ) {
        $list = self::members_for_user( get_current_user_id() );
        if ( ! $list ) return null;
        foreach ( $list as $m ) if ( (int) $m->id === (int) $wanted_id ) return $m;
        return $list[0];
    }

    // ── Anträge ───────────────────────────────────────────────────────

    public static function get_request( $id ) {
        global $wpdb;
        return $wpdb->get_row( $wpdb->prepare(
            "SELECT r.*, m.category_id FROM {$wpdb->prefix}tb_member_requests r LEFT JOIN {$wpdb->prefix}tb_members m ON m.id = r.member_id WHERE r.id = %d", $id ) );
    }

    public static function get_requests( $status = 'pending', $limit = 100, $member_ids = null ) {
        global $wpdb;
        $where = $status === 'pending' ? "status = 'pending'" : "status <> 'pending'";
        if ( is_array( $member_ids ) ) {
            if ( ! $member_ids ) return [];
            $where .= ' AND member_id IN (' . implode( ',', array_map( 'intval', $member_ids ) ) . ')';
        }
        return $wpdb->get_results( $wpdb->prepare(
            "SELECT r.*, m.first_name, m.last_name, m.category_id FROM {$wpdb->prefix}tb_member_requests r
             LEFT JOIN {$wpdb->prefix}tb_members m ON m.id = r.member_id
             WHERE {$where} ORDER BY r.id DESC LIMIT %d", $limit ) );
    }

    private static function insert_request( $member_id, $type, array $payload ) {
        global $wpdb;
        $wpdb->insert( $wpdb->prefix . 'tb_member_requests', [
            'member_id' => $member_id, 'type' => $type, 'payload' => wp_json_encode( $payload, JSON_UNESCAPED_UNICODE ), 'status' => 'pending',
        ] );
        return $wpdb->insert_id;
    }

    private static function pending_exists( $member_id, $type ) {
        global $wpdb;
        return (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}tb_member_requests WHERE member_id = %d AND type = %s AND status = 'pending'", $member_id, $type ) );
    }

    /** Antrag auf Änderung der Stammdaten (und optional der Bankverbindung). */
    public static function create_data_request( $member, array $in ) {
        if ( ! self::selfdata_enabled() ) return new WP_Error( 'off', __( 'Diese Funktion ist nicht verfügbar.', 'club-manager' ) );
        if ( self::pending_exists( $member->id, 'data' ) ) return new WP_Error( 'pending', __( 'Du hast bereits einen offenen Änderungswunsch. Bitte warte auf die Bearbeitung oder ziehe ihn zurück.', 'club-manager' ) );

        $fields = [];
        foreach ( self::DATA_FIELDS as $k => $label ) {
            if ( ! array_key_exists( $k, $in ) ) continue;
            $new = trim( wp_unslash( (string) $in[ $k ] ) );
            $new = in_array( $k, [ 'email', 'email2' ], true ) ? sanitize_email( $new ) : sanitize_text_field( $new );
            if ( strlen( $new ) > 190 ) return new WP_Error( 'len', $label . __( ' ist zu lang.', 'club-manager' ) );
            if ( in_array( $k, [ 'email', 'email2' ], true ) && $new !== '' && ! is_email( $new ) ) return new WP_Error( 'email', $label . __( ': bitte eine gültige E-Mail-Adresse angeben.', 'club-manager' ) );
            if ( $k === 'email' && $new === '' ) return new WP_Error( 'email', __( 'Die E-Mail-Adresse darf nicht leer sein.', 'club-manager' ) );
            if ( $k === 'zip' && $new !== '' && ! preg_match( '/^[0-9A-Za-z \-]{3,10}$/', $new ) ) return new WP_Error( 'zip', __( 'Bitte eine gültige PLZ angeben.', 'club-manager' ) );
            $old = (string) ( $member->$k ?? '' );
            if ( $new !== $old ) $fields[ $k ] = [ $old, $new ];
        }

        $bank = null;
        if ( self::bank_enabled() && trim( (string) ( $in['iban'] ?? '' ) ) !== '' ) {
            $iban   = self::normalize_iban( wp_unslash( $in['iban'] ) );
            $bic    = strtoupper( preg_replace( '/\s+/', '', sanitize_text_field( wp_unslash( $in['bic'] ?? '' ) ) ) );
            $holder = trim( sanitize_text_field( wp_unslash( $in['account_holder'] ?? '' ) ) );
            $same   = $iban === self::normalize_iban( $member->iban ?? '' ) && $bic === strtoupper( (string) ( $member->bic ?? '' ) ) && $holder === (string) ( $member->account_holder ?? '' );
            if ( ! $same ) {
                if ( ! self::valid_iban( $iban ) )  return new WP_Error( 'iban', __( 'Die IBAN ist ungültig. Bitte prüfe die Eingabe.', 'club-manager' ) );
                if ( $bic !== '' && ! preg_match( '/^[A-Z0-9]{8}([A-Z0-9]{3})?$/', $bic ) ) return new WP_Error( 'bic', __( 'Die BIC ist ungültig (8 oder 11 Zeichen) – sie kann auch leer bleiben.', 'club-manager' ) );
                if ( $holder === '' ) return new WP_Error( 'holder', __( 'Bitte den Kontoinhaber angeben.', 'club-manager' ) );
                if ( empty( $in['bank_consent'] ) ) return new WP_Error( 'consent', __( 'Bitte bestätige die Einzugsermächtigung für die neue Bankverbindung.', 'club-manager' ) );
                $bank = [ 'iban' => TB_Security::encrypt( $iban ), 'iban_masked' => self::mask_iban( $iban ), 'bic' => $bic,
                          'holder' => TB_Security::encrypt( $holder ), 'consent_at' => current_time( 'mysql' ) ];
            }
        }
        if ( ! $fields && ! $bank ) return new WP_Error( 'none', __( 'Es wurden keine Änderungen vorgenommen.', 'club-manager' ) );

        $id = self::insert_request( $member->id, 'data', [ 'fields' => $fields, 'bank' => $bank ] );
        self::notify_new( $id, $member, 'data' );
        return $id;
    }

    /** Selbstgemeldete Arbeitsstunden. */
    public static function create_hours_request( $member, array $in ) {
        if ( ! self::hours_enabled() ) return new WP_Error( 'off', __( 'Diese Funktion ist nicht verfügbar.', 'club-manager' ) );
        $date  = sanitize_text_field( wp_unslash( $in['date'] ?? '' ) );
        $hours = round( (float) str_replace( ',', '.', (string) ( $in['hours'] ?? 0 ) ), 2 );
        $text  = trim( sanitize_text_field( wp_unslash( $in['description'] ?? '' ) ) );
        $today = current_time( 'Y-m-d' );
        if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) return new WP_Error( 'date', __( 'Bitte ein gültiges Datum angeben.', 'club-manager' ) );
        if ( $date > $today ) return new WP_Error( 'future', __( 'Arbeitsstunden können nicht für die Zukunft gemeldet werden.', 'club-manager' ) );
        if ( $date < ( (int) date( 'Y', strtotime( $today ) ) - 1 ) . '-01-01' ) return new WP_Error( 'old', __( 'Das Datum liegt zu weit zurück.', 'club-manager' ) );
        if ( $hours <= 0 || $hours > self::hours_max() ) return new WP_Error( 'hours', sprintf( __( 'Bitte zwischen 0,25 und %s Stunden angeben.', 'club-manager' ), rtrim( rtrim( number_format( self::hours_max(), 2, ',', '' ), '0' ), ',' ) ) );
        if ( strlen( $text ) < 3 ) return new WP_Error( 'text', __( 'Bitte kurz beschreiben, was gemacht wurde.', 'club-manager' ) );
        if ( strlen( $text ) > 200 ) return new WP_Error( 'text', __( 'Die Beschreibung ist zu lang (max. 200 Zeichen).', 'club-manager' ) );
        if ( self::pending_exists( $member->id, 'hours' ) >= 10 ) return new WP_Error( 'many', __( 'Es liegen bereits 10 offene Meldungen vor – bitte warte auf die Bearbeitung.', 'club-manager' ) );

        $id = self::insert_request( $member->id, 'hours', [ 'date' => $date, 'hours' => $hours, 'description' => $text ] );
        self::notify_new( $id, $member, 'hours' );
        return $id;
    }

    public static function withdraw( $id, array $member_ids ) {
        global $wpdb;
        $r = self::get_request( $id );
        if ( ! $r || $r->status !== 'pending' || ! in_array( (int) $r->member_id, array_map( 'intval', $member_ids ), true ) ) return false;
        $wpdb->update( $wpdb->prefix . 'tb_member_requests', [ 'status' => 'withdrawn', 'decided_at' => current_time( 'mysql' ) ], [ 'id' => $r->id ] );
        return true;
    }

    // ── Bearbeitung durch Berechtigte ─────────────────────────────────

    public static function request_has_bank( $r ) {
        $p = json_decode( $r->payload, true );
        return ! empty( $p['bank'] );
    }

    public static function approve( $id, $approver_id ) {
        global $wpdb;
        $r = self::get_request( $id );
        if ( ! $r || $r->status !== 'pending' ) return new WP_Error( 'state', __( 'Der Antrag ist nicht mehr offen.', 'club-manager' ) );
        $row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}tb_members WHERE id = %d", $r->member_id ) );
        if ( ! $row ) return new WP_Error( 'member', __( 'Mitglied nicht gefunden.', 'club-manager' ) );
        $member = TB_Security::decrypt_member( $row );
        $p = json_decode( $r->payload, true ) ?: [];

        if ( $r->type === 'data' ) {
            $upd = [];
            foreach ( (array) ( $p['fields'] ?? [] ) as $k => $pair ) if ( isset( self::DATA_FIELDS[ $k ] ) ) $upd[ $k ] = $pair[1];
            if ( ! empty( $p['bank'] ) ) {
                $upd['iban']           = TB_Security::decrypt( $p['bank']['iban'] );
                $upd['bic']            = $p['bank']['bic'];
                $upd['account_holder'] = TB_Security::decrypt( $p['bank']['holder'] );
                // Bestehende Mandatsangaben unverändert lassen (sonst würde update() eine neue Referenz erzeugen).
                $upd['sepa_mandate'] = $member->sepa_mandate ?? '';
                if ( ! empty( $member->sepa_signed ) ) $upd['sepa_signed'] = $member->sepa_signed;
            }
            if ( $upd ) TB_Members::update( $member->id, $upd );
            if ( isset( $upd['email'] ) && ! empty( $member->wp_user_id ) && $upd['email'] !== '' && ! email_exists( $upd['email'] ) ) {
                wp_update_user( [ 'ID' => (int) $member->wp_user_id, 'user_email' => $upd['email'] ] );
            }
        } elseif ( $r->type === 'hours' ) {
            if ( class_exists( 'TB_Bank' ) && TB_Bank::fees_locked( $p['date'] ?? '' ) ) return new WP_Error( 'locked', TB_Bank::fees_locked_msg( $p['date'] ) );
            $wpdb->insert( $wpdb->prefix . 'tb_work_hours', [
                'member_id' => $member->id, 'date' => $p['date'], 'hours' => (float) $p['hours'],
                'description' => $p['description'], 'reference' => 'Selbstmeldung #' . $r->id,
                'confirmed_by' => $approver_id, 'confirmed_at' => current_time( 'mysql' ),
            ] );
            TB_Audit::log( 'update', 'member', $member->id, trim( $member->last_name . ', ' . $member->first_name ),
                [ 'Arbeitsstunden' => '+' . $p['hours'] . ' h am ' . $p['date'] . ' (Selbstmeldung genehmigt)' ] );
        }
        $wpdb->update( $wpdb->prefix . 'tb_member_requests', [ 'status' => 'approved', 'decided_by' => $approver_id, 'decided_at' => current_time( 'mysql' ) ], [ 'id' => $r->id ] );
        self::notify_decision( $r, $member, true, '' );
        return true;
    }

    public static function reject( $id, $approver_id, $note = '' ) {
        global $wpdb;
        $r = self::get_request( $id );
        if ( ! $r || $r->status !== 'pending' ) return new WP_Error( 'state', __( 'Der Antrag ist nicht mehr offen.', 'club-manager' ) );
        $note = substr( sanitize_text_field( $note ), 0, 250 );
        $wpdb->update( $wpdb->prefix . 'tb_member_requests', [ 'status' => 'rejected', 'decided_by' => $approver_id, 'decided_at' => current_time( 'mysql' ), 'decision_note' => $note ], [ 'id' => $r->id ] );
        $row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}tb_members WHERE id = %d", $r->member_id ) );
        if ( $row ) self::notify_decision( $r, TB_Security::decrypt_member( $row ), false, $note );
        return true;
    }

    /** Darf der Nutzer diesen Antrag sehen/bearbeiten? (Rechte je Antragsart, Bankdaten nur Administratoren, Kategorie-Einschränkung) */
    public static function user_can_handle( $r ) {
        if ( current_user_can( 'administrator' ) ) return true;
        $need = $r->type === 'hours' ? 'tb_manage_work_hours' : 'tb_manage_members';
        if ( ! TB_Roles::user_can( $need ) ) return false;
        if ( $r->type === 'data' && self::request_has_bank( $r ) ) return false;
        $cats = TB_Roles::get_helper_member_categories();
        return ! $cats || in_array( (int) ( $r->category_id ?? 0 ), $cats, true );
    }

    public static function pending_count_for_user() {
        global $wpdb;
        if ( current_user_can( 'administrator' ) ) return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}tb_member_requests WHERE status = 'pending'" );
        $n = 0;
        foreach ( self::get_requests( 'pending', 50 ) as $r ) {
            // Bankdaten-Anträge sieht ein Helfer nicht als "seine" Aufgabe
            if ( self::user_can_handle( $r ) ) $n++;
        }
        return $n;
    }

    // ── Benachrichtigungen ────────────────────────────────────────────

    private static function type_label( $type ) { return $type === 'hours' ? 'Arbeitsstunden-Meldung' : __( 'Änderung der Mitgliedsdaten', 'club-manager' ); }

    private static function notify_new( $id, $member, $type ) {
        $to = self::notify_emails();
        if ( ! $to ) return;
        wp_mail( $to, __( 'Neuer Antrag im Mitgliederbereich: ', 'club-manager' ) . self::type_label( $type ),
            sprintf( __( "%s hat im Mitgliederbereich einen Antrag gestellt (%s).\n\nBearbeiten: %s\n", 'club-manager' ), trim( $member->first_name . ' ' . $member->last_name ), self::type_label( $type ), admin_url( 'admin.php?page=tennis-requests' ) ) );
    }

    private static function notify_decision( $r, $member, $approved, $note ) {
        if ( empty( $member->email ) || ! is_email( $member->email ) ) return;
        $subject = $approved ? __( 'Dein Antrag wurde genehmigt', 'club-manager' ) : __( 'Dein Antrag wurde abgelehnt', 'club-manager' );
        $body = sprintf( __( "Hallo %s,\n\ndein Antrag (%s) wurde %s.\n", 'club-manager' ), $member->first_name, self::type_label( $r->type ), $approved ? 'genehmigt' : 'abgelehnt' );
        if ( ! $approved && $note ) $body .= __( "\nBegründung: ", 'club-manager' ) . $note . "\n";
        wp_mail( $member->email, $subject . ' – ' . get_bloginfo( 'name' ), $body . __( "\nViele Grüße\n", 'club-manager' ) . get_bloginfo( 'name' ) );
    }

    // ── Darstellung der Antragsinhalte (Backend) ──────────────────────

    /** Lesbare Zeilen für die Antragsliste; Bankdaten nur für Administratoren im Klartext. */
    public static function describe( $r, $reveal_bank = false ) {
        $p = json_decode( $r->payload, true ) ?: [];
        $lines = [];
        if ( $r->type === 'hours' ) {
            $lines[] = [ 'Datum', date_i18n( 'd.m.Y', strtotime( $p['date'] ) ) ];
            $lines[] = [ 'Stunden', number_format_i18n( (float) $p['hours'], 2 ) ];
            $lines[] = [ 'Tätigkeit', $p['description'] ];
            return $lines;
        }
        foreach ( (array) ( $p['fields'] ?? [] ) as $k => $pair ) $lines[] = [ self::DATA_FIELDS[ $k ] ?? $k, ( $pair[0] !== '' ? $pair[0] : '—' ) . ' → ' . ( $pair[1] !== '' ? $pair[1] : '—' ) ];
        if ( ! empty( $p['bank'] ) ) {
            $lines[] = [ 'Neue IBAN', $reveal_bank ? TB_Security::decrypt( $p['bank']['iban'] ) : $p['bank']['iban_masked'] . __( ' (nur Administratoren)', 'club-manager' ) ];
            if ( $reveal_bank ) {
                $lines[] = [ 'BIC', $p['bank']['bic'] ?: '—' ];
                $lines[] = [ 'Kontoinhaber', TB_Security::decrypt( $p['bank']['holder'] ) ];
            }
            $lines[] = [ 'Einzugsermächtigung bestätigt', date_i18n( 'd.m.Y H:i', strtotime( $p['bank']['consent_at'] ) ) ];
        }
        return $lines;
    }

    // ── Webseite: Mitgliederbereich ───────────────────────────────────

    private static function styles() {
        return '<style>.tb-portal{max-width:760px;margin:0 auto}.tb-portal h3{margin:22px 0 8px}.tb-portal .tbp-nav{display:flex;gap:8px;flex-wrap:wrap;margin:14px 0}'
            . '.tb-portal .tbp-nav a{padding:7px 14px;border:1px solid #ccc;border-radius:20px;text-decoration:none}.tb-portal .tbp-nav a.on{background:#2D6A3F;color:#fff;border-color:#2D6A3F}'
            . '.tb-portal label{display:block;margin:10px 0 3px;font-weight:600}.tb-portal input[type=text],.tb-portal input[type=email],.tb-portal input[type=date],.tb-portal input[type=number],.tb-portal select{width:100%;box-sizing:border-box;padding:8px;border:1px solid #bbb;border-radius:6px}'
            . '.tb-portal .tbp-row{display:flex;gap:12px;flex-wrap:wrap}.tb-portal .tbp-row>div{flex:1;min-width:140px}.tb-portal .tbp-btn{display:inline-block;margin-top:14px;padding:9px 18px;background:#2D6A3F;color:#fff;border:0;border-radius:6px;cursor:pointer;font-size:15px}'
            . '.tb-portal .tbp-btn.sec{background:#fff;color:#444;border:1px solid #bbb}.tb-portal .tbp-box{border:1px solid #ddd;border-radius:8px;padding:12px 16px;margin:12px 0;background:#fafafa}'
            . '.tb-portal .ok{background:#e7f6ea;border-color:#9bd3a6}.tb-portal .err{background:#fdecea;border-color:#f1aeb5}.tb-portal table{width:100%;border-collapse:collapse;font-size:14px}.tb-portal th,.tb-portal td{padding:6px 8px;border-bottom:1px solid #e5e5e5;text-align:left}'
            . '.tb-portal .muted{color:#666;font-size:13px}</style>';
    }

    private static function status_label( $s ) {
        return [ 'pending' => __( '⏳ wird geprüft', 'club-manager' ), 'approved' => '✅ genehmigt', 'rejected' => '❌ abgelehnt', 'withdrawn' => __( '↩️ zurückgezogen', 'club-manager' ) ][ $s ] ?? $s;
    }

    public static function shortcode() {
        $defects = class_exists( 'TB_Defects' ) && TB_Defects::portal_enabled();
        $minutes = class_exists( 'TB_Minutes' ) && TB_Minutes::portal_enabled();
        $docs    = class_exists( 'TB_Documents' ) && TB_Documents::portal_enabled();
        if ( ! self::active() && ! $defects && ! $minutes && ! $docs ) return '';    // ausgeschaltet = komplett unsichtbar
        $here = remove_query_arg( [ 'tbp_ok', 'tbp_err' ] );
        ob_start();
        echo self::styles() . '<div class="tb-portal">';

        if ( ! is_user_logged_in() ) {
            echo '<div class="tbp-box"><p>' . esc_html__( 'Bitte melde dich mit deinem Mitglieder-Zugang an.', 'club-manager' ) . '</p>';
            echo wp_login_form( [ 'echo' => false, 'redirect' => $here, 'label_username' => __( 'Benutzername oder E-Mail', 'club-manager' ), 'label_log_in' => __( 'Anmelden', 'club-manager' ) ] );
            echo '<p class="muted"><a href="' . esc_url( wp_lostpassword_url( $here ) ) . '">' . esc_html__( 'Passwort vergessen / erstmals festlegen', 'club-manager' ) . '</a></p></div></div>';
            return ob_get_clean();
        }

        $members = self::members_for_user( get_current_user_id() );
        if ( ! $members ) {
            echo '<div class="tbp-box">' . esc_html__( 'Dein Zugang ist (noch) keinem aktiven Mitglied zugeordnet. Bitte wende dich an den Verein.', 'club-manager' ) . '</div></div>';
            return ob_get_clean();
        }
        $member = $members[0];
        $wanted = isset( $_GET['tbm'] ) ? absint( $_GET['tbm'] ) : 0;
        foreach ( $members as $m ) if ( (int) $m->id === $wanted ) $member = $m;

        $tabs = [];
        if ( self::selfdata_enabled() ) $tabs['data']  = __( 'Meine Daten', 'club-manager' );
        if ( self::hours_enabled() )    $tabs['hours'] = __( 'Arbeitsstunden', 'club-manager' );
        if ( $defects )                 $tabs['defects'] = __( 'Mangel melden', 'club-manager' );
        if ( $minutes )                 $tabs['minutes'] = __( 'Protokolle', 'club-manager' );
        if ( $docs )                    $tabs['documents'] = __( 'Dokumente', 'club-manager' );
        $tab = sanitize_key( $_GET['tbp'] ?? '' );
        if ( ! isset( $tabs[ $tab ] ) ) $tab = array_key_first( $tabs );

        if ( ! empty( $_GET['tbp_ok'] ) )  echo '<div class="tbp-box ok">' . esc_html( urldecode( (string) $_GET['tbp_ok'] ) ) . '</div>';
        if ( ! empty( $_GET['tbp_err'] ) ) echo '<div class="tbp-box err">' . esc_html( urldecode( (string) $_GET['tbp_err'] ) ) . '</div>';
        if ( ! empty( $_GET['tbp_ok'] ) || ! empty( $_GET['tbp_err'] ) ) echo TB_Toast::frontend_script();   // zur Meldung scrollen, falls außerhalb des Sichtbaren

        echo '<p><strong>' . esc_html( trim( $member->first_name . ' ' . $member->last_name ) ) . '</strong>';
        if ( count( $members ) > 1 ) {
            echo ' &nbsp;<form method="get" style="display:inline"><input type="hidden" name="tbp" value="' . esc_attr( $tab ) . '"><select name="tbm" onchange="this.form.submit()" style="width:auto">';
            foreach ( $members as $m ) echo '<option value="' . (int) $m->id . '"' . ( (int) $m->id === (int) $member->id ? ' selected' : '' ) . '>' . esc_html( trim( $m->first_name . ' ' . $m->last_name ) ) . '</option>';
            echo '</select></form>';
        }
        echo '</p><div class="tbp-nav">';
        foreach ( $tabs as $k => $label ) echo '<a class="' . ( $k === $tab ? 'on' : '' ) . '" href="' . esc_url( add_query_arg( [ 'tbp' => $k, 'tbm' => $member->id ], $here ) ) . '">' . esc_html( $label ) . '</a>';
        echo '</div>';

        if ( $tab === 'data' )  echo self::render_data_tab( $member );
        if ( $tab === 'hours' ) echo self::render_hours_tab( $member );
        if ( $tab === 'defects' ) echo TB_Defects::portal_tab( $member );
        if ( $tab === 'minutes' ) echo TB_Minutes::portal_tab( $member );
        if ( $tab === 'documents' ) echo TB_Documents::portal_tab( $member );
        echo '</div>';
        return ob_get_clean();
    }

    private static function render_withdraw_form( $r, $member ) {
        return '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline">' . wp_nonce_field( 'tb_portal_withdraw', '_wpnonce', true, false )
             . '<input type="hidden" name="action" value="tb_portal_withdraw"><input type="hidden" name="request_id" value="' . (int) $r->id . '"><input type="hidden" name="member_id" value="' . (int) $member->id . '">'
             . '<button class="tbp-btn sec" style="margin:0;padding:3px 10px;font-size:13px">' . esc_html__( 'Zurückziehen', 'club-manager' ) . '</button></form>';
    }

    private static function member_requests( $member, $type, $limit = 8 ) {
        global $wpdb;
        return $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}tb_member_requests WHERE member_id = %d AND type = %s ORDER BY id DESC LIMIT %d", $member->id, $type, $limit ) );
    }

    private static function render_data_tab( $member ) {
        $h = '<p class="muted">' . esc_html__( 'Hier kannst du deine Kontaktdaten ändern. Die Änderung wird nach einer kurzen Prüfung durch den Verein übernommen.', 'club-manager' ) . '</p>';
        $reqs = self::member_requests( $member, 'data' );
        $open = array_values( array_filter( $reqs, fn( $r ) => $r->status === 'pending' ) );

        if ( $open ) {
            $h .= '<div class="tbp-box"><strong>' . esc_html__( 'Dein Änderungswunsch wird geprüft', 'club-manager' ) . '</strong><ul style="margin:8px 0 8px 18px">';
            foreach ( self::describe( $open[0], false ) as $l ) $h .= '<li>' . esc_html( $l[0] ) . ': ' . esc_html( $l[1] ) . '</li>';
            $h .= '</ul>' . self::render_withdraw_form( $open[0], $member ) . '</div>';
        } else {
            $h .= '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">' . wp_nonce_field( 'tb_portal_data', '_wpnonce', true, false )
                . '<input type="hidden" name="action" value="tb_portal_submit_data"><input type="hidden" name="member_id" value="' . (int) $member->id . '">';
            $h .= '<label>' . esc_html__( 'Straße und Hausnummer', 'club-manager' ) . '</label><input type="text" name="street" value="' . esc_attr( $member->street ?? '' ) . '" maxlength="190">';
            $h .= '<div class="tbp-row"><div style="flex:0 0 120px"><label>' . esc_html__( 'PLZ', 'club-manager' ) . '</label><input type="text" name="zip" value="' . esc_attr( $member->zip ?? '' ) . '" maxlength="10"></div>'
                . '<div><label>' . esc_html__( 'Ort', 'club-manager' ) . '</label><input type="text" name="city" value="' . esc_attr( $member->city ?? '' ) . '" maxlength="100"></div></div>';
            $h .= '<div class="tbp-row"><div><label>' . esc_html__( 'Telefon', 'club-manager' ) . '</label><input type="text" name="phone" value="' . esc_attr( $member->phone ?? '' ) . '"></div>'
                . '<div><label>' . esc_html__( 'Mobil', 'club-manager' ) . '</label><input type="text" name="mobile" value="' . esc_attr( $member->mobile ?? '' ) . '"></div></div>';
            $h .= '<div class="tbp-row"><div><label>' . esc_html__( 'E-Mail', 'club-manager' ) . '</label><input type="email" name="email" value="' . esc_attr( $member->email ?? '' ) . '"></div>'
                . '<div><label>' . esc_html__( '2. E-Mail (optional)', 'club-manager' ) . '</label><input type="email" name="email2" value="' . esc_attr( $member->email2 ?? '' ) . '"></div></div>';
            if ( self::bank_enabled() ) {
                $cur = self::mask_iban( $member->iban ?? '' );
                $h .= '<h3>' . esc_html__( 'Bankverbindung ändern (optional)', 'club-manager' ) . '</h3><p class="muted">' . ( $cur ? esc_html( sprintf( __( 'Aktuell hinterlegt: %s', 'club-manager' ), $cur ) ) . ' – ' : '' ) . esc_html__( 'Nur ausfüllen, wenn sich deine Bankverbindung ändert.', 'club-manager' ) . '</p>';
                $h .= '<label>IBAN</label><input type="text" name="iban" autocomplete="off" placeholder="DE00 0000 0000 0000 0000 00">'
                    . '<div class="tbp-row"><div><label>BIC (optional)</label><input type="text" name="bic" autocomplete="off"></div><div><label>' . esc_html__( 'Kontoinhaber', 'club-manager' ) . '</label><input type="text" name="account_holder" value="' . esc_attr( $member->account_holder ?? '' ) . '"></div></div>'
                    . '<label style="font-weight:400"><input type="checkbox" name="bank_consent" value="1"> ' . esc_html( sprintf( __( 'Ich ermächtige %s, Mitgliedsbeiträge von diesem Konto per SEPA-Lastschrift einzuziehen.', 'club-manager' ), get_bloginfo( 'name' ) ) ) . '</label>';
            }
            $h .= '<button class="tbp-btn" type="submit">' . esc_html__( 'Änderung beantragen', 'club-manager' ) . '</button></form>';
        }
        $past = array_filter( $reqs, fn( $r ) => $r->status !== 'pending' );
        if ( $past ) {
            $h .= '<h3>' . esc_html__( 'Bisherige Änderungswünsche', 'club-manager' ) . '</h3><table><tr><th>' . esc_html__( 'Datum', 'club-manager' ) . '</th><th>' . esc_html__( 'Status', 'club-manager' ) . '</th></tr>';
            foreach ( $past as $r ) $h .= '<tr><td>' . esc_html( date_i18n( 'd.m.Y', strtotime( $r->created_at ) ) ) . '</td><td>' . esc_html( self::status_label( $r->status ) . ( $r->decision_note ? ' – ' . $r->decision_note : '' ) ) . '</td></tr>';
            $h .= '</table>';
        }
        return $h;
    }

    private static function render_hours_tab( $member ) {
        global $wpdb;
        $year = (int) current_time( 'Y' );
        $done = TB_Members::get_work_hours( $member->id, $year );
        $req  = TB_Members::get_work_requirement( $member->category_id, $year );
        $h = '<p class="muted">' . esc_html__( 'Hier kannst du geleistete Arbeitsstunden melden. Sie werden nach Bestätigung durch den Verein angerechnet.', 'club-manager' ) . '</p>';
        $h .= '<div class="tbp-box">' . esc_html( sprintf( __( 'Angerechnet %d: %s Stunden', 'club-manager' ), $year, number_format_i18n( $done, 2 ) ) )
            . ( $req && (float) $req->required_hours > 0 ? esc_html( sprintf( __( ' (Soll: %s)', 'club-manager' ), number_format_i18n( (float) $req->required_hours, 2 ) ) ) : '' ) . '</div>';

        $h .= '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">' . wp_nonce_field( 'tb_portal_hours', '_wpnonce', true, false )
            . '<input type="hidden" name="action" value="tb_portal_submit_hours"><input type="hidden" name="member_id" value="' . (int) $member->id . '">'
            . '<div class="tbp-row"><div><label>' . esc_html__( 'Datum', 'club-manager' ) . '</label><input type="date" name="date" value="' . esc_attr( current_time( 'Y-m-d' ) ) . '" max="' . esc_attr( current_time( 'Y-m-d' ) ) . '" required></div>'
            . '<div><label>' . esc_html__( 'Stunden', 'club-manager' ) . '</label><input type="number" name="hours" step="0.25" min="0.25" max="' . esc_attr( self::hours_max() ) . '" required></div></div>'
            . '<label>' . esc_html__( 'Was wurde gemacht?', 'club-manager' ) . '</label><input type="text" name="description" maxlength="200" required placeholder="' . esc_attr__( 'z.B. Plätze abgezogen, Hecke geschnitten', 'club-manager' ) . '">'
            . '<button class="tbp-btn" type="submit">' . esc_html__( 'Stunden melden', 'club-manager' ) . '</button></form>';

        $reqs = self::member_requests( $member, 'hours', 15 );
        if ( $reqs ) {
            $h .= '<h3>' . esc_html__( 'Meine Meldungen', 'club-manager' ) . '</h3><table><tr><th>' . esc_html__( 'Datum', 'club-manager' ) . '</th><th>' . esc_html__( 'Std.', 'club-manager' ) . '</th><th>' . esc_html__( 'Tätigkeit', 'club-manager' ) . '</th><th>' . esc_html__( 'Status', 'club-manager' ) . '</th></tr>';
            foreach ( $reqs as $r ) {
                $p = json_decode( $r->payload, true ) ?: [];
                $h .= '<tr><td>' . esc_html( isset( $p['date'] ) ? date_i18n( 'd.m.Y', strtotime( $p['date'] ) ) : '' ) . '</td><td>' . esc_html( number_format_i18n( (float) ( $p['hours'] ?? 0 ), 2 ) ) . '</td><td>' . esc_html( $p['description'] ?? '' ) . '</td><td>'
                    . esc_html( self::status_label( $r->status ) . ( $r->decision_note ? ' – ' . $r->decision_note : '' ) ) . ( $r->status === 'pending' ? ' ' . self::render_withdraw_form( $r, $member ) : '' ) . '</td></tr>';
            }
            $h .= '</table>';
        }
        return $h;
    }

    // ── Formular-Handler (nur angemeldete Nutzer) ─────────────────────

    private static function back( $tab, $member_id, $result, $ok_text ) {
        $url = wp_get_referer() ?: home_url( '/' );
        $url = remove_query_arg( [ 'tbp_ok', 'tbp_err' ], $url );
        $args = [ 'tbp' => $tab, 'tbm' => $member_id ];
        if ( is_wp_error( $result ) ) $args['tbp_err'] = rawurlencode( $result->get_error_message() ); else $args['tbp_ok'] = rawurlencode( $ok_text );
        wp_safe_redirect( add_query_arg( $args, $url ) );
        exit;
    }

    public static function handle_submit_data() {
        check_admin_referer( 'tb_portal_data' );
        $m = self::resolve_member( absint( $_POST['member_id'] ?? 0 ) );
        if ( ! $m || ! self::selfdata_enabled() ) wp_die( __( 'Nicht verfügbar.', 'club-manager' ) );
        self::back( 'data', $m->id, self::create_data_request( $m, $_POST ), __( 'Danke! Dein Änderungswunsch wurde übermittelt und wird geprüft.', 'club-manager' ) );
    }

    public static function handle_submit_hours() {
        check_admin_referer( 'tb_portal_hours' );
        $m = self::resolve_member( absint( $_POST['member_id'] ?? 0 ) );
        if ( ! $m || ! self::hours_enabled() ) wp_die( __( 'Nicht verfügbar.', 'club-manager' ) );
        self::back( 'hours', $m->id, self::create_hours_request( $m, $_POST ), __( 'Danke! Deine Meldung wurde übermittelt und wird geprüft.', 'club-manager' ) );
    }

    public static function handle_withdraw() {
        check_admin_referer( 'tb_portal_withdraw' );
        $m = self::resolve_member( absint( $_POST['member_id'] ?? 0 ) );
        if ( ! $m || ! self::active() ) wp_die( __( 'Nicht verfügbar.', 'club-manager' ) );
        $ids = array_map( fn( $x ) => (int) $x->id, self::members_for_user( get_current_user_id() ) );
        $rid = absint( $_POST['request_id'] ?? 0 );
        $r0  = self::get_request( $rid );
        $ok  = self::withdraw( $rid, $ids );
        self::back( $r0 && $r0->type === 'hours' ? 'hours' : 'data', $m->id, $ok ? true : new WP_Error( 'x', __( 'Zurückziehen nicht möglich.', 'club-manager' ) ), __( 'Der Antrag wurde zurückgezogen.', 'club-manager' ) );
    }
}
