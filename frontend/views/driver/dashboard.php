<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var common\models\Driver $driver */
/** @var common\models\Delivery[] $active */
/** @var common\models\Delivery[] $recent */

use common\models\Delivery;
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = Yii::t('app', 'My Jobs') . ' — ' . Html::encode($driver->driver_code);

$statusColor = static function (int $status): string {
    return match (true) {
        in_array($status, [Delivery::STATUS_ASSIGNED, Delivery::STATUS_ACCEPTED], true) => 'primary',
        in_array($status, [Delivery::STATUS_GOING_TO_PICKUP, Delivery::STATUS_PICKED_UP], true) => 'info',
        in_array($status, [Delivery::STATUS_IN_TRANSIT, Delivery::STATUS_ARRIVED], true) => 'warning',
        $status === Delivery::STATUS_DELIVERED => 'success',
        $status === Delivery::STATUS_FAILED => 'danger',
        $status === Delivery::STATUS_RETURNED => 'dark',
        $status === Delivery::STATUS_CANCELLED => 'light text-dark',
        default => 'secondary',
    };
};
?>
<div class="kd-mobile-frame" style="max-width: 100%; border: none; box-shadow: none; background: transparent;">
    <!-- Mobile Header -->
    <div class="kd-mobile-header">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <div class="d-flex align-items-center gap-2">
                <div class="rounded-circle bg-primary d-flex align-items-center justify-content-center fw-bold"
                     style="width: 38px; height: 38px; font-size: 0.9rem;">
                    <?= strtoupper(substr(Html::encode($driver->driver_code), 0, 1)) ?>
                </div>
                <div>
                    <div class="fw-semibold" style="font-size: 0.95rem;">
                        <?= Html::encode($driver->user?->profile?->full_name ?? $driver->driver_code) ?>
                    </div>
                    <div class="font-mono-tabular text-secondary" style="font-size: 0.74rem; color: #94A3B8 !important;">
                        <?= Html::encode($driver->license_number ?? '') ?> ·
                        <?php
                        $driverVehicle = \common\models\DriverVehicle::find()
                            ->where(['driver_id' => $driver->id])
                            ->one();
                        $vehicle = $driverVehicle !== null ? \common\models\Vehicle::findOne($driverVehicle->vehicle_id) : null;
                        ?>
                        <?= Html::encode($vehicle?->plate_number ?? '') ?>
                    </div>
                </div>
            </div>
            <div class="form-check form-switch m-0 d-flex align-items-center gap-2">
                <input class="form-check-input" type="checkbox" role="switch" id="driverOnlineSwitch"
                       checked onchange="kampuDriverToggleOnline(this.checked)"
                       style="width: 2.6em; height: 1.35em; cursor: pointer;">
                <label class="form-check-label small fw-semibold" for="driverOnlineSwitch"
                       id="driverOnlineLabel" style="color: #34D399;">
                    <?= Yii::t('app', 'Online') ?>
                </label>
            </div>
        </div>

        <!-- Driver Earnings & COD Summary -->
        <div class="row g-2 text-center">
            <div class="col-6">
                <div class="p-2 rounded" style="background: rgba(255,255,255,0.08);">
                    <div class="small" style="color: #94A3B8; font-size: 0.72rem;" data-i18n="driver_earnings">
                        <?= Yii::t('app', "Today's earnings") ?>
                    </div>
                    <div class="fw-bold font-mono-tabular" id="driverEarningsVal">$0.00</div>
                </div>
            </div>
            <div class="col-6">
                <div class="p-2 rounded" style="background: rgba(255,255,255,0.08);">
                    <div class="small" style="color: #94A3B8; font-size: 0.72rem;" data-i18n="driver_cod">
                        <?= Yii::t('app', 'COD cash in hand') ?>
                    </div>
                    <div class="fw-bold font-mono-tabular text-warning" id="driverCodVal">$0.00</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Mobile Body -->
    <div class="p-3" id="driverJobContainer">
        <?php $gpsActive = $active !== []; ?>
        <?php $gpsTitle = 'Live GPS'; ?>
        <?php require __DIR__ . '/_gps.php'; ?>

        <?php if ($active === []): ?>
            <div class="kd-panel p-4 text-center">
                <div style="font-size: 2rem">&#128236;</div>
                <div class="fw-semibold mt-2"><?= Yii::t('app', 'No active jobs') ?></div>
                <p class="small text-muted mb-3">
                    <?= Yii::t('app', 'New dispatches will appear here. Open Admin Dispatch to assign a job.') ?>
                </p>
            </div>
        <?php endif; ?>

        <?php foreach ($active as $delivery): ?>
            <?php $status = (int) $delivery->status; ?>
            <div class="kd-panel p-3 mb-3">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="small fw-semibold text-muted"><?= Yii::t('app', 'Active Job') ?></span>
                    <span class="badge text-bg-<?= $statusColor($status) ?> fs-6">
                        <?= Html::encode(Delivery::STATUS_MAP[$status] ?? '?') ?>
                    </span>
                </div>

                <div class="d-flex justify-content-between align-items-start pb-2 mb-2 border-bottom">
                    <div>
                        <div class="font-mono-tabular fw-bold fs-6"><?= Html::encode($delivery->delivery_code) ?></div>
                        <div class="small text-muted">
                            <?= Html::encode($delivery->order?->customer?->name ?? '') ?>
                        </div>
                    </div>
                    <div class="text-end">
                        <?php
                        $payment = $delivery->payment;
                        $paymentMethod = $payment !== null ? $payment->payment_method : 'cod';
                        $paymentAmount = $payment !== null ? (float) $payment->amount : (float) ($delivery->fee ?? 0);
                        ?>
                        <?php if ($paymentMethod === 'cod'): ?>
                            <div class="small text-muted"><?= Yii::t('app', 'Collect COD') ?></div>
                            <div class="font-mono-tabular fw-bold text-danger">
                                <?= number_format($paymentAmount, 2) ?> <?= Html::encode($delivery->currency ?? 'USD') ?>
                            </div>
                        <?php else: ?>
                            <span class="kd-badge kd-badge-delivered">
                                <?= Yii::t('app', 'Paid') ?> via <?= Html::encode(ucfirst($paymentMethod)) ?>
                            </span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="mb-2 p-2 rounded border" style="background: var(--kd-canvas);">
                    <div class="small text-muted"><i class="bi bi-record-circle text-primary me-1"></i><?= Yii::t('app', 'Pickup') ?></div>
                    <div class="fw-semibold small">
                        <?php
                        $pickup = \common\models\OrderAddress::find()
                            ->where(['order_id' => $delivery->order_id, 'address_type' => \common\models\OrderAddress::TYPE_PICKUP])
                            ->one();
                        ?>
                        <?= Html::encode($pickup?->address_text ?? '—') ?>
                    </div>
                </div>

                <div class="mb-3 p-2 rounded border" style="background: var(--kd-canvas);">
                    <div class="small text-muted"><i class="bi bi-geo-alt-fill text-danger me-1"></i><?= Yii::t('app', 'Dropoff') ?></div>
                    <div class="fw-semibold small">
                        <?php
                        $dropoff = \common\models\OrderAddress::find()
                            ->where(['order_id' => $delivery->order_id, 'address_type' => \common\models\OrderAddress::TYPE_DELIVERY])
                            ->one();
                        ?>
                        <?= Html::encode($dropoff?->address_text ?? '—') ?>
                    </div>
                    <div class="small text-muted font-mono-tabular mt-1">
                        <?= Html::encode($delivery->order?->customer?->phone ?? '') ?>
                    </div>
                </div>

                <div class="d-flex gap-2 mb-3">
                    <button class="btn btn-sm btn-default-waybill flex-fill"
                            onclick="kampu.toast('<?= Yii::t('app', 'Calling') ?> ...')">
                        <i class="bi bi-telephone me-1"></i><?= Yii::t('app', 'Call') ?>
                    </button>
                    <button class="btn btn-sm btn-default-waybill flex-fill"
                            onclick="kampu.toast('<?= Yii::t('app', 'Opening navigation') ?>...')">
                        <i class="bi bi-compass me-1"></i><?= Yii::t('app', 'Navigate') ?>
                    </button>
                </div>

                <!-- Primary Lifecycle Stepper Action -->
                <?php if ($status === Delivery::STATUS_ASSIGNED): ?>
                    <?php \yii\bootstrap5\ActiveForm::begin(['method' => 'post', 'action' => Url::toRoute(['driver/accept', 'id' => $delivery->id])]); ?>
                    <button class="btn btn-success w-100 py-2 fw-semibold mb-2 job-btn" type="submit">
                        &#10003; <?= Yii::t('app', 'Accept this job') ?> <i class="bi bi-arrow-right ms-1"></i>
                    </button>
                    <?php \yii\bootstrap5\ActiveForm::end(); ?>
                <?php elseif ($status === Delivery::STATUS_ACCEPTED): ?>
                    <?php \yii\bootstrap5\ActiveForm::begin(['method' => 'post', 'action' => Url::toRoute(['driver/status', 'id' => $delivery->id, 'to' => Delivery::STATUS_GOING_TO_PICKUP])]); ?>
                    <button class="btn btn-primary w-100 py-2 fw-semibold mb-2 job-btn" type="submit">
                        &#128708; <?= Yii::t('app', 'Heading to pickup') ?> <i class="bi bi-arrow-right ms-1"></i>
                    </button>
                    <?php \yii\bootstrap5\ActiveForm::end(); ?>
                <?php elseif ($status === Delivery::STATUS_GOING_TO_PICKUP): ?>
                    <?php \yii\bootstrap5\ActiveForm::begin(['method' => 'post', 'action' => Url::toRoute(['driver/status', 'id' => $delivery->id, 'to' => Delivery::STATUS_PICKED_UP])]); ?>
                    <button class="btn btn-primary w-100 py-2 fw-semibold mb-2 job-btn" type="submit">
                        &#128230; <?= Yii::t('app', 'Mark picked up') ?> <i class="bi bi-arrow-right ms-1"></i>
                    </button>
                    <?php \yii\bootstrap5\ActiveForm::end(); ?>
                <?php elseif ($status === Delivery::STATUS_PICKED_UP): ?>
                    <?php \yii\bootstrap5\ActiveForm::begin(['method' => 'post', 'action' => Url::toRoute(['driver/status', 'id' => $delivery->id, 'to' => Delivery::STATUS_IN_TRANSIT])]); ?>
                    <button class="btn btn-primary w-100 py-2 fw-semibold mb-2 job-btn" type="submit">
                        &#128661; <?= Yii::t('app', 'Start transit') ?> <i class="bi bi-arrow-right ms-1"></i>
                    </button>
                    <?php \yii\bootstrap5\ActiveForm::end(); ?>
                <?php elseif ($status === Delivery::STATUS_IN_TRANSIT): ?>
                    <?php \yii\bootstrap5\ActiveForm::begin(['method' => 'post', 'action' => Url::toRoute(['driver/status', 'id' => $delivery->id, 'to' => Delivery::STATUS_ARRIVED])]); ?>
                    <button class="btn btn-primary w-100 py-2 fw-semibold mb-2 job-btn" type="submit">
                        &#128205; <?= Yii::t('app', 'Arrived at customer') ?> <i class="bi bi-arrow-right ms-1"></i>
                    </button>
                    <?php \yii\bootstrap5\ActiveForm::end(); ?>
                <?php elseif ($status === Delivery::STATUS_ARRIVED): ?>
                    <a class="btn btn-success w-100 py-2 fw-semibold mb-2 job-btn"
                       href="<?= Url::toRoute(['driver/proof', 'id' => $delivery->id]) ?>">
                        &#128247; <?= Yii::t('app', 'Complete delivery') ?> <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                    <a class="btn btn-outline-danger w-100 job-btn mb-3"
                       href="<?= Url::toRoute(['driver/attempt', 'id' => $delivery->id]) ?>">
                        <?= Yii::t('app', 'Report failed attempt') ?>
                    </a>
                <?php endif; ?>
                <button class="btn btn-sm btn-outline-danger w-100"
                        onclick="kampu.toast('<?= Yii::t('app', 'Failed attempt logged') ?>.')">
                    <?= Yii::t('app', 'Report failed attempt') ?>
                </button>
            </div>
        <?php endforeach; ?>

        <?php if ($recent !== []): ?>
            <h2 class="h6 fw-bold text-muted text-uppercase mt-4 mb-2"><?= Yii::t('app', 'Recently finished') ?></h2>
            <?php foreach ($recent as $delivery): ?>
                <?php $status = (int) $delivery->status; ?>
                <div class="border rounded-3 d-flex align-items-center gap-2 p-3 mb-2">
                    <span class="flex-grow-1 small">
                        <?= Html::encode($delivery->delivery_code) ?>
                        <span class="badge bg-<?= $statusColor($status) ?> ms-1">
                            <?= Html::encode(Delivery::STATUS_MAP[$status] ?? '?') ?>
                        </span>
                    </span>
                    <a class="btn btn-sm btn-outline-secondary" href="<?= Url::toRoute(['driver/job', 'id' => $delivery->id]) ?>">
                        <?= Yii::t('app', 'View') ?>
                    </a>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<style>
    .job-btn { min-height: 56px; font-size: 1.05rem; }
</style>

<script>
/* Driver dashboard JS — online toggle (local UI only; backend endpoint wired in a later step). */
(function () {
    window.kampuDriverToggleOnline = function (isOnline) {
        const label = document.getElementById('driverOnlineLabel');
        label.textContent = isOnline ? '<?= Yii::t('app', 'Online') ?>' : '<?= Yii::t('app', 'Offline') ?>';
        label.style.color = isOnline ? '#34D399' : '#94A3B8';
        kampu.toast('Driver availability set to ' + (isOnline ? 'online' : 'offline') + '.');
    };
})();
</script>
