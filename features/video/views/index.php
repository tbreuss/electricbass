<?php

/**
 * @var yii\web\View $this
 * @var yii\data\Pagination $pagination
 * @var yii\data\Sort $sort
 * @var app\features\video\models\Video[] $videos
 * @var array{applied: array<string, mixed>, defaults: array<string, mixed>} $urlFragments
 */

use app\features\widgets\CanonicalLink;
use app\features\widgets\LinkPager;
use app\features\widgets\ListSummary;

$this->title = 'Videos';
$this->params['breadcrumbs'][] = 'Videos';
$this->params['pageTitle'] = sprintf('Videos von und für E-Bassist*innen (%d/%d)', $pagination->page + 1, $pagination->pageCount);
$this->params['metaDescription'] = sprintf('Videos von und für E-Bassisten und Bassistinnen. Lass dich von anderen Bassisten inspirieren und lerne von den bessten ihres Fachs. (Seite %d von %d)', $pagination->page + 1, $pagination->pageCount);
CanonicalLink::widget(['isPaginated' => true]);
?>

<div class="content">

    <h1>Videos von und für E-Bassisten</h1>

    <?= ListSummary::widget(['pagination' => $pagination, 'sort' => $sort]) ?>

    <div class="row videoList">
        <?php foreach ($videos as $i => $video): ?>
            <div class="col-6 col-xl-4 videoList__cell">
                <a href="<?= $video->url ?>" class="videoList__link">
                    <?php if ($video->platform === 'youtube'): ?>
                        <img class="img-fluid videoList__cover" src="https://img.youtube.com/vi/<?php echo $video->key ?>/mqdefault.jpg" alt="<?php echo $video->title ?>" loading="lazy">
                    <?php endif; ?>
                    <div class="videoList__title"><?= $video->title ?></div>
                </a>
            </div>
        <?php endforeach; ?>
    </div>

</div>

<?= LinkPager::widget(['pagination' => $pagination]) ?>
<?= $this->render('@app/features/_partials/faceted-navigation', ['applied' => $urlFragments['applied'], 'defaults' => $urlFragments['defaults']]) ?>

<?php $this->beginBlock('sidebar') ?>
    <?= app\features\youtube\Widget::widget() ?>
<?php $this->endBlock() ?>
