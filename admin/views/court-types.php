<?php if ( ! defined('ABSPATH') ) exit; ?>
<div class="wrap tb-admin">
<h1><?php _e('Plätze & Ressourcentypen', 'club-manager'); ?></h1>

<?php
global $wpdb;
$types  = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}tb_court_types ORDER BY sort_order ASC");
$courts = $wpdb->get_results(
    "SELECT c.*, t.name as type_name, t.icon as type_icon
     FROM {$wpdb->prefix}tb_courts c
     LEFT JOIN {$wpdb->prefix}tb_court_types t ON t.id = c.type_id
     ORDER BY c.sort_order ASC"
);
$base = home_url('/');
$tp   = TB_Database::get_setting('ical_require_token',0)
    ? '&token='.TB_Database::get_setting('ical_token','') : '';

// Ressource bearbeiten?
$edit_court = null;
$edit_id    = absint($_GET['edit'] ?? 0);
if ( $edit_id ) {
    $edit_court = $wpdb->get_row($wpdb->prepare(
        "SELECT * FROM {$wpdb->prefix}tb_courts WHERE id = %d", $edit_id
    ));
}
?>

<!-- ══════════════════════════════════════════════════════════
     RESSOURCENTYPEN
═══════════════════════════════════════════════════════════ -->
<h2><?php _e('Ressourcentypen','club-manager'); ?></h2>
<p class="description"><?php _e('Definiere beliebige Typen (Platz, Halle, Clubhaus, Kraftraum …). Jeder Typ kann mehrere Ressourcen enthalten.','club-manager'); ?></p>

<div style="display:flex;gap:16px;flex-wrap:wrap;margin-bottom:20px">
<?php foreach ($types as $t): ?>
<div style="background:#f9f9f9;border:1px solid #ddd;border-radius:8px;padding:14px 18px;min-width:180px">
    <div style="font-size:28px;line-height:1;margin-bottom:6px"><?php echo esc_html($t->icon ?? ''); ?></div>
    <div style="font-weight:700;margin-bottom:2px"><?php echo esc_html($t->name); ?></div>
    <div style="font-size:12px;color:#6b7280;margin-bottom:6px"><?php echo esc_html($t->description ?: '—'); ?></div>
    <div style="display:flex;align-items:center;gap:5px;margin-bottom:10px">
        <span style="width:14px;height:14px;border-radius:3px;background:<?php echo esc_attr($t->color ?? '#2D6A3F'); ?>;display:inline-block"></span>
        <span style="font-size:11px;color:#6b7280"><?php echo esc_html($t->color ?? ''); ?></span>
    </div>
    <div style="display:flex;gap:6px">
        <button type="button" class="button button-small tb-edit-type"
            data-id="<?php echo $t->id; ?>"
            data-name="<?php echo esc_attr($t->name); ?>"
            data-icon="<?php echo esc_attr($t->icon ?? ''); ?>"
            data-color="<?php echo esc_attr($t->color ?? '#2D6A3F'); ?>"
            data-desc="<?php echo esc_attr($t->description ?? ''); ?>"
            data-order="<?php echo esc_attr($t->sort_order ?? 0); ?>">
            ✏️ <?php _e('Bearbeiten','club-manager'); ?>
        </button>
        <?php if ($t->is_active): ?>
        <form method="post" action="<?php echo admin_url('admin-post.php'); ?>" style="display:inline"
              onsubmit="return confirm('<?php esc_attr_e('Typ deaktivieren?','club-manager'); ?>')">
            <?php wp_nonce_field('tb_delete_court_type'); ?>
            <input type="hidden" name="action"  value="tb_delete_court_type">
            <input type="hidden" name="type_id" value="<?php echo $t->id; ?>">
            <button type="submit" class="button button-small button-link-delete">🗑 <?php _e('Deaktiv.','club-manager'); ?></button>
        </form>
        <?php endif; ?>
    </div>
</div>
<?php endforeach; ?>
</div>

