<?php if ( ! defined('ABSPATH') ) exit; ?>
<div class="wrap tb-admin">
<h1><?php _e('Wiederkehrende Buchungen', 'club-manager'); ?></h1>

<?php if ( isset($_GET['created']) ): ?>
<div class="notice notice-success is-dismissible"><p><?php printf(__('%d Buchungen wurden erstellt.','club-manager'), absint($_GET['created'])); ?></p></div>
<?php endif; ?>
<?php if ( isset($_GET['updated']) ): ?>
<div class="notice notice-success is-dismissible"><p><?php printf(__('Serie aktualisiert, %d Buchungen neu generiert.','club-manager'), absint($_GET['updated'])); ?></p></div>
<?php endif; ?>
<?php if ( isset($_GET['deleted']) ): ?>
<div class="notice notice-success is-dismissible"><p><?php _e('Serie und alle zugehörigen Buchungen wurden endgültig gelöscht.','club-manager'); ?></p></div>
<?php endif; ?>
<?php if ( isset($_GET['recalculated']) ): ?>
<div class="notice notice-success is-dismissible"><p><?php printf(__('%d Buchungen wurden preislich aktualisiert.','club-manager'), absint($_GET['recalculated'])); ?></p></div>
<?php endif; ?>

<?php
$can_manage_all_recurring = TB_Roles::user_can('tb_manage_bookings');
$can_manage_own_recurring = TB_Roles::user_can('tb_manage_own_recurring');
$current_helper_id = get_current_user_id();
?>

