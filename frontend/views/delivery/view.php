<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var common\models\Delivery $model */
/** @var array $allowedStatuses */
/** @var bool $isActive */

use common\enums\DeliveryStatus;
use common\enums\ProofType;
use yii\bootstrap5\Html;
use yii\helpers\Url;

$this->title = 'Delivery ' . $model->delivery_number;

$order = $model->order;
$deliveryAddress = $order?->deliveryAddress;
$pickupAddress = $order?->pickupAddress;
$assignment = $model->activeAssignment;
$recipientPhone = $deliveryAddress?->recipient_phone ?: $order?->customer?->phone;
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <a class="btn btn-sm btn-light" href="<?= Url::to(['index']) ?>"><i class="bi bi-arrow-left"></i> Deliveries</a>
    <span class="badge text-bg-<?= Html::encode($model->getStatusBadge()) ?> fs-6"><?= Html::encode($model->getStatusLabel()) ?></span>
</div>

<div class="card mb-3">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-start">
            <div>
                <div class="detail-label">Delivery</div>
                <div class="h5 mb-1"><?= Html::encode($model->delivery_number) ?></div>
                <div class="small text-muted">Order <?= Html::encode($order?->order_number ?? '—') ?></div>
            </div>
            <?php if ($assignment !== null): ?>
                <div class="text-end small text-muted">
                    <i class="bi bi-truck"></i> <?= Html::encode($assignment->vehicle?->plate_number ?? 'Vehicle') ?>
                </div>
            <?php endif; ?>
        </div>
        <div class="row g-3 mt-1">
            <div class="col-6">
                <div class="detail-label">Scheduled</div>
                <div class="detail-value"><?= Html::encode($model->scheduled_at ? Yii::$app->formatter->asDatetime($model->scheduled_at) : '—') ?></div>
            </div>
            <div class="col-6">
                <div class="detail-label">Picked up</div>
                <div class="detail-value"><?= Html::encode($model->picked_up_at ? Yii::$app->formatter->asDatetime($model->picked_up_at) : '—') ?></div>
            </div>
        </div>
    </div>
</div>

<div class="card mb-3">
    <div class="card-header bg-white fw-semibold"><i class="bi bi-geo-alt text-primary"></i> Drop-off</div>
    <div class="card-body">
        <?php if ($deliveryAddress !== null): ?>
            <div class="detail-value"><?= nl2br(Html::encode($deliveryAddress->full_address)) ?></div>
            <div class="mt-2 small">
                <?php if ($deliveryAddress->recipient_name): ?><div><i class="bi bi-person"></i> <?= Html::encode($deliveryAddress->recipient_name) ?></div><?php endif; ?>
                <?php if ($recipientPhone): ?>
                    <div><a href="tel:<?= Html::encode($recipientPhone) ?>"><i class="bi bi-telephone"></i> <?= Html::encode($recipientPhone) ?></a></div>
                <?php endif; ?>
            </div>
            <?php if ($deliveryAddress->latitude && $deliveryAddress->longitude): ?>
                <a class="btn btn-outline-primary btn-sm mt-2"
                   target="_blank" rel="noopener"
                   href="https://www.google.com/maps/dir/?api=1&destination=<?= Html::encode($deliveryAddress->latitude . ',' . $deliveryAddress->longitude) ?>">
                    <i class="bi bi-signpost-split"></i> Open in Maps
                </a>
            <?php endif; ?>
        <?php else: ?>
            <span class="text-muted">No drop-off address recorded.</span>
        <?php endif; ?>
    </div>
</div>

<?php if ($pickupAddress !== null): ?>
    <div class="card mb-3">
        <div class="card-header bg-white fw-semibold"><i class="bi bi-box-arrow-up text-secondary"></i> Pickup</div>
        <div class="card-body">
            <div class="detail-value"><?= nl2br(Html::encode($pickupAddress->full_address)) ?></div>
            <?php if ($pickupAddress->recipient_name || $pickupAddress->recipient_phone): ?>
                <div class="small text-muted mt-1">
                    <?= Html::encode($pickupAddress->recipient_name) ?><?= $pickupAddress->recipient_phone ? ' · ' . Html::encode($pickupAddress->recipient_phone) : '' ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<?php if ($order !== null && $order->items !== []): ?>
    <div class="card mb-3">
        <div class="card-header bg-white fw-semibold"><i class="bi bi-list-check text-secondary"></i> Items</div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>Item</th><th class="text-end">Qty</th></tr></thead>
                <tbody>
                <?php foreach ($order->items as $item): ?>
                    <tr><td><?= Html::encode($item->item_name) ?></td><td class="text-end"><?= (int) $item->quantity ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php if ($model->remarks): ?>
    <div class="alert alert-light border small"><strong>Remarks:</strong> <?= nl2br(Html::encode($model->remarks)) ?></div>
