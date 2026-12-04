<?php if ( ! defined('ABSPATH') ) exit;
if ( ! current_user_can('administrator') ) wp_die( __('Nur für Administratoren.', 'club-manager') );
$reg = TB_Modules::registry();
$groups = [ 'core' => __('Grundbereiche','club-manager'), 'ext' => __('Erweiterungen','club-manager'), 'feature' => __('Einzelfunktionen','club-manager') ];
$first = ! TB_Modules::configured();
$deps = []; foreach ( $reg as $k => $m ) $deps[ $k ] = [ 'requires' => $m['requires'] ?? [], 'label' => $m['label'], 'dependents' => TB_Modules::dependents( $k ) ];
?>
<div class="wrap tb-admin">
<h1>🧩 <?php _e('Module', 'club-manager'); ?></h1>
<?php if ( ! empty($_GET['updated']) ): ?><div class="notice notice-success is-dismissible"><p><?php _e('Gespeichert.','club-manager'); ?></p></div><?php endif; ?>

<?php if ( $first ): ?>
<div style="max-width:900px;background:#fff8e5;border:1px solid #f0c27a;border-radius:8px;padding:14px 20px;margin:12px 0">
    <h2 style="margin-top:0"><?php _e('Willkommen! Wofür nutzt ihr den Club Manager?','club-manager'); ?></h2>
    <p><?php _e('Hake an, was ihr braucht – zum Beispiel nur die Platzbuchung, nur die Mitgliederverwaltung oder beides. Alles andere bleibt aus und lässt sich hier jederzeit nachträglich einschalten.','club-manager'); ?></p>
</div>
<?php else: ?>
<p class="description" style="max-width:900px"><?php _e('Jeder Bereich des Club Managers lässt sich ein- und ausschalten. Ein ausgeschalteter Bereich ist weder im Menü noch auf der Webseite sichtbar, tut nichts im Hintergrund und ist auch über direkte Adressen gesperrt. Abschalten löscht keine Daten – nach dem Wiedereinschalten ist alles wie vorher da.','club-manager'); ?></p>
<?php endif; ?>

<form method="post" action="<?php echo admin_url('admin-post.php'); ?>" style="max-width:900px" id="tb-modules-form">
    <?php wp_nonce_field('tb_save_modules'); ?><input type="hidden" name="action" value="tb_save_modules">
    <?php foreach ( $groups as $g => $gl ): ?>
    <h2 style="margin:22px 0 8px"><?php echo esc_html( $gl ); ?></h2>
    <?php if ( $g === 'feature' ): ?><p class="description" style="margin-top:-4px"><?php _e('Diese Schalter gibt es zusätzlich auf der jeweiligen Detailseite – beide Stellen zeigen immer denselben Stand.','club-manager'); ?></p><?php endif; ?>
    <?php foreach ( $reg as $key => $m ): if ( ( $m['group'] ?? 'ext' ) !== $g ) continue;
        $req = $m['requires'] ?? []; $req_l = array_map( fn( $r ) => $reg[ $r ]['label'] ?? $r, $req ); ?>
    <div class="tb-mod" data-key="<?php echo esc_attr( $key ); ?>" style="background:#f9f9f9;border:1px solid #ddd;border-radius:6px;padding:10px 16px;margin-bottom:8px">
        <label style="display:flex;gap:8px;align-items:center"><input type="checkbox" name="module_<?php echo esc_attr($key); ?>" value="1" <?php checked( TB_Modules::flag($key) ); ?>> <strong><?php echo esc_html($m['label']); ?></strong>
            <?php if ( TB_Modules::flag( $key ) && ! TB_Modules::enabled( $key ) ): ?><span style="color:#b45309;font-size:12px">(<?php _e('eingeschaltet, aber wirkungslos – benötigtes Modul ist aus','club-manager'); ?>)</span><?php endif; ?>
            <?php if ( ! empty( $m['page'] ) && TB_Modules::enabled( $key ) && ! $first ): ?><a href="<?php echo esc_url( admin_url( 'admin.php?page=' . $m['page'] ) ); ?>" style="margin-left:auto;font-size:12px"><?php _e('Einstellungen','club-manager'); ?> →</a><?php endif; ?></label>
        <p class="description" style="margin:4px 0 0 24px"><?php echo esc_html($m['desc']); ?>
            <?php if ( $req ): ?><br><span class="tb-req" style="font-size:12px"><?php printf( esc_html__('benötigt: %s','club-manager'), esc_html( implode( ', ', $req_l ) ) ); ?></span><?php endif; ?></p>
    </div>
    <?php endforeach; endforeach; ?>
    <?php submit_button( $first ? __('Auswahl speichern und loslegen','club-manager') : __('Speichern','club-manager') ); ?>
    <p class="description"><?php _e('Immer vorhanden: Übersicht, Einstellungen, Module, Helfer & Rechte, Änderungsprotokoll und Systemstatus.','club-manager'); ?></p>
</form>

