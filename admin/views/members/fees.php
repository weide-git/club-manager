<?php if ( ! defined('ABSPATH') ) exit; ?>
<?php if ( ! empty( $_GET['locked'] ) ): ?><div class="notice notice-warning is-dismissible"><p><?php echo esc_html( TB_Bank::fees_locked_msg( (int) $_GET['locked'] ) ); ?></p></div><?php endif; ?>
<div class="wrap tb-admin">
<h1><?php echo esc_html( TB_Modules::enabled('fees') && TB_Modules::enabled('workhours') ? __('Mitgliedsbeiträge & Arbeitsstunden','club-manager') : ( TB_Modules::enabled('fees') ? __('Mitgliedsbeiträge','club-manager') : ( TB_Modules::enabled('workhours') ? __('Arbeitsstunden & Kategorien','club-manager') : __('Kategorien & Tarife','club-manager') ) ) ); ?></h1>

<?php
$tab  = sanitize_text_field($_GET['tab'] ?? 'fees');
$year = absint($_GET['year'] ?? date('Y'));
?>

<nav class="nav-tab-wrapper" style="margin-bottom:20px">
    <?php $tb_fee_tabs = $tb_fee_tabs ?? [ 'fees', 'work', 'categories', 'sepa_archiv' ];
    foreach ( [ 'fees' => __('Beiträge','club-manager'), 'work' => __('Arbeitsstunden','club-manager'), 'categories' => __('Kategorien & Tarife','club-manager'), 'sepa_archiv' => __('SEPA-Archiv','club-manager') ] as $tk => $tl ):
        if ( ! in_array( $tk, $tb_fee_tabs, true ) ) continue; ?>
    <a href="<?php echo admin_url("admin.php?page=tennis-fees&tab={$tk}&year=$year"); ?>" class="nav-tab <?php echo $tab===$tk ? 'nav-tab-active' : ''; ?>"><?php echo esc_html( $tl ); ?></a>
    <?php endforeach; ?>
</nav>

<!-- Jahres-Navigation -->
<div style="display:flex;align-items:center;gap:12px;margin-bottom:16px">
    <a href="<?php echo admin_url("admin.php?page=tennis-fees&tab={$tab}&year=".($year-1)); ?>" class="button">← <?php echo $year-1; ?></a>
    <strong style="font-size:1.1rem"><?php echo $year; ?></strong>
    <a href="<?php echo admin_url("admin.php?page=tennis-fees&tab={$tab}&year=".($year+1)); ?>" class="button"><?php echo $year+1; ?> →</a>
</div>

<?php if ($tab === 'fees'): ?>
<?php if ( ( $_GET['probe'] ?? '' ) === 'beitrag' && current_user_can('manage_options') ) { $probe_type = 'beitrag'; include __DIR__ . '/sepa-probe.php'; } ?>
<?php
$records    = TB_Members::get_fee_records(['year' => $year]);
$total_open = 0.0;
$total_paid = 0.0;
foreach ($records as $r) {
    $amt = (float)($r->amount ?? 0);
    if ($r->status === 'open') $total_open += $amt;
    if ($r->status === 'paid') $total_paid += $amt;
}
?>
<div style="display:flex;gap:16px;margin-bottom:16px;flex-wrap:wrap">
    <div class="tb-stat-card">💰 <?php _e('Offen','club-manager'); ?>: <strong><?php echo number_format($total_open,2,',','.'); ?> €</strong></div>
    <div class="tb-stat-card" style="background:#d1fae5">✓ <?php _e('Bezahlt','club-manager'); ?>: <strong><?php echo number_format($total_paid,2,',','.'); ?> €</strong></div>
    <div class="tb-stat-card"><?php _e('Gesamt','club-manager'); ?>: <strong><?php echo count($records); ?> <?php _e('Mitglieder','club-manager'); ?></strong></div>
</div>

<div style="display:flex;gap:8px;margin-bottom:12px;flex-wrap:wrap">
    <form method="post" action="<?php echo admin_url('admin-post.php'); ?>" style="display:inline">
        <?php wp_nonce_field('tb_generate_fees'); ?>
        <input type="hidden" name="action" value="tb_generate_fees">
        <input type="hidden" name="year"   value="<?php echo $year; ?>">
        <button type="submit" class="button button-primary"><?php printf(__('Beiträge %d generieren','club-manager'), $year); ?></button>
    </form>
    <a href="<?php echo wp_nonce_url(admin_url("admin-post.php?action=tb_export_fees&year={$year}"), 'tb_export'); ?>" class="button"><?php _e('CSV Export','club-manager'); ?></a>
    <a href="<?php echo esc_url( admin_url("admin.php?page=tennis-fees&tab=fees&year={$year}&probe=beitrag") ); ?>" class="button button-primary"><?php _e('SEPA-Export Jahresbeitrag','club-manager'); ?></a>
</div>

