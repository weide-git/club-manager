<?php
/**
 * App-Shell – vollständiges mobiles Layout für ?tb_app=1
 * Läuft komplett eigenständig, ohne WordPress-Theme
 */
if ( ! defined('ABSPATH') ) exit;

// WordPress-Kontext vorhanden (wird von template_redirect aufgerufen)
$club_name   = TB_Database::get_setting('club_name', get_bloginfo('name'));
$is_logged   = is_user_logged_in();
$current_user= wp_get_current_user();
$view        = sanitize_text_field($_GET['view'] ?? 'book');
$plugin_url  = TB_PLUGIN_URL;
$ajax_url    = admin_url('admin-ajax.php');
$nonce       = wp_create_nonce('tb_nonce');
$login_url   = wp_login_url( home_url('/?tb_app=1') );
$logout_url  = wp_logout_url( home_url('/?tb_app=1') );
$courts      = TB_Courts::get_all('court');
$today       = date('Y-m-d');

// Buchungen des eingeloggten Users für "Meine Buchungen"
$my_bookings = [];
if ( $is_logged ) {
    global $wpdb;
    $my_bookings = $wpdb->get_results( $wpdb->prepare(
        "SELECT b.*, c.name as court_name FROM {$wpdb->prefix}tb_bookings b
         LEFT JOIN {$wpdb->prefix}tb_courts c ON c.id = b.court_id
         WHERE b.user_id = %d AND b.booking_date >= CURDATE() AND b.status != 'cancelled'
         ORDER BY b.booking_date ASC, b.start_time ASC LIMIT 20",
        $current_user->ID
    ) );
}
?>
<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#2D6A3F">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="apple-mobile-web-app-title" content="<?php echo esc_attr($club_name); ?>">
<title><?php echo esc_html($club_name); ?></title>
<link rel="manifest" href="<?php echo $plugin_url; ?>pwa/manifest.json">
<link rel="apple-touch-icon" href="<?php echo $plugin_url; ?>pwa/icons/icon-180.png">
<link rel="stylesheet" href="<?php echo $plugin_url; ?>public/css/frontend.css">
<link rel="stylesheet" href="<?php echo $plugin_url; ?>pwa/app-shell.css">
</head>
<body class="tb-app-body" data-view="<?php echo esc_attr($view); ?>">

<!-- ── Status Bar Spacer (iPhone Notch) ── -->
<div class="tb-safe-top"></div>

<!-- ── App Header ────────────────────────────────────────── -->
<header class="tb-app-header">
    <div class="tb-app-header__left">
        <span class="tb-app-logo">🎾</span>
        <span class="tb-app-title"><?php echo esc_html($club_name); ?></span>
    </div>
    <div class="tb-app-header__right">
        <?php if ($is_logged): ?>
        <div class="tb-app-avatar" title="<?php echo esc_attr($current_user->display_name); ?>">
            <?php echo esc_html(mb_substr($current_user->display_name, 0, 1)); ?>
        </div>
        <?php else: ?>
        <a href="<?php echo esc_url($login_url); ?>" class="tb-app-login-btn">Anmelden</a>
        <?php endif; ?>
    </div>
</header>

