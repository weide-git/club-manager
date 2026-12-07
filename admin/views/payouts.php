<?php
if ( ! defined('ABSPATH') ) exit;
if ( ! TB_Payouts::can() ) wp_die( esc_html__( 'Keine Berechtigung.', 'club-manager' ) );
$open = TB_Payouts::rows( 'open' ); $done = TB_Payouts::rows( 'exported' ); $probs = TB_Payouts::club_problems();
$members = TB_Modules::enabled( 'members' ) ? TB_Members::get_list( [ 'status' => 'active', 'limit' => 9999 ] ) : [];
$money = fn( $v ) => esc_html( number_format_i18n( (float) $v, 2 ) . ' €' );
$sum = 0; foreach ( $open as $r ) $sum += (float) $r->amount;
?>
<div class="wrap tb-admin">
<h1>💸 <?php _e( 'Auszahlungen (SEPA-Überweisung)', 'club-manager' ); ?></h1>
<?php if ( ! empty( $_GET['ok'] ) ): ?><div class="notice notice-success is-dismissible"><p><?php _e( 'Gespeichert.', 'club-manager' ); ?></p></div><?php endif; ?>
<?php if ( ! empty( $_GET['err'] ) ): ?><div class="notice notice-error"><p><?php echo esc_html( wp_unslash( rawurldecode( $_GET['err'] ) ) ); ?></p></div><?php endif; ?>
<p class="description" style="max-width:900px"><?php _e( 'Erfasse Erstattungen, Auslagenersatz oder Aufwandsentschädigungen und erzeuge daraus eine Überweisungsdatei, die du im Online-Banking hochlädst. Die Freigabe mit TAN bleibt bei der Bank. Bitte vor dem Hochladen die Summe und die Empfänger in der Bank prüfen.', 'club-manager' ); ?></p>
<?php if ( $probs ): ?><div class="notice notice-warning inline"><p><?php echo esc_html( 'Für die Datei fehlt noch: ' . implode( ', ', $probs ) . ' (Einstellungen → Zahlung / SEPA-Lastschrift).' ); ?></p></div><?php endif; ?>

<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="background:#fff;border:1px solid #dcdcde;border-radius:6px;padding:12px 16px;max-width:1000px">
  <?php wp_nonce_field( 'tb_payout' ); ?><input type="hidden" name="action" value="tb_payout"><input type="hidden" name="op" value="add">
  <h2 style="margin-top:0"><?php _e( 'Neuer Posten', 'club-manager' ); ?></h2>
  <p><label><?php _e( 'Empfänger (Mitglied)', 'club-manager' ); ?><br><select name="member_id" id="tbpo-m" style="min-width:280px"><option value="0"><?php _e( '– anderer Empfänger –', 'club-manager' ); ?></option>
    <?php foreach ( $members as $m ) echo '<option value="' . (int) $m->id . '">' . esc_html( $m->last_name . ', ' . $m->first_name ) . '</option>'; ?></select></label>
     <span class="description"><?php _e( 'Bei Mitgliedern wird die IBAN aus der Mitgliederkartei genommen.', 'club-manager' ); ?></span></p>
  <p id="tbpo-x"><label><?php _e( 'Name', 'club-manager' ); ?> <input type="text" name="payee_name" maxlength="140"></label>
     <label style="margin-left:10px">IBAN <input type="text" name="iban" class="regular-text" autocomplete="off"></label>
     <label style="margin-left:10px">BIC <input type="text" name="bic" maxlength="11" style="width:110px" placeholder="<?php esc_attr_e( 'freiwillig', 'club-manager' ); ?>"></label></p>
  <p><label><?php _e( 'Betrag (€)', 'club-manager' ); ?> <input type="text" name="amount" style="width:100px" required></label>
     <label style="margin-left:10px"><?php _e( 'Verwendungszweck', 'club-manager' ); ?> <input type="text" name="purpose" maxlength="140" style="width:340px" required placeholder="<?php esc_attr_e( 'z. B. Erstattung Bälle Mai', 'club-manager' ); ?>"></label></p>
  <p><button class="button button-primary"><?php _e( 'Posten anlegen', 'club-manager' ); ?></button></p>
