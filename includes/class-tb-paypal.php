<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * PayPal (Orders API v2, Zahlung per Weiterleitung). Bestellung anlegen → Kunde bestätigt bei PayPal → beim Zurückkehren
 * (oder durch den Webhook CHECKOUT.ORDER.APPROVED) wird die Zahlung hier eingezogen („capture“) und abgefragt – erst dann
 * gilt die Buchung als bezahlt (TB_Payments). Webhook-Adresse unverändert: <Webseite>/?tb_paypal_webhook=1
 * Ereignisse: CHECKOUT.ORDER.APPROVED, PAYMENT.CAPTURE.COMPLETED. Optional: Webhook-ID für die PayPal-Signaturprüfung.
 */
class TB_PayPal {

    private static function client_id() { return trim( (string) TB_Database::get_setting( 'paypal_client_id', '' ) ); }
    private static function secret()    { return trim( (string) TB_Database::get_setting( 'paypal_secret', '' ) ); }
    public static function sandbox()    { return (bool) TB_Database::get_setting( 'paypal_sandbox', 1 ); }
    public static function configured() { return self::client_id() !== '' && self::secret() !== ''; }
    private static function base()      { return self::sandbox() ? 'https://api-m.sandbox.paypal.com' : 'https://api-m.paypal.com'; }

    /** Zugangstoken (zwischengespeichert). WP_Error bei falschen Zugangsdaten. */
    private static function token() {
        $key = 'tb_pp_tok_' . md5( self::client_id() . self::base() );
        if ( $t = get_transient( $key ) ) return $t;
        $r = wp_remote_post( self::base() . '/v1/oauth2/token', [ 'timeout' => 25, 'headers' => [ 'Authorization' => 'Basic ' . base64_encode( self::client_id() . ':' . self::secret() ) ], 'body' => [ 'grant_type' => 'client_credentials' ] ] );
        if ( is_wp_error( $r ) ) return $r;
        $j = (array) json_decode( wp_remote_retrieve_body( $r ), true );
        if ( empty( $j['access_token'] ) ) return new WP_Error( 'paypal', 'PayPal: Anmeldung fehlgeschlagen – ' . ( $j['error_description'] ?? __( 'Client-ID/Secret prüfen (Sandbox oder Live?)', 'club-manager' ) ) );
        set_transient( $key, $j['access_token'], max( 60, (int) ( $j['expires_in'] ?? 300 ) - 60 ) );
        return $j['access_token'];
    }

    /** [ HTTP-Status, Antwort ] oder WP_Error. */
    private static function call( $method, $path, $body = null ) {
        $tok = self::token(); if ( is_wp_error( $tok ) ) return $tok;
        $args = [ 'method' => $method, 'timeout' => 25, 'headers' => [ 'Authorization' => 'Bearer ' . $tok, 'Content-Type' => 'application/json', 'PayPal-Request-Id' => wp_generate_uuid4() ] ];
        if ( $body !== null ) $args['body'] = wp_json_encode( $body );
        $r = wp_remote_request( self::base() . $path, $args );
        if ( is_wp_error( $r ) ) return $r;
        return [ (int) wp_remote_retrieve_response_code( $r ), (array) json_decode( wp_remote_retrieve_body( $r ), true ) ];
    }

    private static function err( $code, $j ) {
        $d = $j['details'][0]['description'] ?? ( $j['details'][0]['issue'] ?? '' );
        return new WP_Error( 'paypal', 'PayPal (' . $code . '): ' . ( $j['message'] ?? 'Fehler' ) . ( $d ? ' – ' . $d : '' ) );
    }

