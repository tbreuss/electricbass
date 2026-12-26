<?php

namespace app\features\advertisement\models;

use app\components\SpamProtectionValidator;
use yii\base\Model;

final class AdvertisementEmailForm extends Model
{
    /**
     * Fake (nur als Spamschutz benötigt)
     *
     * @var string
     */
    public $name;

    /**
     * @var string
     */
    public $email;

    /** @var string */
    public $website = '';
    /** @var string */
    public $formTime = '';
    /** @var string */
    public $altcha = '';

    /**
     * @return array<string, string>
     */
    public function attributeLabels(): array
    {
        return [
            'name' => 'Dein Name',
            'email' => 'Deine E-Mail',
            'altcha' => 'Spam-Schutz',
        ];
    }

    /**
     * @phpstan-return array<int, array>
     */
    public function rules(): array
    {
        return [
            ['name', 'safe'],
            ['email', 'required'],
            ['email', 'string', 'max' => 100, 'encoding' => 'utf-8'],
            ['email', 'email'],
            [['website', 'formTime', 'altcha'], 'safe'],
            ['altcha', SpamProtectionValidator::class, 'honeypotAttribute' => 'website', 'timeAttribute' => 'formTime'],
        ];
    }
}
