<?php

/**
 * @var yii\web\View $this
 * @var app\features\video\models\Video $video
 * @var app\features\video\models\Video[] $similarVideos
 * @var int $height
 * @var string $key
 * @var int $width
 */

use app\features\rating\RatingShare;
use app\features\widgets\Hits;
use app\features\widgets\Parser;
use yii\helpers\Url;

$this->title = $video->title . ' | Videos';
$this->params['breadcrumbs'][] = [
    'label' => 'Videos',
    'url' => Url::previous('video')
];
$this->params['breadcrumbs'][] = $video->title;
$topVideos = array_slice($similarVideos, 0, 3);
$moreVideos = array_slice($similarVideos, 3);
?>

<h1><?= $video->title ?></h1>
<?php if ($video->platform === 'youtube'): ?>
    <div class="ratio ratio--16x9">
        <iframe src="https://www.youtube-nocookie.com/embed/<?php echo $video->key ?>?rel=0" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
    </div>
<?php elseif ($video->platform === 'vimeo'): ?>
    <div class="ratio ratio--16x9">
        <iframe src="https://player.vimeo.com/video/<?php echo $key ?>?color=ffffff&dnt=1" width="<?php echo $width ?>" height="<?php echo $height ?>" frameborder="0" webkitAllowFullScreen allowFullScreen></iframe>
    </div>
<?php endif; ?>

<?php if (!empty($video->text)): ?>
<div class="widget widget-parser" style="margin-top: 1rem">
    <?= Parser::widget(["model" => $video, "attribute" => "text"]) ?>
</div>
<?php endif; ?>

<div class="moreVideos">
    <h2>Diese Videos könnten dir auch gefallen</h2>
    <div class="row">
        <?php foreach ($moreVideos as $i => $moreVideo): ?>
            <div class="col-6 col-xl-4 moreVideos__row">
                <div class="moreVideos__video">
                    <a href="<?= $moreVideo->url ?>">
                        <?php if ($moreVideo->platform === 'youtube'): ?>
                            <img class="img-fluid" src="https://img.youtube.com/vi/<?php echo $moreVideo->key ?>/mqdefault.jpg" alt="<?php echo $moreVideo->title ?>">
                        <?php endif; ?>
                    </a>
                </div>
                <div class="moreVideos__link">
                    <a href="<?= $moreVideo->url ?>"><?= $moreVideo->title ?></a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<?= $this->render('@app/features/_partials/meta', [
    'categories' => [
        ['label' => 'Katalog', 'url' => ['/catalog/overview']],
        ['label' => 'Bass-Videos', 'url' => Url::previous("video")]
    ],
    'tags' => $video->tags,
]); ?>

<?= RatingShare::widget(["tableName" => "video", "tableId" => $video->id]) ?>
<?= app\features\comment\Widget::widget(["tableName" => "video", "tableId" => $video->id]) ?>
<?= Hits::widget(["tableName" => "video", "tableId" => $video->id]) ?>

<?php $this->beginBlock('sidebar') ?>
    <?= app\features\youtube\Widget::widget() ?>
    <div class="topVideos">
        <h2 class="topVideos__heading">Ähnliche Videos</h2>
        <?php foreach ($topVideos as $topVideo): ?>
            <a class="topVideos__item" href="<?= $topVideo->url ?>">
                <?php if ($topVideo->platform === 'youtube'): ?>
                    <img class="topVideos__image" src="https://img.youtube.com/vi/<?php echo $topVideo->key ?>/mqdefault.jpg" alt="<?php echo $topVideo->title ?>">
                    <span class="topVideos__label"><?= $topVideo->title ?></span>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
    </div>
<?php $this->endBlock() ?>

<style>
    .moreVideos {
        margin-top: 2rem;
    }
    .moreVideos__row {
        margin-bottom: 1rem;
    }
    .moreVideos__link {
        white-space: nowrap;
        overflow: hidden;text-overflow: ellipsis;
        font-size: 0.8rem;
    }
    .moreVideos__link a {
        color: #5F5C52;
    }
    .topVideos__item {
        display: block;
        color: #5F5C52;
        font-size: 0.8rem;
        margin-bottom: 1rem;
    }
    .topVideos__item:hover {
        color: #5F5C52;
    }
    .topVideos__image {
        display: block;
        max-width: 100%;
        height: auto;
    }
</style>
