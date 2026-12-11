# Club Manager – WordPress Plugin v2.99.10

Vollständiges Vereinsverwaltungs- und Buchungssystem für Sportvereine jeder Sportart (WordPress).

## Funktionen

### Buchungssystem
- ✅ Plätze/Hallen/Bahnen, Clubhaus und frei definierbare Ressourcentypen
- ✅ 3 Ansichten: Tag, Woche, Platz (Smartphone) + öffentlicher Veranstaltungskalender
- ✅ Wiederkehrende Buchungen mit Mehrfach-Platz-Auswahl (Serien-Bündel), **Ausnahmetage und Ausnahme-Zeiträume** (z.B. Sommerpause), Serien-Art (Training/Veranstaltung), Ausrichtungsgebühr, "Private Feier"-Kennzeichnung
- ✅ **Sperrzeiten mit Zeitraum und Mehrfachauswahl der Plätze** (auch im öffentlichen Kalender sichtbar)
- ✅ Einmalige Einzeltermine (auch ohne Platz) mit optionalem Link
- ✅ Zentrale Preislogik (Platz pro Stunde, Clubhaus Tagespauschale bei privater Feier), globale Neuberechnung
- ✅ Öffentlicher Veranstaltungskalender `[club_calendar]` (FullCalendar, Farblegende, Gruppierung mehrtägiger/mehrplätziger Termine, Tooltip mit Link)
- ✅ Stripe + PayPal-Zahlung (optional deaktivierbar)
- ✅ Captcha: hCaptcha oder Google reCAPTCHA v2 (optional)
- ✅ E-Mail-Bestätigung + Admin-Benachrichtigung
- ✅ Stornierung durch Admin oder Buchenden
- ✅ iCal-Feeds pro Ressource
- ✅ Kiosk-Display (Auto-Refresh, Shortcode)
- ✅ CSV-Export der Buchungen
- ✅ Automatischer Cleanup-Job (konfigurierbar)
- ✅ Progressive Web App (installierbar auf iOS/Android)

### Beitrittsformular & Freigabe-Workflow
- ✅ Öffentliches Beitrittsformular ersetzt externe Anmeldetools
- ✅ Familienmitgliedschaft mit bis zu 6 weiteren Personen pro Antrag
- ✅ Freigabe-Mail mit Direktlink an Vorstand/Kasse
- ✅ Intelligente Anrede in der Willkommensmail (Familie vs. Einzelperson)
- ✅ Manuelle Freigabe im Backend als Fallback

### Mitgliederverwaltung
- ✅ Vollständige Stammdaten, CSV- und direkter Excel-Import
- ✅ Mitgliedskategorien mit Altersstufen und Jahresbeiträgen
- ✅ Bulk-Aktionen (löschen, deaktivieren, Nummern neu vergeben)
- ✅ Beiträge, **getrennte SEPA-XML-Exports für Jahresbeitrag & Arbeitsstunden mit Export-Archiv**, Arbeitsstunden-Tracking
- ✅ **Automatische SEPA-Mandatsreferenz-Vergabe** mit Kollisionsauflösung
- ✅ Vereinsberichte mit Statistik-Diagrammen (Chart.js): Altersstruktur **nach Geschlecht mit Gesamtzahl**, Geschlechterverteilung, Ein-/Austrittsgründe, Eintritte & Austritte, Eigener Bericht (Report-Builder)
- ✅ **Zweite E-Mail-Adresse** pro Mitglied (z.B. zweiter Elternteil), wird beim Massenversand automatisch mit angeschrieben
- ✅ **Eintritts-/Austrittsgründe** als zentral gepflegte Auswahllisten, **Austritt-Workflow** (Datum + Grund) statt Löschen
- ✅ **Kündigung vormerken / Austritt zum Jahresende** (Kündigungsfrist einstellbar, automatische Deaktivierung zum Termin, kein Beitrag fürs Folgejahr)
- ✅ **Altersstufen zentral pflegbar** (Mitglieder-Einstellungen), Statistik passt sich automatisch an
- ✅ **Geburtstagsgruß an Mitglieder** (optional, standardmäßig aus; Kategorien, eigener Text, Testmail)
- ✅ **Jubiläen & Geburtstage:** automatische Erinnerungs-Mails (täglicher Cron, Sammel-Mail, mehrere Regeln mit Kategorie-Filter und eigenen Empfängern)
- ✅ **E-Mail an Mitglieder:** Einzelversand je Empfänger, Anhänge/Bilder, Signatur (persönlich je Absender), Reply-To, CC (eine Kopie), Testversand
- ✅ Zweitmitgliedschaft (Rabatte), Arbeitsstunden-Reduktion nach Alter
- ✅ Kategorie-beschränkter Zugriff für Helfer (z.B. nur Kinder/Jugendliche)

