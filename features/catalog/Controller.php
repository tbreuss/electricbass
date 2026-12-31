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

        if (array_diff_key(Yii::$app->request->getQueryParams(), ['category' => ''])) {
            throw new GoneHttpException();
        }

        $defaults = [
            'page' => '1',
            'sort' => '-modified',
            'autor' => '',
            'publisher' => '',
            'series' => '',
        ];

        $page = (int)Yii::$app->request->getBodyParam('page', $defaults['page']);
        $sort = Yii::$app->request->getBodyParam('sort', $defaults['sort']);
        $autor = Yii::$app->request->getBodyParam('autor', $defaults['autor']);
        $publisher = Yii::$app->request->getBodyParam('publisher', $defaults['publisher']);
        $series = Yii::$app->request->getBodyParam('series', $defaults['series']);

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

        $provider = Catalog::getActiveDataProvider(
            page: $page,
            sort: $sort,
            category: $category,
            filter: $filter,
        );

        if ($provider->getModels() === []) {
            throw new GoneHttpException();
        }

        $latest = Catalog::findLatest($category, 10);
        $popular = Catalog::findPopular($category, 10);

        return $this->render('@app/features/catalog/views/index', [
            'models' => $provider->getModels(),
            'pagination' => $provider->getPagination(),
            'sort' => $provider->getSort(),
            'title' => $this->getListTitle($category),
            'sidebarTitle' => $this->getSidebarTitle($category),
            'pageTitle' => $this->getPageTitle($category, $provider),
            'metaDescription' => $this->getMetaDescription($category, $provider),
            'filter' => $filter,
            'category' => $category,
            'context' => $this->getContext($category),
            'latest' => $latest,
            'popular' => $popular,
            'urlFragments' => [
                'applied' => [
                    'page' => $page,
                    'sort' => $sort,
                    'autor' => $autor,
                    'publisher' => $publisher,
                    'series' => $series,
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

        #$model->increaseHits();

        $amazonProductDetail = null; // $this->getAmazonDetail($model->asin);

        return $this->render('@app/features/catalog/views/view', [
            'title' => $this->getListTitle($category),
            'model' => $model,
            'amazonProductDetail' => $amazonProductDetail,
            'similars' => $similars,
            'category' => $category
        ]);
    }

    private function getAmazonDetail(string $asin): ?AmazonProductDetail
    {
        try {
            return AmazonProductDetail::createByAsin($asin);
        } catch (ApiException $e) {
        } catch (Throwable $e) {
        }
        return null;
    }

    public function actionOverview(): string
    {
        $this->layout = 'onecol';
        return $this->render('@app/features/catalog/views/overview');
    }

    protected function getListTitle(string $category): string
    {
        $categories = [
            'lehrbuecher' => 'Lehrbücher & Lernmedien für E-Bass',
            'buecher' => 'Bücher über Bass & Bassisten',
        ];
        return $categories[$category] ?? 'Alle';
    }

    protected function getListTitleForAtoZ(string $category): string
    {
        $categories = [
            'lehrbuecher' => 'Lehrbücher & Lernmedien für E-Bass von A-Z',
            'buecher' => 'Bücher über Bass & Bassisten von A-Z',
        ];
        return $categories[$category] ?? 'Alle';
    }

    protected function getPageTitleForAtoZ(string $category): string
    {
        $categories = [
            'lehrbuecher' => 'Lehrbücher & Lernmedien zum E-Bass lernen',
            'buecher' => 'Bücher über Bass, Bassisten und Musik',
        ];
        return $categories[$category] ?? 'Alle';
    }

    protected function getMetaDescriptionForAtoZ(string $category): string
    {
        $categories = [
            'lehrbuecher' => 'Du willst E-Bass lernen? Hier findest du Lehrbücher und Lernmedien – als Buch, mit CD/DVD oder Download. Mit Noten, TABs und Playalongs.',
            'buecher' => 'Bücher über Bass und Bassisten: Biografien, Geschichte, Instrumentenkunde und Hintergründe für Musikinteressierte.',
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
