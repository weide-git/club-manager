<?php if ( ! defined('ABSPATH') ) exit; ?>
<div class="wrap tb-admin">
<h1><?php _e('Mitgliederverwaltung', 'club-manager'); ?>
    <a href="<?php echo admin_url('admin.php?page=tennis-members&action=new'); ?>" class="page-title-action"><?php _e('+ Neu', 'club-manager'); ?></a>
    <a href="<?php echo wp_nonce_url(admin_url('admin-post.php?action=tb_export_members'), 'tb_export'); ?>" class="page-title-action"><?php _e('CSV Export', 'club-manager'); ?></a>
    <a href="<?php echo admin_url('admin.php?page=tennis-members&action=import'); ?>" class="page-title-action"><?php _e('CSV Import', 'club-manager'); ?></a>
    <a href="<?php echo admin_url('admin.php?page=tennis-member-settings'); ?>" class="page-title-action"><?php _e('⚙️ Gründe & Altersstufen', 'club-manager'); ?></a>
</h1>

<?php if ( ! empty($_GET['anonymized']) ): ?>
    <div class="notice notice-success is-dismissible"><p><?php _e('Mitglied wurde anonymisiert.','club-manager'); ?></p></div>
<?php endif; ?>
<?php if ( ! empty($_GET['privacy_error']) ): ?>
    <div class="notice notice-error is-dismissible"><p><?php echo esc_html( urldecode($_GET['privacy_error']) ); ?></p></div>
<?php endif; ?>
<?php if ( ! empty($_GET['exited']) ): ?>
    <div class="notice notice-success is-dismissible"><p><?php _e('Austritt wurde erfasst.','club-manager'); ?></p></div>
<?php endif; ?>

<?php
$action = $_GET['action'] ?? 'list';
$categories = TB_Members::get_categories(false);
$groups     = TB_Members::get_groups();
$entry_reasons = TB_Members::get_reasons('entry');
$exit_reasons  = TB_Members::get_reasons('exit');
$allowed_cats = TB_Roles::get_helper_member_categories();
if ( ! empty($allowed_cats) ) {
    $categories = array_values( array_filter( $categories, fn($c) => in_array((int)$c->id, $allowed_cats, true) ) );
}
if ( ! empty($allowed_cats) ) {
    echo '<div class="notice notice-info inline" style="margin:12px 0"><p>ℹ️ ' . esc_html__('Dein Zugriff ist auf folgende Kategorien beschränkt: ', 'club-manager') . esc_html( implode(' · ', array_map(fn($c) => $c->name, $categories)) ) . '</p></div>';
}

// ── FORMULAR: Neu / Bearbeiten ────────────────────────────────
if ( in_array($action, ['new','edit'], true) ) :
    $edit_id = absint($_GET['id'] ?? 0);
    $m = $edit_id ? TB_Members::get($edit_id) : null;

    // Kategorie-Einschränkung durchsetzen: ein auf bestimmte Kategorien
    // beschränkter Helfer darf weder ein bestehendes Mitglied außerhalb
    // dieser Kategorien öffnen, noch ein neues Mitglied außerhalb davon
    // anlegen.
    if ( ! empty($allowed_cats) ) {
        if ( $m && ! in_array( (int) $m->category_id, $allowed_cats, true ) ) {
            wp_die('Keine Berechtigung – dieses Mitglied gehört nicht zu den dir zugewiesenen Kategorien.');
        }
    }
?>
<?php if ( $m && current_user_can('administrator') ): ?>
<p><a href="<?php echo esc_url( admin_url('admin.php?page=tennis-audit&object_type=member&object_id='.(int)$m->id) ); ?>">📜 <?php _e('Änderungsverlauf dieses Mitglieds anzeigen','club-manager'); ?></a>
   &nbsp;·&nbsp; <?php _e('Datenschutz:','club-manager'); ?>
   <a href="<?php echo esc_url( wp_nonce_url( admin_url('admin-post.php?action=tb_privacy_export&format=html&id='.(int)$m->id), 'tb_privacy_export' ) ); ?>">📄 <?php _e('Datenauskunft (HTML)','club-manager'); ?></a>
   · <a href="<?php echo esc_url( wp_nonce_url( admin_url('admin-post.php?action=tb_privacy_export&format=json&id='.(int)$m->id), 'tb_privacy_export' ) ); ?>">⬇ JSON</a>
   <?php if ( $m->status === 'inactive' && empty($m->anonymized_at) ): ?>
   · <form method="post" action="<?php echo admin_url('admin-post.php'); ?>" style="display:inline" onsubmit="return confirm('<?php echo esc_js(__('Mitglied unwiderruflich anonymisieren? Name, Kontakt- und Bankdaten, Geburtsdatum und Notizen werden entfernt. Beitragsbuchungen und Statistik bleiben erhalten.','club-manager')); ?>')">
        <?php wp_nonce_field('tb_anonymize_member'); ?>
        <input type="hidden" name="action" value="tb_anonymize_member">
        <input type="hidden" name="member_id" value="<?php echo (int) $m->id; ?>">
        <button type="submit" class="button-link" style="color:#b32d2e">🔒 <?php _e('Anonymisieren (Löschanfrage)','club-manager'); ?></button>
     </form>
   <?php elseif ( ! empty($m->anonymized_at) ): ?>
   · <em><?php printf( __('anonymisiert am %s','club-manager'), esc_html( date_i18n('d.m.Y', strtotime($m->anonymized_at)) ) ); ?></em>
   <?php endif; ?>
