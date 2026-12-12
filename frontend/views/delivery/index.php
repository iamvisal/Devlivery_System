<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var common\models\Delivery[] $active */
/** @var common\models\Delivery[] $history */

use yii\bootstrap5\Html;
use yii\helpers\Url;

$this->title = 'My deliveries';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h5 mb-0">My deliveries</h1>
    <a class="btn btn-sm btn-light" href="<?= Url::to(['/site/index']) ?>"><i class="bi bi-house-door"></i> Home</a>
</div>

<h2 class="h6 text-muted text-uppercase">Active (<?= count($active) ?>)</h2>
<?php if ($active === []): ?>
    <div class="card mb-4"><div class="card-body text-center text-muted py-4">No active deliveries.</div></div>
<?php endif; ?>
<?php foreach ($active as $delivery): ?>
    <a class="driver-delivery-card" href="<?= Url::to(['view', 'id' => $delivery->id]) ?>">
        <div class="d-flex justify-content-between align-items-start">
            <div>
                <div class="fw-semibold"><?= Html::encode($delivery->delivery_number) ?></div>
                <div class="small text-muted"><?= Html::encode($delivery->order?->order_number ?? '') ?></div>
            </div>
            <span class="badge text-bg-<?= Html::encode($delivery->getStatusBadge()) ?>"><?= Html::encode($delivery->getStatusLabel()) ?></span>
        </div>
        <?php $address = $delivery->order?->deliveryAddress; ?>
        <?php if ($address !== null): ?>
            <div class="small text-muted mt-2"><i class="bi bi-geo-alt"></i> <?= Html::encode($address->full_address) ?></div>
        <?php endif; ?>
    </a>
<?php endforeach; ?>

<h2 class="h6 text-muted text-uppercase mt-4">History</h2>
<div class="card">
    <div class="list-group list-group-flush">
        <?php if ($history === []): ?>
            <div class="list-group-item text-center text-muted py-4">No past deliveries.</div>
        <?php endif; ?>
        <?php foreach ($history as $delivery): ?>
            <a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center" href="<?= Url::to(['view', 'id' => $delivery->id]) ?>">
                <div>
                    <div class="fw-semibold small"><?= Html::encode($delivery->delivery_number) ?></div>
                    <div class="small text-muted"><?= Html::encode($delivery->order?->customer?->customer_name ?? '') ?></div>
                </div>
                <span class="badge text-bg-<?= Html::encode($delivery->getStatusBadge()) ?>"><?= Html::encode($delivery->getStatusLabel()) ?></span>
            </a>
        <?php endforeach; ?>
    </div>
</div>
