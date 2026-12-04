<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Inventarliste (Modul, Standard AUS).
 *
 * Gegenstände mit Inventarnummer, Kategorie, Standort, Zuständigem, Anzahl, Anschaffung und Wert
 * (für die Versicherung), Foto, optionalen Prüf-/Wartungsterminen (Intervall in Monaten, nächster
 * Termin, Erinnerung per Sammelmail) und optionaler Ausleihe an Mitglieder oder andere Personen.
 * Verlauf je Gegenstand: Prüfungen, Wartungen, Reparaturen, Notizen, Ausleihen und – wenn das Modul
 * Mängelmeldung aktiv ist – zugeordnete Mängel. Fotos liegen in der geschützten Ablage (TB_Media).
 */
class TB_Inventory {

    const STATUSES = [ 'active' => 'In Gebrauch', 'defect' => 'Defekt / außer Betrieb', 'retired' => 'Ausgemustert' ];
    const EVENTS   = [ 'inspection' => 'Prüfung', 'maintenance' => 'Wartung', 'repair' => 'Reparatur', 'note' => 'Notiz' ];
    const RESULTS  = [ 'ok' => 'in Ordnung', 'issues' => 'Mängel festgestellt', 'failed' => 'nicht bestanden' ];
    const DOC_TYPES = [ 'invoice' => 'Rechnung', 'warranty' => 'Garantie / Gewährleistung', 'manual' => 'Bedienungsanleitung', 'inspection' => 'Prüfprotokoll / Prüfbericht', 'contract' => 'Vertrag / Wartungsvertrag', 'other' => 'Sonstiges' ];

    public static function init() {
        add_action( 'tb_reminder_cron', [ __CLASS__, 'daily' ] );
    }

    // ── Schalter & Einstellungen (Standard AUS) ───────────────────────

    public static function active()                 { return TB_Modules::enabled( 'inventory' ); }
    public static function reminder_enabled()       { return TB_Database::get_setting( 'inventory_reminder_enabled', '0' ) === '1'; }
    public static function reminder_days()          { return max( 1, min( 90, (int) TB_Database::get_setting( 'inventory_reminder_days', 14 ) ) ); }
    public static function loan_reminder_enabled()  { return TB_Database::get_setting( 'inventory_loan_reminder_enabled', '0' ) === '1'; }
    public static function reminder_emails()        { return self::parse_emails( TB_Database::get_setting( 'inventory_reminder_emails', '' ) ); }
    public static function can_manage()             { return self::active() && ( current_user_can( 'administrator' ) || TB_Roles::user_can( 'tb_manage_inventory' ) ); }

    public static function parse_emails( $raw ) {
        $out = [];
        foreach ( preg_split( '/[,;\s]+/', (string) $raw ) as $e ) { $e = sanitize_email( $e ); if ( $e && is_email( $e ) ) $out[] = $e; }
        return array_values( array_unique( $out ) );
    }

    // ── Gegenstände ───────────────────────────────────────────────────

