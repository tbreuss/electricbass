<?php

namespace app\features\contact\models;

use app\components\SpamProtectionValidator;
use Yii;
use yii\base\Model;

/**
 * ContactForm is the model behind the contact form.
 */
final class ContactForm extends Model
{
    /** @var string */
    public $name;
    /** @var string */
    public $email;
    /** @var string */
    public $subject;
    /** @var string */
    public $body;
    /** @var string */
    public $website = '';
    /** @var string */
    public $formTime = '';
    /** @var string */
    public $altcha = '';

    /**
     * @phpstan-return array<int, array>
     */
    public function rules(): array
    {
        return [
            [['name', 'email', 'subject', 'body'], 'required'],
            ['email', 'email'],
            [['website', 'formTime', 'altcha'], 'safe'],
            ['altcha', SpamProtectionValidator::class, 'honeypotAttribute' => 'website', 'timeAttribute' => 'formTime'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributeLabels(): array
    {
        return [
            'name' => 'Name',
            'email' => 'E-Mail',
            'subject' => 'Betreff',
            'body' => 'Nachricht',
            'altcha' => 'Spam-Schutz',
        ];
    }

    /**
     * Sends an email to the specified email address using the information collected by this model.
     * @param string $email the target email address
     * @return boolean whether the model passes validation
     */
    public function contact($email)
    {
        return Yii::$app->mailer->compose()
            ->setTo($email)
            ->setFrom(Yii::$app->params['senderEmail'])
            ->setReplyTo([$this->email => $this->name])
            ->setSubject($this->subject)
            ->setTextBody($this->body)
            ->send();
    }
}
