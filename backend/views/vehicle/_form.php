<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var backend\models\VehicleForm $model */

use common\enums\VehicleStatus;
use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;

$isNew = $model->isNew;
?>

<?php $form = ActiveForm::begin(['id' => 'vehicle-form', 'options' => ['class' => 'dms-order-form']]); ?>

<div class="row g-3">
    <div class="col-xl-8">
        <section class="card dms-panel">
            <div class="dms-panel-head">
                <h2 class="dms-panel-title">Vehicle details</h2>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <?= $form->field($model, 'plate_number')
                            ->textInput(['maxlength' => true, 'class' => 'form-control dms-plate-input', 'autocomplete' => 'off']) ?>
                    </div>
                    <div class="col-md-6"><?= $form->field($model, 'status')->dropDownList(VehicleStatus::labels()) ?></div>
                    <div class="col-md-6"><?= $form->field($model, 'vehicle_type')->textInput(['maxlength' => true, 'placeholder' => 'Van, truck, motorbike…']) ?></div>
                    <div class="col-md-6"><?= $form->field($model, 'model')->textInput(['maxlength' => true, 'placeholder' => 'e.g. Toyota Hiace']) ?></div>
                </div>
            </div>
        </section>
    </div>

    <div class="col-xl-4">
        <aside class="card dms-panel dms-form-summary">
            <div class="dms-panel-head">
                <h2 class="dms-panel-title"><?= $isNew ? 'New vehicle' : 'Save changes' ?></h2>
            </div>
            <div class="card-body">
                <ul class="dms-checklist">
                    <li><i class="bi bi-people" aria-hidden="true"></i> <span>Drivers are paired with vehicles on the Driver-Vehicle page.</span></li>
                </ul>
            </div>
            <div class="card-footer d-grid gap-2">
                <?= Html::submitButton(
                    '<i class="bi bi-check2" aria-hidden="true"></i> ' . ($isNew ? 'Create vehicle' : 'Save changes'),
                    ['class' => 'btn btn-primary', 'encode' => false]
                ) ?>
                <?= Html::a('Cancel', $isNew ? ['index'] : ['view', 'id' => $model->id], ['class' => 'btn btn-light']) ?>
            </div>
        </aside>
    </div>
</div>

<?php ActiveForm::end(); ?>
