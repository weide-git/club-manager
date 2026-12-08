<!DOCTYPE html>
<html lang="<?php echo esc_attr( str_replace( '_', '-', get_locale() ) ); ?>">
<head><meta charset="UTF-8"><title><?php esc_html_e( 'Buchung storniert', 'club-manager' ); ?></title></head>
<body style="margin:0;padding:0;background:#F8F6F2;font-family:system-ui,sans-serif;">
<div style="max-width:560px;margin:40px auto;background:#fff;border-radius:12px;overflow:hidden;box-shadow:0 4px 20px rgba(0,0,0,.1);">
    <div style="background:#991B1B;padding:32px;text-align:center;">
        <h1 style="color:#fff;margin:0;font-size:1.4rem;"><?php esc_html_e( 'Buchung storniert', 'club-manager' ); ?></h1>
    </div>
    <div style="padding:32px;">
        <p><?php esc_html_e( 'Hallo', 'club-manager' ); ?> <strong><?php echo esc_html($booking->guest_name); ?></strong>,</p>
        <p style="color:#6B7280;"><?php esc_html_e( 'deine folgende Buchung wurde storniert:', 'club-manager' ); ?></p>
        <div style="background:#FEE2E2;padding:16px 20px;border-radius:8px;margin:20px 0;">
            <strong><?php echo esc_html($booking->court_name); ?></strong><br>
            <?php echo date_i18n( _x( 'd.m.Y', 'Datumsformat', 'club-manager' ), strtotime($booking->booking_date)); ?>,
            <?php echo esc_html( TB_Labels::time( $booking->start_time ) . '–' . TB_Labels::time( $booking->end_time ) ); ?> <?php echo esc_html_x( 'Uhr', 'Uhrzeit-Suffix', 'club-manager' ); ?>
        </div>
        <p style="color:#6B7280;font-size:13px;"><?php esc_html_e( 'Bei Fragen wende dich an uns.', 'club-manager' ); ?><br><strong><?php echo esc_html(get_bloginfo('name')); ?></strong></p>
    </div>
</div>
</body>
</html>