<?php if ( $can_manage_all_recurring || $can_manage_own_recurring ): ?>
<!-- ── Neue Serie anlegen / Serie bearbeiten ────────────────────────────────── -->
<div style="background:#f9f9f9;border:1px solid #ddd;border-radius:6px;padding:20px;margin-bottom:28px">
<h2 style="margin-top:0"><?php echo $edit_series ? sprintf(__('Serie bearbeiten: %s (%s)','club-manager'), esc_html($fv->title), esc_html(implode(', ', $fv->all_court_names))) : __('Neue Serie anlegen (z.B. Training)', 'club-manager'); ?></h2>
<?php if ( $edit_series ): ?>
<p class="description"><?php _e('Änderungen gelten für ALLE oben genannten Plätze gemeinsam und ersetzen alle noch nicht vergangenen Einzeltermine durch neu generierte gemäß der aktualisierten Einstellungen. Bereits vergangene Termine bleiben unangetastet.','club-manager'); ?></p>
<?php endif; ?>
<form method="post" action="<?php echo admin_url('admin-post.php'); ?>">
    <?php if ( $edit_series ): ?>
        <?php wp_nonce_field('tb_update_recurring'); ?>
        <input type="hidden" name="action" value="tb_update_recurring">
        <input type="hidden" name="series_ids" value="<?php echo esc_attr(implode(',', $edit_ids)); ?>">
    <?php else: ?>
        <?php wp_nonce_field('tb_create_recurring'); ?>
        <input type="hidden" name="action" value="tb_create_recurring">
    <?php endif; ?>

    <table class="form-table" style="margin:0">
        <tr>
            <th><?php _e('Titel', 'club-manager'); ?></th>
            <td><input type="text" name="title" class="regular-text" required placeholder="z.B. Damentraining Gruppe A" value="<?php echo esc_attr($fv->title ?? ''); ?>"></td>
        </tr>
        <tr>
            <th><?php _e('Plätze / Ressourcen', 'club-manager'); ?></th>
            <td>
                <?php if ( $edit_series ): ?>
                <strong><?php echo esc_html(implode(', ', $fv->all_court_names)); ?></strong>
                <p class="description"><?php _e('Die Plätze einer bestehenden Serie können nicht geändert werden – bitte stattdessen stornieren und neu anlegen, falls die falschen Plätze gewählt wurden.','club-manager'); ?></p>
                <?php else: ?>
                <div style="display:flex;flex-wrap:wrap;gap:6px 16px;padding:8px;background:#f9f9f9;border:1px solid #ddd;border-radius:4px;max-width:500px">
                    <label style="font-size:13px;display:flex;align-items:center;gap:5px;cursor:pointer;width:100%;margin-bottom:4px;font-weight:600">
                        <input type="checkbox" id="tb-rec-court-all"
                            onchange="document.querySelectorAll('.tb-rec-court-cb').forEach(cb=>cb.checked=this.checked)">
                        <em><?php _e('Alle auswählen','club-manager'); ?></em>
                    </label>
                    <?php foreach ($courts as $c): ?>
                    <label style="font-size:13px;display:flex;align-items:center;gap:5px;cursor:pointer;min-width:120px">
                        <input type="checkbox" name="court_ids[]" value="<?php echo $c->id; ?>"
                            class="tb-rec-court-cb" <?php checked(in_array((int) $c->id, $draft_court_ids ?? [], true)); ?>
                            onchange="document.getElementById('tb-rec-court-all').checked=[...document.querySelectorAll('.tb-rec-court-cb')].every(cb=>cb.checked)">
                        <span style="width:10px;height:10px;border-radius:50%;background:<?php echo esc_attr($c->color ?? '#2D6A3F'); ?>;display:inline-block;flex-shrink:0"></span>
                        <?php echo esc_html($c->name); ?>
                        <span style="color:#999;font-size:11px">(<?php echo number_format($c->price_per_hour,2,',','.'); ?> €/h)</span>
                    </label>
                    <?php endforeach; ?>
                </div>
                <p class="description"><?php _e('Für jeden ausgewählten Platz wird eine separate Buchungsserie angelegt.','club-manager'); ?></p>
                <?php endif; ?>
            </td>
        </tr>
        <tr>
            <th><?php _e('Wochentage', 'club-manager'); ?> *</th>
            <td>
                <?php
                $day_labels = [1=>'Mo',2=>'Di',3=>'Mi',4=>'Do',5=>'Fr',6=>'Sa',7=>'So'];
                $edit_days  = $fv ? array_map('intval', array_filter(explode(',', (string) ($fv->days_of_week ?? '')), 'strlen')) : [];
                foreach ($day_labels as $num => $label):
                ?>
                <label style="margin-right:12px">
                    <input type="checkbox" name="days_of_week[]" value="<?php echo $num; ?>" class="tb-rec-day-cb" <?php checked(in_array($num, $edit_days, true)); ?>>
                    <?php echo $label; ?>
                </label>
                <?php endforeach; ?>
                <p class="description"><?php _e('Mindestens ein Wochentag ist Pflicht – ohne Auswahl werden keine Einzeltermine erzeugt.','club-manager'); ?></p>
            </td>
        </tr>
        <tr>
            <th><?php _e('Ausnahmetermine', 'club-manager'); ?></th>
            <td>
                <div style="display:flex;gap:6px;align-items:center;margin-bottom:8px;flex-wrap:wrap">
                    <input type="date" id="tb-rec-exclude-input" style="width:auto">
                    <button type="button" class="button" onclick="tbAddExcludedDate()">+ <?php _e('Datum hinzufügen','club-manager'); ?></button>
                </div>
                <div style="display:flex;gap:6px;align-items:center;margin-bottom:8px;flex-wrap:wrap">
                    <span style="font-size:13px"><?php _e('Zeitraum:','club-manager'); ?></span>
                    <input type="date" id="tb-rec-exclude-from" style="width:auto" aria-label="<?php esc_attr_e('Zeitraum von','club-manager'); ?>">
                    <span>–</span>
                    <input type="date" id="tb-rec-exclude-to" style="width:auto" aria-label="<?php esc_attr_e('Zeitraum bis','club-manager'); ?>">
                    <button type="button" class="button" onclick="tbAddExcludedRange()">+ <?php _e('Zeitraum hinzufügen','club-manager'); ?></button>
                </div>
                <div id="tb-rec-exclude-list" style="display:flex;flex-wrap:wrap;gap:6px;margin-bottom:6px"></div>
                <input type="hidden" name="excluded_dates" id="tb-rec-exclude-hidden" value="<?php echo esc_attr($fv->excluded_dates ?? ''); ?>">
                <p class="description"><?php _e('An diesen Tagen entfällt der Termin (z.B. weil an einem sonst regulären Trainingstag ein Turnier stattfindet). Einzelne Tage oder ein ganzer Zeitraum (z.B. Sommerpause, beide Grenzen einschließlich) sind möglich. Bereits vorhandene Buchungen im Zeitraum werden beim Speichern entfernt.','club-manager'); ?></p>
            </td>
        </tr>
        <tr>
            <th><?php _e('Uhrzeit', 'club-manager'); ?></th>
            <td>
                <input type="time" name="start_time" required value="<?php echo esc_attr($fv->start_time ?? '09:00'); ?>">
                &nbsp;bis&nbsp;
                <input type="time" name="end_time" required value="<?php echo esc_attr($fv->end_time ?? '10:00'); ?>">
            </td>
        </tr>
        <tr>
            <th><?php _e('Zeitraum', 'club-manager'); ?></th>
            <td>
                <label><?php _e('Von','club-manager'); ?>
                    <input type="date" name="date_start" required value="<?php echo esc_attr($fv->date_start ?? date('Y-m-d')); ?>">
                </label>
                &nbsp;
                <label><?php _e('Bis (leer = 1 Jahr)','club-manager'); ?>
                    <input type="date" name="date_end" value="<?php echo esc_attr($fv->date_end ?? ''); ?>">
                </label>
            </td>
        </tr>
        <tr>
            <th><?php _e('Mitglied (optional)', 'club-manager'); ?></th>
            <td>
                <?php
                $members = TB_Members::get_list(['status'=>'active','limit'=>999]);
                ?>
                <select name="member_id">
                    <option value=""><?php _e('— kein Mitglied —','club-manager'); ?></option>
                    <?php foreach ($members as $m): ?>
                    <option value="<?php echo $m->id; ?>" <?php selected($fv->member_id ?? 0, $m->id); ?>><?php echo esc_html($m->last_name.', '.$m->first_name); ?></option>
                    <?php endforeach; ?>
                </select>
            </td>
        </tr>
        <tr>
            <th><?php _e('Art', 'club-manager'); ?></th>
            <td>
                <?php $ev_type = $fv->event_type ?? ''; ?>
                <select name="event_type">
                    <option value=""         <?php selected($ev_type, ''); ?>><?php _e('Automatisch (anhand Anzahl Plätze)','club-manager'); ?></option>
                    <option value="training" <?php selected($ev_type, 'training'); ?>>🔵 <?php _e('Training','club-manager'); ?></option>
                    <option value="event"    <?php selected($ev_type, 'event'); ?>>🟣 <?php _e('Veranstaltung','club-manager'); ?></option>
                </select>
                <p class="description"><?php _e('Bestimmt Farbe/Legende im öffentlichen Kalender. "Automatisch" färbt Termine über mehrere Plätze gleichzeitig lila ("Veranstaltung") und Termine auf nur einem Platz cyan ("Training") – hier lässt sich das für z.B. ein platzübergreifendes Training explizit auf "Training" umstellen.','club-manager'); ?></p>
            </td>
        </tr>
        <tr>
            <th><?php _e('Ausrichtungsgebühr €/Tag', 'club-manager'); ?></th>
            <td><input type="number" name="hosting_fee_per_day" value="<?php echo esc_attr($fv->hosting_fee_per_day ?? TB_Database::get_setting('default_hosting_fee_per_day', '50')); ?>" step="1" min="0" class="small-text">
                <p class="description"><?php _e('Gebühr pro Tag für den Turnier-Veranstalter (z.B. 50 € Ausrichtungsgebühr an einem 4-tägigen Turnier = 200 €). 0 = kostenlos. Voreingestellt mit dem Standardwert aus den Einstellungen, hier pro Serie frei anpassbar. Erscheint bei > 0 im öffentlichen Kalender-Popup; die tatsächliche Bezahlung läuft manuell (z.B. bar/Überweisung), nicht über eine Online-Zahlung.','club-manager'); ?></p>
            </td>
        </tr>
        <tr>
            <th><?php _e('Privatveranstaltung', 'club-manager'); ?></th>
            <td>
                <label><input type="hidden" name="is_private_event" value="0">
                    <input type="checkbox" name="is_private_event" value="1" <?php checked($fv->is_private_event ?? 0, 1); ?>>
                    <?php _e('Als private Feier kennzeichnen','club-manager'); ?>
                </label>
                <p class="description"><?php _e('Im öffentlichen Kalender erscheint dann bei allen aus dieser Serie erzeugten Terminen nur "Private Feier" statt Name/Details.','club-manager'); ?></p>
            </td>
        </tr>
        <tr>
            <th><?php _e('Link', 'club-manager'); ?></th>
            <td><input type="url" name="link_url" class="regular-text" placeholder="https://www.tennis.de/…" value="<?php echo esc_attr($fv->link_url ?? ''); ?>">
                <p class="description"><?php _e('Optional: Link zum offiziellen Turniereintrag (z.B. auf tennis.de). Wird im öffentlichen Kalender beim Termin angezeigt – anders als Notizen, die nur intern sichtbar bleiben.','club-manager'); ?></p>
            </td>
        </tr>
        <tr>
            <th><?php _e('Notizen', 'club-manager'); ?></th>
            <td><textarea name="notes" rows="2" class="large-text"><?php echo esc_textarea($fv->notes ?? ''); ?></textarea>
                <p class="description"><?php _e('Nur intern sichtbar (Backend), erscheint nicht im öffentlichen Kalender.','club-manager'); ?></p>
            </td>
        </tr>
    </table>
    <?php submit_button( $edit_series ? __('Serie speichern & Termine neu generieren', 'club-manager') : __('Serie anlegen & Buchungen generieren', 'club-manager'), 'primary', 'submit', false ); ?>
    <?php if ( $edit_series ): ?>
        <a href="<?php echo admin_url('admin.php?page=tennis-recurring'); ?>" class="button"><?php _e('Abbrechen','club-manager'); ?></a>
    <?php endif; ?>
