<?php

declare(strict_types=1);

/**
 * Common application configuration shared by every tier (frontend / backend / api / console).
 *
 * Display timezone is Asia/Phnom_Penh; the database stores UTC (enforced by
 * `SET time_zone='+00:00'` on connection open in main-local.php).
 */
return [
    'vendorPath' => dirname(dirname(__DIR__)) . '/vendor',
    'aliases' => [
        '@bower' => '@vendor/bower-asset',
        '@npm'   => '@vendor/npm-asset',
        // Common app root (shared by all tiers): used by KampuUiAsset to serve
        // one physical copy of shared CSS/JS from common/web.
        '@common' => dirname(__DIR__, 1),
        // Uploads (delivery proofs, signatures, documents) live outside every
        // web root; tiers reference files by their relative path.
        '@storage' => dirname(dirname(__DIR__)) . '/storage',
    ],
    // Primary language; Khmer (km-KH) is switched per user at runtime (i18n below).
    'language' => 'en-US',
    // All user-facing output renders in Phnom Penh time.
    'timeZone' => 'Asia/Phnom_Penh',
    'components' => [
        'cache' => [
            'class' => \yii\caching\FileCache::class,
        ],
        'formatter' => [
            'class' => \yii\i18n\Formatter::class,
            'timeZone' => 'Asia/Phnom_Penh',
            'currencyCode' => 'USD',
        ],
        // Translations: message files live in @common/messages/{en-US,km-KH}/<category>.php
        'i18n' => [
            'class' => \yii\i18n\I18N::class,
            'translations' => [
                '*' => [
                    'class' => \yii\i18n\PhpMessageSource::class,
                    'basePath' => '@common/messages',
                    'sourceLanguage' => 'en-US',
                ],
            ],
        ],
        // RBAC persisted in the auth_* tables (yii2-rbac migrations).
        'authManager' => [
            'class' => \yii\rbac\DbManager::class,
            'cache' => 'cache',
        ],
        // Background jobs stored in the `queue` table (yii2-queue db driver).
        'queue' => [
            'class' => \yii\queue\db\Queue::class,
            'dsn' => '@db',
            'ttr' => 60 * 60 * 24,
            'limit' => 10,
        ],
        'db' => [
            'class' => \yii\db\Connection::class,
        ],
        'log' => [
            'traceLevel' => \YII_DEBUG ? 3 : 0,
            'targets' => [
                [
                    'class' => \yii\log\FileTarget::class,
                    'levels' => ['error', 'warning'],
                ],
            ],
        ],
    ],
    'container' => [
        'singletons' => [
            \yii\mail\MailerInterface::class => [
                'class' => \yii\symfonymailer\Mailer::class,
                'useFileTransport' => true,
                'viewPath' => '@common/mail',
            ],
        ],
    ],
];
