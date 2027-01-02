<?php

/**
 * @var app\features\lesson\models\Lesson[] $models
 * @var bool $filterable
 */

use app\features\widgets\ListView;
use app\helpers\Html;
use yii\widgets\Spaceless;

$tagCounts = [];
if ($filterable) {
    foreach ($models as $model) {
        foreach ($model->getTagsAsArray() as $tag) {
            $tag = trim($tag);
            if ($tag === '') {
                continue;
            }
            $tagCounts[$tag] = ($tagCounts[$tag] ?? 0) + 1;
        }
    }
    uksort($tagCounts, static function (string $a, string $b) use ($tagCounts): int {
        $cmp = $tagCounts[$b] <=> $tagCounts[$a];
        return $cmp !== 0 ? $cmp : strnatcasecmp($a, $b);
    });
}
?>
<?php Spaceless::begin() ?>

<?php if ($filterable): ?>
    <div class="lesson-filter" data-lesson-filter>
        <div class="lesson-filter__search">
            <input id="lesson-filter-search" class="lesson-filter__input" type="search" placeholder="Eintrag suchen …" aria-label="Liste durchsuchen" autocomplete="off" data-lesson-filter-search>
        </div>
        <?php if (count($tagCounts) > 0): ?>
            <div class="lesson-filter__tags" role="group" aria-label="Nach Tags filtern">
                <span class="lesson-filter__tags-label">Tags:</span>
                <?php foreach ($tagCounts as $tag => $count): ?>
                    <button type="button" class="lesson-filter__tag" data-lesson-filter-tag="<?= Html::encode($tag) ?>" aria-pressed="false">
                        <?= Html::encode($tag) ?> <span class="lesson-filter__tag-count"><?= (int)$count ?></span>
                    </button>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <div class="lesson-filter__meta">
            <p class="lesson-filter__status" data-lesson-filter-status aria-live="polite"></p>
        </div>
    </div>
<?php endif; ?>

<?= ListView::widget([
    "ratingStyle" => "none",
    "ratingContext" => "lesson",
    "models" => $models,
    "filterable" => $filterable,
]) ?>

<?php Spaceless::end(); ?>

<style>
    .lesson-filter { margin: 1rem 0 1.25rem; }
    .lesson-filter__search { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem; }
    .lesson-filter__input { flex: 0 1 24rem; width: 100%; max-width: 24rem; padding: .5rem .65rem; border: 1px solid #ccc; border-radius: 4px; font: inherit; box-sizing: border-box; }
    .lesson-filter__tags { display: flex; flex-wrap: wrap; align-items: center; gap: .4rem; margin-top: .75rem; }
    .lesson-filter__tags-label { color: #555; font-size: .85rem; font-weight: 600; }
    .lesson-filter__tag { padding: .25rem .55rem; border: 1px solid #d6d3ce; border-radius: 999px; background: #fff; color: #3f3d38; font: inherit; font-size: .82rem; line-height: 1.2; cursor: pointer; }
    .lesson-filter__tag:hover { border-color: #b9b6b0; }
    .lesson-filter__tag:disabled { border-color: #e8e6e2; color: #b5b2ac; cursor: default; }
    .lesson-filter__tag[aria-pressed="true"] { border-color: #e04a33; background: #e04a33; color: #fff; }
    .lesson-filter__tag-count { display: inline-block; min-width: 2ch; font-size: .85em; font-variant-numeric: tabular-nums; text-align: right; opacity: .65; }
    .lesson-filter__meta { display: flex; flex-wrap: wrap; align-items: center; gap: .75rem; margin-top: .65rem; }
    .lesson-filter__status { margin: 0; color: #666; font-size: .88rem; }
</style>

<?php if ($filterable): ?>
<script>
(function () {
    var root = document.querySelector('[data-lesson-filter]');
    if (!root) return;
    var list = document.querySelector('[data-filter-list]');
    if (!list) return;

    var items = Array.prototype.slice.call(list.querySelectorAll('.lesson-filter-item'));
    var search = root.querySelector('[data-lesson-filter-search]');
    var tagButtons = Array.prototype.slice.call(root.querySelectorAll('[data-lesson-filter-tag]'));
    var status = root.querySelector('[data-lesson-filter-status]');
    var activeTags = [];
    var total = items.length;

    function normalize(value) {
        return (value || '').toLocaleLowerCase('de-DE');
    }

    function parseTags(item) {
        try {
            return JSON.parse(item.getAttribute('data-filter-tags') || '[]').map(normalize);
        } catch (e) {
            return [];
        }
    }

    function applyFilter() {
        var query = normalize(search.value.trim());
        var shown = 0;

        items.forEach(function (item) {
            var searchText = normalize(item.getAttribute('data-filter-search') || '');
            var tags = parseTags(item);
            var matches = !query || searchText.indexOf(query) !== -1;
            if (matches) {
                for (var i = 0; i < activeTags.length; i++) {
                    if (tags.indexOf(activeTags[i]) === -1) {
                        matches = false;
                        break;
                    }
                }
            }

            item.style.display = matches ? '' : 'none';
            var previous = item.previousElementSibling;
            if (previous && previous.tagName === 'HR') {
                previous.style.display = (matches && shown > 0) ? '' : 'none';
            }
            if (matches) {
                shown++;
            }
        });

        updateTagButtons();

        var filtered = query !== '' || activeTags.length > 0;
        if (status) {
            if (!filtered) {
                status.textContent = total + ' Einträge';
            } else if (shown === 0) {
                status.textContent = 'Keine Einträge gefunden.';
            } else {
                status.textContent = shown + ' von ' + total + ' Einträgen';
            }
        }
    }

    // Trichter: Tags ohne Treffer ausgrauen statt ausblenden, damit nichts umbricht
    function updateTagButtons() {
        var counts = Object.create(null);
        items.forEach(function (item) {
            if (item.style.display === 'none') return;
            parseTags(item).forEach(function (tag) {
                counts[tag] = (counts[tag] || 0) + 1;
            });
        });

        tagButtons.forEach(function (button) {
            var tag = normalize(button.getAttribute('data-lesson-filter-tag'));
            var count = counts[tag] || 0;
            button.querySelector('.lesson-filter__tag-count').textContent = count;
            // aktive Tags bleiben klickbar, damit man sie wieder abwählen kann
            button.disabled = count === 0 && activeTags.indexOf(tag) === -1;
        });
    }

    search.addEventListener('input', applyFilter);

    tagButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            var tag = normalize(button.getAttribute('data-lesson-filter-tag'));
            var index = activeTags.indexOf(tag);
            if (index === -1) {
                activeTags.push(tag);
            } else {
                activeTags.splice(index, 1);
            }
            button.setAttribute('aria-pressed', index === -1 ? 'true' : 'false');
            applyFilter();
        });
    });

    applyFilter();
})();
</script>
<?php endif; ?>
