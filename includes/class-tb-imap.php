<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Kleiner IMAP-Client über Sockets (ohne PHP-Erweiterung „imap“, die ab PHP 8.4 nicht mehr mitgeliefert wird).
 * Kann: verbinden (SSL, STARTTLS oder unverschlüsselt), anmelden, Ordner wählen, per UID suchen und Nachrichten
 * vollständig lesen, ohne sie als gelesen zu markieren (BODY.PEEK). Mehr braucht das Weiterleiten nicht.
 */
class TB_Imap_Client {

    private $fp; private $tag = 0; public $last_error = '';

    public function connect( $host, $port, $enc, $timeout = 15 ) {
        $ctx = stream_context_create( [ 'ssl' => [ 'verify_peer' => false, 'verify_peer_name' => false, 'allow_self_signed' => true, 'SNI_enabled' => true, 'peer_name' => $host ] ] );
        $target = ( $enc === 'ssl' ? 'ssl://' : 'tcp://' ) . $host . ':' . (int) $port;
        $this->fp = @stream_socket_client( $target, $errno, $errstr, $timeout, STREAM_CLIENT_CONNECT, $ctx );
        if ( ! $this->fp ) { $this->last_error = 'Verbindung zu ' . $host . ':' . $port . ' fehlgeschlagen (' . ( $errstr ?: $errno ) . ').'; return false; }
        stream_set_timeout( $this->fp, $timeout );
        $greet = $this->line();
        if ( strpos( $greet, '* OK' ) !== 0 && strpos( $greet, '* PREAUTH' ) !== 0 ) { $this->last_error = 'Unerwartete Antwort des Mailservers: ' . trim( $greet ); return false; }
        if ( $enc === 'tls' ) {
            [ $ok ] = $this->cmd( 'STARTTLS' );
            if ( ! $ok || ! @stream_socket_enable_crypto( $this->fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT | ( defined( 'STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT' ) ? STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT : 0 ) ) ) { $this->last_error = 'STARTTLS wird vom Server nicht unterstützt oder ist fehlgeschlagen.'; return false; }
        }
        return true;
    }

    public static function quote( $s ) { return '"' . str_replace( [ '\\', '"' ], [ '\\\\', '\\"' ], (string) $s ) . '"'; }

    public function login( $user, $pass ) {
        [ $ok, , $last ] = $this->cmd( 'LOGIN ' . self::quote( $user ) . ' ' . self::quote( $pass ) );
        if ( ! $ok ) $this->last_error = 'Anmeldung am Postfach fehlgeschlagen – Benutzername/Passwort prüfen (' . trim( preg_replace( '/^\S+\s+/', '', $last ) ) . ').';
        return $ok;
    }

    /** Ordner wählen (Standard nur lesend; mit $writable lassen sich Mails als gelesen markieren). Gibt UIDVALIDITY zurück oder false. */
    public function select( $folder, $writable = false ) {
        [ $ok, $lines, $last ] = $this->cmd( ( $writable ? 'SELECT ' : 'EXAMINE ' ) . self::quote( $folder ) );
        if ( ! $ok ) { $this->last_error = 'Ordner „' . $folder . '“ nicht gefunden (' . trim( preg_replace( '/^\S+\s+/', '', $last ) ) . ').'; return false; }
        foreach ( $lines as $l ) if ( preg_match( '/UIDVALIDITY (\d+)/i', $l, $m ) ) return (int) $m[1];
        return 1;
    }

    /** UIDs der Nachrichten seit $since (Y-m-d). */
    public function search_since( $since ) {
        $months = [ 'Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec' ];
        $t = strtotime( $since ); $d = date( 'j', $t ) . '-' . $months[ (int) date( 'n', $t ) - 1 ] . '-' . date( 'Y', $t );
        [ $ok, $lines ] = $this->cmd( 'UID SEARCH SINCE ' . $d );
        $uids = [];
        if ( $ok ) foreach ( $lines as $l ) if ( preg_match( '/^\* SEARCH(.*)$/i', trim( $l ), $m ) ) foreach ( preg_split( '/\s+/', trim( $m[1] ) ) as $u ) if ( ctype_digit( $u ) ) $uids[] = (int) $u;
        return $uids;
    }

