<?php
/**
 * TB_PWA – Progressive Web App Integration
 *
 * - Registriert Service Worker und Web App Manifest
 * - Generiert App-Icons via GD (kein externes Tool nötig)
 * - Liefert App-Shell wenn ?tb_app=1 in der URL
 * - Verwaltet Push-Notification-Subscriptions
 */
if ( ! defined( 'ABSPATH' ) ) exit;

class TB_PWA {

    const SW_SCOPE = '/';

    public function __construct() {
        add_action( 'wp_head',              [ $this, 'inject_head_tags' ] );
        add_action( 'wp_enqueue_scripts',   [ $this, 'enqueue' ] );
        add_action( 'template_redirect',    [ $this, 'maybe_serve_app_shell' ] );
        add_action( 'init',                 [ $this, 'register_sw_route' ] );
        add_filter( 'query_vars',           [ $this, 'query_vars' ] );

        // AJAX: Push-Subscription speichern
        add_action( 'wp_ajax_tb_save_push_sub',        [ $this, 'ajax_save_push_sub' ] );
        add_action( 'wp_ajax_nopriv_tb_save_push_sub', [ $this, 'ajax_save_push_sub' ] );

        // Icons beim Aktivieren generieren
        add_action( 'tb_generate_pwa_icons', [ __CLASS__, 'generate_icons' ] );
        if ( ! get_option('tb_pwa_icons_generated') ) {
            self::generate_icons();
        }
    }

    // ── Head Tags ─────────────────────────────────────────────

    public function inject_head_tags() {
        $manifest_url = TB_PLUGIN_URL . 'pwa/manifest.json';
        $club_name    = esc_attr( TB_Database::get_setting('club_name', get_bloginfo('name')) );
        $theme_color  = '#2D6A3F';
        $icon_url     = TB_PLUGIN_URL . 'pwa/icons/icon-192.png';
        $icon_180     = TB_PLUGIN_URL . 'pwa/icons/icon-180.png';
        ?>
        <!-- PWA -->
        <link rel="manifest" href="<?php echo esc_url($manifest_url); ?>">
        <meta name="theme-color" content="<?php echo $theme_color; ?>">
        <meta name="mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
        <meta name="apple-mobile-web-app-title" content="<?php echo $club_name; ?>">
        <link rel="apple-touch-icon" href="<?php echo esc_url($icon_180); ?>">
        <link rel="apple-touch-icon" sizes="192x192" href="<?php echo esc_url($icon_url); ?>">
        <!-- iOS Splash: einfache Farbe als Fallback -->
        <meta name="apple-mobile-web-app-status-bar-style" content="default">
        <?php
    }

    // ── Scripts ───────────────────────────────────────────────

    public function enqueue() {
        wp_enqueue_script(
            'tb-pwa',
            TB_PLUGIN_URL . 'pwa/pwa-init.js',
            ['tb-frontend'],
            TB_VERSION,
            true
        );
        wp_localize_script( 'tb-pwa', 'TB_PWA', [
            'sw_url'    => TB_PLUGIN_URL . 'pwa/service-worker.js',
            'sw_scope'  => self::SW_SCOPE,
            'ajax_url'  => admin_url('admin-ajax.php'),
            'nonce'     => wp_create_nonce('tb_nonce'),
            'vapid_key' => TB_Database::get_setting('pwa_vapid_public', ''),
            'is_app'    => isset($_GET['tb_app']) ? '1' : '0',
            'user_id'   => get_current_user_id(),
            'i18n'      => [
                'install_prompt' => __('App installieren', 'club-manager'),
                'install_desc'   => __('Club Manager als App auf deinem Gerät speichern – schnell und immer verfügbar.', 'club-manager'),
                'install_btn'    => __('Installieren', 'club-manager'),
                'install_later'  => __('Später', 'club-manager'),
                'offline_hint'   => __('Du bist offline – einige Funktionen sind eingeschränkt.', 'club-manager'),
            ],
        ] );
    }

    // ── App-Shell ─────────────────────────────────────────────

    public function maybe_serve_app_shell() {
        if ( ! isset($_GET['tb_app']) ) return;
        if ( ! TB_Modules::enabled( 'booking' ) ) return;
        // App-Shell ausliefern (eigenes Layout, kein WordPress-Theme)
        include TB_PLUGIN_DIR . 'pwa/app-shell.php';
        exit;
    }