</p>
<?php endif; ?>
<form method="post" action="<?php echo admin_url('admin-post.php'); ?>">
    <?php wp_nonce_field('tb_save_member'); ?>
    <input type="hidden" name="action"    value="tb_save_member">
    <input type="hidden" name="member_id" value="<?php echo $edit_id; ?>">

    <h2><?php echo $m ? __('Mitglied bearbeiten', 'club-manager') : __('Neues Mitglied', 'club-manager'); ?></h2>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:0 40px;">
    <table class="form-table" style="margin:0">
        <tr><th><?php _e('Mitglied-Nr.', 'club-manager'); ?></th>
            <td><input type="text" name="member_number" value="<?php echo esc_attr($m->member_number ?? ''); ?>" class="regular-text" placeholder="Auto"></td></tr>
        <tr><th><?php _e('Vorname *', 'club-manager'); ?></th>
            <td><input type="text" name="first_name" value="<?php echo esc_attr($m->first_name ?? ''); ?>" class="regular-text" required></td></tr>
        <tr><th><?php _e('Nachname *', 'club-manager'); ?></th>
            <td><input type="text" name="last_name" value="<?php echo esc_attr($m->last_name ?? ''); ?>" class="regular-text" required></td></tr>
        <tr><th><?php _e('E-Mail', 'club-manager'); ?></th>
            <td><input type="email" id="tb-m-email" name="email" value="<?php echo esc_attr($m->email ?? ''); ?>" class="regular-text"><?php echo TB_Security::email_typo_script('tb-m-email'); ?></td></tr>
        <tr><th><?php _e('2. E-Mail-Adresse', 'club-manager'); ?></th>
            <td><input type="email" name="email2" value="<?php echo esc_attr($m->email2 ?? ''); ?>" class="regular-text">
                <p class="description"><?php _e('Optional – z.B. der zweite Elternteil bei einem Kind/Jugendlichen, der informiert werden soll, aber nicht selbst Mitglied ist. Erhält beim Massenversand über "E-Mail an Mitglieder" automatisch ebenfalls eine Kopie.','club-manager'); ?></p>
            </td></tr>
        <tr><th><?php _e('Telefon', 'club-manager'); ?></th>
            <td><input type="text" name="phone" value="<?php echo esc_attr($m->phone ?? ''); ?>" class="regular-text"></td></tr>
        <tr><th><?php _e('Mobil', 'club-manager'); ?></th>
            <td><input type="text" name="mobile" value="<?php echo esc_attr($m->mobile ?? ''); ?>" class="regular-text"></td></tr>
        <tr><th><?php _e('Geburtsdatum', 'club-manager'); ?></th>
            <td><input type="date" name="birthdate" value="<?php echo esc_attr($m->birthdate ?? ''); ?>"></td></tr>
        <tr><th><?php _e('Geschlecht', 'club-manager'); ?></th>
            <td><select name="gender">
                <option value="">—</option>
                <option value="m" <?php selected($m->gender ?? '','m'); ?>>Männlich</option>
                <option value="f" <?php selected($m->gender ?? '','f'); ?>>Weiblich</option>
                <option value="d" <?php selected($m->gender ?? '','d'); ?>>Divers</option>
            </select></td></tr>
        <?php if ( class_exists('TB_BSB') && TB_BSB::multi() ): $tb_all = TB_BSB::all_depts(); $tb_has = array_map( 'intval', explode( ',', (string) ( $m->departments ?? '' ) ) ); ?>
        <tr><th><?php _e('Abteilungen', 'club-manager'); ?></th>
            <td><input type="hidden" name="departments_present" value="1">
                <?php foreach ( TB_BSB::depts() as $tb_c ): ?><label style="margin-right:14px;white-space:nowrap"><input type="checkbox" name="departments[]" value="<?php echo (int) $tb_c; ?>" <?php checked( in_array( $tb_c, $tb_has, true ) ); ?>> <?php echo esc_html( $tb_all[ $tb_c ] ?? $tb_c ); ?></label><?php endforeach; ?>
                <p class="description"><?php printf( esc_html__('Für die BSB-Bestandserhebung. Ohne Auswahl gilt die Standard-Abteilung (%s).','club-manager'), esc_html( $tb_all[ TB_BSB::default_dept() ] ?? '' ) ); ?></p></td></tr>
        <?php endif; ?>
        <tr><th><?php _e('Zweitmitgliedschaft', 'club-manager'); ?></th>
            <td><label><input type="hidden" name="is_dual_membership" value="0">
                <input type="checkbox" name="is_dual_membership" value="1" <?php checked($m->is_dual_membership ?? 0, 1); ?>>
                <?php _e('Ist bereits Mitglied in einem anderen Verein','club-manager'); ?></label>
                <p class="description"><?php _e('Wirkt sich auf Beitrag und/oder Arbeitsstunden-Pflicht aus, falls für die Kategorie ein Zweitmitgliedschafts-Rabatt hinterlegt ist (siehe Beiträge & Stunden → Kategorien & Tarife).','club-manager'); ?></p>
            </td></tr>
        <?php if ( ! empty( $m->id ) ): // Individuelle Befreiung / Sonderregelung (nur beim Bearbeiten)
            $tb_ov = function ( $key, $label, $unit, $hint ) use ( $m ) {
                $v = $m->{ $key . '_override' } ?? null; $mode = ( $v === null || $v === '' ) ? '' : ( (float) $v == 0 ? 'free' : 'custom' );
                $until = $m->{ $key . '_override_until' } ?? ''; $reason = $m->{ $key . '_override_reason' } ?? ''; ?>
        <tr><th><?php echo esc_html( $label ); ?></th>
            <td><select name="<?php echo $key; ?>_mode" onchange="this.parentNode.querySelector('.tb-ov-v').style.display=this.value==='custom'?'inline':'none'">
                    <option value=""><?php _e( 'Normal (nach Kategorie)', 'club-manager' ); ?></option>
                    <option value="free" <?php selected( $mode, 'free' ); ?>><?php _e( 'Ganz befreit', 'club-manager' ); ?></option>
                    <option value="custom" <?php selected( $mode, 'custom' ); ?>><?php _e( 'Sonderregelung', 'club-manager' ); ?></option></select>
                <span class="tb-ov-v" style="display:<?php echo $mode === 'custom' ? 'inline' : 'none'; ?>"><input type="number" step="0.01" min="0" name="<?php echo $key; ?>_value" value="<?php echo $mode === 'custom' ? esc_attr( (float) $v ) : ''; ?>" style="width:90px"> <?php echo esc_html( $unit ); ?></span>
                · <?php _e( 'gültig bis Jahr', 'club-manager' ); ?> <input type="number" name="<?php echo $key; ?>_until" min="2000" max="2100" value="<?php echo esc_attr( $until ); ?>" style="width:80px" placeholder="<?php esc_attr_e( 'unbefristet', 'club-manager' ); ?>">
                · <input type="text" name="<?php echo $key; ?>_reason" value="<?php echo esc_attr( $reason ); ?>" placeholder="<?php esc_attr_e( 'Grund (z. B. Ehrenmitglied)', 'club-manager' ); ?>" style="width:240px" maxlength="200">
                <p class="description"><?php echo esc_html( $hint ); ?></p></td></tr>
        <?php }; ?>
        <input type="hidden" name="override_present" value="1">
        <?php $tb_ov( 'fee', __( 'Beitrag individuell', 'club-manager' ), '€', __( 'Ersetzt den Kategorie-Beitrag. „Ganz befreit“ erzeugt keinen Beitragsposten; ein schon offener Posten wird als erlassen abgeschlossen. Ohne Jahr gilt es, bis du es zurücknimmst.', 'club-manager' ) );
              $tb_ov( 'work', __( 'Arbeitsdienst individuell', 'club-manager' ), 'Std.', __( 'Ersetzt das Stunden-Soll aus Kategorie, Alters- und Zweitmitglieds-Regel. „Ganz befreit“ = keine Stunden und keine Ersatzzahlung.', 'club-manager' ) ); ?>
        <?php endif; ?>
        <tr><th><?php _e('Status', 'club-manager'); ?></th>
            <td><select name="status">
                <option value="active"   <?php selected($m->status ?? 'active','active'); ?>><?php _e('Aktiv', 'club-manager'); ?></option>
                <option value="inactive" <?php selected($m->status ?? '','inactive'); ?>><?php _e('Inaktiv', 'club-manager'); ?></option>
                <option value="pending"  <?php selected($m->status ?? '','pending'); ?>><?php _e('Ausstehend', 'club-manager'); ?></option>
            </select></td></tr>
    </table>

    <table class="form-table" style="margin:0">
        <tr><th><?php _e('Straße', 'club-manager'); ?></th>
            <td><input type="text" name="street" value="<?php echo esc_attr($m->street ?? ''); ?>" class="regular-text"></td></tr>
        <tr><th><?php _e('PLZ', 'club-manager'); ?></th>
            <td><input type="text" name="zip" value="<?php echo esc_attr($m->zip ?? ''); ?>" style="width:100px"></td></tr>
        <tr><th><?php _e('Ort', 'club-manager'); ?></th>
            <td><input type="text" name="city" value="<?php echo esc_attr($m->city ?? ''); ?>" class="regular-text"></td></tr>
        <tr><th><?php _e('Kategorie', 'club-manager'); ?></th>
            <td><select name="category_id">
                <option value="">— <?php _e('keine', 'club-manager'); ?> —</option>
                <?php foreach ($categories as $c): ?>
                <option value="<?php echo $c->id; ?>" <?php selected($m->category_id ?? 0, $c->id); ?>>
                    <?php echo esc_html($c->name); ?> (<?php echo number_format($c->annual_fee,2,',','.'); ?> €/Jahr)
                </option>
                <?php endforeach; ?>
            </select></td></tr>
        <tr><th><?php _e('Gruppe', 'club-manager'); ?></th>
            <td><select name="group_id">
                <option value="">— <?php _e('keine', 'club-manager'); ?> —</option>
                <?php foreach ($groups as $g): ?>
                <option value="<?php echo $g->id; ?>" <?php selected($m->group_id ?? 0, $g->id); ?>><?php echo esc_html($g->name); ?></option>
                <?php endforeach; ?>
            </select></td></tr>
        <tr><th><?php _e('Eintrittsdatum', 'club-manager'); ?></th>
            <td><input type="date" name="entry_date" value="<?php echo esc_attr($m->entry_date ?? ''); ?>"></td></tr>
        <tr><th><?php _e('Eintrittsgrund', 'club-manager'); ?></th>
            <td><select name="entry_reason">
                <option value=""><?php _e('— keine Angabe —','club-manager'); ?></option>
                <?php
                $current_entry_reason = $m->entry_reason ?? '';
                $entry_reason_matched = false;
                foreach ($entry_reasons as $r):
                    if ($r->label === $current_entry_reason) $entry_reason_matched = true;
                ?>
                <option value="<?php echo esc_attr($r->label); ?>" <?php selected($current_entry_reason, $r->label); ?>><?php echo esc_html($r->label); ?></option>
                <?php endforeach; ?>
                <?php if ($current_entry_reason && ! $entry_reason_matched): ?>
                <option value="<?php echo esc_attr($current_entry_reason); ?>" selected><?php echo esc_html($current_entry_reason); ?> (<?php _e('bisheriger Freitext','club-manager'); ?>)</option>
                <?php endif; ?>
            </select>
            <p class="description"><?php printf( __('Weitere Gründe unter %s pflegbar.','club-manager'), '<a href="'.admin_url('admin.php?page=tennis-member-settings').'">Mitglieder-Einstellungen</a>' ); ?></p>
            </td></tr>
        <tr><th><?php _e('Austrittsdatum', 'club-manager'); ?></th>
            <td><input type="date" name="exit_date" value="<?php echo esc_attr($m->exit_date ?? ''); ?>"></td></tr>
        <tr><th><?php _e('Kündigung eingegangen am', 'club-manager'); ?></th>
            <td><input type="date" name="cancellation_date" value="<?php echo esc_attr($m->cancellation_date ?? ''); ?>"></td></tr>
        <tr><th><?php _e('Geplanter Austritt zum', 'club-manager'); ?></th>
            <td><input type="date" name="planned_exit_date" value="<?php echo esc_attr($m->planned_exit_date ?? ''); ?>">
                <p class="description"><?php _e('Vorgemerkter Austritt: Das Mitglied wird nach diesem Datum automatisch inaktiv. Feld leeren = Kündigung zurücknehmen.','club-manager'); ?></p></td></tr>
        <tr><th><?php _e('Austrittsgrund', 'club-manager'); ?></th>
            <td><select name="exit_reason">
                <option value=""><?php _e('— keine Angabe —','club-manager'); ?></option>
                <?php
                $current_exit_reason = $m->exit_reason ?? '';
                $exit_reason_matched = false;
                foreach ($exit_reasons as $r):
                    if ($r->label === $current_exit_reason) $exit_reason_matched = true;
                ?>
                <option value="<?php echo esc_attr($r->label); ?>" <?php selected($current_exit_reason, $r->label); ?>><?php echo esc_html($r->label); ?></option>
                <?php endforeach; ?>
                <?php if ($current_exit_reason && ! $exit_reason_matched): ?>
                <option value="<?php echo esc_attr($current_exit_reason); ?>" selected><?php echo esc_html($current_exit_reason); ?> (<?php _e('bisheriger Freitext','club-manager'); ?>)</option>
                <?php endif; ?>
            </select>
            <p class="description"><?php _e('Für einen ordentlichen Austritt lieber den Button "Austritt" in der Mitgliederliste nutzen (setzt Status, Datum und Grund zusammen) – hier nur zur nachträglichen Korrektur.','club-manager'); ?></p>
            </td></tr>
        <?php if ( current_user_can('administrator') ): // SEPA/IBAN nur für Administratoren sichtbar ?>
        <tr><th><?php _e('Bezahlt über', 'club-manager'); ?></th>
            <td><select name="paid_via_member_id" id="tb-paid-via-select">
                <option value=""><?php _e('— eigene Bankverbindung —','club-manager'); ?></option>
                <?php
                $other_members = TB_Members::get_list(['status'=>'', 'limit'=>9999]);
                foreach ($other_members as $om):
                    if ($edit_id && $om->id == $edit_id) continue; // nicht sich selbst
                ?>
                <option value="<?php echo $om->id; ?>" <?php selected($m->paid_via_member_id ?? '', $om->id); ?>><?php echo esc_html($om->member_number.' – '.$om->last_name.', '.$om->first_name); ?></option>
                <?php endforeach; ?>
            </select>
            <p class="description"><?php _e('Falls der Beitrag dieser Person über die Bankverbindung eines anderen Mitglieds eingezogen wird (z.B. Kind über Elternkonto) – dann bleibt das eigene IBAN-Feld leer und wird nicht als fehlend markiert. Beim SEPA-Export wird automatisch die Bankverbindung der verknüpften Person verwendet.','club-manager'); ?></p>
            <?php if ( $edit_id && empty($m->iban) && empty($m->paid_via_member_id) ):
                $suggestions = TB_Members::suggest_payers($edit_id);
                if ( $suggestions ): ?>
            <div style="margin-top:6px;padding:8px;background:#fff8e5;border:1px solid #f0d78c;border-radius:4px;font-size:13px">
                <strong><?php _e('💡 Vorschläge (bitte prüfen, keine automatische Zuordnung):','club-manager'); ?></strong><br>
                <?php foreach ($suggestions as $s): ?>
                <a href="#" onclick="document.getElementById('tb-paid-via-select').value='<?php echo (int)$s['id']; ?>'; return false;" style="margin-right:14px">
                    <?php echo esc_html($s['name']); ?> <span style="color:#787c82">(<?php echo esc_html($s['reason']); ?>)</span>
                </a>
                <?php endforeach; ?>
            </div>
            <?php endif; endif; ?>
            </td></tr>
        <tr><th><?php _e('IBAN', 'club-manager'); ?></th>
            <td><input type="text" name="iban" value="<?php echo esc_attr($m->iban ?? ''); ?>" class="regular-text" placeholder="DE00 0000 0000 0000 0000 00"></td></tr>
        <tr><th><?php _e('BIC', 'club-manager'); ?></th>
            <td><input type="text" name="bic" value="<?php echo esc_attr($m->bic ?? ''); ?>" style="width:150px"></td></tr>
        <tr><th><?php _e('Kontoinhaber', 'club-manager'); ?></th>
            <td><input type="text" name="account_holder" value="<?php echo esc_attr($m->account_holder ?? ''); ?>" class="regular-text"></td></tr>
        <tr><th><?php _e('SEPA-Mandats-Nr.', 'club-manager'); ?></th>
            <td><input type="text" name="sepa_mandate" value="<?php echo esc_attr($m->sepa_mandate ?? ''); ?>" style="width:150px"></td></tr>
        <tr><th><?php _e('SEPA unterzeichnet', 'club-manager'); ?></th>
            <td><input type="date" name="sepa_signed" value="<?php echo esc_attr($m->sepa_signed ?? ''); ?>"></td></tr>
        <?php else: ?>
        <tr><th><?php _e('Bankdaten', 'club-manager'); ?></th>
            <td><em style="color:#6b7280"><?php _e('Nur für Administratoren sichtbar','club-manager'); ?></em></td></tr>
        <?php endif; ?>
        <tr><th><?php _e('Notizen', 'club-manager'); ?></th>
            <td><textarea name="notes" rows="3" class="large-text"><?php echo esc_textarea($m->notes ?? ''); ?></textarea></td></tr>
    </table>
    </div>

    <?php submit_button($m ? __('Speichern', 'club-manager') : __('Mitglied anlegen', 'club-manager')); ?>
    <a href="<?php echo admin_url('admin.php?page=tennis-members'); ?>" class="button"><?php _e('Abbrechen', 'club-manager'); ?></a>
