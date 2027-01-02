<?php

namespace app\features\catalog;

use Amazon\ProductAdvertisingAPI\v1\ApiException;
use app\components\AmazonProductDetail;
use app\components\entities\AtoZEntry;
use app\components\entities\AtoZGroupedEntries;
use app\features\catalog\models\Catalog;
use app\helpers\Url;
use Throwable;
use Yii;
use yii\data\ActiveDataProvider;
use yii\web\GoneHttpException;

final class Controller extends \yii\web\Controller
{
    public function actionAll(string $category): string|\yii\web\Response
    {
        if ($category === 'dvds') {
            return $this->redirect(['catalog/all', 'category' => 'lehrbuecher'], 301);
        }

        $groupedEntries = $this->makeAtoZ(Catalog::findAllAtoZ($category));
        $latest = Catalog::findLatest($category, 10);
        $popular = Catalog::findPopular($category, 10);

        Yii::$app->view->params['pageTitle'] = $this->getPageTitleForAtoZ($category);
        Yii::$app->view->params['metaDescription'] = $this->getMetaDescriptionForAtoZ($category);

        return $this->render('@app/features/catalog/views/all', [
            'groupedEntries' => $groupedEntries,
            'title' => $this->getListTitleForAtoZ($category),
            'category' => $category,
            'sidebarTitle' => $this->getSidebarTitle($category),
            'latest' => $latest,
            'popular' => $popular
        ]);
    }

    /**
     * @param Catalog[] $models
     * @return AtoZGroupedEntries[]
     */
    private function makeAtoZ(array $models): array
    {
        $char = '';
        $entries = [];
        foreach ($models as $model) {
            $firstChar = strtoupper(substr($model->title, 0, 1));
            if (is_numeric($firstChar)) {
                $firstChar = '0-9';
            }
            if ($char !== $firstChar) {
                $char = $firstChar;
            }
            $entries[$firstChar][] = new AtoZEntry(
                $model->title,
                $model->url,
                $model->isNew()
            );
        }

        $groups = [];
        foreach ($entries as $key => $value) {
            $groups[] = new AtoZGroupedEntries($key, $value);
        }

        return $groups;
    }

    public function actionIndex(string $category): string|\yii\web\Response
    {
        if ($category === 'dvds') {
            return $this->redirect(['catalog/index', 'category' => 'lehrbuecher'], 301);
        }

        $this->layout = 'empty';
        $picks = [];
        if ($category !== 'lehrbuecher') {
            $picks = $this->getPickedModels($category, [12666, 12968, 12728, 12658, 12519, 12509, 12726, 12523], []);
        }
        return $this->render('@app/features/catalog/views/index', [
            'title' => $this->getListTitle($category),
            'sidebarTitle' => $this->getSidebarTitle($category),
            'category' => $category,
            'pageTitle' => $this->getHubPageTitle($category),
            'metaDescription' => $this->getHubMetaDescription($category),
            'picks' => $picks,
        ]);
    }

