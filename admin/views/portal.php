<?php if ( ! defined('ABSPATH') ) exit;
if ( ! current_user_can('administrator') ) wp_die( __('Nur für Administratoren.', 'club-manager') );
global $wpdb;
$on        = TB_Portal::enabled();
$active    = TB_Portal::active();
$with_mail = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}tb_members WHERE status = 'active' AND email <> ''" );
$with_acct = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}tb_members WHERE status = 'active' AND wp_user_id IS NOT NULL AND wp_user_id > 0" );
?>
<div class="wrap tb-admin">
<h1>🌐 <?php _e('Mitgliederbereich', 'club-manager'); ?>
    <span class="tb-badge <?php echo $active ? 'tb-badge--confirmed' : 'tb-badge--cancelled'; ?>" style="font-size:11px;vertical-align:middle"><?php echo $active ? esc_html__('Aktiv','club-manager') : esc_html__('Ausgeschaltet','club-manager'); ?></span></h1>
<p class="description" style="max-width:780px"><?php _e('Geschützter Bereich auf der Webseite, in dem sich Mitglieder anmelden und – nach Freigabe durch den Verein – Kontaktdaten ändern oder Arbeitsstunden melden können. Alles ist standardmäßig AUSGESCHALTET: Solange eine Funktion aus ist, ist sie weder auf der Webseite noch im Backend (Menü „Anträge“) sichtbar.','club-manager'); ?></p>

<?php if ( ! empty($_GET['updated']) ): ?><div class="notice notice-success is-dismissible"><p><?php _e('Einstellungen gespeichert.','club-manager'); ?></p></div><?php endif; ?>
<?php if ( isset($_GET['page_created']) ): ?><div class="notice notice-success is-dismissible"><p><?php
    $pid = absint($_GET['page_created']);
    echo $pid ? sprintf( __('Seite „Mitgliederbereich“ wurde als Entwurf angelegt. %s','club-manager'), '<a href="' . esc_url( get_edit_post_link($pid) ) . '">' . esc_html__('Seite bearbeiten und veröffentlichen','club-manager') . '</a>' ) : esc_html__('Die Seite konnte nicht angelegt werden.','club-manager'); ?></p></div><?php endif; ?>

<form method="post" action="<?php echo admin_url('admin-post.php'); ?>" style="max-width:780px;background:#f9f9f9;border:1px solid #ddd;border-radius:6px;padding:14px 20px">
    <?php wp_nonce_field('tb_save_portal_settings'); ?><input type="hidden" name="action" value="tb_save_portal_settings">
    <p><label><input type="checkbox" name="portal_enabled" value="1" <?php checked($on); ?>> <strong><?php _e('Mitgliederbereich einschalten (Hauptschalter)','club-manager'); ?></strong></label><br>
        <span class="description"><?php _e('Ohne Hauptschalter bleibt alles unten wirkungslos und unsichtbar.','club-manager'); ?></span></p>
    <hr>
    <p><label><input type="checkbox" name="portal_selfdata_enabled" value="1" <?php checked(TB_Database::get_setting('portal_selfdata_enabled','0'),'1'); ?>> <strong><?php _e('Selbstauskunft: Mitglieder beantragen Änderung von Adresse, Telefon, E-Mail','club-manager'); ?></strong></label></p>
    <p style="margin-left:22px"><label><input type="checkbox" name="portal_bank_enabled" value="1" <?php checked(TB_Database::get_setting('portal_bank_enabled','0'),'1'); ?>> <?php _e('… auch Änderung der Bankverbindung (IBAN) – nur Administratoren können das genehmigen','club-manager'); ?></label><br>
        <span class="description"><?php _e('Die IBAN wird geprüft (Prüfziffer) und verschlüsselt gespeichert. Das Mitglied bestätigt die Einzugsermächtigung. Die vorhandene SEPA-Mandatsreferenz bleibt unverändert – ob bei einer IBAN-Änderung ein neues Mandat nötig ist, entscheidet der Kassenwart.','club-manager'); ?></span></p>
    <p><label><input type="checkbox" name="portal_workhours_enabled" value="1" <?php checked(TB_Database::get_setting('portal_workhours_enabled','0'),'1'); ?>> <strong><?php _e('Arbeitsstunden: Mitglieder melden geleistete Stunden selbst','club-manager'); ?></strong></label><br>
        <span class="description"><?php _e('Gemeldete Stunden zählen erst nach Bestätigung. Ausgeschaltet gibt es die Meldung nicht – nicht im Mitgliederbereich und nicht in der Antragsliste.','club-manager'); ?></span></p>
    <p style="margin-left:22px"><?php _e('Höchstens','club-manager'); ?> <input type="text" name="portal_workhours_max" inputmode="decimal" style="width:70px" value="<?php echo esc_attr( number_format( TB_Portal::hours_max(), 2, ',', '' ) ); ?>"> <?php _e('Stunden pro Meldung','club-manager'); ?></p>
    <hr>
    <p><label><strong><?php _e('Benachrichtigung bei neuem Antrag (optional)','club-manager'); ?></strong><br>
        <input type="text" name="portal_notify_emails" class="regular-text" value="<?php echo esc_attr( TB_Database::get_setting('portal_notify_emails','') ); ?>" placeholder="kassenwart@verein.de, vorstand@verein.de"></label><br>
        <span class="description"><?php _e('Mehrere Adressen mit Komma trennen. Leer = keine Benachrichtigung (neue Anträge erscheinen trotzdem im Dashboard und unter „Anträge“).','club-manager'); ?></span></p>
    <?php submit_button( __('Speichern','club-manager') ); ?>
</form>

<h2 style="margin-top:28px"><?php _e('So starten Mitglieder','club-manager'); ?></h2>
<ol style="max-width:780px">
    <li><?php _e('Seite mit dem Shortcode','club-manager'); ?> <code>[club_portal]</code> <?php _e('anlegen:','club-manager'); ?>
        <form method="post" action="<?php echo admin_url('admin-post.php'); ?>" style="display:inline"><?php wp_nonce_field('tb_create_portal_page'); ?><input type="hidden" name="action" value="tb_create_portal_page"><button class="button button-small"><?php _e('Seite als Entwurf anlegen','club-manager'); ?></button></form></li>
    <li><?php printf( __('Zugänge: Beim Anlegen eines Mitglieds mit E-Mail-Adresse entsteht automatisch ein Website-Konto. Aktuell haben %1$d von %2$d aktiven Mitgliedern (mit E-Mail) ein Konto verknüpft.','club-manager'), $with_acct, $with_mail ); ?></li>
    <li><?php _e('Mitglieder melden sich auf der Seite an; „Passwort vergessen / erstmals festlegen“ führt zum Passwort-Link per E-Mail. Mehrere Mitglieder mit derselben E-Mail-Adresse (Familie) können im Bereich zwischen den verknüpften Personen wechseln.','club-manager'); ?></li>
</ol>
</div>
