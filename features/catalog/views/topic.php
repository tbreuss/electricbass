<?php

/**
 * @var yii\web\View $this
 * @var string $title
 * @var string $sidebarTitle
 * @var string $pageTitle
 * @var string $metaDescription
 * @var string $category
 * @var string $context
 * @var array<string, string> $filter
 * @var app\features\catalog\models\Catalog[] $latest
 * @var app\features\catalog\models\Catalog[] $popular
 * @var app\features\catalog\models\Catalog[] $picks
 * @var array{slug:string,tag:string,title:string,metaTitle:string,metaDescription:string,intro:string,bullets?:array,faq?:array,lessonLinks?:array} $topic
 */

use app\features\widgets\CanonicalLink;
use app\helpers\Html;
use app\helpers\JsonLd;
use app\helpers\Url;

$this->title = $topic['title'] . ' | Katalog';
$this->params['breadcrumbs'][] = ['label' => 'Katalog', 'url' => ['catalog/overview']];
$this->params['breadcrumbs'][] = ['label' => $sidebarTitle, 'url' => ['catalog/index', 'category' => $category]];
$this->params['breadcrumbs'][] = $topic['title'];
$this->params['pageTitle'] = $topic['metaTitle'];
$this->params['metaDescription'] = $topic['metaDescription'];
CanonicalLink::widget(['isPaginated' => false, 'keepParams' => ['category', 'topic']]);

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
        ['@type' => 'ListItem', 'position' => 2, 'name' => $sidebarTitle, 'item' => Url::to(['catalog/index', 'category' => $category], true)],
        ['@type' => 'ListItem', 'position' => 3, 'name' => $topic['title'], 'item' => Yii::$app->request->absoluteUrl],
    ],
];

$faqJsonLd = null;
if (!empty($topic['faq'])) {
    $faqJsonLd = [
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => array_map(static fn(array $faq): array => [
            '@type' => 'Question',
            'name' => $faq['q'],
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq['a']],
        ], $topic['faq']),
    ];
}
?>

<?= JsonLd::script($breadcrumbJsonLd) ?>
<?php if ($faqJsonLd !== null): ?><?= JsonLd::script($faqJsonLd) ?><?php endif; ?>

<div class="catalog-hub">

    <section class="catalog-topic-hero">
        <p class="catalog-topic-hero__eyebrow">Thema · <?= Html::encode($title) ?></p>
        <h1 class="catalog-topic-hero__title"><?= Html::encode($topic['title']) ?></h1>
        <p class="catalog-topic-hero__lead"><?= Html::encode($topic['intro']) ?></p>
        <div class="catalog-topic-hero__actions">
            <a class="catalog-hero__button catalog-hero__button--primary" href="<?= Url::to(['catalog/list', 'category' => $category, 'topic' => $topic['slug']]) ?>">Alle Titel zu diesem Thema</a>
            <a class="catalog-hero__button" href="<?= Url::to(['catalog/index', 'category' => $category]) ?>">Alle Themen</a>
        </div>
        <p class="text-muted mt-3 mb-0"><small>Kuratierte Auswahl zur Orientierung. Preis und Verfügbarkeit findest du beim jeweiligen Anbieter (Amazon).</small></p>
    </section>

    <?php if (!empty($topic['bullets'])): ?>
        <div class="catalog-topic-bullets">
            <?php foreach ($topic['bullets'] as $i => $bullet): ?>
                <div class="catalog-topic-bullet">
                    <strong><?= ['Lernfokus', 'Dein Vorteil', 'Gut zu wissen'][$i] ?? 'Gut zu wissen' ?></strong>
                    <?= Html::encode($bullet) ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($picks)): ?>
        <section class="catalog-picks">
            <div class="catalog-picks__head">
                <div>
                    <p class="catalog-section__eyebrow">Ausgewählte Titel</p>
                    <h2 class="catalog-picks__title">Beliebte Lernmedien für dieses Thema</h2>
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
            <h2 class="catalog-cta__title">Alle Titel zu diesem Thema</h2>
            <p class="catalog-cta__text">Stöbere durch alle passenden Lehrbücher und Lernmedien – mit Filter, Sortierung und A–Z-Ansicht.</p>
        </div>
        <div class="catalog-cta__action">
            <a class="catalog-hero__button catalog-hero__button--primary" href="<?= Url::to(['catalog/list', 'category' => $category, 'topic' => $topic['slug']]) ?>">Alle Titel anzeigen</a>
        </div>
    </section>

    <?php if (!empty($topic['faq'])): ?>
        <section class="catalog-topic-faq">
            <h2 class="catalog-topic-faq__title">Häufige Fragen</h2>
            <div class="catalog-topic-faq__grid">
                <?php foreach ($topic['faq'] as $faq): ?>
                    <div>
                        <h3 class="catalog-topic-faq__q"><?= Html::encode($faq['q']) ?></h3>
                        <p class="catalog-topic-faq__a"><?= Html::encode($faq['a']) ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <?php if (!empty($topic['lessonLinks'])): ?>
        <div class="catalog-topic-links">
            <span class="catalog-topic-links__label">Passend dazu auf E-Bass:</span>
            <?php $links = []; foreach ($topic['lessonLinks'] as $lessonLink) { $links[] = Html::a($lessonLink['label'], $lessonLink['url']); } echo implode(' · ', $links); ?>
        </div>
    <?php endif; ?>

</div>
