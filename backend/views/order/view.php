<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var common\models\Order $model */
/** @var array $allowedStatuses */

use common\enums\DeliveryStatus;
use common\enums\OrderStatus;
use common\enums\PaymentStatus;
use yii\bootstrap5\Html;
use yii\helpers\Url;

$canManage = Yii::$app->user->can('orders.manage');
$canStatus = Yii::$app->user->can('orders.status');
$canDeliveries = Yii::$app->user->can('deliveries.manage');
$editable = $canManage && $model->delivery === null && !in_array($model->status, OrderStatus::terminal(), true);
$canCreateDelivery = $canDeliveries && $model->delivery === null
    && in_array($model->status, [OrderStatus::CONFIRMED, OrderStatus::PROCESSING, OrderStatus::DISPATCHED], true);

$items = $model->items;
$itemCount = count($items);
$unitCount = 0;
$itemsSubtotal = 0.0;
foreach ($items as $item) {
    $unitCount += (int) $item->quantity;
    $itemsSubtotal += (float) $item->subtotal;
}
$money = static fn($value): string => '$' . number_format((float) $value, 2);
?>

<!-- Header: status, meta, actions -->
<div class="dms-order-head">
    <div class="dms-order-head-meta">
        <span class="badge text-bg-<?= Html::encode($model->getStatusBadge()) ?>"><?= Html::encode($model->getStatusLabel()) ?></span>
        <span class="dms-muted-text">
            Created <?= Html::encode(Yii::$app->formatter->asDatetime($model->created_at)) ?>
            by <?= Html::encode($model->creator?->getDisplayName() ?? '—') ?>
        </span>
    </div>
    <div class="d-flex gap-2">
        <?php if ($editable): ?>
            <a class="btn btn-outline-secondary" href="<?= Url::to(['update', 'id' => $model->id]) ?>"><i class="bi bi-pencil" aria-hidden="true"></i> Edit</a>
        <?php endif; ?>
        <?php if ($canCreateDelivery): ?>
            <a class="btn btn-primary" href="<?= Url::to(['/delivery/create', 'order_id' => $model->id]) ?>"><i class="bi bi-box-seam" aria-hidden="true"></i> Create delivery</a>
        <?php endif; ?>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-8 d-flex flex-column gap-3">

        <!-- Order summary + items -->
        <div class="card dms-panel">
            <div class="dms-panel-head">
                <h2 class="dms-panel-title">Order <?= Html::encode($model->order_number) ?></h2>
                <span class="dms-muted-text">Tracking <span class="copy-value"><?= Html::encode($model->tracking_number) ?></span></span>
            </div>

            <div class="card-body">
                <div class="dms-facts">
                    <div>
                        <div class="detail-label">Customer</div>
                        <div class="detail-value">
                            <?php if ($model->customer !== null): ?>
                                <a href="<?= Url::to(['/customer/view', 'id' => $model->customer_id]) ?>"><?= Html::encode($model->customer->customer_name) ?></a>
                            <?php else: ?>—<?php endif; ?>
                        </div>
                    </div>
                    <div>
                        <div class="detail-label">Payment method</div>
                        <div class="detail-value"><?= Html::encode($model->payment?->getMethodLabel() ?? '—') ?></div>
                    </div>
                    <div>
                        <div class="detail-label">Payment status</div>
                        <div class="detail-value">
                            <?php if ($model->payment !== null): ?>
                                <span class="badge text-bg-<?= Html::encode($model->payment->getStatusBadge()) ?>"><?= Html::encode($model->payment->getStatusLabel()) ?></span>
                            <?php else: ?>—<?php endif; ?>
                        </div>
                    </div>
                    <div class="dms-facts-wide">
                        <div class="detail-label">Notes</div>
                        <div class="detail-value"><?= nl2br(Html::encode($model->notes ?: '—')) ?></div>
                    </div>
                </div>
            </div>

            <div class="dms-items-bar">
                <span class="dms-section-label">Items</span>
                <span class="dms-muted-text"><?= $itemCount ?> <?= $itemCount === 1 ? 'line' : 'lines' ?> · <?= $unitCount ?> <?= $unitCount === 1 ? 'unit' : 'units' ?></span>
            </div>

            <?php if ($itemCount === 0): ?>
                <div class="dms-empty">
                    <i class="bi bi-inbox" aria-hidden="true"></i>
                    No items on this order.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover dms-table dms-items-table">
                        <thead>
                        <tr>
                            <th scope="col" class="dms-col-idx">#</th>
                            <th scope="col">Item</th>
                            <th scope="col" class="text-end">Qty</th>
                            <th scope="col" class="text-end">Unit price</th>
                            <th scope="col" class="text-end">Subtotal</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($items as $n => $item): ?>
                            <tr>
                                <td class="dms-col-idx"><?= $n + 1 ?></td>
                                <td class="dms-col-name"><?= Html::encode($item->item_name) ?></td>
                                <td class="text-end dms-num"><?= (int) $item->quantity ?></td>
                                <td class="text-end dms-num dms-muted-text"><?= $money($item->unit_price) ?></td>
                                <td class="text-end dms-num fw-semibold"><?= $money($item->subtotal) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <div class="dms-totals">
                <div class="dms-totals-list">
                    <div class="dms-totals-row"><span>Items subtotal</span><span class="dms-num"><?= $money($itemsSubtotal) ?></span></div>
                    <div class="dms-totals-row"><span>Delivery fee</span><span class="dms-num"><?= $money($model->delivery_fee) ?></span></div>
                    <div class="dms-totals-row is-grand"><span>Total</span><span class="dms-num"><?= $money($model->total_amount) ?></span></div>
                </div>
            </div>
        </div>

        <!-- Addresses -->
        <div class="row g-3">
            <div class="col-md-6">
                <div class="card dms-panel h-100">
                    <div class="dms-panel-head">
                        <h2 class="dms-panel-title"><i class="bi bi-box-arrow-up text-secondary" aria-hidden="true"></i> Pickup</h2>
                    </div>
                    <div class="card-body">
                        <?php $pickup = $model->pickupAddress; ?>
                        <?php if ($pickup === null): ?>
                            <p class="dms-muted-text mb-0">No pickup address.</p>
                        <?php else: ?>
                            <div class="detail-value"><?= nl2br(Html::encode($pickup->full_address)) ?></div>
                            <div class="dms-meta mt-1">
                                <?= Html::encode($pickup->recipient_name ?: '') ?>
                                <?= Html::encode($pickup->recipient_phone ? ' · ' . $pickup->recipient_phone : '') ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card dms-panel h-100">
                    <div class="dms-panel-head">
                        <h2 class="dms-panel-title"><i class="bi bi-geo-alt text-secondary" aria-hidden="true"></i> Delivery</h2>
                    </div>
                    <div class="card-body">
                        <?php $deliveryAddress = $model->deliveryAddress; ?>
                        <?php if ($deliveryAddress === null): ?>
                            <p class="dms-muted-text mb-0">No delivery address.</p>
                        <?php else: ?>
                            <div class="detail-value"><?= nl2br(Html::encode($deliveryAddress->full_address)) ?></div>
                            <div class="dms-meta mt-1">
                                <?= Html::encode($deliveryAddress->recipient_name ?: '') ?>
                                <?= Html::encode($deliveryAddress->recipient_phone ? ' · ' . $deliveryAddress->recipient_phone : '') ?>
                            </div>
                            <?php if ($deliveryAddress->latitude && $deliveryAddress->longitude): ?>
                                <div class="dms-meta mt-1"><i class="bi bi-crosshair" aria-hidden="true"></i> <span class="copy-value"><?= Html::encode($deliveryAddress->latitude . ', ' . $deliveryAddress->longitude) ?></span></div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4 d-flex flex-column gap-3">

        <!-- Delivery -->
        <div class="card dms-panel">
            <div class="dms-panel-head">
                <h2 class="dms-panel-title">Delivery</h2>
            </div>
            <div class="card-body">
                <?php if ($model->delivery === null): ?>
                    <div class="dms-empty py-2">
                        <i class="bi bi-truck" aria-hidden="true"></i>
                        No delivery created for this order yet.
                    </div>
                <?php else: ?>
                    <?php $delivery = $model->delivery; ?>
                    <?php $assignment = $delivery->activeAssignment; ?>
                    <div class="d-flex justify-content-between align-items-center gap-2">
                        <a class="dms-order-link" href="<?= Url::to(['/delivery/view', 'id' => $delivery->id]) ?>"><?= Html::encode($delivery->delivery_number) ?></a>
                        <span class="badge text-bg-<?= Html::encode($delivery->getStatusBadge()) ?>"><?= Html::encode($delivery->getStatusLabel()) ?></span>
                    </div>
                    <div class="mt-3">
                        <div class="detail-label">Driver</div>
                        <div class="detail-value"><?= Html::encode($assignment?->driver?->getDisplayName() ?? 'Unassigned') ?></div>
                        <div class="detail-label mt-2">Vehicle</div>
                        <div class="detail-value"><?= Html::encode($assignment?->vehicle?->plate_number ?? '—') ?></div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Change status -->
        <?php if ($canStatus && $allowedStatuses !== []): ?>
            <div class="card dms-panel">
                <div class="dms-panel-head">
                    <h2 class="dms-panel-title">Change status</h2>
                </div>
                <div class="card-body">
                    <?= Html::beginForm(['status', 'id' => $model->id], 'post') ?>
                    <div class="mb-3">
                        <label class="form-label" for="order-new-status">New status</label>
                        <?= Html::dropDownList('new_status', null, $allowedStatuses, ['class' => 'form-select', 'prompt' => 'Select new status', 'id' => 'order-new-status']) ?>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="order-remarks">Remarks <span class="fw-normal">(optional)</span></label>
                        <?= Html::textarea('remarks', '', ['class' => 'form-control', 'rows' => 2, 'id' => 'order-remarks']) ?>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Update status</button>
                    <?= Html::endForm() ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Status history -->
        <div class="card dms-panel">
            <div class="dms-panel-head">
                <h2 class="dms-panel-title">Status history</h2>
                <?php if ($model->statusHistory !== []): ?>
                    <span class="dms-panel-count"><?= count($model->statusHistory) ?></span>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <?php if ($model->statusHistory === []): ?>
                    <p class="dms-muted-text mb-0">No history recorded.</p>
                <?php else: ?>
                    <ul class="timeline mb-0">
                        <?php foreach ($model->statusHistory as $history): ?>
                            <li>
                                <div class="d-flex justify-content-between gap-2">
                                    <span class="fw-semibold"><?= Html::encode(OrderStatus::labels()[$history->new_status] ?? $history->new_status) ?></span>
                                    <span class="dms-activity-time text-nowrap"><?= Html::encode(Yii::$app->formatter->asDatetime($history->created_at)) ?></span>
                                </div>
                                <?php if ($history->remarks): ?>
                                    <div class="dms-meta"><?= Html::encode($history->remarks) ?></div>
                                <?php endif; ?>
                                <div class="dms-meta">by <?= Html::encode($history->changedBy?->getDisplayName() ?? 'system') ?></div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>