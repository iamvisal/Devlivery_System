<?php

declare(strict_types=1);

$params = require __DIR__ . '/params.php';
$commonParams = require dirname(__DIR__, 2) . '/common/config/params.php';
$commonParamsLocal = require dirname(__DIR__, 2) . '/common/config/params-local.php';

$config = [
    'id' => 'advanced-frontend',
    'basePath' => dirname(__DIR__),
    'bootstrap' => ['log', 'languageSelector'],
    'controllerNamespace' => 'frontend\controllers',
    'components' => [
        'request' => [
            'baseUrl' => '',
            'cookieValidationKey' => 'f8-frontend-c0kie-v41d-8k3y-b2c6d9e0a1b2',
            'csrfParam' => '_csrf-frontend',
            'enableCsrfValidation' => true,
        ],
        'languageSelector' => [
            'class' => \common\components\LanguageSelector::class,
        ],
        'urlManager' => [
            'enablePrettyUrl' => true,
            'showScriptName' => false,
            'rules' => [
                // Customer auth endpoints (CustomerAuthController).
                'customer/login' => 'customer-auth/login',
                'customer/register' => 'customer-auth/register',
                'customer/verify-otp' => 'customer-auth/verify-otp',
                'customer/logout' => 'customer-auth/logout',
                'customer/unlock' => 'customer-auth/unlock',
                // Guest tracking verification (no auth: tracking + sender + recipient phone).
                'track/guest-verify' => 'track/guest-verify',
                // Customer dashboard/orders (CustomerController).
                'customer/order/<id:\\d+>' => 'customer/view',
                'checkout/pay' => 'checkout/pay',
        'checkout/pay-order' => 'checkout/pay',
        'checkout/pay-delivery' => 'checkout/pay',
                'customer' => 'customer/dashboard',
                'customer/orders' => 'customer/orders',
                'customer/view/<id:\d+>' => 'customer/view',
                // Driver endpoints with path-parameter actions (default \w+ rule does not match <id> suffixes).
                'driver/job/<id:\d+>' => 'driver/job',
                'driver/accept/<id:\d+>' => 'driver/accept',
                'driver/status/<id:\d+>' => 'driver/status',
                'driver/attempt/<id:\d+>' => 'driver/attempt',
                'driver/proof/<id:\d+>' => 'driver/proof',
                'driver/return/<id:\d+>' => 'driver/return',
                'driver/proof-submit/<id:\d+>' => 'driver/proof-submit',
                'driver/proof-file/<id:\d+>' => 'driver/proof-file',
                // Driver endpoints without path params.
                'driver/dashboard' => 'driver/dashboard',
                'driver/gps' => 'driver/gps',
            ],
        ],
        // Own session/CSRF cookie so admin and driver logins never collide on :8080.
        'session' => [
            'class' => \yii\web\Session::class,
            'name' => 'advanced-frontend',
        ],
        'viewPath' => '@frontend/views',
        'errorHandler' => [
            'errorAction' => 'site/error',
        ],
        'user' => [
            'class' => \yii\web\User::class,
            'identityClass' => \common\models\User::class,
            'enableAutoLogin' => true,
            'loginUrl' => '/site/login',
        ],
    ],
    'params' => array_merge($commonParams, $commonParamsLocal, $params),
];

return \yii\helpers\ArrayHelper::merge(
    require dirname(__DIR__, 2) . '/common/config/main.php',
    require dirname(__DIR__, 2) . '/common/config/main-local.php',
    $config
);


