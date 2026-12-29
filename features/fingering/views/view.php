<?php

/**
 * @var yii\web\View $this
 * @var app\features\fingering\models\Fingering[] $modelsPerCategory
 * @var app\features\fingering\models\Fingering $model
 * @var string $root
 * @var string $strings
 * @var string $expand
 */

use app\features\rating\RatingShare;
use app\features\widgets\Hits;
use app\helpers\Html;
use yii\helpers\Markdown;

$this->blocks['title'] = $model->title;
$this->title = $model->title . ' | Fingersätze';
$this->params['breadcrumbs'][] = ['label' => 'Werkzeuge', 'url' => '/tools'];
$this->params['breadcrumbs'][] = ['label' => 'Fingersätze', 'url' => ['fingering/index']];
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', $model->category), 'url' => ['fingering/index', 'category' => $model->category]];
$this->params['breadcrumbs'][] = $model->title;

/**
 * @return string[][]
 */
function getOpenStringDefinitions(): array
{
    $openStrings = [];
    $openStrings['C'] = ['F' => '', 'N' => 'C3', 'S' => ''];
    $openStrings['G'] = ['F' => '', 'N' => 'G2', 'S' => ''];
    $openStrings['D'] = ['F' => '', 'N' => 'D2', 'S' => ''];
    $openStrings['A'] = ['F' => '', 'N' => 'A1', 'S' => ''];
    $openStrings['E'] = ['F' => '', 'N' => 'E1', 'S' => ''];
    $openStrings['B'] = ['F' => '', 'N' => 'B0', 'S' => ''];
    return $openStrings;
}

function replaceStringDef(int $strings, string $note): string
{
    if ($strings == 6) {
        return str_replace(['B', 'E', 'A', 'D', 'G', 'C'], range(6, 1), $note);
    }
    if ($strings == 5) {
        return str_replace(['B', 'E', 'A', 'D', 'G'], range(5, 1), $note);
    }
    return str_replace(['E', 'A', 'D', 'G'], range(4, 1), $note);
}

?>

<h1><?= $model->title ?></h1>

<div class="input-group d-block d-md-none">
    <div><?= Yii::t('app', $model->category) ?></div>
    <select class="form-select" onchange="window.location.href = this.value">
        <?php foreach ($modelsPerCategory as $modelPerCategory): ?>
            <option value="<?= $modelPerCategory->url ?>" <?= $model->url === $modelPerCategory->url ? 'selected' : '' ?>><?= $modelPerCategory->title ?></option>
        <?php endforeach ?>
    </select>
</div>

<?php $this->beginBlock('sidebar') ?>
<script>
    document.querySelector('.sidebar__inner').style.visibility = 'hidden';
    window.addEventListener('load', function() {
        loadPartial('<?= app\helpers\Url::to(['/fingering/table-of-contents']) ?>', { category: '<?= $model->category ?>' }, '.sidebar__inner');
    });
