<?php

namespace app\features\widgets;

use app\features\lesson\models\Lesson;
use app\features\links\models\Links;
use app\widgets\app;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\HeadingPermalink\HeadingPermalinkExtension;
use League\CommonMark\Extension\HeadingPermalink\HeadingPermalinkRenderer;
use League\CommonMark\Extension\Table\TableExtension;
use League\CommonMark\Extension\TableOfContents\TableOfContentsExtension;
use League\CommonMark\MarkdownConverter;
use Yii;
use yii\base\Widget;

final class Parser extends Widget
{
    /** @var app\models\Blog|app\features\lesson\models\Lesson|app\features\search\models\Search */
    public static $MODEL;
    /** @var app\models\Blog|app\features\lesson\models\Lesson|app\features\search\models\Search */
    public $model;
    /** @var string */
    public $attribute;
    public bool $tableOfContents = false;
    public bool $headingPermalink = false;

    public function run(): string
    {
        // for shortcodes
        self::$MODEL = $this->model;

        $parsed = str_replace('@web/', Yii::getAlias('@web') . '/', $this->model->{$this->attribute});
        $parsed = Yii::$app->shortcode->parse($parsed);

        $config = [];

        if ($this->tableOfContents || $this->headingPermalink) {
            $config['heading_permalink'] = [
                'html_class' => 'heading-permalink',
                'id_prefix' => '',
                'apply_id_to_heading' => true,
                'heading_class' => '',
                'fragment_prefix' => '',
                'insert' => 'after',
                'min_heading_level' => 2,
                'max_heading_level' => 6,
                'title' => 'Permalink',
                'symbol' => HeadingPermalinkRenderer::DEFAULT_SYMBOL,
                'aria_hidden' => true,
            ];
        }

        if ($this->tableOfContents) {
            $config['table_of_contents'] = [
                'html_class' => 'table-of-contents',
                'position' => 'top',
                'style' => 'bullet',
                'min_heading_level' => 2,
                'max_heading_level' => 2,
                'normalize' => 'relative',
                'placeholder' => null,
            ];
        }

        $environment = new Environment($config);
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new TableExtension());

        if ($this->tableOfContents || $this->headingPermalink) {
            $environment->addExtension(new HeadingPermalinkExtension());
        }

        if ($this->tableOfContents) {
            $environment->addExtension(new TableOfContentsExtension());
        }

