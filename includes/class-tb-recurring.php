<?php
/**
 * TB_Recurring – Wiederkehrende Buchungen (Trainings etc.)
 */
if ( ! defined( 'ABSPATH' ) ) exit;

class TB_Recurring {

    /**
     * Serie anlegen und alle Einzelbuchungen bis date_end generieren.
     */
    public static function create( $data ) {
        // Mehrere Plätze: für jeden eine separate Serie anlegen
        $court_ids = [];
        if ( ! empty($data['court_ids']) && is_array($data['court_ids']) ) {
            $court_ids = array_map('absint', $data['court_ids']);
            $court_ids = array_filter($court_ids);
        } elseif ( ! empty($data['court_id']) ) {
            $court_ids = [absint($data['court_id'])];
        }

        if ( empty($court_ids) ) {
            return new WP_Error('no_court', __( 'Bitte mindestens einen Platz auswählen.', 'club-manager' ));
        }

        $total_generated = 0;
        $errors = [];
        // Gemeinsame Gruppen-ID, damit im Backend alle zusammen angelegten
        // Serien (z.B. ein Turnier über mehrere Plätze + Clubhaus) als EIN
        // Eintrag dargestellt und gemeinsam bearbeitet werden können, statt
        // eine Zeile pro Platz.
        $group_id = count($court_ids) > 1 ? uniqid('grp_', true) : null;

        foreach ( $court_ids as $court_id ) {
            $single_data             = $data;
            $single_data['court_id'] = $court_id;
            $single_data['series_group'] = $group_id;
            $result = self::create_single( $single_data );
            if ( is_wp_error($result) ) {
                $errors[] = $result->get_error_message();
            } else {
                $total_generated += $result;
            }
        }

        if ( ! empty($errors) && $total_generated === 0 ) {
            return new WP_Error('all_failed', implode('; ', $errors));
        }
        return $total_generated;
    }

    /**
     * Legt eine einzelne Serie für einen Platz an.
     */
    private static function create_single( $data ) {
        global $wpdb;

        $court_id    = absint( $data['court_id'] );
        $start_time  = sanitize_text_field( $data['start_time'] );
        $end_time    = sanitize_text_field( $data['end_time'] );
        $days        = array_values( array_unique( array_filter( array_map('absint', (array)($data['days_of_week'] ?? [])) ) ) ); // 1=Mo…7=So
        $date_start  = sanitize_text_field( $data['date_start'] );
        $date_end    = sanitize_text_field( $data['date_end'] ?? '' );
        $title       = sanitize_text_field( $data['title'] ?? 'Training' );
        $notes       = sanitize_textarea_field( $data['notes'] ?? '' );
        $link_url    = esc_url_raw( $data['link_url'] ?? '' );
        $excluded    = self::sanitize_excluded_dates( $data['excluded_dates'] ?? '' );
        $event_type  = in_array( $data['event_type'] ?? '', ['training','event'], true ) ? $data['event_type'] : null;
        $hosting_fee = max( 0, floatval( $data['hosting_fee_per_day'] ?? 0 ) );
        $series_group= sanitize_text_field( $data['series_group'] ?? '' ) ?: null;
        $is_private  = ! empty( $data['is_private_event'] ) ? 1 : 0;
        $user_id     = get_current_user_id() ?: null;
        $member_id   = absint( $data['member_id'] ?? 0 ) ?: null;

        // Ohne mindestens einen Wochentag würde die Serie zwar angelegt,
        // aber NIE Einzelbuchungen erzeugen (0 Treffer beim Datumsdurchlauf
        // unten) – die Serie erschien dann nur unter "Wiederkehrend", aber
        // nirgends unter "Buchungen", ohne jede Fehlermeldung. Deshalb hier
        // hart validieren statt still auf Montag zurückzufallen.
        if ( empty( $days ) ) {
            return new WP_Error('no_days', __( 'Bitte mindestens einen Wochentag auswählen.', 'club-manager' ));
        }

        $court       = TB_Courts::get( $court_id );
        if ( ! $court ) return new WP_Error('no_court', __( 'Platz nicht gefunden.', 'club-manager' ));

        // Dauer in Stunden
        $duration = ( strtotime('1970-01-01 '.$end_time) - strtotime('1970-01-01 '.$start_time) ) / 3600;
        if ( $duration <= 0 ) return new WP_Error('bad_time', 'Endzeit muss nach Startzeit liegen.');

        $price = TB_Courts::calculate_price( $court, $duration, $is_private, true );

        // Serie speichern
        $wpdb->insert( $wpdb->prefix . 'tb_recurring', [
            'court_id'    => $court_id,
            'user_id'     => $user_id,
            'member_id'   => $member_id,
            'title'       => $title,
            'start_time'  => $start_time,
            'end_time'    => $end_time,
            'days_of_week'=> implode(',', $days),
            'date_start'  => $date_start,
            'date_end'    => $date_end ?: null,
            'price_per_slot'=> $price,
            'notes'       => $notes,
            'link_url'    => $link_url,
            'excluded_dates' => $excluded ? implode(',', $excluded) : null,
            'event_type'  => $event_type,
            'hosting_fee_per_day' => $hosting_fee,
            'series_group'=> $series_group,
            'is_private_event' => $is_private,
        ]);
        $series_id = $wpdb->insert_id;

        // Einzelbuchungen generieren
        return self::generate_bookings( $series_id );
    }

