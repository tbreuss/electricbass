<?php

$params = require __DIR__ . '/params.php';
$db = require __DIR__ . '/db.php';

/**
 * Application configuration shared by all test types
 */
return [
    'id' => 'basic-tests',
    'basePath' => dirname(__DIR__),
    'aliases' => [
        '@bower' => '@vendor/bower-asset',
        '@npm'   => '@vendor/npm-asset',
    ],
    'language' => 'de',
    'layoutPath' => '@app/layouts/web',
    'controllerMap' => [
        'advertisement' => app\features\advertisement\Controller::class,
        'affiliate' => app\features\affiliate\Controller::class,
        'album' => app\features\album\Controller::class,
        'alpha-tab' => app\features\alphaTab\Controller::class,
        'api' => app\features\api\Controller::class,
        'blog' => app\features\blog\Controller::class,
        'catalog' => app\features\catalog\Controller::class,
        'comment' => app\features\comment\Controller::class,
        'contact' => app\features\contact\Controller::class,
        'error' => app\features\error\Controller::class,
        'feed' => app\features\feed\Controller::class,
        'fingering' => app\features\fingering\Controller::class,
        'fretboard' => app\features\fretboard\Controller::class,
        'glossary' => app\features\glossary\Controller::class,
        'homepage' => app\features\homepage\Controller::class,
        'joke' => app\features\joke\Controller::class,
        'lesson' => app\features\lesson\Controller::class,
        'metronome' => app\features\metronome\Controller::class,
        'music-paper' => app\features\musicPaper\Controller::class,
        'tuner' => app\features\tuner\Controller::class,
        'quote' => app\features\quote\Controller::class,
        'quiz' => app\features\quiz\Controller::class,
        'search' => app\features\search\Controller::class,
        'sitemap' => app\features\sitemap\Controller::class,
        'video' => app\features\video\Controller::class,
        'youtube' => app\features\youtube\Controller::class,
    ],
    'components' => [
        'cache' => [
            'class' => 'yii\caching\FileCache',
        ],
        'db' => $db,
        'mailer' => [
            'useFileTransport' => true,
            'messageClass' => 'yii\swiftmailer\Message',
        ],
        'assetManager' => [
            'basePath' => __DIR__ . '/../web/assets',
        ],
        'shortcode' => [
            'class' => 'app\components\Shortcode',
            'tags' => [
                'alphatab' => ['app\features\widgets\Parser', 'alphatab'],
                'fingering' => ['app\features\widgets\Parser', 'fingering'],
                'amazon' => ['app\features\widgets\Parser', 'amazon'],
                'articles' => ['app\features\widgets\Parser', 'articles'],
                'downloads' => ['app\features\widgets\Parser', 'downloads'],
                'htmlphp' => ['app\features\widgets\Parser', 'htmlphp'],
                'img' => ['app\features\widgets\Parser', 'image'],
                'imgtext' => ['app\features\widgets\Parser', 'imgtext'],
                'links' => ['app\features\links\Shortcode', 'render'],
                'jsongallery' => ['app\features\widgets\Parser', 'jsongallery'],
                'jsonlinks' => ['app\features\widgets\Parser', 'jsonlinks'],
                'lessonnav' => ['app\features\widgets\Parser', 'lessonnav'],
                'rssfeed' => ['app\features\widgets\Parser', 'rssfeed'],
                'score' => ['app\features\widgets\Parser', 'score'],
                'soundcloud' => ['app\features\widgets\Parser', 'soundcloud'],
                'spotify' => ['app\features\widgets\Parser', 'spotify'],
                'vimeo' => ['app\features\widgets\Parser', 'vimeo'],
                'websites' => ['app\features\widgets\Parser', 'websites'],
                'youtube' => ['app\features\widgets\Parser', 'youtube'],
                'play-along' => ['app\features\widgets\Parser', 'playAlong'],
                'quiz-list' => ['app\features\quiz\Shortcode', 'list'],
            ],
        ],
        'urlManager' => [
            'hostInfo' => $_ENV['HOST_INFO'],
            'enablePrettyUrl' => true,
            'showScriptName' => false,
            'rules' => require(__DIR__ . '/rules.php'),
        ],
        'user' => [
            'identityClass' => 'app\components\User',
        ],
        'request' => [
            'cookieValidationKey' => 'test',
            'enableCsrfValidation' => false,
            // but if you absolutely need it set cookie domain to localhost
            /*
            'csrfCookie' => [
                'domain' => 'localhost',
            ],
            */
        ],
    ],
    'params' => $params,
];
