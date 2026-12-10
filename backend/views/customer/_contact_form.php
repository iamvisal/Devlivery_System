<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var common\models\CustomerContact $model */
/** @var common\models\Customer $customer */

use backend\assets\AppAsset;
use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;

AppAsset::register($this);
$this->title = 'Add Contact';
$this->params['breadcrumbs'][] = ['label' => 'Customers', 'url' => ['customer/index']];
$this->params['breadcrumbs'][] = ['label' => $customer->customer_code, 'url' => ['customer/view', 'id' => $customer->id]];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="card shadow-sm">
    <div class="card-header bg-info text-white">
        <h5 class="mb-0"><?= Html::encode($this->title) ?></h5>
    </div>
    <div class="card-body">
        <?php $form = ActiveForm::begin(['id' => 'contact-form']); ?>

        <?= $form->field($model, 'customer_id')->hiddenInput()->label(false) ?>
        <div class="row">
            <div class="col-md-6"><?= $form->field($model, 'name')->textInput(['maxlength' => 150]) ?></div>
            <div class="col-md-6"><?= $form->field($model, 'relationship')->textInput(['maxlength' => 50]) ?></div>
        </div>
        <?= $form->field($model, 'phone')->textInput(['maxlength' => 30]) ?>
        <div class="row">
            <div class="col-md-4">
                <?= $form->field($model, 'is_default')->dropDownList([0 => 'No', 1 => 'Yes'], ['prompt' => 'Default contact?']) ?>
            </div>
        </div>

        <div class="form-group mt-4">
            <?= Html::submitButton('Add Contact', ['class' => 'btn btn-info', 'name' => 'contact-button']) ?>
            <?= Html::a('Cancel', ['customer/view', 'id' => $customer->id], ['class' => 'btn btn-outline-secondary ms-2']) ?>
        </div>

        <?php ActiveForm::end(); ?>
    </div>
</div>
