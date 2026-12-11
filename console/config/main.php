<?php

declare(strict_types=1);

$params = require __DIR__ . '/params.php';
$commonParams = require dirname(__DIR__, 2) . '/common/config/params.php';
$commonParamsLocal = require dirname(__DIR__, 2) . '/common/config/params-local.php';

$config = [
    'id' => 'advanced-console',
    'basePath' => dirname(__DIR__),
    'bootstrap' => ['log'],
    'controllerNamespace' => 'console\controllers',
    'controllerMap' => [
        'fixture' => [
            'class' => \yii\faker\FixtureController::class,
        ],
    ],
    'components' => [
        'cache' => [
            'class' => \yii\caching\FileCache::class,
            'cachePath' => '@console/runtime/cache',
        ],
        'authManager' => [
            'class' => \yii\rbac\DbManager::class,
            'cache' => 'cache',
        ],
        'log' => [
            'targets' => [
                [
                    'class' => \yii\log\FileTarget::class,
                    'logFile' => '@console/runtime/logs/app.log',
                    'levels' => ['error', 'warning'],
                ],
            ],
        ],
    ],
    'params' => array_merge($commonParams, $commonParamsLocal, $params),
];

return \yii\helpers\ArrayHelper::merge(
    require dirname(__DIR__, 2) . '/common/config/main.php',
    require dirname(__DIR__, 2) . '/common/config/main-local.php',
    $config
);
