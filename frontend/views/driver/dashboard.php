<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var common\models\Driver $driver */
/** @var common\models\Delivery[] $active */
/** @var common\models\Delivery[] $recent */

use common\models\Delivery;
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'Driver dashboard';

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
<style>
    .driver-wrap { max-width: 540px; margin: 0 auto; }
    .job-card { border: 1px solid var(--bs-border-color); border-radius: .9rem; margin-bottom: 1rem; }
    .job-card .card-header { min-height: 56px; }
    .job-btn { min-height: 56px; font-size: 1.05rem; }
    .stat-num { font-size: 1.5rem; font-weight: 700; line-height: 1; }
</style>
<?php if (Yii::$app->session->hasFlash('success')): ?>
    <div class="alert alert-success alert-dismissible fade show driver-wrap" role="alert">
        <?= Html::encode(Yii::$app->session->getFlash('success')) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>
<?php if (Yii::$app->session->hasFlash('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show driver-wrap" role="alert">
        <?= Html::encode(Yii::$app->session->getFlash('error')) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php $gpsActive = $active !== []; ?>
<?php $gpsTitle = 'Live GPS'; ?>
<?php require __DIR__ . '/_gps.php'; ?>

<div class="driver-wrap">
    <h1 class="h4 fw-bold mb-1">Driver — <?= Html::encode($driver->driver_code) ?></h1>
    <p class="text-muted mb-4 small"><?= Html::encode($driver->license_number ?? '') ?></p>

    <div class="row g-2 mb-4">
        <div class="col-6">
            <div class="border rounded-3 p-3 text-center">
                <div class="stat-num text-primary"><?= count($active) ?></div>
                <div class="text-muted small">Active jobs</div>
            </div>
        </div>
        <div class="col-6">
            <div class="border rounded-3 p-3 text-center">
                <div class="stat-num text-success"><?= count($recent) ?></div>
                <div class="text-muted small">Recently finished</div>
            </div>
        </div>
    </div>

    <h2 class="h6 fw-bold text-muted text-uppercase mb-2">Your jobs</h2>

    <?php if ($active === []): ?>
        <div class="border rounded-3 p-5 text-center text-muted mb-4">
            <div style="font-size: 2rem">&#128236;</div>
            <p class="mb-0 mt-2">No active jobs right now. New dispatches will appear here.</p>
        </div>
    <?php endif; ?>

    <?php foreach ($active as $delivery): ?>
        <?php $status = (int) $delivery->status; ?>
        <div class="job-card">
            <div class="card-header d-flex align-items-center gap-2 p-3">
                <span class="fw-bold flex-grow-1"><?= Html::encode($delivery->delivery_code) ?></span>
                <span class="badge bg-<?= $statusColor($status) ?>"><?= Html::encode(Delivery::STATUS_MAP[$status] ?? '?') ?></span>
            </div>
            <div class="card-body p-3">
                <div class="small text-muted mb-1">
                    <?= Html::encode($delivery->order?->order_number ?? '') ?>
                    &middot; <?= Html::encode($delivery->order?->customer?->name ?? '') ?>
                </div>
                <div class="small mb-2">
                    Fee: <span class="fw-bold"><?= number_format((float) $delivery->fee, 2) ?> <?= Html::encode($delivery->currency) ?></span>
                </div>
                <a class="btn btn-primary job-btn w-100" href="<?= Url::toRoute('driver/job', ['id' => $delivery->id]) ?>">
                    Open job &rarr;
                </a>
            </div>
        </div>
    <?php endforeach; ?>

    <?php if ($recent !== []): ?>
        <h2 class="h6 fw-bold text-muted text-uppercase mt-4 mb-2">Recent</h2>
        <?php foreach ($recent as $delivery): ?>
            <?php $status = (int) $delivery->status; ?>
            <div class="border rounded-3 d-flex align-items-center gap-2 p-3 mb-2">
                <span class="flex-grow-1 small">
                    <?= Html::encode($delivery->delivery_code) ?>
                    <span class="badge bg-<?= $statusColor($status) ?> ms-1"><?= Html::encode(Delivery::STATUS_MAP[$status] ?? '?') ?></span>
                </span>
                <a class="btn btn-sm btn-outline-secondary" href="<?= Url::toRoute('driver/job', ['id' => $delivery->id]) ?>">View</a>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
