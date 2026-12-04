<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * BSB-Bestandserhebung (Mitgliedermeldung an den Badischen Sportbund Nord) – optionales Modul „bsb“.
 *
 * - Stichtag ist der 01.01.; gemeldet wird der Stand an diesem Tag (spätere Änderungen werden nicht nachgemeldet).
 * - Ausgabe: Excel-Datei im Aufbau der BSB-Vorlage (Blatt „Mitgliederliste“, Spalten Name, Vorname, Geschlecht,
 *   Geburtsdatum, Abteilungen). Geschlecht M/W/D/O, Abteilung = BSB-Sportartencode (Tennis = 83).
 * - Mehrspartenvereine: je Mitglied mehrere Abteilungen (Spalte tb_members.departments, kommagetrennte Codes);
 *   das Mitglied steht dann je Abteilung einmal in der Datei. Ohne Zuordnung gilt die Standard-Abteilung.
 * - Abschalten löscht nichts; das Modul ist standardmäßig aus.
 */
class TB_BSB {

    const SHEET = 'Mitgliederliste';

    public static function init() {
        add_action( 'admin_post_tb_bsb_save',   [ __CLASS__, 'save_settings' ] );
        add_action( 'admin_post_tb_bsb_export', [ __CLASS__, 'export' ] );
        add_action( 'admin_post_tb_bsb_done',   [ __CLASS__, 'mark_done' ] );
    }

    public static function active() { return class_exists( 'TB_Modules' ) && TB_Modules::enabled( 'bsb' ); }

    // ── Einstellungen ─────────────────────────────────────────────────

    /** Alle BSB-Sportartencodes [ code => Name ]. */
    public static function all_depts() { static $d = null; if ( $d === null ) $d = include TB_PLUGIN_DIR . 'includes/bsb-departments.php'; return $d; }

    /** Vom Verein gemeldete Abteilungen (Codes). Standard: Tennis (83). */
    public static function depts() {
        $all = self::all_depts(); $out = [];
        foreach ( explode( ',', (string) TB_Database::get_setting( 'bsb_departments', '83' ) ) as $c ) { $c = (int) trim( $c ); if ( $c && isset( $all[ $c ] ) ) $out[ $c ] = $c; }
        return $out ? array_values( $out ) : [ 83 ];
    }
    public static function default_dept() { $d = self::depts(); $c = (int) TB_Database::get_setting( 'bsb_default_dept', 83 ); return in_array( $c, $d, true ) ? $c : $d[0]; }
    /** Mehrere Abteilungen? Dann erscheint das Feld im Mitgliedsformular. */
    public static function multi() { return self::active() && count( self::depts() ) > 1; }

    public static function save_settings() {
        check_admin_referer( 'tb_bsb' );
        if ( ! current_user_can( 'administrator' ) ) wp_die( 'Keine Berechtigung' );
        $all = self::all_depts(); $sel = [];
        foreach ( (array) ( $_POST['bsb_departments'] ?? [] ) as $c ) { $c = absint( $c ); if ( isset( $all[ $c ] ) ) $sel[ $c ] = $c; }
        if ( ! $sel ) $sel = [ 83 => 83 ];
        $def = absint( $_POST['bsb_default_dept'] ?? 83 ); if ( ! isset( $sel[ $def ] ) ) $def = reset( $sel );
        TB_Database::update_setting( 'bsb_departments', implode( ',', $sel ) );
        TB_Database::update_setting( 'bsb_default_dept', (string) $def );
        if ( class_exists( 'TB_Audit' ) ) TB_Audit::log( 'update', 'settings', 0, 'BSB-Bestandserhebung', [ 'Abteilungen' => implode( ', ', array_map( fn( $c ) => $all[ $c ] . ' (' . $c . ')', $sel ) ) ] );
        wp_safe_redirect( admin_url( 'admin.php?page=tennis-bsb&updated=1' ) ); exit;
    }

