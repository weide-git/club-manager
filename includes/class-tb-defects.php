<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Mängelmeldung (Modul, Standard AUS).
 *
 * Meldewege: Helfer im Backend (immer, wenn das Modul an ist), Mitglieder im Mitgliederbereich
 * (eigener Schalter) und jeder über ein öffentliches Formular per QR-Code am Platz (eigener Schalter,
 * mit Captcha, Honeypot, Zeitsperre und Begrenzung je IP). Bis zu drei Fotos je Meldung in der
 * geschützten Ablage (TB_Media). Status, Dringlichkeit, Zuständiger, Verlauf mit Notizen, optionale
 * Zuordnung zu einem Inventar-Gegenstand. Benachrichtigung neuer Meldungen an eingetragene Adressen
 * und den Zuständigen des Gegenstands; Melder werden nur informiert, wenn das eingeschaltet ist.
 */
class TB_Defects {

    const STATUSES   = [ 'new' => 'Neu', 'in_progress' => 'In Arbeit', 'waiting' => 'Wartet (Material/Firma)', 'done' => 'Erledigt', 'rejected' => 'Kein Mangel / abgelehnt' ];
    const OPEN       = [ 'new', 'in_progress', 'waiting' ];
    const PRIORITIES = [ 'urgent' => 'Dringend (Gefahr)', 'high' => 'Hoch', 'normal' => 'Normal', 'low' => 'Niedrig' ];
    const SOURCES    = [ 'backend' => 'Backend', 'portal' => 'Mitgliederbereich', 'public' => 'QR-Code / Webseite', 'helper' => 'Helfer-Bereich' ];
    const MAX_PHOTOS = 3;

    public static function init() {
        add_shortcode( 'tennis_mangel', [ __CLASS__, 'shortcode' ] );
        add_shortcode( 'club_defects', [ __CLASS__, 'shortcode' ] );
        add_action( 'admin_post_nopriv_tb_defect_public', [ __CLASS__, 'handle_public' ] );
        add_action( 'admin_post_tb_defect_public',        [ __CLASS__, 'handle_public' ] );
        add_action( 'admin_post_tb_defect_portal',        [ __CLASS__, 'handle_portal' ] );
        add_action( 'tb_reminder_cron', [ __CLASS__, 'daily' ] );
    }

    // ── Schalter & Einstellungen (Standard AUS) ───────────────────────

    public static function active()          { return TB_Modules::enabled( 'defects' ); }
    public static function public_enabled()  { return self::active() && TB_Database::get_setting( 'defects_public_enabled', '0' ) === '1'; }
    public static function portal_enabled()  { return self::active() && TB_Portal::enabled() && TB_Database::get_setting( 'defects_portal_enabled', '0' ) === '1'; }
    public static function reporter_mail()   { return TB_Database::get_setting( 'defects_reporter_mail', '0' ) === '1'; }
    public static function purge_contacts()  { return TB_Database::get_setting( 'defects_purge_contacts', '0' ) === '1'; }
    public static function notify_emails()   { return TB_Inventory::parse_emails( TB_Database::get_setting( 'defects_notify_emails', '' ) ); }
    public static function page_url()        { return trim( (string) TB_Database::get_setting( 'defects_page_url', '' ) ); }
    public static function can_manage()      { return self::active() && ( current_user_can( 'administrator' ) || TB_Roles::user_can( 'tb_manage_defects' ) ); }

    /** Orte für die Auswahl: gepflegte Liste, sonst aktive Plätze plus übliche Bereiche. */
    public static function locations() {
        $raw = trim( (string) TB_Database::get_setting( 'defects_locations', '' ) );
        if ( $raw !== '' ) return array_values( array_filter( array_map( 'trim', preg_split( '/\r?\n/', $raw ) ) ) );
        $out = [];
        foreach ( (array) TB_Courts::get_all() as $c ) $out[] = $c->name;
        return array_merge( $out, [ 'Clubhaus', 'Umkleiden / Duschen', __( 'Außenanlage', 'club-manager' ), 'Sonstiges' ] );
    }

    // ── Meldungen ─────────────────────────────────────────────────────

