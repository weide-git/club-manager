<?php if ( ! defined('ABSPATH') ) exit;
$is_admin = current_user_can('administrator');
$tabs = [ 'list' => __('Protokolle','club-manager'), 'resolutions' => __('Beschlusssammlung','club-manager'), 'new' => __('➕ Neues Protokoll','club-manager') ] + ( $is_admin ? [ 'settings' => __('Einstellungen','club-manager') ] : [] );
$edit = absint( $_GET['edit'] ?? 0 );
$tab  = sanitize_key( $_GET['tab'] ?? 'list' ); if ( ! isset( $tabs[ $tab ] ) ) $tab = 'list';
$base = admin_url( 'admin.php?page=tennis-minutes' );
$post = admin_url( 'admin-post.php' );
$dt = fn( $v ) => $v ? date_i18n( 'd.m.Y', strtotime( $v ) ) : '';
$badge = fn( $m ) => $m->status === 'released'
    ? '<span style="color:#1a7f37">✓ ' . esc_html__('freigegeben','club-manager') . ( (int) $m->version > 1 ? ' · ' . sprintf( esc_html__('Fassung %d','club-manager'), (int) $m->version ) : '' ) . '</span>'
    : '<span style="color:#b45309">' . esc_html__('Entwurf','club-manager') . '</span>';
?>
<div class="wrap tb-admin">
<h1>📝 <?php _e('Protokolle','club-manager'); ?></h1>

<?php if ( $edit && ( $m = TB_Minutes::get( $edit ) ) ):
    $items = TB_Minutes::items( $m->id ); $released = $m->status === 'released';
    if ( ! $items ) $items = array_map( fn( $x ) => (object) ( $x + [ 'resolution' => '', 'votes_yes' => null, 'votes_no' => null, 'votes_abstain' => null, 'result' => '' ] ), TB_Minutes::items_from_content( $m->content ) );
    $qmin = TB_Minutes::quorum_min( $m->type ); $qrule = TB_Minutes::quorum_rule( $m->type ); ?>
    <p><a href="<?php echo esc_url( $base ); ?>">← <?php _e('zur Liste','club-manager'); ?></a> &nbsp; <?php echo $badge( $m ); ?>
       &nbsp; <a class="button" target="_blank" href="<?php echo esc_url( TB_Minutes::print_url( $m->id ) ); ?>">🖨 <?php _e('Druckansicht / PDF','club-manager'); ?></a>
       <?php if ( $m->source_file_id && ( $f = TB_Media::get( (int) $m->source_file_id ) ) ): ?> &nbsp; <a href="<?php echo esc_url( TB_Media::url( $f->id ) ); ?>">📎 <?php printf( esc_html__('Original: %s','club-manager'), esc_html( $f->original_name ) ); ?></a><?php endif; ?></p>
    <?php if ( $released ): ?><div class="notice notice-info inline"><p><?php _e('Dieses Protokoll ist freigegeben. Änderungen sind nur als Berichtigung mit Begründung möglich; der bisherige Stand bleibt als ältere Fassung erhalten.','club-manager'); ?></p></div><?php endif; ?>

    <form method="post" action="<?php echo esc_url( $post ); ?>" id="tbm-form">
        <?php wp_nonce_field( 'tb_minutes_save_' . $m->id ); ?><input type="hidden" name="action" value="tb_minutes_save"><input type="hidden" name="id" value="<?php echo (int) $m->id; ?>">
        <div style="background:#fff;border:1px solid #ddd;border-radius:8px;padding:10px 18px;max-width:1100px">
        <table class="form-table" role="presentation">
            <tr><th><?php _e('Art / Datum','club-manager'); ?></th><td><select name="type"><?php foreach ( TB_Minutes::TYPES as $k => $l ): ?><option value="<?php echo esc_attr($k); ?>" <?php selected( $m->type, $k ); ?>><?php echo esc_html($l); ?></option><?php endforeach; ?></select>
                <input type="date" name="meeting_date" required value="<?php echo esc_attr( $m->meeting_date ); ?>"> <?php _e('von','club-manager'); ?> <input type="time" name="start_time" value="<?php echo esc_attr( substr( (string) $m->start_time, 0, 5 ) ); ?>"> <?php _e('bis','club-manager'); ?> <input type="time" name="end_time" value="<?php echo esc_attr( substr( (string) $m->end_time, 0, 5 ) ); ?>"></td></tr>
            <tr><th><?php _e('Titel / Ort','club-manager'); ?></th><td><input type="text" name="title" class="regular-text" maxlength="200" value="<?php echo esc_attr( $m->title ); ?>"> <input type="text" name="location" maxlength="150" value="<?php echo esc_attr( $m->location ); ?>" placeholder="<?php esc_attr_e('Ort, z. B. Clubhaus','club-manager'); ?>"></td></tr>
            <?php $split = function ( $v ) { $p = array_map( 'trim', explode( ',', (string) $v, 2 ) ); return [ $p[0] ?? '', $p[1] ?? '' ]; };
                  [ $ch_n, $ch_f ] = $split( $m->chair ); [ $rc_n, $rc_f ] = $split( $m->recorder ); ?>
            <tr><th><?php _e('Versammlungsleitung','club-manager'); ?></th><td><input type="text" name="chair_name" list="tbm-members" maxlength="80" value="<?php echo esc_attr( $ch_n ); ?>" placeholder="<?php esc_attr_e('Name (aus Mitgliedern wählen oder eintippen)','club-manager'); ?>" style="width:260px"> <input type="text" name="chair_role" list="tbm-roles" maxlength="40" value="<?php echo esc_attr( $ch_f ); ?>" placeholder="<?php esc_attr_e('Funktion, z. B. 1. Vorsitzender','club-manager'); ?>" style="width:220px"></td></tr>
            <tr><th><?php _e('Protokollführung','club-manager'); ?></th><td><input type="text" name="recorder_name" list="tbm-members" maxlength="80" value="<?php echo esc_attr( $rc_n ); ?>" placeholder="<?php esc_attr_e('Name (aus Mitgliedern wählen oder eintippen)','club-manager'); ?>" style="width:260px"> <input type="text" name="recorder_role" list="tbm-roles" maxlength="40" value="<?php echo esc_attr( $rc_f ); ?>" placeholder="<?php esc_attr_e('Funktion, z. B. Schriftführer','club-manager'); ?>" style="width:220px">
                <datalist id="tbm-members"><?php foreach ( TB_Minutes::selectable_members() as $mm ): ?><option value="<?php echo esc_attr( trim( $mm->first_name . ' ' . $mm->last_name ) ); ?>"><?php endforeach; ?></datalist>
                <datalist id="tbm-roles"><?php foreach ( TB_Minutes::role_suggestions() as $r ): ?><option value="<?php echo esc_attr( $r ); ?>"><?php endforeach; ?></datalist>
                <br><span class="description"><?php _e('Im Ausdruck: „(gez. Name, Funktion)“ unter dem Protokoll.','club-manager'); ?></span></td></tr>
            <tr><th><?php _e('Anwesenheit','club-manager'); ?></th><td>
                <input type="number" name="present_count" min="0" style="width:80px" value="<?php echo esc_attr( (string) $m->present_count ); ?>"> <?php echo $m->type === 'mv' ? esc_html__('stimmberechtigte Mitglieder anwesend','club-manager') : esc_html__('anwesend','club-manager'); ?>,
                <?php _e('von','club-manager'); ?> <input type="number" name="entitled_count" min="0" style="width:80px" value="<?php echo esc_attr( (string) $m->entitled_count ); ?>"> <?php _e('Stimmberechtigten (optional)','club-manager'); ?>,
                <input type="number" name="guests_count" min="0" style="width:70px" value="<?php echo esc_attr( (string) $m->guests_count ); ?>"> <?php _e('Gäste','club-manager'); ?>
                <?php $sel_ids = array_filter( array_map( 'absint', explode( ',', (string) $m->attendee_ids ) ) ); $mem = TB_Minutes::selectable_members( $m ); ?>
