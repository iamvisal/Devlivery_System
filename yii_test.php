#!/usr/bin/env php
<?php
defined('YII_DEBUG') or define('YII_DEBUG', true);
defined('YII_ENV') or define('YII_ENV', 'dev');

require __DIR__ . '/vendor/autoload.php';
require __DIR__ . '/vendor/yiisoft/yii2/Yii.php';
require __DIR__ . '/common/config/bootstrap.php';

$config = yii\helpers\ArrayHelper::merge(
    require __DIR__ . '/console/config/main.php',
    require __DIR__ . '/console/config/main-local.php',
    require __DIR__ . '/console/config/params.php'
);

// Override DB to test database
$config['components']['db'] = [
    'class' => \yii\db\Connection::class,
    'dsn' => 'mysql:host=localhost;dbname=yii2basic_test',
    'username' => 'root',
    'password' => '',
    'charset' => 'utf8',
];

$application = new yii\console\Application($config);
$exitCode = $application->runAction('migrate/up', ['interactive' => 0]);
exit($exitCode);
