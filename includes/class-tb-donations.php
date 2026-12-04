<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Spenden und Zuwendungsbestätigungen (nur Geldzuwendungen).
 *
 * Spender können Mitglieder oder Externe sein. Ausgestellte Bestätigungen werden
 * mit einem Snapshot (Aussteller-Angaben, Texte, Beträge) gespeichert, damit ein
 * erneuter Ausdruck exakt dem Original entspricht (der Verein muss eine Kopie
 * aufbewahren). Mitgliedsbeiträge sind in Sportvereinen nicht als Spende
 * abziehbar und werden hier bewusst nicht unterstützt.
 *
 * WICHTIG: Die Standardtexte geben die gängigen Formulierungen des amtlichen
 * Musters sinngemäß wieder, sind aber in den Einstellungen editierbar und vor
 * dem ersten Einsatz mit dem aktuellen Muster der Finanzverwaltung abzugleichen.
 */
class TB_Donations {

    // ── Einstellungen ─────────────────────────────────────────────────

    public static function defaults() {
        return [
            'org_name'        => get_bloginfo('name'),
            'org_street'      => '',
            'org_zip_city'    => '',
            'org_email'       => '',
            'logo_id'         => '',     // Mediathek-ID des Vereinslogos (Briefkopf von Vereinbarung/Verzichtserklärung)
            'org_web'         => '',
            // Aussteller-Kasten der Zuwendungsbestätigung (wie bisherige Bescheinigungen):
            'receipt_name'    => '',     // leer = Vereinsname
            'receipt_zip_city'=> '',     // leer = PLZ/Ort des Vereins
            'receipt_logo'    => '1',    // Logo im Aussteller-Kasten anzeigen (falls ein Logo gewählt ist)
            'finanzamt'       => '',
            'steuer_nr'       => '',
            'bescheid_type'   => 'bescheinigung',   // bescheinigung (Option 2) | freistellung (Option 1)
            'bescheid_date'   => '',
            'bescheid_period' => '',
            'purpose'         => 'des Sports',
            'place'           => '',
            'signer'          => '',
            'signer_role'     => '',
            'goods_extra'     => '0',    // Herkunft/Wertermittlung auf Sachzuwendungsbestätigungen ausgeben
            'text_origin_business' => 'Die Sachzuwendung stammt nach den Angaben des Zuwendenden aus dem Betriebsvermögen. Die Zuwendung wurde nach meiner Kenntnis mit dem Entnahmewert (ggf. mit dem niedrigeren gemeinen Wert) bewertet.',
            'text_origin_private'  => 'Die Sachzuwendung stammt nach den Angaben des Zuwendenden aus dem Privatvermögen.',
            'text_origin_unknown'  => 'Der Zuwendende hat trotz Aufforderung keine Angaben zur Herkunft der Sachzuwendung gemacht.',
            'text_docs'       => 'Geeignete Unterlagen, die zur Wertermittlung der Zuwendung herangezogen werden können (z. B. Rechnung, Kaufvertrag, Gutachten), liegen vor.',
            'max_pauschale'   => '960',
            'statute_ok'      => '0',   // Satzung erlaubt Aufwandsentschädigungen (bestätigt)
            'text_bescheid'   => '',
            'text_use'        => 'Es wird bestätigt, dass die Zuwendung nur zur Förderung des Jugendsports verwendet wird.',
            'text_liability'  => 'Wer vorsätzlich oder grob fahrlässig eine unrichtige Zuwendungsbestätigung erstellt oder wer veranlasst, dass Zuwendungen nicht zu den in der Zuwendungsbestätigung angegebenen steuerbegünstigten Zwecken verwendet werden, haftet für die Steuer, die dem Fiskus durch einen etwaigen Abzug der Zuwendungen beim Zuwendenden entgeht (§ 10b Abs. 4 EStG, § 9 Abs. 3 KStG, § 9 Nr. 5 GewStG).',
            'text_validity'   => 'Diese Bestätigung wird nicht als Nachweis für die steuerliche Berücksichtigung der Zuwendung anerkannt, wenn das Datum des Freistellungsbescheides länger als 5 Jahre bzw. das Datum der vorläufigen Bescheinigung länger als 3 Jahre seit Ausstellung der Bestätigung zurückliegt (BMF vom 15.12.1994 – BStBl I S. 884).',
        ];
    }

    /**
     * Vorlagen der beiden Ankreuz-Varianten wie auf den bisherigen Bescheinigungen:
     * Option 1 = Freistellungsbescheid/Anlage zum KSt-Bescheid,
     * Option 2 = Bescheinigung des Finanzamtes ("als gemeinnützig anerkannt").
     */
    public static function default_bescheid_text( $type ) {
        if ( $type === 'freistellung' ) {
            return 'Wir sind wegen Förderung {zweck} nach dem letzten uns zugegangenen Freistellungsbescheid bzw. nach der Anlage zum Körperschaftsteuerbescheid des Finanzamtes {finanzamt}, StNr. {steuer_nr}, vom {bescheid_date} nach § 5 Abs. 1 Nr. 9 des Körperschaftsteuergesetzes von der Körperschaftsteuer und nach § 3 Nr. 6 des Gewerbesteuergesetzes von der Gewerbesteuer befreit.';
        }
        return 'Wir sind wegen Förderung {zweck} durch Bescheinigung des Finanzamtes {finanzamt}, StNr. {steuer_nr}, vom {bescheid_date} für {bescheid_period} als gemeinnützig anerkannt.';
    }

    /** Dieselbe Vorlage mit Auslassungslinien (@@@) für die nicht angekreuzte Variante. */
    private static function blank_bescheid_text( $type ) {
        return strtr( self::default_bescheid_text( $type ), [
            '{zweck}' => '(Angabe des begünstigten Zwecks / der begünstigten Zwecke) @@@',
            '{finanzamt}' => '@@@', '{steuer_nr}' => '@@@', '{bescheid_date}' => '@@@', '{bescheid_period}' => '@@@',
        ] );
    }

    public static function settings() {
        $s = self::defaults();
        // Frühere Standardtexte (vor Anpassung an das Vereinsmuster) nicht als eigene Eingabe werten.
        $legacy = [
            'text_use' => [ 'Es wird bestätigt, dass die Zuwendung nur zur Förderung {zweck} verwendet wird.' ],
            'text_liability' => [ 'Wer vorsätzlich oder grob fahrlässig eine unrichtige Zuwendungsbestätigung erstellt oder veranlasst, dass die Zuwendung nicht zu den in der Zuwendungsbestätigung angegebenen steuerbegünstigten Zwecken verwendet wird, haftet für die entgangene Steuer (§ 10b Abs. 4 EStG, § 9 Abs. 3 KStG, § 9 Nr. 5 GewStG).' ],
        ];
        foreach ( $s as $k => $v ) {
            $stored = TB_Database::get_setting( 'donation_' . $k, null );
            if ( $stored === null || $stored === '' ) continue;
            if ( isset( $legacy[ $k ] ) && in_array( $stored, $legacy[ $k ], true ) ) continue;
            $s[ $k ] = $stored;
        }
        if ( ! in_array( $s['bescheid_type'], [ 'freistellung', 'bescheinigung' ], true ) ) $s['bescheid_type'] = 'bescheinigung';
        $s['logo_id'] = (string) TB_Club::logo_id();   // zentrales Vereinslogo
        return $s;
    }

