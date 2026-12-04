<?php if ( ! defined('ABSPATH') ) exit;
if ( ! TB_Roles::user_can('tb_send_emails') ) wp_die( __('Keine Berechtigung.', 'club-manager') );
$is_admin = current_user_can('administrator');
$base = admin_url( 'admin.php?page=tennis-email&view=inbox' );
$post = admin_url( 'admin-post.php' );
$show = absint( $_GET['mail'] ?? 0 );
$filter = in_array( $_GET['f'] ?? '', [ 'hidden', 'ignored' ], true ) ? $_GET['f'] : 'open';
$dt = fn( $v ) => $v ? date_i18n( 'd.m.Y H:i', strtotime( $v ) ) : '';
?>
<div class="wrap tb-admin">
<h1>📥 <?php _e('Posteingang für Rundmails','club-manager'); ?></h1>
<p><a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=tennis-email' ) ); ?>">✉️ <?php _e('Neue E-Mail schreiben','club-manager'); ?></a> <a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=tennis-email&view=archive' ) ); ?>">📜 <?php _e('Archiv','club-manager'); ?></a></p>

<?php if ( ! TB_Inbox::enabled() ): ?>
    <div class="notice notice-info inline"><p><?php _e('Der Posteingang ist ausgeschaltet.','club-manager'); ?> <?php echo $is_admin ? esc_html__('Unten einschalten.','club-manager') : esc_html__('Ein Administrator kann ihn einschalten.','club-manager'); ?></p></div>
<?php elseif ( $show && ( $m = TB_Inbox::get( $show ) ) ): $atts = TB_Inbox::attachments( $m->id ); TB_Inbox::mark_read( $m->id ); ?>
    <p><a href="<?php echo esc_url( $base ); ?>">← <?php _e('zur Liste','club-manager'); ?></a></p>
    <h2 style="margin-bottom:2px"><?php echo esc_html( $m->subject ?: __('(ohne Betreff)','club-manager') ); ?></h2>
    <p style="margin-top:0" class="description"><?php printf( esc_html__('Von %1$s &lt;%2$s&gt; · %3$s','club-manager'), esc_html( $m->from_name ?: $m->from_email ), esc_html( $m->from_email ), esc_html( $dt( $m->mail_date ) ) ); ?>
        <?php if ( $m->status === 'used' ): ?> · <span style="color:#1a7f37">✓ <?php printf( esc_html__('als Rundmail verschickt am %s','club-manager'), esc_html( $dt( $m->used_at ) ) ); ?></span><?php endif; ?></p>
    <p style="display:flex;gap:8px;flex-wrap:wrap">
        <a class="button button-primary button-large" href="<?php echo esc_url( admin_url( 'admin.php?page=tennis-email&inbox=' . $m->id ) ); ?>">📨 <?php _e('Als Rundmail übernehmen','club-manager'); ?></a>
        <?php foreach ( [ 'hidden' => __('Ausblenden','club-manager'), 'read' => __('Wieder einblenden','club-manager'), 'new' => __('Als ungelesen markieren','club-manager'), 'delete' => __('Löschen','club-manager') ] as $st => $lbl ):
            if ( $st === 'read' && $m->status !== 'hidden' ) continue; if ( $st === 'hidden' && $m->status === 'hidden' ) continue; if ( $st === 'new' && ! in_array( $m->status, [ 'new', 'read' ], true ) ) continue; ?>
        <form method="post" action="<?php echo esc_url( $post ); ?>" <?php echo $st === 'delete' ? 'onsubmit="return confirm(' . esc_attr( wp_json_encode( TB_Inbox::delete_on_server() ? __('Diese Mail endgültig löschen – auch im Postfach?','club-manager') : __('Diese Mail im Club Manager löschen? Im Postfach bleibt sie erhalten.','club-manager') ) ) . ')"' : ''; ?>><?php wp_nonce_field( 'tb_inbox_status_' . $m->id ); ?><input type="hidden" name="action" value="tb_inbox_status"><input type="hidden" name="id" value="<?php echo (int) $m->id; ?>"><input type="hidden" name="status" value="<?php echo esc_attr( $st ); ?>"><button class="button"><?php echo esc_html( $lbl ); ?></button></form>
        <?php endforeach; ?></p>
    <?php if ( $atts ): ?><p>📎 <?php echo implode( ' · ', array_map( fn( $a ) => '<a href="' . esc_url( TB_Media::url( $a->id ) ) . '" target="_blank">' . esc_html( $a->original_name ) . '</a> <span class="description">(' . esc_html( size_format( (int) $a->size ) ) . ')</span>', $atts ) ); ?></p><?php endif; ?>
    <iframe sandbox="" style="width:100%;max-width:900px;height:70vh;border:1px solid #ddd;border-radius:8px;background:#fff" srcdoc="<?php echo esc_attr( '<!DOCTYPE html><html><head><meta charset="utf-8"><base target="_blank"><style>body{font-family:Arial,sans-serif;font-size:14px;margin:16px;color:#222}img{max-width:100%;height:auto}</style></head><body>' . TB_Inbox::display_html( $m ) . '</body></html>' ); ?>"></iframe>
    <p class="description"><?php _e('Vorschau ohne Skripte. Beim Übernehmen kannst du Betreff, Text und Anhänge noch anpassen.','club-manager'); ?></p>
