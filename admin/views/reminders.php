<?php if ( ! defined('ABSPATH') ) exit;
if ( ! current_user_can('administrator') ) wp_die( __('Nur für Administratoren.', 'club-manager') );

$edit_id   = absint( $_GET['edit'] ?? 0 );
$edit_type = sanitize_text_field( $_GET['edit_type'] ?? '' );
$edit_rule = $edit_id ? TB_Reminders::get_rule( $edit_id ) : null;
?>
<div class="wrap tb-admin">
<h1>🎂 <?php _e('Jubiläen & Geburtstage', 'club-manager'); ?>
        <?php echo TB_Menu::new_button( 'tb-new-anniversary', __( 'Jubiläums-Regel', 'club-manager' ) ), ' ', TB_Menu::new_button( 'tb-new-birthday', __( 'Geburtstags-Regel', 'club-manager' ) ); ?></h1>

<p class="description" style="max-width:760px">
    <?php _e('Automatische Erinnerungs-E-Mails für Mitgliedschafts-Jubiläen und Geburtstage. Läuft einmal täglich im Hintergrund; pro Regel und Ereignis wird nur eine Sammel-E-Mail an die konfigurierten Empfänger verschickt, nicht mehrfach.', 'club-manager'); ?>
</p>

<?php if ( ! empty($_GET['updated']) ): ?>
    <div class="notice notice-success is-dismissible"><p><?php _e('Regel gespeichert.','club-manager'); ?></p></div>
<?php endif; ?>
<?php if ( ! empty($_GET['deleted']) ): ?>
    <div class="notice notice-success is-dismissible"><p><?php _e('Regel gelöscht.','club-manager'); ?></p></div>
<?php endif; ?>
<?php if ( ! empty($_GET['tested']) ): ?>
    <div class="notice notice-success is-dismissible"><p><?php _e('Testlauf durchgeführt – falls heute Treffer dabei waren, wurde soeben eine E-Mail verschickt (sonst passiert bei einem Testlauf nichts Sichtbares).','club-manager'); ?></p></div>
<?php endif; ?>

<form method="post" action="<?php echo admin_url('admin-post.php'); ?>" style="display:inline">
    <?php wp_nonce_field('tb_test_reminder_run'); ?>
    <input type="hidden" name="action" value="tb_test_reminder_run">
    <button type="submit" class="button" onclick="return confirm('<?php echo esc_js(__('Prüfung jetzt einmal manuell ausführen? Bei echten Treffern werden dabei sofort E-Mails versendet – nützlich zum Testen neuer Regeln.','club-manager')); ?>')">▶ <?php _e('Jetzt testweise prüfen','club-manager'); ?></button>
</form>

<!-- ═══════════════ Mitgliedschafts-Jubiläen ═══════════════ -->
<h2 style="margin-top:32px">🏆 <?php _e('Mitgliedschafts-Jubiläen','club-manager'); ?></h2>
<p class="description"><?php _e('Erinnert an runde Vereinsjubiläen anhand des Eintrittsdatums (z.B. 25 Jahre Mitgliedschaft).','club-manager'); ?></p>

