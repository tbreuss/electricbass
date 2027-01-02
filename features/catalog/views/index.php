<?php

/**
 * @var yii\web\View $this
 * @var string $title
 * @var string $sidebarTitle
 * @var string $pageTitle
 * @var string $metaDescription
 * @var yii\data\Pagination $pagination
 * @var string $category
 * @var yii\data\Sort $sort
 * @var array<string, string> $filter
 * @var app\features\catalog\models\Catalog[] $models
 * @var app\features\catalog\models\Catalog[] $latest
 * @var app\features\catalog\models\Catalog[] $popular
 * @var array{applied: array<string, mixed>, defaults: array<string, mixed>} $urlFragments
 */

use app\features\widgets\CanonicalLink;
use app\features\widgets\LinkPager;
use app\features\widgets\ListSummary;
use app\helpers\Html;
use app\helpers\Url;

?>

<?php
$this->title = $title . ' | Katalog';
$this->params['breadcrumbs'][] = ['label' => 'Katalog', 'url' => ['catalog/overview']];
$this->params['breadcrumbs'][] = $title;
$this->params['pageTitle'] = $pageTitle;
$this->params['metaDescription'] = $metaDescription;
CanonicalLink::widget(['isPaginated' => true, 'keepParams' => ['category']]);
?>

<div class="content">

    <h1><?= $title ?></h1>

    <?php foreach ($filter as $key => $value): ?>
        <p>Gefiltert nach <?= Yii::t('app', $key) ?>: <?= $value ?> <?= Html::a('[x]', ['catalog/index', 'category' => $category]) ?></p>
    <?php endforeach; ?>

    <?= ListSummary::widget(['pagination' => $pagination, 'sort' => $sort]) ?>

    <div class="row cataloglist">
        <?php foreach ($models as $i => $model): ?>
            <?php $emptyClass = $model->hasDefaultImage() ? '' : 'cataloglist__link--empty' ?>
            <div class="col-6 col-sm-4 col-md-6 col-lg-4 col-xl-3 cataloglist__cell">
                <a href="<?= $model->url ?>" class="cataloglist__link <?= $emptyClass ?>">
                    <?php if ($model->hasDefaultImage()): ?>
                        <?= Html::resizeImage($model->getDefaultImage(), 290, 580, ["class" => "img-fluid cataloglist__cover", "alt" => $model->title, "loading" => "lazy"]) ?>
                    <?php else: ?>
                        <img class="img-fluid cataloglist__cover" src="<?= Yii::getAlias('@web') ?>/media/katalog/placeholder.svg" alt="<?= Html::encode($model->title) ?>" loading="lazy" width="290" height="387">
                    <?php endif; ?>
                    <div class="cataloglist__title"><?= $model->title ?></div>
                </a>
                <?php if (!empty($model->asin)): ?>
                    <a class="cataloglist__buy" href="<?= Url::to(['/affiliate/index', 'type' => 'catalog', 'id' => $model->id, 'placement' => 'listing']) ?>" target="_blank" rel="nofollow sponsored noopener">Bei Amazon kaufen<svg class="cataloglist__buyIcon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path></svg></a>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>

</div>

<?= LinkPager::widget(['pagination' => $pagination]) ?>

<?= $this->render('@app/features/_partials/faceted-navigation', ['applied' => $urlFragments['applied'], 'defaults' => $urlFragments['defaults']]) ?>

<?php $this->beginBlock('sidebar') ?>

<h3 class="sidebarWidget__title"><?= Html::a('Übersicht von A-Z anzeigen', ['/catalog/all', 'category' => $category]) ?></h3>

<?= $this->render('_sidebar_articles', ['title' => 'Aktuelle ' . $sidebarTitle, 'models' => $latest]) ?>

<?= $this->render('_sidebar_articles', ['title' => 'Beliebte ' . $sidebarTitle, 'models' => $popular]) ?>

<?php $this->endBlock() ?>
