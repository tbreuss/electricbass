<?php

/**
 * @var yii\web\View $this
 * @var app\features\glossary\models\Glossar $glossar
 * @var app\features\glossary\models\Glossar[] $related
 * @var string $selectedCategory
 */

use app\features\rating\RatingShare;
use app\features\widgets\Hits;
use app\features\widgets\Parser;
use app\helpers\Html;

$this->title = $glossar->title . ' | ' . $glossar->category . ' | Glossar';
$this->params['breadcrumbs'][] = ['label' => 'Glossar', 'url' => ['/glossary/index']];
$this->params['breadcrumbs'][] = ['label' => $glossar->category, 'url' => ['/glossary/index', 'category' => $selectedCategory]];
$this->params['breadcrumbs'][] = $glossar->title;

$abstract = trim((string)$glossar->abstract);
if ($abstract !== '') {
    $this->params['metaDescription'] = $abstract;
}

$showLead = $abstract !== '';
if ($showLead) {
    $contentNorm = preg_replace('/\s+/u', ' ', trim(strip_tags((string)$glossar->content)));
    $abstractNorm = preg_replace('/\s+/u', ' ', trim(strip_tags($abstract)));
    $showLead = ($contentNorm === '' || mb_stripos($contentNorm, $abstractNorm, 0, 'UTF-8') !== 0);
}
?>

<div class="content">

    <h1><?php echo Html::encode($glossar->title) ?></h1>

    <p>In <?php echo Html::a('Glossar', ['/glossary/index']) ?> / <?php echo Html::a($glossar->category, ['/glossary/index', 'category' => $selectedCategory]) ?></p>

    <?php if ($showLead): ?>
        <p class="glossary-lead"><?= Html::encode($abstract) ?></p>
    <?php endif; ?>

    <?php if ($glossar->hasDefaultImage()): ?>
        <p><?= Html::img($glossar->getDefaultImage('@web'), ["width" => 350, "class" => "img-fluid", "alt" => $glossar->title]) ?></p>
    <?php endif; ?>

    <?= Parser::widget(["model" => $glossar, "attribute" => "content"]) ?>

    <?php if (!empty($related)): ?>
        <div class="glossary-related">
            <h3>Weitere Begriffe aus dieser Kategorie</h3>
            <ul class="glossary-related__list">
                <?php foreach ($related as $item): ?>
                    <li><?= Html::a($item->title, $item->url) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
</div>

<?= RatingShare::widget(["tableName" => "glossar", "tableId" => $glossar->id]) ?>

<?= Hits::widget(["tableName" => "glossar", "tableId" => $glossar->id]) ?>

<?= app\features\comment\Widget::widget(["tableName" => "glossar", "tableId" => $glossar->id]) ?>

<style>
    .glossary-lead { font-size: 1.05em; line-height: 1.6; margin: 0 0 1rem; }
    .glossary-related { margin-top: 2rem; }
    .glossary-related__list { columns: 2 16rem; column-gap: 2rem; margin: .5rem 0 0; padding-left: 1.2rem; }
    .glossary-related__list li { break-inside: avoid; margin: 0 0 .25rem; }
</style>
