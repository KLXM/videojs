# AGENTS.md – Regeln für Beiträge (Menschen und KI)

**klxm/videojs** ist die REDAXO-6-Hülle um den gemeinsamen Kern **klxm/videojs_base** (auch REDAXO 5:
FriendsOfREDAXO/videojs, und KLXM Studio). Was für alle Systeme gilt (Player-Markup, Erkennung der Quellen,
Editor-Umwandlung, Gestaltung, Bundle), gehört **in den Kern**; hier nur die Anbindung an REDAXO 6.

## Aufbau

- `src/Port/` – Ports des Kerns: `RexAssets` (Bundle unter assets/addons/videojs/dist), `RexMedia` (Medienpool, mit
  video_editor: Webfassungen, Standbild, Tracks), `RexTexts` (Sprache der Seite bzw. des Benutzers), `RexConsent`
  (consent_kit, optional, registriert nach `PACKAGES_INCLUDED`), `RexStills` (Standbilder ohne consent_kit, nur wenn
  consent_kit nicht aktiv ist).
- `src/Stills.php` + `src/Api/StillApi.php` – Standbilder YouTube/Vimeo: einmal holen, in assets/stills/ ablegen,
  signierter Endpunkt `videojs_still`, Fehlschläge einen Tag merken, IDs streng prüfen.
- `src/VideojsAddon.php` – Boot: Ports, Recht `videojs[]`, Skin, Ausgabefilter (Frontend), Skripte der Design-Seite.
- `src/AsVideojsSettings.php` + `src/VideojsSettings.php` – Konfiguration im Code (gewinnt, im Backend gesperrt), gelesen in `VideojsAddon::fixed()`.
- `src/Videojs.php` – `player()`, `filter()`, `head()`, Design-Datei (`Design::file`), Kopie des Bundles (`publishCore`/`refreshCore`).
- `src/Module/PlayerModule.php` – Core-Modul „Video oder Audio (Video.js)“.
- `pages/` + `src/Backend/Ui.php` – Gestaltung, Einstellungen, Hilfe; Backend nur mit Komponenten des Cores.
- `assets/design.js` – Live-Vorschau der Design-Seite (CSSOM, keine style-Attribute).

## Regeln

- Neue Funktionen zuerst im Kern (mit Selbsttest), dann die Hüllen nachziehen; Port-Änderungen mit dem Kern abstimmen.
- Texte nur über `lang/de_de.lang` und `lang/en_gb.lang` (beide pflegen).
- Code-Kommentare und Commits englisch, CHANGELOG/README deutsch (README.en.md englisch).
- Keine Inline-Skripte, keine `style`-Attribute im Markup; Gestaltung als Datei.
- Tags nie verschieben, Version hochzählen (`1.0.0-beta.N`), Release mit Text aus CHANGELOG.
- README: Hinweis „Kompatibel mit fluid“ und Screenshots; GitHub-Beschreibung beginnt mit „REDAXO 6 AddOn :: “.

## Prüfen vor dem Commit

- `php -l` (PHP 8.5 im Container) auf geänderte Dateien.
- Im Kern: `php bin/selftest`.
- Frontend: Datei, Audio, YouTube nach Einwilligung, Tastatur; Backend-Seiten einmal aufrufen (Konsole ohne neue Fehler).
