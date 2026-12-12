<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var common\models\LoginForm $model */

use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;

$this->title = 'Sign in';
?>
<div class="login-page">
    <div class="card login-card shadow-lg">
        <div class="login-brand">
            <div class="d-flex align-items-center gap-2 mb-2">
                <span class="d-inline-flex align-items-center justify-content-center rounded-3 bg-white text-primary" style="width:40px;height:40px;">
                    <i class="bi bi-truck fs-5"></i>
                </span>
                <div>
                    <div class="h5 mb-0">DeliveryMS</div>
                    <div class="small opacity-75">Internal management console</div>
                </div>
            </div>
            <p class="mb-0 small opacity-75">Sign in with your staff or administrator account.</p>
        </div>
        <div class="card-body p-4">
            <?php $form = ActiveForm::begin(['id' => 'login-form']); ?>

            <?= $form->field($model, 'username')->textInput([
                'autofocus' => true,
                'autocomplete' => 'username',
                'placeholder' => 'Username',
            ]) ?>
            <?= $form->field($model, 'password')->passwordInput([
                'autocomplete' => 'current-password',
                'placeholder' => 'Password',
            ]) ?>
            <div class="d-flex justify-content-between align-items-center mb-3">
                <?= $form->field($model, 'rememberMe')->checkbox() ?>
            </div>

            <?= Html::submitButton('<i class="bi bi-box-arrow-in-right me-1"></i> Sign in', [
                'class' => 'btn btn-primary w-100',
                'encode' => false,
            ]) ?>

            <?php ActiveForm::end(); ?>
            <p class="text-muted small mt-3 mb-0">
                Driver? Use the <a href="<?= Html::encode(Yii::$app->params['driverPortalUrl'] ?? '/delivery-system/frontend/web/') ?>">driver portal</a>.
            </p>
        </div>
    </div>
</div>
