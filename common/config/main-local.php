<?php

declare(strict_types=1);

return [
    'components' => [
        // MySQL 8 / InnoDB, utf8mb4. The DB stores UTC timestamps:
        // every fresh connection is pinned to +00:00.
        'db' => [
            'class' => \yii\db\Connection::class,
            'dsn' => 'mysql:host=127.0.0.1;dbname=delivery_system;charset=utf8mb4',
            'username' => 'root',
            'password' => '',
            'charset' => 'utf8mb4',
            'tablePrefix' => '',
            // Schema caching: avoids SHOW FULL COLUMNS on every AR query.
            'enableSchemaCache' => true,
            'schemaCacheDuration' => 3600,
            'schemaCache' => 'cache',
            'on afterOpen' => function ($event) {
                $event->sender->createCommand("SET time_zone = '+00:00'")->execute();
            },
        ],
    ],
];
