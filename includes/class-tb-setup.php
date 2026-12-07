<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Einrichtungsassistent für neue Installationen (nur Administratoren).
 * Führt in sechs Schritten durch die wichtigsten Einstellungen: Verein → Module → Plätze & Zeiten →
 * Mitglieder & Beiträge → SEPA & E-Mail → Zusammenfassung. Jeder Schritt lässt sich überspringen, der ganze Assistent
 * jederzeit verlassen („Später fortsetzen“) oder dauerhaft ausblenden. Er nutzt nur vorhandene Einstellungen und
 * überschreibt nichts ohne Eingabe. Bei Installationen mit Daten wird er nicht von selbst angeboten.
 */
class TB_Setup {

    const STEPS = [ 1 => 'Verein', 2 => 'Module', 3 => 'Plätze & Zeiten', 4 => 'Mitglieder & Beiträge', 5 => 'SEPA & E-Mail', 6 => 'Fertig' ];
    const MODULES = [
        'booking'     => [ 'Platzbuchung', 'Plätze online buchen, Kalender, Sperrzeiten' ],
        'members'     => [ 'Mitglieder', 'Mitgliederkartei, Beitrittsformular, Mitgliederbereich' ],
        'fees'        => [ 'Beiträge & SEPA-Lastschrift', 'Jahresbeiträge berechnen, Lastschriftdatei erzeugen (setzt Mitglieder voraus)' ],
        'workhours'   => [ 'Arbeitsstunden', 'Pflichtstunden erfassen und abrechnen (setzt Mitglieder voraus)' ],
        'email'       => [ 'E-Mail an Mitglieder', 'Rundmails und Vorlagen (setzt Mitglieder voraus)' ],
        'bank'        => [ 'Kontoauszug & Kassenbuch', 'Kontoauszüge einlesen, Kassenbuch führen (setzt Mitglieder voraus)' ],
        'events'      => [ 'Veranstaltungen', 'Einladungen mit Zu-/Absage per Link (setzt Mitglieder voraus)' ],
        'helper_area' => [ 'Helfer-Bereich', 'Eigene Seite für Helfer am Handy' ],
    ];

    public static function init() {
        add_action( 'admin_post_tb_setup', [ __CLASS__, 'handle' ] );
        add_action( 'admin_notices',       [ __CLASS__, 'notice' ] );
    }