<table class="widefat fixed striped tb-responsive-table">
    <thead><tr>
        <th style="width:80px">Nr.</th>
        <th><?php _e('Mitglied','club-manager'); ?></th>
        <th><?php _e('Betrag','club-manager'); ?></th>
        <th><?php _e('Fälligkeit','club-manager'); ?></th>
        <th><?php _e('Bezahlt am','club-manager'); ?></th>
        <th><?php _e('Status','club-manager'); ?></th>
        <th><?php _e('IBAN','club-manager'); ?></th>
        <th><?php _e('Aktion','club-manager'); ?></th>
    </tr></thead>
    <tbody>
    <?php foreach ($records as $r): ?>
    <tr>
        <td data-label="Nr."><?php echo esc_html($r->member_number); ?></td>
        <td data-label="<?php esc_attr_e('Mitglied','club-manager'); ?>"><?php echo esc_html($r->member_name); ?>
            <?php if ( ! empty($r->paid_via_payer) ): ?>
            <br><span style="font-size:11px;color:#787c82">💳 <?php printf(__('über %s','club-manager'), esc_html($r->payer_name)); ?></span>
            <?php endif; ?>
        </td>
        <td data-label="<?php esc_attr_e('Betrag','club-manager'); ?>"><?php echo $r->due_date ? date_i18n('d.m.Y',strtotime($r->due_date)) : '—'; ?></td>
        <td data-label="<?php esc_attr_e('Bezahlt am','club-manager'); ?>"><?php echo $r->paid_date ? date_i18n('d.m.Y',strtotime($r->paid_date)) : '—'; ?></td>
        <td data-label="<?php esc_attr_e('Status','club-manager'); ?>"><span class="tb-badge tb-badge--<?php echo $r->status==='paid' ? 'confirmed' : ($r->status==='open' ? 'pending' : 'cancelled'); ?>">
            <?php echo esc_html( TB_Labels::status( $r->status ) ); ?></span></td>
        <td data-label="IBAN" style="font-family:monospace;font-size:11px"><?php echo $r->iban ? substr(preg_replace('/\s+/','',$r->iban),0,4).'****' : '—'; ?></td>
        <td data-label="">
            <?php if ($r->status === 'open'): ?>
            <form method="post" action="<?php echo admin_url('admin-post.php'); ?>" style="display:inline">
                <?php wp_nonce_field('tb_mark_paid'); ?>
                <input type="hidden" name="action" value="tb_mark_fee_paid">
                <input type="hidden" name="fee_id" value="<?php echo $r->id; ?>">
                <input type="hidden" name="year"   value="<?php echo $year; ?>">
                <button type="submit" class="button button-small button-primary"><?php _e('✓ Bezahlt','club-manager'); ?></button>
            </form>
            <form method="post" action="<?php echo admin_url('admin-post.php'); ?>" style="display:inline" onsubmit="var r=prompt('<?php echo esc_js( __( 'Grund für den Erlass (z. B. Härtefall, Beschluss Vorstand):', 'club-manager' ) ); ?>'); if(r===null) return false; this.reason.value=r; return true;">
                <?php wp_nonce_field('tb_waive_fee'); ?>
                <input type="hidden" name="action" value="tb_waive_fee"><input type="hidden" name="reason" value="">
                <input type="hidden" name="fee_id" value="<?php echo $r->id; ?>"><input type="hidden" name="year" value="<?php echo $year; ?>">
                <button type="submit" class="button button-small"><?php _e('Erlassen','club-manager'); ?></button>
            </form>
            <?php endif; ?>
            <?php if ( $r->status === 'waived' && $r->notes ): ?><span style="font-size:11px;color:#787c82"><?php echo esc_html( mb_substr( $r->notes, 0, 90 ) ); ?></span><?php endif; ?>
        </td>
    </tr>
    <?php endforeach; ?>
    </tbody>
</table>

<?php elseif ($tab === 'work'): ?>
<?php if ( ( $_GET['probe'] ?? '' ) === 'arbeitsstunden' && current_user_can('manage_options') ) { $probe_type = 'arbeitsstunden'; include __DIR__ . '/sepa-probe.php'; } ?>
<?php
$members = TB_Members::get_list(['status'=>'active','limit'=>9999]);
?>
<div style="display:flex;gap:8px;margin-bottom:12px;flex-wrap:wrap">
    <a href="<?php echo wp_nonce_url(admin_url("admin-post.php?action=tb_export_work_hours&year={$year}"), 'tb_export'); ?>" class="button"><?php _e('Stunden CSV','club-manager'); ?></a>
    <a href="<?php echo wp_nonce_url(admin_url("admin-post.php?action=tb_export_work_balance&year={$year}"), 'tb_export'); ?>" class="button"><?php _e('Soll/Ist CSV','club-manager'); ?></a>
    <a href="<?php echo wp_nonce_url(admin_url("admin-post.php?action=tb_generate_work_hours_dues&year={$year}"), 'tb_export'); ?>" class="button"><?php printf(__('Fälligkeiten %d generieren','club-manager'), $year); ?></a>
    <a href="<?php echo esc_url( admin_url("admin.php?page=tennis-fees&tab=work&year={$year}&probe=arbeitsstunden") ); ?>" class="button button-primary"><?php _e('SEPA-Export Arbeitsstunden','club-manager'); ?></a>
</div>
<?php if ( isset($_GET['work_dues_created']) ): ?>
<div class="notice notice-success"><p><?php printf(__('%d Arbeitsstunden-Fälligkeiten für %d erzeugt (bereits bestehende wurden übersprungen).','club-manager'), (int)$_GET['work_dues_created'], $year); ?></p></div>
<?php endif; ?>

<?php include __DIR__ . '/work-reports.php'; ?>

