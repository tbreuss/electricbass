<?php

/**
 * @var yii\web\View $this
 * @var string $title
 * @var string $sidebarTitle
 * @var string $pageTitle
 * @var string $metaDescription
 * @var yii\data\Pagination $pagination
 * @var string $category
 * @var string $sort
 * @var array<string, string> $filter
 * @var app\features\catalog\models\Catalog[] $models
 * @var app\features\catalog\models\Catalog[] $latest
 * @var app\features\catalog\models\Catalog[] $popular
 * @var array $picks
 * @var array|null $topic
 * @var array{applied: array<string, mixed>, defaults: array<string, mixed>} $urlFragments
 */

use app\features\widgets\CanonicalLink;
use app\features\widgets\LinkPager;
use app\features\widgets\ListSummary;
use app\helpers\Html;
use app\helpers\JsonLd;
use app\helpers\Url;

?>

<?php
/** @var array{slug:string,tag:string,title:string,metaTitle:string,metaDescription:string,intro:string}|null $topic */
$activeTag = $filter['tag'] ?? '';
$isTopicPage = is_array($topic ?? null);
$this->title = $isTopicPage ? $topic['title'] . ' – Alle Titel | Katalog' : ($title . ($activeTag !== '' ? ' – ' . $activeTag : '') . ' | Katalog');
$this->params['breadcrumbs'][] = ['label' => 'Katalog', 'url' => ['catalog/overview']];
$this->params['breadcrumbs'][] = ['label' => $sidebarTitle, 'url' => ['catalog/index', 'category' => $category]];
if ($isTopicPage) {
    $this->params['breadcrumbs'][] = ['label' => $topic['title'], 'url' => ['catalog/topic', 'topic' => $topic['slug']]];
    $this->params['breadcrumbs'][] = 'Alle Titel';
} elseif ($activeTag !== '') {
    $this->params['breadcrumbs'][] = $activeTag;
} else {
    $this->params['breadcrumbs'][] = 'Alle Titel';
}
$this->params['pageTitle'] = $pageTitle;
$this->params['metaDescription'] = $metaDescription;
$keepParams = ['category'];
if ($isTopicPage) {
    $keepParams[] = 'topic';
} elseif ($activeTag !== '') {
    $keepParams[] = 'tag';
}
CanonicalLink::widget(['isPaginated' => true, 'keepParams' => $keepParams]);

Yii::$app->view->registerMetaTag(['property' => 'og:type', 'content' => 'website'], 'og:type');
Yii::$app->view->registerMetaTag(['property' => 'og:title', 'content' => $this->params['pageTitle']], 'og:title');
Yii::$app->view->registerMetaTag(['property' => 'og:description', 'content' => $this->params['metaDescription']], 'og:description');
Yii::$app->view->registerMetaTag(['property' => 'og:url', 'content' => Yii::$app->request->absoluteUrl], 'og:url');
Yii::$app->view->registerMetaTag(['name' => 'twitter:card', 'content' => 'summary'], 'twitter:card');
Yii::$app->view->registerMetaTag(['name' => 'twitter:title', 'content' => $this->params['pageTitle']], 'twitter:title');
Yii::$app->view->registerMetaTag(['name' => 'twitter:description', 'content' => $this->params['metaDescription']], 'twitter:description');

$breadcrumbItems = [
    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Katalog', 'item' => Url::to(['catalog/overview'], true)],
    ['@type' => 'ListItem', 'position' => 2, 'name' => $sidebarTitle, 'item' => Url::to(['catalog/index', 'category' => $category], true)],
];
$pos = 3;
if ($isTopicPage) {
    $breadcrumbItems[] = ['@type' => 'ListItem', 'position' => $pos++, 'name' => $topic['title'], 'item' => Url::to(['catalog/topic', 'topic' => $topic['slug']], true)];
    $breadcrumbItems[] = ['@type' => 'ListItem', 'position' => $pos, 'name' => 'Alle Titel', 'item' => Yii::$app->request->absoluteUrl];
} else {
    $breadcrumbItems[] = ['@type' => 'ListItem', 'position' => $pos, 'name' => 'Alle Titel', 'item' => Yii::$app->request->absoluteUrl];
}
$breadcrumbJsonLd = ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $breadcrumbItems];
?>

