<?php

namespace app\features\widgets;

use app\features\blog\models\Blog;
use app\features\lesson\models\Lesson;
use yii\base\Widget;

final class ListView extends Widget
{
    public string $ratingStyle = '';
    public string $ratingContext = '';
    public bool $filterable = false;
    /** @var Blog[]|Lesson[] */
    public array $models = [];

    public function run()
    {
        return $this->render('listview', [
            'ratingStyle' => $this->ratingStyle,
            'ratingContext' => $this->ratingContext,
            'models' => $this->models,
            'filterable' => $this->filterable,
        ]);
    }
}
