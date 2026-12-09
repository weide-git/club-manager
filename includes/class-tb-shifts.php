<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Dienstpläne (Modul „shifts“, Standard aus): z. B. Kirmes-Stand, Vereinsfest.
 * Ein Plan hat Dienste (Zeit, Anzahl Helfer, Stunden je Person). Helfer tragen sich über einen Link ohne Anmeldung ein
 * (Doodle-Prinzip). Mitglieder werden an der E-Mail-Adresse erkannt; nicht Zuordenbare ordnet das Backend zu.
 * Nach dem Termin werden die Stunden bestätigt und als Arbeitsstunden gebucht (tb_work_hours).
 */
class TB_Shifts {

    const NAMES = [ 'short' => 'Kurz (Max M.)', 'full' => 'Voller Name', 'none' => 'Keine Namen (nur „belegt“)' ];

    public static function active() { return TB_Modules::enabled( 'shifts' ); }
    public static function can()    { return self::active() && ( current_user_can( 'administrator' ) || TB_Roles::user_can( 'tb_manage_work_hours' ) ); }
    private static function t( $n ) { global $wpdb; return $wpdb->prefix . $n; }

    public static function init() {
        add_action( 'template_redirect',          [ __CLASS__, 'public_page' ], 1 );
        add_shortcode( 'club_shifts',             [ __CLASS__, 'shortcode' ] );
        add_action( 'admin_post_tb_shifts',       [ __CLASS__, 'handle' ] );
        add_action( 'admin_post_tb_shifts_print', [ __CLASS__, 'print_view' ] );
        add_action( 'tb_cleanup_cron',            [ __CLASS__, 'cleanup' ] );
        if ( is_admin() ) self::migrate();
    }

    /** Spalten für „Abmelden“ nachrüsten (Update von 2.83.0). */
    public static function migrate() {
        global $wpdb; if ( TB_Database::get_setting( 'shifts_v2', '0' ) === '1' ) return;
        $t = self::t( 'tb_shift_plans' ); if ( ! $wpdb->get_var( "SHOW TABLES LIKE '{$t}'" ) ) return;
        $have = (array) $wpdb->get_col( "SHOW COLUMNS FROM {$t}" );
        if ( ! in_array( 'allow_cancel', $have, true ) ) $wpdb->query( "ALTER TABLE {$t} ADD COLUMN allow_cancel TINYINT(1) NOT NULL DEFAULT 0 AFTER ask_phone" );
        if ( ! in_array( 'cancel_days', $have, true ) )  $wpdb->query( "ALTER TABLE {$t} ADD COLUMN cancel_days SMALLINT UNSIGNED NOT NULL DEFAULT 0 AFTER allow_cancel" );
        if ( ! in_array( 'cancel_info', $have, true ) )  $wpdb->query( "ALTER TABLE {$t} ADD COLUMN cancel_info VARCHAR(255) DEFAULT NULL AFTER cancel_days" );
        TB_Database::update_setting( 'shifts_v2', '1' );
    }

    /** Darf sich jemand von diesem Dienst noch selbst abmelden? (Plan-Schalter und Frist in Tagen vor dem Dienst) */
    public static function can_cancel( $plan, $slot ) {
        if ( empty( $plan->allow_cancel ) || ! $slot ) return false;
        $days = (int) ( $plan->cancel_days ?? 0 );
        return $days <= 0 || strtotime( $slot->slot_date . ' 00:00:00' ) - current_time( 'timestamp' ) >= $days * DAY_IN_SECONDS;
    }


    // ── Daten ─────────────────────────────────────────────────────────────

