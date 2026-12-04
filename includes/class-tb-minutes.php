<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Protokolle von Mitgliederversammlungen und Vorstandssitzungen (Modul, Standard AUS).
 *
 * Schreiben im Club Manager (WordPress-Editor, Vorlagen) oder Übernahme aus DOCX/TXT (TB_Doc_Import, Original bleibt
 * als Anlage in der geschützten Ablage). Kopfdaten, Anwesenheit (Anzahl, optional Namen) mit Feststellung der
 * Beschlussfähigkeit, Tagesordnung mit Beschlüssen und Abstimmungsergebnis. Entwurf → Freigabe; danach nur noch
 * Berichtigungen mit Begründung, jede als neue Version (alter Stand bleibt nachvollziehbar). Beschlusssammlung über alle
 * Sitzungen. Druck/PDF über die Druckansicht des Browsers. Optional (Standard AUS): freigegebene MV-Protokolle für
 * Mitglieder im Mitgliederbereich.
 */
class TB_Minutes {

    const TYPES   = [ 'mv' => 'Mitgliederversammlung', 'board' => 'Vorstandssitzung', 'other' => 'Sonstige Sitzung' ];
    const RESULTS = [ '' => '— automatisch —', 'accepted' => 'angenommen', 'unanimous' => 'einstimmig angenommen', 'rejected' => 'abgelehnt', 'noted' => 'zur Kenntnis genommen', 'none' => 'kein Beschluss' ];
    const QUORUM  = [ 'auto' => 'automatisch nach Einstellung', 'yes' => 'beschlussfähig', 'no' => 'nicht beschlussfähig', '' => 'nicht festgestellt' ];

    public static function init() {
        add_action( 'admin_post_tb_minutes_print', [ __CLASS__, 'handle_print' ] );
    }

    // ── Schalter & Einstellungen ──────────────────────────────────────

    public static function active()         { return TB_Modules::enabled( 'minutes' ); }
    public static function portal_enabled() { return self::active() && TB_Portal::enabled() && TB_Database::get_setting( 'minutes_portal_enabled', '0' ) === '1'; }
    public static function can_manage()     { return self::active() && ( current_user_can( 'administrator' ) || TB_Roles::user_can( 'tb_manage_minutes' ) ); }
    public static function quorum_min( $type ) { $v = trim( (string) TB_Database::get_setting( 'minutes_quorum_' . $type, '' ) ); return $v === '' ? null : absint( $v ); }
    public static function quorum_rule( $type ) { return trim( (string) TB_Database::get_setting( 'minutes_quorum_note_' . $type, '' ) ); }

    // ── Vorlagen ──────────────────────────────────────────────────────

    public static function template( $type ) {
        if ( $type === 'mv' ) return '<h2>TOP 1 Begrüßung und Eröffnung</h2><p>Der Versammlungsleiter eröffnet die Versammlung um … Uhr und begrüßt die anwesenden Mitglieder.</p>'
            . '<h2>TOP 2 Feststellung der ordnungsgemäßen Einladung und der Beschlussfähigkeit</h2><p>Die Einladung erfolgte fristgerecht am … per … . Einwände gegen die Tagesordnung werden nicht erhoben.</p>'
            . '<h2>TOP 3 Genehmigung des Protokolls der letzten Mitgliederversammlung</h2><p></p>'
            . '<h2>TOP 4 Berichte des Vorstands</h2><p></p><h2>TOP 5 Kassenbericht</h2><p></p><h2>TOP 6 Bericht der Kassenprüfer</h2><p></p>'
            . '<h2>TOP 7 Entlastung des Vorstands</h2><p></p><h2>TOP 8 Wahlen</h2><p></p><h2>TOP 9 Anträge</h2><p></p><h2>TOP 10 Verschiedenes</h2><p></p>'
            . '<p>Der Versammlungsleiter schließt die Versammlung um … Uhr.</p>';
        if ( $type === 'board' ) return '<h2>TOP 1 Begrüßung, Beschlussfähigkeit, Tagesordnung</h2><p></p><h2>TOP 2 Protokoll der letzten Sitzung</h2><p></p>'
            . '<h2>TOP 3 Berichte aus den Ressorts</h2><p></p><h2>TOP 4 Finanzen</h2><p></p><h2>TOP 5 Platz und Anlage</h2><p></p><h2>TOP 6 Veranstaltungen</h2><p></p><h2>TOP 7 Verschiedenes</h2><p></p>'
            . '<p>Nächste Sitzung: …</p>';
        return '<h2>TOP 1 </h2><p></p>';
    }

    // ── Lesen ─────────────────────────────────────────────────────────

