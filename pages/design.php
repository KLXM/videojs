<?php

/**
 * Design of the players („Theme Builder“): skin and the --videojs-* variables of the core (Design::VARIABLES), presets,
 * live preview with the real player (first video and audio of the media pool), CSS for own stylesheets. Saved values
 * are written as a file (Design::file, no inline styles – CSP) and linked only on pages with a player.
 * assets/design.js (loaded by VideojsAddon::boot only here): colour pickers, presets, live variables via CSSOM.
 */

use Klxm\Videojs\Backend\Ui;
use Klxm\Videojs\Videojs;
use Klxm\Videojs\VideojsAddon;
use Klxm\VideojsBase\Design;
use Klxm\VideojsBase\Player;
use Redaxo\Core\Database\Sql;
use Redaxo\Core\Http\Request;
use Redaxo\Core\Security\CsrfToken;
use Redaxo\Core\View\Message;

use function Redaxo\Core\View\escape;

$addon = VideojsAddon::instance();
$csrf = CsrfToken::factory('videojs_design');
// fixed in code (#[AsVideojsSettings]): read-only here, never stored
$fixedDesign = VideojsAddon::fixedDesign();
$skinFixed = array_key_exists('skin', VideojsAddon::fixedSettings());

/** Presets: name => [skin, values] – a starting point, every value can be changed afterwards */
$presets = [
    'standard' => ['default', []],
    'flat' => ['neutral', ['radius' => '0px']],
    'round' => ['default', ['radius' => '1.5rem']],
    'large' => ['neutral', ['scale' => '19px', 'focus' => '#ffbf00']],
    'contrast' => ['neutral', ['accent' => '#ffd400', 'accent-text' => '#000000', 'focus' => '#ffd400', 'border' => '#ffffff', 'radius' => '0px', 'scale' => '18px']],
];

$func = Request::post('func', 'string', '');
if ('' !== $func) {
    if (!$csrf->isValid()) {
        echo Message::error(Ui::t('videojs_csrf'));
    } elseif ('reset' === $func) {
        $addon->setConfig('design', []);
        $addon->setConfig('skin', 'default');
        Videojs::writeDesign();
        echo Message::success(Ui::t('videojs_design_reset_done'));
    } elseif ('save' === $func) {
        $posted = array_diff_key((array) Request::post('vars', 'array', []), $fixedDesign);
        $clean = Design::clean($posted);
        $addon->setConfig('design', $clean);
        if (!$skinFixed) {
            $addon->setConfig('skin', Design::skin(Request::post('skin', 'string', 'default')));
        }
        Videojs::writeDesign();
        Player::defaults(['skin' => (string) $addon->setting('skin')]);
        $rejected = array_diff(array_keys(array_filter($posted, static fn ($v): bool => '' !== trim((string) $v))), array_keys($clean));
        echo [] === $rejected
            ? Message::success(Ui::t('videojs_design_saved'))
            : Message::warning(Ui::t('videojs_design_invalid', implode(', ', array_map(static fn ($n): string => Ui::raw('videojs_var_' . str_replace('-', '_', (string) $n)), $rejected))));
    }
}

$values = $addon->designValues();
$skin = Design::skin((string) $addon->setting('skin'));

// presets: buttons, values as JSON in data attributes (design.js fills the fields)
$presetButtons = '<div class="rex-button-group" role="group" aria-label="' . Ui::t('videojs_design_presets') . '">';
foreach ($presets as $name => [$pSkin, $pValues]) {
    $presetButtons .= '<button type="button" class="rex-button" data-size="sm"' . Ui::attrs(['data-videojs-preset' => (string) json_encode(['skin' => $pSkin, 'vars' => $pValues])]) . '>' . Ui::t('videojs_preset_' . $name) . '</button>';
}
$presetButtons .= '</div>';

$skins = '';
foreach (Design::SKINS as $s) {
    $skins .= Ui::radio('skin', $s, $s === $skin, '<strong>' . Ui::t('videojs_skin_' . $s) . '</strong> – ' . Ui::t('videojs_skin_' . $s . '_help'), ['data-videojs-skin' => true, 'disabled' => $skinFixed]);
}
if ($skinFixed) {
    $skins .= '<p class="rex-field-note">' . Ui::t('videojs_fixed_in_code') . '</p>';
}

