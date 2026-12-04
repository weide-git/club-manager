<?php if ( ! defined('ABSPATH') ) exit;
if ( ! TB_Tab::can() ) wp_die( __('Keine Berechtigung.', 'club-manager') );
global $wpdb; $p = $wpdb->prefix;
$tab  = sanitize_key( $_GET['tab'] ?? 'entries' ); if ( ! in_array( $tab, [ 'entries', 'items', 'billing', 'settings' ], true ) ) $tab = 'entries';
$url  = fn( $a = [] ) => esc_url( add_query_arg( array_merge( [ 'page' => 'tennis-tab' ], $a ), admin_url( 'admin.php' ) ) );
$post = function ( $op, $extra = [], $style = 'display:inline' ) use ( $tab ) { echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="' . esc_attr( $style ) . '">'; wp_nonce_field( 'tb_tab' ); echo '<input type="hidden" name="action" value="tb_tab"><input type="hidden" name="op" value="' . esc_attr( $op ) . '"><input type="hidden" name="tab" value="' . esc_attr( $tab ) . '">'; foreach ( $extra as $k => $v ) echo '<input type="hidden" name="' . esc_attr( $k ) . '" value="' . esc_attr( $v ) . '">'; };
$box  = 'background:#fff;border:1px solid #dcdcde;border-radius:6px;padding:12px 16px;margin:10px 0;max-width:1000px';
$cfg  = TB_Tab::cfg(); $money = fn( $v ) => esc_html( TB_Tab::money( $v ) ); $members = TB_Bank::member_options();
$mem_select = function ( $name, $empty = '— Gast —' ) use ( $members ) { $o = '<select name="' . esc_attr( $name ) . '" style="max-width:240px"><option value="0">' . esc_html( $empty ) . '</option>'; foreach ( $members as $id => $l ) $o .= '<option value="' . (int) $id . '">' . esc_html( $l ) . '</option>'; return $o . '</select>'; };
?>
<div class="wrap tb-admin">
<h1>🍺 <?php echo esc_html( $cfg['title'] ); ?></h1>
<?php if ( ! empty( $_GET['ok'] ) ): ?><div class="notice notice-success is-dismissible"><p><?php _e('Gespeichert.', 'club-manager'); ?></p></div><?php endif; ?>
<?php if ( isset( $_GET['created'] ) ): ?><div class="notice notice-success is-dismissible"><p><?php echo esc_html( sprintf( '%d Rechnung(en) erstellt, %d Mail(s) gesendet.', (int) $_GET['created'], (int) ( $_GET['sent'] ?? 0 ) ) ); ?></p></div><?php elseif ( isset( $_GET['sent'] ) ): ?><div class="notice notice-success is-dismissible"><p><?php echo esc_html( sprintf( '%d Mail(s) gesendet.', (int) $_GET['sent'] ) ); ?></p></div><?php endif; ?>
<?php if ( ! empty( $_GET['err'] ) ): ?><div class="notice notice-error"><p><?php echo esc_html( wp_unslash( rawurldecode( $_GET['err'] ) ) ); ?></p></div><?php endif; ?>
<h2 class="nav-tab-wrapper"><?php foreach ( [ 'entries' => 'Verzehr', 'items' => 'Artikel', 'billing' => 'Abrechnung', 'settings' => 'Einstellungen' ] as $k => $l ): ?><a class="nav-tab <?php echo $tab === $k ? 'nav-tab-active' : ''; ?>" href="<?php echo $url( [ 'tab' => $k ] ); ?>"><?php echo esc_html( $l ); ?></a><?php endforeach; ?></h2>

<?php if ( $tab === 'entries' ):
    $month = preg_match( '/^\d{4}-\d{2}$/', $_GET['month'] ?? '' ) ? $_GET['month'] : current_time( 'Y-m' ); $from = $month . '-01 00:00:00'; $to = gmdate( 'Y-m-d', strtotime( $month . '-01 +1 month' ) ) . ' 00:00:00';
    $rows = (array) $wpdb->get_results( $wpdb->prepare( "SELECT e.*, CONCAT(m.first_name,' ',m.last_name) mname FROM {$p}tb_tab_entries e LEFT JOIN {$p}tb_members m ON m.id = e.member_id WHERE e.created_at >= %s AND e.created_at < %s ORDER BY e.created_at DESC LIMIT 500", $from, $to ) );
    $sum_m = 0; $sum_g = 0; foreach ( $rows as $r ) if ( ! $r->voided ) { if ( $r->member_id && $r->settled === '' ) $sum_m += (float) $r->amount; else $sum_g += (float) $r->amount; } ?>
<p class="description" style="max-width:860px"><?php _e('Hier siehst du alles, was am Tresen gebucht wurde. Fehlbuchungen kannst du streichen (solange noch nicht abgerechnet). Gäste und „bar bezahlt“ laufen nicht über Rechnungen.', 'club-manager'); ?></p>
<form method="get" style="margin:8px 0"><input type="hidden" name="page" value="tennis-tab"><input type="month" name="month" value="<?php echo esc_attr( $month ); ?>" onchange="this.form.submit()"> <noscript><button class="button">OK</button></noscript>
  <strong><?php echo $money( $sum_m ); ?></strong> <?php _e('auf Rechnung (Mitglieder)', 'club-manager'); ?> · <strong><?php echo $money( $sum_g ); ?></strong> <?php _e('bar (Gäste / bar bezahlt) – in der Kasse zu erwarten', 'club-manager'); ?></form>
<?php $post( 'entry_add', [], 'display:block;margin:8px 0' ); ?><div style="<?php echo $box; ?>"><strong><?php _e('Von Hand nachtragen:', 'club-manager'); ?></strong>
  <?php echo $mem_select( 'member_id' ); ?> <select name="item"><?php foreach ( TB_Tab::items() as $it ) echo '<option value="' . (int) $it->id . '">' . esc_html( $it->name ) . '</option>'; ?></select>
  <input type="number" name="qty" value="1" min="1" max="50" style="width:60px"> <input type="text" name="gname" placeholder="<?php esc_attr_e('Gastname (optional)', 'club-manager'); ?>" style="width:150px"> <label><input type="checkbox" name="cash" value="1"> <?php _e('bar bezahlt', 'club-manager'); ?></label> <button class="button"><?php _e('Buchen', 'club-manager'); ?></button></div></form>
<table class="widefat striped" style="max-width:1000px"><thead><tr><th><?php _e('Zeit','club-manager'); ?></th><th><?php _e('Wer','club-manager'); ?></th><th><?php _e('Artikel','club-manager'); ?></th><th><?php _e('Betrag','club-manager'); ?></th><th><?php _e('Status','club-manager'); ?></th><th></th></tr></thead><tbody>
<?php foreach ( $rows as $r ): $st = $r->voided ? '🚫 gestrichen' : ( $r->settled === 'cash' ? '💵 bar' : ( $r->invoice_id ? '🧾 Rechnung VZ-' . (int) $r->invoice_id : 'offen' ) ); ?>
<tr style="<?php echo $r->voided ? 'opacity:.5' : ''; ?>"><td><?php echo esc_html( wp_date( 'd.m. H:i', strtotime( $r->created_at ) ) ); ?></td><td><?php echo esc_html( $r->mname ?: ( 'Gast' . ( $r->guest_name ? ': ' . $r->guest_name : '' ) ) ); ?></td>
  <td><?php echo (int) $r->qty . '× ' . esc_html( $r->item_name ); ?></td><td><?php echo $money( $r->amount ); ?></td><td><?php echo esc_html( $st . ( $r->source === 'admin' ? ' · von Hand' : '' ) ); ?></td>
  <td><?php if ( ! $r->invoice_id ) { $post( $r->voided ? 'entry_restore' : 'entry_void', [ 'entry' => $r->id, 'month' => $month ] ); echo '<button class="button button-small">' . ( $r->voided ? '↩ wiederherstellen' : '🗑 streichen' ) . '</button></form>'; } ?></td></tr>
<?php endforeach; if ( ! $rows ) echo '<tr><td colspan="6">' . esc_html__( 'Noch nichts gebucht.', 'club-manager' ) . '</td></tr>'; ?></tbody></table>

<?php elseif ( $tab === 'items' ): ?>
<p class="description" style="max-width:860px"><?php _e('Artikel mit Preis. Der Gastpreis ist optional – leer lassen, dann zahlen Gäste den normalen Preis. Artikel, die schon gebucht wurden, werden beim Löschen nur ausgeblendet.', 'club-manager'); ?></p>
<table class="widefat striped" style="max-width:1000px"><thead><tr><th><?php _e('Name','club-manager'); ?></th><th><?php _e('Preis €','club-manager'); ?></th><th><?php _e('Gastpreis €','club-manager'); ?></th><th><?php _e('Reihenfolge','club-manager'); ?></th><th><?php _e('Aktiv','club-manager'); ?></th><th></th></tr></thead><tbody>
<?php foreach ( TB_Tab::items( false ) as $it ): $fid = 'if' . (int) $it->id; ?>
<tr><td><form id="<?php echo esc_attr( $fid ); ?>" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><?php wp_nonce_field( 'tb_tab' ); ?><input type="hidden" name="action" value="tb_tab"><input type="hidden" name="op" value="item_save"><input type="hidden" name="tab" value="items"><input type="hidden" name="item" value="<?php echo (int) $it->id; ?>"></form>
  <input form="<?php echo esc_attr( $fid ); ?>" name="name" value="<?php echo esc_attr( $it->name ); ?>" maxlength="120"></td>
  <td><input form="<?php echo esc_attr( $fid ); ?>" name="price" value="<?php echo esc_attr( number_format( (float) $it->price, 2, ',', '' ) ); ?>" style="width:70px"></td>
  <td><input form="<?php echo esc_attr( $fid ); ?>" name="guest_price" value="<?php echo $it->guest_price === null ? '' : esc_attr( number_format( (float) $it->guest_price, 2, ',', '' ) ); ?>" style="width:70px"></td>
  <td><input form="<?php echo esc_attr( $fid ); ?>" type="number" name="sort_order" value="<?php echo (int) $it->sort_order; ?>" style="width:60px"></td>
  <td><input form="<?php echo esc_attr( $fid ); ?>" type="checkbox" name="active" value="1" <?php checked( (int) $it->active, 1 ); ?>></td>
  <td><button form="<?php echo esc_attr( $fid ); ?>" class="button button-small"><?php _e('Speichern','club-manager'); ?></button>
  <?php $post( 'item_del', [ 'item' => $it->id ] ); ?><button class="button button-small" onclick="return confirm('Artikel löschen?')">🗑</button></form></td></tr>
<?php endforeach; ?></tbody></table>
<h3><?php _e('Neuer Artikel', 'club-manager'); ?></h3>
<?php $post( 'item_add', [], 'display:block' ); ?><div style="<?php echo $box; ?>"><input name="name" placeholder="<?php esc_attr_e('z. B. Apfelschorle 0,5 l','club-manager'); ?>" required maxlength="120"> <input name="price" placeholder="<?php esc_attr_e('Preis, z. B. 2,00','club-manager'); ?>" style="width:110px" required> <input name="guest_price" placeholder="<?php esc_attr_e('Gastpreis (optional)','club-manager'); ?>" style="width:150px"> <button class="button button-primary"><?php _e('Anlegen','club-manager'); ?></button></div></form>

<?php elseif ( $tab === 'billing' ):
    $period = preg_match( '/^\d{4}-\d{2}$/', $_GET['period'] ?? '' ) ? $_GET['period'] : wp_date( 'Y-m', strtotime( 'first day of last month', current_time( 'timestamp' ) ) );
    $bill = TB_Tab::billable( $period ); $names = $members; $tot = 0; foreach ( $bill as $d ) $tot += $d['sum']; ?>
<p class="description" style="max-width:860px"><?php _e('Monatlich abrechnen: Alle bisher nicht abgerechneten Buchungen bis zum Monatsende werden je Mitglied zu einer Rechnung zusammengefasst. Die Zahlung ordnet der Kontoauszug-Import automatisch zu (Beitrag/Arbeitsstunden/Verzehr), oder du markierst sie von Hand als bezahlt.', 'club-manager'); ?></p>
<form method="get" style="margin:8px 0"><input type="hidden" name="page" value="tennis-tab"><input type="hidden" name="tab" value="billing"><?php _e('Abrechnen bis Ende', 'club-manager'); ?> <input type="month" name="period" value="<?php echo esc_attr( $period ); ?>" onchange="this.form.submit()"></form>
<div style="<?php echo $box; ?>"><strong><?php echo esc_html( TB_Tab::period_label( $period ) ); ?>:</strong> <?php echo count( $bill ); ?> <?php _e('Mitglied(er), zusammen', 'club-manager'); ?> <?php echo $money( $tot ); ?>
  <?php if ( $cfg['min'] > 0 ) echo '<span class="description"> · ' . esc_html( sprintf( 'unter %s wird nicht abgerechnet (läuft in den nächsten Monat mit)', TB_Tab::money( $cfg['min'] ) ) ) . '</span>'; ?>
  <?php if ( $bill ): ?><ul style="margin:8px 0 8px 18px;list-style:disc"><?php foreach ( $bill as $mid => $d ) echo '<li>' . esc_html( $names[ $mid ] ?? ( '#' . $mid ) ) . ' – ' . $money( $d['sum'] ) . '</li>'; ?></ul>
  <?php $post( 'bill_create', [ 'period' => $period ], 'display:block' ); ?><label><input type="checkbox" name="send" value="1" checked> <?php _e('Rechnungen gleich per Mail senden', 'club-manager'); ?></label> <button class="button button-primary"><?php _e('Rechnungen erstellen','club-manager'); ?></button></form><?php endif; ?></div>
<h3><?php _e('Rechnungen', 'club-manager'); ?></h3>
<?php $unsent = 0; foreach ( TB_Tab::invoices( 'open' ) as $i ) if ( ! $i->sent_at ) $unsent++; if ( $unsent ) { $post( 'invoice_send_all' ); echo '<button class="button">' . esc_html( sprintf( 'Alle %d ungesendeten per Mail senden', $unsent ) ) . '</button></form>'; } ?>
<table class="widefat striped" style="max-width:1000px;margin-top:8px"><thead><tr><th>Nr.</th><th><?php _e('Monat','club-manager'); ?></th><th><?php _e('Mitglied','club-manager'); ?></th><th><?php _e('Betrag','club-manager'); ?></th><th><?php _e('Status','club-manager'); ?></th><th></th></tr></thead><tbody>
<?php foreach ( TB_Tab::invoices() as $i ): ?>
<tr><td>VZ-<?php echo (int) $i->id; ?></td><td><?php echo esc_html( TB_Tab::period_label( $i->period ) ); ?></td><td><?php echo esc_html( trim( $i->first_name . ' ' . $i->last_name ) ); ?></td><td><?php echo $money( $i->amount ); ?></td>
  <td><?php echo $i->status === 'open' ? '🟡 offen' . ( $i->sent_at ? ' · gesendet ' . esc_html( wp_date( 'd.m.', strtotime( $i->sent_at ) ) ) : ' · nicht gesendet' ) : ( $i->status === 'paid' ? '🟢 bezahlt ' . esc_html( wp_date( 'd.m.Y', strtotime( $i->paid_date ) ) ) : '⚪ storniert' ); ?></td>
  <td><?php if ( $i->status === 'open' ) {
      $post( 'invoice_send', [ 'invoice' => $i->id ] ); echo '<button class="button button-small">' . ( $i->sent_at ? '✉ erneut' : '✉ senden' ) . '</button></form> ';
      $post( 'invoice_paid', [ 'invoice' => $i->id ] ); echo '<select name="via"><option value="transfer">Überweisung</option><option value="cash">bar</option><option value="other">sonst.</option></select><button class="button button-small">✔ bezahlt</button></form> ';
      $post( 'invoice_void', [ 'invoice' => $i->id ] ); echo '<button class="button button-small" onclick="return confirm(\'Rechnung stornieren? Die Buchungen werden wieder offen.\')">🗑</button></form>'; } ?></td></tr>
<?php endforeach; ?></tbody></table>

<?php else: // settings
    $pin_flash = get_transient( 'tb_tab_pin_' . get_current_user_id() ); if ( $pin_flash ) delete_transient( 'tb_tab_pin_' . get_current_user_id() );
    $qr = wp_nonce_url( admin_url( 'admin-post.php?action=tb_tab_qr' ), 'tb_tab_qr' ); ?>
<?php if ( ! empty( $_GET['pin'] ) && $pin_flash ): ?><div class="notice notice-warning"><p><strong><?php echo esc_html( 'PIN für ' . $pin_flash['name'] . ': ' . $pin_flash['pin'] ); ?></strong> – <?php echo $pin_flash['mailed'] ? esc_html__( 'wurde per Mail gesendet.', 'club-manager' ) : esc_html__( 'wird nur jetzt angezeigt. Bitte dem Mitglied weitergeben.', 'club-manager' ); ?></p></div><?php endif; ?>
<div style="<?php echo $box; ?>"><strong><?php _e('Link zur Erfassung (ohne Anmeldung)', 'club-manager'); ?></strong>
  <p><input type="text" readonly value="<?php echo esc_attr( TB_Tab::link() ); ?>" style="width:100%;max-width:560px" onclick="this.select()"></p>
  <p><a class="button" target="_blank" href="<?php echo esc_url( $qr ); ?>">🖨 QR-Code zum Aushängen</a> <?php $post( 'token_regen' ); ?><button class="button" onclick="return confirm('Neuen Link erzeugen? Der alte Link und alle gedruckten QR-Codes funktionieren dann nicht mehr.')">🔄 Neuen Link erzeugen</button></form></p>
  <p class="description"><?php _e('Den Link kennen nur die, denen du ihn gibst (z. B. QR-Code im Clubhaus). Bei Missbrauch einfach neuen Link erzeugen.', 'club-manager'); ?></p></div>
<?php $post( 'settings', [], 'display:block' ); ?><div style="<?php echo $box; ?>">
  <p><label><?php _e('Titel der Seite', 'club-manager'); ?> <input name="title" value="<?php echo esc_attr( $cfg['title'] ); ?>" maxlength="60"></label></p>
  <p><label><?php _e('PIN:', 'club-manager'); ?> <select name="pin_mode"><?php foreach ( TB_Tab::PIN_MODES as $k => $l ) echo '<option value="' . esc_attr( $k ) . '"' . selected( $cfg['pin'], $k, false ) . '>' . esc_html( $l ) . '</option>'; ?></select></label><br>
     <span class="description"><?php _e('Ohne PIN kann jeder, der den Link hat, auf einen beliebigen Namen buchen (Fehlbuchungen siehst du unter „Verzehr“). „Nur für Mitglieder, die eine haben“: wer eine PIN hat, muss sie eingeben, alle anderen buchen frei.', 'club-manager'); ?></span></p>
  <p><label><input type="checkbox" name="guest_on" value="1" <?php checked( $cfg['guest'] ); ?>> <?php _e('Gäste dürfen buchen (Gastpreis, bar bezahlen)', 'club-manager'); ?></label><br>
     <label><input type="checkbox" name="cash_on" value="1" <?php checked( $cfg['cash'] ); ?>> <?php _e('Mitglieder dürfen „gleich bar bezahlt“ ankreuzen', 'club-manager'); ?></label></p>
  <p><label><?php _e('Mindestbetrag für eine Rechnung (€):', 'club-manager'); ?> <input name="min_invoice" value="<?php echo esc_attr( number_format( $cfg['min'], 2, ',', '' ) ); ?>" style="width:70px"></label></p>
  <p><label><input type="checkbox" name="auto" value="1" <?php checked( $cfg['auto'] ); ?>> <?php _e('Automatisch abrechnen und per Mail senden, jeweils für den Vormonat, ab Tag', 'club-manager'); ?></label> <input type="number" name="auto_day" min="1" max="28" value="<?php echo (int) $cfg['auto_day']; ?>" style="width:60px"> <?php _e('des Monats', 'club-manager'); ?> <span class="description"><?php _e('(Standard: aus – dann rechnest du selbst im Reiter „Abrechnung“ ab)', 'club-manager'); ?></span></p>
  <p><strong><?php _e('Zahlungsinfo für die Mail', 'club-manager'); ?></strong> <span class="description"><?php _e('z. B. IBAN und Verwendungszweck. Platzhalter: {nr} {monat} {name} {summe}', 'club-manager'); ?></span><br><textarea name="pay_info" rows="3" style="width:100%;max-width:560px"><?php echo esc_textarea( $cfg['pay_info'] ); ?></textarea></p>
  <p><strong><?php _e('Mail-Vorlage', 'club-manager'); ?></strong> <span class="description"><?php _e('Platzhalter: {name} {monat} {nr} {positionen} {summe} {zahlung} {verein}', 'club-manager'); ?></span><br>
     <input name="subject" value="<?php echo esc_attr( $cfg['subject'] ); ?>" style="width:100%;max-width:560px"><br><textarea name="body" rows="8" style="width:100%;max-width:560px"><?php echo esc_textarea( $cfg['body'] ); ?></textarea></p>
  <p><label><?php _e('Erledigten Verzehr löschen nach', 'club-manager'); ?> <input type="number" name="retention" min="6" max="120" value="<?php echo (int) $cfg['retention']; ?>" style="width:70px"> <?php _e('Monaten (Rechnungen bleiben erhalten)', 'club-manager'); ?></label></p>
  <p><button class="button button-primary"><?php _e('Speichern','club-manager'); ?></button></p></div></form>
<div style="<?php echo $box; ?>"><strong><?php _e('PIN vergeben', 'club-manager'); ?></strong>
  <p class="description"><?php _e('Es wird eine zufällige 4-stellige PIN erzeugt; gespeichert wird nur ein Hash. Eine neue PIN ersetzt die alte.', 'club-manager'); ?></p>
  <?php $post( 'pin_set', [], 'display:block' ); echo $mem_select( 'member_id', '— Mitglied wählen —' ); ?> <label><input type="checkbox" name="mail" value="1"> <?php _e('per Mail senden', 'club-manager'); ?></label> <button class="button"><?php _e('PIN erzeugen','club-manager'); ?></button></form>
  <?php $with = (array) $wpdb->get_results( "SELECT p.member_id, m.first_name, m.last_name FROM {$p}tb_tab_pins p JOIN {$p}tb_members m ON m.id = p.member_id ORDER BY m.last_name" ); if ( $with ): ?>
  <p style="margin-top:10px"><?php _e('Mit PIN:', 'club-manager'); ?></p><?php foreach ( $with as $w ) { echo esc_html( $w->first_name . ' ' . $w->last_name ) . ' '; $post( 'pin_clear', [ 'member_id' => $w->member_id ] ); echo '<button class="button button-small">PIN entfernen</button></form><br>'; } endif; ?></div>
<?php endif; ?>
</div>
