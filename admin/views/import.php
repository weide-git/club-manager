<?php
/**
 * Mitglieder-Import – Excel-Upload
 */
if ( ! defined('ABSPATH') ) exit;

$import_enabled = (bool) TB_Database::get_setting('tcrw_import_enabled', 1);
?>
<div class="wrap">
<h1>📥 <?php _e('Mitglieder-Import','club-manager'); ?></h1>

<?php if ( ! $import_enabled ) : ?>
<div class="notice notice-warning"><p>
    <strong><?php _e('Import-Modul ist deaktiviert.','club-manager'); ?></strong>
    <?php _e('Aktiviere es unten um wieder Daten importieren zu können.','club-manager'); ?>
</p></div>
<?php endif; ?>

<?php
// ── Import-Assistent (Excel/CSV mit eigener Spaltenzuordnung) ────────────────
$step  = sanitize_key( $_GET['step'] ?? '' ); $sess = $step ? TB_Import::session( $_GET['t'] ?? '' ) : null;
$wbox  = 'background:#fff;border:1px solid #ddd;border-radius:8px;padding:20px;max-width:1000px;margin-top:16px';
if ( ! empty( $_GET['error'] ) ) echo '<div class="notice notice-error"><p>' . esc_html( wp_unslash( rawurldecode( $_GET['error'] ) ) ) . '</p></div>';
if ( ! empty( $_GET['updated'] ) && ! empty( $_GET['msg'] ) ) echo '<div class="notice notice-success"><p><strong>' . esc_html( wp_unslash( rawurldecode( $_GET['msg'] ) ) ) . '</strong></p></div>';
if ( ! empty( $_GET['result'] ) && ( $res_errs = get_transient( 'tb_imp_result_' . get_current_user_id() ) ) && ! empty( $res_errs['errors'] ) ) {
    echo '<div class="notice notice-warning"><p><strong>' . esc_html__( 'Hinweise zum Import:', 'club-manager' ) . '</strong></p><ul style="list-style:disc;margin-left:20px">';
    foreach ( array_slice( $res_errs['errors'], 0, 30 ) as $er ) echo '<li>' . esc_html( $er ) . '</li>';
    if ( count( $res_errs['errors'] ) > 30 ) echo '<li>… ' . esc_html( sprintf( '%d weitere', count( $res_errs['errors'] ) - 30 ) ) . '</li>';
    echo '</ul></div>';
}
$wfield = function ( $name, $sel = '' ) { $o = '<select name="' . esc_attr( $name ) . '"><option value="">' . esc_html__( '– nicht importieren –', 'club-manager' ) . '</option>'; foreach ( TB_Import::FIELDS as $k => $d ) $o .= '<option value="' . esc_attr( $k ) . '"' . selected( $sel, $k, false ) . '>' . esc_html( $d[0] . ( in_array( $k, TB_Import::REQUIRED, true ) ? ' *' : '' ) ) . '</option>'; return $o . '</select>'; };
if ( $import_enabled && $step === 'map' && $sess ):
    $raw = TB_Members::read_raw( $sess['file'], $sess['ext'] ); $guess = is_wp_error( $raw ) ? [] : TB_Import::guess( $raw['headers'] );
    $prev = is_wp_error( $raw ) ? [] : array_slice( $raw['rows'], 0, 3 ); ?>