    public static function missing_settings( $s = null ) {
        $s = $s ?: self::settings();
        $labels = [ 'org_name' => 'Name des Vereins', 'org_street' => 'Straße', 'org_zip_city' => 'PLZ/Ort', 'finanzamt' => 'Finanzamt',
                    'steuer_nr' => 'Steuernummer', 'bescheid_date' => 'Datum des Bescheids' ];
        $missing = [];
        foreach ( $labels as $k => $l ) if ( trim( (string) $s[ $k ] ) === '' ) $missing[] = $l;
        if ( $s['bescheid_type'] === 'bescheinigung' && trim( (string) $s['bescheid_period'] ) === '' ) $missing[] = 'Zeitraum der Anerkennung';
        return $missing;
    }

    private static function fill( $text, $s ) {
        return strtr( $text, [
            '{finanzamt}' => $s['finanzamt'], '{steuer_nr}' => $s['steuer_nr'],
            '{bescheid_date}' => $s['bescheid_date'] ? date_i18n( 'd.m.Y', strtotime( $s['bescheid_date'] ) ) : '',
            '{bescheid_period}' => $s['bescheid_period'], '{zweck}' => $s['purpose'],
        ] );
    }

    // ── Spender ───────────────────────────────────────────────────────

    public static function donor_label( $d ) {
        if ( ! $d ) return '—';
        if ( ! empty( $d->organization ) ) return $d->organization;
        return trim( $d->last_name . ', ' . $d->first_name, ', ' );
    }