    /** Ganze Nachricht (RFC 822) per UID, ohne „gelesen“-Markierung. $max_bytes schützt vor riesigen Mails. */
    public function fetch_raw( $uid, $max_bytes = 26214400 ) {
        [ $ok, $lines ] = $this->cmd( 'UID FETCH ' . (int) $uid . ' (RFC822.SIZE)' );
        if ( ! $ok ) return false;
        foreach ( $lines as $l ) if ( preg_match( '/RFC822\.SIZE (\d+)/i', $l, $m ) && (int) $m[1] > $max_bytes ) { $this->last_error = 'Nachricht zu groß (' . size_format( (int) $m[1] ) . ').'; return false; }
        [ $ok, , , $literals ] = $this->cmd( 'UID FETCH ' . (int) $uid . ' (BODY.PEEK[])' );
        return $ok && $literals ? $literals[0] : false;
    }

    /** Nachricht im Postfach als gelesen markieren (nur nach select( …, true )). */
    public function mark_seen( $uid ) {
        [ $ok ] = $this->cmd( 'UID STORE ' . (int) $uid . ' +FLAGS.SILENT (' . chr( 92 ) . 'Seen)' );   // chr(92) = Backslash
        return $ok;
    }

    /** Fähigkeiten des Servers (z. B. UIDPLUS für gezieltes Entfernen). */
    public function capabilities() {
        [ $ok, $lines ] = $this->cmd( 'CAPABILITY' );
        foreach ( $lines as $l ) if ( preg_match( '/^\* CAPABILITY (.*)$/i', trim( $l ), $m ) ) return array_map( 'strtoupper', preg_split( '/\s+/', $m[1] ) );
        return [];
    }

    /**
     * Nachrichten endgültig löschen (nach select( …, true )): als \Deleted markieren und entfernen – mit UIDPLUS nur
     * genau diese (UID EXPUNGE), sonst per EXPUNGE. Gibt true/false zurück.
     */
    public function delete_uids( array $uids ) {
        $uids = array_values( array_filter( array_map( 'intval', $uids ) ) );
        if ( ! $uids ) return true;
        $set = implode( ',', $uids );
        [ $ok ] = $this->cmd( 'UID STORE ' . $set . ' +FLAGS.SILENT (' . chr( 92 ) . 'Deleted)' );
        if ( ! $ok ) { $this->last_error = 'Die Mail konnte im Postfach nicht gelöscht werden (keine Berechtigung?).'; return false; }
        [ $ok ] = in_array( 'UIDPLUS', $this->capabilities(), true ) ? $this->cmd( 'UID EXPUNGE ' . $set ) : $this->cmd( 'EXPUNGE' );
        if ( ! $ok ) $this->last_error = 'Die Mail wurde im Postfach als gelöscht markiert, aber nicht entfernt.';
        return $ok;
    }

    public function logout() { if ( $this->fp ) { @fwrite( $this->fp, 'Z' . ( ++$this->tag ) . " LOGOUT\r\n" ); @fclose( $this->fp ); $this->fp = null; } }

    private function line() { $l = @fgets( $this->fp ); return $l === false ? '' : $l; }

    /** Befehl senden; liest bis zur Abschlusszeile. Gibt [ ok, Zeilen, Abschlusszeile, Literale ] zurück. */
    private function cmd( $c ) {
        if ( ! $this->fp ) return [ false, [], '', [] ];
        $t = 'A' . ( ++$this->tag );
        fwrite( $this->fp, $t . ' ' . $c . "\r\n" );
        $lines = []; $lits = [];
        while ( true ) {
            $l = $this->line();
            if ( $l === '' ) { $meta = stream_get_meta_data( $this->fp ); $this->last_error = ! empty( $meta['timed_out'] ) ? 'Zeitüberschreitung beim Mailserver.' : 'Verbindung zum Mailserver unterbrochen.'; return [ false, $lines, '', $lits ]; }
            if ( preg_match( '/\{(\d+)\}\r\n$/', $l, $m ) ) {   // Literal: genau n Bytes folgen
                $n = (int) $m[1]; $buf = '';
                while ( strlen( $buf ) < $n ) { $chunk = fread( $this->fp, min( 65536, $n - strlen( $buf ) ) ); if ( $chunk === false || $chunk === '' ) break; $buf .= $chunk; }
                $lits[] = $buf; $lines[] = $l; continue;
            }
            if ( strpos( $l, $t . ' ' ) === 0 ) return [ (bool) preg_match( '/^' . $t . ' OK/i', $l ), $lines, $l, $lits ];
            $lines[] = $l;
        }
    }
}