<div style="<?php echo $wbox; ?>">
  <h2 style="margin-top:0">📋 <?php _e( 'Schritt 2 von 3: Spalten zuordnen', 'club-manager' ); ?></h2>
  <p><?php echo esc_html( sprintf( 'Datei „%s“: %d Zeilen. Der Club Manager hat die Spalten vorsortiert. Prüfe die Auswahl und stelle sie bei Bedarf um. Mit * markierte Felder sind Pflicht.', $sess['name'], is_wp_error( $raw ) ? 0 : count( $raw['rows'] ) ) ); ?></p>
  <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><?php wp_nonce_field( 'tb_import_wizard' ); ?>
    <input type="hidden" name="action" value="tb_import_map"><input type="hidden" name="t" value="<?php echo esc_attr( $sess['token'] ); ?>">
    <table class="widefat striped" style="max-width:960px"><thead><tr><th><?php _e( 'Spalte in der Datei', 'club-manager' ); ?></th><th><?php _e( 'Beispiele', 'club-manager' ); ?></th><th><?php _e( 'Ins Mitglieder-Feld', 'club-manager' ); ?></th></tr></thead><tbody>
    <?php foreach ( $raw['headers'] as $i => $h ): $ex = []; foreach ( $prev as $r ) { $v = trim( (string) ( $r[ $h ] ?? '' ) ); if ( $v !== '' ) $ex[] = $v; } ?>
      <tr><td><strong><?php echo esc_html( $h !== '' ? $h : '(ohne Überschrift)' ); ?></strong></td><td style="color:#555"><?php echo esc_html( mb_strimwidth( implode( ' · ', $ex ), 0, 90, '…' ) ); ?></td><td><?php echo $wfield( 'col[' . (int) $i . ']', $guess[ $h ] ?? '' ); ?></td></tr>
    <?php endforeach; ?></tbody></table>
    <h3><?php _e( 'Optionen', 'club-manager' ); ?></h3>
    <p><label><input type="radio" name="import_mode" value="update" checked> <strong><?php _e( 'Aktualisieren + Neu anlegen', 'club-manager' ); ?></strong></label> <span class="description"><?php _e( '– vorhandene Mitglieder werden über Name + Geburtsdatum erkannt und ergänzt, neue angelegt. Niemand wird gelöscht.', 'club-manager' ); ?></span><br>
       <label><input type="radio" name="import_mode" value="update_only"> <?php _e( 'Nur aktualisieren (keine neuen anlegen)', 'club-manager' ); ?></label><br>
       <label><input type="radio" name="import_mode" value="new_only"> <?php _e( 'Nur neue anlegen (vorhandene überspringen)', 'club-manager' ); ?></label></p>
    <p><label><input type="checkbox" name="import_fees" value="1" checked> <?php _e( 'Jahresbeitrag anlegen/aktualisieren (falls Beitragsspalte zugeordnet)', 'club-manager' ); ?></label><br>
       <label><input type="checkbox" name="import_workhours" value="1" checked> <?php _e( 'Arbeitsstunden übernehmen (falls Spalte zugeordnet)', 'club-manager' ); ?></label></p>
    <p><button class="button button-primary"><?php _e( 'Weiter', 'club-manager' ); ?></button></p>
  </form>
  <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:6px"><?php wp_nonce_field( 'tb_import_wizard' ); ?><input type="hidden" name="action" value="tb_import_cancel"><input type="hidden" name="t" value="<?php echo esc_attr( $sess['token'] ); ?>"><button class="button-link" style="color:#b32d2e"><?php _e( 'Abbrechen und Datei löschen', 'club-manager' ); ?></button></form>
</div>
<?php elseif ( $import_enabled && $step === 'check' && $sess && ! empty( $sess['map'] ) ):
    $raw = TB_Members::read_raw( $sess['file'], $sess['ext'] ); $mapped = is_wp_error( $raw ) ? [] : TB_Members::map_rows( $raw['rows'], $sess['map'] );
    $vals = TB_Import::membership_values( $sess );
    global $wpdb; $cats = (array) $wpdb->get_results( "SELECT id, name FROM {$wpdb->prefix}tb_member_categories ORDER BY sort_order, name" );
    $cols = array_values( array_unique( array_values( $sess['map']['columns'] ) ) ); ?>
