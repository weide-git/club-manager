<?php if ( ! defined('ABSPATH') ) exit;
$is_admin = current_user_can('administrator');
$ptype = sanitize_key( $_GET['ptype'] ?? '' );
$cy = (int) current_time('Y'); [ $ss, $se ] = TB_Utilization::season_months();
if ( ! $ptype ) { $m = (int) current_time('n'); $in = $se >= $ss ? ( $m >= $ss && $m <= $se ) : ( $m >= $ss || $m <= $se ); $ptype = $in ? 'season' : 'year'; }
$year  = absint( $_GET['y'] ?? 0 ) ?: ( $ptype === 'season' && $se < $ss && (int) current_time('n') <= $se ? $cy - 1 : $cy );
$month = absint( $_GET['m'] ?? current_time('n') );
[ $from, $to, $label ] = TB_Utilization::period( $ptype, $year, $month, sanitize_text_field( $_GET['from'] ?? '' ), sanitize_text_field( $_GET['to'] ?? '' ) );
$all_courts = TB_Utilization::courts();
$sel = array_map( 'absint', (array) ( $_GET['c'] ?? [] ) );
$r = TB_Utilization::compute( $from, $to, $sel );
$n1 = fn( $v, $d = 0 ) => $v === null ? '—' : number_format_i18n( (float) $v, $d );
$months_short = [ 1 => 'Jan', 'Feb', 'Mär', 'Apr', 'Mai', 'Jun', 'Jul', 'Aug', 'Sep', 'Okt', 'Nov', 'Dez' ];
?>
<div class="wrap tb-admin">
<h1>🎾 <?php _e('Platzauslastung','club-manager'); ?></h1>

<form method="get" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin:10px 0 16px;background:#fff;border:1px solid #ddd;border-radius:8px;padding:10px 14px">
    <input type="hidden" name="page" value="tennis-utilization">
    <select name="ptype" onchange="this.form.querySelectorAll('[data-for]').forEach(e=>e.style.display=e.dataset.for.split(' ').includes(this.value)?'':'none')">
        <?php foreach ( [ 'season' => __('Saison','club-manager'), 'year' => __('Jahr','club-manager'), 'month' => __('Monat','club-manager'), 'custom' => __('Zeitraum','club-manager') ] as $k => $l ): ?><option value="<?php echo esc_attr($k); ?>" <?php selected( $ptype, $k ); ?>><?php echo esc_html($l); ?></option><?php endforeach; ?></select>
    <span data-for="season year month" <?php echo $ptype === 'custom' ? 'style="display:none"' : ''; ?>><select name="y"><?php for ( $y = $cy + 1; $y >= $cy - 6; $y-- ): ?><option <?php selected( $year, $y ); ?>><?php echo $y; ?></option><?php endfor; ?></select></span>
    <span data-for="month" <?php echo $ptype !== 'month' ? 'style="display:none"' : ''; ?>><select name="m"><?php foreach ( $months_short as $k => $l ): ?><option value="<?php echo $k; ?>" <?php selected( $month, $k ); ?>><?php echo esc_html($l); ?></option><?php endforeach; ?></select></span>
    <span data-for="custom" <?php echo $ptype !== 'custom' ? 'style="display:none"' : ''; ?>><input type="date" name="from" value="<?php echo esc_attr( $from ); ?>"> – <input type="date" name="to" value="<?php echo esc_attr( $to ); ?>"></span>
    <span style="margin-left:8px"><?php foreach ( $all_courts as $c ): ?><label style="margin-right:8px"><input type="checkbox" name="c[]" value="<?php echo (int) $c->id; ?>" <?php checked( ! $sel || in_array( (int) $c->id, $sel, true ) ); ?>> <?php echo esc_html( $c->name ); ?></label><?php endforeach; ?></span>
    <button class="button button-primary"><?php _e('Anzeigen','club-manager'); ?></button>
</form>

