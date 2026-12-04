<?php if ( ! defined('ABSPATH') ) exit;
if ( ! current_user_can('manage_options') ) wp_die( __('Keine Berechtigung.', 'club-manager') );

global $wpdb;
$table = $wpdb->prefix . 'tb_join_submissions';

$search = sanitize_text_field( $_GET['s'] ?? '' );
$where  = '1=1';
$vals   = [];
if ( $search ) {
    $like   = '%' . $wpdb->esc_like($search) . '%';
    $where .= ' AND (first_name LIKE %s OR last_name LIKE %s OR email LIKE %s)';
    $vals   = [$like, $like, $like];
}

$sql = "SELECT * FROM {$table} WHERE {$where} ORDER BY submitted_at DESC LIMIT 300";
$submissions = empty($vals) ? $wpdb->get_results($sql) : $wpdb->get_results( $wpdb->prepare($sql, $vals) );
$total = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$table}");

// Detailansicht eines einzelnen Antrags
$view_id = absint( $_GET['view'] ?? 0 );
$view_submission = null;
if ( $view_id ) {
    $view_submission = $wpdb->get_row( $wpdb->prepare("SELECT * FROM {$table} WHERE id = %d", $view_id) );
}
?>
<div class="wrap tb-admin">
<h1>📋 <?php _e('Beitrittsanträge – Archiv', 'club-manager'); ?></h1>

<p class="description" style="max-width:760px">
    <?php _e('Hier wird jeder über das Beitrittsformular eingereichte Antrag unverändert als Rohdaten-Snapshot archiviert – unabhängig vom späteren Mitgliedsdatensatz. Nützlich zur Nachvollziehbarkeit, falls beim Übertragen von Daten etwas nicht passt.', 'club-manager'); ?>
</p>

<?php if ( ! empty($_GET['tb_resend_notice']) ):
    [$notice_type, $notice_msg] = array_pad( explode(':', urldecode($_GET['tb_resend_notice']), 2), 2, '' );
?>
<div class="notice <?php echo $notice_type === 'error' ? 'notice-error' : 'notice-success'; ?>" style="max-width:760px">
    <p><?php echo $notice_type === 'error' ? '⚠ ' : '✓ '; ?><?php echo esc_html($notice_msg); ?></p>
</div>
<?php endif; ?>

<?php if ( $view_submission ) :
    $data = json_decode( $view_submission->raw_data, true ) ?: [];
    ?>