</form>

<?php elseif ($action === 'import'): ?>
<h2><?php _e('CSV-Import', 'club-manager'); ?></h2>
<p class="description"><?php _e('Datei muss UTF-8-kodiert sein, Trennzeichen <code>;</code>. Erste Zeile: Spaltenköpfe.', 'club-manager'); ?></p>
<p><?php _e('Erwartete Spalten:', 'club-manager'); ?> <code>first_name;last_name;email;phone;birthdate;entry_date;category_id;member_number;street;zip;city;iban;bic</code></p>
<form method="post" enctype="multipart/form-data" action="<?php echo admin_url('admin-post.php'); ?>">
    <?php wp_nonce_field('tb_import_members'); ?>
    <input type="hidden" name="action" value="tb_import_members">
    <table class="form-table">
        <tr><th><?php _e('CSV-Datei', 'club-manager'); ?></th>
            <td><input type="file" name="csv_file" accept=".csv" required></td></tr>
    </table>
    <?php submit_button(__('Importieren', 'club-manager')); ?>
</form>

<?php else: // LIST VIEW ?>
<?php
$search        = sanitize_text_field($_GET['s'] ?? '');
$filter_cat    = absint($_GET['cat'] ?? 0);
$filter_status = sanitize_text_field($_GET['status'] ?? 'active');
$filter_field  = sanitize_text_field($_GET['field'] ?? '');
$filter_op     = sanitize_text_field($_GET['op'] ?? '');
$filter_value  = sanitize_text_field($_GET['value'] ?? '');
$filter_preset = sanitize_text_field($_GET['preset'] ?? '');
$members       = TB_Members::get_list(['search'=>$search,'category_id'=>$filter_cat?:null,'category_ids'=>$allowed_cats ?: null,'status'=>$filter_status,'field'=>$filter_field,'op'=>$filter_op,'value'=>$filter_value,'preset'=>$filter_preset,'limit'=>200]);
$total         = TB_Members::count();

