<?php

/**
 * Settings: editor content on the website, consent for YouTube/Vimeo.
 */

use Klxm\Videojs\Backend\Ui;
use Klxm\Videojs\Port\RexConsent;
use Klxm\Videojs\VideojsAddon;
use Redaxo\Core\Http\Request;
use Redaxo\Core\Security\CsrfToken;
use Redaxo\Core\View\Message;

$addon = VideojsAddon::instance();
$csrf = CsrfToken::factory('videojs_settings');
$keys = ['rewrite_video', 'rewrite_iframes', 'consent'];
$fixed = VideojsAddon::fixedSettings();   // set in code (#[AsVideojsSettings]): read-only, never stored

if ('save' === Request::post('func', 'string', '')) {
    if (!$csrf->isValid()) {
        echo Message::error(Ui::t('videojs_csrf'));
    } else {
        $in = (array) Request::post('s', 'array', []);
        foreach (array_diff($keys, array_keys($fixed)) as $k) {
            $addon->setConfig($k, !empty($in[$k]));
        }
        echo Message::success(Ui::t('videojs_settings_saved'));
    }
}

$row = static fn (string $k): string => Ui::field(Ui::t('videojs_' . $k), Ui::check('s[' . $k . ']', (bool) $addon->setting($k), Ui::t('videojs_' . $k . '_option'), ['disabled' => array_key_exists($k, $fixed)]), '',
    ('consent' === $k ? Ui::t(RexConsent::available() ? 'videojs_consent_notice' : 'videojs_consent_missing') : Ui::t('videojs_' . $k . '_notice'))
    . (array_key_exists($k, $fixed) ? ' ' . Ui::t('videojs_fixed_in_code') : ''));

echo Ui::form($csrf, 'save',
    Ui::section(Ui::raw('videojs_fieldset_editor'), $row('rewrite_video') . $row('rewrite_iframes'))
    . Ui::section(Ui::raw('videojs_fieldset_privacy'), $row('consent'))
    . '<p>' . Ui::button(Ui::t('videojs_save'), 'primary') . '</p>');
