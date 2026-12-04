<?php if ( ! defined('ABSPATH') ) exit;
global $wpdb;
$is_admin   = current_user_can('administrator');
$tb_mem  = TB_Modules::enabled('members');   // Karten nur für eingeschaltete Module
$tb_book = TB_Modules::enabled('booking');
$tb_fees = TB_Modules::enabled('fees');
$allowed    = TB_Roles::get_helper_member_categories();
$cat_filter = $allowed ? ' AND category_id IN (' . implode(',', array_map('intval', $allowed)) . ')' : '';
$today      = current_time('Y-m-d');
$mt         = $wpdb->prefix . 'tb_members';

$card = function( $title, $icon ) { return '<div style="background:#fff;border:1px solid #ddd;border-radius:10px;padding:18px"><h3 style="margin:0 0 12px;font-size:1rem">' . $icon . ' ' . esc_html($title) . '</h3>'; };
$kpi  = function( $n, $label, $href = '' ) {
    $inner = '<div style="font-size:28px;font-weight:700;line-height:1">' . esc_html($n) . '</div><div style="font-size:12px;color:#666;margin-top:4px">' . esc_html($label) . '</div>';
    return $href ? '<a href="' . esc_url($href) . '" style="text-decoration:none;color:inherit;display:block">' . $inner . '</a>' : '<div>' . $inner . '</div>';
};
?>
<div class="wrap tb-admin">
<h1>🏠 <?php _e('Übersicht', 'club-manager'); ?></h1>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:16px;margin-top:16px">

