<?php

namespace app\features\tuner;

use yii\web\AssetBundle;

final class Asset extends AssetBundle
{
    /** @var string */
    public $sourcePath = '@app/features/tuner/assets';

    /** @var string */
    public $baseUrl = '@web';

    /** @var string[] */
    public $css = [
        'styles.css'
    ];

    /** @var string[] */
    public $js = [
        'tuner.js',
        'app.js'
    ];

    /** @var string[] */
    public $depends = [];
}
