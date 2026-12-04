<?php if ( ! defined('ABSPATH') ) exit;
$is_admin = current_user_can('administrator');
$tabs = [ 'list' => __('Gegenstände','club-manager'), 'due' => __('Prüfungen fällig','club-manager'), 'loans' => __('Ausleihen','club-manager'), 'new' => __('➕ Gegenstand anlegen','club-manager') ] + ( TB_Modules::enabled( 'inventory_ai' ) ? [ 'invoice' => __('🧾 Aus Rechnung übernehmen','club-manager') ] : [] ) + ( $is_admin ? [ 'settings' => __('Einstellungen','club-manager') ] : [] );
$item_id = absint( $_GET['item'] ?? 0 );
$tab  = sanitize_key( $_GET['tab'] ?? 'list' ); if ( ! isset( $tabs[ $tab ] ) ) $tab = 'list';
$base = admin_url( 'admin.php?page=tennis-inventory' );
$post = admin_url( 'admin-post.php' );
$money = fn( $v ) => $v === null || $v === '' ? '—' : number_format_i18n( (float) $v, 2 ) . ' €';
$dt    = fn( $v ) => $v ? date_i18n( 'd.m.Y', strtotime( $v ) ) : '—';
$def_on = TB_Defects::active();
$state_html = function ( $it ) {
    [ $st, $txt ] = TB_Inventory::inspection_state( $it );
    if ( ! $it->next_inspection ) return '—';
    $col = $st === 'overdue' ? '#b32d2e' : ( $st === 'due' ? '#b45309' : '#1a7f37' );
    return '<span style="color:' . $col . '">' . esc_html( date_i18n( 'd.m.Y', strtotime( $it->next_inspection ) ) ) . '</span>' . ( $txt ? '<br><span style="font-size:12px;color:' . $col . '">' . esc_html( $txt ) . '</span>' : '' );
};

