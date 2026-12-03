<?php

namespace Klxm\Videojs\Port;

use Klxm\ConsentKitBase\Consent as ConsentKit;
use Klxm\ConsentKitBase\Ports as ConsentPorts;
use Klxm\ConsentKitBase\Thumbnail;
use Klxm\VideojsBase\Port\Consent;
use Override;
use Redaxo\Core\Addon\Addon;

/**
 * consent_kit: player in its 2-click placeholder, still of YouTube/Vimeo through the own server (consent_kit
 * setting „video_poster“, Thumbnail of consent_kit_base).
 */
final class RexConsent implements Consent
{
    /** consent_kit installed and switched on */
    public static function available(): bool
    {
        return Addon::exists('consent_kit') && class_exists(ConsentKit::class) && ConsentKit::enabled();
    }

    #[Override]
    public function wrap(string $service, string $html, array $options = []): string
    {
        $wrapped = ConsentKit::embed($service, $html, $options);

        // consent_kit switched off meanwhile: the player itself (it loads nothing before „play“)
        return '' !== $wrapped ? $wrapped : $html;
    }

    #[Override]
    public function poster(string $service, string $videoId): ?string
    {
        if (!ConsentPorts::hasThumbnails() || empty(ConsentKit::settings()['video_poster'])) {
            return null;
        }

        return Thumbnail::url($service, $videoId);
    }
}
