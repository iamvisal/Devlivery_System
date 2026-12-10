<?php

declare(strict_types=1);

$params = require __DIR__ . '/params.php';
$commonParams = require dirname(__DIR__, 2) . '/common/config/params.php';
$commonParamsLocal = require dirname(__DIR__, 2) . '/common/config/params-local.php';

$config = [
    'id' => 'delivery-api',
    'basePath' => dirname(__DIR__),
    'bootstrap' => ['log'],
    'controllerNamespace' => 'api\controllers',
    'components' => [
        'request' => [
            'baseUrl' => '/api',
            'cookieValidationKey' => 'a4-api-c0kie-v41d-7d2e-9b3f4c5d6e7f',
            'enableCsrfValidation' => false, // stateless Bearer-token API
            'parsers' => [
                'application/json' => \yii\rest\JsonParser::class,
                'application/x-www-form-urlencoded' => \yii\web\UrlEncodedParser::class,
            ],
        ],
        'response' => [
            'class' => \yii\web\Response::class,
            'format' => \yii\web\Response::FORMAT_JSON,
            'formatters' => [
                \yii\web\Response::FORMAT_JSON => [
                    'class' => \yii\web\JsonResponseFormatter::class,
                ],
            ],
        ],
        'urlManager' => [
            'enablePrettyUrl' => true,
            'showScriptName' => false,
            'rules' => [],
        ],
        'user' => [
            'class' => \yii\web\User::class,
            'identityClass' => \common\models\User::class,
            'enableSession' => false,
        ],
    ],
    'params' => array_merge($commonParams, $commonParamsLocal, $params),
];

return \yii\helpers\ArrayHelper::merge(
    require dirname(__DIR__, 2) . '/common/config/main.php',
    require dirname(__DIR__, 2) . '/common/config/main-local.php',
    $config
);