<?php else: $pg = max( 1, absint( $_GET['pg'] ?? 1 ) ); $rows = TB_Inbox::list( $filter, $pg ); $total = TB_Inbox::count( $filter ); $pages = max( 1, (int) ceil( $total / TB_Inbox::PER_PAGE ) ); ?>
    <form method="post" action="<?php echo esc_url( $post ); ?>" style="margin:8px 0"><?php wp_nonce_field( 'tb_inbox_fetch' ); ?><input type="hidden" name="action" value="tb_inbox_fetch">
        <button class="button button-primary">🔄 <?php _e('Jetzt abrufen','club-manager'); ?></button>
        <span class="description"><?php $lf = TB_Database::get_setting( 'inbox_last_fetch', '' ); echo $lf ? sprintf( esc_html__('Zuletzt abgerufen: %s','club-manager'), esc_html( $dt( $lf ) ) ) : esc_html__('Noch nicht abgerufen.','club-manager'); ?>
            <?php echo TB_Inbox::auto_fetch() ? ' · ' . esc_html__('wird stündlich automatisch abgerufen','club-manager') : ''; ?>
            · <?php printf( esc_html__('je Abruf die %d neuesten Mails','club-manager'), TB_Inbox::PER_FETCH ); ?></span></form>
    <?php if ( $filter === 'open' && ( $nu = TB_Inbox::count_used() ) ): ?>
    <form method="post" action="<?php echo esc_url( $post ); ?>" style="margin:4px 0" onsubmit="return confirm(<?php echo esc_attr( wp_json_encode( sprintf( TB_Inbox::delete_on_server() ? __('Alle %d als Rundmail verschickten Mails endgültig löschen – auch im Postfach?','club-manager') : __('Alle %d als Rundmail verschickten Mails im Club Manager löschen? Im Postfach bleiben sie erhalten.','club-manager'), $nu ) ) ); ?>)"><?php wp_nonce_field( 'tb_inbox_delete_used' ); ?><input type="hidden" name="action" value="tb_inbox_delete_used">
        <button class="button">🗑 <?php printf( esc_html__('Verschickte löschen (%d)','club-manager'), $nu ); ?></button></form>
    <?php endif; ?>
    <p class="subsubsub" style="float:none"><a href="<?php echo esc_url( $base ); ?>" class="<?php echo $filter === 'open' ? 'current' : ''; ?>"><?php _e('Posteingang','club-manager'); ?></a> | <a href="<?php echo esc_url( $base . '&f=hidden' ); ?>" class="<?php echo $filter === 'hidden' ? 'current' : ''; ?>"><?php _e('Ausgeblendet','club-manager'); ?></a><?php if ( TB_Inbox::allowed() ): ?> | <a href="<?php echo esc_url( $base . '&f=ignored' ); ?>" class="<?php echo $filter === 'ignored' ? 'current' : ''; ?>"><?php _e('Nicht erlaubte Absender','club-manager'); ?></a><?php endif; ?></p>
    <table class="widefat striped tb-responsive-table" style="max-width:1100px"><thead><tr><th style="width:140px"><?php _e('Eingang','club-manager'); ?></th><th style="width:240px"><?php _e('Von','club-manager'); ?></th><th><?php _e('Betreff','club-manager'); ?></th><th style="width:170px"></th></tr></thead><tbody>
    <?php if ( ! $rows ): ?><tr><td colspan="4"><?php _e('Keine Mails.','club-manager'); ?> <?php echo $filter === 'open' ? esc_html__('Leite Mails, die an die Mitglieder gehen sollen, an das Vereinspostfach weiter und klicke „Jetzt abrufen“.','club-manager') : ''; ?></td></tr><?php endif; ?>
    <?php foreach ( $rows as $r ): ?><tr style="<?php echo $r->status === 'new' ? 'font-weight:600' : ''; ?>"><td><?php echo esc_html( $dt( $r->mail_date ) ); ?></td><td><?php echo esc_html( $r->from_name ?: $r->from_email ); ?><br><span class="description" style="font-weight:400"><?php echo esc_html( $r->from_email ); ?></span></td>
        <td><a href="<?php echo esc_url( $base . '&mail=' . $r->id ); ?>"><?php echo esc_html( $r->subject ?: __('(ohne Betreff)','club-manager') ); ?></a><?php echo $r->status === 'used' ? ' <span style="color:#1a7f37;font-weight:400">✓ ' . esc_html__('verschickt','club-manager') . '</span>' : ''; ?></td>
        <td style="white-space:nowrap"><?php if ( $r->status !== 'ignored' ): ?><a class="button button-small" href="<?php echo esc_url( admin_url( 'admin.php?page=tennis-email&inbox=' . $r->id ) ); ?>">📨 <?php _e('Übernehmen','club-manager'); ?></a><?php endif; ?>
            <form method="post" action="<?php echo esc_url( $post ); ?>" style="display:inline" onsubmit="return confirm(<?php echo esc_attr( wp_json_encode( TB_Inbox::delete_on_server() ? __('Diese Mail endgültig löschen – auch im Postfach?','club-manager') : __('Diese Mail im Club Manager löschen? Im Postfach bleibt sie erhalten.','club-manager') ) ); ?>)"><?php wp_nonce_field( 'tb_inbox_status_' . $r->id ); ?><input type="hidden" name="action" value="tb_inbox_status"><input type="hidden" name="id" value="<?php echo (int) $r->id; ?>"><input type="hidden" name="status" value="delete"><input type="hidden" name="back" value="<?php echo esc_attr( $filter . '|' . ( $pg ?? 1 ) ); ?>"><button class="button button-small" title="<?php esc_attr_e('Löschen','club-manager'); ?>">🗑</button></form></td></tr><?php endforeach; ?>
    </tbody></table>
    <?php if ( $pages > 1 ): $fq = $filter !== 'open' ? '&f=' . $filter : ''; ?>
    <p style="max-width:1100px;display:flex;justify-content:space-between;align-items:center">
        <span><?php if ( $pg > 1 ): ?><a class="button" href="<?php echo esc_url( $base . $fq . '&pg=' . ( $pg - 1 ) ); ?>">← <?php _e('Neuere','club-manager'); ?></a><?php endif; ?></span>
        <span class="description"><?php printf( esc_html__('Seite %1$d von %2$d · %3$d Mails','club-manager'), $pg, $pages, $total ); ?></span>
        <span><?php if ( $pg < $pages ): ?><a class="button" href="<?php echo esc_url( $base . $fq . '&pg=' . ( $pg + 1 ) ); ?>"><?php _e('Ältere anzeigen','club-manager'); ?> →</a><?php endif; ?></span></p>
    <?php endif; ?>
