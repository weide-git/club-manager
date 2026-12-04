<?php if ( ! defined('ABSPATH') ) exit;
if ( ! current_user_can( 'administrator' ) && ! TB_Roles::user_can( 'tb_confirm_payments' ) ) wp_die( __('Keine Berechtigung.', 'club-manager') );
$rows  = TB_Bank::open_bookings();
$today = current_time( 'Y-m-d' );
$f     = sanitize_key( $_GET['f'] ?? 'all' );
$past  = array_filter( $rows, fn( $b ) => $b->booking_date < $today );
$show  = $f === 'past' ? $past : $rows;
$total = array_sum( array_map( fn( $b ) => (float) $b->total_price, $show ) );
$bank  = TB_Bank::active();
?>
<div class="wrap tb-admin">
<h1>💳 <?php _e('Offene Buchungen', 'club-manager'); ?></h1>
<?php if ( ! empty( $_GET['ok'] ) ): ?><div class="notice notice-success is-dismissible"><p><?php _e('Als bezahlt markiert.', 'club-manager'); ?></p></div><?php endif; ?>
<?php if ( ! empty( $_GET['err'] ) ): ?><div class="notice notice-error"><p><?php echo esc_html( wp_unslash( rawurldecode( $_GET['err'] ) ) ); ?></p></div><?php endif; ?>
<p class="description" style="max-width:900px"><?php _e('Kostenpflichtige Buchungen, die noch nicht als bezahlt gelten (bestätigt oder in Zahlung). Online bezahlte Buchungen erscheinen hier nicht.', 'club-manager'); ?>
<?php if ( $bank ) _e(' Zahlungseingänge aus einem importierten Kontoauszug werden den Buchungen automatisch zugeordnet.', 'club-manager'); ?></p>
<p>
    <a class="button <?php echo $f !== 'past' ? 'button-primary' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=tennis-open-bookings' ) ); ?>"><?php echo esc_html( sprintf( 'Alle (%d)', count( $rows ) ) ); ?></a>
    <a class="button <?php echo $f === 'past' ? 'button-primary' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=tennis-open-bookings&f=past' ) ); ?>"><?php echo esc_html( sprintf( 'Termin vorbei (%d)', count( $past ) ) ); ?></a>
    <strong style="margin-left:16px"><?php echo esc_html( sprintf( 'Summe: %s', TB_Bank::money( $total ) ) ); ?></strong>
</p>
<?php if ( ! $show ): ?><p><strong>🎉 <?php _e('Keine offenen Buchungen.', 'club-manager'); ?></strong></p><?php else: ?>
<table class="widefat striped" style="max-width:1200px"><thead><tr><th>#</th><th><?php _e('Termin','club-manager'); ?></th><th><?php _e('Platz / Raum','club-manager'); ?></th><th><?php _e('Gebucht von','club-manager'); ?></th><th style="text-align:right"><?php _e('Betrag','club-manager'); ?></th><th><?php _e('Status','club-manager'); ?></th><th></th></tr></thead><tbody>
<?php foreach ( $show as $b ): $days = (int) floor( ( strtotime( $today ) - strtotime( $b->booking_date ) ) / DAY_IN_SECONDS ); ?>
<tr>
    <td><?php echo (int) $b->id; ?></td>
    <td style="white-space:nowrap"><?php echo esc_html( date_i18n( 'd.m.Y', strtotime( $b->booking_date ) ) . ' ' . substr( $b->start_time, 0, 5 ) . '–' . substr( $b->end_time, 0, 5 ) ); ?>
        <?php if ( $days > 0 ) echo '<br><span style="color:#b32d2e;font-size:12px">' . esc_html( sprintf( 'seit %d Tag(en) vorbei', $days ) ) . '</span>'; ?></td>
    <td><?php echo esc_html( $b->court_name ?: '—' ); ?><?php if ( $b->is_private_event ) echo ' <span title="Private Veranstaltung">🎉</span>'; ?></td>
    <td><?php echo esc_html( $b->member_name ?: $b->guest_name ?: '—' ); ?><?php if ( $b->guest_email ) echo '<br><span style="font-size:12px;color:#555">' . esc_html( $b->guest_email ) . '</span>'; ?></td>
    <td style="text-align:right;white-space:nowrap"><strong><?php echo esc_html( TB_Bank::money( $b->total_price ) ); ?></strong><?php if ( $b->price_manual ) echo ' <span title="Preis von Hand angepasst">✎</span>'; ?></td>
    <td><?php echo $b->status === 'pending' ? esc_html__( 'in Zahlung', 'club-manager' ) : esc_html__( 'bestätigt', 'club-manager' ); ?></td>
    <td style="white-space:nowrap">
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline">
            <?php wp_nonce_field( 'tb_booking_paid_' . (int) $b->id ); ?><input type="hidden" name="action" value="tb_mark_booking_paid"><input type="hidden" name="id" value="<?php echo (int) $b->id; ?>">
            <select name="method"><option value="cash"><?php echo esc_html( $bank ? 'bar (ins Kassenbuch)' : 'bar' ); ?></option><option value="other"><?php _e('anderweitig bezahlt','club-manager'); ?></option></select>
            <button class="button button-small button-primary" onclick="return confirm('Buchung #<?php echo (int) $b->id; ?> als bezahlt markieren?')"><?php _e('Bezahlt','club-manager'); ?></button>
        </form>
        <a class="button button-small" href="<?php echo esc_url( admin_url( 'admin.php?page=tennis-booking' ) ); ?>"><?php _e('Buchungen','club-manager'); ?></a>
    </td>
</tr>
<?php endforeach; ?></tbody></table>
<?php endif; ?>
</div>