<h2 style="margin-bottom:2px"><?php echo esc_html( $label ); ?></h2>
<p class="description" style="margin-top:0"><?php printf( esc_html__('%1$s – %2$s · %3$d Plätze · Öffnungszeit %4$s–%5$s Uhr · Grundlage: bestätigte Buchungen; Sperrzeiten zählen nicht als verfügbar.','club-manager'), esc_html( date_i18n( 'd.m.Y', strtotime( $from ) ) ), esc_html( date_i18n( 'd.m.Y', strtotime( $to ) ) ), $r['courts'], esc_html( sprintf( '%02d:%02d', intdiv( $r['open'], 60 ), $r['open'] % 60 ) ), esc_html( sprintf( '%02d:%02d', intdiv( $r['close'], 60 ), $r['close'] % 60 ) ) ); ?></p>

<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:12px;max-width:1100px;margin:12px 0">
<?php foreach ( [ [ __('Auslastung','club-manager'), $n1( $r['pct'], 1 ) . ' %' ], [ __('Belegte Stunden','club-manager'), $n1( $r['used_h'] ) . ' h', sprintf( __('von %s h','club-manager'), $n1( $r['cap_h'] ) ) ], [ __('Buchungen','club-manager'), $n1( $r['bookings'] ) ], [ __('Gesperrt','club-manager'), $n1( $r['blocked_h'] ) . ' h' ] ] as $k ): ?>
    <div style="background:#fff;border:1px solid #ddd;border-radius:8px;padding:12px 16px"><div style="font-size:12px;color:#666;text-transform:uppercase"><?php echo esc_html( $k[0] ); ?></div><div style="font-size:24px;font-weight:700"><?php echo esc_html( $k[1] ); ?></div><?php if ( ! empty( $k[2] ) ): ?><div class="description"><?php echo esc_html( $k[2] ); ?></div><?php endif; ?></div>
<?php endforeach; ?>
</div>

<?php if ( ! $r['bookings'] ): ?><div class="notice notice-info inline"><p><?php _e('Im gewählten Zeitraum gibt es keine bestätigten Buchungen auf diesen Plätzen.','club-manager'); ?></p></div><?php endif; ?>

<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(480px,1fr));gap:18px;max-width:1300px">
<div style="background:#fff;border:1px solid #ddd;border-radius:8px;padding:14px 18px">
    <h3 style="margin-top:0"><?php _e('Wochentag × Uhrzeit','club-manager'); ?></h3>
    <div style="overflow-x:auto"><table style="border-collapse:collapse;font-size:11px">
        <tr><th></th><?php for ( $h = $r['h0']; $h < $r['h1']; $h++ ): ?><th style="padding:2px;font-weight:400;color:#666;min-width:28px"><?php echo $h; ?></th><?php endfor; ?></tr>
        <?php foreach ( TB_Utilization::DAYS as $wd => $dn ): ?><tr><th style="padding:2px 6px;text-align:right;color:#444"><?php echo esc_html( $dn ); ?></th>
            <?php for ( $h = $r['h0']; $h < $r['h1']; $h++ ): $v = $r['heat'][ $wd ][ $h ]; $p = $v['pct']; ?>
            <td title="<?php echo esc_attr( $dn . ' ' . sprintf( '%02d–%02d Uhr', $h, $h + 1 ) . ': ' . ( $p === null ? 'keine Kapazität' : $n1( $p, 0 ) . ' % (' . $n1( $v['used_h'], 1 ) . ' von ' . $n1( $v['cap_h'], 1 ) . ' h)' ) ); ?>" style="width:28px;height:24px;text-align:center;border:1px solid #fff;background:<?php echo TB_Utilization::heat_color( $p ); ?>;color:<?php echo $p !== null && $p > 55 ? '#fff' : '#555'; ?>"><?php echo $p === null ? '' : $n1( $p, 0 ); ?></td>
            <?php endfor; ?></tr><?php endforeach; ?>
    </table></div>
    <p class="description"><?php _e('Prozent der verfügbaren Platzstunden je Feld. Mit der Maus über ein Feld fahren für Details.','club-manager'); ?></p>
    <?php if ( $r['peaks'] ): ?>
    <p><strong><?php _e('Spitzenzeiten','club-manager'); ?>:</strong> <?php echo esc_html( implode( ' · ', array_map( fn( $x ) => TB_Utilization::slot_label( $x ) . ' (' . $n1( $x['pct'] ) . ' %)', $r['peaks'] ) ) ); ?><br>
       <strong><?php _e('Kaum genutzt','club-manager'); ?>:</strong> <?php echo esc_html( implode( ' · ', array_map( fn( $x ) => TB_Utilization::slot_label( $x ) . ' (' . $n1( $x['pct'] ) . ' %)', $r['low'] ) ) ); ?></p>
    <table class="widefat" style="max-width:520px"><thead><tr><th></th><?php foreach ( array_keys( reset( $r['bands'] ) ) as $b ): ?><th style="text-align:right"><?php echo esc_html( $b ); ?></th><?php endforeach; ?></tr></thead><tbody>
    <?php foreach ( $r['bands'] as $days => $bs ): ?><tr><td><?php echo esc_html( $days ); ?></td><?php foreach ( $bs as $v ): ?><td style="text-align:right"><?php echo esc_html( $n1( $v ) . ( $v === null ? '' : ' %' ) ); ?></td><?php endforeach; ?></tr><?php endforeach; ?></tbody></table>
    <?php endif; ?>
