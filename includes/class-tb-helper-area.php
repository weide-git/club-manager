<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Helfer-Bereich auf der Webseite (Modul „helper_area“, Standard AUS) – Shortcode [club_helper].
 *
 * Eine eigene Seite mit wählbarem Namen für Helfer am Handy: Anmeldung (WordPress-Anmeldung mit Captcha und
 * Zwei-Faktor aus „Anmeldung & Sicherheit“), danach Kacheln mit den freigegebenen Aufgaben. Ansicht „Einfach & groß“
 * oder „Normal“ je Person (Standard einstellbar). Jede Aufgabe ist ein eigenes Modul (z. B. „ha_meters“) und nur mit
 * dem passenden Recht sichtbar. Gespeichert wird ausschließlich über die bestehenden Wege des Backends (gleiche
 * Prüfungen, gleiches Änderungsprotokoll) – der Helfer-Bereich hat keine eigene Speicherlogik.
 */
class TB_Helper_Area {

    public static function init() {
        add_shortcode( 'tennis_helfer', [ __CLASS__, 'shortcode' ] );
        add_shortcode( 'club_helper', [ __CLASS__, 'shortcode' ] );
        add_action( 'template_redirect', [ __CLASS__, 'page_headers' ] );
        add_filter( 'wp_robots', [ __CLASS__, 'robots' ] );
        add_filter( 'show_admin_bar', [ __CLASS__, 'admin_bar' ], 20 );
        add_filter( 'login_form_middle', [ __CLASS__, 'login_captcha' ], 10, 2 );
        add_action( 'admin_post_tb_ha_view', [ __CLASS__, 'h_view' ] );
        add_action( 'admin_post_tb_ha_defect_report', [ __CLASS__, 'h_report' ] );
        add_action( 'admin_post_tb_ha_hours', [ __CLASS__, 'h_hours' ] );
    }

    public static function active()   { return TB_Modules::enabled( 'helper_area' ); }
    public static function page_id()  { return absint( TB_Database::get_setting( 'helper_page_id', 0 ) ); }
    public static function page_url() { $id = self::page_id(); return $id && get_post_status( $id ) === 'publish' ? get_permalink( $id ) : ''; }
    private static function on_page() { return self::page_id() && is_page( self::page_id() ); }

    /** Aufgaben (Frontend-Module) mit Recht. */
    public static function tasks() {
        return [
            'meters'  => [ 'module' => 'ha_meters', 'cap' => 'tb_manage_meters', 'icon' => '📟', 'label' => __( 'Zählerstände', 'club-manager' ), 'hint' => __( 'Strom und Wasser ablesen', 'club-manager' ) ],
            'defects' => [ 'module' => 'ha_defects', 'cap' => 'tb_manage_defects', 'icon' => '🛠', 'label' => __( 'Mängel', 'club-manager' ), 'hint' => __( 'offene Mängel bearbeiten, neue erfassen', 'club-manager' ) ],
            'courts'  => [ 'module' => 'ha_courts', 'cap' => 'tb_view_bookings', 'icon' => '🎾', 'label' => __( 'Platzwart', 'club-manager' ), 'hint' => __( 'Belegung, Plätze sperren', 'club-manager' ) ],
            'inventory' => [ 'module' => 'ha_inventory', 'cap' => 'tb_manage_inventory', 'icon' => '📦', 'label' => __( 'Inventar', 'club-manager' ), 'hint' => __( 'Prüfungen, Ausleihe, Rückgabe', 'club-manager' ) ],
            'hours'   => [ 'module' => 'ha_hours', 'cap' => '', 'icon' => '⏱', 'label' => __( 'Arbeitsstunden', 'club-manager' ), 'hint' => __( 'Stunden melden, auch für mehrere', 'club-manager' ) ],
            'tasks'   => [ 'module' => 'ha_tasks', 'cap' => '', 'icon' => '✅', 'label' => __( 'Aufgaben', 'club-manager' ), 'hint' => __( 'offene Aufgaben ansehen und abhaken', 'club-manager' ) ],
            'report'  => [ 'module' => 'ha_report', 'cap' => '', 'icon' => '⚠️', 'label' => __( 'Mangel melden', 'club-manager' ), 'hint' => __( 'etwas ist kaputt oder fehlt', 'club-manager' ) ],
        ];
    }

    public static function user_tasks() {
        $out = [];
        foreach ( self::tasks() as $k => $t ) if ( TB_Modules::enabled( $t['module'] ) && ( $t['cap'] === '' ? is_user_logged_in() : ( current_user_can( 'administrator' ) || TB_Roles::user_can( $t['cap'] ) ) ) ) $out[ $k ] = $t;
        if ( isset( $out['defects'] ) ) unset( $out['report'] );   // wer Mängel bearbeitet, erfasst sie dort
        return $out;
    }

    /** Schrift und Farben der Webseite (Elementor/Theme) übernehmen? Standard: ja. */
    public static function site_design() { return TB_Database::get_setting( 'helper_site_design', '1' ) === '1'; }
    /** Eigenen Kopf (Logo, Vereinsname, Seitentitel) zeigen? Standard: ja. */
    public static function own_header()  { return TB_Database::get_setting( 'helper_own_header', '1' ) === '1'; }

    public static function view() {
        $v = (string) get_user_meta( get_current_user_id(), 'tb_ha_view', true );
        if ( ! in_array( $v, [ 'simple', 'normal' ], true ) ) $v = TB_Database::get_setting( 'helper_default_view', 'simple' ) === 'normal' ? 'normal' : 'simple';
        return $v;
    }

    // ── Seite: keine Zwischenspeicher, nicht in Suchmaschinen, keine Admin-Leiste ──

    public static function page_headers() {
        if ( ! self::on_page() ) return;
        if ( ! defined( 'DONOTCACHEPAGE' ) ) define( 'DONOTCACHEPAGE', true );
        nocache_headers();
        header( 'X-Robots-Tag: noindex, nofollow', true );
        if ( self::active() && ! is_user_logged_in() && TB_Login_Security::captcha_on() ) add_action( 'wp_enqueue_scripts', [ 'TB_Captcha', 'enqueue' ] );
    }

    public static function robots( $r ) { if ( self::on_page() ) { $r['noindex'] = true; $r['nofollow'] = true; } return $r; }
    public static function admin_bar( $show ) { return self::on_page() ? false : $show; }

    /** Captcha auch im Anmeldeformular der Helfer-Seite (geprüft wird zentral bei der Anmeldung). */
    public static function login_captcha( $html, $args ) {
        return ( ! empty( $args['tb_ha'] ) && TB_Login_Security::captcha_on() ) ? $html . '<div style="margin:10px 0">' . TB_Captcha::render() . '</div>' : $html;
    }

    public static function url( array $args = [] ) { return add_query_arg( $args, self::page_url() ?: get_permalink() ); }

    /** Ansicht umschalten (je Person gespeichert). */
    public static function h_view() {
        check_admin_referer( 'tb_ha_view' );
        if ( ! is_user_logged_in() ) wp_die( 'Bitte anmelden.' );
        update_user_meta( get_current_user_id(), 'tb_ha_view', ( $_POST['view'] ?? '' ) === 'normal' ? 'normal' : 'simple' );
        wp_safe_redirect( wp_validate_redirect( wp_unslash( $_POST['back'] ?? '' ), self::page_url() ?: home_url( '/' ) ) ); exit;
    }

    /** Für die Rückleitung nach dem Speichern: nur auf die Helfer-Seite. */
    public static function return_url( array $args ) {
        $u = self::page_url();
        return $u ? add_query_arg( $args, $u ) : '';
    }

    // ── Ausgabe ───────────────────────────────────────────────────────

    public static function shortcode() {
        if ( ! self::active() ) return '';
        $v = is_user_logged_in() ? self::view() : TB_Database::get_setting( 'helper_default_view', 'simple' );
        $h = self::styles() . '<div class="tbha tbha-' . esc_attr( $v ) . ( self::site_design() ? ' tbha-site' : '' ) . '">' . ( self::own_header() ? self::head() : '' );
        if ( ! is_user_logged_in() ) return $h . self::login_box() . '</div>';
        $tasks = self::user_tasks();
        if ( ! $tasks ) return $h . '<div class="tbha-card"><p>' . esc_html__( 'Für dein Konto sind hier noch keine Aufgaben freigegeben. Bitte beim Vorstand melden.', 'club-manager' ) . '</p></div>' . self::foot() . '</div>';
        $task = sanitize_key( $_GET['tb_ha'] ?? '' );
        if ( ! isset( $tasks[ $task ] ) ) $task = count( $tasks ) === 1 ? array_key_first( $tasks ) : '';
        if ( $task === 'meters' ) $h .= self::meters();
        elseif ( $task === 'defects' ) $h .= self::defects();
        elseif ( $task === 'report' ) $h .= self::report();
        elseif ( $task === 'hours' ) $h .= self::hours();
        elseif ( $task === 'tasks' ) $h .= TB_Tasks::ha_view( count( $tasks ) > 1 ? self::back_link( [], __( 'Übersicht', 'club-manager' ) ) : '', self::flash() );
        elseif ( $task === 'inventory' ) $h .= self::inventory();
        elseif ( $task === 'courts' ) $h .= self::courts();
        else {
            $h .= '<p class="tbha-hello">' . sprintf( esc_html__( 'Hallo %s, was möchtest du erledigen?', 'club-manager' ), esc_html( wp_get_current_user()->first_name ?: wp_get_current_user()->display_name ) ) . '</p><div class="tbha-tiles">';
            foreach ( $tasks as $k => $t ) $h .= '<a class="tbha-tile" href="' . esc_url( self::url( [ 'tb_ha' => $k ] ) ) . '"><span class="i">' . $t['icon'] . '</span><span class="l">' . esc_html( $t['label'] ) . '</span><span class="s">' . esc_html( $t['hint'] ) . '</span></a>';
            $h .= '</div>';
        }
        return $h . self::foot() . '</div>';
    }

