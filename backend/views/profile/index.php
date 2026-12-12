<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var backend\models\ProfileForm $profileForm */
/** @var common\models\PasswordForm $passwordForm */
/** @var common\models\User $user */

use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;

$this->title = 'Profile & Account Settings';
?>
<div class="row g-3">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header bg-white fw-semibold">Profile details</div>
            <div class="card-body">
                <?php $form = ActiveForm::begin(['id' => 'profile-form']); ?>
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="detail-label">Username</div>
                        <div class="detail-value mb-2"><?= Html::encode($user->username) ?></div>
                    </div>
                    <div class="col-md-6">
                        <div class="detail-label">Roles</div>
                        <div class="detail-value mb-2">
                            <?php foreach ($user->getRoleNames() as $role): ?>
                                <span class="badge text-bg-dark"><?= Html::encode($role) ?></span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="col-md-6"><?= $form->field($profileForm, 'full_name')->textInput() ?></div>
                    <div class="col-md-6"><?= $form->field($profileForm, 'email')->input('email') ?></div>
                    <div class="col-md-6"><?= $form->field($profileForm, 'phone')->textInput() ?></div>
                </div>
                <div class="mt-3">
                    <?= Html::submitButton('Save profile', ['class' => 'btn btn-primary']) ?>
                </div>
                <?php ActiveForm::end(); ?>
            </div>
        </div>

        <div class="card mt-3">
            <div class="card-header bg-white fw-semibold">Change password</div>
            <div class="card-body">
                <?php $form = ActiveForm::begin(['id' => 'password-form']); ?>
                <div class="row g-3">
                    <div class="col-md-4"><?= $form->field($passwordForm, 'current_password')->passwordInput(['autocomplete' => 'current-password']) ?></div>
                    <div class="col-md-4"><?= $form->field($passwordForm, 'new_password')->passwordInput(['autocomplete' => 'new-password']) ?></div>
                    <div class="col-md-4"><?= $form->field($passwordForm, 'new_password_repeat')->passwordInput(['autocomplete' => 'new-password']) ?></div>
                </div>
                <div class="mt-3">
                    <?= Html::submitButton('Update password', ['class' => 'btn btn-outline-primary']) ?>
                </div>
                <?php ActiveForm::end(); ?>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card">
            <div class="card-header bg-white fw-semibold">Account</div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-sm-6"><div class="detail-label">Status</div><div class="detail-value"><?= Html::encode(\common\enums\UserStatus::label((int) $user->status)) ?></div></div>
                    <div class="col-sm-6"><div class="detail-label">Created</div><div class="detail-value"><?= Html::encode(Yii::$app->formatter->asDatetime($user->created_at)) ?></div></div>
                    <div class="col-sm-6"><div class="detail-label">Last updated</div><div class="detail-value"><?= Html::encode(Yii::$app->formatter->asDatetime($user->updated_at)) ?></div></div>
                </div>
            </div>
        </div>
        <div class="card mt-3">
            <div class="card-header bg-white fw-semibold">Session security</div>
            <div class="card-body small text-muted">
                <p class="mb-0">Passwords are stored as secure hashes. Changing your password takes effect immediately for new sign-ins.</p>
            </div>
        </div>
    </div>
</div>
