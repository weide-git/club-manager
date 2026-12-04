<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Zählerstände (Modul, Standard AUS): beliebig viele Zähler (Strom, Wasser, Gas, Wärme, Sonstiges),
 * Ablesungen mit Plausibilitätsprüfung und optionalem Foto-Beleg, Verbrauchsauswertung,
 * Zählerwechsel, optionale Schnittstelle für Home Assistant (Token je Zähler), monatliche
 * Erinnerung und automatische Bereinigung alter Fotos (nur Fotos, die Messwerte bleiben).
 */
class TB_Meters {

    const TYPES = [
        'electricity' => [ 'Strom', 'kWh' ], 'water' => [ 'Wasser', 'm³' ], 'gas' => [ 'Gas', 'm³' ],
        'heat' => [ 'Wärme', 'kWh' ], 'other' => [ 'Sonstiges', '' ],
    ];
    const KINDS = [ 'regular' => 'Ablesung', 'final' => 'Endstand alter Zähler', 'initial' => 'Anfangsstand neuer Zähler' ];

    public static function init() {
        add_action( 'rest_api_init',  [ __CLASS__, 'register_rest' ] );
        add_action( 'tb_reminder_cron', [ __CLASS__, 'daily' ] );
    }

    // ── Schalter & Einstellungen (alles Standard AUS) ─────────────────

    public static function active()               { return TB_Modules::enabled( 'meters' ); }
    public static function purge_enabled()        { return TB_Database::get_setting( 'meters_photo_purge_enabled', '0' ) === '1'; }
    public static function purge_years()          { return max( 1, min( 20, (int) TB_Database::get_setting( 'meters_photo_purge_years', 3 ) ) ); }
    public static function reminder_enabled()     { return TB_Database::get_setting( 'meters_reminder_enabled', '0' ) === '1'; }
    public static function reminder_day()         { return max( 1, min( 28, (int) TB_Database::get_setting( 'meters_reminder_day', 1 ) ) ); }
    public static function reminder_emails() {
        $out = [];
        foreach ( preg_split( '/[,;\s]+/', (string) TB_Database::get_setting( 'meters_reminder_emails', '' ) ) as $e ) if ( $e && is_email( $e ) ) $out[] = $e;
        return array_unique( $out );
    }

    // ── Zähler ────────────────────────────────────────────────────────

