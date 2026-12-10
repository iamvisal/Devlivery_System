<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var array $queue */
/** @var array $drivers */
/** @var ?common\models\Delivery $selected */
/** @var common\models\Vehicle[] $vehicles */

use common\models\Delivery;
use common\models\DeliveryAssignment;
use common\models\DeliveryStatusHistory;
use common\models\Driver;
use common\models\OrderAddress;
use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;
use yii\helpers\Url;

/** @var array $sel */
$sel = [
    'delivery' => $selected,
    'order' => $selected !== null ? $selected->order : null,
    'addresses' => [],
    'history' => [],
    'activeDriver' => null,
];
if ($selected !== null) {
    $sel['order'] = $selected->order;
    $sel['addresses'] = OrderAddress::find()->where(['order_id' => $selected->order_id])->all();
    $sel['history'] = DeliveryStatusHistory::find()
        ->where(['delivery_id' => $selected->id])
        ->orderBy(['id' => SORT_DESC])
        ->limit(8)
        ->all();
    $sel['activeDriver'] = DeliveryAssignment::find()
        ->where(['delivery_id' => $selected->id, 'status' => DeliveryAssignment::STATUS_ACTIVE])
        ->one();
}

$statusColor = function (int $status): string {
    return match (true) {
        in_array($status, [Delivery::STATUS_PENDING, Delivery::STATUS_CONFIRMED], true) => 'secondary',
        in_array($status, [Delivery::STATUS_READY_FOR_DISPATCH], true) => 'info',
        in_array($status, [Delivery::STATUS_ASSIGNED, Delivery::STATUS_ACCEPTED], true) => 'primary',
        in_array($status, [Delivery::STATUS_GOING_TO_PICKUP, Delivery::STATUS_PICKED_UP, Delivery::STATUS_IN_TRANSIT, Delivery::STATUS_ARRIVED], true) => 'warning',
        $status === Delivery::STATUS_DELIVERED => 'success',
        $status === Delivery::STATUS_FAILED => 'danger',
        $status === Delivery::STATUS_RETURNED => 'dark',
        $status === Delivery::STATUS_CANCELLED => 'light',
        default => 'secondary',
    };
};

