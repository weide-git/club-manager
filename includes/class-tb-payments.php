<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Online-Zahlung – gemeinsamer Teil für Stripe, PayPal und Mollie.
 *
 * Grundregeln (sicherheitsrelevant):
 *  1. Eine Buchung wird NIE aufgrund einer Adresse oder einer Meldung bestätigt, sondern nur, wenn der Zahlungsanbieter
 *     per Abfrage über seine Schnittstelle bestätigt, dass genau dieser Betrag bezahlt wurde (finalize → verify).
 *     Rückkehr-Adresse und Webhook sind nur Auslöser für diese Abfrage.
 *  2. Jede Buchung gehört fest zu einer Zahlung des Anbieters (Referenz in stripe_session_id: cs_… | paypal:… | mollie:…).
 *  3. Bestätigen ist wiederholbar (keine doppelten Mails), auch wenn Rückkehr und Webhook gleichzeitig eintreffen.
 *  4. Schlägt der Start einer Zahlung fehl, wird NICHT stillschweigend bestätigt, sondern die Buchung freigegeben.
 *  5. Nicht abgeschlossene Zahlungen geben den Platz nach einer Frist wieder frei.
 * Jeder Anbieter ist einzeln ein- und ausschaltbar (Verwaltung → Module); Webhooks werden auch bei ausgeschaltetem
 * Anbieter weiter verarbeitet, damit bereits bezahlte Buchungen nicht verloren gehen.
 */
class TB_Payments {

    /** Schlüssel => [ Klasse, Name für den Verein, Beschriftung für Kunden, Symbol ] */
    const PROVIDERS = [
        'stripe' => [ 'TB_Stripe', 'Stripe (Karte, Apple Pay, Google Pay)', 'Karte / Apple Pay / Google Pay', '💳' ],
        'paypal' => [ 'TB_PayPal', 'PayPal',                                'PayPal',                           '🅿️' ],
        'mollie' => [ 'TB_Mollie', 'Mollie (SEPA, Klarna, iDEAL, …)',       'Weitere Zahlarten (SEPA, Klarna, …)', '🏦' ],
    ];

    public static function init() {
        add_action( 'init', [ __CLASS__, 'route' ], 1 );
        add_action( 'wp_ajax_tb_start_payment', [ __CLASS__, 'ajax_start' ] );
        add_action( 'wp_ajax_nopriv_tb_start_payment', [ __CLASS__, 'ajax_start' ] );
        add_action( 'wp_ajax_tb_pay_test', [ __CLASS__, 'ajax_test' ] );
        add_action( 'wp_footer', [ __CLASS__, 'overlay' ] );
        add_action( 'tb_booking_hourly_cron', [ __CLASS__, 'expire_pending' ] );
    }

    // ── Anbieter ──────────────────────────────────────────────────────

    public static function klass( $key ) { return self::PROVIDERS[ $key ][0] ?? null; }
    public static function label( $key ) { return self::PROVIDERS[ $key ][1] ?? $key; }

    /** Für Kunden auswählbar: Anbieter eingeschaltet (Module) UND Zugangsdaten vorhanden. */
    public static function enabled_providers() {
        $out = [];
        foreach ( self::PROVIDERS as $k => $p ) if ( TB_Modules::enabled( 'pay_' . $k ) && class_exists( $p[0] ) && $p[0]::configured() ) $out[] = $k;
        return $out;
    }

    /** Zugehöriger Anbieter einer Buchung anhand der Referenz. */
    public static function ref( $booking ) {
        $r = (string) ( $booking->stripe_session_id ?? '' );
        if ( strpos( $r, 'paypal:' ) === 0 ) return [ 'paypal', substr( $r, 7 ) ];
        if ( strpos( $r, 'mollie:' ) === 0 ) return [ 'mollie', substr( $r, 7 ) ];
        if ( strpos( $r, 'cs_' ) === 0 )     return [ 'stripe', $r ];
        return [ '', '' ];
    }

    public static function hold_minutes() { return max( 10, min( 240, (int) TB_Database::get_setting( 'payment_hold_minutes', 30 ) ) ); }

    // ── Adressen ──────────────────────────────────────────────────────

