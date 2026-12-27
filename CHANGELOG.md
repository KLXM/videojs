# Changelog

## 1.0.0-beta.6 – 2026-12-28

- **Verlangt** klxm/videojs_base ≥ 1.0.0-beta.13: Auf iPhone und iPad starten Videos mit Untertiteln, Kapiteln oder Vorschaubildern wieder. Safari auf iOS lud die Datei, spielte sie aber nicht ab, solange `<track>`-Elemente im Video standen. Die Spuren kommen jetzt erst beim Start dazu, die Untertitel-Auswahl erscheint dann wie gewohnt.

## 1.0.0-beta.5 – 2026-12-23

- An den REDAXO-Core angepasst (#6906, typisierte Extension Points für Start, Ausgabe und Sitzung): Player auf der Website hängen an `ResponseOutputFilter`, der Start an `AddonsBooted`. **Verlangt** REDAXO-Core 6.x ab #6906.
- Standbilder von YouTube und Vimeo holt videojs jetzt über das Basis-AddOn **klxm/proxy** (Quelle `video`): Positivliste, gemeinsamer Cache mit consent_kit und tiptap, Pause bei Störungen. Verwaltung unter *System › Proxy*.
- **Verlangt** klxm/proxy.

## 1.0.0-beta.4 – 2026-12-08

- Standbilder für YouTube und Vimeo ohne consent_kit (#1): Der Server holt das Bild einmal beim Anbieter, legt es unter `assets/addons/videojs/stills/` ab und liefert es von der eigenen Domain aus. Bis dahin zeigt der Player eine signierte Adresse (`rex-api-call=videojs_still`), die das Bild holt. Fehlschläge merkt sich videojs einen Tag lang. Neue Einstellung „Standbilder“ (Standard an, auch in `#[AsVideojsSettings]` als `stills`). Ausgeschaltet werden gespeicherte Bilder gelöscht.
- Ist consent_kit aktiv, liefert consent_kit die Standbilder, und videojs fragt den Anbieter nicht an.
- Verlangt klxm/videojs_base ≥ 1.0.0-beta.12 (Port `Stills`).

## 1.0.0-beta.3 – 2026-12-03

- **Konfiguration im Code** wie bei den anderen AddOns: eine Klasse mit `#[AsVideojsSettings]`, die `VideojsSettings` erweitert. `settings()` liefert skin, rewrite_video, rewrite_iframes und consent, `design()` die Gestaltungswerte. Diese Werte gelten immer. Gestaltung und Einstellungen zeigen sie gesperrt an, mit Hinweis.
- **Bild im Player** (`fit`): cover füllt den Player ohne Balken, contain zeigt das ganze Bild. Als Auswahl auf der Gestaltungsseite und im Code. Verlangt `klxm/videojs_base` ≥ 1.0.0-beta.11.
- Die Gestaltungsdatei wird neu geschrieben, sobald sich die Werte ändern, auch wenn sie aus dem Code kommen.
- Vorlagen auf der Gestaltungsseite lassen Werte aus dem Code unverändert.

## 1.0.0-beta.2 – 2026-12-03

- Strenge CSP: Mit dem Kern 1.0.0-beta.9 legt Video.js keine `<style>`-Elemente und `style`-Attribute mehr an. Die Gestaltungsseite im Backend läuft ohne Verstöße. Verlangt `klxm/videojs_base` ≥ 1.0.0-beta.9.

## 1.0.0-beta.1 – 2026-12-03

Erste Fassung für REDAXO 6, auf dem gemeinsamen Kern `klxm/videojs_base` (verlangt ≥ 1.0.0-beta.8).

- **Player** für Dateien aus dem Medienpool (Video, Audio, HLS) sowie YouTube und Vimeo: `Videojs::player('film.mp4', 'Titel')->html()`.
- **video_editor:** Webfassungen, gewähltes Standbild (sonst ein Bild aus dem Video), Untertitel und Kapitel kommen automatisch dazu. Ohne video_editor gelten gleichnamige Dateien (`film.webm`, `film.jpg`, `film.de.vtt`).
- **consent_kit:** YouTube und Vimeo hinter dessen Platzhalter, Standbild über den eigenen Server.
- **Ausgabefilter:** `<video controls>` und `<oembed>` aus Editoren werden zum Player, Videos ohne Bedienung (Hintergrund) bleiben. Stylesheet, Gestaltung und Skript nur auf Seiten mit Player.
- **Gestaltung:** Vorlagen, Aussehen (Milchglas/neutral), Akzentfarbe, Ecken, Rahmen, Fokus, Schrift, Größe, Live-Vorschau mit hellem und dunklem Hintergrund, CSS zum Mitnehmen. Gespeichert als eigene CSS-Datei (keine Inline-Styles).
- **Einstellungen:** Video-Elemente und iframes aus Editoren umwandeln, Einwilligung über consent_kit.
- **Modul** „Video oder Audio (Video.js)“ mit Datei oder Adresse, Standbild, Seitenverhältnis, stummer Schleife und Bildunterschrift.
- Recht `videojs[]` für Gestaltung und Einstellungen.
