<?php if ( ! defined('ABSPATH') ) exit;
if ( ! TB_Roles::user_can('tb_send_emails') ) wp_die( __('Keine Berechtigung.', 'club-manager') );

$prefill = $prefill ?? [];
$default_from_name  = TB_Database::get_setting('bulk_email_from_name', get_bloginfo('name'));
$default_from_email = TB_Database::get_setting('bulk_email_from', get_option('admin_email'));
// Antwort-an standardmäßig die E-Mail-Adresse des gerade sendenden Nutzers
// selbst, nicht die zentrale Vereinsadresse aus den Einstellungen – wer
// tatsächlich schreibt, soll auch persönlich die Antworten bekommen,
// sofern nicht bewusst anders eingetragen. Fällt nur zurück auf die
// zentrale Adresse, falls der aktuelle Nutzer ausnahmsweise keine
// E-Mail-Adresse hinterlegt hat.
$current_sender_email = wp_get_current_user()->user_email ?: '';
$default_reply_to     = $current_sender_email ?: TB_Database::get_setting('bulk_email_reply_to', $default_from_email);
?>
<div class="wrap tb-admin">
<h1>📧 <?php _e('E-Mail an Mitglieder', 'club-manager'); ?></h1>

<p>
    <a href="<?php echo admin_url('admin.php?page=tennis-email&view=archive'); ?>" class="button">📜 <?php _e('Bisherige E-Mails (Archiv)','club-manager'); ?></a>
    <?php if ( TB_Inbox::enabled() || current_user_can('administrator') ): $tb_new = TB_Inbox::enabled() ? TB_Inbox::count_new() : 0; ?>
    <a href="<?php echo admin_url('admin.php?page=tennis-email&view=inbox'); ?>" class="button">📥 <?php _e('Posteingang','club-manager'); ?><?php echo $tb_new ? ' <span class="awaiting-mod" style="display:inline-block;background:#d63638;color:#fff;border-radius:9px;padding:0 6px;font-size:11px;line-height:17px">' . (int) $tb_new . '</span>' : ''; ?></a>
    <?php endif; ?>
</p>


<div id="tb-email-test-notice"></div>