<!-- Stunden erfassen -->
<div style="background:#f9f9f9;border:1px solid #ddd;padding:16px;border-radius:6px;margin-bottom:20px">
<h3 style="margin-top:0"><?php _e('Arbeitsstunden erfassen','club-manager'); ?></h3>
<form method="post" action="<?php echo admin_url('admin-post.php'); ?>" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end">
    <?php wp_nonce_field('tb_add_work_hours'); ?>
    <input type="hidden" name="action" value="tb_add_work_hours">
    <div><label><?php _e('Mitglied','club-manager'); ?><br>
        <select name="member_id" required style="min-width:200px">
            <option value="">—</option>
            <?php foreach ($members as $m): ?>
            <option value="<?php echo $m->id; ?>"><?php echo esc_html($m->last_name.', '.$m->first_name); ?></option>
            <?php endforeach; ?>
        </select></label></div>
    <div><label><?php _e('Datum','club-manager'); ?><br><input type="date" name="date" value="<?php echo date('Y-m-d'); ?>" required></label></div>
    <div><label><?php _e('Stunden','club-manager'); ?><br><input type="number" name="hours" step="0.5" min="0.5" max="24" value="2" required style="width:80px"></label></div>
    <div><label><?php _e('Tätigkeit','club-manager'); ?><br><input type="text" name="description" class="regular-text" placeholder="z.B. Platzsanierung"></label></div>
    <button type="submit" class="button button-primary"><?php _e('Erfassen','club-manager'); ?></button>
</form>
</div>

<?php
// Filter und Summen
$wf = in_array( $_GET['work_filter'] ?? '', [ 'open', 'done' ], true ) ? $_GET['work_filter'] : 'all';
$rows = []; $sum_missing = 0; $sum_pen = 0; $n_open = 0;
foreach ( $members as $m ) {
    $bal = TB_Members::get_work_balance( $m->id, $year ) ?: [ 'done' => 0, 'required' => 0, 'missing' => 0, 'penalty' => 0 ];
    $open = $bal['missing'] > 0.001;
    if ( $open ) { $n_open++; $sum_missing += $bal['missing']; $sum_pen += $bal['penalty']; }
    if ( $wf === 'open' && ! $open ) continue;
    if ( $wf === 'done' && ( $open || $bal['required'] <= 0 ) ) continue;
    $rows[] = [ $m, $bal, $open ];
}
$n_done = count( array_filter( $members, function ( $m ) use ( $year ) { $b = TB_Members::get_work_balance( $m->id, $year ); return $b && $b['required'] > 0 && $b['missing'] <= 0.001; } ) );
$reminded = TB_Work_Reminder::reminded( $year );
$wbase = admin_url( "admin.php?page=tennis-fees&tab=work&year={$year}" );
?>
<p class="subsubsub" style="float:none;margin:6px 0 10px">
    <a href="<?php echo esc_url( $wbase ); ?>" class="<?php echo $wf === 'all' ? 'current' : ''; ?>"><?php _e('Alle','club-manager'); ?> <span class="count">(<?php echo count( $members ); ?>)</span></a> |
    <a href="<?php echo esc_url( $wbase . '&work_filter=open' ); ?>" class="<?php echo $wf === 'open' ? 'current' : ''; ?>" style="<?php echo $n_open ? 'color:#991b1b' : ''; ?>"><?php _e('Noch offen – müssen nachzahlen','club-manager'); ?> <span class="count">(<?php echo $n_open; ?>)</span></a> |
    <a href="<?php echo esc_url( $wbase . '&work_filter=done' ); ?>" class="<?php echo $wf === 'done' ? 'current' : ''; ?>"><?php _e('Erfüllt','club-manager'); ?> <span class="count">(<?php echo $n_done; ?>)</span></a>
</p>
<?php if ( $n_open ): ?><p><?php printf( esc_html__('Offen: %1$s Stunden bei %2$d Mitgliedern – Nachzahlung zusammen %3$s €.','club-manager'), '<strong>' . number_format( $sum_missing, 1, ',', '.' ) . '</strong>', $n_open, '<strong>' . number_format( $sum_pen, 2, ',', '.' ) . '</strong>' ); ?></p><?php endif; ?>

<form method="post" action="<?php echo esc_url( admin_url('admin-post.php') ); ?>" id="tb-work-reminder-form">
<?php wp_nonce_field( 'tb_work_reminder' ); ?><input type="hidden" name="action" value="tb_work_reminder"><input type="hidden" name="year" value="<?php echo (int) $year; ?>">
<table class="widefat fixed striped tb-responsive-table">
    <thead><tr>
        <th style="width:34px"><?php if ( $n_open ): ?><input type="checkbox" id="tb-wr-all" title="<?php esc_attr_e('alle offenen auswählen','club-manager'); ?>"><?php endif; ?></th>
        <th><?php _e('Mitglied','club-manager'); ?></th>
        <th><?php _e('Kategorie','club-manager'); ?></th>
        <th><?php _e('Geleistet','club-manager'); ?></th>
        <th><?php _e('Pflicht','club-manager'); ?></th>
        <th><?php _e('Fehlend','club-manager'); ?></th>
        <th><?php _e('Nachzahlung','club-manager'); ?></th>
    </tr></thead>
    <tbody>
    <?php if ( ! $rows ): ?><tr><td colspan="7"><?php echo $wf === 'open' ? esc_html__('Niemand muss nachzahlen. 👍','club-manager') : esc_html__('Keine Mitglieder.','club-manager'); ?></td></tr><?php endif; ?>
    <?php foreach ( $rows as [ $m, $bal, $open ] ): ?>
    <tr class="<?php echo $open ? 'tb-row-warning' : ''; ?>">
        <td><?php if ( $open && is_email( $m->email ) ): ?><input type="checkbox" class="tb-wr-mid" name="mids[]" value="<?php echo (int) $m->id; ?>" <?php checked( $wf === 'open' && empty( $reminded[ $m->id ] ) ); ?>><?php elseif ( $open ): ?><span title="<?php esc_attr_e('keine E-Mail-Adresse','club-manager'); ?>">✉̸</span><?php endif; ?></td>
        <td data-label="<?php esc_attr_e('Mitglied','club-manager'); ?>"><?php echo esc_html($m->last_name.', '.$m->first_name); ?><br>
            <small style="color:#6b7280"><?php echo esc_html($m->member_number); ?><?php if ( ! empty( $reminded[ $m->id ] ) ): ?> · <span style="color:#b45309">✉ <?php printf( esc_html__('erinnert am %s','club-manager'), esc_html( date_i18n( 'd.m.Y', strtotime( $reminded[ $m->id ] ) ) ) ); ?></span><?php endif; ?></small></td>
        <td data-label="<?php esc_attr_e('Kategorie','club-manager'); ?>"><?php echo esc_html($m->category_name ?? '—'); ?></td>
        <td data-label="<?php esc_attr_e('Geleistet','club-manager'); ?>"><?php echo number_format($bal['done'],1,',','.'); ?> h</td>
        <td data-label="<?php esc_attr_e('Pflicht','club-manager'); ?>"><?php echo number_format($bal['required'],1,',','.'); ?> h</td>
        <td data-label="<?php esc_attr_e('Fehlend','club-manager'); ?>"><?php if($bal['missing']>0): ?><strong style="color:#991b1b"><?php echo number_format($bal['missing'],1,',','.'); ?> h</strong><?php else: ?>—<?php endif; ?></td>
        <td data-label="<?php esc_attr_e('Nachzahlung','club-manager'); ?>"><?php if($bal['penalty']>0): ?><strong style="color:#991b1b"><?php echo number_format($bal['penalty'],2,',','.'); ?> €</strong><?php else: ?>—<?php endif; ?></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