/** Formular für Anlegen und Bearbeiten. */
$item_form = function ( $it = null ) use ( $post ) {
    $v = fn( $k, $d = '' ) => $it ? (string) ( $it->$k ?? $d ) : $d;
    $staff = TB_Inventory::staff_users();
    ob_start(); ?>
    <form method="post" action="<?php echo esc_url( $post ); ?>" enctype="multipart/form-data" style="background:#f9f9f9;border:1px solid #ddd;border-radius:8px;padding:12px 20px;max-width:900px">
        <?php wp_nonce_field( 'tb_inv_save' ); ?><input type="hidden" name="action" value="tb_inv_save"><?php if ( $it ): ?><input type="hidden" name="id" value="<?php echo (int) $it->id; ?>"><?php endif; ?>
        <datalist id="tb-inv-cats"><?php foreach ( TB_Inventory::distinct( 'category' ) as $c ): ?><option value="<?php echo esc_attr( $c ); ?>"><?php endforeach; ?></datalist>
        <datalist id="tb-inv-locs"><?php foreach ( array_unique( array_merge( TB_Inventory::distinct( 'location' ), TB_Defects::locations() ) ) as $c ): ?><option value="<?php echo esc_attr( $c ); ?>"><?php endforeach; ?></datalist>
        <table class="form-table" role="presentation">
            <tr><th><?php _e('Bezeichnung','club-manager'); ?></th><td><input type="text" name="name" class="regular-text" required maxlength="150" value="<?php echo esc_attr( $v('name') ); ?>" placeholder="<?php esc_attr_e('z. B. Rasenmäher, Feuerlöscher Clubhaus, Ballmaschine','club-manager'); ?>">
                &nbsp; <?php _e('Inventarnr.','club-manager'); ?> <input type="text" name="inv_no" style="width:110px" maxlength="30" value="<?php echo esc_attr( $v('inv_no') ); ?>" placeholder="<?php esc_attr_e('automatisch','club-manager'); ?>"></td></tr>
            <tr><th><?php _e('Kategorie / Standort','club-manager'); ?></th><td><input type="text" name="category" list="tb-inv-cats" maxlength="80" value="<?php echo esc_attr( $v('category') ); ?>" placeholder="<?php esc_attr_e('z. B. Platzpflege','club-manager'); ?>"> &nbsp; <input type="text" name="location" list="tb-inv-locs" maxlength="150" value="<?php echo esc_attr( $v('location') ); ?>" placeholder="<?php esc_attr_e('z. B. Geräteschuppen','club-manager'); ?>"></td></tr>
            <tr><th><?php _e('Zuständig','club-manager'); ?></th><td><select name="responsible_user_id"><option value="0">— <?php _e('andere Person / niemand','club-manager'); ?> —</option><?php foreach ( $staff as $u ): ?><option value="<?php echo (int) $u->ID; ?>" <?php selected( (int) $v('responsible_user_id', 0 ), (int) $u->ID ); ?>><?php echo esc_html( $u->display_name ); ?></option><?php endforeach; ?></select>
                <input type="text" name="responsible_name" maxlength="120" value="<?php echo esc_attr( $v('responsible_name') ); ?>" placeholder="<?php esc_attr_e('oder Name eintragen','club-manager'); ?>"><br><span class="description"><?php _e('Ein Helfer/Administrator bekommt Prüf-Erinnerungen und neue Mängel zu diesem Gegenstand per E-Mail.','club-manager'); ?></span></td></tr>
            <tr><th><?php _e('Anzahl / Status','club-manager'); ?></th><td><input type="number" name="quantity" min="1" style="width:80px" value="<?php echo esc_attr( $v('quantity', '1') ); ?>"> &nbsp;
                <select name="status"><?php foreach ( TB_Inventory::STATUSES as $k => $l ): ?><option value="<?php echo esc_attr($k); ?>" <?php selected( $v('status','active'), $k ); ?>><?php echo esc_html($l); ?></option><?php endforeach; ?></select>
                <span class="tb-inv-ret"> &nbsp; <?php _e('am','club-manager'); ?> <input type="date" name="retired_at" value="<?php echo esc_attr( $v('retired_at') ); ?>"> <input type="text" name="retired_reason" maxlength="255" value="<?php echo esc_attr( $v('retired_reason') ); ?>" placeholder="<?php esc_attr_e('Grund (z. B. verkauft, entsorgt)','club-manager'); ?>"></span></td></tr>
            <tr><th><?php _e('Hersteller / Seriennr.','club-manager'); ?></th><td><input type="text" name="manufacturer" maxlength="120" value="<?php echo esc_attr( $v('manufacturer') ); ?>"> &nbsp; <input type="text" name="serial_no" maxlength="80" value="<?php echo esc_attr( $v('serial_no') ); ?>"></td></tr>
            <tr><th><?php _e('Anschaffung','club-manager'); ?></th><td><?php _e('am','club-manager'); ?> <input type="date" name="purchase_date" value="<?php echo esc_attr( $v('purchase_date') ); ?>"> &nbsp; <?php _e('Preis je Stück','club-manager'); ?> <input type="text" name="purchase_price" style="width:100px" value="<?php echo esc_attr( $it && $it->purchase_price !== null ? number_format( (float) $it->purchase_price, 2, ',', '' ) : '' ); ?>"> € &nbsp; <?php _e('bei','club-manager'); ?> <input type="text" name="supplier" maxlength="150" value="<?php echo esc_attr( $v('supplier') ); ?>"></td></tr>
            <tr><th><?php _e('Wert & Versicherung','club-manager'); ?></th><td><?php _e('Zeitwert je Stück','club-manager'); ?> <input type="text" name="current_value" style="width:100px" value="<?php echo esc_attr( $it && $it->current_value !== null ? number_format( (float) $it->current_value, 2, ',', '' ) : '' ); ?>"> € &nbsp; <?php _e('Garantie bis','club-manager'); ?> <input type="date" name="warranty_until" value="<?php echo esc_attr( $v('warranty_until') ); ?>"> &nbsp;
                <label><input type="checkbox" name="insured" value="1" <?php checked( $v('insured','0'), '1' ); ?>> <?php _e('versichert','club-manager'); ?></label><br><span class="description"><?php _e('Ohne Zeitwert zählt für die Summen der Anschaffungspreis.','club-manager'); ?></span></td></tr>
            <tr><th><?php _e('Prüfung / Wartung','club-manager'); ?></th><td><?php _e('alle','club-manager'); ?> <input type="number" name="inspection_interval_months" min="0" max="240" style="width:70px" value="<?php echo esc_attr( $v('inspection_interval_months') ); ?>"> <?php _e('Monate, nächster Termin','club-manager'); ?> <input type="date" name="next_inspection" value="<?php echo esc_attr( $v('next_inspection') ); ?>"><br>
                <input type="text" name="inspection_task" class="large-text" maxlength="255" value="<?php echo esc_attr( $v('inspection_task') ); ?>" placeholder="<?php esc_attr_e('Was ist zu tun? z. B. Prüfung durch Fachfirma, Ölwechsel, Messer schleifen','club-manager'); ?>"><br>
                <span class="description"><?php _e('Leer lassen, wenn keine regelmäßige Prüfung nötig ist. Nach „Prüfung erfassen“ wird der nächste Termin aus dem Intervall berechnet.','club-manager'); ?></span></td></tr>
            <tr><th><?php _e('Ausleihe','club-manager'); ?></th><td><label><input type="checkbox" name="lendable" value="1" <?php checked( $v('lendable','0'), '1' ); ?>> <?php _e('kann an Mitglieder ausgeliehen werden','club-manager'); ?></label></td></tr>
            <tr><th><?php _e('Notizen','club-manager'); ?></th><td><textarea name="notes" rows="2" class="large-text"><?php echo esc_textarea( $v('notes') ); ?></textarea></td></tr>
            <tr><th><?php _e('Foto','club-manager'); ?></th><td><input type="file" name="photo" accept="image/*"><?php if ( $it && $it->photo_id ): ?> <span class="description"><?php _e('ersetzt das vorhandene Foto','club-manager'); ?></span><?php endif; ?></td></tr>
        </table>
        <?php submit_button( $it ? __('Speichern','club-manager') : __('Gegenstand anlegen','club-manager'), 'primary', 'submit', false ); ?>
    </form>
    <script>(function(){const s=document.querySelector('select[name=status]'),r=document.querySelector('.tb-inv-ret');const f=()=>r.style.display=s.value==='retired'?'':'none';s.addEventListener('change',f);f();})();</script>
    <?php return ob_get_clean();
};
?>
<div class="wrap tb-admin">
<h1>📦 <?php _e('Inventar','club-manager'); ?></h1>

