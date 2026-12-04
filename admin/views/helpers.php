<?php if ( ! defined('ABSPATH') ) exit;
if ( ! current_user_can('administrator') ) wp_die( __('Nur für Administratoren.', 'club-manager') );
?>
<div class="wrap tb-admin">
<h1>🔐 <?php _e('Helfer & Berechtigungen', 'club-manager'); ?></h1>

<p class="description" style="max-width:760px">
    <?php _e('Hier verwaltest du, welche Personen Zugriff auf das Club-Manager-Backend haben. Es gibt drei Stufen:', 'club-manager'); ?>
</p>

<div style="display:grid;grid-template-columns:repeat(3,1fr);gap:16px;max-width:900px;margin:16px 0 28px">
    <div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:8px;padding:16px">
        <strong>🎾 <?php _e('Vereinsmitglied','club-manager'); ?></strong>
        <p style="font-size:13px;color:#555;margin:6px 0 0">
            <?php _e('Kann nur über die Website buchen. Kein Zugriff auf das WordPress-Backend, auch nicht teilweise.', 'club-manager'); ?>
        </p>
    </div>
    <div style="background:#fffbeb;border:1px solid #fde68a;border-radius:8px;padding:16px">
        <strong>🛠️ <?php _e('Vereinshelfer','club-manager'); ?></strong>
        <p style="font-size:13px;color:#555;margin:6px 0 0">
            <?php _e('Eingeschränkter Backend-Zugriff – nur das Club-Manager-Menü. IBAN, SEPA und Plugin-Einstellungen bleiben unsichtbar. Rechte sind pro Person granular einstellbar.', 'club-manager'); ?>
        </p>
    </div>
    <div style="background:#eff6ff;border:1px solid #bfdbfe;border-radius:8px;padding:16px">
        <strong>👑 <?php _e('Administrator','club-manager'); ?></strong>
        <p style="font-size:13px;color:#555;margin:6px 0 0">
            <?php _e('Voller Zugriff auf alles, inklusive sensibler Daten (Bankverbindungen, API-Keys, Einstellungen).', 'club-manager'); ?>
        </p>
    </div>
</div>

<?php
// ── Helfer-Liste ──────────────────────────────────────────────
$helpers = get_users(['role' => 'tb_helper']);
$members_count = count(get_users(['role' => 'tb_member']));
$admins_count  = count(get_users(['role' => 'administrator']));
?>

<h2><?php _e('Aktuelle Vereinshelfer', 'club-manager'); ?></h2>
<?php if (empty($helpers)): ?>
<p><?php _e('Noch keine Vereinshelfer angelegt.', 'club-manager'); ?></p>
<?php else: ?>
<table class="widefat fixed striped tb-responsive-table" style="max-width:900px">
    <thead><tr>
        <th><?php _e('Name','club-manager'); ?></th>
        <th><?php _e('E-Mail','club-manager'); ?></th>
        <th><?php _e('Berechtigungen','club-manager'); ?></th>
        <th style="width:160px"><?php _e('Aktionen','club-manager'); ?></th>
    </tr></thead>
    <tbody>
    <?php foreach ($helpers as $h): ?>
    <tr>
        <td data-label="<?php esc_attr_e('Name','club-manager'); ?>"><strong><?php echo esc_html($h->display_name); ?></strong></td>
        <td data-label="<?php esc_attr_e('E-Mail','club-manager'); ?>"><?php echo esc_html($h->user_email); ?></td>
        <td data-label="<?php esc_attr_e('Berechtigungen','club-manager'); ?>">
            <?php
            $h_perms = get_user_meta( $h->ID, 'tb_helper_permissions', true );
            $h_perms = is_array($h_perms) ? $h_perms : [];
            foreach (TB_Roles::HELPER_CAPS as $cap => $label):
                $has = in_array($cap, $h_perms, true); ?>
                <span style="display:inline-block;margin:2px 4px 2px 0;padding:2px 8px;border-radius:10px;font-size:11px;background:<?php echo $has ? '#d1fae5' : '#f3f4f6'; ?>;color:<?php echo $has ? '#065f46' : '#9ca3af'; ?>">
                    <?php echo $has ? '✓' : '✕'; ?> <?php echo esc_html($label); ?>
                </span>
            <?php endforeach; ?>
            
        </td>
        <td data-label="">
            <a href="<?php echo admin_url('admin.php?page=tennis-helpers&edit='.$h->ID); ?>" class="button button-small"><?php _e('Bearbeiten','club-manager'); ?></a>
            <form method="post" action="<?php echo admin_url('admin-post.php'); ?>" style="display:inline" onsubmit="return confirm('<?php esc_attr_e('Helfer-Rolle entfernen? Die Person wird wieder zum normalen Mitglied.','club-manager'); ?>')">
                <?php wp_nonce_field('tb_revoke_helper'); ?>
                <input type="hidden" name="action"  value="tb_revoke_helper">
                <input type="hidden" name="user_id" value="<?php echo $h->ID; ?>">
                <button type="submit" class="button button-small button-link-delete"><?php _e('Entfernen','club-manager'); ?></button>
            </form>
        </td>
    </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<?php endif; ?>

<?php
$edit_id = absint($_GET['edit'] ?? 0);
$edit_user = $edit_id ? get_user_by('id', $edit_id) : null;
?>

