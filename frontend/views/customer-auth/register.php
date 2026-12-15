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

$this->title = Yii::t('app', 'Create customer account');
$this->params['breadcrumbs'][] = $this->title;
$labelOptions = ['class' => 'form-label fw-medium text-body-secondary small mb-1'];
$inputOptions = ['class' => 'form-control form-control-lg'];
?>
<div class="container-xl py-4 py-lg-5" style="max-width: 560px;">
    <div class="card sr-card">
        <div class="card-body p-4 p-md-5">
            <div class="text-center mb-4">
                <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3" style="width:56px;height:56px;background:var(--kd-primary-soft);color:var(--primary-700);">
                    <i class="bi bi-person-plus fs-4"></i>
                </div>
                <h1 class="h3 fw-bold mb-2"><?= Yii::t('app', 'Create customer account') ?></h1>
                <p class="text-body-secondary mb-0"><?= Yii::t('app', 'Register with your phone number to claim your guest orders and track them under your own account.') ?></p>
            </div>

            <?php if ($step === 1): ?>
                <?php $form = ActiveForm::begin(['id' => 'customer-register-form', 'options' => ['class' => 'd-grid gap-3']]); ?>

                <?= $form->field(new \yii\base\DynamicModel(['name' => $name ?? '', 'phone' => $phone ?? '']), 'name', ['options' => ['class' => 'mb-0']])
                    ->textInput(['placeholder' => Yii::t('app', 'Full name'), 'value' => $name ?? '', 'required' => true] + $inputOptions)
                    ->label(Yii::t('app', 'Full name'), $labelOptions) ?>

                <?= $form->field(new \yii\base\DynamicModel(['name' => $name ?? '', 'phone' => $phone ?? '']), 'phone', ['options' => ['class' => 'mb-0']])
                    ->textInput(['placeholder' => Yii::t('app', 'Phone number, e.g. +855 10 123 456'), 'value' => $phone ?? '', 'required' => true, 'inputmode' => 'tel'] + $inputOptions)
                    ->label(Yii::t('app', 'Phone number'), $labelOptions) ?>

                <div class="d-grid gap-2 mt-2">
                    <?= Html::submitButton(Yii::t('app', 'Send verification code'), ['class' => 'btn btn-primary btn-lg', 'name' => 'customer-register-button']) ?>
                    <a class="btn btn-outline-secondary" href="<?= Url::to(['/site/login']) ?>"><?= Yii::t('app', 'Already have an account? Sign in') ?></a>
                </div>

                <?php ActiveForm::end(); ?>

            <?php elseif ($step === 2): ?>
                <div class="alert alert-info small mb-4">
                    <?= Yii::t('app', 'A 6-digit code has been sent to {phone}.', ['phone' => Html::encode($phone ?? '')]) ?>
                    <?php if ($devCode !== null): ?>
                        <br><span class="fw-semibold">(Dev code: <?= Html::encode($devCode) ?>)</span>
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
                    <a class="btn btn-outline-secondary" href="<?= Url::to(['/site/login']) ?>"><?= Yii::t('app', 'Already have an account? Sign in') ?></a>
                </div>

                <?php ActiveForm::end(); ?>
            <?php endif; ?>
        </div>
    </div>
</div>
