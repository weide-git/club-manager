<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Geschützte Foto-Ablage (Zählerstände, später Mängel/Inventar).
 *
 * Dateien liegen in wp-content/uploads/tb-private/ (per .htaccess gesperrt, zufällige Dateinamen)
 * und werden nur über einen berechtigten Abruf (admin-post, Nonce) ausgeliefert. Es werden nur
 * JPEG/PNG/WebP akzeptiert (Prüfung am echten Dateiinhalt) und große Bilder verkleinert.
 */
class TB_Media {

    const MAX_BYTES = 10 * 1024 * 1024;
    const MAX_EDGE  = 1800;
    /** Fotogröße beim Speichern: [ längste Kante in Pixel, JPEG-Qualität, Bezeichnung ]. 'standard' = Verhalten wie bisher. */
    const LEVELS = [
        'standard' => [ 1800, 82, 'Standard (1800 Pixel) – wie bisher' ],
        'compact'  => [ 1280, 75, 'Sparsam (1280 Pixel) – empfohlen, Ziffern gut lesbar' ],
        'small'    => [ 1024, 70, 'Sehr sparsam (1024 Pixel) – kleinste Dateien' ],
    ];

    public static function level() { $l = (string) TB_Database::get_setting( 'media_photo_size', 'standard' ); return isset( self::LEVELS[ $l ] ) ? $l : 'standard'; }

    public static function init() {
        add_action( 'admin_post_tb_media', [ __CLASS__, 'handle_serve' ] );
    }

    public static function base_dir() {
        $u = wp_upload_dir();
        return trailingslashit( $u['basedir'] ) . 'tb-private';
    }

    public static function ensure_dir( $dir = null ) {
        $dir = $dir ?: self::base_dir();
        if ( ! is_dir( $dir ) ) wp_mkdir_p( $dir );
        $ht = $dir . '/.htaccess';
        if ( ! file_exists( $ht ) ) file_put_contents( $ht, "<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n    Order allow,deny\n    Deny from all\n</IfModule>\n" );
        if ( ! file_exists( $dir . '/index.php' ) ) file_put_contents( $dir . '/index.php', "<?php // Silence is golden.\n" );
        return is_dir( $dir ) && is_writable( $dir );
    }

