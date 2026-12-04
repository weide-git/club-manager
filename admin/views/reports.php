<?php if ( ! defined('ABSPATH') ) exit; ?>
<div class="wrap tb-admin">
<h1><?php _e('Vereinsberichte', 'club-manager'); ?>
    <a href="<?php echo admin_url('admin.php?page=tennis-reports&action=new'); ?>" class="page-title-action">+ <?php _e('Neuer Bericht','club-manager'); ?></a>
</h1>

<?php
$action     = sanitize_text_field($_GET['action'] ?? 'list');
$categories = TB_Notes::get_report_categories();
?>

<nav class="nav-tab-wrapper" style="margin-bottom:20px">
    <a href="<?php echo admin_url('admin.php?page=tennis-reports&action=list'); ?>"
       class="nav-tab <?php echo in_array($action,['list','new','edit'],true) ? 'nav-tab-active' : ''; ?>">
        <?php _e('Berichte','club-manager'); ?>
    </a>
    <a href="<?php echo admin_url('admin.php?page=tennis-reports&action=stats'); ?>"
       class="nav-tab <?php echo ($action==='stats') ? 'nav-tab-active' : ''; ?>">
        📊 <?php _e('Statistik & Diagramme','club-manager'); ?>
    </a>
    <a href="<?php echo admin_url('admin.php?page=tennis-reports&action=custom'); ?>"
       class="nav-tab <?php echo ($action==='custom') ? 'nav-tab-active' : ''; ?>">
        🧩 <?php _e('Eigener Bericht','club-manager'); ?>
    </a>
</nav>

<?php
// ════════════════════════════════════════════════════════════
// NEU / BEARBEITEN
// ════════════════════════════════════════════════════════════
if ( $action === 'new' || $action === 'edit' ) :
    $edit_id = absint($_GET['id'] ?? 0);
    $report  = $edit_id ? TB_Notes::get_report($edit_id) : null;
    // Ensure string defaults to avoid PHP 8.5 null-offset deprecation
    $report_title      = $report ? (string)($report->title      ?? '') : '';
    $report_category   = $report ? (string)($report->category   ?? '') : '';
    $report_date       = $report ? (string)($report->report_date ?? date('Y-m-d')) : date('Y-m-d');
    $report_content    = $report ? (string)($report->content     ?? '') : '';
    $report_published  = $report ? (int)($report->is_published   ?? 0) : 0;
?>
<form method="post" action="<?php echo admin_url('admin-post.php'); ?>">
    <?php wp_nonce_field('tb_save_report'); ?>
    <input type="hidden" name="action"    value="tb_save_report">
    <input type="hidden" name="report_id" value="<?php echo $edit_id; ?>">
    <table class="form-table">
        <tr><th><?php _e('Titel','club-manager'); ?> *</th>
            <td><input type="text" name="title" value="<?php echo esc_attr($report_title); ?>" class="large-text" required></td></tr>
        <tr><th><?php _e('Kategorie','club-manager'); ?></th>
            <td>
                <select name="category">
                    <option value="">— <?php _e('wählen','club-manager'); ?> —</option>
                    <?php foreach ($categories as $c): ?>
                    <option value="<?php echo esc_attr($c); ?>" <?php selected($report_category, $c); ?>><?php echo esc_html($c); ?></option>
                    <?php endforeach; ?>
                </select>
                &nbsp;<?php _e('oder neu:','club-manager'); ?>
                <input type="text" name="category_new" placeholder="<?php esc_attr_e('Neue Kategorie','club-manager'); ?>" style="width:200px">
            </td></tr>
        <tr><th><?php _e('Datum','club-manager'); ?></th>
            <td><input type="date" name="report_date" value="<?php echo esc_attr($report_date); ?>"></td></tr>
        <tr><th><?php _e('Inhalt','club-manager'); ?></th>
            <td><?php wp_editor( $report_content, 'report_content', [
                'textarea_name' => 'content',
                'media_buttons' => false,
                'teeny'         => false,
                'tinymce'       => true,
                'quicktags'     => true,
                'editor_height' => 400,
            ] ); ?></td></tr>
        <tr><th><?php _e('Veröffentlicht','club-manager'); ?></th>
            <td><label><input type="checkbox" name="is_published" value="1" <?php checked($report_published, 1); ?>>
                <?php _e('Bericht ist sichtbar (auch für Mitglieder)','club-manager'); ?></label></td></tr>
    </table>
    <?php submit_button($report_title ? __('Bericht speichern','club-manager') : __('Bericht erstellen','club-manager')); ?>
    <a href="<?php echo admin_url('admin.php?page=tennis-reports'); ?>" class="button"><?php _e('Abbrechen','club-manager'); ?></a>
</form>

<?php
// ════════════════════════════════════════════════════════════
// STATISTIK & DIAGRAMME
// ════════════════════════════════════════════════════════════
elseif ( $action === 'stats' ) :
global $wpdb;
$year = absint($_GET['year'] ?? date('Y'));