    public static function get( $id ) {
        global $wpdb;
        return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}tb_defects WHERE id = %d", $id ) );
    }

    /** Filter: state (open|closed|all), status, priority, item_id, member_id, q, assigned (User-ID). */
    public static function query( array $f = [], $limit = 300 ) {
        global $wpdb;
        $t = $wpdb->prefix . 'tb_defects';
        $w = [ '1=1' ]; $a = [];
        $state = $f['state'] ?? 'open';
        if ( $state === 'open' )   $w[] = "status IN ('new','in_progress','waiting')";
        if ( $state === 'closed' ) $w[] = "status IN ('done','rejected')";
        if ( ! empty( $f['status'] ) && isset( self::STATUSES[ $f['status'] ] ) ) { $w[] = 'status = %s'; $a[] = $f['status']; }
        if ( ! empty( $f['priority'] ) && isset( self::PRIORITIES[ $f['priority'] ] ) ) { $w[] = 'priority = %s'; $a[] = $f['priority']; }
        if ( ! empty( $f['item_id'] ) ) { $w[] = 'item_id = %d'; $a[] = (int) $f['item_id']; }
        if ( ! empty( $f['member_id'] ) ) { $w[] = 'member_id = %d'; $a[] = (int) $f['member_id']; }
        if ( ! empty( $f['assigned'] ) ) { $w[] = 'assigned_user_id = %d'; $a[] = (int) $f['assigned']; }
        if ( ! empty( $f['q'] ) ) { $like = '%' . $wpdb->esc_like( $f['q'] ) . '%'; $w[] = '(title LIKE %s OR description LIKE %s OR location LIKE %s OR ref LIKE %s)'; array_push( $a, $like, $like, $like, $like ); }
        $order = $state === 'closed' ? 'ORDER BY COALESCE(resolved_at, updated_at, created_at) DESC'
               : "ORDER BY FIELD(priority,'urgent','high','normal','low'), created_at ASC";
        $sql = "SELECT * FROM {$t} WHERE " . implode( ' AND ', $w ) . " {$order} LIMIT " . (int) $limit;
        return $a ? $wpdb->get_results( $wpdb->prepare( $sql, $a ) ) : $wpdb->get_results( $sql );
    }

    public static function open_counts() {
        global $wpdb;
        $r = $wpdb->get_row( "SELECT COUNT(*) n, SUM(priority = 'urgent') u, SUM(status = 'new') nw FROM {$wpdb->prefix}tb_defects WHERE status IN ('new','in_progress','waiting')" );
        return [ 'open' => (int) $r->n, 'urgent' => (int) $r->u, 'new' => (int) $r->nw ];
    }

    public static function next_ref() {
        global $wpdb;
        $y = current_time( 'Y' );
        $n = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}tb_defects WHERE ref LIKE %s", 'M-' . $y . '-%' ) ) + 1;
        do { $ref = sprintf( 'M-%s-%04d', $y, $n++ ); } while ( $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$wpdb->prefix}tb_defects WHERE ref = %s", $ref ) ) );
        return $ref;
    }

    /**
     * Neue Meldung. $source: backend|portal|public. $files: $_FILES-Eintrag mit mehreren Dateien (name[] …) oder null.
     * Gibt die ID oder WP_Error zurück.
     */
    public static function create( array $d, $source = 'backend', $files = null, $member = null ) {
        global $wpdb;
        $title = trim( sanitize_text_field( $d['title'] ?? '' ) );
        if ( $title === '' ) return new WP_Error( 'title', __( 'Bitte kurz beschreiben, was kaputt ist.', 'club-manager' ) );
        $desc = trim( sanitize_textarea_field( $d['description'] ?? '' ) );
        $loc  = trim( sanitize_text_field( $d['location'] ?? '' ) );
        // Dringlichkeit: im Backend wählbar; Meldende setzen nur „Gefahr für Personen“ (→ dringend)
        $prio = ! empty( $d['danger'] ) ? 'urgent' : 'normal';
        if ( $source === 'backend' && isset( self::PRIORITIES[ $d['priority'] ?? '' ] ) ) $prio = $d['priority'];
        $item_id = absint( $d['item_id'] ?? 0 ) ?: null;
        if ( $item_id && ! ( TB_Inventory::active() && TB_Inventory::get_item( $item_id ) ) ) $item_id = null;

        $name = trim( sanitize_text_field( $d['reporter_name'] ?? '' ) );
        $mail = sanitize_email( $d['reporter_email'] ?? '' );
        $uid  = get_current_user_id() ?: null;
        if ( $member ) {
            $name = trim( $member->first_name . ' ' . $member->last_name );
            if ( ! $mail ) $mail = (string) $member->email;
        } elseif ( $uid && $name === '' && ( $u = get_userdata( $uid ) ) ) {
            $name = $u->display_name;
            if ( ! $mail && $source !== 'public' ) $mail = $u->user_email;
        }
        $row = [
            'ref' => self::next_ref(), 'title' => substr( $title, 0, 150 ), 'description' => $desc, 'location' => substr( $loc, 0, 150 ),
            'item_id' => $item_id, 'priority' => $prio, 'status' => 'new', 'source' => isset( self::SOURCES[ $source ] ) ? $source : 'backend',
            'reporter_name' => substr( $name, 0, 120 ), 'reporter_email' => is_email( $mail ) ? $mail : '',
            'member_id' => $member ? (int) $member->id : null, 'user_id' => $uid,
            'assigned_user_id' => ( $source === 'backend' && absint( $d['assigned_user_id'] ?? 0 ) ) ? absint( $d['assigned_user_id'] ) : null,
            'created_at' => current_time( 'mysql' ), 'updated_at' => current_time( 'mysql' ),
        ];
        // Ohne Zuständigen: den Zuständigen des Gegenstands übernehmen
        if ( ! $row['assigned_user_id'] && $item_id && ( $it = TB_Inventory::get_item( $item_id ) ) && $it->responsible_user_id ) $row['assigned_user_id'] = (int) $it->responsible_user_id;
        $wpdb->insert( $wpdb->prefix . 'tb_defects', $row );
        $id = (int) $wpdb->insert_id;
        if ( ! $id ) return new WP_Error( 'db', __( 'Die Meldung konnte nicht gespeichert werden.', 'club-manager' ) );

        $photo_err = self::attach_files( $id, $files );
        self::add_note( $id, __( 'Gemeldet über ', 'club-manager' ) . self::SOURCES[ $row['source'] ] . '.', '', 'new' );
        TB_Audit::log( 'create', 'defect', $id, $row['ref'] . ' ' . $row['title'], [ 'Ort' => $loc, 'Dringlichkeit' => self::PRIORITIES[ $prio ], 'Quelle' => self::SOURCES[ $row['source'] ] ] );
        self::notify_new( $id );
        if ( $source !== 'backend' && self::reporter_mail() && $row['reporter_email'] ) self::mail_reporter( $id, 'received' );
        return $photo_err ? new WP_Error( 'photo_partial', 'Die Meldung ' . $row['ref'] . __( ' wurde gespeichert. ', 'club-manager' ) . $photo_err, [ 'id' => $id ] ) : $id;
    }

    /** Hängt bis zu MAX_PHOTOS Fotos an. Gibt eine Fehlermeldung (Text) oder '' zurück. */
    public static function attach_files( $id, $files ) {
        if ( empty( $files ) || empty( $files['name'] ) ) return '';
        $have = count( self::photos( $id ) );
        $names = (array) $files['name']; $errs = [];
        foreach ( $names as $i => $n ) {
            if ( $n === '' || ( is_array( $files['error'] ) ? $files['error'][ $i ] : $files['error'] ) === UPLOAD_ERR_NO_FILE ) continue;
            if ( $have >= self::MAX_PHOTOS ) { $errs[] = __( 'Höchstens ', 'club-manager' ) . self::MAX_PHOTOS . ' Fotos je Meldung.'; break; }
            $one = is_array( $files['name'] )
                ? [ 'name' => $files['name'][ $i ], 'type' => $files['type'][ $i ], 'tmp_name' => $files['tmp_name'][ $i ], 'error' => $files['error'][ $i ], 'size' => $files['size'][ $i ] ]
                : $files;
            $r = TB_Media::save_upload( $one, 'defect', $id );
            if ( is_wp_error( $r ) ) $errs[] = sanitize_file_name( $one['name'] ) . ': ' . $r->get_error_message();
            elseif ( $r ) $have++;
            if ( ! is_array( $files['name'] ) ) break;
        }
        return implode( ' ', array_unique( $errs ) );
    }

    public static function photos( $id ) {
        global $wpdb;
        return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}tb_media WHERE owner_type = 'defect' AND owner_id = %d ORDER BY id", $id ) );
    }

    public static function notes( $id ) {
        global $wpdb;
        return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}tb_defect_notes WHERE defect_id = %d ORDER BY id DESC", $id ) );
    }

    public static function add_note( $id, $note, $from = '', $to = '' ) {
        global $wpdb;
        $uid = get_current_user_id();
        $wpdb->insert( $wpdb->prefix . 'tb_defect_notes', [
            'defect_id' => $id, 'user_id' => $uid ?: null, 'user_name' => $uid && ( $u = get_userdata( $uid ) ) ? $u->display_name : 'Meldeformular',
            'note' => $note, 'status_from' => $from, 'status_to' => $to, 'created_at' => current_time( 'mysql' ),
        ] );
    }

    /** Bearbeitung im Backend: Status, Dringlichkeit, Zuständiger, Ort, Gegenstand, Notiz, Ergebnis. */
    public static function update( $id, array $d ) {
        global $wpdb;
        $old = self::get( $id );
        if ( ! $old ) return new WP_Error( 'defect', __( 'Meldung nicht gefunden.', 'club-manager' ) );
        $status = isset( self::STATUSES[ $d['status'] ?? '' ] ) ? $d['status'] : $old->status;
        $prio   = isset( self::PRIORITIES[ $d['priority'] ?? '' ] ) ? $d['priority'] : $old->priority;
        $assign = absint( $d['assigned_user_id'] ?? 0 ) ?: null;
        $item   = array_key_exists( 'item_id', $d ) ? ( absint( $d['item_id'] ) ?: null ) : $old->item_id;
        if ( $item && ! ( TB_Inventory::active() && TB_Inventory::get_item( $item ) ) ) $item = $old->item_id;
        $note   = trim( sanitize_textarea_field( $d['note'] ?? '' ) );
        $resol  = array_key_exists( 'resolution', $d ) ? trim( sanitize_textarea_field( $d['resolution'] ) ) : (string) $old->resolution;
        if ( in_array( $status, [ 'done', 'rejected' ], true ) && ! in_array( $old->status, [ 'done', 'rejected' ], true ) && $resol === '' && $note === '' ) {
            return new WP_Error( 'resolution', __( 'Bitte kurz eintragen, was gemacht wurde (Feld „Erledigt durch / Ergebnis“ oder Notiz).', 'club-manager' ) );
        }
        $row = [
            'title' => substr( trim( sanitize_text_field( $d['title'] ?? $old->title ) ) ?: $old->title, 0, 150 ),
            'location' => substr( trim( sanitize_text_field( $d['location'] ?? $old->location ) ), 0, 150 ),
            'status' => $status, 'priority' => $prio, 'assigned_user_id' => $assign, 'item_id' => $item, 'resolution' => $resol,
            'resolved_at' => in_array( $status, [ 'done', 'rejected' ], true ) ? ( $old->resolved_at ?: current_time( 'mysql' ) ) : null,
            'updated_at' => current_time( 'mysql' ),
        ];
        $wpdb->update( $wpdb->prefix . 'tb_defects', $row, [ 'id' => $id ] );

        $parts = [];
        if ( $status !== $old->status ) $parts[] = 'Status: ' . self::STATUSES[ $old->status ] . ' → ' . self::STATUSES[ $status ];
        if ( $prio !== $old->priority ) $parts[] = 'Dringlichkeit: ' . self::PRIORITIES[ $old->priority ] . ' → ' . self::PRIORITIES[ $prio ];
        if ( (int) $assign !== (int) $old->assigned_user_id ) $parts[] = __( 'Zuständig: ', 'club-manager' ) . ( $assign && ( $u = get_userdata( $assign ) ) ? $u->display_name : '—' );
        if ( (int) $item !== (int) $old->item_id ) $parts[] = 'Gegenstand: ' . ( $item && ( $it = TB_Inventory::get_item( $item ) ) ? $it->inv_no . ' ' . $it->name : '—' );
        if ( $resol !== (string) $old->resolution && $resol !== '' ) $parts[] = 'Ergebnis: ' . $resol;
        if ( $note !== '' ) $parts[] = $note;
        if ( $parts ) self::add_note( $id, implode( "\n", $parts ), $status !== $old->status ? $old->status : '', $status !== $old->status ? $status : '' );
        if ( $parts ) TB_Audit::log( 'update', 'defect', $id, $old->ref . ' ' . $row['title'], [ 'Änderung' => implode( ' | ', $parts ) ] );

        if ( $assign && (int) $assign !== (int) $old->assigned_user_id && ! empty( $d['notify_assigned'] ) && $assign !== get_current_user_id() ) self::mail_assigned( $id, $assign );
        if ( self::reporter_mail() && $old->source !== 'backend' && $old->reporter_email && in_array( $status, [ 'done', 'rejected' ], true ) && $status !== $old->status ) self::mail_reporter( $id, 'closed' );
        // Gegenstand: Bei dringendem, offenem Mangel als „defekt“ kennzeichnen, wenn gewünscht
        if ( $item && ! empty( $d['mark_item_defect'] ) && ( $it = TB_Inventory::get_item( $item ) ) && $it->status === 'active' ) {
            $wpdb->update( $wpdb->prefix . 'tb_inventory_items', [ 'status' => 'defect', 'updated_at' => current_time( 'mysql' ) ], [ 'id' => $item ] );
            TB_Audit::log( 'update', 'inventory', $item, $it->inv_no . ' ' . $it->name, [ 'Status' => 'In Gebrauch → Defekt (Mangel ' . $old->ref . ')' ] );
        }
        return true;
    }

    public static function delete( $id ) {
        global $wpdb;
        $d = self::get( $id );
        if ( ! $d ) return new WP_Error( 'defect', __( 'Meldung nicht gefunden.', 'club-manager' ) );
        foreach ( self::photos( $id ) as $p ) TB_Media::delete( (int) $p->id );
        $wpdb->delete( $wpdb->prefix . 'tb_defect_notes', [ 'defect_id' => $id ] );
        $wpdb->delete( $wpdb->prefix . 'tb_defects', [ 'id' => $id ] );
        TB_Audit::log( 'delete', 'defect', $id, $d->ref . ' ' . $d->title );
        return true;
    }

    public static function assigned_label( $d ) {
        return $d->assigned_user_id && ( $u = get_userdata( (int) $d->assigned_user_id ) ) ? $u->display_name : '';
    }

    // ── E-Mails ───────────────────────────────────────────────────────

    private static function summary_html( $d ) {
        $item = $d->item_id && TB_Inventory::active() ? TB_Inventory::get_item( $d->item_id ) : null;
        return '<table style="border-collapse:collapse">'
            . '<tr><td style="padding:3px 14px 3px 0;color:#666">Nummer</td><td>' . esc_html( $d->ref ) . '</td></tr>'
            . '<tr><td style="padding:3px 14px 3px 0;color:#666">Was</td><td><strong>' . esc_html( $d->title ) . '</strong></td></tr>'
            . ( $d->location ? '<tr><td style="padding:3px 14px 3px 0;color:#666">Ort</td><td>' . esc_html( $d->location ) . '</td></tr>' : '' )
            . ( $item ? '<tr><td style="padding:3px 14px 3px 0;color:#666">Gegenstand</td><td>' . esc_html( $item->inv_no . ' ' . $item->name ) . '</td></tr>' : '' )
            . '<tr><td style="padding:3px 14px 3px 0;color:#666">Dringlichkeit</td><td>' . esc_html( self::PRIORITIES[ $d->priority ] ?? $d->priority ) . '</td></tr>'
            . ( $d->description ? '<tr><td style="padding:3px 14px 3px 0;color:#666;vertical-align:top">Beschreibung</td><td>' . nl2br( esc_html( $d->description ) ) . '</td></tr>' : '' )
            . '</table>';
    }

    private static function notify_new( $id ) {
        $d = self::get( $id );
        if ( ! $d ) return;
        $to = self::notify_emails();
        if ( $d->assigned_user_id && ( $u = get_userdata( (int) $d->assigned_user_id ) ) && is_email( $u->user_email ) ) $to[] = $u->user_email;
        $to = array_values( array_unique( $to ) );
        if ( ! $to ) return;
        $club = get_bloginfo( 'name' );
        $photos = count( self::photos( $id ) );
        $body = __( '<p>Es wurde ein neuer Mangel gemeldet', 'club-manager' ) . ( $d->reporter_name ? ' von <strong>' . esc_html( $d->reporter_name ) . '</strong>' : '' ) . ' (' . esc_html( self::SOURCES[ $d->source ] ?? $d->source ) . '):</p>'
              . self::summary_html( $d )
              . ( $photos ? '<p>' . $photos . __( ' Foto(s) angehängt – im Club Manager ansehen.</p>', 'club-manager' ) : '' )
              . '<p><a href="' . esc_url( admin_url( 'admin.php?page=tennis-defects&view=' . $id ) ) . __( '">Meldung im Club Manager öffnen</a></p>', 'club-manager' )
              . '<p style="color:#888;font-size:12px">Automatische Nachricht des Club Managers.</p>';
        $subject = ( $d->priority === 'urgent' ? '⚠ DRINGEND: ' : '🛠 ' ) . 'Mangel ' . $d->ref . ': ' . $d->title . ( $d->location ? ' – ' . $d->location : '' ) . ' – ' . $club;
        foreach ( $to as $e ) TB_Mailer::send_and_archive( $e, $subject, $body );
    }

    private static function mail_assigned( $id, $user_id ) {
        $d = self::get( $id ); $u = get_userdata( (int) $user_id );
        if ( ! $d || ! $u || ! is_email( $u->user_email ) ) return;
        $body = '<p>Hallo ' . esc_html( $u->display_name ) . __( ',</p><p>dir wurde dieser Mangel zugewiesen:</p>', 'club-manager' ) . self::summary_html( $d )
              . '<p><a href="' . esc_url( admin_url( 'admin.php?page=tennis-defects&view=' . $id ) ) . __( '">Meldung öffnen</a></p>', 'club-manager' );
        TB_Mailer::send_and_archive( $u->user_email, '🛠 Dir zugewiesen: ' . $d->ref . ' ' . $d->title . ' – ' . get_bloginfo( 'name' ), $body );
    }

    private static function mail_reporter( $id, $what ) {
        $d = self::get( $id );
        if ( ! $d || ! is_email( $d->reporter_email ) ) return;
        $club = get_bloginfo( 'name' );
        $hello = '<p>Hallo' . ( $d->reporter_name ? ' ' . esc_html( $d->reporter_name ) : '' ) . ',</p>';
        if ( $what === 'received' ) {
            $body = $hello . __( '<p>danke für deine Meldung! Wir kümmern uns darum.</p>', 'club-manager' ) . self::summary_html( $d ) . __( '<p>Viele Grüße<br>', 'club-manager' ) . esc_html( $club ) . '</p>';
            TB_Mailer::send_and_archive( $d->reporter_email, __( 'Danke für deine Mängelmeldung ', 'club-manager' ) . $d->ref . ' – ' . $club, $body );
        } else {
            $txt = $d->status === 'done' ? __( 'der von dir gemeldete Mangel ist erledigt.', 'club-manager' ) : __( 'wir haben uns deine Meldung angesehen und dabei keinen Handlungsbedarf festgestellt.', 'club-manager' );
            $body = $hello . '<p>' . $txt . '</p>' . self::summary_html( $d ) . ( $d->resolution ? '<p><strong>Ergebnis:</strong> ' . nl2br( esc_html( $d->resolution ) ) . '</p>' : '' ) . __( '<p>Danke fürs Melden!<br>', 'club-manager' ) . esc_html( $club ) . '</p>';
            TB_Mailer::send_and_archive( $d->reporter_email, __( 'Deine Mängelmeldung ', 'club-manager' ) . $d->ref . ': ' . self::STATUSES[ $d->status ] . ' – ' . $club, $body );
        }
    }

    // ── Täglich: Kontaktdaten öffentlicher Melder nach 12 Monaten entfernen (Standard AUS) ──

    public static function daily() {
        global $wpdb;
        if ( ! self::active() || ! self::purge_contacts() ) return 0;
        $cut = date( 'Y-m-d H:i:s', strtotime( '-12 months', strtotime( current_time( 'mysql' ) ) ) );
        return (int) $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->prefix}tb_defects SET reporter_name = '', reporter_email = '' WHERE member_id IS NULL AND status IN ('done','rejected') AND resolved_at IS NOT NULL AND resolved_at < %s AND (reporter_name <> '' OR reporter_email <> '')", $cut ) );
    }

    // ── Formular (öffentlich und Mitgliederbereich) ───────────────────

    public static function styles() {
        return '<style>.tb-defect{max-width:640px;margin:0 auto}.tb-defect label{display:block;margin:12px 0 4px;font-weight:600}.tb-defect input[type=text],.tb-defect input[type=email],.tb-defect select,.tb-defect textarea{width:100%;box-sizing:border-box;padding:9px;border:1px solid #bbb;border-radius:6px;font-size:16px}'
             . '.tb-defect textarea{min-height:90px}.tb-defect .tbd-btn{display:inline-block;margin-top:16px;padding:11px 22px;background:#b01c2e;color:#fff;border:0;border-radius:6px;cursor:pointer;font-size:16px}.tb-defect .tbd-box{border:1px solid #ddd;border-radius:8px;padding:12px 16px;margin:12px 0;background:#fafafa}'
             . '.tb-defect .ok{background:#e7f6ea;border-color:#9bd3a6}.tb-defect .err{background:#fdecea;border-color:#f1aeb5}.tb-defect .muted{color:#666;font-size:13px;font-weight:400}.tb-defect .tbd-hp{position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden}'
             . '.tb-defect .tbd-danger{display:flex;gap:8px;align-items:flex-start;font-weight:400;background:#fff4e5;border:1px solid #f0c27a;border-radius:6px;padding:8px 10px}.tb-defect .tbd-danger input{margin-top:3px}</style>';
    }

    /** Formular-HTML. $mode: public|portal. */
    public static function form_html( $mode, $member = null ) {
        $locs = self::locations();
        $pre  = sanitize_text_field( wp_unslash( $_GET['ort'] ?? '' ) );
        $action = $mode === 'portal' ? 'tb_defect_portal' : 'tb_defect_public';
        $h  = '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" enctype="multipart/form-data" class="tb-defect-form">';
        $h .= wp_nonce_field( $action, '_wpnonce', true, false ) . '<input type="hidden" name="action" value="' . esc_attr( $action ) . '">';
        if ( $member ) $h .= '<input type="hidden" name="member_id" value="' . (int) $member->id . '">';
        $h .= '<input type="hidden" name="back" value="' . esc_attr( remove_query_arg( [ 'tbd_ok', 'tbd_err' ] ) ) . '"><input type="hidden" name="ts" value="' . time() . '">';
        $h .= '<label>' . esc_html__( 'Wo?', 'club-manager' ) . '</label><select name="location" required><option value="">— ' . esc_html__( 'bitte wählen', 'club-manager' ) . ' —</option>';
        $found = false;
        foreach ( $locs as $l ) { $sel = ( $pre !== '' && strcasecmp( $pre, $l ) === 0 ); $found = $found || $sel; $h .= '<option' . ( $sel ? ' selected' : '' ) . '>' . esc_html( $l ) . '</option>'; }
        if ( $pre !== '' && ! $found ) $h .= '<option selected>' . esc_html( $pre ) . '</option>';
        $h .= '</select>';
        $h .= '<label>' . esc_html__( 'Was ist kaputt oder fehlt?', 'club-manager' ) . '</label><input type="text" name="title" maxlength="150" required placeholder="' . esc_attr__( 'z. B. Netzkurbel klemmt, Linie lose, Dusche tropft', 'club-manager' ) . '">';
        $h .= '<label>' . esc_html__( 'Genauer beschrieben', 'club-manager' ) . ' <span class="muted">(' . esc_html__( 'optional', 'club-manager' ) . ')</span></label><textarea name="description" maxlength="2000"></textarea>';
        $h .= '<label class="tbd-danger"><input type="checkbox" name="danger" value="1"> <span>' . esc_html__( 'Es besteht Verletzungsgefahr oder Gefahr für Personen.', 'club-manager' ) . '</span></label>';
        $h .= '<label>' . esc_html__( 'Fotos', 'club-manager' ) . ' <span class="muted">(' . sprintf( esc_html__( 'optional, bis zu %d – Kamera oder Galerie', 'club-manager' ), self::MAX_PHOTOS ) . ')</span></label><input type="file" name="photos[]" accept="image/*" multiple>';
        if ( $mode === 'public' ) {
            $u = is_user_logged_in() ? wp_get_current_user() : null;
            $h .= '<label>' . esc_html__( 'Dein Name', 'club-manager' ) . ' <span class="muted">(' . esc_html__( 'optional', 'club-manager' ) . ')</span></label><input type="text" name="reporter_name" maxlength="120" value="' . esc_attr( $u ? $u->display_name : '' ) . '">';
            $h .= '<label>' . esc_html__( 'Deine E-Mail', 'club-manager' ) . ' <span class="muted">(' . esc_html( self::reporter_mail() ? __( 'optional – dann sagen wir Bescheid, wenn es erledigt ist', 'club-manager' ) : __( 'optional, für Rückfragen', 'club-manager' ) ) . ')</span></label><input type="email" name="reporter_email" maxlength="190" value="' . esc_attr( $u ? $u->user_email : '' ) . '">';
            $h .= '<div class="tbd-hp" aria-hidden="true"><label>Website</label><input type="text" name="website" tabindex="-1" autocomplete="off"></div>';
            $h .= TB_Captcha::render();
            $h .= '<p class="muted">' . esc_html__( 'Die Angaben und Fotos werden nur zur Bearbeitung der Meldung durch den Verein verwendet.', 'club-manager' ) . '</p>';
        }
        $h .= '<button type="submit" class="tbd-btn">' . esc_html__( 'Mangel melden', 'club-manager' ) . '</button></form>';
        return $h;
    }

    private static function messages() {
        $h = '';
        if ( ! empty( $_GET['tbd_ok'] ) )  $h .= '<div class="tbd-box ok">' . esc_html( urldecode( (string) $_GET['tbd_ok'] ) ) . '</div>';
        if ( ! empty( $_GET['tbd_err'] ) ) $h .= '<div class="tbd-box err">' . esc_html( urldecode( (string) $_GET['tbd_err'] ) ) . '</div>';
        return $h;
    }

    /** Shortcode [club_defects] – öffentliches Meldeformular (unsichtbar, solange ausgeschaltet). */
    public static function shortcode() {
        if ( ! self::public_enabled() ) return '';
        TB_Captcha::enqueue();
        $h = self::styles() . '<div class="tb-defect">' . self::messages();
        if ( ! empty( $_GET['tbd_ok'] ) ) {
            $h .= '<p><a href="' . esc_url( remove_query_arg( [ 'tbd_ok', 'tbd_err' ] ) ) . '">' . esc_html__( 'Weiteren Mangel melden', 'club-manager' ) . '</a></p></div>';
            return $h;
        }
        return $h . self::form_html( 'public' ) . '</div>';
    }

    /** Reiter im Mitgliederbereich: Formular plus eigene Meldungen mit Status. */
    public static function portal_tab( $member ) {
        global $wpdb;
        $h = self::styles() . '<div class="tb-defect">' . self::messages() . self::form_html( 'portal', $member );
        $mine = $wpdb->get_results( $wpdb->prepare( "SELECT ref, title, location, status, created_at FROM {$wpdb->prefix}tb_defects WHERE member_id = %d ORDER BY id DESC LIMIT 10", $member->id ) );
        if ( $mine ) {
            $h .= '<h3>' . esc_html__( 'Deine letzten Meldungen', 'club-manager' ) . '</h3><table><tr><th>' . esc_html__( 'Datum', 'club-manager' ) . '</th><th>' . esc_html__( 'Was', 'club-manager' ) . '</th><th>' . esc_html__( 'Stand', 'club-manager' ) . '</th></tr>';
            foreach ( $mine as $r ) $h .= '<tr><td>' . esc_html( date_i18n( 'd.m.Y', strtotime( $r->created_at ) ) ) . '</td><td>' . esc_html( $r->title . ( $r->location ? ' (' . $r->location . ')' : '' ) ) . '</td><td>' . esc_html( self::STATUSES[ $r->status ] ?? $r->status ) . '</td></tr>';
            $h .= '</table>';
        }
        return $h . '</div>';
    }

    private static function back( $url, $result, $ok ) {
        $url = $url ? wp_validate_redirect( $url, home_url( '/' ) ) : ( wp_get_referer() ?: home_url( '/' ) );
        $url = remove_query_arg( [ 'tbd_ok', 'tbd_err' ], $url );
        $arg = is_wp_error( $result ) && $result->get_error_code() !== 'photo_partial' ? [ 'tbd_err' => rawurlencode( $result->get_error_message() ) ] : [ 'tbd_ok' => rawurlencode( is_wp_error( $result ) ? $result->get_error_message() : $ok ) ];
        wp_safe_redirect( add_query_arg( $arg, $url ) );
        exit;
    }

    private static function upload_too_big() {
        return empty( $_POST ) && (int) ( $_SERVER['CONTENT_LENGTH'] ?? 0 ) > 0;
    }

    public static function handle_public() {
        if ( self::upload_too_big() ) self::back( wp_get_referer(), new WP_Error( 'size', __( 'Die Fotos sind zusammen zu groß. Bitte weniger oder kleinere Fotos wählen.', 'club-manager' ) ), '' );
        if ( ! self::public_enabled() ) wp_die( __( 'Nicht verfügbar.', 'club-manager' ), '', [ 'response' => 404 ] );
        $back = wp_unslash( $_POST['back'] ?? '' );
        // Spamschutz: Honeypot, Mindest-Ausfüllzeit, Begrenzung je IP, Captcha (falls eingerichtet)
        if ( ! empty( $_POST['website'] ) || ( time() - (int) ( $_POST['ts'] ?? 0 ) ) < 3 ) self::back( $back, true, __( 'Danke für deine Meldung!', 'club-manager' ) );
        if ( TB_Security::is_rate_limited( 'defect_public', 10, HOUR_IN_SECONDS ) ) self::back( $back, new WP_Error( 'rate', __( 'Es wurden in kurzer Zeit sehr viele Meldungen abgeschickt. Bitte später erneut versuchen.', 'club-manager' ) ), '' );
        // Nonce wird bei Gästen mit Seiten-Cache oft ungültig – deshalb nur prüfen, wenn jemand angemeldet ist
        if ( is_user_logged_in() && ! wp_verify_nonce( $_POST['_wpnonce'] ?? '', 'tb_defect_public' ) ) self::back( $back, new WP_Error( 'nonce', __( 'Die Seite war zu lange offen. Bitte neu laden und erneut absenden.', 'club-manager' ) ), '' );
        $cap = TB_Captcha::verify( $_POST[ TB_Captcha::response_field_name() ] ?? '' );
        if ( is_wp_error( $cap ) ) self::back( $back, $cap, '' );
        TB_Security::increment_rate_limit( 'defect_public', HOUR_IN_SECONDS );
        $in = wp_unslash( $_POST );
        unset( $in['priority'], $in['item_id'], $in['assigned_user_id'] );
        $r = self::create( $in, 'public', $_FILES['photos'] ?? null );
        self::back( $back, $r, __( 'Danke! Deine Meldung ist eingegangen', 'club-manager' ) . ( is_int( $r ) && ( $d = self::get( $r ) ) ? ' (Nummer ' . $d->ref . ')' : '' ) . __( '. Wir kümmern uns darum.', 'club-manager' ) );
    }

    public static function handle_portal() {
        if ( self::upload_too_big() ) self::back( wp_get_referer(), new WP_Error( 'size', __( 'Die Fotos sind zusammen zu groß. Bitte weniger oder kleinere Fotos wählen.', 'club-manager' ) ), '' );
        check_admin_referer( 'tb_defect_portal' );
        if ( ! self::portal_enabled() ) wp_die( __( 'Nicht verfügbar.', 'club-manager' ) );
        $mid = absint( $_POST['member_id'] ?? 0 ); $member = null;
        foreach ( TB_Portal::members_for_user( get_current_user_id() ) as $m ) if ( (int) $m->id === $mid ) $member = $m;
        if ( ! $member ) wp_die( __( 'Nicht verfügbar.', 'club-manager' ) );
        $in = wp_unslash( $_POST );
        unset( $in['priority'], $in['item_id'], $in['assigned_user_id'], $in['reporter_name'], $in['reporter_email'] );
        $r = self::create( $in, 'portal', $_FILES['photos'] ?? null, $member );
        self::back( wp_unslash( $_POST['back'] ?? '' ), $r, __( 'Danke! Deine Meldung ist eingegangen', 'club-manager' ) . ( is_int( $r ) && ( $d = self::get( $r ) ) ? ' (Nummer ' . $d->ref . ')' : '' ) . '.' );
    }
}
