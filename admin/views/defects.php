<?php if ( ! defined('ABSPATH') ) exit;
$is_admin = current_user_can('administrator');
$tabs = [ 'open' => __('Offen','club-manager'), 'closed' => __('Erledigt','club-manager'), 'new' => __('➕ Mangel erfassen','club-manager') ] + ( $is_admin ? [ 'settings' => __('Einstellungen & QR-Codes','club-manager') ] : [] );
$view = absint( $_GET['view'] ?? 0 );
$tab  = sanitize_key( $_GET['tab'] ?? 'open' ); if ( ! isset( $tabs[ $tab ] ) ) $tab = 'open';
$base = admin_url( 'admin.php?page=tennis-defects' );
$post = admin_url( 'admin-post.php' );
$staff = TB_Inventory::staff_users();
$inv_on = TB_Inventory::active();
$items = $inv_on ? TB_Inventory::get_items( [ 'status' => 'current' ] ) : [];
$prio_color = [ 'urgent' => '#b32d2e', 'high' => '#b45309', 'normal' => '#2271b1', 'low' => '#666' ];
$badge = fn( $txt, $col ) => '<span style="display:inline-block;padding:1px 8px;border-radius:10px;font-size:12px;background:' . $col . '1a;color:' . $col . ';border:1px solid ' . $col . '55">' . esc_html( $txt ) . '</span>';
?>
<div class="wrap tb-admin">
<h1>🛠 <?php _e('Mängel','club-manager'); ?></h1>

