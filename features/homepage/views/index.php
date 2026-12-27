<?php

/**
 * @var yii\web\View $this
 * @var app\features\search\models\Search[] $models
 * @var int $count
 * @var app\features\comment\models\Comment[] $latestComments
 * @var app\features\rating\models\Rating[] $latestRatings
 */

use app\features\rating\RatingReadOnly;
use app\features\widgets\CanonicalLink;
use app\helpers\Html;
use app\helpers\Url;
use yii\helpers\Markdown;

$this->title = 'ELECTRICBASS - Alles über das bässte Instrument der Welt';
$this->params['pageTitle'] = 'ELECTRICBASS - Alles über das bässte Instrument der Welt';
$this->params['metaDescription'] = 'Umfangreiche Informationen zum E-Bass mit Lektionen, Musikalben, Lehrbüchern, Lehrvideos, Videos, Websites und mehr. Lass dich zum Bass spielen inspirieren!';
CanonicalLink::widget();
?>

<div class="content">

    <h1>Neues rund um den E-Bass</h1>

    <?php if (!empty($latestBlogs)): ?>
        <section class="homeSection">
            <div class="homeSection__header">
                <h2 class="homeSection__title"><?= $latestBlogs[0]->getContextTextPlural() ?></h2>
                <a class="homeSection__more" href="<?= Url::to(['/blog/index']) ?>">Alle Blogposts</a>
            </div>
            <?php foreach ($latestBlogs as $i => $latest): ?>
                <article class="homeTeaser<?= $i === 0 ? ' homeTeaser--lead' : '' ?>">
                    <h3 class="homeTeaser__title"><a href="<?= $latest->url ?>"><?= $latest->title ?></a></h3>
                    <?= RatingReadOnly::widget(["style" => "none", "tableName" => $latest->tableName, "tableId" => $latest->tableId, "ratingCount" => $latest->ratings, "ratingAverage" => $latest->ratingAvg]) ?>
                    <p class="homeTeaser__text"><?= strip_tags(Markdown::process($latest->abstract)) ?></p>
                </article>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>

    <?php if (!empty($latestVideos)): ?>
        <section class="homeSection">
            <div class="homeSection__header">
                <h2 class="homeSection__title"><?= $latestVideos[0]->getContextTextPlural() ?></h2>
                <a class="homeSection__more" href="<?= Url::to(['/video/index']) ?>">Alle Videos</a>
            </div>
            <div class="row videoList">
                <?php foreach ($latestVideos as $latest): ?>
                <div class="col-6 col-xl-4 videoList__cell">
                    <a href="<?= $latest->url ?>" class="videoList__link">
                        <?= Html::img($latest->getDefaultImage(), ["class" => "img-fluid videoList__cover", "alt" => $latest->title]) ?>
                        <div class="videoList__title"><?= $latest->title ?></div>
                    </a>
                </div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <?php if (!empty($latestLessons)): ?>
        <section class="homeSection">
            <div class="homeSection__header">
                <h2 class="homeSection__title"><?= $latestLessons[0]->getContextTextPlural() ?></h2>
                <a class="homeSection__more" href="<?= Url::to(['/lesson/index', 'path' => 'lektionen']) ?>">Alle Lektionen</a>
            </div>
            <?php foreach ($latestLessons as $i => $latest): ?>
                <article class="homeTeaser<?= $i === 0 ? ' homeTeaser--lead' : '' ?>">
                    <h3 class="homeTeaser__title"><a href="<?= $latest->url ?>"><?= $latest->title ?></a></h3>
                    <?= RatingReadOnly::widget(["style" => "none", "tableName" => $latest->tableName, "tableId" => $latest->tableId, "ratingCount" => $latest->ratings, "ratingAverage" => $latest->ratingAvg]) ?>
                    <p class="homeTeaser__text"><?= strip_tags(Markdown::process($latest->abstract)) ?></p>
                </article>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>

    <?php if (!empty($latestAlbums)): ?>
        <section class="homeSection">
            <div class="homeSection__header">
                <h2 class="homeSection__title"><?= $latestAlbums[0]->getContextTextPlural() ?></h2>
                <a class="homeSection__more" href="<?= Url::to(['/catalog/index', 'category' => 'alben']) ?>">Alle Alben</a>
            </div>
            <div class="row albumlist">
                <?php foreach ($latestAlbums as $latest): ?>
                    <div class="col-6 col-xl-4 albumlist__cell">
                        <a href="<?= $latest->url ?>" class="albumlist__link">
                            <?php if ($latest->getDefaultImage()): ?>
                                <?= Html::img($latest->getDefaultImage('@web'), ["class" => "img-fluid albumlist__cover", "alt" => $latest->title]) ?>
                            <?php else: ?>
                                <?= Html::img('/img/bg.png', ["width" => 290, "height" => 290, "class" => "img-fluid albumlist__cover", "alt" => ""]) ?>
                            <?php endif; ?>
                            <div class="albumlist__title"><?= $latest->title ?></div>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <?php $even = date('z') % 2 === 0; ?>

    <?php if (!$even && !empty($latestLehrbuecher)): ?>
        <section class="homeSection">
            <div class="homeSection__header">
                <h2 class="homeSection__title"><?= $latestLehrbuecher[0]->getContextTextPlural() ?></h2>
                <a class="homeSection__more" href="<?= Url::to(['/catalog/index', 'category' => 'lehrbuecher']) ?>">Alle Lehrbücher</a>
            </div>
            <div class="row cataloglist">
                <?php foreach ($latestLehrbuecher as $model): ?>
                    <?php $relImage = $model->getDefaultImage() ?>
                    <?php $emptyClass = !empty($relImage) ? '' : 'cataloglist__link--empty' ?>
                <div class="col-6 col-sm-3 col-md-6 col-lg-3 cataloglist__cell">
                    <a href="<?= $model->url ?>" class="cataloglist__link <?= $emptyClass ?>">
                        <?php if (!empty($relImage)): ?>
                            <?= Html::resizeImage($relImage, 290, 580, ["class" => "img-fluid cataloglist__cover", "alt" => $model->title, "loading" => "lazy"]) ?>
                        <?php else: ?>
                            <img class="img-fluid cataloglist__cover" src="<?= Yii::getAlias('@web') ?>/media/katalog/placeholder.svg" alt="<?= Html::encode($model->title) ?>" loading="lazy" width="290" height="387">
                        <?php endif; ?>
                        <div class="cataloglist__title"><?= $model->title ?></div>
                    </a>
                </div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <?php if ($even && !empty($latestBuecher)): ?>
        <section class="homeSection">
            <div class="homeSection__header">
                <h2 class="homeSection__title"><?= $latestBuecher[0]->getContextTextPlural() ?></h2>
                <a class="homeSection__more" href="<?= Url::to(['/catalog/index', 'category' => 'buecher']) ?>">Alle Bücher</a>
            </div>
            <div class="row cataloglist">
                <?php foreach ($latestBuecher as $model): ?>
                    <?php $relImage = $model->getDefaultImage() ?>
                    <?php $emptyClass = !empty($relImage) ? '' : 'cataloglist__link--empty' ?>
                    <div class="col-6 col-sm-3 col-md-6 col-lg-3 cataloglist__cell">
                        <a href="<?= $model->url ?>" class="cataloglist__link <?= $emptyClass ?>">
                            <?php if (!empty($relImage)): ?>
                                <?= Html::resizeImage($relImage, 290, 580, ["class" => "img-fluid cataloglist__cover", "alt" => $model->title, "loading" => "lazy"]) ?>
                            <?php else: ?>
                                <img class="img-fluid cataloglist__cover" src="<?= Yii::getAlias('@web') ?>/media/katalog/placeholder.svg" alt="<?= Html::encode($model->title) ?>" loading="lazy" width="290" height="387">
                            <?php endif; ?>
                            <div class="cataloglist__title"><?= $model->title ?></div>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <section class="homeSection homeSection--split">
        <div class="row">
            <div class="col-sm-6">
                <div class="last">
                    <h2 class="homeSection__title">Zuletzt kommentiert</h2>
                    <?php foreach ($latestComments as $latestComment): ?>
                        <?php $search = $latestComment->search ?>
                        <?php if ($search): ?>
                        <p class="last__item">
                            <a class="last__link" href="<?= $search->url ?>#comments"><b><?= $search->title ?></b></a>
                            <span class="last__text">Von <?= $latestComment->name ?> am <?= Yii::$app->formatter->asDate($latestComment->created, 'long') ?></span>
                        </p>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="col-sm-6">
                <div class="last">
                    <h2 class="homeSection__title">Zuletzt bewertet</h2>
                    <?php foreach ($latestRatings as $latestRating): ?>
                        <?php $search = $latestRating->search ?>
                        <?php if ($search): ?>
                        <p class="last__item">
                            <a class="last__link" href="<?= $search->url ?>"><b><?= $search->title ?></b></a>
                            <span class="last__text">Wert <?= number_format($latestRating->value, 1) ?> am <?= Yii::$app->formatter->asDate($latestRating->modified, 'long') ?></span>
                        </p>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </section>
