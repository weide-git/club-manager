<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class TB_Ajax {

    public function __construct() {
        add_action( 'wp_ajax_tb_get_slots',    [ $this, 'get_slots' ] );
        add_action( 'wp_ajax_nopriv_tb_get_slots', [ $this, 'get_slots' ] );

        add_action( 'wp_ajax_tb_create_booking',       [ $this, 'create_booking' ] );
        add_action( 'wp_ajax_nopriv_tb_create_booking', [ $this, 'create_booking' ] );

        add_action( 'wp_ajax_tb_cancel_booking', [ $this, 'cancel_booking' ] );
        add_action( 'wp_ajax_nopriv_tb_cancel_booking', [ $this, 'cancel_booking' ] );

        add_action( 'wp_ajax_tb_get_calendar_events',        [ $this, 'get_calendar_events' ] );
        add_action( 'wp_ajax_nopriv_tb_get_calendar_events',  [ $this, 'get_calendar_events' ] );
    }

    private function verify() {
        if ( ! check_ajax_referer('tb_nonce', 'nonce', false) ) {
            wp_send_json_error(['message' => 'Sicherheitsfehler.'], 403);
        }
    }

    public function get_slots() {
        $this->verify();
        TB_Security::send_security_headers();
        // Rate-Limiting: max. 60 Slot-Abfragen pro Minute
        if ( TB_Security::is_rate_limited('slots', 60, 60) ) {
            wp_send_json_error(['message' => 'Zu viele Anfragen.'], 429);
        }
        $court_id = absint( $_POST['court_id'] ?? 0 );
        $date     = sanitize_text_field( $_POST['date'] ?? '' );

        if ( ! $court_id || ! $date ) {
            wp_send_json_error(['message' => __( 'Ungültige Parameter.', 'club-manager' )]);
        }

        $slots = TB_Courts::get_available_slots( $court_id, $date );
        wp_send_json_success( $slots );
    }

    public function create_booking() {
        $this->verify();
        TB_Security::send_security_headers();

        // Rate-Limiting: max. 5 Buchungsversuche pro 10 Minuten pro IP
        $rate_error = TB_Security::check_rate_limit('booking', 5, 600);
        if ( $rate_error ) {
            wp_send_json_error(['message' => $rate_error->get_error_message()], 429);
        }

        $require_login = (bool) TB_Database::get_setting('require_login', 0);
        if ( $require_login && ! is_user_logged_in() ) {
            wp_send_json_error(['message' => __( 'Anmeldung erforderlich.', 'club-manager' )], 401);
        }

        // Captcha-Verifikation
        $captcha_token  = $_POST[ TB_Captcha::response_field_name() ] ?? '';
        $captcha_result = TB_Captcha::verify( $captcha_token );
        if ( is_wp_error($captcha_result) ) {
            wp_send_json_error(['message' => $captcha_result->get_error_message()]);
        }

        // Eingaben validieren und sanitieren (zentral via TB_Security)
        $booking_data = TB_Security::sanitize_booking_request($_POST);
        if ( is_wp_error($booking_data) ) {
            wp_send_json_error(['message' => $booking_data->get_error_message()]);
        }

        $booking_id = TB_Booking::create( $booking_data );

        if ( is_wp_error( $booking_id ) ) {
            wp_send_json_error(['message' => $booking_id->get_error_message()]);
        }

        $booking = TB_Booking::get( $booking_id );

        // Seite merken, auf der gebucht wurde – dorthin kehrt der Kunde nach der Zahlung zurück
        $ret = esc_url_raw( wp_unslash( $_POST['return_url'] ?? '' ) );
        if ( $ret && ( $ret = wp_validate_redirect( $ret, '' ) ) ) set_transient( 'tb_pay_ret_' . (int) $booking_id, remove_query_arg( 'tb_pay', $ret ), 2 * DAY_IN_SECONDS );

        $confirmed = function ( $status = 'paid' ) use ( $booking_id ) {
            TB_Booking::confirm( $booking_id, $status );
            TB_Security::reset_rate_limit('booking');
            wp_send_json_success([ 'status' => 'confirmed', 'message' => __('Buchung bestätigt! Du erhältst eine Bestätigungs-E-Mail.', 'club-manager') ]);
        };

        // Kostenlose Buchung: keine Zahlung nötig
        if ( (float) $booking->total_price <= 0 ) $confirmed( 'free' );

        $require_payment = (bool) TB_Database::get_setting('require_payment', 1);
        $providers       = $require_payment ? TB_Payments::enabled_providers() : [];

        // Zahlung nicht verlangt oder (noch) kein Anbieter eingerichtet: wie bisher direkt bestätigen
        if ( ! $providers ) $confirmed();

        // Platz vormerken, bis bezahlt wurde (wird sonst nach der Haltezeit automatisch wieder frei)
        TB_Payments::hold( $booking_id );

        if ( count( $providers ) === 1 ) {
            $url = TB_Payments::start( $booking_id, $providers[0] );
            if ( is_wp_error( $url ) ) {
                // NICHT stillschweigend bestätigen: Buchung freigeben und Fehler melden
                TB_Payments::release( $booking_id, __( 'Zahlung konnte nicht gestartet werden', 'club-manager' ) );
                wp_send_json_error([ 'message' => __('Die Zahlung konnte gerade nicht gestartet werden. Der Platz wurde nicht gebucht – bitte versuche es später noch einmal.', 'club-manager') ]);
            }
            wp_send_json_success([ 'status' => 'payment', 'checkout_url' => $url ]);
        }

        // Mehrere Zahlarten eingerichtet: der Kunde wählt
        $methods = [];
        foreach ( $providers as $k ) $methods[] = [ 'id' => $k, 'label' => TB_Payments::PROVIDERS[ $k ][2], 'icon' => TB_Payments::PROVIDERS[ $k ][3] ];
        wp_send_json_success([
            'status' => 'payment_choice', 'booking_id' => (int) $booking_id, 'token' => $booking->token, 'methods' => $methods,
            'minutes' => TB_Payments::hold_minutes(), 'price' => number_format( (float) $booking->total_price, 2, ',', '.' ),
        ]);
    }

    public function cancel_booking() {
        $this->verify();
        $token = sanitize_text_field( $_POST['token'] ?? '' );
        if ( ! $token ) wp_send_json_error(['message' => 'Token fehlt.']);

        $booking = TB_Booking::get_by_token( $token );
        if ( ! $booking ) wp_send_json_error(['message' => __( 'Buchung nicht gefunden.', 'club-manager' )]);

        // Only owner or admin can cancel
        if ( ! current_user_can('manage_options') ) {
            if ( get_current_user_id() != $booking->user_id ) {
                wp_send_json_error(['message' => 'Keine Berechtigung.'], 403);
            }
        }

        TB_Booking::cancel( $booking->id, $token );
        wp_send_json_success(['message' => __( 'Buchung storniert.', 'club-manager' )]);
    }

    /**
     * Liefert bestätigte Buchungen + Sperrzeiten als FullCalendar-JSON-Events
     * für den öffentlichen Kalender ([club_calendar]). Ersetzt die vorher
     * genutzte client-seitige ICS-Parser-Kette (fullcalendar-icalendar +
     * ical.js), die mangels Plugin-Registrierung nie funktioniert hat und
     * unnötig fragil war (drei externe CDN-Skripte statt einem einfachen
     * eigenen Endpunkt).
     */
    public function get_calendar_events() {
        if ( class_exists( 'TB_Payments' ) ) TB_Payments::maybe_expire();
        // Bewusst OHNE Nonce-Prüfung: rein lesender Endpunkt (zeigt nur
        // ohnehin öffentlich sichtbare Kalendertermine, verändert nichts),
        // daher kein CSRF-Risiko. Wichtig, weil der Nonce fest in die
        // Seiten-HTML eingebettet wird – bei einer gecachten Seite (z.B.
        // durch ein Seiten-Cache-Plugin) kann der eingefrorene Nonce nicht
        // mehr zur aktuellen (insbesondere eingeloggten) Sitzung passen und
        // die Prüfung fälschlich mit "Sicherheitsfehler" (403) scheitern
        // lassen, obwohl die Anfrage völlig legitim ist.
        TB_Security::send_security_headers();

        global $wpdb;
        $start    = sanitize_text_field( $_GET['start'] ?? $_POST['start'] ?? date('Y-m-d', strtotime('-7 days')) );
        $end      = sanitize_text_field( $_GET['end']   ?? $_POST['end']   ?? date('Y-m-d', strtotime('+30 days')) );
        $court_id = absint( $_GET['court_id'] ?? $_POST['court_id'] ?? 0 );

        if ( ! preg_match('/^\d{4}-\d{2}-\d{2}/', $start) ) $start = date('Y-m-d', strtotime('-7 days'));
        if ( ! preg_match('/^\d{4}-\d{2}-\d{2}/', $end) )   $end   = date('Y-m-d', strtotime('+30 days'));

        $court_where  = $court_id ? $wpdb->prepare(' AND b.court_id = %d', $court_id) : '';
        $bookings = $wpdb->get_results( $wpdb->prepare(
            "SELECT b.*, c.name as court_name, c.color as court_color, r.title as series_title, r.link_url as series_link, r.event_type as series_event_type, r.hosting_fee_per_day as series_fee
             FROM {$wpdb->prefix}tb_bookings b
             LEFT JOIN {$wpdb->prefix}tb_courts c ON c.id = b.court_id
             LEFT JOIN {$wpdb->prefix}tb_recurring r ON r.id = b.recurring_id
             WHERE b.status IN ('pending','confirmed')
               AND b.booking_date BETWEEN %s AND %s" . $court_where,
            $start, $end
        ) );

        // Buchungen, die zu derselben benannten Serie gehören (z.B. ein
        // Turnier, das über mehrere Plätze + Clubhaus gleichzeitig als
        // wiederkehrende Buchung angelegt wurde – jeder Platz bekommt dabei
        // eine eigene Serie, aber mit demselben Titel, siehe
        // TB_Recurring::create()) am selben Tag zu EINEM kompakten Termin
        // zusammenfassen, statt pro Platz eine eigene Zeile im Kalender zu
        // zeigen. Einzelbuchungen und Serien ohne Titel bleiben unverändert.
        $groups = [];      // "titel|datum" => [Buchungen...]
        $ungrouped = [];
        foreach ( $bookings as $b ) {
            if ( ! empty( $b->recurring_id ) && ! empty( $b->series_title ) ) {
                $key = $b->series_title . '|' . $b->booking_date;
                $groups[ $key ][] = $b;
            } else {
                $ungrouped[] = $b;
            }
        }

        $events = [];
        foreach ( $groups as $group ) {
            if ( count( $group ) < 2 ) {
                // Einzelne Serien-Buchung ohne weitere Plätze am selben Tag –
                // ganz normal wie eine reguläre Buchung anzeigen.
                $ungrouped[] = $group[0];
                continue;
            }
            $is_private = ! empty( $group[0]->is_private_event );
            $starts = array_map( fn($b) => $b->start_time, $group );
            $ends   = array_map( fn($b) => $b->end_time,   $group );
            $detail_parts = array_map(
                fn($b) => $b->court_name . ' ' . substr($b->start_time,0,5) . '–' . substr($b->end_time,0,5),
                $group
            );
            // Standardmäßig gilt "mehrere Plätze gleichzeitig" = Veranstaltung
            // (lila), außer explizit als "Training" markiert (z.B. ein
            // platzübergreifendes Training über mehrere Plätze).
            $group_color = ( $group[0]->series_event_type ?? '' ) === 'training' ? '#0891b2' : '#7c3aed';
            // Öffentlicher Kalender: keine Beträge (Preise, Gebühren) – die stehen nur im Backend
            $desc = $is_private ? __('Private Feier', 'club-manager') : implode(' · ', $detail_parts);
            $events[] = [
                'id'            => 'series-' . $group[0]->recurring_id . '-' . $group[0]->booking_date,
                'title'         => $is_private ? ( $group[0]->series_title . ' – ' . __('Private Feier','club-manager') ) : $group[0]->series_title,
                'start'         => $group[0]->booking_date . 'T' . min( $starts ),
                'end'           => $group[0]->booking_date . 'T' . max( $ends ),
                'color'         => $is_private ? '#7c3aed' : $group_color,
                'textColor'     => '#fff',
                'extendedProps' => [
                    'court_id'    => null,
                    'description' => $desc,
                    'link'        => $is_private ? '' : ( $group[0]->series_link ?? '' ),
                ],
            ];
        }

        foreach ( $ungrouped as $b ) {
            $is_private   = ! empty( $b->is_private_event );
            $has_court    = ! empty( $b->court_id ) && ! empty( $b->court_name );
            // Einzelner Termin aus einer wiederkehrenden Serie (z.B.
            // wöchentliches Training) bekommt eine eigene Farbe/Legende,
            // getrennt von normalen Einzel-Gastbuchungen (Platzfarbe) und
            // von Mehrplatz-Veranstaltungen (lila, siehe oben).
            $is_recurring = ! empty( $b->is_recurring ) && ! empty( $b->recurring_id );
            $title = $has_court ? $b->court_name : '';
            if ( $is_private ) {
                $title = $has_court ? ( $title . ' – ' . __('Private Feier', 'club-manager') ) : __('Private Feier', 'club-manager');
            } elseif ( ! empty( $b->series_title ) ) {
                $title = $has_court ? ( $title . ' – ' . $b->series_title ) : $b->series_title;
            } elseif ( ! empty( $b->guest_name ) ) {
                $title = $has_court ? ( $title . ' – ' . $b->guest_name ) : $b->guest_name;
            }
            $link = $is_private ? '' : ( $b->link_url ?: ( $b->series_link ?? '' ) );
            if ( $is_private ) {
                $color = $has_court ? ( $b->court_color ?: '#2D6A3F' ) : '#7c3aed';
            } elseif ( $is_recurring && ( $b->series_event_type ?? '' ) === 'event' ) {
                $color = '#7c3aed';
            } elseif ( $is_recurring ) {
                $color = '#0891b2';
            } elseif ( $has_court ) {
                $color = $b->court_color ?: '#2D6A3F';
            } else {
                $color = '#7c3aed';
            }
            // Öffentlicher Kalender: keine Beträge (Preise, Gebühren) – die stehen nur im Backend
            $desc = $is_private ? __('Private Feier', 'club-manager') : '';
            $events[] = [
                'id'              => 'booking-' . $b->id,
                'title'           => $title,
                'start'           => $b->booking_date . 'T' . $b->start_time,
                'end'             => $b->booking_date . 'T' . $b->end_time,
                'color'           => $color,
                'textColor'       => '#fff',
                'extendedProps'   => [
                    'court_id'    => $has_court ? (int) $b->court_id : null,
                    'description' => $desc,
                    'link'        => $link,
                ],
            ];
        }

        $blocked_where = $court_id ? $wpdb->prepare(' AND (bs.court_id = %d OR bs.court_id IS NULL)', $court_id) : '';
        $blocked = $wpdb->get_results( $wpdb->prepare(
            "SELECT bs.*, c.name as court_name FROM {$wpdb->prefix}tb_blocked_slots bs
             LEFT JOIN {$wpdb->prefix}tb_courts c ON c.id = bs.court_id
             WHERE bs.block_date <= %s AND COALESCE(bs.date_end, bs.block_date) >= %s" . $blocked_where,
            $end, $start
        ) );

        foreach ( $blocked as $bl ) {
            $all_day  = empty( $bl->start_time ) || empty( $bl->end_time );
            $last_day = $bl->date_end ?: $bl->block_date;
            $props = [
                'court_id'    => $bl->court_id ? (int) $bl->court_id : null,
                'description' => __('Gesperrt', 'club-manager'),
            ];
            $title = '🚫 ' . ( $bl->reason ?: __('Gesperrt', 'club-manager') );

            if ( $all_day ) {
                // Ganztägig: ein durchgehender Balken über den Zeitraum
                // (FullCalendar erwartet bei allDay ein exklusives Enddatum).
                $events[] = [
                    'id'        => 'blocked-' . $bl->id,
                    'title'     => $title,
                    'start'     => $bl->block_date,
                    'end'       => date( 'Y-m-d', strtotime( $last_day . ' +1 day' ) ),
                    'allDay'    => true,
                    'color'     => '#dc2626',
                    'textColor' => '#fff',
                    'extendedProps' => $props,
                ];
                continue;
            }

            // Mit Uhrzeit: ein Eintrag je Tag im sichtbaren Bereich.
            $day  = max( $bl->block_date, substr( $start, 0, 10 ) );
            $stop = min( $last_day, substr( $end, 0, 10 ) );
            while ( $day <= $stop ) {
                $events[] = [
                    'id'        => 'blocked-' . $bl->id . '-' . $day,
                    'title'     => $title,
                    'start'     => $day . 'T' . $bl->start_time,
                    'end'       => $day . 'T' . $bl->end_time,
                    'allDay'    => false,
                    'color'     => '#dc2626',
                    'textColor' => '#fff',
                    'extendedProps' => $props,
                ];
                $day = date( 'Y-m-d', strtotime( $day . ' +1 day' ) );
            }
        }

        wp_send_json( $events );
    }
}
