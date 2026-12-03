<?php

namespace Klxm\Videojs\Port;

use Klxm\Videojs\Videojs;
use Klxm\Videojs\VideojsAddon;
use Klxm\VideojsBase\Port\Assets;
use Override;

/**
 * Bundle of the core, published to assets/addons/videojs/dist/ (Videojs::publishCore) – absolute paths (the module
 * loads its chunks relative to its own address), version from the file date.
 */
final class RexAssets implements Assets
{
    #[Override]
    public function url(string $file): string
    {
        return VideojsAddon::instance()->asset('dist/' . $file);
    }
}
