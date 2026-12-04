<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Änderungsprotokoll: wer hat wann was an Mitgliedern, Buchungen, Serien,
 * Sperrzeiten und Helfer-Rechten geändert.
 *
 * Datenschutz: Bankdaten (IBAN, BIC, Kontoinhaber, SEPA-Mandat) werden NIE
 * mit Werten protokolliert, nur als "geändert". Einträge werden nach 24 Monaten
 * automatisch gelöscht (täglicher Cleanup-Job).
 */
class TB_Audit {

    const RETENTION_MONTHS = 24;

    private static $member_labels = [
        'first_name' => 'Vorname', 'last_name' => 'Nachname', 'email' => 'E-Mail', 'email2' => '2. E-Mail',
        'phone' => 'Telefon', 'mobile' => 'Mobil', 'street' => 'Straße', 'zip' => 'PLZ', 'city' => 'Ort',
        'birthdate' => 'Geburtsdatum', 'gender' => 'Geschlecht', 'category_id' => 'Kategorie', 'group_id' => 'Gruppe',
        'status' => 'Status', 'entry_date' => 'Eintrittsdatum', 'exit_date' => 'Austrittsdatum',
        'cancellation_date' => 'Kündigung eingegangen am', 'planned_exit_date' => 'Geplanter Austritt', 'entry_reason' => 'Eintrittsgrund', 'exit_reason' => 'Austrittsgrund', 'member_number' => 'Mitgliedsnummer',
        'notes' => 'Notizen', 'paid_via_member_id' => 'Bezahlt über (Mitglieds-ID)', 'is_dual_membership' => 'Zweitmitgliedschaft', 'fee_override' => 'Beitrag individuell (Betrag, 0 = befreit)', 'fee_override_until' => 'Beitrag individuell bis Jahr', 'fee_override_reason' => 'Beitrag individuell: Grund', 'work_override' => 'Arbeitsdienst individuell (Stunden, 0 = befreit)', 'work_override_until' => 'Arbeitsdienst individuell bis Jahr', 'work_override_reason' => 'Arbeitsdienst individuell: Grund',
        'membership_type' => 'Mitgliedschaftsart', 'iban' => 'Bankverbindung (IBAN)', 'bic' => 'BIC',
        'account_holder' => 'Kontoinhaber', 'sepa_mandate' => 'SEPA-Mandat', 'sepa_signed' => 'SEPA unterschrieben am',
    ];
    private static $sensitive = ['iban', 'bic', 'account_holder', 'sepa_mandate', 'sepa_signed'];

    public static function action_label( $a ) {
        return [
            'create' => '➕ Angelegt', 'update' => '✏️ Geändert', 'delete' => '🗑 Gelöscht',
            'exit' => '🚪 Austritt', 'exit_planned' => '📅 Austritt vorgemerkt', 'anonymize' => '🔒 Anonymisiert', 'export' => '📄 Datenauskunft', 'deactivate' => '⏸ Deaktiviert', 'cancel' => '🚫 Storniert',
            'permissions' => '🔐 Rechte geändert', 'revoke' => '🔐 Helfer entfernt',
        ][ $a ] ?? esc_html( $a );
    }

    public static function type_label( $t ) {
        return [
            'member' => 'Mitglied', 'booking' => 'Buchung', 'donation' => 'Spende', 'meter' => 'Zählerstand', 'receipt' => 'Zuwendungsbestätigung', 'agreement' => 'Ehrenamtspauschale', 'recurring' => 'Serie',
            'blocked' => 'Sperrzeit', 'helper' => 'Helfer', 'defect' => 'Mangel', 'inventory' => 'Inventar', 'minutes' => 'Protokoll', 'document' => 'Vereinsdokument', 'settings' => 'Einstellungen', 'login' => 'Anmeldung',
        ][ $t ] ?? $t;
    }

    public static function member_field_label( $key ) {
        return self::$member_labels[ $key ] ?? $key;
    }

    public static function log( $action, $type, $object_id, $label = '', $details = null ) {
        global $wpdb;
        $uid  = get_current_user_id();
        $user = $uid ? get_userdata( $uid ) : null;
        $wpdb->insert( $wpdb->prefix . 'tb_audit_log', [
            'user_id'      => $uid ?: null,
            'user_name'    => $user ? $user->display_name . ' (' . $user->user_login . ')' : 'System / öffentlich',
            'action'       => sanitize_key( $action ),
            'object_type'  => sanitize_key( $type ),
            'object_id'    => $object_id ? absint( $object_id ) : null,
            'object_label' => mb_substr( (string) $label, 0, 190 ),
            'details'      => $details ? wp_json_encode( $details, JSON_UNESCAPED_UNICODE ) : null,
        ] );
    }