// Prüfen ob Mitgliedsnummern noch wie Namen aussehen (enthalten Leerzeichen)
global $wpdb;
$bad_numbers = (int) $wpdb->get_var(
    "SELECT COUNT(*) FROM {$wpdb->prefix}tb_members WHERE member_number LIKE '% %'"
);
if ( $bad_numbers > 0 ) : ?>
<div class="notice notice-warning" style="margin-bottom:12px">
    <p>
        <strong>⚠️ <?php printf('%d Mitglieder haben noch einen Namen als Nummer.', $bad_numbers); ?></strong>
        &nbsp;→&nbsp;
        <a href="#" onclick="
            document.querySelector('[name=bulk_action]').value='fix_numbers';
            document.getElementById('tb-bulk-form').onsubmit=null;
            document.getElementById('tb-bulk-form').submit();
            return false;
        " class="button button-primary button-small">Nummern jetzt neu vergeben (0001–…)</a>
    </p>
</div>
<?php endif;

$open_requests = (int) $wpdb->get_var(
    "SELECT COUNT(*) FROM {$wpdb->prefix}tb_members WHERE status = 'pending_approval'"
);
if ( $open_requests > 0 ) : ?>
<div class="notice notice-info" style="margin-bottom:12px">
    <p>
        <strong>🕐 <?php printf( _n('%d Beitrittsantrag wartet auf Freigabe.', '%d Beitrittsanträge warten auf Freigabe.', $open_requests, 'club-manager'), $open_requests ); ?></strong>
        &nbsp;→&nbsp;
        <a href="<?php echo admin_url('admin.php?page=tennis-members&status=pending_approval'); ?>" class="button button-primary button-small">
            <?php _e('Anzeigen','club-manager'); ?>
        </a>
    </p>
</div>
<?php endif;

// Hinweis nur für Nutzer mit dem Recht "Mitglieder bearbeiten/anlegen" (nur die
// können die Bankverbindung ergänzen). Bei kategorie-beschränktem Zugriff zählen
// nur Mitglieder der erlaubten Kategorien – passend zur Liste hinter "Anzeigen".
$missing_iban_count = 0;
if ( TB_Roles::user_can('tb_manage_members') ) {
    $iban_sql = "SELECT COUNT(*) FROM {$wpdb->prefix}tb_members WHERE status = 'active' AND (iban = '' OR iban IS NULL) AND paid_via_member_id IS NULL";
    if ( ! empty($allowed_cats) ) {
        $iban_sql .= ' AND category_id IN (' . implode(',', array_map('intval', $allowed_cats)) . ')';
    }
    $missing_iban_count = (int) $wpdb->get_var( $iban_sql );
}
$bad_ibans = TB_Roles::user_can('tb_manage_members') ? TB_Members::invalid_ibans() : [];
if ( $bad_ibans ) : ?>
<div class="notice notice-error" style="margin-bottom:12px"><p>
    <strong>⚠ <?php printf( _n('%d aktives Mitglied hat eine fehlerhafte IBAN (zu kurz/lang oder Tippfehler).', '%d aktive Mitglieder haben eine fehlerhafte IBAN (zu kurz/lang oder Tippfehler).', count($bad_ibans), 'club-manager'), count($bad_ibans) ); ?></strong>
    <?php echo esc_html( implode( ', ', array_map( fn($b) => $b['name'], array_slice( $bad_ibans, 0, 5 ) ) ) . ( count($bad_ibans) > 5 ? ' …' : '' ) ); ?>
    &nbsp;→&nbsp;<a href="<?php echo esc_url( admin_url('admin.php?page=tennis-members&preset=invalid_iban') ); ?>" class="button button-small"><?php _e('Anzeigen','club-manager'); ?></a>