    /** Bestellung anlegen. Gibt die Adresse der PayPal-Seite zurück oder WP_Error. */
    public static function create( $booking ) {
        global $wpdb;
        $club = TB_Database::get_setting( 'club_name', get_bloginfo( 'name' ) );
        $r = self::call( 'POST', '/v2/checkout/orders', [
            'intent' => 'CAPTURE',
            'purchase_units' => [ [
                'reference_id' => 'TB-' . $booking->id, 'custom_id' => (string) $booking->id,
                'description' => mb_substr( TB_Payments::description( $booking ), 0, 120 ),
                'amount' => [ 'currency_code' => TB_Payments::currency(), 'value' => number_format( (float) $booking->total_price, 2, '.', '' ) ],
            ] ],
            'payment_source' => [ 'paypal' => [ 'experience_context' => [
                'brand_name' => mb_substr( (string) $club, 0, 120 ), 'locale' => 'de-DE', 'landing_page' => 'LOGIN', 'shipping_preference' => 'NO_SHIPPING',
                'user_action' => 'PAY_NOW', 'payment_method_preference' => 'IMMEDIATE_PAYMENT_REQUIRED',
                'return_url' => TB_Payments::return_url( $booking ), 'cancel_url' => TB_Payments::cancel_url( $booking ),
            ] ] ],
        ] );
        if ( is_wp_error( $r ) ) return $r;
        [ $code, $j ] = $r;
        if ( ! in_array( $code, [ 200, 201 ], true ) || empty( $j['id'] ) ) return self::err( $code, $j );
        $url = '';
        foreach ( (array) ( $j['links'] ?? [] ) as $l ) if ( in_array( $l['rel'] ?? '', [ 'payer-action', 'approve' ], true ) ) { $url = $l['href']; break; }
        if ( $url === '' ) return new WP_Error( 'paypal', __( 'PayPal: keine Weiterleitungsadresse erhalten.', 'club-manager' ) );
        $wpdb->update( $wpdb->prefix . 'tb_bookings', [ 'stripe_session_id' => 'paypal:' . $j['id'] ], [ 'id' => $booking->id ] );
        return $url;
    }

    /** Frühere Schreibweise (Kompatibilität). */
    public static function create_order( $booking_id ) { $b = TB_Booking::get( $booking_id ); return $b ? self::create( $b ) : new WP_Error( 'x', __( 'Buchung fehlt', 'club-manager' ) ); }

    private static function fetch( $order_id ) { return self::call( 'GET', '/v2/checkout/orders/' . rawurlencode( $order_id ) ); }

    /** Zahlung einziehen, nachdem der Kunde bei PayPal zugestimmt hat. Gibt die aktualisierte Bestellung zurück. */
    private static function capture( $order_id ) {
        $r = self::call( 'POST', '/v2/checkout/orders/' . rawurlencode( $order_id ) . '/capture', new stdClass() );
        if ( is_wp_error( $r ) ) return $r;
        [ $code, $j ] = $r;
        if ( in_array( $code, [ 200, 201 ], true ) ) return $j;
        $issue = $j['details'][0]['issue'] ?? '';
        if ( $code === 422 && $issue === 'ORDER_ALREADY_CAPTURED' ) { $f = self::fetch( $order_id ); return is_wp_error( $f ) ? $f : $f[1]; }
        return self::err( $code, $j );
    }

    /** Prüft die Zahlung bei PayPal: [ 'state' => paid|pending|failed, 'ref' => …, 'processing' => bool ] oder WP_Error. */
    public static function verify( $booking, array $ctx = [] ) {
        [ , $oid ] = TB_Payments::ref( $booking );
        if ( $oid === '' ) return [ 'state' => 'failed' ];
        $r = self::fetch( $oid );
        if ( is_wp_error( $r ) ) return $r;
        [ $code, $o ] = $r;
        if ( $code !== 200 ) return self::err( $code, $o );
        $pu = $o['purchase_units'][0] ?? [];
        if ( ( $pu['reference_id'] ?? '' ) !== 'TB-' . $booking->id ) return [ 'state' => 'mismatch', 'note' => __( 'Bestellung gehört nicht zur Buchung', 'club-manager' ) ];
        $status = $o['status'] ?? '';
        if ( $status === 'APPROVED' ) {          // Kunde hat zugestimmt → jetzt einziehen
            $o = self::capture( $oid ); if ( is_wp_error( $o ) ) return $o;
            $pu = $o['purchase_units'][0] ?? $pu; $status = $o['status'] ?? '';
        }
        if ( $status === 'VOIDED' ) return [ 'state' => 'failed', 'note' => 'Bestellung verworfen' ];
        if ( $status !== 'COMPLETED' ) return [ 'state' => 'pending' ];   // CREATED / PAYER_ACTION_REQUIRED: Kunde hat noch nicht zugestimmt
        $cap = $pu['payments']['captures'][0] ?? [];
        $cs = $cap['status'] ?? '';
        if ( $cs === 'PENDING' ) return [ 'state' => 'pending', 'processing' => true ];
        if ( $cs !== 'COMPLETED' ) return [ 'state' => 'failed', 'note' => 'Zahlung ' . ( $cs ?: 'ohne Status' ) ];
        if ( ( $cap['amount']['value'] ?? '' ) !== number_format( (float) $booking->total_price, 2, '.', '' ) || strtoupper( (string) ( $cap['amount']['currency_code'] ?? '' ) ) !== TB_Payments::currency() )
            return [ 'state' => 'mismatch', 'note' => __( 'Betrag/Währung weichen ab (', 'club-manager' ) . ( $cap['amount']['value'] ?? '?' ) . ' ' . ( $cap['amount']['currency_code'] ?? '' ) . ' statt ' . number_format( (float) $booking->total_price, 2, '.', '' ) . ')', 'ref' => (string) ( $cap['id'] ?? $oid ) ];
        return [ 'state' => 'paid', 'ref' => (string) ( $cap['id'] ?? $oid ) ];
    }