</script>
<?php $this->endBlock() ?>

    <div class="fretboardForm">
        <div class="fretboardForm__column">
            <label class="fretboardForm__label" for="fretboardFormRoot">Grundton</label>
            <?php $roots = ['C', 'Db', 'D', 'Eb', 'E', 'F', 'F#', 'Gb', 'G', 'Ab', 'A', 'Bb', 'B'] ?>
            <?php echo Html::dropDownList('root', $root, array_combine($roots, $roots), ['id' => 'fretboardFormRoot', 'class' => 'fretboardForm__dropdown', 'onchange' => 'inputChanged();']) ?>
        </div>
        <div class="fretboardForm__column">
            <label class="fretboardForm__label" for="fretboardFormStrings">Anzahl Saiten</label>
            <?php echo Html::dropDownList('strings', $strings, ['4' => '4','5' => '5','6' => '6'], ['id' => 'fretboardFormStrings', 'class' => 'fretboardForm__dropdown', 'onchange' => 'inputChanged();']) ?>
        </div>
        <div class="fretboardForm__column">
            <label class="fretboardForm__label" for="fretboardFormExpand">Erweiterte Lage</label>
            <?php echo Html::dropDownList('expand', $expand, ['0' => 'Nein', '1' => 'Ja'], ['id' => 'fretboardFormExpand', 'class' => 'fretboardForm__dropdown', 'onchange' => 'inputChanged();']) ?>
        </div>
    </div>

    <?php

    $FRETBOARD_STRINGS = array_keys(getOpenStringDefinitions());
    $TUNING = new tebe\tonal\fretboard\Tuning(
        'E-Bass',
        [['C3', 'C'], ['G2', 'G'], ['D2', 'D'], ['A1', 'A'], ['E1', 'E'], ['B0', 'B']]
    );

    if ($strings == 4) {
        $FRETBOARD_STRINGS = array_slice($FRETBOARD_STRINGS, 1, 4);
        $TUNING = new tebe\tonal\fretboard\Tuning(
            'E-Bass',
            [['G2', 'G'], ['D2', 'D'], ['A1', 'A'], ['E1', 'E']]
        );
    }
    if ($strings == 5) {
        $FRETBOARD_STRINGS = array_slice($FRETBOARD_STRINGS, 1, 5);
        $TUNING = new tebe\tonal\fretboard\Tuning(
            'E-Bass',
            [['G2', 'G'], ['D2', 'D'], ['A1', 'A'], ['E1', 'E'], ['B0', 'B']]
        );
    }
    $FRETBOARD_FRETS = range(0, 12);

    $rootFingering = tebe\tonal\fretboard\findLowestNote($TUNING, $root);

    $notesInStandardFormat = $model->getNotesInStandardFormat();
    $notes = array_map(function ($interval) use ($root) {
        $transposed = tebe\tonal\core\distance\transpose($root, $interval);
        if (abs(tebe\tonal\note\get($transposed)->alt) > 1) {
            return [tebe\tonal\note\simplify($transposed), $interval];
        }
        return [$transposed, $interval];
    }, $notesInStandardFormat);

    $fingerings = tebe\tonal\fretboard\findNotes($TUNING, $notes);
    $lowest = tebe\tonal\fretboard\findLowestNote($TUNING, $root);

    ?>

    <div style="background-color:#f3f3f3;padding: 0.5rem;margin:1.5rem 0 2rem 0;">
    <table>
        <tr>
            <td style="padding-right: 1rem"><strong>Name</strong>:</td>
            <td><?= $model->title ?></td>
        </tr>
        <tr>
            <td style="padding-right: 1rem"><strong>Art</strong>:</td>
            <td>
                <?php if ($model->category === 'tonleiter'):
                    ?>Tonleiter<?php
                endif; ?>
                <?php if ($model->category === 'akkord'):
                    ?>Akkord<?php
                endif; ?>
                <?php if ($model->category === 'arpeggio'):
                    ?>Arpeggio<?php
                endif; ?>
                <?php if ($model->category === 'intervall'):
                    ?>Intervall<?php
                endif; ?>
            </td>
        </tr>
        <tr>
            <td style="padding-right: 1rem"><strong>Anzahl Töne</strong>:</td>
            <td><?= $model->category === 'tonleiter' ? count(explode('-', $model->notes)) - 1 : count(explode('-', $model->notes)) ?></td>
        </tr>
        <tr>
            <td style="padding-right: 1rem"><strong>Grundton</strong>:</td>
            <td><?= $root ?></td>
        </tr>
        <tr>
            <td style="padding-right: 1rem"><strong>Noten</strong>:</td>
            <td><?= join('&nbsp; ', array_map(fn($note) => $note[0], $notes)) ?></td>
        </tr>
        <tr>
            <td style="padding-right: 1rem"><strong>Intervalle</strong>:</td>
            <td><?= join('&nbsp; ', array_map(fn($note) => $note[1], $notes)) ?></td>
        </tr>
    </table>
    </div>

