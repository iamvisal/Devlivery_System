<?php

declare(strict_types=1);

$params = require __DIR__ . '/params.php';
$commonParams = require dirname(__DIR__, 2) . '/common/config/params.php';
$commonParamsLocal = require dirname(__DIR__, 2) . '/common/config/params-local.php';

$config = [
    'id' => 'advanced-backend',
    'basePath' => dirname(__DIR__),
    'bootstrap' => ['log', 'languageSelector'],
    'controllerNamespace' => 'backend\controllers',
    'components' => [
        'request' => [
            'baseUrl' => '/admin',
            'cookieValidationKey' => 'b7-b4ckend-c0kie-v41d-3j6h-5g8f2a1c',
            'csrfParam' => '_csrf-backend',
            'enableCsrfValidation' => true,
        ],
        'languageSelector' => [
            'class' => \common\components\LanguageSelector::class,
        ],
        'urlManager' => [
            'enablePrettyUrl' => true,
            'showScriptName' => false,
            'rules' => [],
        ],
        // Own session/CSRF cookie so admin and driver logins never collide on :8080.
        'session' => [
            'class' => \yii\web\Session::class,
            'name' => 'advanced-backend',
        ],
        'viewPath' => '@backend/views',
        'errorHandler' => [
            'errorAction' => 'site/error',
        ],
        'user' => [
            'class' => \yii\web\User::class,
            'identityClass' => \common\models\User::class,
            'enableAutoLogin' => true,
            'loginUrl' => 'site/login',
        ],
    ],
    'params' => array_merge($commonParams, $commonParamsLocal, $params),
];

return \yii\helpers\ArrayHelper::merge(
    require dirname(__DIR__, 2) . '/common/config/main.php',
    require dirname(__DIR__, 2) . '/common/config/main-local.php',
    $config
);
