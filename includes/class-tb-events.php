<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Veranstaltungen (Modul „events“, Standard aus): Feste, Saisoneröffnung, Turnierabend …
 * Einladung per Mail mit persönlichem Link (Zu-/Absage und Abmelden ohne Anmeldung), Teilnehmerlimit mit Warteliste,
 * optionale öffentliche Anmeldeseite, Erinnerung an die Zusagen, optionale Teilnahmegebühr als offener Posten
 * (Zuordnung im Kontoauszug-Import, Posten-Art „event“), Anwesenheitsliste, CSV-Export.
 * Mails gehen in Stapeln raus (Warteschlange), damit große Verteiler nicht in ein Zeitlimit laufen.
 */
class TB_Events {

    const STATUS = [ 'yes' => 'Zugesagt', 'wait' => 'Warteliste', 'invited' => 'Eingeladen', 'declined' => 'Abgelehnt', 'cancelled' => 'Abgesagt' ];
    const REMIND = [ 1 => '1 Tag vorher', 2 => '2 Tage vorher', 3 => '3 Tage vorher', 7 => '1 Woche vorher', 14 => '2 Wochen vorher' ];
    const BATCH  = 40;

    public static function active() { return TB_Modules::enabled( 'events' ); }
    public static function can()    { return self::active() && ( current_user_can( 'administrator' ) || TB_Roles::user_can( 'tb_manage_events' ) ); }
    private static function t( $n ) { global $wpdb; return $wpdb->prefix . $n; }
    private static function club()  { return wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ); }

    public static function init() {
        add_action( 'template_redirect',          [ __CLASS__, 'public_page' ], 1 );
        add_action( 'admin_post_tb_events',       [ __CLASS__, 'handle' ] );
        add_action( 'admin_post_tb_events_export', [ __CLASS__, 'export' ] );
        add_action( 'admin_post_tb_events_print', [ __CLASS__, 'print_view' ] );
        add_action( 'tb_events_queue',            [ __CLASS__, 'process_queue' ] );
        add_action( 'tb_reminder_cron',           [ __CLASS__, 'daily' ], 40 );
        add_action( 'tb_cleanup_cron',            [ __CLASS__, 'cleanup' ] );
        if ( is_admin() ) self::migrate();
    }

    /** „Wer bringt was“ (Version 2.87.0): Spalte und Tabellen nachrüsten. */
    public static function migrate() {
        global $wpdb; if ( TB_Database::get_setting( 'events_v2', '0' ) === '1' ) return;
        $te = self::t( 'tb_events' ); if ( ! $wpdb->get_var( "SHOW TABLES LIKE '{$te}'" ) ) return;
        if ( ! in_array( 'bring_on', (array) $wpdb->get_col( "SHOW COLUMNS FROM {$te}" ), true ) ) $wpdb->query( "ALTER TABLE {$te} ADD COLUMN bring_on TINYINT(1) NOT NULL DEFAULT 0 AFTER remind_note" );
        $ch = $wpdb->get_charset_collate();
        $wpdb->query( "CREATE TABLE IF NOT EXISTS " . self::t( 'tb_event_items' ) . " ( id INT UNSIGNED NOT NULL AUTO_INCREMENT, event_id INT UNSIGNED NOT NULL, title VARCHAR(120) NOT NULL, needed SMALLINT UNSIGNED NOT NULL DEFAULT 0, sort_order SMALLINT NOT NULL DEFAULT 0, PRIMARY KEY (id), KEY idx_event (event_id) ) {$ch}" );
        $wpdb->query( "CREATE TABLE IF NOT EXISTS " . self::t( 'tb_event_bring' ) . " ( id INT UNSIGNED NOT NULL AUTO_INCREMENT, event_id INT UNSIGNED NOT NULL, part_id INT UNSIGNED NOT NULL, item_id INT UNSIGNED DEFAULT NULL, detail VARCHAR(150) DEFAULT NULL, PRIMARY KEY (id), KEY idx_event (event_id), KEY idx_part (part_id), KEY idx_item (item_id) ) {$ch}" );
        TB_Database::update_setting( 'events_v2', '1' );
    }

    // ── Daten ────────────────────────────────────────────────────────────

    public static function event( $id )  { global $wpdb; return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM " . self::t( 'tb_events' ) . " WHERE id = %d", (int) $id ) ); }
    public static function event_by_token( $tok ) { global $wpdb; $tok = preg_replace( '/[^a-z0-9]/i', '', (string) $tok ); return $tok === '' ? null : $wpdb->get_row( $wpdb->prepare( "SELECT * FROM " . self::t( 'tb_events' ) . " WHERE token = %s", $tok ) ); }
    public static function part( $id )   { global $wpdb; return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM " . self::t( 'tb_event_part' ) . " WHERE id = %d", (int) $id ) ); }
    public static function part_by_token( $tok ) { global $wpdb; $tok = preg_replace( '/[^a-z0-9]/i', '', (string) $tok ); return $tok === '' ? null : $wpdb->get_row( $wpdb->prepare( "SELECT * FROM " . self::t( 'tb_event_part' ) . " WHERE token = %s", $tok ) ); }
    public static function events() {
        global $wpdb; return (array) $wpdb->get_results( "SELECT e.*, (SELECT COALESCE(SUM(p.persons),0) FROM " . self::t( 'tb_event_part' ) . " p WHERE p.event_id = e.id AND p.status = 'yes') yes_persons FROM " . self::t( 'tb_events' ) . " e ORDER BY e.event_date DESC, e.id DESC" );
    }
    /** Kommende, aktive Veranstaltungen mit eingeschalteter öffentlicher Anmeldeseite. */
    public static function public_upcoming() {
        global $wpdb; return (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM " . self::t( 'tb_events' ) . " WHERE status = 'active' AND public_on = 1 AND event_date >= %s ORDER BY event_date, start_time LIMIT 20", current_time( 'Y-m-d' ) ) );
    }
    // ── Wer bringt was ───────────────────────────────────────────────────

    public static function bring_items( $eid ) { global $wpdb; return (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM " . self::t( 'tb_event_items' ) . " WHERE event_id = %d ORDER BY sort_order, id", (int) $eid ) ); }
    /** Vergebene Beiträge je Posten: [ item_id => Anzahl ]. */
    public static function bring_taken( $eid, $exclude_part = 0 ) {
        global $wpdb; $o = [];
        foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT item_id, COUNT(*) n FROM " . self::t( 'tb_event_bring' ) . " WHERE event_id = %d AND item_id IS NOT NULL AND part_id <> %d GROUP BY item_id", (int) $eid, (int) $exclude_part ) ) as $r ) $o[ (int) $r->item_id ] = (int) $r->n;
        return $o;
    }
    public static function bring_rows( $part_id ) { global $wpdb; return (array) $wpdb->get_results( $wpdb->prepare( "SELECT b.*, i.title item_title FROM " . self::t( 'tb_event_bring' ) . " b LEFT JOIN " . self::t( 'tb_event_items' ) . " i ON i.id = b.item_id WHERE b.part_id = %d ORDER BY b.id", (int) $part_id ) ); }
    /** Kurztext, was jemand mitbringt: „Salate: Kartoffelsalat; Würstchen“. */
    public static function bring_text( $part_id ) {
        $o = []; foreach ( self::bring_rows( $part_id ) as $r ) $o[] = $r->item_title ? $r->item_title . ( trim( (string) $r->detail ) !== '' ? ': ' . $r->detail : '' ) : (string) $r->detail;
        return implode( '; ', array_filter( $o ) );
    }
    public static function bring_clear( $part_id ) { global $wpdb; $wpdb->delete( self::t( 'tb_event_bring' ), [ 'part_id' => (int) $part_id ] ); }
    /** Auswahl speichern (nur bei Zusage). Gibt die Titel der schon vergebenen Posten zurück, die nicht mehr frei waren. */
    public static function save_bring( $part, $ev, array $P ) {
        global $wpdb; if ( ! $ev || ! $ev->bring_on ) return [];
        $part = self::part( $part->id ); self::bring_clear( $part->id ); if ( ! $part || $part->status !== 'yes' ) return [];
        $sel = (array) ( $P['bring'] ?? [] ); $det = (array) ( $P['bring_text'] ?? [] ); $taken = self::bring_taken( $ev->id, $part->id ); $full = [];
        foreach ( self::bring_items( $ev->id ) as $it ) {
            if ( empty( $sel[ $it->id ] ) ) continue;
            if ( (int) $it->needed > 0 && ( $taken[ (int) $it->id ] ?? 0 ) >= (int) $it->needed ) { $full[] = $it->title; continue; }
            $wpdb->insert( self::t( 'tb_event_bring' ), [ 'event_id' => $ev->id, 'part_id' => $part->id, 'item_id' => (int) $it->id, 'detail' => mb_substr( sanitize_text_field( $det[ $it->id ] ?? '' ), 0, 150 ) ?: null ] );
        }
        $free = mb_substr( sanitize_text_field( $P['bring_free'] ?? '' ), 0, 150 );
        if ( $free !== '' ) $wpdb->insert( self::t( 'tb_event_bring' ), [ 'event_id' => $ev->id, 'part_id' => $part->id, 'item_id' => null, 'detail' => $free ] );
        return $full;
    }
    /** Eingabebereich „Ich bringe mit“ für die öffentlichen Formulare. */
    private static function bring_section( $ev, $part = null ) {
        if ( ! $ev->bring_on ) return '';
        $items = self::bring_items( $ev->id ); $mine = []; $free = '';
        if ( $part ) foreach ( self::bring_rows( $part->id ) as $r ) { if ( $r->item_id ) $mine[ (int) $r->item_id ] = (string) $r->detail; else $free = (string) $r->detail; }
        $taken = self::bring_taken( $ev->id, $part ? $part->id : 0 ); global $wpdb;
        $o = __( '<h2 style="font-size:17px;margin:16px 0 6px">🍽 Ich bringe mit</h2><p style="font-size:13px;color:#646970;margin:0 0 6px">Optional – so wird alles abgedeckt und nichts doppelt gebracht. Du kannst es später über deinen Link ändern.</p>', 'club-manager' );
        foreach ( $items as $it ) {
            $n = $taken[ (int) $it->id ] ?? 0; $left = (int) $it->needed > 0 ? max( 0, (int) $it->needed - $n ) : null; $isme = isset( $mine[ (int) $it->id ] ); $dis = ( $left === 0 && ! $isme );
            $already = (array) $wpdb->get_col( $wpdb->prepare( "SELECT detail FROM " . self::t( 'tb_event_bring' ) . " WHERE item_id = %d AND detail <> '' AND detail IS NOT NULL" . ( $part ? $wpdb->prepare( " AND part_id <> %d", $part->id ) : '' ) . " LIMIT 12", (int) $it->id ) );
            $o .= '<div style="border:1px solid #dcdcde;border-radius:8px;padding:8px 12px;margin:6px 0;background:#fff' . ( $dis ? ';opacity:.6' : '' ) . '"><label style="display:flex;gap:10px;align-items:flex-start"><input type="checkbox" name="bring[' . (int) $it->id . ']" value="1" style="flex:0 0 auto;margin-top:4px"' . ( $isme ? ' checked' : '' ) . ( $dis ? ' disabled' : '' ) . '><span><strong>' . esc_html( $it->title ) . '</strong> <span style="font-size:13px;color:#646970">'
               . ( $left === null ? '' : ( $left === 0 ? '(vergeben)' : '(noch ' . $left . ' von ' . (int) $it->needed . ' gesucht)' ) ) . '</span>' . ( $already ? '<br><span style="font-size:13px;color:#50575e">Schon dabei: ' . esc_html( implode( ', ', $already ) ) . '</span>' : '' ) . '</span></label>'
               . ( $dis ? '' : '<input class="in" name="bring_text[' . (int) $it->id . ']" maxlength="150" placeholder="Was genau? z. B. Kartoffelsalat (optional)" value="' . esc_attr( $mine[ (int) $it->id ] ?? '' ) . '">' ) . '</div>';
        }
        return $o . '<label style="display:block;margin-top:8px">Etwas anderes mitbringen<input class="in" name="bring_free" maxlength="150" placeholder="z. B. Kuchen, Eis, Geschirr …" value="' . esc_attr( $free ) . '"></label>';
    }

    public static function parts( $eid, $status = '' ) {
        global $wpdb; return (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM " . self::t( 'tb_event_part' ) . " WHERE event_id = %d" . ( $status ? $wpdb->prepare( " AND status = %s", $status ) : '' ) . " ORDER BY " . ( $status === 'wait' ? 'wait_since, id' : 'name, id' ), (int) $eid ) );
    }
    /** Zähler je Status: yes = Personen, übrige = Anzahl Einträge. */
    public static function counts( $eid ) {
        global $wpdb; $c = [ 'yes' => 0, 'wait' => 0, 'invited' => 0, 'declined' => 0, 'cancelled' => 0 ];
        foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT status, COUNT(*) n, SUM(persons) pp FROM " . self::t( 'tb_event_part' ) . " WHERE event_id = %d GROUP BY status", (int) $eid ) ) as $r ) $c[ $r->status ] = (int) ( $r->status === 'yes' ? $r->pp : $r->n );
        return $c;
    }
    private static function used( $eid, $exclude = 0 ) { global $wpdb; return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(persons),0) FROM " . self::t( 'tb_event_part' ) . " WHERE event_id = %d AND status = 'yes' AND id <> %d", (int) $eid, (int) $exclude ) ); }
    public static function is_open( $ev ) { return $ev && $ev->status === 'active' && $ev->event_date >= current_time( 'Y-m-d' ); }
    public static function link( $p )     { return TB_Frontend::url( 'tb_event', $p->token ); }
    public static function public_link( $ev ) { return TB_Frontend::url( 'tb_events', $ev->token ); }
    public static function when( $ev ) { return wp_date( 'l, d.m.Y', strtotime( $ev->event_date ) ) . ( $ev->start_time ? ', ' . substr( $ev->start_time, 0, 5 ) . ' Uhr' : '' ); }
    public static function money( $v ) { return class_exists( 'TB_Bank' ) ? TB_Bank::money( $v ) : number_format( (float) $v, 2, ',', '.' ) . ' €'; }
    private static function new_token( $len = 24 ) { return strtolower( wp_generate_password( $len, false ) ); }

    // ── Zu-/Absage ────────────────────────────────────────────────────────

    /**
     * Antwort verarbeiten. $answer: 'yes' | 'no'. Rückgabe-Code: yes, wait, declined, cancelled, closed, late, nocancel.
     * $force = Vorstand (ignoriert Frist, Limit und „Abmelden“-Sperre).
     */
    public static $bring_full = [];
    public static function respond( $part, $answer, $persons = 1, $force = false, $P = null ) {
        global $wpdb; $tp = self::t( 'tb_event_part' ); $ev = self::event( $part->event_id ); if ( ! $ev ) return 'closed';
        if ( ! $force && ! self::is_open( $ev ) ) return 'closed';
        $prev = $part->status; $now = current_time( 'mysql' );
        if ( $answer === 'yes' ) {
            if ( ! $force && $ev->signup_until && $ev->signup_until < current_time( 'Y-m-d' ) && ! in_array( $prev, [ 'yes', 'wait' ], true ) ) return 'late';
            $persons = max( 1, min( (int) $ev->max_party > 0 ? (int) $ev->max_party : 100, (int) $persons ) );
            $full = (int) $ev->max_participants > 0 && self::used( $ev->id, $part->id ) + $persons > (int) $ev->max_participants;
            $new = ( $full && ! $force ) ? 'wait' : 'yes';
            $upd = [ 'status' => $new, 'persons' => $persons, 'answered_at' => $now, 'wait_since' => $new === 'wait' ? ( $prev === 'wait' ? $part->wait_since : $now ) : null ];
            if ( $ev->fee_billing && (float) $ev->fee > 0 && $new === 'yes' && $part->fee_status !== 'paid' ) { $upd['fee_amount'] = round( (float) $ev->fee * $persons, 2 ); $upd['fee_status'] = 'open'; }
            elseif ( $new === 'wait' && $part->fee_status === 'open' ) { $upd['fee_amount'] = 0; $upd['fee_status'] = ''; }
            if ( $new === 'wait' ) self::bring_clear( $part->id );
            $wpdb->update( $tp, $upd, [ 'id' => $part->id ] );
            self::$bring_full = ( $P !== null && $ev->bring_on ) ? self::save_bring( $part, $ev, $P ) : [];   // vor der Bestätigungsmail, damit der Beitrag darin steht
            if ( $prev !== $new || (int) $part->persons !== $persons ) self::mail( self::part( $part->id ), $ev, $new === 'yes' ? 'yes' : 'wait' );
            if ( $prev === 'yes' && (int) $part->persons > $persons ) self::promote( $ev->id );
            return $new;
        }
        if ( ! $force && in_array( $prev, [ 'yes', 'wait' ], true ) && ! $ev->allow_cancel ) return 'nocancel';
        $new = in_array( $prev, [ 'yes', 'wait' ], true ) ? 'cancelled' : 'declined';
        $upd = [ 'status' => $new, 'answered_at' => $now, 'wait_since' => null ];
        if ( $part->fee_status === 'open' ) { $upd['fee_amount'] = 0; $upd['fee_status'] = ''; }
        $wpdb->update( $tp, $upd, [ 'id' => $part->id ] ); self::bring_clear( $part->id );   // Mitbring-Beiträge werden wieder frei
        if ( $new === 'cancelled' ) self::mail( self::part( $part->id ), $ev, 'cancel' );
        if ( $prev === 'yes' ) self::promote( $ev->id );
        return $new;
    }

    /** Freie Plätze aus der Warteliste auffüllen (der Reihe nach, passt nur, wer noch hineinpasst). */
    public static function promote( $eid ) {
        global $wpdb; $ev = self::event( $eid ); if ( ! $ev || ! (int) $ev->max_participants || ! self::is_open( $ev ) ) return 0; $n = 0;
        foreach ( self::parts( $eid, 'wait' ) as $w ) {
            if ( self::used( $eid ) + (int) $w->persons > (int) $ev->max_participants ) continue;
            $upd = [ 'status' => 'yes', 'wait_since' => null ];
            if ( $ev->fee_billing && (float) $ev->fee > 0 && $w->fee_status !== 'paid' ) { $upd['fee_amount'] = round( (float) $ev->fee * (int) $w->persons, 2 ); $upd['fee_status'] = 'open'; }
            $wpdb->update( self::t( 'tb_event_part' ), $upd, [ 'id' => $w->id ] ); self::mail( self::part( $w->id ), $ev, 'promoted' ); $n++;
        }
        return $n;
    }

    // ── Mails ────────────────────────────────────────────────────────────

    private static function info_block( $ev ) {
        $o = $ev->title . "\n" . self::when( $ev ) . ( $ev->location ? "\nOrt: " . $ev->location : '' );
        if ( (float) $ev->fee > 0 ) $o .= __( "\nTeilnahmegebühr: ", 'club-manager' ) . self::money( $ev->fee ) . ( (int) $ev->max_party !== 1 ? ' je Person' : '' );
        return $o;
    }

    /** Mail an einen Teilnehmer. Typen: invite, nudge, remind, yes, wait, promoted, cancel, link. */
    public static function mail( $part, $ev, $type, $msg = '' ) {
        if ( ! $part || ! $ev || ! is_email( (string) $part->email ) ) return false;
        $first = trim( explode( ' ', trim( $part->name ) )[0] ); $link = self::link( $part ); $info = self::info_block( $ev ); $club = self::club(); $pp = (int) $part->persons;
        $who = $pp > 1 ? ' für ' . $pp . ' Personen' : '';
        $cancel = $ev->allow_cancel ? sprintf( __( "Wenn du doch nicht kommen kannst, melde dich bitte hier ab (dann können andere nachrücken):\n%1$s", 'club-manager' ), $link ) : __( "Wenn du doch nicht kommen kannst, melde dich bitte beim Vorstand.", 'club-manager' );
        $br = $ev->bring_on ? self::bring_text( $part->id ) : ''; $brl = $br !== '' ? sprintf( __( "Du bringst mit: %1$s\n\n", 'club-manager' ), $br ) : '';
        $sig = sprintf( __( "\n\nViele Grüße\n%1$s", 'club-manager' ), $club );
        switch ( $type ) {
            case 'invite': $sub = __( 'Einladung: ', 'club-manager' ) . $ev->title; $body = sprintf( __( "Hallo %1$s,\n\ndu bist eingeladen!\n\n%2$s\n\n", 'club-manager' ), $first, $info ) . ( $msg !== '' ? $msg . "\n\n" : '' ) . ( trim( (string) $ev->description ) !== '' ? wp_strip_all_tags( $ev->description ) . "\n\n" : '' ) . sprintf( __( "Bitte sag uns hier kurz zu oder ab:\n%1$s", 'club-manager' ), $link ) . $sig; break;
            case 'nudge':  $sub = __( 'Erinnerung an deine Antwort: ', 'club-manager' ) . $ev->title; $body = sprintf( __( "Hallo %1$s,\n\nwir haben noch keine Antwort von dir zu dieser Veranstaltung:\n\n%2$s\n\nBitte sag uns kurz zu oder ab:\n%3$s", 'club-manager' ), $first, $info, $link ) . $sig; break;
            case 'remind': $sub = sprintf( __( 'Erinnerung: %1$s am %2$s', 'club-manager' ), $ev->title, wp_date( 'd.m.', strtotime( $ev->event_date ) ) ); $body = sprintf( __( "Hallo %1$s,\n\nwir freuen uns auf dich%2$s! Hier die Eckdaten:\n\n%3$s\n\n", 'club-manager' ), $first, $who, $info ) . $brl . ( trim( (string) $ev->remind_note ) !== '' ? $ev->remind_note . "\n\n" : '' ) . ( $part->fee_status === 'open' ? __( 'Offene Teilnahmegebühr: ', 'club-manager' ) . self::money( $part->fee_amount ) . "\n\n" : '' ) . $cancel . $sig; break;
            case 'yes':    $sub = __( 'Zusage bestätigt: ', 'club-manager' ) . $ev->title; $body = sprintf( __( "Hallo %1$s,\n\ndanke, deine Zusage%2$s ist eingetragen.\n\n%3$s\n\n", 'club-manager' ), $first, $who, $info ) . $brl . ( $part->fee_status === 'open' ? __( 'Teilnahmegebühr: ', 'club-manager' ) . self::money( $part->fee_amount ) . ". " . __( "Zahlungsinfos bekommst du vom Verein.", 'club-manager' ) . "\n\n" : '' ) . $cancel . $sig; break;
            case 'wait':   $sub = 'Warteliste: ' . $ev->title; $body = sprintf( __( "Hallo %1$s,\n\ndie Veranstaltung ist leider schon voll. Du stehst auf der Warteliste und bekommst automatisch Bescheid, sobald ein Platz frei wird.\n\n%2$s\n\nAbmelden von der Warteliste:\n%3$s", 'club-manager' ), $first, $info, $link ) . $sig; break;
            case 'promoted': $sub = __( 'Platz frei: ', 'club-manager' ) . $ev->title; $body = sprintf( __( "Hallo %1$s,\n\ngute Nachricht: Es ist ein Platz frei geworden, du bist jetzt dabei%2$s!\n\n%3$s\n\n", 'club-manager' ), $first, $who, $info ) . $cancel . $sig; break;
            case 'cancel': $sub = __( 'Abmeldung bestätigt: ', 'club-manager' ) . $ev->title; $body = sprintf( __( "Hallo %1$s,\n\ndeine Abmeldung ist eingetragen. Schade, dass du nicht dabei bist!\n\nFalls sich das ändert, kannst du dich hier wieder anmelden (solange noch Platz ist):\n%2$s", 'club-manager' ), $first, $link ) . $sig; break;
            default:       $sub = __( 'Dein Link: ', 'club-manager' ) . $ev->title; $body = sprintf( __( "Hallo %1$s,\n\nhier ist dein persönlicher Link zur Veranstaltung:\n\n%2$s\n\n%3$s", 'club-manager' ), $first, $info, $link ) . $sig;
        }
        return (bool) TB_Mailer::send_and_archive( $part->email, $sub, $body );
    }

    /** Warteschlange: Mails in Stapeln versenden; rest per Einmal-Cron nachlegen. */
    public static function queue_mails( $eid, array $part_ids, $type ) {
        global $wpdb; if ( ! $part_ids ) return 0;
        $wpdb->query( $wpdb->prepare( "UPDATE " . self::t( 'tb_event_part' ) . " SET queue = %s WHERE event_id = %d AND id IN (" . implode( ',', array_map( 'intval', $part_ids ) ) . ")", $type, (int) $eid ) );
        self::process_queue(); return count( $part_ids );
    }
    public static function process_queue() {
        global $wpdb; $tp = self::t( 'tb_event_part' ); $evs = [];
        $rows = (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$tp} WHERE queue <> '' ORDER BY id LIMIT %d", self::BATCH ) );
        foreach ( $rows as $r ) {
            $wpdb->update( $tp, [ 'queue' => '' ], [ 'id' => $r->id ] );
            $ev = $evs[ $r->event_id ] ?? ( $evs[ $r->event_id ] = self::event( $r->event_id ) ); if ( ! $ev ) continue;
            $type = $r->queue === 'remind' ? 'remind' : ( $r->queue === 'nudge' ? 'nudge' : 'invite' );
            self::mail( $r, $ev, $type, $type === 'invite' ? (string) get_option( 'tb_events_msg_' . $r->event_id, '' ) : '' );
        }
        if ( $wpdb->get_var( "SELECT 1 FROM {$tp} WHERE queue <> '' LIMIT 1" ) && ! wp_next_scheduled( 'tb_events_queue' ) ) wp_schedule_single_event( time() + 60, 'tb_events_queue' );
    }

    /** Täglich: Erinnerungen an Zusagen (je Veranstaltung nach „remind_days“) und Warteschlange leeren. */
    public static function daily() {
        if ( ! self::active() ) return; global $wpdb; $today = current_time( 'Y-m-d' );
        foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM " . self::t( 'tb_events' ) . " WHERE status = 'active' AND event_date >= %s AND remind_days <> ''", $today ) ) as $ev ) {
            $days = array_filter( array_map( 'intval', explode( ',', $ev->remind_days ) ) ); sort( $days );
            $left = (int) floor( ( strtotime( $ev->event_date ) - strtotime( $today ) ) / DAY_IN_SECONDS ); $d = null;
            foreach ( $days as $x ) if ( $left <= $x ) { $d = $x; break; }
            if ( $d === null ) continue;
            $ids = [];
            foreach ( self::parts( $ev->id, 'yes' ) as $p ) {
                $done = array_filter( explode( ',', $p->reminded ) ); if ( in_array( (string) $d, $done, true ) || ! is_email( (string) $p->email ) ) continue;
                $mark = array_unique( array_merge( $done, array_map( 'strval', array_filter( $days, fn( $y ) => $y >= $d ) ) ) );
                $wpdb->update( self::t( 'tb_event_part' ), [ 'reminded' => implode( ',', $mark ) ], [ 'id' => $p->id ] ); $ids[] = (int) $p->id;
            }
            if ( $ids ) self::queue_mails( $ev->id, $ids, 'remind' );
        }
        self::process_queue();
    }

    /** Datenschutz: Veranstaltungen samt Teilnehmern nach der Aufbewahrungsfrist löschen. */
    public static function cleanup() {
        if ( ! self::active() ) return; global $wpdb; $m = max( 6, (int) TB_Database::get_setting( 'events_retention_months', 24 ) ); $lim = gmdate( 'Y-m-d', strtotime( "-{$m} months" ) );
        foreach ( $wpdb->get_col( $wpdb->prepare( "SELECT id FROM " . self::t( 'tb_events' ) . " WHERE event_date < %s", $lim ) ) as $id ) { $wpdb->delete( self::t( 'tb_event_bring' ), [ 'event_id' => (int) $id ] ); $wpdb->delete( self::t( 'tb_event_items' ), [ 'event_id' => (int) $id ] ); $wpdb->delete( self::t( 'tb_event_part' ), [ 'event_id' => (int) $id ] ); $wpdb->delete( self::t( 'tb_events' ), [ 'id' => (int) $id ] ); delete_option( 'tb_events_msg_' . (int) $id ); }
    }

    // ── Öffentliche Seiten ───────────────────────────────────────────────

    private static function page( $title, $inner ) { TB_Frontend::emit( $title, $inner, 640 ); }
    /** Feld „Anzahl Personen“: bei Höchstzahl 1 ausgeblendet, 2–10 als Auswahl, sonst (0 = unbegrenzt) als Zahlenfeld. */
    private static function persons_field( $ev, $cur ) {
        $max = (int) $ev->max_party; if ( $max === 1 ) return '';
        if ( $max > 1 && $max <= 10 ) { $o = __( '<label>Anzahl Personen (mit dir)<select name="persons" class="in">', 'club-manager' ); for ( $i = 1; $i <= $max; $i++ ) $o .= '<option value="' . $i . '"' . selected( $cur, $i, false ) . '>' . $i . '</option>'; return $o . '</select></label>'; }
        return __( '<label>Anzahl Personen (mit dir)<input type="number" name="persons" class="in" min="1" max="', 'club-manager' ) . ( $max > 0 ? $max : 100 ) . '" value="' . max( 1, $cur ) . '"></label>';
    }
    private static function head_card( $ev ) {
        return '<div class="card"><h1 style="font-size:24px;margin:0 0 6px">' . esc_html( $ev->title ) . '</h1><div>📅 ' . esc_html( self::when( $ev ) ) . '</div>' . ( $ev->location ? '<div>📍 ' . esc_html( $ev->location ) . '</div>' : '' )
             . ( (float) $ev->fee > 0 ? '<div>💶 ' . esc_html( self::money( $ev->fee ) ) . ( (int) $ev->max_party !== 1 ? ' je Person' : '' ) . '</div>' : '' )
             . ( trim( (string) $ev->description ) !== '' ? '<div style="margin-top:10px;white-space:pre-line">' . esc_html( $ev->description ) . '</div>' : '' ) . '</div>';
    }
    private static function msg( $code ) {
        $m = [ 'yes' => [ 'ok', __( 'Danke, deine Zusage ist eingetragen. Eine Bestätigung kommt per Mail.', 'club-manager' ) ], 'wait' => [ 'ok', __( 'Die Veranstaltung ist voll. Du stehst auf der Warteliste und bekommst Bescheid, sobald ein Platz frei wird.', 'club-manager' ) ],
               'declined' => [ 'ok', __( 'Danke für deine Antwort – schade, dass du nicht dabei bist.', 'club-manager' ) ], 'cancelled' => [ 'ok', __( 'Du bist abgemeldet. Danke für die Info!', 'club-manager' ) ],
               'closed' => [ 'err', __( 'Diese Veranstaltung ist nicht mehr offen für Änderungen.', 'club-manager' ) ], 'late' => [ 'err', __( 'Die Anmeldefrist ist leider vorbei.', 'club-manager' ) ], 'nocancel' => [ 'err', __( 'Abmelden ist hier nicht per Link vorgesehen. Bitte melde dich beim Vorstand.', 'club-manager' ) ],
               'mail' => [ 'ok', __( 'Danke! Wenn die Angaben passen, haben wir dir eine Mail mit deinem persönlichen Link geschickt (auch im Spam-Ordner nachsehen).', 'club-manager' ) ] ];
        return isset( $m[ $code ] ) ? '<div class="' . $m[ $code ][0] . '">' . esc_html( $m[ $code ][1] ) . '</div>' : '';
    }

    public static function public_page() {
        if ( ! isset( $_GET['tb_event'] ) && ! isset( $_GET['tb_events'] ) ) return;
        nocache_headers(); header( 'X-Robots-Tag: noindex, nofollow' );
        $nf = function () { status_header( 404 ); wp_die( __( 'Diese Veranstaltung wurde nicht gefunden oder ist nicht mehr verfügbar.', 'club-manager' ), 'Nicht gefunden', [ 'response' => 404 ] ); };
        if ( ! self::active() ) $nf();
        if ( isset( $_GET['tb_event'] ) ) self::personal_page( wp_unslash( $_GET['tb_event'] ), $nf ); else self::signup_page( wp_unslash( $_GET['tb_events'] ), $nf );
        // Standardansicht beendet hier selbst; im Website-Design wird die Seite weiter normal aufgebaut und der Shortcode gibt den Inhalt aus.
    }

    private static function rate_ok() {
        $k = 'tb_ev_rl_' . md5( $_SERVER['REMOTE_ADDR'] ?? '' ); $n = (int) get_transient( $k ); if ( $n >= 30 ) return false; set_transient( $k, $n + 1, HOUR_IN_SECONDS ); return true;
    }

    /** Persönlicher Link aus Einladung/Bestätigung. */
    private static function personal_page( $tok, $nf ) {
        $part = self::part_by_token( $tok ); $ev = $part ? self::event( $part->event_id ) : null; if ( ! $ev ) $nf();
        $me = self::link( $part );
        if ( ( $_SERVER['REQUEST_METHOD'] ?? '' ) === 'POST' && ! empty( $_POST['op'] ) ) {
            $P = wp_unslash( $_POST ); $code = 'closed';
            $extra = [];
            if ( self::rate_ok() ) {
                $code = self::respond( $part, $P['op'] === 'yes' ? 'yes' : 'no', absint( $P['persons'] ?? 1 ), false, $P['op'] === 'yes' ? $P : null );
                if ( self::$bring_full ) $extra['bf'] = 1;
            } else $code = 'closed';
            wp_safe_redirect( add_query_arg( [ 'r' => $code ] + $extra, $me ) ); exit;
        }
        $part = self::part( $part->id ); $o = self::msg( sanitize_key( $_GET['r'] ?? '' ) ) . ( ! empty( $_GET['bf'] ) ? __( '<div class="err">Mindestens einer der gewählten Beiträge war inzwischen schon vergeben und wurde nicht eingetragen.</div>', 'club-manager' ) : '' ) . self::head_card( $ev ); $open = self::is_open( $ev ); $c = self::counts( $ev->id );
        $st = [ 'yes' => __( '✅ Du hast zugesagt', 'club-manager' ) . ( $part->persons > 1 ? ' (' . (int) $part->persons . ' Personen)' : '' ) . '.', 'wait' => __( '⏳ Du stehst auf der Warteliste.', 'club-manager' ), 'declined' => __( '❌ Du hast abgesagt.', 'club-manager' ), 'cancelled' => __( '❌ Du bist abgemeldet.', 'club-manager' ), 'invited' => __( 'Bitte sag uns, ob du dabei bist.', 'club-manager' ) ];
        $o .= '<div class="card"><strong>' . esc_html( $part->name ) . '</strong><br>' . esc_html( $st[ $part->status ] ?? '' );
        if ( (int) $ev->max_participants > 0 ) $o .= '<br><span style="color:#646970;font-size:14px">' . max( 0, (int) $ev->max_participants - $c['yes'] ) . ' von ' . (int) $ev->max_participants . __( ' Plätzen frei</span>', 'club-manager' );
        $o .= '</div>';
        if ( ! $open ) return self::page( $ev->title, $o . __( '<div class="err">Diese Veranstaltung ist abgeschlossen.</div>', 'club-manager' ) );
        $o .= '<form method="post" class="card">';
        $o .= self::persons_field( $ev, (int) $part->persons );
        $in = in_array( $part->status, [ 'yes', 'wait' ], true );
        $o .= self::bring_section( $ev, $part );
        $o .= '<button class="btn" name="op" value="yes">' . ( $in ? __( 'Änderung speichern', 'club-manager' ) : '✔ Ich komme' ) . '</button>';
        if ( ! $in || $ev->allow_cancel ) $o .= '<button class="btn no" name="op" value="no">' . ( $in ? 'Abmelden' : __( '✖ Ich komme nicht', 'club-manager' ) ) . '</button>';
        elseif ( $in ) $o .= __( '<p style="font-size:14px;color:#50575e">Abmelden ist hier nicht per Link möglich – bitte beim Vorstand melden.</p>', 'club-manager' );
        if ( $ev->signup_until && ! $in ) $o .= __( '<p style="font-size:13px;color:#646970">Zusagen bis ', 'club-manager' ) . esc_html( wp_date( 'd.m.Y', strtotime( $ev->signup_until ) ) ) . '.</p>';
        self::page( $ev->title, $o . '</form>' );
    }

    /** Öffentliche Anmeldeseite (nur wenn je Veranstaltung eingeschaltet). */
    private static function signup_page( $tok, $nf ) {
        global $wpdb; $ev = self::event_by_token( $tok ); if ( ! $ev || ! $ev->public_on ) $nf();
        $err = ''; $v = [ 'name' => '', 'email' => '', 'persons' => 1 ];
        if ( ( $_SERVER['REQUEST_METHOD'] ?? '' ) === 'POST' && ! empty( $_POST['op'] ) ) {
            $P = wp_unslash( $_POST ); $v = [ 'name' => sanitize_text_field( $P['name'] ?? '' ), 'email' => sanitize_email( $P['email'] ?? '' ), 'persons' => absint( $P['persons'] ?? 1 ) ];
            $me = self::public_link( $ev );
            if ( ! empty( $P['website'] ) || ( time() - (int) ( $P['ts'] ?? 0 ) ) < 3 ) { wp_safe_redirect( add_query_arg( 'r', 'mail', $me ) ); exit; }   // Honigtopf, Mindestdauer
            if ( ! self::rate_ok() ) $err = __( 'Zu viele Versuche. Bitte später noch einmal probieren.', 'club-manager' );
            elseif ( ! self::is_open( $ev ) ) $err = __( 'Diese Veranstaltung ist nicht mehr offen.', 'club-manager' );
            elseif ( $v['name'] === '' || ! is_email( $v['email'] ) ) $err = __( 'Bitte Name und gültige E-Mail-Adresse angeben.', 'club-manager' );
            else {
                [ $mid ] = TB_Shifts::match_member( $v['name'], $v['email'] );
                if ( ! $mid && ! $ev->public_guests ) $err = __( 'Diese Veranstaltung ist nur für Mitglieder. Bitte die E-Mail-Adresse verwenden, die beim Verein hinterlegt ist.', 'club-manager' );
                else {
                    $tp = self::t( 'tb_event_part' );
                    $part = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$tp} WHERE event_id = %d AND LOWER(email) = %s LIMIT 1", $ev->id, strtolower( $v['email'] ) ) );
                    if ( $part && in_array( $part->status, [ 'yes', 'wait' ], true ) ) self::mail( $part, $ev, 'link' );   // schon angemeldet: nur Link erneut senden
                    else {
                        if ( ! $part ) { $wpdb->insert( $tp, [ 'event_id' => $ev->id, 'member_id' => $mid ?: null, 'name' => mb_substr( $v['name'], 0, 150 ), 'email' => $v['email'], 'status' => 'invited', 'token' => self::new_token() ] ); $part = self::part( $wpdb->insert_id ); }
                        $code = self::respond( $part, 'yes', $v['persons'], false, $P );
                        if ( $code === 'late' || $code === 'closed' ) { wp_safe_redirect( add_query_arg( 'r', $code, $me ) ); exit; }
                    }
                    wp_safe_redirect( add_query_arg( 'r', 'mail', $me ) ); exit;
                }
            }
        }
        $c = self::counts( $ev->id ); $o = TB_Frontend::back_link() . ( $err ? '<div class="err">' . esc_html( $err ) . '</div>' : '' ) . self::msg( sanitize_key( $_GET['r'] ?? '' ) ) . self::head_card( $ev );
        if ( (int) $ev->max_participants > 0 ) $o .= '<div class="card">' . ( $c['yes'] >= (int) $ev->max_participants ? __( 'Ausgebucht – du kannst dich auf die Warteliste setzen lassen.', 'club-manager' ) : max( 0, (int) $ev->max_participants - $c['yes'] ) . ' von ' . (int) $ev->max_participants . __( ' Plätzen frei', 'club-manager' ) ) . '</div>';
        if ( ! self::is_open( $ev ) ) return self::page( $ev->title, $o . __( '<div class="err">Die Anmeldung ist beendet.</div>', 'club-manager' ) );
        if ( $ev->signup_until && $ev->signup_until < current_time( 'Y-m-d' ) ) return self::page( $ev->title, $o . __( '<div class="err">Die Anmeldefrist ist vorbei.</div>', 'club-manager' ) );
        $o .= '<form method="post" class="card"><h2 style="font-size:18px;margin:0 0 6px">Anmelden</h2><input type="hidden" name="op" value="signup"><input type="hidden" name="ts" value="' . time() . '"><input type="text" name="website" value="" style="display:none" tabindex="-1" autocomplete="off">'
           . '<input class="in" name="name" placeholder="Vor- und Nachname" required value="' . esc_attr( $v['name'] ) . '"><input class="in" type="email" name="email" placeholder="E-Mail (für Bestätigung und Abmelde-Link)" required value="' . esc_attr( $v['email'] ) . '">';
        $o .= self::persons_field( $ev, max( 1, (int) $v['persons'] ) );
        $o .= self::bring_section( $ev );
        $o .= __( '<p style="font-size:12px;color:#646970">Deine Angaben nutzen wir nur für diese Veranstaltung. Du bekommst eine Bestätigung mit einem Link zum Abmelden', 'club-manager' ) . ( $ev->allow_cancel ? '' : __( ' (Abmelden bitte über den Vorstand)', 'club-manager' ) ) . '.</p><button class="btn">Verbindlich anmelden</button></form>';
        self::page( $ev->title, $o );
    }

    // ── Backend-Aktionen ──────────────────────────────────────────────────

    private static function back( $eid = 0, array $args = [] ) { wp_safe_redirect( add_query_arg( array_merge( [ 'page' => 'tennis-events' ] + ( $eid ? [ 'event' => (int) $eid ] : [] ), $args ), admin_url( 'admin.php' ) ) ); exit; }

    public static function handle() {
        if ( ! self::can() ) wp_die( 'Keine Berechtigung.', '', [ 'response' => 403 ] );
        check_admin_referer( 'tb_events' ); global $wpdb; $P = wp_unslash( $_POST ); $op = sanitize_key( $P['op'] ?? '' ); $eid = absint( $P['event'] ?? 0 ); $pid = absint( $P['part'] ?? 0 ); $tab = sanitize_key( $P['tab'] ?? 'yes' );
        $te = self::t( 'tb_events' ); $tp = self::t( 'tb_event_part' );
        $fields = function () use ( $P ) {
            $days = array_values( array_filter( array_map( 'intval', (array) ( $P['remind'] ?? [] ) ), fn( $d ) => isset( self::REMIND[ $d ] ) ) );
            $d = ! empty( $P['event_date'] ) ? gmdate( 'Y-m-d', strtotime( $P['event_date'] ) ) : null;
            $t = ( ! empty( $P['start_time'] ) && preg_match( '/^\d{1,2}:\d{2}$/', $P['start_time'] ) ) ? $P['start_time'] . ':00' : null;
            return [ 'title' => mb_substr( sanitize_text_field( $P['title'] ?? '' ), 0, 200 ), 'description' => sanitize_textarea_field( $P['description'] ?? '' ), 'event_date' => $d, 'start_time' => $t,
                'location' => mb_substr( sanitize_text_field( $P['location'] ?? '' ), 0, 200 ), 'max_participants' => min( 5000, absint( $P['max_participants'] ?? 0 ) ), 'max_party' => min( 100, absint( $P['max_party'] ?? 0 ) ),
                'fee' => max( 0, round( (float) str_replace( ',', '.', $P['fee'] ?? '0' ), 2 ) ), 'fee_billing' => ! empty( $P['fee_billing'] ) ? 1 : 0, 'public_on' => ! empty( $P['public_on'] ) ? 1 : 0, 'public_guests' => ! empty( $P['public_guests'] ) ? 1 : 0, 'bring_on' => ! empty( $P['bring_on'] ) ? 1 : 0,
                'allow_cancel' => ! empty( $P['allow_cancel'] ) ? 1 : 0, 'signup_until' => ! empty( $P['signup_until'] ) ? gmdate( 'Y-m-d', strtotime( $P['signup_until'] ) ) : null,
                'remind_days' => implode( ',', $days ), 'remind_note' => mb_substr( sanitize_text_field( $P['remind_note'] ?? '' ), 0, 255 ) ];
        };
        switch ( $op ) {
            case 'ev_add': case 'ev_save':
                $f = $fields(); if ( $f['title'] === '' || ! $f['event_date'] ) self::back( $eid, [ 'err' => rawurlencode( __( 'Bitte Titel und Datum angeben.', 'club-manager' ) ) ] );
                if ( $op === 'ev_add' ) { $f['token'] = self::new_token( 20 ); $wpdb->insert( $te, $f ); self::back( (int) $wpdb->insert_id, [ 'ok' => 1 ] ); }
                $wpdb->update( $te, $f, [ 'id' => $eid ] ); foreach ( [ 'signup_until', 'start_time' ] as $k ) if ( $f[ $k ] === null ) $wpdb->query( $wpdb->prepare( "UPDATE {$te} SET {$k} = NULL WHERE id = %d", $eid ) );
                self::promote( $eid ); self::back( $eid, [ 'tab' => 'settings', 'ok' => 1 ] );
            case 'ev_toggle': $wpdb->query( $wpdb->prepare( "UPDATE {$te} SET status = IF(status = 'active','closed','active') WHERE id = %d", $eid ) ); self::back( $eid, [ 'ok' => 1 ] );
            case 'ev_del': $wpdb->delete( self::t( 'tb_event_bring' ), [ 'event_id' => $eid ] ); $wpdb->delete( self::t( 'tb_event_items' ), [ 'event_id' => $eid ] ); $wpdb->delete( $tp, [ 'event_id' => $eid ] ); $wpdb->delete( $te, [ 'id' => $eid ] ); delete_option( 'tb_events_msg_' . $eid ); self::back( 0, [ 'ok' => 1 ] );
            case 'invite':
                $ev = self::event( $eid ); if ( ! $ev ) self::back();
                $ids = array_map( 'absint', (array) ( $P['members'] ?? [] ) ); $send = ! empty( $P['mail'] ); $new = []; $skip = 0;
                foreach ( $ids as $mid ) {
                    $m = $wpdb->get_row( $wpdb->prepare( "SELECT id, first_name, last_name, email FROM " . self::t( 'tb_members' ) . " WHERE id = %d AND anonymized_at IS NULL", $mid ) ); if ( ! $m ) continue;
                    if ( $wpdb->get_var( $wpdb->prepare( "SELECT 1 FROM {$tp} WHERE event_id = %d AND member_id = %d", $eid, $mid ) ) ) { $skip++; continue; }
                    $wpdb->insert( $tp, [ 'event_id' => $eid, 'member_id' => $mid, 'name' => trim( $m->first_name . ' ' . $m->last_name ), 'email' => $m->email ?: null, 'status' => 'invited', 'token' => self::new_token(), 'answered_at' => null ] );
                    if ( $send && is_email( (string) $m->email ) ) $new[] = (int) $wpdb->insert_id;
                }
                update_option( 'tb_events_msg_' . $eid, sanitize_textarea_field( $P['msg'] ?? '' ), false );
                $q = self::queue_mails( $eid, $new, 'invite' );
                self::back( $eid, [ 'tab' => 'invited', 'invited' => count( $ids ) - $skip, 'mails' => $q ] );
            case 'p_add':
                $mid = absint( $P['member_id'] ?? 0 ); $name = sanitize_text_field( $P['name'] ?? '' ); $email = sanitize_email( $P['email'] ?? '' );
                if ( $mid ) { $m = $wpdb->get_row( $wpdb->prepare( "SELECT first_name, last_name, email FROM " . self::t( 'tb_members' ) . " WHERE id = %d", $mid ) ); if ( $m ) { $name = trim( $m->first_name . ' ' . $m->last_name ); $email = $email ?: (string) $m->email; } }
                if ( $name === '' ) self::back( $eid, [ 'err' => rawurlencode( __( 'Bitte ein Mitglied wählen oder einen Namen eintragen.', 'club-manager' ) ) ] );
                $wpdb->insert( $tp, [ 'event_id' => $eid, 'member_id' => $mid ?: null, 'name' => mb_substr( $name, 0, 150 ), 'email' => $email ?: null, 'status' => 'invited', 'token' => self::new_token() ] );
                $part = self::part( $wpdb->insert_id ); self::respond( $part, 'yes', absint( $P['persons'] ?? 1 ), true ); self::back( $eid, [ 'tab' => 'yes', 'ok' => 1 ] );
            case 'p_yes': case 'p_no': case 'p_wait_force':
                $part = self::part( $pid ); if ( $part && (int) $part->event_id === $eid ) self::respond( $part, $op === 'p_no' ? 'no' : 'yes', (int) $part->persons ?: 1, true ); self::back( $eid, [ 'tab' => $tab ] );
            case 'p_del':
                $part = self::part( $pid ); if ( $part && (int) $part->event_id === $eid ) { $was = $part->status; $wpdb->delete( $tp, [ 'id' => $pid ] ); self::bring_clear( $pid ); if ( $was === 'yes' ) self::promote( $eid ); } self::back( $eid, [ 'tab' => $tab ] );
            case 'p_fee':
                $paid = ( $P['to'] ?? '' ) === 'paid'; $wpdb->update( $tp, $paid ? [ 'fee_status' => 'paid', 'fee_paid_date' => current_time( 'Y-m-d' ) ] : [ 'fee_status' => 'open', 'fee_paid_date' => null ], [ 'id' => $pid, 'event_id' => $eid ] ); self::back( $eid, [ 'tab' => $tab ] );
            case 'p_att': $wpdb->update( $tp, [ 'attended' => max( 0, min( 2, absint( $P['to'] ?? 0 ) ) ) ], [ 'id' => $pid, 'event_id' => $eid ] ); self::back( $eid, [ 'tab' => $tab ] );
            case 'p_link':
                $part = self::part( $pid ); $ev = self::event( $eid ); $ok = $part && $ev && (int) $part->event_id === $eid && self::mail( $part, $ev, 'link' );
                self::back( $eid, [ 'tab' => $tab ] + ( $ok ? [ 'ok' => 1 ] : [ 'err' => rawurlencode( __( 'Mail nicht gesendet (keine E-Mail-Adresse hinterlegt?).', 'club-manager' ) ) ] ) );
            case 'nudge':
                $ids = array_map( fn( $p ) => (int) $p->id, array_filter( self::parts( $eid, 'invited' ), fn( $p ) => is_email( (string) $p->email ) ) ); self::back( $eid, [ 'tab' => 'invited', 'mails' => self::queue_mails( $eid, $ids, 'nudge' ) ] );
            case 'remind_now':
                $ids = array_map( fn( $p ) => (int) $p->id, array_filter( self::parts( $eid, 'yes' ), fn( $p ) => is_email( (string) $p->email ) ) ); self::back( $eid, [ 'tab' => 'yes', 'mails' => self::queue_mails( $eid, $ids, 'remind' ) ] );
            case 'bi_add': case 'bi_save':
                $f = [ 'title' => mb_substr( sanitize_text_field( $P['title'] ?? '' ), 0, 120 ), 'needed' => min( 500, absint( $P['needed'] ?? 0 ) ), 'sort_order' => (int) ( $P['sort_order'] ?? 0 ) ];
                if ( $f['title'] === '' ) self::back( $eid, [ 'tab' => 'bring', 'err' => rawurlencode( __( 'Bitte eine Bezeichnung angeben.', 'club-manager' ) ) ] );
                if ( $op === 'bi_add' ) $wpdb->insert( self::t( 'tb_event_items' ), $f + [ 'event_id' => $eid ] ); else $wpdb->update( self::t( 'tb_event_items' ), $f, [ 'id' => absint( $P['item'] ?? 0 ), 'event_id' => $eid ] );
                self::back( $eid, [ 'tab' => 'bring', 'ok' => 1 ] );
            case 'bi_del':
                $iid = absint( $P['item'] ?? 0 ); $wpdb->delete( self::t( 'tb_event_bring' ), [ 'item_id' => $iid, 'event_id' => $eid ] ); $wpdb->delete( self::t( 'tb_event_items' ), [ 'id' => $iid, 'event_id' => $eid ] ); self::back( $eid, [ 'tab' => 'bring', 'ok' => 1 ] );
            case 'token_regen': $wpdb->update( $te, [ 'token' => self::new_token( 20 ) ], [ 'id' => $eid ] ); self::back( $eid, [ 'tab' => 'settings', 'ok' => 1 ] );
        }
        self::back( $eid );
    }

    /** CSV-Export (Excel, Semikolon, UTF-8 mit BOM). */
    public static function export() {
        if ( ! self::can() ) wp_die( 'Keine Berechtigung.', '', [ 'response' => 403 ] );
        $ev = self::event( absint( $_GET['event'] ?? 0 ) ); if ( ! $ev ) wp_die( __( 'Veranstaltung nicht gefunden.', 'club-manager' ) ); check_admin_referer( 'tb_events_export_' . $ev->id );
        nocache_headers(); header( 'Content-Type: text/csv; charset=utf-8' ); header( 'Content-Disposition: attachment; filename="teilnehmer-' . sanitize_file_name( $ev->title ) . '.csv"' );
        $out = fopen( 'php://output', 'w' ); fwrite( $out, "\xEF\xBB\xBF" );
        $safe = fn( $v ) => preg_match( '/^[=+\-@\t\r]/', (string) $v ) ? "'" . $v : (string) $v;
        fputcsv( $out, [ 'Name', 'E-Mail', 'Personen', 'Status', __( 'Gebühr', 'club-manager' ), __( 'Gebühr-Status', 'club-manager' ), 'Anwesenheit', 'Anmerkung', __( 'Bringt mit', 'club-manager' ) ], ';' );
        foreach ( self::parts( $ev->id ) as $p ) fputcsv( $out, [ $safe( $p->name ), $safe( $p->email ), (int) $p->persons, self::STATUS[ $p->status ] ?? $p->status, number_format( (float) $p->fee_amount, 2, ',', '' ), [ '' => '', 'open' => 'offen', 'paid' => 'bezahlt' ][ $p->fee_status ] ?? '', [ 0 => '', 1 => 'war da', 2 => 'fehlte' ][ (int) $p->attended ], $safe( $p->note ), $safe( self::bring_text( $p->id ) ) ], ';' );
        fclose( $out ); exit;
    }

    /** Anwesenheitsliste zum Ausdrucken. */
    public static function print_view() {
        if ( ! self::can() ) wp_die( 'Keine Berechtigung.', '', [ 'response' => 403 ] );
        $ev = self::event( absint( $_GET['event'] ?? 0 ) ); if ( ! $ev ) wp_die( __( 'Veranstaltung nicht gefunden.', 'club-manager' ) ); check_admin_referer( 'tb_events_print_' . $ev->id ); $e = 'esc_html';
        echo '<!DOCTYPE html><html lang="de"><head><meta charset="utf-8"><title>' . $e( $ev->title ) . '</title><style>body{font-family:Arial,sans-serif;font-size:13px;margin:24px}table{border-collapse:collapse;width:100%}td,th{border:1px solid #999;padding:6px 8px;text-align:left}.b{width:28px}@media print{.bar{display:none}}</style></head><body>'
           . '<div class="bar"><button onclick="window.print()">🖨 Drucken</button></div><h1>' . $e( $ev->title ) . '</h1><p>' . $e( self::when( $ev ) . ( $ev->location ? ' · ' . $ev->location : '' ) ) . __( '</p><table><tr><th class="b">✔</th><th>Name</th><th>Personen</th><th>Gebühr</th><th>Bringt mit</th><th>Anmerkung</th></tr>', 'club-manager' );
        foreach ( self::parts( $ev->id, 'yes' ) as $p ) echo '<tr><td></td><td>' . $e( $p->name ) . '</td><td>' . (int) $p->persons . '</td><td>' . ( $p->fee_status === 'open' ? $e( self::money( $p->fee_amount ) . ' offen' ) : ( $p->fee_status === 'paid' ? 'bezahlt' : '' ) ) . '</td><td>' . $e( self::bring_text( $p->id ) ) . '</td><td>' . $e( (string) $p->note ) . '</td></tr>';
        echo '</table></body></html>'; exit;
    }
}
