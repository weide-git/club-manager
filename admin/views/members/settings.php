<?php if ( ! defined('ABSPATH') ) exit;
if ( ! current_user_can('administrator') ) wp_die( __('Nur für Administratoren.', 'club-manager') );
?>
<div class="wrap tb-admin">
<h1>👤 <?php _e('Mitglieder-Einstellungen', 'club-manager'); ?></h1>
<p class="description" style="max-width:760px"><?php _e('Zentral gepflegte Auswahllisten für Eintritts-/Austrittsgrund sowie die Altersstufen der Statistik. Änderungen hier wirken sich nicht auf bereits gespeicherte Mitgliederdaten aus – nur auf die künftige Auswahl im Formular.', 'club-manager'); ?></p>

<?php if ( ! empty($_GET['updated']) ): ?><div class="notice notice-success is-dismissible"><p><?php _e('Gespeichert.','club-manager'); ?></p></div><?php endif; ?>
<?php if ( ! empty($_GET['deleted']) ): ?><div class="notice notice-success is-dismissible"><p><?php _e('Gelöscht.','club-manager'); ?></p></div><?php endif; ?>

<div style="display:flex;gap:28px;flex-wrap:wrap;margin-top:20px">

<!-- ═══ Eintrittsgründe ═══ -->
<div style="flex:1;min-width:300px">
    <h2><?php _e('Eintrittsgründe','club-manager'); ?></h2>
    <table class="widefat striped" style="max-width:420px">
        <tbody>
        <?php if ( empty($entry_reasons) ): ?>
            <tr><td><?php _e('Noch keine Gründe angelegt.','club-manager'); ?></td></tr>
        <?php endif; ?>
        <?php foreach ($entry_reasons as $r): ?>
            <tr>
                <td><?php echo esc_html($r->label); ?></td>
                <td style="width:1%;white-space:nowrap">
                    <form method="post" action="<?php echo admin_url('admin-post.php'); ?>" style="display:inline" onsubmit="return confirm('<?php esc_attr_e('Grund wirklich löschen?','club-manager'); ?>')">
                        <?php wp_nonce_field('tb_delete_member_reason'); ?>
                        <input type="hidden" name="action" value="tb_delete_member_reason">
                        <input type="hidden" name="id" value="<?php echo $r->id; ?>">
                        <button type="submit" class="button button-small button-link-delete">🗑</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <form method="post" action="<?php echo admin_url('admin-post.php'); ?>" style="margin-top:10px;max-width:420px">
        <?php wp_nonce_field('tb_save_member_reason'); ?>
        <input type="hidden" name="action" value="tb_save_member_reason">
        <input type="hidden" name="type" value="entry">
        <input type="text" name="label" class="regular-text" placeholder="<?php esc_attr_e('z.B. Empfehlung durch Mitglied','club-manager'); ?>" required>
        <button type="submit" class="button">+ <?php _e('Hinzufügen','club-manager'); ?></button>
    </form>
</div>

<!-- ═══ Austrittsgründe ═══ -->
<div style="flex:1;min-width:300px">
    <h2><?php _e('Austrittsgründe','club-manager'); ?></h2>
    <table class="widefat striped" style="max-width:420px">
        <tbody>
        <?php if ( empty($exit_reasons) ): ?>
            <tr><td><?php _e('Noch keine Gründe angelegt.','club-manager'); ?></td></tr>
        <?php endif; ?>
        <?php foreach ($exit_reasons as $r): ?>
            <tr>
                <td><?php echo esc_html($r->label); ?></td>
                <td style="width:1%;white-space:nowrap">
                    <form method="post" action="<?php echo admin_url('admin-post.php'); ?>" style="display:inline" onsubmit="return confirm('<?php esc_attr_e('Grund wirklich löschen?','club-manager'); ?>')">
                        <?php wp_nonce_field('tb_delete_member_reason'); ?>
                        <input type="hidden" name="action" value="tb_delete_member_reason">
                        <input type="hidden" name="id" value="<?php echo $r->id; ?>">
                        <button type="submit" class="button button-small button-link-delete">🗑</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <form method="post" action="<?php echo admin_url('admin-post.php'); ?>" style="margin-top:10px;max-width:420px">
        <?php wp_nonce_field('tb_save_member_reason'); ?>
        <input type="hidden" name="action" value="tb_save_member_reason">
        <input type="hidden" name="type" value="exit">
        <input type="text" name="label" class="regular-text" placeholder="<?php esc_attr_e('z.B. Umzug','club-manager'); ?>" required>
        <button type="submit" class="button">+ <?php _e('Hinzufügen','club-manager'); ?></button>
    </form>
</div>

</div>