    public static function get( $id ) {
        global $wpdb;
        return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}tb_media WHERE id = %d", $id ) );
    }

    public static function path( $row ) {
        return self::base_dir() . '/' . ltrim( $row->file, '/' );
    }

    public static function url( $id ) {
        return wp_nonce_url( admin_url( 'admin-post.php?action=tb_media&id=' . (int) $id ), 'tb_media_' . (int) $id );
    }

    /** Aus einem $_FILES-Eintrag speichern. $fallback_ts = Dateidatum des Geräts (Unix-Zeit), falls das Foto keine Aufnahmedaten enthält. Gibt die Medien-ID oder WP_Error zurück. */
    public static function save_upload( $file, $owner_type, $owner_id, $fallback_ts = null ) {
        if ( empty( $file ) || ! isset( $file['error'] ) || $file['error'] === UPLOAD_ERR_NO_FILE ) return 0;   // kein Foto = kein Fehler
        if ( $file['error'] !== UPLOAD_ERR_OK ) return new WP_Error( 'upload', 'Das Foto konnte nicht hochgeladen werden (Fehlercode ' . (int) $file['error'] . ').' );
        if ( ! is_uploaded_file( $file['tmp_name'] ) ) return new WP_Error( 'upload', 'Ungültiger Upload.' );
        return self::save_file( $file['tmp_name'], $file['name'] ?? 'foto', $owner_type, $owner_id, $fallback_ts );
    }

    /**
     * Speichert ein Dokument (DOCX oder TXT) in der geschützten Ablage, z. B. das Original eines hochgeladenen Protokolls.
     * DOCX wird als ZIP mit word/document.xml geprüft, TXT als lesbarer Text. Gibt die Medien-ID oder WP_Error zurück.
     */
    public static function save_document( $tmp, $orig_name, $owner_type, $owner_id ) {
        global $wpdb;
        if ( ! is_readable( $tmp ) ) return new WP_Error( 'upload', 'Datei nicht lesbar.' );
        if ( filesize( $tmp ) > self::MAX_BYTES ) return new WP_Error( 'size', 'Die Datei ist zu groß (höchstens 10 MB).' );
        $ext = strtolower( pathinfo( (string) $orig_name, PATHINFO_EXTENSION ) );
        if ( $ext === 'docx' ) {
            if ( ! class_exists( 'ZipArchive' ) ) return new WP_Error( 'zip', 'Der Server kann keine DOCX-Dateien lesen (PHP-Erweiterung ZIP fehlt).' );
            $z = new ZipArchive();
            if ( $z->open( $tmp ) !== true || $z->locateName( 'word/document.xml' ) === false ) { if ( $z->filename ) $z->close(); return new WP_Error( 'type', 'Die Datei ist kein gültiges Word-Dokument (DOCX).' ); }
            $z->close();
            $mime = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';
        } elseif ( $ext === 'pdf' ) {
            if ( (string) file_get_contents( $tmp, false, null, 0, 5 ) !== '%PDF-' ) return new WP_Error( 'type', 'Die Datei ist kein gültiges PDF.' );
            $mime = 'application/pdf';
        } elseif ( $ext === 'txt' ) {
            $head = (string) file_get_contents( $tmp, false, null, 0, 4096 );
            if ( strpos( $head, "\0" ) !== false ) return new WP_Error( 'type', 'Die Datei ist keine Textdatei.' );
            $mime = 'text/plain';
        } else {
            return new WP_Error( 'type', 'Bitte eine PDF-, Word- (.docx) oder Textdatei (.txt) hochladen. Ältere .doc-Dateien vorher in Word als .docx speichern.' );
        }
        if ( ! self::ensure_dir() ) return new WP_Error( 'dir', 'Der Ablage-Ordner ist nicht beschreibbar.' );
        $sub = sanitize_key( $owner_type ) . '/' . date( 'Y' );
        wp_mkdir_p( self::base_dir() . '/' . $sub );
        $rel = $sub . '/' . wp_generate_password( 32, false ) . '.' . $ext;
        if ( ! copy( $tmp, self::base_dir() . '/' . $rel ) ) return new WP_Error( 'dir', 'Die Datei konnte nicht gespeichert werden.' );
        $wpdb->insert( $wpdb->prefix . 'tb_media', [
            'owner_type' => sanitize_key( $owner_type ), 'owner_id' => (int) $owner_id, 'file' => $rel,
            'original_name' => substr( sanitize_text_field( wp_basename( (string) $orig_name ) ), 0, 190 ), 'mime' => $mime, 'size' => filesize( self::base_dir() . '/' . $rel ),   // lesbarer Originalname (für die Anzeige); Download-Name wird beim Ausliefern bereinigt
            'created_by' => get_current_user_id() ?: null,
        ] );
        return (int) $wpdb->insert_id;
    }

    /** Dateitypen, die als Mail-Anhang übernommen und weitergeschickt werden dürfen (keine Programme/Skripte). */
    const MAIL_EXT = [ 'pdf' => 'application/pdf', 'doc' => 'application/msword', 'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'xls' => 'application/vnd.ms-excel', 'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'ppt' => 'application/vnd.ms-powerpoint',
        'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation', 'odt' => 'application/vnd.oasis.opendocument.text', 'ods' => 'application/vnd.oasis.opendocument.spreadsheet',
        'txt' => 'text/plain', 'csv' => 'text/csv', 'ics' => 'text/calendar', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif', 'webp' => 'image/webp' ];

    /**
     * Speichert Dateiinhalt (z. B. einen Mail-Anhang) unverändert in der geschützten Ablage. Nur Typen aus MAIL_EXT.
     * Gibt die Medien-ID oder WP_Error zurück.
     */
    public static function save_blob( $data, $orig_name, $owner_type, $owner_id ) {
        global $wpdb;
        $ext = strtolower( pathinfo( (string) $orig_name, PATHINFO_EXTENSION ) );
        if ( ! isset( self::MAIL_EXT[ $ext ] ) ) return new WP_Error( 'type', 'Dateityp .' . $ext . ' wird nicht übernommen.' );
        if ( strlen( $data ) > 2 * self::MAX_BYTES ) return new WP_Error( 'size', 'Anhang zu groß.' );
        if ( ! self::ensure_dir() ) return new WP_Error( 'dir', 'Der Ablage-Ordner ist nicht beschreibbar.' );
        $sub = sanitize_key( $owner_type ) . '/' . date( 'Y' );
        wp_mkdir_p( self::base_dir() . '/' . $sub );
        $rel = $sub . '/' . wp_generate_password( 32, false ) . '.' . $ext;
        if ( file_put_contents( self::base_dir() . '/' . $rel, $data ) === false ) return new WP_Error( 'dir', 'Datei konnte nicht gespeichert werden.' );
        $wpdb->insert( $wpdb->prefix . 'tb_media', [ 'owner_type' => sanitize_key( $owner_type ), 'owner_id' => (int) $owner_id, 'file' => $rel,
            'original_name' => substr( sanitize_text_field( wp_basename( (string) $orig_name ) ), 0, 190 ), 'mime' => self::MAIL_EXT[ $ext ], 'size' => strlen( $data ), 'created_by' => get_current_user_id() ?: null ] );
        return (int) $wpdb->insert_id;
    }

    /** Prüft und speichert eine Bilddatei (auch direkt aufrufbar, z.B. für Tests und Importe). */
    public static function save_file( $tmp, $orig_name, $owner_type, $owner_id, $fallback_ts = null ) {
        global $wpdb;
        if ( ! is_readable( $tmp ) ) return new WP_Error( 'upload', 'Datei nicht lesbar.' );
        if ( filesize( $tmp ) > self::MAX_BYTES ) return new WP_Error( 'size', 'Das Foto ist zu groß (höchstens 10 MB).' );
        $info = @getimagesize( $tmp );
        $types = [ IMAGETYPE_JPEG => [ 'image/jpeg', 'jpg' ], IMAGETYPE_PNG => [ 'image/png', 'png' ], IMAGETYPE_WEBP => [ 'image/webp', 'webp' ] ];
        if ( ! $info || ! isset( $types[ $info[2] ] ) ) return new WP_Error( 'type', 'Bitte ein Foto im Format JPEG, PNG oder WebP hochladen.' );
        [ $mime, $ext ] = $types[ $info[2] ];

        if ( ! self::ensure_dir() ) return new WP_Error( 'dir', 'Der Foto-Ordner ist nicht beschreibbar.' );
        $sub = sanitize_key( $owner_type ) . '/' . date( 'Y' );
        wp_mkdir_p( self::base_dir() . '/' . $sub );
        // Aufnahmezeitpunkt VOR dem Verkleinern ermitteln (aus den Foto-Metadaten, sonst Dateidatum des Geräts)
        $taken = self::exif_taken_at( $tmp ); $src = $taken ? 'exif' : '';
        if ( ! $taken && $fallback_ts && $fallback_ts >= strtotime( '2000-01-01' ) && $fallback_ts <= time() + DAY_IN_SECONDS ) { $taken = date( 'Y-m-d H:i:s', (int) $fallback_ts ); $src = 'file'; }
        $rel  = $sub . '/' . wp_generate_password( 32, false ) . '.' . $ext;
        $dest = self::base_dir() . '/' . $rel;
        if ( ! copy( $tmp, $dest ) ) return new WP_Error( 'dir', 'Das Foto konnte nicht gespeichert werden.' );

        // Fotos verkleinern (spart Platz, bleibt als Beleg gut lesbar); Stufe unter Zählerstände → Einstellungen & Fotos
        $small = self::shrink( $dest, $mime, null, $src === 'exif' ? $taken : null );
        if ( $small ) { $dest = $small['path']; $mime = $small['mime']; $rel = $sub . '/' . basename( $dest ); }
        $wpdb->insert( $wpdb->prefix . 'tb_media', [
            'owner_type' => sanitize_key( $owner_type ), 'owner_id' => (int) $owner_id, 'file' => $rel,
            'original_name' => substr( sanitize_file_name( $orig_name ), 0, 190 ), 'mime' => $mime, 'size' => filesize( $dest ),
            'taken_at' => $taken, 'taken_source' => $src,
            'created_by' => get_current_user_id() ?: null,
        ] );
        return (int) $wpdb->insert_id;
    }

    /**
     * Verkleinert ein gespeichertes Foto nach der gewählten Stufe. Bei „Standard“ nur, wenn es größer als 1800 Pixel ist
     * (wie bisher). Bei „Sparsam“/„Sehr sparsam“ wird zusätzlich als JPEG neu gespeichert (PNG/WebP werden zu JPEG),
     * aber nur übernommen, wenn das Ergebnis wirklich kleiner ist. Die Drehung laut Kamera wird dabei fest übernommen.
     * Gibt [ path, mime ] zurück, wenn sich die Datei geändert hat, sonst null.
     */
    public static function shrink( $path, $mime, $level = null, $taken_exif = null ) {
        if ( ! function_exists( 'wp_get_image_editor' ) || ! is_readable( $path ) ) return null;
        // Beweiswert erhalten: EXIF-Block (Aufnahmedatum, Kamera …) und Dateidatum des Originals merken
        $exif  = self::read_exif_segment( $path );
        $mtime = @filemtime( $path );
        $level = isset( self::LEVELS[ $level ] ) ? $level : self::level();
        [ $edge, $quality ] = self::LEVELS[ $level ];
        $info = @getimagesize( $path );
        if ( ! $info ) return null;
        $too_big = max( $info[0], $info[1] ) > $edge;
        if ( $level === 'standard' && ! $too_big ) return null;
        $ed = wp_get_image_editor( $path );
        if ( is_wp_error( $ed ) ) return null;
        $rotated = false;
        if ( method_exists( $ed, 'maybe_exif_rotate' ) ) { $r = $ed->maybe_exif_rotate(); $rotated = ( $r === true ); }
        if ( $too_big ) $ed->resize( $edge, $edge, false );
        $ed->set_quality( $quality );
        if ( $level === 'standard' ) {
            $ed->save( $path );
            self::restore_proof( $path, $exif, $rotated, $taken_exif, $mtime );
            clearstatcache( true, $path );
            return [ 'path' => $path, 'mime' => $mime ];
        }

        $new = preg_replace( '/\.(jpe?g|png|webp)$/i', '', $path ) . '.jpg';
        $tmp = $new . '.tmp.jpg';
        $saved = $ed->save( $tmp, 'image/jpeg' );
        if ( is_wp_error( $saved ) || ! is_file( $tmp ) ) { @unlink( $tmp ); return null; }
        self::restore_proof( $tmp, $exif, $rotated, $taken_exif, $mtime );
        clearstatcache();
        if ( ! $too_big && filesize( $tmp ) >= filesize( $path ) ) { @unlink( $tmp ); return null; }   // nichts gewonnen → Original behalten
        if ( $new !== $path ) @unlink( $path );
        if ( ! @rename( $tmp, $new ) ) { @unlink( $tmp ); return null; }
        if ( $mtime ) @touch( $new, $mtime );
        return [ 'path' => $new, 'mime' => 'image/jpeg' ];
    }

    // ── EXIF beim Verkleinern erhalten (reines PHP) ──────────────────────

    /**
     * Schreibt nach dem Verkleinern den originalen EXIF-Block zurück (bei gedrehtem Bild mit Ausrichtung „normal“),
     * oder – wenn das Original keinen hatte, aber das Aufnahmedatum aus dem Foto bekannt ist – einen kleinen EXIF-Block
     * mit genau diesem Datum. Setzt außerdem das Dateidatum auf das des Originals.
     */
    private static function restore_proof( $path, $exif, $rotated, $taken_exif, $mtime ) {
        if ( self::is_jpeg( $path ) ) {
            if ( $exif ) {
                if ( $rotated ) $exif = self::exif_set_orientation( $exif, 1 );
                self::write_exif_segment( $path, $exif );
            } elseif ( $taken_exif ) {
                self::write_exif_segment( $path, self::build_exif_segment( $taken_exif ) );
            }
        }
        if ( $mtime ) @touch( $path, $mtime );
    }

    private static function is_jpeg( $path ) { $fh = @fopen( $path, 'rb' ); if ( ! $fh ) return false; $h = fread( $fh, 2 ); fclose( $fh ); return $h === "\xFF\xD8"; }

    /** Liefert das komplette APP1-Exif-Segment (inkl. Marker FFE1 und Länge) eines JPEG oder null. */
    public static function read_exif_segment( $path ) {
        $d = (string) @file_get_contents( $path, false, null, 0, 262144 );
        if ( substr( $d, 0, 2 ) !== "\xFF\xD8" ) return null;
        $pos = 2; $len = strlen( $d );
        while ( $pos + 4 <= $len && $d[ $pos ] === "\xFF" ) {
            $marker = ord( $d[ $pos + 1 ] );
            if ( $marker === 0xD9 || $marker === 0xDA ) break;
            $size = unpack( 'n', substr( $d, $pos + 2, 2 ) )[1];
            if ( $marker === 0xE1 && substr( $d, $pos + 4, 6 ) === "Exif\0\0" ) return $pos + 2 + $size <= $len ? substr( $d, $pos, 2 + $size ) : null;
            $pos += 2 + $size;
        }
        return null;
    }

    /** Setzt ein APP1-Exif-Segment direkt hinter den Dateianfang (vorhandene Exif-Segmente werden ersetzt). */
    private static function write_exif_segment( $path, $seg ) {
        $d = (string) @file_get_contents( $path );
        if ( substr( $d, 0, 2 ) !== "\xFF\xD8" || strlen( $seg ) < 12 || strlen( $seg ) > 65537 ) return false;
        $out = ''; $pos = 2; $len = strlen( $d );
        while ( $pos + 4 <= $len && $d[ $pos ] === "\xFF" ) {
            $marker = ord( $d[ $pos + 1 ] );
            if ( $marker === 0xD9 || $marker === 0xDA ) break;
            $size = unpack( 'n', substr( $d, $pos + 2, 2 ) )[1];
            if ( ! ( $marker === 0xE1 && substr( $d, $pos + 4, 6 ) === "Exif\0\0" ) ) $out .= substr( $d, $pos, 2 + $size );
            $pos += 2 + $size;
        }
        $result = "\xFF\xD8" . $seg . $out . substr( $d, $pos );
        return file_put_contents( $path, $result ) !== false;
    }

    /** Setzt den Ausrichtungs-Eintrag (0x0112) im ersten Bildverzeichnis. Das Segment wird nur verändert, nicht neu aufgebaut. */
    private static function exif_set_orientation( $seg, $value ) {
        $t0 = 10;                                     // FFE1 + Länge (4) + "Exif\0\0" (6)
        $order = substr( $seg, $t0, 2 ); if ( $order !== 'II' && $order !== 'MM' ) return $seg;
        $le = $order === 'II';
        $u16 = fn( $o ) => unpack( $le ? 'v' : 'n', substr( $seg, $t0 + $o, 2 ) )[1];
        $u32 = fn( $o ) => unpack( $le ? 'V' : 'N', substr( $seg, $t0 + $o, 4 ) )[1];
        $ifd = $u32( 4 ); if ( $t0 + $ifd + 2 > strlen( $seg ) ) return $seg;
        $n = min( $u16( $ifd ), 200 );
        for ( $i = 0; $i < $n; $i++ ) {
            $e = $ifd + 2 + $i * 12;
            if ( $t0 + $e + 12 > strlen( $seg ) ) break;
            if ( $u16( $e ) === 0x0112 ) return substr_replace( $seg, pack( $le ? 'v' : 'n', $value ), $t0 + $e + 8, 2 );
        }
        return $seg;
    }

    /** Baut einen minimalen Exif-Block mit Aufnahme-, Digitalisierungs- und Änderungszeit ('Y-m-d H:i:s'). */
    public static function build_exif_segment( $datetime ) {
        $ts = strtotime( $datetime ); if ( ! $ts ) return '';
        $dt = date( 'Y:m:d H:i:s', $ts ) . "\0";            // 20 Byte
        // TIFF-Kopf (II, 42, IFD0 bei 8) | IFD0: 2 Einträge | Exif-IFD: 2 Einträge | Daten
        $ifd0 = 8; $exif = $ifd0 + 2 + 2 * 12 + 4;          // 38
        $data = $exif + 2 + 2 * 12 + 4;                    // 68
        $t  = 'II' . pack( 'vV', 42, $ifd0 );
        $t .= pack( 'v', 2 );
        $t .= pack( 'vvVV', 0x0132, 2, 20, $data );        // DateTime
        $t .= pack( 'vvVV', 0x8769, 4, 1, $exif );         // Zeiger auf Exif-IFD
        $t .= pack( 'V', 0 );
        $t .= pack( 'v', 2 );
        $t .= pack( 'vvVV', 0x9003, 2, 20, $data + 20 );   // DateTimeOriginal
        $t .= pack( 'vvVV', 0x9004, 2, 20, $data + 40 );   // DateTimeDigitized
        $t .= pack( 'V', 0 );
        $t .= $dt . $dt . $dt;
        $body = "Exif\0\0" . $t;
        return "\xFF\xE1" . pack( 'n', strlen( $body ) + 2 ) . $body;
    }

    /**
     * Verkleinert vorhandene Fotos schrittweise (für den Knopf „Vorhandene Fotos jetzt verkleinern“).
     * Arbeitet $batch Fotos ab der Merkposition ab (nach einem Abbruch geht es dort weiter; nach Abschluss beginnt ein neuer Klick von vorn). Gibt [ processed, changed, saved_bytes, remaining ] zurück.
     */
    public static function shrink_existing( $owner_type, $batch = 15, $restart = false ) {
        global $wpdb;
        $t = $wpdb->prefix . 'tb_media'; $level = self::level();
        $cursor = $restart ? 0 : (int) get_option( 'tb_media_shrink_cursor_' . $level, 0 );
        $q = "SELECT * FROM {$t} WHERE owner_type = %s AND id > %d ORDER BY id ASC LIMIT %d";
        $rows = $wpdb->get_results( $wpdb->prepare( $q, sanitize_key( $owner_type ), $cursor, max( 1, (int) $batch ) ) );
        if ( ! $rows && $cursor > 0 ) { $cursor = 0; $rows = $wpdb->get_results( $wpdb->prepare( $q, sanitize_key( $owner_type ), 0, max( 1, (int) $batch ) ) ); }   // neuer Durchlauf nach Abschluss
        $changed = 0; $saved = 0; $repaired = 0;
        foreach ( $rows as $r ) {
            $cursor = (int) $r->id;
            $path = self::path( $r );
            if ( ! is_file( $path ) ) continue;
            $before = filesize( $path );
            $taken  = ( $r->taken_source ?? '' ) === 'exif' ? $r->taken_at : null;
            $res = self::shrink( $path, $r->mime, $level, $taken );
            if ( ! $res ) {
                // Nicht weiter verkleinerbar: Fehlt im Foto das Aufnahmedatum (z. B. aus Version 2.45.0–2.45.4 verkleinert), wieder eintragen
                if ( $taken && self::is_jpeg( $path ) && ! self::exif_taken_at( $path ) ) {
                    $mt = @filemtime( $path );
                    if ( self::write_exif_segment( $path, self::build_exif_segment( $taken ) ) ) {
                        if ( $mt ) @touch( $path, $mt );
                        clearstatcache( true, $path );
                        $wpdb->update( $t, [ 'size' => filesize( $path ) ], [ 'id' => (int) $r->id ] );
                        $repaired++;
                    }
                }
                continue;
            }
            clearstatcache( true, $res['path'] );
            $after = filesize( $res['path'] );
            $wpdb->update( $t, [ 'file' => dirname( $r->file ) . '/' . basename( $res['path'] ), 'mime' => $res['mime'], 'size' => $after ], [ 'id' => (int) $r->id ] );
            $changed++; $saved += max( 0, $before - $after );
        }
        update_option( 'tb_media_shrink_cursor_' . $level, $cursor, false );
        $remaining = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t} WHERE owner_type = %s AND id > %d", sanitize_key( $owner_type ), $cursor ) );
        return [ 'processed' => count( $rows ), 'changed' => $changed, 'saved_bytes' => $saved, 'repaired' => $repaired, 'remaining' => $remaining ];
    }

    public static function get_many( array $ids ) {
        global $wpdb;
        $ids = array_values( array_unique( array_filter( array_map( 'intval', $ids ) ) ) );
        if ( ! $ids ) return [];
        $out = [];
        foreach ( $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}tb_media WHERE id IN (" . implode( ',', $ids ) . ')' ) as $r ) $out[ (int) $r->id ] = $r;
        return $out;
    }

    // ── Aufnahmedatum aus den Foto-Metadaten (reines PHP, keine Erweiterung nötig) ──

    /** Liest das Aufnahmedatum (EXIF „DateTimeOriginal“) aus einem JPEG. Gibt 'Y-m-d H:i:s' oder null zurück. */
    public static function exif_taken_at( $path ) {
        $fh = @fopen( $path, 'rb' );
        if ( ! $fh ) return null;
        $d = (string) fread( $fh, 262144 );
        fclose( $fh );
        if ( substr( $d, 0, 2 ) !== "\xFF\xD8" ) return null;   // nur JPEG enthält EXIF in dieser Form
        $pos = 2; $len = strlen( $d );
        while ( $pos + 4 <= $len && $d[ $pos ] === "\xFF" ) {
            $marker = ord( $d[ $pos + 1 ] );
            if ( $marker === 0xD9 || $marker === 0xDA ) break;
            $size = unpack( 'n', substr( $d, $pos + 2, 2 ) )[1];
            if ( $marker === 0xE1 && substr( $d, $pos + 4, 6 ) === "Exif\0\0" ) return self::exif_from_tiff( substr( $d, $pos + 10, max( 0, $size - 8 ) ) );
            $pos += 2 + $size;
        }
        return null;
    }

    private static function exif_from_tiff( $t ) {
        if ( strlen( $t ) < 12 ) return null;
        $order = substr( $t, 0, 2 );
        if ( $order !== 'II' && $order !== 'MM' ) return null;
        $le  = $order === 'II';
        $u16 = fn( $o ) => ( $o + 2 <= strlen( $t ) ) ? unpack( $le ? 'v' : 'n', substr( $t, $o, 2 ) )[1] : 0;
        $u32 = fn( $o ) => ( $o + 4 <= strlen( $t ) ) ? unpack( $le ? 'V' : 'N', substr( $t, $o, 4 ) )[1] : 0;
        $find = function ( $ifd, $tag ) use ( $t, $u16, $u32 ) {
            if ( $ifd < 8 || $ifd + 2 > strlen( $t ) ) return null;
            $n = min( $u16( $ifd ), 200 );
            for ( $i = 0; $i < $n; $i++ ) {
                $e = $ifd + 2 + $i * 12;
                if ( $e + 12 > strlen( $t ) ) return null;
                if ( $u16( $e ) === $tag ) return [ 'type' => $u16( $e + 2 ), 'count' => $u32( $e + 4 ), 'value' => $u32( $e + 8 ) ];
            }
            return null;
        };
        $read = function ( $entry ) use ( $t ) {
            if ( ! $entry || $entry['type'] !== 2 || $entry['count'] < 19 ) return null;
            $s = substr( $t, $entry['value'], 19 );
            if ( ! preg_match( '/^(\d{4}):(\d{2}):(\d{2}) (\d{2}):(\d{2}):(\d{2})$/', $s, $m ) ) return null;
            $y = (int) $m[1];
            if ( $y < 2000 || $y > (int) date( 'Y' ) + 1 || ! checkdate( (int) $m[2], (int) $m[3], $y ) ) return null;
            return "$m[1]-$m[2]-$m[3] $m[4]:$m[5]:$m[6]";
        };
        $ifd0 = $u32( 4 );
        if ( $p = $find( $ifd0, 0x8769 ) ) {                     // Exif-Unterverzeichnis
            foreach ( [ 0x9003, 0x9004 ] as $tag ) if ( $r = $read( $find( $p['value'], $tag ) ) ) return $r;   // Aufnahme-/Digitalisierungszeit
        }
        return $read( $find( $ifd0, 0x0132 ) );                    // Änderungszeit als Notlösung
    }

    public static function delete( $id ) {
        global $wpdb;
        $row = self::get( $id );
        if ( ! $row ) return false;
        $p = self::path( $row );
        if ( is_file( $p ) ) @unlink( $p );
        $wpdb->delete( $wpdb->prefix . 'tb_media', [ 'id' => $row->id ] );
        // Verweise bereinigen, damit keine toten Foto-Links entstehen (der Messwert selbst bleibt bestehen)
        if ( $row->owner_type === 'meter_reading' ) $wpdb->update( $wpdb->prefix . 'tb_meter_readings', [ 'photo_id' => null ], [ 'photo_id' => $row->id ] );
        if ( $row->owner_type === 'inventory_item' ) $wpdb->update( $wpdb->prefix . 'tb_inventory_items', [ 'photo_id' => null ], [ 'photo_id' => $row->id ] );
        if ( $row->owner_type === 'inventory_event' ) $wpdb->update( $wpdb->prefix . 'tb_inventory_events', [ 'photo_id' => null ], [ 'photo_id' => $row->id ] );
        return true;
    }

    /** Wer darf ein Foto dieses Besitzer-Typs sehen? (Administratoren immer) */
    public static function can_view( $row ) {
        if ( current_user_can( 'administrator' ) ) return true;
        $map = [ 'meter_reading' => 'tb_manage_meters', 'defect' => 'tb_manage_defects', 'inventory_item' => 'tb_manage_inventory', 'inventory_event' => 'tb_manage_inventory', 'inventory_doc' => 'tb_manage_inventory', 'inventory_invoice' => 'tb_manage_inventory', 'minutes_file' => 'tb_manage_minutes', 'minutes_attachment' => 'tb_manage_minutes', 'document_file' => 'tb_manage_documents', 'inbox' => 'tb_send_emails', 'inbox_inline' => 'tb_send_emails', 'bank_tx' => 'tb_manage_finance' ];
        if ( $row->owner_type === 'bank_ai_receipt' ) return TB_Roles::user_can( 'tb_manage_finance' );   // noch nicht übernommene Belege: nur Kassierer
        if ( $row->owner_type === 'bank_tx' && TB_Roles::user_can( 'tb_view_finance' ) ) return true;   // Kassenprüfer dürfen Belege ansehen
        return isset( $map[ $row->owner_type ] ) && TB_Roles::user_can( $map[ $row->owner_type ] );
    }

    public static function handle_serve() {
        $id = absint( $_GET['id'] ?? 0 );
        check_admin_referer( 'tb_media_' . $id );
        $row = self::get( $id );
        if ( ! $row || ! self::can_view( $row ) ) wp_die( 'Keine Berechtigung.', '', [ 'response' => 403 ] );
        $p = self::path( $row );
        if ( ! is_file( $p ) ) wp_die( 'Datei nicht mehr vorhanden.', '', [ 'response' => 404 ] );
        nocache_headers();
        header( 'Content-Type: ' . $row->mime );
        header( 'Content-Length: ' . filesize( $p ) );
        header( 'X-Content-Type-Options: nosniff' );
        // Bilder und PDF anzeigen, andere Dokumente herunterladen
        header( 'Content-Disposition: ' . ( strpos( (string) $row->mime, 'image/' ) === 0 || $row->mime === 'application/pdf' ? 'inline' : 'attachment' ) . '; filename="' . sanitize_file_name( $row->original_name ?: 'datei' ) . '"' );
        readfile( $p );
        exit;
    }

    /** Löscht Fotos eines Besitzer-Typs, die älter als $years Jahre sind (die zugehörigen Datensätze bleiben bestehen). Gibt die Anzahl zurück. */
    public static function purge_older_than( $years, $owner_type ) {
        global $wpdb;
        $cut  = date( 'Y-m-d H:i:s', strtotime( '-' . max( 1, (int) $years ) . ' years', strtotime( current_time( 'mysql' ) ) ) );
        $rows = $wpdb->get_results( $wpdb->prepare( "SELECT id FROM {$wpdb->prefix}tb_media WHERE owner_type = %s AND created_at < %s", sanitize_key( $owner_type ), $cut ) );
        foreach ( $rows as $r ) self::delete( $r->id );
        return count( $rows );
    }

    /** Packt Fotos + CSV in eine ZIP-Datei. $items: Liste von [ media_id, Dateiname im ZIP ]. */
    public static function build_zip( array $items, $csv, $zip_path ) {
        if ( ! class_exists( 'ZipArchive' ) ) return new WP_Error( 'zip', 'Die PHP-Erweiterung ZipArchive fehlt auf dem Server.' );
        $zip = new ZipArchive();
        if ( $zip->open( $zip_path, ZipArchive::CREATE | ZipArchive::OVERWRITE ) !== true ) return new WP_Error( 'zip', 'ZIP-Datei konnte nicht erstellt werden.' );
        $zip->addFromString( 'Zaehlerstaende.csv', "\xEF\xBB\xBF" . $csv );
        $names = [];
        foreach ( $items as [ $mid, $name ] ) {
            $row = self::get( $mid );
            if ( ! $row || ! is_file( self::path( $row ) ) ) continue;
            $ext = pathinfo( $row->file, PATHINFO_EXTENSION );
            $base = preg_replace( '/[^A-Za-z0-9._-]+/', '_', $name );
            $n = $base; $i = 2;
            while ( isset( $names[ $n ] ) ) $n = $base . '_' . $i++;
            $names[ $n ] = true;
            $zip->addFile( self::path( $row ), 'Fotos/' . $n . '.' . $ext );
        }
        $zip->close();
        return true;
    }
}
