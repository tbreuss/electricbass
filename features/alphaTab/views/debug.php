<?php
/**
 * @var \yii\web\View $this
 * @var app\features\alphaTab\models\AlphaTab[] $models
 * @var bool $showPreview
 */
?>
<?php $this->title = 'AlphaTab-Beispiele' ?>
<h1><?= $this->title ?></h1>

<?php foreach ($models as $model): ?>
    <h2 id="<?= $model->uid ?>"><?= $model->title ?> <span><?= $model->subtitle ?></span></h2>
    <?= app\features\alphaTab\Widget::widget(['uid' => $model->uid, 'showPreview' => $showPreview]) ?>
<?php endforeach ?>

<?php $this->beginBlock('sidebar') ?>
    <ul class="table-of-contents">
    <?php foreach ($models as $model): ?>
        <li><a href="#<?= $model->uid ?>"><?= $model->title ?></a></li>
    <?php endforeach ?>
    </ul>
<?php $this->endBlock() ?>

<script>
    document.addEventListener("DOMContentLoaded", () => {
        const links = document.querySelectorAll("a.atw");
        links.forEach(link => {
            link.setAttribute("target", "_blank");
        });
    });
</script>