<!-- Typ anlegen / bearbeiten -->
<form method="post" action="<?php echo admin_url('admin-post.php'); ?>"
      id="type-form"
      style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:8px;padding:20px;max-width:560px;margin-bottom:32px">
    <?php wp_nonce_field('tb_save_court_type'); ?>
    <input type="hidden" name="action"     value="tb_save_court_type">
    <input type="hidden" name="type_id"    id="type_id" value="0">
    <h3 style="margin-top:0" id="type-form-title"><?php _e('Neuen Typ anlegen','club-manager'); ?></h3>
    <table class="form-table" style="margin:0">
        <tr><th><?php _e('Name *','club-manager'); ?></th>
            <td><input type="text" name="name" id="type_name" class="regular-text" required placeholder="z.B. Squashplatz"></td></tr>
        <tr><th><?php _e('Emoji-Icon','club-manager'); ?></th>
            <td>
                <input type="text" name="icon" id="type_icon" value="🎾"
                    style="width:56px;font-size:22px;text-align:center" maxlength="4">
                <span style="font-size:12px;color:#6b7280;margin-left:8px">z.B. 🎾 🏠 🏋️ 🏊 🏓 🎱 ⛳</span>
            </td></tr>
        <tr><th><?php _e('Farbe','club-manager'); ?></th>
            <td><input type="color" name="color" id="type_color" value="#2D6A3F"></td></tr>
        <tr><th><?php _e('Beschreibung','club-manager'); ?></th>
            <td><input type="text" name="description" id="type_desc" class="regular-text"></td></tr>
        <tr><th><?php _e('Reihenfolge','club-manager'); ?></th>
            <td><input type="number" name="sort_order" id="type_order" value="0" class="small-text"></td></tr>
    </table>
    <div style="display:flex;gap:8px;margin-top:14px">
        <button type="submit" class="button button-primary" id="type-submit-btn"><?php _e('Typ anlegen','club-manager'); ?></button>
        <button type="button" class="button" id="type-reset-btn"><?php _e('Abbrechen','club-manager'); ?></button>
    </div>
</form>

<!-- ══════════════════════════════════════════════════════════
     RESSOURCE BEARBEITEN (wenn ?edit=N in der URL)
