<?php if ( ! defined('ABSPATH') ) exit;
if ( ! current_user_can('manage_options') ) wp_die( __('Keine Berechtigung.', 'club-manager') );

$merge_ids = isset($_GET['merge']) ? array_map('absint', explode(',', $_GET['merge'])) : [];
?>
<div class="wrap tb-admin">
<h1>🔗 <?php _e('Dubletten zusammenführen', 'club-manager'); ?></h1>

<?php if ( ! empty($merge_ids) && count($merge_ids) >= 2 ) :
    // ════════════════════════════════════════════════════════
    // MERGE-ASSISTENT für eine konkrete Gruppe
    // ════════════════════════════════════════════════════════
    $members = TB_Members::get_duplicate_group_members( $merge_ids );
    $fields  = TB_Members::mergeable_fields();
    $categories = TB_Members::get_categories(false);
    $groups_list = TB_Members::get_groups();

    if ( count($members) < 2 ) : ?>
    <div class="notice notice-error"><p><?php _e('Mindestens zwei der ausgewählten Mitglieder konnten nicht gefunden werden.', 'club-manager'); ?></p></div>
    <?php else: ?>

<p class="description"><?php _e('Wähle zuerst, welcher Datensatz erhalten bleibt (alle anderen werden danach gelöscht). Lege anschließend für jedes Feld fest, welcher Wert übernommen werden soll.', 'club-manager'); ?></p>

