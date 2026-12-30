<?php

namespace app\features\alphaTab;

use app\features\alphaTab\components\AlphaTabApi;
use app\features\alphaTab\models\AlphaTab;
use yii\web\GoneHttpException;
use yii\web\Response;
use yii\web\UnauthorizedHttpException;

final class Controller extends \yii\web\Controller
{
    public function actionView(string $uid): string
    {
        $model = (new AlphaTab())->findByUid($uid);

        if (is_null($model)) {
            throw new GoneHttpException();
        }

        $this->layout = 'empty';
        return $this->render('@app/features/alphaTab/views/view', [
           'alphaTab' => AlphaTabApi::fromModels(
               tab: $model,
               drums: $model->drums,
               debug: \Yii::$app->request->getQueryParam('debug') !== null,
           ),
        ]);
    }

    public function actionEditor(): string
    {
        $this->layout = 'empty';
        $notation = \Yii::$app->request->getBodyParam('content', '\title Test');
        $instrument = \Yii::$app->request->getBodyParam('instrument', 'NONE');
        $optionGroup = \Yii::$app->request->getBodyParam('optionGroup', 'NONE');
        $isDebug = \Yii::$app->request->getQueryParam('debug') !== null;
        return $this->render('@app/features/alphaTab/views/editor', [
            'alphaTab' => new AlphaTabApi(
                alphaTex: $notation,
                optionsGroup: $optionGroup,
                instrument: $instrument,
                debug: $isDebug,
            ),
            'instrument' => $instrument,
            'optionGroup' => $optionGroup,
            'notation' => $notation,
        ]);
    }

    public function actionDebug(string $key = '', ?string $uid = null, ?int $list = null, ?int $nopreview = null): Response|string
    {
        if ($key !== $_ENV['DEBUG_KEY']) {
            throw new UnauthorizedHttpException();
        }

        if ($list) {
            return $this->asJson(array_values(AlphaTab::find()->select('uid')->orderBy('uid')->column()));
        }

        $query = AlphaTab::find()->orderBy('uid');
        if ($uid !== null && $uid !== '') {
            $query->andWhere(['uid' => $uid]);
        }

        return $this->render('@app/features/alphaTab/views/debug', [
            'models' => $query->all(),
            'showPreview' => !$nopreview,
        ]);
    }
}