<?php if ( $mem ): ?>
                <details style="margin-top:8px" <?php echo $sel_ids ? 'open' : ''; ?>><summary style="cursor:pointer"><?php _e('Anwesende Mitglieder auswählen (optional)','club-manager'); ?> – <span id="tbm-selcount"><?php echo count( $sel_ids ); ?></span> <?php _e('ausgewählt','club-manager'); ?></summary>
                    <p style="margin:6px 0"><input type="search" id="tbm-memsearch" placeholder="<?php esc_attr_e('Name suchen …','club-manager'); ?>" style="width:220px"> <label><input type="checkbox" id="tbm-onlysel"> <?php _e('nur ausgewählte zeigen','club-manager'); ?></label>
                        <label style="margin-left:10px"><input type="checkbox" id="tbm-autocount" <?php checked( $m->present_count === null || (int) $m->present_count === count( $sel_ids ) + 0 ); ?>> <?php _e('Anzahl automatisch aus der Auswahl','club-manager'); ?></label></p>
                    <style>#tbm-memlist{display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:2px 14px;max-height:240px;overflow-y:auto;overflow-x:hidden;border:1px solid #ddd;border-radius:6px;padding:6px 10px;background:#fff}
                        #tbm-memlist label{display:flex;align-items:center;gap:6px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;padding:1px 0}#tbm-memlist label.tbm-hide{display:none}#tbm-memlist label:has(input:checked){font-weight:600}</style>
                    <div id="tbm-memlist">
                    <?php foreach ( $mem as $mm ): ?><label title="<?php echo esc_attr( $mm->last_name . ', ' . $mm->first_name ); ?>" data-n="<?php echo esc_attr( mb_strtolower( $mm->first_name . ' ' . $mm->last_name ) ); ?>"><input type="checkbox" name="attendee_ids[]" value="<?php echo (int) $mm->id; ?>" <?php checked( in_array( (int) $mm->id, $sel_ids, true ) ); ?>> <?php echo esc_html( $mm->last_name . ', ' . $mm->first_name ); ?></label><?php endforeach; ?>
                    </div></details>