═══════════════════════════════════════════════════════════ -->
<?php if ($edit_court): ?>
<div style="background:#fffbeb;border:2px solid #fbbf24;border-radius:8px;padding:20px;max-width:700px;margin-bottom:24px">
    <h2 style="margin-top:0">✏️ <?php printf(__('Ressource bearbeiten: %s','club-manager'), esc_html($edit_court->name)); ?></h2>
    <form method="post" action="<?php echo admin_url('admin-post.php'); ?>">
        <?php wp_nonce_field('tb_court'); ?>
        <input type="hidden" name="action"   value="tb_save_court">
        <input type="hidden" name="court_id" value="<?php echo $edit_court->id; ?>">
        <table class="form-table" style="margin:0">
            <tr><th><?php _e('Name *','club-manager'); ?></th>
                <td><input type="text" name="name" value="<?php echo esc_attr($edit_court->name); ?>" class="regular-text" required></td></tr>
            <tr><th><?php _e('Typ','club-manager'); ?></th>
                <td>
                    <select name="type_id">
                        <option value="">— <?php _e('kein Typ','club-manager'); ?> —</option>
                        <?php foreach ($types as $t): ?>
                        <option value="<?php echo $t->id; ?>" <?php selected($edit_court->type_id, $t->id); ?>>
                            <?php echo esc_html(($t->icon ?? '').' '.$t->name); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </td></tr>
            <tr><th><?php _e('Preis/Stunde €','club-manager'); ?></th>
                <td><input type="number" name="price_per_hour" value="<?php echo esc_attr($edit_court->price_per_hour); ?>" step="0.50" min="0" class="small-text"></td></tr>
            <tr><th><?php _e('Preis/Tag € (nur Clubhaus)','club-manager'); ?></th>
                <td><input type="number" name="price_per_day" value="<?php echo esc_attr($edit_court->price_per_day ?? ''); ?>" step="1" min="0" class="small-text" placeholder="<?php esc_attr_e('leer = Stundenpreis nutzen','club-manager'); ?>">
                    <p class="description"><?php _e('Nur relevant bei Typ "Clubhaus": Pauschalpreis pro Tag statt Stundenpreis, gilt aber nur bei als "Private Feier" markierten Buchungen – normale Clubhaus-Nutzung bleibt kostenlos.','club-manager'); ?></p>
                </td></tr>
            <tr><th><?php _e('Farbe','club-manager'); ?></th>
                <td><input type="color" name="color" value="<?php echo esc_attr($edit_court->color ?? '#2D6A3F'); ?>"></td></tr>
            <tr><th><?php _e('Beschreibung','club-manager'); ?></th>
                <td><textarea name="description" rows="2" class="large-text"><?php echo esc_textarea($edit_court->description ?? ''); ?></textarea></td></tr>
            <tr><th><?php _e('Reihenfolge','club-manager'); ?></th>
                <td><input type="number" name="sort_order" value="<?php echo esc_attr($edit_court->sort_order); ?>" class="small-text"></td></tr>
            <tr><th><?php _e('Aktiv','club-manager'); ?></th>
                <td><input type="checkbox" name="is_active" value="1" <?php checked($edit_court->is_active, 1); ?>></td></tr>
            <tr><th><?php _e('Im öffentlichen Kalender','club-manager'); ?></th>
                <td><label><input type="checkbox" name="show_in_calendar" value="1" <?php checked($edit_court->show_in_calendar ?? 1, 1); ?>>
                    <?php _e('Als Filter-Button und in der Legende anzeigen','club-manager'); ?></label>
                    <p class="description"><?php _e('Steuert zentral beide Stellen im [club_calendar]. Deaktivieren, um diese Ressource dort auszublenden, ohne sie komplett zu deaktivieren.','club-manager'); ?></p>
                </td></tr>
        </table>
        <div style="display:flex;gap:8px;margin-top:14px">
            <?php submit_button(__('Speichern','club-manager'), 'primary', 'submit', false); ?>
            <a href="<?php echo admin_url('admin.php?page=tennis-courts'); ?>" class="button"><?php _e('Abbrechen','club-manager'); ?></a>
        </div>
    </form>
</div>
<?php endif; ?>

<!-- ══════════════════════════════════════════════════════════
     NEUE RESSOURCE ANLEGEN
═══════════════════════════════════════════════════════════ -->
<h2><?php _e('Ressourcen / Plätze','club-manager'); ?></h2>

<form method="post" action="<?php echo admin_url('admin-post.php'); ?>"
      style="background:#f9f9f9;border:1px solid #ddd;border-radius:8px;padding:20px;max-width:700px;margin-bottom:24px">
    <?php wp_nonce_field('tb_court'); ?>
    <input type="hidden" name="action"   value="tb_save_court">
    <input type="hidden" name="court_id" value="0">
    <h3 style="margin-top:0">➕ <?php _e('Neue Ressource anlegen','club-manager'); ?></h3>
    <table class="form-table" style="margin:0">
        <tr><th><?php _e('Name *','club-manager'); ?></th>
            <td><input type="text" name="name" class="regular-text" required placeholder="z.B. Platz 7"></td></tr>
        <tr><th><?php _e('Typ','club-manager'); ?></th>
            <td>
                <select name="type_id">
                    <option value="">— <?php _e('Ressourcentyp wählen','club-manager'); ?> —</option>
                    <?php foreach ($types as $t): ?>
                    <option value="<?php echo $t->id; ?>"><?php echo esc_html(($t->icon ?? '').' '.$t->name); ?></option>
                    <?php endforeach; ?>
                </select>
            </td></tr>
        <tr><th><?php _e('Preis/Stunde €','club-manager'); ?></th>
            <td><input type="number" name="price_per_hour" value="8.00" step="0.50" min="0" class="small-text"></td></tr>
        <tr><th><?php _e('Preis/Tag € (nur Clubhaus)','club-manager'); ?></th>
            <td><input type="number" name="price_per_day" value="" step="1" min="0" class="small-text" placeholder="<?php esc_attr_e('leer = Stundenpreis nutzen','club-manager'); ?>"></td></tr>
        <tr><th><?php _e('Farbe','club-manager'); ?></th>
            <td><input type="color" name="color" value="#2D6A3F"></td></tr>
        <tr><th><?php _e('Reihenfolge','club-manager'); ?></th>
            <td><input type="number" name="sort_order" value="<?php echo count($courts)+1; ?>" class="small-text"></td></tr>
        <tr><th><?php _e('Aktiv','club-manager'); ?></th>
            <td><input type="checkbox" name="is_active" value="1" checked></td></tr>
        <tr><th><?php _e('Im öffentlichen Kalender','club-manager'); ?></th>
            <td><label><input type="checkbox" name="show_in_calendar" value="1" checked> <?php _e('Als Filter-Button und in der Legende anzeigen','club-manager'); ?></label></td></tr>
    </table>
    <?php submit_button(__('Ressource anlegen','club-manager'), 'primary', 'submit', false); ?>
