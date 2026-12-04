<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Posteingang für Rundmails (Standard AUS).
 *
 * Holt Mails aus dem Vereinspostfach (IMAP-Zugang aus den E-Mail-Einstellungen) ab – per Knopf oder stündlich –,
 * ohne sie dort zu verändern (nur lesend, nicht als gelesen markiert). Abgeholte Mails stehen unter
 * „E-Mail an Mitglieder → Posteingang“; per Knopfdruck wird eine Mail als normale Rundmail übernommen: Betreff
 * und Inhalt landen im Formular (Weiterleitungs-Kopf optional entfernt), eingebettete Bilder werden in die
 * Mediathek übernommen, Anhänge können ausgewählt werden. Versand dann wie gewohnt, auf Wunsch als BCC.
 */
class TB_Inbox {

    /** Platzhalter für eingebettete Bilder im gespeicherten HTML: PH + Medien-ID. */
    const PH = 'https://tb-inline.invalid/';

    public static function init() {
        add_action( 'tb_booking_hourly_cron', [ __CLASS__, 'hourly' ] );
        add_action( 'tb_cleanup_cron', [ __CLASS__, 'cleanup' ] );
    }

    public static function enabled()    { return TB_Modules::enabled( 'inbox' ); }   // braucht „E-Mail an Mitglieder“
    public static function auto_fetch() { return self::enabled() && TB_Database::get_setting( 'inbox_auto', '0' ) === '1'; }
    public static function folder()     { return trim( (string) TB_Database::get_setting( 'inbox_folder', 'INBOX' ) ) ?: 'INBOX'; }
    public static function days()       { return max( 1, min( 90, (int) TB_Database::get_setting( 'inbox_days', 14 ) ) ); }
    public static function keep_days()  { return max( 7, min( 730, (int) TB_Database::get_setting( 'inbox_keep_days', 60 ) ) ); }
    public static function allowed()    { return array_values( array_filter( array_map( fn( $x ) => strtolower( trim( $x ) ), preg_split( '/[,;\s]+/', (string) TB_Database::get_setting( 'inbox_allowed', '' ) ) ) ) ); }
    public static function mark_seen()  { return TB_Database::get_setting( 'inbox_mark_seen', '0' ) === '1'; }
    /** Löschen im Club Manager löscht auch im Postfach (Standard an – vom Vorstand so gewünscht). */
    public static function delete_on_server() { return TB_Database::get_setting( 'inbox_delete_server', '1' ) === '1'; }
    const PER_FETCH = 20;   // höchstens so viele neue Mails je Abruf (die neuesten zuerst)
    const PER_PAGE  = 20;   // Mails je Seite in der Liste

    public static function configured() { return trim( (string) TB_Database::get_setting( 'imap_host', '' ) ) !== '' && trim( (string) TB_Database::get_setting( 'smtp_username', '' ) ) !== ''; }

    /** Absender erlaubt? Leere Liste = alle. Einträge sind Adressen oder Domains (z. B. beispiel.de). */
    public static function sender_ok( $email ) {
        $list = self::allowed();
        if ( ! $list ) return true;
        $email = strtolower( $email ); $dom = substr( strrchr( $email, '@' ) ?: '', 1 );
        foreach ( $list as $a ) if ( $a === $email || ltrim( $a, '@' ) === $dom ) return true;
        return false;
    }

    public static function hourly() { if ( self::auto_fetch() ) self::fetch(); }

    // ── Abholen ───────────────────────────────────────────────────────