/**
 * Zerlegt eine E-Mail (RFC 822/MIME) in Kopfdaten, HTML, Text, Anhänge und eingebettete Bilder.
 * Wandelt Zeichensätze nach UTF-8, dekodiert Base64/Quoted-Printable und codierte Kopfzeilen.
 */
class TB_Mime {

    public static function decode_header( $v ) {
        $v = trim( preg_replace( '/\r?\n[ \t]+/', ' ', (string) $v ) );
        if ( strpos( $v, '=?' ) === false ) return self::to_utf8( $v, 'UTF-8' );
        $out = '';
        foreach ( preg_split( '/(=\?[^?]+\?[bBqQ]\?[^?]*\?=)/', $v, -1, PREG_SPLIT_DELIM_CAPTURE ) as $part ) {
            if ( preg_match( '/^=\?([^?]+)\?([bBqQ])\?([^?]*)\?=$/', $part, $m ) ) {
                $raw = strtoupper( $m[2] ) === 'B' ? base64_decode( $m[3] ) : quoted_printable_decode( str_replace( '_', ' ', $m[3] ) );
                $out .= self::to_utf8( $raw, preg_replace( '/\*.*$/', '', $m[1] ) );
            } elseif ( trim( $part ) !== '' || $out === '' ) $out .= $part;   // Leerraum zwischen zwei codierten Wörtern fällt weg
        }
        return trim( $out );
    }

    public static function to_utf8( $s, $charset ) {
        $cs = strtoupper( trim( (string) $charset, " \"'" ) ) ?: 'UTF-8';
        if ( in_array( $cs, [ 'UTF-8', 'UTF8', 'US-ASCII', 'ASCII' ], true ) ) return mb_check_encoding( $s, 'UTF-8' ) ? $s : mb_convert_encoding( $s, 'UTF-8', 'Windows-1252' );
        if ( $cs === 'ISO-8859-1' || $cs === 'LATIN1' ) $cs = 'Windows-1252';   // in der Praxis meist gemeint
        $r = @mb_convert_encoding( $s, 'UTF-8', $cs );
        if ( $r === false || $r === '' ) $r = @iconv( $cs, 'UTF-8//IGNORE', $s );
        return $r !== false && $r !== null ? $r : $s;
    }

    /** Kopf und Rumpf trennen, Kopfzeilen als [ name(klein) => Wert ] (erster Eintrag gewinnt). */
    public static function split( $raw ) {
        $raw = str_replace( "\r\n", "\n", (string) $raw );
        $p = strpos( $raw, "\n\n" );
        $head = $p === false ? $raw : substr( $raw, 0, $p ); $body = $p === false ? '' : substr( $raw, $p + 2 );
        $h = [];
        foreach ( preg_split( '/\n(?![ \t])/', $head ) as $line ) {
            if ( ! strpos( $line, ':' ) ) continue;
            [ $k, $v ] = explode( ':', $line, 2 ); $k = strtolower( trim( $k ) );
            if ( ! isset( $h[ $k ] ) ) $h[ $k ] = trim( preg_replace( '/\n[ \t]+/', ' ', $v ) );
        }
        return [ $h, $body ];
    }

    /** Parameter aus z. B. „text/plain; charset="utf-8"“ (inkl. RFC-2231-Dateinamen). */
    public static function params( $v ) {
        $parts = preg_split( '/;(?=(?:[^"]*"[^"]*")*[^"]*$)/', (string) $v );
        $out = [ '_' => strtolower( trim( array_shift( $parts ) ) ) ];
        foreach ( $parts as $p ) {
            if ( ! strpos( $p, '=' ) ) continue;
            [ $k, $val ] = explode( '=', $p, 2 ); $k = strtolower( trim( $k ) ); $val = trim( $val, " \t\"" );
            if ( substr( $k, -1 ) === '*' || preg_match( '/\*\d+\*?$/', $k ) ) {   // filename*=UTF-8''… oder filename*0*=…
                $base = preg_replace( '/\*.*$/', '', $k );
                if ( preg_match( "/^([^']*)'[^']*'(.*)$/", $val, $m ) ) { $val = self::to_utf8( rawurldecode( $m[2] ), $m[1] ?: 'UTF-8' ); }
                else $val = rawurldecode( $val );
                $out[ $base ] = ( $out[ $base ] ?? '' ) . $val;
            } else $out[ $k ] = self::decode_header( $val );
        }
        return $out;
    }

