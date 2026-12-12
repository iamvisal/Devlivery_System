<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var backend\models\OrderForm $model */
/** @var common\models\Order $order */
/** @var array $customers */

$this->title = 'Edit order: ' . $order->order_number;
$this->params['breadcrumbs'][] = ['label' => 'Orders', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $order->order_number, 'url' => ['view', 'id' => $order->id]];
$this->params['breadcrumbs'][] = 'Edit';

echo $this->render('_form', ['model' => $model, 'customers' => $customers, 'order' => $order]);