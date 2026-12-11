# Überblick

## Was ist der Club Manager?

Der **Club Manager** ist die Vereinssoftware auf der Webseite deines Sportvereins – für jede Sportart. Er bündelt an einem Ort, was früher in Listen, Mails und Zetteln verteilt war:

- **Platzbuchung** und Belegungskalender für Mitglieder und Gäste
- **Mitgliederverwaltung** mit Beitritt, Austritt, Beiträgen und Arbeitsstunden
- **E-Mails** an Mitglieder, automatische Erinnerungen zu Jubiläen und Geburtstagen
- **Spenden** mit Zuwendungsbestätigungen
- **Auswertungen** für Vorstand und Kassenwart

Dieses Handbuch erklärt die täglichen Aufgaben Schritt für Schritt. Es richtet sich an **Vorstand und Vereinshelfer**, ohne technisches Vorwissen. Farbige Kästen kennzeichnen bei Bedarf **Tipps** (grün), **Achtung**-Hinweise (rot) und **Hinweise** mit Hintergrundwissen (blau).

## Anmelden und Orientierung

1. Melde dich auf der Webseite im Backend an (Adresse deiner Webseite mit dem Zusatz `/wp-admin`).
2. Links im Menü findest du den Punkt **Club Manager**. Ein Klick öffnet die **Übersicht**.
3. Unter „Club Manager" klappt das Menü auf. Es zeigt **je Bereich einen Eintrag**. Die Seiten eines Bereichs stehen oben auf der Seite als **Reiter** (zum Beispiel unter *Buchungen* die Reiter Wiederkehrend, Sperrzeiten, Plätze …). Zahlen im Menü (etwa offene Anträge) zeigen, dass dort etwas wartet.

<div class="menumap">
<div class="mg"><h4>Tagesgeschäft</h4><ul><li><b>Übersicht</b></li><li><b>Buchungen</b>: Buchungen · Wiederkehrend · Sperrzeiten · Plätze &amp; Ressourcen · Erinnerung &amp; Warteliste</li><li><b>Mitglieder</b>: Mitglieder · Anträge · Antrags-Archiv · Jubiläen &amp; Geburtstage · Dubletten · Import · Mitgliederbereich · Mitglieder-Einstellungen</li><li><b>E-Mail</b> an Mitglieder</li></ul></div>
<div class="mg"><h4>Geld &amp; Zahlen</h4><ul><li><b>Finanzen</b>: Kassierer-Start · Beiträge &amp; Stunden · Spenden</li><li><b>Auswertungen</b>: Berichte · Vorstandsbericht · Platzauslastung</li></ul></div>
<div class="mg"><h4>Anlage &amp; Unterlagen</h4><ul><li><b>Anlage &amp; Geräte</b>: Mängel · Inventar · Zählerstände <em>(optional)</em></li><li><b>Protokolle &amp; Dokumente</b> <em>(optional)</em></li></ul></div>
<div class="mg"><h4>Verwaltung &amp; Hilfe</h4><ul><li><b>Verwaltung</b>: Einstellungen · Module · Helfer &amp; Rechte · Anmeldung &amp; Sicherheit · Helfer-Bereich · Systemstatus · Änderungsprotokoll</li><li><b>Hilfe</b> (dieses Handbuch)</li></ul></div>
</div>

Die **Einstellungen** sind in Reiter aufgeteilt: *Verein*, *Buchung &amp; Kalender*, *Zahlung &amp; SEPA*, *E-Mail*, *Mitglieder* und *Technik*. Alle Reiter werden mit einem Klick zusammen gespeichert.

!!! note "Du siehst nicht alles?"
    Das ist Absicht. Jeder sieht nur die Menüpunkte, für die er berechtigt ist. Ein Helfer mit dem Recht „Mitglieder einsehen" sieht zum Beispiel keine Bankdaten und keine Einstellungen.


!!! tip "Rückmeldungen sehen"
    Meldungen wie „Gespeichert" oder eine Fehlermeldung erscheinen oben auf der Seite. Hast du weiter unten einen Knopf gedrückt und die Meldung liegt außerhalb des sichtbaren Bereichs, erscheint sie **zusätzlich unten am Bildschirm**: Erfolg verschwindet nach einigen Sekunden, **Fehler und Warnungen bleiben**, bis du sie mit × schließt. Ein Tipp auf den Text springt zur Meldung. Im Mitgliederbereich und im Helfer-Bereich scrollt die Seite automatisch zur Meldung.

!!! tip "Hilfe im Club Manager"
    Dieses Handbuch steht auch direkt im Club Manager unter **📖 Hilfe** – mit Suche und Inhaltsverzeichnis. Auf jeder Club-Manager-Seite führt der Knopf **❓ Hilfe** neben der Überschrift direkt zum passenden Abschnitt; oben rechts unter „Hilfe" gibt es denselben Link. Dort lässt sich das Handbuch auch als PDF herunterladen. Am Handy steht der Text in voller Breite; der Knopf **☰ Inhalt** unten rechts öffnet das Inhaltsverzeichnis.

## Wer darf was? Die drei Rollen

