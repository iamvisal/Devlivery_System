<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var common\models\Payment $model */
/** @var array $methods */

use common\enums\PaymentStatus;
use yii\bootstrap5\Html;
use yii\helpers\Url;

$canManage = Yii::$app->user->can('payments.manage');
$fmt = Yii::$app->formatter;
$isPending = $model->payment_status === PaymentStatus::PENDING;
$isPaid = $model->payment_status === PaymentStatus::PAID;
?>

<!-- Header -->
<div class="dms-order-head">
    <div class="dms-order-head-meta">
        <span class="badge text-bg-<?= Html::encode($model->getStatusBadge()) ?>"><?= Html::encode($model->getStatusLabel()) ?></span>
        <span class="dms-muted-text">Payment #<?= (int) $model->id ?></span>
    </div>
    <div class="d-flex gap-2">
        <?php if ($model->order !== null): ?>
            <a class="btn btn-outline-secondary" href="<?= Url::to(['/order/view', 'id' => $model->order_id]) ?>"><i class="bi bi-receipt" aria-hidden="true"></i> View order</a>
        <?php endif; ?>
    </div>
</div>

<div class="row g-3">

    <!-- Payment details -->
    <div class="<?= $canManage ? 'col-lg-7' : 'col-lg-8' ?>">
        <div class="card dms-panel">
            <div class="dms-amount-hero">
                <div>
                    <div class="dms-analytics-label">Amount</div>
                    <div class="dms-amount-value dms-num">$<?= number_format((float) $model->amount, 2) ?></div>
                    <div class="dms-meta mt-1">
                        <?= Html::encode($model->getMethodLabel()) ?>
                        <?php if ($model->paid_at): ?>
                            <span class="dms-meta-separator">·</span>Paid <?= Html::encode($fmt->asDatetime($model->paid_at)) ?>
                        <?php endif; ?>
                    </div>
                </div>
                <span class="dms-kpi-icon tone-<?= $isPaid ? 'success' : ($isPending ? 'warning' : 'neutral') ?> dms-amount-icon">
                    <i class="bi <?= $isPaid ? 'bi-check2-circle' : ($isPending ? 'bi-hourglass-split' : 'bi-arrow-counterclockwise') ?>" aria-hidden="true"></i>
                </span>
            </div>

            <div class="card-body border-top">
                <div class="dms-facts">
                    <div>
                        <div class="detail-label">Order</div>
                        <div class="detail-value">
                            <?php if ($model->order !== null): ?>
                                <a href="<?= Url::to(['/order/view', 'id' => $model->order_id]) ?>"><?= Html::encode($model->order->order_number) ?></a>
                            <?php else: ?>—<?php endif; ?>
                        </div>
                    </div>
                    <div>
                        <div class="detail-label">Method</div>
                        <div class="detail-value"><?= Html::encode($model->getMethodLabel()) ?></div>
                    </div>
                    <div>
                        <div class="detail-label">Status</div>
                        <div class="detail-value"><span class="badge text-bg-<?= Html::encode($model->getStatusBadge()) ?>"><?= Html::encode($model->getStatusLabel()) ?></span></div>
                    </div>
                    <div>
                        <div class="detail-label">Received by</div>
                        <div class="detail-value"><?= Html::encode($model->receiver?->getDisplayName() ?? '—') ?></div>
                    </div>
                    <div>
                        <div class="detail-label">Paid at</div>
                        <div class="detail-value">
                            <?php if ($model->paid_at): ?>
                                <?= Html::encode($fmt->asDate($model->paid_at)) ?>
                                <div class="dms-meta"><?= Html::encode($fmt->asTime($model->paid_at, 'short')) ?></div>
                            <?php else: ?>—<?php endif; ?>
                        </div>
                    </div>
                    <div class="dms-facts-wide">
                        <div class="detail-label">Remarks</div>
                        <div class="detail-value"><?= nl2br(Html::encode($model->remarks ?: '—')) ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Actions -->
    <?php if ($canManage): ?>
        <div class="col-lg-5 d-flex flex-column gap-3">
            <?php if ($isPending): ?>
                <div class="card dms-panel">
                    <div class="dms-panel-head">
                        <h2 class="dms-panel-title">Mark as paid</h2>
                    </div>
                    <div class="card-body">
                        <?= Html::beginForm(['mark-paid', 'id' => $model->id], 'post') ?>
                        <div class="mb-3">
                            <label class="form-label" for="paid-remarks">Remarks <span class="fw-normal">(optional)</span></label>
                            <?= Html::textarea('remarks', '', ['class' => 'form-control', 'rows' => 2, 'id' => 'paid-remarks']) ?>
                        </div>
                        <?= Html::submitButton('<i class="bi bi-check2-circle" aria-hidden="true"></i> Confirm payment received', ['class' => 'btn btn-success w-100', 'encode' => false]) ?>
                        <?= Html::endForm() ?>
                    </div>
                </div>

                <div class="card dms-panel">
                    <div class="dms-panel-head">
                        <h2 class="dms-panel-title">Payment method</h2>
                    </div>
                    <div class="card-body">
                        <?= Html::beginForm(['method', 'id' => $model->id], 'post') ?>
                        <label class="form-label" for="payment-method">Method</label>
                        <div class="d-flex gap-2">
                            <?= Html::dropDownList('payment_method', $model->payment_method, $methods, ['class' => 'form-select', 'id' => 'payment-method']) ?>
                            <?= Html::submitButton('Update', ['class' => 'btn btn-outline-primary']) ?>
                        </div>
                        <?= Html::endForm() ?>
                    </div>
                </div>
            <?php elseif ($isPaid): ?>
                <div class="card dms-panel dms-panel-danger">
                    <div class="dms-panel-head">
                        <h2 class="dms-panel-title">Refund</h2>
                    </div>
                    <div class="card-body">
                        <?= Html::beginForm(['refund', 'id' => $model->id], 'post') ?>
                        <div class="mb-3">
                            <label class="form-label" for="refund-remarks">Refund reason <span class="fw-normal">(optional)</span></label>
                            <?= Html::textarea('remarks', '', ['class' => 'form-control', 'rows' => 2, 'id' => 'refund-remarks']) ?>
                        </div>
                        <?= Html::submitButton('<i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i> Refund payment', [
                            'class' => 'btn btn-outline-danger w-100',
                            'encode' => false,
                            'data-confirm' => 'Refund this payment?',
                        ]) ?>
                        <?= Html::endForm() ?>
                    </div>
                </div>
            <?php else: ?>
                <div class="dms-callout">
                    <i class="bi bi-info-circle" aria-hidden="true"></i>
                    <div>This payment has been refunded. No further action is available.</div>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>