<!-- ── Helfer bearbeiten / ernennen ─────────────────────────── -->
<h2 style="margin-top:32px">
    <?php echo $edit_user
        ? sprintf(__('Berechtigungen bearbeiten: %s','club-manager'), esc_html($edit_user->display_name))
        : __('Neuen Helfer ernennen','club-manager'); ?>
</h2>

<form method="post" action="<?php echo admin_url('admin-post.php'); ?>" style="max-width:600px;background:#f9f9f9;border:1px solid #ddd;border-radius:8px;padding:20px">
    <?php wp_nonce_field('tb_save_helper'); ?>
    <input type="hidden" name="action" value="tb_save_helper">

    <?php if ($edit_user): ?>
        <input type="hidden" name="user_id" value="<?php echo $edit_user->ID; ?>">
        <p><strong><?php echo esc_html($edit_user->display_name); ?></strong> (<?php echo esc_html($edit_user->user_email); ?>)</p>
    <?php else: ?>
        <table class="form-table" style="margin:0 0 14px">
            <tr><th style="width:140px"><?php _e('Bestehender Nutzer','club-manager'); ?></th>
                <td>
                    <?php
                    $existing_users = get_users(['role__not_in' => ['administrator','tb_helper'], 'number' => 200]);
                    ?>
                    <select name="user_id" required>
                        <option value="">— <?php _e('Person wählen','club-manager'); ?> —</option>
                        <?php foreach ($existing_users as $u): ?>
                        <option value="<?php echo $u->ID; ?>"><?php echo esc_html($u->display_name . ' (' . $u->user_email . ')'); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <p class="description"><?php _e('Nur Personen mit bestehendem WordPress-Account (z.B. bereits aktive Mitglieder) können zu Helfern ernannt werden.','club-manager'); ?></p>
                </td></tr>
        </table>
    <?php endif; ?>

    <h3 style="margin-bottom:10px"><?php _e('Berechtigungen', 'club-manager'); ?></h3>
    <?php
    $edit_user_perms = $edit_user ? get_user_meta( $edit_user->ID, 'tb_helper_permissions', true ) : [];
    $edit_user_perms = is_array($edit_user_perms) ? $edit_user_perms : [];
    ?>
    <table class="form-table" style="margin:0">
        <?php foreach (TB_Roles::HELPER_CAPS as $cap => $label):
            $checked = $edit_user ? in_array($cap, $edit_user_perms, true) : true; // Default: alle an bei Neuanlage
        ?>
        <tr>
            <th style="width:280px"><?php echo esc_html($label); ?></th>
            <td><label><input type="checkbox" name="caps[]" value="<?php echo esc_attr($cap); ?>" <?php checked($checked); ?>></label></td>
        </tr>
        <?php endforeach; ?>
    </table>

    <?php
    $member_categories = TB_Members::get_categories(false);
    $edit_user_cats = $edit_user ? get_user_meta( $edit_user->ID, 'tb_helper_member_categories', true ) : [];
    $edit_user_cats = is_array($edit_user_cats) ? array_map('intval', $edit_user_cats) : [];
    ?>
    <?php if ( ! empty($member_categories) ): ?>
    <h3 style="margin-bottom:6px;margin-top:20px"><?php _e('Zugriff auf Mitglieder einschränken (optional)', 'club-manager'); ?></h3>
    <p class="description" style="margin-top:0;max-width:600px"><?php _e('Nur relevant, wenn oben "Mitgliederliste einsehen" oder "Mitglieder bearbeiten/anlegen" angehakt ist. Nichts auswählen = Zugriff auf alle Kategorien (Standard). Werden hier Kategorien ausgewählt, sieht und bearbeitet der Helfer NUR Mitglieder dieser Kategorien – z.B. nützlich, um jemandem nur Zugriff auf "Kinder"/"Jugendliche" zu geben (etwa zur Pflege einer zweiten E-Mail-Adresse für Eltern).','club-manager'); ?></p>
    <div style="display:flex;flex-wrap:wrap;gap:6px 16px;padding:10px;background:#f9f9f9;border:1px solid #ddd;border-radius:4px;max-width:600px;margin-bottom:10px">
        <?php foreach ($member_categories as $mc): ?>
        <label style="font-size:13px;display:flex;align-items:center;gap:5px;cursor:pointer;min-width:140px">
            <input type="checkbox" name="member_category_ids[]" value="<?php echo $mc->id; ?>" <?php checked(in_array($mc->id, $edit_user_cats, true)); ?>>
            <?php echo esc_html($mc->name); ?>
        </label>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <p class="description" style="margin-top:10px">
        ⚠️ <?php _e('Auch mit allen Häkchen gesetzt bleiben Bankdaten (IBAN/SEPA) und Plugin-Einstellungen ausschließlich Administratoren vorbehalten.','club-manager'); ?>
    </p>

    <?php submit_button($edit_user ? __('Berechtigungen speichern','club-manager') : __('Als Helfer ernennen','club-manager')); ?>
    <?php if ($edit_user): ?>
    <a href="<?php echo admin_url('admin.php?page=tennis-helpers'); ?>" class="button"><?php _e('Abbrechen','club-manager'); ?></a>
    <?php endif; ?>
</form>

<hr style="margin:32px 0">

<p style="color:#6b7280;font-size:13px">
    <?php printf(
        __('Aktuell: %d Administrator(en), %d Vereinshelfer, %d Mitglieder mit WordPress-Login.', 'club-manager'),
        $admins_count, count($helpers), $members_count
    ); ?>
</p>
</div>