    /** Neue Mails abholen. Gibt [ neu, übersprungen, Fehlertext|'' ] zurück. */
    public static function fetch() {
        global $wpdb;
        if ( ! self::enabled() ) return [ 0, 0, 'Der Posteingang ist ausgeschaltet.' ];
        if ( ! self::configured() ) return [ 0, 0, 'Es ist kein Postfach eingerichtet (Verwaltung → Einstellungen → E-Mail: IMAP-Server und Zugangsdaten).' ];
        if ( function_exists( 'set_time_limit' ) ) @set_time_limit( 120 );
        $c = new TB_Imap_Client();
        if ( ! $c->connect( TB_Database::get_setting( 'imap_host', '' ), (int) TB_Database::get_setting( 'imap_port', 993 ), TB_Database::get_setting( 'imap_encryption', 'ssl' ) ) ) return [ 0, 0, $c->last_error ];
        if ( ! $c->login( TB_Database::get_setting( 'smtp_username', '' ), (string) TB_Database::get_setting( 'smtp_password', '' ) ) ) { $c->logout(); return [ 0, 0, $c->last_error ]; }
        $folder = self::folder();
        $uv = $c->select( $folder, self::mark_seen() );
        if ( $uv === false ) { $e = $c->last_error; $c->logout(); return [ 0, 0, $e ]; }
        $since = date( 'Y-m-d', strtotime( '-' . self::days() . ' days', current_time( 'timestamp' ) ) );
        $uids = $c->search_since( $since );
        $known = array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT uid FROM {$wpdb->prefix}tb_inbox WHERE folder = %s AND uidvalidity = %d", $folder, $uv ) ) );
        $new = 0; $skipped = 0; $errs = [];
        $todo = array_values( array_diff( $uids, $known ) ); sort( $todo );
        foreach ( array_reverse( array_slice( $todo, -self::PER_FETCH ) ) as $uid ) {   // die neuesten zuerst, höchstens PER_FETCH je Abruf
            $raw = $c->fetch_raw( $uid );
            if ( $raw === false ) { $errs[] = $c->last_error; continue; }
            $r = self::store( $raw, $folder, $uv, $uid );
            if ( is_wp_error( $r ) ) { $errs[] = $r->get_error_message(); continue; }
            if ( $r && self::mark_seen() && ! $c->mark_seen( $uid ) ) $errs[] = 'Mail konnte im Postfach nicht als gelesen markiert werden.';
            $r ? $new++ : $skipped++;
        }
        $left = max( 0, count( $todo ) - self::PER_FETCH );
        $c->logout();
        TB_Database::update_setting( 'inbox_last_fetch', current_time( 'mysql' ) );
        return [ $new, $skipped, $errs ? implode( ' ', array_unique( $errs ) ) : '', $left ];
    }

    /** Eine Rohnachricht speichern. Gibt die neue ID, 0 (Absender nicht erlaubt – nur vermerkt) oder WP_Error zurück. */
    public static function store( $raw, $folder = 'INBOX', $uv = 1, $uid = 0 ) {
        global $wpdb;
        $m = TB_Mime::parse( $raw );
        $ok = self::sender_ok( $m['from_email'] );
        $wpdb->insert( $wpdb->prefix . 'tb_inbox', [
            'folder' => substr( $folder, 0, 100 ), 'uidvalidity' => (int) $uv, 'uid' => (int) $uid ?: (int) ( microtime( true ) * 1000 ) % 2000000000,
            'message_id' => substr( $m['message_id'], 0, 255 ), 'from_name' => substr( sanitize_text_field( $m['from_name'] ), 0, 190 ), 'from_email' => substr( $m['from_email'], 0, 190 ),
            'subject' => substr( sanitize_text_field( $m['subject'] ), 0, 255 ), 'mail_date' => $m['date'],
            'body_html' => '', 'body_text' => $ok ? $m['text'] : '', 'status' => $ok ? 'new' : 'ignored', 'fetched_at' => current_time( 'mysql' ),
        ] );
        $id = (int) $wpdb->insert_id;
        if ( ! $id ) return new WP_Error( 'db', 'Mail konnte nicht gespeichert werden.' );
        if ( ! $ok ) return 0;
        // Eingebettete Bilder ablegen und im HTML durch einen Platzhalter ersetzen (https-Adresse, die kses nicht entfernt)
        $html = $m['html'];
        foreach ( $m['inline'] as $cid => $img ) {
            $mid = TB_Media::save_blob( $img['data'], $img['name'], 'inbox_inline', $id );
            if ( ! is_wp_error( $mid ) && $mid ) $html = str_ireplace( [ 'cid:' . $cid, 'cid:' . rawurlencode( $cid ) ], self::PH . $mid, $html );
        }
        foreach ( $m['attachments'] as $att ) TB_Media::save_blob( $att['data'], $att['name'], 'inbox', $id );   // nicht erlaubte Typen werden übergangen
        $wpdb->update( $wpdb->prefix . 'tb_inbox', [ 'body_html' => self::clean_html( $html, $m['text'] ) ], [ 'id' => $id ] );
        return $id;
    }

    /** HTML bereinigen: Kopf, Stile und Skripte weg, nur sichere Formatierung; ohne HTML aus dem Text erzeugen. */
    public static function clean_html( $html, $text = '' ) {
        if ( trim( (string) $html ) === '' ) return wpautop( esc_html( (string) $text ) );
        $html = preg_replace( '#<(head|style|script|title|xml|o:p)\b[^>]*>.*?</\1>#is', '', (string) $html );
        $html = preg_replace( '#<!--.*?-->#s', '', $html );
        if ( preg_match( '#<body[^>]*>(.*)</body>#is', $html, $b ) ) $html = $b[1];
        $html = wp_kses( $html, self::allowed_tags() );
        return trim( $html );
    }