</p></div>
<?php endif;
if ( $missing_iban_count > 0 ) : ?>
<div class="notice notice-warning" style="margin-bottom:12px">
    <p>
        <strong>⚠ <?php printf( _n('%d aktives Mitglied ohne Bankverbindung.', '%d aktive Mitglieder ohne Bankverbindung.', $missing_iban_count, 'club-manager'), $missing_iban_count ); ?></strong>
        &nbsp;→&nbsp;
        <a href="<?php echo admin_url('admin.php?page=tennis-members&preset=missing_own_iban'); ?>" class="button button-small">
            <?php _e('Anzeigen','club-manager'); ?>
        </a>
    </p>
</div>
<?php endif;

$duplicate_groups = TB_Members::find_duplicate_groups();
if ( ! empty($duplicate_groups) ) : ?>
<div class="notice notice-warning" style="margin-bottom:12px">
    <p>
        <strong>🔗 <?php printf( _n('%d mögliche Dublette gefunden.', '%d mögliche Dubletten gefunden.', count($duplicate_groups), 'club-manager'), count($duplicate_groups) ); ?></strong>
        &nbsp;→&nbsp;
        <a href="<?php echo admin_url('admin.php?page=tennis-duplicates'); ?>" class="button button-primary button-small">
            <?php _e('Zusammenführen','club-manager'); ?>
        </a>
    </p>
</div>
<?php endif; ?>
<!-- Filter + Suche -->
<form method="get" id="tb-member-filter" style="display:flex;gap:8px;align-items:center;margin-bottom:12px;flex-wrap:wrap">
    <input type="hidden" name="page" value="tennis-members">
    <input type="search" name="s" value="<?php echo esc_attr($search); ?>" placeholder="<?php esc_attr_e('Suchen…','club-manager'); ?>" class="regular-text">
    <select name="cat">
        <option value=""><?php _e('Alle Kategorien','club-manager'); ?></option>
        <?php foreach ($categories as $c): ?>
        <option value="<?php echo $c->id; ?>" <?php selected($filter_cat,$c->id); ?>><?php echo esc_html($c->name); ?></option>
        <?php endforeach; ?>
    </select>
    <select name="status">
        <option value="active"           <?php selected($filter_status,'active'); ?>><?php _e('Aktiv','club-manager'); ?></option>
        <option value="pending_approval" <?php selected($filter_status,'pending_approval'); ?>>🕐 <?php _e('Zur Freigabe','club-manager'); ?></option>
        <option value="inactive"         <?php selected($filter_status,'inactive'); ?>><?php _e('Inaktiv','club-manager'); ?></option>
        <option value=""                 <?php selected($filter_status,''); ?>><?php _e('Alle','club-manager'); ?></option>
    </select>
    <select name="field" id="tb-filter-field" onchange="tbUpdateFilterUI()">
        <option value=""><?php _e('— Feld wählen —','club-manager'); ?></option>
        <option value="iban"          data-type="encrypted" <?php selected($filter_field,'iban'); ?>><?php _e('Bankverbindung (IBAN)','club-manager'); ?></option>
        <option value="sepa_mandate"  data-type="encrypted" <?php selected($filter_field,'sepa_mandate'); ?>><?php _e('SEPA-Mandatsreferenz','club-manager'); ?></option>
        <option value="email"         data-type="text"      <?php selected($filter_field,'email'); ?>><?php _e('E-Mail','club-manager'); ?></option>
        <option value="phone"         data-type="text"      <?php selected($filter_field,'phone'); ?>><?php _e('Telefon','club-manager'); ?></option>
        <option value="member_number" data-type="text"      <?php selected($filter_field,'member_number'); ?>><?php _e('Mitgliedsnummer','club-manager'); ?></option>
        <option value="notes"         data-type="text"      <?php selected($filter_field,'notes'); ?>><?php _e('Notizen','club-manager'); ?></option>
        <option value="street"        data-type="text"      <?php selected($filter_field,'street'); ?>><?php _e('Straße','club-manager'); ?></option>
        <option value="city"          data-type="text"      <?php selected($filter_field,'city'); ?>><?php _e('Ort','club-manager'); ?></option>
        <option value="zip"           data-type="text"      <?php selected($filter_field,'zip'); ?>><?php _e('PLZ','club-manager'); ?></option>
        <option value="birthdate"     data-type="date_age"  <?php selected($filter_field,'birthdate'); ?>><?php _e('Geburtsdatum','club-manager'); ?></option>
        <option value="entry_date"    data-type="date"      <?php selected($filter_field,'entry_date'); ?>><?php _e('Eintrittsdatum','club-manager'); ?></option>
        <option value="exit_date"     data-type="date"      <?php selected($filter_field,'exit_date'); ?>><?php _e('Austrittsdatum','club-manager'); ?></option>
        <option value="sepa_signed"   data-type="date"      <?php selected($filter_field,'sepa_signed'); ?>><?php _e('SEPA unterzeichnet am','club-manager'); ?></option>
        <option value="paid_via"      data-type="ref"       <?php selected($filter_field,'paid_via'); ?>><?php _e('Bezahlt über anderes Mitglied','club-manager'); ?></option>
        <option value="gender"        data-type="enum"      <?php selected($filter_field,'gender'); ?>><?php _e('Geschlecht','club-manager'); ?></option>
        <option value="is_dual_membership" data-type="enum" <?php selected($filter_field,'is_dual_membership'); ?>><?php _e('Zweitmitgliedschaft','club-manager'); ?></option>
    </select>
    <select name="op" id="tb-filter-op" onchange="tbUpdateFilterUI()">
        <option value="empty"     data-types="encrypted,text,date,date_age,ref,enum" <?php selected($filter_op,'empty'); ?>><?php _e('ist leer','club-manager'); ?></option>
        <option value="not_empty" data-types="encrypted,text,date,date_age,ref,enum" <?php selected($filter_op,'not_empty'); ?>><?php _e('ist vorhanden','club-manager'); ?></option>
        <option value="contains"  data-types="text"                        <?php selected($filter_op,'contains'); ?>><?php _e('enthält …','club-manager'); ?></option>
        <option value="equals"    data-types="enum"                        <?php selected($filter_op,'equals'); ?>><?php _e('ist …','club-manager'); ?></option>
        <option value="before"    data-types="date,date_age"               <?php selected($filter_op,'before'); ?>><?php _e('vor Datum …','club-manager'); ?></option>
        <option value="after"     data-types="date,date_age"               <?php selected($filter_op,'after'); ?>><?php _e('nach Datum …','club-manager'); ?></option>
        <option value="age_gt"    data-types="date_age"                    <?php selected($filter_op,'age_gt'); ?>><?php _e('älter als … Jahre','club-manager'); ?></option>
        <option value="age_lt"    data-types="date_age"                    <?php selected($filter_op,'age_lt'); ?>><?php _e('jünger als … Jahre','club-manager'); ?></option>
    </select>
    <input type="text"   name="value" id="tb-filter-value-text"   value="<?php echo esc_attr($filter_value); ?>" placeholder="<?php esc_attr_e('Text…','club-manager'); ?>" style="display:none">
    <input type="date"   name="value" id="tb-filter-value-date"   value="<?php echo esc_attr($filter_value); ?>" style="display:none">
    <input type="number" name="value" id="tb-filter-value-number" value="<?php echo esc_attr($filter_value); ?>" min="0" max="120" placeholder="<?php esc_attr_e('Jahre','club-manager'); ?>" style="display:none;width:80px">
    <select name="value" id="tb-filter-value-select" style="display:none">
        <option value="m" <?php selected($filter_value,'m'); ?>><?php _e('Männlich','club-manager'); ?></option>
        <option value="f" <?php selected($filter_value,'f'); ?>><?php _e('Weiblich','club-manager'); ?></option>
        <option value="d" <?php selected($filter_value,'d'); ?>><?php _e('Divers','club-manager'); ?></option>
    </select>
    <select name="value" id="tb-filter-value-select-bool" style="display:none">
        <option value="1" <?php selected($filter_value,'1'); ?>><?php _e('Ja','club-manager'); ?></option>
        <option value="0" <?php selected($filter_value,'0'); ?>><?php _e('Nein','club-manager'); ?></option>
    </select>
    <script>
    function tbUpdateFilterUI() {
        var fieldSel = document.getElementById('tb-filter-field');
        var opSel    = document.getElementById('tb-filter-op');
        var type     = fieldSel.options[fieldSel.selectedIndex].dataset.type || '';

        // Nur Bedingungen anzeigen, die zum gewählten Feldtyp passen
        var firstVisible = null;
        Array.prototype.forEach.call(opSel.options, function(opt) {
            var types = (opt.dataset.types || '').split(',');
            var show = !type || types.indexOf(type) !== -1;
            opt.hidden = !show;
            if (show && firstVisible === null) firstVisible = opt.value;
        });
        if (opSel.options[opSel.selectedIndex].hidden && firstVisible !== null) {
            opSel.value = firstVisible;
        }

        // Passendes Werte-Eingabefeld zeigen (Text / Datum / Zahl-Jahre / Auswahl),
        // bei "ist leer"/"ist vorhanden" gar keins.
        var op = opSel.value;
        var textInput   = document.getElementById('tb-filter-value-text');
        var dateInput   = document.getElementById('tb-filter-value-date');
        var numberInput = document.getElementById('tb-filter-value-number');
        var selectInput = document.getElementById('tb-filter-value-select');
        var boolInput   = document.getElementById('tb-filter-value-select-bool');
        textInput.style.display = 'none'; textInput.name = '';
        dateInput.style.display = 'none'; dateInput.name = '';
        numberInput.style.display = 'none'; numberInput.name = '';
        selectInput.style.display = 'none'; selectInput.name = '';
        boolInput.style.display = 'none'; boolInput.name = '';

        if (op === 'contains') { textInput.style.display = ''; textInput.name = 'value'; }
        else if (op === 'before' || op === 'after') { dateInput.style.display = ''; dateInput.name = 'value'; }
        else if (op === 'age_gt' || op === 'age_lt') { numberInput.style.display = ''; numberInput.name = 'value'; }
        else if (op === 'equals' && fieldSel.value === 'is_dual_membership') { boolInput.style.display = ''; boolInput.name = 'value'; }
        else if (op === 'equals') { selectInput.style.display = ''; selectInput.name = 'value'; }
    }
    document.addEventListener('DOMContentLoaded', tbUpdateFilterUI);
    </script>
    <button type="submit" class="button"><?php _e('Suchen','club-manager'); ?></button>
    <a href="<?php echo admin_url('admin.php?page=tennis-members'); ?>" class="button"><?php _e('Zurücksetzen','club-manager'); ?></a>