<div style="background:#fff;border:1px solid #ddd;border-radius:8px;padding:20px;max-width:700px;margin-bottom:24px">
    <h2 style="margin-top:0">
        <?php printf( __('Antrag von %s %s','club-manager'), esc_html($view_submission->first_name), esc_html($view_submission->last_name) ); ?>
        <span style="font-size:13px;font-weight:400;color:#6b7280">
            (<?php echo $view_submission->submission_type === 'family_member' ? __('Familienmitglied','club-manager') : __('Hauptantrag','club-manager'); ?>)
        </span>
    </h2>
    <p style="color:#6b7280;font-size:13px">
        <?php printf( __('Eingereicht am %s von IP %s','club-manager'),
            date_i18n('d.m.Y H:i', strtotime($view_submission->submitted_at)),
            esc_html($view_submission->ip_address ?: '—')
        ); ?>
        <?php if ($view_submission->member_id): ?>
            · <a href="<?php echo admin_url('admin.php?page=tennis-members&action=edit&id='.$view_submission->member_id); ?>">
                <?php _e('Zugehöriges Mitglied ansehen','club-manager'); ?> →
              </a>
        <?php else: ?>
            · <em style="color:#b45309"><?php _e('Kein zugehöriges Mitglied gefunden (evtl. gelöscht)','club-manager'); ?></em>
        <?php endif; ?>
    </p>

    <?php if ($view_submission->member_id):
        $linked_status = $wpdb->get_var( $wpdb->prepare(
            "SELECT status FROM {$wpdb->prefix}tb_members WHERE id = %d", $view_submission->member_id
        ) );
        $resend_url = wp_nonce_url(
            admin_url('admin-post.php?action=tb_resend_join_confirmation&member_id='.$view_submission->member_id),
            'tb_resend_join_confirmation'
        );
    ?>
    <p>
        <a href="<?php echo esc_url($resend_url); ?>" class="button button-primary">
            📧 <?php echo $linked_status === 'pending_approval'
                ? __('Freigabe-Anfrage erneut senden','club-manager')
                : __('Willkommensmail erneut senden','club-manager'); ?>
        </a>
        <span class="description" style="margin-left:8px">
            <?php echo $linked_status === 'pending_approval'
                ? __('Antrag wartet noch auf Freigabe – schickt die Freigabe-Mail nochmal an den Freigeber.','club-manager')
                : __('Antrag ist bereits freigegeben – schickt die Willkommensmail nochmal ans Mitglied.','club-manager'); ?>
        </span>
    </p>
    <?php endif; ?>

    <table class="widefat" style="margin-top:14px">
        <tbody>
        <?php foreach ($data as $key => $value):
            if ( is_array($value) ) {
                // Familienmitglieder-Array etc. lesbar darstellen
                $value = wp_json_encode($value, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
            }
            if ( $value === '' || $value === null ) continue;
        ?>
        <tr>
            <td style="width:200px;font-weight:600;vertical-align:top"><?php echo esc_html($key); ?></td>
            <td style="font-family:monospace;font-size:13px;white-space:pre-wrap"><?php echo esc_html($value); ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <p style="margin-top:16px">
        <a href="<?php echo admin_url('admin.php?page=tennis-join-archive'); ?>" class="button"><?php _e('← Zurück zur Übersicht','club-manager'); ?></a>
    </p>
</div>
<?php endif; ?>

<!-- Suche -->
<form method="get" style="display:flex;gap:8px;margin-bottom:14px">
    <input type="hidden" name="page" value="tennis-join-archive">
    <input type="search" name="s" value="<?php echo esc_attr($search); ?>" placeholder="<?php esc_attr_e('Name oder E-Mail suchen…','club-manager'); ?>" class="regular-text">
    <button type="submit" class="button"><?php _e('Suchen','club-manager'); ?></button>
    <?php if ($search): ?>
    <a href="<?php echo admin_url('admin.php?page=tennis-join-archive'); ?>" class="button"><?php _e('Zurücksetzen','club-manager'); ?></a>
    <?php endif; ?>
</form>

<!-- Bulk-Löschen -->
<form method="post" action="<?php echo admin_url('admin-post.php'); ?>" id="tb-archive-bulk-form">
    <?php wp_nonce_field('tb_archive_bulk'); ?>
    <input type="hidden" name="action" value="tb_archive_bulk_delete">

    <div style="display:flex;align-items:center;gap:10px;margin-bottom:10px">
        <button type="submit" class="button button-link-delete"
            onclick="return tbConfirmArchiveDelete()">
            🗑 <?php _e('Ausgewählte löschen','club-manager'); ?>
        </button>
        <span style="color:#6b7280;font-size:13px">
            <span id="tb-archive-selected">0</span> <?php _e('ausgewählt','club-manager'); ?>
            · <?php printf( __('%d Anträge gesamt, %d angezeigt','club-manager'), $total, count($submissions) ); ?>
        </span>
    </div>

    <?php if (empty($submissions)): ?>
    <p><?php _e('Keine archivierten Anträge vorhanden.','club-manager'); ?></p>
    <?php else: ?>
    <table class="widefat fixed striped tb-responsive-table">
        <thead><tr>
            <th style="width:36px"><input type="checkbox" id="tb-archive-check-all"></th>
            <th><?php _e('Name','club-manager'); ?></th>
            <th><?php _e('E-Mail','club-manager'); ?></th>
            <th style="width:130px"><?php _e('Typ','club-manager'); ?></th>
            <th style="width:160px"><?php _e('Eingereicht','club-manager'); ?></th>
            <th style="width:140px"><?php _e('Mitglied','club-manager'); ?></th>
            <th style="width:100px"><?php _e('Aktionen','club-manager'); ?></th>
        </tr></thead>
        <tbody>
        <?php foreach ($submissions as $s): ?>
        <tr>
            <td data-label=""><input type="checkbox" name="submission_ids[]" value="<?php echo $s->id; ?>" class="tb-archive-row-check"></td>
            <td data-label="<?php esc_attr_e('Name','club-manager'); ?>"><strong><?php echo esc_html($s->last_name . ', ' . $s->first_name); ?></strong></td>
            <td data-label="<?php esc_attr_e('E-Mail','club-manager'); ?>"><?php echo esc_html($s->email); ?></td>
            <td data-label="<?php esc_attr_e('Typ','club-manager'); ?>">
                <?php if ($s->submission_type === 'family_member'): ?>
                    <span class="tb-badge" style="background:#e0e7ff;color:#3730a3">👪 <?php _e('Familie','club-manager'); ?></span>
                <?php else: ?>
                    <span class="tb-badge tb-badge--confirmed"><?php _e('Hauptantrag','club-manager'); ?></span>
                <?php endif; ?>
            </td>
            <td data-label="<?php esc_attr_e('Eingereicht','club-manager'); ?>"><?php echo date_i18n('d.m.Y H:i', strtotime($s->submitted_at)); ?></td>
            <td data-label="<?php esc_attr_e('Mitglied','club-manager'); ?>">
                <?php if ($s->member_id): ?>
                    <a href="<?php echo admin_url('admin.php?page=tennis-members&action=edit&id='.$s->member_id); ?>"><?php _e('Ansehen','club-manager'); ?></a>
                <?php else: ?>
                    <em style="color:#b45309;font-size:12px"><?php _e('fehlt','club-manager'); ?></em>
                <?php endif; ?>
            </td>
            <td data-label="<?php esc_attr_e('Aktionen','club-manager'); ?>">
                <a href="<?php echo admin_url('admin.php?page=tennis-join-archive&view='.$s->id); ?>" class="button button-small"><?php _e('Details','club-manager'); ?></a>
                <?php if ($s->member_id): ?>
                <a href="<?php echo esc_url( wp_nonce_url(admin_url('admin-post.php?action=tb_resend_join_confirmation&member_id='.$s->member_id), 'tb_resend_join_confirmation') ); ?>"
                   class="button button-small" title="<?php esc_attr_e('Bestätigungsmail erneut senden','club-manager'); ?>">📧</a>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</form>

<script>
jQuery(document).ready(function($) {
    $('#tb-archive-check-all').on('change', function() {
        $('.tb-archive-row-check').prop('checked', this.checked);
        updateArchiveCount();
    });
    $(document).on('change', '.tb-archive-row-check', updateArchiveCount);
    function updateArchiveCount() {
        $('#tb-archive-selected').text($('.tb-archive-row-check:checked').length);
    }
});

function tbConfirmArchiveDelete() {
    const n = document.querySelectorAll('.tb-archive-row-check:checked').length;
    if (n === 0) { alert('<?php echo esc_js(__('Bitte mindestens einen Eintrag auswählen.','club-manager')); ?>'); return false; }
    return confirm('<?php echo esc_js(__('Ausgewählte Antrags-Archiveinträge löschen? Dies betrifft nur das Archiv, nicht die Mitgliedsdaten selbst.','club-manager')); ?> (' + n + ')');
}
</script>
</div>
