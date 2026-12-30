<?php

/**
 * @var yii\web\View $this
 * @var string $content
 */

use app\helpers\Html;
use app\helpers\Url;
use yii\widgets\Menu;

app\layouts\Asset::register($this);

if (!empty($this->params['metaDescription'])) {
    $this->registerMetaTag([
        'name' => 'description',
        'content' => Html::encode($this->params['metaDescription'])
    ]);
}

?>
<?php $this->beginPage() ?>
<!DOCTYPE html>
<html lang="<?= Yii::$app->language ?>" style="scroll-behavior: auto !important;">
<head>
    <meta charset="<?= Yii::$app->charset ?>">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="shortcut icon" type="image/x-icon" href="/favicon.ico">
    <link rel="shortcut icon" href="/favicon.ico">
    <?= Html::csrfMetaTags() ?>
    <?php if (!empty($this->params['pageTitle'])): ?>
        <title><?= Html::encode($this->params['pageTitle']) ?></title>
    <?php else: ?>
        <title><?= Html::encode($this->title) ?> | Electricbass.ch</title>
    <?php endif; ?>
    <script type="module" src="/js/altcha.min.js" defer></script>
    <?php $this->head() ?>
</head>
<body class="controller-<?= Yii::$app->controller->id ?> action-<?= Yii::$app->controller->id ?>-<?= isset(Yii::$app->controller->action) ? Yii::$app->controller->action->id : 'nil' ?>" itemscope itemtype="http://schema.org/WebPage">
<?php $this->beginBody() ?>
<a class="skip-link" href="#main-content">Zum Inhalt springen</a>
<main id="main-content" role="main">
    <?php if (YII_ENV_DEV): ?>
        <div class="sizer">
            <div class="d-sm-none">X-SMALL</div>
            <div class="d-none d-sm-block d-md-none">SMALL</div>
            <div class="d-none d-md-block d-lg-none">MEDIUM</div>
            <div class="d-none d-lg-block d-xl-none">LARGE</div>
            <div class="d-none d-xl-block d-xxl-none">EXTRA LARGE</div>
            <div class="d-none d-xxl-block">EXTRA EXTRA LARGE</div>
        </div>
    <?php endif; ?>
    <?php
    $controllerId = Yii::$app->controller->id;
    $lessonPath = (string)Yii::$app->request->get('path', '');
    $isActiveBlog = $controllerId === 'blog';
    $isActiveRatgeber = $controllerId === 'lesson' && str_starts_with($lessonPath, 'ratgeber');
    $isActiveLernen = $controllerId === 'lesson' && str_starts_with($lessonPath, 'lektionen');
    $isActiveWerkzeuge = in_array($controllerId, ['fingering', 'fretboard', 'tuner', 'metronome', 'music-paper', 'amp-simulator'], true)
        || ($controllerId === 'lesson' && $lessonPath === 'tools');
    $isActiveKatalog = in_array($controllerId, ['catalog', 'album', 'video', 'quote', 'joke', 'glossary'], true)
        || ($controllerId === 'lesson' && $lessonPath === 'links');
    $isActiveKleinanzeigen = $controllerId === 'advertisement';
    ?>
    <nav class="navbar" aria-label="Hauptmenü">
        <div class="container-fluid">
            <a class="navbar__logo" href="<?= Yii::$app->homeUrl ?>">
                <img src="/img/logo.png" alt="Logo" width="32" height="32">
                <span>ELECTRICBASS</span>
            </a>
            <button class="navbar__toggle" type="button" aria-controls="navbarMenu" aria-expanded="false" aria-label="Menü öffnen">
                <span class="navbar__toggle-bar"></span>
                <span class="navbar__toggle-bar"></span>
                <span class="navbar__toggle-bar"></span>
            </button>
            <ul class="navbar__menu" id="navbarMenu">
                <li class="navbar__menu-item">
                    <a class="navbar__menu-link<?= $isActiveBlog ? ' navbar__menu-link--active' : '' ?>" href="<?= Url::to(['/blog/index']) ?>"<?= $isActiveBlog ? ' aria-current="page"' : '' ?>>Blog</a>
                </li>
                <li class="navbar__menu-item navbar-dropdown">
                    <a class="navbar__menu-link navbar-dropdown__button<?= $isActiveRatgeber ? ' navbar__menu-link--active' : '' ?>" href="#" aria-haspopup="true" aria-expanded="false"<?= $isActiveRatgeber ? ' aria-current="true"' : '' ?>>Ratgeber</a>
                    <ul class="navbar-dropdown__content">
                        <li class="navbar-dropdown-item"><a href="<?= Url::to(['/lesson/index', 'path' => 'ratgeber']) ?>">Übersicht</a></li>
                        <li class="navbar-dropdown-item"><a href="<?= Url::to(['/lesson/index', 'path' => 'ratgeber/bass']) ?>">Bass</a></li>
                        <li class="navbar-dropdown-item"><a href="<?= Url::to(['/lesson/index', 'path' => 'ratgeber/verstaerker']) ?>">Verstärker</a></li>
                        <li class="navbar-dropdown-item"><a href="<?= Url::to(['/lesson/index', 'path' => 'ratgeber/zubehoer']) ?>">Zubehör</a></li>
                        <li class="navbar-dropdown-item"><a href="<?= Url::to(['/lesson/index', 'path' => 'ratgeber/saiten']) ?>">Saiten</a></li>
                        <li class="navbar-dropdown-item"><a href="<?= Url::to(['/lesson/index', 'path' => 'ratgeber/neu-gebraucht-miete']) ?>">Kauf und Miete</a></li>
                        <li class="navbar-dropdown-item"><a href="<?= Url::to(['/lesson/index', 'path' => 'ratgeber/fuer-eltern']) ?>">Für Eltern</a></li>
                        <li class="navbar-dropdown-item"><a href="<?= Url::to(['/lesson/index', 'path' => 'ratgeber/besondere-bassarten']) ?>">Besondere Bässe</a></li>
                        <li class="navbar-dropdown-item"><a href="<?= Url::to(['/lesson/index', 'path' => 'ratgeber/faq']) ?>">FAQ</a></li>
                    </ul>
                </li>
                <li class="navbar__menu-item navbar-dropdown">
                    <a class="navbar__menu-link navbar-dropdown__button<?= $isActiveLernen ? ' navbar__menu-link--active' : '' ?>" href="#" aria-haspopup="true" aria-expanded="false"<?= $isActiveLernen ? ' aria-current="true"' : '' ?>>Lernen</a>
                    <ul class="navbar-dropdown__content">
                        <li class="navbar-dropdown-item"><a href="<?= Url::to(['/lesson/index', 'path' => 'lektionen']) ?>">Übersicht</a></li>
                        <li class="navbar-dropdown__heading">Grundlagen &amp; Aufbau</li>
                        <li class="navbar-dropdown-item"><a href="<?= Url::to(['/lesson/index', 'path' => 'lektionen/grundlagen']) ?>">Grundlagen</a></li>
                        <li class="navbar-dropdown-item"><a href="<?= Url::to(['/lesson/index', 'path' => 'lektionen/spieltechniken']) ?>">Spieltechniken</a></li>
                        <li class="navbar-dropdown__heading">Lernpfade</li>
                        <li class="navbar-dropdown-item"><a href="<?= Url::to(['/lesson/index', 'path' => 'lektionen/rock-pop']) ?>">Rock &amp; Pop</a></li>
                        <li class="navbar-dropdown-item"><a href="<?= Url::to(['/lesson/index', 'path' => 'lektionen/blues']) ?>">Blues</a></li>
                        <li class="navbar-dropdown__heading">Werkzeugkasten</li>
                        <li class="navbar-dropdown-item"><a href="<?= Url::to(['/lesson/index', 'path' => 'lektionen/fitness']) ?>">Fingerübungen</a></li>
                        <li class="navbar-dropdown-item"><a href="<?= Url::to(['/lesson/index', 'path' => 'lektionen/rhythmik']) ?>">Rhythmus</a></li>
                        <li class="navbar-dropdown-item"><a href="<?= Url::to(['/lesson/index', 'path' => 'lektionen/tonleiter']) ?>">Tonleitern</a></li>
                        <li class="navbar-dropdown-item"><a href="<?= Url::to(['/lesson/index', 'path' => 'lektionen/arpeggio']) ?>">Arpeggios</a></li>
                        <li class="navbar-dropdown-item"><a href="<?= Url::to(['/lesson/index', 'path' => 'lektionen/bassriff']) ?>">Bass-Riffs</a></li>
                        <li class="navbar-dropdown-item"><a href="<?= Url::to(['/lesson/index', 'path' => 'lektionen/harmonielehre']) ?>">Harmonielehre</a></li>
                        <li class="navbar-dropdown-item"><a href="<?= Url::to(['/lesson/index', 'path' => 'lektionen/ueben']) ?>">Üben</a></li>
                    </ul>
                </li>
                <li class="navbar__menu-item navbar-dropdown">
                    <a class="navbar__menu-link navbar-dropdown__button<?= $isActiveWerkzeuge ? ' navbar__menu-link--active' : '' ?>" href="#" aria-haspopup="true" aria-expanded="false"<?= $isActiveWerkzeuge ? ' aria-current="true"' : '' ?>>Werkzeuge</a>
                    <ul class="navbar-dropdown__content">
                        <li class="navbar-dropdown-item"><a href="<?= Url::to(['/lesson/index', 'path' => 'tools']) ?>">Übersicht</a></li>
                        <li class="navbar-dropdown-item"><a href="<?= Url::to(['/fingering/index']) ?>">Fingersätze</a></li>
                        <li class="navbar-dropdown-item"><a href="<?= Url::to(['/fretboard/index']) ?>">Griffbrett</a></li>
                        <li class="navbar-dropdown-item"><a href="<?= Url::to(['/tuner/index']) ?>">Stimmgerät</a></li>
                        <li class="navbar-dropdown-item"><a href="<?= Url::to(['/metronome/index']) ?>">Metronom</a></li>
                        <li class="navbar-dropdown-item"><a href="<?= Url::to(['/amp-simulator/index']) ?>">Amp-Simulator</a></li>
                        <li class="navbar-dropdown-item"><a href="<?= Url::to(['/music-paper/index']) ?>">Notenpapier</a></li>
                    </ul>
                </li>
                <li class="navbar__menu-item navbar-dropdown">
                    <a class="navbar__menu-link navbar-dropdown__button<?= $isActiveKatalog ? ' navbar__menu-link--active' : '' ?>" href="#" aria-haspopup="true" aria-expanded="false"<?= $isActiveKatalog ? ' aria-current="true"' : '' ?>>Katalog</a>
                    <ul class="navbar-dropdown__content">
                        <li class="navbar-dropdown-item"><a href="<?= Url::to(['/catalog/overview']) ?>">Übersicht</a></li>
                        <li class="navbar-dropdown-item"><a href="<?= Url::to(['/catalog/index', 'category' => 'lehrbuecher']) ?>">Lehrbücher</a></li>
                        <li class="navbar-dropdown-item"><a href="<?= Url::to(['/catalog/index', 'category' => 'dvds']) ?>">Lehrbücher mit DVDs</a></li>
                        <li class="navbar-dropdown-item"><a href="<?= Url::to(['/catalog/index', 'category' => 'buecher']) ?>">Bücher zum Thema Bass</a></li>
                        <li class="navbar-dropdown-item"><a href="<?= Url::to(['/catalog/index', 'category' => 'alben']) ?>">Bass-Alben</a></li>
                        <li class="navbar-dropdown-item"><a href="<?= Url::to(['/video/index']) ?>">Bass-Videos</a></li>
                        <li class="navbar-dropdown-item"><a href="<?= Url::to(['/lesson/index', 'path' => 'links']) ?>">Linkverzeichnis</a></li>
                    </ul>
                </li>
                <li class="navbar__menu-item">
                    <a class="navbar__menu-link<?= $isActiveKleinanzeigen ? ' navbar__menu-link--active' : '' ?>" href="<?= Url::to(['/advertisement/index']) ?>"<?= $isActiveKleinanzeigen ? ' aria-current="page"' : '' ?>>Kleinanzeigen</a>
                </li>
                <li class="navbar__menu-item navbar-dropdown">
                    <a class="navbar__menu-link navbar-dropdown__button navbar__searchTrigger" href="#" aria-label="Suche öffnen" aria-expanded="false" aria-haspopup="true">
                        <img class="navbar__searchIcon" src="/img/search.png" alt="" width="21" height="21">
                        <span class="navbar__searchLabel">Suche</span>
                    </a>
                    <ul class="navbar-dropdown__content">
                        <li class="navbar-dropdown-item">
                            <form class="search" action="<?= Url::toRoute('/search/index') ?>" method="get" role="search">
                                <input class="search__input navbar-dropdown__search" type="search" name="term" placeholder="Suchen nach..." aria-label="Suchbegriff">
                                <input class="search__submit" type="submit" value="Suchen">
                            </form>
                        </li>
                    </ul>
                </li>
            </ul>
        </div>
    </nav>

    <div class="container-fluid navbar-border-bottom"><div class="border"></div></div>

    <?php if ($controllerId === 'lesson' && \app\features\lesson\models\Lesson::isPreview()): ?>
        <?php $previewExitUrl = explode('?', Yii::$app->request->getUrl())[0] . '?preview=0' ?>
        <div class="container-fluid">
            <div class="flash flash--warning" role="status">
                Vorschau-Modus aktiv: Entwürfe werden angezeigt.
                <a href="<?= Html::encode($previewExitUrl) ?>">Vorschau beenden</a>
            </div>
        </div>
    <?php endif; ?>

    <?php if (!empty($this->params['breadcrumbs'])): ?>
    <nav class="container-fluid breadcumbList" aria-label="Breadcrumbmenü">
        <a class="breadcumbList__home" href="javascript:window.location.href='<?= Url::home() ?>'"><img src="/img/home.svg" alt="Home"></a>
        <ol vocab="https://schema.org/" typeof="BreadcrumbList">
            <?php foreach ($this->params['breadcrumbs'] as $itemCount => $item): ?>
                <?php if (is_array($item)): ?>
                <li property="itemListElement" typeof="ListItem">
                    <a property="item" typeof="WebPage" href="<?= Url::to($item['url']) ?>">
                    <span property="name"><?= $item['label'] ?></span></a>
                    <meta property="position" content="<?= $itemCount + 1 ?>">
                </li>
                <?php endif; ?>
                <?php if (is_string($item)): ?>
                <li property="itemListElement" typeof="ListItem">
                    <span property="name"><?= $item ?></span>
                    <meta property="position" content="<?= $itemCount + 1 ?>">
                </li>
                <?php endif; ?>
            <?php endforeach; ?>
        </ol>
    </nav>
    <?php endif; ?>

    <?php if (isset($this->blocks['jumbotron'])): ?>
        <?= $this->blocks['jumbotron'] ?>
    <?php endif; ?>

    <div class="container-fluid container--content">
        <?= $content ?>
    </div>

