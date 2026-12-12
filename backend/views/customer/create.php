<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var backend\models\CustomerForm $model */

$this->title = 'Create customer';
echo $this->render('_form', ['model' => $model]);
