<?php

namespace Klxm\Videojs;

use Klxm\Videojs\Port\RexAssets;
use Klxm\Videojs\Port\RexConsent;
use Klxm\Videojs\Port\RexMedia;
use Klxm\Videojs\Port\RexTexts;
use Klxm\VideojsBase\Player;
use Klxm\VideojsBase\Ports;
use Override;
use Redaxo\Core\Addon\Addon;
use Redaxo\Core\Backend\MainPage;
use Redaxo\Core\Backend\Page;
use Redaxo\Core\Core;
use Redaxo\Core\ExtensionPoint\Extension;
use Redaxo\Core\ExtensionPoint\ExtensionPoint;
use Redaxo\Core\Http\Request;
use Redaxo\Core\Security\Permission;
use Redaxo\Core\Translation\I18n;
use Redaxo\Core\View\Asset;

/**
 * Video.js for REDAXO 6 – the REDAXO side of the shared core klxm/videojs_base (also used by REDAXO 5 and KLXM Studio):
 * ports for assets, media pool (with video_editor), language and consent_kit, output filter, design page.
 */
final class VideojsAddon extends Addon
{
    /** Defaults of the settings (config keys) */
    public const array DEFAULTS = [
        'rewrite_video' => true,
        'rewrite_iframes' => false,
        'consent' => true,
        'design' => [],
        'skin' => 'default',
    ];

    public const string PERM = 'videojs[]';

    #[Override]
    public function boot(): void
    {
        Permission::register(self::PERM, I18n::msg('videojs_perm'));
        Ports::register(new RexAssets(), new RexMedia(), new RexTexts());
        // consent_kit: YouTube/Vimeo behind its placeholder – after all addons are booted, so the order does not matter
        Extension::register('PACKAGES_INCLUDED', function (): void {
            Ports::registerConsent($this->setting('consent') && RexConsent::available() ? new RexConsent() : null);
        });
        Player::defaults(['skin' => (string) $this->setting('skin')]);
        Videojs::refreshCore();

        if (!Core::isBackend()) {
            // editor content → players, then stylesheet/module only on pages with a player (before consent_kit, which runs late)
            Extension::register('OUTPUT_FILTER', static fn (ExtensionPoint $ep): string => Videojs::filter((string) $ep->subject));

            return;
        }

        // design page: preview with the real player, live variables (design.js)
        if ('videojs/design' === Request::get('page', 'string', '')) {
            Asset::addCssFile(Ports::assets()->url('videojs.css'));
            Asset::addJsFile(Ports::assets()->url('videojs.js'), [Asset::JS_MODULE => true]);
            Asset::addJsFile($this->asset('design.js'), [Asset::JS_MODULE => true]);
        }
    }

    #[Override]
    public function install(): void
    {
        Videojs::publishCore();
    }

    #[Override]
    public function getPages(): iterable
    {
        $main = new MainPage('addons', 'videojs', I18n::msg('videojs_title'));
        $main->setIcon('rex-icon fa-solid fa-circle-play');
        $main->setRequiredPermissions(self::PERM);
        foreach (['design' => 'fa-paintbrush', 'settings' => 'fa-sliders', 'help' => 'fa-book'] as $p => $icon) {
            $page = new Page($p, I18n::msg('videojs_page_' . $p))->setIcon('rex-icon fa-solid ' . $icon);
            if ('help' === $p) {
                $page->setItemAttr('data-align', 'end');
            }
            $main->addSubpage($page);
        }

        yield $main;
    }

    /** Setting with its default (self::DEFAULTS) */
    public function setting(string $key): mixed
    {
        return $this->getConfig($key, self::DEFAULTS[$key] ?? null);
    }

    /** Public address of an own asset with a version from the file date */
    public function asset(string $file): string
    {
        $path = $this->getAssetsPath($file);

        return Videojs::absolute($this->getAssetsUrl($file)) . (is_file($path) ? '?v=' . substr(md5((string) filemtime($path)), 0, 8) : '');
    }
}
