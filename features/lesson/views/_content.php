<?php
/**
 * @var yii\web\View $this
 * @var app\features\lesson\models\Lesson $model
 * @var array $breadcrumbs
 * @var string $content
 * @var app\features\lesson\models\Lesson[] $children
 * @var bool $showTitle
 * @phpstan-var array<int, array{"label": string, "url": string}> $breadcrumbs
 */
?>
<div class="content">
    <?php if (!empty($showTitle)): ?>
        <h1><?= $model->title ?></h1>
    <?php endif; ?>
    <?php if (!empty($children)): ?>
        <?= app\features\widgets\ListView::widget(["ratingStyle" => "none", "ratingContext" => "lesson", "models" => $children]) ?>

        <?= $this->render('@app/features/_partials/meta', [
            'categories' => $breadcrumbs,
            'tags' => $model->tags,
        ]); ?>
    <?php elseif (!empty($model->text)): ?>
        <?php
        $isListPage = in_array($model->url, ['/tools'], true);
        $rendered = $content;
        if ($isListPage) {
            $rendered = str_replace('<h3>', '<h3 class="title">', $rendered);
            $parts = preg_split('/<hr\s*\/?>/i', $rendered);
            $rows = [];
            foreach ($parts as $part) {
                $part = trim($part);
                if ($part === '') {
                    continue;
                }
                $rows[] = '<div class="row"><div class="col-sm-12">' . $part . '</div></div>';
            }
            $rendered = implode('<hr>', $rows);
        }
        ?>
        <div class="widget <?= $isListPage ? 'widget-listview' : 'widget-parser' ?>"><?= $rendered ?></div>
        <?php if ($model->hasChanges()): ?>
            <div class="changes">
                <h3 class="changes__title">Änderungen</h3>
                <ul class="changes__list">
                    <?php foreach ($model->getChanges() as $change): ?>
                        <li class="changes__listItem"><?= $change['date'] ?> <?= $change['text'] ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        <?= $this->render('@app/features/_partials/meta', [
            'categories' => $breadcrumbs,
            'tags' => $model->tags,
        ]); ?>
    <?php endif; ?>
</div>

<?php if (!empty($model->text)): ?>
    <?= app\features\rating\RatingShare::widget(["tableName" => "lesson", "tableId" => $model->id]) ?>
<?php else: ?>
    <?= app\features\rating\RatingReadOnly::widget(["tableName" => "lesson", "tableId" => $model->id]) ?>
<?php endif; ?>

<?= app\features\comment\Widget::widget(["tableName" => "lesson", "tableId" => $model->id]) ?>

<?= \app\features\widgets\Hits::widget(["tableName" => "lesson", "tableId" => $model->id]) ?>