</form>
</div>
<script>
function tbGetExcludedDates() {
    const raw = document.getElementById('tb-rec-exclude-hidden').value;
    return raw ? raw.split(',').map(s => s.trim()).filter(Boolean) : [];
}
function tbRenderExcludedDates() {
    const dates = tbGetExcludedDates();
    const list = document.getElementById('tb-rec-exclude-list');
    list.innerHTML = '';
    const fmt = x => x.split('-').reverse().join('.');
    dates.forEach(function(d) {
        const isRange = d.includes('..');
        const label = isRange ? d.split('..').map(fmt).join(' – ') : fmt(d);
        const chip = document.createElement('span');
        chip.style.cssText = 'display:inline-flex;align-items:center;gap:6px;background:' + (isRange ? '#ffedd5;color:#9a3412' : '#fee2e2;color:#991b1b') + ';padding:3px 10px;border-radius:14px;font-size:12px';
        chip.innerHTML = (isRange ? '🗓 ' : '📅 ') + label + ' <button type="button" style="border:none;background:none;color:inherit;cursor:pointer;font-weight:700;padding:0" title="<?php echo esc_js(__('Entfernen','club-manager')); ?>">✕</button>';
        chip.querySelector('button').addEventListener('click', function() { tbRemoveExcludedDate(d); });
        list.appendChild(chip);
    });
}
function tbAddExcludedDate() {
    const input = document.getElementById('tb-rec-exclude-input');
    if (!input.value) return;
    const dates = tbGetExcludedDates();
    if (!dates.includes(input.value)) {
        dates.push(input.value);
        dates.sort();
        document.getElementById('tb-rec-exclude-hidden').value = dates.join(',');
        tbRenderExcludedDates();
    }
    input.value = '';
}
function tbAddExcludedRange() {
    const from = document.getElementById('tb-rec-exclude-from');
    const to   = document.getElementById('tb-rec-exclude-to');
    if (!from.value || !to.value) { alert('<?php echo esc_js(__('Bitte Start- und Enddatum des Zeitraums angeben.','club-manager')); ?>'); return; }
    let a = from.value, b = to.value;
    if (a > b) [a, b] = [b, a];
    const token = a === b ? a : a + '..' + b;
    const dates = tbGetExcludedDates();
    if (!dates.includes(token)) {
        dates.push(token);
        dates.sort();
        document.getElementById('tb-rec-exclude-hidden').value = dates.join(',');
        tbRenderExcludedDates();
    }
    from.value = ''; to.value = '';
}
function tbRemoveExcludedDate(d) {
    const dates = tbGetExcludedDates().filter(x => x !== d);
    document.getElementById('tb-rec-exclude-hidden').value = dates.join(',');
    tbRenderExcludedDates();
}
document.addEventListener('DOMContentLoaded', tbRenderExcludedDates);

