<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Zählerstand automatisch vom Foto lesen (optional, Standard AUS).
 *
 * Das Foto wird an einen KI-Dienst gesendet – wählbar Google Gemini (kostenloser Tarif möglich)
 * oder Claude von Anthropic (Bezahlung pro Foto); zurück kommt ein VORSCHLAG für den Zählerstand. Der Vorschlag wird nie automatisch gespeichert, sondern in das Eingabefeld
 * geschrieben und muss vom Menschen mit dem Foto verglichen und bestätigt werden. Zusätzlich wird er
 * gegen die vorhandenen Ablesungen geprüft (Warnhinweis bei Unstimmigkeit).
 * Eingeschaltet ist die Funktion nur, wenn das Modul Zählerstände aktiv, der Schalter gesetzt
 * und für den gewählten Anbieter ein API-Schlüssel eingetragen ist. Ein Tageslimit begrenzt Kosten
 * bzw. das kostenlose Kontingent.
 */
class TB_Meter_Reader {

    const PROVIDERS = [
        'gemini'    => 'Google Gemini – kostenloser Tarif möglich',
        'anthropic' => 'Claude (Anthropic) – geringe Kosten pro Foto',
        'openai'    => 'Eigener Server (OpenAI-kompatibel, z. B. Ollama) – Daten bleiben im Haus',
    ];
    const API_URL        = 'https://api.anthropic.com/v1/messages';
    const GEMINI_API_URL = 'https://generativelanguage.googleapis.com/v1beta/models/';
    const GEMINI_MODELS  = [
        'gemini-flash-latest'      => 'Gemini Flash (immer das aktuelle) – empfohlen',
        'gemini-flash-lite-latest' => 'Gemini Flash-Lite (immer das aktuelle) – schneller, etwas ungenauer',
    ];
    const GEMINI_DEFAULT = 'gemini-flash-latest';
    const SYSTEM = 'Du liest Zählerstände (Strom, Wasser, Gas) von Fotos zuverlässig ab und antwortest ausschließlich im verlangten JSON-Format.';
    const MODELS  = [
        'claude-haiku-5-5'  => 'Haiku 5.5 – am günstigsten',
        'claude-sonnet-5-5' => 'Sonnet 5.5 – empfohlen',
        'claude-opus-5-5'   => 'Opus 5.5 – am genauesten, teurer',
    ];
    const MAX_UPLOAD = 6291456;   // 6 MB

    // ── Einstellungen (Standard AUS) ──────────────────────────────────

    /** Gewählter Anbieter. Ohne gespeicherte Wahl: Claude, falls (aus älteren Versionen) schon ein Anthropic-Schlüssel da ist, sonst Gemini. */
    private static $prov_override = null;
    public static function provider() {
        if ( self::$prov_override && isset( self::PROVIDERS[ self::$prov_override ] ) ) return self::$prov_override;
        $p = (string) TB_Database::get_setting( 'meters_ocr_provider', '' );
        if ( isset( self::PROVIDERS[ $p ] ) ) return $p;
        return self::anthropic_key() !== '' ? 'anthropic' : 'gemini';
    }
    public static function provider_label( $p = null ) { $p = $p ?: self::provider(); return $p === 'gemini' ? 'Google Gemini' : ( $p === 'openai' ? 'Eigener Server (' . self::openai_model() . ')' : 'Claude (Anthropic)' ); }

    public static function anthropic_key() { return trim( (string) TB_Database::get_setting( 'meters_ocr_api_key', '' ) ); }
    public static function gemini_key()    { return trim( (string) TB_Database::get_setting( 'meters_ocr_gemini_key', '' ) ); }
    /** Schlüssel des gewählten Anbieters. */
    public static function api_key( $p = null ) {
        $p = $p ?: self::provider();
        if ( $p === 'openai' ) return ( self::openai_url() !== '' && self::openai_model() !== '' ) ? self::openai_url() : '';   // eigener Server: Adresse + Modell genügen, Schlüssel ist optional
        return $p === 'gemini' ? self::gemini_key() : self::anthropic_key();
    }
    public static function openai_url()   { $u = trim( (string) TB_Database::get_setting( 'meters_ocr_openai_url', '' ) ); return preg_match( '#^https?://[^\s]+$#i', $u ) ? rtrim( $u, '/' ) : ''; }
    public static function openai_model() { $m = trim( (string) TB_Database::get_setting( 'meters_ocr_openai_model', '' ) ); return preg_match( '/^[A-Za-z0-9._:\/\-]{1,100}$/', $m ) ? $m : ''; }
    public static function openai_key()   { return trim( (string) TB_Database::get_setting( 'meters_ocr_openai_key', '' ) ); }
    /** Läuft die Auswertung bei einem Dienst in den USA/Cloud (true) oder auf dem eigenen Server (false)? */
    public static function is_cloud( $p = null ) { return ( $p ?: self::provider() ) !== 'openai'; }

    public static function switched_on()  { return TB_Database::get_setting( 'meters_ocr_enabled', '0' ) === '1'; }
    /** KI-Zugang eingerichtet (unabhängig vom Modul Zählerstände) – z. B. für die Rechnungsauslesung im Inventar. */
    public static function ai_ready()     { return self::switched_on() && self::api_key() !== ''; }
    /** Wie ai_ready(), aber für einen bestimmten Anbieter (z. B. eigener Anbieter für das Kassenbuch); null = der allgemeine. */
    public static function ai_ready_for( $p = null ) { return self::switched_on() && self::api_key( $p ?: self::provider() ) !== ''; }

    /** Für andere Auswertungen (z. B. Rechnungen): eigener Systemtext und größere Antwortlänge für einen Aufruf. */
    private static $sys_override = null; private static $max_override = null;

