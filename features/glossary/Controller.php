<?php

namespace app\features\glossary;

use app\features\glossary\models\Glossar;
use Yii;
use yii\web\GoneHttpException;
use yii\web\Response;

final class Controller extends \yii\web\Controller
{
    public function actionIndex(?string $category = null): string
    {
        if (array_diff_key(Yii::$app->request->getQueryParams(), ['category' => ''])) {
            throw new GoneHttpException();
        }

        $glossars = Glossar::findAllByCategory($category);

        if (count($glossars) === 0) {
            throw new GoneHttpException();
        }

        return $this->render('@app/features/glossary/views/index', [
            'glossars' => $glossars,
            'selectedCategory' => $category
        ]);
    }

    public function actionView(string $id, string $category): string
    {
        $glossar = Glossar::findOneOrNull('/glossar/' . $category . '/' . $id);

        if (is_null($glossar)) {
            throw new GoneHttpException();
        }

        #$glossar->increaseHits();

        $categoryItems = Glossar::findAllByCategory($category);
        $related = [];
        $currentIndex = null;
        foreach ($categoryItems as $index => $item) {
            if ((int)$item->id === (int)$glossar->id) {
                $currentIndex = $index;
                break;
            }
        }

        if ($currentIndex !== null) {
            $count = count($categoryItems);
            for ($offset = 1; $offset <= $count && count($related) < 8; $offset++) {
                $after = $currentIndex + $offset;
                if ($after < $count) {
                    $related[] = $categoryItems[$after];
                }
                if (count($related) >= 8) {
                    break;
                }
                $before = $currentIndex - $offset;
                if ($before >= 0) {
                    $related[] = $categoryItems[$before];
                }
            }
        } else {
            foreach ($categoryItems as $item) {
                if ((int)$item->id === (int)$glossar->id) {
                    continue;
                }
                $related[] = $item;
                if (count($related) >= 8) {
                    break;
                }
            }
        }

        usort($related, static function (Glossar $a, Glossar $b): int {
            return strnatcasecmp((string)$a->title, (string)$b->title);
        });

        return $this->render('@app/features/glossary/views/view', [
            'glossar' => $glossar,
            'related' => $related,
            'selectedCategory' => $category
        ]);
    }

    public function actionReorder(): Response
    {
        $glossars = Glossar::find()
            ->orderBy(['category' => SORT_ASC, 'title' => SORT_ASC])
            ->all();
        $i = 0;
        foreach ($glossars as $glossar) {
            $glossar->autosort = $i;
            $glossar->save(false, ['autosort']);
            $i++;
        }
        return $this->redirect(['/glossary/index']);
    }
}
