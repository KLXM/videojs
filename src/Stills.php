<?php

namespace Klxm\Videojs;

use Redaxo\Core\Core;
use Redaxo\Core\Filesystem\Url;
use Throwable;

use function in_array;
use function strlen;

use const IMAGETYPE_JPEG;
use const IMAGETYPE_PNG;
use const IMAGETYPE_WEBP;

/**
 * Stills of YouTube/Vimeo without consent_kit (port Klxm\VideojsBase\Port\Stills): fetched once on the server and stored
 * in the addon's assets (stills/), served from the own domain – the visitor's browser never asks the provider.
 * Not on the page request: until the file exists, the poster is a signed address of the endpoint (Api\StillApi), which
 * fetches it. Failures are remembered for a day (*.fail), so a missing video is not asked again on every request.
 */
final class Stills
{
    private const int RETRY_AFTER = 86400;
    private const int MAX_BYTES = 2_000_000;

    /** Address of the still: the stored file, otherwise the signed endpoint; null for invalid ids or after a recent failure */
    public static function url(string $service, string $id): ?string
    {
        if (!self::valid($service, $id)) {
            return null;
        }
        $file = self::file($service, $id);
        if (is_file($file)) {
            return Videojs::absolute(VideojsAddon::instance()->getAssetsUrl('stills/' . basename($file))) . '?v=' . filemtime($file);
        }
        if (self::failedRecently($file)) {
            return null;
        }
        $key = $service . ':' . $id;

        return Videojs::absolute(Url::frontendController(['rex-api-call' => 'videojs_still', 'v' => $key, 's' => self::sign($key)]));
    }

    /** Path of the still for a signed key (fetches it if needed), null if invalid, unsigned or not available */
    public static function forRequest(string $key, string $signature): ?string
    {
        $parts = explode(':', $key, 2);
        if (2 !== count($parts) || !hash_equals(self::sign($key), $signature)) {
            return null;
        }

        return self::fetch($parts[0], $parts[1]);
    }

    /** Fetch the still (if not there yet); path of the file or null */
    public static function fetch(string $service, string $id): ?string
    {
        if (!self::valid($service, $id)) {
            return null;
        }
        $file = self::file($service, $id);
        if (is_file($file)) {
            return $file;
        }
        if (self::failedRecently($file)) {
            return null;
        }
        $data = null;
        if ('youtube' === $service) {
            foreach (['maxresdefault', 'sddefault', 'hqdefault'] as $size) {
                $data = self::image(self::download('https://i.ytimg.com/vi/' . $id . '/' . $size . '.jpg'));
                // maxres is missing for older videos; YouTube then sends a grey 120×90 image
                if (null !== $data && (getimagesizefromstring($data)[0] ?? 0) > 200) {
                    break;
                }
                $data = null;
            }
        } else {
            $json = self::download('https://vimeo.com/api/oembed.json?width=1280&url=' . rawurlencode('https://vimeo.com/' . $id));
            $thumb = null !== $json ? (string) (json_decode($json, true)['thumbnail_url'] ?? '') : '';
            if (1 === preg_match('~^https://i\.vimeocdn\.com/~', $thumb)) {
                $data = self::image(self::download($thumb));
            }
        }
        if (!is_dir(dirname($file))) {
            @mkdir(dirname($file), 0o775, true);
        }
        if (null === $data) {
            @touch($file . '.fail');

            return null;
        }
        // atomic: a parallel request never serves a half-written file
        $tmp = $file . '.' . bin2hex(random_bytes(4)) . '.tmp';
        if (false === file_put_contents($tmp, $data) || !rename($tmp, $file)) {
            @unlink($tmp);

            return null;
        }
        @unlink($file . '.fail');

        return $file;
    }

    /** Media type of a stored still (the providers send JPEG; WebP or PNG are kept as they come) */
    public static function mimeType(string $file): string
    {
        return match (@getimagesize($file)[2] ?? null) {
            IMAGETYPE_WEBP => 'image/webp',
            IMAGETYPE_PNG => 'image/png',
            default => 'image/jpeg',
        };
    }

    /** Delete all stored stills (and remembered failures) */
    public static function clear(): void
    {
        foreach (glob(VideojsAddon::instance()->getAssetsPath('stills/') . '{youtube,vimeo}-*', GLOB_BRACE) ?: [] as $f) {
            @unlink($f);
        }
    }

    /** Strict ids – they become file names */
    private static function valid(string $service, string $id): bool
    {
        return ('youtube' === $service && 1 === preg_match('~^[\w-]{11}$~', $id))
            || ('vimeo' === $service && 1 === preg_match('~^\d{5,12}$~', $id));
    }

    private static function file(string $service, string $id): string
    {
        return VideojsAddon::instance()->getAssetsPath('stills/') . $service . '-' . $id . '.jpg';
    }

    private static function failedRecently(string $file): bool
    {
        return is_file($file . '.fail') && time() - (int) filemtime($file . '.fail') < self::RETRY_AFTER;
    }

    private static function sign(string $key): string
    {
        $addon = VideojsAddon::instance();
        $secret = (string) $addon->getConfig('secret', '');
        if (strlen($secret) < 32) {
            $secret = bin2hex(random_bytes(32));
            $addon->setConfig('secret', $secret);
        }

        return substr(hash_hmac('sha256', $key, $secret), 0, 16);
    }

    private static function download(string $url): ?string
    {
        try {
            $response = Core::getHttpClient()->request('GET', $url, ['timeout' => 5, 'max_duration' => 8, 'headers' => ['User-Agent' => 'REDAXO videojs', 'Accept' => 'image/jpeg, image/*;q=0.5, application/json;q=0.5']]);

            return 200 === $response->getStatusCode() ? $response->getContent() : null;
        } catch (Throwable) {
            return null;
        }
    }

    /** Only JPEG, WebP or PNG up to 2 MB */
    private static function image(?string $body): ?string
    {
        if (null === $body || '' === $body || strlen($body) > self::MAX_BYTES) {
            return null;
        }
        $info = @getimagesizefromstring($body);

        return false !== $info && in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_WEBP, IMAGETYPE_PNG], true) ? $body : null;
    }
}
