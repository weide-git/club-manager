<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Vorstandsbericht.
 *
 * Bereiche (einzeln wählbar): Mitglieder, Finanzen (nur Administratoren), Platzbelegung & Buchungen,
 * Betrieb (Mängel, Prüfungen, Zählerverbrauch – je nach eingeschalteten Modulen). Jeder Wert mit
 * Vergleich zum gleichen Zeitraum des Vorjahres, wo sinnvoll.
 * Ausgabe als druckbare Seite (Strg+P → PDF) und – optional, Standard AUS – regelmäßig per E-Mail
 * (wöchentlich, monatlich, vierteljährlich oder jährlich, jeweils für den abgelaufenen Zeitraum).
 * Das HTML kommt ohne Skripte und Bilder aus (Balken als Tabellen), damit es auch in Mailprogrammen funktioniert.
 */
class TB_Board_Report {

    const SECTIONS  = [ 'members' => 'Mitglieder', 'finance' => 'Finanzen', 'courts' => 'Platzbelegung & Buchungen', 'operations' => 'Betrieb' ];
    const INTERVALS = [ 'weekly' => 'wöchentlich (montags, Vorwoche)', 'monthly' => 'monatlich (am 1., Vormonat)', 'quarterly' => 'vierteljährlich (Vorquartal)', 'yearly' => 'jährlich (am 1. Januar, Vorjahr)' ];

    public static function init() {
        add_action( 'tb_reminder_cron', [ __CLASS__, 'daily' ] );
    }

    // ── Einstellungen (Mail Standard AUS) ─────────────────────────────

    public static function mail_enabled()  { return TB_Database::get_setting( 'board_mail_enabled', '0' ) === '1'; }
    public static function mail_interval() { $i = (string) TB_Database::get_setting( 'board_mail_interval', 'monthly' ); return isset( self::INTERVALS[ $i ] ) ? $i : 'monthly'; }
    public static function mail_emails()   { return TB_Inventory::parse_emails( TB_Database::get_setting( 'board_mail_emails', '' ) ); }
    public static function mail_sections() {
        $s = array_values( array_intersect( array_keys( self::SECTIONS ), explode( ',', (string) TB_Database::get_setting( 'board_mail_sections', 'members,finance,courts,operations' ) ) ) );
        return $s;
    }
    public static function can_view()      { return current_user_can( 'administrator' ) || TB_Roles::user_can( 'tb_view_reports' ); }
    /** Bereiche, die der aktuelle Nutzer sehen darf (Finanzen nur für Administratoren bzw. beim Mailversand). */
    public static function allowed_sections( $for_mail = false ) {
        $s = array_keys( self::SECTIONS );
        if ( ! $for_mail && ! current_user_can( 'administrator' ) ) $s = array_diff( $s, [ 'finance' ] );
        if ( ! self::operations_available() ) $s = array_diff( $s, [ 'operations' ] );
        // Nur Bereiche eingeschalteter Module
        if ( ! TB_Modules::enabled( 'members' ) ) $s = array_diff( $s, [ 'members' ] );
        if ( ! TB_Modules::enabled( 'booking' ) ) $s = array_diff( $s, [ 'courts' ] );
        if ( ! TB_Modules::enabled( 'fees' ) && ! TB_Modules::enabled( 'donations' ) ) $s = array_diff( $s, [ 'finance' ] );
        return array_values( $s );
    }
    public static function operations_available() { return TB_Defects::active() || TB_Inventory::active() || TB_Meters::active(); }

    // ── Daten ─────────────────────────────────────────────────────────

    private static function prev_year( $d ) { return date( 'Y-m-d', strtotime( $d . ' -1 year' ) ); }