    private static function allowed_tags() {
        $t = wp_kses_allowed_html( 'post' );
        $t['img'] = [ 'src' => true, 'alt' => true, 'width' => true, 'height' => true, 'style' => true ];
        foreach ( [ 'table', 'td', 'th', 'tr', 'div', 'span', 'p', 'font' ] as $tag ) $t[ $tag ] = array_merge( $t[ $tag ] ?? [], [ 'style' => true, 'align' => true, 'width' => true, 'bgcolor' => true, 'color' => true ] );
        return $t;
    }

    // ── Lesen, Übernehmen, Aufräumen ──────────────────────────────────

    public static function get( $id ) { global $wpdb; return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}tb_inbox WHERE id = %d", $id ) ); }

    private static function where( $status ) { return $status === 'open' ? "status IN ('new','read','used')" : ( $status === 'ignored' ? "status = 'ignored'" : ( $status === 'deleted' ? "status = 'deleted'" : "status = 'hidden'" ) ); }

    /** Eine Seite der Liste (neueste zuerst), PER_PAGE Mails je Seite. */
    public static function list( $status = 'open', $page = 1 ) {
        global $wpdb;
        $off = ( max( 1, (int) $page ) - 1 ) * self::PER_PAGE;
        return $wpdb->get_results( $wpdb->prepare( "SELECT id, from_name, from_email, subject, mail_date, status, campaign_id, used_at FROM {$wpdb->prefix}tb_inbox WHERE " . self::where( $status ) . " ORDER BY mail_date DESC, id DESC LIMIT %d OFFSET %d", self::PER_PAGE, $off ) );
    }

    public static function count( $status = 'open' ) { global $wpdb; return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}tb_inbox WHERE " . self::where( $status ) ); }

    public static function count_new() { global $wpdb; return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}tb_inbox WHERE status = 'new'" ); }

