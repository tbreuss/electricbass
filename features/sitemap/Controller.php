<?php

namespace app\features\sitemap;

use app\features\search\models\Search;
use Yii;
use yii\helpers\Url;
use yii\web\Response;

final class Controller extends \yii\web\Controller
{
    public function actionImages(): string
    {
        Yii::$app->response->format = Response::FORMAT_RAW;
        Yii::$app->response->headers->add('Content-Type', 'text/xml');
        return $this->renderPartial('@app/features/sitemap/views/images', [
            'hostInfo' => $_ENV['HOST_INFO'],
            'urls' => $this->getImages(),
        ]);
    }

    public function actionPages(): string
    {
        Yii::$app->response->format = Response::FORMAT_RAW;
        Yii::$app->response->headers->add('Content-Type', 'text/xml');

        $query = Search::getQueryObject();
        return $this->renderPartial('@app/features/sitemap/views/pages', [
            'query' => $query,
            'staticPages' => array_merge($this->getStaticPages(), $this->getCatalogPages())
        ]);
    }

    /**
     * @phpstan-return array<int, array{string, string}>
     */
    private function getCatalogPages(): array
    {
        $lastmod = date(\DateTime::ATOM, strtotime('2026-12-31 00:00'));
        $pages = [];
        foreach ([['catalog/overview'], ['catalog/index', 'category' => 'lehrbuecher'], ['catalog/list', 'category' => 'lehrbuecher'], ['catalog/all', 'category' => 'lehrbuecher'], ['catalog/index', 'category' => 'buecher'], ['catalog/list', 'category' => 'buecher'], ['catalog/all', 'category' => 'buecher']] as $route) {
            $pages[] = [Url::to($route, true), $lastmod];
        }
        $topics = ['bass-schulen','rock-pop','blues','jazz','funk-groove','walking-bass','slap-bass','technik-fingeruebungen','metal-hard-rock','latin','play-alongs','songbooks-bands-alben','bass-compilations','artist-songbooks','allgemeine-musik-lehrbuecher'];
        foreach ($topics as $topic) {
            $pages[] = [Url::to(['catalog/topic', 'topic' => $topic], true), $lastmod];
            $pages[] = [Url::to(['catalog/list', 'category' => 'lehrbuecher', 'topic' => $topic], true), $lastmod];
        }
        return $pages;
    }

    /**
     * @phpstan-return array<int, array{string, string}>
     */
    private function getStaticPages(): array
    {
        return [
            [
                Url::to(['/music-paper/index'], true),
                date(\DateTime::ATOM, strtotime('2020-12-06 09:30'))
            ],
            [
                Url::to(['/metronome/index'], true),
                date(\DateTime::ATOM, strtotime('2020-12-06 09:30'))
            ],
            [
                Url::to(['/tuner/index'], true),
                date(\DateTime::ATOM, strtotime('2026-12-26 10:00'))
            ],
            [
                Url::to(['/amp-simulator/index'], true),
                date(\DateTime::ATOM, strtotime('2026-12-27 00:00'))
            ],
            [
                Url::to(['/fretboard/index'], true),
                date(\DateTime::ATOM, strtotime('2026-12-26 10:00'))
            ],
            [
                Url::to(['/quote/index'], true),
                date(\DateTime::ATOM, strtotime('2020-12-06 09:30'))
            ],
        ];
    }

    private function getImages(): array
    {
        $path = (string)Yii::getAlias('@webroot/media/scores');
        $url = (string)Yii::getAlias('@web/media/scores');

        $images = [];
        foreach ($this->fetchImages() as $pageUrl => $items) {
            foreach ($items as $item) {
                $imgPath = $path . '/' . str_replace('/', '-x', $item['uid']) . '.webp';
                if (file_exists($imgPath)) {
                    $images[$pageUrl][] = [
                        'loc' => $url . '/' . str_replace('/', '-x', $item['uid']) . '.webp',
                        'title' => $item['title'],
                    ];
                }
            }
        }

        return $images;
    }

    private function fetchImages(): array
    {
        $sql = '
            SELECT lesson.url, alpha_tab.uid, alpha_tab.title
            FROM alpha_tab
            INNER JOIN lesson ON lesson.text LIKE CONCAT(\'%"\', alpha_tab.uid, \'"%\') AND lesson.deleted = 0        
        ';
        return Yii::$app->db->createCommand($sql)->queryAll(\PDO::FETCH_ASSOC | \PDO::FETCH_GROUP);
    }
}