| Rolle | Wer? | Zugriff |
|---|---|---|
| **Administrator** | Vorstand, technische Betreuung | Alles, einschließlich Bankdaten (IBAN), Einstellungen, Schlüssel und Spenden |
| **Vereinshelfer** | Trainer, Kassenwart, Schriftführer … | Nur die Bereiche, die einzeln freigegeben wurden (siehe Kapitel „Helfer & Rechte") |
| **Tennis-Mitglied** | Alle Mitglieder mit Website-Konto | Kein Backend. Nur Buchung und – falls eingeschaltet – der Mitgliederbereich |

## Die wichtigsten Aufgaben auf einen Blick

| Ich möchte … | Wo? | Wer darf das? |
|---|---|---|
| einen Platz für Pflege oder Turnier sperren | Betrieb → Sperrzeiten | Helfer mit „Buchungen bearbeiten" |
| einen regelmäßigen Termin (Training) anlegen | Betrieb → Wiederkehrend | Helfer mit „Eigene Serien" oder Buchungsrecht |
| ein Training in den Ferien ausfallen lassen | Wiederkehrend → Serie bearbeiten → Ausnahme-Zeitraum | wie oben |
| eine Buchung stornieren | Betrieb → Buchungen | Helfer mit „Buchungen bearbeiten" |
| ein neues Mitglied aufnehmen | Mitglieder → + Neu (oder Beitrittsantrag freigeben) | Helfer mit „Mitglieder bearbeiten" / „Beitritte freigeben" |
| einen Austritt erfassen | Mitglieder → Austritt in der Zeile | Helfer mit „Mitglieder bearbeiten" |
| eine Rundmail an alle Mitglieder senden | Mitglieder → E-Mail an Mitglieder | Helfer mit „E-Mail an Mitglieder senden" |
| eine erhaltene Mail an alle Mitglieder weiterleiten | E-Mail an Mitglieder → Posteingang → Als Rundmail übernehmen | Helfer mit „E-Mail an Mitglieder senden" |
| fehlende Bankverbindungen finden | Mitglieder → Hinweis „ohne Bankverbindung" → Anzeigen | Helfer mit „Mitglieder bearbeiten" |
| Beiträge erzeugen und einziehen | Finanzen → Beiträge & Stunden | nur Administratoren |
| eine Spendenbescheinigung erstellen | Finanzen → Spenden | nur Administratoren |
| Auswertungen ansehen | Finanzen → Berichte | Helfer mit „Berichte einsehen" |
| einen Antrag aus dem Mitgliederbereich bearbeiten | Mitglieder → Anträge | je nach Antrag (siehe „Mitgliederbereich") |
| ein Foto zu einer vorhandenen Ablesung nachreichen | Zählerstände → Verlauf → Foto nachreichen | Helfer mit „Zählerstände erfassen" |
| alte Zählerfotos nachträglich eintragen | Zählerstände → Nachträglich erfassen | Helfer mit „Zählerstände erfassen" |
| einen Zählerstand vom Foto vorschlagen lassen | Zählerstände → Ablesung erfassen → Zählerstand vom Foto lesen (wenn eingerichtet) | Helfer mit „Zählerstände erfassen" |
| einen Zählerstand erfassen (Strom, Wasser) | Betrieb → Zählerstände (Modul muss eingeschaltet sein) | Helfer mit „Zählerstände erfassen" |
| Fotos der Zählerstände der letzten Jahre herunterladen | Zählerstände → Einstellungen & Fotos | nur Administratoren |
| Speicherplatz der Zählerfotos verringern | Zählerstände → Einstellungen & Fotos → Fotogröße | nur Administratoren |
| einen Zähler als rückwärts laufend kennzeichnen | Zählerstände → Zähler → Bearbeiten | nur Administratoren |
| einen Mangel melden oder bearbeiten | Betrieb → Mängel | Helfer mit „Mängel bearbeiten" |
| QR-Codes für Plätze und Clubhaus drucken | Mängel → Einstellungen & QR-Codes | nur Administratoren |
| einen Gegenstand ins Inventar aufnehmen | Betrieb → Inventar → Gegenstand anlegen | Helfer mit „Inventar pflegen und verleihen" |
| eine Prüfung oder Wartung eintragen | Inventar → Gegenstand öffnen → Prüfung erfassen | wie oben |
| etwas an ein Mitglied verleihen | Inventar → Gegenstand öffnen → Ausleihe | wie oben |
| eine Inventarliste für die Versicherung | Inventar → CSV für Versicherung/Excel | wie oben |
| eine Rechnung zum Gegenstand ablegen | Inventar → Gegenstand öffnen → Belege und Dokumente | Helfer mit „Inventar pflegen und verleihen" |
| neue Anschaffungen aus einer Rechnung ins Inventar übernehmen | Inventar → Aus Rechnung übernehmen (Einzelfunktion einschalten) | Helfer mit „Inventar pflegen und verleihen" |
| einen Festdienst (z. B. Kirmes) planen und Helfer eintragen lassen | Mitglieder → Dienstpläne | Helfer mit „Arbeitsstunden erfassen“ |
| eine Veranstaltung planen, einladen und Zu-/Absagen verwalten | Mitglieder → Veranstaltungen | Recht „Veranstaltungen verwalten“ |
| Getränke und Verzehr erfassen und monatlich abrechnen | Finanzen → Getränke & Verzehr | Recht „Getränke & Verzehr verwalten“ |
| einen Bericht für die Mitgliederversammlung | Finanzen & Auswertung → Vorstandsbericht → Druckansicht / PDF | Helfer mit „Berichte einsehen" (ohne Finanzen) |
| den Bericht regelmäßig per Mail bekommen | Vorstandsbericht → Versand per E-Mail | nur Administratoren |
| sehen, wann die Plätze voll oder leer sind | Finanzen & Auswertung → Platzauslastung | Helfer mit „Berichte einsehen" |
| ein Protokoll schreiben | Verwaltung → Protokolle → Neues Protokoll | Helfer mit „Protokolle schreiben und freigeben" |
| ein Word-Protokoll übernehmen | Protokolle → Neues Protokoll → Aus Word- oder Textdatei | wie oben |
| einen früheren Beschluss finden | Protokolle → Beschlusssammlung | wie oben |
| die Satzung hinterlegen oder ändern | Verwaltung → Vereinsdokumente | Helfer mit „Vereinsdokumente pflegen und freigeben" |
| am Handy einen Zählerstand erfassen (Helfer) | Helfer-Seite auf der Webseite → Zählerstände | Helfer mit „Zählerstände erfassen" |
| am Handy einen Mangel bearbeiten oder erledigen (Helfer) | Helfer-Seite → Mängel | Helfer mit „Mängel bearbeiten" |
| am Handy eine Prüfung eintragen oder etwas ausleihen (Helfer) | Helfer-Seite → Inventar | Helfer mit „Inventar pflegen und verleihen" |
| als Platzwart einen Platz sperren (z. B. nass) | Helfer-Seite → Platzwart → Plätze sperren | Helfer mit „Buchungen bearbeiten/stornieren" |
| als Mitglied einen Mangel melden | Helfer-Seite → Mangel melden (wenn eingeschaltet) | jedes angemeldete Mitglied |
| sehen, was sich an der Satzung geändert hat | Vereinsdokumente → Dokument → Änderungen | wie oben |
| prüfen, ob technisch alles läuft | Verwaltung → Systemstatus | nur Administratoren |
| nachsehen, wer etwas geändert hat | Verwaltung → Änderungsprotokoll | nur Administratoren |

## Die Übersicht

Die **Übersicht** ist deine Startseite. Sie zeigt, was jetzt zu tun ist. Welche Karten du siehst, hängt von deinen Rechten ab.

- **Was ist zu tun?** ganz oben über die volle Breite – Dringendes (⚠, zum Beispiel ein gefährlicher Mangel oder eine IBAN mit Tippfehler) steht zuerst. Je nach Rechten und eingeschalteten Bereichen: offene Beitrittsanträge, Anträge aus dem Mitgliederbereich, Mitglieder ohne Bankverbindung, vorgemerkte Austritte, offene und dringende Mängel, fällige Prüfungen und überfällige Ausleihen, **Beiträge noch nicht eingezogen** (führt direkt in den Probelauf), ab Oktober Mitglieder mit fehlenden Arbeitsstunden, Zähler seit über 5 Wochen nicht abgelesen, neue Mails im Posteingang, Protokoll-Entwürfe. **öffnen →** führt direkt zur passenden Liste. Ist nichts offen, steht dort „Alles erledigt".
- **Kennzahlen:** aktive Mitglieder und Buchungen der Woche.
- **Heute auf der Anlage:** alle heutigen Buchungen.
- **Anstehende Geburtstage und Jubiläen:** Geburtstage der nächsten 14 Tage, Jubiläen (5-Jahres-Schritte) der nächsten 30 Tage.
- **Letzte Änderungen:** die jüngsten Einträge im Änderungsprotokoll (nur Administratoren).

# Einrichtung: Checkliste

**Einrichtungsassistent:** Bei einer neuen Installation führt der Assistent (Menü Verwaltung → **Einrichtung**) in sechs Schritten durch die wichtigsten Einstellungen: Verein, Module, Plätze und Zeiten, Mitglieder und Beiträge, SEPA und E-Mail, Zusammenfassung. Jeder Schritt hat **Überspringen**. Mit **Später fortsetzen** verlässt du ihn, mit **Nicht mehr anzeigen** blendest du ihn dauerhaft aus. Bei Installationen, in denen schon Mitglieder oder Buchungen vorhanden sind, wird er nicht von selbst angeboten; du kannst ihn trotzdem im Menü aufrufen. Er überschreibt nichts ohne deine Eingabe. Die Checkliste unten bleibt als Nachschlagewerk bestehen.

Dieses Kapitel ist für die **Ersteinrichtung** durch einen Administrator. Danach brauchst du es nur noch bei Änderungen. Die Reihenfolge ist eine Empfehlung.

## Die Checkliste

| | Aufgabe | Wo |
|---|---|---|
| ☐ | Vereinsname und Vereinslogo für alle Ausdrucke festlegen | Verwaltung → Einstellungen → Verein |
| ☐ | Module auswählen: Was nutzt der Verein (Platzbuchung, Mitglieder, Beiträge …)? | Verwaltung → Module |
| ☐ | Anmeldung absichern: Fehlversuch-Bremse, Captcha, Zwei-Faktor für Administratoren | Verwaltung → Anmeldung & Sicherheit |
| ☐ | Optional: Helfer-Bereich für das Handy einrichten (Seite, Ansicht, Aufgaben) | Verwaltung → Module, dann Verwaltung → Helfer-Bereich |
| ☐ | Öffnungszeiten, Slot-Dauer, Vorausbuchung festlegen | Verwaltung → Einstellungen |
| ☐ | Online-Zahlung nur falls gewünscht: Zahlungsarten (Stripe, PayPal, Mollie) einschalten, Zugangsdaten eintragen, „Verbindung testen" | Verwaltung → Einstellungen → Zahlung & SEPA |
| ☐ | Captcha einrichten (schützt Formulare vor Spam, empfohlen). Das Skript des Anbieters wird nur auf Seiten mit Formular geladen. Bitte den Anbieter (hCaptcha oder Google) in der Datenschutzerklärung nennen. | Verwaltung → Einstellungen |
| ☐ | Plätze und Ressourcen prüfen | Betrieb → Plätze & Ressourcen |
| ☐ | Mitgliedskategorien und Jahresbeiträge prüfen | Finanzen → Beiträge & Stunden → Kategorien & Tarife |
| ☐ | Eintritts- und Austrittsgründe, Altersstufen, Kündigungsfrist pflegen | Verwaltung → Mitglieder-Einstellungen |
| ☐ | Beitrittsformular: Freigeber-E-Mail und Mailtexte | Verwaltung → Einstellungen → Beitrittsformular |
| ☐ | Seiten mit den Shortcodes anlegen (Tabelle unten) | WordPress → Seiten |
| ☐ | Mitglieder importieren | Verwaltung → Mitglieder-Import oder Mitglieder → CSV Import |
| ☐ | Helfer ernennen und Rechte vergeben | Verwaltung → Helfer & Rechte |
| ☐ | Spenden-Einstellungen (Finanzamt, Steuernummer) | Finanzen → Spenden → Einstellungen |
| ☐ | Optionale Module und Funktionen entscheiden (Zählerstände, Mängelmeldung, Inventar, Mitgliederbereich, Erinnerung & Warteliste, Geburtstagsgruß) | Verwaltung → Module bzw. jeweiliges Kapitel |
| ☐ | Systemstatus ansehen und eine Testmail senden | Verwaltung → Systemstatus |

## Umstieg vom alten Plugin-Ordner (nur bei Update von bis v2.74)

Ab v2.75.0 heißt der Ordner **club-manager** (vorher *tennis-booking*). Ablauf: Datenbank-Backup anlegen → das alte Plugin unter *Plugins* **deaktivieren** (nicht „Löschen“, das entfernt alle Vereinsdaten!) → neues ZIP hochladen und aktivieren → prüfen → den alten Ordner erst danach per FTP/Dateimanager löschen. Daten, Einstellungen und Seiten bleiben erhalten. Die Shortcodes `[tennis_…]` laufen weiter; neu sind `[club_booking]`, `[club_calendar]`, `[club_display]`, `[club_join]`, `[club_portal]`, `[club_helper]`, `[club_hours]` und `[club_defects]`.

## Seiten auf der Webseite

Eine Webseite zeigt eine Funktion, sobald du ihren **Shortcode** in eine Seite einfügst. Das ist ein kurzes Stichwort in eckigen Klammern.

| Seite | Shortcode | Wofür |
|---|---|---|
| Platzbuchung | `[club_booking]` | Buchungskalender für Tennisplätze |
| Clubhaus buchen | `[clubhouse_booking]` | optional |
| Meine Buchungen | `[my_bookings]` | Mitglieder sehen und stornieren ihre Buchungen |
| Platzbelegung (öffentlich) | `[club_calendar]` | schöner Kalender für alle Besucher |
| Beitritt | `[club_join]` | Beitrittsformular für Interessenten |
| Display / Kiosk | `[club_display]` | Bildschirm im Eingangsbereich |
| Mitgliederbereich | `[club_portal]` | optional, siehe „Mitgliederbereich" |
| Mangel melden | `[club_defects]` | optional, Ziel der QR-Codes am Platz, siehe „Mängel und Inventar" |
| Arbeitsstunden melden | `[club_hours]` | optional, ohne Anmeldung, siehe „Beiträge und Stunden" |

!!! tip "Seite mit Mitgliederbereich"
    Für den Mitgliederbereich gibt es unter Verwaltung → Mitgliederbereich einen Knopf, der die Seite als **Entwurf** anlegt.

## Wichtig bei E-Mails

Das Mail-System der Webseite legt die **Absenderadresse** fest. Antworten auf Vereinsmails erreichen aber verlässlich den, der im Feld „Antwort an" steht. Dort steht standardmäßig die eigene E-Mail-Adresse des Absenders.

# Buchungen und Plätze

## Buchungen

**Betrieb → Buchungen** zeigt alle Buchungen als Liste. Oben filterst du nach Datum, Platz und Status.

**Eine Buchung ändern oder stornieren**

1. In der Zeile auf **Bearbeiten** klicken, oder den Status direkt in der Zeile ändern.
2. Beim **Stornieren** erhält der Buchende eine E-Mail. Der Termin wird sofort wieder frei.
3. **Löschen** entfernt die Buchung ohne Benachrichtigung. Bitte nur für Fehleingaben verwenden.

**Einen Einzeltermin anlegen**

Über **＋ Neuer Termin** (oben neben der Überschrift; öffnet das Formular „Einzeltermin anlegen" und setzt den Cursor ins erste Feld) kannst du einmalige Termine eintragen, zum Beispiel ein Turnier oder einen Arbeitseinsatz. Ein Platz ist dabei nicht zwingend nötig. Optional hinterlegst du einen Link, der im öffentlichen Kalender erscheint. Das Kästchen „Private Feier" kennzeichnet vermietete Termine. Sie erscheinen im öffentlichen Kalender ohne Namen.

**Buchungen suchen**

Das Suchfeld über der Liste durchsucht **Name, E-Mail, Telefon, Notiz, Platz, Mitglied (Name und E-Mail aus der Mitgliederverwaltung), Benutzerkonto und Buchungsnummer**. Mehrere Wörter werden einzeln gesucht und müssen alle vorkommen („müller platz 3"); Teile eines Wortes genügen. Die Suche gilt im eingestellten **Zeitraum** – findet sie dort nichts, steht neben der Trefferzahl „in allen Zeiträumen suchen". Zusammen mit Platz- und Statusfilter lässt sich eingrenzen.

**Weitere Funktionen**

- **CSV-Export** der Buchungen für Excel.
- **Alle Preise neu berechnen**, falls sich die Preislogik geändert hat.

!!! note "Wer darf das?"
    Ansehen: Recht „Buchungen einsehen". Ändern, stornieren, Einzeltermine: Recht „Buchungen bearbeiten/stornieren".

## Preis einer Buchung von Hand ändern (Nachlass)

Beim Bearbeiten einer Buchung (Bleistift in der Buchungsliste) gibt es das Feld **Preis (€)**. **Leer** bedeutet: Der Preis richtet sich nach dem Tarif (er steht grau im Feld). Trägst du einen Betrag ein, gilt dieser, zum Beispiel 100 statt 150 € für die private Feier; **0** heißt kostenlos. Im Feld daneben kannst du den **Grund** festhalten (z. B. „Nachlass Vorstand“). Der Preis wird bei dieser Buchung mit **✎** gekennzeichnet, später nicht mehr durch „Preise neu berechnen“ oder Tarifänderungen überschrieben und im Protokoll festgehalten. Zum Zurücksetzen das Feld leeren und speichern. Bereits bezahlte Buchungen bleiben „bezahlt“.

## Wiederkehrende Buchungen (Serien)

Für regelmäßige Termine wie Training legst du eine **Serie** an. Sie erzeugt alle Einzeltermine automatisch.

**Eine Serie anlegen**

1. **Betrieb → Wiederkehrend** öffnen.
2. **Titel** vergeben (erscheint im Kalender).
3. Einen oder **mehrere Plätze** ankreuzen. Mehrere Plätze bilden ein **Bündel**, das du gemeinsam bearbeitest.
4. **Wochentage**, **Uhrzeit** und **Zeitraum** (von – bis) festlegen.
5. **Art** wählen: Training oder Veranstaltung. Die Art bestimmt die Farbe im Kalender.
6. Optional: Ausrichtungsgebühr, Kennzeichnung „Private Feier", Link.

**Ausnahmen: einzelne Tage und Zeiträume**

Fällt ein Termin aus, trägst du ihn als **Ausnahme** ein. Es gibt zwei Möglichkeiten:

- **Einzelnes Datum** hinzufügen, zum Beispiel wegen eines Turniers (rote Markierung).
- **Zeitraum** hinzufügen, zum Beispiel für die Sommerpause (orange Markierung). Beide Tage zählen mit.

Beim Speichern werden vorhandene Termine in diesen Tagen entfernt.

!!! tip "Fehler im Formular"
    Fehlt eine Pflichtangabe, bleibt das Formular **ausgefüllt**. Du ergänzt nur das Fehlende, nichts geht verloren.

**Eigene Serien für Helfer**

Mit dem Recht „Eigene wiederkehrende Buchungen" kann ein Helfer Serien anlegen und ändern, die **er selbst** angelegt hat. Fremde Serien sieht er nur an.

## Sperrzeiten

Mit **Sperrzeiten** machst du Plätze zeitweise unbuchbar, zum Beispiel für Platzpflege, Punktspiele oder Turniere.

1. **Betrieb → Sperrzeiten** öffnen.
2. **Plätze** ankreuzen. „Alle Plätze" sperrt auch später neu angelegte Plätze.
3. **Datum** eintragen. Für mehrere Tage zusätzlich ein „bis"-Datum (beide Tage zählen mit).
4. Optional **Uhrzeit** (leer = ganzer Tag) und einen **Grund**.
5. Speichern.

Gesperrte Zeiten sind im Buchungskalender nicht buchbar und erscheinen im öffentlichen Kalender als **roter Balken**. Zum Aufheben klickst du in der Liste auf **Löschen**. Bei mehreren Plätzen wird die ganze Sperre entfernt.

## Plätze und Ressourcen

**Betrieb → Plätze & Ressourcen** (nur Administratoren)

- Neue **Ressourcentypen** anlegen, zum Beispiel Squashplatz oder Kraftraum, mit Symbol und Farbe.
- **Plätze** anlegen, bearbeiten, deaktivieren oder endgültig löschen. Preise und Zeiten stehen je Platz.
- Jede Ressource hat eine eigene **iCal-Adresse**. Damit lassen sich Belegungen zum Beispiel in die Heizungssteuerung übernehmen.

## Der öffentliche Kalender

Der Shortcode `[club_calendar]` zeigt allen Besuchern die Belegung als Kalender. Die **Farben** haben feste Bedeutungen: Jeder Platz hat seine eigene Farbe, Training ist türkis, Veranstaltungen sind violett, Sperrzeiten rot. Mehrere gleichzeitige Termine mit demselben Titel werden zu **einem Block** zusammengefasst.

Der öffentliche Kalender zeigt **keine Beträge** – weder Preise privater Feiern noch Ausrichtungsgebühren. Bei privaten Feiern steht nur „Private Feier", ohne Namen.

Optionen des Shortcodes, zum Beispiel:

```
[club_calendar]                         alle Plätze, Monatsansicht
[club_calendar view="timeGridWeek"]     Wochenansicht mit Uhrzeiten
[club_calendar court="1"]               nur ein bestimmter Platz
```

## Buchungs-Erinnerung und Warteliste (optional)

Beide Funktionen sind **ausgeschaltet**, bis du sie unter **Betrieb → Erinnerung & Warteliste** einschaltest. Sie wirken erst, wenn Mitglieder oder Gäste über den Buchungskalender buchen.

**Buchungs-Erinnerung**

Der Buchende erhält etwa 24 Stunden vor dem Termin (einstellbar) eine E-Mail mit Platz, Zeit und Stornolink. Pro Buchung wird nur einmal erinnert. Serientermine und private Veranstaltungen sind ausgenommen. Wer erst kurz vor dem Termin bucht, bekommt keine überflüssige Erinnerung.

**Warteliste**

1. Belegte Slots im Buchungskalender werden anklickbar („Belegt · Warteliste").
2. Interessenten tragen Name und E-Mail ein und bekommen eine Bestätigung.
3. Wird der Termin frei, erhält der **Erste** auf der Liste eine E-Mail mit Buchungslink und **Vorrang** für einige Stunden (Standard 3). Bucht er nicht, ist der **Nächste** dran.
4. Es wird **nie automatisch gebucht**.

Im Backend siehst du die aktuelle Liste, kannst Einträge entfernen und die Prüfung manuell anstoßen. Einträge werden 30 Tage nach dem Termin gelöscht.

!!! tip "Link zur Buchungsseite"
    Trage in den Einstellungen den Link zur Seite mit dem Buchungskalender ein, sonst führt die Benachrichtigung auf die Startseite.

## Zählerstände (optional)

Mit dem Modul **Zählerstände** liest ihr Strom-, Wasser- und weitere Zähler regelmäßig ab und belegt sie mit einem **Foto**. Das Modul ist **ausgeschaltet**, bis ein Administrator es unter **Verwaltung → Module** einschaltet. Danach erscheint der Menüpunkt **Betrieb → Zählerstände**.

**Zähler anlegen**

1. Reiter **Zähler** öffnen (nur Administratoren) und **Zähler anlegen** wählen.
2. **Name** (zum Beispiel „Wasser Platzbewässerung"), **Art** (Strom, Wasser, Gas, Wärme, Sonstiges), **Einheit** (wird passend vorbelegt), Standort und Zählernummer eintragen.
3. Optional: **Preis je Einheit** für die Kostenanzeige, das Häkchen **Foto ist Pflicht** und das Häkchen **Zähler kann rückwärts laufen** (siehe unten).
4. Für die automatische Auslesung empfohlen: **Stellen vor dem Komma** (zum Beispiel 6) und **Nachkommastellen ignorieren**, wenn die rote Nachkommastelle nicht interessiert. Die KI liefert dann nur die ganze Zahl, und ein Wert mit falscher Stellenzahl fällt sofort auf.

Es gibt keine Obergrenze. Ein neuer Zähler ist sofort einsatzbereit.

**Einen Zählerstand erfassen**

1. Reiter **Ablesung erfassen** öffnen. Am Handy funktioniert das direkt am Zähler.
2. **Zähler** wählen. Darunter steht der letzte Stand zur Kontrolle.
3. **Datum** (steht auf heute) und **Zählerstand** eintragen. Das Komma ist erlaubt.
4. **Foto vom Zähler:** **Foto aufnehmen** öffnet die Kamera, **Vorhandenes Foto wählen** nimmt ein schon gemachtes Foto aus der Galerie.
5. **Zählerstand speichern**.

Das System prüft den Wert: Ein Stand, der **niedriger** ist als der vorherige, oder ein Datum in der **Zukunft** wird abgelehnt. Im Verlauf wird ein **auffällig hoher Verbrauch** gekennzeichnet, damit ein Leck oder ein Tippfehler schnell auffällt.

Hat das Foto ein **Aufnahmedatum** in seinen Daten (bei Handyfotos der Normalfall) und liegt es nicht auf heute, schlägt das System es an: „Das Foto wurde am … aufgenommen. Als Datum der Ablesung übernehmen." Du entscheidest per Klick, ob du das Datum übernimmst.

!!! tip "Zählerwechsel"
    Wird ein Zähler ausgetauscht, erfasst du zuerst den **Endstand alter Zähler** und danach den **Anfangsstand neuer Zähler** (Feld „Art"). Der Verbrauch wird dann korrekt über den Wechsel hinweg gerechnet.

**Zähler, die rückwärts laufen**

Ein alter Stromzähler mit Drehscheibe läuft zurück, wenn die Solaranlage mehr einspeist, als gerade verbraucht wird. Bei Zählern der Art **Strom** ist das Häkchen **Zähler kann rückwärts laufen** deshalb **standardmäßig gesetzt**, bei allen anderen Zählern nicht. Ein Administrator kann es beim Zähler (Reiter **Zähler → Bearbeiten**) jederzeit ändern, zum Beispiel bei einem modernen Stromzähler, der nie zurückläuft – dann werden Tippfehler mit zu niedrigem Stand wieder abgelehnt. Ist das Häkchen gesetzt, gilt:

- Ein **niedrigerer Stand** als vorher wird angenommen und nicht abgelehnt.
- Der Verbrauch seit der letzten Ablesung darf **negativ** sein. Im Verlauf steht dann **↺ Rücklauf** statt einer Warnung.
- In der **Auswertung** gehen die Balken unter die **Nulllinie**. Die Jahressumme ist der echte Saldo aus Bezug und Rücklauf, bei hinterlegtem Preis erscheinen negative Kosten als Gutschrift.

**Alte Zählerfotos nachträglich erfassen**

Liegen noch Fotos früherer Ablesungen auf dem Handy, lassen sie sich in einem Rutsch eintragen:

1. Reiter **Nachträglich erfassen** öffnen, den **Zähler** wählen und die **Fotos** in das Feld **ziehen** oder auswählen. Es dürfen viele Fotos auf einmal sein (empfohlen: bis etwa 60 pro Durchgang).
2. Die Fotos werden **nacheinander** hochgeladen, ein Fortschrittsbalken zeigt den Stand. So scheitert nicht alles, wenn ein einzelnes Foto zu groß ist: Nur dieses wird übersprungen und mit Grund gemeldet.
3. Nach dem Hochladen erscheint eine Liste. Pro Foto wählst du die **Zuordnung**: **Neue Ablesung anlegen** oder das Foto einer **vorhandenen Ablesung ohne Foto** zuordnen. Gibt es zum vorgeschlagenen Datum genau eine passende Ablesung ohne Foto, ist sie schon vorausgewählt. Bei einer neuen Ablesung ist pro Foto das **Datum** schon aus dem Foto vorgeschlagen. Darunter steht, woher es stammt: „Aufnahmedatum laut Foto" ist verlässlich, „Dateidatum" nicht.
4. Bei neuen Ablesungen den **Zählerstand** vom Foto ablesen und eintragen (bei einer Zuordnung zu einer vorhandenen Ablesung ist kein Stand nötig). Mit „verwerfen" löschst du ein Foto, das du nicht brauchst.
5. **Ablesungen speichern.** Die Werte werden nach Datum sortiert und wie üblich geprüft. Zeilen mit einem Fehler (zum Beispiel ein zu niedriger Stand) bleiben offen, die anderen sind gespeichert.

**Ein Foto zu einer bestehenden Ablesung nachreichen**

Im Reiter **Verlauf** steht bei jeder Ablesung ohne Foto der Knopf **Foto nachreichen**: Foto auswählen, hochladen, fertig. Wer das Recht „Zählerstände erfassen" hat, darf fehlende Fotos nachreichen. Ein **vorhandenes** Foto ersetzen oder entfernen dürfen nur Administratoren. Für viele Fotos auf einmal ist die Zuordnung im Reiter „Nachträglich erfassen" bequemer (siehe oben).

!!! note "Wann fehlt das Datum?"
    Fotos, die per Messenger (zum Beispiel WhatsApp) verschickt oder als Screenshot gemacht wurden, enthalten meist kein Aufnahmedatum. Dann trägst du das Datum selbst ein. Nicht zugeordnete Fotos werden nach einem Tag automatisch entfernt.

**Verlauf und Auswertung**

- Im Reiter **Verlauf** siehst du alle Ablesungen mit Verbrauch seit der letzten Ablesung und dem Foto samt Aufnahmedatum. Weicht das Fotodatum um **mehr als zwei Tage** vom Datum der Ablesung ab, steht dort ein Hinweis – ein einfacher Plausibilitäts-Beleg. Administratoren können Einträge korrigieren oder löschen.
- Der Reiter **Auswertung** zeigt den Verbrauch je Monat als Diagramm und Tabelle, mit **Vorjahresvergleich** und – wenn ein Preis hinterlegt ist – den Kosten. Der Verbrauch zwischen zwei Ablesungen wird gleichmäßig auf die Tage verteilt.
- **CSV** exportiert die Ablesungen für Excel.

**Fotos herunterladen und aufräumen** (nur Administratoren, Reiter **Einstellungen & Fotos**)

- **Foto-Download:** Ein Klick liefert alle Fotos eines Zählers (oder aller) als **ZIP** zusammen mit einer Liste der Ablesungen. Vorbelegt sind die **letzten drei Jahre**. So habt ihr einen Nachweis, falls Zählerstände belegt werden müssen.
- **Automatisch löschen:** Fotos älter als eine einstellbare Frist (Vorschlag drei Jahre) werden täglich gelöscht. Die Zählerstände selbst bleiben erhalten. Die Funktion ist **ausgeschaltet**, bis du sie aktivierst.
- **Erinnerung:** Auf Wunsch geht am gewählten Tag des Monats eine Mail an die Ableser mit der Liste der Zähler. Auch sie ist standardmäßig aus.
- **Fotogröße beim Speichern:** Neue Fotos werden beim Hochladen verkleinert. **Standard** (1800 Pixel) entspricht dem bisherigen Verhalten. **Sparsam** (1280 Pixel, empfohlen) braucht meist weniger als die Hälfte des Platzes, die Ziffern bleiben gut lesbar. **Sehr sparsam** (1024 Pixel) ergibt die kleinsten Dateien.
- **Vorhandene Fotos verkleinern:** Ist eine sparsamere Stufe gespeichert, erscheint darunter der Knopf **Vorhandene Fotos jetzt verkleinern**. Er rechnet die schon gespeicherten Fotos herunter und zeigt am Ende, wie viel Platz gespart wurde. Aufnahmedatum und Zuordnung bleiben erhalten.

!!! note "Aufnahmedatum bleibt als Nachweis im Foto"
    Beim Verkleinern bleiben die Aufnahmedaten **in der Fotodatei selbst** erhalten (die sogenannten EXIF-Daten mit Aufnahmedatum und Uhrzeit), ebenso das Dateidatum. Wer ein Foto aus dem ZIP-Download öffnet oder an den Netzbetreiber weitergibt, sieht also weiterhin, wann es aufgenommen wurde. Ein Datum wird dabei nie erfunden: Fehlt einem Foto das Aufnahmedatum von Anfang an (zum Beispiel bei WhatsApp-Fotos), bleibt es auch danach ohne.

!!! warning "Verkleinern ist endgültig"
    Die Originale werden dabei ersetzt. Wer sie behalten möchte, lädt vorher den **Foto-Download** (ZIP) herunter. Bricht der Vorgang ab, einfach noch einmal klicken: Es geht an der Stelle weiter.

**Zählerstand automatisch vom Foto lesen (optional, KI)**

Statt den Stand abzutippen, kann das System ihn vom Foto **vorschlagen**. Die Funktion ist **ausgeschaltet** und wird von einem Administrator unter **Zählerstände → Einstellungen & Fotos → Zählerstand automatisch vom Foto lesen** eingerichtet. Es gibt zwei Anbieter zur Auswahl:

<table style="break-inside: avoid; page-break-inside: avoid"><thead><tr><th>Anbieter</th><th>Kosten</th><th>Schlüssel bekommst du bei</th></tr></thead><tbody>
<tr><td><strong>Google Gemini</strong></td><td>kostenloser Tarif, ohne Zahlungsdaten</td><td>Google AI Studio (aistudio.google.com) mit einem Google-Konto</td></tr>
<tr><td><strong>Claude (Anthropic)</strong></td><td>kein Abo, Guthaben aufladen, Bruchteil eines Cents bis wenige Cent pro Foto</td><td>console.anthropic.com</td></tr>
</tbody></table>

1. **Anbieter** wählen und für ihn den **API-Schlüssel** eintragen. Er wird verschlüsselt gespeichert. Es dürfen auch beide Schlüssel hinterlegt sein, genutzt wird der gewählte Anbieter.
2. **Einschalten**, bei Bedarf **Modell** und **Tageslimit** wählen (Standard 100 Fotos pro Tag).
3. **Speichern**, dann **Verbindung testen**. Getestet wird immer der gespeicherte Anbieter. Darunter zeigt **Letzter Aufruf beim KI-Dienst**, welches Modell gefragt wurde, was der Dienst geantwortet hat und wie lange es gedauert hat.

!!! tip "Gemini-Modell nicht verfügbar?"
    Google erneuert seine Modelle regelmäßig und gibt ältere für neue Schlüssel oft nicht mehr frei. Ein Klick auf **Verfügbare Gemini-Modelle abrufen** holt die Liste der Modelle, die dein Schlüssel nutzen darf, und stellt bei Bedarf gleich das beste Flash-Modell ein. Meldet Google bei einer Auslesung „nicht verfügbar“, wechselt das System auch von selbst auf ein verfügbares Modell (sichtbar im Änderungsprotokoll). Ein Eintrag im Feld **oder eigenes Modell** hat Vorrang vor der Auswahl.

So wird sie benutzt:

- **Beim Erfassen:** Foto wählen, dann auf **Zählerstand vom Foto lesen** klicken. Der Stand erscheint **gelb markiert** als Vorschlag mit einer Angabe zur Sicherheit.
- **Beim Nachträglich-Erfassen:** Der Knopf **Stände von den Fotos lesen** füllt alle Zeilen auf einmal vor.
- **Immer prüfen:** Der Vorschlag wird **nie automatisch gespeichert**. Du vergleichst ihn mit dem Foto und speicherst erst dann. Passt der Wert nicht zur letzten Ablesung (zum Beispiel niedriger als vorher, außer bei einem rückwärts laufenden Zähler) oder ist die Erkennung unsicher, steht ein Warnhinweis dabei. Ist nichts sicher lesbar, bleibt das Feld leer.

!!! warning "Datenschutz und Kosten"
    Für die Auslesung wird das Foto an den gewählten Anbieter übertragen (Google oder Anthropic). **Im kostenlosen Gemini-Tarif darf Google die Fotos zur Verbesserung seiner Dienste verwenden, auch durch menschliche Prüfer.** Für Zählerfotos ist das unkritisch, für Fotos mit Personen, Namen oder Adressen ungeeignet. Bei Claude fallen pro Foto geringe Kosten an, die Fotos werden laut Anthropic standardmäßig nicht zum Training verwendet. Der Vorstand sollte die Nutzung kennen und prüfen, ob sie in die Datenschutzerklärung gehört. Ohne eingetragenen Schlüssel oder bei ausgeschalteter Funktion wird nichts übertragen.

**Automatische Übermittlung (optional, zum Beispiel Home Assistant)**

Ein Gerät wie der Shelly am Stromzähler kann seinen Stand selbst senden. Beim Zähler (Reiter **Zähler → Bearbeiten**) aktivierst du dafür die **Schnittstelle**. Dann erscheinen Adresse, geheimer Token und ein fertiges Beispiel für Home Assistant. Pro Tag wird ein Eintrag gespeichert. Die Schnittstelle gilt nur für diesen Zähler und lässt sich jederzeit abschalten.

!!! note "Wer darf das?"
    Erfassen, Verlauf und Auswertung: Recht „Zählerstände erfassen und ansehen" (zum Beispiel für den Platzwart). Zähler anlegen, Einstellungen, Foto-Download und Löschen: nur Administratoren. Fotos sind nur für Berechtigte abrufbar, nicht öffentlich.

# Mängel und Inventar (optional)

Zwei Module für Anlage und Ausstattung: Mit der **Mängelmeldung** erfährt der Verein schnell, wenn etwas kaputt ist, und behält den Überblick, bis es repariert ist. Die **Inventarliste** zeigt, was der Verein besitzt, was es wert ist, wann es geprüft werden muss und wer gerade etwas ausgeliehen hat. Beide sind **ausgeschaltet**, bis ein Administrator sie unter **Verwaltung → Module** einschaltet. Sie funktionieren einzeln, am besten aber zusammen: Ein Mangel lässt sich einem Gegenstand zuordnen und erscheint dann in dessen Verlauf.

Fotos landen in derselben geschützten Ablage wie die Zählerfotos: nur für Berechtigte sichtbar, beim Hochladen verkleinert, das Aufnahmedatum bleibt im Foto erhalten.

## Mängel melden – drei Wege

| Weg | Wer | Einschalten |
|---|---|---|
| **Backend** | Helfer mit dem Recht „Mängel bearbeiten" und Administratoren | mit dem Modul |
| **Mitgliederbereich** | angemeldete Mitglieder, Reiter **Mangel melden** | Mängel → Einstellungen (zusätzlich muss der Mitgliederbereich an sein) |
| **QR-Code am Platz** | jeder, ohne Anmeldung | Mängel → Einstellungen (öffentliches Formular) |

Gemeldet werden **Ort**, **was kaputt ist**, eine optionale Beschreibung, bis zu **drei Fotos** (Kamera oder Galerie) und – wer will – Name und E-Mail. Das Häkchen **Verletzungsgefahr** macht die Meldung automatisch **dringend**. Mitglieder sehen im Mitgliederbereich auch den Stand ihrer eigenen Meldungen.

**QR-Codes einrichten**

1. Eine Seite mit dem Shortcode `[club_defects]` anlegen und veröffentlichen.
2. **Mängel → Einstellungen & QR-Codes:** das öffentliche Formular einschalten und die Adresse dieser Seite eintragen.
3. Die **Orte** pflegen (ein Ort pro Zeile, zum Beispiel jeder Platz, Clubhaus, Umkleiden). Ohne eigene Liste nimmt das System die aktiven Plätze plus Clubhaus, Umkleiden, Außenanlage und Sonstiges.
4. **Alle QR-Codes zum Drucken** öffnen, drucken, am besten laminieren und aufhängen. Jeder QR-Code öffnet das Formular mit dem passenden Ort schon ausgewählt.

!!! warning "Spamschutz"
    Das öffentliche Formular sollte mit einem **Captcha** laufen (Verwaltung → Einstellungen). Zusätzlich gibt es immer eine unsichtbare Spamfalle, eine Mindest-Ausfüllzeit und eine Grenze von 10 Meldungen je Stunde und Gerät. Fehlt das Captcha, weisen die Einstellungsseite und der Systemstatus darauf hin.

**Benachrichtigung:** Neue Meldungen gehen an die eingetragenen Adressen (zum Beispiel Platzwart und Vorstand) und an den Zuständigen. Dringende Meldungen sind im Betreff mit **DRINGEND** markiert. Auf Wunsch erhalten Meldende eine Eingangsbestätigung und eine Nachricht, sobald der Mangel erledigt ist (Einstellung, standardmäßig aus).

## Mängel bearbeiten

**Betrieb → Mängel** zeigt die offenen Meldungen, dringende zuerst. Neue Meldungen zählt das Menü mit, dringende erscheinen zusätzlich in der Übersicht.

1. Meldung anklicken. Du siehst Beschreibung, Fotos (mit Aufnahmezeit) und den **Verlauf**.
2. **Status** setzen: Neu, In Arbeit, Wartet (Material/Firma), Erledigt oder Kein Mangel.
3. **Dringlichkeit**, **Zuständigen** und bei Bedarf den **Gegenstand** aus dem Inventar wählen. Der neu Zuständige bekommt auf Wunsch eine Mail.
4. Eine **Notiz** ergänzen, zum Beispiel „Ersatzteil bestellt". Jede Änderung landet mit Datum und Namen im Verlauf.
5. Zum Abschließen unter **Erledigt durch / Ergebnis** kurz eintragen, was gemacht wurde, und den Status auf **Erledigt** stellen. Ohne diesen Eintrag lässt sich nicht abschließen.

Ist ein Gegenstand zugeordnet, kann er mit einem Häkchen gleich als **defekt / außer Betrieb** gekennzeichnet werden. Ohne eigenen Zuständigen übernimmt die Meldung den Zuständigen des Gegenstands. Löschen dürfen nur Administratoren.

!!! note "Datenschutz bei Meldungen"
    Name und E-Mail werden nur für Rückfragen und die optionale Rückmeldung gespeichert. Auf Wunsch werden sie bei Meldenden ohne Mitgliedschaft **12 Monate nach Erledigung automatisch entfernt** (Einstellung, standardmäßig aus). Meldungen von Mitgliedern stehen in deren Datenauskunft und werden beim Anonymisieren mit erfasst.

## Die Inventarliste

**Betrieb → Inventar** listet alle Gegenstände mit Inventarnummer, Kategorie, Standort, Anzahl, nächster Prüfung und Wert. Oben stehen die Summen (Anschaffungs- und Zeitwert). Hinter dem Namen sind offene Mängel (Werkzeug-Symbol mit Anzahl) und ausleihbare Gegenstände (Hände-Symbol) markiert.

**Einen Gegenstand anlegen** (Reiter **Gegenstand anlegen**)

- **Bezeichnung**, **Kategorie** und **Standort**. Die Inventarnummer wird automatisch vergeben (INV-0001 …), lässt sich aber ändern.
- **Zuständig:** ein Helfer oder Administrator (bekommt Prüf-Erinnerungen und neue Mängel zu diesem Gegenstand) oder einfach ein Name.
- **Anzahl** und **Status:** in Gebrauch, defekt / außer Betrieb oder ausgemustert (mit Datum und Grund).
- **Anschaffung und Wert:** Datum, Preis je Stück, Lieferant, Zeitwert, Garantie, Häkchen „versichert". Ohne Zeitwert zählt für die Summen der Anschaffungspreis.
- **Prüfung / Wartung:** Intervall in Monaten, nächster Termin und was zu tun ist (zum Beispiel „Prüfung durch Fachfirma" beim Feuerlöscher).
- **Ausleihe:** Häkchen „kann an Mitglieder ausgeliehen werden".
- Optional ein **Foto**.

**Aus Rechnung übernehmen (optional, per KI)**

Ist unter **Verwaltung → Module** die Einzelfunktion **„Inventar: Rechnung per KI auslesen"** eingeschaltet (standardmäßig aus), gibt es im Inventar den Reiter **🧾 Aus Rechnung übernehmen**. Er nutzt denselben KI-Zugang wie die Zählerstände (Zählerstände → Einstellungen & Fotos, zum Beispiel das kostenlose Google Gemini).

1. Rechnung als **PDF oder Foto** hochladen und **Auslesen**.
2. Die **Prüfliste** zeigt Lieferant, Rechnungsnummer, Rechnungsdatum und alle Positionen mit Anzahl und **Bruttopreis je Stück**. Vorausgewählt sind nur langlebige **Gegenstände**; Verbrauchsmaterial (zum Beispiel Bälle), Dienstleistungen, Versand und Rabatte sind sichtbar, aber nicht angekreuzt.
3. **Alles lässt sich ändern**: Bezeichnung, Hersteller, Anzahl, Preis, Kategorie, Standort, „leihbar". Kategorie und Standort lassen sich mit „Für alle gleich setzen" auf einmal eintragen. In der letzten Zeile kann eine fehlende Position ergänzt werden. Über „Rechnung ansehen" lässt sich vergleichen.
4. **Ausgewählte ins Inventar übernehmen**: Die Gegenstände werden angelegt – mit Rechnungsdatum als Anschaffungsdatum und Lieferant samt Rechnungsnummer –, und die **Rechnung hängt bei jedem als Beleg „Rechnung"**. Mit **Verwerfen** wird nichts angelegt.

Ohne Bestätigung legt die KI nie etwas an. Die Rechnung wird zum Auslesen an den gewählten KI-Dienst übermittelt; nicht übernommene Rechnungen löscht der Club Manager nach einem Tag.

**Belege und Dokumente**

Beim Gegenstand lassen sich unter **Belege und Dokumente** beliebig viele Dateien hinterlegen – jeweils mit Art: **Rechnung**, Garantie/Gewährleistung, Bedienungsanleitung, Prüfprotokoll, Vertrag/Wartungsvertrag oder Sonstiges. Erlaubt sind PDF, Word, Text und Fotos (zum Beispiel eine abfotografierte Rechnung). Die Belege liegen geschützt in der Ablage und sind nur für Berechtigte abrufbar. In der Liste zeigt ein Dokument-Symbol, dass Belege vorhanden sind. So ist die Rechnung bei einem Garantie- oder Versicherungsfall sofort zur Hand.

!!! tip "Ausmustern statt löschen"
    Wird etwas verkauft oder entsorgt, den Status auf **Ausgemustert** setzen. Der Gegenstand bleibt mit seinem Verlauf erhalten und fällt aus den Summen heraus. Endgültig löschen können nur Administratoren.

**Der Verlauf je Gegenstand**

Beim Öffnen eines Gegenstands zeigt der **Verlauf** alles, was mit ihm passiert ist, neueste Einträge zuerst: Prüfungen, Wartungen, Reparaturen und Notizen (mit Kosten und optionalem Foto, zum Beispiel Prüfprotokoll oder Rechnung), Ausleihen und die zugeordneten Mängel. Über **Mangel zu diesem Gegenstand erfassen** legst du direkt eine Meldung an.

## Prüfungen und Wartung

1. Gegenstand öffnen, unter **Prüfung, Wartung oder Notiz erfassen** die Art **Prüfung** wählen.
2. Datum, Ergebnis (in Ordnung, Mängel festgestellt, nicht bestanden), optional Kosten, Notiz und **Foto oder PDF** (zum Beispiel Prüfprotokoll oder Rechnung der Reparatur) eintragen.
3. **Eintragen.** Der nächste Termin wird automatisch aus Datum und Intervall berechnet. „Nicht bestanden" setzt den Gegenstand auf **defekt**.

Der Reiter **Prüfungen fällig** zeigt alles, was bald fällig oder überfällig ist. Die Übersicht meldet es ebenfalls.

**Erinnerung per E-Mail** (Inventar → Einstellungen, standardmäßig aus): Einmal täglich prüft das System die Termine und schickt eine Sammelmail an die eingetragenen Adressen und an den Zuständigen des jeweiligen Gegenstands – je Termin nur einmal. Die Vorlaufzeit ist einstellbar (Standard 14 Tage).

## Ausleihe

1. Gegenstand öffnen (er muss als ausleihbar gekennzeichnet und in Gebrauch sein).
2. Unter **Ausleihe** ein **Mitglied wählen** oder den Namen einer anderen Person eintragen, dazu Anzahl, Ausgabe- und Rückgabedatum und eine Notiz (zum Beispiel „Pfand erhalten").
3. **Ausleihen.** Bei mehreren Stück siehst du, wie viele noch frei sind.
4. Bei der Rückgabe **Rückgabe eintragen** klicken.

Der Reiter **Ausleihen** zeigt alles, was gerade verliehen ist. Überfällige Rückgaben sind rot markiert und erscheinen in der Übersicht. Auf Wunsch erinnert das System Ausleihende einmal per Mail, wenn das Rückgabedatum überschritten ist (Inventar → Einstellungen, standardmäßig aus; nur mit bekannter E-Mail-Adresse).

## Inventarliste für die Versicherung

**CSV für Versicherung/Excel** lädt die vollständige Liste mit allen Angaben und dem Gesamtwert je Position herunter, auf Wunsch einschließlich ausgemusterter Gegenstände. Die Datei öffnet sich direkt in Excel.

!!! note "Wer darf was?"
    Mängel ansehen und bearbeiten: Recht **„Mängel bearbeiten"**. Inventar pflegen, Prüfungen eintragen und verleihen: Recht **„Inventar pflegen und verleihen"**. Einstellungen, QR-Code-Einrichtung und endgültiges Löschen: nur Administratoren. Fotos sind nur für Berechtigte abrufbar.

# Mitglieder

## Die Mitgliederliste

**Mitglieder → Mitglieder** ist das Herzstück der Verwaltung.

- **Suchen und filtern:** Suchfeld, Kategorie und Status (standardmäßig „Aktiv"). Über den Feldfilter lassen sich weitere Auswertungen bilden.
- **Hinweis „Mitglieder ohne Bankverbindung":** zeigt, wie viele aktive Mitglieder noch keine IBAN haben (und nicht über jemand anderen zahlen). Der Knopf „Anzeigen" öffnet genau diese Liste. Den Hinweis sehen nur Nutzer, die Mitglieder bearbeiten dürfen.
- **Beitrittsanträge:** Warten Anträge auf Freigabe, erscheint ein Hinweis mit einem Häkchen-Knopf zur Freigabe.
- **Sammelaktionen** für mehrere markierte Mitglieder, zum Beispiel Deaktivieren oder Mitgliedsnummern neu vergeben.
- **CSV-Export und -Import** oben neben dem Titel.

In jeder Zeile stehen **Bearbeiten**, **Austritt** (nur bei aktiven Mitgliedern) und **Löschen**.

!!! warning "Löschen ist endgültig"
    „Löschen" entfernt das Mitglied **mit allen Beiträgen, Arbeitsstunden und Notizen**. Für ausgetretene Mitglieder nutze stattdessen **Austritt**, damit die Statistik erhalten bleibt.

## Ein Mitglied anlegen oder bearbeiten

Über **+ Neu** oder **Bearbeiten** öffnet sich das Formular mit den Stammdaten.

- **Kategorie** bestimmt Beitrag und Auswertungen. Wähle sie sorgfältig.
- **Zweite E-Mail-Adresse:** zum Beispiel für den zweiten Elternteil. Beim Versand über „E-Mail an Mitglieder" wird sie automatisch mit angeschrieben.
- **Eintrittsgrund** und **Austrittsgrund** wählst du aus einer Liste, die unter „Mitglieder-Einstellungen" gepflegt wird.
- **Bezahlt über:** Zahlt ein anderes Mitglied den Beitrag mit (zum Beispiel Familie), wählst du es hier. Das Mitglied braucht dann keine eigene IBAN.
- **Bankdaten (IBAN, BIC, Kontoinhaber, SEPA-Mandat)** sehen und bearbeiten nur Administratoren.

Hat das Mitglied eine E-Mail-Adresse, entsteht automatisch ein **Website-Konto**. Das Mitglied erhält die Zugangsmail der Webseite.

!!! tip "Änderungsverlauf"
    Als Administrator findest du im Formular den Link „Änderungsverlauf dieses Mitglieds anzeigen".

## Austritt

Wenn jemand austritt, nutze den Knopf **Austritt** in der Mitgliederliste. Es öffnet sich ein Dialog mit zwei Möglichkeiten:

**Kündigung vormerken (Standard)**

1. **Eingang der Kündigung** eintragen (steht auf heute).
2. Der **Austrittstermin** wird nach eurer Regel berechnet und lässt sich ändern. Standard: Eine Kündigung bis zum 30.11. gilt zum 31.12. desselben Jahres, eine spätere zum 31.12. des Folgejahres.
3. **Austrittsgrund** wählen und bestätigen.

Das Mitglied bleibt bis zum Termin **aktiv und beitragspflichtig** und wird danach **automatisch inaktiv**. In der Liste erscheint der Hinweis „Austritt zum …". Fürs Folgejahr werden keine Beiträge mehr erzeugt.

**Sofortiger Austritt / festes Datum**

Das Mitglied wird sofort inaktiv, mit dem gewählten Datum als Austrittsdatum.

**Kündigung zurücknehmen:** Im Mitgliedsformular das Feld „Geplanter Austritt zum" leeren und speichern.

!!! note "Statistik"
    Ausgetretene Mitglieder bleiben in den Auswertungen (zum Beispiel Austritte pro Jahr und Austrittsgründe) erhalten.

!!! tip "Kündigungsfrist anpassen"
    Die Frist steht unter Verwaltung → Mitglieder-Einstellungen → „Kündigung & Austritt" und sollte zur Satzung passen.

## Beitrittsanträge und Antrags-Archiv

Interessenten füllen das Beitrittsformular auf der Webseite aus (Seite mit `[club_join]`). Die Auswahl „Art der Mitgliedschaft“ stellst du unter Einstellungen → Beitrittsformular ein: Bezeichnung, zugehörige Mitgliedsart und ob es eine Familienmitgliedschaft ist. Ohne eigene Einstellung gilt die bisherige Standardliste. Auch **Familienmitgliedschaften** mit bis zu sechs weiteren Personen sind möglich.

1. Der Antrag erreicht die **Freigeber-Adresse** per E-Mail, mit einem Direktlink.
2. Ein Klick auf den Link schaltet die Person (bei Familien alle) **sofort aktiv**. Jede Person bekommt eine eigene Mitgliedsnummer, und die **Willkommensmail** geht automatisch raus.
3. Kommt die Mail einmal nicht an, gibt es die **manuelle Freigabe** in der Mitgliederliste über den Häkchen-Knopf.

Im **Antrags-Archiv** (nur Administratoren) liegen alle bisherigen Anträge. Dort lässt sich die Bestätigung bei Bedarf **erneut senden**.

## E-Mail an Mitglieder

Unter **Mitglieder → E-Mail an Mitglieder** schreibst du Rundmails.

1. **Empfänger** wählen: standardmäßig „Nur aktive Mitglieder", optional nach Kategorie. Der Sendeknopf zeigt, an wen die Mail geht.
2. **Absendername** und **Antwort an** prüfen.
3. **Betreff** und **Text** schreiben, bei Bedarf Bilder oder Anhänge hinzufügen.
4. Deine **persönliche Signatur** lässt sich im Formular einmalig hinterlegen.
5. **Versandart** wählen (siehe unten).
6. Mit **Testversand** schickst du dir die Mail vorab selbst.
7. Erst danach auf **Senden** klicken. Ein Fortschrittsbalken zeigt den Versand.

**Versandart**

| | Einzeln | Sammelversand per BCC |
|---|---|---|
| So geht es raus | eine eigene Mail an jedes Mitglied | eine Mail an je bis zu 40 Mitglieder (einstellbar), alle als BCC; die Absenderadresse bekommt dabei nur **eine** Kopie |
| Persönliche Anrede mit {vorname} | ja | nein (Platzhalter werden entfernt) |
| Dauer bei rund 110 Mitgliedern | etwa eine Minute | wenige Sekunden |

In beiden Fällen sieht **niemand die Adressen der anderen**. Beim Sammelversand steht die Absenderadresse im Feld „An". Im Gesendet-Ordner des Vereinspostfachs landet je Rundmail **eine** Kopie.

**Gut zu wissen**

- Niemand sieht die Adressen der anderen – weder beim Einzelversand noch beim Sammelversand.
- **CC (optional):** Eine Person außerhalb des Vereins bekommt **eine** Kopie der Nachricht mit dem Zusatz „[Kopie]", nicht eine pro Mitglied.
- Das **Archiv** zeigt alle gesendeten Rundmails.

## Mails weiterleiten: der Posteingang (optional)

Mails, die alle Mitglieder bekommen sollen – zum Beispiel eine Ausschreibung der Tennisschule –, musst du nicht abtippen. Der Club Manager holt sie aus dem Vereinspostfach ab, und mit einem Klick werden sie zur Rundmail.

**So geht es**

1. Die Mail an das Vereinspostfach **weiterleiten** (am besten ein eigenes Postfach, zum Beispiel rundmail@…).
2. Unter **E-Mail an Mitglieder → Posteingang** auf **Jetzt abrufen** klicken (oder stündlich automatisch). Je Abruf kommen die **20 neuesten** noch nicht übernommenen Mails; warten mehr, sagt der Hinweis „erneut klicken". Die Liste zeigt 20 Mails je Seite, ältere über **Ältere anzeigen**.
3. Mail öffnen, prüfen und **Als Rundmail übernehmen**. Betreff („WG:"/„Fwd:" entfernt) und Text stehen im Formular, der Kopf der Weiterleitung („Von: … Gesendet: … An: …") ist entfernt, eingebettete Bilder bleiben erhalten, **Anhänge** sind angehakt. Als Versandart ist der schnelle **Sammelversand per BCC** vorgewählt.
4. Bei Bedarf Text ergänzen, **Testmail senden**, dann senden. Die **Testmail enthält dieselben Anhänge** wie der echte Versand – die angehakten aus dem Posteingang und alle unter „Anhänge" ausgewählten Dateien; die Rückmeldung nennt die mitgeschickten Dateien. Die Mail ist danach im Posteingang als „verschickt" markiert.

Die Zahl am Knopf **Posteingang** zählt die **ungelesenen** Mails. Eine Mail gilt als gelesen, sobald du sie öffnest; mit „Als ungelesen markieren" zählt sie wieder. Nicht mehr benötigte Mails löschst du über den Papierkorb-Knopf in der Liste, alle schon verschickten auf einmal mit **Verschickte löschen**. Gelöscht wird **endgültig – auch im Postfach**. Wer die Mails im Postfach behalten möchte, nimmt in den Einstellungen das Häkchen „Löschen … auch im Postfach" heraus; dann wird nur im Club Manager gelöscht, und die Mail wird trotzdem nicht erneut abgerufen.

**Einrichten** (nur Administratoren, unten auf der Posteingang-Seite, standardmäßig aus): Posteingang einschalten, optional stündlich abrufen, optional **abgeholte Mails im Postfach als gelesen markieren**, Ordner und Zeitraum. Der Zugang zum Postfach ist derselbe wie unter Verwaltung → Einstellungen → E-Mail (IMAP-Server, Benutzername, Passwort). **Verbindung testen** zeigt, ob es klappt.

!!! tip "Nur erlaubte Absender"
    Trage unter „Nur Mails von diesen Absendern anzeigen" die Adressen der Vorstandsmitglieder ein (oder Domains wie „beispiel.de"). Dann erscheint Spam gar nicht erst im Posteingang.

!!! note "Was im Postfach passiert"
    Das Abrufen verändert im Postfach nichts. Ist „als gelesen markieren" eingeschaltet, werden die übernommenen Mails als gelesen markiert – Mails von nicht erlaubten Absendern bleiben ungelesen und fallen so im Postfach auf. Gelöscht wird im Postfach nur, wenn du eine Mail im Club Manager löschst (Einstellung, standardmäßig an). Ist das Postfach dabei nicht erreichbar, bleibt die Mail an beiden Stellen erhalten und eine Meldung erscheint. Im Club Manager werden abgeholte Mails nach einer einstellbaren Frist (Standard 60 Tage) entfernt. Anhänge mit Programmen (zum Beispiel .exe) werden nie übernommen.

## Jubiläen und Geburtstage

**Mitglieder → Jubiläen & Geburtstage** (nur Administratoren). Die Erinnerungen laufen **täglich automatisch** und gehen als **eine Sammelmail** pro Regel an die eingetragenen Empfänger.

- **Mitgliedschafts-Jubiläen:** Du wählst die Jubiläumsjahre (5 bis 100 in 5er-Schritten), die Vorlaufzeit in Tagen und die Empfänger.
- **Geburtstage:** Du kannst **mehrere Regeln** anlegen. Jede wählt Mitgliedskategorien und eigene Empfänger. So bekommt zum Beispiel der Jugendtrainer die Geburtstage der Kinder und der Vorstand die der Erwachsenen.
- Mit **Jetzt testweise prüfen** löst du einen Durchlauf sofort aus.

**Geburtstagsgruß an die Mitglieder selbst (optional)**

Standardmäßig **ausgeschaltet**. Wenn du ihn einschaltest, erhält jedes aktive Mitglied mit E-Mail-Adresse am Geburtstag eine Glückwunschmail, einmal im Jahr. Kategorien, Betreff und Text sind einstellbar, und mit „Testmail an meine Adresse" prüfst du das Ergebnis.

!!! note "Kinder"
    Bei Kindern landet die Mail meist bei den Eltern. Wähle bei Bedarf die Kinder-Kategorien ab.

## BSB-Bestandserhebung (optional)

Einmal im Jahr müssen Mitgliedsvereine des Badischen Sportbunds Nord ihre Mitglieder melden. Stichtag ist der **1. Januar**, abgegeben wird bis zum **31. Januar** – ausschließlich online im BSB-System. Der Club Manager nimmt dir die Vorarbeit ab: Er stellt die Mitglieder zusammen, prüft sie und erzeugt die **Excel-Datei zum Hochladen**.

**Einschalten:** Verwaltung → Module → „BSB-Bestandserhebung". Standardmäßig aus. Danach erscheint unter **Auswertungen** der Reiter „BSB-Bestandserhebung" (nur Administratoren).

**Abteilungen einstellen (einmalig):** Auf der Seite unten bei „Abteilungen des Vereins" die Sportart(en) ankreuzen, die der Verein meldet. Ein Verein nur mit Tennis wählt **Tennis (83)** – das ist schon voreingestellt, mehr ist nicht zu tun. Bei **mehreren Abteilungen** kreuzt du alle an und wählst eine **Standard-Abteilung**; im Mitgliedsformular erscheint dann das Feld „Abteilungen", in dem du je Mitglied die Sportarten ankreuzt. Wer nichts angekreuzt hat, bekommt die Standard-Abteilung. Wer in mehreren Sportarten aktiv ist, steht in der Datei einmal je Sportart.

**So gehst du vor:**

1. **Prüfbericht ansehen.** Oben zeigt die Seite, wie viele Mitglieder am Stichtag im Verein waren. Rot: **Pflichtangaben fehlen** (ohne Geburtsdatum kann ein Mitglied nicht gemeldet werden). Orange: **Bitte ansehen** – zum Beispiel fehlendes Geschlecht (wird als „O" = ohne Angabe gemeldet), Doppelte oder Ausgetretene ohne Austrittsdatum. Grau: Ein- und Austritte rund um den Stichtag zur Kontrolle. Ein Klick auf den Namen öffnet das Mitglied.
2. **Zahlen prüfen.** „A" ist die Zahl der Mitglieder insgesamt, „B" die Zuordnungen zu Abteilungen (bei einer Abteilung gleich). Dazu eine Tabelle nach **Jahrgang und Geschlecht**, so wie der BSB sie im Online-System abfragt, und der Vergleich mit dem Vorjahr.
3. **Datei erzeugen.** „Mitgliederliste_BE_2027.xlsx erzeugen" – die Datei hat genau den Aufbau der BSB-Vorlage (Blatt „Mitgliederliste", Spalten Name, Vorname, Geschlecht, Geburtsdatum, Abteilungen) und enthält keine Beispieldaten. Sie wird im BSB-System unter Bestandserhebung hochgeladen.
4. **Vereinsdaten im Online-System aktualisieren:** Vereinsdaten und vertretungsberechtigte Personen (nach § 26 BGB, Jugendleiter) – mindestens eine Ansprechperson. Das geschieht beim BSB, nicht im Club Manager.
5. **Als abgegeben markieren.** Dann verschwindet der Hinweis auf der Übersicht. Die gemeldeten Zahlen bleiben unter „Frühere Meldungen" gespeichert.

!!! note "Was zählt zum Stichtag?"
    Gemeldet wird der Stand am 1. Januar. Wer bis zum 31.12. ausgetreten ist, fehlt; wer ab dem 02.01. eintritt, kommt erst im nächsten Jahr. Spätere Veränderungen werden nicht nachgemeldet. Es zählen **alle** Mitglieder: aktive und passive, Ehren-, beitragsfreie und Fördermitglieder sowie jedes Familienmitglied einzeln.

!!! tip "Hinweis"
    Bei einem **erheblichen Mitgliederrückgang** (ab 10 %) oder aufgelösten Abteilungen weist die Seite darauf hin: Bitte am Ende der Online-Meldung unter „Bemerkung zur Bestandsmeldung" kurz begründen. Im **Dezember und Januar** erinnert die Übersicht unter „Was ist zu tun?" an die Meldung, bis sie als abgegeben markiert ist.

## Dubletten, Import und Export

- **Dubletten:** zeigt Mitglieder, die doppelt vorhanden sein könnten, und hilft beim Zusammenführen.
- **Import:** Mitglieder lassen sich als **CSV** (Trennzeichen Semikolon, UTF-8) oder direkt als **Excel-Datei** unter „Mitglieder-Import" einlesen. Dabei kann abgeglichen werden („Aktualisieren und neu anlegen") oder nur Neues angelegt werden.
  **Import-Assistent:** Lade eine Mitgliederliste als Excel (.xlsx) oder CSV hoch. Im zweiten Schritt ordnest du jede Spalte deiner Datei einem Feld zu (Vorname, Nachname, Geburtsdatum, IBAN …; der Club Manager schlägt anhand der Überschriften schon etwas vor). Im dritten Schritt siehst du eine Vorschau und ordnest die Werte deiner Mitgliedsart-Spalte den Mitgliedsarten zu. Vorher ein Backup anlegen. Die hochgeladene Datei wird danach gelöscht. Der „Schnellimport“ im festen Format bleibt daneben bestehen.
- **Export:** CSV-Export der Mitgliederliste.

## Mitglieder-Einstellungen

**Verwaltung → Mitglieder-Einstellungen** (nur Administratoren) pflegt die Auswahllisten:

- **Eintrittsgründe** und **Austrittsgründe:** die Auswahl im Mitgliedsformular und im Austritts-Dialog. Neue Gründe einfach hinzufügen.
- **Altersstufen:** die Gruppen der Altersstruktur-Statistik (Von-/Bis-Alter, die oberste Stufe kann offen bleiben, zum Beispiel „66+"). Neue Stufen erscheinen sofort in den Diagrammen. Die Stufen werden automatisch nach Alter sortiert; Stufen, die sich überschneiden, lassen sich nicht speichern.
- **Kündigung & Austritt:** die Kündigungsfrist.
- **Datenschutz:** die Aufbewahrung ausgetretener Mitglieder (siehe „Datenschutz").

# Finanzen und Auswertung

## Beiträge und Stunden

**Finanzen → Beiträge & Stunden** (nur Administratoren, enthält Bankdaten).

**Kategorien und Tarife**

Hier stehen die Mitgliedskategorien mit Jahresbeitrag, Altersgrenzen, Rabatten (zum Beispiel Zweitmitgliedschaft) und den Regeln für die Arbeitsstunden.

**Jahresbeiträge**

1. Tab **Beiträge** öffnen und das **Jahr** wählen.
2. **Beiträge generieren** klicken. Für jedes aktive Mitglied entsteht ein Beitragsdatensatz. Wer vor Beginn des Jahres austritt, bekommt keinen mehr.
3. Bezahlte Beiträge per Häkchen abhaken.
4. **SEPA-XML exportieren** und bei der Bank einreichen.

**Arbeitsstunden**

Tab **Arbeitsstunden** erfasst geleistete Stunden je Mitglied und zeigt Soll und Ist. Fehlende Stunden lassen sich getrennt per SEPA-XML einziehen. Alle Exporte landen im **Export-Archiv**, damit nichts doppelt eingezogen wird.

**Probelauf vor jedem Einzug:** Die Knöpfe **SEPA-Export Jahresbeitrag** (Tab Beiträge) und **SEPA-Export Arbeitsstunden** (Tab Arbeitsstunden) öffnen zuerst einen **Probelauf**: Wie viele Posten über welche Summe im Einzug wären, welche Mitglieder mit welchem Betrag (IBAN gekürzt, Mandatsreferenz) – und welche **nicht dabei** sind und warum: *keine IBAN*, *IBAN fehlerhaft (Prüfziffer)*, *Betrag 0* oder *schon in Export #…*. Die Namen sind verlinkt, um fehlende Daten nachzutragen. Mit **Probedatei** gibt es dieselbe Datei zum Ansehen, ohne dass etwas archiviert oder markiert wird. Erst **Jetzt exportieren (… Posten, … €)** erzeugt die echte Datei.

**Schutz vor doppeltem Einzug:** Posten, die schon in einer Lastschriftdatei stehen, kommen nicht noch einmal hinein – auch nicht bei einem versehentlichen zweiten Klick. Gibt es nichts Neues, wird keine Datei erzeugt. Mitglieder mit fehlerhafter IBAN werden nicht in die Datei geschrieben (sonst lehnt die Bank oft die ganze Datei ab).

**SEPA-Archiv:** Bei jedem Export unter **Details**: **Datei erneut herunterladen** (gleicher Inhalt und gleiche Nachrichten-ID – reicht man sie versehentlich doppelt ein, erkennt die Bank das) und **Export zurücknehmen (Bank hat abgelehnt)**: Nur wenn die Bank die Datei nicht ausgeführt hat – die Posten werden dann wieder frei für einen neuen Export.

**Testlastschrift für die Bank:** Im Tab **SEPA-Archiv** erzeugt **Testlastschrift für die Bank erzeugen** eine Datei mit genau einer Lastschrift über einen kleinen Betrag (Standard 0,01 €, höchstens 10 €) – im selben Format wie der echte Beitragseinzug. Kontoinhaber, IBAN (am besten das eigene Konto), optional BIC, Fälligkeitsdatum, Lastschriftart, Mandatsreferenz und Verwendungszweck eintragen, **Testdatei herunterladen** und im Onlinebanking des Vereinskontos als Lastschrift-Datei hochladen. Nimmt die Bank sie an und kommt der Betrag nach der Fälligkeit an, passt alles für den echten Einzug. Die Testdatei landet nicht im SEPA-Archiv, ändert keine Beiträge, und die IBAN wird nicht gespeichert. Fehlen Angaben des Vereins (Gläubiger-ID, Name, IBAN des Vereinskontos), sagt die Seite, was noch einzutragen ist.

**Dateiformat:** Standard ist das aktuelle Format **pain.008.001.08**, auf das die deutschen Banken umgestellt haben. Unter Verwaltung → Einstellungen (SEPA) lässt sich das ältere **pain.008.003.02** wählen, falls eine Bank nur dieses annimmt; in der Testlastschrift kann das Format zum Ausprobieren umgeschaltet werden.

**Einzug bei der Bank (Beispiel Volksbank, Online-Banking für Firmen und Vereine):** Datei im Club Manager exportieren → im Online-Banking **Aufträge → Dateiverarbeitung → SEPA-Datei hochladen** → bei der Datei **Beauftragen/Freigeben** → **Anzahl der Posten und Gesamtsumme mit dem Club Manager vergleichen** → mit TAN freigeben. Ausgeführt wird zum Fälligkeitsdatum aus der Datei (beim Beitragseinzug 14 Tage nach dem Export).

**IBAN-Prüfung:** IBANs werden überall vollständig geprüft – Format, Länge bei deutschen IBANs und **Prüfziffer**. Ein Zahlendreher fällt so schon im Beitrittsformular auf und nicht erst als Rücklastschrift.

**Fehlerhafte IBANs:** Im Beitrittsformular erscheint schon beim Tippen ein Hinweis, wenn die IBAN zu kurz/lang ist oder die Prüfziffer nicht stimmt; das Absenden ist dann gesperrt. Im Backend (Mitglied bearbeiten) wird eine fehlerhafte IBAN nicht gespeichert, beim Excel-Import wird sie nicht übernommen und im Ergebnis genannt. **Bereits vorhandene** fehlerhafte IBANs zeigt ein roter Hinweis oben auf der Mitgliederliste und das Dashboard („Mitglieder mit fehlerhafter IBAN“) – **Anzeigen** öffnet genau diese Mitglieder, dort die IBAN korrigieren.

**Weitere Eingabeprüfungen:** Bei typischen Tippfehlern in der E-Mail-Domain (z. B. „gmial.com“) erscheint ein Hinweis „Meintest du …?“ mit Klick zum Übernehmen – er blockiert nichts. Im Backend werden ein Geburtsdatum in der Zukunft oder vor 1900, ein Austritt vor dem Eintritt und eine Postleitzahl ohne 5 Ziffern nicht gespeichert; das Beitrittsformular prüft Geburtsdatum und PLZ ebenso. In SEPA-Dateien werden Umlaute und Sonderzeichen in Namen und Verwendungszweck automatisch umgesetzt (ä → ae, ß → ss), damit die Bank die Datei annimmt.

**Wer muss noch nachzahlen?** Über der Tabelle filtern **Alle**, **Noch offen – müssen nachzahlen** und **Erfüllt** (mit Anzahl). Bei offenen Stunden steht darüber die Summe der fehlenden Stunden und der Nachzahlungen.

!!! tip "Keine Nachzahlung angezeigt?"
    Trage im Reiter „Kategorien & Tarife" bei **Strafe €/Std.** für jede Kategorie mit Pflichtstunden einen Betrag ein. Steht dort 0 €, zählt der Club Manager zwar die fehlenden Stunden, berechnet aber keinen Betrag. Ein gelber Hinweis über der Tabelle nennt solche Kategorien.

**Erinnerung senden:** Im Filter „Noch offen" sind alle angekreuzt, die noch nicht erinnert wurden; Mitglieder ohne E-Mail-Adresse sind markiert und nicht auswählbar. Unter der Tabelle **Erinnerung an die angekreuzten Mitglieder senden** öffnen, Frist, Betreff und Text prüfen. Die Platzhalter {vorname}, {name}, {jahr}, {pflicht}, {geleistet}, {fehlend}, {betrag} und {frist} werden für jedes Mitglied mit seinen eigenen Werten ersetzt. Mit **Testmail an mich** vorab ansehen, dann **Erinnerung senden** – jede Mail geht einzeln raus, mit Fortschrittsanzeige wie bei Rundmails. Danach steht beim Mitglied „erinnert am …", und es ist beim nächsten Mal nicht mehr vorausgewählt. Betreff und Text werden für das nächste Mal gemerkt. Benötigt das Modul „E-Mail an Mitglieder" und das Recht „E-Mail an Mitglieder senden".

!!! note "Mandatsreferenz"
    Die SEPA-Mandatsreferenz wird automatisch vergeben.

!!! note "Helfer-Rechte für Beiträge"
    Die Seite „Beiträge & Stunden" bleibt Administratoren vorbehalten. Die Rechte „Beiträge einsehen" und „Zahlungen als bezahlt markieren" schalten dort aktuell nichts frei. Ob das so bleiben soll, ist eine Entscheidung des Vorstands.

### Mehrere Personen auf einmal erfassen

Unter **Finanzen → Beiträge & Stunden → Arbeitsstunden** gibt es unter „Arbeitsstunden für mehrere Personen auf einmal erfassen" die **Sammelerfassung**, zum Beispiel für einen Arbeitseinsatz: **Datum, Stunden je Person und Tätigkeit** einmal eintragen, dann die Teilnehmer ankreuzen. Mit dem Suchfeld und dem Kategorie-Filter findest du Namen schnell; „Alle angezeigten anhaken" wählt die gefilterte Liste aus. Die Stunden sind sofort bestätigt. Wer denselben Eintrag (Datum, Stunden, Tätigkeit) schon hat, wird übersprungen – ein Doppelklick bucht also nichts doppelt.

### Stunden von der Webseite melden (optional)

Helfer ohne Anmeldung können ihre Stunden selbst melden. Einschalten unter **Verwaltung → Module → „Arbeitsstunden melden ohne Anmeldung (Webseite)"** (standardmäßig aus; setzt „Arbeitsstunden" voraus). Dann eine Seite mit dem Shortcode **`[club_hours]`** anlegen.

**Auf der Webseite:** Datum, Tätigkeit sowie je Person Vorname, Nachname und Stunden. Über **„＋ Weitere Person"** meldet man mehrere Helfer in einem Rutsch (bis zu 15) – die Einzelmeldung ist einfach eine Zeile. Es ist keine Anmeldung nötig; gegen Missbrauch schützen ein unsichtbares Feld, eine Begrenzung je Absender und – falls eingerichtet – das Captcha. Stunden in der Zukunft oder mehr als ein Jahr zurück sind nicht möglich.

**Im Backend:** Meldungen zählen **nicht sofort**. Sie stehen im Reiter Arbeitsstunden unter **„Meldungen von der Webseite"** auf *offen* (und auf der Übersicht unter „Was ist zu tun?"). Zu jeder Meldung schlägt der Club Manager das **Mitglied** vor: **✓** heißt, der Name passt eindeutig (Groß-/Kleinschreibung, Umlaute und „Mueller/Müller" werden gleich behandelt), **≈** heißt, er ist nur ähnlich (Tippfehler, Vor- und Nachname vertauscht) und sollte geprüft werden. Eindeutige Treffer sind schon angehakt. Du kannst das Mitglied in der Liste ändern und dann **„Angehakte bestätigen"** oder **„Angehakte ablehnen"** wählen. Erst beim Bestätigen entstehen die Arbeitsstunden-Einträge. Ein Hinweis warnt, wenn für das Mitglied am selben Tag schon die gleichen Stunden stehen. Unter „Zuletzt bearbeitet" siehst du, was entschieden wurde; ein Jahr nach der Entscheidung werden die Meldungen gelöscht.

**Einstellungen** (nur Administratoren, unter der Liste): E-Mail-Adressen, die bei einer neuen Meldung benachrichtigt werden, und die höchste Stundenzahl je Person.

!!! tip "Wer darf bestätigen?"
    Jeder mit dem Recht „Arbeitsstunden verwalten". Haben Helfer nur bestimmte Mitgliedskategorien, können sie auch nur Mitglieder dieser Kategorien zuordnen.

### Familien: eine Lastschrift je Konto

Mitglieder mit **Bezahlt über** werden im SEPA-Einzug beim Zahler **zu einer Lastschrift** zusammengefasst (gleiche IBAN und Mandatsreferenz). Der Verwendungszweck nennt die enthaltenen Namen. Im Probelauf siehst du die Lastschriften und die Anzahl der Posten. Wer eine Arbeitsstunden-Pflicht hat, steht in der Kategorie-Tabelle (z. B. „Familienmitglied / Partner“ mit 0 Stunden = keine Pflicht).

**Kategorie gewechselt?** Ein Posten, der vor dem Wechsel berechnet wurde, wird beim nächsten **Nachzahlungen erzeugen** sowie automatisch vor jedem Probelauf und Export angepasst oder entfernt – aber nur, solange er noch **offen** und nicht exportiert ist.

### Beiträge folgen Kategorie und Tarif

Wechselt ein Mitglied die Kategorie oder ändert sich der Tarif, werden **offene** Beitragsposten vor dem Probelauf, vor dem Export und beim Erzeugen der Beiträge automatisch angepasst. Bezahlte, erlassene und schon exportierte Posten bleiben unverändert. Ein von Hand geänderter Betrag eines offenen Postens wird dabei wieder auf den Tarif gesetzt.

### Individuelle Befreiung und Erlass

Im Mitglied (**Mitglieder → Bearbeiten**) gibt es zwei Zeilen: **Beitrag individuell** und **Arbeitsdienst individuell**. Wähle *Ganz befreit* (z. B. Ehrenmitglied) oder *Sonderregelung* (eigener Betrag bzw. eigenes Stunden-Soll), trage einen **Grund** ein und, wenn es zeitlich begrenzt ist, **gültig bis Jahr**. Ohne Jahr gilt es unbefristet, bis du es zurücknimmst; nach dem Jahr gilt wieder die Regel der Kategorie. Die Sonderregelung geht allen anderen Regeln (Alter, Zweitmitgliedschaft) vor. Wer aktuell befreit ist, trägt in der Mitgliederliste eine blaue Markierung.

- **Beitrag befreit:** es wird kein Beitragsposten erzeugt; ein schon offener Posten wird beim nächsten Erzeugen/Export automatisch als *erlassen* abgeschlossen.
- **Arbeitsdienst befreit:** Soll 0 Stunden, keine Ersatzzahlung.
- **Einzelnen Posten erlassen:** in der Beitragsliste hat jeder offene Posten den Knopf **Erlassen** (mit Begründung, im Änderungsprotokoll). Erlassene Posten werden weder eingezogen noch erinnert.

## Spenden und Zuwendungsbestätigungen

**Finanzen → Spenden** (nur Administratoren). Der Bereich hat fünf Reiter: **Spenden**, **Spender**, **Ehrenamtspauschale**, **Bestätigungen**, **Einstellungen**.

### Erste Einrichtung

Im Reiter **Einstellungen** trägst du die Angaben des Finanzamts und des Vereins ein:

- **Verein:** Name, Straße, PLZ/Ort, Web, E-Mail für den Briefkopf. Das **Logo** wählst du zentral unter Verwaltung → Einstellungen → Verein; es gilt für alle Ausdrucke.
- **Aussteller-Kasten der Bestätigung:** Name und PLZ/Ort, wie sie auf der Bescheinigung stehen sollen.
- **Gemeinnützigkeit:** Finanzamt, Steuernummer, Art und Datum des Bescheids, Zeitraum der Anerkennung, begünstigter Zweck.
- **Texte:** Verwendungsbestätigung und Hinweistexte entsprechen eurer bisherigen Bescheinigung und sind änderbar.

Ohne die Pflichtangaben (Vereinsname, Straße, PLZ/Ort, Finanzamt, Steuernummer, Bescheid-Datum) lässt sich keine Bestätigung erstellen. Die Seite nennt dir, was noch fehlt.

!!! tip "Muster-Vorschau"
    Oben im Reiter Einstellungen erzeugen Knöpfe **Muster** aller Dokumente mit Beispieldaten (Wasserzeichen „MUSTER"). Es wird nichts gespeichert und keine Nummer vergeben. So prüfst du Layout und Texte gefahrlos, auch die Blanko-Formulare.

### Ablauf einer Spende

1. **Spender anlegen** (Reiter Spender): Mitglieder lassen sich verknüpfen, Externe sind möglich. Die **vollständige Anschrift** (Straße, PLZ, Ort) ist Pflicht.
2. **Spende erfassen** (Reiter Spenden): Datum, Betrag, Zahlungsart, optional Zweck.
3. **Bestätigung erstellen** (Reiter Bestätigungen): Für jeden Spender und jedes Jahr erscheint ein Knopf.
4. **Anzeigen / Drucken**: Die Bestätigung öffnet sich als Seite. Mit Strg+P → „Als PDF speichern" oder Drucken. **Stempel und Unterschrift ergänzt du nach dem Ausdruck.**

**Einzel- und Sammelbestätigung:** Hat ein Spender in einem Jahr mehrere Geldspenden, erzeugt der Knopf eine **Sammelbestätigung** mit Anlage. Bei nur einer Spende ist es eine Einzelbestätigung. Jede Bestätigung bekommt eine **fortlaufende Nummer** (zum Beispiel 2026-0001).

**Stornieren:** Eine Bestätigung lässt sich stornieren. Sie bleibt als „storniert" mit Wasserzeichen erhalten, die Nummer bleibt vergeben, und die Spenden sind wieder offen.

!!! note "Kopie bleibt erhalten"
    Jede ausgestellte Bestätigung wird unveränderlich gespeichert. Auch wenn du später die Einstellungen änderst, sieht ein erneuter Ausdruck aus wie das Original. Der Verein muss eine Kopie aufbewahren.

### Sachspenden

Bei **Spende erfassen** wählst du die Art **Sachspende**. Du gibst die **genaue Bezeichnung** (zum Beispiel „Wärmepumpe") und den **Wert** an. Optional hältst du Herkunft (Privat- oder Betriebsvermögen) und das Vorliegen von Unterlagen zur Wertermittlung fest. Sachspenden erhalten immer eine **Einzelbestätigung** „über Sachzuwendungen".

!!! warning "Herkunft und Wertermittlung"
    Das amtliche Muster für Sachzuwendungen sieht Aussagen zu Herkunft und Wertermittlung vor. Euer bisheriges Muster enthält sie nicht. Die Zeilen sind deshalb standardmäßig **aus** (Einstellungen → Sachzuwendungen). Bitte klärt mit dem Steuerberater, ob ihr sie ausgeben sollt.

### Wichtig für die steuerliche Seite

- **Mitgliedsbeiträge** sind in einem Sportverein keine abziehbaren Spenden und dürfen **nicht** bestätigt werden.
- Die Texte entsprechen eurer bisherigen Bescheinigung. Lasst das Ergebnis einmal vom Vorstand oder Steuerberater gegen das **aktuelle Muster** prüfen.
- Prüft bei jeder Bestätigung, ob der **Bescheid** noch aktuell ist: Die Bestätigung gilt nur, wenn der Freistellungsbescheid nicht länger als fünf Jahre zurückliegt.

## Ehrenamtspauschale

Reiter **Ehrenamtspauschale**. Hier verwaltest du Vereinbarungen nach § 3 Nr. 26a EStG und den **Verzicht** darauf, der als Aufwandsspende bestätigt werden kann.

!!! warning "Vier Voraussetzungen (aus eurem Vereinsformular)"
    **1. Satzung:** Sie darf Aufwandsentschädigungen nicht ausschließen. **2. Vorab-Vereinbarung:** Teil 1 muss **vor** oder zu Beginn der Tätigkeit geschlossen werden (Rückwirkungsverbot). **3. Liquidität:** Der Verein muss zum Fälligkeitszeitpunkt zahlungsfähig sein. **4. Aufbewahrung:** Vereinbarung und Vorstandsbeschluss sind Pflichtbeleg für das Finanzamt.

**Ablauf**

1. In den Einstellungen die **Satzungsbestätigung** setzen und den **Höchstbetrag** prüfen (laut eurem Formular 960 Euro pro Person und Jahr).
2. **Vereinbarung anlegen:** Person, Jahr, Tätigkeit, Pauschale, Datum der Vereinbarung, Vorstandsbeschluss.
3. **Vereinbarung drucken**, unterschreiben lassen und aufbewahren.
4. Nach der Tätigkeit: **Verzichtserklärung drucken** und unterschreiben lassen.
5. **Verzicht erfassen**: Du bestätigst, dass der Verein den Betrag hätte auszahlen können. Es entsteht eine Aufwandsspende.
6. Unter **Bestätigungen** die **Einzelbestätigung** erstellen. Sie weist „Verzicht auf Erstattung von Aufwendungen: Ja" aus.

Rote Hinweise warnen zum Beispiel bei fehlendem Vereinbarungsdatum, bei einer Vereinbarung nach Tätigkeitsbeginn oder bei fehlendem Vorstandsbeschluss. Der Höchstbetrag wird auch über mehrere Vereinbarungen derselben Person summiert.

## Offene Buchungen

**Finanzen → Offene Buchungen** (Administratoren und Helfer mit dem Recht „Zahlungen als bezahlt markieren“). Die Liste zeigt alle kostenpflichtigen Buchungen, die noch nicht bezahlt sind – zum Beispiel die Clubhaus-Buchung für eine private Feier, die per Überweisung bezahlt werden soll. Mit **Termin vorbei** siehst du nur die, deren Termin schon war. Pro Zeile wählst du **bar** oder **anderweitig bezahlt** und klickst **Bezahlt**; das Protokoll hält fest, wer es wann markiert hat. Bei „bar“ landet der Betrag mit eingeschaltetem Kontoauszug-Modul sofort im Kassenbuch (Barkasse). Ein ✎ hinter dem Betrag heißt: Der Preis wurde von Hand angepasst (Nachlass).

## Kontoauszug-Import und Kassenbuch (optional)

**Finanzen → Kontoauszug & Kassenbuch** (Administratoren und Helfer mit dem Recht „Finanzen: Kontoauszug, Kassenbuch, Kassenprüfung“, siehe Rolle Kassierer unten). Das Modul ist standardmäßig **aus** – einschalten unter **Verwaltung → Module → Erweiterungen**. Es hat vier Reiter.

### Import

Wähle das **Konto** und lade den Kontoauszug aus dem Online-Banking hoch (bei CAMT-Dateien erkennt der Club Manager das Konto an der IBAN im Auszug, PayPal-Dateien landen im PayPal-Konto): **CSV** (Spalten werden erkannt), **CAMT.053/052** (XML, genauer, wenn die Bank es anbietet) oder den **PayPal-Export** (PayPal → Berichte → Aktivitäten → CSV). Der Import ist wiederholbar: Was schon vorhanden ist, wird übersprungen – auch bei überlappenden Zeiträumen. PayPal-Gebühren werden automatisch als Ausgabe gebucht, Auszahlungen von PayPal aufs Bankkonto nicht als Ausgabe gezählt. Gespeichert werden nur die einzelnen Buchungen, nicht die hochgeladene Datei.

### Zuordnen

Jeder Eingang wird mit den **offenen Beiträgen, Arbeitsstunden-Forderungen und unbezahlten Platzbuchungen** abgeglichen. Erkannt wird die Person über **IBAN, E-Mail-Adresse, Mitgliedsnummer** („Mitgliedsnummer 12“ im Verwendungszweck) oder **Vor- und Nachname**; Familien werden über „Bezahlt über“ gebündelt, eine Überweisung für Mutter und Kind passt also auf beide Posten zusammen. Dazu muss der **Betrag genau stimmen**.

- **sicher** (grün): IBAN, E-Mail oder Mitgliedsnummer passen und der Betrag stimmt, oder die Buchungsnummer steht im Verwendungszweck.
- **wahrscheinlich** (gelb): nur der Name passt.
- **Nicht zugeordnet** (rot): nichts passt, etwa weil der Betrag abweicht. Ein Hinweis nennt, was erkannt wurde („Familie X erkannt; offen: 200,00 € – Betrag passt nicht“).

Ein Vorschlag wird erst mit **Bestätigen** gebucht (oder mit **Alle sicheren Treffer bestätigen**). Bei **Zuordnen…/Ändern** öffnet sich die Buchung. Dort kannst du von Hand: offene Posten eines Mitglieds anhaken und als bezahlt buchen (auch bei abweichender Summe, wenn du es ausdrücklich erlaubst), eine **Platzbuchung** als bezahlt buchen, den Eingang als **Spende** erfassen (bestehender Spender, Mitglied oder neuer Spender aus dem Namen des Absenders; die Zuwendungsbestätigung erstellst du wie gewohnt unter Spenden), eine **Kategorie** wählen oder **ignorieren**. **Zuordnung lösen** macht eine Buchung rückgängig: Beiträge/Stunden/Buchungen sind wieder offen, eine angelegte Spende wird gelöscht (nicht, wenn schon eine Bestätigung existiert).

Ausgaben (Lieferant, Versicherung …) bekommen eine **Kategorie**. Mit „für künftige Zahlungen dieses Absenders/Empfängers merken“ wird die nächste Zahlung desselben Lieferanten automatisch vorgeschlagen.

### Kassenbuch

Alle Bewegungen eines Jahres je Konto (**Bankkonto, PayPal, Barkasse**) mit Anfangs- und Endbestand, Einnahmen und Ausgaben nach Art und dem Ergebnis des Jahres. Einnahmen aus Beiträgen, Arbeitsstunden, Platzbuchungen und Spenden werden automatisch gruppiert, alles andere nach deinen Kategorien (zum Beispiel Getränke-Verkauf gegenüber Getränke-Einkauf). Was nicht über das Bankkonto läuft – **Getränke bar, Kleinausgaben** –, erfasst du mit **Buchung von Hand erfassen**. Jede Buchung kann **Belege** haben (Foto oder PDF), die geschützt gespeichert und nur für Administratoren abrufbar sind. **CSV** exportiert das Kassenbuch eines Jahres.

### Mehrere Konten

Unter **Einstellungen → Konten** legst du beliebig viele Konten an: Bankkonten (Girokonto, Tagesgeld), PayPal und Barkassen (zum Beispiel eine Kasse für die Jugend). Je Konto gibst du **Name**, optional die **IBAN** und den **Startsaldo** an – das ist der Kontostand *vor* der ersten hier erfassten oder importierten Buchung, damit Anfangs- und Endbestand stimmen. Das Kassenbuch und die Kassenprüfung führen Anfangs-/Endbestand und Ist-Bestand **je Konto**. Eine Überweisung zwischen zwei eigenen Konten (IBAN steht im Verwendungszweck/bei der Gegenpartei) wird als **Umbuchung** vorgeschlagen und zählt weder als Einnahme noch als Ausgabe. Ein Konto mit Buchungen kann nur stillgelegt, nicht gelöscht werden. Beim Update von v2.79 werden die drei bisherigen Konten (Bankkonto, PayPal, Barkasse) samt Buchungen und Startsalden übernommen.

### Jahresabschluss (Festschreibung)

Im Kassenbuch gibt es für zurückliegende Jahre **Jahr festschreiben**. Das geht erst, wenn alle Bewegungen des Jahres zugeordnet sind, am besten nach der Kassenprüfung (beim Abschließen der Prüfung kannst du das Jahr gleich mit festschreiben). Danach sind für dieses Jahr **gesperrt**: Import, Zuordnen, Zuordnung lösen, Löschen, neue Handbuchungen und das Entfernen von Belegen (Belege bleiben zehn Jahre erhalten); auch das Löschen von Spenden dieses Jahres. Festgehalten werden Datum, Person und eine Momentaufnahme der Salden.

**Korrekturen** machst du als **Korrekturbuchung** im laufenden Jahr: In der gesperrten Buchung auf „Korrekturbuchung im laufenden Jahr“ klicken, die Buchung (Gegenbuchung oder berichtigter Betrag) erfassen; sie verweist auf die ursprüngliche Buchung und wird dort aufgelistet. Nur Administratoren können ein Jahr mit **Begründung** wieder öffnen; das steht im Änderungsprotokoll.

!!! note "Was die Sperre nicht abdeckt"
    Die Sperre gilt für das Kassenbuch und für Spenden. Beiträge und Arbeitsstunden-Forderungen eines abgeschlossenen Jahres lassen sich auf den Seiten „Beiträge & Stunden“ weiterhin ändern; hier hilft nur Sorgfalt (und das Änderungsprotokoll).

### Rolle „Kassierer“

Unter **Verwaltung → Helfer & Rechte** gibt es das Recht **„Finanzen: Kontoauszug, Kassenbuch, Kassenprüfung (Kassierer)“**. Wer es hat, sieht genau diese zwei Reiter und die Belege, aber nicht Mitglieder-IBANs oder SEPA. Jahr wieder öffnen kann auch dann nur ein Administrator (technisch so durchgesetzt).

### Einstellungen

- **Sichere Treffer beim Import automatisch buchen** – standardmäßig aus.
- **Konten:** beliebig viele (siehe unten).
- **Steuerliche Bereiche:** jeder Kategorie lässt sich ein Bereich geben (ideell, Zweckbetrieb, wirtschaftlicher Geschäftsbetrieb, Vermögensverwaltung); die festen Arten (Beitrag, Arbeitsstunden, Spende, Platzbuchung) haben eine änderbare Voreinstellung. Die Jahresübersicht zeigt dann die Summen je Bereich. Getränke-Kategorien sind vorbelegt als wirtschaftlicher Geschäftsbetrieb. Das ist eine Arbeitshilfe, **keine Steuerberatung** – Grenzen und Pflichten bitte aktuell beim Finanzamt oder Steuerberater erfragen.
- **Kategorien** und **gemerkte Zuordnungen**. Die Kategorie „Umbuchung“ zählt weder als Einnahme noch als Ausgabe.

!!! note "Grenzen"
    Das ist eine Einnahmen-Ausgaben-Übersicht für Vorstand und Kassenprüfung, kein Buchhaltungsprogramm. Automatisch erkannt werden Zahlungen nur bei genauem Betrag; Teilzahlungen ordnest du von Hand zu. Eine automatische Online-Anbindung an PayPal oder die Bank gibt es nicht – der Import läuft über die Dateien, kostenlos und ohne Zugangsdaten.

## Kassenprüfung

**Finanzen → Kassenprüfung** (Administratoren und Kassierer, gehört zum Modul Kontoauszug & Kassenbuch). Die Kassenprüfer prüfen einmal im Jahr stichprobenartig. Das Formular nimmt dir die Vorarbeit ab:

1. **Neue Kassenprüfung anlegen** für das Jahr.
2. **Jahresübersicht** aus dem Kassenbuch. Trage je Konto den **Ist-Bestand** (Kontoauszug, PayPal, gezählte Kasse) ein; die Differenz wird gezeigt.
3. **Stichprobe ziehen**: eine Zahl zufälliger Buchungen, auf Wunsch zusätzlich alle ab einem Betrag. Je Buchung siehst du, ob ein **Beleg** hängt, und setzt **in Ordnung/beanstandet** mit Bemerkung. Mit dem Link öffnest du den Beleg.
4. **Prüfpunkte** (Kontoauszüge vollständig, Belege vollständig, Kassenbestand, Vereinszweck, Rechenprobe), **Feststellungen** und **Ergebnis**.
5. **Speichern & abschließen** macht die Prüfung schreibgeschützt (Wieder öffnen ist möglich); mit dem Haken schreibst du gleichzeitig das Jahr im Kassenbuch fest. **Druckansicht / PDF** erzeugt den Bericht mit Unterschriftszeilen für die Kassenprüfer.

## Kassierer-Startseite und Jahresabschluss

**Finanzen → Kassierer-Start** (Administratoren, Kassierer und Kassenprüfer; gehört zum Modul Kontoauszug & Kassenbuch) ist die Startseite für alle, die die Kasse führen – auch wenn du neu im Amt bist und nicht vom Fach bist. Oben steht dein **Jahresablauf** als Liste in der richtigen Reihenfolge: Konten einrichten, Kontoauszug importieren, Zahlungen zuordnen, unbezahlte Platzbuchungen, offene Beiträge und Arbeitsstunden, Belege, Kassenprüfung und Jahresabschluss des Vorjahres. Jeder Punkt hat einen Satz Erklärung, einen Zähler (✔ erledigt, ⚠ noch zu tun) und einen Knopf direkt zur passenden Seite. Unten findest du ein kleines **Glossar** (Zuordnen, Beleg, Umbuchung, Soll/Ist, Festschreiben, Stichprobe, Bereiche).

**Neues Kassenjahr:** Es beginnt von selbst am 1. Januar. Das Jahr in der Auswahl oben richtet sich nach dem Datum, und die Kontostände zum Jahresbeginn ergeben sich automatisch aus dem Vorjahr, du musst nichts neu anlegen. Ist das Vorjahr bereits festgeschrieben, verschwindet sein Jahresabschluss aus dem Ablauf. Dann steht dort der Abschluss des laufenden Jahres. Er lässt sich erst **ab dem 1. Januar des Folgejahres** durchführen, vorher kannst du ihn nur vorab prüfen.

**Kassenbericht für die Mitgliederversammlung.** Der Knopf „Kassenbericht <Jahr> (Mitgliederversammlung)“ öffnet eine druckbare Seite, die du mit „Als PDF speichern“ sichern kannst. Sie enthält die Kontenübersicht mit Anfangs- und Endbeständen, Einnahmen und Ausgaben nach Art mit Vorjahresvergleich, die Aufteilung nach Sphären, bei eingeschaltetem Wirtschaftsplan Plan und Ist des Jahres, offene Beiträge, den Stand der Kassenprüfung und den Haushaltsvoranschlag für das Folgejahr sowie Unterschriftsfelder.

**Übergabeprotokoll bei Amtswechsel.** Der Knopf „Übergabeprotokoll (Amtswechsel)“ auf dem Kassierer-Start öffnet eine druckbare Seite zum Speichern als PDF. Sie zeigt die Kontostände von heute mit Feldern für den gezählten Betrag, den Stand der Kassenführung (letzter Import, offene Zuordnungen, Ausgaben ohne Beleg, offene Beiträge und Buchungen, letztes festgeschriebenes Jahr, Kassenprüfung), offene Posten im Wirtschaftsplan, **wer Zugriff auf den Club Manager hat** (mit Rechten und 2-Faktor-Status), die eingeschalteten Zusatzfunktionen, eine Checkliste für die Übergabe (Bankvollmacht, PayPal, Kasse und Schlüssel, Belege, SEPA-Unterlagen, Passwörter, Kassenprüfer informieren) sowie Zeilen für Anmerkungen und Unterschriften. Passwörter und Kontonummern stehen nicht darauf.

**Jahresabschluss-Assistent.** Knopf „Assistent starten“ beim Jahresabschluss. Er geht fünf Schritte durch: alle Bewegungen zugeordnet (Pflicht), Belege zu allen Ausgaben, Kassenbestand gezählt und mit dem Kassenbuch verglichen, Kassenprüfung abgeschlossen, Kassenbuch als CSV gesichert. Bei ⚠ kannst du mit einem Haken bewusst bestätigen, dass du es weißt; ein ✖ muss erst erledigt sein. Erst dann erscheint **Jahr festschreiben**. Wieder öffnen kann ein festgeschriebenes Jahr nur ein **Administrator** (mit Begründung, wird protokolliert).

### Zahlungserinnerung

Im Kassierer-Start unter **Zahlungserinnerung**. Standardmäßig **aus**. Eingeschaltet schickt der Club Manager auf Knopfdruck (oder, wenn du es extra einschaltest, täglich automatisch) eine freundliche E-Mail an den Zahler, wenn Beiträge oder Ersatzzahlungen für Arbeitsstunden überfällig sind. Du stellst ein: nach wie vielen Tagen erinnert wird (Standard 14), den Mindestabstand zwischen zwei Erinnerungen (30 Tage), die Höchstzahl je Zahler (3) und den Text mit den Platzhaltern {name}, {posten}, {summe}, {verein}. Wer keine gültige E-Mail-Adresse hat oder die Höchstzahl erreicht hat, wird nicht angeschrieben – dort musst du persönlich nachfassen.

### Rolle „Kassenprüfer“

Unter **Verwaltung → Helfer & Rechte** das Recht **„Finanzen nur ansehen …(Kassenprüfer)“** vergeben. Die Person sieht Kassenbuch, Jahresübersicht und Belege, kann CSV und Druckansicht nutzen und das **Prüfformular ausfüllen und abschließen** – aber keine Buchung ändern, nichts importieren oder löschen und kein Jahr festschreiben. So bleibt die Prüfung unabhängig.

## Berichte

**Finanzen → Berichte** zeigt Diagramme und Auswertungen für den Vorstand (Recht „Berichte einsehen").

- **Altersstruktur nach Geschlecht** mit der Gesamtzahl je Altersgruppe
- **Geschlechterverteilung**
- **Eintritte und Austritte** der letzten Jahre
- **Eintrittsgründe** und **Austrittsgründe** – Mitglieder ohne eingetragenen Grund erscheinen als grauer Balken **Ohne Angabe**, damit die Summe zu den Eintritten bzw. Austritten passt
- **Eigener Bericht:** Du stellst selbst Auswertungen aus Feldern zusammen und speicherst sie (Berichte speichern und löschen dürfen nur Administratoren).

!!! note "Zahlen passen nicht zusammen?"
    Gezählt werden alle Mitglieder mit Eintritts- bzw. Austrittsdatum im jeweiligen Jahr, offene Beitrittsanträge nicht. Fehlt bei Ausgetretenen das **Austrittsdatum**, tauchen sie in keinem Jahr auf – darauf weist ein Hinweis unter dem Diagramm hin. Fehlende Gründe lassen sich im Mitgliedsformular nachtragen.

## Vorstandsbericht

**Finanzen & Auswertung → Vorstandsbericht** fasst einen Zeitraum auf einen Blick zusammen – zum Beispiel für die Vorstandssitzung oder die Mitgliederversammlung. Fast jede Zahl steht mit dem **Vergleich zum Vorjahr** (gleicher Zeitraum ein Jahr früher, grün = mehr, rot = weniger).

1. **Zeitraum** wählen: Jahr, Saison, Quartal, Monat oder ein freier Zeitraum.
2. **Bereiche** ankreuzen, die in den Bericht sollen.
3. **Anzeigen.** Mit **Druckansicht / PDF** öffnet sich der Bericht als eigene Seite; mit Strg+P → „Als PDF speichern" entsteht ein PDF zum Verteilen.

| Bereich | Inhalt |
|---|---|
| **Mitglieder** | Aktive am Stichtag (Ende des Zeitraums), Eintritte, Austritte, vorgemerkte Kündigungen, offene Beitrittsanträge, Ein- und Austrittsgründe, Altersstruktur nach Geschlecht, Kategorien |
| **Finanzen** | Mitgliedsbeiträge (Soll, bezahlt, offen, Quote), Spenden (Geld, Sach, Verzicht), Zahl der Spender und Zuwendungsbestätigungen, bezahlte Platzgebühren – **nur Administratoren**. Je nach eingeschalteten Modulen zusätzlich: Einnahmen und Ausgaben laut Kassenbuch, Getränke & Verzehr (bezahlt/offen), der **Wirtschaftsplan** mit Plan, Ist und Rest je Posten (beantragte Förderungen getrennt ausgewiesen) und eine Übersicht der **Veranstaltungen** mit Teilnehmern, Einnahmen, Ausgaben und Ergebnis |
| **Platzbelegung & Buchungen** | Auslastung, belegte und gesperrte Stunden, Buchungen, Auslastung je Platz, wer spielt (Mitglieder, Gäste, Training, Veranstaltungen, private Feiern), Spitzenzeiten und kaum genutzte Zeiten |
| **Betrieb** | Mängel (gemeldet, erledigt, offen, dringende, durchschnittliche Bearbeitungszeit), fällige und erledigte Prüfungen, Inventarwert, Ausleihen, Zählerverbrauch mit Kosten – je nachdem, welche Module eingeschaltet sind |

**Regelmäßig per E-Mail** (Reiter **Versand per E-Mail**, nur Administratoren, standardmäßig aus)

1. **Vorstandsbericht regelmäßig per E-Mail senden** einschalten.
2. **Wie oft:** wöchentlich (montags, für die Vorwoche), monatlich (am 1., für den Vormonat), vierteljährlich (für das Vorquartal) oder jährlich (am 1. Januar, für das Vorjahr).
3. **Empfänger** eintragen und die **Bereiche** wählen, die in die Mail sollen.
4. Mit **Speichern und Test an meine Adresse** kommt sofort ein Probebericht für den Vormonat.

Jeder Zeitraum wird genau einmal verschickt. Die Mail enthält den vollständigen Bericht und einen Link zum Öffnen im Club Manager.

!!! note "Zählerverbrauch im Bericht"
    Der Bericht zeigt je Zähler den **Jahresverbrauch** für das Vorjahr und das laufende Jahr – solange das Jahr läuft, mit dem Zusatz „bisher" und bis zur letzten Ablesung. Umfasst der Bericht nicht genau ein Kalenderjahr (zum Beispiel eine Saison), steht zusätzlich der Verbrauch im gewählten Zeitraum dabei. „ab …" oder „bis …" zeigt, wenn die Ablesungen ein Jahr nicht ganz abdecken. Zwischen zwei Ablesungen wird der Verbrauch gleichmäßig auf die Tage verteilt; liegen Ablesungen weit auseinander (etwa über den Winter), ist die Aufteilung auf die beiden Jahre deshalb nur eine Schätzung. Bei einem Zähler, der rückwärts läuft, steht der **Saldo** da, dazu, wie weit er vorwärts und rückwärts gelaufen ist. Ist ein Preis hinterlegt, stehen auch die Kosten dabei.

!!! warning "Finanzen in der Mail"
    Ist der Bereich Finanzen für die Mail angekreuzt, stehen Beitrags- und Spendensummen in der Mail. Bitte nur an Vorstandsmitglieder senden.

## Platzauslastung

**Finanzen & Auswertung → Platzauslastung** zeigt, wann die Plätze voll sind und wann sie leer stehen. Grundlage sind die bestätigten Buchungen (auch Serien und Einzeltermine) innerhalb der Öffnungszeit; Sperrzeiten zählen nicht als verfügbare Zeit. Das Clubhaus zählt nicht mit.

- **Zeitraum** (Saison, Jahr, Monat oder frei) und bei Bedarf einzelne **Plätze** wählen.
- **Kennzahlen:** Auslastung in Prozent, belegte von möglichen Stunden, Buchungen, gesperrte Stunden.
- **Wochentag × Uhrzeit:** Je dunkler das Feld, desto voller. Die Zahl ist die Auslastung in Prozent; mit der Maus über einem Feld siehst du die Stunden.
- **Spitzenzeiten und kaum genutzte Zeiten** sowie eine Übersicht nach Vormittag, Nachmittag und Abend, getrennt nach Werktagen und Wochenende.
- **Auslastung je Platz** und **Verlauf je Monat**.
- **Wer spielt?** Anteil von Mitgliedern, Gästen, Training, Veranstaltungen und privaten Feiern.

!!! note "So wird gezählt"
    Training und Veranstaltungen kommen aus der Art der Serie, Einzeltermine aus dem Backend zählen als Veranstaltung. Eine Buchung über den Kalender zählt als **Mitglied**, wenn das Website-Konto oder die E-Mail-Adresse zu einem Mitglied gehört, sonst als **Gast**. Die verfügbare Zeit ergibt sich aus der Öffnungszeit (Verwaltung → Einstellungen). Die **Saison** (Standard April bis Oktober) legt ein Administrator unten auf der Seite fest; sie gilt auch für den Vorstandsbericht.

# Protokolle (optional)

Mit dem Modul **Protokolle** entstehen die Protokolle der Mitgliederversammlung und der Vorstandssitzungen direkt im Club Manager – oder vorhandene Word- und Textdateien werden übernommen. Freigegebene Protokolle lassen sich drucken oder als PDF speichern, alle Beschlüsse sind später durchsuchbar. Das Modul ist **ausgeschaltet**, bis ein Administrator es unter **Verwaltung → Module** einschaltet. Danach erscheint **Verwaltung → Protokolle**.

## Ein Protokoll anlegen

**Im Club Manager schreiben:** Reiter **Neues Protokoll**, Art (Mitgliederversammlung, Vorstandssitzung, sonstige) und Datum wählen. Mit dem Häkchen **mit Vorlage beginnen** sind die üblichen Tagesordnungspunkte schon eingetragen.

**Aus einer Datei übernehmen:** Eine Word-Datei (**.docx**), Textdatei (**.txt**) oder **PDF** hochladen. Bei Word und Text wird der Inhalt **als Text übernommen und das Original zusätzlich in der Dateiablage** gespeichert. Eine PDF wird nur als Original abgelegt – ihren Text bitte hineinkopieren oder besser die Word-Fassung hochladen. Übernommen werden Text, Überschriften, Aufzählungen, Nummerierungen, Fettdruck und Tabellen. Die Originaldatei bleibt als Anlage am Protokoll gespeichert und lässt sich jederzeit herunterladen. Das System erkennt dabei vieles selbst:

- **Tagesordnungspunkte** aus Überschriften („TOP 1 …") **oder aus fett gedruckten, nummerierten Punkten** („1. Begrüßung") – so wie sie in den bisherigen Vereinsprotokollen stehen.
- **Kopfzeilen** wie „Sitzung:", „Datum: 22. April 2026 – 20:00 Uhr bis 21:45 Uhr", „Ort:", „Anwesende:" und „Gast:" wandern in die passenden Felder. Das Datum beim Hochladen kann deshalb leer bleiben.
- Die **Unterschrift** „(gez. Axel Wiedey, 1. Vorsitzender)" wird zur Versammlungsleitung, bei „Schriftführer" zur Protokollführung.
- Eine **Anwesenheitsliste** am Ende (Überschrift „Anwesenheitsliste:", danach ein Name pro Zeile, „Verhindert" trennt die Verhinderten) wird übernommen und gezählt.

Diese Angaben stehen danach nicht mehr doppelt im Text, weil der Ausdruck sie selbst im Kopf zeigt.

!!! tip "Ältere Word-Dateien"
    Dateien im alten Format **.doc** vorher in Word über „Speichern unter" als **.docx** speichern. Bilder aus der Word-Datei werden nicht übernommen, bleiben aber im Original erhalten.

## Das Protokoll bearbeiten

- **Kopfdaten:** Datum, Beginn und Ende, Ort. **Versammlungsleitung** und **Protokollführung** wählst du aus den Mitgliedern (beim Tippen erscheinen Vorschläge, andere Namen gehen auch) und trägst die **Funktion** daneben ein, zum Beispiel „1. Vorsitzender" oder „Schriftführer". Im Ausdruck steht „(gez. Name, Funktion)".
- **Anwesenheit:** die **Anzahl** der anwesenden Stimmberechtigten (bei Vorstandssitzungen der Teilnehmenden), optional die Zahl aller Stimmberechtigten und der Gäste. Namen sind optional: Unter **Anwesende Mitglieder auswählen** hakst du Mitglieder aus der Mitgliederliste an (mit Suche; die Anzahl zählt sich auf Wunsch selbst). Weitere Personen, **Gäste** („Gäste: …") und **Verhinderte** („Verhindert: …") kommen ins freie Textfeld.
- **Beschlussfähigkeit:** von Hand feststellen oder **automatisch**: Ist unter Einstellungen eine Mindestzahl hinterlegt, prüft das Protokoll sie selbst und schreibt zum Beispiel „Beschlussfähig (23 anwesend, erforderlich mindestens 10)". Ein Hinweis wie die Satzungsregel kann dazu.
- **Protokolltext:** im Editor mit Überschriften für die Tagesordnungspunkte, Listen, Fettdruck und Tabellen.
- **Tagesordnung und Beschlüsse:** je Tagesordnungspunkt Nummer, Thema und – falls beschlossen wurde – der **Beschlusstext** mit **Ja, Nein und Enthaltungen**. Das Ergebnis (angenommen, einstimmig angenommen, abgelehnt) ergibt sich aus den Stimmen oder wird von Hand gewählt, zum Beispiel „zur Kenntnis genommen".

## Anlagen

Unter dem Protokoll lassen sich **weitere Dateien** ablegen – PDF, Word, Text oder Fotos, zum Beispiel der Kassenbericht oder die unterschriebene Anwesenheitsliste. Sie liegen geschützt in der Dateiablage, sind nur für Berechtigte abrufbar und werden im Ausdruck unter „Anlagen" genannt. Anlagen freigegebener Protokolle löschen nur Administratoren.

## Freigabe und Berichtigung

Solange das Protokoll ein **Entwurf** ist, kann es beliebig geändert werden. Mit **Speichern und freigeben** wird es verbindlich. Danach sind nur noch **Berichtigungen** möglich: Dafür ist eine kurze **Begründung** Pflicht, und der bisherige Stand bleibt als **ältere Fassung** erhalten (Liste unter dem Protokoll, jede Fassung lässt sich ansehen und drucken). Im Ausdruck steht „Fassung 2 (berichtigt)".

Entwürfe dürfen Helfer mit dem Recht löschen, freigegebene Protokolle nur Administratoren.

## Drucken und PDF

**Druckansicht / PDF** öffnet das Protokoll im Layout der bisherigen Vereinsprotokolle:

- **Briefkopf** mit Vereinslogo und Vereinsname und einer Linie darunter – auf **jeder Seite**.
- **Kopfblock** mit Sitzung, Datum und Uhrzeit, Ort, Anwesenden (bis zu 8 Namen direkt, sonst „siehe Anwesenheitsliste"), Gästen, Verhinderten, Beschlussfähigkeit, Versammlungsleitung und Protokoll.
- Der **Text** mit den nummerierten Tagesordnungspunkten, danach **Beschlüsse im Überblick** mit Abstimmungsergebnis.
- **Unterschriftslinie** mit „(gez. Name, Funktion)" für Versammlungsleitung und – wenn eine andere Person – Protokollführung.
- Bei mehr als 8 Anwesenden die **Anwesenheitsliste auf einer eigenen Seite**.

Mit Strg+P → „Als PDF speichern" entsteht das PDF. Entwürfe tragen den Hinweis „ENTWURF". Logo und Vereinsname kommen aus Verwaltung → Einstellungen → Verein.

## Beschlusssammlung

Der Reiter **Beschlusssammlung** listet alle Beschlüsse aus allen Sitzungen, neueste zuerst – mit Datum, Sitzung, Tagesordnungspunkt, Beschlusstext, Abstimmung und Ergebnis. Die **Suche** findet Beschlüsse über Text und Thema (zum Beispiel „Beitrag"), Filter grenzen nach Art und Jahr ein. **CSV** lädt die Liste für Excel herunter.

## Für Mitglieder (optional)

Unter **Protokolle → Einstellungen** lässt sich ein Reiter **Protokolle** im Mitgliederbereich einschalten (standardmäßig aus, wirkt nur mit eingeschaltetem Mitgliederbereich). Mitglieder sehen dort nur **freigegebene Protokolle der Mitgliederversammlung**, bei denen das Häkchen „für Mitglieder zeigen" gesetzt ist, und können sie öffnen und drucken. Vorstandsprotokolle erscheinen dort nie.

!!! note "Datenschutz"
    Protokolle enthalten oft Namen. Namen der Anwesenden sind deshalb optional; die Anzahl genügt zur Feststellung der Beschlussfähigkeit. Bevor ein Protokoll für Mitglieder sichtbar wird, prüfen, ob darin persönliche Angelegenheiten stehen, die nicht alle lesen sollen.

!!! note "Wer darf was?"
    Protokolle schreiben, übernehmen, freigeben und berichtigen sowie die Beschlusssammlung: Recht **„Protokolle schreiben und freigeben"**. Einstellungen und das Löschen freigegebener Protokolle: nur Administratoren.

# Dienstpläne (optional)

Mit dem Modul **Dienstpläne** (Verwaltung → Module, standardmäßig aus) planst du Einsätze für Feste, zum Beispiel den **Kirmes-Stand**: Wer macht wann Ausschank, Grill, Aufbau oder Spülen? Die Helfer tragen sich selbst ein – über einen Link, ganz ohne Anmeldung, ähnlich wie bei Doodle. Nach dem Fest buchst du die Stunden mit einem Klick als Arbeitsstunden.

**So geht es**

1. **Mitglieder → Dienstpläne → Neuen Plan anlegen.** Titel, kurzer Text, ob eine Bestätigungs-Mail rausgehen soll und wie Namen angezeigt werden (kurz „Max M.“, voll oder gar nicht).
2. Reiter **Dienste**: je Dienst Bezeichnung, Datum, Uhrzeit von–bis, **Anzahl Helfer** und **Stunden je Person**. Lässt du die Stunden leer, rechnet der Club Manager aus der Uhrzeit. „Auch an den folgenden Tagen anlegen“ kopiert einen Dienst für mehrere Festtage.
3. **Link kopieren** (oben auf der Plan-Seite) und per E-Mail, WhatsApp oder Aushang verteilen. Die Helfer sehen die Dienste mit Balken „2 von 4 belegt“, wählen einen oder mehrere an, geben Name und E-Mail an und sind eingetragen. Sie bekommen eine **Bestätigung per E-Mail**. Ein **Abmelde-Link** ist nur dabei, wenn du ihn beim Plan erlaubst (Standard: aus – die Eintragung ist dann verbindlich, Absagen laufen über dich). Du kannst eine Frist setzen („bis 7 Tage vor dem Dienst“) und einen Hinweistext, z. B. „Bei Verhinderung bitte Ersatz suchen“. Volle Dienste sind gesperrt. Optional lässt sich der Plan per Shortcode in eine Seite einbetten.
4. Reiter **Eintragungen**: Der Club Manager erkennt Mitglieder an der **E-Mail-Adresse** (✔) und notfalls am Namen (⚠ bitte prüfen). Wer nicht erkannt wurde, erscheint mit ⚠ **nicht zugeordnet**. Dort wählst du das passende Mitglied aus oder lässt die Person „extern“ (Gäste bekommen keine Stunden).
5. **Nach dem Fest:** Wer nicht erschienen ist, markierst du als „Nicht erschienen“. Dann **✓ Std. buchen** je Person oder **Alle zugeordneten als geleistet buchen**. Die Stunden landen als Arbeitsstunden beim Mitglied (mit Datum des Dienstes und Text „Dienst: Plan – Dienst“) und zählen für die Arbeitsdienst-Pflicht. „Zurücknehmen“ macht die Buchung rückgängig.

!!! note "Datenschutz und Spam"
    Auf der öffentlichen Seite stehen nie E-Mail-Adressen oder Telefonnummern. Gegen Spam schützen ein unsichtbares Feld, eine Mindestdauer und eine Begrenzung der Versuche; ein Captcha gibt es dort nicht. Die Eintragungen werden automatisch gelöscht, wenn der letzte Dienst eines Plans länger als 24 Monate zurückliegt. Die Rechte: Administratoren und Helfer mit „Arbeitsstunden erfassen“.

# Getränke & Verzehr (optional)

Mit dem Modul **Getränke & Verzehr** (Verwaltung → Module, standardmäßig aus) buchen Mitglieder ihre Getränke und Snacks am Tresen selbst. Abgerechnet wird **monatlich** per Mail; die Zahlung ordnet der Kontoauszug-Import automatisch zu.

**So geht es**

1. **Finanzen → Getränke & Verzehr → Artikel:** Artikel mit Preis anlegen. Der **Gastpreis** ist optional; leer heißt: gleicher Preis.
2. Reiter **Einstellungen:** Dort steht der **Link** zur Erfassung. Mit **QR-Code zum Aushängen** druckst du eine Seite für den Tresen (laminieren). Eine Anmeldung ist nicht nötig.
3. **Am Tresen:** Namen eingeben, antippen, Mengen wählen, **Buchen**. Es erscheint „Gebucht, danke“ mit **Rückgängig** (30 Minuten). Gäste tippen „Ich bin Gast“ und zahlen **bar** zum Gastpreis.
4. **PIN (optional):** Standard ist „keine PIN“. Du kannst PINs nur für ausgewählte Mitglieder vergeben („PIN nur für Mitglieder, die eine haben“) oder für alle zur Pflicht machen. Die PIN ist 4-stellig, wird zufällig erzeugt und einmal angezeigt oder per Mail gesendet. Nach 5 falschen Eingaben ist die PIN 15 Minuten gesperrt.
5. **Abrechnung:** Reiter **Abrechnung** → Monat wählen → **Rechnungen erstellen**. Je Mitglied entsteht eine Rechnung (Nr. VZ-…) mit Positionen, die per Mail rausgeht. Schreibe in die **Zahlungsinfo** deine IBAN und den Verwendungszweck (Platzhalter {nr}, {monat}). Alles, was noch nicht abgerechnet war, wird mitgenommen.
6. **Zahlung:** Im Kontoauszug-Import erscheint die Rechnung bei den offenen Posten des Mitglieds („Verzehr“) und wird bei passendem Betrag automatisch vorgeschlagen. Alternativ im Reiter Abrechnung **✔ bezahlt** anklicken (Überweisung/bar).
7. **Fehlbuchungen:** Im Reiter **Verzehr** kannst du Buchungen streichen, solange sie nicht abgerechnet sind. Abgerechnete Rechnungen lassen sich stornieren, dann werden die Buchungen wieder offen.

**Automatisch abrechnen (optional, Standard aus):** In den Einstellungen kannst du die Abrechnung des Vormonats samt Mail ab einem bestimmten Tag automatisch laufen lassen.

!!! note "Gäste, Bargeld und Steuer"
    Gäste und „bar bezahlt“ laufen nicht über Rechnungen. Im Reiter Verzehr siehst du je Monat, was **bar in der Kasse** sein sollte. Eine Kassenbuch-Buchung machst du selbst. Im Kassenbuch gilt der Verzehr voreingestellt als **wirtschaftlicher Geschäftsbetrieb** (änderbar unter Einstellungen → Steuerliche Bereiche). Ob und wie ihr dafür Steuern abführen müsst, klärt bitte mit eurem Steuerberater.

!!! note "Sicherheit und Datenschutz"
    Wer den Link kennt, kann auf einen Namen buchen. Ohne PIN sind Fehlbuchungen deshalb möglich – du siehst sie im Reiter Verzehr. Bei Missbrauch erzeugst du einen **neuen Link**. Auf der öffentlichen Seite stehen nur „Vorname N.“, nie Adressen. Erledigter Verzehr wird nach der eingestellten Frist (Standard 36 Monate) gelöscht, die Rechnungen bleiben erhalten.

# Veranstaltungen (optional)

Mit dem Modul **Veranstaltungen** (Verwaltung → Module, standardmäßig aus) planst du Feste und Termine wie Saisoneröffnung oder Sommerfest: Einladung per Mail, Zu- und Absagen per Link, Teilnehmerlimit mit Warteliste und automatische Erinnerung an die Zusagen.

**So geht es**

1. **Mitglieder → Veranstaltungen → Neue Veranstaltung.** Titel, Beschreibung, Datum, Startzeit, Ort, maximale Teilnehmer (0 = unbegrenzt), Personen je Anmeldung (0 = unbegrenzt, 1 = keine Personenzahl abfragen) und optional die Teilnahmegebühr.
2. **Mitglieder einladen:** Auf der Veranstaltungsseite Mitglieder auswählen (Suche, „Alle auswählen“), optional eine persönliche Nachricht, **Einladungen senden**. Jede Person bekommt eine Mail mit **persönlichem Link**. Dort sagt sie ohne Anmeldung zu oder ab. Große Verteiler gehen in Stapeln raus, das kann ein paar Minuten dauern.
3. **Zusage und Abmelden:** Die Bestätigungsmail und die Erinnerung enthalten denselben Link zum **Abmelden**. Das lässt sich pro Veranstaltung abschalten („Abmelden per Link erlauben“); dann steht in der Mail, dass man sich beim Vorstand melden soll.
4. **Limit und Warteliste:** Ist die Veranstaltung voll, kommen weitere Zusagen auf die Warteliste. Wer absagt, macht Platz: Der Nächste auf der Warteliste rückt automatisch nach und bekommt eine Mail. Als Vorstand kannst du auch über dem Limit zusagen („✔ zusagen“).
5. **Erinnerung, dass die Veranstaltung stattfindet:** In den Einstellungen wählst du, wann die Mail an alle **Zugesagten** rausgeht (1, 2, 3 Tage, 1 oder 2 Wochen vorher, auch mehrere) und kannst einen Hinweis ergänzen („Bitte Salat mitbringen“). Standard: keine Erinnerung. Mit **Jetzt an alle Zusagen erinnern** geht es auch sofort. **Nicht Geantwortete erinnern** schickt eine Nachfrage an alle, die noch nicht geantwortet haben.
6. **Öffentliche Anmeldeseite (optional):** In den Einstellungen einschalten (Standard aus). Den Link siehst du oben auf der Veranstaltungsseite und kopierst ihn mit einem Klick, um ihn auf der Webseite oder per Aushang zu verteilen. Die Anmeldung kann auf Mitglieder beschränkt werden (Erkennung an der E-Mail-Adresse) oder auch Gäste zulassen. Danach kommt eine Bestätigungsmail mit Abmelde-Link.
7. **Gebühr (optional):** Mit „Gebühr als offenen Posten führen“ entsteht bei jeder Zusage ein offener Posten (Gebühr × Personen). Im Kontoauszug-Import wird er dem Mitglied zugeordnet; bei Gästen oder Barzahlung klickst du **✔ bezahlt**.
8. **Wer bringt was (optional):** Im Formular unter „6 · Wer bringt was“ die **Mitbringliste einschalten** (Standard aus). Danach legst du im Reiter **Mitbringliste** Posten an, zum Beispiel „Salate“ mit 6 gesucht, „Kuchen“ mit 4, „Würstchen“ mit 2 (0 = beliebig viele). Wer zusagt, wählt auf seiner Seite aus, was er mitbringt, kann dazuschreiben „Kartoffelsalat“ oder unter „Etwas anderes mitbringen“ frei etwas eintragen. Es steht dabei, wie viele noch gesucht werden und was schon dabei ist (ohne Namen). Sagt jemand ab oder meldet sich ab, wird sein Beitrag **automatisch wieder frei**. Im Backend siehst du, wer was bringt; der Beitrag steht auch in der Bestätigungs- und Erinnerungsmail, im Export und in der Anwesenheitsliste.
9. **Veranstaltung löschen:** In der Übersicht unter der Liste die Veranstaltung im Auswahlfeld wählen und auf **Löschen** klicken (mit Rückfrage). Teilnehmer, Anmeldungen und Mitbringliste werden mit gelöscht. Alternativ im Detail der Veranstaltung.
10. **Am Tag selbst:** **Anwesenheitsliste** drucken oder im Reiter Zugesagt „✔ da“ / „✖ fehlte“ anklicken. **Excel-Export (CSV)** liefert die Teilnehmerliste.

11. **Im Design deiner Website (optional):** Die öffentlichen Seiten erscheinen standardmäßig schlicht und eigenständig. Wie du sie im Design deiner Website anzeigst, steht zentral bei **Verwaltung → Module** (Abschnitt „Öffentliche Seiten im Design der Website").

!!! note "Datenschutz"
    Auf den öffentlichen Seiten stehen keine Namen oder Adressen anderer Teilnehmer. Veranstaltungen samt Teilnehmern werden nach der eingestellten Frist (Standard 24 Monate) automatisch gelöscht. Die Anmeldeseite hat Spamschutz (unsichtbares Feld, Mindestdauer, Begrenzung der Versuche), aber kein Captcha.

# Wirtschaftsplan (optional)

Der Wirtschaftsplan ist ein einfaches Budget für das Jahr: Du planst Einnahmen und Ausgaben, auch solche, die nicht aus dem Kontoauszug kommen, und siehst später, was davon eingetreten ist. Das Modul ist **standardmäßig aus** und wird unter **Verwaltung → Module** eingeschaltet (es setzt das Modul Kontoauszug & Kassenbuch voraus). Du findest es im Menü unter **Finanzen → Wirtschaftsplan**.

## Posten anlegen

1. Unter **Neuer Posten** wählst du **Einnahme** oder **Ausgabe**, gibst einen Titel (z. B. „Platzaufbereitung Frühjahr“ oder „Zuschuss der Stadt“) und den Betrag an.
2. Der **Status** zeigt, wie sicher der Posten ist: **geplant**, **beantragt** (z. B. Förderung, die noch nicht bewilligt ist), **zugesagt** oder **erledigt**. Beantragte Posten werden **nicht** in die Plansumme eingerechnet, sondern getrennt ausgewiesen.
3. Alles Weitere ist **freiwillig**: Fälligkeit, Notiz, Kategorie, Sphäre (ideeller Bereich, Zweckbetrieb usw.) und eine Veranstaltung. Du kannst den Plan also einfach halten und nur Titel, Art und Betrag ausfüllen.
4. Mit **Posten vom Vorjahr übernehmen** startest du ein neues Jahr mit den Posten des Vorjahres (Status wieder „geplant“, ohne Zuordnungen).

## Mitgliedsbeiträge werden automatisch geplant

Die Zeile **Mitgliedsbeiträge** rechnet sich selbst: aktive Mitglieder mal den aktuellen Tarif ihrer Kategorie. Ändert sich ein Tarif oder kommt ein Mitglied dazu oder geht, passt sich die Zeile an. Bereits erzeugte Beiträge des Jahres zählen mit ihrem tatsächlichen Betrag, erlassene nicht. Unter **Einstellungen** kannst du die Automatik abschalten und einen **Abschlag in Prozent** für erwartete Austritte oder Ausfälle eintragen. Als Ist gelten die bezahlten Beiträge des Jahres.

## Buchungen einem Posten zuordnen

Im **Kontoauszug & Kassenbuch** öffnest du eine Buchung. Im Abschnitt **Wirtschaftsplan** wählst du den passenden Posten und den Betrag aus dieser Buchung. Das ist **freiwillig** und unabhängig von der normalen Zuordnung. Ein Posten kann **mehrere Buchungen** haben (Raten, Teilzahlungen), und eine Buchung kann **mehrere Posten** bedienen (eine Rechnung für Platzbau und Material). Im Plan siehst du dann **Ist** und **Rest** mit Balken; sobald das Ist den Plan erreicht, gilt der Posten als erledigt. Die zugeordneten Buchungen sind unter dem Posten aufgeklappt verlinkt. In abgeschlossenen Jahren lassen sich Zuordnungen nicht mehr ändern.

## Bilanz je Veranstaltung

Bei jeder Veranstaltung gibt es den Reiter **Bilanz**: Einnahmen (Teilnahmegebühren aus der Teilnehmerliste plus Einnahme-Posten), Ausgaben (Ausgabe-Posten), Ergebnis, jeweils geplant und Ist, und das Ergebnis je Person. Um Ausgaben oder weitere Einnahmen einer Veranstaltung zuzurechnen, legst du im Wirtschaftsplan einen Posten an und wählst unter **Weitere Angaben** die Veranstaltung. Die echten Beträge kommen über die zugeordneten Buchungen.

## Auswertung

Oben stehen Einnahmen, Ausgaben und Ergebnis, geplant und Ist. Darunter folgt eine Aufstellung **nach Sphären**. Posten ohne Sphäre erscheinen unter „Noch nicht festgelegt“, das ist in Ordnung.

# Vereinsdokumente (optional)

Im Modul **Vereinsdokumente** liegen Satzung, Beitragsordnung, Platz- und Hausordnung und weitere Ordnungen – immer mit der **gültigen Fassung**, allen früheren Fassungen und den Änderungen dazwischen. Das Modul ist **ausgeschaltet**, bis ein Administrator es unter **Verwaltung → Module** einschaltet. Danach erscheint **Verwaltung → Vereinsdokumente**.

## Ein Dokument anlegen

Unten auf der Seite die **Art** wählen (Satzung, Beitragsordnung, Platz- und Hausordnung, Datenschutz, sonstige Ordnung), optional einen Titel eintragen und **Anlegen**. Danach die erste Fassung erstellen:

- **Aus Datei übernehmen:** Word (.docx) oder Text wird **als Text übernommen, das Original liegt zusätzlich in der Dateiablage**. Eine PDF wird nur als Original abgelegt; den Text bitte einfügen oder die Word-Fassung nehmen.
- **Im Club Manager schreiben:** im Editor, Paragrafen als Überschriften („§ 6 Beiträge").

## Fassungen und Freigabe

Jede Fassung beginnt als **Entwurf**. Vor der Freigabe trägst du ein:

- **Gültig ab** (Pflicht) – zum Beispiel der Tag des Beschlusses oder der Eintragung ins Vereinsregister.
- **Beschluss** – Auswahl aus der Beschlusssammlung der freigegebenen Protokolle, zum Beispiel „Beschluss der Mitgliederversammlung vom 22.04.2026, TOP 8".
- **Was ist neu?** – eine kurze Beschreibung der Änderung.

Mit **Speichern und freigeben** wird die Fassung verbindlich und ist nicht mehr änderbar. Für Änderungen legst du **eine neue Fassung aus der letzten** an; sie beginnt als Kopie und wird wieder als Entwurf bearbeitet.

**Gültig** ist immer die neueste freigegebene Fassung, deren Datum erreicht ist. Eine bereits beschlossene Fassung mit späterem Datum steht als „gilt ab …" bereit und löst die bisherige an diesem Tag automatisch ab.

## Änderungen vergleichen

In der Liste der Fassungen zeigt **Änderungen**, was sich gegenüber der vorherigen Fassung geändert hat: Entferntes ist **durchgestrichen**, Neues **grün**. Bei geänderten Absätzen sind die einzelnen Wörter markiert. Mit „nur Änderungen zeigen" werden unveränderte Absätze ausgeblendet. Beim Entwurf vergleicht **Mit gültiger Fassung vergleichen** den neuen Stand mit dem geltenden.

## Für Mitglieder und Interessenten

Je Dokument lässt sich einstellen:

- **im Mitgliederbereich zeigen** – Mitglieder sehen die gültige Fassung im Reiter **Dokumente** (Reiter unter Vereinsdokumente → Einstellungen einschalten, standardmäßig aus) samt Hinweis auf eine kommende Fassung.
- **öffentlich abrufbar** – die gültige Fassung ist über einen Link ohne Anmeldung lesbar, zum Beispiel für die Webseite.

Unter **Vereinsdokumente → Einstellungen** wählst du außerdem, welches (öffentliche) Dokument im **Beitrittsformular** verlinkt wird. Beim Satz „unter Anerkennung der Satzung …" erscheint dann „(Satzung lesen)" mit der jeweils gültigen Fassung.

Jede Fassung lässt sich über **ansehen** als Seite mit Vereinskopf öffnen und mit Strg+P als PDF speichern.

!!! note "Wer darf was?"
    Dokumente anlegen, Fassungen schreiben, übernehmen und freigeben: Recht **„Vereinsdokumente pflegen und freigeben"**. Einstellungen und das Löschen ganzer Dokumente: nur Administratoren. Die Originaldateien in der Ablage sind nur für Berechtigte abrufbar.

# Helfer-Bereich (optional)

Der **Helfer-Bereich** ist eine eigene Seite auf der Webseite, auf der Helfer ihre Aufgaben **am Handy** erledigen – ohne WordPress-Menüs, mit großen Kacheln. Das Modul ist **ausgeschaltet**, bis ein Administrator es unter **Verwaltung → Module** einschaltet. Danach erscheint **Verwaltung → Helfer-Bereich**.

## Einrichten (Administrator)

1. Unter **Verwaltung → Helfer-Bereich** den **Namen der Seite** und ihre **Adresse** festlegen (zum Beispiel „Helfer" unter …/helfer/) und mit „Seite jetzt anlegen" speichern.
   **Darstellung:** Die **Seitenvorlage** wählen – mit Elementor zum Beispiel „Elementor Volle Breite" (mit Kopf und Fuß der Webseite) oder „Elementor Canvas" (leere Seite). Standardmäßig übernimmt der Helfer-Bereich **Schrift und Farben der Webseite** (Elementor-Globale Farben bzw. Theme). Den eigenen Kopf mit Vereinslogo kann man ausschalten, wenn der Kopf der Webseite sichtbar ist. Alternativ die Seite mit Elementor gestalten und den Shortcode `[club_helper]` in ein Shortcode-Element setzen.
2. **Standard-Ansicht** für neue Helfer wählen: **Einfach & groß** (größere Schrift, eine Kachel pro Zeile, große Knöpfe) oder **Normal**.
3. Die **Aufgaben** einschalten, die im Helfer-Bereich erscheinen sollen: **Zählerstände**, **Mängel bearbeiten**, **Inventar**, **Platzwart** und **Mangel melden (Mitglieder)** und **Arbeitsstunden melden**.
4. Unter **Helfer & Rechte** den Helfern das passende Recht geben (Zählerstände: „Zählerstände erfassen und ansehen", Mängel: „Mängel bearbeiten", Inventar: „Inventar pflegen und verleihen", Platzwart: „Buchungen einsehen" – zum Sperren zusätzlich „Buchungen bearbeiten/stornieren"). „Mangel melden" steht jedem angemeldeten Mitglied offen.

Die Seite wird nicht von Suchmaschinen erfasst, nicht zwischengespeichert und zeigt keine WordPress-Leiste. Die Anmeldung ist die normale WordPress-Anmeldung – mit Captcha, Fehlversuch-Bremse und Zwei-Faktor aus **Anmeldung & Sicherheit**, wenn dort eingeschaltet.

## So arbeiten Helfer damit

1. Seite im Handy öffnen und anmelden. **Tipp:** Im Browser-Menü „Zum Startbildschirm hinzufügen" – dann wirkt die Seite wie eine App.
2. Die Aufgabe antippen. Gibt es nur eine (zum Beispiel Zählerstände), öffnet sie sich gleich.
3. **Zählerstände:** Zähler antippen (Kachel mit Ort und letztem Stand) → **Foto aufnehmen** → der **Vorschlag der KI** erscheint im Feld (wenn die automatische Auslesung eingeschaltet ist) → mit dem Zähler vergleichen → **Speichern**. Danach erscheint die Bestätigung und die Liste „Nächster Zähler"; heute schon abgelesene Zähler sind grün mit Häkchen.
4. Ist ein Wert nicht plausibel (zum Beispiel niedriger als der letzte bei einem Zähler, der nicht rückwärts laufen darf), erscheint die Meldung direkt darüber, der eingegebene Wert bleibt stehen.
5. **Mängel** (Helfer mit Recht): offene Mängel als Kacheln, **dringende** (Gefahr) oben und rot. **Neuen Mangel erfassen**: Ort, was kaputt ist, Häkchen bei Verletzungsgefahr, bis zu 3 Fotos. Einen Mangel öffnen: Beschreibung, Fotos und Verlauf; große Knöpfe **In Arbeit**, **Wartet auf Material oder Firma**, **Erledigt** (mit Pflichtangabe, was gemacht wurde) oder **Kein Mangel**; außerdem Notiz und weitere Fotos. Zuständiger und Dringlichkeit bleiben dabei unverändert – die legt der Vorstand im Backend fest.
6. **Inventar** (Helfer mit Recht): Kacheln **Prüfungen fällig** (überfällige rot), **Ausleihen** und **Ausgeliehen / Rückgabe**, dazu eine Suche nach Name oder INV-Nummer. Beim Gegenstand: Art wählen (Prüfung, Wartung, Reparatur, Notiz), optional Notiz und **Foto oder PDF** (zum Beispiel das Prüfprotokoll), dann das Ergebnis antippen – **In Ordnung**, **Mängel festgestellt** oder **Nicht bestanden** (der Gegenstand gilt dann als außer Betrieb). Der nächste Prüftermin rückt automatisch weiter. Bei ausleihbaren Gegenständen: Mitglied wählen oder Namen eintragen, Anzahl, „zurück bis" → **Ausleihe eintragen**; die Rückgabe ist ein Tipp auf **Zurückgegeben**.
7. **Platzwart**: die **Belegung** aller Tennisplätze für heute (mit ‹ › zu anderen Tagen) – Buchungen und Sperren nach Uhrzeit. **Plätze sperren**: Plätze antippen (alle sind vorausgewählt), „ganzer Tag" oder von–bis, Grund per Knopf (Platz nass, Platzpflege, Turnier, Medenspiel) → **Sperre eintragen**. Danach erscheinen die **betroffenen Buchungen** mit Telefon und E-Mail, damit die Personen informiert werden können – bestehende Buchungen werden durch eine Sperre nicht automatisch storniert. Eine Sperre lässt sich mit **aufheben** wieder entfernen. Das Clubhaus wird hier nicht gesperrt.
9. **Arbeitsstunden** (jedes angemeldete Mitglied, wenn eingeschaltet): Datum, Beschreibung, Name(n) und Stunden; mit **Weitere Person** mehrere auf einmal. Die erste Zeile ist mit dem eigenen Namen vorbelegt. Die Meldung steht im Backend unter „Meldungen von der Webseite“ auf „offen“, bis der Vorstand sie bestätigt.
8. **Mangel melden** (jedes angemeldete Mitglied, wenn eingeschaltet): Ort, Beschreibung, Gefahr-Häkchen, Fotos → **Mangel melden**. Darunter stehen die eigenen Meldungen mit ihrem Stand. Mitglieder sehen keine fremden Meldungen und können weder Dringlichkeit noch Zuständigen festlegen; höchstens 10 Meldungen je Stunde.
9. Unten auf der Seite lässt sich die Ansicht umschalten („Einfach, große Ansicht" / „Normale Ansicht") – die Wahl wird für jede Person gespeichert. Daneben: **Abmelden**.

!!! note "Gleiche Regeln wie im Backend"
    Gespeichert wird über genau dieselben Funktionen wie im Backend: dieselben Prüfungen, dasselbe Foto als Beleg, dasselbe Änderungsprotokoll. Wer kein Recht hat, sieht keine Aufgaben und keine Daten.

# Anmeldung & Sicherheit

Unter **Verwaltung → Anmeldung & Sicherheit** (nur Administratoren) lässt sich die Anmeldung an der Webseite absichern. Die Einstellungen gelten für **jede** Anmeldung – über die WordPress-Anmeldeseite ebenso wie über Anmeldeformulare auf der Webseite. Alles ist **standardmäßig ausgeschaltet**.

## Die Bausteine

- **Captcha bei der Anmeldung:** dasselbe hCaptcha (bzw. reCAPTCHA) wie beim Beitrittsformular. Wirkt nur, wenn unter Einstellungen ein Captcha mit Schlüssel eingerichtet ist.
- **Fehlversuche bremsen:** Nach zum Beispiel 5 falschen Passwörtern von derselben Internetadresse ist die Anmeldung dort für 15 Minuten gesperrt – auch mit dem richtigen Passwort.
- **Angemeldet bleiben:** Wie lange die Anmeldung mit dem Häkchen „Angemeldet bleiben" gilt (Standard 14 Tage wie bei WordPress).
- **Zwei-Faktor-Anmeldung:** Nach dem Passwort wird zusätzlich ein Code abgefragt. Wählbar: **aus**, **freiwillig** (jeder kann sie im Profil einschalten), **Pflicht für Administratoren** oder **Pflicht für Administratoren und Helfer**. Erlaubte Verfahren: **Authenticator-App** und/oder **Code per E-Mail**.

## Zwei-Faktor einrichten (für jeden Helfer)

1. Oben rechts auf den eigenen Namen → **Profil**.
2. Abschnitt **Zwei-Faktor-Anmeldung (Club Manager)**:
   - **App:** Eine Authenticator-App installieren (kostenlos, zum Beispiel Google Authenticator, Microsoft Authenticator oder Aegis), den **QR-Code scannen**, den angezeigten sechsstelligen Code eintragen und **Profil aktualisieren**.
   - **oder E-Mail:** Häkchen bei „Stattdessen Code per E-Mail" setzen und Profil aktualisieren. Bei jeder Anmeldung kommt dann ein Code per Mail, der 10 Minuten gilt.
3. Danach erscheinen einmalig **10 Notfallcodes**. Ausdrucken oder sicher aufbewahren – jeder Code gilt einmal, falls das Handy nicht zur Hand ist.

Bei der Anmeldung gibst du nach dem Passwort den Code ein. Darunter gibt es die Wege „Stattdessen Code per E-Mail" und „Notfallcode verwenden".

!!! note "Pflicht, aber noch nicht eingerichtet"
    Ist die Zwei-Faktor-Anmeldung für dich Pflicht und noch nicht eingerichtet, kommt bei der nächsten Anmeldung automatisch ein Code per E-Mail. Ist nur die App erlaubt, erscheint der QR-Code zur Einrichtung direkt im Anmeldefenster.

## Wenn etwas nicht klappt

- **Handy verloren:** mit einem Notfallcode anmelden und die App neu einrichten. Ohne Notfallcode: Ein Administrator öffnet unter Benutzer das Profil und setzt bei „Zwei-Faktor für diesen Benutzer zurücksetzen" das Häkchen.
- **Niemand kommt mehr hinein** (zum Beispiel weil der Mailversand ausgefallen ist): In der Datei **wp-config.php** die Zeile `define( 'TB_DISABLE_2FA', true );` ergänzen – dann wird kein zweiter Faktor abgefragt. Nach der Reparatur die Zeile wieder entfernen.
- **Programme wie Home Assistant** melden sich über ein **Anwendungspasswort** an; dafür gilt der zweite Faktor bewusst nicht. Über die alte XML-RPC-Schnittstelle ist für Konten mit zweitem Faktor keine Anmeldung mit Passwort allein möglich.

!!! warning "Vor dem Einschalten der Pflicht"
    Im Systemstatus eine **Testmail** senden. Ohne funktionierenden Mailversand kommt der E-Mail-Code nicht an. Ist bereits ein anderes Plugin für Zwei-Faktor oder Captcha aktiv (zum Beispiel Wordfence oder Solid Security), schaltet der Club Manager seinen Teil nicht zusätzlich ein.

# Mitgliederbereich (optional)

Der **Mitgliederbereich** ist ein geschützter Bereich auf der Webseite. Mitglieder melden sich dort an und können – **nach Freigabe durch den Verein** – ihre Kontaktdaten ändern und Arbeitsstunden melden. Alles ist **standardmäßig ausgeschaltet**.

## Einschalten

**Verwaltung → Mitgliederbereich** (nur Administratoren). Es gibt einen **Hauptschalter** und je einen Schalter für:

- **Selbstauskunft:** Adresse, Telefon und E-Mail ändern
- **Bankverbindung ändern:** nur zusammen mit der Selbstauskunft, Genehmigung nur durch Administratoren
- **Arbeitsstunden melden:** mit einer Höchststundenzahl je Meldung (Standard 12)

Optional trägst du E-Mail-Adressen ein, die bei **jedem neuen Antrag** benachrichtigt werden.

!!! note "Ausgeschaltet heißt unsichtbar"
    Ist eine Funktion aus, gibt es sie weder auf der Webseite noch im Menü. Ohne Hauptschalter wirken auch die einzelnen Schalter nicht.

## So kommen Mitglieder hinein

1. Lege die Seite mit dem Shortcode an (Knopf „Seite als Entwurf anlegen"), prüfe sie und veröffentliche sie.
2. Die **Zugänge** gibt es schon: Sobald ein Mitglied mit E-Mail-Adresse angelegt wird, entsteht automatisch ein Website-Konto. Die Einstellungsseite zeigt, wie viele Mitglieder bereits eines haben.
3. Beim ersten Mal nutzen Mitglieder auf der Seite **„Passwort vergessen / erstmals festlegen"**.
4. Familien mit gemeinsamer E-Mail-Adresse wechseln im Bereich zwischen den verknüpften Personen.

## Was Mitglieder tun können

**Meine Daten:** Straße, PLZ, Ort, Telefon, Mobil, E-Mail und zweite E-Mail ändern. Der Name ist nicht änderbar. Ein offener Wunsch lässt sich zurückziehen. Wer die **Bankverbindung** ändert, muss eine gültige IBAN eingeben und die **Einzugsermächtigung bestätigen**.

**Arbeitsstunden:** Datum (nicht in der Zukunft), Stunden und eine kurze Beschreibung. Das Mitglied sieht angerechnete Stunden und das Soll sowie den Status seiner Meldungen.

**Mangel melden:** nur wenn unter Mängel → Einstellungen eingeschaltet (siehe „Mängel und Inventar"). Das Mitglied sieht auch den Stand seiner eigenen Meldungen.

**Protokolle:** nur wenn unter Protokolle → Einstellungen eingeschaltet. Freigegebene Protokolle der Mitgliederversammlung zum Lesen und Drucken.

**Dokumente:** nur wenn unter Vereinsdokumente → Einstellungen eingeschaltet. Gültige Fassungen von Satzung und Ordnungen.

## Anträge bearbeiten

Offene Anträge erscheinen unter **Mitglieder → Anträge** (mit Zähler im Menü) und in der Übersicht.

1. Den Antrag prüfen. Bei Datenänderungen siehst du alt und neu nebeneinander.
2. **Genehmigen:** Die Änderung wird übernommen, und das Mitglied erhält eine E-Mail.
3. **Ablehnen:** optional mit Begründung. Das Mitglied erhält ebenfalls eine E-Mail.

**Wer darf was?**

- **Datenänderungen:** Recht „Mitglieder bearbeiten/anlegen" (bei Kategorie-Einschränkung nur für die erlaubten Kategorien)
- **Arbeitsstunden:** Recht „Arbeitsstunden erfassen"
- **Bankverbindung:** nur **Administratoren** (die IBAN ist verschlüsselt gespeichert, Helfer sehen sie nur maskiert)

!!! note "SEPA-Mandat"
    Bei einer genehmigten IBAN-Änderung bleibt die **Mandatsreferenz unverändert**. Ob ein neues Mandat nötig ist, entscheidet der Kassenwart.

# Verwaltung und Datenschutz

## Einstellungen

**Verwaltung → Einstellungen** (nur Administratoren): ganz oben **Verein** mit dem **Vereinsnamen und dem Vereinslogo für alle Ausdrucke** (Protokolle, Spenden-Dokumente) – einmal hier gewählt, überall verwendet. Danach Öffnungszeiten, Slot-Dauer, Vorausbuchung, Zahlung (Stripe, PayPal), Captcha, Beitrittsformular mit Mailtexten, Anzeige, E-Mail-Versand. Hier liegen auch die Zugangsschlüssel. Sie bleiben deshalb **immer** Administratoren vorbehalten.

## Online-Zahlung (optional)

Kostenpflichtige Buchungen können online bezahlt werden. Jede Zahlungsart ist **einzeln ein- und ausschaltbar** (Verwaltung → Module, Gruppe „Einzelfunktionen": *Zahlung: Stripe*, *Zahlung: PayPal*, *Zahlung: Mollie*) und braucht ihre Zugangsdaten unter **Verwaltung → Einstellungen → Zahlung & SEPA**. Oben dort stehen die drei Zahlungsarten mit Schalter „anbieten", Status („Zugangsdaten eingetragen", Hinweis **TESTMODUS** bzw. **SANDBOX**) und dem Knopf **Verbindung testen** (nach dem Speichern).

| Zahlungsart | Was Kunden bezahlen können | Kosten |
|---|---|---|
| **Stripe** | Karte, Apple Pay, Google Pay; optional alle im Stripe-Dashboard aktivierten Zahlarten (SEPA, Klarna …) | nur je Zahlung |
| **PayPal** | PayPal-Konto, Karte über PayPal | nur je Zahlung |
| **Mollie** | Karte, Apple Pay, Google Pay, PayPal, SEPA-Lastschrift, Klarna, iDEAL, Bancontact, EPS u. a. – welche, stellt der Verein im Mollie-Dashboard ein | keine Grundgebühr, nur je Zahlung |

**So läuft es für den Kunden:** Er wählt Platz und Zeit, klickt auf *Weiter zur Zahlung*. Ist **eine** Zahlungsart eingerichtet, geht es direkt zur Bezahlseite; sind **mehrere** eingerichtet, wählt er („Wie möchtest du bezahlen?"). Nach der Zahlung kommt er auf die Buchungsseite zurück, ein Fenster meldet das Ergebnis, und die Bestätigung kommt per E-Mail. Kostenlose Buchungen werden sofort bestätigt. Ist Online-Zahlung nicht verlangt oder keine Zahlungsart eingerichtet, werden Buchungen wie bisher direkt bestätigt.

**Einrichten (jeweils einmal):**

1. **Stripe:** Im Stripe-Dashboard den *Secret Key* (und den Publishable Key) kopieren. Empfohlen: unter Entwickler → Webhooks einen Eintrag mit der im Club Manager angezeigten **Webhook-URL** anlegen (Ereignisse: *checkout.session.completed*, *expired*, *async_payment_succeeded*, *async_payment_failed*) und dessen **Webhook Secret** eintragen.
2. **PayPal:** Im PayPal Developer Dashboard eine App anlegen; *Client ID* und *Secret* eintragen. *Sandbox-Modus* zum Testen, für echte Zahlungen ausschalten. Optional einen Webhook mit der angezeigten Adresse anlegen (Ereignisse *CHECKOUT.ORDER.APPROVED* und *PAYMENT.CAPTURE.COMPLETED*) und die **Webhook-ID** eintragen.
3. **Mollie:** Konto bei Mollie anlegen, die gewünschten Zahlarten im Mollie-Dashboard aktivieren und den **API-Schlüssel** eintragen (*test_…* = Testmodus, *live_…* = echte Zahlungen). Ein Webhook muss nicht eingerichtet werden. „Verbindung testen" zeigt die aktiven Zahlarten.
4. Unter **Module** die Zahlungsart einschalten, dann **Verbindung testen** und mit einer Testbuchung ausprobieren.

!!! warning "Erst testen, dann echt schalten"
    Stripe-Schlüssel mit *sk_test_*, Mollie-Schlüssel mit *test_* und der PayPal-Sandbox-Modus buchen kein echtes Geld ab. Die Einstellungen und der **Systemstatus** weisen darauf hin. Vor dem Start mit Testschlüsseln eine Buchung bezahlen, dann auf die echten Schlüssel wechseln.

**Was die Sicherheit angeht:**

- Eine Buchung wird **nur bestätigt, wenn der Zahlungsdienst auf Nachfrage bestätigt, dass genau dieser Betrag bezahlt wurde.** Ein aufgerufener Link oder eine eingehende Meldung (Webhook) löst nur diese Nachfrage aus – gefälschte Meldungen bewirken nichts.
- Zahlungs-Meldungen (Webhooks) werden auch bei **ausgeschalteter** Zahlungsart weiter verarbeitet, damit bereits bezahlte Buchungen nicht verloren gehen.
- Bestätigung und E-Mails passieren **nur einmal**, auch wenn Rückkehr des Kunden und Webhook gleichzeitig eintreffen.
- Kann eine Zahlung nicht gestartet werden (zum Beispiel Störung beim Anbieter), wird die Buchung **nicht** unbezahlt bestätigt, sondern der Platz bleibt frei, und der Kunde bekommt eine Meldung.

**Haltezeit:** Beginnt ein Kunde zu bezahlen, ist der Platz für ihn **30 Minuten** vorgemerkt (einstellbar, 10–240 Minuten). Wird nicht bezahlt, gibt der Club Manager ihn automatisch wieder frei – ohne Mail an den Kunden. Bei Zahlarten mit Verzögerung (zum Beispiel Banküberweisung oder SEPA-Lastschrift) bleibt der Platz bis zu **5 Tage** vorgemerkt.

**Die Zahlung steht in der Buchungsliste:** Bei bezahlten Buchungen steht unter „Bezahlt" der Zahlungsdienst; im **Änderungsprotokoll** steht „Zahlung eingegangen" mit Betrag und Referenz.

## Module

**Verwaltung → Module** (nur Administratoren). Hier schaltest du **jeden Bereich** des Club Managers ein oder aus – so lässt er sich zum Beispiel nur als Platzbuchung oder nur als Mitgliederverwaltung nutzen.

| Gruppe | Module |
|---|---|
| **Grundbereiche** | Platzbuchung, Mitgliederverwaltung, Beiträge & SEPA, Arbeitsstunden, E-Mail an Mitglieder, Berichte, Vorstandsbericht, Platzauslastung, Spenden, Display/Kiosk-Ansicht |
| **Erweiterungen** | Zählerstände, Mängelmeldung, Inventarliste, Protokolle, Vereinsdokumente, Dienstpläne, Veranstaltungen, Getränke & Verzehr, BSB-Bestandserhebung, Kontoauszug-Import & Kassenbuch (mit Kassenprüfung) |
| **Einzelfunktionen** | Mitgliederbereich, Warteliste, Buchungs-Erinnerung, Online-Zahlung (mit den Zahlungsarten Stripe, PayPal und Mollie einzeln), Arbeitsstunden melden ohne Anmeldung, Geburtstagsgruß, Datenschutz-Bereinigung, Posteingang für Rundmails |

- **Abhängigkeiten:** Manche Module bauen auf anderen auf, zum Beispiel Beiträge, Arbeitsstunden, E-Mail und Berichte auf der Mitgliederverwaltung, Platzauslastung und Warteliste auf der Platzbuchung. Ist das Grundmodul aus, sind die abhängigen ausgegraut und wirken nicht. Beim Abschalten eines Grundmoduls fragt die Seite nach und nennt, was dadurch mit ausgeblendet wird.
- **Abschalten löscht nichts.** Ein ausgeschalteter Bereich verschwindet aus Menü und Webseite, seine Hintergrundaufgaben ruhen, und auch direkte Adressen und Formulare sind gesperrt. Nach dem Wiedereinschalten ist alles wie vorher da.
- **Einzelfunktionen** haben zusätzlich ihren Schalter auf der jeweiligen Detailseite; beide Stellen zeigen immer denselben Stand. Über **Einstellungen →** springst du direkt dorthin.
- **Immer vorhanden:** Übersicht, Einstellungen, Module, Helfer & Rechte, Änderungsprotokoll und Systemstatus.
- Ohne Beiträge, aber mit Arbeitsstunden heißt der Menüpunkt „Arbeitsstunden & Kategorien"; die **Mitgliedskategorien** sind immer erreichbar, solange die Mitgliederverwaltung an ist.

### Öffentliche Seiten im Design der Website

Dienstpläne, Veranstaltungen (Anmeldung und Antwort) und die Getränke-Erfassung sind per Link ohne Anmeldung erreichbar. Standardmäßig sind das schlichte, eigenständige Seiten. Unten auf **Verwaltung → Module** stellst du **einmal für alle** ein, dass sie im Design deiner Website erscheinen (mit Kopf, Menü und Schrift):

1. **Seite „Anmeldung & Termine“ automatisch anlegen** klicken. Der Club Manager legt eine WordPress-Seite mit dem Inhalt `[club_page]` an und schaltet die Einstellung ein. Alternativ legst du selbst eine Seite mit `[club_page]` an, trägst ihre Adresse ein und hakst **Im Design der Website anzeigen** an.
2. Unter dem Formular zeigt eine **Prüfzeile**, ob die Seite gefunden wird und `[club_page]` enthält. Verwendest du einen Seitenbaukasten, füge dort einen „Shortcode“-Baustein mit `[club_page]` ein.
3. **Eigene Seite oder bestehende Seite:** Am einfachsten ist eine eigene Seite. Du kannst `[club_page]` aber auch **unter** andere Inhalte setzen, zum Beispiel unter den Kalender auf einer Seite „Aktuelles“. Dort zeigt `[club_page]` ohne Link die **kommenden Veranstaltungen mit öffentlicher Anmeldung** als Liste („Infos & Anmeldung“); öffnet jemand einen Anmelde- oder Antwortlink, erscheint stattdessen die jeweilige Seite. Seiten mit anderen Club-Manager-Bereichen, aber ohne `[club_page]`, werden nicht verwendet (die Prüfzeile warnt).
4. Ab dann zeigen **alle Links** (Einladungen, Bestätigungen, Abmelde-Links, Anmeldeseite, Tresen-Link) auf diese Seite. Bereits verschickte Links mit der alten Adresse werden automatisch auf diese Seite weitergeleitet.
5. Die Seite wird für Suchmaschinen gesperrt. Läuft ein Seiten-Cache-Plugin, nimm sie vom Cache aus.

!!! note "Neuinstallation"
    Bei einer neuen Installation ist alles aus. Beim ersten Öffnen fragt die Seite „Wofür nutzt ihr den Club Manager?" – einfach die benötigten Bereiche anhaken. Bei einem Update bleibt alles so, wie es bisher genutzt wurde.

## Systemstatus

**Verwaltung → Systemstatus** (nur Administratoren) beantwortet die Frage „Läuft alles?" in verständlicher Form. Ein farbiger Hinweis oben fasst das Ergebnis zusammen, darunter stehen die einzelnen Prüfungen mit Haken (in Ordnung), Warnzeichen (Hinweis) oder Kreuz (Problem):

- **Server und Plugin:** PHP- und WordPress-Version, Plugin-Version, Arbeitsspeicher, Zeitzone, HTTPS
- **PHP-Erweiterungen:** was der Server für Verschlüsselung, Umlaute, Bilder, ZIP und Zahlungen braucht
- **Hintergrundaufgaben:** ob die täglichen und stündlichen Aufgaben (Erinnerungen, Austritte, Warteliste) eingeplant sind, **wann sie zuletzt gelaufen sind** (Datum, „vor …“, Dauer) und wann der nächste Lauf ansteht. Ein überfälliger Lauf erscheint als Hinweis. Ist der WordPress-Cron abgeschaltet, steht das ebenfalls dort.
- **Zeitmessung langsamer Seiten (optional, Standard aus):** zeichnet Club-Manager-Seiten auf, die länger als eine einstellbare Zeit brauchen (Zeitpunkt, Seite, Dauer, Datenbank-Abfragen). Hilft zu klären, warum das Menü nach einer Pause manchmal lange braucht – oft ist der Server nach Leerlauf „kalt“ und der Club Manager nicht schuld.
- **E-Mail:** ob ein SMTP-Zugang eingerichtet ist. Mit **Testmail an meine Adresse senden** prüfst du den Versand sofort.
- **Datenbank und Dateien:** ob alle Tabellen vorhanden sind, der geschützte Ordner für Fotos und Dokumente beschreibbar ist und ob er **von außen wirklich gesperrt** ist (das System ruft dafür eine Testdatei über die Webadresse ab).
- **Optionale Funktionen:** ein Überblick, was eingeschaltet ist

!!! tip "Bei Problemen zuerst hierher"
    Wenn Erinnerungen oder Mails ausbleiben, zeigt der Systemstatus meist sofort den Grund, zum Beispiel einen nicht laufenden Cron oder fehlende SMTP-Einstellungen.

## Helfer und Rechte

**Verwaltung → Helfer & Rechte** (nur Administratoren).

**Einen Helfer ernennen**

1. **Neuen Helfer ernennen** wählen. Die Person braucht bereits ein Website-Konto (Mitglieder mit E-Mail-Adresse haben es).
2. Gewünschte **Rechte** ankreuzen (Tabelle unten).
3. Optional: **Zugriff auf Mitglieder einschränken**, zum Beispiel nur Kinder und Jugendliche. Der Helfer sieht und bearbeitet dann nur Mitglieder dieser Kategorien.
4. **Berechtigungen speichern**.

!!! warning "Neue Rechte nachtragen"
    Bei einem bestehenden Helfer werden neue Rechte **nicht automatisch** vergeben. Öffne ihn, setze die Häkchen und speichere.

**Die Rechte im Überblick**

| Recht | Was es freischaltet |
|---|---|
| Buchungen einsehen | Menü Buchungen und Wiederkehrend ansehen, Übersicht |
| Buchungen bearbeiten/stornieren | Buchungen ändern, Einzeltermine, Sperrzeiten |
| Eigene wiederkehrende Buchungen | Serien anlegen und ändern, aber nur eigene |
| Mitgliederliste einsehen (ohne IBAN) | Mitglieder ansehen, ohne Bankdaten |
| Mitglieder bearbeiten/anlegen | Mitglieder bearbeiten, anlegen, Austritt, Datenänderungs-Anträge |
| Berichte einsehen | Diagramme und Auswertungen, Vorstandsbericht (ohne Finanzen) und Platzauslastung |
| Beitritte freigeben | Beitrittsanträge freigeben |
| Arbeitsstunden erfassen | Arbeitsstunden-Meldungen von Mitgliedern bearbeiten |
| E-Mail an Mitglieder senden | Rundmails und Archiv |
| Zählerstände erfassen und ansehen | Zählerstände erfassen, Verlauf und Auswertung (nur wenn das Modul eingeschaltet ist) |
| Mängel bearbeiten | Mängel ansehen, erfassen, Status, Zuständigkeit und Notizen (nur mit Modul) |
| Inventar pflegen und verleihen | Gegenstände anlegen und ändern, Prüfungen eintragen, Ausleihe, CSV (nur mit Modul) |
| Protokolle schreiben und freigeben | Protokolle anlegen, übernehmen, freigeben, berichtigen, Anlagen, Beschlusssammlung (nur mit Modul) |
| Vereinsdokumente pflegen und freigeben | Satzung und Ordnungen anlegen, Fassungen schreiben, übernehmen, freigeben, vergleichen (nur mit Modul) |
| Beiträge einsehen, Zahlungen als bezahlt markieren | derzeit ohne Wirkung (Beiträge & Stunden bleibt Administratoren vorbehalten) |

!!! warning "Immer nur Administratoren"
    **Bankdaten (IBAN, SEPA)**, **Zugangsschlüssel**, **Einstellungen**, **Spenden** und **Beiträge & Stunden** sind Administratoren vorbehalten, egal welche Häkchen ein Helfer hat.

## Änderungsprotokoll

**Verwaltung → Änderungsprotokoll** (nur Administratoren) zeigt, **wer wann was** geändert hat: Mitglieder (mit altem und neuem Wert), Buchungen, Serien, Sperrzeiten, Spenden, Bestätigungen, Ehrenamtspauschale und Helfer-Rechte.

- Filter nach Bereich, Benutzer und Suchbegriff
- **Bankdaten** stehen nie mit Werten drin, nur als „geändert"
- Einträge werden nach **24 Monaten** automatisch gelöscht
- Im Mitgliedsformular führt ein Link direkt zum Verlauf des Mitglieds

## Datenschutz

Drei Funktionen helfen beim Datenschutz. Sie stehen im Mitgliedsformular bzw. unter Mitglieder-Einstellungen (nur Administratoren).

**Datenauskunft**

Im Mitgliedsformular erzeugen **Datenauskunft (HTML)** und **JSON** eine Übersicht aller zu einer Person gespeicherten Daten: Stammdaten, Beiträge, Arbeitsstunden, Notizen, Buchungen, erhaltene Mails, Spenden und mehr. Das HTML lässt sich als PDF speichern. Jede Auskunft steht im Änderungsprotokoll.

**Löschanfrage: Anonymisieren**

Für **ausgetretene** Mitglieder gibt es **Anonymisieren**. Name, Kontakt- und Bankdaten, Geburtsdatum, Notizen und das Website-Konto werden entfernt. **Beitragsbuchungen und Statistik bleiben erhalten.** Der Schritt ist **nicht rückgängig** zu machen.

**Automatische Bereinigung**

Unter Mitglieder-Einstellungen → Datenschutz kann der Verein ausgetretene Mitglieder nach einer Frist (Standard 10 Jahre ab Austritt) automatisch bereinigen: entweder **Anonymisieren** (empfohlen) oder **Vollständig löschen**. Die Funktion ist **ausgeschaltet**, bis sie aktiviert wird. Eine Vorschau zeigt, wer betroffen wäre.

!!! warning "Aufbewahrungsfristen"
    Beitragsbelege unterliegen steuerlichen Aufbewahrungsfristen. Klärt die Frist vor dem Einschalten mit dem Kassenwart oder Steuerberater. „Vollständig löschen" entfernt auch Beitragsdatensätze.

    Seit Version 2.89 gilt bei „Vollständig löschen“ mindestens eine Frist von 10 Jahren. Mitglieder mit Beitrags- oder Arbeitsstunden-Datensätzen werden dabei nur anonymisiert, nicht gelöscht. Die Bankbuchungen im Kassenbuch (Name und IBAN der Gegenpartei) bleiben unverändert, weil sie Buchhaltungsbelege sind. Außerdem gibt es die Einstellung **Beim Löschen des Plugins alle Daten entfernen** (Standard: aus): Ohne sie bleiben alle Daten erhalten, wenn das Plugin in WordPress gelöscht wird.

# Wer sieht welche Menüpunkte?

Im Menü steht je Bereich ein Eintrag; die einzelnen Seiten sind dort Reiter. Ein Helfer sieht nur die Reiter, für die er ein Recht hat – und nur Bereiche, in denen mindestens ein Reiter für ihn freigegeben ist.

| Bereich → Reiter | Administrator | Helfer, wenn er dieses Recht hat |
|---|---|---|
| Übersicht | ja | eines der Rechte: Buchungen einsehen, Mitglieder einsehen/bearbeiten, Beitritte freigeben |
| Buchungen → Buchungen | ja | Buchungen einsehen |
| Buchungen → Wiederkehrend | ja | Buchungen einsehen/bearbeiten oder Eigene Serien |
| Buchungen → Sperrzeiten | ja | Buchungen bearbeiten/stornieren |
| Buchungen → Plätze & Ressourcen, Erinnerung & Warteliste | ja | nein |
| Mitglieder → Mitglieder | ja | Mitgliederliste einsehen |
| Mitglieder → Dienstpläne (Modul) | ja | Arbeitsstunden erfassen |
| Mitglieder → Veranstaltungen (Modul) | ja | Veranstaltungen verwalten |
| Finanzen → Getränke & Verzehr (Modul) | ja | Getränke & Verzehr verwalten |
| Mitglieder → Anträge (nur wenn Mitgliederbereich aktiv) | ja | Mitglieder bearbeiten oder Arbeitsstunden erfassen |
| Mitglieder → Antrags-Archiv, Jubiläen, Dubletten, Import, Mitgliederbereich, Mitglieder-Einstellungen | ja | nein |
| E-Mail an Mitglieder | ja | E-Mail an Mitglieder senden |
| Finanzen → Beiträge & Stunden, Spenden | ja | nein |
| Finanzen → Offene Buchungen | ja | Zahlungen als bezahlt markieren |
| Finanzen → Kassierer-Start, Kontoauszug & Kassenbuch, Kassenprüfung (Modul) | ja | Finanzen: Kontoauszug, Kassenbuch, Kassenprüfung (Kassierer) – oder „Finanzen nur ansehen“ (Kassenprüfer, nur lesen) |
| Auswertungen → Berichte | ja | Berichte einsehen |
| Auswertungen → Vorstandsbericht, Platzauslastung | ja | Berichte einsehen (Vorstandsbericht ohne Finanzen) |
| Auswertungen → BSB-Bestandserhebung | ja | nein |
| Anlage & Geräte → Mängel / Inventar / Zählerstände (je nach Modul) | ja | Mängel bearbeiten / Inventar pflegen und verleihen / Zählerstände erfassen und ansehen |
| Protokolle & Dokumente → Protokolle / Vereinsdokumente (je nach Modul) | ja | Protokolle schreiben und freigeben / Vereinsdokumente pflegen und freigeben |
| Verwaltung (alle Reiter) | ja | nein |
| Hilfe | ja | ja |

# Häufige Fragen

**Ein Helfer sieht zu viel oder zu wenig.**
Unter Helfer & Rechte die Häkchen prüfen und mit „Berechtigungen speichern" bestätigen. Bankdaten, Einstellungen, Spenden und Beiträge & Stunden sind immer Administratoren vorbehalten.

**Ein Kunde hat bezahlt, aber keine Bestätigung bekommen.**
Im Zahlungsdienst (Stripe, PayPal oder Mollie) prüfen, ob die Zahlung wirklich eingegangen ist. Ist sie eingegangen, wird die Buchung beim nächsten Webhook oder wenn der Kunde zurückkehrt bestätigt; ohne eingerichteten Webhook geschieht das nur bei der Rückkehr. Im Zweifel die Buchung im Backend auf „Bestätigt" setzen. Ein eingerichteter Webhook macht das zuverlässig.

**Ich bekomme die Mail „Zahlung bitte prüfen" oder „Zahlung für bereits vergebenen Platz".**
*Zahlung bitte prüfen:* Es ist Geld eingegangen, aber der Betrag oder die Zuordnung passt nicht zur Buchung. Die Buchung bleibt vorgemerkt; im Zahlungsdienst nachsehen und die Buchung bei Bedarf von Hand bestätigen oder die Zahlung erstatten. *Zahlung für bereits vergebenen Platz:* Der Kunde hat nach Ablauf der Haltezeit gezahlt, und der Platz ist inzwischen anderweitig gebucht – bitte den Betrag erstatten oder mit dem Kunden einen anderen Termin klären.

**Ein Platz ist „vorläufig" gesperrt, obwohl niemand mehr bezahlt.**
Angefangene Zahlungen geben den Platz nach der Haltezeit (Standard 30 Minuten) automatisch frei, spätestens beim nächsten Aufruf der Platzübersicht. Von Hand angelegte vorläufige Buchungen bleiben dagegen bestehen – sie sind nicht davon betroffen.

**Wo finde ich eine Seite, die früher direkt im Menü stand?**
Seit Version 2.66 steht im Menü je Bereich ein Eintrag; die Seite ist jetzt ein **Reiter** oben im passenden Bereich – zum Beispiel *Sperrzeiten* unter **Buchungen**, *Dubletten* unter **Mitglieder**, *Vorstandsbericht* unter **Auswertungen**, *Module* und *Systemstatus* unter **Verwaltung**. Alte Lesezeichen funktionieren weiter.

**Ich habe einen Menüpunkt nicht, den die Anleitung nennt.**
Er ist entweder für deine Rolle nicht freigegeben, oder der Bereich ist unter Verwaltung → Module ausgeschaltet – auch indirekt, weil ein benötigter Grundbereich aus ist (zum Beispiel gibt es ohne Mitgliederverwaltung keine Beiträge). „Anträge" erscheint zum Beispiel nur, wenn der Mitgliederbereich eingeschaltet ist.

**Die Freigabe-Mail für einen Beitrittsantrag kommt nicht an.**
Freigeber-E-Mail in den Einstellungen prüfen und den Spam-Ordner ansehen. Notfalls gibt es die manuelle Freigabe in der Mitgliederliste.

**Ich kann keine Spendenbestätigung erstellen.**
Die Seite nennt, was fehlt: meist Finanzamt, Steuernummer, Bescheid-Datum oder die vollständige Anschrift des Spenders.

**Ein Mitglied ist ausgetreten, taucht aber noch als aktiv auf.**
Bei „Kündigung vormerken" bleibt das Mitglied bis zum Austrittstermin aktiv. Danach wird es automatisch inaktiv. Für einen sofortigen Austritt im Dialog „Sofortiger Austritt" wählen.

**Nach dem Hochladen mehrerer Fotos geht es nicht weiter.**
In einer früheren Version (2.43.1) wurde dabei die Adresse des nächsten Schritts falsch gebildet, sodass wieder die Startseite der Erfassung erschien. Das ist ab Version 2.43.2 behoben. Bitte das Plugin aktualisieren und die Seite einmal mit Strg+F5 neu laden.

**Ein Foto lässt sich nicht hochladen.**
Meist ist es größer als der Server erlaubt. Die erlaubte Größe je Foto steht unter dem Upload-Feld und im Systemstatus. Fotos in niedrigerer Qualität aufnehmen oder verkleinern, dann erneut hochladen.

**Beim Nachträglich-Erfassen fehlt das Datum vom Foto.**
Das Foto enthält kein Aufnahmedatum (typisch bei WhatsApp-Fotos oder Screenshots). Das Datum selbst eintragen. Ein „Dateidatum" ist nur ein Hinweis und nicht verlässlich.

**Eine private Feier im Clubhaus kostet viel mehr als eingestellt.**
Das Clubhaus berechnet bei privaten Feiern eine **Pauschale je Feier** (Feld „Preis/Tag € (nur Clubhaus)", sonst der eingetragene Preis), Plätze rechnen **je Stunde**. Bis Version 2.61.1 machte ein Fehler beim Speichern einer Ressource jedes Clubhaus zum „Tennisplatz" – dann wurde je Stunde gerechnet (zum Beispiel 14,5 Std. × 50 € = 725 €). Das Update repariert das automatisch und rechnet nicht bezahlte Buchungen neu; bezahlte bleiben unverändert. Unter Plätze & Ressourcen steht jetzt bei jeder Ressource „je Stunde" oder „je private Feier", in der Buchungsliste unter dem Preis, wie er entsteht.

**Ich gebe „116.197" ein – wird das als 116,197 gespeichert?**
Nein. Ein Punkt mit genau drei Ziffern dahinter gilt als Tausenderpunkt (116.197 = 116197), wie im Deutschen üblich. Nachkommastellen bitte mit Komma eingeben (zum Beispiel 116197,4).

**Die KI setzt das Komma falsch oder verschluckt eine Stelle.**
Das System korrigiert das inzwischen selbst: Passt der gelesene Wert erst mit verschobenem Komma zum letzten Stand (zum Beispiel „11.619,7" bei zuletzt 116.220 → 116.197), steht der korrigierte Wert im Feld, mit dem Hinweis „Komma automatisch korrigiert". Noch zuverlässiger wird es, wenn beim Zähler (Reiter Zähler → Bearbeiten) **Stellen vor dem Komma** eingetragen und gegebenenfalls **Nachkommastellen ignorieren** angekreuzt ist – dann werden die gelesenen Ziffern danach aufgeteilt.

**Beim Speichern erscheint „weicht stark vom vorherigen Stand ab".**
Ein von Hand eingegebener Wert, der weniger als die Hälfte oder mehr als das Doppelte des vorherigen Stands beträgt, wird zur Sicherheit nicht sofort gespeichert – meist ist ein Komma verrutscht. Wert prüfen; stimmt er wirklich (zum Beispiel nach einem Zählertausch ohne Zählerwechsel-Eintrag), **„Wert stimmt trotzdem"** ankreuzen und erneut speichern. Für die Schnittstelle zu Home Assistant gilt diese Sicherung nicht.

**Der vorgeschlagene Zählerstand stimmt nicht.**
Der Vorschlag ist nur eine Hilfe. Bei Rollenzählern verwechselt die Erkennung manchmal rote und schwarze Ziffern oder liest bei Spiegelungen falsch. Vergleiche immer mit dem Foto und korrigiere den Wert von Hand. Bei häufigen Fehlern hilft ein schärferes, gerade aufgenommenes Foto aus kurzer Entfernung oder ein genaueres Modell in den Einstellungen.

**Ein Zählerstand wird abgelehnt.**
Der Wert ist niedriger als der vorherige Stand, höher als ein später erfasster Stand, liegt in der Zukunft oder wurde schon erfasst. Prüfe die Ziffern. Bei einem echten Zählerwechsel „Endstand alter Zähler" und danach „Anfangsstand neuer Zähler" erfassen. Bei Stromzählern ist ein niedrigerer Stand standardmäßig erlaubt; erscheint die Meldung trotzdem, wurde beim Zähler das Häkchen **Zähler kann rückwärts laufen** entfernt.

**Die automatische Auslesung meldet „überlastet".**
Das kommt von Google selbst, nicht von eurer Verbindung: Besonders neue, kostenlose Modelle sind zu Stoßzeiten oft ausgelastet. Das System versucht es deshalb automatisch noch einmal und weicht auf bis zu zwei andere Modelle aus. Klappt es trotzdem nicht, später erneut versuchen oder in den Einstellungen ein anderes Modell wählen (zum Beispiel ein Flash-Lite-Modell). Ob Google überhaupt erreicht wird, zeigt unter der KI-Einstellung der Abschnitt **Letzter Aufruf beim KI-Dienst**: Steht dort ein HTTP-Code, ist die Verbindung in Ordnung; „nicht erreicht" heißt, der Server kommt nicht zu Google durch (dann den Hoster fragen).

**Die automatische Auslesung meldet „Kontingent erschöpft".**
Im kostenlosen Gemini-Tarif begrenzt Google die Anfragen pro Minute und pro Tag. Kurz warten und erneut versuchen, beim Nachträglich-Erfassen lieber in kleineren Portionen arbeiten, oder den Stand von Hand eintragen.

**Ein QR-Code öffnet die Startseite statt des Formulars.**
Unter Mängel → Einstellungen die Adresse der Seite mit `[club_defects]` prüfen und die QR-Codes neu drucken. Ist das öffentliche Formular ausgeschaltet, zeigt die Seite absichtlich nichts an.

**Beim Übernehmen eines Word-Protokolls fehlt etwas.**
Übernommen werden Text, Überschriften, Listen, Fettdruck und Tabellen. Bilder, Kopf- und Fußzeilen, Fußnoten und Kommentare nicht – das Original ist aber als Anlage am Protokoll gespeichert. Erkennt das System keine Tagesordnungspunkte, waren die Überschriften in Word vermutlich als normaler, fetter Text formatiert; dann die Punkte unter „Tagesordnung und Beschlüsse" selbst eintragen.

**Eine Rundmail braucht lange, bis sie bei allen ist.**
Beim Einzelversand geht an jedes Mitglied eine eigene Mail. Schneller ist der **Sammelversand per BCC** (Versandart im Formular): bei rund 110 Mitgliedern drei Mails statt 110. Dafür entfällt die persönliche Anrede. Im Postfach des Absenders liegt nur eine Kopie, nicht eine je Paket (einstellbar unter „Posteingang → Einstellungen“: „Absender bekommt bei Sammelmails nur eine Kopie“).

**Der Posteingang findet keine Mails.**
Unter E-Mail an Mitglieder → Posteingang → Einstellungen „Verbindung testen" klicken. Typische Ursachen: falscher Ordner (meist „INBOX"), Mail älter als der eingestellte Zeitraum, oder der Absender steht nicht in der Liste der erlaubten Absender (diese Mails stehen unter „Nicht erlaubte Absender").

**Der Systemstatus meldet „Ablage von außen gesperrt: NEIN“.**
Fotos und Dokumente liegen in einem Ordner, den eine Sperrdatei (.htaccess) schützt. Manche Server – zum Beispiel Plesk, wenn nginx statische Dateien selbst ausliefert – beachten diese Datei nicht. Die Dateinamen sind zufällig und nicht zu erraten, trotzdem sollte der Ordner gesperrt werden: in Plesk unter **Apache & nginx-Einstellungen** bei „Zusätzliche nginx-Anweisungen“ `location ^~ /wp-content/uploads/tb-private/ { deny all; }` eintragen oder den Hoster bitten. Danach im Systemstatus erneut prüfen.

**Im Vorstandsbericht steht, dass Mitglieder kein Austrittsdatum haben.**
Die Namen sind verlinkt: anklicken, im Mitgliedsformular das Austrittsdatum (und am besten den Austrittsgrund) eintragen und speichern.

**Aus einer PDF wird kein Text übernommen.**
Das ist ohne Zusatzprogramm auf dem Server nicht zuverlässig möglich. Die PDF liegt als Original in der Dateiablage; den Text aus der PDF kopieren und einfügen oder, wenn vorhanden, die Word-Fassung hochladen.

**Ein freigegebenes Protokoll lässt sich nicht speichern.**
Für Änderungen nach der Freigabe ist der „Grund der Berichtigung" Pflicht. Der vorherige Stand bleibt als ältere Fassung erhalten.

**Die Platzauslastung wirkt zu niedrig oder zu hoch.**
Sie bezieht sich auf die Öffnungszeit unter Verwaltung → Einstellungen. Ist dort zum Beispiel 7 bis 22 Uhr eingetragen, gelten auch frühe Morgenstunden als verfügbar. Nur bestätigte Buchungen zählen.

**Der Vorstandsbericht kommt nicht per Mail.**
Der Versand ist standardmäßig aus und geht nur am Stichtag (zum Beispiel am 1. des Monats) für den abgelaufenen Zeitraum raus, jeweils einmal. Mit „Speichern und Test an meine Adresse" lässt er sich sofort prüfen; bleibt die Testmail aus, im Systemstatus den E-Mail-Versand ansehen.

**Eine Prüf-Erinnerung kommt nicht.**
Die Erinnerung ist standardmäßig aus (Inventar → Einstellungen). Sie kommt je Termin nur einmal; nach einem neuen Termin wieder. Mit „Nach dem Speichern die Prüf-Erinnerung sofort einmal ausführen" lässt sie sich testen.

**Die Fotos brauchen zu viel Speicherplatz.**
Unter **Zählerstände → Einstellungen & Fotos** die Fotogröße auf **Sparsam** stellen, speichern und danach **Vorhandene Fotos jetzt verkleinern** klicken.

**Ein Termin lässt sich nicht buchen.**
Der Slot ist belegt, gesperrt, liegt in der Vergangenheit oder zu weit in der Zukunft (Vorausbuchung in den Einstellungen).

**Die Seite zeigt „Kritischer Fehler" nach einem Update.**
Das Plugin per FTP durch die letzte funktionierende Version ersetzen und danach die Fehlermeldung an den Entwickler weitergeben. Auf dem Server liegt zusätzlich eine Fehlerdatei (`wp-content/debug.log`), falls die Fehlersuche eingeschaltet ist.

**Der Anmeldecode per E-Mail kommt nicht an.**
Spam-Ordner prüfen, „Code erneut senden" (frühestens nach einer Minute) oder einen Notfallcode verwenden. Im Systemstatus eine Testmail senden. Kommt niemand mehr hinein, hilft der Notfall-Eintrag in der wp-config.php (siehe „Anmeldung & Sicherheit").

**Wir wechseln das SMTP-Plugin (z. B. von WP Mail SMTP zu FluentSMTP).**
Erst das alte Plugin deaktivieren, dann das neue einrichten – nie beide gleichzeitig. Im neuen Plugin „Absender erzwingen" (Force From) nur für die Adresse, nicht für den Namen einschalten, damit Rundmails ihren Absendernamen behalten. Danach im Systemstatus eine Testmail senden, eine Rundmail-Testmail schicken und – falls genutzt – prüfen, ob die Kopie im Gesendet-Ordner ankommt. Ein Mail-Protokoll im Plugin enthält Namen und Inhalte: nur mit kurzer Aufbewahrung (z. B. 30 Tage) einschalten.

**Erinnerungen oder Mails kommen nicht an.**
Unter Verwaltung → Systemstatus ansehen: Dort stehen Cron und E-Mail-Versand. Mit der Testmail lässt sich der Versand sofort prüfen.

**Wo sehe ich, wer etwas geändert hat?**
Im Änderungsprotokoll (Verwaltung) oder im Änderungsverlauf des einzelnen Mitglieds.

**Vor einem Update:**
Bitte ein Backup der Datenbank (alle Tabellen `wp_tb_…`) und des Plugin-Ordners anlegen.

# Anhang

## A. E-Mail-Platzhalter

In den Mailtexten des Beitrittsformulars kannst du folgende Platzhalter verwenden. Sie werden beim Versand durch die echten Angaben ersetzt.

| Mail | Platzhalter |
|---|---|
| Freigabe-Mail | `{vorname}` `{nachname}` `{mitgliedschaft}` `{geburtsdatum}` `{strasse}` `{plz}` `{ort}` `{email}` `{iban}` `{bank}` `{freigabe_link}` `{vereinsname}` `{familienmitglieder}` |
| Willkommensmail | `{anrede}` `{vorname}` `{nachname}` `{mitgliedsnummer}` `{mitgliedschaft}` `{vereinsname}` |
| Geburtstagsgruß | `{vorname}` `{nachname}` `{alter}` `{verein}` |
| Zuwendungsbestätigung (Text zur Steuerbefreiung) | `{finanzamt}` `{steuer_nr}` `{bescheid_date}` `{bescheid_period}` `{zweck}` |

`{anrede}` passt sich an: bei einer Familienmitgliedschaft „Liebe Familie Mustermann", sonst „Hallo Anna".

## B. Begriffe

| Begriff | Bedeutung |
|---|---|
| **Shortcode** | Stichwort in eckigen Klammern, das eine Funktion in eine Webseite einbindet |
| **Slot** | Ein buchbarer Zeitabschnitt auf einem Platz, zum Beispiel 10:00 bis 11:00 |
| **Serie / Bündel** | Regelmäßiger Termin mit mehreren Plätzen, der gemeinsam bearbeitet wird |
| **Sperrzeit** | Zeitraum, in dem ein Platz nicht buchbar ist |
| **Helfer** | Person mit einzeln freigegebenen Rechten im Backend |
| **Anonymisieren** | Personenbezug entfernen, Zahlen und Statistik bleiben erhalten |
| **Aufwandsspende** | Spende durch Verzicht auf einen vereinbarten Aufwandsersatz oder eine Pauschale |
| **Zuwendungsbestätigung** | Steuerlich anerkannte Spendenbescheinigung des Vereins |
| **SEPA-Mandat** | Einzugsermächtigung des Mitglieds für Lastschriften |
| **Cron** | Automatische Hintergrundaufgabe der Webseite, zum Beispiel tägliche Erinnerungen |
| **Modul** | Optionaler Bereich des Club Managers, der unter Verwaltung → Module ein- und ausgeschaltet wird |
| **Zählerwechsel** | Austausch eines Zählers: Endstand des alten und Anfangsstand des neuen Zählers werden festgehalten |
| **Inventarnummer** | Eindeutige Kennung eines Gegenstands, zum Beispiel INV-0007 – am besten auch auf den Gegenstand kleben |
| **Zeitwert** | Heutiger Wert eines Gegenstands, Grundlage für die Versicherung |
| **Beschlussfähigkeit** | Ob genug Stimmberechtigte anwesend sind, damit Beschlüsse gültig sind – Regel steht in der Satzung |
| **Fassung** | Stand eines freigegebenen Protokolls oder Vereinsdokuments; jede Änderung erzeugt eine neue Fassung, die alte bleibt erhalten |
| **Gültig ab** | Tag, ab dem eine Fassung von Satzung oder Ordnung gilt; bis dahin gilt die vorherige |
| **QR-Code** | Quadratischer Code, den das Handy mit der Kamera liest und der direkt das Meldeformular öffnet |
| **Schnittstelle (API)** | Möglichkeit, dass ein Gerät wie Home Assistant Werte selbst an den Club Manager sendet |

## C. Neu in den letzten Versionen

Eine ausführliche technische Liste steht in der Datei `DOKUMENTATION.md` im Plugin.

- **Mängel im Helfer-Bereich**: bearbeiten und erfassen für Helfer, „Mangel melden" für Mitglieder; Formulare des Mitgliederbereichs funktionieren jetzt auch für Mitgliederkonten (vorher still umgeleitet)
- **Helfer-Bereich** für das Handy: eigene Seite mit wählbarem Namen, Anmeldung, große Kacheln, Ansicht „Einfach & groß" je Person; erste Aufgabe: Zählerstände mit Foto und KI-Vorschlag
- **Anmeldung & Sicherheit**: Captcha und Fehlversuch-Bremse bei der Anmeldung, einstellbare Dauer für „Angemeldet bleiben", **Zwei-Faktor-Anmeldung** per App oder E-Mail-Code mit Notfallcodes – freiwillig oder als Pflicht für Administratoren/Helfer
- **Alles modular**: Jeder Bereich – auch Platzbuchung, Mitglieder, Beiträge, Berichte und Spenden – ist unter Verwaltung → Module abschaltbar, mit Abhängigkeiten und einmaliger Auswahl bei Neuinstallationen
- **Posteingang**: Mails aus dem Vereinspostfach abholen und per Klick als Rundmail weiterleiten (optional); **schnellerer Versand** und **Sammelversand per BCC**
- **Vereinsdokumente** (Satzung, Ordnungen) mit Fassungen, „gültig ab", Beschluss-Verweis, Vergleich, Mitgliederbereich, öffentlichem Link und Link im Beitrittsformular (Modul); Protokolle mit Anlagen, PDF als Original, Leitung/Protokollführung aus den Mitgliedern
- **Zentrales Vereinslogo und Vereinsname** für alle Ausdrucke; Protokolle im **Layout der Vereinsprotokolle**, Übernahme bisheriger Word-Protokolle mit Kopfdaten, Unterschrift und Anwesenheitsliste, Anwesende aus der Mitgliederliste wählen
- **Protokolle** für Mitgliederversammlung und Vorstand: schreiben oder aus Word/Text übernehmen, Beschlüsse mit Abstimmung, Freigabe mit Fassungen, Beschlusssammlung, Druck/PDF, optional im Mitgliederbereich (Modul)
- **Vorstandsbericht** (druckbar und optional regelmäßig per E-Mail, Bereiche einzeln wählbar) und **Platzauslastung** (Heatmap, je Platz, wer spielt, Spitzen- und Leerzeiten)
- **Mängelmeldung** (Backend, Mitgliederbereich, QR-Code am Platz mit Captcha) und **Inventarliste** mit Wert, Prüfterminen, Erinnerung und Ausleihe (optional, Module)
- **Zählerstände:** kostenlose **Auslesung per Google Gemini** als Alternative zu Claude, **rückwärts laufende Zähler** mit negativem Verbrauch im Diagramm, wählbare **Fotogröße** und nachträgliches Verkleinern vorhandener Fotos
- **Zählerstände** mit Foto-Beleg, **Stand vom Foto vorschlagen lassen (KI, optional)**, Datum aus dem Foto, nachträglicher Erfassung alter Fotos, Auswertung, Foto-Download und Schnittstelle für Home Assistant (optional, Modul)
- **Systemstatus** und **Module**-Seite
- **Mitgliederbereich** mit Selbstauskunft und Arbeitsstunden-Meldung (optional)
- **Buchungs-Erinnerung** und **Warteliste** (optional)
- **Geburtstagsgruß** an Mitglieder (optional)
- **Spenden:** Geld-, Sach- und Aufwandsspenden mit Zuwendungsbestätigung im Layout der Vereinsbescheinigung, Muster-Vorschau, Logo im Briefkopf
- **Ehrenamtspauschale** mit Vereinbarung, Verzichtserklärung und Prüfungen
- **Datenschutz:** Datenauskunft, Anonymisierung, optionale automatische Bereinigung
- **Austritt zum Jahresende** mit einstellbarer Kündigungsfrist
- **Übersicht** als Startseite und **Änderungsprotokoll**
- **Sperrzeiten und Serien-Ausnahmen mit Zeiträumen**, Mehrfachauswahl der Plätze
- **Gegliedertes Menü** in vier Gruppen

# KI-Hilfen im Kassenbuch (optional)

Für den Kassierer gibt es vier KI-Funktionen. Alle sind **standardmäßig aus**, lassen sich **einzeln** einschalten (Verwaltung → Module → Funktionen) und machen **nur Vorschläge**: Es wird nie etwas ohne deine Bestätigung gebucht. Voraussetzung ist ein KI-Zugang unter *Zählerstände → Einstellungen* (Haken „Automatische Auslesung einschalten“).

- **Belege auslesen:** Im Kassenbuch erscheint der Reiter **🤖 Belege**. Foto oder PDF hochladen: Datum, Betrag, Aussteller, Steuersatz und Kategorie werden vorgeschlagen. Du prüfst alles und legst die Buchung an, oder du hängst den Beleg an eine vorhandene Buchung aus dem Kontoauszug. Ist die Zahlung schon im Kontoauszug, bitte dort anhängen statt eine zweite Buchung anzulegen. Nicht übernommene Belege werden nach einem Tag gelöscht.
- **Beleg und Abbuchung verknüpfen:** Zum ausgelesenen Beleg wird die passende Abbuchung vorgeschlagen (Betrag, Datum, Aussteller), mit kurzer Begründung. Ein Klick hängt den Beleg an.
- **Unklare Zahlungseingänge:** Bei Zahlungen, die die festen Regeln nicht zuordnen können, erscheint ein Hinweis mit Begründung. Es wird nichts gebucht.
- **Kategorie-Vorschläge:** Für nicht zugeordnete Buchungen schlägt die KI eine Kategorie vor, gelernt aus deinen bisherigen Buchungen. Sie erscheint als „🤖 KI-Vorschlag“; mit „Bestätigen“ übernimmst du sie. Auf der Buchungsseite holt „KI-Vorschlag holen“ einen Vorschlag von Hand.

**Datenschutz:** Belege und Kontobewegungen enthalten Namen und manchmal Bankdaten. Bei einem Cloud-Anbieter werden sie dorthin übertragen; das gehört in die Datenschutzerklärung. Der **kostenlose Gemini-Tarif** erlaubt Google, die Daten zur Verbesserung seiner Dienste zu nutzen, auch mit menschlicher Prüfung – dafür keine Belege mit privaten Daten Dritter verwenden. Besser: ein bezahlter Zugang oder ein **eigener Server**. Dafür gibt es unter *Zählerstände → Einstellungen* den Anbieter „Eigener Server (OpenAI-kompatibel, z. B. Ollama)“ mit Adresse und Modell (mit Bilderkennung, z. B. qwen2.5vl); die Auswertung läuft ohne Grafikkarte langsam, nichts verlässt den Verein. Im Kassenbuch kannst du unter *Einstellungen → KI-Hilfen* einen anderen Anbieter wählen als für die Zählerfotos.

# Mails als Blogbeitrag veröffentlichen (optional)

Aus einer Mail im Posteingang kann ein Beitrag für die Vereinswebsite werden. Die Funktion ist standardmäßig **aus**; sie wird unter *Module* mit „Posteingang: Mail als Blogbeitrag“ eingeschaltet (die KI-Überarbeitung separat mit „Blogbeitrag: Text per KI überarbeiten“).

**So geht's**

1. Im Posteingang bei der Mail auf **📝 Blog** bzw. **Als Blogbeitrag** klicken.
2. Titel, Text, Kurztext und Kategorie prüfen und anpassen. Bilder aus der Mail sind schon im Text; Bild-Anhänge lassen sich per Häkchen anfügen. Das erste Bild wird das Beitragsbild.
3. Optional **🤖 Mit KI überarbeiten**: Die KI macht daraus einen lesbaren Beitrag mit Titel und Kurztext. Das ist nur ein Vorschlag – Termine, Orte und Zeiten bitte prüfen.
4. **Als Entwurf speichern** (zum Weiterbearbeiten im WordPress-Editor) oder **Veröffentlichen** (mit Rückfrage).

Es wird nie automatisch veröffentlicht. Für die KI-Überarbeitung wird der Mailtext ohne Bilder an den gewählten KI-Anbieter gesendet; für Vertrauliches einen eigenen Server wählen. Anbieter, Tonfall und Standard-Kategorie stehen unten bei den Posteingang-Einstellungen.

# Erscheinungsbild von Formularen und Kalender

Damit Beitrittsformular, Buchung, Mängel- und Stundenmeldung zum Design deiner Website passen, gibt es unter **Club Manager → Einstellungen → Technik → Erscheinungsbild** vier Einstellungen:

- **Formular-Stil:** *Plugin-Stil* (Standard) gestaltet Felder und Auswahllisten selbst. *Stil des Themes übernehmen* lässt Eingabefelder und Beschriftungen so aussehen wie die Formulare deiner Website.
- **Akzentfarbe:** Farbe der Buttons, Markierungen und Rahmen beim Anklicken. „Standard verwenden“ setzt das Plugin-Grün zurück.
- **Rahmenfarbe** der Felder und Kästen.
- **Rundung der Ecken** (0–30 Pixel) für Buttons und Felder; leer = Standard.

Wenn dir etwas weiterhin nicht passt, kannst du im Theme (Customizer → Zusätzliches CSS) eigene Regeln ergänzen.

# Sprache: Formulare, Kalender und E-Mails auf Englisch

Das Plugin wird auf Deutsch ausgeliefert. Für Beitrittsformular, Buchungskalender, öffentlichen Kalender, Mängel- und Stundenmeldung, Mitgliederportal, Veranstaltungs- und Dienstplan-Seiten sowie die E-Mails an Gäste und Mitglieder liegt zusätzlich eine **englische Übersetzung** bei (Ordner `languages`). Die Verwaltungsoberfläche und dieses Handbuch bleiben deutsch.

**So schaltest du um:** Unter **Club Manager → Einstellungen → Technik → Sprache** wählst du *Automatisch*, *Deutsch* oder *English*.

- **Automatisch** (Standard): Die Texte folgen der Sprache der Website (WordPress → Einstellungen → Allgemein → Website-Sprache). Mit einem Mehrsprachigkeits-Plugin wie Polylang, WPML oder TranslatePress richtet sich die Sprache nach dem jeweiligen Besucher.
- **Deutsch / English**: erzwingt die Sprache unabhängig von der Website.

**Eigene Übersetzung oder Korrekturen:** Die Vorlage `languages/club-manager.pot` lässt sich mit Poedit oder dem Plugin *Loco Translate* in weitere Sprachen übersetzen. Den Text des Vereinsnamens, Seitentitel und deine eigenen Mail-Vorlagen (z. B. Geburtstagsgruß, Erinnerungen) pflegst du weiterhin in der gewünschten Sprache selbst.

# Updates über GitHub (optional)

Unter **Einstellungen → Technik → Updates über GitHub** kannst du die Update-Prüfung einschalten (standardmäßig aus). Dann zeigt WordPress unter „Plugins“ an, wenn eine neue Version bereitsteht, und du kannst sie wie jedes andere Plugin-Update einspielen. Es werden keine Vereinsdaten übertragen. Das Repository ist voreingestellt; nur wer einen eigenen Fork nutzt, trägt dort `besitzer/repository` ein. Lege vor jedem Update ein Backup an. Ein neues Release erscheint spätestens nach 12 Stunden, sofort nach „Dashboard → Aktualisierungen → Erneut prüfen“.

Ist die Update-Prüfung an, erscheint in der Plugin-Liste neben dem Club Manager der WordPress-Schalter **„Automatische Updates aktivieren“**. Er ist standardmäßig aus. Wir empfehlen, ihn nicht zu aktivieren, sondern Updates nach einem Backup von Hand einzuspielen, weil ein Update die Datenbank anpasst.

# Aufgaben (optional)

Unter **Verwaltung → Module** schaltest du **Aufgaben (To-do-Liste)** ein. Im Menü Mitglieder erscheint dann „Aufgaben“. Lege Aufgaben mit **Titel** an. Fälligkeit, Zuständige/r (Freitext) und Notiz sind freiwillig. Überfällige Aufgaben sind rot markiert. Mit „Erledigt“ hakst du eine Aufgabe ab; sie wandert nach „Zuletzt erledigt“ und lässt sich wieder öffnen.

Schaltest du zusätzlich **Helfer-Bereich: Aufgaben** ein, sehen angemeldete Helfer die offenen Aufgaben am Handy und haken sie selbst ab. Wer sie erledigt hat, wird mit Zeitpunkt vermerkt.

# Auszahlungen (SEPA-Überweisung, optional)

Mit dem Modul **Auszahlungen (SEPA-Überweisung)** erzeugst du aus erfassten Posten eine Überweisungsdatei für dein Online-Banking, zum Beispiel für Erstattungen, Auslagenersatz oder Aufwandsentschädigungen.

1. Trage unter Einstellungen die **IBAN und den Namen des Vereins** in den SEPA-Angaben ein (wie für Lastschriften).
2. Unter **Auszahlungen** legst du Posten an: entweder ein Mitglied wählen (die IBAN kommt aus der Mitgliederkartei) oder einen anderen Empfänger mit Name und IBAN eintragen. Fremde IBANs werden verschlüsselt gespeichert.
3. Wähle die Posten aus, gib das Ausführungsdatum an und klicke auf **SEPA-Überweisungsdatei erzeugen**. Die Posten gelten danach als exportiert.
4. Lade die Datei im Online-Banking hoch und gib sie dort mit TAN frei. **Die Freigabe bleibt immer bei der Bank.** Prüfe vorher Summe und Empfänger.

Falls ein Export nicht übernommen wurde, kannst du einen Posten wieder öffnen und neu exportieren. Das Dateiformat richtet sich nach der Einstellung für Lastschriften. Die Posten gelten nicht als Buchung im Kassenbuch; die Zahlung erscheint später im Kontoauszug-Import.

# Gesperrte Jahre für Beiträge und Stunden (optional)

Unter Einstellungen → Mitglieder → **Festgeschriebene Jahre** kannst du Beiträge und Arbeitsstunden abgeschlossener Jahre sperren (standardmäßig aus). Ist die Sperre an, lassen sich in einem festgeschriebenen Jahr keine Beiträge mehr erzeugen, als bezahlt markieren oder erlassen und keine Stunden mehr buchen. Das gilt auch für Selbstmeldungen und Dienstplan-Stunden. Berichte und Exporte bleiben möglich.
