<?php

declare(strict_types=1);

/**
 * Checkout / payment page.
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
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = Yii::t('app', 'Checkout') . ' - ' . $delivery->delivery_code;
$isKhqr = $payment !== null && $payment->payment_method === PaymentService::METHOD_BAKONG_KHQR;
$isPayWay = $payment !== null && $payment->payment_method === PaymentService::METHOD_PAYWAY_LINK;
$canPay = $payment === null || $payment->status === Payment::STATUS_PENDING;
$amountUsd = $defaultAmount;
$amountKhqr = $amountUsd;
$paywayAmountUsd = $paywayAmountUsd ?? $defaultAmount;
?>
<div class="row justify-content-center">
  <div class="col-12 col-lg-9 col-xl-8">
    <div class="card shadow-sm border-0 sr-card mb-4">
      <div class="card-header bg-primary text-white d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h5 class="mb-0"><?= Yii::t('app', 'Pay for delivery') ?> <?= Html::encode($delivery->delivery_code) ?></h5>
        <span class="badge bg-light text-dark"><?= Html::encode($order ? $order->order_number : '-') ?></span>
      </div>
      <div class="card-body p-3 p-md-4">
        <?php if ($order !== null): ?>
          <div class="row g-3 mb-3">
            <div class="col-sm-6">
              <p class="mb-1 text-muted small"><?= Yii::t('app', 'Customer') ?></p>
              <p class="mb-0 fw-medium"><?= Html::encode($order->customer?->name ?? '-') ?></p>
            </div>
            <div class="col-sm-6">
              <p class="mb-1 text-muted small"><?= Yii::t('app', 'Amount due') ?></p>
              <p class="mb-0 fw-bold"><?= Html::encode($order->currency) ?> <?= number_format((float) $order->total_amount, 2) ?></p>
            </div>
          </div>
        <?php endif; ?>

        <?php if ($payment !== null && $payment->status === Payment::STATUS_PAID): ?>
          <div class="alert alert-success"><strong><?= Yii::t('app', 'Already paid.') ?></strong> <?= Yii::t('app', 'This delivery is settled.') ?></div>
          <a class="btn btn-primary w-100 w-sm-auto" href="<?= Yii::$app->user->isGuest ? Url::to(['/track', 't' => $order?->tracking_number]) : Url::to(['/customer/orders']) ?>"><?= Yii::t('app', 'Back') ?></a>
        <?php else: ?>
          <form id="checkout-form" method="post" action="<?= Url::toRoute(['checkout/create-payment']) ?>" class="needs-validation" novalidate>
            <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->getCsrfToken()) ?>
            <input type="hidden" name="delivery_id" value="<?= (int) $delivery->id ?>">

            <div class="mb-3">
              <label class="form-label fw-semibold"><?= Yii::t('app', 'Payment method') ?></label>
              <div class="row g-2" id="method-list">
                <?php foreach ($methods as $method => $label): ?>
                  <div class="col-12 col-md-6">
                    <label class="form-check border rounded-3 p-3 h-100 d-flex gap-2 align-items-start" for="method-<?= Html::encode($method) ?>">
                      <input class="form-check-input method-radio mt-1" type="radio" name="method" id="method-<?= Html::encode($method) ?>" value="<?= Html::encode($method) ?>" <?= ($payment !== null && $payment->payment_method === $method) ? 'checked' : '' ?>>
                      <span>
                        <span class="d-block fw-semibold"><?= Html::encode($label) ?></span>
                        <?php if ($method === PaymentService::METHOD_BAKONG_KHQR || $method === PaymentService::METHOD_PAYWAY_LINK): ?>
                          <span class="badge bg-info text-dark mt-1"><?= Yii::t('app', 'USD only') ?></span>
                        <?php else: ?>
                          <span class="badge bg-secondary mt-1"><?= Yii::t('app', 'USD / KHR') ?></span>
                        <?php endif; ?>
                      </span>
                    </label>
                  </div>
                <?php endforeach; ?>
              </div>
              <div class="invalid-feedback d-none" id="method-error"><?= Yii::t('app', 'Select a payment method.') ?></div>
            </div>

            <div class="mb-3">
              <label class="form-label fw-semibold" for="amount"><?= Yii::t('app', 'Amount (USD)') ?></label>
              <div class="input-group">
                <span class="input-group-text">$</span>
                <input type="number" name="amount" id="amount" class="form-control" step="0.01" min="0" value="<?= number_format($amountUsd, 2, '.', '') ?>" required readonly aria-readonly="true">
              </div>
              <div class="form-text" id="currency-hint"><?= Yii::t('app', 'The amount is set by the order. PayWay and Bakong KHQR are USD-only; cash / COD accepts USD or KHR.') ?></div>
            </div>

            <div class="mb-3 d-none" id="currency-khr">
              <label class="form-label fw-semibold" for="amount_khr"><?= Yii::t('app', 'Amount (KHR)') ?></label>
              <div class="input-group">
                <span class="input-group-text">KHR</span>
                <input type="number" name="amount_khr" id="amount_khr" class="form-control" step="1" min="0" value="0">
              </div>
            </div>

            <?php if (!$canPay): ?>
              <div class="alert alert-warning"><?= Yii::t('app', 'A payment already exists for this delivery and cannot be changed.') ?></div>
            <?php else: ?>
              <button type="submit" id="create-payment-btn" class="btn btn-primary w-100"><?= Yii::t('app', 'Create payment') ?></button>
            <?php endif; ?>
          </form>
        <?php endif; ?>

        <?php if ($isKhqr && $khqrPayload !== null): ?>
          <hr class="my-4">
          <div class="card bg-light border-0">
            <div class="card-header bg-transparent"><h6 class="mb-0 fw-semibold"><?= Yii::t('app', 'Bakong KHQR - pay with ABA Mobile') ?></h6></div>
            <div class="card-body text-center">
              <div class="mb-3 d-inline-block border rounded-3 p-2 bg-white mx-auto" style="max-width:100%;">
                <canvas id="khqr-canvas" width="256" height="256" style="max-width:100%;height:auto;"></canvas>
              </div>
              <div class="mb-2 text-muted small"><?= Yii::t('app', 'Amount') ?>: <strong>$<?= number_format($amountKhqr, 2) ?></strong> | <?= Yii::t('app', 'Currency') ?>: <strong>USD (840)</strong> | <?= Yii::t('app', 'Expires') ?>: <strong id="qr-expires"><?= Html::encode($qrExpiresAt ?? '-') ?></strong></div>
              <div class="d-grid gap-2 mb-2">
                <a href="<?= Html::encode($abaDeeplink ?? '#') ?>" class="btn btn-success btn-lg" id="abamobile-btn"><?= Yii::t('app', 'Open in ABA Mobile') ?></a>
              </div>
              <div class="text-muted small mb-3"><?= Yii::t('app', 'Scan this QR to pay for delivery') ?> <strong><?= Html::encode($delivery->delivery_code) ?></strong>.</div>
              <div class="mb-3 d-flex flex-wrap gap-2 justify-content-center align-items-center">
                <button class="btn btn-outline-primary btn-sm" id="verify-khqr" type="button"><?= Yii::t('app', 'Verify payment') ?></button>
                <span id="verify-status" class="small"></span>
              </div>
              <div class="progress d-none" style="height:6px" id="qr-countdown-progress"><div class="progress-bar bg-warning" id="qr-countdown-bar" style="width:100%"></div></div>
              <div class="text-muted small d-none mt-1" id="qr-countdown-text"><?= Yii::t('app', 'QR expires in') ?> <span id="qr-countdown">15:00</span></div>
            </div>
          </div>
        <?php elseif ($isKhqr): ?>
          <hr class="my-4"><div class="alert alert-warning mb-0"><strong><?= Yii::t('app', 'KHQR not generated yet.') ?></strong> <?= Yii::t('app', 'Reload this page or ask the dispatcher to generate the QR.') ?></div>
        <?php endif; ?>

        <?php if ($isPayWay && ($paywayQrString !== null || $paywayDeeplink !== null)): ?>
          <hr class="my-4">
          <div class="card bg-light border-0">
            <div class="card-header bg-transparent"><h6 class="mb-0 fw-semibold"><?= Yii::t('app', 'ABA PayWay Link - pay with ABA Mobile') ?></h6></div>
            <div class="card-body text-center">
              <?php if ($paywayQrString !== null): ?>
                <div class="mb-3 d-inline-block border rounded-3 p-2 bg-white mx-auto" style="max-width:100%;">
                  <canvas id="payway-canvas" width="256" height="256" style="max-width:100%;height:auto;"></canvas>
                </div>
              <?php else: ?>
                <div class="text-muted small mb-3"><?= Yii::t('app', 'Live QR unavailable. Use the ABA Mobile deeplink below.') ?></div>
              <?php endif; ?>
              <div class="mb-2 text-muted small"><?= Yii::t('app', 'Amount') ?>: <strong>$<?= number_format($paywayAmountUsd, 2) ?></strong> | <?= Yii::t('app', 'Currency') ?>: <strong>USD (840)</strong> | <?= Yii::t('app', 'Expires') ?>: <strong id="payway-expires"><?= Html::encode($paywayExpiresAt ?? '-') ?></strong></div>
              <div class="d-grid gap-2 mb-2">
                <a href="<?= Html::encode($paywayDeeplink ?? '#') ?>" class="btn btn-success btn-lg" id="abamobile-payway-btn"><?= Yii::t('app', 'Open in ABA Mobile') ?></a>
              </div>
              <div class="text-muted small mb-3"><?= Yii::t('app', 'Pay for delivery') ?> <strong><?= Html::encode($delivery->delivery_code) ?></strong>.</div>
              <div class="mb-3 d-flex flex-wrap gap-2 justify-content-center align-items-center">
                <button class="btn btn-outline-primary btn-sm" id="verify-payway" type="button"><?= Yii::t('app', 'Verify payment') ?></button>
                <span id="verify-payway-status" class="small"></span>
              </div>
              <div class="progress d-none" style="height:6px" id="payway-countdown-progress"><div class="progress-bar bg-warning" id="payway-countdown-bar" style="width:100%"></div></div>
              <div class="text-muted small d-none mt-1" id="payway-countdown-text"><?= Yii::t('app', 'QR expires in') ?> <span id="payway-countdown">15:00</span></div>
            </div>
          </div>
        <?php elseif ($isPayWay): ?>
          <hr class="my-4"><div class="alert alert-warning mb-0"><strong><?= Yii::t('app', 'PayWay link not generated yet.') ?></strong> <?= Yii::t('app', 'Reload the page or contact the dispatcher.') ?></div>
        <?php endif; ?>

        <?php if ($payment === null && $canPay): ?>
          <hr class="my-4">
          <div class="alert alert-info mb-0"><strong><?= Yii::t('app', 'How it works:') ?></strong> <?= Yii::t('app', 'Choose a method and amount, then create payment. KHQR/PayWay show a scannable QR and ABA Mobile link. Cash/COD is confirmed by dispatcher after collection.') ?></div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
<?php
$qrJsUrl = 'https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js';
$this->registerJsFile($qrJsUrl, ['position' => \yii\web\View::POS_HEAD]);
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