<?php endif; ?>
                <details style="margin-top:6px" <?php echo trim( (string) $m->attendees ) !== '' ? 'open' : ''; ?>><summary style="cursor:pointer"><?php _e('Weitere Anwesende, Gäste, Verhinderte (optional, freier Text)','club-manager'); ?></summary><textarea name="attendees" rows="3" class="large-text" placeholder="<?php esc_attr_e('z. B. Julian Heil – Vereinstrainer (Gast). Verhindert: Gerd Fretschner','club-manager'); ?>"><?php echo esc_textarea( (string) $m->attendees ); ?></textarea>
                    <span class="description"><?php _e('Im Ausdruck stehen bis zu 8 Namen im Kopf, bei mehr eine eigene Seite „Anwesenheitsliste“.','club-manager'); ?></span></details>
                <script>(function(){
                    if (!document.getElementById('tbm-memlist')) return;
                    const list = document.getElementById('tbm-memlist'), q = document.getElementById('tbm-memsearch'), only = document.getElementById('tbm-onlysel'), cnt = document.getElementById('tbm-selcount'), auto = document.getElementById('tbm-autocount'), pc = document.querySelector('input[name=present_count]');
                    const filter = () => { const v = q.value.trim().toLowerCase(); list.querySelectorAll('label').forEach(l => { const c = l.querySelector('input').checked; l.classList.toggle('tbm-hide', !( ( !v || l.dataset.n.includes(v) ) && ( !only.checked || c ) )); }); };
                    const recount = () => { const n = list.querySelectorAll('input:checked').length; cnt.textContent = n; if (auto.checked) pc.value = n || ''; };
                    q.addEventListener('input', filter); only.addEventListener('change', filter); list.addEventListener('change', () => { recount(); filter(); }); auto.addEventListener('change', recount);
                })();</script></td></tr>
            <tr><th><?php _e('Beschlussfähigkeit','club-manager'); ?></th><td><select name="quorum"><?php foreach ( TB_Minutes::QUORUM as $k => $l ): ?><option value="<?php echo esc_attr($k); ?>" <?php selected( $m->quorum, $k ); ?>><?php echo esc_html($l); ?></option><?php endforeach; ?></select>
                <input type="text" name="quorum_note" class="regular-text" maxlength="255" value="<?php echo esc_attr( $m->quorum_note ); ?>" placeholder="<?php echo esc_attr( $qrule ?: __('Hinweis, z. B. Satzungsregel','club-manager') ); ?>">
                <?php [ , $qt ] = TB_Minutes::quorum_state( $m ); ?><br><span class="description"><?php echo $qt ? esc_html( $qt ) : ( $qmin !== null ? sprintf( esc_html__('Automatisch: beschlussfähig ab %d Anwesenden (Einstellung).','club-manager'), $qmin ) : esc_html__('Für „automatisch“ unter Einstellungen die Mindestzahl hinterlegen, sonst von Hand wählen.','club-manager') ); ?></span></td></tr>
            <?php if ( TB_Minutes::portal_enabled() || $m->type === 'mv' ): ?><tr class="tbm-mv"><th><?php _e('Mitgliederbereich','club-manager'); ?></th><td><label><input type="checkbox" name="member_visible" value="1" <?php checked( (int) $m->member_visible === 1 ); ?>> <?php _e('nach der Freigabe für Mitglieder im Mitgliederbereich zeigen','club-manager'); ?></label>
                <?php if ( ! TB_Minutes::portal_enabled() ): ?><br><span class="description"><?php _e('Wirkt erst, wenn „Protokolle im Mitgliederbereich“ unter Einstellungen eingeschaltet ist.','club-manager'); ?></span><?php endif; ?></td></tr><?php endif; ?>
        </table>
        </div>

        <h2><?php _e('Protokolltext','club-manager'); ?></h2>
        <div style="max-width:1100px"><?php wp_editor( (string) $m->content, 'tbm_content', [ 'textarea_name' => 'content', 'textarea_rows' => 22, 'media_buttons' => false, 'tinymce' => [ 'block_formats' => 'Absatz=p;Überschrift TOP=h2;Unterüberschrift=h3' ], 'quicktags' => true ] ); ?></div>

        <h2><?php _e('Tagesordnung und Beschlüsse','club-manager'); ?></h2>
        <p class="description"><?php _e('Ein Eintrag je Tagesordnungspunkt. Steht ein Beschlusstext dabei, erscheint er in der Beschlusstabelle des Protokolls und in der Beschlusssammlung. Ohne Auswahl wird das Ergebnis aus den Stimmen ermittelt.','club-manager'); ?></p>
        <table class="widefat" id="tbm-items" style="max-width:1100px"><thead><tr><th style="width:80px"><?php _e('TOP','club-manager'); ?></th><th><?php _e('Thema / Beschluss','club-manager'); ?></th><th style="width:60px"><?php _e('Ja','club-manager'); ?></th><th style="width:60px"><?php _e('Nein','club-manager'); ?></th><th style="width:60px"><?php _e('Enth.','club-manager'); ?></th><th style="width:170px"><?php _e('Ergebnis','club-manager'); ?></th><th style="width:30px"></th></tr></thead><tbody>
        <?php $rows = $items ?: [ (object) [ 'top_no' => '', 'title' => '', 'resolution' => '', 'votes_yes' => null, 'votes_no' => null, 'votes_abstain' => null, 'result' => '' ] ];
        foreach ( array_values( $rows ) as $i => $it ): ?>
            <tr><td><input type="text" name="items[<?php echo $i; ?>][top_no]" style="width:100%" value="<?php echo esc_attr( $it->top_no ); ?>"></td>
                <td><input type="text" name="items[<?php echo $i; ?>][title]" style="width:100%" placeholder="<?php esc_attr_e('Thema','club-manager'); ?>" value="<?php echo esc_attr( $it->title ); ?>"><textarea name="items[<?php echo $i; ?>][resolution]" rows="2" style="width:100%;margin-top:4px" placeholder="<?php esc_attr_e('Beschlusstext (leer = kein Beschluss)','club-manager'); ?>"><?php echo esc_textarea( (string) $it->resolution ); ?></textarea></td>
                <td><input type="number" min="0" name="items[<?php echo $i; ?>][votes_yes]" style="width:100%" value="<?php echo esc_attr( (string) $it->votes_yes ); ?>"></td>
                <td><input type="number" min="0" name="items[<?php echo $i; ?>][votes_no]" style="width:100%" value="<?php echo esc_attr( (string) $it->votes_no ); ?>"></td>
                <td><input type="number" min="0" name="items[<?php echo $i; ?>][votes_abstain]" style="width:100%" value="<?php echo esc_attr( (string) $it->votes_abstain ); ?>"></td>
                <td><select name="items[<?php echo $i; ?>][result]" style="width:100%"><?php foreach ( TB_Minutes::RESULTS as $k => $l ): ?><option value="<?php echo esc_attr($k); ?>" <?php selected( (string) $it->result, $k ); ?>><?php echo esc_html($l); ?></option><?php endforeach; ?></select>
                    <?php if ( isset( $it->id ) && ( $rl = TB_Minutes::result_label( $it ) ) ): ?><span class="description" style="font-size:11px"><?php echo esc_html( $rl ); ?></span><?php endif; ?></td>
                <td><button type="button" class="button-link tbm-del" title="<?php esc_attr_e('Zeile entfernen','club-manager'); ?>" style="color:#b32d2e">✕</button></td></tr>
        <?php endforeach; ?></tbody></table>
        <p><button type="button" class="button" id="tbm-add">+ <?php _e('Tagesordnungspunkt','club-manager'); ?></button></p>

        <?php if ( $released ): ?><p><label><strong><?php _e('Grund der Berichtigung','club-manager'); ?></strong> <span style="color:#b32d2e">*</span><br><input type="text" name="reason" class="large-text" maxlength="255" placeholder="<?php esc_attr_e('z. B. Tippfehler im Namen korrigiert, Stimmenzahl TOP 7 berichtigt','club-manager'); ?>"></label></p><?php endif; ?>
        <p style="display:flex;gap:8px;flex-wrap:wrap"><?php submit_button( $released ? __('Berichtigung speichern','club-manager') : __('Entwurf speichern','club-manager'), 'primary', 'submit', false ); ?>
            <?php if ( ! $released ): ?><button class="button" name="then_release" value="1" onclick="return confirm(<?php echo esc_attr( wp_json_encode( __('Speichern und freigeben? Danach sind nur noch Berichtigungen mit Begründung möglich.','club-manager') ) ); ?>)">✓ <?php _e('Speichern und freigeben','club-manager'); ?></button><?php endif; ?></p>
    </form>
    <script>
    (function(){
        const tb = document.querySelector('#tbm-items tbody');
        document.getElementById('tbm-add').addEventListener('click', function(){
            const last = tb.querySelector('tr:last-child'), n = tb.querySelectorAll('tr').length, c = last.cloneNode(true);
            c.querySelectorAll('input,textarea,select').forEach(e => { e.name = e.name.replace(/items\[\d+\]/, 'items[' + n + ']'); if (e.tagName === 'SELECT') e.selectedIndex = 0; else e.value = ''; });
            c.querySelectorAll('.description').forEach(e => e.remove());
            const m = (last.querySelector('input').value || '').match(/(\d+)\s*$/); if (m) c.querySelector('input').value = last.querySelector('input').value.replace(/\d+\s*$/, String(+m[1] + 1));
            tb.appendChild(c);
        });
        tb.addEventListener('click', e => { if (e.target.classList.contains('tbm-del')) { if (tb.querySelectorAll('tr').length > 1) e.target.closest('tr').remove(); else e.target.closest('tr').querySelectorAll('input,textarea').forEach(x => x.value = ''); } });
    })();
    </script>

    <h3><?php _e('Anlagen','club-manager'); ?></h3>
    <?php $atts = TB_Minutes::attachments( $m->id ); ?>
    <?php if ( $atts ): ?><table class="widefat striped" style="max-width:900px"><tbody>
        <?php foreach ( $atts as $a ): ?><tr><td><a href="<?php echo esc_url( TB_Media::url( $a->id ) ); ?>" target="_blank">📎 <?php echo esc_html( $a->original_name ); ?></a></td><td style="width:90px"><?php echo esc_html( size_format( (int) $a->size ) ); ?></td><td style="width:140px"><?php echo esc_html( date_i18n( 'd.m.Y', strtotime( $a->created_at ) ) ); ?></td>
            <td style="width:70px"><form method="post" action="<?php echo esc_url( $post ); ?>" onsubmit="return confirm('Anlage löschen?')"><?php wp_nonce_field( 'tb_minutes_attach_delete_' . $a->id ); ?><input type="hidden" name="action" value="tb_minutes_attach_delete"><input type="hidden" name="media" value="<?php echo (int) $a->id; ?>"><input type="hidden" name="id" value="<?php echo (int) $m->id; ?>"><button class="button-link" style="color:#b32d2e"><?php _e('löschen','club-manager'); ?></button></form></td></tr><?php endforeach; ?>
    </tbody></table><?php else: ?><p class="description"><?php _e('Noch keine Anlagen.','club-manager'); ?></p><?php endif; ?>
    <form method="post" action="<?php echo esc_url( $post ); ?>" enctype="multipart/form-data" style="margin:8px 0 18px"><?php wp_nonce_field( 'tb_minutes_attach_' . $m->id ); ?><input type="hidden" name="action" value="tb_minutes_attach"><input type="hidden" name="id" value="<?php echo (int) $m->id; ?>">
        <input type="file" name="files[]" multiple accept=".pdf,.docx,.txt,image/*" required> <button class="button"><?php _e('Anlagen hochladen','club-manager'); ?></button>
        <span class="description"><?php _e('PDF, Word, Text oder Fotos – z. B. Kassenbericht, unterschriebene Anwesenheitsliste. Im Ausdruck werden sie unter „Anlagen“ genannt.','club-manager'); ?></span></form>

    <?php $vers = TB_Minutes::versions( $m->id ); if ( $vers ): ?>
    <h3><?php _e('Ältere Fassungen','club-manager'); ?></h3>
    <table class="widefat striped" style="max-width:900px"><thead><tr><th><?php _e('Fassung','club-manager'); ?></th><th><?php _e('Ersetzt am','club-manager'); ?></th><th><?php _e('Von','club-manager'); ?></th><th><?php _e('Grund der Berichtigung','club-manager'); ?></th><th></th></tr></thead><tbody>
    <?php foreach ( $vers as $v ): $u = $v->changed_by ? get_userdata( (int) $v->changed_by ) : null; ?><tr><td><?php echo (int) $v->version; ?></td><td><?php echo esc_html( date_i18n( 'd.m.Y H:i', strtotime( $v->changed_at ) ) ); ?></td><td><?php echo esc_html( $u ? $u->display_name : '—' ); ?></td><td><?php echo esc_html( $v->reason ); ?></td><td><a target="_blank" href="<?php echo esc_url( TB_Minutes::print_url( $m->id, $v->id ) ); ?>"><?php _e('ansehen','club-manager'); ?></a></td></tr><?php endforeach; ?></tbody></table>
    <?php endif; ?>
    <?php if ( ! $released || $is_admin ): ?>
    <form method="post" action="<?php echo esc_url( $post ); ?>" style="margin-top:16px" onsubmit="return confirm(<?php echo esc_attr( wp_json_encode( $released ? __('Freigegebenes Protokoll mit allen Fassungen endgültig löschen?','club-manager') : __('Entwurf löschen?','club-manager') ) ); ?>)"><?php wp_nonce_field( 'tb_minutes_delete_' . $m->id ); ?><input type="hidden" name="action" value="tb_minutes_delete"><input type="hidden" name="id" value="<?php echo (int) $m->id; ?>"><button class="button-link" style="color:#b32d2e"><?php echo $released ? esc_html__('Protokoll endgültig löschen','club-manager') : esc_html__('Entwurf löschen','club-manager'); ?></button></form>
    <?php endif; ?>

