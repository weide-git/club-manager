<?php if ( ! defined('ABSPATH') ) exit;
$is_admin = current_user_can('administrator');
$tab = ( $is_admin && ( $_GET['tab'] ?? '' ) === 'mail' ) ? 'mail' : 'report';
$base = admin_url( 'admin.php?page=tennis-board-report' );
$post = admin_url( 'admin-post.php' );
$cy = (int) current_time('Y');
$ptype = sanitize_key( $_GET['ptype'] ?? 'year' );
$year  = absint( $_GET['y'] ?? 0 ) ?: $cy;
$month = absint( $_GET['m'] ?? current_time('n') );
$q     = absint( $_GET['q'] ?? ceil( current_time('n') / 3 ) );
[ $from, $to, $label ] = TB_Utilization::period( $ptype, $year, $ptype === 'quarter' ? $q : $month, sanitize_text_field( $_GET['from'] ?? '' ), sanitize_text_field( $_GET['to'] ?? '' ) );
$allowed = TB_Board_Report::allowed_sections();
$sections = isset( $_GET['s'] ) ? array_values( array_intersect( $allowed, array_map( 'sanitize_key', (array) $_GET['s'] ) ) ) : $allowed;
$months_short = [ 1 => 'Jan', 'Feb', 'Mär', 'Apr', 'Mai', 'Jun', 'Jul', 'Aug', 'Sep', 'Okt', 'Nov', 'Dez' ];
?>
<div class="wrap tb-admin">
<h1>📊 <?php _e('Vorstandsbericht','club-manager'); ?></h1>
<?php if ( $is_admin ): ?><h2 class="nav-tab-wrapper"><a class="nav-tab <?php echo $tab === 'report' ? 'nav-tab-active' : ''; ?>" href="<?php echo esc_url( $base ); ?>"><?php _e('Bericht','club-manager'); ?></a><a class="nav-tab <?php echo $tab === 'mail' ? 'nav-tab-active' : ''; ?>" href="<?php echo esc_url( $base . '&tab=mail' ); ?>"><?php _e('Versand per E-Mail','club-manager'); ?> <?php echo TB_Board_Report::mail_enabled() ? '✓' : ''; ?></a></h2><?php endif; ?>

<?php if ( $tab === 'report' ): ?>
<form method="get" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin:10px 0 16px;background:#fff;border:1px solid #ddd;border-radius:8px;padding:10px 14px">
    <input type="hidden" name="page" value="tennis-board-report">
    <select name="ptype" onchange="this.form.querySelectorAll('[data-for]').forEach(e=>e.style.display=e.dataset.for.split(' ').includes(this.value)?'':'none')">
        <?php foreach ( [ 'year' => __('Jahr','club-manager'), 'season' => __('Saison','club-manager'), 'quarter' => __('Quartal','club-manager'), 'month' => __('Monat','club-manager'), 'custom' => __('Zeitraum','club-manager') ] as $k => $l ): ?><option value="<?php echo esc_attr($k); ?>" <?php selected( $ptype, $k ); ?>><?php echo esc_html($l); ?></option><?php endforeach; ?></select>
    <span data-for="year season quarter month" <?php echo $ptype === 'custom' ? 'style="display:none"' : ''; ?>><select name="y"><?php for ( $y = $cy; $y >= $cy - 6; $y-- ): ?><option <?php selected( $year, $y ); ?>><?php echo $y; ?></option><?php endfor; ?></select></span>
    <span data-for="quarter" <?php echo $ptype !== 'quarter' ? 'style="display:none"' : ''; ?>><select name="q"><?php for ( $i = 1; $i <= 4; $i++ ): ?><option value="<?php echo $i; ?>" <?php selected( $q, $i ); ?>><?php echo $i; ?>. <?php _e('Quartal','club-manager'); ?></option><?php endfor; ?></select></span>
    <span data-for="month" <?php echo $ptype !== 'month' ? 'style="display:none"' : ''; ?>><select name="m"><?php foreach ( $months_short as $k => $l ): ?><option value="<?php echo $k; ?>" <?php selected( $month, $k ); ?>><?php echo esc_html($l); ?></option><?php endforeach; ?></select></span>
    <span data-for="custom" <?php echo $ptype !== 'custom' ? 'style="display:none"' : ''; ?>><input type="date" name="from" value="<?php echo esc_attr( $from ); ?>"> – <input type="date" name="to" value="<?php echo esc_attr( $to ); ?>"></span>
    <span style="margin-left:8px"><?php foreach ( TB_Board_Report::SECTIONS as $k => $l ): if ( ! in_array( $k, $allowed, true ) ) continue; ?><label style="margin-right:8px"><input type="checkbox" name="s[]" value="<?php echo esc_attr( $k ); ?>" <?php checked( in_array( $k, $sections, true ) ); ?>> <?php echo esc_html( $l ); ?></label><?php endforeach; ?></span>
    <button class="button button-primary"><?php _e('Anzeigen','club-manager'); ?></button>
    <?php $print = wp_nonce_url( add_query_arg( [ 'action' => 'tb_board_print', 'from' => $from, 'to' => $to, 'label' => rawurlencode( $label ), 's' => $sections ], $post ), 'tb_board_print' ); ?>
    <a class="button" target="_blank" href="<?php echo esc_url( $print ); ?>">🖨 <?php _e('Druckansicht / PDF','club-manager'); ?></a>