</table>

<?php if ( $n_open ): ?>
<details style="margin-top:16px;background:#f9f9f9;border:1px solid #ddd;border-radius:6px;padding:10px 16px" <?php echo $wf === 'open' ? 'open' : ''; ?>>
    <summary style="cursor:pointer;font-weight:600">✉ <?php _e('Erinnerung an die angekreuzten Mitglieder senden','club-manager'); ?> (<span id="tb-wr-count">0</span>)</summary>
    <?php if ( ! TB_Modules::enabled( 'email' ) ): ?><p style="color:#b32d2e"><?php _e('Für den Versand muss unter Verwaltung → Module „E-Mail an Mitglieder“ eingeschaltet sein.','club-manager'); ?></p><?php endif; ?>
    <p><label><?php _e('Frist für die Stunden','club-manager'); ?> <input type="date" name="deadline" value="<?php echo esc_attr( (string) TB_Database::get_setting( 'work_reminder_deadline_' . (int) $year, $year . '-12-31' ) ); ?>"></label></p>
    <p><label><?php _e('Betreff','club-manager'); ?><br><input type="text" name="subject" class="large-text" value="<?php echo esc_attr( (string) TB_Database::get_setting( 'work_reminder_subject', TB_Work_Reminder::default_subject() ) ); ?>"></label></p>
    <p><label><?php _e('Text','club-manager'); ?></label></p>
    <?php wp_editor( (string) TB_Database::get_setting( 'work_reminder_body', TB_Work_Reminder::default_body() ), 'tb_wr_body', [ 'textarea_name' => 'body', 'textarea_rows' => 9, 'media_buttons' => false ] ); ?>
    <p class="description"><?php _e('Platzhalter: {vorname}, {name}, {jahr}, {pflicht}, {geleistet}, {fehlend}, {betrag}, {frist} – werden für jedes Mitglied mit seinen eigenen Werten ersetzt. Jede Mail geht einzeln raus. Bereits erinnerte Mitglieder sind beim Öffnen nicht angekreuzt.','club-manager'); ?></p>
    <p style="display:flex;gap:8px;flex-wrap:wrap"><button class="button" name="test" value="1"><?php _e('Testmail an mich','club-manager'); ?></button>
        <button class="button button-primary" onclick="return confirm(<?php echo esc_attr( wp_json_encode( __('Erinnerung jetzt an die angekreuzten Mitglieder senden?','club-manager') ) ); ?>)"><?php _e('Erinnerung senden','club-manager'); ?></button></p>
</details>
<script>(function(){var all=document.getElementById('tb-wr-all'),boxes=[].slice.call(document.querySelectorAll('.tb-wr-mid')),c=document.getElementById('tb-wr-count');function n(){c.textContent=boxes.filter(function(b){return b.checked;}).length;}if(all)all.addEventListener('change',function(){boxes.forEach(function(b){b.checked=all.checked;});n();});boxes.forEach(function(b){b.addEventListener('change',n);});n();})();</script>
<?php endif; ?>
</form>