<?php // ── To-dos ───────────────────────────────────────────────────
$todos = [];
if ( ( $tb_mem && TB_Roles::user_can('tb_approve_members') ) ) {
    $n = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$mt} WHERE status = 'pending_approval'" . $cat_filter );
    if ( $n ) $todos[] = [ $n, $n === 1 ? __('Beitrittsantrag wartet auf Freigabe','club-manager') : __('Beitrittsanträge warten auf Freigabe','club-manager'), admin_url('admin.php?page=tennis-members&status=pending_approval') ];
}
if ( ( $tb_mem && TB_Roles::user_can('tb_manage_members') ) ) {
    $n = count( TB_Members::invalid_ibans() );
    if ( $n ) $todos[] = [ $n, _n('Mitglied mit fehlerhafter IBAN','Mitglieder mit fehlerhafter IBAN', $n, 'club-manager'), admin_url('admin.php?page=tennis-members&preset=invalid_iban') ];
    $n = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$mt} WHERE status = 'active' AND (iban = '' OR iban IS NULL) AND paid_via_member_id IS NULL" . $cat_filter );
    if ( $n ) $todos[] = [ $n, _n('aktives Mitglied ohne Bankverbindung','aktive Mitglieder ohne Bankverbindung', $n, 'club-manager'), admin_url('admin.php?page=tennis-members&preset=missing_own_iban') ];
}
if ( TB_Portal::active() && ( $n = TB_Portal::pending_count_for_user() ) ) {
    $todos[] = [ $n, $n === 1 ? __('Antrag aus dem Mitgliederbereich wartet auf Bearbeitung','club-manager') : __('Anträge aus dem Mitgliederbereich warten auf Bearbeitung','club-manager'), admin_url('admin.php?page=tennis-requests') ];
}
if ( ( $tb_mem && TB_Roles::user_can('tb_view_members') ) ) {
    $n = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$mt} WHERE status = 'active' AND planned_exit_date IS NOT NULL" . $cat_filter );
    if ( $n ) $todos[] = [ $n, $n === 1 ? __('vorgemerkter Austritt (Kündigung liegt vor)','club-manager') : __('vorgemerkte Austritte (Kündigungen liegen vor)','club-manager'), admin_url('admin.php?page=tennis-members&preset=planned_exit') ];
}
if ( class_exists('TB_Defects') && TB_Defects::can_manage() ) {
    $dc = TB_Defects::open_counts();
    if ( $dc['urgent'] ) $todos[] = [ $dc['urgent'], $dc['urgent'] === 1 ? __('dringender Mangel (Gefahr) ist offen','club-manager') : __('dringende Mängel (Gefahr) sind offen','club-manager'), admin_url('admin.php?page=tennis-defects&priority=urgent') ];
    if ( $dc['open'] ) $todos[] = [ $dc['open'], sprintf( _n('offener Mangel (%d neu)','offene Mängel (%d neu)', $dc['open'], 'club-manager'), $dc['new'] ), admin_url('admin.php?page=tennis-defects') ];
}
if ( class_exists('TB_Inventory') && TB_Inventory::can_manage() ) {
    $ic = TB_Inventory::counts();
    if ( $ic['due'] ) $todos[] = [ $ic['due'], $ic['overdue'] ? sprintf( __('Prüfungen/Wartungen fällig (%d überfällig)','club-manager'), $ic['overdue'] ) : __('Prüfungen/Wartungen bald fällig','club-manager'), admin_url('admin.php?page=tennis-inventory&tab=due') ];
    if ( $ic['loans_overdue'] ) $todos[] = [ $ic['loans_overdue'], __('ausgeliehene Gegenstände überfällig','club-manager'), admin_url('admin.php?page=tennis-inventory&tab=loans') ];
}
if ( $is_admin && $tb_fees ) {
    // Beiträge, die noch in keiner Lastschriftdatei stehen (bereits exportierte, noch unbezahlte zählen nicht)
    $y = (int) current_time('Y'); [ $tb_in, $tb_out ] = TB_Members::sepa_candidates( 'beitrag', $y );
    if ( $tb_in ) $todos[] = [ count( $tb_in ), sprintf( __('Beiträge %1$d noch nicht eingezogen (%2$s €)','club-manager'), $y, number_format( array_sum( array_map( fn( $r ) => (float) $r->amount, $tb_in ) ), 2, ',', '.' ) ), admin_url('admin.php?page=tennis-fees&tab=fees&year=' . $y . '&probe=beitrag') ];
    $bad = count( array_filter( $tb_out, fn( $r ) => strpos( (string) $r->skip_reason, 'IBAN fehlerhaft' ) === 0 ) );
    if ( $bad ) $todos[] = [ $bad, _n('IBAN mit Tippfehler – Beitrag kann nicht eingezogen werden','IBANs mit Tippfehler – Beiträge können nicht eingezogen werden', $bad, 'club-manager'), admin_url('admin.php?page=tennis-fees&tab=fees&year=' . $y . '&probe=beitrag'), 'high' ];
}
if ( $is_admin && TB_Modules::enabled('workhours') && (int) current_time('n') >= 10 ) {
    $y = (int) current_time('Y'); $n = count( TB_Work_Reminder::open_list( $y ) );
    if ( $n ) $todos[] = [ $n, sprintf( _n('Mitglied mit fehlenden Arbeitsstunden %d','Mitglieder mit fehlenden Arbeitsstunden %d', $n, 'club-manager'), $y ), admin_url('admin.php?page=tennis-fees&tab=work&year=' . $y . '&work_filter=open') ];
}
if ( TB_Work_Reports::active() && TB_Roles::user_can('tb_manage_work_hours') && ( $n = TB_Work_Reports::pending_count() ) > 0 ) {
    $todos[] = [ $n, __('Arbeitsstunden-Meldungen von der Webseite warten auf Bestätigung','club-manager'), admin_url('admin.php?page=tennis-fees&tab=work#tb-wh-reports') ];
}
if ( $is_admin && TB_BSB::active() && in_array( (int) current_time('n'), [ 12, 1 ], true ) ) {
    $by = TB_BSB::default_year();
    if ( ! TB_BSB::is_done( $by ) ) $todos[] = [ TB_BSB::check( $by )['count'], sprintf( __('Mitglieder für die BSB-Bestandserhebung %1$d (Stichtag 01.01.) – bis 31.01. online abgeben','club-manager'), $by ), admin_url('admin.php?page=tennis-bsb&year=' . $by) ];
}
if ( class_exists('TB_Meters') && TB_Meters::active() && TB_Roles::user_can('tb_manage_meters') ) {
    $n = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}tb_meters m WHERE m.is_active = 1 AND COALESCE( ( SELECT MAX(reading_date) FROM {$wpdb->prefix}tb_meter_readings r WHERE r.meter_id = m.id ), '1970-01-01' ) < %s", date( 'Y-m-d', strtotime( '-35 days', strtotime( $today ) ) ) ) );
    if ( $n ) $todos[] = [ $n, _n('Zähler seit über 5 Wochen nicht abgelesen','Zähler seit über 5 Wochen nicht abgelesen', $n, 'club-manager'), admin_url('admin.php?page=tennis-meters') ];
}
if ( class_exists('TB_Inbox') && TB_Inbox::enabled() && TB_Roles::user_can('tb_send_emails') && ( $n = TB_Inbox::count_new() ) ) {
    $todos[] = [ $n, _n('neue Mail im Posteingang für Rundmails','neue Mails im Posteingang für Rundmails', $n, 'club-manager'), admin_url('admin.php?page=tennis-email&view=inbox') ];
}
if ( class_exists('TB_Minutes') && TB_Minutes::can_manage() ) {
    $n = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}tb_minutes WHERE status = 'draft'" );
    if ( $n ) $todos[] = [ $n, _n('Protokoll-Entwurf noch nicht freigegeben','Protokoll-Entwürfe noch nicht freigegeben', $n, 'club-manager'), admin_url('admin.php?page=tennis-minutes') ];
}
// „Was ist zu tun?“ – über die ganze Breite, Dringendes zuerst, jede Zeile mit Knopf
$tb_high = [ __('dringender Mangel (Gefahr) ist offen','club-manager'), __('dringende Mängel (Gefahr) sind offen','club-manager') ];
foreach ( $todos as &$t ) { if ( empty( $t[3] ) && ( in_array( $t[1], $tb_high, true ) || strpos( $t[1], __('überfällig','club-manager') ) !== false ) ) $t[3] = 'high'; } unset( $t );
usort( $todos, fn( $a, $b ) => ( ( $b[3] ?? '' ) === 'high' ) <=> ( ( $a[3] ?? '' ) === 'high' ) );
echo '<div style="grid-column:1/-1;background:#fff;border:1px solid #ddd;border-left:4px solid ' . ( $todos ? '#b45309' : '#00a32a' ) . ';border-radius:10px;padding:14px 18px">';
echo '<h3 style="margin:0 0 10px;font-size:1.05rem">' . ( $todos ? '📋 ' . esc_html__('Was ist zu tun?','club-manager') : '✅ ' . esc_html__('Alles erledigt','club-manager') ) . '</h3>';
if ( $todos ) {
    echo '<div style="display:grid;gap:6px">';
    foreach ( $todos as $t ) {
        $hi = ( $t[3] ?? '' ) === 'high';
        echo '<div style="display:flex;align-items:center;gap:12px;padding:6px 10px;border-radius:6px;background:' . ( $hi ? '#fcf0f1' : '#f6f7f7' ) . '">'
           . '<span style="min-width:34px;text-align:center;font-size:18px;font-weight:700;color:' . ( $hi ? '#b32d2e' : '#1d2327' ) . '">' . (int) $t[0] . '</span>'
           . '<span style="flex:1">' . ( $hi ? '⚠ ' : '' ) . esc_html( $t[1] ) . '</span>'
           . '<a class="button button-small" href="' . esc_url( $t[2] ) . '">' . esc_html__('öffnen','club-manager') . ' →</a></div>';
    }
    echo '</div>';
} else echo '<p style="color:#666;margin:0">' . esc_html__('Nichts offen. 🎉','club-manager') . '</p>';
echo '</div>';
?>