    /**
     * Vergleicht den alten Mitgliedsdatensatz mit den neuen (unverschlüsselten)
     * Werten und liefert nur tatsächliche Änderungen: Feld => [alt, neu].
     * Sensible Felder nur als "geändert", ohne Werte.
     */
    public static function diff_member( $old, array $new ) {
        global $wpdb;
        $old = (array) $old;
        $changes = [];
        foreach ( $new as $key => $val ) {
            if ( ! array_key_exists( $key, $old ) ) continue;
            $o = (string) ( $old[ $key ] ?? '' );
            $n = (string) ( $val ?? '' );
            if ( $o === $n ) continue;
            $label = self::$member_labels[ $key ] ?? $key;
            if ( in_array( $key, self::$sensitive, true ) ) {
                if ( $n !== '' ) $changes[ $label ] = 'geändert';
                continue;
            }
            if ( $key === 'category_id' ) {
                $o = (string) $wpdb->get_var( $wpdb->prepare( "SELECT name FROM {$wpdb->prefix}tb_member_categories WHERE id = %d", (int) $o ) ) ?: $o;
                $n = (string) $wpdb->get_var( $wpdb->prepare( "SELECT name FROM {$wpdb->prefix}tb_member_categories WHERE id = %d", (int) $n ) ) ?: $n;
            } elseif ( $key === 'group_id' ) {
                $o = (string) $wpdb->get_var( $wpdb->prepare( "SELECT name FROM {$wpdb->prefix}tb_member_groups WHERE id = %d", (int) $o ) ) ?: $o;
                $n = (string) $wpdb->get_var( $wpdb->prepare( "SELECT name FROM {$wpdb->prefix}tb_member_groups WHERE id = %d", (int) $n ) ) ?: $n;
            }
            $changes[ $label ] = [ $o, $n ];
        }
        return $changes;
    }

    /** Allgemeiner Vergleich zweier Objekte anhand einer Feld=>Label-Liste. */
    public static function diff_objects( $old, $new, array $fields ) {
        $changes = [];
        foreach ( $fields as $key => $label ) {
            $o = (string) ( $old->$key ?? '' );
            $n = (string) ( $new->$key ?? '' );
            if ( $o !== $n ) $changes[ $label ] = [ $o, $n ];
        }
        return $changes;
    }

    public static function booking_label( $b ) {
        if ( ! $b ) return '';
        return sprintf( '#%d %s %s %s', $b->id ?? 0, ! empty($b->booking_date) ? date_i18n('d.m.Y', strtotime($b->booking_date)) : '',
            ! empty($b->start_time) ? substr($b->start_time, 0, 5) : '', $b->guest_name ?? '' );
    }

    public static function query( $args = [] ) {
        global $wpdb;
        $where = '1=1'; $vals = [];
        if ( ! empty($args['object_type']) ) { $where .= ' AND object_type = %s'; $vals[] = $args['object_type']; }
        if ( ! empty($args['object_id']) )   { $where .= ' AND object_id = %d';   $vals[] = absint($args['object_id']); }
        if ( ! empty($args['user_id']) )     { $where .= ' AND user_id = %d';     $vals[] = absint($args['user_id']); }
        if ( ! empty($args['search']) ) {
            $like = '%' . $wpdb->esc_like( $args['search'] ) . '%';
            $where .= ' AND (object_label LIKE %s OR details LIKE %s)'; $vals[] = $like; $vals[] = $like;
        }
        $per_page = max(1, (int) ($args['per_page'] ?? 50));
        $offset   = max(0, (int) ($args['offset'] ?? 0));

        $table = $wpdb->prefix . 'tb_audit_log';
        $total_sql = "SELECT COUNT(*) FROM {$table} WHERE {$where}";
        $rows_sql  = "SELECT * FROM {$table} WHERE {$where} ORDER BY id DESC LIMIT %d OFFSET %d";
        $total = (int) ( $vals ? $wpdb->get_var( $wpdb->prepare( $total_sql, $vals ) ) : $wpdb->get_var( $total_sql ) );
        $rows  = $wpdb->get_results( $wpdb->prepare( $rows_sql, array_merge( $vals, [ $per_page, $offset ] ) ) );
        return [ 'total' => $total, 'rows' => $rows ];
    }

    public static function purge( $months = self::RETENTION_MONTHS ) {
        global $wpdb;
        $cutoff = date( 'Y-m-d H:i:s', strtotime( "-{$months} months" ) );
        $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->prefix}tb_audit_log WHERE created_at < %s", $cutoff ) );
    }
}
