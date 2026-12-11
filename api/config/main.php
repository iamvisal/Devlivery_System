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
            // The vendored Yii2 is trimmed: only yii\web\JsonParser ships, and
            // yii\web\Request has no getFiles(). JSON bodies are parsed by the
            // parser; URL-encoded and multipart POSTs fall through to native
            // $_POST, and uploads are read via UploadedFile::getInstanceByName()
            // (which wraps $_FILES), so no multipart parser is required.
            'parsers' => [
                'application/json' => \yii\web\JsonParser::class,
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
            'rules' => [
                // REST resource routing for the v1 controllers. Plain Yii URL
                // parsing treats the last segment as the action, so sub-resource
                // paths (driver/jobs/1/accept, delivery/1) need explicit rules.
                [
                    'class' => \yii\rest\UrlRule::class,
                    'prefix' => 'v1',
                    'pluralize' => false,
                    'controller' => [
                        'auth' => 'v1/auth',
                        'dispatch' => 'v1/dispatch',
                        'delivery' => 'v1/delivery',
                        'driver' => 'v1/driver',
                        'payway' => 'v1/payway',
                        'tracking' => 'v1/tracking',
                    ],
                    'extraPatterns' => [
                        // auth
                        'POST login' => 'login',
                        'POST logout' => 'logout',
                        'GET me' => 'me',
                        // dispatch
                        'GET queue' => 'queue',
                        'POST assign' => 'assign',
                        'POST confirm' => 'confirm',
                        'POST ready' => 'ready',
                        'POST cancel' => 'cancel',
                        'GET drivers' => 'drivers',
                        // delivery
                        'GET' => 'index',
                        'GET {id}' => 'view',
                        'GET {id}/history' => 'history',
                        'POST {id}/return' => 'return',
                        // driver
                        'GET jobs' => 'jobs',
                        'POST jobs/{id}/accept' => 'accept',
                        'POST jobs/{id}/status' => 'status',
                        'POST jobs/{id}/attempt' => 'attempt',
                        'POST jobs/{id}/proof' => 'proof',
                        // tracking (GPS ingestion, driver bearer token only)
                        'POST location' => 'location',
                        'GET latest' => 'latest',
                        // payway (ABA PayWay checkout + verification)
                        'POST prepare-checkout' => 'prepare-checkout',
                        'POST initiate' => 'initiate',
                        'GET status' => 'status',
                        'POST status' => 'status',
                        'POST callback' => 'callback',
                        'GET callback' => 'callback',
                        'POST verify' => 'verify',
                        'POST refund' => 'refund',
                    ],
                ],
            ],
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
