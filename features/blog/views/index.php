<?php

/**
 * @var yii\data\Pagination $pagination
 * @var yii\web\View $this
 * @var yii\data\Sort $sort
 * @var app\features\blog\models\Blog[] $blogs
 * @var app\features\blog\models\Blog[] $latest
 * @var app\features\blog\models\Blog[] $popular
 * @var array{applied: array<string, mixed>, defaults: array<string, mixed>} $urlFragments
 */

use app\features\widgets\CanonicalLink;
use app\features\widgets\LinkPager;
use app\features\widgets\ListSummary;
use app\features\widgets\ListView;

$this->title = 'Blog';
$this->params['breadcrumbs'][] = 'Bass Blog';
$this->params['pageTitle'] = sprintf('Blog für Bassist*innen zum Thema E-Bass und Musik (%d/%d)', $pagination->page + 1, $pagination->pageCount);
$this->params['metaDescription'] = sprintf('Blog zum Thema E-Bass und Musik, mit inspirierenden und lesenswerten Artikeln aus der Welt der tiefen Töne (Seite %d von %d)', $pagination->page + 1, $pagination->pageCount);
CanonicalLink::widget(['isPaginated' => true]);
?>

<div class="content">

    <h1>Blog für E-Bass und Bassisten</h1>

    <?= ListSummary::widget(['pagination' => $pagination, 'sort' => $sort]) ?>

    <?= ListView::widget(["ratingStyle" => "none", "ratingContext" => "blog", "models" => $blogs]) ?>

</div>

<?= LinkPager::widget(['pagination' => $pagination]) ?>

<?= $this->render('@app/features/_partials/faceted-navigation', ['applied' => $urlFragments['applied'], 'defaults' => $urlFragments['defaults']]) ?>

<?php $this->beginBlock('sidebar') ?>

    <?php if (!empty($latest)): ?>
        <div class="sidebarWidget">
            <h3 class="sidebarWidget__title">Aktuelle Blogposts</h3>
            <ul class="sidebarWidget__list">
            <?php foreach ($latest as $model): ?>
                <li class="sidebarWidget__item">
                    <a class="sidebarWidget__link" href="<?= $model->url ?>">
                        <strong><?= $model->title ?></strong><br>
                        <span class="text-muted"><?= Yii::$app->formatter->asDate($model->modified, 'long') ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if (!empty($popular)): ?>
        <div class="sidebarWidget">
            <h3 class="sidebarWidget__title">Beliebte Blogposts</h3>
            <ul class="sidebarWidget__list">
            <?php foreach ($popular as $model): ?>
                <li class="sidebarWidget__item">
                    <a class="sidebarWidget__link" href="<?= $model->url ?>">
                        <strong><?= $model->title ?></strong><br>
                        <span class="text-muted"><?= Yii::$app->formatter->asDate($model->modified, 'long') ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

<?php $this->endBlock() ?>
