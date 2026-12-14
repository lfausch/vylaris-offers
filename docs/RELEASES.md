# Release-System

Releases werden ausschliesslich **manuell** über GitHub Actions ausgelöst. Es gibt keinen automatischen Trigger durch Pushes, Tags oder andere Workflows.

## Branch-Struktur

| Branch | Zweck |
|---|---|
| `canary` | Aktive Entwicklung: neue Funktionen und Fehlerbehebungen. Hier wird gearbeitet und gepusht. |
| `beta` | Ausschliesslich bewusst veröffentlichte Beta-Stände. Wird nur vom Beta-Release-Workflow geschrieben. |
| `main` | Ausschliesslich freigegebene Stable-Stände. Wird nur von Stable-Release oder Beta-Bypass geschrieben. |

Wege:

- Regulär: `canary` → `beta` → `main`
- Beta-Bypass (Sonderfall): `canary` → `main`

Die Übernahme geschieht per **Fast-Forward** (`git push origin <commit>:refs/heads/<ziel>`), nie per Merge-Commit und nie per Force-Push. Der Zielbranch zeigt danach exakt auf den freigegebenen Quellcommit. Ist der Zielbranch kein Vorfahre des Quellcommits (Verläufe sind auseinandergelaufen), bricht der Workflow ab und ändert nichts. Änderungen direkt auf `beta` oder `main` sind nicht vorgesehen; Korrekturen gehen immer über `canary`.

GitHub Releases sind repository-weit und über Tags einem Commit zugeordnet. Jeder Workflow legt deshalb den Tag auf den Quellcommit (`--target <SHA>`).

## Workflows

Alle drei Workflows liegen in `.github/workflows/` und nutzen die gemeinsame Logik in `.github/scripts/release.sh`. Start: **Actions → Workflow wählen → Run workflow**, «Use workflow from» = `main`. Der Workflow checkt den jeweiligen Quellbranch selbst aus.

| Workflow | Datei | Quelle → Ziel | Tag | Release |
|---|---|---|---|---|
| Beta-Release | `beta-release.yml` | `canary` → `beta` | `vX.Y.Z-beta.N` | Pre-Release |
| Stable-Release | `stable-release.yml` | `beta` → `main` | `vX.Y.Z` | reguläres Release (neuestes) |
| Beta-Bypass | `beta-bypass.yml` | `canary` → `main` | `vX.Y.Z` | reguläres Release, Notizen mit Bypass-Hinweis |

Eingaben (alle drei):

- `version` (optional): `x.y.z`. Muss `APP_VERSION` im Code entsprechen, sonst Abbruch. Leer = Version aus dem Code.
- `dry_run` (Standard aus): Testlauf. Alle Prüfungen, Tests, ZIP und Release-Notizen laufen, es wird aber nichts veröffentlicht (kein Branch-Update, kein Tag, kein Release). Die Notizen erscheinen im Log.

Zusätzlich beim Beta-Bypass:

- `confirm` (Pflicht): muss exakt `BETA-BYPASS` lauten, sonst Abbruch ohne Änderung.

### Beta-Release

1. `canary` auschecken, Commit festhalten.
2. Version aus dem Code prüfen (siehe Versionierung), CHANGELOG-Abschnitt prüfen.
3. Ist der Stand schon als Beta getaggt: Hinweis und Ende ohne Duplikat.
4. PHP-Syntaxprüfung aller Dateien und `php tests/run.php`. Bei Fehlern Abbruch.
5. ZIP samt `.sha256` bauen, Release-Notizen erzeugen.
6. Release als **Entwurf** anlegen, `beta` per Fast-Forward auf den Commit setzen, Entwurf veröffentlichen (legt den Tag an).
7. Kontrolle: `beta` und Tag zeigen auf den Quellcommit, Release ist ein Pre-Release.

Release-Name: `<Projektname> vX.Y.Z Beta N` (Projektname aus der ersten Zeile von `README.md`).

### Stable-Release

Nur aus einem vorhandenen Beta-Stand:

- `beta` muss auf einem Commit stehen, der einen Tag `vX.Y.Z-beta.N` trägt, und zu diesem Tag muss ein GitHub-Release existieren.
- Die Version im Code muss zur Beta-Version passen.
- Ist `vX.Y.Z` schon als Tag oder Release vorhanden, bricht der Workflow ab. Ein erneuter Aufruf erzeugt daher keine Duplikate.
- Danach wie oben (Tests, ZIP, Entwurf, `main` per Fast-Forward, veröffentlichen, kontrollieren).

Release-Name: `<Projektname> vX.Y.Z`. Kein Pre-Release.

### Beta-Bypass

Nur für ausdrücklich freigegebene Sonderfälle. `beta` wird weder gelesen noch verändert. Der Ablauf entspricht dem Stable-Release, jedoch mit `canary` als Quelle. Die Release-Notizen beginnen mit dem Hinweis, dass der Release direkt aus `canary` stammt und die Beta-Stufe übersprungen wurde. Danach liegt `beta` hinter `main`; der nächste Beta-Release holt das per Fast-Forward nach.

## Versionierung

Es gibt keine neue Versionsverwaltung. Massgeblich ist die bestehende:

- `APP_VERSION` in `app/bootstrap.php` **und** `setup.php` (müssen übereinstimmen, Form `x.y.z`).
- `CHANGELOG.md` mit einem Abschnitt `## x.y.z – Datum`. Dieser Abschnitt bildet den Kern der Release-Notizen.

Strategie:

- Im Code steht immer die **Zielversion** `x.y.z` ohne Beta-Zusatz. Beta-Releases `x.y.z-beta.1`, `-beta.2` … entstehen nur als Tags.
- Die Beta-Nummer wird automatisch ermittelt: höchste vorhandene `vX.Y.Z-beta.N` plus 1 (sonst 1).
- Der Stable-Tag ist `vX.Y.Z`. Existiert er (Tag oder Release), bricht jeder Workflow ab: erst `APP_VERSION` und CHANGELOG erhöhen.
- Tags und Releases werden nie überschrieben oder ersetzt.
- Die Update-Funktion der Installationen kennt zwei Kanäle (Seite *Update* in der Verwaltung, Einstellung `update_channel`). **Stable** (Standard) liest `releases/latest`; GitHub zählt Pre-Releases dort nicht mit. **Beta** liest die Release-Liste und nimmt die höchste Version inklusive Pre-Releases. Eine installierte Beta merkt sich die Installation (`update_installed`, z. B. `3.2.0-beta.1`), damit die Stable-Version `3.2.0` sie später ablöst.

## Release-Notizen

Jeder Release enthält eine Tabelle mit Release-Version, Release-Typ, Quellbranch, Zielbranch, Quellcommit und Release-Tag, dazu den CHANGELOG-Abschnitt der Version (Neu, Verbessert, Behoben, Hinweis) und die Commit-Liste seit dem letzten passenden Release (Beta: letzter Release-Tag im Verlauf, Stable und Bypass: letzter Stable-Tag). Commit-Meldungen mit «breaking» erscheinen zusätzlich unter «Breaking Changes». Der Beta-Bypass trägt den ausdrücklichen Hinweis auf die übersprungene Beta-Stufe.

## Berechtigungen, Schutzregeln, Secrets

- Die Workflows brauchen nur `contents: write` und verwenden den eingebauten `GITHUB_TOKEN`. Es sind keine Secrets nötig, und es werden keine Zugangsdaten im Repository abgelegt.
- Einstellungen → Actions → Allgemein → «Workflow permissions»: Lese- und Schreibrechte erlauben (der Workflow fordert `contents: write` ohnehin selbst an).
- **Branch Protection:** Der Workflow pusht per Fast-Forward direkt auf `beta` und `main`. Sind diese Branches geschützt (Pull Request Pflicht, Statuschecks Pflicht), schlägt der Push fehl. Dann entweder der Rolle «github-actions» (bzw. einer GitHub App) das Umgehen der Regel für `beta` und `main` erlauben, oder die Regel dort weglassen. Force-Push und Löschen sollten auf `beta` und `main` gesperrt bleiben, das stört die Workflows nicht. `canary` darf normal geschützt werden. Eine PR-basierte Übernahme ist bewusst nicht implementiert, weil sie keine exakte Commit-Identität ohne Merge-Commit garantiert.
- Tags und Releases, die mit dem `GITHUB_TOKEN` erstellt werden, lösen keine weiteren Workflows aus. Das ist gewollt: Es gibt keinen Workflow, der auf Tags oder Releases reagiert.

