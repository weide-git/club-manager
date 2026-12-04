<?php if ( ! defined('ABSPATH') ) exit;
if ( ! TB_Bank::can_view() ) wp_die( __('Keine Berechtigung.', 'club-manager') );
$id = absint( $_GET['id'] ?? 0 ); $a = $id ? TB_Bank::audit( $id ) : null;
$form = function ( $op, $fields = [] ) { echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline">'; wp_nonce_field( 'tb_audit' ); echo '<input type="hidden" name="action" value="tb_audit"><input type="hidden" name="op" value="' . esc_attr( $op ) . '">'; foreach ( $fields as $k => $v ) echo '<input type="hidden" name="' . esc_attr( $k ) . '" value="' . esc_attr( $v ) . '">'; };
?>
<div class="wrap tb-admin">
<h1>🧾 <?php _e('Kassenprüfung', 'club-manager'); ?></h1>
<?php if ( ! empty( $_GET['ok'] ) ): ?><div class="notice notice-success is-dismissible"><p><?php _e('Gespeichert.', 'club-manager'); ?></p></div><?php endif; ?>
<?php if ( ! empty( $_GET['err'] ) ): ?><div class="notice notice-error"><p><?php echo esc_html( wp_unslash( rawurldecode( $_GET['err'] ) ) ); ?></p></div><?php endif; ?>

<?php if ( ! $a ): $list = TB_Bank::audits(); ?>
<p class="description" style="max-width:900px"><?php _e('Die Kassenprüfer prüfen einmal im Jahr stichprobenartig die Kasse. Hier entsteht das Prüfformular: Jahresübersicht aus dem Kassenbuch, Stichprobe aus den Buchungen (mit Beleg-Hinweis), Prüfpunkte, Feststellungen und Ergebnis – zum Ausdrucken und Unterschreiben.', 'club-manager'); ?></p>
<?php $form( 'create' ); ?><p><label><?php _e('Prüfung für das Jahr','club-manager'); ?> <input type="number" name="year" value="<?php echo (int) current_time( 'Y' ) - 1; ?>" min="2000" max="2100" style="width:90px"></label> <button class="button button-primary"><?php _e('Neue Kassenprüfung anlegen','club-manager'); ?></button></p></form>
<?php if ( $list ): ?><table class="widefat striped" style="max-width:700px"><thead><tr><th><?php _e('Jahr','club-manager'); ?></th><th><?php _e('Status','club-manager'); ?></th><th><?php _e('Ergebnis','club-manager'); ?></th><th><?php _e('Prüfer','club-manager'); ?></th><th></th></tr></thead><tbody>
<?php foreach ( $list as $r ): ?><tr><td><strong><?php echo (int) $r->year; ?></strong></td><td><?php echo $r->status === 'final' ? '✅ abgeschlossen' : '✏️ Entwurf'; ?></td><td><?php echo esc_html( [ 'ok' => 'ohne Beanstandung', 'objections' => 'mit Beanstandungen', '' => '—' ][ $r->result ] ); ?></td><td><?php echo esc_html( $r->auditors ?: '—' ); ?></td>
    <td><a class="button button-small" href="<?php echo esc_url( admin_url( 'admin.php?page=tennis-cash-audit&id=' . (int) $r->id ) ); ?>"><?php _e('Öffnen','club-manager'); ?></a></td></tr><?php endforeach; ?></tbody></table><?php endif; ?>
<?php else:
    $d = TB_Bank::audit_data( $a ); $sum = TB_Bank::year_summary( (int) $a->year ); $final = $a->status === 'final'; $dis = $final ? 'disabled' : '';
    $by_id = []; foreach ( $sum['rows'] as $r ) $by_id[ (int) $r->id ] = $r;
    $counts = TB_Bank::receipt_counts( array_keys( $by_id ) );
?>
<p><a href="<?php echo esc_url( admin_url( 'admin.php?page=tennis-cash-audit' ) ); ?>">← <?php _e('Alle Prüfungen','club-manager'); ?></a>
 · <a class="button button-small" target="_blank" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=tb_audit_print&id=' . $a->id ), 'tb_audit_print_' . $a->id ) ); ?>">🖨 <?php _e('Druckansicht / PDF','club-manager'); ?></a></p>
<h2><?php echo esc_html( sprintf( 'Kassenprüfung %d', $a->year ) ); ?> <?php echo $final ? '<span style="font-size:13px;color:#1a7f37">✅ abgeschlossen</span>' : ''; ?></h2>
<?php if ( $sum['unassigned'] ): ?><div class="notice notice-warning inline"><p><?php echo esc_html( sprintf( '%d Bewegung(en) des Jahres sind noch nicht zugeordnet – bitte vor der Prüfung im Kassenbuch zuordnen.', $sum['unassigned'] ) ); ?></p></div><?php endif; ?>

<h3>1. <?php _e('Jahresübersicht (aus dem Kassenbuch)','club-manager'); ?></h3>
<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
<?php wp_nonce_field( 'tb_audit' ); ?><input type="hidden" name="action" value="tb_audit"><input type="hidden" name="id" value="<?php echo (int) $a->id; ?>">
<table class="widefat striped" style="max-width:980px"><thead><tr><th><?php _e('Konto','club-manager'); ?></th><th style="text-align:right">Anfang 01.01.</th><th style="text-align:right">Einnahmen</th><th style="text-align:right">Ausgaben</th><th style="text-align:right">Soll-Bestand 31.12.</th><th style="text-align:right"><?php _e('Ist-Bestand (Kontoauszug / gezählt)','club-manager'); ?></th><th style="text-align:right"><?php _e('Differenz','club-manager'); ?></th></tr></thead><tbody>
<?php $cnt_ist = TB_Bank::audit_counted( $a ); foreach ( $sum['accounts'] as $k => $ac ): if ( ! $ac['n'] && ! $ac['open'] && ! isset( TB_Bank::accounts()[ $k ] ) ) continue; $col = 'counted[' . (int) $k . ']'; $ist = $cnt_ist[ $k ] ?? null; ?>
<tr><td><?php echo esc_html( TB_Bank::account_name( $k ) ); ?></td><td style="text-align:right"><?php echo esc_html( TB_Bank::money( $ac['open'] ) ); ?></td><td style="text-align:right"><?php echo esc_html( TB_Bank::money( $ac['in'] ) ); ?></td><td style="text-align:right"><?php echo esc_html( TB_Bank::money( abs( $ac['out'] ) ) ); ?></td><td style="text-align:right"><strong><?php echo esc_html( TB_Bank::money( $ac['end'] ) ); ?></strong></td>
    <td style="text-align:right"><input type="text" name="<?php echo esc_attr( $col ); ?>" value="<?php echo $ist === null ? '' : esc_attr( number_format( (float) $ist, 2, ',', '' ) ); ?>" inputmode="decimal" style="width:100px;text-align:right" <?php echo $dis; ?>></td>
    <td style="text-align:right"><?php if ( $ist !== null ) { $df = round( (float) $ist - $ac['end'], 2 ); echo '<strong style="color:' . ( $df == 0 ? '#1a7f37' : '#b32d2e' ) . '">' . esc_html( TB_Bank::money( $df ) ) . '</strong>'; } else echo '—'; ?></td></tr>
<?php endforeach; ?></tbody></table>
<p class="description"><?php printf( 'Einnahmen %s · Ausgaben %s · Ergebnis %s (ohne Umbuchungen). Details: Kassenbuch %d.', esc_html( TB_Bank::money( $sum['total_in'] ) ), esc_html( TB_Bank::money( $sum['total_out'] ) ), '<strong>' . esc_html( TB_Bank::money( $sum['total_in'] - $sum['total_out'] ) ) . '</strong>', (int) $a->year ); ?></p>

<?php if ( ! empty( $sum['spheres'] ) && count( $sum['spheres'] ) > 1 ) echo TB_Bank::spheres_html( $sum ); ?>
<h3>2. <?php _e('Stichprobe','club-manager'); ?></h3>
<?php if ( ! $final ): ?>
<p><label><?php _e('Anzahl zufällig','club-manager'); ?> <input type="number" name="n" value="10" min="1" max="100" style="width:70px"></label>
   <label style="margin-left:10px"><?php _e('zusätzlich alle Buchungen ab (€)','club-manager'); ?> <input type="text" name="min_amount" placeholder="z. B. 250" style="width:80px"></label>
   <button class="button" name="op" value="draw"><?php echo $d['items'] ? esc_html__( 'Weitere ziehen (Eingaben werden gespeichert)', 'club-manager' ) : esc_html__( 'Stichprobe ziehen', 'club-manager' ); ?></button>
   <span class="description"><?php _e('Bereits gezogene bleiben erhalten.','club-manager'); ?></span></p>
<?php endif; ?>
<?php if ( $d['items'] ): ?>
<table class="widefat striped" style="max-width:1200px"><thead><tr><th>Nr.</th><th>Datum</th><th><?php _e('Gegenpartei / Zweck','club-manager'); ?></th><th style="text-align:right">Betrag</th><th><?php _e('Beleg','club-manager'); ?></th><th><?php _e('Ergebnis','club-manager'); ?></th><th><?php _e('Bemerkung','club-manager'); ?></th><th></th></tr></thead><tbody>
<?php foreach ( $d['items'] as $it ): $r = $by_id[ (int) $it['id'] ] ?? null; if ( ! $r ) continue; $n = $counts[ (int) $r->id ] ?? 0; ?>
<tr><td><?php echo (int) $r->id; ?></td><td style="white-space:nowrap"><?php echo esc_html( date_i18n( 'd.m.Y', strtotime( $r->tx_date ) ) ); ?></td>
    <td><strong><?php echo esc_html( $r->counterparty ?: '—' ); ?></strong><br><span style="font-size:12px;color:#555"><?php echo esc_html( mb_substr( (string) $r->purpose, 0, 100 ) ); ?></span></td>
    <td style="text-align:right;white-space:nowrap"><?php echo esc_html( TB_Bank::money( $r->amount ) ); ?></td>
    <td><?php echo $n ? '📎 ' . (int) $n : '<span style="color:#b32d2e">fehlt</span>'; ?></td>
    <td><select name="s_ok[<?php echo (int) $r->id; ?>]" <?php echo $dis; ?>><option value="">—</option><option value="ok" <?php selected( $it['ok'], 'ok' ); ?>>✔ in Ordnung</option><option value="no" <?php selected( $it['ok'], 'no' ); ?>>✘ beanstandet</option></select></td>
    <td><input type="text" name="s_note[<?php echo (int) $r->id; ?>]" value="<?php echo esc_attr( $it['note'] ); ?>" style="width:200px" <?php echo $dis; ?>></td>
    <td style="white-space:nowrap"><a href="<?php echo esc_url( admin_url( 'admin.php?page=tennis-bank&tab=tx&id=' . (int) $r->id ) ); ?>" target="_blank"><?php _e('Beleg ansehen','club-manager'); ?></a><?php if ( ! $final ): ?> <label title="aus der Stichprobe entfernen"><input type="checkbox" name="s_remove[]" value="<?php echo (int) $r->id; ?>"> ✕</label><?php endif; ?></td></tr>
<?php endforeach; ?></tbody></table>
<?php else: ?><p class="description"><?php _e('Noch keine Stichprobe gezogen.','club-manager'); ?></p><?php endif; ?>

<h3>3. <?php _e('Prüfpunkte','club-manager'); ?></h3>
<table class="widefat striped" style="max-width:900px"><tbody>
<?php foreach ( TB_Bank::CHECKS as $k => $label ): $v = $d['checks'][ $k ] ?? ''; ?>
<tr><td><?php echo esc_html( $label ); ?></td><td style="width:210px"><select name="check[<?php echo esc_attr( $k ); ?>]" <?php echo $dis; ?>><option value="">—</option><option value="ok" <?php selected( $v, 'ok' ); ?>>✔ erfüllt</option><option value="no" <?php selected( $v, 'no' ); ?>>✘ nicht erfüllt</option></select></td></tr>
<?php endforeach; ?></tbody></table>

<h3>4. <?php _e('Feststellungen und Ergebnis','club-manager'); ?></h3>
<p><textarea name="findings" rows="5" style="width:100%;max-width:900px" <?php echo $dis; ?> placeholder="Feststellungen, Beanstandungen, Empfehlungen …"><?php echo esc_textarea( $a->findings ); ?></textarea></p>
<p><label><input type="radio" name="result" value="ok" <?php checked( $a->result, 'ok' ); ?> <?php echo $dis; ?>> <?php _e('Die Kassenführung gibt keinen Anlass zur Beanstandung; Entlastung wird empfohlen.','club-manager'); ?></label><br>
<label><input type="radio" name="result" value="objections" <?php checked( $a->result, 'objections' ); ?> <?php echo $dis; ?>> <?php _e('Es gibt Beanstandungen (siehe Feststellungen).','club-manager'); ?></label></p>
<p><label><?php _e('Kassenprüfer/innen (Namen)','club-manager'); ?><br><input type="text" name="auditors" value="<?php echo esc_attr( $a->auditors ); ?>" style="width:420px" <?php echo $dis; ?>></label>
   <label style="margin-left:14px"><?php _e('Datum der Prüfung','club-manager'); ?><br><input type="date" name="audit_date" value="<?php echo esc_attr( (string) $a->audit_date ); ?>" <?php echo $dis; ?>></label></p>
<?php if ( ! $final ): ?>
<p><button class="button button-primary" name="op" value="save"><?php _e('Speichern','club-manager'); ?></button>
   <button class="button" name="op" value="finish" onclick="return confirm('Prüfung abschließen? Danach ist sie schreibgeschützt (Wieder öffnen ist möglich).')"><?php _e('Speichern & abschließen','club-manager'); ?></button>
   <?php if ( TB_Bank::can() && ! TB_Bank::is_locked( (int) $a->year ) && (int) $a->year < (int) current_time( 'Y' ) ): ?><label style="margin-left:12px"><input type="checkbox" name="close_year" value="1"> <?php echo esc_html( sprintf( 'Beim Abschließen das Jahr %d im Kassenbuch festschreiben', $a->year ) ); ?></label><?php endif; ?></p>
<?php endif; ?>
</form>
<?php if ( $final && TB_Bank::can() ): $form( 'reopen', [ 'id' => $a->id ] ); ?><button class="button"><?php _e('Wieder öffnen','club-manager'); ?></button></form><?php endif; ?>
<?php if ( TB_Bank::can() ) { $form( 'delete', [ 'id' => $a->id ] ); ?><button class="button-link" style="color:#b32d2e;margin-left:14px" onclick="return confirm('Diese Kassenprüfung endgültig löschen?')"><?php _e('Prüfung löschen','club-manager'); ?></button></form><?php } ?>
<?php endif; ?>
</div>