<?php if ( $view && ( $d = TB_Defects::get( $view ) ) ):
    $photos = TB_Defects::photos( $d->id ); $notes = TB_Defects::notes( $d->id );
    $item = $d->item_id && $inv_on ? TB_Inventory::get_item( $d->item_id ) : null; ?>
    <p><a href="<?php echo esc_url( $base . ( in_array( $d->status, TB_Defects::OPEN, true ) ? '' : '&tab=closed' ) ); ?>">← <?php _e('zur Liste','club-manager'); ?></a></p>
    <h2 style="margin-bottom:4px"><?php echo esc_html( $d->ref . ' · ' . $d->title ); ?></h2>
    <p style="margin-top:0"><?php echo $badge( TB_Defects::STATUSES[ $d->status ], in_array( $d->status, TB_Defects::OPEN, true ) ? '#2271b1' : '#1a7f37' ) . ' ' . $badge( TB_Defects::PRIORITIES[ $d->priority ], $prio_color[ $d->priority ] ); ?>
        <span class="description"> &nbsp; <?php printf( esc_html__('gemeldet am %1$s über %2$s%3$s','club-manager'), esc_html( date_i18n( 'd.m.Y H:i', strtotime( $d->created_at ) ) ), esc_html( TB_Defects::SOURCES[ $d->source ] ?? $d->source ), $d->reporter_name ? ' ' . esc_html__('von','club-manager') . ' ' . esc_html( $d->reporter_name ) : '' ); ?><?php if ( $d->reporter_email ): ?> (<a href="mailto:<?php echo esc_attr( $d->reporter_email ); ?>"><?php echo esc_html( $d->reporter_email ); ?></a>)<?php endif; ?></span></p>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(340px,1fr));gap:18px;max-width:1200px">
    <div>
        <div style="background:#fff;border:1px solid #ddd;border-radius:8px;padding:12px 18px">
            <p><strong><?php _e('Ort','club-manager'); ?>:</strong> <?php echo esc_html( $d->location ?: '—' ); ?>
            <?php if ( $item ): ?><br><strong><?php _e('Gegenstand','club-manager'); ?>:</strong> <a href="<?php echo esc_url( admin_url( 'admin.php?page=tennis-inventory&item=' . $item->id ) ); ?>"><?php echo esc_html( $item->inv_no . ' ' . $item->name ); ?></a><?php endif; ?></p>
            <?php if ( $d->description ): ?><p style="white-space:pre-line"><?php echo esc_html( $d->description ); ?></p><?php endif; ?>
            <?php if ( $d->resolution ): ?><p><strong><?php _e('Ergebnis','club-manager'); ?>:</strong> <span style="white-space:pre-line"><?php echo esc_html( $d->resolution ); ?></span></p><?php endif; ?>
            <?php if ( $photos ): ?><div style="display:flex;gap:8px;flex-wrap:wrap">
                <?php foreach ( $photos as $p ): ?><div style="text-align:center"><a href="<?php echo esc_url( TB_Media::url( $p->id ) ); ?>" target="_blank"><img src="<?php echo esc_url( TB_Media::url( $p->id ) ); ?>" style="width:150px;height:110px;object-fit:cover;border-radius:6px;border:1px solid #ddd" alt=""></a>
                    <?php if ( $p->taken_at ): ?><br><span class="description" style="font-size:11px"><?php echo esc_html( date_i18n( 'd.m.Y H:i', strtotime( $p->taken_at ) ) ); ?></span><?php endif; ?>
                    <?php if ( $is_admin ): ?><br><a href="<?php echo esc_url( wp_nonce_url( $post . '?action=tb_defect_photo_delete&id=' . $d->id . '&media=' . $p->id, 'tb_defect_photo_delete_' . $p->id ) ); ?>" onclick="return confirm('Foto entfernen?')" style="color:#b32d2e;font-size:12px"><?php _e('entfernen','club-manager'); ?></a><?php endif; ?></div><?php endforeach; ?>
            </div><?php endif; ?>
            <?php if ( count( $photos ) < TB_Defects::MAX_PHOTOS ): ?>
            <form method="post" action="<?php echo esc_url( $post ); ?>" enctype="multipart/form-data" style="margin-top:10px"><?php wp_nonce_field( 'tb_defect_photo_' . $d->id ); ?><input type="hidden" name="action" value="tb_defect_photo"><input type="hidden" name="id" value="<?php echo (int) $d->id; ?>">
                <input type="file" name="photos[]" accept="image/*" multiple required> <button class="button"><?php _e('Foto ergänzen','club-manager'); ?></button></form>
            <?php endif; ?>
        </div>
        <h3><?php _e('Verlauf','club-manager'); ?></h3>
        <table class="widefat striped"><tbody>
        <?php foreach ( $notes as $n ): ?><tr><td style="width:130px;white-space:nowrap"><?php echo esc_html( date_i18n( 'd.m.Y H:i', strtotime( $n->created_at ) ) ); ?><br><span class="description"><?php echo esc_html( $n->user_name ); ?></span></td><td style="white-space:pre-line"><?php echo esc_html( $n->note ); ?></td></tr><?php endforeach; ?>
        </tbody></table>
    </div>
    <div>
        <form method="post" action="<?php echo esc_url( $post ); ?>" style="background:#f9f9f9;border:1px solid #ddd;border-radius:8px;padding:12px 18px">
            <?php wp_nonce_field( 'tb_defect_update_' . $d->id ); ?><input type="hidden" name="action" value="tb_defect_update"><input type="hidden" name="id" value="<?php echo (int) $d->id; ?>">
            <h3 style="margin-top:4px"><?php _e('Bearbeiten','club-manager'); ?></h3>
            <p><label><?php _e('Was','club-manager'); ?><br><input type="text" name="title" class="large-text" maxlength="150" value="<?php echo esc_attr( $d->title ); ?>"></label></p>
            <p style="display:flex;gap:10px;flex-wrap:wrap">
                <label><?php _e('Status','club-manager'); ?><br><select name="status"><?php foreach ( TB_Defects::STATUSES as $k => $l ): ?><option value="<?php echo esc_attr($k); ?>" <?php selected( $d->status, $k ); ?>><?php echo esc_html($l); ?></option><?php endforeach; ?></select></label>
                <label><?php _e('Dringlichkeit','club-manager'); ?><br><select name="priority"><?php foreach ( TB_Defects::PRIORITIES as $k => $l ): ?><option value="<?php echo esc_attr($k); ?>" <?php selected( $d->priority, $k ); ?>><?php echo esc_html($l); ?></option><?php endforeach; ?></select></label>
                <label><?php _e('Zuständig','club-manager'); ?><br><select name="assigned_user_id"><option value="0">—</option><?php foreach ( $staff as $u ): ?><option value="<?php echo (int) $u->ID; ?>" <?php selected( (int) $d->assigned_user_id, (int) $u->ID ); ?>><?php echo esc_html( $u->display_name ); ?></option><?php endforeach; ?></select></label></p>
            <p><label><input type="checkbox" name="notify_assigned" value="1" checked> <?php _e('Neu Zuständigen per E-Mail benachrichtigen','club-manager'); ?></label></p>
            <p><label><?php _e('Ort','club-manager'); ?><br><input type="text" name="location" class="regular-text" list="tb-def-locs" value="<?php echo esc_attr( $d->location ); ?>"></label>
                <datalist id="tb-def-locs"><?php foreach ( TB_Defects::locations() as $l ): ?><option value="<?php echo esc_attr( $l ); ?>"><?php endforeach; ?></datalist></p>
            <?php if ( $inv_on ): ?>
            <p><label><?php _e('Gegenstand (Inventar)','club-manager'); ?><br><select name="item_id" style="max-width:100%"><option value="0">— <?php _e('keiner','club-manager'); ?> —</option><?php foreach ( $items as $it ): ?><option value="<?php echo (int) $it->id; ?>" <?php selected( (int) $d->item_id, (int) $it->id ); ?>><?php echo esc_html( $it->inv_no . ' ' . $it->name . ( $it->location ? ' (' . $it->location . ')' : '' ) ); ?></option><?php endforeach; ?></select></label>
                <br><label><input type="checkbox" name="mark_item_defect" value="1"> <?php _e('Gegenstand als „defekt / außer Betrieb“ kennzeichnen','club-manager'); ?></label></p>
            <?php endif; ?>
            <p><label><?php _e('Erledigt durch / Ergebnis','club-manager'); ?><br><textarea name="resolution" rows="2" class="large-text" placeholder="<?php esc_attr_e('z. B. Kurbel geölt und Schraube getauscht (Platzwart)','club-manager'); ?>"><?php echo esc_textarea( (string) $d->resolution ); ?></textarea></label></p>
            <p><label><?php _e('Notiz zum Verlauf','club-manager'); ?><br><textarea name="note" rows="2" class="large-text" placeholder="<?php esc_attr_e('z. B. Ersatzteil bestellt, kommt nächste Woche','club-manager'); ?>"></textarea></label></p>
            <?php submit_button( __('Speichern','club-manager'), 'primary', 'submit', false ); ?>
        </form>
        <?php if ( $is_admin ): ?>
        <form method="post" action="<?php echo esc_url( $post ); ?>" style="margin-top:10px" onsubmit="return confirm('Meldung mit Fotos und Verlauf endgültig löschen?')"><?php wp_nonce_field( 'tb_defect_delete_' . $d->id ); ?><input type="hidden" name="action" value="tb_defect_delete"><input type="hidden" name="id" value="<?php echo (int) $d->id; ?>"><button class="button-link" style="color:#b32d2e"><?php _e('Meldung löschen','club-manager'); ?></button></form>
        <?php endif; ?>
    </div>
    </div>

