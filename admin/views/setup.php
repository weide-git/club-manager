<?php
if ( ! defined('ABSPATH') ) exit;
if ( ! current_user_can( 'administrator' ) ) wp_die( esc_html__( 'Keine Berechtigung.', 'club-manager' ) );
global $wpdb;
$step  = max( 1, min( 6, absint( $_GET['step'] ?? 1 ) ) );
$steps = TB_Setup::STEPS; $set = fn( $k, $d = '' ) => TB_Database::get_setting( $k, $d );
$box   = 'background:#fff;border:1px solid #dcdcde;border-radius:8px;padding:18px 22px;max-width:820px';
$btn   = function ( $op, $label, $cls = 'button' ) use ( $step ) { return '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline">' . wp_nonce_field( 'tb_setup', '_wpnonce', true, false ) . '<input type="hidden" name="action" value="tb_setup"><input type="hidden" name="step" value="' . (int) $step . '"><input type="hidden" name="op" value="' . esc_attr( $op ) . '"><button class="' . esc_attr( $cls ) . '">' . esc_html( $label ) . '</button></form> '; };
$open  = function () use ( $step ) { echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">'; wp_nonce_field( 'tb_setup' ); echo '<input type="hidden" name="action" value="tb_setup"><input type="hidden" name="step" value="' . (int) $step . '"><input type="hidden" name="op" value="save">'; };
?>
<div class="wrap tb-admin">
<h1>🧭 <?php _e( 'Einrichtungsassistent', 'club-manager' ); ?></h1>
<p style="max-width:820px;color:#50575e"><?php printf( esc_html__( 'Schritt %1$d von %2$d: %3$s', 'club-manager' ), $step, count( $steps ), esc_html( $steps[ $step ] ) ); ?>
  &nbsp;·&nbsp; <?php foreach ( $steps as $n => $t ) echo '<span style="display:inline-block;width:10px;height:10px;border-radius:50%;margin-right:4px;background:' . ( $n < $step ? '#00a32a' : ( $n === $step ? '#2271b1' : '#c3c4c7' ) ) . '"></span>'; ?></p>
<?php if ( ! empty( $_GET['saved'] ) ): ?><div class="notice notice-success is-dismissible"><p><?php _e( 'Gespeichert.', 'club-manager' ); ?></p></div><?php endif; ?>
<?php if ( ! empty( $_GET['err'] ) ): ?><div class="notice notice-error"><p><?php echo esc_html( wp_unslash( rawurldecode( $_GET['err'] ) ) ); ?></p></div><?php endif; ?>
<?php if ( ! empty( $_GET['mailok'] ) ): ?><div class="notice notice-success"><p><?php echo esc_html( sprintf( 'Test-E-Mail wurde an %s gesendet. Bitte Postfach (und Spam) prüfen.', wp_unslash( rawurldecode( $_GET['to'] ?? '' ) ) ) ); ?></p></div><?php endif; ?>
<?php if ( ! empty( $_GET['mailerr'] ) ): ?><div class="notice notice-error"><p><?php _e( 'Die Test-E-Mail konnte nicht gesendet werden. Bitte die Mail-Einstellungen der Website prüfen.', 'club-manager' ); ?></p></div><?php endif; ?>

<div style="<?php echo $box; ?>">
<?php if ( $step === 1 ): $open(); ?>
  <h2 style="margin-top:0"><?php _e( 'Wie heißt euer Verein?', 'club-manager' ); ?></h2>
  <p><label><strong><?php _e( 'Vereinsname', 'club-manager' ); ?></strong><br><input type="text" name="club_name" class="regular-text" value="<?php echo esc_attr( $set( 'club_name', get_bloginfo( 'name' ) ) ); ?>"></label></p>
  <p><label><strong><?php _e( 'Name für Ausdrucke und Schreiben', 'club-manager' ); ?></strong> <span class="description"><?php _e( '(freiwillig, z. B. mit „e. V.“)', 'club-manager' ); ?></span><br><input type="text" name="club_print_name" class="regular-text" value="<?php echo esc_attr( $set( 'club_print_name', '' ) ); ?>"></label></p>
  <p class="description"><?php _e( 'Ein Logo für Ausdrucke kannst du später unter Einstellungen → Verein hochladen.', 'club-manager' ); ?></p>
  <p><button class="button button-primary"><?php _e( 'Speichern und weiter', 'club-manager' ); ?></button> </form> <?php echo $btn( 'skip', __( 'Überspringen', 'club-manager' ) ); ?></p>

<?php elseif ( $step === 2 ): $open(); ?>
  <h2 style="margin-top:0"><?php _e( 'Wofür nutzt ihr den Club Manager?', 'club-manager' ); ?></h2>
  <p class="description"><?php _e( 'Nur das Angekreuzte wird eingeschaltet. Du kannst das jederzeit unter Verwaltung → Module ändern. Weitere Bausteine (Spenden, Inventar, Wirtschaftsplan …) findest du dort ebenfalls.', 'club-manager' ); ?></p>
  <?php foreach ( TB_Setup::MODULES as $k => $m ): ?>
    <p style="margin:8px 0"><label><input type="checkbox" name="module_<?php echo esc_attr( $k ); ?>" value="1" <?php checked( TB_Modules::flag( $k ) ); ?>> <strong><?php echo esc_html( $m[0] ); ?></strong><br><span class="description" style="margin-left:24px"><?php echo esc_html( $m[1] ); ?></span></label></p>
  <?php endforeach; ?>
  <p><button class="button button-primary"><?php _e( 'Speichern und weiter', 'club-manager' ); ?></button> </form> <?php echo $btn( 'back', __( 'Zurück', 'club-manager' ) ) . $btn( 'skip', __( 'Überspringen', 'club-manager' ) ); ?></p>

<?php elseif ( $step === 3 ): ?>
  <h2 style="margin-top:0"><?php _e( 'Plätze und Buchungszeiten', 'club-manager' ); ?></h2>
  <?php if ( ! TB_Modules::enabled( 'booking' ) ): ?><p><?php _e( 'Die Platzbuchung ist nicht eingeschaltet.', 'club-manager' ); ?> <a href="<?php echo esc_url( TB_Setup::url( 2 ) ); ?>"><?php _e( 'Zurück zur Auswahl', 'club-manager' ); ?></a></p>
  <?php else: $nc = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}tb_courts WHERE is_active = 1" ); $open(); ?>
  <p><?php echo esc_html( sprintf( _n( 'Es ist %d Platz angelegt.', 'Es sind %d Plätze angelegt.', $nc, 'club-manager' ), $nc ) ); ?> <a href="<?php echo esc_url( admin_url( 'admin.php?page=tennis-courts' ) ); ?>" target="_blank"><?php _e( 'Plätze bearbeiten (neues Fenster)', 'club-manager' ); ?></a></p>
  <table class="form-table" style="margin-top:0">
    <tr><th><?php _e( 'Öffnungszeit', 'club-manager' ); ?></th><td><input type="time" name="open_time" value="<?php echo esc_attr( $set( 'open_time', '08:00' ) ); ?>"></td></tr>
    <tr><th><?php _e( 'Schließzeit', 'club-manager' ); ?></th><td><input type="time" name="close_time" value="<?php echo esc_attr( $set( 'close_time', '22:00' ) ); ?>"></td></tr>
    <tr><th><?php _e( 'Dauer eines Buchungsslots', 'club-manager' ); ?></th><td><select name="slot_duration"><?php foreach ( [ 30, 60, 90, 120 ] as $d ) echo '<option value="' . $d . '"' . selected( (int) $set( 'slot_duration', 60 ), $d, false ) . '>' . $d . ' Min.</option>'; ?></select></td></tr>
    <tr><th><?php _e( 'Buchung im Voraus (Tage)', 'club-manager' ); ?></th><td><input type="number" name="max_advance_days" min="1" max="365" class="small-text" value="<?php echo esc_attr( $set( 'max_advance_days', 14 ) ); ?>"></td></tr>
  </table>
  <p><button class="button button-primary"><?php _e( 'Speichern und weiter', 'club-manager' ); ?></button> </form> <?php echo $btn( 'back', __( 'Zurück', 'club-manager' ) ) . $btn( 'skip', __( 'Überspringen', 'club-manager' ) ); ?></p>
  <?php endif; ?>

