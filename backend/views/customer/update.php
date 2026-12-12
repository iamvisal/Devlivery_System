<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var backend\models\CustomerForm $model */
/** @var common\models\Customer $customer */

$this->title = 'Edit customer: ' . $customer->customer_name;
echo $this->render('_form', ['model' => $model]);
