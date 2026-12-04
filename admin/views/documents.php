<?php if ( ! defined('ABSPATH') ) exit;
$is_admin = current_user_can('administrator');
$base = admin_url( 'admin.php?page=tennis-documents' );
$post = admin_url( 'admin-post.php' );
$doc_id = absint( $_GET['doc'] ?? 0 );
$tab = ( $is_admin && ( $_GET['tab'] ?? '' ) === 'settings' ) ? 'settings' : 'list';
$dt = fn( $v ) => $v ? date_i18n( 'd.m.Y', strtotime( $v ) ) : '—';
?>
<div class="wrap tb-admin">
<h1>📚 <?php _e('Vereinsdokumente','club-manager'); ?></h1>

<?php if ( $doc_id && ( $doc = TB_Documents::get( $doc_id ) ) ):
    $vers = TB_Documents::versions( $doc->id ); $cur = TB_Documents::current_version( $doc->id ); $up = TB_Documents::upcoming_version( $doc->id ); $draft = TB_Documents::draft_version( $doc->id );
    $cmp_a = absint( $_GET['cmp'] ?? 0 ); $cmp_b = absint( $_GET['with'] ?? 0 ); ?>
    <p><a href="<?php echo esc_url( $base ); ?>">← <?php _e('alle Dokumente','club-manager'); ?></a></p>
    <h2 style="margin-bottom:2px"><?php echo esc_html( $doc->title ); ?></h2>
    <p style="margin-top:0"><?php echo $cur ? sprintf( esc_html__('Gültig: Fassung %1$d seit %2$s','club-manager'), (int) $cur->version, esc_html( $dt( $cur->valid_from ) ) ) : '<span style="color:#b45309">' . esc_html__('noch keine gültige Fassung','club-manager') . '</span>'; ?>
        <?php if ( $up ): ?> · <strong><?php printf( esc_html__('Fassung %1$d gilt ab %2$s','club-manager'), (int) $up->version, esc_html( $dt( $up->valid_from ) ) ); ?></strong><?php endif; ?>
        <?php if ( $cur ): ?> &nbsp; <a class="button" target="_blank" href="<?php echo esc_url( TB_Documents::view_url( $doc->id ) ); ?>">🖨 <?php _e('Gültige Fassung anzeigen / drucken','club-manager'); ?></a><?php endif; ?></p>

    <?php if ( $cmp_a && $cmp_b && ( $va = TB_Documents::get_version( $cmp_a ) ) && ( $vb = TB_Documents::get_version( $cmp_b ) ) && (int) $va->document_id === (int) $doc->id && (int) $vb->document_id === (int) $doc->id ):
        [ $html, $chg, $add, $rem ] = TB_Documents::diff( $va->content, $vb->content ); ?>
        <h3><?php printf( esc_html__('Vergleich Fassung %1$d → Fassung %2$d','club-manager'), (int) $va->version, (int) $vb->version ); ?></h3>
        <p class="description"><?php printf( esc_html__('%1$d Absätze geändert, %2$d hinzugekommen, %3$d entfallen. Gestrichen = entfernt, grün = neu.','club-manager'), $chg, $add, $rem ); ?> <label style="margin-left:12px"><input type="checkbox" onchange="document.getElementById('tbd-diff').classList.toggle('only',this.checked)"> <?php _e('nur Änderungen zeigen','club-manager'); ?></label></p>
        <style>#tbd-diff{background:#fff;border:1px solid #ddd;border-radius:8px;padding:12px 20px;max-width:900px;font-family:Georgia,serif;line-height:1.45}#tbd-diff del{background:#fde2e2;color:#8a1c1c}#tbd-diff ins{background:#dcfce7;color:#14532d;text-decoration:none}#tbd-diff p{margin:0 0 8px}#tbd-diff p.same{color:#555}#tbd-diff.only p.same{display:none}#tbd-diff p.chg,#tbd-diff p.add,#tbd-diff p.rem{border-left:3px solid #f0b429;padding-left:8px}</style>
        <div id="tbd-diff"><?php echo $html ?: '<p>' . esc_html__('Keine Unterschiede im Text.','club-manager') . '</p>'; ?></div>
        <p><a href="<?php echo esc_url( $base . '&doc=' . $doc->id ); ?>">← <?php _e('zurück','club-manager'); ?></a></p>
    <?php else: ?>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(420px,1fr));gap:18px;max-width:1300px">
    <div>
    <?php if ( $draft ): $res_opts = TB_Minutes::active() ? TB_Minutes::resolutions( [ 'released_only' => 1 ] ) : []; ?>
        <h3><?php printf( esc_html__('Entwurf Fassung %d','club-manager'), (int) $draft->version ); ?></h3>
        <?php if ( $draft->file_id && ( $f = TB_Media::get( (int) $draft->file_id ) ) ): ?><p>📎 <a href="<?php echo esc_url( TB_Media::url( $f->id ) ); ?>" target="_blank"><?php printf( esc_html__('Original: %s','club-manager'), esc_html( $f->original_name ) ); ?></a></p><?php endif; ?>
        <form method="post" action="<?php echo esc_url( $post ); ?>">
            <?php wp_nonce_field( 'tb_doc_save_draft_' . $draft->id ); ?><input type="hidden" name="action" value="tb_doc_save_draft"><input type="hidden" name="vid" value="<?php echo (int) $draft->id; ?>">
            <?php wp_editor( (string) $draft->content, 'tbd_content', [ 'textarea_name' => 'content', 'textarea_rows' => 24, 'media_buttons' => false, 'tinymce' => [ 'block_formats' => 'Absatz=p;Paragraf/Abschnitt=h2;Unterabschnitt=h3' ] ] ); ?>
            <table class="form-table" role="presentation">
                <tr><th><?php _e('Gültig ab','club-manager'); ?></th><td><input type="date" name="valid_from" value="<?php echo esc_attr( (string) $draft->valid_from ); ?>"> <span class="description"><?php _e('z. B. Tag des Beschlusses oder der Eintragung ins Vereinsregister','club-manager'); ?></span></td></tr>
                <tr><th><?php _e('Beschluss','club-manager'); ?></th><td><?php if ( $res_opts ): ?><select name="minutes_item_id" style="max-width:100%"><option value="0">— <?php _e('keiner / nicht im Club Manager','club-manager'); ?> —</option><?php foreach ( $res_opts as $r ): ?><option value="<?php echo (int) $r->id; ?>" <?php selected( (int) $draft->minutes_item_id, (int) $r->id ); ?>><?php echo esc_html( $dt( $r->meeting_date ) . ' · ' . ( TB_Minutes::TYPES[ $r->m_type ] ?? '' ) . ' · ' . trim( $r->top_no . ' ' . ( $r->title ?: mb_substr( $r->resolution, 0, 60 ) ) ) ); ?></option><?php endforeach; ?></select>
                    <?php else: ?><span class="description"><?php _e('Beschlüsse aus freigegebenen Protokollen erscheinen hier zur Auswahl (Modul Protokolle).','club-manager'); ?></span><?php endif; ?></td></tr>
                <tr><th><?php _e('Was ist neu?','club-manager'); ?></th><td><input type="text" name="change_note" class="large-text" maxlength="255" value="<?php echo esc_attr( $draft->change_note ); ?>" placeholder="<?php esc_attr_e('z. B. § 6 Beiträge: Zweitmitgliedschaft ergänzt','club-manager'); ?>"></td></tr>
            </table>
            <p style="display:flex;gap:8px;flex-wrap:wrap"><?php submit_button( __('Entwurf speichern','club-manager'), 'primary', 'submit', false ); ?>
                <button class="button" name="then_release" value="1" onclick="return confirm(<?php echo esc_attr( wp_json_encode( __('Fassung freigeben? Danach ist sie nicht mehr änderbar; Änderungen erfolgen als neue Fassung.','club-manager') ) ); ?>)">✓ <?php _e('Speichern und freigeben','club-manager'); ?></button>
                <a class="button" target="_blank" href="<?php echo esc_url( TB_Documents::view_url( $doc->id, $draft->id ) ); ?>"><?php _e('Vorschau','club-manager'); ?></a>
                <?php if ( $cur && (int) $cur->id !== (int) $draft->id ): ?><a class="button" href="<?php echo esc_url( $base . '&doc=' . $doc->id . '&cmp=' . $cur->id . '&with=' . $draft->id ); ?>"><?php _e('Mit gültiger Fassung vergleichen','club-manager'); ?></a><?php endif; ?></p>
        </form>
        <form method="post" action="<?php echo esc_url( $post ); ?>" onsubmit="return confirm('Entwurf verwerfen?')" style="margin-top:6px"><?php wp_nonce_field( 'tb_doc_delete_draft_' . $draft->id ); ?><input type="hidden" name="action" value="tb_doc_delete_draft"><input type="hidden" name="vid" value="<?php echo (int) $draft->id; ?>"><button class="button-link" style="color:#b32d2e"><?php _e('Entwurf verwerfen','club-manager'); ?></button></form>
    <?php else: ?>
        <h3><?php _e('Neue Fassung','club-manager'); ?></h3>
        <form method="post" action="<?php echo esc_url( $post ); ?>" style="display:inline-block;margin-right:10px"><?php wp_nonce_field( 'tb_doc_new_draft_' . $doc->id ); ?><input type="hidden" name="action" value="tb_doc_new_draft"><input type="hidden" name="doc" value="<?php echo (int) $doc->id; ?>">
            <button class="button button-primary">✍ <?php echo $vers ? esc_html__('Neue Fassung aus der letzten erstellen','club-manager') : esc_html__('Text im Club Manager schreiben','club-manager'); ?></button></form>
    <?php endif; ?>
        <form method="post" action="<?php echo esc_url( $post ); ?>" enctype="multipart/form-data" style="margin-top:12px;background:#f9f9f9;border:1px solid #ddd;border-radius:8px;padding:10px 16px">
            <?php wp_nonce_field( 'tb_doc_import_' . $doc->id ); ?><input type="hidden" name="action" value="tb_doc_import"><input type="hidden" name="doc" value="<?php echo (int) $doc->id; ?>">
            <strong>📄 <?php _e('Fassung aus Datei übernehmen','club-manager'); ?></strong><br>
            <input type="file" name="file" accept=".docx,.txt,.pdf" required> <button class="button"><?php _e('Hochladen','club-manager'); ?></button>
            <p class="description"><?php _e('Word (.docx) oder Text: wird als Text übernommen, das Original bleibt in der Dateiablage. PDF: nur als Original – Text bitte einfügen oder die Word-Fassung nehmen.','club-manager'); ?><?php if ( $draft ): ?> <strong><?php _e('Ersetzt den aktuellen Entwurf.','club-manager'); ?></strong><?php endif; ?></p>
        </form>
    </div>
    <div>
        <h3><?php _e('Fassungen','club-manager'); ?></h3>
        <table class="widefat striped"><thead><tr><th><?php _e('Fassung','club-manager'); ?></th><th><?php _e('Gültig ab','club-manager'); ?></th><th><?php _e('Beschluss / Änderung','club-manager'); ?></th><th></th></tr></thead><tbody>
        <?php if ( ! $vers ): ?><tr><td colspan="4"><?php _e('Noch keine Fassung.','club-manager'); ?></td></tr><?php endif; ?>
        <?php foreach ( $vers as $k => $v ): $prev = $vers[ $k + 1 ] ?? null; ?>
            <tr><td><strong><?php echo (int) $v->version; ?></strong> <?php echo $v->status === 'draft' ? '<span style="color:#b45309">' . esc_html__('Entwurf','club-manager') . '</span>' : ( $cur && (int) $cur->id === (int) $v->id ? '<span style="color:#1a7f37">✓ ' . esc_html__('gültig','club-manager') . '</span>' : ( $up && (int) $up->id === (int) $v->id ? esc_html__('kommt','club-manager') : '<span class="description">' . esc_html__('abgelöst','club-manager') . '</span>' ) ); ?></td>
                <td><?php echo esc_html( $dt( $v->valid_from ) ); ?></td>
                <td><?php echo esc_html( TB_Documents::resolution_label( $v->minutes_item_id ) ); ?><?php if ( $v->change_note !== '' ): ?><br><span class="description"><?php echo esc_html( $v->change_note ); ?></span><?php endif; ?></td>
                <td style="white-space:nowrap"><a target="_blank" href="<?php echo esc_url( TB_Documents::view_url( $doc->id, $v->id ) ); ?>"><?php _e('ansehen','club-manager'); ?></a><?php if ( $prev ): ?> · <a href="<?php echo esc_url( $base . '&doc=' . $doc->id . '&cmp=' . $prev->id . '&with=' . $v->id ); ?>"><?php _e('Änderungen','club-manager'); ?></a><?php endif; ?>
                    <?php if ( $v->file_id && ( $f = TB_Media::get( (int) $v->file_id ) ) ): ?> · <a href="<?php echo esc_url( TB_Media::url( $f->id ) ); ?>" title="<?php echo esc_attr( $f->original_name ); ?>">📎</a><?php endif; ?></td></tr>
        <?php endforeach; ?></tbody></table>

        <h3><?php _e('Einstellungen des Dokuments','club-manager'); ?></h3>
        <form method="post" action="<?php echo esc_url( $post ); ?>" style="background:#f9f9f9;border:1px solid #ddd;border-radius:8px;padding:10px 16px">
            <?php wp_nonce_field( 'tb_doc_save' ); ?><input type="hidden" name="action" value="tb_doc_save"><input type="hidden" name="id" value="<?php echo (int) $doc->id; ?>">
            <p><input type="text" name="title" class="regular-text" value="<?php echo esc_attr( $doc->title ); ?>"> <select name="category"><?php foreach ( TB_Documents::CATEGORIES as $k => $l ): ?><option value="<?php echo esc_attr($k); ?>" <?php selected( $doc->category, $k ); ?>><?php echo esc_html($l); ?></option><?php endforeach; ?></select></p>
            <p><input type="text" name="description" class="large-text" maxlength="255" value="<?php echo esc_attr( $doc->description ); ?>" placeholder="<?php esc_attr_e('Kurzbeschreibung (optional)','club-manager'); ?>"></p>
            <p><label><input type="checkbox" name="member_visible" value="1" <?php checked( (int) $doc->member_visible === 1 ); ?>> <?php _e('gültige Fassung im Mitgliederbereich zeigen','club-manager'); ?></label><br>
               <label><input type="checkbox" name="is_public" value="1" <?php checked( (int) $doc->is_public === 1 ); ?>> <?php _e('öffentlich abrufbar (ohne Anmeldung, z. B. Link im Beitrittsformular oder auf der Webseite)','club-manager'); ?></label>
               <?php if ( $doc->is_public ): ?><br><span class="description"><?php _e('Öffentlicher Link:','club-manager'); ?> <code style="font-size:11px"><?php echo esc_html( TB_Documents::view_url( $doc->id, 0, false ) ); ?></code></span><?php endif; ?></p>
            <button class="button"><?php _e('Speichern','club-manager'); ?></button>
        </form>
        <?php if ( $is_admin ): ?><form method="post" action="<?php echo esc_url( $post ); ?>" style="margin-top:12px" onsubmit="return confirm('Dokument mit allen Fassungen endgültig löschen?')"><?php wp_nonce_field( 'tb_doc_delete_' . $doc->id ); ?><input type="hidden" name="action" value="tb_doc_delete"><input type="hidden" name="id" value="<?php echo (int) $doc->id; ?>"><button class="button-link" style="color:#b32d2e"><?php _e('Dokument endgültig löschen','club-manager'); ?></button></form><?php endif; ?>
    </div>
    </div>
    <?php endif; ?>

