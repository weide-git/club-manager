<?php if ( ! defined('ABSPATH') ) exit;
if ( ! TB_Bank::can_view() ) wp_die( __('Keine Berechtigung.', 'club-manager') );
$rw    = TB_Bank::can();   // false = Kassenprüfer: nur lesen
global $wpdb;
$p     = $wpdb->prefix;
$tab   = sanitize_key( $_GET['tab'] ?? ( $rw ? 'todo' : 'book' ) );
if ( ! in_array( $tab, $rw ? [ 'todo', 'book', 'import', 'settings', 'tx', 'ai' ] : [ 'book', 'tx' ], true ) ) $tab = $rw ? 'todo' : 'book';
$year  = isset( $_GET['year'] ) ? absint( $_GET['year'] ) : (int) current_time( 'Y' );
$todo  = TB_Bank::todo_count();
$tabs  = ! $rw ? [ 'book' => '📒 Kassenbuch' ] : [ 'todo' => '🔔 Zuordnen' . ( $todo ? ' (' . $todo . ')' : '' ), 'book' => '📒 Kassenbuch', 'import' => '⬆️ Import', 'settings' => '⚙️ Einstellungen' ];
if ( $rw && TB_Bank_AI::ready( 'bank_ai_receipts' ) ) $tabs = array_slice( $tabs, 0, 3, true ) + [ 'ai' => '🤖 Belege' ] + array_slice( $tabs, 3, null, true );
$post  = function ( $op, $fields = [], $multipart = false ) {
    echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline"' . ( $multipart ? ' enctype="multipart/form-data"' : '' ) . '>';
    wp_nonce_field( 'tb_bank' ); echo '<input type="hidden" name="action" value="tb_bank"><input type="hidden" name="op" value="' . esc_attr( $op ) . '">';
    foreach ( $fields as $k => $v ) echo '<input type="hidden" name="' . esc_attr( $k ) . '" value="' . esc_attr( $v ) . '">';
};
$cats  = TB_Bank::categories();
$cat_options = function ( $dir = '' ) use ( $cats ) {
    $o = ''; $last = '';
    foreach ( $cats as $c ) {
        if ( $dir === 'in' && $c->kind === 'expense' || $dir === 'out' && $c->kind === 'income' ) continue;
        $g = [ 'income' => 'Einnahmen', 'expense' => 'Ausgaben', 'transfer' => 'Umbuchung (zählt nicht mit)' ][ $c->kind ];
        if ( $g !== $last ) { if ( $last ) $o .= '</optgroup>'; $o .= '<optgroup label="' . esc_attr( $g ) . '">'; $last = $g; }
        $o .= '<option value="' . (int) $c->id . '">' . esc_html( $c->name ) . '</option>';
    }
    return $o . ( $last ? '</optgroup>' : '' );
};
$src_label = fn( $id ) => TB_Bank::account_name( $id );
$accounts  = TB_Bank::accounts();
$acc_options = function ( $sel = 0 ) use ( $accounts ) { $o = ''; foreach ( $accounts as $a ) $o .= '<option value="' . (int) $a->id . '"' . selected( (int) $sel, (int) $a->id, false ) . '>' . esc_html( $a->name ) . '</option>'; return $o; };
$amount_html = fn( $a ) => '<strong style="color:' . ( $a < 0 ? '#b32d2e' : '#1a7f37' ) . ';white-space:nowrap">' . esc_html( ( $a > 0 ? '+' : '' ) . TB_Bank::money( $a ) ) . '</strong>';
?>
<div class="wrap tb-admin">
<h1>🏦 <?php _e('Kontoauszug & Kassenbuch', 'club-manager'); ?></h1>

<h2 class="nav-tab-wrapper">
    <?php foreach ( $tabs as $k => $label ): ?>
    <a href="<?php echo esc_url( admin_url( 'admin.php?page=tennis-bank&tab=' . $k ) ); ?>" class="nav-tab <?php echo $tab === $k ? 'nav-tab-active' : ''; ?>"><?php echo esc_html( $label ); ?></a>
    <?php endforeach; ?>
</h2>

<?php
if ( isset( $_GET['imported'] ) ) printf( '<div class="notice notice-success"><p>%s</p></div>', esc_html( sprintf( 'Import: %d neue Buchung(en), %d bereits vorhanden (übersprungen)%s.', absint( $_GET['imported'] ), absint( $_GET['dups'] ?? 0 ), ! empty( $_GET['skipped'] ) ? ', ' . absint( $_GET['skipped'] ) . ' Zeile(n) nicht übernommen' . ( ! empty( $_GET['locked'] ) ? ' (davon ' . absint( $_GET['locked'] ) . ' in festgeschriebenen Jahren)' : '' ) : '' ) ) );
if ( isset( $_GET['booked'] ) ) printf( '<div class="notice notice-success"><p>%s</p></div>', esc_html( absint( $_GET['booked'] ) . ' sichere Treffer wurden gebucht.' ) );
if ( ! empty( $_GET['ok'] ) && ! isset( $_GET['imported'] ) ) echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Gespeichert.', 'club-manager' ) . '</p></div>';
if ( ! empty( $_GET['err'] ) ) echo '<div class="notice notice-error"><p>' . esc_html( wp_unslash( rawurldecode( $_GET['err'] ) ) ) . '</p></div>';
?>

<?php if ( $tab === 'todo' ): ?>
<?php
    $rows = $wpdb->get_results( "SELECT * FROM {$p}tb_bank_tx WHERE status = 'new' ORDER BY tx_date DESC, id DESC LIMIT 500" );
    $sure = 0; foreach ( $rows as $r ) { $s = $r->suggestion ? json_decode( $r->suggestion, true ) : []; if ( ( $s['conf'] ?? '' ) === 'sure' && ! empty( $s['label'] ) ) $sure++; }
?>
<p class="description" style="max-width:900px"><?php _e('Hier stehen alle Kontobewegungen, die noch keiner Zahlung oder Kategorie zugeordnet sind. Eingänge werden mit offenen Beiträgen, Arbeitsstunden und Platzbuchungen abgeglichen (IBAN, E-Mail, Mitgliedsnummer oder Name und genauer Betrag). Ein Vorschlag wird erst mit „Bestätigen“ gebucht.', 'club-manager'); ?></p>
<p>
    <?php if ( $sure ): $post( 'confirm_sure' ); ?><button class="button button-primary" onclick="return confirm('<?php echo esc_js( $sure . ' sichere Treffer jetzt buchen?' ); ?>')">✅ <?php echo esc_html( sprintf( 'Alle %d sicheren Treffer bestätigen', $sure ) ); ?></button></form><?php endif; ?>
    <?php $post( 'rematch' ); ?><button class="button">🔄 <?php _e('Neu abgleichen', 'club-manager'); ?></button></form>
    <a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=tennis-bank&tab=import' ) ); ?>">⬆️ <?php _e('Kontoauszug importieren', 'club-manager'); ?></a>
</p>
<?php if ( ! $rows ): ?>
    <p><strong>🎉 <?php _e('Alles zugeordnet.', 'club-manager'); ?></strong> <?php _e('Neue Kontobewegungen kommen über den Import.', 'club-manager'); ?></p>
