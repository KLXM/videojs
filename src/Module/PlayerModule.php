<?php

namespace Klxm\Videojs\Module;

use Klxm\VideojsBase\Player;
use Override;
use Redaxo\Core\Content\AsModule;
use Redaxo\Core\Content\Module;
use Redaxo\Core\Form\Field\Checkbox;
use Redaxo\Core\Form\Field\Choice;
use Redaxo\Core\Form\Field\MediaPicker;
use Redaxo\Core\Form\Field\Text;
use Redaxo\Core\Form\Field\Url;
use Redaxo\Core\MediaPool\Media;
use Redaxo\Core\Translation\Translatable;

use function Redaxo\Core\View\escape;

/**
 * „Video oder Audio (Video.js)“: file from the media pool (web versions, still and subtitles from video_editor) or an
 * address (YouTube, Vimeo, MP4, HLS). YouTube/Vimeo wait for consent when consent_kit is installed.
 */
#[AsModule('videojs_player', new Translatable('videojs_module'))]
final class PlayerModule extends Module
{
    #[Text(new Translatable('videojs_module_title'), note: new Translatable('videojs_module_title_note'), maxLength: 160)]
    public string $title = '';

    #[MediaPicker(new Translatable('videojs_module_file'), note: new Translatable('videojs_module_file_note'),
        types: ['mp4', 'm4v', 'webm', 'mov', 'ogv', 'mp3', 'm4a', 'aac', 'ogg', 'oga', 'opus', 'wav', 'flac', 'm3u8'])]
    public ?Media $file = null;

    #[Url(new Translatable('videojs_module_url'), note: new Translatable('videojs_module_url_note'))]
    public string $url = '';

    #[MediaPicker(new Translatable('videojs_module_poster'), note: new Translatable('videojs_module_poster_note'),
        types: ['jpg', 'jpeg', 'png', 'webp', 'avif'], preview: true)]
    public ?Media $poster = null;

    #[Choice(new Translatable('videojs_module_ratio'), choices: ['16/9' => '16:9', '4/3' => '4:3', '1/1' => '1:1', '9/16' => '9:16', '21/9' => '21:9', '3/2' => '3:2'])]
    public string $ratio = '16/9';

    #[Checkbox(new Translatable('videojs_module_ambient'), note: new Translatable('videojs_module_ambient_note'))]
    public bool $ambient = false;

    #[Text(new Translatable('videojs_module_caption'), maxLength: 300)]
    public string $caption = '';

    #[Override]
    public function output(): string
    {
        $source = null !== $this->file ? $this->file->fileName : trim($this->url);
        if ('' === $source) {
            return '';
        }
        $player = Player::for($source)->title($this->title)->ratio($this->ratio);
        if (null !== $this->poster) {
            $player->poster($this->poster->fileName);
        }
        if ($this->ambient) {
            $player->ambient();
        }
        $html = $player->html();
        if ('' === $html) {
            return '';
        }

        return '<figure class="videojs-figure">' . $html . ('' !== trim($this->caption) ? '<figcaption>' . escape(trim($this->caption)) . '</figcaption>' : '') . '</figure>';
    }
}