    public static function get_item( $id ) {
        global $wpdb;
        return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}tb_inventory_items WHERE id = %d", $id ) );
    }

    /** Gegenstände mit Filtern: status (active|defect|retired|all|current), category, location, q, due (nur fällige Prüfungen). */
    public static function get_items( array $f = [] ) {
        global $wpdb;
        $t = $wpdb->prefix . 'tb_inventory_items';
        $w = [ '1=1' ]; $a = [];
        $st = $f['status'] ?? 'current';
        if ( $st === 'current' ) $w[] = "status <> 'retired'";
        elseif ( isset( self::STATUSES[ $st ] ) ) { $w[] = 'status = %s'; $a[] = $st; }
        if ( ! empty( $f['category'] ) ) { $w[] = 'category = %s'; $a[] = $f['category']; }
        if ( ! empty( $f['location'] ) ) { $w[] = 'location = %s'; $a[] = $f['location']; }
        if ( ! empty( $f['q'] ) ) { $like = '%' . $wpdb->esc_like( $f['q'] ) . '%'; $w[] = '(name LIKE %s OR inv_no LIKE %s OR serial_no LIKE %s OR manufacturer LIKE %s OR notes LIKE %s)'; array_push( $a, $like, $like, $like, $like, $like ); }
        if ( ! empty( $f['due'] ) ) { $w[] = "status <> 'retired' AND next_inspection IS NOT NULL AND next_inspection <= %s"; $a[] = date( 'Y-m-d', strtotime( '+' . self::reminder_days() . ' days', strtotime( current_time( 'Y-m-d' ) ) ) ); }
        if ( isset( $f['lendable'] ) ) $w[] = 'lendable = 1';
        $sql = "SELECT * FROM {$t} WHERE " . implode( ' AND ', $w ) . ( ! empty( $f['due'] ) ? ' ORDER BY next_inspection, name' : ' ORDER BY category, name' );
        return $a ? $wpdb->get_results( $wpdb->prepare( $sql, $a ) ) : $wpdb->get_results( $sql );
    }

    public static function distinct( $col ) {
        global $wpdb;
        if ( ! in_array( $col, [ 'category', 'location' ], true ) ) return [];
        return $wpdb->get_col( "SELECT DISTINCT {$col} FROM {$wpdb->prefix}tb_inventory_items WHERE {$col} <> '' ORDER BY {$col}" );
    }

    private static function date_or_null( $v ) { $v = trim( (string) $v ); return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $v ) ? $v : null; }
    private static function money_or_null( $v ) { $v = trim( str_replace( [ ' ', '€' ], '', (string) $v ) ); if ( $v === '' ) return null; if ( strpos( $v, ',' ) !== false ) $v = str_replace( [ '.', ',' ], [ '', '.' ], $v ); return is_numeric( $v ) ? round( max( 0, (float) $v ), 2 ) : null; }

    public static function next_inv_no() {
        global $wpdb;
        $n = (int) $wpdb->get_var( "SELECT MAX(id) FROM {$wpdb->prefix}tb_inventory_items" ) + 1;
        do { $no = sprintf( 'INV-%04d', $n++ ); } while ( $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$wpdb->prefix}tb_inventory_items WHERE inv_no = %s", $no ) ) );
        return $no;
    }

    /** Anlegen oder ändern. Gibt die ID oder WP_Error zurück. */
    public static function save_item( array $d ) {
        global $wpdb;
        $t  = $wpdb->prefix . 'tb_inventory_items';
        $id = absint( $d['id'] ?? 0 );
        $old = $id ? self::get_item( $id ) : null;
        if ( $id && ! $old ) return new WP_Error( 'item', 'Gegenstand nicht gefunden.' );
        $name = trim( sanitize_text_field( $d['name'] ?? '' ) );
        if ( $name === '' ) return new WP_Error( 'name', 'Bitte eine Bezeichnung angeben.' );
        $inv_no = trim( sanitize_text_field( $d['inv_no'] ?? '' ) );
        if ( $inv_no === '' ) $inv_no = $old && $old->inv_no !== '' ? $old->inv_no : self::next_inv_no();
        if ( $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$t} WHERE inv_no = %s AND id <> %d", $inv_no, $id ) ) ) return new WP_Error( 'inv_no', 'Die Inventarnummer ' . $inv_no . ' ist schon vergeben.' );

        $interval = absint( $d['inspection_interval_months'] ?? 0 ) ?: null;
        $next     = self::date_or_null( $d['next_inspection'] ?? '' );
        $status   = isset( self::STATUSES[ $d['status'] ?? '' ] ) ? $d['status'] : 'active';
        $resp     = absint( $d['responsible_user_id'] ?? 0 ) ?: null;
        $row = [
            'inv_no' => substr( $inv_no, 0, 30 ), 'name' => substr( $name, 0, 150 ),
            'category' => substr( trim( sanitize_text_field( $d['category'] ?? '' ) ), 0, 80 ),
            'location' => substr( trim( sanitize_text_field( $d['location'] ?? '' ) ), 0, 150 ),
            'responsible_user_id' => $resp,
            'responsible_name' => $resp ? '' : substr( trim( sanitize_text_field( $d['responsible_name'] ?? '' ) ), 0, 120 ),
            'quantity' => max( 1, min( 100000, absint( $d['quantity'] ?? 1 ) ) ),
            'manufacturer' => substr( sanitize_text_field( $d['manufacturer'] ?? '' ), 0, 120 ),
            'serial_no' => substr( sanitize_text_field( $d['serial_no'] ?? '' ), 0, 80 ),
            'purchase_date' => self::date_or_null( $d['purchase_date'] ?? '' ),
            'purchase_price' => self::money_or_null( $d['purchase_price'] ?? '' ),
            'current_value' => self::money_or_null( $d['current_value'] ?? '' ),
            'supplier' => substr( sanitize_text_field( $d['supplier'] ?? '' ), 0, 150 ),
            'warranty_until' => self::date_or_null( $d['warranty_until'] ?? '' ),
            'insured' => ! empty( $d['insured'] ) ? 1 : 0,
            'inspection_interval_months' => $interval,
            // Ohne Datum, aber mit Intervall: ab heute rechnen (bei Bestand nur, wenn noch kein Termin gesetzt war)
            'next_inspection' => $next ?: ( $interval && ( ! $old || ! $old->next_inspection ) ? date( 'Y-m-d', strtotime( '+' . $interval . ' months', strtotime( current_time( 'Y-m-d' ) ) ) ) : null ),
            'inspection_task' => substr( sanitize_text_field( $d['inspection_task'] ?? '' ), 0, 255 ),
            'lendable' => ! empty( $d['lendable'] ) ? 1 : 0,
            'status' => $status,
            'retired_at' => $status === 'retired' ? ( self::date_or_null( $d['retired_at'] ?? '' ) ?: ( $old && $old->retired_at ? $old->retired_at : current_time( 'Y-m-d' ) ) ) : null,
            'retired_reason' => $status === 'retired' ? substr( sanitize_text_field( $d['retired_reason'] ?? '' ), 0, 255 ) : '',
            'notes' => sanitize_textarea_field( $d['notes'] ?? '' ),
            'updated_at' => current_time( 'mysql' ),
        ];
        // Termin geändert → Erinnerung für den neuen Termin wieder zulassen
        if ( ! $old || $old->next_inspection !== $row['next_inspection'] ) $row['inspection_reminded_for'] = null;

        if ( $id ) {
            $wpdb->update( $t, $row, [ 'id' => $id ] );
            $changes = [];
            foreach ( [ 'name' => 'Bezeichnung', 'location' => 'Standort', 'status' => 'Status', 'quantity' => 'Anzahl', 'current_value' => 'Zeitwert', 'next_inspection' => 'Nächste Prüfung' ] as $k => $label )
                if ( (string) $old->$k !== (string) $row[ $k ] ) $changes[ $label ] = $old->$k . ' → ' . $row[ $k ];
            TB_Audit::log( 'update', 'inventory', $id, $row['inv_no'] . ' ' . $row['name'], $changes ?: null );
        } else {
            $row['created_at'] = current_time( 'mysql' );
            $wpdb->insert( $t, $row );
            $id = (int) $wpdb->insert_id;
            if ( ! $id ) return new WP_Error( 'db', 'Der Gegenstand konnte nicht gespeichert werden.' );
            TB_Audit::log( 'create', 'inventory', $id, $row['inv_no'] . ' ' . $row['name'] );
        }
        return $id;
    }

    public static function set_photo( $id, $file ) {
        global $wpdb;
        $item = self::get_item( $id );
        if ( ! $item ) return new WP_Error( 'item', 'Gegenstand nicht gefunden.' );
        $mid = TB_Media::save_upload( $file, 'inventory_item', $id );
        if ( is_wp_error( $mid ) || ! $mid ) return $mid;
        if ( $item->photo_id ) TB_Media::delete( (int) $item->photo_id );
        $wpdb->update( $wpdb->prefix . 'tb_inventory_items', [ 'photo_id' => $mid ], [ 'id' => $id ] );
        return $mid;
    }

    // ── Belege und Dokumente je Gegenstand ────────────────────────────

    /** Datei passend speichern: Fotos verkleinert über save_upload, PDF/Word/Text unverändert über save_document. */
    private static function store_file( $file, $owner_type, $owner_id ) {
        if ( empty( $file['name'] ) || ( $file['error'] ?? UPLOAD_ERR_NO_FILE ) === UPLOAD_ERR_NO_FILE ) return 0;
        if ( $file['error'] !== UPLOAD_ERR_OK || ! is_uploaded_file( $file['tmp_name'] ) ) return new WP_Error( 'upload', sanitize_file_name( $file['name'] ) . ': Upload fehlgeschlagen (zu groß?).' );
        $ext = strtolower( pathinfo( $file['name'], PATHINFO_EXTENSION ) );
        return in_array( $ext, [ 'pdf', 'docx', 'txt' ], true )
            ? TB_Media::save_document( $file['tmp_name'], $file['name'], $owner_type, $owner_id )
            : TB_Media::save_upload( $file, $owner_type, $owner_id );
    }

    public static function documents( $item_id ) {
        global $wpdb;
        return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}tb_media WHERE owner_type = 'inventory_doc' AND owner_id = %d ORDER BY FIELD(label,'invoice','warranty','manual','inspection','contract','other'), id", $item_id ) );
    }

    /** Belege hochladen ($files = $_FILES-Eintrag mit mehreren Dateien). Gibt [ Anzahl, Fehlertexte ] zurück. */
    public static function add_documents( $item_id, $files, $type = 'other' ) {
        global $wpdb;
        $item = self::get_item( $item_id );
        if ( ! $item ) return [ 0, [ 'Gegenstand nicht gefunden.' ] ];
        $type = isset( self::DOC_TYPES[ $type ] ) ? $type : 'other';
        $n = 0; $errs = [];
        foreach ( (array) ( $files['name'] ?? [] ) as $i => $name ) {
            $one = [ 'name' => $name, 'type' => $files['type'][ $i ] ?? '', 'tmp_name' => $files['tmp_name'][ $i ] ?? '', 'error' => $files['error'][ $i ] ?? UPLOAD_ERR_NO_FILE, 'size' => $files['size'][ $i ] ?? 0 ];
            $r = self::store_file( $one, 'inventory_doc', $item_id );
            if ( is_wp_error( $r ) ) { $errs[] = $r->get_error_message(); continue; }
            if ( $r ) { $wpdb->update( $wpdb->prefix . 'tb_media', [ 'label' => $type ], [ 'id' => $r ] ); $n++; }
        }
        if ( $n ) TB_Audit::log( 'update', 'inventory', $item_id, $item->inv_no . ' ' . $item->name, [ 'Beleg hinzugefügt' => self::DOC_TYPES[ $type ] . ' (' . $n . ')' ] );
        return [ $n, $errs ];
    }

    public static function delete_document( $item_id, $media_id ) {
        $m = TB_Media::get( $media_id );
        if ( ! $m || $m->owner_type !== 'inventory_doc' || (int) $m->owner_id !== (int) $item_id ) return new WP_Error( 'doc', 'Beleg nicht gefunden.' );
        TB_Media::delete( (int) $media_id );
        $item = self::get_item( $item_id );
        TB_Audit::log( 'update', 'inventory', $item_id, $item ? $item->inv_no . ' ' . $item->name : '', [ 'Beleg gelöscht' => ( self::DOC_TYPES[ $m->label ] ?? 'Beleg' ) . ': ' . $m->original_name ] );
        return true;
    }

    /** Endgültig löschen (mit Verlauf, Ausleihen und Fotos). Zugeordnete Mängel bleiben, verlieren nur die Zuordnung. */
    public static function delete_item( $id ) {
        global $wpdb;
        $item = self::get_item( $id );
        if ( ! $item ) return new WP_Error( 'item', 'Gegenstand nicht gefunden.' );
        $p = $wpdb->prefix;
        foreach ( $wpdb->get_col( $wpdb->prepare( "SELECT id FROM {$p}tb_media WHERE (owner_type IN ('inventory_item','inventory_doc') AND owner_id = %d) OR (owner_type = 'inventory_event' AND owner_id IN (SELECT id FROM {$p}tb_inventory_events WHERE item_id = %d))", $id, $id ) ) as $mid ) TB_Media::delete( (int) $mid );
        $wpdb->delete( $p . 'tb_inventory_events', [ 'item_id' => $id ] );
        $wpdb->delete( $p . 'tb_inventory_loans', [ 'item_id' => $id ] );
        $wpdb->query( $wpdb->prepare( "UPDATE {$p}tb_defects SET item_id = NULL WHERE item_id = %d", $id ) );
        $wpdb->delete( $p . 'tb_inventory_items', [ 'id' => $id ] );
        TB_Audit::log( 'delete', 'inventory', $id, $item->inv_no . ' ' . $item->name );
        return true;
    }

    public static function responsible_label( $item ) {
        if ( $item->responsible_user_id && ( $u = get_userdata( (int) $item->responsible_user_id ) ) ) return $u->display_name;
        return $item->responsible_name;
    }

    public static function responsible_email( $item ) {
        if ( $item->responsible_user_id && ( $u = get_userdata( (int) $item->responsible_user_id ) ) ) return $u->user_email;
        return '';
    }

    /** Personen, die als Zuständige wählbar sind: Administratoren und Helfer. */
    public static function staff_users() {
        $users = get_users( [ 'role__in' => [ 'administrator', 'tb_helper' ], 'orderby' => 'display_name', 'fields' => [ 'ID', 'display_name', 'user_email' ] ] );
        return $users ?: [];
    }

    // ── Prüfung, Wartung, Verlauf ─────────────────────────────────────

    public static function events( $item_id ) {
        global $wpdb;
        return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}tb_inventory_events WHERE item_id = %d ORDER BY event_date DESC, id DESC", $item_id ) );
    }

    /** Eintrag im Verlauf. Eine Prüfung setzt den nächsten Termin (Datum + Intervall), sofern ein Intervall hinterlegt ist. */
    public static function add_event( $item_id, array $d, $file = null ) {
        global $wpdb;
        $item = self::get_item( $item_id );
        if ( ! $item ) return new WP_Error( 'item', 'Gegenstand nicht gefunden.' );
        $type = isset( self::EVENTS[ $d['type'] ?? '' ] ) ? $d['type'] : 'note';
        $date = self::date_or_null( $d['event_date'] ?? '' ) ?: current_time( 'Y-m-d' );
        if ( $date > current_time( 'Y-m-d' ) ) return new WP_Error( 'date', 'Das Datum darf nicht in der Zukunft liegen.' );
        $note = sanitize_textarea_field( $d['note'] ?? '' );
        $result = in_array( $type, [ 'inspection', 'maintenance' ], true ) && isset( self::RESULTS[ $d['result'] ?? '' ] ) ? $d['result'] : '';
        if ( $type === 'note' && trim( $note ) === '' ) return new WP_Error( 'note', 'Bitte einen Text für die Notiz eingeben.' );
        $wpdb->insert( $wpdb->prefix . 'tb_inventory_events', [
            'item_id' => $item_id, 'type' => $type, 'event_date' => $date, 'result' => $result, 'note' => $note,
            'cost' => self::money_or_null( $d['cost'] ?? '' ), 'user_id' => get_current_user_id() ?: null, 'created_at' => current_time( 'mysql' ),
        ] );
        $eid = (int) $wpdb->insert_id;
        if ( ! $eid ) return new WP_Error( 'db', 'Der Eintrag konnte nicht gespeichert werden.' );
        if ( $file && ! empty( $file['name'] ) ) {
            $mid = self::store_file( $file, 'inventory_event', $eid );   // Foto oder PDF (z. B. Prüfprotokoll, Rechnung)
            if ( is_wp_error( $mid ) ) return $mid;
            if ( $mid ) $wpdb->update( $wpdb->prefix . 'tb_inventory_events', [ 'photo_id' => $mid ], [ 'id' => $eid ] );
        }
        $upd = [ 'updated_at' => current_time( 'mysql' ) ];
        if ( $type === 'inspection' && $item->inspection_interval_months ) {
            $upd['next_inspection'] = date( 'Y-m-d', strtotime( '+' . (int) $item->inspection_interval_months . ' months', strtotime( $date ) ) );
            $upd['inspection_reminded_for'] = null;
        }
        if ( $result === 'failed' && $item->status === 'active' ) $upd['status'] = 'defect';
        $wpdb->update( $wpdb->prefix . 'tb_inventory_items', $upd, [ 'id' => $item_id ] );
        TB_Audit::log( 'create', 'inventory', $item_id, $item->inv_no . ' ' . $item->name, [ 'Eintrag' => self::EVENTS[ $type ] . ( $result ? ' (' . self::RESULTS[ $result ] . ')' : '' ), 'Datum' => $date ] );
        return $eid;
    }

    public static function delete_event( $id ) {
        global $wpdb;
        $e = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}tb_inventory_events WHERE id = %d", $id ) );
        if ( ! $e ) return new WP_Error( 'event', 'Eintrag nicht gefunden.' );
        if ( $e->photo_id ) TB_Media::delete( (int) $e->photo_id );
        $wpdb->delete( $wpdb->prefix . 'tb_inventory_events', [ 'id' => $id ] );
        TB_Audit::log( 'delete', 'inventory', $e->item_id, 'Verlaufseintrag', [ 'Eintrag' => self::EVENTS[ $e->type ] ?? $e->type, 'Datum' => $e->event_date ] );
        return (int) $e->item_id;
    }

    /** Prüfstatus für die Anzeige: [ 'overdue'|'due'|'ok'|'' , Text ]. */
    public static function inspection_state( $item ) {
        if ( ! $item->next_inspection || $item->status === 'retired' ) return [ '', '' ];
        $today = current_time( 'Y-m-d' );
        $days  = (int) round( ( strtotime( $item->next_inspection ) - strtotime( $today ) ) / 86400 );
        if ( $days < 0 )  return [ 'overdue', sprintf( 'seit %d Tagen überfällig', -$days ) ];
        if ( $days <= self::reminder_days() ) return [ 'due', $days === 0 ? 'heute fällig' : sprintf( 'in %d Tagen fällig', $days ) ];
        return [ 'ok', '' ];
    }

    // ── Ausleihe ──────────────────────────────────────────────────────

    public static function open_loans( $item_id = 0 ) {
        global $wpdb;
        $p = $wpdb->prefix;
        $sql = "SELECT l.*, i.name item_name, i.inv_no FROM {$p}tb_inventory_loans l JOIN {$p}tb_inventory_items i ON i.id = l.item_id WHERE l.returned_at IS NULL";
        return $item_id ? $wpdb->get_results( $wpdb->prepare( $sql . ' AND l.item_id = %d ORDER BY l.lent_at', $item_id ) ) : $wpdb->get_results( $sql . ' ORDER BY (l.due_at IS NULL), l.due_at, l.lent_at' );
    }

    public static function loans( $item_id, $limit = 50 ) {
        global $wpdb;
        return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}tb_inventory_loans WHERE item_id = %d ORDER BY lent_at DESC, id DESC LIMIT %d", $item_id, $limit ) );
    }

    public static function available( $item ) {
        global $wpdb;
        $out = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(quantity),0) FROM {$wpdb->prefix}tb_inventory_loans WHERE item_id = %d AND returned_at IS NULL", $item->id ) );
        return max( 0, (int) $item->quantity - $out );
    }

    public static function lend( $item_id, array $d ) {
        global $wpdb;
        $item = self::get_item( $item_id );
        if ( ! $item ) return new WP_Error( 'item', 'Gegenstand nicht gefunden.' );
        if ( ! $item->lendable ) return new WP_Error( 'lend', 'Dieser Gegenstand ist nicht zum Ausleihen freigegeben.' );
        if ( $item->status !== 'active' ) return new WP_Error( 'lend', 'Nur Gegenstände in Gebrauch können ausgeliehen werden.' );
        $qty = max( 1, absint( $d['quantity'] ?? 1 ) );
        if ( $qty > self::available( $item ) ) return new WP_Error( 'qty', sprintf( 'Es sind nur noch %d Stück verfügbar.', self::available( $item ) ) );
        $member_id = absint( $d['member_id'] ?? 0 ) ?: null;
        $name = trim( sanitize_text_field( $d['borrower_name'] ?? '' ) );
        $email = sanitize_email( $d['borrower_email'] ?? '' );
        if ( $member_id ) {
            $m = $wpdb->get_row( $wpdb->prepare( "SELECT id, first_name, last_name, email FROM {$wpdb->prefix}tb_members WHERE id = %d", $member_id ) );
            if ( ! $m ) return new WP_Error( 'member', 'Mitglied nicht gefunden.' );
            $name = trim( $m->first_name . ' ' . $m->last_name );
            if ( ! $email ) $email = (string) $m->email;
        }
        if ( $name === '' ) return new WP_Error( 'name', 'Bitte ein Mitglied wählen oder einen Namen eintragen.' );
        $lent = self::date_or_null( $d['lent_at'] ?? '' ) ?: current_time( 'Y-m-d' );
        $due  = self::date_or_null( $d['due_at'] ?? '' );
        if ( $due && $due < $lent ) return new WP_Error( 'due', 'Die Rückgabe kann nicht vor der Ausgabe liegen.' );
        $wpdb->insert( $wpdb->prefix . 'tb_inventory_loans', [
            'item_id' => $item_id, 'member_id' => $member_id, 'borrower_name' => substr( $name, 0, 150 ), 'borrower_email' => is_email( $email ) ? $email : '',
            'quantity' => $qty, 'lent_at' => $lent, 'due_at' => $due, 'note' => substr( sanitize_text_field( $d['note'] ?? '' ), 0, 255 ),
            'lent_by' => get_current_user_id() ?: null, 'created_at' => current_time( 'mysql' ),
        ] );
        $lid = (int) $wpdb->insert_id;
        TB_Audit::log( 'create', 'inventory', $item_id, $item->inv_no . ' ' . $item->name, [ 'Ausgeliehen an' => $name, 'Anzahl' => $qty, 'Rückgabe bis' => $due ?: '—' ] );
        return $lid;
    }

    public static function return_loan( $loan_id, $date = null ) {
        global $wpdb;
        $l = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}tb_inventory_loans WHERE id = %d", $loan_id ) );
        if ( ! $l ) return new WP_Error( 'loan', 'Ausleihe nicht gefunden.' );
        if ( $l->returned_at ) return (int) $l->item_id;
        $date = self::date_or_null( $date ) ?: current_time( 'Y-m-d' );
        if ( $date < $l->lent_at ) $date = $l->lent_at;
        $wpdb->update( $wpdb->prefix . 'tb_inventory_loans', [ 'returned_at' => $date, 'returned_by' => get_current_user_id() ?: null ], [ 'id' => $loan_id ] );
        $item = self::get_item( $l->item_id );
        TB_Audit::log( 'update', 'inventory', $l->item_id, $item ? $item->inv_no . ' ' . $item->name : '', [ 'Zurückgegeben von' => $l->borrower_name, 'Am' => $date ] );
        return (int) $l->item_id;
    }

    public static function active_members() {
        global $wpdb;
        if ( ! TB_Modules::enabled( 'members' ) ) return [];   // ohne Mitgliederverwaltung nur freie Namen
        return $wpdb->get_results( "SELECT id, first_name, last_name, member_number FROM {$wpdb->prefix}tb_members WHERE status = 'active' ORDER BY last_name, first_name" );
    }

    // ── Zahlen für Übersicht und Versicherung ─────────────────────────

    public static function counts() {
        global $wpdb;
        $p = $wpdb->prefix; $today = current_time( 'Y-m-d' );
        $soon = date( 'Y-m-d', strtotime( '+' . self::reminder_days() . ' days', strtotime( $today ) ) );
        return [
            'due'     => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$p}tb_inventory_items WHERE status <> 'retired' AND next_inspection IS NOT NULL AND next_inspection <= %s", $soon ) ),
            'overdue' => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$p}tb_inventory_items WHERE status <> 'retired' AND next_inspection IS NOT NULL AND next_inspection < %s", $today ) ),
            'loans_overdue' => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$p}tb_inventory_loans WHERE returned_at IS NULL AND due_at IS NOT NULL AND due_at < %s", $today ) ),
            'loans_open' => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$p}tb_inventory_loans WHERE returned_at IS NULL" ),
        ];
    }

    /** Summen für die Versicherung (nur Gegenstände in Gebrauch/defekt): [ Anzahl Positionen, Stückzahl, Anschaffungswert, Zeitwert ]. */
    public static function totals() {
        global $wpdb;
        $r = $wpdb->get_row( "SELECT COUNT(*) n, COALESCE(SUM(quantity),0) q, COALESCE(SUM(purchase_price*quantity),0) pp, COALESCE(SUM(COALESCE(current_value,purchase_price,0)*quantity),0) cv FROM {$wpdb->prefix}tb_inventory_items WHERE status <> 'retired'" );
        return [ (int) $r->n, (int) $r->q, (float) $r->pp, (float) $r->cv ];
    }

    /** CSV (Semikolon, UTF-8 mit BOM) für Excel und Versicherung. */
    public static function csv( $include_retired = false ) {
        $rows = self::get_items( [ 'status' => $include_retired ? 'all' : 'current' ] );
        $h = [ 'Inventarnr.', 'Bezeichnung', 'Kategorie', 'Standort', 'Zuständig', 'Anzahl', 'Hersteller', 'Seriennr.', 'Anschaffung am', 'Anschaffungspreis je Stück', 'Zeitwert je Stück', 'Wert gesamt', 'Lieferant', 'Garantie bis', 'Versichert', 'Status', 'Ausgemustert am', 'Grund', 'Nächste Prüfung', 'Prüfintervall (Monate)', 'Ausleihbar', 'Notizen' ];
        $out = "\xEF\xBB\xBF" . implode( ';', $h ) . "\r\n";
        $num = fn( $v ) => $v === null || $v === '' ? '' : number_format( (float) $v, 2, ',', '' );
        $dat = fn( $v ) => $v ? date( 'd.m.Y', strtotime( $v ) ) : '';
        foreach ( $rows as $r ) {
            $unit = $r->current_value !== null ? $r->current_value : $r->purchase_price;
            $line = [ $r->inv_no, $r->name, $r->category, $r->location, self::responsible_label( $r ), $r->quantity, $r->manufacturer, $r->serial_no, $dat( $r->purchase_date ), $num( $r->purchase_price ), $num( $r->current_value ),
                      $unit === null ? '' : $num( $unit * $r->quantity ), $r->supplier, $dat( $r->warranty_until ), $r->insured ? 'ja' : 'nein', self::STATUSES[ $r->status ] ?? $r->status, $dat( $r->retired_at ), $r->retired_reason,
                      $dat( $r->next_inspection ), $r->inspection_interval_months, $r->lendable ? 'ja' : 'nein', preg_replace( '/\s+/', ' ', (string) $r->notes ) ];
            $out .= implode( ';', array_map( fn( $v ) => '"' . str_replace( '"', '""', (string) $v ) . '"', $line ) ) . "\r\n";
        }
        return $out;
    }

    // ── Täglich: Erinnerungen (Standard AUS) ──────────────────────────

    public static function daily() {
        if ( ! self::active() ) return;
        if ( self::reminder_enabled() ) self::send_inspection_digest();
        if ( self::loan_reminder_enabled() ) self::send_loan_reminders();
    }

    /** Sammelmail: Prüfungen, die in X Tagen fällig oder überfällig sind (je Termin nur einmal), plus überfällige Ausleihen. */
    public static function send_inspection_digest() {
        global $wpdb;
        $p = $wpdb->prefix; $today = current_time( 'Y-m-d' );
        $soon = date( 'Y-m-d', strtotime( '+' . self::reminder_days() . ' days', strtotime( $today ) ) );
        $items = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$p}tb_inventory_items WHERE status <> 'retired' AND next_inspection IS NOT NULL AND next_inspection <= %s AND (inspection_reminded_for IS NULL OR inspection_reminded_for <> next_inspection) ORDER BY next_inspection", $soon ) );
        if ( ! $items ) return 0;
        // Empfänger: eingetragene Adressen, dazu je Gegenstand der Zuständige (nur seine Gegenstände)
        $general = self::reminder_emails();
        $by = [];
        foreach ( $items as $it ) {
            foreach ( $general as $e ) $by[ $e ][] = $it;
            $re = self::responsible_email( $it );
            if ( $re && ! in_array( $re, $general, true ) ) $by[ $re ][] = $it;
        }
        if ( ! $by ) return 0;
        $club = get_bloginfo( 'name' ); $sent = 0;
        foreach ( $by as $to => $list ) {
            $rows = '';
            foreach ( $list as $it ) {
                [ $st, $txt ] = self::inspection_state( $it );
                $rows .= '<tr><td style="padding:4px 12px 4px 0">' . esc_html( $it->inv_no ) . '</td><td style="padding:4px 12px 4px 0"><strong>' . esc_html( $it->name ) . '</strong>' . ( $it->inspection_task ? '<br><span style="color:#666">' . esc_html( $it->inspection_task ) . '</span>' : '' ) . '</td><td style="padding:4px 12px 4px 0">' . esc_html( $it->location ) . '</td><td style="padding:4px 0;color:' . ( $st === 'overdue' ? '#b32d2e' : '#b45309' ) . '">' . esc_html( date_i18n( 'd.m.Y', strtotime( $it->next_inspection ) ) . ' – ' . $txt ) . '</td></tr>';
            }
            $body = '<p>Für folgende Gegenstände steht eine Prüfung bzw. Wartung an:</p><table>' . $rows . '</table>'
                  . '<p><a href="' . esc_url( admin_url( 'admin.php?page=tennis-inventory&tab=due' ) ) . '">Im Club Manager öffnen</a> – nach der Prüfung dort „Prüfung erfassen“, dann wird der nächste Termin automatisch berechnet.</p>'
                  . '<p style="color:#888;font-size:12px">Diese Erinnerung wurde automatisch vom Club Manager gesendet.</p>';
            if ( TB_Mailer::send_and_archive( $to, sprintf( '🔧 Prüfungen fällig (%d) – %s', count( $list ), $club ), $body ) ) $sent++;
        }
        foreach ( $items as $it ) $wpdb->update( $p . 'tb_inventory_items', [ 'inspection_reminded_for' => $it->next_inspection ], [ 'id' => $it->id ] );
        return $sent;
    }

    /** Ausleiher mit überschrittenem Rückgabedatum einmal freundlich erinnern (nur wenn eine E-Mail-Adresse bekannt ist). */
    public static function send_loan_reminders() {
        global $wpdb;
        $p = $wpdb->prefix; $today = current_time( 'Y-m-d' );
        $loans = $wpdb->get_results( $wpdb->prepare( "SELECT l.*, i.name item_name FROM {$p}tb_inventory_loans l JOIN {$p}tb_inventory_items i ON i.id = l.item_id WHERE l.returned_at IS NULL AND l.due_at IS NOT NULL AND l.due_at < %s AND l.reminded_at IS NULL AND l.borrower_email <> ''", $today ) );
        $club = get_bloginfo( 'name' ); $n = 0;
        foreach ( $loans as $l ) {
            $body = '<p>Hallo ' . esc_html( $l->borrower_name ) . ',</p><p>du hast am ' . esc_html( date_i18n( 'd.m.Y', strtotime( $l->lent_at ) ) ) . ' <strong>' . esc_html( ( $l->quantity > 1 ? $l->quantity . ' × ' : '' ) . $l->item_name ) . '</strong> ausgeliehen. Vereinbart war die Rückgabe bis zum ' . esc_html( date_i18n( 'd.m.Y', strtotime( $l->due_at ) ) ) . '.</p><p>Bitte bring es bei Gelegenheit zurück. Falls du es schon zurückgegeben hast, ist diese Mail hinfällig – danke!</p><p>Viele Grüße<br>' . esc_html( $club ) . '</p>';
            if ( TB_Mailer::send_and_archive( $l->borrower_email, 'Erinnerung: Rückgabe ' . $l->item_name . ' – ' . $club, $body ) ) {
                $wpdb->update( $p . 'tb_inventory_loans', [ 'reminded_at' => current_time( 'mysql' ) ], [ 'id' => $l->id ] );
                $n++;
            }
        }
        return $n;
    }
}
