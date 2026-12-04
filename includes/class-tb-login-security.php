<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * TOTP (RFC 6238) – sechsstellige Codes aus Authenticator-Apps (Google Authenticator, Microsoft Authenticator,
 * Aegis, 2FAS …). Reines PHP, keine Zusatzbibliothek.
 */
class TB_TOTP {

    const ALPHA = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public static function new_secret() {
        $b = random_bytes( 20 ); $bits = ''; $out = '';
        foreach ( str_split( $b ) as $c ) $bits .= str_pad( decbin( ord( $c ) ), 8, '0', STR_PAD_LEFT );
        foreach ( str_split( $bits, 5 ) as $chunk ) $out .= self::ALPHA[ bindec( str_pad( $chunk, 5, '0' ) ) ];
        return $out;
    }

    public static function base32_decode( $s ) {
        $s = strtoupper( preg_replace( '/[^A-Za-z2-7]/', '', (string) $s ) ); $bits = ''; $out = '';
        foreach ( str_split( $s ) as $c ) $bits .= str_pad( decbin( strpos( self::ALPHA, $c ) ), 5, '0', STR_PAD_LEFT );
        foreach ( str_split( $bits, 8 ) as $byte ) if ( strlen( $byte ) === 8 ) $out .= chr( bindec( $byte ) );
        return $out;
    }

    public static function code( $secret, $step ) {
        $h = hash_hmac( 'sha1', pack( 'N*', 0, $step ), self::base32_decode( $secret ), true );
        $o = ord( $h[19] ) & 0x0f;
        $n = ( ( ord( $h[ $o ] ) & 0x7f ) << 24 ) | ( ord( $h[ $o + 1 ] ) << 16 ) | ( ord( $h[ $o + 2 ] ) << 8 ) | ord( $h[ $o + 3 ] );
        return str_pad( (string) ( $n % 1000000 ), 6, '0', STR_PAD_LEFT );
    }

    /** Prüft einen Code (±1 Zeitschritt = 30 s Toleranz). Gibt den benutzten Zeitschritt oder false zurück; bereits benutzte Schritte gelten nicht erneut. */
    public static function verify( $secret, $code, $last_step = 0, $time = null ) {
        $code = preg_replace( '/\D/', '', (string) $code );
        if ( strlen( $code ) !== 6 || ! $secret ) return false;
        $now = intdiv( $time ?? time(), 30 );
        for ( $i = -1; $i <= 1; $i++ ) {
            $st = $now + $i;
            if ( $st <= (int) $last_step ) continue;
            if ( hash_equals( self::code( $secret, $st ), $code ) ) return $st;
        }
        return false;
    }

    public static function uri( $secret, $account, $issuer ) {
        return 'otpauth://totp/' . rawurlencode( $issuer . ':' . $account ) . '?secret=' . $secret . '&issuer=' . rawurlencode( $issuer ) . '&digits=6&period=30';
    }
}

/**
 * Anmelde-Sicherheit für die ganze Webseite (wp-login.php und alle Formulare, die dorthin senden).
 * Alles standardmäßig AUS, unter Verwaltung → Anmeldung & Sicherheit:
 * - Captcha bei der Anmeldung (hCaptcha/reCAPTCHA aus den Einstellungen)
 * - Bremse für Fehlversuche (je IP)
 * - Dauer für „Angemeldet bleiben“ (Standard 14 Tage = WordPress-Standard)
 * - Zwei-Faktor: aus / freiwillig / Pflicht für Administratoren / Pflicht für Administratoren und Helfer;
 *   Verfahren App (TOTP) und/oder Code per E-Mail, dazu Notfallcodes.
 * Ist bereits ein anderes Plugin für Zwei-Faktor bzw. Captcha aktiv, schaltet sich der jeweilige Teil nicht zu.
 * Notfall: define( 'TB_DISABLE_2FA', true ); in der wp-config.php setzt die Zwei-Faktor-Abfrage aus.
 */
class TB_Login_Security {

    const MODES = [ 'off' => 'aus', 'optional' => 'freiwillig – jeder kann sie im Profil einschalten', 'admins' => 'Pflicht für Administratoren', 'staff' => 'Pflicht für Administratoren und Helfer' ];
    private static $app_password = false;

