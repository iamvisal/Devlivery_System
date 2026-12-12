<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var common\models\Driver $model */
/** @var common\models\DriverVehicle|null $activeFleet */
/** @var common\models\DeliveryAssignment[] $assignments */

use common\enums\DriverAvailability;
use yii\bootstrap5\Html;
use yii\helpers\Url;

$canManage = Yii::$app->user->can('drivers.manage');
$fmt = Yii::$app->formatter;

// Same availability → badge mapping as the Drivers list.
$badge = static fn (string $status): string => match ($status) {
    DriverAvailability::AVAILABLE => 'success',
    DriverAvailability::ON_DELIVERY => 'info',
    DriverAvailability::OFFLINE => 'secondary',
    default => 'secondary',
};
$availabilityLabel = DriverAvailability::labels()[$model->availability_status] ?? $model->availability_status;
$name = (string) $model->getDisplayName();

// Display-only license expiry state.
$expiryState = null;
if ($model->license_expiry) {
    $days = (int) floor((strtotime((string) $model->license_expiry) - strtotime('today')) / 86400);
    if ($days < 0) {
        $expiryState = ['class' => 'is-expired', 'icon' => 'bi-exclamation-circle', 'text' => 'Expired'];
    } elseif ($days <= 30) {
        $expiryState = ['class' => 'is-soon', 'icon' => 'bi-clock', 'text' => $days === 0 ? 'Expires today' : 'Expires in ' . $days . ($days === 1 ? ' day' : ' days')];
    }
}
$activeCount = count(array_filter($assignments, static fn ($a): bool => !$a->unassigned_at));
?>

<!-- Header -->
<div class="dms-order-head">
    <div class="dms-order-head-meta">
        <span class="badge text-bg-<?= $badge($model->availability_status) ?>"><?= Html::encode($availabilityLabel) ?></span>
        <span class="dms-muted-text">License <span class="copy-value"><?= Html::encode($model->license_number) ?></span></span>
    </div>
    <div class="d-flex gap-2">
        <?php if ($canManage): ?>
            <a class="btn btn-outline-secondary" href="<?= Url::to(['update', 'id' => $model->id]) ?>"><i class="bi bi-pencil" aria-hidden="true"></i> Edit</a>
        <?php endif; ?>
    </div>
</div>

