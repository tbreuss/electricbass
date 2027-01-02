<?php

namespace app\components;

use Yii;
use yii\base\Action;
use yii\web\Response;

final class AltchaChallengeAction extends Action
{
    public function run(): array
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        return SpamProtection::createChallenge();
    }
}
