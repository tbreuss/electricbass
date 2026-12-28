<?php
/**
 * @var yii\web\View $this
 * @var app\features\alphaTab\components\AlphaTabApi $alphaTab
 */
?>
<?php $editorUrl = $alphaTab->uid() ? app\helpers\Url::to(['/alpha-tab/view', 'uid' => $alphaTab->uid()]) : null; ?>
<?php if ($previewImage = $alphaTab->previewImage()): ?>
    <div class="atw atw--clickable atw--image" data-atw="image">
        <a class="atw-link" href="<?= htmlspecialchars($editorUrl ?? '', ENT_QUOTES) ?>">
            <img class="atw-preview" src="<?= $previewImage ?>" alt="<?= $alphaTab->previewImageAltText() ?>" width="100%" loading="lazy">
        </a>
        <div class="atw-play" role="button" aria-label="Abspielen"><img class="atw-play-icon" src="/img/play-blue.svg" width="68" alt=""><svg class="atw-pause-icon" xmlns="http://www.w3.org/2000/svg" width="68" height="48" viewBox="0 0 90 63" aria-hidden="true"><path d="M 88.119 9.838 c -1.035 -3.872 -4.085 -6.922 -7.957 -7.957 C 73.144 0 45 0 45 0 s -28.144 0 -35.162 1.881 c -3.872 1.035 -6.922 4.085 -7.957 7.957 C 0 16.856 0 31.5 0 31.5 s 0 14.644 1.881 21.662 c 1.035 3.872 4.085 6.922 7.957 7.957 C 16.856 63 45 63 45 63 s 28.144 0 35.162 -1.881 c 3.872 -1.035 6.922 -4.085 7.957 -7.957 C 90 46.144 90 31.5 90 31.5 S 90 16.856 88.119 9.838 z" fill="rgb(59,89,152)"/><rect x="32" y="18" width="8" height="27" rx="1.5" fill="#fff"/><rect x="50" y="18" width="8" height="27" rx="1.5" fill="#fff"/></svg></div>
        <div class="atw-notation" id="at<?= $alphaTab->uniqueId() ?>" style="display:none"><?= $alphaTab->notation() ?></div>
    </div>
    <?php app\features\alphaTab\Asset::register($this) ?>
    <div class="atw-attr atw-attr--visible">
        <?php if ($editorUrl): ?>
            <a class="atw-open" href="<?= $editorUrl ?>">Im Player öffnen</a> ·
        <?php endif ?>
        <a href="<?= app\helpers\Url::to(['/lesson/index', 'path' => '/credits']) ?>#alphatab">erstellt mit alphaTab</a>
    </div>
<?php else: ?>
    <?php app\features\alphaTab\Asset::register($this) ?>
    <?php if ($alphaTab->uid() !== null): // no indentation due to markdown parsing ?>
        <div class="atw atw--clickable atw--live" data-atw="live" data-settings="<?= htmlspecialchars($alphaTab->options(['scale' => 0.9]), ENT_QUOTES) ?>">
            <a class="atw-link" href="<?= htmlspecialchars($editorUrl ?? '', ENT_QUOTES) ?>">
                <div class="atw-notation" id="at<?= $alphaTab->uniqueId() ?>" data-uid="<?= $alphaTab->uidRef() ?>"><?= $alphaTab->notation() ?></div>
            </a>
            <div class="atw-play" role="button" aria-label="Abspielen"><img class="atw-play-icon" src="/img/play-blue.svg" width="68" alt=""><svg class="atw-pause-icon" xmlns="http://www.w3.org/2000/svg" width="68" height="48" viewBox="0 0 90 63" aria-hidden="true"><path d="M 88.119 9.838 c -1.035 -3.872 -4.085 -6.922 -7.957 -7.957 C 73.144 0 45 0 45 0 s -28.144 0 -35.162 1.881 c -3.872 1.035 -6.922 4.085 -7.957 7.957 C 0 16.856 0 31.5 0 31.5 s 0 14.644 1.881 21.662 c 1.035 3.872 4.085 6.922 7.957 7.957 C 16.856 63 45 63 45 63 s 28.144 0 35.162 -1.881 c 3.872 -1.035 6.922 -4.085 7.957 -7.957 C 90 46.144 90 31.5 90 31.5 S 90 16.856 88.119 9.838 z" fill="rgb(59,89,152)"/><rect x="32" y="18" width="8" height="27" rx="1.5" fill="#fff"/><rect x="50" y="18" width="8" height="27" rx="1.5" fill="#fff"/></svg></div>
        </div>
        <div class="atw-attr" id="atAttr<?= $alphaTab->uniqueId() ?>">
            <a class="atw-open" href="<?= $editorUrl ?>">Im Player öffnen</a> ·
            <a href="<?= app\helpers\Url::to(['/lesson/index', 'path' => '/credits']) ?>#alphatab">erstellt mit alphaTab</a>
        </div>
    <?php else: // no indentation due to markdown parsing ?>
        <div class="atw" data-atw="plain" data-settings="<?= htmlspecialchars($alphaTab->options(['scale' => 0.9]), ENT_QUOTES) ?>">
            <div class="atw-notation" id="at<?= $alphaTab->uniqueId() ?>"><?= $alphaTab->notation() ?></div>
        </div>
        <div class="atw-attr" id="atAttr<?= $alphaTab->uniqueId() ?>"><a href="<?= app\helpers\Url::to(['/lesson/index', 'path' => '/credits']) ?>#alphatab">erstellt mit alphaTab</a></div>
    <?php endif ?>
    <?php if ($alphaTab->isDebug()): // no indentation due to markdown parsing ?>
        <details>
            <summary>Notation</summary>
            <pre><?= $alphaTab->notation() ?></pre>
        </details>
        <details>
            <summary>Options</summary>
            <pre><?= $alphaTab->options(['scale' => 0.9]) ?></pre>
        </details>
    <?php endif ?>
<?php endif ?>
