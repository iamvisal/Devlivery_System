<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var common\models\Vehicle $model */

use backend\assets\AppAsset;
use common\models\Vehicle;
use common\models\User;
use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;

AppAsset::register($this);
$this->title = 'Update Vehicle';
$this->params['breadcrumbs'][] = ['label' => 'Vehicles', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="card shadow-sm">
    <div class="card-header bg-primary text-white">
        <h5 class="mb-0"><?= Html::encode($this->title) ?></h5>
    </div>
    <div class="card-body">
        <?php $form = ActiveForm::begin(['id' => 'vehicle-form']); ?>

        <div class="row">
            <div class="col-md-6"><?= $form->field($model, 'vehicle_code')->textInput(['maxlength' => 20, 'placeholder' => 'e.g. VEH-0001']) ?></div>
            <div class="col-md-6"><?= $form->field($model, 'plate_number')->textInput(['maxlength' => 50]) ?></div>
        </div>
        <div class="row">
            <div class="col-md-4"><?= $form->field($model, 'make')->textInput(['maxlength' => 50]) ?></div>
            <div class="col-md-4"><?= $form->field($model, 'model')->textInput(['maxlength' => 50]) ?></div>
            <div class="col-md-4"><?= $form->field($model, 'year')->textInput(['maxlength' => 4]) ?></div>
        </div>
        <div class="row">
            <div class="col-md-4">
                <?= $form->field($model, 'vehicle_type')->dropDownList([
                    Vehicle::TYPE_MOTORBIKE => 'Motorbike',
                    Vehicle::TYPE_CAR => 'Car',
                    Vehicle::TYPE_VAN => 'Van',
                    Vehicle::TYPE_TRUCK => 'Truck',
                ], ['prompt' => 'Select type']) ?>
            </div>
        </div>
        <div class="row">
            <div class="col-md-4"><?= $form->field($model, 'max_weight_kg')->textInput(['step' => 'any']) ?></div>
        </div>
        <div class="row">
            <div class="col-md-4">
                <?= $form->field($model, 'status')->dropDownList(Vehicle::STATUS_MAP, ['prompt' => 'Status']) ?>
            </div>
        </div>

        <div class="form-group mt-4">
            <?= Html::submitButton('Update Vehicle', ['class' => 'btn btn-primary', 'name' => 'vehicle-button']) ?>
            <?= Html::a('Cancel', ['view', 'id' => $model->id], ['class' => 'btn btn-outline-secondary ms-2']) ?>
        </div>

        <?php ActiveForm::end(); ?>
    </div>
</div>

