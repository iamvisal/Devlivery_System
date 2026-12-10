<?php

declare(strict_types=1);

/**
 * Single payment view + actions (Step 6).
 *
 * @var yii\web\View $this
 * @var common\models\Payment $payment
 * @var yii\data\ActiveDataProvider $txnProvider
 */

use common\models\Payment;
use common\models\PaymentTransaction;
use yii\bootstrap5\Html;
use yii\grid\GridView;
use yii\helpers\Url;

$this->title = 'Payment #' . $payment->id;
$this->params['breadcrumbs'][] = ['label' => 'Payments', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;

$isPaid = $payment->status === Payment::STATUS_PAID;
$isPending = $payment->status === Payment::STATUS_PENDING;

$statusLabel = Payment::STATUS_MAP[$payment->status] ?? $payment->status;
$statusClasses = [10 => 'bg-warning text-dark', 20 => 'bg-success', 30 => 'bg-danger', 40 => 'bg-secondary', 50 => 'bg-dark'];
$statusClass = $statusClasses[$payment->status] ?? 'bg-secondary';
?>

<div class="card shadow-sm">
    <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Payment #<?= $payment->id ?></h5>
    </div>
    <div class="card-body">
        <div class="row mb-4">
            <div class="col-md-6">
                <p class="mb-1 text-muted small">Delivery</p>
                <p class="mb-0">
                    <?= $payment->delivery ? Html::encode($payment->delivery->delivery_code) : '—' ?>
                </p>
                <p class="mb-1 text-muted small">Order</p>
                <p class="mb-0">
                    <?= ($payment->delivery && $payment->delivery->order) ? Html::encode($payment->delivery->order->order_number) : '—' ?>
                </p>
            </div>
            <div class="col-md-6">
                <p class="mb-1 text-muted small">Method</p>
                <p class="mb-0 fw-bold"><?= Html::encode($payment->payment_method) ?></p>
                <p class="mb-1 text-muted small">Currency / Amount</p>
                <p class="mb-0 fw-bold">
                    <?= Html::encode($payment->currency) ?> <?= number_format((float) $payment->amount, 2) ?>
                </p>
            </div>
        </div>

        <div class="row mb-4">
            <div class="col-md-4">
                <p class="mb-1 text-muted small">Status</p>
                <span class="badge <?= $statusClass ?>"><?= Html::encode($statusLabel) ?></span>
            </div>
            <div class="col-md-4">
                <p class="mb-1 text-muted small">Created</p>
                <p class="mb-0"><?= Html::encode($payment->created_at) ?></p>
            </div>
            <div class="col-md-4">
                <p class="mb-1 text-muted small">Paid / Verified</p>
                <p class="mb-0"><?= Html::encode($payment->paid_at ?? '—') ?> / <?= Html::encode($payment->verified_at ?? '—') ?></p>
            </div>
        </div>

        <?php if ($payment->payment_method === 'bakong_khqr'): ?>
            <div class="row mb-4">
                <div class="col-md-6">
                    <p class="mb-1 text-muted small">KHQR md5</p>
                    <p class="mb-0 text-truncate" style="max-width: 300px"><?= Html::encode($payment->khqr_md5 ?? '—') ?></p>
                </div>
                <div class="col-md-6">
                    <p class="mb-1 text-muted small">PayWay tran id</p>
                    <p class="mb-0"><?= Html::encode($payment->payway_tran_id ?? '—') ?></p>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($payment->refund_status !== Payment::REFUND_NONE): ?>
            <div class="alert alert-info mb-3">
                <strong>Refund:</strong> <?= Html::encode($payment->refund_status) ?>
                (<?= Html::encode($payment->refunded_amount ?? 0) ?> <?= Html::encode($payment->currency) ?>)
                <?= $payment->refund_tran_id ? 'tran ' . Html::encode($payment->refund_tran_id) : '' ?>
            </div>
        <?php endif; ?>

        <div class="d-grid gap-2 d-md-flex justify-content-md-end mb-3">
            <?php if ($isPending): ?>
                <a class="btn btn-success" href="<?= Url::toRoute(['payment/mark-paid', 'id' => $payment->id]) ?>"
                   data-confirm="Mark this payment as paid?">Mark paid</a>
                <a class="btn btn-danger" href="<?= Url::toRoute(['payment/mark-failed', 'id' => $payment->id]) ?>"
                   data-confirm="Mark this payment as failed?">Mark failed</a>
            <?php elseif ($isPaid): ?>
                <a class="btn btn-outline-warning" href="<?= Url::toRoute(['payment/refund', 'id' => $payment->id]) ?>"
                   data-confirm="Refund this payment?">Refund</a>
            <?php endif; ?>
            <a class="btn btn-outline-primary"
               href="<?= Url::toRoute(['payment/verify', 'id' => $payment->id]) ?>"
               data-ajax-verify data-payment-id="<?= $payment->id ?>">Verify (multi-layer)</a>
            <span id="verify-status-<?= $payment->id ?>" class="ms-2 small text-muted"></span>
        </div>
    </div>
</div>

<div class="card shadow-sm mt-4">
    <div class="card-header bg-light">
        <h6 class="mb-0">Transaction history</h6>
    </div>
    <div class="card-body">
        <?= GridView::widget([
            'dataProvider' => $txnProvider,
            'filterModel' => null,
            'tableOptions' => ['class' => 'table table-hover align-middle'],
            'columns' => [
                'id',
                'txn_type',
                'channel',
                'reference',
                [
                    'attribute' => 'amount',
                    'value' => function ($m) {
                        return $m->amount !== null ? $m->currency . ' ' . number_format((float) $m->amount, 2) : '—';
                    },
                ],
                [
                    'attribute' => 'status',
                    'format' => 'html',
                    'value' => function ($m) {
                        $map = PaymentTransaction::STATUS_MAP;
                        $classes = [10 => 'bg-warning text-dark', 20 => 'bg-success', 30 => 'bg-danger'];
                        $class = $classes[$m->status] ?? 'bg-secondary';
                        return Html::tag('span', $map[$m->status] ?? $m->status, ['class' => 'badge ' . $class]);
                    },
                ],
                'occurred_at:datetime',
            ],
        ]); ?>
    </div>
</div>

<?php
$verifyUrl = Url::toRoute(['payment/verify', 'id' => $payment->id]);
$this->registerJs('var SATYA_PAYMENT_VERIFY_URL = ' . json_encode($verifyUrl, JSON_THROW_ON_ERROR) . ';', \yii\web\View::POS_END);
$this->registerJs(file_get_contents(__DIR__ . '/view.js'), \yii\web\View::POS_END);
?>
