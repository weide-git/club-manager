<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class TB_Booking {

    public static function create( $data ) {
        global $wpdb;

        // Sanitize
        $court_id    = absint( $data['court_id'] );
        $date        = sanitize_text_field( $data['booking_date'] );
        $start       = sanitize_text_field( $data['start_time'] );
        $end         = sanitize_text_field( $data['end_time'] );
        $guest_name  = sanitize_text_field( $data['guest_name'] ?? '' );
        $guest_email = sanitize_email( $data['guest_email'] ?? '' );
        $guest_phone = sanitize_text_field( $data['guest_phone'] ?? '' );
        $notes       = sanitize_textarea_field( $data['notes'] ?? '' );
        $is_private  = ! empty( $data['is_private_event'] ) ? 1 : 0;
        $user_id     = get_current_user_id() ?: null;

        // Auto-create WP user for guests if setting is on
        if ( ! $user_id && $guest_email && (bool) TB_Database::get_setting('auto_create_wp_user', 1) ) {
            $existing = get_user_by('email', $guest_email);
            if ( $existing ) {
                $user_id = $existing->ID;
            } else {
                $username  = sanitize_user( strstr($guest_email, '@', true) . '_' . wp_rand(100, 999) );
                $password  = wp_generate_password(12);
                $new_user  = wp_insert_user([
                    'user_login'   => $username,
                    'user_email'   => $guest_email,
                    'display_name' => $guest_name,
                    'user_pass'    => $password,
                    'role'         => 'subscriber',
                ]);
                if ( ! is_wp_error($new_user) ) {
                    $user_id = $new_user;
                    // Send WP welcome email with login credentials
                    wp_new_user_notification( $user_id, null, 'user' );
                }
            }
        }

        // Validate date not in the past
        if ( strtotime( $date ) < strtotime( 'today' ) ) {
            return new WP_Error( 'past_date', __( 'Das Datum liegt in der Vergangenheit.', 'club-manager' ) );
        }

        // Max advance booking
        $max_days = (int) TB_Database::get_setting( 'max_advance_days', 14 );
        if ( strtotime( $date ) > strtotime( "+{$max_days} days" ) ) {
            return new WP_Error( 'too_far', sprintf(
                __( 'Buchungen sind maximal %d Tage im Voraus möglich.', 'club-manager' ),
                $max_days
            ) );
        }

        // Check availability
        if ( ! TB_Courts::is_slot_available( $court_id, $date, $start, $end ) ) {
            return new WP_Error( 'unavailable', __( 'Dieser Zeitslot ist leider nicht mehr verfügbar.', 'club-manager' ) );
        }

        // Calculate price
        $court = TB_Courts::get( $court_id );
        $duration = ( strtotime( $date . ' ' . $end ) - strtotime( $date . ' ' . $start ) ) / 3600;
        $total_price = TB_Courts::calculate_price( $court, $duration, $is_private, false );

        $token = wp_generate_password( 32, false );

        $insert = $wpdb->insert(
            $wpdb->prefix . 'tb_bookings',
            [
                'court_id'      => $court_id,
                'user_id'       => $user_id,
                'guest_name'    => $guest_name,
                'guest_email'   => $guest_email,
                'guest_phone'   => $guest_phone,
                'booking_date'  => $date,
                'start_time'    => $start,
                'end_time'      => $end,
                'duration_hours'=> $duration,
                'total_price'   => $total_price,
                'status'        => 'pending',
                'payment_status'=> 'unpaid',
                'notes'         => $notes,
                'is_private_event' => $is_private,
                'token'         => $token,
            ]
        );

        if ( ! $insert ) {
            return new WP_Error( 'db_error', __( 'Buchung konnte nicht gespeichert werden.', 'club-manager' ) );
        }

        return $wpdb->insert_id;
    }

    public static function get( $id ) {
        global $wpdb;
        return $wpdb->get_row( $wpdb->prepare(
            "SELECT b.*, c.name as court_name, c.type as court_type, c.price_per_hour
             FROM {$wpdb->prefix}tb_bookings b
             LEFT JOIN {$wpdb->prefix}tb_courts c ON c.id = b.court_id
             WHERE b.id = %d",
            $id
        ) );
    }

    public static function get_by_token( $token ) {
        global $wpdb;
        return $wpdb->get_row( $wpdb->prepare(
            "SELECT b.*, c.name as court_name, c.type as court_type
             FROM {$wpdb->prefix}tb_bookings b
             LEFT JOIN {$wpdb->prefix}tb_courts c ON c.id = b.court_id
             WHERE b.token = %s",
            $token
        ) );
    }

    /**
     * Buchung bestätigen. Läuft es mehrfach (z. B. Rückkehr-Seite und Webhook gleichzeitig), werden Status und Mails nur
     * einmal gesetzt bzw. verschickt – die Datenbank entscheidet in einer einzigen Abfrage, wer „gewonnen“ hat.
     * $payment_status: 'paid' (Standard) oder 'free' (kostenlose Buchung).
     */
    public static function confirm( $id, $payment_status = 'paid' ) {
        global $wpdb;
        $booking = self::get( $id );
        if ( ! $booking ) return false;
        $ps = in_array( $payment_status, [ 'paid', 'free' ], true ) ? $payment_status : 'paid';

        $changed = (int) $wpdb->query( $wpdb->prepare(
            "UPDATE {$wpdb->prefix}tb_bookings SET status = 'confirmed', payment_status = %s WHERE id = %d AND NOT ( status = 'confirmed' AND payment_status IN ('paid','free') )",
            $ps, $id
        ) );
        if ( ! $changed ) return true;   // war schon bestätigt – keine zweite Mail

        TB_Email::send_confirmation( $booking );
        TB_Email::notify_admin( $booking );
        return true;
    }

    public static function cancel( $id, $token = null ) {
        global $wpdb;
        $where = [ 'id' => $id ];
        if ( $token ) $where['token'] = $token;

        $booking = self::get( $id );
        $result  = $wpdb->update(
            $wpdb->prefix . 'tb_bookings',
            [ 'status' => 'cancelled' ],
            $where
        );

        if ( $result && $booking ) {
            TB_Email::send_cancellation( $booking );
            TB_Waitlist::process_soon();   // Warteliste informieren (nur wenn eingeschaltet)
        }
        return (bool) $result;
    }

    /**
     * Berechnet den Preis JEDER (auch bereits vergangenen, nicht-stornierten)
     * Buchung neu, gemäß der aktuellen Preislogik – anders als
     * TB_Recurring::recalculate_prices(), das nur Serien-gebundene
     * Buchungen erfasst, deckt diese Methode auch eigenständige
     * Einzelbuchungen ab (z.B. über "Einzeltermin anlegen" erstellt, oder
     * noch mit einem alten Preis aus der Zeit vor einer Preislogik-
     * Änderung in der Datenbank stehend).
     *
     * @return int Anzahl aktualisierter Buchungen
     */
    public static function recalculate_all_prices() {
        global $wpdb;
        $bookings = $wpdb->get_results(
            "SELECT id, court_id, duration_hours, is_private_event, is_recurring
             FROM {$wpdb->prefix}tb_bookings WHERE status != 'cancelled' AND price_manual = 0"
        );
        $updated = 0;
        $court_cache = [];
        foreach ( $bookings as $b ) {
            if ( ! empty( $b->court_id ) ) {
                if ( ! isset( $court_cache[ $b->court_id ] ) ) {
                    $court_cache[ $b->court_id ] = TB_Courts::get( $b->court_id );
                }
                $court = $court_cache[ $b->court_id ];
            } else {
                $court = null;
            }
            $price = TB_Courts::calculate_price( $court, (float) $b->duration_hours, (bool) $b->is_private_event, (bool) $b->is_recurring );
            $update = [ 'total_price' => $price ];
            if ( $price <= 0 ) $update['payment_status'] = 'free';
            $wpdb->update( $wpdb->prefix . 'tb_bookings', $update, [ 'id' => $b->id ] );
            $updated++;
        }
        return $updated;
    }

    public static function get_list( $args = [] ) {
        global $wpdb;
        $defaults = [
            'status'    => null,
            'date_from' => null,
            'date_to'   => null,
            'court_id'  => null,
            'court_ids' => null,
            'search'    => null,   // Freitext: Name, E-Mail, Telefon, Notiz, Platz, Mitglied, Buchungsnummer (jedes Wort einzeln, alle müssen passen)
            'limit'     => 50,
            'offset'    => 0,
            'orderby'   => 'booking_date DESC, start_time ASC',
        ];
        $args = wp_parse_args( $args, $defaults );

        $where = '1=1';
        $values = [];

        if ( $args['status'] ) {
            $where   .= ' AND b.status = %s';
            $values[] = $args['status'];
        }
        if ( $args['date_from'] ) {
            $where   .= ' AND b.booking_date >= %s';
            $values[] = $args['date_from'];
        }
        if ( $args['date_to'] ) {
            $where   .= ' AND b.booking_date <= %s';
            $values[] = $args['date_to'];
        }
        if ( $args['court_id'] ) {
            $where   .= ' AND b.court_id = %d';
            $values[] = $args['court_id'];
        }
        // Multi-court filter
        if ( ! empty($args['court_ids']) ) {
            $ids_clean = array_map('absint', $args['court_ids']);
            $ids_clean = array_filter($ids_clean);
            if ( ! empty($ids_clean) ) {
                $placeholders = implode(',', array_fill(0, count($ids_clean), '%d'));
                // Termine ohne Platz (court_id IS NULL, z.B. reine
                // Kalendereinträge) bleiben unabhängig vom Platz-Filter
                // immer sichtbar, statt beim Filtern auf bestimmte Plätze
                // zu verschwinden.
                $where       .= " AND (b.court_id IN ($placeholders) OR b.court_id IS NULL)";
                $values       = array_merge($values, $ids_clean);
            }
        }

        // Textsuche: jedes Wort muss in mindestens einem Feld vorkommen
        if ( ! empty( $args['search'] ) ) {
            foreach ( array_slice( array_filter( preg_split( '/\s+/', trim( (string) $args['search'] ) ) ), 0, 6 ) as $w ) {
                $like = '%' . $wpdb->esc_like( $w ) . '%';
                $or = "b.guest_name LIKE %s OR b.guest_email LIKE %s OR b.guest_phone LIKE %s OR b.notes LIKE %s OR c.name LIKE %s"
                    . " OR m.first_name LIKE %s OR m.last_name LIKE %s OR m.email LIKE %s OR u.display_name LIKE %s OR u.user_login LIKE %s";
                for ( $i = 0; $i < 10; $i++ ) $values[] = $like;
                if ( ctype_digit( $w ) ) { $or .= ' OR b.id = %d'; $values[] = (int) $w; }
                $where .= " AND ($or)";
            }
        }

        $sql = "SELECT b.*, c.name as court_name, c.type as court_type
                FROM {$wpdb->prefix}tb_bookings b
                LEFT JOIN {$wpdb->prefix}tb_courts c ON c.id = b.court_id
                LEFT JOIN {$wpdb->prefix}tb_members m ON m.id = b.member_id
                LEFT JOIN {$wpdb->users} u ON u.ID = b.user_id
                WHERE $where
                ORDER BY {$args['orderby']}
                LIMIT %d OFFSET %d";

        $values[] = $args['limit'];
        $values[] = $args['offset'];

        return $wpdb->get_results( $wpdb->prepare( $sql, $values ) );
    }

    public static function update_stripe( $booking_id, $session_id, $payment_intent = null ) {
        global $wpdb;
        $data = [ 'stripe_session_id' => $session_id ];
        if ( $payment_intent ) $data['stripe_payment_intent'] = $payment_intent;
        $wpdb->update( $wpdb->prefix . 'tb_bookings', $data, [ 'id' => $booking_id ] );
    }
}