<?php if ( $item_id && ( $it = TB_Inventory::get_item( $item_id ) ) ):
    $events = TB_Inventory::events( $it->id ); $loans = TB_Inventory::loans( $it->id ); $avail = TB_Inventory::available( $it );
    $defects = $def_on ? TB_Defects::query( [ 'state' => 'all', 'item_id' => $it->id ], 50 ) : []; ?>
    <p><a href="<?php echo esc_url( $base ); ?>">← <?php _e('zur Liste','club-manager'); ?></a></p>
    <div style="display:flex;gap:18px;align-items:flex-start;flex-wrap:wrap">
        <?php if ( $it->photo_id ): ?><a href="<?php echo esc_url( TB_Media::url( $it->photo_id ) ); ?>" target="_blank"><img src="<?php echo esc_url( TB_Media::url( $it->photo_id ) ); ?>" style="width:180px;height:135px;object-fit:cover;border-radius:8px;border:1px solid #ddd" alt=""></a><?php endif; ?>
        <div><h2 style="margin:0"><?php echo esc_html( $it->name ); ?> <span class="description" style="font-size:14px"><?php echo esc_html( $it->inv_no ); ?></span></h2>
            <p style="margin:6px 0"><?php echo esc_html( TB_Inventory::STATUSES[ $it->status ] ); ?> · <?php echo esc_html( $it->location ?: '—' ); ?><?php if ( $r = TB_Inventory::responsible_label( $it ) ): ?> · <?php _e('zuständig:','club-manager'); ?> <?php echo esc_html( $r ); ?><?php endif; ?>
            · <?php printf( esc_html__('%d Stück','club-manager'), (int) $it->quantity ); ?><?php if ( $it->lendable ): ?>, <?php printf( esc_html__('%d verfügbar','club-manager'), $avail ); ?><?php endif; ?></p>
            <p style="margin:6px 0"><?php _e('Nächste Prüfung:','club-manager'); ?> <?php echo $state_html( $it ); ?><?php if ( $it->inspection_task ): ?> – <?php echo esc_html( $it->inspection_task ); ?><?php endif; ?></p>
            <?php if ( $def_on ): ?><p><a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=tennis-defects&tab=new&item=' . $it->id ) ); ?>">🛠 <?php _e('Mangel zu diesem Gegenstand erfassen','club-manager'); ?></a></p><?php endif; ?></div>
    </div>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(380px,1fr));gap:18px;max-width:1300px;margin-top:10px">
    <div>
        <h3><?php _e('Prüfung, Wartung oder Notiz erfassen','club-manager'); ?></h3>
        <form method="post" action="<?php echo esc_url( $post ); ?>" enctype="multipart/form-data" style="background:#f9f9f9;border:1px solid #ddd;border-radius:8px;padding:10px 16px">
            <?php wp_nonce_field( 'tb_inv_event_' . $it->id ); ?><input type="hidden" name="action" value="tb_inv_event"><input type="hidden" name="item_id" value="<?php echo (int) $it->id; ?>">
            <p style="display:flex;gap:8px;flex-wrap:wrap"><select name="type"><?php foreach ( TB_Inventory::EVENTS as $k => $l ): ?><option value="<?php echo esc_attr($k); ?>" <?php selected( $it->next_inspection ? 'inspection' : 'note', $k ); ?>><?php echo esc_html($l); ?></option><?php endforeach; ?></select>
                <input type="date" name="event_date" value="<?php echo esc_attr( current_time('Y-m-d') ); ?>" max="<?php echo esc_attr( current_time('Y-m-d') ); ?>">
                <select name="result"><option value="">— <?php _e('Ergebnis','club-manager'); ?> —</option><?php foreach ( TB_Inventory::RESULTS as $k => $l ): ?><option value="<?php echo esc_attr($k); ?>"><?php echo esc_html($l); ?></option><?php endforeach; ?></select>
                <input type="text" name="cost" style="width:90px" placeholder="<?php esc_attr_e('Kosten €','club-manager'); ?>"></p>
            <p><textarea name="note" rows="2" class="large-text" placeholder="<?php esc_attr_e('z. B. Prüfplakette erneuert, nächste Prüfung 2028','club-manager'); ?>"></textarea></p>
            <p><input type="file" name="photo" accept="image/*,.pdf,.docx"> <span class="description"><?php _e('Foto oder PDF, z. B. Prüfprotokoll oder Rechnung der Reparatur','club-manager'); ?></span></p>
            <?php if ( $it->inspection_interval_months ): ?><p class="description"><?php printf( esc_html__('Eine „Prüfung“ setzt den nächsten Termin auf Datum + %d Monate.','club-manager'), (int) $it->inspection_interval_months ); ?></p><?php endif; ?>
            <button class="button button-primary"><?php _e('Eintragen','club-manager'); ?></button>
        </form>

        <h3><?php _e('Verlauf','club-manager'); ?></h3>
        <?php
        // Verlauf je Gegenstand: Einträge, Ausleihen und Mängel zusammen, neueste zuerst
        $timeline = [];
        foreach ( $events as $e ) $timeline[] = [ $e->event_date . ' ' . substr( $e->created_at, 11 ), '🔧 ' . ( TB_Inventory::EVENTS[ $e->type ] ?? $e->type ) . ( $e->result ? ' – ' . TB_Inventory::RESULTS[ $e->result ] : '' ) . ( $e->cost !== null ? ' (' . $money( $e->cost ) . ')' : '' ), (string) $e->note, $e ];
        foreach ( $loans as $l ) $timeline[] = [ $l->lent_at . ' 00:00:01', '🤝 ' . sprintf( __('Ausgeliehen an %s','club-manager'), $l->borrower_name ) . ( $l->quantity > 1 ? ' (' . (int) $l->quantity . ' Stück)' : '' ), $l->returned_at ? sprintf( __('zurück am %s','club-manager'), $dt( $l->returned_at ) ) : ( $l->due_at ? sprintf( __('Rückgabe bis %s','club-manager'), $dt( $l->due_at ) ) : __('noch ausgeliehen','club-manager') ), null ];
        foreach ( $defects as $d ) $timeline[] = [ $d->created_at, '🛠 ' . sprintf( __('Mangel %1$s: %2$s','club-manager'), $d->ref, $d->title ), TB_Defects::STATUSES[ $d->status ] . ( $d->resolution ? ' – ' . $d->resolution : '' ), $d ];
        usort( $timeline, fn( $a, $b ) => strcmp( $b[0], $a[0] ) ); ?>
        <table class="widefat striped"><tbody>
        <?php if ( ! $timeline ): ?><tr><td><?php _e('Noch keine Einträge.','club-manager'); ?></td></tr><?php endif; ?>
        <?php foreach ( $timeline as $t ): $obj = $t[3]; ?>
            <tr><td style="width:90px"><?php echo esc_html( $dt( substr( $t[0], 0, 10 ) ) ); ?></td><td>
                <?php if ( $obj && isset( $obj->ref ) ): ?><a href="<?php echo esc_url( admin_url( 'admin.php?page=tennis-defects&view=' . $obj->id ) ); ?>"><?php echo esc_html( $t[1] ); ?></a><?php else: echo esc_html( $t[1] ); endif; ?>
                <?php if ( $t[2] !== '' ): ?><br><span class="description" style="white-space:pre-line"><?php echo esc_html( $t[2] ); ?></span><?php endif; ?>
                <?php if ( $obj && isset( $obj->event_date ) && $obj->photo_id ): ?><br><a href="<?php echo esc_url( TB_Media::url( $obj->photo_id ) ); ?>" target="_blank">📎 <?php _e('Foto/Beleg','club-manager'); ?></a><?php endif; ?>
                <?php if ( $obj && isset( $obj->event_date ) && $is_admin ): ?><form method="post" action="<?php echo esc_url( $post ); ?>" style="display:inline" onsubmit="return confirm('Eintrag löschen?')"><?php wp_nonce_field( 'tb_inv_event_delete_' . $obj->id ); ?><input type="hidden" name="action" value="tb_inv_event_delete"><input type="hidden" name="event_id" value="<?php echo (int) $obj->id; ?>"> <button class="button-link" style="color:#b32d2e;font-size:12px"><?php _e('löschen','club-manager'); ?></button></form><?php endif; ?>
            </td></tr>
        <?php endforeach; ?></tbody></table>
    </div>
    <div>
        <?php if ( $it->lendable ): $open = TB_Inventory::open_loans( $it->id ); ?>
        <h3><?php _e('Ausleihe','club-manager'); ?></h3>
        <?php foreach ( $open as $l ): $late = $l->due_at && $l->due_at < current_time('Y-m-d'); ?>
            <form method="post" action="<?php echo esc_url( $post ); ?>" style="background:#fff;border:1px solid <?php echo $late ? '#f1aeb5' : '#ddd'; ?>;border-radius:6px;padding:8px 12px;margin-bottom:6px">
                <?php wp_nonce_field( 'tb_inv_return_' . $l->id ); ?><input type="hidden" name="action" value="tb_inv_return"><input type="hidden" name="loan_id" value="<?php echo (int) $l->id; ?>">
                <strong><?php echo esc_html( $l->borrower_name ); ?></strong><?php echo $l->quantity > 1 ? ' (' . (int) $l->quantity . ')' : ''; ?> · <?php printf( esc_html__('seit %s','club-manager'), esc_html( $dt( $l->lent_at ) ) ); ?><?php if ( $l->due_at ): ?> · <span style="color:<?php echo $late ? '#b32d2e' : 'inherit'; ?>"><?php printf( esc_html__('bis %s','club-manager'), esc_html( $dt( $l->due_at ) ) ); ?></span><?php endif; ?>
                <?php if ( $l->note ): ?><br><span class="description"><?php echo esc_html( $l->note ); ?></span><?php endif; ?>
                <br><input type="date" name="returned_at" value="<?php echo esc_attr( current_time('Y-m-d') ); ?>"> <button class="button"><?php _e('Rückgabe eintragen','club-manager'); ?></button></form>
        <?php endforeach; ?>
        <?php if ( $it->status === 'active' && $avail > 0 ): ?>
        <form method="post" action="<?php echo esc_url( $post ); ?>" style="background:#f9f9f9;border:1px solid #ddd;border-radius:8px;padding:10px 16px">
            <?php wp_nonce_field( 'tb_inv_lend_' . $it->id ); ?><input type="hidden" name="action" value="tb_inv_lend"><input type="hidden" name="item_id" value="<?php echo (int) $it->id; ?>">
            <p><?php $tb_am = TB_Inventory::active_members(); if ( $tb_am ): ?><select name="member_id" style="max-width:100%"><option value="0">— <?php _e('Mitglied wählen','club-manager'); ?> —</option><?php foreach ( $tb_am as $m ): ?><option value="<?php echo (int) $m->id; ?>"><?php echo esc_html( $m->last_name . ', ' . $m->first_name . ( $m->member_number ? ' (' . $m->member_number . ')' : '' ) ); ?></option><?php endforeach; ?></select>
                <br><?php endif; ?><input type="text" name="borrower_name" placeholder="<?php echo esc_attr( $tb_am ? __('oder Name (kein Mitglied)','club-manager') : __('Name','club-manager') ); ?>"> <input type="email" name="borrower_email" placeholder="<?php esc_attr_e('E-Mail (optional)','club-manager'); ?>"></p>
            <p><?php _e('Anzahl','club-manager'); ?> <input type="number" name="quantity" min="1" max="<?php echo (int) $avail; ?>" value="1" style="width:70px"> &nbsp; <?php _e('ab','club-manager'); ?> <input type="date" name="lent_at" value="<?php echo esc_attr( current_time('Y-m-d') ); ?>"> <?php _e('bis','club-manager'); ?> <input type="date" name="due_at"></p>
            <p><input type="text" name="note" class="large-text" maxlength="255" placeholder="<?php esc_attr_e('Notiz, z. B. Pfand erhalten','club-manager'); ?>"></p>
            <button class="button button-primary"><?php _e('Ausleihen','club-manager'); ?></button></form>
        <?php elseif ( $it->status !== 'active' ): ?><p class="description"><?php _e('Nur Gegenstände „in Gebrauch“ können ausgeliehen werden.','club-manager'); ?></p>
        <?php else: ?><p class="description"><?php _e('Alle Stück sind ausgeliehen.','club-manager'); ?></p><?php endif; ?>
        <?php endif; ?>

        <h3><?php _e('Belege und Dokumente','club-manager'); ?></h3>
        <?php $docs = TB_Inventory::documents( $it->id ); ?>
        <?php if ( $docs ): ?><table class="widefat striped"><tbody>
            <?php foreach ( $docs as $d ): ?><tr><td style="width:150px"><?php echo esc_html( TB_Inventory::DOC_TYPES[ $d->label ] ?? __('Beleg','club-manager') ); ?></td>
                <td><a href="<?php echo esc_url( TB_Media::url( $d->id ) ); ?>" target="_blank"><?php echo ( strpos( (string) $d->mime, 'image/' ) === 0 ? '🖼 ' : '📄 ' ) . esc_html( $d->original_name ); ?></a><br><span class="description"><?php echo esc_html( size_format( (int) $d->size ) . ' · ' . date_i18n( 'd.m.Y', strtotime( $d->created_at ) ) ); ?></span></td>
                <td style="width:30px"><form method="post" action="<?php echo esc_url( $post ); ?>" onsubmit="return confirm('Beleg löschen?')"><?php wp_nonce_field( 'tb_inv_doc_delete_' . $d->id ); ?><input type="hidden" name="action" value="tb_inv_doc_delete"><input type="hidden" name="id" value="<?php echo (int) $it->id; ?>"><input type="hidden" name="media" value="<?php echo (int) $d->id; ?>"><button class="button-link" style="color:#b32d2e" title="<?php esc_attr_e('löschen','club-manager'); ?>">✕</button></form></td></tr><?php endforeach; ?>
        </tbody></table><?php else: ?><p class="description"><?php _e('Noch keine Belege – z. B. Rechnung für Versicherung und Garantie hinterlegen.','club-manager'); ?></p><?php endif; ?>
        <form method="post" action="<?php echo esc_url( $post ); ?>" enctype="multipart/form-data" style="margin:8px 0 16px;background:#f9f9f9;border:1px solid #ddd;border-radius:8px;padding:8px 12px">
            <?php wp_nonce_field( 'tb_inv_doc_' . $it->id ); ?><input type="hidden" name="action" value="tb_inv_doc"><input type="hidden" name="id" value="<?php echo (int) $it->id; ?>">
            <select name="doc_type"><?php foreach ( TB_Inventory::DOC_TYPES as $k => $l ): ?><option value="<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $l ); ?></option><?php endforeach; ?></select>
            <input type="file" name="docs[]" multiple accept=".pdf,.docx,.txt,image/*" required> <button class="button"><?php _e('Hochladen','club-manager'); ?></button>
            <br><span class="description"><?php _e('PDF, Word, Text oder Foto (z. B. abfotografierte Rechnung). Nur für Berechtigte abrufbar.','club-manager'); ?></span></form>

        <h3><?php _e('Stammdaten','club-manager'); ?></h3>
        <p class="description"><?php printf( esc_html__('Anschaffung %1$s für %2$s je Stück, Zeitwert %3$s, Garantie bis %4$s%5$s.','club-manager'), esc_html( $dt( $it->purchase_date ) ), esc_html( $money( $it->purchase_price ) ), esc_html( $money( $it->current_value ) ), esc_html( $dt( $it->warranty_until ) ), $it->insured ? ', ' . esc_html__('versichert','club-manager') : '' ); ?></p>
        <details><summary style="cursor:pointer"><?php _e('Bearbeiten','club-manager'); ?></summary><?php echo $item_form( $it ); ?></details>
        <?php if ( $is_admin ): ?>
        <form method="post" action="<?php echo esc_url( $post ); ?>" style="margin-top:12px" onsubmit="return confirm('Gegenstand mit Verlauf, Ausleihen und Fotos endgültig löschen? Zum Aufbewahren besser „Ausgemustert“ wählen.')"><?php wp_nonce_field( 'tb_inv_delete_' . $it->id ); ?><input type="hidden" name="action" value="tb_inv_delete"><input type="hidden" name="id" value="<?php echo (int) $it->id; ?>"><button class="button-link" style="color:#b32d2e"><?php _e('Gegenstand endgültig löschen','club-manager'); ?></button></form>
        <?php endif; ?>
    </div>
    </div>