<?php else: ?>
<?php if ( $is_admin ): ?><h2 class="nav-tab-wrapper"><a class="nav-tab <?php echo $tab === 'list' ? 'nav-tab-active' : ''; ?>" href="<?php echo esc_url( $base ); ?>"><?php _e('Dokumente','club-manager'); ?></a><a class="nav-tab <?php echo $tab === 'settings' ? 'nav-tab-active' : ''; ?>" href="<?php echo esc_url( $base . '&tab=settings' ); ?>"><?php _e('Einstellungen','club-manager'); ?></a></h2><?php endif; ?>
<?php if ( $tab === 'list' ): $docs = TB_Documents::all(); ?>
    <table class="widefat striped" style="max-width:1100px;margin-top:12px"><thead><tr><th><?php _e('Dokument','club-manager'); ?></th><th><?php _e('Gültige Fassung','club-manager'); ?></th><th><?php _e('Sichtbar für','club-manager'); ?></th><th></th></tr></thead><tbody>
    <?php if ( ! $docs ): ?><tr><td colspan="4"><?php _e('Noch keine Dokumente. Lege unten zum Beispiel die Satzung an.','club-manager'); ?></td></tr><?php endif; ?>
    <?php foreach ( $docs as $d ): $c = TB_Documents::current_version( $d->id ); $u = TB_Documents::upcoming_version( $d->id ); $dr = TB_Documents::draft_version( $d->id ); ?>
        <tr><td><a href="<?php echo esc_url( $base . '&doc=' . $d->id ); ?>"><strong><?php echo esc_html( $d->title ); ?></strong></a><br><span class="description"><?php echo esc_html( TB_Documents::CATEGORIES[ $d->category ] ?? '' ); ?><?php echo $d->description !== '' ? ' · ' . esc_html( $d->description ) : ''; ?></span></td>
            <td><?php echo $c ? sprintf( esc_html__('Fassung %1$d seit %2$s','club-manager'), (int) $c->version, esc_html( $dt( $c->valid_from ) ) ) : '—'; ?><?php if ( $u ): ?><br><strong><?php printf( esc_html__('neu ab %s','club-manager'), esc_html( $dt( $u->valid_from ) ) ); ?></strong><?php endif; ?><?php if ( $dr ): ?><br><span style="color:#b45309"><?php _e('Entwurf in Arbeit','club-manager'); ?></span><?php endif; ?></td>
            <td><?php echo esc_html( implode( ', ', array_filter( [ $d->member_visible ? __('Mitglieder','club-manager') : '', $d->is_public ? __('alle (öffentlich)','club-manager') : '' ] ) ) ?: __('nur Berechtigte','club-manager') ); ?></td>
            <td><?php if ( $c ): ?><a target="_blank" href="<?php echo esc_url( TB_Documents::view_url( $d->id ) ); ?>">🖨</a><?php endif; ?></td></tr>
    <?php endforeach; ?></tbody></table>
    <form method="post" action="<?php echo esc_url( $post ); ?>" style="margin-top:16px;background:#f9f9f9;border:1px solid #ddd;border-radius:8px;padding:10px 16px;max-width:1100px">
        <?php wp_nonce_field( 'tb_doc_save' ); ?><input type="hidden" name="action" value="tb_doc_save">
        <strong>➕ <?php _e('Neues Dokument','club-manager'); ?></strong>
        <select name="category"><?php foreach ( TB_Documents::CATEGORIES as $k => $l ): ?><option value="<?php echo esc_attr($k); ?>"><?php echo esc_html($l); ?></option><?php endforeach; ?></select>
        <input type="text" name="title" class="regular-text" placeholder="<?php esc_attr_e('Titel (leer = Art)','club-manager'); ?>"> <button class="button button-primary"><?php _e('Anlegen','club-manager'); ?></button>
    </form>