## Fehlerbehandlung

- Alle Prüfungen laufen vor dem ersten Schreibzugriff. Fehler (Version, Tests, Branch-Verlauf, vorhandener Tag) brechen ab, ohne etwas zu verändern.
- Das Release wird zuerst als Entwurf angelegt. Schlägt danach etwas fehl, wird der Entwurf wieder gelöscht, es bleibt kein halbes Release zurück.
- Schlägt erst das Veröffentlichen des Entwurfs fehl, nachdem der Zielbranch bereits gesetzt wurde, genügt ein erneuter Start desselben Workflows: der Branch ist dann schon auf dem Stand, und nur Tag und Release werden nachgeholt.
- Alle Release-Workflows laufen in der gemeinsamen Concurrency-Gruppe `release-pipeline` nacheinander, nie parallel.
- Merge-Konflikte entstehen nicht, weil nur Fast-Forward verwendet wird. Eine nicht fast-forward-fähige Situation wird mit einer klaren Meldung abgebrochen.

## Einsatz durch Claude

Die Workflows können per GitHub CLI gestartet werden (`gh workflow run`). Dafür braucht die Umgebung ein Token mit den Rechten «Actions: Read and write» und «Contents: Read» für dieses Repository (fein granulares Token oder GitHub App; nie ins Repository legen).

**Beta-Release (gezielt durch Claude):** Nach einer abgeschlossenen, zusammengehörenden Aufgabe:

1. Änderungen vollständig? `php tests/run.php` erfolgreich? Version, CHANGELOG, README, style.md, setup.php aktualisiert?
2. Alles auf `canary` gepusht (`git status`, `git log origin/canary..HEAD` leer).
3. Optional Testlauf: `gh workflow run beta-release.yml --ref main -f dry_run=true`.
4. Starten: `gh workflow run beta-release.yml --ref main`
5. Lauf abwarten: `gh run list --workflow beta-release.yml --limit 1`, dann `gh run watch <id> --exit-status`.
6. Erfolg erst melden, wenn GitHub den Lauf als erfolgreich bestätigt hat: `gh release view <tag>`; Version und Tag melden.

Kein Release nach jedem Push oder kleinen Fix, keine unvollständigen Stände.

**Stable-Release:** Nur auf ausdrücklichen Auftrag des Inhabers: `gh workflow run stable-release.yml --ref main`. Claude startet ihn nie von sich aus, auch nicht nach einem Beta-Release.

**Beta-Bypass:** Nur auf ausdrückliche Anweisung oder Freigabe des Inhabers. Vorher weist Claude klar darauf hin, dass `beta` übersprungen wird, der aktuelle Stand von `canary` direkt produktiv veröffentlicht wird und ein regulärer Stable-Release entsteht. Start: `gh workflow run beta-bypass.yml --ref main -f confirm=BETA-BYPASS`. Er ist nie ein gewöhnlicher Release-Weg.

## Einmalige Einrichtung

1. Branch `canary` aus dem aktuellen `main` anlegen und künftig darauf entwickeln. `beta` entsteht beim ersten Beta-Release automatisch.
2. Optional `canary` als Standardbranch setzen (Einstellungen → Branches). Die Workflows funktionieren auch mit `main` als Standardbranch. Sie müssen im jeweils gewählten «Use workflow from»-Branch vorhanden sein.
3. Branch Protection für `beta` und `main` wie oben prüfen.
