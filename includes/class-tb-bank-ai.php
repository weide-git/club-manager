<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * KI-Hilfen für das Kassenbuch – alle einzeln abschaltbar (Standard AUS), alle nur als Vorschlag:
 *  - bank_ai_receipts: Beleg (Foto/PDF) auslesen → Buchungsvorschlag (Datum, Betrag, Lieferant, Kategorie, Steuersatz)
 *  - bank_ai_link:     zu einem ausgelesenen Beleg die passende Abbuchung im Kontoauszug vorschlagen
 *  - bank_ai_unclear:  nicht zuordenbare Zahlungseingänge: Hinweis mit Begründung (wer/was könnte gemeint sein)
 *  - bank_ai_category: Kategorie-Vorschlag je Buchung, gelernt aus bisherigen Buchungen
 * Nichts wird ohne Bestätigung gebucht; KI-Vorschläge sind nie „sicher“ und werden deshalb nie automatisch gebucht.
 * Eigener Anbieter wählbar (Einstellung bank_ai_provider, leer = Anbieter der Zählerstände), z. B. eigener Ollama-Server.
 */
class TB_Bank_AI {

    const SYSTEM = 'Du hilfst einem Vereinskassierer beim Buchen. Du liest Belege und Kontobewegungen zuverlässig und antwortest ausschließlich mit gültigem JSON ohne weiteren Text. Erfinde nichts; was nicht erkennbar ist, bleibt leer (null).';
    const MAX_PER_RUN = 12;
    private static $ran = 0;

    public static function init() {
        add_action( 'admin_post_tb_bank_ai', [ __CLASS__, 'handle' ] );
        add_action( 'tb_cleanup_cron', [ __CLASS__, 'cleanup' ] );
    }

    // ── Einstellungen ────────────────────────────────────────────────
    public static function provider() { $p = (string) TB_Database::get_setting( 'bank_ai_provider', '' ); return isset( TB_Meter_Reader::PROVIDERS[ $p ] ) ? $p : null; }
    public static function ready( $flag ) { return class_exists( 'TB_Bank' ) && TB_Bank::active() && TB_Modules::enabled( $flag ) && TB_Meter_Reader::ai_ready_for( self::provider() ); }
    public static function any_on() { foreach ( [ 'bank_ai_receipts', 'bank_ai_link', 'bank_ai_unclear', 'bank_ai_category' ] as $f ) if ( TB_Modules::enabled( $f ) ) return true; return false; }
    public static function provider_name() { return TB_Meter_Reader::provider_label( self::provider() ?: TB_Meter_Reader::provider() ); }
    public static function is_cloud() { return TB_Meter_Reader::is_cloud( self::provider() ?: TB_Meter_Reader::provider() ); }

    private static function ask_json( $text ) {
        $t = trim( (string) $text ); $t = preg_replace( '/^```(?:json)?\s*|\s*```$/i', '', $t );
        if ( ( $a = strpos( $t, '{' ) ) !== false && ( $b = strrpos( $t, '}' ) ) !== false ) $t = substr( $t, $a, $b - $a + 1 );
        $j = json_decode( $t, true );
        return is_array( $j ) ? $j : new WP_Error( 'json', 'Die Antwort der KI konnte nicht gelesen werden. Bitte erneut versuchen.' );
    }

    private static function cat_by_name( $name, $kind = '' ) {
        $n = TB_Bank::norm( (string) $name ); if ( $n === '' ) return null;
        foreach ( TB_Bank::categories() as $c ) { if ( $kind !== '' && $c->kind !== $kind ) continue; if ( TB_Bank::norm( $c->name ) === $n ) return $c; }
        return null;
    }
    private static function cat_list( $kind = '' ) {
        $o = []; foreach ( TB_Bank::categories() as $c ) if ( $kind === '' || $c->kind === $kind ) $o[] = $c->name . ' (' . ( $c->kind === 'income' ? 'Einnahme' : ( $c->kind === 'expense' ? 'Ausgabe' : 'Umbuchung' ) ) . ')';
        return implode( '; ', $o );
    }
    private static function clean_name( $s ) { return trim( preg_replace( '/\s*\((Einnahme|Ausgabe|Umbuchung)\)\s*$/u', '', (string) $s ) ); }

