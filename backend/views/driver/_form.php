<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var backend\models\DriverForm $model */

use common\enums\DriverAvailability;
use common\enums\UserStatus;
use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;

$isNew = $model->isNew;
?>

<?php $form = ActiveForm::begin(['id' => 'driver-form', 'options' => ['class' => 'dms-order-form']]); ?>

<div class="row g-3">
    <div class="col-xl-8 d-flex flex-column gap-3">

        <!-- 1. Login account -->
        <section class="card dms-panel">
            <div class="dms-panel-head">
                <h2 class="dms-panel-title"><span class="dms-step">1</span> Login account</h2>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6"><?= $form->field($model, 'full_name')->textInput() ?></div>
                    <div class="col-md-6"><?= $form->field($model, 'phone')->textInput(['type' => 'tel']) ?></div>
                    <div class="col-md-4"><?= $form->field($model, 'username')->textInput(['autocomplete' => 'off']) ?></div>
                    <div class="col-md-5"><?= $form->field($model, 'email')->input('email') ?></div>
                    <div class="col-md-3"><?= $form->field($model, 'status')->dropDownList(UserStatus::labels()) ?></div>
                </div>
            </div>
        </section>

        <!-- 2. Driver profile -->
        <section class="card dms-panel">
            <div class="dms-panel-head">
                <h2 class="dms-panel-title"><span class="dms-step">2</span> Driver profile</h2>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-4"><?= $form->field($model, 'license_number')->textInput() ?></div>
                    <div class="col-md-4"><?= $form->field($model, 'license_expiry')->input('date') ?></div>
                    <div class="col-md-4"><?= $form->field($model, 'availability_status')->dropDownList(DriverAvailability::labels()) ?></div>
                </div>
            </div>
        </section>

        <!-- 3. Password -->
        <section class="card dms-panel">
            <div class="dms-panel-head">
                <h2 class="dms-panel-title"><span class="dms-step">3</span> Password</h2>
                <?php if (!$isNew): ?>
                    <span class="dms-muted-text">Optional</span>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <?= $form->field($model, 'password')
                            ->passwordInput(['autocomplete' => 'new-password', 'value' => ''])
                            ->hint($isNew ? 'Minimum 8 characters.' : 'Leave blank to keep the current password.') ?>
                    </div>
                    <div class="col-md-6"><?= $form->field($model, 'password_repeat')->passwordInput(['autocomplete' => 'new-password', 'value' => '']) ?></div>
                </div>
            </div>
        </section>
    </div>

    <!-- Actions -->
    <div class="col-xl-4">
        <aside class="card dms-panel dms-form-summary">
            <div class="dms-panel-head">
                <h2 class="dms-panel-title"><?= $isNew ? 'New driver' : 'Save changes' ?></h2>
            </div>
            <div class="card-body">
                <ul class="dms-checklist">
                    <li><i class="bi bi-person-lock" aria-hidden="true"></i> <span>The username and password are the driver's sign-in details.</span></li>
                    <?php if (!$isNew): ?>
                        <li><i class="bi bi-key" aria-hidden="true"></i> <span>Leave both password fields blank to keep the current password.</span></li>
                    <?php endif; ?>
                </ul>
            </div>
            <div class="card-footer d-grid gap-2">
                <?= Html::submitButton(
                    '<i class="bi bi-check2" aria-hidden="true"></i> ' . ($isNew ? 'Create driver' : 'Save changes'),
                    ['class' => 'btn btn-primary', 'encode' => false]
                ) ?>
                <?= Html::a('Cancel', $isNew ? ['index'] : ['view', 'id' => $model->id], ['class' => 'btn btn-light']) ?>
            </div>
        </aside>
    </div>
</div>

<?php ActiveForm::end(); ?>
