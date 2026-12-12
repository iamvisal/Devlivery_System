<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var backend\models\OrderForm $model */
/** @var array $customers */

$this->title = 'Create order';
$this->params['breadcrumbs'][] = ['label' => 'Orders', 'url' => ['index']];
$this->params['breadcrumbs'][] = 'Create';

echo $this->render('_form', ['model' => $model, 'customers' => $customers]);