$this->title = 'Dispatch center';
?>
<Alert widget='options' />
<?php if (Yii::$app->session->hasFlash('success')): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <?= Html::encode(Yii::$app->session->getFlash('success')) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>
<?php if (Yii::$app->session->hasFlash('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?= Html::encode(Yii::$app->session->getFlash('error')) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<h1 class="h3 fw-bold mb-4">Dispatch Center</h1>

<div class="row g-4">
    <!-- Panel 1: pending delivery queue -->
    <div class="col-12 col-lg-5">
        <div class="card h-100">
            <div class="card-header bg-white fw-bold">
                Delivery queue <span class="badge bg-secondary"><?= count($queue) ?> active</span>
            </div>
            <div class="card-body p-0">
                <?php if ($queue === []): ?>
                    <p class="text-muted text-center py-5 mb-0">No active deliveries. Confirm an order to create one.</p>
                <?php endif; ?>
                <?php foreach ($queue as $row): ?>
                    <?php
                    /** @var array $o */
                    $o = $row['order'] ?? [];
                    $status = (int) $row['status'];
                    ?>
                    <div class="d-flex align-items-center gap-2 p-3 border-bottom <?= $selected !== null && $selected->id == $row['id'] ? 'bg-primary bg-opacity-10' : '' ?>">
                        <div class="flex-grow-1">
                            <div class="fw-bold">
                                <?= Html::encode($row['delivery_code'] ?? '') ?>
                                <span class="badge bg-<?= $statusColor($status) ?> ms-1"><?= Html::encode($row['status_label']) ?></span>
                            </div>
                            <div class="small text-muted">
                                <?= Html::encode($o['order_number'] ?? '—') ?> &middot;
                                <?= Html::encode($o['customer_name'] ?? '—') ?>
                                <?php if (!empty($o['driver_code'])): ?> &middot; <span class="text-body"><?= Html::encode($o['driver_code']) ?></span><?php endif; ?>
                            </div>
                            <div class="small">Fee: <?= number_format((float) ($row['fee'] ?? 0), 2) ?> <?= Html::encode($row['currency'] ?? '') ?></div>
                        </div>
                        <a class="btn btn-sm <?= $selected !== null && $selected->id == $row['id'] ? 'btn-primary' : 'btn-outline-primary' ?>"
                           href="<?= Url::toRoute(['index', 'id' => $row['id']]) ?>">
                            <?= $selected !== null && $selected->id == $row['id'] ? 'Selected' : 'Open' ?>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Panel 2: live map placeholder + driver list -->
    <div class="col-12 col-lg-4">
        <div class="card mb-4">
            <div class="card-header bg-white fw-bold">Live driver map</div>
            <div class="card-body">
                <div class="border rounded-3 d-flex align-items-center justify-content-center text-muted" style="aspect-ratio: 4 / 3; background: repeating-linear-gradient(45deg, #f8f9fa, #f8f9fa 10px, #eef1f4 10px, #eef1f4 20px);">
                    <div class="text-center px-3">
                        <div style="font-size: 2rem">&#128506;</div>
                        <div class="fw-bold">Map placeholder</div>
                        <div class="small">GPS live tracking streams in Step 5<br>(driver_locations + websocket feed)</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card h-100">
            <div class="card-header bg-white fw-bold">Drivers</div>
            <div class="card-body p-0">
                <?php if ($drivers === []): ?>
                    <p class="text-muted text-center py-4 mb-0">No active drivers.</p>
                <?php endif; ?>
                <?php foreach ($drivers as $d): ?>
                    <?php
                    $avail = (int) $d['availability'];
                    $availLabel = Driver::AVAILABILITY_MAP[$avail] ?? '?';
                    $availBadge = match ($avail) {
                        Driver::AVAILABILITY_AVAILABLE => 'success',
                        Driver::AVAILABILITY_ON_DELIVERY => 'warning',
                        default => 'secondary',
                    };
                    ?>
                    <div class="d-flex align-items-center gap-2 p-3 border-bottom">
                        <div class="flex-grow-1">
                            <div class="fw-bold"><?= Html::encode($d['driver_code']) ?></div>
                            <div class="small text-muted">
                                <?= Html::encode($d['full_name'] ?? '—') ?>
                                <?php if (!empty($d['delivery_code'])): ?> &middot; on <span class="text-body fw-bold"><?= Html::encode($d['delivery_code']) ?></span><?php endif; ?>
                            </div>
                        </div>
                        <span class="badge bg-<?= $availBadge ?>"><?= Html::encode($availLabel) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Panel 3: selected delivery + assignment -->
    <div class="col-12 col-lg-3">
        <div class="card h-100">
            <div class="card-header bg-white fw-bold">Selected delivery</div>
            <div class="card-body">
                <?php if ($selected === null): ?>
                    <p class="text-muted text-center py-5 mb-0">Open a delivery from the queue to assign a driver and run the status flow.</p>
                <?php else: ?>
                    <?php
                    /** @var common\models\OrderAddress[] $addresses */
                    $pickup = null;
                    $dropoff = null;
                    foreach ($sel['addresses'] as $addr) {
                        if ($addr->address_type === OrderAddress::TYPE_PICKUP) {
                            $pickup = $addr;
                        } else {
                            $dropoff = $addr;
                        }
                    }
                    $activeStatus = (int) $selected->status;
                    ?>
                    <div class="fw-bold mb-1"><?= Html::encode($selected->delivery_code) ?>
                        <span class="badge bg-<?= $statusColor($activeStatus) ?>"><?= Html::encode(Delivery::STATUS_MAP[$activeStatus] ?? '?') ?></span>
                    </div>
                    <dl class="row small mb-2">
                        <dt class="col-4 text-muted fw-normal">Order</dt>
                        <dd class="col-8"><?= Html::encode($sel['order']?->order_number ?? '—') ?></dd>
                        <dt class="col-4 text-muted fw-normal">Customer</dt>
                        <dd class="col-8"><?= Html::encode($sel['order']?->customer?->name ?? '—') ?></dd>
                        <dt class="col-4 text-muted fw-normal">Pickup</dt>
                        <dd class="col-8"><?= Html::encode($pickup?->address_text ?? '—') ?></dd>
                        <dt class="col-4 text-muted fw-normal">Drop-off</dt>
                        <dd class="col-8"><?= Html::encode($dropoff?->address_text ?? '—') ?></dd>
                        <dt class="col-4 text-muted fw-normal">Fee</dt>
                        <dd class="col-8"><?= number_format((float) $selected->fee, 2) ?> <?= Html::encode($selected->currency) ?></dd>
                        <?php if ($sel['activeDriver'] !== null): ?>
                            <dt class="col-4 text-muted fw-normal">Driver</dt>
                            <dd class="col-8">
                                <a href="<?= Url::toRoute('driver/view', ['id' => $sel['activeDriver']->driver_id]) ?>">
                                    <?= Html::encode($sel['activeDriver']->driver?->driver_code ?? ('#' . $sel['activeDriver']->driver_id)) ?>
                                </a>
                            </dd>
                        <?php endif; ?>
                    </dl>

                    <?php if (in_array($activeStatus, [Delivery::STATUS_PENDING], true)): ?>
                        <?php ActiveForm::begin(['method' => 'post', 'action' => ['confirm', 'id' => $selected->id]]); ?>
                        <button class="btn btn-primary w-100 mb-2" type="submit">Confirm delivery</button>
                        <?php ActiveForm::end(); ?>
                    <?php endif; ?>

                    <?php if ($activeStatus === Delivery::STATUS_CONFIRMED): ?>
                        <?php ActiveForm::begin(['method' => 'post', 'action' => ['ready', 'id' => $selected->id]]); ?>
                        <button class="btn btn-info w-100 mb-2 text-dark" type="submit">Mark ready for dispatch</button>
                        <?php ActiveForm::end(); ?>
                    <?php endif; ?>

                    <?php if (in_array($activeStatus, Delivery::ACTIVE_STATUSES, true)): ?>
                        <?php ActiveForm::begin(['method' => 'post', 'action' => ['assign']]); ?>
                            <input type="hidden" name="dispatch[delivery_id]" value="<?= $selected->id ?>">
                            <div class="mb-2">
                                <label class="form-label small fw-bold">Driver</label>
                                <select name="dispatch[driver_id]" class="form-select">
                                    <option value="">— select driver —</option>
                                    <?php foreach ($drivers as $d): ?>
                                        <option value="<?= $d['driver_id'] ?>" <?= !empty($d['delivery_code']) ? 'disabled' : '' ?>>
                                            <?= Html::encode($d['driver_code'] . ' — ' . ($d['full_name'] ?? '')) ?><?= !empty($d['delivery_code']) ? ' (busy)' : '' ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-bold">Vehicle (optional)</label>
                                <select name="dispatch[vehicle_id]" class="form-select">
                                    <option value="">— none —</option>
                                    <?php foreach ($vehicles as $v): ?>
                                        <option value="<?= $v->id ?>"><?= Html::encode($v->vehicle_code . ' — ' . $v->plate_number) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <button class="btn btn-primary w-100" type="submit"><?= $sel['activeDriver'] !== null ? 'Reassign driver' : 'Assign driver' ?></button>
                        <?php ActiveForm::end(); ?>

                        <?php if (in_array($activeStatus, [Delivery::STATUS_FAILED, Delivery::STATUS_ARRIVED], true)): ?>
                            <?php
                            /** @var \yii\web\Response $res */
                            ActiveForm::begin(['method' => 'post', 'action' => ['return', 'id' => $selected->id]]);
                            ?>
                            <hr>
                            <label class="form-label small fw-bold">Return to sender</label>
                            <select name="return[reason]" class="form-select form-select-sm mb-2">
                                <?php foreach (common\models\DeliveryReturn::REASON_MAP as $code => $label): ?>
                                    <option value="<?= $code ?>"><?= Html::encode($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <input type="text" name="return[returned_to]" class="form-control form-control-sm mb-2" placeholder="Returned to (location)">
                            <button class="btn btn-outline-dark w-100" type="submit">Mark returned</button>
                            <?php ActiveForm::end(); ?>
                        <?php endif; ?>

                        <?php ActiveForm::begin(['method' => 'post', 'action' => ['cancel', 'id' => $selected->id]]); ?>
                        <input type="text" name="note" class="form-control form-control-sm mb-2" placeholder="Cancel reason (optional)">
                        <button class="btn btn-outline-danger w-100" type="submit">Cancel delivery</button>
                        <?php ActiveForm::end(); ?>
                    <?php endif; ?>

                    <?php if ($sel['history'] !== []): ?>
                        <hr>
                        <div class="small fw-bold mb-2">Status history</div>
                        <ul class="list-unstyled small mb-0">
                            <?php foreach ($sel['history'] as $h): ?>
                                <li class="mb-1">
                                    <?= Yii::$app->formatter->asDatetime($h->changed_at) ?>
                                    &middot;
                                    <?= Html::encode(Delivery::STATUS_MAP[(int) $h->new_status] ?? '?') ?>
                                    <?php if ($h->note): ?><span class="text-muted">— <?= Html::encode($h->note) ?></span><?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
