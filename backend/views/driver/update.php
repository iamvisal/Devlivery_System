<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var backend\models\DriverForm $model */
/** @var common\models\Driver $driver */

$this->title = 'Edit driver: ' . $driver->getDisplayName();
$this->params['breadcrumbs'][] = ['label' => 'Drivers', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $driver->getDisplayName(), 'url' => ['view', 'id' => $driver->id]];
$this->params['breadcrumbs'][] = 'Edit';

echo $this->render('_form', ['model' => $model]);