<?php if (!empty($model->fingering)): ?>
    <?php
    $fingeringTokens = preg_split('/\s+/', trim($model->fingering));
    $minFret = null;
    $minString = null;
    $maxString = null;
    foreach ($fingeringTokens as $token) {
        $parts = explode('-', $token);
        $tab = $parts[0] ?? '';
        if (strpos($tab, '/') === false) {
            continue;
        }
        [$fret, $stringNum] = explode('/', $tab);
        if (!is_numeric($fret) || !is_numeric($stringNum)) {
            continue;
        }
        $fret = (int)$fret;
        $stringNum = (int)$stringNum;
        $minString = $minString === null ? $stringNum : min($minString, $stringNum);
        $maxString = $maxString === null ? $stringNum : max($maxString, $stringNum);
        if ($fret > 0) {
            $minFret = $minFret === null ? $fret : min($minFret, $fret);
        }
    }

    $stringSliceStart = $minString !== null ? max(1, $minString) : 1;
    $stringSliceEnd = $maxString !== null ? min(6, $maxString) : 4;

    $shift = $minFret !== null ? (2 - $minFret) : 0; // left padding of 1 fret
    $shapePoints = [];
    $relativeMax = 1;
    foreach ($fingeringTokens as $token) {
        $parts = explode('-', $token);
        $tab = $parts[0] ?? '';
        $finger = $parts[1] ?? '';
        if (strpos($tab, '/') === false) {
            continue;
        }
        [$fret, $stringNum] = explode('/', $tab);
        if (!is_numeric($fret) || !is_numeric($stringNum)) {
            continue;
        }
        $newFret = ((int)$fret === 0) ? 1 : ((int)$fret + $shift);
        if ($newFret < 1) {
            $newFret = 1;
        }
        $relativeMax = max($relativeMax, $newFret);
        $mappedRow = (int)$stringNum - $stringSliceStart; // 0-based
        $shapePoints[] = ['col' => $newFret - 1, 'row' => $mappedRow, 'finger' => $finger, 'root' => count($shapePoints) === 0];
    }

    $spaces = max(4, $relativeMax + 1);
    $rows = max(1, $stringSliceEnd - $stringSliceStart + 1);
    $cellW = 44;
    $cellH = 34;
    $padX = 18;
    $padY = 18;
    $rowSpan = max(1, $rows - 1);
    $width = $padX * 2 + $spaces * $cellW;
    $height = $padY * 2 + $rowSpan * $cellH;
    $yOffset = ($rows === 1) ? ($cellH / 2) : 0;
    ?>
    <h2>Fingersatz</h2>
    <p>Der gängigste Fingersatz <?= $model->title_genitive ? $model->title_genitive : $model->categoryAsGenitive() ?> als verschiebbares Shape (Grundform ohne feste Lage/Saiten):</p>
    <svg class="fingering-shape" viewBox="0 0 <?= $width ?> <?= $height ?>" xmlns="http://www.w3.org/2000/svg" width="100%" style="max-width: <?= max(220, $width) ?>px; background-color:#f9f9f9; margin-bottom: 1.5rem;">
        <?php for ($c = 0; $c <= $spaces; $c++): ?>
            <?php $x = $padX + $c * $cellW; ?>
            <line x1="<?= $x ?>" y1="<?= $padY ?>" x2="<?= $x ?>" y2="<?= $height - $padY ?>" stroke="#d0d0d0" stroke-width="2" />
        <?php endfor; ?>
        <?php for ($r = 0; $r < $rows; $r++): ?>
            <?php $y = $padY + $yOffset + $r * $cellH; ?>
            <line x1="<?= $padX ?>" y1="<?= $y ?>" x2="<?= $width - $padX ?>" y2="<?= $y ?>" stroke="#d0d0d0" stroke-width="2" />
        <?php endfor; ?>
        <?php foreach ($shapePoints as $point): ?>
            <?php $cx = $padX + $point['col'] * $cellW + ($cellW / 2); ?>
            <?php $cy = $padY + $yOffset + $point['row'] * $cellH; ?>
            <?php $fill = $point['root'] ? '#111111' : '#333333'; ?>
            <?php if ($point['root']): ?>
                <rect x="<?= $cx - 12 ?>" y="<?= $cy - 12 ?>" width="24" height="24" rx="6" fill="<?= $fill ?>" />
            <?php else: ?>
                <circle cx="<?= $cx ?>" cy="<?= $cy ?>" r="12" fill="<?= $fill ?>" />
            <?php endif; ?>
            <?php if ($point['finger'] !== ''): ?>
                <text x="<?= $cx ?>" y="<?= $cy + 1 ?>" font-size="16" font-weight="700" dominant-baseline="middle" text-anchor="middle" fill="#ffffff"><?= Html::encode($point['finger']) ?></text>
            <?php endif; ?>
        <?php endforeach; ?>
    </svg>
<?php endif; ?>

<h2>Griffbrett</h2>

<p>Alle Töne <?= $model->title_genitive ? $model->title_genitive : $model->categoryAsGenitive() ?> auf dem Griffbrett bis zum zwölften Bund:</p>

<?php

$fingerings = tebe\tonal\fretboard\findNotes($TUNING, $notes);

