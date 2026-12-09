<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Stripe Checkout (Kreditkarte, Apple Pay, Google Pay; optional weitere Zahlarten aus dem Stripe-Dashboard).
 * Bestätigt wird nur nach Abfrage der Sitzung bei Stripe (siehe TB_Payments). Webhook-Adresse unverändert:
 * <Webseite>/?tb_stripe_webhook=1 – Ereignisse: checkout.session.completed, .expired, .async_payment_succeeded, .async_payment_failed.
 */
class TB_Stripe {

    const API = 'https://api.stripe.com/v1/';

    private static function secret() { return trim( (string) TB_Database::get_setting( 'stripe_secret_key', '' ) ); }
    public static function configured() { return self::secret() !== ''; }
    public static function test_mode() { return (bool) preg_match( '/^(sk|rk)_test_/', self::secret() ); }
    /** 'card' (nur Karte, Standard) oder 'dashboard' (alle im Stripe-Dashboard aktivierten Zahlarten). */
    public static function methods() { return TB_Database::get_setting( 'stripe_methods', 'card' ) === 'dashboard' ? 'dashboard' : 'card'; }

    /** Aufruf der Stripe-Schnittstelle: [ HTTP-Status, Antwort als Liste ] oder WP_Error. */
    private static function call( $method, $path, array $body = [] ) {
        $args = [ 'method' => $method, 'timeout' => 25, 'headers' => [ 'Authorization' => 'Bearer ' . self::secret(), 'Stripe-Version' => '2024-06-20' ] ];
        if ( $body ) $args['body'] = $body;
        $r = wp_remote_request( self::API . $path, $args );
        if ( is_wp_error( $r ) ) return $r;
        return [ (int) wp_remote_retrieve_response_code( $r ), (array) json_decode( wp_remote_retrieve_body( $r ), true ) ];
    }

    private static function err( $code, $j ) { return new WP_Error( 'stripe', 'Stripe (' . $code . '): ' . ( $j['error']['message'] ?? __( 'unbekannter Fehler', 'club-manager' ) ) ); }

    /** Bezahlseite anlegen. Gibt die Adresse zurück oder WP_Error. */
    public static function create( $booking ) {
        global $wpdb;
        $desc = TB_Payments::description( $booking );
        $body = [
            'mode' => 'payment', 'locale' => 'de',
            'success_url' => TB_Payments::return_url( $booking ), 'cancel_url' => TB_Payments::cancel_url( $booking ),
            'client_reference_id' => (string) $booking->id,
            'metadata[booking_id]' => (string) $booking->id,
            'line_items[0][quantity]' => 1,
            'line_items[0][price_data][currency]' => strtolower( TB_Payments::currency() ),
            'line_items[0][price_data][unit_amount]' => TB_Payments::cents( $booking ),
            'line_items[0][price_data][product_data][name]' => $desc,
            'payment_intent_data[description]' => $desc,
            // Die Sitzung läuft kurz nach der Haltezeit der Buchung ab (Stripe erlaubt frühestens 30 Minuten)
            'expires_at' => time() + max( 1860, TB_Payments::hold_minutes() * 60 + 60 ),
        ];
        if ( is_email( $booking->guest_email ?? '' ) ) $body['customer_email'] = $booking->guest_email;
        if ( self::methods() === 'card' ) $body['payment_method_types[0]'] = 'card';
        $r = self::call( 'POST', 'checkout/sessions', $body );
        if ( is_wp_error( $r ) ) return $r;
        [ $code, $j ] = $r;
        if ( $code !== 200 || empty( $j['url'] ) || empty( $j['id'] ) ) return self::err( $code, $j );
        $wpdb->update( $wpdb->prefix . 'tb_bookings', [ 'stripe_session_id' => $j['id'] ], [ 'id' => $booking->id ] );
        return $j['url'];
    }

    /** Frühere Schreibweise (Kompatibilität). */
    public static function create_checkout_session( $booking_id ) { $b = TB_Booking::get( $booking_id ); return $b ? self::create( $b ) : new WP_Error( 'x', __( 'Buchung fehlt', 'club-manager' ) ); }

