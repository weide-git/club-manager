<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Systemstatus: prüft in verständlicher Form, ob der Club Manager auf dem Server sauber läuft
 * (Server, PHP-Erweiterungen, Hintergrundaufgaben, E-Mail, Datenbank, Foto-Ordner).
 * Nur Administratoren. Alle Prüfungen sind rein lesend (außer der Testmail auf Knopfdruck).
 */
class TB_Status {

    /** Hintergrundaufgaben: Hook => [ Bezeichnung, erwartetes Intervall in Sekunden, größte tolerierte Verspätung ] */
    const CRON = [
        'tb_reminder_cron'       => [ 'Tägliche Erinnerungen und Wartung (Jubiläen, Austritte, Zähler …)', DAY_IN_SECONDS, 36 * HOUR_IN_SECONDS ],
        'tb_booking_hourly_cron' => [ 'Stündliche Prüfung (Buchungs-Erinnerung, Warteliste)', HOUR_IN_SECONDS, 3 * HOUR_IN_SECONDS ],
        'tb_cleanup_cron'        => [ 'Tägliche Bereinigung alter Daten', DAY_IN_SECONDS, 36 * HOUR_IN_SECONDS ],
    ];

    private static $cron_start = [];

    public static function init() {
        foreach ( array_keys( self::CRON ) as $hook ) {
            add_action( $hook, [ __CLASS__, 'record_start' ], 0 );
            add_action( $hook, [ __CLASS__, 'record_run' ], 99 );
        }
        // Zeitmessung langsamer Club-Manager-Seiten (nur wenn ein Administrator sie eingeschaltet hat)
        $cfg = self::slow_cfg();
        if ( $cfg['on'] && is_admin() ) add_action( 'shutdown', [ __CLASS__, 'log_slow_page' ] );
        add_action( 'admin_post_tb_status_slowcfg', [ __CLASS__, 'handle_slowcfg' ] );
    }

    /** Merkt sich den Beginn einer Hintergrundaufgabe (für die Laufzeit-Anzeige). */
    public static function record_start() { self::$cron_start[ current_filter() ] = microtime( true ); }

    /** Merkt sich, wann eine Hintergrundaufgabe zuletzt gelaufen ist (spätestmöglicher Handler der jeweiligen Aufgabe). */
    public static function record_run() {
        $h = current_filter();
        update_option( 'tb_cron_last_' . $h, time(), false );
        if ( isset( self::$cron_start[ $h ] ) ) update_option( 'tb_cron_dur_' . $h, round( microtime( true ) - self::$cron_start[ $h ], 2 ), false );
    }

    /** Einstellung der Zeitmessung (bewusst als WordPress-Option: wird ohne Datenbank-Umweg geladen). */
    public static function slow_cfg() {
        $c = get_option( 'tb_slow_log_cfg', [] );
        return [ 'on' => ! empty( $c['on'] ), 'sec' => max( 1, min( 60, (int) ( $c['sec'] ?? 5 ) ) ) ];
    }

    /** Läuft beim Seitenende: trägt langsame Club-Manager-Seiten (ab Schwellwert) ein, behält die letzten 50. */
    public static function log_slow_page() {
        $page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
        if ( strpos( $page, 'tennis-' ) !== 0 && $page !== 'tennis-booking' ) return;
        $start = $_SERVER['REQUEST_TIME_FLOAT'] ?? null;
        if ( ! $start ) return;
        $cfg = self::slow_cfg(); $dur = microtime( true ) - (float) $start;
        if ( $dur < $cfg['sec'] ) return;
        $log = get_option( 'tb_slow_log', [] ); if ( ! is_array( $log ) ) $log = [];
        array_unshift( $log, [ 't' => time(), 'page' => $page, 'sec' => round( $dur, 1 ), 'db' => function_exists( 'get_num_queries' ) ? (int) get_num_queries() : 0, 'mem' => round( memory_get_peak_usage( true ) / 1048576 ), 'cron' => ( defined( 'DOING_CRON' ) && DOING_CRON ) ? 1 : 0 ] );
        update_option( 'tb_slow_log', array_slice( $log, 0, 50 ), false );
    }

