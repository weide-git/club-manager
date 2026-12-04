<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Import-Assistent für Mitgliederlisten (Excel .xlsx oder CSV) mit eigener Spaltenzuordnung.
 * Ablauf: 1. Datei hochladen → 2. Spalten zuordnen → 3. Kontrolle (inkl. Zuordnung der Mitgliedsarten) → 4. Import.
 * Die Datei wird nur kurz in einem gesperrten Ordner zwischengespeichert und nach dem Import gelöscht.
 * Der bisherige „Schnellimport“ (festes Spaltenformat) bleibt unverändert bestehen.
 */
class TB_Import {

    /** Zielfelder: Schlüssel => [ Bezeichnung, mögliche Spaltennamen (klein, ohne Leer-/Sonderzeichen) ] */
    const FIELDS = [
        'last_name'       => [ 'Nachname',                 [ 'nachname', 'familienname', 'name', 'lastname', 'surname' ] ],
        'first_name'      => [ 'Vorname',                  [ 'vorname', 'rufname', 'firstname', 'givenname' ] ],
        'birthdate'       => [ 'Geburtsdatum',             [ 'gebdatum', 'geburtsdatum', 'geboren', 'geburtstag', 'birthdate', 'dateofbirth' ] ],
        'gender'          => [ 'Geschlecht',               [ 'geschlecht', 'gender', 'sex' ] ],
        'street'          => [ 'Straße und Hausnummer',    [ 'strasse', 'straße', 'anschrift', 'adresse', 'street' ] ],
        'zip'             => [ 'PLZ',                      [ 'plz', 'postleitzahl', 'zip', 'zipcode' ] ],
        'city'            => [ 'Ort',                      [ 'ort', 'stadt', 'wohnort', 'city' ] ],
        'phone'           => [ 'Telefon',                  [ 'telefon', 'tel', 'handy', 'mobil', 'phone', 'mobile' ] ],
        'email'           => [ 'E-Mail',                   [ 'email', 'emailadresse', 'mail' ] ],
        'iban'            => [ 'IBAN',                     [ 'iban' ] ],
        'bic'             => [ 'BIC',                      [ 'bic', 'swift' ] ],
        'account_holder'  => [ 'Kontoinhaber',             [ 'kontoinhaber', 'inhaber', 'accountholder' ] ],
        'sepa_mandate'    => [ 'SEPA-Mandatsreferenz',     [ 'mandatsreferenz', 'mandat', 'sepamandat' ] ],
        'sepa_signed'     => [ 'Lastschrift seit / Mandat unterschrieben am', [ 'lastschriftseit', 'mandatsdatum', 'unterschriebenam' ] ],
        'entry_date'      => [ 'Eintrittsdatum',           [ 'eintritt', 'eintrittsdatum', 'mitgliedseit', 'entrydate' ] ],
        'exit_date'       => [ 'Austrittsdatum',           [ 'austritt', 'austrittsdatum', 'exitdate' ] ],
        'entry_reason'    => [ 'Eintrittsgrund',           [ 'grundeintritt', 'eintrittsgrund' ] ],
        'exit_reason'     => [ 'Austrittsgrund',           [ 'grundaustritt', 'austrittsgrund' ] ],
        'membership_type' => [ 'Mitgliedsart / Beitragsgruppe', [ 'mitgliedschaft', 'mitgliedsart', 'beitragsgruppe', 'kategorie', 'tarif', 'membershiptype' ] ],
        'member_number'   => [ 'Mitgliedsnummer',          [ 'idverketten', 'mitgliedsnummer', 'mitgliednr', 'mitgliedsnr', 'nummer', 'memberid' ] ],
        'notes'           => [ 'Bemerkung / Kommentar',    [ 'kommentar', 'bemerkung', 'notiz', 'notizen', 'anmerkung', 'notes' ] ],
        'annual_fee_plan' => [ 'Jahresbeitrag (Soll)',     [ 'beitrag', 'jahresbeitrag', 'beitragsoll', 'sollbeitrag' ] ],
        'annual_fee_is'   => [ 'Jahresbeitrag bezahlt (Ist)', [ 'beitragist', 'bezahlt', 'istbeitrag' ] ],
        'work_hours_done' => [ 'Geleistete Arbeitsstunden', [ 'arbeitsstunden', 'stunden', 'workhours' ] ],
    ];
    const REQUIRED = [ 'last_name', 'first_name' ];

    public static function init() {
        add_action( 'admin_post_tb_import_upload', [ __CLASS__, 'upload' ] );
        add_action( 'admin_post_tb_import_map',    [ __CLASS__, 'save_map' ] );
        add_action( 'admin_post_tb_import_run',    [ __CLASS__, 'run' ] );
        add_action( 'admin_post_tb_import_cancel', [ __CLASS__, 'cancel' ] );
    }

