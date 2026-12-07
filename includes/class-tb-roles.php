<?php
/**
 * TB_Roles – WordPress-Benutzerrollen & Capabilities für das Buchungssystem
 *
 * Drei Stufen:
 *
 *  'tb_member' (Vereinsmitglied)
 *    - Kann sich einloggen, Frontend nutzen, eigene Buchungen verwalten
 *    - Kein Zugriff aufs WP-Backend (außer eigenes Profil)
 *
 *  'tb_helper' (Vereinshelfer, z.B. Trainer/Kassenwart)
 *    - Eingeschränkter Backend-Zugriff: nur Club-Manager-Menü
 *    - Capabilities granular zuweisbar (Buchungen verwalten, Mitglieder
 *      einsehen, Beiträge abhaken …) – siehe HELPER_CAPS
 *    - Sieht NICHT: WordPress-Kernbereiche (Beiträge, Plugins, Design, Nutzer)
 *
 *  'administrator' (WordPress-Standard)
 *    - Voller Zugriff auf alles, inkl. sensibler Daten (IBAN, Beiträge,
 *      Einstellungen mit API-Keys)
 *
 * Sensible Unterbereiche (Beiträge/SEPA, Einstellungen, Mitglieder-IBAN)
 * sind zusätzlich über eine eigene Capability 'tb_manage_sensitive'
 * geschützt, die NUR administrator besitzt – auch tb_helper mit
 * vollen Rechten sieht diese Bereiche nicht.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

class TB_Roles {

    /**
     * Capabilities, die einem Helfer granular zugewiesen werden können.
     * Werden als WordPress-Capabilities auf die Rolle 'tb_helper' gemappt.
     */
    const HELPER_CAPS = [
        'tb_view_bookings'     => 'Buchungen einsehen',
        'tb_manage_bookings'   => 'Buchungen bearbeiten/stornieren',
        'tb_manage_own_recurring' => 'Eigene wiederkehrende Buchungen anlegen/bearbeiten (fremde nur ansehen)',
        'tb_view_members'      => 'Mitgliederliste einsehen (ohne IBAN)',
        'tb_manage_members'    => 'Mitglieder bearbeiten/anlegen',
        'tb_view_reports'      => 'Berichte einsehen',
        'tb_view_fees'         => 'Beiträge einsehen',
        'tb_confirm_payments'  => 'Zahlungen als bezahlt markieren',
        'tb_manage_work_hours' => 'Arbeitsstunden erfassen',
        'tb_approve_members'   => 'Beitrittsanträge freigeben',
        'tb_manage_meters'     => 'Zählerstände erfassen und ansehen',
        'tb_manage_defects'    => 'Mängel bearbeiten (Status, Zuständigkeit, Notizen)',
        'tb_manage_inventory'  => 'Inventar pflegen und verleihen',
        'tb_manage_minutes'    => 'Protokolle schreiben und freigeben',
        'tb_manage_documents'  => 'Vereinsdokumente pflegen und freigeben',
        'tb_send_emails'       => 'E-Mail an Mitglieder senden',
        'tb_manage_finance'    => 'Finanzen: Kontoauszug, Kassenbuch, Kassenprüfung (Kassierer)',
        'tb_manage_events'     => 'Veranstaltungen verwalten: anlegen, einladen, Teilnehmer, Anwesenheit',
        'tb_manage_tab'        => 'Getränke & Verzehr verwalten: Artikel, Verzehr, Abrechnung',
        'tb_view_finance'      => 'Finanzen nur ansehen: Kassenbuch und Belege lesen, Prüfformular ausfüllen (Kassenprüfer)',
    ];

    /**
     * Diese Capability ist IMMER nur Administratoren vorbehalten,
     * unabhängig davon was einem Helfer sonst zugewiesen wurde.
     */
    const SENSITIVE_CAP = 'tb_manage_sensitive'; // IBAN, SEPA-Export, Plugin-Einstellungen, API-Keys

    public static function register() {
        self::register_member_role();
        self::register_helper_role();
        self::grant_admin_caps();

        add_action( 'wp_login', [ __CLASS__, 'redirect_member_after_login' ], 10, 2 );
        add_filter( 'login_redirect', [ __CLASS__, 'login_redirect' ], 10, 3 );
        add_action( 'after_setup_theme', [ __CLASS__, 'hide_admin_bar_for_members' ] );
        add_action( 'admin_init', [ __CLASS__, 'block_backend_for_members' ] );
        add_action( 'admin_menu', [ __CLASS__, 'filter_menu_for_helpers' ], 999 );
    }

    // ── Rolle: Vereinsmitglied ──────────────────────────────────────

    private static function register_member_role() {
        if ( ! get_role('tb_member') ) {
            add_role( 'tb_member', __('Vereinsmitglied', 'club-manager'), [
                'read' => true, // Nur Lesen – kein Backend
            ] );
        }
    }

    // ── Rolle: Vereinshelfer (granulare Backend-Rechte) ──────────────

    private static function register_helper_role() {
        // WICHTIG: Der Rolle selbst werden hier bewusst KEINE granularen
        // Helfer-Capabilities gewährt (nur 'read') – die einzelnen Rechte
        // (tb_view_members, tb_manage_bookings, …) werden ausschließlich
        // pro Nutzer in save_helper() über add_cap()/remove_cap() gesetzt.
        // Grund: WordPress' Capability-Modell bildet die effektiven Rechte
        // eines Nutzers als Vereinigung aus Rollen-Capabilities UND
        // individuellen Nutzer-Capabilities. Ein remove_cap() beim
        // einzelnen Nutzer löscht nur dessen eigenen Override-Eintrag –
        // ein von der ROLLE selbst gewährtes Recht bleibt dadurch
        // weiterhin aktiv, egal was beim Nutzer entfernt wurde. Würde die
        // Rolle hier (wie zuvor) alle Caps standardmäßig gewähren, ließe
        // sich einem einzelnen Helfer praktisch KEIN Recht mehr entziehen.
        $caps = [ 'read' => true ];

        if ( ! get_role('tb_helper') ) {
            add_role( 'tb_helper', __('Vereinshelfer', 'club-manager'), $caps );
        } else {
            // Falls die Rolle aus einer älteren Plugin-Version noch die
            // granularen Caps am Rollen-Level trägt (der eigentliche Bug),
            // hier bereinigen, damit individuelle Einschränkungen pro
            // Helfer wieder greifen.
            $role = get_role('tb_helper');
            foreach ( array_keys(self::HELPER_CAPS) as $cap ) {
                if ( $role->has_cap($cap) ) $role->remove_cap($cap);
            }
            if ( ! $role->has_cap('read') ) $role->add_cap('read');
        }
    }

    /**
     * Administratoren bekommen automatisch ALLE Tennis-Capabilities,
     * inklusive der sensiblen. Läuft bei jedem Request (günstig, da
     * WP Capabilities cached) damit neue Caps nach Updates sofort da sind.
     */
    private static function grant_admin_caps() {
        $admin = get_role('administrator');
        if ( ! $admin ) return;
        foreach ( array_keys(self::HELPER_CAPS) as $cap ) {
            if ( ! $admin->has_cap($cap) ) $admin->add_cap($cap);
        }
        if ( ! $admin->has_cap(self::SENSITIVE_CAP) ) {
            $admin->add_cap(self::SENSITIVE_CAP);
        }
    }

    // ── Login-Verhalten für Mitglieder ───────────────────────────────

    public static function login_redirect( $redirect_to, $requested_redirect_to, $user ) {
        if ( is_wp_error($user) ) return $redirect_to;
        if ( self::to_helper_area( $requested_redirect_to ) ) return $requested_redirect_to;   // Anmeldung über den Helfer-Bereich: dorthin zurück
        if ( $user instanceof WP_User && in_array('tb_member', (array)$user->roles, true) ) {
            $booking_page = get_option('tb_booking_page_id');
            return $booking_page ? get_permalink($booking_page) : home_url('/');
        }
        return $redirect_to;
    }

    /** Ziel ist der Helfer-Bereich? (dann nicht auf die Buchungsseite umleiten) */
    public static function to_helper_area( $url ) {
        if ( ! class_exists( 'TB_Helper_Area' ) || ! TB_Helper_Area::active() || ! ( $hp = TB_Helper_Area::page_url() ) || ! $url ) return false;
        return strpos( (string) $url, untrailingslashit( $hp ) ) === 0;
    }

    public static function redirect_member_after_login( $user_login, $user ) {
        if ( self::to_helper_area( wp_unslash( $_REQUEST['redirect_to'] ?? '' ) ) ) return;
        if ( in_array('tb_member', (array)$user->roles, true) ) {
            $booking_page = get_option('tb_booking_page_id');
            $url = $booking_page ? get_permalink($booking_page) : home_url('/');
            wp_safe_redirect($url);
            exit;
        }
    }

    public static function hide_admin_bar_for_members() {
        if ( ! is_user_logged_in() ) return;
        $user = wp_get_current_user();
        if ( in_array('tb_member', (array)$user->roles, true) ) {
            show_admin_bar(false);
        }
    }

    public static function block_backend_for_members() {
        if ( ! is_user_logged_in() ) return;
        if ( wp_doing_ajax() ) return;

        $user = wp_get_current_user();
        if ( ! in_array('tb_member', (array)$user->roles, true) ) return;

        // admin-post.php: Formulare von Mitgliederbereich und Helfer-Bereich senden dorthin (jede Aktion prüft
        // selbst Sicherheitsschlüssel und Berechtigung); Backend-Seiten bleiben für Mitglieder gesperrt.
        $allowed = [ 'profile.php', 'admin-ajax.php', 'admin-post.php' ];
        $current = basename($_SERVER['PHP_SELF'] ?? '');
        if ( ! in_array($current, $allowed, true) ) {
            wp_safe_redirect( home_url('/') );
            exit;
        }
    }

    // ── Backend-Menü für Helfer filtern ──────────────────────────────

    /**
     * Entfernt Untermenüs, für die der aktuelle Helfer keine Capability hat,
     * und versteckt komplett sensible Bereiche (Einstellungen mit API-Keys,
     * Beiträge mit IBAN/SEPA) wenn der User kein Administrator ist.
     */
    public static function filter_menu_for_helpers() {
        $user = wp_get_current_user();
        if ( in_array('administrator', (array)$user->roles, true) ) return; // Admin sieht alles
        if ( ! in_array('tb_helper', (array)$user->roles, true) ) return;   // betrifft nur Helfer

        global $submenu;
        if ( empty($submenu['tennis-booking']) ) return;

        // Slug → benötigte Capability (sensible Bereiche IMMER blockieren für Helfer).
        // Ein Array bedeutet: irgendeine der genannten Capabilities reicht.
        $page_caps = [
            'tennis-booking'          => 'tb_view_bookings',
            'tennis-recurring'        => ['tb_manage_bookings', 'tb_manage_own_recurring', 'tb_view_bookings'],
            'tennis-courts'           => null,                 // Admin-only (Ressourcen anlegen)
            'tennis-blocked'          => 'tb_manage_bookings',
            'tennis-members'          => 'tb_view_members',
            'tennis-fees'             => null,                 // Admin-only (SEPA/IBAN)
            'tennis-reports'          => 'tb_view_reports',
            'tennis-board-report'     => 'tb_view_reports',
            'tennis-utilization'      => 'tb_view_reports',
            'tennis-dashboard'        => ['tb_view_bookings', 'tb_view_members', 'tb_manage_members', 'tb_approve_members', 'tb_manage_defects', 'tb_manage_inventory'],
            'tennis-audit'            => null,                 // Admin-only
            'tennis-donations'        => null,                 // Admin-only
            'tennis-events'           => ['tb_manage_events'],       // Veranstaltungen (nur wenn Modul aktiv)
            'tennis-tab'              => ['tb_manage_tab'],          // Getränke & Verzehr (nur wenn Modul aktiv)
            'tennis-payouts'          => ['tb_manage_finance'],      // Auszahlungen (nur wenn Modul aktiv)
            'tennis-tasks'            => ['tb_manage_work_hours'],   // Aufgaben (nur wenn Modul aktiv)
            'tennis-shifts'           => ['tb_manage_work_hours'],   // Dienstpläne (nur wenn Modul aktiv)
            'tennis-treasurer'        => ['tb_manage_finance','tb_view_finance'],// Kassierer-Start, Jahresablauf, Assistent
            'tennis-budget'           => ['tb_manage_finance','tb_view_finance'],// Wirtschaftsplan (nur wenn Modul aktiv)
            'tennis-bank'             => ['tb_manage_finance','tb_view_finance'],// Kontoauszug, Kassenbuch (Kassierer)
            'tennis-cash-audit'       => ['tb_manage_finance','tb_view_finance'],// Kassenprüfung (Kassierer)
            'tennis-open-bookings'    => 'tb_confirm_payments',// Offene Buchungen als bezahlt markieren
            'tennis-bsb'              => null,                 // Admin-only (BSB-Bestandserhebung)
            'tennis-requests'         => ['tb_manage_members', 'tb_manage_work_hours'],   // Anträge aus dem Mitgliederbereich
            'tennis-portal'           => null,                 // Admin-only (Einstellungen Mitgliederbereich)
            'tennis-meters'           => ['tb_manage_meters'],   // Zählerstände (nur wenn Modul aktiv)
            'tennis-defects'          => ['tb_manage_defects'],  // Mängel (nur wenn Modul aktiv)
            'tennis-inventory'        => ['tb_manage_inventory'],// Inventar (nur wenn Modul aktiv)
            'tennis-minutes'          => ['tb_manage_minutes'],  // Protokolle (nur wenn Modul aktiv)
            'tennis-documents'        => ['tb_manage_documents'],// Vereinsdokumente (nur wenn Modul aktiv)
            'tennis-setup'            => null,                 // Einrichtungsassistent (Admin-only)
            'tennis-modules'          => null,                 // Admin-only
            'tennis-status'           => null,                 // Admin-only
            'tennis-import'           => null,                 // Admin-only
            'tennis-email'            => 'tb_send_emails',
            'tennis-booking-settings' => null,                 // Admin-only (API-Keys)
            'tennis-help'             => '*',                  // Hilfe & Handbuch: für alle Helfer
        ];

        foreach ( $submenu['tennis-booking'] as $i => $item ) {
            $slug = $item[2] ?? '';
            $needed_cap = $page_caps[$slug] ?? null;

            if ( $needed_cap === '*' ) continue;   // für alle Helfer sichtbar
            // null = Admin-only → für Helfer immer entfernen
            if ( $needed_cap === null ) {
                unset( $submenu['tennis-booking'][$i] );
                continue;
            }
            $needed_caps = (array) $needed_cap;
            $allowed = false;
            foreach ( $needed_caps as $cap ) {
                if ( self::user_can($cap) ) { $allowed = true; break; }
            }
            if ( ! $allowed ) {
                unset( $submenu['tennis-booking'][$i] );
            }
        }
    }

    /**
     * Robuste, von WordPress' nativem Capability-System UNABHÄNGIGE
     * Rechteprüfung für Helfer. Grund: Auf manchen Hosting-Umgebungen
     * (vermutlich Persistent-Object-Cache oder Konflikt mit einem
     * Sicherheits-Plugin) verhielten sich current_user_can()-Abfragen für
     * unsere eigenen tb_*-Capabilities unzuverlässig – ein Helfer konnte
     * trotz korrekt gespeicherter, angehakter Rechte weiterhin "Keine
     * Berechtigung" erhalten. Diese Methode liest die tatsächlich
     * gespeicherten Rechte direkt und frisch aus einem eigenen
     * Nutzer-Meta-Array (tb_helper_permissions), statt sich auf
     * WordPress' unter Umständen zwischengespeicherte Capability-
     * Berechnung zu verlassen.
     */
    /**
     * Liefert eine Diagnose-Zeile mit exakt den Daten, die user_can() gerade
     * für den aktuellen Request ausgewertet hat – zum direkten Einbetten in
     * die "Keine Berechtigung"-Meldung, damit der nächste Fehlschlag sofort
     * die entscheidenden Rohdaten mitliefert, statt weiter raten zu müssen.
     */
    public static function debug_string( $capability ) {
        $user_id = get_current_user_id();
        global $wpdb;
        $raw_caps = $wpdb->get_var( $wpdb->prepare(
            "SELECT meta_value FROM {$wpdb->usermeta} WHERE user_id = %d AND meta_key = %s",
            $user_id, $wpdb->prefix . 'capabilities'
        ) );
        $roles = [];
        if ( $raw_caps ) {
            $caps_array = @unserialize( $raw_caps );
            if ( is_array($caps_array) ) $roles = array_keys( array_filter($caps_array) );
        }
        $raw_perms = $wpdb->get_var( $wpdb->prepare(
            "SELECT meta_value FROM {$wpdb->usermeta} WHERE user_id = %d AND meta_key = 'tb_helper_permissions'",
            $user_id
        ) );
        $perms = $raw_perms ? @unserialize( $raw_perms ) : [];
        $user  = get_userdata( $user_id );

        return sprintf(
            'User-ID: %d | Login: %s | Rollen (roh aus DB): %s | Benötigtes Recht: %s | Rechte-Array (roh aus DB): %s | is_user_logged_in(): %s',
            $user_id,
            $user ? $user->user_login : '(nicht gefunden)',
            $roles ? implode(',', $roles) : '(leer)',
            $capability,
            is_array($perms) ? implode(',', $perms) : '(kein Array: ' . var_export($perms, true) . ')',
            is_user_logged_in() ? 'true' : 'false'
        );
    }

    /**
     * Liefert die Liste der Mitglieds-Kategorien, auf die ein Helfer bei
     * "Mitgliederliste einsehen"/"Mitglieder bearbeiten" beschränkt ist
     * (z.B. nur Kinder/Jugendliche, um dort die zweite E-Mail-Adresse zu
     * pflegen). Leeres Array = keine Einschränkung (voller Zugriff).
     * Administratoren sind nie eingeschränkt.
     */
    public static function get_helper_member_categories( $user_id = null ) {
        $user_id = $user_id ?: get_current_user_id();
        if ( ! $user_id ) return [];

        global $wpdb;
        $raw_caps = $wpdb->get_var( $wpdb->prepare(
            "SELECT meta_value FROM {$wpdb->usermeta} WHERE user_id = %d AND meta_key = %s",
            $user_id, $wpdb->prefix . 'capabilities'
        ) );
        $roles = [];
        if ( $raw_caps ) {
            $caps_array = @unserialize( $raw_caps );
            if ( is_array($caps_array) ) $roles = array_keys( array_filter($caps_array) );
        }
        if ( in_array('administrator', $roles, true) ) return [];
        if ( ! in_array('tb_helper', $roles, true) ) return [];

        $raw = $wpdb->get_var( $wpdb->prepare(
            "SELECT meta_value FROM {$wpdb->usermeta} WHERE user_id = %d AND meta_key = 'tb_helper_member_categories'",
            $user_id
        ) );
        $ids = $raw ? @unserialize( $raw ) : [];
        return is_array($ids) ? array_map('intval', $ids) : [];
    }

    public static function user_can( $capability ) {
        $user_id = get_current_user_id();
        if ( ! $user_id ) return false;

        global $wpdb;

        // Administrator-Prüfung ebenfalls direkt aus der DB, statt über
        // wp_get_current_user()/current_user_can() – aus demselben Grund
        // wie unten: WP_User-Objekte werden intern über get_user_meta()
        // aufgebaut, was auf manchen Hosting-Umgebungen (vermutlich ein
        // Objekt-Cache, der nicht zwischen PHP-Prozessen geteilt wird, z.B.
        // APCu statt Redis/Memcached) veraltete Rollen-Daten liefern kann –
        // ein Speichervorgang in einem PHP-Prozess wird dann nicht
        // zuverlässig für einen ANDEREN Prozess (z.B. den einer anderen
        // Nutzer-Sitzung) sichtbar. Direkte, ungecachte DB-Abfrage umgeht
        // dieses Problem vollständig.
        $raw_caps = $wpdb->get_var( $wpdb->prepare(
            "SELECT meta_value FROM {$wpdb->usermeta} WHERE user_id = %d AND meta_key = %s",
            $user_id, $wpdb->prefix . 'capabilities'
        ) );
        $roles = [];
        if ( $raw_caps ) {
            $caps_array = @unserialize( $raw_caps );
            if ( is_array($caps_array) ) $roles = array_keys( array_filter($caps_array) );
        }

        if ( in_array('administrator', $roles, true) ) return true;
        if ( ! in_array('tb_helper', $roles, true) ) return false;

        $raw_perms = $wpdb->get_var( $wpdb->prepare(
            "SELECT meta_value FROM {$wpdb->usermeta} WHERE user_id = %d AND meta_key = 'tb_helper_permissions'",
            $user_id
        ) );
        $perms = $raw_perms ? @unserialize( $raw_perms ) : [];
        $perms = is_array($perms) ? $perms : [];

        return in_array( $capability, $perms, true );
    }

    /**
     * Zentrale Prüfung: darf der aktuelle User eine bestimmte Tennis-Aktion ausführen?
     * Administratoren dürfen immer alles. Helfer nur mit passender Capability.
     * Für sensible Aktionen (IBAN, SEPA, Settings) ist zusätzlich SENSITIVE_CAP nötig.
     */
    public static function can( $capability, $sensitive = false ) {
        if ( current_user_can('administrator') ) return true;
        if ( $sensitive ) return false; // nur Administratoren dürfen sensible Aktionen
        return self::user_can( $capability );
    }

    public static function remove() {
        remove_role('tb_member');
        remove_role('tb_helper');
    }
}
