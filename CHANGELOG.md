# Änderungsprotokoll

Format: pro Version ein Abschnitt `## <Version> – <Datum>` mit Unterabschnitten `### Neu`, `### Verbessert`, `### Behoben`, `### Hinweis`. Einträge sind Aufzählungspunkte; `**fett**` und `` `Code` `` sind erlaubt. Die neueste Version steht oben. Der Inhalt wird Mitarbeitenden beim ersten Anmelden nach einem Update angezeigt.

## 3.7.0 – 2026-12-24

### Neu
- **Modus «Maximum» verschlüsselt jetzt alles Inhaltliche:** Namen, Firma, Adresse und E-Mail der Kunden, Titel, Einleitungs- und Schlusstexte, Positionen (Titel und Beschreibung) von Offerten, Aufträgen und Rechnungen, Lieferdaten, Zahlungsreferenzen und -notizen, Verlaufsnotizen und Portal-Nachrichten. Bestehende Daten werden beim Wechsel wie bisher automatisch und verlustfrei umgewandelt (mit Backup vorab), in beide Richtungen.
- **Suche und Sortierung sind im Modus «Maximum» abgeschaltet:** Die Suchfelder in Offerten, Aufträgen, Rechnungen und Kunden sind ausgegraut, ebenso die Inhaltssuche in der Befehlspalette (Strg K, Befehle bleiben nutzbar). Listen und Auswahlen erscheinen in Erfassungsreihenfolge.

### Verbessert
- Anmeldung im Kundenportal, Duplikatprüfung der Kunden-E-Mail, Anfragen-Zuordnung und Versandsperre (Datenschutz) funktionieren auch mit verschlüsselter E-Mail-Adresse (Abgleich nach Entschlüsselung, Gross-/Kleinschreibung egal).
- Der Setup-Assistent legt Spalten für den Modus «Maximum» von Anfang an passend an.

### Hinweis
- Schema 17: Die Indizes auf Kunden-E-Mail und Kundenname entfallen, die Eindeutigkeit der E-Mail prüft die Anwendung. Unverschlüsselt bleiben nur technische Felder, die Berechnungen und Abläufe brauchen (Nummern, Beträge, Daten, Status), sowie Anfragen, E-Mail- und Aktivitätsprotokoll.
- Der Wechsel in einen anderen Modus startet nur auf ausdrückliche Bestätigung unter Einstellungen → Sicherheit; vorher wird ein Datenbank-Backup erstellt. Bestehende Installationen bleiben im bisherigen Modus, bis jemand wechselt.

## 3.6.1 – 2026-12-24

### Neu
- **Leere Listen mit nächstem Schritt:** Ein gemeinsamer Baustein für leere Zustände (Symbol, Titel, Erklärung). Bei Suche oder Filter ohne Treffer bietet er «Filter zurücksetzen» an, sonst die passende Aktion (z. B. «Neue Offerte»). Eingesetzt in Offerten, Aufträgen, Rechnungen, Kunden und Protokoll.

### Verbessert
- Warnung bei ungespeicherten Änderungen jetzt auch in Dokumentvorlagen, Profil, Branding, KI-Einstellungen und SSO.

### Hinweis
- Keine Datenbankänderung.

## 3.6.0 – 2026-12-24

### Neu
- **Ladebalken beim Seitenwechsel** (unbestimmt, erst nach 140 ms sichtbar) für Links und Formulare.
- **Offline-Hinweis** mit echter Verbindungsprüfung («Erneut prüfen») und Meldung bei wiederhergestellter Verbindung.
- **Warnung bei ungespeicherten Änderungen** in Kundenformular und Einstellungen (orange Punkt am Speichern-Knopf, Browser-Warnung beim Verlassen).
- **Passwortfelder:** Anzeigen-Schalter überall, Stärkeanzeige bei neuen Passwörtern.
- **Textfelder:** Zeichenzähler bei Längenbegrenzung, Höhe wächst mit dem Inhalt.
- **Nach oben** mit Lesefortschritt-Ring.
- **Relative Zeitangaben** («vor 5 Minuten») im Verlauf, absolute Zeit als Tooltip.
- **Toasts:** Restzeit-Anzeige, Pause bei Hover und Fokus, Warnungen, Aktionsknopf, höchstens vier gleichzeitig.
- **Fehlerseiten:** je Status ein Hinweis zur Behebung, Knopf «Erneut versuchen», Fehlernummer per Klick kopieren.

