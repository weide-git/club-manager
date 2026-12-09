<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Mollie (Zahlungsdienst für Europa): Kreditkarte, Apple Pay, Google Pay, PayPal, SEPA-Lastschrift, Klarna, iDEAL, Bancontact,
 * EPS, Przelewy24 u. a. – welche Zahlarten angeboten werden, stellt der Verein im Mollie-Dashboard ein. Keine Grundgebühr, nur
 * Gebühren je Zahlung. API-Schlüssel (test_… oder live_…) unter Einstellungen → Zahlung & SEPA. Der Webhook wird bei jeder Zahlung
 * automatisch mitgegeben (<Webseite>/?tb_mollie_webhook=1) und enthält nur die Zahlungs-ID; der Status wird bei Mollie abgefragt.
 */
class TB_Mollie {

    const API = 'https://api.mollie.com/v2/';

    private static function key() { return trim( (string) TB_Database::get_setting( 'mollie_api_key', '' ) ); }
    public static function configured() { return (bool) preg_match( '/^(test|live)_[A-Za-z0-9]{20,}$/', self::key() ); }
    public static function test_mode() { return strpos( self::key(), 'test_' ) === 0; }

    /** Zahlarten-Einschränkung (optional): z. B. „creditcard,paypal,klarna“. Leer = alles, was im Mollie-Dashboard aktiv ist. */
    public static function methods() {
        $m = array_filter( array_map( fn( $x ) => preg_replace( '/[^a-z0-9_]/', '', strtolower( trim( $x ) ) ), explode( ',', (string) TB_Database::get_setting( 'mollie_methods', '' ) ) ) );
        return array_values( array_unique( $m ) );
    }

    private static function call( $method, $path, $body = null ) {
        $args = [ 'method' => $method, 'timeout' => 25, 'headers' => [ 'Authorization' => 'Bearer ' . self::key(), 'Content-Type' => 'application/json' ] ];
        if ( $body !== null ) $args['body'] = wp_json_encode( $body );
        $r = wp_remote_request( self::API . $path, $args );
        if ( is_wp_error( $r ) ) return $r;
        return [ (int) wp_remote_retrieve_response_code( $r ), (array) json_decode( wp_remote_retrieve_body( $r ), true ) ];
    }

    private static function err( $code, $j ) { return new WP_Error( 'mollie', 'Mollie (' . $code . '): ' . ( $j['detail'] ?? $j['title'] ?? 'Fehler' ) . ( ! empty( $j['field'] ) ? ' [' . $j['field'] . ']' : '' ) ); }

    /** Mollie ruft den Webhook nur ab, wenn die Webseite öffentlich per https erreichbar ist (nicht bei localhost/Testumgebungen). */
    private static function webhook_allowed() {
        $u = wp_parse_url( home_url() );
        $host = $u['host'] ?? '';
        return ( $u['scheme'] ?? '' ) === 'https' && $host !== '' && $host !== 'localhost' && ! filter_var( $host, FILTER_VALIDATE_IP ) && strpos( $host, '.' ) !== false;
    }

    /** Zahlung anlegen. Gibt die Adresse der Bezahlseite zurück oder WP_Error. */
    public static function create( $booking ) {
        global $wpdb;
        $body = [
            'amount' => [ 'currency' => TB_Payments::currency(), 'value' => number_format( (float) $booking->total_price, 2, '.', '' ) ],
            'description' => mb_substr( TB_Payments::description( $booking ), 0, 255 ),
            'redirectUrl' => TB_Payments::return_url( $booking ), 'cancelUrl' => TB_Payments::cancel_url( $booking ),
            'locale' => 'de_DE', 'metadata' => [ 'booking_id' => (string) $booking->id ],
        ];
        if ( self::webhook_allowed() ) $body['webhookUrl'] = TB_Payments::webhook_url( 'mollie' );
        if ( $m = self::methods() ) $body['method'] = $m;
        $r = self::call( 'POST', 'payments', $body );
        if ( is_wp_error( $r ) ) return $r;
        [ $code, $j ] = $r;
        $url = $j['_links']['checkout']['href'] ?? '';
        if ( ! in_array( $code, [ 200, 201 ], true ) || empty( $j['id'] ) || $url === '' ) return self::err( $code, $j );
        $wpdb->update( $wpdb->prefix . 'tb_bookings', [ 'stripe_session_id' => 'mollie:' . $j['id'] ], [ 'id' => $booking->id ] );
        return $url;
    }