<!-- ── Main Content ──────────────────────────────────────── -->
<main class="tb-app-main" id="tb-app-main">

    <?php if ($view === 'book' || $view === ''): ?>
    <!-- BUCHUNGSKALENDER -->
    <div class="tb-app-view" id="view-book">
        <?php
        // Wir rendern den Kalender direkt im Mobile-Modus
        $default_view   = 'mobile';
        $allow_switch   = true;
        $details_login  = (bool) TB_Database::get_setting('details_require_login', 1);
        $is_logged_in   = $is_logged;
        $week_str       = $_GET['tb_week'] ?? $today;
        $week_start     = date('Y-m-d', strtotime('monday this week', strtotime($week_str)));
        $week_end       = date('Y-m-d', strtotime('+6 days', strtotime($week_start)));
        $prev_week      = date('Y-m-d', strtotime('-7 days', strtotime($week_start)));
        $next_week      = date('Y-m-d', strtotime('+7 days', strtotime($week_start)));
        $max_days       = (int) TB_Database::get_setting('max_advance_days', 14);
        $max_date       = date('Y-m-d', strtotime("+{$max_days} days"));
        include TB_PLUGIN_DIR . 'templates/calendar.php';
        ?>
    </div>

    <?php elseif ($view === 'my'): ?>
    <!-- MEINE BUCHUNGEN -->
    <div class="tb-app-view" id="view-my">
        <h2 class="tb-app-section-title">Meine Buchungen</h2>
        <?php if (!$is_logged): ?>
        <div class="tb-app-login-prompt">
            <div style="font-size:48px;text-align:center;margin-bottom:16px">🔒</div>
            <p>Bitte melde dich an, um deine Buchungen zu sehen.</p>
            <a href="<?php echo esc_url($login_url); ?>" class="tb-btn tb-btn--primary" style="width:100%;justify-content:center;margin-top:16px">Anmelden</a>
        </div>
        <?php elseif (empty($my_bookings)): ?>
        <div class="tb-app-empty">
            <div style="font-size:48px;text-align:center;margin-bottom:12px">📅</div>
            <p>Keine bevorstehenden Buchungen.</p>
            <a href="?tb_app=1&view=book" class="tb-btn tb-btn--primary" style="margin-top:16px">Platz buchen</a>
        </div>
        <?php else: ?>
        <div class="tb-my-bookings-list">
            <?php foreach ($my_bookings as $b): ?>
            <div class="tb-my-booking-card">
                <div class="tb-my-booking-card__header" style="background:var(--tb-green)">
                    <span class="tb-my-booking-card__court"><?php echo esc_html($b->court_name); ?></span>
                    <span class="tb-badge tb-badge--<?php echo esc_attr($b->status); ?>"><?php echo esc_html(ucfirst($b->status)); ?></span>
                </div>
                <div class="tb-my-booking-card__body">
                    <div class="tb-my-booking-card__date">
                        📅 <?php echo date_i18n('l, d. F Y', strtotime($b->booking_date)); ?>
                    </div>
                    <div class="tb-my-booking-card__time">
                        🕐 <?php echo esc_html(substr($b->start_time,0,5).' – '.substr($b->end_time,0,5)); ?> Uhr
                    </div>
                    <?php if ($b->total_price > 0): ?>
                    <div class="tb-my-booking-card__price">
                        💶 <?php echo number_format($b->total_price, 2, ',', '.'); ?> €
                    </div>
                    <?php endif; ?>
                    <?php if ($b->status === 'confirmed' && $b->booking_date >= $today): ?>
                    <button class="tb-btn tb-btn--ghost" style="margin-top:12px;width:100%;font-size:13px"
                        onclick="tbCancelBooking('<?php echo esc_js($b->token); ?>', this)">
                        Stornieren
                    </button>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <?php elseif ($view === 'profile'): ?>
    <!-- PROFIL -->
    <div class="tb-app-view" id="view-profile">
        <h2 class="tb-app-section-title">Profil</h2>
        <?php if (!$is_logged): ?>
        <div class="tb-app-login-prompt">
            <p>Bitte melde dich an.</p>
            <a href="<?php echo esc_url($login_url); ?>" class="tb-btn tb-btn--primary" style="width:100%;justify-content:center;margin-top:16px">Anmelden</a>
        </div>
        <?php else: ?>
        <div class="tb-profile-card">
            <div class="tb-profile-avatar"><?php echo esc_html(mb_substr($current_user->display_name, 0, 1)); ?></div>
            <div class="tb-profile-name"><?php echo esc_html($current_user->display_name); ?></div>
            <div class="tb-profile-email"><?php echo esc_html($current_user->user_email); ?></div>
        </div>
        <div class="tb-profile-actions">
            <a href="<?php echo esc_url(wp_edit_profile_url()); ?>" class="tb-profile-link">
                <span>✏️</span> Profil bearbeiten
            </a>
            <a href="?tb_app=1&view=my" class="tb-profile-link">
                <span>📅</span> Meine Buchungen
            </a>
            <button onclick="TB_PWA_subscribePush && TB_PWA_subscribePush()" class="tb-profile-link" style="width:100%;text-align:left;cursor:pointer;font-family:inherit;font-size:inherit">
                <span>🔔</span> Push-Benachrichtigungen aktivieren
            </button>
            <a href="<?php echo esc_url($logout_url); ?>" class="tb-profile-link tb-profile-link--danger">
                <span>🚪</span> Abmelden
            </a>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

