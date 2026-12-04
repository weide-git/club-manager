<?php
/**
 * TB_Mailer – zentrale Mail-Infrastruktur des Plugins.
 *
 * Trennt zwei Dinge bewusst voneinander:
 *  - Die AUTHENTIFIZIERUNG beim Versand läuft über das echte Postfach
 *    (smtp_username/smtp_password, z.B. website@verein.de).
 *  - Die ANZEIGE für Empfänger (From/Reply-To) kommt aus den separaten
 *    Einstellungen bulk_email_from/bulk_email_reply_to (z.B. mail@…) und
 *    wird von den aufrufenden Stellen (TB_Bulk_Email, TB_Email) ganz normal
 *    über die wp_mail()-Header gesetzt – TB_Mailer mischt sich da nicht ein.
 *
 * Das funktioniert i.d.R. reibungslos, wenn beide Adressen zur selben
 * Domain/demselben Hosting-Postfach-Account gehören (die meisten Mailserver
 * erlauben "Senden als" innerhalb derselben Domain). Bei komplett
 * unterschiedlichen Domains/Anbietern kann es an SPF/DKIM-Prüfungen der
 * Empfänger scheitern – das lässt sich von hier aus nicht erzwingen.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

class TB_Mailer {

    private static $last_phpmailer = null;
    private static $last_error     = null;

    public static function init() {
        add_action( 'phpmailer_init', [ __CLASS__, 'configure_smtp' ] );
        add_action( 'wp_mail_failed', [ __CLASS__, 'capture_error' ] );
    }

    public static function configure_smtp( $phpmailer ) {
        if ( ! TB_Database::get_setting( 'smtp_enabled', false ) ) return;

        $host = TB_Database::get_setting( 'smtp_host', '' );
        $user = TB_Database::get_setting( 'smtp_username', '' );
        if ( ! $host || ! $user ) return; // unvollständig konfiguriert – nicht eingreifen

        $phpmailer->isSMTP();
        $phpmailer->Host       = $host;
        $phpmailer->Port       = (int) TB_Database::get_setting( 'smtp_port', 587 );
        $phpmailer->SMTPAuth   = true;
        $phpmailer->Username   = $user;
        $phpmailer->Password   = (string) TB_Database::get_setting( 'smtp_password', '' );
        $enc = TB_Database::get_setting( 'smtp_encryption', 'tls' );
        $phpmailer->SMTPSecure = $enc === 'none' ? '' : $enc;
        $phpmailer->SMTPAutoTLS = $enc !== 'none';

        // Envelope-Absender (Return-Path) = authentifiziertes Postfach, für
        // SPF-Alignment. Der sichtbare "From"-Header bleibt unangetastet,
        // der wird von der aufrufenden Stelle (z.B. TB_Bulk_Email) separat
        // über die wp_mail()-Header gesetzt (z.B. mail@verein.de).
        $phpmailer->Sender = $user;

        self::$last_phpmailer = $phpmailer;
    }

    public static function capture_error( $wp_error ) {
        self::$last_error = $wp_error;
    }

    public static function get_last_error() {
        return self::$last_error;
    }

    /**
     * Versendet eine E-Mail wie wp_mail(), legt bei Erfolg aber zusätzlich
     * eine Kopie im "Gesendet"-Ordner des Postfachs ab (per IMAP APPEND),
     * falls IMAP konfiguriert und die PHP-imap-Erweiterung verfügbar ist.
     * Gibt wie wp_mail() true/false zurück.
     */
    public static function send_and_archive( $to, $subject, $body, $headers = [], $attachments = [], $archive = true ) {
        self::$last_error = null;
        self::$last_phpmailer = null;

        $sent = wp_mail( $to, $subject, $body, $headers, $attachments );

        if ( $sent && $archive && self::$last_phpmailer && self::imap_available() ) {
            self::append_to_sent_folder( self::$last_phpmailer );
        }

        return $sent;
    }

    public static function imap_available() {
        // Bewusst UNABHÄNGIG von smtp_enabled: Der eigentliche Mailversand
        // kann auch über ein anderes Plugin laufen (z.B. bereits
        // installiertes "WP Mail SMTP"). Die IMAP-Funktionen (Postfach-
        // Ansicht, Ablage im Gesendet-Ordner) sollen trotzdem nutzbar sein,
        // solange IMAP-Zugangsdaten hinterlegt sind – unabhängig davon, wer
        // die Mail tatsächlich verschickt hat.
        return function_exists('imap_open') && TB_Database::get_setting('imap_host', '');
    }

    private static function imap_mailbox_string( $folder = 'INBOX' ) {
        $host = TB_Database::get_setting('imap_host', '');
        $port = TB_Database::get_setting('imap_port', 993);
        $enc  = TB_Database::get_setting('imap_encryption', 'ssl');
        $flags = '/imap';
        if ( $enc === 'ssl' ) $flags .= '/ssl';
        elseif ( $enc === 'tls' ) $flags .= '/tls';
        else $flags .= '/notls';
        // Selbstsignierte/unbekannte Zertifikate bei vielen kleinen Hostern
        // ansonsten würde die Verbindung sonst grundlos abgelehnt.
        $flags .= '/novalidate-cert';
        return '{' . $host . ':' . $port . $flags . '}' . $folder;
    }

    private static function imap_connect( $folder = 'INBOX' ) {
        if ( ! self::imap_available() ) return false;
        // Ohne explizites Timeout kann imap_open() bei einem falschen Host/
        // Port oder einer Firewall/blockierten Verbindung sehr lange (oder
        // unbegrenzt) hängen bleiben, bis der Webserver den PHP-Prozess
        // abbricht – das äußert sich dann als nackter 500-Fehler statt einer
        // sauberen Meldung. Deshalb Verbindungsaufbau auf 10 Sekunden
        // begrenzen, bevor überhaupt verbunden wird.
        if ( function_exists('imap_timeout') ) {
            @imap_timeout( IMAP_OPENTIMEOUT, 10 );
            @imap_timeout( IMAP_READTIMEOUT, 10 );
        }
        $user = TB_Database::get_setting('smtp_username', '');
        $pass = (string) TB_Database::get_setting('smtp_password', '');
        return @imap_open( self::imap_mailbox_string($folder), $user, $pass, 0, 1 );
    }

    private static function append_to_sent_folder( $phpmailer ) {
        $sent_folder = TB_Database::get_setting('imap_sent_folder', 'Sent') ?: 'Sent';
        $conn = self::imap_connect( $sent_folder );
        if ( ! $conn ) return false;

        $raw = method_exists($phpmailer, 'getSentMIMEMessage') ? $phpmailer->getSentMIMEMessage() : '';
        if ( ! $raw ) { imap_close($conn); return false; }

        $ok = @imap_append( $conn, self::imap_mailbox_string($sent_folder), $raw, '\\Seen' );
        imap_close($conn);
        return $ok;
    }
}
