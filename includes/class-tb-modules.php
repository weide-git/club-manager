<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Module des Club Managers – jeder Bereich ist abschaltbar (Kern, Erweiterungen, Einzelfunktionen).
 *
 * - Abhängigkeiten: Ein Modul ist nur aktiv, wenn alle Module aus „requires“ aktiv sind.
 * - Einzelfunktionen mit eigenem Schalter (z. B. Warteliste) verwenden ihren bisherigen Einstellungsschlüssel,
 *   damit Seite „Module“ und Detailseite immer übereinstimmen.
 * - Abschalten löscht nie Daten, es blendet aus und stoppt Hintergrundaufgaben.
 * - Zentrale Sperre: Seiten, Formular-/Ajax-Aktionen und Shortcodes eines ausgeschalteten Moduls sind auch
 *   serverseitig gesperrt (nicht nur aus dem Menü entfernt).
 * - Bestehende Installationen behalten beim Update ihren Stand; Neuinstallationen starten mit allem aus und
 *   werden auf der Seite „Module“ einmal gefragt, wofür der Club Manager genutzt wird.
 */
class TB_Modules {

    /** Verzeichnis aller Module. group: core | ext | feature. setting: eigener Schlüssel (sonst module_<key>). */
    public static function registry() {
        return [
            // ── Kernbereiche ──
            'booking' => [ 'group' => 'core', 'label' => 'Platzbuchung', 'page' => 'tennis-booking',
                'desc' => 'Buchungskalender für Plätze und Ressourcen, Serien (Training), Sperrzeiten, öffentlicher Kalender, iCal und „Meine Buchungen“.' ],
            'members' => [ 'group' => 'core', 'label' => 'Mitgliederverwaltung', 'page' => 'tennis-members',
                'desc' => 'Mitgliederliste, Ein- und Austritte, Beitrittsformular, Kategorien, Jubiläen und Geburtstage, Dubletten, Import und Datenschutz-Funktionen.' ],
            'fees' => [ 'group' => 'core', 'label' => 'Beiträge & SEPA', 'requires' => [ 'members' ], 'page' => 'tennis-fees',
                'desc' => 'Jahresbeiträge erzeugen, als bezahlt markieren und per SEPA-Lastschrift einziehen.' ],
            'workhours' => [ 'group' => 'core', 'label' => 'Arbeitsstunden', 'requires' => [ 'members' ], 'page' => 'tennis-fees',
                'desc' => 'Soll und Ist der Arbeitsstunden je Mitglied, Abrechnung fehlender Stunden.' ],
            'email' => [ 'group' => 'core', 'label' => 'E-Mail an Mitglieder', 'requires' => [ 'members' ], 'page' => 'tennis-email',
                'desc' => 'Rundmails an alle oder ausgewählte Mitglieder, einzeln oder als BCC-Sammelversand, mit Archiv.' ],
            'reports' => [ 'group' => 'core', 'label' => 'Berichte (Statistiken)', 'requires' => [ 'members' ], 'page' => 'tennis-reports',
                'desc' => 'Altersstruktur, Geschlechter, Ein- und Austritte mit Gründen, eigene Auswertungen.' ],
            'board_report' => [ 'group' => 'core', 'label' => 'Vorstandsbericht', 'page' => 'tennis-board-report',
                'desc' => 'Bericht für Vorstand und Mitgliederversammlung, druckbar und optional regelmäßig per E-Mail. Zeigt nur die Bereiche eingeschalteter Module.' ],
            'utilization' => [ 'group' => 'core', 'label' => 'Platzauslastung', 'requires' => [ 'booking' ], 'page' => 'tennis-utilization',
                'desc' => 'Heatmap Wochentag × Uhrzeit, Auslastung je Platz, wer spielt, Spitzen- und Leerzeiten.' ],
            'donations' => [ 'group' => 'core', 'label' => 'Spenden', 'page' => 'tennis-donations',
                'desc' => 'Geld-, Sach- und Aufwandsspenden mit Zuwendungsbestätigungen und Ehrenamtspauschale.' ],
            'display' => [ 'group' => 'core', 'label' => 'Display / Kiosk-Ansicht', 'requires' => [ 'booking' ],
                'desc' => 'Belegungsanzeige für einen Bildschirm im Clubhaus (Shortcode [club_display]).' ],
            // ── Erweiterungen ──
            'meters' => [ 'group' => 'ext', 'label' => 'Zählerstände', 'page' => 'tennis-meters',
                'desc' => 'Strom-, Wasser- und weitere Zähler ablesen, mit Foto als Beleg, KI-Auslesung, Verbrauchsauswertung und optionaler Schnittstelle für Home Assistant.' ],
            'defects' => [ 'group' => 'ext', 'label' => 'Mängelmeldung', 'page' => 'tennis-defects',
                'desc' => 'Mängel melden im Backend, optional im Mitgliederbereich und per QR-Code am Platz – mit Fotos, Status, Zuständigem und Verlauf.' ],
            'inventory' => [ 'group' => 'ext', 'label' => 'Inventarliste', 'page' => 'tennis-inventory',
                'desc' => 'Gegenstände mit Wert, Belegen, Prüfterminen und Ausleihe.' ],
            'minutes' => [ 'group' => 'ext', 'label' => 'Protokolle', 'page' => 'tennis-minutes',
                'desc' => 'Protokolle von Mitgliederversammlung und Vorstand mit Beschlüssen, Fassungen, Anlagen und Beschlusssammlung.' ],
            'documents' => [ 'group' => 'ext', 'label' => 'Vereinsdokumente', 'page' => 'tennis-documents',
                'desc' => 'Satzung und Ordnungen mit Fassungen, „gültig ab“ und Vergleich.' ],
            'bank' => [ 'group' => 'ext', 'label' => 'Kontoauszug-Import & Kassenbuch', 'requires' => [ 'members' ], 'page' => 'tennis-bank',
                'desc' => 'Kontoauszug (CSV, CAMT) und PayPal-Export importieren, Zahlungseingänge automatisch offenen Beiträgen, Arbeitsstunden und Platzbuchungen zuordnen, Nicht-Zuordenbares per Klick (z. B. als Spende) buchen. Kassenbuch mit Belegen, Jahresübersicht und Formular für die Kassenprüfung.' ],
            'shifts' => [ 'group' => 'ext', 'label' => 'Dienstpläne (Feste, Kirmes)', 'requires' => [ 'members' ], 'page' => 'tennis-shifts',
                'desc' => 'Dienste für Feste planen; Helfer tragen sich über einen Link ohne Anmeldung ein (wie Doodle). Mitglieder werden an der E-Mail erkannt, danach buchst du die Stunden als Arbeitsstunden.' ],
            'payouts' => [ 'group' => 'ext', 'label' => 'Auszahlungen (SEPA-Überweisung)', 'requires' => [ 'members' ], 'page' => 'tennis-payouts',
                'desc' => 'Erstattungen, Auslagenersatz oder Aufwandsentschädigungen erfassen und als SEPA-Überweisungsdatei (pain.001) für das Online-Banking erzeugen. Die Freigabe mit TAN bleibt bei der Bank. Braucht Vereins-IBAN und -Name aus den SEPA-Einstellungen.' ],
            'tasks' => [ 'group' => 'ext', 'label' => 'Aufgaben (To-do-Liste)', 'page' => 'tennis-tasks',
                'desc' => 'Einfache Aufgabenliste für den Vorstand: Titel, optional Notiz, Fälligkeit und Zuständige/r. Erledigtes lässt sich abhaken. Mit dem Helfer-Bereich können Helfer Aufgaben am Handy abhaken.' ],
            'ha_tasks' => [ 'group' => 'feature', 'label' => 'Helfer-Bereich: Aufgaben', 'requires' => [ 'helper_area', 'tasks' ], 'page' => 'tennis-helper-area',
                'desc' => 'Kachel „Aufgaben“ im Helfer-Bereich: angemeldete Helfer sehen die offenen Aufgaben und haken sie ab.' ],
            'events' => [ 'group' => 'ext', 'label' => 'Veranstaltungen', 'requires' => [ 'members' ], 'page' => 'tennis-events',
                'desc' => 'Feste und Termine mit Einladung per Mail (persönlicher Link zum Zu-/Absagen), Teilnehmerlimit mit Warteliste, optionaler öffentlicher Anmeldeseite, Erinnerung an die Zusagen, optionaler Teilnahmegebühr und Anwesenheitsliste.' ],
            'budget' => [ 'group' => 'ext', 'label' => 'Wirtschaftsplan', 'requires' => [ 'bank' ], 'page' => 'tennis-budget',
                'desc' => 'Planposten für Einnahmen und Ausgaben des Jahres (auch ohne Kontoauszug, z. B. Zuschüsse), Status geplant/beantragt/zugesagt, automatische Beitragsprognose; Buchungen lassen sich einem oder mehreren Posten zuordnen (Soll/Ist).' ],
            'tab' => [ 'group' => 'ext', 'label' => 'Getränke & Verzehr', 'requires' => [ 'members' ], 'page' => 'tennis-tab',
                'desc' => 'Artikel mit Preis (optional Gastpreis); Mitglieder buchen ihren Verzehr am Tresen über Link/QR ohne Anmeldung (optional mit PIN). Monatliche Sammelrechnung per Mail, Zahlung wird im Kontoauszug-Import zugeordnet.' ],
            'helper_area' => [ 'group' => 'ext', 'label' => 'Helfer-Bereich (Webseite)', 'page' => 'tennis-helper-area',
                'desc' => 'Eigene Seite auf der Webseite für Helfer am Handy: Anmeldung, große Kacheln, Ansicht „Einfach & groß“ je Person. Welche Aufgaben dort erscheinen, steht darunter bei den Einzelfunktionen „Helfer-Bereich: …“.' ],
            // ── Einzelfunktionen mit eigenem Schalter (bisheriger Einstellungsschlüssel) ──
            'ha_defects' => [ 'group' => 'feature', 'label' => 'Helfer-Bereich: Mängel bearbeiten', 'requires' => [ 'helper_area', 'defects' ], 'page' => 'tennis-helper-area',
                'desc' => 'Offene Mängel ansehen, neue erfassen, Status setzen, Notizen und Fotos ergänzen. Sichtbar für Helfer mit dem Recht „Mängel bearbeiten“.' ],
            'ha_report' => [ 'group' => 'feature', 'label' => 'Helfer-Bereich: Mangel melden (Mitglieder)', 'requires' => [ 'helper_area', 'defects' ], 'page' => 'tennis-helper-area',
                'desc' => 'Jedes angemeldete Mitglied kann im Helfer-Bereich einen Mangel mit Foto melden und den Stand seiner Meldungen sehen.' ],
            'ha_hours' => [ 'group' => 'feature', 'label' => 'Helfer-Bereich: Arbeitsstunden melden', 'requires' => [ 'helper_area', 'workhours' ], 'page' => 'tennis-helper-area',
                'desc' => 'Kachel „Arbeitsstunden“ im Helfer-Bereich: angemeldete Mitglieder melden Stunden (auch für mehrere Personen). Die Unabhängig vom Modul „ohne Anmeldung“; die Meldungsliste im Backend erscheint dann ebenfalls. Meldungen landen als „offen“ zur Bestätigung im Backend.' ],
            'ha_inventory' => [ 'group' => 'feature', 'label' => 'Helfer-Bereich: Inventar', 'requires' => [ 'helper_area', 'inventory' ], 'page' => 'tennis-helper-area',
                'desc' => 'Fällige Prüfungen eintragen, Gegenstände ausleihen und Rückgaben erfassen. Sichtbar für Helfer mit dem Recht „Inventar pflegen und verleihen“.' ],
            'ha_courts' => [ 'group' => 'feature', 'label' => 'Helfer-Bereich: Platzwart', 'requires' => [ 'helper_area', 'booking' ], 'page' => 'tennis-helper-area',
                'desc' => 'Belegung der Plätze für heute und die nächsten Tage; Sperrzeiten setzen (z. B. Platz nass) mit Anzeige betroffener Buchungen, Sperren aufheben. Sichtbar mit „Buchungen einsehen“, Sperren mit „Buchungen bearbeiten“.' ],
            'ha_meters' => [ 'group' => 'feature', 'label' => 'Helfer-Bereich: Zählerstände', 'requires' => [ 'helper_area', 'meters' ], 'page' => 'tennis-helper-area',
                'desc' => 'Zählerstände im Helfer-Bereich erfassen – Zähler antippen, Foto, KI-Vorschlag, speichern. Sichtbar für Helfer mit dem Recht „Zählerstände erfassen“.' ],
            'bsb' => [ 'group' => 'ext', 'label' => 'BSB-Bestandserhebung (Mitgliedermeldung)', 'requires' => [ 'members' ], 'page' => 'tennis-bsb',
                'desc' => 'Jährliche Mitgliedermeldung an den Badischen Sportbund Nord: Prüfbericht, Zahlen nach Jahrgang und Geschlecht und die fertige Excel-Datei zum Hochladen (Stichtag 01.01.). Unterstützt mehrere Abteilungen.' ],
            'inventory_ai' => [ 'group' => 'feature', 'label' => 'Inventar: Rechnung per KI auslesen', 'requires' => [ 'inventory' ], 'page' => 'tennis-inventory',
                'desc' => 'Rechnung (PDF oder Foto) hochladen, die KI schlägt die Positionen als Inventar-Gegenstände vor – prüfen, ändern, übernehmen; die Rechnung wird als Beleg angehängt. Nutzt den KI-Zugang aus Zählerstände → Einstellungen.' ],
            'bank_ai_receipts' => [ 'group' => 'feature', 'label' => 'Kassenbuch: Belege per KI auslesen', 'requires' => [ 'bank' ], 'page' => 'tennis-bank',
                'desc' => 'Beleg (Foto oder PDF) hochladen: Datum, Betrag, Aussteller, Steuersatz und Kategorie werden als Vorschlag ausgelesen – du prüfst und legst die Buchung an. Nutzt den KI-Zugang aus Zählerstände → Einstellungen (eigener Anbieter im Kassenbuch wählbar).' ],
            'bank_ai_link' => [ 'group' => 'feature', 'label' => 'Kassenbuch: Beleg und Abbuchung per KI verknüpfen', 'requires' => [ 'bank', 'bank_ai_receipts' ], 'page' => 'tennis-bank',
                'desc' => 'Zu einem ausgelesenen Beleg wird die passende Abbuchung im Kontoauszug vorgeschlagen (Betrag, Datum, Aussteller) – ein Klick hängt den Beleg an.' ],
            'bank_ai_unclear' => [ 'group' => 'feature', 'label' => 'Kassenbuch: Hinweise zu unklaren Zahlungseingängen per KI', 'requires' => [ 'bank' ], 'page' => 'tennis-bank',
                'desc' => 'Bei Zahlungseingängen, die die festen Regeln nicht zuordnen können, erscheint ein Hinweis mit Begründung (z. B. wer gemeint sein könnte). Es wird nichts gebucht. Dafür werden Name und Verwendungszweck an den KI-Anbieter gesendet.' ],
            'bank_ai_category' => [ 'group' => 'feature', 'label' => 'Kassenbuch: Kategorie-Vorschläge per KI', 'requires' => [ 'bank' ], 'page' => 'tennis-bank',
                'desc' => 'Für nicht zugeordnete Buchungen schlägt die KI eine Kategorie vor, gelernt aus deinen bisherigen Buchungen. Vorschläge sind nie „sicher“ und werden nie automatisch gebucht.' ],
            'inbox_blog' => [ 'group' => 'feature', 'label' => 'Posteingang: Mail als Blogbeitrag übernehmen', 'requires' => [ 'inbox' ], 'page' => 'tennis-email',
                'desc' => 'Neben jeder Mail im Posteingang erscheint „Als Blogbeitrag“: Titel, Text und Bilder prüfen, dann als Entwurf speichern oder per Klick veröffentlichen. Es wird nie automatisch veröffentlicht.' ],
            'inbox_blog_ai' => [ 'group' => 'feature', 'label' => 'Blogbeitrag: Text per KI überarbeiten', 'requires' => [ 'inbox_blog' ], 'page' => 'tennis-email',
                'desc' => 'Auf Wunsch macht die KI aus dem Mailtext einen lesbaren Beitrag mit Titel und Kurztext. Nur ein Vorschlag, den du vor dem Speichern prüfst und änderst. Der Mailtext (ohne Bilder) wird an den KI-Anbieter gesendet – für Vertrauliches einen eigenen Server wählen.' ],
            'wh_public' => [ 'group' => 'feature', 'label' => 'Arbeitsstunden melden ohne Anmeldung (Webseite)', 'requires' => [ 'workhours' ], 'page' => 'tennis-fees',
                'desc' => 'Formular auf der Webseite (Shortcode [club_hours]): Helfer melden Stunden mit Vor- und Nachnamen, auch für mehrere Personen auf einmal. Im Backend stehen die Meldungen auf „offen“; der Vorstand ordnet sie (mit Namensvorschlag) einem Mitglied zu und bestätigt.' ],
            'portal' => [ 'group' => 'feature', 'label' => 'Mitgliederbereich', 'requires' => [ 'members' ], 'setting' => 'portal_enabled', 'page' => 'tennis-portal',
                'desc' => 'Geschützter Bereich für Mitglieder auf der Webseite (Daten ändern, Arbeitsstunden melden …). Einzelne Funktionen auf der Detailseite.' ],
            'waitlist' => [ 'group' => 'feature', 'label' => 'Warteliste', 'requires' => [ 'booking' ], 'setting' => 'waitlist_enabled', 'page' => 'tennis-booking-extras',
                'desc' => 'Belegte Termine anklickbar; wird ein Platz frei, bekommt der Erste auf der Liste Bescheid.' ],
            'booking_reminder' => [ 'group' => 'feature', 'label' => 'Buchungs-Erinnerung', 'requires' => [ 'booking' ], 'setting' => 'reminder_enabled', 'page' => 'tennis-booking-extras',
                'desc' => 'E-Mail an den Buchenden kurz vor dem Termin.' ],
            'payment' => [ 'group' => 'feature', 'label' => 'Online-Zahlung', 'requires' => [ 'booking' ], 'setting' => 'require_payment', 'default' => '1', 'page' => 'tennis-booking-settings',
                'desc' => 'Kostenpflichtige Buchungen online bezahlen. Welche Zahlungsarten angeboten werden, stellst du darunter bei „Zahlung: …“ ein; die Zugangsdaten stehen unter Einstellungen → Zahlung & SEPA.' ],
            'pay_stripe' => [ 'group' => 'feature', 'label' => 'Zahlung: Stripe (Karte, Apple Pay, Google Pay)', 'requires' => [ 'payment' ], 'setting' => 'pay_stripe_enabled', 'default' => '0', 'page' => 'tennis-booking-settings',
                'desc' => 'Kunden können mit Kreditkarte, Apple Pay oder Google Pay bezahlen (optional weitere Zahlarten aus dem Stripe-Dashboard). Zugangsdaten unter Einstellungen → Zahlung & SEPA.' ],
            'pay_paypal' => [ 'group' => 'feature', 'label' => 'Zahlung: PayPal', 'requires' => [ 'payment' ], 'setting' => 'pay_paypal_enabled', 'default' => '0', 'page' => 'tennis-booking-settings',
                'desc' => 'Kunden können mit PayPal bezahlen. Zugangsdaten unter Einstellungen → Zahlung & SEPA.' ],
            'pay_mollie' => [ 'group' => 'feature', 'label' => 'Zahlung: Mollie (SEPA, Klarna, iDEAL, … )', 'requires' => [ 'payment' ], 'setting' => 'pay_mollie_enabled', 'default' => '0', 'page' => 'tennis-booking-settings',
                'desc' => 'Weitere Zahlarten über Mollie: Karte, Apple Pay, Google Pay, PayPal, SEPA-Lastschrift, Klarna, iDEAL, Bancontact, EPS u. a. (im Mollie-Dashboard einstellbar). Keine Grundgebühr. API-Schlüssel unter Einstellungen → Zahlung & SEPA.' ],
            'birthday_greeting' => [ 'group' => 'feature', 'label' => 'Geburtstagsgruß an Mitglieder', 'requires' => [ 'members' ], 'setting' => 'birthday_greeting_enabled', 'page' => 'tennis-reminders',
                'desc' => 'Glückwunschmail an das Mitglied am Geburtstag.' ],
            'privacy_retention' => [ 'group' => 'feature', 'label' => 'Automatische Datenschutz-Bereinigung', 'requires' => [ 'members' ], 'setting' => 'privacy_retention_enabled', 'page' => 'tennis-member-settings',
                'desc' => 'Ausgetretene Mitglieder nach einer Frist anonymisieren oder löschen.' ],
            'inbox' => [ 'group' => 'feature', 'label' => 'Posteingang für Rundmails', 'requires' => [ 'email' ], 'setting' => 'inbox_enabled', 'page' => 'tennis-email',
                'desc' => 'Mails aus dem Vereinspostfach abholen und per Klick als Rundmail weiterleiten.' ],
        ];
    }

