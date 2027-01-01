<?php

/**
 * @var yii\web\View $this
 * @var app\features\catalog\models\Catalog $model
 * @var app\components\AmazonProductDetail|null $amazonProductDetail
 * @var string $title
 * @var string $sidebarTitle
 */

use app\features\rating\RatingShare;
use app\features\widgets\Hits;
use app\helpers\Html;
use app\helpers\JsonLd;
use app\helpers\Url;
use yii\helpers\Markdown;

$this->title = $model->title . ' | ' . $title . ' | Katalog';
$this->params['breadcrumbs'][] = ['label' => 'Katalog', 'url' => Url::to(['catalog/overview'])];
$this->params['breadcrumbs'][] = ['label' => $sidebarTitle, 'url' => Url::previous('catalog' . $model->category)];
$this->params['breadcrumbs'][] = $model->title;

$bookJsonLd = [
    '@context' => 'https://schema.org',
    '@type' => 'Book',
    'name' => $model->title,
    'url' => Yii::$app->request->absoluteUrl,
];
if (!empty($model->autor)) {
    $bookJsonLd['author'] = ['@type' => 'Person', 'name' => $model->autor];
}
if ($model->hasDefaultImage()) {
    $bookJsonLd['image'] = Yii::$app->urlManager->createAbsoluteUrl($model->getDefaultImage('@web'));
}
foreach ($model->productInfos as $info) {
    if ($info['label'] === 'ISBN-13') {
        $bookJsonLd['isbn'] = $info['value'];
    }
    if ($info['label'] === 'ASIN') {
        $bookJsonLd['sku'] = $info['value'];
    }
}

// PageTitel
$pageTitle = $model->title;
if (strlen($model->autor) > 0) {
    if ((strlen($pageTitle) + strlen($model->autor) <= (60 - 5 - strlen($model->productNumber)))) {
        $pageTitle .= ' von ' . $model->autor;
    }
}
if (!empty($model->productNumber)) {
    $pageTitle .= ' · ' . $model->productNumber;
}
$this->params['pageTitle'] = $pageTitle;

// Meta-Description
$metaDescription = [];
$metaDescription[] = 'Bass lernen mit ';
$metaDescription[] = '"';
$metaDescription[] = $model->title;
if (!empty($model->subtitle)) {
    $metaDescription[] = ' ';
    $metaDescription[] = $model->subtitle;
    $metaDescription[] = '"';
} else {
    $metaDescription[] = '"';
}
if (!empty($model->autor)) {
    $metaDescription[] = ' von ';
    $metaDescription[] = $model->autor;
}
if (!empty($model->productNumbers)) {
    $metaDescription[] = end($metaDescription) === '"' ? ' ' : ' · ';
    $metaDescription[] = join(' · ', $model->productNumbers);
}
$this->params['metaDescription'] = join($metaDescription);

$buyUrl = null;
if (!empty($model->asin)) {
    $buyUrl = Url::to(['/affiliate/index', 'type' => 'catalog', 'id' => $model->id, 'placement' => 'detail']);
} elseif ($amazonProductDetail !== null) {
    $buyUrl = $amazonProductDetail->getDetailPageUrl();
}

?>

<?= JsonLd::script($bookJsonLd) ?>

<div class="content">

    <h1><?= $model->title ?></h1>
    <?php if (!empty($model->artist)): ?>
        <p>von <?= $model->artist ?></p>
    <?php endif; ?>
    <?php if (!empty($model->subtitle)): ?>
        <p><?= $model->subtitle ?></p>
    <?php endif; ?>

    <?php $cover = $model->hasDefaultImage() ? $model->getDefaultImage('@web') : (Yii::getAlias('@web') . '/media/katalog/placeholder.svg'); ?>
    <p><?= Html::img($cover, ["width" => 350, "class" => "img-fluid", "alt" => $model->title . ' ' . join(' · ', $model->getProductNumbers())]) ?></p>

    <?php if ($buyUrl !== null): ?>
        <p class="catalogbuy"><a class="button button--warning" href="<?= $buyUrl ?>" target="_blank" rel="nofollow sponsored noopener">Bei Amazon kaufen<svg class="cataloglist__buyIcon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path></svg></a></p>
    <?php endif; ?>

    <div class="markdown"><?= Markdown::process($model->text) ?></div>

    <?php if (!empty($model->contents)): ?>
        <h3>Inhalt</h3>
        <div class="markdown"><?= Markdown::process($model->contents) ?></div>
    <?php endif; ?>

    <?php if (!empty($model->blurb)): ?>
        <h3>Klappentext</h3>
        <div class="markdown"><?= Markdown::process($model->blurb) ?></div>
    <?php endif; ?>

    <?php if (!empty($model->productInfos)): ?>
        <h3>Produktinformation</h3>
        <table class="table table--small">
            <?php foreach ($model->productInfos as $info): ?>
                <tr>
                    <td class="col-md-4"><?= $info["label"] ?></td>
                    <td class="col-md-8"><?= $info["value"] ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>

    <?= $this->render('@app/features/_partials/meta', [
            'categories' => [
                    ['label' => 'Katalog', 'url' => ['/catalog/overview']],
                    ['label' => $sidebarTitle, 'url' => Url::previous('catalog' . $model->category)]
            ],
            'tags' => $model->tags,
    ]); ?>
</div>

<?= RatingShare::widget(["tableName" => "catalog", "tableId" => $model->id]) ?>

<?= app\features\comment\Widget::widget(["tableName" => "catalog", "tableId" => $model->id]) ?>

<?= Hits::widget(["tableName" => "catalog", "tableId" => $model->id]) ?>

<?php if (!empty($similars)): ?>
    <?php $this->beginBlock('sidebar') ?>
    <div class="sidebarWidget">
        <h3 class="sidebarWidget__title">Ähnliche Artikel</h3>
        <ul class="sidebarWidget__list">
        <?php foreach ($similars as $model): ?>
        <li class="sidebarWidget__item">
            <a class="sidebarWidget__link" href="<?= $model->url ?>">
                <strong><?= $model->title ?></strong><br>
                <span class="text-muted"><?= $model->subtitle ?></span>
            </a>
        </li>
        <?php endforeach; ?>
        </ul>
    </div>
    <?php $this->endBlock() ?>
<?php endif; ?>
