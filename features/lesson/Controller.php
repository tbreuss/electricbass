<?php

namespace app\features\lesson;

use app\features\lesson\models\Lesson;
use Yii;
use yii\web\GoneHttpException;

final class Controller extends \yii\web\Controller
{
    /**
     * @throws \yii\db\Exception
     * @throws \yii\web\GoneHttpException
     */
    public function actionIndex(string $path, ?string $preview = null): string
    {
        $preview = Lesson::applyPreviewParam($preview);

        $model = Lesson::findByUrl('/' . $path);

        if (is_null($model) || ($model->deleted === 1 && !$preview)) {
            throw new GoneHttpException();
        }

        if ($preview) {
            Yii::$app->response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        $tags = empty($model->tags) ? [] : explode(',', $model->tags);
        $similars = Lesson::findSimilars($model->id, $tags, 10);
        $latest = [];
        if (empty($similars)) {
            $latest = Lesson::findLatest($model->id, 10);
        }

        $children = Lesson::findAllChildren(trim($model->url, '/'), $preview);

        #$model->increaseHits();

        return $this->render('@app/features/lesson/views/index', [
            'model' => $model,
            'title' => $this->getTitle($model),
            'breadcrumbs' => $this->getBreadcrumbs($model, $preview),
            'similars' => $similars,
            'latest' => $latest,
            'children' => $children,
        ]);
    }

    /**
     * @phpstan-return array<int, array{"label": string, "url": string}|string>
     */
    protected function getBreadcrumbs(Lesson $model, bool $preview = false): array
    {
        static $breadcrumbs;
        if (!is_array($breadcrumbs)) {
            $parents = Lesson::findParents($model->url, $preview);
            foreach ($parents as $parent) {
                if ($parent->url === $model->url) {
                    continue;
                }
                $breadcrumbs[] = [
                    'label' => $parent->menuTitle,
                    'url' => $parent->url
                ];
            }
            $breadcrumbs[] = $model->menuTitle;
        }
        return $breadcrumbs;
    }

    protected function getTitle(Lesson $model): string
    {
        $segments = [];
        foreach ($this->getBreadcrumbs($model) as $breadcrumb) {
            if (is_string($breadcrumb)) {
                $segments[] = $breadcrumb;
            } elseif (isset($breadcrumb['label'])) {
                $segments[] = $breadcrumb['label'];
            }
        }
        // Die aktuelle Seite mit vollem Titel, die übergeordneten mit dem kurzen Menütitel
        array_pop($segments);
        $segments[] = $model->title;
        return join(' | ', array_reverse($segments));
    }
}
