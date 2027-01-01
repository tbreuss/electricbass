<?php

/**
 * @var yii\web\View $this
 * @var string $title
 * @var string $sidebarTitle
 * @var string $category
 * @var string $pageTitle
 * @var string $metaDescription
 */

use app\features\widgets\CanonicalLink;
use app\helpers\Html;
use app\helpers\JsonLd;
use app\helpers\Url;

$this->params['breadcrumbs'][] = ['label' => 'Katalog', 'url' => ['catalog/overview']];
$this->params['breadcrumbs'][] = $sidebarTitle;
$this->params['pageTitle'] = $pageTitle;
$this->params['metaDescription'] = $metaDescription;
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
        ['@type' => 'ListItem', 'position' => 2, 'name' => $sidebarTitle, 'item' => Yii::$app->request->absoluteUrl],
    ],
];

if ($category !== 'lehrbuecher') {
    /** @var app\features\catalog\models\Catalog[] $picks */
    ?>
    <?= JsonLd::script($breadcrumbJsonLd) ?>
    <div class="catalog-hub">

        <section class="catalog-topic-hero">
            <p class="catalog-topic-hero__eyebrow">Katalog · Bücher</p>
            <h1 class="catalog-topic-hero__title"><?= Html::encode($title) ?></h1>
            <p class="catalog-topic-hero__lead">Kuratierter Überblick über Biografien, Geschichte und Instrumentenkunde rund um E-Bass und Kontrabass. Preis und Verfügbarkeit findest du jeweils bei Amazon.</p>
            <div class="catalog-topic-hero__actions">
                <a class="catalog-hero__button catalog-hero__button--primary" href="<?= Url::to(['catalog/list', 'category' => $category]) ?>">Alle Titel durchsuchen</a>
                <a class="catalog-hero__button" href="<?= Url::to(['catalog/all', 'category' => $category]) ?>">Übersicht von A–Z</a>
            </div>
        </section>

        <div class="catalog-topic-bullets">
            <div class="catalog-topic-bullet">
                <strong>Biografien &amp; Porträts</strong>
                Bassisten, ihre Geschichten und was sie geprägt hat.
            </div>
            <div class="catalog-topic-bullet">
                <strong>Geschichte &amp; Instrumentenkunde</strong>
                Von den Anfängen bis zu modernen Bässen und Marken.
            </div>
            <div class="catalog-topic-bullet">
                <strong>Hintergrund &amp; Inspiration</strong>
                Wissen und Geschichten für alle, die tiefer eintauchen wollen.
            </div>
        </div>

        <?php if (!empty($picks)): ?>
            <section class="catalog-picks">
                <div class="catalog-picks__head">
                    <div>
                        <p class="catalog-section__eyebrow">Ausgewählte Titel</p>
                        <h2 class="catalog-picks__title">Beliebte Bücher über Bass &amp; Bassisten</h2>
                        <p class="catalog-picks__text">Ein guter Einstieg – danach findest du in der kompletten Liste noch mehr passende Titel.</p>
                    </div>
                </div>
                <div class="catalog-picks__grid">
                    <?php foreach ($picks as $pick): ?>
                        <a class="catalog-pick" href="<?= $pick->url ?>">
                            <div class="catalog-pick__cover">
                                <?php if ($pick->hasDefaultImage()): ?>
                                    <?= Html::resizeImage($pick->getDefaultImage(), 400, 800, ["class" => "img-fluid", "alt" => $pick->title, "loading" => "lazy"]) ?>
                                <?php else: ?>
                                    <img class="img-fluid" src="<?= Yii::getAlias('@web') ?>/media/katalog/placeholder.svg" alt="<?= Html::encode($pick->title) ?>" loading="lazy" width="290" height="387">
                                <?php endif; ?>
                            </div>
                            <div class="catalog-pick__body">
                                <h3 class="catalog-pick__title"><?= Html::encode($pick->title) ?></h3>
                                <div class="catalog-pick__meta">Details ansehen →</div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <section class="catalog-cta">
            <div>
                <p class="catalog-cta__eyebrow">Komplette Auswahl</p>
                <h2 class="catalog-cta__title">Alle Bücher auf einen Blick</h2>
                <p class="catalog-cta__text">Stöbere durch alle Titel – mit Filter, Sortierung und A–Z-Ansicht.</p>
            </div>
            <div class="catalog-cta__action">
                <a class="catalog-hero__button catalog-hero__button--primary" href="<?= Url::to(['catalog/list', 'category' => $category]) ?>">Alle Titel anzeigen</a>
            </div>
        </section>

    </div>
    <?php
    return;
}