<?php elseif ( $step === 4 ): ?>
  <h2 style="margin-top:0"><?php _e( 'Mitglieder und Beiträge', 'club-manager' ); ?></h2>
  <?php $cats = (array) $wpdb->get_results( "SELECT name, annual_fee FROM {$wpdb->prefix}tb_member_categories WHERE is_active = 1 ORDER BY sort_order, name" ); ?>
  <p><?php _e( 'Mitgliedsarten bestimmen den Jahresbeitrag. Beim Anlegen der Installation sind Beispiele eingetragen. Bitte passe sie an euren Verein an.', 'club-manager' ); ?></p>
  <?php if ( $cats ): ?><table class="widefat striped" style="max-width:520px"><thead><tr><th><?php _e( 'Mitgliedsart', 'club-manager' ); ?></th><th style="text-align:right"><?php _e( 'Jahresbeitrag', 'club-manager' ); ?></th></tr></thead><tbody>
    <?php foreach ( $cats as $c ) echo '<tr><td>' . esc_html( $c->name ) . '</td><td style="text-align:right">' . esc_html( number_format_i18n( (float) $c->annual_fee, 2 ) ) . ' €</td></tr>'; ?></tbody></table><?php endif; ?>
  <p><a class="button" target="_blank" href="<?php echo esc_url( admin_url( 'admin.php?page=tennis-member-settings' ) ); ?>"><?php _e( 'Mitgliedsarten bearbeiten', 'club-manager' ); ?></a>
     <a class="button" target="_blank" href="<?php echo esc_url( admin_url( 'admin.php?page=tennis-import' ) ); ?>"><?php _e( 'Mitglieder importieren (Assistent)', 'club-manager' ); ?></a></p>
  <p class="description"><?php _e( 'Die Links öffnen in einem neuen Fenster. Danach geht es hier weiter.', 'club-manager' ); ?></p>
  <p><?php echo $btn( 'skip', __( 'Weiter', 'club-manager' ), 'button button-primary' ) . $btn( 'back', __( 'Zurück', 'club-manager' ) ); ?></p>