    public static function members_data( $from, $to ) {
        global $wpdb;
        $t = $wpdb->prefix . 'tb_members'; $base = "status <> 'pending_approval'";
        $active_at = fn( $d ) => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t} WHERE {$base} AND entry_date IS NOT NULL AND entry_date <= %s AND ( exit_date IS NULL OR exit_date > %s ) AND ( status = 'active' OR exit_date IS NOT NULL )", $d, $d ) );
        $count = fn( $col, $f, $tt ) => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t} WHERE {$base} AND {$col} BETWEEN %s AND %s", $f, $tt ) );
        $reasons = function ( $col, $date ) use ( $wpdb, $t, $base, $from, $to ) {
            $rows = $wpdb->get_results( $wpdb->prepare( "SELECT COALESCE(NULLIF(TRIM({$col}),''),'') label, COUNT(*) n FROM {$t} WHERE {$base} AND {$date} BETWEEN %s AND %s GROUP BY label ORDER BY (label='') ASC, n DESC", $from, $to ) );
            $out = []; foreach ( $rows as $r ) $out[ $r->label === '' ? 'Ohne Angabe' : $r->label ] = (int) $r->n; return $out;
        };
        $cats = $wpdb->get_results( "SELECT COALESCE(c.name,'Ohne Kategorie') name, COUNT(*) n FROM {$t} m LEFT JOIN {$wpdb->prefix}tb_member_categories c ON c.id = m.category_id WHERE m.status = 'active' GROUP BY name ORDER BY n DESC" );
        $ages = [];
        foreach ( TB_Members::get_age_brackets() as $b ) $ages[ $b->label ] = [ 'm' => 0, 'f' => 0, 'o' => 0, 'min' => (int) $b->min_age, 'max' => $b->max_age !== null ? (int) $b->max_age : null ];
        foreach ( $wpdb->get_results( "SELECT TIMESTAMPDIFF(YEAR, birthdate, CURDATE()) age, gender FROM {$t} WHERE status = 'active' AND birthdate IS NOT NULL" ) as $r ) {
            foreach ( $ages as $l => &$g ) if ( (int) $r->age >= $g['min'] && ( $g['max'] === null || (int) $r->age <= $g['max'] ) ) { $k = $r->gender === 'm' ? 'm' : ( $r->gender === 'f' ? 'f' : 'o' ); $g[ $k ]++; break; }
            unset( $g );
        }
        return [
            'active_now'   => (int) TB_Members::count( 'active' ),
            'active_end'   => $active_at( $to ),
            'active_end_py'=> $active_at( self::prev_year( $to ) ),
            'entries'      => $count( 'entry_date', $from, $to ),
            'entries_py'   => $count( 'entry_date', self::prev_year( $from ), self::prev_year( $to ) ),
            'exits'        => $count( 'exit_date', $from, $to ),
            'exits_py'     => $count( 'exit_date', self::prev_year( $from ), self::prev_year( $to ) ),
            'planned_exits'=> (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t} WHERE status = 'active' AND planned_exit_date IS NOT NULL" ),
            'pending'      => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t} WHERE status = 'pending_approval'" ),
            'entry_reasons'=> $reasons( 'entry_reason', 'entry_date' ),
            'exit_reasons' => $reasons( 'exit_reason', 'exit_date' ),
            'categories'   => array_map( fn( $r ) => [ $r->name, (int) $r->n ], $cats ),
            'ages'         => $ages,
            'no_exit_date' => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t} WHERE status = 'inactive' AND exit_date IS NULL" ),
            'no_exit_list' => $wpdb->get_results( "SELECT id, first_name, last_name FROM {$t} WHERE status = 'inactive' AND exit_date IS NULL ORDER BY last_name, first_name LIMIT 10" ),
        ];
    }

    /** Finanzen plus Wirtschaftsplan, Kassenbuch, Getränke und Veranstaltungen (je nach aktiven Modulen). */
    public static function finance_data( $from, $to ) {
        global $wpdb; $p = $wpdb->prefix; $d = self::finance_base( $from, $to ); $y = (int) substr( $to, 0, 4 ); $same = (int) substr( $from, 0, 4 ) === $y;
        $d['year'] = $y; $d['budget'] = null; $d['bank'] = null; $d['tab'] = null; $d['events'] = [];
        if ( class_exists( 'TB_Budget' ) && TB_Budget::active() ) $d['budget'] = TB_Budget::summary( $y );
        if ( $same && class_exists( 'TB_Bank' ) && TB_Bank::active() ) { $ys = TB_Bank::year_summary( $y ); $d['bank'] = [ 'in' => (float) $ys['total_in'], 'out' => (float) $ys['total_out'], 'unassigned' => (int) $ys['unassigned'] ]; }
        if ( class_exists( 'TB_Tab' ) && TB_Tab::active() ) {
            $r = $wpdb->get_row( $wpdb->prepare( "SELECT COALESCE(SUM(CASE WHEN status='paid' AND paid_date BETWEEN %s AND %s THEN amount END),0) paid, COALESCE(SUM(CASE WHEN status IN ('open','sent') THEN amount END),0) open_amt FROM {$p}tb_tab_invoices", $from, $to ) );
            $d['tab'] = [ 'paid' => (float) $r->paid, 'open' => (float) $r->open_amt ];
        }
        if ( class_exists( 'TB_Events' ) && TB_Events::active() ) {
            foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT id, title, event_date FROM {$p}tb_events WHERE event_date BETWEEN %s AND %s ORDER BY event_date", $from, $to ) ) as $E ) {
                $b = TB_Budget::event_balance( $E->id );
                if ( $b['persons'] || $b['income_act'] || $b['expense_act'] || $b['income_plan'] || $b['expense_plan'] ) $d['events'][] = [ 'title' => $E->title, 'date' => $E->event_date, 'persons' => $b['persons'], 'came' => $b['came'], 'in' => $b['income_act'], 'out' => $b['expense_act'], 'result' => $b['result_act'] ];
            }
        }
        return $d;
    }

    private static function finance_base( $from, $to ) {
        global $wpdb;
        $p = $wpdb->prefix; $years = range( (int) substr( $from, 0, 4 ), (int) substr( $to, 0, 4 ) );
        $fees = [];
        if ( TB_Modules::enabled( 'fees' ) ) foreach ( $years as $y ) {
            $r = $wpdb->get_row( $wpdb->prepare( "SELECT COUNT(*) n, COALESCE(SUM(amount),0) total, COALESCE(SUM(CASE WHEN status='paid' THEN amount END),0) paid, COALESCE(SUM(CASE WHEN status='open' THEN amount END),0) open, SUM(status='open') open_n, COALESCE(SUM(CASE WHEN status='waived' THEN amount END),0) waived FROM {$p}tb_fee_records WHERE year = %d AND status <> 'cancelled'", $y ) );
            if ( (int) $r->n ) $fees[ $y ] = [ 'n' => (int) $r->n, 'total' => (float) $r->total, 'paid' => (float) $r->paid, 'open' => (float) $r->open, 'open_n' => (int) $r->open_n, 'waived' => (float) $r->waived ];
        }
        $don = fn( $f, $t ) => $wpdb->get_row( $wpdb->prepare( "SELECT COUNT(*) n, COALESCE(SUM(CASE WHEN kind <> 'item' AND is_waiver = 0 THEN amount END),0) money, COALESCE(SUM(CASE WHEN kind = 'item' THEN amount END),0) item, COALESCE(SUM(CASE WHEN is_waiver = 1 THEN amount END),0) waiver, COUNT(DISTINCT donor_id) donors FROM {$p}tb_donations WHERE donation_date BETWEEN %s AND %s", $f, $t ) );
        $has_don = TB_Modules::enabled( 'donations' );
        $d = $has_don ? $don( $from, $to ) : null; $dp = $has_don ? $don( self::prev_year( $from ), self::prev_year( $to ) ) : null;
        $receipts = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$p}tb_donation_receipts WHERE issue_date BETWEEN %s AND %s AND cancelled_at IS NULL", $from, $to ) );
        $court_rev = (float) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(total_price),0) FROM {$p}tb_bookings WHERE status = 'confirmed' AND payment_status = 'paid' AND booking_date BETWEEN %s AND %s", $from, $to ) );
        if ( ! $has_don ) return [ 'fees' => $fees, 'donations' => null, 'receipts' => 0, 'court_revenue' => TB_Modules::enabled( 'booking' ) ? $court_rev : null ];
        return [ 'fees' => $fees, 'donations' => [ 'n' => (int) $d->n, 'donors' => (int) $d->donors, 'money' => (float) $d->money, 'item' => (float) $d->item, 'waiver' => (float) $d->waiver, 'total_py' => (float) $dp->money + (float) $dp->item + (float) $dp->waiver ], 'receipts' => $receipts, 'court_revenue' => $court_rev ];
    }

    public static function operations_data( $from, $to ) {
        global $wpdb;
        $p = $wpdb->prefix; $out = [];
        if ( TB_Defects::active() ) {
            $out['defects'] = [
                'reported' => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$p}tb_defects WHERE created_at BETWEEN %s AND %s", $from . ' 00:00:00', $to . ' 23:59:59' ) ),
                'closed'   => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$p}tb_defects WHERE status IN ('done','rejected') AND resolved_at BETWEEN %s AND %s", $from . ' 00:00:00', $to . ' 23:59:59' ) ),
                'open'     => TB_Defects::open_counts(),
                'avg_days' => (float) $wpdb->get_var( $wpdb->prepare( "SELECT AVG(TIMESTAMPDIFF(HOUR, created_at, resolved_at))/24 FROM {$p}tb_defects WHERE status = 'done' AND resolved_at BETWEEN %s AND %s", $from . ' 00:00:00', $to . ' 23:59:59' ) ),
                'oldest'   => $wpdb->get_results( "SELECT ref, title, location, priority, created_at FROM {$p}tb_defects WHERE status IN ('new','in_progress','waiting') ORDER BY FIELD(priority,'urgent','high','normal','low'), created_at LIMIT 5" ),
            ];
        }
        if ( TB_Inventory::active() ) {
            $c = TB_Inventory::counts(); [ $n, $q, $pp, $cv ] = TB_Inventory::totals();
            $out['inventory'] = [ 'counts' => $c, 'items' => $n, 'value' => $cv,
                'inspections_done' => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$p}tb_inventory_events WHERE type IN ('inspection','maintenance') AND event_date BETWEEN %s AND %s", $from, $to ) ),
                'cost' => (float) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(cost),0) FROM {$p}tb_inventory_events WHERE event_date BETWEEN %s AND %s", $from, $to ) ),
                'due_list' => TB_Inventory::get_items( [ 'status' => 'all', 'due' => 1 ] ) ];
        }
        if ( TB_Meters::active() ) {
            $out['meters'] = [];
            foreach ( TB_Meters::get_meters( true ) as $m ) {
                // Jahresverbrauch: Jahr des Berichtsendes und Vorjahr (Kalenderjahre), dazu der gewählte Zeitraum
                $y = (int) substr( $to, 0, 4 );
                $cur = self::meter_consumption( $m->id, $from, $to );
                $out['meters'][] = [ 'name' => $m->name, 'unit' => $m->unit, 'back' => TB_Meters::backwards( $m ), 'period' => $cur, 'period_from' => $from, 'period_to' => $to, 'year' => $y,
                                     'y0' => self::meter_consumption( $m->id, ( $y - 1 ) . '-01-01', ( $y - 1 ) . '-12-31' ),
                                     'y1' => self::meter_consumption( $m->id, $y . '-01-01', $y . '-12-31' ),
                                     'price' => $m->price_per_unit !== null ? (float) $m->price_per_unit : null ];
            }
        }
        return $out;
    }

    /**
     * Verbrauch eines Zählers im Zeitraum, gleichmäßig auf die Tage zwischen zwei Ablesungen verteilt.
     * Rückgabe: [ value (Saldo), pos (Summe der Intervalle mit Zunahme), neg (Summe der Intervalle mit Rücklauf, ≤ 0), from, to (durch Ablesungen abgedeckter Teil) ] oder null ohne Daten.
     * Hinweis: Ein Zähler, der rückwärts läuft, liefert je Intervall nur den Saldo – echter Bezug und echte Einspeisung sind daraus nicht ablesbar.
     * Gezählt wird ab dem Tag nach einer Ablesung bis einschließlich zum Tag der nächsten (wie in der Monatsauswertung).
     */
    public static function meter_consumption( $meter_id, $from, $to ) {
        $back = TB_Meters::backwards( $meter_id ); $pos = 0.0; $neg = 0.0; $c0 = null; $c1 = null;
        $f = strtotime( $from ); $t = strtotime( $to );
        foreach ( TB_Meters::intervals( $meter_id ) as $iv ) {
            if ( $iv['skip'] || $iv['days'] <= 0 || ( $iv['consumption'] < 0 && ! $back ) ) continue;
            $a = strtotime( $iv['from'] . ' +1 day' ); $b = strtotime( $iv['to'] );      // erster und letzter Tag des Intervalls
            $s = max( $a, $f ); $e = min( $b, $t );
            if ( $e < $s ) continue;
            $days = (int) round( ( $e - $s ) / 86400 ) + 1;
            $part = $iv['consumption'] * $days / $iv['days'];
            if ( $part >= 0 ) $pos += $part; else $neg += $part;
            $c0 = $c0 === null ? $s : min( $c0, $s ); $c1 = $c1 === null ? $e : max( $c1, $e );
        }
        if ( $c0 === null ) return null;
        return [ 'value' => round( $pos + $neg, 2 ), 'pos' => round( $pos, 2 ), 'neg' => round( $neg, 2 ), 'from' => date( 'Y-m-d', $c0 ), 'to' => date( 'Y-m-d', $c1 ) ];
    }

    public static function build( $from, $to, array $sections, $for_mail = false ) {
        $data = [ 'from' => $from, 'to' => $to, 'sections' => $sections ];
        if ( in_array( 'members', $sections, true ) )    $data['members'] = self::members_data( $from, $to );
        if ( in_array( 'finance', $sections, true ) )    $data['finance'] = self::finance_data( $from, $to );
        if ( in_array( 'courts', $sections, true ) )   { $data['courts'] = TB_Utilization::compute( $from, $to ); $data['courts_py'] = TB_Utilization::compute( self::prev_year( $from ), self::prev_year( $to ) ); }
        if ( in_array( 'operations', $sections, true ) ) $data['operations'] = self::operations_data( $from, $to );
        return $data;
    }

    // ── Darstellung (mail- und drucktauglich) ─────────────────────────

    private static function n( $v, $dec = 0 ) { return number_format_i18n( (float) $v, $dec ); }
    private static function eur( $v ) { return number_format_i18n( (float) $v, 2 ) . ' €'; }
    private static function delta( $cur, $prev, $suffix = '' ) {
        if ( $prev === null || $cur === null ) return '';
        $d = $cur - $prev; if ( abs( $d ) < 0.05 ) return ' <span style="color:#888;font-size:12px">(± 0 zum Vorjahr)</span>';
        return ' <span style="color:' . ( $d > 0 ? '#1a7f37' : '#b32d2e' ) . ';font-size:12px">(' . ( $d > 0 ? '+' : '−' ) . esc_html( self::n( abs( $d ), floor( $d ) == $d ? 0 : 1 ) . $suffix ) . ' zum Vorjahr)</span>';
    }
    private static function bar( $pct, $color = '#b01c2e', $width = 220 ) {
        $w = max( 0, min( 100, (float) $pct ) );
        return '<table cellpadding="0" cellspacing="0" style="width:' . $width . 'px;border-collapse:collapse;display:inline-table;vertical-align:middle"><tr>'
            . ( $w > 0 ? '<td style="width:' . $w . '%;background:' . $color . ';height:10px;line-height:10px;font-size:1px">&nbsp;</td>' : '' )
            . ( $w < 100 ? '<td style="background:#eee;height:10px;line-height:10px;font-size:1px">&nbsp;</td>' : '' ) . '</tr></table>';
    }
    private static function kpi( $label, $value, $extra = '' ) {
        return '<td style="padding:10px 14px;border:1px solid #e5e5e5;border-radius:6px;vertical-align:top;background:#fafafa"><div style="font-size:12px;color:#666;text-transform:uppercase;letter-spacing:.04em">' . esc_html( $label ) . '</div><div style="font-size:22px;font-weight:bold;color:#222;margin-top:2px">' . $value . '</div>' . ( $extra ? '<div style="font-size:12px;color:#555;margin-top:2px">' . $extra . '</div>' : '' ) . '</td>';
    }
    private static function h2( $t ) { return '<h2 style="font-size:18px;color:#b01c2e;border-bottom:2px solid #b01c2e;padding-bottom:4px;margin:26px 0 12px">' . esc_html( $t ) . '</h2>'; }
    private static function table( array $head, array $rows, array $align = [] ) {
        $h = '<table cellpadding="0" cellspacing="0" style="border-collapse:collapse;width:100%;font-size:13px;margin:6px 0 12px"><tr>';
        foreach ( $head as $i => $c ) $h .= '<th style="text-align:' . ( $align[ $i ] ?? 'left' ) . ';padding:5px 8px;border-bottom:1px solid #ccc;color:#555;font-weight:600">' . esc_html( $c ) . '</th>';
        $h .= '</tr>';
        foreach ( $rows as $r ) { $h .= '<tr>'; foreach ( $r as $i => $c ) $h .= '<td style="text-align:' . ( $align[ $i ] ?? 'left' ) . ';padding:5px 8px;border-bottom:1px solid #eee">' . $c . '</td>'; $h .= '</tr>'; }
        return $h . '</table>';
    }

    /** Gesamtes Bericht-HTML (ohne <html>-Hülle). $label: Bezeichnung des Zeitraums. */
    public static function render( array $d, $label ) {
        $club = get_bloginfo( 'name' );
        $h  = '<div style="font-family:Arial,Helvetica,sans-serif;color:#222;max-width:820px;line-height:1.45">';
        $h .= '<div style="background:#b01c2e;color:#fff;padding:18px 22px;border-radius:6px"><div style="font-size:12px;letter-spacing:.12em;text-transform:uppercase;opacity:.85">Vorstandsbericht</div><div style="font-size:24px;font-weight:bold;margin-top:4px">' . esc_html( $club ) . '</div><div style="font-size:15px;margin-top:2px">' . esc_html( $label ) . ' · ' . esc_html( date_i18n( 'd.m.Y', strtotime( $d['from'] ) ) . ' – ' . date_i18n( 'd.m.Y', strtotime( $d['to'] ) ) ) . '</div></div>';

        if ( isset( $d['members'] ) ) {
            $m = $d['members'];
            $h .= self::h2( 'Mitglieder' );
            $h .= '<table cellpadding="0" cellspacing="8" style="border-collapse:separate;width:100%"><tr>'
                . self::kpi( 'Aktiv am Stichtag', self::n( $m['active_end'] ), self::delta( $m['active_end'], $m['active_end_py'] ) . ( $m['active_now'] !== $m['active_end'] ? '<br>heute: ' . self::n( $m['active_now'] ) : '' ) )
                . self::kpi( 'Eintritte', self::n( $m['entries'] ), self::delta( $m['entries'], $m['entries_py'] ) )
                . self::kpi( 'Austritte', self::n( $m['exits'] ), self::delta( $m['exits'], $m['exits_py'] ) )
                . self::kpi( 'Gekündigt / Anträge', self::n( $m['planned_exits'] ) . ' / ' . self::n( $m['pending'] ), 'Austritt vorgemerkt / Beitritt offen' )
                . '</tr></table>';
            $rr = function ( $arr, $color ) { $max = max( 1, max( $arr ?: [ 1 ] ) ); $rows = []; foreach ( $arr as $k => $v ) $rows[] = [ esc_html( $k ), self::bar( $v / $max * 100, $k === 'Ohne Angabe' ? '#bbb' : $color, 110 ), self::n( $v ) ]; return $rows; };
            if ( $m['entry_reasons'] || $m['exit_reasons'] ) {
                $h .= '<table cellpadding="0" cellspacing="0" style="width:100%"><tr><td style="vertical-align:top;width:50%;padding-right:10px">';
                $h .= '<strong>Eintrittsgründe</strong>' . ( $m['entry_reasons'] ? self::table( [ 'Grund', '', 'Anzahl' ], $rr( $m['entry_reasons'], '#059669' ), [ 2 => 'right' ] ) : '<p style="color:#888">keine Eintritte</p>' );
                $h .= '</td><td style="vertical-align:top;width:50%;padding-left:10px">';
                $h .= '<strong>Austrittsgründe</strong>' . ( $m['exit_reasons'] ? self::table( [ 'Grund', '', 'Anzahl' ], $rr( $m['exit_reasons'], '#dc2626' ), [ 2 => 'right' ] ) : '<p style="color:#888">keine Austritte</p>' );
                $h .= '</td></tr></table>';
            }
            $rows = []; foreach ( $m['ages'] as $l => $g ) { $sum = $g['m'] + $g['f'] + $g['o']; $rows[] = [ esc_html( $l ), self::n( $g['m'] ), self::n( $g['f'] ), self::n( $g['o'] ), '<strong>' . self::n( $sum ) . '</strong>' ]; }
            $h .= '<table cellpadding="0" cellspacing="0" style="width:100%"><tr><td style="vertical-align:top;width:55%;padding-right:10px"><strong>Altersstruktur (aktive Mitglieder, heute)</strong>' . self::table( [ 'Alter', 'männlich', 'weiblich', 'divers/k. A.', 'gesamt' ], $rows, [ 1 => 'right', 2 => 'right', 3 => 'right', 4 => 'right' ] ) . '</td>';
            $h .= '<td style="vertical-align:top;width:45%;padding-left:10px"><strong>Kategorien (heute)</strong>' . self::table( [ 'Kategorie', 'Anzahl' ], array_map( fn( $c ) => [ esc_html( $c[0] ), self::n( $c[1] ) ], $m['categories'] ), [ 1 => 'right' ] ) . '</td></tr></table>';
            if ( $m['no_exit_date'] ) {
                $links = array_map( fn( $r ) => '<a href="' . esc_url( admin_url( 'admin.php?page=tennis-members&action=edit&id=' . (int) $r->id ) ) . '">' . esc_html( trim( $r->first_name . ' ' . $r->last_name ) ) . '</a>', $m['no_exit_list'] );
                $more = $m['no_exit_date'] > count( $links ) ? ' und ' . self::n( $m['no_exit_date'] - count( $links ) ) . ' weitere' : '';
                $h .= '<p style="color:#b45309;font-size:12px">Hinweis: ' . ( $m['no_exit_date'] === 1 ? 'Ein ausgetretenes Mitglied hat kein Austrittsdatum und fehlt' : self::n( $m['no_exit_date'] ) . ' ausgetretene Mitglieder haben kein Austrittsdatum und fehlen' )
                    . ' in der Austritts-Statistik: ' . implode( ', ', $links ) . $more . '. Zum Nachtragen den Namen anklicken.</p>';
            }
        }

        if ( isset( $d['finance'] ) ) {
            $f = $d['finance'];
            $h .= self::h2( 'Finanzen' );
            if ( $f['fees'] ) {
                $rows = []; foreach ( $f['fees'] as $y => $x ) $rows[] = [ 'Beiträge ' . $y, self::eur( $x['total'] ), self::eur( $x['paid'] ), '<span style="color:' . ( $x['open'] > 0 ? '#b32d2e' : 'inherit' ) . '">' . self::eur( $x['open'] ) . ( $x['open_n'] ? ' (' . self::n( $x['open_n'] ) . ')' : '' ) . '</span>', self::bar( $x['total'] > 0 ? $x['paid'] / $x['total'] * 100 : 0, '#1a7f37', 120 ) ];
                $h .= self::table( [ 'Mitgliedsbeiträge', 'Soll', 'bezahlt', 'offen', 'Quote' ], $rows, [ 1 => 'right', 2 => 'right', 3 => 'right' ] );
            } elseif ( TB_Modules::enabled( 'fees' ) ) $h .= '<p style="color:#888">Für diesen Zeitraum sind keine Beiträge erzeugt.</p>';
            $kpis = '';
            if ( $don = $f['donations'] ) {
                $dtot = $don['money'] + $don['item'] + $don['waiver'];
                $kpis .= self::kpi( 'Spenden gesamt', self::eur( $dtot ), self::delta( $dtot, $don['total_py'], ' €' ) )
                    . self::kpi( 'davon Geld / Sach / Verzicht', self::eur( $don['money'] ), self::eur( $don['item'] ) . ' / ' . self::eur( $don['waiver'] ) )
                    . self::kpi( 'Spenden / Spender', self::n( $don['n'] ) . ' / ' . self::n( $don['donors'] ), self::n( $f['receipts'] ) . ' Bestätigungen ausgestellt' );
            }
            if ( $f['court_revenue'] !== null && TB_Modules::enabled( 'booking' ) ) $kpis .= self::kpi( 'Platzgebühren bezahlt', self::eur( $f['court_revenue'] ), 'Buchungen im Zeitraum' );
            if ( $kpis ) $h .= '<table cellpadding="0" cellspacing="8" style="border-collapse:separate;width:100%"><tr>' . $kpis . '</tr></table>';
            $k2 = '';
            if ( $f['bank'] ) $k2 .= self::kpi( 'Einnahmen laut Kassenbuch ' . $f['year'], self::eur( $f['bank']['in'] ), '' ) . self::kpi( 'Ausgaben laut Kassenbuch ' . $f['year'], self::eur( $f['bank']['out'] ), $f['bank']['unassigned'] ? self::n( $f['bank']['unassigned'] ) . ' Buchung(en) noch nicht zugeordnet' : '' ) . self::kpi( 'Ergebnis', self::eur( $f['bank']['in'] - $f['bank']['out'] ), '' );
            if ( $f['tab'] ) $k2 .= self::kpi( 'Getränke & Verzehr bezahlt', self::eur( $f['tab']['paid'] ), $f['tab']['open'] > 0 ? self::eur( $f['tab']['open'] ) . ' noch offen' : '' );
            if ( $k2 ) $h .= '<table cellpadding="0" cellspacing="8" style="border-collapse:separate;width:100%"><tr>' . $k2 . '</tr></table>';
            if ( $bd = $f['budget'] ) {
                $h .= '<h3 style="font-size:15px;margin:18px 0 6px">Wirtschaftsplan ' . (int) $f['year'] . '</h3>';
                $rows = []; $sec = [ 'income' => 'Einnahmen', 'expense' => 'Ausgaben' ];
                foreach ( $sec as $k => $lab ) {
                    $x = $bd[ $k ]; $rows[] = [ '<strong>' . $lab . '</strong>', '<strong>' . self::eur( $x['plan'] ) . '</strong>', '<strong>' . self::eur( $x['actual'] ) . '</strong>', '<strong>' . self::eur( $x['plan'] - $x['actual'] ) . '</strong>' ];
                    if ( $k === 'income' && $bd['fee'] ) $rows[] = [ '&nbsp;&nbsp;Mitgliedsbeiträge (Prognose)', self::eur( $bd['fee']['plan'] ), self::eur( $bd['fee']['actual'] ), self::eur( $bd['fee']['plan'] - $bd['fee']['actual'] ) ];
                    foreach ( $bd['items'] as $it ) if ( $it->kind === $k ) $rows[] = [ '&nbsp;&nbsp;' . esc_html( $it->title ) . ' <span style="color:#888">(' . esc_html( TB_Budget::STATUS[ TB_Budget::eff_status( $it ) ] ) . ')</span>', self::eur( $it->amount ), self::eur( $it->actual ), self::eur( (float) $it->amount - (float) $it->actual ) ];
                }
                $rows[] = [ '<strong>Ergebnis</strong>', '<strong>' . self::eur( $bd['income']['plan'] - $bd['expense']['plan'] ) . '</strong>', '<strong>' . self::eur( $bd['income']['actual'] - $bd['expense']['actual'] ) . '</strong>', '' ];
                $h .= self::table( [ 'Posten', 'Plan', 'Ist', 'Rest' ], $rows, [ 1 => 'right', 2 => 'right', 3 => 'right' ] );
                if ( $bd['income']['open_app'] > 0 || $bd['expense']['open_app'] > 0 ) $h .= '<p style="color:#666;font-size:12px">Beantragte, noch nicht zugesagte Posten sind im Plan nicht enthalten (Einnahmen ' . self::eur( $bd['income']['open_app'] ) . ', Ausgaben ' . self::eur( $bd['expense']['open_app'] ) . ').</p>';
            }
            if ( $f['events'] ) {
                $h .= '<h3 style="font-size:15px;margin:18px 0 6px">Veranstaltungen</h3>';
                $rows = []; foreach ( $f['events'] as $e ) $rows[] = [ esc_html( $e['title'] ) . ' <span style="color:#888">' . esc_html( date_i18n( 'd.m.Y', strtotime( $e['date'] ) ) ) . '</span>', self::n( $e['came'] ?: $e['persons'] ) . ( $e['came'] ? ' anwesend' : ' angemeldet' ), self::eur( $e['in'] ), self::eur( $e['out'] ), self::eur( $e['result'] ) ];
                $h .= self::table( [ 'Veranstaltung', 'Teilnehmer', 'Einnahmen', 'Ausgaben', 'Ergebnis' ], $rows, [ 2 => 'right', 3 => 'right', 4 => 'right' ] );
            }
        }

        if ( isset( $d['courts'] ) ) {
            $c = $d['courts']; $cp = $d['courts_py'];
            $h .= self::h2( 'Platzbelegung & Buchungen' );
            $h .= '<table cellpadding="0" cellspacing="8" style="border-collapse:separate;width:100%"><tr>'
                . self::kpi( 'Auslastung', $c['pct'] === null ? '—' : self::n( $c['pct'], 1 ) . ' %', self::delta( $c['pct'], $cp['pct'], ' Pkt.' ) )
                . self::kpi( 'Belegte Stunden', self::n( $c['used_h'], 0 ), 'von ' . self::n( $c['cap_h'], 0 ) . ' möglichen' . self::delta( $c['used_h'], $cp['used_h'], ' h' ) )
                . self::kpi( 'Buchungen', self::n( $c['bookings'] ), self::delta( $c['bookings'], $cp['bookings'] ) )
                . self::kpi( 'Gesperrt', self::n( $c['blocked_h'], 0 ) . ' h', 'Platzpflege, Turniere …' )
                . '</tr></table>';
            $rows = []; foreach ( $c['per_court'] as $pc ) $rows[] = [ esc_html( $pc['name'] ), self::bar( $pc['pct'] ?? 0, $pc['color'] ?: '#2D6A3F', 130 ), $pc['pct'] === null ? '—' : self::n( $pc['pct'], 1 ) . ' %', self::n( $pc['used_h'] ) . ' h' ];
            $h .= '<table cellpadding="0" cellspacing="0" style="width:100%"><tr><td style="vertical-align:top;width:52%;padding-right:10px"><strong>Je Platz</strong>' . self::table( [ 'Platz', '', 'Auslastung', 'belegt' ], $rows, [ 2 => 'right', 3 => 'right' ] ) . '</td>';
            $rows = []; foreach ( $c['categories'] as $k => $x ) if ( $x['hours'] > 0 ) $rows[] = [ esc_html( $x['label'] ), self::bar( $x['share'], TB_Utilization::COLORS[ $k ], 80 ), self::n( $x['share'], 0 ) . ' %', self::n( $x['hours'] ) . ' h' ];
            $h .= '<td style="vertical-align:top;width:48%;padding-left:10px"><strong>Wer spielt?</strong>' . ( $rows ? self::table( [ 'Art', '', 'Anteil', 'Stunden' ], $rows, [ 2 => 'right', 3 => 'right' ] ) : '<p style="color:#888">keine Buchungen</p>' ) . '</td></tr></table>';
            if ( $c['peaks'] ) {
                $h .= '<p style="font-size:13px"><strong>Spitzenzeiten:</strong> ' . esc_html( implode( ' · ', array_map( fn( $x ) => TB_Utilization::slot_label( $x ) . ' (' . self::n( $x['pct'], 0 ) . ' %)', $c['peaks'] ) ) ) . '<br>';
                $h .= '<strong>Kaum genutzt:</strong> ' . esc_html( implode( ' · ', array_map( fn( $x ) => TB_Utilization::slot_label( $x ) . ' (' . self::n( $x['pct'], 0 ) . ' %)', $c['low'] ) ) ) . '</p>';
            }
            $rows = []; foreach ( $c['bands'] as $days => $bs ) { $r = [ esc_html( $days ) ]; foreach ( $bs as $v ) $r[] = $v === null ? '—' : self::n( $v, 0 ) . ' %'; $rows[] = $r; }
            $h .= self::table( array_merge( [ 'Auslastung nach Tageszeit' ], array_keys( reset( $c['bands'] ) ) ), $rows, [ 1 => 'right', 2 => 'right', 3 => 'right' ] );
        }

        if ( isset( $d['operations'] ) ) {
            $o = $d['operations'];
            $h .= self::h2( 'Betrieb' );
            if ( isset( $o['defects'] ) ) {
                $x = $o['defects'];
                $h .= '<table cellpadding="0" cellspacing="8" style="border-collapse:separate;width:100%"><tr>'
                    . self::kpi( 'Mängel gemeldet', self::n( $x['reported'] ), 'im Zeitraum' )
                    . self::kpi( 'Mängel erledigt', self::n( $x['closed'] ), $x['avg_days'] ? 'Ø ' . self::n( $x['avg_days'], 1 ) . ' Tage bis erledigt' : '' )
                    . self::kpi( 'Offen heute', self::n( $x['open']['open'] ), $x['open']['urgent'] ? '<span style="color:#b32d2e">davon ' . self::n( $x['open']['urgent'] ) . ' dringend</span>' : '' )
                    . '</tr></table>';
                if ( $x['oldest'] ) $h .= self::table( [ 'Offene Mängel (wichtigste zuerst)', 'Ort', 'seit' ], array_map( fn( $r ) => [ esc_html( $r->ref . ' ' . $r->title ) . ( $r->priority === 'urgent' ? ' <span style="color:#b32d2e">⚠</span>' : '' ), esc_html( $r->location ), esc_html( date_i18n( 'd.m.Y', strtotime( $r->created_at ) ) ) ], $x['oldest'] ) );
            }
            if ( isset( $o['inventory'] ) ) {
                $x = $o['inventory'];
                $h .= '<table cellpadding="0" cellspacing="8" style="border-collapse:separate;width:100%"><tr>'
                    . self::kpi( 'Prüfungen fällig', self::n( $x['counts']['due'] ), $x['counts']['overdue'] ? '<span style="color:#b32d2e">' . self::n( $x['counts']['overdue'] ) . ' überfällig</span>' : 'keine überfällig' )
                    . self::kpi( 'Prüfungen/Wartungen erledigt', self::n( $x['inspections_done'] ), $x['cost'] > 0 ? 'Kosten ' . self::eur( $x['cost'] ) : '' )
                    . self::kpi( 'Inventar', self::n( $x['items'] ) . ' Positionen', 'Zeitwert ' . self::eur( $x['value'] ) )
                    . self::kpi( 'Ausgeliehen', self::n( $x['counts']['loans_open'] ), $x['counts']['loans_overdue'] ? '<span style="color:#b32d2e">' . self::n( $x['counts']['loans_overdue'] ) . ' überfällig</span>' : '' )
                    . '</tr></table>';
                if ( $x['due_list'] ) $h .= self::table( [ 'Fällige Prüfung', 'Standort', 'Termin' ], array_map( function ( $it ) { [ $st, $txt ] = TB_Inventory::inspection_state( $it ); return [ esc_html( $it->inv_no . ' ' . $it->name ), esc_html( $it->location ), '<span style="color:' . ( $st === 'overdue' ? '#b32d2e' : '#b45309' ) . '">' . esc_html( date_i18n( 'd.m.Y', strtotime( $it->next_inspection ) ) . ( $txt ? ' – ' . $txt : '' ) ) . '</span>' ]; }, array_slice( $x['due_list'], 0, 10 ) ) );
            }
            if ( ! empty( $o['meters'] ) ) {
                $first = $o['meters'][0];
                $y = (int) $first['year'];
                $calendar = $first['period_from'] === $y . '-01-01' && $first['period_to'] === $y . '-12-31';
                $today = current_time( 'Y-m-d' );
                $fmt = fn( $v, $u ) => self::n( $v, abs( $v ) < 100 ? 1 : 0 ) . ' ' . $u;
                $dm  = fn( $d ) => date_i18n( 'd.m.', strtotime( $d ) );
                /** Zelle für einen Wert: Menge, ggf. Saldo-Zusatz, Abdeckung (ab/bis), Kosten. */
                $cell = function ( $c, $mt, $from, $to ) use ( $fmt, $dm ) {
                    if ( ! $c ) return '<span style="color:#888">keine Ablesungen</span>';
                    $h = '<strong>' . esc_html( $fmt( $c['value'], $mt['unit'] ) ) . '</strong>';
                    if ( $mt['back'] && $c['neg'] < 0 ) $h .= '<br><span style="color:#555;font-size:11px">Saldo: vorwärts ' . esc_html( $fmt( $c['pos'], $mt['unit'] ) ) . ', rückwärts ' . esc_html( $fmt( abs( $c['neg'] ), $mt['unit'] ) ) . '</span>';
                    $cov = [];
                    if ( $c['from'] > $from ) $cov[] = 'ab ' . $dm( $c['from'] );
                    if ( $c['to'] < $to )     $cov[] = 'bis ' . $dm( $c['to'] );
                    if ( $cov ) $h .= '<br><span style="color:#b45309;font-size:11px">' . esc_html( implode( ', ', $cov ) ) . '</span>';
                    if ( $mt['price'] !== null ) $h .= '<br><span style="color:#555;font-size:11px">' . esc_html( self::eur( $c['value'] * $mt['price'] ) ) . '</span>';
                    return $h;
                };
                $head = [ 'Zähler' ];
                if ( ! $calendar ) $head[] = 'Im Zeitraum';
                $head[] = 'Jahr ' . ( $y - 1 );
                $head[] = 'Jahr ' . $y . ( $y . '-12-31' > $today ? ' (bisher)' : '' );
                $rows = [];
                foreach ( $o['meters'] as $mt ) {
                    $r = [ esc_html( $mt['name'] ) ];
                    if ( ! $calendar ) $r[] = $cell( $mt['period'], $mt, $mt['period_from'], $mt['period_to'] );
                    $r[] = $cell( $mt['y0'], $mt, ( $y - 1 ) . '-01-01', ( $y - 1 ) . '-12-31' );
                    $r[] = $cell( $mt['y1'], $mt, $y . '-01-01', $y . '-12-31' );
                    $rows[] = $r;
                }
                $h .= '<strong>Verbrauch</strong>' . self::table( $head, $rows, array_fill( 1, count( $head ) - 1, 'right' ) );
                $h .= '<p style="color:#888;font-size:11px;margin-top:-6px">Zwischen zwei Ablesungen wird der Verbrauch gleichmäßig auf die Tage verteilt. „ab“/„bis“ zeigt, wenn Ablesungen das Jahr nicht ganz abdecken – das laufende Jahr ist bis zur letzten Ablesung gezählt.</p>';
            }
            if ( ! $o ) $h .= '<p style="color:#888">Keine Betriebs-Module eingeschaltet.</p>';
        }
        $h .= '<p style="color:#999;font-size:11px;margin-top:26px">Erstellt am ' . esc_html( date_i18n( 'd.m.Y H:i' ) ) . ' mit dem Club Manager. Vorjahreswerte beziehen sich auf denselben Zeitraum ein Jahr früher.</p></div>';
        return $h;
    }

    // ── Regelmäßiger Versand (Standard AUS) ───────────────────────────

    /** Zeitraum, der heute fällig wäre, oder null. Gibt [ von, bis, Bezeichnung, Schlüssel ] zurück. */
    public static function due_period( $today = null ) {
        $today = $today ?: current_time( 'Y-m-d' ); $ts = strtotime( $today );
        switch ( self::mail_interval() ) {
            case 'weekly':
                if ( (int) date( 'N', $ts ) !== 1 ) return null;
                $f = date( 'Y-m-d', strtotime( '-7 days', $ts ) );
                [ $a, $b, $l ] = TB_Utilization::period( 'week', null, null, $f );
                return [ $a, $b, $l, 'W' . $f ];
            case 'quarterly':
                if ( date( 'j', $ts ) !== '1' || ! in_array( (int) date( 'n', $ts ), [ 1, 4, 7, 10 ], true ) ) return null;
                $p = strtotime( '-1 month', $ts );
                [ $a, $b, $l ] = TB_Utilization::period( 'quarter', date( 'Y', $p ), (int) ceil( date( 'n', $p ) / 3 ) );
                return [ $a, $b, $l, 'Q' . $a ];
            case 'yearly':
                if ( date( 'm-d', $ts ) !== '01-01' ) return null;
                [ $a, $b, $l ] = TB_Utilization::period( 'year', (int) date( 'Y', $ts ) - 1 );
                return [ $a, $b, $l, 'Y' . $a ];
            default:
                if ( date( 'j', $ts ) !== '1' ) return null;
                $p = strtotime( '-1 month', $ts );
                [ $a, $b, $l ] = TB_Utilization::period( 'month', date( 'Y', $p ), date( 'n', $p ) );
                return [ $a, $b, $l, 'M' . $a ];
        }
    }

    public static function daily() {
        if ( ! self::mail_enabled() ) return 0;
        $due = self::due_period();
        if ( ! $due || TB_Database::get_setting( 'board_mail_last', '' ) === $due[3] ) return 0;
        $n = self::send( $due[0], $due[1], $due[2] );
        TB_Database::update_setting( 'board_mail_last', $due[3] );
        return $n;
    }

    /** Bericht an die eingetragenen Empfänger senden. Gibt die Zahl der gesendeten Mails zurück. */
    public static function send( $from, $to, $label, array $only_to = [] ) {
        $emails = $only_to ?: self::mail_emails();
        $sections = array_values( array_intersect( self::mail_sections(), self::allowed_sections( true ) ) );
        if ( ! $emails || ! $sections ) return 0;
        $html = self::render( self::build( $from, $to, $sections, true ), $label )
              . '<p style="font-family:Arial,sans-serif;font-size:13px"><a href="' . esc_url( admin_url( 'admin.php?page=tennis-board-report&ptype=custom&from=' . $from . '&to=' . $to ) ) . '">Bericht im Club Manager öffnen</a> (dort auch zum Drucken).</p>'
              . '<p style="font-family:Arial,sans-serif;color:#999;font-size:11px">Diese Mail wird automatisch versendet (' . esc_html( self::INTERVALS[ self::mail_interval() ] ) . '). Abschalten unter Finanzen & Auswertung → Vorstandsbericht → Versand.</p>';
        $n = 0;
        foreach ( $emails as $e ) if ( TB_Mailer::send_and_archive( $e, '📊 Vorstandsbericht ' . $label . ' – ' . get_bloginfo( 'name' ), $html ) ) $n++;
        return $n;
    }
}
