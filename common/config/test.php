<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$common = yii\helpers\ArrayHelper::merge(
    require __DIR__ . '/main.php',
    require __DIR__ . '/main-local.php',
);

$common['id'] = 'app-tests';
$common['basePath'] = dirname(__DIR__, 2);
$common['components']['db']['dsn'] = getenv('DB_TEST_DSN') ?: 'mysql:host=localhost;dbname=delivery_management_test;charset=utf8mb4';
$common['components']['db']['enableSchemaCache'] = false;
$common['components']['request'] = [
    'class' => \yii\web\Request::class,
    'cookieValidationKey' => 'test-cookie-key',
    'enableCsrfValidation' => false,
];

return $common;