</form>

<!-- Bulk-Aktionen -->
<form method="post" action="<?php echo admin_url('admin-post.php'); ?>" id="tb-bulk-form">
    <?php wp_nonce_field('tb_bulk_members'); ?>
    <input type="hidden" name="action" value="tb_bulk_members">

    <div style="display:flex;gap:8px;align-items:center;margin-bottom:10px;flex-wrap:wrap">
        <select name="bulk_action" id="tb-bulk-action">
            <option value="">— <?php _e('Bulk-Aktion','club-manager'); ?> —</option>
            <option value="delete"     style="color:#b32d2e"><?php _e('Endgültig löschen','club-manager'); ?></option>
            <option value="deactivate"><?php _e('Deaktivieren','club-manager'); ?></option>
            <option value="activate">  <?php _e('Aktivieren','club-manager'); ?></option>
            <option value="fix_numbers"><?php _e('Nummern neu vergeben (0001–…)','club-manager'); ?></option>
        </select>
        <button type="submit" class="button"><?php _e('Anwenden','club-manager'); ?></button>
        <span style="color:#6b7280;font-size:13px">
            <span id="tb-selected-count">0</span> <?php _e('ausgewählt','club-manager'); ?>
        </span>
        <span style="margin-left:auto;color:#6b7280;font-size:13px">
            <?php printf(__('%d Mitglieder gesamt, %d angezeigt','club-manager'), $total, count($members)); ?>
        </span>
    </div>

    <table class="widefat fixed striped tb-responsive-table">
        <?php $show_suggestions_col = ($filter_field === 'iban' && $filter_op === 'empty'); ?>
        <thead><tr>
            <th style="width:36px"><input type="checkbox" id="tb-check-all" title="Alle auswählen"></th>
            <th style="width:70px"><?php _e('Nr.','club-manager'); ?></th>
            <th><?php _e('Name','club-manager'); ?></th>
            <th><?php _e('E-Mail','club-manager'); ?></th>
            <th style="width:140px"><?php _e('Kategorie','club-manager'); ?></th>
            <th style="width:80px"><?php _e('Status','club-manager'); ?></th>
            <?php if ( $show_suggestions_col && current_user_can('administrator') ): ?>
            <th style="width:220px"><?php _e('💡 Vorschlag: Bezahlt über','club-manager'); ?></th>
            <?php endif; ?>
            <th style="width:160px"><?php _e('Aktionen','club-manager'); ?></th>
        </tr></thead>
        <tbody>
        <?php foreach ($members as $m): ?>
        <tr>
            <td data-label=""><input type="checkbox" name="member_ids[]" value="<?php echo $m->id; ?>" class="tb-row-check"></td>
            <td data-label="<?php esc_attr_e('Nr.','club-manager'); ?>"><?php echo esc_html($m->member_number ?? '—'); ?></td>
            <td data-label="<?php esc_attr_e('Name','club-manager'); ?>"><strong><?php echo esc_html($m->last_name . ', ' . $m->first_name); ?></strong>
                <?php if ( ! empty($m->planned_exit_date) && $m->status === 'active' ): ?>
                <br><span style="font-size:11px;color:#b45309" title="<?php esc_attr_e('Kündigung vorgemerkt – wird zu diesem Datum automatisch inaktiv','club-manager'); ?>">📅 <?php printf( __('Austritt zum %s','club-manager'), esc_html( date_i18n('d.m.Y', strtotime($m->planned_exit_date)) ) ); ?></span>
                <?php endif; ?>
                <?php if ( ! empty($m->paid_via_member_id) ): ?>
                <br><span style="font-size:11px;color:#787c82" title="<?php esc_attr_e('Beitrag wird über dieses Mitglied eingezogen','club-manager'); ?>">💳 <?php printf(__('zahlt über %s','club-manager'), esc_html($m->paid_via_name)); ?></span>
                <?php endif; ?>
            </td>
            <td data-label="<?php esc_attr_e('E-Mail','club-manager'); ?>"><?php if($m->email): ?><a href="mailto:<?php echo esc_attr($m->email); ?>"><?php echo esc_html($m->email); ?></a><?php endif; ?></td>
            <td data-label="<?php esc_attr_e('Kategorie','club-manager'); ?>">
                <?php echo esc_html($m->category_name ?? '—'); ?>
                <?php if ( ! empty($m->family_group_id) ): ?>
                <span title="<?php esc_attr_e('Familienmitgliedschaft','club-manager'); ?>" style="margin-left:4px">👪</span>
                <?php endif; ?>
                <?php foreach ( [ 'fee' => 'Beitrag', 'work' => 'Arbeitsdienst' ] as $tb_k => $tb_l ) { $tb_o = TB_Members::override_for( $m, $tb_k ); if ( $tb_o !== null ) echo '<span class="tb-badge" style="background:#e0f2fe;color:#075985;margin-left:4px" title="' . esc_attr( $tb_l . ': ' . ( $tb_o == 0 ? 'befreit' : 'Sonderregelung' ) . ( ! empty( $m->{ $tb_k . '_override_reason' } ) ? ' – ' . $m->{ $tb_k . '_override_reason' } : '' ) ) . '">' . esc_html( $tb_l . ( $tb_o == 0 ? ' befreit' : ' individuell' ) ) . '</span>'; } ?>
            </td>
            <td data-label="<?php esc_attr_e('Status','club-manager'); ?>">
                <?php if ($m->status === 'pending_approval'): ?>
                    <span class="tb-badge" style="background:#fde68a;color:#92400e">🕐 <?php _e('Zur Freigabe','club-manager'); ?></span>
                <?php else: ?>
                    <span class="tb-badge tb-badge--<?php echo esc_attr($m->status ?? ''); ?>"><?php echo esc_html( TB_Labels::status( $m->status ?? '' ) ); ?></span>
                <?php endif; ?>
            </td>
            <?php if ( $show_suggestions_col && current_user_can('administrator') ): ?>
            <td data-label="<?php esc_attr_e('Vorschlag','club-manager'); ?>">
                <?php if ( ! empty($m->paid_via_member_id) ): ?>
                <span style="color:#a7aaad">✓ <?php _e('bereits zugewiesen','club-manager'); ?></span>
                <?php else:
                    $row_suggestions = TB_Members::suggest_payers($m->id);
                ?>
                <?php if ($row_suggestions): foreach (array_slice($row_suggestions, 0, 2) as $s): ?>
                <a href="<?php echo wp_nonce_url(admin_url("admin-post.php?action=tb_set_paid_via&member_id={$m->id}&paid_via={$s['id']}&ref=".urlencode($_SERVER['REQUEST_URI'])), 'tb_set_paid_via'); ?>"
                   class="button button-small" style="margin:1px 2px 1px 0" title="<?php echo esc_attr($s['reason']); ?>">
                    → <?php echo esc_html($s['name']); ?>
                </a>
                <?php endforeach; else: ?>
                <span style="color:#a7aaad">—</span>
                <?php endif; endif; ?>
            </td>
            <?php endif; ?>
            <td data-label="<?php esc_attr_e('Aktionen','club-manager'); ?>">
                <?php if ($m->status === 'pending_approval'): ?>
                <button type="button"
                    onclick="tbApproveMember(<?php echo $m->id; ?>)"
                    class="button button-small button-primary">
                    ✓ <?php _e('Freigeben','club-manager'); ?>
                </button>
                <?php endif; ?>
                <a href="<?php echo admin_url('admin.php?page=tennis-members&action=edit&id='.$m->id); ?>" class="button button-small"><?php _e('Bearbeiten','club-manager'); ?></a>
                <?php if ($m->status === 'active'): ?>
                <button type="button" class="button button-small"
                    onclick="tbOpenExitDialog(<?php echo $m->id; ?>, '<?php echo esc_js($m->last_name.', '.$m->first_name); ?>')">
                    🚪 <?php _e('Austritt','club-manager'); ?></button>
                <?php endif; ?>
                <button type="button" class="button button-small button-link-delete"
                    onclick="tbDeleteOne(<?php echo $m->id; ?>, '<?php echo esc_js($m->last_name.', '.$m->first_name); ?>')"
                    style="color:#b32d2e"><?php _e('Löschen','club-manager'); ?></button>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</form>

