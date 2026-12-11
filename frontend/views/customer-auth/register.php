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
?>
<div class="kd-panel p-4 mb-4" style="max-width: 480px; margin: 0 auto;">
    <div class="kd-panel-header text-center">
        <h2 class="h5 fw-bold mb-0"><?= Yii::t('app', 'Create customer account') ?></h2>
        <p class="text-muted small mb-0"><?= Yii::t('app', 'Register with your phone number to claim your guest orders and track them under your own account.') ?></p>
    </div>

    <?php if ($step === 1): ?>
        <?php $form = ActiveForm::begin([
            'id' => 'customer-register-form',
            'options' => ['class' => 'p-3'],
        ]); ?>

        <?= $form->field(new \yii\base\DynamicModel(['name' => '', 'phone' => '']), 'name')->textInput([
            'placeholder' => Yii::t('app', 'Full name'),
            'value' => $name ?? '',
            'required' => true,
        ])->label(Yii::t('app', 'Full name')) ?>

        <?= $form->field(new \yii\base\DynamicModel(['name' => '', 'phone' => '']), 'phone')->textInput([
            'placeholder' => Yii::t('app', 'Phone number, e.g. +855 10 123 456'),
            'value' => $phone ?? '',
            'required' => true,
        ])->label(Yii::t('app', 'Phone number')) ?>

        <div class="form-group text-end">
            <?= Html::submitButton(Yii::t('app', 'Send verification code'), ['class' => 'btn btn-primary w-100', 'name' => 'customer-register-button']) ?>
        </div>

        <?php ActiveForm::end(); ?>

    <?php elseif ($step === 2): ?>
        <div class="alert alert-info text-center small mb-3">
            <?= Yii::t('app', 'A 6-digit code has been sent to {phone}.', ['phone' => Html::encode($phone ?? '')]) ?>
            <?php if ($devCode !== null): ?>
                <br/><span class="text-warning small">(Dev code: <?= Html::encode($devCode) ?>)</span>
            <?php endif; ?>
        </div>

        <?php $form = ActiveForm::begin([
            'id' => 'customer-verify-otp-form',
            'options' => ['class' => 'p-3'],
        ]); ?>

        <div class="row g-2">
            <div class="col-12">
                <label class="form-label small fw-medium mb-1"><?= Yii::t('app', 'Phone number') ?></label>
                <input type="text" class="form-control form-control-sm" value="<?= Html::encode($phone ?? '') ?>" readonly />
            </div>
            <div class="col-12">
                <label class="form-label small fw-medium mb-1"><?= Yii::t('app', 'Verification code') ?></label>
                <input type="text" name="otp_code" class="form-control form-control-sm font-mono-tabular"
                       inputmode="numeric" maxlength="6" placeholder="000000" required autofocus />
            </div>
            <div class="col-12">
                <label class="form-label small fw-medium mb-1"><?= Yii::t('app', 'Set a password') ?></label>
                <input type="password" name="password" class="form-control form-control-sm"
                       placeholder="<?= Yii::t('app', 'Choose a password') ?>" required />
            </div>
        </div>

        <input type="hidden" name="phone" value="<?= Html::encode($phone ?? '') ?>" />

        <div class="form-group text-end">
            <?= Html::submitButton(Yii::t('app', 'Verify & create account'), ['class' => 'btn btn-primary w-100', 'name' => 'customer-verify-button']) ?>
        </div>

        <?php ActiveForm::end(); ?>

        <div class="mt-3 text-center small">
            <a class="btn btn-outline-secondary w-100" href="<?= Url::to(['/site/login']) ?>">
                <?= Yii::t('app', 'Already have an account? Sign in') ?>
            </a>
        </div>
    <?php endif; ?>
</div>
