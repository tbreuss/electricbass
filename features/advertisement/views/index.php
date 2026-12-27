<?php

/**
 * @var app\features\advertisement\models\Advertisement[] $models
 * @var array<int, int> $categoryCounts
 * @var int $category
 * @var yii\web\View $this
 */

use app\features\rating\RatingReadOnly;
use app\helpers\Html;
use yii\helpers\Markdown;
use yii\helpers\Url;

$selectedCategoryTitle = (($category > 0) && isset(\app\features\advertisement\models\Advertisement::$categories[$category]))
    ? \app\features\advertisement\models\Advertisement::$categories[$category]
    : '';

$this->title = 'Bassmarkt';

if ($selectedCategoryTitle !== '') {
    $this->params['breadcrumbs'][] = ['label' => 'Bassmarkt', 'url' => ['advertisement/index']];
    $this->params['breadcrumbs'][] = $selectedCategoryTitle;
    $this->params['pageTitle'] = $selectedCategoryTitle . ' – Kleinanzeigen für Bassist*innen | electricbass.ch';
    $this->params['metaDescription'] = 'Kleinanzeigen für Bassist*innen in der Kategorie ' . $selectedCategoryTitle . '. Gratis Inserate auf electricbass.ch durchsuchen und kostenlos aufgeben.';
    $this->registerLinkTag(['rel' => 'canonical', 'href' => Url::to(['advertisement/index', 'category' => $category], true)]);
} else {
    $this->params['breadcrumbs'][] = $this->title;
    $this->params['pageTitle'] = 'Kleinanzeigen für E-Bassist*innen - Gratis Inserate';
    $this->params['metaDescription'] = 'Schwarzes Brett für Bassisten mit Inseraten für Musiker, Bands, Instrumente, Occassionen, Second-Hand... Kleinanzeigen erfassen und suchen. Kostenlos!';
    $this->registerLinkTag(['rel' => 'canonical', 'href' => Url::to(['advertisement/index'], true)]);
}

?>

