<?php
/**
 * Öffentlicher Veranstaltungskalender
 * Shortcode: [club_calendar] oder [club_calendar view="month"] oder [club_calendar court="1"]
 * Zeigt Buchungen und Sperrzeiten grafisch als Monats-/Wochen-/Tagesansicht.
 *
 * FullCalendar (CDN) + eigenes JS werden NICHT hier inline eingebettet,
 * sondern über TB_Shortcodes::maybe_enqueue_public_calendar() als richtig
 * registrierte Skripte geladen (siehe dort für die Begründung – Minify-/
 * Combine-Plugins verarbeiten Inline-Skripte im Shortcode-Output teils
 * fehlerhaft). $cal_id kommt von TB_Shortcodes::public_calendar() mit,
 * die Konfiguration wurde dort bereits über register_calendar_instance()
 * hinterlegt.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

$courts    = array_values( array_filter( TB_Courts::get_all(), fn($c) => ! empty($c->show_in_calendar) ) );
$club_name = TB_Database::get_setting('club_name', get_bloginfo('name'));
?>

<div class="tb-cal-wrap" id="<?php echo $cal_id; ?>-wrap">

    <!-- Court-Filter -->
    <div class="tb-cal-filter">
        <button class="tb-cal-filter-btn active" data-court="">🎾 <?php _e('Alle Plätze','club-manager'); ?></button>
        <?php foreach ($courts as $c): ?>
        <button class="tb-cal-filter-btn" data-court="<?php echo $c->id; ?>"
                style="--court-color:<?php echo esc_attr($c->color); ?>">
            <?php echo esc_html($c->name); ?>
        </button>
        <?php endforeach; ?>
    </div>

    <!-- Kalender-Container -->
    <div id="<?php echo $cal_id; ?>" style="min-height:<?php echo absint($atts['height'] ?? 650); ?>px"></div>

    <!-- Legende -->
    <div class="tb-cal-legend">
        <?php foreach ($courts as $c): ?>
        <span class="tb-cal-legend-item">
            <span class="tb-cal-legend-dot" style="background:<?php echo esc_attr($c->color); ?>"></span>
            <?php echo esc_html($c->name); ?>
        </span>
        <?php endforeach; ?>
        <span class="tb-cal-legend-item">
            <span class="tb-cal-legend-dot" style="background:#0891b2"></span>
            <?php _e('Training','club-manager'); ?>
        </span>
        <span class="tb-cal-legend-item">
            <span class="tb-cal-legend-dot" style="background:#7c3aed"></span>
            <?php _e('Veranstaltung','club-manager'); ?>
        </span>
        <span class="tb-cal-legend-item">
            <span class="tb-cal-legend-dot" style="background:#dc2626"></span>
            <?php _e('Gesperrt','club-manager'); ?>
        </span>
    </div>
</div>

<style>
.tb-cal-wrap {
    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', system-ui, sans-serif;
    max-width: 1100px;
    margin: 0 auto;
}

/* Filter-Buttons */
.tb-cal-filter {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 16px;
}
.tb-cal-filter-btn {
    padding: 7px 14px;
    border-radius: 20px;
    border: 2px solid #ddd;
    background: #fff;
    cursor: pointer;
    font-size: 13px;
    font-weight: 600;
    font-family: inherit;
    transition: all .15s;
    color: #555;
}
.tb-cal-filter-btn:hover {
    border-color: #2D6A3F;
    color: #2D6A3F;
}
.tb-cal-filter-btn.active {
    background: #2D6A3F;
    border-color: #2D6A3F;
    color: #fff;
}
.tb-cal-filter-btn[data-court]:not([data-court=""]).active {
    background: var(--court-color, #2D6A3F);
    border-color: var(--court-color, #2D6A3F);
}

/* FullCalendar Overrides */
#<?php echo $cal_id; ?> {
    background: #fff;
    border-radius: 10px;
    box-shadow: 0 2px 12px rgba(0,0,0,.08);
    padding: 12px;
    border: 1px solid #e5e7eb;
}
#<?php echo $cal_id; ?> .fc-toolbar-title {
    font-size: 1.2rem;
    font-weight: 800;
}
#<?php echo $cal_id; ?> .fc-button-primary {
    background: #2D6A3F !important;
    border-color: #2D6A3F !important;
}
#<?php echo $cal_id; ?> .fc-button-primary:hover {
    background: #1e4f2e !important;
    border-color: #1e4f2e !important;
}
#<?php echo $cal_id; ?> .fc-event {
    border-radius: 4px;
    font-size: 12px;
    cursor: pointer;
}
#<?php echo $cal_id; ?> .fc-event-title {
    white-space: normal;
    line-height: 1.3;
}
#<?php echo $cal_id; ?> .fc-daygrid-event-dot {
    display: none;
}

/* Tooltip */
.tb-cal-tooltip {
    position: fixed;
    background: #1e293b;
    color: #fff;
    padding: 10px 14px;
    border-radius: 8px;
    font-size: 13px;
    line-height: 1.5;
    z-index: 99999;
    pointer-events: none;
    max-width: 250px;
    box-shadow: 0 4px 16px rgba(0,0,0,.3);
    display: none;
}

/* Legende */
.tb-cal-legend {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    margin-top: 12px;
    font-size: 12px;
    color: #6b7280;
}
.tb-cal-legend-item {
    display: flex;
    align-items: center;
    gap: 5px;
}
.tb-cal-legend-dot {
    width: 12px;
    height: 12px;
    border-radius: 50%;
    display: inline-block;
    flex-shrink: 0;
}

@media (max-width: 600px) {
    .tb-cal-filter { gap: 6px; }
    .tb-cal-filter-btn { padding: 5px 10px; font-size: 12px; }
}
</style>

<div class="tb-cal-tooltip" id="<?php echo $cal_id; ?>-tooltip"></div>