$by_category = $wpdb->get_results(
    "SELECT c.name as label, COUNT(m.id) as value
     FROM {$wpdb->prefix}tb_members m
     JOIN {$wpdb->prefix}tb_member_categories c ON c.id = m.category_id
     WHERE m.status = 'active'
     GROUP BY c.id, c.name ORDER BY value DESC"
) ?: [];

$bookings_monthly = $wpdb->get_results( $wpdb->prepare(
    "SELECT MONTH(booking_date) as month, COUNT(*) as value
     FROM {$wpdb->prefix}tb_bookings
     WHERE YEAR(booking_date) = %d AND status = 'confirmed'
     GROUP BY MONTH(booking_date) ORDER BY month ASC", $year
) ) ?: [];
$monthly_data = array_fill(1, 12, 0);
foreach ($bookings_monthly as $b) $monthly_data[(int)$b->month] = (int)$b->value;

$by_court = $wpdb->get_results( $wpdb->prepare(
    "SELECT c.name as label, COUNT(b.id) as value
     FROM {$wpdb->prefix}tb_bookings b
     JOIN {$wpdb->prefix}tb_courts c ON c.id = b.court_id
     WHERE YEAR(b.booking_date) = %d AND b.status = 'confirmed'
     GROUP BY c.id, c.name ORDER BY value DESC", $year
) ) ?: [];

// Gemeinsame Grundmenge für Eintritte/Austritte UND die Gründe-Diagramme, damit die Zahlen
// zusammenpassen: offene Beitrittsanträge (pending_approval) sind noch keine Mitglieder.
$tm      = $wpdb->prefix . 'tb_members';
$ea_base = "status <> 'pending_approval'";
$ea_years = [];
for ($y = $year - 4; $y <= $year; $y++) {
    $ea_years[$y] = [
        'entries' => (int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$tm} WHERE {$ea_base} AND YEAR(entry_date) = %d", $y)),
        'exits'   => (int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$tm} WHERE {$ea_base} AND YEAR(exit_date) = %d", $y)),
    ];
}
// Ausgetretene ohne Austrittsdatum tauchen in keinem Jahr auf – als Hinweis zählen
$exits_without_date = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$tm} WHERE status = 'inactive' AND exit_date IS NULL" );
$exits_without_list = $exits_without_date ? $wpdb->get_results( "SELECT id, first_name, last_name FROM {$tm} WHERE status = 'inactive' AND exit_date IS NULL ORDER BY last_name, first_name LIMIT 10" ) : [];

// Altersstufen kommen jetzt aus der zentral unter "Mitglieder-Einstellungen"
// gepflegten Tabelle statt fest im Code zu stehen (jede neue/geänderte
// Stufe dort wirkt sich automatisch hier aus, ohne Code-Änderung). Die
// Zuordnung erfolgt in PHP statt per SQL-CASE, damit gleichzeitig die
// Geschlechter-Aufschlüsselung pro Stufe mitgezählt werden kann.
$age_brackets_def = TB_Members::get_age_brackets();
$age_gender_raw = $wpdb->get_results(
    "SELECT TIMESTAMPDIFF(YEAR, birthdate, CURDATE()) as age, gender
     FROM {$wpdb->prefix}tb_members
     WHERE status = 'active' AND birthdate IS NOT NULL"
);
$age_groups = [];
foreach ( $age_brackets_def as $b ) {
    $age_groups[] = (object) [
        'label'   => $b->label,
        'min_age' => (int) $b->min_age,
        'max_age' => $b->max_age !== null ? (int) $b->max_age : null,
        'male'    => 0, 'female' => 0, 'diverse' => 0, 'unknown' => 0,
        'value'   => 0,
    ];
}
foreach ( $age_gender_raw as $row ) {
    $age = (int) $row->age;
    foreach ( $age_groups as $g ) {
        if ( $age >= $g->min_age && ( $g->max_age === null || $age <= $g->max_age ) ) {
            $g->value++;
            if ( $row->gender === 'm' )      $g->male++;
            elseif ( $row->gender === 'f' )  $g->female++;
            elseif ( $row->gender === 'd' )  $g->diverse++;
            else                              $g->unknown++;
            break; // Stufen überschneiden sich nicht, erste passende reicht
        }
    }
}

$gender_stat = $wpdb->get_results(
    "SELECT COALESCE(NULLIF(gender,''), 'unknown') as label, COUNT(*) as value
     FROM {$wpdb->prefix}tb_members
     WHERE status = 'active'
     GROUP BY label"
) ?: [];
$gender_labels_map = ['m' => __('Männlich','club-manager'), 'f' => __('Weiblich','club-manager'), 'd' => __('Divers','club-manager'), 'unknown' => __('Keine Angabe','club-manager')];
foreach ( $gender_stat as $g ) $g->label = $gender_labels_map[$g->label] ?? $g->label;

