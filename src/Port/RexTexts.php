<?php

namespace Klxm\Videojs\Port;

use Klxm\VideojsBase\Port\Texts;
use Override;
use Redaxo\Core\Core;
use Redaxo\Core\Language\Language;
use Redaxo\Core\Translation\I18n;
use Throwable;

/** Language: on the website the one of the page („de“, „de_de“ → „de“), in the backend the one of the user */
final class RexTexts implements Texts
{
    #[Override]
    public function language(): string
    {
        try {
            $code = Core::isBackend() ? I18n::getLanguage() : Language::getCurrent()->code;
        } catch (Throwable) {
            $code = 'de';
        }

        return 1 === preg_match('~^([a-z]{2,3})~', strtolower((string) $code), $m) ? $m[1] : 'de';
    }
}
