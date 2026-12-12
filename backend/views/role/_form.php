<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var backend\models\RoleForm $model */
/** @var array $permissions */
/** @var yii\rbac\Role|null $role */

use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;

$isNew = $model->isNew;
$grouped = [];
foreach ($permissions as $name => $label) {
    $prefix = str_contains($name, '.') ? explode('.', $name)[0] : 'general';
    $grouped[$prefix][$name] = $label;
}
ksort($grouped);
?>
<div class="card">
    <div class="card-body">
        <?php $form = ActiveForm::begin(['id' => 'role-form']); ?>
        <div class="row g-3">
            <div class="col-md-4">
                <?= $form->field($model, 'name')->textInput(['readonly' => !$isNew, 'autocomplete' => 'off']) ?>
            </div>
            <div class="col-md-8">
                <?= $form->field($model, 'description')->textInput(['maxlength' => true]) ?>
            </div>
        </div>

        <?= $form->field($model, 'permissions')->checkboxList([], ['class' => 'd-none']) ?>
        <div class="row g-3">
            <?php foreach ($grouped as $group => $items): ?>
                <div class="col-md-6 col-xl-4">
                    <div class="card h-100 border">
                        <div class="card-header bg-light fw-semibold text-capitalize py-2">
                            <?= Html::encode(str_replace('_', ' ', $group)) ?>
                        </div>
                        <div class="card-body py-2">
                            <?php foreach ($items as $name => $label): ?>
                                <div class="form-check">
                                    <?= Html::checkbox('RoleForm[permissions][]', in_array($name, $model->permissions, true), [
                                        'id' => 'perm-' . $name,
                                        'value' => $name,
                                        'class' => 'form-check-input',
                                    ]) ?>
                                    <label class="form-check-label small" for="perm-<?= Html::encode($name) ?>">
                                        <?= Html::encode($label) ?>
                                        <code class="text-muted d-block" style="font-size:.7rem;"><?= Html::encode($name) ?></code>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if ($model->hasErrors('permissions')): ?>
            <div class="text-danger small mt-2"><?= Html::encode($model->getFirstError('permissions')) ?></div>
        <?php endif; ?>

        <div class="mt-4 d-flex gap-2">
            <?= Html::submitButton($isNew ? 'Create role' : 'Save changes', ['class' => 'btn btn-primary']) ?>
            <?= Html::a('Cancel', ['index'], ['class' => 'btn btn-light']) ?>
        </div>
        <?php ActiveForm::end(); ?>
    </div>
</div>