<?php endif; ?>

<?php if ( $is_admin ): ?>
<details style="margin-top:24px;max-width:900px" <?php echo TB_Inbox::enabled() ? '' : 'open'; ?>><summary style="cursor:pointer;font-weight:600"><?php _e('Einstellungen Posteingang','club-manager'); ?></summary>
    <form method="post" action="<?php echo esc_url( $post ); ?>" style="background:#f9f9f9;border:1px solid #ddd;border-radius:8px;padding:10px 18px;margin-top:8px">
        <?php wp_nonce_field( 'tb_inbox_settings' ); ?><input type="hidden" name="action" value="tb_inbox_settings">
        <?php if ( ! TB_Inbox::configured() ): ?><p style="color:#b32d2e">⚠ <?php printf( esc_html__('Zuerst unter %s den IMAP-Server und die Zugangsdaten des Vereinspostfachs eintragen.','club-manager'), '<a href="' . esc_url( admin_url( 'admin.php?page=tennis-booking-settings' ) ) . '">' . esc_html__('Verwaltung → Einstellungen → E-Mail','club-manager') . '</a>' ); ?></p><?php endif; ?>
        <p><label><input type="checkbox" name="inbox_enabled" value="1" <?php checked( TB_Inbox::enabled() ); ?>> <strong><?php _e('Posteingang einschalten','club-manager'); ?></strong></label><br>
            <span class="description" style="margin-left:22px"><?php _e('Abrufen verändert im Postfach nichts; gelöscht wird nur, wenn du eine Mail löschst (siehe unten).','club-manager'); ?></span></p>
        <p><label><input type="checkbox" name="inbox_delete_server" value="1" <?php checked( TB_Inbox::delete_on_server() ); ?>> <?php _e('Löschen im Club Manager löscht die Mail auch im Postfach','club-manager'); ?></label><br>
            <span class="description" style="margin-left:22px"><?php _e('Ohne Häkchen wird nur im Club Manager gelöscht; die Mail wird trotzdem nicht erneut abgerufen.','club-manager'); ?></span></p>
        <p><label><input type="checkbox" name="inbox_mark_seen" value="1" <?php checked( TB_Inbox::mark_seen() ); ?>> <?php _e('Abgeholte Mails im Postfach als gelesen markieren','club-manager'); ?></label><br>
            <span class="description" style="margin-left:22px"><?php _e('Nur Mails, die in den Posteingang übernommen werden. Mails von nicht erlaubten Absendern bleiben ungelesen.','club-manager'); ?></span></p>
        <p><label><input type="checkbox" name="inbox_auto" value="1" <?php checked( TB_Database::get_setting( 'inbox_auto', '0' ), '1' ); ?>> <?php _e('stündlich automatisch abrufen','club-manager'); ?></label></p>
        <p><label><?php _e('Ordner','club-manager'); ?> <input type="text" name="inbox_folder" value="<?php echo esc_attr( TB_Inbox::folder() ); ?>" style="width:180px"></label> &nbsp;
           <label><?php _e('Mails der letzten','club-manager'); ?> <input type="number" name="inbox_days" min="1" max="90" value="<?php echo (int) TB_Inbox::days(); ?>" style="width:60px"> <?php _e('Tage abrufen','club-manager'); ?></label> &nbsp;
           <label><?php _e('im Club Manager behalten:','club-manager'); ?> <input type="number" name="inbox_keep_days" min="7" max="730" value="<?php echo (int) TB_Inbox::keep_days(); ?>" style="width:70px"> <?php _e('Tage','club-manager'); ?></label></p>
        <p><label><?php _e('Nur Mails von diesen Absendern anzeigen (Adressen oder Domains, mit Komma; leer = alle)','club-manager'); ?><br><input type="text" name="inbox_allowed" class="large-text" value="<?php echo esc_attr( implode( ', ', TB_Inbox::allowed() ) ); ?>" placeholder="vorstand@verein.de, beispiel.de"></label><br>
            <span class="description"><?php _e('Tipp: Ein eigenes Postfach (z. B. rundmail@…) nutzen, an das Vorstandsmitglieder Mails weiterleiten, die an alle gehen sollen. Dann hier die Adressen der Vorstandsmitglieder eintragen – so landet kein Spam im Posteingang.','club-manager'); ?></span></p>
        <p><label><?php _e('Empfänger je BCC-Sammelmail','club-manager'); ?> <input type="number" name="bulk_email_bcc_size" min="5" max="100" value="<?php echo (int) TB_Bulk_Email::bcc_size(); ?>" style="width:60px"></label> <span class="description"><?php _e('Viele Mailserver erlauben 50–100 Empfänger je Mail; 40 ist ein sicherer Wert.','club-manager'); ?></span></p>
        <p><label><input type="checkbox" name="bulk_email_single_copy" value="1" <?php checked( TB_Bulk_Email::single_copy() ); ?>> <?php _e('Absender bekommt bei Sammelmails nur eine Kopie','club-manager'); ?></label><br><span class="description"><?php _e('Sonst entsteht je BCC-Paket eine Mail im Postfach des Absenders (bei 120 Empfängern also drei) – das wirkt, als hätte die Absenderadresse mehrere Mails bekommen. Nur das erste Paket geht an die Absenderadresse, die übrigen nur per BCC.','club-manager'); ?></span></p>
        <p style="display:flex;gap:8px"><?php submit_button( __('Speichern','club-manager'), 'primary', 'submit', false ); ?> <button class="button" name="test" value="1"><?php _e('Speichern und Verbindung testen','club-manager'); ?></button></p>
    </form></details>
<?php endif; ?>
</div>