    /**
     * Ein Dokument (PDF, JPEG, PNG, WebP) mit eigenem Auftrag auswerten lassen – derselbe KI-Zugang und dasselbe
     * Tageslimit wie bei den Zählerständen. Gibt den Antworttext oder WP_Error zurück.
     */
    public static function ask_document( $path, $prompt, $system, $max_tokens = 4096, $provider = null ) {
        self::$prov_override = $provider;
        try { return self::ask_document_inner( $path, $prompt, $system, $max_tokens ); } finally { self::$prov_override = null; }
    }

    /** Nur Text (ohne Datei) auswerten lassen, z. B. Buchungsvorschläge. Gleicher Zugang und gleiches Tageslimit. */
    public static function ask_text( $prompt, $system, $max_tokens = 1024, $provider = null ) {
        self::$prov_override = $provider;
        try {
            if ( ! self::ai_ready() ) return new WP_Error( 'off', 'Die KI-Auslesung ist nicht eingerichtet (Zählerstände → Einstellungen & Fotos: KI-Anbieter und Schlüssel).' );
            $key = 'tb_ocr_count_' . current_time( 'Ymd' );
            if ( (int) get_option( $key, 0 ) >= self::daily_limit() ) return new WP_Error( 'limit', 'Das Tageslimit für KI-Auswertungen ist erreicht. Morgen geht es wieder.' );
            update_option( $key, (int) get_option( $key, 0 ) + 1, false );
            self::$sys_override = $system; self::$max_override = (int) $max_tokens;
            $r = self::call( null, $prompt, 'doc' );
            self::$sys_override = null; self::$max_override = null;
            return $r;
        } finally { self::$prov_override = null; }
    }

    private static function ask_document_inner( $path, $prompt, $system, $max_tokens = 4096 ) {
        if ( ! self::ai_ready() ) return new WP_Error( 'off', 'Die KI-Auslesung ist nicht eingerichtet (Zählerstände → Einstellungen & Fotos: KI-Anbieter und Schlüssel).' );
        $key = 'tb_ocr_count_' . current_time( 'Ymd' );
        if ( (int) get_option( $key, 0 ) >= self::daily_limit() ) return new WP_Error( 'limit', 'Das Tageslimit für KI-Auswertungen ist erreicht. Morgen geht es wieder.' );
        $head = (string) file_get_contents( $path, false, null, 0, 5 );
        if ( $head === '%PDF-' ) {
            if ( filesize( $path ) > 15 * 1048576 ) return new WP_Error( 'size', 'Die PDF ist zu groß (höchstens 15 MB).' );
            $doc = [ base64_encode( (string) file_get_contents( $path ) ), 'application/pdf' ];
        } else {
            $doc = self::prepare_image( $path );
            if ( is_wp_error( $doc ) ) return new WP_Error( 'type', 'Bitte eine PDF oder ein Foto (JPEG, PNG, WebP) verwenden.' );
        }
        update_option( $key, (int) get_option( $key, 0 ) + 1, false );
        self::$sys_override = $system; self::$max_override = (int) $max_tokens;
        $r = self::call( $doc, $prompt, 'doc' );
        self::$sys_override = null; self::$max_override = null;
        return $r;
    }
    public static function enabled()      { return TB_Meters::active() && self::switched_on() && self::api_key() !== ''; }
    public static function model()        { $m = (string) TB_Database::get_setting( 'meters_ocr_model', 'claude-sonnet-5-5' ); return isset( self::MODELS[ $m ] ) ? $m : 'claude-sonnet-5-5'; }
    /** Gemini-Modell: eigenes Modell (falls eingetragen) vor der Auswahlliste. */
    public static function gemini_model() {
        $c = self::gemini_custom_model();
        if ( $c !== '' ) return $c;
        $m = (string) TB_Database::get_setting( 'meters_ocr_gemini_model', self::GEMINI_DEFAULT );
        return self::valid_model_id( $m ) ? $m : self::GEMINI_DEFAULT;
    }
    /** Zuletzt bei Google abgerufene Modelle, die dieser Schlüssel nutzen darf (siehe fetch_gemini_models()). */
    public static function gemini_available() {
        $l = json_decode( (string) TB_Database::get_setting( 'meters_ocr_gemini_available', '[]' ), true );
        return is_array( $l ) ? array_values( array_filter( $l, [ __CLASS__, 'valid_model_id' ] ) ) : [];
    }

    /**
     * Fragt bei Google ab, welche Modelle der Schlüssel für generateContent nutzen darf, und speichert die passenden
     * (Text/Bild-Modelle; ohne Sprach-, Bilderzeugungs-, Live-, Embedding- und Gemma-Modelle). Gibt die Liste oder WP_Error zurück.
     */
    public static function fetch_gemini_models() {
        if ( self::gemini_key() === '' ) return new WP_Error( 'nokey', 'Für Google Gemini ist noch kein API-Schlüssel eingetragen.' );
        $res = wp_remote_get( self::GEMINI_API_URL . '?pageSize=1000', [ 'timeout' => 30, 'headers' => [ 'x-goog-api-key' => self::gemini_key() ] ] );
        if ( is_wp_error( $res ) ) return new WP_Error( 'net', 'Google ist nicht erreichbar (' . $res->get_error_message() . ').' );
        $code = (int) wp_remote_retrieve_response_code( $res );
        $json = json_decode( (string) wp_remote_retrieve_body( $res ), true );
        if ( $code !== 200 ) return self::gemini_error( $code, $json );
        $out = [];
        foreach ( (array) ( $json['models'] ?? [] ) as $m ) {
            $id = preg_replace( '#^models/#', '', (string) ( $m['name'] ?? '' ) );
            if ( ! self::valid_model_id( $id ) || strpos( $id, 'gemini' ) !== 0 ) continue;
            if ( ! in_array( 'generateContent', (array) ( $m['supportedGenerationMethods'] ?? [] ), true ) ) continue;
            if ( preg_match( '/tts|image|live|audio|embedding|robotics|computer-use|veo|imagen|gemma/', $id ) ) continue;
            $out[] = $id;
        }
        $out = array_values( array_unique( $out ) );
        usort( $out, [ __CLASS__, 'rank_model' ] );
        TB_Database::update_setting( 'meters_ocr_gemini_available', wp_json_encode( $out ) );
        return $out;
    }