<table class="widefat fixed striped tb-responsive-table" style="max-width:900px;margin-bottom:16px">
    <thead><tr>
        <th><?php _e('Status','club-manager'); ?></th>
        <th><?php _e('Jahre','club-manager'); ?></th>
        <th><?php _e('Tage vorher','club-manager'); ?></th>
        <th><?php _e('Empfänger','club-manager'); ?></th>
        <th><?php _e('Aktionen','club-manager'); ?></th>
    </tr></thead>
    <tbody>
    <?php if ( empty($anniversary_rules) ): ?>
        <tr><td colspan="5"><?php _e('Noch keine Regel angelegt.','club-manager'); ?></td></tr>
    <?php endif; ?>
    <?php foreach ($anniversary_rules as $r): ?>
        <tr>
            <td data-label="<?php esc_attr_e('Status','club-manager'); ?>">
                <span class="tb-badge <?php echo $r->is_active ? 'tb-badge--confirmed' : 'tb-badge--cancelled'; ?>">
                    <?php echo $r->is_active ? __('Aktiv','club-manager') : __('Inaktiv','club-manager'); ?>
                </span>
            </td>
            <td data-label="<?php esc_attr_e('Jahre','club-manager'); ?>"><?php echo esc_html( str_replace(',', ', ', $r->years) ); ?></td>
            <td data-label="<?php esc_attr_e('Tage vorher','club-manager'); ?>"><?php echo (int) $r->days_before; ?></td>
            <td data-label="<?php esc_attr_e('Empfänger','club-manager'); ?>"><?php echo esc_html( str_replace(',', ', ', $r->recipients) ); ?></td>
            <td data-label="">
                <a href="<?php echo admin_url('admin.php?page=tennis-reminders&edit='.$r->id.'&edit_type=anniversary#anniversary-form'); ?>" class="button button-small"><?php _e('Bearbeiten','club-manager'); ?></a>
                <form method="post" action="<?php echo admin_url('admin-post.php'); ?>" style="display:inline" onsubmit="return confirm('<?php esc_attr_e('Regel wirklich löschen?','club-manager'); ?>')">
                    <?php wp_nonce_field('tb_delete_reminder_rule'); ?>
                    <input type="hidden" name="action" value="tb_delete_reminder_rule">
                    <input type="hidden" name="id" value="<?php echo $r->id; ?>">
                    <button type="submit" class="button button-small button-link-delete">🗑</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>

<a name="anniversary-form"></a>
<details id="tb-new-anniversary" class="tb-new-form" style="background:#f9f9f9;border:1px solid #ddd;border-radius:6px;padding:14px 20px;margin-bottom:28px" <?php echo ($edit_rule && $edit_type==='anniversary') ? 'open' : ''; ?>>
    <summary style="cursor:pointer;font-weight:600;font-size:14px">
        <?php echo ($edit_rule && $edit_type==='anniversary') ? __('✏️ Jubiläums-Regel bearbeiten','club-manager') : __('➕ Neue Jubiläums-Regel','club-manager'); ?>
    </summary>
    <?php $ea = ($edit_rule && $edit_type==='anniversary') ? $edit_rule : null; $ea_years = $ea ? array_filter(explode(',', (string) $ea->years)) : []; ?>
    <form method="post" action="<?php echo admin_url('admin-post.php'); ?>" style="margin-top:12px">
        <?php wp_nonce_field('tb_save_reminder_rule'); ?>
        <input type="hidden" name="action" value="tb_save_reminder_rule">
        <input type="hidden" name="type" value="anniversary">
        <?php if ($ea): ?><input type="hidden" name="id" value="<?php echo $ea->id; ?>"><?php endif; ?>
        <table class="form-table">
            <tr><th><?php _e('Aktiv','club-manager'); ?></th>
                <td><label><input type="checkbox" name="is_active" value="1" <?php checked(!$ea || $ea->is_active); ?>> <?php _e('Regel ist aktiv','club-manager'); ?></label></td></tr>
            <tr><th><?php _e('Jubiläums-Jahre','club-manager'); ?></th>
                <td>
                    <div style="display:grid;grid-template-columns:repeat(5,64px);gap:6px 10px;max-width:400px">
                    <?php for ($y = 5; $y <= 100; $y += 5): ?>
                    <label style="display:inline-flex;align-items:center;gap:4px;white-space:nowrap"><input type="checkbox" name="years[]" value="<?php echo $y; ?>" <?php checked(in_array((string)$y, $ea_years, true)); ?>> <?php echo $y; ?></label>
                    <?php endfor; ?>
                    </div>
                    <p class="description"><?php _e('Nur bei diesen Jahren wird erinnert (z.B. 10, 25, 40 Jahre Mitgliedschaft).','club-manager'); ?></p>
                </td></tr>
            <tr><th><?php _e('Tage im Voraus','club-manager'); ?></th>
                <td><input type="number" name="days_before" min="0" max="365" value="<?php echo $ea ? (int)$ea->days_before : 14; ?>" class="small-text"></td></tr>
            <tr><th><?php _e('Empfänger','club-manager'); ?></th>
                <td><input type="text" name="recipients" value="<?php echo esc_attr($ea->recipients ?? ''); ?>" class="regular-text" placeholder="vorstand@verein.de, kassenwart@verein.de">
                    <p class="description"><?php _e('Mehrere Adressen mit Komma trennen.','club-manager'); ?></p></td></tr>
        </table>
        <?php submit_button( $ea ? __('Änderungen speichern','club-manager') : __('Regel anlegen','club-manager') ); ?>
    </form>
