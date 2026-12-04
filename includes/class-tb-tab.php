<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Getränke & Verzehr (Modul „tab“, Standard aus).
 * Artikel mit Preis (optional höherer Gastpreis). Erfassung an einer Seite ohne Anmeldung (Link/QR am Tresen):
 * Name suchen, Artikel antippen, buchen – optional mit PIN. Der Verzehr wird je Mitglied gesammelt und monatlich
 * abgerechnet (Sammelrechnung per Mail). Die Zahlung wird im Kontoauszug-Import automatisch zugeordnet (Posten-Art „tab“)
 * oder von Hand als bezahlt markiert. Gäste zahlen bar (Gastpreis), diese Posten laufen nicht über Rechnungen.
 */
class TB_Tab {

    const PIN_MODES = [ 'off' => 'Keine PIN', 'optional' => 'PIN nur für Mitglieder, die eine haben', 'required' => 'PIN für alle Pflicht' ];
    const DEFAULT_SUBJECT = 'Deine Getränke-Abrechnung {monat}';
    const DEFAULT_BODY    = "Hallo {name},\n\nhier deine Abrechnung für {monat} (Nr. {nr}):\n\n{positionen}\n\nSumme: {summe}\n\n{zahlung}\n\nDanke und viele Grüße\n{verein}";

    public static function active() { return TB_Modules::enabled( 'tab' ); }
    public static function can()    { return self::active() && ( current_user_can( 'administrator' ) || TB_Roles::user_can( 'tb_manage_tab' ) ); }
    private static function t( $n ) { global $wpdb; return $wpdb->prefix . $n; }
    private static function g( $k, $d = '' ) { return TB_Database::get_setting( $k, $d ); }

    public static function init() {
        add_action( 'template_redirect',        [ __CLASS__, 'public_page' ], 1 );
        add_action( 'admin_post_tb_tab',        [ __CLASS__, 'handle' ] );
        add_action( 'admin_post_tb_tab_qr',     [ __CLASS__, 'qr_page' ] );
        add_action( 'tb_reminder_cron',         [ __CLASS__, 'auto_run' ], 35 );
        add_action( 'tb_cleanup_cron',          [ __CLASS__, 'cleanup' ] );
    }

    // ── Einstellungen ────────────────────────────────────────────────────

    public static function cfg() {
        return [
            'pin'        => isset( self::PIN_MODES[ self::g( 'tab_pin_mode', 'off' ) ] ) ? self::g( 'tab_pin_mode', 'off' ) : 'off',
            'guest'      => self::g( 'tab_guest_on', '1' ) === '1',
            'cash'       => self::g( 'tab_cash_on', '0' ) === '1',
            'min'        => max( 0, (float) str_replace( ',', '.', self::g( 'tab_min_invoice', '0' ) ) ),
            'auto'       => self::g( 'tab_auto', '0' ) === '1',
            'auto_day'   => min( 28, max( 1, (int) self::g( 'tab_auto_day', 3 ) ) ),
            'pay_info'   => (string) self::g( 'tab_pay_info', '' ),
            'subject'    => (string) self::g( 'tab_subject', self::DEFAULT_SUBJECT ),
            'body'       => (string) self::g( 'tab_body', self::DEFAULT_BODY ),
            'title'      => (string) self::g( 'tab_title', 'Getränke & Verzehr' ),
            'retention'  => max( 6, (int) self::g( 'tab_retention_months', 36 ) ),
        ];
    }
    public static function token() {
        $t = self::g( 'tab_token', '' );
        if ( $t === '' ) { $t = strtolower( wp_generate_password( 20, false ) ); TB_Database::update_setting( 'tab_token', $t ); }
        return $t;
    }
    public static function link() { return TB_Frontend::url( 'tb_tab', self::token() ); }

    // ── Daten ────────────────────────────────────────────────────────────