<?php else: ?>
<h2 class="nav-tab-wrapper"><?php foreach ( $tabs as $k => $l ): ?><a href="<?php echo esc_url( $base . '&tab=' . $k ); ?>" class="nav-tab <?php echo $tab === $k ? 'nav-tab-active' : ''; ?>"><?php echo esc_html( $l ); ?></a><?php endforeach; ?></h2>

<?php if ( $tab === 'list' ):
    $f = [ 'type' => sanitize_key( $_GET['type'] ?? '' ), 'year' => absint( $_GET['year'] ?? 0 ), 'q' => sanitize_text_field( wp_unslash( $_GET['q'] ?? '' ) ) ]; $rows = TB_Minutes::query( $f ); ?>
    <form method="get" style="margin:10px 0;display:flex;gap:8px;flex-wrap:wrap"><input type="hidden" name="page" value="tennis-minutes">
        <input type="search" name="q" value="<?php echo esc_attr( $f['q'] ); ?>" placeholder="<?php esc_attr_e('Volltextsuche …','club-manager'); ?>">
        <select name="type"><option value=""><?php _e('alle Arten','club-manager'); ?></option><?php foreach ( TB_Minutes::TYPES as $k => $l ): ?><option value="<?php echo esc_attr($k); ?>" <?php selected( $f['type'], $k ); ?>><?php echo esc_html($l); ?></option><?php endforeach; ?></select>
        <select name="year"><option value="0"><?php _e('alle Jahre','club-manager'); ?></option><?php foreach ( TB_Minutes::years() as $y ): ?><option <?php selected( $f['year'], $y ); ?>><?php echo $y; ?></option><?php endforeach; ?></select>
        <button class="button"><?php _e('Filtern','club-manager'); ?></button></form>
    <table class="widefat striped tb-responsive-table"><thead><tr><th><?php _e('Datum','club-manager'); ?></th><th><?php _e('Protokoll','club-manager'); ?></th><th><?php _e('Art','club-manager'); ?></th><th><?php _e('Status','club-manager'); ?></th><th><?php _e('Mitglieder','club-manager'); ?></th><th></th></tr></thead><tbody>
    <?php if ( ! $rows ): ?><tr><td colspan="6"><?php _e('Noch keine Protokolle.','club-manager'); ?></td></tr><?php endif; ?>
    <?php foreach ( $rows as $r ): ?><tr><td><?php echo esc_html( $dt( $r->meeting_date ) ); ?></td><td><a href="<?php echo esc_url( $base . '&edit=' . $r->id ); ?>"><strong><?php echo esc_html( $r->title ); ?></strong></a></td><td><?php echo esc_html( TB_Minutes::TYPES[ $r->type ] ?? $r->type ); ?></td><td><?php echo $badge( $r ); ?></td>
        <td><?php echo ( $r->type === 'mv' && $r->member_visible ) ? ( TB_Minutes::portal_enabled() && $r->status === 'released' ? '👥 ' . esc_html__('sichtbar','club-manager') : '<span class="description">' . esc_html__('vorgesehen','club-manager') . '</span>' ) : '—'; ?></td>
        <td><a target="_blank" href="<?php echo esc_url( TB_Minutes::print_url( $r->id ) ); ?>">🖨</a></td></tr><?php endforeach; ?></tbody></table>

