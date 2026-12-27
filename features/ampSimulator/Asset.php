<?php

namespace app\features\ampSimulator;

use yii\web\AssetBundle;

final class Asset extends AssetBundle
{
    /** @var string */
    public $sourcePath = '@app/features/ampSimulator/assets';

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
