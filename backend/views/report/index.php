<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var array $data */
/** @var string $dateFrom */
/** @var string $dateTo */

use common\enums\DeliveryStatus;
use common\enums\OrderStatus;
use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;
use yii\helpers\Url;

$this->title = 'Reports';

$badge = static fn (string $status): string => match ($status) {
    OrderStatus::COMPLETED, DeliveryStatus::DELIVERED => 'success',
    OrderStatus::CANCELLED, DeliveryStatus::FAILED, DeliveryStatus::RETURNED => 'danger',
    OrderStatus::PENDING, DeliveryStatus::PENDING => 'warning',
    default => 'info',
};
?>
<div class="card mb-3">
    <div class="card-body">
        <?php $form = ActiveForm::begin(['method' => 'get', 'action' => ['index']]); ?>
        <div class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small text-muted">From</label>
                <?= Html::input('date', 'date_from', $dateFrom, ['class' => 'form-control']) ?>
            </div>
            <div class="col-md-3">
                <label class="form-label small text-muted">To</label>
                <?= Html::input('date', 'date_to', $dateTo, ['class' => 'form-control']) ?>
            </div>
            <div class="col-md-6 d-flex gap-2">
                <?= Html::submitButton('<i class="bi bi-funnel"></i> Apply', ['class' => 'btn btn-primary', 'encode' => false]) ?>
                <?= Html::a('Reset', ['index'], ['class' => 'btn btn-light']) ?>
            </div>
        </div>
        <?php ActiveForm::end(); ?>
    </div>
</div>

<div class="row g-3 mb-1">
    <div class="col-md-4 col-xl-2">
        <div class="card stat-card h-100"><div class="card-body">
            <div class="text-muted small">Orders</div>
            <div class="fs-3 fw-bold"><?= (int) $data['orderCount'] ?></div>
        </div></div>
    </div>
    <div class="col-md-4 col-xl-2">
        <div class="card stat-card h-100"><div class="card-body">
            <div class="text-muted small">Order value</div>
            <div class="fs-4 fw-bold">$<?= number_format($data['orderSum'], 2) ?></div>
        </div></div>
    </div>
    <div class="col-md-4 col-xl-2">
        <div class="card stat-card h-100"><div class="card-body">
            <div class="text-muted small">Avg. order</div>
            <div class="fs-4 fw-bold">$<?= number_format($data['orderAvg'], 2) ?></div>
        </div></div>
    </div>
    <div class="col-md-4 col-xl-2">
        <div class="card stat-card h-100"><div class="card-body">
            <div class="text-muted small">Deliveries</div>
            <div class="fs-3 fw-bold"><?= (int) $data['deliveryCount'] ?></div>
        </div></div>
    </div>
    <div class="col-md-4 col-xl-2">
        <div class="card stat-card h-100"><div class="card-body">
            <div class="text-muted small">Collected (paid)</div>
            <div class="fs-4 fw-bold text-success">$<?= number_format($data['paid'], 2) ?></div>
        </div></div>
    </div>
    <div class="col-md-4 col-xl-2">
        <div class="card stat-card h-100"><div class="card-body">
            <div class="text-muted small">Outstanding (pending)</div>
            <div class="fs-4 fw-bold text-warning">$<?= number_format($data['pending'], 2) ?></div>
        </div></div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-semibold">Orders by status</span>
                <a class="btn btn-sm btn-outline-secondary" href="<?= Url::to(['export', 'type' => 'orders', 'date_from' => $dateFrom, 'date_to' => $dateTo]) ?>">
                    <i class="bi bi-download"></i> CSV
                </a>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr><th>Status</th><th class="text-end">Orders</th></tr></thead>
                    <tbody>
                    <?php foreach (OrderStatus::labels() as $status => $label): ?>
                        <tr>
                            <td><span class="badge text-bg-<?= $badge($status) ?>"><?= Html::encode($label) ?></span></td>
                            <td class="text-end fw-semibold"><?= (int) ($data['orderStatusCounts'][$status] ?? 0) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-semibold">Deliveries by status</span>
                <a class="btn btn-sm btn-outline-secondary" href="<?= Url::to(['export', 'type' => 'deliveries', 'date_from' => $dateFrom, 'date_to' => $dateTo]) ?>">
                    <i class="bi bi-download"></i> CSV
                </a>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr><th>Status</th><th class="text-end">Deliveries</th></tr></thead>
                    <tbody>
                    <?php foreach (DeliveryStatus::labels() as $status => $label): ?>
                        <tr>
                            <td><span class="badge text-bg-<?= $badge($status) ?>"><?= Html::encode($label) ?></span></td>
                            <td class="text-end fw-semibold"><?= (int) ($data['deliveryStatusCounts'][$status] ?? 0) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-semibold">Payments summary</span>
                <a class="btn btn-sm btn-outline-secondary" href="<?= Url::to(['export', 'type' => 'payments', 'date_from' => $dateFrom, 'date_to' => $dateTo]) ?>">
                    <i class="bi bi-download"></i> CSV
                </a>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-sm-6"><div class="detail-label">Payments</div><div class="detail-value fs-5"><?= (int) $data['paymentCount'] ?></div></div>
                    <div class="col-sm-6"><div class="detail-label">Collected</div><div class="detail-value fs-5 text-success">$<?= number_format($data['paid'], 2) ?></div></div>
                    <div class="col-sm-6"><div class="detail-label">Pending</div><div class="detail-value fs-5 text-warning">$<?= number_format($data['pending'], 2) ?></div></div>
                    <div class="col-sm-6"><div class="detail-label">Refunded</div><div class="detail-value fs-5 text-danger">$<?= number_format($data['refunded'], 2) ?></div></div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header bg-white fw-semibold">Daily order trend</div>
            <div class="table-responsive" style="max-height:320px;overflow:auto;">
                <table class="table align-middle mb-0">
                    <thead><tr><th>Day</th><th class="text-end">Orders</th><th class="text-end">Value</th></tr></thead>
                    <tbody>
                    <?php if ($data['daily'] === []): ?>
                        <tr><td colspan="3" class="text-center text-muted py-4">No orders in this period.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($data['daily'] as $row): ?>
                        <tr>
                            <td><?= Html::encode(Yii::$app->formatter->asDate($row['day'])) ?></td>
                            <td class="text-end"><?= (int) $row['total'] ?></td>
                            <td class="text-end">$<?= number_format((float) $row['revenue'], 2) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<p class="small text-muted mt-3 mb-0">
    Period (UTC): <?= Html::encode($data['utcFrom']) ?> → <?= Html::encode($data['utcTo']) ?>.
    Displayed dates use <?= Html::encode(Yii::$app->params['displayTimeZone']) ?>.
</p>
