<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Buchungs-Erinnerung (Standard: AUS): E-Mail an den Buchenden einige Stunden vor dem Termin.
 * Läuft stündlich per WP-Cron. Pro Buchung nur einmal (bookings.reminder_sent_at).
 * Nur bestätigte Buchungen mit Platz und E-Mail-Adresse; Serientermine und private Veranstaltungen
 * werden ausgenommen (Serientermine optional). Wer erst kurz vor dem Termin bucht
 * (weniger als die eingestellte Vorlaufzeit), bekommt keine überflüssige Erinnerung.
 */
class TB_Booking_Reminder {

    public static function init() {
        add_action( 'tb_booking_hourly_cron', [ __CLASS__, 'process' ] );
    }

    public static function enabled()           { return TB_Modules::enabled( 'booking_reminder' ); }   // braucht die Platzbuchung
    public static function hours()             { return max( 1, min( 168, (int) TB_Database::get_setting( 'reminder_hours', 24 ) ) ); }
    public static function include_recurring() { return TB_Database::get_setting( 'reminder_include_recurring', '0' ) === '1'; }

    /** Versendet fällige Erinnerungen und gibt deren Anzahl zurück. */
    public static function process() {
        global $wpdb;
        if ( ! self::enabled() ) return 0;
        $t     = $wpdb->prefix;
        $now   = current_time( 'mysql' );
        $until = date( 'Y-m-d H:i:s', strtotime( $now ) + self::hours() * HOUR_IN_SECONDS );

        $sql = "SELECT b.*, c.name AS court_name FROM {$t}tb_bookings b LEFT JOIN {$t}tb_courts c ON c.id = b.court_id
                WHERE b.status = 'confirmed' AND b.reminder_sent_at IS NULL AND b.court_id IS NOT NULL AND b.is_private_event = 0
                  AND TIMESTAMP(b.booking_date, b.start_time) > %s AND TIMESTAMP(b.booking_date, b.start_time) <= %s
                  AND TIMESTAMP(b.booking_date, b.start_time) >= DATE_ADD(b.created_at, INTERVAL %d HOUR)";
        if ( ! self::include_recurring() ) $sql .= ' AND b.recurring_id IS NULL AND b.is_recurring = 0';
        $rows = $wpdb->get_results( $wpdb->prepare( $sql, $now, $until, self::hours() ) );

        $sent = 0;
        foreach ( $rows as $b ) {
            $to = is_email( $b->guest_email ) ? $b->guest_email : '';
            if ( ! $to && $b->user_id && ( $u = get_userdata( (int) $b->user_id ) ) ) $to = $u->user_email;
            if ( ! $to || ! is_email( $to ) ) { $wpdb->update( $t . 'tb_bookings', [ 'reminder_sent_at' => $now ], [ 'id' => $b->id ] ); continue; }   // ohne Adresse nicht erneut prüfen

            $body = sprintf( __( "Hallo %s,\n\nerinnerst du dich? Deine Platzbuchung steht an:\n\n%s\n%s, %s–%s Uhr\n", 'club-manager' ),
                $b->guest_name ?: '', $b->court_name ?: 'Platz', date_i18n( 'l, d.m.Y', strtotime( $b->booking_date ) ), substr( $b->start_time, 0, 5 ), substr( $b->end_time, 0, 5 ) );
            if ( $b->token ) {
                $body .= __( "\nKannst du nicht kommen? Bitte gib den Platz frei, damit andere ihn nutzen können:\n", 'club-manager' ) . add_query_arg( [ 'tb_action' => 'cancel', 'token' => $b->token ], home_url( '/' ) ) . "\n";
            }
            if ( wp_mail( $to, 'Erinnerung: Platzbuchung ' . date_i18n( 'd.m.', strtotime( $b->booking_date ) ) . ' ' . substr( $b->start_time, 0, 5 ) . ' Uhr', $body . __( "\nViele Grüße\n", 'club-manager' ) . get_bloginfo( 'name' ) ) ) {
                $wpdb->update( $t . 'tb_bookings', [ 'reminder_sent_at' => $now ], [ 'id' => $b->id ] );
                $sent++;
            }
        }
        return $sent;
    }
}