    // ── 1. Beleg auslesen ────────────────────────────────────────────
    public static function receipt_prompt() {
        return "Lies diesen Beleg (Rechnung, Kassenbon, Quittung) aus. Antworte nur mit JSON in genau diesem Aufbau:\n"
             . '{"date":"JJJJ-MM-TT","total":0.00,"currency":"EUR","vendor":"Name des Ausstellers","invoice_no":"","description":"kurz, was gekauft/bezahlt wurde","vat_rates":[19],"direction":"expense","category":"Name einer Kategorie oder null","paid":"cash|bank|unknown"}' . "\n"
             . "Regeln:\n- total = Gesamtbetrag brutto (zu zahlender Betrag) als Zahl mit Punkt.\n- direction: \"expense\" wenn der Verein zahlt (Normalfall), \"income\" nur bei einer Quittung über Geld, das der Verein erhält.\n"
             . "- category: genau eine Bezeichnung aus dieser Liste, sonst null: " . self::cat_list() . "\n"
             . "- paid: \"cash\" bei Barzahlung/Kassenbon mit Bargeld, \"bank\" bei Überweisung/Rechnung/Karte, sonst \"unknown\".\n"
             . "- vat_rates: alle ausgewiesenen Steuersätze in Prozent, leer wenn keine erkennbar.\n- Datum = Beleg- bzw. Rechnungsdatum. Fehlt etwas, null bzw. leere Zeichenkette. Erfinde nichts.";
    }