</div>

<div>
    <div style="background:#fff;border:1px solid #ddd;border-radius:8px;padding:14px 18px;margin-bottom:18px">
        <h3 style="margin-top:0"><?php _e('Auslastung je Platz','club-manager'); ?></h3>
        <?php foreach ( $r['per_court'] as $pc ): ?>
            <div style="display:flex;align-items:center;gap:10px;margin:6px 0"><span style="width:120px"><?php echo esc_html( $pc['name'] ); ?></span>
                <span style="flex:1;background:#eee;border-radius:4px;height:14px;overflow:hidden"><span style="display:block;height:14px;width:<?php echo (float) ( $pc['pct'] ?? 0 ); ?>%;background:<?php echo esc_attr( $pc['color'] ?: '#2D6A3F' ); ?>"></span></span>
                <span style="width:110px;text-align:right"><?php echo esc_html( $n1( $pc['pct'], 1 ) . ' % · ' . $n1( $pc['used_h'] ) . ' h' ); ?></span></div>
        <?php endforeach; ?>
    </div>
    <div style="background:#fff;border:1px solid #ddd;border-radius:8px;padding:14px 18px;margin-bottom:18px">
        <h3 style="margin-top:0"><?php _e('Wer spielt?','club-manager'); ?></h3>
        <?php $tot = array_sum( array_column( $r['categories'], 'hours' ) ); ?>
        <div style="display:flex;height:22px;border-radius:5px;overflow:hidden;background:#eee;margin-bottom:10px"><?php foreach ( $r['categories'] as $k => $x ) if ( $x['share'] > 0 ): ?><span title="<?php echo esc_attr( $x['label'] . ': ' . $n1( $x['share'], 1 ) . ' %' ); ?>" style="width:<?php echo (float) $x['share']; ?>%;background:<?php echo TB_Utilization::COLORS[ $k ]; ?>"></span><?php endif; ?></div>
        <table class="widefat striped"><thead><tr><th><?php _e('Art','club-manager'); ?></th><th style="text-align:right"><?php _e('Buchungen','club-manager'); ?></th><th style="text-align:right"><?php _e('Stunden','club-manager'); ?></th><th style="text-align:right"><?php _e('Anteil','club-manager'); ?></th></tr></thead><tbody>
        <?php foreach ( $r['categories'] as $k => $x ): ?><tr><td><span style="display:inline-block;width:10px;height:10px;border-radius:2px;background:<?php echo TB_Utilization::COLORS[ $k ]; ?>"></span> <?php echo esc_html( $x['label'] ); ?></td><td style="text-align:right"><?php echo esc_html( $n1( $x['count'] ) ); ?></td><td style="text-align:right"><?php echo esc_html( $n1( $x['hours'], 1 ) ); ?></td><td style="text-align:right"><?php echo esc_html( $n1( $x['share'], 1 ) ); ?> %</td></tr><?php endforeach; ?>
        </tbody></table>
        <p class="description"><?php _e('Training und Veranstaltungen kommen aus den Serien (Art), Einzeltermine aus dem Backend zählen als Veranstaltung. Buchungen über den Kalender zählen als Mitglied, wenn das Website-Konto oder die E-Mail-Adresse zu einem Mitglied gehört, sonst als Gast.','club-manager'); ?></p>
    </div>
    <?php if ( count( $r['per_month'] ) > 1 ): $maxp = max( 1, max( array_map( fn( $x ) => (float) ( $x['pct'] ?? 0 ), $r['per_month'] ) ) ); ?>
    <div style="background:#fff;border:1px solid #ddd;border-radius:8px;padding:14px 18px">
        <h3 style="margin-top:0"><?php _e('Verlauf je Monat','club-manager'); ?></h3>
        <div style="display:flex;align-items:flex-end;gap:6px;height:140px;border-bottom:1px solid #ccc;padding-top:14px">
        <?php foreach ( $r['per_month'] as $ym => $x ): ?><div style="flex:1;text-align:center;font-size:11px"><div style="color:#444"><?php echo esc_html( $n1( $x['pct'] ) ); ?>%</div><div title="<?php echo esc_attr( $n1( $x['used_h'] ) . ' von ' . $n1( $x['cap_h'] ) . ' h' ); ?>" style="height:<?php echo round( ( (float) ( $x['pct'] ?? 0 ) ) / $maxp * 110 ); ?>px;background:#b01c2e;border-radius:3px 3px 0 0"></div></div><?php endforeach; ?>
        </div>
        <div style="display:flex;gap:6px"><?php foreach ( array_keys( $r['per_month'] ) as $ym ): ?><div style="flex:1;text-align:center;font-size:11px;color:#666"><?php echo esc_html( $months_short[ (int) substr( $ym, 5, 2 ) ] . ( count( $r['per_month'] ) <= 14 ? '' : ' ' . substr( $ym, 2, 2 ) ) ); ?></div><?php endforeach; ?></div>
    </div>
    <?php endif; ?>