<?php elseif ( $tab === 'resolutions' ):
    $f = [ 'type' => sanitize_key( $_GET['type'] ?? '' ), 'year' => absint( $_GET['year'] ?? 0 ), 'q' => sanitize_text_field( wp_unslash( $_GET['q'] ?? '' ) ), 'released_only' => ! empty( $_GET['released'] ) ]; $rows = TB_Minutes::resolutions( $f ); ?>
    <form method="get" style="margin:10px 0;display:flex;gap:8px;flex-wrap:wrap;align-items:center"><input type="hidden" name="page" value="tennis-minutes"><input type="hidden" name="tab" value="resolutions">
        <input type="search" name="q" value="<?php echo esc_attr( $f['q'] ); ?>" placeholder="<?php esc_attr_e('Beschlüsse durchsuchen …','club-manager'); ?>" style="min-width:260px">
        <select name="type"><option value=""><?php _e('alle Arten','club-manager'); ?></option><?php foreach ( TB_Minutes::TYPES as $k => $l ): ?><option value="<?php echo esc_attr($k); ?>" <?php selected( $f['type'], $k ); ?>><?php echo esc_html($l); ?></option><?php endforeach; ?></select>
        <select name="year"><option value="0"><?php _e('alle Jahre','club-manager'); ?></option><?php foreach ( TB_Minutes::years() as $y ): ?><option <?php selected( $f['year'], $y ); ?>><?php echo $y; ?></option><?php endforeach; ?></select>
        <label><input type="checkbox" name="released" value="1" <?php checked( $f['released_only'] ); ?>> <?php _e('nur freigegebene Protokolle','club-manager'); ?></label>
        <button class="button"><?php _e('Suchen','club-manager'); ?></button>
        <a class="button" href="<?php echo esc_url( wp_nonce_url( add_query_arg( array_filter( [ 'action' => 'tb_minutes_csv', 'type' => $f['type'], 'year' => $f['year'] ?: null, 'q' => $f['q'], 'released' => $f['released_only'] ? 1 : null ] ), $post ), 'tb_minutes_csv' ) ); ?>">⬇ CSV</a></form>
    <p class="description"><?php printf( esc_html__('%d Beschlüsse','club-manager'), count( $rows ) ); ?></p>
    <table class="widefat striped tb-responsive-table"><thead><tr><th style="width:90px"><?php _e('Datum','club-manager'); ?></th><th style="width:150px"><?php _e('Sitzung','club-manager'); ?></th><th style="width:60px"><?php _e('TOP','club-manager'); ?></th><th><?php _e('Beschluss','club-manager'); ?></th><th style="width:110px"><?php _e('Abstimmung','club-manager'); ?></th><th style="width:150px"><?php _e('Ergebnis','club-manager'); ?></th></tr></thead><tbody>
    <?php if ( ! $rows ): ?><tr><td colspan="6"><?php _e('Keine Beschlüsse gefunden.','club-manager'); ?></td></tr><?php endif; ?>
    <?php foreach ( $rows as $r ): $res = TB_Minutes::result_of( $r ); ?><tr><td><?php echo esc_html( $dt( $r->meeting_date ) ); ?></td>
        <td><a href="<?php echo esc_url( $base . '&edit=' . $r->minutes_id ); ?>"><?php echo esc_html( TB_Minutes::TYPES[ $r->m_type ] ?? '' ); ?></a><?php echo $r->m_status !== 'released' ? ' <span class="description">(' . esc_html__('Entwurf','club-manager') . ')</span>' : ''; ?></td>
        <td><?php echo esc_html( $r->top_no ); ?></td><td><?php if ( $r->title !== '' ): ?><strong><?php echo esc_html( $r->title ); ?></strong><br><?php endif; ?><?php echo nl2br( esc_html( $r->resolution ) ); ?></td>
        <td><?php echo $r->votes_yes !== null || $r->votes_no !== null ? esc_html( (int) $r->votes_yes . ' / ' . (int) $r->votes_no . ' / ' . (int) $r->votes_abstain ) : '—'; ?></td>
        <td style="color:<?php echo in_array( $res, [ 'accepted', 'unanimous' ], true ) ? '#1a7f37' : ( $res === 'rejected' ? '#b32d2e' : 'inherit' ); ?>"><?php echo esc_html( TB_Minutes::result_label( $r ) ); ?></td></tr><?php endforeach; ?></tbody></table>
    <p class="description"><?php _e('Abstimmung: Ja / Nein / Enthaltungen.','club-manager'); ?></p>

