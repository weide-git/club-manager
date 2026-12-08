<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Arbeitsstunden-Meldung ohne Anmeldung (Shortcode [club_hours], Modul „wh_public“, Standard aus)
 * und Sammelerfassung im Backend.
 *
 * - Webseite: Vorname + Nachname, Datum, Stunden, Tätigkeit; mehrere Personen in einem Rutsch (je Zeile eine Person).
 *   Spamschutz: Honeypot, Mindest-Ausfüllzeit, Begrenzung je IP, Captcha (falls eingerichtet).
 * - Es entsteht NIE direkt ein Stundeneintrag: Die Meldung steht im Backend auf „offen“ (tb_work_reports). Ein Berechtigter
 *   (Recht „Arbeitsstunden verwalten“) ordnet sie einem Mitglied zu – der Club Manager schlägt es anhand des Namens vor – und
 *   bestätigt oder lehnt ab. Erst die Bestätigung schreibt in tb_work_hours.
 * - Backend: Sammelerfassung für mehrere Mitglieder auf einmal (direkt bestätigt) – braucht nur das Modul „Arbeitsstunden“.
 */
class TB_Work_Reports {

    const MAX_PERSONS = 15;      // je Meldung auf der Webseite
    const MAX_PENDING = 300;     // offene Meldungen insgesamt (Schutz vor Flut)

    public static function init() {
        add_shortcode( 'tennis_arbeitsstunden', [ __CLASS__, 'shortcode' ] );
        add_shortcode( 'club_hours', [ __CLASS__, 'shortcode' ] );
        add_action( 'admin_post_nopriv_tb_wh_public', [ __CLASS__, 'handle_public' ] );
        add_action( 'admin_post_tb_wh_public',        [ __CLASS__, 'handle_public' ] );
        add_action( 'admin_post_tb_wh_decide',        [ __CLASS__, 'handle_decide' ] );
        add_action( 'admin_post_tb_wh_settings',      [ __CLASS__, 'handle_settings' ] );
        add_action( 'admin_post_tb_add_work_hours_bulk', [ __CLASS__, 'handle_bulk' ] );
    }