    public function actionList(string $category, ?string $topic = null): string|\yii\web\Response
    {
        if ($category === 'dvds') {
            return $this->redirect($topic ? ['catalog/list', 'category' => 'lehrbuecher', 'topic' => $topic] : ['catalog/list', 'category' => 'lehrbuecher'], 301);
        }

        $topicDef = null;
        if ($topic !== null) {
            $topicDef = $this->getTopicDefinition($topic);
            if ($topicDef === null || $category !== 'lehrbuecher') {
                throw new GoneHttpException();
            }
        }

        $defaults = [
            'page' => '1',
            'sort' => '-modified',
            'autor' => '',
            'publisher' => '',
            'series' => '',
            'tag' => '',
        ];

        if (array_diff_key(Yii::$app->request->getQueryParams(), array_merge(['category' => '', 'topic' => ''], $defaults))) {
            throw new GoneHttpException();
        }

        $page = (int)Yii::$app->request->getBodyParam('page', Yii::$app->request->getQueryParam('page', $defaults['page']));
        $sort = (string)Yii::$app->request->getBodyParam('sort', Yii::$app->request->getQueryParam('sort', $defaults['sort']));
        $autor = (string)Yii::$app->request->getBodyParam('autor', Yii::$app->request->getQueryParam('autor', $defaults['autor']));
        $publisher = (string)Yii::$app->request->getBodyParam('publisher', Yii::$app->request->getQueryParam('publisher', $defaults['publisher']));
        $series = (string)Yii::$app->request->getBodyParam('series', Yii::$app->request->getQueryParam('series', $defaults['series']));
        $tag = (string)Yii::$app->request->getBodyParam('tag', Yii::$app->request->getQueryParam('tag', $defaults['tag']));

        $filter = [];

        if (!empty($autor)) {
            $filter['autor'] = $autor;
        }
        if (!empty($publisher)) {
            $filter['publisher'] = $publisher;
        }
        if (!empty($series)) {
            $filter['series'] = $series;
        }
        if ($topicDef !== null) {
            $filter = array_merge($filter, $this->topicFilter($topicDef));
            $tag = is_array($topicDef['tag'] ?? null) ? implode(',', $topicDef['tag']) : (string)($topicDef['tag'] ?? '');
        } elseif (!empty($tag)) {
            $filter['tag'] = $tag;
        }

        $provider = Catalog::getActiveDataProvider(
            page: $page,
            sort: $sort,
            category: $category,
            filter: $filter,
        );

        if ($provider->getModels() === []) {
            throw new GoneHttpException();
        }

        $this->layout = 'empty';
        $scopeFilter = $topicDef !== null ? $this->topicFilter($topicDef) : (!empty($filter['tag']) ? ['tag' => $filter['tag']] : []);
        $latest = Catalog::findLatest($category, 5, 0, $scopeFilter);
        $popular = Catalog::findPopular($category, 5, 0, $scopeFilter);

        $pageTitle = $this->getPageTitle($category, $provider);
        $metaDescription = $this->getMetaDescription($category, $provider);
        if ($topicDef) {
            $pageTitle = $topicDef['metaTitle'] . ' – Alle Titel';
            $metaDescription = $topicDef['metaDescription'] . ' Alle passenden Titel im Überblick.';
        } else {
            $activeFilterLabel = '';
            foreach (['tag' => $tag, 'autor' => $autor, 'publisher' => $publisher, 'series' => $series] as $k => $v) {
                if ($v !== '') { $activeFilterLabel = $v; break; }
            }
            if ($activeFilterLabel !== '') {
                $base = $this->getListTitle($category);
                $pageTitle = $base . ' – ' . $activeFilterLabel;
                $suffix = $category === 'buecher'
                    ? 'Finde passende Bücher über Bass und Bassisten.'
                    : 'Finde passende Lehrbücher und Lernmedien für E-Bass.';
                $metaDescription = $base . ' gefiltert nach ' . $activeFilterLabel . '. ' . $suffix;
            }
        }

        if (!$topicDef && (!empty($autor) || !empty($publisher) || !empty($series) || !empty($tag))) {
            Yii::$app->view->registerMetaTag(['name' => 'robots', 'content' => 'noindex,follow'], 'robots');
        }

        return $this->render('@app/features/catalog/views/list', [
            'models' => $provider->getModels(),
            'pagination' => $provider->getPagination(),
            'sort' => $provider->getSort(),
            'title' => $this->getListTitle($category),
            'sidebarTitle' => $this->getSidebarTitle($category),
            'pageTitle' => $pageTitle,
            'metaDescription' => $metaDescription,
            'filter' => $filter,
            'category' => $category,
            'context' => $this->getContext($category),
            'latest' => $latest,
            'popular' => $popular,
            'picks' => [],
            'topic' => $topicDef,
            'urlFragments' => [
                'applied' => [
                    'page' => $page,
                    'sort' => $sort,
                    'autor' => $autor,
                    'publisher' => $publisher,
                    'series' => $series,
                    'tag' => $tag,
                ],
                'defaults' => $defaults,
            ],
        ]);
    }

    /**
     * @param int|string $id
     * @throws \yii\db\Exception
     * @throws GoneHttpException
     */
    public function actionView($id, string $category): string|\yii\web\Response
    {
        if ($category === 'dvds') {
            return $this->redirect(['catalog/view', 'category' => 'lehrbuecher', 'id' => $id], 301);
        }

        $model = Catalog::findOneOrNull('/katalog/' . $category . '/' . $id, $category);

        if (is_null($model)) {
            throw new GoneHttpException();
        }

        $similars = Catalog::findSimilars($model->id, $model->getTagsAsArray(), 10);

        Url::rememberReferrer(['catalog/index', 'category' => $category], 'catalog' . $category);

        $model->increaseHits();

        $amazonProductDetail = null; // $this->getAmazonDetail($model->asin);

        return $this->render('@app/features/catalog/views/view', [
            'title' => $this->getListTitle($category),
            'sidebarTitle' => $this->getSidebarTitle($category),
            'model' => $model,
            'amazonProductDetail' => $amazonProductDetail,
            'similars' => $similars,
            'category' => $category
        ]);
    }

    public function actionOverview(): string
    {
        $this->layout = 'onecol';
        return $this->render('@app/features/catalog/views/overview');
    }

    public function actionTopicListRedirect(string $topic): \yii\web\Response
    {
        if ($topic === 'rock-pop-blues') {
            $topic = 'rock-pop';
        }
        return $this->redirect(['catalog/list', 'category' => 'lehrbuecher', 'topic' => $topic], 301);
    }