    public static function plans() { global $wpdb; return (array) $wpdb->get_results( "SELECT p.*, (SELECT COUNT(*) FROM " . self::t('tb_shift_slots') . " s WHERE s.plan_id = p.id) slots, (SELECT COUNT(*) FROM " . self::t('tb_shift_signups') . " u WHERE u.plan_id = p.id AND u.status <> 'cancelled') signups, (SELECT COUNT(*) FROM " . self::t('tb_shift_signups') . " u WHERE u.plan_id = p.id AND u.status = 'signed' AND u.member_id IS NULL) unassigned FROM " . self::t('tb_shift_plans') . " p ORDER BY p.id DESC" ); }
    public static function plan( $id )      { global $wpdb; return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM " . self::t('tb_shift_plans') . " WHERE id = %d", (int) $id ) ); }
    public static function plan_by_token( $tok ) { global $wpdb; $tok = preg_replace( '/[^a-z0-9]/i', '', (string) $tok ); return $tok === '' ? null : $wpdb->get_row( $wpdb->prepare( "SELECT * FROM " . self::t('tb_shift_plans') . " WHERE token = %s", $tok ) ); }
    public static function slots( $plan_id ) { global $wpdb; return (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM " . self::t('tb_shift_slots') . " WHERE plan_id = %d ORDER BY slot_date, start_time, id", (int) $plan_id ) ); }
    public static function signups( $plan_id ) {
        global $wpdb; $out = [];
        foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM " . self::t('tb_shift_signups') . " WHERE plan_id = %d AND status <> 'cancelled' ORDER BY created_at, id", (int) $plan_id ) ) as $u ) $out[ (int) $u->slot_id ][] = $u;
        return $out;
    }
    public static function link( $plan ) { return TB_Frontend::url( 'tb_shifts', $plan->token ); }
    public static function slot_hours( $s ) {
        if ( (float) $s->hours > 0 ) return (float) $s->hours;
        if ( $s->start_time && $s->end_time ) { $d = ( strtotime( $s->end_time ) - strtotime( $s->start_time ) ) / 3600; if ( $d < 0 ) $d += 24; return round( $d * 4 ) / 4; }
        return 0.0;
    }
    public static function slot_label( $s ) {
        return wp_date( 'D, d.m.', strtotime( $s->slot_date ) ) . ( $s->start_time ? ', ' . substr( $s->start_time, 0, 5 ) . ( $s->end_time ? '–' . substr( $s->end_time, 0, 5 ) : '' ) . ' Uhr' : '' );
    }
    private static function display_name( $name, $mode ) {
        if ( $mode === 'full' ) return $name;
        $p = preg_split( '/\s+/', trim( $name ) ); $first = array_shift( $p );
        return $p ? $first . ' ' . mb_substr( end( $p ), 0, 1 ) . '.' : $first;
    }
    private static function is_closed( $plan ) { return $plan->status !== 'open' || ( $plan->signup_until && strtotime( $plan->signup_until ) < current_time( 'timestamp' ) ); }

    /** Mitglied zu Name/E-Mail finden: [ id, 'email'|'name'|'' ]. */
    public static function match_member( $name, $email ) {
        global $wpdb; $m = self::t( 'tb_members' );
        if ( $email !== '' ) {
            $ids = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM {$m} WHERE anonymized_at IS NULL AND (LOWER(email) = %s OR LOWER(email2) = %s)", strtolower( $email ), strtolower( $email ) ) );
            if ( count( $ids ) === 1 ) return [ (int) $ids[0], 'email' ];
        }
        $n = trim( preg_replace( '/\s+/', ' ', $name ) );
        if ( $n !== '' ) {
            $ids = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM {$m} WHERE anonymized_at IS NULL AND status <> 'pending_approval' AND (LOWER(CONCAT(first_name,' ',last_name)) = %s OR LOWER(CONCAT(last_name,' ',first_name)) = %s)", mb_strtolower( $n ), mb_strtolower( $n ) ) );
            if ( count( $ids ) === 1 ) return [ (int) $ids[0], 'name' ];
        }
        return [ null, '' ];
    }

    // ── Öffentliche Seite ─────────────────────────────────────────────────

    public static function shortcode( $atts ) {
        if ( ! self::active() ) return '';
        $a = shortcode_atts( [ 'plan' => '' ], $atts ); $tok = $a['plan'] ?: ( $_GET['tb_shifts'] ?? '' );
        $plan = self::plan_by_token( $tok ); if ( ! $plan ) return '';
        return self::render( $plan, self::process_post( $plan ), true );
    }

    public static function public_page() {
        if ( ! isset( $_GET['tb_shifts'] ) ) return;
        nocache_headers(); header( 'X-Robots-Tag: noindex, nofollow' );
        $plan = self::active() ? self::plan_by_token( wp_unslash( $_GET['tb_shifts'] ) ) : null;
        if ( ! $plan ) { status_header( 404 ); wp_die( __( 'Dieser Dienstplan wurde nicht gefunden oder ist nicht mehr verfügbar.', 'club-manager' ), 'Nicht gefunden', [ 'response' => 404 ] ); }
        $res = self::process_post( $plan );
        if ( ! empty( $res['redirect'] ) ) { wp_safe_redirect( $res['redirect'] ); exit; }
        TB_Frontend::emit( 'Dienstplan: ' . $plan->title, self::render( $plan, $res, false ), 760 );
    }

    /** Verarbeitet Eintragen/Austragen. Rückgabe: [ 'error'=>…, 'ok'=>…, 'redirect'=>…, 'vals'=>… ] */
    private static function process_post( $plan ) {
        $res = [];
        if ( ( $_SERVER['REQUEST_METHOD'] ?? '' ) !== 'POST' || empty( $_POST['tb_shift_op'] ) ) {
            if ( ! empty( $_GET['ok'] ) ) $res['ok'] = $_GET['ok'] === 'cancel' ? __( 'Dein Eintrag wurde entfernt.', 'club-manager' ) : __( 'Danke, du bist eingetragen! ', 'club-manager' ) . ( $plan->send_mail ? ( $plan->allow_cancel ? __( 'Eine Bestätigung mit Abmelde-Link ist unterwegs.', 'club-manager' ) : __( 'Eine Bestätigung ist unterwegs.', 'club-manager' ) ) : '' );
            return $res;
        }
        global $wpdb; $su = self::t( 'tb_shift_signups' ); $post = wp_unslash( $_POST );
        $ip = md5( $_SERVER['REMOTE_ADDR'] ?? '' ); $rl = 'tb_shift_rl_' . $ip; $n = (int) get_transient( $rl );
        if ( $n >= 25 ) return [ 'error' => __( 'Zu viele Versuche. Bitte später noch einmal probieren.', 'club-manager' ) ];
        set_transient( $rl, $n + 1, HOUR_IN_SECONDS );
        $base = self::link( $plan );

        if ( $post['tb_shift_op'] === 'cancel' ) {
            $tok = preg_replace( '/[^a-z0-9]/i', '', $post['cancel'] ?? '' ); $ids = array_map( 'absint', (array) ( $post['su'] ?? [] ) );
            if ( $tok === '' || ! $ids ) return [ 'error' => __( 'Bitte wähle aus, was du absagen möchtest.', 'club-manager' ), 'cancel' => $tok ];
            if ( empty( $plan->allow_cancel ) ) return [ 'error' => __( 'Selbst abmelden ist bei diesem Plan nicht vorgesehen.', 'club-manager' ) . ( $plan->cancel_info ? ' ' . $plan->cancel_info : '' ) ];
            $by = []; foreach ( self::slots( $plan->id ) as $s ) $by[ (int) $s->id ] = $s; $n = 0; $late = 0;
            foreach ( $ids as $id ) {
                $row = $wpdb->get_row( $wpdb->prepare( "SELECT id, slot_id FROM {$su} WHERE id = %d AND plan_id = %d AND cancel_token = %s AND status = 'signed'", $id, $plan->id, $tok ) );
                if ( ! $row ) continue;
                if ( ! self::can_cancel( $plan, $by[ (int) $row->slot_id ] ?? null ) ) { $late++; continue; }
                $wpdb->update( $su, [ 'status' => 'cancelled' ], [ 'id' => $row->id ] ); $n++;
            }
            if ( ! $n ) return [ 'error' => __( 'Die Abmelde-Frist ist vorbei.', 'club-manager' ) . ( $plan->cancel_info ? ' ' . $plan->cancel_info : __( ' Bitte melde dich bei den Organisatoren.', 'club-manager' ) ), 'cancel' => $tok ];
            return [ 'redirect' => add_query_arg( 'ok', 'cancel', $base ) ];
        }

        // Eintragen – Spamschutz: Honigtopf, Mindestdauer, Zeitfenster
        $vals = [ 'name' => sanitize_text_field( $post['name'] ?? '' ), 'email' => sanitize_email( $post['email'] ?? '' ), 'phone' => sanitize_text_field( $post['phone'] ?? '' ), 'note' => sanitize_text_field( $post['note'] ?? '' ), 'slots' => array_map( 'absint', (array) ( $post['slots'] ?? [] ) ) ];
        if ( ! empty( $post['website'] ) || time() - (int) ( $post['t'] ?? 0 ) < 3 ) return [ 'error' => __( 'Bitte noch einmal absenden.', 'club-manager' ), 'vals' => $vals ];
        if ( self::is_closed( $plan ) ) return [ 'error' => __( 'Die Eintragung ist geschlossen.', 'club-manager' ), 'vals' => $vals ];
        if ( mb_strlen( $vals['name'] ) < 3 || strpos( $vals['name'], ' ' ) === false ) return [ 'error' => __( 'Bitte Vor- und Nachname angeben.', 'club-manager' ), 'vals' => $vals ];
        if ( ! is_email( $vals['email'] ) ) return [ 'error' => __( 'Bitte eine gültige E-Mail-Adresse angeben (für Bestätigung und Absage).', 'club-manager' ), 'vals' => $vals ];
        if ( ! $vals['slots'] ) return [ 'error' => __( 'Bitte mindestens einen Dienst auswählen.', 'club-manager' ), 'vals' => $vals ];
        $slots = []; foreach ( self::slots( $plan->id ) as $s ) $slots[ (int) $s->id ] = $s;
        [ $mid, $kind ] = self::match_member( $vals['name'], $vals['email'] );
        $tok = wp_generate_password( 24, false ); $done = []; $full = [];
        foreach ( array_unique( $vals['slots'] ) as $sid ) {
            if ( ! isset( $slots[ $sid ] ) ) continue;
            $taken = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$su} WHERE slot_id = %d AND status IN ('signed','done')", $sid ) );
            $dup   = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$su} WHERE slot_id = %d AND status IN ('signed','done') AND LOWER(email) = %s", $sid, strtolower( $vals['email'] ) ) );
            if ( $dup ) continue;
            if ( $taken >= (int) $slots[ $sid ]->needed ) { $full[] = $slots[ $sid ]->title; continue; }
            $wpdb->insert( $su, [ 'plan_id' => $plan->id, 'slot_id' => $sid, 'name' => mb_substr( $vals['name'], 0, 150 ), 'email' => $vals['email'], 'phone' => $plan->ask_phone ? mb_substr( $vals['phone'], 0, 50 ) : null, 'note' => mb_substr( $vals['note'], 0, 255 ), 'member_id' => $mid, 'match_kind' => $kind, 'status' => 'signed', 'cancel_token' => $tok ] );
            $done[] = $slots[ $sid ];
        }
        if ( ! $done ) return [ 'error' => $full ? __( 'Leider ist inzwischen alles Gewählte belegt: ', 'club-manager' ) . implode( ', ', $full ) . '.' : __( 'Du bist für die gewählten Dienste bereits eingetragen.', 'club-manager' ), 'vals' => $vals ];
        if ( $plan->send_mail ) self::mail_confirmation( $plan, $vals, $done, $tok );
        return [ 'redirect' => add_query_arg( 'ok', '1', $base ) . ( $full ? '&full=' . rawurlencode( implode( ', ', $full ) ) : '' ) ];
    }

    private static function mail_confirmation( $plan, $vals, array $slots, $tok ) {
        $club = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ); $lines = '';
        foreach ( $slots as $s ) $lines .= '- ' . $s->title . ', ' . self::slot_label( $s ) . "\n";
        $tail = '';
        if ( ! empty( $plan->allow_cancel ) ) {
            $d = (int) $plan->cancel_days;
            $tail = __( "\nFalls etwas dazwischenkommt, kannst du dich hier wieder austragen", 'club-manager' ) . ( $d > 0 ? " (bis {$d} Tage vor dem Dienst)" : '' ) . ":\n" . TB_Frontend::url( 'tb_shifts', $plan->token, [ 'cancel' => $tok ] ) . "\n";
        } else $tail = __( "\nDie Eintragung ist verbindlich. ", 'club-manager' ) . ( $plan->cancel_info ? $plan->cancel_info : __( 'Wenn etwas dazwischenkommt, melde dich bitte rechtzeitig bei uns und suche nach Möglichkeit selbst Ersatz.', 'club-manager' ) ) . "\n";
        $body = sprintf( __( "Hallo %1$s,\n\ndanke, du bist für \"%2$s\" eingetragen:\n\n%3$s%4$s\nViele Grüße\n%5$s", 'club-manager' ), $vals['name'], $plan->title, $lines, $tail, $club );
        TB_Mailer::send_and_archive( $vals['email'], __( 'Deine Eintragung: ', 'club-manager' ) . $plan->title, $body );
    }