</form>
<?php if ( ! $sections ): ?><p><?php _e('Bitte mindestens einen Bereich wählen.','club-manager'); ?></p>
<?php else: ?>
<div style="background:#fff;border:1px solid #ddd;border-radius:8px;padding:20px 24px;max-width:880px"><?php echo TB_Board_Report::render( TB_Board_Report::build( $from, $to, $sections ), $label ); ?></div>
<?php endif; ?>
<?php if ( ! current_user_can('administrator') ): ?><p class="description"><?php _e('Der Bereich Finanzen ist Administratoren vorbehalten.','club-manager'); ?></p><?php endif; ?>

<?php elseif ( $tab === 'mail' ): $ms = TB_Board_Report::mail_sections(); ?>
<form method="post" action="<?php echo esc_url( $post ); ?>" style="max-width:820px;background:#f9f9f9;border:1px solid #ddd;border-radius:8px;padding:12px 20px;margin-top:14px">
    <?php wp_nonce_field( 'tb_board_settings' ); ?><input type="hidden" name="action" value="tb_board_settings">
    <p class="description"><?php _e('Der regelmäßige Versand ist ausgeschaltet, bis du ihn hier einschaltest. Verschickt wird jeweils der abgelaufene Zeitraum, einmal je Zeitraum.','club-manager'); ?></p>
    <p><label><input type="checkbox" name="board_mail_enabled" value="1" <?php checked( TB_Board_Report::mail_enabled() ); ?>> <strong><?php _e('Vorstandsbericht regelmäßig per E-Mail senden','club-manager'); ?></strong></label></p>
    <p><label><?php _e('Wie oft','club-manager'); ?><br><select name="board_mail_interval"><?php foreach ( TB_Board_Report::INTERVALS as $k => $l ): ?><option value="<?php echo esc_attr($k); ?>" <?php selected( TB_Board_Report::mail_interval(), $k ); ?>><?php echo esc_html($l); ?></option><?php endforeach; ?></select></label></p>
    <p><label><?php _e('An (mehrere mit Komma)','club-manager'); ?><br><input type="text" name="board_mail_emails" class="large-text" value="<?php echo esc_attr( implode( ', ', TB_Board_Report::mail_emails() ) ); ?>" placeholder="vorstand@…, kassenwart@…"></label></p>
    <p><strong><?php _e('Bereiche in der Mail','club-manager'); ?></strong><br>
        <?php foreach ( TB_Board_Report::SECTIONS as $k => $l ): $avail = $k !== 'operations' || TB_Board_Report::operations_available(); ?>
        <label style="margin-right:12px;<?php echo $avail ? '' : 'opacity:.5'; ?>"><input type="checkbox" name="board_mail_sections[]" value="<?php echo esc_attr($k); ?>" <?php checked( in_array( $k, $ms, true ) ); ?>> <?php echo esc_html( $l ); ?></label>
        <?php endforeach; ?><br><span class="description"><?php _e('„Betrieb“ erscheint nur, wenn Mängel, Inventar oder Zählerstände eingeschaltet sind. Achtung: Mit „Finanzen“ enthält die Mail Beitrags- und Spendensummen – nur an Vorstandsmitglieder senden.','club-manager'); ?></span></p>
    <?php if ( ( $last = TB_Database::get_setting( 'board_mail_last', '' ) ) !== '' ): ?><p class="description"><?php printf( esc_html__('Zuletzt versendet für den Zeitraum ab %s.','club-manager'), esc_html( date_i18n( 'd.m.Y', strtotime( substr( $last, 1 ) ) ) ) ); ?></p><?php endif; ?>
    <p style="display:flex;gap:8px;flex-wrap:wrap"><?php submit_button( __('Speichern','club-manager'), 'primary', 'submit', false ); ?>
        <button class="button" name="test" value="1"><?php _e('Speichern und Test an meine Adresse (Vormonat)','club-manager'); ?></button></p>
</form>
<?php endif; ?>
</div>