    // ── Hilfen ───────────────────────────────────────────────────────────
    private static function guard() {
        if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Keine Berechtigung' );
        check_admin_referer( 'tb_import_wizard' );
    }
    private static function go( array $args ) { wp_safe_redirect( add_query_arg( array_merge( [ 'page' => 'tennis-import' ], $args ), admin_url( 'admin.php' ) ) ); exit; }
    private static function dir() {
        $u = wp_upload_dir(); $d = trailingslashit( $u['basedir'] ) . 'club-manager-import';
        if ( ! is_dir( $d ) ) { wp_mkdir_p( $d ); @file_put_contents( $d . '/index.html', '' ); @file_put_contents( $d . '/.htaccess', "Require all denied\nDeny from all\n" ); }
        return $d;
    }
    public static function session( $token ) {
        $token = preg_replace( '/[^a-f0-9]/', '', (string) $token ); if ( strlen( $token ) < 16 ) return null;
        $s = get_transient( 'tb_imp_' . $token ); if ( ! is_array( $s ) || (int) ( $s['user'] ?? 0 ) !== get_current_user_id() || ! file_exists( $s['file'] ?? '' ) ) return null;
        $s['token'] = $token; return $s;
    }
    private static function save_session( $s ) { $t = $s['token']; unset( $s['token'] ); set_transient( 'tb_imp_' . $t, $s, 2 * HOUR_IN_SECONDS ); }
    private static function drop( $s ) { if ( $s ) { @unlink( $s['file'] ); delete_transient( 'tb_imp_' . $s['token'] ); } }
    public static function norm( $h ) { return preg_replace( '/[^a-z0-9äöüß]/u', '', mb_strtolower( (string) $h ) ); }

    /** Vorschlag für die Zuordnung der Spalten anhand der Überschriften. */
    public static function guess( array $headers ) {
        $out = []; $used = [];
        foreach ( $headers as $h ) {
            $n = self::norm( $h ); $hit = '';
            foreach ( self::FIELDS as $key => $def ) { if ( isset( $used[ $key ] ) ) continue; if ( in_array( $n, $def[1], true ) ) { $hit = $key; break; } }
            if ( $hit ) $used[ $hit ] = 1; $out[ $h ] = $hit;
        }
        return $out;
    }

    // ── Schritt 1: Hochladen ─────────────────────────────────────────────
    public static function upload() {
        self::guard();
        if ( ! (bool) TB_Database::get_setting( 'tcrw_import_enabled', 1 ) ) self::go( [ 'error' => rawurlencode( 'Import ist deaktiviert.' ) ] );
        $f = $_FILES['import_file'] ?? null;
        if ( ! $f || empty( $f['tmp_name'] ) || ! is_uploaded_file( $f['tmp_name'] ) ) self::go( [ 'error' => rawurlencode( 'Keine Datei hochgeladen.' ) ] );
        $ext = strtolower( pathinfo( (string) $f['name'], PATHINFO_EXTENSION ) );
        if ( ! in_array( $ext, [ 'xlsx', 'csv' ], true ) ) self::go( [ 'error' => rawurlencode( 'Bitte eine .xlsx- oder .csv-Datei hochladen (.xls bitte in Excel als .xlsx speichern).' ) ] );
        if ( (int) $f['size'] > 10 * MB_IN_BYTES ) self::go( [ 'error' => rawurlencode( 'Die Datei ist größer als 10 MB.' ) ] );
        $token = bin2hex( random_bytes( 16 ) ); $dest = self::dir() . '/' . $token . '.' . $ext;
        if ( ! move_uploaded_file( $f['tmp_name'], $dest ) ) self::go( [ 'error' => rawurlencode( 'Die Datei konnte nicht zwischengespeichert werden.' ) ] );
        $raw = TB_Members::read_raw( $dest, $ext );
        if ( is_wp_error( $raw ) || empty( $raw['headers'] ) || empty( $raw['rows'] ) ) { @unlink( $dest ); self::go( [ 'error' => rawurlencode( is_wp_error( $raw ) ? $raw->get_error_message() : 'Die Datei enthält keine Daten (Kopfzeile plus mindestens eine Zeile nötig).' ) ] ); }
        self::save_session( [ 'token' => $token, 'file' => $dest, 'ext' => $ext, 'name' => sanitize_file_name( $f['name'] ), 'user' => get_current_user_id(), 'step' => 'map' ] );
        self::go( [ 'step' => 'map', 't' => $token ] );
    }

