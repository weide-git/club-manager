<?php if ( ! defined('ABSPATH') ) exit;
if ( ! current_user_can('administrator') ) wp_die( __('Nur für Administratoren.', 'club-manager') );
$checks  = TB_Status::checks();
$overall = TB_Status::overall( $checks );
$icon  = [ 'ok' => '✔', 'warn' => '⚠', 'error' => '✖', 'info' => 'ℹ' ];
$color = [ 'ok' => '#1a7f37', 'warn' => '#b45309', 'error' => '#b32d2e', 'info' => '#4a76a8' ];
$banner = [ 'ok' => [ '#e7f6ea', '#9bd3a6', 'Alles in Ordnung – der Club Manager läuft sauber.' ], 'warn' => [ '#fff7e6', '#f0cf8a', 'Es gibt Hinweise, die du dir ansehen solltest.' ], 'error' => [ '#fdecea', '#f1aeb5', 'Es gibt Probleme, die behoben werden müssen.' ] ][ $overall ];
$groups = []; foreach ( $checks as $c ) $groups[ $c['group'] ][] = $c;
?>
<div class="wrap tb-admin">
<h1>🩺 <?php _e('Systemstatus', 'club-manager'); ?></h1>
<?php if ( ! empty($_GET['mail_ok']) ): ?><div class="notice notice-success is-dismissible"><p><?php _e('Testmail wurde an deine E-Mail-Adresse gesendet. Prüfe dein Postfach (auch den Spam-Ordner).','club-manager'); ?></p></div><?php endif; ?>
<?php if ( ! empty($_GET['mail_failed']) ): ?><div class="notice notice-error is-dismissible"><p><?php _e('Die Testmail konnte nicht gesendet werden. Bitte die Mail-Einstellungen der Webseite (SMTP) prüfen.','club-manager'); ?></p></div><?php endif; ?>
<div style="max-width:900px;background:<?php echo $banner[0]; ?>;border:1px solid <?php echo $banner[1]; ?>;border-radius:6px;padding:12px 18px;margin:12px 0;font-size:14px"><strong><?php echo esc_html( $banner[2] ); ?></strong></div>
<p><form method="post" action="<?php echo admin_url('admin-post.php'); ?>" style="display:inline"><?php wp_nonce_field('tb_status_testmail'); ?><input type="hidden" name="action" value="tb_status_testmail"><button class="button">✉ <?php _e('Testmail an meine Adresse senden','club-manager'); ?></button></form>
   <a class="button" href="<?php echo esc_url( admin_url('admin.php?page=tennis-status') ); ?>">↻ <?php _e('Neu prüfen','club-manager'); ?></a></p>
<?php foreach ( $groups as $name => $items ): ?>
    <h2 style="margin-top:22px"><?php echo esc_html($name); ?></h2>
    <table class="widefat striped" style="max-width:900px">
        <?php foreach ( $items as $c ): ?>
        <tr>
            <td style="width:28px;color:<?php echo $color[$c['status']]; ?>;font-size:16px;font-weight:700;text-align:center"><?php echo $icon[$c['status']]; ?></td>
            <td style="width:34%"><strong><?php echo esc_html($c['label']); ?></strong></td>
            <td><?php echo esc_html($c['detail']); ?></td>
        </tr>
        <?php endforeach; ?>
    </table>
<?php endforeach; ?>
<?php $slow = TB_Status::slow_cfg(); $log = get_option( 'tb_slow_log', [] ); if ( ! is_array( $log ) ) $log = []; ?>
<h2 style="margin-top:22px">⏱ <?php _e('Zeitmessung langsamer Seiten','club-manager'); ?></h2>
<?php if ( ! empty($_GET['slow_saved']) ): ?><div class="notice notice-success is-dismissible"><p><?php _e('Gespeichert.','club-manager'); ?></p></div><?php endif; ?>
<form method="post" action="<?php echo admin_url('admin-post.php'); ?>" style="max-width:900px">
    <?php wp_nonce_field('tb_status_slowcfg'); ?><input type="hidden" name="action" value="tb_status_slowcfg">
    <p><label><input type="checkbox" name="on" value="1" <?php checked($slow['on']); ?>> <?php _e('Seiten des Club Managers aufzeichnen, die länger als','club-manager'); ?></label>
       <input type="number" name="sec" min="1" max="60" value="<?php echo (int)$slow['sec']; ?>" style="width:60px"> <?php _e('Sekunden brauchen (Standard: aus)','club-manager'); ?>
       <button class="button button-primary"><?php _e('Speichern','club-manager'); ?></button>
       <button class="button" name="clear" value="1"><?php _e('Liste leeren','club-manager'); ?></button></p>
    <p class="description"><?php _e('Hilft herauszufinden, warum eine Seite manchmal sehr lange lädt (z. B. nach einer Pause auf dem Server). Es werden nur Seite, Zeitpunkt und Dauer gespeichert (die letzten 50). „Cron“ = in diesem Aufruf lief auch eine Hintergrundaufgabe mit. Tritt die Verzögerung auch bei sehr kleinen Seiten auf, liegt es meist am Server (kalter PHP-Start) und nicht am Club Manager.','club-manager'); ?></p>
</form>
<?php if ( $log ): ?>
<table class="widefat striped" style="max-width:900px"><thead><tr><th><?php _e('Zeitpunkt','club-manager'); ?></th><th><?php _e('Seite','club-manager'); ?></th><th><?php _e('Dauer','club-manager'); ?></th><th><?php _e('DB-Abfragen','club-manager'); ?></th><th><?php _e('Speicher','club-manager'); ?></th><th>Cron</th></tr></thead>
<?php foreach ( $log as $l ): ?><tr><td><?php echo esc_html( date_i18n('d.m. H:i:s', (int)$l['t']) ); ?></td><td><?php echo esc_html($l['page']); ?></td><td><strong><?php echo esc_html( str_replace('.', ',', (string)$l['sec']) ); ?> s</strong></td><td><?php echo (int)$l['db']; ?></td><td><?php echo (int)$l['mem']; ?> MB</td><td><?php echo ! empty($l['cron']) ? 'ja' : '–'; ?></td></tr><?php endforeach; ?>
</table>
<?php elseif ( $slow['on'] ): ?><p class="description"><?php _e('Noch keine langsame Seite aufgezeichnet.','club-manager'); ?></p><?php endif; ?>
<p class="description" style="margin-top:14px"><?php _e('✔ in Ordnung · ⚠ Hinweis · ✖ Problem · ℹ Information','club-manager'); ?></p>
</div>
