<?php if ( ! defined('ABSPATH') ) exit;
$is_admin = current_user_can('administrator');
$handle   = fn( $list ) => array_values( array_filter( $list, fn( $r ) => TB_Portal::user_can_handle( $r ) ) );
$pending  = $handle( TB_Portal::get_requests( 'pending', 200 ) );
$done     = array_slice( $handle( TB_Portal::get_requests( 'done', 100 ) ), 0, 30 );
$type_label = fn( $t ) => $t === 'hours' ? __('⏱ Arbeitsstunden','club-manager') : __('✏️ Datenänderung','club-manager');
?>
<div class="wrap tb-admin">
<h1>📥 <?php _e('Anträge aus dem Mitgliederbereich', 'club-manager'); ?></h1>
<?php if ( ( $_GET['done'] ?? '' ) === 'approved' ): ?><div class="notice notice-success is-dismissible"><p><?php _e('Antrag genehmigt und übernommen. Das Mitglied wurde per E-Mail informiert.','club-manager'); ?></p></div><?php endif; ?>
<?php if ( ( $_GET['done'] ?? '' ) === 'rejected' ): ?><div class="notice notice-success is-dismissible"><p><?php _e('Antrag abgelehnt. Das Mitglied wurde per E-Mail informiert.','club-manager'); ?></p></div><?php endif; ?>

<h2><?php _e('Offen','club-manager'); ?></h2>
<?php if ( ! $pending ): ?><p><?php _e('Keine offenen Anträge.','club-manager'); ?></p><?php endif; ?>
<?php foreach ( $pending as $r ): ?>
    <div style="background:#fff;border:1px solid #ddd;border-radius:8px;padding:14px 18px;margin-bottom:12px;max-width:820px">
        <div style="display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap">
            <strong><?php echo esc_html( trim( $r->last_name . ', ' . $r->first_name ) ); ?></strong>
            <span><?php echo esc_html( $type_label($r->type) ); ?> · <?php echo esc_html( date_i18n( 'd.m.Y H:i', strtotime($r->created_at) ) ); ?></span>
        </div>
        <ul style="margin:8px 0 10px 18px;list-style:disc">
            <?php foreach ( TB_Portal::describe( $r, $is_admin ) as $line ): ?><li><strong><?php echo esc_html($line[0]); ?>:</strong> <?php echo esc_html($line[1]); ?></li><?php endforeach; ?>
        </ul>
        <form method="post" action="<?php echo admin_url('admin-post.php'); ?>" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
            <?php wp_nonce_field('tb_decide_request'); ?><input type="hidden" name="action" value="tb_decide_request"><input type="hidden" name="id" value="<?php echo (int) $r->id; ?>">
            <button type="submit" name="decision" value="approve" class="button button-primary"><?php _e('Genehmigen','club-manager'); ?></button>
            <input type="text" name="note" placeholder="<?php esc_attr_e('Begründung bei Ablehnung (optional)','club-manager'); ?>" style="min-width:260px">
            <button type="submit" name="decision" value="reject" class="button" onclick="return confirm('<?php echo esc_js(__('Antrag wirklich ablehnen?','club-manager')); ?>')"><?php _e('Ablehnen','club-manager'); ?></button>
        </form>
    </div>
<?php endforeach; ?>

<h2 style="margin-top:28px"><?php _e('Zuletzt bearbeitet','club-manager'); ?></h2>
<table class="widefat striped" style="max-width:820px">
    <thead><tr><th><?php _e('Datum','club-manager'); ?></th><th><?php _e('Mitglied','club-manager'); ?></th><th><?php _e('Art','club-manager'); ?></th><th><?php _e('Ergebnis','club-manager'); ?></th></tr></thead>
    <tbody>
    <?php if ( ! $done ): ?><tr><td colspan="4"><?php _e('Noch nichts bearbeitet.','club-manager'); ?></td></tr><?php endif; ?>
    <?php foreach ( $done as $r ): ?>
        <tr><td><?php echo esc_html( date_i18n( 'd.m.Y', strtotime($r->decided_at ?: $r->created_at) ) ); ?></td>
            <td><?php echo esc_html( trim( $r->last_name . ', ' . $r->first_name ) ); ?></td>
            <td><?php echo esc_html( $type_label($r->type) ); ?></td>
            <td><?php echo esc_html( [ 'approved' => '✅ genehmigt', 'rejected' => '❌ abgelehnt', 'withdrawn' => '↩️ zurückgezogen' ][ $r->status ] ?? $r->status ); ?><?php echo $r->decision_note ? ' – ' . esc_html($r->decision_note) : ''; ?></td></tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