</div>


<?php $this->beginBlock('jumbotron') ?>
<div class="jumbotron">
    <div class="jumbotron__wrapper container-fluid">
        <p class="jumbotron__eyebrow">ELECTRICBASS Magazin</p>
        <div class="jumbotron__heading">Alles über das bässte Instrument der Welt</div>
        <div class="jumbotron__text">Mehr als <strong><?= $count ?> Einträge</strong> – zum Lesen, Lernen und Stöbern.</div>
        <a class="jumbotron__copy" target="_blank" href="https://www.pexels.com/photo/singer-singing-on-stage-beside-guitar-player-and-bass-player-167636/">Photo by Thibault Trillet from Pexels</a>
    </div>
</div>
<style>
.jumbotron {
    background-image: linear-gradient(to bottom, rgba(15, 16, 18, 0.35), rgba(15, 16, 18, 0.62)), url(/img/pexels-thibault-trillet-167636.jpg);
    background-position: center 42%;
    background-size: cover;
    background-color: #1a1d22;
    margin-top: -1px;
}
.jumbotron__wrapper {
    position: relative;
    min-height: 20rem;
    padding-top: 3.5rem;
    padding-bottom: 3rem;
}
.jumbotron__eyebrow {
    margin: 0 0 0.75rem 0;
    color: rgba(255,255,255,0.82);
    font-size: 0.8rem;
    font-weight: 700;
    letter-spacing: 0.12em;
    text-transform: uppercase;
    text-align: center;
}
.jumbotron__heading {
    font-weight: 700;
    font-size: clamp(2rem, 5vw, 3.6rem);
    line-height: 1.1;
    letter-spacing: -0.02em;
    color: #fff;
    text-align: center;
    text-shadow: 0 2px 18px rgba(0,0,0,0.25);
    max-width: 900px;
    margin: 0 auto;
}
.jumbotron__text {
    font-weight: 400;
    font-size: clamp(1rem, 2vw, 1.3rem);
    line-height: 1.6;
    color: rgba(255,255,255,0.92);
    text-align: center;
    margin: 1rem auto 0;
    max-width: 700px;
}
.jumbotron__copy {
    position: absolute;
    bottom: 0.6rem;
    right: 0.75rem;
    font-size: 0.65rem;
    color: rgba(255, 255, 255, 0.65);
}
.jumbotron__copy:hover {
    color: rgba(255, 255, 255, 0.95);
}
</style>
<?php $this->endBlock() ?>

<?php $this->beginBlock('sidebar') ?>
<?= app\features\advertisement\Widget::widget() ?>

<div style="margin-bottom: 1rem">
    <?= \app\features\widgets\Banner::widget() ?>
</div>

<?= app\features\birthday\Widget::widget() ?>
<?= app\features\quote\Widget::widget() ?>
<?= app\features\joke\Widget::widget() ?>
<?php $this->endBlock() ?>
