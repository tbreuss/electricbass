<?php

namespace app\features\alphaTab;

use app\features\alphaTab\components\AlphaTabApi;
use app\features\alphaTab\models\AlphaTab;
use Yii;

final class Widget extends \yii\base\Widget
{
    public int $id = 0;
    public string $uid = '';
    public string $content = '';
    public ?array $options = null;
    public bool $playable = false;
    public bool $showPreview = true;

    public function __construct(
        private AlphaTab $model,
        array $config = [],
    ) {
        parent::__construct($config);
    }

    /**
     * @return string|void
     */
    public function run()
    {
        $isDebug = Yii::$app->request->getQueryParam('debug') !== null;

        if ($this->content !== '') {
            return $this->render('widget', [
                'alphaTab' => new AlphaTabApi(
                    alphaTex: $this->content,
                    optionsGroup: AlphaTabApi::OPTION_GROUP_DEFAULT,
                    options: $this->options,
                    instrument: AlphaTabApi::INSTRUMENT_FOUR_STRING_BASS,
                    debug: $isDebug,
                ),
                'playable' => $this->playable,
            ]);
        }

        if ($this->id < 1 && $this->uid === '') {
            return;
        }

        $model = $this->uid !== ''
            ? $this->model->findByUid($this->uid)
            : $this->model->findById($this->id);

        if ($model === null) {
            return;
        }

        [$tsNumerator, $tsDenominator] = $model->timeSignature();

        $options = $model->options;
        if (is_string($options)) {
            $decoded = json_decode($options, true);
            if (is_string($decoded)) {
                $decoded = json_decode($decoded, true);
            }
            $options = is_array($decoded) ? $decoded : null;
        }

        return $this->render('widget', [
            'alphaTab' => new AlphaTabApi(
                alphaTex: $model->alpha_tex,
                optionsGroup: $model->options_group,
                options: $options,
                instrument: $model->instrument,
                uid: $model->uid,
                timeSignatureNumerator: $tsNumerator,
                timeSignatureDenominator: $tsDenominator,
                barCount: $model->bar_count,
                drums: $model->drums,
                previewImagePath: $this->showPreview ? (string)Yii::getAlias('@webroot/media/scores') : null,
                previewImageUrl: $this->showPreview ? (string)Yii::getAlias('@web/media/scores') : null,
                previewImageAltText: $model->title,
                debug: $isDebug,
            ),
            'playable' => $this->playable,
        ]);
    }
}
