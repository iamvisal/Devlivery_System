<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var common\models\DriverVehicle[] $active */
/** @var common\models\Driver[] $availableDrivers */
/** @var common\models\Vehicle[] $availableVehicles */

use yii\bootstrap5\Html;
use yii\helpers\Url;

$canAssign = Yii::$app->user->can('fleet.assign');
?>
<div class="row g-3">
    <?php if ($canAssign): ?>
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header bg-white fw-semibold">Assign a vehicle</div>
                <div class="card-body">
                    <?php if ($availableDrivers === [] || $availableVehicles === []): ?>
                        <p class="text-muted small">All drivers are assigned, all vehicles are in use, or there is no available driver/vehicle to pair.</p>
                    <?php endif; ?>
                    <?= Html::beginForm(['assign'], 'post') ?>
                    <div class="mb-3">
                        <label class="form-label small text-muted">Driver</label>
                        <?= Html::dropDownList('driver_id', null, \yii\helpers\ArrayHelper::map($availableDrivers, 'id', static fn ($d) => $d->getDisplayName() . ' (' . $d->license_number . ')'), [
                            'class' => 'form-select',
                            'prompt' => 'Select driver',
                        ]) ?>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small text-muted">Vehicle</label>
                        <?= Html::dropDownList('vehicle_id', null, \yii\helpers\ArrayHelper::map($availableVehicles, 'id', static fn ($v) => $v->plate_number . ' — ' . $v->vehicle_type), [
                            'class' => 'form-select',
                            'prompt' => 'Select vehicle',
                        ]) ?>
                    </div>
                    <?= Html::submitButton('<i class="bi bi-link-45deg"></i> Assign', ['class' => 'btn btn-primary w-100', 'encode' => false]) ?>
                    <?= Html::endForm() ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div class="col-lg-<?= $canAssign ? '8' : '12' ?>">
        <div class="card">
            <div class="card-header bg-white fw-semibold">Active assignments</div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr><th>Driver</th><th>Vehicle</th><th>Since</th><th></th></tr></thead>
                    <tbody>
                    <?php if ($active === []): ?>
                        <tr><td colspan="4" class="text-center text-muted py-4">No active driver-vehicle assignments.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($active as $row): ?>
                        <tr>
                            <td>
                                <a href="<?= Url::to(['/driver/view', 'id' => $row->driver_id]) ?>" class="fw-semibold text-decoration-none">
                                    <?= Html::encode($row->driver?->getDisplayName() ?? ('Driver #' . $row->driver_id)) ?>
                                </a>
                                <div class="small text-muted"><?= Html::encode($row->driver?->license_number ?? '') ?></div>
                            </td>
                            <td>
                                <a href="<?= Url::to(['/vehicle/view', 'id' => $row->vehicle_id]) ?>" class="text-decoration-none">
                                    <?= Html::encode($row->vehicle?->plate_number ?? ('Vehicle #' . $row->vehicle_id)) ?>
                                </a>
                                <div class="small text-muted"><?= Html::encode($row->vehicle?->vehicle_type ?? '') ?></div>
                            </td>
                            <td class="small text-muted"><?= Html::encode(Yii::$app->formatter->asDatetime($row->assigned_at)) ?></td>
                            <td class="text-end">
                                <?php if ($canAssign): ?>
                                    <?= Html::beginForm(['unassign', 'id' => $row->id], 'post', ['class' => 'd-inline']) ?>
                                    <?= Html::submitButton('Unassign', ['class' => 'btn btn-sm btn-outline-danger', 'data-confirm' => 'Unassign this vehicle from the driver?']) ?>
                                    <?= Html::endForm() ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card mt-3">
            <div class="card-header bg-white fw-semibold">Availability snapshot</div>
            <div class="card-body d-flex flex-wrap gap-3">
                <div><span class="badge text-bg-success"><?= count($availableDrivers) ?></span> drivers available</div>
                <div><span class="badge text-bg-info"><?= count($availableVehicles) ?></span> vehicles available</div>
                <div><span class="badge text-bg-secondary"><?= count($active) ?></span> active pairings</div>
            </div>
        </div>
    </div>
</div>