    private static function head() {
        $logo = TB_Club::logo_url( 'thumbnail' );
        $h = '<div class="tbha-head">' . ( $logo ? '<img src="' . esc_url( $logo ) . '" alt="">' : '' ) . '<div><div class="tbha-club">' . esc_html( TB_Club::name() ) . '</div><div class="tbha-title">' . esc_html( get_the_title( self::page_id() ) ?: __( 'Helfer', 'club-manager' ) ) . '</div></div></div>';
        return $h;
    }

    private static function foot() {
        $v = self::view(); $other = $v === 'simple' ? 'normal' : 'simple';
        $back = ( is_ssl() ? 'https://' : 'http://' ) . ( $_SERVER['HTTP_HOST'] ?? '' ) . ( $_SERVER['REQUEST_URI'] ?? '' );
        return '<div class="tbha-foot"><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">' . wp_nonce_field( 'tb_ha_view', '_wpnonce', true, false )
            . '<input type="hidden" name="action" value="tb_ha_view"><input type="hidden" name="view" value="' . esc_attr( $other ) . '"><input type="hidden" name="back" value="' . esc_attr( remove_query_arg( [ 'ok', 'err', 'v' ], $back ) ) . '">'
            . '<button class="tbha-link">' . ( $other === 'simple' ? '🔍 ' . esc_html__( 'Einfache, große Ansicht', 'club-manager' ) : esc_html__( 'Normale Ansicht', 'club-manager' ) ) . '</button></form>'
            . '<span>' . esc_html( wp_get_current_user()->display_name ) . ' · <a href="' . esc_url( wp_logout_url( self::page_url() ?: home_url( '/' ) ) ) . '">' . esc_html__( 'Abmelden', 'club-manager' ) . '</a></span></div>';
    }

    private static function login_box() {
        $err = '';
        if ( isset( $_GET['tb2fa'] ) ) $err = $_GET['tb2fa'] === 'toomany' ? __( 'Zu viele falsche Codes – bitte erneut anmelden.', 'club-manager' ) : __( 'Die Anmeldung ist abgelaufen – bitte erneut anmelden.', 'club-manager' );
        return '<div class="tbha-card">' . ( $err ? '<p class="tbha-err">' . esc_html( $err ) . '</p>' : '' ) . '<p>' . esc_html__( 'Bitte mit deinem Benutzernamen (oder deiner E-Mail-Adresse) und Passwort anmelden.', 'club-manager' ) . '</p>'
            . wp_login_form( [ 'echo' => false, 'redirect' => self::page_url() ?: get_permalink(), 'remember' => true, 'value_remember' => true, 'label_username' => __( 'Benutzername oder E-Mail', 'club-manager' ), 'label_log_in' => __( 'Anmelden', 'club-manager' ), 'tb_ha' => 1 ] )
            . '<p class="tbha-small"><a href="' . esc_url( wp_lostpassword_url( self::page_url() ) ) . '">' . esc_html__( 'Passwort vergessen?', 'club-manager' ) . '</a></p></div>';
    }

    // ── Gemeinsames ───────────────────────────────────────────────────

    private static function flash() {
        $h = '';
        if ( ! empty( $_GET['msg'] ) ) $h .= '<div class="tbha-ok">✓<div>' . esc_html( sanitize_text_field( wp_unslash( $_GET['msg'] ) ) ) . '</div></div>';
        if ( ! empty( $_GET['err'] ) ) $h .= '<p class="tbha-err">' . esc_html( sanitize_text_field( wp_unslash( $_GET['err'] ) ) ) . '</p>';
        return $h;
    }

    private static function back_link( $args, $label ) { return '<a class="tbha-back" href="' . esc_url( self::url( $args ) ) . '">← ' . esc_html( $label ) . '</a>'; }

    /** Fotofeld: Kamera oder Galerie, im Browser verkleinert (bis zu $max Fotos). */
    private static function photo_field( $name, $max ) {
        return '<label class="tbha-btn tbha-btn2"><input type="file" name="' . esc_attr( $name ) . '" accept="image/*" ' . ( $max > 1 ? 'multiple ' : '' ) . 'data-tbha-shrink="' . (int) $max . '" hidden>📷 ' . esc_html__( 'Foto aufnehmen oder wählen', 'club-manager' ) . '</label><div class="tbha-thumbs"></div>';
    }

    private static function shrink_script() {
        return '<script>(function(){function shrink(f,cb){var img=new Image(),u=URL.createObjectURL(f);img.onload=function(){var s=Math.min(1,1800/Math.max(img.width,img.height)),c=document.createElement("canvas");c.width=Math.round(img.width*s);c.height=Math.round(img.height*s);c.getContext("2d").drawImage(img,0,0,c.width,c.height);c.toBlob(function(b){URL.revokeObjectURL(u);cb(b||f);},"image/jpeg",0.85);};img.onerror=function(){cb(f);};img.src=u;}'
            . 'document.querySelectorAll("input[data-tbha-shrink]").forEach(function(inp){inp.addEventListener("change",function(){var max=+inp.dataset.tbhaShrink,fs=[].slice.call(inp.files,0,max),out=[],box=inp.closest("label").nextElementSibling;box.innerHTML="";if(!fs.length)return;fs.forEach(function(f,i){shrink(f,function(b){out[i]=new File([b],"foto"+(i+1)+".jpg",{type:"image/jpeg"});var im=document.createElement("img");im.src=URL.createObjectURL(b);box.appendChild(im);if(out.filter(Boolean).length===fs.length){try{var dt=new DataTransfer();out.forEach(function(x){dt.items.add(x);});inp.files=dt.files;}catch(e){}}});});});});})();</script>';
    }

    private static function location_select( $selected = '' ) {
        $h = '<select name="location" class="tbha-sel" required><option value="">— ' . esc_html__( 'bitte wählen', 'club-manager' ) . ' —</option>'; $found = false;
        foreach ( TB_Defects::locations() as $l ) { $s = $selected !== '' && strcasecmp( $selected, $l ) === 0; $found = $found || $s; $h .= '<option' . ( $s ? ' selected' : '' ) . '>' . esc_html( $l ) . '</option>'; }
        if ( $selected !== '' && ! $found ) $h .= '<option selected>' . esc_html( $selected ) . '</option>';
        return $h . '</select>';
    }

    // ── Aufgabe: Mängel (Helfer mit Recht) ────────────────────────────

    private static function defects() {
        $top = count( self::user_tasks() ) > 1 ? self::back_link( [], __( 'Übersicht', 'club-manager' ) ) : '';
        $id = absint( $_GET['d'] ?? 0 );
        if ( ! empty( $_GET['new'] ) ) return self::defect_new();
        if ( $id && ( $d = TB_Defects::get( $id ) ) ) return self::defect_detail( $d );
        $h = $top . self::flash();
        $h .= '<a class="tbha-btn" href="' . esc_url( self::url( [ 'tb_ha' => 'defects', 'new' => 1 ] ) ) . '">＋ ' . esc_html__( 'Neuen Mangel erfassen', 'club-manager' ) . '</a>';
        $rows = TB_Defects::query( [ 'state' => 'open' ], 100 );
        $rank = [ 'urgent' => 0, 'high' => 1, 'normal' => 2, 'low' => 3 ];
        usort( $rows, fn( $a, $b ) => [ $rank[ $a->priority ] ?? 2, $b->created_at ] <=> [ $rank[ $b->priority ] ?? 2, $a->created_at ] );
        $mine = get_current_user_id();
        $h .= '<h2 class="tbha-h">' . sprintf( esc_html__( 'Offene Mängel (%d)', 'club-manager' ), count( $rows ) ) . '</h2>';
        if ( ! $rows ) return $h . '<p>' . esc_html__( 'Zurzeit ist nichts offen. 👍', 'club-manager' ) . '</p>';
        $h .= '<div class="tbha-tiles">';
        foreach ( $rows as $r ) {
            $h .= '<a class="tbha-tile' . ( $r->priority === 'urgent' ? ' urgent' : '' ) . '" href="' . esc_url( self::url( [ 'tb_ha' => 'defects', 'd' => $r->id ] ) ) . '"><span class="i">' . ( $r->priority === 'urgent' ? '🚨' : ( $r->status === 'in_progress' ? '🔧' : ( $r->status === 'waiting' ? '⏳' : '🛠' ) ) ) . '</span>'
                . '<span class="l">' . esc_html( $r->title ) . '</span><span class="s">' . esc_html( trim( $r->location . ' · ' . TB_Defects::STATUSES[ $r->status ] . ' · ' . $r->ref . ( (int) $r->assigned_user_id === $mine ? ' · ' . __( 'dir zugewiesen', 'club-manager' ) : '' ), ' ·' ) ) . '</span></a>';
        }
        return $h . '</div>';
    }

    private static function defect_new() {
        $h = self::back_link( [ 'tb_ha' => 'defects' ], __( 'Offene Mängel', 'club-manager' ) ) . self::flash() . '<h2 class="tbha-h">' . esc_html__( 'Neuen Mangel erfassen', 'club-manager' ) . '</h2>';
        $h .= '<form class="tbha-card" method="post" enctype="multipart/form-data" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">' . wp_nonce_field( 'tb_defect_create', '_wpnonce', true, false )
            . '<input type="hidden" name="action" value="tb_defect_create"><input type="hidden" name="tb_ha" value="1">'
            . self::defect_fields( true ) . '<button class="tbha-btn" type="submit">✓ ' . esc_html__( 'Speichern', 'club-manager' ) . '</button></form>';
        return $h . self::shrink_script();
    }

