<?php

namespace Klxm\Videojs\Api;

use Klxm\Videojs\Stills;
use Override;
use Redaxo\Core\ApiFunction\ApiFunction;
use Redaxo\Core\ApiFunction\AsApiFunction;
use Redaxo\Core\ApiFunction\Result;
use Redaxo\Core\Http\Response;

/** Still of a YouTube/Vimeo video (index.php?rex-api-call=videojs_still&v=…&s=…) – signed addresses only, see Stills */
#[AsApiFunction('videojs_still')]
final class StillApi extends ApiFunction
{
    protected bool $published = true;
    protected bool $requiresCsrfProtection = false;

    #[Override]
    public function execute(): Result
    {
        $file = Stills::forRequest((string) ($_GET['v'] ?? ''), (string) ($_GET['s'] ?? ''));
        Response::cleanOutputBuffers();
        if (null === $file) {
            http_response_code(404);
            header('Content-Type: text/plain; charset=utf-8');
            header('Cache-Control: no-store');
            exit('Not found');
        }
        header('Content-Type: ' . Stills::mimeType($file));
        header('Cache-Control: public, max-age=604800');
        header('X-Content-Type-Options: nosniff');
        readfile($file);
        exit;
    }
}