</main>

<!-- ── Bottom Navigation ──────────────────────────────────── -->
<nav class="tb-app-nav">
    <a href="?tb_app=1&view=book"    class="tb-app-nav__item <?php echo $view==='book'    ? 'active' : ''; ?>">
        <span class="tb-app-nav__icon">🎾</span>
        <span class="tb-app-nav__label">Buchen</span>
    </a>
    <a href="?tb_app=1&view=my"      class="tb-app-nav__item <?php echo $view==='my'      ? 'active' : ''; ?>">
        <span class="tb-app-nav__icon">📅</span>
        <span class="tb-app-nav__label">Meine</span>
    </a>
    <a href="?tb_app=1&view=profile" class="tb-app-nav__item <?php echo $view==='profile' ? 'active' : ''; ?>">
        <span class="tb-app-nav__icon">👤</span>
        <span class="tb-app-nav__label">Profil</span>
    </a>
</nav>

<!-- ── Safe Area Bottom ──────────────────────────────────── -->
<div class="tb-safe-bottom"></div>

<script>
const TB = {
    ajax_url: '<?php echo esc_js($ajax_url); ?>',
    nonce:    '<?php echo esc_js($nonce); ?>',
    currency: '<?php echo esc_js(TB_Database::get_setting('currency','EUR')); ?>',
    require_payment: <?php echo (bool)TB_Database::get_setting('require_payment',0) ? 'true' : 'false'; ?>,
    details_login: <?php echo (bool)TB_Database::get_setting('details_require_login',1) ? 'true' : 'false'; ?>,
    is_logged_in: <?php echo $is_logged ? 'true' : 'false'; ?>,
    login_url: '<?php echo esc_js($login_url); ?>',
    allow_switch: true,
    default_view: 'mobile',
    i18n: {
        available: 'Frei', booked: 'Belegt', loading: 'Lädt…',
        book_now: 'Jetzt buchen', confirm: 'Bestätigen',
        pay_now: 'Zur Zahlung', cancel: 'Abbrechen', error: 'Fehler.',
    }
};
window.TB_COURTS       = <?php echo json_encode(array_map(fn($c)=>['id'=>(int)$c->id,'name'=>$c->name,'price'=>(float)$c->price_per_hour], $courts)); ?>;
window.TB_INITIAL_DATE = '<?php echo esc_js($today); ?>';
window.TB_WEEK_START   = '<?php echo esc_js(date('Y-m-d', strtotime('monday this week'))); ?>';
window.TB_WEEK_END     = '<?php echo esc_js(date('Y-m-d', strtotime('sunday this week'))); ?>';
window.TB_TODAY        = '<?php echo esc_js($today); ?>';

function tbCancelBooking(token, btn) {
    if (!confirm('Buchung wirklich stornieren?')) return;
    btn.disabled = true; btn.textContent = 'Wird storniert…';
    fetch(TB.ajax_url, {
        method: 'POST',
        headers: {'Content-Type':'application/x-www-form-urlencoded'},
        body: new URLSearchParams({action:'tb_cancel_booking',nonce:TB.nonce,token}),
    }).then(r=>r.json()).then(d=>{
        if (d.success) location.reload();
        else { btn.disabled=false; btn.textContent='Stornieren'; alert(d.data?.message||'Fehler'); }
    });
}
</script>
<script src="<?php echo esc_url($plugin_url); ?>public/js/frontend.js"></script>
<script src="<?php echo esc_url($plugin_url); ?>pwa/pwa-init.js"></script>
</body>
</html>
