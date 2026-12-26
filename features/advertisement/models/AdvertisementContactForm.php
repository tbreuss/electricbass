<?php

namespace app\features\advertisement\models;

use app\components\SpamProtectionValidator;
use yii\base\Model;

final class AdvertisementContactForm extends Model
{
    /** @var string */
    public $name;
    /** @var string */
    public $email;
    /** @var string */
    public $phone;
    /** @var string */
    public $message;
    /** @var string */
    public $nspm;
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
            'email' => 'Deine E-Mail-Adresse',
            'phone' => 'Deine Telefonnummer',
            'message' => 'Mitteilung an Anbieter',
            'nspm' => 'NSPM',
            'altcha' => 'Spam-Schutz',
        ];
    }

    /**
     * @phpstan-return array<int, array>
     */
    public function rules(): array
    {
        return [
            ['name', 'required'],
            ['name', 'filter', 'filter' => 'strip_tags'],
            ['email', 'required'],
            ['email', 'filter', 'filter' => 'strip_tags'],
            ['email', 'email'],
            ['phone', 'filter', 'filter' => 'strip_tags'],
            ['message', 'required'],
            ['message', 'filter', 'filter' => 'strip_tags'],
            ['nspm', 'safe'],
            [['website', 'formTime', 'altcha'], 'safe'],
            ['altcha', SpamProtectionValidator::class, 'honeypotAttribute' => 'website', 'timeAttribute' => 'formTime'],
        ];
    }
}