<!-- ═══ Altersstufen ═══ -->
<h2 style="margin-top:32px"><?php _e('Altersstufen (für Statistik)','club-manager'); ?></h2>
<p class="description"><?php _e('Bestimmt die Gruppierung in der Altersstruktur-Statistik unter Berichte. Die oberste Stufe kann ohne "Bis-Alter" offen bleiben (z.B. "66+").','club-manager'); ?></p>
<table class="widefat striped tb-responsive-table" style="max-width:600px">
    <thead><tr>
        <th><?php _e('Bezeichnung','club-manager'); ?></th>
        <th><?php _e('Von','club-manager'); ?></th>
        <th><?php _e('Bis','club-manager'); ?></th>
        <th><?php _e('Aktionen','club-manager'); ?></th>
    </tr></thead>
    <tbody>
    <?php if ( empty($age_brackets) ): ?>
        <tr><td colspan="4"><?php _e('Noch keine Altersstufen angelegt.','club-manager'); ?></td></tr>
    <?php endif; ?>
    <?php foreach ($age_brackets as $b): ?>
        <tr>
            <td data-label="<?php esc_attr_e('Bezeichnung','club-manager'); ?>"><?php echo esc_html($b->label); ?></td>
            <td data-label="<?php esc_attr_e('Von','club-manager'); ?>"><?php echo (int) $b->min_age; ?></td>
            <td data-label="<?php esc_attr_e('Bis','club-manager'); ?>"><?php echo $b->max_age !== null ? (int) $b->max_age : __('offen','club-manager'); ?></td>
            <td data-label="">
                <form method="post" action="<?php echo admin_url('admin-post.php'); ?>" style="display:inline" onsubmit="return confirm('<?php esc_attr_e('Altersstufe wirklich löschen?','club-manager'); ?>')">
                    <?php wp_nonce_field('tb_delete_age_bracket'); ?>
                    <input type="hidden" name="action" value="tb_delete_age_bracket">
                    <input type="hidden" name="id" value="<?php echo $b->id; ?>">
                    <button type="submit" class="button button-small button-link-delete">🗑</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<form method="post" action="<?php echo admin_url('admin-post.php'); ?>" style="margin-top:10px;display:flex;gap:8px;align-items:center;flex-wrap:wrap">
    <?php wp_nonce_field('tb_save_age_bracket'); ?>
    <input type="hidden" name="action" value="tb_save_age_bracket">
    <input type="text" name="label" placeholder="<?php esc_attr_e('Bezeichnung, z.B. 18–25','club-manager'); ?>" style="width:160px" required>
    <label><?php _e('Von','club-manager'); ?> <input type="number" name="min_age" min="0" max="120" style="width:70px" required></label>
    <label><?php _e('Bis','club-manager'); ?> <input type="number" name="max_age" min="0" max="120" style="width:70px" placeholder="<?php esc_attr_e('offen','club-manager'); ?>"></label>
    <button type="submit" class="button">+ <?php _e('Altersstufe hinzufügen','club-manager'); ?></button>
</form>


<!-- ═══ Kündigung / Austritt ═══ -->
<h2 style="margin-top:32px"><?php _e('Kündigung & Austritt','club-manager'); ?></h2>
<?php $dl = TB_Members::get_exit_deadline(); [ $dl_m, $dl_d ] = $dl ? array_map('intval', explode('-', $dl)) : [ 11, 30 ]; ?>
<form method="post" action="<?php echo admin_url('admin-post.php'); ?>" style="max-width:640px">
    <?php wp_nonce_field('tb_save_exit_settings'); ?>
    <input type="hidden" name="action" value="tb_save_exit_settings">
    <p class="description"><?php _e('Austritte wirken zum 31.12. Eine Kündigung, die bis zum Stichtag eingegangen ist, gilt zum Jahresende desselben Jahres, spätere Kündigungen zum Jahresende des Folgejahres. Bitte an die Satzung anpassen.','club-manager'); ?></p>
    <p>
        <?php _e('Kündigung bis spätestens','club-manager'); ?>
        <input type="number" name="deadline_day" min="1" max="31" value="<?php echo $dl_d; ?>" style="width:60px">
        <select name="deadline_month">
            <?php foreach ( range(1,12) as $mo ): ?>
            <option value="<?php echo $mo; ?>" <?php selected($dl_m,$mo); ?>><?php echo esc_html( date_i18n('F', mktime(0,0,0,$mo,1)) ); ?></option>
            <?php endforeach; ?>
        </select>
        <label style="margin-left:12px"><input type="checkbox" name="no_deadline" value="1" <?php checked($dl === ''); ?>> <?php _e('keine Frist (Austritt immer zum nächsten Jahresende)','club-manager'); ?></label>
    </p>
    <button type="submit" class="button"><?php _e('Speichern','club-manager'); ?></button>
