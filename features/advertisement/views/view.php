<?php

/**
 * @var app\features\advertisement\models\Advertisement $model
 * @var yii\web\View $this
 */

use app\features\rating\RatingShare;
use app\features\widgets\GoogleMaps;
use app\features\widgets\Hits;
use app\helpers\Html;
use app\helpers\Icon;
use yii\helpers\Markdown;
use yii\helpers\Url;

$description = trim(preg_replace('/\s+/', ' ', strip_tags(Markdown::process($model->longtext))));
if ($description !== '') {
    $this->params['metaDescription'] = mb_strimwidth($description, 0, 160, '...', 'UTF-8');
}

$this->params['breadcrumbs'][] = ['label' => 'Bassmarkt', 'url' => ['advertisement/index']];
$this->params['breadcrumbs'][] = $model->title;
$this->title = $model->getPageTitle();

$canonicalUrl = $model->createDetailUrl(true);
$this->registerLinkTag(['rel' => 'canonical', 'href' => $canonicalUrl]);

$isPublic = empty($model->expired) && empty($model->deleted) && empty($model->hidden);
$photo = $model->getPhoto();
$photoUrl = $photo !== '' ? Url::to('@web/' . $photo, true) : null;

if ($isPublic) {
    $price = !empty($model->sell_price) ? $model->sell_price : $model->new_price;
    $currencyMap = ['CHF' => 'CHF', 'EURO' => 'EUR'];
    $schemaCurrency = (!empty($model->currency) && isset($currencyMap[$model->currency])) ? $currencyMap[$model->currency] : $model->currency;

    $this->registerMetaTag(['property' => 'og:type', 'content' => 'product']);
    $this->registerMetaTag(['property' => 'og:title', 'content' => $model->title]);
    $this->registerMetaTag(['property' => 'og:url', 'content' => $canonicalUrl]);
    if (!empty($this->params['metaDescription'])) {
        $this->registerMetaTag(['property' => 'og:description', 'content' => $this->params['metaDescription']]);
    }
    if ($photoUrl !== null) {
        $this->registerMetaTag(['property' => 'og:image', 'content' => $photoUrl]);
        $this->registerMetaTag(['name' => 'twitter:card', 'content' => 'summary_large_image']);
        $this->registerMetaTag(['name' => 'twitter:image', 'content' => $photoUrl]);
    } else {
        $this->registerMetaTag(['name' => 'twitter:card', 'content' => 'summary']);
    }
    $this->registerMetaTag(['name' => 'twitter:title', 'content' => $model->title]);
    if (!empty($this->params['metaDescription'])) {
        $this->registerMetaTag(['name' => 'twitter:description', 'content' => $this->params['metaDescription']]);
    }
    if (!empty($price) && !empty($schemaCurrency)) {
        $this->registerMetaTag(['property' => 'product:price:amount', 'content' => (string)$price]);
        $this->registerMetaTag(['property' => 'product:price:currency', 'content' => $schemaCurrency]);
    }

    $schema = [
        '@context' => 'https://schema.org',
        '@type' => 'Product',
        'name' => $model->title,
        'description' => $this->params['metaDescription'] ?? $description,
        'url' => $canonicalUrl,
        'category' => $model->getCategory(),
    ];
    if ($photoUrl !== null) {
        $schema['image'] = [$photoUrl];
    }
    if (!empty($price) && !empty($schemaCurrency)) {
        $schema['offers'] = [
            '@type' => 'Offer',
            'price' => (string)$price,
            'priceCurrency' => $schemaCurrency,
            'availability' => 'https://schema.org/InStock',
            'url' => $canonicalUrl,
        ];
    }
    $schemaJsonLd = json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG);
} else {
    $schemaJsonLd = null;
}
?>
<?php if (!empty($schemaJsonLd)): ?>
<script type="application/ld+json"><?= $schemaJsonLd ?></script>
<?php endif; ?>

<?php if ($model->expired || $model->deleted || $model->hidden): ?>
    <div class="content">

        <h1><?= stripslashes($model->title) ?></h1>

        <div class="markdown"><?= strip_tags(Markdown::process($model->longtext), '<p><strong><b><ul><li><br>') ?></div>

        <div class="flash flash--danger">Dieses Inserat ist abgelaufen oder wurde gelöscht.</div>

        <p><?= Html::a('Aktuelle Inserate anzeigen', ['advertisement/index']) ?></p>
    </div>

<?php else: ?>
    <div class="content">

        <h1><?= stripslashes($model->title) ?></h1>

        <?php if (Yii::$app->session->hasFlash('contactFormSubmitted')): ?>
            <div class="flash flash--success">Vielen Dank! Wir haben deine Nachricht an <?= $model->name ?> weitergeleitet.</div>
        <?php endif; ?>

        <?php if (empty($model->approved)): ?>
            <div class="flash flash--info">
                Zur Vermeidung von Spam durchlaufen alle neuen Inserate eine manuelle Prüfung.
                Bis zur Freigabe durch unseren Administrator ist die Seite für Suchmaschinen unsichtbar (Status 404), um eine vorzeitige Indexierung zu verhindern.
            </div>
        <?php endif ?>

        <?php if ($photo !== ''): ?>
            <div class="image mb-4">
                <?= Html::img('@web/' . $photo, ["width" => 450, "alt" => $model->title, "class" => "img-fluid"]) ?>
            </div>
        <?php endif; ?>

        <div class="markdown"><?= strip_tags(Markdown::process($model->longtext), '<p><strong><b><ul><li><br>') ?></div>

        <?php if (!empty($model->email) && !empty($model->approved)): ?>
            <p class="my-4"><?= Html::a(Icon::show('envelope') . ' Anbieter kontaktieren', ['advertisement/contact', 'id' => $model->id], ['class' => 'button button--primary', 'encode' => false]); ?></p>
        <?php endif; ?>

        <h2>Infos</h2>
        <?php $infos = $model->getInfos() ?>
        <table class="table table--small">
            <tr>
                <td>Kategorie</td>
                <td><?= $model->getCategory() ?></td>
            </tr>
            <tr>
                <td>Erstellt</td>
                <td><?= Yii::$app->formatter->asDate($model->date, 'long') ?></td>
            </tr>
        <?php foreach ($infos as $label => $value): ?>
            <tr>
                <td><?= $label ?></td>
                <td><?= $value ?></td>
            </tr>
        <?php endforeach; ?>
        </table>

        <?= GoogleMaps::widget([
            'latitude' => $model->latitude,
            'longitude' => $model->longitude,
            'title' => 'Standort',
        ]) ?>

        <?= $this->render('@app/features/_partials/meta', [
            'categories' => [['label' => 'Kleinanzeigen', 'url' => ['/advertisement/index']]],
            'tags' => [],
        ]); ?>
    </div>

    <?= RatingShare::widget(["tableName" => "advertisement", "tableId" => $model->id]) ?>

    <?= app\features\comment\Widget::widget(["tableName" => "advertisement", "tableId" => $model->id]) ?>

    <?= Hits::widget(["tableName" => "advertisement", "tableId" => $model->id]) ?>
<?php endif; ?>