echo app\features\fingering\Widget::widget([
        'colors' => 'diatonic',
        'strings' => $FRETBOARD_STRINGS,
        'frets' => $FRETBOARD_FRETS,
        'notes' => array_map(fn($note) => $note['coord'] . '-' . $note['note'], $fingerings),
        'root' => $rootFingering
]);
?>

<p>Alle Töne <?= $model->title_genitive ? $model->title_genitive : $model->categoryAsGenitive() ?> in Intervallschrift auf dem Griffbrett bis zum zwölften Bund:</p>

<?php
echo app\features\fingering\Widget::widget([
        'colors' => 'diatonic',
        'strings' => $FRETBOARD_STRINGS,
        'frets' => $FRETBOARD_FRETS,
        'notes' => array_map(fn($note) => $note['coord'] . '-' . $note['label'], $fingerings),
        'root' => $rootFingering
]);
?>

<p>Alle Töne <?= $model->title_genitive ? $model->title_genitive : $model->categoryAsGenitive() ?> in vereinfachter Intervallschrift auf dem Griffbrett bis zum zwölften Bund:</p>

<?php
echo app\features\fingering\Widget::widget([
        'colors' => 'diatonic',
        'strings' => $FRETBOARD_STRINGS,
        'frets' => $FRETBOARD_FRETS,
        'notes' => array_map(fn($note) => $note['coord'] . '-' . $model::convertNotesToOldFormat($note['label']), $fingerings),
        'root' => $rootFingering
]);
?>

    <?php
    $openMidiByStringCount = [
        4 => [1 => 43, 2 => 38, 3 => 33, 4 => 28], // G2 D2 A1 E1
        5 => [1 => 43, 2 => 38, 3 => 33, 4 => 28, 5 => 23], // G2 D2 A1 E1 B0
        6 => [1 => 48, 2 => 43, 3 => 38, 4 => 33, 5 => 28, 6 => 23], // C3 G2 D2 A1 E1 B0
    ];
    $stringCount = (int)$strings;
    $openMidi = $openMidiByStringCount[$stringCount] ?? $openMidiByStringCount[4];
    $allByPitch = [];
    foreach ($fingerings as $f) {
        if (empty($f['coord']) || strpos($f['coord'], '/') === false) {
            continue;
        }
        [$fret, $string] = explode('/', $f['coord']);
        if (!is_numeric($fret) || !is_numeric($string)) {
            continue;
        }
        $fret = (int)$fret;
        $stringNum = (int)$string;
        if (!isset($openMidi[$stringNum])) {
            continue;
        }
        $pitch = $openMidi[$stringNum] + $fret;
        if (!isset($allByPitch[$pitch])) {
            $allByPitch[$pitch] = [
                'pitch' => $pitch,
                'name' => $f['note'] ?? null,
                'label' => $f['label'] ?? '',
            ];
        }
    }

    $byPitch = $allByPitch;
    ksort($byPitch);

    if ($model->category === 'arpeggio') {
        $orderedLabels = array_map(static fn($note) => $note[1] ?? '', $notes);
        $labelToOrder = [];
        foreach ($orderedLabels as $i => $label) {
            $labelToOrder[$label] = $i;
        }

        $byLabel = [];
        foreach ($allByPitch as $p) {
            $label = $p['label'] ?? '';
            $byLabel[$label][] = $p;
        }
        foreach ($byLabel as $label => $items) {
            usort($items, static fn($a, $b) => $a['pitch'] <=> $b['pitch']);
            $byLabel[$label] = $items;
        }

        // Arpeggio order, anchored at the roots on the fretboard:
        // each pitch belongs to the cycle of the root below it
        // (cycleRoot = pitch - semitone offset of its chord degree).
        // Within a cycle, tones are played in chord order (1-3-5-7-9-11...),
        // so extensions sound above the octave instead of being flattened
        // into the low octave. Tones below the lowest root form the pickup
        // of the first cycle. Example G maj7(9#11): F# | G B D F# A C# | D F# | G
        // (next cycle's root G43 and third B47 lie below C#49 and are skipped).
        $pcOf = static function (string $name): ?int {
            $base = ['C' => 0, 'D' => 2, 'E' => 4, 'F' => 5, 'G' => 7, 'A' => 9, 'B' => 11];
            if ($name === '' || !isset($base[$name[0]])) {
                return null;
            }
            $pc = $base[$name[0]];
            $len = strlen($name);
            for ($i = 1; $i < $len; $i++) {
                if ($name[$i] === '#') {
                    $pc++;
                } elseif ($name[$i] === 'b') {
                    $pc--;
                } else {
                    break;
                }
            }
            return (($pc % 12) + 12) % 12;
        };

        $rootPc = $pcOf((string)$root);
        $labelOffsets = [];
        foreach ($orderedLabels as $i => $label) {
            $noteName = (string)($notes[$i][0] ?? '');
            $pc = $pcOf($noteName);
            if (!preg_match('/(\d+)/', (string)$label, $m) || $pc === null || $rootPc === null) {
                continue;
            }
            $degree = (int)$m[1];
            $labelOffsets[$label] = (($pc - $rootPc) % 12 + 12) % 12 + 12 * intdiv($degree - 1, 7);
        }

        $rootLabel = $orderedLabels[0] ?? '';
        $rootPitches = array_map(
            static fn(array $item): int => (int)$item['pitch'],
            $byLabel[$rootLabel] ?? []
        );
        $firstRootPitch = $rootPitches !== [] ? min($rootPitches) : null;

        $cycles = [];
        foreach ($allByPitch as $item) {
            $label = $item['label'] ?? '';
            if (!isset($labelOffsets[$label])) {
                continue;
            }
            $cycleRoot = (int)$item['pitch'] - $labelOffsets[$label];
            $cycles[$cycleRoot][] = $item;
        }
        ksort($cycles);

        $result = [];
        $lastPitch = null;
        foreach ($cycles as $cycleRoot => $items) {
            // Strictly bottom to top: tones at or below the last tone played
            // are skipped. For extended chords this omits the root of the
            // next cycle (already played below) and continues with its
            // upper tones instead of jumping back down to that root.
            usort($items, static function (array $a, array $b) use ($labelToOrder): int {
                $ia = $labelToOrder[$a['label'] ?? ''] ?? 999;
                $ib = $labelToOrder[$b['label'] ?? ''] ?? 999;
                if ($ia !== $ib) {
                    return $ia <=> $ib;
                }
                return (int)$a['pitch'] <=> (int)$b['pitch'];
            });
            foreach ($items as $item) {
                // pickup tones only below the first root; flattened duplicates
                // of extensions in the virtual cycle below it are omitted
                // (they sound again in the cycle of the actual root).
                if ($firstRootPitch !== null && $cycleRoot < $firstRootPitch && (int)$item['pitch'] >= $firstRootPitch) {
                    continue;
                }
                if ($lastPitch !== null && (int)$item['pitch'] <= $lastPitch) {
                    continue;
                }
                $result[] = $item;
                $lastPitch = (int)$item['pitch'];
            }
        }

        if ($result !== []) {
            $byPitch = [];
            foreach ($result as $r) {
                $byPitch[$r['pitch']] = $r;
            }
        }
    } elseif ($model->category !== 'tonleiter' && !empty($model->fingering)) {
        // intervall: use fingering notes
        $byPitch = [];
        foreach (preg_split('/\s+/', trim($model->fingering)) as $token) {
            $parts = explode('-', $token);
            $tab = $parts[0] ?? '';
            if (strpos($tab, '/') === false) {
                continue;
            }
            [$fret, $string] = explode('/', $tab);
            if (!is_numeric($fret) || !is_numeric($string)) {
                continue;
            }
            $stringNum = (int)$string;
            if (!isset($openMidi[$stringNum])) {
                continue;
            }
            $pitch = (int)$fret + $openMidi[$stringNum];
            if (!isset($byPitch[$pitch])) {
                $name = $allByPitch[$pitch]['name'] ?? null;
                $label = $allByPitch[$pitch]['label'] ?? '';
                if ($name === null) {
                    $fallbackNames = ['C', 'C#', 'D', 'D#', 'E', 'F', 'F#', 'G', 'G#', 'A', 'A#', 'B'];
                    $name = $fallbackNames[(($pitch % 12) + 12) % 12];
                }
                $byPitch[$pitch] = [
                    'pitch' => $pitch,
                    'name' => $name,
                    'label' => $label,
                ];
            }
        }
        ksort($byPitch);
    }

    $rootPcNotation = null;
    $rootNameNotation = (string)$root;
    $basePcNotation = ['C' => 0, 'D' => 2, 'E' => 4, 'F' => 5, 'G' => 7, 'A' => 9, 'B' => 11];
    if ($rootNameNotation !== '' && isset($basePcNotation[$rootNameNotation[0]])) {
        $rootPcNotation = $basePcNotation[$rootNameNotation[0]];
        $rootLenNotation = strlen($rootNameNotation);
        for ($i = 1; $i < $rootLenNotation; $i++) {
            if ($rootNameNotation[$i] === '#') {
                $rootPcNotation++;
            } elseif ($rootNameNotation[$i] === 'b') {
                $rootPcNotation--;
            } else {
                break;
            }
        }
        $rootPcNotation = (($rootPcNotation % 12) + 12) % 12;
    }

    $texNotes = [];
    $inOttava = false;
    foreach (array_values($byPitch) as $n) {
        $soundingPitch = (int)$n['pitch'];
        $writtenPitch = $soundingPitch + 12; // bass is notated one octave higher than it sounds
        $useOttava = $writtenPitch > 67; // above G4: avoid ledger lines in bass clef
        if ($useOttava && !$inOttava) {
            $texNotes[] = '\ottava 8va';
            $inOttava = true;
        } elseif (!$useOttava && $inOttava) {
            $texNotes[] = '\ottava regular';
            $inOttava = false;
        }
        $noteName = $n['name'];
        if (is_string($noteName) && $noteName !== '') {
            $octave = intdiv($soundingPitch, 12) - 1;
            $token = $noteName . $octave . '.4';
            if ($rootPcNotation !== null && ((($soundingPitch % 12) + 12) % 12) === $rootPcNotation) {
                $token .= '{txt "R"}';
            }
            $texNotes[] = $token;
        }
    }

    $noteCount = 0;
    $segments = [];
    $currentOttava = null;
    $currentNotes = [];
    foreach ($texNotes as $token) {
        if (strpos($token, '\\ottava') === 0) {
            if (!empty($currentNotes)) {
                $segments[] = ['ottava' => $currentOttava, 'notes' => $currentNotes];
                $currentNotes = [];
            }
            $currentOttava = $token;
            continue;
        }
        $currentNotes[] = $token;
        $noteCount++;
    }
    if (!empty($currentNotes)) {
        $segments[] = ['ottava' => $currentOttava, 'notes' => $currentNotes];
    }

    $bars = [];
    foreach ($segments as $segment) {
        $bar = '';
        if (!empty($segment['ottava'])) {
            $bar .= $segment['ottava'] . ' ';
        }
        $bar .= '\\ts ' . count($segment['notes']) . ' 4 ' . implode(' ', $segment['notes']);
        $bars[] = $bar;
    }
    ?>
    <?php if (!empty($texNotes)): ?>
        <h2>Notation</h2>
        <?php if ($model->category === 'tonleiter' || $model->category === 'arpeggio'): ?>
            <p>Alle Töne <?= $model->title_genitive ? $model->title_genitive : $model->categoryAsGenitive() ?> als aufsteigende Notenfolge (von unten nach oben, R = Grundton):</p>
        <?php else: ?>
            <p>Die Töne <?= $model->title_genitive ? $model->title_genitive : $model->categoryAsGenitive() ?> (Fingersatz) als aufsteigende Notenfolge (von unten nach oben, R = Grundton):</p>
        <?php endif; ?>
        <div style="margin-bottom: 2rem;">
        <?= app\features\alphaTab\Widget::widget([
            'playable' => true,
            'options' => [
                'notation' => [
                    // bass is written one octave higher than it sounds
                    'displayTranspositionPitches' => [12],
                ],
            ],
            'content' => "\\defaultStaffDisplay { tsVisibility false }\n.\n\\staff{score}\n" . implode(" | ", $bars),
        ]) ?>
        </div>
    <?php endif; ?>

    <?php

    $allPossibilitites = [];
    $expandPosition = (int)$expand;
    foreach (range(1, 8) as $pos) {
        $possibilities = tebe\tonal\fretboard\get_all_possibilities($notes, $fingerings, $pos, $expandPosition);
        if (!empty($possibilities)) {
            $allPossibilitites[$pos] = $possibilities;
        }
    }
    ?>

    <?php if (count($allPossibilitites) == 0): ?>
        <h2>Lagen</h2>
        <p>
            Für <?= $model->title_accusative ? $model->title_accusative : $model->categoryAsAccusative() ?> mit Grundton <?= $root ?> auf dem <?= $strings ?>-saitigen E-Bass wurde kein Fingersatz gefunden.
            In diesem Fall empfiehlt sich die Nutzung der erweiterten Lage.
        </p>
    <?php else: ?>
        <h2>Lagen</h2>
        <p><?= ucfirst($model->title_nominative) ?> mit Grundton <?= $root ?> lässt sich auf dem <?= $strings ?>-saitigen E-Bass in folgenden Lagen greifen:</p>
        <?php foreach ($allPossibilitites as $pos => $possibilitiesPerPosition): ?>
            <?php foreach ($possibilitiesPerPosition as $result): ?>
                <?= app\features\fingering\Widget::widget([
                    'position' => $pos,
                    'expandPosition' => $expandPosition,
                    'strings' => $FRETBOARD_STRINGS,
                    'frets' => $FRETBOARD_FRETS,
                    'colors' => 'diatonic',
                    'notes' => array_map(fn($f) => $f['coord'] . '-' . $f['pc'], $result),
                    'root' => $lowest
                ]); ?>
            <?php endforeach; ?>
        <?php endforeach; ?>
    <?php endif; ?>

    <?php if (!empty($model->abstract)): ?>
        <div class="markdown"><?= Markdown::process($model->abstract) ?></div>
    <?php endif; ?>

    <?= $this->render('@app/features/_partials/meta', [
        'categories' => [
            ['label' => 'Werkzeuge', 'url' => ['/tools']],
            ['label' => 'Fingersätze', 'url' => ['/fingering/index']]
        ],
        'tags' => $model->tags,
    ]); ?>