    public static function decode_body( $body, $enc ) {
        $enc = strtolower( trim( (string) $enc ) );
        if ( $enc === 'base64' ) return base64_decode( preg_replace( '/\s+/', '', $body ) );
        if ( $enc === 'quoted-printable' ) return quoted_printable_decode( $body );
        return $body;
    }

    /**
     * Ganze Nachricht zerlegen. Ergebnis: subject, from_name, from_email, date (Y-m-d H:i:s), message_id, html, text,
     * attachments [ [name, mime, data] ], inline [ cid => [name, mime, data] ].
     */
    public static function parse( $raw ) {
        [ $h, $body ] = self::split( $raw );
        $res = [ 'subject' => self::decode_header( $h['subject'] ?? '' ), 'message_id' => trim( $h['message-id'] ?? '', '<> ' ), 'html' => '', 'text' => '', 'attachments' => [], 'inline' => [] ];
        $from = self::decode_header( $h['from'] ?? '' );
        if ( preg_match( '/^(.*)<([^>]+)>\s*$/', $from, $m ) ) { $res['from_name'] = trim( $m[1], " \"'" ); $res['from_email'] = sanitize_email( $m[2] ); }
        else { $res['from_name'] = ''; $res['from_email'] = sanitize_email( $from ); }
        $ts = strtotime( preg_replace( '/\s*\([^)]*\)\s*$/', '', $h['date'] ?? '' ) );
        $res['date'] = $ts ? get_date_from_gmt( gmdate( 'Y-m-d H:i:s', $ts ) ) : current_time( 'mysql' );
        self::walk( $h, $body, $res, 0 );
        return $res;
    }

    private static function walk( array $h, $body, array &$res, $depth ) {
        if ( $depth > 12 ) return;
        $ct = self::params( $h['content-type'] ?? 'text/plain; charset=us-ascii' );
        $type = $ct['_'] ?: 'text/plain';
        if ( strpos( $type, 'multipart/' ) === 0 && ! empty( $ct['boundary'] ) ) {
            $parts = explode( "\n--" . $ct['boundary'], "\n" . $body );
            array_shift( $parts );   // Vorspann
            foreach ( $parts as $p ) {
                if ( strpos( $p, '--' ) === 0 ) break;   // Ende
                $p = preg_replace( '/^[^\n]*\n/', '', $p, 1 );   // Rest der Trennzeile
                [ $ph, $pb ] = self::split( $p );
                self::walk( $ph, $pb, $res, $depth + 1 );
            }
            return;
        }
        if ( $type === 'message/rfc822' ) {   // weitergeleitete Mail als Anlage: deren Inhalt ebenfalls übernehmen
            $inner = self::decode_body( $body, $h['content-transfer-encoding'] ?? '' );
            [ $ih, $ib ] = self::split( $inner ); self::walk( $ih, $ib, $res, $depth + 1 ); return;
        }
        $data = self::decode_body( $body, $h['content-transfer-encoding'] ?? '' );
        $cd = self::params( $h['content-disposition'] ?? '' );
        $name = $cd['filename'] ?? ( $ct['name'] ?? '' );
        $cid = trim( $h['content-id'] ?? '', '<> ' );
        $is_att = ( $cd['_'] ?? '' ) === 'attachment' || ( $name !== '' && ! in_array( $type, [ 'text/plain', 'text/html' ], true ) );
        if ( ! $is_att && $type === 'text/html' ) { $res['html'] .= self::to_utf8( $data, $ct['charset'] ?? 'UTF-8' ); return; }
        if ( ! $is_att && $type === 'text/plain' ) { $res['text'] .= ( $res['text'] !== '' ? "\n\n" : '' ) . self::to_utf8( $data, $ct['charset'] ?? 'UTF-8' ); return; }
        if ( $name === '' ) $name = 'anhang-' . ( count( $res['attachments'] ) + count( $res['inline'] ) + 1 ) . self::ext_for( $type );
        $item = [ 'name' => $name, 'mime' => $type, 'data' => $data ];
        if ( $cid !== '' && strpos( $type, 'image/' ) === 0 && ( $cd['_'] ?? '' ) !== 'attachment' ) $res['inline'][ $cid ] = $item;
        else $res['attachments'][] = $item;
    }

    private static function ext_for( $mime ) {
        $m = [ 'image/png' => '.png', 'image/jpeg' => '.jpg', 'image/gif' => '.gif', 'application/pdf' => '.pdf', 'text/calendar' => '.ics' ];
        return $m[ $mime ] ?? '.bin';
    }
}