<div style="<?php echo $wbox; ?>">
  <h2 style="margin-top:0">✅ <?php _e( 'Schritt 3 von 3: Kontrolle', 'club-manager' ); ?></h2>
  <p><?php echo esc_html( sprintf( '%d von %d Zeilen haben Vor- und Nachname und werden verarbeitet. So würden die ersten Zeilen übernommen:', count( $mapped ), is_wp_error( $raw ) ? 0 : count( $raw['rows'] ) ) ); ?></p>
  <div style="overflow-x:auto"><table class="widefat striped"><thead><tr><?php foreach ( $cols as $c ) echo '<th>' . esc_html( TB_Import::FIELDS[ $c ][0] ) . '</th>'; ?></tr></thead><tbody>
  <?php foreach ( array_slice( $mapped, 0, 5 ) as $r ): echo '<tr>'; foreach ( $cols as $c ) { $v = (string) ( $r[ $c ] ?? '' ); if ( in_array( $c, [ 'iban', 'bic', 'account_holder', 'sepa_mandate' ], true ) && $v !== '' ) $v = '••••' . substr( $v, -4 ); echo '<td>' . esc_html( mb_strimwidth( $v, 0, 40, '…' ) ) . '</td>'; } echo '</tr>'; endforeach; ?>
  </tbody></table></div>
  <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><?php wp_nonce_field( 'tb_import_wizard' ); ?>
    <input type="hidden" name="action" value="tb_import_run"><input type="hidden" name="t" value="<?php echo esc_attr( $sess['token'] ); ?>">
    <?php if ( $vals ): ?><h3><?php _e( 'Mitgliedsarten zuordnen', 'club-manager' ); ?></h3>
    <p class="description"><?php _e( 'Welche Mitgliedsart (Beitragsgruppe) im Club Manager gehört zu den Werten in deiner Datei? Ohne Zuordnung wird das Mitglied ohne Mitgliedsart angelegt, die Art kannst du später im Mitglied nachtragen.', 'club-manager' ); ?></p>
    <table class="widefat striped" style="max-width:640px"><thead><tr><th><?php _e( 'Wert in der Datei', 'club-manager' ); ?></th><th><?php _e( 'Mitgliedsart im Club Manager', 'club-manager' ); ?></th></tr></thead><tbody>
    <?php foreach ( $vals as $i => $v ): $pre = 0; foreach ( $cats as $c ) if ( mb_strtolower( $c->name ) === mb_strtolower( $v ) ) { $pre = (int) $c->id; break; } ?>
      <tr><td><?php echo esc_html( $v ); ?></td><td><select name="cat[<?php echo (int) $i; ?>]"><option value="0"><?php _e( '– keine –', 'club-manager' ); ?></option><?php foreach ( $cats as $c ) echo '<option value="' . (int) $c->id . '"' . selected( $pre, (int) $c->id, false ) . '>' . esc_html( $c->name ) . '</option>'; ?></select></td></tr>
    <?php endforeach; ?></tbody></table><?php endif; ?>
    <p style="margin-top:16px"><button class="button button-primary" onclick="return confirm('Import jetzt starten? Bitte vorher ein Backup der Datenbank anlegen, falls noch nicht geschehen.')"><?php _e( 'Import starten', 'club-manager' ); ?></button>
    <a class="button" href="<?php echo esc_url( add_query_arg( [ 'page' => 'tennis-import', 'step' => 'map', 't' => $sess['token'] ], admin_url( 'admin.php' ) ) ); ?>"><?php _e( 'Zurück', 'club-manager' ); ?></a></p>
  </form>
</div>
<?php elseif ( $import_enabled ): ?>
<div style="<?php echo $wbox; ?>">
  <h2 style="margin-top:0">🧭 <?php _e( 'Mitglieder importieren (Assistent)', 'club-manager' ); ?></h2>
  <p style="color:#555;font-size:13px;max-width:760px"><?php _e( 'Lade eine Mitgliederliste als Excel-Datei (.xlsx) oder CSV hoch. Im nächsten Schritt ordnest du die Spalten deiner Datei den Feldern des Club Managers zu, das funktioniert mit jeder beliebigen Spaltenreihenfolge und -benennung. Es wird nichts gelöscht; vorhandene Mitglieder werden über Name + Geburtsdatum erkannt. Bitte vorher ein Backup der Datenbank anlegen.', 'club-manager' ); ?></p>
  <form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><?php wp_nonce_field( 'tb_import_wizard' ); ?>
    <input type="hidden" name="action" value="tb_import_upload">
    <input type="file" name="import_file" accept=".xlsx,.csv" required> <button class="button button-primary"><?php _e( 'Hochladen und weiter', 'club-manager' ); ?></button>
  </form>
  <p class="description"><?php _e( 'Die Datei wird nur zwischengespeichert und nach dem Import oder Abbruch gelöscht. Die erste Zeile muss die Spaltenüberschriften enthalten.', 'club-manager' ); ?></p>
</div>
<?php endif; ?>

<?php if ( ! $step ): ?>
<div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;max-width:1000px;margin-top:16px">