</div>
</div>

<?php if ( $is_admin ): ?>
<details style="margin-top:22px;max-width:700px"><summary style="cursor:pointer"><?php _e('Saison festlegen','club-manager'); ?></summary>
    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="background:#f9f9f9;border:1px solid #ddd;border-radius:8px;padding:10px 16px;margin-top:8px">
        <?php wp_nonce_field( 'tb_util_settings' ); ?><input type="hidden" name="action" value="tb_util_settings">
        <p><?php _e('Die Saison geht von','club-manager'); ?> <select name="season_start_month"><?php foreach ( $months_short as $k => $l ): ?><option value="<?php echo $k; ?>" <?php selected( $ss, $k ); ?>><?php echo esc_html($l); ?></option><?php endforeach; ?></select>
            <?php _e('bis','club-manager'); ?> <select name="season_end_month"><?php foreach ( $months_short as $k => $l ): ?><option value="<?php echo $k; ?>" <?php selected( $se, $k ); ?>><?php echo esc_html($l); ?></option><?php endforeach; ?></select>
            <button class="button"><?php _e('Speichern','club-manager'); ?></button></p>
        <p class="description"><?php _e('Wird auch im Vorstandsbericht verwendet. Die Öffnungszeit (Grundlage der Kapazität) steht unter Verwaltung → Einstellungen.','club-manager'); ?></p>
    </form></details>
<?php endif; ?>
</div>