</details>

<!-- ═══════════════ Geburtstags-Erinnerungen ═══════════════ -->
<h2>🎂 <?php _e('Geburtstags-Erinnerungen','club-manager'); ?></h2>
<p class="description"><?php _e('Beliebig viele Regeln möglich – z.B. eine für Kinder/Jugendliche an den Jugendtrainer, eine für Erwachsene an den Vorstand.','club-manager'); ?></p>

<table class="widefat fixed striped tb-responsive-table" style="max-width:900px;margin-bottom:16px">
    <thead><tr>
        <th><?php _e('Status','club-manager'); ?></th>
        <th><?php _e('Bezeichnung','club-manager'); ?></th>
        <th><?php _e('Kategorien','club-manager'); ?></th>
        <th><?php _e('Tage vorher','club-manager'); ?></th>
        <th><?php _e('Empfänger','club-manager'); ?></th>
        <th><?php _e('Aktionen','club-manager'); ?></th>
    </tr></thead>
    <tbody>
    <?php if ( empty($birthday_rules) ): ?>
        <tr><td colspan="6"><?php _e('Noch keine Regel angelegt.','club-manager'); ?></td></tr>
    <?php endif; ?>
    <?php foreach ($birthday_rules as $r):
        $cat_ids = array_filter( array_map('absint', explode(',', (string) $r->category_ids)) );
        $cat_names = [];
        foreach ($categories as $c) { if (in_array((int)$c->id, $cat_ids, true)) $cat_names[] = $c->name; }
    ?>
        <tr>
            <td data-label="<?php esc_attr_e('Status','club-manager'); ?>">
                <span class="tb-badge <?php echo $r->is_active ? 'tb-badge--confirmed' : 'tb-badge--cancelled'; ?>">
                    <?php echo $r->is_active ? __('Aktiv','club-manager') : __('Inaktiv','club-manager'); ?>
                </span>
            </td>
            <td data-label="<?php esc_attr_e('Bezeichnung','club-manager'); ?>"><?php echo esc_html( $r->label ?: '—' ); ?></td>
            <td data-label="<?php esc_attr_e('Kategorien','club-manager'); ?>"><?php echo $cat_names ? esc_html(implode(', ', $cat_names)) : __('Alle','club-manager'); ?></td>
            <td data-label="<?php esc_attr_e('Tage vorher','club-manager'); ?>"><?php echo (int) $r->days_before; ?></td>
            <td data-label="<?php esc_attr_e('Empfänger','club-manager'); ?>"><?php echo esc_html( str_replace(',', ', ', $r->recipients) ); ?></td>
            <td data-label="">
                <a href="<?php echo admin_url('admin.php?page=tennis-reminders&edit='.$r->id.'&edit_type=birthday#birthday-form'); ?>" class="button button-small"><?php _e('Bearbeiten','club-manager'); ?></a>
                <form method="post" action="<?php echo admin_url('admin-post.php'); ?>" style="display:inline" onsubmit="return confirm('<?php esc_attr_e('Regel wirklich löschen?','club-manager'); ?>')">
                    <?php wp_nonce_field('tb_delete_reminder_rule'); ?>
                    <input type="hidden" name="action" value="tb_delete_reminder_rule">
                    <input type="hidden" name="id" value="<?php echo $r->id; ?>">
                    <button type="submit" class="button button-small button-link-delete">🗑</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>