    /** Felder für Ort, Beschreibung, Gefahr, Fotos (Helfer und Mitglieder gleich). */
    private static function defect_fields( $staff ) {
        return '<div class="tbha-step"><span class="n">1</span>' . esc_html__( 'Wo?', 'club-manager' ) . '</div>' . self::location_select( sanitize_text_field( wp_unslash( $_GET['ort'] ?? '' ) ) )
            . '<div class="tbha-step"><span class="n">2</span>' . esc_html__( 'Was ist kaputt oder fehlt?', 'club-manager' ) . '</div><input class="tbha-text" type="text" name="title" maxlength="150" required placeholder="' . esc_attr__( 'z. B. Netzkurbel klemmt', 'club-manager' ) . '">'
            . '<textarea class="tbha-text" name="description" rows="3" maxlength="2000" placeholder="' . esc_attr__( 'genauer beschrieben (optional)', 'club-manager' ) . '"></textarea>'
            . '<label class="tbha-danger"><input type="checkbox" name="danger" value="1"> ' . esc_html__( 'Es besteht Verletzungsgefahr', 'club-manager' ) . '</label>'
            . '<div class="tbha-step"><span class="n">3</span>' . esc_html__( 'Foto', 'club-manager' ) . ' <span class="tbha-small">(' . sprintf( esc_html__( 'optional, bis zu %d', 'club-manager' ), TB_Defects::MAX_PHOTOS ) . ')</span></div>' . self::photo_field( 'photos[]', TB_Defects::MAX_PHOTOS );
    }

    private static function defect_detail( $d ) {
        $h = self::back_link( [ 'tb_ha' => 'defects' ], __( 'Offene Mängel', 'club-manager' ) ) . self::flash();
        $h .= '<h2 class="tbha-h">' . ( $d->priority === 'urgent' ? '🚨 ' : '' ) . esc_html( $d->title ) . '</h2>';
        $h .= '<p class="tbha-small">' . esc_html( $d->ref . ' · ' . $d->location . ' · ' . sprintf( __( 'gemeldet am %s', 'club-manager' ), date_i18n( 'd.m.Y', strtotime( $d->created_at ) ) ) . ( $d->reporter_name ? ' ' . sprintf( __( 'von %s', 'club-manager' ), $d->reporter_name ) : '' ) ) . '</p>';
        $h .= '<p><span class="tbha-badge">' . esc_html( TB_Defects::STATUSES[ $d->status ] ) . '</span> <span class="tbha-small">' . esc_html( TB_Defects::assigned_label( $d ) ) . '</span></p>';
        if ( trim( (string) $d->description ) !== '' ) $h .= '<div class="tbha-card">' . nl2br( esc_html( $d->description ) ) . '</div>';
        $ph = TB_Defects::photos( $d->id );
        if ( $ph ) { $h .= '<div class="tbha-thumbs">'; foreach ( $ph as $p ) $h .= '<a href="' . esc_url( TB_Media::url( $p->id ) ) . '" target="_blank"><img src="' . esc_url( TB_Media::url( $p->id ) ) . '" alt=""></a>'; $h .= '</div>'; }
        $base = wp_nonce_field( 'tb_defect_update_' . $d->id, '_wpnonce', true, false ) . '<input type="hidden" name="action" value="tb_defect_update"><input type="hidden" name="tb_ha" value="1"><input type="hidden" name="id" value="' . (int) $d->id . '">'
            . '<input type="hidden" name="priority" value="' . esc_attr( $d->priority ) . '"><input type="hidden" name="assigned_user_id" value="' . (int) $d->assigned_user_id . '">';   // Zuständigen und Dringlichkeit unverändert mitgeben
        if ( in_array( $d->status, TB_Defects::OPEN, true ) ) {
            $h .= '<form class="tbha-card" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">' . $base . '<div class="tbha-step">' . esc_html__( 'Stand setzen', 'club-manager' ) . '</div>';
            foreach ( [ 'in_progress' => '🔧 ' . __( 'Ich kümmere mich / in Arbeit', 'club-manager' ), 'waiting' => '⏳ ' . __( 'Wartet auf Material oder Firma', 'club-manager' ) ] as $st => $lbl ) if ( $st !== $d->status ) $h .= '<button class="tbha-btn tbha-btn3" name="status" value="' . esc_attr( $st ) . '">' . esc_html( $lbl ) . '</button>';
            $h .= '<textarea class="tbha-text" name="note" rows="2" placeholder="' . esc_attr__( 'Notiz (optional)', 'club-manager' ) . '"></textarea>';
            $h .= '<details class="tbha-done"><summary class="tbha-btn">✅ ' . esc_html__( 'Erledigt', 'club-manager' ) . '</summary><p class="tbha-small">' . esc_html__( 'Kurz eintragen, was gemacht wurde:', 'club-manager' ) . '</p><textarea class="tbha-text" name="resolution" rows="2" placeholder="' . esc_attr__( 'z. B. Kurbel geölt, läuft wieder', 'club-manager' ) . '"></textarea>'
                . '<button class="tbha-btn" name="status" value="done">✓ ' . esc_html__( 'Als erledigt speichern', 'club-manager' ) . '</button><button class="tbha-btn tbha-btn3" name="status" value="rejected">' . esc_html__( 'Kein Mangel', 'club-manager' ) . '</button></details>';
            $h .= '<button class="tbha-btn tbha-btn3" name="status" value="' . esc_attr( $d->status ) . '">' . esc_html__( 'Nur Notiz speichern', 'club-manager' ) . '</button></form>';
            $h .= '<form class="tbha-card" method="post" enctype="multipart/form-data" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">' . wp_nonce_field( 'tb_defect_photo_' . $d->id, '_wpnonce', true, false ) . '<input type="hidden" name="action" value="tb_defect_photo"><input type="hidden" name="tb_ha" value="1"><input type="hidden" name="id" value="' . (int) $d->id . '">'
                . self::photo_field( 'photos[]', max( 1, TB_Defects::MAX_PHOTOS - count( $ph ) ) ) . '<button class="tbha-btn tbha-btn3" type="submit">' . esc_html__( 'Foto hinzufügen', 'club-manager' ) . '</button></form>';
        } elseif ( $d->resolution ) $h .= '<div class="tbha-card">✅ ' . nl2br( esc_html( $d->resolution ) ) . '</div>';
        $notes = TB_Defects::notes( $d->id );
        if ( $notes ) { $h .= '<h3 class="tbha-h">' . esc_html__( 'Verlauf', 'club-manager' ) . '</h3><div class="tbha-card tbha-small">'; foreach ( array_slice( $notes, 0, 10 ) as $n ) $h .= '<p><strong>' . esc_html( date_i18n( 'd.m. H:i', strtotime( $n->created_at ) ) ) . '</strong> ' . esc_html( $n->user_name ?? '' ) . '<br>' . nl2br( esc_html( $n->note ) ) . '</p>'; $h .= '</div>'; }
        return $h . self::shrink_script();
    }

    // ── Aufgabe: Platzwart (Belegung, Sperrzeiten) ────────────────────

    /** Sperren, die an einem Tag gelten (Zeitraum, wöchentlich, monatlich). */
    public static function blocks_on( $day ) {
        global $wpdb; $out = [];
        $rows = $wpdb->get_results( $wpdb->prepare( "SELECT b.*, c.name court_name FROM {$wpdb->prefix}tb_blocked_slots b LEFT JOIN {$wpdb->prefix}tb_courts c ON c.id = b.court_id WHERE b.block_date <= %s", $day ) );
        foreach ( $rows as $b ) {
            $last = $b->date_end ?: $b->block_date;
            $hit = ( $b->recurring ?? 'none' ) === 'weekly' ? date( 'N', strtotime( $b->block_date ) ) === date( 'N', strtotime( $day ) )
                 : ( ( $b->recurring ?? 'none' ) === 'monthly' ? date( 'j', strtotime( $b->block_date ) ) === date( 'j', strtotime( $day ) ) : $day <= $last );
            if ( $hit ) $out[] = $b;
        }
        return $out;
    }

    /** Bestehende Buchungen, die in eine Sperre fallen (für den Hinweis an den Platzwart). Gibt Buchungs-IDs zurück. */
    public static function affected_bookings( $from, $to, array $court_ids, $start, $end ) {
        global $wpdb;
        $w = $wpdb->prepare( "status IN ('confirmed','pending') AND booking_date BETWEEN %s AND %s", $from, $to );
        if ( $court_ids ) $w .= ' AND court_id IN (' . implode( ',', array_map( 'intval', $court_ids ) ) . ')';
        if ( $start !== '' && $end !== '' ) $w .= $wpdb->prepare( ' AND start_time < %s AND end_time > %s', $end, $start );
        return array_map( 'intval', $wpdb->get_col( "SELECT id FROM {$wpdb->prefix}tb_bookings WHERE {$w} ORDER BY booking_date, start_time" ) );
    }

    private static function booking_label( $b ) {
        if ( ! empty( $b->guest_name ) ) return $b->guest_name;
        if ( ! empty( $b->m_first ) || ! empty( $b->m_last ) ) return trim( $b->m_first . ' ' . $b->m_last );
        if ( ! empty( $b->user_id ) && ( $u = get_userdata( (int) $b->user_id ) ) ) return $u->display_name;
        return __( 'Buchung', 'club-manager' );
    }

