<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Öffentliche Seiten per Link (Dienstpläne, Veranstaltungen, Getränke-Erfassung) – zentrale Darstellung.
 * Standard: schlichte, eigenständige Seite. Optional (Einstellung unter Verwaltung → Module): im Design der Website.
 * Dafür gibt es eine WordPress-Seite mit dem Shortcode [club_page]; alle Links zeigen dann auf diese Seite.
 * Die Module verarbeiten Formulare/Weiterleitungen weiterhin in template_redirect und übergeben den fertigen
 * Inhalt an emit(); der Shortcode gibt ihn innerhalb des Themes aus. Ist die Seite nicht erreichbar, bleibt es bei der Standardansicht.
 */
class TB_Frontend {

    private static $out = null;
    private static $shown = false;   // Inhalt wurde schon über den Shortcode ausgegeben (the_content läuft erst danach)
    const PARAMS = [ 'tb_shifts', 'tb_event', 'tb_events', 'tb_tab' ];

    public static function init() {
        add_shortcode( 'club_page',  [ __CLASS__, 'shortcode' ] );
        add_shortcode( 'club_event', [ __CLASS__, 'shortcode' ] );   // Kurzname aus Version 2.85.3
        add_filter( 'wp_robots',     [ __CLASS__, 'robots' ] );
        add_filter( 'the_content',   [ __CLASS__, 'append' ], 20 );   // Seite ohne Shortcode (z. B. Seitenbaukasten): Inhalt anhängen
        add_action( 'admin_post_tb_frontend', [ __CLASS__, 'handle' ] );
    }

    // ── Einstellungen ────────────────────────────────────────────────────

    public static function on()       { return TB_Database::get_setting( 'frontend_theme', TB_Database::get_setting( 'events_theme', '0' ) ) === '1'; }
    public static function page_url() { $u = trim( (string) TB_Database::get_setting( 'frontend_page_url', '' ) ); return $u !== '' ? $u : trim( (string) TB_Database::get_setting( 'events_page_url', '' ) ); }
    /** Basisadresse für alle öffentlichen Links. */
    public static function base()     { $u = self::on() ? self::page_url() : ''; return $u !== '' ? $u : home_url( '/' ); }
    public static function url( $param, $token, array $more = [] ) { return add_query_arg( array_merge( [ $param => $token ], $more ), self::base() ); }
    /** Für GET-Formulare: Adresse ohne Query und die vorhandenen Query-Teile als versteckte Felder. */
    public static function form_action() { return strtok( self::base(), '?' ); }
    public static function hidden() {
        $q = (string) wp_parse_url( self::base(), PHP_URL_QUERY ); if ( $q === '' ) return ''; parse_str( $q, $a ); $o = '';
        foreach ( $a as $k => $v ) if ( is_scalar( $v ) ) $o .= '<input type="hidden" name="' . esc_attr( $k ) . '" value="' . esc_attr( $v ) . '">';
        return $o;
    }
    const OTHER = [ 'tennis_helfer', 'club_helper', 'tennis_mitgliederbereich', 'club_portal', 'tennis_arbeitsstunden', 'club_hours', 'tennis_mangel', 'club_defects', 'tennis_booking', 'club_booking', 'clubhouse_booking', 'my_bookings', 'tennis_kalender', 'club_calendar', 'tennis_beitritt', 'club_join', 'club_shifts' ];
    /** Enthält der Text andere Club-Manager-Bereiche (Helfer-Bereich, Mitgliederbereich …)? Dann ist es keine Seite für die Link-Seiten. */
    public static function has_other( $content ) { foreach ( self::OTHER as $sc ) if ( has_shortcode( (string) $content, $sc ) ) return true; return false; }
    /** ID der eingestellten Website-Seite (0 = nicht gefunden). */
    public static function page_id() { $u = self::page_url(); return $u !== '' ? (int) url_to_postid( $u ) : 0; }
    /** Eingestellte Seite brauchbar? (gefunden und ohne andere Club-Manager-Bereiche) */
    public static function has_tag( $content ) { return has_shortcode( (string) $content, 'club_page' ) || has_shortcode( (string) $content, 'club_event' ); }
    public static function usable() { $id = self::page_id(); $p = $id ? get_post( $id ) : null; return $p && ( self::has_tag( $p->post_content ) || ! self::has_other( $p->post_content ) ); }
    /** Zeigt die aktuelle Anfrage die eingestellte Seite? */
    private static function theme_page() {
        if ( ! self::on() || ! is_singular() ) return false; $post = get_post(); if ( ! $post ) return false;
        if ( self::has_tag( $post->post_content ) ) return true;   // Shortcode ausdrücklich gesetzt: darf neben anderen Bereichen stehen (z. B. Kalender)
        return ! self::has_other( $post->post_content ) && self::page_id() && (int) $post->ID === self::page_id();
    }