    public static function init() {
        add_action( 'login_enqueue_scripts', [ __CLASS__, 'enqueue' ] );
        add_action( 'login_form', [ __CLASS__, 'login_form_captcha' ] );
        add_filter( 'authenticate', [ __CLASS__, 'authenticate' ], 30, 3 );
        add_action( 'application_password_did_authenticate', function () { self::$app_password = true; } );
        add_action( 'wp_login_failed', [ __CLASS__, 'login_failed' ] );
        add_action( 'login_form_tb_2fa', [ __CLASS__, 'second_step' ] );
        add_filter( 'auth_cookie_expiration', [ __CLASS__, 'cookie_expiration' ], 20, 3 );
        add_action( 'show_user_profile', [ __CLASS__, 'profile_section' ] );
        add_action( 'edit_user_profile', [ __CLASS__, 'profile_section' ] );
        add_action( 'personal_options_update', [ __CLASS__, 'profile_save' ] );
        add_action( 'edit_user_profile_update', [ __CLASS__, 'profile_save' ] );
    }

    // ── Einstellungen ─────────────────────────────────────────────────

    public static function captcha_on()  { return TB_Database::get_setting( 'login_captcha', '0' ) === '1' && TB_Captcha::is_enabled() && ! self::other_captcha(); }
    public static function limit_on()    { return TB_Database::get_setting( 'login_limit', '0' ) === '1'; }
    public static function limit_tries() { return max( 3, min( 20, (int) TB_Database::get_setting( 'login_limit_attempts', 5 ) ) ); }
    public static function limit_mins()  { return max( 5, min( 1440, (int) TB_Database::get_setting( 'login_limit_minutes', 15 ) ) ); }
    public static function remember_days() { return max( 1, min( 365, (int) TB_Database::get_setting( 'login_remember_days', 14 ) ) ); }
    public static function mode()        { $m = (string) TB_Database::get_setting( 'twofa_mode', 'off' ); return isset( self::MODES[ $m ] ) ? $m : 'off'; }
    public static function allow_app()   { return TB_Database::get_setting( 'twofa_allow_app', '1' ) === '1'; }
    public static function allow_email() { return TB_Database::get_setting( 'twofa_allow_email', '1' ) === '1'; }
    public static function twofa_on()    { return self::mode() !== 'off' && ! self::other_2fa() && ! ( defined( 'TB_DISABLE_2FA' ) && TB_DISABLE_2FA ); }

    /** Anderes Zwei-Faktor-Plugin aktiv? Dann nicht doppelt abfragen. Gibt den Namen oder ''. */
    public static function other_2fa() {
        foreach ( [ 'Two Factor' => class_exists( 'Two_Factor_Core' ), 'Wordfence Login Security' => defined( 'WORDFENCE_LS_VERSION' ), 'WP 2FA' => class_exists( 'WP2FA\\WP2FA' ) || defined( 'WP_2FA_VERSION' ),
                    'Solid Security' => class_exists( 'ITSEC_Core' ), 'miniOrange 2FA' => defined( 'MO2F_VERSION' ) ] as $n => $on ) if ( $on ) return $n;
        return '';
    }

    /** Anderes Captcha-Plugin für die Anmeldung aktiv? */
    public static function other_captcha() {
        foreach ( [ 'hCaptcha for WP' => defined( 'HCAPTCHA_VERSION' ), 'Advanced noCaptcha' => defined( 'ANR_PLUGIN_VERSION' ), 'CAPTCHA 4WP' => defined( 'C4WP_PLUGIN_VERSION' ), 'Solid Security' => class_exists( 'ITSEC_Core' ) ] as $n => $on ) if ( $on ) return $n;
        return '';
    }

    /** Muss dieser Benutzer den zweiten Faktor nutzen? */
    public static function required_for( $user ) {
        $m = self::mode();
        if ( $m === 'admins' ) return user_can( $user, 'administrator' );
        if ( $m === 'staff' )  return user_can( $user, 'administrator' ) || in_array( 'tb_helper', (array) $user->roles, true );
        return false;
    }

