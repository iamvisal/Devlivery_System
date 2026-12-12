<?php

declare(strict_types=1);

$params = require __DIR__ . '/../../common/config/params.php';

$config = [
    'id' => 'app-frontend',
    'basePath' => dirname(__DIR__),
    'controllerNamespace' => 'frontend\controllers',
    'bootstrap' => ['log'],
    'layout' => 'main',
    'components' => [
        'request' => [
            'csrfParam' => '_csrf-frontend',
            'cookieValidationKey' => getenv('FRONTEND_COOKIE_KEY') ?: 'frontend-delivery-cookie-key-change-me',
        ],
        'user' => [
            'identityClass' => \common\models\User::class,
            'enableAutoLogin' => true,
            'identityCookie' => [
                'name' => '_identity-frontend',
                'httpOnly' => true,
                'sameSite' => 'Lax',
            ],
            'loginUrl' => ['site/login'],
        ],
        'session' => [
            'name' => 'deliveryDriver',
            'cookieParams' => [
                'httpOnly' => true,
                'sameSite' => 'Lax',
            ],
        ],
        'urlManager' => [
            'enablePrettyUrl' => true,
            'showScriptName' => false,
            'rules' => [],
        ],
        'assetManager' => [
            'basePath' => __DIR__ . '/../web/assets',
            'baseUrl' => '@web/assets',
        ],
        'errorHandler' => [
            'errorAction' => 'site/error',
        ],
    ],
    'params' => $params,
];

if (YII_ENV_DEV) {
    $config['bootstrap'][] = 'debug';
    $config['modules']['debug'] = [
        'class' => \yii\debug\Module::class,
        'allowedIPs' => ['127.0.0.1', '::1'],
    ];
}

return $config;