<?php else: ?>
<table class="widefat striped" style="max-width:1300px"><thead><tr><th><?php _e('Datum','club-manager'); ?></th><th><?php _e('Konto','club-manager'); ?></th><th><?php _e('Gegenpartei / Verwendungszweck','club-manager'); ?></th><th style="text-align:right"><?php _e('Betrag','club-manager'); ?></th><th><?php _e('Vorschlag','club-manager'); ?></th><th></th></tr></thead><tbody>
<?php foreach ( $rows as $r ): $s = $r->suggestion ? json_decode( $r->suggestion, true ) : []; $has = ! empty( $s['label'] ); ?>
<tr>
    <td style="white-space:nowrap"><?php echo esc_html( date_i18n( 'd.m.Y', strtotime( $r->tx_date ) ) ); ?></td>
    <td><?php echo esc_html( $src_label( $r->account_id ) ); ?></td>
    <td><strong><?php echo esc_html( $r->counterparty ?: '—' ); ?></strong><br><span style="color:#555;font-size:12px"><?php echo esc_html( mb_substr( (string) $r->purpose, 0, 160 ) ); ?></span></td>
    <td style="text-align:right"><?php echo $amount_html( (float) $r->amount ); ?></td>
    <td>
        <?php if ( $has ): ?>
            <span style="display:inline-block;padding:1px 7px;border-radius:9px;font-size:11px;background:<?php echo $s['conf'] === 'sure' ? '#d6f5df' : '#fff3cd'; ?>"><?php echo ! empty( $s['ai'] ) ? '🤖 KI-Vorschlag' : ( $s['conf'] === 'sure' ? 'sicher' : 'wahrscheinlich' ); ?></span>
            <?php echo esc_html( $s['label'] ); ?><?php if ( ! empty( $s['reason'] ) ) echo '<br><span style="font-size:12px;color:#555">' . esc_html( $s['reason'] ) . '</span>'; ?>
        <?php else: ?>
            <span style="color:#b32d2e"><?php _e('Nicht zugeordnet', 'club-manager'); ?></span><?php if ( ! empty( $s['hint'] ) ) echo '<br><span style="font-size:12px;color:#555">' . esc_html( $s['hint'] ) . '</span>'; ?>
        <?php endif; ?>
    </td>
    <td style="white-space:nowrap">
        <?php if ( $has ): $post( 'confirm', [ 'id' => $r->id ] ); ?><button class="button button-primary button-small"><?php _e('Bestätigen','club-manager'); ?></button></form><?php endif; ?>
        <a class="button button-small" href="<?php echo esc_url( admin_url( 'admin.php?page=tennis-bank&tab=tx&id=' . (int) $r->id ) ); ?>"><?php echo $has ? __('Ändern','club-manager') : __('Zuordnen…','club-manager'); ?></a>
    </td>
</tr>
<?php endforeach; ?></tbody></table>
<?php endif; ?>

<?php elseif ( $tab === 'import' ): ?>
<div style="max-width:820px">
<h2><?php _e('Kontoauszug oder PayPal-Export hochladen', 'club-manager'); ?></h2>
<p><?php _e('Unterstützt werden:', 'club-manager'); ?></p>
<ul style="list-style:disc;margin-left:22px">
    <li><strong>CSV</strong> aus dem Online-Banking (Spalten wie Buchungstag, Betrag, Name, IBAN, Verwendungszweck werden erkannt; Windows- und UTF-8-Zeichensatz).</li>
    <li><strong>CAMT.053 / CAMT.052</strong> (XML) – bieten die meisten Banken zusätzlich zur CSV an; liefert IBAN und Verwendungszweck am genauesten.</li>
    <li><strong>PayPal-CSV</strong> (Berichte → Aktivitäten → Download, „Alle Transaktionen“, CSV). Die Gebühren werden als eigene Ausgabe gebucht, Auszahlungen an die Bank nicht als Ausgabe gezählt.</li>
</ul>
<?php $post( 'import', [], true ); ?>
    <p><label><?php _e('Konto', 'club-manager'); ?>
        <select name="account"><?php echo $acc_options( TB_Bank::default_account( 'bank' )->id ?? 0 ); ?></select></label>
    <input type="file" name="file" accept=".csv,.txt,.xml" required>
    <button class="button button-primary"><?php _e('Importieren', 'club-manager'); ?></button></p>
</form>
<p class="description"><?php _e('Bei CAMT-Dateien wird das Konto anhand der IBAN im Auszug erkannt (IBAN unter Einstellungen beim Konto eintragen); PayPal-Dateien landen im PayPal-Konto. Zahlungen in festgeschriebenen Jahren werden nicht übernommen.', 'club-manager'); ?></p>
<p class="description"><?php _e('Mehrfach importieren ist unbedenklich: Bereits vorhandene Buchungen werden erkannt und übersprungen – auch bei sich überlappenden Zeiträumen. Die Datei selbst wird nicht gespeichert, nur die einzelnen Buchungen.', 'club-manager'); ?></p>
<p class="description"><?php _e('Datenschutz: Kontobewegungen enthalten personenbezogene Daten. Der Bereich ist nur für Administratoren sichtbar.', 'club-manager'); ?></p>
</div>

<?php elseif ( $tab === 'settings' ): ?>
<div style="max-width:900px">
<h2><?php _e('Automatik und Anfangsbestände', 'club-manager'); ?></h2>
<?php $post( 'settings' ); ?>
    <p><label><input type="checkbox" name="auto_book" value="1" <?php checked( TB_Bank::auto_book() ); ?>> <strong><?php _e('Sichere Treffer beim Import automatisch buchen', 'club-manager'); ?></strong></label><br>
    <span class="description"><?php _e('„Sicher“ heißt: IBAN, E-Mail oder Mitgliedsnummer passen und der Betrag stimmt genau mit offenen Posten (oder einer Buchungsnummer) überein. Standard: aus – dann bestätigst du Vorschläge selbst.', 'club-manager'); ?></span></p>
    <p><button class="button button-primary"><?php _e('Speichern', 'club-manager'); ?></button></p>
</form>
<?php if ( TB_Bank_AI::any_on() ): ?>
<h2 style="margin-top:26px">🤖 <?php _e('KI-Hilfen im Kassenbuch', 'club-manager'); ?></h2>
<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
    <?php wp_nonce_field( 'tb_bank_ai' ); ?><input type="hidden" name="action" value="tb_bank_ai"><input type="hidden" name="op" value="settings">
    <p><label><strong><?php _e('KI-Anbieter für das Kassenbuch','club-manager'); ?></strong><br><select name="provider">
        <option value=""><?php printf( esc_html__('wie bei den Zählerständen (%s)','club-manager'), esc_html( TB_Meter_Reader::provider_label( TB_Meter_Reader::provider() ) ) ); ?></option>
        <?php foreach ( TB_Meter_Reader::PROVIDERS as $k => $l ): ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( (string) TB_Database::get_setting( 'bank_ai_provider', '' ), $k ); ?>><?php echo esc_html( $l ); ?></option><?php endforeach; ?>
    </select></label><br><span class="description"><?php _e('Belege und Kontobewegungen enthalten oft Namen und Bankdaten. Für diese Daten kannst du einen anderen Anbieter wählen als für Zählerfotos – z. B. einen eigenen Server (Ollama), damit nichts den Verein verlässt. Zugangsdaten stehen unter Zählerstände → Einstellungen. Der Kassenprüfer sieht diese Funktionen nicht.','club-manager'); ?></span></p>
    <p><button class="button button-primary"><?php _e('Speichern','club-manager'); ?></button></p>
