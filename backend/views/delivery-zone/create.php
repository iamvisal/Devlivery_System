<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var common\models\DeliveryZone $model */

use backend\assets\AppAsset;
use common\models\DeliveryZone;
use common\models\User;
use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;

AppAsset::register($this);
$this->title = 'Create Delivery Zone';
$this->params['breadcrumbs'][] = ['label' => 'Delivery Zones', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="card shadow-sm">
    <div class="card-header bg-primary text-white">
        <h5 class="mb-0"><?= Html::encode($this->title) ?></h5>
    </div>
    <div class="card-body">
        <?php $form = ActiveForm::begin(['id' => 'zone-form']); ?>

        <div class="row">
            <div class="col-md-6"><?= $form->field($model, 'zone_code')->textInput(['maxlength' => 20, 'placeholder' => 'e.g. PHN-CENTRAL']) ?></div>
            <div class="col-md-6"><?= $form->field($model, 'name')->textInput(['maxlength' => 100]) ?></div>
        </div>
        <?= $form->field($model, 'description')->textarea(['rows' => 3]) ?>
        <div class="row">
            <div class="col-md-4"><?= $form->field($model, 'base_fee')->textInput(['step' => 'any', 'placeholder' => '0.00']) ?></div>
            <div class="col-md-4">
                <?= $form->field($model, 'currency')->dropDownList(DeliveryZone::CURRENCIES, ['prompt' => 'Currency']) ?>
            </div>
            <div class="col-md-4"><?= $form->field($model, 'min_per_km')->textInput(['step' => 'any', 'placeholder' => '0.00']) ?></div>
        </div>
        <div class="row">
            <div class="col-md-4">
                <?= $form->field($model, 'status')->dropDownList(DeliveryZone::STATUS_MAP, ['prompt' => 'Status']) ?>
            </div>
        </div>

        <div class="form-group mt-4">
            <?= Html::submitButton('Save Zone', ['class' => 'btn btn-primary', 'name' => 'zone-button']) ?>
            <?= Html::a('Cancel', ['index'], ['class' => 'btn btn-outline-secondary ms-2']) ?>
        </div>

        <?php ActiveForm::end(); ?>
    </div>
</div>
