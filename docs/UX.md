# UX-Schicht (ab 3.6.0)

Architekturentscheidungen: Die Anwendung bleibt serverseitig gerendert (PHP, Tailwind, kein Framework). Neue Rückmeldungen kommen als kleine, opt-in-freie Schicht in `assets/js/ux.js` und `assets/css/app.css`; sie arbeitet nur mit tatsächlich ermittelten Zuständen (Navigation, Online-Status, Formularzustand, Scrollposition). Es gibt keine erfundenen Fortschrittswerte: Der Ladebalken ist unbestimmt, Fortschrittsanzeigen mit Zahlen gibt es nur dort, wo der Server echte Zähler liefert (z. B. Verschlüsselung).

## Bausteine
| Baustein | Auslösung | Datei |
|---|---|---|
| Ladebalken beim Seitenwechsel | Klick auf interne Links, Absenden von Formularen (verzögert um 140 ms) | `ux.js` |
| Offline-/Online-Hinweis | `online`/`offline`-Ereignisse, «Erneut prüfen» sendet eine echte HEAD-Anfrage | `ux.js` |
| Warnung bei ungespeicherten Änderungen | `<form data-warn-unsaved>`: Vergleich mit Ausgangszustand, orange Punkt am Speichern-Knopf, Browser-Warnung beim Verlassen | `ux.js` |
| Passwortfelder | alle `input[type=password]` (Ausnahme `data-no-toggle`); Stärkeanzeige bei `autocomplete="new-password"` | `ux.js` |
| Zeichenzähler, Autohöhe | `textarea[maxlength]` bzw. `textarea.input` (Ausnahme `data-no-autosize`) | `ux.js` |
| Fehlerfokus | erstes `.input-error` wird sichtbar gemacht und fokussiert, `aria-invalid`/`aria-describedby` gesetzt; clientseitige `invalid`-Ereignisse markieren das Feld | `ux.js` |
| Fokusfalle in Dialogen | Tab/Shift+Tab bleibt im geöffneten `.modal` | `ux.js` |
| Relative Zeit | `<time datetime="ISO-8601 mit Zeitzone" data-rel>`, absolute Zeit im Tooltip; ab 7 Tagen absolut | `ux.js` |
| Nach oben mit Lesefortschritt | ab 600 px Scrolltiefe, Ring zeigt die tatsächliche Position | `ux.js` |
| Toasts | `window.toast(text, 'success'|'error'|'warning'|'info', { timeout, action: { label, href|onClick } })`, Restzeit-Balken, Pause bei Hover/Fokus, höchstens 4 gleichzeitig | `app.js` |
| Skeletons | `.skeleton`, `.skel-line`, `.skel-row`, `.skel-circle`; verzögert in der Befehlspalette | `app.css`, `palette.js` |
| Leere Zustände | `partials/empty-state.php` (Variablen siehe Kopfkommentar); `$filtered` zeigt «Filter zurücksetzen» | `empty-state.php` |
| Fehlerseiten | je Status Hinweis zur Behebung, «Erneut versuchen», Fehlernummer kopieren | `views/errors/error.php` |

## Regeln
- Keine Klick-Animationen bei Buttons (kein Eindrücken/Skalieren); Hover-Effekte sind erlaubt.
- Bewegungswerte zentral: `--dur-fast` 120 ms, `--dur-base` 200 ms, `--dur-slow` 320 ms, Kurve `--ease-out`; `prefers-reduced-motion` wird beachtet.
- Neue Formulare: `data-warn-unsaved` setzen, wenn Eingaben verloren gehen könnten; deaktivierte Knöpfe erklären den Grund per `data-tip`.
- Relative Zeiten nur mit ISO-8601-Zeitstempel inklusive Zeitzone ausgeben (`date('c', …)`).
