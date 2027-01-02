<?php

namespace app\features\alphaTab\components;

use app\features\alphaTab\models\AlphaDrums;
use app\features\alphaTab\models\AlphaTab;

final class AlphaTabApi
{
    const INSTRUMENT_NONE = 'NONE';
    const INSTRUMENT_FOUR_STRING_BASS = 'FOUR_STRING_BASS';
    const OPTION_GROUP_NONE = 'NONE';
    const OPTION_GROUP_DEFAULT = 'DEFAULT';
    const OPTION_GROUP_TAB_ONLY = 'TAB_ONLY';
    const OPTION_GROUP_NOTES_ONLY = 'NOTES_ONLY';

    private string $uniqueId;

    /**
     * @param string[][]|null $options
     */
    public function __construct(
        private string $alphaTex,
        private string $optionsGroup,
        private ?array $options = null,
        private string $instrument = self::INSTRUMENT_NONE,
        private ?string $uid = null,
        private ?string $title = null,
        private ?string $subtitle = null,
        private ?int $timeSignatureNumerator = null,
        private ?int $timeSignatureDenominator = null,
        private ?int $barCount = null,
        private ?AlphaDrums $drums = null,
        private ?string $previewImagePath = null,
        private ?string $previewImageUrl = null,
        private ?string $previewImageAltText = null,
        private bool $debug = false,
    ) {
        $this->uniqueId = uniqid();
    }

    public static function fromModels(AlphaTab $tab, ?AlphaDrums $drums, bool $debug = false): AlphaTabApi
    {
        [$tsNumerator, $tsDenominator] = $tab->timeSignature();

        $options = $tab->options;
        if (is_string($options)) {
            $decoded = json_decode($options, true);
            if (is_string($decoded)) {
                $decoded = json_decode($decoded, true);
            }
            $options = is_array($decoded) ? $decoded : null;
        }

        return new self(
            alphaTex: $tab->alpha_tex,
            optionsGroup: $tab->options_group,
            options: $options,
            instrument: $tab->instrument,
            title: $tab->title,
            subtitle: $tab->subtitle,
            timeSignatureNumerator: $tsNumerator,
            timeSignatureDenominator: $tsDenominator,
            barCount: $tab->bar_count,
            drums: $drums,
            previewImagePath: null,
            previewImageUrl: null,
            previewImageAltText: null,
            debug: $debug,
        );
    }

    public function uid(): ?string
    {
        return $this->uid;
    }

    public function uidRef(): string
    {
        return $this->uid ? str_replace('/', '-', $this->uid) : '';
    }

    public function previewImage(): ?string
    {
        if ($this->uid === null || $this->previewImagePath === null || $this->previewImageUrl === null) {
            return null;
        }

        $imagePath = $this->previewImagePath . '/' . str_replace('/', '-', $this->uid) . '.webp';
        $imageUrl = $this->previewImageUrl . '/' . str_replace('/', '-', $this->uid) . '.webp';

        return is_file($imagePath) ? $imageUrl : null;
    }

    public function previewImageAltText(): string
    {
        return $this->previewImageAltText ?? '';
    }

    public function notation(): string
    {
        $nl = "\n";

        $titles = [];
        if ($this->title) {
            $titles['\title'] = '"' . addcslashes($this->title, '"') . '"';
        }
        if ($this->subtitle) {
            $titles['\subtitle'] = '"' . addcslashes($this->subtitle, '"') . '"';
        }

        $defaults = match ($this->instrument) {
            self::INSTRUMENT_NONE => array_merge($titles, [
                '\bracketextendmode' => 'noBrackets',
                '\singleTrackTrackNamePolicy' => 'hidden',
                '\hideDynamics' => '', // always hide dynamics
            ]),
            self::INSTRUMENT_FOUR_STRING_BASS => array_merge($titles, [
                '\track' => '"Bass"',
                '\bracketextendmode' => 'noBrackets',
                '\singleTrackTrackNamePolicy' => 'hidden',
                '\hideDynamics' => '', // always hide dynamics
                '\clef' => 'bass',
                '\instrument' => '"Electric Bass Finger"',
                '\tuning' => 'G2 D2 A1 E1 { hide }',
            ]),
            default => [],
        };

        $options = [];
        foreach ($defaults as $k => $v) {
            if (!str_contains($this->alphaTex, $k)) {
                $options[] = $k . ' ' . $v . $nl;
            }
        }

        $notation = join('', $options) . ltrim($this->alphaTex);

        $staffMode = match ($this->optionsGroup) {
            self::OPTION_GROUP_TAB_ONLY => 'tabs',
            self::OPTION_GROUP_NOTES_ONLY => 'score',
            default => null,
        };
        if ($staffMode !== null && !str_contains($notation, '\staff')) {
            $notation = (string)preg_replace('/(\\\\track\b[^\n]*\n)/', "$1\\staff{{$staffMode}}\n", $notation, 1, $count);
            if (empty($count)) {
                $notation = "\\staff{{$staffMode}}\n" . $notation;
            }
        }

        if ($this->drums) {
            $notation = $this->addDrumsNotation($notation, $this->drums);
        }

        $lines = preg_split("/\r\n|\n|\r/", $notation);
        if ($lines === false) {
            return $notation;
        }
        return implode(PHP_EOL, array_filter($lines)); // because of markdown issues
    }

