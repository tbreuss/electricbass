<?php

Dotenv\Dotenv::createMutable(dirname(__DIR__), '.env.dist')->load();

require_once dirname(__DIR__) . '/vendor/yiisoft/yii2/Yii.php';
