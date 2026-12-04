<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class TB_Courts {

    public static function get_all( $type = null ) {
        global $wpdb;
        $where = $type ? $wpdb->prepare( "AND type = %s", $type ) : '';
        return $wpdb->get_results(
            "SELECT * FROM {$wpdb->prefix}tb_courts WHERE is_active = 1 $where ORDER BY sort_order ASC"
        );
    }

    public static function get( $id ) {
        global $wpdb;
        return $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}tb_courts WHERE id = %d",
            $id
        ) );
    }

    public static function get_available_slots( $court_id, $date ) {
        if ( class_exists( 'TB_Payments' ) ) TB_Payments::maybe_expire();   // nicht abgeschlossene Zahlungen geben den Platz wieder frei
        $open  = TB_Database::get_setting( 'open_time',  '07:00' );
        $close = TB_Database::get_setting( 'close_time', '22:00' );
        $slot  = (int) TB_Database::get_setting( 'slot_duration', 60 );

        $slots = [];
        $current = strtotime( $date . ' ' . $open );
        $end     = strtotime( $date . ' ' . $close );

        while ( $current + ( $slot * 60 ) <= $end ) {
            $start_str = date( 'H:i', $current );
            $end_str   = date( 'H:i', $current + $slot * 60 );
            $slots[] = [
                'start'     => $start_str,
                'end'       => $end_str,
                'available' => self::is_slot_available( $court_id, $date, $start_str, $end_str ),
            ];
            $current += $slot * 60;
        }
        return $slots;
    }

    /**
     * Zentrale Preisberechnung, damit dieselbe Logik nicht an mehreren
     * Stellen (öffentliches Buchungsformular, Admin-Einzeltermin,
     * Bearbeiten-Formular, wiederkehrende Serien) dupliziert wird.
     *
     * Plätze: Stundenpreis × Dauer, wie bisher.
     * Clubhaus (type='clubhouse'):
     *  - Teil einer wiederkehrenden Serie (Turnier über mehrere Tage/Plätze)
     *    → IMMER kostenlos, unabhängig vom "Private Feier"-Haken, da die
     *    Clubhaus-Nutzung dabei bereits über die separate Ausrichtungs-
     *    gebühr (tb_recurring.hosting_fee_per_day) abgedeckt ist.
     *  - Einzelne (nicht-wiederkehrende) Buchung: Tagespauschale, aber nur
     *    wenn als "Private Feier" markiert – normale einmalige Nutzung
     *    (z.B. eine Vereinsversammlung) bleibt kostenlos.
     */
    /**
     * Preisart aus dem Ressourcentyp ableiten: Typen wie „Clubhaus“/„Vereinsheim“ (oder Symbol 🏠) gelten als Clubhaus
     * (Pauschale je private Feier, sonst kostenlos), alle anderen als Platz (Preis je Stunde).
     */
    public static function kind_for_type( $type_id, $fallback = 'court' ) {
        global $wpdb;
        if ( ! $type_id ) return $fallback;
        $t = $wpdb->get_row( $wpdb->prepare( "SELECT name, icon FROM {$wpdb->prefix}tb_court_types WHERE id = %d", $type_id ) );
        if ( ! $t ) return $fallback;
        return ( preg_match( '/club|vereinsheim|vereinshaus|gaststätte|gastst/i', (string) $t->name ) || strpos( (string) $t->icon, '🏠' ) !== false ) ? 'clubhouse' : 'court';
    }

    public static function calculate_price( $court, $duration_hours, $is_private_event = false, $is_recurring = false ) {
        if ( ! $court ) return 0.0;

        if ( ( $court->type ?? '' ) === 'clubhouse' ) {
            if ( $is_recurring ) return 0.0;
            if ( ! $is_private_event ) return 0.0;
            $day_rate = isset( $court->price_per_day ) && $court->price_per_day !== null
                ? (float) $court->price_per_day
                : (float) $court->price_per_hour;
            return round( $day_rate, 2 );
        }

        return round( (float) $court->price_per_hour * (float) $duration_hours, 2 );
    }

    public static function is_slot_available( $court_id, $date, $start, $end, $exclude_booking_id = null ) {
        if ( class_exists( 'TB_Payments' ) ) TB_Payments::maybe_expire();   // nicht abgeschlossene Zahlungen geben den Platz wieder frei
        global $wpdb;

        // Kein Platz gewählt (z.B. reiner Einzeltermin ohne Ressource) –
        // dann kann es per Definition keine Kollision geben.
        if ( empty( $court_id ) ) return true;

        // Check bookings
        $exclude_sql = $exclude_booking_id ? $wpdb->prepare(' AND id != %d', $exclude_booking_id) : '';
        $booking = $wpdb->get_var( $wpdb->prepare(
            "SELECT id FROM {$wpdb->prefix}tb_bookings
             WHERE court_id = %d AND booking_date = %s AND status != 'cancelled'
             AND NOT (end_time <= %s OR start_time >= %s)" . $exclude_sql,
            $court_id, $date, $start, $end
        ) );
        if ( $booking ) return false;

        // Check blocked slots
        $blocked = $wpdb->get_var( $wpdb->prepare(
            "SELECT id FROM {$wpdb->prefix}tb_blocked_slots
             WHERE (court_id = %d OR court_id IS NULL) AND %s BETWEEN block_date AND COALESCE(date_end, block_date)
             AND (start_time IS NULL OR NOT (end_time <= %s OR start_time >= %s))",
            $court_id, $date, $start, $end
        ) );
        if ( $blocked ) return false;

        return true;
    }

    public static function get_week_availability( $courts, $week_start ) {
        $result = [];
        for ( $d = 0; $d < 7; $d++ ) {
            $date = date( 'Y-m-d', strtotime( $week_start . " +{$d} days" ) );
            foreach ( $courts as $court ) {
                $result[ $date ][ $court->id ] = self::get_available_slots( $court->id, $date );
            }
        }
        return $result;
    }
}