<form method="post" action="<?php echo admin_url('admin-post.php'); ?>" enctype="multipart/form-data" id="tb-email-form">
    <?php wp_nonce_field('tb_email_send'); ?>
    <input type="hidden" name="action" value="tb_email_create_campaign">

    <h2><?php _e('1. Empfänger','club-manager'); ?></h2>
    <table class="form-table">
        <tr><th><?php _e('Status','club-manager'); ?></th>
            <td><select name="status" id="tb-email-recipient-status">
                <?php $prefill_status = $prefill['status'] ?? 'active'; ?>
                <option value="active" <?php selected($prefill_status,'active'); ?>><?php _e('Nur aktive Mitglieder','club-manager'); ?></option>
                <option value=""       <?php selected($prefill_status,''); ?>><?php _e('Alle (auch inaktiv/zur Freigabe)','club-manager'); ?></option>
            </select></td></tr>
        <tr><th><?php _e('Kategorie','club-manager'); ?></th>
            <td><select name="category_id" id="tb-email-recipient-category">
                <option value="0"><?php _e('Alle Kategorien','club-manager'); ?></option>
                <?php foreach ($categories as $c): ?>
                <option value="<?php echo $c->id; ?>" data-name="<?php echo esc_attr($c->name); ?>" <?php selected($prefill['category_id'] ?? 0, $c->id); ?>><?php echo esc_html($c->name); ?></option>
                <?php endforeach; ?>
            </select></td></tr>
    </table>
    <p class="description"><?php _e('Es werden nur Mitglieder mit hinterlegter, gültiger E-Mail-Adresse angeschrieben. Der Versand erfolgt einzeln (nicht als Sammelmail), damit niemand die Adressen der anderen Empfänger sieht.','club-manager'); ?></p>

    <h2><?php _e('2. Absender','club-manager'); ?></h2>
    <table class="form-table">
        <tr><th><?php _e('Von (Name)','club-manager'); ?></th>
            <td><input type="text" name="from_name" id="tb-email-from-name" value="<?php echo esc_attr($prefill['from_name'] ?? $default_from_name); ?>" class="regular-text"></td></tr>
        <tr><th><?php _e('Von (E-Mail)','club-manager'); ?></th>
            <td><input type="email" name="from_email" id="tb-email-from-email" value="<?php echo esc_attr($prefill['from_email'] ?? $default_from_email); ?>" class="regular-text">
                <p class="description"><?php _e('Wird von der Mailserver-Konfiguration ggf. überschrieben (übliche Sicherheitsmaßnahme gegen Spoofing) – "Antwort an" unten ist dafür der zuverlässige Weg, damit Antworten bei der richtigen Person landen.','club-manager'); ?></p>
            </td></tr>
        <tr><th><?php _e('Antwort an','club-manager'); ?></th>
            <td><input type="email" name="reply_to" id="tb-email-reply-to" value="<?php echo esc_attr($prefill['reply_to'] ?? $default_reply_to); ?>" class="regular-text">
                <p class="description"><?php _e('Standardmäßig deine eigene E-Mail-Adresse, damit Antworten bei dir persönlich landen – bei Bedarf hier auf eine andere Adresse (z.B. die zentrale Vereinsadresse) ändern.','club-manager'); ?></p>
            </td></tr>
        <tr><th><?php _e('CC (optional)','club-manager'); ?></th>
            <td><input type="email" name="cc" id="tb-email-cc" value="<?php echo esc_attr($prefill['cc'] ?? ''); ?>" class="regular-text" placeholder="<?php esc_attr_e('z.B. jemand, der kein Mitglied ist','club-manager'); ?>">
                <p class="description"><?php _e('Erhält genau EINE Kopie der Nachricht (nicht bei jeder Einzelmail an ein Mitglied mitkopiert, da sonst so viele Kopien wie Empfänger ankämen).','club-manager'); ?></p>
            </td></tr>
    </table>

    <h2><?php _e('3. Nachricht','club-manager'); ?></h2>
    <table class="form-table">
        <tr><th><?php _e('Betreff','club-manager'); ?></th>
            <td><input type="text" name="subject" id="tb-email-subject" value="<?php echo esc_attr($prefill['subject'] ?? ''); ?>" class="regular-text" style="width:500px" required></td></tr>
        <tr><th><?php _e('Inhalt','club-manager'); ?></th>
            <td>
                <?php wp_editor( $prefill['content'] ?? '', 'content', [
                    'textarea_name' => 'content',
                    'media_buttons' => true,
                    'teeny'         => false,
                    'tinymce'       => true,
                    'quicktags'     => true,
                    'editor_height' => 350,
                ] ); ?>
                <p class="description"><?php _e('Über den "Dateien hinzufügen"-Button lassen sich Bilder direkt in den Text einfügen (erscheinen dann als Bild in der E-Mail). Platzhalter: {vorname} und {name} werden pro Empfänger automatisch ersetzt.','club-manager'); ?>
                <?php
                $my_signature = get_user_meta( get_current_user_id(), 'tb_email_signature', true );
                $default_signature = TB_Database::get_setting('bulk_email_signature', '');
                ?>
                <?php if ( $my_signature ): ?>
                <br><?php _e('Deine persönliche Signatur wird am Ende jeder Mail ergänzt (statt der Standard-Signatur des Vereins).','club-manager'); ?>
                <?php elseif ( $default_signature ): ?>
                <br><?php _e('Die unter Einstellungen hinterlegte Standard-Signatur wird automatisch am Ende jeder Mail ergänzt.','club-manager'); ?>
                <?php else: ?>
                <br><?php current_user_can('manage_options')
                    ? printf('<a href="%s">%s</a>', admin_url('admin.php?page=tennis-booking-settings'), esc_html__('Noch keine Signatur hinterlegt – jetzt einrichten','club-manager'))
                    : print(esc_html__('Noch keine Signatur hinterlegt.','club-manager')); ?>
                <?php endif; ?>
                </p>
                <details style="margin-top:6px;max-width:600px">
                    <summary style="cursor:pointer;font-size:13px;color:#2271b1"><?php _e('✏️ Meine persönliche Signatur bearbeiten','club-manager'); ?></summary>
                    <div style="margin-top:8px;padding:12px;background:#f9f9f9;border:1px solid #ddd;border-radius:4px">
                        <textarea id="tb-my-signature" rows="4" style="width:100%;font-family:inherit" placeholder="<?php esc_attr_e('z.B. Sportliche Grüße, Vorname Nachname – Trainer TC Beispielstadt','club-manager'); ?>"><?php echo esc_textarea($my_signature); ?></textarea>
                        <p class="description"><?php _e('Einfaches HTML erlaubt (z.B. <br> für Zeilenumbrüche). Leer lassen, um wieder die Standard-Signatur des Vereins zu nutzen.','club-manager'); ?></p>
                        <button type="button" class="button" id="tb-save-signature-btn"><?php _e('Signatur speichern','club-manager'); ?></button>
                        <span id="tb-save-signature-status" style="margin-left:8px;font-size:13px"></span>
                    </div>
                </details>
                <script>
                document.getElementById('tb-save-signature-btn').addEventListener('click', function() {
                    const btn = this, status = document.getElementById('tb-save-signature-status');
                    btn.disabled = true; status.textContent = '<?php echo esc_js(__('Speichere…','club-manager')); ?>';
                    const data = new FormData();
                    data.append('action', 'tb_save_email_signature');
                    data.append('nonce', '<?php echo esc_js(wp_create_nonce('tb_save_email_signature')); ?>');
                    data.append('signature', document.getElementById('tb-my-signature').value);
                    fetch(ajaxurl, { method: 'POST', body: data })
                        .then(r => r.json())
                        .then(res => {
                            status.textContent = res.success ? '<?php echo esc_js(__('✓ Gespeichert','club-manager')); ?>' : '<?php echo esc_js(__('Fehler beim Speichern','club-manager')); ?>';
                            btn.disabled = false;
                            setTimeout(() => status.textContent = '', 3000);
                        })
                        .catch(() => { status.textContent = '<?php echo esc_js(__('Fehler beim Speichern','club-manager')); ?>'; btn.disabled = false; });
                });
                </script>
            </td></tr>
        <?php if ( ! empty( $prefill['inbox_id'] ) ): ?>
        <tr><th><?php _e('Aus dem Posteingang','club-manager'); ?></th>
            <td><input type="hidden" name="inbox_id" value="<?php echo (int) $prefill['inbox_id']; ?>">
                <p style="margin-top:0"><?php printf( esc_html__('Übernommen aus der Mail von %s. Der Kopf der Weiterleitung („Von: … Gesendet: …“) wurde entfernt – bitte Text kurz prüfen.','club-manager'), '<strong>' . esc_html( $prefill['inbox_from'] ) . '</strong>' ); ?>
                   <a href="<?php echo esc_url( admin_url( 'admin.php?page=tennis-email&inbox=' . (int) $prefill['inbox_id'] . '&keep_header=1' ) ); ?>"><?php _e('Mit Weiterleitungs-Kopf übernehmen','club-manager'); ?></a></p>
                <?php foreach ( (array) $prefill['inbox_atts'] as $a ): ?><label style="display:block"><input type="checkbox" name="inbox_atts[]" value="<?php echo (int) $a->id; ?>" checked> 📎 <?php echo esc_html( $a->original_name ); ?> <span class="description">(<?php echo esc_html( size_format( (int) $a->size ) ); ?>)</span></label><?php endforeach; ?>
                <?php if ( empty( $prefill['inbox_atts'] ) ): ?><span class="description"><?php _e('Die Mail hatte keine Anhänge.','club-manager'); ?></span><?php endif; ?></td></tr>
        <?php endif; ?>
        <tr><th><?php _e('Versandart','club-manager'); ?></th>
            <td><?php $sm = $prefill['send_mode'] ?? ( $_POST['send_mode'] ?? 'single' ); ?>
                <label style="display:block"><input type="radio" name="send_mode" value="single" <?php checked( $sm !== 'bcc' ); ?>> <?php _e('Einzeln an jedes Mitglied – persönliche Anrede mit {vorname} möglich','club-manager'); ?></label>
                <label style="display:block"><input type="radio" name="send_mode" value="bcc" <?php checked( $sm === 'bcc' ); ?>> <?php printf( esc_html__('Sammelversand per BCC – deutlich schneller (%d Empfänger je Mail), ohne persönliche Anrede','club-manager'), (int) TB_Bulk_Email::bcc_size() ); ?></label>
                <p class="description"><?php _e('In beiden Fällen sieht niemand die Adressen der anderen. Beim Sammelversand steht die Absenderadresse im Feld „An“, Platzhalter wie {vorname} werden entfernt.','club-manager'); ?></p></td></tr>
        <tr><th><?php _e('Anhänge','club-manager'); ?></th>
            <td><input type="file" name="attachments[]" multiple>
                <p class="description"><?php _e('Echte Dateianhänge (PDF, Word, etc.) – anders als eingefügte Bilder, die direkt im Text erscheinen. Die Testmail enthält dieselben Anhänge (auch die angehakten aus dem Posteingang).','club-manager'); ?></p>
            </td></tr>
    </table>

    <p style="margin-top:20px;display:flex;gap:8px;align-items:center;flex-wrap:wrap">
        <input type="email" id="tb-email-test-to" placeholder="<?php esc_attr_e('optional: An diese Adresse testen …','club-manager'); ?>" style="width:260px" title="<?php esc_attr_e('Leer lassen, um die Testmail wie gewohnt an dich selbst zu senden.','club-manager'); ?>">
        <button type="button" class="button button-large" id="tb-email-test-btn" onclick="tbSendTest()">✉️ <?php _e('Testmail senden','club-manager'); ?></button>
        <button type="submit" class="button button-primary button-large" id="tb-email-send-btn" onclick="return tbConfirmSend()">🚀 <?php _e('An alle aktiven Mitglieder senden','club-manager'); ?></button>
    </p>
