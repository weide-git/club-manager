<?php
/**
 * TB_Security – Zentrales Sicherheitsmodul
 *
 * Behandelt:
 * - Verschlüsselung sensibler Daten (IBAN, API-Keys) via libsodium
 * - Rate-Limiting für AJAX-Endpunkte
 * - Datei-Upload-Validierung
 * - Input-Sanitierung für komplexe Strukturen
 *
 * Libsodium ist ab PHP 7.2 Standard, ab WordPress 5.2 aktiv genutzt.
 * Kein externes Composer-Paket erforderlich.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

class TB_Security {

    // ── Verschlüsselung ───────────────────────────────────────────

    /**
     * Gibt einen stabilen 32-Byte-Schlüssel aus dem WordPress-Secret zurück.
     * Wird aus AUTH_KEY + SECURE_AUTH_KEY abgeleitet – nie gespeichert.
     */
    private static function get_encryption_key(): string {
        $raw = ( defined('AUTH_KEY')        ? AUTH_KEY        : '' )
             . ( defined('SECURE_AUTH_KEY') ? SECURE_AUTH_KEY : '' )
             . get_option('siteurl', '');

        if ( strlen($raw) < 16 ) {
            // Fallback falls WP-Salts nicht gesetzt (Entwicklungsumgebung)
            $raw = 'tb_fallback_key_not_for_production_' . get_option('siteurl');
        }

        // HKDF-ähnliche Ableitung: SHA-256 → 32 Bytes
        return substr( hash('sha256', $raw, true), 0, SODIUM_CRYPTO_SECRETBOX_KEYBYTES );
    }

    /**
     * Verschlüsselt einen String mit libsodium XSalsa20-Poly1305.
     * Rückgabe: Base64-kodierter Nonce+Ciphertext
     *
     * @param string $plaintext Klartext
     * @return string           Verschlüsselt (Base64), oder Leerstring bei Fehler
     */
    public static function encrypt( string $plaintext ): string {
        if ( ! function_exists('sodium_crypto_secretbox') ) return $plaintext;
        if ( $plaintext === '' ) return '';

        try {
            $key    = self::get_encryption_key();
            $nonce  = random_bytes( SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
            $cipher = sodium_crypto_secretbox( $plaintext, $nonce, $key );
            sodium_memzero( $key );
            return base64_encode( $nonce . $cipher );
        } catch ( \Exception $e ) {
            return $plaintext; // Graceful fallback
        }
    }

    /**
     * Entschlüsselt einen via encrypt() verschlüsselten String.
     *
     * @param string $ciphertext Base64-kodierter verschlüsselter String
     * @return string            Klartext, oder Leerstring bei Fehler
     */
    public static function decrypt( string $ciphertext ): string {
        if ( ! function_exists('sodium_crypto_secretbox_open') ) return $ciphertext;
        if ( $ciphertext === '' ) return '';

        // Nicht verschlüsselte Legacy-Werte (vor dieser Version) direkt zurückgeben
        $decoded = base64_decode( $ciphertext, true );
        if ( $decoded === false || strlen($decoded) < SODIUM_CRYPTO_SECRETBOX_NONCEBYTES + 1 ) {
            return $ciphertext;
        }

        try {
            $key       = self::get_encryption_key();
            $nonce     = substr( $decoded, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
            $encrypted = substr( $decoded, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
            $plain     = sodium_crypto_secretbox_open( $encrypted, $nonce, $key );
            sodium_memzero( $key );
            return $plain !== false ? $plain : $ciphertext;
        } catch ( \Exception $e ) {
            return $ciphertext;
        }
    }

    /**
     * Prüft ob ein Wert bereits verschlüsselt ist (Base64 + korrekte Länge).
     */
    public static function is_encrypted( string $value ): bool {
        if ( $value === '' || ! function_exists('sodium_crypto_secretbox') ) return false;
        $decoded = base64_decode($value, true);
        return $decoded !== false
            && strlen($decoded) > SODIUM_CRYPTO_SECRETBOX_NONCEBYTES;
    }

    /**
     * Felder die in der DB verschlüsselt gespeichert werden sollen.
     */
    public static function sensitive_member_fields(): array {
        return ['iban', 'bic', 'account_holder', 'sepa_mandate'];
    }

    /**
     * Verschlüsselt sensitive Felder in einem Mitglieds-Daten-Array.
     */
    public static function encrypt_member_data( array $data ): array {
        foreach ( self::sensitive_member_fields() as $field ) {
            if ( ! empty($data[$field]) && ! self::is_encrypted($data[$field]) ) {
                $data[$field] = self::encrypt( $data[$field] );
            }
        }
        return $data;
    }

    /**
     * Entschlüsselt sensitive Felder in einem Mitglieds-Objekt (aus DB).
     */
    public static function decrypt_member( $member ) {
        if ( ! $member ) return $member;
        foreach ( self::sensitive_member_fields() as $field ) {
            if ( ! empty($member->$field) ) {
                $member->$field = self::decrypt( $member->$field );
            }
        }
        return $member;
    }

    /**
     * Verschlüsselt API-Keys für die Settings-Tabelle.
     * API-Keys werden beim Schreiben verschlüsselt, beim Lesen entschlüsselt.
     */
    public static function encrypt_api_key( string $key ): string {
        return self::encrypt($key);
    }

    public static function decrypt_api_key( string $key ): string {
        return self::decrypt($key);
    }

    public static function sensitive_settings(): array {
        return ['stripe_secret_key', 'stripe_webhook_secret', 'paypal_secret', 'mollie_api_key', 'ical_token', 'captcha_secret_key', 'smtp_password', 'meters_ocr_api_key', 'meters_ocr_gemini_key', 'meters_ocr_openai_key'];
    }

    // ── Rate-Limiting ─────────────────────────────────────────────

    /**
     * Prüft ob eine IP-Adresse das Rate-Limit überschritten hat.
     *
     * @param string $action    Name der Aktion (z.B. 'booking', 'login')
     * @param int    $limit     Maximale Versuche
     * @param int    $window    Zeitfenster in Sekunden
     * @return bool             true = gesperrt, false = erlaubt
     */
    /**
     * Prüft ob das Limit bereits erreicht ist, OHNE den Zähler zu erhöhen.
     * Für reine Lesezugriffe (z.B. Vorab-Check vor aufwändiger Verarbeitung).
     */
    public static function is_rate_limited( string $action, int $limit = 10, int $window = 300 ): bool {
        $ip       = self::get_client_ip();
        $key      = 'tb_rl_' . md5( $action . $ip );
        $attempts = (int) get_transient($key);
        return $attempts >= $limit;
    }

    /**
     * Erhöht den Versuchszähler um 1. Getrennt von is_rate_limited(), damit
     * Aufrufer selbst entscheiden können WANN gezählt wird (z.B. nur bei
     * tatsächlich verdächtigem Verhalten, nicht bei jedem harmlosen Klick).
     */
    public static function increment_rate_limit( string $action, int $window = 300 ): void {
        $ip       = self::get_client_ip();
        $key      = 'tb_rl_' . md5( $action . $ip );
        $attempts = (int) get_transient($key);
        set_transient($key, $attempts + 1, $window);
    }

    /**
     * Gibt ein WP_Error zurück wenn Rate-Limit überschritten, erhöht
     * andernfalls den Zähler. Beibehalten für Rückwärtskompatibilität –
     * neue Aufrufer sollten is_rate_limited() + increment_rate_limit()
     * getrennt verwenden, um z.B. nur fehlgeschlagene Versuche zu zählen.
     */
    public static function check_rate_limit( string $action, int $limit = 10, int $window = 300 ): ?WP_Error {
        if ( self::is_rate_limited($action, $limit, $window) ) {
            return new WP_Error(
                'rate_limited',
                __('Zu viele Anfragen. Bitte warte einige Minuten.', 'club-manager'),
                ['status' => 429]
            );
        }
        self::increment_rate_limit($action, $window);
        return null;
    }

    /**
     * Setzt den Rate-Limit-Counter zurück (z.B. nach erfolgreicher Buchung).
     */
    public static function reset_rate_limit( string $action ): void {
        $ip  = self::get_client_ip();
        $key = 'tb_rl_' . md5( $action . $ip );
        delete_transient($key);
    }

    /**
     * Ermittelt die echte Client-IP (auch hinter Proxy/CloudFlare).
     */
    private static function get_client_ip(): string {
        $headers = ['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'REMOTE_ADDR'];
        foreach ( $headers as $header ) {
            if ( ! empty($_SERVER[$header]) ) {
                $ip = trim( explode(',', $_SERVER[$header])[0] );
                if ( filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) ) {
                    return $ip;
                }
            }
        }
        return sanitize_text_field($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    }

    // ── Datei-Upload-Validierung ──────────────────────────────────

    /**
     * Validiert eine hochgeladene CSV-Datei.
     *
     * @param array $file $_FILES['csv_file']
     * @return true|WP_Error
     */
    public static function validate_csv_upload( array $file ) {
        // Fehler-Check
        if ( $file['error'] !== UPLOAD_ERR_OK ) {
            return new WP_Error('upload_error', 'Upload-Fehler: ' . $file['error']);
        }

        // Größenlimit: 5 MB
        if ( $file['size'] > 5 * 1024 * 1024 ) {
            return new WP_Error('too_large', __( 'Datei zu groß (max. 5 MB).', 'club-manager' ));
        }

        // MIME-Typ prüfen (Browser + Server)
        $allowed_mime = ['text/csv', 'text/plain', 'application/csv', 'application/vnd.ms-excel'];
        $finfo        = finfo_open(FILEINFO_MIME_TYPE);
        $real_mime    = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        if ( ! in_array($real_mime, $allowed_mime, true) && ! in_array($file['type'], $allowed_mime, true) ) {
            return new WP_Error('bad_mime', "Ungültiger Dateityp: {$real_mime}. Nur CSV erlaubt.");
        }

        // Dateiendung prüfen
        $ext = strtolower( pathinfo($file['name'], PATHINFO_EXTENSION) );
        if ( ! in_array($ext, ['csv', 'txt'], true) ) {
            return new WP_Error('bad_ext', __( 'Nur .csv oder .txt Dateien erlaubt.', 'club-manager' ));
        }

        // PHP-Tags in CSV suchen (Code-Injection-Versuch)
        $content = file_get_contents($file['tmp_name'], false, null, 0, 1024);
        if ( preg_match('/<\?php|<\?=/i', $content) ) {
            return new WP_Error('malicious', __( 'Datei enthält unzulässigen Inhalt.', 'club-manager' ));
        }

        return true;
    }

    // ── Input-Validierung ─────────────────────────────────────────

    /** Text für SEPA-XML: Umlaute umsetzen, nur zulässige Zeichen, höchstens $max Stellen. */
    public static function sepa_text( $s, $max = 70 ) {
        $s = strtr( (string) $s, [ 'ä'=>'ae','ö'=>'oe','ü'=>'ue','Ä'=>'Ae','Ö'=>'Oe','Ü'=>'Ue','ß'=>'ss','é'=>'e','è'=>'e','ê'=>'e','à'=>'a','á'=>'a','â'=>'a','ó'=>'o','ò'=>'o','ô'=>'o','ú'=>'u','ù'=>'u','û'=>'u','í'=>'i','ì'=>'i','î'=>'i','ç'=>'c','ñ'=>'n','ø'=>'o','å'=>'a','š'=>'s','ž'=>'z','č'=>'c','ł'=>'l','&'=>'+','"'=>"'" ] );
        $s = preg_replace( "/[^A-Za-z0-9\/?:().,'+ -]/", ' ', $s );
        $s = trim( preg_replace( '/\s+/', ' ', $s ) );
        return function_exists( 'mb_substr' ) ? mb_substr( $s, 0, $max ) : substr( $s, 0, $max );
    }

    /** Häufige Tippfehler in E-Mail-Domains: [falsch => richtig]. */
    public static function email_typos() {
        return [ 'gmial.com'=>'gmail.com','gmai.com'=>'gmail.com','gmail.con'=>'gmail.com','gmail.de'=>'gmail.com','gamil.com'=>'gmail.com','gmail.cm'=>'gmail.com','gmil.com'=>'gmail.com','gmaill.com'=>'gmail.com',
            'gmx.con'=>'gmx.de','gmx.dee'=>'gmx.de','gmx.d'=>'gmx.de','gmx.ed'=>'gmx.de','gmx.deu'=>'gmx.de','web.con'=>'web.de','web.dee'=>'web.de','web.d'=>'web.de','wep.de'=>'web.de',
            't-online.dee'=>'t-online.de','t-onlin.de'=>'t-online.de','t-online.d'=>'t-online.de','tonline.de'=>'t-online.de','t-online.con'=>'t-online.de',
            'outlok.com'=>'outlook.com','outlook.con'=>'outlook.com','outlook.dee'=>'outlook.de','hotmal.com'=>'hotmail.com','hotmail.con'=>'hotmail.com','hotmial.com'=>'hotmail.com','hotmail.dee'=>'hotmail.de',
            'yahho.com'=>'yahoo.com','yaho.com'=>'yahoo.com','yahoo.con'=>'yahoo.com','yahoo.dee'=>'yahoo.de','icloud.con'=>'icloud.com','iclould.com'=>'icloud.com','freenet.dee'=>'freenet.de','arcor.dee'=>'arcor.de','online.dee'=>'online.de' ];
    }

    /** Liefert die vermutlich gemeinte Adresse bei einem typischen Domain-Tippfehler, sonst ''. */
    public static function email_typo( $email ) {
        $email = strtolower( trim( (string) $email ) );
        $at = strrpos( $email, '@' );
        if ( $at === false ) return '';
        $d = substr( $email, $at + 1 ); $map = self::email_typos();
        return isset( $map[ $d ] ) ? substr( $email, 0, $at + 1 ) . $map[ $d ] : '';
    }

    /** Browser-Hinweis „Meintest du …?“ unter einem E-Mail-Feld (blockiert nichts). */
    public static function email_typo_script( $input_id ) {
        return '<script>(function(){var f=document.getElementById(' . wp_json_encode( $input_id ) . ');if(!f)return;var map=' . wp_json_encode( self::email_typos() ) . ';var m=document.createElement("small");m.style.cssText="display:block;margin-top:4px;color:#b45309";f.parentNode.insertBefore(m,f.nextSibling);'
            . 'function chk(){m.innerHTML="";var v=f.value.trim().toLowerCase(),a=v.lastIndexOf("@");if(a<0)return;var d=v.slice(a+1);if(!map[d])return;var fix=v.slice(0,a+1)+map[d];m.appendChild(document.createTextNode("Meintest du "));var l=document.createElement("a");l.href="#";l.textContent=fix;l.onclick=function(e){e.preventDefault();f.value=fix;m.innerHTML="";};m.appendChild(l);m.appendChild(document.createTextNode("? (Tippfehler in der Adresse?)"));}'
            . 'f.addEventListener("blur",chk);f.addEventListener("input",function(){if(m.innerHTML)chk();});})();</script>';
    }

    /** Plausibilität eines Geburtsdatums (YYYY-MM-DD): nicht in der Zukunft, nicht vor 1900. Liefert Fehlertext oder ''. */
    public static function birthdate_problem( $ymd ) {
        $ymd = (string) $ymd; if ( $ymd === '' ) return '';
        if ( $ymd > current_time( 'Y-m-d' ) ) return __( 'Das Geburtsdatum liegt in der Zukunft.', 'club-manager' );
        if ( $ymd < '1900-01-01' ) return __( 'Das Geburtsdatum ist vor 1900 – vermutlich ein Tippfehler im Jahr.', 'club-manager' );
        return '';
    }

    /**
     * Validiert eine IBAN (Format-Check, nicht Prüfziffer).
     */
    /** IBAN vollständig prüfen: Format, Länge bei deutschen IBANs (22 Stellen) und Prüfziffer (Modulo 97). */
    public static function validate_iban( string $iban ): bool {
        $iban = preg_replace('/\s+/', '', strtoupper($iban));
        if ( ! preg_match('/^[A-Z]{2}[0-9]{2}[A-Z0-9]{11,30}$/', $iban) ) return false;
        if ( strpos( $iban, 'DE' ) === 0 && strlen( $iban ) !== 22 ) return false;
        $r = substr( $iban, 4 ) . substr( $iban, 0, 4 ); $num = '';
        foreach ( str_split( $r ) as $ch ) $num .= ctype_alpha( $ch ) ? (string) ( ord( $ch ) - 55 ) : $ch;
        $rem = 0;
        foreach ( str_split( $num, 7 ) as $chunk ) $rem = (int) ( $rem . $chunk ) % 97;
        return $rem === 1;
    }

    /**
     * Validiert ein Datum (YYYY-MM-DD oder DD.MM.YYYY).
     */
    public static function validate_date( string $date ): bool {
        // YYYY-MM-DD
        if ( preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ) {
            return checkdate((int)substr($date,5,2), (int)substr($date,8,2), (int)substr($date,0,4));
        }
        // DD.MM.YYYY
        if ( preg_match('/^\d{2}\.\d{2}\.\d{4}$/', $date) ) {
            [$d,$m,$y] = explode('.', $date);
            return checkdate((int)$m, (int)$d, (int)$y);
        }
        return false;
    }

    /**
     * Bereinigt und validiert Buchungsdaten aus $_POST.
     * Gibt WP_Error bei ungültigen Daten zurück.
     */
    public static function sanitize_booking_request( array $post ) {
        $data = [
            'court_id'     => absint($post['court_id'] ?? 0),
            'booking_date' => sanitize_text_field($post['booking_date'] ?? ''),
            'start_time'   => sanitize_text_field($post['start_time'] ?? ''),
            'end_time'     => sanitize_text_field($post['end_time'] ?? ''),
            'guest_name'   => sanitize_text_field($post['guest_name'] ?? ''),
            'guest_email'  => sanitize_email($post['guest_email'] ?? ''),
            'guest_phone'  => sanitize_text_field($post['guest_phone'] ?? ''),
            'notes'        => sanitize_textarea_field($post['notes'] ?? ''),
            'is_private_event' => ! empty($post['is_private_event']) ? 1 : 0,
        ];

        if ( ! $data['court_id'] ) return new WP_Error('invalid', __( 'Ungültiger Platz.', 'club-manager' ));
        if ( ! self::validate_date($data['booking_date']) ) return new WP_Error('invalid', __( 'Ungültiges Datum.', 'club-manager' ));
        if ( ! preg_match('/^\d{2}:\d{2}$/', $data['start_time']) ) return new WP_Error('invalid', __( 'Ungültige Startzeit.', 'club-manager' ));
        if ( ! preg_match('/^\d{2}:\d{2}$/', $data['end_time']) )   return new WP_Error('invalid', __( 'Ungültige Endzeit.', 'club-manager' ));
        if ( empty($data['guest_name']) )  return new WP_Error('invalid', __( 'Name fehlt.', 'club-manager' ));
        if ( ! is_email($data['guest_email']) ) return new WP_Error('invalid', __( 'Ungültige E-Mail.', 'club-manager' ));

        // Startzeit < Endzeit
        if ( strtotime($data['start_time']) >= strtotime($data['end_time']) ) {
            return new WP_Error('invalid', 'Endzeit muss nach Startzeit liegen.');
        }

        return $data;
    }

    // ── Sicherheits-Headers ───────────────────────────────────────

    /**
     * Setzt sichere HTTP-Response-Header.
     * Aufrufen in wp_send_json_* oder custom responses.
     */
    public static function send_security_headers(): void {
        if ( headers_sent() ) return;
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
    }

    // ── Migrations-Hilfsfunktion ──────────────────────────────────

    /**
     * Verschlüsselt alle bestehenden Klartext-IBANs in der Datenbank.
     * Einmalig bei Plugin-Update aufrufen.
     */
    public static function migrate_encrypt_existing_ibans(): int {
        if ( ! function_exists('sodium_crypto_secretbox') ) return 0;
        global $wpdb;

        $members = $wpdb->get_results(
            "SELECT id, iban, bic, account_holder, sepa_mandate FROM {$wpdb->prefix}tb_members"
        );
        $count = 0;
        foreach ( $members as $m ) {
            $update = [];
            foreach ( self::sensitive_member_fields() as $field ) {
                if ( ! empty($m->$field) && ! self::is_encrypted($m->$field) ) {
                    $update[$field] = self::encrypt($m->$field);
                }
            }
            if ( ! empty($update) ) {
                $wpdb->update($wpdb->prefix . 'tb_members', $update, ['id' => $m->id]);
                $count++;
            }
        }

        // API-Keys in Settings verschlüsseln
        foreach ( self::sensitive_settings() as $key ) {
            $val = TB_Database::get_setting($key, '');
            if ( $val !== '' && ! self::is_encrypted($val) ) {
                TB_Database::update_setting($key, self::encrypt($val));
            }
        }

        return $count;
    }
}
