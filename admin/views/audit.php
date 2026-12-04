<?php if ( ! defined('ABSPATH') ) exit;
if ( ! current_user_can('administrator') ) wp_die( __('Nur für Administratoren.', 'club-manager') );
global $wpdb;

$f_type   = sanitize_key( $_GET['object_type'] ?? '' );
$f_user   = absint( $_GET['user_id'] ?? 0 );
$f_object = absint( $_GET['object_id'] ?? 0 );
$f_search = sanitize_text_field( $_GET['s'] ?? '' );
$paged    = max( 1, absint( $_GET['paged'] ?? 1 ) );
$per_page = 50;

$result = TB_Audit::query( [
    'object_type' => $f_type, 'user_id' => $f_user, 'object_id' => $f_object, 'search' => $f_search,
    'per_page' => $per_page, 'offset' => ( $paged - 1 ) * $per_page,
] );
$pages = max( 1, (int) ceil( $result['total'] / $per_page ) );
$users = $wpdb->get_results( "SELECT DISTINCT user_id, user_name FROM {$wpdb->prefix}tb_audit_log WHERE user_id IS NOT NULL ORDER BY user_name" );
$base  = [ 'page' => 'tennis-audit', 'object_type' => $f_type, 'user_id' => $f_user ?: '', 'object_id' => $f_object ?: '', 's' => $f_search ];
?>
<div class="wrap tb-admin">
<h1>📜 <?php _e('Änderungsprotokoll', 'club-manager'); ?></h1>
<p class="description" style="max-width:760px"><?php printf( __('Wer hat wann was geändert (Mitglieder, Buchungen, Serien, Sperrzeiten, Helfer-Rechte). Bankdaten werden nie mit Werten protokolliert, nur als „geändert“. Einträge werden nach %d Monaten automatisch gelöscht.', 'club-manager'), TB_Audit::RETENTION_MONTHS ); ?></p>

<form method="get" style="display:flex;gap:8px;flex-wrap:wrap;margin:16px 0">
    <input type="hidden" name="page" value="tennis-audit">
    <select name="object_type">
        <option value=""><?php _e('Alle Bereiche','club-manager'); ?></option>
        <?php foreach ( ['member','booking','recurring','blocked','helper','donation','receipt','agreement','meter','defect','inventory','minutes','document','login','settings'] as $t ): ?>
        <option value="<?php echo $t; ?>" <?php selected($f_type,$t); ?>><?php echo esc_html( TB_Audit::type_label($t) ); ?></option>
        <?php endforeach; ?>
    </select>
    <select name="user_id">
        <option value=""><?php _e('Alle Benutzer','club-manager'); ?></option>
        <?php foreach ( $users as $u ): ?>
        <option value="<?php echo (int) $u->user_id; ?>" <?php selected($f_user,(int)$u->user_id); ?>><?php echo esc_html($u->user_name); ?></option>
        <?php endforeach; ?>
    </select>
    <input type="search" name="s" value="<?php echo esc_attr($f_search); ?>" placeholder="<?php esc_attr_e('Suche (Name, Feld, Wert) …','club-manager'); ?>">
    <?php if ( $f_object ): ?><input type="hidden" name="object_id" value="<?php echo $f_object; ?>"><?php endif; ?>
    <button class="button"><?php _e('Filtern','club-manager'); ?></button>
    <?php if ( $f_type || $f_user || $f_object || $f_search ): ?><a class="button" href="<?php echo admin_url('admin.php?page=tennis-audit'); ?>"><?php _e('Zurücksetzen','club-manager'); ?></a><?php endif; ?>
</form>
<?php if ( $f_object ): ?><p><em><?php printf( __('Gefiltert auf Objekt-ID %d.','club-manager'), $f_object ); ?></em></p><?php endif; ?>

<table class="widefat striped tb-responsive-table">
    <thead><tr>
        <th style="width:140px"><?php _e('Zeitpunkt','club-manager'); ?></th>
        <th><?php _e('Benutzer','club-manager'); ?></th>
        <th><?php _e('Aktion','club-manager'); ?></th>
        <th><?php _e('Objekt','club-manager'); ?></th>
        <th><?php _e('Details','club-manager'); ?></th>
    </tr></thead>
    <tbody>
    <?php if ( empty($result['rows']) ): ?>
        <tr><td colspan="5"><?php _e('Keine Einträge.','club-manager'); ?></td></tr>
    <?php endif; ?>
    <?php foreach ( $result['rows'] as $r ):
        $details = $r->details ? json_decode( $r->details, true ) : [];
    ?>
        <tr>
            <td data-label="<?php esc_attr_e('Zeitpunkt','club-manager'); ?>"><?php echo esc_html( date_i18n( 'd.m.Y H:i', strtotime($r->created_at) ) ); ?></td>
            <td data-label="<?php esc_attr_e('Benutzer','club-manager'); ?>"><?php echo esc_html($r->user_name); ?></td>
            <td data-label="<?php esc_attr_e('Aktion','club-manager'); ?>"><?php echo TB_Audit::action_label($r->action); ?></td>
            <td data-label="<?php esc_attr_e('Objekt','club-manager'); ?>">
                <strong><?php echo esc_html( TB_Audit::type_label($r->object_type) ); ?></strong><br>
                <?php if ( $r->object_type === 'member' && $r->object_id && $r->action !== 'delete' ): ?>
                    <a href="<?php echo admin_url('admin.php?page=tennis-members&action=edit&id='.(int)$r->object_id); ?>"><?php echo esc_html($r->object_label); ?></a>
                <?php else: echo esc_html($r->object_label); endif; ?>
            </td>
            <td data-label="<?php esc_attr_e('Details','club-manager'); ?>">
                <?php if ( is_array($details) ): foreach ( $details as $field => $val ): ?>
                    <div style="font-size:12px;margin-bottom:2px"><strong><?php echo esc_html($field); ?>:</strong>
                    <?php if ( is_array($val) ): ?>
                        <span style="color:#b32d2e;text-decoration:line-through"><?php echo esc_html( $val[0] !== '' ? $val[0] : '—' ); ?></span> →
                        <span style="color:#1a7f37"><?php echo esc_html( $val[1] !== '' ? $val[1] : '—' ); ?></span>
                    <?php else: echo esc_html($val); endif; ?>
                    </div>
                <?php endforeach; endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>

<?php if ( $pages > 1 ): ?>
<p style="margin-top:14px">
    <?php for ( $i = 1; $i <= $pages; $i++ ): ?>
        <a class="button <?php echo $i === $paged ? 'button-primary' : ''; ?>" href="<?php echo esc_url( add_query_arg( array_merge( $base, ['paged'=>$i] ), admin_url('admin.php') ) ); ?>"><?php echo $i; ?></a>
    <?php endfor; ?>
    <span style="margin-left:8px"><?php printf( __('%d Einträge','club-manager'), $result['total'] ); ?></span>
</p>
<?php endif; ?>
</div>