<?php else: ?>
<h2 class="nav-tab-wrapper"><?php foreach ( $tabs as $k => $l ): ?><a href="<?php echo esc_url( $base . '&tab=' . $k ); ?>" class="nav-tab <?php echo $tab === $k ? 'nav-tab-active' : ''; ?>"><?php echo esc_html( $l ); ?></a><?php endforeach; ?></h2>

<?php if ( $tab === 'open' || $tab === 'closed' ):
    $f = [ 'state' => $tab, 'priority' => sanitize_key( $_GET['priority'] ?? '' ), 'status' => sanitize_key( $_GET['status'] ?? '' ), 'q' => sanitize_text_field( wp_unslash( $_GET['q'] ?? '' ) ), 'assigned' => absint( $_GET['assigned'] ?? 0 ) ];
    $rows = TB_Defects::query( $f ); $c = TB_Defects::open_counts(); ?>
    <?php if ( $tab === 'open' ): ?><p class="description"><?php printf( esc_html__('%1$d offen, davon %2$d neu und %3$d dringend.','club-manager'), $c['open'], $c['new'], $c['urgent'] ); ?></p><?php endif; ?>
    <form method="get" style="margin:10px 0;display:flex;gap:8px;flex-wrap:wrap"><input type="hidden" name="page" value="tennis-defects"><input type="hidden" name="tab" value="<?php echo esc_attr( $tab ); ?>">
        <input type="search" name="q" value="<?php echo esc_attr( $f['q'] ); ?>" placeholder="<?php esc_attr_e('Suchen …','club-manager'); ?>">
        <select name="priority"><option value=""><?php _e('alle Dringlichkeiten','club-manager'); ?></option><?php foreach ( TB_Defects::PRIORITIES as $k => $l ): ?><option value="<?php echo esc_attr($k); ?>" <?php selected( $f['priority'], $k ); ?>><?php echo esc_html($l); ?></option><?php endforeach; ?></select>
        <select name="assigned"><option value="0"><?php _e('alle Zuständigen','club-manager'); ?></option><?php foreach ( $staff as $u ): ?><option value="<?php echo (int) $u->ID; ?>" <?php selected( $f['assigned'], (int) $u->ID ); ?>><?php echo esc_html( $u->display_name ); ?></option><?php endforeach; ?></select>
        <button class="button"><?php _e('Filtern','club-manager'); ?></button></form>
    <table class="widefat striped tb-responsive-table"><thead><tr><th><?php _e('Nr.','club-manager'); ?></th><th><?php _e('Was','club-manager'); ?></th><th><?php _e('Ort','club-manager'); ?></th><th><?php _e('Dringlichkeit','club-manager'); ?></th><th><?php _e('Status','club-manager'); ?></th><th><?php _e('Zuständig','club-manager'); ?></th><th><?php echo $tab === 'open' ? esc_html__('Gemeldet','club-manager') : esc_html__('Erledigt am','club-manager'); ?></th></tr></thead><tbody>
    <?php if ( ! $rows ): ?><tr><td colspan="7"><?php echo $tab === 'open' ? esc_html__('Keine offenen Mängel. 🎉','club-manager') : esc_html__('Noch nichts erledigt.','club-manager'); ?></td></tr><?php endif; ?>
    <?php foreach ( $rows as $r ): $age = (int) floor( ( current_time( 'timestamp' ) - strtotime( $r->created_at ) ) / 86400 ); ?>
        <tr><td><a href="<?php echo esc_url( $base . '&view=' . $r->id ); ?>"><?php echo esc_html( $r->ref ); ?></a></td>
            <td><a href="<?php echo esc_url( $base . '&view=' . $r->id ); ?>"><strong><?php echo esc_html( $r->title ); ?></strong></a><?php echo $r->source !== 'backend' ? ' <span class="description" title="' . esc_attr( TB_Defects::SOURCES[ $r->source ] ) . '">' . ( $r->source === 'public' ? '📱' : '👤' ) . '</span>' : ''; ?></td>
            <td><?php echo esc_html( $r->location ); ?></td><td><?php echo $badge( TB_Defects::PRIORITIES[ $r->priority ], $prio_color[ $r->priority ] ); ?></td>
            <td><?php echo esc_html( TB_Defects::STATUSES[ $r->status ] ); ?></td><td><?php echo esc_html( TB_Defects::assigned_label( $r ) ?: '—' ); ?></td>
            <td><?php echo $tab === 'open' ? esc_html( date_i18n( 'd.m.Y', strtotime( $r->created_at ) ) ) . ( $age >= 14 ? ' <span style="color:#b45309">(' . sprintf( esc_html__('seit %d Tagen','club-manager'), $age ) . ')</span>' : '' ) : esc_html( $r->resolved_at ? date_i18n( 'd.m.Y', strtotime( $r->resolved_at ) ) : '—' ); ?></td></tr>
    <?php endforeach; ?></tbody></table>

