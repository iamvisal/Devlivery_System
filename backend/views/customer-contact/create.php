<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var common\models\CustomerContact $model */
/** @var common\models\Customer $customer */

$this->title = 'Add contact';
$this->params['breadcrumbs'][] = ['label' => 'Customers', 'url' => ['/customer/index']];
$this->params['breadcrumbs'][] = ['label' => $customer->customer_name, 'url' => ['/customer/view', 'id' => $customer->id]];
$this->params['breadcrumbs'][] = 'Add contact';
echo $this->render('_form', ['model' => $model, 'customer' => $customer]);