<?php elseif ( $step === 5 ): $open(); $fees = TB_Modules::enabled( 'fees' ); ?>
  <h2 style="margin-top:0"><?php _e( 'SEPA und E-Mail', 'club-manager' ); ?></h2>
  <?php if ( $fees ): ?>
  <h3><?php _e( 'Lastschrift (Gläubigerangaben des Vereins)', 'club-manager' ); ?></h3>
  <p class="description"><?php _e( 'Die Gläubiger-Identifikationsnummer beantragst du bei der Bundesbank. Ohne diese Angaben lehnt die Bank Lastschriftdateien ab. Du kannst alles später ergänzen.', 'club-manager' ); ?></p>
  <table class="form-table" style="margin-top:0">
    <tr><th><?php _e( 'Name des Vereins (Zahlungsempfänger)', 'club-manager' ); ?></th><td><input type="text" name="sepa_creditor_name" class="regular-text" value="<?php echo esc_attr( $set( 'sepa_creditor_name', $set( 'club_name', '' ) ) ); ?>"></td></tr>
    <tr><th><?php _e( 'Gläubiger-ID', 'club-manager' ); ?></th><td><input type="text" name="sepa_creditor_id" class="regular-text" placeholder="DE98ZZZ09999999999" value="<?php echo esc_attr( $set( 'sepa_creditor_id', '' ) ); ?>"></td></tr>
    <tr><th>IBAN</th><td><input type="text" name="sepa_creditor_iban" class="regular-text" value="<?php echo esc_attr( $set( 'sepa_creditor_iban', '' ) ); ?>" autocomplete="off"></td></tr>
    <tr><th>BIC</th><td><input type="text" name="sepa_creditor_bic" maxlength="11" style="width:140px" value="<?php echo esc_attr( $set( 'sepa_creditor_bic', '' ) ); ?>"></td></tr>
  </table><?php endif; ?>
  <h3><?php _e( 'E-Mail-Absender', 'club-manager' ); ?></h3>
  <table class="form-table" style="margin-top:0">
    <tr><th><?php _e( 'Absenderadresse', 'club-manager' ); ?></th><td><input type="email" name="bulk_email_from" class="regular-text" value="<?php echo esc_attr( $set( 'bulk_email_from', get_option( 'admin_email', '' ) ) ); ?>"></td></tr>
    <tr><th><?php _e( 'Antworten gehen an', 'club-manager' ); ?></th><td><input type="email" name="bulk_email_reply_to" class="regular-text" value="<?php echo esc_attr( $set( 'bulk_email_reply_to', get_option( 'admin_email', '' ) ) ); ?>"></td></tr>
  </table>
  <p><button class="button button-primary"><?php _e( 'Speichern und weiter', 'club-manager' ); ?></button> </form> <?php echo $btn( 'testmail', __( 'Test-E-Mail an mich senden', 'club-manager' ) ) . $btn( 'back', __( 'Zurück', 'club-manager' ) ) . $btn( 'skip', __( 'Überspringen', 'club-manager' ) ); ?></p>

<?php else: ?>
  <h2 style="margin-top:0"><?php _e( 'Zusammenfassung', 'club-manager' ); ?></h2>
  <table class="widefat striped" style="max-width:680px"><tbody>
  <?php foreach ( TB_Setup::checklist() as $row ): ?>
    <tr><td style="width:28px"><?php echo $row[1] ? '<span style="color:#00a32a">✔</span>' : '<span style="color:#b32d2e">○</span>'; ?></td><td><?php echo esc_html( $row[0] ); ?></td><td style="text-align:right"><?php if ( ! $row[1] ) echo '<a href="' . esc_url( $row[2] ) . '">' . esc_html__( 'Jetzt erledigen', 'club-manager' ) . '</a>'; ?></td></tr>
  <?php endforeach; ?></tbody></table>
  <p class="description"><?php _e( 'Offene Punkte kannst du jederzeit später erledigen. Eine Schritt-für-Schritt-Hilfe findest du im Handbuch unter „Einrichtung: Checkliste“.', 'club-manager' ); ?></p>
  <p><?php echo $btn( 'finish', __( 'Assistent beenden', 'club-manager' ), 'button button-primary' ) . $btn( 'back', __( 'Zurück', 'club-manager' ) ); ?></p>
<?php endif; ?>
</div>

<p style="max-width:820px;margin-top:14px">
  <a href="<?php echo esc_url( admin_url( 'admin.php?page=tennis-dashboard' ) ); ?>"><?php _e( 'Später fortsetzen', 'club-manager' ); ?></a>
  &nbsp;·&nbsp; <?php echo $btn( 'dismiss', __( 'Assistent nicht mehr anzeigen', 'club-manager' ), 'button-link' ); ?>
</p>
</div>
