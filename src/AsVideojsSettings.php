<?php

namespace Klxm\Videojs;

use Attribute;

/**
 * Settings and design of the players in code – on a class extending {@see VideojsSettings}. Values set here win over
 * the backend pages, which show them read-only.
 *
 *     #[AsVideojsSettings]
 *     final class Player extends VideojsSettings
 *     {
 *         public function settings(): array { return ['skin' => 'neutral', 'rewrite_iframes' => true]; }
 *         public function design(): array { return ['accent' => '#0b5cad', 'radius' => '8px', 'focus' => '#ffbf00']; }
 *     }
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class AsVideojsSettings {}