    // ── Ausgabe ──────────────────────────────────────────────────────────

    private static function css( $s ) {
        return $s . ' .card{background:#fff;border:1px solid #dcdcde;border-radius:10px;padding:14px 18px;margin:10px 0;color:#1d2327}'
            . $s . ' .btn{display:block;width:100%;box-sizing:border-box;background:#2e7d32;color:#fff;border:0;border-radius:10px;padding:15px;font-size:18px;margin:8px 0;cursor:pointer;text-align:center;text-decoration:none}'
            . $s . ' .btn.no{background:#fff;color:#b32d2e;border:2px solid #b32d2e}' . $s . ' .btn.alt{background:#fff;color:#2271b1;border:2px solid #2271b1}'
            . $s . ' .in{width:100%;box-sizing:border-box;padding:12px;border:1px solid #8c8f94;border-radius:10px;font-size:17px;margin:5px 0}'
            . $s . ' .tile{display:flex;align-items:center;justify-content:space-between;gap:10px;background:#fff;border:1px solid #dcdcde;border-radius:10px;padding:10px 14px;margin:8px 0;font-size:18px;color:#1d2327}'
            . $s . ' .tile input{width:64px;font-size:20px;text-align:center;padding:8px;border:1px solid #8c8f94;border-radius:8px}'
            . $s . ' .err{background:#fcf0f1;border-left:4px solid #b32d2e;padding:10px 14px;border-radius:6px;margin:8px 0;color:#1d2327}' . $s . ' .ok{background:#edfaef;border-left:4px solid #1a7f37;padding:10px 14px;border-radius:6px;margin:8px 0;color:#1d2327}';
    }