    public function actionLegacyTopicRedirect(string $topic, string $target = 'topic'): \yii\web\Response
    {
        if ($target === 'list') {
            return $this->redirect(['catalog/list', 'category' => 'lehrbuecher', 'topic' => $topic], 301);
        }
        return $this->redirect(['catalog/topic', 'topic' => $topic], 301);
    }

    public function actionTopic(string $topic): string|\yii\web\Response
    {
        $topicDef = $this->getTopicDefinition($topic);
        if ($topicDef === null) {
            throw new GoneHttpException();
        }

        $category = 'lehrbuecher';
        $this->layout = 'empty';

        $filter = $this->topicFilter($topicDef);
        $picks = $this->getPickedModels($category, $topicDef['pickIds'] ?? null, $filter);

        return $this->render('@app/features/catalog/views/topic', [
            'title' => $this->getListTitle($category),
            'sidebarTitle' => $this->getSidebarTitle($category),
            'pageTitle' => $topicDef['metaTitle'],
            'metaDescription' => $topicDef['metaDescription'],
            'filter' => $filter,
            'category' => $category,
            'context' => $this->getContext($category),
            'picks' => $picks,
            'topic' => $topicDef,
        ]);
    }

    /**
     * @param int[]|null $pickIds
     * @param array<string,mixed> $filter
     * @return Catalog[]
     */
    private function getPickedModels(string $category, ?array $pickIds, array $filter): array
    {
        if (is_array($pickIds) && $pickIds !== []) {
            $models = Catalog::find()
                ->where(['deleted' => 0, 'category' => $category, 'id' => $pickIds])
                ->indexBy('id')
                ->all();
            $ordered = [];
            foreach ($pickIds as $id) {
                if (isset($models[$id])) {
                    $ordered[] = $models[$id];
                }
            }
            return $ordered;
        }
        $provider = Catalog::getActiveDataProvider(page: 1, sort: '-rating', category: $category, filter: $filter);
        return array_slice($provider->getModels(), 0, 8);
    }