<?php elseif ( $tab === 'new' ): ?>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(380px,1fr));gap:18px;max-width:1100px;margin-top:14px">
    <form method="post" action="<?php echo esc_url( $post ); ?>" style="background:#f9f9f9;border:1px solid #ddd;border-radius:8px;padding:12px 20px">
        <?php wp_nonce_field( 'tb_minutes_new' ); ?><input type="hidden" name="action" value="tb_minutes_new">
        <h3 style="margin-top:4px">✍ <?php _e('Im Club Manager schreiben','club-manager'); ?></h3>
        <p><label><?php _e('Art','club-manager'); ?><br><select name="type"><?php foreach ( TB_Minutes::TYPES as $k => $l ): ?><option value="<?php echo esc_attr($k); ?>"><?php echo esc_html($l); ?></option><?php endforeach; ?></select></label>
           <label style="margin-left:8px"><?php _e('Datum','club-manager'); ?><br><input type="date" name="meeting_date" required value="<?php echo esc_attr( current_time('Y-m-d') ); ?>"></label></p>
        <p><label><input type="checkbox" name="use_template" value="1" checked> <?php _e('mit Vorlage beginnen (übliche Tagesordnungspunkte)','club-manager'); ?></label></p>
        <button class="button button-primary"><?php _e('Protokoll anlegen','club-manager'); ?></button>
    </form>
    <form method="post" action="<?php echo esc_url( $post ); ?>" enctype="multipart/form-data" style="background:#f9f9f9;border:1px solid #ddd;border-radius:8px;padding:12px 20px">
        <?php wp_nonce_field( 'tb_minutes_import' ); ?><input type="hidden" name="action" value="tb_minutes_import">
        <h3 style="margin-top:4px">📄 <?php _e('Aus Word- oder Textdatei übernehmen','club-manager'); ?></h3>
        <p><label><?php _e('Art','club-manager'); ?><br><select name="type"><?php foreach ( TB_Minutes::TYPES as $k => $l ): ?><option value="<?php echo esc_attr($k); ?>"><?php echo esc_html($l); ?></option><?php endforeach; ?></select></label>
           <label style="margin-left:8px"><?php _e('Datum der Sitzung','club-manager'); ?><br><input type="date" name="meeting_date"></label></p>
        <p class="description" style="margin-top:-6px"><?php _e('Leer lassen, wenn das Datum im Dokument steht (z. B. „Datum: 22. April 2026 – 20:00 Uhr bis 21:45 Uhr“).','club-manager'); ?></p>
        <p><input type="file" name="file" accept=".docx,.txt,.pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document,text/plain,application/pdf" required></p>
        <p class="description"><?php _e('DOCX oder TXT. Übernommen werden Text, Überschriften, Listen, Fettdruck und Tabellen. Tagesordnungspunkte werden erkannt – auch als fette, nummerierte Punkte. Kopfzeilen wie „Datum:“, „Ort:“, „Anwesende:“ und „Gast:“, die Unterschrift „(gez. …)“ und eine „Anwesenheitsliste“ am Ende wandern in die passenden Felder. Das Original bleibt als Anlage gespeichert. Danach prüfen und ergänzen (Beschlüsse, Abstimmungen). Eine PDF wird als Original abgelegt; ihren Text bitte einfügen – oder besser die Word-Fassung hochladen.','club-manager'); ?></p>
        <button class="button button-primary"><?php _e('Hochladen und übernehmen','club-manager'); ?></button>
    </form>
    </div>

