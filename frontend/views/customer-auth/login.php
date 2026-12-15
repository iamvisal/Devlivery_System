<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var common\models\LoginForm $model */

use common\models\LoginForm;
use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = Yii::t('app', 'Customer sign in');
?>
<div class="row justify-content-center py-2 py-lg-4">
    <div class="col-12 col-sm-10 col-md-7 col-lg-5 col-xl-4">
        <div class="card border-0 shadow-sm sr-card">
            <div class="card-body p-4 p-lg-4">
                <div class="text-center mb-4">
                    <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3" style="width:56px;height:56px;background:var(--primary-50);color:var(--primary-700);">
                        <i class="bi bi-person-circle fs-4"></i>
                    </div>
                    <h1 class="h4 fw-bold mb-1"><?= Yii::t('app', 'Customer sign in') ?></h1>
                    <p class="text-muted small mb-0"><?= Yii::t('app', 'Sign in to see your orders and delivery history.') ?></p>
                </div>

                <?php $form = ActiveForm::begin(['id' => 'customer-login-form']); ?>
                <?= $form->field($model, 'username')->textInput(['autofocus' => true, 'placeholder' => Yii::t('app', 'Username or email'), 'class' => 'form-control form-control-lg'])->label(Yii::t('app', 'Username or email')) ?>
                <?= $form->field($model, 'password')->passwordInput(['placeholder' => Yii::t('app', 'Password'), 'class' => 'form-control form-control-lg'])->label(Yii::t('app', 'Password')) ?>
                <?= $form->field($model, 'rememberMe')->checkbox(['label' => Yii::t('app', 'Remember me')]) ?>
                <div class="d-grid mt-3">
                    <?= Html::submitButton(Yii::t('app', 'Log in'), ['class' => 'btn btn-primary btn-lg', 'name' => 'customer-login-button']) ?>
                </div>
                <?php ActiveForm::end(); ?>

                <hr class="my-4">
                <p class="small text-muted text-center mb-2"><?= Yii::t('app', "Don't have an account?") ?></p>
                <a class="btn btn-outline-secondary w-100" href="<?= Url::to(['/customer-auth/register']) ?>"><?= Yii::t('app', 'Create account') ?></a>
            </div>
        </div>
    </div>
</div>