    /**
     * @return array{slug:string,tag:string,title:string,metaTitle:string,metaDescription:string,intro:string}|null
     */
    protected function getTopicDefinition(string $topic): ?array
    {
        // Roter Faden: Bonedo-Gliederung (6 Hauptgruppen).
        // Gruppe 2 "Spezifische Themen" ist bewusst eine flache, beliebig erweiterbare Liste
        // (Genres / Spieltechniken / Themen) - neue Themen hier einfach als Eintrag ergänzen.
        $topics = [
            // 1) Allgemeine Bass-Schulen
            'bass-schulen' => [
                'slug' => 'bass-schulen',
                'pickIds' => [1840, 12606, 2278, 2272],
                'tag' => ['Anfänger', 'Grundlagen'],
                'title' => 'Allgemeine Bass-Schulen',
                'metaTitle' => 'Allgemeine Bass-Schulen – E-Bass lernen von Grund auf',
                'metaDescription' => 'Allgemeine Bass-Schulen für E-Bass: strukturierter Einstieg mit Grundlagen, Technik, Grooves und Übungen.',
                'intro' => 'Eine gute Bass-Schule bringt dich Schritt für Schritt weiter: Technik, Timing, Rhythmus und erste Songs in sauberer Reihenfolge.',
                'bullets' => ['Noten/TAB lesen, Fingersatz und Timing von Grund auf', 'Vom ersten Groove bis zum spielbaren Song', 'Für Einsteiger und Wiedereinsteiger – oft mit Play-Alongs'],
                'faq' => [
                    ['q' => 'Brauche ich Notenkenntnisse für den Start?', 'a' => 'Nein. Viele Bass-Schulen arbeiten mit TABs und Begleitaufnahmen. Noten sind hilfreich, aber kein Muss.'],
                    ['q' => 'Wie lange brauche ich für eine Bass-Schule?', 'a' => 'Das hängt vom Tempo ab. Plane lieber regelmässig kurze Einheiten als selten lange.'],
                ],
                'lessonLinks' => [['label' => 'Lernpfad: Grundlagen', 'url' => '/lektionen/grundlagen']],
            ],
            // 2) Spezifische Themen (flache Liste: Genres / Techniken / Themen)
            'rock-pop' => [
                'slug' => 'rock-pop',
                'pickIds' => [12475, 2072, 1987, 2228],
                'tag' => ['Rock', 'Pop'],
                'title' => 'Rock & Pop',
                'metaTitle' => 'Rock & Pop Bass – Lehrbücher zu spezifischen Themen',
                'metaDescription' => 'Bass-Lehrbücher zu Rock und Pop: Grooves, Riffs und stiltypische Linien für Band und Jam.',
                'intro' => 'Spezifisches Thema Rock & Pop: Hier findest du Lernmaterial mit den typischen Grooves, Riffs und Linien dieser Stilrichtungen. Für Blues findest du hier eine eigene Rubrik.',
                'bullets' => ['Achtel-Grooves, Root-Notes und songdienliche Basslines', 'Bekannte Songs im Band-Kontext nachspielen lernen', 'Für Band, Jam und Repertoire – oft mit Noten, TABs oder Play-Alongs'],
                'faq' => [
                    ['q' => 'Für welches Level sind Rock-/Pop-Bücher?', 'a' => 'Sehr unterschiedlich. Achte auf Angaben zu Niveau, Sprache und ob TABs/Play-Alongs enthalten sind.'],
                ],
                'lessonLinks' => [['label' => 'Lektionen: Rock & Pop', 'url' => '/lektionen/rock-pop']],
            ],
            'blues' => [
                'slug' => 'blues',
                'pickIds' => [12474, 13029, 2267, 1918],
                'tag' => ['Blues'],
                'title' => 'Blues Bass',
                'metaTitle' => 'Blues Bass lernen – spezifische Themen: 12-Takt, Shuffle und Grooves',
                'metaDescription' => 'Blues-Bass lernen: Lehrbücher und Lernmedien für 12-Takt-Blues, Shuffle, Turnarounds und treibende Blues-Grooves.',
                'intro' => 'Spezifisches Thema Blues: der 12-Taktige, Shuffle-Grooves und Turnarounds – die Basis für Blues, Rock und viele Songs.',
                'bullets' => ['12-Takt-Form, Shuffle-Feel und Turnarounds verstehen', 'Sicher durch Blues-Standards und Jam-Situationen begleiten', 'Gute Basis für Rock, Soul und Blues-Jams – vom Einstieg bis Fortgeschritten'],
                'faq' => [
                    ['q' => 'Was brauche ich für Blues-Bass?', 'a' => 'Ein Gespür für Shuffle und das Bluesschema. Viele Bücher führen dich Schritt für Schritt durch den 12-Takt.'],
                    ['q' => 'Ist Blues auch für Anfänger geeignet?', 'a' => 'Ja. Das Bluesschema ist überschaubar und eignet sich ideal, um Timing und Groove zu trainieren.'],
                ],
                'lessonLinks' => [['label' => 'Lektionen: Blues', 'url' => '/lektionen/blues'], ['label' => 'Lektionen: Rhythmus', 'url' => '/lektionen/rhythmik']],
            ],
            'jazz' => [
                'slug' => 'jazz',
                'pickIds' => [13029, 12847, 12954, 12729],
                'tag' => ['Jazz'],
                'title' => 'Jazz Bass',
                'metaTitle' => 'Jazz Bass lernen – spezifische Themen: Standards, Linien und Begleitung',
                'metaDescription' => 'Jazz-Bass lernen: Lehrbücher und Lernmedien für Jazz-Standards, Linien, Begleitung und Improvisation.',
                'intro' => 'Spezifisches Thema Jazz: Standards spielen, Linien aufbauen und sicher begleiten – vom Einstieg bis zu fortgeschrittenen Themen.',
                'bullets' => ['Akkordtöne, Walking-Ansätze und typische Jazz-Linien', 'Standards sicher begleiten statt nur Tonleitern üben', 'Für Jazz-Einstieg bis Fortgeschrittene – Theorie-Grundlagen helfen'],
                'faq' => [
                    ['q' => 'Brauche ich Theorie für Jazz-Bass?', 'a' => 'Grundlagen in Akkordtönen und Skalen helfen sehr. Gute Lehrbücher führen dich aber Schritt für Schritt heran.'],
                    ['q' => 'Was ist der Unterschied zu Jazz & Walking Bass?', 'a' => 'Diese Rubrik sammelt Jazz-Material allgemein. Walking Bass vertieft speziell die Begleit- und Linien-Technik.'],
                ],
                'lessonLinks' => [['label' => 'Lektionen: Arpeggios', 'url' => '/lektionen/arpeggio'], ['label' => 'Lektionen: Harmonielehre', 'url' => '/lektionen/harmonielehre']],
            ],
            'funk-groove' => [
                'slug' => 'funk-groove',
                'pickIds' => [12667, 13033, 12804, 1987],
                'tag' => ['Funk', 'Groove', 'Motown', 'Soul', 'R&B/Soul'],
                'title' => 'Funk, Soul & Groove',
                'metaTitle' => 'Funk & Groove Bass – spezifische Themen: Timing und Feel',
                'metaDescription' => 'Funk-, Soul- und Groove-Bass: Lehrbücher für Timing, Ghost Notes und tragende Basslines.',
                'intro' => 'Spezifisches Thema Funk & Groove: Timing, Dämpfung und Feel – die Zutaten für lockere, treibende Basslines.',
                'bullets' => ['Ghost Notes, Dämpfung und Sechzehntel-Feel', 'Tightes Timing im Lock mit der Drums entwickeln', 'Funk-, Soul- und Motown-Grooves für Band und Jam'],
                'faq' => [
                    ['q' => 'Was zählt bei Funk am meisten?', 'a' => 'Timing und Dämpfung. Die Noten sind das eine – dein Anschlag macht den Groove.'],
                ],
                'lessonLinks' => [['label' => 'Lektionen: Rhythmus', 'url' => '/lektionen/rhythmik']],
            ],
            'walking-bass' => [
                'slug' => 'walking-bass',
                'pickIds' => [13029, 12517, 1914, 12918],
                'tag' => ['Walking Bass'],
                'title' => 'Walking Bass',
                'metaTitle' => 'Walking Bass lernen – Lehrbücher für E-Bass',
                'metaDescription' => 'Walking-Bass-Lehrbücher: lerne Akkordtöne, Linienbau und sichere Begleitung für Jazz, Blues und Standards.',
                'intro' => 'Spezifisches Thema Walking Bass: Akkordtöne, Durchgangstöne und Linien, die tragen – von Blues bis Jazz.',
                'bullets' => ['Viertel-Linien aus Akkordtönen, Skalen und Chromatik aufbauen', 'Swing-, Blues- und Jazz-Standards durchgehend begleiten', 'Ideal mit Grundkenntnissen in Akkorden/Harmonie'],
                'faq' => [
                    ['q' => 'Brauche ich Jazz-Theorie?', 'a' => 'Grundlagen helfen sehr. Gute Lehrbücher führen dich aber über Akkordtöne und Formen heran.'],
                ],
                'lessonLinks' => [['label' => 'Lektionen: Walking Bass', 'url' => '/lektionen/walking-bass']],
            ],
            'slap-bass' => [
                'slug' => 'slap-bass',
                'pickIds' => [12477, 12903, 1837, 1844],
                'tag' => ['Slaptechnik'],
                'title' => 'Slap-Bass',
                'metaTitle' => 'Slap-Bass lernen – Lehrbücher für Slap, Thumb & Pop',
                'metaDescription' => 'Slap-Bass lernen: Lehrbücher für Slap, Thumb, Pop und groovige Basslinien.',
                'intro' => 'Spezifisches Thema Slap-Bass: von den ersten Slap-Pattern bis zu sauberen, groovenden Linien.',
                'bullets' => ['Thumb, Pop, Ghost Notes und grundlegende Slap-Pattern', 'Sauberer, groovender Slap-Sound statt nur Geschwindigkeit', 'Am besten mit stabilem Timing – viele Titel mit Noten/TAB'],
                'faq' => [
                    ['q' => 'Kann ich Slap als Anfänger lernen?', 'a' => 'Die Basics ja. Ein stabiles Timing hilft, damit die Technik nicht verkrampft wird.'],
                ],
                'lessonLinks' => [['label' => 'Lektionen: Slap', 'url' => '/lektionen/slap']],
            ],
            'technik-fingeruebungen' => [
                'slug' => 'technik-fingeruebungen',
                'pickIds' => [12578, 1844, 12914, 1842],
                'tag' => ['Fingerübung'],
                'title' => 'Technik & Fingerübungen',
                'metaTitle' => 'Bass-Technik & Fingerübungen – Fitness für die Greifhand',
                'metaDescription' => 'Technik- und Fingerübungsbücher für E-Bass: Fingerfitness, Koordination und saubere Ausführung aufbauen.',
                'intro' => 'Spezifisches Thema Technik & Fingerübungen: gezielte Übungen für Fingerfitness, Koordination und saubere Ausführung.',
                'bullets' => ['Wechselschlag, Greifhand-Koordination und Fingerunabhängigkeit', 'Gezielte Kurz-Übungen für saubere, entspannte Ausführung', 'Als tägliche Ergänzung zu Songs/Grooves – für jedes Level'],
                'faq' => [
                    ['q' => 'Für wen sind Fingerübungen sinnvoll?', 'a' => 'Für Einsteiger und Fortgeschrittene – als kurzer Trainingsblock neben Songs und Grooves.'],
                ],
                'lessonLinks' => [['label' => 'Lektionen: Fingerübungen', 'url' => '/lektionen/fitness'], ['label' => 'Lektionen: Spieltechniken', 'url' => '/lektionen/spieltechniken']],
            ],
            'metal-hard-rock' => [
                'slug' => 'metal-hard-rock',
                'pickIds' => [12574, 12515, 2050, 1966],
                'tag' => ['Metal', 'Hard Rock'],
                'title' => 'Metal & Hard Rock',
                'metaTitle' => 'Metal & Hard Rock Bass – spezifische Themen',
                'metaDescription' => 'Metal- und Hard-Rock-Bass: Lehrbücher und Songmaterial für harte Riffs und treibende Linien.',
                'intro' => 'Spezifisches Thema Metal & Hard Rock: kraftvolle Riffs, tightes Timing und Linien mit Druck.',
                'bullets' => ['Treibende Achtel, Palm-Mute und druckvolle Riff-Figuren', 'Präzises Timing bei hohem Tempo und verzerrtem Sound', 'Für Metal-/Hard-Rock-Repertoire, oft song-orientiert mit TAB'],
                'faq' => [
                    ['q' => 'Ist Metal-Bass nur für Fortgeschrittene?', 'a' => 'Nein, es gibt auch einfache Metal-/Rock-Grooves. Tempo und Präzision sind die Herausforderung.'],
                ],
                'lessonLinks' => [['label' => 'Lektionen: Rock & Pop', 'url' => '/lektionen/rock-pop']],
            ],
            'latin' => [
                'slug' => 'latin',
                'pickIds' => [12511, 1965, 12635, 12476],
                'tag' => ['Latin'],
                'title' => 'Latin, Bossa & Samba',
                'metaTitle' => 'Latin Bass – Bossa, Samba und Tumbao lernen',
                'metaDescription' => 'Latin-Bass lernen: Lehrbücher für Bossa Nova, Samba, Tumbao und Clave-basierte Grooves.',
                'intro' => 'Spezifisches Thema Latin: Clavegefühl, Tumbao und die leichten, perkussiven Grooves von Bossa Nova und Samba.',
                'bullets' => ['Tumbao, Clave-Bezug und synkopierte Bassfiguren verstehen', 'Bossa-Nova- und Samba-Grooves authentisch begleiten', 'Rhythmusgefühl und Leichtigkeit wichtiger als Geschwindigkeit'],
                'faq' => [
                    ['q' => 'Was brauche ich für Latin-Bass?', 'a' => 'Vor allem Rhythmusgefühl und ein Gespür für die Clave. Technik darf dabei bewusst leicht bleiben.'],
                ],
                'lessonLinks' => [['label' => 'Lektionen: Rhythmus', 'url' => '/lektionen/rhythmik']],
            ],
            'play-alongs' => [
                'slug' => 'play-alongs',
                'pickIds' => [2152, 1840, 2192, 12574],
                'tag' => ['Play-Along'],
                'title' => 'Üben mit Play-Alongs',
                'metaTitle' => 'Play-Alongs als spezifisches Thema – mit Begleitung üben',
                'metaDescription' => 'Play-Alongs für E-Bass: mit Begleitung üben, Timing und Sicherheit im musikalischen Kontext verbessern.',
                'intro' => 'Spezifisches Thema Play-Alongs: Üben im musikalischen Kontext statt isolierter Übungen.',
                'bullets' => ['Zum Track spielen statt nur trocken zu üben', 'Timing, Phrasing und Sicherheit im echten Songkontext', 'Am besten als Ergänzung zu einer Schule oder Technikbuch'],
                'faq' => [
                    ['q' => 'Ersetzt ein Play-Along ein Lehrbuch?', 'a' => 'Meist nicht. Die Kombi aus Lehrbuch (Technik) und Play-Along (Anwendung) ist am effektivsten.'],
                ],
                'lessonLinks' => [['label' => 'Lektionen: Üben', 'url' => '/lektionen/ueben']],
            ],
            // 3) Songbooks von Bands/Artists, Alben
            'songbooks-bands-alben' => [
                'slug' => 'songbooks-bands-alben',
                'pickIds' => [2224, 1882, 2267, 2228],
                'series' => 'Bass Recorded Versions',
                'title' => 'Songbooks von Bands, Artists & Alben',
                'metaTitle' => 'E-Bass Songbooks: Transkriptionen von Bands & Alben',
                'metaDescription' => 'E-Bass-Songbooks mit exakten Transkriptionen (Noten/TAB) zu Band, Artist oder Album – Songs 1:1 nachspielen.',
                'intro' => 'Songbooks sind exakte Transkriptionen in Noten und Tabulatur – zu einer bestimmten Band, einem Artist oder einem Album. Ideal, wenn du deine Lieblingssongs 1:1 nachspielen willst.',
                'bullets' => ['Note-für-Note-Transkriptionen mit Noten und TAB', 'Original-Linien einer bestimmten Band, eines Artists oder Albums', 'Ab Grundkenntnissen sinnvoll – Schwierigkeit je Titel prüfen'],
                'faq' => [
                    ['q' => 'Für wen eignen sich Songbooks?', 'a' => 'Wenn du die ersten Schritte am Instrument schon gemacht hast und Basiswissen zu Technik und Rhythmus mitbringst.'],
                    ['q' => 'Was ist der Unterschied zu Compilations?', 'a' => 'Songbooks beziehen sich auf eine Band/einen Artist/ein Album. Compilations sind thematische Sampler (Genre/Technik) mit Songs verschiedener Künstler.'],
                ],
                'lessonLinks' => [['label' => 'Lektionen: Bass-Riffs', 'url' => '/lektionen/bassriff']],
            ],
            // 4) Compilations / Sampler (Titelmuster: Best of / Collection / Compilation) – einfache, handhabbare Regel
            'bass-compilations' => [
                'slug' => 'bass-compilations',
                'pickIds' => [1882, 12977, 2264, 12640],
                'tag' => [],
                'titleLike' => ['Best of', 'Collection', 'Compilation'],
                'title' => 'Compilations & Sampler',
                'metaTitle' => 'Bass-Compilations & Sampler – Genre- und Technik-Songbooks',
                'metaDescription' => 'Bass-Compilations und Sampler: thematische Songbooks (Genre oder Technik) mit Stücken verschiedener Künstler.',
                'intro' => 'Compilations sind Songbook-Sampler zu einem Thema – etwa einem Genre (Rock, Metal, Soul) oder einer Spieltechnik (Slap, Tapping) – und bündeln bekannte Songs verschiedener Künstler in einem Buch.',
                'bullets' => ['Song-Sampler zu einem Genre oder einer Spieltechnik', 'Verschiedene Künstler/Styles in einem Band vergleichen', 'Gut zum Repertoire-Aufbau und Entdecken neuer Linien'],
                'faq' => [
                    ['q' => 'Wie ordnen wir Compilations ein?', 'a' => 'Einfach per Titel: Bücher mit „Best of“, „Collection“ oder „Compilation“ im Titel landen hier. So bleibt die Zuordnung für uns handhabbar.'],
                    ['q' => 'Was ist der Unterschied zu Songbooks?', 'a' => 'Songbooks transkribieren eine Band/einen Artist/ein Album. Compilations/Sampler mischen Songs verschiedener Künstler zu einem Thema.'],
                ],
                'lessonLinks' => [['label' => 'Lektionen: Bass-Riffs', 'url' => '/lektionen/bassriff']],
            ],
            // 5) Songbooks eines bestimmten Bassisten / einer bestimmten Bassistin
            'artist-songbooks' => [
                'slug' => 'artist-songbooks',
                'pickIds' => [2091, 12977, 2152, 12729],
                'tag' => ['Jaco Pastorius', 'Flea', 'Jack Bruce', 'Victor Wooten', 'Marcus Miller', 'Stanley Clarke', 'Sting'],
                'title' => 'Songbooks von Bassisten & Bassistinnen',
                'metaTitle' => 'Songbooks von Bassisten – Jaco, Flea & Co. für E-Bass',
                'metaDescription' => 'Songbooks und Transkriptionen einzelner Bassisten und Bassistinnen: Stil, Linien und Signature-Sounds lernen.',
                'intro' => 'Wenn dich ein bestimmter Bassist oder eine bestimmte Bassistin inspiriert: Hier findest du Songbooks und Material zu ihrem Spiel.',
                'bullets' => ['Original-Lines und Signature-Phrasen einzelner Bass-Ikonen', 'Stil, Tonwahl und Phrasierung am echten Material nachvollziehen', 'Niveau stark unterschiedlich – vom Einsteiger bis Profi'],
                'faq' => [
                    ['q' => 'Für welches Level sind Artist-Songbooks?', 'a' => 'Das variiert je Artist stark. Prüfe die Schwierigkeit beim jeweiligen Titel.'],
                ],
                'lessonLinks' => [['label' => 'Lektionen: Bass-Riffs', 'url' => '/lektionen/bassriff']],
            ],
            // 6) Allgemeine Musik-Lehrbücher (instrumentunabhängig)
            'allgemeine-musik-lehrbuecher' => [
                'slug' => 'allgemeine-musik-lehrbuecher',
                'pickIds' => [12705, 1840, 12703, 12913],
                'tag' => ['Musiktheorie', 'Harmonielehre', 'Notenlesen', 'Skalen', 'Gehörbildung'],
                'title' => 'Allgemeine Musik-Lehrbücher',
                'metaTitle' => 'Allgemeine Musik-Lehrbücher – Harmonielehre, Rhythmik, Improvisation',
                'metaDescription' => 'Allgemeine Musik-Lehrbücher unabhängig vom Instrument: Harmonielehre, Rhythmik, Improvisation, Gehörbildung und mehr.',
                'intro' => 'Bücher, die Wissen unabhängig vom Instrument vermitteln – vor allem Harmonielehre, Rhythmik, Improvisation, Notenlesen und Gehörbildung.',
                'bullets' => ['Harmonielehre, Rhythmik, Notenlesen oder Gehörbildung', 'Musikalische Zusammenhänge unabhängig vom Instrument verstehen', 'Ideal als Ergänzung zum Bass-Unterricht, kein Griffbrett-Lehrbuch'],
                'faq' => [
                    ['q' => 'Brauche ich das als Bassist?', 'a' => 'Nein, aber es macht vieles leichter: Akkorde, Taktgefühl und Zusammenhänge werden verständlicher – auf jedem Instrument.'],
                ],
                'lessonLinks' => [['label' => 'Lektionen: Harmonielehre', 'url' => '/lektionen/harmonielehre'], ['label' => 'Lektionen: Rhythmus', 'url' => '/lektionen/rhythmik']],
            ],
        ];

        return $topics[$topic] ?? null;
    }