### Verbessert
- Formularfehler: Das erste fehlerhafte Feld wird sichtbar gemacht und fokussiert; `aria-invalid` und Fehlertext-Verknüpfung für Screenreader.
- Dialoge halten den Tastaturfokus (Fokusfalle).
- Befehlspalette zeigt bei langsamer Suche einen Platzhalter statt einer leeren Liste.
- Deaktivierte Knöpfe im Reiter Sicherheit nennen den Grund.
- Zentrale Bewegungswerte als Variablen; `docs/UX.md` beschreibt die Bausteine.

### Hinweis
- Keine Datenbankänderung. Alle Anzeigen beruhen auf tatsächlich ermittelten Zuständen, es gibt keine erfundenen Fortschrittswerte.

## 3.5.0 – 2026-12-21

### Neu
- **Modus «Minimal» statt «Aus»:** Notizen, IBAN, Anhänge und Personendaten liegen im Klartext, aber die hochsensiblen Geheimnisse bleiben in jedem Modus geschützt. Der Moduswechsel wandelt Daten wie bisher in beide Richtungen um.
- **Immer geschützt (alle Modi):** Passwörter und Wiederherstellungscodes als Hash, API-Token sowie Anmelde- und Einmalcodes als SHA-256-Hash (nicht umkehrbar), SMTP-Passwort, Mollie-, Stripe-, KI- und SSO-Schlüssel, 2FA-Geheimnisse und Webhook-Secrets mit AES-256-GCM. Neu verschlüsselt: das **Monitoring-Token**; ein bestehendes Klartext-Token wird beim ersten Laden automatisch und nach Kontrolle umgewandelt.
- Die Seite Einstellungen → Sicherheit listet diese immer geschützten Daten auf.

### Hinweis
- Eine frühere Auswahl «Aus» gilt automatisch als «Minimal». Keine Datenbankänderung.
- API-Token bleiben bewusst Hashes: Sie müssen nie im Klartext gelesen werden, ein Hash ist daher sicherer als eine umkehrbare Verschlüsselung.

## 3.4.0 – 2026-12-21

### Neu
- **Drei Sicherheitsmodi** unter *Einstellungen → Sicherheit*:
  - **Aus:** keine Verschlüsselung; bereits verschlüsselte Daten werden vollständig entschlüsselt.
  - **Standard:** wie 3.3.0, also Notizen, IBAN, Anhänge und Unterschriften verschlüsselt.
  - **Maximum:** zusätzlich Telefon, Mobil, Website, UID und Adresszusatz der Kunden, Kundendaten und Lieferadressen in Offerten und Rechnungen, Unterzeichnerangaben, Lieferdaten und Zugangsinfos der Aufträge, Zahlungsnotizen und alle Portal-Nachrichten. Nur Felder, die für Anmeldung, Suche und Sortierung nötig sind (E-Mail, Name, Nummern, Titel, Beträge), bleiben lesbar.
- Der Wechsel zwischen den Modi wandelt bestehende Daten in beide Richtungen um: vorher Datenbank-Backup, Prüfung jedes Werts vor dem Überschreiben, wiederholbar, Fortsetzung per Cron.

### Verbessert
- Die frühere Seite «Verschlüsselung» ist in den Reiter «Sicherheit» der Einstellungen umgezogen (inkl. Fortschritt je Bereich).

### Hinweis
- **Datenbankänderung (Schema 16):** Einige Textspalten (z. B. Telefon, Lieferadresse, Unterzeichner) werden automatisch von VARCHAR auf TEXT erweitert, damit sie Chiffretext fassen. Daten bleiben unverändert.
- Bestehende Installationen bleiben im Modus «Standard», ausser die Verschlüsselung war ausgeschaltet. Der Wechsel in «Maximum» oder «Aus» geschieht nur auf Ihren Klick.
- Ohne den App-Schlüssel (`app/config.php`) sind verschlüsselte Daten nicht wiederherstellbar.

## 3.3.0 – 2026-12-21