    public static function setting_key( $key ) { $r = self::registry(); return $r[ $key ]['setting'] ?? 'module_' . $key; }

    /** Eigener Schalter (ohne Abhängigkeiten). */
    public static function flag( $key ) {
        if ( ! isset( self::registry()[ $key ] ) ) return false;
        $v = (string) TB_Database::get_setting( self::setting_key( $key ), self::registry()[ $key ]['default'] ?? '0' );
        return $v === '1';
    }

    /** Aktiv = eigener Schalter an UND alle benötigten Module aktiv. */
    public static function enabled( $key ) {
        static $seen = [];
        if ( ! self::flag( $key ) ) return false;
        if ( isset( $seen[ $key ] ) ) return true;   // Schutz vor Kreisbezügen
        $seen[ $key ] = true;
        foreach ( self::registry()[ $key ]['requires'] ?? [] as $req ) if ( ! self::enabled( $req ) ) { unset( $seen[ $key ] ); return false; }
        unset( $seen[ $key ] );
        return true;
    }

    /** Module, die (direkt oder indirekt) $key benötigen. */
    public static function dependents( $key ) {
        $out = [];
        foreach ( self::registry() as $k => $m ) if ( in_array( $key, $m['requires'] ?? [], true ) ) { $out[] = $k; $out = array_merge( $out, self::dependents( $k ) ); }
        return array_values( array_unique( $out ) );
    }

