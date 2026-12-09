<?php
/**
 * iCal Feed Generator (RFC 5545)
 *
 * Feed-URLs:
 *   Alle Plätze:   /?tb_ical=1
 *   Ein Platz:     /?tb_ical=1&court=3
 *   Mit Token:     /?tb_ical=1&court=3&token=abc123   (wenn feeds_require_token = 1)
 *   Heizungsformat:/?tb_ical=1&court=3&heat=1         (Ereignis beginnt X min früher)
 *
 * Home Assistant Beispiel:
 *   - Platform: ics
 *   - URL: https://deine-domain.de/?tb_ical=1&court=1&token=SECRET&heat=1
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class TB_iCal {

    public function __construct() {
        add_action( 'init',            [ $this, 'register_rewrite' ] );
        add_filter( 'query_vars',      [ $this, 'query_vars' ] );
        add_action( 'template_redirect', [ $this, 'serve_feed' ] );
    }

    // ── URL-Routing ───────────────────────────────────────────────

    public function register_rewrite() {
        add_rewrite_rule(
            '^tennis-kalender/([^/]+)/?$',
            'index.php?tb_ical=1&court=$matches[1]',
            'top'
        );
        add_rewrite_rule(
            '^tennis-kalender/?$',
            'index.php?tb_ical=1',
            'top'
        );
    }

    public function query_vars( $vars ) {
        $vars[] = 'tb_ical';
        $vars[] = 'court';
        $vars[] = 'token';
        $vars[] = 'heat';
        return $vars;
    }

    public function serve_feed() {
        if ( ! get_query_var('tb_ical') ) return;
        if ( ! TB_Modules::enabled( 'booking' ) ) { status_header( 404 ); exit; }   // Platzbuchung aus → kein Kalender-Feed

        // Token-Schutz
        $require_token = (bool) TB_Database::get_setting( 'ical_require_token', 0 );
        if ( $require_token ) {
            $submitted = sanitize_text_field( get_query_var('token') ?: ( $_GET['token'] ?? '' ) );
            $expected  = TB_Database::get_setting( 'ical_token', '' );
            if ( ! $expected || ! hash_equals( $expected, $submitted ) ) {
                status_header(403);
                header('Content-Type: text/plain; charset=UTF-8');
                echo __( 'Zugriff verweigert. Token fehlt oder ungültig.', 'club-manager' );
                exit;
            }
        }

        $court_param  = sanitize_text_field( get_query_var('court') ?: ( $_GET['court'] ?? '' ) );
        // heat-Parameter entfernt (nicht mehr benötigt)

        $court_id = is_numeric( $court_param ) ? absint( $court_param ) : null;
        $court    = $court_id ? TB_Courts::get( $court_id ) : null;

        // Filename für den Browser / Home Assistant
        if ( $court ) {
            $filename = 'tennis-' . sanitize_title( $court->name ) . '.ics';
        } else {
            $filename = 'tennis-alle-plaetze.ics';
        }

        $bookings = $this->get_bookings( $court_id );

        header('Content-Type: text/calendar; charset=UTF-8');
        header('Content-Disposition: inline; filename="' . $filename . '"');
        header('Cache-Control: no-cache, must-revalidate');
        header('Expires: 0');
        header('X-WR-CALNAME: ' . ( $court ? $court->name : get_bloginfo('name') . __( ' – Alle Plätze', 'club-manager' ) ));

        echo $this->build_ical( $bookings, $court );
        exit;
    }

    // ── Daten laden ───────────────────────────────────────────────

    private function get_bookings( $court_id = null ) {
        global $wpdb;

        $where  = "b.status = 'confirmed'";
        $values = [];

        // Nur ab heute – 1 Tag (für laufende Events), max. 1 Jahr voraus
        $where   .= ' AND b.booking_date >= %s AND b.booking_date <= %s';
        $values[] = date('Y-m-d', strtotime('-1 day'));
        $values[] = date('Y-m-d', strtotime('+1 year'));

        if ( $court_id ) {
            $where   .= ' AND b.court_id = %d';
            $values[] = $court_id;
        }

        return $wpdb->get_results( $wpdb->prepare(
            "SELECT b.*, c.name AS court_name, c.type AS court_type
             FROM {$wpdb->prefix}tb_bookings b
             JOIN {$wpdb->prefix}tb_courts c ON c.id = b.court_id
             WHERE $where
             ORDER BY b.booking_date ASC, b.start_time ASC",
            $values
        ) );
    }

    // ── iCal-Aufbau ───────────────────────────────────────────────

    private function build_ical( $bookings, $court ) {
        $site_name = get_bloginfo('name');
        $prod_id   = '-//' . $site_name . '//Club Manager//DE';
        $cal_name  = $court
            ? $site_name . ' – ' . $court->name
            : $site_name . ' – Alle Ressourcen';
        $cal_desc  = 'Buchungen';

        $lines   = [];
        $lines[] = 'BEGIN:VCALENDAR';
        $lines[] = 'VERSION:2.0';
        $lines[] = 'PRODID:' . $this->esc_ical( $prod_id );
        $lines[] = 'CALSCALE:GREGORIAN';
        $lines[] = 'METHOD:PUBLISH';
        $lines[] = 'X-WR-CALNAME:' . $this->esc_ical( $cal_name );
        $lines[] = 'X-WR-CALDESC:' . $this->esc_ical( $cal_desc );
        $lines[] = 'X-WR-TIMEZONE:Europe/Berlin';
        $lines[] = 'REFRESH-INTERVAL;VALUE=DURATION:PT15M';  // Polling alle 15 Min.
        $lines[] = 'X-PUBLISHED-TTL:PT15M';

        // Timezone-Definition (Europe/Berlin, inkl. DST)
        $lines[] = 'BEGIN:VTIMEZONE';
        $lines[] = 'TZID:Europe/Berlin';
        $lines[] = 'BEGIN:STANDARD';
        $lines[] = 'TZOFFSETFROM:+0200';
        $lines[] = 'TZOFFSETTO:+0100';
        $lines[] = 'TZNAME:CET';
        $lines[] = 'DTSTART:19701025T030000';
        $lines[] = 'RRULE:FREQ=YEARLY;BYDAY=-1SU;BYMONTH=10';
        $lines[] = 'END:STANDARD';
        $lines[] = 'BEGIN:DAYLIGHT';
        $lines[] = 'TZOFFSETFROM:+0100';
        $lines[] = 'TZOFFSETTO:+0200';
        $lines[] = 'TZNAME:CEST';
        $lines[] = 'DTSTART:19700329T020000';
        $lines[] = 'RRULE:FREQ=YEARLY;BYDAY=-1SU;BYMONTH=3';
        $lines[] = 'END:DAYLIGHT';
        $lines[] = 'END:VTIMEZONE';

        foreach ( $bookings as $b ) {
            $lines = array_merge( $lines, $this->build_event( $b ) );
        }

        $lines[] = 'END:VCALENDAR';

        // RFC 5545: Zeilen mit \r\n, Folding bei > 75 Oktets
        return implode( "\r\n", array_map( [ $this, 'fold_line' ], $lines ) ) . "\r\n";
    }

    private function build_event( $b ) {
        $tz = new DateTimeZone('Europe/Berlin');

        // Start & Ende
        $dtstart = new DateTime( $b->booking_date . ' ' . $b->start_time, $tz );
        $dtend   = new DateTime( $b->booking_date . ' ' . $b->end_time,   $tz );



        $dtstamp = new DateTime( 'now', new DateTimeZone('UTC') );

        // Eindeutige UID: booking-ID + court + domain
        $uid = 'tb-' . $b->id . '-court' . $b->court_id . '@' . parse_url( home_url(), PHP_URL_HOST );

        // Titel
        $is_private = ! empty( $b->is_private_event );
        $summary = $b->court_name;
        if ( $is_private ) {
            $summary .= ' – ' . __('Private Feier', 'club-manager');
        } elseif ( ! empty( $b->guest_name ) ) {
            $summary .= ' – ' . $b->guest_name;
        }

        // Beschreibung
        $desc_parts = [
            'Ressource: ' . $b->court_name,
            'Zeit: '      . substr($b->start_time,0,5) . '–' . substr($b->end_time,0,5) . ' Uhr',
        ];
        if ( $is_private ) {
            // Bei privaten Feiern werden Name/Telefon/Notizen bewusst NICHT
            // in den öffentlichen Kalender übernommen (nur intern im Backend
            // sichtbar) – nur die Belegung selbst ist von außen erkennbar.
            $desc_parts[] = __('Private Feier', 'club-manager');
        } else {
            if ( ! empty($b->guest_name) )  $desc_parts[] = 'Name: '    . $b->guest_name;
            if ( ! empty($b->guest_phone) ) $desc_parts[] = 'Telefon: ' . $b->guest_phone;
            if ( ! empty($b->notes) )       $desc_parts[] = 'Notizen: ' . $b->notes;
        }
        $desc_parts[] = 'Buchungs-Nr: #' . $b->id;

        $lines   = [];
        $lines[] = 'BEGIN:VEVENT';
        $lines[] = 'UID:'       . $uid;
        $lines[] = 'DTSTAMP:'   . $dtstamp->format('Ymd\THis\Z');
        $lines[] = 'DTSTART;TZID=Europe/Berlin:' . $dtstart->format('Ymd\THis');
        $lines[] = 'DTEND;TZID=Europe/Berlin:'   . $dtend->format('Ymd\THis');
        $lines[] = 'SUMMARY:'   . $this->esc_ical( $summary );
        $lines[] = 'DESCRIPTION:' . $this->esc_ical( implode('\n', $desc_parts) );

        $lines[] = 'COLOR:green';
        $lines[] = 'X-APPLE-CALENDAR-COLOR:#2D6A3F';

        $lines[] = 'STATUS:CONFIRMED';
        $lines[] = 'TRANSP:OPAQUE';
        $lines[] = 'LAST-MODIFIED:' . ( new DateTime($b->updated_at, $tz) )->format('Ymd\THis\Z');
        $lines[] = 'SEQUENCE:0';
        $lines[] = 'END:VEVENT';

        return $lines;
    }

    // ── Hilfsfunktionen ───────────────────────────────────────────

    /**
     * RFC 5545 Text-Escaping
     */
    private function esc_ical( $str ) {
        $str = str_replace( '\\', '\\\\', $str );
        $str = str_replace( ';',  '\;',   $str );
        $str = str_replace( ',',  '\,',   $str );
        // \n bleibt als Literal (Zeilenumbruch in Description)
        return $str;
    }

    /**
     * RFC 5545 Line Folding: max. 75 Oktets pro Zeile, Fortsetzung mit SPACE
     */
    private function fold_line( $line ) {
        $out    = '';
        $bytes  = 0;
        $chars  = preg_split('//u', $line, -1, PREG_SPLIT_NO_EMPTY);

        foreach ( $chars as $char ) {
            $char_bytes = strlen( $char ); // UTF-8 Byte-Länge
            if ( $bytes + $char_bytes > 75 ) {
                $out   .= "\r\n "; // Fold
                $bytes  = 1;       // Space ist 1 Byte
            }
            $out   .= $char;
            $bytes += $char_bytes;
        }

        return $out;
    }
}