    /** Prüft die Zahlung bei Stripe: [ 'state' => paid|pending|failed, 'ref' => …, 'processing' => bool ] oder WP_Error. */
    public static function verify( $booking, array $ctx = [] ) {
        [ , $sid ] = TB_Payments::ref( $booking );
        if ( $sid === '' ) return [ 'state' => 'failed' ];
        $r = self::call( 'GET', 'checkout/sessions/' . rawurlencode( $sid ) );
        if ( is_wp_error( $r ) ) return $r;
        [ $code, $s ] = $r;
        if ( $code !== 200 ) return self::err( $code, $s );
        // Gehört die Sitzung wirklich zu dieser Buchung?
        if ( (string) ( $s['client_reference_id'] ?? '' ) !== (string) $booking->id ) return [ 'state' => 'mismatch', 'note' => __( 'Sitzung gehört nicht zur Buchung', 'club-manager' ) ];
        $pay = $s['payment_status'] ?? 'unpaid';
        if ( $pay === 'paid' ) {
            if ( (int) ( $s['amount_total'] ?? -1 ) !== TB_Payments::cents( $booking ) || strtoupper( (string) ( $s['currency'] ?? '' ) ) !== TB_Payments::currency() )
                return [ 'state' => 'mismatch', 'note' => __( 'Betrag/Währung weichen ab (', 'club-manager' ) . ( $s['amount_total'] ?? '?' ) . ' Cent ' . ( $s['currency'] ?? '' ) . ' statt ' . TB_Payments::cents( $booking ) . ')', 'ref' => (string) ( $s['payment_intent'] ?? $sid ) ];
            return [ 'state' => 'paid', 'ref' => (string) ( $s['payment_intent'] ?? $sid ) ];
        }
        if ( ( $s['status'] ?? '' ) === 'expired' ) return [ 'state' => 'failed', 'note' => 'Sitzung abgelaufen' ];
        // „complete“, aber noch nicht bezahlt = verzögerte Zahlart (z. B. SEPA-Lastschrift): wird später gemeldet
        return [ 'state' => 'pending', 'processing' => ( $s['status'] ?? '' ) === 'complete' ];
    }

    /** Verbindung prüfen (Verwaltung). */
    public static function test() {
        $r = self::call( 'GET', 'account' );
        if ( is_wp_error( $r ) ) return $r;
        [ $code, $j ] = $r;
        if ( $code !== 200 ) return self::err( $code, $j );
        $name = $j['business_profile']['name'] ?? ( $j['settings']['dashboard']['display_name'] ?? ( $j['email'] ?? 'Konto' ) );
        return __( '✓ Verbunden mit „', 'club-manager' ) . $name . '“ – ' . ( self::test_mode() ? __( 'TESTMODUS (es werden keine echten Zahlungen eingezogen)', 'club-manager' ) : 'Live-Modus' ) . '.';
    }

    // ── Webhook ───────────────────────────────────────────────────────

    /** Signatur laut Stripe: t=<Zeit>,v1=<HMAC-SHA256 aus "<Zeit>.<Inhalt>">; höchstens 5 Minuten alt. */
    public static function signature_ok( $payload, $header, $secret ) {
        $t = 0; $sigs = [];
        foreach ( explode( ',', (string) $header ) as $part ) { [ $k, $v ] = array_pad( explode( '=', trim( $part ), 2 ), 2, '' ); if ( $k === 't' ) $t = (int) $v; if ( $k === 'v1' ) $sigs[] = $v; }
        if ( ! $t || ! $sigs || abs( time() - $t ) > 300 ) return false;
        $calc = hash_hmac( 'sha256', $t . '.' . $payload, $secret );
        foreach ( $sigs as $s ) if ( hash_equals( $calc, $s ) ) return true;
        return false;
    }

    /** Gibt [ HTTP-Status, Text ] zurück. */
    public static function webhook( $payload, array $headers ) {
        $secret = trim( (string) TB_Database::get_setting( 'stripe_webhook_secret', '' ) );
        $signed = false;
        if ( $secret !== '' ) {
            if ( ! self::signature_ok( $payload, $headers['stripe-signature'] ?? '', $secret ) ) return [ 400, __( 'Signatur ungültig', 'club-manager' ) ];
            $signed = true;
        }
        $e = json_decode( $payload, true );
        if ( ! is_array( $e ) || empty( $e['type'] ) ) return [ 400, __( 'ungültig', 'club-manager' ) ];
        $sid = (string) ( $e['data']['object']['id'] ?? '' );
        $bid = $sid !== '' ? TB_Payments::booking_by_ref( $sid ) : null;
        if ( ! $bid ) return [ 200, 'unbekannt' ];   // keine Buchung dieser Webseite
        $type = $e['type'];
        // Ohne Signatur zählt die Meldung nur als Anstoß: bestätigt wird erst nach Abfrage bei Stripe, abgelehnt wird nichts
        if ( in_array( $type, [ 'checkout.session.completed', 'checkout.session.async_payment_succeeded', 'checkout.session.expired' ], true ) ) {
            $state = TB_Payments::finalize( (int) $bid );
            if ( $state === 'failed' ) TB_Payments::release( (int) $bid, __( 'Stripe: Zahlung nicht abgeschlossen', 'club-manager' ) );
        } elseif ( $type === 'checkout.session.async_payment_failed' && $signed ) {
            TB_Payments::release( (int) $bid, 'Stripe: Zahlung fehlgeschlagen' );
        }
        return [ 200, 'ok' ];
    }
}
