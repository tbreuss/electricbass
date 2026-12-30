<?php

/**
 * @var string $ratingContext
 * @var string $ratingStyle
 * @var bool $filterable
 * @var app\features\blog\models\Blog[]|app\features\lesson\models\Lesson[] $models
 */

use app\features\rating\RatingReadOnly;
use app\helpers\Html;
use yii\helpers\Json;
use yii\helpers\Markdown;

?>

<?php /* Siehe http://www.bootply.com/KYX5whhXoh */ ?>
<div class="widget widget-listview"<?= $filterable ? ' data-filter-list' : '' ?>>
    <?php foreach ($models as $i => $model): ?>
        <?php
        $rowOptions = [];
        if ($filterable) {
            $tags = method_exists($model, 'getTagsAsArray') ? $model->getTagsAsArray() : [];
            $searchText = trim($model->title . ' ' . strip_tags((string)$model->abstract) . ' ' . implode(' ', $tags));
            $rowOptions = [
                'data-filter-search' => mb_strtolower($searchText, 'UTF-8'),
                'data-filter-tags' => Json::encode(array_values($tags)),
            ];
        }
        ?>
        <?php if ($i > 0) {
            echo "<hr>";
        } ?>

        <div class="row<?= $filterable ? ' lesson-filter-item' : '' ?>"<?= $rowOptions ? ' ' . Html::renderTagAttributes($rowOptions) : '' ?>>
            <?php if ($model->hasDefaultImage()): ?>
                <div class="col-sm-3">
                    <a href="<?= $model->url ?>">
                        <?= Html::resizeImage($model->getDefaultImage(), 290, 580, ["class" => "img-fluid", "alt" => $model->title, "loading" => "lazy"]) ?>
                    </a>
                </div>
                <div class="col-sm-9">
                    <h3 class="title"><a href="<?= $model->url ?>"><?= $model->title ?></a></h3>
                    <?php /*<p class="text-muted"><span class="glyphicon glyphicon-lock"></span> Available Exclusively for Premium
                        Members</p>*/ ?>
                    <?= RatingReadOnly::widget(["style" => $ratingStyle, "tableName" => $ratingContext, "tableId" => $model->id]) ?>
                    <?php /*if (!empty($model->modified)): ?>
                        <p class="text-muted"><span class="glyphicon glyphicon-calendar"></span> <?= Yii::$app->formatter->asDate($model->modified, 'long') ?></p>
                    <?php endif;*/ ?>
                    <p><?= strip_tags(Markdown::process($model->abstract)) ?></p>
                    <?php /*<p class="text-muted">Presented by <a href="#">Ellen Richey</a></p>*/ ?>
                </div>
            <?php else: ?>
                <div class="col-sm-12">
                    <h3 class="title"><a href="<?= $model->url ?>"><?= $model->title ?></a></h3>
                    <?= RatingReadOnly::widget(["style" => $ratingStyle, "tableName" => $ratingContext, "tableId" => $model->id]) ?>
                    <?php /*if (!empty($model->modified)): ?>
                        <p class="text-muted"><span class="glyphicon glyphicon-calendar"></span> <?= Yii::$app->formatter->asDate($model->modified, 'long') ?></p>
                    <?php endif;*/ ?>
                    <p><?= strip_tags(Markdown::process($model->abstract)) ?></p>
                    <?php /*<p class="text-muted">Presented by <a href="#">Ellen Richey</a></p>*/ ?>
                </div>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>
