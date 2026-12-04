<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Wirtschaftsplan (Modul „budget“, Standard aus; setzt das Modul „bank“ voraus).
 * Planposten pro Jahr (Einnahme/Ausgabe, optional Kategorie und Sphäre, Status geplant/beantragt/zugesagt/erledigt),
 * die unabhängig vom Kontoauszug angelegt werden. Später können beliebig viele Buchungen einem Posten zugeordnet
 * werden (und eine Buchung mehreren Posten) – daraus ergibt sich Ist, Rest und Abweichung.
 * Dazu eine automatische Zeile „Mitgliedsbeiträge“: aktive Mitglieder × aktuelle Tarife (bestehende Beitragsbuchungen
 * des Jahres zählen mit ihrem echten Betrag). Alle Angaben außer Titel, Art und Betrag sind freiwillig.
 */
class TB_Budget {

    const STATUS = [ 'planned' => 'geplant', 'applied' => 'beantragt', 'granted' => 'zugesagt', 'done' => 'erledigt' ];

    public static function active() { return TB_Modules::enabled( 'budget' ); }
    public static function can()      { return self::active() && TB_Bank::can(); }
    public static function can_view() { return self::active() && TB_Bank::can_view(); }
    private static function t( $n ) { global $wpdb; return $wpdb->prefix . $n; }

    public static function init() {
        add_action( 'admin_post_tb_budget', [ __CLASS__, 'handle' ] );
    }

    // ── Einstellungen ────────────────────────────────────────────────────
    public static function fee_on()       { return TB_Database::get_setting( 'budget_fee_auto', '1' ) === '1'; }
    public static function fee_discount() { return max( 0, min( 100, (float) str_replace( ',', '.', (string) TB_Database::get_setting( 'budget_fee_discount', '0' ) ) ) ); }