    /** „Zurück“-Link zur Website-Seite (nur im Website-Design, sonst leer). */
    public static function back_link( $label = '' ) {
        if ( $label === '' ) $label = __( '← Zurück zur Übersicht', 'club-manager' );
        if ( ! self::on() || ! self::usable() ) return '';
        return '<p style="margin:0 0 10px"><a href="' . esc_url( self::page_url() ) . '" style="text-decoration:none">' . esc_html( $label ) . '</a></p>';
    }
    /** Fertige Seite ausgeben: im Website-Design (Shortcode übernimmt) oder als schlichte Standardseite (beendet die Anfrage). */
    public static function emit( $title, $inner, $max = 640 ) {
        // Alter Link (z. B. Startseite statt eingestellter Seite): auf die Website-Seite umleiten, damit das Design greift
        if ( self::on() && ! self::theme_page() && self::usable() && ( $_SERVER['REQUEST_METHOD'] ?? '' ) === 'GET' ) {
            $cur = untrailingslashit( (string) wp_parse_url( home_url( add_query_arg( [] ) ), PHP_URL_PATH ) ); $tgt = untrailingslashit( (string) wp_parse_url( self::page_url(), PHP_URL_PATH ) );
            if ( $cur !== $tgt ) { $args = []; foreach ( $_GET as $k => $v ) if ( is_scalar( $v ) && ( in_array( $k, self::PARAMS, true ) || in_array( $k, [ 'r', 'ok', 'cancel', 'm', 'q', 'g', 'done', 'undone' ], true ) ) ) $args[ sanitize_key( $k ) ] = sanitize_text_field( wp_unslash( $v ) ); wp_safe_redirect( add_query_arg( $args, self::page_url() ) ); exit; }
        }
        if ( self::theme_page() ) { self::$out = '<style>' . self::css( '.tbe-pub' ) . '</style><div class="tbe-pub" style="max-width:' . (int) $max . 'px;margin:0 auto">' . $inner . '</div>'; return; }
        echo '<!DOCTYPE html><html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>' . esc_html( $title ) . '</title>'
           . '<style>body{font-family:system-ui,-apple-system,Segoe UI,Roboto,sans-serif;background:#f4f6f8;margin:0;color:#1d2327}.wrap{margin:0 auto;padding:16px;max-width:' . (int) $max . 'px}' . self::css( '' ) . '</style></head><body><div class="wrap">'
           . '<p style="margin:6px 0;color:#646970">' . esc_html( wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) ) . '</p>' . $inner . '</div></body></html>';
        exit;
    }
    public static function shortcode() {
        if ( self::$out !== null ) { self::$shown = true; return self::$out; }
        // Ohne Link-Aufruf: kommende Veranstaltungen mit öffentlicher Anmeldung als Liste (passt z. B. unter einen Kalender)
        $list = TB_Events::active() ? TB_Events::public_upcoming() : [];
        if ( ! $list ) return '';
        $o = '<style>' . self::css( '.tbe-pub' ) . '</style><div class="tbe-pub"><h3 style="margin:0 0 6px">Veranstaltungen</h3>';
        foreach ( $list as $ev ) $o .= '<div class="card"><strong>' . esc_html( $ev->title ) . '</strong><br>' . esc_html( TB_Events::when( $ev ) . ( $ev->location ? ' · ' . $ev->location : '' ) ) . '<br><a class="btn" style="display:inline-block;width:auto;padding:8px 16px;font-size:15px;margin:8px 0 0" href="' . esc_url( TB_Events::public_link( $ev ) ) . '">Infos &amp; Anmeldung</a></div>';
        return $o . '</div>';
    }
    public static function append( $content ) {
        if ( self::$out === null || self::$shown || ! in_the_loop() || ! is_main_query() || ! self::theme_page() ) return $content;
        if ( self::has_tag( $content ) ) return $content;
        $o = self::$out; self::$out = null; return $content . $o;
    }
    public static function robots( $r ) { foreach ( self::PARAMS as $p ) if ( isset( $_GET[ $p ] ) ) { $r['noindex'] = true; $r['nofollow'] = true; } return $r; }

    // ── Einstellung speichern / Seite anlegen (nur Administratoren) ──────

    public static function handle() {
        if ( ! current_user_can( 'administrator' ) ) wp_die( 'Keine Berechtigung.', '', [ 'response' => 403 ] );
        check_admin_referer( 'tb_frontend' ); $back = admin_url( 'admin.php?page=tennis-modules' ); $op = sanitize_key( $_POST['op'] ?? '' );
        if ( $op === 'make' ) {
            $id = wp_insert_post( [ 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Anmeldung & Termine', 'post_content' => '[club_page]' ], true );
            if ( is_wp_error( $id ) ) { wp_safe_redirect( add_query_arg( 'fe_err', 1, $back ) . '#tb-frontend' ); exit; }
            TB_Database::update_setting( 'frontend_theme', '1' ); TB_Database::update_setting( 'frontend_page_url', get_permalink( $id ) );
        } else {
            TB_Database::update_setting( 'frontend_theme', ! empty( $_POST['theme'] ) ? '1' : '0' ); TB_Database::update_setting( 'frontend_page_url', esc_url_raw( trim( (string) wp_unslash( $_POST['page_url'] ?? '' ) ) ) );
        }
        wp_safe_redirect( add_query_arg( 'fe_ok', 1, $back ) . '#tb-frontend' ); exit;
    }
}
