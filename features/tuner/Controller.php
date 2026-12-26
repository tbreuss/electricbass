<?php

namespace app\features\tuner;

final class Controller extends \yii\web\Controller
{
    public function actionIndex(): string
    {
        $this->layout = 'empty';
        return $this->render('@app/features/tuner/views/index');
    }
}
