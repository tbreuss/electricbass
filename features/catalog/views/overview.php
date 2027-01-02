<?php

/**
 * @var yii\web\View $this
 */

use app\helpers\Html;

$this->title = 'Katalog';
$this->params['breadcrumbs'][] = 'Katalog';
?>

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
