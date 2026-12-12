<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var common\models\Delivery $model */
/** @var array $allowedStatuses */
/** @var common\models\DriverVehicle[] $fleetPairs */

use common\enums\DeliveryStatus;
use common\enums\ProofType;
use yii\bootstrap5\Html;
use yii\helpers\ArrayHelper;
use yii\helpers\Url;

$canAssign = Yii::$app->user->can('deliveries.assign');
$canStatus = Yii::$app->user->can('deliveries.status');
$canProof = Yii::$app->user->can('deliveries.proof');
$assignment = $model->activeAssignment;
$canBeAssigned = in_array($model->status, [DeliveryStatus::PENDING, DeliveryStatus::FAILED], true);

$fmt = Yii::$app->formatter;
$milestones = [
    ['label' => 'Scheduled', 'icon' => 'bi-calendar-event', 'at' => $model->scheduled_at],
    ['label' => 'Assigned', 'icon' => 'bi-person-check', 'at' => $assignment?->assigned_at],
    ['label' => 'Picked up', 'icon' => 'bi-box-seam', 'at' => $model->picked_up_at],
    ['label' => 'Delivered', 'icon' => 'bi-check2-circle', 'at' => $model->delivered_at],
];
$driverName = $assignment?->driver?->getDisplayName();
$proofCount = count($model->proofs);
?>