</main>
<footer class="footer">
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-5 col-xs-10">
                <h5 class="footer__title">Über ELECTRICBASS</h5>
                <p class="footer__text">ELECTRICBASS ist die Website für Bassistinnen und Bassisten – mit Blog, Ratgeber, Lernmaterial und allem rund um E-Bass, Kontrabass und den bässten Job in der Band.</p>
            </div>
            <nav class="col-md-3 offset-md-1 col-xs-6" aria-label="Fusszeilenmenü: Kontakt &amp; Info">
                <h5 class="footer__title">Kontakt &amp; Info</h5>
                <?= Menu::widget([
                    'options' => ['class' => 'footer__list'],
                    'items' => [
                        ['label' => 'Impressum', 'url' => ['/lesson/index', 'path' => 'impressum']],
                        ['label' => 'Datenschutz', 'url' => ['/homepage/datenschutz']],
                        ['label' => 'Kontakt', 'url' => ['/contact/index']],
                        ['label' => 'Sitemap', 'url' => ['/lesson/index', 'path' => 'sitemap']],
                        ['label' => 'Facebook', 'url' => 'https://www.facebook.com/ElectricBassCH', 'template' => '<a href="{url}" target="_blank" rel="nofollow">{label}</a>'],
                        ['label' => 'X.com', 'url' => 'https://x.com/ElectricBassCH', 'template' => '<a href="{url}" target="_blank" rel="nofollow">{label}</a>'],
                    ]]); ?>
            </nav>
            <div class="col-md-3 col-xs-6">
                <form class="search" action="<?= Url::toRoute('/search/index') ?>" method="get" role="search">
                    <input class="search__input" type="search" name="term" placeholder="Suchen nach..." aria-label="Suchbegriff">
                    <input class="search__submit" type="submit" value="Suchen">
                </form>
            </div>
            <?php if (Yii::$app->controller->id === 'homepage' && isset(Yii::$app->controller->action) && Yii::$app->controller->action->id === 'index'): ?>
            <div class="col-md-12">
                <hr class="footer__hr">
            </div>
            <nav class="col-12 col-md-4" aria-label="Fusszeilenmenü: E-Bass lernen">
                <h5 class="footer__title">E-Bass lernen</h5>
                <ul class="footer__list">
                    <li><?= Html::a('Fingerübungen für E-Bassisten', ['/lesson/index', 'path' => 'lektionen/fitness']) ?></li>
                    <li><?= Html::a('Tonleiterübungen für den E-Bass', ['/lesson/index', 'path' => 'lektionen/tonleiter']) ?></li>
                    <li><?= Html::a('Bass-Riffs aller Stilrichtungen', ['/lesson/index', 'path' => 'lektionen/bassriff']) ?></li>
                    <li><?= Html::a('Rhythmusübungen für Bassisten', ['/lesson/index', 'path' => 'lektionen/rhythmik']) ?></li>
                    <li><?= Html::a('Arpeggios für den E-Bass', ['/lesson/index', 'path' => 'lektionen/arpeggio']) ?></li>
                    <li><?= Html::a('Blues-Übungen für Bassisten', ['/lesson/index', 'path' => 'lektionen/blues']) ?></li>
                    <li><?= Html::a('Harmonielehre und Musiktheorie für E-Bass', ['/lesson/index', 'path' => 'lektionen/harmonielehre']) ?></li>
                    <li><?= Html::a('Walking Bass Übungen für E- und Kontrabass', ['/lesson/index', 'path' => 'lektionen/walking-bass']) ?></li>
                </ul>
            </nav>
            <nav class="col-12 col-md-4" aria-label="Fusszeilenmenü: Kataloge &amp; mehr">
                <h5 class="footer__title">Kataloge & mehr</h5>
                <ul class="footer__list">
                    <li><?= Html::a('Lehrbücher mit CDs für E-Bass', ['/catalog/index', 'category' => 'lehrbuecher']) ?></li>
                    <li><?= Html::a('Lehrbücher mit DVDs für E-Bass', ['/catalog/index', 'category' => 'dvds']) ?></li>
                    <li><?= Html::a('Bücher zum Thema Bass', ['/catalog/index', 'category' => 'buecher']) ?></li>
                    <li><?= Html::a('Musikalben von E-Bassisten', ['/catalog/index', 'category' => 'alben']) ?></li>
                    <li><?= Html::a('Videos von und für E-Bassisten', ['/video/index']) ?></li>
                    <li><?= Html::a('Linkverzeichnis zum Thema E-Bass', ['/lesson/index', 'path' => 'links']) ?></li>
                    <li><?= Html::a('Witze über Bassisten', ['/joke/index']) ?></li>
                    <li><?= Html::a('Zitate berühmter Bassisten', ['/quote/index']) ?></li>
                </ul>
            </nav>
            <nav class="col-12 col-md-4" aria-label="Fusszeilenmenü: Weitere Infos">
                <h5 class="footer__title">Weitere Infos</h5>
                <ul class="footer__list">
                    <li><?= Html::a('Blog für E-Bass und Bassisten', ['/blog']) ?></li>
                    <li><?= Html::a('Ratgeber für Einsteiger und Eltern', ['/lesson/index', 'path' => 'ratgeber']) ?></li>
                    <li><?= Html::a('Fingersätze für Tonleitern, Intervalle und Akkorde', ['/fingering/index']) ?></li>
                    <li><?= Html::a('Interaktives Griffbrett für E-Bass', ['/fretboard/index']) ?></li>
                    <li><?= Html::a('Online Stimmgerät für E-Bass', ['/tuner/index']) ?></li>
                    <li><?= Html::a('Einfaches Online Metronom', ['/metronome/index']) ?></li>
                    <li><?= Html::a('Notenpapier zum Herunterladen und Ausdrucken', ['/music-paper/index']) ?></li>
                    <li><?= Html::a('Kleinanzeigen für Bassisten', ['/advertisement/index']) ?></li>
                    <li><?= Html::a('Glossar für Bassisten', ['/glossary/index']) ?></li>
                </ul>
            </nav>
            <?php endif; ?>
            <div class="col-md-12">
                <hr class="footer__hr">
            </div>
            <div class="col-md-6">
                <p class="footer__text">&copy; 1998-<?= date('Y') ?> ELECTRICBASS</p>
            </div>
            <div class="col-md-6">
                <p class="text-end footer__text">Ein <a target="_blank" href="https://tebe.ch">tebe.ch</a> Projekt</p>
            </div>
        </div>
    </div>