<?php else: ?>
<h2 class="nav-tab-wrapper"><?php foreach ( $tabs as $k => $l ): ?><a href="<?php echo esc_url( $base . '&tab=' . $k ); ?>" class="nav-tab <?php echo $tab === $k ? 'nav-tab-active' : ''; ?>"><?php echo esc_html( $l ); ?></a><?php endforeach; ?></h2>

<?php if ( $tab === 'list' || $tab === 'due' ):
    $f = [ 'status' => sanitize_key( $_GET['status'] ?? 'current' ), 'category' => sanitize_text_field( wp_unslash( $_GET['category'] ?? '' ) ), 'location' => sanitize_text_field( wp_unslash( $_GET['location'] ?? '' ) ), 'q' => sanitize_text_field( wp_unslash( $_GET['q'] ?? '' ) ) ];
    if ( $tab === 'due' ) $f = [ 'status' => 'all', 'due' => 1 ];
    $rows = TB_Inventory::get_items( $f ); [ $n, $q, $pp, $cv ] = TB_Inventory::totals();
    global $wpdb; $doc_counts = [];
    foreach ( $wpdb->get_results( "SELECT owner_id, COUNT(*) c FROM {$wpdb->prefix}tb_media WHERE owner_type = 'inventory_doc' GROUP BY owner_id" ) as $dc ) $doc_counts[ (int) $dc->owner_id ] = (int) $dc->c;
    $open_def = [];
    if ( $def_on ) { global $wpdb; foreach ( $wpdb->get_results( "SELECT item_id, COUNT(*) c FROM {$wpdb->prefix}tb_defects WHERE item_id IS NOT NULL AND status IN ('new','in_progress','waiting') GROUP BY item_id" ) as $r ) $open_def[ (int) $r->item_id ] = (int) $r->c; } ?>
    <?php if ( $tab === 'list' ): ?>
    <p class="description"><?php printf( esc_html__('%1$d Positionen (%2$d Stück) in Gebrauch oder defekt · Anschaffungswert %3$s · Zeitwert %4$s','club-manager'), $n, $q, esc_html( $money( $pp ) ), esc_html( $money( $cv ) ) ); ?>
        &nbsp; <a class="button button-small" href="<?php echo esc_url( wp_nonce_url( $post . '?action=tb_inv_csv', 'tb_inv_csv' ) ); ?>">⬇ <?php _e('CSV für Versicherung/Excel','club-manager'); ?></a>
        <a class="button button-small" href="<?php echo esc_url( wp_nonce_url( $post . '?action=tb_inv_csv&all=1', 'tb_inv_csv' ) ); ?>"><?php _e('inkl. Ausgemusterte','club-manager'); ?></a></p>
    <form method="get" style="margin:10px 0;display:flex;gap:8px;flex-wrap:wrap"><input type="hidden" name="page" value="tennis-inventory">
        <input type="search" name="q" value="<?php echo esc_attr( $f['q'] ); ?>" placeholder="<?php esc_attr_e('Suchen …','club-manager'); ?>">
        <select name="category"><option value=""><?php _e('alle Kategorien','club-manager'); ?></option><?php foreach ( TB_Inventory::distinct( 'category' ) as $c ): ?><option <?php selected( $f['category'], $c ); ?>><?php echo esc_html( $c ); ?></option><?php endforeach; ?></select>
        <select name="location"><option value=""><?php _e('alle Standorte','club-manager'); ?></option><?php foreach ( TB_Inventory::distinct( 'location' ) as $c ): ?><option <?php selected( $f['location'], $c ); ?>><?php echo esc_html( $c ); ?></option><?php endforeach; ?></select>
        <select name="status"><option value="current" <?php selected( $f['status'], 'current' ); ?>><?php _e('in Gebrauch + defekt','club-manager'); ?></option><?php foreach ( TB_Inventory::STATUSES as $k => $l ): ?><option value="<?php echo esc_attr($k); ?>" <?php selected( $f['status'], $k ); ?>><?php echo esc_html($l); ?></option><?php endforeach; ?><option value="all" <?php selected( $f['status'], 'all' ); ?>><?php _e('alle','club-manager'); ?></option></select>
        <button class="button"><?php _e('Filtern','club-manager'); ?></button></form>
    <?php else: ?><p class="description"><?php printf( esc_html__('Gegenstände mit Prüf- oder Wartungstermin in den nächsten %d Tagen oder überfällig.','club-manager'), TB_Inventory::reminder_days() ); ?></p><?php endif; ?>
    <table class="widefat striped tb-responsive-table"><thead><tr><th><?php _e('Nr.','club-manager'); ?></th><th><?php _e('Bezeichnung','club-manager'); ?></th><th><?php _e('Kategorie','club-manager'); ?></th><th><?php _e('Standort','club-manager'); ?></th><th><?php _e('Anzahl','club-manager'); ?></th><th><?php _e('Nächste Prüfung','club-manager'); ?></th><th><?php _e('Wert','club-manager'); ?></th></tr></thead><tbody>
    <?php if ( ! $rows ): ?><tr><td colspan="7"><?php echo $tab === 'due' ? esc_html__('Nichts fällig. 👍','club-manager') : esc_html__('Keine Gegenstände gefunden.','club-manager'); ?></td></tr><?php endif; ?>
    <?php foreach ( $rows as $r ): $unit = $r->current_value !== null ? $r->current_value : $r->purchase_price; ?>
        <tr><td><?php echo esc_html( $r->inv_no ); ?></td>
            <td><a href="<?php echo esc_url( $base . '&item=' . $r->id ); ?>"><strong><?php echo esc_html( $r->name ); ?></strong></a>
                <?php if ( $r->status !== 'active' ): ?> <span style="color:<?php echo $r->status === 'defect' ? '#b32d2e' : '#666'; ?>;font-size:12px">(<?php echo esc_html( TB_Inventory::STATUSES[ $r->status ] ); ?>)</span><?php endif; ?>
                <?php if ( ! empty( $open_def[ (int) $r->id ] ) ): ?> <a href="<?php echo esc_url( $base . '&item=' . $r->id ); ?>" style="color:#b45309;font-size:12px">🛠 <?php echo (int) $open_def[ (int) $r->id ]; ?></a><?php endif; ?>
                <?php if ( $r->lendable ): ?> <span title="<?php esc_attr_e('ausleihbar','club-manager'); ?>">🤝</span><?php endif; ?>
                <?php if ( ! empty( $doc_counts[ (int) $r->id ] ) ): ?> <span title="<?php esc_attr_e('Belege vorhanden','club-manager'); ?>">📄</span><?php endif; ?></td>
            <td><?php echo esc_html( $r->category ); ?></td><td><?php echo esc_html( $r->location ); ?></td>
            <td><?php echo (int) $r->quantity; ?><?php if ( $r->lendable && ( $av = TB_Inventory::available( $r ) ) < (int) $r->quantity ): ?> <span class="description">(<?php printf( esc_html__('%d frei','club-manager'), $av ); ?>)</span><?php endif; ?></td>
            <td><?php echo $state_html( $r ); ?></td><td><?php echo esc_html( $unit === null ? '—' : $money( $unit * $r->quantity ) ); ?></td></tr>
    <?php endforeach; ?></tbody></table>

