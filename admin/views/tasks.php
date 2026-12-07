<?php
if ( ! defined('ABSPATH') ) exit;
if ( ! TB_Tasks::can() ) wp_die( esc_html__( 'Keine Berechtigung.', 'club-manager' ) );
$open = TB_Tasks::open_tasks(); $done = TB_Tasks::done_tasks(); $today = current_time( 'Y-m-d' );
$post = function ( $op, $id = 0, $label = '', $cls = 'button-link', $confirm = '' ) { echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline">'; wp_nonce_field( 'tb_task' ); echo '<input type="hidden" name="action" value="tb_task"><input type="hidden" name="op" value="' . esc_attr( $op ) . '"><input type="hidden" name="id" value="' . (int) $id . '"><button class="' . esc_attr( $cls ) . '"' . ( $confirm ? ' onclick="return confirm(\'' . esc_js( $confirm ) . '\')"' : '' ) . '>' . esc_html( $label ) . '</button></form> '; };
?>
<div class="wrap tb-admin">
<h1>✅ <?php _e( 'Aufgaben', 'club-manager' ); ?></h1>
<?php if ( ! empty( $_GET['ok'] ) ): ?><div class="notice notice-success is-dismissible"><p><?php _e( 'Gespeichert.', 'club-manager' ); ?></p></div><?php endif; ?>
<?php if ( ! empty( $_GET['err'] ) ): ?><div class="notice notice-error"><p><?php echo esc_html( wp_unslash( rawurldecode( $_GET['err'] ) ) ); ?></p></div><?php endif; ?>
<p class="description" style="max-width:860px"><?php _e( 'Eine einfache Aufgabenliste für den Verein. Nur der Titel ist Pflicht. Wenn der Helfer-Bereich und die Einzelfunktion „Helfer-Bereich: Aufgaben“ aktiv sind, sehen angemeldete Helfer die offenen Aufgaben und haken sie dort ab.', 'club-manager' ); ?></p>

<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="background:#fff;border:1px solid #dcdcde;border-radius:6px;padding:12px 16px;max-width:1000px">
  <?php wp_nonce_field( 'tb_task' ); ?><input type="hidden" name="action" value="tb_task"><input type="hidden" name="op" value="add">
  <h2 style="margin-top:0"><?php _e( 'Neue Aufgabe', 'club-manager' ); ?></h2>
  <p><input type="text" name="title" class="regular-text" style="width:100%;max-width:560px" placeholder="<?php esc_attr_e( 'z. B. Netze an Platz 3 spannen', 'club-manager' ); ?>" required maxlength="200"></p>
  <p><label><?php _e( 'Fällig bis', 'club-manager' ); ?> <input type="date" name="due_date"></label>
     <label style="margin-left:14px"><?php _e( 'Zuständig', 'club-manager' ); ?> <input type="text" name="assignee" maxlength="120" placeholder="<?php esc_attr_e( 'Name, freiwillig', 'club-manager' ); ?>"></label></p>
  <p><textarea name="note" rows="2" style="width:100%;max-width:560px" placeholder="<?php esc_attr_e( 'Notiz (freiwillig)', 'club-manager' ); ?>"></textarea></p>
  <p><button class="button button-primary"><?php _e( 'Aufgabe anlegen', 'club-manager' ); ?></button></p>
</form>

<h2><?php printf( esc_html__( 'Offen (%d)', 'club-manager' ), count( $open ) ); ?></h2>
<?php if ( ! $open ): ?><p><?php _e( 'Keine offenen Aufgaben.', 'club-manager' ); ?></p><?php else: ?>
<table class="widefat striped" style="max-width:1100px"><thead><tr><th><?php _e( 'Aufgabe', 'club-manager' ); ?></th><th><?php _e( 'Fällig', 'club-manager' ); ?></th><th><?php _e( 'Zuständig', 'club-manager' ); ?></th><th></th></tr></thead><tbody>
<?php foreach ( $open as $r ): $late = $r->due_date && $r->due_date < $today; ?>
<tr><td colspan="4" style="padding:0"><form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:grid;grid-template-columns:2fr 140px 1.2fr auto;gap:8px;align-items:start;padding:8px 10px">
  <?php wp_nonce_field( 'tb_task' ); ?><input type="hidden" name="action" value="tb_task"><input type="hidden" name="op" value="save"><input type="hidden" name="id" value="<?php echo (int) $r->id; ?>">
  <div><input type="text" name="title" value="<?php echo esc_attr( $r->title ); ?>" style="width:100%" required maxlength="200"><textarea name="note" rows="1" style="width:100%;margin-top:4px" placeholder="<?php esc_attr_e( 'Notiz', 'club-manager' ); ?>"><?php echo esc_textarea( $r->note ); ?></textarea></div>
  <div><input type="date" name="due_date" value="<?php echo esc_attr( (string) $r->due_date ); ?>"<?php echo $late ? ' style="border-color:#d63638"' : ''; ?>><?php if ( $late ) echo '<br><small style="color:#d63638">' . esc_html__( 'überfällig', 'club-manager' ) . '</small>'; ?></div>
  <div><input type="text" name="assignee" value="<?php echo esc_attr( $r->assignee ); ?>" style="width:100%" maxlength="120"></div>
  <div style="white-space:nowrap"><button class="button"><?php _e( 'Speichern', 'club-manager' ); ?></button></div>
</form>
<div style="padding:0 10px 8px"><?php $post( 'done', $r->id, '✓ ' . __( 'Erledigt', 'club-manager' ) ); $post( 'delete', $r->id, __( 'Löschen', 'club-manager' ), 'button-link-delete', __( 'Aufgabe löschen?', 'club-manager' ) ); ?></div></td></tr>
<?php endforeach; ?></tbody></table><?php endif; ?>

<?php if ( $done ): ?>
<h2><?php _e( 'Zuletzt erledigt', 'club-manager' ); ?></h2>
<table class="widefat striped" style="max-width:1100px"><tbody>
<?php foreach ( $done as $r ): ?><tr><td><?php echo esc_html( $r->title ); ?></td><td><?php echo esc_html( $r->done_at ? mysql2date( 'd.m.Y H:i', $r->done_at ) : '' ); ?></td><td><?php echo esc_html( $r->done_by ); ?></td><td><?php $post( 'reopen', $r->id, __( 'Wieder öffnen', 'club-manager' ) ); ?></td></tr><?php endforeach; ?>
</tbody></table>
<p><?php $post( 'clear_done', 0, __( 'Erledigte Aufgaben aus der Liste entfernen', 'club-manager' ), 'button', __( 'Alle erledigten Aufgaben entfernen?', 'club-manager' ) ); ?></p>
<?php endif; ?>
</div>