### Berechtigungssystem (3 Stufen)
- ✅ **Vereinsmitglied** – nur Buchung, kein Backend-Zugriff
- ✅ **Vereinshelfer** – granular einstellbares Backend (Buchungen, eigene Serien, Mitglieder, Berichte, Beiträge, Arbeitsstunden, Freigaben, E-Mail an Mitglieder), optional auf Mitglieds-Kategorien beschränkbar
- ✅ **Administrator** – voller Zugriff, einzige Rolle mit Zugriff auf Bankdaten und API-Keys

### Zählerstände & Betrieb (optional, standardmäßig aus)
- ✅ **Zählerstände** (Modul): beliebig viele Strom-/Wasser-/Gas-Zähler, Ablesung per Handy mit **Foto-Beleg** und optional **automatischem Stand-Vorschlag per KI** (Google Gemini kostenlos oder Claude, immer zu bestätigen), **rückwärts laufende Zähler** (negativer Verbrauch), **wählbare Fotogröße** (Aufnahmedatum wird erkannt, **alte Fotos nachträglich erfassbar, auch viele auf einmal per Drag & Drop mit Fortschrittsanzeige**), Plausibilitätsprüfung, Zählerwechsel, Verbrauchsauswertung mit Vorjahresvergleich, **Foto-Download als ZIP**, automatische Foto-Bereinigung, Schnittstelle für Home Assistant
- ✅ **Mängelmeldung** (Modul): im Backend, optional im Mitgliederbereich und per **QR-Code am Platz** (öffentliches Formular mit Captcha), bis zu 3 Fotos, Status, Dringlichkeit, Zuständiger, Verlauf, Zuordnung zum Inventar, Benachrichtigung, druckfertige QR-Codes je Ort
- ✅ **Inventarliste** (Modul): Gegenstände mit Inventarnummer, Standort, Zuständigem, Anschaffung und **Wert für die Versicherung** (CSV), Foto, **Belege (Rechnung, Garantie, Anleitung …)**, **Rechnung per KI auslesen und Positionen übernehmen** (optional), **Prüf- und Wartungstermine** mit optionaler Erinnerung, **Ausleihe** an Mitglieder, Verlauf je Gegenstand
- ✅ **Online-Zahlung** mit Stripe (Karte, Apple/Google Pay), PayPal und Mollie (SEPA, Klarna, iDEAL …) – einzeln schaltbar, Auswahl für Kunden, Bestätigung nur nach Prüfung beim Zahlungsdienst, automatische Freigabe nicht bezahlter Plätze
- ✅ **Buchungen**: Textsuche und „+ Neuer Termin“-Knopf
- ✅ **Arbeitsstunden melden ohne Anmeldung** (Modul, Standard aus): Helfer melden Stunden mit Vor- und Nachnamen auf der Webseite – auch für mehrere Personen auf einmal; im Backend offen, mit Mitgliedsvorschlag zum Bestätigen. Dazu **Sammelerfassung** im Backend für mehrere Mitglieder in einem Rutsch
- ✅ **BSB-Bestandserhebung** (Modul, Standard aus): Mitgliedermeldung an den Badischen Sportbund Nord – Stand zum 01.01., Prüfbericht, Zahlen nach Jahrgang und Geschlecht und die fertige Excel-Datei zum Hochladen; auch für Vereine mit mehreren Abteilungen
- ✅ **Offene Buchungen** (Finanzen): unbezahlte kostenpflichtige Buchungen auf einen Blick, mit „bezahlt“-Knopf.
- ✅ **Kontoauszug-Import & Kassenbuch** (Modul `bank`, Standard aus): Bank-CSV, CAMT.053 und PayPal-CSV importieren; Eingänge werden offenen Beiträgen, Arbeitsstunden und Platzbuchungen zugeordnet (Vorschlag mit Bestätigung, Auto-Buchung optional), Nicht-Zuordenbares per Klick (z. B. Spende, Kategorie); Kassenbuch mit Barkasse, Kategorien und Belegen; **Kassenprüfung** mit Stichprobe und Druckformular. Mehrere Konten (Bank, PayPal, Barkassen), **Jahresabschluss** mit Sperre und Korrekturbuchung, Rolle **Kassierer**.
- ✅ **Übersichtliche Bedienung**: Menü in 10 Bereichen mit Reitern, Einstellungen in Reitern, „Was ist zu tun?“ auf der Übersicht, durchgehend deutsche Begriffe, Rückmeldungen auch unten am Bildschirm sichtbar
- ✅ **Hilfe im Plugin**: Benutzerhandbuch unter „📖 Hilfe“ mit Suche, „❓ Hilfe“-Knopf auf jeder Seite (springt zum passenden Abschnitt), PDF zum Herunterladen
- ✅ **Arbeitsstunden-Erinnerung**: Filter „Noch offen – müssen nachzahlen“ mit Summen und persönliche Erinnerungsmail ({fehlend}, {betrag}, {frist} …) an die Ausgewählten
- ✅ **Helfer-Bereich** fürs Handy: eigene Seite mit Anmeldung, großen Kacheln und Ansicht „Einfach & groß“ je Person – Aufgaben Zählerstände (Foto + KI-Vorschlag), Mängel bearbeiten/erfassen, Inventar (Prüfungen, Ausleihe, Rückgabe), Platzwart (Belegung, Plätze sperren) und „Mangel melden“ für Mitglieder
- ✅ **Anmeldung & Sicherheit**: Captcha und Fehlversuch-Bremse bei der Anmeldung, einstellbares „Angemeldet bleiben“, **Zwei-Faktor-Anmeldung** (Authenticator-App oder E-Mail-Code, Notfallcodes; freiwillig oder Pflicht) – ohne Zusatz-Plugin
- ✅ **Komplett modular**: Platzbuchung, Mitglieder, Beiträge, Arbeitsstunden, Berichte, Spenden und alle Erweiterungen einzeln abschaltbar (mit Abhängigkeiten) – nutzbar z. B. nur als Platzbuchung oder nur als Mitgliederverwaltung
- ✅ **Rundmails schneller** und wahlweise als **Sammelversand per BCC**; **Posteingang**: Mails aus dem Vereinspostfach abholen (IMAP, ohne PHP-Erweiterung) und per Klick als Rundmail an die Mitglieder weiterleiten – mit Anhängen und Bildern, Weiterleitungskopf wird entfernt
- ✅ **Vereinsdokumente** (Modul): Satzung, Beitragsordnung, Platz- und Hausordnung mit **Fassungen** („gültig ab“, Verweis auf den MV-Beschluss), **Vergleich** zwischen Fassungen, Übernahme aus Word/Text (Original bleibt in der Ablage), Druck/PDF, optional im Mitgliederbereich, öffentlich und als **Link im Beitrittsformular**
- ✅ **Protokolle** (Modul): Mitgliederversammlung und Vorstandssitzung im Club Manager schreiben oder aus **Word/Text übernehmen**, Anwesenheit mit Beschlussfähigkeit, Beschlüsse mit Abstimmung, Freigabe mit Fassungen, **Beschlusssammlung** (Suche, CSV), Druck/PDF, optional für Mitglieder im Mitgliederbereich
- ✅ **Vorstandsbericht**: Mitglieder, Finanzen, Platzbelegung und Betrieb mit Vorjahresvergleich, Bereiche einzeln wählbar, **Druckansicht/PDF** und optional **regelmäßig per E-Mail** (wöchentlich, monatlich, vierteljährlich, jährlich)
- ✅ **Platzauslastung**: Heatmap Wochentag × Uhrzeit, Auslastung je Platz und Monat, Aufteilung Mitglieder/Gäste/Training/Veranstaltungen/private Feiern, Spitzen- und Leerzeiten, Saison einstellbar
- ✅ **Dienstpläne** (Modul, Standard aus): Feste/Kirmes planen, Helfer tragen sich per Link ohne Anmeldung ein, Mitglieder werden erkannt, Stunden werden nach dem Fest als Arbeitsstunden gebucht
- ✅ **Getränke & Verzehr** (Modul, Standard aus): Artikel mit Preis (optional Gastpreis), Erfassung am Tresen per Link/QR ohne Anmeldung (PIN optional), monatliche Sammelrechnung per Mail, Zahlung wird im Kontoauszug-Import zugeordnet, Gäste zahlen bar.
- ✅ **Veranstaltungen** (Modul, Standard aus): Einladung per Mail mit persönlichem Link (Zu-/Absage/Abmelden ohne Login), Teilnehmerlimit mit Warteliste, optionale öffentliche Anmeldeseite, Erinnerung an die Zusagen, optionale Teilnahmegebühr, Anwesenheitsliste, Excel-Export.
- ✅ **Individuelle Befreiung** von Beitrag/Arbeitsdienst je Mitglied (befreit oder Sonderregelung, optional bis Jahr) und Erlass einzelner Beitragsposten
- ✅ **Kassierer-Start** (Jahresablauf, Jahresabschluss-Assistent, Kassenprüfer-Rolle, steuerliche Bereiche, Zahlungserinnerung – alles im Modul `bank`, Erinnerung standardmäßig aus)
- ✅ **Systemstatus** (Server, Cron mit letztem Lauf, Mail, Datenbank prüfen, Testmail, optionale Zeitmessung langsamer Seiten) und **Module**-Seite