</footer>
<?php $this->endBody() ?>
<script>
    function loadPartial(url, bodyParams, intoElement) {
        const element = document.querySelector(intoElement);
        element.style.visibility = 'hidden';
        fetch(url, {
            method: 'POST',
            headers: {
                'X-CSRF-Token': document.head.querySelector("[name~=csrf-token][content]").content,
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(bodyParams)
        })
            .then(response => response.text())
            .then(html => {
                element.innerHTML = html + element.innerHTML;
                element.style.visibility = 'visible';
            })
            .catch(error => {
                element.innerHTML = 'Fehler: ' + error.message + element.innerHTML;
                element.style.visibility = 'visible';
            });
    }

    document.addEventListener("DOMContentLoaded", () => {
        // move table of contents to sidebar
        const tableOfContents = document.querySelector(".table-of-contents");
        const sidebar = document.querySelector(".sidebar__inner");
        if (tableOfContents && sidebar) {
            sidebar.prepend(tableOfContents);
        }

        // open all external links in a new tab or window
        const currentHost = window.location.hostname.replace('https://', '').replace('http://', ''). replace('www.', '');
        const links = document.querySelectorAll("a");
        links.forEach(link => {
            if (link.hostname) {
                const linkHostname = link.hostname.replace('https://', '').replace('http://', ''). replace('www.', '');
                if (linkHostname !== currentHost) {
                    if (link.getAttribute("target") === null) {
                        link.setAttribute("target", "_blank");
                    }
                    if (link.getAttribute("rel") === null) {
                        link.setAttribute("rel", "noopener noreferrer");
                    }
                }
            }
        });
    });

    // load embedded media players only after a click; the consent is remembered per player type
    (function () {
        const prefix = 'embed-consent-';
        function load(item) {
            const template = item.querySelector('template');
            if (!template) { return; }
            item.replaceWith(template.content.cloneNode(true));
        }
        function loadConsented() {
            document.querySelectorAll('.embed-placeholder').forEach(item => {
                if (localStorage.getItem(prefix + item.dataset.embedType) === 'granted') {
                    load(item);
                }
            });
        }
        document.addEventListener('click', function (event) {
            const placeholder = event.target.closest('.embed-placeholder');
            if (!placeholder) { return; }
            localStorage.setItem(prefix + placeholder.dataset.embedType, 'granted');
            document.querySelectorAll('.embed-placeholder').forEach(item => {
                if (item.dataset.embedType === placeholder.dataset.embedType) {
                    load(item);
                }
            });
        });
        loadConsented();
    })();
</script>
</body>
</html>
<?php $this->endPage() ?>
