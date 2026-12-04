<?php
/**
 * TB_Export – CSV-Export für Buchungen und Mitglieder
 */
if ( ! defined( 'ABSPATH' ) ) exit;

class TB_Export {

    /**
     * Sendet eine CSV-Datei direkt an den Browser.
     */
    public static function send_csv( $rows, $filename ) {
        if ( ! current_user_can('manage_options') ) wp_die('Keine Berechtigung');

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . sanitize_file_name($filename) . '"');
        header('Cache-Control: no-cache, no-store');
        header('Pragma: no-cache');

        $out = fopen('php://output', 'w');
        // UTF-8 BOM für Excel
        fputs($out, "\xEF\xBB\xBF");
        foreach ( $rows as $row ) {
            fputcsv($out, $row, ';');
        }
        fclose($out);
        exit;
    }

    /**
     * Buchungs-Export
     */
    public static function bookings( $args = [] ) {
        $bookings = TB_Booking::get_list(array_merge(['limit' => 9999], $args));
        $rows = [['ID','Platz','Datum','Von','Bis','Name','E-Mail','Telefon','Preis','Status','Zahlung','Erstellt']];
        foreach ( $bookings as $b ) {
            $rows[] = [
                $b->id, $b->court_name,
                date_i18n('d.m.Y', strtotime($b->booking_date)),
                $b->start_time, $b->end_time,
                $b->guest_name, $b->guest_email, $b->guest_phone,
                number_format($b->total_price, 2, ',', '.'),
                $b->status, $b->payment_status,
                date_i18n('d.m.Y H:i', strtotime($b->created_at)),
            ];
        }
        return $rows;
    }

    /**
     * Arbeitsstunden-Export
     */
    public static function work_hours( $year = null ) {
        global $wpdb;
        $year = $year ?: date('Y');
        $rows = [['Mitglied-Nr','Vorname','Nachname','Datum','Stunden','Tätigkeit','Bestätigt von','Erstellt']];
        $records = $wpdb->get_results( $wpdb->prepare(
            "SELECT w.*, m.first_name, m.last_name, m.member_number,
                    u.display_name as confirmed_name
             FROM {$wpdb->prefix}tb_work_hours w
             JOIN {$wpdb->prefix}tb_members m ON m.id = w.member_id
             LEFT JOIN {$wpdb->users} u ON u.ID = w.confirmed_by
             WHERE YEAR(w.date) = %d
             ORDER BY m.last_name, w.date",
            $year
        ) );
        foreach ( $records as $r ) {
            $rows[] = [
                $r->member_number, $r->first_name, $r->last_name,
                date_i18n('d.m.Y', strtotime($r->date)),
                number_format($r->hours, 2, ',', '.'),
                $r->description,
                $r->confirmed_name ?? '—',
                date_i18n('d.m.Y', strtotime($r->created_at)),
            ];
        }
        return $rows;
    }

    /**
     * Arbeitsstunden-Soll/Ist-Export
     */
    public static function work_balance( $year = null ) {
        $year    = $year ?: (int) date('Y');
        $members = TB_Members::get_list(['status' => 'active', 'limit' => 9999]);
        $rows    = [['Nr','Vorname','Nachname','Kategorie','Pflicht Std.','Geleistet Std.','Fehlend Std.','Nachzahlung €']];
        foreach ( $members as $m ) {
            $bal   = TB_Members::get_work_balance($m->id, $year);
            $rows[] = [
                $m->member_number, $m->first_name, $m->last_name, $m->category_name,
                number_format($bal['required'],  2, ',', '.'),
                number_format($bal['done'],      2, ',', '.'),
                number_format($bal['missing'],   2, ',', '.'),
                number_format($bal['penalty'],   2, ',', '.'),
            ];
        }
        return $rows;
    }

    /**
     * Beitrags-Export
     */
    public static function fee_records( $year = null ) {
        $year    = $year ?: date('Y');
        $records = TB_Members::get_fee_records(['year' => $year]);
        $rows    = [['Nr','Mitglied','E-Mail','Kategorie','Betrag','Fälligkeit','Bezahlt am','Status','IBAN','Kontoinhaber']];
        foreach ( $records as $r ) {
            $rows[] = [
                $r->member_number, $r->member_name, $r->email,
                $r->category_id ?? '—',
                number_format((float)($r->amount ?? 0), 2, ',', '.'),
                $r->due_date ? date_i18n('d.m.Y', strtotime($r->due_date)) : '—',
                $r->paid_date ? date_i18n('d.m.Y', strtotime($r->paid_date)) : '—',
                $r->status,
                $r->iban ?? '—',
                $r->account_holder ?? $r->member_name,
            ];
        }
        return $rows;
    }
}
