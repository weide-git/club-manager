<!DOCTYPE html>
<html lang="de">
<head><meta charset="UTF-8"><title>Buchung storniert</title></head>
<body style="margin:0;padding:0;background:#F8F6F2;font-family:system-ui,sans-serif;">
<div style="max-width:560px;margin:40px auto;background:#fff;border-radius:12px;overflow:hidden;box-shadow:0 4px 20px rgba(0,0,0,.1);">
    <div style="background:#991B1B;padding:32px;text-align:center;">
        <h1 style="color:#fff;margin:0;font-size:1.4rem;">Buchung storniert</h1>
    </div>
    <div style="padding:32px;">
        <p>Hallo <strong><?php echo esc_html($booking->guest_name); ?></strong>,</p>
        <p style="color:#6B7280;">deine folgende Buchung wurde storniert:</p>
        <div style="background:#FEE2E2;padding:16px 20px;border-radius:8px;margin:20px 0;">
            <strong><?php echo esc_html($booking->court_name); ?></strong><br>
            <?php echo date_i18n('d.m.Y', strtotime($booking->booking_date)); ?>,
            <?php echo esc_html( TB_Labels::time( $booking->start_time ) . '–' . TB_Labels::time( $booking->end_time ) ); ?> Uhr
        </div>
        <p style="color:#6B7280;font-size:13px;">Bei Fragen wende dich an uns.<br><strong><?php echo esc_html(get_bloginfo('name')); ?></strong></p>
    </div>
</div>
</body>
</html>
