<?php

namespace Klxm\Videojs;

use Klxm\Videojs\Port\RexAssets;
use Klxm\Videojs\Port\RexConsent;
use Klxm\Videojs\Port\RexMedia;
use Klxm\Videojs\Port\RexStills;
use Klxm\Videojs\Port\RexTexts;
use Klxm\VideojsBase\Design;
use Klxm\VideojsBase\Player;
use Klxm\VideojsBase\Ports;
use Override;
use Redaxo\Core\Addon\Addon;
use Redaxo\Core\Addon\ExtensionPoint\AddonsBooted;
use Redaxo\Core\Backend\MainPage;
use Redaxo\Core\Backend\Page;
use Redaxo\Core\ClassDiscovery;
use Redaxo\Core\Core;
use Redaxo\Core\ExtensionPoint\Extension;
use Redaxo\Core\ExtensionPoint\ExtensionPoint;
use Redaxo\Core\Http\ExtensionPoint\ResponseOutputFilter;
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
        'stills' => true,
        'design' => [],
        'skin' => 'default',
    ];

    public const string PERM = 'videojs[]';

    /** Settings in code (#[AsVideojsSettings]): settings and design values that win over the backend */
    private static ?array $fixed = null;

    #[Override]
    public function boot(): void
    {
        Permission::register(self::PERM, I18n::msg('videojs_perm'));
        Ports::register(new RexAssets(), new RexMedia(), new RexTexts());
        // consent_kit: YouTube/Vimeo behind its placeholder – after all addons are booted, so the order does not matter.
        // Stills of YouTube/Vimeo: with consent_kit active it brings them (its poster), otherwise our own (Stills)
        Extension::register(AddonsBooted::class, function (): void {
            $consent = $this->setting('consent') && RexConsent::available();
            Ports::registerConsent($consent ? new RexConsent() : null);
            Ports::registerStills(!$consent && $this->setting('stills') ? new RexStills() : null);
        });
        Player::defaults(['skin' => (string) $this->setting('skin')]);
        Videojs::refreshCore();

        if (!Core::isBackend()) {
            // editor content → players, then stylesheet/module only on pages with a player (before consent_kit, which runs late)
            Extension::register(ResponseOutputFilter::class, static fn (ExtensionPoint $ep): string => Videojs::filter((string) $ep->subject));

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

    /** Setting: from code (#[AsVideojsSettings]), otherwise stored, otherwise the default (self::DEFAULTS) */
    public function setting(string $key): mixed
    {
        if ('design' === $key) {
            return $this->designValues();
        }
        $fixed = self::fixed()['settings'];

        return array_key_exists($key, $fixed) ? $fixed[$key] : $this->getConfig($key, self::DEFAULTS[$key] ?? null);
    }

    /** Design values: stored ones (design page), overridden by the ones from code */
    public function designValues(): array
    {
        return Design::clean(array_replace((array) $this->getConfig('design', []), self::fixed()['design']));
    }

    /** Keys of settings fixed in code (shown read-only in the backend) */
    public static function fixedSettings(): array
    {
        return self::fixed()['settings'];
    }

    /** Design values fixed in code (shown read-only on the design page) */
    public static function fixedDesign(): array
    {
        return self::fixed()['design'];
    }

    /** @return array{settings: array<string, mixed>, design: array<string, string>} */
    private static function fixed(): array
    {
        if (null !== self::$fixed) {
            return self::$fixed;
        }
        $settings = [];
        $design = [];
        foreach (array_keys(ClassDiscovery::getInstance()->discoverByAttribute(AsVideojsSettings::class, VideojsSettings::class)) as $class) {
            $c = new $class();
            $settings = array_replace($settings, $c->settings());
            $design = array_replace($design, $c->design());
        }
        // only known keys with the right type
        $clean = [];
        foreach (['rewrite_video', 'rewrite_iframes', 'consent', 'stills'] as $k) {
            if (array_key_exists($k, $settings)) {
                $clean[$k] = (bool) $settings[$k];
            }
        }
        if (isset($settings['skin'])) {
            $clean['skin'] = Design::skin((string) $settings['skin']);
        }

        return self::$fixed = ['settings' => $clean, 'design' => Design::clean($design)];
    }

    /** Public address of an own asset with a version from the file date */
    public function asset(string $file): string
    {
        $path = $this->getAssetsPath($file);

        return Videojs::absolute($this->getAssetsUrl($file)) . (is_file($path) ? '?v=' . substr(md5((string) filemtime($path)), 0, 8) : '');
    }
}
