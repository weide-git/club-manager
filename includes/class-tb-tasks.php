<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Aufgabenliste für Helfer (Modul „tasks“, Standard aus).
 * Der Vorstand legt Aufgaben an (Titel, optional Notiz, Fälligkeit, Zuständige/r als Freitext).
 * Im Helfer-Bereich (Modul „ha_tasks“) sehen angemeldete Helfer die offenen Aufgaben und haken sie ab.
 * Alle Angaben außer dem Titel sind freiwillig.
 */
class TB_Tasks {

    public static function active()    { return TB_Modules::enabled( 'tasks' ); }
    public static function ha_active() { return self::active() && TB_Modules::enabled( 'ha_tasks' ); }
    public static function can()       { return self::active() && ( current_user_can( 'administrator' ) || TB_Roles::user_can( 'tb_manage_work_hours' ) ); }
    private static function t() { global $wpdb; return $wpdb->prefix . 'tb_tasks'; }

    public static function init() {
        add_action( 'admin_post_tb_task',         [ __CLASS__, 'handle' ] );
        add_action( 'admin_post_tb_ha_task_done', [ __CLASS__, 'ha_done' ] );
    }

    // ── Daten ────────────────────────────────────────────────────────────
    public static function open_tasks() {
        global $wpdb;
        return (array) $wpdb->get_results( "SELECT * FROM " . self::t() . " WHERE status = 'open' ORDER BY (due_date IS NULL), due_date, id" );
    }
    public static function done_tasks( $limit = 30 ) {
        global $wpdb;
        return (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM " . self::t() . " WHERE status = 'done' ORDER BY done_at DESC LIMIT %d", (int) $limit ) );
    }
    public static function open_count() { global $wpdb; return (int) $wpdb->get_var( "SELECT COUNT(*) FROM " . self::t() . " WHERE status = 'open'" ); }
    public static function overdue_count() { global $wpdb; return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM " . self::t() . " WHERE status = 'open' AND due_date IS NOT NULL AND due_date < %s", current_time( 'Y-m-d' ) ) ); }

    private static function back( array $args = [] ) { wp_safe_redirect( add_query_arg( array_merge( [ 'page' => 'tennis-tasks' ], $args ), admin_url( 'admin.php' ) ) ); exit; }

    // ── Backend-Aktionen ─────────────────────────────────────────────────
    public static function handle() {
        check_admin_referer( 'tb_task' );
        if ( ! self::can() ) wp_die( 'Keine Berechtigung' );
        global $wpdb; $t = self::t(); $op = sanitize_key( $_POST['op'] ?? '' ); $id = absint( $_POST['id'] ?? 0 );
        $due = sanitize_text_field( wp_unslash( $_POST['due_date'] ?? '' ) ); $due = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $due ) ? $due : null;
        if ( $op === 'add' || $op === 'save' ) {
            $title = trim( sanitize_text_field( wp_unslash( $_POST['title'] ?? '' ) ) );
            if ( $title === '' ) self::back( [ 'err' => rawurlencode( 'Bitte einen Titel eintragen.' ) ] );
            $d = [ 'title' => mb_substr( $title, 0, 200 ), 'note' => sanitize_textarea_field( wp_unslash( $_POST['note'] ?? '' ) ), 'due_date' => $due,
                   'assignee' => mb_substr( sanitize_text_field( wp_unslash( $_POST['assignee'] ?? '' ) ), 0, 120 ) ];
            if ( $op === 'add' ) { $wpdb->insert( $t, $d + [ 'status' => 'open', 'created_at' => current_time( 'mysql' ) ] ); }
            elseif ( $id ) { $wpdb->update( $t, $d, [ 'id' => $id ] ); }
        } elseif ( $op === 'done' && $id ) {
            $wpdb->update( $t, [ 'status' => 'done', 'done_by' => wp_get_current_user()->display_name, 'done_at' => current_time( 'mysql' ) ], [ 'id' => $id, 'status' => 'open' ] );
        } elseif ( $op === 'reopen' && $id ) {
            $wpdb->update( $t, [ 'status' => 'open', 'done_by' => '', 'done_at' => null ], [ 'id' => $id ] );
        } elseif ( $op === 'delete' && $id ) {
            $wpdb->delete( $t, [ 'id' => $id ] );
        } elseif ( $op === 'clear_done' ) {
            $wpdb->query( "DELETE FROM {$t} WHERE status = 'done'" );
        }
        self::back( [ 'ok' => 1 ] );
    }

    // ── Helfer-Bereich ───────────────────────────────────────────────────
    /** Kachel-Inhalt „Aufgaben“ im Helfer-Bereich. */
    public static function ha_view( $top, $flash ) {
        $h = $top . $flash . '<h2 class="tbha-h">' . esc_html__( 'Aufgaben', 'club-manager' ) . '</h2>';
        $rows = self::open_tasks(); $today = current_time( 'Y-m-d' );
        if ( ! $rows ) return $h . '<div class="tbha-card"><p>' . esc_html__( 'Zurzeit gibt es keine offenen Aufgaben. Danke!', 'club-manager' ) . '</p></div>';
        foreach ( $rows as $r ) {
            $late = $r->due_date && $r->due_date < $today;
            $h .= '<div class="tbha-card"' . ( $late ? ' style="border-color:#d63638"' : '' ) . '><p><strong>' . esc_html( $r->title ) . '</strong></p>';
            $meta = [];
            if ( $r->due_date ) $meta[] = ( $late ? '⚠ ' : '' ) . sprintf( __( 'bis %s', 'club-manager' ), mysql2date( 'd.m.Y', $r->due_date ) );
            if ( $r->assignee !== '' ) $meta[] = sprintf( __( 'zuständig: %s', 'club-manager' ), $r->assignee );
            if ( $meta ) $h .= '<p class="tbha-small">' . esc_html( implode( ' · ', $meta ) ) . '</p>';
            if ( $r->note !== '' ) $h .= '<p>' . nl2br( esc_html( $r->note ) ) . '</p>';
            $h .= '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">' . wp_nonce_field( 'tb_ha_task_done', '_wpnonce', true, false )
                . '<input type="hidden" name="action" value="tb_ha_task_done"><input type="hidden" name="id" value="' . (int) $r->id . '">'
                . '<button class="tbha-btn" type="submit">✓ ' . esc_html__( 'Erledigt', 'club-manager' ) . '</button></form></div>';
        }
        return $h;
    }

    public static function ha_done() {
        $back = TB_Helper_Area::return_url( [ 'tb_ha' => 'tasks' ] ) ?: home_url( '/' );
        check_admin_referer( 'tb_ha_task_done' );
        if ( ! is_user_logged_in() || ! self::ha_active() ) wp_die( 'Nicht verfügbar.', '', [ 'response' => 403 ] );
        global $wpdb; $u = wp_get_current_user();
        $wpdb->update( self::t(), [ 'status' => 'done', 'done_by' => $u->display_name, 'done_at' => current_time( 'mysql' ) ], [ 'id' => absint( $_POST['id'] ?? 0 ), 'status' => 'open' ] );
        wp_safe_redirect( add_query_arg( 'msg', rawurlencode( __( 'Danke, die Aufgabe ist abgehakt.', 'club-manager' ) ), $back ) ); exit;
    }
}
