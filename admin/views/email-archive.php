<?php if ( ! defined('ABSPATH') ) exit;
if ( ! TB_Roles::user_can('tb_send_emails') ) wp_die( __('Keine Berechtigung.', 'club-manager') );
?>
<div class="wrap tb-admin">
<h1>📜 <?php _e('E-Mail-Archiv', 'club-manager'); ?></h1>

<p><a href="<?php echo admin_url('admin.php?page=tennis-email'); ?>" class="button button-primary">📧 <?php _e('Neue E-Mail schreiben','club-manager'); ?></a></p>

<?php if ( ! empty($detail_id) ): ?>
<p><a href="<?php echo admin_url('admin.php?page=tennis-email&view=archive'); ?>" class="button">&larr; <?php _e('Zurück zur Übersicht','club-manager'); ?></a></p>
<h2><?php _e('Empfänger-Details','club-manager'); ?></h2>
<table class="widefat fixed striped tb-responsive-table" style="max-width:800px">
    <thead><tr>
        <th><?php _e('Name','club-manager'); ?></th>
        <th><?php _e('E-Mail','club-manager'); ?></th>
        <th style="width:120px"><?php _e('Status','club-manager'); ?></th>
        <th><?php _e('Gesendet am','club-manager'); ?></th>
        <th><?php _e('Fehler','club-manager'); ?></th>
    </tr></thead>
    <tbody>
    <?php foreach ($detail_recipients as $r): ?>
    <tr>
        <td data-label="<?php esc_attr_e('Name','club-manager'); ?>"><?php echo esc_html($r->name); ?></td>
        <td data-label="<?php esc_attr_e('E-Mail','club-manager'); ?>"><?php echo esc_html($r->email); ?></td>
        <td data-label="<?php esc_attr_e('Status','club-manager'); ?>">
            <?php if ($r->status === 'sent'): ?><span class="tb-badge tb-badge--confirmed">✓ <?php _e('Gesendet','club-manager'); ?></span>
            <?php elseif ($r->status === 'failed'): ?><span class="tb-badge tb-badge--cancelled">✗ <?php _e('Fehlgeschlagen','club-manager'); ?></span>
            <?php else: ?><span class="tb-badge tb-badge--pending">⏳ <?php _e('Ausstehend','club-manager'); ?></span>
            <?php endif; ?>
        </td>
        <td data-label="<?php esc_attr_e('Gesendet am','club-manager'); ?>"><?php echo $r->sent_at ? date_i18n('d.m.Y H:i', strtotime($r->sent_at)) : '—'; ?></td>
        <td data-label="<?php esc_attr_e('Fehler','club-manager'); ?>" style="color:#b32d2e;font-size:12px"><?php echo esc_html($r->error_message ?: ''); ?></td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$detail_recipients): ?>
    <tr><td colspan="5"><?php _e('Keine Empfänger gefunden.','club-manager'); ?></td></tr>
    <?php endif; ?>
    </tbody>
</table>

<?php else: ?>

<table class="widefat fixed striped tb-responsive-table" style="max-width:1000px">
    <thead><tr>
        <th><?php _e('Datum','club-manager'); ?></th>
        <th><?php _e('Betreff','club-manager'); ?></th>
        <th><?php _e('Empfänger-Filter','club-manager'); ?></th>
        <th style="width:90px"><?php _e('Gesendet','club-manager'); ?></th>
        <th style="width:90px"><?php _e('Fehler','club-manager'); ?></th>
        <th style="width:110px"><?php _e('Status','club-manager'); ?></th>
        <th style="width:90px"></th>
    </tr></thead>
    <tbody>
    <?php foreach ($campaigns as $c): ?>
    <tr>
        <td data-label="<?php esc_attr_e('Datum','club-manager'); ?>"><?php echo date_i18n('d.m.Y H:i', strtotime($c->created_at)); ?></td>
        <td data-label="<?php esc_attr_e('Betreff','club-manager'); ?>"><strong><?php echo esc_html($c->subject); ?></strong></td>
        <td data-label="<?php esc_attr_e('Empfänger','club-manager'); ?>"><?php echo esc_html($c->filter_desc); ?></td>
        <td data-label="<?php esc_attr_e('Gesendet','club-manager'); ?>"><?php echo (int)$c->sent_count; ?> / <?php echo (int)$c->total_count; ?></td>
        <td data-label="<?php esc_attr_e('Fehler','club-manager'); ?>"><?php echo (int)$c->failed_count ?: '—'; ?></td>
        <td data-label="<?php esc_attr_e('Status','club-manager'); ?>">
            <?php if ($c->status === 'completed'): ?><span class="tb-badge tb-badge--confirmed"><?php _e('Abgeschlossen','club-manager'); ?></span>
            <?php elseif ($c->status === 'sending'): ?><span class="tb-badge tb-badge--pending"><?php _e('Läuft…','club-manager'); ?></span>
            <?php else: ?><span class="tb-badge"><?php echo esc_html( TB_Labels::status( $c->status ) ); ?></span>
            <?php endif; ?>
        </td>
        <td data-label=""><a href="<?php echo admin_url('admin.php?page=tennis-email&view=archive&detail='.$c->id); ?>" class="button button-small"><?php _e('Details','club-manager'); ?></a></td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$campaigns): ?>
    <tr><td colspan="7"><?php _e('Noch keine E-Mails versendet.','club-manager'); ?></td></tr>
    <?php endif; ?>
    </tbody>
</table>
<?php endif; ?>
</div>


