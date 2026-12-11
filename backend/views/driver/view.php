<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var common\models\Driver $model */

use backend\assets\AppAsset;
use common\models\Driver;
use common\models\DriverVehicle;
use common\models\Vehicle;
use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;

AppAsset::register($this);
$this->title = 'Driver: ' . Html::encode($model->driver_code);
$this->params['breadcrumbs'][] = ['label' => 'Drivers', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="card shadow-sm mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><?= Html::encode($model->driver_code) ?></h5>
        <div>
            <?= Html::a('Edit', ['update', 'id' => $model->id], ['class' => 'btn btn-outline-secondary btn-sm me-2']) ?>
            <?= Html::a('Delete', ['delete', 'id' => $model->id], [
                'class' => 'btn btn-danger btn-sm',
                'data' => ['confirm' => "Delete driver \"{$model->driver_code}\"?", 'method' => 'post'],
            ]) ?>
        </div>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-6">
                <dl class="row small">
                    <dt class="col-sm-4">Driver Code</dt>
                    <dd class="col-sm-8"><?= Html::encode($model->driver_code) ?></dd>
                    <dt class="col-sm-4">License Number</dt>
                    <dd class="col-sm-8"><?= Html::encode($model->license_number ?? '—') ?></dd>
                    <dt class="col-sm-4">User</dt>
                    <dd class="col-sm-8"><?= Html::encode($model->user ? $model->user->username : '—') ?></dd>
                    <dt class="col-sm-4">Status</dt>
                    <dd class="col-sm-8">
                        <span class="badge <?= $model->status === Driver::STATUS_ACTIVE ? 'bg-success' : 'bg-secondary' ?>">
                            <?= Driver::STATUS_MAP[$model->status] ?? $model->status ?>
                        </span>
                    </dd>
                    <dt class="col-sm-4">Availability</dt>
                    <dd class="col-sm-8">
                        <span class="badge <?= $model->availability === Driver::AVAILABILITY_AVAILABLE ? 'bg-success' : ($model->availability === Driver::AVAILABILITY_ON_DELIVERY ? 'bg-warning text-dark' : 'bg-secondary') ?>">
                            <?= Driver::AVAILABILITY_MAP[$model->availability] ?? $model->availability ?>
                        </span>
                    </dd>
                    <dt class="col-sm-4">Vehicle Type</dt>
                    <dd class="col-sm-8">
                        <span class="badge bg-info text-dark">
                            <?= Html::encode(Driver::getVehicleTypeOptions()[$model->vehicle_type ?? ''] ?? $model->vehicle_type ?? '—') ?>
                        </span>
                    </dd>
                    <dt class="col-sm-4">Capacity</dt>
                    <dd class="col-sm-8">
                        <span class="font-mono fw-semibold">
                            <?= (int) $model->getActiveDeliveryCount() ?> / <?= (int) $model->getEffectiveCapacity() ?>
                        </span>
                        <div class="text-muted small">max active deliveries</div>
                    </dd>
                    <dt class="col-sm-4">Max Weight (kg)</dt>
                    <dd class="col-sm-8"><?= $model->max_weight_kg !== null ? Html::encode((string) $model->max_weight_kg) : '—' ?></dd>
                    <dt class="col-sm-4">Created</dt>
                    <dd class="col-sm-8"><?= Yii::$app->formatter->asDatetime($model->created_at) ?></dd>
                </dl>
            </div>
            <div class="col-md-6">
                <div class="border rounded p-3 bg-light">
                    <h6 class="mb-3">Availability Control</h6>
                    <p class="text-muted small">Set the driver's current availability.</p>
                    <?php $form = ActiveForm::begin(['action' => ['toggle-availability', 'id' => $model->id], 'method' => 'post', 'options' => ['class' => 'd-inline-block']]); ?>
                    <?= $form->field($model, 'availability')->dropDownList(Driver::AVAILABILITY_MAP, ['prompt' => 'Select availability', 'onchange' => 'this.form.submit()'])->label(false) ?>
                    <?php ActiveForm::end(); ?>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header bg-secondary text-white d-flex justify-content-between align-items-center">
        <h6 class="mb-0">Vehicle Assignments</h6>
        <div>
            <?= Html::a('Assign Vehicle', ['assign-vehicle', 'driverId' => $model->id], ['class' => 'btn btn-light btn-sm']) ?>
        </div>
    </div>
    <div class="card-body p-0">
        <?php if (empty($model->vehicleAssignments)): ?>
            <div class="p-3 text-center text-muted small">No vehicle assignments yet.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr><th>Vehicle Code</th><th>Plate</th><th>Type</th><th class="text-center">Status</th><th class="text-center">Assigned At</th><th class="text-center">Returned At</th><th class="text-end" style="width: 110px">Action</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($model->vehicleAssignments as $assignment): ?>
                        <tr>
                            <td><?= Html::encode($assignment->vehicle ? $assignment->vehicle->vehicle_code : '—') ?></td>
                            <td><?= Html::encode($assignment->vehicle ? $assignment->vehicle->plate_number : '—') ?></td>
                            <td><?= Html::encode($assignment->vehicle ? $assignment->vehicle->vehicle_type : '—') ?></td>
                            <td class="text-center">
                                <span class="badge bg-<?= $assignment->status === DriverVehicle::STATUS_ASSIGNED ? 'success' : 'secondary' ?>">
                                    <?= DriverVehicle::STATUS_MAP[$assignment->status] ?? $assignment->status ?>
                                </span>
                            </td>
                            <td class="text-center small"><?= Yii::$app->formatter->asDatetime($assignment->assigned_at) ?></td>
                            <td class="text-center small"><?= $assignment->returned_at ? Yii::$app->formatter->asDatetime($assignment->returned_at) : '—' ?></td>
                            <td class="text-end"></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