<?php elseif ( $tab === 'new' ): ?>
    <form method="post" action="<?php echo esc_url( $post ); ?>" enctype="multipart/form-data" style="max-width:720px;background:#f9f9f9;border:1px solid #ddd;border-radius:8px;padding:12px 20px;margin-top:14px">
        <?php wp_nonce_field( 'tb_defect_create' ); ?><input type="hidden" name="action" value="tb_defect_create">
        <p><label><strong><?php _e('Was ist kaputt oder fehlt?','club-manager'); ?></strong><br><input type="text" name="title" class="large-text" maxlength="150" required></label></p>
        <p><label><?php _e('Ort','club-manager'); ?><br><select name="location"><option value="">—</option><?php foreach ( TB_Defects::locations() as $l ): ?><option><?php echo esc_html( $l ); ?></option><?php endforeach; ?></select></label>
        <?php if ( $inv_on ): ?> &nbsp; <label><?php _e('Gegenstand','club-manager'); ?><br><select name="item_id" style="max-width:340px"><option value="0">— <?php _e('keiner','club-manager'); ?> —</option><?php $pre = absint( $_GET['item'] ?? 0 ); foreach ( $items as $it ): ?><option value="<?php echo (int) $it->id; ?>" <?php selected( $pre, (int) $it->id ); ?>><?php echo esc_html( $it->inv_no . ' ' . $it->name ); ?></option><?php endforeach; ?></select></label><?php endif; ?></p>
        <p><label><?php _e('Beschreibung','club-manager'); ?><br><textarea name="description" rows="3" class="large-text"></textarea></label></p>
        <p style="display:flex;gap:10px;flex-wrap:wrap"><label><?php _e('Dringlichkeit','club-manager'); ?><br><select name="priority"><?php foreach ( TB_Defects::PRIORITIES as $k => $l ): ?><option value="<?php echo esc_attr($k); ?>" <?php selected( 'normal', $k ); ?>><?php echo esc_html($l); ?></option><?php endforeach; ?></select></label>
            <label><?php _e('Zuständig','club-manager'); ?><br><select name="assigned_user_id"><option value="0">—</option><?php foreach ( $staff as $u ): ?><option value="<?php echo (int) $u->ID; ?>"><?php echo esc_html( $u->display_name ); ?></option><?php endforeach; ?></select></label></p>
        <p><label><?php printf( esc_html__('Fotos (bis zu %d)','club-manager'), TB_Defects::MAX_PHOTOS ); ?><br><input type="file" name="photos[]" accept="image/*" multiple></label></p>
        <?php submit_button( __('Mangel speichern','club-manager') ); ?>
    </form>