<?php endif; ?>

<?php if ($allowedStatuses !== [] && $isActive): ?>
    <div class="card mb-3">
        <div class="card-header bg-white fw-semibold">Update status</div>
        <div class="card-body">
            <?= Html::beginForm(['status', 'id' => $model->id], 'post') ?>
            <div class="mb-2">
                <label class="form-label small text-muted">New status</label>
                <?= Html::dropDownList('new_status', null, $allowedStatuses, ['class' => 'form-select', 'prompt' => 'Select status', 'required' => true]) ?>
            </div>
            <div class="mb-2">
                <label class="form-label small text-muted">Remarks (optional)</label>
                <?= Html::textarea('remarks', '', ['class' => 'form-control', 'rows' => 2]) ?>
            </div>
            <div class="mb-3">
                <label class="form-label small text-muted">Failure reason (required only if marking as failed)</label>
                <?= Html::textInput('failure_reason', '', ['class' => 'form-control']) ?>
            </div>
            <button type="submit" class="btn btn-primary w-100 btn-lg">
                <i class="bi bi-check2-circle"></i> Save status
            </button>
            <?= Html::endForm() ?>
        </div>
    </div>
<?php endif; ?>

<div class="card mb-3">
    <div class="card-header bg-white fw-semibold"><i class="bi bi-camera text-secondary"></i> Proof of delivery</div>
    <div class="card-body">
        <?= Html::beginForm(['proof', 'id' => $model->id], 'post', ['enctype' => 'multipart/form-data']) ?>
        <div class="row g-2">
            <div class="col-6">
                <label class="form-label small text-muted">Type</label>
                <?= Html::dropDownList('proof_type', null, ProofType::labels(), ['class' => 'form-select form-select-sm']) ?>
            </div>
            <div class="col-6">
                <label class="form-label small text-muted">File</label>
                <input type="file" name="proof_file" class="form-control form-control-sm" accept="image/*,application/pdf" required>
            </div>
            <div class="col-6">
                <label class="form-label small text-muted">Recipient name</label>
                <input type="text" name="recipient_name" class="form-control form-control-sm">
            </div>
            <div class="col-6">
                <label class="form-label small text-muted">Recipient phone</label>
                <input type="text" name="recipient_phone" class="form-control form-control-sm">
            </div>
        </div>
        <button type="submit" class="btn btn-outline-primary w-100 mt-3"><i class="bi bi-upload"></i> Upload proof</button>
        <?= Html::endForm() ?>

        <?php if ($model->proofs !== []): ?>
            <hr>
            <div class="list-group list-group-flush">
                <?php foreach ($model->proofs as $proof): ?>
                    <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                        <div class="small">
                            <span class="badge text-bg-light border"><?= Html::encode($proof->getTypeLabel()) ?></span>
                            <div class="text-muted"><?= Html::encode(Yii::$app->formatter->asDatetime($proof->created_at)) ?></div>
                        </div>
                        <a class="btn btn-sm btn-outline-secondary" href="<?= Url::to(['download-proof', 'id' => $proof->id]) ?>" target="_blank">
                            <i class="bi bi-download"></i>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="card mb-3">
    <div class="card-header bg-white fw-semibold"><i class="bi bi-clock-history text-secondary"></i> Timeline</div>
    <div class="card-body">
        <?php if ($model->statusHistory === []): ?>
            <span class="text-muted small">No history yet.</span>
        <?php else: ?>
            <ul class="timeline mb-0">
                <?php foreach ($model->statusHistory as $history): ?>
                    <li>
                        <div class="d-flex justify-content-between">
                            <span class="fw-semibold small"><?= Html::encode(DeliveryStatus::labels()[$history->new_status] ?? $history->new_status) ?></span>
                            <span class="small text-muted"><?= Html::encode(Yii::$app->formatter->asDatetime($history->created_at)) ?></span>
                        </div>
                        <?php if ($history->remarks): ?><div class="small text-muted"><?= Html::encode($history->remarks) ?></div><?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</div>

<div class="card mb-4">
    <div class="card-body">
        <button type="button" class="btn btn-outline-success w-100" id="shareGpsButton" data-gps-url="<?= Url::to(['/gps/submit']) ?>">
            <i class="bi bi-geo-alt"></i> Share my current location
        </button>
        <div class="small text-muted text-center mt-2" id="gpsStatus">GPS is sent only when you tap the button.</div>
    </div>
</div>
