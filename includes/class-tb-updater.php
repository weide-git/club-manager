<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Update-Prüfung über GitHub-Releases (optional, standardmäßig AUS).
 *
 * Wenn aktiviert, fragt WordPress (höchstens alle 12 Stunden) die öffentliche GitHub-API nach der neuesten
 * Release des eingestellten Repositories (Standard: weide-git/club-manager) und zeigt ein Update unter
 * „Plugins“ an. Installiert wird nur auf Klick eines Administrators. Es werden keine Daten des Vereins übertragen
 * (generischer User-Agent, keine Seitenadresse).
 *
 * Release-Anhang: Ist an der Release eine Datei „club-manager.zip“ angehängt, wird diese verwendet,
 * sonst das automatische Quellcode-Archiv von GitHub (Ordnername wird beim Einspielen korrigiert).
 */
class TB_Updater {
    const DEFAULT_REPO = 'weide-git/club-manager';
    const CACHE        = 'tb_gh_release';

    public static function init() {
        if ( ! self::enabled() ) return;
        add_filter( 'pre_set_site_transient_update_plugins', [ __CLASS__, 'inject' ] );
        add_filter( 'plugins_api',                           [ __CLASS__, 'info' ], 10, 3 );
        add_filter( 'upgrader_source_selection',             [ __CLASS__, 'fix_folder' ], 10, 4 );
        add_action( 'upgrader_process_complete',             [ __CLASS__, 'clear_cache' ], 10, 0 );
    }

    public static function enabled() { return (bool) TB_Database::get_setting( 'update_check_enabled', 0 ); }

    public static function valid_repo( $r ) { return (bool) preg_match( '#^[A-Za-z0-9_.-]{1,60}/[A-Za-z0-9_.-]{1,100}$#', (string) $r ); }

    public static function repo() {
        $r = trim( (string) TB_Database::get_setting( 'update_repo', '' ) );
        return self::valid_repo( $r ) ? $r : self::DEFAULT_REPO;
    }

    public static function clear_cache() { delete_site_transient( self::CACHE ); }

    /** Neueste Release (gecacht): [ version, zip, url, notes ] oder null. */
    public static function latest( $force = false ) {
        $c = get_site_transient( self::CACHE );
        if ( ! $force && is_array( $c ) && ( $c['repo'] ?? '' ) === self::repo() ) return $c['data'] ?: null;
        $res = wp_remote_get( 'https://api.github.com/repos/' . self::repo() . '/releases/latest', [
            'timeout' => 10, 'headers' => [ 'Accept' => 'application/vnd.github+json', 'User-Agent' => 'Club-Manager-Updater' ],
        ] );
        $data = null;
        if ( ! is_wp_error( $res ) && (int) wp_remote_retrieve_response_code( $res ) === 200 ) {
            $j = json_decode( wp_remote_retrieve_body( $res ), true );
            if ( is_array( $j ) && ! empty( $j['tag_name'] ) && empty( $j['draft'] ) && empty( $j['prerelease'] ) ) {
                $zip = '';
                foreach ( (array) ( $j['assets'] ?? [] ) as $a ) if ( ( $a['name'] ?? '' ) === 'club-manager.zip' ) { $zip = (string) $a['browser_download_url']; break; }
                if ( ! $zip ) $zip = (string) ( $j['zipball_url'] ?? '' );
                // Nur Downloads von GitHub zulassen
                if ( $zip && preg_match( '#^https://(api\.github\.com|github\.com|codeload\.github\.com)/#', $zip ) ) {
                    $data = [ 'version' => ltrim( (string) $j['tag_name'], 'vV' ), 'zip' => $zip, 'url' => (string) ( $j['html_url'] ?? '' ), 'notes' => (string) ( $j['body'] ?? '' ) ];
                }
            }
        }
        set_site_transient( self::CACHE, [ 'repo' => self::repo(), 'data' => $data ?: [] ], $data ? 12 * HOUR_IN_SECONDS : HOUR_IN_SECONDS );
        return $data;
    }

    public static function inject( $transient ) {
        if ( ! is_object( $transient ) ) return $transient;
        // „Erneut prüfen“ (Dashboard → Aktualisierungen) umgeht den 12-Stunden-Zwischenspeicher
        $rel = self::latest( ! empty( $_GET['force-check'] ) && is_admin() && current_user_can( 'update_plugins' ) );
        $basename = plugin_basename( TB_PLUGIN_FILE );
        if ( ! $rel || ! version_compare( $rel['version'], TB_VERSION, '>' ) ) {
            // „Aktuell“ melden: nur dann bietet WordPress den Schalter „Automatische Updates“ an
            $transient->no_update[ $basename ] = (object) [ 'slug' => 'club-manager', 'plugin' => $basename, 'new_version' => TB_VERSION, 'url' => 'https://github.com/' . self::repo(), 'package' => '' ];
            return $transient;
        }
        $transient->response[ $basename ] = (object) [
            'slug' => 'club-manager', 'plugin' => $basename, 'new_version' => $rel['version'],
            'url' => $rel['url'], 'package' => $rel['zip'], 'tested' => '', 'requires_php' => '8.0',
        ];
        return $transient;
    }

    public static function info( $res, $action, $args ) {
        if ( $action !== 'plugin_information' || ( $args->slug ?? '' ) !== 'club-manager' ) return $res;
        $rel = self::latest(); if ( ! $rel ) return $res;
        return (object) [
            'name' => 'Club Manager', 'slug' => 'club-manager', 'version' => $rel['version'], 'author' => 'weide-git',
            'homepage' => 'https://github.com/' . self::repo(), 'download_link' => $rel['zip'],
            'sections' => [ 'changelog' => nl2br( esc_html( $rel['notes'] ) ) ],
        ];
    }

    /** GitHub-Quellcode-Archive heißen „besitzer-repo-hash“: auf „club-manager“ umbenennen, sonst entstünde ein zweites Plugin. */
    public static function fix_folder( $source, $remote, $upgrader, $hook_extra ) {
        if ( empty( $hook_extra['plugin'] ) || $hook_extra['plugin'] !== plugin_basename( TB_PLUGIN_FILE ) ) return $source;
        global $wp_filesystem;
        $want = trailingslashit( dirname( untrailingslashit( $source ) ) ) . 'club-manager/';
        if ( untrailingslashit( $source ) === untrailingslashit( $want ) ) return $source;
        if ( ! file_exists( $source . 'club-manager.php' ) ) {   // Plugin liegt evtl. in einem Unterordner des Archivs
            $sub = glob( $source . '*/club-manager.php' ); if ( $sub ) $source = trailingslashit( dirname( $sub[0] ) );
        }
        if ( $wp_filesystem && $wp_filesystem->move( $source, $want, true ) ) return $want;
        return new WP_Error( 'tb_update_rename', 'Der Ordner des Updates konnte nicht umbenannt werden.' );
    }
}