</form>
</div>

<script>
function tbUpdateSendButtonLabel() {
    const status = document.getElementById('tb-email-recipient-status').value;
    const catSelect = document.getElementById('tb-email-recipient-category');
    const catOption = catSelect.options[catSelect.selectedIndex];
    const catName = catSelect.value !== '0' ? (catOption.dataset.name || catOption.textContent) : '';
    const btn = document.getElementById('tb-email-send-btn');

    let label;
    if ( catName ) {
        label = status === 'active'
            ? '<?php echo esc_js(__('An alle aktiven Mitglieder der Kategorie', 'club-manager')); ?> "' + catName + '" <?php echo esc_js(__('senden', 'club-manager')); ?>'
            : '<?php echo esc_js(__('An alle Mitglieder (auch inaktiv) der Kategorie', 'club-manager')); ?> "' + catName + '" <?php echo esc_js(__('senden', 'club-manager')); ?>';
    } else {
        label = status === 'active'
            ? '<?php echo esc_js(__('An alle aktiven Mitglieder senden', 'club-manager')); ?>'
            : '<?php echo esc_js(__('An alle Mitglieder (auch inaktiv) senden', 'club-manager')); ?>';
    }
    btn.innerHTML = '🚀 ' + label;
}
document.getElementById('tb-email-recipient-status').addEventListener('change', tbUpdateSendButtonLabel);
document.getElementById('tb-email-recipient-category').addEventListener('change', tbUpdateSendButtonLabel);
document.addEventListener('DOMContentLoaded', tbUpdateSendButtonLabel);
</script>

