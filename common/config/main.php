<?php

declare(strict_types=1);

$params = require __DIR__ . '/params.php';

return [
    'timeZone' => 'UTC',
    'vendorPath' => dirname(__DIR__, 2) . '/vendor',
    'aliases' => [
        '@bower' => '@vendor/bower-asset',
        '@npm' => '@vendor/npm-asset',
    ],
    'components' => [
        'db' => [
            'class' => \common\components\DbConnection::class,
            'dsn' => getenv('DB_DSN') ?: 'mysql:host=localhost;dbname=delivery_management;charset=utf8mb4',
            'username' => getenv('DB_USERNAME') ?: 'root',
            'password' => getenv('DB_PASSWORD') ?: '',
            'charset' => 'utf8mb4',
            'enableSchemaCache' => !YII_DEBUG,
            'schemaCacheDuration' => 3600,
            'schemaCache' => 'cache',
            'initSQLs' => [
                "SET time_zone = '+00:00'",
                "SET sql_mode = 'STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'",
            ],
        ],
        'cache' => [
            'class' => \yii\caching\FileCache::class,
        ],
        'authManager' => [
            'class' => \yii\rbac\DbManager::class,
            'cache' => 'cache',
        ],
        'user' => [
            'class' => \yii\web\User::class,
            'identityClass' => \common\models\User::class,
            'enableAutoLogin' => true,
        ],
        'formatter' => [
            'class' => \yii\i18n\Formatter::class,
            'timeZone' => $params['displayTimeZone'],
            'defaultTimeZone' => 'UTC',
            'dateFormat' => 'php:d M Y',
            'datetimeFormat' => 'php:d M Y H:i',
            'decimalSeparator' => '.',
            'thousandSeparator' => ',',
        ],
        'mailer' => [
            'class' => \yii\symfonymailer\Mailer::class,
            'useFileTransport' => true,
            'viewPath' => '@common/mail',
        ],
        'log' => [
            'traceLevel' => YII_DEBUG ? 3 : 0,
            'targets' => [
                [
                    'class' => \yii\log\FileTarget::class,
                    'levels' => ['error', 'warning'],
                ],
            ],
        ],
    ],
    'params' => $params,
];