    /**
     * @param array{tag?:mixed,titleLike?:mixed,series?:mixed} $topic
     * @return array<string,mixed>
     */
    protected function topicFilter(array $topic): array
    {
        $filter = [];
        if (!empty($topic['tag'])) {
            $filter['tag'] = $topic['tag'];
        }
        if (!empty($topic['titleLike'])) {
            $filter['titleLike'] = $topic['titleLike'];
        }
        if (!empty($topic['series'])) {
            $filter['series'] = $topic['series'];
        }
        return $filter;
    }

    protected function getListTitle(string $category): string
    {
        $categories = [
            'lehrbuecher' => 'Lehrbücher & Lernmedien für E-Bass',
            'buecher' => 'Bücher über Bass & Bassisten',
        ];
        return $categories[$category] ?? 'Alle';
    }

    protected function getHubPageTitle(string $category): string
    {
        $categories = [
            'lehrbuecher' => 'Lehrbücher & Lernmedien für E-Bass – Empfehlungen & Themen',
            'buecher' => 'Bücher über Bass & Bassisten',
        ];
        return $categories[$category] ?? $this->getListTitle($category);
    }

    protected function getHubMetaDescription(string $category): string
    {
        $categories = [
            'lehrbuecher' => 'E-Bass Lernmedien finden: Empfehlungen, Themen-Einstiege und kuratierte Lehrbücher für Anfänger, Slap, Walking Bass, Funk, Play-Alongs und mehr.',
            'buecher' => 'Bücher über Bass und Bassisten: Biografien, Geschichte, Instrumentenkunde und Hintergründe.',
        ];
        return $categories[$category] ?? '';
    }

