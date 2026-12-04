<?php
/**
 * TB_Bulk_Email – E-Mail an (gefilterte) Mitglieder, mit Bildern/Anhängen
 * und Batch-Versand samt Fortschritts-Tracking, damit ein Versand an viele
 * Empfänger nicht an PHP-Zeitlimits scheitert.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

class TB_Bulk_Email {

    /**
     * Ermittelt die Empfängerliste anhand derselben Filter wie die
     * Mitgliederliste (Status/Kategorie/generischer Feld-Filter), aber nur
     * Mitglieder mit einer gültigen, nicht-leeren E-Mail-Adresse.
     */
    public static function get_recipients( $args = [] ) {
        $members = TB_Members::get_list( array_merge( $args, [ 'limit' => 9999 ] ) );
        $recipients = [];
        foreach ( $members as $m ) {
            if ( ! empty( $m->email ) && is_email( $m->email ) ) {
                // Zweite E-Mail-Adresse (z.B. zweiter Elternteil bei einem
                // Kind/Jugendlichen) wird immer mit angeschrieben, falls
                // hinterlegt – als zusätzlicher "To"-Empfänger derselben
                // Mail. wp_mail() akzeptiert dafür nativ eine kommagetrennte
                // Adressliste, daher genügt es, sie hier zusammenzuführen.
                $to = $m->email;
                if ( ! empty( $m->email2 ) && is_email( $m->email2 ) && strtolower($m->email2) !== strtolower($m->email) ) {
                    $to .= ',' . $m->email2;
                }
                $recipients[] = [
                    'member_id' => $m->id,
                    'email'     => $to,
                    'name'      => trim( $m->first_name . ' ' . $m->last_name ),
                ];
            }
        }
        return $recipients;
    }

    /**
     * Legt eine neue Kampagne an (Status "draft") und speichert die
     * Empfängerliste als einzelne "pending"-Datensätze. Der eigentliche
     * Versand passiert erst über send_batch(), aufgerufen per AJAX in
     * kleinen Häppchen, damit auch 200+ Empfänger nicht an einem PHP-
     * Zeitlimit scheitern.
     */
    public static function create_campaign( $subject, $body, $recipients, $meta = [] ) {
        global $wpdb;

        $wpdb->insert( $wpdb->prefix . 'tb_email_campaigns', [
            'subject'      => $subject,
            'body'         => $body,
            'from_name'    => $meta['from_name']  ?? '',
            'from_email'   => $meta['from_email'] ?? '',
            'reply_to'     => $meta['reply_to']   ?? '',
            'attachments'  => wp_json_encode( $meta['attachments'] ?? [] ),
            'filter_desc'  => $meta['filter_desc'] ?? '',
            'total_count'  => count( $recipients ),
            'send_mode'    => ( $meta['send_mode'] ?? 'single' ) === 'bcc' ? 'bcc' : 'single',
            'inbox_id'     => ! empty( $meta['inbox_id'] ) ? (int) $meta['inbox_id'] : null,
            'status'       => 'sending',
            'created_by'   => get_current_user_id(),
        ] );
        $campaign_id = (int) $wpdb->insert_id;

        foreach ( $recipients as $r ) {
            $wpdb->insert( $wpdb->prefix . 'tb_email_recipients', [
                'campaign_id' => $campaign_id,
                'member_id'   => $r['member_id'],
                'email'       => $r['email'],
                'name'        => $r['name'],
                'status'      => 'pending',
                'vars'        => ! empty( $r['vars'] ) ? wp_json_encode( $r['vars'] ) : null,   // persönliche Platzhalter, z. B. {fehlend}
            ] );
        }

        return $campaign_id;
    }

    /**
     * Versendet die nächsten $batch_size ausstehenden E-Mails einer
     * Kampagne. Gibt den Fortschritt zurück, damit die Admin-Oberfläche
     * per AJAX in einer Schleife weiter aufrufen kann, bis alles versendet
     * ist (analog zum bestehenden "Einmal-Import"-Fortschrittsmuster).
     */
    /** Empfänger je BCC-Sammelmail (viele Mailserver begrenzen auf 50–100). */
    public static function bcc_size() { return max( 5, min( 100, (int) TB_Database::get_setting( 'bulk_email_bcc_size', 40 ) ) ); }

    /** Absender bekommt bei Sammelmails nur eine Kopie statt eine je Paket (Standard an). */
    public static function single_copy() { return TB_Database::get_setting( 'bulk_email_single_copy', '1' ) === '1'; }
    /** Merkt (je Rundmail), ob die Absenderkopie schon verschickt wurde – wichtig, wenn der Versand in mehreren Durchgängen läuft. */
    private static function sender_copy_done( $campaign_id, $set = false ) {
        $k = 'bulk_copy_' . (int) $campaign_id;
        if ( $set ) { TB_Database::update_setting( $k, '1' ); return true; }
        return TB_Database::get_setting( $k, '0' ) === '1';
    }

    public static function send_batch( $campaign_id, $batch_size = 10 ) {
        global $wpdb;

        $campaign = $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}tb_email_campaigns WHERE id = %d", $campaign_id
        ) );
        if ( ! $campaign ) return new WP_Error( 'not_found', 'Kampagne nicht gefunden.' );

        $pending = $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}tb_email_recipients
             WHERE campaign_id = %d AND status = 'pending' LIMIT %d",
            $campaign_id, ( $campaign->send_mode ?? 'single' ) === 'bcc' ? max( $batch_size, self::bcc_size() * 3 ) : $batch_size
        ) );

        $attachments = json_decode( $campaign->attachments, true ) ?: [];
        $headers = [ 'Content-Type: text/html; charset=UTF-8' ];
        if ( $campaign->from_name || $campaign->from_email ) {
            $headers[] = 'From: ' . $campaign->from_name . ' <' . $campaign->from_email . '>';
        }
        if ( $campaign->reply_to ) {
            $headers[] = 'Reply-To: ' . $campaign->reply_to;
        }

        // Schneller Versand: eine SMTP-Verbindung für den ganzen Durchgang statt einer pro Mail …
        $keepalive = function ( $phpmailer ) { $phpmailer->SMTPKeepAlive = true; };
        add_action( 'phpmailer_init', $keepalive, 999 );
        // … und nur EINE Kopie im Gesendet-Ordner je Rundmail statt einer pro Empfänger
        $archive_first = empty( $campaign->archived );
        $mark = function ( $ids, $sent ) use ( $wpdb ) {
            $err = null;
            if ( ! $sent ) { $e = TB_Mailer::get_last_error(); $err = $e instanceof WP_Error ? $e->get_error_message() : 'wp_mail() meldete einen Fehler (Serverkonfiguration/SMTP prüfen).'; }
            foreach ( $ids as $id ) $wpdb->update( $wpdb->prefix . 'tb_email_recipients', [ 'status' => $sent ? 'sent' : 'failed', 'sent_at' => current_time('mysql'), 'error_message' => $err ], [ 'id' => $id ] );
        };

        if ( ( $campaign->send_mode ?? 'single' ) === 'bcc' ) {
            // Sammelversand: An = Absenderadresse, alle Empfänger als BCC – niemand sieht die Adressen der anderen.
            // Platzhalter wie {vorname} sind dabei nicht möglich und werden entfernt.
            $body = str_replace( [ '{vorname}', '{name}' ], '', $campaign->body );
            $to   = $campaign->from_email ?: TB_Database::get_setting( 'bulk_email_from', get_option( 'admin_email' ) );
            // Die Absenderadresse bekommt nur EINE Kopie (beim ersten Paket); weitere Pakete gehen ohne „An“ nur per BCC.
            $once = self::single_copy(); $first_chunk = ! self::sender_copy_done( $campaign_id );
            foreach ( array_chunk( $pending, self::bcc_size() ) as $chunk ) {
                $h = $headers;
                $h[] = 'Bcc: ' . implode( ', ', array_map( fn( $r ) => $r->email, $chunk ) );
                $to_now = ( $once && ! $first_chunk ) ? '' : $to;
                $sent = TB_Mailer::send_and_archive( $to_now, $campaign->subject, $body, $h, $attachments, $archive_first );
                if ( ! $sent && $to_now === '' ) { $to_now = $to; $sent = TB_Mailer::send_and_archive( $to_now, $campaign->subject, $body, $h, $attachments, false ); }   // Server lehnt Mail ohne „An“ ab → Absenderkopie wie bisher
                if ( $sent && $to_now !== '' ) { self::sender_copy_done( $campaign_id, true ); $first_chunk = false; }
                if ( $sent && $archive_first ) { $wpdb->update( $wpdb->prefix . 'tb_email_campaigns', [ 'archived' => 1 ], [ 'id' => $campaign_id ] ); $archive_first = false; }
                $mark( array_map( fn( $r ) => $r->id, $chunk ), $sent );
            }
        } else {
            foreach ( $pending as $r ) {
                // Einzeln versenden (persönliche Anrede möglich), Empfänger sehen nur sich selbst.
                $body = str_replace(
                    [ '{vorname}', '{name}' ],
                    [ explode( ' ', $r->name )[0] ?? '', $r->name ],
                    $campaign->body
                );
                $subj = $campaign->subject;
                if ( ! empty( $r->vars ) && is_array( $vv = json_decode( $r->vars, true ) ) ) foreach ( $vv as $k => $v ) {
                    $body = str_replace( '{' . $k . '}', esc_html( (string) $v ), $body ); $subj = str_replace( '{' . $k . '}', (string) $v, $subj );
                }
                $sent = TB_Mailer::send_and_archive( $r->email, $subj, $body, $headers, $attachments, $archive_first );
                if ( $sent && $archive_first ) { $wpdb->update( $wpdb->prefix . 'tb_email_campaigns', [ 'archived' => 1 ], [ 'id' => $campaign_id ] ); $archive_first = false; }
                $mark( [ $r->id ], $sent );
            }
        }
        remove_action( 'phpmailer_init', $keepalive, 999 );
        global $phpmailer;
        if ( isset( $phpmailer ) && is_object( $phpmailer ) && method_exists( $phpmailer, 'smtpClose' ) ) $phpmailer->smtpClose();

        $remaining = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}tb_email_recipients WHERE campaign_id = %d AND status = 'pending'",
            $campaign_id
        ) );
        $sent_count = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}tb_email_recipients WHERE campaign_id = %d AND status = 'sent'",
            $campaign_id
        ) );
        $failed_count = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}tb_email_recipients WHERE campaign_id = %d AND status = 'failed'",
            $campaign_id
        ) );

        if ( $remaining === 0 ) {
            $wpdb->update( $wpdb->prefix . 'tb_email_campaigns',
                [ 'status' => 'completed', 'completed_at' => current_time('mysql') ],
                [ 'id' => $campaign_id ]
            );
        }

        return [
            'done'    => $remaining === 0,
            'sent'    => $sent_count,
            'failed'  => $failed_count,
            'total'   => (int) $campaign->total_count,
            'remaining' => $remaining,
        ];
    }

    /**
     * Protokolliert eine bereits verschickte Testmail als eigenen,
     * abgeschlossenen "Kampagnen"-Eintrag (1 Empfänger), damit sie im
     * E-Mail-Archiv sichtbar ist wie ein normaler Versand.
     */
    public static function log_test_send( $subject, $body, $test_email, $sent, $error_message, $meta = [] ) {
        global $wpdb;

        $wpdb->insert( $wpdb->prefix . 'tb_email_campaigns', [
            'subject'      => '[TEST] ' . $subject,
            'body'         => $body,
            'from_name'    => $meta['from_name']  ?? '',
            'from_email'   => $meta['from_email'] ?? '',
            'reply_to'     => $meta['reply_to']   ?? '',
            'attachments'  => wp_json_encode( [] ),
            'filter_desc'  => 'Testmail an ' . $test_email,
            'total_count'  => 1,
            'status'       => 'completed',
            'created_by'   => get_current_user_id(),
            'completed_at' => current_time('mysql'),
        ] );
        $campaign_id = (int) $wpdb->insert_id;

        $wpdb->insert( $wpdb->prefix . 'tb_email_recipients', [
            'campaign_id'   => $campaign_id,
            'member_id'     => null,
            'email'         => $test_email,
            'name'          => wp_get_current_user()->display_name,
            'status'        => $sent ? 'sent' : 'failed',
            'sent_at'       => current_time('mysql'),
            'error_message' => $sent ? null : $error_message,
        ] );

        return $campaign_id;
    }

    public static function get_campaigns() {
        global $wpdb;
        return $wpdb->get_results(
            "SELECT c.*,
                    (SELECT COUNT(*) FROM {$wpdb->prefix}tb_email_recipients WHERE campaign_id=c.id AND status='sent')   as sent_count,
                    (SELECT COUNT(*) FROM {$wpdb->prefix}tb_email_recipients WHERE campaign_id=c.id AND status='failed') as failed_count
             FROM {$wpdb->prefix}tb_email_campaigns c
             ORDER BY c.created_at DESC"
        );
    }

    public static function get_campaign_recipients( $campaign_id ) {
        global $wpdb;
        return $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}tb_email_recipients WHERE campaign_id = %d ORDER BY status ASC, name ASC",
            $campaign_id
        ) );
    }
}