### Neu
- **Datenverschlüsselung im Ruhezustand:** Kundennotizen, interne Auftragsnotizen, Kundenbemerkungen zu Offerten, die IBAN, Anhänge (auch vom Kunden hochgeladene) und Unterschriften werden mit AES-256-GCM und dem App-Schlüssel verschlüsselt gespeichert. Das Lesen und Schreiben geschieht automatisch, Suche, PDF, Export und Portal funktionieren unverändert.
- **Neue Seite «Verschlüsselung»** (System): zeigt pro Bereich, wie viele Daten bereits verschlüsselt sind, und wandelt bestehende Daten auf Knopfdruck um. Davor wird ein Datenbank-Backup erstellt; jeder Wert wird nach dem Verschlüsseln zur Kontrolle entschlüsselt und mit dem Original verglichen, erst dann wird überschrieben. Der Vorgang ist wiederholbar, bei Zeitlimit setzt der Cron ihn fort.
- Fingerabdruck des App-Schlüssels: Bei abweichendem Schlüssel wird nichts verändert, und die Seite warnt.

### Verbessert
- Altdaten bleiben immer lesbar: Unverschlüsselte Werte und Dateien werden unverändert geliefert, bis sie umgewandelt sind. Es geht beim Update nichts verloren.
- Der Schalter «Neue Daten verschlüsselt speichern» lässt sich abschalten; bereits verschlüsselte Daten bleiben lesbar.

### Hinweis
- Keine Datenbankänderung. Die Umwandlung startet nicht automatisch, sondern auf der Seite «Verschlüsselung».
- **Wichtig:** Ohne den App-Schlüssel (`app/config.php`) sind verschlüsselte Daten nicht wiederherstellbar. Sichern Sie die Datei getrennt vom Backup. Backups enthalten die Daten verschlüsselt.

## 3.2.1 – 2026-12-17

### Verbessert
- **Update-Seite neu gestaltet:** Statuskarte mit installierter und neuester Version, Kanal und letzter Prüfung, dazu «Neu in Version x» mit den Release-Notizen der verfügbaren Version (Vorabversionen sind gekennzeichnet), das Änderungsprotokoll der installierten Version direkt auf der Seite, eine Systemprüfung (PHP, Erweiterung «zip», Update-Quelle) und die Einstellungen für Kanal und Automatik.
- Das Änderungsprotokoll stellt *kursive* Hervorhebungen jetzt korrekt dar. Die Seitenleiste zeigt bei einer installierten Beta die volle Version, z. B. 3.3.0-beta.1.

### Hinweis
- Keine Datenbankänderung.

## 3.2.0 – 2026-12-14

### Neu
- **Update-Kanal wählbar:** Auf der Update-Seite lässt sich der Kanal einstellen. *Stable* installiert nur reguläre Releases, *Beta* zusätzlich Pre-Releases (Vorabversionen). Eine installierte Beta wird durch ihre Stable-Version abgelöst; ein Wechsel auf Stable stuft nicht zurück. Die automatische Aktualisierung (Cronjob) folgt dem gewählten Kanal.

### Hinweis
- Keine Datenbankänderung. Standard ist *Stable*; bestehende Installationen ändern ihr Verhalten nicht.

## 3.1.2 – 2026-12-14

### Neu
- **Release-Pipeline:** Neue Branch-Struktur `canary` (Entwicklung), `beta` (Beta-Stände) und `main` (Stable) mit drei manuell gestarteten GitHub-Workflows: *Beta-Release* (`canary` → `beta`, Pre-Release `vx.y.z-beta.N`), *Stable-Release* (`beta` → `main`, `vx.y.z`) und *Beta-Bypass* (`canary` → `main`, nur mit Bestätigung). Übernahme per Fast-Forward, Tests vor jeder Veröffentlichung, Release-Notizen mit Quell- und Zielbranch, Commit und Tag. Beschreibung in `docs/RELEASES.md`.

### Hinweis
- Der bisherige Workflow `release.yml` (Start durch Tag) entfällt. Keine Datenbankänderung, keine Änderung an der Anwendung.

## 3.1.1 – 2026-12-10

### Verbessert
- Der Hinweis «Powered by VylarisOffers» unten in der Seitenleiste der Administration wurde entfernt.