<!-- Header -->
<div class="dms-order-head">
    <div class="dms-order-head-meta">
        <span class="badge text-bg-<?= Html::encode($model->getStatusBadge()) ?>"><?= Html::encode($model->getStatusLabel()) ?></span>
        <span class="dms-muted-text">Order <?= Html::encode($model->order?->order_number ?? '—') ?></span>
    </div>
    <div class="d-flex gap-2">
        <?php if ($model->order !== null): ?>
            <a class="btn btn-outline-secondary" href="<?= Url::to(['/order/view', 'id' => $model->order_id]) ?>"><i class="bi bi-receipt" aria-hidden="true"></i> View order</a>
        <?php endif; ?>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-8 d-flex flex-column gap-3">

        <!-- Delivery summary -->
        <div class="card dms-panel">
            <div class="dms-panel-head">
                <h2 class="dms-panel-title">Delivery <?= Html::encode($model->delivery_number) ?></h2>
            </div>
            <div class="card-body">
                <div class="dms-facts">
                    <div>
                        <div class="detail-label">Driver</div>
                        <div class="detail-value">
                            <?php if ($driverName === null): ?>
                                <span class="dms-unassigned"><i class="bi bi-person-dash" aria-hidden="true"></i> Unassigned</span>
                            <?php else: ?>
                                <span class="dms-person">
                                    <span class="dms-person-avatar"><?= Html::encode(mb_strtoupper(mb_substr($driverName, 0, 1))) ?></span>
                                    <span class="dms-person-name"><?= Html::encode($driverName) ?></span>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div>
                        <div class="detail-label">Vehicle</div>
                        <div class="detail-value">
                            <?php if ($assignment?->vehicle?->plate_number !== null): ?>
                                <span class="dms-plate"><?= Html::encode($assignment->vehicle->plate_number) ?></span>
                            <?php else: ?>—<?php endif; ?>
                        </div>
                    </div>
                    <div>
                        <div class="detail-label">Customer</div>
                        <div class="detail-value"><?= Html::encode($model->order?->customer?->customer_name ?? '—') ?></div>
                    </div>
                </div>
            </div>

            <!-- Milestones (existing timestamps) -->
            <ol class="dms-milestones">
                <?php foreach ($milestones as $m): ?>
                    <li class="dms-milestone<?= $m['at'] ? ' is-done' : '' ?>">
                        <span class="dms-milestone-icon"><i class="bi <?= $m['icon'] ?>" aria-hidden="true"></i></span>
                        <span class="dms-milestone-label"><?= $m['label'] ?></span>
                        <span class="dms-milestone-time">
                            <?php if ($m['at']): ?>
                                <?= Html::encode($fmt->asDate($m['at'])) ?><br><?= Html::encode($fmt->asTime($m['at'], 'short')) ?>
                            <?php else: ?>—<?php endif; ?>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ol>

            <div class="card-body border-top">
                <div class="detail-label">Remarks</div>
                <div class="detail-value"><?= nl2br(Html::encode($model->remarks ?: '—')) ?></div>
            </div>
        </div>

        <!-- Proof of delivery -->
        <div class="card dms-panel">
            <div class="dms-panel-head">
                <h2 class="dms-panel-title">
                    Proof of delivery
                    <?php if ($proofCount > 0): ?><span class="dms-panel-count"><?= $proofCount ?></span><?php endif; ?>
                </h2>
            </div>

            <?php if ($canProof): ?>
                <div class="dms-filter-bar">
                    <?= Html::beginForm(['/delivery-proof/upload', 'delivery_id' => $model->id], 'post', ['enctype' => 'multipart/form-data']) ?>
                    <div class="dms-upload-grid">
                        <div>
                            <label class="form-label" for="proof-type">Type</label>
                            <?= Html::dropDownList('proof_type', null, ProofType::labels(), ['class' => 'form-select', 'id' => 'proof-type']) ?>
                        </div>
                        <div>
                            <label class="form-label" for="proof-file">File <span class="text-danger">*</span></label>
                            <input type="file" name="proof_file" id="proof-file" class="form-control" accept="image/*,application/pdf" required>
                        </div>
                        <div>
                            <label class="form-label" for="proof-recipient">Recipient</label>
                            <input type="text" name="recipient_name" id="proof-recipient" class="form-control">
                        </div>
                        <div>
                            <label class="form-label" for="proof-phone">Phone</label>
                            <input type="tel" name="recipient_phone" id="proof-phone" class="form-control">
                        </div>
                        <div class="dms-filter-actions">
                            <?= Html::submitButton('<i class="bi bi-upload" aria-hidden="true"></i> Upload', ['class' => 'btn btn-primary', 'encode' => false]) ?>
                        </div>
                    </div>
                    <div class="dms-meta mt-2">Image or PDF.</div>
                    <?= Html::endForm() ?>
                </div>
            <?php endif; ?>

            <?php if ($proofCount === 0): ?>
                <div class="dms-empty">
                    <i class="bi bi-file-earmark-image" aria-hidden="true"></i>
                    No proof uploaded yet.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover dms-table dms-list-table" style="min-width:520px">
                        <thead>
                        <tr>
                            <th scope="col">Type</th>
                            <th scope="col">Recipient</th>
                            <th scope="col">Uploaded</th>
                            <th scope="col"><span class="visually-hidden">Actions</span></th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($model->proofs as $proof): ?>
                            <tr>
                                <td><span class="badge text-bg-light"><?= Html::encode($proof->getTypeLabel()) ?></span></td>
                                <td>
                                    <?= Html::encode($proof->recipient_name ?: '—') ?>
                                    <?php if ($proof->recipient_phone): ?><div class="dms-meta"><?= Html::encode($proof->recipient_phone) ?></div><?php endif; ?>
                                </td>
                                <td class="text-nowrap">
                                    <?= Html::encode($fmt->asDatetime($proof->created_at)) ?>
                                    <?php if ($proof->uploader !== null): ?><div class="dms-meta">by <?= Html::encode($proof->uploader->getDisplayName()) ?></div><?php endif; ?>
                                </td>
                                <td class="text-end text-nowrap dms-col-actions">
                                    <a class="btn btn-sm btn-light" href="<?= Url::to(['/delivery-proof/download', 'id' => $proof->id]) ?>" target="_blank" rel="noopener"><i class="bi bi-download" aria-hidden="true"></i> Download</a>
                                    <?php if ($canProof): ?>
                                        <?= Html::beginForm(['/delivery-proof/delete', 'id' => $proof->id], 'post', ['class' => 'd-inline']) ?>
                                        <?= Html::submitButton('<i class="bi bi-trash3" aria-hidden="true"></i><span class="visually-hidden">Delete</span>', [
                                            'class' => 'btn btn-sm btn-outline-danger dms-btn-icon',
                                            'encode' => false,
                                            'title' => 'Delete proof',
                                            'data-confirm' => 'Delete this proof?',
                                        ]) ?>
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

        <!-- Status history -->
        <div class="card dms-panel">
            <div class="dms-panel-head">
                <h2 class="dms-panel-title">
                    Status history
                    <?php if ($model->statusHistory !== []): ?><span class="dms-panel-count"><?= count($model->statusHistory) ?></span><?php endif; ?>
                </h2>
            </div>
            <div class="card-body">
                <?php if ($model->statusHistory === []): ?>
                    <p class="dms-muted-text mb-0">No history recorded.</p>
                <?php else: ?>
                    <ul class="timeline mb-0">
                        <?php foreach ($model->statusHistory as $history): ?>
                            <li>
                                <div class="d-flex justify-content-between gap-2">
                                    <span class="fw-semibold"><?= Html::encode(DeliveryStatus::labels()[$history->new_status] ?? $history->new_status) ?></span>
                                    <span class="dms-activity-time text-nowrap"><?= Html::encode($fmt->asDatetime($history->created_at)) ?></span>
                                </div>
                                <?php if ($history->remarks): ?><div class="dms-meta"><?= Html::encode($history->remarks) ?></div><?php endif; ?>
                                <div class="dms-meta">by <?= Html::encode($history->changedBy?->getDisplayName() ?? 'system') ?></div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-4 d-flex flex-column gap-3">

        <!-- Assign -->
        <?php if ($canAssign && $canBeAssigned): ?>
            <div class="card dms-panel">
                <div class="dms-panel-head">
                    <h2 class="dms-panel-title">Assign driver &amp; vehicle</h2>
                </div>
                <div class="card-body">
                    <?php if ($fleetPairs === []): ?>
                        <div class="dms-callout">
                            <i class="bi bi-info-circle" aria-hidden="true"></i>
                            <div>
                                No active driver-vehicle pairing is available. Create one on the Driver-Vehicle page.
                                <div class="mt-2"><a class="btn btn-sm btn-outline-primary" href="<?= Url::to(['/fleet-assignment/index']) ?>">Open fleet</a></div>
                            </div>
                        </div>
                    <?php else: ?>
                        <?= Html::beginForm(['assign', 'id' => $model->id], 'post') ?>
                        <div class="mb-3">
                            <label class="form-label" for="assign-pair">Driver + vehicle</label>
                            <?= Html::dropDownList('pair', null, ArrayHelper::map(
                                $fleetPairs,
                                static fn ($p) => $p->driver_id . ':' . $p->vehicle_id,
                                static fn ($p) => ($p->driver?->getDisplayName() ?? 'Driver') . ' — ' . ($p->vehicle?->plate_number ?? 'Vehicle'),
                            ), ['class' => 'form-select', 'prompt' => 'Select driver + vehicle', 'id' => 'assign-pair']) ?>
                        </div>
                        <button type="submit" class="btn btn-primary w-100"><i class="bi bi-person-check" aria-hidden="true"></i> Assign</button>
                        <?= Html::endForm() ?>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Change status -->
        <?php if ($canStatus && $allowedStatuses !== []): ?>
            <div class="card dms-panel">
                <div class="dms-panel-head">
                    <h2 class="dms-panel-title">Change status</h2>
                </div>
                <div class="card-body">
                    <?= Html::beginForm(['status', 'id' => $model->id], 'post') ?>
                    <div class="mb-3">
                        <label class="form-label" for="delivery-new-status">New status</label>
                        <?= Html::dropDownList('new_status', null, $allowedStatuses, ['class' => 'form-select', 'prompt' => 'Select new status', 'id' => 'delivery-new-status']) ?>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="delivery-remarks">Remarks <span class="fw-normal">(optional)</span></label>
                        <?= Html::textarea('remarks', '', ['class' => 'form-control', 'rows' => 2, 'id' => 'delivery-remarks']) ?>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="delivery-failure-reason">Failure reason</label>
                        <?= Html::textInput('failure_reason', '', ['class' => 'form-control', 'id' => 'delivery-failure-reason']) ?>
                        <div class="dms-meta mt-1">Required when setting the status to Failed.</div>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Update status</button>
                    <?= Html::endForm() ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Failed attempts -->
        <?php if ($model->attempts !== []): ?>
            <div class="card dms-panel">
                <div class="dms-panel-head">
                    <h2 class="dms-panel-title">
                        Failed attempts
                        <span class="dms-panel-count dms-count-danger"><?= count($model->attempts) ?></span>
                    </h2>
                </div>
                <div class="dms-attempt-list">
                    <?php foreach ($model->attempts as $attempt): ?>
                        <div class="dms-attempt">
                            <span class="dms-attempt-no">#<?= (int) $attempt->attempt_number ?></span>
                            <div class="min-w-0">
                                <div class="fw-semibold"><?= Html::encode($attempt->failure_reason) ?></div>
                                <div class="dms-activity-time"><?= Html::encode($fmt->asDatetime($attempt->attempted_at)) ?></div>
                                <?php if ($attempt->remarks): ?><div class="dms-meta"><?= Html::encode($attempt->remarks) ?></div><?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>