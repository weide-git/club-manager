<?php if ( ! defined('ABSPATH') ) exit; ?>
<div class="wrap tb-admin">
<h1><?php _e('Club Manager – Einstellungen', 'club-manager'); ?></h1>

<form method="post" action="<?php echo admin_url('admin-post.php'); ?>">
    <?php wp_nonce_field('tb_settings'); ?>
    <input type="hidden" name="action" value="tb_save_settings">

    <!-- ── Verein (zentral für alle Ausdrucke) ─────────────── -->
    <h2 data-tbtab="verein"><?php _e('Verein – Name und Logo für Ausdrucke', 'club-manager'); ?></h2>
    <table class="form-table">
        <tr><th><?php _e('Vereinsname','club-manager'); ?></th>
            <td><input type="text" name="club_print_name" class="regular-text" value="<?php echo esc_attr( (string) TB_Database::get_setting( 'club_print_name', '' ) ); ?>" placeholder="<?php echo esc_attr( TB_Club::name() ); ?>">
            <p class="description"><?php _e('Erscheint im Kopf von Protokollen, Vorstandsbericht und Spenden-Dokumenten. Leer = Name aus den Spenden-Einstellungen bzw. der Webseite.','club-manager'); ?></p></td></tr>
        <tr><th><?php _e('Vereinslogo','club-manager'); ?></th><td>
            <?php $club_logo = TB_Club::logo_url(); ?>
            <img id="tb-club-logo-img" src="<?php echo esc_url( $club_logo ); ?>" alt="" style="max-height:70px;display:<?php echo $club_logo ? 'block' : 'none'; ?>;margin-bottom:6px">
            <input type="hidden" name="club_logo_id" id="tb-club-logo-id" value="<?php echo (int) TB_Club::logo_id(); ?>">
            <button type="button" class="button" id="tb-club-logo-pick"><?php _e('Logo aus Mediathek wählen','club-manager'); ?></button>
            <button type="button" class="button" id="tb-club-logo-clear"><?php _e('Entfernen','club-manager'); ?></button>
            <p class="description"><?php _e('Ein Logo für alle Ausdrucke: Protokolle, Vorstandsbericht, Zuwendungsbestätigung, Vereinbarung und Verzichtserklärung.','club-manager'); ?></p>
            <script>jQuery(function($){ let f; $('#tb-club-logo-pick').on('click', function(e){ e.preventDefault(); if (!f) { f = wp.media({ title: <?php echo wp_json_encode( __('Vereinslogo wählen','club-manager') ); ?>, library: { type: 'image' }, multiple: false, button: { text: <?php echo wp_json_encode( __('Logo übernehmen','club-manager') ); ?> } }); f.on('select', function(){ const a = f.state().get('selection').first().toJSON(); $('#tb-club-logo-id').val(a.id); $('#tb-club-logo-img').attr('src', (a.sizes && a.sizes.medium) ? a.sizes.medium.url : a.url).show(); }); } f.open(); }); $('#tb-club-logo-clear').on('click', function(){ $('#tb-club-logo-id').val(0); $('#tb-club-logo-img').hide().attr('src',''); }); });</script>
        </td></tr>
    </table>

    <!-- ── Öffnungszeiten ─────────────────────────────────── -->
    <h2 data-tbtab="buchung"><?php _e('Öffnungszeiten & Buchungsregeln', 'club-manager'); ?></h2>
    <table class="form-table">
        <tr><th><?php _e('Öffnungszeit','club-manager'); ?></th>
            <td><input type="time" name="open_time" value="<?php echo esc_attr($settings['open_time']); ?>"></td></tr>
        <tr><th><?php _e('Schließzeit','club-manager'); ?></th>
            <td><input type="time" name="close_time" value="<?php echo esc_attr($settings['close_time']); ?>"></td></tr>
        <tr><th><?php _e('Slot-Dauer (Minuten)','club-manager'); ?></th>
            <td><select name="slot_duration">
                <?php foreach ([30,60,90,120] as $d): ?>
                <option value="<?php echo $d; ?>" <?php selected($settings['slot_duration'],$d); ?>><?php echo $d; ?> Min.</option>
                <?php endforeach; ?>
            </select></td></tr>
        <tr><th><?php _e('Max. Vorausbuchungstage','club-manager'); ?></th>
            <td><input type="number" name="max_advance_days" value="<?php echo esc_attr($settings['max_advance_days']); ?>" min="1" max="365" class="small-text"></td></tr>
        <tr><th><?php _e('Login erforderlich','club-manager'); ?></th>
            <td><label><input type="checkbox" name="require_login" value="1" <?php checked($settings['require_login'],1); ?>>
                <?php _e('Nur eingeloggte Benutzer können buchen','club-manager'); ?></label></td></tr>
        <tr><th><?php _e('Buchungsdetails nur für Eingeloggte','club-manager'); ?></th>
            <td><label><input type="checkbox" name="details_require_login" value="1" <?php checked($settings['details_require_login']??1,1); ?>>
                <?php _e('Name/E-Mail im Formular nur für eingeloggte Besucher','club-manager'); ?></label></td></tr>
        <tr><th><?php _e('WP-User automatisch anlegen','club-manager'); ?></th>
            <td><label><input type="checkbox" name="auto_create_wp_user" value="1" <?php checked($settings['auto_create_wp_user']??1,1); ?>>
                <?php _e('Buchende Gäste werden als WordPress-Subscriber angelegt','club-manager'); ?></label></td></tr>
        <tr><th><?php _e('Zahlung erforderlich','club-manager'); ?></th>
            <td><label><input type="checkbox" name="require_payment" value="1" <?php checked($settings['require_payment'],1); ?>>
                <?php _e('Zahlung vor Buchungsbestätigung verlangen (online, mit den unter „Online-Zahlung“ eingeschalteten Zahlungsarten). Wenn deaktiviert oder keine Zahlungsart eingerichtet: sofortige Bestätigung.','club-manager'); ?></label></td></tr>
    </table>

    <!-- ── Ansichten ─────────────────────────────────────── -->
    <h2 data-tbtab="buchung"><?php _e('Kalender-Ansichten', 'club-manager'); ?></h2>
    <table class="form-table">
        <tr><th><?php _e('Standard-Ansicht','club-manager'); ?></th>
            <td><select name="default_view">
                <option value="day"    <?php selected($settings['default_view']??'day','day'); ?>><?php _e('Tagesansicht (Desktop)','club-manager'); ?></option>
                <option value="week"   <?php selected($settings['default_view']??'day','week'); ?>><?php _e('Wochenübersicht (Desktop)','club-manager'); ?></option>
                <option value="mobile" <?php selected($settings['default_view']??'day','mobile'); ?>><?php _e('Platzansicht (Smartphone)','club-manager'); ?></option>
            </select></td></tr>
        <tr><th><?php _e('Ansicht-Umschalter','club-manager'); ?></th>
            <td><label><input type="checkbox" name="allow_view_switch" value="1" <?php checked($settings['allow_view_switch']??1,1); ?>>
                <?php _e('Besucher dürfen Ansicht wechseln','club-manager'); ?></label></td></tr>
    </table>

    <!-- ── Online-Zahlung: Zahlungsarten ───────────────────── -->
    <h2 data-tbtab="zahlung"><?php _e('Online-Zahlung: Zahlungsarten', 'club-manager'); ?></h2>
    <p class="description"><?php _e('Kunden sehen genau die Zahlungsarten, die hier eingeschaltet UND mit Zugangsdaten eingerichtet sind. Ist nur eine aktiv, geht es direkt dorthin; bei mehreren wählt der Kunde. Ob überhaupt online bezahlt werden muss, steht oben bei „Zahlung vor Buchungsbestätigung“.','club-manager'); ?></p>
    <table class="form-table">
    <?php foreach ( TB_Payments::PROVIDERS as $pk => $pv ): $pc = $pv[0]; $pconf = class_exists( $pc ) && $pc::configured(); $pon = TB_Database::get_setting( 'pay_' . $pk . '_enabled', '0' ) === '1'; ?>
        <tr><th><?php echo $pv[3] . ' ' . esc_html( $pv[1] ); ?></th>
            <td><input type="hidden" name="pay_<?php echo esc_attr( $pk ); ?>_enabled" value="0">
                <label><input type="checkbox" name="pay_<?php echo esc_attr( $pk ); ?>_enabled" value="1" <?php checked( $pon ); ?>> <?php _e('anbieten','club-manager'); ?></label>
                <span style="margin-left:10px;color:<?php echo $pconf ? '#1a7f37' : '#b45309'; ?>"><?php echo $pconf ? '✓ ' . esc_html__('Zugangsdaten eingetragen','club-manager') : '⚠ ' . esc_html__('Zugangsdaten fehlen','club-manager'); ?><?php if ( $pconf && method_exists( $pc, 'test_mode' ) && $pc::test_mode() ) echo ' · <strong>' . esc_html__('TESTMODUS','club-manager') . '</strong>'; if ( $pconf && $pk === 'paypal' && TB_PayPal::sandbox() ) echo ' · <strong>' . esc_html__('SANDBOX','club-manager') . '</strong>'; ?></span>
                <?php if ( $pconf ): ?><button type="button" class="button tb-pay-test" data-provider="<?php echo esc_attr( $pk ); ?>" style="margin-left:10px"><?php _e('Verbindung testen','club-manager'); ?></button><?php endif; ?>
                <div class="tb-pay-test-result description" id="tb-pay-test-<?php echo esc_attr( $pk ); ?>" style="margin-top:4px"></div></td></tr>
    <?php endforeach; ?>
        <tr><th><?php _e('Haltezeit','club-manager'); ?></th>
            <td><input type="number" name="payment_hold_minutes" min="10" max="240" value="<?php echo (int) TB_Payments::hold_minutes(); ?>" style="width:80px"> <?php _e('Minuten','club-manager'); ?>
                <p class="description"><?php _e('So lange ist ein Platz für den Kunden vorgemerkt, während er bezahlt. Wird nicht bezahlt, gibt der Club Manager ihn danach automatisch wieder frei.','club-manager'); ?></p></td></tr>
    </table>
    <script>
    document.addEventListener('click',function(e){
        var b=e.target.closest('.tb-pay-test'); if(!b) return;
        var out=document.getElementById('tb-pay-test-'+b.dataset.provider); out.style.color='#50575e'; out.textContent='<?php echo esc_js( __( 'Verbindung wird geprüft …', 'club-manager' ) ); ?>'; b.disabled=true;
        var fd=new FormData(); fd.set('action','tb_pay_test'); fd.set('nonce','<?php echo esc_js( wp_create_nonce( 'tb_pay_test' ) ); ?>'); fd.set('provider',b.dataset.provider);
        fetch(ajaxurl,{method:'POST',body:fd,credentials:'same-origin'}).then(function(r){return r.json();}).then(function(j){
            out.style.color=j.success?'#1a7f37':'#b32d2e'; out.textContent=(j.data&&j.data.message)||'<?php echo esc_js( __( 'Keine Antwort', 'club-manager' ) ); ?>';
        }).catch(function(){out.style.color='#b32d2e';out.textContent='<?php echo esc_js( __( 'Prüfung fehlgeschlagen', 'club-manager' ) ); ?>';}).finally(function(){b.disabled=false;});
    });
    </script>

    <!-- ── Stripe ────────────────────────────────────────── -->
    <h2 data-tbtab="zahlung"><?php _e('Stripe (Karte, Apple Pay, Google Pay)', 'club-manager'); ?></h2>
    <p class="description"><?php _e('Stripe-Dashboard → Entwickler → API-Schlüssel (Secret Key) und Webhooks. Ohne Webhook funktioniert die Zahlung ebenfalls – der Webhook sorgt nur dafür, dass auch bei geschlossenem Browser nach der Zahlung bestätigt wird.','club-manager'); ?></p>
    <table class="form-table">
        <tr><th><?php _e('Publishable Key','club-manager'); ?></th>
            <td><input type="text" name="stripe_public_key" value="<?php echo esc_attr($settings['stripe_public_key']); ?>" class="regular-text" placeholder="pk_live_…"></td></tr>
        <tr><th><?php _e('Secret Key','club-manager'); ?></th>
            <td><input type="password" name="stripe_secret_key" value="<?php echo esc_attr($settings['stripe_secret_key']); ?>" class="regular-text" placeholder="sk_live_…"></td></tr>
        <tr><th><?php _e('Zahlarten','club-manager'); ?></th>
            <td><select name="stripe_methods"><option value="card" <?php selected( TB_Stripe::methods(), 'card' ); ?>><?php _e('Karte (inkl. Apple Pay und Google Pay)','club-manager'); ?></option>
                <option value="dashboard" <?php selected( TB_Stripe::methods(), 'dashboard' ); ?>><?php _e('Alle im Stripe-Dashboard aktivierten Zahlarten','club-manager'); ?></option></select>
                <p class="description"><?php _e('„Alle …“ erlaubt auch SEPA-Lastschrift, Klarna u. a. (siehe Stripe-Dashboard → Einstellungen → Zahlungsmethoden). Bei Zahlarten mit Verzögerung bleibt der Platz bis zu 5 Tage vorgemerkt.','club-manager'); ?></p></td></tr>
        <tr><th><?php _e('Webhook-URL','club-manager'); ?></th>
            <td><code><?php echo esc_url( TB_Payments::webhook_url( 'stripe' ) ); ?></code>
                <p class="description"><?php _e('Ereignisse auswählen: checkout.session.completed, checkout.session.expired, checkout.session.async_payment_succeeded, checkout.session.async_payment_failed.','club-manager'); ?></p></td></tr>
        <tr><th><?php _e('Webhook Secret','club-manager'); ?></th>
            <td><input type="password" name="stripe_webhook_secret" value="<?php echo esc_attr($settings['stripe_webhook_secret']); ?>" class="regular-text" placeholder="whsec_…">
                <p class="description"><?php _e('Empfohlen: Mit Webhook Secret wird jede Meldung von Stripe auf Echtheit geprüft.','club-manager'); ?></p></td></tr>
    </table>

    <!-- ── PayPal ───────────────────────────────────────── -->
    <h2 data-tbtab="zahlung"><?php _e('PayPal', 'club-manager'); ?></h2>
    <p class="description"><?php _e('PayPal Developer Dashboard → Apps & Credentials: App erstellen, dann Client ID und Secret hier eintragen (Sandbox zum Testen, Live für echte Zahlungen).','club-manager'); ?> <a href="https://developer.paypal.com/dashboard/applications" target="_blank">developer.paypal.com</a></p>
    <table class="form-table">
        <tr><th><?php _e('PayPal Client ID','club-manager'); ?></th>
            <td><input type="text" name="paypal_client_id" value="<?php echo esc_attr($settings['paypal_client_id']??''); ?>" class="regular-text" placeholder="AaBbCc…"></td></tr>
        <tr><th><?php _e('PayPal Secret','club-manager'); ?></th>
            <td><input type="password" name="paypal_secret" value="<?php echo esc_attr($settings['paypal_secret']??''); ?>" class="regular-text"></td></tr>
        <tr><th><?php _e('Sandbox-Modus','club-manager'); ?></th>
            <td><label><input type="checkbox" name="paypal_sandbox" value="1" <?php checked($settings['paypal_sandbox']??1,1); ?>>
                <?php _e('Testmodus (Sandbox) – für echte Zahlungen deaktivieren','club-manager'); ?></label></td></tr>
        <tr><th><?php _e('Webhook-URL','club-manager'); ?></th>
            <td><code><?php echo esc_url( TB_Payments::webhook_url( 'paypal' ) ); ?></code>
                <p class="description"><?php _e('Optional, aber empfohlen (bestätigt auch, wenn der Kunde den Browser schließt). Ereignisse: CHECKOUT.ORDER.APPROVED und PAYMENT.CAPTURE.COMPLETED.','club-manager'); ?></p></td></tr>
        <tr><th><?php _e('Webhook-ID','club-manager'); ?></th>
            <td><input type="text" name="paypal_webhook_id" value="<?php echo esc_attr( TB_Database::get_setting( 'paypal_webhook_id', '' ) ); ?>" class="regular-text" placeholder="z. B. 8PT597110X687430L">
                <p class="description"><?php _e('Optional: Mit der Webhook-ID von PayPal wird jede Meldung zusätzlich auf Echtheit geprüft.','club-manager'); ?></p></td></tr>
    </table>

    <!-- ── Mollie ───────────────────────────────────────── -->
    <h2 data-tbtab="zahlung"><?php _e('Mollie (weitere Zahlarten)', 'club-manager'); ?></h2>
    <p class="description"><?php _e('Mollie ist ein europäischer Zahlungsdienst ohne Grundgebühr (nur Gebühren je Zahlung): Karte, Apple Pay, Google Pay, PayPal, SEPA-Lastschrift, Klarna, iDEAL, Bancontact, EPS u. a. Konto anlegen, Zahlarten im Mollie-Dashboard aktivieren und den API-Schlüssel hier eintragen. Der Webhook wird bei jeder Zahlung automatisch mitgegeben – dafür muss nichts eingerichtet werden.','club-manager'); ?> <a href="https://www.mollie.com/dashboard/developers/api-keys" target="_blank">mollie.com</a></p>
    <table class="form-table">
        <tr><th><?php _e('Mollie API-Schlüssel','club-manager'); ?></th>
            <td><input type="password" name="mollie_api_key" value="<?php echo esc_attr( TB_Database::get_setting( 'mollie_api_key', '' ) ); ?>" class="regular-text" placeholder="test_… oder live_…">
                <p class="description"><?php _e('Schlüssel mit „test_“ am Anfang = Testmodus (keine echten Zahlungen), „live_“ = echte Zahlungen.','club-manager'); ?></p></td></tr>
        <tr><th><?php _e('Zahlarten einschränken','club-manager'); ?></th>
            <td><input type="text" name="mollie_methods" value="<?php echo esc_attr( TB_Database::get_setting( 'mollie_methods', '' ) ); ?>" class="regular-text" placeholder="<?php esc_attr_e('leer = alle im Mollie-Dashboard aktiven','club-manager'); ?>">
                <p class="description"><?php _e('Optional, Kürzel durch Komma getrennt, z. B. creditcard,paypal,applepay,klarna,ideal,directdebit. „Verbindung testen“ zeigt, welche Zahlarten aktiv sind. Banküberweisung hat Verzögerung – dann bleibt der Platz bis zu 5 Tage vorgemerkt.','club-manager'); ?></p></td></tr>
    </table>

    <!-- ── Captcha ────────────────────────────────────────── -->
    <h2 data-tbtab="technik"><?php _e('Captcha', 'club-manager'); ?></h2>
    <p class="description"><?php _e('Schützt das Buchungsformular und das Beitrittsformular vor Spam und automatisierten Anfragen.','club-manager'); ?></p>
    <table class="form-table">
        <tr><th><?php _e('Captcha aktivieren','club-manager'); ?></th>
            <td><label><input type="checkbox" name="captcha_enabled" value="1" <?php checked($settings['captcha_enabled']??0,1); ?>>
                <?php _e('Captcha im Buchungs- und Beitrittsformular anzeigen','club-manager'); ?></label></td></tr>
        <tr><th><?php _e('Anbieter','club-manager'); ?></th>
            <td>
                <label style="margin-right:20px"><input type="radio" name="captcha_provider" value="hcaptcha" <?php checked($settings['captcha_provider']??'hcaptcha','hcaptcha'); ?>>
                    hCaptcha <span style="color:#6b7280;font-size:12px">(<?php _e('datenschutzfreundlich, EU-Server','club-manager'); ?>)</span></label>
                <label><input type="radio" name="captcha_provider" value="recaptcha" <?php checked($settings['captcha_provider']??'hcaptcha','recaptcha'); ?>>
                    Google reCAPTCHA v2</label>
            </td></tr>
        <tr><th><?php _e('Site Key','club-manager'); ?></th>
            <td><input type="text" name="captcha_site_key" value="<?php echo esc_attr($settings['captcha_site_key']); ?>" class="regular-text"></td></tr>
        <tr><th><?php _e('Secret Key','club-manager'); ?></th>
            <td><input type="password" name="captcha_secret_key" value="<?php echo esc_attr($settings['captcha_secret_key']); ?>" class="regular-text"></td></tr>
        <tr><th></th>
            <td class="description">
                <a href="https://dashboard.hcaptcha.com/signup" target="_blank">hCaptcha-Konto erstellen</a> &nbsp;|&nbsp;
                <a href="https://www.google.com/recaptcha/admin/create" target="_blank">reCAPTCHA-Schlüssel erstellen</a>
            </td></tr>
    </table>

    <!-- ── Cleanup ────────────────────────────────────────── -->
    <h2 data-tbtab="technik"><?php _e('Automatischer Cleanup (täglicher Cron-Job)', 'club-manager'); ?></h2>
    <table class="form-table">
        <tr><th><?php _e('Cleanup aktivieren','club-manager'); ?></th>
            <td><label><input type="checkbox" name="cleanup_enabled" value="1" <?php checked($settings['cleanup_enabled']??1,1); ?>>
                <?php _e('Alte stornierte/ausstehende Buchungen automatisch löschen','club-manager'); ?></label></td></tr>
        <tr><th><?php _e('Löschen: älter als','club-manager'); ?></th>
            <td>
                <input type="number" name="cleanup_after_weeks" value="<?php echo esc_attr($settings['cleanup_after_weeks']??8); ?>" min="1" max="520" class="small-text">
                <?php _e('Wochen','club-manager'); ?>
                <p class="description"><?php _e('Nur stornierte und ausstehende Buchungen werden gelöscht. Bestätigte Buchungen bleiben erhalten.','club-manager'); ?></p>
            </td></tr>
        <tr><th><?php _e('Alte Buchungen sichtbar lassen','club-manager'); ?></th>
            <td><label><input type="checkbox" name="cleanup_keep_visible" value="1" <?php checked($settings['cleanup_keep_visible']??1,1); ?>>
                <?php _e('Vergangene bestätigte Buchungen im Frontend anzeigen (für Mitglieds-Buchungshistorie)','club-manager'); ?></label></td></tr>
    </table>

    <!-- ── Display-Ansicht ───────────────────────────────── -->
    <h2 data-tbtab="buchung"><?php _e('Display / Kiosk-Ansicht', 'club-manager'); ?></h2>
    <table class="form-table">
        <tr><th><?php _e('Clubname','club-manager'); ?></th>
            <td><input type="text" name="club_name" value="<?php echo esc_attr($settings['club_name']); ?>" class="regular-text"></td></tr>
        <tr><th><?php _e('Auto-Refresh (Sekunden)','club-manager'); ?></th>
            <td>
                <input type="number" name="display_refresh_secs" value="<?php echo esc_attr($settings['display_refresh_secs']??60); ?>" min="10" max="3600" class="small-text">
                <?php _e('Sekunden','club-manager'); ?>
            </td></tr>
        <tr><th><?php _e('Shortcode','club-manager'); ?></th>
            <td><code>[club_display]</code>
                <p class="description"><?php _e('Auf einer beliebigen Seite einbetten – ideal für einen Fernseher oder Monitor im Eingangsbereich.','club-manager'); ?></p>
            </td></tr>
    </table>

    <!-- ── iCal / Heizung ────────────────────────────────── -->
    <h2 data-tbtab="technik">📅 <?php _e('iCal-Feeds & Heizungssteuerung', 'club-manager'); ?></h2>
    <table class="form-table">
        <tr><th><?php _e('Token-Schutz','club-manager'); ?></th>
            <td><label><input type="checkbox" name="ical_require_token" value="1" <?php checked($settings['ical_require_token']??0,1); ?>>
                <?php _e('Feeds nur mit Token-Parameter zugänglich','club-manager'); ?></label></td></tr>
        <tr><th><?php _e('Zugangstoken','club-manager'); ?></th>
            <td><input type="text" name="ical_token" value="<?php echo esc_attr($settings['ical_token']); ?>" class="regular-text" style="font-family:monospace"></td></tr>
        <tr><th><?php _e('Heizungs-Vorlauf (Minuten)','club-manager'); ?></th>
            <td><input type="number" name="ical_preheat_minutes" value="<?php echo esc_attr($settings['ical_preheat_minutes']??30); ?>" min="0" max="120" class="small-text"> Minuten</td></tr>
    </table>
    <?php
    $courts = TB_Courts::get_all();
    $base   = home_url('/');
    $tp     = ($settings['ical_require_token'] && $settings['ical_token']) ? '&token='.esc_attr($settings['ical_token']) : '';
    ?>
    <div style="background:#f6f7f7;border:1px solid #ddd;border-radius:6px;padding:16px 20px;margin-top:8px">
        <strong>Feed-URLs</strong>
        <table style="margin-top:8px;border-collapse:collapse;font-size:12px;width:100%">
            <tr style="background:#fff"><td style="padding:5px 10px;border:1px solid #ddd;white-space:nowrap">Alle Plätze</td>
                <td style="padding:5px 10px;border:1px solid #ddd"><code><?php echo esc_html("{$base}?tb_ical=1{$tp}"); ?></code></td></tr>
            <tr><td style="padding:5px 10px;border:1px solid #ddd;white-space:nowrap">Alle Plätze (Heizung)</td>
                <td style="padding:5px 10px;border:1px solid #ddd"><code><?php echo esc_html("{$base}?tb_ical=1&heat=1{$tp}"); ?></code></td></tr>
            <?php foreach ($courts as $c): ?>
            <tr style="background:#fff"><td style="padding:5px 10px;border:1px solid #ddd;white-space:nowrap"><?php echo esc_html($c->name); ?></td>
                <td style="padding:5px 10px;border:1px solid #ddd"><code><?php echo esc_html("{$base}?tb_ical=1&court={$c->id}{$tp}"); ?></code></td></tr>
            <tr><td style="padding:5px 10px;border:1px solid #ddd;white-space:nowrap"><?php echo esc_html($c->name); ?> (Heizung)</td>
                <td style="padding:5px 10px;border:1px solid #ddd"><code><?php echo esc_html("{$base}?tb_ical=1&court={$c->id}&heat=1{$tp}"); ?></code></td></tr>
            <?php endforeach; ?>
        </table>
        <div style="margin-top:12px;padding:10px 14px;background:#fffbeb;border-left:3px solid #f59e0b;border-radius:0 4px 4px 0">
            <strong>🏠 Home Assistant:</strong><br>
            <pre style="margin:6px 0 0;font-size:11px;overflow-x:auto">calendar:
  - platform: ics
    name: "Platz 1 Heizung"
    url: "<?php echo esc_html("{$base}?tb_ical=1&court=1&heat=1{$tp}"); ?>"</pre>
        </div>
    </div>

    <!-- ── SEPA ──────────────────────────────────────────── -->
    <h2 data-tbtab="zahlung"><?php _e('SEPA-Lastschrift', 'club-manager'); ?></h2>
    <table class="form-table">
        <tr><th><?php _e('Gläubiger-ID','club-manager'); ?></th>
            <td><input type="text" name="sepa_creditor_id" value="<?php echo esc_attr($settings['sepa_creditor_id']); ?>" class="regular-text" placeholder="DE98ZZZ09999999999"></td></tr>
        <tr><th><?php _e('Gläubiger-Name','club-manager'); ?></th>
            <td><input type="text" name="sepa_creditor_name" value="<?php echo esc_attr($settings['sepa_creditor_name']); ?>" class="regular-text"></td></tr>
        <tr><th><?php _e('Vereins-IBAN','club-manager'); ?></th>
            <td><input type="text" name="sepa_creditor_iban" value="<?php echo esc_attr($settings['sepa_creditor_iban']); ?>" class="regular-text" placeholder="DE00 0000 0000 0000 0000 00">
                <p class="description"><?php _e('Konto, auf das die eingezogenen Beträge gutgeschrieben werden. Pflichtangabe für eine gültige SEPA-XML-Datei – ohne diese wird die Bank die Datei vermutlich ablehnen.','club-manager'); ?></p>
            </td></tr>
        <tr><th><?php _e('Vereins-BIC','club-manager'); ?></th>
            <td><input type="text" name="sepa_creditor_bic" value="<?php echo esc_attr($settings['sepa_creditor_bic']); ?>" class="regular-text" placeholder="GENODE61NGD"></td></tr>
        <tr><th><?php _e('Dateiformat Lastschrift','club-manager'); ?></th>
            <td><?php $tb_fmt = TB_Members::sepa_format(); ?><select name="sepa_format">
                <option value="001.08" <?php selected( $tb_fmt, '001.08' ); ?>><?php _e('pain.008.001.08 – aktuelles Format (empfohlen)','club-manager'); ?></option>
                <option value="003.02" <?php selected( $tb_fmt, '003.02' ); ?>><?php _e('pain.008.003.02 – älteres deutsches Format','club-manager'); ?></option></select>
                <p class="description"><?php _e('Die deutschen Banken haben auf pain.008.001.08 umgestellt. Mit der Testlastschrift (Beiträge & Stunden → SEPA-Archiv) lässt sich vorab prüfen, welches Format die Bank annimmt.','club-manager'); ?></p></td></tr>
    </table>

    <!-- ── Gebühren ─────────────────────────────────────────── -->
    <h2 data-tbtab="buchung"><?php _e('Gebühren', 'club-manager'); ?></h2>
    <table class="form-table">
        <tr><th><?php _e('Ausrichtungsgebühr €/Tag','club-manager'); ?></th>
            <td><input type="number" name="default_hosting_fee_per_day" value="<?php echo esc_attr($settings['default_hosting_fee_per_day']); ?>" step="1" min="0" class="small-text">
                <p class="description"><?php _e('Standard-Gebühr pro Tag, wenn jemand auf euren Plätzen ein Turnier ausrichtet (z.B. 50 € pro Tag). Wird beim Anlegen einer neuen wiederkehrenden Buchung als Vorschlag vorausgefüllt, kann dort aber pro Serie individuell angepasst werden.','club-manager'); ?></p>
            </td></tr>
    </table>

    <!-- ── E-Mail an Mitglieder ─────────────────────────────── -->
    <h2 data-tbtab="email"><?php _e('E-Mail an Mitglieder', 'club-manager'); ?></h2>
    <table class="form-table">
        <tr><th><?php _e('Absender-Name','club-manager'); ?></th>
            <td><input type="text" name="bulk_email_from_name" value="<?php echo esc_attr($settings['bulk_email_from_name']); ?>" class="regular-text"></td></tr>
        <tr><th><?php _e('Absender-Adresse','club-manager'); ?></th>
            <td><input type="email" name="bulk_email_from" value="<?php echo esc_attr($settings['bulk_email_from']); ?>" class="regular-text" placeholder="mail@verein.de"></td></tr>
        <tr><th><?php _e('Antwort an (Reply-To)','club-manager'); ?></th>
            <td><input type="email" name="bulk_email_reply_to" value="<?php echo esc_attr($settings['bulk_email_reply_to']); ?>" class="regular-text" placeholder="mail@verein.de">
                <p class="description"><?php _e('Diese Adresse wird beim Versand von Mitglieder-E-Mails (Beiträge & Stunden → E-Mail an Mitglieder) als Absender und Antwortadresse verwendet.','club-manager'); ?></p>
            </td></tr>
        <tr><th><?php _e('Signatur','club-manager'); ?></th>
            <td>
                <?php wp_editor( $settings['bulk_email_signature'] ?? '', 'bulk_email_signature', [
                    'textarea_name' => 'bulk_email_signature',
                    'media_buttons' => true,
                    'teeny'         => true,
                    'tinymce'       => true,
                    'quicktags'     => true,
                    'editor_height' => 180,
                ] ); ?>
                <p class="description"><?php _e('Wird automatisch an jede über "E-Mail an Mitglieder" verschickte Nachricht angehängt (auch bei Testmails). Z.B. Vereinsname, Vorstand, Logo.','club-manager'); ?></p>
            </td></tr>
    </table>

    <!-- ── SMTP-Postfach für den Mailversand ────────────────── -->
    <h2 data-tbtab="email"><?php _e('SMTP-Postfach (E-Mail-Versand)', 'club-manager'); ?></h2>
    <p class="description" style="max-width:700px"><?php _e('Standardmäßig verschickt WordPress E-Mails über die PHP-mail()-Funktion des Servers – das landet bei vielen Hostern im Spam-Ordner der Empfänger. Hier lässt sich stattdessen ein echtes Postfach mit Zugangsdaten hinterlegen, über das WordPress dann alle E-Mails verschickt (Buchungsbestätigungen, Beitritts-Mails UND "E-Mail an Mitglieder").','club-manager'); ?></p>
    <p class="description" style="max-width:700px;color:#b45309;background:#fffbeb;border:1px solid #fde68a;border-radius:4px;padding:8px 12px">
        ⚠ <?php _e('Falls bei euch bereits "WP Mail SMTP" oder ein ähnliches Plugin aktiv und konfiguriert ist, lasst "SMTP aktivieren" unten bitte AUS – zwei Plugins, die gleichzeitig den Mailversand konfigurieren wollen, können sich gegenseitig überschreiben. Die Postfach-Anzeige und Gesendet-Ordner-Ablage weiter unten funktionieren unabhängig davon trotzdem, solange die IMAP-Zugangsdaten eingetragen sind – egal, welches Plugin tatsächlich verschickt.', 'club-manager'); ?>
    </p>
    <table class="form-table">
        <tr><th><?php _e('SMTP aktivieren','club-manager'); ?></th>
            <td><label><input type="checkbox" name="smtp_enabled" value="1" <?php checked($settings['smtp_enabled']??0,1); ?>>
                <?php _e('E-Mail-Versand über das unten hinterlegte Postfach statt der Server-Standardeinstellung','club-manager'); ?></label></td></tr>
        <tr><th><?php _e('SMTP-Server (Host)','club-manager'); ?></th>
            <td><input type="text" name="smtp_host" value="<?php echo esc_attr($settings['smtp_host']); ?>" class="regular-text" placeholder="mail.verein.de"></td></tr>
        <tr><th><?php _e('Port','club-manager'); ?></th>
            <td><input type="number" name="smtp_port" value="<?php echo esc_attr($settings['smtp_port'] ?: 587); ?>" style="width:100px"></td></tr>
        <tr><th><?php _e('Verschlüsselung','club-manager'); ?></th>
            <td><select name="smtp_encryption">
                <option value="tls"  <?php selected($settings['smtp_encryption']??'tls','tls'); ?>>TLS/STARTTLS (<?php _e('empfohlen, meist Port 587','club-manager'); ?>)</option>
                <option value="ssl"  <?php selected($settings['smtp_encryption']??'','ssl'); ?>>SSL (<?php _e('meist Port 465','club-manager'); ?>)</option>
                <option value="none" <?php selected($settings['smtp_encryption']??'','none'); ?>><?php _e('Keine (nicht empfohlen)','club-manager'); ?></option>
            </select></td></tr>
        <tr><th><?php _e('Benutzername','club-manager'); ?></th>
            <td><input type="text" name="smtp_username" value="<?php echo esc_attr($settings['smtp_username']); ?>" class="regular-text" placeholder="mail@verein.de" autocomplete="off"></td></tr>
        <tr><th><?php _e('Passwort','club-manager'); ?></th>
            <td><input type="password" name="smtp_password" value="<?php echo esc_attr($settings['smtp_password']); ?>" class="regular-text" autocomplete="new-password">
                <p class="description"><?php _e('Wird verschlüsselt gespeichert (wie IBAN/API-Schlüssel).','club-manager'); ?></p>
            </td></tr>
        <tr><th><?php _e('IMAP-Server (Posteingang/Gesendet)','club-manager'); ?></th>
            <td><input type="text" name="imap_host" value="<?php echo esc_attr($settings['imap_host']); ?>" class="regular-text" placeholder="mail.verein.de">
                <p class="description"><?php _e('Meist derselbe Host wie oben, manchmal eine eigene Adresse (z.B. imap.…). Wird für die "Postfach"-Ansicht im Backend und die Ablage im Gesendet-Ordner benötigt. Login erfolgt mit Benutzername/Passwort von oben.','club-manager'); ?></p>
            </td></tr>
        <tr><th><?php _e('IMAP-Port','club-manager'); ?></th>
            <td><input type="number" name="imap_port" value="<?php echo esc_attr($settings['imap_port'] ?: 993); ?>" style="width:100px"></td></tr>
        <tr><th><?php _e('IMAP-Verschlüsselung','club-manager'); ?></th>
            <td><select name="imap_encryption">
                <option value="ssl"  <?php selected($settings['imap_encryption']??'ssl','ssl'); ?>>SSL (<?php _e('meist Port 993','club-manager'); ?>)</option>
                <option value="tls"  <?php selected($settings['imap_encryption']??'','tls'); ?>>TLS</option>
                <option value="none" <?php selected($settings['imap_encryption']??'','none'); ?>><?php _e('Keine','club-manager'); ?></option>
            </select></td></tr>
        <tr><th><?php _e('"Gesendet"-Ordnername','club-manager'); ?></th>
            <td><input type="text" name="imap_sent_folder" value="<?php echo esc_attr($settings['imap_sent_folder'] ?: 'Sent'); ?>" style="width:200px" placeholder="Sent">
                <p class="description"><?php _e('Je nach Anbieter z.B. "Sent", "Gesendet" oder "INBOX.Sent" – im Zweifel im Webmail-Postfach nachsehen, wie der Ordner dort heißt.','club-manager'); ?></p>
            </td></tr>
        <tr><th><?php _e('Verbindung testen','club-manager'); ?></th>
            <td>
                <button type="button" id="tb-smtp-test-btn" class="button"><?php _e('Testmail senden','club-manager'); ?></button>
                <span id="tb-smtp-test-result" style="margin-left:10px"></span>
                <p class="description"><?php _e('Speichert die obigen Angaben zuerst automatisch, dann wird eine Testmail an deine eigene Adresse verschickt.','club-manager'); ?></p>
            </td></tr>
    </table>

    <script>
    document.getElementById('tb-smtp-test-btn')?.addEventListener('click', function() {
        const btn = this;
        const resultEl = document.getElementById('tb-smtp-test-result');
        const form = btn.closest('form');
        btn.disabled = true;
        resultEl.textContent = '<?php echo esc_js(__('Speichere & teste …','club-manager')); ?>';

        const data = new FormData(form);
        data.set('action', 'tb_smtp_test');
        data.set('_ajax_nonce', '<?php echo wp_create_nonce('tb_smtp_test'); ?>');

        fetch('<?php echo admin_url('admin-ajax.php'); ?>', { method: 'POST', body: data })
            .then(r => r.json())
            .then(res => {
                resultEl.textContent = res.success ? ('✓ ' + res.data.message) : ('⚠ ' + (res.data ? res.data.message : 'Fehler'));
                resultEl.style.color = res.success ? '#2D6A3F' : '#b32d2e';
            })
            .catch(() => { resultEl.textContent = '⚠ Verbindungsfehler zum Server.'; resultEl.style.color = '#b32d2e'; })
            .finally(() => { btn.disabled = false; });
    });
    </script>

    <!-- ── Arbeitsstunden ────────────────────────────────── -->
    <h2 data-tbtab="mitglieder"><?php _e('Arbeitsstunden', 'club-manager'); ?></h2>
    <table class="form-table">
        <tr><th><?php _e('Aktuelles Abrechnungsjahr','club-manager'); ?></th>
            <td><input type="number" name="work_hours_year" value="<?php echo esc_attr($settings['work_hours_year']??date('Y')); ?>" min="2000" max="2100" class="small-text"></td></tr>
    </table>

    <!-- ── Allgemein ─────────────────────────────────────── -->
    <h2 data-tbtab="verein"><?php _e('Allgemein', 'club-manager'); ?></h2>
    <table class="form-table">
        <tr><th><?php _e('Admin-E-Mail','club-manager'); ?></th>
            <td><input type="email" name="admin_email" value="<?php echo esc_attr($settings['admin_email']); ?>" class="regular-text"></td></tr>
        <tr><th><?php _e('Währung','club-manager'); ?></th>
            <td><select name="currency">
                <option value="EUR" <?php selected($settings['currency'],'EUR'); ?>>EUR (€)</option>
                <option value="CHF" <?php selected($settings['currency'],'CHF'); ?>>CHF</option>
                <option value="USD" <?php selected($settings['currency'],'USD'); ?>>USD ($)</option>
            </select></td></tr>
    </table>

    <h2 data-tbtab="technik">🎨 <?php _e('Erscheinungsbild von Formularen und Kalender', 'club-manager'); ?></h2>
    <table class="form-table">
        <tr><th><?php _e('Formular-Stil','club-manager'); ?></th>
            <td><input type="hidden" name="form_style_present" value="1"><?php $fs = $settings['form_style'] ?? 'plugin'; ?>
                <label><input type="radio" name="form_style" value="plugin" <?php checked( $fs !== 'theme' ); ?>> <?php _e('Plugin-Stil (eigene Felder, Standard)','club-manager'); ?></label><br>
                <label><input type="radio" name="form_style" value="theme" <?php checked( $fs, 'theme' ); ?>> <?php _e('Stil des Themes übernehmen','club-manager'); ?></label>
                <p class="description"><?php _e('„Theme übernehmen“: Eingabefelder, Auswahllisten und Beschriftungen von Beitrittsformular, Buchung, Mängelmeldung usw. sehen aus wie die Formulare deiner Website. Die Buttons und Kalender behalten den Plugin-Stil (Farbe unten einstellbar).','club-manager'); ?></p></td></tr>
        <tr><th><?php _e('Akzentfarbe','club-manager'); ?></th>
            <td><?php $ac = preg_match( '/^#[0-9a-f]{6}$/i', (string) ( $settings['form_accent'] ?? '' ) ) ? $settings['form_accent'] : ''; ?>
                <input type="color" name="form_accent" onchange="this.parentNode.querySelector('[name=form_accent_reset]').checked=false" value="<?php echo esc_attr( $ac ?: '#2d6a3f' ); ?>"> <label><input type="checkbox" name="form_accent_reset" value="1" <?php checked( $ac === '' ); ?>> <?php _e('Standard (Grün) verwenden','club-manager'); ?></label>
                <p class="description"><?php _e('Farbe der Buttons, Markierungen und Fokus-Rahmen.','club-manager'); ?></p></td></tr>
        <tr><th><?php _e('Rahmenfarbe','club-manager'); ?></th>
            <td><?php $bc = preg_match( '/^#[0-9a-f]{6}$/i', (string) ( $settings['form_border'] ?? '' ) ) ? $settings['form_border'] : ''; ?>
                <input type="color" name="form_border" onchange="this.parentNode.querySelector('[name=form_border_reset]').checked=false" value="<?php echo esc_attr( $bc ?: '#ddd8cf' ); ?>"> <label><input type="checkbox" name="form_border_reset" value="1" <?php checked( $bc === '' ); ?>> <?php _e('Standard verwenden','club-manager'); ?></label></td></tr>
        <tr><th><?php _e('Rundung der Ecken (px)','club-manager'); ?></th>
            <td><input type="number" name="form_radius" min="0" max="30" style="width:80px" value="<?php echo esc_attr( $settings['form_radius'] ?? '' ); ?>" placeholder="<?php esc_attr_e('Standard','club-manager'); ?>">
                <p class="description"><?php _e('Leer = Standard. 0 = eckig, 8 = leicht gerundet, 30 = sehr rund. Gilt für Buttons und Felder.','club-manager'); ?></p></td></tr>
    </table>

    <h2 data-tbtab="technik">🌐 <?php _e('Sprache', 'club-manager'); ?></h2>
    <table class="form-table">
        <tr><th><?php _e('Sprache von Formularen, Kalender und E-Mails','club-manager'); ?></th>
            <td><input type="hidden" name="public_lang_present" value="1">
                <?php $pl = $settings['public_lang'] ?? 'auto'; ?>
                <select name="public_lang">
                    <option value="auto" <?php selected( $pl, 'auto' ); ?>><?php _e('Automatisch (Sprache der Website / des Besuchers)','club-manager'); ?></option>
                    <option value="de" <?php selected( $pl, 'de' ); ?>>Deutsch</option>
                    <option value="en" <?php selected( $pl, 'en' ); ?>>English</option>
                </select>
                <p class="description"><?php _e('Betrifft Beitrittsformular, Buchungskalender, öffentlicher Kalender, Veranstaltungs-/Dienstplan-Seiten und die E-Mails an Gäste und Mitglieder. Verwaltung und Handbuch bleiben deutsch. Mit Mehrsprachigkeits-Plugins (Polylang, WPML, TranslatePress) wählt „Automatisch“ die Sprache je Besucher.','club-manager'); ?></p></td></tr>
    </table>

    <!-- ── Shortcodes ────────────────────────────────────── -->
    <h2 data-tbtab="technik">🔄 <?php _e('Updates über GitHub', 'club-manager'); ?></h2>
    <table class="form-table">
        <tr><th><?php _e('Update-Prüfung','club-manager'); ?></th>
            <td><input type="hidden" name="update_check_present" value="1">
                <label><input type="checkbox" name="update_check_enabled" value="1" <?php checked( (int) ( $settings['update_check_enabled'] ?? 0 ), 1 ); ?>> <?php _e('Auf neue Versionen prüfen und Updates unter „Plugins“ anbieten','club-manager'); ?></label>
                <p class="description"><?php _e('Standardmäßig aus. Wenn aktiv, fragt WordPress höchstens alle 12 Stunden die öffentliche GitHub-Seite nach der neuesten Release. Dabei werden keine Vereinsdaten übertragen. Eingespielt wird nur auf Klick eines Administrators; vorher bitte ein Backup anlegen.','club-manager'); ?></p></td></tr>
        <tr><th><?php _e('GitHub-Repository','club-manager'); ?></th>
            <td><input type="text" name="update_repo" value="<?php echo esc_attr( $settings['update_repo'] ?? '' ); ?>" class="regular-text" placeholder="<?php echo esc_attr( TB_Updater::DEFAULT_REPO ); ?>">
                <p class="description"><?php _e('Format: besitzer/repository. Leer = Standard. Nur ändern, wenn du einen eigenen Fork nutzt. Von dort wird Code installiert, trage also nur Quellen ein, denen du vertraust.','club-manager'); ?></p></td></tr>
    </table>

    <h2 data-tbtab="technik"><?php _e('Shortcodes', 'club-manager'); ?></h2>
    <table class="form-table">
        <tr><th><?php _e('Platz-Kalender','club-manager'); ?></th><td><code>[club_booking]</code></td></tr>
        <tr><th><?php _e('Clubhaus-Kalender','club-manager'); ?></th><td><code>[clubhouse_booking]</code></td></tr>
        <tr><th><?php _e('Meine Buchungen','club-manager'); ?></th><td><code>[my_bookings]</code></td></tr>
        <tr><th><?php _e('Display / Kiosk','club-manager'); ?></th><td><code>[club_display]</code></td></tr>
        <tr><th><?php _e('Öffentlicher Kalender','club-manager'); ?></th>
            <td>
                <code>[club_calendar]</code> – Alle Plätze, Monatsansicht<br>
                <code>[club_calendar view="timeGridWeek"]</code> – Wochenansicht<br>
                <code>[club_calendar court="1"]</code> – Nur Platz 1<br>
                <code>[club_calendar view="listWeek" height="400"]</code> – Listenansicht
            </td></tr>
        <tr><th><?php _e('Beitrittsformular','club-manager'); ?></th>
            <td><code>[club_join]</code> – <?php _e('Öffentliches Anmeldeformular für neue Mitglieder','club-manager'); ?></td></tr>
    </table>

    <!-- ── Beitritt & Freigabe-Workflow ─────────────────────── -->
    <h2 data-tbtab="mitglieder">🔒 <?php _e('Festgeschriebene Jahre', 'club-manager'); ?></h2>
    <table class="form-table">
        <tr><th><?php _e('Beiträge und Arbeitsstunden sperren','club-manager'); ?></th>
            <td><input type="hidden" name="lock_fees_present" value="1">
                <label><input type="checkbox" name="lock_fees_closed_years" value="1" <?php checked( (int) ( $settings['lock_fees_closed_years'] ?? 0 ), 1 ); ?>> <?php _e('In einem festgeschriebenen Jahr keine Beiträge und Arbeitsstunden mehr erzeugen, als bezahlt markieren, erlassen oder buchen','club-manager'); ?></label>
                <p class="description"><?php _e('Standardmäßig aus. Gilt für Jahre, die im Kassenbuch abgeschlossen sind (Jahr festschreiben). Wirkt auch auf Selbstmeldungen und Dienstplan-Stunden. Berichte und Exporte bleiben möglich.','club-manager'); ?></p></td></tr>
    </table>

    <h2 data-tbtab="mitglieder">📝 <?php _e('Beitrittsformular & Freigabe', 'club-manager'); ?></h2>
    <p class="description">
        <?php _e('Neue Beitrittsanträge über', 'club-manager'); ?> <code>[club_join]</code>
        <?php _e('werden zunächst mit Status „Zur Freigabe" gespeichert. Die unten hinterlegte Person erhält eine E-Mail mit Freigabe-Link. Nach Klick wird das Mitglied aktiv geschaltet und erhält automatisch die Willkommensmail.', 'club-manager'); ?>
    </p>
    <table class="form-table">
        <tr><th><?php _e('Freigeber E-Mail','club-manager'); ?></th>
            <td>
                <input type="email" name="join_approver_email" value="<?php echo esc_attr($settings['join_approver_email'] ?? ''); ?>" class="regular-text" placeholder="vorstand@verein.de">
                <p class="description"><?php _e('An diese Adresse geht die Freigabe-Anfrage für jeden neuen Beitrittsantrag.','club-manager'); ?></p>
            </td></tr>
        <tr><th><?php _e('Zusatz-Haken „Arbeitsstunden“','club-manager'); ?></th>
            <td><label><input type="checkbox" name="join_work_consent" value="1" <?php checked( ( $settings['join_work_consent'] ?? '0' ) === '1' ); ?>> <?php _e('Im Beitrittsformular einen vierten Haken zu den Arbeitsstunden anzeigen (Pflichtfeld)','club-manager'); ?></label><br>
                <textarea name="join_work_text" rows="3" class="large-text" placeholder="<?php echo esc_attr( TB_Joinform::default_work_text() ); ?>"><?php echo esc_textarea( $settings['join_work_text'] ?? '' ); ?></textarea>
                <p class="description"><?php _e('Text leer lassen = Standardtext. Standardmäßig ist der Haken aus.','club-manager'); ?></p></td></tr>
        <?php
        global $wpdb; $jcats = (array) $wpdb->get_results( "SELECT id, name FROM {$wpdb->prefix}tb_member_categories ORDER BY sort_order, name" );
        $jcur = TB_Joinform::custom_types(); $jrows = [];
        if ( $jcur ) { foreach ( $jcur as $l => $t ) $jrows[] = [ $l, $t['category_id'], $t['family'] ]; }
        else { foreach ( TB_Joinform::legacy_types() as $l => $cn ) { $cid = 0; foreach ( $jcats as $c ) if ( $c->name === $cn ) { $cid = (int) $c->id; break; } $jrows[] = [ $l, $cid, $l === 'Familienmitgliedschaft' ]; } }
        while ( count( $jrows ) < count( $jcur ?: TB_Joinform::legacy_types() ) + 3 ) $jrows[] = [ '', 0, false ];
        ?>
        <tr><th><?php _e('Auswahl im Formular','club-manager'); ?></th>
            <td><input type="hidden" name="join_types_present" value="1">
                <table class="widefat striped" style="max-width:760px"><thead><tr><th><?php _e('Bezeichnung im Formular','club-manager'); ?></th><th><?php _e('Mitgliedsart (Beitragsgruppe)','club-manager'); ?></th><th><?php _e('Familie?','club-manager'); ?></th></tr></thead><tbody>
                <?php foreach ( $jrows as $i => $r ): ?>
                <tr><td><input type="text" name="join_types[<?php echo (int) $i; ?>][label]" value="<?php echo esc_attr( $r[0] ); ?>" class="regular-text"></td>
                    <td><select name="join_types[<?php echo (int) $i; ?>][category_id]"><option value="0"><?php _e('– keine –','club-manager'); ?></option><?php foreach ( $jcats as $c ) echo '<option value="' . (int) $c->id . '"' . selected( (int) $r[1], (int) $c->id, false ) . '>' . esc_html( $c->name ) . '</option>'; ?></select></td>
                    <td><input type="checkbox" name="join_types[<?php echo (int) $i; ?>][family]" value="1" <?php checked( ! empty( $r[2] ) ); ?>></td></tr>
                <?php endforeach; ?></tbody></table>
                <p class="description"><?php _e('Diese Bezeichnungen sieht der Antragsteller im Auswahlfeld „Art der Mitgliedschaft“. Die Mitgliedsart bestimmt Beitrag und Statistik. „Familie“ blendet die Erfassung weiterer Familienmitglieder ein. Leere Zeilen werden ignoriert; zum Entfernen die Bezeichnung leeren.','club-manager'); ?></p>
                <label><input type="checkbox" name="join_types_reset" value="1"> <?php _e('Auf die Standardliste zurücksetzen','club-manager'); ?></label></td></tr>
        <tr><th><?php _e('WordPress-Einladung bei Freigabe','club-manager'); ?></th>
            <td><label><input type="checkbox" name="member_invite_wp_user" value="1" <?php checked($settings['member_invite_wp_user']??0,1); ?>>
                <?php _e('Neu freigegebenen Mitgliedern automatisch einen WordPress-Account anlegen und per Willkommensmail (inkl. Einladungslink zum Passwort-Setzen) einladen','club-manager'); ?></label>
                <p class="description"><?php _e('Standardmäßig deaktiviert. Betrifft nur die Beitritts-Freigabe – die separate Einstellung „WP-User automatisch anlegen" oben bei Buchungsregeln gilt unabhängig davon für buchende Gäste.','club-manager'); ?></p>
            </td></tr>
    </table>

    <p style="background:#fffbeb;border:1px solid #fde68a;border-radius:6px;padding:10px 14px;max-width:600px">
        <?php _e('Beim Testen kann das Spam-Schutz-Limit (max. Versuche pro 10 Min.) erreicht werden. Falls dann „Zu viele Anfragen" erscheint, hier zurücksetzen:','club-manager'); ?>
        <br>
        <a href="<?php echo wp_nonce_url(admin_url('admin-post.php?action=tb_reset_rate_limits'), 'tb_reset_rate_limits'); ?>"
           class="button button-small" style="margin-top:6px"
           onclick="return confirm('<?php echo esc_js(__('Alle Spam-Schutz-Sperren zurücksetzen?','club-manager')); ?>')">
            ↺ <?php _e('Sperren jetzt zurücksetzen','club-manager'); ?>
        </a>
    </p>

    <p style="background:#fef2f2;border:1px solid #fecaca;border-radius:6px;padding:10px 14px;max-width:600px">
        <?php _e('Bei Datenbankfehlern wie "Unknown column" (z.B. nach einem Plugin-Update) hier die Datenbankstruktur prüfen und reparieren lassen:','club-manager'); ?>
        <br>
        <a href="<?php echo wp_nonce_url(admin_url('admin-post.php?action=tb_repair_database'), 'tb_repair_database'); ?>"
           class="button button-small button-primary" style="margin-top:6px">
            🔧 <?php _e('Datenbank jetzt prüfen & reparieren','club-manager'); ?>
        </a>
    </p>

    <?php $last_mail_error = get_option('tb_last_mail_error', ''); ?>
    <div style="background:#eff6ff;border:1px solid #bfdbfe;border-radius:6px;padding:10px 14px;max-width:600px">
        <strong>✉️ <?php _e('E-Mail-Versand testen','club-manager'); ?></strong>
        <p style="margin:6px 0;font-size:13px;color:#555">
            <?php _e('Falls keine Freigabe-/Willkommensmails ankommen, hier testen ob wp_mail() auf diesem Server grundsätzlich funktioniert (sendet an die Freigeber-Adresse oben):','club-manager'); ?>
        </p>
        <a href="<?php echo wp_nonce_url(admin_url('admin-post.php?action=tb_send_test_mail'), 'tb_send_test_mail'); ?>"
           class="button button-small">
            📧 <?php _e('Test-Mail jetzt senden','club-manager'); ?>
        </a>
        <?php if ( $last_mail_error ): ?>
        <p style="margin-top:10px;padding:8px 10px;background:#fef2f2;border-left:3px solid #dc2626;font-size:12px;font-family:monospace;color:#991b1b">
            <?php echo esc_html($last_mail_error); ?>
        </p>
        <?php endif; ?>
    </div>

    <h3><?php _e('E-Mail an Freigeber', 'club-manager'); ?></h3>
    <table class="form-table">
        <tr><th><?php _e('Betreff','club-manager'); ?></th>
            <td><input type="text" name="join_email_subject" value="<?php echo esc_attr($settings['join_email_subject'] ?? ''); ?>" class="large-text"></td></tr>
        <tr><th><?php _e('Inhalt','club-manager'); ?></th>
            <td>
                <textarea name="join_email_body" rows="10" class="large-text" style="font-family:monospace"><?php echo esc_textarea($settings['join_email_body'] ?? ''); ?></textarea>
                <p class="description">
                    <?php _e('Platzhalter:','club-manager'); ?>
                    <code>{vorname}</code> <code>{nachname}</code> <code>{mitgliedschaft}</code>
                    <code>{geburtsdatum}</code> <code>{strasse}</code> <code>{plz}</code> <code>{ort}</code>
                    <code>{email}</code> <code>{iban}</code> <code>{bank}</code>
                    <code>{freigabe_link}</code> <code>{vereinsname}</code> <code>{familienmitglieder}</code>
                </p>
                <p class="description"><?php _e('Der Platzhalter {familienmitglieder} listet bei Familienmitgliedschaften automatisch alle mit angemeldeten Angehörigen auf.','club-manager'); ?></p>
            </td></tr>
    </table>

    <h3><?php _e('Willkommensmail an neues Mitglied', 'club-manager'); ?></h3>
    <table class="form-table">
        <tr><th><?php _e('Betreff','club-manager'); ?></th>
            <td><input type="text" name="welcome_email_subject" value="<?php echo esc_attr($settings['welcome_email_subject'] ?? ''); ?>" class="large-text"></td></tr>
        <tr><th><?php _e('Inhalt','club-manager'); ?></th>
            <td>
                <textarea name="welcome_email_body" rows="10" class="large-text" style="font-family:monospace"><?php echo esc_textarea($settings['welcome_email_body'] ?? ''); ?></textarea>
                <p class="description">
                    <?php _e('Platzhalter:','club-manager'); ?>
                    <code>{anrede}</code> <code>{vorname}</code> <code>{nachname}</code> <code>{mitgliedsnummer}</code>
                    <code>{mitgliedschaft}</code> <code>{vereinsname}</code>
                </p>
                <p class="description">
                    <strong><?php _e('{anrede} passt sich automatisch an:','club-manager'); ?></strong>
                    <?php _e('Bei Familienmitgliedschaft (Hauptperson) →', 'club-manager'); ?> <em>„Liebe Familie Claude"</em>,
                    <?php _e('bei Einzelmitgliedschaft →', 'club-manager'); ?> <em>„Hallo Anna"</em>.
                    <?php _e('Verwende {anrede} statt „Hallo {vorname}" am Beginn der Mail.', 'club-manager'); ?>
                </p>
            </td></tr>
    </table>

    <?php submit_button(__('Einstellungen speichern', 'club-manager')); ?>
