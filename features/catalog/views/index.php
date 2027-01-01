<?php

/**
 * @var yii\web\View $this
 * @var string $title
 * @var string $category
 * @var string $pageTitle
 * @var string $metaDescription
 */

use app\helpers\Html;
use app\helpers\Url;

$this->params['breadcrumbs'][] = ['label' => 'Katalog', 'url' => ['catalog/overview']];
$this->params['breadcrumbs'][] = $title;
$this->params['pageTitle'] = $pageTitle;
$this->params['metaDescription'] = $metaDescription;

// Roter Faden (Bonedo-Gliederung): 6 Hauptgruppen.
// Gruppe 2 ist eine flache, beliebig erweiterbare Liste (Genres / Techniken / Themen).
$specificTopics = [
    ['slug' => 'rock-pop-blues', 'eyebrow' => 'Genre', 'title' => 'Rock, Pop & Blues', 'text' => 'Grooves, Riffs und stiltypische Linien für Band und Jam.'],
    ['slug' => 'funk-groove', 'eyebrow' => 'Genre', 'title' => 'Funk, Soul & Groove', 'text' => 'Timing, Ghost Notes und tragende Basslines.'],
    ['slug' => 'jazz-walking-bass', 'eyebrow' => 'Genre', 'title' => 'Jazz & Walking Bass', 'text' => 'Walking Lines, Akkordtöne und Standards.'],
    ['slug' => 'slap-technik', 'eyebrow' => 'Spieltechnik', 'title' => 'Slap & Technik', 'text' => 'Thumb, Pop, Fingertechnik und gezielte Kontrolle.'],
    ['slug' => 'metal-hard-rock', 'eyebrow' => 'Genre', 'title' => 'Metal & Hard Rock', 'text' => 'Harte Riffs und treibende Linien mit Druck.'],
    ['slug' => 'latin', 'eyebrow' => 'Genre', 'title' => 'Latin, Bossa & Samba', 'text' => 'Clave, Tumbao und leichte, perkussive Grooves.'],
    ['slug' => 'play-alongs', 'eyebrow' => 'Thema', 'title' => 'Üben mit Play-Alongs', 'text' => 'Mit Begleitung üben und musikalisch besser werden.'],
];
$bookTypeTopics = [
    ['slug' => 'songbooks-bands-alben', 'eyebrow' => 'Gruppe 3', 'title' => 'Songbooks von Bands, Artists & Alben', 'text' => 'Original-Transkriptionen bekannter Songs und Alben.'],
    ['slug' => 'bass-compilations', 'eyebrow' => 'Gruppe 4', 'title' => 'Bass Compilations', 'text' => 'Best-of- und Collection-Bücher mit vielen Songs in einem Band.'],
    ['slug' => 'artist-songbooks', 'eyebrow' => 'Gruppe 5', 'title' => 'Songbooks von Bassisten & Bassistinnen', 'text' => 'Stil und Linien einzelner Bassisten – von Jaco Pastorius bis Flea.'],
    ['slug' => 'allgemeine-musik-lehrbuecher', 'eyebrow' => 'Gruppe 6', 'title' => 'Allgemeine Musik-Lehrbücher', 'text' => 'Musiktheorie, Harmonielehre, Notenlesen und Skalen.'],
];
?>

<div class="catalog-hub">

    <section class="catalog-hero">
        <p class="catalog-hero__eyebrow">Katalog</p>
        <h1 class="catalog-hero__title">Finde das Lernmaterial,<br>das dich wirklich weiterbringt.</h1>
        <p class="catalog-hero__lead">Lehrbücher für E-Bass, geordnet wie in guten Fachartikeln: Bass-Schulen, spezifische Themen, Songbooks, Compilations und allgemeine Musik-Lehrbücher.</p>
        <div class="catalog-hero__actions">
            <a class="catalog-hero__button catalog-hero__button--primary" href="<?= Url::to(['catalog/topic', 'topic' => 'bass-schulen']) ?>">Allgemeine Bass-Schulen</a>
            <a class="catalog-hero__button" href="<?= Url::to(['catalog/list', 'category' => $category]) ?>">Alle Titel durchsuchen</a>
        </div>
        <div class="catalog-hero__stats">
            <span class="catalog-hero__stat"><strong>500+</strong> Lernmedien</span>
            <span class="catalog-hero__stat"><strong>6</strong> Hauptgruppen</span>
            <span class="catalog-hero__stat"><strong>1</strong> Ziel: besser Bass spielen</span>
        </div>
    </section>

    <section class="catalog-section">
        <div class="catalog-section__head">
            <p class="catalog-section__eyebrow">Gruppe 1 · Lehrbücher für E-Bass</p>
            <h2 class="catalog-section__title">Allgemeine Bass-Schulen</h2>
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
            <p class="catalog-section__eyebrow">Gruppe 2 · Lehrbücher für E-Bass</p>
            <h2 class="catalog-section__title">Bass-Lehrbücher zu spezifischen Themen</h2>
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
            <p class="catalog-section__eyebrow">Gruppen 3–6 · Nach Art des Buchs</p>
            <h2 class="catalog-section__title">Songbooks, Compilations &amp; Musik-Lehrbücher</h2>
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