    // ── Zustand ──────────────────────────────────────────────────────────
    public static function dismissed() { return TB_Database::get_setting( 'setup_dismissed', '0' ) === '1'; }
    public static function done()      { return TB_Database::get_setting( 'setup_done', '0' ) === '1'; }
    /** Neuinstallation: weder Mitglieder noch Buchungen vorhanden. */
    public static function fresh() {
        global $wpdb; static $f = null;
        if ( $f === null ) $f = ! (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}tb_members" ) && ! (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}tb_bookings" );
        return $f;
    }
    public static function url( $step = 1 ) { return add_query_arg( [ 'page' => 'tennis-setup', 'step' => (int) $step ], admin_url( 'admin.php' ) ); }

    private static function post_form( $op, $label, $cls = 'button' ) {
        return '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline">' . wp_nonce_field( 'tb_setup', '_wpnonce', true, false )
            . '<input type="hidden" name="action" value="tb_setup"><input type="hidden" name="op" value="' . esc_attr( $op ) . '"><button class="' . esc_attr( $cls ) . '">' . esc_html( $label ) . '</button></form> ';
    }

    /** Hinweis oben auf Club-Manager-Seiten, solange die Einrichtung nicht abgeschlossen/ausgeblendet ist. */
    public static function notice() {
        if ( ! current_user_can( 'administrator' ) || self::dismissed() || self::done() || ! TB_Modules::configured() || ! self::fresh() ) return;
        $page = sanitize_key( $_GET['page'] ?? '' );
        if ( strpos( $page, 'tennis-' ) !== 0 || in_array( $page, [ 'tennis-setup', 'tennis-modules' ], true ) ) return;
        echo '<div class="notice notice-info"><p><strong>' . esc_html__( 'Einrichtungsassistent:', 'club-manager' ) . '</strong> '
           . esc_html__( 'In wenigen Schritten sind die wichtigsten Einstellungen erledigt. Alles ist freiwillig und lässt sich überspringen.', 'club-manager' )
           . ' <a class="button button-primary" style="margin-left:8px" href="' . esc_url( self::url( 1 ) ) . '">' . esc_html__( 'Einrichtung starten', 'club-manager' ) . '</a> '
           . self::post_form( 'dismiss', __( 'Nicht mehr anzeigen', 'club-manager' ), 'button-link' ) . '</p></div>';
    }

    // ── Aktionen ─────────────────────────────────────────────────────────
    private static function go( $step, array $extra = [] ) { wp_safe_redirect( add_query_arg( array_merge( [ 'page' => 'tennis-setup', 'step' => (int) $step ], $extra ), admin_url( 'admin.php' ) ) ); exit; }
    private static function s( $k ) { return sanitize_text_field( wp_unslash( $_POST[ $k ] ?? '' ) ); }

    /** Nächster Schritt; nicht passende Schritte (z. B. Plätze ohne Platzbuchung) werden übersprungen. */
    public static function next_step( $from, $dir = 1 ) {
        $n = $from + $dir;
        while ( $n > 1 && $n < 6 ) {
            if ( $n === 3 && ! TB_Modules::enabled( 'booking' ) ) { $n += $dir; continue; }
            if ( $n === 4 && ! TB_Modules::enabled( 'members' ) ) { $n += $dir; continue; }
            if ( $n === 5 && ! TB_Modules::enabled( 'fees' ) && ! TB_Modules::enabled( 'email' ) ) { $n += $dir; continue; }
            break;
        }
        return max( 1, min( 6, $n ) );
    }

    public static function handle() {
        check_admin_referer( 'tb_setup' );
        if ( ! current_user_can( 'administrator' ) ) wp_die( 'Keine Berechtigung' );
        $op = sanitize_key( $_POST['op'] ?? '' ); $step = max( 1, min( 6, absint( $_POST['step'] ?? 1 ) ) );

        if ( $op === 'dismiss' ) { TB_Database::update_setting( 'setup_dismissed', '1' ); wp_safe_redirect( admin_url( 'admin.php?page=tennis-dashboard' ) ); exit; }
        if ( $op === 'undismiss' ) { TB_Database::update_setting( 'setup_dismissed', '0' ); TB_Database::update_setting( 'setup_done', '0' ); self::go( 1 ); }
        if ( $op === 'finish' ) { TB_Database::update_setting( 'setup_done', '1' ); wp_safe_redirect( admin_url( 'admin.php?page=tennis-dashboard' ) ); exit; }
        if ( $op === 'back' ) self::go( self::next_step( $step, -1 ) );
        if ( $op === 'skip' ) self::go( self::next_step( $step ) );
        if ( $op === 'testmail' ) {
            $to = wp_get_current_user()->user_email; $from = TB_Database::get_setting( 'bulk_email_from', '' );
            $ok = $to && wp_mail( $to, 'Club Manager: Test-E-Mail', "Diese Test-E-Mail kommt aus dem Einrichtungsassistenten des Club Managers.\nAbsender laut Einstellung: " . ( $from ?: '(Standard)' ) );
            self::go( 5, [ $ok ? 'mailok' : 'mailerr' => 1, 'to' => rawurlencode( $to ) ] );
        }

        if ( $op === 'save' ) {
            if ( $step === 1 ) {
                $name = self::s( 'club_name' ); if ( $name !== '' ) TB_Database::update_setting( 'club_name', $name );
                $pn = self::s( 'club_print_name' ); TB_Database::update_setting( 'club_print_name', $pn );
            } elseif ( $step === 2 ) {
                foreach ( array_keys( self::MODULES ) as $m ) TB_Database::update_setting( TB_Modules::setting_key( $m ), ! empty( $_POST[ 'module_' . $m ] ) ? '1' : '0' );
                TB_Database::update_setting( 'modules_configured', '1' );
            } elseif ( $step === 3 ) {
                $o = self::s( 'open_time' ); $c = self::s( 'close_time' );
                if ( preg_match( '/^\d{2}:\d{2}$/', $o ) && preg_match( '/^\d{2}:\d{2}$/', $c ) && $o < $c ) { TB_Database::update_setting( 'open_time', $o ); TB_Database::update_setting( 'close_time', $c ); }
                else self::go( 3, [ 'err' => rawurlencode( 'Die Schließzeit muss nach der Öffnungszeit liegen.' ) ] );
                $sd = absint( $_POST['slot_duration'] ?? 60 ); if ( in_array( $sd, [ 30, 60, 90, 120 ], true ) ) TB_Database::update_setting( 'slot_duration', $sd );
                $ad = absint( $_POST['max_advance_days'] ?? 14 ); if ( $ad >= 1 && $ad <= 365 ) TB_Database::update_setting( 'max_advance_days', $ad );
            } elseif ( $step === 5 ) {
                $iban = strtoupper( preg_replace( '/\s+/', '', (string) wp_unslash( $_POST['sepa_creditor_iban'] ?? '' ) ) );
                if ( $iban !== '' && ! TB_Security::validate_iban( $iban ) ) self::go( 5, [ 'err' => rawurlencode( 'Die IBAN ist ungültig. Bitte prüfen oder leer lassen.' ) ] );
                foreach ( [ 'bulk_email_from', 'bulk_email_reply_to' ] as $k ) { $v = sanitize_email( wp_unslash( $_POST[ $k ] ?? '' ) ); if ( ( $_POST[ $k ] ?? '' ) !== '' && ! is_email( $v ) ) self::go( 5, [ 'err' => rawurlencode( 'Bitte eine gültige E-Mail-Adresse eintragen.' ) ] ); if ( isset( $_POST[ $k ] ) ) TB_Database::update_setting( $k, $v ); }
                if ( isset( $_POST['sepa_creditor_name'] ) ) {
                    TB_Database::update_setting( 'sepa_creditor_name', self::s( 'sepa_creditor_name' ) );
                    TB_Database::update_setting( 'sepa_creditor_id',   self::s( 'sepa_creditor_id' ) );
                    TB_Database::update_setting( 'sepa_creditor_iban', $iban );
                    TB_Database::update_setting( 'sepa_creditor_bic',  strtoupper( preg_replace( '/\s+/', '', self::s( 'sepa_creditor_bic' ) ) ) );
                }
            }
            self::go( self::next_step( $step ), [ 'saved' => 1 ] );
        }
        self::go( $step );
    }

    /** Zusammenfassung für Schritt 6: [ Text, erledigt?, Link ]. */
    public static function checklist() {
        global $wpdb; $L = [];
        $L[] = [ 'Vereinsname eingetragen', trim( (string) TB_Database::get_setting( 'club_name', '' ) ) !== '', self::url( 1 ) ];
        $L[] = [ 'Module ausgewählt', TB_Modules::configured(), self::url( 2 ) ];
        if ( TB_Modules::enabled( 'booking' ) ) {
            $L[] = [ 'Mindestens ein Platz angelegt', (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}tb_courts WHERE is_active = 1" ) > 0, admin_url( 'admin.php?page=tennis-courts' ) ];
            $L[] = [ 'Öffnungszeiten und Buchungsregeln geprüft', TB_Database::get_setting( 'open_time', '' ) !== '', self::url( 3 ) ];
        }
        if ( TB_Modules::enabled( 'members' ) ) $L[] = [ 'Mitgliedsarten mit Beitrag angelegt', (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}tb_member_categories WHERE is_active = 1 AND annual_fee > 0" ) > 0, admin_url( 'admin.php?page=tennis-member-settings' ) ];
        if ( TB_Modules::enabled( 'fees' ) ) $L[] = [ 'SEPA-Angaben vollständig (Gläubiger-ID, IBAN)', ! TB_Members::sepa_creditor_problems(), self::url( 5 ) ];
        if ( TB_Modules::enabled( 'email' ) || TB_Modules::enabled( 'fees' ) ) $L[] = [ 'Absender-E-Mail eingetragen', trim( (string) TB_Database::get_setting( 'bulk_email_from', '' ) ) !== '', self::url( 5 ) ];
        return $L;
    }
}