    // ── Daten ────────────────────────────────────────────────────────────
    public static function items( $year ) {
        global $wpdb;
        return (array) $wpdb->get_results( $wpdb->prepare( "SELECT i.*, COALESCE(( SELECT SUM(l.amount) FROM " . self::t( 'tb_budget_links' ) . " l WHERE l.item_id = i.id ), 0) AS actual FROM " . self::t( 'tb_budget_items' ) . " i WHERE i.year = %d ORDER BY FIELD(i.kind,'income','expense'), i.due_date IS NULL, i.due_date, i.id", $year ) );
    }
    public static function item( $id ) { global $wpdb; return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM " . self::t( 'tb_budget_items' ) . " WHERE id = %d", $id ) ); }
    public static function item_links( $item_id ) {
        global $wpdb;
        return (array) $wpdb->get_results( $wpdb->prepare( "SELECT l.*, t.tx_date, t.counterparty, t.purpose FROM " . self::t( 'tb_budget_links' ) . " l JOIN " . self::t( 'tb_bank_tx' ) . " t ON t.id = l.tx_id WHERE l.item_id = %d ORDER BY t.tx_date", $item_id ) );
    }
    public static function tx_links( $tx_id ) {
        global $wpdb;
        return (array) $wpdb->get_results( $wpdb->prepare( "SELECT l.*, i.title, i.year, i.kind FROM " . self::t( 'tb_budget_links' ) . " l JOIN " . self::t( 'tb_budget_items' ) . " i ON i.id = l.item_id WHERE l.tx_id = %d ORDER BY i.title", $tx_id ) );
    }
    public static function years() {
        global $wpdb; $y = array_map( 'intval', (array) $wpdb->get_col( "SELECT DISTINCT year FROM " . self::t( 'tb_budget_items' ) ) );
        $now = (int) current_time( 'Y' ); $y[] = $now; $y[] = $now + 1; $y = array_unique( $y ); rsort( $y ); return $y;
    }
    public static function effective_sphere( $it ) {
        if ( ! empty( $it->sphere ) && isset( TB_Bank::SPHERES[ $it->sphere ] ) ) return $it->sphere;
        if ( ! empty( $it->category_id ) && ( $c = TB_Bank::category( (int) $it->category_id ) ) && ! empty( $c->sphere ) && isset( TB_Bank::SPHERES[ $c->sphere ] ) ) return $c->sphere;
        return 'none';
    }
    public static function eff_status( $it ) {
        $amt = (float) $it->amount; $act = (float) ( $it->actual ?? 0 );
        if ( $amt > 0 && $act + 0.005 >= $amt ) return 'done';
        return isset( self::STATUS[ $it->status ] ) ? $it->status : 'planned';
    }

    /** Beitragsprognose: aktive Mitglieder × Tarif; vorhandene Beitragsbuchungen des Jahres zählen mit ihrem Betrag. */
    public static function fee_forecast( $year ) {
        global $wpdb; $p = $wpdb->prefix; $year = (int) $year;
        $first = sprintf( '%04d-01-01', $year );
        $rows = (array) $wpdb->get_results( $wpdb->prepare(
            "SELECT m.id, COALESCE(c.annual_fee,0) AS fee,
                    (SELECT SUM(f.amount) FROM {$p}tb_fee_records f WHERE f.member_id = m.id AND f.year = %d AND f.status IN ('open','paid')) AS rec,
                    (SELECT COUNT(*) FROM {$p}tb_fee_records f2 WHERE f2.member_id = m.id AND f2.year = %d AND f2.status IN ('waived')) AS waived
             FROM {$p}tb_members m LEFT JOIN {$p}tb_member_categories c ON c.id = m.category_id
             WHERE m.status = 'active' AND ( m.exit_date IS NULL OR m.exit_date >= %s )", $year, $year, $first ) );
        $sum = 0.0; $n = 0; $fixed = 0;
        foreach ( $rows as $r ) {
            if ( $r->rec !== null ) { $sum += (float) $r->rec; $fixed++; }
            elseif ( (int) $r->waived ) { /* erlassen */ }
            else $sum += (float) $r->fee;
            $n++;
        }
        $disc = self::fee_discount(); $plan = round( $sum * ( 1 - $disc / 100 ), 2 );
        $paid = (float) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(amount),0) FROM {$p}tb_fee_records WHERE year = %d AND status = 'paid'", $year ) );
        return [ 'plan' => $plan, 'raw' => round( $sum, 2 ), 'actual' => round( $paid, 2 ), 'members' => $n, 'fixed' => $fixed, 'discount' => $disc ];
    }

    /** Kennzahlen eines Jahres für Übersicht und Bericht. */
    public static function summary( $year ) {
        $items = self::items( $year ); $s = [ 'income' => [ 'plan' => 0.0, 'open_app' => 0.0, 'actual' => 0.0 ], 'expense' => [ 'plan' => 0.0, 'open_app' => 0.0, 'actual' => 0.0 ], 'spheres' => [] ];
        foreach ( $items as $it ) {
            $k = $it->kind === 'income' ? 'income' : 'expense'; $a = (float) $it->amount; $st = self::eff_status( $it ); $sp = self::effective_sphere( $it );
            if ( $st === 'applied' ) $s[ $k ]['open_app'] += $a; else $s[ $k ]['plan'] += $a;
            $s[ $k ]['actual'] += (float) $it->actual;
            if ( ! isset( $s['spheres'][ $sp ] ) ) $s['spheres'][ $sp ] = [ 'income' => 0.0, 'expense' => 0.0 ];
            if ( $st !== 'applied' ) $s['spheres'][ $sp ][ $k ] += $a;
        }
        $fee = null;
        if ( self::fee_on() && TB_Modules::enabled( 'fees' ) ) {
            $fee = self::fee_forecast( $year ); $s['income']['plan'] += $fee['plan']; $s['income']['actual'] += $fee['actual'];
            if ( ! isset( $s['spheres']['ideell'] ) ) $s['spheres']['ideell'] = [ 'income' => 0.0, 'expense' => 0.0 ];
            $s['spheres']['ideell']['income'] += $fee['plan'];
        }
        $s['fee'] = $fee; $s['items'] = $items; return $s;
    }

    /** Bilanz einer Veranstaltung: Teilnahmegebühren (aus der Teilnehmerliste) + Posten des Wirtschaftsplans mit Veranstaltungsbezug. */
    public static function event_items( $eid ) {
        global $wpdb;
        return (array) $wpdb->get_results( $wpdb->prepare( "SELECT i.*, COALESCE(( SELECT SUM(l.amount) FROM " . self::t( 'tb_budget_links' ) . " l WHERE l.item_id = i.id ), 0) AS actual FROM " . self::t( 'tb_budget_items' ) . " i WHERE i.event_id = %d ORDER BY FIELD(i.kind,'income','expense'), i.id", (int) $eid ) );
    }
    public static function event_balance( $eid ) {
        global $wpdb; $tp = self::t( 'tb_event_part' );
        $f = $wpdb->get_row( $wpdb->prepare( "SELECT COALESCE(SUM(CASE WHEN fee_status='paid' THEN fee_amount END),0) paid, COALESCE(SUM(CASE WHEN fee_status='open' THEN fee_amount END),0) open_amt, COALESCE(SUM(CASE WHEN status='yes' THEN persons END),0) persons, COALESCE(SUM(CASE WHEN status='yes' AND attended=1 THEN persons END),0) came FROM {$tp} WHERE event_id = %d", (int) $eid ) );
        $b = [ 'fees_paid' => (float) $f->paid, 'fees_open' => (float) $f->open_amt, 'persons' => (int) $f->persons, 'came' => (int) $f->came, 'items' => [], 'in_plan' => 0.0, 'in_act' => 0.0, 'out_plan' => 0.0, 'out_act' => 0.0 ];
        if ( self::active() ) foreach ( self::event_items( $eid ) as $it ) {
            $b['items'][] = $it; $k = $it->kind === 'income' ? 'in' : 'out';
            if ( self::eff_status( $it ) !== 'applied' ) $b[ $k . '_plan' ] += (float) $it->amount;
            $b[ $k . '_act' ] += (float) $it->actual;
        }
        $b['income_plan'] = round( $b['fees_paid'] + $b['fees_open'] + $b['in_plan'], 2 ); $b['income_act'] = round( $b['fees_paid'] + $b['in_act'], 2 );
        $b['expense_plan'] = round( $b['out_plan'], 2 ); $b['expense_act'] = round( $b['out_act'], 2 );
        $b['result_plan'] = round( $b['income_plan'] - $b['expense_plan'], 2 ); $b['result_act'] = round( $b['income_act'] - $b['expense_act'], 2 );
        return $b;
    }

    // ── Zuordnung Buchung ↔ Posten ──────────────────────────────────────
    public static function tx_assigned( $tx_id ) { global $wpdb; return (float) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(amount),0) FROM " . self::t( 'tb_budget_links' ) . " WHERE tx_id = %d", $tx_id ) ); }

    /** Abschnitt in der Buchungsansicht (Kontoauszug & Kassenbuch). */
    public static function tx_section( $tx, $rw, $locked ) {
        if ( ! self::can_view() ) return;
        $links = self::tx_links( $tx->id ); $abs = abs( (float) $tx->amount ); $rest = round( $abs - self::tx_assigned( $tx->id ), 2 );
        $kind = (float) $tx->amount >= 0 ? 'income' : 'expense'; $year = (int) substr( (string) $tx->tx_date, 0, 4 );
        echo '<h2>📊 ' . esc_html__( 'Wirtschaftsplan', 'club-manager' ) . '</h2>';
        if ( $links ) { echo '<ul style="list-style:none;margin:0 0 10px">'; foreach ( $links as $l ) {
            echo '<li style="margin:4px 0">' . esc_html( $l->title . ' (' . $l->year . ')' ) . ' – <strong>' . esc_html( TB_Bank::money( $l->amount ) ) . '</strong>';
            if ( $rw && ! $locked ) { self::mini_form( 'link_del', [ 'link' => $l->id, 'tx' => $tx->id ] ); echo '<button class="button-link" style="color:#b32d2e;margin-left:8px" onclick="return confirm(\'Zuordnung zum Posten lösen?\')">✕</button></form>'; }
            echo '</li>'; } echo '</ul>'; }
        else echo '<p class="description">' . esc_html__( 'Keinem Planposten zugeordnet (freiwillig).', 'club-manager' ) . '</p>';
        if ( ! $rw || $locked ) return;
        global $wpdb; $cands = (array) $wpdb->get_results( $wpdb->prepare( "SELECT id, title, year, amount FROM " . self::t( 'tb_budget_items' ) . " WHERE kind = %s AND year BETWEEN %d AND %d ORDER BY year DESC, title", $kind, $year - 1, $year + 1 ) );
        if ( ! $cands || $rest <= 0 ) { if ( ! $cands ) echo '<p class="description">' . esc_html__( 'Noch keine passenden Planposten angelegt (Finanzen → Wirtschaftsplan).', 'club-manager' ) . '</p>'; return; }
        self::mini_form( 'link_add', [ 'tx' => $tx->id ] );
        echo '<select name="item" required><option value="">' . esc_html__( '— Posten wählen —', 'club-manager' ) . '</option>';
        foreach ( $cands as $c ) echo '<option value="' . (int) $c->id . '">' . esc_html( $c->title . ' (' . $c->year . ', Plan ' . TB_Bank::money( $c->amount ) . ')' ) . '</option>';
        echo '</select> <input type="text" name="amount" value="' . esc_attr( number_format( $rest, 2, ',', '' ) ) . '" style="width:90px" title="' . esc_attr__( 'Betrag aus dieser Buchung', 'club-manager' ) . '"> <button class="button">' . esc_html__( 'Zuordnen', 'club-manager' ) . '</button> <span class="description">' . esc_html( sprintf( __( 'Noch frei aus dieser Buchung: %s', 'club-manager' ), TB_Bank::money( $rest ) ) ) . '</span></form>';
    }
    private static function mini_form( $op, $fields ) {
        echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline">'; wp_nonce_field( 'tb_budget' );
        echo '<input type="hidden" name="action" value="tb_budget"><input type="hidden" name="op" value="' . esc_attr( $op ) . '"><input type="hidden" name="back" value="bank">';
        foreach ( $fields as $k => $v ) echo '<input type="hidden" name="' . esc_attr( $k ) . '" value="' . esc_attr( $v ) . '">';
    }

    // ── Handler ──────────────────────────────────────────────────────────
    private static function back( array $args = [], $bank_tx = 0 ) {
        if ( $bank_tx ) wp_safe_redirect( add_query_arg( [ 'page' => 'tennis-bank', 'tab' => 'tx', 'id' => (int) $bank_tx ], admin_url( 'admin.php' ) ) );
        else wp_safe_redirect( add_query_arg( array_merge( [ 'page' => 'tennis-budget' ], $args ), admin_url( 'admin.php' ) ) );
        exit;
    }
    private static function num( $v ) { $v = trim( str_replace( [ '€', ' ' ], '', (string) $v ) ); if ( strpos( $v, ',' ) !== false ) $v = str_replace( '.', '', $v ); return round( (float) str_replace( ',', '.', $v ), 2 ); }

    public static function handle() {
        check_admin_referer( 'tb_budget' ); if ( ! self::can() ) wp_die( __( 'Keine Berechtigung.', 'club-manager' ) );
        global $wpdb; $P = wp_unslash( $_POST ); $op = sanitize_key( $P['op'] ?? '' ); $year = absint( $P['year'] ?? current_time( 'Y' ) ); $ti = self::t( 'tb_budget_items' ); $tl = self::t( 'tb_budget_links' );
        $fields = function () use ( $P, $year ) {
            $kind = ( $P['kind'] ?? '' ) === 'income' ? 'income' : 'expense';
            $cat = absint( $P['category_id'] ?? 0 ); $sph = sanitize_key( $P['sphere'] ?? '' );
            $due = ! empty( $P['due_date'] ) ? gmdate( 'Y-m-d', strtotime( $P['due_date'] ) ) : null;
            return [ 'year' => $year, 'title' => mb_substr( sanitize_text_field( $P['title'] ?? '' ), 0, 160 ), 'kind' => $kind, 'category_id' => $cat ?: null,
                'sphere' => isset( TB_Bank::SPHERES[ $sph ] ) && $sph !== 'none' ? $sph : '', 'amount' => abs( self::num( $P['amount'] ?? 0 ) ),
                'status' => isset( self::STATUS[ $P['status'] ?? '' ] ) ? $P['status'] : 'planned', 'due_date' => $due, 'note' => mb_substr( sanitize_textarea_field( $P['note'] ?? '' ), 0, 1000 ),
                'event_id' => absint( $P['event_id'] ?? 0 ) ?: null ];
        };
        switch ( $op ) {
            case 'item_add': case 'item_save':
                $f = $fields(); if ( $f['title'] === '' ) self::back( [ 'year' => $year, 'err' => rawurlencode( 'Bitte einen Titel angeben.' ) ] );
                if ( $op === 'item_add' ) { $f['created_at'] = current_time( 'mysql' ); $wpdb->insert( $ti, $f ); }
                else { $id = absint( $P['item'] ?? 0 ); unset( $f['year'] ); $wpdb->update( $ti, $f, [ 'id' => $id ] );
                    foreach ( [ 'category_id', 'due_date', 'event_id' ] as $k ) if ( $f[ $k ] === null ) $wpdb->query( $wpdb->prepare( "UPDATE {$ti} SET {$k} = NULL WHERE id = %d", $id ) ); }
                self::back( [ 'year' => $year, 'ok' => 1 ] );
            case 'item_del':
                $id = absint( $P['item'] ?? 0 ); $wpdb->delete( $tl, [ 'item_id' => $id ] ); $wpdb->delete( $ti, [ 'id' => $id ] ); self::back( [ 'year' => $year, 'ok' => 1 ] );
            case 'item_copy':   // Posten des Vorjahrs übernehmen (Status „geplant“, ohne Zuordnungen)
                $n = 0; foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$ti} WHERE year = %d", $year - 1 ) ) as $r ) {
                    if ( $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$ti} WHERE year = %d AND title = %s AND kind = %s", $year, $r->title, $r->kind ) ) ) continue;
                    $due = $r->due_date ? gmdate( 'Y-m-d', strtotime( $r->due_date . ' +1 year' ) ) : null;
                    $wpdb->insert( $ti, [ 'year' => $year, 'title' => $r->title, 'kind' => $r->kind, 'category_id' => $r->category_id, 'sphere' => $r->sphere, 'amount' => $r->amount, 'status' => 'planned', 'due_date' => $due, 'note' => $r->note, 'event_id' => null, 'created_at' => current_time( 'mysql' ) ] ); $n++; }
                self::back( [ 'year' => $year, 'copied' => $n ] );
            case 'settings':
                TB_Database::update_setting( 'budget_fee_auto', ! empty( $P['fee_auto'] ) ? '1' : '0' );
                TB_Database::update_setting( 'budget_fee_discount', (string) max( 0, min( 100, self::num( $P['fee_discount'] ?? 0 ) ) ) );
                self::back( [ 'year' => $year, 'ok' => 1 ] );
            case 'link_add':
                $tx = TB_Bank::get( absint( $P['tx'] ?? 0 ) ); $it = self::item( absint( $P['item'] ?? 0 ) ); if ( ! $tx || ! $it ) self::back();
                if ( TB_Bank::is_locked( $tx->tx_date ) ) self::back( [], $tx->id );
                $rest = round( abs( (float) $tx->amount ) - self::tx_assigned( $tx->id ), 2 ); $amt = min( abs( self::num( $P['amount'] ?? 0 ) ), $rest );
                $same = ( (float) $tx->amount >= 0 ) === ( $it->kind === 'income' );
                if ( $amt > 0 && $same ) { $ex = $wpdb->get_row( $wpdb->prepare( "SELECT id, amount FROM {$tl} WHERE item_id = %d AND tx_id = %d", $it->id, $tx->id ) );
                    if ( $ex ) $wpdb->update( $tl, [ 'amount' => round( (float) $ex->amount + $amt, 2 ) ], [ 'id' => $ex->id ] ); else $wpdb->insert( $tl, [ 'item_id' => $it->id, 'tx_id' => $tx->id, 'amount' => $amt ] );
                    if ( class_exists( 'TB_Audit' ) ) TB_Audit::log( 'budget_link', 'bank_tx', $tx->id, $it->title, [ 'Betrag' => $amt ] ); }
                self::back( [], $tx->id );
            case 'link_del':
                $l = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$tl} WHERE id = %d", absint( $P['link'] ?? 0 ) ) ); $tx = $l ? TB_Bank::get( (int) $l->tx_id ) : null;
                if ( $tx && ! TB_Bank::is_locked( $tx->tx_date ) ) $wpdb->delete( $tl, [ 'id' => $l->id ] );
                self::back( [], $tx ? $tx->id : 0 );
        }
        self::back();
    }
}