    /** Sortierung: Flash vor Flash-Lite vor Pro, „-latest“ zuerst, dann höhere Version, stabile vor Vorschau. */
    public static function rank_model( $a, $b ) {
        $score = function ( $id ) {
            $s = 0;
            if ( strpos( $id, 'flash' ) !== false ) $s += strpos( $id, 'lite' ) !== false ? 200 : 300; elseif ( strpos( $id, 'pro' ) !== false ) $s += 100;
            if ( substr( $id, -7 ) === '-latest' ) $s += 50;
            if ( preg_match( '/gemini-(\d+(?:\.\d+)?)/', $id, $m ) ) $s += (float) $m[1] * 4;
            if ( preg_match( '/preview|exp/', $id ) ) $s -= 3;
            return $s;
        };
        return $score( $b ) <=> $score( $a ) ?: strcmp( $a, $b );
    }

    public static function gemini_custom_model() { $c = trim( (string) TB_Database::get_setting( 'meters_ocr_gemini_custom', '' ) ); return self::valid_model_id( $c ) ? $c : ''; }
    public static function valid_model_id( $id ) { return (bool) preg_match( '/^[a-z0-9][a-z0-9.\-]{2,79}$/', (string) $id ); }
    /** Anzeigename des aktuell genutzten Modells. */
    public static function current_model_label() {
        if ( self::provider() === 'gemini' ) { $m = self::gemini_model(); return self::GEMINI_MODELS[ $m ] ?? $m; }
        if ( self::provider() === 'openai' ) return self::openai_model();
        return self::MODELS[ self::model() ];
    }
    public static function daily_limit()  { return max( 1, min( 2000, (int) TB_Database::get_setting( 'meters_ocr_daily_limit', 100 ) ) ); }
    public static function used_today()   { return (int) get_option( 'tb_ocr_count_' . current_time( 'Ymd' ), 0 ); }

    // ── Prompt ────────────────────────────────────────────────────────

    public static function build_prompt( $meter, $last ) {
        $p  = "Lies den Zählerstand von diesem Foto eines Zählers ab.\n";
        $p .= 'Zähler: ' . $meter->name . ( $meter->location ? ' (' . $meter->location . ')' : '' ) . ', Art: ' . ( TB_Meters::TYPES[ $meter->type ][0] ?? $meter->type ) . ', Einheit: ' . ( $meter->unit ?: 'unbekannt' ) . ".\n";
        if ( $last ) $p .= 'Der letzte erfasste Stand war ' . TB_Meters::fmt( $last->reading_value ) . ' ' . $meter->unit . ' (am ' . date_i18n( 'd.m.Y', strtotime( $last->reading_date ) ) . '). ' . ( TB_Meters::backwards( $meter ) ? 'Dieser Zähler kann rückwärts laufen (Einspeisung), der neue Stand kann also auch niedriger sein.' : 'Der neue Stand ist normalerweise gleich oder höher.' ) . ' Nutze das nur zur Orientierung, lies aber ehrlich, was auf dem Foto steht.' . "\n";
        if ( ! empty( $meter->digits_int ) ) {
            $p .= 'Das Zählwerk hat genau ' . (int) $meter->digits_int . ' Stellen vor dem Komma (ganze Einheiten, meist schwarz/weiß). Danach können Nachkommastellen folgen (meist rot, kleiner oder durch Rahmen/Komma abgesetzt). '
                . 'Zähle die Ziffern sorgfältig von links: die ersten ' . (int) $meter->digits_int . ' Ziffern sind die ganze Zahl. ';
            $p .= ! empty( $meter->ignore_decimals ) ? 'Nachkommastellen interessieren nicht: gib nur die ganze Zahl aus den ' . (int) $meter->digits_int . " Vorkommastellen zurück, ohne Dezimalteil.\n" : "\n";
        } elseif ( ! empty( $meter->ignore_decimals ) ) $p .= "Nachkommastellen (meist rot oder abgesetzt) interessieren nicht: gib nur die ganze Zahl zurück.\n";
        $p .= "Regeln:\n"
            . "- Lies das Hauptzählwerk (Gesamtverbrauch). Bei Stromzählern mit mehreren Registern den Gesamtbezug in kWh (Zählwerk 1.8.0), nicht Tarife einzeln, nicht Einspeisung.\n"
            . "- Rollenzählwerk: schwarze/weiße Ziffern sind ganze Einheiten, rote Ziffern (oder Ziffern hinter dem Komma bzw. Trennstrich) sind Nachkommastellen.\n"
            . "- Gib den Wert mit Dezimalpunkt und ohne Tausendertrennzeichen an, z. B. 12345.678.\n"
            . "- Bist du dir bei einer Ziffer nicht sicher, setze confidence auf \"low\" oder \"medium\". Ist nichts sicher lesbar, gib value null zurück. Rate nicht.\n"
            . "Antworte AUSSCHLIESSLICH mit einem JSON-Objekt, ohne weiteren Text: {\"value\": \"12345.678\" oder null, \"confidence\": \"high\"|\"medium\"|\"low\", \"note\": \"kurzer deutscher Hinweis, z. B. welche Ziffern unsicher sind\"}";
        return $p;
    }

    // ── Antwort auswerten ─────────────────────────────────────────────

