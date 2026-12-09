<!DOCTYPE html>
<html lang="<?php echo esc_attr( str_replace( '_', '-', get_locale() ) ); ?>">
<head><meta charset="UTF-8"><title><?php esc_html_e( 'Neue Buchung', 'club-manager' ); ?></title></head>
<body style="margin:0;padding:0;background:#F8F6F2;font-family:system-ui,sans-serif;">
<div style="max-width:560px;margin:40px auto;background:#fff;border-radius:12px;overflow:hidden;box-shadow:0 4px 20px rgba(0,0,0,.1);">
    <div style="background:#1A1A1A;padding:24px;text-align:center;">
        <h1 style="color:#fff;margin:0;font-size:1.2rem;">🎾 <?php esc_html_e( 'Neue Buchung eingegangen', 'club-manager' ); ?></h1>
    </div>
    <div style="padding:28px;">
        <table style="width:100%;border-collapse:collapse;font-size:14px;">
            <tr style="border-bottom:1px solid #DDD8CF;"><td style="padding:8px 0;color:#6B7280;width:130px;"><?php esc_html_e( 'Buchungs-Nr.', 'club-manager' ); ?></td><td>#<?php echo $booking->id; ?></td></tr>
            <tr style="border-bottom:1px solid #DDD8CF;"><td style="padding:8px 0;color:#6B7280;"><?php esc_html_e( 'Platz', 'club-manager' ); ?></td><td><?php echo esc_html($booking->court_name); ?></td></tr>
            <tr style="border-bottom:1px solid #DDD8CF;"><td style="padding:8px 0;color:#6B7280;"><?php esc_html_e( 'Datum', 'club-manager' ); ?></td><td><?php echo date_i18n( _x( 'd.m.Y', 'Datumsformat', 'club-manager' ), strtotime($booking->booking_date)); ?></td></tr>
            <tr style="border-bottom:1px solid #DDD8CF;"><td style="padding:8px 0;color:#6B7280;"><?php esc_html_e( 'Zeit', 'club-manager' ); ?></td><td><?php echo esc_html( TB_Labels::time( $booking->start_time ) . '–' . TB_Labels::time( $booking->end_time ) ); ?></td></tr>
            <tr style="border-bottom:1px solid #DDD8CF;"><td style="padding:8px 0;color:#6B7280;"><?php esc_html_e( 'Name', 'club-manager' ); ?></td><td><?php echo esc_html($booking->guest_name); ?></td></tr>
            <tr style="border-bottom:1px solid #DDD8CF;"><td style="padding:8px 0;color:#6B7280;"><?php esc_html_e( 'E-Mail', 'club-manager' ); ?></td><td><?php echo esc_html($booking->guest_email); ?></td></tr>
            <tr style="border-bottom:1px solid #DDD8CF;"><td style="padding:8px 0;color:#6B7280;"><?php esc_html_e( 'Telefon', 'club-manager' ); ?></td><td><?php echo esc_html($booking->guest_phone ?: '—'); ?></td></tr>
            <tr><td style="padding:8px 0;color:#6B7280;"><?php esc_html_e( 'Betrag', 'club-manager' ); ?></td><td><strong><?php echo number_format_i18n( $booking->total_price, 2 ); ?> €</strong></td></tr>
        </table>
        <p style="margin-top:24px;">
            <a href="<?php echo admin_url('admin.php?page=tennis-booking'); ?>" style="display:inline-block;padding:10px 20px;background:#2D6A3F;color:#fff;border-radius:8px;text-decoration:none;font-size:13px;font-weight:600;"><?php esc_html_e( 'Alle Buchungen ansehen', 'club-manager' ); ?></a>
        </p>
    </div>
</div>
</body>
</html>