    public static function method( $uid ) { $m = (string) get_user_meta( $uid, 'tb_2fa_method', true ); return in_array( $m, [ 'app', 'email' ], true ) ? $m : ''; }
    public static function secret( $uid ) { $s = (string) get_user_meta( $uid, 'tb_2fa_secret', true ); return $s !== '' && TB_Security::is_encrypted( $s ) ? TB_Security::decrypt( $s ) : $s; }

    /** Wird beim Anmelden ein zweiter Faktor abgefragt? (eingerichtet oder Pflicht) */
    public static function needs_second_step( $user ) {
        if ( ! self::twofa_on() ) return false;
        $m = self::method( $user->ID );
        if ( $m === 'app' && self::allow_app() ) return true;
        if ( $m === 'email' && self::allow_email() ) return true;
        return self::required_for( $user );
    }

    // ── Anmeldeformular ───────────────────────────────────────────────

    public static function enqueue() {
        if ( ! self::captcha_on() ) return;
        wp_enqueue_script( 'tb-login-captcha', TB_Captcha::provider() === 'hcaptcha' ? 'https://js.hcaptcha.com/1/api.js' : 'https://www.google.com/recaptcha/api.js', [], null, true );
    }

    public static function login_form_captcha() {
        if ( self::captcha_on() ) echo '<div style="margin:0 0 16px">' . TB_Captcha::render() . '</div>';
    }

