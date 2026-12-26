<?php

/**
 * @var yii\web\View $this
 * @var app\features\glossary\models\Glossar[] $glossars
 * @var string $selectedCategory
 */

use app\helpers\Html;

$this->title = 'Glossar';
$this->params['breadcrumbs'][] = $this->title;

$items = array_values($glossars);
usort($items, static function ($a, $b): int {
    return strnatcasecmp($a->title, $b->title);
});

$groups = [];
foreach ($items as $glossar) {
    $title = trim((string)$glossar->title);
    $first = mb_substr($title, 0, 1, 'UTF-8');
    $upper = mb_strtoupper($first, 'UTF-8');
    $normalized = strtr($upper, [
        'Ä' => 'A',
        'Ö' => 'O',
        'Ü' => 'U',
    ]);
    if (!preg_match('/[A-Z]/', $normalized)) {
        $normalized = '#';
    }
    $groups[$normalized][] = $glossar;
}
ksort($groups);
$letters = array_keys($groups);

$heading = 'E-Bass-Glossar';
if (!empty($selectedCategory) && !empty($items)) {
    $categoryName = (string)$items[0]->category;
    $heading = $categoryName;
    $this->title = $categoryName . ' | ' . $this->title;
    $this->params['breadcrumbs'][count($this->params['breadcrumbs']) - 1] = ['label' => 'Glossar', 'url' => ['/glossary/index']];
    $this->params['breadcrumbs'][] = $categoryName;
}
?>

<div class="content">

    <h1><?= Html::encode($heading) ?></h1>

    <?php if (empty($selectedCategory)): ?>
        <p>Dieses Glossar erklärt die wichtigsten Fachbegriffe rund um den E-Bass, seine Ausrüstung und das Spielen. Fehlt ein Begriff? <?= Html::a('Sende mir eine kurze E-Mail', ['/contact/index']) ?>.</p>
    <?php else: ?>
        <p><?= count($items) ?> <?= count($items) === 1 ? 'Begriff' : 'Begriffe' ?> in dieser Kategorie.</p>
    <?php endif; ?>

    <div class="glossary-filter">
        <input id="glossary-filter-input" class="glossary-filter__input" type="search" placeholder="Begriff suchen …" aria-label="Begriff suchen" autocomplete="off">
    </div>

    <p class="glossary-az" id="glossary-az">
        <?php foreach ($letters as $letter): ?>
            <a href="#letter-<?= Html::encode($letter) ?>" data-letter="<?= Html::encode($letter) ?>"><?= Html::encode($letter) ?></a>
        <?php endforeach; ?>
    </p>

    <p id="glossary-filter-empty" class="glossary-filter__empty" style="display:none;">Kein Begriff gefunden.</p>

    <?php foreach ($groups as $letter => $groupItems): ?>
        <section class="glossary-group" data-letter="<?= Html::encode($letter) ?>">
            <h3 class="glossary-letter" id="letter-<?= Html::encode($letter) ?>"><?= Html::encode($letter) ?></h3>
            <ul class="glossary-list">
                <?php foreach ($groupItems as $glossar): ?>
                    <?php
                    $teaser = preg_replace('/\s+/u', ' ', trim(strip_tags((string)$glossar->abstract)));
                    ?>
                    <li data-title="<?= Html::encode(mb_strtolower($glossar->title, 'UTF-8')) ?>">
                        <?= Html::a($glossar->title, $glossar->url) ?>
                        <?php if ($teaser !== ''): ?>
                            <span class="glossary-list__teaser"><?= Html::encode($teaser) ?></span>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endforeach; ?>
</div>

<style>
    .glossary-filter { margin:1rem 0 .75rem; max-width:24rem; }
    .glossary-filter__input { width:100%; padding:.5rem .65rem; border:1px solid #ccc; border-radius:4px; font:inherit; }
    .glossary-filter__empty { margin:.5rem 0 1rem; color:#666; }
    .glossary-az { display:flex; flex-wrap:wrap; gap:.35rem .75rem; margin:1rem 0 1.5rem; }
    .glossary-az a { color: inherit; font-weight:600; text-decoration:none; }
    .glossary-az a:hover { text-decoration:underline; }
    .glossary-letter { margin:1.25rem 0 .5rem; padding-bottom:.2rem; border-bottom:1px solid #ddd; }
    .glossary-list { columns:2 18rem; column-gap:2rem; margin:0 0 1rem; padding-left:0; list-style:none; }
    .glossary-list li { break-inside:avoid; margin:0 0 .55rem; }
    .glossary-list a { color: inherit; text-decoration:none; font-weight:600; }
    .glossary-list a:hover { text-decoration:underline; }
    .glossary-list__teaser {
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        color:#666;
        font-size:.9em;
        line-height:1.35;
        margin-top:.1rem;
    }
</style>

<script>
(function () {
    var input = document.getElementById('glossary-filter-input');
    if (!input) return;
    var groups = Array.prototype.slice.call(document.querySelectorAll('.glossary-group'));
    var letterLinks = Array.prototype.slice.call(document.querySelectorAll('#glossary-az a[data-letter]'));
    var empty = document.getElementById('glossary-filter-empty');

    function normalize(value) {
        return (value || '').toLowerCase();
    }

    function applyFilter() {
        var query = normalize(input.value.trim());
        var totalVisible = 0;

        groups.forEach(function (group) {
            var items = Array.prototype.slice.call(group.querySelectorAll('li[data-title]'));
            var visibleInGroup = 0;
            items.forEach(function (item) {
                var title = normalize(item.getAttribute('data-title'));
                var match = query === '' || title.indexOf(query) !== -1;
                item.style.display = match ? '' : 'none';
                if (match) visibleInGroup++;
            });
            group.style.display = visibleInGroup > 0 ? '' : 'none';
            totalVisible += visibleInGroup;
        });

        letterLinks.forEach(function (link) {
            var letter = link.getAttribute('data-letter');
            var group = document.querySelector('.glossary-group[data-letter="' + letter + '"]');
            var visible = group && group.style.display !== 'none';
            link.style.display = visible ? '' : 'none';
        });

        if (empty) empty.style.display = (query !== '' && totalVisible === 0) ? '' : 'none';
    }

    input.addEventListener('input', applyFilter);
})();
</script>