    /**
     * Generiert alle Einzelbuchungen für eine Serie (idempotent).
     */
    public static function generate_bookings( $series_id ) {
        global $wpdb;

        $series = $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}tb_recurring WHERE id = %d", $series_id
        ) );
        if ( ! $series ) return new WP_Error('not_found', __( 'Serie nicht gefunden.', 'club-manager' ));

        $days_of_week = array_map('intval', explode(',', $series->days_of_week));
        $end          = $series->date_end ?: date('Y-m-d', strtotime('+1 year'));
        $current      = new DateTime( $series->date_start );
        $end_dt       = new DateTime( $end );
        $court        = TB_Courts::get( $series->court_id );
        $generated    = 0;
        // Ausnahmetermine (z.B. Training entfällt an einem bestimmten
        // Freitag wegen eines Turniers) – als Set für schnellen Lookup.
        // Einträge sind entweder einzelne Tage (YYYY-MM-DD) oder Zeiträume
        // (YYYY-MM-DD..YYYY-MM-DD, beide Grenzen einschließlich).
        $excluded_dates  = [];
        $excluded_ranges = [];
        foreach ( array_filter( array_map('trim', explode(',', (string) $series->excluded_dates)) ) as $token ) {
            if ( strpos($token, '..') !== false ) {
                [ $from, $to ] = explode('..', $token, 2);
                $excluded_ranges[] = [ $from, $to ];
            } else {
                $excluded_dates[ $token ] = true;
            }
        }

        while ( $current <= $end_dt ) {
            $dow = (int) $current->format('N'); // 1=Mo, 7=So

            if ( in_array($dow, $days_of_week, true) ) {
                $date_str = $current->format('Y-m-d');

                // Ausnahmetermin – kein Einzeltermin an diesem Tag erzeugen.
                $is_excluded = isset( $excluded_dates[ $date_str ] );
                if ( ! $is_excluded ) {
                    foreach ( $excluded_ranges as $r ) {
                        if ( $date_str >= $r[0] && $date_str <= $r[1] ) { $is_excluded = true; break; }
                    }
                }
                if ( $is_excluded ) {
                    $current->modify('+1 day');
                    continue;
                }

                // Nicht doppelt anlegen
                $exists = $wpdb->get_var( $wpdb->prepare(
                    "SELECT id FROM {$wpdb->prefix}tb_bookings
                     WHERE recurring_id = %d AND booking_date = %s",
                    $series_id, $date_str
                ) );

                if ( ! $exists ) {
                    // Verfügbarkeit prüfen
                    if ( TB_Courts::is_slot_available($series->court_id, $date_str, $series->start_time, $series->end_time) ) {
                        $duration = ( strtotime('1970-01-01 '.$series->end_time) - strtotime('1970-01-01 '.$series->start_time) ) / 3600;

                        $wpdb->insert( $wpdb->prefix . 'tb_bookings', [
                            'court_id'      => $series->court_id,
                            'user_id'       => $series->user_id,
                            'member_id'     => $series->member_id,
                            'guest_name'    => $series->title,
                            'booking_date'  => $date_str,
                            'start_time'    => $series->start_time,
                            'end_time'      => $series->end_time,
                            'duration_hours'=> $duration,
                            'total_price'   => $series->price_per_slot,
                            'status'        => 'confirmed',
                            'payment_status'=> 'unpaid',
                            'is_recurring'  => 1,
                            'recurring_id'  => $series_id,
                            'notes'         => $series->notes,
                            'is_private_event' => (int) ($series->is_private_event ?? 0),
                            'token'         => wp_generate_password(32, false),
                        ]);
                        $generated++;
                    }
                }
            }
            $current->modify('+1 day');
        }

        return $generated;
    }

    /**
     * Liefert alle Serien für die Übersichtsliste, gruppiert: Serien mit
     * derselben series_group (gemeinsam über mehrere Plätze angelegt, z.B.
     * ein Turnier) werden zu EINEM Bündel-Eintrag zusammengefasst, mit
     * allen Platznamen zusammen und der Liste aller zugrundeliegenden
     * Serien-IDs (für gemeinsames Bearbeiten/Stornieren). Einzelserien
     * (kein series_group) bleiben eigene Einträge.
     */
    public static function get_all() {
        global $wpdb;
        $rows = $wpdb->get_results(
            "SELECT r.*, c.name as court_name FROM {$wpdb->prefix}tb_recurring r
             LEFT JOIN {$wpdb->prefix}tb_courts c ON c.id = r.court_id
             ORDER BY r.date_start DESC, r.id ASC"
        );

        $bundles = [];
        $order   = [];
        foreach ( $rows as $r ) {
            $key = $r->series_group ?: 'single-' . $r->id;
            if ( ! isset( $bundles[ $key ] ) ) {
                $bundle = clone $r;
                $bundle->ids         = [ $r->id ];
                $bundle->court_names = [ $r->court_name ];
                $bundles[ $key ] = $bundle;
                $order[] = $key;
            } else {
                $bundles[ $key ]->ids[]         = $r->id;
                $bundles[ $key ]->court_names[] = $r->court_name;
                // Bündel gilt als aktiv, solange mindestens eine der
                // zusammengehörigen Serien noch aktiv ist.
                if ( $r->is_active ) $bundles[ $key ]->is_active = 1;
            }
        }

        $result = [];
        foreach ( $order as $key ) {
            $b = $bundles[ $key ];
            $b->court_name = implode( ', ', $b->court_names );
            $result[] = $b;
        }
        return $result;
    }

    /**
     * Berechnet den Preis aller (auch bereits vergangenen) Einzelbuchungen
     * einer oder mehrerer Serien neu, gemäß der AKTUELLEN Preislogik
     * (TB_Courts::calculate_price()) – ohne die Buchungen zu löschen und
     * neu zu erzeugen (das würde neue IDs vergeben). Gedacht für Serien,
     * die vor einer Preislogik-Änderung angelegt wurden und noch mit den
     * alten Beträgen in der Datenbank stehen (z.B. Clubhaus-Termine eines
     * Turniers, die noch den alten Stundenpreis statt der neuen Regel
     * "kostenlos, außer bei privater Feier" zeigen).
     *
     * @return int Anzahl aktualisierter Buchungen
     */
    public static function recalculate_prices( $series_ids ) {
        global $wpdb;
        $series_ids = array_filter( array_map('absint', (array) $series_ids) );
        $updated = 0;
        foreach ( $series_ids as $series_id ) {
            $series = self::get_single( $series_id );
            if ( ! $series ) continue;
            $court = TB_Courts::get( $series->court_id );

            $bookings = $wpdb->get_results( $wpdb->prepare(
                "SELECT id, duration_hours, is_private_event FROM {$wpdb->prefix}tb_bookings
                 WHERE recurring_id = %d AND status != 'cancelled' AND price_manual = 0",
                $series_id
            ) );
            foreach ( $bookings as $b ) {
                $price = TB_Courts::calculate_price( $court, (float) $b->duration_hours, (bool) $b->is_private_event, true );
                $update = [ 'total_price' => $price ];
                // Payment-Status nur anfassen, wenn der neue Preis 0 ist
                // (dann ergibt "unpaid" keinen Sinn mehr) – ein bereits als
                // "paid" markierter Betrag bei weiterhin positivem Preis
                // wird NICHT zurückgesetzt.
                if ( $price <= 0 ) $update['payment_status'] = 'free';
                $wpdb->update( $wpdb->prefix . 'tb_bookings', $update, [ 'id' => $b->id ] );
                $updated++;
            }
        }
        return $updated;
    }

    /**
     * Prüft, ob ALLE übergebenen Serien-IDs vom angegebenen Nutzer selbst
     * angelegt wurden (für Helfer mit "nur eigene Serien verwalten"-Recht).
     * Eine einzelne fremde Serie im Bündel führt zu false.
     */
    public static function user_owns_series( $series_ids, $user_id ) {
        global $wpdb;
        $series_ids = array_filter( array_map('absint', (array) $series_ids) );
        if ( empty($series_ids) || ! $user_id ) return false;

        $placeholders = implode(',', array_fill(0, count($series_ids), '%d'));
        $owners = $wpdb->get_col( $wpdb->prepare(
            "SELECT DISTINCT user_id FROM {$wpdb->prefix}tb_recurring WHERE id IN ($placeholders)",
            $series_ids
        ) );
        // Alle gefundenen Serien müssen existieren und exakt diesem Nutzer gehören.
        return count($owners) === 1 && (int)$owners[0] === (int)$user_id;
    }

    public static function get_single( $series_id ) {
        global $wpdb;
        return $wpdb->get_row( $wpdb->prepare(
            "SELECT r.*, c.name as court_name FROM {$wpdb->prefix}tb_recurring r
             LEFT JOIN {$wpdb->prefix}tb_courts c ON c.id = r.court_id
             WHERE r.id = %d", $series_id
        ) );
    }

    /**
     * Bearbeitet eine bestehende Serie (z.B. um versehentlich ohne
     * Wochentage angelegte Serien zu korrigieren, statt sie stornieren und
     * komplett neu anlegen zu müssen). Ersetzt dabei alle noch nicht
     * vergangenen Einzelbuchungen dieser Serie durch neu generierte, gemäß
     * der aktualisierten Einstellungen – bereits vergangene Termine bleiben
     * als historischer Datensatz unangetastet.
     *
     * @return int|WP_Error Anzahl neu generierter Buchungen
     */
    /**
     * Bearbeitet eine oder mehrere zusammengehörige Serien gleichzeitig
     * (z.B. alle Plätze + Clubhaus eines Turniers, die TB_Recurring::create()
     * mit gemeinsamer series_group angelegt hat) – ersetzt dabei alle noch
     * nicht vergangenen Einzelbuchungen jeder betroffenen Serie durch neu
     * generierte, gemäß der aktualisierten Einstellungen. Bereits
     * vergangene Termine bleiben als historischer Datensatz unangetastet.
     *
     * @param int|int[] $series_ids Eine oder mehrere Serien-IDs (Bündel)
     * @return int|WP_Error Anzahl neu generierter Buchungen (Summe)
     */
    /**
     * Nimmt eine kommagetrennte Liste von Ausnahmen (aus dem Formular)
     * entgegen und gibt nur gültige Einträge zurück: einzelne Tage
     * (YYYY-MM-DD) oder Zeiträume (YYYY-MM-DD..YYYY-MM-DD).
     */
    private static function sanitize_excluded_dates( $raw ) {
        $raw = is_array( $raw ) ? implode(',', $raw) : (string) $raw;
        $dates = array_map('trim', explode(',', $raw));
        $valid = [];
        foreach ( $dates as $d ) {
            if ( ! $d ) continue;
            if ( preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) ) {
                $valid[] = $d;
            } elseif ( preg_match('/^(\d{4}-\d{2}-\d{2})\.\.(\d{4}-\d{2}-\d{2})$/', $d, $m) ) {
                // Zeitraum: Grenzen ggf. tauschen; ein-Tages-Zeitraum wird zum Einzeltag.
                [ $from, $to ] = $m[1] <= $m[2] ? [ $m[1], $m[2] ] : [ $m[2], $m[1] ];
                $valid[] = $from === $to ? $from : $from . '..' . $to;
            }
        }
        return array_values( array_unique( $valid ) );
    }

    public static function update( $series_ids, $data ) {
        global $wpdb;

        $series_ids = array_filter( array_map('absint', (array) $series_ids) );
        if ( empty( $series_ids ) ) return new WP_Error('not_found', __( 'Serie nicht gefunden.', 'club-manager' ));

        $start_time = sanitize_text_field( $data['start_time'] );
        $end_time   = sanitize_text_field( $data['end_time'] );
        $days       = array_values( array_unique( array_filter( array_map('absint', (array)($data['days_of_week'] ?? [])) ) ) );
        $date_start = sanitize_text_field( $data['date_start'] );
        $date_end   = sanitize_text_field( $data['date_end'] ?? '' );
        $title      = sanitize_text_field( $data['title'] ?? '' );
        $notes      = sanitize_textarea_field( $data['notes'] ?? '' );
        $link_url   = esc_url_raw( $data['link_url'] ?? '' );
        $excluded   = self::sanitize_excluded_dates( $data['excluded_dates'] ?? '' );
        $event_type = in_array( $data['event_type'] ?? '', ['training','event'], true ) ? $data['event_type'] : null;
        $hosting_fee = max( 0, floatval( $data['hosting_fee_per_day'] ?? 0 ) );
        $is_private = ! empty( $data['is_private_event'] ) ? 1 : 0;
        $member_id  = absint( $data['member_id'] ?? 0 ) ?: null;

        if ( empty( $days ) ) {
            return new WP_Error('no_days', __( 'Bitte mindestens einen Wochentag auswählen.', 'club-manager' ));
        }
        $duration = ( strtotime('1970-01-01 '.$end_time) - strtotime('1970-01-01 '.$start_time) ) / 3600;
        if ( $duration <= 0 ) return new WP_Error('bad_time', 'Endzeit muss nach Startzeit liegen.');

        $total_generated = 0;
        foreach ( $series_ids as $series_id ) {
            $series = self::get_single( $series_id );
            if ( ! $series ) continue;

            $court = TB_Courts::get( $series->court_id );
            $price = $court ? TB_Courts::calculate_price( $court, $duration, $is_private, true ) : $series->price_per_slot;

            $wpdb->update( $wpdb->prefix . 'tb_recurring', [
                'title'        => $title ?: $series->title,
                'start_time'   => $start_time,
                'end_time'     => $end_time,
                'days_of_week' => implode(',', $days),
                'date_start'   => $date_start,
                'date_end'     => $date_end ?: null,
                'price_per_slot' => $price,
                'notes'        => $notes,
                'link_url'     => $link_url,
                'excluded_dates' => $excluded ? implode(',', $excluded) : null,
                'event_type'   => $event_type,
                'hosting_fee_per_day' => $hosting_fee,
                'is_private_event' => $is_private,
                'member_id'    => $member_id,
                'is_active'    => 1,
            ], [ 'id' => $series_id ] );

            // Noch nicht vergangene Einzelbuchungen dieser Serie entfernen
            // und gemäß der aktualisierten Einstellungen neu generieren.
            $wpdb->query( $wpdb->prepare(
                "DELETE FROM {$wpdb->prefix}tb_bookings
                 WHERE recurring_id = %d AND booking_date >= CURDATE() AND status != 'cancelled'",
                $series_id
            ) );

            $result = self::generate_bookings( $series_id );
            if ( ! is_wp_error( $result ) ) $total_generated += $result;
        }

        return $total_generated;
    }

    public static function cancel_series( $series_ids ) {
        global $wpdb;
        foreach ( array_filter( array_map('absint', (array) $series_ids) ) as $series_id ) {
            // Künftige Buchungen stornieren
            $wpdb->query( $wpdb->prepare(
                "UPDATE {$wpdb->prefix}tb_bookings
                 SET status = 'cancelled', cancelled_at = NOW(), cancelled_by = %d
                 WHERE recurring_id = %d AND booking_date >= CURDATE() AND status = 'confirmed'",
                get_current_user_id(), $series_id
            ) );
            // Serie deaktivieren
            $wpdb->update( $wpdb->prefix . 'tb_recurring', ['is_active' => 0], ['id' => $series_id] );
        }
    }
}
