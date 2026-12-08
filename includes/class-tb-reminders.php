<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Jubiläums- und Geburtstags-Erinnerungen.
 *
 * Läuft täglich per WP-Cron (tb_reminder_cron). Für jede aktive Regel wird
 * geprüft, wessen Jubiläum/Geburtstag GENAU HEUTE in "Tage im Voraus" Tagen
 * ansteht (nicht das ganze Vorlauf-Fenster erneut, nur der exakte Tag) –
 * damit gibt's pro Person und Jahr nur EINE Erinnerungsmail, unabhängig
 * davon, wie viele Tage Vorlauf eingestellt sind. Ein Sende-Log
 * (tb_reminder_log) verhindert zusätzlich Doppelversand, falls der Cron
 * mehrfach am selben Tag läuft.
 *
 * Pro Regel wird eine EINZELNE Sammel-E-Mail an die konfigurierten
 * Empfänger verschickt (nicht eine Mail pro Person), damit bei mehreren
 * Treffern am selben Tag nicht mehrere E-Mails hintereinander eintrudeln.
 */
class TB_Reminders {

    public static function init() {
        add_action( 'tb_reminder_cron', [ __CLASS__, 'run_daily_check' ] );
        // Tägliche Wartung der Mitglieder: vorgemerkte Austritte wirksam setzen.
        add_action( 'tb_reminder_cron', [ 'TB_Members', 'process_planned_exits' ] );
    }

    // ── CRUD für Erinnerungsregeln ───────────────────────────────────