<?= JsonLd::script($breadcrumbJsonLd) ?>

<div class="content-wrap">
<div class="content">

    <?php if ($isTopicPage): ?>
        <h1><?= Html::encode($topic['title']) ?> – alle Titel</h1>
    <?php else: ?>
        <h1><?= Html::encode($title) ?> – alle Titel<?= ($activeTag !== '') ? ': ' . Html::encode($activeTag) : '' ?></h1>
    <?php endif; ?>

    <?php $filterLabels = ['tag' => 'Tag', 'autor' => 'Autor', 'publisher' => 'Verlag', 'series' => 'Serie']; ?>
    <?php foreach ($filter as $key => $value): ?>
        <?php if ($isTopicPage && in_array($key, ['tag', 'titleLike'], true)) continue; ?>
        <p>Gefiltert nach <?= Html::encode($filterLabels[$key] ?? Yii::t('app', $key)) ?>: <?= Html::encode(is_array($value) ? implode(', ', $value) : (string)$value) ?> <?= Html::a('[x]', $isTopicPage ? ['catalog/list', 'category' => $category, 'topic' => $topic['slug']] : ['catalog/list', 'category' => $category]) ?></p>
    <?php endforeach; ?>

    <?= ListSummary::widget(['pagination' => $pagination, 'sort' => $sort]) ?>

    <div class="catalog-list-toolbar">
        <?= Html::a('Übersicht von A–Z', ['catalog/all', 'category' => $category]) ?>
        <span aria-hidden="true">·</span>
        <?= Html::a('Themen-Übersicht', ['catalog/index', 'category' => $category]) ?>
        <?php if ($isTopicPage): ?>
            <span aria-hidden="true">·</span>
            <?= Html::a('Alle Lernmedien', ['catalog/list', 'category' => $category]) ?>
        <?php endif; ?>
    </div>
    <p class="text-muted mt-2 mb-3"><small>Kuratierte Auswahl zur Orientierung. Preis und Verfügbarkeit findest du bei Amazon.</small></p>

    <div class="row cataloglist">
        <?php foreach ($models as $i => $model): ?>
            <?php $emptyClass = $model->hasDefaultImage() ? '' : 'cataloglist__link--empty' ?>
            <div class="col-6 col-sm-4 col-md-3 col-xl-2 cataloglist__cell">
                <a href="<?= $model->url ?>" class="cataloglist__link <?= $emptyClass ?>">
                    <?php if ($model->hasDefaultImage()): ?>
                        <?= Html::resizeImage($model->getDefaultImage(), 290, 580, ["class" => "img-fluid cataloglist__cover", "alt" => $model->title, "loading" => "lazy"]) ?>
                    <?php else: ?>
                        <img class="img-fluid cataloglist__cover" src="<?= Yii::getAlias('@web') ?>/media/katalog/placeholder.svg" alt="<?= Html::encode($model->title) ?>" loading="lazy" width="290" height="387">
                    <?php endif; ?>
                    <div class="cataloglist__title"><?= $model->title ?></div>
                </a>
                <?php if (!empty($model->asin)): ?>
                    <a class="cataloglist__buy" href="<?= Url::to(['/affiliate/index', 'type' => 'catalog', 'id' => $model->id, 'placement' => 'listing']) ?>" target="_blank" rel="nofollow sponsored noopener">Bei Amazon ansehen<svg class="cataloglist__buyIcon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path></svg></a>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>

</div>

<?= LinkPager::widget(['pagination' => $pagination]) ?>

<?= $this->render('@app/features/_partials/faceted-navigation', ['applied' => $urlFragments['applied'], 'defaults' => $urlFragments['defaults']]) ?>

<?php $scopeLabel = $isTopicPage ? ' zu diesem Thema' : ' in dieser Kategorie'; ?>
<?php if (!empty($latest) || !empty($popular)): ?>
    <div class="catalog-list-more">
        <?= $this->render('_sidebar_articles', ['title' => 'Aktuelle Titel' . $scopeLabel, 'models' => $latest]) ?>
        <?= $this->render('_sidebar_articles', ['title' => 'Beliebte Titel' . $scopeLabel, 'models' => $popular]) ?>
    </div>
<?php endif; ?>

</div>