<script>
function tbSendTest() {
    if ( typeof tinyMCE !== 'undefined' && tinyMCE.get('content') ) { tinyMCE.get('content').save(); }

    const btn = document.getElementById('tb-email-test-btn');
    const noticeEl = document.getElementById('tb-email-test-notice');
    btn.disabled = true;
    noticeEl.innerHTML = '<p>⏳ <?php echo esc_js(__('Sende Testmail …','club-manager')); ?></p>';

    const body = new FormData();   // FormData statt URLSearchParams, damit auch Dateien mitgehen
    body.set('action', 'tb_email_send_test');
    body.set('_ajax_nonce', '<?php echo wp_create_nonce('tb_email_send_test'); ?>');
    body.set('subject', document.getElementById('tb-email-subject').value);
    body.set('content', document.getElementById('content').value);
    body.set('from_name', document.getElementById('tb-email-from-name').value);
    body.set('from_email', document.getElementById('tb-email-from-email').value);
    body.set('reply_to', document.getElementById('tb-email-reply-to').value);
    body.set('cc', document.getElementById('tb-email-cc').value);
    body.set('test_to', document.getElementById('tb-email-test-to').value);
    // Anhänge: Mail aus dem Posteingang (angehakte Anhänge) und neu ausgewählte Dateien
    const inboxId = document.querySelector('#tb-email-form input[name="inbox_id"]');
    if ( inboxId ) body.set('inbox_id', inboxId.value);
    document.querySelectorAll('#tb-email-form input[name="inbox_atts[]"]:checked').forEach(c => body.append('inbox_atts[]', c.value));
    const fileInput = document.querySelector('#tb-email-form input[name="attachments[]"]');
    if ( fileInput ) Array.from(fileInput.files).forEach(f => body.append('attachments[]', f));

    // Aktion auch in der Adresse: Sind die Anhänge größer als das Upload-Limit des Servers, verwirft PHP alle Formularfelder –
    // so erreicht die Anfrage trotzdem den Handler, der dann eine verständliche Meldung liefert.
    fetch('<?php echo admin_url('admin-ajax.php'); ?>?action=tb_email_send_test', { method: 'POST', body: body })
        .then(r => r.json())
        .then(res => {
            noticeEl.innerHTML = '<div class="notice ' + (res.success ? 'notice-success' : 'notice-warning') + '" style="max-width:700px"><p>' +
                (res.success ? '✓ ' : '⚠ ') + (res.data && res.data.message ? res.data.message : '') + '</p></div>';
        })
        .catch(() => {
            noticeEl.innerHTML = '<div class="notice notice-error" style="max-width:700px"><p><?php echo esc_js(__('Testmail-Anfrage fehlgeschlagen. Bitte erneut versuchen.','club-manager')); ?></p></div>';
        })
        .finally(() => { btn.disabled = false; });
}
function tbConfirmSend() {
    if ( typeof tinyMCE !== 'undefined' && tinyMCE.get('content') ) { tinyMCE.get('content').save(); }
    return confirm('<?php echo esc_js(__('E-Mail jetzt an alle passenden Empfänger senden? Dies kann nicht rückgängig gemacht werden.','club-manager')); ?>');
}
</script>