    public static function handle_slowcfg() {
        if ( ! current_user_can( 'administrator' ) ) wp_die( 'Nur für Administratoren.' );
        check_admin_referer( 'tb_status_slowcfg' );
        if ( ! empty( $_POST['clear'] ) ) { delete_option( 'tb_slow_log' ); }
        else update_option( 'tb_slow_log_cfg', [ 'on' => ! empty( $_POST['on'] ) ? 1 : 0, 'sec' => max( 1, min( 60, (int) ( $_POST['sec'] ?? 5 ) ) ) ], true );
        wp_safe_redirect( add_query_arg( [ 'page' => 'tennis-status', 'slow_saved' => 1 ], admin_url( 'admin.php' ) ) ); exit;
    }

    private static function bytes( $v ) {
        $v = trim( (string) $v ); if ( $v === '' ) return 0; if ( $v === '-1' ) return PHP_INT_MAX;
        $n = (float) $v; switch ( strtolower( substr( $v, -1 ) ) ) { case 'g': $n *= 1024; case 'm': $n *= 1024; case 'k': $n *= 1024; }
        return (int) $n;
    }

    /** Größtes hochladbares Einzelfoto in Bytes (kleinerer Wert aus Datei- und Gesamtgrenze des Servers). */
    public static function upload_limit() {
        return min( self::bytes( ini_get( 'upload_max_filesize' ) ), self::bytes( ini_get( 'post_max_size' ) ) );
    }

    private static function c( $group, $label, $status, $detail = '' ) { return [ 'group' => $group, 'label' => $label, 'status' => $status, 'detail' => $detail ]; }

    /** Benötigte Tabellen aus dem Installationscode (bleibt automatisch aktuell, wenn Tabellen dazukommen). */
    /**
     * Prüft von außen, ob die geschützte Ablage wirklich gesperrt ist. Die .htaccess wirkt nur, wenn Apache die Dateien
     * ausliefert; liefert z. B. nginx statische Dateien direkt (bei Plesk häufig), wären Fotos und Dokumente über ihre
     * (zufällige) Adresse abrufbar. Dafür wird eine Testdatei abgelegt und per HTTP abgerufen.
     */
    public static function private_dir_check( $group ) {
        $name = 'tb-access-check.txt'; $token = 'tb-check-' . wp_generate_password( 12, false );
        $path = TB_Media::base_dir() . '/' . $name;
        if ( @file_put_contents( $path, $token ) === false ) return self::c( $group, 'Ablage von außen gesperrt', 'info', 'konnte nicht geprüft werden (Testdatei nicht schreibbar)' );
        $u = wp_upload_dir();
        $res = wp_remote_get( trailingslashit( $u['baseurl'] ) . 'tb-private/' . $name, [ 'timeout' => 8, 'sslverify' => false, 'redirection' => 0 ] );
        @unlink( $path );
        if ( is_wp_error( $res ) ) return self::c( $group, 'Ablage von außen gesperrt', 'info', 'konnte nicht geprüft werden – der Server kann sich selbst nicht aufrufen (' . $res->get_error_message() . ')' );
        $code = (int) wp_remote_retrieve_response_code( $res );
        if ( $code === 200 && strpos( (string) wp_remote_retrieve_body( $res ), $token ) !== false ) {
            return self::c( $group, 'Ablage von außen gesperrt', 'error', 'NEIN – Dateien in wp-content/uploads/tb-private sind direkt abrufbar (die .htaccess wird nicht beachtet, z. B. weil nginx die Dateien ausliefert). Die Dateinamen sind zufällig, trotzdem sollte der Ordner gesperrt werden: beim Hoster bzw. in Plesk unter „Apache & nginx“ eine nginx-Regel „location ^~ /wp-content/uploads/tb-private/ { deny all; }“ ergänzen oder „Statische Dateien direkt durch nginx bereitstellen“ für diesen Ordner abschalten.' );
        }
        return self::c( $group, 'Ablage von außen gesperrt', 'ok', 'ja (direkter Abruf wird abgewiesen, HTTP ' . $code . ')' );
    }