<div class="content">

    <h1><?= Html::encode($this->title) ?><?php if ($selectedCategoryTitle !== ''): ?>: <?= Html::encode($selectedCategoryTitle) ?><?php endif; ?></h1>

    <?php if (Yii::$app->session->hasFlash('addFormSubmitted')): ?>
        <div class="flash flash--success">
            Vielen Dank!
            Dein Inserat wurde erfolgreich eingereicht und ist jetzt online.
            Es durchläuft derzeit eine manuelle Prüfung.
            Bis zur Freigabe durch unseren Administrator ist die Seite für Suchmaschinen unsichtbar (Status 404), um eine vorzeitige Indexierung zu verhindern.
            Wir behalten uns vor, unpassende oder missbräuchliche Anzeigen zu entfernen.
        </div>
    <?php endif; ?>

    <?php if (Yii::$app->session->hasFlash('deleteConfirmed')): ?>
        <div class="flash flash--success">Dein Inserat wurde gelöscht.</div>
    <?php endif; ?>

    <p>Gratis Inserate für Bassisten. Kleinanzeigen kostenlos erfassen und suchen. Marktplatz für E-Bassisten, Instrumente, Occassionen, Second-Hand, Zubehör, Verstärker und Effekte.</p>

    <div class="row">
        <div class="col-12 col-sm-6" style="margin-bottom:1rem">
            <a class="form__submit" href="<?= Url::toRoute('advertisement/add') ?>">Neues Inserat hinzufügen</a>
        </div>
        <div class="col-12 col-sm-6" style="margin-bottom:1rem">
            <a class="form__submit" href="<?= Url::toRoute('advertisement/manage') ?>">Deine Inserate verwalten</a>
        </div>
    </div>

    <?php $totalCount = array_sum($categoryCounts); ?>

    <hr>

    <?php if ($selectedCategoryTitle !== ''): ?>
        <p>
            <strong>Kategorie:</strong> <?= Html::encode($selectedCategoryTitle) ?>
            (<?= count($models) ?>)
            &middot; <?= Html::a('Filter aufheben', ['advertisement/index']) ?>
        </p>
    <?php endif; ?>

    <div class="widget widget-listview">
        <?php if (empty($models)): ?>
            <p>In dieser Kategorie gibt es aktuell keine Inserate.</p>
        <?php endif; ?>
        <?php foreach ($models as $i => $model): ?>
            <?php if ($i > 0) {
                echo "<hr>";
            } ?>
            <?php $price = !empty($model->sell_price) ? $model->sell_price : $model->new_price; ?>
            <div class="row">
                <?php if (($photo = $model->getPhoto()) != ''): ?>
                    <div class="col-sm-3">
                        <a href="<?= $model->url ?>"><?= Html::img('@web/' . $photo, ["width" => 280, "class" => "img-fluid", "alt" => $model->title]) ?></a>
                    </div>
                    <div class="col-sm-9">
                        <h3 class="title"><a href="<?= $model->url ?>"><?= $model->title ?></a></h3>
                        <?php /*<p class="text-muted"><span class="glyphicon glyphicon-lock"></span> Available Exclusively for Premium
                            Members</p>*/ ?>
                        <p class="text-muted">
                            <?= Html::encode($model->getCategory()) ?>
                            &middot;
                            <span class="glyphicon glyphicon-calendar"></span> <?= Yii::$app->formatter->asDate($model->date, 'long') ?>
                            / <?= $model->countryTranslated ?>
                            <?php if (!empty($price)): ?>
                                &middot; <strong><?= Html::encode(trim($price . ' ' . $model->currency)) ?></strong>
                            <?php endif; ?>
                        </p>
                        <?= RatingReadOnly::widget(["tableName" => "advertisement", "tableId" => $model->id]) ?>
                        <p><?= mb_strimwidth(stripslashes(strip_tags(Markdown::process($model->longtext), '<italic>')), 0, 240, '...', 'UTF-8') ?></p>
                        <?php /*<p class="text-muted">Presented by <a href="#">Ellen Richey</a></p>*/ ?>
                    </div>
                <?php else: ?>
                    <div class="col-sm-12">
                        <h3 class="title"><a href="<?= $model->url ?>"><?= $model->title ?></a></h3>
                        <p class="text-muted">
                            <?= Html::encode($model->getCategory()) ?>
                            &middot;
                            <span class="glyphicon glyphicon-calendar"></span> <?= Yii::$app->formatter->asDate($model->date, 'long') ?>
                            / <?= $model->countryTranslated ?>
                            <?php if (!empty($price)): ?>
                                &middot; <strong><?= Html::encode(trim($price . ' ' . $model->currency)) ?></strong>
                            <?php endif; ?>
                        </p>
                        <?= RatingReadOnly::widget(["tableName" => "advertisement", "tableId" => $model->id]) ?>
                        <p><?= mb_strimwidth(stripslashes(strip_tags(Markdown::process($model->longtext), '<italic>')), 0, 240, '...', 'UTF-8') ?></p>
                        <?php /*<p class="text-muted">Presented by <a href="#">Ellen Richey</a></p>*/ ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>

</div>

<?php $this->beginBlock('sidebar') ?>
<div class="sidebarWidget">
    <h3 class="sidebarWidget__title">Kategorien</h3>
    <ul class="sidebarWidget__list">
        <li class="sidebarWidget__item<?= $category === 0 ? ' is-active' : '' ?>">
            <a class="sidebarWidget__link" href="<?= Url::to(['advertisement/index']) ?>">
                Alle
                <span><?= $totalCount ?></span>
            </a>
        </li>
        <?php foreach (app\features\advertisement\models\Advertisement::$categories as $id => $categoryTitle): ?>
            <?php $count = $categoryCounts[$id] ?? 0; ?>
            <?php if ($count === 0 && $category !== (int)$id) { continue; } ?>
            <li class="sidebarWidget__item<?= $category === (int)$id ? ' is-active' : '' ?>">
                <a class="sidebarWidget__link" href="<?= Url::to(['advertisement/index', 'category' => $id]) ?>">
                    <?= Html::encode($categoryTitle) ?>
                    <span><?= $count ?></span>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
</div>
<?php $this->endBlock() ?>