<!-- Hidden single-delete form -->
<form method="post" action="<?php echo admin_url('admin-post.php'); ?>" id="tb-single-delete-form">
    <?php wp_nonce_field('tb_hard_delete_member'); ?>
    <input type="hidden" name="action"    value="tb_hard_delete_member">
    <input type="hidden" name="member_id" id="tb-delete-member-id" value="">
</form>

<!-- Austritts-Dialog: Kündigung vormerken (Austritt zum Jahresende) oder sofortiger Austritt.
     Datum + Grund, damit der Austrittsgründe-Bericht tatsächlich Daten bekommt. -->
<div id="tb-exit-overlay" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.4);z-index:100000;overflow:auto" onclick="if(event.target===this) tbCloseExitDialog()">
    <div style="background:#fff;max-width:460px;margin:8vh auto 24px;padding:24px;border-radius:6px;box-shadow:0 4px 20px rgba(0,0,0,.2)">
        <h2 style="margin-top:0" id="tb-exit-dialog-title"><?php _e('Austritt erfassen','club-manager'); ?></h2>
        <form method="post" action="<?php echo admin_url('admin-post.php'); ?>">
            <?php wp_nonce_field('tb_exit_member'); ?>
            <input type="hidden" name="action" value="tb_exit_member">
            <input type="hidden" name="member_id" id="tb-exit-member-id" value="">

            <label style="display:block;margin-bottom:6px"><input type="radio" name="exit_mode" value="planned" checked onchange="tbExitModeChanged()">
                <strong><?php _e('Kündigung vormerken (Austritt zum Jahresende)','club-manager'); ?></strong></label>
            <div id="tb-exit-planned" style="margin:0 0 14px 22px">
                <p style="margin:0 0 8px"><label style="display:block;font-weight:600"><?php _e('Kündigung eingegangen am','club-manager'); ?></label>
                    <input type="date" name="cancellation_date" id="tb-exit-cancel-date" style="width:100%" oninput="tbRecalcPlannedExit()"></p>
                <p style="margin:0"><label style="display:block;font-weight:600"><?php _e('Austritt zum','club-manager'); ?></label>
                    <input type="date" name="planned_exit_date" id="tb-exit-planned-date" style="width:100%"></p>
                <p class="description" style="margin:6px 0 0"><?php _e('Das Mitglied bleibt bis dahin aktiv und beitragspflichtig und wird danach automatisch auf inaktiv gesetzt.','club-manager'); ?></p>
            </div>

            <label style="display:block;margin-bottom:6px"><input type="radio" name="exit_mode" value="now" onchange="tbExitModeChanged()">
                <strong><?php _e('Sofortiger Austritt / festes Datum','club-manager'); ?></strong></label>
            <div id="tb-exit-now" style="margin:0 0 14px 22px;display:none">
                <label style="display:block;font-weight:600"><?php _e('Austrittsdatum','club-manager'); ?></label>
                <input type="date" name="exit_date" id="tb-exit-date" style="width:100%">
            </div>

            <p>
                <label style="display:block;margin-bottom:4px;font-weight:600"><?php _e('Austrittsgrund','club-manager'); ?></label>
                <select name="exit_reason" style="width:100%">
                    <option value=""><?php _e('— keine Angabe —','club-manager'); ?></option>
                    <?php foreach ($exit_reasons as $r): ?>
                    <option value="<?php echo esc_attr($r->label); ?>"><?php echo esc_html($r->label); ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if (empty($exit_reasons)): ?>
                <span class="description"><?php printf( __('Noch keine Gründe hinterlegt – unter %s anlegen.','club-manager'), '<a href="'.admin_url('admin.php?page=tennis-member-settings').'" target="_blank">Mitglieder-Einstellungen</a>' ); ?></span>
                <?php endif; ?>
            </p>
            <p style="margin-top:20px;text-align:right">
                <button type="button" class="button" onclick="tbCloseExitDialog()"><?php _e('Abbrechen','club-manager'); ?></button>
                <button type="submit" class="button button-primary"><?php _e('Bestätigen','club-manager'); ?></button>
            </p>
        </form>
    </div>
