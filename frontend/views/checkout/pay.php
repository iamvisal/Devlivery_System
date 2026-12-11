<?php

declare(strict_types=1);

/**
 * Customer checkout / payment page (Step 6).
 *
 * Renders the payment choice for an assigned delivery: Cash on Delivery (COD),
 * Bakong KHQR (QRCode canvas + 15-minute countdown + ABA Mobile deeplink)
 * or ABA PayWay Link (KHQR canvas + ABA Mobile deeplink button + 15-minute
 * countdown + PayWay Link fallback).
 *
 * @var yii\web\View $this
 * @var common\models\Delivery $delivery
 * @var common\models\Order|null $order
 * @var common\models\Driver $driver
 * @var common\models\Payment|null $payment
 * @var array $methods
 * @var array $currencies
 * @var float $defaultAmount
 * @var string|null $khqrPayload
 * @var string|null $khqrMd5
 * @var string|null $abaDeeplink
 * @var string|null $qrExpiresAt
 * @var string|null $paywayQrString
 * @var string|null $paywayQrImage
 * @var string|null $paywayDeeplink
 * @var string|null $paywayLink
 * @var string|null $paywayExpiresAt
 * @var float|null $paywayAmountUsd
 */

use common\models\Payment;
use common\services\PaymentService;
use common\services\PayWayGatewayService;
use common\services\PayWayQrService;
use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'Checkout — Delivery #' . Html::encode($delivery->delivery_code);
$this->params['breadcrumbs'][] = ['label' => 'My jobs', 'url' => ['/driver/job']];
$this->params['breadcrumbs'][] = $this->title;

$isKhqr = $payment !== null && $payment->payment_method === PaymentService::METHOD_BAKONG_KHQR;
$isPayWay = $payment !== null && $payment->payment_method === PaymentService::METHOD_PAYWAY_LINK;
$canPay = $payment === null || $payment->status === Payment::STATUS_PENDING;

$amountUsd = $defaultAmount;
$amountKhqr = $amountUsd; // KHQR tag 54 is always USD (840)
$paywayAmountUsd = $paywayAmountUsd ?? $defaultAmount;
?>