    public static function active() { return class_exists( 'TB_Modules' ) && TB_Modules::enabled( 'wh_public' ); }
    /** Offene Meldungen im Backend bearbeiten: sobald eine Meldequelle (Webseite oder Helfer-Bereich) an ist. */
    public static function queue_active() { return class_exists( 'TB_Modules' ) && ( TB_Modules::enabled( 'wh_public' ) || TB_Modules::enabled( 'ha_hours' ) ); }
    public static function max_hours() { $v = (float) TB_Database::get_setting( 'wh_public_max_hours', 12 ); return $v > 0 ? $v : 12.0; }
    public static function notify_emails() {
        $raw = (string) TB_Database::get_setting( 'wh_public_notify', '' );
        $out = []; foreach ( preg_split( '/[,;\s]+/', $raw ) as $e ) if ( $e && is_email( $e ) ) $out[] = $e;
        return array_unique( $out );
    }
    public static function pending_count() {
        global $wpdb; return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}tb_work_reports WHERE status = 'pending'" );
    }

    // ── Namensabgleich ────────────────────────────────────────────────

    /** Vergleichsform: ohne Umlaute/Akzente, klein, nur Buchstaben; „ue“=„u“ usw., damit Müller = Mueller. */
    public static function norm( $s ) {
        $s = mb_strtolower( remove_accents( str_replace( 'ß', 'ss', (string) $s ) ), 'UTF-8' );
        $s = preg_replace( '/[^a-z]/', '', $s );
        return str_replace( [ 'ae', 'oe', 'ue' ], [ 'a', 'o', 'u' ], $s );
    }

    /** Aktive Mitglieder (Name, Kategorie) – je Aufruf einmal geladen. */
    public static function members() {
        static $list = null;
        if ( $list === null ) {
            global $wpdb;
            $list = $wpdb->get_results( "SELECT id, first_name, last_name, category_id FROM {$wpdb->prefix}tb_members WHERE status = 'active' AND anonymized_at IS NULL ORDER BY last_name, first_name" ) ?: [];
        }
        return $list;
    }

    /** Vorschläge: [ 'exact' => Mitglieds-ID|0, 'cands' => [ [id, distance], … ] ] (beste zuerst, höchstens 4). */
    public static function suggest( $first, $last ) {
        $fl = self::norm( $first ); $ll = self::norm( $last );
        if ( $fl === '' && $ll === '' ) return [ 'exact' => 0, 'cands' => [] ];
        $full = $fl . '|' . $ll; $swap = $ll . '|' . $fl; $exact = []; $c = [];
        foreach ( self::members() as $m ) {
            $mf = self::norm( $m->first_name ); $ml = self::norm( $m->last_name ); $mfull = $mf . '|' . $ml;
            if ( $mfull === $full ) { $exact[] = (int) $m->id; continue; }
            $d = min( levenshtein( $mfull, $full ), levenshtein( $mfull, $swap ) + 1 );
            // gleicher Nachname bei abweichendem Vornamen (z. B. Familie) zählt nur mit kleinem Abstand
            $limit = max( 2, (int) floor( strlen( $full ) / 6 ) );
            if ( $d <= $limit ) $c[] = [ (int) $m->id, $d ];
        }
        usort( $c, fn( $a, $b ) => $a[1] <=> $b[1] );
        return [ 'exact' => count( $exact ) === 1 ? $exact[0] : 0, 'ambiguous' => count( $exact ) > 1 ? $exact : [], 'cands' => array_slice( $c, 0, 4 ) ];
    }

    // ── Webseite ──────────────────────────────────────────────────────

    private static function styles() {
        return '<style>.tb-wh{max-width:720px;margin:0 auto}.tb-wh label{display:block;margin:12px 0 4px;font-weight:600}.tb-wh input[type=text],.tb-wh input[type=number],.tb-wh input[type=date]{width:100%;box-sizing:border-box;padding:9px;border:1px solid #bbb;border-radius:6px;font-size:16px}'
             . '.tb-wh .whp{display:grid;grid-template-columns:1fr 1fr 90px 36px;gap:8px;align-items:center;margin:6px 0}.tb-wh .whp-h{font-size:13px;color:#666;font-weight:600;margin-top:12px}.tb-wh .whp button{padding:6px;border:0;background:#eee;border-radius:6px;cursor:pointer;font-size:16px}'
             . '.tb-wh .wh-add{margin-top:6px;padding:8px 14px;border:1px dashed #999;background:#fff;border-radius:6px;cursor:pointer;font-size:15px}.tb-wh .wh-btn{display:inline-block;margin-top:16px;padding:11px 22px;background:#b01c2e;color:#fff;border:0;border-radius:6px;cursor:pointer;font-size:16px}'
             . '.tb-wh .wh-box{border:1px solid #ddd;border-radius:8px;padding:12px 16px;margin:12px 0;background:#fafafa}.tb-wh .ok{background:#e7f6ea;border-color:#9bd3a6}.tb-wh .err{background:#fdecea;border-color:#f1aeb5}.tb-wh .muted{color:#666;font-size:13px;font-weight:400}'
             . '.tb-wh .wh-hp{position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden}@media(max-width:520px){.tb-wh .whp{grid-template-columns:1fr 1fr 80px 32px}}</style>';
    }

    public static function shortcode() {
        if ( ! self::active() ) return '';
        TB_Captcha::enqueue();
        $h = self::styles() . '<div class="tb-wh">';
        if ( ! empty( $_GET['tbw_ok'] ) )  $h .= '<div class="wh-box ok">' . esc_html( urldecode( (string) $_GET['tbw_ok'] ) ) . '</div>';
        if ( ! empty( $_GET['tbw_err'] ) ) $h .= '<div class="wh-box err">' . esc_html( urldecode( (string) $_GET['tbw_err'] ) ) . '</div>';
        if ( ! empty( $_GET['tbw_ok'] ) ) return $h . '<p><a href="' . esc_url( remove_query_arg( [ 'tbw_ok', 'tbw_err' ] ) ) . '">' . esc_html__( 'Weitere Stunden melden', 'club-manager' ) . '</a></p></div>';
        $max = self::MAX_PERSONS;
        $h .= '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" id="tb-wh-form">';
        $h .= '<input type="hidden" name="action" value="tb_wh_public"><input type="hidden" name="back" value="' . esc_attr( remove_query_arg( [ 'tbw_ok', 'tbw_err' ] ) ) . '"><input type="hidden" name="ts" value="' . time() . '">';
        $h .= '<label for="tbw-date">' . esc_html__( 'Datum', 'club-manager' ) . '</label><input type="date" id="tbw-date" name="date" required value="' . esc_attr( current_time( 'Y-m-d' ) ) . '" max="' . esc_attr( current_time( 'Y-m-d' ) ) . '">';
        $h .= '<label for="tbw-desc">' . esc_html__( 'Was wurde gemacht?', 'club-manager' ) . '</label><input type="text" id="tbw-desc" name="description" maxlength="200" required placeholder="' . esc_attr__( 'z. B. Plätze gekehrt, Hecke geschnitten', 'club-manager' ) . '">';
        $h .= '<div class="whp whp-h"><span>' . esc_html__( 'Vorname', 'club-manager' ) . '</span><span>' . esc_html__( 'Nachname', 'club-manager' ) . '</span><span>' . esc_html__( 'Stunden', 'club-manager' ) . '</span><span></span></div><div id="tbw-rows">';
        $h .= self::row_html( 0 ) . '</div>';
        $h .= '<button type="button" class="wh-add" id="tbw-add">＋ ' . esc_html__( 'Weitere Person', 'club-manager' ) . '</button> <span class="muted">' . sprintf( esc_html__( 'Für mehrere Helfer gleichzeitig (bis zu %d).', 'club-manager' ), $max ) . '</span>';
        $h .= '<div class="wh-hp" aria-hidden="true"><label>Website</label><input type="text" name="website" tabindex="-1" autocomplete="off"></div>';
        $h .= TB_Captcha::render();
        $h .= '<p class="muted">' . esc_html__( 'Die Meldung wird vom Vorstand geprüft und erst dann den Stunden des Mitglieds gutgeschrieben. Die Angaben werden nur dafür verwendet.', 'club-manager' ) . '</p>';
        $h .= '<button type="submit" class="wh-btn">' . esc_html__( 'Stunden melden', 'club-manager' ) . '</button></form>';
        $tpl = self::row_html( '__I__' );
        $h .= '<script>(function(){var f=document.getElementById("tb-wh-form");if(!f)return;var box=document.getElementById("tbw-rows"),add=document.getElementById("tbw-add"),tpl=' . wp_json_encode( $tpl ) . ',max=' . (int) $max . ',n=1;'
            . 'add.addEventListener("click",function(){if(box.children.length>=max)return;var d=document.createElement("div");d.innerHTML=tpl.replace(/__I__/g,n++);var row=d.firstChild;var h0=box.querySelector("input[name$=\"[hours]\"]");if(h0)row.querySelector("input[name$=\"[hours]\"]").value=h0.value;box.appendChild(row);row.querySelector("input").focus();if(box.children.length>=max)add.style.display="none";});'
            . 'box.addEventListener("click",function(e){var b=e.target.closest("[data-rm]");if(!b)return;if(box.children.length>1){b.closest(".whp").remove();add.style.display="";}});})();</script>';
        return $h . '</div>';
    }

    public static function row_html( $i, $first = '', $last = '' ) {
        return '<div class="whp"><input type="text" name="persons[' . $i . '][first]" value="' . esc_attr( $first ) . '" maxlength="60" required autocomplete="given-name" aria-label="' . esc_attr__( 'Vorname', 'club-manager' ) . '">'
            . '<input type="text" name="persons[' . $i . '][last]" value="' . esc_attr( $last ) . '" maxlength="60" required autocomplete="family-name" aria-label="' . esc_attr__( 'Nachname', 'club-manager' ) . '">'
            . '<input type="number" name="persons[' . $i . '][hours]" step="0.25" min="0.25" max="' . esc_attr( self::max_hours() ) . '" value="2" required aria-label="' . esc_attr__( 'Stunden', 'club-manager' ) . '">'
            . '<button type="button" data-rm title="' . esc_attr__( 'Zeile entfernen', 'club-manager' ) . '" aria-label="' . esc_attr__( 'Zeile entfernen', 'club-manager' ) . '">×</button></div>';
    }

    private static function back( $url, $result, $ok ) {
        $url = $url ? wp_validate_redirect( $url, home_url( '/' ) ) : ( wp_get_referer() ?: home_url( '/' ) );
        $url = remove_query_arg( [ 'tbw_ok', 'tbw_err' ], $url );
        $arg = is_wp_error( $result ) ? [ 'tbw_err' => rawurlencode( $result->get_error_message() ) ] : [ 'tbw_ok' => rawurlencode( $ok ) ];
        wp_safe_redirect( add_query_arg( $arg, $url ) ); exit;
    }

    /** Prüft und speichert eine Meldung (eine oder mehrere Personen) als „offen“. Liefert Anzahl oder WP_Error. */
    public static function create( array $in ) {
        global $wpdb;
        $date = sanitize_text_field( (string) ( $in['date'] ?? '' ) ); $today = current_time( 'Y-m-d' );
        $text = trim( sanitize_text_field( (string) ( $in['description'] ?? '' ) ) );
        if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) || ! strtotime( $date ) ) return new WP_Error( 'date', __( 'Bitte ein gültiges Datum angeben.', 'club-manager' ) );
        if ( $date > $today ) return new WP_Error( 'future', __( 'Arbeitsstunden können nicht für die Zukunft gemeldet werden.', 'club-manager' ) );
        if ( $date < ( (int) substr( $today, 0, 4 ) - 1 ) . '-01-01' ) return new WP_Error( 'old', __( 'Das Datum liegt zu weit zurück.', 'club-manager' ) );
        if ( mb_strlen( $text ) < 3 ) return new WP_Error( 'text', __( 'Bitte kurz beschreiben, was gemacht wurde.', 'club-manager' ) );
        $persons = [];
        foreach ( (array) ( $in['persons'] ?? [] ) as $p ) {
            if ( ! is_array( $p ) ) continue;
            $f = trim( sanitize_text_field( (string) ( $p['first'] ?? '' ) ) ); $l = trim( sanitize_text_field( (string) ( $p['last'] ?? '' ) ) );
            if ( $f === '' && $l === '' ) continue;
            if ( mb_strlen( $f ) < 2 || mb_strlen( $l ) < 2 ) return new WP_Error( 'name', __( 'Bitte Vor- und Nachnamen vollständig angeben.', 'club-manager' ) );
            $hrs = round( (float) str_replace( ',', '.', (string) ( $p['hours'] ?? 0 ) ), 2 );
            if ( $hrs <= 0 || $hrs > self::max_hours() ) return new WP_Error( 'hours', sprintf( __( 'Bitte zwischen 0,25 und %s Stunden je Person angeben.', 'club-manager' ), rtrim( rtrim( number_format( self::max_hours(), 2, ',', '' ), '0' ), ',' ) ) );
            $persons[] = [ mb_substr( $f, 0, 60 ), mb_substr( $l, 0, 60 ), $hrs ];
        }
        if ( ! $persons ) return new WP_Error( 'none', __( 'Bitte mindestens eine Person angeben.', 'club-manager' ) );
        if ( count( $persons ) > self::MAX_PERSONS ) return new WP_Error( 'many', __( 'Bitte höchstens ', 'club-manager' ) . self::MAX_PERSONS . __( ' Personen auf einmal melden.', 'club-manager' ) );
        if ( self::pending_count() + count( $persons ) > self::MAX_PENDING ) return new WP_Error( 'full', __( 'Es liegen derzeit sehr viele offene Meldungen vor. Bitte später noch einmal versuchen.', 'club-manager' ) );
        $t = $wpdb->prefix . 'tb_work_reports'; $n = 0; $batch = wp_generate_password( 10, false );
        foreach ( $persons as [ $f, $l, $hrs ] ) {
            // gleiche Meldung (Name, Datum, Stunden) liegt schon offen vor → nicht doppelt anlegen
            if ( $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$t} WHERE status = 'pending' AND first_name = %s AND last_name = %s AND work_date = %s AND hours = %f", $f, $l, $date, $hrs ) ) ) { $n++; continue; }
            $wpdb->insert( $t, [ 'first_name' => $f, 'last_name' => $l, 'work_date' => $date, 'hours' => $hrs, 'description' => mb_substr( $text, 0, 200 ), 'batch' => $batch, 'status' => 'pending' ] );
            $n++;
        }
        self::notify( $n, $date, $text );
        return $n;
    }

    private static function notify( $n, $date, $text ) {
        $to = self::notify_emails();
        if ( ! $to ) return;
        wp_mail( $to, sprintf( 'Neue Arbeitsstunden-Meldung (%d Person%s) – %s', $n, $n === 1 ? '' : 'en', get_bloginfo( 'name' ) ),
            sprintf( __( "Über die Webseite wurden Arbeitsstunden gemeldet (%d Person%s, %s: %s).\n\nPrüfen und bestätigen: %s\n", 'club-manager' ), $n, $n === 1 ? '' : 'en', date_i18n( 'd.m.Y', strtotime( $date ) ), $text, admin_url( 'admin.php?page=tennis-fees&tab=work#tb-wh-reports' ) ) );
    }

    public static function handle_public() {
        $back = wp_unslash( $_POST['back'] ?? '' );
        if ( ! self::active() ) wp_die( __( 'Nicht verfügbar.', 'club-manager' ), '', [ 'response' => 404 ] );
        if ( ! empty( $_POST['website'] ) || ( time() - (int) ( $_POST['ts'] ?? 0 ) ) < 3 ) self::back( $back, true, __( 'Danke für deine Meldung!', 'club-manager' ) );   // Honeypot / zu schnell: still verwerfen
        if ( TB_Security::is_rate_limited( 'wh_public', 10, HOUR_IN_SECONDS ) ) self::back( $back, new WP_Error( 'rate', __( 'Es wurden in kurzer Zeit sehr viele Meldungen abgeschickt. Bitte später erneut versuchen.', 'club-manager' ) ), '' );
        $cap = TB_Captcha::verify( $_POST[ TB_Captcha::response_field_name() ] ?? '' );
        if ( is_wp_error( $cap ) ) self::back( $back, $cap, '' );
        TB_Security::increment_rate_limit( 'wh_public', HOUR_IN_SECONDS );
        $r = self::create( wp_unslash( $_POST ) );
        self::back( $back, $r, is_int( $r ) ? sprintf( __( 'Danke! %s eingegangen. Der Vorstand prüft sie und schreibt die Stunden gut.', 'club-manager' ), $r === 1 ? __( 'Deine Meldung ist', 'club-manager' ) : $r . ' Meldungen sind' ) : '' );
    }

    // ── Backend: offene Meldungen bearbeiten ──────────────────────────

    public static function pending() {
        global $wpdb;
        return $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}tb_work_reports WHERE status = 'pending' ORDER BY work_date DESC, id DESC LIMIT 400" ) ?: [];
    }

    /** Entscheidungen der letzten Zeit (zur Kontrolle), ältere Datensätze werden nach einem Jahr entfernt (Datenschutz). */
    public static function recent_decided( $limit = 15 ) {
        global $wpdb; $t = $wpdb->prefix . 'tb_work_reports';
        if ( get_transient( 'tb_wh_purge' ) === false ) { $wpdb->query( "DELETE FROM {$t} WHERE status <> 'pending' AND decided_at < DATE_SUB(NOW(), INTERVAL 365 DAY)" ); set_transient( 'tb_wh_purge', 1, DAY_IN_SECONDS ); }
        return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t} WHERE status <> 'pending' ORDER BY decided_at DESC LIMIT %d", $limit ) ) ?: [];
    }

    public static function handle_decide() {
        check_admin_referer( 'tb_wh_decide' );
        if ( ! TB_Roles::user_can( 'tb_manage_work_hours' ) ) wp_die( 'Keine Berechtigung' );
        global $wpdb; $t = $wpdb->prefix . 'tb_work_reports'; $uid = get_current_user_id();
        $ids = array_map( 'absint', (array) ( $_POST['ids'] ?? [] ) ); $op = sanitize_key( $_POST['op'] ?? '' );
        $sel = (array) ( $_POST['member'] ?? [] ); $cats = TB_Roles::get_helper_member_categories();
        $ok = 0; $skip = 0;
        foreach ( array_slice( array_unique( $ids ), 0, 200 ) as $id ) {
            $r = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t} WHERE id = %d AND status = 'pending'", $id ) );
            if ( ! $r ) { $skip++; continue; }
            if ( $op === 'reject' ) {
                $wpdb->update( $t, [ 'status' => 'rejected', 'decided_by' => $uid, 'decided_at' => current_time( 'mysql' ) ], [ 'id' => $id, 'status' => 'pending' ] ); $ok++; continue;
            }
            $mid = absint( $sel[ $id ] ?? 0 );
            $m = $mid ? $wpdb->get_row( $wpdb->prepare( "SELECT id, first_name, last_name, category_id FROM {$wpdb->prefix}tb_members WHERE id = %d AND status = 'active'", $mid ) ) : null;
            if ( ! $m || ( $cats && ! in_array( (int) $m->category_id, $cats, true ) ) ) { $skip++; continue; }
            if ( TB_Bank::fees_locked( $r->work_date ) ) { $skip++; continue; }   // Jahr festgeschrieben (optionale Sperre)
            // atomar: nur wer die Meldung „offen“ → „bestätigt“ umstellt, trägt die Stunden ein (kein Doppeleintrag bei zwei gleichzeitigen Klicks)
            $done = $wpdb->query( $wpdb->prepare( "UPDATE {$t} SET status = 'approved', member_id = %d, decided_by = %d, decided_at = %s WHERE id = %d AND status = 'pending'", $mid, $uid, current_time( 'mysql' ), $id ) );
            if ( ! $done ) { $skip++; continue; }
            $wpdb->insert( $wpdb->prefix . 'tb_work_hours', [ 'member_id' => $mid, 'date' => $r->work_date, 'hours' => (float) $r->hours, 'description' => $r->description, 'reference' => 'Webmeldung #' . $id, 'confirmed_by' => $uid, 'confirmed_at' => current_time( 'mysql' ) ] );
            if ( class_exists( 'TB_Audit' ) ) TB_Audit::log( 'update', 'member', $mid, trim( $m->last_name . ', ' . $m->first_name ), [ 'Arbeitsstunden' => '+' . $r->hours . ' h am ' . $r->work_date . __( ' (Webmeldung von „', 'club-manager' ) . trim( $r->first_name . ' ' . $r->last_name ) . __( '“ bestätigt)', 'club-manager' ) ] );
            $ok++;
        }
        wp_safe_redirect( add_query_arg( [ 'page' => 'tennis-fees', 'tab' => 'work', 'year' => absint( $_POST['year'] ?? current_time( 'Y' ) ), 'wh_ok' => $ok, 'wh_skip' => $skip, 'wh_op' => $op ], admin_url( 'admin.php' ) ) . '#tb-wh-reports' ); exit;
    }

    public static function handle_settings() {
        check_admin_referer( 'tb_wh_settings' );
        if ( ! current_user_can( 'administrator' ) ) wp_die( 'Keine Berechtigung' );
        $mails = []; foreach ( preg_split( '/[,;\s]+/', (string) wp_unslash( $_POST['wh_public_notify'] ?? '' ) ) as $e ) if ( $e && is_email( $e ) ) $mails[] = strtolower( $e );
        TB_Database::update_setting( 'wh_public_notify', implode( ',', array_unique( $mails ) ) );
        TB_Database::update_setting( 'wh_public_max_hours', (string) max( 1, min( 24, (float) str_replace( ',', '.', (string) ( $_POST['wh_public_max_hours'] ?? 12 ) ) ) ) );
        wp_safe_redirect( add_query_arg( [ 'page' => 'tennis-fees', 'tab' => 'work', 'year' => absint( $_POST['year'] ?? current_time( 'Y' ) ), 'updated' => 1 ], admin_url( 'admin.php' ) ) ); exit;
    }

    // ── Backend: Sammelerfassung ──────────────────────────────────────

    public static function handle_bulk() {
        check_admin_referer( 'tb_add_work_hours_bulk' );
        if ( ! TB_Roles::user_can( 'tb_manage_work_hours' ) ) wp_die( 'Keine Berechtigung' );
        global $wpdb; $t = $wpdb->prefix . 'tb_work_hours';
        $date = sanitize_text_field( wp_unslash( $_POST['date'] ?? '' ) ); $hrs = round( (float) str_replace( ',', '.', (string) ( $_POST['hours'] ?? 0 ) ), 2 );
        $text = trim( sanitize_text_field( wp_unslash( $_POST['description'] ?? '' ) ) );
        $ids  = array_slice( array_unique( array_filter( array_map( 'absint', (array) ( $_POST['member_ids'] ?? [] ) ) ) ), 0, 400 );
        $year = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ? (int) substr( $date, 0, 4 ) : (int) current_time( 'Y' );
        $base = [ 'page' => 'tennis-fees', 'tab' => 'work', 'year' => $year ];
        if ( TB_Bank::fees_locked( $year ) ) { wp_safe_redirect( add_query_arg( $base + [ 'locked' => $year ], admin_url( 'admin.php' ) ) ); exit; }
        if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) || ! strtotime( $date ) || $hrs <= 0 || $hrs > 24 || ! $ids ) { wp_safe_redirect( add_query_arg( $base + [ 'bulk_err' => 1 ], admin_url( 'admin.php' ) ) . '#tb-wh-bulk' ); exit; }
        $cats = TB_Roles::get_helper_member_categories(); $n = 0; $dup = 0; $skip = 0;
        foreach ( $ids as $mid ) {
            $m = $wpdb->get_row( $wpdb->prepare( "SELECT id, category_id FROM {$wpdb->prefix}tb_members WHERE id = %d AND status = 'active'", $mid ) );
            if ( ! $m || ( $cats && ! in_array( (int) $m->category_id, $cats, true ) ) ) { $skip++; continue; }
            if ( $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$t} WHERE member_id = %d AND date = %s AND hours = %f AND description = %s", $mid, $date, $hrs, $text ) ) ) { $dup++; continue; }   // Doppelklick-Schutz
            $wpdb->insert( $t, [ 'member_id' => $mid, 'date' => $date, 'hours' => $hrs, 'description' => $text, 'reference' => 'Sammelerfassung', 'confirmed_by' => get_current_user_id(), 'confirmed_at' => current_time( 'mysql' ) ] );
            $n++;
        }
        if ( class_exists( 'TB_Audit' ) ) TB_Audit::log( 'update', 'member', 0, 'Arbeitsstunden-Sammelerfassung', [ 'Personen' => $n, 'Stunden je Person' => $hrs, 'Datum' => $date, 'Tätigkeit' => $text, 'übersprungen (schon vorhanden)' => $dup ] );
        wp_safe_redirect( add_query_arg( $base + [ 'bulk_ok' => $n, 'bulk_dup' => $dup, 'bulk_skip' => $skip ], admin_url( 'admin.php' ) ) . '#tb-wh-bulk' ); exit;
    }
}
