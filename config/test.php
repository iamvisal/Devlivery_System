<?php

declare(strict_types=1);

$params = require __DIR__ . '/params.php';
$db = require __DIR__ . '/test_db.php';

/**
 * Application configuration for tests.
 *
 * Mirrors the frontend tier so Codeception's functional tests exercise the
 * real routing (e.g. /track -> frontend\controllers\TrackController) against
 * the test database `yii2basic_test`.
 */
return yii\helpers\ArrayHelper::merge(
    require dirname(__DIR__, 1) . '/frontend/config/main.php',
    require dirname(__DIR__, 1) . '/frontend/config/main-local.php',
    require dirname(__DIR__, 1) . '/common/config/main-local.php',
    [
        'id' => 'basic-tests',
        'basePath' => dirname(__DIR__, 1) . '/frontend',
        'bootstrap' => [
            \app\tests\Support\MailerBootstrap::class,
        ],
        'aliases' => [
            '@bower' => '@vendor/bower-asset',
            '@npm'   => '@vendor/npm-asset',
        ],
        'language' => 'en-US',
        'components' => [
            'db' => $db,
            'mailer' => [
                'class' => \yii\symfonymailer\Mailer::class,
                'messageClass' => \yii\symfonymailer\Message::class,
                'useFileTransport' => true,
                'viewPath' => '@app/mail',
            ],
            'assetManager' => [
                'basePath' => __DIR__ . '/../web/assets',
            ],
            'urlManager' => [
                'showScriptName' => true,
                'enablePrettyUrl' => true,
            ],
            'user' => [
                'identityClass' => \common\models\User::class,
                'enableAutoLogin' => false,
            ],
            'request' => [
                'cookieValidationKey' => 'test',
                'enableCsrfValidation' => false,
            ],
            'session' => [
                'name' => 'advanced-frontend-test',
            ],
        ],
        'params' => $params,
    ]
);
