<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var backend\models\NotificationForm $model */

use common\enums\NotificationType;
use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;

$this->title = 'Send notification';

$roles = [];
foreach (Yii::$app->authManager->getRoles() as $role) {
    $roles[$role->name] = $role->description ?: $role->name;
}
$roleOptions = [];
foreach ($roles as $name => $label) {
    if ($name === 'driver') {
        continue;
    }
    $roleOptions[$name] = $label;
}
?>
<div class="row g-3">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header bg-white fw-semibold">Compose notification</div>
            <div class="card-body">
                <?php $form = ActiveForm::begin(['id' => 'notification-form']); ?>
                <div class="mb-3">
                    <?= $form->field($model, 'audience')->radioList([
                        'all' => 'All active back-office users',
                        'role' => 'Selected roles',
                    ], ['class' => 'd-flex gap-3']) ?>
                </div>
                <div class="mb-3">
                    <?= $form->field($model, 'roles')->checkboxList($roleOptions) ?>
                </div>
                <div class="row g-3">
                    <div class="col-md-8"><?= $form->field($model, 'title')->textInput(['maxlength' => true]) ?></div>
                    <div class="col-md-4"><?= $form->field($model, 'type')->dropDownList(NotificationType::labels()) ?></div>
                </div>
                <?= $form->field($model, 'message')->textarea(['rows' => 5, 'maxlength' => true]) ?>

                <div class="mt-3 d-flex gap-2">
                    <?= Html::submitButton('<i class="bi bi-send"></i> Send notification', ['class' => 'btn btn-primary', 'encode' => false]) ?>
                    <?= Html::a('Cancel', ['index'], ['class' => 'btn btn-light']) ?>
                </div>
                <?php ActiveForm::end(); ?>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header bg-white fw-semibold">How delivery works</div>
            <div class="card-body small text-muted">
                <p>Notifications are stored per recipient, so each user can mark their own notifications as read.</p>
                <p class="mb-0">Only active, non-deleted accounts receive notifications. The sender is excluded from the audience.</p>
            </div>
        </div>
    </div>
</div>