</form>
<?php endif; ?>

<h2><?php _e('Konten', 'club-manager'); ?></h2>
<p class="description"><?php _e('Beliebig viele Konten: Bankkonten, PayPal, Barkassen (z. B. Kasse Jugend). Der Startsaldo ist der Kontostand VOR der ersten hier erfassten oder importierten Buchung – damit stimmen Anfangs- und Endbestand. Mit IBAN beim Konto erkennt der Import CAMT-Auszüge automatisch, und Überweisungen zwischen eigenen Konten werden als Umbuchung vorgeschlagen.', 'club-manager'); ?></p>
<?php $post( 'acc_save' ); ?>
<table class="widefat striped" style="max-width:900px"><thead><tr><th><?php _e('Name','club-manager'); ?></th><th><?php _e('Art','club-manager'); ?></th><th>IBAN</th><th style="text-align:right"><?php _e('Startsaldo (€)','club-manager'); ?></th><th><?php _e('Reihenfolge','club-manager'); ?></th><th></th></tr></thead><tbody>
<?php foreach ( TB_Bank::accounts( true ) as $a ): $n = 'acc[' . (int) $a->id . ']'; ?>
<tr<?php echo $a->active ? '' : ' style="opacity:.5"'; ?>><td><input type="text" name="<?php echo esc_attr( $n ); ?>[name]" value="<?php echo esc_attr( $a->name ); ?>" style="width:170px"></td>
<td><?php echo esc_html( TB_Bank::SOURCES[ $a->kind ] ); ?><?php if ( ! $a->active ) echo ' (stillgelegt)'; ?></td>
<td><?php if ( $a->kind !== 'cash' ): ?><input type="text" name="<?php echo esc_attr( $n ); ?>[iban]" value="<?php echo esc_attr( $a->iban ); ?>" style="width:240px"><?php else: ?>—<?php endif; ?></td>
<td style="text-align:right"><input type="text" name="<?php echo esc_attr( $n ); ?>[start]" value="<?php echo esc_attr( number_format( (float) $a->start_balance, 2, ',', '' ) ); ?>" inputmode="decimal" style="width:100px;text-align:right"></td>
<td><input type="number" name="<?php echo esc_attr( $n ); ?>[sort]" value="<?php echo (int) $a->sort_order; ?>" style="width:60px"></td>
<td><?php if ( $a->active ): ?><button type="button" class="button-link" style="color:#b32d2e" onclick="return tbAccDel(<?php echo (int) $a->id; ?>)">✕</button><?php endif; ?></td></tr>
<?php endforeach; ?></tbody></table>
<p><button class="button button-primary"><?php _e('Konten speichern', 'club-manager'); ?></button></p></form>
<form method="post" id="tb-accdel" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:none"><?php wp_nonce_field( 'tb_bank' ); ?><input type="hidden" name="action" value="tb_bank"><input type="hidden" name="op" value="acc_del"><input type="hidden" name="id" value="0"></form>
<script>function tbAccDel(id){ if(!confirm('Konto entfernen? Hat es Buchungen, wird es nur stillgelegt.')) return false; var f=document.getElementById('tb-accdel'); f.id.value=id; f.submit(); return false; }</script>
<?php $post( 'acc_add' ); ?><p><input type="text" name="name" placeholder="Neues Konto, z. B. Tagesgeld" required> <select name="kind"><option value="bank">Bankkonto</option><option value="paypal">PayPal</option><option value="cash">Barkasse</option></select> <input type="text" name="iban" placeholder="IBAN (optional)" style="width:220px"> <input type="text" name="start" placeholder="Startsaldo" inputmode="decimal" style="width:100px"> <button class="button"><?php _e('Konto hinzufügen', 'club-manager'); ?></button></p></form>

<h2><?php _e('Kategorien', 'club-manager'); ?></h2>
<p class="description"><?php _e('Beiträge, Arbeitsstunden, Platzbuchungen und Spenden werden automatisch gruppiert. Hier legst du Kategorien für alles andere an (Getränke, Lieferanten, Zuschüsse …). „Umbuchung“ zählt weder als Einnahme noch als Ausgabe (z. B. PayPal-Auszahlung auf das Bankkonto).', 'club-manager'); ?></p>
<table class="widefat striped" style="max-width:620px"><tbody>
<?php foreach ( $cats as $c ): ?><tr><td><?php echo esc_html( $c->name ); ?></td><td><?php echo esc_html( [ 'income' => 'Einnahme', 'expense' => 'Ausgabe', 'transfer' => 'Umbuchung' ][ $c->kind ] ); ?></td>
    <td style="text-align:right"><?php $post( 'cat_del', [ 'id' => $c->id ] ); ?><button class="button-link" style="color:#b32d2e" onclick="return confirm('Kategorie entfernen?')">✕</button></form></td></tr><?php endforeach; ?>
</tbody></table>
<?php $post( 'cat_add' ); ?><p><input type="text" name="name" placeholder="Neue Kategorie" required> <select name="kind"><option value="expense">Ausgabe</option><option value="income">Einnahme</option><option value="transfer">Umbuchung</option></select> <select name="sphere"><option value="">Bereich: später festlegen</option><?php foreach ( TB_Bank::SPHERES as $k => $l ) if ( $k !== 'none' ) echo '<option value="' . esc_attr( $k ) . '">' . esc_html( $l ) . '</option>'; ?></select> <button class="button"><?php _e('Hinzufügen', 'club-manager'); ?></button></p></form>

