<?php
/**
 * TB_Captcha – Captcha-Integration (Google reCAPTCHA v2 oder hCaptcha)
 * Kann in den Einstellungen ein- und ausgeschaltet werden.
 * Provider wählbar: 'recaptcha' (Google) oder 'hcaptcha' (Datenschutzfreundlicher, EU-Server)
 */
if ( ! defined( 'ABSPATH' ) ) exit;

class TB_Captcha {

    public static function provider() {
        $p = TB_Database::get_setting('captcha_provider', 'hcaptcha');
        return in_array($p, ['recaptcha','hcaptcha'], true) ? $p : 'hcaptcha';
    }

    public static function is_enabled() {
        return (bool) TB_Database::get_setting('captcha_enabled', 0)
            && TB_Database::get_setting('captcha_site_key', '') !== '';
    }

    /**
     * Gibt das Captcha-Widget HTML zurück (für Frontend-Templates).
     */
    public static function render() {
        if ( ! self::is_enabled() ) return '';
        self::enqueue();   // Skript des Anbieters erst laden, wenn tatsächlich ein Captcha angezeigt wird (nicht auf jeder Seite)
        $site_key = TB_Database::get_setting('captcha_site_key', '');

        if ( self::provider() === 'hcaptcha' ) {
            return '<div class="tb-captcha h-captcha" data-sitekey="' . esc_attr($site_key) . '"></div>';
        }
        return '<div class="tb-captcha g-recaptcha" data-sitekey="' . esc_attr($site_key) . '"></div>';
    }

    /**
     * Name des POST-Felds, in dem der Browser das Captcha-Token abliefert.
     * hCaptcha:   h-captcha-response
     * reCAPTCHA:  g-recaptcha-response
     */
    public static function response_field_name() {
        return self::provider() === 'hcaptcha' ? 'h-captcha-response' : 'g-recaptcha-response';
    }

    /**
     * JS-Objektname der jeweiligen Captcha-Library im Browser (für getResponse()).
     */
    public static function js_global() {
        return self::provider() === 'hcaptcha' ? 'hcaptcha' : 'grecaptcha';
    }

    /**
     * Enqueue via WordPress (bei wp_enqueue_scripts).
     * Lädt nur das Script des aktuell gewählten Anbieters.
     */
    public static function enqueue() {
        if ( ! self::is_enabled() ) return;

        if ( self::provider() === 'hcaptcha' ) {
            wp_enqueue_script(
                'tb-hcaptcha',
                'https://js.hcaptcha.com/1/api.js',
                [], null, true
            );
        } else {
            wp_enqueue_script(
                'tb-recaptcha',
                'https://www.google.com/recaptcha/api.js',
                [], null, true
            );
        }
    }

    /**
     * Serverseitige Verifikation.
     * Gibt true zurück wenn gültig, WP_Error bei Fehler.
     */
    public static function verify( $token ) {
        if ( ! self::is_enabled() ) return true;

        if ( empty($token) ) {
            return new WP_Error('captcha_missing', __('Bitte das Captcha ausfüllen.', 'club-manager'));
        }

        $secret = TB_Database::get_setting('captcha_secret_key', '');
        $verify_url = self::provider() === 'hcaptcha'
            ? 'https://hcaptcha.com/siteverify'
            : 'https://www.google.com/recaptcha/api/siteverify';

        $response = wp_remote_post( $verify_url, [
            'timeout' => 15,
            'body'    => [
                'secret'   => $secret,
                'response' => $token,
                'remoteip' => $_SERVER['REMOTE_ADDR'] ?? '',
            ],
        ]);

        if ( is_wp_error($response) ) {
            // Bei Netzwerkfehler: Buchung trotzdem erlauben (fail open)
            return true;
        }

        $body = json_decode(wp_remote_retrieve_body($response), true);
        if ( empty($body['success']) ) {
            return new WP_Error('captcha_failed', __('Captcha-Verifikation fehlgeschlagen. Bitte erneut versuchen.', 'club-manager'));
        }

        return true;
    }
}
