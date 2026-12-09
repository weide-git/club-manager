<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Erinnerung an Mitglieder, denen Arbeitsstunden fehlen (manuell ausgelöst, keine Automatik).
 * Versand über die Rundmail-Technik (Kampagne mit Fortschritt), jede Mail einzeln mit persönlichen Werten:
 * {vorname} {name} {jahr} {pflicht} {geleistet} {fehlend} {betrag} {frist}. Merkt sich je Jahr, wer wann erinnert wurde.
 */
class TB_Work_Reminder {

    public static function default_subject() { return 'Erinnerung: Arbeitsstunden {jahr}'; }
    public static function default_body() {
        return __( "<p>Hallo {vorname},</p>\n<p>laut unseren Unterlagen hast du für {jahr} bisher {geleistet} von {pflicht} Arbeitsstunden geleistet – es fehlen noch <strong>{fehlend} Stunden</strong>.</p>\n", 'club-manager' )
             . __( "<p>Werden die Stunden bis zum {frist} nicht geleistet, wird laut Beitragsordnung eine Ausgleichszahlung von <strong>{betrag}</strong> fällig, die wir per Lastschrift einziehen.</p>\n", 'club-manager' )
             . __( "<p>Termine für Arbeitseinsätze erfährst du vom Vorstand. Falls du bereits Stunden geleistet hast, die hier fehlen, gib uns bitte kurz Bescheid.</p>\n<p>Sportliche Grüße<br>Dein Vorstand</p>", 'club-manager' );
    }

    /** Aktive Mitglieder mit fehlenden Stunden: [ [ member, balance ], … ] */
    public static function open_list( $year ) {
        $out = [];
        foreach ( TB_Members::get_list( [ 'status' => 'active', 'limit' => 9999 ] ) as $m ) {
            $b = TB_Members::get_work_balance( $m->id, $year );
            if ( $b && $b['missing'] > 0.001 ) $out[ (int) $m->id ] = [ $m, $b ];
        }
        return $out;
    }

    public static function vars( $m, $b, $year, $deadline ) {
        $h = fn( $v ) => rtrim( rtrim( number_format( (float) $v, 1, ',', '.' ), '0' ), ',' );
        return [ 'jahr' => (string) $year, 'pflicht' => $h( $b['required'] ), 'geleistet' => $h( $b['done'] ), 'fehlend' => $h( $b['missing'] ),
                 'betrag' => number_format( (float) $b['penalty'], 2, ',', '.' ) . ' €', 'frist' => $deadline ? date_i18n( 'd.m.Y', strtotime( $deadline ) ) : '31.12.' . $year ];
    }

    /** Wer wurde für dieses Jahr wann erinnert? [ member_id => 'Y-m-d' ] */
    public static function reminded( $year ) { $v = json_decode( (string) TB_Database::get_setting( 'work_reminded_' . (int) $year, '' ), true ); return is_array( $v ) ? $v : []; }

    /** Erinnerung als Kampagne anlegen. Gibt die Kampagnen-ID oder WP_Error zurück. */
    public static function start( $year, array $ids, $subject, $body, $deadline ) {
        if ( ! TB_Modules::enabled( 'email' ) ) return new WP_Error( 'email', __( 'Für den Versand muss das Modul „E-Mail an Mitglieder“ eingeschaltet sein.', 'club-manager' ) );
        $list = self::open_list( $year ); $rec = [];
        foreach ( $ids as $id ) {
            if ( ! isset( $list[ $id ] ) ) continue;
            [ $m, $b ] = $list[ $id ];
            if ( ! is_email( $m->email ) ) continue;
            $rec[] = [ 'member_id' => (int) $m->id, 'email' => $m->email, 'name' => trim( $m->first_name . ' ' . $m->last_name ), 'vars' => self::vars( $m, $b, $year, $deadline ) ];
        }
        if ( ! $rec ) return new WP_Error( 'none', __( 'Keine ausgewählten Mitglieder mit fehlenden Stunden und gültiger E-Mail-Adresse.', 'club-manager' ) );
        $id = TB_Bulk_Email::create_campaign( $subject, $body, $rec, [ 'send_mode' => 'single',
            'from_name' => TB_Database::get_setting( 'bulk_email_from_name', '' ), 'from_email' => TB_Database::get_setting( 'bulk_email_from', '' ), 'reply_to' => TB_Database::get_setting( 'bulk_email_reply_to', '' ),
            'filter_desc' => sprintf( 'Erinnerung Arbeitsstunden %d (%d Mitglieder)', $year, count( $rec ) ) ] );
        $done = self::reminded( $year ); foreach ( $rec as $r ) $done[ $r['member_id'] ] = current_time( 'Y-m-d' );
        TB_Database::update_setting( 'work_reminded_' . (int) $year, wp_json_encode( $done ) );
        TB_Database::update_setting( 'work_reminder_subject', $subject ); TB_Database::update_setting( 'work_reminder_body', $body );
        if ( $deadline ) TB_Database::update_setting( 'work_reminder_deadline_' . (int) $year, $deadline );
        TB_Audit::log( 'create', 'member', 0, 'Erinnerung Arbeitsstunden ' . $year, [ 'Empfänger' => count( $rec ) ] );
        return $id;
    }

    /** Testmail an die eigene Adresse mit den Werten des ersten ausgewählten Mitglieds. */
    public static function test( $year, array $ids, $subject, $body, $deadline ) {
        $list = self::open_list( $year ); $first = null;
        foreach ( $ids as $id ) if ( isset( $list[ $id ] ) ) { $first = $list[ $id ]; break; }
        if ( ! $first ) $first = reset( $list ) ?: null;
        if ( ! $first ) return new WP_Error( 'none', __( 'Es gibt keine Mitglieder mit fehlenden Stunden.', 'club-manager' ) );
        [ $m, $b ] = $first; $v = self::vars( $m, $b, $year, $deadline ) + [ 'vorname' => $m->first_name, 'name' => trim( $m->first_name . ' ' . $m->last_name ) ];
        foreach ( $v as $k => $x ) { $body = str_replace( '{' . $k . '}', esc_html( $x ), $body ); $subject = str_replace( '{' . $k . '}', $x, $subject ); }
        $me = wp_get_current_user()->user_email;
        return TB_Mailer::send_and_archive( $me, '[Test] ' . $subject, $body, [ 'Content-Type: text/html; charset=UTF-8' ], [], false ) ? $me : new WP_Error( 'mail', __( 'Die Testmail konnte nicht gesendet werden.', 'club-manager' ) );
    }
}