### Dokumentation
- ✅ **PDF-Benutzerhandbuch** für Vorstand und Helfer: `docs/Club-Manager-Handbuch.pdf` (wird bei jeder Funktionsänderung aktualisiert)

### Buchung (optional, standardmäßig aus)
- ✅ **Buchungs-Erinnerung** per E-Mail vor dem Termin und **Warteliste** für belegte Zeitslots (Benachrichtigung in Reihenfolge mit Vorrangfrist, nie automatische Buchung) – beides einzeln abschaltbar

### Mitgliederbereich (optional, standardmäßig aus)
- ✅ Geschützter Bereich auf der Webseite `[club_portal]`: Mitglieder beantragen **Änderung von Adresse/Kontakt/Bankverbindung** und melden **Arbeitsstunden** – jeweils mit Freigabe durch den Verein; jede Funktion einzeln abschaltbar und bei „aus“ unsichtbar

### Spenden
- ✅ **Spenden erfassen** (Mitglieder und Externe) und **Zuwendungsbestätigungen** erstellen (Einzel- und Sammelbestätigung mit Anlage, fortlaufende Nummer, Betrag in Worten, Storno; Ausdruck/PDF über den Browser). Geldspenden, Sachspenden (Einzelbestätigung über Sachzuwendungen) und Aufwandsspenden (Verzicht auf Ehrenamtspauschale).

