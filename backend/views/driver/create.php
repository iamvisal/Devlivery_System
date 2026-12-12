<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var backend\models\DriverForm $model */

$this->title = 'Create driver';
$this->params['breadcrumbs'][] = ['label' => 'Drivers', 'url' => ['index']];
$this->params['breadcrumbs'][] = 'Create';

echo $this->render('_form', ['model' => $model]);
