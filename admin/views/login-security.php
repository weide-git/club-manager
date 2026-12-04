<?php if ( ! defined('ABSPATH') ) exit;
if ( ! current_user_can('administrator') ) wp_die( __('Nur für Administratoren.', 'club-manager') );
$o2 = TB_Login_Security::other_2fa(); $oc = TB_Login_Security::other_captcha();
?>
<div class="wrap tb-admin">
<h1>🔒 <?php _e('Anmeldung & Sicherheit','club-manager'); ?></h1>
<p class="description" style="max-width:860px"><?php _e('Gilt für jede Anmeldung an der Webseite (wp-login.php und alle Anmeldeformulare, die dorthin senden) – für Administratoren, Helfer und Mitglieder. Alles ist standardmäßig ausgeschaltet.','club-manager'); ?></p>
<?php if ( ! empty($_GET['updated']) ): ?><div class="notice notice-success is-dismissible"><p><?php _e('Gespeichert.','club-manager'); ?></p></div><?php endif; ?>
<form method="post" action="<?php echo esc_url( admin_url('admin-post.php') ); ?>" style="max-width:860px">
<?php wp_nonce_field('tb_login_security'); ?><input type="hidden" name="action" value="tb_login_security_save">

<h2><?php _e('Captcha bei der Anmeldung','club-manager'); ?></h2>
<?php if ( $oc ): ?><p class="notice notice-info inline" style="padding:8px 12px"><?php printf( esc_html__('Das Plugin „%s“ schützt die Anmeldung bereits – der Club Manager schaltet sein Captcha dort nicht zusätzlich ein.','club-manager'), esc_html( $oc ) ); ?></p><?php endif; ?>
<p><label><input type="checkbox" name="login_captcha" value="1" <?php checked( TB_Database::get_setting('login_captcha','0'), '1' ); ?> <?php disabled( (bool) $oc ); ?>> <?php _e('Captcha im Anmeldeformular verlangen','club-manager'); ?></label><br>
<span class="description" style="margin-left:22px"><?php echo TB_Captcha::is_enabled() ? esc_html( sprintf( __('Verwendet den %s-Schlüssel aus den Einstellungen (wie beim Beitrittsformular).','club-manager'), TB_Captcha::provider() === 'hcaptcha' ? 'hCaptcha' : 'reCAPTCHA' ) ) : '<span style="color:#b32d2e">' . esc_html__('Wirkt erst, wenn unter Einstellungen ein Captcha mit Schlüssel eingerichtet ist.','club-manager') . '</span>'; ?></span></p>

<h2><?php _e('Fehlversuche bremsen','club-manager'); ?></h2>
<p><label><input type="checkbox" name="login_limit" value="1" <?php checked( TB_Database::get_setting('login_limit','0'), '1' ); ?>> <?php _e('Nach','club-manager'); ?></label>
<input type="number" name="login_limit_attempts" min="3" max="20" value="<?php echo (int) TB_Login_Security::limit_tries(); ?>" style="width:60px"> <?php _e('Fehlversuchen von derselben Adresse für','club-manager'); ?>
<input type="number" name="login_limit_minutes" min="5" max="1440" value="<?php echo (int) TB_Login_Security::limit_mins(); ?>" style="width:70px"> <?php _e('Minuten sperren','club-manager'); ?></p>

<h2><?php _e('Angemeldet bleiben','club-manager'); ?></h2>
<p><?php _e('Mit dem Häkchen „Angemeldet bleiben“ gilt die Anmeldung','club-manager'); ?> <input type="number" name="login_remember_days" min="1" max="365" value="<?php echo (int) TB_Login_Security::remember_days(); ?>" style="width:70px"> <?php _e('Tage (WordPress-Standard: 14). Ohne Häkchen endet sie nach 2 Tagen bzw. beim Schließen des Browsers.','club-manager'); ?></p>

<h2><?php _e('Zwei-Faktor-Anmeldung','club-manager'); ?></h2>
<?php if ( $o2 ): ?><p class="notice notice-info inline" style="padding:8px 12px"><?php printf( esc_html__('Das Plugin „%s“ ist für die Zwei-Faktor-Anmeldung zuständig – der Club Manager fragt deshalb keinen eigenen zweiten Faktor ab.','club-manager'), esc_html( $o2 ) ); ?></p><?php endif; ?>
<?php foreach ( TB_Login_Security::MODES as $k => $l ): ?><label style="display:block;margin:3px 0"><input type="radio" name="twofa_mode" value="<?php echo esc_attr($k); ?>" <?php checked( TB_Login_Security::mode(), $k ); ?> <?php disabled( (bool) $o2 && $k !== 'off' ); ?>> <?php echo esc_html( ucfirst( $l ) ); ?></label><?php endforeach; ?>
<p style="margin-top:10px"><strong><?php _e('Erlaubte Verfahren','club-manager'); ?>:</strong>
<label style="margin-left:10px"><input type="checkbox" name="twofa_allow_app" value="1" <?php checked( TB_Login_Security::allow_app() ); ?>> <?php _e('Authenticator-App (empfohlen)','club-manager'); ?></label>
<label style="margin-left:10px"><input type="checkbox" name="twofa_allow_email" value="1" <?php checked( TB_Login_Security::allow_email() ); ?>> <?php _e('Code per E-Mail (einfacher für ältere Helfer)','club-manager'); ?></label></p>
<p class="description"><?php _e('Jeder richtet seinen zweiten Faktor im eigenen Profil ein (Benutzer → Profil) und erhält dabei 10 Notfallcodes. Bei Pflicht ohne Einrichtung kommt bei der nächsten Anmeldung ein Code per E-Mail – oder, wenn nur die App erlaubt ist, die Einrichtung der App direkt im Anmeldefenster. Ein Administrator kann den zweiten Faktor eines Benutzers im Profil zurücksetzen (Handy verloren).','club-manager'); ?></p>
<p class="description"><?php printf( esc_html__('Zurzeit nutzen %d Benutzer einen zweiten Faktor.','club-manager'), TB_Login_Security::count_users() ); ?></p>
<div style="background:#fff8e5;border:1px solid #f0c27a;border-radius:6px;padding:8px 14px;margin:10px 0"><?php _e('<strong>Vor dem Einschalten der Pflicht:</strong> im Systemstatus eine Testmail senden – ohne funktionierenden Mailversand kommt der E-Mail-Code nicht an. <strong>Notfall</strong> (niemand kommt mehr hinein): in der Datei wp-config.php die Zeile <code>define( \'TB_DISABLE_2FA\', true );</code> ergänzen; danach wieder entfernen.','club-manager'); ?></div>
<?php submit_button( __('Speichern','club-manager') ); ?>
</form>
</div>