<h2><?php _e('Steuerliche Bereiche', 'club-manager'); ?></h2>
<p class="description" style="max-width:820px"><?php _e('Ein Verein hat bis zu vier Bereiche: ideell (Beiträge, Spenden, Zuschüsse), Zweckbetrieb (z. B. Platzvermietung an Mitglieder, Sportveranstaltungen), wirtschaftlicher Geschäftsbetrieb (z. B. Getränkeverkauf, Feste) und Vermögensverwaltung (z. B. Zinsen, Vermietung). Wenn du jeder Kategorie einen Bereich gibst, zeigt die Jahresübersicht die Summen getrennt – das erleichtert Steuererklärung und Gespräch mit dem Steuerberater. Das ist eine Arbeitshilfe, keine Steuerberatung; Grenzen und Pflichten bitte aktuell beim Finanzamt oder Steuerberater erfragen.', 'club-manager'); ?></p>
<?php $post( 'spheres' ); $sph_opts = function ( $sel, $with_none = true ) { $o = $with_none ? '<option value="">— noch nicht festgelegt —</option>' : ''; foreach ( TB_Bank::SPHERES as $k => $l ) if ( $k !== 'none' ) $o .= '<option value="' . esc_attr( $k ) . '"' . selected( $sel, $k, false ) . '>' . esc_html( $l ) . '</option>'; return $o; }; ?>
<table class="widefat striped" style="max-width:700px"><tbody>
<?php $sd = TB_Bank::sphere_defaults(); foreach ( TB_Bank::TYPES as $k => $l ): if ( ! isset( $sd[ $k ] ) ) continue; ?><tr><td><strong><?php echo esc_html( $l ); ?></strong> <span class="description">(automatisch)</span></td><td><select name="sphere_fix[<?php echo esc_attr( $k ); ?>]"><?php echo $sph_opts( $sd[ $k ], false ); ?></select></td></tr><?php endforeach; ?>
<?php foreach ( $cats as $c ): if ( $c->kind === 'transfer' ) continue; ?><tr><td><?php echo esc_html( $c->name ); ?></td><td><select name="sphere_cat[<?php echo (int) $c->id; ?>]"><?php echo $sph_opts( (string) $c->sphere ); ?></select></td></tr><?php endforeach; ?>
</tbody></table>
<p><button class="button button-primary"><?php _e('Bereiche speichern', 'club-manager'); ?></button></p></form>

<?php $rules = $wpdb->get_results( "SELECT r.*, c.name cname FROM {$p}tb_bank_rules r LEFT JOIN {$p}tb_bank_categories c ON c.id = r.category_id ORDER BY r.id DESC" ); ?>
<h2><?php _e('Gemerkte Zuordnungen', 'club-manager'); ?></h2>
<?php if ( ! $rules ): ?><p class="description"><?php _e('Noch keine. Beim Zuordnen einer Kategorie kannst du „Für künftige Zahlungen dieses Absenders/Empfängers merken“ ankreuzen – z. B. für den Getränkelieferanten.', 'club-manager'); ?></p>
<?php else: ?><table class="widefat striped" style="max-width:760px"><thead><tr><th><?php _e('Wenn IBAN / Name …','club-manager'); ?></th><th><?php _e('dann Kategorie','club-manager'); ?></th><th></th></tr></thead><tbody>
<?php foreach ( $rules as $r ): ?><tr><td><?php echo esc_html( $r->match_iban ?: $r->match_name ); ?></td><td><?php echo esc_html( $r->cname ); ?></td><td style="text-align:right"><?php $post( 'rule_del', [ 'id' => $r->id ] ); ?><button class="button-link" style="color:#b32d2e">✕</button></form></td></tr><?php endforeach; ?></tbody></table><?php endif; ?>
</div>

<?php elseif ( $tab === 'book' ): ?>
<?php
    $sum   = TB_Bank::year_summary( $year );
    $src_f = absint( $_GET['src'] ?? 0 );
    $norec = ! empty( $_GET['norec'] ) ? array_flip( TB_Bank::expenses_without_receipt( $year ) ) : null;   // nur Ausgaben ohne Beleg
    $list  = array_reverse( array_filter( $sum['rows'], fn( $r ) => ( ! $src_f || (int) $r->account_id === $src_f ) && ( $norec === null || isset( $norec[ (int) $r->id ] ) ) ) );
    $closed = TB_Bank::closed_years(); $is_closed = isset( $closed[ $year ] ); $corr = absint( $_GET['corr'] ?? 0 );
    $counts = TB_Bank::receipt_counts( wp_list_pluck( $list, 'id' ) );
    $years = range( (int) current_time( 'Y' ), (int) current_time( 'Y' ) - 6 );
?>
<form method="get" style="margin:12px 0"><input type="hidden" name="page" value="tennis-bank"><input type="hidden" name="tab" value="book">
    <?php _e('Jahr','club-manager'); ?> <select name="year" onchange="this.form.submit()"><?php foreach ( $years as $y ) echo '<option' . selected( $y, $year, false ) . '>' . $y . '</option>'; ?></select>
    <select name="src" onchange="this.form.submit()"><option value="">Alle Konten</option><?php foreach ( TB_Bank::accounts( true ) as $a ) echo '<option value="' . (int) $a->id . '"' . selected( $src_f, (int) $a->id, false ) . '>' . esc_html( $a->name ) . '</option>'; ?></select>
    <a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=tb_bank_export&year=' . $year ), 'tb_bank_export' ) ); ?>">⬇️ <?php _e('CSV','club-manager'); ?></a>
    <a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=tennis-cash-audit' ) ); ?>">🧾 <?php _e('Kassenprüfung','club-manager'); ?></a>
</form>
<?php if ( $norec !== null ): ?><div class="notice notice-info inline"><p><?php echo esc_html( sprintf( 'Gefiltert: %d Ausgabe(n) ohne Beleg.', count( $list ) ) ); ?> <a href="<?php echo esc_url( admin_url( 'admin.php?page=tennis-bank&tab=book&year=' . $year ) ); ?>"><?php _e('Filter aufheben','club-manager'); ?></a></p></div><?php endif; ?>
<?php if ( $sum['unassigned'] ): ?><div class="notice notice-warning inline"><p><?php echo esc_html( sprintf( '%d Bewegung(en) in %d sind noch nicht zugeordnet.', $sum['unassigned'], $year ) ); ?> <?php if ( $rw ): ?><a href="<?php echo esc_url( admin_url( 'admin.php?page=tennis-bank&tab=todo' ) ); ?>"><?php _e('Jetzt zuordnen','club-manager'); ?></a><?php endif; ?></p></div><?php endif; ?>

<?php if ( $is_closed ): $c = $closed[ $year ]; ?>
<div class="notice notice-info inline"><p>🔒 <strong><?php echo esc_html( sprintf( 'Jahr %d ist festgeschrieben', $year ) ); ?></strong> – <?php echo esc_html( sprintf( '%s von %s. Änderungen sind gesperrt; Korrekturen bitte als neue Buchung im laufenden Jahr.', date_i18n( 'd.m.Y H:i', strtotime( $c['at'] ) ), $c['by'] ) ); ?>
<?php if ( current_user_can( 'administrator' ) ) { $post( 'year_open', [ 'year' => $year ] ); ?> <input type="text" name="reason" placeholder="Begründung zum Wiederöffnen" required style="width:240px"> <button class="button button-small" onclick="return confirm('Jahr wirklich wieder öffnen? Das wird im Änderungsprotokoll festgehalten.')"><?php _e('Wieder öffnen','club-manager'); ?></button></form></p><?php } ?></div>
<?php elseif ( $rw && $year < (int) current_time( 'Y' ) ): ?>
<p><?php $post( 'year_close', [ 'year' => $year ] ); ?><button class="button" onclick="return confirm('<?php echo esc_js( sprintf( 'Jahr %d festschreiben? Danach sind Zuordnen, Löschen und Import für dieses Jahr gesperrt.', $year ) ); ?>')">🔒 <?php echo esc_html( sprintf( 'Jahr %d festschreiben (Jahresabschluss)', $year ) ); ?></button></form>
   <span class="description"><?php _e('Erst nach Zuordnung aller Bewegungen und am besten nach der Kassenprüfung. Exportiere vorher das Kassenbuch (CSV).','club-manager'); ?></span></p>
