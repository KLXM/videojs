# Video.js for REDAXO 6

[Deutsch](README.md)

Video and audio player for REDAXO 6 with [Video.js 10](https://videojs.org), on the shared core
[klxm/videojs_base](https://github.com/KLXM/videojs_base). The same core is used by REDAXO 5
([FriendsOfREDAXO/videojs](https://github.com/FriendsOfREDAXO/videojs)) and KLXM Studio. **Compatible with fluid:** the
element “Video & Audio” of fluid plus plays with it, colours and corners come from the kit. Works without fluid as well.

| Video in fluid plus | Audio with cover |
|---|---|
| ![Video](docs/screenshots/fluid-video.png) | ![Audio](docs/screenshots/fluid-audio.png) |

## Features

- **Media pool files:** video, audio and HLS (`.m3u8`), YouTube and Vimeo by address, all with the same controls.
- **With [video_editor](https://github.com/KLXM/video_editor):** web versions (small MP4 for phones, WebM), the chosen still
  (otherwise a frame of the video), subtitles and chapters are added automatically.
- **Privacy:** YouTube and Vimeo never load before a click. With [consent_kit](https://github.com/KLXM/consent_kit) they sit
  behind its 2-click placeholder, the still comes from the own server. Without consent_kit videojs fetches the still once
  to the server itself and serves it from the own domain (can be switched off).
  Unlisted Vimeo videos (`vimeo.com/ID/HASH`) get no still, since fetching it would need the hash.
- **Accessible:** a title on every player, subtitles and chapters as `<track>`, keyboard controls in the language of the
  page. Videos with sound never start by themselves.
- **CSP:** no inline code in the markup. The design is a CSS file of its own. Stylesheet, design and script load only on
  pages with a player.
- **Design page:** presets, look (frosted glass or neutral), accent colour, corners, border, focus ring, font and size of
  the controls, with live preview and CSS to copy.
- **Editors:** YouTube/Vimeo from [TipTap](https://github.com/KLXM/tiptap) play in the player. `<video controls>` and
  `<oembed>` from other editors become players on the website. Background videos without controls stay unchanged.
- **Module** “Video or audio (Video.js)” for sites without fluid.

## Installation

```bash
composer require klxm/videojs:^1.0@beta
php bin/console migrate
```

## In templates and modules

```php
<?= \Klxm\Videojs\Videojs::player('film.mp4', 'Trailer')->html() ?>
<?= \Klxm\Videojs\Videojs::player('https://www.youtube.com/watch?v=…', 'Talk')->ratio('4/3')->html() ?>
```

More options: `poster()`, `captions()`, `subtitles()`, `chapters()`, `thumbnails()`, `skin('neutral')`, `ambient()` (silent
loop). Stylesheet and script are added before `</head>` by an output filter, only on pages with a player;
`Videojs::head()` returns the tags for templates that build their head themselves.

**Without video_editor**, files with the same name are used: `film.webm`, `film.jpg`/`.webp`/`.png` (still),
`film.de.vtt` (subtitles), `film.chapters.de.vtt` (chapters).

## Configuration in code

As with the other addons, settings and design can be set in a class of the project or of an addon. These values always
apply, the pages **Design** and **Settings** show them read-only:

```php
#[\Klxm\Videojs\AsVideojsSettings]
final class Player extends \Klxm\Videojs\VideojsSettings
{
    public function settings(): array
    {
        return ['skin' => 'neutral', 'rewrite_video' => true, 'rewrite_iframes' => false, 'consent' => true, 'stills' => true];
    }

    public function design(): array
    {
        // accent, accent-text, radius, border, focus, font, scale, fit (cover | contain)
        return ['accent' => '#0b5cad', 'radius' => '8px', 'fit' => 'contain'];
    }
}
```

## Design in your own stylesheet

```css
:root {
  --videojs-accent: #0b5cad;
  --videojs-radius: 8px;
  --videojs-focus: #ffbf00;
}
```

## Structure

Player, source detection, editor conversion and design live in the core `klxm/videojs_base`. This addon provides the
REDAXO 6 side: ports for assets, media pool (with video_editor), language and consent_kit, the output filter, module and
backend pages (core components only).

## Licence

MIT. Video.js and the provider elements (YouTube, Vimeo, HLS) are under their own licences, see `THIRD-PARTY-NOTICES.md`
in the core.