    public static function return_url( $booking ) { return add_query_arg( [ 'tb_action' => 'pay_return', 'booking_id' => (int) $booking->id, 't' => $booking->token ], home_url( '/' ) ); }
    public static function cancel_url( $booking ) { return add_query_arg( [ 'tb_action' => 'pay_cancel', 'booking_id' => (int) $booking->id, 't' => $booking->token ], home_url( '/' ) ); }
    public static function webhook_url( $provider ) { return add_query_arg( 'tb_' . $provider . '_webhook', '1', home_url( '/' ) ); }

    /** Betrag in Cent. */
    public static function cents( $booking ) { return (int) round( (float) $booking->total_price * 100 ); }
    public static function currency() { return strtoupper( (string) TB_Database::get_setting( 'currency', 'EUR' ) ?: 'EUR' ); }

    /** Bezeichnung auf dem Zahlungsbeleg, z. B. „Platz 1 – 12.11.2026 18:00–19:00 Uhr“. */
    public static function description( $booking ) {
        $court = TB_Courts::get( $booking->court_id );
        return trim( ( $court->name ?? 'Platzbuchung' ) . ' – ' . date_i18n( 'd.m.Y', strtotime( $booking->booking_date ) ) . ' ' . TB_Labels::span( $booking->start_time, $booking->end_time ) );
    }

    // ── Zahlung starten ───────────────────────────────────────────────

    /** Gibt die Adresse der Bezahlseite zurück oder WP_Error. Setzt die Referenz in der Buchung. */
    public static function start( $booking_id, $provider ) {
        $b = TB_Booking::get( $booking_id );
        if ( ! $b || $b->status !== 'pending' ) return new WP_Error( 'state', __( 'Diese Buchung kann nicht mehr bezahlt werden.', 'club-manager' ) );
        if ( self::cents( $b ) < 1 ) return new WP_Error( 'amount', __( 'Für diese Buchung ist keine Zahlung nötig.', 'club-manager' ) );
        if ( ! in_array( $provider, self::enabled_providers(), true ) ) return new WP_Error( 'provider', __( 'Diese Zahlungsart ist nicht verfügbar.', 'club-manager' ) );
        $k = self::klass( $provider );
        $r = $k::create( $b );
        if ( is_wp_error( $r ) ) { error_log( '[Club Manager] Zahlung (' . $provider . __( ') Buchung #', 'club-manager' ) . $b->id . ': ' . $r->get_error_message() ); return $r; }
        return $r;
    }

    /** Buchung vormerken (wartet auf Zahlung) – Grundlage für die automatische Freigabe. */
    public static function hold( $booking_id ) {
        global $wpdb;
        $wpdb->update( $wpdb->prefix . 'tb_bookings', [ 'stripe_session_id' => 'hold:' . time() ], [ 'id' => (int) $booking_id, 'status' => 'pending' ] );
    }