</form>
<script>(function(){var m=document.getElementById('tbpo-m'),x=document.getElementById('tbpo-x');if(!m||!x)return;function s(){x.style.display=m.value==='0'?'':'none';}m.addEventListener('change',s);s();})();</script>

<h2><?php printf( esc_html__( 'Offen (%1$d, zusammen %2$s)', 'club-manager' ), count( $open ), $money( $sum ) ); ?></h2>
<?php if ( ! $open ): ?><p><?php _e( 'Keine offenen Posten.', 'club-manager' ); ?></p><?php else: ?>
<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
  <?php wp_nonce_field( 'tb_payout' ); ?><input type="hidden" name="action" value="tb_payout"><input type="hidden" name="op" value="export">
  <table class="widefat striped" style="max-width:1100px"><thead><tr><td style="width:30px"><input type="checkbox" onclick="document.querySelectorAll('.tbpo-c').forEach(function(c){c.checked=this.checked}.bind(this))" checked></td><th><?php _e( 'Empfänger', 'club-manager' ); ?></th><th>IBAN</th><th><?php _e( 'Verwendungszweck', 'club-manager' ); ?></th><th style="text-align:right"><?php _e( 'Betrag', 'club-manager' ); ?></th></tr></thead><tbody>
  <?php foreach ( $open as $r ): [ $nm, $iban ] = TB_Payouts::payee( $r ); $ok = $iban !== '' && TB_Security::validate_iban( $iban ); ?>
    <tr><td><input type="checkbox" class="tbpo-c" name="ids[]" value="<?php echo (int) $r->id; ?>" <?php checked( $ok ); ?>></td>
      <td><?php echo esc_html( $nm ); ?></td>
      <td><?php echo $ok ? esc_html( '…' . substr( $iban, -4 ) ) : '<span style="color:#d63638">' . esc_html__( 'IBAN fehlt oder ungültig', 'club-manager' ) . '</span>'; ?></td>
      <td><?php echo esc_html( $r->purpose ); ?></td><td style="text-align:right"><?php echo $money( $r->amount ); ?></td></tr>
  <?php endforeach; ?></tbody></table>
  <p><label><?php _e( 'Ausführungsdatum', 'club-manager' ); ?> <input type="date" name="exec_date" value="<?php echo esc_attr( date( 'Y-m-d', strtotime( '+1 day', current_time( 'timestamp' ) ) ) ); ?>" min="<?php echo esc_attr( current_time( 'Y-m-d' ) ); ?>"></label>
     <button class="button button-primary" onclick="return confirm('Überweisungsdatei erzeugen? Die gewählten Posten gelten danach als exportiert.')"><?php _e( 'SEPA-Überweisungsdatei erzeugen', 'club-manager' ); ?></button></p>
</form>
<?php foreach ( $open as $r ): ?><form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline"><?php wp_nonce_field( 'tb_payout' ); ?><input type="hidden" name="action" value="tb_payout"><input type="hidden" name="op" value="delete"><input type="hidden" name="id" value="<?php echo (int) $r->id; ?>"><button class="button-link button-link-delete" style="margin-right:12px" onclick="return confirm('Posten löschen?')">✕ <?php echo esc_html( $r->payee_name . ' ' . number_format_i18n( (float) $r->amount, 2 ) ); ?></button></form><?php endforeach; ?>
<?php endif; ?>

<?php if ( $done ): ?>
<h2><?php _e( 'Zuletzt exportiert', 'club-manager' ); ?></h2>
<table class="widefat striped" style="max-width:1100px"><tbody>
<?php foreach ( $done as $r ): ?><tr><td><?php echo esc_html( $r->payee_name ); ?></td><td><?php echo esc_html( $r->purpose ); ?></td><td style="text-align:right"><?php echo $money( $r->amount ); ?></td><td><?php echo esc_html( $r->exported_at ? mysql2date( 'd.m.Y H:i', $r->exported_at ) : '' ); ?></td>
<td><form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><?php wp_nonce_field( 'tb_payout' ); ?><input type="hidden" name="action" value="tb_payout"><input type="hidden" name="op" value="reopen"><input type="hidden" name="id" value="<?php echo (int) $r->id; ?>"><button class="button-link"><?php _e( 'Wieder öffnen', 'club-manager' ); ?></button></form></td></tr><?php endforeach; ?>
</tbody></table><?php endif; ?>
</div>
