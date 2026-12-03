<?php

/**
 * Help (short): module, code for templates and modules, editors (TipTap, <video>, <oembed>), media pool and
 * video_editor, consent, design. Texts from the lang files, code examples as <pre><code>.
 */

use Klxm\Videojs\Backend\Ui;
use Klxm\Videojs\Videojs;
use Redaxo\Core\Filesystem\Url;

use function Redaxo\Core\View\escape;

$code = static fn (string $c): string => '<pre><code>' . escape($c) . '</code></pre>';
$p = static fn (string $key, string ...$args): string => '<p>' . Ui::raw($key, ...array_map(escape(...), $args)) . '</p>';

echo Ui::section(Ui::raw('videojs_help_start'), $p('videojs_help_start_1') . $p('videojs_help_start_2', Url::backendPage('videojs/design')));

echo Ui::section(Ui::raw('videojs_help_code'), $p('videojs_help_code_1')
    . $code("<?= \\Klxm\\Videojs\\Videojs::player('film.mp4', 'Trailer')->html() ?>\n"
        . "<?= \\Klxm\\Videojs\\Videojs::player('https://www.youtube.com/watch?v=…', 'Vortrag')->ratio('4/3')->html() ?>\n"
        . "<?= \\Klxm\\Videojs\\Videojs::player('podcast.mp3', 'Folge 1')->html() ?>")
    . $p('videojs_help_code_2')
    . $code("Videojs::player('film.mp4')\n    ->poster('standbild.jpg')\n    ->captions('film.de.vtt', 'de', 'Deutsch', true)\n    ->chapters('film.chapters.de.vtt', 'de')\n    ->thumbnails('film.thumbnails.vtt')\n    ->skin('neutral')\n    ->ambient();   // stumme Schleife ohne Bedienung")
    . $p('videojs_help_code_3'));

echo Ui::section(Ui::raw('videojs_help_config'), $p('videojs_help_config_1')
    . $code("use Klxm\\Videojs\\AsVideojsSettings;\nuse Klxm\\Videojs\\VideojsSettings;\n\n#[AsVideojsSettings]\nfinal class Player extends VideojsSettings\n{\n    public function settings(): array\n    {\n        return ['skin' => 'neutral', 'rewrite_iframes' => true, 'consent' => true];\n    }\n\n    public function design(): array\n    {\n        return ['accent' => '#0b5cad', 'radius' => '8px', 'focus' => '#ffbf00', 'scale' => '18px'];\n    }\n}"));
echo Ui::section(Ui::raw('videojs_help_editors'), $p('videojs_help_editors_1') . $p('videojs_help_editors_2'));
echo Ui::section(Ui::raw('videojs_help_media'), $p('videojs_help_media_1') . $p('videojs_help_media_2'));
echo Ui::section(Ui::raw('videojs_help_privacy'), $p('videojs_help_privacy_1') . $p('videojs_help_privacy_2'));
echo Ui::section(Ui::raw('videojs_help_core'), $p('videojs_help_core_1', Videojs::coreVersion()));
