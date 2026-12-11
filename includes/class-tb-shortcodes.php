<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class TB_Shortcodes {

    private static $calendar_configs = [];

    public function __construct() {
        add_shortcode( 'tennis_booking',    [ $this, 'booking_calendar' ] );
        add_shortcode( 'club_booking', [ $this, 'booking_calendar' ] );
        add_shortcode( 'clubhouse_booking', [ $this, 'clubhouse_calendar' ] );
        add_shortcode( 'my_bookings',       [ $this, 'my_bookings' ] );
        add_shortcode( 'tennis_kalender',   [ $this, 'public_calendar' ] );
        add_shortcode( 'club_calendar', [ $this, 'public_calendar' ] );

        add_action( 'wp_enqueue_scripts', [ $this, 'enqueue' ] );
        add_action( 'wp_enqueue_scripts', [ $this, 'maybe_enqueue_public_calendar' ] );
        add_action( 'wp_footer', [ $this, 'localize_public_calendar' ], 5 );
        add_action( 'template_redirect',  [ $this, 'handle_url_actions' ] );
    }

    /**
     * Lädt FullCalendar (CDN) + unser eigenes calendar-public.js als richtig
     * registrierte Skripte, statt sie als rohes Inline-<script> im Shortcode-
     * Output einzubetten. Grund: Minify-/Combine-Plugins (z.B. WP-Optimize)
     * verarbeiten registrierte Skripte zuverlässig, klatschen rohe Inline-
     * Skripte im Seiteninhalt aber teils naiv aneinander, was bei moderner
     * JS-Syntax (Template-Strings, const/let) zu "Invalid or unexpected
     * token"-Fehlern in der kombinierten Datei führen kann.
     * Nur geladen, wenn der Shortcode tatsächlich auf der Seite vorkommt.
     */
    public function maybe_enqueue_public_calendar() {
        if ( is_admin() ) return;
        global $post;
        if ( ! $post || ! ( has_shortcode( $post->post_content, 'tennis_kalender' ) || has_shortcode( $post->post_content, 'club_calendar' ) ) ) return;

        wp_enqueue_script( 'tb-fullcalendar-core', TB_PLUGIN_URL . 'assets/vendor/fullcalendar/index.global.min.js', [], TB_VERSION, true );
        wp_enqueue_script( 'tb-fullcalendar-locale-de', TB_PLUGIN_URL . 'assets/vendor/fullcalendar/locale-de.global.min.js', ['tb-fullcalendar-core'], TB_VERSION, true );
        wp_enqueue_script( 'tb-calendar-public', TB_PLUGIN_URL . 'public/js/calendar-public.js', ['tb-fullcalendar-core','tb-fullcalendar-locale-de'], TB_VERSION, true );
    }

    /**
     * Läuft im wp_footer (vor der eigentlichen Skript-Ausgabe), damit auch
     * mehrere [club_calendar]-Vorkommen auf derselben Seite (selten, aber
     * möglich) ihre jeweilige Konfiguration bekommen – der Shortcode selbst
     * trägt seine Config über register_calendar_instance() erst während der
     * Content-Ausgabe ein, danach erst kann lokalisiert werden.
     */
    public function localize_public_calendar() {
        if ( empty( self::$calendar_configs ) ) return;
        wp_localize_script( 'tb-calendar-public', 'TB_CAL', [
            'ajax_url'  => admin_url('admin-ajax.php'),
            'nonce'     => wp_create_nonce('tb_nonce'),
            'instances' => self::$calendar_configs,
            'locale'    => str_replace( '_', '-', get_locale() ),
            'fc_locale' => ( strpos( get_locale(), 'de' ) === 0 ) ? 'de' : 'en',
            'i18n'      => [
                'today'      => __( 'Heute', 'club-manager' ),
                'month'      => __( 'Monat', 'club-manager' ),
                'week'       => __( 'Woche', 'club-manager' ),
                'day'        => __( 'Tag', 'club-manager' ),
                'list'       => __( 'Liste', 'club-manager' ),
                'load_error' => __( 'Termine konnten nicht geladen werden.', 'club-manager' ),
                'more_info'  => __( 'Mehr Infos', 'club-manager' ),
                'time_range' => __( '%1$s – %2$s Uhr', 'club-manager' ),
            ],
        ] );
    }

    public static function register_calendar_instance( $cal_id, $config ) {
        self::$calendar_configs[ $cal_id ] = $config;
    }

    public function enqueue() {
        wp_enqueue_style(
            'tb-frontend',
            TB_PLUGIN_URL . 'public/css/frontend.css',
            [], TB_VERSION
        );
        // Erscheinungsbild (Einstellungen → Technik → Erscheinungsbild): Akzent-/Rahmenfarbe, Rundung
        $hex = function ( $k ) { $v = (string) TB_Database::get_setting( $k, '' ); return preg_match( '/^#[0-9a-fA-F]{6}$/', $v ) ? strtolower( $v ) : ''; };
        $acc = $hex( 'form_accent' ); $bor = $hex( 'form_border' ); $rad = TB_Database::get_setting( 'form_radius', '' );
        $css = '';
        if ( $acc ) {
            $r = hexdec( substr( $acc, 1, 2 ) ); $g = hexdec( substr( $acc, 3, 2 ) ); $b = hexdec( substr( $acc, 5, 2 ) );
            $dark = sprintf( '#%02x%02x%02x', (int) ( $r * .75 ), (int) ( $g * .75 ), (int) ( $b * .75 ) );
            $css .= ':root{--tb-green:' . $acc . ';--tb-green-dark:' . $dark . ';}body .tb-field input:focus,body .tb-field textarea:focus{box-shadow:0 0 0 3px rgba(' . $r . ',' . $g . ',' . $b . ',.15)}';
        }
        if ( $bor ) $css .= ':root{--tb-border:' . $bor . ';}';
        if ( $rad !== '' && is_numeric( $rad ) ) { $rad = max( 0, min( 30, (int) $rad ) ); $css .= '.tb-btn,.tb-field input,.tb-field select,.tb-field textarea,.tb-family-section{border-radius:' . $rad . 'px}'; }
        if ( $css ) wp_add_inline_style( 'tb-frontend', $css );
        // Captcha-Skript: nicht global, sondern erst in TB_Captcha::render() (nur Seiten mit Captcha-Feld)
        wp_enqueue_script(
            'tb-frontend',
            TB_PLUGIN_URL . 'public/js/frontend.js',
            ['jquery'], TB_VERSION, true
        );
        wp_localize_script( 'tb-frontend', 'TB', [
            'ajax_url'       => admin_url('admin-ajax.php'),
            'nonce'          => wp_create_nonce('tb_nonce'),
            'currency'       => TB_Database::get_setting('currency', 'EUR'),
            'require_payment'=> (bool) TB_Database::get_setting('require_payment', 1),
            'details_login'  => (bool) TB_Database::get_setting('details_require_login', 1),
            'is_logged_in'   => is_user_logged_in(),
            'waitlist'       => TB_Waitlist::enabled(),   // Warteliste auf belegten Slots (Standard aus)
            'waitlist_user'  => is_user_logged_in() ? [ 'name' => wp_get_current_user()->display_name, 'email' => wp_get_current_user()->user_email ] : null,
            'login_url'      => wp_login_url( get_permalink() ),
            'allow_switch'   => (bool) TB_Database::get_setting('allow_view_switch', 1),
            'default_view'   => TB_Database::get_setting('default_view', 'day'),
            'locale'         => str_replace( '_', '-', get_locale() ),
            'captcha_field'  => TB_Captcha::response_field_name(),
            'captcha_global' => TB_Captcha::js_global(),
            'i18n'           => [
                'available'      => __('Frei', 'club-manager'),
                'booked'         => __('Belegt', 'club-manager'),
                'loading'        => __('Lädt…', 'club-manager'),
                'book_now'       => __('Jetzt buchen', 'club-manager'),
                'confirm'        => __('Buchung bestätigen', 'club-manager'),
                'pay_now'        => __('Weiter zur Zahlung', 'club-manager'),
                'cancel'         => __('Abbrechen', 'club-manager'),
                'error'          => __('Ein Fehler ist aufgetreten.', 'club-manager'),
                'login_required' => __('Bitte melde dich an, um Details zu sehen.', 'club-manager'),
                'login_btn'      => __('Anmelden', 'club-manager'),
                'view_week'      => __('Woche', 'club-manager'),
                'view_day'       => __('Tag', 'club-manager'),
                'view_mobile'    => __('Platzwahl', 'club-manager'),
                'no_slots' => __( 'Keine Zeitslots für diesen Tag.', 'club-manager' ),
                'booked_wl' => __( 'Belegt · Warteliste', 'club-manager' ),
                'court' => __( 'Platz', 'club-manager' ),
                'time_range' => __( '%1$s – %2$s Uhr', 'club-manager' ),
                'time_range_short' => __( '%1$s–%2$s Uhr', 'club-manager' ),
                'retry' => __( 'Erneut versuchen', 'club-manager' ),
                'wl_title' => __( 'Auf die Warteliste', 'club-manager' ),
                'wl_name' => __( 'Name', 'club-manager' ),
                'wl_close' => __( 'Schließen', 'club-manager' ),
                'wl_hint' => __( 'Auf die Warteliste setzen', 'club-manager' ),
                'wl_need_name' => __( 'Bitte gib deinen Namen ein.', 'club-manager' ),
                'wl_need_email' => __( 'Bitte gib eine gültige E-Mail-Adresse ein.', 'club-manager' ),
                'conn_error' => __( 'Verbindungsfehler. Bitte erneut versuchen.', 'club-manager' ),
                'conn_error2' => __( 'Verbindungsfehler. Bitte versuche es erneut.', 'club-manager' ),
                'please_wait' => __( 'Bitte warten…', 'club-manager' ),
                'booking_confirmed' => __( 'Buchung bestätigt!', 'club-manager' ),
                'pay_how' => __( 'Wie möchtest du bezahlen?', 'club-manager' ),
                'pay_failed' => __( 'Die Zahlung konnte nicht gestartet werden.', 'club-manager' ),
                'book_aria' => __( '%1$s %2$s–%3$s buchen', 'club-manager' ),
                'held_for_you' => __( 'Dein Platz ist %d Minuten für dich vorgemerkt.', 'club-manager' ),
            ],
        ] );
    }

    public function booking_calendar( $atts ) {
        $atts = shortcode_atts( [ 'type' => 'court' ], $atts );
        return $this->render_calendar( $atts['type'] );
    }

    public function clubhouse_calendar( $atts ) {
        return $this->render_calendar( 'clubhouse' );
    }

    public function public_calendar( $atts ) {
        $atts = shortcode_atts([
            'view'   => 'dayGridMonth',
            'court'  => '',
            'height' => '650',
        ], $atts );

        $cal_id = 'tb-fullcal-' . uniqid();
        self::register_calendar_instance( $cal_id, [
            'view'       => $atts['view'],
            'court'      => $atts['court'],
            'height'     => absint( $atts['height'] ),
            'open_time'  => TB_Database::get_setting('open_time','07:00'),
            'close_time' => TB_Database::get_setting('close_time','22:00'),
        ] );

        ob_start();
        include TB_PLUGIN_DIR . 'templates/calendar-public.php';
        return ob_get_clean();
    }

    private function render_calendar( $type = 'court' ) {
        $require_login   = (bool) TB_Database::get_setting( 'require_login', 0 );
        $details_login   = (bool) TB_Database::get_setting( 'details_require_login', 1 );
        $is_logged_in    = is_user_logged_in();
        $default_view    = TB_Database::get_setting( 'default_view', 'day' );
        $allow_switch    = (bool) TB_Database::get_setting( 'allow_view_switch', 1 );

        if ( $require_login && ! $is_logged_in ) {
            return '<div class="tb-notice tb-notice--info">' .
                sprintf( __( 'Bitte <a href="%s">melde dich an</a>, um einen Platz zu buchen.', 'club-manager' ), wp_login_url( get_permalink() ) ) .
                '</div>';
        }

        $courts     = TB_Courts::get_all( $type );
        $week_str   = isset($_GET['tb_week']) ? sanitize_text_field($_GET['tb_week']) : date('Y-m-d', strtotime('monday this week'));
        $week_start = date('Y-m-d', strtotime('monday this week', strtotime($week_str)));
        $week_end   = date('Y-m-d', strtotime('+6 days', strtotime($week_start)));
        $prev_week  = date('Y-m-d', strtotime('-7 days', strtotime($week_start)));
        $next_week  = date('Y-m-d', strtotime('+7 days', strtotime($week_start)));
        $max_days   = (int) TB_Database::get_setting('max_advance_days', 14);
        $max_date   = date('Y-m-d', strtotime("+{$max_days} days"));
        $today      = date('Y-m-d');

        ob_start();
        include TB_PLUGIN_DIR . 'templates/calendar.php';
        return ob_get_clean();
    }

    public function my_bookings( $atts ) {
        if ( ! is_user_logged_in() ) {
            return '<div class="tb-notice tb-notice--info">' .
                __( 'Bitte melde dich an, um deine Buchungen zu sehen.', 'club-manager' ) .
                '</div>';
        }

        global $wpdb;
        $user_id  = get_current_user_id();
        $bookings = $wpdb->get_results( $wpdb->prepare(
            "SELECT b.*, c.name as court_name FROM {$wpdb->prefix}tb_bookings b
             LEFT JOIN {$wpdb->prefix}tb_courts c ON c.id = b.court_id
             WHERE b.user_id = %d AND b.booking_date >= CURDATE()
             ORDER BY b.booking_date ASC, b.start_time ASC",
            $user_id
        ) );

        ob_start();
        include TB_PLUGIN_DIR . 'templates/my-bookings.php';
        return ob_get_clean();
    }

    public function handle_url_actions() {
        $action = $_GET['tb_action'] ?? null;
        if ( ! $action ) return;
        if ( ! TB_Modules::enabled( 'booking' ) ) return;   // Storno-/Buchungslinks nur mit Platzbuchung

        // Rückkehr von der Bezahlseite (pay_return, payment_success, …) wird in TB_Payments::route() verarbeitet – und dort
        // erst nach Abfrage beim Zahlungsanbieter bestätigt. Früher genügte hier der Link mit dem Buchungs-Token.

        if ( $action === 'cancel' ) {
            $token   = sanitize_text_field( $_GET['token'] ?? '' );
            $booking = TB_Booking::get_by_token( $token );
            if ( $booking && $booking->status === 'confirmed' ) {
                TB_Booking::cancel( $booking->id, $token );
            }
        }
    }
}
