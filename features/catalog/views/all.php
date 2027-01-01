<?php

/**
 * @var yii\web\View $this
 * @var string $title
 * @var string $sidebarTitle
 * @var app\components\entities\AtoZGroupedEntries[] $groupedEntries
 * @var string $category
 * @var app\features\catalog\models\Catalog[] $latest
 * @var app\features\catalog\models\Catalog[] $popular
 */

use app\features\widgets\CanonicalLink;
use app\helpers\Html;
use app\helpers\JsonLd;
use app\helpers\Url;

$this->title = $title . ' | Katalog';
$this->params['breadcrumbs'][] = ['label' => 'Katalog', 'url' => ['catalog/overview']];
$this->params['breadcrumbs'][] = ['label' => $sidebarTitle, 'url' => ['catalog/index', 'category' => $category]];
$this->params['breadcrumbs'][] = 'A–Z';
CanonicalLink::widget(['isPaginated' => false, 'keepParams' => ['category']]);

Yii::$app->view->registerMetaTag(['property' => 'og:type', 'content' => 'website'], 'og:type');
Yii::$app->view->registerMetaTag(['property' => 'og:title', 'content' => $this->params['pageTitle']], 'og:title');
Yii::$app->view->registerMetaTag(['property' => 'og:description', 'content' => $this->params['metaDescription']], 'og:description');
Yii::$app->view->registerMetaTag(['property' => 'og:url', 'content' => Yii::$app->request->absoluteUrl], 'og:url');
Yii::$app->view->registerMetaTag(['name' => 'twitter:card', 'content' => 'summary'], 'twitter:card');
Yii::$app->view->registerMetaTag(['name' => 'twitter:title', 'content' => $this->params['pageTitle']], 'twitter:title');
Yii::$app->view->registerMetaTag(['name' => 'twitter:description', 'content' => $this->params['metaDescription']], 'twitter:description');
$breadcrumbJsonLd = [
    '@context' => 'https://schema.org',
    '@type' => 'BreadcrumbList',
    'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Katalog', 'item' => Url::to(['catalog/overview'], true)],
        ['@type' => 'ListItem', 'position' => 2, 'name' => $sidebarTitle, 'item' => Url::to(['catalog/index', 'category' => $category], true)],
        ['@type' => 'ListItem', 'position' => 3, 'name' => 'A–Z', 'item' => Yii::$app->request->absoluteUrl],
    ],
];

?>
<?= JsonLd::script($breadcrumbJsonLd) ?>
<div class="content catalog-all">
    <h1><?= $title ?></h1>
    <div class="row">
        <?= $this->render('@app/features/_partials/grouped-entries', ['groupedEntries' => $groupedEntries]) ?>
    </div>
</div>

<?php $this->beginBlock('sidebar') ?>

<h3 class="sidebarWidget__title"><?= Html::a('Alle Titel als Liste anzeigen', ['/catalog/list', 'category' => $category]) ?></h3>
<h3 class="sidebarWidget__title"><?= Html::a('Themen-Übersicht anzeigen', ['/catalog/index', 'category' => $category]) ?></h3>

<?= $this->render('_sidebar_articles', ['title' => 'Aktuelle ' . $sidebarTitle, 'models' => $latest]) ?>

<?= $this->render('_sidebar_articles', ['title' => 'Beliebte ' . $sidebarTitle, 'models' => $popular]) ?>

<?php $this->endBlock() ?>

<style>
    .catalog-all li {
        list-style-type:none;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .catalog-all .is-new {
        background:#f04e36;
        color:white;
        font-size: 0.75rem;
        padding: 0 0.25rem;
    }
    .catalog-all a {
        color: #5F5C52
    }
    .catalog-all a:hover {
        color: #f04e36;
    }
</style>
