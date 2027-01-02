<?php

/**
 * @var app\features\advertisement\models\Advertisement $advertisement
 * @var app\features\advertisement\models\AdvertisementContactForm $model
 * @var yii\web\View $this
 */

use app\features\widgets\SpamProtection;
use app\helpers\Html;
use app\helpers\Icon;

$this->title = 'Anbieter kontaktieren';
$this->params['breadcrumbs'][] = ['label' => 'Bassmarkt', 'url' => ['advertisement/index']];
$this->params['breadcrumbs'][] = ['label' => $advertisement->title, 'url' => $advertisement->url];
$this->params['breadcrumbs'][] = 'Anbieter kontaktieren';
$this->registerMetaTag(['name' => 'robots', 'content' => 'noindex']);
?>

<div class="content">

    <h1><?php echo $this->title ?></h1>

    <p>
        Inserat: <?php echo stripslashes($advertisement->title) ?><br>
        Name: <?php echo $advertisement->name ?>
    </p>

    <?= Html::beginForm('#form', 'post', ['id' => 'form', 'class' => 'form', 'novalidate' => true]) ?>

    <div class="row">
    <div class="col-sm-10 form__row">
        <?php $errorClass = $model->hasErrors('name') ? 'is-invalid' : ''; ?>
        <?= Html::label($model->getAttributeLabel('name'), 'name', ['class' => 'form__label is-required']); ?>
        <?= Html::textInput('AdvertisementContactForm[name]', $model->name, ['class' => 'form__textInput ' . $errorClass, 'autofocus' => true]); ?>
        <?= Html::error($model, 'name', ['class' => 'invalid-feedback']); ?>
    </div>

    <div class="col-sm-10 form__row">
        <?php $errorClass = $model->hasErrors('email') ? 'is-invalid' : ''; ?>
        <?= Html::label($model->getAttributeLabel('email'), 'email', ['class' => 'form__label is-required']); ?>
        <?= Html::textInput('AdvertisementContactForm[email]', $model->email, ['type' => 'email', 'class' => 'form__textInput ' . $errorClass]); ?>
        <?= Html::error($model, 'email', ['class' => 'invalid-feedback']); ?>
    </div>

    <div class="col-sm-10 form__row">
        <?php $errorClass = $model->hasErrors('phone') ? 'is-invalid' : ''; ?>
        <?= Html::label($model->getAttributeLabel('phone'), 'phone', ['class' => 'form__label']); ?>
        <?= Html::textInput('AdvertisementContactForm[phone]', $model->phone, ['type' => 'tel', 'class' => 'form__textInput ' . $errorClass, 'autofocus' => true]); ?>
        <?= Html::error($model, 'phone', ['class' => 'invalid-feedback']); ?>
    </div>

    <div class="col-sm-10 form__row">
        <?php $errorClass = $model->hasErrors('message') ? 'is-invalid' : ''; ?>
        <?= Html::label($model->getAttributeLabel('message'), 'message', ['class' => 'form__label is-required']); ?>
        <?= Html::textarea('AdvertisementContactForm[message]', $model->message, ['rows' => 6, 'class' => 'form__textarea ' . $errorClass]); ?>
        <?= Html::error($model, 'message', ['class' => 'invalid-feedback']); ?>
    </div>

    <div class="col-sm-10 form__row form__row--nspm">
        <?php $errorClass = $model->hasErrors('nspm') ? 'is-invalid' : ''; ?>
        <?= Html::label($model->getAttributeLabel('nspm'), 'nspm', ['class' => 'form__label is-required']); ?>
        <?= Html::textInput('AdvertisementContactForm[nspm]', $model->nspm, ['class' => 'form__textInput ' . $errorClass, 'autofocus' => true]); ?>
        <?= Html::error($model, 'nspm', ['class' => 'invalid-feedback']); ?>
    </div>

    <div class="col-sm-10 form__row">
        <?php $errorClass = $model->hasErrors('altcha') ? 'is-invalid' : ''; ?>
        <?= Html::label($model->getAttributeLabel('altcha'), null, ['class' => 'form__label is-required']); ?>
        <?= SpamProtection::widget(['modelName' => 'AdvertisementContactForm', 'challengeAction' => ['/advertisement/altcha-challenge']]) ?>
        <?= Html::error($model, 'altcha', ['class' => 'invalid-feedback']); ?>
    </div>

    <div class="col-sm-10 form__row form__row--buttons d-flex flex-wrap" style="gap:0.5rem">
        <?= Html::submitButton(Icon::show('send') . ' Absenden', ['class' => 'button button--primary', 'encode' => false]) ?>
        <?= Html::a(Icon::show('arrow-left') . ' Zurück zum Inserat', $advertisement->url, ['class' => 'button button--secondary', 'encode' => false]) ?>
    </div>

    </div>

    <?= Html::endForm() ?>

</div>