- ✅ **Ehrenamtspauschale (§ 3 Nr. 26a EStG):** Vorab-Vereinbarung und Verzichtserklärung als druckbare Vereinsformulare, Prüfungen (Höchstbetrag, Rückwirkungsverbot, Satzung, Liquidität), Verzicht erzeugt die Aufwandsspende mit Einzelbestätigung

- ✅ **Logo im Briefkopf** der Vereinbarung/Verzichtserklärung und **Muster-Vorschau/Blanko-Formulare** zum Prüfen

### Datenschutz
- ✅ **Datenauskunft** je Mitglied (HTML/JSON), **Anonymisierung** auf Anfrage, optionale **automatische Bereinigung** ausgetretener Mitglieder nach einstellbarer Frist (Standard aus; anonymisieren oder löschen)

### Übersicht & Protokoll
- ✅ **Start-Übersicht** mit To-dos (Freigaben, fehlende Bankverbindungen, offene Beiträge), Kennzahlen, heutigen Buchungen, anstehenden Geburtstagen/Jubiläen
- ✅ **Änderungsprotokoll** (Wer hat wann was geändert; Bankdaten nie im Klartext; automatische Löschung nach 24 Monaten)

### Menü
Gegliedert in **Betrieb · Mitglieder · Finanzen & Auswertung · Verwaltung** (Gruppen ohne sichtbare Einträge entfallen für Helfer).