    private static function render( $plan, array $res, $embedded ) {
        global $wpdb; $su = self::signups( $plan->id ); $slots = self::slots( $plan->id ); $v = $res['vals'] ?? []; $closed = self::is_closed( $plan );
        $e = 'esc_html'; $o = '<div class="tb-shifts" style="background:#fff;border:1px solid #dcdcde;border-radius:10px;padding:16px 18px">';
        $o .= '<h1 style="font-size:22px;margin:0 0 6px">' . $e( $plan->title ) . '</h1>';
        if ( $plan->description ) $o .= '<p style="margin:0 0 10px;white-space:pre-line">' . $e( $plan->description ) . '</p>';
        if ( ! empty( $res['ok'] ) ) $o .= '<p style="background:#e6f4ea;border:1px solid #1a7f37;border-radius:6px;padding:8px 12px">✔ ' . $e( $res['ok'] ) . ( ! empty( $_GET['full'] ) ? ' Nicht mehr frei war: ' . $e( wp_unslash( $_GET['full'] ) ) . '.' : '' ) . '</p>';
        if ( ! empty( $res['error'] ) ) $o .= '<p style="background:#fcebea;border:1px solid #b32d2e;border-radius:6px;padding:8px 12px">' . $e( $res['error'] ) . '</p>';

        // Abmelden
        if ( ( ! empty( $_GET['cancel'] ) || ! empty( $res['cancel'] ) ) && empty( $plan->allow_cancel ) ) return $o . __( '<p>Selbst abmelden ist bei diesem Plan nicht vorgesehen.', 'club-manager' ) . ( $plan->cancel_info ? ' ' . $e( $plan->cancel_info ) : __( ' Bitte melde dich bei den Organisatoren.', 'club-manager' ) ) . '</p><p><a href="' . esc_url( self::link( $plan ) ) . '">Zum Dienstplan</a></p></div>';
        if ( ! empty( $_GET['cancel'] ) || ! empty( $res['cancel'] ) ) {
            $tok = preg_replace( '/[^a-z0-9]/i', '', wp_unslash( $_GET['cancel'] ?? $res['cancel'] ) );
            $mine = $tok === '' ? [] : (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM " . self::t('tb_shift_signups') . " WHERE plan_id = %d AND cancel_token = %s AND status = 'signed'", $plan->id, $tok ) );
            $by = []; foreach ( $slots as $s ) $by[ (int) $s->id ] = $s;
            if ( ! $mine ) return $o . __( '<p>Hier ist nichts (mehr) zum Absagen eingetragen.</p><p><a href="', 'club-manager' ) . esc_url( self::link( $plan ) ) . '">Zum Dienstplan</a></p></div>';
            $o .= '<h2 style="font-size:17px">Austragen</h2><form method="post" action="' . esc_url( self::link( $plan ) ) . '"><input type="hidden" name="tb_shift_op" value="cancel"><input type="hidden" name="cancel" value="' . esc_attr( $tok ) . '">';
            foreach ( $mine as $u ) { $s = $by[ (int) $u->slot_id ] ?? null; if ( ! $s ) continue; $ok = self::can_cancel( $plan, $s ); $o .= '<p style="margin:4px 0"><label><input type="checkbox" name="su[]" value="' . (int) $u->id . '" ' . ( $ok ? 'checked' : 'disabled' ) . '> ' . $e( $s->title . ' – ' . self::slot_label( $s ) ) . ( $ok ? '' : __( ' (Frist vorbei – bitte bei den Organisatoren melden)', 'club-manager' ) ) . '</label></p>'; }
            return $o . '<p><button style="background:#b32d2e;color:#fff;border:0;border-radius:6px;padding:10px 18px;font-size:15px">Austragen</button> <a href="' . esc_url( self::link( $plan ) ) . '">Abbrechen</a></p></form></div>';
        }

        if ( $closed ) $o .= __( '<p style="color:#b45309">Die Eintragung ist geschlossen.</p>', 'club-manager' );
        $o .= $closed ? '' : '<form method="post" action="' . esc_url( self::link( $plan ) ) . '"><input type="hidden" name="tb_shift_op" value="signup"><input type="hidden" name="t" value="' . time() . '"><div style="position:absolute;left:-9999px"><input name="website" tabindex="-1" autocomplete="off"></div>';
        $last = ''; $any = false;
        foreach ( $slots as $s ) {
            $day = wp_date( 'l, d. F Y', strtotime( $s->slot_date ) );
            if ( $day !== $last ) { $o .= '<h2 style="font-size:16px;margin:16px 0 6px;border-bottom:1px solid #eee;padding-bottom:4px">' . $e( $day ) . '</h2>'; $last = $day; }
            $list = $su[ (int) $s->id ] ?? []; $taken = count( $list ); $free = max( 0, (int) $s->needed - $taken ); $pct = (int) $s->needed ? min( 100, round( 100 * $taken / (int) $s->needed ) ) : 100;
            $names = []; foreach ( $list as $u ) $names[] = $plan->show_names === 'none' ? 'belegt' : self::display_name( $u->name, $plan->show_names );
            $mine = in_array( (int) $s->id, (array) ( $v['slots'] ?? [] ), true );
            $o .= '<label style="display:block;border:1px solid #dcdcde;border-radius:8px;padding:8px 12px;margin:6px 0;' . ( $free || $closed ? '' : 'opacity:.6' ) . '">';
            if ( ! $closed ) $o .= '<input type="checkbox" name="slots[]" value="' . (int) $s->id . '" ' . ( $free ? '' : 'disabled' ) . ( $mine ? ' checked' : '' ) . ' style="margin-right:8px">';
            $o .= '<strong>' . $e( $s->title ) . '</strong> <span style="color:#646970">' . $e( ( $s->start_time ? substr( $s->start_time, 0, 5 ) . ( $s->end_time ? '–' . substr( $s->end_time, 0, 5 ) : '' ) . ' Uhr' : '' ) ) . '</span>'
               . ' <span style="float:right;font-size:13px;color:' . ( $free ? '#1a7f37' : '#b32d2e' ) . '">' . ( $free ? $free . ' frei' : 'voll' ) . ' (' . $taken . '/' . (int) $s->needed . ')</span>'
               . '<div style="height:5px;background:#eee;border-radius:3px;margin:6px 0"><div style="height:5px;width:' . $pct . '%;background:' . ( $free ? '#1a7f37' : '#b32d2e' ) . ';border-radius:3px"></div></div>'
               . ( $s->note ? '<div style="font-size:13px;color:#50575e">' . $e( $s->note ) . '</div>' : '' )
               . ( $names ? '<div style="font-size:13px;color:#50575e">' . $e( implode( ', ', $names ) ) . '</div>' : '' ) . '</label>';
            $any = $any || $free;
        }
        if ( ! $slots ) $o .= __( '<p>Noch keine Dienste eingetragen.</p>', 'club-manager' );
        if ( ! $closed && $slots ) {
            $in = 'style="width:100%;box-sizing:border-box;padding:9px;border:1px solid #8c8f94;border-radius:6px;font-size:16px"';
            $o .= __( '<h2 style="font-size:16px;margin:18px 0 6px">Deine Angaben</h2>', 'club-manager' )
               . '<p style="margin:6px 0"><input name="name" ' . $in . __( ' placeholder="Vor- und Nachname" required value="', 'club-manager' ) . esc_attr( $v['name'] ?? '' ) . '"></p>'
               . '<p style="margin:6px 0"><input type="email" name="email" ' . $in . __( ' placeholder="E-Mail (für Bestätigung und Abmelde-Link)" required value="', 'club-manager' ) . esc_attr( $v['email'] ?? '' ) . '"></p>'
               . ( $plan->ask_phone ? '<p style="margin:6px 0"><input name="phone" ' . $in . __( ' placeholder="Telefon (optional, nur für die Organisatoren)" value="', 'club-manager' ) . esc_attr( $v['phone'] ?? '' ) . '"></p>' : '' )
               . '<p style="margin:6px 0"><input name="note" ' . $in . ' placeholder="Anmerkung (optional)" value="' . esc_attr( $v['note'] ?? '' ) . '"></p>'
               . __( '<p style="font-size:13px;margin:6px 0"><strong>Die Eintragung ist verbindlich.</strong> ', 'club-manager' ) . $e( $plan->allow_cancel ? ( (int) $plan->cancel_days > 0 ? __( 'Abmelden ist bis ', 'club-manager' ) . (int) $plan->cancel_days . __( ' Tage vor dem Dienst möglich.', 'club-manager' ) : '' ) : ( $plan->cancel_info ?: __( 'Bei Verhinderung melde dich bitte bei den Organisatoren.', 'club-manager' ) ) ) . '</p>'
               . __( '<p style="font-size:12px;color:#646970;margin:6px 0">Deine Angaben nutzen wir nur zur Planung dieses Dienstes und für die Gutschrift von Arbeitsstunden. Sie werden nach Ablauf der Aufbewahrungsfrist gelöscht.</p>', 'club-manager' )
               . '<p><button style="background:#2271b1;color:#fff;border:0;border-radius:6px;padding:12px 22px;font-size:16px;width:100%">Eintragen</button></p></form>';
        }
        return $o . '</div>';
    }

    // ── Backend-Aktionen ──────────────────────────────────────────────────

    private static function back( $plan_id = 0, array $args = [] ) { wp_safe_redirect( add_query_arg( array_merge( [ 'page' => 'tennis-shifts' ] + ( $plan_id ? [ 'plan' => (int) $plan_id ] : [] ), $args ), admin_url( 'admin.php' ) ) ); exit; }

    public static function handle() {
        if ( ! self::can() ) wp_die( 'Keine Berechtigung.', '', [ 'response' => 403 ] );
        check_admin_referer( 'tb_shifts' ); global $wpdb; $P = wp_unslash( $_POST ); $op = sanitize_key( $P['op'] ?? '' ); $pid = absint( $P['plan'] ?? 0 );
        $tp = self::t( 'tb_shift_plans' ); $ts = self::t( 'tb_shift_slots' ); $tu = self::t( 'tb_shift_signups' );
        $plan_fields = fn() => [ 'title' => mb_substr( sanitize_text_field( $P['title'] ?? '' ), 0, 200 ) ?: 'Dienstplan', 'description' => sanitize_textarea_field( $P['description'] ?? '' ),
            'signup_until' => ! empty( $P['signup_until'] ) ? gmdate( 'Y-m-d H:i:s', strtotime( $P['signup_until'] . ' 23:59:59' ) ) : null,
            'show_names' => isset( self::NAMES[ $P['show_names'] ?? '' ] ) ? $P['show_names'] : 'short', 'send_mail' => ! empty( $P['send_mail'] ) ? 1 : 0, 'ask_phone' => ! empty( $P['ask_phone'] ) ? 1 : 0,
            'allow_cancel' => ! empty( $P['allow_cancel'] ) ? 1 : 0, 'cancel_days' => min( 365, absint( $P['cancel_days'] ?? 0 ) ), 'cancel_info' => mb_substr( sanitize_text_field( $P['cancel_info'] ?? '' ), 0, 255 ) ];
        $slot_fields = function () use ( $P ) {
            $t = fn( $k ) => ( ! empty( $P[ $k ] ) && preg_match( '/^\d{1,2}:\d{2}$/', $P[ $k ] ) ) ? $P[ $k ] . ':00' : null;
            $d = ! empty( $P['slot_date'] ) ? gmdate( 'Y-m-d', strtotime( $P['slot_date'] ) ) : null;
            return $d ? [ 'title' => mb_substr( sanitize_text_field( $P['title'] ?? '' ), 0, 200 ), 'slot_date' => $d, 'start_time' => $t( 'start_time' ), 'end_time' => $t( 'end_time' ), 'needed' => max( 1, min( 200, absint( $P['needed'] ?? 1 ) ) ), 'hours' => max( 0, min( 24, round( (float) str_replace( ',', '.', (string) ( $P['hours'] ?? 0 ) ), 2 ) ) ), 'note' => mb_substr( sanitize_text_field( $P['note'] ?? '' ), 0, 255 ) ] : null;
        };
        switch ( $op ) {
            case 'plan_add':
                $f = $plan_fields(); $f['token'] = strtolower( wp_generate_password( 20, false ) ); $wpdb->insert( $tp, $f ); self::back( (int) $wpdb->insert_id, [ 'ok' => 1 ] );
            case 'plan_save': $wpdb->update( $tp, $plan_fields(), [ 'id' => $pid ] ); self::back( $pid, [ 'tab' => 'settings', 'ok' => 1 ] );
            case 'plan_toggle': $wpdb->query( $wpdb->prepare( "UPDATE {$tp} SET status = IF(status = 'open','closed','open') WHERE id = %d", $pid ) ); self::back( $pid, [ 'ok' => 1 ] );
            case 'plan_del':
                $wpdb->delete( $tu, [ 'plan_id' => $pid ] ); $wpdb->delete( $ts, [ 'plan_id' => $pid ] ); $wpdb->delete( $tp, [ 'id' => $pid ] ); self::back( 0, [ 'ok' => 1 ] );
            case 'slot_add':
            case 'slot_save':
                $f = $slot_fields(); if ( ! $f || $f['title'] === '' ) self::back( $pid, [ 'err' => rawurlencode( __( 'Bitte Bezeichnung und Datum angeben.', 'club-manager' ) ) ] );
                if ( $op === 'slot_add' ) {
                    $f['plan_id'] = $pid; $wpdb->insert( $ts, $f );
                    if ( ! empty( $P['copy_days'] ) ) foreach ( array_filter( array_map( 'absint', explode( ',', (string) $P['copy_days'] ) ) ) as $add ) { $g = $f; $g['slot_date'] = gmdate( 'Y-m-d', strtotime( $f['slot_date'] . ' +' . min( 30, $add ) . ' days' ) ); $wpdb->insert( $ts, $g ); }
                } else $wpdb->update( $ts, $f, [ 'id' => absint( $P['slot'] ?? 0 ), 'plan_id' => $pid ] );
                self::back( $pid, [ 'ok' => 1 ] );
            case 'slot_del':
                $sid = absint( $P['slot'] ?? 0 );
                $hours = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$tu} WHERE slot_id = %d AND work_hours_id IS NOT NULL", $sid ) );
                if ( $hours ) self::back( $pid, [ 'err' => rawurlencode( __( 'Für diesen Dienst wurden schon Arbeitsstunden gebucht – erst die Gutschrift zurücknehmen.', 'club-manager' ) ) ] );
                $wpdb->delete( $tu, [ 'slot_id' => $sid ] ); $wpdb->delete( $ts, [ 'id' => $sid, 'plan_id' => $pid ] ); self::back( $pid, [ 'ok' => 1 ] );
            case 'su_add':
                $sid = absint( $P['slot'] ?? 0 ); $mid = absint( $P['member_id'] ?? 0 ); $name = sanitize_text_field( $P['name'] ?? '' );  $m = null;
                if ( $mid ) { $m = $wpdb->get_row( $wpdb->prepare( "SELECT first_name, last_name, email FROM " . self::t( 'tb_members' ) . " WHERE id = %d", $mid ) ); if ( $m ) $name = $m->first_name . ' ' . $m->last_name; }
                if ( $name === '' || ! $sid ) self::back( $pid, [ 'tab' => 'signups', 'err' => rawurlencode( __( 'Bitte Dienst und Person angeben.', 'club-manager' ) ) ] );
                $wpdb->insert( $tu, [ 'plan_id' => $pid, 'slot_id' => $sid, 'name' => $name, 'email' => $m->email ?? null, 'member_id' => $mid ?: null, 'match_kind' => $mid ? 'manual' : '', 'status' => 'signed', 'cancel_token' => wp_generate_password( 24, false ) ] );
                self::back( $pid, [ 'tab' => 'signups', 'ok' => 1 ] );
            case 'su_assign':
                $id = absint( $P['su'] ?? 0 ); $mid = absint( $P['member_id'] ?? 0 );
                $wpdb->update( $tu, [ 'member_id' => $mid ?: null, 'match_kind' => $mid ? 'manual' : '' ], [ 'id' => $id, 'plan_id' => $pid ] ); self::back( $pid, [ 'tab' => 'signups', 'ok' => 1 ] );
            case 'su_cancel':
                $id = absint( $P['su'] ?? 0 ); self::uncredit( $id ); $wpdb->update( $tu, [ 'status' => 'cancelled' ], [ 'id' => $id, 'plan_id' => $pid ] ); self::back( $pid, [ 'tab' => 'signups', 'ok' => 1 ] );
            case 'su_noshow':
                $id = absint( $P['su'] ?? 0 ); self::uncredit( $id ); $wpdb->update( $tu, [ 'status' => 'noshow' ], [ 'id' => $id, 'plan_id' => $pid ] ); self::back( $pid, [ 'tab' => 'signups', 'ok' => 1 ] );
            case 'su_reset':
                $id = absint( $P['su'] ?? 0 ); self::uncredit( $id ); $wpdb->update( $tu, [ 'status' => 'signed' ], [ 'id' => $id, 'plan_id' => $pid ] ); self::back( $pid, [ 'tab' => 'signups', 'ok' => 1 ] );
            case 'credit':
            case 'credit_all':
                $ids = $op === 'credit' ? [ absint( $P['su'] ?? 0 ) ] : array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT id FROM {$tu} WHERE plan_id = %d AND status = 'signed' AND member_id IS NOT NULL", $pid ) ) );
                $n = 0; $err = ''; foreach ( $ids as $id ) { $r = self::credit( $id ); if ( $r === true ) $n++; elseif ( $op === 'credit' ) $err = $r; }
                self::back( $pid, [ 'tab' => 'signups' ] + ( $err ? [ 'err' => rawurlencode( $err ) ] : [ 'credited' => $n ] ) );
        }
        self::back( $pid );
    }