    public static function get_rules( $type = null ) {
        global $wpdb;
        if ( $type ) {
            return $wpdb->get_results( $wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}tb_reminder_rules WHERE type = %s ORDER BY id ASC", $type
            ) );
        }
        return $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}tb_reminder_rules ORDER BY type ASC, id ASC" );
    }

    public static function get_rule( $id ) {
        global $wpdb;
        return $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}tb_reminder_rules WHERE id = %d", $id
        ) );
    }

    public static function save_rule( $data ) {
        global $wpdb;
        $id   = absint( $data['id'] ?? 0 );
        $type = in_array( $data['type'] ?? '', ['anniversary','birthday'], true ) ? $data['type'] : 'birthday';

        $recipients = self::sanitize_recipients( $data['recipients'] ?? '' );
        if ( empty($recipients) ) {
            return new WP_Error( 'no_recipients', __( 'Mindestens eine gültige Empfänger-E-Mail-Adresse ist erforderlich.', 'club-manager' ) );
        }

        $row = [
            'type'         => $type,
            'label'        => sanitize_text_field( $data['label'] ?? '' ) ?: null,
            'is_active'    => ! empty($data['is_active']) ? 1 : 0,
            'years'        => $type === 'anniversary' ? self::sanitize_int_list( $data['years'] ?? [] ) : null,
            'category_ids' => $type === 'birthday'     ? self::sanitize_int_list( $data['category_ids'] ?? [] ) : null,
            'days_before'  => max( 0, absint( $data['days_before'] ?? 14 ) ),
            'recipients'   => implode( ',', $recipients ),
        ];

        if ( $id ) {
            $wpdb->update( $wpdb->prefix . 'tb_reminder_rules', $row, ['id' => $id] );
            return $id;
        }
        $wpdb->insert( $wpdb->prefix . 'tb_reminder_rules', $row );
        return $wpdb->insert_id;
    }

    public static function delete_rule( $id ) {
        global $wpdb;
        $wpdb->delete( $wpdb->prefix . 'tb_reminder_rules', ['id' => absint($id)] );
        $wpdb->delete( $wpdb->prefix . 'tb_reminder_log', ['rule_id' => absint($id)] );
    }

    private static function sanitize_recipients( $raw ) {
        $parts = is_array($raw) ? $raw : preg_split('/[,;\s]+/', (string) $raw);
        $out = [];
        foreach ( $parts as $p ) {
            $p = sanitize_email( trim($p) );
            if ( $p && is_email($p) ) $out[] = $p;
        }
        return array_unique( $out );
    }

    private static function sanitize_int_list( $raw ) {
        $arr = is_array($raw) ? $raw : explode(',', (string) $raw);
        $arr = array_filter( array_map('absint', $arr) );
        return $arr ? implode( ',', $arr ) : null;
    }

    // ── Täglicher Check ───────────────────────────────────────────────

    public static function run_daily_check() {
        if ( ! TB_Modules::enabled( 'members' ) ) return;   // Modul aus → keine Erinnerungen
        $rules = self::get_rules();
        foreach ( $rules as $rule ) {
            if ( ! $rule->is_active ) continue;
            if ( $rule->type === 'anniversary' ) {
                self::check_anniversary_rule( $rule );
            } else {
                self::check_birthday_rule( $rule );
            }
        }
        self::send_birthday_greetings();
    }

    // ── Glückwunsch an die Mitglieder selbst (Standard: AUS) ──────────

    public static function greeting_defaults() {
        return [
            'subject' => 'Alles Gute zum Geburtstag, {vorname}!',
            'body'    => __( "Liebe/r {vorname},\n\nzu deinem Geburtstag wünschen wir dir im Namen des gesamten Vereins alles Gute, Gesundheit und viele schöne Stunden – gern auch auf unserer Anlage.\n\nHerzliche Grüße\n{verein}", 'club-manager' ),
        ];
    }

    public static function greeting_settings() {
        $d    = self::greeting_defaults();
        $cats = array_values( array_filter( array_map( 'absint', explode( ',', (string) TB_Database::get_setting( 'birthday_greeting_categories', '' ) ) ) ) );
        $subject = (string) TB_Database::get_setting( 'birthday_greeting_subject', '' );
        $body    = (string) TB_Database::get_setting( 'birthday_greeting_body', '' );
        return [
            'enabled'    => TB_Modules::enabled( 'birthday_greeting' ),
            'categories' => $cats,
            'subject'    => $subject !== '' ? $subject : $d['subject'],
            'body'       => $body !== '' ? $body : $d['body'],
            'reply_to'   => (string) TB_Database::get_setting( 'birthday_greeting_reply_to', '' ),
        ];
    }

    private static function render_greeting( $tpl, $first, $last, $age ) {
        return strtr( $tpl, [ '{vorname}' => $first, '{nachname}' => $last, '{alter}' => $age ? (string) $age : '', '{verein}' => get_bloginfo( 'name' ) ] );
    }

    private static function greeting_headers( $g ) {
        $h = [ 'Content-Type: text/html; charset=UTF-8' ];
        if ( $g['reply_to'] && is_email( $g['reply_to'] ) ) $h[] = 'Reply-To: ' . $g['reply_to'];
        return $h;
    }

    private static function greeting_html( $text ) {
        return '<div style="font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:1.5">' . nl2br( esc_html( $text ) ) . '</div>';
    }

    /** Aktive Mitglieder mit E-Mail-Adresse, die heute Geburtstag haben (29.02. wird im Nicht-Schaltjahr am 28.02. berücksichtigt). */
    public static function greeting_recipients( $today = null ) {
        global $wpdb;
        $today = $today ?: current_time( 'Y-m-d' );
        $g     = self::greeting_settings();
        $md    = date( 'm-d', strtotime( $today ) );
        $leap  = (bool) date( 'L', strtotime( $today ) );
        $rows  = $wpdb->get_results(
            "SELECT id, first_name, last_name, email, birthdate, category_id FROM {$wpdb->prefix}tb_members
             WHERE status = 'active' AND birthdate IS NOT NULL AND email IS NOT NULL AND email <> ''" );
        $out = [];
        foreach ( $rows as $m ) {
            $bmd = date( 'm-d', strtotime( $m->birthdate ) );
            if ( $bmd !== $md && ! ( ! $leap && $md === '02-28' && $bmd === '02-29' ) ) continue;
            if ( $g['categories'] && ! in_array( (int) $m->category_id, $g['categories'], true ) ) continue;
            if ( ! is_email( $m->email ) ) continue;
            $out[] = $m;
        }
        return $out;
    }

    public static function send_birthday_greetings() {
        $g = self::greeting_settings();
        if ( ! $g['enabled'] ) return 0;
        $year = (int) current_time( 'Y' );
        $sent = 0;
        foreach ( self::greeting_recipients() as $m ) {
            if ( self::already_sent( 0, $m->id, $year ) ) continue;   // rule_id 0 = Glückwunsch an das Mitglied
            $age  = $year - (int) date( 'Y', strtotime( $m->birthdate ) );
            $ok   = wp_mail( $m->email,
                self::render_greeting( $g['subject'], $m->first_name, $m->last_name, $age ),
                self::greeting_html( self::render_greeting( $g['body'], $m->first_name, $m->last_name, $age ) ),
                self::greeting_headers( $g ) );
            if ( $ok ) { self::log_sent( 0, [ $m->id ], $year ); $sent++; }
        }
        return $sent;
    }

    /** Testmail mit Beispielnamen an eine einzelne Adresse (z.B. die des angemeldeten Administrators). */
    public static function send_greeting_test( $to, $first_name = 'Max' ) {
        $g = self::greeting_settings();
        return wp_mail( $to,
            '[Test] ' . self::render_greeting( $g['subject'], $first_name, 'Mustermann', 30 ),
            self::greeting_html( self::render_greeting( $g['body'], $first_name, 'Mustermann', 30 ) ),
            self::greeting_headers( $g ) );
    }

    private static function check_anniversary_rule( $rule ) {
        global $wpdb;
        $years_wanted = array_filter( array_map('absint', explode(',', (string) $rule->years)) );
        if ( empty($years_wanted) ) return;

        $today = new DateTime('today');
        $members = $wpdb->get_results(
            "SELECT id, first_name, last_name, entry_date FROM {$wpdb->prefix}tb_members
             WHERE status = 'active' AND entry_date IS NOT NULL"
        );

        $hits = [];
        foreach ( $members as $m ) {
            try {
                $entry = new DateTime( $m->entry_date );
            } catch ( Exception $e ) { continue; }

            $years_since = (int) $today->format('Y') - (int) $entry->format('Y');
            if ( ! in_array( $years_since, $years_wanted, true ) ) continue;

            // Jubiläumstag in DIESEM Jahr (Monat/Tag vom Eintritt, aktuelles Jahr).
            $anniversary_this_year = self::same_month_day_this_year( $entry, $today );
            $target_date = ( clone $anniversary_this_year )->modify( '-' . (int) $rule->days_before . ' days' );

            if ( $target_date->format('Y-m-d') !== $today->format('Y-m-d') ) continue;
            if ( self::already_sent( $rule->id, $m->id, (int) $today->format('Y') ) ) continue;

            $hits[] = (object) [
                'id'         => $m->id,
                'name'       => trim( $m->first_name . ' ' . $m->last_name ),
                'years'      => $years_since,
                'event_date' => $anniversary_this_year->format('d.m.Y'),
            ];
        }

        if ( $hits ) self::send_anniversary_digest( $rule, $hits );
    }

    private static function check_birthday_rule( $rule ) {
        global $wpdb;
        $cat_ids = array_filter( array_map('absint', explode(',', (string) $rule->category_ids)) );

        $sql = "SELECT id, first_name, last_name, birthdate FROM {$wpdb->prefix}tb_members
                WHERE status = 'active' AND birthdate IS NOT NULL";
        $vals = [];
        if ( $cat_ids ) {
            $placeholders = implode( ',', array_fill(0, count($cat_ids), '%d') );
            $sql .= " AND category_id IN ($placeholders)";
            $vals = $cat_ids;
        }
        $members = $vals ? $wpdb->get_results( $wpdb->prepare($sql, $vals) ) : $wpdb->get_results($sql);

        $today = new DateTime('today');
        $hits = [];
        foreach ( $members as $m ) {
            try {
                $birth = new DateTime( $m->birthdate );
            } catch ( Exception $e ) { continue; }

            $birthday_this_year = self::same_month_day_this_year( $birth, $today );
            $target_date = ( clone $birthday_this_year )->modify( '-' . (int) $rule->days_before . ' days' );

            if ( $target_date->format('Y-m-d') !== $today->format('Y-m-d') ) continue;
            if ( self::already_sent( $rule->id, $m->id, (int) $today->format('Y') ) ) continue;

            $age = (int) $today->format('Y') - (int) $birth->format('Y');
            $hits[] = (object) [
                'id'         => $m->id,
                'name'       => trim( $m->first_name . ' ' . $m->last_name ),
                'age'        => $age,
                'event_date' => $birthday_this_year->format('d.m.Y'),
            ];
        }

        if ( $hits ) self::send_birthday_digest( $rule, $hits );
    }

    /**
     * Gibt Monat/Tag von $date, aber im Jahr von $reference zurück – für den
     * 29. Februar in einem Nicht-Schaltjahr rutscht PHP automatisch auf den
     * 1. März, was als Näherung bewusst in Kauf genommen wird.
     */
    private static function same_month_day_this_year( DateTime $date, DateTime $reference ) {
        $result = clone $reference;
        $result->setDate( (int) $reference->format('Y'), (int) $date->format('m'), (int) $date->format('d') );
        $result->setTime(0, 0, 0);
        return $result;
    }

    private static function already_sent( $rule_id, $member_id, $year ) {
        global $wpdb;
        return (bool) $wpdb->get_var( $wpdb->prepare(
            "SELECT id FROM {$wpdb->prefix}tb_reminder_log WHERE rule_id = %d AND member_id = %d AND reminder_year = %d",
            $rule_id, $member_id, $year
        ) );
    }

    private static function log_sent( $rule_id, $member_ids, $year ) {
        global $wpdb;
        foreach ( $member_ids as $mid ) {
            $wpdb->query( $wpdb->prepare(
                "INSERT IGNORE INTO {$wpdb->prefix}tb_reminder_log (rule_id, member_id, reminder_year) VALUES (%d, %d, %d)",
                $rule_id, $mid, $year
            ) );
        }
    }

    private static function send_anniversary_digest( $rule, $hits ) {
        $club = get_bloginfo('name');
        $subject = sprintf( __( '🎉 Mitgliedschafts-Jubiläen in %d Tagen – %s', 'club-manager' ), (int) $rule->days_before, $club );

        $rows = '';
        foreach ( $hits as $h ) {
            $rows .= sprintf(
                '<tr><td style="padding:4px 12px 4px 0">%s</td><td style="padding:4px 12px 4px 0"><strong>%d Jahre</strong></td><td style="padding:4px 0">%s</td></tr>',
                esc_html($h->name), $h->years, esc_html($h->event_date)
            );
        }
        $body = sprintf( __( "<p>Folgende Mitglieder haben in %1$s Tagen ein Mitgliedschafts-Jubiläum:</p>", 'club-manager' ), $rule->days_before )
              . "<table>{$rows}</table>"
              . __( '<p style="color:#888;font-size:12px">Diese Erinnerung wurde automatisch vom Club Manager gesendet.</p>', 'club-manager' );

        $recipients = explode( ',', $rule->recipients );
        TB_Mailer::send_and_archive( implode(',', $recipients), $subject, $body );
        self::log_sent( $rule->id, wp_list_pluck($hits, 'id'), (int) (new DateTime('today'))->format('Y') );
    }

    private static function send_birthday_digest( $rule, $hits ) {
        $club  = get_bloginfo('name');
        $label = $rule->label ? " ({$rule->label})" : '';
        $subject = sprintf( '🎂 Geburtstage in %d Tagen%s – %s', (int) $rule->days_before, $label, $club );

        $rows = '';
        foreach ( $hits as $h ) {
            $rows .= sprintf(
                '<tr><td style="padding:4px 12px 4px 0">%s</td><td style="padding:4px 12px 4px 0">wird <strong>%d</strong></td><td style="padding:4px 0">%s</td></tr>',
                esc_html($h->name), $h->age, esc_html($h->event_date)
            );
        }
        $body = "<p>Folgende Mitglieder haben in {$rule->days_before} Tagen Geburtstag:</p>"
              . "<table>{$rows}</table>"
              . __( '<p style="color:#888;font-size:12px">Diese Erinnerung wurde automatisch vom Club Manager gesendet.</p>', 'club-manager' );

        $recipients = explode( ',', $rule->recipients );
        TB_Mailer::send_and_archive( implode(',', $recipients), $subject, $body );
        self::log_sent( $rule->id, wp_list_pluck($hits, 'id'), (int) (new DateTime('today'))->format('Y') );
    }
}
