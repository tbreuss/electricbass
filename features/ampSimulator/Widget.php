<?php

namespace app\features\ampSimulator;

class Widget extends \yii\base\Widget
{
    public function init(): void
    {
        Asset::register($this->getView());
    }

    public function run(): string
    {
        return $this->render('widget');
    }
}
