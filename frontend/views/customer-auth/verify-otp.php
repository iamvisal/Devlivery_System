<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var string|null $phone */

use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = Yii::t('app', 'Verify phone');
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="kd-panel p-4 mb-4" style="max-width: 480px; margin: 0 auto;">
    <div class="kd-panel-header text-center">
        <h2 class="h5 fw-bold mb-0"><?= Yii::t('app', 'Verify your phone number') ?></h2>
        <p class="text-muted small mb-0"><?= Yii::t('app', 'Enter the 6-digit code sent to your phone to complete your account.') ?></p>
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
</div>