<?php elseif ($tab === 'categories'): ?>
<?php $categories = TB_Members::get_categories(false); ?>
<form method="post" action="<?php echo admin_url('admin-post.php'); ?>">
    <?php wp_nonce_field('tb_save_categories'); ?>
    <input type="hidden" name="action" value="tb_save_categories">
    <table class="widefat tb-responsive-table">
        <thead><tr>
            <th><?php _e('Name','club-manager'); ?></th>
            <th><?php _e('Alter von','club-manager'); ?></th>
            <th><?php _e('Alter bis','club-manager'); ?></th>
            <th><?php _e('Jahresbeitrag €','club-manager'); ?></th>
            <th><?php _e('Pflicht-Std.','club-manager'); ?> <?php echo $year; ?></th>
            <th><?php _e('Strafe €/Std.','club-manager'); ?></th>
            <th><?php _e('Zweitmitgl. Beitrag %','club-manager'); ?></th>
            <th><?php _e('Zweitmitgl. Std. %','club-manager'); ?></th>
            <th><?php _e('Halbe Std. ab Alter','club-manager'); ?></th>
            <th><?php _e('Erlass Std. ab Alter','club-manager'); ?></th>
            <th><?php _e('Aktiv','club-manager'); ?></th>
        </tr></thead>
        <tbody>
        <?php foreach ($categories as $c):
            global $wpdb;
            $req = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}tb_work_requirements WHERE category_id = %d AND year = %d ORDER BY id DESC LIMIT 1",
                $c->id, $year
            ));
            // PHP 8.5: safely extract values from potentially null $req
            $req_hours   = $req ? (string)($req->required_hours   ?? '0') : '0';
            $req_penalty = $req ? (string)($req->penalty_per_hour ?? '0') : '0';
            $age_from    = (string)($c->age_from ?? '');
            $age_to      = (string)($c->age_to   ?? '');
            $dual_fee    = (string)($c->dual_membership_fee_discount ?? '0');
            $dual_hours  = (string)($c->dual_membership_hours_discount ?? '0');
            $halve_age   = (string)($c->work_hours_halve_age ?? '');
            $waive_age   = (string)($c->work_hours_waive_age ?? '');
        ?>
        <tr>
            <td data-label="<?php esc_attr_e('Name','club-manager'); ?>"><input type="text"   name="cat[<?php echo $c->id; ?>][name]"        value="<?php echo esc_attr($c->name); ?>"      class="regular-text"></td>
            <td data-label="<?php esc_attr_e('Alter von','club-manager'); ?>"><input type="number" name="cat[<?php echo $c->id; ?>][age_from]"    value="<?php echo esc_attr($age_from); ?>"      style="width:60px" min="0" max="120"></td>
            <td data-label="<?php esc_attr_e('Alter bis','club-manager'); ?>"><input type="number" name="cat[<?php echo $c->id; ?>][age_to]"      value="<?php echo esc_attr($age_to); ?>"        style="width:60px" min="0" max="120"></td>
            <td data-label="<?php esc_attr_e('Jahresbeitrag €','club-manager'); ?>"><input type="number" name="cat[<?php echo $c->id; ?>][annual_fee]"  value="<?php echo esc_attr((string)$c->annual_fee); ?>" step="0.01" min="0" style="width:100px"></td>
            <td data-label="<?php esc_attr_e('Pflicht-Std.','club-manager'); ?>"><input type="number" name="req[<?php echo $c->id; ?>][required_hours]"   value="<?php echo esc_attr($req_hours); ?>"   step="0.5"  min="0" style="width:70px"></td>
            <td data-label="<?php esc_attr_e('Strafe €/Std.','club-manager'); ?>"><input type="number" name="req[<?php echo $c->id; ?>][penalty_per_hour]" value="<?php echo esc_attr($req_penalty); ?>" step="0.50" min="0" style="width:80px"></td>
            <td data-label="<?php esc_attr_e('Zweitmitgl. Beitrag %','club-manager'); ?>"><input type="number" name="cat[<?php echo $c->id; ?>][dual_membership_fee_discount]" value="<?php echo esc_attr($dual_fee); ?>" step="1" min="0" max="100" style="width:70px"></td>
            <td data-label="<?php esc_attr_e('Zweitmitgl. Std. %','club-manager'); ?>"><input type="number" name="cat[<?php echo $c->id; ?>][dual_membership_hours_discount]" value="<?php echo esc_attr($dual_hours); ?>" step="1" min="0" max="100" style="width:70px"></td>
            <td data-label="<?php esc_attr_e('Halbe Std. ab Alter','club-manager'); ?>"><input type="number" name="cat[<?php echo $c->id; ?>][work_hours_halve_age]" value="<?php echo esc_attr($halve_age); ?>" min="0" max="120" style="width:70px" placeholder="–"></td>
            <td data-label="<?php esc_attr_e('Erlass Std. ab Alter','club-manager'); ?>"><input type="number" name="cat[<?php echo $c->id; ?>][work_hours_waive_age]" value="<?php echo esc_attr($waive_age); ?>" min="0" max="120" style="width:70px" placeholder="–"></td>
            <td data-label="<?php esc_attr_e('Aktiv','club-manager'); ?>"><input type="checkbox" name="cat[<?php echo $c->id; ?>][is_active]" value="1" <?php checked($c->is_active, 1); ?>></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php
    $tb_zero = [];
    foreach ( $categories as $c ) {
        if ( empty( $c->is_active ) ) continue;
        $r = $wpdb->get_row( $wpdb->prepare( "SELECT required_hours, penalty_per_hour FROM {$wpdb->prefix}tb_work_requirements WHERE category_id = %d AND year = %d ORDER BY id DESC LIMIT 1", $c->id, $year ) );
        if ( $r && (float) $r->required_hours > 0 && (float) $r->penalty_per_hour <= 0 ) $tb_zero[] = $c->name;
    }
    if ( $tb_zero ): ?>
    <div class="notice notice-warning inline tb-no-toast"><p>⚠ <?php printf( esc_html__('Pflichtstunden, aber 0 € je Stunde: %s. Für diese Kategorien wird bei fehlenden Stunden keine Nachzahlung berechnet. Bitte „Strafe €/Std.“ eintragen.','club-manager'), '<strong>' . esc_html( implode( ', ', $tb_zero ) ) . '</strong>' ); ?></p></div>
    <?php endif; ?>
    <p class="description" style="max-width:700px">
        <?php _e('"Zweitmitgl." = Rabatt für Mitglieder, die bereits in einem anderen Verein Mitglied sind (Häkchen "Zweitmitgliedschaft" beim jeweiligen Mitglied). "Halbe/Erlass Std. ab Alter" bezieht sich auf das Alter zum Jahresende – leer lassen, wenn für diese Kategorie keine Alters-Ermäßigung gelten soll.','club-manager'); ?>
    </p>
    <p>
        <?php submit_button(__('Tarife speichern','club-manager'), 'primary', 'submit', false); ?>
        <input type="hidden" name="year" value="<?php echo $year; ?>">
    </p>
