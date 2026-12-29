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

<?php
$subtitle = null;
if (!empty($model->title_nominative)) {
    $subtitle = preg_replace('/\s*\([^)]*\)\s*$/u', '', (string)$model->title_nominative);
    $subtitle = preg_replace('/^(der|die|das)\s+/iu', '', trim((string)$subtitle));
    $subtitle = trim((string)$subtitle);
    if ($subtitle !== '') {
        $subtitle = mb_strtoupper(mb_substr($subtitle, 0, 1)) . mb_substr($subtitle, 1);
    }
    if ($subtitle === '' || mb_strtolower($subtitle) === mb_strtolower((string)$model->title)) {
        $subtitle = null;
    }
}
?>
<h1><?= $model->title ?></h1>
<?php if ($subtitle !== null): ?>
    <p class="text-muted" style="margin-top:-.25rem;"><?= Html::encode($subtitle) ?></p>
<?php endif; ?>

<div class="d-block d-md-none mb-3">
    <label class="form-label mb-1 small text-muted"><?= Yii::t('app', $model->category) ?></label>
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

    <div class="fretboardForm mb-4 p-3" style="background:#f8f8f8;border:1px solid #e5e5e5;border-radius:6px;max-width:42rem;">
        <div class="row g-2 align-items-end">
            <div class="col-12 col-xl-4">
                <label class="form-label mb-1 small text-muted" for="fretboardFormRoot">Grundton</label>
                <?php $roots = ['C', 'Db', 'D', 'Eb', 'E', 'F', 'F#', 'Gb', 'G', 'Ab', 'A', 'Bb', 'B'] ?>
                <?php echo Html::dropDownList('root', $root, array_combine($roots, $roots), ['id' => 'fretboardFormRoot', 'class' => 'form-select', 'onchange' => 'inputChanged();']) ?>
            </div>
            <div class="col-12 col-xl-4">
                <label class="form-label mb-1 small text-muted" for="fretboardFormStrings">Anzahl Saiten</label>
                <?php echo Html::dropDownList('strings', $strings, ['4' => '4','5' => '5','6' => '6'], ['id' => 'fretboardFormStrings', 'class' => 'form-select', 'onchange' => 'inputChanged();']) ?>
            </div>
            <div class="col-12 col-xl-4">
                <label class="form-label mb-1 small text-muted" for="fretboardFormExpand">Erweiterte Lage</label>
                <?php echo Html::dropDownList('expand', $expand, ['0' => 'Nein', '1' => 'Ja'], ['id' => 'fretboardFormExpand', 'class' => 'form-select', 'onchange' => 'inputChanged();']) ?>
            </div>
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

    <div class="mb-4 p-3" style="background:#f8f8f8;border:1px solid #e5e5e5;border-radius:6px;max-width:42rem;margin-bottom:1.5rem;">
        <div class="row g-2">
            <div class="col-6 col-md-3">
                <div class="small text-muted">Art</div>
                <div class="fw-semibold"><?php
                if ($model->category === 'tonleiter') {
                    echo 'Tonleiter';
                } elseif ($model->category === 'akkord') {
                    echo 'Akkord';
                } elseif ($model->category === 'arpeggio') {
                    echo 'Arpeggio';
                } elseif ($model->category === 'intervall') {
                    echo 'Intervall';
                }
                ?></div>
            </div>
            <div class="col-6 col-md-3">
                <div class="small text-muted">Grundton</div>
                <div class="fw-semibold"><?= Html::encode($root) ?></div>
            </div>
            <div class="col-6 col-md-3">
                <div class="small text-muted">Anzahl Töne</div>
                <div class="fw-semibold"><?= $model->category === 'tonleiter' ? count(explode('-', $model->notes)) - 1 : count(explode('-', $model->notes)) ?></div>
            </div>
            <div class="col-6 col-md-3">
                <div class="small text-muted">Saiten</div>
                <div class="fw-semibold"><?= Html::encode((string)$strings) ?></div>
            </div>
        </div>
        <hr class="my-2">
        <div class="mb-1">
            <div class="small text-muted mb-1">Noten</div>
            <div>
                <?php foreach ($notes as $note): ?>
                    <span style="display:inline-block;padding:.15rem .45rem;margin:0 .25rem .25rem 0;border:1px solid #ddd;border-radius:4px;background:#fff;font-size:.9rem;"><?= Html::encode($note[0]) ?></span>
                <?php endforeach; ?>
            </div>
        </div>
        <div>
            <div class="small text-muted mb-1">Intervalle</div>
            <div>
                <?php foreach ($notes as $note): ?>
                    <span style="display:inline-block;padding:.15rem .45rem;margin:0 .25rem .25rem 0;border:1px solid #ddd;border-radius:4px;background:#fff;font-size:.9rem;"><?= Html::encode($note[1]) ?></span>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

