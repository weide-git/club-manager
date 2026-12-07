<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Übersichtliches Menü: Statt aller Club-Manager-Seiten untereinander steht im Menü je Gruppe ein Eintrag; die Seiten
 * einer Gruppe erscheinen oben als Reiter. Die Seiten selbst bleiben unverändert unter ihrer bisherigen Adresse
 * (admin.php?page=…) erreichbar – Links, Lesezeichen und Formulare funktionieren weiter. Läuft nach dem Menüfilter für
 * Helfer: Jeder sieht nur Gruppen und Reiter, die er nutzen darf.
 */
class TB_Menu {

    /** Gruppe => [ Menüname, Seiten in Reiter-Reihenfolge ] */
    public static function groups() {
        return [
            'overview' => [ __( '🏠 Übersicht', 'club-manager' ), [ 'tennis-dashboard' ] ],
            'booking'  => [ __( '🎾 Buchungen', 'club-manager' ), [ 'tennis-booking', 'tennis-recurring', 'tennis-blocked', 'tennis-courts', 'tennis-booking-extras' ] ],
            'members'  => [ __( '👥 Mitglieder', 'club-manager' ), [ 'tennis-members', 'tennis-requests', 'tennis-join-archive', 'tennis-reminders', 'tennis-shifts', 'tennis-events', 'tennis-tasks', 'tennis-duplicates', 'tennis-import', 'tennis-portal', 'tennis-member-settings' ] ],
            'email'    => [ __( '✉️ E-Mail', 'club-manager' ), [ 'tennis-email' ] ],
            'finance'  => [ __( '💶 Finanzen', 'club-manager' ), [ 'tennis-treasurer', 'tennis-fees', 'tennis-tab', 'tennis-donations', 'tennis-open-bookings', 'tennis-bank', 'tennis-payouts', 'tennis-budget', 'tennis-cash-audit' ] ],
            'reports'  => [ __( '📊 Auswertungen', 'club-manager' ), [ 'tennis-reports', 'tennis-board-report', 'tennis-utilization', 'tennis-bsb' ] ],
            'facility' => [ __( '🛠 Anlage & Geräte', 'club-manager' ), [ 'tennis-defects', 'tennis-inventory', 'tennis-meters' ] ],
            'docs'     => [ __( '📄 Protokolle & Dokumente', 'club-manager' ), [ 'tennis-minutes', 'tennis-documents' ] ],
            'admin'    => [ __( '⚙️ Verwaltung', 'club-manager' ), [ 'tennis-booking-settings', 'tennis-setup', 'tennis-modules', 'tennis-helpers', 'tennis-login-security', 'tennis-helper-area', 'tennis-status', 'tennis-audit' ] ],
            'help'     => [ __( '📖 Hilfe', 'club-manager' ), [ 'tennis-help' ] ],
        ];
    }

    /** Für diese Anfrage: sichtbare Seiten je Gruppe [ group => [ slug => Bezeichnung ] ] und Titel aller Seiten. */
    private static $visible = []; private static $titles = [];

    public static function init() {
        add_action( 'admin_menu', [ __CLASS__, 'organize' ], 1000 );
        add_action( 'all_admin_notices', [ __CLASS__, 'tabs' ], 1 );
        add_filter( 'submenu_file', [ __CLASS__, 'highlight' ], 10, 2 );
        add_filter( 'admin_title', [ __CLASS__, 'title' ], 10, 2 );
        add_action( 'admin_head', [ __CLASS__, 'css' ] );
        add_action( 'admin_footer', [ __CLASS__, 'ui_script' ] );
    }

    public static function group_of( $slug ) { foreach ( self::groups() as $g => [ , $slugs ] ) if ( in_array( $slug, $slugs, true ) ) return $g; return null; }

    /** Bezeichnung ohne Zähler-Blasen. */
    private static function clean( $label ) { return trim( wp_strip_all_tags( preg_replace( '#<span[^>]*class="[^"]*(awaiting-mod|update-plugins|count)[^"]*"[^>]*>.*?</span>(\s*</span>)?#s', '', (string) $label ) ) ); }

    public static function organize() {
        global $submenu;
        if ( empty( $submenu['tennis-booking'] ) ) return;
        $by = []; foreach ( $submenu['tennis-booking'] as $it ) { $by[ $it[2] ] = $it; self::$titles[ $it[2] ] = self::clean( $it[3] ?? $it[0] ) ?: self::clean( $it[0] ); }
        $ordered = []; $placed = [];
        foreach ( self::groups() as $g => [ $label, $slugs ] ) {
            $items = []; foreach ( $slugs as $s ) if ( isset( $by[ $s ] ) ) { $items[ $s ] = $by[ $s ]; $placed[ $s ] = true; }
            if ( ! $items ) continue;
            self::$visible[ $g ] = array_map( fn( $it ) => $it[0], $items );
            $first = reset( $items );
            // Zähler (z. B. offene Anträge) aus allen Seiten der Gruppe an den Gruppeneintrag hängen
            $badges = ''; foreach ( $items as $it ) if ( preg_match_all( '#<span[^>]*class="[^"]*(awaiting-mod|update-plugins)[^"]*"[^>]*>.*?</span>(\s*</span>)?#s', (string) $it[0], $mm ) ) $badges .= ' ' . implode( ' ', $mm[0] );
            $entry = $first; $entry[0] = count( $items ) > 1 || $g === 'help' ? $label . $badges : $first[0];
            $ordered[] = $entry;
            // Die übrigen Seiten der Gruppe bleiben registriert (sonst verweigert WordPress den Aufruf), werden aber
            // im Menü ausgeblendet – erreichbar über die Reiter und unter ihrer bisherigen Adresse.
            foreach ( array_slice( $items, 1 ) as $it ) { $it[4] = trim( ( $it[4] ?? '' ) . ' tb-menu-hidden' ); $ordered[] = $it; }
        }
        foreach ( $by as $s => $it ) if ( ! isset( $placed[ $s ] ) ) $ordered[] = $it;   // unbekannte Seiten nicht verlieren
        $submenu['tennis-booking'] = $ordered;
    }

