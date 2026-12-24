# CLAUDE.md – VylarisOffers

Kontext für neue Sessions. Stand: Version 3.7.0 (2026-12-24).

## Projekt
- Deutschsprachiges Offerten-, Auftrags- und Rechnungssystem, PHP 8.3 + MySQL/MariaDB, **ohne Framework**, läuft auf Plesk (Schweiz, MWST, QR-Rechnung).
- Repository: `lfausch/vylaris-offers` (Branch `main`; früher `VylarisGroup`). Update-Quelle der Installationen: `UpdateService::DEFAULT_REPO = 'lfausch/vylaris-offers'`, lädt das Release-ZIP samt `.sha256`.
- Nicht im Repo: `app/config.php`, `storage/**`, `install.lock`.

## Arbeitsregeln des Nutzers
- Antworten auf **Deutsch**, kurz. Bei Aufgaben länger als ca. 1 Minute eine kurze Zwischenmeldung.
- Nur bei echter Mehrdeutigkeit nachfragen.
- Bei **jeder Änderung** aktualisieren: Setup-Assistent (`setup.php`), `README.md`, `style.md`, `CHANGELOG.md`, Tests (`tests/run.php`) und das ZIP.
- Keine Emojis; in Oberflächen Boxicons verwenden.
- **Keine Klick-Animationen** bei Buttons (kein Eindrücken/Skalieren beim Drücken); Hover-Effekte sind erlaubt.
- Nicht über offene/unveröffentlichte Releases oder Tags sprechen.
- Commit-Nachrichten enden mit:
  `Co-Authored-By: Claude Sonnet 5.5 <noreply@anthropic.com>` und `Claude-Session: <Session-URL>`.
- PR-Beschreibungen enden mit `🤖 Generated with [Claude Code](https://claude.com/claude-code)` und der Session-URL.

## Grenzen (nicht umgehen)
- Kein Umgehen von Bot-Schutz anderer Seiten (kein Browser-User-Agent, kein Cookie-/Login-Abgreifen, keine UA-Einstellung); robots.txt wird respektiert.
- Zugangsdaten für Shops (z. B. Alltron) werden nicht gespeichert oder verwendet. Der Weg dafür ist das Lesezeichen «An VylarisOffers senden» (Daten kommen aus dem eigenen, angemeldeten Browser).
- SSRF-Schutz beim Abruf von Seiten: nur öffentliche IPs (`ai.allow_private` nur für lokale Tests).
- Lizenz-/Plan-System gibt es nicht mehr (ab 2.0 alles frei).

## Aufbau
- `index.php` Router (`$r->get/post`, Parameter `{id}`/`{type}`), `app/controllers`, `app/services`, `app/lib` (u. a. `DB`, `Settings`, `Audit`, `History`), `app/views` (Layouts `admin`, `minimal`), `assets/js`, `assets/css/app.css`, `tests/run.php`, `setup.php` (Installationsassistent), `docs`.
- Schema: `Schema::migrate`, lazy, aktuell VERSION 17 (ab 3.7.0). Einstellungen: `Settings` (DEFAULTS, Whitelist `KEYS` in `SettingsController`).
- PDF: FPDF, `PdfService::build`, Layout über `DocTemplate` (JSON-Config je Vorlage, `sanitize`, `PdfService::$forceConfig` für die Vorschau).
- Wichtige Dienste: `FollowUpService`, `CustomerDuplicates`, `VersionGuard`, `ClipStore`, `UrlImporter`, `AiService`, `TodoService`, `Notifier`.
- Frontend: Tailwind 4 (Browser-Build), Designsystem in `app/views/partials/head.php` und `assets/css/app.css`; Dunkelmodus über `html.dark` mit Variablen (`bg-surface` statt `bg-white`). Boxicons: `.bx` ist `inline-block` ausserhalb der Layer, Icons daher per Klasse umschalten (`.ico-light`/`.ico-dark`), nicht mit `hidden`.
- JS: `app.js` (Modale, Dropdowns, Rückgängig-Leiste, Inline-Bearbeitung, Navigation anpassen), `ux.js`, `palette.js`, `draft.js`, `offer-editor.js`, `version-guard.js`, `customer-dup.js`, `clip.js`, `doc-template.js`.