</form>
<style>
.tb-set-tabs{margin:14px 0 4px}.tb-set-tabs .nav-tab{cursor:pointer}
.tb-set-panel{display:none}.tb-set-panel.on{display:block}
.tb-set-hint{color:#50575e;margin:6px 0 0}
</style>
<script>
(function(){
    // Einstellungen in Reiter aufteilen (nur Anzeige – gespeichert wird weiterhin alles mit einem Klick)
    var form=document.querySelector('.wrap.tb-admin > form'); if(!form) return;
    var names={verein:<?php echo wp_json_encode( __( 'Verein', 'club-manager' ) ); ?>,buchung:<?php echo wp_json_encode( __( 'Buchung & Kalender', 'club-manager' ) ); ?>,zahlung:<?php echo wp_json_encode( __( 'Zahlung & SEPA', 'club-manager' ) ); ?>,email:<?php echo wp_json_encode( __( 'E-Mail', 'club-manager' ) ); ?>,mitglieder:<?php echo wp_json_encode( __( 'Mitglieder', 'club-manager' ) ); ?>,technik:<?php echo wp_json_encode( __( 'Technik', 'club-manager' ) ); ?>};
    var panels={},order=[],cur=null,submit=form.querySelector('p.submit');
    [].slice.call(form.children).forEach(function(el){
        if(el===submit) { cur=null; return; }
        if(el.tagName==='H2'&&el.dataset.tbtab){ var t=el.dataset.tbtab; if(!panels[t]){ panels[t]=document.createElement('div'); panels[t].className='tb-set-panel'; panels[t].dataset.tab=t; order.push(t); } cur=panels[t]; }
        if(cur) cur.appendChild(el);
    });
    if(order.length<2) return;
    var nav=document.createElement('nav'); nav.className='nav-tab-wrapper tb-set-tabs';
    var keys=Object.keys(names).filter(function(k){return panels[k];});
    keys.forEach(function(k){ var a=document.createElement('a'); a.className='nav-tab'; a.textContent=names[k]; a.dataset.tab=k; a.href='#'+k; nav.appendChild(a); });
    var anchor=submit||null; keys.forEach(function(k){ form.insertBefore(panels[k],anchor); });
    form.insertBefore(nav,panels[keys[0]]);
    var hint=document.createElement('p'); hint.className='tb-set-hint description'; hint.textContent=<?php echo wp_json_encode( __( 'Alle Reiter werden zusammen gespeichert.', 'club-manager' ) ); ?>; form.insertBefore(hint,submit);
    function show(k){ if(!panels[k]) k=keys[0]; keys.forEach(function(x){ panels[x].classList.toggle('on',x===k); }); [].slice.call(nav.children).forEach(function(a){ a.classList.toggle('nav-tab-active',a.dataset.tab===k); }); try{ sessionStorage.setItem('tbSetTab',k); }catch(e){} }
    nav.addEventListener('click',function(e){ var a=e.target.closest('a'); if(!a) return; e.preventDefault(); show(a.dataset.tab); history.replaceState(null,'','#'+a.dataset.tab); });
    // Pflichtfeld in einem anderen Reiter: dorthin wechseln
    form.addEventListener('invalid',function(e){ var p=e.target.closest('.tb-set-panel'); if(p&&!p.classList.contains('on')) show(p.dataset.tab); },true);
    var start=(location.hash||'').slice(1); if(!panels[start]){ try{ start=sessionStorage.getItem('tbSetTab')||''; }catch(e){ start=''; } }
    show(start);
})();
</script>
</div>
