<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Rechnung per KI auslesen und Positionen ins Inventar übernehmen (Einzelfunktion „inventory_ai“, Standard AUS).
 *
 * Ablauf: Rechnung (PDF/Foto) hochladen → wird in der geschützten Ablage zwischengespeichert → KI liest Lieferant,
 * Rechnungsnummer, Datum und Positionen (Bezeichnung, Hersteller, Anzahl, Bruttopreis je Stück, Art) → Prüfliste,
 * in der alles geändert und einzelne Positionen abgewählt werden können → Speichern legt die Gegenstände an und hängt
 * die Rechnung jedem als Beleg „Rechnung“ an. Nichts wird ohne Bestätigung angelegt. Nutzt den KI-Zugang der
 * Zählerstände (TB_Meter_Reader::ask_document) samt Tageslimit.
 */
class TB_Invoice_Reader {

    const SYSTEM = 'Du liest Rechnungen und Lieferscheine zuverlässig aus und antwortest ausschließlich mit gültigem JSON ohne weiteren Text.';
    const KINDS  = [ 'item' => 'Gegenstand', 'consumable' => 'Verbrauchsmaterial', 'service' => 'Dienstleistung', 'shipping' => 'Versand', 'discount' => 'Rabatt', 'other' => 'Sonstiges' ];

    public static function enabled() { return TB_Modules::enabled( 'inventory_ai' ) && TB_Meter_Reader::ai_ready(); }

    public static function prompt() {
        return "Lies diese Rechnung aus. Antworte nur mit JSON in genau diesem Aufbau:\n"
             . '{"supplier":"Name des Verkäufers","invoice_no":"Rechnungsnummer","invoice_date":"JJJJ-MM-TT","currency":"EUR","items":[{"name":"Bezeichnung","manufacturer":"Hersteller oder leer","quantity":1,"unit_price_gross":0.00,"kind":"item"}]}' . "\n"
             . "Regeln:\n- Jede Rechnungsposition als eigener Eintrag in items, in der Reihenfolge der Rechnung.\n"
             . "- unit_price_gross = Preis für EIN Stück INKLUSIVE Mehrwertsteuer, nach Abzug von Positionsrabatten. Sind nur Nettopreise angegeben, mit dem ausgewiesenen Steuersatz umrechnen.\n"
             . "- quantity als Zahl (Stückzahl). Bei Mengenangaben wie „2 Pack à 3 Stück“ die Gesamtstückzahl, wenn eindeutig, sonst die Packungszahl.\n"
             . "- kind: \"item\" für langlebige Gegenstände (Geräte, Möbel, Werkzeug, Netze, Ballmaschine), \"consumable\" für Verbrauchsmaterial (Bälle, Getränke, Reinigungsmittel, Sand), \"service\" für Arbeit/Montage/Wartung, \"shipping\" für Versand und Porto, \"discount\" für Rabatt- oder Gutscheinzeilen, sonst \"other\".\n"
             . "- name kurz und verständlich (ohne Artikelnummern, wenn möglich); Artikelnummern/Größen dürfen in Klammern stehen.\n"
             . "- Fehlt eine Angabe, leere Zeichenkette bzw. null verwenden. Erfinde nichts.";
    }

