<?php

namespace Klxm\Videojs;

/**
 * Base of the settings in code ({@see AsVideojsSettings}).
 *
 * settings(): skin ('default' | 'neutral'), rewrite_video, rewrite_iframes, consent (bool).
 * design(): the variables of Klxm\VideojsBase\Design::VARIABLES – accent, accent-text, radius, border, focus, font, scale
 * (and fit, as soon as the core knows it). Invalid values are ignored (Design::clean).
 */
abstract class VideojsSettings
{
    /** @return array<string, mixed> */
    public function settings(): array
    {
        return [];
    }

    /** @return array<string, string> */
    public function design(): array
    {
        return [];
    }
}
