<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Kontoauszug-Import, Zahlungsabgleich und Kassenbuch – optionales Modul „bank“ (standardmäßig aus).
 *
 * - Import: CSV der Bank (Spalten werden erkannt), CAMT.053 (XML) und PayPal-CSV. Doppelte Zeilen werden beim erneuten
 *   Import erkannt und übersprungen.
 * - Abgleich: Eingänge werden offenen Beiträgen, Arbeitsstunden-Forderungen und Platzbuchungen zugeordnet (IBAN,
 *   E-Mail, Mitgliedsnummer, Name + exakter Betrag; Familien über „Bezahlt über“). Was nicht passt, bleibt „nicht zugeordnet“
 *   und kann von Hand zugeordnet werden (offene Posten, Spende, Kategorie, ignorieren). Vorschläge gelten erst nach
 *   Bestätigung – außer der Schalter „Sichere Treffer automatisch buchen“ ist an (Standard aus).
 * - Kassenbuch: jede Bewegung hat eine Zuordnung (Beitrag, Spende, Kategorie …); Belege hängen geschützt an der Buchung
 *   (tb_media, owner_type bank_tx). Anfangsbestände je Konto, Auswertung je Jahr.
 * - Kassenprüfung: Jahresübersicht, Stichprobe, Prüfpunkte, Ergebnis, Druckansicht (siehe TB_Bank::audit_*).
 * Abschalten löscht nichts.
 */
class TB_Bank {

    const SOURCES = [ 'bank' => 'Bankkonto', 'paypal' => 'PayPal', 'cash' => 'Barkasse' ];   // Arten von Konten
    public static $camt_iban = '';
    const TYPES   = [ 'fee' => 'Mitgliedsbeitrag', 'work' => 'Arbeitsstunden', 'mixed' => 'Beiträge & Arbeitsstunden', 'booking' => 'Platzbuchung', 'tab' => 'Getränke & Verzehr', 'event' => 'Veranstaltung', 'donation' => 'Spende', 'category' => '' ];
    /** Steuerliche Bereiche eines Vereins (Arbeitshilfe, keine Steuerberatung). */
    const SPHERES = [ 'ideell' => 'Ideeller Bereich', 'zweck' => 'Zweckbetrieb', 'wirtsch' => 'Wirtschaftlicher Geschäftsbetrieb', 'vermoegen' => 'Vermögensverwaltung', 'none' => 'Noch nicht festgelegt' ];
    /** Voreinstellung für die festen Zuordnungsarten (änderbar unter Einstellungen). */
    const SPHERE_DEFAULTS = [ 'fee' => 'ideell', 'work' => 'ideell', 'mixed' => 'ideell', 'donation' => 'ideell', 'booking' => 'zweck', 'tab' => 'wirtsch', 'event' => 'ideell' ];
    const CHECKS  = [
        'statements' => 'Kontoauszüge liegen lückenlos vor und die Salden stimmen',
        'receipts'   => 'Belege sind vollständig, geordnet und den Buchungen zuzuordnen',
        'cash'       => 'Der Kassenbestand stimmt mit dem Kassenbuch überein',
        'purpose'    => 'Einnahmen und Ausgaben entsprechen dem Vereinszweck und den Beschlüssen',
        'sums'       => 'Rechnerische Richtigkeit der Jahresübersicht',
    ];

    public static function init() {
        add_action( 'admin_post_tb_bank',        [ __CLASS__, 'handle' ] );
        TB_Bank_AI::init();
        add_action( 'admin_post_tb_bank_export', [ __CLASS__, 'export_csv' ] );
        add_action( 'admin_post_tb_audit',       [ __CLASS__, 'handle_audit' ] );
        add_action( 'admin_post_tb_audit_print', [ __CLASS__, 'audit_print' ] );
        add_action( 'admin_post_tb_cash_report', [ __CLASS__, 'report_print' ] );
        add_action( 'admin_post_tb_handover', [ __CLASS__, 'handover_print' ] );
        add_action( 'admin_post_tb_mark_booking_paid', [ __CLASS__, 'mark_booking_paid' ] );
        if ( is_admin() ) { self::migrate(); self::migrate_sphere(); }
    }

    /** Administratoren und Helfer mit dem Recht „Finanzen“ (Kassierer). */
    public static function can() { return current_user_can( 'administrator' ) || ( class_exists( 'TB_Roles' ) && TB_Roles::user_can( 'tb_manage_finance' ) ); }

    /** Nur lesen: Kassenprüfer (Recht „Finanzen ansehen“) sehen Kassenbuch und Belege und füllen das Prüfformular aus. */
    public static function can_view() { return self::can() || ( class_exists( 'TB_Roles' ) && TB_Roles::user_can( 'tb_view_finance' ) ); }

    // ── Konten ───────────────────────────────────────────────────────

    /** Einmalig beim Update auf 2.80: die drei bisherigen Konten anlegen, Buchungen zuordnen, Startsalden übernehmen. */
    public static function migrate() {
        global $wpdb;
        if ( TB_Database::get_setting( 'bank_accounts_v1', '0' ) === '1' ) return;
        $tx = self::t( 'tb_bank_tx' ); $au = self::t( 'tb_cash_audits' );
        if ( ! $wpdb->get_var( "SHOW TABLES LIKE '" . self::t( 'tb_bank_accounts' ) . "'" ) || ! $wpdb->get_var( "SHOW TABLES LIKE '{$tx}'" ) ) return;   // Tabellen kommen mit dem Datenbank-Update
        if ( ! in_array( 'account_id', (array) $wpdb->get_col( "SHOW COLUMNS FROM {$tx}" ), true ) ) $wpdb->query( "ALTER TABLE {$tx} ADD COLUMN account_id INT UNSIGNED DEFAULT NULL AFTER source" );
        if ( ! in_array( 'counted', (array) $wpdb->get_col( "SHOW COLUMNS FROM {$au}" ), true ) ) $wpdb->query( "ALTER TABLE {$au} ADD COLUMN counted TEXT" );
        $ids = []; $i = 0;
        foreach ( self::SOURCES as $k => $name ) {
            $v = TB_Database::get_setting( 'bank_start_' . $k, '' );
            $wpdb->insert( self::t( 'tb_bank_accounts' ), [ 'name' => $name, 'kind' => $k, 'start_balance' => $v === '' ? 0 : (float) $v, 'sort_order' => ++$i ] );
            $ids[ $k ] = (int) $wpdb->insert_id;
            $wpdb->query( $wpdb->prepare( "UPDATE {$tx} SET account_id = %d WHERE source = %s AND account_id IS NULL", $ids[ $k ], $k ) );
        }
        foreach ( (array) $wpdb->get_results( "SELECT id, counted_cash, counted_bank, counted_paypal FROM {$au}" ) as $r ) {
            $c = []; foreach ( [ 'cash', 'bank', 'paypal' ] as $k ) { $col = 'counted_' . $k; if ( $r->$col !== null ) $c[ $ids[ $k ] ] = (float) $r->$col; }
            if ( $c ) $wpdb->update( $au, [ 'counted' => wp_json_encode( $c ) ], [ 'id' => $r->id ] );
        }
        TB_Database::update_setting( 'bank_legacy_accounts', wp_json_encode( array_values( $ids ) ) );   // diese Konten behalten die bisherigen Prüfsummen (Duplikaterkennung)
        TB_Database::update_setting( 'bank_accounts_v1', '1' );
    }

    /** Einmalig beim Update auf 2.81: Spalte „Bereich“ bei den Kategorien; Getränke-Kategorien gelten als wirtschaftlicher Geschäftsbetrieb. */
    public static function migrate_sphere() {
        global $wpdb; $c = self::t( 'tb_bank_categories' );
        if ( TB_Database::get_setting( 'bank_sphere_v1', '0' ) === '1' ) return;
        if ( ! $wpdb->get_var( "SHOW TABLES LIKE '{$c}'" ) ) return;
        if ( ! in_array( 'sphere', (array) $wpdb->get_col( "SHOW COLUMNS FROM {$c}" ), true ) ) $wpdb->query( "ALTER TABLE {$c} ADD COLUMN sphere VARCHAR(10) NOT NULL DEFAULT '' AFTER kind" );
        $wpdb->query( "UPDATE {$c} SET sphere = 'wirtsch' WHERE sphere = '' AND name LIKE 'Getränke%'" );
        TB_Database::update_setting( 'bank_sphere_v1', '1' );
    }
    /** Bereich je Zuordnungsart (feste Arten) – Voreinstellung plus eigene Änderungen. */
    public static function sphere_defaults() {
        $d = json_decode( (string) TB_Database::get_setting( 'bank_sphere_defaults', '{}' ), true );
        $d = is_array( $d ) ? $d : []; $out = self::SPHERE_DEFAULTS;
        foreach ( $out as $k => $v ) if ( isset( $d[ $k ] ) && isset( self::SPHERES[ $d[ $k ] ] ) && $d[ $k ] !== 'none' ) $out[ $k ] = $d[ $k ];
        return $out;
    }
    /** HTML-Tabelle „nach steuerlichem Bereich“ für die Jahresübersicht (Bildschirm und Druck). */
    public static function spheres_html( array $sum ) {
        $h = '<table class="widefat striped" style="width:auto;min-width:520px"><thead><tr><th>Nach steuerlichem Bereich</th><th style="text-align:right">Einnahmen</th><th style="text-align:right">Ausgaben</th><th style="text-align:right">Ergebnis</th></tr></thead><tbody>';
        foreach ( self::SPHERES as $k => $label ) {
            $v = $sum['spheres'][ $k ] ?? null; if ( ! $v ) continue;
            $h .= '<tr><td>' . esc_html( $label ) . '</td><td style="text-align:right">' . esc_html( self::money( $v['in'] ) ) . '</td><td style="text-align:right">' . esc_html( self::money( $v['out'] ) ) . '</td><td style="text-align:right"><strong>' . esc_html( self::money( $v['in'] - $v['out'] ) ) . '</strong></td></tr>';
        }
        return $h . '</tbody></table><p class="description">Die Einteilung ist eine Arbeitshilfe für Kassierer und Steuerberater, keine Steuerberatung. Ob und ab welcher Höhe z. B. ein wirtschaftlicher Geschäftsbetrieb steuerpflichtig ist, bitte aktuell beim Finanzamt oder Steuerberater erfragen.</p>';
    }

    private static $acc_cache = null;
    /** Aktive Konten [ id => Objekt ] in Anzeigereihenfolge. $all = auch stillgelegte. */
    public static function accounts( $all = false ) {
        global $wpdb;
        if ( self::$acc_cache === null ) { self::$acc_cache = []; foreach ( (array) $wpdb->get_results( "SELECT * FROM " . self::t( 'tb_bank_accounts' ) . " ORDER BY sort_order, id" ) as $a ) self::$acc_cache[ (int) $a->id ] = $a; }
        return $all ? self::$acc_cache : array_filter( self::$acc_cache, fn( $a ) => (int) $a->active === 1 );
    }
    public static function account( $id ) { return self::accounts( true )[ (int) $id ] ?? null; }
    public static function account_name( $id ) { $a = self::account( $id ); return $a ? $a->name : '—'; }
    public static function default_account( $kind ) { foreach ( self::accounts() as $a ) if ( $a->kind === $kind ) return $a; return null; }
    private static function account_by_iban( $iban ) { $iban = self::iban_norm( $iban ); if ( $iban === '' ) return null; foreach ( self::accounts() as $a ) if ( self::iban_norm( $a->iban ) === $iban ) return $a; return null; }

    // ── Jahresabschluss (Festschreibung) ──────────────────────────────

    public static function closed_years() { $d = json_decode( (string) TB_Database::get_setting( 'bank_closed_years', '{}' ), true ); return is_array( $d ) ? $d : []; }
    /** Ist das Jahr (Zahl oder Datum Y-m-d) festgeschrieben? */
    public static function is_locked( $year_or_date ) { $y = (int) substr( (string) $year_or_date, 0, 4 ); return $y > 0 && isset( self::closed_years()[ $y ] ); }
    /** Optionale Sperre: Beiträge und Arbeitsstunden festgeschriebener Jahre nicht mehr ändern (Einstellung lock_fees_closed_years, Standard aus). */
    public static function fees_locked( $year_or_date ) { return (bool) TB_Database::get_setting( 'lock_fees_closed_years', 0 ) && self::is_locked( $year_or_date ); }
    public static function fees_locked_msg( $year_or_date ) { return 'Das Jahr ' . (int) substr( (string) $year_or_date, 0, 4 ) . ' ist festgeschrieben. Beiträge und Arbeitsstunden dieses Jahres können nicht mehr geändert werden.'; }
    public static function locked_message( $d ) { return self::locked_msg( $d ); }
    /** Für die KI-Belegerkennung: Buchung anlegen, ID oder 0. */
    public static function insert_manual( array $r ) { global $wpdb; return self::insert_tx( $r, sha1( 'manual|' . wp_generate_password( 24, false ) ) ) ? (int) $wpdb->insert_id : 0; }
    private static function locked_msg( $d ) { return 'Das Jahr ' . (int) substr( (string) $d, 0, 4 ) . ' ist festgeschrieben. Korrekturen bitte als neue Buchung im laufenden Jahr erfassen (Kassenbuch → Korrekturbuchung).'; }

