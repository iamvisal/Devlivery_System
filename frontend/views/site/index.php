<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var common\models\Driver $driver */
/** @var common\models\Delivery[] $active */
/** @var common\models\Delivery[] $history */
/** @var array $stats */

use common\enums\DriverAvailability;
use yii\bootstrap5\Html;
use yii\helpers\Url;

$this->title = 'My deliveries';

$availabilityBadge = static fn (string $status): string => match ($status) {
    DriverAvailability::AVAILABLE => 'success',
    DriverAvailability::ON_DELIVERY => 'info',
    default => 'secondary',
};
?>
<div class="driver-hero mb-3">
    <div>
        <div class="small text-muted">Signed in as</div>
        <div class="h4 mb-1"><?= Html::encode($driver->getDisplayName()) ?></div>
        <span class="badge text-bg-<?= $availabilityBadge($driver->availability_status) ?>">
            <?= Html::encode(DriverAvailability::labels()[$driver->availability_status] ?? $driver->availability_status) ?>
        </span>
    </div>
    <div class="driver-stats">
        <div class="driver-stat"><span class="driver-stat-value"><?= (int) $stats['active'] ?></span><span class="driver-stat-label">Active</span></div>
        <div class="driver-stat"><span class="driver-stat-value"><?= (int) $stats['delivered'] ?></span><span class="driver-stat-label">Delivered</span></div>
        <div class="driver-stat"><span class="driver-stat-value"><?= (int) $stats['failed'] ?></span><span class="driver-stat-label">Failed</span></div>
    </div>
</div>

<div class="d-flex justify-content-between align-items-center mb-2">
    <h2 class="h5 mb-0">Active deliveries</h2>
    <a class="btn btn-sm btn-outline-primary" href="<?= Url::to(['/delivery/index']) ?>">All deliveries</a>
</div>

<?php if ($active === []): ?>
    <div class="card mb-4"><div class="card-body text-center text-muted py-4">
        <i class="bi bi-inbox fs-2 d-block mb-2"></i>
        You have no active deliveries right now.
    </div></div>
<?php endif; ?>

<?php foreach ($active as $delivery): ?>
    <a class="driver-delivery-card" href="<?= Url::to(['/delivery/view', 'id' => $delivery->id]) ?>">
        <div class="d-flex justify-content-between align-items-start">
            <div>
                <div class="fw-semibold"><?= Html::encode($delivery->delivery_number) ?></div>
                <div class="small text-muted"><?= Html::encode($delivery->order?->order_number ?? '') ?> · <?= Html::encode($delivery->order?->customer?->customer_name ?? '') ?></div>
            </div>
            <span class="badge text-bg-<?= Html::encode($delivery->getStatusBadge()) ?>"><?= Html::encode($delivery->getStatusLabel()) ?></span>
        </div>
        <?php $address = $delivery->order?->deliveryAddress; ?>
        <?php if ($address !== null): ?>
            <div class="small text-muted mt-2"><i class="bi bi-geo-alt"></i> <?= Html::encode($address->full_address) ?></div>
        <?php endif; ?>
        <div class="text-primary small mt-2 fw-semibold">Open delivery <i class="bi bi-arrow-right"></i></div>
    </a>
<?php endforeach; ?>

<div class="d-flex justify-content-between align-items-center mb-2 mt-4">
    <h2 class="h5 mb-0">Recent history</h2>
</div>
<div class="card">
    <div class="list-group list-group-flush">
        <?php if ($history === []): ?>
            <div class="list-group-item text-center text-muted py-4">No completed deliveries yet.</div>
        <?php endif; ?>
        <?php foreach ($history as $delivery): ?>
            <a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center" href="<?= Url::to(['/delivery/view', 'id' => $delivery->id]) ?>">
                <div>
                    <div class="fw-semibold small"><?= Html::encode($delivery->delivery_number) ?></div>
                    <div class="small text-muted"><?= Html::encode($delivery->order?->customer?->customer_name ?? '') ?> · <?= Html::encode($delivery->delivered_at ? Yii::$app->formatter->asDatetime($delivery->delivered_at) : Yii::$app->formatter->asDatetime($delivery->updated_at)) ?></div>
                </div>
                <span class="badge text-bg-<?= Html::encode($delivery->getStatusBadge()) ?>"><?= Html::encode($delivery->getStatusLabel()) ?></span>
            </a>
        <?php endforeach; ?>
    </div>
</div>
