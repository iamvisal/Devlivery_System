<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var common\models\LoginForm $model */

use common\models\LoginForm;
use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = Yii::t('app', 'Customer sign in');
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="kd-panel p-4 mb-4" style="max-width: 420px; margin: 0 auto;">
    <div class="kd-panel-header text-center">
        <h2 class="h5 fw-bold mb-0"><?= Yii::t('app', 'Customer sign in') ?></h2>
        <p class="text-muted small mb-0"><?= Yii::t('app', 'Sign in to your customer account to see your orders and delivery history.') ?></p>
    </div>

    <?php $form = ActiveForm::begin([
        'id' => 'customer-login-form',
        'options' => ['class' => 'p-3'],
    ]); ?>

    <?= $form->field($model, 'username')->textInput(['autofocus' => true, 'placeholder' => Yii::t('app', 'Username or email')]) ?>
    <?= $form->field($model, 'password')->passwordInput(['placeholder' => Yii::t('app', 'Password')]) ?>
    <?= $form->field($model, 'rememberMe')->checkbox([
        'label' => Yii::t('app', 'Remember me'),
    ]) ?>

    <div class="form-group text-end">
        <?= Html::submitButton(Yii::t('app', 'Log in'), ['class' => 'btn btn-primary w-100', 'name' => 'customer-login-button']) ?>
    </div>

    <?php ActiveForm::end(); ?>

    <div class="mt-3 text-center small">
        <p class="mb-2"><?= Yii::t('app', "Don't have an account?") ?></p>
        <a class="btn btn-outline-primary w-100" href="<?= Url::to(['/customer/register']) ?>">
            <?= Yii::t('app', 'Create an account') ?>
        </a>
    </div>
</div>
