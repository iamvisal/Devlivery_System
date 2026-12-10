<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var common\models\CustomerAddress $model */
/** @var common\models\Customer $customer */

use backend\assets\AppAsset;
use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;

AppAsset::register($this);
$this->title = 'Add Address';
$this->params['breadcrumbs'][] = ['label' => 'Customers', 'url' => ['customer/index']];
$this->params['breadcrumbs'][] = ['label' => $customer->customer_code, 'url' => ['customer/view', 'id' => $customer->id]];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="card shadow-sm">
    <div class="card-header bg-secondary text-white">
        <h5 class="mb-0"><?= Html::encode($this->title) ?></h5>
    </div>
    <div class="card-body">
        <?php $form = ActiveForm::begin(['id' => 'address-form']); ?>

        <?= $form->field($model, 'customer_id')->hiddenInput()->label(false) ?>
        <div class="row">
            <div class="col-md-6"><?= $form->field($model, 'label')->textInput(['maxlength' => 50, 'placeholder' => 'e.g. Home, Office']) ?></div>
            <div class="col-md-6">
                <?= $form->field($model, 'is_primary')->dropDownList([0 => 'No', 1 => 'Yes'], ['prompt' => 'Primary address?']) ?>
            </div>
        </div>
        <?= $form->field($model, 'address_text')->textInput(['maxlength' => 255]) ?>
        <div class="row">
            <div class="col-md-4"><?= $form->field($model, 'province')->textInput(['maxlength' => 100]) ?></div>
            <div class="col-md-4"><?= $form->field($model, 'district')->textInput(['maxlength' => 100]) ?></div>
            <div class="col-md-4"><?= $form->field($model, 'commune')->textInput(['maxlength' => 100]) ?></div>
        </div>
        <div class="row">
            <div class="col-md-6"><?= $form->field($model, 'latitude')->textInput(['placeholder' => 'e.g. 11.5625', 'step' => 'any']) ?></div>
            <div class="col-md-6"><?= $form->field($model, 'longitude')->textInput(['placeholder' => 'e.g. 104.9260', 'step' => 'any']) ?></div>
        </div>

        <div class="form-group mt-4">
            <?= Html::submitButton('Save Address', ['class' => 'btn btn-secondary', 'name' => 'address-button']) ?>
            <?= Html::a('Cancel', ['customer/view', 'id' => $customer->id], ['class' => 'btn btn-outline-secondary ms-2']) ?>
        </div>

        <?php ActiveForm::end(); ?>
    </div>
</div>
