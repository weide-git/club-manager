<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Warteliste für belegte Zeitslots (Standard: AUS).
 *
 * Ist ein Slot belegt, können sich Interessenten eintragen. Wird der Slot wieder frei
 * (Stornierung, Löschung, Ende einer Sperre …), erhält der Erste der Warteliste eine
 * E-Mail mit Link zur Buchung und `Vorrang` für die eingestellte Frist. Bucht er nicht,
 * ist danach der Nächste dran. Es wird NIE automatisch gebucht.
 * Einträge werden 30 Tage nach dem Termin gelöscht.
 */
class TB_Waitlist {

    public static function init() {
        add_action( 'wp_ajax_tb_waitlist_join',        [ __CLASS__, 'ajax_join' ] );
        add_action( 'wp_ajax_nopriv_tb_waitlist_join', [ __CLASS__, 'ajax_join' ] );
        add_action( 'template_redirect',               [ __CLASS__, 'maybe_cancel_by_token' ] );
        add_action( 'tb_booking_hourly_cron',          [ __CLASS__, 'process' ] );
    }

    // ── Einstellungen (Standard AUS) ──────────────────────────────────

    public static function enabled()        { return TB_Modules::enabled( 'waitlist' ); }   // braucht die Platzbuchung
    public static function hold_hours()     { return max( 1, min( 48, (int) TB_Database::get_setting( 'waitlist_hold_hours', 3 ) ) ); }
    public static function max_per_email()  { return max( 1, min( 20, (int) TB_Database::get_setting( 'waitlist_max_per_email', 5 ) ) ); }
    public static function booking_url()    { $u = (string) TB_Database::get_setting( 'waitlist_booking_url', '' ); return $u !== '' ? $u : home_url( '/' ); }

    // ── Eintragen ─────────────────────────────────────────────────────