<?php $fe_on = TB_Frontend::on(); ?>
<div id="tb-frontend" style="max-width:900px;background:#fff;border:1px solid #dcdcde;border-radius:8px;padding:12px 18px;margin:22px 0">
<h2 style="margin-top:0">🎨 <?php _e('Öffentliche Seiten im Design der Website','club-manager'); ?></h2>
<?php if ( ! empty( $_GET['fe_ok'] ) ): ?><div class="notice notice-success inline"><p><?php _e('Gespeichert.','club-manager'); ?></p></div><?php endif; ?>
<?php if ( ! empty( $_GET['fe_err'] ) ): ?><div class="notice notice-error inline"><p><?php _e('Die Seite konnte nicht angelegt werden.','club-manager'); ?></p></div><?php endif; ?>
<p class="description"><?php _e('Gilt für alle Seiten, die per Link ohne Anmeldung erreichbar sind: Dienstpläne, Veranstaltungen (Anmeldung und Antwort) und die Getränke-Erfassung. Standard: schlichte, eigenständige Seiten. Alternativ erscheinen sie im Design deiner Website (Kopf, Menü, Schrift). Dafür braucht es eine WordPress-Seite mit dem Shortcode [club_page]; danach zeigen alle Links auf diese Seite.','club-manager'); ?></p>
<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><?php wp_nonce_field( 'tb_frontend' ); ?><input type="hidden" name="action" value="tb_frontend"><input type="hidden" name="op" value="save">
  <p><label><input type="checkbox" name="theme" value="1" <?php checked( $fe_on ); ?>> <strong><?php _e('Im Design der Website anzeigen','club-manager'); ?></strong></label></p>
  <p><label><?php _e('Adresse der Seite mit [club_page]','club-manager'); ?><br><input type="url" name="page_url" value="<?php echo esc_attr( TB_Frontend::page_url() ); ?>" placeholder="https://…/anmeldung/" style="width:100%;max-width:520px"></label></p>
  <p><button class="button button-primary"><?php _e('Speichern','club-manager'); ?></button></p></form>
<?php if ( TB_Frontend::page_url() !== '' ): $fid = TB_Frontend::page_id(); $fp = $fid ? get_post( $fid ) : null; ?>
  <p style="margin:6px 0"><strong><?php _e('Prüfung:','club-manager'); ?></strong> <?php
    if ( ! $fp ) echo '❌ ' . esc_html__( 'Zu dieser Adresse wurde keine Seite gefunden (Adresse prüfen, Seite muss veröffentlicht sein). Bis dahin bleibt es bei der schlichten Ansicht.', 'club-manager' );
    elseif ( TB_Frontend::has_other( $fp->post_content ) && ! TB_Frontend::has_tag( $fp->post_content ) ) echo '❌ ' . esc_html( sprintf( __( 'Die Seite „%s“ enthält schon andere Club-Manager-Bereiche (z. B. Helfer-Bereich, Mitgliederbereich oder Kalender), aber kein [club_page]. Bitte [club_page] dort einfügen (z. B. unter den Kalender) oder eine eigene Seite verwenden. Bis dahin bleibt es bei der schlichten Ansicht.', 'club-manager' ), $fp->post_title ) );
    else { $has = has_shortcode( (string) $fp->post_content, 'club_page' ); echo '✅ ' . esc_html( sprintf( __( 'Seite gefunden: „%s“.', 'club-manager' ), $fp->post_title ) ) . ' ' . ( $has ? '✅ ' . esc_html__( 'Shortcode [club_page] ist enthalten.', 'club-manager' ) : '⚠ ' . esc_html__( 'Kein [club_page] im Seiteninhalt – der Inhalt wird unter den Seitentext gesetzt. Bei Seitenbaukästen besser einen „Shortcode“-Baustein mit [club_page] einfügen.', 'club-manager' ) ); } ?></p>
<?php endif; ?>
<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><?php wp_nonce_field( 'tb_frontend' ); ?><input type="hidden" name="action" value="tb_frontend"><input type="hidden" name="op" value="make">
  <button class="button"><?php _e('Seite „Anmeldung & Termine“ automatisch anlegen','club-manager'); ?></button> <span class="description"><?php _e('Legt eine neue WordPress-Seite an und schaltet die Einstellung ein. Ist die Seite nicht erreichbar, bleibt die schlichte Ansicht.','club-manager'); ?></span></form>
</div>
<script>
(function(){
    const deps = <?php echo wp_json_encode( $deps ); ?>, form = document.getElementById('tb-modules-form');
    const box = k => form.querySelector('input[name="module_' + k + '"]');
    // Module, deren Voraussetzung aus ist, ausgrauen (Häkchen bleibt erhalten, wirkt aber erst mit der Voraussetzung)
    const refresh = () => Object.keys(deps).forEach(k => {
        const ok = deps[k].requires.every(r => box(r) && box(r).checked && !box(r).closest('.tb-mod').classList.contains('tb-off'));
        const el = form.querySelector('.tb-mod[data-key="' + k + '"]'); el.classList.toggle('tb-off', !ok); el.style.opacity = ok ? '' : '.5';
    });
    for (let i = 0; i < 3; i++) refresh();
    form.addEventListener('change', e => {
        const m = e.target.name && e.target.name.match(/^module_(.+)$/);
        if (m && !e.target.checked) {
            const on = deps[m[1]].dependents.filter(d => box(d) && box(d).checked).map(d => deps[d].label);
            if (on.length && !confirm(<?php echo wp_json_encode( __('Damit werden auch diese Bereiche ausgeblendet:','club-manager') ); ?> + '\n\n• ' + on.join('\n• ') + '\n\n' + <?php echo wp_json_encode( __('Es werden keine Daten gelöscht. Trotzdem abschalten?','club-manager') ); ?>)) { e.target.checked = true; }
        }
        for (let i = 0; i < 3; i++) refresh();
    });
})();
</script>
</div>
