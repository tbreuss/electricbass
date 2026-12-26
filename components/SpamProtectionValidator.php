<?php

namespace app\components;

use yii\validators\Validator;

final class SpamProtectionValidator extends Validator
{
    public $skipOnEmpty = false;
    public string $honeypotAttribute = 'website';
    public string $timeAttribute = 'formTime';
    public int $minSeconds = SpamProtection::MIN_SECONDS;

    public function validateAttribute($model, $attribute): void
    {
        $honeypot = (string)($model->{$this->honeypotAttribute} ?? '');
        $time = (string)($model->{$this->timeAttribute} ?? '');
        $value = (string)($model->{$attribute} ?? '');

        if (!SpamProtection::verifyHoneypot($honeypot)) {
            $this->addError($model, $attribute, 'Spam-Schutz: Anfrage blockiert.');
            return;
        }

        if (!SpamProtection::verifyTime($time, $this->minSeconds)) {
            $this->addError($model, $attribute, 'Bitte das Formular kurz prüfen und dann erneut absenden.');
            return;
        }

        if (!SpamProtection::verifySolution($value)) {
            $this->addError($model, $attribute, 'Spam-Schutz fehlgeschlagen. Bitte Seite neu laden und erneut versuchen.');
        }
    }
}