<?php if (!empty($model->fingering)): ?>
    <h2>Fingersatz</h2>
    <p>Der gängigste Fingersatz <?= $model->title_genitive ? $model->title_genitive : $model->categoryAsGenitive() ?> als verschiebbares Shape (Grundform ohne feste Lage/Saiten):</p>
    <?= app\features\fingering\ShapeWidget::widget(['fingering' => $model->fingering]) ?>
<?php endif; ?>

<h2>Griffbrett</h2>

<p>Alle Töne <?= $model->title_genitive ? $model->title_genitive : $model->categoryAsGenitive() ?> auf dem Griffbrett bis zum zwölften Bund:</p>



<div class="fretboard-view" style="margin-bottom:2rem;">
    <div class="fretboard-view__switch" role="group" aria-label="Griffbrett-Ansicht" style="display:inline-flex;gap:0;margin-bottom:.5rem;">
        <button type="button" class="fretboard-view__btn active" data-fretboard-view="notes">Noten</button>
        <button type="button" class="fretboard-view__btn" data-fretboard-view="intervals">Intervalle</button>
        <button type="button" class="fretboard-view__btn" data-fretboard-view="simple">Vereinfacht</button>
    </div>

    <div data-fretboard-panel="notes">
        <?= app\features\fingering\Widget::widget([
                'colors' => 'diatonic',
                'strings' => $FRETBOARD_STRINGS,
                'frets' => $FRETBOARD_FRETS,
                'notes' => array_map(fn($note) => $note['coord'] . '-' . $note['note'], $fingerings),
                'root' => $rootFingering
        ]); ?>
    </div>
    <div data-fretboard-panel="intervals" style="display:none;">
        <?= app\features\fingering\Widget::widget([
                'colors' => 'diatonic',
                'strings' => $FRETBOARD_STRINGS,
                'frets' => $FRETBOARD_FRETS,
                'notes' => array_map(fn($note) => $note['coord'] . '-' . $note['label'], $fingerings),
                'root' => $rootFingering
        ]); ?>
    </div>
    <div data-fretboard-panel="simple" style="display:none;">
        <?= app\features\fingering\Widget::widget([
                'colors' => 'diatonic',
                'strings' => $FRETBOARD_STRINGS,
                'frets' => $FRETBOARD_FRETS,
                'notes' => array_map(fn($note) => $note['coord'] . '-' . $model::convertNotesToOldFormat($note['label']), $fingerings),
                'root' => $rootFingering
        ]); ?>
    </div>