    public static function get_meters( $active_only = false ) {
        global $wpdb;
        return $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}tb_meters" . ( $active_only ? ' WHERE is_active = 1' : '' ) . ' ORDER BY sort_order, name' );
    }

    public static function get_meter( $id ) {
        global $wpdb;
        return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}tb_meters WHERE id = %d", $id ) );
    }

    public static function save_meter( array $d ) {
        global $wpdb;
        $id   = absint( $d['id'] ?? 0 );
        $type = isset( self::TYPES[ $d['type'] ?? '' ] ) ? $d['type'] : 'other';
        $name = trim( sanitize_text_field( $d['name'] ?? '' ) );
        if ( $name === '' ) return new WP_Error( 'name', 'Bitte einen Namen für den Zähler angeben.' );
        $unit  = trim( sanitize_text_field( $d['unit'] ?? '' ) ) ?: self::TYPES[ $type ][1];
        $price = trim( (string) ( $d['price_per_unit'] ?? '' ) );
        $row = [
            'name' => $name, 'type' => $type, 'unit' => substr( $unit, 0, 12 ),
            'location' => substr( sanitize_text_field( $d['location'] ?? '' ), 0, 150 ),
            'meter_number' => substr( sanitize_text_field( $d['meter_number'] ?? '' ), 0, 60 ),
            'price_per_unit' => $price === '' ? null : (float) str_replace( ',', '.', $price ),
            'photo_required' => ! empty( $d['photo_required'] ) ? 1 : 0,
            'allow_backwards' => ! empty( $d['allow_backwards'] ) ? 1 : 0,
            'digits_int' => ( $di = absint( $d['digits_int'] ?? 0 ) ) >= 1 && $di <= 12 ? $di : null,
            'ignore_decimals' => ! empty( $d['ignore_decimals'] ) ? 1 : 0,
            'notes' => sanitize_textarea_field( $d['notes'] ?? '' ),
            'is_active' => $id ? ( ! empty( $d['is_active'] ) ? 1 : 0 ) : 1,
        ];
        if ( $id ) { $wpdb->update( $wpdb->prefix . 'tb_meters', $row, [ 'id' => $id ] ); return $id; }
        $wpdb->insert( $wpdb->prefix . 'tb_meters', $row );
        return (int) $wpdb->insert_id;
    }

    public static function delete_meter( $id ) {
        global $wpdb;
        if ( (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}tb_meter_readings WHERE meter_id = %d", $id ) ) > 0 ) {
            return new WP_Error( 'has_readings', 'Zu diesem Zähler gibt es Ablesungen. Bitte stattdessen deaktivieren (die Werte bleiben für Auswertungen erhalten).' );
        }
        $wpdb->delete( $wpdb->prefix . 'tb_meters', [ 'id' => absint( $id ) ] );
        return true;
    }

    public static function set_token( $id, $on ) {
        global $wpdb;
        $token = $on ? wp_generate_password( 40, false ) : null;
        $wpdb->update( $wpdb->prefix . 'tb_meters', [ 'api_token' => $token ], [ 'id' => absint( $id ) ] );
        return $token;
    }

    // ── Ablesungen ────────────────────────────────────────────────────

    public static function get_reading( $id ) {
        global $wpdb;
        return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}tb_meter_readings WHERE id = %d", $id ) );
    }

    public static function readings( $meter_id, $limit = 0, $desc = false ) {
        global $wpdb;
        $sql = $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}tb_meter_readings WHERE meter_id = %d ORDER BY reading_date " . ( $desc ? 'DESC, id DESC' : 'ASC, id ASC' ), $meter_id );
        if ( $limit ) $sql .= ' LIMIT ' . (int) $limit;
        return $wpdb->get_results( $sql );
    }

    public static function parse_value( $raw ) {
        $s = trim( str_replace( [ ' ', "\u{00A0}", "'" ], '', (string) $raw ) );
        if ( strpos( $s, ',' ) !== false ) $s = str_replace( '.', '', $s );          // 116.197,4 → Punkt = Tausender
        elseif ( preg_match( '/^\d{1,3}(\.\d{3})+$/', $s ) ) $s = str_replace( '.', '', $s );   // 116.197 / 2.955 → Tausenderpunkte (deutsche Schreibweise)
        $s = str_replace( ',', '.', $s );
        return is_numeric( $s ) ? round( (float) $s, 3 ) : null;
    }

    /** Darf der Zähler rückwärts laufen (niedrigere Stände, negativer Verbrauch)? */
    public static function backwards( $meter ) {
        if ( ! is_object( $meter ) ) $meter = self::get_meter( (int) $meter );
        return $meter && ! empty( $meter->allow_backwards );
    }

    /** Prüft einen Stand gegen Vorgänger/Nachfolger. Gibt eine Fehlermeldung oder null zurück. */
    private static function plausibility( $meter_id, $date, $value, $kind, $exclude_id = 0 ) {
        global $wpdb;
        $meter = self::get_meter( (int) $meter_id );
        $back  = self::backwards( $meter );
        $hint  = ( $meter && $meter->type === 'electricity' ) ? ' Läuft dieser Stromzähler bei Einspeisung rückwärts, beim Zähler (Reiter „Zähler“ → Bearbeiten) das Häkchen „Zähler kann rückwärts laufen“ setzen.' : '';
        $t = $wpdb->prefix . 'tb_meter_readings';
        $prev = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t} WHERE meter_id = %d AND reading_date <= %s AND id <> %d ORDER BY reading_date DESC, id DESC LIMIT 1", $meter_id, $date, $exclude_id ) );
        $next = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t} WHERE meter_id = %d AND reading_date > %s AND id <> %d ORDER BY reading_date ASC, id ASC LIMIT 1", $meter_id, $date, $exclude_id ) );
        if ( $kind === 'initial' ) {
            if ( ! $prev || $prev->kind !== 'final' ) return 'Ein Anfangsstand setzt einen vorher erfassten Endstand des alten Zählers voraus.';
        } else {
            if ( $prev && $prev->kind === 'final' ) return 'Nach dem Endstand des alten Zählers bitte zuerst den Anfangsstand des neuen Zählers erfassen.';
            if ( ! $back && $prev && $value < (float) $prev->reading_value ) return sprintf( 'Der Stand (%s) ist niedriger als der vorherige Stand (%s vom %s). Bei einem Zählerwechsel bitte „Endstand alter Zähler“ und danach „Anfangsstand neuer Zähler“ erfassen.', self::fmt( $value ), self::fmt( (float) $prev->reading_value ), date_i18n( 'd.m.Y', strtotime( $prev->reading_date ) ) ) . $hint;
        }
        if ( ! $back && $next && $next->kind !== 'initial' && $value > (float) $next->reading_value ) return sprintf( 'Der Stand ist höher als der spätere Stand (%s vom %s). Bitte Werte prüfen.', self::fmt( (float) $next->reading_value ), date_i18n( 'd.m.Y', strtotime( $next->reading_date ) ) ) . $hint;
        return null;
    }

    public static function fmt( $v, $dec = 3 ) { return rtrim( rtrim( number_format( (float) $v, $dec, ',', '.' ), '0' ), ',' ); }

    /** Öffentliche Plausibilitätsprüfung für einen Stand (Meldung oder null) – z. B. für Vorschläge der automatischen Auslesung. */
    public static function check_value( $meter_id, $date, $value, $kind = 'regular' ) {
        return self::plausibility( (int) $meter_id, $date, (float) $value, $kind );
    }

    /** Neue Ablesung (manuell, mit optionalem Foto aus $_FILES['photo']) oder Schnittstelle. */
    public static function add_reading( $meter_id, array $in, $file = null, $source = 'manual', $media_id = 0 ) {
        global $wpdb;
        $meter = self::get_meter( $meter_id );
        if ( ! $meter || ! $meter->is_active ) return new WP_Error( 'meter', 'Zähler nicht gefunden oder deaktiviert.' );
        $date  = sanitize_text_field( $in['date'] ?? '' ) ?: current_time( 'Y-m-d' );
        $value = self::parse_value( $in['value'] ?? '' );
        $kind  = isset( self::KINDS[ $in['kind'] ?? '' ] ) ? $in['kind'] : 'regular';
        $note  = substr( sanitize_text_field( $in['note'] ?? '' ), 0, 255 );
        if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) return new WP_Error( 'date', 'Bitte ein gültiges Datum angeben.' );
        if ( $date > current_time( 'Y-m-d' ) ) return new WP_Error( 'future', 'Der Zählerstand kann nicht in der Zukunft liegen.' );
        if ( $value === null || $value < 0 ) return new WP_Error( 'value', 'Bitte einen gültigen Zählerstand angeben.' );
        if ( (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}tb_meter_readings WHERE meter_id = %d AND reading_date = %s AND reading_value = %f AND kind = %s", $meter_id, $date, $value, $kind ) ) ) {
            return new WP_Error( 'dup', 'Dieser Stand ist für das Datum bereits erfasst.' );
        }
        if ( $msg = self::plausibility( $meter_id, $date, $value, $kind ) ) return new WP_Error( 'plaus', $msg );
        // Sicherung gegen verrutschtes Komma (auch bei Zählern, die rückwärts laufen dürfen): stark abweichende Werte nur nach Bestätigung
        if ( $source === 'manual' && $kind === 'regular' && empty( $in['confirm_unusual'] ) && ( $prev = self::last_reading_before( $meter_id, $date ) ) && (float) $prev->reading_value > 0 ) {
            $q = $value / (float) $prev->reading_value;
            if ( $q < 0.5 || $q > 2 ) return new WP_Error( 'unusual', sprintf( 'Der Wert %1$s %3$s weicht stark vom vorherigen Stand (%2$s %3$s) ab – ist vielleicht das Komma verrutscht? Wenn er wirklich stimmt, bitte „Wert stimmt trotzdem“ ankreuzen und erneut speichern.', self::fmt( $value ), self::fmt( $prev->reading_value ), $meter->unit ) );
        }

        $has_file = $media_id || ( $file && isset( $file['error'] ) && $file['error'] !== UPLOAD_ERR_NO_FILE );
        if ( $meter->photo_required && ! $has_file && $source === 'manual' ) return new WP_Error( 'photo', 'Für diesen Zähler ist ein Foto als Beleg erforderlich.' );
        $photo_id = null;
        if ( $media_id ) {
            $photo_id = (int) $media_id;                                   // bereits hochgeladenes Foto (nachträgliche Erfassung)
        } elseif ( $has_file ) {
            $fb = isset( $in['photo_lm'] ) && ctype_digit( (string) $in['photo_lm'] ) ? (int) ( $in['photo_lm'] / 1000 ) : null;
            $photo_id = TB_Media::save_upload( $file, 'meter_reading', 0, $fb );
            if ( is_wp_error( $photo_id ) ) return $photo_id;
        }
        $wpdb->insert( $wpdb->prefix . 'tb_meter_readings', [
            'meter_id' => $meter_id, 'reading_date' => $date, 'reading_value' => $value, 'kind' => $kind, 'source' => $source,
            'photo_id' => $photo_id ?: null, 'note' => $note, 'created_by' => get_current_user_id() ?: null,
        ] );
        $rid = (int) $wpdb->insert_id;
        if ( $photo_id ) $wpdb->update( $wpdb->prefix . 'tb_media', [ 'owner_id' => $rid ], [ 'id' => $photo_id ] );
        TB_Audit::log( 'create', 'meter', $rid, $meter->name . ' ' . self::fmt( $value ) . ' ' . $meter->unit, [ 'Datum' => $date, 'Art' => self::KINDS[ $kind ], 'Quelle' => $source, 'Foto' => $photo_id ? 'ja' : 'nein' ] );
        return $rid;
    }

    // ── Nachträgliche Erfassung aus (alten) Fotos ─────────────────────

    /** Noch keiner Ablesung zugeordnete Fotos des angemeldeten Nutzers (Administratoren: alle). */
    public static function pending_media( array $ids ) {
        $out = [];
        foreach ( TB_Media::get_many( $ids ) as $m ) {
            if ( $m->owner_type !== 'meter_reading' || (int) $m->owner_id !== 0 ) continue;
            if ( ! current_user_can( 'administrator' ) && (int) $m->created_by !== get_current_user_id() ) continue;
            $out[ (int) $m->id ] = $m;
        }
        return $out;
    }

    const BACKFILL_MAX_PENDING = 100;

    /** Nimmt EIN Foto der nachträglichen Erfassung an (Einzel-Upload, damit nur die Größe je Foto zählt, nicht die Gesamtgröße). */
    public static function accept_backfill_upload( $file, $fallback_ts = null ) {
        global $wpdb;
        $own = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}tb_media WHERE owner_type = 'meter_reading' AND owner_id = 0 AND created_by = %d", get_current_user_id() ) );
        if ( $own >= self::BACKFILL_MAX_PENDING ) return new WP_Error( 'cap', 'Es warten bereits ' . self::BACKFILL_MAX_PENDING . ' Fotos auf die Zuordnung. Bitte diese zuerst bearbeiten.' );
        $r = TB_Media::save_upload( $file, 'meter_reading', 0, $fallback_ts );
        return $r ?: new WP_Error( 'file', 'Es wurde keine Datei übertragen.' );
    }

    // ── Fotos zu bestehenden Ablesungen ───────────────────────────────

    /** Ablesungen eines Zählers, zu denen noch kein Foto gespeichert ist (neueste zuerst). */
    public static function readings_without_photo( $meter_id, $limit = 300 ) {
        global $wpdb;
        return $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}tb_meter_readings WHERE meter_id = %d AND photo_id IS NULL ORDER BY reading_date DESC, id DESC LIMIT %d", $meter_id, $limit ) );
    }

    /** Verknüpft ein bereits hochgeladenes, noch freies Foto mit einer Ablesung (ersetzt ein vorhandenes nur für Administratoren). */
    public static function attach_media( $reading_id, $media_id ) {
        global $wpdb;
        $r = self::get_reading( $reading_id );
        $m = $media_id ? TB_Media::get( $media_id ) : null;
        if ( ! $r ) return new WP_Error( 'nf', 'Ablesung nicht gefunden.' );
        if ( ! $m || $m->owner_type !== 'meter_reading' || (int) $m->owner_id !== 0 ) return new WP_Error( 'media', 'Das Foto ist nicht (mehr) verfügbar.' );
        if ( $r->photo_id && ! current_user_can( 'administrator' ) ) return new WP_Error( 'has', 'Zu dieser Ablesung gibt es bereits ein Foto. Nur Administratoren können es ersetzen.' );
        $old = $r->photo_id ? (int) $r->photo_id : 0;
        $wpdb->update( $wpdb->prefix . 'tb_meter_readings', [ 'photo_id' => (int) $m->id ], [ 'id' => $r->id ] );
        $wpdb->update( $wpdb->prefix . 'tb_media', [ 'owner_id' => (int) $r->id ], [ 'id' => (int) $m->id ] );
        if ( $old ) TB_Media::delete( $old );
        $mt = self::get_meter( $r->meter_id );
        TB_Audit::log( 'update', 'meter', $r->id, ( $mt ? $mt->name : '' ) . ' ' . self::fmt( $r->reading_value ), [ 'Foto' => $old ? 'ersetzt' : 'nachgereicht' ] );
        return true;
    }

    /** Foto direkt zu einer bestehenden Ablesung hochladen ($file = $_FILES-Eintrag). */
    public static function attach_photo( $reading_id, $file, $fallback_ts = null ) {
        $r = self::get_reading( $reading_id );
        if ( ! $r ) return new WP_Error( 'nf', 'Ablesung nicht gefunden.' );
        if ( $r->photo_id && ! current_user_can( 'administrator' ) ) return new WP_Error( 'has', 'Zu dieser Ablesung gibt es bereits ein Foto. Nur Administratoren können es ersetzen.' );
        $mid = TB_Media::save_upload( $file, 'meter_reading', 0, $fallback_ts );
        if ( is_wp_error( $mid ) ) return $mid;
        if ( ! $mid ) return new WP_Error( 'file', 'Bitte ein Foto auswählen.' );
        $res = self::attach_media( $reading_id, $mid );
        if ( is_wp_error( $res ) ) TB_Media::delete( $mid );
        return $res;
    }

    public static function remove_photo( $reading_id ) {
        global $wpdb;
        $r = self::get_reading( $reading_id );
        if ( ! $r || ! $r->photo_id ) return false;
        TB_Media::delete( (int) $r->photo_id );   // bereinigt auch den Verweis in der Ablesung
        $mt = self::get_meter( $r->meter_id );
        TB_Audit::log( 'update', 'meter', $r->id, ( $mt ? $mt->name : '' ) . ' ' . self::fmt( $r->reading_value ), [ 'Foto' => 'entfernt' ] );
        return true;
    }

    /** Vorschlag für das Datum einer Ablesung aus dem Foto: [ 'Y-m-d' oder '', Quelle ('exif'|'file'|'') ]. */
    public static function suggested_date( $media ) {
        return $media && $media->taken_at ? [ substr( $media->taken_at, 0, 10 ), $media->taken_source ] : [ '', '' ];
    }

    /**
     * Speichert mehrere Ablesungen aus bereits hochgeladenen Fotos. $rows: [ media_id => [ date, value, note, discard ] ].
     * Die Zeilen werden nach Datum sortiert, damit die Plausibilitätsprüfung der Reihenfolge folgt.
     * Zeilen ohne Stand bleiben offen; Fehler werden je Zeile gemeldet, die übrigen werden trotzdem gespeichert.
     * Gibt [ 'saved' => n, 'errors' => [ media_id => Meldung ], 'pending' => [ media_id … ] ] zurück.
     */
    public static function backfill_save( $meter_id, array $rows ) {
        $pending = self::pending_media( array_keys( $rows ) );
        $saved = 0; $errors = [];
        foreach ( $rows as $mid => $r ) {
            if ( ! empty( $r['discard'] ) && isset( $pending[ (int) $mid ] ) ) { TB_Media::delete( (int) $mid ); unset( $pending[ (int) $mid ], $rows[ $mid ] ); }
        }
        uasort( $rows, fn( $a, $b ) => strcmp( (string) ( $a['date'] ?? '' ), (string) ( $b['date'] ?? '' ) ) ?: ( (float) self::parse_value( $a['value'] ?? 0 ) <=> (float) self::parse_value( $b['value'] ?? 0 ) ) );
        foreach ( $rows as $mid => $r ) {
            $mid = (int) $mid;
            if ( ! isset( $pending[ $mid ] ) ) continue;
            // Foto einer bereits vorhandenen Ablesung zuordnen (statt eine neue anzulegen)
            if ( ! empty( $r['attach'] ) ) {
                $target = self::get_reading( (int) $r['attach'] );
                if ( ! $target || (int) $target->meter_id !== (int) $meter_id ) { $errors[ $mid ] = 'Die gewählte Ablesung gehört nicht zu diesem Zähler.'; continue; }
                $res = self::attach_media( $target->id, $mid );
                if ( is_wp_error( $res ) ) $errors[ $mid ] = $res->get_error_message(); else { $saved++; unset( $pending[ $mid ] ); }
                continue;
            }
            if ( trim( (string) ( $r['value'] ?? '' ) ) === '' ) continue;
            $res = self::add_reading( $meter_id, [ 'date' => $r['date'] ?? '', 'value' => $r['value'], 'note' => $r['note'] ?? '' ], null, 'manual', $mid );
            if ( is_wp_error( $res ) ) $errors[ $mid ] = $res->get_error_message(); else { $saved++; unset( $pending[ $mid ] ); }
        }
        return [ 'saved' => $saved, 'errors' => $errors, 'pending' => array_keys( $pending ) ];
    }

    /** Abweichung (in Tagen) zwischen Foto-Aufnahmedatum und Datum der Ablesung – nur bei verlässlichem Aufnahmedatum (Foto-Metadaten) und ab mehr als 2 Tagen. */
    public static function photo_mismatch_days( $reading, $media ) {
        if ( ! $media || $media->taken_source !== 'exif' || ! $media->taken_at ) return 0;
        $diff = abs( (int) round( ( strtotime( $reading->reading_date ) - strtotime( substr( $media->taken_at, 0, 10 ) ) ) / 86400 ) );
        return $diff > 2 ? $diff : 0;
    }

    public static function update_reading( $id, array $in ) {
        global $wpdb;
        $r = self::get_reading( $id );
        if ( ! $r ) return new WP_Error( 'nf', 'Ablesung nicht gefunden.' );
        $date  = sanitize_text_field( $in['date'] ?? $r->reading_date );
        $value = self::parse_value( $in['value'] ?? $r->reading_value );
        if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) || $date > current_time( 'Y-m-d' ) ) return new WP_Error( 'date', 'Bitte ein gültiges Datum (nicht in der Zukunft) angeben.' );
        if ( $value === null || $value < 0 ) return new WP_Error( 'value', 'Bitte einen gültigen Zählerstand angeben.' );
        if ( $msg = self::plausibility( $r->meter_id, $date, $value, $r->kind, (int) $r->id ) ) return new WP_Error( 'plaus', $msg );
        $wpdb->update( $wpdb->prefix . 'tb_meter_readings', [ 'reading_date' => $date, 'reading_value' => $value, 'note' => substr( sanitize_text_field( $in['note'] ?? $r->note ), 0, 255 ) ], [ 'id' => $r->id ] );
        $m = self::get_meter( $r->meter_id );
        TB_Audit::log( 'update', 'meter', $r->id, ( $m ? $m->name : '' ) . ' (Ablesung geändert)', [ 'Stand' => [ self::fmt( $r->reading_value ), self::fmt( $value ) ], 'Datum' => [ $r->reading_date, $date ] ] );
        return true;
    }

    public static function delete_reading( $id ) {
        global $wpdb;
        $r = self::get_reading( $id );
        if ( ! $r ) return false;
        if ( $r->photo_id ) TB_Media::delete( $r->photo_id );
        $wpdb->delete( $wpdb->prefix . 'tb_meter_readings', [ 'id' => $r->id ] );
        $m = self::get_meter( $r->meter_id );
        TB_Audit::log( 'delete', 'meter', $r->id, ( $m ? $m->name : '' ) . ' ' . self::fmt( $r->reading_value ), [ 'Datum' => $r->reading_date ] );
        return true;
    }

    // ── Verbrauch ─────────────────────────────────────────────────────

    /** Intervalle zwischen aufeinanderfolgenden Ablesungen inkl. Auffälligkeiten ('drop' = Stand gefallen, 'reverse' = Rücklauf bei rückwärts laufendem Zähler, 'high' = auffällig hoch). */
    public static function intervals( $meter_id ) {
        $out = []; $prev = null; $back = self::backwards( $meter_id );
        foreach ( self::readings( $meter_id ) as $r ) {
            if ( $prev ) {
                $days = max( 1, (int) round( ( strtotime( $r->reading_date ) - strtotime( $prev->reading_date ) ) / 86400 ) );
                $skip = $r->kind === 'initial';
                $out[] = [ 'from' => $prev->reading_date, 'to' => $r->reading_date, 'days' => $days, 'reading_id' => (int) $r->id,
                           'consumption' => $skip ? 0.0 : (float) $r->reading_value - (float) $prev->reading_value, 'skip' => $skip, 'flag' => null ];
            }
            $prev = $r;
        }
        $rates = [];
        foreach ( $out as &$iv ) {
            if ( $iv['skip'] ) continue;
            if ( $iv['consumption'] < 0 ) { $iv['flag'] = $back ? 'reverse' : 'drop'; continue; }
            $rate = $iv['consumption'] / $iv['days'];
            if ( count( $rates ) >= 3 ) {
                $last = array_slice( $rates, -6 ); sort( $last );
                $med = $last[ intdiv( count( $last ), 2 ) ];
                if ( $med > 0 && $rate > 3 * $med ) $iv['flag'] = 'high';
            }
            $rates[] = $rate;
        }
        unset( $iv );
        return $out;
    }

    /** Verbrauch je Monat eines Jahres (gleichmäßig auf die Tage zwischen zwei Ablesungen verteilt). Bei rückwärts laufenden Zählern auch negativ. */
    public static function monthly( $meter_id, $year ) {
        $m = array_fill( 1, 12, 0.0 ); $back = self::backwards( $meter_id );
        foreach ( self::intervals( $meter_id ) as $iv ) {
            if ( $iv['skip'] || $iv['consumption'] == 0 || ( $iv['consumption'] < 0 && ! $back ) ) continue;
            $per_day = $iv['consumption'] / $iv['days'];
            for ( $d = 1; $d <= $iv['days']; $d++ ) {
                $ts = strtotime( $iv['from'] . ' +' . $d . ' day' );
                if ( (int) date( 'Y', $ts ) === (int) $year ) $m[ (int) date( 'n', $ts ) ] += $per_day;
            }
        }
        return $m;
    }

    public static function recent( $limit = 10 ) {
        global $wpdb;
        return $wpdb->get_results( $wpdb->prepare(
            "SELECT r.*, m.name, m.unit FROM {$wpdb->prefix}tb_meter_readings r JOIN {$wpdb->prefix}tb_meters m ON m.id = r.meter_id ORDER BY r.reading_date DESC, r.id DESC LIMIT %d", $limit ) );
    }

    /** [ Anzahl, Bytes ] der gespeicherten Zähler-Fotos. */
    public static function photo_stats() {
        global $wpdb;
        $r = $wpdb->get_row( "SELECT COUNT(*) c, COALESCE(SUM(size),0) b FROM {$wpdb->prefix}tb_media WHERE owner_type = 'meter_reading'" );
        return [ (int) $r->c, (int) $r->b ];
    }

    /** Letzte Ablesung am oder vor einem Datum (für die Prüfung einer neuen Ablesung). */
    public static function last_reading_before( $meter_id, $date ) {
        global $wpdb;
        return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}tb_meter_readings WHERE meter_id = %d AND reading_date <= %s ORDER BY reading_date DESC, id DESC LIMIT 1", $meter_id, $date ) );
    }

    public static function last_reading( $meter_id ) {
        $r = self::readings( $meter_id, 1, true );
        return $r ? $r[0] : null;
    }

    // ── Export ────────────────────────────────────────────────────────

    public static function csv( $meter_id = 0, $from = '', $to = '' ) {
        global $wpdb;
        $where = '1=1'; $vals = [];
        if ( $meter_id ) { $where .= ' AND r.meter_id = %d'; $vals[] = $meter_id; }
        if ( $from )     { $where .= ' AND r.reading_date >= %s'; $vals[] = $from; }
        if ( $to )       { $where .= ' AND r.reading_date <= %s'; $vals[] = $to; }
        $sql  = "SELECT r.*, m.name, m.unit, m.meter_number FROM {$wpdb->prefix}tb_meter_readings r JOIN {$wpdb->prefix}tb_meters m ON m.id = r.meter_id WHERE {$where} ORDER BY m.name, r.reading_date, r.id";
        $rows = $vals ? $wpdb->get_results( $wpdb->prepare( $sql, $vals ) ) : $wpdb->get_results( $sql );
        $q = fn( $v ) => '"' . str_replace( '"', '""', (string) $v ) . '"';
        $out = "Zähler;Zählernummer;Datum;Stand;Einheit;Art;Quelle;Notiz;Foto\n";
        foreach ( $rows as $r ) {
            $out .= implode( ';', [ $q( $r->name ), $q( $r->meter_number ), date( 'd.m.Y', strtotime( $r->reading_date ) ), self::fmt( $r->reading_value ), $q( $r->unit ),
                $q( self::KINDS[ $r->kind ] ?? $r->kind ), $q( $r->source ), $q( $r->note ), $r->photo_id ? 'ja' : 'nein' ] ) . "\n";
        }
        return [ $out, $rows ];
    }

    /** ZIP mit allen Fotos und der Ablesungsliste im Zeitraum (Standard: letzte drei Jahre). Gibt Pfad der ZIP-Datei oder WP_Error zurück. */
    public static function photo_zip( $meter_id = 0, $from = '', $to = '' ) {
        $to   = $to ?: current_time( 'Y-m-d' );
        $from = $from ?: date( 'Y-m-d', strtotime( '-3 years', strtotime( $to ) ) );
        [ $csv, $rows ] = self::csv( $meter_id, $from, $to );
        if ( ! $rows ) return new WP_Error( 'none', 'Im gewählten Zeitraum gibt es keine Ablesungen.' );
        $items = [];
        foreach ( $rows as $r ) if ( $r->photo_id ) $items[] = [ (int) $r->photo_id, $r->name . '_' . $r->reading_date . '_' . self::fmt( $r->reading_value ) ];
        $path = wp_tempnam( 'tb-zaehler.zip' );
        $res  = TB_Media::build_zip( $items, $csv, $path );
        return is_wp_error( $res ) ? $res : $path;
    }

    // ── Schnittstelle (z. B. Home Assistant / Shelly) ─────────────────

    public static function register_rest() {
        register_rest_route( 'tennis-booking/v1', '/meters/(?P<id>\d+)/reading', [
            'methods' => 'POST', 'callback' => [ __CLASS__, 'rest_reading' ], 'permission_callback' => '__return_true',
        ] );
    }

    public static function rest_reading( $request ) {
        $res = self::api_reading( (int) $request['id'], (string) ( $request->get_header( 'X-TB-Token' ) ?: $request->get_param( 'token' ) ), $request->get_param( 'value' ), $request->get_param( 'date' ), $request->get_param( 'note' ) );
        if ( is_wp_error( $res ) ) return new WP_Error( 'tb_meter_' . $res->get_error_code(), $res->get_error_message(), [ 'status' => (int) ( $res->get_error_data() ?: 400 ) ] );
        return new WP_REST_Response( $res, 200 );
    }

    /** Nimmt einen Stand per Schnittstelle an: ein Eintrag pro Tag (erneutes Senden am selben Tag aktualisiert ihn). */
    public static function api_reading( $meter_id, $token, $value, $date = null, $note = '' ) {
        global $wpdb;
        if ( ! self::active() ) return new WP_Error( 'off', 'Nicht verfügbar.', 404 );
        $meter = self::get_meter( $meter_id );
        if ( ! $meter || ! $meter->is_active || ! $meter->api_token || ! hash_equals( (string) $meter->api_token, (string) $token ) ) return new WP_Error( 'auth', 'Ungültiger Zähler oder Token.', 403 );
        $date = $date ?: current_time( 'Y-m-d' );
        $existing = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}tb_meter_readings WHERE meter_id = %d AND reading_date = %s AND source = 'api' AND kind = 'regular' ORDER BY id DESC LIMIT 1", $meter_id, $date ) );
        if ( $existing ) {
            $r = self::update_reading( $existing->id, [ 'date' => $date, 'value' => $value, 'note' => $note ?: $existing->note ] );
            return is_wp_error( $r ) ? new WP_Error( $r->get_error_code(), $r->get_error_message(), 422 ) : [ 'ok' => true, 'id' => (int) $existing->id, 'updated' => true ];
        }
        $id = self::add_reading( $meter_id, [ 'date' => $date, 'value' => $value, 'note' => $note ], null, 'api' );
        return is_wp_error( $id ) ? new WP_Error( $id->get_error_code(), $id->get_error_message(), 422 ) : [ 'ok' => true, 'id' => (int) $id, 'updated' => false ];
    }

    // ── Täglicher Lauf: Erinnerung + Foto-Bereinigung ─────────────────

    public static function daily() {
        if ( ! self::active() ) return;
        self::cleanup_pending_media();
        if ( self::purge_enabled() ) TB_Media::purge_older_than( self::purge_years(), 'meter_reading' );
        self::maybe_send_reminder();
    }

    /** Hochgeladene, aber nie zugeordnete Fotos (abgebrochene nachträgliche Erfassung) nach einem Tag entfernen. */
    public static function cleanup_pending_media() {
        global $wpdb;
        $cut  = date( 'Y-m-d H:i:s', strtotime( '-1 day', strtotime( current_time( 'mysql' ) ) ) );
        $rows = $wpdb->get_results( $wpdb->prepare( "SELECT id FROM {$wpdb->prefix}tb_media WHERE owner_type = 'meter_reading' AND owner_id = 0 AND created_at < %s", $cut ) );
        foreach ( $rows as $r ) TB_Media::delete( (int) $r->id );
        return count( $rows );
    }

    public static function maybe_send_reminder() {
        if ( ! self::reminder_enabled() || ! self::reminder_emails() ) return false;
        $today = current_time( 'Y-m-d' );
        if ( (int) date( 'j', strtotime( $today ) ) !== self::reminder_day() ) return false;
        $month = date( 'Y-m', strtotime( $today ) );
        if ( TB_Database::get_setting( 'meters_reminder_last', '' ) === $month ) return false;   // diesen Monat schon erinnert
        $lines = [];
        foreach ( self::get_meters( true ) as $m ) {
            $l = self::last_reading( $m->id );
            $lines[] = '- ' . $m->name . ( $m->location ? ' (' . $m->location . ')' : '' ) . ': ' . ( $l ? 'letzter Stand ' . self::fmt( $l->reading_value ) . ' ' . $m->unit . ' vom ' . date_i18n( 'd.m.Y', strtotime( $l->reading_date ) ) : 'noch keine Ablesung' );
        }
        if ( ! $lines ) return false;
        $ok = wp_mail( self::reminder_emails(), 'Erinnerung: Zählerstände ablesen – ' . get_bloginfo( 'name' ),
            "Bitte die Zählerstände ablesen und erfassen:\n\n" . implode( "\n", $lines ) . "\n\nErfassen: " . admin_url( 'admin.php?page=tennis-meters' ) . "\n" );
        if ( $ok ) TB_Database::update_setting( 'meters_reminder_last', $month );
        return (bool) $ok;
    }
}