<a name="birthday-form"></a>
<details id="tb-new-birthday" class="tb-new-form" style="background:#f9f9f9;border:1px solid #ddd;border-radius:6px;padding:14px 20px;margin-bottom:28px" <?php echo ($edit_rule && $edit_type==='birthday') ? 'open' : ''; ?>>
    <summary style="cursor:pointer;font-weight:600;font-size:14px">
        <?php echo ($edit_rule && $edit_type==='birthday') ? __('✏️ Geburtstags-Regel bearbeiten','club-manager') : __('➕ Neue Geburtstags-Regel','club-manager'); ?>
    </summary>
    <?php $eb = ($edit_rule && $edit_type==='birthday') ? $edit_rule : null; $eb_cats = $eb ? array_filter(array_map('absint', explode(',', (string) $eb->category_ids))) : []; ?>
    <form method="post" action="<?php echo admin_url('admin-post.php'); ?>" style="margin-top:12px">
        <?php wp_nonce_field('tb_save_reminder_rule'); ?>
        <input type="hidden" name="action" value="tb_save_reminder_rule">
        <input type="hidden" name="type" value="birthday">
        <?php if ($eb): ?><input type="hidden" name="id" value="<?php echo $eb->id; ?>"><?php endif; ?>
        <table class="form-table">
            <tr><th><?php _e('Aktiv','club-manager'); ?></th>
                <td><label><input type="checkbox" name="is_active" value="1" <?php checked(!$eb || $eb->is_active); ?>> <?php _e('Regel ist aktiv','club-manager'); ?></label></td></tr>
            <tr><th><?php _e('Bezeichnung','club-manager'); ?></th>
                <td><input type="text" name="label" value="<?php echo esc_attr($eb->label ?? ''); ?>" class="regular-text" placeholder="<?php esc_attr_e('z.B. Kinder & Jugendliche','club-manager'); ?>"></td></tr>
            <tr><th><?php _e('Kategorien','club-manager'); ?></th>
                <td>
                    <?php if (empty($categories)): ?>
                        <p class="description"><?php _e('Keine Kategorien vorhanden – Regel gilt dann für alle Mitglieder.','club-manager'); ?></p>
                    <?php else: foreach ($categories as $c): ?>
                    <label style="display:inline-block;margin-right:14px;min-width:140px"><input type="checkbox" name="category_ids[]" value="<?php echo $c->id; ?>" <?php checked(in_array((int)$c->id, $eb_cats, true)); ?>> <?php echo esc_html($c->name); ?></label>
                    <?php endforeach; endif; ?>
                    <p class="description"><?php _e('Nichts ausgewählt = gilt für alle Kategorien.','club-manager'); ?></p>
                </td></tr>
            <tr><th><?php _e('Tage im Voraus','club-manager'); ?></th>
                <td><input type="number" name="days_before" min="0" max="365" value="<?php echo $eb ? (int)$eb->days_before : 7; ?>" class="small-text"></td></tr>
            <tr><th><?php _e('Empfänger','club-manager'); ?></th>
                <td><input type="text" name="recipients" value="<?php echo esc_attr($eb->recipients ?? ''); ?>" class="regular-text" placeholder="jugendtrainer@verein.de">
                    <p class="description"><?php _e('Mehrere Adressen mit Komma trennen.','club-manager'); ?></p></td></tr>
        </table>
        <?php submit_button( $eb ? __('Änderungen speichern','club-manager') : __('Regel anlegen','club-manager') ); ?>
    </form>
</details>


<!-- ═══════════════ Glückwunsch an die Mitglieder ═══════════════ -->
<?php $gr = TB_Reminders::greeting_settings(); $gr_today = TB_Reminders::greeting_recipients(); ?>
<h2 style="margin-top:36px">💌 <?php _e('Geburtstagsgruß an die Mitglieder selbst','club-manager'); ?>
    <span class="tb-badge <?php echo $gr['enabled'] ? 'tb-badge--confirmed' : 'tb-badge--cancelled'; ?>" style="font-size:11px;vertical-align:middle"><?php echo $gr['enabled'] ? esc_html__('Aktiv','club-manager') : esc_html__('Ausgeschaltet','club-manager'); ?></span></h2>