</div>

<!-- Hidden approve form: bewusst AUSSERHALB des Bulk-Formulars, damit es
     nicht dessen eigenes hidden "action"-Feld (tb_bulk_members) mitsendet
     und den Request fälschlich in den Bulk-Handler umleitet. -->
<form method="post" action="<?php echo admin_url('admin-post.php'); ?>" id="tb-approve-form">
    <?php wp_nonce_field('tb_approve_member'); ?>
    <input type="hidden" name="action"    value="tb_approve_member_now">
    <input type="hidden" name="member_id" id="tb-approve-member-id" value="">
</form>

<script>
jQuery(document).ready(function($) {

    // Alle auswählen / abwählen
    $('#tb-check-all').on('change', function() {
        $('.tb-row-check').prop('checked', this.checked);
        updateCount();
    });

    // Einzelne Checkbox → Zähler aktualisieren + ggf. Header-Check anpassen
    $(document).on('change', '.tb-row-check', function() {
        updateCount();
        const total   = $('.tb-row-check').length;
        const checked = $('.tb-row-check:checked').length;
        $('#tb-check-all').prop('indeterminate', checked > 0 && checked < total);
        $('#tb-check-all').prop('checked', checked === total);
    });

    function updateCount() {
        const n = $('.tb-row-check:checked').length;
        $('#tb-selected-count').text(n);
    }

});

// Bulk-Formular: Validierung vor dem Absenden
document.getElementById('tb-bulk-form').addEventListener('submit', function(e) {
    const action  = document.getElementById('tb-bulk-action').value;
    const checked = document.querySelectorAll('.tb-row-check:checked').length;
    if (!action) { alert('Bitte eine Aktion wählen.'); e.preventDefault(); return; }
    if (action === 'fix_numbers') return;
    if (checked === 0) { alert('Bitte mindestens ein Mitglied auswählen.'); e.preventDefault(); return; }
    if (action === 'delete') {
        if (!confirm('⚠️ ' + checked + ' Mitglied(er) ENDGÜLTIG löschen?\nDies kann nicht rückgängig gemacht werden!')) {
            e.preventDefault();
        }
    }
});

// Mitglied / Familie freigeben
function tbApproveMember(id) {
    document.getElementById('tb-approve-member-id').value = id;
    document.getElementById('tb-approve-form').submit();
}

// Einzelnes Mitglied löschen
function tbDeleteOne(id, name) {
    if (!confirm('Mitglied "' + name + '" endgültig löschen?\nAlle Beitragsdaten und Notizen werden ebenfalls gelöscht.')) return;
    document.getElementById('tb-delete-member-id').value = id;
    document.getElementById('tb-single-delete-form').submit();
}

const TB_EXIT_DEADLINE = <?php echo wp_json_encode( TB_Members::get_exit_deadline() ); ?>; // "MM-TT" oder ""
function tbCalcPlannedExit(cancelDate) {
    const d = cancelDate ? new Date(cancelDate + 'T00:00:00') : new Date();
    let y = d.getFullYear();
    if (TB_EXIT_DEADLINE) {
        const [m, day] = TB_EXIT_DEADLINE.split('-').map(Number);
        if (d > new Date(y, m - 1, day, 23, 59, 59)) y++;
    }
    return y + '-12-31';
}
function tbRecalcPlannedExit() {
    document.getElementById('tb-exit-planned-date').value = tbCalcPlannedExit(document.getElementById('tb-exit-cancel-date').value);
}
function tbExitModeChanged() {
    const planned = document.querySelector('[name=exit_mode]:checked').value === 'planned';
    document.getElementById('tb-exit-planned').style.display = planned ? 'block' : 'none';
    document.getElementById('tb-exit-now').style.display = planned ? 'none' : 'block';
}
function tbOpenExitDialog(id, name) {
    document.getElementById('tb-exit-member-id').value = id;
    document.getElementById('tb-exit-dialog-title').textContent = '<?php echo esc_js(__('Austritt erfassen:','club-manager')); ?> ' + name;
    const today = new Date().toISOString().slice(0, 10);
    document.getElementById('tb-exit-cancel-date').value = today;
    document.getElementById('tb-exit-date').value = today;
    tbRecalcPlannedExit();
    document.querySelector('[name=exit_mode][value=planned]').checked = true;
    tbExitModeChanged();
    document.getElementById('tb-exit-overlay').style.display = 'block';
}
function tbCloseExitDialog() {
    document.getElementById('tb-exit-overlay').style.display = 'none';
}
</script>

<?php endif; ?>
</div>
