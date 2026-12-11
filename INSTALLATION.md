# Installationsanleitung – Club Manager Plugin v2.99.10

> **Neu ab 2.57:** Im Helfer-Bereich zusätzlich „Mängel bearbeiten“ (Helfer mit Recht) und „Mangel melden“ (alle angemeldeten Mitglieder) – unter *Verwaltung → Module* bzw. *Helfer-Bereich* einschalten.
>
> **Neu ab 2.56:** Helfer-Bereich fürs Handy: unter *Verwaltung → Module* „Helfer-Bereich“ und „Helfer-Bereich: Zählerstände“ einschalten, dann unter *Verwaltung → Helfer-Bereich* Seite anlegen und Standardansicht wählen.
>
> **Neu ab 2.55:** Unter *Verwaltung → Anmeldung & Sicherheit* lassen sich Captcha, Fehlversuch-Bremse und Zwei-Faktor-Anmeldung einschalten (alles standardmäßig aus). Vor einer Zwei-Faktor-Pflicht den Mailversand testen; Notfall: `define( 'TB_DISABLE_2FA', true );` in der wp-config.php.
>
> **Neu ab 2.54:** Jeder Bereich ist unter *Verwaltung → Module* abschaltbar. Bei einer Neuinstallation ist alles aus – beim ersten Öffnen fragt der Club Manager, wofür ihr ihn nutzt (z. B. nur Platzbuchung oder nur Mitgliederverwaltung). Bei einem Update bleibt alles, wie es war.

## Benutzerhandbuch

Für Vorstand und Helfer liegt ein verständliches **PDF-Handbuch** bei: `docs/Club-Manager-Handbuch.pdf` (Ordner ist für Besucher der Webseite gesperrt – bitte die Datei aus dem Download verteilen).

## Systemvoraussetzungen

| Anforderung | Minimum | Empfohlen |
|---|---|---|
| WordPress | 6.0 | 6.5+ |
| PHP | 8.0 | 8.2+ (auch 8.5 getestet) |
| MySQL / MariaDB | 5.7 / 10.3 | 8.0 / 10.6+ |
| SSL-Zertifikat | Pflicht für Stripe/PayPal | Let's Encrypt |
| PHP-Erweiterungen | GD, mbstring, json, curl, ZipArchive, libsodium | – |
| Webserver | Apache / Nginx | – |

---

## Schritt 1 – Plugin installieren

1. **ZIP hochladen:** WordPress-Backend → *Plugins → Installieren → Plugin hochladen*
2. `club-manager.zip` auswählen und hochladen
3. **Aktivieren**

> **Update innerhalb derselben Version des Ordners** (`club-manager`): ZIP einfach erneut hochladen und das Ersetzen bestätigen. **Achtung:** Das Plugin über *Plugins → Löschen* zu entfernen **löscht alle Vereinsdaten** (Mitglieder, Buchungen, Beiträge …). Zum Entfernen alter Dateien nie diesen Weg nehmen, sondern den Ordner per FTP/Dateimanager löschen.

### Umstieg vom alten Ordner `tennis-booking` (bis v2.74)

Ab v2.75.0 heißt der Ordner `club-manager`. Die Daten (Datenbank, Einstellungen, Seiten) bleiben erhalten.

1. Vorher ein **Backup** der Datenbank anlegen.
2. Unter *Plugins* das alte Plugin **deaktivieren** – **nicht** auf „Löschen“ klicken (das würde alle Vereinsdaten entfernen).
3. Das neue `club-manager.zip` hochladen und **aktivieren**.
4. Prüfen: Menü „Club Manager“, Mitgliederliste, eine Buchung, Systemstatus.
5. Den alten Ordner `wp-content/plugins/tennis-booking` erst danach **per FTP/Dateimanager** löschen.

Die bisherigen Shortcodes `[tennis_…]` funktionieren weiter; neue Namen: `[club_booking]`, `[club_calendar]`, `[club_display]`, `[club_join]`, `[club_portal]`, `[club_helper]`, `[club_hours]`, `[club_defects]`.

