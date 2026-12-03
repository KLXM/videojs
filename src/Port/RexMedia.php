<?php

namespace Klxm\Videojs\Port;

use Klxm\Videojs\Videojs;
use Klxm\VideoEditor\VideoEditor;
use Klxm\VideojsBase\Port\Media;
use Klxm\VideojsBase\Source;
use Override;
use Redaxo\Core\Filesystem\Path;
use Redaxo\Core\Language\Language;
use Redaxo\Core\MediaPool\Media as PoolMedia;

/**
 * Media pool of REDAXO 6. With the addon video_editor its web versions (small MP4 for phones, WebM), the chosen still
 * (otherwise a frame via ffmpeg) and the linked subtitles/chapters are taken over. Without it, files with the same
 * name are used: film.webm, film.jpg/.webp/.png (still), film.de.vtt (subtitles), film.chapters.de.vtt (chapters).
 */
final class RexMedia implements Media
{
    private const array POSTER = ['webp', 'jpg', 'jpeg', 'png', 'avif'];

    #[Override]
    public function resolve(string $name): ?array
    {
        $media = PoolMedia::get($name);
        $detected = Source::detect($name);
        if (null === $media || null === $detected) {
            return null;
        }
        $out = class_exists(VideoEditor::class) && str_starts_with((string) $media->type, 'video/')
            ? self::fromVideoEditor($media)
            : self::fromNames($media, $detected);
        $out['title'] = trim($media->title);
        if ((int) $media->width > 0 && (int) $media->height > 0) {
            $out += ['width' => (int) $media->width, 'height' => (int) $media->height];
        }

        return $out;
    }

    #[Override]
    public function url(string $name): ?string
    {
        $media = '' !== $name ? PoolMedia::get($name) : null;
        if (null === $media) {
            return null;
        }
        // subtitles via video_editor as cleaned WebVTT (also SRT)
        if (class_exists(VideoEditor::class) && in_array(strtolower($media->getExtension()), ['vtt', 'srt'], true)) {
            return VideoEditor::trackUrl($name) ?? self::versioned($media);
        }

        return self::versioned($media);
    }

    /** @return array{sources: list<array{url: string, type: string, media?: string}>, poster?: string, tracks?: list<array>} */
    private static function fromVideoEditor(PoolMedia $media): array
    {
        $sources = [];
        foreach (VideoEditor::sources($media->fileName) as $s) {
            $sources[] = ['url' => Videojs::absolute($s['url']), 'type' => $s['type']] + ('' !== $s['media'] ? ['media' => $s['media']] : []);
        }
        $out = ['sources' => [] !== $sources ? $sources : [['url' => self::versioned($media), 'type' => (string) $media->type]]];
        $poster = VideoEditor::poster($media->fileName);
        $posterUrl = null !== $poster ? self::versioned($poster) : (string) VideoEditor::frameUrl($media->fileName);
        if ('' !== $posterUrl) {
            $out['poster'] = Videojs::absolute($posterUrl);
        }
        $tracks = [];
        foreach (VideoEditor::tracks($media->fileName) as $t) {
            $tracks[] = ['src' => Videojs::absolute($t['url']), 'kind' => in_array($t['kind'], ['captions', 'subtitles', 'chapters'], true) ? $t['kind'] : 'subtitles',
                'srclang' => $t['lang'], 'label' => '' !== $t['label'] ? $t['label'] : self::languageName($t['lang'])];
        }
        if ([] !== $tracks) {
            $out['tracks'] = $tracks;
        }

        return $out;
    }

    /**
     * @param array{kind: string, type: string} $detected
     * @return array{sources: list<array{url: string, type: string, media?: string}>, poster?: string, tracks?: list<array>}
     */
    private static function fromNames(PoolMedia $media, array $detected): array
    {
        $name = $media->fileName;
        $base = pathinfo($name, PATHINFO_FILENAME);
        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $sources = [];
        if (Source::FILE === $detected['kind'] && 'webm' !== $extension && null !== ($webm = PoolMedia::get($base . '.webm'))) {
            $sources[] = ['url' => self::versioned($webm), 'type' => 'video/webm'];
        }
        $sources[] = ['url' => self::versioned($media), 'type' => $detected['type']];
        $out = ['sources' => $sources];

        foreach (self::POSTER as $ext) {
            if (null !== ($poster = PoolMedia::get($base . '.' . $ext))) {
                $out['poster'] = self::versioned($poster);
                break;
            }
        }
        $tracks = [];
        foreach (Language::getAll() as $language) {
            $lang = strtolower(substr($language->code, 0, 2));
            if (null !== ($vtt = PoolMedia::get($base . '.' . $lang . '.vtt'))) {
                $tracks[] = ['src' => self::versioned($vtt), 'kind' => 'subtitles', 'srclang' => $lang, 'label' => self::languageName($lang)];
            }
            if (null !== ($vtt = PoolMedia::get($base . '.chapters.' . $lang . '.vtt'))) {
                $tracks[] = ['src' => self::versioned($vtt), 'kind' => 'chapters', 'srclang' => $lang, 'label' => self::languageName($lang)];
            }
        }
        if ([] !== $tracks) {
            $out['tracks'] = $tracks;
        }

        return $out;
    }

    /** Address with a version from the file date: a replaced file gets a new address (Safari caches videos stubbornly) */
    private static function versioned(PoolMedia $media): string
    {
        $file = Path::media($media->fileName);

        return Videojs::absolute($media->getUrl()) . (is_file($file) ? '?v=' . substr(md5((string) filemtime($file)), 0, 8) : '');
    }

    private static function languageName(string $code): string
    {
        foreach (Language::getAll() as $language) {
            if (strtolower(substr($language->code, 0, 2)) === strtolower(substr($code, 0, 2))) {
                return $language->name;
            }
        }
        $names = ['de' => 'Deutsch', 'en' => 'English', 'fr' => 'Français', 'es' => 'Español', 'it' => 'Italiano', 'nl' => 'Nederlands', 'pl' => 'Polski', 'tr' => 'Türkçe', 'uk' => 'Українська', 'ar' => 'العربية'];

        return $names[strtolower(substr($code, 0, 2))] ?? strtoupper($code);
    }
}