    // ── Stichtag und Meldejahr ────────────────────────────────────────

    /** Nächste Meldung: ab Februar die des Folgejahres, im Januar noch die laufende. */
    public static function default_year() { $y = (int) current_time( 'Y' ); return (int) current_time( 'n' ) >= 2 ? $y + 1 : $y; }
    public static function stichtag( $year ) { return sprintf( '%04d-01-01', (int) $year ); }

    // ── Auswertung ────────────────────────────────────────────────────

    /** Abteilungscodes eines Mitglieds (nur noch gemeldete Abteilungen; ohne Zuordnung die Standard-Abteilung). */
    public static function member_depts( $m ) {
        $sel = self::depts(); $out = [];
        foreach ( explode( ',', (string) ( $m->departments ?? '' ) ) as $c ) { $c = (int) trim( $c ); if ( $c && in_array( $c, $sel, true ) ) $out[ $c ] = $c; }
        return $out ? array_values( $out ) : [ self::default_dept() ];
    }

    public static function gender_code( $g ) { return [ 'm' => 'M', 'f' => 'W', 'd' => 'D' ][ (string) $g ] ?? 'O'; }

    /** Alle Mitglieder am Stichtag plus Auffälligkeiten. */
    public static function collect( $year ) {
        global $wpdb; $t = $wpdb->prefix . 'tb_members'; $d = self::stichtag( $year );
        $rows = $wpdb->get_results( "SELECT * FROM {$t} WHERE anonymized_at IS NULL AND status IN ('active','inactive')" );
        $in = []; $unclear = [];
        foreach ( $rows as $m ) {
            if ( $m->entry_date && $m->entry_date > $d ) continue;                       // tritt erst nach dem Stichtag ein
            if ( $m->exit_date && $m->exit_date < $d ) continue;                         // war am Stichtag schon ausgetreten
            if ( $m->status === 'inactive' && ! $m->exit_date ) { $unclear[] = $m; continue; }   // ausgetreten, aber ohne Datum
            $in[] = $m;
        }
        return [ 'in' => $in, 'unclear' => $unclear ];
    }

    private static function dname( $m ) { return trim( $m->last_name . ', ' . $m->first_name ); }