    public static function join( array $d ) {
        global $wpdb;
        if ( ! self::enabled() ) return new WP_Error( 'off', __( 'Die Warteliste ist nicht verfügbar.', 'club-manager' ) );

        $court_id = absint( $d['court_id'] ?? 0 );
        $date     = sanitize_text_field( $d['booking_date'] ?? '' );
        $start    = sanitize_text_field( $d['start_time'] ?? '' );
        $end      = sanitize_text_field( $d['end_time'] ?? '' );
        $name     = trim( sanitize_text_field( $d['name'] ?? '' ) );
        $email    = sanitize_email( $d['email'] ?? '' );
        $phone    = substr( sanitize_text_field( $d['phone'] ?? '' ), 0, 50 );

        if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) || ! preg_match( '/^\d{2}:\d{2}(:\d{2})?$/', $start ) || ! preg_match( '/^\d{2}:\d{2}(:\d{2})?$/', $end ) ) return new WP_Error( 'slot', __( 'Ungültiger Zeitslot.', 'club-manager' ) );
        $start = strlen( $start ) === 5 ? $start . ':00' : $start;
        $end   = strlen( $end ) === 5 ? $end . ':00' : $end;
        if ( ! $court_id || ! TB_Courts::get( $court_id ) ) return new WP_Error( 'court', __( 'Ungültiger Platz.', 'club-manager' ) );
        if ( strtotime( $date . ' ' . $start ) <= strtotime( current_time( 'mysql' ) ) ) return new WP_Error( 'past', __( 'Der Zeitslot liegt in der Vergangenheit.', 'club-manager' ) );
        if ( TB_Courts::is_slot_available( $court_id, $date, $start, $end ) ) return new WP_Error( 'free', __( 'Dieser Zeitslot ist frei – bitte direkt buchen.', 'club-manager' ) );
        if ( strlen( $name ) < 2 )  return new WP_Error( 'name', __( 'Bitte gib deinen Namen an.', 'club-manager' ) );
        if ( ! is_email( $email ) ) return new WP_Error( 'email', __( 'Bitte gib eine gültige E-Mail-Adresse an.', 'club-manager' ) );

        $t = $wpdb->prefix . 'tb_waitlist';
        if ( (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t} WHERE court_id = %d AND booking_date = %s AND start_time = %s AND email = %s AND status IN ('waiting','notified')", $court_id, $date, $start, $email ) ) ) {
            return new WP_Error( 'dup', __( 'Du stehst für diesen Termin bereits auf der Warteliste.', 'club-manager' ) );
        }
        if ( (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t} WHERE email = %s AND status IN ('waiting','notified') AND booking_date >= %s", $email, current_time( 'Y-m-d' ) ) ) >= self::max_per_email() ) {
            return new WP_Error( 'max', sprintf( __( 'Du kannst dich für höchstens %d Termine gleichzeitig eintragen.', 'club-manager' ), self::max_per_email() ) );
        }

        $token = wp_generate_password( 32, false );
        $wpdb->insert( $t, [ 'court_id' => $court_id, 'booking_date' => $date, 'start_time' => $start, 'end_time' => $end, 'name' => $name, 'email' => $email,
                             'phone' => $phone, 'user_id' => get_current_user_id() ?: null, 'status' => 'waiting', 'token' => $token ] );
        $id = $wpdb->insert_id;
        $entry = self::get_entry( $id );
        wp_mail( $email, 'Warteliste: ' . self::slot_label( $entry ),
            sprintf( __( "Hallo %s,\n\ndu stehst auf der Warteliste für:\n%s\n\nSobald der Termin frei wird, melden wir uns per E-Mail. Gebucht wird nichts automatisch.\n\nVon der Warteliste entfernen: %s\n\nViele Grüße\n%s", 'club-manager' ),
                $name, self::slot_label( $entry ), self::cancel_url( $entry ), get_bloginfo( 'name' ) ) );
        return $id;
    }

    public static function ajax_join() {
        if ( ! check_ajax_referer( 'tb_nonce', 'nonce', false ) ) wp_send_json_error( [ 'message' => 'Sitzung abgelaufen – bitte Seite neu laden.' ], 403 );
        if ( ! empty( $_POST['website'] ) ) wp_send_json_success( [ 'message' => 'Eingetragen.' ] );   // Honeypot
        if ( class_exists( 'TB_Security' ) && ( $rl = TB_Security::check_rate_limit( 'waitlist', 5, 600 ) ) ) wp_send_json_error( [ 'message' => $rl->get_error_message() ], 429 );
        $user = wp_get_current_user();
        $res  = self::join( [
            'court_id' => $_POST['court_id'] ?? 0, 'booking_date' => $_POST['booking_date'] ?? '', 'start_time' => $_POST['start_time'] ?? '', 'end_time' => $_POST['end_time'] ?? '',
            'name' => wp_unslash( $_POST['name'] ?? ( $user->ID ? $user->display_name : '' ) ), 'email' => wp_unslash( $_POST['email'] ?? ( $user->ID ? $user->user_email : '' ) ), 'phone' => wp_unslash( $_POST['phone'] ?? '' ),
        ] );
        if ( is_wp_error( $res ) ) wp_send_json_error( [ 'message' => $res->get_error_message() ] );
        wp_send_json_success( [ 'message' => __( 'Du stehst jetzt auf der Warteliste. Wir benachrichtigen dich per E-Mail, sobald der Termin frei wird.', 'club-manager' ) ] );
    }

    // ── Abmelden per Link ─────────────────────────────────────────────

    public static function maybe_cancel_by_token() {
        if ( empty( $_GET['tb_wl_cancel'] ) ) return;
        $ok = self::cancel_by_token( sanitize_text_field( wp_unslash( $_GET['tb_wl_cancel'] ) ) );
        wp_die( $ok ? __( 'Du wurdest von der Warteliste entfernt.', 'club-manager' ) : __( 'Dieser Eintrag existiert nicht mehr.', 'club-manager' ), 'Warteliste', [ 'response' => 200 ] );
    }

    public static function cancel_by_token( $token ) {
        global $wpdb;
        if ( strlen( $token ) < 20 ) return false;
        return (bool) $wpdb->update( $wpdb->prefix . 'tb_waitlist', [ 'status' => 'cancelled' ], [ 'token' => $token ] );
    }

    // ── Abrufe ────────────────────────────────────────────────────────

    public static function get_entry( $id ) {
        global $wpdb;
        return $wpdb->get_row( $wpdb->prepare( "SELECT w.*, c.name AS court_name FROM {$wpdb->prefix}tb_waitlist w LEFT JOIN {$wpdb->prefix}tb_courts c ON c.id = w.court_id WHERE w.id = %d", $id ) );
    }

    public static function get_entries( $limit = 100 ) {
        global $wpdb;
        return $wpdb->get_results( $wpdb->prepare(
            "SELECT w.*, c.name AS court_name FROM {$wpdb->prefix}tb_waitlist w LEFT JOIN {$wpdb->prefix}tb_courts c ON c.id = w.court_id
             WHERE w.status IN ('waiting','notified') AND w.booking_date >= %s ORDER BY w.booking_date, w.start_time, w.id LIMIT %d", current_time( 'Y-m-d' ), $limit ) );
    }

    public static function remove( $id ) {
        global $wpdb;
        return (bool) $wpdb->update( $wpdb->prefix . 'tb_waitlist', [ 'status' => 'cancelled' ], [ 'id' => absint( $id ) ] );
    }

    private static function slot_label( $e ) {
        return trim( ( $e->court_name ?: 'Platz' ) . ' · ' . date_i18n( 'd.m.Y', strtotime( $e->booking_date ) ) . ' · ' . substr( $e->start_time, 0, 5 ) . '–' . substr( $e->end_time, 0, 5 ) . ' Uhr' );
    }

    private static function cancel_url( $e ) {
        return add_query_arg( [ 'tb_wl_cancel' => $e->token ], home_url( '/' ) );
    }

    // ── Verarbeitung (stündlich + nach Stornierungen) ─────────────────

    public static function process_soon() {
        if ( self::enabled() ) self::process();
    }

    /** Benachrichtigt bei frei gewordenen Slots den Nächsten auf der Liste. Gibt die Anzahl gesendeter Benachrichtigungen zurück. */
    public static function process() {
        global $wpdb;
        if ( ! self::enabled() ) return 0;
        $t   = $wpdb->prefix . 'tb_waitlist';
        $now = current_time( 'mysql' );

        // vergangene Termine schließen, alte Einträge (30 Tage nach dem Termin) löschen
        $wpdb->query( $wpdb->prepare( "UPDATE {$t} SET status = 'expired' WHERE status IN ('waiting','notified') AND TIMESTAMP(booking_date, start_time) <= %s", $now ) );
        $wpdb->query( $wpdb->prepare( "DELETE FROM {$t} WHERE booking_date < %s", date( 'Y-m-d', strtotime( $now ) - 30 * DAY_IN_SECONDS ) ) );

        $sent  = 0;
        $limit = date( 'Y-m-d H:i:s', strtotime( $now ) - self::hold_hours() * HOUR_IN_SECONDS );
        $slots = $wpdb->get_results( "SELECT DISTINCT court_id, booking_date, start_time, end_time FROM {$t} WHERE status IN ('waiting','notified')" );
        foreach ( $slots as $s ) {
            $where = $wpdb->prepare( 'court_id = %d AND booking_date = %s AND start_time = %s AND end_time = %s', $s->court_id, $s->booking_date, $s->start_time, $s->end_time );
            if ( ! TB_Courts::is_slot_available( $s->court_id, $s->booking_date, $s->start_time, $s->end_time ) ) {
                $wpdb->query( "UPDATE {$t} SET status = 'closed' WHERE {$where} AND status = 'notified'" );   // wieder belegt (vermutlich vom Benachrichtigten gebucht)
                continue;
            }
            $active = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t} WHERE {$where} AND status = 'notified' AND notified_at > %s", $limit ) );
            if ( $active ) continue;   // Vorrangfrist des zuletzt Benachrichtigten läuft noch
            $wpdb->query( "UPDATE {$t} SET status = 'expired' WHERE {$where} AND status = 'notified'" );
            $next = $wpdb->get_row( "SELECT id FROM {$t} WHERE {$where} AND status = 'waiting' ORDER BY id ASC LIMIT 1" );
            if ( $next && self::notify( (int) $next->id ) ) $sent++;
        }
        return $sent;
    }

    private static function notify( $id ) {
        global $wpdb;
        $e = self::get_entry( $id );
        if ( ! $e ) return false;
        $url  = add_query_arg( [ 'date' => $e->booking_date ], self::booking_url() );
        $till = date_i18n( 'H:i', strtotime( current_time( 'mysql' ) ) + self::hold_hours() * HOUR_IN_SECONDS );
        $ok = wp_mail( $e->email, __( 'Platz wieder frei: ', 'club-manager' ) . self::slot_label( $e ),
            sprintf( __( "Hallo %s,\n\ngute Nachricht: Dieser Termin ist wieder frei:\n%s\n\nDu hast die nächsten %d Stunden (bis ca. %s Uhr) Vorrang. Jetzt buchen:\n%s\n\nBitte buche selbst – es wird nichts automatisch gebucht. Danach geht der Termin an den Nächsten auf der Liste.\n\nNicht mehr interessiert? Von der Warteliste entfernen: %s\n\nViele Grüße\n%s", 'club-manager' ),
                $e->name, self::slot_label( $e ), self::hold_hours(), $till, $url, self::cancel_url( $e ), get_bloginfo( 'name' ) ) );
        if ( $ok ) $wpdb->update( $wpdb->prefix . 'tb_waitlist', [ 'status' => 'notified', 'notified_at' => current_time( 'mysql' ) ], [ 'id' => $e->id ] );
        return (bool) $ok;
    }
}
