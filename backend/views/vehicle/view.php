<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var common\models\Vehicle $model */
/** @var common\models\DriverVehicle|null $active */

use common\enums\VehicleStatus;
use yii\bootstrap5\Html;
use yii\helpers\Url;

$canManage = Yii::$app->user->can('vehicles.manage');
$fmt = Yii::$app->formatter;

// Same status → badge mapping as the Vehicles list.
$badge = static fn (string $status): string => match ($status) {
    VehicleStatus::AVAILABLE => 'success',
    VehicleStatus::IN_USE => 'info',
    VehicleStatus::MAINTENANCE => 'warning',
    VehicleStatus::INACTIVE => 'secondary',
    default => 'secondary',
};
$statusLabel = VehicleStatus::labels()[$model->status] ?? $model->status;

$t = mb_strtolower((string) $model->vehicle_type);
$typeIcon = match (true) {
    str_contains($t, 'motor') || str_contains($t, 'bike') || str_contains($t, 'scooter') => 'bi-bicycle',
    str_contains($t, 'truck') || str_contains($t, 'lorry') => 'bi-truck-front',
    str_contains($t, 'van') => 'bi-truck',
    str_contains($t, 'car') || str_contains($t, 'sedan') || str_contains($t, 'pickup') => 'bi-car-front',
    default => 'bi-truck',
};

$driver = $active?->driver;
$driverName = $driver !== null ? (string) $driver->getDisplayName() : null;
?>

<!-- Header -->
<div class="dms-order-head">
    <div class="dms-order-head-meta">
        <span class="badge text-bg-<?= $badge($model->status) ?>"><?= Html::encode($statusLabel) ?></span>
        <span class="dms-muted-text">Added <?= Html::encode($fmt->asDate($model->created_at)) ?></span>
    </div>
    <div class="d-flex gap-2">
        <?php if ($canManage): ?>
            <a class="btn btn-outline-secondary" href="<?= Url::to(['update', 'id' => $model->id]) ?>"><i class="bi bi-pencil" aria-hidden="true"></i> Edit</a>
        <?php endif; ?>
    </div>
</div>

<div class="row g-3">

    <!-- Vehicle -->
    <div class="col-lg-7">
        <div class="card dms-panel h-100">
            <div class="dms-vehicle-hero">
                <span class="dms-vehicle-hero-icon"><i class="bi <?= $typeIcon ?>" aria-hidden="true"></i></span>
                <div class="min-w-0">
                    <div class="dms-plate dms-plate-lg"><?= Html::encode($model->plate_number) ?></div>
                    <div class="dms-meta mt-1">
                        <?= Html::encode($model->vehicle_type ?: 'Vehicle') ?>
                        <?php if ($model->model): ?><span class="dms-meta-separator">·</span><?= Html::encode($model->model) ?><?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="card-body border-top">
                <div class="dms-facts dms-facts-2">
                    <div>
                        <div class="detail-label">Type</div>
                        <div class="detail-value"><?= Html::encode($model->vehicle_type ?: '—') ?></div>
                    </div>
                    <div>
                        <div class="detail-label">Model</div>
                        <div class="detail-value"><?= Html::encode($model->model ?: '—') ?></div>
                    </div>
                    <div>
                        <div class="detail-label">Status</div>
                        <div class="detail-value"><span class="badge text-bg-<?= $badge($model->status) ?>"><?= Html::encode($statusLabel) ?></span></div>
                    </div>
                    <div>
                        <div class="detail-label">Created</div>
                        <div class="detail-value">
                            <?= Html::encode($fmt->asDate($model->created_at)) ?>
                            <div class="dms-meta"><?= Html::encode($fmt->asTime($model->created_at, 'short')) ?></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Current driver -->
    <div class="col-lg-5">
        <div class="card dms-panel h-100">
            <div class="dms-panel-head">
                <h2 class="dms-panel-title">Current driver</h2>
                <?php if ($driver !== null): ?>
                    <a class="dms-panel-link" href="<?= Url::to(['/driver/view', 'id' => $active->driver_id]) ?>">Open driver <i class="bi bi-chevron-right" aria-hidden="true"></i></a>
                <?php endif; ?>
            </div>

            <?php if ($driver !== null): ?>
                <div class="dms-profile-hero">
                    <span class="dms-profile-avatar"><?= Html::encode(mb_strtoupper(mb_substr($driverName, 0, 1))) ?></span>
                    <div class="min-w-0">
                        <div class="dms-profile-name"><?= Html::encode($driverName) ?></div>
                        <div class="dms-meta">Assigned driver</div>
                    </div>
                </div>
                <div class="card-body border-top">
                    <div class="detail-label">Assigned since</div>
                    <div class="detail-value">
                        <?= Html::encode($fmt->asDate($active->assigned_at)) ?>
                        <div class="dms-meta"><?= Html::encode($fmt->asTime($active->assigned_at, 'short')) ?> · <?= Html::encode($fmt->asRelativeTime($active->assigned_at)) ?></div>
                    </div>
                </div>
            <?php else: ?>
                <div class="dms-empty">
                    <i class="bi bi-person-dash" aria-hidden="true"></i>
                    This vehicle is not currently assigned to a driver.
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
