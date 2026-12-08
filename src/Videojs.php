<?php

namespace Klxm\Videojs;

use Klxm\VideojsBase\Design;
use Klxm\VideojsBase\Embed;
use Klxm\VideojsBase\Head;
use Klxm\VideojsBase\Player;
use Klxm\VideojsBase\Ports;
use Redaxo\Core\Filesystem\Dir;
use ReflectionClass;

/**
 * REDAXO 6 side of the player: shortcut for modules and templates, output filter, design file, published bundle.
 *
 *     echo Videojs::player('film.mp4', 'Trailer')->html();
 *     echo Videojs::player('https://www.youtube.com/watch?v=…', 'Vortrag')->ratio('4/3')->html();
 */
final class Videojs
{
    /** Player for a media pool name, an address, YouTube or Vimeo (see Klxm\VideojsBase\Player) */
    public static function player(string $source, string $title = ''): Player
    {
        return Player::for($source)->title($title);
    }

    /**
     * Output filter of the website: <video controls> and <oembed> from editors → players (settings), then stylesheet,
     * design file and module before </head> – only on pages with a player.
     */
    public static function filter(string $html): string
    {
        $addon = VideojsAddon::instance();
        if (false !== stripos($html, '<oembed') || false !== stripos($html, '<video') || false !== stripos($html, '<iframe')) {
            $html = Embed::rewrite($html, ['video' => (bool) $addon->setting('rewrite_video'), 'iframes' => (bool) $addon->setting('rewrite_iframes')]);
        }

        return Head::inject($html, self::designUrl());
    }

    /** Tags for the page head (stylesheet, design file, module) – for templates that build their head themselves */
    public static function head(): string
    {
        return Head::tags(self::designUrl());
    }

    /**
     * Design as a file (strict CSP: no inline styles), written when the design page is saved; missing (new installation,
     * deleted assets) it is written again here. '' when nothing is set.
     */
    public static function designUrl(): string
    {
        $addon = VideojsAddon::instance();
        $values = $addon->designValues();
        if ([] === $values) {
            // values removed in code meanwhile: delete the old file once
            if ('' !== (string) $addon->getConfig('design_file', '')) {
                self::writeDesign();
            }

            return '';
        }
        // rewritten when the values change (design page or code) or the file is missing
        $name = (string) $addon->getConfig('design_file', '');
        if ('' === $name || self::designKey($values) !== $addon->getConfig('design_key') || !is_file($addon->getAssetsPath('design/' . $name))) {
            $name = (string) self::writeDesign();
        }

        return '' === $name ? '' : self::absolute($addon->getAssetsUrl('design/' . $name));
    }

    /** Writes the design file (Design::file of the core) for the current values and remembers its name */
    public static function writeDesign(): ?string
    {
        $addon = VideojsAddon::instance();
        $values = $addon->designValues();
        $name = Design::file($addon->getAssetsPath('design'), $values);
        $addon->setConfig(['design_file' => (string) $name, 'design_key' => self::designKey($values)]);

        return $name;
    }

    private static function designKey(array $values): string
    {
        ksort($values);

        return substr(md5((string) json_encode($values)), 0, 12);
    }

    /** Built files of the core (dist/) into the public assets of the addon */
    public static function publishCore(): void
    {
        $target = VideojsAddon::instance()->getAssetsPath('dist');
        Dir::delete($target);
        Dir::copy(self::coreDist(), $target);
    }

    /**
     * After an update of klxm/videojs_base (composer update) the public copy is outdated: copies keep the modification
     * time of their source, so a different time of videojs.js means a new core – one stat call per request.
     */
    public static function refreshCore(): void
    {
        $src = self::coreDist() . '/videojs.js';
        $dst = VideojsAddon::instance()->getAssetsPath('dist/videojs.js');
        if (!is_file($dst) || @filemtime($src) !== @filemtime($dst)) {
            self::publishCore();
        }
    }

    /** Version of the shared core (Ports::VERSION) */
    public static function coreVersion(): string
    {
        return Ports::VERSION;
    }

    /** Relative addresses („./assets/…“, from the backend „../assets/…“) as absolute paths, so they work on every page */
    public static function absolute(string $url): string
    {
        return (string) preg_replace('~^\.\.?/~', '/', $url);
    }

    private static function coreDist(): string
    {
        return dirname((string) new ReflectionClass(Ports::class)->getFileName(), 2) . '/dist';
    }
}