document.querySelectorAll('form').forEach(function(form) {
    if (!form.querySelector('.tb-rec-day-cb')) return;
    form.addEventListener('submit', function(e) {
        const checked = form.querySelectorAll('.tb-rec-day-cb:checked');
        if (checked.length === 0) {
            e.preventDefault();
            alert('<?php echo esc_js(__('Bitte mindestens einen Wochentag auswählen.','club-manager')); ?>');
        }
    });
});
</script>
<?php endif; // can_manage_all_recurring || can_manage_own_recurring ?>

<!-- ── Bestehende Serien ──────────────────────────────────── -->
<h2><?php _e('Bestehende Serien', 'club-manager'); ?></h2>
<?php if (empty($series)): ?>
    <p><?php _e('Keine wiederkehrenden Buchungen vorhanden.', 'club-manager'); ?></p>
<?php else: ?>
<table class="widefat fixed striped tb-responsive-table">
    <thead><tr>
        <th><?php _e('Titel','club-manager'); ?></th>
        <th><?php _e('Platz','club-manager'); ?></th>
        <th><?php _e('Tage','club-manager'); ?></th>
        <th><?php _e('Uhrzeit','club-manager'); ?></th>
        <th><?php _e('Zeitraum','club-manager'); ?></th>
        <th><?php _e('Status','club-manager'); ?></th>
        <th><?php _e('Angelegt von','club-manager'); ?></th>
        <th><?php _e('Aktionen','club-manager'); ?></th>
    </tr></thead>
    <tbody>
    <?php
    $day_labels = [1=>'Mo',2=>'Di',3=>'Mi',4=>'Do',5=>'Fr',6=>'Sa',7=>'So'];
    foreach ($series as $s):
        $days = array_map(fn($d) => $day_labels[(int)$d] ?? $d, explode(',', $s->days_of_week));
        $is_owner = ! empty($s->user_id) && (int)$s->user_id === (int)$current_helper_id;
        $can_act  = $can_manage_all_recurring || ( $can_manage_own_recurring && $is_owner );
        $creator  = $s->user_id ? get_userdata($s->user_id) : null;
    ?>
    <tr>
        <td data-label="<?php esc_attr_e('Titel','club-manager'); ?>"><strong><?php echo esc_html($s->title); ?></strong>
            <?php if ( (float) ($s->hosting_fee_per_day ?? 0) > 0 ): ?>
            <br><span style="font-size:11px;color:#787c82">💶 <?php echo number_format((float)$s->hosting_fee_per_day,2,',','.'); ?> €/<?php _e('Tag Ausrichtungsgebühr','club-manager'); ?></span>
            <?php endif; ?>
        </td>
        <td data-label="<?php esc_attr_e('Platz','club-manager'); ?>"><?php echo esc_html($s->court_name); ?></td>
        <td data-label="<?php esc_attr_e('Tage','club-manager'); ?>"><?php echo esc_html(implode(', ', $days)); ?></td>
        <td data-label="<?php esc_attr_e('Uhrzeit','club-manager'); ?>"><?php echo esc_html(substr($s->start_time,0,5).' – '.substr($s->end_time,0,5)); ?></td>
        <td data-label="<?php esc_attr_e('Zeitraum','club-manager'); ?>"><?php echo date_i18n('d.m.Y',strtotime($s->date_start)); ?>
            <?php if ($s->date_end): ?> – <?php echo date_i18n('d.m.Y',strtotime($s->date_end)); ?><?php endif; ?>
        </td>
        <td data-label="<?php esc_attr_e('Status','club-manager'); ?>">
            <span class="tb-badge <?php echo $s->is_active ? 'tb-badge--confirmed' : 'tb-badge--cancelled'; ?>">
                <?php echo $s->is_active ? __('Aktiv','club-manager') : __('Inaktiv','club-manager'); ?>
            </span>
        </td>
        <td data-label="<?php esc_attr_e('Angelegt von','club-manager'); ?>">
            <?php echo $creator ? esc_html($creator->display_name) : '—'; ?>
        </td>
        <td data-label="">
            <?php if ( $can_act ): ?>
            <a href="<?php echo admin_url('admin.php?page=tennis-recurring&edit='.implode(',', $s->ids)); ?>" class="button button-small"><?php _e('Bearbeiten','club-manager'); ?></a>
            <?php if ($s->is_active): ?>
            <form method="post" action="<?php echo admin_url('admin-post.php'); ?>" style="display:inline"
                  onsubmit="return confirm('<?php esc_attr_e('Serie und alle künftigen Buchungen stornieren?','club-manager'); ?>')">
                <?php wp_nonce_field('tb_cancel_recurring'); ?>
                <input type="hidden" name="action"    value="tb_cancel_recurring">
                <input type="hidden" name="series_id" value="<?php echo esc_attr(implode(',', $s->ids)); ?>">
                <button type="submit" class="button button-small button-link-delete">
                    <?php _e('Stornieren','club-manager'); ?>
                </button>
            </form>
            <?php endif; ?>
            <form method="post" action="<?php echo admin_url('admin-post.php'); ?>" style="display:inline"
                  onsubmit="return confirm('<?php esc_attr_e('Preise aller (auch bereits vergangenen) Buchungen dieser Serie gemäß aktueller Preislogik neu berechnen? Löscht/erzeugt keine Buchungen, ändert nur die Beträge.','club-manager'); ?>')">
                <?php wp_nonce_field('tb_recalc_recurring_prices'); ?>
                <input type="hidden" name="action"    value="tb_recalc_recurring_prices">
                <input type="hidden" name="series_id" value="<?php echo esc_attr(implode(',', $s->ids)); ?>">
                <button type="submit" class="button button-small" title="<?php esc_attr_e('Nützlich für Serien, die vor einer Preisänderung angelegt wurden.','club-manager'); ?>">💶 <?php _e('Preise aktualisieren','club-manager'); ?></button>
            </form>
            <form method="post" action="<?php echo admin_url('admin-post.php'); ?>" style="display:inline"
                  onsubmit="return confirm('<?php echo esc_js( sprintf(__('"%s" (%s) endgültig löschen, inklusive ALLER zugehörigen Buchungen? Das kann nicht rückgängig gemacht werden.','club-manager'), $s->title, $s->court_name) ); ?>')">
                <?php wp_nonce_field('tb_delete_recurring'); ?>
                <input type="hidden" name="action"    value="tb_delete_recurring">
                <input type="hidden" name="series_id" value="<?php echo esc_attr(implode(',', $s->ids)); ?>">
                <button type="submit" class="button button-small button-link-delete">🗑 <?php _e('Löschen','club-manager'); ?></button>
            </form>
            <?php else: ?>
            <span style="color:#999;font-size:12px">🔒 <?php _e('Nur Ansicht (fremde Serie)','club-manager'); ?></span>
            <?php endif; ?>
        </td>
    </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<?php endif; ?>
</div>
