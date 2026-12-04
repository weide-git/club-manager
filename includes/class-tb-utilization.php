<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Platzauslastung (reine Auswertung, keine Daten werden verändert).
 *
 * Kapazität = Öffnungszeit (Einstellungen open_time/close_time) je Tag und Platz, abzüglich Sperrzeiten.
 * Belegung  = bestätigte Buchungen, auf die Öffnungszeit zugeschnitten, minutengenau auf Stundenfelder verteilt.
 * Kategorien: Mitglieder, Gäste, Training, Veranstaltungen, Private Feiern (Ableitung siehe category()).
 * Clubhaus und andere Ressourcen mit type = 'clubhouse' zählen nicht mit.
 */
class TB_Utilization {

    const CATEGORIES = [ 'member' => 'Mitglieder', 'guest' => 'Gäste', 'training' => 'Training', 'event' => 'Veranstaltungen', 'private' => 'Private Feiern' ];
    const COLORS     = [ 'member' => '#2D6A3F', 'guest' => '#d97706', 'training' => '#0891b2', 'event' => '#7c3aed', 'private' => '#9ca3af' ];
    const DAYS       = [ 1 => 'Mo', 2 => 'Di', 3 => 'Mi', 4 => 'Do', 5 => 'Fr', 6 => 'Sa', 7 => 'So' ];

    /** Plätze, die in die Auslastung eingehen (aktiv, kein Clubhaus). */
    public static function courts() {
        return array_values( array_filter( (array) TB_Courts::get_all(), fn( $c ) => ( $c->type ?? 'court' ) !== 'clubhouse' ) );
    }

    public static function season_months() {
        $s = max( 1, min( 12, (int) TB_Database::get_setting( 'season_start_month', 4 ) ) );
        $e = max( 1, min( 12, (int) TB_Database::get_setting( 'season_end_month', 10 ) ) );
        return [ $s, $e ];
    }