    private function addDrumsNotation(string $notation, AlphaDrums $drums): string
    {
        [$drumsTsNumerator, $drumsTsDenominator] = $drums->timeSignature();

        $invalidTimeSignatures = $this->timeSignatureNumerator === null
            || $this->timeSignatureDenominator === null
            || $drumsTsNumerator === null
            || $drumsTsDenominator === null
            || $drumsTsNumerator <> $this->timeSignatureNumerator
            || $drumsTsDenominator <> $this->timeSignatureDenominator;

        if ($invalidTimeSignatures) {
            return $notation;
        }

        [$drumsConfig, $pattern] = explode(".\n", $drums->alpha_tex);

        $bars = array_map('trim', array_filter(explode('|', trim($pattern))));
        if ($bars === []) {
            return $notation;
        }

        $drumsPattern = [];

        $barIndex = 0;
        for ($i = 0; $i < $this->barCount; $i++) {
            if (!isset($bars[$barIndex])) {
                $barIndex = 0;
            }
            $drumsPattern[] = $bars[$barIndex];
            $barIndex++;
        }

        return join("\n", [
            trim($notation),
            "",
            trim($drumsConfig),
            ".",
            join(" |\n", $drumsPattern),
        ]);
    }

    public function instrument(): string
    {
        return $this->instrument;
    }

    public function arrayOptions(): array
    {
        if ($this->optionsGroup === self::OPTION_GROUP_NONE) {
            return [
                'tex' => true,
                'engine' => 'svg',
                'scale' => 1.0,
                'core' => ['enableLazyLoading' => false],
            ];
        }

        if ($this->optionsGroup === self::OPTION_GROUP_DEFAULT || $this->optionsGroup === self::OPTION_GROUP_TAB_ONLY || $this->optionsGroup === self::OPTION_GROUP_NOTES_ONLY) {
            $display = array_merge([
                'justifyLastSystem' => true,
            ], $this->options['display'] ?? []);

            $player = array_merge([
                'scrollMode' => 'Off',
                'playTripletFeel' => true,
            ], $this->options['player'] ?? []);

            $result = array_merge([
                'tex' => true,
                'engine' => 'svg',
                'padding' => [0, 0, 0, 0],
                'barsPerRow' => $this->options['barsPerRow'] ?? -1,
                'layoutMode' => $this->options['Page'] ?? 'Page',
                'display' => $display,
                'player' => $player,
                'scale' => 1.0,
            ], $this->options ?? []);

            // alphaTab 1.10 draws rows lazily via IntersectionObserver; inside
            // scroll/flex containers rows can stay empty. Render eagerly.
            $result['core'] = array_merge(['enableLazyLoading' => false], $result['core'] ?? []);

            return $result;
        }

        return [];
    }

    /**
     * @param array<string, mixed> $override
     */
    public function options(array $override = []): string
    {
        $options = array_merge($this->arrayOptions(), $override);
        return json_encode($options, $this->isDebug() ? JSON_PRETTY_PRINT : 0) ?: '';
    }

    public function isDebug(): bool
    {
        return $this->debug;
    }

    public function uniqueId(): string
    {
        return $this->uniqueId;
    }

    public function title(): ?string
    {
        return $this->title;
    }
}