Beim Aktivieren werden automatisch erstellt:
- 20 Datenbanktabellen (`wp_tb_*`)
- Benutzerrollen `tb_member` und `tb_helper`
- Standard-Plätze (Platz 1–6, Clubhaus)
- Standard-Mitgliedskategorien
- Standard-Einstellungen, inkl. editierbarer E-Mail-Vorlagen

---

## Schritt 2 – Seiten anlegen

Erstelle folgende WordPress-Seiten und füge die Shortcodes ein:

| Seite | Shortcode | Hinweis |
|---|---|---|
| Platzbuchung | `[club_booking]` | Hauptseite, verlinkbar |
| Clubhaus buchen | `[clubhouse_booking]` | Optional |
| Meine Buchungen | `[my_bookings]` | Nur für eingeloggte Mitglieder sinnvoll |
| Display / Kiosk | `[club_display]` | Für Bildschirm im Eingang |
| Platzbelegung (öffentlich) | `[club_calendar]` | Grafischer Veranstaltungskalender für alle Besucher |
| **Beitritt** | `[club_join]` | **Ersetzt euer altes Anmeldeformular** |

---

## Schritt 3 – Grundeinstellungen

Gehe zu **Club Manager → Verwaltung → Einstellungen** (das Menü ist in die Gruppen Betrieb · Mitglieder · Finanzen & Auswertung · Verwaltung gegliedert; ältere Anleitungsschritte nennen es noch „Tennis Buchungen“):

### Öffnungszeiten
- Öffnungszeit: `07:00`
- Schließzeit: `22:00`
- Slot-Dauer: `60 Minuten` (je nach Bedarf 30/60/90/120 Min.)
- Max. Vorausbuchungstage: `14`

### Zahlung
- **Zahlung erforderlich:** ☐ (deaktiviert = kostenlos / Verein ohne Kassenzwang)
- Wenn Zahlung gewünscht: Stripe oder PayPal unten konfigurieren

### Display
- Clubname eintragen (z.B. `TC Beispielstadt`)
- Auto-Refresh: `60` Sekunden

---

## Schritt 4 – Beitrittsformular & Freigabe-Workflow einrichten

Das neue Beitrittsformular (`[club_join]`) ersetzt euer bisheriges Anmeldeformular und arbeitet direkt mit der Mitgliederverwaltung zusammen.

1. **Club Manager → Einstellungen → Beitrittsformular & Freigabe**
2. **Freigeber E-Mail** eintragen – an diese Adresse geht bei jedem neuen Antrag eine Freigabe-Mail mit einem direkten Bestätigungslink
3. Optional: Betreff und Inhalt der **Freigabe-Mail** und der **Willkommensmail** anpassen

Verfügbare Platzhalter:

| Mail | Platzhalter |
|---|---|
| Freigabe-Mail | `{vorname}` `{nachname}` `{mitgliedschaft}` `{geburtsdatum}` `{strasse}` `{plz}` `{ort}` `{email}` `{iban}` `{bank}` `{freigabe_link}` `{vereinsname}` `{familienmitglieder}` |
| Willkommensmail | `{anrede}` `{vorname}` `{nachname}` `{mitgliedsnummer}` `{mitgliedschaft}` `{vereinsname}` |

> **{anrede}** passt sich automatisch an: bei Familienmitgliedschaft „Liebe Familie Mustermann", sonst „Hallo Anna".

4. Die alte Beitrittsseite mit dem Shortcode `[club_join]` befüllen – die Felder entsprechen exakt eurem bisherigen Formular (Mitgliedschaftsart, Name, Geburtsdatum, Adresse, E-Mail, Einverständniserklärungen, IBAN, Bank)

### Familienmitgliedschaft

Wählt ein Interessent „Familienmitgliedschaft", klappt automatisch ein Bereich auf, in dem bis zu 6 weitere Familienmitglieder (Vorname, Nachname, Geburtsdatum) erfasst werden können. Bei der Freigabe wird die **ganze Familie auf einmal** freigeschaltet, jede Person bekommt eine eigene Mitgliedsnummer.