</div>
<script>
(function () {
    var buttons = document.querySelectorAll('[data-fretboard-view]');
    var panels = document.querySelectorAll('[data-fretboard-panel]');
    if (!buttons.length) return;
    buttons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            var view = btn.getAttribute('data-fretboard-view');
            buttons.forEach(function (b) { b.classList.toggle('active', b === btn); });
            panels.forEach(function (p) { p.style.display = p.getAttribute('data-fretboard-panel') === view ? '' : 'none'; });
        });
    });
})();
</script>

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
            $noteObj = tebe\tonal\note\get($noteName);
            $naturalPcs = [0, 2, 4, 5, 7, 9, 11];
            $naturalPc = $naturalPcs[$noteObj->step] ?? 0;
            $octave = (int)(($soundingPitch - $naturalPc - $noteObj->alt) / 12) - 1;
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
        <?php $isFirstPosition = true; ?>
        <?php foreach ($allPossibilitites as $pos => $possibilitiesPerPosition): ?>
            <details class="fingering-position"<?= $isFirstPosition ? ' open' : '' ?>>
                <summary class="fingering-position__summary">
                    <span>Lage <?= (int)$pos ?></span>
                    <span class="fingering-position__count"><?= count($possibilitiesPerPosition) ?> <?= count($possibilitiesPerPosition) === 1 ? 'Fingersatz' : 'Fingersätze' ?></span>
                </summary>
                <div class="fingering-position__body">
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
                </div>
            </details>
            <?php $isFirstPosition = false; ?>
        <?php endforeach; ?>
    <?php endif; ?>

    <?php if (!empty($model->abstract)): ?>
        <div class="markdown" style="margin-top:1rem;"><?= Markdown::process($model->abstract) ?></div>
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
        margin-bottom: 1.25rem;
    }
    .fretboard-view .fretboard { margin-bottom: 0; }
    .fretboard-view__btn { appearance:none; border:1px solid #bbb; background:#fff; color:#333; padding:.3rem .7rem; font:inherit; font-size:.9rem; line-height:1.2; cursor:pointer; margin-left:-1px; }
    .fretboard-view__btn:first-child { margin-left:0; border-radius:4px 0 0 4px; }
    .fretboard-view__btn:last-child { border-radius:0 4px 4px 0; }
    .fretboard-view__btn.active { background:#f0f0f0; color:#111; border-color:#999; font-weight:600; position:relative; }
    .fretboardForm select, select.form-select { width:100%; padding:.45rem .6rem; border:1px solid #ccc; border-radius:4px; font:inherit; background-color:#fff; color:#333; appearance:auto; -webkit-appearance:menulist; }
    .fretboardForm label, .form-label { display:block; margin-bottom:.25rem; font-size:.9rem; color:#666; }
    .fingering-position { border:1px solid #e5e5e5; border-radius:6px; margin-bottom:.5rem; background:#fff; }
    .fingering-position:last-of-type { margin-bottom:1rem; }
    .fingering-position__summary { cursor:pointer; padding:.55rem .75rem; font-weight:600; list-style:none; display:flex; justify-content:space-between; gap:1rem; }
    .fingering-position__summary::-webkit-details-marker { display:none; }
    .fingering-position__summary:hover { background:#f8f8f8; }
    .fingering-position__count { color:#666; font-weight:normal; font-size:.9rem; }
    .fingering-position__body { padding:.25rem .75rem .25rem; }
    .fingering-position__body .fretboard { margin-bottom: 1rem; }
</style>
<script>
    function inputChanged() {
        const root = document.getElementById('fretboardFormRoot').value;
        const strings = document.getElementById('fretboardFormStrings').value;
        const expand = document.getElementById('fretboardFormExpand').value;
        const hash = '#root=' + root + '&strings=' + strings + '&expand=' + expand;
        if (location.hash === hash) {
            sendForm(hash);
        } else {
            window.location.hash = hash;
        }
    }

    function sendForm(hash) {
        const params = new URLSearchParams(hash.substring(1));
        if (!(params.has('root') && params.has('strings') && params.has('expand'))) {
            return;
        }

        // Create a form
        const form = document.createElement("form");
        form.method = "POST";
        form.action = window.location.pathname;

        const csrfInput = document.createElement("input");
        csrfInput.type = "hidden";
        csrfInput.name = (window.yii && yii.getCsrfParam) ? yii.getCsrfParam() : '_csrf';
        csrfInput.value = (window.yii && yii.getCsrfToken) ? yii.getCsrfToken() : document.head.querySelector("[name~=csrf-token][content]").content;
        form.appendChild(csrfInput);

        const rootInput = document.createElement("input");
        rootInput.type = "hidden";
        rootInput.name = "root";
        rootInput.value = params.get('root');
        form.appendChild(rootInput);

        const stringsInput = document.createElement("input");
        stringsInput.type = "hidden";
        stringsInput.name = "strings";
        stringsInput.value = params.get('strings');
        form.appendChild(stringsInput);

        const expandInput = document.createElement("input");
        expandInput.type = "hidden";
        expandInput.name = "expand";
        expandInput.value = params.get('expand');
        form.appendChild(expandInput);

        document.body.appendChild(form);
        form.submit();
    }

    window.addEventListener("hashchange", () => {
        if (location.hash) {
            sendForm(location.hash);
        }
    });

    const loadedHash = '#root=<?= $root ?>&strings=<?= $strings ?>&expand=<?= $expand ?>';
    if ((location.hash !== '') && (loadedHash !== location.hash)) {
        sendForm(location.hash);
    } else {
        // keep selected state in hash (and restore after POST reload)
        if (location.hash !== loadedHash) {
            history.replaceState(null, '', loadedHash);
        }
    }
</script>