    /** Stunden für eine Eintragung buchen (nur zugeordnete Mitglieder). true oder Fehlertext. */
    public static function credit( $su_id ) {
        global $wpdb; $tu = self::t( 'tb_shift_signups' );
        $u = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$tu} WHERE id = %d", (int) $su_id ) ); if ( ! $u ) return __( 'Eintragung nicht gefunden.', 'club-manager' );
        if ( $u->status !== 'signed' ) return __( 'Diese Eintragung ist schon abgeschlossen.', 'club-manager' );
        if ( ! $u->member_id ) return $u->name . __( ' ist noch keinem Mitglied zugeordnet.', 'club-manager' );
        $s = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM " . self::t( 'tb_shift_slots' ) . " WHERE id = %d", $u->slot_id ) ); $pl = self::plan( $u->plan_id );
        $h = $s ? self::slot_hours( $s ) : 0; if ( $h <= 0 ) return __( 'Für den Dienst „', 'club-manager' ) . ( $s->title ?? '' ) . __( '“ sind keine Stunden hinterlegt (Stunden oder Uhrzeiten eintragen).', 'club-manager' );
        if ( class_exists( 'TB_Bank' ) && TB_Bank::fees_locked( $s->slot_date ) ) return TB_Bank::fees_locked_msg( $s->slot_date );
        $wpdb->insert( self::t( 'tb_work_hours' ), [ 'member_id' => (int) $u->member_id, 'date' => $s->slot_date, 'hours' => $h, 'description' => mb_substr( 'Dienst: ' . $pl->title . ' – ' . $s->title, 0, 255 ), 'reference' => 'shift:' . (int) $u->id, 'confirmed_by' => get_current_user_id(), 'confirmed_at' => current_time( 'mysql' ) ] );
        $wpdb->update( $tu, [ 'status' => 'done', 'work_hours_id' => (int) $wpdb->insert_id ], [ 'id' => $u->id ] );
        TB_Audit::log( 'create', 'member', (int) $u->member_id, __( 'Arbeitsstunden aus Dienstplan gebucht', 'club-manager' ), [ 'Plan' => $pl->title, 'Dienst' => $s->title, 'Stunden' => $h ] );
        return true;
    }
    private static function uncredit( $su_id ) {
        global $wpdb; $tu = self::t( 'tb_shift_signups' ); $w = (int) $wpdb->get_var( $wpdb->prepare( "SELECT work_hours_id FROM {$tu} WHERE id = %d", (int) $su_id ) );
        if ( $w ) { $wpdb->delete( self::t( 'tb_work_hours' ), [ 'id' => $w ] ); $wpdb->update( $tu, [ 'work_hours_id' => null ], [ 'id' => (int) $su_id ] ); }
    }

    public static function print_view() {
        if ( ! self::can() ) wp_die( 'Keine Berechtigung.', '', [ 'response' => 403 ] );
        $plan = self::plan( absint( $_GET['plan'] ?? 0 ) ); if ( ! $plan ) wp_die( __( 'Plan nicht gefunden.', 'club-manager' ) ); check_admin_referer( 'tb_shifts_print_' . $plan->id );
        $su = self::signups( $plan->id ); $e = 'esc_html';
        echo '<!DOCTYPE html><html lang="de"><head><meta charset="utf-8"><title>' . $e( $plan->title ) . '</title><style>body{font-family:Arial,sans-serif;font-size:13px;margin:24px}table{border-collapse:collapse;width:100%;margin:6px 0 18px}td,th{border:1px solid #999;padding:5px 8px;text-align:left}h1{font-size:20px}h2{font-size:15px;margin:18px 0 0}</style></head><body onload="window.print()"><h1>' . $e( $plan->title ) . '</h1>';
        foreach ( self::slots( $plan->id ) as $s ) {
            $list = $su[ (int) $s->id ] ?? []; echo '<h2>' . $e( $s->title . ' – ' . self::slot_label( $s ) ) . ' (' . count( $list ) . '/' . (int) $s->needed . ')</h2><table><tr><th style="width:30%">Name</th><th style="width:25%">Telefon</th><th>Anmerkung</th><th style="width:8%">Std.</th></tr>';
            foreach ( $list as $u ) echo '<tr><td>' . $e( $u->name ) . '</td><td>' . $e( (string) $u->phone ) . '</td><td>' . $e( (string) $u->note ) . '</td><td>' . $e( self::slot_hours( $s ) ) . '</td></tr>';
            for ( $i = count( $list ); $i < (int) $s->needed; $i++ ) echo '<tr><td>&nbsp;</td><td></td><td></td><td></td></tr>';
            echo '</table>';
        }
        echo '</body></html>'; exit;
    }

    /** Täglich: Pläne löschen, deren letzter Dienst länger als die Aufbewahrungsfrist zurückliegt (Datenschutz). */
    public static function cleanup() {
        if ( ! self::active() ) return;
        global $wpdb; $months = max( 6, (int) TB_Database::get_setting( 'shifts_retention_months', 24 ) ); $limit = gmdate( 'Y-m-d', strtotime( "-{$months} months" ) );
        $ids = $wpdb->get_col( $wpdb->prepare( "SELECT p.id FROM " . self::t( 'tb_shift_plans' ) . " p WHERE COALESCE((SELECT MAX(s.slot_date) FROM " . self::t( 'tb_shift_slots' ) . " s WHERE s.plan_id = p.id), DATE(p.created_at)) < %s", $limit ) );
        foreach ( $ids as $id ) { $wpdb->delete( self::t( 'tb_shift_signups' ), [ 'plan_id' => (int) $id ] ); $wpdb->delete( self::t( 'tb_shift_slots' ), [ 'plan_id' => (int) $id ] ); $wpdb->delete( self::t( 'tb_shift_plans' ), [ 'id' => (int) $id ] ); }
    }
}