    public static function expected_tables() {
        $src = @file_get_contents( TB_PLUGIN_DIR . 'includes/class-tb-database.php' );
        if ( ! $src ) return [];
        preg_match_all( '/CREATE TABLE IF NOT EXISTS \{\$wpdb->prefix\}(tb_[a-z_]+)/', $src, $m );
        return array_values( array_unique( $m[1] ) );
    }

    public static function checks() {
        global $wpdb;
        $out = [];
        $S = 'Server und Plugin';

        $out[] = self::c( $S, 'PHP-Version', version_compare( PHP_VERSION, '8.0', '>=' ) ? 'ok' : 'error', PHP_VERSION . ( version_compare( PHP_VERSION, '8.0', '>=' ) ? '' : ' – benötigt wird mindestens 8.0' ) );
        $out[] = self::c( $S, 'WordPress', 'ok', get_bloginfo( 'version' ) );
        $dbv = get_option( 'tb_db_version' );
        $out[] = self::c( $S, 'Plugin-Version', $dbv === TB_VERSION ? 'ok' : 'warn', 'Version ' . TB_VERSION . ( $dbv === TB_VERSION ? ', Datenbank auf aktuellem Stand' : ' – Datenbank noch auf ' . ( $dbv ?: '?' ) . ' (Seite einmal neu laden bzw. Plugin deaktivieren und aktivieren)' ) );
        $mem = self::bytes( ini_get( 'memory_limit' ) );
        $out[] = self::c( $S, 'Arbeitsspeicher (PHP)', $mem >= 128 * 1048576 ? 'ok' : 'warn', ini_get( 'memory_limit' ) . ( $mem >= 128 * 1048576 ? '' : ' – empfohlen sind mindestens 128M' ) );
        $tz = wp_timezone_string();
        $out[] = self::c( $S, 'Zeitzone der Webseite', in_array( $tz, [ 'UTC', '+00:00' ], true ) ? 'warn' : 'ok', $tz . ' – aktuelle Zeit: ' . current_time( 'd.m.Y H:i' ) . ( in_array( $tz, [ 'UTC', '+00:00' ], true ) ? ' (Zeitzone unter Einstellungen → Allgemein auf „Berlin“ stellen, sonst laufen Erinnerungen zur falschen Uhrzeit)' : '' ) );
        $out[] = self::c( $S, 'Verschlüsselte Verbindung (HTTPS)', is_ssl() || strpos( home_url(), 'https://' ) === 0 ? 'ok' : 'warn', is_ssl() ? 'aktiv' : 'Die Seite wird nicht über HTTPS aufgerufen – für Anmeldung und Zahlungen dringend empfohlen' );

        $E = 'PHP-Erweiterungen';
        foreach ( [
            [ 'openssl',  'error', 'Verschlüsselung der Bankdaten – ohne sie arbeitet das Plugin nicht sicher' ],
            [ 'json',     'error', 'Datenaustausch' ],
            [ 'mbstring', 'warn',  'korrekte Behandlung von Umlauten' ],
            [ 'gd',       'warn',  'Symbole/Bilder und Bildverkleinerung' ],
            [ 'zip',      'warn',  'Excel-Import und Foto-Download als ZIP' ],
            [ 'curl',     'warn',  'Zahlungsanbieter (Stripe, PayPal) und Captcha' ],
        ] as [ $ext, $level, $why ] ) {
            $out[] = self::c( $E, $ext, extension_loaded( $ext ) ? 'ok' : $level, extension_loaded( $ext ) ? 'vorhanden' : 'fehlt – wird gebraucht für: ' . $why );
        }

        $C = 'Hintergrundaufgaben (Cron)';
        $off = defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON;
        $out[] = self::c( $C, 'WordPress-Cron', 'info', $off ? 'deaktiviert – ein Server-Cron muss wp-cron.php regelmäßig aufrufen' : 'aktiv (läuft bei Seitenaufrufen; bei wenig Besuchern empfiehlt sich ein echter Server-Cron)' );
        foreach ( self::CRON as $hook => [ $label, $interval, $max_age ] ) {
            $next = wp_next_scheduled( $hook ); $last = (int) get_option( 'tb_cron_last_' . $hook, 0 ); $dur = get_option( 'tb_cron_dur_' . $hook, '' );
            $when = ( $next ? 'nächster Lauf ' . date_i18n( 'd.m. H:i', $next ) : 'nicht eingeplant' ) . '; ' . ( $last ? 'zuletzt gelaufen ' . date_i18n( 'd.m.Y H:i', $last ) . ' (vor ' . human_time_diff( $last ) . ')' . ( $dur !== '' ? ', Dauer ' . str_replace( '.', ',', (string) $dur ) . ' s' : '' ) : 'noch kein Lauf aufgezeichnet' );
            $late = $next && $next < time() - 2 * HOUR_IN_SECONDS;
            if ( ! $next )                                $st = 'error';
            elseif ( $last && time() - $last > $max_age ) $st = 'warn';
            elseif ( $late )                              $st = 'warn';
            elseif ( ! $last )                            $st = 'info';
            else                                          $st = 'ok';
            $out[] = self::c( $C, $label, $st, $when . ( $st === 'error' ? ' – bitte Plugin deaktivieren und wieder aktivieren' : ( $st === 'warn' ? ' – der Lauf ist überfällig, der Cron läuft nicht zuverlässig' : '' ) ) );
        }

        $M = 'E-Mail';
        // Bekannte SMTP-Plugins und der eigene SMTP-Zugang des Club Managers
        $plugins = array_keys( array_filter( [
            'WP Mail SMTP' => defined( 'WPMS_PLUGIN_VER' ) || class_exists( 'WPMailSMTP\Core' ) || function_exists( 'wp_mail_smtp' ),
            'FluentSMTP'   => defined( 'FLUENTMAIL' ) || defined( 'FLUENTMAIL_PLUGIN_VERSION' ) || class_exists( 'FluentMail\App\Services\Mailer\Manager' ),
            'Post SMTP'    => defined( 'POST_SMTP_VER' ) || class_exists( 'PostmanWpMail' ),
            'Easy WP SMTP' => defined( 'EASY_WP_SMTP_PLUGIN_VERSION' ) || class_exists( 'EasyWPSMTP' ),
        ] ) );
        $own = (bool) TB_Database::get_setting( 'smtp_enabled', false ) && TB_Database::get_setting( 'smtp_host', '' ) !== '';
        if ( count( $plugins ) > 1 ) $out[] = self::c( $M, 'Mailversand über SMTP', 'warn', 'Mehrere SMTP-Plugins aktiv (' . implode( ', ', $plugins ) . ') – nur eines verwenden, die anderen deaktivieren.' );
        elseif ( $plugins ) $out[] = self::c( $M, 'Mailversand über SMTP', $own ? 'warn' : 'ok', $plugins[0] . ' aktiv' . ( $own ? ' – zusätzlich ist der SMTP-Zugang des Club Managers eingeschaltet (Einstellungen → E-Mail). Nur eines von beiden verwenden.' : '' ) );
        elseif ( $own ) $out[] = self::c( $M, 'Mailversand über SMTP', 'ok', 'SMTP-Zugang des Club Managers (' . TB_Database::get_setting( 'smtp_host', '' ) . ')' );
        else $out[] = self::c( $M, 'Mailversand über SMTP', 'info', 'Kein SMTP-Plugin erkannt – Mails gehen über den Standardversand des Servers (landen leichter im Spam). Mit dem Knopf „Testmail senden“ kannst du den Versand prüfen.' );

        $D = 'Datenbank und Dateien';
        $have = $wpdb->get_col( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $wpdb->prefix . 'tb_' ) . '%' ) );
        $missing = array_values( array_filter( self::expected_tables(), fn( $t ) => ! in_array( $wpdb->prefix . $t, $have, true ) ) );
        $out[] = self::c( $D, 'Datenbank-Tabellen', $missing ? 'error' : 'ok', $missing ? 'Es fehlen: ' . implode( ', ', $missing ) . ' (Plugin deaktivieren und wieder aktivieren)' : count( $have ) . ' Tabellen vorhanden' );
        $media_ok = TB_Media::ensure_dir();
        $out[] = self::c( $D, 'Ordner für Fotos und Dokumente', $media_ok ? 'ok' : 'warn', $media_ok ? 'beschreibbar' : 'nicht beschreibbar (' . TB_Media::base_dir() . ') – Foto- und Dokument-Funktionen ohne Wirkung' );
        if ( $media_ok ) $out[] = self::private_dir_check( $D );

        $up_file = self::bytes( ini_get( 'upload_max_filesize' ) ); $up_post = self::bytes( ini_get( 'post_max_size' ) ); $up_n = (int) ini_get( 'max_file_uploads' );
        $up_ok = min( $up_file, $up_post ) >= 8 * 1048576 && $up_n >= 10;
        $out[] = self::c( $D, 'Foto-Upload (Server-Grenzen)', $up_ok ? 'ok' : 'warn', 'Datei max. ' . ini_get( 'upload_max_filesize' ) . ', Upload gesamt max. ' . ini_get( 'post_max_size' ) . ', höchstens ' . $up_n . ' Dateien je Upload' . ( $up_ok ? '' : ' – für mehrere Handyfotos auf einmal empfohlen: mindestens 8M und 10 Dateien' ) );

        $O = 'Optionale Funktionen (Überblick)';
        foreach ( [
            'Mitgliederbereich'        => TB_Portal::active(),
            'Buchungs-Erinnerung'      => TB_Booking_Reminder::enabled(),
            'Warteliste'               => TB_Waitlist::enabled(),
            'Geburtstagsgruß'          => TB_Reminders::greeting_settings()['enabled'],
            'Zählerstände (Modul)'     => TB_Modules::enabled( 'meters' ),
            'KI-Auslesung der Zählerstände' => TB_Meter_Reader::enabled(),
            'Mängelmeldung (Modul)'    => TB_Defects::active(),
            'Mängel: öffentliches Formular (QR-Code)' => TB_Defects::public_enabled(),
            'Mängel: Meldung im Mitgliederbereich' => TB_Defects::portal_enabled(),
            'Inventarliste (Modul)'    => TB_Inventory::active(),
            'Inventar: Prüf-Erinnerung' => TB_Inventory::active() && TB_Inventory::reminder_enabled(),
            'Vorstandsbericht per E-Mail' => TB_Board_Report::mail_enabled(),
            'Protokolle (Modul)'       => TB_Minutes::active(),
            'Protokolle im Mitgliederbereich' => TB_Minutes::portal_enabled(),
            'Vereinsdokumente (Modul)' => TB_Documents::active(),
            'Posteingang für Rundmails' => TB_Inbox::enabled(),
            'Captcha bei der Anmeldung' => TB_Login_Security::captcha_on(),
            'Fehlversuch-Bremse bei der Anmeldung' => TB_Login_Security::limit_on(),
            'Zwei-Faktor-Anmeldung' => TB_Login_Security::twofa_on(),
            'Vereinsdokumente im Mitgliederbereich' => TB_Documents::portal_enabled(),
            'Automatische Datenschutz-Bereinigung' => TB_Privacy::retention_enabled(),
        ] as $label => $on ) $out[] = self::c( $O, $label, 'info', $on ? 'eingeschaltet' . ( $label === 'KI-Auslesung der Zählerstände' ? ' (' . TB_Meter_Reader::provider_label() . ')' : '' ) : 'ausgeschaltet' );
        if ( TB_Defects::public_enabled() ) {
            $out[] = self::c( $O, 'Mängel-Formular: Spamschutz', TB_Captcha::is_enabled() ? 'ok' : 'warn', TB_Captcha::is_enabled() ? 'Captcha aktiv' : 'Kein Captcha eingerichtet – das öffentliche Formular ist nur über Honeypot, Zeitsperre und Begrenzung je IP geschützt. Captcha unter Einstellungen einrichten.' );
            $out[] = self::c( $O, 'Mängel-Formular: Seite', TB_Defects::page_url() !== '' ? 'ok' : 'warn', TB_Defects::page_url() !== '' ? TB_Defects::page_url() : 'Adresse der Seite mit [club_defects] fehlt (Mängel → Einstellungen) – ohne sie gibt es keine QR-Codes.' );
        }

        // Online-Zahlung
        if ( TB_Modules::enabled( 'payment' ) ) {
            $P = 'Online-Zahlung';
            $on = TB_Payments::enabled_providers();
            $any = false;
            foreach ( TB_Payments::PROVIDERS as $k => $pv ) {
                $k_on = TB_Modules::enabled( 'pay_' . $k ); $conf = class_exists( $pv[0] ) && $pv[0]::configured();
                if ( ! $k_on && ! $conf ) continue;   // weder eingeschaltet noch eingerichtet: nicht erwähnen
                $any = $any || in_array( $k, $on, true );
                if ( $k_on && ! $conf ) { $out[] = self::c( $P, $pv[1], 'warn', 'eingeschaltet, aber Zugangsdaten fehlen – Kunden sehen diese Zahlungsart nicht' ); continue; }
                if ( ! $k_on ) { $out[] = self::c( $P, $pv[1], 'info', 'Zugangsdaten vorhanden, aber ausgeschaltet (Verwaltung → Module)' ); continue; }
                $test = ( $k === 'paypal' ) ? TB_PayPal::sandbox() : $pv[0]::test_mode();
                $note = [];
                if ( $test ) $note[] = 'TESTMODUS – es werden keine echten Zahlungen eingezogen';
                if ( $k === 'stripe' && trim( (string) TB_Database::get_setting( 'stripe_webhook_secret', '' ) ) === '' ) $note[] = 'Webhook Secret fehlt – Meldungen von Stripe können nicht auf Echtheit geprüft werden (die Zahlung wird trotzdem bei Stripe abgefragt)';
                $out[] = self::c( $P, $pv[1], $note ? 'warn' : 'ok', 'wird angeboten' . ( $note ? ' – ' . implode( '; ', $note ) : '' ) );
            }
            if ( ! $any ) $out[] = self::c( $P, 'Zahlungsart', 'warn', 'Online-Zahlung ist verlangt, aber keine Zahlungsart ist eingeschaltet und eingerichtet – Buchungen werden ohne Zahlung bestätigt' );
            $out[] = self::c( $P, 'Haltezeit', 'info', TB_Payments::hold_minutes() . ' Minuten, danach wird ein nicht bezahlter Platz freigegeben' );
            $out[] = self::c( $P, 'Webhook-Adressen', 'info', 'Stripe / PayPal: ' . implode( ' · ', array_map( fn( $k ) => TB_Payments::webhook_url( $k ), [ 'stripe', 'paypal' ] ) ) );
        }

        return $out;
    }

    /** Gesamtbewertung: error > warn > ok. */
    public static function overall( array $checks ) {
        $st = array_column( $checks, 'status' );
        return in_array( 'error', $st, true ) ? 'error' : ( in_array( 'warn', $st, true ) ? 'warn' : 'ok' );
    }

    public static function send_test_mail( $to ) {
        return wp_mail( $to, 'Testmail – ' . get_bloginfo( 'name' ), "Diese Testmail bestätigt, dass der E-Mail-Versand des Club Managers funktioniert.\n\nGesendet am " . current_time( 'd.m.Y H:i' ) . " Uhr.\n" );
    }
}