<?php elseif ( $tab === 'loans' ): $open = TB_Inventory::open_loans(); ?>
    <p class="description"><?php _e('Alle derzeit ausgeliehenen Gegenstände. Neue Ausleihen trägst du beim jeweiligen Gegenstand ein (er muss als „ausleihbar“ gekennzeichnet sein).','club-manager'); ?></p>
    <table class="widefat striped tb-responsive-table"><thead><tr><th><?php _e('Gegenstand','club-manager'); ?></th><th><?php _e('An','club-manager'); ?></th><th><?php _e('Anzahl','club-manager'); ?></th><th><?php _e('Seit','club-manager'); ?></th><th><?php _e('Bis','club-manager'); ?></th><th></th></tr></thead><tbody>
    <?php if ( ! $open ): ?><tr><td colspan="6"><?php _e('Nichts ausgeliehen.','club-manager'); ?></td></tr><?php endif; ?>
    <?php foreach ( $open as $l ): $late = $l->due_at && $l->due_at < current_time('Y-m-d'); ?>
        <tr><td><a href="<?php echo esc_url( $base . '&item=' . $l->item_id ); ?>"><?php echo esc_html( $l->inv_no . ' ' . $l->item_name ); ?></a></td><td><?php echo esc_html( $l->borrower_name ); ?><?php if ( $l->borrower_email ): ?><br><a href="mailto:<?php echo esc_attr( $l->borrower_email ); ?>" class="description"><?php echo esc_html( $l->borrower_email ); ?></a><?php endif; ?></td>
            <td><?php echo (int) $l->quantity; ?></td><td><?php echo esc_html( $dt( $l->lent_at ) ); ?></td><td style="color:<?php echo $late ? '#b32d2e' : 'inherit'; ?>"><?php echo esc_html( $dt( $l->due_at ) ); ?><?php echo $late ? ' ⚠' : ''; ?><?php if ( $l->reminded_at ): ?><br><span class="description"><?php printf( esc_html__('erinnert am %s','club-manager'), esc_html( $dt( $l->reminded_at ) ) ); ?></span><?php endif; ?></td>
            <td><form method="post" action="<?php echo esc_url( $post ); ?>"><?php wp_nonce_field( 'tb_inv_return_' . $l->id ); ?><input type="hidden" name="action" value="tb_inv_return"><input type="hidden" name="loan_id" value="<?php echo (int) $l->id; ?>"><input type="hidden" name="back" value="loans"><button class="button button-small"><?php _e('zurückgegeben','club-manager'); ?></button></form></td></tr>
    <?php endforeach; ?></tbody></table>

