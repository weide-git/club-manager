<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Vereinsdokumente (Modul, Standard AUS): Satzung, Beitragsordnung, Platz-/Hausordnung und weitere Ordnungen.
 *
 * Jedes Dokument hat Fassungen. Eine Fassung entsteht im Editor oder aus einer Datei (DOCX/TXT → Text über
 * TB_Doc_Import, das Original liegt in der geschützten Ablage; PDF nur als Original). Entwurf → Freigabe mit
 * „gültig ab“ und optionalem Verweis auf den Beschluss aus der Beschlusssammlung der Protokolle. Gültig ist die
 * neueste freigegebene Fassung, deren Datum erreicht ist; spätere stehen als „gilt ab …“ bereit. Vergleich zweier
 * Fassungen (Absätze und Wörter). Optional (Standard AUS): Anzeige im Mitgliederbereich und öffentlicher Link je
 * Dokument (z. B. Satzung im Beitrittsformular).
 */
class TB_Documents {

    const CATEGORIES = [ 'statute' => 'Satzung', 'fees' => 'Beitragsordnung', 'rules' => 'Platz- und Hausordnung', 'privacy' => 'Datenschutz', 'other' => 'Sonstige Ordnung' ];

    public static function init() {
        add_action( 'admin_post_tb_document_view', [ __CLASS__, 'handle_view' ] );
        add_action( 'admin_post_nopriv_tb_document_view', [ __CLASS__, 'handle_view' ] );
    }

    public static function active()         { return TB_Modules::enabled( 'documents' ); }
    public static function portal_enabled() { return self::active() && TB_Portal::enabled() && TB_Database::get_setting( 'documents_portal_enabled', '0' ) === '1'; }
    public static function can_manage()     { return self::active() && ( current_user_can( 'administrator' ) || TB_Roles::user_can( 'tb_manage_documents' ) ); }
    public static function join_document()  { $id = absint( TB_Database::get_setting( 'documents_join_link', 0 ) ); return $id && self::active() && ( $d = self::get( $id ) ) && $d->is_public && self::current_version( $id ) ? $d : null; }

    // ── Lesen ─────────────────────────────────────────────────────────

    public static function get( $id ) { global $wpdb; return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}tb_documents WHERE id = %d", $id ) ); }
    public static function all() { global $wpdb; return $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}tb_documents ORDER BY sort_order, FIELD(category,'statute','fees','rules','privacy','other'), title" ); }
    public static function versions( $doc_id ) { global $wpdb; return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}tb_document_versions WHERE document_id = %d ORDER BY version DESC", $doc_id ) ); }
    public static function get_version( $vid ) { global $wpdb; return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}tb_document_versions WHERE id = %d", $vid ) ); }

