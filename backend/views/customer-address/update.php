<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var common\models\CustomerAddress $model */
/** @var common\models\Customer $customer */

$this->title = 'Edit address';
$this->params['breadcrumbs'][] = ['label' => 'Customers', 'url' => ['/customer/index']];
$this->params['breadcrumbs'][] = ['label' => $customer->customer_name, 'url' => ['/customer/view', 'id' => $customer->id]];
$this->params['breadcrumbs'][] = 'Edit address';
echo $this->render('_form', ['model' => $model, 'customer' => $customer]);