// Roter Faden (Bonedo-Gliederung): 6 Bereiche.
// Gruppe 2 ist eine flache, beliebig erweiterbare Liste (Genres / Techniken / Themen).
$specificTopics = [
    ['slug' => 'rock-pop', 'eyebrow' => 'Genre', 'title' => 'Rock & Pop', 'text' => 'Grooves, Riffs und stiltypische Linien für Band und Jam.'],
    ['slug' => 'blues', 'eyebrow' => 'Genre', 'title' => 'Blues', 'text' => '12-Takt, Shuffle-Grooves und Turnarounds.'],
    ['slug' => 'jazz', 'eyebrow' => 'Genre', 'title' => 'Jazz', 'text' => 'Standards, Linien und sichere Begleitung.'],
    ['slug' => 'funk-groove', 'eyebrow' => 'Genre', 'title' => 'Funk, Soul & Groove', 'text' => 'Timing, Ghost Notes und tragende Basslines.'],
    ['slug' => 'walking-bass', 'eyebrow' => 'Thema', 'title' => 'Walking Bass', 'text' => 'Walking Lines, Akkordtöne und sichere Begleitung.'],
    ['slug' => 'slap-bass', 'eyebrow' => 'Spieltechnik', 'title' => 'Slap-Bass', 'text' => 'Thumb, Pop und groovige Slap-Linien.'],
    ['slug' => 'technik-fingeruebungen', 'eyebrow' => 'Spieltechnik', 'title' => 'Technik & Fingerübungen', 'text' => 'Fingerfitness, Koordination und saubere Ausführung.'],
    ['slug' => 'metal-hard-rock', 'eyebrow' => 'Genre', 'title' => 'Metal & Hard Rock', 'text' => 'Harte Riffs und treibende Linien mit Druck.'],
    ['slug' => 'latin', 'eyebrow' => 'Genre', 'title' => 'Latin, Bossa & Samba', 'text' => 'Clave, Tumbao und leichte, perkussive Grooves.'],
    ['slug' => 'play-alongs', 'eyebrow' => 'Thema', 'title' => 'Üben mit Play-Alongs', 'text' => 'Mit Begleitung üben und musikalisch besser werden.'],
];
$bookTypeTopics = [
    ['slug' => 'songbooks-bands-alben', 'eyebrow' => 'Songbooks', 'title' => 'Songbooks von Bands, Artists & Alben', 'text' => 'Exakte Transkriptionen zu Band, Artist oder Album.'],
    ['slug' => 'bass-compilations', 'eyebrow' => 'Sampler', 'title' => 'Compilations & Sampler', 'text' => 'Thematische Sampler (Genre/Technik) mit Songs verschiedener Künstler.'],
    ['slug' => 'artist-songbooks', 'eyebrow' => 'Artist-Songbooks', 'title' => 'Songbooks von Bassisten & Bassistinnen', 'text' => 'Stil und Linien einzelner Bassisten – von Jaco Pastorius bis Flea.'],
    ['slug' => 'allgemeine-musik-lehrbuecher', 'eyebrow' => 'Musiklehre', 'title' => 'Allgemeine Musik-Lehrbücher', 'text' => 'Instrumentunabhängig: Harmonielehre, Rhythmik, Improvisation.'],
];
?>

<?= JsonLd::script($breadcrumbJsonLd) ?>