    /** Gültige Fassung am Stichtag (Standard heute): neueste freigegebene mit valid_from ≤ Stichtag. */
    public static function current_version( $doc_id, $date = null ) {
        global $wpdb;
        return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}tb_document_versions WHERE document_id = %d AND status = 'released' AND valid_from <= %s ORDER BY valid_from DESC, version DESC LIMIT 1", $doc_id, $date ?: current_time( 'Y-m-d' ) ) );
    }

    /** Bereits beschlossene, aber noch nicht gültige Fassung (gilt ab …). */
    public static function upcoming_version( $doc_id ) {
        global $wpdb;
        return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}tb_document_versions WHERE document_id = %d AND status = 'released' AND valid_from > %s ORDER BY valid_from LIMIT 1", $doc_id, current_time( 'Y-m-d' ) ) );
    }

    public static function draft_version( $doc_id ) {
        global $wpdb;
        return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}tb_document_versions WHERE document_id = %d AND status = 'draft' ORDER BY version DESC LIMIT 1", $doc_id ) );
    }

    public static function resolution_label( $item_id ) {
        global $wpdb;
        if ( ! $item_id ) return '';
        $r = $wpdb->get_row( $wpdb->prepare( "SELECT i.top_no, i.title, m.type, m.meeting_date FROM {$wpdb->prefix}tb_minutes_items i JOIN {$wpdb->prefix}tb_minutes m ON m.id = i.minutes_id WHERE i.id = %d", $item_id ) );
        if ( ! $r ) return '';
        return 'Beschluss der ' . ( TB_Minutes::TYPES[ $r->type ] ?? 'Sitzung' ) . ' vom ' . date_i18n( 'd.m.Y', strtotime( $r->meeting_date ) ) . ( $r->top_no !== '' ? ', TOP ' . preg_replace( '/^TOP\s*/i', '', $r->top_no ) : '' ) . ( $r->title !== '' ? ' (' . $r->title . ')' : '' );
    }

    // ── Schreiben ─────────────────────────────────────────────────────

    public static function save_document( array $d ) {
        global $wpdb;
        $id = absint( $d['id'] ?? 0 );
        $title = trim( sanitize_text_field( $d['title'] ?? '' ) );
        $cat = isset( self::CATEGORIES[ $d['category'] ?? '' ] ) ? $d['category'] : 'other';
        if ( $title === '' ) $title = self::CATEGORIES[ $cat ];
        $row = [ 'title' => substr( $title, 0, 190 ), 'category' => $cat, 'description' => substr( sanitize_text_field( $d['description'] ?? '' ), 0, 255 ),
                 'member_visible' => ! empty( $d['member_visible'] ) ? 1 : 0, 'is_public' => ! empty( $d['is_public'] ) ? 1 : 0, 'updated_at' => current_time( 'mysql' ) ];
        if ( $id ) { if ( ! self::get( $id ) ) return new WP_Error( 'doc', 'Dokument nicht gefunden.' ); $wpdb->update( $wpdb->prefix . 'tb_documents', $row, [ 'id' => $id ] ); }
        else { $row['created_at'] = current_time( 'mysql' ); $wpdb->insert( $wpdb->prefix . 'tb_documents', $row ); $id = (int) $wpdb->insert_id; if ( ! $id ) return new WP_Error( 'db', 'Das Dokument konnte nicht gespeichert werden.' ); }
        TB_Audit::log( isset( $d['id'] ) && $d['id'] ? 'update' : 'create', 'document', $id, $row['title'] );
        return $id;
    }

    /** Neue Entwurfsfassung – leer, als Kopie der gültigen/letzten Fassung oder mit Inhalt. Es gibt höchstens einen Entwurf. */
    public static function new_draft( $doc_id, $content = null ) {
        global $wpdb;
        if ( $dr = self::draft_version( $doc_id ) ) return (int) $dr->id;
        $last = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}tb_document_versions WHERE document_id = %d ORDER BY version DESC LIMIT 1", $doc_id ) );
        $wpdb->insert( $wpdb->prefix . 'tb_document_versions', [ 'document_id' => $doc_id, 'version' => $last ? (int) $last->version + 1 : 1, 'status' => 'draft',
            'content' => $content !== null ? TB_Minutes::clean_html( $content ) : ( $last ? $last->content : '' ), 'created_by' => get_current_user_id() ?: null, 'created_at' => current_time( 'mysql' ) ] );
        return (int) $wpdb->insert_id;
    }

    public static function save_draft( $vid, array $d ) {
        global $wpdb;
        $v = self::get_version( $vid );
        if ( ! $v || $v->status !== 'draft' ) return new WP_Error( 'version', 'Nur Entwürfe können bearbeitet werden – für Änderungen eine neue Fassung anlegen.' );
        $vf = preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) ( $d['valid_from'] ?? '' ) ) ? $d['valid_from'] : null;
        $wpdb->update( $wpdb->prefix . 'tb_document_versions', [ 'content' => TB_Minutes::clean_html( $d['content'] ?? '' ), 'valid_from' => $vf,
            'minutes_item_id' => absint( $d['minutes_item_id'] ?? 0 ) ?: null, 'change_note' => substr( sanitize_text_field( $d['change_note'] ?? '' ), 0, 255 ) ], [ 'id' => $vid ] );
        return $vid;
    }

    public static function release( $vid ) {
        global $wpdb;
        $v = self::get_version( $vid );
        if ( ! $v || $v->status !== 'draft' ) return new WP_Error( 'version', 'Fassung nicht gefunden oder schon freigegeben.' );
        if ( ! $v->valid_from ) return new WP_Error( 'valid', 'Bitte angeben, ab wann die Fassung gilt.' );
        if ( trim( wp_strip_all_tags( (string) $v->content ) ) === '' && ! $v->file_id ) return new WP_Error( 'empty', 'Eine leere Fassung kann nicht freigegeben werden.' );
        $wpdb->update( $wpdb->prefix . 'tb_document_versions', [ 'status' => 'released', 'released_at' => current_time( 'mysql' ) ], [ 'id' => $vid ] );
        $doc = self::get( $v->document_id );
        TB_Audit::log( 'update', 'document', $v->document_id, $doc ? $doc->title : '', [ 'Fassung freigegeben' => (int) $v->version, 'gültig ab' => $v->valid_from ] );
        return true;
    }

    public static function delete_draft( $vid ) {
        global $wpdb;
        $v = self::get_version( $vid );
        if ( ! $v || $v->status !== 'draft' ) return new WP_Error( 'version', 'Nur Entwürfe können gelöscht werden.' );
        if ( $v->file_id ) TB_Media::delete( (int) $v->file_id );
        $wpdb->delete( $wpdb->prefix . 'tb_document_versions', [ 'id' => $vid ] );
        return (int) $v->document_id;
    }

    public static function delete_document( $id ) {
        global $wpdb;
        $d = self::get( $id );
        if ( ! $d ) return new WP_Error( 'doc', 'Dokument nicht gefunden.' );
        foreach ( self::versions( $id ) as $v ) if ( $v->file_id ) TB_Media::delete( (int) $v->file_id );
        $wpdb->delete( $wpdb->prefix . 'tb_document_versions', [ 'document_id' => $id ] );
        $wpdb->delete( $wpdb->prefix . 'tb_documents', [ 'id' => $id ] );
        if ( (int) TB_Database::get_setting( 'documents_join_link', 0 ) === (int) $id ) TB_Database::update_setting( 'documents_join_link', '0' );
        TB_Audit::log( 'delete', 'document', $id, $d->title );
        return true;
    }

    /** Datei als neue Entwurfsfassung übernehmen: DOCX/TXT als Text + Original, PDF nur als Original. Gibt [ vid, Hinweise ] oder WP_Error. */
    public static function import_path( $doc_id, $path, $name ) {
        global $wpdb;
        $ext = strtolower( pathinfo( (string) $name, PATHINFO_EXTENSION ) );
        $notes = []; $html = null;
        if ( $ext !== 'pdf' ) {
            $conv = TB_Doc_Import::to_html( $path, $name );
            if ( is_wp_error( $conv ) ) return $conv;
            $html = $conv['html']; $notes = $conv['notes'];
        } else $notes[] = 'Die PDF ist als Original gespeichert. Ihr Text lässt sich nicht automatisch übernehmen – bitte einfügen oder die Word-Fassung hochladen.';
        if ( $dr = self::draft_version( $doc_id ) ) { if ( $dr->file_id ) TB_Media::delete( (int) $dr->file_id ); $wpdb->delete( $wpdb->prefix . 'tb_document_versions', [ 'id' => $dr->id ] ); }   // ein Entwurf wird ersetzt
        $vid = self::new_draft( $doc_id, $html ?? '' );
        $mid = TB_Media::save_document( $path, $name, 'document_file', $vid );
        if ( is_wp_error( $mid ) ) $notes[] = 'Das Original konnte nicht gespeichert werden: ' . $mid->get_error_message();
        elseif ( $mid ) $wpdb->update( $wpdb->prefix . 'tb_document_versions', [ 'file_id' => $mid ], [ 'id' => $vid ] );
        return [ $vid, $notes ];
    }

    public static function import( $doc_id, $file ) {
        if ( empty( $file['tmp_name'] ) || ( $file['error'] ?? UPLOAD_ERR_NO_FILE ) !== UPLOAD_ERR_OK || ! is_uploaded_file( $file['tmp_name'] ) ) return new WP_Error( 'upload', 'Bitte eine Datei auswählen.' );
        return self::import_path( $doc_id, $file['tmp_name'], $file['name'] );
    }

    // ── Vergleich zweier Fassungen ────────────────────────────────────

    /** HTML in Textabsätze zerlegen (Überschriften, Absätze, Listenpunkte, Tabellenzeilen). */
    public static function paragraphs( $html ) {
        $h = preg_replace( '#</(p|h[1-6]|li|tr|div)>#i', "\n", (string) $html );
        $h = preg_replace( '#<br\s*/?>#i', ' ', $h );
        $t = html_entity_decode( wp_strip_all_tags( $h ), ENT_QUOTES, 'UTF-8' );
        return array_values( array_filter( array_map( fn( $l ) => trim( preg_replace( '/\s+/u', ' ', $l ) ), explode( "\n", $t ) ), fn( $l ) => $l !== '' ) );
    }

    /** Längste gemeinsame Teilfolge → Liste von [ '=', '-', '+' , Wert ]. */
    private static function lcs_ops( array $a, array $b ) {
        $n = count( $a ); $m = count( $b );
        if ( $n * $m > 4000000 ) { return array_merge( array_map( fn( $x ) => [ '-', $x ], $a ), array_map( fn( $x ) => [ '+', $x ], $b ) ); }
        $L = array_fill( 0, $n + 1, array_fill( 0, $m + 1, 0 ) );
        for ( $i = $n - 1; $i >= 0; $i-- ) for ( $j = $m - 1; $j >= 0; $j-- ) $L[ $i ][ $j ] = $a[ $i ] === $b[ $j ] ? $L[ $i + 1 ][ $j + 1 ] + 1 : max( $L[ $i + 1 ][ $j ], $L[ $i ][ $j + 1 ] );
        $ops = []; $i = 0; $j = 0;
        while ( $i < $n && $j < $m ) {
            if ( $a[ $i ] === $b[ $j ] ) { $ops[] = [ '=', $a[ $i ] ]; $i++; $j++; }
            elseif ( $L[ $i + 1 ][ $j ] >= $L[ $i ][ $j + 1 ] ) { $ops[] = [ '-', $a[ $i++ ] ]; }
            else { $ops[] = [ '+', $b[ $j++ ] ]; }
        }
        while ( $i < $n ) $ops[] = [ '-', $a[ $i++ ] ];
        while ( $j < $m ) $ops[] = [ '+', $b[ $j++ ] ];
        return $ops;
    }

    /** Wortweiser Vergleich zweier Absätze als HTML mit <del>/<ins>. */
    private static function word_diff( $old, $new ) {
        $a = preg_split( '/(\s+)/u', $old, -1, PREG_SPLIT_NO_EMPTY ); $b = preg_split( '/(\s+)/u', $new, -1, PREG_SPLIT_NO_EMPTY );
        $h = '';
        foreach ( self::lcs_ops( $a, $b ) as [ $op, $w ] ) {
            $e = esc_html( $w );
            $h .= ( $op === '=' ? $e : ( $op === '-' ? '<del>' . $e . '</del>' : '<ins>' . $e . '</ins>' ) ) . ' ';
        }
        return trim( preg_replace( [ '#</del> <del>#', '#</ins> <ins>#' ], ' ', $h ) );
    }

    /**
     * Unterschiede zwischen zwei Fassungen: [ html, geänderte Absätze, hinzugefügt, entfernt ].
     * Ähnliche Absätze (geändert) werden wortweise markiert, sonst ganz als entfernt/neu.
     */
    public static function diff( $old_html, $new_html ) {
        $ops = self::lcs_ops( self::paragraphs( $old_html ), self::paragraphs( $new_html ) );
        $out = ''; $chg = 0; $add = 0; $rem = 0; $buf_del = []; $buf_ins = [];
        $flush = function () use ( &$buf_del, &$buf_ins, &$out, &$chg, &$add, &$rem ) {
            while ( $buf_del || $buf_ins ) {
                $d = array_shift( $buf_del ); $i = array_shift( $buf_ins );
                if ( $d !== null && $i !== null ) {
                    similar_text( $d, $i, $pct );
                    if ( $pct >= 40 ) { $out .= '<p class="chg">' . self::word_diff( $d, $i ) . '</p>'; $chg++; continue; }
                    $out .= '<p class="rem"><del>' . esc_html( $d ) . '</del></p><p class="add"><ins>' . esc_html( $i ) . '</ins></p>'; $rem++; $add++; continue;
                }
                if ( $d !== null ) { $out .= '<p class="rem"><del>' . esc_html( $d ) . '</del></p>'; $rem++; }
                if ( $i !== null ) { $out .= '<p class="add"><ins>' . esc_html( $i ) . '</ins></p>'; $add++; }
            }
        };
        foreach ( $ops as [ $op, $p ] ) {
            if ( $op === '=' ) { $flush(); $out .= '<p class="same">' . esc_html( $p ) . '</p>'; }
            elseif ( $op === '-' ) $buf_del[] = $p; else $buf_ins[] = $p;
        }
        $flush();
        return [ $out, $chg, $add, $rem ];
    }

    // ── Anzeige ───────────────────────────────────────────────────────

    public static function render( $doc, $v ) {
        $meta = 'Fassung ' . (int) $v->version . ( $v->valid_from ? ', gültig ab ' . date_i18n( 'd.m.Y', strtotime( $v->valid_from ) ) : '' );
        $res = self::resolution_label( $v->minutes_item_id );
        $h = '<div class="tbm-doc">';
        $h .= '<h1 style="font-family:Calibri,Carlito,Arial,sans-serif;font-size:18pt;margin:0 0 4px">' . esc_html( $doc->title ) . '</h1>';
        $h .= '<p class="tbm-small" style="margin:0 0 18px">' . esc_html( $meta ) . ( $res ? '<br>' . esc_html( $res ) : '' ) . ( $v->status !== 'released' ? '<br><strong style="color:#b45309">ENTWURF – noch nicht freigegeben</strong>' : '' ) . '</p>';
        $h .= '<div class="tbm-content">' . TB_Minutes::clean_html( (string) $v->content ) . '</div>';
        if ( trim( wp_strip_all_tags( (string) $v->content ) ) === '' && $v->file_id ) $h .= '<p><em>Der Text dieser Fassung liegt als Datei vor.</em></p>';
        return $h . '</div>';
    }

    public static function view_url( $doc_id, $vid = 0, $nonce = true ) {
        $u = admin_url( 'admin-post.php?action=tb_document_view&d=' . (int) $doc_id . ( $vid ? '&v=' . (int) $vid : '' ) );
        return $nonce ? wp_nonce_url( $u, 'tb_document_view_' . (int) $doc_id ) : $u;
    }

    /**
     * Anzeige/Druck. Berechtigte: jede Fassung. Mitglieder (Mitgliederbereich an, Dokument für Mitglieder): gültige Fassung.
     * Alle (Dokument öffentlich): gültige Fassung ohne Anmeldung – z. B. Satzung aus dem Beitrittsformular.
     */
    public static function handle_view() {
        $id = absint( $_GET['d'] ?? 0 ); $vid = absint( $_GET['v'] ?? 0 );
        $doc = self::active() ? self::get( $id ) : null;
        if ( ! $doc ) wp_die( 'Nicht gefunden.', '', [ 'response' => 404 ] );
        $staff = is_user_logged_in() && self::can_manage();
        if ( $staff && $vid ) check_admin_referer( 'tb_document_view_' . $id );   // bestimmte Fassung/Entwurf nur mit gültigem Link
        $v = ( $staff && $vid ) ? self::get_version( $vid ) : self::current_version( $id );
        if ( $v && (int) $v->document_id !== $id ) $v = null;
        $member_ok = self::portal_enabled() && $doc->member_visible && is_user_logged_in() && TB_Portal::members_for_user( get_current_user_id() );
        if ( ! $staff && ! $doc->is_public && ! $member_ok ) wp_die( 'Dieses Dokument ist nicht öffentlich.', '', [ 'response' => 403 ] );
        if ( ! $v ) wp_die( 'Für dieses Dokument gibt es noch keine gültige Fassung.', '', [ 'response' => 404 ] );
        nocache_headers();
        echo '<!DOCTYPE html><html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . esc_html( $doc->title ) . '</title>' . TB_Minutes::styles()
           . '<style>@page{size:A4;margin:12mm 18mm 14mm 22mm}body{margin:0}.bar{padding:10px;background:#f3f3f3;border-bottom:1px solid #ddd;font-family:Arial,sans-serif}.wrap{padding:18px}.tbm-page{border-collapse:collapse;width:100%}.tbm-page>thead{display:table-header-group}.tbm-page td{padding:0}@media print{.bar{display:none}.wrap{padding:0}}</style></head><body>'
           . '<div class="bar"><button onclick="window.print()">🖨 Drucken / als PDF speichern</button></div>'
           . '<div class="wrap"><table class="tbm-page"><thead><tr><td><div class="tbm-doc">' . TB_Minutes::letterhead() . '</div></td></tr></thead><tbody><tr><td>' . self::render( $doc, $v ) . '</td></tr></tbody></table></div></body></html>';
        exit;
    }

    /** Reiter „Dokumente“ im Mitgliederbereich. */
    public static function portal_tab( $member ) {
        $h = '<div class="tb-portal-docs">';
        $rows = array_filter( self::all(), fn( $d ) => $d->member_visible && self::current_version( $d->id ) );
        if ( ! $rows ) return $h . '<p>' . esc_html__( 'Noch keine Dokumente veröffentlicht.', 'club-manager' ) . '</p></div>';
        $h .= '<table><tr><th>' . esc_html__( 'Dokument', 'club-manager' ) . '</th><th>' . esc_html__( 'Gültig ab', 'club-manager' ) . '</th><th></th></tr>';
        foreach ( $rows as $d ) {
            $v = self::current_version( $d->id ); $up = self::upcoming_version( $d->id );
            $h .= '<tr><td>' . esc_html( $d->title ) . ( $up ? '<br><small>' . sprintf( esc_html__( 'Neue Fassung gilt ab %s', 'club-manager' ), esc_html( date_i18n( 'd.m.Y', strtotime( $up->valid_from ) ) ) ) . '</small>' : '' ) . '</td><td>' . esc_html( date_i18n( 'd.m.Y', strtotime( $v->valid_from ) ) ) . '</td><td><a target="_blank" href="' . esc_url( self::view_url( $d->id, 0, false ) ) . '">' . esc_html__( 'Lesen / drucken', 'club-manager' ) . '</a></td></tr>';
        }
        return $h . '</table></div>';
    }
}