<?php endif; ?>

<div style="display:flex;gap:24px;flex-wrap:wrap;align-items:flex-start">
<table class="widefat striped" style="width:auto;min-width:520px"><thead><tr><th><?php echo esc_html( 'Konto ' . $year ); ?></th><th style="text-align:right">Anfang</th><th style="text-align:right">Einnahmen</th><th style="text-align:right">Ausgaben</th><th style="text-align:right">Ende</th></tr></thead><tbody>
<?php foreach ( $sum['accounts'] as $k => $a ): if ( ! $a['n'] && ! $a['open'] && ! isset( TB_Bank::accounts()[ $k ] ) ) continue; ?><tr><td><?php echo esc_html( $src_label( $k ) ); ?></td><td style="text-align:right"><?php echo esc_html( TB_Bank::money( $a['open'] ) ); ?></td><td style="text-align:right"><?php echo esc_html( TB_Bank::money( $a['in'] ) ); ?></td><td style="text-align:right"><?php echo esc_html( TB_Bank::money( abs( $a['out'] ) ) ); ?></td><td style="text-align:right"><strong><?php echo esc_html( TB_Bank::money( $a['end'] ) ); ?></strong></td></tr><?php endforeach; ?>
</tbody></table>
<table class="widefat striped" style="width:auto;min-width:420px"><thead><tr><th><?php _e('Einnahmen nach Art','club-manager'); ?></th><th style="text-align:right"><?php echo esc_html( TB_Bank::money( $sum['total_in'] ) ); ?></th></tr></thead><tbody>
<?php foreach ( $sum['groups']['in'] as $g => $v ): ?><tr><td><?php echo esc_html( $g ); ?></td><td style="text-align:right"><?php echo esc_html( TB_Bank::money( $v ) ); ?></td></tr><?php endforeach; if ( ! $sum['groups']['in'] ) echo '<tr><td colspan="2">—</td></tr>'; ?></tbody></table>
<table class="widefat striped" style="width:auto;min-width:420px"><thead><tr><th><?php _e('Ausgaben nach Art','club-manager'); ?></th><th style="text-align:right"><?php echo esc_html( TB_Bank::money( $sum['total_out'] ) ); ?></th></tr></thead><tbody>
<?php foreach ( $sum['groups']['out'] as $g => $v ): ?><tr><td><?php echo esc_html( $g ); ?></td><td style="text-align:right"><?php echo esc_html( TB_Bank::money( $v ) ); ?></td></tr><?php endforeach; if ( ! $sum['groups']['out'] ) echo '<tr><td colspan="2">—</td></tr>'; ?></tbody></table>
</div>
<p class="description"><?php _e('Ergebnis (Einnahmen − Ausgaben, ohne Umbuchungen):','club-manager'); ?> <strong><?php echo esc_html( TB_Bank::money( $sum['total_in'] - $sum['total_out'] ) ); ?></strong></p>
<?php if ( ! empty( $sum['spheres'] ) ) echo TB_Bank::spheres_html( $sum ); ?>

<?php if ( $rw ): ?><details style="background:#f9f9f9;border:1px solid #ddd;border-radius:6px;padding:12px 18px;margin:16px 0;max-width:1000px" <?php echo $corr ? 'open' : ''; ?>>
<summary style="cursor:pointer;font-weight:600">➕ <?php echo $corr ? esc_html( sprintf( 'Korrekturbuchung zu Buchung #%d', $corr ) ) : esc_html__( 'Buchung von Hand erfassen (z. B. Barkasse, Getränke bar)', 'club-manager' ); ?></summary>
<?php $post( 'add', $corr ? [ 'corrects' => $corr ] : [], true ); ?>
<p style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end">
    <label><?php _e('Datum','club-manager'); ?><br><input type="date" name="date" value="<?php echo esc_attr( current_time( 'Y-m-d' ) ); ?>" required></label>
    <label><?php _e('Konto','club-manager'); ?><br><select name="account"><?php echo $acc_options( TB_Bank::default_account( 'cash' )->id ?? 0 ); ?></select></label>
    <label><?php _e('Art','club-manager'); ?><br><select name="dir"><option value="in">Einnahme</option><option value="out">Ausgabe</option></select></label>
    <label><?php _e('Betrag (€)','club-manager'); ?><br><input type="text" name="amount" inputmode="decimal" placeholder="12,50" style="width:90px" required></label>
    <label><?php _e('Kategorie','club-manager'); ?><br><select name="category" required><option value="">—</option><?php echo $cat_options(); ?></select></label>
    <label><?php _e('Von / an','club-manager'); ?><br><input type="text" name="party" style="width:150px"></label>
    <label><?php _e('Verwendungszweck','club-manager'); ?><br><input type="text" name="purpose" style="width:200px" value="<?php echo $corr ? esc_attr( 'Korrektur zu #' . $corr ) : ''; ?>"></label>
    <label><?php _e('Beleg (Foto/PDF)','club-manager'); ?><br><input type="file" name="receipts[]" accept="image/*,.pdf" multiple></label>
    <button class="button button-primary"><?php _e('Speichern','club-manager'); ?></button>
</p></form></details><?php endif; ?>

<table class="widefat striped" style="max-width:1300px"><thead><tr><th>Datum</th><th>Konto</th><th>Gegenpartei / Zweck</th><th style="text-align:right">Betrag</th><th>Zuordnung</th><th>Beleg</th><th></th></tr></thead><tbody>
<?php foreach ( $list as $r ): ?><tr>
    <td style="white-space:nowrap"><?php echo esc_html( date_i18n( 'd.m.Y', strtotime( $r->tx_date ) ) ); ?></td>
    <td><?php echo esc_html( $src_label( $r->account_id ) ); ?></td>
    <td><strong><?php echo esc_html( $r->counterparty ?: '—' ); ?></strong><br><span style="color:#555;font-size:12px"><?php echo esc_html( mb_substr( (string) $r->purpose, 0, 140 ) ); ?></span></td>
    <td style="text-align:right"><?php echo $amount_html( (float) $r->amount ); ?></td>
    <td><?php echo $r->status === 'new' ? '<span style="color:#b32d2e">Nicht zugeordnet</span>' : esc_html( TB_Bank::group_label( $r ) ); ?></td>
    <td><?php echo ! empty( $counts[ (int) $r->id ] ) ? '📎 ' . (int) $counts[ (int) $r->id ] : '<span style="color:#999">—</span>'; ?></td>
    <td><a class="button button-small" href="<?php echo esc_url( admin_url( 'admin.php?page=tennis-bank&tab=tx&id=' . (int) $r->id ) ); ?>"><?php _e('Öffnen','club-manager'); ?></a></td>
</tr><?php endforeach; if ( ! $list ) echo '<tr><td colspan="7">Keine Buchungen in diesem Jahr.</td></tr>'; ?></tbody></table>