    public static function attachments( $id ) {
        global $wpdb;
        return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}tb_media WHERE owner_type = 'inbox' AND owner_id = %d ORDER BY id", $id ) );
    }

    /** HTML für die Anzeige im Backend (eingebettete Bilder über die geschützte Ablage). */
    public static function display_html( $row ) {
        // Als data:-Adresse eingebettet – die abgeschottete Vorschau schickt keine Anmeldung mit
        return preg_replace_callback( '#' . preg_quote( self::PH, '#' ) . '(\d+)#', function ( $m ) use ( $row ) {
            $md = TB_Media::get( (int) $m[1] );
            if ( ! $md || $md->owner_type !== 'inbox_inline' || (int) $md->owner_id !== (int) $row->id || (int) $md->size > 3145728 ) return '';
            $p = TB_Media::path( $md );
            return is_readable( $p ) ? 'data:' . $md->mime . ';base64,' . base64_encode( (string) file_get_contents( $p ) ) : '';
        }, (string) $row->body_html );
    }

    /** Betreff ohne „WG:“, „Fwd:“, „FW:“ (auch mehrfach). */
    public static function clean_subject( $s ) { return trim( preg_replace( '/^\s*((wg|fwd?|fw|wtrlt)\s*:\s*)+/iu', '', (string) $s ) ); }

    /**
     * Entfernt den Kopf einer weitergeleiteten Nachricht („---------- Forwarded message ---------“, „Von: … Gesendet: …
     * An: … Betreff: …“) und – falls vorhanden – den kurzen Text des Weiterleitenden darüber.
     */
    public static function strip_forward_header( $html ) {
        $start = '(?:-{2,}\s*)?(?:forwarded message|weitergeleitete nachricht|ursprüngliche nachricht|original message|begin forwarded message|anfang der weitergeleiteten (?:e-mail|nachricht))\s*(?:-{2,})?';
        $field = '(?:von|from|gesendet|sent|datum|date|an|to|cc|betreff|subject)\s*:';
        $brk = '(?:<br\s*/?>|</p>|</div>|\n)';
        // 1) Gmail/Thunderbird/Apple: Kennzeile + Kopfzeilen
        $out = preg_replace( '#^.*?' . $start . '.*?(?:' . $field . '(?:(?!' . $brk . ').)*' . $brk . '\s*(?:<[^>]+>\s*)*){2,8}#isu', '', $html, 1, $n );
        if ( ! $n ) {
            // 2) Outlook: Block „Von: … Gesendet: … An: … Betreff: …“ ohne Kennzeile
            $out = preg_replace( '#^.*?(?:<b>\s*)?(?:von|from)\s*:\s*(?:</b>)?.*?(?:betreff|subject)\s*:(?:(?!' . $brk . ').)*' . $brk . '#isu', '', $html, 1, $n );
        }
        return $n ? trim( $out ) : $html;
    }

    /**
     * Für das Rundmail-Formular vorbereiten: Betreff, Inhalt (Bilder in die Mediathek, damit sie bei den Mitgliedern
     * angezeigt werden), Anhänge. Gibt [ subject, content, attachments[] ] zurück.
     */
    public static function prepare_compose( $row, $strip = true ) {
        $html = (string) $row->body_html;
        if ( $strip ) $html = self::strip_forward_header( $html );
        $html = preg_replace_callback( '#' . preg_quote( self::PH, '#' ) . '(\d+)#', function ( $m ) use ( $row ) {
            $url = self::publish_inline( (int) $m[1], $row );
            return $url ? esc_url( $url ) : '';
        }, $html );
        return [ 'subject' => self::clean_subject( $row->subject ), 'content' => $html, 'attachments' => self::attachments( $row->id ) ];
    }

    /** Eingebettetes Bild in die Mediathek kopieren (einmal je Bild) und dessen öffentliche Adresse liefern. */
    private static function publish_inline( $media_id, $row ) {
        $m = TB_Media::get( $media_id );
        if ( ! $m || $m->owner_type !== 'inbox_inline' || (int) $m->owner_id !== (int) $row->id ) return '';
        $done = get_option( 'tb_inbox_pub_' . $media_id );
        if ( $done && ( $u = wp_get_attachment_url( (int) $done ) ) ) return $u;
        require_once ABSPATH . 'wp-admin/includes/file.php'; require_once ABSPATH . 'wp-admin/includes/media.php'; require_once ABSPATH . 'wp-admin/includes/image.php';
        $tmp = wp_tempnam( $m->original_name ); copy( TB_Media::path( $m ), $tmp );
        $att = media_handle_sideload( [ 'name' => sanitize_file_name( $m->original_name ), 'tmp_name' => $tmp ], 0, 'Rundmail: ' . $row->subject );
        if ( is_wp_error( $att ) ) { @unlink( $tmp ); return ''; }
        update_option( 'tb_inbox_pub_' . $media_id, (int) $att, false );
        return wp_get_attachment_url( $att );
    }

    /** Ausgewählte Anhänge als Dateien für den Versand bereitstellen (wie hochgeladene Anhänge im Uploads-Ordner). */
    public static function attachment_paths( $inbox_id, array $media_ids ) {
        $paths = []; $u = wp_upload_dir(); $dir = trailingslashit( $u['basedir'] ) . 'tb-mail-' . gmdate( 'Y' );
        wp_mkdir_p( $dir );
        foreach ( self::attachments( $inbox_id ) as $a ) {
            if ( ! in_array( (int) $a->id, $media_ids, true ) ) continue;
            $dest = $dir . '/' . wp_unique_filename( $dir, sanitize_file_name( $a->original_name ) );
            if ( @copy( TB_Media::path( $a ), $dest ) ) $paths[] = $dest;
        }
        return $paths;
    }

    public static function mark_used( $id, $campaign_id ) {
        global $wpdb;
        $wpdb->update( $wpdb->prefix . 'tb_inbox', [ 'status' => 'used', 'campaign_id' => (int) $campaign_id, 'used_at' => current_time( 'mysql' ) ], [ 'id' => (int) $id ] );
    }

    public static function set_status( $id, $status ) {
        global $wpdb;
        if ( in_array( $status, [ 'new', 'read', 'hidden' ], true ) ) $wpdb->update( $wpdb->prefix . 'tb_inbox', [ 'status' => $status ], [ 'id' => (int) $id ] );
    }

    /** Beim Öffnen: „neu“ → „gelesen“ (zählt dann nicht mehr im Zähler). */
    public static function mark_read( $id ) {
        global $wpdb;
        $wpdb->update( $wpdb->prefix . 'tb_inbox', [ 'status' => 'read' ], [ 'id' => (int) $id, 'status' => 'new' ] );
    }

    public static function count_used() { global $wpdb; return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}tb_inbox WHERE status = 'used'" ); }

    /** Alle als Rundmail verschickten Mails im Club Manager löschen. Gibt die Anzahl zurück. */
    public static function delete_used() {
        global $wpdb;
        $ids = $wpdb->get_col( "SELECT id FROM {$wpdb->prefix}tb_inbox WHERE status = 'used'" );
        $err = self::delete_many( $ids );
        return $err !== '' ? new WP_Error( 'imap', $err ) : count( $ids );
    }

    /**
     * Mails löschen: im Postfach (wenn eingeschaltet) und im Club Manager. Im Club Manager bleibt ein leerer Merkeintrag
     * (Status „deleted“), damit der nächste Abruf die Mail nicht erneut holt, falls sie im Postfach noch liegt.
     * Gibt '' oder eine Fehlermeldung zurück; scheitert das Löschen im Postfach, bleibt die Mail im Club Manager stehen.
     */
    public static function delete_many( array $ids ) {
        global $wpdb;
        $rows = array_filter( array_map( [ __CLASS__, 'get' ], array_map( 'intval', $ids ) ) );
        if ( ! $rows ) return '';
        if ( self::delete_on_server() && self::configured() ) {
            $by = [];
            foreach ( $rows as $r ) if ( $r->uid ) $by[ $r->folder ][ (int) $r->uidvalidity ][] = (int) $r->uid;
            if ( $by ) {
                $c = new TB_Imap_Client();
                if ( ! $c->connect( TB_Database::get_setting( 'imap_host', '' ), (int) TB_Database::get_setting( 'imap_port', 993 ), TB_Database::get_setting( 'imap_encryption', 'ssl' ) )
                  || ! $c->login( TB_Database::get_setting( 'smtp_username', '' ), (string) TB_Database::get_setting( 'smtp_password', '' ) ) ) { $e = $c->last_error; $c->logout(); return 'Nicht gelöscht – das Postfach ist nicht erreichbar: ' . $e; }
                foreach ( $by as $folder => $byuv ) {
                    $uv = $c->select( $folder, true );
                    if ( $uv === false ) { $e = $c->last_error; $c->logout(); return 'Nicht gelöscht: ' . $e; }
                    foreach ( $byuv as $v => $uids ) {
                        if ( (int) $v !== (int) $uv ) continue;   // Postfach wurde neu aufgebaut – alte Nummern gelten nicht mehr
                        if ( ! $c->delete_uids( $uids ) ) { $e = $c->last_error; $c->logout(); return 'Nicht gelöscht: ' . $e; }
                    }
                }
                $c->logout();
            }
        }
        foreach ( $rows as $r ) {
            foreach ( $wpdb->get_col( $wpdb->prepare( "SELECT id FROM {$wpdb->prefix}tb_media WHERE owner_type IN ('inbox','inbox_inline') AND owner_id = %d", $r->id ) ) as $mid ) { TB_Media::delete( (int) $mid ); delete_option( 'tb_inbox_pub_' . $mid ); }
            $wpdb->update( $wpdb->prefix . 'tb_inbox', [ 'status' => 'deleted', 'body_html' => '', 'body_text' => '', 'subject' => '', 'from_name' => '' ], [ 'id' => (int) $r->id ] );
        }
        return '';
    }

    public static function delete( $id ) { return self::delete_many( [ (int) $id ] ); }

    /** Eintrag ganz entfernen (nur Club Manager, ohne Merkeintrag) – für das Aufräumen nach Frist. */
    private static function purge( $id ) {
        global $wpdb;
        foreach ( $wpdb->get_col( $wpdb->prepare( "SELECT id FROM {$wpdb->prefix}tb_media WHERE owner_type IN ('inbox','inbox_inline') AND owner_id = %d", $id ) ) as $mid ) { TB_Media::delete( (int) $mid ); delete_option( 'tb_inbox_pub_' . $mid ); }
        $wpdb->delete( $wpdb->prefix . 'tb_inbox', [ 'id' => (int) $id ] );
    }

    /** Täglich: abgeholte Mails nach der Aufbewahrungsfrist entfernen (nur im Club Manager). */
    public static function cleanup() {
        global $wpdb;
        // Merkeinträge erst entfernen, wenn die Mail auch außerhalb des Abrufzeitraums liegt – sonst käme sie wieder
        $cut = date( 'Y-m-d H:i:s', strtotime( '-' . max( self::keep_days(), self::days() + 1 ) . ' days', current_time( 'timestamp' ) ) );
        $ids = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM {$wpdb->prefix}tb_inbox WHERE fetched_at < %s AND ( mail_date IS NULL OR mail_date < %s )", $cut, $cut ) );
        foreach ( $ids as $id ) self::purge( (int) $id );
        return count( $ids );
    }
}