</form>

<!-- Neue Kategorie -->
<h3><?php _e('Neue Kategorie','club-manager'); ?></h3>
<form method="post" action="<?php echo admin_url('admin-post.php'); ?>" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end">
    <?php wp_nonce_field('tb_add_category'); ?>
    <input type="hidden" name="action" value="tb_add_category">
    <div><label><?php _e('Name','club-manager'); ?><br><input type="text" name="name" required class="regular-text"></label></div>
    <div><label><?php _e('Alter von','club-manager'); ?><br><input type="number" name="age_from" style="width:70px"></label></div>
    <div><label><?php _e('Alter bis','club-manager'); ?><br><input type="number" name="age_to" style="width:70px"></label></div>
    <div><label><?php _e('Jahresbeitrag €','club-manager'); ?><br><input type="number" name="annual_fee" step="0.01" min="0" value="0" style="width:100px"></label></div>
    <button type="submit" class="button button-primary"><?php _e('Hinzufügen','club-manager'); ?></button>
</form>

<?php elseif ($tab === 'sepa_archiv'): ?>
<?php if ( ! empty( $_GET['sepa_msg'] ) ): ?><div class="notice notice-success is-dismissible"><p><?php echo esc_html( urldecode( (string) $_GET['sepa_msg'] ) ); ?></p></div><?php endif; ?>
<?php if ( current_user_can('manage_options') && TB_Modules::enabled('fees') ): $tb_cp = TB_Members::sepa_creditor_problems(); ?>
<details style="background:#f9f9f9;border:1px solid #ddd;border-radius:8px;padding:10px 16px;margin:0 0 18px;max-width:900px" <?php echo ! empty( $_GET['sepa_test_error'] ) ? 'open' : ''; ?>>
    <summary style="cursor:pointer;font-weight:600">🧪 <?php _e('Testlastschrift für die Bank erzeugen','club-manager'); ?></summary>
    <p class="description"><?php _e('Erzeugt eine Lastschriftdatei mit genau einer Buchung über einen kleinen Betrag – im selben Format wie der echte Beitragseinzug. So lässt sich vor dem ersten echten Einzug prüfen, ob die Bank die Datei annimmt. Die Datei wird nicht im SEPA-Archiv gespeichert, verändert keine Beiträge, und die IBAN wird nicht gespeichert. Am besten mit dem eigenen Konto testen (eigenes Einverständnis als Mandat); den Lastschrifteinzug muss die Bank für das Vereinskonto freigeschaltet haben.','club-manager'); ?></p>
    <?php if ( ! empty( $_GET['sepa_test_error'] ) ): ?><div class="notice notice-error inline"><p><?php echo esc_html( urldecode( (string) $_GET['sepa_test_error'] ) ); ?></p></div><?php endif; ?>
    <?php if ( $tb_cp ): ?><div class="notice notice-warning inline"><p><?php echo esc_html( __('Für Lastschriften fehlen noch Angaben des Vereins (Einstellungen → SEPA):','club-manager') . ' ' . implode( ', ', $tb_cp ) ); ?></p></div><?php else: ?>
    <p class="description">✓ <?php printf( esc_html__('Zahlungsempfänger: %1$s · Gläubiger-ID %2$s · Vereinskonto %3$s','club-manager'), esc_html( TB_Database::get_setting('sepa_creditor_name','') ), esc_html( TB_Database::get_setting('sepa_creditor_id','') ), esc_html( substr( preg_replace('/\s+/','',(string) TB_Database::get_setting('sepa_creditor_iban','')), 0, 4 ) . ' … ' . substr( preg_replace('/\s+/','',(string) TB_Database::get_setting('sepa_creditor_iban','')), -4 ) ) ); ?></p><?php endif; ?>
    <form method="post" action="<?php echo esc_url( admin_url('admin-post.php') ); ?>">
        <?php wp_nonce_field('tb_sepa_test'); ?><input type="hidden" name="action" value="tb_export_sepa_test">
        <table class="form-table" role="presentation" style="margin:0">
            <tr><th><?php _e('Kontoinhaber','club-manager'); ?></th><td><input type="text" name="name" class="regular-text" required maxlength="70"></td></tr>
            <tr><th><?php _e('IBAN','club-manager'); ?></th><td><input type="text" name="iban" class="regular-text" required autocomplete="off" placeholder="DE00 0000 0000 0000 0000 00"> <span class="description"><?php _e('wird nur für diese Datei verwendet, nicht gespeichert','club-manager'); ?></span></td></tr>
            <tr><th><?php _e('BIC (optional)','club-manager'); ?></th><td><input type="text" name="bic" style="width:140px" autocomplete="off"></td></tr>
            <tr><th><?php _e('Betrag','club-manager'); ?></th><td><input type="text" name="amount" value="0,01" style="width:80px" inputmode="decimal"> € <span class="description"><?php _e('0,01 bis 10,00 €','club-manager'); ?></span></td></tr>
            <tr><th><?php _e('Fälligkeitsdatum','club-manager'); ?></th><td><input type="date" name="exec_date" value="<?php echo esc_attr( date( 'Y-m-d', strtotime( '+5 days', current_time( 'timestamp' ) ) ) ); ?>" min="<?php echo esc_attr( date( 'Y-m-d', strtotime( '+1 day', current_time( 'timestamp' ) ) ) ); ?>"></td></tr>
            <tr><th><?php _e('Dateiformat','club-manager'); ?></th><td><select name="format"><option value="001.08" <?php selected( TB_Members::sepa_format(), '001.08' ); ?>>pain.008.001.08 <?php _e('(aktuell)','club-manager'); ?></option><option value="003.02" <?php selected( TB_Members::sepa_format(), '003.02' ); ?>>pain.008.003.02 <?php _e('(älter)','club-manager'); ?></option></select>
                <span class="description"><?php _e('vorausgewählt ist das Format aus den Einstellungen – zum Ausprobieren umschaltbar','club-manager'); ?></span></td></tr>
            <tr><th><?php _e('Lastschriftart','club-manager'); ?></th><td><select name="seq"><option value="RCUR"><?php _e('wiederkehrend (RCUR) – wie beim Beitragseinzug','club-manager'); ?></option><option value="OOFF"><?php _e('einmalig (OOFF)','club-manager'); ?></option><option value="FRST"><?php _e('erste von mehreren (FRST)','club-manager'); ?></option></select></td></tr>
            <tr><th><?php _e('Mandatsreferenz','club-manager'); ?></th><td><input type="text" name="mandate" value="<?php echo esc_attr( 'TEST-' . current_time( 'Ymd' ) ); ?>" maxlength="35" style="width:200px"> <?php _e('erteilt am','club-manager'); ?> <input type="date" name="signed" value="<?php echo esc_attr( current_time( 'Y-m-d' ) ); ?>"></td></tr>
            <tr><th><?php _e('Verwendungszweck','club-manager'); ?></th><td><input type="text" name="purpose" class="large-text" maxlength="140" value="<?php echo esc_attr( 'Test SEPA-Lastschrift ' . TB_Database::get_setting( 'sepa_creditor_name', get_bloginfo( 'name' ) ) ); ?>"></td></tr>
        </table>
        <p><button class="button button-primary" <?php disabled( (bool) $tb_cp ); ?>>⬇ <?php _e('Testdatei herunterladen','club-manager'); ?></button></p>
    </form>
