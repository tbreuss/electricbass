<?php

/**
 * @var yii\data\Pagination $pagination
 * @var yii\web\View $this
 * @var array<string, string> $filter
 * @var yii\data\Sort $sort
 * @var app\features\album\models\Album[] $models
 * @var app\features\album\models\Album[] $latest
 * @var app\features\album\models\Album[] $popular
 * @var array{applied: array<string, mixed>, defaults: array<string, mixed>} $urlFragments
 */

use app\features\rating\RatingReadOnly;
use app\features\widgets\CanonicalLink;
use app\features\widgets\LinkPager;
use app\features\widgets\ListSummary;
use app\helpers\Html;
use app\helpers\Url;

?>

<?php
$this->title = 'Bass-Alben | Katalog';
$this->params['breadcrumbs'][] = ['label' => 'Katalog', 'url' => Url::to(['catalog/overview'])];
$this->params['breadcrumbs'][] = 'Bass-Alben';

$this->params['pageTitle'] = sprintf('Inspirierende Musikalben von E-Bassist*innen (%d/%d)', $pagination->page + 1, $pagination->pageCount);
$this->params['metaDescription'] = sprintf('Inspirierende und hörenswerte Musikalben berühmter E-Bassisten. Unentdeckte Alben und Songs von Bassisten wie du und ich (Seite %d von %d)', $pagination->page + 1, $pagination->pageCount);
CanonicalLink::widget(['isPaginated' => true]);
?>

<div class="content">

    <h1>Musikalben von E-Bassisten</h1>

    <?php foreach ($filter as $key => $value): ?>
        <p>Gefiltert nach <?= Yii::t('app', $key) ?>:
            <?= $value ?> <?= Html::a('[x]', ['album/index']) ?>
        </p>
    <?php endforeach; ?>

    <?= ListSummary::widget(['pagination' => $pagination, 'sort' => $sort]) ?>

    <div class="row albumlist">
        <?php foreach ($models as $i => $model): ?>
            <div class="col-6 col-sm-4 col-md-6 col-lg-4 albumlist__cell">
                <a href="<?= $model->url ?>" class="albumlist__link">
                    <?php if ($model->hasDefaultImage()): ?>
                        <?= Html::resizeImage($model->getDefaultImage(), 290, 580, ["class" => "img-fluid albumlist__cover", "alt" => $model->fullTitle, "loading" => "lazy"]) ?>
                    <?php else: ?>
                        <?= Html::img('/img/bg.png', ["width" => 290, "height" => 290, "class" => "img-fluid albumlist__cover", "alt" => $model->fullTitle]) ?>
                    <?php endif; ?>
                    <?= RatingReadOnly::widget(["style" => "none", "tableName" => "album", "tableId" => $model->id]) ?>
                    <div class="albumlist__title"><?= $model->title ?></div>
                    <div class="albumlist__artist"><?= $model->artist ?></div>
                </a>
                <?php if (!empty($model->asin)): ?>
                    <a class="cataloglist__buy" href="<?= Url::to(['/affiliate/index', 'type' => 'album', 'id' => $model->id, 'placement' => 'listing']) ?>" target="_blank" rel="nofollow sponsored noopener">Bei Amazon kaufen<svg class="cataloglist__buyIcon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path></svg></a>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>

</div>

<?= LinkPager::widget(['pagination' => $pagination]) ?>

<?= $this->render('@app/features/_partials/faceted-navigation', ['applied' => $urlFragments['applied'], 'defaults' => $urlFragments['defaults']]) ?>

<?php $this->beginBlock('sidebar') ?>

<h3 class="sidebarWidget__title"><?= Html::a('Übersicht von A-Z anzeigen', ['/album/all']) ?></h3>

<?= $this->render('_articles', ['title' => 'Aktuelle Musikalben', 'models' => $latest]) ?>

<?= $this->render('_articles', ['title' => 'Beliebte Musikalben', 'models' => $popular]) ?>

<?php $this->endBlock() ?>
