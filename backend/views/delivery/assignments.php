<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var common\models\Delivery[] $unassigned */
/** @var common\models\DeliveryAssignment[] $activeAssignments */
/** @var common\models\DriverVehicle[] $fleetPairs */

use yii\bootstrap5\Html;
use yii\helpers\ArrayHelper;
use yii\helpers\Url;

$pairOptions = ArrayHelper::map(
    $fleetPairs,
    static fn ($p) => $p->driver_id . ':' . $p->vehicle_id,
    static fn ($p) => ($p->driver?->getDisplayName() ?? 'Driver') . ' — ' . ($p->vehicle?->plate_number ?? 'Vehicle'),
);
$initial = static fn (?string $name): string => $name ? mb_strtoupper(mb_substr($name, 0, 1)) : '?';
?>

<!-- Board summary -->
<div class="dms-board-stats">
    <div class="dms-board-stat">
        <span class="dms-kpi-icon tone-warning"><i class="bi bi-hourglass-split" aria-hidden="true"></i></span>
        <div><div class="dms-kpi-label mb-1">Awaiting assignment</div><div class="dms-board-stat-value"><?= count($unassigned) ?></div></div>
    </div>
    <div class="dms-board-stat">
        <span class="dms-kpi-icon tone-primary"><i class="bi bi-truck" aria-hidden="true"></i></span>
        <div><div class="dms-kpi-label mb-1">Active assignments</div><div class="dms-board-stat-value"><?= count($activeAssignments) ?></div></div>
    </div>
    <div class="dms-board-stat">
        <span class="dms-kpi-icon tone-success"><i class="bi bi-people" aria-hidden="true"></i></span>
        <div><div class="dms-kpi-label mb-1">Available pairings</div><div class="dms-board-stat-value"><?= count($pairOptions) ?></div></div>
    </div>
</div>

<?php if ($pairOptions === [] && $unassigned !== []): ?>
    <div class="alert alert-warning d-flex align-items-center gap-2">
        <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
        <span class="flex-grow-1">No driver-vehicle pairing is available, so waiting deliveries can't be assigned yet.</span>
        <a class="btn btn-sm btn-light" href="<?= Url::to(['/fleet-assignment/index']) ?>">Open fleet</a>
    </div>
<?php endif; ?>

<div class="row g-3">

    <!-- Awaiting -->
    <div class="col-xl-6">
        <div class="card dms-panel h-100">
            <div class="dms-panel-head">
                <h2 class="dms-panel-title">
                    Awaiting assignment
                    <span class="dms-panel-count dms-count-warning"><?= count($unassigned) ?></span>
                </h2>
            </div>
            <?php if ($unassigned === []): ?>
                <div class="dms-empty">
                    <i class="bi bi-check2-circle" aria-hidden="true"></i>
                    No deliveries are waiting for a driver.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover dms-table dms-list-table" style="min-width:560px">
                        <thead>
                        <tr>
                            <th scope="col">Delivery</th>
                            <th scope="col">Customer</th>
                            <th scope="col">Assign to</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($unassigned as $delivery): ?>
                            <tr>
                                <td>
                                    <a href="<?= Url::to(['view', 'id' => $delivery->id]) ?>" class="dms-order-link"><?= Html::encode($delivery->delivery_number) ?></a>
                                    <div class="dms-meta"><?= Html::encode($delivery->order?->order_number ?? '') ?></div>
                                </td>
                                <td class="dms-col-customer"><?= Html::encode($delivery->order?->customer?->customer_name ?? '—') ?></td>
                                <td class="dms-col-assign">
                                    <?php if ($pairOptions === []): ?>
                                        <span class="dms-muted-text">No fleet pairing available.</span>
                                    <?php else: ?>
                                        <?= Html::beginForm(['assign', 'id' => $delivery->id], 'post', ['class' => 'dms-inline-assign']) ?>
                                        <?= Html::dropDownList('pair', null, $pairOptions, [
                                            'class' => 'form-select form-select-sm',
                                            'prompt' => 'Driver + vehicle',
                                            'aria-label' => 'Driver and vehicle for ' . $delivery->delivery_number,
                                        ]) ?>
                                        <?= Html::submitButton('Assign', ['class' => 'btn btn-sm btn-primary']) ?>
                                        <?= Html::endForm() ?>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Active -->
    <div class="col-xl-6">
        <div class="card dms-panel h-100">
            <div class="dms-panel-head">
                <h2 class="dms-panel-title">
                    Active assignments
                    <span class="dms-panel-count"><?= count($activeAssignments) ?></span>
                </h2>
            </div>
            <?php if ($activeAssignments === []): ?>
                <div class="dms-empty">
                    <i class="bi bi-truck" aria-hidden="true"></i>
                    No active assignments.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover dms-table dms-list-table" style="min-width:520px">
                        <thead>
                        <tr>
                            <th scope="col">Delivery</th>
                            <th scope="col">Driver</th>
                            <th scope="col">Vehicle</th>
                            <th scope="col"><span class="visually-hidden">Actions</span></th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($activeAssignments as $assignment): ?>
                            <?php $driverName = $assignment->driver?->getDisplayName(); ?>
                            <tr>
                                <td>
                                    <?php if ($assignment->delivery !== null): ?>
                                        <a href="<?= Url::to(['view', 'id' => $assignment->delivery_id]) ?>" class="dms-order-link"><?= Html::encode($assignment->delivery->delivery_number) ?></a>
                                    <?php else: ?>—<?php endif; ?>
                                    <div class="dms-meta"><?= Html::encode($assignment->delivery?->order?->order_number ?? '') ?></div>
                                </td>
                                <td>
                                    <?php if ($driverName === null): ?>—<?php else: ?>
                                        <span class="dms-person">
                                            <span class="dms-person-avatar"><?= Html::encode($initial($driverName)) ?></span>
                                            <span class="dms-person-name"><?= Html::encode($driverName) ?></span>
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($assignment->vehicle?->plate_number !== null): ?>
                                        <span class="dms-plate"><?= Html::encode($assignment->vehicle->plate_number) ?></span>
                                    <?php else: ?>—<?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <?php if ($assignment->delivery !== null): ?>
                                        <a class="btn btn-sm btn-light" href="<?= Url::to(['view', 'id' => $assignment->delivery_id]) ?>">Open</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>