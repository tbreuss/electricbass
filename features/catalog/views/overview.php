<?php

/**
 * @var yii\web\View $this
 */

use app\features\widgets\CanonicalLink;
use app\helpers\Html;
use app\helpers\JsonLd;
use app\helpers\Url;

$this->title = 'Katalog';
$this->params['breadcrumbs'][] = 'Katalog';
$this->params['pageTitle'] = 'Katalog – Lehrbücher, Bücher & Lernmedien für E-Bass';
$this->params['metaDescription'] = 'Katalog für Bassisten: Lehrbücher und Lernmedien zum E-Bass lernen, Bücher über Bass & Bassisten, Musikalben, Videos und Links.';
CanonicalLink::widget(['isPaginated' => false, 'keepParams' => []]);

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
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Katalog', 'item' => Yii::$app->request->absoluteUrl],
    ],
];
?>

<?= JsonLd::script($breadcrumbJsonLd) ?>

<div class="content">

    <h1>Katalog</h1>

    <div class="widget widget-listview">
        <div class="row">
            <div class="col-sm-12">
                <h3 class="title"><?= Html::a('Lehrbücher & Lernmedien für E-Bass', ['catalog/index', 'category' => 'lehrbuecher']) ?></h3>
                <p>Du möchtest E-Bass lernen und suchst Material zum Üben? Hier findest du Bass-Schulen, Lehrbücher und Lernmedien – als Buch, mit CD/DVD oder Download. Mit Noten, TABs und Playalongs für Einsteiger und Fortgeschrittene.</p>
            </div>
        </div>
        <hr>
        <div class="row">
            <div class="col-sm-12">
                <h3 class="title"><?= Html::a('Bücher über Bass & Bassisten', ['catalog/index', 'category' => 'buecher']) ?></h3>
                <p>Biografien, Geschichte, Instrumentenkunde und Hintergrundwissen rund um E-Bass, Kontrabass und die Welt der tiefen Töne.</p>
            </div>
        </div>
        <hr>
        <div class="row">
            <div class="col-sm-12">
                <h3 class="title"><?= Html::a('Musikalben von E-Bassisten', ['album/index']) ?></h3>
                <p>In dieser Rubrik präsentieren wir immer wieder mal Musikalben von E-Bassisten. Frisches Zeugs zum Anhören. Dabei geht es nicht vorwiegend um die bekannten Bassisten dieser Welt (die kennt ja eh schon jeder), sondern auch um die Vorstellung von noch unbekannten Bands oder Musikern.</p>
            </div>
        </div>
        <hr>
        <div class="row">
            <div class="col-sm-12">
                <h3 class="title"><?= Html::a('Videos von und für Bassisten', ['video/index']) ?></h3>
                <p>Hier gibt es immer wieder mal inspirierende Videos zum Thema Bass zu finden.
                    Darunter sind Videos zur Herstellung von E-Bässen, Videos mit Interpretationen bekannter Songs, Videos mit isolierten Basslinien und vieles mehr aus der Welt der Tieftöner.
                </p>
            </div>
        </div>
        <hr>
        <div class="row">
            <div class="col-sm-12">
                <h3 class="title"><?= Html::a('Linkverzeichnis zum Thema E-Bass', ['/lesson/index', 'path' => 'links']) ?></h3>
                <p>Neben Links zu Herstellern und Marken für E-Bass findet man hier auch immer wieder mal interessante Websites von Bassisten oder Links zu einer Website mit bassrelevantem Inhalt.</p>
            </div>
        </div>
    </div>
</div>
