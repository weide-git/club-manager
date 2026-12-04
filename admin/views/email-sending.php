<?php if ( ! defined('ABSPATH') ) exit;
if ( ! TB_Roles::user_can('tb_send_emails') ) wp_die( __('Keine Berechtigung.', 'club-manager') );

global $wpdb;
$campaign = $wpdb->get_row( $wpdb->prepare(
    "SELECT * FROM {$wpdb->prefix}tb_email_campaigns WHERE id = %d", $campaign_id
) );
if ( ! $campaign ) wp_die( __('Kampagne nicht gefunden.', 'club-manager') );
?>
<div class="wrap tb-admin">
<h1 id="tb-email-h1">📧 <?php _e('E-Mail wird versendet …', 'club-manager'); ?></h1>

<p><strong><?php echo esc_html($campaign->subject); ?></strong></p>

<div id="tb-email-progress-box" style="max-width:500px;background:#fff;border:1px solid #ddd;border-radius:8px;padding:24px">
    <div id="tb-email-progress-text" style="margin-bottom:10px;font-size:15px">
        <?php printf( __('0 / %d gesendet …','club-manager'), (int)$campaign->total_count ); ?>
    </div>
    <div style="background:#eee;border-radius:6px;height:16px;overflow:hidden">
        <div id="tb-email-progress-bar" style="background:#2D6A3F;height:100%;width:0%;transition:width 0.3s"></div>
    </div>
    <div id="tb-email-progress-failed" style="margin-top:10px;color:#b32d2e;font-size:13px"></div>
</div>

<div id="tb-email-progress-done" style="display:none;max-width:500px;margin-top:16px;background:#e9f7ef;border:2px solid #2D6A3F;border-radius:8px;padding:24px;text-align:center">
    <div style="font-size:48px;line-height:1">✅</div>
    <div id="tb-email-done-text" style="font-size:20px;font-weight:700;color:#1e4620;margin-top:8px"></div>
    <div style="margin-top:18px;display:flex;gap:10px;justify-content:center;flex-wrap:wrap">
        <a href="<?php echo admin_url('admin.php?page=tennis-email&view=archive&detail='.$campaign->id); ?>" class="button button-primary button-large"><?php _e('Ergebnis ansehen','club-manager'); ?></a>
        <a href="<?php echo admin_url('admin.php?page=tennis-email'); ?>" class="button button-large"><?php _e('Neue E-Mail schreiben','club-manager'); ?></a>
    </div>
</div>

<p id="tb-email-hint" style="margin-top:16px;color:#6b7280;font-size:13px"><?php _e('Diese Seite bitte geöffnet lassen, bis der Versand abgeschlossen ist.','club-manager'); ?></p>
</div>

<script>
(function() {
    const total = <?php echo (int)$campaign->total_count; ?>;
    const campaignId = <?php echo (int)$campaign->id; ?>;
    const ajaxUrl = '<?php echo admin_url('admin-ajax.php'); ?>';
    const nonce = '<?php echo wp_create_nonce('tb_email_send_batch'); ?>';

    function step() {
        const body = new URLSearchParams();
        body.set('action', 'tb_email_send_batch');
        body.set('campaign_id', campaignId);
        body.set('_ajax_nonce', nonce);

        fetch(ajaxUrl, { method: 'POST', body: body })
            .then(r => r.json())
            .then(res => {
                if (!res.success) {
                    document.getElementById('tb-email-progress-text').textContent = 'Fehler: ' + (res.data && res.data.message ? res.data.message : 'unbekannt');
                    return;
                }
                const d = res.data;
                const pct = total > 0 ? Math.round((d.sent + d.failed) / total * 100) : 100;
                document.getElementById('tb-email-progress-bar').style.width = pct + '%';
                document.getElementById('tb-email-progress-text').textContent = (d.sent + d.failed) + ' / ' + total + ' verarbeitet …';
                if (d.failed > 0) {
                    document.getElementById('tb-email-progress-failed').textContent = d.failed + ' fehlgeschlagen';
                }
                if (d.done) {
                    document.title = '✅ Versand abgeschlossen';
                    document.getElementById('tb-email-h1').textContent = '✅ <?php echo esc_js(__('E-Mail versendet!','club-manager')); ?>';
                    document.getElementById('tb-email-progress-box').style.display = 'none';
                    document.getElementById('tb-email-hint').style.display = 'none';
                    const doneBox = document.getElementById('tb-email-progress-done');
                    const doneText = document.getElementById('tb-email-done-text');
                    doneText.textContent = d.failed > 0
                        ? d.sent + ' <?php echo esc_js(__('von','club-manager')); ?> ' + total + ' <?php echo esc_js(__('erfolgreich gesendet, ','club-manager')); ?>' + d.failed + ' <?php echo esc_js(__('fehlgeschlagen','club-manager')); ?>'
                        : '<?php echo esc_js(__('Alle','club-manager')); ?> ' + d.sent + ' <?php echo esc_js(__('E-Mails erfolgreich gesendet!','club-manager')); ?>';
                    doneBox.style.borderColor = d.failed > 0 ? '#b45309' : '#2D6A3F';
                    doneBox.style.background = d.failed > 0 ? '#fffbeb' : '#e9f7ef';
                    doneBox.style.display = '';
                    doneBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
                } else {
                    setTimeout(step, 400);
                }
            })
            .catch(() => setTimeout(step, 1500));
    }
    step();
})();
</script>