        $converter = new MarkdownConverter($environment);
        $html = $converter->convert($parsed)->getContent();
        return $this->wrapTables($this->postProcessAdmonitions($html));
    }

    /**
     * Breite Tabellen scrollen in ihrem Container statt die ganze Seite.
     */
    private function wrapTables(string $html): string
    {
        return (string)preg_replace(
            ['/<table\b[^>]*>/i', '/<\/table>/i'],
            ['<div class="table-scroll">$0', '$0</div>'],
            $html
        );
    }

    private function postProcessAdmonitions(string $html): string
    {
        $map = [
            'TIP' => 'Tipp',
            'NOTE' => 'Hinweis',
            'INFO' => 'Info',
            'WARNING' => 'Warnung',
            'IMPORTANT' => 'Wichtig',
            'CAUTION' => 'Achtung',
        ];

        return (string)preg_replace_callback(
            '/<blockquote>\s*<p>\[!(TIP|NOTE|INFO|WARNING|IMPORTANT|CAUTION)\]\s*(?:<br\s*\/?>)?\s*(.*?)<\/p>(.*?)<\/blockquote>/si',
            function (array $m) use ($map): string {
                $type = strtoupper($m[1]);
                $title = $map[$type] ?? $type;
                $first = trim($m[2]);
                $rest = trim($m[3]);
                $body = '';
                if ($first !== '') {
                    $body .= '<p>' . $first . '</p>';
                }
                if ($rest !== '') {
                    $body .= $rest;
                }
                $class = strtolower($type);
                return '<div class="admonition admonition--' . $class . '">'
                    . '<p class="admonition__title">' . $title . '</p>'
                    . '<div class="admonition__body">' . $body . '</div>'
                    . '</div>';
            },
            $html
        );
    }

    /**
     * @phpstan-param array<string, mixed> $options
     */
    public static function alphatab(array|string $options, string $content): string
    {
        $options = array_merge([
            'id' => 0,
            'uid' => ''
        ], is_string($options) ? [] : $options);

        return self::renderPartial('alphatab', [
            'id' => $options['id'],
            'uid' => $options['uid'],
            'content' => $content
        ]);
    }

    /**
     * @phpstan-param array<string, mixed> $options
     */
    public static function fingering(array|string $options, string $content): string
    {
        $options = array_merge([
            'id' => 0,
            'notes' => '',
            'frets' => '0-12',
            'showDots' => '0',
            'showFretNumbers' => '0',
            'showStringNames' => '0',
            'caption' => '',
        ], is_string($options) ? [] : $options);

        $notes = trim((string)$options['notes']);
        $caption = trim((string)$options['caption']);
        if ($notes === '' && (int)$options['id'] > 0) {
            $model = \app\features\fingering\models\Fingering::findOne((int)$options['id']);
            $notes = $model !== null ? trim((string)$model->fingering) : '';
            if ($caption === '' && $model !== null) {
                $caption = trim((string)$model->title);
            }
        }
        if ($notes === '') {
            return '';
        }

        $frets = range(0, 12);
        if (is_string($options['frets']) && str_contains($options['frets'], '-')) {
            [$from, $to] = array_map('intval', explode('-', $options['frets'], 2));
            if ($to >= $from) {
                $frets = range($from, $to);
            }
        }

        return '<div class="shortcode shortcode--fingering" style="max-width:520px;margin:0 0 1.5rem">'
            . \app\features\fingering\Widget::widget([
                'showDots' => (bool)$options['showDots'],
                'showFretNumbers' => (bool)$options['showFretNumbers'],
                'showStringNames' => (bool)$options['showStringNames'],
                'colors' => 'default',
                'strings' => ['G', 'D', 'A', 'E'],
                'frets' => $frets,
                'notes' => preg_split('/\s+/', $notes) ?: [],
            ])
            . ($caption !== '' ? '<p class="shortcode--fingering-caption" style="margin:0.5rem 0 0">' . htmlspecialchars($caption, ENT_QUOTES) . '</p>' : '')
            . '</div>';
    }

    public static function amazon(): string
    {
        return '<div class="shortcode shortcode--amazon"></div>';
    }

    public static function articles(): string
    {
        return '<div class="shortcode shortcode--articles"></div>';
    }

    /**
     * @phpstan-param array<string, int|string> $options
     */
    public static function vimeo(array $options, string $content): string
    {
        $options = array_merge([
            'key' => '',
            'width' => '',
            'height' => '',
            'responsive' => 1
        ], $options);

        return self::renderPartial('vimeo', $options);
    }

    /**
     * @phpstan-param array<string, string> $options
     */
    public static function youtube(array $options, string $content): string
    {
        $options = array_merge([
            'title' => '',
            'key' => '',
            'width' => '',
            'height' => '',
            'caption' => '',
            'text' => ''
        ], $options);
        self::checkYouTubeVideo($options['key']);
        /*if (Yii::$app->controller->id == 'migration') {
            self::getYouTubeFoto($options['key']);
        }*/
        return self::renderPartial('youtube', $options);
    }

    /**
     * @phpstan-param array<string, mixed> $options
     */
    public static function image(array $options, string $content): string
    {
        $options = array_merge([
            'title' => '',
            'alt' => '',
            'src' => '',
            'width' => 0,
            'height' => 0,
            'url' => '',
            'copyrightLabel' => '',
            'copyrightUrl' => '',
            'caption' => ''
        ], $options);

        if (!empty($options['src'])) {
            $url = self::resolveImage($options['src']);
            if (!empty($url)) {
                $size = self::getImageSize($url);
                if ($size) {
                    $options['width'] = $size[0];
                    $options['height'] = $size[1];
                }
            }
            $options['url'] = self::resolveImage($options['src']);
            unset($options['src']);
        }

        return self::renderPartial('image', $options);
    }

    /**
     * @phpstan-return array{int, int}|null
     * @todo Log error
     */
    private static function getImageSize(string $url): ?array
    {
        try {
            $path = Yii::getAlias('@app/web/' . $url);
            if (is_bool($path)) {
                return null;
            }
            $size = getimagesize($path);
            if ($size === false) {
                return null;
            }
            if (!isset($size[0]) || !isset($size[1])) {
                return null;
            }
            return [$size[0], $size[1]];
        } catch (\Throwable) {
            return null;
        }
    }

    protected static function resolveImage(string $src): string
    {
        $table = (self::$MODEL)::getTableSchema()->name;

        if (strpos($src, '/') !== false) {
            return $src;
        }

        if ($table == 'search') {
            if (isset(self::$MODEL->tableName)) {
                $table = self::$MODEL->tableName;
            }
        }

        if ($table == 'blog') {
            return sprintf('media/blog/%d/%s', (self::$MODEL)->id, $src);
        }

        if ($table == 'lesson') {
            return sprintf('media/lektion/%d/%s', (self::$MODEL)->id, $src);
        }

        return $src;
    }

    /**
     * @phpstan-param array<string, string> $options
     */
    public static function imgtext(array $options, string $content): string
    {
        $options = array_merge([
            'title' => '',
            'url' => '',
            'src' => '',
            'position' => '',
            'caption' => '',
            'text' => $content,
            'copyrightLabel' => '',
            'copyrightUrl' => ''
        ], $options);

        if (!empty($options['src'])) {
            $options['url'] = self::resolveImage($options['src']);
            unset($options['src']);
        }

        return self::renderPartial('imgtext', $options);
    }

    /**
     * @phpstan-param array<string, mixed> $options
     */
    public static function jsongallery(array $options, string $content): string
    {
        $options = array_merge([
            'title' => '',
            'gallery' => json_decode($content, true)
        ], $options);

        return self::renderPartial('jsongallery', $options);
    }

    /**
     * @phpstan-param array{"title": string} $options
     */
    public static function jsonlinks(array $options, string $content): string
    {
        $options = array_merge([
            'title' => '',
            'urls' => '',
            'labels' => '',
            'descriptions' => '',
        ], $options);

        $options = array_merge($options, json_decode($content, true));

        return self::renderPartial('jsonlinks', [
            'title' => $options['title'],
            'urls' => array_map('trim', explode("\n", $options['urls'])),
            'labels' => array_map('trim', explode("\n", $options['labels'])),
            'descriptions' => array_map('trim', explode("\n", $options['descriptions'])),
        ]);
    }

    /**
     * Suche und Tag-Filter gibt es nur mit [lessonnav type="children" filter="1"].
     *
     * @phpstan-param array{"type"?: string, "filter"?: string} $options
     */
    public static function lessonnav($options): string
    {
        $options = array_merge([
            'type' => '',
            'filter' => '0',
        ], $options);

        if (Yii::$app->controller->id == 'lesson') {
            $pathInfo = '/' . Yii::$app->request->getPathInfo();
            $models = Lesson::findAllChildren($pathInfo, Lesson::isPreview());
            return self::renderPartial('lessonnav', [
                'models' => $models,
                'filterable' => $options['filter'] === '1' && count($models) > 1,
            ]);
        }
        return '';
    }

    /**
     * @param string|array $options
     * @phpstan-param string|array<string, mixed> $options
     */
    public static function htmlphp($options, string $content): string
    {
        $content = self::addWebAlias($content);
        try {
            return self::renderPartial('htmlphp', [
                'content' => $content
            ]);
        } catch (\Throwable) {
            // TODO Fehler protokollieren
            return $content;
        }
    }

    public static function rssfeed(): string
    {
        return '<div class="shortcode shortcode--rssfeed"></div>';
    }

    /**
     * @phpstan-param array{"label": string, "path": string} $options
     */
    public static function score(array $options): string
    {
        $options = array_merge([
            'label' => '',
            'path' => '',
        ], $options);

        // MIDI
        $relMidiPath = sprintf(
            '%s/%s.midi',
            $options['path' ],
            basename($options['path' ])
        );

        $midiPath = Yii::getAlias('@app/web/' . $relMidiPath);
        $midiUrl = Yii::getAlias('@web/' . $relMidiPath);
        if (is_string($midiPath) && is_string($midiUrl) && is_file($midiPath)) {
            $fileSize = filesize($midiPath);
            $midiSizeAsInt = is_int($fileSize) ? $fileSize : 0;
            $midiSize = ($midiSizeAsInt > 0) ? Yii::$app->formatter->asShortSize($midiSizeAsInt, 1) : '';
        } else {
            $midiUrl = '';
            $midiSize = '';
        }

        // PDF
        $relPdfPath = sprintf(
            '%s/%s.pdf',
            $options['path' ],
            basename($options['path' ])
        );

        $pdfPath = Yii::getAlias('@app/web/' . $relPdfPath);
        $pdfUrl = Yii::getAlias('@web/' . $relPdfPath);
        if (is_string($pdfPath) && is_string($pdfUrl) && is_file($pdfPath)) {
            $fileSize = filesize($pdfPath);
            $pdfSizeAsInt = is_int($fileSize) ? $fileSize : 0;
            $pdfSize = ($pdfSizeAsInt > 0) ? Yii::$app->formatter->asShortSize($pdfSizeAsInt, 1) : '';
        } else {
            $pdfUrl = '';
            $pdfSize = '';
        }

        $imageUrl = sprintf(
            '/%s/%s.cropped.png',
            $options['path' ],
            basename($options['path' ])
        );

        return self::renderPartial('score', [
            'imageSrc' => $imageUrl,
            'imageAlt' => $options['label'] ?: '',
            'midiUrl' => $midiUrl,
            'midiSize' => $midiSize,
            'pdfUrl' => $pdfUrl,
            'pdfSize' => $pdfSize,
            'scoreName' => $options['label'],
        ]);
    }

    /**
     * @param string|array $options
     * @phpstan-param string|array<string, mixed> $options
     */
    public static function downloads($options, string $content): string
    {
        if (is_string($options)) {
            $options = [];
        }

        $options = array_merge([
            'title' => 'Downloads',
            'items' => []
        ], $options);

        $content = trim($content);

        if (strlen(trim($content)) > 0) {
            $lines = explode(PHP_EOL, $content);
            foreach ($lines as $line) {
                $cells = explode('|', $line);
                if (!isset($cells[0]) || (strlen($cells[0]) <= 0)) {
                    continue;
                }
                $path = Yii::getAlias('@app/web/' . $cells[0]);
                if ($path === false) {
                    continue;
                }

                if (!is_file($path)) {
                    continue;
                }

                $type = strtoupper(pathinfo($path, PATHINFO_EXTENSION));

                $sizeInt = filesize($path);
                if ($sizeInt === false) {
                    continue;
                }

                $sizeHuman = ($sizeInt > 0) ? Yii::$app->formatter->asShortSize($sizeInt, 1) : '';

                $url = Yii::getAlias('@web/' . $cells[0]);
                if ($url === false) {
                    continue;
                }

                $options['items'][] = [
                    'url' => $url,
                    'label' => $cells[1] ?? $cells[0],
                    'size' => strtoupper($sizeHuman),
                    'type' => $type
                ];
            }
        }

        return self::renderPartial('downloads', $options);
    }

    /**
     * @phpstan-param array{"tracks": string} $options
     */
    public static function soundcloud(array $options): string
    {
        $options = array_merge([
            'tracks' => '',
        ], $options);
        return self::renderPartial('soundcloud', [
            'tracks' => $options['tracks']
        ]);
    }

    /**
     * @phpstan-param array{"artist": string} $options
     */
    public static function spotify(array $options): string
    {
        $options = array_merge([
            'artist' => '',
        ], $options);
        return self::renderPartial('spotify', [
            'artist' => $options['artist']
        ]);
    }

    /**
     * @phpstan-param array{"countrycode": string, "tags": string} $options
     */
    public static function websites(array $options, string $content): string
    {
        $options = array_merge([
            'countrycode' => '',
            'tags' => ''
        ], $options);

        $models = Links::findByCountryCodeAndTags($options['countrycode'], $options['tags']);

        return self::renderPartial('websites', [
            'models' => $models
        ]);
    }

    /**
     * @phpstan-param array{"id": int, "uid": string} $options
     */
    public static function playAlong(array $options, string $content): string
    {
        $options = array_merge([
            'id' => 0,
            'uid' => ''
        ], $options);

        return self::renderPartial('play-along', [
            'id' => $options['id'],
            'uid' => $options['uid'],
        ]);
    }

    protected static function addWebAlias(string $html): string
    {
        $html = str_replace('"/media/', '"' . Yii::getAlias('@web') . '/media/', $html);
        return str_replace("'/media/", "'" . Yii::getAlias('@web') . '/media/', $html);
    }

    /**
     * @param array<string, mixed> $options
     */
    protected static function renderPartial(string $view, array $options): string
    {
        return Yii::$app->controller->renderPartial('@app/features/widgets/views/parser/' . $view, $options);
    }

    protected static function checkYouTubeVideo(string $id): void
    {
        $cacheKey = 'youtube-' . $id;
        $data = Yii::$app->cache->get($cacheKey);
        if ($data === false) {
            $headers = get_headers('http://www.youtube.com/oembed?url=http://www.youtube.com/watch?v=' . $id);
            if ($headers === false) {
                return;
            }
            if (!strpos($headers[0], '200')) {
                $message = sprintf("%s: missing video \"%s\" on page \"%s\"\n", date('Y-m-d H:i:s'), $id, Yii::$app->request->getUrl());
                $alias = Yii::getAlias('@app/runtime/youtube.txt');
                if ($alias === false) {
                    return;
                }
                file_put_contents($alias, $message, FILE_APPEND);
            }
            Yii::$app->cache->set($cacheKey, $headers, 24 * 60);
        }
    }
}
