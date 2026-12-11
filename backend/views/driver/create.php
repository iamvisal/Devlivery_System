<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var common\models\Driver $model */

use backend\assets\AppAsset;
use common\models\Driver;
use common\models\User;
use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;
use yii\helpers\ArrayHelper;

AppAsset::register($this);
$this->title = 'Create Driver';
$this->params['breadcrumbs'][] = ['label' => 'Drivers', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="card shadow-sm">
    <div class="card-header bg-primary text-white">
        <h5 class="mb-0"><?= Html::encode($this->title) ?></h5>
    </div>
    <div class="card-body">
        <?php $form = ActiveForm::begin(['id' => 'driver-form']); ?>

        <div class="row">
            <div class="col-md-6"><?= $form->field($model, 'driver_code')->textInput(['maxlength' => 20, 'placeholder' => 'e.g. DRV-0001']) ?></div>
            <div class="col-md-6"><?= $form->field($model, 'license_number')->textInput(['maxlength' => 50]) ?></div>
        </div>
        <div class="row">
            <div class="col-md-6">
                <?= $form->field($model, 'user_id')->dropDownList(
                    ArrayHelper::map(User::find()->all(), 'id', 'username'),
                    ['prompt' => 'Select staff user account']
                ) ?>
            </div>
        </div>
        <div class="row">
            <div class="col-md-4">
                <?= $form->field($model, 'vehicle_type')->dropDownList(Driver::getVehicleTypeOptions(), ['prompt' => 'Vehicle type']) ?>
            </div>
            <div class="col-md-4">
                <?= $form->field($model, 'max_active_deliveries')->textInput(['type' => 'number', 'min' => 1, 'placeholder' => 'Capacity (default by type)']) ?>
            </div>
            <div class="col-md-4">
                <?= $form->field($model, 'max_weight_kg')->textInput(['type' => 'number', 'step' => '0.01', 'min' => 0, 'placeholder' => 'Max weight kg']) ?>
            </div>
        </div>
        <div class="row">
            <div class="col-md-4">
                <?= $form->field($model, 'status')->dropDownList(Driver::STATUS_MAP, ['prompt' => 'Status']) ?>
            </div>
            <div class="col-md-4">
                <?= $form->field($model, 'availability')->dropDownList(Driver::AVAILABILITY_MAP, ['prompt' => 'Availability']) ?>
            </div>
        </div>

        <div class="form-group mt-4">
            <?= Html::submitButton('Save Driver', ['class' => 'btn btn-primary', 'name' => 'driver-button']) ?>
            <?= Html::a('Cancel', ['index'], ['class' => 'btn btn-outline-secondary ms-2']) ?>
        </div>

        <?php ActiveForm::end(); ?>
    </div>
</div>