    /** Prüft die Zahlung bei Mollie: [ 'state' => paid|pending|failed, 'ref' => …, 'processing' => bool ] oder WP_Error. */
    public static function verify( $booking, array $ctx = [] ) {
        [ , $pid ] = TB_Payments::ref( $booking );
        if ( $pid === '' ) return [ 'state' => 'failed' ];
        $r = self::call( 'GET', 'payments/' . rawurlencode( $pid ) );
        if ( is_wp_error( $r ) ) return $r;
        [ $code, $p ] = $r;
        if ( $code !== 200 ) return self::err( $code, $p );
        if ( (string) ( $p['metadata']['booking_id'] ?? '' ) !== (string) $booking->id ) return [ 'state' => 'mismatch', 'note' => __( 'Zahlung gehört nicht zur Buchung', 'club-manager' ) ];
        $st = $p['status'] ?? '';
        if ( $st === 'paid' ) {
            if ( ( $p['amount']['value'] ?? '' ) !== number_format( (float) $booking->total_price, 2, '.', '' ) || strtoupper( (string) ( $p['amount']['currency'] ?? '' ) ) !== TB_Payments::currency() )
                return [ 'state' => 'mismatch', 'note' => __( 'Betrag/Währung weichen ab (', 'club-manager' ) . ( $p['amount']['value'] ?? '?' ) . ' ' . ( $p['amount']['currency'] ?? '' ) . ' statt ' . number_format( (float) $booking->total_price, 2, '.', '' ) . ')', 'ref' => $pid ];
            return [ 'state' => 'paid', 'ref' => $pid ];
        }
        if ( in_array( $st, [ 'canceled', 'expired', 'failed' ], true ) ) return [ 'state' => 'failed', 'note' => 'Status ' . $st ];
        return [ 'state' => 'pending', 'processing' => in_array( $st, [ 'pending', 'authorized' ], true ) ];   // open = Kunde hat noch nicht bezahlt
    }

    public static function test() {
        $r = self::call( 'GET', 'methods?locale=de_DE' );
        if ( is_wp_error( $r ) ) return $r;
        [ $code, $j ] = $r;
        if ( $code !== 200 ) return self::err( $code, $j );
        $names = array_map( fn( $m ) => $m['description'] ?? $m['id'], (array) ( $j['_embedded']['methods'] ?? [] ) );
        return '✓ Verbunden – ' . ( self::test_mode() ? __( 'TESTMODUS (es werden keine echten Zahlungen eingezogen)', 'club-manager' ) : 'Live-Modus' ) . '. Aktive Zahlarten: ' . ( $names ? implode( ', ', $names ) : __( 'keine – bitte im Mollie-Dashboard Zahlarten aktivieren', 'club-manager' ) ) . '.';
    }

    /** Mollie sendet nur die Zahlungs-ID (id=tr_…). Gibt [ HTTP-Status, Text ] zurück. */
    public static function webhook( $payload, array $headers ) {
        parse_str( $payload, $f );
        $id = preg_replace( '/[^A-Za-z0-9_]/', '', (string) ( $f['id'] ?? '' ) );
        if ( $id === '' ) return [ 400, __( 'ungültig', 'club-manager' ) ];
        $bid = TB_Payments::booking_by_ref( 'mollie:' . $id );
        if ( ! $bid ) return [ 200, 'unbekannt' ];   // Mollie wiederholt nur bei Fehlern, daher 200
        $state = TB_Payments::finalize( (int) $bid );
        if ( $state === 'failed' ) TB_Payments::release( (int) $bid, __( 'Mollie: Zahlung nicht abgeschlossen', 'club-manager' ) );
        return [ 200, 'ok' ];
    }
}