</form>


<!-- ═══ Datenschutz ═══ -->
<h2 style="margin-top:32px">🔒 <?php _e('Datenschutz: Aufbewahrung ausgetretener Mitglieder','club-manager'); ?></h2>
<?php $due = TB_Privacy::get_due_members(); ?>
<form method="post" action="<?php echo admin_url('admin-post.php'); ?>" style="max-width:720px">
    <?php wp_nonce_field('tb_save_privacy_settings'); ?>
    <input type="hidden" name="action" value="tb_save_privacy_settings">
    <p><label><input type="checkbox" name="retention_enabled" value="1" <?php checked(TB_Privacy::retention_enabled()); ?>>
        <strong><?php _e('Ausgetretene Mitglieder nach Ablauf der Frist automatisch bereinigen','club-manager'); ?></strong></label></p>
    <p><?php _e('Frist ab Austrittsdatum:','club-manager'); ?>
        <input type="number" name="retention_years" min="1" max="50" value="<?php echo TB_Privacy::retention_years(); ?>" style="width:70px"> <?php _e('Jahre','club-manager'); ?></p>
    <p>
        <label style="display:block;margin-bottom:4px"><input type="radio" name="retention_mode" value="anonymize" <?php checked(TB_Privacy::retention_mode(), 'anonymize'); ?>>
            <strong><?php _e('Anonymisieren (empfohlen)','club-manager'); ?></strong> – <?php _e('Name, Kontakt-/Bankdaten, Geburtsdatum, Notizen und Website-Konto werden entfernt; Beitragsbuchungen und Statistik (Kategorie, Ein-/Austritt, Gründe, Geschlecht) bleiben erhalten.','club-manager'); ?></label>
        <label style="display:block"><input type="radio" name="retention_mode" value="delete" <?php checked(TB_Privacy::retention_mode(), 'delete'); ?>>
            <strong><?php _e('Vollständig löschen','club-manager'); ?></strong> – <?php _e('entfernt das Mitglied inkl. Beitrags- und Arbeitsstunden-Datensätze (Statistik und Buchhaltungsbelege gehen verloren).','club-manager'); ?></label>
    </p>
    <p class="description"><?php _e('Bei „Vollständig löschen“ gilt mindestens eine Frist von 10 Jahren (steuerliche Aufbewahrung). Mitglieder mit Beitrags- oder Arbeitsstunden-Datensätzen werden dabei nur anonymisiert und nicht gelöscht, damit die Buchhaltung vollständig bleibt.','club-manager'); ?></p>
    <p><label><input type="checkbox" name="delete_on_uninstall" value="1" <?php checked( TB_Database::get_setting( 'delete_data_on_uninstall', '0' ) === '1' ); ?>>
        <strong><?php _e('Beim Löschen des Plugins alle Daten entfernen','club-manager'); ?></strong></label><br>
        <span class="description"><?php _e('Standard: aus. Dann bleiben Mitglieder, Beiträge, Buchungen und Einstellungen beim Löschen des Plugins in der Datenbank erhalten. Nur einschalten, wenn wirklich alles verschwinden soll.','club-manager'); ?></span></p>
    <p class="description"><?php _e('Die Bereinigung läuft einmal täglich und ist unwiderruflich. Steuerliche Aufbewahrungsfristen für Beitragsbelege bitte mit dem Kassenwart/Steuerberater abstimmen. Standard: ausgeschaltet.','club-manager'); ?></p>
    <button type="submit" class="button button-primary"><?php _e('Speichern','club-manager'); ?></button>
</form>
<p style="margin-top:14px">
    <?php printf( _n('Aktuell würde %d ausgetretenes Mitglied von der eingestellten Frist erfasst.', 'Aktuell würden %d ausgetretene Mitglieder von der eingestellten Frist erfasst.', count($due), 'club-manager'), count($due) ); ?>
    <?php if ( $due ): ?>
    <details style="margin-top:6px"><summary style="cursor:pointer"><?php _e('Anzeigen','club-manager'); ?></summary>
        <ul style="margin:8px 0 0 18px;list-style:disc">
        <?php foreach ( $due as $d ): ?>
            <li><?php echo esc_html( $d->last_name . ', ' . $d->first_name ); ?> – <?php printf( __('Austritt %s','club-manager'), esc_html( date_i18n('d.m.Y', strtotime($d->exit_date)) ) ); ?></li>
        <?php endforeach; ?>
        </ul>
    </details>
    <?php endif; ?>
</p>

</div>