    /** Prüfbericht: blockers = Datei unvollständig, warnings = bitte ansehen, notes = nur Hinweise. */
    public static function check( $year ) {
        $c = self::collect( $year ); $d = self::stichtag( $year );
        $blockers = []; $warnings = []; $notes = []; $seen = [];
        foreach ( $c['in'] as $m ) {
            $nm = self::dname( $m );
            if ( ! $m->birthdate || $m->birthdate === '0000-00-00' ) $blockers[] = [ $m, $nm, __( 'Geburtsdatum fehlt', 'club-manager' ) ];
            elseif ( $m->birthdate > $d ) $blockers[] = [ $m, $nm, __( 'Geburtsdatum liegt nach dem Stichtag', 'club-manager' ) ];
            if ( ! in_array( (string) $m->gender, [ 'm', 'f', 'd' ], true ) ) $warnings[] = [ $m, $nm, __( 'Geschlecht fehlt – wird als „O“ (ohne Angabe) gemeldet', 'club-manager' ) ];
            if ( ! $m->entry_date ) $notes[] = [ $m, $nm, __( 'Eintrittsdatum fehlt – wird als Mitglied gezählt', 'club-manager' ) ];
            foreach ( self::member_depts( $m ) as $dp ) {
                $k = mb_strtolower( trim( $m->last_name ) . '|' . trim( $m->first_name ) . '|' . $m->birthdate . '|' . $dp );
                if ( isset( $seen[ $k ] ) ) $warnings[] = [ $m, $nm, sprintf( __( 'kommt mit gleichem Namen und Geburtsdatum doppelt vor (Abteilung %d) – nur einmal gemeldet', 'club-manager' ), $dp ) ];
                $seen[ $k ] = true;
            }
        }
        foreach ( $c['unclear'] as $m ) $warnings[] = [ $m, self::dname( $m ), __( 'ausgetreten, aber ohne Austrittsdatum – wird nicht gemeldet', 'club-manager' ) ];
        // Austritte/Eintritte kurz um den Stichtag (zur Kontrolle)
        global $wpdb; $t = $wpdb->prefix . 'tb_members';
        $near = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t} WHERE anonymized_at IS NULL AND ( ( exit_date BETWEEN DATE_SUB(%s, INTERVAL 30 DAY) AND DATE_ADD(%s, INTERVAL 30 DAY) ) OR ( entry_date BETWEEN DATE_SUB(%s, INTERVAL 30 DAY) AND DATE_ADD(%s, INTERVAL 30 DAY) ) ) ORDER BY last_name", $d, $d, $d, $d ) );
        foreach ( $near as $m ) {
            $txt = [];
            if ( $m->exit_date && abs( strtotime( $m->exit_date ) - strtotime( $d ) ) <= 30 * 86400 ) $txt[] = sprintf( $m->exit_date < $d ? __( 'Austritt am %s – zum Stichtag nicht mehr gemeldet', 'club-manager' ) : __( 'Austritt am %s – zum Stichtag noch Mitglied', 'club-manager' ), mysql2date( 'd.m.Y', $m->exit_date ) );
            if ( $m->entry_date && abs( strtotime( $m->entry_date ) - strtotime( $d ) ) <= 30 * 86400 ) $txt[] = sprintf( $m->entry_date > $d ? __( 'Eintritt am %s – zum Stichtag noch nicht gemeldet', 'club-manager' ) : __( 'Eintritt am %s – zum Stichtag gemeldet', 'club-manager' ), mysql2date( 'd.m.Y', $m->entry_date ) );
            if ( $txt ) $notes[] = [ $m, self::dname( $m ), implode( '; ', $txt ) ];
        }
        return [ 'blockers' => $blockers, 'warnings' => $warnings, 'notes' => $notes, 'count' => count( $c['in'] ) ];
    }

    /** Zeilen der Excel-Datei: [ Name, Vorname, Geschlecht, Geburtsdatum (Y-m-d), Abteilung ]. Doppelte entfallen. */
    public static function rows( $year ) {
        $c = self::collect( $year ); $out = []; $seen = [];
        foreach ( $c['in'] as $m ) {
            if ( ! $m->birthdate || $m->birthdate === '0000-00-00' ) continue;
            foreach ( self::member_depts( $m ) as $dp ) {
                $k = mb_strtolower( trim( $m->last_name ) . '|' . trim( $m->first_name ) . '|' . $m->birthdate . '|' . $dp );
                if ( isset( $seen[ $k ] ) ) continue; $seen[ $k ] = true;
                $out[] = [ trim( $m->last_name ), trim( $m->first_name ), self::gender_code( $m->gender ), $m->birthdate, $dp ];
            }
        }
        usort( $out, fn( $a, $b ) => strcasecmp( $a[0] . $a[1], $b[0] . $b[1] ) ?: $a[4] <=> $b[4] );
        return $out;
    }

    /** Zahlen: A = Personen (gleicher Name + Geburtsdatum nur einmal), B = Zuordnungen je Abteilung, nach Jahrgang und Geschlecht. */
    public static function summary( $year ) {
        $rows = self::rows( $year ); $persons = []; $by_dept = []; $yg = []; $g = [ 'M' => 0, 'W' => 0, 'D' => 0, 'O' => 0 ];
        foreach ( $rows as $r ) {
            $pk = mb_strtolower( $r[0] . '|' . $r[1] . '|' . $r[3] );
            $by_dept[ $r[4] ] = ( $by_dept[ $r[4] ] ?? 0 ) + 1;
            if ( isset( $persons[ $pk ] ) ) continue; $persons[ $pk ] = 1;
            $y = (int) substr( $r[3], 0, 4 ); $yg[ $y ][ $r[2] ] = ( $yg[ $y ][ $r[2] ] ?? 0 ) + 1; $g[ $r[2] ]++;
        }
        krsort( $yg ); ksort( $by_dept );
        return [ 'a' => count( $persons ), 'b' => count( $rows ), 'by_dept' => $by_dept, 'years' => $yg, 'gender' => $g ];
    }

    // ── Archiv (gemeldete Zahlen je Jahr) ─────────────────────────────

    public static function archive() { $a = json_decode( (string) TB_Database::get_setting( 'bsb_archive', '' ), true ); return is_array( $a ) ? $a : []; }
    private static function archive_put( $year, array $data ) { $a = self::archive(); $a[ (int) $year ] = array_merge( $a[ (int) $year ] ?? [], $data ); ksort( $a ); TB_Database::update_setting( 'bsb_archive', wp_json_encode( $a ) ); }
    public static function is_done( $year ) { return ! empty( self::archive()[ (int) $year ]['done'] ); }

    // ── Aktionen ──────────────────────────────────────────────────────

    public static function export() {
        check_admin_referer( 'tb_export' );
        if ( ! current_user_can( 'administrator' ) || ! self::active() ) wp_die( 'Keine Berechtigung' );
        $year = absint( $_GET['year'] ?? self::default_year() );
        $chk = self::check( $year );
        if ( $chk['blockers'] && empty( $_GET['force'] ) ) wp_die( esc_html__( 'Die Datei ist unvollständig (Pflichtangaben fehlen). Bitte zuerst den Prüfbericht ansehen.', 'club-manager' ), '', [ 'response' => 400, 'back_link' => true ] );
        $rows = self::rows( $year ); $s = self::summary( $year );
        $bin = self::build_xlsx( $rows );
        if ( is_wp_error( $bin ) ) wp_die( esc_html( $bin->get_error_message() ), '', [ 'back_link' => true ] );
        self::archive_put( $year, [ 'stichtag' => self::stichtag( $year ), 'a' => $s['a'], 'b' => $s['b'], 'by_dept' => $s['by_dept'], 'exported' => current_time( 'mysql' ) ] );
        if ( class_exists( 'TB_Audit' ) ) TB_Audit::log( 'export', 'members', 0, 'BSB-Bestandserhebung ' . $year, [ 'Zeilen' => count( $rows ), 'Personen (A)' => $s['a'] ] );
        nocache_headers();
        header( 'Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' );
        header( 'Content-Disposition: attachment; filename="Mitgliederliste_BE_' . (int) $year . '.xlsx"' );
        header( 'Content-Length: ' . strlen( $bin ) );
        echo $bin; exit;
    }

    public static function mark_done() {
        check_admin_referer( 'tb_bsb' );
        if ( ! current_user_can( 'administrator' ) || ! self::active() ) wp_die( 'Keine Berechtigung' );
        $year = absint( $_POST['year'] ?? self::default_year() );
        if ( ! empty( $_POST['undo'] ) ) self::archive_put( $year, [ 'done' => '' ] );
        else self::archive_put( $year, [ 'done' => current_time( 'mysql' ) ] );
        wp_safe_redirect( admin_url( 'admin.php?page=tennis-bsb&year=' . $year . '&updated=1' ) ); exit;
    }

    // ── Excel-Datei (ohne Zusatzbibliothek: SpreadsheetML per ZipArchive) ──

    private static function x( $s ) { return htmlspecialchars( preg_replace( '/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', (string) $s ), ENT_XML1 | ENT_QUOTES, 'UTF-8' ); }

    public static function build_xlsx( array $rows ) {
        if ( ! class_exists( 'ZipArchive' ) ) return new WP_Error( 'zip', 'Die PHP-Erweiterung ZipArchive fehlt auf dem Server.' );
        $strings = []; $sidx = function ( $s ) use ( &$strings ) { if ( ! isset( $strings[ $s ] ) ) $strings[ $s ] = count( $strings ); return $strings[ $s ]; };
        $epoch = new DateTime( '1899-12-30' );
        $sheet = '<row r="1">';
        foreach ( [ 'A' => 'Name', 'B' => 'Vorname', 'C' => 'Geschlecht', 'D' => 'Geburtsdatum', 'E' => 'Abteilungen' ] as $col => $h ) $sheet .= '<c r="' . $col . '1" t="s"><v>' . $sidx( $h ) . '</v></c>';
        $sheet .= '</row>'; $n = 1;
        foreach ( $rows as $r ) {
            $n++;
            $serial = (int) $epoch->diff( new DateTime( $r[3] ) )->format( '%r%a' );
            $sheet .= '<row r="' . $n . '"><c r="A' . $n . '" t="s"><v>' . $sidx( $r[0] ) . '</v></c><c r="B' . $n . '" t="s"><v>' . $sidx( $r[1] ) . '</v></c><c r="C' . $n . '" t="s"><v>' . $sidx( $r[2] ) . '</v></c>'
                . '<c r="D' . $n . '" s="1"><v>' . $serial . '</v></c><c r="E' . $n . '"><v>' . (int) $r[4] . '</v></c></row>';
        }
        $hdr = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $ns  = 'xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"';
        $rel = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
        $files = [
            '[Content_Types].xml' => $hdr . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/>'
                . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
                . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/><Override PartName="/xl/sharedStrings.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sharedStrings+xml"/></Types>',
            '_rels/.rels' => $hdr . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="' . $rel . '/officeDocument" Target="xl/workbook.xml"/></Relationships>',
            'xl/workbook.xml' => $hdr . '<workbook ' . $ns . ' xmlns:r="' . $rel . '"><sheets><sheet name="' . self::SHEET . '" sheetId="1" r:id="rId1"/></sheets></workbook>',
            'xl/_rels/workbook.xml.rels' => $hdr . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="' . $rel . '/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="' . $rel . '/styles" Target="styles.xml"/><Relationship Id="rId3" Type="' . $rel . '/sharedStrings" Target="sharedStrings.xml"/></Relationships>',
            'xl/styles.xml' => $hdr . '<styleSheet ' . $ns . '><numFmts count="1"><numFmt numFmtId="164" formatCode="DD.MM.YYYY"/></numFmts><fonts count="1"><font><sz val="11"/><name val="Calibri"/></font></fonts><fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills><borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
                . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="2"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="164" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/></cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>',
            'xl/worksheets/sheet1.xml' => $hdr . '<worksheet ' . $ns . '><cols><col min="1" max="2" width="22" customWidth="1"/><col min="3" max="3" width="12" customWidth="1"/><col min="4" max="4" width="14" customWidth="1"/><col min="5" max="5" width="12" customWidth="1"/></cols><sheetData>' . $sheet . '</sheetData></worksheet>',
        ];
        $ss = ''; foreach ( array_keys( $strings ) as $s ) $ss .= '<si><t xml:space="preserve">' . self::x( $s ) . '</t></si>';
        $files['xl/sharedStrings.xml'] = $hdr . '<sst ' . $ns . ' count="' . count( $strings ) . '" uniqueCount="' . count( $strings ) . '">' . $ss . '</sst>';
        $tmp = wp_tempnam( 'bsb.xlsx' ); $z = new ZipArchive();
        if ( $z->open( $tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE ) !== true ) return new WP_Error( 'zip', 'Die Excel-Datei konnte nicht erstellt werden.' );
        foreach ( $files as $name => $content ) $z->addFromString( $name, $content );
        $z->close(); $bin = file_get_contents( $tmp ); @unlink( $tmp );
        return $bin;
    }
}