    public static function get_donors() {
        global $wpdb;
        return $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}tb_donors ORDER BY organization = '' , last_name, first_name, organization" );
    }

    public static function get_donor( $id ) {
        global $wpdb;
        return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}tb_donors WHERE id = %d", $id ) );
    }

    public static function save_donor( $data ) {
        global $wpdb;
        $id = absint( $data['id'] ?? 0 );
        $row = [
            'member_id'    => absint( $data['member_id'] ?? 0 ) ?: null,
            'organization' => sanitize_text_field( $data['organization'] ?? '' ),
            'first_name'   => sanitize_text_field( $data['first_name'] ?? '' ),
            'last_name'    => sanitize_text_field( $data['last_name'] ?? '' ),
            'street'       => sanitize_text_field( $data['street'] ?? '' ),
            'zip'          => sanitize_text_field( $data['zip'] ?? '' ),
            'city'         => sanitize_text_field( $data['city'] ?? '' ),
            'email'        => sanitize_email( $data['email'] ?? '' ),
            'notes'        => sanitize_textarea_field( $data['notes'] ?? '' ),
        ];
        // Zu einem verknüpften Mitglied fehlende Angaben aus der Mitgliederkartei übernehmen.
        if ( $row['member_id'] ) {
            $m = TB_Members::get( $row['member_id'] );
            if ( $m ) foreach ( [ 'first_name', 'last_name', 'street', 'zip', 'city', 'email' ] as $f ) if ( $row[ $f ] === '' ) $row[ $f ] = (string) $m->$f;
        }
        if ( $row['organization'] === '' && $row['last_name'] === '' ) return new WP_Error( 'name', 'Bitte einen Namen oder eine Organisation angeben.' );
        if ( $id ) { $wpdb->update( $wpdb->prefix . 'tb_donors', $row, [ 'id' => $id ] ); return $id; }
        $wpdb->insert( $wpdb->prefix . 'tb_donors', $row );
        return $wpdb->insert_id;
    }

    public static function delete_donor( $id ) {
        global $wpdb;
        $id = absint( $id );
        if ( (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}tb_donations WHERE donor_id = %d", $id ) ) > 0 ) {
            return new WP_Error( 'has_donations', 'Spender mit erfassten Spenden kann nicht gelöscht werden.' );
        }
        $wpdb->delete( $wpdb->prefix . 'tb_donors', [ 'id' => $id ] );
        return true;
    }

    // ── Spenden ───────────────────────────────────────────────────────

    public static function parse_amount( $raw ) {
        $s = str_replace( [ '€', ' ' ], '', (string) $raw );
        if ( strpos( $s, ',' ) !== false ) $s = str_replace( '.', '', $s );
        $s = str_replace( ',', '.', $s );
        return is_numeric( $s ) ? round( (float) $s, 2 ) : 0.0;
    }

    public static function get_donations( $year = 0, $donor_id = 0 ) {
        global $wpdb;
        $where = '1=1'; $vals = [];
        if ( $year )     { $where .= ' AND YEAR(d.donation_date) = %d'; $vals[] = $year; }
        if ( $donor_id ) { $where .= ' AND d.donor_id = %d'; $vals[] = $donor_id; }
        $sql = "SELECT d.*, r.receipt_number FROM {$wpdb->prefix}tb_donations d
                LEFT JOIN {$wpdb->prefix}tb_donation_receipts r ON r.id = d.receipt_id
                WHERE {$where} ORDER BY d.donation_date DESC, d.id DESC";
        return $vals ? $wpdb->get_results( $wpdb->prepare( $sql, $vals ) ) : $wpdb->get_results( $sql );
    }

    public static function save_donation( $data ) {
        global $wpdb;
        $amount = self::parse_amount( $data['amount'] ?? '' );
        $date   = sanitize_text_field( $data['donation_date'] ?? '' );
        $donor  = absint( $data['donor_id'] ?? 0 );
        if ( ! $donor || ! self::get_donor( $donor ) ) return new WP_Error( 'donor', 'Bitte einen Spender wählen.' );
        if ( $amount <= 0 ) return new WP_Error( 'amount', 'Bitte einen Betrag größer 0 angeben.' );
        if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) return new WP_Error( 'date', 'Bitte ein gültiges Datum angeben.' );
        $goods = ( $data['kind'] ?? 'money' ) === 'goods';
        $item  = sanitize_text_field( $data['item_description'] ?? '' );
        if ( $goods && $item === '' ) return new WP_Error( 'item', 'Bitte die genaue Bezeichnung der Sachzuwendung angeben.' );
        $origin = in_array( $data['item_origin'] ?? '', [ 'private', 'business', 'unknown' ], true ) ? $data['item_origin'] : '';
        $wpdb->insert( $wpdb->prefix . 'tb_donations', [
            'donor_id' => $donor, 'donation_date' => $date, 'amount' => $amount,
            'payment_method' => $goods ? '' : sanitize_text_field( $data['payment_method'] ?? '' ),
            'purpose' => sanitize_text_field( $data['purpose'] ?? '' ),
            'kind' => $goods ? 'goods' : 'money',
            'item_description' => $goods ? $item : '',
            'item_origin' => $goods ? $origin : '',
            'item_docs' => $goods && ! empty( $data['item_docs'] ) ? 1 : 0,
            'created_by' => get_current_user_id() ?: null,
        ] );
        return $wpdb->insert_id;
    }

    public static function delete_donation( $id ) {
        global $wpdb;
        $row = $wpdb->get_row( $wpdb->prepare( "SELECT receipt_id, donation_date FROM {$wpdb->prefix}tb_donations WHERE id = %d", $id ) );
        if ( $row && class_exists( 'TB_Bank' ) && TB_Bank::active() && TB_Bank::is_locked( $row->donation_date ) ) return new WP_Error( 'locked', 'Das Jahr der Spende ist im Kassenbuch festgeschrieben.' );
        if ( $row && $row->receipt_id ) return new WP_Error( 'confirmed', 'Für diese Spende wurde bereits eine Bestätigung ausgestellt – bitte zuerst die Bestätigung stornieren.' );
        $wpdb->delete( $wpdb->prefix . 'tb_donations', [ 'id' => absint( $id ) ] );
        return true;
    }

    // ── Bestätigungen ─────────────────────────────────────────────────

    public static function get_receipts( $year = 0 ) {
        global $wpdb;
        $sql = "SELECT r.*, d.organization, d.first_name, d.last_name FROM {$wpdb->prefix}tb_donation_receipts r
                LEFT JOIN {$wpdb->prefix}tb_donors d ON d.id = r.donor_id";
        if ( $year ) return $wpdb->get_results( $wpdb->prepare( $sql . " WHERE YEAR(r.issue_date) = %d ORDER BY r.id DESC", $year ) );
        return $wpdb->get_results( $sql . " ORDER BY r.id DESC" );
    }

    public static function get_receipt( $id ) {
        global $wpdb;
        return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}tb_donation_receipts WHERE id = %d", $id ) );
    }

    /** Offene (noch nicht bestätigte) Spenden, gruppiert nach Spender und Jahr. */
    public static function open_groups() {
        global $wpdb;
        return $wpdb->get_results(
            "(SELECT d.donor_id, YEAR(d.donation_date) AS yr, COUNT(*) AS cnt, SUM(d.amount) AS total, 0 AS waiver_donation_id, 'money' AS kind,
                    o.organization, o.first_name, o.last_name
              FROM {$wpdb->prefix}tb_donations d JOIN {$wpdb->prefix}tb_donors o ON o.id = d.donor_id
              WHERE d.receipt_id IS NULL AND d.is_waiver = 0 AND d.kind = 'money' GROUP BY d.donor_id, yr, o.organization, o.first_name, o.last_name)
             UNION ALL
             (SELECT d.donor_id, YEAR(d.donation_date) AS yr, 1 AS cnt, d.amount AS total, d.id AS waiver_donation_id, IF(d.is_waiver = 1, 'waiver', 'goods') AS kind,
                    o.organization, o.first_name, o.last_name
              FROM {$wpdb->prefix}tb_donations d JOIN {$wpdb->prefix}tb_donors o ON o.id = d.donor_id
              WHERE d.receipt_id IS NULL AND (d.is_waiver = 1 OR d.kind = 'goods'))
             ORDER BY yr DESC, last_name, organization" );
    }

    /** Zusatzangaben einer Sachzuwendungsbestätigung (Bezeichnung, Wert, optional Herkunft/Unterlagen). */
    private static function goods_snapshot( $row, $s ) {
        if ( $row->kind !== 'goods' ) return null;
        $lines = [];
        if ( $s['goods_extra'] === '1' ) {
            $map = [ 'business' => 'text_origin_business', 'private' => 'text_origin_private', 'unknown' => 'text_origin_unknown' ];
            if ( isset( $map[ $row->item_origin ] ) ) $lines[] = $s[ $map[ $row->item_origin ] ];
            if ( $row->item_docs ) $lines[] = $s['text_docs'];
        }
        return [ 'item' => $row->item_description, 'lines' => $lines ];
    }

    /** Baut den unveränderlichen Snapshot einer Bestätigung (auch für die Muster-Vorschau). */
    private static function build_snapshot( $donor, $rows, $s, $donation_id = 0 ) {
        $total   = round( array_sum( array_map( fn( $r ) => (float) $r->amount, $rows ) ), 2 );
        $variant = $s['bescheid_type'] === 'freistellung' ? 'freistellung' : 'bescheinigung';   // angekreuzte Bescheid-Variante
        $other   = $variant === 'freistellung' ? 'bescheinigung' : 'freistellung';
        $custom  = $s['text_bescheid'] !== '' ? $s['text_bescheid'] : self::default_bescheid_text( $variant );
        $checked = [ 'checked' => true,  'text' => self::fill( $custom, $s ) ];
        $blank   = [ 'checked' => false, 'text' => self::blank_bescheid_text( $other ) ];
        $zip_city = $s['receipt_zip_city'] !== '' ? $s['receipt_zip_city'] : $s['org_zip_city'];
        $ag = ( $donation_id && ! empty( $rows[0]->agreement_id ) ) ? self::get_agreement( (int) $rows[0]->agreement_id ) : null;

        return [
            'issuer' => [ 'name' => $s['receipt_name'] !== '' ? $s['receipt_name'] : $s['org_name'], 'zip_city' => $zip_city,
                          'street' => $s['org_street'],
                          'logo' => ( $s['receipt_logo'] === '1' && $s['logo_id'] ) ? (string) wp_get_attachment_image_url( (int) $s['logo_id'], 'medium' ) : '' ],
            'donor'  => [ 'name' => self::donor_label( $donor ) === $donor->organization ? $donor->organization : trim( $donor->first_name . ' ' . $donor->last_name ),
                          'street' => $donor->street, 'zip_city' => trim( $donor->zip . ' ' . $donor->city ) ],
            'donations' => array_map( fn( $r ) => [ 'date' => $r->donation_date, 'amount' => (float) $r->amount, 'method' => $r->payment_method, 'waiver' => (bool) $r->is_waiver, 'kind' => $r->kind, 'item' => $r->item_description ], $rows ),
            'goods' => self::goods_snapshot( $rows[0], $s ),
            'agreement' => $ag ? [ 'id' => (int) $ag->id, 'year' => (int) $ag->year, 'agreement_date' => $ag->agreement_date, 'board_date' => $ag->board_date, 'amount' => (float) $ag->amount ] : null,
            'total' => $total, 'words' => self::amount_in_words( $total ),
            'texts' => [
                'opt1' => $variant === 'freistellung' ? $checked : $blank,
                'opt2' => $variant === 'bescheinigung' ? $checked : $blank,
                'use' => self::fill( $s['text_use'], $s ), 'liability' => $s['text_liability'], 'validity' => $s['text_validity'],
            ],
            'place' => $s['place'] ?: trim( preg_replace( '/^\d+\s*/', '', $zip_city ) ),
        ];
    }

    /**
     * Muster-Vorschau (nichts wird gespeichert, keine Nummer vergeben, Wasserzeichen "MUSTER"):
     * kind = money | waiver | goods | collective. Zeigt die aktuellen Einstellungen mit Beispieldaten.
     */
    public static function preview_receipt( $kind ) {
        $s = self::settings();
        $donor = (object) [ 'organization' => '', 'first_name' => 'Max', 'last_name' => 'Mustermann', 'street' => 'Musterstraße 1', 'zip' => '12345', 'city' => 'Musterstadt' ];
        $mk = fn( $date, $amount, $extra = [] ) => (object) array_merge( [ 'id' => 0, 'donation_date' => $date, 'amount' => $amount, 'payment_method' => 'Überweisung',
            'is_waiver' => 0, 'kind' => 'money', 'item_description' => '', 'item_origin' => '', 'item_docs' => 0, 'agreement_id' => null ], $extra );
        $today = current_time( 'Y-m-d' );
        switch ( $kind ) {
            case 'goods':      $rows = [ $mk( $today, 700.0, [ 'kind' => 'goods', 'payment_method' => '', 'item_description' => 'Beispielgegenstand (z. B. Wärmepumpe)', 'item_origin' => 'private', 'item_docs' => 1 ] ) ]; break;
            case 'waiver':     $rows = [ $mk( $today, 960.0, [ 'is_waiver' => 1, 'payment_method' => '' ] ) ]; break;
            case 'collective': $rows = [ $mk( date( 'Y-m-d', strtotime( '-60 days', strtotime( $today ) ) ), 50.0 ), $mk( $today, 25.5, [ 'payment_method' => 'Bar' ] ) ]; break;
            default:           $rows = [ $mk( $today, 100.0 ) ];
        }
        return (object) [
            'receipt_number' => 'MUSTER', 'type' => count( $rows ) === 1 ? 'single' : 'collective', 'issue_date' => $today,
            'period_from' => $rows[0]->donation_date, 'period_to' => end( $rows )->donation_date, 'cancelled_at' => null, 'preview' => true,
            'missing' => self::missing_settings( $s ),
            'snapshot' => wp_json_encode( self::build_snapshot( $donor, $rows, $s, 0 ), JSON_UNESCAPED_UNICODE ),
        ];
    }

    public static function issue_receipt( $donor_id, $year, $donation_id = 0 ) {
        global $wpdb;
        $t = $wpdb->prefix;
        $s = self::settings();
        $missing = self::missing_settings( $s );
        if ( $missing ) return new WP_Error( 'settings', 'Bitte zuerst unter „Einstellungen“ ergänzen: ' . implode( ', ', $missing ) . '.' );

        $donor = self::get_donor( $donor_id );
        if ( ! $donor ) return new WP_Error( 'donor', 'Spender nicht gefunden.' );
        if ( trim( $donor->street ) === '' || trim( $donor->zip ) === '' || trim( $donor->city ) === '' ) {
            return new WP_Error( 'address', 'Beim Spender fehlt die vollständige Anschrift (Straße, PLZ, Ort) – sie ist Pflichtangabe der Bestätigung.' );
        }
        // Aufwandsspenden (Verzicht auf Ehrenamtspauschale) und Sachspenden werden immer einzeln bestätigt;
        // alle übrigen offenen Geldspenden eines Jahres zusammen (Einzel- oder Sammelbestätigung).
        if ( $donation_id ) {
            $rows = $wpdb->get_results( $wpdb->prepare(
                "SELECT * FROM {$t}tb_donations WHERE id = %d AND donor_id = %d AND receipt_id IS NULL AND (is_waiver = 1 OR kind = 'goods')", $donation_id, $donor_id ) );
        } else {
            $rows = $wpdb->get_results( $wpdb->prepare(
                "SELECT * FROM {$t}tb_donations WHERE donor_id = %d AND receipt_id IS NULL AND is_waiver = 0 AND kind = 'money' AND YEAR(donation_date) = %d ORDER BY donation_date, id", $donor_id, $year ) );
        }
        if ( ! $rows ) return new WP_Error( 'none', 'Keine offenen Spenden für diesen Spender und dieses Jahr.' );

        $type  = count( $rows ) === 1 ? 'single' : 'collective';
        $from  = $rows[0]->donation_date; $to = end( $rows )->donation_date;
        $snapshot = self::build_snapshot( $donor, $rows, $s, $donation_id );
        $total    = $snapshot['total'];

        $issue_year = (int) current_time( 'Y' );
        $seq = 1 + (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT MAX(CAST(SUBSTRING_INDEX(receipt_number, '-', -1) AS UNSIGNED)) FROM {$t}tb_donation_receipts WHERE receipt_number LIKE %s", $issue_year . '-%' ) );
        $number = sprintf( '%d-%04d', $issue_year, $seq );

        $wpdb->insert( $t . 'tb_donation_receipts', [
            'receipt_number' => $number, 'donor_id' => $donor_id, 'type' => $type, 'issue_date' => current_time( 'Y-m-d' ),
            'period_from' => $from, 'period_to' => $to, 'total_amount' => $total,
            'snapshot' => wp_json_encode( $snapshot, JSON_UNESCAPED_UNICODE ), 'created_by' => get_current_user_id() ?: null,
        ] );
        $rid = $wpdb->insert_id;
        $wpdb->query( "UPDATE {$t}tb_donations SET receipt_id = " . (int) $rid . " WHERE id IN (" . implode( ',', array_map( fn( $r ) => (int) $r->id, $rows ) ) . ")" );
        TB_Audit::log( 'create', 'receipt', $rid, 'Zuwendungsbestätigung ' . $number, [ 'Spender' => self::donor_label( $donor ), 'Betrag' => number_format_i18n( $total, 2 ) . ' €' ] );
        return $rid;
    }

    public static function cancel_receipt( $id ) {
        global $wpdb;
        $r = self::get_receipt( $id );
        if ( ! $r || $r->cancelled_at ) return false;
        $wpdb->update( $wpdb->prefix . 'tb_donation_receipts', [ 'cancelled_at' => current_time( 'mysql' ) ], [ 'id' => $r->id ] );
        $wpdb->update( $wpdb->prefix . 'tb_donations', [ 'receipt_id' => null ], [ 'receipt_id' => $r->id ] );
        TB_Audit::log( 'cancel', 'receipt', $r->id, 'Zuwendungsbestätigung ' . $r->receipt_number, [ 'Hinweis' => 'Storniert – Spenden wieder offen' ] );
        return true;
    }

    // ── Ehrenamtspauschale (§ 3 Nr. 26a EStG) ─────────────────────────

    public static function max_pauschale() {
        $v = (float) self::settings()['max_pauschale'];
        return $v > 0 ? $v : 960.0;
    }

    public static function get_agreements( $year = 0 ) {
        global $wpdb;
        $sql = "SELECT a.*, d.organization, d.first_name, d.last_name FROM {$wpdb->prefix}tb_honorary_agreements a
                LEFT JOIN {$wpdb->prefix}tb_donors d ON d.id = a.donor_id";
        if ( $year ) return $wpdb->get_results( $wpdb->prepare( $sql . ' WHERE a.year = %d ORDER BY a.id DESC', $year ) );
        return $wpdb->get_results( $sql . ' ORDER BY a.year DESC, a.id DESC' );
    }

    public static function get_agreement( $id ) {
        global $wpdb;
        return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}tb_honorary_agreements WHERE id = %d", $id ) );
    }

    private static function valid_date( $d ) { return (bool) preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $d ); }

    public static function save_agreement( $data ) {
        global $wpdb;
        $id     = absint( $data['id'] ?? 0 );
        $donor  = absint( $data['donor_id'] ?? 0 );
        $year   = absint( $data['year'] ?? 0 );
        $amount = self::parse_amount( $data['amount'] ?? '' );
        $activity = sanitize_text_field( $data['activity'] ?? '' );
        $max    = self::max_pauschale();

        if ( ! $donor || ! self::get_donor( $donor ) ) return new WP_Error( 'donor', 'Bitte eine Person wählen.' );
        if ( $year < 2000 || $year > 2100 )            return new WP_Error( 'year', 'Bitte ein gültiges Kalenderjahr angeben.' );
        if ( $activity === '' )                        return new WP_Error( 'activity', 'Bitte die ehrenamtliche Tätigkeit angeben.' );
        if ( $amount <= 0 )                            return new WP_Error( 'amount', 'Bitte einen Betrag größer 0 angeben.' );
        if ( $amount > $max )                          return new WP_Error( 'max', sprintf( 'Die Pauschale darf höchstens %s € pro Jahr betragen.', number_format_i18n( $max, 2 ) ) );

        $others = (float) $wpdb->get_var( $wpdb->prepare(
            "SELECT COALESCE(SUM(amount),0) FROM {$wpdb->prefix}tb_honorary_agreements WHERE donor_id = %d AND year = %d AND id <> %d", $donor, $year, $id ) );
        if ( $others + $amount > $max ) return new WP_Error( 'max_sum', sprintf( 'Zusammen mit bestehenden Vereinbarungen dieser Person für %d (%s €) würde die Höchstgrenze von %s € überschritten.', $year, number_format_i18n( $others, 2 ), number_format_i18n( $max, 2 ) ) );

        $old = $id ? self::get_agreement( $id ) : null;
        if ( $old && $old->waiver_date ) {
            if ( $donor !== (int) $old->donor_id || $year !== (int) $old->year ) return new WP_Error( 'locked', 'Person und Jahr lassen sich nach erklärtem Verzicht nicht mehr ändern.' );
            if ( $amount < (float) $old->waiver_amount ) return new WP_Error( 'below', 'Der Betrag darf nicht unter den bereits verzichteten Betrag sinken.' );
        }
        $date = fn( $k ) => self::valid_date( $data[ $k ] ?? '' ) ? $data[ $k ] : null;
        $row = [ 'donor_id' => $donor, 'year' => $year, 'activity' => $activity, 'amount' => $amount,
                 'agreement_date' => $date( 'agreement_date' ), 'work_start' => $date( 'work_start' ), 'board_date' => $date( 'board_date' ),
                 'notes' => sanitize_textarea_field( $data['notes'] ?? '' ) ];
        if ( $id ) { $wpdb->update( $wpdb->prefix . 'tb_honorary_agreements', $row, [ 'id' => $id ] ); $new_id = $id; }
        else       { $wpdb->insert( $wpdb->prefix . 'tb_honorary_agreements', $row ); $new_id = $wpdb->insert_id; }
        TB_Audit::log( $id ? 'update' : 'create', 'agreement', $new_id, self::donor_label( self::get_donor( $donor ) ) . ' ' . $year,
            [ 'Tätigkeit' => $activity, 'Betrag' => number_format_i18n( $amount, 2 ) . ' €', 'Vereinbarung vom' => $row['agreement_date'] ?: '—' ] );
        return $new_id;
    }

    public static function delete_agreement( $id ) {
        global $wpdb;
        $a = self::get_agreement( $id );
        if ( ! $a ) return true;
        if ( $a->waiver_date ) return new WP_Error( 'waiver', 'Es wurde bereits ein Verzicht erfasst – bitte diesen zuerst zurücknehmen.' );
        $wpdb->delete( $wpdb->prefix . 'tb_honorary_agreements', [ 'id' => $a->id ] );
        TB_Audit::log( 'delete', 'agreement', $a->id, self::donor_label( self::get_donor( $a->donor_id ) ) . ' ' . $a->year );
        return true;
    }

    /**
     * Verzicht auf die vereinbarte Pauschale erfassen: erzeugt die Aufwandsspende.
     * Voraussetzungen (aus eurem Formular): Satzung erlaubt Aufwandsentschädigung,
     * Vereinbarung wurde VORAB geschlossen (Rückwirkungsverbot), Verein war zahlungsfähig.
     */
    public static function record_waiver( $id, $date, $amount_raw, $liquid_ok ) {
        global $wpdb;
        $a = self::get_agreement( $id );
        if ( ! $a )                 return new WP_Error( 'nf', 'Vereinbarung nicht gefunden.' );
        if ( $a->waiver_date )      return new WP_Error( 'dup', 'Für diese Vereinbarung wurde bereits ein Verzicht erfasst.' );
        if ( self::settings()['statute_ok'] !== '1' ) return new WP_Error( 'statute', 'Bitte zuerst unter „Einstellungen“ bestätigen, dass die Satzung Aufwandsentschädigungen zulässt.' );
        if ( ! $a->agreement_date ) return new WP_Error( 'prior', 'Es ist kein Datum der Vorab-Vereinbarung erfasst. Ohne wirksame Vereinbarung vor Beginn der Tätigkeit ist ein Verzicht steuerlich nicht anerkannt.' );
        if ( ! self::valid_date( $date ) ) return new WP_Error( 'date', 'Bitte ein gültiges Datum des Verzichts angeben.' );
        if ( $date < $a->agreement_date )  return new WP_Error( 'order', 'Der Verzicht kann nicht vor der Vereinbarung erklärt werden.' );
        $amount = self::parse_amount( $amount_raw );
        if ( $amount <= 0 )                         return new WP_Error( 'amount', 'Bitte den Verzichtsbetrag angeben.' );
        if ( $amount > (float) $a->amount )         return new WP_Error( 'over', 'Der Verzichtsbetrag darf die vereinbarte Pauschale nicht übersteigen.' );
        if ( ! $liquid_ok )                         return new WP_Error( 'liquid', 'Bitte bestätigen, dass der Verein den Betrag zum Fälligkeitszeitpunkt hätte auszahlen können.' );

        $wpdb->insert( $wpdb->prefix . 'tb_donations', [
            'donor_id' => $a->donor_id, 'donation_date' => $date, 'amount' => $amount,
            'payment_method' => 'Verzicht auf Ehrenamtspauschale', 'purpose' => $a->activity,
            'is_waiver' => 1, 'agreement_id' => $a->id, 'created_by' => get_current_user_id() ?: null,
        ] );
        $did = $wpdb->insert_id;
        $wpdb->update( $wpdb->prefix . 'tb_honorary_agreements', [ 'waiver_date' => $date, 'waiver_amount' => $amount, 'donation_id' => $did ], [ 'id' => $a->id ] );
        TB_Audit::log( 'create', 'agreement', $a->id, self::donor_label( self::get_donor( $a->donor_id ) ) . ' ' . $a->year,
            [ 'Verzicht erklärt' => $date, 'Verzichtsbetrag' => number_format_i18n( $amount, 2 ) . ' €', 'Hinweis' => 'Aufwandsspende erfasst' ] );
        return $did;
    }

    public static function withdraw_waiver( $id ) {
        global $wpdb;
        $a = self::get_agreement( $id );
        if ( ! $a || ! $a->waiver_date ) return true;
        $don = $a->donation_id ? $wpdb->get_row( $wpdb->prepare( "SELECT receipt_id FROM {$wpdb->prefix}tb_donations WHERE id = %d", $a->donation_id ) ) : null;
        if ( $don && $don->receipt_id ) return new WP_Error( 'receipt', 'Für den Verzicht wurde bereits eine Zuwendungsbestätigung ausgestellt – bitte diese zuerst stornieren.' );
        if ( $a->donation_id ) $wpdb->delete( $wpdb->prefix . 'tb_donations', [ 'id' => $a->donation_id ] );
        $wpdb->update( $wpdb->prefix . 'tb_honorary_agreements', [ 'waiver_date' => null, 'waiver_amount' => null, 'donation_id' => null ], [ 'id' => $a->id ] );
        TB_Audit::log( 'update', 'agreement', $a->id, self::donor_label( self::get_donor( $a->donor_id ) ) . ' ' . $a->year, [ 'Hinweis' => 'Verzicht zurückgenommen' ] );
        return true;
    }

    /** Blanko-Vorlage der Vereinbarung / Verzichtserklärung (alle Angaben als Linien) zur Überprüfung oder zum Verteilen. */
    public static function preview_agreement() {
        return (object) [ 'id' => 0, 'donor_id' => 0, 'year' => '', 'activity' => '', 'amount' => 0, 'agreement_date' => null,
                          'waiver_date' => null, 'waiver_amount' => null, 'preview' => true ];
    }

    /** Druckversion: 'agreement' (Teil 1: Vereinbarung) oder 'waiver' (Teil 2: Verzichtserklärung). */
    public static function render_agreement_html( $a, $part = 'agreement' ) {
        $s     = self::settings();
        $donor = self::get_donor( $a->donor_id );
        $e     = fn( $v ) => esc_html( (string) $v );
        $fill  = fn( $v, $w = 24 ) => $v !== '' && $v !== null ? '<span class="v">' . esc_html( (string) $v ) . '</span>' : '<span class="blank" style="min-width:' . $w . 'ex">&nbsp;</span>';
        $name  = $donor ? ( $donor->organization ?: trim( $donor->first_name . ' ' . $donor->last_name ) ) : '';
        $addr  = $donor ? trim( $donor->street . ', ' . $donor->zip . ' ' . $donor->city, ', ' ) : '';
        $place = $s['place'] ?: trim( preg_replace( '/^\d+\s*/', '', $s['org_zip_city'] ) );
        $club  = trim( $s['org_name'] . ', ' . $s['org_street'] . ', ' . $s['org_zip_city'], ', ' );
        $web   = $s['org_web'] ?: '';
        $contact = trim( ( $web ? 'Web: ' . $web : '' ) . ( $web && $s['org_email'] ? ' · ' : '' ) . ( $s['org_email'] ? 'Mail: ' . $s['org_email'] : '' ) );
        $max   = number_format_i18n( self::max_pauschale(), 2 );
        $amt   = $part === 'waiver' ? ( $a->waiver_amount !== null ? (float) $a->waiver_amount : null ) : (float) $a->amount;
        $amt_s = $amt ? number_format_i18n( $amt, 2 ) : '';
        $words = $amt ? self::amount_in_words( $amt ) : '';
        $date  = $part === 'waiver' ? $a->waiver_date : $a->agreement_date;
        $date_s = $date ? date_i18n( 'd.m.Y', strtotime( $date ) ) : '';

        $h  = '<!DOCTYPE html><html lang="de"><head><meta charset="utf-8"><title>' . ( $part === 'waiver' ? 'Verzichtserklärung' : 'Vereinbarung Ehrenamtspauschale' ) . '</title><style>'
            . '@page{size:A4;margin:16mm 18mm}body{font-family:"Times New Roman",serif;font-size:11pt;color:#111;max-width:174mm;margin:0 auto;padding:8mm 0}'
            . '.lh{border-bottom:2px solid #b01c2e;padding-bottom:8px;margin-bottom:22px;display:flex;gap:16px;align-items:center}.lh img{max-height:22mm;max-width:46mm}.lh b{font-size:15pt}.lh .t div{color:#555;font-size:10pt}'
            . 'h1{font-size:15pt;text-align:center;margin:6px 0 2px}.sub{text-align:center;font-weight:bold;margin:0}.it{text-align:center;font-style:italic;color:#555;margin:2px 0 14px}'
            . '.box{border:1px solid #999;background:#f6f6f6;padding:10px 12px;margin:10px 0}h2{color:#b01c2e;font-size:12.5pt;border-bottom:1px solid #b01c2e;padding-bottom:3px;margin:20px 0 10px}'
            . '.v{font-weight:bold;border-bottom:1px solid #111;padding:0 4px}.blank{display:inline-block;border-bottom:1px solid #111}.sig{display:flex;gap:30px;margin-top:46px}'
            . '.sig div{flex:1;border-top:1px solid #777;padding-top:3px;font-size:9.5pt;color:#444}.noprint{background:#fffbe6;border:1px solid #e6d38a;padding:8px 12px;margin-bottom:14px;font:10pt Arial}'
            . '@media print{.noprint{display:none}}</style></head><body>';
        $h .= '<div class="noprint">Zum Speichern als PDF: <strong>Drucken (Strg+P) → „Als PDF speichern“</strong>. <button onclick="window.print()">Drucken</button></div>';
        $logo = $s['logo_id'] ? wp_get_attachment_image_url( (int) $s['logo_id'], 'medium' ) : '';
        $h .= '<div class="lh">' . ( $logo ? '<img src="' . esc_url( $logo ) . '" alt="">' : '' )
            . '<div class="t"><b>' . $e( $s['org_name'] ) . '</b><div>' . $e( trim( $s['org_street'] . ' · ' . $s['org_zip_city'], ' ·' ) ) . '</div>' . ( $contact ? '<div>' . $e( $contact ) . '</div>' : '' ) . '</div></div>';

        if ( $part === 'agreement' ) {
            $h .= '<h1>Vereinbarung über eine Ehrenamtspauschale</h1><p class="sub">(§ 3 Nr. 26a EStG)</p><p class="it">Rechtssichere Vorab-Vereinbarung</p>';
            $h .= '<div class="box"><b>Vertragsparteien:</b><p><b>1. Verein:</b> ' . $e( $club ) . ' (nachfolgend „Verein“ genannt)</p>'
                . '<p><b>2. Beauftragte/r:</b> Herr / Frau ' . $fill( $name, 42 ) . '</p><p><b>Anschrift:</b> ' . $fill( $addr, 52 ) . '</p>'
                . '<p style="font-style:italic;color:#555;margin-bottom:0">(nachfolgend „Beauftragte/r“ genannt)</p></div>';
            $h .= '<h2>1. Vereinbarung über die Ehrenamtspauschale</h2>';
            $h .= '<p><b>1. Beauftragung &amp; Tätigkeit:</b> Der Verein beauftragt die/den Beauftragte/n mit der nebenberuflichen Ausübung folgender ehrenamtlicher Tätigkeit:</p>';
            $h .= '<p>' . $fill( $a->activity, 70 ) . '</p><p>(z. B. Technischer Betreuer / Platzwart / Anlageninstandhaltung) für das Kalenderjahr ' . $fill( $a->year, 8 ) . '.</p>';
            $h .= '<p><b>2. Höhe der Pauschale:</b> Für die Ausübung dieser Tätigkeit wird für das Kalenderjahr ' . $fill( $a->year, 8 ) . ' eine Pauschale gemäß § 3 Nr. 26a EStG in Höhe von ' . $fill( $amt_s, 12 ) . ' € (in Worten: ' . $fill( $words, 34 ) . ', max. ' . $e( $max ) . ' €) vereinbart. Der Anspruch auf die Pauschale entsteht mit der vertragsgemäßen Erbringung der vereinbarten Leistungen.</p>';
            $h .= '<p><b>3. Erklärung zur Inanspruchnahme:</b> Die/Der Beauftragte erklärt ausdrücklich, dass sie/er die Ehrenamtspauschale nach § 3 Nr. 26a EStG im laufenden Kalenderjahr bei keinem anderen Verein oder Verband bis zum gesetzlichen Höchstbetrag in Anspruch genommen hat bzw. nehmen wird.</p>';
            $h .= '<p style="margin-top:22px">Ort, Datum: ' . $fill( $place, 24 ) . ', den ' . $fill( $date_s, 14 ) . '</p>';
            $h .= '<div class="sig"><div>Unterschrift Vorstand (gemäß Vertretung)</div><div>Unterschrift Beauftragte/r</div></div>';
        } else {
            $h .= '<h2>2. Verzichtserklärung (Aufwendungsspende)</h2><p style="font-style:italic;color:#555">(Vom/von der Beauftragten nach Erbringung bzw. Fälligkeit des Anspruchs auszufüllen)</p>';
            $h .= '<p>Ich verzichte hiermit unwiderruflich auf die Auszahlung des mir für meine ehrenamtliche Tätigkeit zustehenden Anspruchs auf die Ehrenamtspauschale in Höhe von ' . $fill( $amt_s, 12 ) . ' € (in Worten: ' . $fill( $words, 34 ) . ').</p>';
            $h .= '<p>Den verzichteten Betrag wende ich dem <b>' . $e( $s['org_name'] ) . '</b> als Spende zur Förderung der steuerbegünstigten Vereinszwecke zu. Ich bitte um die Ausstellung einer entsprechenden Zuwendungsbestätigung (Spendenbescheinigung über eine Aufwendungsspende gemäß § 10b EStG).</p>';
            $h .= '<p>Ich bestätige ausdrücklich, dass dieser Verzicht freiwillig erfolgt, der Anspruch ernsthaft eingeräumt war und seitens des Vereins keine Gegenleistung dafür gewährt wird.</p>';
            $h .= '<p style="margin-top:22px">Ort, Datum: ' . $fill( $place, 24 ) . ', den ' . $fill( $date_s, 14 ) . '</p>';
            $h .= '<div class="sig"><div>Unterschrift Beauftragte/r (Spender/in)</div></div>';
            if ( $name ) $h .= '<p style="color:#555;font-size:10pt;margin-top:24px">Beauftragte/r: ' . $e( $name ) . ' · Vereinbarung für das Kalenderjahr ' . (int) $a->year . '</p>';
        }
        return $h . '</body></html>';
    }

    // ── Betrag in Worten ──────────────────────────────────────────────

    private static function below_thousand( $n ) {
        $ones = [ '', 'ein', 'zwei', 'drei', 'vier', 'fünf', 'sechs', 'sieben', 'acht', 'neun', 'zehn', 'elf', 'zwölf', 'dreizehn', 'vierzehn', 'fünfzehn', 'sechzehn', 'siebzehn', 'achtzehn', 'neunzehn' ];
        $tens = [ '', '', 'zwanzig', 'dreißig', 'vierzig', 'fünfzig', 'sechzig', 'siebzig', 'achtzig', 'neunzig' ];
        $out = '';
        if ( $n >= 100 ) { $out .= $ones[ intdiv( $n, 100 ) ] . 'hundert'; $n %= 100; }
        if ( $n >= 20 )  { $u = $n % 10; $out .= ( $u ? $ones[ $u ] . 'und' : '' ) . $tens[ intdiv( $n, 10 ) ]; }
        elseif ( $n > 0 ) { $out .= $ones[ $n ]; }
        return $out;
    }

    public static function int_to_german( $n ) {
        $n = (int) $n;
        if ( $n === 0 ) return 'null';
        $out = '';
        if ( $n >= 1000000 ) {
            $m = intdiv( $n, 1000000 );
            $out .= ( $m === 1 ? 'eine Million ' : self::below_thousand( $m ) . ' Millionen ' );
            $n %= 1000000;
        }
        if ( $n >= 1000 ) { $out .= self::below_thousand( intdiv( $n, 1000 ) ) . 'tausend'; $n %= 1000; }
        if ( $n > 0 )     { $out .= self::below_thousand( $n ); }
        return trim( $out );
    }

    public static function amount_in_words( $amount ) {
        $euros = (int) floor( $amount + 0.00001 );
        $cents = (int) round( ( $amount - $euros ) * 100 );
        $w = self::int_to_german( $euros ) . ' Euro';
        if ( $cents > 0 ) $w .= ' und ' . self::int_to_german( $cents ) . ' Cent';
        return ucfirst( $w ); // Zahlwörter beginnen immer mit einem ASCII-Buchstaben
    }

    // ── Darstellung der Bestätigung (A4, druckbar) ────────────────────
    // Aufbau und Wortlaut folgen den bisherigen Bescheinigungen des Vereins
    // (Wiedererkennungswert): Aussteller-Kasten, Titel, Zuwendender-Kasten,
    // Betrags-/Datumskasten, Verzichts-Zeile mit Ankreuzfeldern, beide
    // Bescheid-Varianten mit Ankreuzfeld, Verwendungskasten, Ort/Datum/Unterschrift,
    // Hinweis. Stempel und Unterschrift bleiben freier Platz für die Handunterschrift.

    private static function opt_html( $opt ) {
        $text = esc_html( (string) ( $opt['text'] ?? '' ) );
        $text = str_replace( '@@@', '<span class="dots">&nbsp;</span>', $text );
        return '<p class="opt"><span class="cb">' . ( ! empty( $opt['checked'] ) ? 'X' : '' ) . '</span><span>' . $text . '</span></p>';
    }

    public static function render_receipt_html( $receipt ) {
        $s   = json_decode( $receipt->snapshot, true );
        $e   = fn( $v ) => esc_html( (string) $v );
        $eur = fn( $v ) => '€ ' . number_format_i18n( (float) $v, 2 );
        $fd  = fn( $d ) => date_i18n( 'j. F Y', strtotime( $d ) );
        $fs  = fn( $d ) => date_i18n( 'd.m.Y', strtotime( $d ) );
        $single = $receipt->type === 'single';
        $cb  = fn( $on ) => '<span class="cb">' . ( $on ? 'X' : '' ) . '</span>';

        $h  = '<!DOCTYPE html><html lang="de"><head><meta charset="utf-8"><title>Zuwendungsbestätigung ' . $e( $receipt->receipt_number ) . '</title><style>'
            . '@page{size:A4;margin:14mm 16mm}body{font-family:Arial,Helvetica,sans-serif;font-size:10.5pt;color:#000;max-width:178mm;margin:0 auto;padding:8mm 0;position:relative}'
            . '.box{border:1px solid #444;padding:7px 10px}.issuer{min-height:26mm;display:flex;gap:16px;align-items:center}.issuer img{max-height:22mm;max-width:46mm}.issuer .t b{display:block;margin-bottom:3px}'
            . 'h1{font-size:13pt;margin:20px 0 0}.lead{font-size:11pt;margin:2px 0 14px}.lab{font-size:9pt}.donor{min-height:25mm}.donor b{display:block}'
            . 'table.grid{border-collapse:collapse;width:100%;margin:16px 0 10px;border:1px solid #444}table.grid td{border-right:1px solid #444;padding:5px 10px;vertical-align:top;width:33%}table.grid td:last-child{border-right:0}'
            . '.val{font-weight:bold;font-size:11pt;display:block;margin-top:3px}.cb{display:inline-block;box-sizing:border-box;width:3.4mm;height:3.4mm;border:1px solid #000;text-align:center;line-height:3.1mm;font-size:8.5pt;font-weight:bold;vertical-align:middle;margin:0 6px 0 2px;flex:none}'
            . '.opt{display:flex;align-items:flex-start;margin:7px 0}.opt .cb{margin-top:2px}.dots{display:inline-block;min-width:34mm;border-bottom:1px dotted #000}'
            . '.use{margin:12px 0 4px}.sign{display:flex;gap:20px;margin-top:6px;align-items:flex-end;min-height:30mm}.sign .l{flex:1}.sign .r{flex:1;min-height:24mm}'
            . '.rule{border-top:1px solid #444;margin-top:2px;padding-top:2px;font-size:9.5pt}.note{font-size:8.5pt;margin-top:12px}.note p{margin:0 0 7px}'
            . '.noprint{background:#fffbe6;border:1px solid #e6d38a;padding:8px 12px;margin-bottom:14px;font-size:10pt}'
            . 'table.an{border-collapse:collapse;width:100%}table.an th,table.an td{border:1px solid #444;padding:4px 8px;text-align:left;font-size:10pt}'
            . '.wm{position:fixed;top:40%;left:10%;font-size:90pt;color:rgba(200,0,0,.18);transform:rotate(-25deg);pointer-events:none}'
            . '@media print{.noprint{display:none}}</style></head><body>';
        $h .= '<div class="noprint">Zum Speichern als PDF: <strong>Drucken (Strg+P) → „Als PDF speichern“</strong>. Stempel und Unterschrift ergänzen Sie nach dem Ausdruck. <button onclick="window.print()">Drucken</button>'
            . ( ! empty( $receipt->missing ) ? '<br><strong style="color:#b32d2e">⚠ Für echte Bestätigungen noch nicht eingetragen (daher Lücken in dieser Vorschau):</strong> ' . $e( implode( ', ', $receipt->missing ) ) . '.' : '' )
            . '</div>';
        if ( $receipt->cancelled_at ) $h .= '<div class="wm">STORNIERT</div>';
        if ( ! empty( $receipt->preview ) ) $h .= '<div class="wm" style="color:rgba(90,90,90,.16)">MUSTER</div>';

        // Aussteller-Kasten
        $h .= '<div class="box issuer">' . ( ! empty( $s['issuer']['logo'] ) ? '<img src="' . esc_url( $s['issuer']['logo'] ) . '" alt="">' : '' )
            . '<div class="t"><b>' . $e( $s['issuer']['name'] ) . '</b>'
            . ( ! empty( $s['issuer']['street'] ) ? '<b>' . $e( $s['issuer']['street'] ) . '</b>' : '' )
            . '<b>' . $e( $s['issuer']['zip_city'] ) . '</b></div></div>';

        // Titel
        $goods = $single && ! empty( $s['goods'] );
        $h .= '<h1>' . ( $goods ? 'Bestätigung über Sachzuwendungen' : ( $single ? 'Bestätigung über Geldzuwendungen' : 'Sammelbestätigung über Geldzuwendungen' ) ) . '</h1>';
        $h .= '<p class="lead">im Sinne des § 10b des Einkommensteuergesetzes an eine der in § 5 Abs. 1 Nr. 9 des Körperschaftsteuergesetzes bezeichneten Körperschaften, Personenvereinigungen oder Vermögensmassen</p>';

        // Zuwendender
        $h .= '<div class="box donor"><span class="lab">Name und Anschrift des Zuwendenden:</span><b>' . $e( $s['donor']['name'] ) . '</b><b>' . $e( $s['donor']['street'] ) . '</b><b style="margin-top:8px">' . $e( $s['donor']['zip_city'] ) . '</b></div>';

        // Betrag / in Buchstaben / Tag bzw. Zeitraum
        $h .= '<table class="grid"><tr>'
            . '<td><span class="lab">' . ( $single ? 'Betrag der Zuwendung - in Ziffern -' : 'Gesamtbetrag der Zuwendung - in Ziffern -' ) . '</span><span class="val">' . $e( $eur( $s['total'] ) ) . '</span></td>'
            . '<td><span class="lab">- in Buchstaben -</span><span class="val">' . $e( $s['words'] ) . '</span></td>'
            . '<td><span class="lab">' . ( $single ? 'Tag der Zuwendung:' : 'Zeitraum der Sammelbestätigung:' ) . '</span><span class="val">'
            . ( $single ? $e( $fd( $s['donations'][0]['date'] ) ) : $e( $fs( $receipt->period_from ) . ' – ' . $fs( $receipt->period_to ) ) ) . '</span></td>'
            . '</tr></table>';

        // Verzicht auf Erstattung von Aufwendungen
        if ( $goods ) {
            $h .= '<p><b>Genaue Bezeichnung der Sachzuwendung: ' . $e( $s['goods']['item'] ) . ' &nbsp; Wert: ' . $e( number_format_i18n( (float) $s['total'], 2 ) ) . ' Euro</b></p>';
        } elseif ( $single ) {
            $waiver = ! empty( $s['donations'][0]['waiver'] );
            $h .= '<p>Es handelt sich um den Verzicht auf Erstattung von Aufwendungen &nbsp; Ja ' . $cb( $waiver ) . ' &nbsp; Nein ' . $cb( ! $waiver ) . '</p>';
        } else {
            $h .= '<p>Es handelt sich um den Verzicht auf Erstattung von Aufwendungen: siehe Anlage</p>';
        }

        // Bescheid-Varianten (mit Ankreuzfeld) – Altbestände ohne opt1/opt2 weiterhin darstellbar
        $t = $s['texts'];
        if ( isset( $t['opt1'] ) ) {
            $h .= self::opt_html( $t['opt1'] ) . self::opt_html( $t['opt2'] );
        } else {
            $h .= self::opt_html( [ 'checked' => true, 'text' => $t['bescheid'] ?? '' ] );
        }

        // Sachzuwendung: Herkunft / Wertermittlung (optional, siehe Einstellungen)
        if ( $goods ) foreach ( (array) ( $s['goods']['lines'] ?? [] ) as $line ) $h .= self::opt_html( [ 'checked' => true, 'text' => $line ] );

        // Verwendungsbestätigung
        $h .= '<div class="box use">' . $e( $t['use'] ) . '</div>';

        // Ort, Datum, Unterschrift
        $h .= '<div class="sign"><div class="l"><div style="font-size:11pt">' . ( $s['place'] !== '' ? $e( $s['place'] ) . ', ' : '' ) . $e( $fd( $receipt->issue_date ) ) . '</div></div><div class="r"></div></div>';
        $h .= '<div class="rule">(Ort, Datum und Unterschrift des Zuwendungsempfängers)</div>';

        // Hinweis
        $h .= '<div class="note"><b>Hinweis:</b><p>' . $e( $t['liability'] ) . '</p>'
            . ( ! empty( $t['validity'] ) ? '<p>' . $e( $t['validity'] ) . '</p>' : '' ) . '</div>';
        $h .= '<p class="note" style="color:#555">Bestätigung Nr. ' . $e( $receipt->receipt_number ) . '</p>';

        if ( ! $single ) {
            $h .= '<div style="page-break-before:always"></div><h1>Anlage zur Sammelbestätigung Nr. ' . $e( $receipt->receipt_number ) . '</h1>';
            $h .= '<p class="lead">' . $e( $s['donor']['name'] ) . ', ' . $e( $s['donor']['street'] ) . ', ' . $e( $s['donor']['zip_city'] ) . '</p>';
            $h .= '<table class="an"><tr><th>Datum der Zuwendung</th><th>Art der Zuwendung</th><th>Verzicht auf Erstattung von Aufwendungen</th><th>Betrag</th></tr>';
            foreach ( $s['donations'] as $d ) {
                $h .= '<tr><td>' . $e( $fs( $d['date'] ) ) . '</td><td>Geldzuwendung' . ( $d['method'] ? ' (' . $e( $d['method'] ) . ')' : '' ) . '</td><td>' . ( ! empty( $d['waiver'] ) ? 'Ja' : 'Nein' ) . '</td><td>' . $e( $eur( $d['amount'] ) ) . '</td></tr>';
            }
            $h .= '<tr><th colspan="3">Gesamtsumme</th><th>' . $e( $eur( $s['total'] ) ) . '</th></tr></table>';
        }
        return $h . '</body></html>';
    }
}
