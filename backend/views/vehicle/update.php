<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var backend\models\VehicleForm $model */
/** @var common\models\Vehicle $vehicle */

$this->title = 'Edit vehicle: ' . $vehicle->plate_number;
$this->params['breadcrumbs'][] = ['label' => 'Vehicles', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $vehicle->plate_number, 'url' => ['view', 'id' => $vehicle->id]];
$this->params['breadcrumbs'][] = 'Edit';

echo $this->render('_form', ['model' => $model]);