<?php elseif ( $tab === 'settings' ): ?>
    <form method="post" action="<?php echo esc_url( $post ); ?>" style="max-width:820px;background:#f9f9f9;border:1px solid #ddd;border-radius:8px;padding:12px 20px;margin-top:14px">
        <?php wp_nonce_field( 'tb_doc_settings' ); ?><input type="hidden" name="action" value="tb_doc_settings">
        <p><label><input type="checkbox" name="documents_portal_enabled" value="1" <?php checked( TB_Database::get_setting( 'documents_portal_enabled', '0' ), '1' ); ?>> <strong><?php _e('Reiter „Dokumente“ im Mitgliederbereich','club-manager'); ?></strong></label><br>
            <span class="description" style="margin-left:22px"><?php echo TB_Portal::enabled() ? esc_html__('Zeigt die gültigen Fassungen aller Dokumente mit dem Häkchen „im Mitgliederbereich zeigen“.','club-manager') : esc_html__('Wirkt erst, wenn der Mitgliederbereich (Hauptschalter) eingeschaltet ist.','club-manager'); ?></span></p>
        <p><label><strong><?php _e('Satzung im Beitrittsformular verlinken','club-manager'); ?></strong><br><select name="documents_join_link"><option value="0">— <?php _e('nicht verlinken','club-manager'); ?> —</option><?php foreach ( TB_Documents::all() as $d ): ?><option value="<?php echo (int) $d->id; ?>" <?php selected( (int) TB_Database::get_setting( 'documents_join_link', 0 ), (int) $d->id ); ?> <?php disabled( ! $d->is_public ); ?>><?php echo esc_html( $d->title . ( $d->is_public ? '' : ' – ' . __('nicht öffentlich','club-manager') ) ); ?></option><?php endforeach; ?></select></label><br>
            <span class="description"><?php _e('Im Beitrittsformular wird beim Satz „unter Anerkennung der Satzung …“ ein Link auf die gültige Fassung ergänzt. Das Dokument muss öffentlich abrufbar sein.','club-manager'); ?></span></p>
        <?php submit_button( __('Speichern','club-manager') ); ?>
    </form>
<?php endif; ?>
<?php endif; ?>
</div>