</details>
<?php endif; ?>

<?php
$exports_beitrag       = TB_Members::get_sepa_exports('beitrag');
$exports_arbeitsstunden = TB_Members::get_sepa_exports('arbeitsstunden');
$detail_id   = absint($_GET['export_id'] ?? 0);
$detail_type = sanitize_text_field($_GET['export_type'] ?? '');
?>
<p class="description"><?php _e('Übersicht aller bisher erzeugten SEPA-Exports. Über "Details" lässt sich pro Export nachvollziehen, welche Mitglieder/Beträge enthalten waren und welchen Status (offen/bezahlt) die zugehörigen Datensätze aktuell haben.','club-manager'); ?></p>

<?php if ( $detail_id && $detail_type ): ?>
    <?php $detail_records = TB_Members::get_sepa_export_detail($detail_id, $detail_type); ?>
    <p><a href="<?php echo admin_url("admin.php?page=tennis-fees&tab=sepa_archiv&year=$year"); ?>" class="button">&larr; <?php _e('Zurück zur Übersicht','club-manager'); ?></a></p>
    <h3><?php printf(__('Export #%d – %s','club-manager'), $detail_id, $detail_type === 'arbeitsstunden' ? __('Arbeitsstunden','club-manager') : __('Jahresbeitrag','club-manager')); ?></h3>
    <?php global $wpdb; $tb_ex = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}tb_sepa_exports WHERE id = %d", $detail_id ) ); ?>
    <?php if ( $tb_ex && current_user_can('manage_options') ): ?>
    <?php if ( $tb_ex->withdrawn_at ): ?><p style="color:#b45309"><?php printf( esc_html__('Zurückgenommen am %s – die Posten waren danach wieder frei für einen neuen Export.','club-manager'), esc_html( date_i18n( 'd.m.Y H:i', strtotime( $tb_ex->withdrawn_at ) ) ) ); ?></p>
    <?php else: ?>
    <p style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
        <a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=tb_sepa_redownload&export_id=' . (int) $tb_ex->id ), 'tb_export' ) ); ?>">⬇ <?php _e('Datei erneut herunterladen','club-manager'); ?></a>
        <?php foreach ( [ '001.08' => 'pain.008.001.08 (neu)', '003.02' => 'pain.008.003.02 (alt, DK)' ] as $tb_f => $tb_fl ): ?>
        <a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=tb_sepa_redownload&export_id=' . (int) $tb_ex->id . '&format=' . $tb_f ), 'tb_export' ) ); ?>">⬇ <?php echo esc_html( $tb_fl ); ?></a>
        <?php endforeach; ?>
        <form method="post" action="<?php echo esc_url( admin_url('admin-post.php') ); ?>" style="display:inline" onsubmit="return confirm(<?php echo esc_attr( wp_json_encode( __('Export zurücknehmen? Nur tun, wenn die Bank die Datei NICHT ausgeführt hat (z. B. abgelehnt). Die Posten werden wieder frei und können neu exportiert werden.','club-manager') ) ); ?>)"><?php wp_nonce_field( 'tb_sepa_withdraw_' . (int) $tb_ex->id ); ?><input type="hidden" name="action" value="tb_sepa_withdraw"><input type="hidden" name="export_id" value="<?php echo (int) $tb_ex->id; ?>"><input type="hidden" name="year" value="<?php echo (int) $year; ?>"><button class="button"><?php _e('Export zurücknehmen (Bank hat abgelehnt)','club-manager'); ?></button></form>
        <span class="description"><?php printf( esc_html__('Nachrichten-ID %s – beim erneuten Herunterladen gleich, damit die Bank eine doppelt eingereichte Datei erkennt.','club-manager'), '<code>' . esc_html( $tb_ex->message_id ) . '</code>' ); ?></span></p>
    <?php endif; endif; ?>
    <table class="widefat fixed striped tb-responsive-table">
        <thead><tr>
            <th><?php _e('Mitgl.-Nr.','club-manager'); ?></th>
            <th><?php _e('Name','club-manager'); ?></th>
            <th><?php _e('Betrag','club-manager'); ?></th>
            <th><?php _e('Status jetzt','club-manager'); ?></th>
        </tr></thead>
        <tbody>
        <?php foreach ($detail_records as $r): ?>
        <tr>
            <td data-label="Nr."><?php echo esc_html($r->member_number); ?></td>
            <td data-label="<?php esc_attr_e('Name','club-manager'); ?>"><?php echo esc_html($r->member_name); ?></td>
            <td data-label="<?php esc_attr_e('Betrag','club-manager'); ?>"><?php echo number_format((float)$r->amount, 2, ',', '.'); ?> €</td>
            <td data-label="<?php esc_attr_e('Status','club-manager'); ?>"><?php echo esc_html( TB_Labels::status( $r->status ) ); ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$detail_records): ?>
        <tr><td colspan="4"><?php _e('Keine Datensätze gefunden.','club-manager'); ?></td></tr>
        <?php endif; ?>
        </tbody>
    </table>
