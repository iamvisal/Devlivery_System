<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var common\models\Customer $model */

use backend\assets\AppAsset;
use common\models\Customer;
use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;

AppAsset::register($this);
$this->title = 'Create Customer';
$this->params['breadcrumbs'][] = ['label' => 'Customers', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="card shadow-sm">
    <div class="card-header bg-primary text-white">
        <h5 class="mb-0"><?= Html::encode($this->title) ?></h5>
    </div>
    <div class="card-body">
        <?php $form = ActiveForm::begin(['id' => 'customer-form']); ?>

        <?= $form->field($model, 'customer_code')->textInput(['maxlength' => 20, 'placeholder' => 'e.g. CUST-0001']) ?>
        <?= $form->field($model, 'name')->textInput(['maxlength' => 150]) ?>
        <div class="row">
            <div class="col-md-6"><?= $form->field($model, 'phone')->textInput(['maxlength' => 30]) ?></div>
            <div class="col-md-6"><?= $form->field($model, 'email')->textInput(['maxlength' => 255]) ?></div>
        </div>
        <?= $form->field($model, 'notes')->textarea(['rows' => 3]) ?>
        <div class="row">
            <div class="col-md-4">
                <?= $form->field($model, 'status')->dropDownList(Customer::STATUS_MAP, ['prompt' => 'Select status']) ?>
            </div>
        </div>

        <div class="form-group mt-4">
            <?= Html::submitButton('Save Customer', ['class' => 'btn btn-primary', 'name' => 'customer-button']) ?>
            <?= Html::a('Cancel', ['index'], ['class' => 'btn btn-outline-secondary ms-2']) ?>
        </div>

        <?php ActiveForm::end(); ?>
    </div>
</div>