### Hinweis
- Keine Datenbankänderung.

## 3.1.0 – 2026-12-10

### Neu
- **Nachfassen:** Neue Seite *Verkauf → Nachfassen* listet Offerten ohne Antwort nach einer einstellbaren Frist (Standard 5 Tage). Pro Offerte: Mailvorlage prüfen und senden oder zurückstellen. Zähler in der Navigation, Glocke und «Heute zu tun». Frist und Text unter Einstellungen → Offerten.
- **Statuswechsel direkt in der Liste:** Der Status in Aufträgen und Rechnungen ist ein Menü (z. B. «Als bezahlt markieren»).
- **Rückgängig statt Bestätigungsdialog:** Löschen führt nach 6 Sekunden aus; bis dahin genügt ein Klick auf «Rückgängig».
- **Inline-Bearbeitung:** E-Mail, Telefon, Mobil und Website lassen sich in der Kundenansicht per Stift direkt ändern.
- **Duplikate bei Kunden:** Hinweis beim Erfassen ähnlicher Kunden, Seite *Duplikate* und Zusammenführen (Offerten, Aufträge, Rechnungen, Abos und Anfragen werden übernommen).
- **Speicherstatus und Konfliktwarnung:** Chip «Entwurf gesichert»; Warnung, wenn jemand anderes Kunden oder Dokumentvorlagen inzwischen geändert hat (auch beim Speichern).
- **Lesezeichen «An VylarisOffers senden»:** Auf einer Produktseite (z. B. Alltron, im eigenen Browser angemeldet) senden, danach im Offerten-Editor über «Aus Zwischenablage» als Position übernehmen. Es werden keine Zugangsdaten übergeben oder gespeichert.
- **Navigation anpassen:** Favoriten (Stern) und ausblendbare Gruppen, pro Browser gespeichert.
- **Dokumentvorlagen:** Neuer Bereich «Inhalte & Beschriftung» – eigene Dokumentbezeichnung, Positionsnummern, Bilder, Beschreibungen, Kundennummer und UID-Zeile ein-/ausblendbar, Grussformel nach dem Schlusstext.

### Hinweis
- Keine Datenbankänderung. Bestehende Vorlagen behalten ihr Aussehen (neue Optionen sind standardmässig an).
- Favoriten und ausgeblendete Gruppen liegen im Browser (localStorage), nicht auf dem Server.
- Das Lesezeichen liefert nur Vorschläge für eine Position; bestehende Daten werden dadurch nicht verändert.

## 3.0.0 – 2026-12-10

### Neu
- **Neue Oberfläche der Verwaltung:** Die Benutzeroberfläche wurde grundlegend überarbeitet – ruhiger, schärfer und schneller zu bedienen. Dünne Linien statt schwerer Schatten, einheitliche Höhen (Buttons und Felder 40 px, auf dem Handy mindestens 44 px) und klarere Abstände.
- **Obere Leiste:** Brotkrumen (wo bin ich?), Suche (Strg+K), Menü «Neu» (Offerte, Kunde, jeweils auch mit Assistent), Hinweise-Glocke (neue Aufträge, überfällige Rechnungen, Anfragen, Nachrichten) und Benutzermenü. Die Seitenleiste ist jetzt reine Navigation.
- **Dunkelmodus:** Hell, Dunkel oder Auto (folgt dem System), per Schalter in der Leiste oder im Benutzermenü. Gilt für Verwaltung und Anmeldung; Kundenportal, öffentliche Offerten, PDF und E-Mail bleiben hell.
- **Dichte:** «Komfortabel» oder «Kompakt» (mehr Zeilen pro Bildschirm) im Benutzermenü.
- **Handy:** Feste Tab-Leiste unten (Start, Offerten, Aufträge, Rechnungen, Mehr) mit Zählern; Kennzahlen auf dem Dashboard in zwei Spalten.
- **Dashboard:** Kompaktere Kennzahlen-Karten, «Heute zu tun» ist über die Glocke direkt erreichbar.