    public function register_sw_route() {
        add_rewrite_rule( '^tb-sw\.js$', 'index.php?tb_sw=1', 'top' );
    }

    public function query_vars( $vars ) {
        $vars[] = 'tb_sw';
        $vars[] = 'tb_app';
        return $vars;
    }

    // ── Push Subscriptions ────────────────────────────────────

    public function ajax_save_push_sub() {
        check_ajax_referer('tb_nonce', 'nonce');
        $sub_raw = $_POST['subscription'] ?? '';
        $user_id = get_current_user_id();
        if ( ! $sub_raw ) wp_send_json_error(['message' => 'Subscription fehlt.']);
        // JSON validieren
        $sub_data = json_decode($sub_raw, true);
        if ( json_last_error() !== JSON_ERROR_NONE || empty($sub_data['endpoint']) ) {
            wp_send_json_error(['message' => 'Ungültige Subscription.']);
        }
        if ( ! filter_var($sub_data['endpoint'], FILTER_VALIDATE_URL) ) {
            wp_send_json_error(['message' => 'Ungültige Endpoint-URL.']);
        }
        // Sicher re-kodieren statt raw-Input speichern
        $sub_clean = wp_json_encode($sub_data);
        update_user_meta( $user_id ?: 0, 'tb_push_subscription', $sub_clean );
        wp_send_json_success();
    }

    /**
     * Push-Notification an einen User senden.
     * Benötigt VAPID-Keys (einmalig generieren).
     */
    public static function send_push( $user_id, $title, $body, $url = '' ) {
        $sub_json = get_user_meta($user_id, 'tb_push_subscription', true);
        if ( ! $sub_json ) return false;

        $sub      = json_decode($sub_json, true);
        $endpoint = $sub['endpoint'] ?? '';
        if ( ! $endpoint ) return false;

        $payload  = json_encode([
            'title' => $title,
            'body'  => $body,
            'url'   => $url ?: home_url('/?tb_app=1'),
            'icon'  => TB_PLUGIN_URL . 'pwa/icons/icon-192.png',
            'badge' => TB_PLUGIN_URL . 'pwa/icons/icon-72.png',
        ]);

        // Web Push ohne externe Library via wp_remote_post
        // Für VAPID-Auth wird die web-push PHP Library empfohlen
        // Hier: einfaches Fallback ohne Auth (für lokale Tests)
        wp_remote_post( $endpoint, [
            'headers' => [
                'Content-Type'     => 'application/json',
                'Content-Encoding' => 'aes128gcm',
                'TTL'              => '86400',
            ],
            'body'    => $payload,
            'timeout' => 10,
        ]);
        return true;
    }

    // ── Icon-Generierung via GD ───────────────────────────────

    public static function generate_icons() {
        if ( ! function_exists('imagecreatetruecolor') ) return; // GD nicht verfügbar

        $icon_dir = TB_PLUGIN_DIR . 'pwa/icons/';
        if ( ! is_dir($icon_dir) ) wp_mkdir_p($icon_dir);

        $sizes = [72, 96, 128, 180, 192, 512];

        foreach ( $sizes as $size ) {
            $file = $icon_dir . "icon-{$size}.png";
            if ( file_exists($file) ) continue;

            $img = imagecreatetruecolor($size, $size);
            if ( ! $img ) continue;

            // Grüner Hintergrund
            $bg   = imagecolorallocate($img, 45, 106, 63);   // #2D6A3F
            $clay = imagecolorallocate($img, 193, 122, 63);  // #C17A3F
            $white= imagecolorallocate($img, 255, 255, 255);

            // Runde Ecken simulieren (gefülltes Rechteck)
            imagefill($img, 0, 0, $bg);

            // Tennisball-Symbol: einfacher Kreis
            $cx     = (int)($size / 2);
            $cy     = (int)($size / 2);
            $radius = (int)($size * 0.32);

            imagefilledellipse($img, $cx, $cy, $radius * 2, $radius * 2, $white);

            // Tennisball-Kurven
            $line_w = max(1, (int)($size * 0.04));
            imagesetthickness($img, $line_w);
            imagearc($img, $cx - (int)($radius * 0.5), $cy, $radius, $radius * 1.6, 270, 90, $clay);
            imagearc($img, $cx + (int)($radius * 0.5), $cy, $radius, $radius * 1.6, 90, 270, $clay);

            imagepng($img, $file);
            imagedestroy($img);
        }

        update_option('tb_pwa_icons_generated', TB_VERSION);
    }
}
