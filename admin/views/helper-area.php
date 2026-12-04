<?php if ( ! defined('ABSPATH') ) exit;
if ( ! current_user_can('administrator') ) wp_die( __('Nur für Administratoren.', 'club-manager') );
$pid = TB_Helper_Area::page_id(); $p = $pid ? get_post( $pid ) : null; $url = TB_Helper_Area::page_url();
?>
<div class="wrap tb-admin">
<h1>📱 <?php _e('Helfer-Bereich','club-manager'); ?></h1>
<p class="description" style="max-width:860px"><?php _e('Eine eigene Seite auf der Webseite, auf der Helfer nach der Anmeldung ihre Aufgaben am Handy erledigen – mit großen Kacheln und wahlweise der Ansicht „Einfach & groß“. Jeder sieht nur die Aufgaben, für die er unter Helfer & Rechte das Recht hat. Die Anmeldung ist die normale WordPress-Anmeldung – mit Captcha und Zwei-Faktor aus „Anmeldung & Sicherheit“, wenn dort eingeschaltet.','club-manager'); ?></p>
<?php if ( ! empty($_GET['updated']) ): ?><div class="notice notice-success is-dismissible"><p><?php _e('Gespeichert.','club-manager'); ?></p></div><?php endif; ?>
<form method="post" action="<?php echo esc_url( admin_url('admin-post.php') ); ?>" style="max-width:860px">
<?php wp_nonce_field('tb_ha_settings'); ?><input type="hidden" name="action" value="tb_ha_settings">
<h2><?php _e('Seite','club-manager'); ?></h2>
<p><label><?php _e('Name der Seite','club-manager'); ?><br><input type="text" name="page_title" class="regular-text" value="<?php echo esc_attr( $p ? $p->post_title : __('Helfer','club-manager') ); ?>"></label></p>
<p><label><?php _e('Adresse','club-manager'); ?><br><code><?php echo esc_html( trailingslashit( home_url() ) ); ?></code><input type="text" name="page_slug" value="<?php echo esc_attr( $p ? $p->post_name : 'helfer' ); ?>" style="width:180px"></label></p>
<?php if ( $url ): ?><p>✅ <?php _e('Seite vorhanden:','club-manager'); ?> <a href="<?php echo esc_url( $url ); ?>" target="_blank"><?php echo esc_html( $url ); ?></a> <span class="description"><?php _e('(Name und Adresse werden beim Speichern übernommen)','club-manager'); ?></span></p>
<?php else: ?><p><label><input type="checkbox" name="create_page" value="1" checked> <strong><?php _e('Seite jetzt anlegen','club-manager'); ?></strong></label> <span class="description"><?php _e('– oder den Shortcode [club_helper] auf einer eigenen Seite einfügen.','club-manager'); ?></span></p><?php endif; ?>
<p class="description"><?php _e('Die Seite wird nicht von Suchmaschinen erfasst, nicht zwischengespeichert und zeigt keine WordPress-Leiste. Tipp für Helfer: Seite im Handy-Browser öffnen und „Zum Startbildschirm hinzufügen“ – dann wirkt sie wie eine App.','club-manager'); ?></p>
<h2><?php _e('Darstellung','club-manager'); ?></h2>
<?php $tpls = wp_get_theme()->get_page_templates( $p ?: null, 'page' ); $cur_tpl = $p ? ( get_post_meta( $p->ID, '_wp_page_template', true ) ?: 'default' ) : 'default'; ?>
<p><label><?php _e('Seitenvorlage','club-manager'); ?><br><select name="page_template"><option value="default"><?php _e('Standard des Themes','club-manager'); ?></option><?php foreach ( $tpls as $file => $name ): ?><option value="<?php echo esc_attr( $file ); ?>" <?php selected( $cur_tpl, $file ); ?>><?php echo esc_html( $name ); ?></option><?php endforeach; ?></select></label>
<br><span class="description"><?php _e('Mit Elementor: „Elementor Volle Breite“ zeigt Kopf und Fuß der Webseite, „Elementor Canvas“ eine leere Seite ohne Kopf und Fuß. Alternativ die Seite mit Elementor bearbeiten und den Shortcode [club_helper] in ein Shortcode-Element setzen.','club-manager'); ?></span></p>
<p><label><input type="checkbox" name="helper_site_design" value="1" <?php checked( TB_Helper_Area::site_design() ); ?>> <?php _e('Design der Webseite übernehmen (Schrift und Farben von Elementor bzw. vom Theme)','club-manager'); ?></label></p>
<p><label><input type="checkbox" name="helper_own_header" value="1" <?php checked( TB_Helper_Area::own_header() ); ?>> <?php _e('Eigenen Kopf mit Vereinslogo und Seitentitel zeigen','club-manager'); ?></label> <span class="description"><?php _e('(ausschalten, wenn der Kopf der Webseite sichtbar ist)','club-manager'); ?></span></p>
<h2><?php _e('Ansicht','club-manager'); ?></h2>
<p><?php _e('Standard für neue Helfer:','club-manager'); ?>
<label style="margin-left:8px"><input type="radio" name="helper_default_view" value="simple" <?php checked( TB_Database::get_setting('helper_default_view','simple') !== 'normal' ); ?>> <?php _e('Einfach & groß','club-manager'); ?></label>
<label style="margin-left:8px"><input type="radio" name="helper_default_view" value="normal" <?php checked( TB_Database::get_setting('helper_default_view','simple'), 'normal' ); ?>> <?php _e('Normal','club-manager'); ?></label>
<br><span class="description"><?php _e('Jeder Helfer kann unten auf der Seite umschalten; seine Wahl wird gespeichert.','club-manager'); ?></span></p>
<h2><?php _e('Aufgaben im Helfer-Bereich','club-manager'); ?></h2>
<?php foreach ( TB_Helper_Area::tasks() as $k => $t ): $reg = TB_Modules::registry()[ $t['module'] ]; $missing = array_filter( $reg['requires'], fn( $r ) => $r !== 'helper_area' && ! TB_Modules::enabled( $r ) ); ?>
<p><label><input type="checkbox" name="module_<?php echo esc_attr( $t['module'] ); ?>" value="1" <?php checked( TB_Modules::flag( $t['module'] ) ); ?>> <?php echo $t['icon'] . ' <strong>' . esc_html( $t['label'] ) . '</strong>'; ?></label>
<?php if ( $missing ): ?><span style="color:#b45309"> – <?php printf( esc_html__('benötigt das Modul %s','club-manager'), esc_html( implode( ', ', array_map( fn( $r ) => TB_Modules::registry()[ $r ]['label'], $missing ) ) ) ); ?></span><?php endif; ?>
<br><span class="description" style="margin-left:22px"><?php echo esc_html( $reg['desc'] ); ?></span></p>
<?php endforeach; ?>
<p class="description"><?php _e('Wer „Mängel bearbeiten“ darf, sieht nur die Aufgabe „Mängel“ (dort lassen sich auch neue erfassen), nicht zusätzlich „Mangel melden“.','club-manager'); ?></p>
<?php submit_button( __('Speichern','club-manager') ); ?>
</form>
</div>