    private static function current() { return sanitize_key( $_GET['page'] ?? '' ); }

    /** Im Menü die Gruppe markieren, wenn eine ihrer Seiten offen ist. */
    public static function highlight( $submenu_file, $parent_file ) {
        $p = self::current(); $g = self::group_of( $p );
        if ( $g && ! empty( self::$visible[ $g ] ) ) return array_key_first( self::$visible[ $g ] );
        return $submenu_file;
    }

    public static function title( $admin_title, $title ) {
        $p = self::current();
        if ( $title === '' && isset( self::$titles[ $p ] ) ) return self::$titles[ $p ] . $admin_title;
        return $admin_title;
    }

    /** Reiter der Gruppe oben auf der Seite. */
    public static function tabs() {
        $p = self::current(); $g = self::group_of( $p );
        if ( ! $g || empty( self::$visible[ $g ] ) || count( self::$visible[ $g ] ) < 2 ) return;
        echo '<nav class="nav-tab-wrapper tb-group-tabs" aria-label="' . esc_attr( self::clean( self::groups()[ $g ][0] ) ) . '"><span class="tb-group-name">' . esc_html( self::groups()[ $g ][0] ) . '</span>';
        foreach ( self::$visible[ $g ] as $s => $label ) {
            echo '<a class="nav-tab' . ( $s === $p ? ' nav-tab-active' : '' ) . '" href="' . esc_url( admin_url( 'admin.php?page=' . $s ) ) . '">' . wp_kses( $label, [ 'span' => [ 'class' => [] ] ] ) . '</a>';
        }
        echo '</nav>';
    }

    /** Knopf in der Seitenüberschrift, der ein eingeklapptes Anlegen-Formular öffnet: TB_Menu::new_button( 'id', 'Neuer Termin' ). */
    public static function new_button( $target, $label ) {
        return '<a href="#' . esc_attr( $target ) . '" class="page-title-action tb-new-btn" data-target="' . esc_attr( $target ) . '">＋ ' . esc_html( $label ) . '</a>';
    }

    /** Öffnet das Formular, scrollt hin und setzt den Cursor ins erste Feld (auch bei Direktlink #id). */
    public static function ui_script() {
        if ( strpos( self::current(), 'tennis-' ) !== 0 ) return;
        echo '<script>(function(){function openT(t){if(!t)return;if(t.tagName==="DETAILS")t.open=true;else t.hidden=false;}'
           . 'document.addEventListener("click",function(e){var a=e.target.closest(".tb-new-btn");if(!a)return;e.preventDefault();var t=document.getElementById(a.getAttribute("data-target"));if(!t)return;openT(t);t.scrollIntoView({behavior:"smooth",block:"start"});var f=t.querySelector("input:not([type=hidden]),select,textarea");if(f)setTimeout(function(){f.focus({preventScroll:true});},350);});'
           . 'var h=(location.hash||"").slice(1);if(h){var t=document.getElementById(h);if(t&&t.classList.contains("tb-new-form"))openT(t);}})();</script>';
    }

    public static function css() {
        if ( strpos( self::current(), 'tennis-' ) !== 0 ) { echo '<style>#adminmenu li.tb-menu-hidden{display:none!important}</style>'; return; }
        echo '<style>#adminmenu li.tb-menu-hidden{display:none!important}.tb-group-tabs{margin:14px 20px 0 2px;padding-top:0;display:flex;flex-wrap:wrap;align-items:flex-end;gap:2px}.tb-group-tabs .tb-group-name{font-weight:600;font-size:14px;margin:0 12px 6px 0;color:#1d2327}.tb-group-tabs .nav-tab{margin-left:0;font-size:13px;padding:5px 10px}.tb-group-tabs .awaiting-mod,.tb-group-tabs .update-plugins{display:inline-block;background:#d63638;color:#fff;border-radius:9px;font-size:11px;line-height:17px;min-width:17px;padding:0 5px;margin-left:4px;text-align:center}'
            . '@media (max-width:782px){.tb-group-tabs{margin:10px 10px 0 0}.tb-group-tabs .nav-tab{font-size:12px;padding:4px 8px}}</style>';
    }
}