<?php elseif ( $tab === 'ai' ): ?>
<?php
    $pend = TB_Bank_AI::pending_list();
    $aipost = function ( $op, $fields = [] ) { echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline">'; wp_nonce_field( 'tb_bank_ai' ); echo '<input type="hidden" name="action" value="tb_bank_ai"><input type="hidden" name="op" value="' . esc_attr( $op ) . '">'; foreach ( $fields as $k => $v ) echo '<input type="hidden" name="' . esc_attr( $k ) . '" value="' . esc_attr( $v ) . '">'; };
?>
<div style="max-width:1000px">
<h2>🤖 <?php _e('Belege auslesen', 'club-manager'); ?></h2>
<?php if ( TB_Bank_AI::is_cloud() ): ?><div class="notice notice-warning inline"><p><?php printf( esc_html__('Der Beleg wird zur Auswertung an den KI-Dienst „%s“ übertragen. Bitte keine Belege mit privaten Daten Dritter hochladen (z. B. Auslagen von Mitgliedern mit Bankdaten), solange der Dienst nicht datenschutzgerecht eingerichtet und in der Datenschutzerklärung genannt ist.','club-manager'), esc_html( TB_Bank_AI::provider_name() ) ); ?></p></div>
<?php else: ?><p class="description">🔒 <?php printf( esc_html__('Die Auswertung läuft auf dem eigenen Server (%s); der Beleg verlässt den Verein nicht.','club-manager'), esc_html( TB_Bank_AI::provider_name() ) ); ?></p><?php endif; ?>
<?php $aipost( 'read' ); ?>
    <p style="background:#f9f9f9;border:1px solid #ddd;border-radius:8px;padding:12px 16px"><input type="file" name="receipt[]" multiple accept=".pdf,image/*" required>
    <button class="button button-primary" onclick="this.textContent='<?php echo esc_js( __('Wird ausgelesen …','club-manager') ); ?>'"><?php _e('Belege auslesen','club-manager'); ?></button><br>
    <span class="description"><?php _e('Foto oder PDF (bis 5 Dateien). Die KI schlägt Datum, Betrag, Aussteller und Kategorie vor; du prüfst alles, bevor eine Buchung entsteht. Ist die Zahlung schon im Kontoauszug, hängst du den Beleg dort an, statt eine zweite Buchung anzulegen.','club-manager'); ?></span></p>
</form>
<?php foreach ( $pend as $mid => $r ): $media = TB_Media::get( $mid ); ?>
<div style="border:1px solid #c3c4c7;border-radius:8px;padding:10px 16px;margin:14px 0;background:#fff">
    <h3 style="margin:4px 0">🧾 <?php echo esc_html( $r['name'] ); ?> <a class="button button-small" target="_blank" href="<?php echo esc_url( TB_Media::url( $mid ) ); ?>"><?php _e('Beleg ansehen','club-manager'); ?></a></h3>
    <?php if ( ! empty( $r['links'] ) ): ?>
    <div style="background:#eef7ff;border:1px solid #b6d4f5;border-radius:6px;padding:8px 12px;margin:6px 0"><strong>🔗 <?php _e('Passende Abbuchung im Kontoauszug','club-manager'); ?></strong>
        <?php foreach ( $r['links'] as $l ): ?><div style="margin-top:6px"><?php echo $l['best'] ? '⭐ ' : ''; ?><?php echo esc_html( date_i18n( 'd.m.Y', strtotime( $l['date'] ) ) . ' · ' . TB_Bank::money( $l['amount'] ) . ' · ' . $l['party'] . ' · ' . $l['purpose'] ); ?>
            <?php if ( $l['why'] ) echo '<br><span style="font-size:12px;color:#555">' . esc_html( $l['why'] ) . '</span>'; ?>
            <?php $aipost( 'attach', [ 'mid' => $mid, 'tx' => $l['id'] ] ); ?> <button class="button button-small<?php echo $l['best'] ? ' button-primary' : ''; ?>"><?php _e('Beleg hier anhängen','club-manager'); ?></button></form></div><?php endforeach; ?></div>
    <?php endif; ?>
    <?php $aipost( 'create', [ 'mid' => $mid ] ); ?>
    <table class="form-table" style="margin:0"><tr>
        <td><label><?php _e('Datum','club-manager'); ?><br><input type="date" name="date" value="<?php echo esc_attr( $r['date'] ); ?>" required></label></td>
        <td><label><?php _e('Art','club-manager'); ?><br><select name="dir"><option value="out" <?php selected( $r['direction'], 'expense' ); ?>><?php _e('Ausgabe','club-manager'); ?></option><option value="in" <?php selected( $r['direction'], 'income' ); ?>><?php _e('Einnahme','club-manager'); ?></option></select></label></td>
        <td><label><?php _e('Betrag (€)','club-manager'); ?><br><input type="text" name="amount" size="9" value="<?php echo esc_attr( $r['total'] !== null ? number_format( $r['total'], 2, ',', '' ) : '' ); ?>" required></label></td>
        <td><label><?php _e('Konto','club-manager'); ?><br><select name="account"><?php $dk = $r['paid'] === 'cash' ? 'cash' : 'bank'; $dacc = TB_Bank::default_account( $dk ); echo $acc_options( $dacc ? $dacc->id : 0 ); ?></select></label></td>
        <td><label><?php _e('Kategorie','club-manager'); ?><br><select name="category"><?php $o = $cat_options(); if ( $r['category'] ) $o = str_replace( 'value="' . (int) $r['category'] . '"', 'value="' . (int) $r['category'] . '" selected', $o ); echo $o; ?></select></label></td>
    </tr><tr>
        <td colspan="2"><label><?php _e('Aussteller / Gegenpartei','club-manager'); ?><br><input type="text" name="party" style="width:100%" value="<?php echo esc_attr( $r['vendor'] ); ?>"></label></td>
        <td colspan="3"><label><?php _e('Verwendungszweck','club-manager'); ?><br><input type="text" name="purpose" style="width:100%" value="<?php echo esc_attr( trim( $r['description'] . ( $r['invoice_no'] !== '' ? ' (Rechnung ' . $r['invoice_no'] . ')' : '' ) . ( $r['vat'] ? ' – MwSt. ' . implode( '/', array_map( fn( $v ) => rtrim( rtrim( number_format( $v, 1, ',', '' ), '0' ), ',' ) . ' %', $r['vat'] ) ) : '' ) ) ); ?>"></label></td>
    </tr></table>
    <p><button class="button button-primary"><?php _e('Als neue Buchung anlegen','club-manager'); ?></button> <span class="description"><?php _e('Nur wenn die Zahlung nicht im Kontoauszug auftaucht (z. B. Barauslage) – sonst oben anhängen.','club-manager'); ?></span></form>
    <?php $aipost( 'discard', [ 'mid' => $mid ] ); ?> <button class="button button-small button-link-delete"><?php _e('Verwerfen','club-manager'); ?></button></form></p>
</div>
<?php endforeach; ?>
<?php if ( ! $pend ): ?><p class="description"><?php _e('Keine ausgelesenen Belege offen. Nicht übernommene Belege werden nach einem Tag automatisch gelöscht.','club-manager'); ?></p><?php endif; ?>
</div>
<?php elseif ( $tab === 'tx' ): ?>
<?php
    $id = absint( $_GET['id'] ?? 0 ); $tx = TB_Bank::get( $id );
    if ( ! $tx ) { echo '<p>' . esc_html__( 'Buchung nicht gefunden.', 'club-manager' ) . '</p></div>'; return; }
    $sug = $tx->suggestion ? json_decode( $tx->suggestion, true ) : [];
    $person = sanitize_text_field( $_GET['person'] ?? '' ); $pid = strpos( $person, 'm:' ) === 0 ? (int) substr( $person, 2 ) : ( ! empty( $sug['member'] ) ? (int) $sug['member'] : 0 );
    $members = TB_Bank::member_options(); $donors = TB_Donations::get_donors();
    $recs = TB_Bank::receipts( $tx->id ); $locked = TB_Bank::is_locked( $tx->tx_date ); $corrs = TB_Bank::corrections( $tx->id );
    $person_select = function ( $name, $with_donors, $sel = '' ) use ( $members, $donors ) {
        $o = '<select name="' . esc_attr( $name ) . '"><option value="">— wählen —</option><optgroup label="Mitglieder">';
        foreach ( $members as $i => $l ) $o .= '<option value="m:' . $i . '"' . selected( $sel, 'm:' . $i, false ) . '>' . esc_html( $l ) . '</option>';
        $o .= '</optgroup>';
        if ( $with_donors && $donors ) { $o .= '<optgroup label="Spender">'; foreach ( $donors as $d ) $o .= '<option value="d:' . (int) $d->id . '">' . esc_html( TB_Donations::donor_label( $d ) ) . '</option>'; $o .= '</optgroup>'; }
        return $o . '</select>';
    };
?>
<p><a href="<?php echo esc_url( admin_url( 'admin.php?page=tennis-bank&tab=' . ( $tx->status === 'new' ? 'todo' : 'book' ) ) ); ?>">← <?php _e('Zurück','club-manager'); ?></a></p>
<div style="max-width:900px">
<table class="widefat" style="max-width:700px"><tbody>
    <tr><th style="width:150px"><?php _e('Datum','club-manager'); ?></th><td><?php echo esc_html( date_i18n( 'd.m.Y', strtotime( $tx->tx_date ) ) . ' · ' . $src_label( $tx->account_id ) ); ?></td></tr>
    <tr><th><?php _e('Betrag','club-manager'); ?></th><td><?php echo $amount_html( (float) $tx->amount ); ?></td></tr>
    <tr><th><?php _e('Gegenpartei','club-manager'); ?></th><td><?php echo esc_html( $tx->counterparty ?: '—' ); ?><?php if ( $tx->iban ) echo '<br><code>' . esc_html( $tx->iban ) . '</code>'; ?></td></tr>
    <tr><th><?php _e('Verwendungszweck','club-manager'); ?></th><td><?php echo esc_html( $tx->purpose ?: '—' ); ?></td></tr>
    <tr><th><?php _e('Zuordnung','club-manager'); ?></th><td><?php echo $tx->status === 'new' ? '<span style="color:#b32d2e">Nicht zugeordnet</span>' : '<strong>' . esc_html( TB_Bank::group_label( $tx ) ) . '</strong>' . ( $tx->note ? ' · ' . esc_html( $tx->note ) : '' ); ?></td></tr>
</tbody></table>

<?php if ( $locked ): ?>
    <div class="notice notice-info inline"><p>🔒 <?php echo esc_html( sprintf( 'Das Jahr %d ist festgeschrieben – diese Buchung ist gesperrt.', (int) substr( $tx->tx_date, 0, 4 ) ) ); ?>
        <?php if ( $rw ): ?><a class="button button-small" href="<?php echo esc_url( admin_url( 'admin.php?page=tennis-bank&tab=book&corr=' . (int) $tx->id ) ); ?>"><?php _e('Korrekturbuchung im laufenden Jahr','club-manager'); ?></a><?php endif; ?></p></div>
<?php elseif ( ! $rw ): ?>
<?php elseif ( $tx->status === 'new' ): ?>
    <h2><?php _e('Zuordnen', 'club-manager'); ?></h2>
    <?php if ( ! empty( $sug['hint'] ) ) echo '<p class="description">' . esc_html( $sug['hint'] ) . '</p>'; ?>
    <?php if ( $rw && $tx->status === 'new' && ( TB_Bank_AI::ready( 'bank_ai_category' ) || ( (float) $tx->amount > 0 && TB_Bank_AI::ready( 'bank_ai_unclear' ) ) ) ): ?>
    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline"><?php wp_nonce_field( 'tb_bank_ai' ); ?><input type="hidden" name="action" value="tb_bank_ai"><input type="hidden" name="op" value="suggest"><input type="hidden" name="id" value="<?php echo (int) $tx->id; ?>"><button class="button button-small">🤖 <?php _e('KI-Vorschlag holen','club-manager'); ?></button></form>
    <?php endif; ?>

    <?php if ( (float) $tx->amount > 0 ): ?>
    <div style="border:1px solid #ddd;border-radius:6px;padding:12px 16px;margin:10px 0">
        <strong>1. <?php _e('Offene Beiträge / Arbeitsstunden begleichen', 'club-manager'); ?></strong>
        <form method="get" style="margin:8px 0"><input type="hidden" name="page" value="tennis-bank"><input type="hidden" name="tab" value="tx"><input type="hidden" name="id" value="<?php echo (int) $tx->id; ?>">
            <?php echo str_replace( '<select ', '<select onchange="this.form.submit()" ', $person_select( 'person', false, $pid ? 'm:' . $pid : '' ) ); ?> <noscript><button class="button">OK</button></noscript>
            <span class="description"><?php _e('Mitglied wählen – bei Familien werden die Posten aller über den Zahler abgerechneten Mitglieder gezeigt.', 'club-manager'); ?></span></form>
        <?php if ( $pid ): $items = TB_Bank::open_items_for( $pid ); $pre = []; foreach ( (array) ( $sug['items'] ?? [] ) as [ $t, $i ] ) $pre[ $t . ':' . $i ] = true; ?>
            <?php if ( ! $items ): ?><p><?php _e('Keine offenen Posten.', 'club-manager'); ?></p><?php else: $post( 'assign', [ 'id' => $tx->id, 'how' => 'items', 'person' => 'm:' . $pid ] ); ?>
                <?php foreach ( $items as $it ): $k = $it['type'] . ':' . $it['id']; ?>
                <label style="display:block"><input type="checkbox" name="item[]" value="<?php echo esc_attr( $k ); ?>" <?php checked( isset( $pre[ $k ] ) ); ?>> <?php echo esc_html( ( $it['type'] === 'fee' ? 'Beitrag ' : ( $it['type'] === 'tab' ? 'Verzehr ' : ( $it['type'] === 'event' ? 'Veranstaltung ' : 'Arbeitsstunden ' ) ) ) . $it['year'] . ' – ' . $it['name'] . ' – ' . TB_Bank::money( $it['amount'] ) ); ?></label>
                <?php endforeach; ?>
                <p><label><input type="checkbox" name="allow_diff" value="1"> <?php _e('Auch buchen, wenn die Summe vom Zahlungsbetrag abweicht (Differenz klärst du selbst).', 'club-manager'); ?></label></p>
                <button class="button button-primary"><?php _e('Gewählte Posten als bezahlt buchen', 'club-manager'); ?></button></form>
            <?php endif; ?>
        <?php endif; ?>
    </div>
    <div style="border:1px solid #ddd;border-radius:6px;padding:12px 16px;margin:10px 0">
        <strong>2. <?php _e('Platzbuchung bezahlt', 'club-manager'); ?></strong>
        <?php $ob = TB_Bank::open_bookings(); if ( ! $ob ): ?><p class="description"><?php _e('Keine unbezahlten Buchungen.', 'club-manager'); ?></p><?php else: $post( 'assign', [ 'id' => $tx->id, 'how' => 'booking' ] ); ?>
        <p><select name="booking_id" required><option value="">— wählen —</option><?php foreach ( $ob as $b ) echo '<option value="' . (int) $b->id . '"' . selected( ! empty( $sug['id'] ) && $sug['type'] === 'booking' && (int) $sug['id'] === (int) $b->id, true, false ) . '>#' . (int) $b->id . ' · ' . esc_html( date_i18n( 'd.m.Y', strtotime( $b->booking_date ) ) . ' · ' . ( $b->member_name ?: $b->guest_name ?: '—' ) . ' · ' . TB_Bank::money( $b->total_price ) ) . '</option>'; ?></select>
        <button class="button"><?php _e('Als bezahlt buchen', 'club-manager'); ?></button></p></form><?php endif; ?>
    </div>
    <?php if ( TB_Modules::enabled( 'donations' ) ): ?>
    <div style="border:1px solid #ddd;border-radius:6px;padding:12px 16px;margin:10px 0">
        <strong>3. <?php _e('Spende', 'club-manager'); ?></strong>
        <?php $post( 'assign', [ 'id' => $tx->id, 'how' => 'donation' ] ); ?>
        <p><?php echo $person_select( 'person', true, $pid ? 'm:' . $pid : '' ); ?>
        <button class="button" name="note" value=""><?php _e('Als Spende erfassen', 'club-manager'); ?></button></p>
        <p class="description"><?php echo esc_html( 'Ohne Auswahl wird aus dem Namen „' . ( $tx->counterparty ?: '—' ) . '“ ein neuer Spender angelegt (Anschrift für die Zuwendungsbestätigung dann unter Spenden ergänzen).' ); ?></p></form>
    </div>
    <?php endif; ?>
    <?php endif; ?>

    <div style="border:1px solid #ddd;border-radius:6px;padding:12px 16px;margin:10px 0">
        <strong><?php echo (float) $tx->amount > 0 ? '4.' : '1.'; ?> <?php _e('Kategorie', 'club-manager'); ?></strong> <span class="description">(<?php _e('z. B. Getränke, Lieferant, Zuschuss, Umbuchung', 'club-manager'); ?>)</span>
        <?php $post( 'assign', [ 'id' => $tx->id, 'how' => 'category' ] ); ?>
        <p><select name="category" required><option value="">— wählen —</option><?php echo $cat_options( (float) $tx->amount > 0 ? 'in' : 'out' ); ?></select>
        <input type="text" name="note" placeholder="Notiz (optional)" style="width:220px">
        <button class="button button-primary"><?php _e('Zuordnen', 'club-manager'); ?></button></p>
        <p><label><input type="checkbox" name="remember" value="1" checked> <?php _e('Für künftige Zahlungen dieses Absenders/Empfängers merken', 'club-manager'); ?></label></p></form>
    </div>
    <p><?php $post( 'ignore', [ 'id' => $tx->id ] ); ?><input type="text" name="note" placeholder="Grund (optional)" style="width:220px"> <button class="button"><?php _e('Ignorieren (nicht buchen)', 'club-manager'); ?></button></form>
       <?php $post( 'delete', [ 'id' => $tx->id ] ); ?><button class="button-link" style="color:#b32d2e;margin-left:14px" onclick="return confirm('Diese Buchung löschen? Beim nächsten Import erscheint sie wieder.')"><?php _e('Löschen','club-manager'); ?></button></form></p>
<?php else: ?>
    <p><?php $post( 'undo', [ 'id' => $tx->id ] ); ?><button class="button" onclick="return confirm('Zuordnung lösen? Beiträge/Stunden/Buchungen werden wieder auf „offen“ gesetzt, eine angelegte Spende wird gelöscht.')">↩️ <?php _e('Zuordnung lösen', 'club-manager'); ?></button></form>
    <?php if ( $tx->match_type === 'category' ): $post( 'delete', [ 'id' => $tx->id ] ); ?><button class="button-link" style="color:#b32d2e;margin-left:14px" onclick="return confirm('Buchung löschen?')"><?php _e('Löschen','club-manager'); ?></button></form><?php endif; ?></p>
<?php endif; ?>

<?php if ( $corrs ): ?><p><strong><?php _e('Korrekturbuchungen:','club-manager'); ?></strong> <?php foreach ( $corrs as $c ) echo '<a href="' . esc_url( admin_url( 'admin.php?page=tennis-bank&tab=tx&id=' . (int) $c->id ) ) . '">#' . (int) $c->id . ' (' . esc_html( TB_Bank::money( $c->amount ) ) . ')</a> '; ?></p><?php endif; ?>
<?php if ( class_exists( 'TB_Budget' ) ) TB_Budget::tx_section( $tx, $rw, $locked ); ?>
<h2>📎 <?php _e('Belege', 'club-manager'); ?></h2>
<?php if ( $recs ): ?><ul style="list-style:none;margin:0 0 10px">
    <?php foreach ( $recs as $m ): ?><li style="margin:4px 0"><a href="<?php echo esc_url( TB_Media::url( $m->id ) ); ?>" target="_blank" rel="noopener">📄 <?php echo esc_html( $m->original_name ?: 'Beleg' ); ?></a>
        <?php if ( $rw && ! $locked ) { $post( 'detach', [ 'id' => $tx->id, 'media_id' => $m->id ] ); ?><button class="button-link" style="color:#b32d2e;margin-left:8px" onclick="return confirm('Beleg entfernen?')">✕</button></form><?php } ?></li><?php endforeach; ?></ul>
<?php else: ?><p class="description"><?php _e('Noch kein Beleg angehängt.', 'club-manager'); ?></p><?php endif; ?>
<?php if ( $rw ): ?><?php $post( 'attach', [ 'id' => $tx->id ], true ); ?><input type="file" name="receipts[]" accept="image/*,.pdf" multiple required> <button class="button"><?php _e('Beleg hochladen','club-manager'); ?></button> <span class="description"><?php _e('Foto oder PDF, je höchstens 10 MB. Gespeichert in einem geschützten Ordner, nur für Administratoren abrufbar.','club-manager'); ?></span></form><?php endif; ?>
</div>
<?php endif; ?>
</div>
