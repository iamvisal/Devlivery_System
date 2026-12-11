<?php

declare(strict_types=1);

/**
 * Single payment view + actions (Step 6).
 *
 * @var yii\web\View $this
 * @var common\models\Payment $payment
 * @var yii\data\ActiveDataProvider $txnProvider
 * @var string $paywayLink effective PayWay payment link (admin-configured)
 * @var bool $merchantCodeConfigured is bakong_khqr_merchant_code set?
 */

use common\models\Payment;
use common\models\PaymentTransaction;
use yii\bootstrap5\Html;
use yii\grid\GridView;
use yii\helpers\Url;

$this->title = 'Payment #' . $payment->id;
$this->params['breadcrumbs'][] = ['label' => 'Payments', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;

$paywayLink = (string) ($paywayLink ?? \common\services\PayWayGatewayService::PAYWAY_PAYMENT_LINK);
$merchantCodeConfigured = (bool) ($merchantCodeConfigured ?? false);

$isPaid = $payment->status === Payment::STATUS_PAID;
$isPending = $payment->status === Payment::STATUS_PENDING;

$statusLabel = Payment::STATUS_MAP[$payment->status] ?? $payment->status;
$statusClasses = [10 => 'bg-warning text-dark', 20 => 'bg-success', 30 => 'bg-danger', 40 => 'bg-secondary', 50 => 'bg-dark'];
$statusClass = $statusClasses[$payment->status] ?? 'bg-secondary';

$csrfParam = Yii::$app->request->csrfParam;
$csrfToken = Yii::$app->request->csrfToken;
$settingsUrl = Url::toRoute(['payway-setting/index']);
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
                    <p class="mb-1 text-muted small"><?= Yii::t('app', 'KHQR md5') ?></p>
                    <p class="mb-0 text-truncate" style="max-width: 300px"><?= Html::encode($payment->khqr_md5 ?? '—') ?></p>
                </div>
                <div class="col-md-6">
                    <p class="mb-1 text-muted small"><?= Yii::t('app', 'PayWay tran id') ?></p>
                    <p class="mb-0"><?= Html::encode($payment->payway_tran_id ?? '—') ?></p>
                </div>
            </div>

            <?php if (!$merchantCodeConfigured): ?>
                <div class="alert alert-warning">
                    <strong><?= Yii::t('app', 'Bakong merchant code not configured') ?></strong> —
                    <?= Yii::t('app', 'KHQR strings are currently generated with a fallback merchant account. Enter the real merchant code, then press “Generate KHQR”.') ?>
                    <a href="<?= $settingsUrl ?>"><?= Yii::t('app', 'PayWay settings') ?></a>
                </div>
            <?php endif; ?>

            <?php if ($payment->khqr_string !== null && $payment->khqr_string !== ''): ?>
                <div class="card bg-light border mb-3">
                    <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
                        <span class="small fw-semibold"><?= Yii::t('app', 'Bakong KHQR (EMVCo payload)') ?></span>
                        <?php if ($isPending): ?>
                            <form method="post" action="<?= Url::toRoute(['payment/generate-khqr', 'id' => $payment->id]) ?>" class="m-0">
                                <?= Html::hiddenInput($csrfParam, $csrfToken) ?>
                                <button type="submit" class="btn btn-sm btn-info text-dark"><?= Yii::t('app', 'Generate KHQR') ?></button>
                            </form>
                        <?php endif; ?>
                    </div>
                    <div class="card-body">
                        <label class="form-label small text-muted mb-1"><?= Yii::t('app', 'KHQR string (scan with ABA / Bakong app)') ?></label>
                        <div class="d-flex gap-2">
                            <code class="small bg-white border rounded px-2 py-1" style="word-break: break-all; min-width: 0; flex-grow: 1;"
                                  id="khqr-string" data-copy-source="khqr-string"><?= Html::encode($payment->khqr_string) ?></code>
                            <button type="button" class="btn btn-sm btn-outline-secondary" data-copy="khqr-string" title="<?= Yii::t('app', 'Copy') ?>">
                                <i class="bi bi-clipboard"></i>
                            </button>
                        </div>

                        <?php if ($payment->aba_deeplink): ?>
                            <label class="form-label small text-muted mt-3 mb-1"><?= Yii::t('app', 'ABA Mobile deeplink') ?></label>
                            <div class="d-flex gap-2">
                                <a class="btn btn-success btn-sm flex-grow-1" href="<?= Html::encode($payment->aba_deeplink) ?>"
                                   style="overflow: hidden; text-overflow: ellipsis; white-space: nowrap; display: block;">
                                    <?= Yii::t('app', 'Open in ABA Mobile') ?>
                                </a>
                                <button type="button" class="btn btn-sm btn-outline-secondary" data-copy-target="<?= Html::encode($payment->aba_deeplink) ?>" title="<?= Yii::t('app', 'Copy') ?>">
                                    <i class="bi bi-clipboard"></i>
                                </button>
                            </div>
                        <?php endif; ?>

                        <label class="form-label small text-muted mt-3 mb-1"><?= Yii::t('app', 'PayWay payment link (exclusive)') ?></label>
                        <div class="d-flex gap-2">
                            <code class="small bg-white border rounded px-2 py-1" style="word-break: break-all; min-width: 0; flex-grow: 1;"
                                  data-copy-source="payway-link"><?= Html::encode($paywayLink) ?></code>
                            <button type="button" class="btn btn-sm btn-outline-secondary" data-copy="payway-link" title="<?= Yii::t('app', 'Copy') ?>">
                                <i class="bi bi-clipboard"></i>
                            </button>
                        </div>
                        <div class="form-text"><?= Yii::t('app', 'This link is the configured payway_payment_link setting — change it on the PayWay settings page.') ?></div>

                        <?php if ($payment->qr_expires_at): ?>
                            <div class="form-text mt-2"><?= Yii::t('app', 'QR / link valid until') ?>: <?= Html::encode($payment->qr_expires_at) ?> (UTC)</div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php elseif ($isPending): ?>
                <div class="alert alert-info">
                    <strong><?= Yii::t('app', 'KHQR not generated yet') ?></strong> —
                    <?= Yii::t('app', 'Press “Generate KHQR” to build the scan payload and ABA deeplink for this payment.') ?>
                    <form method="post" action="<?= Url::toRoute(['payment/generate-khqr', 'id' => $payment->id]) ?>" class="d-inline ms-1">
                        <?= Html::hiddenInput($csrfParam, $csrfToken) ?>
                        <button type="submit" class="btn btn-sm btn-info text-dark"><?= Yii::t('app', 'Generate KHQR') ?></button>
                    </form>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <?php if ($payment->refund_status !== Payment::REFUND_NONE): ?>
            <div class="alert alert-info mb-3">
                <strong>Refund:</strong> <?= Html::encode($payment->refund_status) ?>
                (<?= Html::encode($payment->refunded_amount ?? 0) ?> <?= Html::encode($payment->currency) ?>)
                <?= $payment->refund_tran_id ? 'tran ' . Html::encode($payment->refund_tran_id) : '' ?>
            </div>
        <?php endif; ?>

        <div class="d-flex flex-wrap gap-2 justify-content-md-end mb-3">
            <?php if ($isPending): ?>
                <form method="post" action="<?= Url::toRoute(['payment/mark-paid', 'id' => $payment->id]) ?>" class="m-0"
                      onsubmit="return confirm('<?= addslashes(Yii::t('app', 'Mark this payment as paid?')) ?>');">
                    <?= Html::hiddenInput($csrfParam, $csrfToken) ?>
                    <button type="submit" class="btn btn-success"><?= Yii::t('app', 'Mark paid') ?></button>
                </form>
                <form method="post" action="<?= Url::toRoute(['payment/mark-failed', 'id' => $payment->id]) ?>" class="m-0"
                      onsubmit="return confirm('<?= addslashes(Yii::t('app', 'Mark this payment as failed?')) ?>');">
                    <?= Html::hiddenInput($csrfParam, $csrfToken) ?>
                    <button type="submit" class="btn btn-danger"><?= Yii::t('app', 'Mark failed') ?></button>
                </form>
            <?php elseif ($isPaid): ?>
                <form method="post" action="<?= Url::toRoute(['payment/refund', 'id' => $payment->id]) ?>" class="m-0"
                      onsubmit="return confirm('<?= addslashes(Yii::t('app', 'Refund this payment?')) ?>');">
                    <?= Html::hiddenInput($csrfParam, $csrfToken) ?>
                    <button type="submit" class="btn btn-outline-warning"><?= Yii::t('app', 'Refund') ?></button>
                </form>
            <?php endif; ?>
            <a class="btn btn-outline-primary"
               href="<?= Url::toRoute(['payment/verify', 'id' => $payment->id]) ?>"
               data-ajax-verify data-payment-id="<?= $payment->id ?>"><?= Yii::t('app', 'Verify (multi-layer)') ?></a>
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