<?php elseif ( $tab === 'new' ): ?>
    <div style="margin-top:14px"><?php echo $item_form( null ); ?></div>

<?php elseif ( $tab === 'invoice' ):
    $inv = absint( $_GET['inv'] ?? 0 ); $pend = $inv ? TB_Invoice_Reader::pending( $inv ) : null; ?>
    <?php if ( ! TB_Meter_Reader::ai_ready() ): ?><div class="notice notice-warning inline" style="margin-top:14px"><p><?php _e('Für die Rechnungsauslesung muss ein KI-Zugang eingerichtet sein: Zählerstände → Einstellungen & Fotos → automatische Auslesung (Anbieter und Schlüssel, z. B. das kostenlose Google Gemini).','club-manager'); ?></p></div><?php endif; ?>
    <?php if ( ! $pend ): ?>
    <form method="post" action="<?php echo esc_url( $post ); ?>" enctype="multipart/form-data" style="max-width:820px;background:#f9f9f9;border:1px solid #ddd;border-radius:8px;padding:12px 20px;margin-top:14px">
        <?php wp_nonce_field( 'tb_inv_invoice_read' ); ?><input type="hidden" name="action" value="tb_inv_invoice_read">
        <h3 style="margin-top:4px">🧾 <?php _e('Rechnung hochladen','club-manager'); ?></h3>
        <p><input type="file" name="invoice" accept=".pdf,image/*" required> <button class="button button-primary" onclick="this.textContent='<?php echo esc_js( __('Wird ausgelesen …','club-manager') ); ?>'"><?php _e('Auslesen','club-manager'); ?></button></p>
        <p class="description"><?php printf( esc_html__('PDF oder Foto der Rechnung. Die KI (%s) schlägt die Positionen als Gegenstände vor; danach kannst du alles prüfen und ändern, bevor etwas angelegt wird. Die Rechnung wird dazu an den KI-Dienst übermittelt.','club-manager'), esc_html( TB_Meter_Reader::provider_label() ) ); ?></p>
    </form>
    <?php else: $cats = TB_Inventory::distinct( 'category' ); $locs = array_unique( array_merge( TB_Inventory::distinct( 'location' ), TB_Defects::locations() ) ); $f = TB_Media::get( $inv ); ?>
    <form method="post" action="<?php echo esc_url( $post ); ?>" style="margin-top:14px;max-width:1300px">
        <?php wp_nonce_field( 'tb_inv_invoice_save_' . $inv ); ?><input type="hidden" name="action" value="tb_inv_invoice_save"><input type="hidden" name="inv" value="<?php echo (int) $inv; ?>">
        <datalist id="tb-inv-cats"><?php foreach ( $cats as $c ): ?><option value="<?php echo esc_attr( $c ); ?>"><?php endforeach; ?></datalist>
        <datalist id="tb-inv-locs"><?php foreach ( $locs as $c ): ?><option value="<?php echo esc_attr( $c ); ?>"><?php endforeach; ?></datalist>
        <div style="background:#f9f9f9;border:1px solid #ddd;border-radius:8px;padding:10px 16px;display:flex;gap:14px;flex-wrap:wrap;align-items:flex-end">
            <label><?php _e('Lieferant','club-manager'); ?><br><input type="text" name="head[supplier]" value="<?php echo esc_attr( $pend['supplier'] ); ?>" style="width:240px"></label>
            <label><?php _e('Rechnungsnummer','club-manager'); ?><br><input type="text" name="head[invoice_no]" value="<?php echo esc_attr( $pend['invoice_no'] ); ?>" style="width:150px"></label>
            <label><?php _e('Rechnungsdatum (= Anschaffung)','club-manager'); ?><br><input type="date" name="head[date]" value="<?php echo esc_attr( $pend['date'] ); ?>"></label>
            <?php if ( $f ): ?><a href="<?php echo esc_url( TB_Media::url( $f->id ) ); ?>" target="_blank">📄 <?php printf( esc_html__('Rechnung ansehen (%s)','club-manager'), esc_html( $f->original_name ) ); ?></a><?php endif; ?>
        </div>
        <p class="description"><?php _e('Bitte prüfen: Was soll ins Inventar? Langlebige Gegenstände sind vorausgewählt, Verbrauchsmaterial, Dienstleistungen, Versand und Rabatte nicht. Alle Felder lassen sich ändern. Preise sind Bruttopreise je Stück.','club-manager'); ?>
            <?php _e('Für alle gleich setzen:','club-manager'); ?> <input type="text" id="tb-ii-allcat" list="tb-inv-cats" placeholder="<?php esc_attr_e('Kategorie','club-manager'); ?>" style="width:140px"> <input type="text" id="tb-ii-allloc" list="tb-inv-locs" placeholder="<?php esc_attr_e('Standort','club-manager'); ?>" style="width:140px"> <button type="button" class="button" id="tb-ii-apply"><?php _e('übernehmen','club-manager'); ?></button></p>
        <table class="widefat striped"><thead><tr><th style="width:30px">✓</th><th><?php _e('Bezeichnung','club-manager'); ?></th><th style="width:140px"><?php _e('Hersteller','club-manager'); ?></th><th style="width:70px"><?php _e('Anzahl','club-manager'); ?></th><th style="width:100px"><?php _e('Preis je Stück','club-manager'); ?></th><th style="width:140px"><?php _e('Kategorie','club-manager'); ?></th><th style="width:140px"><?php _e('Standort','club-manager'); ?></th><th style="width:70px"><?php _e('Leihbar','club-manager'); ?></th><th style="width:110px"><?php _e('Art laut KI','club-manager'); ?></th></tr></thead><tbody>
        <?php foreach ( array_merge( $pend['items'], [ [ 'name' => '', 'manufacturer' => '', 'quantity' => 1, 'price' => null, 'kind' => 'add' ] ] ) as $k => $it ): $pre = $it['kind'] === 'item'; ?>
            <tr><td><input type="checkbox" name="rows[<?php echo $k; ?>][take]" value="1" <?php checked( $pre ); ?>></td>
                <td><input type="text" name="rows[<?php echo $k; ?>][name]" value="<?php echo esc_attr( $it['name'] ); ?>" style="width:100%" <?php echo $it['kind'] === 'add' ? 'placeholder="' . esc_attr__( 'weitere Position (optional)', 'club-manager' ) . '"' : ''; ?>></td>
                <td><input type="text" name="rows[<?php echo $k; ?>][manufacturer]" value="<?php echo esc_attr( $it['manufacturer'] ); ?>" style="width:100%"></td>
                <td><input type="number" min="1" name="rows[<?php echo $k; ?>][quantity]" value="<?php echo (int) $it['quantity']; ?>" style="width:100%"></td>
                <td><input type="text" inputmode="decimal" name="rows[<?php echo $k; ?>][price]" value="<?php echo $it['price'] === null ? '' : esc_attr( number_format( (float) $it['price'], 2, ',', '' ) ); ?>" style="width:100%"></td>
                <td><input type="text" class="tb-ii-cat" list="tb-inv-cats" name="rows[<?php echo $k; ?>][category]" style="width:100%"></td>
                <td><input type="text" class="tb-ii-loc" list="tb-inv-locs" name="rows[<?php echo $k; ?>][location]" style="width:100%"></td>
                <td style="text-align:center"><input type="checkbox" name="rows[<?php echo $k; ?>][lendable]" value="1"></td>
                <td class="description"><?php echo $it['kind'] === 'add' ? '' : esc_html( TB_Invoice_Reader::KINDS[ $it['kind'] ] ); ?></td></tr>
        <?php endforeach; ?></tbody></table>
        <p style="display:flex;gap:8px"><?php submit_button( __('Ausgewählte ins Inventar übernehmen','club-manager'), 'primary', 'submit', false ); ?>
            <button class="button" name="action" value="tb_inv_invoice_discard" formnovalidate onclick="return confirm('Rechnung verwerfen? Es wird nichts angelegt.')"><?php _e('Verwerfen','club-manager'); ?></button></p>
    </form>
    <script>document.getElementById('tb-ii-apply').addEventListener('click',function(){var c=document.getElementById('tb-ii-allcat').value,l=document.getElementById('tb-ii-allloc').value;document.querySelectorAll('.tb-ii-cat').forEach(function(x){if(c)x.value=c;});document.querySelectorAll('.tb-ii-loc').forEach(function(x){if(l)x.value=l;});});</script>
    <?php endif; ?>