## Stand der Funktionen
- 3.0.0: neue Oberfläche (Kopfleiste, Brotkrumen, Dunkelmodus, Dichte, Tab-Leiste am Handy).
- 3.1.0: Nachfassen, Statuswechsel in Listen, Rückgängig (`data-undo`, 6 s), Inline-Bearbeitung (Kundenkontakt), Duplikate mit Zusammenführen, Speicherstatus und Konfliktwarnung (Kunden, Dokumentvorlagen), Lesezeichen und «Aus Zwischenablage», Navigation anpassen (Favoriten/Ausblenden, pro Browser in localStorage), erweiterte PDF-Vorlagen (Bezeichnung, Spalten/Bilder/Beschreibungen, Kundennummer, UID, Grussformel).
- 3.3.0: Datenverschlüsselung (`Crypto`, `FieldCrypt` in `DB::insert/update/all/one`, `FileStore::put/read/plainTemp`, `DataEncryption`, Modi in Einstellungen → Sicherheit, `security_mode` minimal|standard|maximum (3.5.0: «off» heisst «minimal»; Geheimnisse sind in jedem Modus geschützt, `Settings::ENCRYPTED*`), Schema 16 weitet VARCHAR zu TEXT); neue geschützte Spalten in `FieldCrypt::COLUMNS_STANDARD`/`COLUMNS_EXTENDED` eintragen (nie gesuchte/sortierte Felder, Spalte muss TEXT sein) und nie per SQL-`CONCAT`/`LIKE` bearbeiten.
- 3.7.0: Modus «Maximum» verschlüsselt alle Personen-/Inhaltsfelder (`FieldCrypt::COLUMNS_EXTENDED`), Suche und Sortierung aus (`search_off()`, `search_clause` gibt dann `1=1`, Suchfelder via `search_disabled_attrs()` ausgegraut, Palette `data-search-off`); Lookups nach verschlüsselten Spalten nur über `FieldCrypt::findRow()`, nie per SQL `=`/`LIKE`/`ORDER BY` (neue Spalten ebenso). Indizes auf diese Spalten entfallen (Schema 17).
- 3.6.0: UX-Schicht `assets/js/ux.js` (+ Toast-API in `app.js`, Fehlerseiten); Formulare mit `data-warn-unsaved`, Zeiten mit `<time data-rel>` und ISO-8601-Zeitzone; Details `docs/UX.md`. 3.6.1: Partial `empty-state.php` für leere Listen.
- Nicht im Browser geprüft: Versand der Nachfass-Mail, Konfliktbanner bei gleichzeitiger Änderung, Speicherstatus-Chip.

## Befehle
- Tests (ohne Datenbank): `php tests/run.php` (Anzahl in der Ausgabe).
- Entwicklung lokal: MariaDB, DB `offerten`; `PHP_CLI_SERVER_WORKERS=4 php -S localhost:8080 -t . router.php`. Für KI-Tests ein Mock-Gateway und in `app/config.php` `'ai' => ['allow_private' => true]`.
- Vor Test-Logins `delete from rate_limits` in der Datenbank leeren.

## Release
Branches: `canary` (Entwicklung, hier pushen), `beta` (nur Beta-Stände), `main` (nur Stable). Details: `docs/RELEASES.md`. Kein Release durch Pushes oder Tags; die drei Workflows (`beta-release.yml`, `stable-release.yml`, `beta-bypass.yml`) laufen nur manuell, die Logik steht in `.github/scripts/release.sh`.
1. Auf `canary`: `APP_VERSION` in `app/bootstrap.php` **und** `setup.php` erhöhen; `CHANGELOG.md` mit `## x.y.z – Datum` (Unterabschnitte Neu/Verbessert/Behoben/Hinweis); Tests laufen lassen; committen und pushen.
2. **Arbeitsweise (Anweisung des Nutzers):** Claude arbeitet nur noch auf `canary` (nie direkt auf `beta` oder `main`). Nach jeder Änderung oder neuen Funktion an der Anwendung (Version und CHANGELOG erhöht, Tests grün, auf `canary` gepusht) startet Claude einen Beta-Release: `gh workflow run beta-release.yml --ref main`, Lauf mit `gh run watch <id> --exit-status` abwarten, Erfolg mit `gh api repos/lfausch/vylaris-offers/releases/tags/<tag>` bestätigen (`gh release view` geht in Claude-Sessions nicht, GraphQL ist gesperrt), erst dann Version und Tag melden. Reine Änderungen an Doku oder `CLAUDE.md` ohne Auswirkung auf die Anwendung brauchen keinen Beta-Release.
3. **Stable:** nur auf ausdrücklichen Auftrag des Nutzers (`stable-release.yml`), nie selbständig nach einem Beta-Release.
4. **Beta-Bypass:** nur auf ausdrückliche Anweisung oder Freigabe des Nutzers. Vorher klar sagen: `beta` wird übersprungen, `canary` geht direkt produktiv, es entsteht ein regulärer Stable-Release. Start mit `-f confirm=BETA-BYPASS`. Nie als normaler Weg.
- Ein Test verlangt einen CHANGELOG-Eintrag zur aktuellen `APP_VERSION`.