</form>

<!-- ══════════════════════════════════════════════════════════
     RESSOURCEN-LISTE
═══════════════════════════════════════════════════════════ -->
<table class="widefat fixed striped tb-responsive-table">
    <thead><tr>
        <th style="width:36px">#</th>
        <th><?php _e('Name','club-manager'); ?></th>
        <th style="width:120px"><?php _e('Typ','club-manager'); ?></th>
        <th style="width:130px"><?php _e('Preis','club-manager'); ?></th>
        <th style="width:70px"><?php _e('Status','club-manager'); ?></th>
        <th><?php _e('iCal-URL','club-manager'); ?></th>
        <th style="width:150px"><?php _e('Aktionen','club-manager'); ?></th>
    </tr></thead>
    <tbody>
    <?php foreach ($courts as $c): ?>
    <tr>
        <td data-label="#"><?php echo $c->id; ?></td>
        <td data-label="<?php esc_attr_e('Name','club-manager'); ?>">
            <strong><?php echo esc_html(($c->type_icon ?? '📍').' '.$c->name); ?></strong>
            <?php if ($c->color ?? ''): ?>
            <span style="width:10px;height:10px;border-radius:50%;background:<?php echo esc_attr($c->color); ?>;display:inline-block;margin-left:4px;vertical-align:middle"></span>
            <?php endif; ?>
        </td>
        <td data-label="<?php esc_attr_e('Typ','club-manager'); ?>"><?php echo esc_html($c->type_name ?? $c->type ?? '—'); ?></td>
        <td data-label="<?php esc_attr_e('Preis','club-manager'); ?>"><?php if ( ( $c->type ?? '' ) === 'clubhouse' ): $tb_day = $c->price_per_day !== null ? (float) $c->price_per_day : (float) $c->price_per_hour; ?>
            <?php echo number_format( $tb_day, 2, ',', '.' ); ?> € <span class="description" style="font-size:11px"><?php _e('je private Feier','club-manager'); ?></span>
            <?php else: ?><?php echo number_format((float)$c->price_per_hour,2,',','.'); ?> € <span class="description" style="font-size:11px"><?php _e('je Stunde','club-manager'); ?></span><?php endif; ?></td>
        <td data-label="<?php esc_attr_e('Status','club-manager'); ?>">
            <?php if ($c->is_active): ?>
                <span class="tb-badge tb-badge--confirmed"><?php _e('Aktiv','club-manager'); ?></span>
            <?php else: ?>
                <span class="tb-badge tb-badge--cancelled"><?php _e('Inaktiv','club-manager'); ?></span>
            <?php endif; ?>
        </td>
        <td data-label="iCal" style="font-size:11px;font-family:monospace;word-break:break-all">
            <span style="color:#6b7280"><?php echo esc_html("{$base}?tb_ical=1&court={$c->id}{$tp}"); ?></span>
            <button type="button" class="button-link"
                onclick="navigator.clipboard.writeText('<?php echo esc_js("{$base}?tb_ical=1&court={$c->id}{$tp}"); ?>').then(()=>this.textContent='✓ Kopiert').catch(()=>{})"
                style="font-size:11px;margin-left:4px">📋</button>
        </td>
        <td data-label="">
            <a href="<?php echo admin_url('admin.php?page=tennis-courts&edit='.$c->id); ?>"
               class="button button-small">✏️ <?php _e('Bearbeiten','club-manager'); ?></a>
            <form method="post" action="<?php echo admin_url('admin-post.php'); ?>" style="display:inline"
                  onsubmit="return confirm('<?php echo esc_js($c->is_active ? __('Ressource deaktivieren?','club-manager') : __('Ressource wieder aktivieren?','club-manager')); ?>')">
                <?php wp_nonce_field('tb_delete_court'); ?>
                <input type="hidden" name="action"   value="tb_delete_court">
                <input type="hidden" name="court_id" value="<?php echo $c->id; ?>">
                <button type="submit" class="button button-small">
                    <?php echo $c->is_active ? '⏸ '.__('Deaktiv.','club-manager') : '▶ '.__('Aktivieren','club-manager'); ?>
                </button>
            </form>
            <form method="post" action="<?php echo admin_url('admin-post.php'); ?>" style="display:inline"
                  onsubmit="return confirm('<?php echo esc_js(sprintf(__('"%s" endgültig löschen? Alle zugehörigen Buchungen bleiben erhalten, aber ohne Platzzuordnung.','club-manager'), $c->name)); ?>')">
                <?php wp_nonce_field('tb_hard_delete_court'); ?>
                <input type="hidden" name="action"   value="tb_hard_delete_court">
                <input type="hidden" name="court_id" value="<?php echo $c->id; ?>">
                <button type="submit" class="button button-small button-link-delete">
                    🗑 <?php _e('Löschen','club-manager'); ?>
                </button>
            </form>
        </td>
    </tr>
    <?php endforeach; ?>
    </tbody>
