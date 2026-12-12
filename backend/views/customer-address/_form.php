<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var common\models\CustomerAddress $model */
/** @var common\models\Customer $customer */

use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;

$isNew = $model->isNewRecord;
?>

<?php $form = ActiveForm::begin(['options' => ['class' => 'dms-order-form']]); ?>

<div class="card dms-panel">
    <div class="dms-panel-head">
        <h2 class="dms-panel-title">Address details</h2>
    </div>
    <div class="card-body">
        <?= Html::activeHiddenInput($model, 'customer_id') ?>
        <div class="row g-3">
            <div class="col-md-4"><?= $form->field($model, 'label')->textInput(['maxlength' => true]) ?></div>
            <div class="col-md-8"><?= $form->field($model, 'is_default')->checkbox() ?></div>
            <div class="col-12"><?= $form->field($model, 'address')->textarea(['rows' => 3]) ?></div>
            <div class="col-md-6"><?= $form->field($model, 'latitude')->textInput()->hint('Optional. Decimal degrees.') ?></div>
            <div class="col-md-6"><?= $form->field($model, 'longitude')->textInput()->hint('Optional. Decimal degrees.') ?></div>
        </div>
    </div>
    <div class="card-footer d-flex flex-wrap gap-2">
        <?= Html::submitButton(
            '<i class="bi bi-check2" aria-hidden="true"></i> ' . ($isNew ? 'Add address' : 'Save address'),
            ['class' => 'btn btn-primary', 'encode' => false]
        ) ?>
        <?= Html::a('Cancel', ['/customer/view', 'id' => $customer->id], ['class' => 'btn btn-light']) ?>
    </div>
</div>

<?php ActiveForm::end(); ?>
