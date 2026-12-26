<?php

namespace app\features\widgets;

use yii\base\Widget;
use yii\helpers\Html;
use yii\helpers\Url;

final class SpamProtection extends Widget
{
    public string $modelName = '';
    public string $altchaAttribute = 'altcha';
    public string $honeypotAttribute = 'website';
    public string $timeAttribute = 'formTime';
    /** @var string|array */
    public $challengeAction = '/site/altcha-challenge';

    public function run(): string
    {
        $timeName = $this->modelName . '[' . $this->timeAttribute . ']';
        $honeypotId = $this->modelName . '-' . $this->honeypotAttribute;
        $honeypotName = $this->modelName . '[' . $this->honeypotAttribute . ']';
        $altchaName = $this->modelName . '[' . $this->altchaAttribute . ']';
        $challengeUrl = Url::to($this->challengeAction);

        $html = Html::hiddenInput($timeName, (string)time());
        $html .= '<div class="form__hp" aria-hidden="true">';
        $html .= Html::label('Website', $honeypotId, ['class' => 'form__label']);
        $html .= Html::textInput($honeypotName, '', [
            'id' => $honeypotId,
            'class' => 'form__textInput',
            'autocomplete' => 'off',
            'tabindex' => '-1',
        ]);
        $html .= '</div>';
        $html .= '<altcha-widget challengeurl="' . Html::encode($challengeUrl) . '" name="' . Html::encode($altchaName) . '" style="display:block;width:100%;max-width:100%;--altcha-max-width:100%;font-size:14px"></altcha-widget>';

        return $html;
    }
}