### Verbessert
- Keine Klick- oder Hover-Verschiebungen mehr bei Buttons und Karten (nur Farbwechsel); Einblend-Animationen kürzer und dezenter.
- Beträge in Tabellen brechen nicht mehr um; Fokus-Rahmen und Tastaturbedienung sind deutlicher.
- Das Design-System ist vollständig über Variablen gesteuert (`bg-surface` statt `bg-white`), siehe `style.md` 3.4 und 13.13.

### Geändert
- **Update-Quelle:** Der GitHub-Benutzername wechselte von «VylarisGroup» zu «lfausch»; Updates werden jetzt aus `lfausch/vylaris-offers` geladen.

### Hinweis
- Keine Schema-Änderung. Die Seitenleiste enthält nicht mehr «Neue Offerte» und das Suchfeld; beides ist oben in der Leiste.

## 2.3.0 – 2026-11-29

### Neu
- **Suche und Befehle (Strg+K):** Eine globale Suche über Kunden, Offerten, Aufträge und Rechnungen, dazu Schnellbefehle (neue Offerte, Berichte, Einstellungen …). Öffnen mit «Strg K» (Mac: «⌘ K»), mit «/» oder über das Suchfeld in der Seitenleiste. Ohne Eingabe zeigt sie die zuletzt besuchten Seiten.
- **Tastaturkürzel:** «N» neue Offerte, «G» dann «D/O/A/R/K» für Dashboard, Offerten, Aufträge, Rechnungen, Kunden, «Strg S» speichert das Formular, «?» zeigt die Übersicht.
- **Entwürfe:** Offerten- und Kundenformulare werden lokal im Browser zwischengespeichert. Nach einem versehentlichen Schliessen bietet das Formular «Wiederherstellen» an. Der Browser warnt ausserdem vor dem Verlassen mit ungespeicherten Änderungen.
- **Heute zu tun:** Das Dashboard zeigt, was Aufmerksamkeit braucht: überfällige Rechnungen, bald ablaufende Offerten, geöffnete Offerten ohne Antwort, neue Aufträge, ungelesene Nachrichten, neue Anfragen und Rechnungsentwürfe, jeweils mit Direktlink.
- **CSV-Export der Listen:** Offerten, Aufträge, Rechnungen und Kunden lassen sich mit den aktuellen Filtern und der Suche als CSV (Excel) herunterladen. Der Kunden-Export ist Administratoren vorbehalten; jeder Export steht im Aktivitätsprotokoll.

### Hinweis
- Keine Schema-Änderung. Entwürfe liegen nur im Browser des jeweiligen Benutzers und werden nach 14 Tagen verworfen.

## 2.2.3 – 2026-11-06

### Verbessert
- **«Position aus Link»:** Antwortet eine Seite gar nicht auf automatische Abrufe (Zeitüberschreitung, abgebrochene Verbindung, z. B. Alltron), erscheint die Meldung «blockiert automatische Abrufe oder antwortet nicht» und das Feld zum Einfügen des Seitentexts.

## 2.2.2 – 2026-11-06

### Behoben
- **«Position aus Link»:** Bricht ein Shop die HTTP/2-Verbindung ab (Fehler «HTTP/2 stream 1 was not closed cleanly», z. B. Alltron), wird der Abruf automatisch einmal mit HTTP/1.1 wiederholt.

## 2.2.1 – 2026-11-06

### Verbessert
- **Gesperrte Shops:** Blockiert eine Seite automatische Abrufe (HTTP 403/429, z. B. Galaxus), erscheint eine klare Meldung und im Fenster «Aus Link» ein Feld, in das der kopierte Seitentext eingefügt werden kann. Die KI erstellt daraus die Position; das Bild laden Sie selbst hoch.

### Hinweis
- Der Bot-Schutz solcher Seiten wird bewusst nicht umgangen: Abrufe erfolgen mit ehrlicher Kennung.

## 2.2.0 – 2026-11-06

### Neu
- **KI-Assistent:** Unter «Verwaltung → KI-Assistent» (nur Administratoren) lässt sich ein beliebiges OpenAI-kompatibles Gateway anbinden: Adresse, Modellname, API-Schlüssel (verschlüsselt), Zeitlimit, JSON-Modus, zusätzliche Vorgaben und Verbindungstest.
- **Position aus Link:** Im Offerten-Editor erstellt «Aus Link» (oder ein ins Titelfeld eingefügter Link) eine Position. Die KI liest die Webseite und übernimmt Titel, Beschreibung, Einheit, Preis und das Hauptbild.

