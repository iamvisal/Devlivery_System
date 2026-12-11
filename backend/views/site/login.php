<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var \common\models\LoginForm $model */

use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;

$this->title = Yii::t('app', 'Staff sign in');
?>
<div class="row justify-content-center">
    <div class="col-md-6 col-lg-4">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white text-center">
                <h5 class="m-0"><?= Yii::t('app', 'Staff sign in') ?></h5>
                <div class="text-muted small"><?= Yii::t('app', 'Admin &middot; Dispatcher &middot; Accountant') ?></div>
            </div>
            <div class="card-body p-4">
                <?php $form = ActiveForm::begin(['id' => 'login-form']); ?>

                <?= $form->field($model, 'username')->textInput(['autofocus' => true, 'placeholder' => Yii::t('app', 'Username or email')]) ?>
                <?= $form->field($model, 'password')->passwordInput(['placeholder' => Yii::t('app', 'Password')]) ?>
                <?= $form->field($model, 'rememberMe')->checkbox() ?>

                <div class="d-grid">
                    <?= Html::submitButton(Yii::t('app', 'Log in'), ['class' => 'btn btn-primary', 'name' => 'login-button']) ?>
                </div>

                <?php ActiveForm::end(); ?>
            </div>
        </div>
    </div>
</div>