<div class="catalog-hub">

    <section class="catalog-hero">
        <p class="catalog-hero__eyebrow">Katalog</p>
        <h1 class="catalog-hero__title">Finde das Lernmaterial,<br>das zu dir passt.</h1>
        <p class="catalog-hero__lead">Kuratierter Überblick über Lehrbücher für E-Bass: nach Themen geordnet, damit du schneller das passende Material findest. Preis und Verfügbarkeit siehst du jeweils bei Amazon.</p>
        <div class="catalog-hero__actions">
            <a class="catalog-hero__button catalog-hero__button--primary" href="<?= Url::to(['catalog/topic', 'topic' => 'bass-schulen']) ?>">Allgemeine Bass-Schulen</a>
            <a class="catalog-hero__button" href="<?= Url::to(['catalog/list', 'category' => $category]) ?>">Alle Titel durchsuchen</a>
        </div>
        <div class="catalog-hero__stats">
            <span class="catalog-hero__stat"><strong>500+</strong> Lernmedien</span>
            <span class="catalog-hero__stat"><strong>6</strong> Bereiche</span>
            <span class="catalog-hero__stat"><strong>1</strong> Ziel: besser Bass spielen</span>
        </div>
    </section>

    <section class="catalog-section">
        <div class="catalog-section__head">
            <p class="catalog-section__eyebrow">Einstieg</p>
            <h2 class="catalog-section__title">Der Einstieg ins Bassspielen</h2>
            <p class="catalog-section__text">Der strukturierte Einstieg und die solide Basis für alles Weitere.</p>
        </div>
        <a class="catalog-feature" href="<?= Url::to(['catalog/topic', 'topic' => 'bass-schulen']) ?>">
            <div class="catalog-feature__body">
                <p class="catalog-feature__eyebrow">Empfohlener Einstieg</p>
                <h3 class="catalog-feature__title">Bass-Schulen für Anfänger &amp; Wiedereinstieg</h3>
                <p class="catalog-feature__text">Schritt für Schritt zu sauberer Technik, Timing und den ersten Grooves – die allgemeine Basis, bevor es in Spezialthemen geht.</p>
                <span class="catalog-feature__cta">Thema entdecken <span aria-hidden="true">→</span></span>
            </div>
            <div class="catalog-feature__aside" aria-hidden="true">
                <span class="catalog-feature__big">A–Z</span>
                <span class="catalog-feature__small">Grundlagen · Technik · Erste Songs</span>
            </div>
        </a>
    </section>

    <section class="catalog-section">
        <div class="catalog-section__head">
            <p class="catalog-section__eyebrow">Spezifische Themen</p>
            <h2 class="catalog-section__title">Bass-Lehrbücher zu Genre &amp; Spieltechnik</h2>
            <p class="catalog-section__text">Flache Liste nach Spieltechnik, Genre und Thema – wähle dein aktuelles Lernziel.</p>
        </div>
        <div class="catalog-grid">
            <?php foreach ($specificTopics as $topic): ?>
                <a class="catalog-card" href="<?= Url::to(['catalog/topic', 'topic' => $topic['slug']]) ?>">
                    <p class="catalog-card__eyebrow"><?= Html::encode($topic['eyebrow']) ?></p>
                    <h3 class="catalog-card__title"><?= Html::encode($topic['title']) ?></h3>
                    <p class="catalog-card__text"><?= Html::encode($topic['text']) ?></p>
                    <span class="catalog-card__cta">Entdecken <span aria-hidden="true">→</span></span>
                </a>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="catalog-section">
        <div class="catalog-section__head">
            <p class="catalog-section__eyebrow">Nach Art des Buchs</p>
            <h2 class="catalog-section__title">Songbooks, Sampler &amp; Musik-Lehrbücher</h2>
            <p class="catalog-section__text">Vom Album-Songbook bis zur allgemeinen Musiktheorie – je nachdem, wie du lernen willst.</p>
        </div>
        <div class="catalog-grid">
            <?php foreach ($bookTypeTopics as $topic): ?>
                <a class="catalog-card catalog-card--soft" href="<?= Url::to(['catalog/topic', 'topic' => $topic['slug']]) ?>">
                    <p class="catalog-card__eyebrow"><?= Html::encode($topic['eyebrow']) ?></p>
                    <h3 class="catalog-card__title"><?= Html::encode($topic['title']) ?></h3>
                    <p class="catalog-card__text"><?= Html::encode($topic['text']) ?></p>
                    <span class="catalog-card__cta">Entdecken <span aria-hidden="true">→</span></span>
                </a>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="catalog-cta">
        <div>
            <p class="catalog-cta__eyebrow">Kompletter Katalog</p>
            <h2 class="catalog-cta__title">Alle Titel auf einen Blick</h2>
            <p class="catalog-cta__text">Du weißt schon, was du suchst? Durchsuche alle Lehrbücher, Songbooks und Lernmedien mit Filter und Sortierung.</p>
        </div>
        <div class="catalog-cta__action">
            <a class="catalog-hero__button catalog-hero__button--primary" href="<?= Url::to(['catalog/list', 'category' => $category]) ?>">Alle Titel durchsuchen</a>
        </div>
    </section>

</div>