$fields = '';
foreach (Design::VARIABLES as $name => [$type, $default]) {
    $key = str_replace('-', '_', $name);
    $id = 'videojs-var-' . $name;
    $value = (string) ($values[$name] ?? '');
    $isFixed = isset($fixedDesign[$name]);
    $input = Ui::input('vars[' . $name . ']', $value, $id, ['placeholder' => '' !== $default ? $default : Ui::raw('videojs_design_default'),
        'data-videojs-var' => '--videojs-' . $name, 'data-type' => $type, 'data-fixed' => $isFixed, 'spellcheck' => 'false', 'autocomplete' => 'off', 'disabled' => $isFixed]);
    if ('keyword' === $type) {
        // choice from Design::KEYWORDS (e.g. fit: cover | contain), empty = default of Video.js
        $options = ['' => Ui::raw('videojs_design_default') . ('' !== $default ? ' (' . $default . ')' : '')];
        foreach (Design::KEYWORDS[$name] ?? [] as $k) {
            $options[$k] = $k;
        }
        $input = Ui::select('vars[' . $name . ']', $options, $value, $id, ['data-videojs-var' => '--videojs-' . $name, 'data-type' => $type, 'disabled' => $isFixed]);
    } elseif ('color' === $type) {
        // design.js shows a colour picker next to the text field (without JavaScript the text field alone)
        $input = '<div class="rex-input-group"><span class="rex-input-group-text"><input type="color"' . Ui::attrs(['value' => 1 === preg_match('~^#[0-9a-f]{6}$~i', $value) ? $value : '#ffffff',
            'aria-label' => Ui::raw('videojs_var_' . $key), 'tabindex' => '-1', 'data-videojs-swatch' => $id, 'disabled' => $isFixed]) . '></span>' . $input . '</div>';
    }
    $fields .= Ui::field(Ui::t('videojs_var_' . $key), $input, $id, Ui::t('videojs_var_' . $key . '_help') . ($isFixed ? ' ' . Ui::t('videojs_fixed_in_code') : ''));
}

$form = Ui::form($csrf, 'save',
    Ui::section(Ui::raw('videojs_design_presets'), '<p class="rex-field-note">' . Ui::t('videojs_design_presets_note') . '</p>' . $presetButtons)
    . Ui::section(Ui::raw('videojs_design_skin'), $skins)
    . Ui::section(Ui::raw('videojs_design_variables'), $fields)
    . '<p>' . Ui::button(Ui::t('videojs_save'), 'primary') . '</p>', ['novalidate' => true, 'data-videojs-design' => true])
    . Ui::form($csrf, 'reset', '<p>' . Ui::button(Ui::t('videojs_design_reset'), '', ['data-confirm' => Ui::raw('videojs_design_reset_confirm')]) . '</p>');

// preview: newest video and audio of the media pool, one set per skin (design.js shows the chosen one)
$pick = static function (string $pattern): ?string {
    $rows = Sql::factory()->getArray('SELECT filename FROM rex_media WHERE filetype LIKE ? ORDER BY updatedate DESC LIMIT 1', [$pattern]);

    return isset($rows[0]['filename']) ? (string) $rows[0]['filename'] : null;
};
$video = $pick('video/%');
$audio = $pick('audio/%');
$stage = '';
foreach (Design::SKINS as $s) {
    $set = (null !== $video ? Player::for($video)->skin($s)->html() : '') . (null !== $audio ? Player::for($audio)->skin($s)->html() : '');
    $stage .= '<div class="videojs-preview-set"' . Ui::attrs(['data-videojs-set' => $s, 'hidden' => $s !== $skin]) . '>' . $set . '</div>';
}
$toolbar = '<div class="rex-button-group" data-size="sm" role="group" aria-label="' . Ui::t('videojs_design_background') . '">'
    . '<button type="button" class="rex-button" data-size="sm" data-videojs-bg="light" aria-pressed="true">' . Ui::t('videojs_design_bg_light') . '</button>'
    . '<button type="button" class="rex-button" data-size="sm" data-videojs-bg="dark" aria-pressed="false">' . Ui::t('videojs_design_bg_dark') . '</button></div>';
$preview = null === $video && null === $audio
    ? '<p class="rex-field-note">' . Ui::t('videojs_design_no_media') . '</p>'
    : '<div data-videojs-stage>' . $stage . '</div>';

if ([] !== $fixedDesign || $skinFixed) {
    echo Message::info(Ui::t('videojs_fixed_info', implode(', ', array_merge($skinFixed ? ['skin'] : [], array_keys($fixedDesign)))));
}
$css = Design::css($values);
$file = (string) $addon->getConfig('design_file', '');
$export = '<p class="rex-field-note">' . Ui::t('videojs_design_css_help') . ('' !== $file ? ' <code>' . escape(Videojs::absolute($addon->getAssetsUrl('design/' . $file))) . '</code>' : '') . '</p>'
    . '<pre><code data-videojs-css>' . escape('' !== $css ? $css : ':root{}') . '</code></pre>';

// core grid: form and preview side by side from the breakpoint xl on, stacked below
echo '<div class="rex-grid"><div data-span="12 xl:6">' . $form . '</div><div data-span="12 xl:6">'
    . Ui::section(Ui::raw('videojs_design_preview'), $preview, options: $toolbar)
    . Ui::section(Ui::raw('videojs_design_css'), $export, true, true) . '</div></div>';