<?php elseif ( $tab === 'settings' && $is_admin ): ?>
    <form method="post" action="<?php echo esc_url( $post ); ?>" style="max-width:820px;background:#f9f9f9;border:1px solid #ddd;border-radius:8px;padding:12px 20px;margin-top:14px">
        <?php wp_nonce_field( 'tb_minutes_settings' ); ?><input type="hidden" name="action" value="tb_minutes_settings">
        <h3><?php _e('Mitgliederbereich','club-manager'); ?></h3>
        <p><label><input type="checkbox" name="minutes_portal_enabled" value="1" <?php checked( TB_Database::get_setting( 'minutes_portal_enabled', '0' ), '1' ); ?>> <strong><?php _e('Freigegebene Protokolle der Mitgliederversammlung im Mitgliederbereich zeigen','club-manager'); ?></strong></label><br>
            <span class="description" style="margin-left:22px"><?php echo TB_Portal::enabled() ? esc_html__('Es erscheint ein Reiter „Protokolle“. Gezeigt werden nur freigegebene MV-Protokolle mit dem Häkchen „für Mitglieder zeigen“; Vorstandsprotokolle nie.','club-manager') : esc_html__('Wirkt erst, wenn der Mitgliederbereich (Hauptschalter) eingeschaltet ist.','club-manager'); ?></span></p>
        <h3><?php _e('Beschlussfähigkeit','club-manager'); ?></h3>
        <p class="description"><?php _e('Optional: Ab wie vielen Anwesenden ist die Sitzung laut Satzung beschlussfähig? Bei „automatisch“ prüft das Protokoll das selbst. Leer = von Hand feststellen.','club-manager'); ?></p>
        <?php foreach ( [ 'mv' => __('Mitgliederversammlung','club-manager'), 'board' => __('Vorstandssitzung','club-manager') ] as $k => $l ): ?>
        <p><strong><?php echo esc_html( $l ); ?>:</strong> <?php _e('mindestens','club-manager'); ?> <input type="number" name="minutes_quorum_<?php echo $k; ?>" min="0" style="width:70px" value="<?php echo esc_attr( (string) TB_Database::get_setting( 'minutes_quorum_' . $k, '' ) ); ?>"> <?php _e('Anwesende','club-manager'); ?>,
            <?php _e('Hinweis','club-manager'); ?> <input type="text" name="minutes_quorum_note_<?php echo $k; ?>" class="regular-text" value="<?php echo esc_attr( TB_Minutes::quorum_rule( $k ) ); ?>" placeholder="<?php echo esc_attr( $k === 'mv' ? __('z. B. § 9 Satzung: jede ordnungsgemäß einberufene MV ist beschlussfähig','club-manager') : __('z. B. mindestens die Hälfte des Vorstands','club-manager') ); ?>"></p>
        <?php endforeach; ?>
        <?php submit_button( __('Speichern','club-manager') ); ?>
    </form>
<?php endif; ?>
<?php endif; ?>
</div>