<div class="card shadow-sm mb-4">
    <div class="card-header bg-primary text-white">
        <h5 class="mb-0">
            Pay for Delivery <?= Html::encode($delivery->delivery_code) ?>
            <span class="badge bg-light text-dark ms-2">
                <?= Html::encode($order ? $order->order_number : '—') ?>
            </span>
        </h5>
    </div>
    <div class="card-body">
        <?php if ($order !== null): ?>
            <div class="row mb-3">
                <div class="col-sm-6">
                    <p class="mb-1 text-muted small">Customer</p>
                    <p class="mb-0"><?= Html::encode($order->customer?->name ?? '—') ?></p>
                </div>
                <div class="col-sm-6">
                    <p class="mb-1 text-muted small">Amount due</p>
                    <p class="mb-0 fw-bold">
                        <?= Html::encode($order->currency) ?> <?= number_format((float) $order->total_amount, 2) ?>
                    </p>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($payment !== null && $payment->status === Payment::STATUS_PAID): ?>
            <div class="alert alert-success">
                <strong>Already paid.</strong> This delivery is settled (
                <?= Html::encode(Payment::STATUS_MAP[$payment->status] ?? $payment->status) ?>).
            </div>
            <p class="mb-0"><a class="btn btn-primary" href="<?= Url::toRoute(['/driver/job']) ?>">Back to my jobs</a></p>
            <?php return; ?>
        <?php endif; ?>

        <form id="checkout-form" method="post" action="<?= Url::toRoute(['checkout/create-payment']) ?>">
            <?= Html::csrfMetaTags() ?>
            <input type="hidden" name="delivery_id" value="<?= (int) $delivery->id ?>">

            <div class="mb-3">
                <label class="form-label fw-semibold">Payment method</label>
                <div class="row g-2" id="method-list">
                    <?php foreach ($methods as $method => $label): ?>
                        <div class="col-md-6">
                            <div class="form-check">
                                <input class="form-check-input method-radio" type="radio"
                                       name="method" id="method-<?= Html::encode($method) ?>"
                                       value="<?= Html::encode($method) ?>"
                                       <?php if ($payment !== null && $payment->payment_method === $method) echo 'checked'; ?>
                                       data-usa="<?= $method === PaymentService::METHOD_BAKONG_KHQR ? 'true' : 'false' ?>">
                                <label class="form-check-label" for="method-<?= Html::encode($method) ?>">
                                    <strong><?= Html::encode($label) ?></strong>
                                    <?php if ($method === PaymentService::METHOD_BAKONG_KHQR || $method === PaymentService::METHOD_PAYWAY_LINK): ?>
                                        <span class="badge bg-info text-dark ms-1">USD only</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary ms-1">USD / KHR</span>
                                    <?php endif; ?>
                                </label>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="invalid-feedback d-none" id="method-error">Select a payment method.</div>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Amount (USD)</label>
                <div class="input-group">
                    <span class="input-group-text">$</span>
                    <input type="number" name="amount" id="amount" class="form-control"
                           step="0.01" min="0" value="<?= number_format($amountUsd, 2) ?>" required>
                </div>
                <div class="form-text" id="currency-hint">
                    PayWay and Bakong KHQR are USD-only (ISO 840). Cash / COD accept USD or KHR.
                </div>
            </div>

            <div class="mb-3" id="currency-khr" class="d-none">
                <label class="form-label fw-semibold">Amount (KHR)</label>
                <div class="input-group">
                    <span class="input-group-text">៛</span>
                    <input type="number" name="amount_khr" id="amount_khr" class="form-control"
                           step="1" min="0" value="0">
                </div>
            </div>

            <?php if (!$canPay): ?>
                <div class="alert alert-warning">
                    A payment already exists for this delivery and cannot be changed.
                </div>
            <?php else: ?>
                <button type="submit" id="create-payment-btn" class="btn btn-primary w-100"
                        <?= !$canPay ? 'disabled' : '' ?>>
                    Create payment
                </button>
            <?php endif; ?>
        </form>

        <hr>

        <?php if ($isKhqr && $khqrPayload !== null): ?>
            <div class="card bg-light">
                <div class="card-header">
                    <h6 class="mb-0">Bakong KHQR — pay with ABA Mobile</h6>
                </div>
                <div class="card-body text-center">
                    <div class="mb-3">
                        <div class="d-inline-block border" style="padding: 12px; background: #fff">
                            <canvas id="khqr-canvas" width="256" height="256"></canvas>
                        </div>
                    </div>
                    <div class="mb-2 text-muted small">
                        Amount: <strong>$<?= number_format($amountKhqr, 2) ?></strong> &nbsp;•&nbsp;
                        Currency: <strong>USD (840)</strong> &nbsp;•&nbsp;
                        Expires: <strong id="qr-expires"><?= Html::encode($qrExpiresAt ?? '—') ?></strong>
                    </div>
                    <div class="d-grid mb-2">
                        <a href="<?= Html::encode($abaDeeplink ?? '#') ?>" class="btn btn-success btn-lg"
                           id="abamobile-btn">
                            Open in ABA Mobile
                        </a>
                    </div>
                    <div class="text-muted small mb-2">
                        Scanning this QR pays <strong>$<?= number_format($amountKhqr, 2) ?></strong> for
                        delivery <strong><?= Html::encode($delivery->delivery_code) ?></strong>.
                    </div>
                    <div class="mb-3">
                        <button class="btn btn-outline-primary btn-sm" id="verify-khqr">
                            Verify payment (Bakong switch + gateway)
                        </button>
                        <span id="verify-status" class="ms-2 small"></span>
                    </div>
                    <div class="progress" style="height: 6px" id="qr-countdown-progress" class="d-none">
                        <div class="progress-bar bg-warning" id="qr-countdown-bar" style="width: 100%"></div>
                    </div>
                    <div class="text-muted small" id="qr-countdown-text" class="d-none">
                        QR expires in <span id="qr-countdown">15:00</span>
                    </div>
                </div>
            </div>
        <?php elseif ($isKhqr): ?>
            <div class="alert alert-warning">
                <strong>KHQR not generated yet.</strong>
                This pending Bakong KHQR payment has no QR payload (created before the QR was
                available). The dispatcher can generate it on the admin payment page
                (Payments → payment → “Generate KHQR”); the page will refresh with the QR here.
            </div>
        <?php endif; ?>

        <?php if ($payment === null && $canPay): ?>
            <div class="alert alert-info">
                <strong>How it works:</strong> choose a payment method and amount, then “Create payment”.
                Bakong KHQR generates a scannable QR (valid 15 minutes). ABA PayWay Link generates a
                scannable KHQR and ABA Mobile deeplink (valid 15 minutes) — falls back to the PayWay Link
                when the gateway is unreachable. Cash / COD are confirmed by the dispatcher after collection.
            </div>
        <?php endif; ?>
    </div>