</table>

<!-- ══════════════════════════════════════════════════════════
     JAVASCRIPT – Typ-Formular befüllen
═══════════════════════════════════════════════════════════ -->
<script>
jQuery(document).ready(function($) {

    // "Bearbeiten"-Button für Typen: Formular befüllen und hinschcrollen
    $('.tb-edit-type').on('click', function() {
        const d = $(this).data();
        $('#type_id').val(d.id);
        $('#type_name').val(d.name);
        $('#type_icon').val(d.icon);
        $('#type_color').val(d.color);
        $('#type_desc').val(d.desc);
        $('#type_order').val(d.order);
        $('#type-form-title').text('<?php echo esc_js(__('Typ bearbeiten','club-manager')); ?>');
        $('#type-submit-btn').text('<?php echo esc_js(__('Änderungen speichern','club-manager')); ?>');
        // Formular sichtbar hervorheben
        $('#type-form').css('border-color','#f59e0b');
        $('html,body').animate({scrollTop: $('#type-form').offset().top - 60}, 400);
        $('#type_name').focus();
    });

    // Zurücksetzen-Button
    $('#type-reset-btn').on('click', function() {
        $('#type_id').val('0');
        $('#type-form')[0].reset();
        $('#type-form').css('border-color','#bbf7d0');
        $('#type-form-title').text('<?php echo esc_js(__('Neuen Typ anlegen','club-manager')); ?>');
        $('#type-submit-btn').text('<?php echo esc_js(__('Typ anlegen','club-manager')); ?>');
    });

    // Aktivieren/Deaktivieren Toggle für Ressourcen
    $('button.button-link-delete[form]').on('click', function(e) {
        // Confirmation already handled by onsubmit
    });

});
</script>
</div>