    /** Wurde die Auswahl schon einmal getroffen (bzw. beim Update übernommen)? */
    public static function configured() { return TB_Database::get_setting( 'modules_configured', '0' ) === '1'; }

    public static function save( array $post ) {
        foreach ( self::registry() as $key => $m ) TB_Database::update_setting( self::setting_key( $key ), ! empty( $post[ 'module_' . $key ] ) ? '1' : '0' );
        TB_Database::update_setting( 'modules_configured', '1' );
    }

    /**
     * Einmalig beim Update auf 2.54: bestehende Installationen behalten ihren Stand (Kernbereiche an, Spenden an,
     * wenn genutzt). Neuinstallationen bleiben unkonfiguriert → Auswahl auf der Seite „Module“.
     */
    public static function migrate() {
        global $wpdb;
        // 2.68: Zahlungsanbieter einzeln schaltbar – die bisherige Auswahl (Stripe / PayPal / beide) wird übernommen
        if ( TB_Database::get_setting( 'pay_switches_v1', '0' ) !== '1' ) {
            $prov = (string) TB_Database::get_setting( 'payment_provider', 'stripe' );
            $has  = trim( (string) TB_Database::get_setting( 'stripe_secret_key', '' ) ) !== '' || trim( (string) TB_Database::get_setting( 'paypal_client_id', '' ) ) !== '';
            // Nur bei bereits eingerichteter Zahlung umstellen; neue Installationen starten mit allem ausgeschaltet
            if ( $has ) {
                TB_Database::update_setting( 'pay_stripe_enabled', in_array( $prov, [ 'stripe', 'both' ], true ) ? '1' : '0' );
                TB_Database::update_setting( 'pay_paypal_enabled', in_array( $prov, [ 'paypal', 'both' ], true ) ? '1' : '0' );
            }
            TB_Database::update_setting( 'pay_switches_v1', '1' );
        }
        if ( TB_Database::get_setting( 'modules_v2', '0' ) === '1' ) return;
        $p = $wpdb->prefix;
        $cnt = function ( $t ) use ( $wpdb, $p ) { return $wpdb->get_var( "SHOW TABLES LIKE '{$p}{$t}'" ) ? (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$p}{$t}" ) : 0; };
        $existing = $cnt( 'tb_members' ) > 0 || $cnt( 'tb_bookings' ) > 0 || $cnt( 'tb_fee_records' ) > 0;
        if ( $existing ) {
            foreach ( [ 'booking', 'members', 'fees', 'workhours', 'email', 'reports', 'board_report', 'utilization', 'display' ] as $k ) TB_Database::update_setting( 'module_' . $k, '1' );
            $don = $cnt( 'tb_donations' ) > 0 || $cnt( 'tb_donors' ) > 0 || trim( (string) TB_Database::get_setting( 'donation_tax_number', '' ) ) !== '';
            TB_Database::update_setting( 'module_donations', $don ? '1' : '0' );
            TB_Database::update_setting( 'modules_configured', '1' );
        }
        TB_Database::update_setting( 'modules_v2', '1' );
    }

    // ── Zentrale Sperre ───────────────────────────────────────────────

    /** Admin-Seiten → Modul (mehrere = eines davon genügt). */
    public static function page_map() {
        return [
            'tennis-booking' => [ 'booking' ], 'tennis-recurring' => [ 'booking' ], 'tennis-blocked' => [ 'booking' ], 'tennis-courts' => [ 'booking' ], 'tennis-booking-extras' => [ 'booking' ],
            'tennis-members' => [ 'members' ], 'tennis-member-settings' => [ 'members' ], 'tennis-join-archive' => [ 'members' ], 'tennis-duplicates' => [ 'members' ], 'tennis-import' => [ 'members' ],
            'tennis-reminders' => [ 'members' ], 'tennis-portal' => [ 'members' ], 'tennis-requests' => [ 'portal' ],
            'tennis-fees' => [ 'members' ], 'tennis-email' => [ 'email' ], 'tennis-reports' => [ 'reports' ], 'tennis-board-report' => [ 'board_report' ],
            'tennis-utilization' => [ 'utilization' ], 'tennis-donations' => [ 'donations' ], 'tennis-bsb' => [ 'bsb' ], 'tennis-tasks' => [ 'tasks' ], 'tennis-payouts' => [ 'payouts' ], 'tennis-bank' => [ 'bank' ], 'tennis-cash-audit' => [ 'bank' ], 'tennis-treasurer' => [ 'bank' ], 'tennis-shifts' => [ 'shifts' ], 'tennis-tab' => [ 'tab' ], 'tennis-budget' => [ 'budget' ], 'tennis-events' => [ 'events' ], 'tennis-open-bookings' => [ 'booking' ],
            'tennis-meters' => [ 'meters' ], 'tennis-defects' => [ 'defects' ], 'tennis-inventory' => [ 'inventory' ], 'tennis-minutes' => [ 'minutes' ], 'tennis-documents' => [ 'documents' ], 'tennis-helper-area' => [ 'helper_area' ],
        ];
    }

    /** Formular- und Ajax-Aktionen → Modul. Nicht aufgeführte Aktionen (Einstellungen, Helfer, Status, Module …) sind immer erlaubt. */
    public static function action_map() {
        $m = [];
        $add = function ( $mod, array $acts ) use ( &$m ) { foreach ( $acts as $a ) $m[ $a ] = $mod; };
        $add( 'booking', [ 'tb_block_slot', 'tb_cancel_booking', 'tb_cancel_recurring', 'tb_create_booking', 'tb_create_recurring', 'tb_create_single_booking', 'tb_delete_block', 'tb_delete_booking',
            'tb_delete_court', 'tb_delete_court_type', 'tb_delete_recurring', 'tb_export_bookings', 'tb_get_calendar_events', 'tb_get_slots', 'tb_hard_delete_court', 'tb_recalc_all_prices',
            'tb_recalc_recurring_prices', 'tb_save_court', 'tb_save_court_type', 'tb_update_booking', 'tb_update_booking_status', 'tb_update_recurring', 'tb_save_booking_extras', 'tb_save_push_sub', 'tb_mark_booking_paid' ] );
        $add( 'payment', [ 'tb_start_payment', 'tb_pay_test' ] );
        $add( 'waitlist', [ 'tb_waitlist_join', 'tb_remove_waitlist_entry', 'tb_run_waitlist' ] );
        $add( 'members', [ 'tb_add_category', 'tb_anonymize_member', 'tb_approve_member_now', 'tb_archive_bulk_delete', 'tb_bulk_members', 'tb_delete_age_bracket', 'tb_delete_member', 'tb_delete_member_reason',
            'tb_delete_reminder_rule', 'tb_excel_import', 'tb_import_upload', 'tb_import_map', 'tb_import_run', 'tb_import_cancel', 'tb_exit_member', 'tb_export_members', 'tb_hard_delete_member', 'tb_ignore_duplicate', 'tb_import_members', 'tb_merge_members', 'tb_privacy_export',
            'tb_resend_join_confirmation', 'tb_save_age_bracket', 'tb_save_categories', 'tb_save_exit_settings', 'tb_save_member', 'tb_save_member_reason', 'tb_save_privacy_settings',
            'tb_save_reminder_rule', 'tb_set_paid_via', 'tb_submit_join', 'tb_test_reminder_run', 'tb_toggle_import', 'tb_unignore_duplicate', 'tb_save_birthday_greeting', 'tb_test_birthday_greeting',
            'tb_create_portal_page', 'tb_save_portal_settings' ] );
        $add( 'portal', [ 'tb_decide_request', 'tb_portal_submit_data', 'tb_portal_submit_hours', 'tb_portal_withdraw' ] );
        $add( 'fees', [ 'tb_waive_fee', 'tb_export_sepa_test', 'tb_sepa_redownload', 'tb_sepa_withdraw', 'tb_export_fees', 'tb_export_sepa', 'tb_export_sepa_beitrag', 'tb_generate_fees', 'tb_mark_fee_paid' ] );
        $add( 'workhours', [ 'tb_work_reminder', 'tb_add_work_hours', 'tb_export_sepa_arbeitsstunden', 'tb_export_work_balance', 'tb_export_work_hours', 'tb_generate_work_hours_dues', 'tb_add_work_hours_bulk' ] );
        $add( 'wh_public', [ 'tb_wh_public' ] );
        $add( 'workhours', [ 'tb_wh_decide', 'tb_wh_settings' ] );
        $add( 'email', [ 'tb_email_create_campaign', 'tb_email_send_batch', 'tb_email_send_test', 'tb_save_email_signature' ] );
        $add( 'inbox', [ 'tb_inbox_fetch', 'tb_inbox_status', 'tb_inbox_delete_used' ] );
        $add( 'reports', [ 'tb_delete_report', 'tb_export_custom_report', 'tb_save_report' ] );
        $add( 'board_report', [ 'tb_board_print', 'tb_board_settings' ] );
        $add( 'utilization', [ 'tb_util_settings' ] );
        $add( 'bsb', [ 'tb_bsb_save', 'tb_bsb_export', 'tb_bsb_done' ] );
        $add( 'shifts', [ 'tb_shifts', 'tb_shifts_print' ] );
        $add( 'tab', [ 'tb_tab', 'tb_tab_qr' ] );
        $add( 'budget', [ 'tb_budget' ] );
        $add( 'events', [ 'tb_events', 'tb_events_export', 'tb_events_print' ] );
        $add( 'bank', [ 'tb_bank', 'tb_bank_export', 'tb_audit', 'tb_audit_print', 'tb_cash_report', 'tb_handover', 'tb_dunning' ] );
        $add( 'helper_area', [ 'tb_ha_view', 'tb_ha_settings' ] );
        $add( 'ha_report', [ 'tb_ha_defect_report' ] );
        $add( 'ha_hours', [ 'tb_ha_hours' ] );
        $add( 'inventory_ai', [ 'tb_inv_invoice_read', 'tb_inv_invoice_save', 'tb_inv_invoice_discard' ] );
        $add( 'donations', [ 'tb_cancel_receipt', 'tb_delete_agreement', 'tb_delete_donation', 'tb_delete_donor', 'tb_issue_receipt', 'tb_preview_document', 'tb_record_waiver', 'tb_save_agreement',
            'tb_save_donation', 'tb_save_donation_settings', 'tb_save_donor', 'tb_view_agreement', 'tb_view_receipt', 'tb_withdraw_waiver' ] );
        return $m;
    }

    /** Shortcodes → Modul. */
    public static function shortcode_map() {
        return [ 'tennis_booking' => 'booking', 'clubhouse_booking' => 'booking', 'my_bookings' => 'booking', 'tennis_kalender' => 'booking', 'tennis_display' => 'display',
                 'tennis_beitritt' => 'members', 'tennis_mitgliederbereich' => 'members', 'tennis_helfer' => 'helper_area', 'tennis_arbeitsstunden' => 'wh_public',
                 'club_booking' => 'booking', 'club_calendar' => 'booking', 'club_display' => 'display', 'club_join' => 'members', 'club_portal' => 'members', 'club_helper' => 'helper_area', 'club_hours' => 'wh_public' ];
    }

    public static function init() {
        add_action( 'admin_init', [ __CLASS__, 'guard_admin' ], 1 );
        add_action( 'admin_notices', [ __CLASS__, 'first_run_notice' ] );
        add_filter( 'pre_do_shortcode_tag', [ __CLASS__, 'guard_shortcode' ], 10, 2 );
    }

    private static function any_enabled( array $mods ) { foreach ( $mods as $m ) if ( self::enabled( $m ) ) return true; return false; }

    public static function guard_admin() {
        global $pagenow;
        // Formular- und Ajax-Aktionen
        if ( in_array( $pagenow, [ 'admin-post.php', 'admin-ajax.php' ], true ) ) {
            $act = sanitize_key( $_REQUEST['action'] ?? '' );
            $map = self::action_map();
            if ( isset( $map[ $act ] ) && ! self::enabled( $map[ $act ] ) ) {
                if ( wp_doing_ajax() ) wp_send_json_error( [ 'message' => 'Diese Funktion ist ausgeschaltet.' ], 403 );
                wp_die( esc_html__( 'Diese Funktion ist ausgeschaltet (Verwaltung → Module).', 'club-manager' ), '', [ 'response' => 403, 'back_link' => true ] );
            }
            return;
        }
        // Seiten
        if ( $pagenow !== 'admin.php' || empty( $_GET['page'] ) ) return;
        $page = sanitize_key( $_GET['page'] );
        $pm = self::page_map();
        if ( ! isset( $pm[ $page ] ) || self::any_enabled( $pm[ $page ] ) ) return;
        if ( $page === 'tennis-booking' ) { wp_safe_redirect( admin_url( 'admin.php?page=tennis-dashboard' ) ); exit; }   // Hauptmenü ohne Platzbuchung
        wp_die( esc_html__( 'Dieser Bereich ist ausgeschaltet.', 'club-manager' ) . ' <a href="' . esc_url( admin_url( 'admin.php?page=tennis-modules' ) ) . '">' . esc_html__( 'Verwaltung → Module', 'club-manager' ) . '</a>', '', [ 'response' => 403 ] );
    }

    /** Neuinstallation: auf den Club-Manager-Seiten auf die einmalige Auswahl hinweisen. */
    public static function first_run_notice() {
        if ( self::configured() || ! current_user_can( 'administrator' ) ) return;
        $page = sanitize_key( $_GET['page'] ?? '' );
        if ( strpos( $page, 'tennis-' ) !== 0 || $page === 'tennis-modules' ) return;
        echo '<div class="notice notice-info"><p><strong>' . esc_html__( 'Club Manager einrichten:', 'club-manager' ) . '</strong> '
           . esc_html__( 'Bitte zuerst auswählen, wofür ihr den Club Manager nutzt.', 'club-manager' )
           . ' <a class="button button-primary" style="margin-left:8px" href="' . esc_url( admin_url( 'admin.php?page=tennis-modules' ) ) . '">' . esc_html__( 'Zur Auswahl', 'club-manager' ) . '</a>'
           . ' <a class="button" href="' . esc_url( admin_url( 'admin.php?page=tennis-setup' ) ) . '">' . esc_html__( 'Einrichtungsassistent', 'club-manager' ) . '</a></p></div>';
    }

    public static function guard_shortcode( $out, $tag ) {
        $m = self::shortcode_map();
        return ( isset( $m[ $tag ] ) && ! self::enabled( $m[ $tag ] ) ) ? '' : $out;
    }
}