<div class="row g-3">

    <!-- Side: profile, availability, account (first on mobile) -->
    <div class="col-lg-4 order-lg-2 d-flex flex-column gap-3">

        <div class="card dms-panel">
            <div class="dms-profile-hero">
                <span class="dms-profile-avatar"><?= Html::encode(mb_strtoupper(mb_substr($name, 0, 1))) ?></span>
                <div class="min-w-0">
                    <div class="dms-profile-name"><?= Html::encode($name) ?></div>
                    <div class="dms-meta"><?= Html::encode($model->user?->username ?? '—') ?></div>
                </div>
            </div>
            <div class="card-body border-top">
                <div class="d-flex flex-column gap-3">
                    <div>
                        <div class="detail-label">Phone</div>
                        <div class="detail-value">
                            <?php if ($model->user?->profile?->phone): ?>
                                <a href="tel:<?= Html::encode($model->user->profile->phone) ?>"><?= Html::encode($model->user->profile->phone) ?></a>
                            <?php else: ?>—<?php endif; ?>
                        </div>
                    </div>
                    <div>
                        <div class="detail-label">Email</div>
                        <div class="detail-value text-break">
                            <?php if ($model->user?->email): ?>
                                <a href="mailto:<?= Html::encode($model->user->email) ?>"><?= Html::encode($model->user->email) ?></a>
                            <?php else: ?>—<?php endif; ?>
                        </div>
                    </div>
                    <div>
                        <div class="detail-label">License</div>
                        <div class="detail-value copy-value"><?= Html::encode($model->license_number) ?></div>
                    </div>
                    <div>
                        <div class="detail-label">License expiry</div>
                        <div class="detail-value">
                            <?= Html::encode($model->license_expiry ? $fmt->asDate($model->license_expiry) : '—') ?>
                            <?php if ($expiryState !== null): ?>
                                <div class="dms-expiry <?= $expiryState['class'] ?>"><i class="bi <?= $expiryState['icon'] ?>" aria-hidden="true"></i> <?= $expiryState['text'] ?></div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div>
                        <div class="detail-label">Vehicle</div>
                        <div class="detail-value">
                            <?php if ($activeFleet?->vehicle?->plate_number !== null): ?>
                                <span class="dms-plate"><?= Html::encode($activeFleet->vehicle->plate_number) ?></span>
                            <?php else: ?>
                                <span class="dms-muted-text">Not assigned</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <?php if ($canManage): ?>
            <div class="card dms-panel">
                <div class="dms-panel-head">
                    <h2 class="dms-panel-title">Availability</h2>
                </div>
                <div class="card-body">
                    <div class="dms-segment" role="group" aria-label="Set availability">
                        <?php foreach (DriverAvailability::values() as $status): ?>
                            <?php $isCurrent = $model->availability_status === $status; ?>
                            <?= Html::beginForm(['availability', 'id' => $model->id, 'status' => $status], 'post', ['class' => 'dms-segment-item']) ?>
                            <?= Html::submitButton(Html::encode(DriverAvailability::labels()[$status] ?? $status), [
                                'class' => 'dms-segment-btn' . ($isCurrent ? ' is-active disabled' : ''),
                                'disabled' => $isCurrent,
                                'aria-pressed' => $isCurrent ? 'true' : 'false',
                                'title' => $isCurrent ? 'Current availability' : 'Set ' . (DriverAvailability::labels()[$status] ?? $status),
                            ]) ?>
                            <?= Html::endForm() ?>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <div class="card dms-panel">
            <div class="dms-panel-head">
                <h2 class="dms-panel-title">Account</h2>
            </div>
            <div class="card-body">
                <div class="dms-facts dms-facts-2">
                    <div>
                        <div class="detail-label">Username</div>
                        <div class="detail-value"><?= Html::encode($model->user?->username ?? '—') ?></div>
                    </div>
                    <div>
                        <div class="detail-label">Status</div>
                        <div class="detail-value"><?= Html::encode($model->user?->status !== null ? \common\enums\UserStatus::label((int) $model->user->status) : '—') ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Main: delivery history -->
    <div class="col-lg-8 order-lg-1">
        <div class="card dms-panel h-100">
            <div class="dms-panel-head">
                <h2 class="dms-panel-title">
                    Delivery history
                    <?php if ($assignments !== []): ?><span class="dms-panel-count"><?= count($assignments) ?></span><?php endif; ?>
                </h2>
                <?php if ($activeFleet !== null): ?>
                    <span class="dms-muted-text">Active vehicle <span class="dms-plate ms-1"><?= Html::encode($activeFleet->vehicle?->plate_number ?? '') ?></span></span>
                <?php endif; ?>
            </div>

            <?php if ($assignments === []): ?>
                <div class="dms-empty">
                    <i class="bi bi-truck" aria-hidden="true"></i>
                    No delivery assignments yet.
                </div>
            <?php else: ?>
                <?php if ($activeCount > 0): ?>
                    <div class="dms-filter-note">
                        <i class="bi bi-broadcast" aria-hidden="true"></i>
                        <?= $activeCount ?> active <?= $activeCount === 1 ? 'assignment' : 'assignments' ?>
                    </div>
                <?php endif; ?>
                <div class="table-responsive">
                    <table class="table table-hover dms-table dms-list-table" style="min-width:620px">
                        <thead>
                        <tr>
                            <th scope="col">Delivery</th>
                            <th scope="col">Order</th>
                            <th scope="col">Assigned</th>
                            <th scope="col">Released</th>
                            <th scope="col"><span class="visually-hidden">Actions</span></th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($assignments as $assignment): ?>
                            <tr>
                                <td>
                                    <?php if ($assignment->delivery !== null): ?>
                                        <a class="dms-order-link" href="<?= Url::to(['/delivery/view', 'id' => $assignment->delivery_id]) ?>"><?= Html::encode($assignment->delivery->delivery_number) ?></a>
                                    <?php else: ?>
                                        <span class="fw-semibold"><?= Html::encode('#' . $assignment->delivery_id) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td><?= Html::encode($assignment->delivery?->order?->order_number ?? '—') ?></td>
                                <td class="text-nowrap">
                                    <?= Html::encode($fmt->asDate($assignment->assigned_at)) ?>
                                    <div class="dms-meta"><?= Html::encode($fmt->asTime($assignment->assigned_at, 'short')) ?></div>
                                </td>
                                <td class="text-nowrap">
                                    <?php if ($assignment->unassigned_at): ?>
                                        <?= Html::encode($fmt->asDate($assignment->unassigned_at)) ?>
                                        <div class="dms-meta"><?= Html::encode($fmt->asTime($assignment->unassigned_at, 'short')) ?></div>
                                    <?php else: ?>
                                        <span class="badge text-bg-info">Active</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <?php if ($assignment->delivery !== null): ?>
                                        <a class="btn btn-sm btn-light" href="<?= Url::to(['/delivery/view', 'id' => $assignment->delivery_id]) ?>">View</a>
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