<?php elseif ( $tab === 'settings' && $is_admin ):
    $locs_raw = (string) TB_Database::get_setting( 'defects_locations', '' ); ?>
    <form method="post" action="<?php echo esc_url( $post ); ?>" style="max-width:820px;background:#f9f9f9;border:1px solid #ddd;border-radius:8px;padding:12px 20px;margin-top:14px">
        <?php wp_nonce_field( 'tb_defects_settings' ); ?><input type="hidden" name="action" value="tb_defects_settings">
        <h3><?php _e('Meldewege','club-manager'); ?></h3>
        <p class="description"><?php _e('Helfer mit dem Recht „Mängel bearbeiten“ können immer im Backend melden. Die beiden anderen Wege sind ausgeschaltet, bis du sie hier einschaltest – ausgeschaltet sind sie nirgends sichtbar.','club-manager'); ?></p>
        <p><label><input type="checkbox" name="defects_public_enabled" value="1" <?php checked( TB_Database::get_setting( 'defects_public_enabled', '0' ), '1' ); ?>> <strong><?php _e('Öffentliches Meldeformular (QR-Code am Platz)','club-manager'); ?></strong></label><br>
            <span class="description" style="margin-left:22px"><?php _e('Seite mit dem Shortcode [club_defects] anlegen. Jeder, der den QR-Code scannt, kann melden – ohne Anmeldung.','club-manager'); ?></span>
            <?php if ( ! TB_Captcha::is_enabled() ): ?><br><span style="margin-left:22px;color:#b32d2e">⚠ <?php _e('Es ist kein Captcha eingerichtet (Verwaltung → Einstellungen). Ohne Captcha schützen nur Honeypot, Zeitsperre und eine Begrenzung auf 10 Meldungen je Stunde und Gerät vor Spam.','club-manager'); ?></span><?php endif; ?></p>
        <p><label><?php _e('Adresse der Seite mit dem Meldeformular (für die QR-Codes)','club-manager'); ?><br><input type="url" name="defects_page_url" class="large-text" value="<?php echo esc_attr( TB_Defects::page_url() ); ?>" placeholder="<?php echo esc_attr( home_url( '/mangel-melden/' ) ); ?>"></label></p>
        <p><label><input type="checkbox" name="defects_portal_enabled" value="1" <?php checked( TB_Database::get_setting( 'defects_portal_enabled', '0' ), '1' ); ?>> <strong><?php _e('Meldung im Mitgliederbereich (Reiter „Mangel melden“)','club-manager'); ?></strong></label><br>
            <span class="description" style="margin-left:22px"><?php echo TB_Portal::enabled() ? esc_html__('Mitglieder sehen dort auch den Stand ihrer eigenen Meldungen.','club-manager') : esc_html__('Wirkt erst, wenn der Mitgliederbereich (Hauptschalter) eingeschaltet ist.','club-manager'); ?></span></p>
        <h3><?php _e('Orte','club-manager'); ?></h3>
        <p><label><?php _e('Ein Ort pro Zeile – erscheint im Formular zur Auswahl und bekommt einen eigenen QR-Code. Leer = aktive Plätze plus Clubhaus, Umkleiden, Außenanlage, Sonstiges.','club-manager'); ?><br>
            <textarea name="defects_locations" rows="6" class="large-text" placeholder="<?php echo esc_attr( implode( "\n", TB_Defects::locations() ) ); ?>"><?php echo esc_textarea( $locs_raw ); ?></textarea></label></p>
        <h3><?php _e('Benachrichtigung','club-manager'); ?></h3>
        <p><label><?php _e('Neue Meldungen per E-Mail an (mehrere mit Komma)','club-manager'); ?><br><input type="text" name="defects_notify_emails" class="large-text" value="<?php echo esc_attr( implode( ', ', TB_Defects::notify_emails() ) ); ?>" placeholder="platzwart@…, vorstand@…"></label><br>
            <span class="description"><?php _e('Zusätzlich bekommt der Zuständige des zugeordneten Gegenstands bzw. der eingetragene Zuständige eine Mail.','club-manager'); ?></span></p>
        <p><label><input type="checkbox" name="defects_reporter_mail" value="1" <?php checked( TB_Defects::reporter_mail() ); ?>> <?php _e('Meldende (mit E-Mail-Adresse) über Eingang und Erledigung informieren','club-manager'); ?></label></p>
        <h3><?php _e('Datenschutz','club-manager'); ?></h3>
        <p><label><input type="checkbox" name="defects_purge_contacts" value="1" <?php checked( TB_Defects::purge_contacts() ); ?>> <?php _e('Name und E-Mail von Meldenden ohne Mitgliedschaft 12 Monate nach Erledigung automatisch entfernen','club-manager'); ?></label></p>
        <?php submit_button( __('Speichern','club-manager') ); ?>
    </form>
    <h3 style="margin-top:24px"><?php _e('QR-Codes','club-manager'); ?></h3>
    <?php if ( TB_Defects::page_url() === '' ): ?><p class="description"><?php _e('Bitte oben die Adresse der Seite mit dem Meldeformular eintragen und speichern.','club-manager'); ?></p>
    <?php else: $qr = wp_nonce_url( $post . '?action=tb_defects_qr', 'tb_defects_qr' ); ?>
        <p><a class="button button-primary" target="_blank" href="<?php echo esc_url( $qr ); ?>">🖨 <?php _e('Alle QR-Codes zum Drucken','club-manager'); ?></a></p>
        <table class="widefat striped" style="max-width:820px"><thead><tr><th><?php _e('Ort','club-manager'); ?></th><th><?php _e('Adresse','club-manager'); ?></th><th></th></tr></thead><tbody>
        <?php foreach ( TB_Defects::locations() as $l ): $u = add_query_arg( 'ort', rawurlencode( $l ), TB_Defects::page_url() ); ?>
            <tr><td><?php echo esc_html( $l ); ?></td><td><code style="font-size:11px"><?php echo esc_html( $u ); ?></code></td><td><a target="_blank" href="<?php echo esc_url( add_query_arg( 'loc', rawurlencode( $l ), $qr ) ); ?>"><?php _e('nur diesen drucken','club-manager'); ?></a></td></tr>
        <?php endforeach; ?></tbody></table>
        <p class="description"><?php _e('Der QR-Code öffnet das Formular mit vorausgewähltem Ort. Die QR-Codes werden direkt im Browser erzeugt, mit einer im Plugin mitgelieferten Bibliothek (kein Abruf von fremden Servern).','club-manager'); ?></p>
    <?php endif; ?>
<?php endif; ?>
<?php endif; ?>
</div>