<?php elseif ( $tab === 'settings' && $is_admin ): ?>
    <form method="post" action="<?php echo esc_url( $post ); ?>" style="max-width:820px;background:#f9f9f9;border:1px solid #ddd;border-radius:8px;padding:12px 20px;margin-top:14px">
        <?php wp_nonce_field( 'tb_inv_settings' ); ?><input type="hidden" name="action" value="tb_inv_settings">
        <h3><?php _e('Erinnerungen','club-manager'); ?></h3>
        <p class="description"><?php _e('Beide Erinnerungen sind ausgeschaltet, bis du sie hier einschaltest. Sie laufen einmal täglich.','club-manager'); ?></p>
        <p><label><input type="checkbox" name="inventory_reminder_enabled" value="1" <?php checked( TB_Inventory::reminder_enabled() ); ?>> <strong><?php _e('Prüf- und Wartungstermine per E-Mail ankündigen','club-manager'); ?></strong></label><br>
            <span style="margin-left:22px"><input type="number" name="inventory_reminder_days" min="1" max="90" style="width:60px" value="<?php echo (int) TB_Inventory::reminder_days(); ?>"> <?php _e('Tage vorher (je Termin einmal; überfällige werden mitgemeldet)','club-manager'); ?></span><br>
            <span style="margin-left:22px"><?php _e('an','club-manager'); ?> <input type="text" name="inventory_reminder_emails" class="regular-text" value="<?php echo esc_attr( implode( ', ', TB_Inventory::reminder_emails() ) ); ?>" placeholder="platzwart@…"> <span class="description"><?php _e('und an den Zuständigen des jeweiligen Gegenstands','club-manager'); ?></span></span></p>
        <p><label><input type="checkbox" name="inventory_loan_reminder_enabled" value="1" <?php checked( TB_Inventory::loan_reminder_enabled() ); ?>> <strong><?php _e('Ausleihende einmal erinnern, wenn das Rückgabedatum überschritten ist','club-manager'); ?></strong></label><br>
            <span class="description" style="margin-left:22px"><?php _e('Nur wenn eine E-Mail-Adresse bekannt ist (bei Mitgliedern automatisch).','club-manager'); ?></span></p>
        <p><label><input type="checkbox" name="run_now" value="1"> <?php _e('Nach dem Speichern die Prüf-Erinnerung sofort einmal ausführen','club-manager'); ?></label></p>
        <?php submit_button( __('Speichern','club-manager') ); ?>
    </form>
<?php endif; ?>
<?php endif; ?>
</div>