<?php else: ?>

<h3><?php _e('Jahresbeitrag','club-manager'); ?></h3>
<table class="widefat fixed striped tb-responsive-table">
    <thead><tr>
        <th><?php _e('Datum','club-manager'); ?></th>
        <th><?php _e('Jahr','club-manager'); ?></th>
        <th><?php _e('Nachrichten-ID','club-manager'); ?></th>
        <th><?php _e('Anzahl','club-manager'); ?></th>
        <th><?php _e('Summe','club-manager'); ?></th>
        <th></th>
    </tr></thead>
    <tbody>
    <?php foreach ($exports_beitrag as $e): ?>
    <tr>
        <td data-label="<?php esc_attr_e('Datum','club-manager'); ?>"><?php echo esc_html($e->exported_at); ?></td>
        <td data-label="<?php esc_attr_e('Jahr','club-manager'); ?>"><?php echo esc_html($e->year); ?></td>
        <td data-label="<?php esc_attr_e('Nachrichten-ID','club-manager'); ?>"><?php echo esc_html($e->message_id); ?></td>
        <td data-label="<?php esc_attr_e('Anzahl','club-manager'); ?>"><?php echo (int)$e->record_count; ?></td>
        <td data-label="<?php esc_attr_e('Summe','club-manager'); ?>"><?php echo number_format((float)$e->total_amount, 2, ',', '.'); ?> €</td>
        <td data-label=""><a href="<?php echo admin_url("admin.php?page=tennis-fees&tab=sepa_archiv&year=$year&export_id={$e->id}&export_type=beitrag"); ?>"><?php _e('Details','club-manager'); ?></a><?php if ( ! empty( $e->withdrawn_at ) ): ?> <span style="color:#b45309;font-size:12px"><?php _e('zurückgenommen','club-manager'); ?></span><?php endif; ?></td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$exports_beitrag): ?>
    <tr><td colspan="6"><?php _e('Noch keine Exports.','club-manager'); ?></td></tr>
    <?php endif; ?>
    </tbody>
</table>

<h3 style="margin-top:30px"><?php _e('Arbeitsstunden','club-manager'); ?></h3>
<table class="widefat fixed striped tb-responsive-table">
    <thead><tr>
        <th><?php _e('Datum','club-manager'); ?></th>
        <th><?php _e('Jahr','club-manager'); ?></th>
        <th><?php _e('Nachrichten-ID','club-manager'); ?></th>
        <th><?php _e('Anzahl','club-manager'); ?></th>
        <th><?php _e('Summe','club-manager'); ?></th>
        <th></th>
    </tr></thead>
    <tbody>
    <?php foreach ($exports_arbeitsstunden as $e): ?>
    <tr>
        <td data-label="<?php esc_attr_e('Datum','club-manager'); ?>"><?php echo esc_html($e->exported_at); ?></td>
        <td data-label="<?php esc_attr_e('Jahr','club-manager'); ?>"><?php echo esc_html($e->year); ?></td>
        <td data-label="<?php esc_attr_e('Nachrichten-ID','club-manager'); ?>"><?php echo esc_html($e->message_id); ?></td>
        <td data-label="<?php esc_attr_e('Anzahl','club-manager'); ?>"><?php echo (int)$e->record_count; ?></td>
        <td data-label="<?php esc_attr_e('Summe','club-manager'); ?>"><?php echo number_format((float)$e->total_amount, 2, ',', '.'); ?> €</td>
        <td data-label=""><a href="<?php echo admin_url("admin.php?page=tennis-fees&tab=sepa_archiv&year=$year&export_id={$e->id}&export_type=arbeitsstunden"); ?>"><?php _e('Details','club-manager'); ?></a><?php if ( ! empty( $e->withdrawn_at ) ): ?> <span style="color:#b45309;font-size:12px"><?php _e('zurückgenommen','club-manager'); ?></span><?php endif; ?></td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$exports_arbeitsstunden): ?>
    <tr><td colspan="6"><?php _e('Noch keine Exports.','club-manager'); ?></td></tr>
    <?php endif; ?>
    </tbody>
</table>
<?php endif; ?>

<?php endif; ?>

<style>
.tb-stat-card{background:#f0fdf4;border:1px solid #d1fae5;border-radius:6px;padding:10px 16px;font-size:13px}
.tb-row-warning td{background:#fff7ed!important}
</style>
</div>

