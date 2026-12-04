<?php
/**
 * TB_Notes – Mitglieds-Notizen, Berichte, Ein-/Austrittsgründe
 */
if ( ! defined( 'ABSPATH' ) ) exit;

class TB_Notes {

    // ── Mitglieds-Notizen ─────────────────────────────────────────

    public static function add( $member_id, $type, $title, $content, $is_private = false ) {
        global $wpdb;
        $wpdb->insert( $wpdb->prefix . 'tb_member_notes', [
            'member_id'  => absint($member_id),
            'type'       => in_array($type, ['note','entry_reason','exit_reason','report','document'], true) ? $type : 'note',
            'title'      => sanitize_text_field($title),
            'content'    => wp_kses_post($content),
            'is_private' => $is_private ? 1 : 0,
            'created_by' => get_current_user_id(),
        ]);
        return $wpdb->insert_id;
    }

    public static function get_for_member( $member_id, $type = null ) {
        global $wpdb;
        $where = 'n.member_id = %d';
        $vals  = [(int)$member_id];
        if ($type) { $where .= ' AND n.type = %s'; $vals[] = $type; }
        return $wpdb->get_results( $wpdb->prepare(
            "SELECT n.*, u.display_name as author
             FROM {$wpdb->prefix}tb_member_notes n
             LEFT JOIN {$wpdb->users} u ON u.ID = n.created_by
             WHERE $where ORDER BY n.created_at DESC",
            $vals
        ));
    }

    public static function delete( $note_id ) {
        global $wpdb;
        $wpdb->delete( $wpdb->prefix . 'tb_member_notes', ['id' => absint($note_id)] );
    }

    public static function update( $note_id, $title, $content ) {
        global $wpdb;
        $wpdb->update( $wpdb->prefix . 'tb_member_notes', [
            'title'   => sanitize_text_field($title),
            'content' => wp_kses_post($content),
        ], ['id' => absint($note_id)] );
    }

    // ── Vereinsberichte ───────────────────────────────────────────

    public static function create_report( $data ) {
        global $wpdb;
        $wpdb->insert( $wpdb->prefix . 'tb_reports', [
            'title'        => sanitize_text_field($data['title'] ?? ''),
            'category'     => sanitize_text_field($data['category'] ?? ''),
            'content'      => wp_kses_post($data['content'] ?? ''),
            'report_date'  => sanitize_text_field($data['report_date'] ?? date('Y-m-d')),
            'is_published' => absint($data['is_published'] ?? 0),
            'created_by'   => get_current_user_id(),
        ]);
        return $wpdb->insert_id;
    }

    public static function update_report( $id, $data ) {
        global $wpdb;
        $wpdb->update( $wpdb->prefix . 'tb_reports', [
            'title'        => sanitize_text_field($data['title'] ?? ''),
            'category'     => sanitize_text_field($data['category'] ?? ''),
            'content'      => wp_kses_post($data['content'] ?? ''),
            'report_date'  => sanitize_text_field($data['report_date'] ?? date('Y-m-d')),
            'is_published' => absint($data['is_published'] ?? 0),
        ], ['id' => absint($id)] );
    }

    public static function get_reports( $args = [] ) {
        global $wpdb;
        $category = $args['category'] ?? '';
        $where    = '1=1';
        $vals     = [];
        if ($category) { $where .= ' AND r.category = %s'; $vals[] = $category; }
        if (!current_user_can('manage_options')) { $where .= ' AND r.is_published = 1'; }
        $sql = "SELECT r.*, u.display_name as author_name
                FROM {$wpdb->prefix}tb_reports r
                LEFT JOIN {$wpdb->users} u ON u.ID = r.created_by
                WHERE $where ORDER BY r.report_date DESC, r.created_at DESC LIMIT 200";
        return empty($vals) ? $wpdb->get_results($sql) : $wpdb->get_results($wpdb->prepare($sql, $vals));
    }

    public static function get_report( $id ) {
        global $wpdb;
        return $wpdb->get_row( $wpdb->prepare(
            "SELECT r.*, u.display_name as author_name
             FROM {$wpdb->prefix}tb_reports r
             LEFT JOIN {$wpdb->users} u ON u.ID = r.created_by
             WHERE r.id = %d", $id
        ));
    }

    public static function delete_report( $id ) {
        global $wpdb;
        $wpdb->delete( $wpdb->prefix . 'tb_reports', ['id' => absint($id)] );
    }

    public static function get_report_categories() {
        global $wpdb;
        $rows = $wpdb->get_col("SELECT DISTINCT category FROM {$wpdb->prefix}tb_reports WHERE category != '' ORDER BY category");
        $defaults = ['Jahresbericht','Vorstandsbericht','Mitgliederversammlung','Turniere','Spielbericht','Sonstiges'];
        return array_unique(array_merge($rows, $defaults));
    }

    // ── Gründe ────────────────────────────────────────────────────

    public static function get_reasons( $type ) {
        global $wpdb;
        return $wpdb->get_col( $wpdb->prepare(
            "SELECT reason FROM {$wpdb->prefix}tb_member_reasons WHERE type = %s ORDER BY reason ASC",
            $type
        ));
    }

    /**
     * Statistik: Ein-/Austritte nach Grund für ein Jahr
     */
    public static function get_entry_exit_stats( $year ) {
        global $wpdb;
        $entries = $wpdb->get_results( $wpdb->prepare(
            "SELECT grund_eintritt as reason, COUNT(*) as count
             FROM {$wpdb->prefix}tb_members
             WHERE YEAR(entry_date) = %d AND grund_eintritt != '' AND grund_eintritt IS NOT NULL
             GROUP BY grund_eintritt ORDER BY count DESC",
            $year
        ));
        $exits = $wpdb->get_results( $wpdb->prepare(
            "SELECT grund_austritt as reason, COUNT(*) as count
             FROM {$wpdb->prefix}tb_members
             WHERE YEAR(exit_date) = %d AND grund_austritt != '' AND grund_austritt IS NOT NULL
             GROUP BY grund_austritt ORDER BY count DESC",
            $year
        ));
        return compact('entries', 'exits');
    }
}