<?php // ── Kennzahlen ───────────────────────────────────────────────
if ( ( $tb_mem && TB_Roles::user_can('tb_view_members') ) || ( $tb_book && TB_Roles::user_can('tb_view_bookings') ) ) {
    echo $card( __('Kennzahlen','club-manager'), '📊' ) . '<div style="display:grid;grid-template-columns:1fr 1fr;gap:14px">';
    if ( ( $tb_mem && TB_Roles::user_can('tb_view_members') ) ) {
        echo $kpi( (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$mt} WHERE status = 'active'" . $cat_filter ), __('aktive Mitglieder','club-manager'), admin_url('admin.php?page=tennis-members') );
    }
    if ( ( $tb_book && TB_Roles::user_can('tb_view_bookings') ) ) {
        $week_start = date('Y-m-d', strtotime('monday this week', strtotime($today)));
        $week_end   = date('Y-m-d', strtotime('sunday this week', strtotime($today)));
        echo $kpi( (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}tb_bookings WHERE booking_date BETWEEN %s AND %s AND status IN ('confirmed','pending')", $week_start, $week_end ) ), __('Buchungen diese Woche','club-manager'), admin_url('admin.php?page=tennis-booking') );
    }
    echo '</div></div>';
}
?>

<?php // ── Heutige Buchungen ────────────────────────────────────────
if ( ( $tb_book && TB_Roles::user_can('tb_view_bookings') ) ) {
    $bk = $wpdb->get_results( $wpdb->prepare(
        "SELECT b.start_time, b.end_time, b.guest_name, c.name AS court_name FROM {$wpdb->prefix}tb_bookings b
         LEFT JOIN {$wpdb->prefix}tb_courts c ON c.id = b.court_id
         WHERE b.booking_date = %s AND b.status IN ('confirmed','pending') ORDER BY b.start_time ASC LIMIT 12", $today ) );
    echo $card( __('Heute auf der Anlage','club-manager'), '🎾' );
    if ( $bk ) {
        echo '<table style="width:100%;font-size:13px;border-collapse:collapse">';
        foreach ( $bk as $b ) echo '<tr><td style="padding:3px 8px 3px 0;white-space:nowrap">' . esc_html( substr($b->start_time,0,5) . '–' . substr($b->end_time,0,5) ) . '</td><td style="padding:3px 8px 3px 0">' . esc_html( $b->court_name ?: '—' ) . '</td><td>' . esc_html( $b->guest_name ) . '</td></tr>';
        echo '</table>';
    } else echo '<p style="color:#666;margin:0">' . esc_html__('Heute keine Buchungen.','club-manager') . '</p>';
    echo '</div>';
}
?>

<?php // ── Geburtstage & Jubiläen ───────────────────────────────────
if ( ( $tb_mem && TB_Roles::user_can('tb_view_members') ) ) {
    $people = $wpdb->get_results( "SELECT id, first_name, last_name, birthdate, entry_date FROM {$mt} WHERE status = 'active' AND (birthdate IS NOT NULL OR entry_date IS NOT NULL)" . $cat_filter );
    $now = new DateTime($today); $items = [];
    $next = function( $date_str ) use ( $now ) {
        try { $d = new DateTime($date_str); } catch ( Exception $e ) { return null; }
        $n = ( clone $now )->setDate( (int) $now->format('Y'), (int) $d->format('m'), (int) $d->format('d') )->setTime(0,0);
        if ( $n < $now ) $n->modify('+1 year');
        return [ $n, (int) $n->format('Y') - (int) $d->format('Y') ];
    };
    foreach ( $people as $p ) {
        if ( $p->birthdate && ( $r = $next($p->birthdate) ) && $now->diff($r[0])->days <= 14 )
            $items[] = [ $r[0], '🎂 ' . sprintf( __('%s wird %d','club-manager'), $p->first_name . ' ' . $p->last_name, $r[1] ) ];
        if ( $p->entry_date && ( $r = $next($p->entry_date) ) && $r[1] >= 5 && $r[1] % 5 === 0 && $now->diff($r[0])->days <= 30 )
            $items[] = [ $r[0], '🏆 ' . sprintf( __('%s: %d Jahre Mitgliedschaft','club-manager'), $p->first_name . ' ' . $p->last_name, $r[1] ) ];
    }
    usort( $items, fn($a,$b) => $a[0] <=> $b[0] );
    echo $card( __('Anstehende Geburtstage & Jubiläen','club-manager'), '🎉' );
    echo '<p style="font-size:11px;color:#888;margin:-6px 0 8px">' . esc_html__('Geburtstage: 14 Tage, Jubiläen (5-Jahres-Schritte): 30 Tage','club-manager') . '</p>';
    if ( $items ) {
        echo '<table style="width:100%;font-size:13px;border-collapse:collapse">';
        foreach ( array_slice( $items, 0, 12 ) as $it ) echo '<tr><td style="padding:3px 8px 3px 0;white-space:nowrap;color:#666">' . esc_html( date_i18n('d.m.', $it[0]->getTimestamp()) ) . '</td><td>' . esc_html( $it[1] ) . '</td></tr>';
        echo '</table>';
    } else echo '<p style="color:#666;margin:0">' . esc_html__('Aktuell nichts anstehend.','club-manager') . '</p>';
    echo '</div>';
}
?>

<?php // ── Letzte Änderungen (nur Admin) ────────────────────────────
if ( $is_admin ) {
    $last = TB_Audit::query( [ 'per_page' => 8 ] );
    echo $card( __('Letzte Änderungen','club-manager'), '📜' );
    if ( $last['rows'] ) {
        echo '<table style="width:100%;font-size:12px;border-collapse:collapse">';
        foreach ( $last['rows'] as $r ) echo '<tr><td style="padding:3px 8px 3px 0;white-space:nowrap;color:#666">' . esc_html( date_i18n('d.m. H:i', strtotime($r->created_at)) ) . '</td><td style="padding:3px 8px 3px 0">' . wp_kses_post( TB_Audit::action_label($r->action) ) . '</td><td>' . esc_html( TB_Audit::type_label($r->object_type) . ': ' . $r->object_label ) . '</td></tr>';
        echo '</table><p style="margin:10px 0 0"><a href="' . esc_url( admin_url('admin.php?page=tennis-audit') ) . '">' . esc_html__('Gesamtes Protokoll →','club-manager') . '</a></p>';
    } else echo '<p style="color:#666;margin:0">' . esc_html__('Noch keine Einträge.','club-manager') . '</p>';
    echo '</div>';
}
?>

</div>
</div>
