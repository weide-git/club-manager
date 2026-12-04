<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class TB_Email {

    private static function headers() {
        return [
            'Content-Type: text/html; charset=UTF-8',
            'From: ' . get_bloginfo('name') . ' <' . get_option('admin_email') . '>',
        ];
    }

    public static function send_confirmation( $booking ) {
        if ( empty( $booking->guest_email ) ) return;

        $cancel_url = add_query_arg([
            'tb_action' => 'cancel',
            'token'     => $booking->token,
        ], home_url('/') );

        $subject = sprintf(
            __( '[%s] Buchungsbestätigung – %s am %s', 'club-manager' ),
            get_bloginfo('name'),
            $booking->court_name,
            date_i18n( 'd.m.Y', strtotime( $booking->booking_date ) )
        );

        $body = self::template( 'confirmation', [
            'booking'    => $booking,
            'cancel_url' => $cancel_url,
        ] );

        wp_mail( $booking->guest_email, $subject, $body, self::headers() );
    }

    public static function send_cancellation( $booking ) {
        if ( empty( $booking->guest_email ) ) return;

        $subject = sprintf(
            __( '[%s] Buchung storniert – %s am %s', 'club-manager' ),
            get_bloginfo('name'),
            $booking->court_name,
            date_i18n( 'd.m.Y', strtotime( $booking->booking_date ) )
        );

        $body = self::template( 'cancellation', [ 'booking' => $booking ] );
        wp_mail( $booking->guest_email, $subject, $body, self::headers() );
    }

    public static function notify_admin( $booking ) {
        $admin_email = TB_Database::get_setting( 'admin_email', get_option('admin_email') );

        $subject = sprintf(
            __( 'Neue Buchung: %s am %s %s–%s', 'club-manager' ),
            $booking->court_name,
            date_i18n( 'd.m.Y', strtotime( $booking->booking_date ) ),
            $booking->start_time,
            $booking->end_time
        );

        $body = self::template( 'admin_notify', [ 'booking' => $booking ] );
        wp_mail( $admin_email, $subject, $body, self::headers() );
    }

    private static function template( $name, $vars = [] ) {
        extract( $vars );
        ob_start();
        $file = TB_PLUGIN_DIR . "templates/email-{$name}.php";
        if ( file_exists( $file ) ) {
            include $file;
        }
        return ob_get_clean();
    }
}