    public static function get( $id ) {
        global $wpdb;
        return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}tb_minutes WHERE id = %d", $id ) );
    }

    public static function items( $id ) {
        global $wpdb;
        return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}tb_minutes_items WHERE minutes_id = %d ORDER BY position, id", $id ) );
    }

    public static function versions( $id ) {
        global $wpdb;
        return $wpdb->get_results( $wpdb->prepare( "SELECT id, version, reason, changed_by, changed_at FROM {$wpdb->prefix}tb_minutes_versions WHERE minutes_id = %d ORDER BY version DESC", $id ) );
    }

    public static function get_version( $vid ) {
        global $wpdb;
        return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}tb_minutes_versions WHERE id = %d", $vid ) );
    }

    /** Filter: type, year, status, q (Titel/Inhalt), member_visible. */
    public static function query( array $f = [] ) {
        global $wpdb;
        $t = $wpdb->prefix . 'tb_minutes'; $w = [ '1=1' ]; $a = [];
        if ( ! empty( $f['type'] ) && isset( self::TYPES[ $f['type'] ] ) ) { $w[] = 'type = %s'; $a[] = $f['type']; }
        if ( ! empty( $f['year'] ) ) { $w[] = 'YEAR(meeting_date) = %d'; $a[] = (int) $f['year']; }
        if ( ! empty( $f['status'] ) ) { $w[] = 'status = %s'; $a[] = $f['status']; }
        if ( ! empty( $f['member_visible'] ) ) $w[] = "member_visible = 1 AND status = 'released' AND type = 'mv'";
        if ( ! empty( $f['q'] ) ) { $like = '%' . $wpdb->esc_like( $f['q'] ) . '%'; $w[] = '(title LIKE %s OR content LIKE %s OR location LIKE %s)'; array_push( $a, $like, $like, $like ); }
        $sql = "SELECT * FROM {$t} WHERE " . implode( ' AND ', $w ) . ' ORDER BY meeting_date DESC, id DESC';
        return $a ? $wpdb->get_results( $wpdb->prepare( $sql, $a ) ) : $wpdb->get_results( $sql );
    }

    /** Namen der als anwesend ausgewählten Mitglieder (Nachname, Vorname sortiert). */
    public static function attendee_names( $m ) {
        global $wpdb;
        $ids = array_filter( array_map( 'absint', explode( ',', (string) ( $m->attendee_ids ?? '' ) ) ) );
        if ( ! $ids ) return [];
        $rows = $wpdb->get_results( "SELECT first_name, last_name FROM {$wpdb->prefix}tb_members WHERE id IN (" . implode( ',', $ids ) . ") ORDER BY last_name, first_name" );
        return array_map( fn( $r ) => trim( $r->first_name . ' ' . $r->last_name ), $rows );
    }

    /** Mitglieder zur Auswahl der Anwesenden (aktive plus die bereits ausgewählten). */
    public static function selectable_members( $m = null ) {
        global $wpdb;
        if ( ! TB_Modules::enabled( 'members' ) ) return [];   // ohne Mitgliederverwaltung nur freier Text
        $ids = $m ? array_filter( array_map( 'absint', explode( ',', (string) $m->attendee_ids ) ) ) : [];
        $extra = $ids ? ' OR id IN (' . implode( ',', $ids ) . ')' : '';
        return $wpdb->get_results( "SELECT id, first_name, last_name, member_number FROM {$wpdb->prefix}tb_members WHERE status = 'active'{$extra} ORDER BY last_name, first_name" );
    }

    public static function years() {
        global $wpdb;
        return array_map( 'intval', $wpdb->get_col( "SELECT DISTINCT YEAR(meeting_date) y FROM {$wpdb->prefix}tb_minutes ORDER BY y DESC" ) );
    }

    /** Beschlusssammlung: alle Tagesordnungspunkte mit Beschlusstext. Filter: q, type, year, released_only. */
    public static function resolutions( array $f = [] ) {
        global $wpdb;
        $p = $wpdb->prefix; $w = [ "i.resolution IS NOT NULL AND i.resolution <> ''" ]; $a = [];
        if ( ! empty( $f['type'] ) && isset( self::TYPES[ $f['type'] ] ) ) { $w[] = 'm.type = %s'; $a[] = $f['type']; }
        if ( ! empty( $f['year'] ) ) { $w[] = 'YEAR(m.meeting_date) = %d'; $a[] = (int) $f['year']; }
        if ( ! empty( $f['released_only'] ) ) $w[] = "m.status = 'released'";
        if ( ! empty( $f['q'] ) ) { $like = '%' . $wpdb->esc_like( $f['q'] ) . '%'; $w[] = '(i.resolution LIKE %s OR i.title LIKE %s OR m.title LIKE %s)'; array_push( $a, $like, $like, $like ); }
        $sql = "SELECT i.*, m.title m_title, m.type m_type, m.meeting_date, m.status m_status FROM {$p}tb_minutes_items i JOIN {$p}tb_minutes m ON m.id = i.minutes_id WHERE " . implode( ' AND ', $w ) . ' ORDER BY m.meeting_date DESC, i.position';
        return $a ? $wpdb->get_results( $wpdb->prepare( $sql, $a ) ) : $wpdb->get_results( $sql );
    }

    /** Ergebnis eines TOP: gespeichert oder aus den Stimmen abgeleitet. */
    public static function result_of( $it ) {
        if ( $it->result !== '' && isset( self::RESULTS[ $it->result ] ) ) return $it->result;
        if ( trim( (string) $it->resolution ) === '' ) return 'none';
        if ( $it->votes_yes === null && $it->votes_no === null ) return '';
        $y = (int) $it->votes_yes; $n = (int) $it->votes_no; $e = (int) $it->votes_abstain;
        if ( $y > $n ) return ( $n === 0 && $e === 0 ) ? 'unanimous' : 'accepted';
        return 'rejected';
    }

    public static function result_label( $it ) { $r = self::result_of( $it ); return $r === '' ? '' : self::RESULTS[ $r ]; }

    /** Beschlussfähigkeit für die Anzeige: [ yes|no|'' , Text ]. */
    public static function quorum_state( $m ) {
        $q = $m->quorum;
        if ( $q === 'auto' ) {
            $min = self::quorum_min( $m->type );
            if ( $min === null || $m->present_count === null ) return [ '', '' ];
            $q = (int) $m->present_count >= $min ? 'yes' : 'no';
            $txt = sprintf( '%s (%d anwesend, erforderlich mindestens %d)', $q === 'yes' ? 'Beschlussfähig' : 'Nicht beschlussfähig', (int) $m->present_count, $min );
        } elseif ( $q === 'yes' || $q === 'no' ) {
            $txt = $q === 'yes' ? 'Beschlussfähig' : 'Nicht beschlussfähig';
            if ( $m->present_count !== null ) $txt .= ' (' . (int) $m->present_count . ' anwesend' . ( $m->entitled_count ? ' von ' . (int) $m->entitled_count . ' Stimmberechtigten' : '' ) . ')';
        } else return [ '', '' ];
        if ( $m->quorum_note !== '' ) $txt .= ' – ' . $m->quorum_note;
        return [ $q, $txt ];
    }

    // ── Speichern ─────────────────────────────────────────────────────

    private static function int_or_null( $v ) { $v = trim( (string) $v ); return $v === '' ? null : absint( $v ); }
    private static function time_or_null( $v ) { $v = trim( (string) $v ); return preg_match( '/^\d{1,2}:\d{2}$/', $v ) ? $v . ':00' : null; }

    /** „Name, Funktion“ aus getrennten Feldern (Formular) oder einem Feld (Import). */
    private static function person( array $d, $key ) {
        if ( array_key_exists( $key . '_name', $d ) ) {
            $n = trim( sanitize_text_field( $d[ $key . '_name' ] ) ); $f = trim( sanitize_text_field( $d[ $key . '_role' ] ?? '' ) );
            return $n === '' ? '' : $n . ( $f !== '' ? ', ' . $f : '' );
        }
        return trim( sanitize_text_field( $d[ $key ] ?? '' ) );
    }

    /** Vorschläge für Funktionen: übliche Ämter plus bereits verwendete. */
    public static function role_suggestions() {
        global $wpdb;
        $out = [ '1. Vorsitzender', '1. Vorsitzende', '2. Vorsitzender', '2. Vorsitzende', 'Schriftführer', 'Schriftführerin', 'Kassenwart', 'Finanzvorstand', 'Sportwart', 'Jugendwart', 'Versammlungsleiter' ];
        foreach ( $wpdb->get_col( "SELECT chair FROM {$wpdb->prefix}tb_minutes UNION SELECT recorder FROM {$wpdb->prefix}tb_minutes" ) as $v ) {
            if ( strpos( (string) $v, ',' ) !== false ) $out[] = trim( explode( ',', $v, 2 )[1] );
        }
        return array_values( array_unique( array_filter( $out ) ) );
    }

    /** Inhalt bereinigen: nur übliche Textformatierung, keine Skripte. */
    public static function clean_html( $html ) { return wp_kses_post( (string) $html ); }

    private static function snapshot( $m ) {
        return wp_json_encode( [ 'minutes' => (array) $m, 'items' => array_map( fn( $i ) => (array) $i, self::items( $m->id ) ) ] );
    }

    /**
     * Anlegen oder ändern. Bei freigegebenen Protokollen nur mit Begründung ($d['reason']) – dann wird der bisherige
     * Stand als Version gesichert und die Versionsnummer erhöht. Gibt die ID oder WP_Error zurück.
     */
    public static function save( array $d ) {
        global $wpdb;
        $t = $wpdb->prefix . 'tb_minutes';
        $id = absint( $d['id'] ?? 0 );
        $old = $id ? self::get( $id ) : null;
        if ( $id && ! $old ) return new WP_Error( 'minutes', 'Protokoll nicht gefunden.' );
        $type = isset( self::TYPES[ $d['type'] ?? '' ] ) ? $d['type'] : ( $old ? $old->type : 'board' );
        $date = preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) ( $d['meeting_date'] ?? '' ) ) ? $d['meeting_date'] : '';
        if ( $date === '' ) return new WP_Error( 'date', 'Bitte das Datum der Sitzung angeben.' );
        $title = trim( sanitize_text_field( $d['title'] ?? '' ) );
        if ( $title === '' ) $title = self::TYPES[ $type ] . ' am ' . date_i18n( 'd.m.Y', strtotime( $date ) );
        $released = $old && $old->status === 'released';
        $reason = trim( sanitize_text_field( $d['reason'] ?? '' ) );
        if ( $released && $reason === '' ) return new WP_Error( 'reason', 'Das Protokoll ist freigegeben. Bitte kurz angeben, was berichtigt wird (Feld „Grund der Berichtigung“).' );
        $q = array_key_exists( $d['quorum'] ?? 'x', self::QUORUM ) ? (string) $d['quorum'] : 'auto';
        $row = [
            'type' => $type, 'title' => substr( $title, 0, 200 ), 'meeting_date' => $date,
            'start_time' => self::time_or_null( $d['start_time'] ?? '' ), 'end_time' => self::time_or_null( $d['end_time'] ?? '' ),
            'location' => substr( sanitize_text_field( $d['location'] ?? '' ), 0, 150 ),
            'chair' => substr( self::person( $d, 'chair' ), 0, 120 ), 'recorder' => substr( self::person( $d, 'recorder' ), 0, 120 ),
            'present_count' => self::int_or_null( $d['present_count'] ?? '' ), 'entitled_count' => self::int_or_null( $d['entitled_count'] ?? '' ), 'guests_count' => self::int_or_null( $d['guests_count'] ?? '' ),
            'attendees' => sanitize_textarea_field( $d['attendees'] ?? '' ), 'quorum' => $q,
            'attendee_ids' => implode( ',', array_values( array_unique( array_filter( array_map( 'absint', (array) ( $d['attendee_ids'] ?? [] ) ) ) ) ) ), 'quorum_note' => substr( sanitize_text_field( $d['quorum_note'] ?? '' ), 0, 255 ),
            'content' => self::clean_html( $d['content'] ?? '' ),
            'member_visible' => ( $type === 'mv' && ! empty( $d['member_visible'] ) ) ? 1 : 0,
            'updated_at' => current_time( 'mysql' ),
        ];
        if ( $released ) {
            $wpdb->insert( $wpdb->prefix . 'tb_minutes_versions', [ 'minutes_id' => $id, 'version' => (int) $old->version, 'snapshot' => self::snapshot( $old ), 'reason' => $reason, 'changed_by' => get_current_user_id() ?: null, 'changed_at' => current_time( 'mysql' ) ] );
            $row['version'] = (int) $old->version + 1;
        }
        if ( $id ) {
            $wpdb->update( $t, $row, [ 'id' => $id ] );
        } else {
            $row['status'] = 'draft'; $row['created_by'] = get_current_user_id() ?: null; $row['created_at'] = current_time( 'mysql' );
            $wpdb->insert( $t, $row );
            $id = (int) $wpdb->insert_id;
            if ( ! $id ) return new WP_Error( 'db', 'Das Protokoll konnte nicht gespeichert werden.' );
        }
        if ( isset( $d['items'] ) && is_array( $d['items'] ) ) self::save_items( $id, $d['items'] );
        TB_Audit::log( $old ? 'update' : 'create', 'minutes', $id, $row['title'], $released ? [ 'Berichtigung' => $reason, 'Version' => $row['version'] ] : null );
        return $id;
    }

    /** Tagesordnung/Beschlüsse komplett ersetzen. Leere Zeilen (ohne TOP, Titel und Beschluss) werden übergangen. */
    public static function save_items( $id, array $rows ) {
        global $wpdb;
        $t = $wpdb->prefix . 'tb_minutes_items';
        $wpdb->delete( $t, [ 'minutes_id' => $id ] );
        $pos = 0;
        foreach ( $rows as $r ) {
            $top = substr( trim( sanitize_text_field( $r['top_no'] ?? '' ) ), 0, 20 );
            $ttl = substr( trim( sanitize_text_field( $r['title'] ?? '' ) ), 0, 255 );
            $res = trim( sanitize_textarea_field( $r['resolution'] ?? '' ) );
            if ( $top === '' && $ttl === '' && $res === '' ) continue;
            $rv = (string) ( $r['result'] ?? '' );
            $result = array_key_exists( $rv, self::RESULTS ) ? $rv : '';
            $wpdb->insert( $t, [ 'minutes_id' => $id, 'position' => ++$pos, 'top_no' => $top, 'title' => $ttl, 'resolution' => $res,
                'votes_yes' => self::int_or_null( $r['votes_yes'] ?? '' ), 'votes_no' => self::int_or_null( $r['votes_no'] ?? '' ), 'votes_abstain' => self::int_or_null( $r['votes_abstain'] ?? '' ), 'result' => $result ] );
        }
    }

    /** Tagesordnungspunkte aus den Überschriften des Textes vorschlagen (z. B. „TOP 3 Kassenbericht“). */
    public static function items_from_content( $html ) {
        $out = [];
        if ( ! preg_match_all( '#<h[2-4][^>]*>(.*?)</h[2-4]>#is', (string) $html, $m ) ) return $out;
        // Gibt es Überschriften mit „TOP n“ oder Nummer, zählen nur diese (Zwischenüberschriften bleiben außen vor)
        $numbered = array_filter( $m[1], fn( $h ) => preg_match( '/^\s*(TOP\s*\d+|\d+[.)])/iu', html_entity_decode( wp_strip_all_tags( $h ), ENT_QUOTES, 'UTF-8' ) ) );
        if ( $numbered ) $m[1] = array_values( $numbered );
        foreach ( $m[1] as $h ) {
            $t = trim( html_entity_decode( wp_strip_all_tags( $h ), ENT_QUOTES, 'UTF-8' ) );
            if ( $t === '' ) continue;
            if ( preg_match( '/^(TOP\s*\d+[a-z]?|\d+[.)]?)\s*[:.\-–]?\s*(.*)$/iu', $t, $x ) ) $out[] = [ 'top_no' => preg_replace( '/\s+/', ' ', rtrim( $x[1], '.)' ) ), 'title' => $x[2] ];
            else $out[] = [ 'top_no' => '', 'title' => $t ];
        }
        return $out;
    }

    /** Weitere Anlagen eines Protokolls (Kassenbericht, unterschriebene Liste …). */
    public static function attachments( $id ) {
        global $wpdb;
        return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}tb_media WHERE owner_type = 'minutes_attachment' AND owner_id = %d ORDER BY id", $id ) );
    }

    /** Anlagen hochladen (PDF, DOCX, TXT oder Fotos). $files: $_FILES-Eintrag mit mehreren Dateien. Gibt [ Anzahl, Fehlertexte ] zurück. */
    public static function add_attachments( $id, $files ) {
        $n = 0; $errs = [];
        if ( empty( $files['name'] ) ) return [ 0, [] ];
        foreach ( (array) $files['name'] as $i => $name ) {
            if ( $name === '' || ( $files['error'][ $i ] ?? 4 ) === UPLOAD_ERR_NO_FILE ) continue;
            if ( $files['error'][ $i ] !== UPLOAD_ERR_OK || ! is_uploaded_file( $files['tmp_name'][ $i ] ) ) { $errs[] = sanitize_file_name( $name ) . ': Upload fehlgeschlagen.'; continue; }
            $ext = strtolower( pathinfo( $name, PATHINFO_EXTENSION ) );
            $r = in_array( $ext, [ 'jpg', 'jpeg', 'png', 'webp' ], true )
                ? TB_Media::save_file( $files['tmp_name'][ $i ], $name, 'minutes_attachment', $id )
                : TB_Media::save_document( $files['tmp_name'][ $i ], $name, 'minutes_attachment', $id );
            if ( is_wp_error( $r ) ) $errs[] = sanitize_file_name( $name ) . ': ' . $r->get_error_message(); elseif ( $r ) $n++;
        }
        if ( $n && ( $m = self::get( $id ) ) ) TB_Audit::log( 'update', 'minutes', $id, $m->title, [ 'Anlagen hinzugefügt' => $n ] );
        return [ $n, $errs ];
    }

    public static function release( $id ) {
        global $wpdb;
        $m = self::get( $id );
        if ( ! $m ) return new WP_Error( 'minutes', 'Protokoll nicht gefunden.' );
        if ( $m->status === 'released' ) return true;
        if ( trim( wp_strip_all_tags( (string) $m->content ) ) === '' && ! self::items( $id ) ) return new WP_Error( 'empty', 'Ein leeres Protokoll kann nicht freigegeben werden.' );
        $wpdb->update( $wpdb->prefix . 'tb_minutes', [ 'status' => 'released', 'version' => 1, 'released_at' => current_time( 'mysql' ), 'released_by' => get_current_user_id() ?: null ], [ 'id' => $id ] );
        TB_Audit::log( 'update', 'minutes', $id, $m->title, [ 'Status' => 'Entwurf → freigegeben' ] );
        return true;
    }

    /** Löschen: Entwürfe; freigegebene Protokolle nur mit $force (Administratoren). */
    public static function delete( $id, $force = false ) {
        global $wpdb;
        $m = self::get( $id );
        if ( ! $m ) return new WP_Error( 'minutes', 'Protokoll nicht gefunden.' );
        if ( $m->status === 'released' && ! $force ) return new WP_Error( 'released', 'Freigegebene Protokolle können nur Administratoren löschen.' );
        if ( $m->source_file_id ) TB_Media::delete( (int) $m->source_file_id );
        foreach ( self::attachments( $id ) as $a ) TB_Media::delete( (int) $a->id );
        $wpdb->delete( $wpdb->prefix . 'tb_minutes_items', [ 'minutes_id' => $id ] );
        $wpdb->delete( $wpdb->prefix . 'tb_minutes_versions', [ 'minutes_id' => $id ] );
        $wpdb->delete( $wpdb->prefix . 'tb_minutes', [ 'id' => $id ] );
        TB_Audit::log( 'delete', 'minutes', $id, $m->title );
        return true;
    }

    /**
     * Neues Protokoll aus einer hochgeladenen DOCX/TXT-Datei. Der Text wird übernommen, Tagesordnungspunkte werden aus den
     * Überschriften vorgeschlagen, das Original bleibt als Anlage. Gibt [ id, notes ] oder WP_Error zurück.
     */
    public static function import( $file, array $head ) {
        global $wpdb;
        if ( empty( $file['tmp_name'] ) || ( $file['error'] ?? UPLOAD_ERR_NO_FILE ) !== UPLOAD_ERR_OK || ! is_uploaded_file( $file['tmp_name'] ) ) return new WP_Error( 'upload', 'Bitte eine Datei auswählen.' );
        return self::import_path( $file['tmp_name'], $file['name'], $head );
    }

    public static function import_path( $path, $name, array $head ) {
        global $wpdb;
        // PDF: Text lässt sich ohne Zusatzbibliothek nicht zuverlässig lesen → Protokoll mit Original anlegen, Text einfügen lassen
        if ( strtolower( pathinfo( (string) $name, PATHINFO_EXTENSION ) ) === 'pdf' ) {
            if ( empty( $head['meeting_date'] ) ) return new WP_Error( 'date', 'Bei einer PDF-Datei bitte das Datum der Sitzung angeben.' );
            $head['content'] = ''; $head['items'] = [];
            $id = self::save( $head );
            if ( is_wp_error( $id ) ) return $id;
            $mid = TB_Media::save_document( $path, $name, 'minutes_file', $id );
            if ( is_wp_error( $mid ) ) { self::delete( $id, true ); return $mid; }
            $wpdb->update( $wpdb->prefix . 'tb_minutes', [ 'source_file_id' => $mid ], [ 'id' => $id ] );
            return [ $id, [ 'Die PDF ist als Original gespeichert. Ihr Text lässt sich nicht automatisch übernehmen – bitte aus der PDF kopieren und einfügen (oder die Word-Fassung hochladen).' ] ];
        }
        $conv = TB_Doc_Import::to_html( $path, $name );
        if ( is_wp_error( $conv ) ) return $conv;
        if ( trim( wp_strip_all_tags( $conv['html'] ) ) === '' ) return new WP_Error( 'empty', 'In der Datei wurde kein Text gefunden.' );
        // Kopfdaten (Datum, Ort, Anwesende …), Unterschrift und Anwesenheitsliste aus dem Dokument in die Felder übernehmen
        [ $html, $found ] = self::extract_meta( $conv['html'] );
        foreach ( $found as $k => $v ) if ( ! isset( $head[ $k ] ) || $head[ $k ] === '' || $head[ $k ] === null ) $head[ $k ] = $v;
        if ( empty( $head['meeting_date'] ) ) return new WP_Error( 'date', 'Im Dokument wurde kein Datum gefunden – bitte das Datum der Sitzung angeben.' );
        $head['content'] = $html;
        if ( empty( $head['title'] ) ) $head['title'] = '';
        $head['items'] = self::items_from_content( $html );
        $id = self::save( $head );
        if ( is_wp_error( $id ) ) return $id;
        $mid = TB_Media::save_document( $path, $name, 'minutes_file', $id );
        if ( ! is_wp_error( $mid ) && $mid ) $wpdb->update( $wpdb->prefix . 'tb_minutes', [ 'source_file_id' => $mid ], [ 'id' => $id ] );
        $notes = $conv['notes'];
        if ( is_wp_error( $mid ) ) $notes[] = 'Das Original konnte nicht als Anlage gespeichert werden: ' . $mid->get_error_message();
        return [ $id, $notes ];
    }

    const MONTHS = [ 'januar' => 1, 'jänner' => 1, 'februar' => 2, 'märz' => 3, 'maerz' => 3, 'april' => 4, 'mai' => 5, 'juni' => 6, 'juli' => 7, 'august' => 8, 'september' => 9, 'oktober' => 10, 'november' => 11, 'dezember' => 12 ];

    /** Datum und Uhrzeiten aus Text wie „22. April 26 – 20:00 Uhr bis 21:45 Uhr“ oder „10.08.2026, 19 Uhr“. */
    public static function parse_when( $txt ) {
        $out = [];
        $t = mb_strtolower( $txt );
        if ( preg_match( '/(\d{1,2})\.\s*(' . implode( '|', array_keys( self::MONTHS ) ) . ')\s*(\d{2,4})/u', $t, $m ) ) { $y = (int) $m[3]; $d = [ $y < 100 ? 2000 + $y : $y, self::MONTHS[ $m[2] ], (int) $m[1] ]; }
        elseif ( preg_match( '/(\d{1,2})\.(\d{1,2})\.(\d{2,4})/', $t, $m ) ) { $y = (int) $m[3]; $d = [ $y < 100 ? 2000 + $y : $y, (int) $m[2], (int) $m[1] ]; }
        if ( ! empty( $d ) && checkdate( $d[1], $d[2], $d[0] ) ) $out['meeting_date'] = sprintf( '%04d-%02d-%02d', $d[0], $d[1], $d[2] );
        if ( preg_match_all( '/(?<![\d.])(\d{1,2})[:.](\d{2})(?=\s*(?:uhr|bis|–|-|$|\s))/u', preg_replace( '/\d{1,2}\.\d{1,2}\.\d{2,4}/', '', $t ), $tm, PREG_SET_ORDER ) ) {
            if ( isset( $tm[0] ) && (int) $tm[0][1] < 24 ) $out['start_time'] = sprintf( '%02d:%02d', $tm[0][1], $tm[0][2] );
            if ( isset( $tm[1] ) && (int) $tm[1][1] < 24 ) $out['end_time']   = sprintf( '%02d:%02d', $tm[1][1], $tm[1][2] );
        }
        return $out;
    }

    private static function count_names( $txt ) {
        $parts = array_filter( array_map( 'trim', preg_split( '/[,;\n]+/u', (string) $txt ) ), fn( $x ) => $x !== '' && ! preg_match( '/^(verhindert|entschuldigt|gäste?|gast)\b/iu', $x ) );
        return count( $parts );
    }

    /**
     * Holt Kopfdaten, Unterschrift und Anwesenheitsliste aus einem übernommenen Dokument und entfernt sie aus dem Text,
     * damit sie im Ausdruck nicht doppelt stehen. Kopf: Zeilen „Bezeichnung: Wert“ vor dem ersten Tagesordnungspunkt
     * (Sitzung, Datum, Ort, Anwesende, Gast/Gäste, Versammlungsleitung, Protokoll/Schriftführer). Ende: Unterschriftslinie
     * mit „(gez. Name, Funktion)“ und ein Abschnitt „Anwesenheitsliste“. Gibt [ HTML, Felder ] zurück.
     */
    public static function extract_meta( $html ) {
        $found = [];
        if ( ! preg_match_all( '#<(p|h[2-4]|ul|ol|table)\b[^>]*>.*?</\1>#is', $html, $m ) ) return [ $html, $found ];
        $blocks = $m[0]; $keep = [];
        $text = fn( $b ) => trim( preg_replace( '/\s+/u', ' ', str_replace( "\xC2\xA0", ' ', html_entity_decode( wp_strip_all_tags( preg_replace( '#<br\s*/?>#i', "\n", $b ) ), ENT_QUOTES, 'UTF-8' ) ) ) );
        $in_head = true; $att_mode = false; $att = [];
        foreach ( $blocks as $b ) {
            $t = $text( $b );
            if ( preg_match( '#^<h[2-4]#i', $b ) ) $in_head = false;
            if ( $att_mode ) {   // alles nach „Anwesenheitsliste“ sind Namen
                foreach ( preg_split( '#</li>|<br\s*/?>#i', $b ) as $line ) { $l = $text( $line ); if ( $l !== '' ) $att[] = $l; }
                continue;
            }
            if ( preg_match( '/^anwesenheitsliste\s*:?\s*$/iu', $t ) ) { $att_mode = true; continue; }
            if ( preg_match( '/^_{6,}$/u', $t ) ) continue;   // Unterschriftslinie
            if ( preg_match( '/^\(?\s*gez\.?\s*(.+?)\)?\s*$/iu', $t, $g ) ) {
                $who = trim( $g[1], ' ()' );
                if ( preg_match( '/schrift|protokoll/iu', $who ) ) $found['recorder'] = $who; else $found['chair'] = $who;
                continue;
            }
            if ( $in_head && preg_match( '/^(sitzung|datum|ort|anwesende?|teilnehmer(?:innen)?|g(?:ast|äste)|versammlungsleit(?:ung|er)|leitung|protokoll(?:führ(?:ung|er))?|schriftführ(?:ung|er))\s*:?\s+(.+)$/iu', $t, $x ) ) {
                $k = mb_strtolower( $x[1] ); $v = trim( $x[2] );
                if ( $k === 'sitzung' ) $found['title'] = $v;
                elseif ( $k === 'datum' ) $found += self::parse_when( $v );
                elseif ( $k === 'ort' ) $found['location'] = $v;
                elseif ( preg_match( '/^(anwesend|teilnehm)/u', $k ) ) { if ( ! preg_match( '/siehe|separat|anlage/iu', $v ) ) { $found['attendees'] = $v; $found['present_count'] = self::count_names( $v ); } }
                elseif ( preg_match( '/^g(ast|äste)/u', $k ) ) { $found['guests'] = $v; $found['guests_count'] = self::count_names( $v ); }
                elseif ( preg_match( '/^(versammlungsleit|leitung)/u', $k ) ) $found['chair'] = $v;
                else $found['recorder'] = $v;
                continue;
            }
            $keep[] = $b;
        }
        if ( $att ) {
            $present = []; $absent = []; $now = &$present;
            foreach ( $att as $l ) { if ( preg_match( '/^(verhindert|entschuldigt)\s*:?\s*(.*)$/iu', $l, $v ) ) { $now = &$absent; if ( $v[2] !== '' ) $absent[] = $v[2]; continue; } $now[] = $l; }
            unset( $now );
            $found['attendees'] = implode( "\n", $present ) . ( $absent ? "\n\nVerhindert:\n" . implode( "\n", $absent ) : '' );
            $found['present_count'] = count( $present );
        }
        if ( ! empty( $found['guests'] ) ) { $found['attendees'] = trim( ( $found['attendees'] ?? '' ) . "\n\nGäste: " . $found['guests'] ); }
        unset( $found['guests'] );
        return [ implode( '', $keep ), $found ];
    }

    // ── Darstellung (Druck, Mitgliederbereich) ────────────────────────

    private static function long_date( $d ) {
        if ( ! $d ) return '';
        $mn = [ 1 => 'Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember' ];
        $t = strtotime( $d ); return (int) date( 'j', $t ) . '. ' . $mn[ (int) date( 'n', $t ) ] . ' ' . date( 'Y', $t );
    }

    /** Kopf mit Logo und Vereinsname (im Druck auf jeder Seite wiederholt). */
    public static function letterhead() {
        $logo = TB_Club::logo_url( 'medium' );
        return '<div class="tbm-lh">' . ( $logo ? '<img src="' . esc_url( $logo ) . '" alt="">' : '' ) . '<div class="tbm-lh-name">' . esc_html( TB_Club::name() ) . '</div></div>';
    }

    /**
     * Protokoll im Layout des Vereins: Briefkopf mit Logo und Vereinsname, Kopfblock (Sitzung, Datum, Ort, Anwesende …),
     * Text mit nummerierten Tagesordnungspunkten, Beschlüsse im Überblick, Unterschrift(en) „gez. …“ und – bei längerer
     * Namensliste – die Anwesenheitsliste auf einer eigenen Seite.
     */
    public static function render( $m, $snapshot_items = null, $with_letterhead = true ) {
        $items = $snapshot_items !== null ? $snapshot_items : self::items( $m->id );
        $time = $m->start_time ? substr( $m->start_time, 0, 5 ) . ' Uhr' . ( $m->end_time ? ' bis ' . substr( $m->end_time, 0, 5 ) . ' Uhr' : '' ) : '';
        [ , $qt ] = self::quorum_state( $m );

        // Anwesende: ausgewählte Mitglieder + freie Angaben (Gäste, Nichtmitglieder, Verhinderte)
        $names = self::attendee_names( $m );
        // Freier Text: Zeilen „Gäste: …“ und „Verhindert: …“ bekommen eigene Zeilen im Kopf
        $guests = ''; $absent = ''; $rest = [];
        $lines = preg_split( '/\r?\n/', trim( (string) $m->attendees ) );
        for ( $i = 0; $i < count( $lines ); $i++ ) {
            $l = trim( $lines[ $i ] );
            if ( preg_match( '/^(g(?:ä|ae|a)ste?|gast)\s*:\s*(.*)$/iu', $l, $g ) ) { $guests = $g[2]; continue; }
            if ( preg_match( '/^(verhindert|entschuldigt)\s*:?\s*(.*)$/iu', $l, $g ) ) {
                $ab = $g[2] !== '' ? [ $g[2] ] : [];
                while ( isset( $lines[ $i + 1 ] ) && trim( $lines[ $i + 1 ] ) !== '' ) $ab[] = trim( $lines[ ++$i ] );
                $absent = implode( ', ', $ab ); continue;
            }
            $rest[] = $lines[ $i ];
        }
        $free = trim( implode( "\n", $rest ) );
        $list_lines = array_merge( $names, $free !== '' ? preg_split( '/\r?\n/', $free ) : [] );
        $long_list = ( count( $names ) + self::count_names( $free ) ) > 8;   // mehr als 8 Personen → eigene Seite
        $count_txt = $m->present_count !== null ? (int) $m->present_count . ' ' . ( $m->type === 'mv' ? 'stimmberechtigte Mitglieder' : 'Teilnehmende' ) . ( $m->entitled_count ? ' (von ' . (int) $m->entitled_count . ')' : '' ) : '';
        if ( $long_list ) $att = 'siehe Anwesenheitsliste' . ( $count_txt ? ' – ' . $count_txt : '' );
        elseif ( $list_lines ) $att = esc_html( implode( ', ', array_filter( array_map( 'trim', $names ) ) ) ) . ( $names && $free !== '' ? '<br>' : '' ) . nl2br( esc_html( $free ) ) . ( $count_txt ? '<br><span class="tbm-small">' . esc_html( $count_txt ) . '</span>' : '' );
        else $att = esc_html( $count_txt );

        $h  = '<div class="tbm-doc">' . ( $with_letterhead ? self::letterhead() : '' );
        $h .= '<table class="tbm-meta">';
        $h .= '<tr><th>Sitzung:</th><td><strong>' . esc_html( $m->title !== '' ? $m->title : self::TYPES[ $m->type ] ) . '</strong></td></tr>';
        $h .= '<tr><th>Datum:</th><td><strong>' . esc_html( self::long_date( $m->meeting_date ) . ( $time ? ' – ' . $time : '' ) ) . '</strong></td></tr>';
        if ( $m->location !== '' ) $h .= '<tr><th>Ort:</th><td><strong>' . esc_html( $m->location ) . '</strong></td></tr>';
        $h .= '<tr class="gap"><td colspan="2"></td></tr>';
        if ( $att !== '' ) $h .= '<tr><th>Anwesende:</th><td>' . $att . '</td></tr>';
        if ( $guests !== '' && ! $long_list ) $h .= '<tr><th>Gäste:</th><td>' . esc_html( $guests ) . '</td></tr>';
        elseif ( $m->guests_count && $guests === '' ) $h .= '<tr><th>Gäste:</th><td>' . (int) $m->guests_count . '</td></tr>';
        if ( $absent !== '' && ! $long_list ) $h .= '<tr><th>Verhindert:</th><td>' . esc_html( $absent ) . '</td></tr>';
        if ( $qt ) $h .= '<tr><th>Beschlussfähigkeit:</th><td>' . esc_html( $qt ) . '</td></tr>';
        if ( $m->chair !== '' ) $h .= '<tr><th>Versammlungsleitung:</th><td>' . esc_html( $m->chair ) . '</td></tr>';
        if ( $m->recorder !== '' && $m->recorder !== $m->chair ) $h .= '<tr><th>Protokoll:</th><td>' . esc_html( $m->recorder ) . '</td></tr>';
        $h .= '</table>';
        if ( $m->status !== 'released' ) $h .= '<div class="tbm-draft">ENTWURF – noch nicht freigegeben</div>';

        $h .= '<div class="tbm-content">' . self::clean_html( $m->content ) . '</div>';

        $res = array_filter( $items, fn( $i ) => trim( (string) ( is_array( $i ) ? $i['resolution'] : $i->resolution ) ) !== '' );
        if ( $res ) {
            $h .= '<h2 class="tbm-res-h">Beschlüsse im Überblick</h2><table class="tbm-res"><tr><th>TOP</th><th>Beschluss</th><th>Ja</th><th>Nein</th><th>Enth.</th><th>Ergebnis</th></tr>';
            foreach ( $res as $i ) {
                $i = (object) $i;
                $h .= '<tr><td>' . esc_html( $i->top_no ) . '</td><td>' . ( $i->title !== '' ? '<strong>' . esc_html( $i->title ) . '</strong><br>' : '' ) . nl2br( esc_html( $i->resolution ) ) . '</td>'
                    . '<td class="n">' . esc_html( (string) $i->votes_yes ) . '</td><td class="n">' . esc_html( (string) $i->votes_no ) . '</td><td class="n">' . esc_html( (string) $i->votes_abstain ) . '</td><td>' . esc_html( self::result_label( $i ) ) . '</td></tr>';
            }
            $h .= '</table>';
        }

        // Unterschrift(en): Versammlungsleitung und Protokollführung (eine, wenn dieselbe Person)
        $signers = [];
        if ( $m->chair !== '' ) $signers[] = strpos( $m->chair, ',' ) !== false ? $m->chair : $m->chair . ', Versammlungsleitung';
        if ( $m->recorder !== '' && $m->recorder !== $m->chair ) $signers[] = strpos( $m->recorder, ',' ) !== false ? $m->recorder : $m->recorder . ', Protokollführung';
        if ( $signers ) {
            $h .= '<div class="tbm-sign">';
            foreach ( $signers as $sg ) $h .= '<div class="tbm-sig"><div class="line"></div><div class="who">(gez. ' . esc_html( $sg ) . ')</div></div>';
            $h .= '</div>';
        }
        $atts = isset( $m->id ) ? self::attachments( $m->id ) : [];
        if ( $atts ) $h .= '<p class="tbm-anl"><strong>Anlagen:</strong> ' . esc_html( implode( ', ', array_map( fn( $a ) => $a->original_name, $atts ) ) ) . '</p>';
        if ( $m->status === 'released' ) $h .= '<div class="tbm-foot">Freigegeben am ' . esc_html( date_i18n( 'd.m.Y', strtotime( $m->released_at ) ) ) . ( (int) $m->version > 1 ? ' · Fassung ' . (int) $m->version . ' (berichtigt)' : '' ) . '</div>';

        if ( $long_list ) {
            $h .= '<div class="tbm-attpage"><h3>Anwesenheitsliste:</h3>';
            if ( $names ) $h .= '<p>' . implode( '<br>', array_map( 'esc_html', $names ) ) . '</p>';
            if ( $free !== '' ) $h .= '<p>' . nl2br( esc_html( $free ) ) . '</p>';
            if ( $guests !== '' ) $h .= '<p><strong>Gäste:</strong><br>' . nl2br( esc_html( str_replace( ', ', "\n", $guests ) ) ) . '</p>';
            if ( $absent !== '' ) $h .= '<p><strong>Verhindert:</strong><br>' . nl2br( esc_html( str_replace( ', ', "\n", $absent ) ) ) . '</p>';
            $h .= '</div>';
        }
        return $h . '</div>';
    }

    public static function styles() {
        return '<style>'
            . '.tbm-doc{font-family:Cambria,"Cambria Math",Georgia,"Times New Roman",serif;font-size:11.5pt;color:#111;max-width:760px;line-height:1.38}'
            . '.tbm-lh{position:relative;text-align:center;border-bottom:1px solid #4a7fc1;padding:6px 0 8px;margin-bottom:22px;min-height:70px}'
            . '.tbm-lh img{position:absolute;left:0;top:0;max-height:72px;max-width:110px}'
            . '.tbm-lh-name{font-family:Calibri,Carlito,Arial,sans-serif;font-weight:bold;font-size:17pt;padding-top:38px}'
            . '.tbm-meta{border-collapse:collapse;margin:0 0 18px}.tbm-meta th{text-align:left;font-weight:bold;padding:1px 24px 1px 0;vertical-align:top;white-space:nowrap;width:150px}.tbm-meta td{padding:1px 0}.tbm-meta tr.gap td{height:12px}'
            . '.tbm-small{font-size:10pt;color:#444}.tbm-draft{border:2px solid #b45309;color:#b45309;font-family:Arial,sans-serif;font-weight:bold;text-align:center;padding:4px;margin:0 0 14px}'
            . '.tbm-content h2,.tbm-doc h2{font-size:11.5pt;font-weight:bold;margin:16px 0 4px;color:#111}.tbm-content h3,.tbm-content h4{font-size:11.5pt;font-weight:bold;margin:12px 0 4px}'
            . '.tbm-content p{margin:0 0 9px}.tbm-content ul,.tbm-content ol{margin:4px 0 10px 0;padding-left:26px}'
            . '.tbm-content table,.tbm-res{border-collapse:collapse;width:100%;margin:8px 0 12px}.tbm-content td,.tbm-content th,.tbm-res td,.tbm-res th{border:1px solid #000;padding:2px 6px;vertical-align:top;text-align:left;font-weight:normal}'
            . '.tbm-res th{font-weight:bold;background:#f2f2f2}.tbm-res td.n{text-align:center;width:40px}.tbm-res-h{margin-top:22px!important}'
            . '.tbm-sign{display:flex;gap:40px;flex-wrap:wrap;margin-top:34px;break-inside:avoid}.tbm-sig{width:300px}.tbm-sig .line{border-bottom:1px solid #000;height:36px}.tbm-sig .who{font-size:10pt;margin-top:2px}'
            . '.tbm-anl{margin-top:16px;font-size:10.5pt}.tbm-foot{margin-top:18px;font-family:Arial,sans-serif;font-size:9pt;color:#777}'
            . '.tbm-attpage{break-before:page;page-break-before:always;padding-top:4px}.tbm-attpage h3{font-size:11.5pt;margin:0 0 12px}.tbm-attpage p{margin:0 0 12px}'
            . '@media print{.tbm-doc{max-width:none}.tbm-content h2{break-after:avoid}.tbm-content tr,.tbm-res tr,.tbm-meta tr{break-inside:avoid}}'
            . '</style>';
    }

    /** Druckansicht: Berechtigte alles; Mitglieder nur freigegebene, für sie sichtbare MV-Protokolle (Mitgliederbereich an). */
    public static function handle_print() {
        $id = absint( $_GET['id'] ?? 0 ); $vid = absint( $_GET['version'] ?? 0 );
        check_admin_referer( 'tb_minutes_print_' . $id );
        $m = self::get( $id );
        if ( ! $m || ! self::active() ) wp_die( 'Nicht gefunden.', '', [ 'response' => 404 ] );
        $staff = self::can_manage();
        if ( ! $staff && ! ( self::portal_enabled() && $m->status === 'released' && $m->member_visible && $m->type === 'mv' && TB_Portal::members_for_user( get_current_user_id() ) ) ) wp_die( 'Keine Berechtigung.', '', [ 'response' => 403 ] );
        $items = null; $label = '';
        if ( $vid && $staff ) {
            $v = self::get_version( $vid );
            if ( ! $v || (int) $v->minutes_id !== $id ) wp_die( 'Version nicht gefunden.' );
            $snap = json_decode( $v->snapshot, true );
            $m = (object) $snap['minutes']; $items = $snap['items']; $label = ' (Fassung ' . (int) $v->version . ')';
        }
        nocache_headers();
        echo '<!DOCTYPE html><html lang="de"><head><meta charset="utf-8"><title>' . esc_html( $m->title . $label ) . '</title>' . self::styles()
           . '<style>@page{size:A4;margin:12mm 18mm 14mm 22mm}body{margin:0}.bar{padding:10px;background:#f3f3f3;border-bottom:1px solid #ddd;font-family:Arial,sans-serif}.wrap{padding:18px}'
           . '.tbm-page{border-collapse:collapse;width:100%}.tbm-page>thead>tr>td,.tbm-page>tbody>tr>td{padding:0}.tbm-page>thead{display:table-header-group}'
           . '@media print{.bar{display:none}.wrap{padding:0}}</style></head><body>'
           . '<div class="bar"><button onclick="window.print()">🖨 Drucken / als PDF speichern</button>' . ( $label ? ' &nbsp; <strong>Ältere Fassung</strong>' : '' ) . '</div>'
           // Briefkopf als Tabellenkopf: Browser wiederholen ihn beim Drucken auf jeder Seite und halten Platz dafür frei
           . '<div class="wrap"><table class="tbm-page"><thead><tr><td><div class="tbm-doc">' . self::letterhead() . '</div></td></tr></thead><tbody><tr><td>' . self::render( $m, $items, false ) . '</td></tr></tbody></table></div></body></html>';
        exit;
    }

    public static function print_url( $id, $vid = 0 ) {
        return wp_nonce_url( admin_url( 'admin-post.php?action=tb_minutes_print&id=' . (int) $id . ( $vid ? '&version=' . (int) $vid : '' ) ), 'tb_minutes_print_' . (int) $id );
    }

    /** Reiter „Protokolle“ im Mitgliederbereich: freigegebene, für Mitglieder sichtbare MV-Protokolle. */
    public static function portal_tab( $member ) {
        $rows = self::query( [ 'member_visible' => 1 ] );
        $h = '<div class="tb-portal-minutes"><p>' . esc_html__( 'Freigegebene Protokolle der Mitgliederversammlungen.', 'club-manager' ) . '</p>';
        if ( ! $rows ) return $h . '<p>' . esc_html__( 'Noch keine Protokolle veröffentlicht.', 'club-manager' ) . '</p></div>';
        $h .= '<table><tr><th>' . esc_html__( 'Datum', 'club-manager' ) . '</th><th>' . esc_html__( 'Protokoll', 'club-manager' ) . '</th><th></th></tr>';
        foreach ( $rows as $r ) $h .= '<tr><td>' . esc_html( date_i18n( 'd.m.Y', strtotime( $r->meeting_date ) ) ) . '</td><td>' . esc_html( $r->title ) . '</td><td><a href="' . esc_url( self::print_url( $r->id ) ) . '" target="_blank">' . esc_html__( 'Öffnen / drucken', 'club-manager' ) . '</a></td></tr>';
        return $h . '</table></div>';
    }
}