    public static function parse_receipt( $text ) {
        $j = self::ask_json( $text ); if ( is_wp_error( $j ) ) return $j;
        $num = function ( $v ) { if ( is_numeric( $v ) ) return round( (float) $v, 2 ); $x = TB_Bank::parse_amount( (string) $v ); return $x === null ? null : round( (float) $x, 2 ); };
        $date = preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) ( $j['date'] ?? '' ) ) ? $j['date'] : '';
        $dir = ( $j['direction'] ?? 'expense' ) === 'income' ? 'income' : 'expense';
        $cat = self::cat_by_name( self::clean_name( $j['category'] ?? '' ), $dir === 'income' ? 'income' : 'expense' );
        $paid = in_array( $j['paid'] ?? '', [ 'cash', 'bank' ], true ) ? $j['paid'] : 'unknown';
        return [ 'date' => $date, 'total' => $num( $j['total'] ?? null ), 'vendor' => mb_substr( sanitize_text_field( (string) ( $j['vendor'] ?? '' ) ), 0, 190 ),
                 'invoice_no' => mb_substr( sanitize_text_field( (string) ( $j['invoice_no'] ?? '' ) ), 0, 60 ), 'description' => mb_substr( sanitize_text_field( (string) ( $j['description'] ?? '' ) ), 0, 200 ),
                 'vat' => array_values( array_filter( array_map( 'floatval', (array) ( $j['vat_rates'] ?? [] ) ) ) ), 'direction' => $dir, 'category' => $cat ? (int) $cat->id : 0, 'paid' => $paid ];
    }

    /** Datei lesen, zwischenspeichern (Kassenbuch-Ablage, 1 Tag) und Vorschlag merken. Gibt Media-ID oder WP_Error. */
    public static function read_path( $path, $name ) {
        $ext = strtolower( pathinfo( (string) $name, PATHINFO_EXTENSION ) );
        $mid = $ext === 'pdf' ? TB_Media::save_document( $path, $name, 'bank_ai_receipt', 0 ) : TB_Media::save_blob( (string) file_get_contents( $path ), $name, 'bank_ai_receipt', 0 );
        if ( is_wp_error( $mid ) ) return $mid;
        $text = TB_Meter_Reader::ask_document( TB_Media::path( TB_Media::get( $mid ) ), self::receipt_prompt(), self::SYSTEM, 1024, self::provider() );
        if ( is_wp_error( $text ) ) { TB_Media::delete( $mid ); return $text; }
        $r = self::parse_receipt( $text );
        if ( is_wp_error( $r ) ) { TB_Media::delete( $mid ); return $r; }
        $r['user'] = get_current_user_id(); $r['name'] = sanitize_file_name( $name );
        if ( $r['total'] !== null && $r['date'] !== '' && TB_Modules::enabled( 'bank_ai_link' ) ) $r['links'] = self::find_links( $r );
        set_transient( 'tb_bai_' . $mid, $r, DAY_IN_SECONDS );
        return (int) $mid;
    }

    public static function pending( $mid ) {
        $r = get_transient( 'tb_bai_' . (int) $mid ); $m = TB_Media::get( (int) $mid );
        return ( is_array( $r ) && $m && $m->owner_type === 'bank_ai_receipt' ) ? $r : null;
    }
    public static function pending_list() {
        global $wpdb; $out = [];
        foreach ( (array) $wpdb->get_col( "SELECT id FROM {$wpdb->prefix}tb_media WHERE owner_type = 'bank_ai_receipt' ORDER BY id" ) as $id ) { $r = self::pending( (int) $id ); if ( $r && (int) $r['user'] === get_current_user_id() ) $out[ (int) $id ] = $r; }
        return $out;
    }

    // ── 2. Beleg ↔ Abbuchung ─────────────────────────────────────────
    /** Kandidaten per Regel (gleicher Betrag, ±21 Tage, Ausgabe ohne Beleg), die KI wählt daraus die beste und begründet. */
    public static function find_links( array $r ) {
        global $wpdb; if ( $r['total'] === null || $r['date'] === '' ) return [];
        $amt = $r['direction'] === 'income' ? abs( $r['total'] ) : -abs( $r['total'] );
        $rows = (array) $wpdb->get_results( $wpdb->prepare(
            "SELECT t.id, t.tx_date, t.amount, t.counterparty, t.purpose FROM {$wpdb->prefix}tb_bank_tx t
             WHERE ABS(t.amount - %f) < 0.005 AND t.tx_date BETWEEN DATE_SUB(%s, INTERVAL 21 DAY) AND DATE_ADD(%s, INTERVAL 21 DAY) AND t.status <> 'ignored'
               AND NOT EXISTS ( SELECT 1 FROM {$wpdb->prefix}tb_media m WHERE m.owner_type = 'bank_tx' AND m.owner_id = t.id ) ORDER BY ABS(DATEDIFF(t.tx_date, %s)) LIMIT 8", $amt, $r['date'], $r['date'], $r['date'] ) );
        $out = []; foreach ( $rows as $t ) $out[ (int) $t->id ] = [ 'id' => (int) $t->id, 'date' => $t->tx_date, 'amount' => (float) $t->amount, 'party' => $t->counterparty, 'purpose' => mb_substr( (string) $t->purpose, 0, 100 ), 'why' => '', 'best' => false ];
        if ( count( $out ) > 1 ) {
            $lines = []; foreach ( $out as $o ) $lines[] = '#' . $o['id'] . ' | ' . $o['date'] . ' | ' . $o['amount'] . ' | ' . $o['party'] . ' | ' . $o['purpose'];
            $prompt = "Beleg: Aussteller \"" . $r['vendor'] . "\", Datum " . $r['date'] . ", Betrag " . $r['total'] . ", Nr. " . $r['invoice_no'] . ", " . $r['description'] . "\nKontobewegungen (ID | Datum | Betrag | Gegenpartei | Verwendungszweck):\n" . implode( "\n", $lines )
                    . "\nWelche Bewegung gehört am wahrscheinlichsten zu diesem Beleg? Antworte nur mit JSON {\"id\":123,\"reason\":\"kurze Begründung\"} oder {\"id\":null,\"reason\":\"\"}.";
            $a = TB_Meter_Reader::ask_text( $prompt, self::SYSTEM, 300, self::provider() );
            $j = is_wp_error( $a ) ? null : self::ask_json( $a );
            if ( is_array( $j ) && isset( $out[ (int) ( $j['id'] ?? 0 ) ] ) ) { $out[ (int) $j['id'] ]['best'] = true; $out[ (int) $j['id'] ]['why'] = mb_substr( sanitize_text_field( (string) ( $j['reason'] ?? '' ) ), 0, 160 ); }
        } elseif ( $out ) { $k = array_key_first( $out ); $out[ $k ]['best'] = true; $out[ $k ]['why'] = __( 'Betrag stimmt, Datum liegt nahe und es ist noch kein Beleg angehängt.', 'club-manager' ); }
        return array_values( $out );
    }

    // ── 3./4. Vorschläge für Buchungen ───────────────────────────────
    private static function examples() {
        global $wpdb;
        $rows = (array) $wpdb->get_results( "SELECT t.counterparty, t.purpose, t.amount, c.name cat FROM {$wpdb->prefix}tb_bank_tx t JOIN {$wpdb->prefix}tb_bank_categories c ON c.id = t.category_id
            WHERE t.status = 'booked' AND t.match_type IN ('category') AND t.counterparty <> '' GROUP BY t.counterparty, c.name ORDER BY MAX(t.id) DESC LIMIT 40" );
        $o = []; foreach ( $rows as $r ) $o[] = $r->counterparty . ' | ' . mb_substr( (string) $r->purpose, 0, 50 ) . ' | ' . ( $r->amount < 0 ? 'Ausgabe' : 'Einnahme' ) . ' → ' . $r->cat;
        return $o;
    }

    /** Ergänzt einen leeren/unvollständigen Regel-Vorschlag um einen KI-Vorschlag. Gibt den (ggf. neuen) Vorschlag zurück. */
    public static function enrich( $tx, array $sug, $force = false ) {
        if ( ! empty( $sug['label'] ) ) return $sug;
        $cat_on = self::ready( 'bank_ai_category' ); $unc_on = (float) $tx->amount > 0 && self::ready( 'bank_ai_unclear' );
        if ( ! $cat_on && ! $unc_on ) return $sug;
        if ( ! $force && self::$ran >= self::MAX_PER_RUN ) return $sug;
        self::$ran++;
        $dir = (float) $tx->amount < 0 ? 'Ausgabe' : 'Einnahme';
        $ex = $cat_on ? self::examples() : [];
        $prompt = "Kontobewegung eines Sportvereins:\nDatum: " . $tx->tx_date . "\nBetrag: " . $tx->amount . " EUR (" . $dir . ")\nGegenpartei: " . $tx->counterparty . "\nVerwendungszweck: " . mb_substr( (string) $tx->purpose, 0, 300 ) . "\n\n"
            . ( $cat_on ? "Kategorien (genau eine Bezeichnung verwenden): " . self::cat_list() . "\n" . ( $ex ? "Bisherige Buchungen als Beispiele (Gegenpartei | Zweck | Art → Kategorie):\n" . implode( "\n", $ex ) . "\n" : '' ) : '' )
            . ( $unc_on ? "Falls es ein Zahlungseingang von einer Person ist (Beitrag, Spende, Platzbuchung, Veranstaltung): nenne in member_hint den erkannten Namen und in kind eines von member|donation|booking|other.\n" : '' )
            . "Antworte nur mit JSON: {\"category\":" . ( $cat_on ? '"Bezeichnung oder null"' : 'null' ) . ",\"kind\":\"member|donation|booking|other|null\",\"member_hint\":\"Name oder null\",\"reason\":\"höchstens 140 Zeichen Begründung\"}";
        $a = TB_Meter_Reader::ask_text( $prompt, self::SYSTEM, 400, self::provider() );
        if ( is_wp_error( $a ) ) { if ( $force ) $sug['ai_error'] = $a->get_error_message(); return $sug; }
        $j = self::ask_json( $a ); if ( is_wp_error( $j ) ) { if ( $force ) $sug['ai_error'] = $j->get_error_message(); return $sug; }
        $reason = mb_substr( sanitize_text_field( (string) ( $j['reason'] ?? '' ) ), 0, 160 );
        $c = $cat_on ? self::cat_by_name( self::clean_name( $j['category'] ?? '' ) ) : null;
        if ( $c && ( ( $c->kind === 'income' && (float) $tx->amount > 0 ) || ( $c->kind === 'expense' && (float) $tx->amount < 0 ) || $c->kind === 'transfer' ) )
            return [ 'type' => 'category', 'conf' => 'likely', 'category' => (int) $c->id, 'label' => $c->name, 'ai' => 1, 'reason' => $reason ];
        if ( $unc_on && ! empty( $j['member_hint'] ) && ( $j['kind'] ?? '' ) !== 'null' ) {
            $kind = [ 'member' => 'Mitglied', 'donation' => 'Spende', 'booking' => 'Platzbuchung', 'other' => 'sonstiges' ][ $j['kind'] ?? 'other' ] ?? '';
            $out = $sug; $out['ai'] = 1; $out['hint'] = '🤖 ' . ( $kind ? $kind . ': ' : '' ) . sanitize_text_field( (string) $j['member_hint'] ) . ( $reason !== '' ? ' – ' . $reason : '' );
            return $out;
        }
        if ( $force && $reason !== '' ) { $sug['ai'] = 1; $sug['hint'] = '🤖 ' . $reason; }
        return $sug;
    }

    // ── Formularaktionen ─────────────────────────────────────────────
    private static function back( array $a = [] ) { wp_safe_redirect( add_query_arg( array_merge( [ 'page' => 'tennis-bank', 'tab' => 'ai' ], $a ), admin_url( 'admin.php' ) ) ); exit; }

    public static function handle() {
        if ( ! TB_Bank::can() ) wp_die( 'Keine Berechtigung' );
        check_admin_referer( 'tb_bank_ai' );
        $op = sanitize_key( $_POST['op'] ?? '' ); global $wpdb;
        switch ( $op ) {
            case 'read':
                if ( ! self::ready( 'bank_ai_receipts' ) ) self::back( [ 'err' => rawurlencode( 'Die Belegerkennung ist nicht eingeschaltet oder der KI-Zugang fehlt.' ) ] );
                $f = $_FILES['receipt'] ?? []; $errs = []; $n = 0; $first = 0;
                if ( empty( $f['name'] ) ) self::back( [ 'err' => rawurlencode( 'Bitte mindestens einen Beleg auswählen.' ) ] );
                foreach ( array_slice( array_keys( (array) $f['name'] ), 0, 5 ) as $i ) {
                    if ( $f['name'][ $i ] === '' ) continue;
                    if ( $f['error'][ $i ] !== UPLOAD_ERR_OK || ! is_uploaded_file( $f['tmp_name'][ $i ] ) ) { $errs[] = sanitize_file_name( $f['name'][ $i ] ) . ': Upload fehlgeschlagen (zu groß?)'; continue; }
                    $r = self::read_path( $f['tmp_name'][ $i ], $f['name'][ $i ] );
                    if ( is_wp_error( $r ) ) $errs[] = sanitize_file_name( $f['name'][ $i ] ) . ': ' . $r->get_error_message(); else { $n++; $first = $first ?: $r; }
                }
                self::back( $errs ? [ 'err' => rawurlencode( implode( ' · ', $errs ) ) ] : [ 'ok' => 1 ] );
            case 'discard':
                $mid = absint( $_POST['mid'] ?? 0 ); $m = TB_Media::get( $mid );
                if ( $m && $m->owner_type === 'bank_ai_receipt' ) TB_Media::delete( $mid ); delete_transient( 'tb_bai_' . $mid );
                self::back( [ 'ok' => 1 ] );
            case 'attach':   // Beleg an vorhandene Buchung hängen
                $mid = absint( $_POST['mid'] ?? 0 ); $tx = TB_Bank::get( absint( $_POST['tx'] ?? 0 ) );
                if ( ! self::pending( $mid ) || ! $tx ) self::back( [ 'err' => rawurlencode( 'Beleg oder Buchung nicht mehr vorhanden.' ) ] );
                if ( TB_Bank::is_locked( $tx->tx_date ) ) self::back( [ 'err' => rawurlencode( TB_Bank::locked_message( $tx->tx_date ) ) ] );
                $wpdb->update( $wpdb->prefix . 'tb_media', [ 'owner_type' => 'bank_tx', 'owner_id' => (int) $tx->id ], [ 'id' => $mid ] ); delete_transient( 'tb_bai_' . $mid );
                if ( class_exists( 'TB_Audit' ) ) TB_Audit::log( 'update', 'bank_tx', $tx->id, 'Beleg per KI-Vorschlag angehängt' );
                self::back( [ 'ok' => 1, 'attached' => (int) $tx->id ] );
            case 'create':   // neue Buchung aus dem Beleg
                $mid = absint( $_POST['mid'] ?? 0 ); if ( ! self::pending( $mid ) ) self::back( [ 'err' => rawurlencode( 'Der Beleg ist nicht mehr vorhanden – bitte erneut hochladen.' ) ] );
                $amt = TB_Bank::parse_amount( $_POST['amount'] ?? '' ); $date = TB_Bank::parse_date( $_POST['date'] ?? '' ); $acc = TB_Bank::account( absint( $_POST['account'] ?? 0 ) );
                $dir = ( $_POST['dir'] ?? 'out' ) === 'in' ? 'in' : 'out'; $c = TB_Bank::category( absint( $_POST['category'] ?? 0 ) );
                if ( $amt === null || $amt == 0 || ! $date || ! $acc || ! $acc->active || ! $c ) self::back( [ 'err' => rawurlencode( 'Bitte Datum, Konto, Betrag und Kategorie angeben.' ) ] );
                if ( TB_Bank::is_locked( $date ) ) self::back( [ 'err' => rawurlencode( TB_Bank::locked_message( $date ) ) ] );
                $amt = $dir === 'out' ? -abs( $amt ) : abs( $amt );
                if ( $c->kind === 'income' && $amt < 0 || $c->kind === 'expense' && $amt > 0 ) self::back( [ 'err' => rawurlencode( 'Die Kategorie passt nicht zu Einnahme/Ausgabe.' ) ] );
                $id = TB_Bank::insert_manual( [ 'source' => $acc->kind, 'account_id' => (int) $acc->id, 'date' => $date, 'amount' => $amt, 'counterparty' => sanitize_text_field( wp_unslash( $_POST['party'] ?? '' ) ), 'iban' => '',
                    'purpose' => sanitize_text_field( wp_unslash( $_POST['purpose'] ?? '' ) ), 'status' => 'booked', 'match_type' => 'category', 'category_id' => $c->id, 'note' => 'Aus Beleg (KI-Vorschlag, geprüft)' ] );
                if ( ! $id ) self::back( [ 'err' => rawurlencode( 'Die Buchung konnte nicht angelegt werden.' ) ] );
                $wpdb->update( $wpdb->prefix . 'tb_media', [ 'owner_type' => 'bank_tx', 'owner_id' => $id ], [ 'id' => $mid ] ); delete_transient( 'tb_bai_' . $mid );
                if ( class_exists( 'TB_Audit' ) ) TB_Audit::log( 'create', 'bank_tx', $id, 'Buchung aus Beleg angelegt (KI-Vorschlag, geprüft)' );
                wp_safe_redirect( add_query_arg( [ 'page' => 'tennis-bank', 'tab' => 'tx', 'id' => $id, 'ok' => 1 ], admin_url( 'admin.php' ) ) ); exit;
            case 'suggest':  // KI-Vorschlag für eine Buchung von Hand holen
                $tx = TB_Bank::get( absint( $_POST['id'] ?? 0 ) ); if ( ! $tx ) self::back( [ 'err' => rawurlencode( 'Buchung nicht gefunden.' ) ] );
                $sug = $tx->suggestion ? (array) json_decode( $tx->suggestion, true ) : [];
                $new = self::enrich( $tx, $sug, true ); $err = $new['ai_error'] ?? ''; unset( $new['ai_error'] );
                if ( $new != $sug ) $wpdb->update( $wpdb->prefix . 'tb_bank_tx', [ 'suggestion' => wp_json_encode( $new, JSON_UNESCAPED_UNICODE ) ], [ 'id' => $tx->id ] );
                wp_safe_redirect( add_query_arg( [ 'page' => 'tennis-bank', 'tab' => 'tx', 'id' => $tx->id ] + ( $err ? [ 'err' => rawurlencode( $err ) ] : [ 'ok' => 1 ] ), admin_url( 'admin.php' ) ) ); exit;
            case 'settings':
                $p = sanitize_key( $_POST['provider'] ?? '' ); TB_Database::update_setting( 'bank_ai_provider', isset( TB_Meter_Reader::PROVIDERS[ $p ] ) ? $p : '' );
                wp_safe_redirect( add_query_arg( [ 'page' => 'tennis-bank', 'tab' => 'settings', 'ok' => 1 ], admin_url( 'admin.php' ) ) ); exit;
        }
        self::back();
    }

    /** Täglich: nicht übernommene Belege (älter als 1 Tag) entfernen. */
    public static function cleanup() {
        global $wpdb;
        foreach ( $wpdb->get_col( $wpdb->prepare( "SELECT id FROM {$wpdb->prefix}tb_media WHERE owner_type = 'bank_ai_receipt' AND created_at < %s", date( 'Y-m-d H:i:s', strtotime( '-1 day', current_time( 'timestamp' ) ) ) ) ) as $id ) { TB_Media::delete( (int) $id ); delete_transient( 'tb_bai_' . (int) $id ); }
    }
}