    /** Ohne Mails freigeben (Zahlung nicht gestartet/abgebrochen). Nur Buchungen im Wartezustand. */
    public static function release( $booking_id, $reason = '' ) {
        global $wpdb;
        $n = (int) $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->prefix}tb_bookings SET status = 'cancelled', cancelled_at = %s WHERE id = %d AND status = 'pending' AND payment_status = 'unpaid'", current_time( 'mysql' ), $booking_id ) );
        if ( $n && $reason ) TB_Audit::log( 'update', 'booking', (int) $booking_id, __( 'Buchung freigegeben', 'club-manager' ), [ 'Grund' => $reason ] );
        if ( $n ) { delete_transient( 'tb_pay_ret_' . (int) $booking_id ); TB_Waitlist::process_soon(); }
        return $n > 0;
    }

    /** Gibt Buchungen frei, deren Zahlung nicht abgeschlossen wurde (Wartezeit einstellbar, bei laufender Prüfung 5 Tage). */
    public static function expire_pending() {
        global $wpdb; $t = $wpdb->prefix . 'tb_bookings';
        $like = fn( $p ) => $wpdb->esc_like( $p ) . '%';
        $refs = $wpdb->prepare( "(stripe_session_id LIKE %s OR stripe_session_id LIKE %s OR stripe_session_id LIKE %s OR stripe_session_id LIKE %s)", $like( 'hold:' ), $like( 'cs_' ), $like( 'paypal:' ), $like( 'mollie:' ) );
        $now = current_time( 'timestamp' );
        $cut = date( 'Y-m-d H:i:s', $now - self::hold_minutes() * 60 );
        $cut_proc = date( 'Y-m-d H:i:s', $now - 5 * DAY_IN_SECONDS );
        $ids = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM $t WHERE status = 'pending' AND payment_status = 'unpaid' AND $refs AND ( ( COALESCE(stripe_payment_intent,'') NOT LIKE 'processing%%' AND created_at < %s ) OR ( stripe_payment_intent LIKE 'processing%%' AND created_at < %s ) )", $cut, $cut_proc ) );
        foreach ( $ids as $id ) self::release( (int) $id, __( 'Zahlung nicht innerhalb von ', 'club-manager' ) . self::hold_minutes() . ' Minuten abgeschlossen' );
        return count( $ids );
    }

    /** Schnell und selten: bei jedem Aufruf der Platzverfügbarkeit höchstens einmal pro Minute. */
    public static function maybe_expire() {
        if ( get_transient( 'tb_pay_expire_lock' ) ) return;
        set_transient( 'tb_pay_expire_lock', 1, 60 );
        self::expire_pending();
    }

    // ── Zahlung prüfen und bestätigen ─────────────────────────────────

    /**
     * Fragt den Anbieter, ob bezahlt wurde, und bestätigt die Buchung nur dann.
     * Gibt zurück: paid | pending | failed | conflict | error | none
     */
    public static function finalize( $booking_id, array $ctx = [] ) {
        global $wpdb;
        $b = TB_Booking::get( $booking_id );
        if ( ! $b ) return 'none';
        if ( $b->status === 'confirmed' && in_array( $b->payment_status, [ 'paid', 'free' ], true ) ) return 'paid';
        [ $provider ] = self::ref( $b );
        if ( $provider === '' ) return 'none';
        $k = self::klass( $provider );
        if ( ! $k || ! class_exists( $k ) || ! $k::configured() ) return 'error';
        $v = $k::verify( $b, $ctx );
        if ( is_wp_error( $v ) ) { error_log( __( '[Club Manager] Zahlungsprüfung (', 'club-manager' ) . $provider . __( ') Buchung #', 'club-manager' ) . $b->id . ': ' . $v->get_error_message() ); return 'error'; }
        if ( $v['state'] === 'pending' ) {
            if ( ! empty( $v['processing'] ) ) $wpdb->update( $wpdb->prefix . 'tb_bookings', [ 'stripe_payment_intent' => 'processing:' . $provider ], [ 'id' => $b->id ] );
            return 'pending';
        }
        if ( $v['state'] === 'mismatch' ) {
            // Auffälligkeit (z. B. abweichender Betrag): Platz bleibt vorgemerkt, der Verein prüft – nur einmal benachrichtigen
            error_log( '[Club Manager] Zahlung (' . $provider . __( ') Buchung #', 'club-manager' ) . $b->id . ': ' . ( $v['note'] ?? '' ) );
            if ( ! get_transient( 'tb_pay_mm_' . $b->id ) ) {
                set_transient( 'tb_pay_mm_' . $b->id, 1, DAY_IN_SECONDS );
                self::notify_admin( __( 'Zahlung bitte prüfen', 'club-manager' ), sprintf( __( "Zur Buchung #%d (%s) ist bei %s eine Zahlung eingegangen, die nicht automatisch bestätigt werden konnte:\n%s\nReferenz: %s\nDie Buchung bleibt vorgemerkt. Bitte im Zahlungsdienst prüfen und die Buchung bei Bedarf von Hand bestätigen oder erstatten.", 'club-manager' ), $b->id, self::description( $b ), self::label( $provider ), $v['note'] ?? '', $v['ref'] ?? '' ) );
            }
            return 'mismatch';
        }
        if ( $v['state'] === 'failed' ) { if ( ! empty( $v['note'] ) ) error_log( '[Club Manager] Zahlung (' . $provider . __( ') Buchung #', 'club-manager' ) . $b->id . ': ' . $v['note'] ); return 'failed'; }
        return self::mark_paid( $b, $provider, $v );
    }

    private static function mark_paid( $b, $provider, array $v ) {
        global $wpdb; $t = $wpdb->prefix . 'tb_bookings';
        if ( $b->status === 'cancelled' ) {
            // Zahlung nach Ablauf der Frist: Platz noch frei → trotzdem bestätigen, sonst Verein informieren
            if ( TB_Courts::is_slot_available( $b->court_id, $b->booking_date, $b->start_time, $b->end_time, $b->id ) ) {
                $wpdb->update( $t, [ 'status' => 'pending', 'cancelled_at' => null ], [ 'id' => $b->id ] );
            } else {
                $wpdb->update( $t, [ 'payment_status' => 'paid', 'stripe_payment_intent' => $v['ref'] ?? '' ], [ 'id' => $b->id ] );
                self::notify_admin( __( 'Zahlung für bereits vergebenen Platz', 'club-manager' ), sprintf( __( "Für die Buchung #%d (%s) ist eine Zahlung per %s eingegangen (%s), der Platz wurde inzwischen aber anderweitig vergeben.\nBitte den Betrag erstatten oder mit dem Mitglied klären.\nReferenz: %s", 'club-manager' ), $b->id, self::description( $b ), self::label( $provider ), number_format( (float) $b->total_price, 2, ',', '.' ) . ' €', $v['ref'] ?? '' ) );
                TB_Audit::log( 'update', 'booking', (int) $b->id, __( 'Zahlung für vergebenen Platz', 'club-manager' ), [ 'Anbieter' => self::label( $provider ), 'Referenz' => $v['ref'] ?? '' ] );
                return 'conflict';
            }
        }
        $first = ! ( $b->status === 'confirmed' && $b->payment_status === 'paid' );
        TB_Booking::confirm( $b->id );   // atomar: verschickt die Mails nur einmal
        $wpdb->update( $t, [ 'stripe_payment_intent' => $v['ref'] ?? '' ], [ 'id' => $b->id ] );
        if ( $first ) TB_Audit::log( 'update', 'booking', (int) $b->id, 'Zahlung eingegangen', [ 'Anbieter' => self::label( $provider ), 'Betrag' => number_format( (float) $b->total_price, 2, ',', '.' ) . ' €', 'Referenz' => $v['ref'] ?? '' ] );
        delete_transient( 'tb_pay_ret_' . (int) $b->id );
        return 'paid';
    }

    public static function notify_admin( $subject, $text ) {
        $to = TB_Database::get_setting( 'admin_email', '' ) ?: get_option( 'admin_email' );
        if ( $to ) wp_mail( $to, '[' . get_bloginfo( 'name' ) . '] ' . $subject, $text );
    }

    // ── Rückkehr des Kunden von der Bezahlseite ───────────────────────

    const RESULT = [ 'paid' => 'ok', 'pending' => 'pending', 'failed' => 'failed', 'conflict' => 'conflict', 'mismatch' => 'check', 'error' => 'pending', 'none' => 'failed' ];

    /** Verarbeitet die Rückkehr (ohne Weiterleitung, daher testbar). Gibt [ 'result' => …, 'url' => … ] zurück. */
    public static function process_return( $booking_id, $token, $cancelled = false, array $ctx = [] ) {
        $b = TB_Booking::get( (int) $booking_id );
        if ( ! $b || ! hash_equals( (string) $b->token, (string) $token ) ) return [ 'result' => 'invalid', 'url' => home_url( '/' ) ];
        $back = get_transient( 'tb_pay_ret_' . (int) $b->id ) ?: home_url( '/' );
        if ( $cancelled ) {
            if ( $b->status === 'pending' ) { self::release( $b->id, 'Zahlung vom Kunden abgebrochen' ); $res = 'cancelled'; }
            else $res = $b->status === 'confirmed' ? 'ok' : 'cancelled';
        } else {
            $res = self::RESULT[ self::finalize( $b->id, $ctx ) ] ?? 'failed';
        }
        return [ 'result' => $res, 'url' => add_query_arg( 'tb_pay', $res, remove_query_arg( [ 'tb_pay' ], $back ) ) ];
    }

    /** Frühe Verarbeitung: Rückkehr-Adressen und Webhooks. */
    public static function route() {
        $act = sanitize_key( $_GET['tb_action'] ?? '' );
        // Frühere Adressen (bereits gestartete Zahlungen) werden weiter angenommen – aber ebenfalls geprüft
        $map = [ 'pay_return' => false, 'payment_success' => false, 'paypal_success' => false, 'pay_cancel' => true, 'payment_cancel' => true, 'paypal_cancel' => true ];
        if ( isset( $map[ $act ] ) && ! empty( $_GET['booking_id'] ) ) {
            $ctx = array_intersect_key( wp_unslash( $_GET ), array_flip( [ 'token', 'PayerID', 'paymentId' ] ) );
            $tok = (string) ( $_GET['t'] ?? '' );
            if ( $tok === '' && in_array( $act, [ 'payment_success', 'payment_cancel' ], true ) ) $tok = (string) ( $_GET['token'] ?? '' );   // ältere Stripe-Adressen
            $r = self::process_return( absint( $_GET['booking_id'] ), $tok, $map[ $act ], (array) $ctx );
            wp_safe_redirect( $r['result'] === 'invalid' ? add_query_arg( 'tb_pay', 'invalid', home_url( '/' ) ) : $r['url'] ); exit;
        }
        foreach ( [ 'stripe', 'paypal', 'mollie' ] as $p ) {
            if ( isset( $_GET[ 'tb_' . $p . '_webhook' ] ) ) {
                $k = self::klass( $p );
                $body = (string) file_get_contents( 'php://input' );
                [ $code, $msg ] = class_exists( $k ) ? $k::webhook( $body, self::request_headers() ) : [ 404, 'unbekannt' ];
                status_header( $code ); nocache_headers(); echo esc_html( $msg ); exit;
            }
        }
    }

    public static function request_headers() {
        $h = [];
        foreach ( $_SERVER as $k => $v ) if ( strpos( $k, 'HTTP_' ) === 0 ) $h[ strtolower( str_replace( '_', '-', substr( $k, 5 ) ) ) ] = (string) $v;
        return $h;
    }

    /** Bestellung/Zahlung einer Referenz zuordnen (Webhooks). */
    public static function booking_by_ref( $ref ) {
        global $wpdb;
        return $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$wpdb->prefix}tb_bookings WHERE stripe_session_id = %s LIMIT 1", $ref ) );
    }

    // ── Ajax: Zahlart wählen / abbrechen ─────────────────────────────

    public static function ajax_start() {
        check_ajax_referer( 'tb_nonce', 'nonce' );
        $rl = TB_Security::check_rate_limit( 'start_payment', 20, 600 );
        if ( is_wp_error( $rl ) ) wp_send_json_error( [ 'message' => $rl->get_error_message() ] );
        $id = absint( $_POST['booking_id'] ?? 0 ); $b = TB_Booking::get( $id );
        if ( ! $b || ! hash_equals( (string) $b->token, (string) ( $_POST['token'] ?? '' ) ) ) wp_send_json_error( [ 'message' => __( 'Buchung nicht gefunden.', 'club-manager' ) ] );
        if ( ! empty( $_POST['cancel'] ) ) { self::release( $id, 'Zahlungsauswahl abgebrochen' ); wp_send_json_success( [ 'cancelled' => true ] ); }
        $r = self::start( $id, sanitize_key( $_POST['provider'] ?? '' ) );
        if ( is_wp_error( $r ) ) { self::release( $id, __( 'Zahlung konnte nicht gestartet werden', 'club-manager' ) ); wp_send_json_error( [ 'message' => __( 'Die Zahlung konnte nicht gestartet werden. Bitte versuche es später noch einmal oder wähle eine andere Zahlungsart.', 'club-manager' ) ] ); }
        wp_send_json_success( [ 'checkout_url' => $r ] );
    }

    // ── Verbindung testen (Verwaltung) ───────────────────────────────

    public static function ajax_test() {
        check_ajax_referer( 'tb_pay_test', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( [ 'message' => 'Keine Berechtigung' ] );
        $p = sanitize_key( $_POST['provider'] ?? '' ); $k = self::klass( $p );
        if ( ! $k || ! class_exists( $k ) ) wp_send_json_error( [ 'message' => 'Unbekannter Anbieter' ] );
        if ( ! $k::configured() ) wp_send_json_error( [ 'message' => __( 'Zugangsdaten fehlen – bitte zuerst eintragen und speichern.', 'club-manager' ) ] );
        $r = $k::test();
        is_wp_error( $r ) ? wp_send_json_error( [ 'message' => $r->get_error_message() ] ) : wp_send_json_success( [ 'message' => $r ] );
    }

    // ── Hinweisfenster nach der Rückkehr ─────────────────────────────

    public static function overlay() {
        $r = sanitize_key( $_GET['tb_pay'] ?? '' );
        $m = [
            'ok'       => [ '✅', 'Zahlung erhalten', __( 'Deine Buchung ist bestätigt. Die Bestätigung kommt per E-Mail.', 'club-manager' ), '#2e7d32' ],
            'pending'  => [ '⏳', __( 'Zahlung wird geprüft', 'club-manager' ), __( 'Deine Zahlung ist noch nicht endgültig bestätigt. Sobald sie eingegangen ist, bekommst du eine E-Mail. Der Platz ist bis dahin vorgemerkt.', 'club-manager' ), '#b26a00' ],
            'failed'   => [ '⚠️', __( 'Zahlung nicht abgeschlossen', 'club-manager' ), __( 'Deine Buchung wurde nicht bestätigt. Bitte versuche es noch einmal.', 'club-manager' ), '#b32d2e' ],
            'cancelled'=> [ 'ℹ️', 'Zahlung abgebrochen', __( 'Der Platz wurde wieder freigegeben. Du kannst jederzeit neu buchen.', 'club-manager' ), '#2271b1' ],
            'conflict' => [ '⚠️', __( 'Platz inzwischen vergeben', 'club-manager' ), __( 'Deine Zahlung ist eingegangen, der Platz wurde aber in der Zwischenzeit anderweitig vergeben. Der Verein meldet sich bei dir.', 'club-manager' ), '#b32d2e' ],
            'check'    => [ '⚠️', __( 'Zahlung wird geprüft', 'club-manager' ), __( 'Deine Zahlung konnte nicht automatisch bestätigt werden. Der Verein prüft das und meldet sich bei dir.', 'club-manager' ), '#b26a00' ],
            'invalid'  => [ '⚠️', __( 'Link ungültig', 'club-manager' ), __( 'Dieser Link ist ungültig oder abgelaufen.', 'club-manager' ), '#b32d2e' ],
        ];
        if ( ! isset( $m[ $r ] ) ) return;
        [ $icon, $title, $text, $col ] = $m[ $r ];
        echo '<div id="tb-pay-overlay" role="dialog" aria-modal="true" aria-labelledby="tb-pay-t" style="position:fixed;inset:0;z-index:2147483000;background:rgba(0,0,0,.55);display:flex;align-items:center;justify-content:center;padding:16px">'
           . '<div style="background:#fff;max-width:420px;width:100%;border-radius:14px;padding:26px 24px;text-align:center;border-top:6px solid ' . esc_attr( $col ) . ';box-shadow:0 12px 40px rgba(0,0,0,.35);font-family:system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif;color:#1d2327">'
           . '<div style="font-size:42px;line-height:1">' . $icon . '</div><h2 id="tb-pay-t" style="margin:10px 0 8px;font-size:20px">' . esc_html( $title ) . '</h2><p style="margin:0 0 18px;font-size:15px;line-height:1.5">' . esc_html( $text ) . '</p>'
           . '<button type="button" onclick="document.getElementById(\'tb-pay-overlay\').remove()" style="background:' . esc_attr( $col ) . ';color:#fff;border:0;border-radius:8px;padding:11px 28px;font-size:15px;font-weight:600;cursor:pointer">OK</button></div></div>'
           . '<script>try{var u=new URL(location.href);u.searchParams.delete("tb_pay");history.replaceState(null,"",u.pathname+(u.search?u.search:"")+u.hash);}catch(e){}</script>';
    }
}
