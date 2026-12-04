<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Zahlungserinnerung: freundliche E-Mail an Zahler mit offenen Beiträgen / Arbeitsstunden-Beträgen.
 * Alles standardmäßig AUS. Manuell („Jetzt senden“) oder – wenn eingeschaltet – automatisch täglich.
 * Gehört zum Modul „Kontoauszug & Kassenbuch“ (Seite „Kassierer-Start“).
 */
class TB_Dunning {

    const DEFAULT_SUBJECT = 'Erinnerung: offene Zahlung beim {verein}';
    const DEFAULT_BODY    = "Hallo {name},\n\nbei uns sind noch folgende Beträge offen:\n\n{posten}\n\nSumme: {summe}\n\nBitte überweise den Betrag in den nächsten Tagen. Falls du schon bezahlt hast, ist diese Nachricht gegenstandslos – bitte entschuldige dann die Erinnerung.\n\nBei Fragen melde dich gern.\n\nViele Grüße\n{verein}";

    public static function init() {
        add_action( 'admin_post_tb_dunning', [ __CLASS__, 'handle' ] );
        add_action( 'tb_reminder_cron', [ __CLASS__, 'run_auto' ], 30 );
    }

    public static function cfg() {
        $g = fn( $k, $d ) => TB_Database::get_setting( $k, $d );
        return [
            'on'       => $g( 'dunning_on', '0' ) === '1',
            'auto'     => $g( 'dunning_auto', '0' ) === '1',
            'grace'    => max( 0, (int) $g( 'dunning_grace', 14 ) ),      // Tage nach Fälligkeit, bevor erinnert wird
            'interval' => max( 7, (int) $g( 'dunning_interval', 30 ) ),   // Mindestabstand zwischen zwei Erinnerungen
            'max'      => max( 1, (int) $g( 'dunning_max', 3 ) ),          // höchstens so viele Erinnerungen je Zahler
            'subject'  => (string) $g( 'dunning_subject', self::DEFAULT_SUBJECT ),
            'body'     => (string) $g( 'dunning_body', self::DEFAULT_BODY ),
        ];
    }

    private static function log() { $l = get_option( 'tb_dunning_log', [] ); return is_array( $l ) ? $l : []; }

