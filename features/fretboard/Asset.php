<?php

namespace app\features\fretboard;

use yii\web\AssetBundle;

final class Asset extends AssetBundle
{
    /** @var string */
    public $sourcePath = '@app/features/fretboard/assets';

    /** @var string */
    public $baseUrl = '@web';

    /** @var string[] */
    public $css = [
        'styles.css'
    ];

    /** @var string[] */
    public $js = [
        'app.js'
    ];

    /** @var string[] */
    public $depends = [];
}