    public static function test() {
        $key = 'tb_pp_tok_' . md5( self::client_id() . self::base() ); delete_transient( $key );
        $t = self::token(); if ( is_wp_error( $t ) ) return $t;
        return '✓ Verbunden – ' . ( self::sandbox() ? __( 'SANDBOX (es werden keine echten Zahlungen eingezogen)', 'club-manager' ) : 'Live-Modus' ) . '.';
    }

    // ── Webhook ───────────────────────────────────────────────────────

    /** Prüft die PayPal-Signatur, wenn eine Webhook-ID hinterlegt ist. */
    private static function signature_ok( $payload, array $h ) {
        $wid = trim( (string) TB_Database::get_setting( 'paypal_webhook_id', '' ) );
        if ( $wid === '' ) return null;   // nicht eingerichtet
        $ev = json_decode( $payload );
        if ( ! $ev ) return false;
        $r = self::call( 'POST', '/v1/notifications/verify-webhook-signature', [
            'auth_algo' => $h['paypal-auth-algo'] ?? '', 'cert_url' => $h['paypal-cert-url'] ?? '', 'transmission_id' => $h['paypal-transmission-id'] ?? '',
            'transmission_sig' => $h['paypal-transmission-sig'] ?? '', 'transmission_time' => $h['paypal-transmission-time'] ?? '', 'webhook_id' => $wid, 'webhook_event' => $ev,
        ] );
        return ! is_wp_error( $r ) && ( $r[1]['verification_status'] ?? '' ) === 'SUCCESS';
    }

    /** Gibt [ HTTP-Status, Text ] zurück. Der Inhalt der Meldung dient nur als Anstoß; geprüft wird bei PayPal. */
    public static function webhook( $payload, array $headers ) {
        if ( self::signature_ok( $payload, $headers ) === false ) return [ 400, __( 'Signatur ungültig', 'club-manager' ) ];
        $e = json_decode( $payload, true );
        if ( ! is_array( $e ) || empty( $e['event_type'] ) ) return [ 400, __( 'ungültig', 'club-manager' ) ];
        $res = (array) ( $e['resource'] ?? [] );
        $type = (string) $e['event_type'];
        $oid = strpos( $type, 'CHECKOUT.ORDER.' ) === 0 ? ( $res['id'] ?? '' ) : ( $res['supplementary_data']['related_ids']['order_id'] ?? '' );
        $bid = $oid ? TB_Payments::booking_by_ref( 'paypal:' . $oid ) : null;
        if ( ! $bid ) return [ 200, 'unbekannt' ];
        if ( in_array( $type, [ 'CHECKOUT.ORDER.APPROVED', 'PAYMENT.CAPTURE.COMPLETED', 'PAYMENT.CAPTURE.PENDING', 'PAYMENT.CAPTURE.DENIED', 'PAYMENT.CAPTURE.DECLINED' ], true ) ) {
            $state = TB_Payments::finalize( (int) $bid );
            if ( $state === 'failed' ) TB_Payments::release( (int) $bid, __( 'PayPal: Zahlung nicht abgeschlossen', 'club-manager' ) );
        }
        return [ 200, 'ok' ];
    }
}