    /** Zahler mit überfälligen Posten. [ payer_id => [ name, email, items[], sum, last, n, ok, why ] ] */
    public static function candidates() {
        global $wpdb; $p = $wpdb->prefix; $c = self::cfg(); $log = self::log(); $out = [];
        $limit = gmdate( 'Y-m-d', strtotime( current_time( 'Y-m-d' ) . ' -' . $c['grace'] . ' days' ) );
        foreach ( [ 'fee' => [ 'tb_fee_records', 'Mitgliedsbeitrag' ], 'work' => [ 'tb_work_hours_dues', 'Ersatzzahlung Arbeitsstunden' ] ] as $type => [ $tbl, $label ] ) {
            $rows = $wpdb->get_results( $wpdb->prepare(
                "SELECT f.id, f.amount, f.year, f.due_date, COALESCE(NULLIF(m.paid_via_member_id,0), m.id) payer, CONCAT(m.first_name,' ',m.last_name) name
                   FROM {$p}{$tbl} f JOIN {$p}tb_members m ON m.id = f.member_id
                  WHERE f.status = 'open' AND f.amount > 0 AND m.anonymized_at IS NULL AND COALESCE(f.due_date, DATE(f.created_at)) <= %s ORDER BY f.year, f.id", $limit ) );
            foreach ( (array) $rows as $r ) {
                $pid = (int) $r->payer;
                $out[ $pid ]['items'][] = [ 'text' => $label . ' ' . (int) $r->year . ' (' . $r->name . ')', 'amount' => (float) $r->amount ];
            }
        }
        foreach ( $out as $pid => &$o ) {
            $m = $wpdb->get_row( $wpdb->prepare( "SELECT first_name, last_name, email, status FROM {$p}tb_members WHERE id = %d", $pid ) );
            $o['name'] = $m ? trim( $m->first_name . ' ' . $m->last_name ) : '—'; $o['first'] = $m ? $m->first_name : '';
            $o['email'] = $m ? trim( (string) $m->email ) : '';
            $o['sum'] = round( array_sum( array_column( $o['items'], 'amount' ) ), 2 );
            $l = $log[ $pid ] ?? [ 'ts' => 0, 'n' => 0 ]; $o['last'] = (int) $l['ts']; $o['n'] = (int) $l['n'];
            $o['ok'] = true; $o['why'] = '';
            if ( ! $m || $m->status === 'inactive' ) { $o['ok'] = false; $o['why'] = 'Mitglied nicht aktiv'; }
            elseif ( ! is_email( $o['email'] ) ) { $o['ok'] = false; $o['why'] = 'keine gültige E-Mail-Adresse'; }
            elseif ( $o['n'] >= $c['max'] ) { $o['ok'] = false; $o['why'] = 'Höchstzahl von ' . $c['max'] . ' Erinnerungen erreicht – bitte persönlich nachfassen'; }
            elseif ( $o['last'] && time() - $o['last'] < $c['interval'] * DAY_IN_SECONDS ) { $o['ok'] = false; $o['why'] = 'zuletzt am ' . date_i18n( 'd.m.Y', $o['last'] ) . ' erinnert (Mindestabstand ' . $c['interval'] . ' Tage)'; }
        }
        unset( $o );
        uasort( $out, fn( $a, $b ) => strcmp( $a['name'], $b['name'] ) );
        return $out;
    }

    /** Text aus der Vorlage bauen. */
    public static function render( $tpl, array $o ) {
        $lines = ''; foreach ( $o['items'] as $i ) $lines .= '- ' . $i['text'] . ': ' . TB_Bank::money( $i['amount'] ) . "\n";
        return strtr( $tpl, [ '{name}' => $o['first'] ?: $o['name'], '{posten}' => rtrim( $lines ), '{summe}' => TB_Bank::money( $o['sum'] ), '{verein}' => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) ] );
    }

    public static function send_to( $pid, ?array $cands = null ) {
        $cands = $cands ?? self::candidates(); $o = $cands[ $pid ] ?? null; $c = self::cfg();
        if ( ! $o || ! $o['ok'] ) return false;
        $sent = TB_Mailer::send_and_archive( $o['email'], self::render( $c['subject'], $o ), self::render( $c['body'], $o ) );
        if ( $sent ) {
            $log = self::log(); $log[ $pid ] = [ 'ts' => time(), 'n' => ( (int) ( $log[ $pid ]['n'] ?? 0 ) ) + 1 ]; update_option( 'tb_dunning_log', $log, false );
            if ( class_exists( 'TB_Audit' ) ) TB_Audit::log( 'dunning_sent', 'member', $pid, 'Zahlungserinnerung gesendet', [ 'summe' => $o['sum'] ] );
        }
        return (bool) $sent;
    }

    /** Täglich per Cron – nur wenn „Erinnerung“ und „automatisch“ eingeschaltet sind. */
    public static function run_auto() {
        $c = self::cfg(); if ( ! $c['on'] || ! $c['auto'] ) return;
        $cands = self::candidates(); $n = 0;
        foreach ( $cands as $pid => $o ) { if ( $n >= 30 ) break; if ( $o['ok'] && self::send_to( $pid, $cands ) ) $n++; }
    }

    /** Erinnerung zurücksetzen (z. B. nach Vereinbarung). */
    public static function handle() {
        if ( ! TB_Bank::can() ) wp_die( 'Keine Berechtigung.', '', [ 'response' => 403 ] );
        check_admin_referer( 'tb_dunning' );
        $op = sanitize_key( $_POST['op'] ?? '' ); $back = [ 'page' => 'tennis-treasurer', 'view' => 'dunning' ];
        if ( $op === 'save' ) {
            $u = fn( $k, $v ) => TB_Database::update_setting( $k, $v );
            $u( 'dunning_on', ! empty( $_POST['on'] ) ? '1' : '0' ); $u( 'dunning_auto', ! empty( $_POST['auto'] ) ? '1' : '0' );
            $u( 'dunning_grace', (string) max( 0, min( 365, absint( $_POST['grace'] ?? 14 ) ) ) );
            $u( 'dunning_interval', (string) max( 7, min( 365, absint( $_POST['interval'] ?? 30 ) ) ) );
            $u( 'dunning_max', (string) max( 1, min( 10, absint( $_POST['max'] ?? 3 ) ) ) );
            $subj = sanitize_text_field( wp_unslash( $_POST['subject'] ?? '' ) ); $body = sanitize_textarea_field( wp_unslash( $_POST['body'] ?? '' ) );
            $u( 'dunning_subject', $subj !== '' ? $subj : self::DEFAULT_SUBJECT ); $u( 'dunning_body', $body !== '' ? $body : self::DEFAULT_BODY );
            $back['ok'] = 1;
        } elseif ( in_array( $op, [ 'send', 'send_all' ], true ) ) {
            if ( ! self::cfg()['on'] ) { $back['err'] = rawurlencode( 'Die Zahlungserinnerung ist ausgeschaltet.' ); }
            else {
                $cands = self::candidates(); $n = 0;
                $ids = $op === 'send' ? [ absint( $_POST['payer'] ?? 0 ) ] : array_keys( array_filter( $cands, fn( $o ) => $o['ok'] ) );
                foreach ( array_slice( $ids, 0, 60 ) as $pid ) if ( self::send_to( (int) $pid, $cands ) ) $n++;
                $back['sent'] = $n;
            }
        } elseif ( $op === 'reset' ) {
            $log = self::log(); unset( $log[ absint( $_POST['payer'] ?? 0 ) ] ); update_option( 'tb_dunning_log', $log, false ); $back['ok'] = 1;
        }
        wp_safe_redirect( add_query_arg( $back, admin_url( 'admin.php' ) ) ); exit;
    }
}
