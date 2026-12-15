<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var int $step   1 = name+phone, 2 = OTP */
/** @var string|null $phone */
/** @var string|null $name */
/** @var string|null $devCode */

use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = Yii::t('app', 'Verify phone');
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="container-xl py-4 py-lg-5" style="max-width: 560px;">
    <div class="card sr-card">
        <div class="card-body p-4 p-md-5">
            <div class="text-center mb-4">
                <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3" style="width:56px;height:56px;background:var(--kd-primary-soft);color:var(--primary-700);">
                    <i class="bi bi-shield-check fs-4"></i>
                </div>
                <h1 class="h3 fw-bold mb-2"><?= Yii::t('app', 'Verify your phone') ?></h1>
                <p class="text-body-secondary mb-0"><?= Yii::t('app', 'Enter the code sent to your phone and set your password to finish creating your account.') ?></p>
            </div>

            <div class="alert alert-info small mb-4">
                <?= Yii::t('app', 'A 6-digit code has been sent to {phone}.', ['phone' => Html::encode($phone ?? '')]) ?>
                <?php if (!empty($devCode)): ?>
                    <br><span class="fw-semibold">(Dev code: <?= Html::encode((string) $devCode) ?>)</span>
                <?php endif; ?>
            </div>

            <?php $form = ActiveForm::begin([
                'id' => 'customer-verify-otp-form',
                'action' => ['/customer-auth/verify-otp'],
                'options' => ['class' => 'd-grid gap-3'],
            ]); ?>

            <div>
                <label class="form-label fw-medium text-body-secondary small mb-1"><?= Yii::t('app', 'Phone number') ?></label>
                <input type="text" class="form-control form-control-lg" value="<?= Html::encode($phone ?? '') ?>" readonly>
            </div>
            <div>
                <label class="form-label fw-medium text-body-secondary small mb-1"><?= Yii::t('app', 'Verification code') ?></label>
                <input type="text" name="otp_code" class="form-control form-control-lg font-mono-tabular" inputmode="numeric" maxlength="6" placeholder="000000" required autofocus>
            </div>
            <div>
                <label class="form-label fw-medium text-body-secondary small mb-1"><?= Yii::t('app', 'Set a password') ?></label>
                <input type="password" name="password" class="form-control form-control-lg" placeholder="<?= Yii::t('app', 'Choose a password') ?>" required>
            </div>

            <input type="hidden" name="phone" value="<?= Html::encode($phone ?? '') ?>">

            <div class="d-grid gap-2 mt-2">
                <?= Html::submitButton(Yii::t('app', 'Verify & create account'), ['class' => 'btn btn-primary btn-lg', 'name' => 'customer-verify-button']) ?>
                <a class="btn btn-outline-secondary" href="<?= Url::to(['/customer-auth/register']) ?>"><?= Yii::t('app', 'Back to register') ?></a>
            </div>

            <?php ActiveForm::end(); ?>
        </div>
    </div>
</div>