## Shortcodes

| Shortcode | Beschreibung |
|---|---|
| `[club_booking]` | Buchungskalender (Plätze/Anlagen) |
| `[clubhouse_booking]` | Buchungskalender (Clubhaus) |
| `[my_bookings]` | Buchungsübersicht für eingeloggte Mitglieder |
| `[club_display]` | Kiosk-Display (Platzbelegung, Auto-Refresh) |
| `[club_calendar]` | Öffentlicher Veranstaltungskalender |
| `[club_join]` | Beitrittsformular mit Freigabe-Workflow |

## Installation

Siehe [INSTALLATION.md](INSTALLATION.md) für die ausführliche Schritt-für-Schritt-Anleitung.

## Entwicklerdokumentation

Siehe [DOKUMENTATION.md](DOKUMENTATION.md) für Architektur, Datenbankschema, Sicherheitskonzept und Anleitungen zur Erweiterung.

## Anforderungen

- WordPress 6.0+
- PHP 8.0+ (auch 8.5 getestet)
- MySQL 5.7+ / MariaDB 10.3+
- SSL (für Stripe/PayPal)

## Entwickelt für

Für Sportvereine entwickelt (ursprünglich für einen Tennisclub), für jeden Verein nutzbar.

## Lizenz

Copyright © weide-git. Der Club Manager ist freie Software unter der **GNU General Public License v2 oder später** (siehe `LICENSE`). Du darfst ihn nutzen, ändern und weitergeben; Weitergaben müssen unter derselben Lizenz stehen. Es gibt keine Gewährleistung und keine Haftung.

Mitgelieferte Bibliotheken (`assets/vendor/`): FullCalendar, Chart.js und qrcodejs, jeweils unter MIT-Lizenz.

## Sprachen

Quellsprache ist Deutsch. Eine englische Übersetzung (en_US, en_GB, en_CA, en_AU) für Formulare, Kalender und E-Mails liegt in `languages/`; Vorlage: `club-manager.pot`. Einstellung: Technik → Sprache (Automatisch / Deutsch / English).

## Blogbeiträge aus Mails (optional)
Im Posteingang: „Als Blogbeitrag“ → prüfen/bearbeiten → Entwurf speichern oder veröffentlichen. Optional überarbeitet die KI den Text zu einem lesbaren Beitrag (nur Vorschlag). Module „Posteingang: Mail als Blogbeitrag“ und „Blogbeitrag: Text per KI überarbeiten“, standardmäßig aus.

## KI-Hilfen (optional)

Belegerkennung, Beleg-Verknüpfung und Buchungsvorschläge im Kassenbuch, Rechnungen im Inventar und Zählerfotos: alle standardmäßig aus, nur als Vorschlag. Anbieter: Google Gemini, Claude oder ein eigener OpenAI-kompatibler Server (z. B. Ollama).