    /** Nur echte Anmeldungen über ein Formular prüfen (nicht XML-RPC, REST, App-Passwörter, WP-CLI). */
    private static function interactive() {
        return isset( $_POST['log'] ) && ! ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) && ! ( defined( 'REST_REQUEST' ) && REST_REQUEST ) && ! self::$app_password && ! ( defined( 'WP_CLI' ) && WP_CLI );
    }

    public static function authenticate( $user, $username, $password ) {
        if ( self::$app_password ) return $user;   // App-Passwörter (z. B. Home Assistant) bewusst ohne zweiten Faktor
        // Fehlversuch-Bremse – vor allem anderen
        if ( self::limit_on() && ( $username !== '' || isset( $_POST['log'] ) ) && TB_Security::is_rate_limited( 'login', self::limit_tries(), self::limit_mins() * 60 ) ) {
            return new WP_Error( 'tb_locked', sprintf( __( 'Zu viele Fehlversuche. Bitte in %d Minuten erneut versuchen.', 'club-manager' ), self::limit_mins() ) );
        }
        if ( ! ( $user instanceof WP_User ) ) return $user;
        // XML-RPC: Benutzer mit zweitem Faktor dort nicht anmelden lassen (sonst Umgehung)
        if ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST && self::needs_second_step( $user ) ) return new WP_Error( 'tb_2fa_xmlrpc', __( 'Für dieses Konto ist die Zwei-Faktor-Anmeldung aktiv.', 'club-manager' ) );
        if ( ! self::interactive() ) return $user;
        if ( self::captcha_on() ) {
            $ok = TB_Captcha::verify( $_POST[ TB_Captcha::response_field_name() ] ?? '' );
            if ( is_wp_error( $ok ) ) return $ok;
        }
        if ( ! self::needs_second_step( $user ) ) return $user;
        // Zweiter Schritt: Anmeldung hier anhalten, Zwischenstand merken, zur Code-Abfrage weiterleiten
        $token = bin2hex( random_bytes( 24 ) );
        set_transient( 'tb_2fa_' . hash( 'sha256', $token ), [ 'uid' => $user->ID, 'remember' => ! empty( $_POST['rememberme'] ), 'redirect' => (string) wp_unslash( $_REQUEST['redirect_to'] ?? '' ), 'tries' => 0, 'email_hash' => '', 'email_sent' => 0, 'setup_secret' => '' ], 10 * MINUTE_IN_SECONDS );
        wp_safe_redirect( add_query_arg( [ 'action' => 'tb_2fa', 't' => $token ], wp_login_url() ) );
        exit;
    }

    public static function login_failed( $username ) {
        if ( self::limit_on() ) TB_Security::increment_rate_limit( 'login', self::limit_mins() * 60 );
    }

    public static function cookie_expiration( $length, $user_id, $remember ) {
        return $remember ? self::remember_days() * DAY_IN_SECONDS : $length;
    }

    // ── Zweiter Schritt (wp-login.php?action=tb_2fa) ──────────────────

    private static function pending( $token ) { $k = 'tb_2fa_' . hash( 'sha256', (string) $token ); $p = get_transient( $k ); return [ $k, is_array( $p ) ? $p : null ]; }

    private static function send_email_code( $user, array &$p ) {
        $code = (string) random_int( 100000, 999999 );
        $p['email_hash'] = wp_hash_password( $code ); $p['email_sent'] = time();
        $body = '<p>Hallo ' . esc_html( $user->display_name ) . ',</p><p>dein Anmeldecode für ' . esc_html( get_bloginfo( 'name' ) ) . ':</p><p style="font-size:26px;font-weight:bold;letter-spacing:4px">' . $code . '</p><p>Er gilt 10 Minuten. Falls du dich nicht gerade anmeldest, ändere bitte dein Passwort.</p>';
        return TB_Mailer::send_and_archive( $user->user_email, 'Anmeldecode: ' . $code . ' – ' . get_bloginfo( 'name' ), $body, [], [], false );
    }

    public static function second_step() {
        $token = sanitize_text_field( wp_unslash( $_REQUEST['t'] ?? '' ) );
        [ $key, $p ] = self::pending( $token );
        if ( ! $p || ! ( $user = get_userdata( (int) $p['uid'] ) ) ) { wp_safe_redirect( add_query_arg( 'tb2fa', 'expired', wp_login_url() ) ); exit; }
        $method = self::method( $user->ID );
        if ( $method === 'app' && ! self::allow_app() ) $method = '';
        if ( $method === 'email' && ! self::allow_email() ) $method = '';
        $use = sanitize_key( $_REQUEST['use'] ?? '' );   // email | backup | setup
        if ( ! $method ) $method = self::allow_email() ? 'email' : 'setup';   // Pflicht, aber noch nichts eingerichtet
        if ( $use === 'email' && self::allow_email() ) $method = 'email';
        if ( $use === 'backup' ) $method = 'backup';
        if ( $method === 'setup' && ! $p['setup_secret'] ) { $p['setup_secret'] = self::new_secret_plain(); set_transient( $key, $p, 10 * MINUTE_IN_SECONDS ); }
        $err = '';
        if ( $method === 'email' && ( ! $p['email_sent'] || ( ! empty( $_GET['resend'] ) && time() - $p['email_sent'] > 60 ) ) ) {
            if ( ! self::send_email_code( $user, $p ) ) $err = __( 'Die E-Mail mit dem Code konnte nicht gesendet werden.', 'club-manager' );
            set_transient( $key, $p, 10 * MINUTE_IN_SECONDS );
        }
        if ( $_SERVER['REQUEST_METHOD'] === 'POST' ) {
            check_admin_referer( 'tb_2fa_' . $token );
            $code = trim( (string) wp_unslash( $_POST['code'] ?? '' ) ); $ok = false;
            if ( $method === 'app' ) {
                $st = TB_TOTP::verify( self::secret( $user->ID ), $code, (int) get_user_meta( $user->ID, 'tb_2fa_last_step', true ) );
                if ( $st !== false ) { update_user_meta( $user->ID, 'tb_2fa_last_step', $st ); $ok = true; }
            } elseif ( $method === 'setup' ) {
                $st = TB_TOTP::verify( $p['setup_secret'], $code );
                if ( $st !== false ) { self::save_app( $user->ID, $p['setup_secret'], $st ); $ok = true; }
            } elseif ( $method === 'email' ) {
                $ok = $p['email_hash'] && time() - $p['email_sent'] < 600 && wp_check_password( preg_replace( '/\D/', '', $code ), $p['email_hash'] );
            } elseif ( $method === 'backup' ) {
                $ok = self::use_backup_code( $user->ID, $code );
            }
            if ( $ok ) {
                delete_transient( $key );
                if ( self::limit_on() ) TB_Security::reset_rate_limit( 'login' );
                wp_set_auth_cookie( $user->ID, ! empty( $p['remember'] ) );
                do_action( 'wp_login', $user->user_login, $user );
                TB_Audit::log( 'update', 'login', $user->ID, $user->display_name, [ 'Anmeldung' => 'mit zweitem Faktor (' . [ 'app' => 'App', 'setup' => 'App neu eingerichtet', 'email' => 'E-Mail-Code', 'backup' => 'Notfallcode' ][ $method ] . ')' ] );
                $to = $p['redirect'] !== '' ? $p['redirect'] : ( user_can( $user, 'read' ) && ( user_can( $user, 'administrator' ) || in_array( 'tb_helper', (array) $user->roles, true ) ) ? admin_url() : home_url( '/' ) );
                wp_safe_redirect( wp_validate_redirect( $to, admin_url() ) ); exit;
            }
            $p['tries']++;
            if ( self::limit_on() ) TB_Security::increment_rate_limit( 'login', self::limit_mins() * 60 );
            if ( $p['tries'] >= 5 ) { delete_transient( $key ); wp_safe_redirect( add_query_arg( 'tb2fa', 'toomany', wp_login_url() ) ); exit; }
            set_transient( $key, $p, 10 * MINUTE_IN_SECONDS );
            $err = __( 'Der Code stimmt nicht. Bitte erneut versuchen.', 'club-manager' );
        }
        self::render_step( $user, $token, $method, $p, $err );
        exit;
    }

    private static function new_secret_plain() { return TB_TOTP::new_secret(); }

    private static function render_step( $user, $token, $method, $p, $err ) {
        $msg = $err ? new WP_Error( 'tb_2fa', $err ) : null;
        login_header( __( 'Anmeldung bestätigen', 'club-manager' ), '', $msg );
        $base = add_query_arg( [ 'action' => 'tb_2fa', 't' => $token ], wp_login_url() );
        echo '<form name="tb2fa" method="post" action="' . esc_url( $base . ( $method === 'backup' ? '&use=backup' : ( $method === 'email' ? '&use=email' : '' ) ) ) . '">';
        wp_nonce_field( 'tb_2fa_' . $token );
        if ( $method === 'app' ) echo '<p>' . esc_html__( 'Bitte den sechsstelligen Code aus deiner Authenticator-App eingeben.', 'club-manager' ) . '</p>';
        elseif ( $method === 'email' ) echo '<p>' . sprintf( esc_html__( 'Wir haben dir einen sechsstelligen Code an %s geschickt.', 'club-manager' ), '<strong>' . esc_html( self::mask_email( $user->user_email ) ) . '</strong>' ) . '</p>';
        elseif ( $method === 'backup' ) echo '<p>' . esc_html__( 'Bitte einen deiner Notfallcodes eingeben. Jeder Code gilt nur einmal.', 'club-manager' ) . '</p>';
        else {
            $uri = TB_TOTP::uri( $p['setup_secret'], $user->user_login, get_bloginfo( 'name' ) );
            echo '<p>' . esc_html__( 'Für dein Konto ist die Zwei-Faktor-Anmeldung Pflicht. Bitte jetzt einrichten: QR-Code mit einer Authenticator-App scannen (z. B. Google oder Microsoft Authenticator) und den angezeigten Code eingeben.', 'club-manager' ) . '</p>';
            echo '<div id="tb2fa-qr" style="display:flex;justify-content:center;margin:12px 0" data-uri="' . esc_attr( $uri ) . '"></div><p style="font-size:12px;word-break:break-all">' . esc_html__( 'Oder den Schlüssel von Hand eingeben:', 'club-manager' ) . ' <code>' . esc_html( trim( chunk_split( $p['setup_secret'], 4, ' ' ) ) ) . '</code></p>';
            echo '<script src="' . esc_url( TB_PLUGIN_URL . 'assets/vendor/qrcodejs/qrcode.min.js' ) . '"></script><script>(function(){var e=document.getElementById("tb2fa-qr");if(window.QRCode)new QRCode(e,{text:e.dataset.uri,width:180,height:180});})();</script>';
        }
        echo '<p><label for="tb2fa-code">' . esc_html__( 'Code', 'club-manager' ) . '</label><input type="text" name="code" id="tb2fa-code" class="input" inputmode="' . ( $method === 'backup' ? 'text' : 'numeric' ) . '" autocomplete="one-time-code" autofocus required style="font-size:24px;letter-spacing:4px;text-align:center"></p>';
        echo '<p class="submit"><input type="submit" class="button button-primary button-large" value="' . esc_attr__( 'Bestätigen', 'club-manager' ) . '" style="width:100%"></p></form>';
        echo '<p id="nav" style="text-align:center">';
        $links = [];
        if ( $method === 'email' ) $links[] = '<a href="' . esc_url( $base . '&use=email&resend=1' ) . '">' . esc_html__( 'Code erneut senden', 'club-manager' ) . '</a>';
        if ( $method !== 'email' && self::allow_email() ) $links[] = '<a href="' . esc_url( $base . '&use=email' ) . '">' . esc_html__( 'Stattdessen Code per E-Mail', 'club-manager' ) . '</a>';
        if ( $method !== 'backup' && get_user_meta( $user->ID, 'tb_2fa_backup', true ) ) $links[] = '<a href="' . esc_url( $base . '&use=backup' ) . '">' . esc_html__( 'Notfallcode verwenden', 'club-manager' ) . '</a>';
        if ( $method === 'backup' || $method === 'email' ) { $um = self::method( $user->ID ); if ( $um === 'app' ) $links[] = '<a href="' . esc_url( $base ) . '">' . esc_html__( 'Code aus der App', 'club-manager' ) . '</a>'; }
        echo implode( ' · ', $links ) . '</p>';
        login_footer();
    }

    public static function mask_email( $e ) { [ $a, $d ] = array_pad( explode( '@', (string) $e, 2 ), 2, '' ); return mb_substr( $a, 0, 2 ) . str_repeat( '•', max( 2, mb_strlen( $a ) - 2 ) ) . '@' . $d; }

    // ── Einrichtung je Benutzer ───────────────────────────────────────

    public static function save_app( $uid, $secret, $step = 0 ) {
        update_user_meta( $uid, 'tb_2fa_method', 'app' );
        update_user_meta( $uid, 'tb_2fa_secret', TB_Security::encrypt( $secret ) );
        update_user_meta( $uid, 'tb_2fa_last_step', (int) $step );
    }

    /** 10 Notfallcodes erzeugen (nur gehasht gespeichert). Gibt die Klartext-Codes einmalig zurück. */
    public static function new_backup_codes( $uid ) {
        $plain = []; $hashes = [];
        for ( $i = 0; $i < 10; $i++ ) { $c = strtolower( substr( bin2hex( random_bytes( 5 ) ), 0, 4 ) . '-' . substr( bin2hex( random_bytes( 5 ) ), 0, 4 ) ); $plain[] = $c; $hashes[] = wp_hash_password( $c ); }
        update_user_meta( $uid, 'tb_2fa_backup', $hashes );
        return $plain;
    }

    public static function use_backup_code( $uid, $code ) {
        $code = strtolower( trim( (string) $code ) ); if ( strlen( $code ) === 8 ) $code = substr( $code, 0, 4 ) . '-' . substr( $code, 4 );
        $list = (array) get_user_meta( $uid, 'tb_2fa_backup', true );
        foreach ( $list as $i => $h ) if ( $h && wp_check_password( $code, $h ) ) { unset( $list[ $i ] ); update_user_meta( $uid, 'tb_2fa_backup', array_values( $list ) ); return true; }
        return false;
    }

    public static function reset_user( $uid ) {
        foreach ( [ 'tb_2fa_method', 'tb_2fa_secret', 'tb_2fa_last_step', 'tb_2fa_backup' ] as $k ) delete_user_meta( $uid, $k );
    }

    /** Abschnitt im Benutzerprofil (eigenes Profil: einrichten; fremdes Profil als Admin: zurücksetzen). */
    public static function profile_section( $user ) {
        if ( self::mode() === 'off' || self::other_2fa() ) return;
        $own = (int) $user->ID === get_current_user_id();
        if ( ! $own && ! current_user_can( 'administrator' ) ) return;
        $m = self::method( $user->ID ); $req = self::required_for( $user );
        $backup_left = count( array_filter( (array) get_user_meta( $user->ID, 'tb_2fa_backup', true ) ) );
        echo '<h2>' . esc_html__( 'Zwei-Faktor-Anmeldung (Club Manager)', 'club-manager' ) . '</h2><table class="form-table" role="presentation"><tr><th>' . esc_html__( 'Status', 'club-manager' ) . '</th><td>';
        echo $m === 'app' ? '✅ ' . esc_html__( 'eingerichtet: Authenticator-App', 'club-manager' ) : ( $m === 'email' ? '✅ ' . esc_html__( 'eingerichtet: Code per E-Mail', 'club-manager' ) : ( $req ? '⚠ ' . esc_html__( 'Pflicht – wird bei der nächsten Anmeldung abgefragt (Code per E-Mail bzw. Einrichtung der App)', 'club-manager' ) : esc_html__( 'nicht eingerichtet', 'club-manager' ) ) );
        if ( $m ) echo '<br><span class="description">' . sprintf( esc_html__( 'Notfallcodes übrig: %d', 'club-manager' ), max( 0, $backup_left ) ) . '</span>';
        echo '</td></tr>';
        if ( ! $own ) {
            echo '<tr><th></th><td><label><input type="checkbox" name="tb_2fa_reset" value="1"> ' . esc_html__( 'Zwei-Faktor für diesen Benutzer zurücksetzen (z. B. Handy verloren)', 'club-manager' ) . '</label></td></tr></table>';
            wp_nonce_field( 'tb_2fa_profile_' . $user->ID, 'tb_2fa_nonce' );
            return;
        }
        echo '<tr><th>' . esc_html__( 'Verfahren', 'club-manager' ) . '</th><td>';
        if ( self::allow_app() ) {
            $sec = get_user_meta( $user->ID, 'tb_2fa_pending_secret', true ) ?: TB_TOTP::new_secret();
            update_user_meta( $user->ID, 'tb_2fa_pending_secret', $sec );
            echo '<details ' . ( $m === 'app' ? '' : 'open' ) . '><summary style="cursor:pointer"><strong>' . esc_html__( 'Authenticator-App einrichten', 'club-manager' ) . '</strong>' . ( $m === 'app' ? ' (' . esc_html__( 'neu einrichten', 'club-manager' ) . ')' : '' ) . '</summary>';
            echo '<p>' . esc_html__( 'QR-Code mit der App scannen (z. B. Google Authenticator, Microsoft Authenticator), dann den angezeigten sechsstelligen Code eingeben und Profil speichern.', 'club-manager' ) . '</p>';
            echo '<div id="tb2fa-qr" data-uri="' . esc_attr( TB_TOTP::uri( $sec, $user->user_login, get_bloginfo( 'name' ) ) ) . '" style="margin:8px 0"></div><p class="description">' . esc_html__( 'Schlüssel zum Abtippen:', 'club-manager' ) . ' <code>' . esc_html( trim( chunk_split( $sec, 4, ' ' ) ) ) . '</code></p>';
            echo '<p><input type="text" name="tb_2fa_app_code" inputmode="numeric" autocomplete="one-time-code" placeholder="123456" style="width:120px;font-size:18px;letter-spacing:3px"></p></details>';
            echo '<script src="' . esc_url( TB_PLUGIN_URL . 'assets/vendor/qrcodejs/qrcode.min.js' ) . '"></script><script>(function(){var e=document.getElementById("tb2fa-qr");if(e&&window.QRCode)new QRCode(e,{text:e.dataset.uri,width:170,height:170});})();</script>';
        }
        if ( self::allow_email() && $m !== 'email' ) echo '<p><label><input type="checkbox" name="tb_2fa_use_email" value="1"> ' . sprintf( esc_html__( 'Stattdessen Code per E-Mail an %s', 'club-manager' ), esc_html( $user->user_email ) ) . '</label></p>';
        if ( $m ) echo '<p><label><input type="checkbox" name="tb_2fa_backup_new" value="1"> ' . esc_html__( 'Neue Notfallcodes erzeugen (die alten werden ungültig)', 'club-manager' ) . '</label></p>';
        if ( $m && ! $req ) echo '<p><label><input type="checkbox" name="tb_2fa_off" value="1"> ' . esc_html__( 'Zwei-Faktor-Anmeldung ausschalten', 'club-manager' ) . '</label></p>';
        $codes = get_transient( 'tb_2fa_show_codes_' . $user->ID );
        if ( $codes ) { delete_transient( 'tb_2fa_show_codes_' . $user->ID ); echo '<div style="background:#fff8e5;border:1px solid #f0c27a;border-radius:6px;padding:10px 14px;margin-top:10px;max-width:420px"><strong>' . esc_html__( 'Deine Notfallcodes – jetzt ausdrucken oder sicher notieren. Sie werden nur dieses eine Mal angezeigt.', 'club-manager' ) . '</strong><pre style="font-size:15px;line-height:1.6">' . esc_html( implode( "\n", $codes ) ) . '</pre></div>'; }
        echo '</td></tr></table>';
        wp_nonce_field( 'tb_2fa_profile_' . $user->ID, 'tb_2fa_nonce' );
    }

    public static function profile_save( $uid ) {
        if ( empty( $_POST['tb_2fa_nonce'] ) || ! wp_verify_nonce( $_POST['tb_2fa_nonce'], 'tb_2fa_profile_' . $uid ) ) return;
        $own = (int) $uid === get_current_user_id();
        if ( ! $own ) {
            if ( current_user_can( 'administrator' ) && ! empty( $_POST['tb_2fa_reset'] ) ) { self::reset_user( $uid ); TB_Audit::log( 'update', 'helper', $uid, get_userdata( $uid )->display_name, [ 'Zwei-Faktor' => 'zurückgesetzt durch Administrator' ] ); }
            return;
        }
        $user = get_userdata( $uid ); $changed = '';
        $code = preg_replace( '/\D/', '', (string) ( $_POST['tb_2fa_app_code'] ?? '' ) );
        if ( $code !== '' && self::allow_app() ) {
            $sec = (string) get_user_meta( $uid, 'tb_2fa_pending_secret', true );
            $st = TB_TOTP::verify( $sec, $code );
            if ( $st === false ) { add_action( 'user_profile_update_errors', fn( $e ) => $e->add( 'tb_2fa', __( 'Der Code aus der App stimmt nicht – die App wurde nicht eingerichtet.', 'club-manager' ) ) ); return; }
            self::save_app( $uid, $sec, $st ); delete_user_meta( $uid, 'tb_2fa_pending_secret' ); $changed = 'App eingerichtet';
        } elseif ( ! empty( $_POST['tb_2fa_use_email'] ) && self::allow_email() ) {
            update_user_meta( $uid, 'tb_2fa_method', 'email' ); delete_user_meta( $uid, 'tb_2fa_secret' ); $changed = 'E-Mail-Code eingerichtet';
        } elseif ( ! empty( $_POST['tb_2fa_off'] ) && ! self::required_for( $user ) ) {
            self::reset_user( $uid ); $changed = 'ausgeschaltet';
        }
        if ( ( $changed && $changed !== 'ausgeschaltet' && ! get_user_meta( $uid, 'tb_2fa_backup', true ) ) || ! empty( $_POST['tb_2fa_backup_new'] ) ) {
            set_transient( 'tb_2fa_show_codes_' . $uid, self::new_backup_codes( $uid ), 10 * MINUTE_IN_SECONDS );
            $changed = $changed ?: 'neue Notfallcodes';
        }
        if ( $changed ) TB_Audit::log( 'update', 'helper', $uid, $user->display_name, [ 'Zwei-Faktor' => $changed ] );
    }

    public static function count_users() {
        global $wpdb;
        return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->usermeta} WHERE meta_key = 'tb_2fa_method' AND meta_value IN ('app','email')" );
    }
}
