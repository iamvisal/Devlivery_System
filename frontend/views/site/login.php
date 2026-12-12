<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var common\models\LoginForm $model */

use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;

$this->title = 'Sign in';
?>
<div class="driver-login-page">
    <div class="card driver-login-card shadow-lg">
        <div class="driver-login-brand">
            <span class="driver-login-logo"><i class="bi bi-truck"></i></span>
            <div>
                <div class="h4 mb-0">Driver Portal</div>
                <div class="small opacity-75">Delivery Management System</div>
            </div>
        </div>
        <div class="card-body p-4">
            <?php $form = ActiveForm::begin(['id' => 'driver-login-form']); ?>
            <?= $form->field($model, 'username')->textInput([
                'autofocus' => true,
                'autocomplete' => 'username',
                'placeholder' => 'Username',
            ]) ?>
            <?= $form->field($model, 'password')->passwordInput([
                'autocomplete' => 'current-password',
                'placeholder' => 'Password',
            ]) ?>
            <div class="mb-3"><?= $form->field($model, 'rememberMe')->checkbox() ?></div>
            <?= Html::submitButton('<i class="bi bi-box-arrow-in-right me-1"></i> Sign in', [
                'class' => 'btn btn-primary w-100 btn-lg',
                'encode' => false,
            ]) ?>
            <?php ActiveForm::end(); ?>
            <p class="text-muted small mt-3 mb-0 text-center">
                Staff? Use the <a href="<?= Html::encode(Yii::$app->params['backendUrl'] ?? '/delivery-system/backend/web/') ?>">back-office console</a>.
            </p>
        </div>
    </div>
</div>
