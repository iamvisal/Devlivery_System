<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var common\models\Order $model */

use backend\assets\AppAsset;
use common\models\Order;
use common\models\OrderAddress;
use common\widgets\EmptyStateWidget;
use common\widgets\MoneyDisplayWidget;
use common\widgets\StatusBadgeWidget;
use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;

AppAsset::register($this);
$this->title = 'Order: ' . Html::encode($model->order_number);
$this->params['breadcrumbs'][] = ['label' => 'Orders', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="card shadow-sm mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><?= Html::encode($model->order_number) ?></h5>
        <div>
            <?php if ($model->status === Order::STATUS_PENDING): ?>
                <?= Html::a('Confirm', ['confirm', 'id' => $model->id], [
                    'class' => 'btn btn-success btn-sm me-2',
                    'data' => ['confirm' => 'Confirm this order and create a delivery?', 'method' => 'post'],
                ]) ?>
            <?php endif; ?>
            <?= Html::a('Delete', ['delete', 'id' => $model->id], [
                'class' => 'btn btn-danger btn-sm',
                'data' => ['confirm' => 'Delete this order?', 'method' => 'post'],
            ]) ?>
        </div>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-6">
                <dl class="row small">
                    <dt class="col-sm-4">Tracking Number</dt>
                    <dd class="col-sm-8"><?= Html::encode($model->tracking_number) ?></dd>
                    <dt class="col-sm-4">Customer</dt>
                    <dd class="col-sm-8"><?= Html::encode($model->customer ? $model->customer->name : '—') ?></dd>
                    <dt class="col-sm-4">Status</dt>
                    <dd class="col-sm-8">
                        <span class="badge <?= StatusBadgeWidget::orderStatusClass((int) $model->status) ?>">
                            <?= Order::STATUS_MAP[$model->status] ?? $model->status ?>
                        </span>
                    </dd>
                    <dt class="col-sm-4">Currency</dt>
                    <dd class="col-sm-8"><?= Html::encode($model->currency) ?></dd>
                    <dt class="col-sm-4">Pays</dt>
                    <dd class="col-sm-8">
                        <span class="badge text-bg-secondary">
                            <?= Html::encode(Order::PAYMENT_RESPONSIBILITY_MAP[$model->payment_responsibility] ?? 'Sender') ?>
                        </span>
                    </dd>
                    <dt class="col-sm-4">Total Amount</dt>
                    <dd class="col-sm-8">
                        <?php if (($model->currency ?? 'USD') === 'USD'): ?>
                            <?= MoneyDisplayWidget::widget(['amount' => (float) $model->total_amount]) ?>
                        <?php else: ?>
                            <?= $model->currency ?> <?= number_format((float)$model->total_amount, 2) ?>
                        <?php endif; ?>
                    </dd>
                    <dt class="col-sm-4">Created</dt>
                    <dd class="col-sm-8"><?= Yii::$app->formatter->asDatetime($model->created_at) ?></dd>
                </dl>
            </div>
        </div>
    </div>
</div>

<div class="row row-cols-lg-2 g-4">
    <!-- Addresses -->
    <div class="col">
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-info text-white">
                <h6 class="mb-0">Address Snapshots</h6>
            </div>
            <div class="card-body p-0">
                <?php if (empty($model->addresses)): ?>
                    <?= EmptyStateWidget::widget(['icon' => 'bi-geo-alt', 'message' => 'No addresses recorded.']) ?>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr><th>Type</th><th>Recipient</th><th>Phone</th><th>Address</th><th class="text-center">Lat / Lng</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($model->addresses as $address): ?>
                                <tr>
                                    <td>
                                        <span class="badge bg-<?= $address->address_type === OrderAddress::TYPE_PICKUP ? 'primary' : 'success' ?>">
                                            <?= ucfirst($address->address_type) ?>
                                        </span>
                                    </td>
                                    <td><?= Html::encode($address->recipient_name) ?></td>
                                    <td><?= Html::encode($address->phone) ?></td>
                                    <td><?= Html::encode($address->address_text) ?><?= $address->province ? ', ' . Html::encode($address->province) : '' ?></td>
                                    <td class="text-center small">
                                        <?= $address->latitude !== null && $address->longitude !== null
                                            ? number_format((float)$address->latitude, 4) . '<br>' . number_format((float)$address->longitude, 4)
                                            : '—' ?>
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

    <!-- Items -->
    <div class="col">
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-secondary text-white">
                <h6 class="mb-0">Line Items</h6>
            </div>
            <div class="card-body p-0">
                <?php if (empty($model->items)): ?>
                    <?= EmptyStateWidget::widget(['icon' => 'bi-box', 'message' => 'No line items.']) ?>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr><th>#</th><th>Product</th><th class="text-center">Qty</th><th class="text-end">Unit Price</th><th class="text-end">Line Total</th><th>Notes</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($model->items as $idx => $item): ?>
                                <tr>
                                    <td class="text-center"><?= $idx + 1 ?></td>
                                    <td><?= Html::encode($item->product_name) ?></td>
                                    <td class="text-center"><?= number_format((float)$item->quantity, 2) ?></td>
                                    <td class="text-end"><?= $model->currency ?> <?= number_format((float)$item->unit_price, 2) ?></td>
                                    <td class="text-end"><?= $model->currency ?> <?= number_format((float)$item->line_total, 2) ?></td>
                                    <td class="small"><?= Html::encode($item->notes ?? '—') ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Status history -->
<div class="card shadow-sm mb-4">
    <div class="card-header bg-dark text-white">
        <h6 class="mb-0">Status History</h6>
    </div>
    <div class="card-body p-0">
        <?php if (empty($model->statusHistory)): ?>
            <?= EmptyStateWidget::widget(['icon' => 'bi-clock-history', 'message' => 'No history yet.']) ?>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr><th>Old</th><th>New</th><th>Changed By</th><th>Note</th><th class="text-center">At</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach (array_reverse($model->statusHistory) as $history): ?>
                        <tr>
                            <td class="text-center small"><?= $history->old_status !== null ? (Order::STATUS_MAP[$history->old_status] ?? $history->old_status) : '—' ?></td>
                            <td class="text-center small">
                                <span class="badge <?= StatusBadgeWidget::orderStatusClass((int) $history->new_status) ?>"><?= Order::STATUS_MAP[$history->new_status] ?? $history->new_status ?></span>
                            </td>
                            <td><?= Html::encode($history->changedBy ? $history->changedBy->username : '—') ?></td>
                            <td><?= Html::encode($history->note ?? '—') ?></td>
                            <td class="text-center small"><?= Yii::$app->formatter->asDatetime($history->changed_at) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Delivery -->
<?php if ($model->delivery !== null): ?>
<div class="card shadow-sm">
    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
        <h6 class="mb-0">Delivery</h6>
        <span class="badge bg-light text-dark"><?= Html::encode($model->delivery->delivery_code) ?></span>
    </div>
    <div class="card-body">
        <dl class="row small">
            <dt class="col-sm-4">Status</dt>
            <dd class="col-sm-8">
                <?= StatusBadgeWidget::widget(['status' => (int) $model->delivery->status, 'size' => 'sm']) ?>
            </dd>
            <dt class="col-sm-4">Fee</dt>
            <dd class="col-sm-8">
                <?php if (($model->delivery->currency ?? 'USD') === 'USD'): ?>
                    <?= MoneyDisplayWidget::widget(['amount' => (float) $model->delivery->fee]) ?>
                <?php else: ?>
                    <?= $model->delivery->currency ?> <?= number_format((float)$model->delivery->fee, 2) ?>
                <?php endif; ?>
            </dd>
            <?php if ($model->delivery->scheduled_at): ?>
            <dt class="col-sm-4">Scheduled At</dt>
            <dd class="col-sm-8"><?= Yii::$app->formatter->asDatetime($model->delivery->scheduled_at) ?></dd>
            <?php endif; ?>
            <?php if ($model->delivery->delivered_at): ?>
            <dt class="col-sm-4">Delivered At</dt>
            <dd class="col-sm-8"><?= Yii::$app->formatter->asDatetime($model->delivery->delivered_at) ?></dd>
            <?php endif; ?>
        </dl>
    </div>
</div>
<?php endif; ?>