### Hinweis
- Es werden nur öffentliche Webseiten geladen (interne Adressen sind gesperrt). Der Seitentext wird an das konfigurierte Gateway gesendet. Preise bitte prüfen: sie werden nicht umgerechnet.
- Keine Schema-Änderung; die Einstellungen liegen in der Tabelle `settings`.

## 2.1.0 – 2026-10-30

### Neu
- **Bild pro Position:** Im Offerten-Editor lässt sich bei jeder Position ein Bild hochladen (Klick auf das Bildfeld neben dem Titel, «×» entfernt es). Das Bild wird automatisch verkleinert und als JPEG ohne Metadaten gespeichert.
- Das Bild erscheint als Vorschau in der Offerte (Desktop und Mobil, Klick vergrössert), im Auftrag, in der Rechnung und im PDF. Es wird beim Duplizieren, in Rechnungen, in Positionsvorlagen («Als Vorlage speichern») und im Kundendaten-Export übernommen; die API liefert `image_url`.

### Hinweis
- Schema-Version 15 (Spalte `image` bei Positionen und Vorlagen). Nicht mehr verwendete Bilder werden vom Cron nach 2 Tagen gelöscht.

## 2.0.0 – 2026-10-29

### Hinweis
- Neue Hauptversion: Sie bündelt die Neuerungen aus 1.7 und 1.8 (Dokumentvorlagen, PWA, erweitertes Kundenportal, Wegfall der Lizenzprüfung). Es gibt keine inhaltlichen Änderungen gegenüber 1.8.0; das Update erfolgt wie gewohnt, ohne weitere Schritte.

## 1.8.0 – 2026-10-29

### Verbessert
- **Ohne Lizenz nutzbar:** Das Lizenzsystem wurde vollständig entfernt. Alle Funktionen (Rechnungen, Abos, Online-Zahlung, Berichte, API, Webhooks, Kundenportal, Website, Single Sign-On, digitale Unterschrift) stehen immer zur Verfügung; es gibt keinen Lesemodus, keine Lizenzseite und keine Lizenzprüfung mehr.

### Hinweis
- Schema-Version 14: Reste der Lizenz-Einstellungen werden beim ersten Aufruf automatisch aus der Datenbank gelöscht.
- Die Zeile `'license'` in `app/config.php` wird nicht mehr gelesen und kann entfernt werden.

## 1.7.2 – 2026-10-24

### Verbessert
- **Hinweis «Powered by VylarisOffers»** steht jetzt unten links in der Seitenleiste der Administration, gut lesbar und dezent, mit Link auf vylaris.ch. Er ist fest eingebaut und lässt sich weder über Einstellungen noch über das Layout ausblenden oder ändern.

## 1.7.1 – 2026-10-22

### Neu

### Behoben

## 1.7.0 – 2026-10-17

### Neu
- **Dokumentvorlagen:** Das PDF-Layout von Offerten und Rechnungen ist jetzt einstellbar – Akzentfarbe, Schrift und Schriftgrösse, Seitenrand, Logo (Position und Grösse), Firmenangaben, Tabellenstil, Gesamtbetrag-Feld, Fusszeile mit Platzhaltern und Seitenzahlen. Unter «Katalog → Dokumentvorlagen» mit **Live-Vorschau** (Beispieldaten). Drei Vorlagen sind mitgeliefert (Standard, Elegant, Kompakt); je Offerten und Rechnungen lässt sich eine Standardvorlage festlegen. Gewählt wird die Vorlage in der Offerte (Abschnitt «Texte») bzw. im Rechnungsentwurf. Vorlagen können auch eigene Standardtexte für Einleitung und Schluss mitbringen.
- **PWA:** Administration und Kundenportal lassen sich als App installieren (Smartphone, Tablet, Desktop) – mit eigenem Symbol aus Logo und Markenfarbe, Vollbild und Offline-Hinweisseite. Es werden nur Design-Dateien zwischengespeichert, nie Dokumente oder Kundendaten. Ein- und ausschaltbar sowie Kurzname unter «Einstellungen → Branding».
- **Kundenportal erweitert:** «Nachrichten» (Kunden schreiben dem Team, optional mit Bezug auf Offerte, Auftrag oder Rechnung; Antworten des Teams mit E-Mail-Hinweis), «Dokumente» (alle Offerten-/Rechnungs-PDFs und freigegebenen Dateien an einem Ort, Datei-Upload zu Aufträgen), «Meine Angaben» (Kunden pflegen Adresse und Telefon selbst). Im Admin-Bereich gibt es dazu den Posteingang «Kunden → Nachrichten» mit Zähler.

