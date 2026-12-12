<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var backend\models\UserForm $model */
/** @var array $roleOptions */

use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;

$isNew = $model->isNew;
?>

<?php $form = ActiveForm::begin(['id' => 'user-form', 'options' => ['class' => 'dms-order-form']]); ?>

<div class="row g-3">
    <div class="col-xl-8 d-flex flex-column gap-3">

        <section class="card dms-panel">
            <div class="dms-panel-head">
                <h2 class="dms-panel-title"><span class="dms-step">1</span> Account</h2>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6"><?= $form->field($model, 'username')->textInput(['autocomplete' => 'off']) ?></div>
                    <div class="col-md-6"><?= $form->field($model, 'email')->input('email') ?></div>
                    <div class="col-md-6"><?= $form->field($model, 'full_name')->textInput() ?></div>
                    <div class="col-md-6"><?= $form->field($model, 'phone')->textInput(['type' => 'tel']) ?></div>
                </div>
            </div>
        </section>

        <section class="card dms-panel">
            <div class="dms-panel-head">
                <h2 class="dms-panel-title"><span class="dms-step">2</span> Access</h2>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6"><?= $form->field($model, 'role')->dropDownList($roleOptions, ['prompt' => 'Select a role']) ?></div>
                    <div class="col-md-6"><?= $form->field($model, 'status')->dropDownList(\common\enums\UserStatus::labels()) ?></div>
                </div>
            </div>
        </section>

        <section class="card dms-panel">
            <div class="dms-panel-head">
                <h2 class="dms-panel-title"><span class="dms-step">3</span> Password</h2>
                <?php if (!$isNew): ?><span class="dms-muted-text">Optional</span><?php endif; ?>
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

    <div class="col-xl-4">
        <aside class="card dms-panel dms-form-summary">
            <div class="dms-panel-head">
                <h2 class="dms-panel-title"><?= $isNew ? 'New user' : 'Save changes' ?></h2>
            </div>
            <div class="card-body">
                <ul class="dms-checklist">
                    <li><i class="bi bi-shield-check" aria-hidden="true"></i> <span>The role decides which pages and actions this user can access.</span></li>
                </ul>
            </div>
            <div class="card-footer d-grid gap-2">
                <?= Html::submitButton(
                    '<i class="bi bi-check2" aria-hidden="true"></i> ' . ($isNew ? 'Create user' : 'Save changes'),
                    ['class' => 'btn btn-primary', 'encode' => false]
                ) ?>
                <?= Html::a('Cancel', ['index'], ['class' => 'btn btn-light']) ?>
            </div>
        </aside>
    </div>
</div>

<?php ActiveForm::end(); ?>