// Gründe: dieselbe Grundmenge wie oben; Mitglieder ohne eingetragenen Grund als „Ohne Angabe“,
// damit die Summe der Balken der Zahl im Eintritte-/Austritte-Diagramm entspricht.
$reason_stat = function ( $col, $date_col ) use ( $wpdb, $tm, $ea_base, $year ) {
    $rows = $wpdb->get_results( $wpdb->prepare(
        "SELECT COALESCE(NULLIF(TRIM({$col}),''), '') as label, COUNT(*) as value
         FROM {$tm} WHERE {$ea_base} AND YEAR({$date_col}) = %d
         GROUP BY label ORDER BY (label = '') ASC, value DESC", $year ) ) ?: [];
    foreach ( $rows as $r ) if ( $r->label === '' ) $r->label = __('Ohne Angabe','club-manager');
    return $rows;
};
$entry_reasons_stat = $reason_stat( 'entry_reason', 'entry_date' );
$exit_reasons_stat  = $reason_stat( 'exit_reason',  'exit_date' );

$total_members  = TB_Members::count('active');
$total_bookings = (int)($wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$wpdb->prefix}tb_bookings WHERE YEAR(booking_date)=%d AND status='confirmed'", $year)) ?? 0);
$total_revenue  = (float)($wpdb->get_var($wpdb->prepare("SELECT COALESCE(SUM(total_price),0) FROM {$wpdb->prefix}tb_bookings WHERE YEAR(booking_date)=%d AND status='confirmed' AND payment_status='paid'", $year)) ?? 0);
$open_fees      = (float)($wpdb->get_var($wpdb->prepare("SELECT COALESCE(SUM(amount),0) FROM {$wpdb->prefix}tb_fee_records WHERE year=%d AND status='open'", $year)) ?? 0);

$palette = ['#2D6A3F','#C17A3F','#1D4ED8','#7C3AED','#DC2626','#D97706','#059669','#DB2777','#0891B2','#65A30D'];
$get_colors = function($items) use ($palette) {
    return array_map(fn($i) => $palette[$i % count($palette)], array_keys($items));
};
?>

<!-- Jahresnavigation -->
<div style="display:flex;align-items:center;gap:12px;margin-bottom:20px;flex-wrap:wrap">
    <a href="<?php echo admin_url('admin.php?page=tennis-reports&action=stats&year='.($year-1)); ?>" class="button">← <?php echo $year-1; ?></a>
    <strong style="font-size:1.1rem"><?php echo $year; ?></strong>
    <a href="<?php echo admin_url('admin.php?page=tennis-reports&action=stats&year='.($year+1)); ?>" class="button"><?php echo $year+1; ?> →</a>
    <button onclick="window.print()" class="button">📄 Drucken</button>
</div>

<!-- KPI-Karten -->
<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:12px;margin-bottom:28px">
    <?php
    $kpis = [
        ['🧑‍🤝‍🧑', 'Aktive Mitglieder',   number_format($total_members,0,',','.'),          '#2D6A3F'],
        ['📅',       'Buchungen '.$year,   number_format($total_bookings,0,',','.'),          '#1D4ED8'],
        ['💶',       'Einnahmen '.$year,   number_format($total_revenue,2,',','.').' €',      '#059669'],
        ['⚠️',       'Offene Beiträge',    number_format($open_fees,2,',','.').' €',          '#DC2626'],
    ];
    foreach ($kpis as [$icon,$label,$val,$col]): ?>
    <div style="background:#fff;border:1px solid #ddd;border-radius:10px;padding:16px;border-left:4px solid <?php echo $col; ?>">
        <div style="font-size:24px"><?php echo $icon; ?></div>
        <div style="font-size:11px;text-transform:uppercase;letter-spacing:.06em;color:#6b7280;margin-top:4px"><?php echo esc_html($label); ?></div>
        <div style="font-size:1.4rem;font-weight:800;color:#1a1a1a;margin-top:2px"><?php echo esc_html($val); ?></div>
    </div>
    <?php endforeach; ?>
</div>

<script src="<?php echo esc_url( TB_PLUGIN_URL . 'assets/vendor/chartjs/chart.umd.js' ); ?>"></script>
<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(420px,1fr));gap:24px">

<?php if (!empty($by_category)): ?>
<div style="background:#fff;border:1px solid #ddd;border-radius:10px;padding:20px">
    <h3 style="margin:0 0 16px;font-size:1rem">🥧 Mitglieder nach Kategorie</h3>
    <canvas id="chart-categories" style="max-height:260px"></canvas>
</div>
<?php endif; ?>

<div style="background:#fff;border:1px solid #ddd;border-radius:10px;padding:20px">
    <h3 style="margin:0 0 16px;font-size:1rem">📅 Buchungen pro Monat <?php echo $year; ?></h3>
    <canvas id="chart-monthly" style="max-height:260px"></canvas>
</div>

<?php if (!empty($by_court)): ?>
<div style="background:#fff;border:1px solid #ddd;border-radius:10px;padding:20px">
    <h3 style="margin:0 0 16px;font-size:1rem">🎾 Buchungen nach Ressource</h3>
    <canvas id="chart-courts" style="max-height:260px"></canvas>
</div>
<?php endif; ?>

<?php if (!empty($age_groups)): ?>
<div style="background:#fff;border:1px solid #ddd;border-radius:10px;padding:20px">
    <h3 style="margin:0 0 16px;font-size:1rem">👥 Altersstruktur nach Geschlecht</h3>
    <?php $age_h = max( 260, 70 + 26 * count( $age_groups ) ); // je Stufe ca. 26 px, damit jede Beschriftung Platz hat ?>
    <div style="position:relative;height:<?php echo (int) $age_h; ?>px"><canvas id="chart-age"></canvas></div>
</div>
<?php endif; ?>

<?php if (!empty($gender_stat)): ?>
<div style="background:#fff;border:1px solid #ddd;border-radius:10px;padding:20px">
    <h3 style="margin:0 0 16px;font-size:1rem">⚧ Geschlechterverteilung</h3>
    <canvas id="chart-gender" style="max-height:260px"></canvas>
</div>
<?php endif; ?>

<div style="background:#fff;border:1px solid #ddd;border-radius:10px;padding:20px">
    <h3 style="margin:0 0 16px;font-size:1rem">📈 Eintritte & Austritte (5 Jahre)</h3>
    <canvas id="chart-ea" style="max-height:260px"></canvas>
    <?php if ( $exits_without_date ): ?><p class="description" style="margin:10px 0 0">⚠ <?php printf( esc_html( _n( '%d ausgetretenes Mitglied hat kein Austrittsdatum und wird daher in keinem Jahr gezählt.', '%d ausgetretene Mitglieder haben kein Austrittsdatum und werden daher in keinem Jahr gezählt.', $exits_without_date, 'club-manager' ) ), $exits_without_date ); ?>
        <?php echo implode( ', ', array_map( fn( $r ) => '<a href="' . esc_url( admin_url( 'admin.php?page=tennis-members&action=edit&id=' . (int) $r->id ) ) . '">' . esc_html( trim( $r->first_name . ' ' . $r->last_name ) ) . '</a>', $exits_without_list ) ); ?><?php echo $exits_without_date > count( $exits_without_list ) ? ' … <a href="' . esc_url( admin_url( 'admin.php?page=tennis-members&status=inactive' ) ) . '">' . esc_html__('alle Ausgetretenen','club-manager') . '</a>' : ''; ?></p><?php endif; ?>
</div>

<?php if (!empty($entry_reasons_stat)): ?>
<div style="background:#fff;border:1px solid #ddd;border-radius:10px;padding:20px">
    <h3 style="margin:0 0 16px;font-size:1rem">🚪 Eintrittsgründe <?php echo $year; ?> <span style="font-weight:400;color:#666">(<?php echo (int) array_sum( array_map( fn($r)=>(int)$r->value, $entry_reasons_stat ) ); ?>)</span></h3>
    <div style="position:relative;height:<?php echo (int) max( 160, 60 + 30 * count( $entry_reasons_stat ) ); ?>px"><canvas id="chart-entry-reasons"></canvas></div>
</div>
<?php endif; ?>

<?php if (!empty($exit_reasons_stat)): ?>
<div style="background:#fff;border:1px solid #ddd;border-radius:10px;padding:20px">
    <h3 style="margin:0 0 16px;font-size:1rem">🚶 Austrittsgründe <?php echo $year; ?> <span style="font-weight:400;color:#666">(<?php echo (int) array_sum( array_map( fn($r)=>(int)$r->value, $exit_reasons_stat ) ); ?>)</span></h3>
    <div style="position:relative;height:<?php echo (int) max( 160, 60 + 30 * count( $exit_reasons_stat ) ); ?>px"><canvas id="chart-exit-reasons"></canvas></div>
</div>
<?php endif; ?>

</div><!-- /grid -->

<script>
Chart.defaults.font.family = "-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif";
Chart.defaults.font.size   = 12;

<?php if (!empty($by_category)): ?>
new Chart(document.getElementById('chart-categories'), {
    type: 'pie',
    data: {
        labels: <?php echo json_encode(array_column($by_category,'label')); ?>,
        datasets: [{ data: <?php echo json_encode(array_map(fn($r)=>(int)$r->value,$by_category)); ?>,
            backgroundColor: <?php echo json_encode($get_colors($by_category)); ?>, borderWidth:2, borderColor:'#fff' }]
    },
    options: { plugins: { legend:{ position:'right', labels:{boxWidth:12} },
        tooltip:{ callbacks:{ label: ctx => ` ${ctx.label}: ${ctx.parsed} Mitglieder` } } } }
});
<?php endif; ?>

new Chart(document.getElementById('chart-monthly'), {
    type: 'bar',
    data: {
        labels: ['Jan','Feb','Mär','Apr','Mai','Jun','Jul','Aug','Sep','Okt','Nov','Dez'],
        datasets: [{ label:'Buchungen', data: <?php echo json_encode(array_values($monthly_data)); ?>,
            backgroundColor:'#2D6A3F', borderRadius:6 }]
    },
    options: { scales:{ y:{ beginAtZero:true, ticks:{stepSize:1} } }, plugins:{ legend:{display:false} } }
});

<?php if (!empty($by_court)): ?>
new Chart(document.getElementById('chart-courts'), {
    type: 'doughnut',
    data: {
        labels: <?php echo json_encode(array_column($by_court,'label')); ?>,
        datasets: [{ data: <?php echo json_encode(array_map(fn($r)=>(int)$r->value,$by_court)); ?>,
            backgroundColor: <?php echo json_encode($get_colors($by_court)); ?>, borderWidth:2, borderColor:'#fff' }]
    },
    options: { cutout:'55%', plugins:{ legend:{ position:'right', labels:{boxWidth:12} },
        tooltip:{ callbacks:{ label: ctx => ` ${ctx.label}: ${ctx.parsed} Buchungen` } } } }
});
<?php endif; ?>

<?php if (!empty($age_groups)): ?>
new Chart(document.getElementById('chart-age'), {
    type: 'bar',
    data: {
        labels: <?php echo json_encode(array_column($age_groups,'label')); ?>,
        datasets: [
            { label:'Männlich', data: <?php echo json_encode(array_map(fn($r)=>(int)$r->male,$age_groups)); ?>,
              backgroundColor:'#1D4ED8', borderRadius:4 },
            { label:'Weiblich', data: <?php echo json_encode(array_map(fn($r)=>(int)$r->female,$age_groups)); ?>,
              backgroundColor:'#DB2777', borderRadius:4 },
            { label:'Divers', data: <?php echo json_encode(array_map(fn($r)=>(int)$r->diverse,$age_groups)); ?>,
              backgroundColor:'#059669', borderRadius:4 },
            { label:'Keine Angabe', data: <?php echo json_encode(array_map(fn($r)=>(int)$r->unknown,$age_groups)); ?>,
              backgroundColor:'#9CA3AF', borderRadius:4 }
        ]
    },
    options: { indexAxis:'y', maintainAspectRatio:false, layout:{ padding:{ right:34 } }, scales:{ x:{ stacked:true, beginAtZero:true, ticks:{stepSize:1} }, y:{ stacked:true, ticks:{ autoSkip:false } } }, plugins:{ legend:{display:true} } },
    // Gesamtzahl je Altersgruppe als Zahl rechts neben dem Balken
    plugins: [{
        id: 'ageTotals',
        afterDatasetsDraw(chart) {
            const totals = <?php echo json_encode(array_map(fn($r)=>(int)$r->value,$age_groups)); ?>;
            const ctx = chart.ctx, last = chart.getDatasetMeta(chart.data.datasets.length - 1);
            ctx.save();
            ctx.font = 'bold 12px sans-serif'; ctx.fillStyle = '#111'; ctx.textBaseline = 'middle';
            last.data.forEach((bar, i) => ctx.fillText('Σ ' + totals[i], bar.x + 6, bar.y));
            ctx.restore();
        }
    }]
});
<?php endif; ?>

<?php if (!empty($gender_stat)): ?>
new Chart(document.getElementById('chart-gender'), {
    type: 'doughnut',
    data: {
        labels: <?php echo json_encode(array_column($gender_stat,'label')); ?>,
        datasets: [{ data: <?php echo json_encode(array_map(fn($r)=>(int)$r->value,$gender_stat)); ?>,
            backgroundColor:['#1D4ED8','#DB2777','#059669','#9CA3AF'] }]
    },
    options: { plugins:{ legend:{position:'bottom'} } }
});
<?php endif; ?>

new Chart(document.getElementById('chart-ea'), {
    type: 'line',
    data: {
        labels: <?php echo json_encode(array_keys($ea_years)); ?>,
        datasets: [
            { label:'Eintritte', data: <?php echo json_encode(array_column($ea_years,'entries')); ?>,
              borderColor:'#059669', backgroundColor:'rgba(5,150,105,.1)', tension:0.3, fill:true, pointRadius:5 },
            { label:'Austritte', data: <?php echo json_encode(array_column($ea_years,'exits')); ?>,
              borderColor:'#DC2626', backgroundColor:'rgba(220,38,38,.1)', tension:0.3, fill:true, pointRadius:5 }
        ]
    },
    options: { scales:{ y:{ beginAtZero:true, ticks:{stepSize:1} } }, plugins:{ legend:{position:'top'} } }
});

<?php if (!empty($entry_reasons_stat)): ?>
new Chart(document.getElementById('chart-entry-reasons'), {
    type: 'bar',
    data: {
        labels: <?php echo json_encode(array_column($entry_reasons_stat,'label')); ?>,
        datasets: [{ label:'Eintritte', data: <?php echo json_encode(array_map(fn($r)=>(int)$r->value,$entry_reasons_stat)); ?>,
            backgroundColor: <?php echo json_encode(array_map(fn($r)=>$r->label === __('Ohne Angabe','club-manager') ? '#c9c9c9' : '#059669', $entry_reasons_stat)); ?>, borderRadius:6 }]
    },
    options: { indexAxis:'y', maintainAspectRatio:false, scales:{ x:{ beginAtZero:true, ticks:{stepSize:1} }, y:{ ticks:{ autoSkip:false } } }, plugins:{ legend:{display:false} } }
});
<?php endif; ?>

<?php if (!empty($exit_reasons_stat)): ?>
new Chart(document.getElementById('chart-exit-reasons'), {
    type: 'bar',
    data: {
        labels: <?php echo json_encode(array_column($exit_reasons_stat,'label')); ?>,
        datasets: [{ label:'Austritte', data: <?php echo json_encode(array_map(fn($r)=>(int)$r->value,$exit_reasons_stat)); ?>,
            backgroundColor: <?php echo json_encode(array_map(fn($r)=>$r->label === __('Ohne Angabe','club-manager') ? '#c9c9c9' : '#DC2626', $exit_reasons_stat)); ?>, borderRadius:6 }]
    },
    options: { indexAxis:'y', maintainAspectRatio:false, scales:{ x:{ beginAtZero:true, ticks:{stepSize:1} }, y:{ ticks:{ autoSkip:false } } }, plugins:{ legend:{display:false} } }
});
<?php endif; ?>
</script>

<?php
// ════════════════════════════════════════════════════════════
// EIN-/AUSTRITTSGRÜNDE VERWALTEN
// ════════════════════════════════════════════════════════════
elseif ( $action === 'reasons' ) :
?>
<div class="notice notice-info inline" style="max-width:700px"><p>
    <?php printf( __('Die Pflege der Eintritts- und Austrittsgründe befindet sich jetzt zentral unter %s.','club-manager'),
        '<a href="' . esc_url( admin_url('admin.php?page=tennis-member-settings') ) . '"><strong>' . esc_html__('Mitglieder-Einstellungen','club-manager') . '</strong></a>' ); ?>
</p></div>

<?php
// ════════════════════════════════════════════════════════════
// BERICHTE-LISTE
// ════════════════════════════════════════════════════════════
elseif ( $action !== 'custom' ) :
    $cat_filter = sanitize_text_field($_GET['cat'] ?? '');
    $reports    = TB_Notes::get_reports(['category' => $cat_filter ?: null]);
?>
<div style="display:flex;gap:8px;margin-bottom:16px;flex-wrap:wrap;align-items:center">
    <select onchange="location.href='<?php echo esc_js(admin_url('admin.php?page=tennis-reports&cat=')); ?>'+this.value">
        <option value=""><?php _e('Alle Kategorien','club-manager'); ?></option>
        <?php foreach ($categories as $c): ?>
        <option value="<?php echo esc_attr($c); ?>" <?php selected($cat_filter,$c); ?>><?php echo esc_html($c); ?></option>
        <?php endforeach; ?>
    </select>
    <span style="color:#6b7280"><?php printf(_n('%d Bericht','%d Berichte',count($reports),'club-manager'), count($reports)); ?></span>
    <a href="<?php echo wp_nonce_url(admin_url('admin-post.php?action=tb_export_bookings&year='.date('Y')),'tb_export'); ?>" class="button" style="margin-left:auto">📥 <?php _e('Buchungen exportieren','club-manager'); ?></a>
</div>

<?php if (empty($reports)): ?>
<p><?php _e('Noch keine Berichte vorhanden. Erstelle den ersten Bericht über den Button oben.','club-manager'); ?></p>
<?php else: ?>
<table class="widefat fixed striped tb-responsive-table">
    <thead><tr>
        <th><?php _e('Titel','club-manager'); ?></th>
        <th style="width:150px"><?php _e('Kategorie','club-manager'); ?></th>
        <th style="width:100px"><?php _e('Datum','club-manager'); ?></th>
        <th style="width:130px"><?php _e('Autor','club-manager'); ?></th>
        <th style="width:90px"><?php _e('Status','club-manager'); ?></th>
        <th style="width:150px"><?php _e('Aktionen','club-manager'); ?></th>
    </tr></thead>
    <tbody>
    <?php foreach ($reports as $r): ?>
    <tr>
        <td data-label="<?php esc_attr_e('Titel','club-manager'); ?>">
            <strong><?php echo esc_html($r->title); ?></strong>
            <div style="color:#6b7280;font-size:12px"><?php echo esc_html(wp_trim_words(wp_strip_all_tags($r->content), 10)); ?></div>
        </td>
        <td data-label="<?php esc_attr_e('Kategorie','club-manager'); ?>"><?php echo esc_html($r->category ?: '—'); ?></td>
        <td data-label="<?php esc_attr_e('Datum','club-manager'); ?>"><?php echo $r->report_date ? date_i18n('d.m.Y',strtotime($r->report_date)) : '—'; ?></td>
        <td data-label="<?php esc_attr_e('Autor','club-manager'); ?>"><?php echo esc_html($r->author_name ?? '—'); ?></td>
        <td data-label="<?php esc_attr_e('Status','club-manager'); ?>"><span class="tb-badge <?php echo $r->is_published ? 'tb-badge--confirmed' : 'tb-badge--pending'; ?>">
            <?php echo $r->is_published ? __('Publiziert','club-manager') : __('Entwurf','club-manager'); ?>
        </span></td>
        <td data-label="">
            <a href="<?php echo admin_url('admin.php?page=tennis-reports&action=edit&id='.$r->id); ?>" class="button button-small"><?php _e('Bearbeiten','club-manager'); ?></a>
            <form method="post" action="<?php echo admin_url('admin-post.php'); ?>" style="display:inline" onsubmit="return confirm('<?php esc_attr_e('Wirklich löschen?','club-manager'); ?>')">
                <?php wp_nonce_field('tb_delete_report'); ?>
                <input type="hidden" name="action"    value="tb_delete_report">
                <input type="hidden" name="report_id" value="<?php echo $r->id; ?>">
                <button type="submit" class="button button-small button-link-delete"><?php _e('Löschen','club-manager'); ?></button>
            </form>
        </td>
    </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<?php endif; // empty reports ?>

<?php else :
    $available_fields = [
        'member_number'   => __('Mitgliedsnummer','club-manager'),
        'first_name'      => __('Vorname','club-manager'),
        'last_name'       => __('Nachname','club-manager'),
        'email'           => __('E-Mail','club-manager'),
        'phone'           => __('Telefon','club-manager'),
        'gender'          => __('Geschlecht','club-manager'),
        'birthdate'       => __('Geburtsdatum','club-manager'),
        'street'          => __('Straße','club-manager'),
        'zip'             => __('PLZ','club-manager'),
        'city'            => __('Ort','club-manager'),
        'category_name'   => __('Kategorie','club-manager'),
        'group_name'      => __('Gruppe','club-manager'),
        'status'          => __('Status','club-manager'),
        'membership_type' => __('Mitgliedschaftsart','club-manager'),
        'entry_date'      => __('Eintrittsdatum','club-manager'),
        'exit_date'       => __('Austrittsdatum','club-manager'),
        'is_dual_membership' => __('Zweitmitgliedschaft','club-manager'),
        'paid_via_name'   => __('Bezahlt über','club-manager'),
        'notes'           => __('Notizen','club-manager'),
    ];

    $selected_fields = array_values( array_intersect( (array)($_GET['fields'] ?? ['first_name','last_name','email','category_name','status']), array_keys($available_fields) ) );
    if ( empty($selected_fields) ) $selected_fields = ['first_name','last_name'];

    $filter_status  = sanitize_text_field($_GET['status'] ?? 'active');
    $filter_cat     = absint($_GET['cat'] ?? 0);
    $filter_field   = sanitize_text_field($_GET['field'] ?? '');
    $filter_op      = sanitize_text_field($_GET['op'] ?? '');
    $filter_value   = sanitize_text_field($_GET['value'] ?? '');
    $has_run        = isset($_GET['run']);

    $report_categories_list = TB_Members::get_categories(false);
    $report_members = $has_run ? TB_Members::get_list([
        'status' => $filter_status, 'category_id' => $filter_cat ?: null,
        'field' => $filter_field, 'op' => $filter_op, 'value' => $filter_value,
        'limit' => 9999,
    ]) : [];
?>

<p class="description" style="max-width:760px">
    <?php _e('Eigenen Bericht zusammenstellen: Felder wählen, optional filtern, Ergebnis als Tabelle ansehen oder als CSV exportieren.', 'club-manager'); ?>
</p>

<form method="get" action="<?php echo admin_url('admin.php'); ?>">
    <input type="hidden" name="page" value="tennis-reports">
    <input type="hidden" name="action" value="custom">
    <input type="hidden" name="run" value="1">

    <h3><?php _e('1. Felder auswählen','club-manager'); ?></h3>
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:6px;max-width:900px;margin-bottom:16px">
        <?php foreach ($available_fields as $key => $label): ?>
        <label style="font-size:13px">
            <input type="checkbox" name="fields[]" value="<?php echo esc_attr($key); ?>" <?php checked(in_array($key, $selected_fields, true)); ?>>
            <?php echo esc_html($label); ?>
        </label>
        <?php endforeach; ?>
    </div>

    <h3><?php _e('2. Filter (optional)','club-manager'); ?></h3>
    <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-bottom:16px">
        <select name="status">
            <option value="active" <?php selected($filter_status,'active'); ?>><?php _e('Nur aktive Mitglieder','club-manager'); ?></option>
            <option value=""       <?php selected($filter_status,''); ?>><?php _e('Alle (auch inaktiv/zur Freigabe)','club-manager'); ?></option>
        </select>
        <select name="cat">
            <option value="0"><?php _e('Alle Kategorien','club-manager'); ?></option>
            <?php foreach ($report_categories_list as $c): ?>
            <option value="<?php echo $c->id; ?>" <?php selected($filter_cat, $c->id); ?>><?php echo esc_html($c->name); ?></option>
            <?php endforeach; ?>
        </select>
        <select name="field" id="tb-report-field">
            <option value=""><?php _e('— zusätzliches Filterfeld —','club-manager'); ?></option>
            <option value="is_dual_membership" data-type="enum" <?php selected($filter_field,'is_dual_membership'); ?>><?php _e('Zweitmitgliedschaft','club-manager'); ?></option>
            <option value="gender"        data-type="enum" <?php selected($filter_field,'gender'); ?>><?php _e('Geschlecht','club-manager'); ?></option>
            <option value="email"         data-type="text" <?php selected($filter_field,'email'); ?>><?php _e('E-Mail','club-manager'); ?></option>
            <option value="phone"         data-type="text" <?php selected($filter_field,'phone'); ?>><?php _e('Telefon','club-manager'); ?></option>
            <option value="street"        data-type="text" <?php selected($filter_field,'street'); ?>><?php _e('Straße','club-manager'); ?></option>
            <option value="city"          data-type="text" <?php selected($filter_field,'city'); ?>><?php _e('Ort','club-manager'); ?></option>
            <option value="birthdate"     data-type="date_age" <?php selected($filter_field,'birthdate'); ?>><?php _e('Geburtsdatum','club-manager'); ?></option>
            <option value="entry_date"    data-type="date" <?php selected($filter_field,'entry_date'); ?>><?php _e('Eintrittsdatum','club-manager'); ?></option>
            <option value="exit_date"     data-type="date" <?php selected($filter_field,'exit_date'); ?>><?php _e('Austrittsdatum','club-manager'); ?></option>
            <option value="paid_via"      data-type="ref"  <?php selected($filter_field,'paid_via'); ?>><?php _e('Bezahlt über anderes Mitglied','club-manager'); ?></option>
            <option value="iban"          data-type="encrypted" <?php selected($filter_field,'iban'); ?>><?php _e('Bankverbindung (IBAN)','club-manager'); ?></option>
        </select>
        <select name="op" id="tb-report-op">
            <option value="empty"     <?php selected($filter_op,'empty'); ?>><?php _e('ist leer','club-manager'); ?></option>
            <option value="not_empty" <?php selected($filter_op,'not_empty'); ?>><?php _e('ist vorhanden','club-manager'); ?></option>
            <option value="contains"  <?php selected($filter_op,'contains'); ?>><?php _e('enthält …','club-manager'); ?></option>
            <option value="equals"    <?php selected($filter_op,'equals'); ?>><?php _e('ist …','club-manager'); ?></option>
            <option value="before"    <?php selected($filter_op,'before'); ?>><?php _e('vor Datum …','club-manager'); ?></option>
            <option value="after"     <?php selected($filter_op,'after'); ?>><?php _e('nach Datum …','club-manager'); ?></option>
            <option value="age_gt"    <?php selected($filter_op,'age_gt'); ?>><?php _e('älter als … Jahre','club-manager'); ?></option>
            <option value="age_lt"    <?php selected($filter_op,'age_lt'); ?>><?php _e('jünger als … Jahre','club-manager'); ?></option>
        </select>
        <input type="text" name="value" value="<?php echo esc_attr($filter_value); ?>" placeholder="<?php esc_attr_e('Wert (falls nötig, z.B. "1" für Ja bei Zweitmitgliedschaft)','club-manager'); ?>" style="width:260px">
    </div>

    <button type="submit" class="button button-primary"><?php _e('Bericht erstellen','club-manager'); ?></button>
    <?php if ($has_run): ?>
    <a href="<?php echo esc_url( wp_nonce_url( add_query_arg( array_merge($_GET, ['action'=>'tb_export_custom_report']), admin_url('admin-post.php') ), 'tb_export' ) ); ?>" class="button">⬇ <?php _e('Als CSV exportieren','club-manager'); ?></a>
    <?php endif; ?>
</form>

<?php if ($has_run): ?>
<h3 style="margin-top:24px"><?php printf( __('Ergebnis: %d Mitglieder','club-manager'), count($report_members) ); ?></h3>
<div style="overflow-x:auto">
<table class="widefat fixed striped">
    <thead><tr>
        <?php foreach ($selected_fields as $f): ?>
        <th><?php echo esc_html($available_fields[$f]); ?></th>
        <?php endforeach; ?>
    </tr></thead>
    <tbody>
    <?php foreach ($report_members as $m): ?>
    <tr>
        <?php foreach ($selected_fields as $f):
            $val = $m->$f ?? '';
            if ( $f === 'is_dual_membership' ) $val = $val ? __('Ja','club-manager') : __('Nein','club-manager');
            elseif ( in_array($f, ['birthdate','entry_date','exit_date'], true) && $val ) $val = date_i18n('d.m.Y', strtotime($val));
            elseif ( $f === 'gender' ) $val = ['m'=>'Männlich','f'=>'Weiblich','d'=>'Divers'][$val] ?? '';
        ?>
        <td><?php echo esc_html((string)$val); ?></td>
        <?php endforeach; ?>
    </tr>
    <?php endforeach; ?>
    <?php if (!$report_members): ?>
    <tr><td colspan="<?php echo count($selected_fields); ?>"><?php _e('Keine Mitglieder gefunden.','club-manager'); ?></td></tr>
    <?php endif; ?>
    </tbody>
</table>
</div>
<?php endif; ?>

<?php endif; // action switch ?>
</div><!-- .wrap -->