### Verbessert
- Vom Kunden hochgeladene Dateien sind bei den Anhängen des Auftrags gekennzeichnet; das Team wird per E-Mail benachrichtigt.
- Datenschutz: Nachrichten sind im Datenexport enthalten und werden beim Einschränken, Anonymisieren und Löschen eines Kunden entfernt.

### Hinweis
- Schema-Version 13 (Tabellen `doc_templates`, `portal_messages`; Spalten `template_id` und `by_customer`) – wird beim ersten Aufruf automatisch angelegt.
- Der Zahlteil der QR-Rechnung bleibt wegen der Schweizer Vorgaben unabhängig von der Vorlage unverändert.

## 1.6.1 – 2026-10-16

### Behoben
- Formulare mit Assistenten (Kunde, Offerte): Im normalen Formular-Modus war das Layout verschoben, weil der Umschalter «Formular | Assistent» eine Spalte belegte.
- Assistent in Dialogen: Die Wahl «Assistent» wurde fälschlich für alle Dialoge gemeinsam gemerkt (Benutzer, Bereiche, Vorlagen …); sie gilt jetzt pro Dialog.
- Schrittanzeige in Dialogen und bei vielen Schritten: nur der aktuelle Schritt zeigt seine Bezeichnung, die übrigen sind abgekürzte Punkte (vorher abgeschnittene Buchstaben).

## 1.6.0 – 2026-10-16

### Neu
- **Assistent (Schritt für Schritt):** Kunde, Offerte, Benutzer, Produktbereich, Positionsvorlage, Steuervorlage und Versandart lassen sich jetzt auch Schritt für Schritt erfassen – mit Fortschrittsanzeige, Prüfung pro Schritt und Zusammenfassung vor dem Speichern. Oben im Formular zwischen **Formular** und **Assistent** umschalten; das bisherige Formular bleibt unverändert verfügbar.
- **Schnellzugriff:** Neben «Neue Offerte» öffnet der Pfeil ein Menü mit den Assistenten für Offerte und Kunde.

### Verbessert
- **Seitenleiste mit ausklappbaren Gruppen** (Verkauf, Kunden, Katalog, Verwaltung, System). Die Gruppe der aktuellen Seite ist immer offen, die Auswahl wird pro Browser gemerkt, zugeklappte Gruppen zeigen offene Hinweise als Zähler.

## 1.5.1 – 2026-10-16

### Neu
- **Änderungsprotokoll:** Nach einem Update zeigt das System beim ersten Anmelden im Admin-Bereich, was neu ist. Die vollständige Historie steht unter *Änderungsprotokoll* (Link bei der Versionsnummer in der Navigation).

## 1.5.0 – 2026-10-16

### Neu
- **Single Sign-On** per OpenID Connect: Anmeldung mit dem Vylaris-Login, Einrichtung unter *Einstellungen → Single Sign-On*.
- **Updates aus GitHub:** Neue Versionen lassen sich unter *Update* per Klick oder automatisch installieren – mit Sicherung und Rückgängig-Funktion.
- **Styleguide** (`style.md`) für Entwickler.

### Verbessert
- Schweizer MWST-System und Werkzeuge für Datenschutz (DSG/DSGVO) erweitert.

### Behoben
- Abweichende Lieferadresse bei der Offerten-Erstellung, Löschen von Offerten, Ablaufdatum und vom Kunden gewählte Lieferadresse bei der Annahme.

## 1.0.0 – 2026-09-01

### Neu
- Erste Version: Offerten, Aufträge, Rechnungen mit QR-Rechnung, Abos, Kundenportal, Website-Baukasten und API.
