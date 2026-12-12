<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var backend\models\VehicleForm $model */

$this->title = 'Create vehicle';
$this->params['breadcrumbs'][] = ['label' => 'Vehicles', 'url' => ['index']];
$this->params['breadcrumbs'][] = 'Create';

echo $this->render('_form', ['model' => $model]);