    /** Wertet die Textantwort des KI-Dienstes aus. Gibt [ 'value' => float|null, 'confidence' => …, 'note' => … ] oder WP_Error zurück. */
    public static function parse_reply( $text ) {
        $t = trim( (string) $text );
        $t = preg_replace( '/^```(?:json)?\s*|\s*```$/i', '', $t );
        if ( ( $s = strpos( $t, '{' ) ) === false || ( $e = strrpos( $t, '}' ) ) === false || $e < $s ) return new WP_Error( 'parse', 'Die Antwort des KI-Dienstes konnte nicht ausgewertet werden.' );
        $j = json_decode( substr( $t, $s, $e - $s + 1 ), true );
        if ( ! is_array( $j ) || ! array_key_exists( 'value', $j ) ) return new WP_Error( 'parse', 'Die Antwort des KI-Dienstes konnte nicht ausgewertet werden.' );
        $conf = in_array( $j['confidence'] ?? '', [ 'high', 'medium', 'low' ], true ) ? $j['confidence'] : 'low';
        $note = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( (string) ( $j['note'] ?? '' ) ) ) );
        $value = null;
        if ( $j['value'] !== null && $j['value'] !== '' ) {
            $value = TB_Meters::parse_value( (string) $j['value'] );
            if ( $value === null || $value < 0 || $value > 1.0E+12 ) { $value = null; $conf = 'low'; $note = trim( $note . ' Der erkannte Wert war ungültig.' ); }
        }
        return [ 'value' => $value, 'confidence' => $conf, 'note' => substr( $note, 0, 240 ) ];
    }

    // ── Bild vorbereiten ──────────────────────────────────────────────

    private static function prepare_image( $path ) {
        $info = @getimagesize( $path );
        $mimes = [ IMAGETYPE_JPEG => 'image/jpeg', IMAGETYPE_PNG => 'image/png', IMAGETYPE_WEBP => 'image/webp' ];
        if ( ! $info || ! isset( $mimes[ $info[2] ] ) ) return new WP_Error( 'type', 'Bitte ein Foto im Format JPEG, PNG oder WebP verwenden.' );
        $mime = $mimes[ $info[2] ]; $data = null;
        if ( ( max( $info[0], $info[1] ) > 1568 || filesize( $path ) > 3.5 * 1048576 ) && function_exists( 'wp_get_image_editor' ) ) {
            $ed = wp_get_image_editor( $path );
            if ( ! is_wp_error( $ed ) ) {
                $ed->resize( 1568, 1568, false ); $ed->set_quality( 85 );
                $tmp = wp_tempnam( 'tbocr' ) . '.jpg';
                $saved = $ed->save( $tmp, 'image/jpeg' );
                if ( ! is_wp_error( $saved ) && is_file( $tmp ) ) { $data = file_get_contents( $tmp ); $mime = 'image/jpeg'; }
                @unlink( $tmp );
            }
        }
        if ( $data === null ) $data = file_get_contents( $path );
        if ( strlen( $data ) > 4.8 * 1048576 ) return new WP_Error( 'size', 'Das Foto ist für die Auswertung zu groß.' );
        return [ base64_encode( $data ), $mime ];
    }

    // ── Aufruf ────────────────────────────────────────────────────────

    /**
     * Sendet einen Aufruf an den gewählten Anbieter. $img = [ base64, mime ] oder null (nur Text).
     * Gibt den Antworttext oder WP_Error zurück.
     */
    private static function call( $img, $prompt, $purpose = 'read' ) {
        $p = self::provider();
        if ( $p === 'gemini' ) return self::call_gemini( $img, $prompt, $purpose );
        if ( $p === 'openai' ) return self::call_openai( $img, $prompt, $purpose );
        return self::call_anthropic( $img, $prompt, $purpose === 'test' ? 40 : 300 );
    }

    /** PDF → Bilder (erste Seiten) für Anbieter ohne PDF-Eingabe. Braucht die PHP-Erweiterung Imagick mit Ghostscript. */
    private static function pdf_to_images( $b64, $max_pages = 3 ) {
        if ( ! class_exists( 'Imagick' ) ) return new WP_Error( 'pdf', 'Dieser Anbieter liest keine PDF-Dateien direkt und auf dem Server ist Imagick nicht verfügbar. Bitte ein Foto oder einen Screenshot der Seite hochladen.' );
        try {
            $out = []; $raw = base64_decode( $b64 );
            for ( $i = 0; $i < $max_pages; $i++ ) {
                $im = new Imagick(); $im->setResolution( 150, 150 );
                try { $im->readImageBlob( $raw, 'doc.pdf[' . $i . ']' ); } catch ( Exception $e ) { if ( $i === 0 ) throw $e; break; }
                $im->setImageFormat( 'jpeg' ); $im->setImageCompressionQuality( 85 ); $im->setImageBackgroundColor( 'white' );
                $im = $im->mergeImageLayers( Imagick::LAYERMETHOD_FLATTEN );
                $out[] = [ base64_encode( $im->getImageBlob() ), 'image/jpeg' ]; $im->clear();
            }
            return $out ?: new WP_Error( 'pdf', 'Die PDF konnte nicht in Bilder umgewandelt werden.' );
        } catch ( Exception $e ) { return new WP_Error( 'pdf', 'Die PDF konnte nicht in Bilder umgewandelt werden (Ghostscript fehlt?). Bitte ein Foto hochladen.' ); }
    }

    /** Eigener Server mit OpenAI-kompatibler Schnittstelle (Ollama, LM Studio, vLLM …): POST {Adresse}/chat/completions. */
    private static function call_openai( $img, $prompt, $purpose = 'read' ) {
        $url = self::openai_url(); $model = self::openai_model();
        if ( $url === '' || $model === '' ) return new WP_Error( 'off', 'Eigener Server: Adresse und Modell fehlen.' );
        $content = [];
        if ( $img ) {
            $imgs = $img[1] === 'application/pdf' ? self::pdf_to_images( $img[0] ) : [ $img ];
            if ( is_wp_error( $imgs ) ) return $imgs;
            foreach ( $imgs as $im ) $content[] = [ 'type' => 'image_url', 'image_url' => [ 'url' => 'data:' . $im[1] . ';base64,' . $im[0] ] ];
        }
        $content[] = [ 'type' => 'text', 'text' => $prompt ];
        $body = [ 'model' => $model, 'temperature' => 0, 'max_tokens' => self::$max_override ?: ( $purpose === 'test' ? 40 : 600 ),
                  'messages' => [ [ 'role' => 'system', 'content' => self::$sys_override ?: self::SYSTEM ], [ 'role' => 'user', 'content' => $content ] ] ];
        $headers = [ 'content-type' => 'application/json' ];
        if ( self::openai_key() !== '' ) $headers['authorization'] = 'Bearer ' . self::openai_key();
        if ( function_exists( 'set_time_limit' ) ) @set_time_limit( 330 );
        $t0 = microtime( true );
        $res = wp_remote_post( $url . '/chat/completions', [ 'timeout' => 300, 'headers' => $headers, 'body' => wp_json_encode( $body ) ] );
        $ms = (int) round( ( microtime( true ) - $t0 ) * 1000 );
        if ( is_wp_error( $res ) ) {
            self::remember_call( 'openai', [ [ 'model' => $model, 'code' => 0, 'ms' => $ms, 'msg' => substr( $res->get_error_message(), 0, 200 ) ] ] );
            return new WP_Error( 'net', 'Der eigene KI-Server ist nicht erreichbar (' . $res->get_error_message() . ').' );
        }
        $code = (int) wp_remote_retrieve_response_code( $res );
        $json = json_decode( (string) wp_remote_retrieve_body( $res ), true );
        $emsg = is_array( $json['error'] ?? null ) ? (string) ( $json['error']['message'] ?? '' ) : (string) ( $json['error'] ?? '' );
        self::remember_call( 'openai', [ [ 'model' => $model, 'code' => $code, 'ms' => $ms, 'msg' => substr( wp_strip_all_tags( $emsg !== '' ? $emsg : ( $code === 200 ? 'OK' : '' ) ), 0, 200 ) ] ] );
        if ( $code !== 200 ) return new WP_Error( 'api_' . $code, 'Fehler vom eigenen KI-Server (HTTP ' . $code . ( $emsg !== '' ? ': ' . substr( wp_strip_all_tags( $emsg ), 0, 160 ) : '' ) . '). Stimmen Adresse, Modellname und – bei Bildern – ist es ein Modell mit Bilderkennung?' );
        $text = (string) ( $json['choices'][0]['message']['content'] ?? '' );
        if ( trim( $text ) === '' ) return new WP_Error( 'empty', 'Der eigene KI-Server hat keine auswertbare Antwort geliefert.' );
        return $text;
    }

    /** Claude-API (Anthropic Messages). */
    private static function call_anthropic( $img, $prompt, $max_tokens = 300 ) {
        $content = [];
        if ( $img ) $content[] = $img[1] === 'application/pdf'
            ? [ 'type' => 'document', 'source' => [ 'type' => 'base64', 'media_type' => 'application/pdf', 'data' => $img[0] ] ]
            : [ 'type' => 'image', 'source' => [ 'type' => 'base64', 'media_type' => $img[1], 'data' => $img[0] ] ];
        $content[] = [ 'type' => 'text', 'text' => $prompt ];
        $body = [ 'model' => self::model(), 'max_tokens' => self::$max_override ?: $max_tokens, 'temperature' => 0,
                  'system' => self::$sys_override ?: self::SYSTEM,
                  'messages' => [ [ 'role' => 'user', 'content' => $content ] ] ];
        $t0  = microtime( true );
        $res = wp_remote_post( self::API_URL, [ 'timeout' => 60, 'headers' => [ 'x-api-key' => self::anthropic_key(), 'anthropic-version' => '2023-06-01', 'content-type' => 'application/json' ], 'body' => wp_json_encode( $body ) ] );
        $ms  = (int) round( ( microtime( true ) - $t0 ) * 1000 );
        if ( is_wp_error( $res ) ) {
            self::remember_call( 'anthropic', [ [ 'model' => self::model(), 'code' => 0, 'ms' => $ms, 'msg' => substr( $res->get_error_message(), 0, 200 ) ] ] );
            return new WP_Error( 'net', 'Der KI-Dienst ist nicht erreichbar (' . $res->get_error_message() . ').' );
        }
        $code = (int) wp_remote_retrieve_response_code( $res );
        $json = json_decode( (string) wp_remote_retrieve_body( $res ), true );
        self::remember_call( 'anthropic', [ [ 'model' => self::model(), 'code' => $code, 'ms' => $ms, 'msg' => substr( wp_strip_all_tags( (string) ( $json['error']['message'] ?? ( $code === 200 ? 'OK' : '' ) ) ), 0, 200 ) ] ] );
        if ( $code !== 200 ) {
            $map = [ 401 => 'Der API-Schlüssel wurde abgelehnt. Bitte unter Einstellungen prüfen.', 403 => 'Der API-Schlüssel hat keine Berechtigung für diesen Dienst.', 404 => 'Das gewählte Modell ist nicht verfügbar. Bitte ein anderes wählen.',
                     429 => 'Das Limit beim KI-Anbieter ist erreicht. Bitte später erneut versuchen.', 529 => 'Der KI-Dienst ist gerade überlastet. Bitte gleich noch einmal versuchen.' ];
            $why = $map[ $code ] ?? ( $code >= 500 ? 'Der KI-Dienst hat gerade ein Problem (HTTP ' . $code . ').' : 'Fehler vom KI-Dienst (HTTP ' . $code . ( isset( $json['error']['message'] ) ? ': ' . substr( wp_strip_all_tags( (string) $json['error']['message'] ), 0, 160 ) : '' ) . ').' );
            return new WP_Error( 'api_' . $code, $why );
        }
        $text = '';
        foreach ( (array) ( $json['content'] ?? [] ) as $b ) if ( ( $b['type'] ?? '' ) === 'text' ) $text .= $b['text'] ?? '';
        return $text;
    }

    /**
     * Google Gemini API (generateContent). Schlüssel im Header x-goog-api-key (nicht in der Adresse,
     * damit er nicht in Server-Logs landet). maxOutputTokens großzügig, weil "denkende" Modelle
     * einen Teil davon intern verbrauchen; im Gratis-Tarif kostet das nichts.
     */
    private static function call_gemini( $img, $prompt, $purpose = 'read' ) {
        $parts = [];
        if ( $img ) $parts[] = [ 'inline_data' => [ 'mime_type' => $img[1], 'data' => $img[0] ] ];
        $parts[] = [ 'text' => $prompt ];
        $body = wp_json_encode( [
            'systemInstruction' => [ 'parts' => [ [ 'text' => self::$sys_override ?: self::SYSTEM ] ] ],
            'contents'          => [ [ 'role' => 'user', 'parts' => $parts ] ],
            'generationConfig'  => [ 'temperature' => 0, 'maxOutputTokens' => self::$max_override ?: ( $purpose === 'test' ? 512 : 2048 ), 'responseMimeType' => 'application/json' ],
        ] );
        if ( function_exists( 'set_time_limit' ) ) @set_time_limit( 150 );

        // Reihenfolge: eingestelltes Modell, danach bis zu zwei Ausweichmodelle (nur für diesen Aufruf, z. B. bei Überlastung)
        $primary = self::gemini_model();
        $queue = [ $primary ]; $tried = []; $log = []; $json = null; $code = 0; $used = $primary; $switched404 = false;
        while ( $queue ) {
            $model = array_shift( $queue );
            if ( isset( $tried[ $model ] ) ) continue;
            $tried[ $model ] = true;
            for ( $attempt = 1; $attempt <= 2; $attempt++ ) {
                [ $code, $json, $err ] = self::gemini_request( $model, $body, $log );
                if ( $err ) { self::remember_call( 'gemini', $log ); return $err; }           // Netzwerk: Google gar nicht erreicht
                if ( ! in_array( $code, [ 500, 503, 504 ], true ) || $attempt === 2 ) break;
                sleep( 2 );                                                                   // kurz warten, einmal wiederholen
            }
            $used = $model;
            if ( $code === 200 ) break;
            if ( $code === 404 && ! $switched404 ) {
                // Modell für diesen Schlüssel nicht (mehr) verfügbar: auf Dauer umstellen (Googles Empfehlung „use models/…“ bevorzugt)
                $switched404 = true;
                $list = self::fetch_gemini_models();
                if ( ! is_wp_error( $list ) && $list ) {
                    $hint = preg_match( '#use\s+models/([a-z0-9.\-]+)#i', (string) ( $json['error']['message'] ?? '' ), $mm ) ? strtolower( rtrim( $mm[1], '.' ) ) : '';
                    $cand = array_values( array_diff( $list, array_keys( $tried ) ) );
                    $next = ( $hint !== '' && in_array( $hint, $cand, true ) ) ? $hint : ( $cand[0] ?? '' );
                    if ( $next !== '' ) {
                        TB_Database::update_setting( 'meters_ocr_gemini_custom', '' );
                        TB_Database::update_setting( 'meters_ocr_gemini_model', $next );
                        if ( class_exists( 'TB_Audit' ) ) TB_Audit::log( 'update', 'meter', 0, 'KI-Modell automatisch gewechselt', [ 'von' => $model, 'nach' => $next ] );
                        array_unshift( $queue, $next );
                        continue;
                    }
                }
            }
            if ( in_array( $code, [ 429, 500, 503, 504 ], true ) && count( $tried ) < 3 ) {
                // Überlastet oder Kontingent dieses Modells erschöpft: ein anderes Modell versuchen (jedes Modell hat eigene Grenzen)
                foreach ( self::fallback_models( array_keys( $tried ) ) as $f ) $queue[] = $f;
                continue;
            }
            break;
        }
        self::remember_call( 'gemini', $log );
        if ( $code !== 200 ) {
            $e = self::gemini_error( $code, $json );
            $tm = implode( ', ', array_keys( $tried ) );
            return new WP_Error( $e->get_error_code(), $e->get_error_message() . ( count( $tried ) > 1 ? ' Versuchte Modelle: ' . $tm . '.' : ' Modell: ' . $tm . '.' ) );
        }

        if ( ! empty( $json['promptFeedback']['blockReason'] ) ) return new WP_Error( 'blocked', 'Google hat das Foto nicht ausgewertet (' . sanitize_text_field( $json['promptFeedback']['blockReason'] ) . ').' );
        $cand = $json['candidates'][0] ?? null;
        $text = '';
        foreach ( (array) ( $cand['content']['parts'] ?? [] ) as $p ) {
            if ( ! empty( $p['thought'] ) ) continue;            // interne Denk-Teile überspringen
            $text .= (string) ( $p['text'] ?? '' );
        }
        if ( trim( $text ) === '' ) {
            $why = (string) ( $cand['finishReason'] ?? '' );
            return new WP_Error( 'empty', $why === 'MAX_TOKENS'
                ? 'Die Antwort von Google war zu lang und wurde abgeschnitten. Bitte ein anderes Gemini-Modell wählen.'
                : 'Google hat keine auswertbare Antwort geliefert' . ( $why !== '' ? ' (' . sanitize_text_field( $why ) . ')' : '' ) . '.' );
        }
        return $text;
    }

    /** Ein einzelner Aufruf bei Google. Gibt [ HTTP-Code, JSON, WP_Error|null ] zurück und schreibt einen Eintrag ins Protokoll $log. */
    private static function gemini_request( $model, $body, array &$log ) {
        if ( preg_match( '/^gemini-2\.5-flash/', $model ) ) {
            $b = json_decode( $body, true );
            $b['generationConfig']['thinkingConfig'] = [ 'thinkingBudget' => 512 ];
            $body = wp_json_encode( $b );
        }
        $t0  = microtime( true );
        $res = wp_remote_post( self::GEMINI_API_URL . rawurlencode( $model ) . ':generateContent', [ 'timeout' => 45, 'headers' => [ 'x-goog-api-key' => self::gemini_key(), 'content-type' => 'application/json' ], 'body' => $body ] );
        $ms  = (int) round( ( microtime( true ) - $t0 ) * 1000 );
        if ( is_wp_error( $res ) ) {
            $log[] = [ 'model' => $model, 'code' => 0, 'ms' => $ms, 'msg' => substr( $res->get_error_message(), 0, 200 ) ];
            return [ 0, null, new WP_Error( 'net', 'Google ist vom Server aus nicht erreichbar (' . $res->get_error_message() . '). Bitte den Hoster fragen, ob ausgehende Verbindungen zu generativelanguage.googleapis.com erlaubt sind.' ) ];
        }
        $code = (int) wp_remote_retrieve_response_code( $res );
        $json = json_decode( (string) wp_remote_retrieve_body( $res ), true );
        $log[] = [ 'model' => $model, 'code' => $code, 'ms' => $ms, 'msg' => substr( wp_strip_all_tags( (string) ( $json['error']['message'] ?? ( $code === 200 ? 'OK' : '' ) ) ), 0, 200 ) ];
        return [ $code, $json, null ];
    }

    /** Ausweichmodelle: bekannte verfügbare Modelle (Flash vor Flash-Lite), sonst Googles „-latest“-Aliasse; ohne bereits versuchte. */
    private static function fallback_models( array $exclude ) {
        $list = self::gemini_available();
        if ( ! $list ) { $f = self::fetch_gemini_models(); $list = is_wp_error( $f ) ? [] : $f; }
        $list = array_merge( $list, [ 'gemini-flash-latest', 'gemini-flash-lite-latest' ] );
        $list = array_values( array_filter( array_unique( $list ), fn( $m ) => ! in_array( $m, $exclude, true ) && strpos( $m, 'pro' ) === false ) );
        return array_slice( $list, 0, 2 );
    }

    /** Merkt sich den letzten Aufruf (Anbieter, Zeit, Versuche mit Modell, HTTP-Code, Dauer, Meldung) für die Anzeige in den Einstellungen. */
    private static function remember_call( $provider, array $log ) {
        update_option( 'tb_ocr_last_call', [ 'provider' => $provider, 'time' => current_time( 'mysql' ), 'attempts' => array_slice( $log, -6 ) ], false );
    }

    /** Letzter Aufruf für die Diagnose-Anzeige (oder null). */
    public static function last_call() { $l = get_option( 'tb_ocr_last_call', null ); return is_array( $l ) ? $l : null; }

    /** Verständliche Fehlermeldung für Gemini-Fehler. */
    public static function gemini_error( $code, $json ) {
        $status = (string) ( $json['error']['status'] ?? '' );
        $msg    = substr( wp_strip_all_tags( (string) ( $json['error']['message'] ?? '' ) ), 0, 160 );
        if ( stripos( $msg, 'API key' ) !== false && ( $code === 400 || $code === 401 || $code === 403 ) ) return new WP_Error( 'api_key', 'Der Gemini-Schlüssel wurde abgelehnt. Bitte unter Einstellungen prüfen (Schlüssel aus Google AI Studio).' );
        if ( stripos( $msg, 'location is not supported' ) !== false || $status === 'FAILED_PRECONDITION' ) return new WP_Error( 'api_region', 'Google bietet den Dienst für diesen Server-Standort bzw. dieses Konto nicht an (' . $msg . ').' );
        $map = [
            401 => 'Der Gemini-Schlüssel wurde abgelehnt. Bitte unter Einstellungen prüfen.',
            403 => 'Der Gemini-Schlüssel hat keine Berechtigung (Gemini-API im Google-Projekt aktiviert?).',
            404 => 'Das Gemini-Modell ist für diesen Schlüssel nicht verfügbar' . ( $msg !== '' ? ' (' . $msg . ')' : '' ) . '. Bitte „Verfügbare Modelle abrufen“ klicken und eines auswählen.',
            429 => 'Das kostenlose Kontingent bei Google ist für den Moment erschöpft. Bitte später erneut versuchen oder den Stand von Hand eintragen.',
            500 => 'Bei Google ist ein interner Fehler aufgetreten' . ( $msg !== '' ? ' (' . $msg . ')' : '' ) . '. Bitte gleich noch einmal versuchen.',
            503 => 'Google meldet das Modell als überlastet' . ( $msg !== '' ? ' (' . $msg . ')' : '' ) . '. Das liegt an Google, nicht an der Verbindung. Bitte etwas später erneut versuchen oder ein anderes Modell wählen.',
            504 => 'Google hat nicht rechtzeitig geantwortet. Bitte gleich noch einmal versuchen.',
        ];
        $why = $map[ $code ] ?? ( $code >= 500 ? 'Der Google-Dienst hat gerade ein Problem (HTTP ' . $code . ').' : 'Fehler vom Google-Dienst (HTTP ' . $code . ( $msg !== '' ? ': ' . $msg : '' ) . ').' );
        return new WP_Error( 'api_' . $code, $why );
    }

    /** Liest den Zählerstand aus einer Bilddatei. Gibt [ value, value_text, confidence, note, warning ] oder WP_Error zurück. */
    public static function read_file( $path, $meter, $date = null ) {
        if ( ! self::enabled() ) return new WP_Error( 'off', 'Die automatische Auslesung ist nicht eingeschaltet.' );
        if ( ! $meter ) return new WP_Error( 'meter', 'Zähler nicht gefunden.' );
        if ( ! is_readable( $path ) ) return new WP_Error( 'file', 'Foto nicht lesbar.' );
        if ( self::used_today() >= self::daily_limit() ) return new WP_Error( 'limit', 'Das Tageslimit für die automatische Auslesung (' . self::daily_limit() . ') ist erreicht. Bitte den Stand von Hand eintragen oder morgen weitermachen.' );
        $img = self::prepare_image( $path );
        if ( is_wp_error( $img ) ) return $img;
        $key = 'tb_ocr_count_' . current_time( 'Ymd' );
        update_option( $key, self::used_today() + 1, false );   // vor dem Aufruf zählen (Kostenbremse)
        $text = self::call( $img, self::build_prompt( $meter, TB_Meters::last_reading( $meter->id ) ) );
        if ( is_wp_error( $text ) ) return $text;
        $r = self::parse_reply( $text );
        if ( is_wp_error( $r ) ) return $r;

        $warning = ''; $fixed = '';
        if ( $r['value'] !== null ) [ $r['value'], $fixed ] = self::fix_decimal( $meter, $r['value'], TB_Meters::last_reading( $meter->id ) );
        if ( $r['value'] !== null && ! empty( $meter->ignore_decimals ) ) $r['value'] = floor( $r['value'] );
        if ( $r['value'] === null ) {
            $warning = 'Der Stand ist auf dem Foto nicht sicher lesbar. Bitte von Hand eintragen.';
        } elseif ( $sus = self::suspicious( $meter, $r['value'], TB_Meters::last_reading( $meter->id ) ) ) {
            $warning = $sus; $r['confidence'] = 'low';   // auffällig → nie als „sicher“ anzeigen
        } else {
            if ( $msg = TB_Meters::check_value( $meter->id, $date ?: current_time( 'Y-m-d' ), $r['value'] ) ) $warning = $msg;
            elseif ( $fixed !== '' ) { $warning = $fixed; $r['confidence'] = 'medium'; }
            elseif ( $r['confidence'] !== 'high' ) $warning = 'Die Erkennung ist nicht ganz sicher. Bitte genau mit dem Foto vergleichen.';
        }
        return [ 'value' => $r['value'], 'value_text' => $r['value'] === null ? '' : TB_Meters::fmt( $r['value'] ), 'confidence' => $r['confidence'], 'note' => $r['note'], 'warning' => $warning ];
    }

    /**
     * Häufigster Lesefehler bei Rollenzählwerken: Die Ziffern stimmen, aber das Komma sitzt an der falschen Stelle
     * (z. B. 116197 + rote Nachkommastelle → „11.619,7“). Korrektur:
     * 1. Ist die Stellenzahl vor dem Komma eingestellt, werden die gelesenen Ziffern danach neu aufgeteilt.
     * 2. Sonst: Passt der Wert erst mit verschobenem Komma (×/÷ 10, 100, 1000) zum letzten Stand, wird er so übernommen.
     * Gibt [ Wert, Hinweis ] zurück (Hinweis leer, wenn nichts geändert wurde).
     */
    public static function fix_decimal( $meter, $value, $last ) {
        $orig = (float) $value;
        $txt  = rtrim( rtrim( number_format( $orig, 3, '.', '' ), '0' ), '.' );
        [ $ip, $dp ] = array_pad( explode( '.', $txt, 2 ), 2, '' );
        $note = fn( $v ) => sprintf( 'Komma automatisch korrigiert – die KI las %s, passend ist %s. Bitte mit dem Foto vergleichen.', TB_Meters::fmt( $orig ), TB_Meters::fmt( $v ) );
        $n = (int) ( $meter->digits_int ?? 0 );
        if ( $n > 0 && $dp !== '' && strlen( ltrim( $ip, '0' ) ?: '0' ) < $n && strlen( ltrim( $ip . $dp, '0' ) ) >= $n ) {
            $all = ltrim( $ip . $dp, '0' );
            $v = (float) ( substr( $all, 0, $n ) . ( strlen( $all ) > $n ? '.' . substr( $all, $n ) : '' ) );
            return [ $v, $note( $v ) ];
        }
        $lv = $last ? (float) $last->reading_value : 0;
        if ( $lv > 0 && $orig > 0 ) {
            $ratio = $orig / $lv;
            if ( $ratio < 0.5 || $ratio > 2 ) {
                $best = null; $bd = INF;
                foreach ( [ 10, 100, 1000, 0.1, 0.01, 0.001 ] as $f ) {
                    $c = round( $orig * $f, 3 ); $q = $c / $lv;
                    if ( $q < 0.7 || $q > 1.5 ) continue;
                    if ( $n > 0 && strlen( (string) (int) floor( $c ) ) > $n ) continue;
                    $d = abs( log( $q ) ); if ( $d < $bd ) { $bd = $d; $best = $c; }
                }
                if ( $best !== null ) return [ $best, $note( $best ) ];
            }
        }
        return [ $orig, '' ];
    }

    /**
     * Prüft einen erkannten Wert auf typische Lesefehler (Komma an falscher Stelle, Ziffer verschluckt) – auch bei Zählern,
     * die rückwärts laufen dürfen: Stellenzahl laut Zählereinstellung und Größenordnung im Vergleich zum letzten Stand.
     * Gibt einen Warntext oder '' zurück.
     */
    public static function suspicious( $meter, $value, $last ) {
        $int_digits = strlen( (string) (int) floor( abs( (float) $value ) ) );
        if ( ! empty( $meter->digits_int ) && $int_digits > (int) $meter->digits_int ) {
            return sprintf( 'Der erkannte Wert hat %d Stellen vor dem Komma, der Zähler aber nur %d. Vermutlich falsch gelesen – bitte mit dem Foto vergleichen.', $int_digits, (int) $meter->digits_int );
        }
        if ( $last && (float) $last->reading_value > 0 ) {
            $ratio = (float) $value / (float) $last->reading_value;
            if ( $ratio < 0.5 || $ratio > 2 ) {
                return sprintf( 'Der erkannte Wert (%s) weicht stark vom letzten Stand (%s) ab – vermutlich ist das Komma oder eine Stelle verrutscht. Bitte genau mit dem Foto vergleichen.', TB_Meters::fmt( $value ), TB_Meters::fmt( $last->reading_value ) );
            }
        }
        return '';
    }

    /** Verbindungstest mit dem gewählten Anbieter (nur Text, kostet praktisch nichts). */
    public static function test_connection() {
        if ( self::api_key() === '' ) return new WP_Error( 'nokey', 'Für ' . self::provider_label() . ' ist noch kein API-Schlüssel eingetragen.' );
        $r = self::call( null, 'Antworte nur mit dem JSON {"value": null, "confidence": "low", "note": "ok"}', 'test' );
        return is_wp_error( $r ) ? $r : true;
    }
}