    public static function items( $only_active = true ) {
        global $wpdb; return (array) $wpdb->get_results( "SELECT * FROM " . self::t( 'tb_tab_items' ) . ( $only_active ? " WHERE active = 1" : '' ) . " ORDER BY sort_order, name" );
    }
    public static function item( $id ) { global $wpdb; return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM " . self::t( 'tb_tab_items' ) . " WHERE id = %d", (int) $id ) ); }
    public static function unit_price( $item, $guest ) { return ( $guest && $item->guest_price !== null && $item->guest_price !== '' ) ? (float) $item->guest_price : (float) $item->price; }
    public static function money( $v ) { return class_exists( 'TB_Bank' ) ? TB_Bank::money( $v ) : number_format( (float) $v, 2, ',', '.' ) . ' €'; }
    public static function period_label( $p ) { return wp_date( 'F Y', strtotime( $p . '-01' ) ); }

    /** Verzehr buchen. $lines: [ item_id => Anzahl ]. Gibt [ undo_token, Summe ] oder WP_Error. */
    public static function record( $member_id, $guest_name, array $lines, $source = 'kiosk', $cash = false ) {
        global $wpdb; $te = self::t( 'tb_tab_entries' ); $guest = ! $member_id; $tok = strtolower( wp_generate_password( 14, false ) ); $sum = 0.0; $n = 0;
        foreach ( $lines as $iid => $qty ) {
            $qty = (int) $qty; if ( $qty < 1 ) continue; $qty = min( 50, $qty );
            $it = self::item( $iid ); if ( ! $it || ! $it->active ) continue;
            $u = self::unit_price( $it, $guest ); $amt = round( $u * $qty, 2 );
            $wpdb->insert( $te, [ 'member_id' => $member_id ?: null, 'guest_name' => $guest ? mb_substr( $guest_name, 0, 80 ) : null, 'item_id' => (int) $it->id, 'item_name' => $it->name, 'qty' => $qty,
                'unit_price' => $u, 'amount' => $amt, 'settled' => ( $guest || $cash ) ? 'cash' : '', 'source' => $source, 'undo_token' => $tok ] );
            $sum += $amt; $n++;
        }
        if ( ! $n ) return new WP_Error( 'x', 'Bitte mindestens einen Artikel wählen.' );
        return [ $tok, round( $sum, 2 ) ];
    }

    /** Nicht abgerechneter Verzehr bis Monatsende: [ member_id => [ 'sum'=>, 'rows'=>[…] ] ] */
    public static function billable( $period ) {
        global $wpdb; $end = gmdate( 'Y-m-d', strtotime( $period . '-01 +1 month' ) ); $out = [];
        foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM " . self::t( 'tb_tab_entries' ) . " WHERE member_id IS NOT NULL AND voided = 0 AND settled = '' AND invoice_id IS NULL AND created_at < %s ORDER BY created_at", $end . ' 00:00:00' ) ) as $r ) {
            $out[ (int) $r->member_id ]['rows'][] = $r; $out[ (int) $r->member_id ]['sum'] = ( $out[ (int) $r->member_id ]['sum'] ?? 0 ) + (float) $r->amount;
        }
        return $out;
    }
    /** Offener (noch nicht abgerechneter) Verzehr je Mitglied insgesamt. */
    public static function open_sum( $member_id ) {
        global $wpdb; return (float) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(amount),0) FROM " . self::t( 'tb_tab_entries' ) . " WHERE member_id = %d AND voided = 0 AND settled = '' AND invoice_id IS NULL", (int) $member_id ) );
    }

    public static function create_invoices( $period ) {
        global $wpdb; $min = self::cfg()['min']; $n = 0; $ids = [];
        foreach ( self::billable( $period ) as $mid => $d ) {
            $sum = round( $d['sum'], 2 ); if ( $sum <= 0 || $sum < $min ) continue;
            $wpdb->insert( self::t( 'tb_tab_invoices' ), [ 'member_id' => $mid, 'period' => $period, 'amount' => $sum, 'status' => 'open' ] ); $iid = (int) $wpdb->insert_id;
            $wpdb->query( "UPDATE " . self::t( 'tb_tab_entries' ) . " SET invoice_id = {$iid} WHERE id IN (" . implode( ',', array_map( fn( $r ) => (int) $r->id, $d['rows'] ) ) . ")" );
            $ids[] = $iid; $n++;
        }
        if ( $n && class_exists( 'TB_Audit' ) ) TB_Audit::log( 'create', 'tab_invoice', 0, 'Verzehr-Rechnungen ' . $period, [ 'Anzahl' => $n ] );
        return $ids;
    }

    public static function invoice( $id ) { global $wpdb; return $wpdb->get_row( $wpdb->prepare( "SELECT i.*, m.first_name, m.last_name, m.email FROM " . self::t( 'tb_tab_invoices' ) . " i LEFT JOIN " . self::t( 'tb_members' ) . " m ON m.id = i.member_id WHERE i.id = %d", (int) $id ) ); }
    public static function invoices( $status = '' ) {
        global $wpdb; return (array) $wpdb->get_results( "SELECT i.*, m.first_name, m.last_name, m.email FROM " . self::t( 'tb_tab_invoices' ) . " i LEFT JOIN " . self::t( 'tb_members' ) . " m ON m.id = i.member_id" . ( $status ? $wpdb->prepare( " WHERE i.status = %s", $status ) : '' ) . " ORDER BY i.period DESC, m.last_name, m.first_name LIMIT 500" );
    }

    public static function send_invoice( $id ) {
        global $wpdb; $inv = self::invoice( $id ); if ( ! $inv || $inv->status !== 'open' || ! is_email( (string) $inv->email ) ) return false;
        $agg = []; foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT item_name, unit_price, SUM(qty) q, SUM(amount) a FROM " . self::t( 'tb_tab_entries' ) . " WHERE invoice_id = %d AND voided = 0 GROUP BY item_name, unit_price ORDER BY item_name", (int) $id ) ) as $r )
            $agg[] = '- ' . (int) $r->q . '× ' . $r->item_name . ' à ' . self::money( $r->unit_price ) . ' = ' . self::money( $r->a );
        $c = self::cfg(); $club = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ); $monat = self::period_label( $inv->period );
        $map = [ '{name}' => $inv->first_name, '{monat}' => $monat, '{nr}' => 'VZ-' . (int) $inv->id, '{positionen}' => implode( "\n", $agg ), '{summe}' => self::money( $inv->amount ),
                 '{zahlung}' => strtr( $c['pay_info'], [ '{nr}' => 'VZ-' . (int) $inv->id, '{monat}' => $monat, '{name}' => $inv->first_name . ' ' . $inv->last_name, '{summe}' => self::money( $inv->amount ) ] ), '{verein}' => $club ];
        $ok = TB_Mailer::send_and_archive( $inv->email, strtr( $c['subject'], $map ), strtr( $c['body'], $map ) );
        if ( $ok ) $wpdb->update( self::t( 'tb_tab_invoices' ), [ 'sent_at' => current_time( 'mysql' ) ], [ 'id' => (int) $id ] );
        return (bool) $ok;
    }

    public static function mark_paid( $id, $via = 'transfer', $date = '' ) {
        global $wpdb; $date = $date ?: current_time( 'Y-m-d' );
        $wpdb->update( self::t( 'tb_tab_invoices' ), [ 'status' => 'paid', 'paid_date' => $date, 'paid_via' => mb_substr( $via, 0, 12 ) ], [ 'id' => (int) $id, 'status' => 'open' ] );
    }
    public static function void_invoice( $id ) {
        global $wpdb; $wpdb->update( self::t( 'tb_tab_invoices' ), [ 'status' => 'void' ], [ 'id' => (int) $id, 'status' => 'open' ] );
        if ( $wpdb->rows_affected ) $wpdb->update( self::t( 'tb_tab_entries' ), [ 'invoice_id' => null ], [ 'invoice_id' => (int) $id ] );
    }

    /** Täglich (nur wenn eingeschaltet): ab dem eingestellten Tag den Vormonat abrechnen und per Mail senden. */
    public static function auto_run() {
        if ( ! self::active() ) return; $c = self::cfg(); if ( ! $c['auto'] ) return;
        if ( (int) current_time( 'j' ) < $c['auto_day'] ) return;
        $period = wp_date( 'Y-m', strtotime( 'first day of last month', current_time( 'timestamp' ) ) );
        if ( strcmp( (string) self::g( 'tab_last_auto', '' ), $period ) >= 0 ) return;
        foreach ( self::create_invoices( $period ) as $iid ) self::send_invoice( $iid );
        TB_Database::update_setting( 'tab_last_auto', $period );
    }

    /** Datenschutz: erledigten Verzehr nach der Aufbewahrungsfrist löschen (Rechnungen bleiben). */
    public static function cleanup() {
        if ( ! self::active() ) return; global $wpdb; $lim = gmdate( 'Y-m-d', strtotime( '-' . self::cfg()['retention'] . ' months' ) ) . ' 00:00:00'; $e = self::t( 'tb_tab_entries' ); $i = self::t( 'tb_tab_invoices' );
        $wpdb->query( $wpdb->prepare( "DELETE FROM {$e} WHERE created_at < %s AND ( voided = 1 OR settled <> '' OR invoice_id IN (SELECT id FROM {$i} WHERE status IN ('paid','void')) )", $lim ) );
    }

    // ── PIN ──────────────────────────────────────────────────────────────

    public static function has_pin( $mid ) { global $wpdb; return (bool) $wpdb->get_var( $wpdb->prepare( "SELECT 1 FROM " . self::t( 'tb_tab_pins' ) . " WHERE member_id = %d", (int) $mid ) ); }
    public static function set_pin( $mid, $pin ) { global $wpdb; $wpdb->replace( self::t( 'tb_tab_pins' ), [ 'member_id' => (int) $mid, 'pin_hash' => wp_hash_password( $pin ) ] ); }
    public static function clear_pin( $mid ) { global $wpdb; $wpdb->delete( self::t( 'tb_tab_pins' ), [ 'member_id' => (int) $mid ] ); }
    /** Prüft die PIN. true / Fehlertext. Nach 5 Fehlversuchen 15 Minuten gesperrt. */
    private static function check_pin( $mid, $pin ) {
        global $wpdb; $mode = self::cfg()['pin']; if ( $mode === 'off' ) return true;
        $hash = $wpdb->get_var( $wpdb->prepare( "SELECT pin_hash FROM " . self::t( 'tb_tab_pins' ) . " WHERE member_id = %d", (int) $mid ) );
        if ( ! $hash ) return $mode === 'required' ? 'Für dich ist noch keine PIN eingerichtet. Bitte beim Vorstand melden.' : true;
        $key = 'tb_tab_lock_' . (int) $mid; $fails = (int) get_transient( $key );
        if ( $fails >= 5 ) return 'Zu viele falsche PINs. Bitte in 15 Minuten noch einmal probieren.';
        if ( $pin !== '' && wp_check_password( $pin, $hash ) ) { delete_transient( $key ); return true; }
        set_transient( $key, $fails + 1, 15 * MINUTE_IN_SECONDS ); return 'Die PIN stimmt nicht.';
    }

    // ── Öffentliche Seite (ohne Anmeldung) ───────────────────────────────

    public static function public_page() {
        if ( ! isset( $_GET['tb_tab'] ) ) return;
        nocache_headers(); header( 'X-Robots-Tag: noindex, nofollow' );
        if ( ! self::active() || ! hash_equals( self::token(), (string) wp_unslash( $_GET['tb_tab'] ) ) ) { status_header( 404 ); wp_die( 'Diese Seite wurde nicht gefunden oder ist nicht mehr verfügbar.', 'Nicht gefunden', [ 'response' => 404 ] ); }
        $res = self::process_post();
        if ( ! empty( $res['redirect'] ) ) { wp_safe_redirect( $res['redirect'] ); exit; }
        $title = esc_html( self::cfg()['title'] );
        TB_Frontend::emit( self::cfg()['title'], '<h1 style="font-size:24px;margin:4px 0 10px">🍺 ' . $title . '</h1>' . self::render( $res ), 640 );
    }

    private static function url( array $a = [] ) { return TB_Frontend::url( 'tb_tab', self::token(), $a ); }

    private static function process_post() {
        if ( ( $_SERVER['REQUEST_METHOD'] ?? '' ) !== 'POST' || empty( $_POST['tb_tab_op'] ) ) return [];
        global $wpdb; $post = wp_unslash( $_POST ); $c = self::cfg();
        $ip = md5( $_SERVER['REMOTE_ADDR'] ?? '' ); $rl = 'tb_tab_rl_' . $ip; $n = (int) get_transient( $rl );
        if ( $n >= 120 ) return [ 'error' => 'Zu viele Versuche. Bitte später noch einmal probieren.' ];
        set_transient( $rl, $n + 1, HOUR_IN_SECONDS );
        if ( ! empty( $post['website'] ) ) return [ 'redirect' => self::url() ];   // Honigtopf

        if ( $post['tb_tab_op'] === 'undo' ) {
            $tok = preg_replace( '/[^a-z0-9]/i', '', $post['undo'] ?? '' ); if ( $tok === '' ) return [ 'error' => 'Nichts zu stornieren.' ];
            $wpdb->query( $wpdb->prepare( "UPDATE " . self::t( 'tb_tab_entries' ) . " SET voided = 1 WHERE undo_token = %s AND invoice_id IS NULL AND created_at >= %s", $tok, gmdate( 'Y-m-d H:i:s', current_time( 'timestamp' ) - 30 * MINUTE_IN_SECONDS ) ) );
            return [ 'redirect' => self::url( [ 'undone' => 1 ] ) ];
        }
        if ( $post['tb_tab_op'] !== 'book' ) return [];
        $mid = absint( $post['m'] ?? 0 ); $guest = ! empty( $post['g'] );
        $vals = [ 'm' => $mid, 'g' => $guest, 'gname' => sanitize_text_field( $post['gname'] ?? '' ), 'qty' => array_map( 'absint', (array) ( $post['qty'] ?? [] ) ) ];
        if ( $guest ) { if ( ! $c['guest'] ) return [ 'error' => 'Gastbuchungen sind nicht vorgesehen.' ]; $mid = 0; }
        else {
            $ok = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM " . self::t( 'tb_members' ) . " WHERE id = %d AND status = 'active' AND anonymized_at IS NULL", $mid ) );
            if ( ! $ok ) return [ 'error' => 'Mitglied nicht gefunden.' ] + [ 'vals' => $vals ];
            $pc = self::check_pin( $mid, sanitize_text_field( $post['pin'] ?? '' ) ); if ( $pc !== true ) return [ 'error' => $pc, 'vals' => $vals ];
        }
        $lines = array_filter( $vals['qty'] );
        $r = self::record( $mid, $vals['gname'], $lines, 'kiosk', ! $guest && $c['cash'] && ! empty( $post['cash'] ) );
        if ( is_wp_error( $r ) ) return [ 'error' => $r->get_error_message(), 'vals' => $vals ];
        return [ 'redirect' => self::url( [ 'done' => $r[0] ] ) ];
    }

    private static function render( array $res ) {
        global $wpdb; $e = 'esc_html'; $c = self::cfg(); $o = '';
        if ( ! empty( $res['error'] ) ) $o .= '<div class="err">' . $e( $res['error'] ) . '</div>';
        if ( ! empty( $_GET['undone'] ) ) $o .= '<div class="ok">Storniert – nichts wurde berechnet.</div>';
        $v = $res['vals'] ?? [];
        // Bestätigung mit Rückgängig
        if ( ! empty( $_GET['done'] ) ) {
            $tok = preg_replace( '/[^a-z0-9]/i', '', wp_unslash( $_GET['done'] ) ); $rows = (array) $wpdb->get_results( $wpdb->prepare( "SELECT item_name, qty, amount, member_id, settled FROM " . self::t( 'tb_tab_entries' ) . " WHERE undo_token = %s AND voided = 0", $tok ) );
            if ( $rows ) {
                $sum = 0; $li = ''; foreach ( $rows as $r ) { $sum += (float) $r->amount; $li .= '<li>' . (int) $r->qty . '× ' . $e( $r->item_name ) . ' – ' . $e( self::money( $r->amount ) ) . '</li>'; }
                $cash = $rows[0]->settled === 'cash';
                $o .= '<div class="ok"><strong>Gebucht, danke!</strong><ul style="margin:6px 0 6px 18px;padding:0">' . $li . '</ul>Summe: <strong>' . $e( self::money( $sum ) ) . '</strong>' . ( $cash ? ' – bitte bar in die Kasse legen.' : ' – wird dir monatlich in Rechnung gestellt.' ) . '</div>'
                    . '<form method="post"><input type="hidden" name="tb_tab_op" value="undo"><input type="hidden" name="undo" value="' . esc_attr( $tok ) . '"><button class="btn alt">↩ Falsch gebucht? Rückgängig (30 Min.)</button></form>';
            }
            return $o . '<a class="btn" href="' . esc_url( self::url() ) . '">Neue Buchung</a>';
        }
        $m = absint( $_GET['m'] ?? ( $v['m'] ?? 0 ) ); $guest = ! empty( $_GET['g'] ) || ! empty( $v['g'] );
        if ( ! $m && ! $guest ) {   // Schritt 1: Name suchen
            $q = trim( sanitize_text_field( wp_unslash( $_GET['q'] ?? '' ) ) );
            $o .= '<form method="get" action="' . esc_url( TB_Frontend::form_action() ) . '">' . TB_Frontend::hidden() . '<input type="hidden" name="tb_tab" value="' . esc_attr( self::token() ) . '"><p style="margin:8px 0"><strong>Wer bist du?</strong></p>'
               . '<input class="in" name="q" value="' . esc_attr( $q ) . '" placeholder="Name eingeben (mind. 2 Buchstaben)" autocomplete="off" autofocus><button class="btn">Suchen</button></form>';
            if ( mb_strlen( $q ) >= 2 ) {
                $like = '%' . $wpdb->esc_like( $q ) . '%';
                $found = (array) $wpdb->get_results( $wpdb->prepare( "SELECT id, first_name, last_name FROM " . self::t( 'tb_members' ) . " WHERE status = 'active' AND anonymized_at IS NULL AND ( CONCAT(first_name,' ',last_name) LIKE %s OR CONCAT(last_name,' ',first_name) LIKE %s ) ORDER BY last_name, first_name LIMIT 8", $like, $like ) );
                foreach ( $found as $f ) $o .= '<a class="btn alt" href="' . esc_url( self::url( [ 'm' => (int) $f->id ] ) ) . '">' . $e( $f->first_name . ' ' . mb_substr( $f->last_name, 0, 1 ) . '.' ) . '</a>';
                if ( ! $found ) $o .= '<p>Niemanden gefunden. Tipp: nur Nachnamen versuchen.</p>';
            }
            if ( $c['guest'] ) $o .= '<hr style="margin:18px 0;border:0;border-top:1px solid #dcdcde"><a class="btn alt" href="' . esc_url( self::url( [ 'g' => 1 ] ) ) . '">Ich bin Gast</a>';
            return $o;
        }
        // Schritt 2: Artikel wählen
        $mem = null; if ( $m && ! $guest ) { $mem = $wpdb->get_row( $wpdb->prepare( "SELECT id, first_name, last_name FROM " . self::t( 'tb_members' ) . " WHERE id = %d AND status = 'active' AND anonymized_at IS NULL", $m ) ); if ( ! $mem ) return $o . '<p>Mitglied nicht gefunden.</p><a class="btn" href="' . esc_url( self::url() ) . '">Zurück</a>'; }
        $items = self::items(); $qty = $v['qty'] ?? [];
        $o .= '<p style="margin:8px 0"><strong>' . ( $guest ? 'Gast' : $e( $mem->first_name . ' ' . mb_substr( $mem->last_name, 0, 1 ) . '.' ) ) . '</strong> · <a href="' . esc_url( self::url() ) . '">anderer Name</a></p>';
        if ( ! $items ) return $o . '<p>Noch keine Artikel angelegt.</p>';
        $o .= '<form method="post"><input type="hidden" name="tb_tab_op" value="book"><input type="hidden" name="website" value="" style="display:none" tabindex="-1" autocomplete="off">'
           . ( $guest ? '<input type="hidden" name="g" value="1"><p><input class="in" name="gname" maxlength="80" placeholder="Name (optional)" value="' . esc_attr( $v['gname'] ?? '' ) . '"></p>' : '<input type="hidden" name="m" value="' . (int) $mem->id . '">' );
        foreach ( $items as $it ) {
            $u = self::unit_price( $it, $guest );
            $o .= '<label class="tile"><span>' . $e( $it->name ) . ' <span style="color:#646970;font-size:15px">' . $e( self::money( $u ) ) . '</span></span><input type="number" inputmode="numeric" min="0" max="50" name="qty[' . (int) $it->id . ']" value="' . (int) ( $qty[ $it->id ] ?? 0 ) . '"></label>';
        }
        if ( ! $guest && $c['pin'] !== 'off' && ( $c['pin'] === 'required' || self::has_pin( $mem->id ) ) ) $o .= '<p style="margin:12px 0 4px"><strong>PIN</strong></p><input class="in" type="password" inputmode="numeric" name="pin" maxlength="12" autocomplete="off" placeholder="Deine PIN">';
        if ( ! $guest && $c['cash'] ) $o .= '<p><label><input type="checkbox" name="cash" value="1"> Gleich bar bezahlt (in die Kasse gelegt)</label></p>';
        if ( $guest ) $o .= '<p style="font-size:14px;color:#50575e">Gäste zahlen bar – bitte das Geld in die Kasse legen.</p>';
        return $o . '<button class="btn">Buchen</button></form>';
    }

    // ── Backend-Aktionen ──────────────────────────────────────────────────

    private static function back( array $args = [] ) { wp_safe_redirect( add_query_arg( array_merge( [ 'page' => 'tennis-tab' ], $args ), admin_url( 'admin.php' ) ) ); exit; }

    public static function handle() {
        if ( ! self::can() ) wp_die( 'Keine Berechtigung.', '', [ 'response' => 403 ] );
        check_admin_referer( 'tb_tab' ); global $wpdb; $P = wp_unslash( $_POST ); $op = sanitize_key( $P['op'] ?? '' ); $tab = sanitize_key( $P['tab'] ?? 'entries' );
        $price = fn( $k ) => ( isset( $P[ $k ] ) && trim( (string) $P[ $k ] ) !== '' ) ? max( 0, round( (float) str_replace( ',', '.', $P[ $k ] ), 2 ) ) : null;
        $ti = self::t( 'tb_tab_items' ); $te = self::t( 'tb_tab_entries' );
        switch ( $op ) {
            case 'item_add': case 'item_save':
                $f = [ 'name' => mb_substr( sanitize_text_field( $P['name'] ?? '' ), 0, 120 ), 'price' => $price( 'price' ) ?? 0, 'guest_price' => $price( 'guest_price' ), 'sort_order' => (int) ( $P['sort_order'] ?? 0 ), 'active' => ! empty( $P['active'] ) || $op === 'item_add' ? 1 : 0 ];
                if ( $f['name'] === '' ) self::back( [ 'tab' => 'items', 'err' => rawurlencode( 'Bitte einen Namen angeben.' ) ] );
                if ( $op === 'item_add' ) $wpdb->insert( $ti, $f ); else $wpdb->update( $ti, $f, [ 'id' => absint( $P['item'] ?? 0 ) ], null, [ '%d' ] );
                if ( $f['guest_price'] === null ) $wpdb->query( $wpdb->prepare( "UPDATE {$ti} SET guest_price = NULL WHERE id = %d", $op === 'item_add' ? $wpdb->insert_id : absint( $P['item'] ?? 0 ) ) );
                self::back( [ 'tab' => 'items', 'ok' => 1 ] );
            case 'item_del':
                $id = absint( $P['item'] ?? 0 ); $used = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$te} WHERE item_id = %d", $id ) );
                if ( $used ) $wpdb->update( $ti, [ 'active' => 0 ], [ 'id' => $id ] ); else $wpdb->delete( $ti, [ 'id' => $id ] );
                self::back( [ 'tab' => 'items', 'ok' => 1 ] );
            case 'entry_add':
                $mid = absint( $P['member_id'] ?? 0 ); $lines = [ absint( $P['item'] ?? 0 ) => absint( $P['qty'] ?? 1 ) ];
                $r = self::record( $mid, sanitize_text_field( $P['gname'] ?? '' ), $lines, 'admin', ! empty( $P['cash'] ) );
                self::back( [ 'tab' => 'entries' ] + ( is_wp_error( $r ) ? [ 'err' => rawurlencode( $r->get_error_message() ) ] : [ 'ok' => 1 ] ) );
            case 'entry_void': case 'entry_restore':
                $wpdb->query( $wpdb->prepare( "UPDATE {$te} SET voided = %d WHERE id = %d AND invoice_id IS NULL", $op === 'entry_void' ? 1 : 0, absint( $P['entry'] ?? 0 ) ) );
                self::back( [ 'tab' => 'entries', 'ok' => 1, 'month' => sanitize_text_field( $P['month'] ?? '' ) ] );
            case 'bill_create':
                $period = preg_match( '/^\d{4}-\d{2}$/', $P['period'] ?? '' ) ? $P['period'] : wp_date( 'Y-m' ); $ids = self::create_invoices( $period ); $sent = 0;
                if ( ! empty( $P['send'] ) ) foreach ( $ids as $iid ) if ( self::send_invoice( $iid ) ) $sent++;
                self::back( [ 'tab' => 'billing', 'created' => count( $ids ), 'sent' => $sent ] );
            case 'invoice_send':
                $ok = self::send_invoice( absint( $P['invoice'] ?? 0 ) );
                self::back( [ 'tab' => 'billing' ] + ( $ok ? [ 'sent' => 1 ] : [ 'err' => rawurlencode( 'Mail nicht gesendet (keine E-Mail-Adresse oder Rechnung nicht mehr offen).' ) ] ) );
            case 'invoice_send_all':
                $n = 0; foreach ( self::invoices( 'open' ) as $i ) if ( ! $i->sent_at && self::send_invoice( $i->id ) ) $n++;
                self::back( [ 'tab' => 'billing', 'sent' => $n ] );
            case 'invoice_paid':
                $via = in_array( $P['via'] ?? '', [ 'transfer', 'cash', 'other' ], true ) ? $P['via'] : 'transfer'; self::mark_paid( absint( $P['invoice'] ?? 0 ), $via ); self::back( [ 'tab' => 'billing', 'ok' => 1 ] );
            case 'invoice_void': self::void_invoice( absint( $P['invoice'] ?? 0 ) ); self::back( [ 'tab' => 'billing', 'ok' => 1 ] );
            case 'settings':
                $mode = isset( self::PIN_MODES[ $P['pin_mode'] ?? '' ] ) ? $P['pin_mode'] : 'off';
                foreach ( [ 'tab_pin_mode' => $mode, 'tab_guest_on' => ! empty( $P['guest_on'] ) ? '1' : '0', 'tab_cash_on' => ! empty( $P['cash_on'] ) ? '1' : '0', 'tab_min_invoice' => (string) ( $price( 'min_invoice' ) ?? 0 ),
                    'tab_auto' => ! empty( $P['auto'] ) ? '1' : '0', 'tab_auto_day' => (string) min( 28, max( 1, absint( $P['auto_day'] ?? 3 ) ) ), 'tab_pay_info' => sanitize_textarea_field( $P['pay_info'] ?? '' ),
                    'tab_subject' => sanitize_text_field( $P['subject'] ?? '' ) ?: self::DEFAULT_SUBJECT, 'tab_body' => sanitize_textarea_field( $P['body'] ?? '' ) ?: self::DEFAULT_BODY,
                    'tab_title' => mb_substr( sanitize_text_field( $P['title'] ?? '' ), 0, 60 ) ?: 'Getränke & Verzehr', 'tab_retention_months' => (string) min( 120, max( 6, absint( $P['retention'] ?? 36 ) ) ) ] as $k => $val ) TB_Database::update_setting( $k, $val );
                self::back( [ 'tab' => 'settings', 'ok' => 1 ] );
            case 'token_regen': TB_Database::update_setting( 'tab_token', strtolower( wp_generate_password( 20, false ) ) ); self::back( [ 'tab' => 'settings', 'ok' => 1 ] );
            case 'pin_set':
                $mid = absint( $P['member_id'] ?? 0 ); if ( ! $mid ) self::back( [ 'tab' => 'settings', 'err' => rawurlencode( 'Bitte ein Mitglied wählen.' ) ] );
                $pin = sprintf( '%04d', wp_rand( 0, 9999 ) ); self::set_pin( $mid, $pin );
                $m = $wpdb->get_row( $wpdb->prepare( "SELECT first_name, last_name, email FROM " . self::t( 'tb_members' ) . " WHERE id = %d", $mid ) ); $mailed = false;
                if ( ! empty( $P['mail'] ) && $m && is_email( (string) $m->email ) )
                    $mailed = (bool) TB_Mailer::send_and_archive( $m->email, 'Deine PIN für Getränke & Verzehr', "Hallo {$m->first_name},\n\ndeine persönliche PIN für die Verzehr-Erfassung am Tresen lautet: {$pin}\n\nBitte gib sie niemandem weiter.\n\n" . wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) );
                set_transient( 'tb_tab_pin_' . get_current_user_id(), [ 'name' => $m ? $m->first_name . ' ' . $m->last_name : '', 'pin' => $pin, 'mailed' => $mailed ], 5 * MINUTE_IN_SECONDS );
                self::back( [ 'tab' => 'settings', 'pin' => 1 ] );
            case 'pin_clear': self::clear_pin( absint( $P['member_id'] ?? 0 ) ); self::back( [ 'tab' => 'settings', 'ok' => 1 ] );
        }
        self::back( [ 'tab' => $tab ] );
    }

    /** Druckseite mit QR-Code zum Aushängen am Tresen. */
    public static function qr_page() {
        if ( ! self::can() ) wp_die( 'Keine Berechtigung.', '', [ 'response' => 403 ] ); check_admin_referer( 'tb_tab_qr' );
        $url = self::link(); $club = esc_html( wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) ); $title = esc_html( self::cfg()['title'] );
        nocache_headers();
        echo '<!DOCTYPE html><html lang="de"><head><meta charset="utf-8"><title>QR-Code ' . $title . '</title><script src="' . esc_url( TB_PLUGIN_URL . 'assets/vendor/qrcodejs/qrcode.min.js' ) . '"></script>'
           . '<style>@page{size:A4;margin:15mm}body{font-family:Arial,sans-serif;text-align:center;color:#222}.bar{padding:10px;background:#f3f3f3}@media print{.bar{display:none}}h1{font-size:34pt;margin:20mm 0 6mm}#qr{display:inline-block;margin:8mm 0}#qr img,#qr canvas{width:100mm!important;height:100mm!important}.u{font-size:10pt;color:#666;word-break:break-all}</style></head><body>'
           . '<div class="bar"><button onclick="window.print()">🖨 Drucken</button> Tipp: laminieren und am Tresen aufhängen.</div><h1>🍺 ' . $title . '</h1><p style="font-size:18pt">Scannen, Namen suchen, Getränke buchen.</p><div id="qr" data-url="' . esc_attr( $url ) . '"></div><p>' . $club . '</p><p class="u">' . esc_html( $url ) . '</p>'
           . '<script>var el=document.getElementById("qr");if(window.QRCode)new QRCode(el,{text:el.dataset.url,width:300,height:300,correctLevel:QRCode.CorrectLevel.M});else el.textContent="QR-Code konnte nicht geladen werden – bitte den Link unten verwenden.";</script></body></html>';
        exit;
    }
}
