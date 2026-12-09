<!DOCTYPE html>
<html lang="<?php echo esc_attr( str_replace( '_', '-', get_locale() ) ); ?>">
<head><meta charset="UTF-8"><title><?php esc_html_e( 'Buchungsbestätigung', 'club-manager' ); ?></title></head>
<body style="margin:0;padding:0;background:#F8F6F2;font-family:system-ui,sans-serif;">
<div style="max-width:560px;margin:40px auto;background:#fff;border-radius:12px;overflow:hidden;box-shadow:0 4px 20px rgba(0,0,0,.1);">
    <div style="background:#2D6A3F;padding:32px;text-align:center;">
        <h1 style="color:#fff;margin:0;font-size:1.4rem;">🎾 <?php esc_html_e( 'Buchung bestätigt!', 'club-manager' ); ?></h1>
    </div>
    <div style="padding:32px;">
        <p style="color:#1A1A1A;font-size:15px;"><?php esc_html_e( 'Hallo', 'club-manager' ); ?> <strong><?php echo esc_html($booking->guest_name); ?></strong>,</p>
        <p style="color:#6B7280;"><?php esc_html_e( 'deine Buchung wurde erfolgreich bestätigt und bezahlt.', 'club-manager' ); ?></p>

        <div style="background:#F8F6F2;border-left:4px solid #C17A3F;padding:16px 20px;border-radius:0 8px 8px 0;margin:20px 0;">
            <table style="width:100%;border-collapse:collapse;font-size:14px;">
                <tr><td style="padding:4px 0;color:#6B7280;width:120px;"><?php esc_html_e( 'Platz', 'club-manager' ); ?></td><td style="font-weight:700;color:#1A1A1A;"><?php echo esc_html($booking->court_name); ?></td></tr>
                <tr><td style="padding:4px 0;color:#6B7280;"><?php esc_html_e( 'Datum', 'club-manager' ); ?></td><td style="font-weight:700;color:#1A1A1A;"><?php echo date_i18n( _x( 'l, d. F Y', 'E-Mail-Datumsformat', 'club-manager' ), strtotime($booking->booking_date)); ?></td></tr>
                <tr><td style="padding:4px 0;color:#6B7280;"><?php esc_html_e( 'Uhrzeit', 'club-manager' ); ?></td><td style="font-weight:700;color:#1A1A1A;"><?php echo esc_html( TB_Labels::time( $booking->start_time ) . ' – ' . TB_Labels::time( $booking->end_time ) ); ?> <?php echo esc_html_x( 'Uhr', 'Uhrzeit-Suffix', 'club-manager' ); ?></td></tr>
                <tr><td style="padding:4px 0;color:#6B7280;"><?php esc_html_e( 'Betrag', 'club-manager' ); ?></td><td style="font-weight:700;color:#C17A3F;"><?php echo number_format_i18n( $booking->total_price, 2 ); ?> €</td></tr>
                <tr><td style="padding:4px 0;color:#6B7280;"><?php esc_html_e( 'Buchungs-Nr.', 'club-manager' ); ?></td><td style="color:#1A1A1A;">#<?php echo $booking->id; ?></td></tr>
            </table>
        </div>

        <p style="color:#6B7280;font-size:13px;"><?php esc_html_e( 'Möchtest du die Buchung stornieren?', 'club-manager' ); ?></p>
        <a href="<?php echo esc_url($cancel_url); ?>" style="display:inline-block;padding:10px 20px;background:#FEE2E2;color:#991B1B;border-radius:8px;text-decoration:none;font-size:13px;font-weight:600;"><?php esc_html_e( 'Buchung stornieren', 'club-manager' ); ?></a>

        <p style="margin-top:32px;color:#6B7280;font-size:13px;"><?php esc_html_e( 'Wir freuen uns auf deinen Besuch!', 'club-manager' ); ?><br><strong><?php echo esc_html(get_bloginfo('name')); ?></strong></p>
    </div>
</div>
</body>
</html>
