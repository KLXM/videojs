<?php

namespace Klxm\Videojs\Port;

use Klxm\Videojs\Stills;
use Klxm\VideojsBase\Port\Stills as StillsPort;
use Override;

/** Stills of YouTube/Vimeo from the own server when consent_kit is not active (see Klxm\Videojs\Stills) */
final class RexStills implements StillsPort
{
    #[Override]
    public function still(string $service, string $videoId): ?string
    {
        return Stills::url($service, $videoId);
    }
}