    private static function courts() {
        global $wpdb;
        $top = count( self::user_tasks() ) > 1 ? self::back_link( [], __( 'Übersicht', 'club-manager' ) ) : '';
        $today = current_time( 'Y-m-d' );
        $day = preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) ( $_GET['datum'] ?? '' ) ) ? $_GET['datum'] : $today;
        $can_block = current_user_can( 'administrator' ) || TB_Roles::user_can( 'tb_manage_bookings' );
        // Nur Tennisplätze – das Clubhaus bleibt außen vor (bei „Platz nass“ soll es buchbar bleiben)
        $courts = array_values( array_filter( (array) TB_Courts::get_all(), fn( $c ) => ( ! isset( $c->is_active ) || ! empty( $c->is_active ) ) && ( $c->type ?? 'court' ) !== 'clubhouse' ) );
        $h = $top . self::flash();
        // Betroffene Buchungen nach dem Sperren nennen
        $aff = array_filter( array_map( 'intval', explode( ',', (string) ( $_GET['aff'] ?? '' ) ) ) );
        if ( $aff ) {
            $rows = $wpdb->get_results( "SELECT b.*, c.name court_name, m.first_name m_first, m.last_name m_last, m.email m_email, m.phone m_phone FROM {$wpdb->prefix}tb_bookings b LEFT JOIN {$wpdb->prefix}tb_courts c ON c.id = b.court_id LEFT JOIN {$wpdb->prefix}tb_members m ON m.id = b.member_id WHERE b.id IN (" . implode( ',', $aff ) . ") ORDER BY b.booking_date, b.start_time" );
            $h .= '<div class="tbha-card" style="border-color:#e6a65d;background:#fcf0e3"><strong>' . esc_html__( 'Betroffene Buchungen', 'club-manager' ) . '</strong>';
            foreach ( $rows as $b ) {
                $mail = $b->guest_email ?: ( $b->m_email ?? '' ); $tel = $b->guest_phone ?: ( $b->m_phone ?? '' );
                $h .= '<p class="tbha-small">' . esc_html( date_i18n( 'D d.m.', strtotime( $b->booking_date ) ) . ' ' . substr( $b->start_time, 0, 5 ) . '–' . substr( $b->end_time, 0, 5 ) . ' · ' . $b->court_name . ' · ' . self::booking_label( $b ) ) . '<br>'
                    . ( $tel ? '📞 <a href="tel:' . esc_attr( preg_replace( '/[^\d+]/', '', $tel ) ) . '">' . esc_html( $tel ) . '</a> ' : '' ) . ( is_email( $mail ) ? '✉ <a href="mailto:' . esc_attr( $mail ) . '?subject=' . rawurlencode( 'Platz gesperrt' ) . '">' . esc_html( $mail ) . '</a>' : '' ) . '</p>';
            }
            $h .= '</div>';
        }
        // Tagesnavigation
        $prev = date( 'Y-m-d', strtotime( $day . ' -1 day' ) ); $next = date( 'Y-m-d', strtotime( $day . ' +1 day' ) );
        $h .= '<div style="display:flex;align-items:center;gap:8px;margin:10px 0"><a class="tbha-btn tbha-btn3" style="width:auto;margin:0;padding:10px 16px" href="' . esc_url( self::url( [ 'tb_ha' => 'courts', 'datum' => $prev ] ) ) . '">‹</a>'
            . '<div style="flex:1;text-align:center"><strong>' . esc_html( $day === $today ? __( 'Heute', 'club-manager' ) : ( $day === date( 'Y-m-d', strtotime( $today . ' +1 day' ) ) ? __( 'Morgen', 'club-manager' ) : date_i18n( 'l', strtotime( $day ) ) ) ) . '</strong><br><span class="tbha-small">' . esc_html( date_i18n( 'd.m.Y', strtotime( $day ) ) ) . '</span></div>'
            . '<a class="tbha-btn tbha-btn3" style="width:auto;margin:0;padding:10px 16px" href="' . esc_url( self::url( [ 'tb_ha' => 'courts', 'datum' => $next ] ) ) . '">›</a></div>';
        if ( $day !== $today ) $h .= '<p style="text-align:center;margin-top:-4px"><a href="' . esc_url( self::url( [ 'tb_ha' => 'courts' ] ) ) . '">' . esc_html__( 'zu heute', 'club-manager' ) . '</a></p>';
        // Belegung je Platz
        $bookings = $wpdb->get_results( $wpdb->prepare( "SELECT b.*, m.first_name m_first, m.last_name m_last FROM {$wpdb->prefix}tb_bookings b LEFT JOIN {$wpdb->prefix}tb_members m ON m.id = b.member_id WHERE b.booking_date = %s AND b.status IN ('confirmed','pending') ORDER BY b.start_time", $day ) );
        $blocks = self::blocks_on( $day );
        foreach ( $courts as $c ) {
            $items = [];
            foreach ( $blocks as $bl ) if ( ! $bl->court_id || (int) $bl->court_id === (int) $c->id ) $items[] = [ $bl->start_time ? substr( $bl->start_time, 0, 5 ) : '00:00', '🚫 ' . ( $bl->start_time ? substr( $bl->start_time, 0, 5 ) . '–' . substr( $bl->end_time, 0, 5 ) : __( 'ganzer Tag', 'club-manager' ) ) . ' · ' . ( $bl->reason ?: __( 'gesperrt', 'club-manager' ) ), $bl ];
            foreach ( $bookings as $b ) if ( (int) $b->court_id === (int) $c->id ) $items[] = [ substr( $b->start_time, 0, 5 ), substr( $b->start_time, 0, 5 ) . '–' . substr( $b->end_time, 0, 5 ) . ' · ' . self::booking_label( $b ) . ( $b->recurring_id ? ' (' . __( 'Serie', 'club-manager' ) . ')' : '' ), null ];
            usort( $items, fn( $a, $b ) => strcmp( $a[0], $b[0] ) );
            $h .= '<div class="tbha-card"><strong>' . esc_html( $c->name ) . '</strong>';
            if ( ! $items ) $h .= '<p class="tbha-small">' . esc_html__( 'frei – keine Buchungen', 'club-manager' ) . '</p>';
            foreach ( $items as [ , $txt, $bl ] ) {
                $h .= '<div style="display:flex;justify-content:space-between;align-items:center;gap:8px;padding:4px 0;border-top:1px solid #f0f0f1"><span' . ( $bl ? ' style="color:#b32d2e;font-weight:600"' : '' ) . '>' . esc_html( $txt ) . '</span>';
                if ( $bl && $can_block ) $h .= '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" onsubmit="return confirm(' . esc_attr( wp_json_encode( __( 'Sperre aufheben?', 'club-manager' ) . ( $bl->block_group ? ' ' . __( '(gilt für alle Plätze dieser Sperre)', 'club-manager' ) : '' ) ) ) . ')">' . wp_nonce_field( 'tb_delete_block', '_wpnonce', true, false )
                    . '<input type="hidden" name="action" value="tb_delete_block"><input type="hidden" name="tb_ha" value="1"><input type="hidden" name="datum" value="' . esc_attr( $day ) . '"><input type="hidden" name="block_id" value="' . (int) $bl->id . '"><button class="tbha-link">' . esc_html__( 'aufheben', 'club-manager' ) . '</button></form>';
                $h .= '</div>';
            }
            $h .= '</div>';
        }
        // Sperre setzen
        if ( $can_block ) {
            $h .= '<details class="tbha-card"' . ( empty( $_GET['msg'] ) ? '' : '' ) . '><summary style="cursor:pointer;font-weight:700">🚫 ' . esc_html__( 'Plätze sperren', 'club-manager' ) . '</summary>'
                . '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">' . wp_nonce_field( 'tb_block_slot', '_wpnonce', true, false ) . '<input type="hidden" name="action" value="tb_block_slot"><input type="hidden" name="tb_ha" value="1">'
                . '<div class="tbha-step">' . esc_html__( 'Welche Plätze?', 'club-manager' ) . '</div><label class="tbha-danger" style="background:#fff;border-color:#c3c4c7"><input type="checkbox" class="tbha-ctall" checked onchange="var a=this.checked;this.closest(\'form\').querySelectorAll(\'.tbha-ct\').forEach(function(x){x.checked=a;})"> ' . esc_html__( 'alle Plätze', 'club-manager' ) . '</label>';
            // „alle Plätze“ kreuzt nur die Tennisplätze an (gesperrt werden genau diese, nicht das Clubhaus)
            foreach ( $courts as $c ) $h .= '<label style="display:block;padding:4px 0"><input type="checkbox" class="tbha-ct" name="court_ids[]" value="' . (int) $c->id . '" checked onchange="var f=this.closest(\'form\'),all=[].every.call(f.querySelectorAll(\'.tbha-ct\'),function(x){return x.checked;});f.querySelector(\'.tbha-ctall\').checked=all;"> ' . esc_html( $c->name ) . '</label>';
            $open = substr( (string) TB_Database::get_setting( 'open_time', '08:00' ), 0, 5 ); $close = substr( (string) TB_Database::get_setting( 'close_time', '22:00' ), 0, 5 );
            $h .= '<div class="tbha-step">' . esc_html__( 'Wann?', 'club-manager' ) . '</div><input class="tbha-text" type="date" name="block_date" value="' . esc_attr( $day ) . '" min="' . esc_attr( $today ) . '" required>'
                . '<label style="display:block;padding:6px 0"><input type="checkbox" id="tbha-allday" checked onchange="document.getElementById(\'tbha-times\').style.display=this.checked?\'none\':\'flex\';document.querySelectorAll(\'#tbha-times input\').forEach(function(x){x.disabled=document.getElementById(\'tbha-allday\').checked;})"> ' . esc_html__( 'ganzer Tag', 'club-manager' ) . '</label>'
                . '<div id="tbha-times" style="display:none;gap:8px"><label style="flex:1">' . esc_html__( 'von', 'club-manager' ) . '<input class="tbha-text" type="time" name="start_time" value="' . esc_attr( $day === $today ? date( 'H:00', current_time( 'timestamp' ) ) : $open ) . '" disabled></label><label style="flex:1">' . esc_html__( 'bis', 'club-manager' ) . '<input class="tbha-text" type="time" name="end_time" value="' . esc_attr( $close ) . '" disabled></label></div>'
                . '<div class="tbha-step">' . esc_html__( 'Grund', 'club-manager' ) . '</div><input class="tbha-text" type="text" name="reason" id="tbha-reason" maxlength="100" value="' . esc_attr__( 'Platz nass', 'club-manager' ) . '">'
                . '<div style="display:flex;gap:6px;flex-wrap:wrap;margin:4px 0">';
            foreach ( [ __( 'Platz nass', 'club-manager' ), __( 'Platzpflege', 'club-manager' ), __( 'Turnier', 'club-manager' ), __( 'Medenspiel', 'club-manager' ) ] as $r ) $h .= '<button type="button" class="tbha-btn tbha-btn3" style="width:auto;margin:0;padding:6px 12px;font-size:.9em" onclick="document.getElementById(\'tbha-reason\').value=this.textContent">' . esc_html( $r ) . '</button>';
            $h .= '</div><input type="hidden" name="recurring" value="none"><button class="tbha-btn" type="submit">🚫 ' . esc_html__( 'Sperre eintragen', 'club-manager' ) . '</button></form></details>';
        }
        return $h;
    }

    // ── Aufgabe: Inventar (Prüfung, Ausleihe, Rückgabe) ───────────────

    private static function inventory() {
        $id = absint( $_GET['i'] ?? 0 ); $view = sanitize_key( $_GET['v'] ?? '' ); $q = sanitize_text_field( wp_unslash( $_GET['q'] ?? '' ) );
        if ( $id && ( $it = TB_Inventory::get_item( $id ) ) ) return self::inv_item( $it );
        $top = count( self::user_tasks() ) > 1 ? self::back_link( [], __( 'Übersicht', 'club-manager' ) ) : '';
        $h = $top . self::flash();
        $due = TB_Inventory::get_items( [ 'due' => 1 ] ); $loans = TB_Inventory::open_loans(); $lend = TB_Inventory::get_items( [ 'status' => 'active', 'lendable' => 1 ] );
        if ( $view === 'due' || $view === 'lend' || $view === 'loans' || $q !== '' ) $h = self::back_link( [ 'tb_ha' => 'inventory' ], __( 'Inventar', 'club-manager' ) ) . self::flash();
        $tile = function ( $it, $sub, $icon ) { return '<a class="tbha-tile" href="' . esc_url( self::url( [ 'tb_ha' => 'inventory', 'i' => $it->id ] ) ) . '"><span class="i">' . $icon . '</span><span class="l">' . esc_html( $it->name ) . '</span><span class="s">' . esc_html( $sub ) . '</span></a>'; };
        $today = current_time( 'Y-m-d' );
        if ( $view === 'due' ) {
            $h .= '<h2 class="tbha-h">' . esc_html__( 'Fällige Prüfungen', 'club-manager' ) . '</h2>';
            if ( ! $due ) return $h . '<p>' . esc_html__( 'Nichts fällig. 👍', 'club-manager' ) . '</p>';
            $h .= '<div class="tbha-tiles">'; foreach ( $due as $it ) $h .= $tile( $it, $it->inv_no . ' · ' . ( $it->next_inspection < $today ? __( 'überfällig seit', 'club-manager' ) : __( 'fällig am', 'club-manager' ) ) . ' ' . date_i18n( 'd.m.Y', strtotime( $it->next_inspection ) ) . ( $it->location ? ' · ' . $it->location : '' ), $it->next_inspection < $today ? '🔴' : '🟡' ); return $h . '</div>';
        }
        if ( $view === 'lend' ) {
            $h .= '<h2 class="tbha-h">' . esc_html__( 'Was wird ausgeliehen?', 'club-manager' ) . '</h2>';
            if ( ! $lend ) return $h . '<p>' . esc_html__( 'Keine Gegenstände zum Ausleihen freigegeben.', 'club-manager' ) . '</p>';
            $h .= '<div class="tbha-tiles">'; foreach ( $lend as $it ) { $av = TB_Inventory::available( $it ); $h .= $tile( $it, sprintf( __( '%1$d von %2$d verfügbar', 'club-manager' ), $av, (int) $it->quantity ), $av ? '🤝' : '⛔' ); } return $h . '</div>';
        }
        if ( $view === 'loans' ) {
            $h .= '<h2 class="tbha-h">' . esc_html__( 'Ausgeliehen', 'club-manager' ) . '</h2>';
            if ( ! $loans ) return $h . '<p>' . esc_html__( 'Zurzeit ist nichts ausgeliehen.', 'club-manager' ) . '</p>';
            foreach ( $loans as $l ) $h .= self::inv_loan_card( $l, 'loans' );
            return $h;
        }
        if ( $q !== '' ) {
            $found = TB_Inventory::get_items( [ 'q' => $q ] );
            $h .= '<h2 class="tbha-h">' . sprintf( esc_html__( 'Suche „%s“', 'club-manager' ), esc_html( $q ) ) . '</h2>';
            if ( ! $found ) return $h . '<p>' . esc_html__( 'Nichts gefunden.', 'club-manager' ) . '</p>';
            $h .= '<div class="tbha-tiles">'; foreach ( array_slice( $found, 0, 30 ) as $it ) $h .= $tile( $it, trim( $it->inv_no . ' · ' . $it->location, ' ·' ), '📦' ); return $h . '</div>';
        }
        $over = count( array_filter( $loans, fn( $l ) => $l->due_at && $l->due_at < $today ) );
        $h .= '<div class="tbha-tiles">'
            . '<a class="tbha-tile' . ( $due ? ' urgent' : '' ) . '" href="' . esc_url( self::url( [ 'tb_ha' => 'inventory', 'v' => 'due' ] ) ) . '"><span class="i">🔍</span><span class="l">' . esc_html__( 'Prüfungen fällig', 'club-manager' ) . '</span><span class="s">' . sprintf( esc_html( _n( '%d Gegenstand', '%d Gegenstände', count( $due ), 'club-manager' ) ), count( $due ) ) . '</span></a>'
            . '<a class="tbha-tile" href="' . esc_url( self::url( [ 'tb_ha' => 'inventory', 'v' => 'lend' ] ) ) . '"><span class="i">🤝</span><span class="l">' . esc_html__( 'Ausleihen', 'club-manager' ) . '</span><span class="s">' . esc_html__( 'Gegenstand mitgeben', 'club-manager' ) . '</span></a>'
            . '<a class="tbha-tile' . ( $over ? ' urgent' : '' ) . '" href="' . esc_url( self::url( [ 'tb_ha' => 'inventory', 'v' => 'loans' ] ) ) . '"><span class="i">↩️</span><span class="l">' . esc_html__( 'Ausgeliehen / Rückgabe', 'club-manager' ) . '</span><span class="s">' . esc_html( sprintf( __( '%d offen', 'club-manager' ), count( $loans ) ) . ( $over ? ' · ' . sprintf( __( '%d überfällig', 'club-manager' ), $over ) : '' ) ) . '</span></a></div>';
        $h .= '<form method="get" action="' . esc_url( self::page_url() ) . '" class="tbha-card"><input type="hidden" name="tb_ha" value="inventory"><input class="tbha-text" type="search" name="q" placeholder="' . esc_attr__( 'Gegenstand suchen (Name oder INV-Nummer)', 'club-manager' ) . '"><button class="tbha-btn tbha-btn3">' . esc_html__( 'Suchen', 'club-manager' ) . '</button></form>';
        return $h;
    }

    private static function inv_loan_card( $l, $back ) {
        $today = current_time( 'Y-m-d' );
        return '<form class="tbha-card" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">' . wp_nonce_field( 'tb_inv_return_' . $l->id, '_wpnonce', true, false )
            . '<input type="hidden" name="action" value="tb_inv_return"><input type="hidden" name="tb_ha" value="1"><input type="hidden" name="loan_id" value="' . (int) $l->id . '"><input type="hidden" name="back" value="' . esc_attr( $back ) . '">'
            . '<strong>' . esc_html( ( $l->item_name ?? '' ) . ( (int) $l->quantity > 1 ? ' (' . (int) $l->quantity . '×)' : '' ) ) . '</strong><br><span class="tbha-small">' . esc_html( sprintf( __( 'an %1$s seit %2$s', 'club-manager' ), $l->borrower_name, date_i18n( 'd.m.Y', strtotime( $l->lent_at ) ) ) ) . '</span>'
            . ( $l->due_at ? '<br><span class="' . ( $l->due_at < $today ? 'tbha-err' : 'tbha-small' ) . '">' . esc_html( sprintf( __( 'zurück bis %s', 'club-manager' ), date_i18n( 'd.m.Y', strtotime( $l->due_at ) ) ) ) . '</span>' : '' )
            . '<button class="tbha-btn tbha-btn2">↩️ ' . esc_html__( 'Zurückgegeben', 'club-manager' ) . '</button></form>';
    }

    private static function inv_item( $it ) {
        $h = self::back_link( [ 'tb_ha' => 'inventory' ], __( 'Inventar', 'club-manager' ) ) . self::flash();
        $today = current_time( 'Y-m-d' );
        $h .= '<h2 class="tbha-h">' . esc_html( $it->name ) . '</h2><p class="tbha-small">' . esc_html( trim( $it->inv_no . ' · ' . $it->location . ' · ' . TB_Inventory::STATUSES[ $it->status ], ' ·' ) )
            . ( $it->next_inspection ? '<br>' . ( $it->next_inspection < $today ? '<span class="tbha-err">' : '<span>' ) . esc_html( sprintf( __( 'Nächste Prüfung: %s', 'club-manager' ), date_i18n( 'd.m.Y', strtotime( $it->next_inspection ) ) ) ) . '</span>' : '' ) . '</p>';
        // Prüfung / Wartung eintragen
        $h .= '<form class="tbha-card" method="post" enctype="multipart/form-data" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">' . wp_nonce_field( 'tb_inv_event_' . $it->id, '_wpnonce', true, false )
            . '<input type="hidden" name="action" value="tb_inv_event"><input type="hidden" name="tb_ha" value="1"><input type="hidden" name="item_id" value="' . (int) $it->id . '">'
            . '<div class="tbha-step">' . esc_html__( 'Prüfung oder Wartung eintragen', 'club-manager' ) . '</div>'
            . '<select name="type" class="tbha-sel">'; foreach ( [ 'inspection', 'maintenance', 'repair', 'note' ] as $t ) $h .= '<option value="' . esc_attr( $t ) . '">' . esc_html( TB_Inventory::EVENTS[ $t ] ) . '</option>';
        $h .= '</select><textarea class="tbha-text" name="note" rows="2" placeholder="' . esc_attr__( 'Notiz (optional, bei „Notiz“ Pflicht)', 'club-manager' ) . '"></textarea>'
            . '<label class="tbha-btn tbha-btn3 tbha-filebtn"><input type="file" name="photo" accept="image/*,.pdf" hidden>📎 ' . esc_html__( 'Foto oder PDF (optional)', 'club-manager' ) . '</label>'
            . '<p class="tbha-small">' . esc_html__( 'Ergebnis:', 'club-manager' ) . '</p>'
            . '<button class="tbha-btn" name="result" value="ok" style="background:#2e7d32">✅ ' . esc_html__( 'In Ordnung', 'club-manager' ) . '</button>'
            . '<button class="tbha-btn" name="result" value="issues" style="background:#b26a00">⚠️ ' . esc_html__( 'Mängel festgestellt', 'club-manager' ) . '</button>'
            . '<button class="tbha-btn" name="result" value="failed">❌ ' . esc_html__( 'Nicht bestanden (außer Betrieb)', 'club-manager' ) . '</button></form>';
        // Ausleihe
        $open = TB_Inventory::open_loans( $it->id );
        foreach ( $open as $l ) { $l->item_name = $it->name; $h .= self::inv_loan_card( $l, 'item' ); }
        if ( $it->lendable && $it->status === 'active' ) {
            $av = TB_Inventory::available( $it );
            if ( $av > 0 ) {
                $mem = TB_Inventory::active_members();
                $h .= '<form class="tbha-card" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">' . wp_nonce_field( 'tb_inv_lend_' . $it->id, '_wpnonce', true, false )
                    . '<input type="hidden" name="action" value="tb_inv_lend"><input type="hidden" name="tb_ha" value="1"><input type="hidden" name="item_id" value="' . (int) $it->id . '">'
                    . '<div class="tbha-step">🤝 ' . esc_html__( 'Ausleihen', 'club-manager' ) . ' <span class="tbha-small">(' . sprintf( esc_html__( '%d verfügbar', 'club-manager' ), $av ) . ')</span></div>';
                if ( $mem ) { $h .= '<select name="member_id" class="tbha-sel"><option value="0">— ' . esc_html__( 'Mitglied wählen', 'club-manager' ) . ' —</option>'; foreach ( $mem as $m ) $h .= '<option value="' . (int) $m->id . '">' . esc_html( $m->last_name . ', ' . $m->first_name ) . '</option>'; $h .= '</select>'; }
                $h .= '<input class="tbha-text" type="text" name="borrower_name" placeholder="' . esc_attr( $mem ? __( 'oder Name (kein Mitglied)', 'club-manager' ) : __( 'Name', 'club-manager' ) ) . '">'
                    . '<p style="display:flex;gap:8px"><label style="flex:1">' . esc_html__( 'Anzahl', 'club-manager' ) . '<input class="tbha-text" type="number" name="quantity" min="1" max="' . (int) $av . '" value="1"></label><label style="flex:2">' . esc_html__( 'zurück bis (optional)', 'club-manager' ) . '<input class="tbha-text" type="date" name="due_at" min="' . esc_attr( $today ) . '"></label></p>'
                    . '<button class="tbha-btn" type="submit">✓ ' . esc_html__( 'Ausleihe eintragen', 'club-manager' ) . '</button></form>';
            } else $h .= '<p class="tbha-small">' . esc_html__( 'Zurzeit ist alles ausgeliehen.', 'club-manager' ) . '</p>';
        }
        return $h;
    }

    // ── Aufgabe: Mangel melden (Mitglieder) ───────────────────────────

    private static function report() {
        $top = count( self::user_tasks() ) > 1 ? self::back_link( [], __( 'Übersicht', 'club-manager' ) ) : '';
        $h = $top . self::flash() . '<h2 class="tbha-h">' . esc_html__( 'Mangel melden', 'club-manager' ) . '</h2>';
        $h .= '<form class="tbha-card" method="post" enctype="multipart/form-data" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">' . wp_nonce_field( 'tb_ha_defect_report', '_wpnonce', true, false )
            . '<input type="hidden" name="action" value="tb_ha_defect_report">' . self::defect_fields( false ) . '<button class="tbha-btn" type="submit">' . esc_html__( 'Mangel melden', 'club-manager' ) . '</button></form>';
        global $wpdb;
        $mine = $wpdb->get_results( $wpdb->prepare( "SELECT ref, title, status, created_at FROM {$wpdb->prefix}tb_defects WHERE user_id = %d ORDER BY created_at DESC LIMIT 10", get_current_user_id() ) );
        if ( $mine ) {
            $h .= '<h3 class="tbha-h">' . esc_html__( 'Meine Meldungen', 'club-manager' ) . '</h3><div class="tbha-card tbha-small">';
            foreach ( $mine as $m ) $h .= '<p><strong>' . esc_html( $m->title ) . '</strong><br>' . esc_html( $m->ref . ' · ' . date_i18n( 'd.m.Y', strtotime( $m->created_at ) ) . ' · ' . TB_Defects::STATUSES[ $m->status ] ) . '</p>';
            $h .= '</div>';
        }
        return $h . self::shrink_script();
    }

    private static function hours() {
        $top = count( self::user_tasks() ) > 1 ? self::back_link( [], __( 'Übersicht', 'club-manager' ) ) : '';
        $h = $top . self::flash() . '<h2 class="tbha-h">' . esc_html__( 'Arbeitsstunden melden', 'club-manager' ) . '</h2>';
        $f = $l = '';
        foreach ( TB_Modules::enabled( 'members' ) ? TB_Portal::members_for_user( get_current_user_id() ) : [] as $m ) { $f = (string) ( $m->first_name ?? '' ); $l = (string) ( $m->last_name ?? '' ); break; }
        $max = TB_Work_Reports::MAX_PERSONS; $today = current_time( 'Y-m-d' );
        $h .= '<form class="tbha-card" id="tbha-wh" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">' . wp_nonce_field( 'tb_ha_hours', '_wpnonce', true, false ) . '<input type="hidden" name="action" value="tb_ha_hours">'
            . '<p><label>' . esc_html__( 'Datum', 'club-manager' ) . '<br><input class="tbha-text" type="date" name="date" required value="' . esc_attr( $today ) . '" max="' . esc_attr( $today ) . '"></label></p>'
            . '<p><label>' . esc_html__( 'Was wurde gemacht?', 'club-manager' ) . '<br><input class="tbha-text" type="text" name="description" maxlength="200" required placeholder="' . esc_attr__( 'z. B. Plätze gekehrt', 'club-manager' ) . '"></label></p>'
            . '<p class="tbha-small">' . esc_html__( 'Vorname · Nachname · Stunden', 'club-manager' ) . '</p><div id="tbha-wh-rows">' . TB_Work_Reports::row_html( 0, $f, $l ) . '</div>'
            . '<button type="button" class="tbha-btn tbha-btn3" id="tbha-wh-add">＋ ' . esc_html__( 'Weitere Person', 'club-manager' ) . '</button>'
            . '<p class="tbha-small">' . esc_html__( 'Der Vorstand prüft die Meldung und schreibt die Stunden gut.', 'club-manager' ) . '</p>'
            . '<button class="tbha-btn" type="submit">' . esc_html__( 'Stunden melden', 'club-manager' ) . '</button></form>';
        $h .= '<style>#tbha-wh .whp{display:grid;grid-template-columns:1fr 1fr 80px 36px;gap:6px;margin:6px 0}#tbha-wh .whp input{font-size:1em;padding:8px;border:2px solid #8c8f94;border-radius:8px;width:100%;box-sizing:border-box}#tbha-wh .whp button{border:0;background:#eee;border-radius:8px}</style>';
        $h .= '<script>(function(){var b=document.getElementById("tbha-wh-rows"),a=document.getElementById("tbha-wh-add");if(!b)return;var t=' . wp_json_encode( TB_Work_Reports::row_html( '__I__' ) ) . ',n=1,m=' . (int) $max . ';'
            . 'a.addEventListener("click",function(){if(b.children.length>=m)return;var d=document.createElement("div");d.innerHTML=t.replace(/__I__/g,n++);var r=d.firstChild;var h0=b.querySelector("input[name$=\"[hours]\"]");if(h0)r.querySelector("input[name$=\"[hours]\"]").value=h0.value;b.appendChild(r);r.querySelector("input").focus();});'
            . 'b.addEventListener("click",function(e){var x=e.target.closest("[data-rm]");if(x&&b.children.length>1)x.closest(".whp").remove();});})();</script>';
        return $h;
    }

    public static function h_hours() {
        $back = self::return_url( [ 'tb_ha' => 'hours' ] ) ?: home_url( '/' );
        check_admin_referer( 'tb_ha_hours' );
        if ( ! is_user_logged_in() || ! TB_Modules::enabled( 'ha_hours' ) ) wp_die( 'Nicht verfügbar.', '', [ 'response' => 403 ] );
        $key = 'tb_ha_wh_' . get_current_user_id(); $n = (int) get_transient( $key );
        if ( $n >= 20 ) { wp_safe_redirect( add_query_arg( 'err', rawurlencode( __( 'Zu viele Meldungen in kurzer Zeit – bitte später erneut versuchen.', 'club-manager' ) ), $back ) ); exit; }
        set_transient( $key, $n + 1, HOUR_IN_SECONDS );
        $r = TB_Work_Reports::create( wp_unslash( $_POST ) );
        if ( is_wp_error( $r ) ) { wp_safe_redirect( add_query_arg( 'err', rawurlencode( $r->get_error_message() ), $back ) ); exit; }
        wp_safe_redirect( add_query_arg( 'msg', rawurlencode( sprintf( __( 'Danke! %d Meldung(en) eingegangen. Der Vorstand prüft sie und schreibt die Stunden gut.', 'club-manager' ), $r ) ), $back ) ); exit;
    }

    /** Meldung eines Mitglieds aus dem Helfer-Bereich: nur Ort, Text, Gefahr, Fotos; Absender = angemeldete Person. */
    public static function h_report() {
        $back = self::return_url( [ 'tb_ha' => 'report' ] ) ?: home_url( '/' );
        if ( empty( $_POST ) && (int) ( $_SERVER['CONTENT_LENGTH'] ?? 0 ) > 0 ) { wp_safe_redirect( add_query_arg( 'err', rawurlencode( __( 'Die Fotos sind zusammen zu groß. Bitte weniger oder kleinere Fotos wählen.', 'club-manager' ) ), $back ) ); exit; }
        check_admin_referer( 'tb_ha_defect_report' );
        if ( ! is_user_logged_in() || ! TB_Modules::enabled( 'ha_report' ) ) wp_die( 'Nicht verfügbar.', '', [ 'response' => 403 ] );
        // Missbrauch begrenzen: höchstens 10 Meldungen je Stunde und Person
        $key = 'tb_ha_rep_' . get_current_user_id(); $n = (int) get_transient( $key );
        if ( $n >= 10 ) { wp_safe_redirect( add_query_arg( 'err', rawurlencode( __( 'Zu viele Meldungen in kurzer Zeit – bitte später erneut versuchen.', 'club-manager' ) ), $back ) ); exit; }
        set_transient( $key, $n + 1, HOUR_IN_SECONDS );
        $in = array_intersect_key( wp_unslash( $_POST ), array_flip( [ 'location', 'title', 'description', 'danger' ] ) );
        $member = null; foreach ( TB_Modules::enabled( 'members' ) ? TB_Portal::members_for_user( get_current_user_id() ) : [] as $m ) { $member = $m; break; }
        $r = TB_Defects::create( $in, 'helper', $_FILES['photos'] ?? null, $member );
        $id = is_int( $r ) ? $r : (int) ( is_wp_error( $r ) ? ( $r->get_error_data()['id'] ?? 0 ) : 0 );
        $d = $id ? TB_Defects::get( $id ) : null;
        if ( is_wp_error( $r ) && ! $d ) { wp_safe_redirect( add_query_arg( 'err', rawurlencode( $r->get_error_message() ), $back ) ); exit; }
        wp_safe_redirect( add_query_arg( 'msg', rawurlencode( sprintf( __( 'Danke! Deine Meldung %s ist eingegangen.', 'club-manager' ), $d->ref ) . ( is_wp_error( $r ) ? ' ' . $r->get_error_message() : '' ) ), $back ) ); exit;
    }

    // ── Aufgabe: Zählerstände ─────────────────────────────────────────

    private static function meters() {
        $back = '<a class="tbha-back" href="' . esc_url( self::url() ) . '">← ' . esc_html__( 'Übersicht', 'club-manager' ) . '</a>';
        if ( count( self::user_tasks() ) === 1 ) $back = '';
        $mid = absint( $_GET['meter'] ?? 0 );
        $done = absint( $_GET['ok'] ?? 0 );
        $h = $back;
        if ( $done && ( $r = TB_Meters::get_reading( $done ) ) && ( $m = TB_Meters::get_meter( $r->meter_id ) ) ) {
            $h .= '<div class="tbha-ok">✓<div>' . sprintf( esc_html__( '%1$s gespeichert: %2$s', 'club-manager' ), '<strong>' . esc_html( $m->name ) . '</strong>', '<strong>' . esc_html( TB_Meters::fmt( $r->reading_value ) . ' ' . $m->unit ) . '</strong>' ) . '</div></div>';
            $mid = 0;
        }
        if ( ! $mid ) {
            $today = current_time( 'Y-m-d' ); global $wpdb;
            $done_today = array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT meter_id FROM {$wpdb->prefix}tb_meter_readings WHERE reading_date = %s", $today ) ) );
            $h .= '<h2 class="tbha-h">' . ( $done ? esc_html__( 'Nächster Zähler', 'club-manager' ) : esc_html__( 'Welchen Zähler liest du ab?', 'club-manager' ) ) . '</h2><div class="tbha-tiles">';
            foreach ( TB_Meters::get_meters( true ) as $m ) {
                $last = TB_Meters::last_reading( $m->id ); $is_done = in_array( (int) $m->id, $done_today, true );
                $h .= '<a class="tbha-tile' . ( $is_done ? ' done' : '' ) . '" href="' . esc_url( self::url( [ 'tb_ha' => 'meters', 'meter' => $m->id ] ) ) . '"><span class="i">' . ( $is_done ? '✅' : ( $m->type === 'water' ? '💧' : ( $m->type === 'electricity' ? '⚡' : '📟' ) ) ) . '</span><span class="l">' . esc_html( $m->name ) . '</span>'
                    . '<span class="s">' . esc_html( trim( $m->location . ( $last ? ' · ' . sprintf( __( 'zuletzt %1$s am %2$s', 'club-manager' ), TB_Meters::fmt( $last->reading_value ) . ' ' . $m->unit, date_i18n( 'd.m.', strtotime( $last->reading_date ) ) ) : '' ), ' ·' ) ) . '</span></a>';
            }
            return $h . '</div>';
        }
        $m = TB_Meters::get_meter( $mid );
        if ( ! $m || ! $m->is_active ) return $h . '<p class="tbha-err">' . esc_html__( 'Zähler nicht gefunden.', 'club-manager' ) . '</p>';
        $last = TB_Meters::last_reading( $m->id );
        $err = sanitize_text_field( wp_unslash( $_GET['err'] ?? '' ) ); $val = sanitize_text_field( wp_unslash( $_GET['v'] ?? '' ) );
        $ocr = TB_Meter_Reader::enabled();
        $h = '<a class="tbha-back" href="' . esc_url( self::url( [ 'tb_ha' => 'meters' ] ) ) . '">← ' . esc_html__( 'Andere Zähler', 'club-manager' ) . '</a>';
        $h .= '<h2 class="tbha-h">' . esc_html( $m->name ) . '</h2>' . ( $m->location ? '<p class="tbha-small" style="margin-top:-8px">📍 ' . esc_html( $m->location ) . '</p>' : '' );
        if ( $last ) $h .= '<p class="tbha-small">' . sprintf( esc_html__( 'Letzter Stand: %1$s am %2$s', 'club-manager' ), '<strong>' . esc_html( TB_Meters::fmt( $last->reading_value ) . ' ' . $m->unit ) . '</strong>', esc_html( date_i18n( 'd.m.Y', strtotime( $last->reading_date ) ) ) ) . '</p>';
        if ( $err ) $h .= '<p class="tbha-err">' . esc_html( $err ) . '</p>';
        $h .= '<form class="tbha-card" id="tbha-mform" method="post" enctype="multipart/form-data" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">' . wp_nonce_field( 'tb_meter_add_reading', '_wpnonce', true, false )
            . '<input type="hidden" name="action" value="tb_meter_add_reading"><input type="hidden" name="tb_ha" value="1"><input type="hidden" name="meter_id" value="' . (int) $m->id . '"><input type="hidden" name="kind" value="regular">'
            . '<div class="tbha-step"><span class="n">1</span>' . esc_html__( 'Foto vom Zähler', 'club-manager' ) . ( $m->photo_required ? '' : ' <span class="tbha-small">(' . esc_html__( 'empfohlen', 'club-manager' ) . ')</span>' ) . '</div>'
            . '<label class="tbha-btn tbha-btn2"><input type="file" name="photo" id="tbha-photo" accept="image/*" capture="environment" hidden>📷 ' . esc_html__( 'Foto aufnehmen', 'club-manager' ) . '</label>'
            . '<label class="tbha-small tbha-pick"><input type="file" id="tbha-photo2" accept="image/*" hidden><u>' . esc_html__( 'oder vorhandenes Foto wählen', 'club-manager' ) . '</u></label>'
            . '<img id="tbha-prev" alt="" style="display:none">'
            . ( $ocr ? '<p id="tbha-ocr" class="tbha-small" style="display:none"></p>' : '' )
            . '<div class="tbha-step"><span class="n">2</span>' . esc_html__( 'Zählerstand', 'club-manager' ) . ' (' . esc_html( $m->unit ) . ')</div>'
            . '<input class="tbha-input" type="text" name="value" id="tbha-value" inputmode="decimal" autocomplete="off" required value="' . esc_attr( $val ) . '" placeholder="' . esc_attr( $last ? TB_Meters::fmt( $last->reading_value ) : '' ) . '">'
            . ( ! empty( $_GET['unusual'] ) ? '<label class="tbha-danger"><input type="checkbox" name="confirm_unusual" value="1"> ' . esc_html__( 'Wert stimmt trotzdem', 'club-manager' ) . '</label>' : '' )
            . '<details class="tbha-more"><summary>' . esc_html__( 'Datum oder Notiz ändern', 'club-manager' ) . '</summary><p><label>' . esc_html__( 'Datum', 'club-manager' ) . '<br><input type="date" name="date" id="tbha-date" value="' . esc_attr( current_time( 'Y-m-d' ) ) . '" max="' . esc_attr( current_time( 'Y-m-d' ) ) . '"></label></p><p><label>' . esc_html__( 'Notiz', 'club-manager' ) . '<br><input type="text" name="note" maxlength="255"></label></p></details>'
            . '<button class="tbha-btn" type="submit">✓ ' . esc_html__( 'Speichern', 'club-manager' ) . '</button></form>';
        $h .= self::meter_script( $m, $ocr );
        return $h;
    }

    private static function meter_script( $m, $ocr ) {
        $cfg = [ 'ajax' => admin_url( 'admin-ajax.php' ), 'nonce' => wp_create_nonce( 'tb_meter_ocr' ), 'meter' => (int) $m->id, 'ocr' => (bool) $ocr,
                 'txt' => [ 'reading' => __( 'Foto wird gelesen …', 'club-manager' ), 'suggest' => __( 'Vorschlag', 'club-manager' ), 'check' => __( 'Bitte mit dem Zähler vergleichen.', 'club-manager' ), 'fail' => __( 'Konnte nicht gelesen werden – bitte von Hand eintragen.', 'club-manager' ) ] ];
        return '<script>(function(){var C=' . wp_json_encode( $cfg ) . ',inp=document.getElementById("tbha-photo"),inp2=document.getElementById("tbha-photo2"),prev=document.getElementById("tbha-prev"),out=document.getElementById("tbha-ocr"),val=document.getElementById("tbha-value");'
            . 'function shrink(f,cb){var img=new Image(),u=URL.createObjectURL(f);img.onload=function(){var s=Math.min(1,1800/Math.max(img.width,img.height)),c=document.createElement("canvas");c.width=Math.round(img.width*s);c.height=Math.round(img.height*s);c.getContext("2d").drawImage(img,0,0,c.width,c.height);c.toBlob(function(b){URL.revokeObjectURL(u);cb(b||f);},"image/jpeg",0.85);};img.onerror=function(){cb(f);};img.src=u;}'
            . 'function use(f){if(!f)return;shrink(f,function(b){try{var dt=new DataTransfer();dt.items.add(new File([b],"zaehler.jpg",{type:"image/jpeg"}));inp.files=dt.files;}catch(e){if(inp2.files.length)inp.files=inp2.files;}prev.src=URL.createObjectURL(b);prev.style.display="block";if(!C.ocr)return;'
            . 'out.style.display="block";out.className="tbha-small";out.textContent=C.txt.reading;var fd=new FormData();fd.append("action","tb_meter_read_upload");fd.append("nonce",C.nonce);fd.append("meter_id",C.meter);fd.append("date",(document.getElementById("tbha-date")||{}).value||"");fd.append("photo",b,"zaehler.jpg");'
            . 'fetch(C.ajax,{method:"POST",body:fd,credentials:"same-origin"}).then(function(r){return r.json();}).then(function(j){if(j&&j.success&&j.data.value!==null&&j.data.value!==undefined){val.value=j.data.value_text||String(j.data.value).replace(".",",");out.className="tbha-sug"+(j.data.warning?" warn":"");out.innerHTML="<strong>"+C.txt.suggest+": "+val.value+"</strong><br>"+(j.data.warning||C.txt.check);val.focus();}else{out.className="tbha-err";out.textContent=(j&&j.data&&j.data.message)||C.txt.fail;}}).catch(function(){out.className="tbha-err";out.textContent=C.txt.fail;});});}'
            . 'inp.addEventListener("change",function(){use(inp.files[0]);});inp2.addEventListener("change",function(){use(inp2.files[0]);});})();</script>';
    }

    private static function styles() {
        return '<style>.tbha input[type=hidden],.tbha [hidden]{display:none!important}.tbha{--tbha-accent:#b01c2e;--tbha-accent2:#2271b1;max-width:640px;margin:0 auto;font-family:system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif;color:#1d2327;line-height:1.4}'
            . '.tbha-head{display:flex;align-items:center;gap:12px;border-bottom:2px solid var(--tbha-accent);padding:6px 0 10px;margin-bottom:14px}.tbha-head img{width:52px;height:52px;object-fit:contain}.tbha-club{font-size:.8em;text-transform:uppercase;letter-spacing:.06em;color:var(--tbha-accent)}.tbha-title{font-size:1.3em;font-weight:700}'
            . '.tbha-card{background:#fff;border:1px solid #dcdcde;border-radius:12px;padding:16px;margin:10px 0}.tbha-hello{font-size:1.1em}.tbha-h{font-size:1.25em;margin:14px 0 10px}'
            . '.tbha-tiles{display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:10px}.tbha-tile{display:flex;flex-direction:column;gap:4px;padding:16px;background:#fff;border:2px solid #dcdcde;border-radius:14px;text-decoration:none;color:inherit}.tbha-tile:hover,.tbha-tile:focus{border-color:var(--tbha-accent)}.tbha-tile .i{font-size:1.8em}.tbha-tile .l{font-weight:700;font-size:1.05em}.tbha-tile .s{font-size:.85em;color:#50575e}.tbha-tile.done{background:#f0f6f0;border-color:#a7d3a7}'
            . '.tbha-btn{display:block;width:100%;box-sizing:border-box;text-align:center;padding:14px;margin:10px 0;border:0;border-radius:12px;background:var(--tbha-accent);color:#fff;font-size:1.1em;font-weight:700;cursor:pointer}.tbha-btn2{background:var(--tbha-accent2)}'
            . '.tbha-input{width:100%;box-sizing:border-box;font-size:1.6em;padding:10px 12px;border:2px solid #8c8f94;border-radius:10px;text-align:center;letter-spacing:.04em}.tbha-step{display:flex;align-items:center;gap:8px;font-weight:700;margin:14px 0 6px}.tbha-step .n{display:inline-flex;width:26px;height:26px;border-radius:50%;background:#1d2327;color:#fff;align-items:center;justify-content:center;font-size:.85em}'
            . '#tbha-prev{max-width:100%;max-height:260px;border-radius:10px;margin:8px auto;display:block}.tbha-pick{display:block;text-align:center;cursor:pointer}.tbha-small{font-size:.9em;color:#50575e}.tbha-err{color:#b32d2e;font-weight:600}'
            . '.tbha-sug{background:#edf7ed;border:1px solid #a7d3a7;border-radius:10px;padding:10px;font-size:.95em}.tbha-sug.warn{background:#fcf0e3;border-color:#e6a65d}.tbha-ok{display:flex;gap:12px;align-items:center;background:#edf7ed;border:2px solid #68b368;border-radius:14px;padding:14px;font-size:1.1em}.tbha-ok>:first-child{font-size:2em}'
            . '.tbha-back{display:inline-block;margin:4px 0;text-decoration:none}.tbha-more{margin:8px 0}.tbha-more input{font-size:1em;padding:6px;width:100%;box-sizing:border-box}'
            . '.tbha-foot{display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-top:24px;padding-top:10px;border-top:1px solid #dcdcde;font-size:.9em}.tbha-link{background:none;border:0;color:var(--tbha-accent2);text-decoration:underline;cursor:pointer;font-size:1em;padding:0}'
            . '.tbha form#loginform p{margin:0 0 12px}.tbha form#loginform input[type=text],.tbha form#loginform input[type=password]{width:100%;box-sizing:border-box;font-size:1.1em;padding:10px;border:2px solid #8c8f94;border-radius:10px}.tbha form#loginform .button-primary{width:100%;padding:12px;border:0;border-radius:12px;background:var(--tbha-accent);color:#fff;font-size:1.1em;font-weight:700}'
            // Einfach & groß: größere Schrift, eine Spalte, große Kacheln
            . '.tbha-simple{font-size:20px}.tbha-simple .tbha-tiles{grid-template-columns:1fr}.tbha-simple .tbha-tile{flex-direction:row;align-items:center;gap:14px;padding:20px}.tbha-simple .tbha-tile .i{font-size:2.2em}.tbha-simple .tbha-tile .s{display:block}.tbha-simple .tbha-tile>span.l{flex:1}.tbha-simple .tbha-btn{padding:18px;font-size:1.2em}.tbha-simple .tbha-input{font-size:2em}'
            . '.tbha-btn3{background:#f0f0f1;color:#1d2327;border:2px solid #c3c4c7}.tbha-text,.tbha-sel{width:100%;box-sizing:border-box;font-size:1em;padding:10px;border:2px solid #8c8f94;border-radius:10px;margin:4px 0;font-family:inherit}'
            . '.tbha-danger{display:flex;gap:8px;align-items:center;background:#fcf0f1;border:1px solid #f0b0b6;border-radius:10px;padding:10px;margin:8px 0}.tbha-thumbs{display:flex;gap:8px;flex-wrap:wrap;margin:6px 0}.tbha-thumbs img{width:90px;height:90px;object-fit:cover;border-radius:8px}'
            . '.tbha-tile.urgent{border-color:#d63638;background:#fcf0f1}.tbha-badge{display:inline-block;background:#1d2327;color:#fff;border-radius:20px;padding:2px 12px;font-size:.9em}.tbha-done summary{list-style:none}.tbha-done summary::-webkit-details-marker{display:none}'
            . '.tbha-normal{font-size:16px}'
            // Design der Webseite: Schrift und Farben von Elementor (Globale Farben/Schriften) bzw. vom Theme übernehmen
            . '.tbha-site{font-family:inherit;color:inherit;--tbha-accent:var(--e-global-color-primary,var(--wp--preset--color--primary,#b01c2e));--tbha-accent2:var(--e-global-color-accent,var(--e-global-color-secondary,var(--wp--preset--color--secondary,#2271b1)))}.tbha-site .tbha-tile,.tbha-site .tbha-card{color:inherit}.tbha-site .tbha-btn,.tbha-site .tbha-text,.tbha-site .tbha-input,.tbha-site .tbha-sel{font-family:inherit}</style>' . TB_Toast::frontend_script();
    }

    // ── Seite anlegen ─────────────────────────────────────────────────

    /** Seite mit dem Shortcode anlegen oder Titel/Adresse der vorhandenen ändern. Gibt die Seiten-ID oder WP_Error zurück. */
    public static function save_page( $title, $slug, $template = null ) {
        $title = trim( sanitize_text_field( $title ) ) ?: __( 'Helfer', 'club-manager' );
        $slug = sanitize_title( $slug ?: $title );
        $id = self::page_id();
        $data = [ 'post_title' => $title, 'post_name' => $slug, 'post_status' => 'publish', 'post_type' => 'page', 'comment_status' => 'closed', 'ping_status' => 'closed' ];
        if ( $id && get_post( $id ) ) {
            $data['ID'] = $id;
            $content = (string) get_post_field( 'post_content', $id );
            if ( strpos( $content, '[club_helper' ) === false && strpos( $content, '[tennis_helfer' ) === false ) $data['post_content'] = $content . "\n[club_helper]";
            $r = wp_update_post( $data, true );
        } else {
            $data['post_content'] = '[club_helper]';
            $r = wp_insert_post( $data, true );
        }
        if ( is_wp_error( $r ) ) return $r;
        if ( $template !== null ) {   // Seitenvorlage (z. B. „Elementor Volle Breite“); nur bekannte Vorlagen
            $tpl = sanitize_text_field( $template );
            $known = array_keys( wp_get_theme()->get_page_templates( get_post( $r ), 'page' ) );
            update_post_meta( (int) $r, '_wp_page_template', in_array( $tpl, $known, true ) ? $tpl : 'default' );
        }
        TB_Database::update_setting( 'helper_page_id', (string) (int) $r );
        return (int) $r;
    }
}