    // ── Schritt 2: Spalten zuordnen ──────────────────────────────────────
    public static function save_map() {
        self::guard(); $s = self::session( $_POST['t'] ?? '' ); if ( ! $s ) self::go( [ 'error' => rawurlencode( 'Die Sitzung ist abgelaufen. Bitte die Datei erneut hochladen.' ) ] );
        $raw = TB_Members::read_raw( $s['file'], $s['ext'] ); if ( is_wp_error( $raw ) ) self::go( [ 'error' => rawurlencode( $raw->get_error_message() ) ] );
        $cols = []; $used = []; $in = (array) wp_unslash( $_POST['col'] ?? [] );
        foreach ( $raw['headers'] as $i => $h ) {
            $f = sanitize_key( $in[ $i ] ?? '' ); if ( $f === '' || ! isset( self::FIELDS[ $f ] ) ) continue;
            if ( isset( $used[ $f ] ) ) self::go( [ 'step' => 'map', 't' => $s['token'], 'error' => rawurlencode( sprintf( 'Das Feld „%s“ ist mehrfach zugeordnet. Bitte jedes Feld nur einer Spalte zuordnen.', self::FIELDS[ $f ][0] ) ) ] );
            $used[ $f ] = 1; $cols[ trim( $h ) ] = $f;
        }
        foreach ( self::REQUIRED as $req ) if ( ! isset( $used[ $req ] ) ) self::go( [ 'step' => 'map', 't' => $s['token'], 'error' => rawurlencode( sprintf( 'Bitte eine Spalte für „%s“ zuordnen.', self::FIELDS[ $req ][0] ) ) ] );
        $mode = in_array( $_POST['import_mode'] ?? '', [ 'update', 'update_only', 'new_only' ], true ) ? $_POST['import_mode'] : 'update';
        $s['map'] = [ 'columns' => $cols, 'ext' => $s['ext'] ]; $s['mode'] = $mode; $s['fees'] = ! empty( $_POST['import_fees'] ) ? 1 : 0; $s['wh'] = ! empty( $_POST['import_workhours'] ) ? 1 : 0; $s['step'] = 'check';
        self::save_session( $s ); self::go( [ 'step' => 'check', 't' => $s['token'] ] );
    }

    // ── Schritt 4: Import ────────────────────────────────────────────────
    public static function run() {
        self::guard(); $s = self::session( $_POST['t'] ?? '' ); if ( ! $s || empty( $s['map'] ) ) self::go( [ 'error' => rawurlencode( 'Die Sitzung ist abgelaufen. Bitte die Datei erneut hochladen.' ) ] );
        $cats = []; foreach ( (array) wp_unslash( $_POST['cat'] ?? [] ) as $k => $cid ) $cats[ (string) $k ] = absint( $cid );
        // Die Zeilen-Schlüssel der Auswahl kommen als Index; Werte-Liste aus der Datei erneut ermitteln
        $values = self::membership_values( $s ); $map = $s['map']; $map['categories'] = [];
        foreach ( $values as $i => $val ) $map['categories'][ $val ] = $cats[ (string) $i ] ?? 0;
        $res = TB_Members::import_excel( $s['file'], $s['mode'], (bool) $s['fees'], (bool) $s['wh'], $map );
        self::drop( $s );
        if ( is_wp_error( $res ) ) self::go( [ 'error' => rawurlencode( $res->get_error_message() ) ] );
        set_transient( 'tb_imp_result_' . get_current_user_id(), $res, HOUR_IN_SECONDS );
        if ( class_exists( 'TB_Audit' ) ) TB_Audit::log( 'member_import', 'members', 0, 'Import-Assistent', [ 'importiert' => $res['imported'], 'aktualisiert' => $res['updated'], 'übersprungen' => $res['skipped'] ] );
        $msg = sprintf( '%d importiert, %d aktualisiert, %d übersprungen', $res['imported'], $res['updated'], $res['skipped'] ); if ( ! empty( $res['errors'] ) ) $msg .= ', ' . count( $res['errors'] ) . ' Hinweis(e)';
        self::go( [ 'updated' => 1, 'msg' => rawurlencode( $msg ), 'result' => 1 ] );
    }

    public static function cancel() { self::guard(); self::drop( self::session( $_POST['t'] ?? '' ) ); self::go( [] ); }

    /** Verschiedene Werte der Spalte „Mitgliedsart“ in der Datei (für die Zuordnung zu den Mitgliedsarten). */
    public static function membership_values( $s ) {
        $col = array_search( 'membership_type', (array) ( $s['map']['columns'] ?? [] ), true ); if ( $col === false ) return [];
        $raw = TB_Members::read_raw( $s['file'], $s['ext'] ); if ( is_wp_error( $raw ) ) return [];
        $v = []; foreach ( $raw['rows'] as $r ) { $x = trim( (string) ( $r[ $col ] ?? '' ) ); if ( $x !== '' ) $v[ $x ] = 1; }
        return array_map( 'strval', array_keys( $v ) );
    }
}