    /** Jahr festschreiben. Gibt true oder Fehlertext zurück. */
    public static function close_year( $year ) {
        global $wpdb; $year = (int) $year;
        if ( self::is_locked( $year ) ) return 'Das Jahr ist bereits festgeschrieben.';
        if ( $year >= (int) current_time( 'Y' ) ) return 'Nur zurückliegende Jahre können festgeschrieben werden.';
        $sum = self::year_summary( $year );
        if ( $sum['unassigned'] ) return sprintf( 'Es sind noch %d Bewegung(en) des Jahres nicht zugeordnet.', $sum['unassigned'] );
        $snap = [ 'in' => $sum['total_in'], 'out' => $sum['total_out'], 'n' => count( $sum['rows'] ), 'accounts' => [] ];
        foreach ( $sum['accounts'] as $id => $a ) $snap['accounts'][ $id ] = [ 'open' => $a['open'], 'end' => $a['end'] ];
        $c = self::closed_years(); $u = wp_get_current_user();
        $c[ $year ] = [ 'at' => current_time( 'mysql' ), 'by' => $u->display_name ?: $u->user_login, 'snapshot' => $snap ];
        TB_Database::update_setting( 'bank_closed_years', wp_json_encode( $c ) );
        if ( class_exists( 'TB_Audit' ) ) TB_Audit::log( 'bank_year_close', 'bank_year', $year, 'Jahr ' . $year . ' festgeschrieben', $snap );
        return true;
    }
    public static function reopen_year( $year, $reason ) {
        $year = (int) $year; $c = self::closed_years();
        if ( ! isset( $c[ $year ] ) ) return 'Das Jahr ist nicht festgeschrieben.';
        if ( trim( (string) $reason ) === '' ) return 'Bitte eine Begründung angeben.';
        unset( $c[ $year ] ); TB_Database::update_setting( 'bank_closed_years', wp_json_encode( $c ) );
        if ( class_exists( 'TB_Audit' ) ) TB_Audit::log( 'bank_year_open', 'bank_year', $year, 'Jahr ' . $year . ' wieder geöffnet', [ 'grund' => sanitize_text_field( $reason ) ] );
        return true;
    }
    /** Korrekturbuchungen zu einer Buchung. */
    public static function corrections( $id ) { global $wpdb; return (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM " . self::t( 'tb_bank_tx' ) . " WHERE note = %s ORDER BY tx_date", 'Korrektur zu Buchung #' . (int) $id ) ); }

    public static function active() { return class_exists( 'TB_Modules' ) && TB_Modules::enabled( 'bank' ); }
    public static function auto_book() { return TB_Database::get_setting( 'bank_auto_book', '0' ) === '1'; }

    private static function t( $n ) { global $wpdb; return $wpdb->prefix . $n; }
    private static function guard( $nonce ) {
        if ( ! self::can() ) wp_die( 'Keine Berechtigung.', '', [ 'response' => 403 ] );
        check_admin_referer( $nonce );
    }
    private static function back( array $args = [] ) { wp_safe_redirect( add_query_arg( array_merge( [ 'page' => 'tennis-bank' ], $args ), admin_url( 'admin.php' ) ) ); exit; }

    // ── Kategorien und Regeln ────────────────────────────────────────

    public static function ensure_categories() {
        global $wpdb;
        if ( TB_Database::get_setting( 'bank_cats_seeded', '0' ) === '1' ) return;
        $defaults = [
            [ 'Getränke / Verkauf', 'income' ], [ 'Zuschüsse', 'income' ], [ 'Veranstaltungen (Einnahmen)', 'income' ], [ 'Sonstige Einnahmen', 'income' ],
            [ 'Getränke / Einkauf', 'expense' ], [ 'Platzpflege & Instandhaltung', 'expense' ], [ 'Energie & Wasser', 'expense' ], [ 'Versicherungen & Verbandsbeiträge', 'expense' ],
            [ 'Material & Geräte', 'expense' ], [ 'Trainer & Übungsleiter', 'expense' ], [ 'Bank- und PayPal-Gebühren', 'expense' ], [ 'Sonstige Ausgaben', 'expense' ],
            [ 'Umbuchung (PayPal ↔ Bank ↔ Kasse)', 'transfer' ],
        ];
        $i = 0; foreach ( $defaults as [ $n, $k ] ) $wpdb->insert( self::t( 'tb_bank_categories' ), [ 'name' => $n, 'kind' => $k, 'sphere' => stripos( $n, 'Getränke' ) === 0 ? 'wirtsch' : '', 'sort_order' => ++$i ] );
        TB_Database::update_setting( 'bank_cats_seeded', '1' );
    }

    public static function categories( $kind = '' ) {
        global $wpdb; self::ensure_categories();
        $w = $kind ? $wpdb->prepare( 'AND kind = %s', $kind ) : '';
        return $wpdb->get_results( "SELECT * FROM " . self::t( 'tb_bank_categories' ) . " WHERE active = 1 {$w} ORDER BY FIELD(kind,'income','expense','transfer'), sort_order, name" );
    }
    public static function category( $id ) { global $wpdb; return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM " . self::t( 'tb_bank_categories' ) . " WHERE id = %d", $id ) ); }
    private static function fee_category_id() {
        global $wpdb; foreach ( self::categories( 'expense' ) as $c ) if ( stripos( $c->name, 'gebühr' ) !== false ) return (int) $c->id; return null;
    }

    // ── Hilfsfunktionen ──────────────────────────────────────────────

    public static function money( $v ) { return number_format( (float) $v, 2, ',', '.' ) . ' €'; }
    public static function norm( $s ) {
        $s = mb_strtolower( (string) $s, 'UTF-8' );
        $s = strtr( $s, [ 'ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss', 'é' => 'e', 'è' => 'e', 'á' => 'a', 'à' => 'a', 'ó' => 'o', 'ñ' => 'n', 'ç' => 'c' ] );
        return trim( preg_replace( '/[^a-z0-9]+/', ' ', $s ) );
    }
    public static function iban_norm( $s ) { return strtoupper( preg_replace( '/[^A-Za-z0-9]/', '', (string) $s ) ); }

    public static function parse_amount( $raw ) {
        $s = trim( str_replace( [ "\xC2\xA0", ' ', '€', 'EUR' ], '', (string) $raw ) );
        if ( $s === '' ) return null;
        $neg = false;
        if ( substr( $s, -1 ) === '-' ) { $neg = true; $s = substr( $s, 0, -1 ); }
        if ( preg_match( '/^\((.*)\)$/', $s, $m ) ) { $neg = true; $s = $m[1]; }
        $c = strrpos( $s, ',' ); $d = strrpos( $s, '.' );
        if ( $c !== false && $d !== false ) $s = $c > $d ? str_replace( ',', '.', str_replace( '.', '', $s ) ) : str_replace( ',', '', $s );
        elseif ( $c !== false ) $s = str_replace( ',', '.', $s );
        if ( ! preg_match( '/^[+-]?\d+(\.\d+)?$/', $s ) ) return null;
        $v = round( (float) $s, 2 );
        return $neg ? -abs( $v ) : $v;
    }

    public static function parse_date( $raw ) {
        $s = trim( (string) $raw );
        if ( preg_match( '/^(\d{1,2})\.(\d{1,2})\.(\d{4})/', $s, $m ) ) return checkdate( (int) $m[2], (int) $m[1], (int) $m[3] ) ? sprintf( '%04d-%02d-%02d', $m[3], $m[2], $m[1] ) : null;
        if ( preg_match( '/^(\d{1,2})\.(\d{1,2})\.(\d{2})\b/', $s, $m ) ) { $y = 2000 + (int) $m[3]; return checkdate( (int) $m[2], (int) $m[1], $y ) ? sprintf( '%04d-%02d-%02d', $y, $m[2], $m[1] ) : null; }
        if ( preg_match( '/^(\d{4})-(\d{2})-(\d{2})/', $s, $m ) ) return checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) ? "$m[1]-$m[2]-$m[3]" : null;
        if ( preg_match( '/^(\d{1,2})\/(\d{1,2})\/(\d{4})/', $s, $m ) ) return checkdate( (int) $m[2], (int) $m[1], (int) $m[3] ) ? sprintf( '%04d-%02d-%02d', $m[3], $m[2], $m[1] ) : null;
        return null;
    }

    // ── Import ───────────────────────────────────────────────────────

    /** Datei einlesen. Gibt [ hinzugefügt, doppelt, übersprungen, Fehlertext ] zurück. */
    public static function import_file( $tmp, $name, $account_id ) {
        $chosen = self::account( $account_id );
        if ( ! $chosen || ! $chosen->active ) return [ 0, 0, 0, 0, 'Bitte ein Konto wählen.' ];
        $source = $chosen->kind === 'cash' ? 'bank' : $chosen->kind;
        self::$camt_iban = '';
        $raw = @file_get_contents( $tmp );
        if ( $raw === false || $raw === '' ) return [ 0, 0, 0, 0, 'Die Datei ist leer oder nicht lesbar.' ];
        if ( strlen( $raw ) > 8 * 1024 * 1024 ) return [ 0, 0, 0, 0, 'Die Datei ist zu groß (höchstens 8 MB).' ];
        $raw = preg_replace( '/^\xEF\xBB\xBF/', '', $raw );
        $ext = strtolower( pathinfo( (string) $name, PATHINFO_EXTENSION ) );
        if ( $ext === 'xml' || strpos( ltrim( substr( $raw, 0, 400 ) ), '<' ) === 0 ) {
            [ $rows, $skipped, $err ] = self::parse_camt( $raw );
        } else {
            if ( ! mb_check_encoding( $raw, 'UTF-8' ) ) $raw = mb_convert_encoding( $raw, 'UTF-8', 'Windows-1252' );
            [ $rows, $skipped, $err ] = self::parse_csv( $raw, $source );
        }
        if ( $err ) return [ 0, 0, $skipped, 0, $err ];
        // bei PayPal-CSV ist die Quelle eindeutig
        // Konto bestimmen: CAMT über die IBAN im Auszug, PayPal-Datei → PayPal-Konto, sonst das gewählte
        $acc = $chosen;
        if ( self::$camt_iban !== '' && ( $m = self::account_by_iban( self::$camt_iban ) ) ) $acc = $m;
        elseif ( $rows && ( $rows[0]['source'] ?? '' ) === 'paypal' && $acc->kind !== 'paypal' ) { $acc = self::default_account( 'paypal' ); if ( ! $acc ) return [ 0, 0, 0, 0, 'Für PayPal-Dateien bitte zuerst unter Einstellungen ein PayPal-Konto anlegen.' ]; }
        $legacy = json_decode( (string) TB_Database::get_setting( 'bank_legacy_accounts', '[]' ), true ) ?: [];
        $pre = in_array( (int) $acc->id, array_map( 'intval', $legacy ), true ) ? '' : 'acc' . (int) $acc->id . '|';   // Konten der Vorversion behalten ihre Prüfsummen
        $added = 0; $dups = 0; $locked = 0; $seen = [];
        foreach ( $rows as $r ) {
            if ( self::is_locked( $r['date'] ) ) { $locked++; continue; }
            $r['source'] = $acc->kind; $r['account_id'] = (int) $acc->id;
            $key = $pre . ( $r['hash_key'] ?? ( $r['source'] . '|' . $r['date'] . '|' . number_format( $r['amount'], 2, '.', '' ) . '|' . self::iban_norm( $r['iban'] ) . '|' . self::norm( $r['counterparty'] ) . '|' . self::norm( $r['purpose'] ) ) );
            $seen[ $key ] = ( $seen[ $key ] ?? 0 ) + 1;
            $hash = sha1( $key . '#' . $seen[ $key ] );
            $res = self::insert_tx( $r, $hash );
            if ( $res === true ) $added++; else $dups++;
        }
        if ( $added ) { self::match_new(); }
        return [ $added, $dups, $skipped + $locked, $locked, '' ];
    }

    private static function insert_tx( array $r, $hash ) {
        global $wpdb;
        $n = $wpdb->query( $wpdb->prepare(
            "INSERT IGNORE INTO " . self::t( 'tb_bank_tx' ) . " (source, account_id, tx_date, amount, counterparty, iban, purpose, tx_hash, status, match_type, category_id, note, created_by)
             VALUES (%s, NULLIF(%d,0), %s, %f, %s, %s, %s, %s, %s, %s, NULLIF(%d,0), %s, %d)",
            $r['source'], (int) ( $r['account_id'] ?? 0 ), $r['date'], $r['amount'], mb_substr( (string) $r['counterparty'], 0, 190 ), mb_substr( self::iban_norm( $r['iban'] ?? '' ), 0, 40 ), (string) $r['purpose'], $hash,
            $r['status'] ?? 'new', $r['match_type'] ?? '', (int) ( $r['category_id'] ?? 0 ), mb_substr( (string) ( $r['note'] ?? '' ), 0, 255 ), get_current_user_id()
        ) );
        return (bool) $n;
    }

    private static function header_key( $h ) {
        $h = mb_strtolower( trim( (string) $h ), 'UTF-8' );
        $h = strtr( $h, [ 'ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss' ] );
        return preg_replace( '/[^a-z0-9]+/', '', $h );
    }

    private static function csv_rows( $raw ) {
        $lines = preg_split( '/\r\n|\n|\r/', $raw, 40 );
        $best = ';'; $max = -1;
        foreach ( [ ';', ',', "\t" ] as $d ) { $c = 0; foreach ( array_slice( $lines, 0, 25 ) as $l ) $c += substr_count( $l, $d ); if ( $c > $max ) { $max = $c; $best = $d; } }
        $fh = fopen( 'php://temp', 'r+' ); fwrite( $fh, $raw ); rewind( $fh );
        $rows = []; while ( ( $r = fgetcsv( $fh, 0, $best, '"' ) ) !== false ) { if ( $r === [ null ] ) continue; $rows[] = $r; }
        fclose( $fh );
        return $rows;
    }

    /** Bank- oder PayPal-CSV. */
    public static function parse_csv( $raw, $source ) {
        $rows = self::csv_rows( $raw );
        $hi = -1; $col = [];
        foreach ( $rows as $i => $r ) {
            $keys = array_map( [ __CLASS__, 'header_key' ], $r );
            $map = [];
            foreach ( $keys as $ci => $k ) {
                if ( $k === '' ) continue;
                if ( ! isset( $map['date'] ) && preg_match( '/^(buchungstag|buchungsdatum|buchung|bookingdate|datum|date|valuta|valutadatum|wertstellung)$/', $k ) ) $map['date'] = $ci;
                elseif ( ! isset( $map['valuta'] ) && preg_match( '/^(valuta|valutadatum|wertstellung)$/', $k ) ) $map['valuta'] = $ci;
                if ( ! isset( $map['amount'] ) && preg_match( '/^(betrag|betrageur|betragineur|umsatz|umsatzeur|amount|brutto|gross)$/', $k ) ) $map['amount'] = $ci;
                if ( ! isset( $map['soll'] ) && preg_match( '/^(soll|sollbetrag|belastung)$/', $k ) ) $map['soll'] = $ci;
                if ( ! isset( $map['haben'] ) && preg_match( '/^(haben|habenbetrag|gutschrift)$/', $k ) ) $map['haben'] = $ci;
                if ( ! isset( $map['name_in'] ) && strpos( $k, 'zahlungspflichtig' ) === 0 ) $map['name_in'] = $ci;
                if ( ! isset( $map['name_out'] ) && strpos( $k, 'zahlungsempfaenger' ) === 0 ) $map['name_out'] = $ci;
                if ( ! isset( $map['name'] ) && ( preg_match( '/(beguenstigt|zahlungspflichtig|auftraggeber|zahlungsbeteiligt|empfaenger|^name$|^namedeszahlers|payee|counterparty)/', $k ) ) ) $map['name'] = $ci;
                if ( ! isset( $map['iban'] ) && strpos( $k, 'iban' ) !== false ) $map['iban'] = $ci;
                if ( preg_match( '/(verwendungszweck|mitteilung|zweck|betreff|purpose|reference|subject)/', $k ) ) $map['purpose'][] = $ci;
                if ( ! isset( $map['text'] ) && preg_match( '/^(buchungstext|umsatzart|typ|type)$/', $k ) ) $map['text'] = $ci;
                if ( ! isset( $map['txid'] ) && preg_match( '/^(transaktionscode|transactionid|transaktionsnummer)$/', $k ) ) $map['txid'] = $ci;
                if ( ! isset( $map['status'] ) && $k === 'status' ) $map['status'] = $ci;
                if ( ! isset( $map['fee'] ) && preg_match( '/^(gebuehr|fee)$/', $k ) ) $map['fee'] = $ci;
                if ( ! isset( $map['currency'] ) && preg_match( '/^(waehrung|currency)$/', $k ) ) $map['currency'] = $ci;
                if ( ! isset( $map['email'] ) && preg_match( '/^(absenderemailadresse|fromemailaddress|emaildesabsenders)$/', $k ) ) $map['email'] = $ci;
                if ( ! isset( $map['note'] ) && preg_match( '/^(hinweis|note)$/', $k ) ) $map['note'] = $ci;
            }
            if ( isset( $map['date'] ) && ( isset( $map['amount'] ) || isset( $map['haben'] ) ) ) { $hi = $i; $col = $map; break; }
        }
        if ( $hi < 0 ) return [ [], 0, 'Die Spalten „Datum“ und „Betrag“ wurden nicht gefunden. Bitte die Datei direkt aus dem Online-Banking als CSV exportieren (die erste Zeile mit den Spaltennamen darf nicht fehlen).' ];
        $is_pp = isset( $col['txid'] );
        $out = []; $skipped = 0;
        $fee_cat = self::fee_category_id();
        foreach ( array_slice( $rows, $hi + 1 ) as $r ) {
            $get = fn( $k ) => isset( $col[ $k ] ) ? trim( (string) ( $r[ $col[ $k ] ] ?? '' ) ) : '';
            $date = self::parse_date( $get( 'date' ) );
            if ( ! $date && isset( $col['valuta'] ) ) $date = self::parse_date( $get( 'valuta' ) );
            if ( isset( $col['amount'] ) ) $amt = self::parse_amount( $get( 'amount' ) );
            else { $h = self::parse_amount( $get( 'haben' ) ); $s = self::parse_amount( $get( 'soll' ) ); $amt = ( $h || $s ) ? round( (float) $h - abs( (float) $s ), 2 ) : null; }
            if ( ! $date || $amt === null || $amt == 0 ) { if ( implode( '', $r ) !== '' ) $skipped++; continue; }
            $purpose = []; foreach ( (array) ( $col['purpose'] ?? [] ) as $ci ) { $v = trim( (string) ( $r[ $ci ] ?? '' ) ); if ( $v !== '' && ! in_array( $v, $purpose, true ) ) $purpose[] = $v; }
            $purpose = trim( preg_replace( '/\s+/', ' ', implode( ' ', $purpose ) ) );
            if ( $is_pp ) {
                $st = self::norm( $get( 'status' ) );
                if ( $st !== '' && ! in_array( $st, [ 'abgeschlossen', 'completed', 'erledigt' ], true ) ) { $skipped++; continue; }
                $cur = strtoupper( $get( 'currency' ) ); if ( $cur !== '' && $cur !== 'EUR' ) { $skipped++; continue; }
                $type = self::norm( $get( 'text' ) );
                $mail = $get( 'email' ); if ( $mail !== '' ) $purpose = trim( $purpose . ' ' . $mail );
                $note = $get( 'note' ); if ( $note !== '' && strpos( $purpose, $note ) === false ) $purpose = trim( $purpose . ' ' . $note );
                $id = $get( 'txid' );
                $row = [ 'source' => 'paypal', 'date' => $date, 'amount' => $amt, 'counterparty' => $get( 'name' ), 'iban' => '', 'purpose' => $purpose, 'hash_key' => 'paypal|' . $id ];
                if ( preg_match( '/(abbuchung|abhebung|withdraw|auszahlung|bankgutschrift|bank deposit|waehrungsumrechnung|conversion)/', $type ) ) {
                    $row['status'] = 'ignored'; $row['note'] = 'Umbuchung/Auszahlung – nicht als Ausgabe gezählt';
                }
                $out[] = $row;
                $fee = self::parse_amount( $get( 'fee' ) );
                if ( $fee && abs( $fee ) > 0 && ( $row['status'] ?? '' ) !== 'ignored' ) {
                    $out[] = [ 'source' => 'paypal', 'date' => $date, 'amount' => -abs( $fee ), 'counterparty' => 'PayPal', 'iban' => '', 'purpose' => 'PayPal-Gebühr ' . $id,
                        'hash_key' => 'paypal|' . $id . '|fee', 'status' => $fee_cat ? 'booked' : 'new', 'match_type' => $fee_cat ? 'category' : '', 'category_id' => $fee_cat ];
                }
                continue;
            }
            if ( isset( $col['status'] ) && strpos( self::norm( $get( 'status' ) ), 'vorgemerkt' ) !== false ) { $skipped++; continue; }   // noch nicht gebucht
            $name = isset( $col['name_in'], $col['name_out'] ) ? $get( $amt > 0 ? 'name_in' : 'name_out' ) : $get( 'name' );
            $out[] = [ 'date' => $date, 'amount' => $amt, 'counterparty' => $name, 'iban' => $get( 'iban' ), 'purpose' => $purpose ];
        }
        if ( ! $out ) return [ [], $skipped, 'In der Datei wurden keine Buchungen gefunden.' ];
        return [ $out, $skipped, '' ];
    }

    /** CAMT.053 / CAMT.052 (XML). */
    public static function parse_camt( $xml ) {
        if ( ! class_exists( 'DOMDocument' ) ) return [ [], 0, 'Dem Server fehlt die PHP-Erweiterung DOM (XML).' ];
        $dom = new DOMDocument();
        $prev = libxml_use_internal_errors( true );
        $ok = $dom->loadXML( $xml, LIBXML_NONET | LIBXML_NOBLANKS );
        libxml_clear_errors(); libxml_use_internal_errors( $prev );
        if ( ! $ok ) return [ [], 0, 'Die XML-Datei konnte nicht gelesen werden.' ];
        $xp = new DOMXPath( $dom );
        $q = function ( $path, $ctx = null ) use ( $xp ) {
            $path = preg_replace_callback( '#(?<=/|^|\.//)([A-Za-z][A-Za-z0-9]*)#', fn( $m ) => "*[local-name()='{$m[1]}']", $path );
            $nl = $ctx ? $xp->query( $path, $ctx ) : $xp->query( $path );
            return $nl ?: new DOMNodeList();
        };
        $first = function ( $path, $ctx = null ) use ( $q ) { $nl = $q( $path, $ctx ); return $nl->length ? trim( $nl->item( 0 )->textContent ) : ''; };
        self::$camt_iban = self::iban_norm( $first( '//Stmt/Acct/Id/IBAN', null ) ?: $first( '//Rpt/Acct/Id/IBAN', null ) );
        $entries = $q( '//Ntry' );
        if ( ! $entries->length ) return [ [], 0, 'Keine Buchungen (Ntry) in der Datei gefunden – ist es eine CAMT-Kontoauszugsdatei?' ];
        $out = []; $skipped = 0;
        foreach ( $entries as $e ) {
            $amt = self::parse_amount( $first( './Amt', $e ) );
            $ind = $first( './CdtDbtInd', $e );
            $date = self::parse_date( $first( './BookgDt/Dt', $e ) ?: substr( $first( './BookgDt/DtTm', $e ), 0, 10 ) ?: $first( './ValDt/Dt', $e ) );
            if ( $amt === null || ! $date ) { $skipped++; continue; }
            $sign = $ind === 'DBIT' ? -1 : 1;
            if ( strtolower( $first( './RvslInd', $e ) ) === 'true' ) $sign = -$sign;
            $tds = $q( './NtryDtls/TxDtls', $e );
            $multi = $tds->length > 1;
            $list = $tds->length ? iterator_to_array( $tds ) : [ $e ];
            foreach ( $list as $td ) {
                $a = abs( $amt );
                if ( $multi ) { $x = self::parse_amount( $first( './AmtDtls/TxAmt/Amt', $td ) ?: $first( './Amt', $td ) ); if ( $x === null ) { $multi = false; $list = [ $td ]; } else $a = abs( $x ); }
                $incoming = $sign > 0;
                $party = $incoming ? 'Dbtr' : 'Cdtr'; $acct = $incoming ? 'DbtrAcct' : 'CdtrAcct';
                $name = $first( "./RltdPties/{$party}/Nm", $td ) ?: $first( "./RltdPties/{$party}/Pty/Nm", $td ) ?: $first( './RltdPties//Nm', $td );
                $iban = $first( "./RltdPties/{$acct}/Id/IBAN", $td );
                $parts = []; foreach ( $q( './RmtInf/Ustrd', $td ) as $u ) $parts[] = trim( $u->textContent );
                $purpose = trim( implode( ' ', $parts ) );
                if ( $purpose === '' ) $purpose = $first( './AddtlTxInf', $td ) ?: $first( './AddtlNtryInf', $e );
                $out[] = [ 'date' => $date, 'amount' => $sign * $a, 'counterparty' => $name, 'iban' => $iban, 'purpose' => $purpose ];
                if ( ! $multi ) break;
            }
        }
        return [ $out, $skipped, $out ? '' : 'Es wurden keine Buchungen übernommen.' ];
    }

    // ── Abgleich ─────────────────────────────────────────────────────

    private static function context() {
        global $wpdb; $p = $wpdb->prefix;
        $y = (int) current_time( 'Y' );
        foreach ( [ $y - 1, $y ] as $yy ) { TB_Members::refresh_open_fee_records( $yy ); TB_Members::refresh_open_work_dues( $yy ); }   // keine veralteten Beträge abgleichen
        $ctx = [ 'iban' => [], 'email' => [], 'num' => [], 'members' => [], 'items' => [], 'bookings' => [], 'rules' => [] ];
        foreach ( (array) $wpdb->get_results( "SELECT id, member_number, first_name, last_name, email, email2, iban, paid_via_member_id FROM {$p}tb_members WHERE anonymized_at IS NULL AND status <> 'pending_approval'" ) as $m ) {
            $payer = (int) $m->paid_via_member_id ?: (int) $m->id;
            $ctx['members'][ (int) $m->id ] = [ 'id' => (int) $m->id, 'payer' => $payer, 'last' => self::norm( $m->last_name ), 'first' => self::norm( $m->first_name ), 'label' => trim( $m->first_name . ' ' . $m->last_name ) ];
            $iban = self::iban_norm( TB_Security::decrypt( (string) $m->iban ) );
            if ( strlen( $iban ) >= 15 ) $ctx['iban'][ $iban ][] = (int) $m->id;
            foreach ( [ $m->email, $m->email2 ] as $e ) { $e = strtolower( trim( (string) $e ) ); if ( $e !== '' ) $ctx['email'][ $e ][] = (int) $m->id; }
            if ( trim( (string) $m->member_number ) !== '' ) $ctx['num'][ strtolower( trim( $m->member_number ) ) ][] = (int) $m->id;
        }
        $payer_sql = "COALESCE(NULLIF(m.paid_via_member_id,0), m.id)";
        if ( TB_Modules::enabled( 'events' ) )
            foreach ( (array) $wpdb->get_results( "SELECT f.id, f.fee_amount amount, e.event_date, f.member_id, {$payer_sql} payer FROM {$p}tb_event_part f JOIN {$p}tb_events e ON e.id = f.event_id JOIN {$p}tb_members m ON m.id = f.member_id WHERE f.fee_status = 'open' AND f.status = 'yes' AND f.fee_amount > 0" ) as $r )
                $ctx['items'][ (int) $r->payer ][] = [ 'type' => 'event', 'id' => (int) $r->id, 'amount' => round( (float) $r->amount, 2 ), 'year' => (int) substr( $r->event_date, 0, 4 ), 'member' => (int) $r->member_id ];
        if ( TB_Modules::enabled( 'tab' ) )
            foreach ( (array) $wpdb->get_results( "SELECT f.id, f.amount, f.period, f.member_id, {$payer_sql} payer FROM {$p}tb_tab_invoices f JOIN {$p}tb_members m ON m.id = f.member_id WHERE f.status = 'open' AND f.amount > 0" ) as $r )
                $ctx['items'][ (int) $r->payer ][] = [ 'type' => 'tab', 'id' => (int) $r->id, 'amount' => round( (float) $r->amount, 2 ), 'year' => (int) substr( $r->period, 0, 4 ), 'member' => (int) $r->member_id ];
        foreach ( [ 'fee' => 'tb_fee_records', 'work' => 'tb_work_hours_dues' ] as $type => $tbl ) {
            foreach ( (array) $wpdb->get_results( "SELECT f.id, f.amount, f.year, f.member_id, {$payer_sql} payer FROM {$p}{$tbl} f JOIN {$p}tb_members m ON m.id = f.member_id WHERE f.status = 'open' AND f.amount > 0" ) as $r )
                $ctx['items'][ (int) $r->payer ][] = [ 'type' => $type, 'id' => (int) $r->id, 'amount' => round( (float) $r->amount, 2 ), 'year' => (int) $r->year, 'member' => (int) $r->member_id ];
        }
        $ctx['bookings'] = (array) $wpdb->get_results( "SELECT b.id, b.total_price, b.guest_name, b.member_id, CONCAT(m.first_name,' ',m.last_name) mname FROM {$p}tb_bookings b LEFT JOIN {$p}tb_members m ON m.id = b.member_id WHERE b.payment_status = 'unpaid' AND b.total_price > 0 AND b.status IN ('confirmed','pending')" );
        $ctx['rules'] = (array) $wpdb->get_results( "SELECT * FROM {$p}tb_bank_rules" );
        return $ctx;
    }

    /** Wer ist gemeint? [ payer_id => Punkte ] aus IBAN, E-Mail, Mitgliedsnummer, Name. */
    private static function evidence( $tx, $ctx ) {
        $score = []; $who = [];
        $add = function ( $mid, $pts ) use ( &$score, &$who, $ctx ) { if ( ! isset( $ctx['members'][ $mid ] ) ) return; $p = $ctx['members'][ $mid ]['payer']; $score[ $p ] = max( $score[ $p ] ?? 0, $pts ); $who[ $p ][ $mid ] = true; };
        $iban = self::iban_norm( $tx->iban );
        if ( $iban !== '' && isset( $ctx['iban'][ $iban ] ) ) foreach ( $ctx['iban'][ $iban ] as $mid ) $add( $mid, 3 );
        $text = strtolower( $tx->counterparty . ' ' . $tx->purpose );
        if ( preg_match_all( '/[a-z0-9._%+-]+@[a-z0-9.-]+\.[a-z]{2,}/', $text, $mm ) ) foreach ( $mm[0] as $e ) foreach ( $ctx['email'][ $e ] ?? [] as $mid ) $add( $mid, 3 );
        if ( preg_match_all( '/(?:mitglied(?:s)?\s*-?\s*(?:nr|nummer)|mgl\.?\s*-?\s*nr|mnr)\.?\s*[:#]?\s*([a-z0-9\-\/]+)/i', $text, $mm ) ) foreach ( $mm[1] as $n ) foreach ( $ctx['num'][ rtrim( $n, '-/' ) ] ?? [] as $mid ) $add( $mid, 3 );
        $hay = ' ' . self::norm( $tx->counterparty . ' ' . $tx->purpose ) . ' ';
        foreach ( $ctx['members'] as $mid => $m ) if ( strlen( $m['last'] ) >= 3 && $m['first'] !== '' && strpos( $hay, ' ' . $m['last'] . ' ' ) !== false && strpos( $hay, ' ' . $m['first'] . ' ' ) !== false ) $add( $mid, 1 );
        return [ $score, $who ];
    }

    /** Teilmenge offener Posten, deren Summe dem Betrag entspricht (bevorzugt: alle, dann Beitrag/Stunden getrennt, dann einzeln, dann Kombinationen). */
    private static function pick_items( array $items, $amount ) {
        $cents = (int) round( $amount * 100 );
        $sum = fn( $a ) => (int) round( array_sum( array_column( $a, 'amount' ) ) * 100 );
        if ( ! $items ) return null;
        if ( $sum( $items ) === $cents ) return $items;
        foreach ( [ 'fee', 'work', 'tab', 'event' ] as $t ) { $sub = array_values( array_filter( $items, fn( $i ) => $i['type'] === $t ) ); if ( $sub && $sum( $sub ) === $cents ) return $sub; }
        $years = array_unique( array_column( $items, 'year' ) ); rsort( $years );
        foreach ( $years as $y ) { $sub = array_values( array_filter( $items, fn( $i ) => $i['year'] === $y ) ); if ( $sub && $sum( $sub ) === $cents ) return $sub; }
        foreach ( $items as $i ) if ( (int) round( $i['amount'] * 100 ) === $cents ) return [ $i ];
        $n = min( count( $items ), 10 );
        for ( $mask = 1; $mask < ( 1 << $n ); $mask++ ) { $sub = []; for ( $b = 0; $b < $n; $b++ ) if ( $mask & ( 1 << $b ) ) $sub[] = $items[ $b ]; if ( $sum( $sub ) === $cents ) return $sub; }
        return null;
    }

    private static function items_label( array $items ) {
        $c = [ 'fee' => 0, 'work' => 0, 'tab' => 0, 'event' => 0 ]; foreach ( $items as $i ) $c[ $i['type'] ]++;
        $parts = []; if ( $c['fee'] ) $parts[] = 'Beitrag' . ( $c['fee'] > 1 ? ' (' . $c['fee'] . '×)' : '' ); if ( $c['work'] ) $parts[] = 'Arbeitsstunden' . ( $c['work'] > 1 ? ' (' . $c['work'] . '×)' : '' ); if ( $c['tab'] ) $parts[] = 'Verzehr' . ( $c['tab'] > 1 ? ' (' . $c['tab'] . '×)' : '' ); if ( $c['event'] ) $parts[] = 'Veranstaltung' . ( $c['event'] > 1 ? ' (' . $c['event'] . '×)' : '' );
        return implode( ' + ', $parts );
    }

    /** Vorschlag für eine Bewegung ermitteln. Gibt Array (type, conf …) oder [] zurück. */
    public static function suggest( $tx, $ctx ) {
        $amount = (float) $tx->amount;
        [ $score, $who ] = self::evidence( $tx, $ctx );
        arsort( $score );
        $best = $score ? max( $score ) : 0;
        $top = array_keys( array_filter( $score, fn( $s ) => $s === $best ) );
        $sug = [];
        // Gegenpartei ist ein eigenes Konto → Umbuchung (zählt weder als Einnahme noch als Ausgabe)
        if ( $tx->iban !== '' && ( $own = self::account_by_iban( $tx->iban ) ) && ( ! isset( $tx->account_id ) || (int) $own->id !== (int) $tx->account_id ) ) {
            foreach ( self::categories( 'transfer' ) as $tc ) return [ 'type' => 'category', 'conf' => 'sure', 'category' => (int) $tc->id, 'label' => $tc->name . ' (' . $own->name . ')' ];
        }
        // Regel (z. B. Lieferant, Umbuchung) über IBAN oder Name
        $rule = null; $iban = self::iban_norm( $tx->iban ); $cn = self::norm( $tx->counterparty );
        foreach ( $ctx['rules'] as $r ) { if ( ( $r->match_iban !== '' && $r->match_iban === $iban ) || ( $r->match_iban === '' && $r->match_name !== '' && $cn !== '' && self::norm( $r->match_name ) === $cn ) ) { $rule = $r; break; } }
        if ( $amount > 0 ) {
            if ( count( $top ) === 1 ) {
                $payer = (int) $top[0];
                $pick = self::pick_items( $ctx['items'][ $payer ] ?? [], $amount );
                if ( $pick ) {
                    $types = array_unique( array_column( $pick, 'type' ) );
                    return [ 'type' => 'items', 'conf' => $best >= 3 ? 'sure' : 'likely', 'member' => $payer, 'items' => array_map( fn( $i ) => [ $i['type'], $i['id'] ], $pick ),
                        'label' => self::items_label( $pick ) . ' – ' . $ctx['members'][ $payer ]['label'] . ( count( $types ) > 1 ? '' : '' ) ];
                }
                $open = $ctx['items'][ $payer ] ?? [];
                $sug['hint'] = $ctx['members'][ $payer ]['label'] . ' erkannt; ' . ( $open ? 'offen: ' . self::money( array_sum( array_column( $open, 'amount' ) ) ) . ' – Betrag passt nicht' : 'keine offenen Beiträge/Stunden' );
                $sug['member'] = $payer;
            } elseif ( count( $top ) > 1 ) $sug['hint'] = 'Mehrere mögliche Mitglieder erkannt – bitte von Hand zuordnen.';
            // Platzbuchung
            $hay = strtolower( $tx->counterparty . ' ' . $tx->purpose ); $bid = 0;
            if ( preg_match( '/buchung(?:snummer|s-nr|s-nr\.)?\s*(?:nr\.?)?\s*[:#]?\s*(\d+)/', $hay, $mm ) ) $bid = (int) $mm[1];
            $nn = ' ' . self::norm( $tx->counterparty . ' ' . $tx->purpose ) . ' ';
            foreach ( $ctx['bookings'] as $b ) {
                if ( (int) round( $b->total_price * 100 ) !== (int) round( $amount * 100 ) ) continue;
                $by_id = $bid && (int) $b->id === $bid;
                $nm = self::norm( $b->mname ?: $b->guest_name );
                $by_name = $nm !== '' && count( explode( ' ', $nm ) ) >= 2 && count( array_filter( explode( ' ', $nm ), fn( $w ) => strlen( $w ) > 2 && strpos( $nn, ' ' . $w . ' ' ) === false ) ) === 0;
                if ( $by_id || $by_name ) return [ 'type' => 'booking', 'conf' => $by_id ? 'sure' : 'likely', 'id' => (int) $b->id, 'label' => 'Platzbuchung #' . (int) $b->id . ' – ' . ( $b->mname ?: $b->guest_name ) ];
            }
        }
        if ( $rule ) { $c = self::category( $rule->category_id ); if ( $c ) return [ 'type' => 'category', 'conf' => 'sure', 'category' => (int) $c->id, 'label' => $c->name ]; }
        return $sug;
    }

    /** Alle neuen Bewegungen abgleichen. Gibt die Zahl automatisch gebuchter zurück. */
    public static function match_new() {
        global $wpdb;
        $rows = $wpdb->get_results( "SELECT * FROM " . self::t( 'tb_bank_tx' ) . " WHERE status = 'new' ORDER BY tx_date, id" );
        if ( ! $rows ) return 0;
        $ctx = self::context(); $auto = 0; $auto_on = self::auto_book();
        foreach ( $rows as $tx ) {
            $sug = self::suggest( $tx, $ctx );
            if ( empty( $sug['label'] ) && class_exists( 'TB_Bank_AI' ) ) $sug = TB_Bank_AI::enrich( $tx, (array) $sug );   // optional: KI-Vorschlag (nie „sicher“)
            $wpdb->update( self::t( 'tb_bank_tx' ), [ 'suggestion' => $sug ? wp_json_encode( $sug, JSON_UNESCAPED_UNICODE ) : null ], [ 'id' => $tx->id ] );
            if ( $auto_on && ( $sug['conf'] ?? '' ) === 'sure' && ! is_wp_error( self::apply( $tx, $sug ) ) ) {
                $auto++;
                // gebuchte Posten aus dem Kontext nehmen, damit sie nicht doppelt zugeordnet werden
                if ( $sug['type'] === 'items' ) foreach ( $sug['items'] as [ $t, $id ] ) foreach ( $ctx['items'] as $pk => $list ) $ctx['items'][ $pk ] = array_values( array_filter( $list, fn( $i ) => ! ( $i['type'] === $t && $i['id'] === (int) $id ) ) );
                if ( $sug['type'] === 'booking' ) $ctx['bookings'] = array_values( array_filter( $ctx['bookings'], fn( $b ) => (int) $b->id !== $sug['id'] ) );
            }
        }
        return $auto;
    }

    private static function method_for( $source ) { return $source === 'cash' ? 'cash' : ( $source === 'paypal' ? 'other' : 'transfer' ); }

    /** Zuordnung ausführen. $a: type items|booking|donation|category|ignore (+ Daten). Gibt true oder WP_Error zurück. */
    public static function apply( $tx, array $a ) {
        global $wpdb; $p = $wpdb->prefix; $type = $a['type'] ?? '';
        if ( self::is_locked( $tx->tx_date ) ) return new WP_Error( 'x', self::locked_msg( $tx->tx_date ) );
        $upd = [ 'status' => 'booked', 'booked_at' => current_time( 'mysql' ), 'suggestion' => null ];
        if ( $type === 'items' ) {
            if ( (float) $tx->amount <= 0 ) return new WP_Error( 'x', 'Nur Eingänge können Beiträgen zugeordnet werden.' );
            $ids = []; $kinds = []; $sum = 0.0;
            foreach ( (array) $a['items'] as [ $t, $id ] ) {
                $tbl = $t === 'work' ? 'tb_work_hours_dues' : ( $t === 'tab' ? 'tb_tab_invoices' : ( $t === 'event' ? 'tb_event_part' : 'tb_fee_records' ) );
                $rec = $t === 'event' ? $wpdb->get_row( $wpdb->prepare( "SELECT id, fee_amount amount, fee_status status FROM {$p}tb_event_part WHERE id = %d", (int) $id ) ) : $wpdb->get_row( $wpdb->prepare( "SELECT id, amount, status FROM {$p}{$tbl} WHERE id = %d", (int) $id ) );
                if ( ! $rec || $rec->status !== 'open' ) return new WP_Error( 'x', 'Ein Posten ist nicht mehr offen – bitte neu abgleichen.' );
                $sum += (float) $rec->amount; $ids[] = [ $t, (int) $id, $tbl ]; $kinds[ $t ] = true;
            }
            if ( ! $ids ) return new WP_Error( 'x', 'Keine Posten gewählt.' );
            if ( empty( $a['allow_diff'] ) && abs( $sum - (float) $tx->amount ) > 0.005 ) return new WP_Error( 'x', 'Die Summe der gewählten Posten (' . self::money( $sum ) . ') passt nicht zum Betrag (' . self::money( $tx->amount ) . ').' );
            foreach ( $ids as [ $t, $id, $tbl ] ) $wpdb->update( $p . $tbl, $t === 'event' ? [ 'fee_status' => 'paid', 'fee_paid_date' => $tx->tx_date ] : ( $t === 'tab' ? [ 'status' => 'paid', 'paid_date' => $tx->tx_date, 'paid_via' => self::method_for( $tx->source ) ] : [ 'status' => 'paid', 'paid_date' => $tx->tx_date, 'payment_method' => self::method_for( $tx->source ) ] + ( $t === 'fee' ? [ 'paid_by' => get_current_user_id() ?: null ] : [] ) ), [ 'id' => $id ] );
            $upd += [ 'match_type' => count( $kinds ) > 1 ? 'mixed' : array_key_first( $kinds ), 'match_ids' => implode( ',', array_map( fn( $x ) => $x[0] . ':' . $x[1], $ids ) ), 'member_id' => (int) ( $a['member'] ?? 0 ) ?: null ];
        } elseif ( $type === 'booking' ) {
            $b = $wpdb->get_row( $wpdb->prepare( "SELECT id, payment_status FROM {$p}tb_bookings WHERE id = %d", (int) $a['id'] ) );
            if ( ! $b || $b->payment_status !== 'unpaid' ) return new WP_Error( 'x', 'Die Buchung ist nicht mehr unbezahlt.' );
            $wpdb->update( $p . 'tb_bookings', [ 'payment_status' => 'paid' ], [ 'id' => $b->id ] );
            if ( class_exists( 'TB_Audit' ) ) TB_Audit::log( 'paid', 'booking', $b->id, 'Buchung #' . $b->id, [ 'via' => 'Kontoauszug', 'betrag' => $tx->amount ] );
            $upd += [ 'match_type' => 'booking', 'match_ids' => 'booking:' . $b->id ];
        } elseif ( $type === 'donation' ) {
            if ( (float) $tx->amount <= 0 ) return new WP_Error( 'x', 'Nur Eingänge können Spenden sein.' );
            $donor = (int) ( $a['donor'] ?? 0 );
            if ( ! $donor ) {
                $mid = (int) ( $a['member'] ?? 0 );
                if ( $mid ) { $ex = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$p}tb_donors WHERE member_id = %d", $mid ) ); $donor = $ex ?: TB_Donations::save_donor( [ 'member_id' => $mid ] ); }
                else {
                    $nm = trim( (string) $tx->counterparty ); if ( $nm === '' ) return new WP_Error( 'x', 'Der Name des Spenders fehlt – bitte einen Spender wählen.' );
                    $parts = preg_split( '/\s+/', $nm ); $last = array_pop( $parts ); $first = implode( ' ', $parts );
                    $donor = TB_Donations::save_donor( $parts ? [ 'first_name' => $first, 'last_name' => $last ] : [ 'organization' => $nm ] );
                }
                if ( is_wp_error( $donor ) || ! $donor ) return new WP_Error( 'x', 'Der Spender konnte nicht angelegt werden.' );
                $donor = (int) $donor;
            }
            $did = TB_Donations::save_donation( [ 'donor_id' => $donor, 'donation_date' => $tx->tx_date, 'amount' => number_format( (float) $tx->amount, 2, ',', '' ), 'payment_method' => [ 'bank' => 'Überweisung', 'paypal' => 'PayPal', 'cash' => 'Bar' ][ $tx->source ] ?? '', 'purpose' => mb_substr( (string) $tx->purpose, 0, 190 ) ] );
            if ( is_wp_error( $did ) ) return $did;
            $upd += [ 'match_type' => 'donation', 'match_ids' => 'donation:' . $did ];
        } elseif ( $type === 'category' ) {
            $c = self::category( (int) $a['category'] );
            if ( ! $c ) return new WP_Error( 'x', 'Bitte eine Kategorie wählen.' );
            if ( $c->kind === 'income' && (float) $tx->amount < 0 || $c->kind === 'expense' && (float) $tx->amount > 0 ) return new WP_Error( 'x', 'Die Kategorie „' . $c->name . '“ passt nicht zu ' . ( $tx->amount < 0 ? 'einer Ausgabe' : 'einer Einnahme' ) . '.' );
            $upd += [ 'match_type' => 'category', 'category_id' => (int) $c->id ];
            if ( ! empty( $a['remember'] ) ) {
                $iban = self::iban_norm( $tx->iban ); $name = trim( (string) $tx->counterparty );
                if ( $iban !== '' || $name !== '' ) {
                    $ex = $iban !== '' ? $wpdb->get_var( $wpdb->prepare( "SELECT id FROM " . self::t( 'tb_bank_rules' ) . " WHERE match_iban = %s", $iban ) ) : $wpdb->get_var( $wpdb->prepare( "SELECT id FROM " . self::t( 'tb_bank_rules' ) . " WHERE match_iban = '' AND match_name = %s", $name ) );
                    if ( $ex ) $wpdb->update( self::t( 'tb_bank_rules' ), [ 'category_id' => (int) $c->id ], [ 'id' => $ex ] );
                    else $wpdb->insert( self::t( 'tb_bank_rules' ), [ 'match_iban' => $iban, 'match_name' => $iban === '' ? $name : $name, 'category_id' => (int) $c->id ] );
                }
            }
        } elseif ( $type === 'ignore' ) {
            $upd = [ 'status' => 'ignored', 'booked_at' => current_time( 'mysql' ), 'suggestion' => null, 'match_type' => '' ];
        } else return new WP_Error( 'x', 'Unbekannte Zuordnung.' );
        if ( isset( $a['note'] ) ) $upd['note'] = mb_substr( sanitize_text_field( $a['note'] ), 0, 255 );
        $wpdb->update( self::t( 'tb_bank_tx' ), $upd, [ 'id' => $tx->id ] );
        if ( class_exists( 'TB_Audit' ) ) TB_Audit::log( 'bank_book', 'bank_tx', $tx->id, self::money( $tx->amount ) . ' ' . $tx->counterparty, [ 'zuordnung' => $type ] );
        return true;
    }

    /** Zuordnung lösen: Posten wieder offen, Spende entfernt (nur ohne Bestätigung). */
    public static function undo( $tx ) {
        global $wpdb; $p = $wpdb->prefix;
        if ( self::is_locked( $tx->tx_date ) ) return new WP_Error( 'x', self::locked_msg( $tx->tx_date ) );
        foreach ( array_filter( explode( ',', (string) $tx->match_ids ) ) as $ref ) {
            [ $t, $id ] = array_pad( explode( ':', $ref ), 2, 0 ); $id = (int) $id;
            if ( $t === 'fee' ) $wpdb->update( $p . 'tb_fee_records', [ 'status' => 'open', 'paid_date' => null ], [ 'id' => $id ] );
            elseif ( $t === 'work' ) $wpdb->update( $p . 'tb_work_hours_dues', [ 'status' => 'open', 'paid_date' => null ], [ 'id' => $id ] );
            elseif ( $t === 'event' ) $wpdb->update( $p . 'tb_event_part', [ 'fee_status' => 'open', 'fee_paid_date' => null ], [ 'id' => $id ] );
            elseif ( $t === 'tab' ) $wpdb->update( $p . 'tb_tab_invoices', [ 'status' => 'open', 'paid_date' => null, 'paid_via' => null ], [ 'id' => $id ] );
            elseif ( $t === 'booking' ) $wpdb->update( $p . 'tb_bookings', [ 'payment_status' => 'unpaid' ], [ 'id' => $id ] );
            elseif ( $t === 'donation' ) { $r = TB_Donations::delete_donation( $id ); if ( is_wp_error( $r ) ) return $r; }
        }
        $wpdb->update( self::t( 'tb_bank_tx' ), [ 'status' => 'new', 'match_type' => '', 'match_ids' => '', 'category_id' => null, 'member_id' => null, 'booked_at' => null ], [ 'id' => $tx->id ] );
        if ( class_exists( 'TB_Audit' ) ) TB_Audit::log( 'bank_unbook', 'bank_tx', $tx->id, self::money( $tx->amount ) . ' ' . $tx->counterparty );
        self::match_new();
        return true;
    }

    public static function get( $id ) { global $wpdb; return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM " . self::t( 'tb_bank_tx' ) . " WHERE id = %d", $id ) ); }

    /** Bezeichnung der Zuordnung (auch Gruppe in der Auswertung). */
    public static function group_label( $tx ) {
        if ( $tx->status === 'ignored' ) return 'Ignoriert';
        if ( $tx->status !== 'booked' ) return 'Nicht zugeordnet';
        if ( $tx->match_type === 'category' ) { $c = self::category( (int) $tx->category_id ); return $c ? $c->name : 'Kategorie'; }
        return self::TYPES[ $tx->match_type ] ?: 'Zugeordnet';
    }

    // ── Belege ───────────────────────────────────────────────────────

    public static function receipts( $tx_id ) {
        global $wpdb; return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM " . self::t( 'tb_media' ) . " WHERE owner_type = 'bank_tx' AND owner_id = %d ORDER BY id", $tx_id ) );
    }
    public static function receipt_counts( array $ids ) {
        global $wpdb; if ( ! $ids ) return [];
        $in = implode( ',', array_map( 'intval', $ids ) ); $out = [];
        foreach ( (array) $wpdb->get_results( "SELECT owner_id, COUNT(*) n FROM " . self::t( 'tb_media' ) . " WHERE owner_type = 'bank_tx' AND owner_id IN ({$in}) GROUP BY owner_id" ) as $r ) $out[ (int) $r->owner_id ] = (int) $r->n;
        return $out;
    }
    private static function store_receipts( $tx_id, $files ) {
        $msg = []; if ( empty( $files['name'] ) ) return $msg;
        foreach ( (array) $files['name'] as $i => $n ) {
            if ( $n === '' ) continue;
            $f = [ 'name' => $n, 'tmp_name' => $files['tmp_name'][ $i ], 'error' => $files['error'][ $i ], 'size' => $files['size'][ $i ], 'type' => $files['type'][ $i ] ];
            if ( $f['error'] !== UPLOAD_ERR_OK || ! is_uploaded_file( $f['tmp_name'] ) ) { $msg[] = sanitize_file_name( $n ) . ': Upload fehlgeschlagen (zu groß?)'; continue; }
            $ext = strtolower( pathinfo( $n, PATHINFO_EXTENSION ) );
            $r = $ext === 'pdf' ? TB_Media::save_document( $f['tmp_name'], $n, 'bank_tx', $tx_id ) : TB_Media::save_upload( $f, 'bank_tx', $tx_id );
            if ( is_wp_error( $r ) ) $msg[] = sanitize_file_name( $n ) . ': ' . $r->get_error_message();
        }
        return $msg;
    }

    // ── Formularaktionen ─────────────────────────────────────────────

    public static function handle() {
        self::guard( 'tb_bank' );
        $op = sanitize_key( $_POST['op'] ?? '' ); global $wpdb;
        switch ( $op ) {
            case 'import':
                $f = $_FILES['file'] ?? null;
                if ( ! $f || empty( $f['tmp_name'] ) || $f['error'] !== UPLOAD_ERR_OK || ! is_uploaded_file( $f['tmp_name'] ) ) self::back( [ 'tab' => 'import', 'err' => rawurlencode( 'Bitte eine Datei auswählen (Upload fehlgeschlagen?).' ) ] );
                [ $add, $dup, $skip, $lck, $err ] = self::import_file( $f['tmp_name'], $f['name'], absint( $_POST['account'] ?? 0 ) );
                if ( $err ) self::back( [ 'tab' => 'import', 'err' => rawurlencode( $err ) ] );
                self::back( [ 'tab' => 'todo', 'imported' => $add, 'dups' => $dup, 'skipped' => $skip, 'locked' => $lck ] );
            case 'confirm':   // einen Vorschlag bestätigen
                $tx = self::get( absint( $_POST['id'] ?? 0 ) );
                $sug = $tx && $tx->suggestion ? json_decode( $tx->suggestion, true ) : null;
                if ( ! $tx || $tx->status !== 'new' || empty( $sug['type'] ) || $sug['type'] === 'none' || empty( $sug['label'] ) ) self::back( [ 'err' => rawurlencode( 'Kein Vorschlag vorhanden.' ) ] );
                $r = self::apply( $tx, $sug );
                self::back( is_wp_error( $r ) ? [ 'err' => rawurlencode( $r->get_error_message() ) ] : [ 'ok' => 1 ] );
            case 'confirm_sure':
                $n = 0; foreach ( (array) $wpdb->get_results( "SELECT * FROM " . self::t( 'tb_bank_tx' ) . " WHERE status = 'new' AND suggestion IS NOT NULL ORDER BY tx_date, id" ) as $tx ) {
                    $sug = json_decode( $tx->suggestion, true );
                    if ( ( $sug['conf'] ?? '' ) === 'sure' && ! empty( $sug['label'] ) && ! is_wp_error( self::apply( $tx, $sug ) ) ) $n++;
                }
                self::back( [ 'booked' => $n ] );
            case 'rematch': self::match_new(); self::back( [ 'ok' => 1 ] );
            case 'assign':   // von Hand zuordnen (Detailseite)
                $tx = self::get( absint( $_POST['id'] ?? 0 ) ); if ( ! $tx ) self::back( [ 'err' => rawurlencode( 'Buchung nicht gefunden.' ) ] );
                $how = sanitize_key( $_POST['how'] ?? '' ); $person = sanitize_text_field( $_POST['person'] ?? '' ); $note = sanitize_text_field( $_POST['note'] ?? '' );
                $a = [ 'type' => $how, 'note' => $note ];
                if ( $how === 'items' ) {
                    $a['items'] = []; foreach ( (array) ( $_POST['item'] ?? [] ) as $v ) { $pp = explode( ':', sanitize_text_field( $v ) ); if ( in_array( $pp[0], [ 'fee', 'work', 'tab', 'event' ], true ) ) $a['items'][] = [ $pp[0], (int) $pp[1] ]; }
                    $a['member'] = (int) ltrim( $person, 'm:' ); $a['allow_diff'] = ! empty( $_POST['allow_diff'] );
                } elseif ( $how === 'booking' ) $a['id'] = absint( $_POST['booking_id'] ?? 0 );
                elseif ( $how === 'donation' ) { if ( strpos( $person, 'm:' ) === 0 ) $a['member'] = (int) substr( $person, 2 ); elseif ( strpos( $person, 'd:' ) === 0 ) $a['donor'] = (int) substr( $person, 2 ); }
                elseif ( $how === 'category' ) { $a['category'] = absint( $_POST['category'] ?? 0 ); $a['remember'] = ! empty( $_POST['remember'] ); }
                $r = self::apply( $tx, $a );
                self::back( is_wp_error( $r ) ? [ 'tab' => 'tx', 'id' => $tx->id, 'err' => rawurlencode( $r->get_error_message() ) ] : [ 'tab' => 'todo', 'ok' => 1 ] );
            case 'undo':
                $tx = self::get( absint( $_POST['id'] ?? 0 ) ); $r = $tx ? self::undo( $tx ) : new WP_Error( 'x', 'Buchung nicht gefunden.' );
                self::back( [ 'tab' => 'tx', 'id' => absint( $_POST['id'] ?? 0 ), ( is_wp_error( $r ) ? 'err' : 'ok' ) => is_wp_error( $r ) ? rawurlencode( $r->get_error_message() ) : 1 ] );
            case 'ignore':
                $tx = self::get( absint( $_POST['id'] ?? 0 ) ); if ( $tx ) self::apply( $tx, [ 'type' => 'ignore', 'note' => sanitize_text_field( $_POST['note'] ?? '' ) ] );
                self::back( [ 'ok' => 1 ] );
            case 'delete':   // nur nicht zugeordnete / manuelle Bewegungen
                $tx = self::get( absint( $_POST['id'] ?? 0 ) );
                if ( $tx && self::is_locked( $tx->tx_date ) ) self::back( [ 'tab' => 'tx', 'id' => $tx->id, 'err' => rawurlencode( self::locked_msg( $tx->tx_date ) ) ] );
                if ( $tx && $tx->status !== 'booked' || $tx && $tx->match_type === 'category' ) {
                    foreach ( self::receipts( $tx->id ) as $m ) TB_Media::delete( $m->id );
                    $wpdb->delete( self::t( 'tb_bank_tx' ), [ 'id' => $tx->id ] );
                    if ( class_exists( 'TB_Audit' ) ) TB_Audit::log( 'bank_delete', 'bank_tx', $tx->id, self::money( $tx->amount ) . ' ' . $tx->counterparty );
                } else self::back( [ 'tab' => 'tx', 'id' => absint( $_POST['id'] ?? 0 ), 'err' => rawurlencode( 'Zugeordnete Beiträge, Buchungen und Spenden bitte zuerst über „Zuordnung lösen“ freigeben.' ) ] );
                self::back( [ 'tab' => 'book', 'ok' => 1 ] );
            case 'add':      // manuelle Buchung (z. B. Barkasse)
                $amt = self::parse_amount( $_POST['amount'] ?? '' ); $date = self::parse_date( $_POST['date'] ?? '' ); $acc = self::account( absint( $_POST['account'] ?? 0 ) );
                $kind = sanitize_key( $_POST['dir'] ?? 'in' ); $cat = absint( $_POST['category'] ?? 0 ); $c = $cat ? self::category( $cat ) : null;
                $corr = absint( $_POST['corrects'] ?? 0 );
                if ( $amt === null || $amt == 0 || ! $date || ! $acc || ! $acc->active || ! $c ) self::back( [ 'tab' => 'book', 'err' => rawurlencode( 'Bitte Datum, Konto, Betrag und Kategorie angeben.' ) ] );
                if ( self::is_locked( $date ) ) self::back( [ 'tab' => 'book', 'err' => rawurlencode( self::locked_msg( $date ) ) ] );
                $amt = $kind === 'out' ? -abs( $amt ) : abs( $amt );
                if ( $c->kind === 'income' && $amt < 0 || $c->kind === 'expense' && $amt > 0 ) self::back( [ 'tab' => 'book', 'err' => rawurlencode( 'Die Kategorie passt nicht zu Einnahme/Ausgabe.' ) ] );
                $ok = self::insert_tx( [ 'source' => $acc->kind, 'account_id' => (int) $acc->id, 'date' => $date, 'amount' => $amt, 'counterparty' => sanitize_text_field( $_POST['party'] ?? '' ), 'iban' => '', 'purpose' => sanitize_text_field( $_POST['purpose'] ?? '' ),
                    'status' => 'booked', 'match_type' => 'category', 'category_id' => $c->id, 'note' => $corr ? 'Korrektur zu Buchung #' . $corr : '' ], sha1( 'manual|' . wp_generate_password( 24, false ) ) );
                $id = (int) $wpdb->insert_id; if ( $id && ! empty( $_FILES['receipts'] ) ) self::store_receipts( $id, $_FILES['receipts'] );
                self::back( [ 'tab' => $id ? 'tx' : 'book', 'id' => $id, 'ok' => 1 ] );
            case 'attach':
                $id = absint( $_POST['id'] ?? 0 ); $tx = self::get( $id ); if ( ! $tx ) self::back( [ 'err' => rawurlencode( 'Buchung nicht gefunden.' ) ] );
                $errs = self::store_receipts( $id, $_FILES['receipts'] ?? [] );
                self::back( [ 'tab' => 'tx', 'id' => $id ] + ( $errs ? [ 'err' => rawurlencode( implode( ' · ', $errs ) ) ] : [ 'ok' => 1 ] ) );
            case 'detach':
                $mid = absint( $_POST['media_id'] ?? 0 ); $m = TB_Media::get( $mid ); $id = absint( $_POST['id'] ?? 0 );
                $dtx = self::get( $id );
                if ( $dtx && self::is_locked( $dtx->tx_date ) ) self::back( [ 'tab' => 'tx', 'id' => $id, 'err' => rawurlencode( 'Belege eines festgeschriebenen Jahres bleiben erhalten (10 Jahre Aufbewahrung).' ) ] );
                if ( $m && $m->owner_type === 'bank_tx' && (int) $m->owner_id === $id ) TB_Media::delete( $mid );
                self::back( [ 'tab' => 'tx', 'id' => $id, 'ok' => 1 ] );
            case 'settings':
                TB_Database::update_setting( 'bank_auto_book', ! empty( $_POST['auto_book'] ) ? '1' : '0' );
                self::back( [ 'tab' => 'settings', 'ok' => 1 ] );
            case 'acc_save':
                foreach ( (array) ( $_POST['acc'] ?? [] ) as $aid => $f ) {
                    $a = self::account( absint( $aid ) ); if ( ! $a ) continue;
                    if ( $a->kind !== 'cash' && ! empty( $f['iban'] ) && ! TB_Security::validate_iban( self::iban_norm( $f['iban'] ) ) ) self::back( [ 'tab' => 'settings', 'err' => rawurlencode( 'Die IBAN von „' . sanitize_text_field( $f['name'] ?? $a->name ) . '“ ist ungültig.' ) ] );
                    $sb = self::parse_amount( $f['start'] ?? '' );
                    $wpdb->update( self::t( 'tb_bank_accounts' ), [ 'name' => mb_substr( sanitize_text_field( $f['name'] ?? $a->name ) ?: $a->name, 0, 100 ), 'iban' => $a->kind === 'cash' ? '' : mb_substr( self::iban_norm( $f['iban'] ?? '' ), 0, 40 ), 'start_balance' => $sb ?? 0, 'sort_order' => absint( $f['sort'] ?? 0 ) ], [ 'id' => $a->id ] );
                }
                self::back( [ 'tab' => 'settings', 'ok' => 1 ] );
            case 'acc_add':
                $n = mb_substr( sanitize_text_field( $_POST['name'] ?? '' ), 0, 100 ); $k = isset( self::SOURCES[ $_POST['kind'] ?? '' ] ) ? $_POST['kind'] : 'bank';
                $iban = self::iban_norm( $_POST['iban'] ?? '' );
                if ( $n === '' ) self::back( [ 'tab' => 'settings', 'err' => rawurlencode( 'Bitte einen Namen angeben.' ) ] );
                if ( $iban !== '' && ! TB_Security::validate_iban( $iban ) ) self::back( [ 'tab' => 'settings', 'err' => rawurlencode( 'Die IBAN ist ungültig.' ) ] );
                $sb = self::parse_amount( $_POST['start'] ?? '' );
                $wpdb->insert( self::t( 'tb_bank_accounts' ), [ 'name' => $n, 'kind' => $k, 'iban' => $k === 'cash' ? '' : $iban, 'start_balance' => $sb ?? 0, 'sort_order' => 50 ] );
                self::back( [ 'tab' => 'settings', 'ok' => 1 ] );
            case 'acc_del':
                $id = absint( $_POST['id'] ?? 0 );
                if ( (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM " . self::t( 'tb_bank_tx' ) . " WHERE account_id = %d", $id ) ) ) $wpdb->update( self::t( 'tb_bank_accounts' ), [ 'active' => 0 ], [ 'id' => $id ] );   // mit Buchungen: nur stilllegen
                else $wpdb->delete( self::t( 'tb_bank_accounts' ), [ 'id' => $id ] );
                self::back( [ 'tab' => 'settings', 'ok' => 1 ] );
            case 'year_close':
                $y = absint( $_POST['year'] ?? 0 ); $r = self::close_year( $y );
                self::back( [ 'tab' => 'book', 'year' => $y ] + ( $r === true ? [ 'ok' => 1 ] : [ 'err' => rawurlencode( $r ) ] ) );
            case 'year_close_wiz':   // Jahresabschluss-Assistent: serverseitig erneut prüfen
                $y = absint( $_POST['year'] ?? 0 ); $err = '';
                foreach ( self::close_steps( $y ) as $k => $stp ) {
                    if ( $stp['level'] === 'block' ) { $err = 'Schritt „' . $stp['title'] . '“ ist noch nicht erledigt.'; break; }
                    if ( $stp['level'] === 'warn' && empty( $_POST['ack'][ $k ] ) ) { $err = 'Bitte „' . $stp['title'] . '“ erledigen oder mit dem Haken bewusst bestätigen.'; break; }
                }
                $r = $err === '' ? self::close_year( $y ) : $err;
                wp_safe_redirect( add_query_arg( [ 'page' => 'tennis-treasurer', 'view' => 'close', 'year' => $y ] + ( $r === true ? [ 'closed' => 1 ] : [ 'err' => rawurlencode( $r ) ] ), admin_url( 'admin.php' ) ) ); exit;
            case 'year_open':
                if ( ! current_user_can( 'administrator' ) ) self::back( [ 'tab' => 'book', 'err' => rawurlencode( 'Ein festgeschriebenes Jahr darf nur ein Administrator wieder öffnen.' ) ] );
                $y = absint( $_POST['year'] ?? 0 ); $r = self::reopen_year( $y, wp_unslash( $_POST['reason'] ?? '' ) );
                self::back( [ 'tab' => 'book', 'year' => $y ] + ( $r === true ? [ 'ok' => 1 ] : [ 'err' => rawurlencode( $r ) ] ) );
            case 'cat_add':
                $n = sanitize_text_field( $_POST['name'] ?? '' ); $k = in_array( $_POST['kind'] ?? '', [ 'income', 'expense', 'transfer' ], true ) ? $_POST['kind'] : 'expense';
                $sp = isset( self::SPHERES[ $_POST['sphere'] ?? '' ] ) && $_POST['sphere'] !== 'none' ? $_POST['sphere'] : '';
                if ( $n !== '' ) $wpdb->insert( self::t( 'tb_bank_categories' ), [ 'name' => $n, 'kind' => $k, 'sphere' => $sp, 'sort_order' => 100 ] );
                self::back( [ 'tab' => 'settings', 'ok' => 1 ] );
            case 'spheres':   // steuerliche Bereiche der Kategorien und der festen Zuordnungsarten
                foreach ( (array) ( $_POST['sphere_cat'] ?? [] ) as $cid => $sp ) $wpdb->update( self::t( 'tb_bank_categories' ), [ 'sphere' => isset( self::SPHERES[ $sp ] ) && $sp !== 'none' ? $sp : '' ], [ 'id' => absint( $cid ) ] );
                $d = []; foreach ( array_keys( self::SPHERE_DEFAULTS ) as $k ) { $v = $_POST['sphere_fix'][ $k ] ?? ''; if ( isset( self::SPHERES[ $v ] ) && $v !== 'none' ) $d[ $k ] = $v; }
                TB_Database::update_setting( 'bank_sphere_defaults', wp_json_encode( $d ) );
                self::back( [ 'tab' => 'settings', 'ok' => 1 ] );
            case 'cat_del':
                $id = absint( $_POST['id'] ?? 0 );
                if ( (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM " . self::t( 'tb_bank_tx' ) . " WHERE category_id = %d", $id ) ) ) $wpdb->update( self::t( 'tb_bank_categories' ), [ 'active' => 0 ], [ 'id' => $id ] );
                else $wpdb->delete( self::t( 'tb_bank_categories' ), [ 'id' => $id ] );
                $wpdb->delete( self::t( 'tb_bank_rules' ), [ 'category_id' => $id ] );
                self::back( [ 'tab' => 'settings', 'ok' => 1 ] );
            case 'rule_del': $wpdb->delete( self::t( 'tb_bank_rules' ), [ 'id' => absint( $_POST['id'] ?? 0 ) ] ); self::back( [ 'tab' => 'settings', 'ok' => 1 ] );
        }
        self::back();
    }

    // ── Hilfen für die Oberfläche ────────────────────────────────────

    /** Alle Personen für Auswahllisten: [ id => "Nachname, Vorname (Nr.)" ]. */
    public static function member_options() {
        global $wpdb; $out = [];
        foreach ( (array) $wpdb->get_results( "SELECT id, first_name, last_name, member_number FROM " . self::t( 'tb_members' ) . " WHERE anonymized_at IS NULL AND status <> 'pending_approval' ORDER BY last_name, first_name" ) as $m )
            $out[ (int) $m->id ] = $m->last_name . ', ' . $m->first_name . ( $m->member_number ? ' (' . $m->member_number . ')' : '' );
        return $out;
    }

    /** Offene Beiträge/Stunden der Familie (Zahler) eines Mitglieds. */
    public static function open_items_for( $member_id ) {
        global $wpdb; $p = $wpdb->prefix; $member_id = (int) $member_id;
        $payer = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(NULLIF(paid_via_member_id,0), id) FROM {$p}tb_members WHERE id = %d", $member_id ) );
        if ( ! $payer ) return [];
        $out = [];
        if ( TB_Modules::enabled( 'events' ) )
            foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT f.id, f.fee_amount amount, e.event_date, e.title, f.name FROM {$p}tb_event_part f JOIN {$p}tb_events e ON e.id = f.event_id JOIN {$p}tb_members m ON m.id = f.member_id WHERE f.fee_status = 'open' AND f.status = 'yes' AND f.fee_amount > 0 AND COALESCE(NULLIF(m.paid_via_member_id,0), m.id) = %d ORDER BY e.event_date, f.id", $payer ) ) as $r )
                $out[] = [ 'type' => 'event', 'id' => (int) $r->id, 'amount' => (float) $r->amount, 'year' => (int) substr( $r->event_date, 0, 4 ), 'name' => $r->name . ' (' . $r->title . ')' ];
        if ( TB_Modules::enabled( 'tab' ) )
            foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT f.id, f.amount, f.period, CONCAT(m.first_name,' ',m.last_name) name FROM {$p}tb_tab_invoices f JOIN {$p}tb_members m ON m.id = f.member_id WHERE f.status = 'open' AND COALESCE(NULLIF(m.paid_via_member_id,0), m.id) = %d ORDER BY f.period, f.id", $payer ) ) as $r )
                $out[] = [ 'type' => 'tab', 'id' => (int) $r->id, 'amount' => (float) $r->amount, 'year' => (int) substr( $r->period, 0, 4 ), 'name' => $r->name . ' (' . substr( $r->period, 5, 2 ) . '/' . substr( $r->period, 0, 4 ) . ')' ];
        foreach ( [ 'fee' => 'tb_fee_records', 'work' => 'tb_work_hours_dues' ] as $type => $tbl )
            foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT f.id, f.amount, f.year, CONCAT(m.first_name,' ',m.last_name) name FROM {$p}{$tbl} f JOIN {$p}tb_members m ON m.id = f.member_id WHERE f.status = 'open' AND COALESCE(NULLIF(m.paid_via_member_id,0), m.id) = %d ORDER BY f.year, f.id", $payer ) ) as $r )
                $out[] = [ 'type' => $type, 'id' => (int) $r->id, 'amount' => (float) $r->amount, 'year' => (int) $r->year, 'name' => $r->name ];
        return $out;
    }

    /** Unbezahlte, kostenpflichtige Buchungen. */
    public static function open_bookings() {
        global $wpdb; $p = $wpdb->prefix;
        return (array) $wpdb->get_results( "SELECT b.*, c.name court_name, CONCAT(m.first_name,' ',m.last_name) member_name
            FROM {$p}tb_bookings b LEFT JOIN {$p}tb_courts c ON c.id = b.court_id LEFT JOIN {$p}tb_members m ON m.id = b.member_id
            WHERE b.payment_status = 'unpaid' AND b.total_price > 0 AND b.status IN ('confirmed','pending') ORDER BY b.booking_date, b.start_time" );
    }

    /** Admin-Aktion „Buchung als bezahlt markieren“ (Seite Offene Buchungen). */
    public static function mark_booking_paid() {
        $id = absint( $_POST['id'] ?? 0 );
        check_admin_referer( 'tb_booking_paid_' . $id );
        if ( ! TB_Roles::user_can( 'tb_confirm_payments' ) && ! current_user_can( 'administrator' ) ) wp_die( 'Keine Berechtigung.', '', [ 'response' => 403 ] );
        global $wpdb; $b = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}tb_bookings WHERE id = %d", $id ) );
        $url = admin_url( 'admin.php?page=tennis-open-bookings' );
        if ( ! $b || $b->payment_status !== 'unpaid' ) wp_safe_redirect( add_query_arg( 'err', rawurlencode( 'Die Buchung ist nicht (mehr) unbezahlt.' ), $url ) ) && exit;
        $method = ( $_POST['method'] ?? '' ) === 'cash' ? 'cash' : 'other';
        $wpdb->update( $wpdb->prefix . 'tb_bookings', [ 'payment_status' => 'paid' ], [ 'id' => $id ] );
        if ( class_exists( 'TB_Audit' ) ) TB_Audit::log( 'paid', 'booking', $id, 'Buchung #' . $id, [ 'von_hand' => true, 'zahlart' => $method === 'cash' ? 'bar' : 'anderweitig', 'betrag' => $b->total_price ] );
        $cash = $method === 'cash' && self::active() ? self::default_account( 'cash' ) : null;
        if ( $cash && ! self::is_locked( current_time( 'Y-m-d' ) ) ) {   // Barzahlung gleich ins Kassenbuch
            self::insert_tx( [ 'source' => 'cash', 'account_id' => (int) $cash->id, 'date' => $b->booking_date <= current_time( 'Y-m-d' ) ? $b->booking_date : current_time( 'Y-m-d' ), 'amount' => (float) $b->total_price, 'counterparty' => (string) ( $b->guest_name ?: '' ),
                'purpose' => 'Platzbuchung #' . $id, 'status' => 'booked', 'match_type' => 'booking' ], sha1( 'cashbooking|' . $id ) );
            $tid = (int) $wpdb->insert_id; if ( $tid ) $wpdb->update( self::t( 'tb_bank_tx' ), [ 'match_ids' => 'booking:' . $id, 'booked_at' => current_time( 'mysql' ) ], [ 'id' => $tid ] );
        }
        wp_safe_redirect( add_query_arg( 'ok', 1, $url ) ); exit;
    }

    // ── Auswertung ───────────────────────────────────────────────────

    public static function start_balance( $account_id ) { $a = self::account( $account_id ); return $a ? (float) $a->start_balance : 0.0; }

    /** Kontostand eines Kontos zum Beginn eines Datums (Startsaldo + alle Bewegungen davor). */
    public static function balance_before( $account_id, $date ) {
        global $wpdb;
        return round( self::start_balance( $account_id ) + (float) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(amount),0) FROM " . self::t( 'tb_bank_tx' ) . " WHERE account_id = %d AND tx_date < %s", $account_id, $date ) ), 2 );
    }

    /** Jahresübersicht: Konten (Anfang/Einnahmen/Ausgaben/Ende), Gruppen, offene Zahl. */
    public static function year_summary( $year ) {
        global $wpdb; $from = sprintf( '%04d-01-01', $year ); $to = sprintf( '%04d-12-31', $year );
        $rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM " . self::t( 'tb_bank_tx' ) . " WHERE tx_date BETWEEN %s AND %s ORDER BY tx_date, id", $from, $to ) );
        $kinds = []; $csph = []; foreach ( (array) $wpdb->get_results( "SELECT id, kind, sphere FROM " . self::t( 'tb_bank_categories' ) ) as $c ) { $kinds[ (int) $c->id ] = $c->kind; $csph[ (int) $c->id ] = (string) $c->sphere; }
        $sdef = self::sphere_defaults(); $spheres = [];
        $acc = []; foreach ( self::accounts( true ) as $aid => $_ ) $acc[ $aid ] = [ 'open' => self::balance_before( $aid, $from ), 'in' => 0.0, 'out' => 0.0, 'n' => 0 ];
        $groups = [ 'in' => [], 'out' => [] ]; $unassigned = 0; $total_in = 0.0; $total_out = 0.0;
        foreach ( $rows as $t ) {
            $a = (float) $t->amount; $aid = (int) $t->account_id;
            if ( ! isset( $acc[ $aid ] ) ) $acc[ $aid ] = [ 'open' => 0.0, 'in' => 0.0, 'out' => 0.0, 'n' => 0 ];
            $acc[ $aid ]['n']++;
            $acc[ $aid ][ $a >= 0 ? 'in' : 'out' ] += $a;
            if ( $t->status === 'new' ) { $unassigned++; }
            if ( $t->status === 'ignored' || ( $t->match_type === 'category' && ( $kinds[ (int) $t->category_id ] ?? '' ) === 'transfer' ) ) continue;
            $sp = $t->status !== 'booked' ? 'none' : ( $t->match_type === 'category' ? ( $csph[ (int) $t->category_id ] ?? '' ) : ( $sdef[ $t->match_type ] ?? '' ) ); if ( $sp === '' ) $sp = 'none';
            if ( ! isset( $spheres[ $sp ] ) ) $spheres[ $sp ] = [ 'in' => 0.0, 'out' => 0.0 ];
            $spheres[ $sp ][ $a >= 0 ? 'in' : 'out' ] += abs( $a );
            $g = self::group_label( $t ); $k = $a >= 0 ? 'in' : 'out';
            $groups[ $k ][ $g ] = ( $groups[ $k ][ $g ] ?? 0 ) + abs( $a ); if ( $k === 'in' ) $total_in += $a; else $total_out += abs( $a );
        }
        foreach ( $acc as $s => &$a ) $a['end'] = round( $a['open'] + $a['in'] + $a['out'], 2 );
        arsort( $groups['in'] ); arsort( $groups['out'] );
        return [ 'accounts' => $acc, 'groups' => $groups, 'unassigned' => $unassigned, 'total_in' => round( $total_in, 2 ), 'total_out' => round( $total_out, 2 ), 'spheres' => $spheres, 'rows' => $rows ];
    }

    /** Ausgaben (gebucht, ohne Umbuchungen) ohne Beleg in einem Jahr: Liste der Buchungs-IDs. */
    public static function expenses_without_receipt( $year ) {
        global $wpdb; $tx = self::t( 'tb_bank_tx' ); $c = self::t( 'tb_bank_categories' ); $m = self::t( 'tb_media' );
        return array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare(
            "SELECT t.id FROM {$tx} t LEFT JOIN {$c} c ON c.id = t.category_id WHERE t.tx_date BETWEEN %s AND %s AND t.status = 'booked' AND t.amount < 0
               AND NOT ( t.match_type = 'category' AND c.kind = 'transfer' )
               AND NOT EXISTS ( SELECT 1 FROM {$m} x WHERE x.owner_type = 'bank_tx' AND x.owner_id = t.id ) ORDER BY t.tx_date, t.id",
            sprintf( '%04d-01-01', $year ), sprintf( '%04d-12-31', $year ) ) ) );
    }

    /** Prüfung für ein Jahr (jüngste) oder null. */
    public static function audit_for_year( $year ) { global $wpdb; return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM " . self::t( 'tb_cash_audits' ) . " WHERE year = %d ORDER BY (status = 'final') DESC, id DESC LIMIT 1", $year ) ); }

    /**
     * Schritte des Jahresabschluss-Assistenten.
     * level: ok | warn (mit Haken bestätigen) | block (muss erledigt sein)
     */
    public static function close_steps( $year ) {
        $year = (int) $year; $st = [];
        $sum = self::year_summary( $year );
        $new = (int) $sum['unassigned'];
        $st['assigned'] = [ 'title' => 'Alle Kontobewegungen sind zugeordnet', 'help' => 'Jede Zahlung muss einer Person, einer Buchung oder einer Kategorie zugeordnet sein – sonst stimmt die Jahresrechnung nicht.',
            'level' => $new ? 'block' : 'ok', 'detail' => $new ? $new . ' Bewegung(en) noch offen' : 'alles zugeordnet', 'link' => admin_url( 'admin.php?page=tennis-bank&tab=todo' ), 'link_label' => 'Jetzt zuordnen' ];
        $miss = self::expenses_without_receipt( $year );
        $st['receipts'] = [ 'title' => 'Zu jeder Ausgabe gibt es einen Beleg', 'help' => 'Das Finanzamt und die Kassenprüfer erwarten für jede Ausgabe einen Beleg (Rechnung, Quittung). Foto oder PDF genügen.',
            'level' => $miss ? 'warn' : 'ok', 'detail' => $miss ? count( $miss ) . ' Ausgabe(n) ohne Beleg' : 'alle Ausgaben haben einen Beleg', 'link' => admin_url( 'admin.php?page=tennis-bank&tab=book&year=' . $year . '&norec=1' ), 'link_label' => 'Ausgaben ohne Beleg zeigen' ];
        $a = self::audit_for_year( $year ); $counted = $a ? self::audit_counted( $a ) : []; $accs = self::accounts(); $missing_ist = []; $diff = [];
        foreach ( $accs as $id => $ac ) {
            $row = $sum['accounts'][ $id ] ?? null; if ( ! $row || ( ! $row['n'] && ! $row['open'] ) ) continue;
            if ( ! array_key_exists( $id, $counted ) ) { $missing_ist[] = $ac->name; continue; }
            if ( abs( (float) $counted[ $id ] - (float) $row['end'] ) > 0.004 ) $diff[] = $ac->name . ' (Unterschied ' . self::money( (float) $counted[ $id ] - (float) $row['end'] ) . ')';
        }
        $st['balances'] = [ 'title' => 'Kassenbestand gezählt und mit dem Kassenbuch verglichen', 'help' => 'Kontostand, PayPal-Guthaben und Bargeld werden zum 31.12. nachgesehen und im Prüfformular eingetragen. Soll (Kassenbuch) und Ist (wirklich vorhanden) sollten übereinstimmen.',
            'level' => ( $missing_ist || $diff || ! $a ) ? 'warn' : 'ok', 'link' => admin_url( 'admin.php?page=tennis-cash-audit' . ( $a ? '&id=' . (int) $a->id : '' ) ), 'link_label' => 'Zum Prüfformular',
            'detail' => ! $a ? 'noch keine Kassenprüfung angelegt' : ( $missing_ist ? 'Ist-Bestand fehlt: ' . implode( ', ', $missing_ist ) : ( $diff ? 'Abweichung: ' . implode( '; ', $diff ) : 'Soll und Ist stimmen überein' ) ) ];
        $st['audit'] = [ 'title' => 'Kassenprüfung ist abgeschlossen', 'help' => 'Die Kassenprüfer prüfen einmal im Jahr stichprobenartig und berichten der Mitgliederversammlung. Erst danach wird die Kasse entlastet.',
            'level' => ( $a && $a->status === 'final' ) ? 'ok' : 'warn', 'detail' => ! $a ? 'noch keine Prüfung' : ( $a->status === 'final' ? 'abgeschlossen' . ( $a->result === 'objections' ? ' (mit Beanstandungen)' : '' ) : 'Entwurf, noch nicht abgeschlossen' ), 'link' => admin_url( 'admin.php?page=tennis-cash-audit' . ( $a ? '&id=' . (int) $a->id : '' ) ), 'link_label' => 'Kassenprüfung öffnen' ];
        $st['export'] = [ 'title' => 'Kassenbuch als CSV gesichert', 'help' => 'Eine Sicherungskopie der Jahresbuchungen (Tabelle) für Archiv oder Steuerberater. Nach dem Festschreiben kann das Jahr nicht mehr verändert werden.',
            'level' => 'warn', 'detail' => 'bitte herunterladen und aufbewahren', 'link' => wp_nonce_url( admin_url( 'admin-post.php?action=tb_bank_export&year=' . $year ), 'tb_bank_export' ), 'link_label' => 'CSV herunterladen' ];
        return $st;
    }

    public static function todo_count() { global $wpdb; return (int) $wpdb->get_var( "SELECT COUNT(*) FROM " . self::t( 'tb_bank_tx' ) . " WHERE status = 'new'" ); }

    public static function export_csv() {
        if ( ! self::can_view() ) wp_die( 'Keine Berechtigung.', '', [ 'response' => 403 ] );
        check_admin_referer( 'tb_bank_export' );
        $year = absint( $_GET['year'] ?? current_time( 'Y' ) ); $rows = self::year_summary( $year )['rows'];
        $counts = self::receipt_counts( wp_list_pluck( $rows, 'id' ) );
        nocache_headers(); header( 'Content-Type: text/csv; charset=utf-8' ); header( 'Content-Disposition: attachment; filename="kassenbuch-' . $year . '.csv"' );
        $o = fopen( 'php://output', 'w' ); fwrite( $o, "\xEF\xBB\xBF" );
        fputcsv( $o, [ 'Nr.', 'Datum', 'Konto', 'Gegenpartei', 'Verwendungszweck', 'Betrag', 'Zuordnung', 'Belege', 'Notiz' ], ';' );
        foreach ( $rows as $t ) fputcsv( $o, [ $t->id, date( 'd.m.Y', strtotime( $t->tx_date ) ), self::account_name( $t->account_id ), self::csv_safe( $t->counterparty ), self::csv_safe( $t->purpose ), number_format( (float) $t->amount, 2, ',', '' ), self::group_label( $t ), $counts[ (int) $t->id ] ?? 0, self::csv_safe( $t->note ) ], ';' );
        fclose( $o ); exit;
    }
    private static function csv_safe( $v ) { $v = (string) $v; return $v !== '' && strpos( "=+-@\t\r", $v[0] ) !== false ? "'" . $v : $v; }

    // ── Kassenprüfung ────────────────────────────────────────────────

    /** Ist-Bestände aus dem Formular: [ Konto-ID => Betrag ]. */
    private static function counted_from_post() { $c = []; foreach ( array_keys( self::accounts( true ) ) as $id ) { $v = self::parse_amount( $_POST['counted'][ $id ] ?? '' ); if ( $v !== null ) $c[ $id ] = $v; } return $c; }
    public static function audit_counted( $a ) { $c = $a && $a->counted ? json_decode( $a->counted, true ) : []; return is_array( $c ) ? $c : []; }

    public static function audits() { global $wpdb; return $wpdb->get_results( "SELECT * FROM " . self::t( 'tb_cash_audits' ) . " ORDER BY year DESC, id DESC" ); }
    public static function audit( $id ) { global $wpdb; return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM " . self::t( 'tb_cash_audits' ) . " WHERE id = %d", $id ) ); }
    public static function audit_data( $a ) { $d = $a && $a->sample ? json_decode( $a->sample, true ) : null; return is_array( $d ) ? $d + [ 'items' => [], 'checks' => [] ] : [ 'items' => [], 'checks' => [] ]; }

    private static function audit_back( $id, array $extra = [] ) { wp_safe_redirect( add_query_arg( array_merge( [ 'page' => 'tennis-cash-audit', 'id' => $id ], $extra ), admin_url( 'admin.php' ) ) ); exit; }

    public static function handle_audit() {
        if ( ! self::can_view() ) wp_die( 'Keine Berechtigung.', '', [ 'response' => 403 ] );
        check_admin_referer( 'tb_audit' ); global $wpdb; $op = sanitize_key( $_POST['op'] ?? '' ); $t = self::t( 'tb_cash_audits' );
        $rw = self::can();   // Kassenprüfer dürfen das Formular ausfüllen und abschließen, aber nicht wieder öffnen, löschen oder ein Jahr festschreiben
        if ( ! $rw && in_array( $op, [ 'reopen', 'delete' ], true ) ) wp_die( 'Keine Berechtigung.', '', [ 'response' => 403 ] );
        if ( $op === 'create' ) {
            $y = absint( $_POST['year'] ?? 0 ); if ( $y < 2000 || $y > 2100 ) $y = (int) current_time( 'Y' ) - 1;
            $wpdb->insert( $t, [ 'year' => $y, 'sample' => wp_json_encode( [ 'items' => [], 'checks' => [] ] ) ] );
            self::audit_back( (int) $wpdb->insert_id );
        }
        $id = absint( $_POST['id'] ?? 0 ); $a = self::audit( $id ); if ( ! $a ) self::audit_back( 0 );
        if ( $a->status === 'final' && $op !== 'reopen' && $op !== 'delete' ) self::audit_back( $id, [ 'err' => rawurlencode( 'Die Prüfung ist abgeschlossen. Zum Ändern zuerst „Wieder öffnen“.' ) ] );
        $d = self::audit_data( $a );
        if ( in_array( $op, [ 'save', 'finish', 'draw' ], true ) && isset( $_POST['auditors'] ) ) {
            $d['checks'] = []; foreach ( array_keys( self::CHECKS ) as $k ) $d['checks'][ $k ] = in_array( $_POST['check'][ $k ] ?? '', [ 'ok', 'no' ], true ) ? $_POST['check'][ $k ] : '';
            foreach ( $d['items'] as $i => $it ) { $v = $_POST['s_ok'][ $it['id'] ] ?? ''; $d['items'][ $i ]['ok'] = in_array( $v, [ 'ok', 'no' ], true ) ? $v : ''; $d['items'][ $i ]['note'] = mb_substr( sanitize_text_field( $_POST['s_note'][ $it['id'] ] ?? '' ), 0, 255 ); }
            foreach ( (array) ( $_POST['s_remove'] ?? [] ) as $rid ) $d['items'] = array_values( array_filter( $d['items'], fn( $x ) => (int) $x['id'] !== (int) $rid ) );
            $row = [ 'auditors' => mb_substr( sanitize_text_field( $_POST['auditors'] ?? '' ), 0, 255 ), 'audit_date' => self::parse_date( $_POST['audit_date'] ?? '' ),
                'counted' => wp_json_encode( self::counted_from_post() ),
                'findings' => sanitize_textarea_field( $_POST['findings'] ?? '' ), 'result' => in_array( $_POST['result'] ?? '', [ 'ok', 'objections' ], true ) ? $_POST['result'] : '', 'sample' => wp_json_encode( $d ) ];
            if ( $op === 'finish' ) $row['status'] = 'final';
            $wpdb->update( $t, $row, [ 'id' => $id ] );
            if ( $op === 'draw' ) { $a = self::audit( $id ); $d = self::audit_data( $a ); }
            if ( $op === 'finish' && class_exists( 'TB_Audit' ) ) TB_Audit::log( 'audit_final', 'cash_audit', $id, 'Kassenprüfung ' . $a->year );
            if ( $op === 'finish' && $rw && ! empty( $_POST['close_year'] ) ) { $r = self::close_year( (int) $a->year ); if ( $r !== true ) self::audit_back( $id, [ 'err' => rawurlencode( 'Prüfung abgeschlossen, aber das Jahr wurde nicht festgeschrieben: ' . $r ) ] ); }
            if ( $op !== 'draw' ) self::audit_back( $id, [ 'ok' => 1 ] );
        }
        if ( $op === 'draw' ) {
            $n = max( 1, min( 100, absint( $_POST['n'] ?? 10 ) ) ); $min = self::parse_amount( $_POST['min_amount'] ?? '' ); $min = $min ? abs( $min ) : 0;
            $rows = array_values( array_filter( self::year_summary( (int) $a->year )['rows'], fn( $r ) => $r->status !== 'ignored' ) );
            $keep = []; foreach ( $d['items'] as $it ) $keep[ (int) $it['id'] ] = $it;   // bereits geprüfte bleiben
            $pool = array_values( array_filter( $rows, fn( $r ) => ! isset( $keep[ (int) $r->id ] ) ) );
            $ids = []; if ( $min > 0 ) foreach ( $pool as $r ) if ( abs( (float) $r->amount ) >= $min ) $ids[ (int) $r->id ] = true;
            $rest = array_values( array_filter( $pool, fn( $r ) => ! isset( $ids[ (int) $r->id ] ) ) ); shuffle( $rest );
            foreach ( array_slice( $rest, 0, max( 0, $n - count( $ids ) ) ) as $r ) $ids[ (int) $r->id ] = true;
            foreach ( array_keys( $ids ) as $i ) $keep[ $i ] = [ 'id' => $i, 'ok' => '', 'note' => '' ];
            $d['items'] = array_values( $keep );
            $wpdb->update( $t, [ 'sample' => wp_json_encode( $d ) ], [ 'id' => $id ] ); self::audit_back( $id, [ 'ok' => 1 ] );
        }
        if ( $op === 'reopen' ) { $wpdb->update( $t, [ 'status' => 'draft' ], [ 'id' => $id ] ); self::audit_back( $id ); }
        if ( $op === 'delete' ) { $wpdb->delete( $t, [ 'id' => $id ] ); self::audit_back( 0 ); }
        self::audit_back( $id );
    }

    /** Kassenbericht für die Mitgliederversammlung (Druck/PDF). */
    public static function report_print() {
        if ( ! self::can_view() ) wp_die( 'Keine Berechtigung.', '', [ 'response' => 403 ] );
        $year = absint( $_GET['year'] ?? 0 ); check_admin_referer( 'tb_cash_report_' . $year );
        if ( $year < 2000 || $year > 2100 ) wp_die( 'Ungültiges Jahr.' );
        include TB_PLUGIN_DIR . 'admin/views/cash-report-print.php'; exit;
    }
    /** Übergabeprotokoll beim Amtswechsel (Druck/PDF). */
    public static function handover_print() {
        if ( ! self::can() ) wp_die( 'Keine Berechtigung.', '', [ 'response' => 403 ] );
        check_admin_referer( 'tb_handover' );
        if ( class_exists( 'TB_Audit' ) ) TB_Audit::log( 'handover_print', 'system', 0, 'Übergabeprotokoll erstellt' );
        include TB_PLUGIN_DIR . 'admin/views/handover-print.php'; exit;
    }
    public static function handover_url() { return wp_nonce_url( admin_url( 'admin-post.php?action=tb_handover' ), 'tb_handover' ); }
    public static function report_url( $year ) { return wp_nonce_url( admin_url( 'admin-post.php?action=tb_cash_report&year=' . (int) $year ), 'tb_cash_report_' . (int) $year ); }

    public static function audit_print() {
        if ( ! self::can_view() ) wp_die( 'Keine Berechtigung.', '', [ 'response' => 403 ] );
        $id = absint( $_GET['id'] ?? 0 ); check_admin_referer( 'tb_audit_print_' . $id );
        $a = self::audit( $id ); if ( ! $a ) wp_die( 'Prüfung nicht gefunden.' );
        include TB_PLUGIN_DIR . 'admin/views/cash-audit-print.php'; exit;
    }
}
