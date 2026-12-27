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

        $strings = json_encode([
            'ariaLinkLabel' => 'Altcha.org besuchen',
            'error' => 'Verifizierung fehlgeschlagen. Bitte erneut versuchen.',
            'expired' => 'Verifizierung abgelaufen. Bitte erneut versuchen.',
            'footer' => 'Geschützt durch <a href="https://altcha.org/" target="_blank" aria-label="Altcha.org besuchen">ALTCHA</a>',
            'getAudioChallenge' => 'Audio-Aufgabe abrufen',
            'label' => 'Ich bin kein Roboter',
            'loading' => 'Wird geladen...',
            'reload' => 'Neu laden',
            'verify' => 'Prüfen',
            'verificationRequired' => 'Verifizierung erforderlich!',
            'verified' => 'Verifiziert',
            'verifying' => 'Wird überprüft...',
            'waitAlert' => 'Überprüfung läuft... bitte warten.',
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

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
        $html .= '<altcha-widget challengeurl="' . Html::encode($challengeUrl) . '" name="' . Html::encode($altchaName) . '" strings="' . Html::encode($strings) . '" style="display:block;width:100%;max-width:100%;--altcha-max-width:100%;--altcha-color-border:#d6d3ce;--altcha-color-border-focus:#d07a6a;--altcha-border-radius:6px;--altcha-color-base:#fcfcfb;--altcha-color-text:#3f3d38"></altcha-widget>';

        return $html;
    }
}