    /**
     * Zeitraum aus Art und Angaben: year | season | month | quarter | custom. Gibt [ von, bis, Bezeichnung ] zurück.
     * Saison über den Jahreswechsel (z. B. Okt–März) beginnt im angegebenen Jahr.
     */
    public static function period( $type, $year = null, $month = null, $from = null, $to = null ) {
        $year  = (int) ( $year ?: current_time( 'Y' ) );
        $months = [ 1 => 'Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember' ];
        switch ( $type ) {
            case 'season':
                [ $s, $e ] = self::season_months();
                $f = sprintf( '%04d-%02d-01', $year, $s );
                $t = date( 'Y-m-t', strtotime( sprintf( '%04d-%02d-01', $e < $s ? $year + 1 : $year, $e ) ) );
                return [ $f, $t, sprintf( 'Saison %s (%s – %s)', $e < $s ? $year . '/' . ( $year + 1 ) : $year, $months[ $s ], $months[ $e ] ) ];
            case 'month':
                $m = max( 1, min( 12, (int) ( $month ?: current_time( 'n' ) ) ) );
                $f = sprintf( '%04d-%02d-01', $year, $m );
                return [ $f, date( 'Y-m-t', strtotime( $f ) ), $months[ $m ] . ' ' . $year ];
            case 'quarter':
                $q = max( 1, min( 4, (int) ( $month ?: ceil( current_time( 'n' ) / 3 ) ) ) );
                $f = sprintf( '%04d-%02d-01', $year, ( $q - 1 ) * 3 + 1 );
                return [ $f, date( 'Y-m-t', strtotime( sprintf( '%04d-%02d-01', $year, $q * 3 ) ) ), $q . '. Quartal ' . $year ];
            case 'week':
                $f = $from && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $from ) ? $from : date( 'Y-m-d', strtotime( 'monday this week', strtotime( current_time( 'Y-m-d' ) ) ) );
                $t = date( 'Y-m-d', strtotime( $f . ' +6 days' ) );
                return [ $f, $t, 'Woche ' . date_i18n( 'd.m.', strtotime( $f ) ) . ' – ' . date_i18n( 'd.m.Y', strtotime( $t ) ) ];
            case 'custom':
                $f = preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $from ) ? $from : sprintf( '%04d-01-01', $year );
                $t = preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $to ) ? $to : sprintf( '%04d-12-31', $year );
                if ( $t < $f ) [ $f, $t ] = [ $t, $f ];
                if ( ( strtotime( $t ) - strtotime( $f ) ) / 86400 > 731 ) $t = date( 'Y-m-d', strtotime( $f . ' +731 days' ) );   // höchstens 2 Jahre
                return [ $f, $t, date_i18n( 'd.m.Y', strtotime( $f ) ) . ' – ' . date_i18n( 'd.m.Y', strtotime( $t ) ) ];
            default:
                return [ sprintf( '%04d-01-01', $year ), sprintf( '%04d-12-31', $year ), 'Jahr ' . $year ];
        }
    }

    private static function minutes( $time ) { $p = explode( ':', (string) $time ); return (int) $p[0] * 60 + (int) ( $p[1] ?? 0 ); }

    /** Sperrzeiten im Zeitraum als [ 'Y-m-d' => [ court_id|0 => [ [von, bis] Minuten, … ] ] ] (0 = alle Plätze). */
    private static function blocked_map( $from, $to, $open, $close ) {
        global $wpdb;
        $rows = $wpdb->get_results( $wpdb->prepare(
            "SELECT court_id, block_date, date_end, start_time, end_time, recurring FROM {$wpdb->prefix}tb_blocked_slots
             WHERE block_date <= %s AND ( recurring <> 'none' OR COALESCE(date_end, block_date) >= %s )", $to, $from ) );
        $map = [];
        foreach ( $rows as $b ) {
            $s = $b->start_time ? max( $open, self::minutes( $b->start_time ) ) : $open;
            $e = $b->end_time ? min( $close, self::minutes( $b->end_time ) ) : $close;
            if ( $e <= $s ) continue;
            $last = $b->date_end ?: ( $b->recurring === 'none' ? $b->block_date : $to );
            $dates = [];
            if ( $b->recurring === 'weekly' || $b->recurring === 'monthly' ) {
                $step = $b->recurring === 'weekly' ? '+1 week' : '+1 month';
                for ( $d = $b->block_date, $i = 0; $d <= min( $last, $to ) && $i < 800; $d = date( 'Y-m-d', strtotime( $d . ' ' . $step ) ), $i++ ) if ( $d >= $from ) $dates[] = $d;
            } else {
                for ( $d = max( $b->block_date, $from ), $i = 0; $d <= min( $last, $to ) && $i < 800; $d = date( 'Y-m-d', strtotime( $d . ' +1 day' ) ), $i++ ) $dates[] = $d;
            }
            foreach ( $dates as $d ) $map[ $d ][ (int) $b->court_id ][] = [ $s, $e ];
        }
        return $map;
    }

    /** Belegungsart einer Buchung. */
    public static function category( $b ) {
        if ( ! empty( $b->is_private_event ) ) return 'private';
        if ( ! empty( $b->recurring_id ) || ! empty( $b->is_recurring ) ) return ( $b->event_type ?? '' ) === 'event' ? 'event' : 'training';
        if ( trim( (string) $b->guest_email ) === '' && empty( $b->member_id ) && empty( $b->is_member ) ) return 'event';   // Einzeltermin aus dem Backend
        return ( ! empty( $b->member_id ) || ! empty( $b->is_member ) ) ? 'member' : 'guest';
    }

    /**
     * Hauptauswertung. $court_ids leer = alle Plätze (ohne Clubhaus).
     * Rückgabe: Kennzahlen, je Platz, je Monat, Kategorien, Heatmap [Wochentag][Stunde] mit Belegung/Kapazität, Spitzen und Leerzeiten.
     */
    public static function compute( $from, $to, array $court_ids = [] ) {
        global $wpdb;
        $p = $wpdb->prefix;
        $courts = self::courts();
        if ( $court_ids ) $courts = array_values( array_filter( $courts, fn( $c ) => in_array( (int) $c->id, $court_ids, true ) ) );
        $cids  = array_map( fn( $c ) => (int) $c->id, $courts );
        $open  = self::minutes( TB_Database::get_setting( 'open_time', '07:00' ) );
        $close = self::minutes( TB_Database::get_setting( 'close_time', '22:00' ) );
        if ( $close <= $open ) $close = $open + 60;
        $h0 = intdiv( $open, 60 ); $h1 = (int) ceil( $close / 60 );

        $heat_used = []; $heat_cap = [];
        foreach ( self::DAYS as $wd => $_ ) for ( $h = $h0; $h < $h1; $h++ ) { $heat_used[ $wd ][ $h ] = 0; $heat_cap[ $wd ][ $h ] = 0; }
        $court_used = array_fill_keys( $cids, 0 ); $court_cap = array_fill_keys( $cids, 0 );
        $month_used = []; $month_cap = [];
        $cat = array_fill_keys( array_keys( self::CATEGORIES ), 0 ); $cat_n = $cat;
        $blocked_total = 0;

        // Kapazität: jeder Tag × Platz × Stunde, abzüglich Sperrzeiten
        $blocked = self::blocked_map( $from, $to, $open, $close );
        for ( $d = $from; $d <= $to; $d = date( 'Y-m-d', strtotime( $d . ' +1 day' ) ) ) {
            $wd = (int) date( 'N', strtotime( $d ) ); $ym = substr( $d, 0, 7 );
            foreach ( $cids as $cid ) {
                $blocks = array_merge( $blocked[ $d ][0] ?? [], $blocked[ $d ][ $cid ] ?? [] );
                for ( $h = $h0; $h < $h1; $h++ ) {
                    $s = max( $open, $h * 60 ); $e = min( $close, ( $h + 1 ) * 60 );
                    if ( $e <= $s ) continue;
                    $free = $e - $s;
                    foreach ( $blocks as [ $bs, $be ] ) $free -= max( 0, min( $e, $be ) - max( $s, $bs ) );
                    $free = max( 0, $free );
                    $blocked_total += ( $e - $s ) - $free;
                    $heat_cap[ $wd ][ $h ] += $free; $court_cap[ $cid ] += $free;
                    $month_cap[ $ym ] = ( $month_cap[ $ym ] ?? 0 ) + $free;
                }
            }
        }

        $rows = $cids ? $wpdb->get_results( $wpdb->prepare(
            "SELECT b.court_id, b.booking_date, b.start_time, b.end_time, b.is_private_event, b.is_recurring, b.recurring_id, b.member_id, b.guest_email, b.total_price, b.payment_status,
                    r.event_type,
                    ( EXISTS ( SELECT 1 FROM {$p}tb_members m WHERE ( b.user_id IS NOT NULL AND m.wp_user_id = b.user_id ) OR ( b.guest_email <> '' AND m.email = b.guest_email ) ) ) AS is_member
             FROM {$p}tb_bookings b LEFT JOIN {$p}tb_recurring r ON r.id = b.recurring_id
             WHERE b.status = 'confirmed' AND b.booking_date BETWEEN %s AND %s AND b.court_id IN (" . implode( ',', $cids ) . ")", $from, $to ) ) : [];

        $count = 0; $revenue = 0.0; $used_total = 0;
        foreach ( $rows as $b ) {
            $s = max( $open, self::minutes( $b->start_time ) ); $e = min( $close, self::minutes( $b->end_time ) );
            if ( $b->end_time === '00:00:00' ) $e = $close;
            if ( $e <= $s ) continue;
            $wd = (int) date( 'N', strtotime( $b->booking_date ) ); $ym = substr( $b->booking_date, 0, 7 );
            $c = self::category( $b );
            $min = $e - $s;
            $count++; $used_total += $min; $cat[ $c ] += $min; $cat_n[ $c ]++;
            if ( $b->payment_status === 'paid' ) $revenue += (float) $b->total_price;
            $court_used[ (int) $b->court_id ] += $min;
            $month_used[ $ym ] = ( $month_used[ $ym ] ?? 0 ) + $min;
            for ( $h = intdiv( $s, 60 ); $h * 60 < $e; $h++ ) {
                if ( ! isset( $heat_used[ $wd ][ $h ] ) ) continue;
                $heat_used[ $wd ][ $h ] += max( 0, min( $e, ( $h + 1 ) * 60 ) - max( $s, $h * 60 ) );
            }
        }
        $cap_total = array_sum( $court_cap );
        $pct = fn( $u, $c ) => $c > 0 ? (float) min( 100.0, round( $u / $c * 100, 1 ) ) : null;

        $heat = [];
        foreach ( $heat_used as $wd => $hours ) foreach ( $hours as $h => $u ) $heat[ $wd ][ $h ] = [ 'pct' => $pct( $u, $heat_cap[ $wd ][ $h ] ), 'used_h' => round( $u / 60, 1 ), 'cap_h' => round( $heat_cap[ $wd ][ $h ] / 60, 1 ) ];

        // Spitzen- und Leerzeiten: Stundenfelder mit nennenswerter Kapazität (mind. 25 % des Durchschnitts)
        $cells = [];
        $avg_cap = 0; $n = 0; foreach ( $heat_cap as $hrs ) foreach ( $hrs as $c ) { $avg_cap += $c; $n++; } $avg_cap = $n ? $avg_cap / $n : 0;
        foreach ( $heat as $wd => $hrs ) foreach ( $hrs as $h => $v ) if ( $v['pct'] !== null && $heat_cap[ $wd ][ $h ] >= $avg_cap * 0.25 ) $cells[] = [ 'wd' => $wd, 'h' => $h, 'pct' => $v['pct'] ];
        usort( $cells, fn( $a, $b ) => $b['pct'] <=> $a['pct'] ?: $a['wd'] <=> $b['wd'] ?: $a['h'] <=> $b['h'] );
        $peaks = array_slice( $cells, 0, 5 );
        $low = array_reverse( $cells ); usort( $low, fn( $a, $b ) => $a['pct'] <=> $b['pct'] ?: $a['wd'] <=> $b['wd'] ?: $a['h'] <=> $b['h'] );
        $low = array_slice( $low, 0, 5 );

        // Tageszeiten-Zusammenfassung (Vormittag/Nachmittag/Abend, Wochentag/Wochenende)
        $bands = [ 'Vormittag (bis 12 Uhr)' => [ 0, 12 ], 'Nachmittag (12–17 Uhr)' => [ 12, 17 ], 'Abend (ab 17 Uhr)' => [ 17, 24 ] ];
        $band = [];
        foreach ( [ 'Mo–Fr' => [ 1, 5 ], 'Sa–So' => [ 6, 7 ] ] as $dl => [ $d0, $d1 ] ) foreach ( $bands as $bl => [ $b0, $b1 ] ) {
            $u = 0; $c = 0;
            for ( $wd = $d0; $wd <= $d1; $wd++ ) foreach ( $heat_used[ $wd ] as $h => $um ) if ( $h >= $b0 && $h < $b1 ) { $u += $um; $c += $heat_cap[ $wd ][ $h ]; }
            $band[ $dl ][ $bl ] = $pct( $u, $c );
        }

        $per_court = [];
        foreach ( $courts as $c ) $per_court[] = [ 'name' => $c->name, 'color' => $c->color ?? '#2D6A3F', 'used_h' => round( $court_used[ (int) $c->id ] / 60, 1 ), 'cap_h' => round( $court_cap[ (int) $c->id ] / 60, 1 ), 'pct' => $pct( $court_used[ (int) $c->id ], $court_cap[ (int) $c->id ] ) ];
        $per_month = [];
        foreach ( $month_cap as $ym => $c ) $per_month[ $ym ] = [ 'used_h' => round( ( $month_used[ $ym ] ?? 0 ) / 60, 1 ), 'cap_h' => round( $c / 60, 1 ), 'pct' => $pct( $month_used[ $ym ] ?? 0, $c ) ];
        $cats = [];
        foreach ( self::CATEGORIES as $k => $l ) $cats[ $k ] = [ 'label' => $l, 'hours' => round( $cat[ $k ] / 60, 1 ), 'count' => $cat_n[ $k ], 'share' => $used_total ? round( $cat[ $k ] / $used_total * 100, 1 ) : 0, 'pct_cap' => $pct( $cat[ $k ], $cap_total ) ];

        return [
            'from' => $from, 'to' => $to, 'courts' => count( $cids ), 'open' => $open, 'close' => $close, 'h0' => $h0, 'h1' => $h1,
            'bookings' => $count, 'used_h' => round( $used_total / 60, 1 ), 'cap_h' => round( $cap_total / 60, 1 ), 'blocked_h' => round( $blocked_total / 60, 1 ),
            'pct' => $pct( $used_total, $cap_total ), 'revenue' => round( $revenue, 2 ),
            'per_court' => $per_court, 'per_month' => $per_month, 'categories' => $cats, 'heat' => $heat, 'peaks' => $peaks, 'low' => $low, 'bands' => $band,
        ];
    }

    /** Farbe für die Heatmap (weiß → vereinsrot). */
    public static function heat_color( $pct ) {
        if ( $pct === null ) return '#f3f4f6';
        $t = max( 0, min( 1, $pct / 100 ) );
        $r = (int) round( 255 + ( 176 - 255 ) * $t ); $g = (int) round( 255 + ( 28 - 255 ) * $t ); $b = (int) round( 255 + ( 46 - 255 ) * $t );
        return sprintf( '#%02x%02x%02x', $r, $g, $b );
    }

    public static function slot_label( $cell ) {
        return self::DAYS[ $cell['wd'] ] . ' ' . sprintf( '%02d–%02d Uhr', $cell['h'], $cell['h'] + 1 );
    }
}