<?= RatingShare::widget(["tableName" => "fingering", "tableId" => $model->id]) ?>

<?= app\features\comment\Widget::widget(["tableName" => "fingering", "tableId" => $model->id]) ?>

<?= Hits::widget(["tableName" => "fingering", "tableId" => $model->id]) ?>

<style>
    .fretboard {
        margin-bottom: 2rem;
    }
    .fretboardForm {
        display: flex;
        /*flex-direction: row;*/
        justify-content: normal;
    }
    .fretboardForm__column {
        margin-right: 1rem;
    }
    .fretboardForm__label {
        display: block;
    }
    .fretboardForm__dropdown {
        width: 100%;
    }
    .fretboardForm__submit {
        background-color: #ffffff;
        border: 1px solid rgb(118, 118, 118);
        font-size: 0.8rem;
    }
</style>
<script>
    function inputChanged() {
        const root = document.getElementById('fretboardFormRoot').value;
        const strings = document.getElementById('fretboardFormStrings').value;
        const expand = document.getElementById('fretboardFormExpand').value;
        window.location.href = '#root=' + root + '&strings=' + strings + '&expand=' + expand;
    }

    function sendForm(hash) {
        const params = new URLSearchParams(hash.substring(1));
        if (!(params.has('root') && params.has('strings') && params.has('expand'))) {
            return;
        }

        // Create a form
        const form = document.createElement("form");
        form.method = "POST";

        const csrfInput = document.createElement("input");
        csrfInput.type = "text";
        csrfInput.name = "_csrf";
        csrfInput.value = document.head.querySelector("[name~=csrf-token][content]").content;
        form.appendChild(csrfInput);

        const rootInput = document.createElement("input");
        rootInput.type = "text";
        rootInput.name = "root";
        rootInput.value = params.get('root');
        form.appendChild(rootInput);

        const stringsInput = document.createElement("input");
        stringsInput.type = "text";
        stringsInput.name = "strings";
        stringsInput.value = params.get('strings');
        form.appendChild(stringsInput);

        const expandInput = document.createElement("input");
        expandInput.type = "text";
        expandInput.name = "expand";
        expandInput.value = params.get('expand');
        form.appendChild(expandInput);

        document.body.appendChild(form);

        form.submit();
    }

    window.addEventListener("hashchange", (event) => {
        const hashPart = event.newURL.split('#');
        if (hashPart[1]) {
            sendForm(location.hash);
        }
    });

    const loadedHash = '#root=<?= $root ?>&strings=<?= $strings ?>&expand=<?= $expand ?>';
    if ((location.hash !== '') && (loadedHash !== location.hash)) {
        sendForm(location.hash);
    }
</script>
