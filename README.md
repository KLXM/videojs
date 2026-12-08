# Video.js für REDAXO 6

[English](README.en.md)

Video- und Audio-Player für REDAXO 6 mit [Video.js 10](https://videojs.org), auf dem gemeinsamen Kern
[klxm/videojs_base](https://github.com/KLXM/videojs_base). Denselben Kern nutzen REDAXO 5
([FriendsOfREDAXO/videojs](https://github.com/FriendsOfREDAXO/videojs)) und KLXM Studio. **Kompatibel mit fluid:** Das
Element „Video & Audio“ von fluid plus spielt damit, Farben und Ecken kommen aus dem Kit. Läuft aber auch ohne fluid.

| Video in fluid plus | Audio mit Cover |
|---|---|
| ![Video](docs/screenshots/fluid-video.png) | ![Audio](docs/screenshots/fluid-audio.png) |

## Was es kann

- **Dateien aus dem Medienpool:** Video, Audio und HLS (`.m3u8`), außerdem YouTube und Vimeo per Adresse, alles mit derselben Bedienung.
- **Mit [video_editor](https://github.com/KLXM/video_editor):** Webfassungen (kleine MP4 für Handys, WebM), das gewählte
  Standbild (sonst ein Bild aus dem Video) sowie Untertitel und Kapitel kommen automatisch dazu.
- **Datenschutz:** YouTube und Vimeo laden nie vor einem Klick. Mit [consent_kit](https://github.com/KLXM/consent_kit)
  stehen sie hinter dessen 2-Klick-Platzhalter, das Standbild kommt vom eigenen Server. Ohne consent_kit holt videojs
  das Standbild selbst einmal auf den Server und liefert es von der eigenen Domain aus (abschaltbar).
- **Barrierefrei:** Titel an jedem Player, Untertitel und Kapitel als `<track>`, Bedienung per Tastatur und in der Sprache
  der Seite. Videos mit Ton starten nie von selbst.
- **CSP:** kein Inline-Code im Markup. Die Gestaltung liegt als eigene CSS-Datei vor. Stylesheet, Gestaltung und Skript
  laden nur auf Seiten mit Player.
- **Gestaltung:** Vorlagen, Aussehen (Milchglas oder neutral), Akzentfarbe, Ecken, Rahmen, Fokusrahmen, Schrift und Größe der
  Bedienung, mit Live-Vorschau und CSS zum Mitnehmen.
- **Editoren:** YouTube/Vimeo aus [TipTap](https://github.com/KLXM/tiptap) spielen im Player. `<video controls>` und
  `<oembed>` aus anderen Editoren werden auf der Website zum Player. Hintergrundvideos ohne Bedienung bleiben unverändert.
- **Modul** „Video oder Audio (Video.js)“ für Seiten ohne fluid.

| Gestaltung | YouTube mit consent_kit |
|---|---|
| ![Gestaltung](docs/screenshots/design.png) | ![YouTube](docs/screenshots/youtube-consent.png) |

## Installation

```bash
composer require klxm/videojs:^1.0@beta
php bin/console migrate
```

Danach unter **AddOns → Video.js → Gestaltung** Farben und Größe einstellen. Ohne weitere Angaben gilt der Standard von Video.js.

## In Templates und Modulen

```php
<?= \Klxm\Videojs\Videojs::player('film.mp4', 'Trailer')->html() ?>
<?= \Klxm\Videojs\Videojs::player('https://www.youtube.com/watch?v=…', 'Vortrag')->ratio('4/3')->html() ?>
<?= \Klxm\Videojs\Videojs::player('podcast.mp3', 'Folge 1')->html() ?>
```

Weitere Angaben, alle optional:

```php
Videojs::player('film.mp4')
    ->poster('standbild.jpg')                        // Medienpool-Name oder Adresse
    ->captions('film.de.vtt', 'de', 'Deutsch', true) // Untertitel, gleich eingeschaltet
    ->chapters('film.chapters.de.vtt', 'de')
    ->thumbnails('film.thumbnails.vtt')              // Vorschaubilder auf der Zeitleiste
    ->skin('neutral')
    ->ambient();                                     // stumme Schleife ohne Ton, z. B. Stimmungsbild
```

Stylesheet und Skript bindet ein Ausgabefilter vor `</head>` ein, nur wenn die Seite einen Player enthält. Wer den Kopf
selbst baut, kann `Videojs::head()` ausgeben.

**Ohne video_editor** gelten gleichnamige Dateien im Medienpool: `film.webm` (weitere Fassung), `film.jpg`/`.webp`/`.png`
(Standbild), `film.de.vtt` (Untertitel), `film.chapters.de.vtt` (Kapitel).

## Einstellungen

- **Video-Elemente:** `<video controls>` aus Editoren als Player ausgeben (Standard: an). Ausstieg je Element mit
  `data-videojs="off"`.
- **YouTube/Vimeo-iframes:** auch eingefügte iframes umwandeln (Standard: aus, consent_kit sperrt sie sonst wie bisher).
- **Einwilligung:** YouTube und Vimeo hinter den Platzhalter von consent_kit (Standard: an, wenn consent_kit installiert ist).
- **Standbilder:** Standbilder von YouTube und Vimeo über den eigenen Server, solange consent_kit nicht aktiv ist
  (Standard: an). Ist consent_kit aktiv, liefert es die Standbilder, und diese Einstellung ruht. Nicht gelistete
  Vimeo-Videos (`vimeo.com/ID/HASH`) bekommen kein Standbild, weil der Abruf den Hash bräuchte; dann bleibt die Fläche
  bis zum Abspielen dunkel.

## Konfiguration im Code

Wie bei den anderen AddOns lassen sich Einstellungen und Gestaltung in einer Klasse festlegen, im Projekt oder in einem
AddOn. Diese Werte gelten immer. Die Seiten **Gestaltung** und **Einstellungen** zeigen sie gesperrt an:

```php
use Klxm\Videojs\AsVideojsSettings;
use Klxm\Videojs\VideojsSettings;

#[AsVideojsSettings]
final class Player extends VideojsSettings
{
    public function settings(): array
    {
        return [
            'skin' => 'neutral',          // default (Milchglas) | neutral
            'rewrite_video' => true,      // <video controls> aus Editoren als Player
            'rewrite_iframes' => false,   // YouTube/Vimeo-iframes als Player
            'consent' => true,            // YouTube/Vimeo hinter consent_kit
            'stills' => true,             // Standbilder ohne consent_kit vom eigenen Server
        ];
    }

    public function design(): array
    {
        // accent, accent-text, radius, border, focus, font, scale, fit (cover | contain)
        return ['accent' => '#0b5cad', 'radius' => '8px', 'focus' => '#ffbf00', 'fit' => 'contain'];
    }
}
```

Ungültige Werte werden ignoriert. Nicht festgelegte Werte bleiben auf den Backend-Seiten einstellbar.

## Gestaltung im eigenen Stylesheet

Die Variablen lassen sich auch direkt setzen, z. B. passend zum Design der Website:

```css
:root {
  --videojs-accent: #0b5cad;
  --videojs-radius: 8px;
  --videojs-focus: #ffbf00;
}
```

Die Datei der Design-Seite lädt später und gewinnt bei gleichen Variablen.

## Aufbau

Player, Erkennung der Quellen, Editor-Umwandlung und Gestaltung stecken im Kern `klxm/videojs_base`. Dieses AddOn liefert
die REDAXO-6-Seite: Ports für Assets, Medienpool (mit video_editor), Sprache und consent_kit, den Ausgabefilter, Modul und
Backend-Seiten (nur Komponenten des Cores). Neue Funktionen für alle Systeme gehören in den Kern.

## Lizenz

MIT. Video.js und die Anbieter-Elemente (YouTube, Vimeo, HLS) stehen unter ihren eigenen Lizenzen, siehe
`THIRD-PARTY-NOTICES.md` im Kern.