<!-- ── Excel-Upload ──────────────────────────────────────── -->
<div style="background:#fff;border:1px solid #ddd;border-radius:8px;padding:20px">
    <h2 style="margin-top:0">📂 Excel hochladen &amp; importieren</h2>
    <p style="color:#555;font-size:13px">
        Lade eine aktualisierte <code>Mitgliederliste.xlsx</code> hoch.<br>
        Vorhandene Mitglieder werden <strong>aktualisiert</strong> (per Name+Geburtsdatum),
        neue werden <strong>angelegt</strong>. Niemand wird gelöscht.
    </p>

    <?php if ( $import_enabled ) : ?>
    <form method="post" enctype="multipart/form-data" action="<?php echo admin_url('admin-post.php'); ?>">
        <?php wp_nonce_field('tb_excel_import'); ?>
        <input type="hidden" name="action" value="tb_excel_import">
        <table class="form-table" style="margin:0">
            <tr>
                <th style="width:120px"><?php _e('Excel-Datei','club-manager'); ?></th>
                <td><input type="file" name="excel_file" accept=".xlsx,.xls" required></td>
            </tr>
            <tr>
                <th><?php _e('Modus','club-manager'); ?></th>
                <td>
                    <label style="display:block;margin-bottom:6px">
                        <input type="radio" name="import_mode" value="update" checked>
                        <strong><?php _e('Aktualisieren + Neu anlegen','club-manager'); ?></strong><br>
                        <span style="color:#6b7280;font-size:12px"><?php _e('Vorhandene Mitglieder werden gematcht und aktualisiert.','club-manager'); ?></span>
                    </label>
                    <label style="display:block;margin-bottom:6px">
                        <input type="radio" name="import_mode" value="update_only">
                        <strong><?php _e('Nur aktualisieren','club-manager'); ?></strong><br>
                        <span style="color:#6b7280;font-size:12px"><?php _e('Kein Treffer = Zeile wird übersprungen, es wird nichts Neues angelegt. Empfohlen für schmale Patch-Dateien, die nur einzelne Felder nachtragen (z.B. nur Geschlecht oder nur Bankdaten).','club-manager'); ?></span>
                    </label>
                    <label style="display:block">
                        <input type="radio" name="import_mode" value="new_only">
                        <strong><?php _e('Nur neue anlegen','club-manager'); ?></strong><br>
                        <span style="color:#6b7280;font-size:12px"><?php _e('Vorhandene werden übersprungen.','club-manager'); ?></span>
                    </label>
                </td>
            </tr>
            <tr>
                <th><?php _e('Beiträge','club-manager'); ?></th>
                <td><label><input type="checkbox" name="import_fees" value="1" checked>
                    <?php _e('Jahresbeiträge anlegen/aktualisieren','club-manager'); ?></label></td>
            </tr>
            <tr>
                <th><?php _e('Arbeitsstunden','club-manager'); ?></th>
                <td><label><input type="checkbox" name="import_workhours" value="1" checked>
                    <?php _e('Arbeitsstunden übernehmen','club-manager'); ?></label></td>
            </tr>
        </table>
        <p style="margin-top:14px">
            <?php submit_button(__('Excel jetzt importieren','club-manager'),'primary','submit',false); ?>
        </p>
    </form>
    <?php else : ?>
    <p style="color:#b32d2e;margin-top:12px"><?php _e('Import ist deaktiviert – bitte unten aktivieren.','club-manager'); ?></p>
    <?php endif; ?>
</div>

<!-- ── Rechte Seite ───────────────────────────────────────── -->
<div style="display:flex;flex-direction:column;gap:16px">

    <!-- Aktivieren/Deaktivieren -->
    <div style="background:#fff;border:1px solid #ddd;border-radius:8px;padding:20px">
        <h3 style="margin-top:0">⚙️ <?php _e('Import-Modul','club-manager'); ?></h3>
        <p style="color:#555;font-size:13px">
            <?php _e('Nach erfolgreichem Import kannst du das Modul sperren. Das Menü bleibt bestehen, Imports werden aber geblockt.','club-manager'); ?>
        </p>
        <form method="post" action="<?php echo admin_url('admin-post.php'); ?>">
            <?php wp_nonce_field('tb_toggle_import'); ?>
            <input type="hidden" name="action"  value="tb_toggle_import">
            <input type="hidden" name="enabled" value="<?php echo $import_enabled ? '0' : '1'; ?>">
            <button type="submit" class="button <?php echo $import_enabled ? 'button-link-delete' : 'button-primary'; ?>">
                <?php echo $import_enabled
                    ? '🔒 ' . __('Import-Modul deaktivieren','club-manager')
                    : '🔓 ' . __('Import-Modul aktivieren','club-manager'); ?>
            </button>
        </form>
    </div>

</div>
</div><!-- /grid -->
<?php endif; // ! $step ?>

<?php if ( $import_enabled ) : ?>

<?php endif; ?>
</div>