    protected function getListTitleForAtoZ(string $category): string
    {
        $categories = [
            'lehrbuecher' => 'Lehrbücher & Lernmedien für E-Bass von A–Z',
            'buecher' => 'Bücher über Bass & Bassisten von A–Z',
        ];
        return $categories[$category] ?? 'Alle';
    }

    protected function getPageTitleForAtoZ(string $category): string
    {
        $categories = [
            'lehrbuecher' => 'Lehrbücher & Lernmedien für E-Bass von A–Z',
            'buecher' => 'Bücher über Bass & Bassisten von A–Z',
        ];
        return $categories[$category] ?? 'Alle';
    }

    protected function getMetaDescriptionForAtoZ(string $category): string
    {
        $categories = [
            'lehrbuecher' => 'Alle Lehrbücher und Lernmedien für E-Bass im Überblick: alphabetisches A–Z-Verzeichnis mit Bass-Schulen, Songbooks und mehr.',
            'buecher' => 'Alle Bücher über Bass und Bassisten im Überblick: alphabetisches A–Z-Verzeichnis mit Biografien, Geschichte und Instrumentenkunde.',
        ];
        return $categories[$category] ?? 'Alle';
    }

    protected function getPageTitle(string $category, ActiveDataProvider $provider): string
    {
        $pagination = $provider->getPagination();
        if (is_bool($pagination)) {
            return ''; // TODO return better text if no pagination available
        }

        $page = $pagination->getPage() + 1;
        $pageCount = $pagination->getPageCount();
        $categories = [
            'lehrbuecher' => sprintf('Lehrbücher & Lernmedien zum E-Bass lernen (%d/%d)', $page, $pageCount),
            'buecher' => sprintf('Bücher über Bass & Bassisten (%d/%d)', $page, $pageCount),
        ];

        return $categories[$category] ?? '';
    }

    protected function getMetaDescription(string $category, ActiveDataProvider $provider): string
    {
        $pagination = $provider->getPagination();
        if (is_bool($pagination)) {
            return ''; // TODO return better text if no pagination available
        }

        $categories = [
            'lehrbuecher' => sprintf('Du willst E-Bass lernen? Hier findest du Lehrbücher und Lernmedien – als Buch, mit CD/DVD oder Download. Mit Noten, TABs und Playalongs - Seite %d von %d', $pagination->page + 1, $pagination->pageCount),
            'buecher' => sprintf('Bücher über Bass und Bassisten: Biografien, Geschichte, Instrumentenkunde und Hintergründe - Seite %d von %d', $pagination->page + 1, $pagination->pageCount),
        ];
        return $categories[$category] ?? '';
    }

    protected function getSidebarTitle(string $category): string
    {
        $categories = [
            'lehrbuecher' => 'Lernmedien',
            'buecher' => 'Bücher',
        ];
        return $categories[$category] ?? 'Alle';
    }

    public function getContext(string $category): string
    {
        switch ($category) {
            case 'buecher':
                return 'buch';
            case 'lehrbuecher':
                return 'lehrbuch';
        }
        return '';
    }
}
