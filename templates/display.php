<!DOCTYPE html>
<html lang="<?php echo esc_attr( str_replace( '_', '-', get_locale() ) ); ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta http-equiv="refresh" content="<?php echo (int) TB_Database::get_setting('display_refresh_secs', 60); ?>">
<title><?php echo esc_html(TB_Database::get_setting('club_name', get_bloginfo('name'))); ?> – Platzbelegung</title>
<style>
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
:root {
    --green: #2D6A3F; --clay: #C17A3F; --light: #F8F6F2;
    --booked: #dc2626; --free: #16a34a; --bg: #0f172a;
}
body { background: var(--bg); color: #fff; font-family: system-ui, sans-serif; min-height: 100vh; }
header {
    background: var(--green);
    display: flex; align-items: center; justify-content: space-between;
    padding: 16px 32px;
}
header h1 { font-size: clamp(1.2rem, 3vw, 2rem); font-weight: 800; }
header .clock { font-size: clamp(1.5rem, 4vw, 2.5rem); font-weight: 700; font-variant-numeric: tabular-nums; }
.date-line { font-size: clamp(.9rem, 2vw, 1.2rem); opacity: .8; }

.grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(min(100%, 300px), 1fr));
    gap: 16px;
    padding: 24px;
}
.court-card {
    background: #1e293b;
    border-radius: 12px;
    overflow: hidden;
    display: flex;
    flex-direction: column;
}
.court-header {
    padding: 14px 18px;
    font-size: 1.2rem;
    font-weight: 700;
    display: flex;
    align-items: center;
    justify-content: space-between;
}
.court-header.is-free   { background: var(--free); }
.court-header.is-booked { background: var(--booked); }
.court-header.is-inactive { background: #475569; }
.status-label { font-size: .85rem; font-weight: 700; text-transform: uppercase; letter-spacing: .08em; opacity: .9; }

.slots-list { padding: 12px 18px; display: flex; flex-direction: column; gap: 6px; }
.slot-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 8px 12px;
    border-radius: 8px;
    font-size: .9rem;
}
.slot-item.free   { background: rgba(22,163,74,.15); border-left: 3px solid var(--free); }
.slot-item.booked { background: rgba(220,38,38,.15); border-left: 3px solid var(--booked); }
.slot-item.past   { opacity: .4; }
.slot-item.current { background: rgba(220,38,38,.3); }
.slot-time { font-weight: 700; }
.slot-name { font-size: .8rem; opacity: .7; max-width: 140px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }

footer { text-align: center; padding: 16px; opacity: .4; font-size: .8rem; }
.next-refresh { font-size: .75rem; opacity: .6; }

@media (max-width: 600px) {
    header { flex-direction: column; gap: 8px; text-align: center; }
    .grid { padding: 12px; gap: 10px; }
}
</style>
</head>
<body>
<?php
$courts  = TB_Courts::get_all();
$today   = date('Y-m-d');
$now     = date('H:i');
$refresh = (int) TB_Database::get_setting('display_refresh_secs', 60);
$club    = TB_Database::get_setting('club_name', get_bloginfo('name'));
?>
<header>
    <div>
        <h1>🎾 <?php echo esc_html($club); ?></h1>
        <div class="date-line"><?php echo date_i18n('l, j. F Y'); ?></div>
    </div>
    <div>
        <div class="clock" id="clock"><?php echo date('H:i'); ?></div>
        <div class="next-refresh">Aktualisierung alle <?php echo $refresh; ?>s</div>
    </div>
</header>

<div class="grid">
<?php foreach ($courts as $court):
    $slots    = TB_Courts::get_available_slots($court->id, $today);
    $current_booked = false;
    foreach ($slots as $s) {
        if ($s['start'] <= $now && $now < $s['end'] && !$s['available']) {
            $current_booked = true; break;
        }
    }
    $next_free = null;
    if ($current_booked) {
        foreach ($slots as $s) {
            if ($s['start'] > $now && $s['available']) { $next_free = $s['start']; break; }
        }
    }
    // Aktuelle + nächste Buchungen
    global $wpdb;
    $bookings_today = $wpdb->get_results($wpdb->prepare(
        "SELECT * FROM {$wpdb->prefix}tb_bookings
         WHERE court_id = %d AND booking_date = %s AND status = 'confirmed'
         ORDER BY start_time ASC",
        $court->id, $today
    ));
?>
<div class="court-card">
    <div class="court-header <?php echo !$court->is_active ? 'is-inactive' : ($current_booked ? 'is-booked' : 'is-free'); ?>">
        <span><?php echo esc_html($court->name); ?></span>
        <div style="text-align:right">
            <?php if (!$court->is_active): ?>
                <span class="status-label"><?php esc_html_e( 'Gesperrt', 'club-manager' ); ?></span>
            <?php elseif ($current_booked): ?>
                <span class="status-label"><?php esc_html_e( 'Belegt', 'club-manager' ); ?></span>
                <?php if ($next_free): ?><div style="font-size:.75rem"><?php esc_html_e( 'Frei ab', 'club-manager' ); ?> <?php echo $next_free; ?></div><?php endif; ?>
            <?php else: ?>
                <span class="status-label"><?php esc_html_e( 'Frei', 'club-manager' ); ?></span>
            <?php endif; ?>
        </div>
    </div>

    <div class="slots-list">
    <?php
    $shown = 0;
    foreach ($slots as $s):
        if ($shown >= 8) break;
        $is_past    = $s['end'] <= $now;
        $is_current = $s['start'] <= $now && $now < $s['end'];
        if ($is_past) continue; // vergangene ausblenden

        $booking = null;
        foreach ($bookings_today as $b) {
            if ($b->start_time === $s['start'].':00') { $booking = $b; break; }
        }
        $cls = $s['available'] ? 'free' : 'booked';
        if ($is_current) $cls .= ' current';
        $shown++;
    ?>
    <div class="slot-item <?php echo $cls; ?>">
        <span class="slot-time"><?php echo $s['start']; ?> – <?php echo $s['end']; ?></span>
        <?php if (!$s['available']): ?>
            <span class="slot-name">
                <?php
                // Nur Namen zeigen wenn nicht login-geschützt
                $show_details = ! (bool) TB_Database::get_setting('details_require_login',1);
                if ($show_details && $booking) echo esc_html($booking->guest_name);
                else echo '—';
                ?>
            </span>
        <?php else: ?>
            <span style="font-size:.8rem;color:rgba(255,255,255,.5)"><?php esc_html_e( 'Frei', 'club-manager' ); ?></span>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>
    <?php if ($shown === 0): ?>
        <div style="color:rgba(255,255,255,.4);font-size:.85rem;padding:8px 0">Keine weiteren Buchungen heute</div>
    <?php endif; ?>
    </div>
</div>
<?php endforeach; ?>
</div>

<footer>
    <?php echo esc_html($club); ?> · <?php _e('Platzbelegungsplan','club-manager'); ?> · Aktualisiert <?php echo date('H:i:s'); ?>
</footer>

<script>
// Live-Uhr
function tick() {
    const now = new Date();
    document.getElementById('clock').textContent =
        String(now.getHours()).padStart(2,'0') + ':' + String(now.getMinutes()).padStart(2,'0');
}
tick();
setInterval(tick, 1000);

// Auto-Reload
setTimeout(() => location.reload(), <?php echo $refresh * 1000; ?>);
</script>
</body>
</html>
