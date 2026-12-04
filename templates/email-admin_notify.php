<!DOCTYPE html>
<html lang="de">
<head><meta charset="UTF-8"><title>Neue Buchung</title></head>
<body style="margin:0;padding:0;background:#F8F6F2;font-family:system-ui,sans-serif;">
<div style="max-width:560px;margin:40px auto;background:#fff;border-radius:12px;overflow:hidden;box-shadow:0 4px 20px rgba(0,0,0,.1);">
    <div style="background:#1A1A1A;padding:24px;text-align:center;">
        <h1 style="color:#fff;margin:0;font-size:1.2rem;">🎾 Neue Buchung eingegangen</h1>
    </div>
    <div style="padding:28px;">
        <table style="width:100%;border-collapse:collapse;font-size:14px;">
            <tr style="border-bottom:1px solid #DDD8CF;"><td style="padding:8px 0;color:#6B7280;width:130px;">Buchungs-Nr.</td><td>#<?php echo $booking->id; ?></td></tr>
            <tr style="border-bottom:1px solid #DDD8CF;"><td style="padding:8px 0;color:#6B7280;">Platz</td><td><?php echo esc_html($booking->court_name); ?></td></tr>
            <tr style="border-bottom:1px solid #DDD8CF;"><td style="padding:8px 0;color:#6B7280;">Datum</td><td><?php echo date_i18n('d.m.Y', strtotime($booking->booking_date)); ?></td></tr>
            <tr style="border-bottom:1px solid #DDD8CF;"><td style="padding:8px 0;color:#6B7280;">Zeit</td><td><?php echo esc_html( TB_Labels::time( $booking->start_time ) . '–' . TB_Labels::time( $booking->end_time ) ); ?></td></tr>
            <tr style="border-bottom:1px solid #DDD8CF;"><td style="padding:8px 0;color:#6B7280;">Name</td><td><?php echo esc_html($booking->guest_name); ?></td></tr>
            <tr style="border-bottom:1px solid #DDD8CF;"><td style="padding:8px 0;color:#6B7280;">E-Mail</td><td><?php echo esc_html($booking->guest_email); ?></td></tr>
            <tr style="border-bottom:1px solid #DDD8CF;"><td style="padding:8px 0;color:#6B7280;">Telefon</td><td><?php echo esc_html($booking->guest_phone ?: '—'); ?></td></tr>
            <tr><td style="padding:8px 0;color:#6B7280;">Betrag</td><td><strong><?php echo number_format($booking->total_price, 2, ',', '.'); ?> €</strong></td></tr>
        </table>
        <p style="margin-top:24px;">
            <a href="<?php echo admin_url('admin.php?page=tennis-booking'); ?>" style="display:inline-block;padding:10px 20px;background:#2D6A3F;color:#fff;border-radius:8px;text-decoration:none;font-size:13px;font-weight:600;">Alle Buchungen ansehen</a>
        </p>
    </div>
</div>
</body>
</html>