    /** JSON aus der Antwort holen und säubern. */
    public static function parse( $text ) {
        $t = trim( (string) $text );
        $t = preg_replace( '/^```(?:json)?\s*|\s*```$/i', '', $t );
        if ( ( $a = strpos( $t, '{' ) ) !== false && ( $b = strrpos( $t, '}' ) ) !== false ) $t = substr( $t, $a, $b - $a + 1 );
        $j = json_decode( $t, true );
        if ( ! is_array( $j ) ) return new WP_Error( 'json', 'Die Antwort der KI konnte nicht gelesen werden. Bitte erneut versuchen.' );
        $num = function ( $v ) { if ( $v === null || $v === '' ) return null; if ( is_numeric( $v ) ) return round( (float) $v, 2 ); $p = TB_Meters::parse_value( str_replace( [ '€', 'EUR' ], '', (string) $v ) ); return $p === null ? null : round( $p, 2 ); };
        $date = preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) ( $j['invoice_date'] ?? '' ) ) ? $j['invoice_date'] : '';
        $items = [];
        foreach ( (array) ( $j['items'] ?? [] ) as $it ) {
            $name = trim( sanitize_text_field( (string) ( $it['name'] ?? '' ) ) );
            if ( $name === '' ) continue;
            $kind = isset( self::KINDS[ $it['kind'] ?? '' ] ) ? $it['kind'] : 'other';
            $q = $num( $it['quantity'] ?? 1 );
            $items[] = [ 'name' => mb_substr( $name, 0, 190 ), 'manufacturer' => mb_substr( sanitize_text_field( (string) ( $it['manufacturer'] ?? '' ) ), 0, 120 ),
                         'quantity' => max( 1, (int) round( $q ?: 1 ) ), 'price' => $num( $it['unit_price_gross'] ?? null ), 'kind' => $kind ];
        }
        return [ 'supplier' => mb_substr( sanitize_text_field( (string) ( $j['supplier'] ?? '' ) ), 0, 150 ), 'invoice_no' => mb_substr( sanitize_text_field( (string) ( $j['invoice_no'] ?? '' ) ), 0, 80 ),
                 'date' => $date, 'items' => $items ];
    }

    /** Hochgeladene Rechnung zwischenspeichern und auslesen. Gibt die Medien-ID (Schlüssel für die Prüfliste) oder WP_Error zurück. */
    public static function read_upload( $file ) {
        if ( empty( $file['tmp_name'] ) || ( $file['error'] ?? UPLOAD_ERR_NO_FILE ) !== UPLOAD_ERR_OK || ! is_uploaded_file( $file['tmp_name'] ) ) return new WP_Error( 'upload', 'Bitte eine Rechnung (PDF oder Foto) auswählen.' );
        return self::read_path( $file['tmp_name'], $file['name'] );
    }

    public static function read_path( $path, $name ) {
        $ext = strtolower( pathinfo( (string) $name, PATHINFO_EXTENSION ) );
        $mid = $ext === 'pdf' ? TB_Media::save_document( $path, $name, 'inventory_invoice', 0 ) : TB_Media::save_blob( (string) file_get_contents( $path ), $name, 'inventory_invoice', 0 );
        if ( is_wp_error( $mid ) ) return $mid;
        $text = TB_Meter_Reader::ask_document( TB_Media::path( TB_Media::get( $mid ) ), self::prompt(), self::SYSTEM, 8192 );
        if ( is_wp_error( $text ) ) { TB_Media::delete( $mid ); return $text; }
        $r = self::parse( $text );
        if ( is_wp_error( $r ) ) { TB_Media::delete( $mid ); return $r; }
        if ( ! $r['items'] ) { TB_Media::delete( $mid ); return new WP_Error( 'empty', 'Auf der Rechnung wurden keine Positionen erkannt.' ); }
        set_transient( 'tb_inv_invoice_' . $mid, $r + [ 'user' => get_current_user_id() ], DAY_IN_SECONDS );
        return (int) $mid;
    }

    public static function pending( $mid ) {
        $r = get_transient( 'tb_inv_invoice_' . (int) $mid );
        $m = TB_Media::get( (int) $mid );
        return ( is_array( $r ) && $m && $m->owner_type === 'inventory_invoice' ) ? $r : null;
    }

    /**
     * Ausgewählte Positionen als Gegenstände anlegen und die Rechnung jedem als Beleg anhängen.
     * $rows: [ [ take, name, manufacturer, quantity, price, category, location, lendable ], … ]. Gibt [ Anzahl, erste ID ] oder WP_Error.
     */
    public static function save( $mid, array $head, array $rows ) {
        global $wpdb;
        $r = self::pending( $mid );
        if ( ! $r ) return new WP_Error( 'gone', 'Die ausgelesene Rechnung ist nicht mehr vorhanden – bitte erneut hochladen.' );
        $media = TB_Media::get( (int) $mid ); $file = TB_Media::path( $media );
        $date = preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) ( $head['date'] ?? '' ) ) ? $head['date'] : '';
        $supplier = sanitize_text_field( $head['supplier'] ?? '' ); $no = sanitize_text_field( $head['invoice_no'] ?? '' );
        $ids = [];
        foreach ( $rows as $row ) {
            if ( empty( $row['take'] ) || trim( (string) ( $row['name'] ?? '' ) ) === '' ) continue;
            $id = TB_Inventory::save_item( [
                'name' => $row['name'], 'manufacturer' => $row['manufacturer'] ?? '', 'quantity' => max( 1, absint( $row['quantity'] ?? 1 ) ),
                'purchase_price' => $row['price'] ?? '', 'purchase_date' => $date, 'supplier' => trim( $supplier . ( $no !== '' ? ' (Rechnung ' . $no . ')' : '' ) ),
                'category' => $row['category'] ?? '', 'location' => $row['location'] ?? '', 'lendable' => ! empty( $row['lendable'] ) ? 1 : 0,
            ] );
            if ( is_wp_error( $id ) ) return new WP_Error( 'item', sprintf( '„%s“: %s', $row['name'], $id->get_error_message() ) );
            $ids[] = (int) $id;
        }
        if ( ! $ids ) return new WP_Error( 'none', 'Bitte mindestens eine Position zum Übernehmen ankreuzen.' );
        // Rechnung als Beleg: die zwischengespeicherte Datei gehört jetzt dem ersten Gegenstand, die anderen bekommen eine Kopie
        $label = 'invoice';
        foreach ( $ids as $k => $iid ) {
            if ( $k === 0 ) $wpdb->update( $wpdb->prefix . 'tb_media', [ 'owner_type' => 'inventory_doc', 'owner_id' => $iid, 'label' => $label ], [ 'id' => (int) $mid ] );
            else { $c = TB_Media::save_blob( (string) file_get_contents( $file ), $media->original_name, 'inventory_doc', $iid ); if ( ! is_wp_error( $c ) && $c ) $wpdb->update( $wpdb->prefix . 'tb_media', [ 'label' => $label ], [ 'id' => $c ] ); }
        }
        delete_transient( 'tb_inv_invoice_' . (int) $mid );
        TB_Audit::log( 'create', 'inventory', $ids[0], 'Aus Rechnung übernommen: ' . trim( $supplier . ' ' . $no ), [ 'Gegenstände' => count( $ids ) ] );
        return [ count( $ids ), $ids[0] ];
    }

    public static function discard( $mid ) {
        $m = TB_Media::get( (int) $mid );
        if ( $m && $m->owner_type === 'inventory_invoice' ) TB_Media::delete( (int) $mid );
        delete_transient( 'tb_inv_invoice_' . (int) $mid );
    }

    /** Täglich: liegengebliebene, nicht übernommene Rechnungen (älter als 1 Tag) entfernen. */
    public static function cleanup() {
        global $wpdb;
        foreach ( $wpdb->get_col( $wpdb->prepare( "SELECT id FROM {$wpdb->prefix}tb_media WHERE owner_type = 'inventory_invoice' AND created_at < %s", date( 'Y-m-d H:i:s', strtotime( '-1 day', current_time( 'timestamp' ) ) ) ) ) as $id ) self::discard( (int) $id );
    }
}