</div>

<?php if ($isPayWay && ($paywayQrString !== null || $paywayDeeplink !== null)): ?>
    <div class="card bg-light">
        <div class="card-header">
            <h6 class="mb-0">ABA PayWay Link — pay with ABA Mobile</h6>
        </div>
        <div class="card-body text-center">
            <div class="mb-3">
                <?php if ($paywayQrString !== null): ?>
                    <div class="d-inline-block border" style="padding: 12px; background: #fff">
                        <canvas id="payway-canvas" width="256" height="256"></canvas>
                    </div>
                <?php else: ?>
                    <div class="text-muted small">Live QR unavailable — use the ABA Mobile deeplink below.</div>
                <?php endif; ?>
            </div>
            <div class="mb-2 text-muted small">
                Amount: <strong>$<?= number_format($paywayAmountUsd, 2) ?></strong> &nbsp;•&nbsp;
                Currency: <strong>USD (840)</strong> &nbsp;•&nbsp;
                Expires: <strong id="payway-expires"><?= Html::encode($paywayExpiresAt ?? '—') ?></strong>
            </div>
            <div class="d-grid mb-2">
                <a href="<?= Html::encode($paywayDeeplink ?? '#') ?>" class="btn btn-success btn-lg"
                   id="abamobile-payway-btn">
                    Open in ABA Mobile
                </a>
            </div>
            <div class="text-muted small mb-2">
                Scanning this QR / opening ABA Mobile pays
                <strong>$<?= number_format($paywayAmountUsd, 2) ?></strong> for delivery
                <strong><?= Html::encode($delivery->delivery_code) ?></strong>.
            </div>
            <div class="mb-3">
                <button class="btn btn-outline-primary btn-sm" id="verify-payway">
                    Verify payment (gateway status)
                </button>
                <span id="verify-payway-status" class="ms-2 small"></span>
            </div>
            <div class="progress" style="height: 6px" id="payway-countdown-progress" class="d-none">
                <div class="progress-bar bg-warning" id="payway-countdown-bar" style="width: 100%"></div>
            </div>
            <div class="text-muted small" id="payway-countdown-text" class="d-none">
                QR expires in <span id="payway-countdown">15:00</span>
            </div>
        </div>
    </div>
<?php elseif ($isPayWay): ?>
    <div class="alert alert-warning">
        <strong>PayWay Link not generated yet.</strong>
        This pending ABA PayWay Link payment has no QR/deeplink. Reload the page or contact the
        dispatcher to retry PayWay Link creation.
    </div>
<?php endif; ?>

<?php
// ---- Assets: QRCode library ----
$qrJsUrl = 'https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js';
$this->registerJsFile($qrJsUrl, ['position' => \yii\web\View::POS_HEAD]);

// Inline configuration for the page.
$config = [
    'khqrPayload' => $khqrPayload,
    'khqrMd5' => $khqrMd5,
    'abaDeeplink' => $abaDeeplink,
    'qrExpiresAt' => $qrExpiresAt ?? null,
    'deliveryCode' => $delivery->delivery_code,
    'deliveryId' => (int) $delivery->id,
    'amountUsd' => $amountUsd,
    'isKhqr' => $isKhqr,
    'isPayWay' => $isPayWay,
    'createPaymentUrl' => Url::toRoute(['checkout/create-payment']),
    'verifyUrl' => Url::toRoute(['checkout/verify']),
    'paywayQrString' => $paywayQrString,
    'paywayQrImage' => $paywayQrImage,
    'paywayDeeplink' => $paywayDeeplink,
    'paywayLink' => $paywayLink,
    'paywayExpiresAt' => $paywayExpiresAt ?? null,
    'paywayAmountUsd' => $paywayAmountUsd,
    'verifyPaywayUrl' => Url::toRoute(['checkout/verify']),
    'csrf' => Yii::$app->request->csrfToken,
];
$this->registerJs('var SATYA_CHECKOUT = ' . json_encode($config, JSON_THROW_ON_ERROR) . ';', \yii\web\View::POS_END);

$this->registerJs(file_get_contents(__DIR__ . '/pay.js'), \yii\web\View::POS_END);
?>