<p class="description" style="max-width:760px"><?php _e('Am Geburtstag erhält das Mitglied automatisch eine Glückwunsch-E-Mail an seine hinterlegte Adresse (einmal pro Jahr). Die Funktion ist standardmäßig ausgeschaltet und sendet nichts, solange sie hier nicht aktiviert wird. Die internen Erinnerungen oben sind davon unabhängig.','club-manager'); ?></p>
<?php if ( ! empty($_GET['greeting_saved']) ): ?><div class="notice notice-success is-dismissible"><p><?php _e('Einstellungen gespeichert.','club-manager'); ?></p></div><?php endif; ?>
<?php if ( ! empty($_GET['greeting_test']) ): ?><div class="notice notice-success is-dismissible"><p><?php _e('Testmail wurde an deine E-Mail-Adresse gesendet.','club-manager'); ?></p></div><?php endif; ?>
<?php if ( ! empty($_GET['greeting_test_failed']) ): ?><div class="notice notice-error is-dismissible"><p><?php _e('Die Testmail konnte nicht gesendet werden (Mail-Einstellungen prüfen).','club-manager'); ?></p></div><?php endif; ?>

<form method="post" action="<?php echo admin_url('admin-post.php'); ?>" style="max-width:760px;background:#f9f9f9;border:1px solid #ddd;border-radius:6px;padding:14px 20px">
    <?php wp_nonce_field('tb_save_birthday_greeting'); ?>
    <input type="hidden" name="action" value="tb_save_birthday_greeting">
    <p><label><input type="checkbox" name="enabled" value="1" <?php checked($gr['enabled']); ?>> <strong><?php _e('Geburtstagsgruß an Mitglieder automatisch senden','club-manager'); ?></strong></label></p>
    <p><strong><?php _e('Kategorien','club-manager'); ?></strong><br>
        <?php foreach ($categories as $c): ?>
        <label style="display:inline-block;margin-right:14px;min-width:150px"><input type="checkbox" name="category_ids[]" value="<?php echo $c->id; ?>" <?php checked(in_array((int)$c->id, $gr['categories'], true)); ?>> <?php echo esc_html($c->name); ?></label>
        <?php endforeach; ?>
        <br><span class="description"><?php _e('Nichts ausgewählt = alle aktiven Mitglieder mit E-Mail-Adresse. Bei Kindern landet die Mail meist bei den Eltern – ggf. Kinder-Kategorien abwählen.','club-manager'); ?></span></p>
    <p><label><strong><?php _e('Betreff','club-manager'); ?></strong><br><input type="text" name="subject" class="large-text" value="<?php echo esc_attr($gr['subject']); ?>"></label></p>
    <p><label><strong><?php _e('Text','club-manager'); ?></strong><br><textarea name="body" rows="8" class="large-text"><?php echo esc_textarea($gr['body']); ?></textarea></label><br>
        <span class="description"><?php _e('Platzhalter: {vorname} {nachname} {alter} {verein}','club-manager'); ?></span></p>
    <p><label><strong><?php _e('Antwort an (optional)','club-manager'); ?></strong><br><input type="email" name="reply_to" class="regular-text" value="<?php echo esc_attr($gr['reply_to']); ?>"></label></p>
    <p style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
        <button type="submit" class="button button-primary"><?php _e('Speichern','club-manager'); ?></button>
        <span class="description"><?php printf( _n('Heute hätte %d Mitglied Geburtstag (mit E-Mail, passende Kategorie).','Heute hätten %d Mitglieder Geburtstag (mit E-Mail, passende Kategorie).', count($gr_today), 'club-manager'), count($gr_today) ); ?></span>
    </p>
</form>
<form method="post" action="<?php echo admin_url('admin-post.php'); ?>" style="margin-top:8px">
    <?php wp_nonce_field('tb_test_birthday_greeting'); ?>
    <input type="hidden" name="action" value="tb_test_birthday_greeting">
    <button type="submit" class="button">✉️ <?php _e('Testmail an meine Adresse senden','club-manager'); ?></button>
    <span class="description"><?php _e('(zuletzt gespeicherte Texte, Beispielname)','club-manager'); ?></span>
</form>

</div>