<form method="post" action="<?php echo admin_url('admin-post.php'); ?>" id="tb-merge-form">
    <?php wp_nonce_field('tb_merge_members'); ?>
    <input type="hidden" name="action" value="tb_merge_members">

    <input type="hidden" name="all_member_ids" value="<?php echo esc_attr(implode(',', array_map(fn($m) => $m->id, $members))); ?>">

    <!-- Auswahl: welcher Datensatz bleibt erhalten -->
    <h2><?php _e('1. Verbleibender Datensatz', 'club-manager'); ?></h2>
    <div style="display:flex;gap:14px;flex-wrap:wrap;margin-bottom:24px">
        <?php foreach ($members as $m): ?>
        <label style="display:block;background:#fff;border:2px solid #ddd;border-radius:8px;padding:14px 18px;cursor:pointer;min-width:220px" class="tb-keep-option">
            <input type="radio" name="keep_id" value="<?php echo $m->id; ?>" class="tb-keep-radio" <?php checked($m === $members[0]); ?> style="margin-right:8px">
            <strong>#<?php echo esc_html($m->member_number ?: '—'); ?> — <?php echo esc_html($m->first_name.' '.$m->last_name); ?></strong>
            <div style="font-size:12px;color:#6b7280;margin-top:4px">
                <?php echo esc_html($m->email ?: 'keine E-Mail'); ?><br>
                <?php _e('Status:','club-manager'); ?> <?php echo esc_html( TB_Labels::status( $m->status ) ); ?> ·
                <?php _e('Angelegt:','club-manager'); ?> <?php echo $m->created_at ? date_i18n('d.m.Y', strtotime($m->created_at)) : '—'; ?>
            </div>
        </label>
        <?php endforeach; ?>
    </div>

    <!-- Feldweise Auswahl -->
    <h2><?php _e('2. Werte je Feld auswählen', 'club-manager'); ?></h2>
    <div style="overflow-x:auto;-webkit-overflow-scrolling:touch">
    <table class="widefat" style="max-width:1000px;min-width:500px">
        <thead><tr>
            <th style="width:160px"><?php _e('Feld','club-manager'); ?></th>
            <?php foreach ($members as $i => $m): ?>
            <th><?php printf( __('Datensatz %d','club-manager'), $i+1 ); ?> (#<?php echo esc_html($m->member_number ?: $m->id); ?>)</th>
            <?php endforeach; ?>
        </tr></thead>
        <tbody>
        <?php foreach ($fields as $key => $label):
            // Anzeige-Helfer für Auswahllisten-Felder
            $display = function($m, $key) use ($categories, $groups_list) {
                $val = $m->$key ?? '';
                if ( $key === 'category_id' ) {
                    foreach ($categories as $c) if ($c->id == $val) return $c->name;
                    return '—';
                }
                if ( $key === 'group_id' ) {
                    foreach ($groups_list as $g) if ($g->id == $val) return $g->name;
                    return '—';
                }
                if ( $val === '' || $val === null ) return '—';
                return $val;
            };
        ?>
        <tr>
            <td><strong><?php echo esc_html($label); ?></strong></td>
            <?php foreach ($members as $i => $m):
                $val = $m->$key ?? '';
                $display_val = $display($m, $key);
                $is_empty = ($val === '' || $val === null);
            ?>
            <td style="<?php echo $is_empty ? 'color:#bbb' : ''; ?>">
                <label style="display:flex;align-items:flex-start;gap:6px;cursor:<?php echo $is_empty ? 'default' : 'pointer'; ?>">
                    <input type="radio" name="field_choice[<?php echo esc_attr($key); ?>]" value="<?php echo $m->id; ?>"
                        data-field="<?php echo esc_attr($key); ?>"
                        <?php checked($i === 0 && ! $is_empty); ?>
                        <?php echo $is_empty ? 'disabled' : ''; ?>
                        style="margin-top:2px">
                    <span><?php echo esc_html($display_val); ?></span>
                </label>
                <!-- Versteckter Wert-Träger, damit der tatsächliche Feldwert (nicht nur welcher Datensatz) übermittelt wird -->
                <input type="hidden" class="tb-field-value-source" data-field="<?php echo esc_attr($key); ?>" data-member="<?php echo $m->id; ?>" value="<?php echo esc_attr($val); ?>">
            </td>
            <?php endforeach; ?>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>

    <!-- Die tatsächlich zu übernehmenden Werte werden hier per JS gesammelt -->
    <div id="tb-merge-hidden-fields"></div>

    <p style="margin-top:20px;padding:14px;background:#fef2f2;border:1px solid #fecaca;border-radius:6px;max-width:700px">
        ⚠️ <?php _e('Alle Datensätze außer dem gewählten "verbleibenden" werden nach der Zusammenführung endgültig gelöscht. Verknüpfte Buchungen, Beiträge und Arbeitsstunden werden vorher automatisch auf den verbleibenden Datensatz übertragen.', 'club-manager'); ?>
    </p>

    <p>
        <button type="submit" class="button button-primary button-large" onclick="return tbConfirmMerge()">
            ✓ <?php _e('Zusammenführen', 'club-manager'); ?>
        </button>
        <a href="<?php echo admin_url('admin.php?page=tennis-duplicates'); ?>" class="button"><?php _e('Abbrechen','club-manager'); ?></a>
    </p>
</form>

<script>
document.getElementById('tb-merge-form').addEventListener('submit', function(e) {
    // Vor dem Absenden: für jedes Feld den tatsächlichen Wert des gewählten
    // Datensatzes als verstecktes Input-Feld einfügen (field_values[xyz]=wert)
    const container = document.getElementById('tb-merge-hidden-fields');
    container.innerHTML = '';

    document.querySelectorAll('input[name^="field_choice"]:checked').forEach(function(radio) {
        const field = radio.dataset.field;
        const memberId = radio.value;
        const sourceInput = document.querySelector(
            '.tb-field-value-source[data-field="' + field + '"][data-member="' + memberId + '"]'
        );
        const value = sourceInput ? sourceInput.value : '';

        const hidden = document.createElement('input');
        hidden.type = 'hidden';
        hidden.name = 'field_values[' + field + ']';
        hidden.value = value;
        container.appendChild(hidden);
    });
});

function tbConfirmMerge() {
    const keepRadio = document.querySelector('input[name="keep_id"]:checked');
    if (!keepRadio) { alert('<?php echo esc_js(__('Bitte wähle den zu behaltenden Datensatz.','club-manager')); ?>'); return false; }
    return confirm('<?php echo esc_js(__('Datensätze jetzt endgültig zusammenführen? Dies kann nicht rückgängig gemacht werden.','club-manager')); ?>');
}

// Visuelles Highlight für ausgewählten "verbleibenden" Datensatz
document.querySelectorAll('.tb-keep-radio').forEach(function(r) {
    r.addEventListener('change', updateKeepHighlight);
});
function updateKeepHighlight() {
    document.querySelectorAll('.tb-keep-option').forEach(function(label) {
        const radio = label.querySelector('.tb-keep-radio');
        label.style.borderColor = radio.checked ? '#2D6A3F' : '#ddd';
        label.style.background = radio.checked ? '#f0fdf4' : '#fff';
    });
}
updateKeepHighlight();
</script>

<?php endif; ?>

<?php else :
    // ════════════════════════════════════════════════════════
    // ÜBERSICHT: gefundene Dubletten-Gruppen
    // ════════════════════════════════════════════════════════
    $groups = TB_Members::find_duplicate_groups();
?>

<p class="description" style="max-width:760px">
    <?php _e('Erkennt automatisch Mitglieder mit gleichem Namen (und idealerweise gleichem Geburtsdatum) – typisch nach einem fehlerhaften Import oder Mehrfach-Beitritt. Wähle eine Gruppe aus, um die Datensätze feldweise zusammenzuführen.', 'club-manager'); ?>
</p>

<?php if (empty($groups)): ?>
<div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:8px;padding:20px;max-width:500px">
    <strong>✓ <?php _e('Keine Dubletten gefunden.', 'club-manager'); ?></strong>
</div>
<?php else: ?>
<p><strong><?php printf( _n('%d mögliche Dublette gefunden.', '%d mögliche Dubletten gefunden.', count($groups), 'club-manager'), count($groups) ); ?></strong></p>

<?php foreach ($groups as $i => $ids):
    $members = TB_Members::get_duplicate_group_members($ids);
    if (count($members) < 2) continue;
?>
<div style="background:#fff;border:1px solid #ddd;border-radius:8px;padding:16px 18px;margin-bottom:14px;max-width:900px">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;flex-wrap:wrap;gap:8px">
        <strong><?php printf( __('Gruppe %d','club-manager'), $i+1 ); ?></strong>
        <div style="display:flex;gap:8px">
            <form method="post" action="<?php echo admin_url('admin-post.php'); ?>" style="display:inline" onsubmit="return tbConfirmIgnore()">
                <?php wp_nonce_field('tb_ignore_duplicate'); ?>
                <input type="hidden" name="action"     value="tb_ignore_duplicate">
                <input type="hidden" name="member_ids" value="<?php echo esc_attr(implode(',', $ids)); ?>">
                <input type="text" name="note" placeholder="<?php esc_attr_e('Grund (optional)','club-manager'); ?>" style="font-size:12px;padding:4px 8px;width:160px">
                <button type="submit" class="button button-small">
                    🙅 <?php _e('Keine Dublette','club-manager'); ?>
                </button>
            </form>
            <a href="<?php echo admin_url('admin.php?page=tennis-duplicates&merge='.implode(',', $ids)); ?>" class="button button-primary button-small">
                🔗 <?php _e('Zusammenführen','club-manager'); ?>
            </a>
        </div>
    </div>
    <table class="widefat tb-responsive-table" style="margin:0">
        <thead><tr>
            <th><?php _e('Nr.','club-manager'); ?></th>
            <th><?php _e('Name','club-manager'); ?></th>
            <th><?php _e('E-Mail','club-manager'); ?></th>
            <th><?php _e('Geburtsdatum','club-manager'); ?></th>
            <th><?php _e('Status','club-manager'); ?></th>
            <th><?php _e('Angelegt','club-manager'); ?></th>
        </tr></thead>
        <tbody>
        <?php foreach ($members as $m): ?>
        <tr>
            <td data-label="Nr."><?php echo esc_html($m->member_number ?: '—'); ?></td>
            <td data-label="<?php esc_attr_e('Name','club-manager'); ?>"><strong><?php echo esc_html($m->first_name.' '.$m->last_name); ?></strong></td>
            <td data-label="<?php esc_attr_e('E-Mail','club-manager'); ?>"><?php echo esc_html($m->email ?: '—'); ?></td>
            <td data-label="<?php esc_attr_e('Geburtsdatum','club-manager'); ?>"><?php echo $m->birthdate ? date_i18n('d.m.Y', strtotime($m->birthdate)) : '—'; ?></td>
            <td data-label="<?php esc_attr_e('Status','club-manager'); ?>"><span class="tb-badge tb-badge--<?php echo esc_attr($m->status); ?>"><?php echo esc_html( TB_Labels::status( $m->status ) ); ?></span></td>
            <td data-label="<?php esc_attr_e('Angelegt','club-manager'); ?>"><?php echo $m->created_at ? date_i18n('d.m.Y', strtotime($m->created_at)) : '—'; ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endforeach; ?>
<?php endif; ?>

<script>
function tbConfirmIgnore() {
    return confirm('<?php echo esc_js(__('Diese Gruppe wirklich als "keine Dublette" markieren? Sie wird dann nicht mehr automatisch vorgeschlagen, kann aber später in der Liste unten wieder zurückgesetzt werden.','club-manager')); ?>');
}
</script>

<!-- ── Bereits als "keine Dublette" markierte Gruppen ───────── -->
<?php
$ignored_groups = TB_Members::get_ignored_duplicate_groups();
if ( ! empty($ignored_groups) ) :
?>
<h2 style="margin-top:32px">🙅 <?php _e('Als "keine Dublette" markiert', 'club-manager'); ?></h2>
<p class="description"><?php _e('Diese Gruppen werden in der automatischen Erkennung oben nicht mehr angezeigt. Falls eine Markierung versehentlich gesetzt wurde, kann sie hier zurückgesetzt werden.', 'club-manager'); ?></p>

<table class="widefat fixed striped tb-responsive-table" style="max-width:900px">
    <thead><tr>
        <th><?php _e('Mitglieder','club-manager'); ?></th>
        <th><?php _e('Grund','club-manager'); ?></th>
        <th style="width:140px"><?php _e('Markiert von','club-manager'); ?></th>
        <th style="width:120px"><?php _e('Am','club-manager'); ?></th>
        <th style="width:140px"><?php _e('Aktionen','club-manager'); ?></th>
    </tr></thead>
    <tbody>
    <?php foreach ($ignored_groups as $ig): ?>
    <tr>
        <td data-label="<?php esc_attr_e('Mitglieder','club-manager'); ?>">
            <?php
            $names = array_map( fn($m) => esc_html($m->first_name.' '.$m->last_name.' (#'.($m->member_number ?: $m->id).')'), $ig->members );
            echo implode(' · ', $names);
            ?>
        </td>
        <td data-label="<?php esc_attr_e('Grund','club-manager'); ?>"><?php echo esc_html($ig->note ?: '—'); ?></td>
        <td data-label="<?php esc_attr_e('Markiert von','club-manager'); ?>"><?php echo esc_html($ig->ignored_by_name ?: '—'); ?></td>
        <td data-label="<?php esc_attr_e('Am','club-manager'); ?>"><?php echo date_i18n('d.m.Y', strtotime($ig->ignored_at)); ?></td>
        <td data-label="">
            <form method="post" action="<?php echo admin_url('admin-post.php'); ?>" style="display:inline" onsubmit="return confirm('<?php esc_attr_e('Markierung zurücksetzen? Die Gruppe erscheint dann wieder als mögliche Dublette.','club-manager'); ?>')">
                <?php wp_nonce_field('tb_unignore_duplicate'); ?>
                <input type="hidden" name="action"    value="tb_unignore_duplicate">
                <input type="hidden" name="ignore_id" value="<?php echo $ig->id; ?>">
                <button type="submit" class="button button-small">↺ <?php _e('Zurücksetzen','club-manager'); ?></button>
            </form>
        </td>
    </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<?php endif; ?>

<?php endif; // merge_ids check ?>
</div>
