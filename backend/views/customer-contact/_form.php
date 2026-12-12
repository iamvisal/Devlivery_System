<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var common\models\CustomerContact $model */
/** @var common\models\Customer $customer */

use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;

$isNew = $model->isNewRecord;
?>

<?php $form = ActiveForm::begin(['options' => ['class' => 'dms-order-form']]); ?>

<div class="card dms-panel">
    <div class="dms-panel-head">
        <h2 class="dms-panel-title">Contact details</h2>
    </div>
    <div class="card-body">
        <?= Html::activeHiddenInput($model, 'customer_id') ?>
        <div class="row g-3">
            <div class="col-md-4"><?= $form->field($model, 'contact_name')->textInput(['maxlength' => true]) ?></div>
            <div class="col-md-4"><?= $form->field($model, 'phone')->textInput() ?></div>
            <div class="col-md-4"><?= $form->field($model, 'relationship')->textInput() ?></div>
        </div>
    </div>
    <div class="card-footer d-flex flex-wrap gap-2">
        <?= Html::submitButton(
            '<i class="bi bi-check2" aria-hidden="true"></i> ' . ($isNew ? 'Add contact' : 'Save contact'),
            ['class' => 'btn btn-primary', 'encode' => false]
        ) ?>
        <?= Html::a('Cancel', ['/customer/view', 'id' => $customer->id], ['class' => 'btn btn-light']) ?>
    </div>
</div>

<?php ActiveForm::end(); ?>