### Ablauf für euch im Alltag

1. Antrag kommt rein → Freigabe-Mail an euch
2. Klick auf den Link in der Mail → Mitglied(er) werden sofort aktiv, Willkommensmail geht automatisch raus
3. Falls die Mail mal nicht ankommt: Unter **Mitglieder** erscheint ein Hinweis-Banner „X Beitrittsanträge warten auf Freigabe" mit direktem ✓-Button zur manuellen Freigabe

---

## Schritt 5 – Captcha einrichten (empfohlen)

Schützt Buchungs- und Beitrittsformular vor Spam.

1. **Club Manager → Einstellungen → Captcha**
2. „Captcha aktivieren" ankreuzen
3. Anbieter wählen:
   - **hCaptcha** (Standard, datenschutzfreundlich, EU-Server) → [Konto erstellen](https://dashboard.hcaptcha.com/signup)
   - **Google reCAPTCHA v2** → [Schlüssel erstellen](https://www.google.com/recaptcha/admin/create)
4. Site Key und Secret Key eintragen

---

## Schritt 6 – Helfer & Berechtigungen einrichten (optional)

Falls weitere Personen (Trainer, Kassenwart, Vorstand) eingeschränkten Backend-Zugriff bekommen sollen, ohne Administratoren zu sein:

1. **Club Manager → 🔐 Helfer & Rechte**
2. „Neuen Helfer ernennen" – Person muss bereits einen WordPress-Account haben (z.B. als bereits aktives Mitglied)
3. Gewünschte Berechtigungen ankreuzen: Buchungen einsehen/bearbeiten, **eigene wiederkehrende Buchungen** (fremde nur ansehen), Mitglieder einsehen/bearbeiten, **Berichte einsehen**, Beiträge einsehen, Zahlungen bestätigen, Arbeitsstunden erfassen, Beitritte freigeben, **E-Mail an Mitglieder senden**
4. Optional unter „Zugriff auf Mitglieder einschränken“ einzelne Mitgliedskategorien wählen (z.B. nur Kinder/Jugendliche) – der Helfer sieht und bearbeitet dann nur Mitglieder dieser Kategorien
5. Nach Änderungen der Berechtigungen den Helfer einmal mit „Berechtigungen speichern“ neu speichern (neue Rechte werden nicht automatisch vergeben)

> **Wichtig:** Bankdaten (IBAN/SEPA), Stripe/PayPal-Schlüssel und Plugin-Einstellungen bleiben **immer** ausschließlich Administratoren vorbehalten – unabhängig davon, welche Häkchen ein Helfer hat.

---

## Schritt 7 – Stripe einrichten (optional)

1. [stripe.com](https://stripe.com) – Konto erstellen / anmelden
2. **Dashboard → Entwickler → API-Schlüssel**
3. `Publishable key` (pk_live_…) und `Secret key` (sk_live_…) kopieren
4. In Einstellungen eintragen
5. **Webhook anlegen:**
   - URL: `https://deine-domain.de/?tb_stripe_webhook=1`
   - Events: `checkout.session.completed`, `checkout.session.expired`
   - Webhook-Secret (`whsec_…`) in Einstellungen eintragen

---

## Schritt 8 – PayPal einrichten (optional)

1. [developer.paypal.com](https://developer.paypal.com) → *My Apps & Credentials*
2. **Create App** → App-Name eingeben
3. `Client ID` und `Secret` kopieren
4. In Einstellungen eintragen
5. **Sandbox-Modus** für Tests aktiviert lassen → nach erfolgreichem Test deaktivieren
6. Webhook-URL: `https://deine-domain.de/?tb_paypal_webhook=1`

**Zahlungsanbieter-Auswahl:**
- `Stripe` – nur Stripe
- `PayPal` – nur PayPal
- `Stripe + PayPal` – Stripe zuerst, PayPal als Fallback
- `Kein` – Buchungen kostenlos, direkte Bestätigung

---

## Schritt 9 – Mitglieder importieren

### Via CSV-Import
1. Excel-Datei öffnen, Blatt `Mitglieder` als CSV speichern (Trennzeichen: `;`, Kodierung: `UTF-8`)
2. **Club Manager → Mitglieder → CSV Import**
3. Datei hochladen

### Via direktem Excel-Upload (laufende Aktualisierung)
1. **Club Manager → 📥 Mitglieder-Import**
2. Aktuelle `.xlsx`-Datei hochladen
3. Modus wählen: „Aktualisieren + Neu anlegen" (gleicht bestehende Mitglieder ab) oder „Nur neue anlegen"
4. Beiträge und Arbeitsstunden werden optional mit übernommen

Unterstützte Spalten (TCRW-Format):
```
Nachname;Vorname;Geb.Datum;Geschlecht;Straße;PLZ;Ort;Telefon;e-mail;
IBAN;Eintritt;Austritt;Grund Eintritt;Grund Austritt;Mitgliedschaft;Kommentar
```

### Mitgliedskategorien anpassen
**Club Manager → Beiträge & Stunden → Tab: Kategorien & Tarife**

Standardkategorien voreingestellt: Familie & Ehepaare, Erwachsene, Jugendliche, Passiv, Ehrenmitglied etc.

---

## Schritt 10 – Jahresbeiträge generieren

1. **Beiträge & Stunden → Tab: Beiträge**
2. Jahr wählen
3. *„Beiträge [Jahr] generieren"* klicken
4. Für jedes aktive Mitglied wird ein Beitragsdatensatz angelegt
5. Bezahlte Beiträge per ✓-Button abhaken
6. **SEPA XML exportieren** → Datei an Bank übermitteln

---

## Schritt 11 – Öffentlicher Veranstaltungskalender

Grafische Übersicht aller Buchungen für Webseitenbesucher, basierend auf FullCalendar:

```
[club_calendar]                              Alle Plätze, Monatsansicht
[club_calendar view="timeGridWeek"]          Wochenansicht mit Uhrzeiten
[club_calendar court="1"]                    Nur ein bestimmter Platz
[club_calendar view="listWeek" height="400"] Listenansicht
```

Lädt die Daten direkt aus den iCal-Feeds – keine zusätzliche Konfiguration nötig.

---

## Schritt 12 – iCal für Home Assistant / Heizung

1. **Einstellungen → iCal-Feeds**
2. Token-Schutz aktivieren (empfohlen)
3. URL aus der Tabelle kopieren (jede Ressource hat eine eigene URL, auch neu angelegte automatisch)
4. In Home Assistant eintragen:

```yaml
calendar:
  - platform: ics
    name: "Platz 1"
    url: "https://deine-domain.de/?tb_ical=1&court=1&token=DEIN_TOKEN"
```

5. Automation basierend auf Kalender-Events erstellen

---

## Schritt 13 – Progressive Web App (PWA)

### Für Besucher (iOS Safari)
1. Buchungsseite aufrufen
2. Teilen-Symbol → *„Zum Home-Bildschirm"*
3. App wird installiert

### Für Besucher (Android Chrome)
1. Buchungsseite aufrufen
2. Banner „App installieren" erscheint automatisch
3. Oder: Menü → *„App installieren"*

### Direkte App-URL
`https://deine-domain.de/?tb_app=1`

---

## Schritt 14 – Ressourcen verwalten

**Club Manager → Plätze & Typen**

- Eigene Ressourcentypen anlegen (z.B. Squashplatz, Kraftraum) mit Emoji-Icon und Farbe
- Plätze/Ressourcen anlegen, bearbeiten, deaktivieren/aktivieren oder endgültig löschen
- Jede Ressource hat automatisch eine eigene iCal-URL, direkt kopierbar

---

## Wartung & Updates

### Manueller Cleanup
Der automatische Cron läuft täglich. Manuell anstoßen:
```php
do_action('tb_cleanup_cron');
```

### Datenbankupdate nach Plugin-Update
Beim Aktivieren und nach Updates wird `TB_Database::install()` automatisch ausgeführt, inklusive versionsspezifischer Migrationen – bestehende Daten und individuelle Anpassungen (z.B. eigene E-Mail-Texte) bleiben erhalten.

### Backup
Vor Updates empfohlen:
- Datenbank-Backup (alle `wp_tb_*` Tabellen)
- Plugin-Ordner sichern

---


## Schritt 15 – Mitglieder-Einstellungen, Jubiläen & Geburtstage

**Club Manager → Verwaltung → 👤 Mitglieder-Einstellungen**
- **Eintritts-/Austrittsgründe** pflegen (Auswahllisten für das Mitgliedsformular; bisherige Freitext-Werte werden beim Update automatisch übernommen)
- **Altersstufen** der Statistik anpassen (Von/Bis; oberste Stufe ohne „Bis“ = offen). Änderungen wirken sofort auf die Altersstruktur-Diagramme.

**Austritt erfassen:** In der Mitgliederliste beim Mitglied auf **🚪 Austritt**:
- **Kündigung vormerken** (Standard): Eingangsdatum der Kündigung angeben, der Austritt zum Jahresende wird berechnet. Das Mitglied bleibt bis dahin aktiv und beitragspflichtig und wird danach automatisch inaktiv (Badge „📅 Austritt zum …“ in der Liste). Zurücknehmen: im Mitgliedsformular „Geplanter Austritt zum“ leeren.
- **Sofortiger Austritt / festes Datum:** Das Mitglied wird sofort inaktiv.
- In beiden Fällen bleibt es in den Statistiken enthalten. „Löschen“ entfernt dagegen endgültig.
- **Kündigungsfrist** unter *Mitglieder-Einstellungen → Kündigung & Austritt* an die Satzung anpassen (Standard: Kündigung bis 30.11. → Austritt zum 31.12. desselben Jahres, sonst Folgejahr).

**Club Manager → Mitglieder → 🎂 Jubiläen & Geburtstage**
- Regeln für Mitgliedschafts-Jubiläen (Jahre 5–100 wählbar) und Geburtstage anlegen; je Regel Tage im Voraus und Empfänger (bei Geburtstagen zusätzlich Kategorien, z.B. Kinder → Jugendtrainer)
- Läuft automatisch einmal täglich per WP-Cron (Sammel-Mail je Regel); „▶ Jetzt testweise prüfen“ löst sofort einen Durchlauf aus
- Voraussetzung: Eintritts- bzw. Geburtsdatum der Mitglieder sind gepflegt; WP-Cron muss laufen (bei wenig Besuchern ggf. echten Server-Cron einrichten)

**Geburtstagsgruß an Mitglieder (optional):** Auf derselben Seite unter „💌 Geburtstagsgruß an die Mitglieder selbst“. Standardmäßig ausgeschaltet. Nach dem Einschalten bekommt jedes aktive Mitglied mit E-Mail-Adresse am Geburtstag eine Glückwunsch-Mail (einmal pro Jahr). Kategorien, Betreff und Text sind einstellbar, mit „Testmail an meine Adresse“ lässt sich vorab prüfen, wie die Mail aussieht. Bei Kindern landet die Mail meist bei den Eltern – ggf. diese Kategorien abwählen.

**Zweite E-Mail-Adresse:** Im Mitgliedsformular „2. E-Mail-Adresse“ (z.B. zweiter Elternteil). Beim Versand über „E-Mail an Mitglieder“ erhält sie automatisch ebenfalls die Nachricht.

### Übersicht & Änderungsprotokoll
- **Club Manager → Betrieb → 🏠 Übersicht:** Startseite des Menüs mit offenen To-dos und Tageskennzahlen (je nach Rechten des Nutzers).
- **Club Manager → Verwaltung → 📜 Änderungsprotokoll** (nur Administratoren): zeigt, wer wann was geändert hat. Bankdaten erscheinen nie mit Werten, Einträge werden nach 24 Monaten automatisch gelöscht.

### Datenschutz
- **Datenauskunft:** Im Mitgliedsformular (nur Administratoren) „📄 Datenauskunft (HTML)“ bzw. „⬇ JSON“ – enthält alle zu dieser Person gespeicherten Daten.
- **Löschanfrage:** Ausgetretene Mitglieder lassen sich im Mitgliedsformular mit „🔒 Anonymisieren“ unwiderruflich anonymisieren (Beitragsbuchungen und Statistik bleiben erhalten).
- **Automatische Bereinigung:** *Mitglieder-Einstellungen → Datenschutz* – ein/aus (Standard: aus), Frist in Jahren ab Austritt und Modus (Anonymisieren empfohlen / Vollständig löschen). Dort sieht man vorab, welche Mitglieder aktuell betroffen wären. Fristen bitte mit Kassenwart/Steuerberater abstimmen.

### Spenden & Zuwendungsbestätigungen
**Club Manager → Finanzen & Auswertung → 🎁 Spenden** (nur Administratoren):
1. Tab **Einstellungen:** Vereinsdaten, den Aussteller-Kasten der Bestätigung (z.B. „Tennisclub Beispielstadt“ / „12345 Beispielstadt“), Finanzamt, Steuernummer, angekreuzte Variante, Datum des Bescheids und Zeitraum der Anerkennung eintragen. Das Layout entspricht den bisherigen Bescheinigungen; Stempel und Unterschrift ergänzt ihr nach dem Ausdruck. Optional das Vereinslogo aus der Mediathek wählen (Briefkopf der Vereinbarung und – abschaltbar – Aussteller-Kasten der Bestätigung, zusammen mit der vollständigen Anschrift). Unter „Muster-Vorschau“ lassen sich alle Dokumente mit Beispieldaten bzw. als Blanko-Formular prüfen, bevor echte Bestätigungen erstellt werden. Ohne die Pflichtangaben lässt sich keine Bestätigung erstellen.
2. Tab **Spender:** Spender anlegen (Mitglieder verknüpfbar, Externe möglich). Die vollständige Anschrift ist Pflicht.
3. Tab **Spenden:** Geldspenden erfassen. Für Sachspenden (z.B. Wärmepumpe) die Art „Sachspende“ wählen, genaue Bezeichnung und Wert angeben – sie werden immer einzeln als „Bestätigung über Sachzuwendungen“ bestätigt.
4. Optional Tab **Ehrenamtspauschale** (§ 3 Nr. 26a EStG): In den Einstellungen Höchstbetrag prüfen und bestätigen, dass die Satzung Aufwandsentschädigungen zulässt. Dann pro Person und Jahr die Vereinbarung anlegen, ausdrucken und **vor Beginn der Tätigkeit** unterschreiben lassen. Später die Verzichtserklärung ausdrucken, unterschreiben lassen und „Verzicht erfassen“ – daraus entsteht die Aufwandsspende.
5. Tab **Bestätigungen:** Pro Spender und Jahr „Einzel-/Sammelbestätigung erstellen“, dann „Anzeigen / Drucken“ → im Browser als PDF speichern oder ausdrucken. Eine Kopie bleibt unveränderlich im System. Mitgliedsbeiträge dürfen im Sportverein nicht bestätigt werden.

### Mitgliederbereich (optional)
**Club Manager → Verwaltung → 🌐 Mitgliederbereich** – alles ist standardmäßig ausgeschaltet und für Mitglieder unsichtbar.
1. Hauptschalter einschalten und die gewünschten Funktionen wählen: **Selbstauskunft** (Adresse, Telefon, E-Mail; optional auch **Bankverbindung**, nur Administratoren genehmigen) und/oder **Arbeitsstunden melden**. Optional E-Mail-Adressen für die Benachrichtigung bei neuen Anträgen eintragen.
2. „Seite als Entwurf anlegen“ (enthält den Shortcode `[club_portal]`), prüfen und veröffentlichen; auf Wunsch im Menü verlinken.
3. Mitglieder melden sich mit ihrem Website-Konto an (entsteht automatisch beim Anlegen eines Mitglieds mit E-Mail; „Passwort vergessen / erstmals festlegen“ auf der Seite). Die Einstellungsseite zeigt, wie viele Mitglieder bereits ein Konto haben.
4. Anträge erscheinen unter **Mitglieder → 📥 Anträge** (und im Dashboard) und werden dort genehmigt oder abgelehnt; das Mitglied erhält eine E-Mail. Das Menü „Anträge“ gibt es nur, solange mindestens eine Funktion eingeschaltet ist.

### Buchungs-Erinnerung & Warteliste (optional)
**Club Manager → Betrieb → 🔔 Erinnerung & Warteliste** – beide Funktionen sind ausgeschaltet.
- **Erinnerung:** einschalten und die Vorlaufzeit (Standard 24 Stunden) wählen. Gesendet wird einmal pro Buchung an den Buchenden, inkl. Stornolink; Serientermine optional.
- **Warteliste:** einschalten, Vorrang-Dauer wählen (Standard 3 Stunden) und den Link zur Seite mit dem Buchungskalender eintragen. Im Kalender sind belegte Slots dann anklickbar. Wird ein Termin frei, erhält der Erste auf der Liste eine E-Mail, danach der Nächste. Es wird nie automatisch gebucht.
- Beides läuft über einen stündlichen WP-Cron; bei sehr wenig Seitenaufrufen ggf. einen echten Server-Cron einrichten.

### Module, Zählerstände und Systemstatus (optional)
- **Verwaltung → 🧩 Module:** Hier schaltest du optionale Bereiche ein (alle sind standardmäßig aus). Aktuell: **Zählerstände**.
- **Zählerstände:** Nach dem Einschalten unter **Betrieb → Zählerstände** im Reiter „Zähler" die Zähler anlegen (Strom, Wasser … beliebig viele). Ablesungen erfassen die Helfer mit dem Recht „Zählerstände erfassen und ansehen", gern am Handy mit Foto. Foto-Download, automatische Foto-Löschung (Vorschlag 3 Jahre) und monatliche Erinnerung stehen im Reiter „Einstellungen & Fotos". Optional (Standard aus): Unter „Einstellungen & Fotos“ lässt sich die automatische Auslesung des Zählerstands vom Foto einrichten – Anbieter wählbar: **Google Gemini** (kostenloser Tarif, Schlüssel aus Google AI Studio, aistudio.google.com) oder **Claude** (Anthropic, Guthaben, console.anthropic.com). Der Vorschlag muss immer bestätigt werden. Dort stellst du auch die **Fotogröße** ein (Standard 1800 px wie bisher, „Sparsam“ 1280 px empfohlen) und kannst vorhandene Fotos nachträglich verkleinern. Stromzähler dürfen standardmäßig rückwärts laufen (Einspeisung, Häkchen „Zähler kann rückwärts laufen“, pro Zähler abschaltbar). Alte Zählerfotos lassen sich im Reiter „Nachträglich erfassen“ eintragen (das Aufnahmedatum wird aus den Fotos vorgeschlagen). Für eine automatische Übermittlung (z. B. Shelly über Home Assistant) beim Zähler die Schnittstelle aktivieren.

**Mängelmeldung und Inventar (optional, Standard aus):** Unter *Verwaltung → Module* einschalten. Für Meldungen per QR-Code eine Seite mit `[club_defects]` anlegen, unter *Mängel → Einstellungen & QR-Codes* das öffentliche Formular einschalten, die Seitenadresse und die Orte eintragen und die QR-Codes drucken (Captcha unter *Einstellungen* dringend empfohlen). Die Meldung im Mitgliederbereich hat einen eigenen Schalter. Erinnerungen für Prüftermine und Ausleihen unter *Inventar → Einstellungen*. Helfern die Rechte „Mängel bearbeiten“ bzw. „Inventar pflegen und verleihen“ geben.

**Vorstandsbericht und Platzauslastung:** unter *Finanzen & Auswertung*, sofort nutzbar (Recht „Berichte einsehen“; Finanzen nur für Administratoren). Die Saison für die Auswertung (Standard April–Oktober) unten auf der Seite *Platzauslastung* festlegen. Den regelmäßigen Versand per E-Mail (Standard aus) unter *Vorstandsbericht → Versand per E-Mail* einschalten und mit „Test an meine Adresse“ prüfen.

**Protokolle (optional, Standard aus):** unter *Verwaltung → Module* einschalten, Helfern das Recht „Protokolle schreiben und freigeben“ geben. Unter *Protokolle → Einstellungen* optional die Mindestzahl für die Beschlussfähigkeit hinterlegen und den Reiter „Protokolle“ im Mitgliederbereich einschalten. Für die Übernahme von Word-Dateien braucht der Server die PHP-Erweiterungen ZIP und DOM (Standard bei fast allen Hostern; der Systemstatus zeigt ZIP).

**Vereinsdokumente (optional, Standard aus):** unter *Verwaltung → Module* einschalten, Helfern das Recht „Vereinsdokumente pflegen und freigeben“ geben. Satzung anlegen, Word-Datei hochladen, „gültig ab“ eintragen und freigeben. Für den Link im Beitrittsformular das Dokument „öffentlich abrufbar“ setzen und unter *Vereinsdokumente → Einstellungen* auswählen.

**Posteingang für Rundmails (optional, Standard aus):** Voraussetzung sind IMAP-Server und Zugangsdaten des Vereinspostfachs unter *Verwaltung → Einstellungen → E-Mail*. Dann unter *E-Mail an Mitglieder → Posteingang → Einstellungen* einschalten, am besten die erlaubten Absender (Vorstandsadressen) eintragen und „Verbindung testen“. Empfehlung: ein eigenes Postfach wie rundmail@… anlegen, an das Mails zum Weiterleiten geschickt werden. Die PHP-Erweiterung „imap“ wird nicht benötigt.
- **Verwaltung → 🩺 Systemstatus:** Prüft, ob alles sauber läuft (Server, Hintergrundaufgaben, Mail, Datenbank) und sendet auf Wunsch eine Testmail. Für Fotos wird der Ordner `wp-content/uploads/tb-private/` angelegt (nicht öffentlich abrufbar); die PHP-Erweiterung „zip" wird für den Foto-Download gebraucht.

## Fehlerbehebung

| Problem | Lösung |
|---|---|
| Slots laden nicht | JavaScript-Fehler in Browser-Konsole prüfen; jQuery muss geladen sein |
| Captcha-Widget unsichtbar | Settings prüfen: Site Key gesetzt, "Captcha aktivieren" angehakt; Plugin neu laden |
| Stripe-Webhook schlägt fehl | SSL prüfen; Webhook-URL ohne Redirect; Secret prüfen |
| PayPal-Sandbox-Fehler | Sandbox-Modus in Einstellungen aktiv; Test-Konto bei developer.paypal.com anlegen |
| iCal leer | Token prüfen; Buchungen müssen Status `confirmed` haben |
| Icons fehlen | GD-PHP-Erweiterung aktivieren; Plugin deaktivieren und reaktivieren |
| Mitglieder-Import schlägt fehl | CSV muss UTF-8 sein; Semikolon als Trennzeichen; erste Zeile = Header |
| Excel-Import (.xlsx) schlägt fehl | ZipArchive-PHP-Erweiterung muss aktiviert sein |
| PWA nicht installierbar | HTTPS erforderlich; manifest.json muss erreichbar sein |
| Freigabe-Mail kommt nicht an | Freigeber E-Mail in Einstellungen prüfen; Spam-Ordner prüfen; manuelle Freigabe über ✓-Button in der Mitgliederliste nutzen |
| Helfer sieht zu viel/zu wenig | Capabilities unter Helfer & Rechte prüfen; sensible Bereiche sind immer Admin-only, unabhängig von Checkboxen |
| Kritischer Fehler nach Update | `WP_DEBUG` in `wp-config.php` aktivieren (`define('WP_DEBUG', true); define('WP_DEBUG_LOG', true);`), Fehler in `wp-content/debug.log` nachsehen |

## Sprache

Ist die Website auf Englisch gestellt, erscheinen Formulare, Kalender und E-Mails automatisch auf Englisch. Mit Einstellungen → Technik → Sprache lässt sich Deutsch oder Englisch fest vorgeben.
