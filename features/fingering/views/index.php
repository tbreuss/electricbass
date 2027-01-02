<?php

/**
 * @var yii\web\View $this
 * @var string $category
 * @var string $categoryLabel
 * @var string $categoryPlural
 * @var app\features\fingering\models\Fingering[] $models
 * @var array<string,int> $counts
 */

$this->title = 'Fingersätze für E-Bass';
$this->params['breadcrumbs'][] = ['label' => 'Werkzeuge', 'url' => '/tools'];
if (count($models) > 0) {
    $this->params['breadcrumbs'][] = ['label' => 'Fingersätze', 'url' => ['fingering/index']];
    $this->params['breadcrumbs'][] = $categoryPlural;
} else {
    $this->params['breadcrumbs'][] = 'Fingersätze';
}

$categories = [
    'arpeggio' => [
        'title' => 'Arpeggios',
        'description' => 'Griffbilder für Akkordtöne über das Griffbrett – als Basis für Grooves, Fills und Walking Bass.',
    ],
    'intervall' => [
        'title' => 'Intervalle',
        'description' => 'Grundabstände zwischen zwei Tönen – zum Trainieren von Gehör, Lage und Griffgefühl.',
    ],
    'tonleiter' => [
        'title' => 'Tonleitern',
        'description' => 'Die wichtigsten Skalen als Fingersatz – von Dur/Moll bis zu Modi und Pentatonik.',
    ],
];
?>

<?php if (count($models) > 0): ?>
    <?php $this->beginBlock('sidebar') ?>
<div class="sidebarWidget d-none d-md-block">
    <h3 class="sidebarWidget__title">Kategorien</h3>
    <ul class="sidebarWidget__list sidebarWidget__list--filter">
        <?php foreach ($categories as $key => $meta): ?>
            <li class="sidebarWidget__item<?= $category === $key ? ' is-active' : '' ?>">
                <a class="sidebarWidget__link" href="<?= app\helpers\Url::to(['/fingering/index', 'category' => $key]) ?>">
                    <span class="sidebarWidget__label"><?= $meta['title'] ?></span>
                    <span class="sidebarWidget__count"><?= (int)($counts[$key] ?? 0) ?></span>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
</div>
    <?php $this->endBlock() ?>
<?php endif; ?>

<?php if (count($models) === 0): ?>
    <div class="content">
        <h1>Fingersätze</h1>
        <p class="lead" style="font-size:1.05rem;">Griffbilder für die linke Hand – für Intervalle, Arpeggios und Tonleitern auf vier-, fünf- und sechssaitigen E-Bässen.</p>

        <div class="row g-3 mt-1 mb-4">
            <?php foreach ($categories as $key => $meta): ?>
                <div class="col-12 col-md-4">
                    <a href="<?= app\helpers\Url::to(['/fingering/index', 'category' => $key]) ?>" class="d-flex flex-column h-100 w-100 text-decoration-none p-3 fingering-overview-card" style="color:#222;border:1px solid #e5e5e5;border-radius:6px;">
                        <h2 class="h5 mb-1" style="color:#111;"><?= app\helpers\Html::encode($meta['title']) ?> <span class="text-muted" style="font-size:.85em;font-weight:normal;">(<?= (int)($counts[$key] ?? 0) ?>)</span></h2>
                        <p class="text-muted mb-2" style="font-size:.95rem;"><?= app\helpers\Html::encode($meta['description']) ?></p>
                        <span class="mt-auto" style="font-size:.9rem;">Ansehen →</span>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
        <style>.fingering-overview-card:hover{background:#f8f8f8;border-color:#ccc;}</style>
    </div>
<?php else: ?>
    <h1>Fingersätze: <?= app\helpers\Html::encode($categoryPlural) ?></h1>
    <p class="text-muted"><?= (int)($counts[$category] ?? count($models)) ?> Fingersätze für vier-, fünf- und sechssaitige E-Bässe.</p>

    <div class="glossary-filter" style="margin:1rem 0 .75rem; max-width:24rem;">
        <input id="fingeringFilter" class="glossary-filter__input" type="search" placeholder="Fingersatz suchen …" aria-label="Fingersatz suchen" autocomplete="off" data-fingering-filter style="width:100%; padding:.5rem .65rem; border:1px solid #ccc; border-radius:4px; font:inherit;">
    </div>

    <p id="fingeringFilterStatus" class="small text-muted mb-2" aria-live="polite" style="display:none;"></p>

    <div class="row g-3 mb-4" id="fingeringGrid">
    <?php foreach ($models as $model): ?>
        <div class="col-12 col-md-6 fingering-card" data-title="<?= app\helpers\Html::encode(mb_strtolower($model->title)) ?>">
            <a href="<?= $model->url ?>" class="d-block h-100 text-decoration-none py-2 fingering-card__link" style="color:#222;">
                <div>
                    <div class="fw-semibold mb-2" style="color:#111;"><?= app\helpers\Html::encode($model->title) ?></div>
                    <div style="pointer-events:none;">
                        <?= app\features\fingering\ShapeWidget::widget([
                                'fingering' => $model->fingering,
                                'marginBottom' => '0',
                        ]) ?>
                    </div>
                </div>
            </a>
        </div>
    <?php endforeach ?>
    </div>

    <style>
    .fingering-card__link { border-radius: 6px; padding-left: .5rem; padding-right: .5rem; margin-left: -.5rem; margin-right: -.5rem; }
    .fingering-card__link:hover { background: #f8f8f8; }
    </style>



    <?php
    $this->registerJs(<<<'JS'
    (function () {
        var inputs = document.querySelectorAll('[data-fingering-filter]');
        var cards = document.querySelectorAll('.fingering-card');
        var status = document.getElementById('fingeringFilterStatus');
        if (!inputs.length || !cards.length) return;

        function apply(value) {
            var q = (value || '').toLowerCase().trim();
            var shown = 0;
            cards.forEach(function (card) {
                var title = card.getAttribute('data-title') || '';
                var match = !q || title.indexOf(q) !== -1;
                card.style.display = match ? '' : 'none';
                if (match) shown++;
            });
            if (status) {
                if (!q) {
                    status.textContent = '';
                    status.style.display = 'none';
                } else if (shown === 0) {
                    status.textContent = 'Kein Fingersatz gefunden.';
                    status.style.display = '';
                } else {
                    status.textContent = shown + ' von ' + cards.length + ' angezeigt';
                    status.style.display = '';
                }
            }
            inputs.forEach(function (input) {
                if (input.value !== value) input.value = value;
            });
        }

        inputs.forEach(function (input) {
            input.addEventListener('input', function (e) {
                apply(e.target.value);
            });
        });
    })();
    JS
    );
    ?>
<?php endif ?>
