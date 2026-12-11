<?php

declare(strict_types=1);

/** @var yii\web\View $this */

use common\models\DeliveryZone;
use common\models\PricingRule;
use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = Yii::t('app', 'visal Delivery') . ' | ' . Yii::t('app', 'Track your delivery');

$zones = DeliveryZone::find()->where(['status' => DeliveryZone::STATUS_ACTIVE])->orderBy(['zone_code' => SORT_ASC])->all();
$zoneOptions = [];
foreach ($zones as $z) {
    $zoneOptions[] = ['value' => $z->zone_code, 'label' => $z->name];
}
if ($zoneOptions === []) {
    $zoneOptions = [
        ['value' => 'BKK1', 'label' => 'BKK1 (Chamkar Mon)'],
        ['value' => 'Daun Penh', 'label' => 'Daun Penh'],
        ['value' => 'Toul Kork', 'label' => 'Toul Kork'],
        ['value' => 'Sen Sok', 'label' => 'Sen Sok'],
        ['value' => 'Mean Chey', 'label' => 'Mean Chey'],
        ['value' => 'Chroy Changvar', 'label' => 'Chroy Changvar'],
    ];
}

$baseFee = 2.50;
$perKm = 0.35;

// Real tracking data for the panel — replace mock arrays.
// $recentDeliveries is passed from SiteController::actionIndex().
$trackingChips = [];
if (isset($recentDeliveries) && is_array($recentDeliveries)) {
    foreach ($recentDeliveries as $i => $d) {
        $trackingChips[] = [
            'id' => (int) $d->id,
            'code' => $d->delivery_code,
            'status' => (int) $d->status,
            'customer_name' => $d->customer_name ?? '',
            'fee' => (float) ($d->fee ?? 0),
        ];
    }
}
?>
<!-- =========================================================================
     CUSTOMER PORTAL — Booking & Tracking
     Matches prototype Portal 1 design tokens.
     ========================================================================= -->
<section id="portal-customer" class="py-4">
    <div class="container-xl px-3 px-lg-4">

        <!-- Header Row + Guest vs Account Entry Toggle -->
        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4">
            <div>
                <h1 class="h4 fw-bold mb-1" data-i18n="cust_title"><?= Yii::t('app', 'Send a parcel across Phnom Penh') ?></h1>
                <p class="text-muted mb-0 small" data-i18n="cust_subtitle"><?= Yii::t('app', 'Instant fee estimate, live driver tracking, and Bakong KHQR or COD payment.') ?></p>
            </div>

            <!-- Entry Mode Toggle -->
            <div class="kd-portal-switcher align-self-start align-self-md-auto">
                <button type="button" class="kd-portal-btn active" id="modeGuestBtn" onclick="kampu.setCustomerMode('guest')">
                    <i class="bi bi-lightning-charge"></i>
                    <span data-i18n="mode_guest"><?= Yii::t('app', 'Continue as Guest') ?></span>
                </button>
                <button type="button" class="kd-portal-btn" id="modeAccountBtn" onclick="kampu.setCustomerMode('account')">
                    <i class="bi bi-person-check"></i>
                    <span data-i18n="mode_account"><?= Yii::t('app', 'Customer Account') ?></span>
                </button>
            </div>
        </div>

        <div class="row g-4 align-items-start">

            <!-- Left Column (7 cols): Delivery Booking Composer -->
            <div class="col-lg-7">
                <div class="kd-card p-3 p-md-4">

                    <!-- Guest Notice Banner -->
                    <div id="guestNoticeBanner" class="d-flex align-items-start gap-2 p-3 rounded-3 mb-4"
                         style="background: var(--kd-teal-soft); border: 1px solid rgba(13,148,136,0.2);">
                        <i class="bi bi-shield-lock-fill text-teal mt-1" style="color: var(--kd-teal);"></i>
                        <div style="font-size:0.85rem;">
                            <strong class="d-block" data-i18n="guest_notice_title"><?= Yii::t('app', 'No account required') ?></strong>
                            <span class="text-muted" data-i18n="guest_notice_desc"><?= Yii::t('app', 'You will receive a tracking number and a secure guest access token immediately after booking.') ?></span>
                        </div>
                    </div>

                    <!-- Saved Account Bar -->
                    <div id="accountSavedBar" class="d-none p-3 rounded-3 mb-4" style="background: #F8FAFC; border: 1px solid var(--kd-border);">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge text-bg-dark"><?= Yii::t('app', 'Demo Account') ?></span>
                                <span class="fw-semibold" style="font-size:0.88rem;"><?= Yii::t('app', 'Sreyneath Chan') ?></span>
                            </div>
                            <span class="text-muted" style="font-size:0.78rem;" data-i18n="saved_addr_hint"><?= Yii::t('app', 'Quick-fill saved Phnom Penh address:') ?></span>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <button type="button" class="btn btn-sm kd-btn-outline" onclick="kampu.applySavedAddress('BKK1', 'St. 302, No. 18')"><?= Yii::t('app', 'BKK1 Office') ?></button>
                            <button type="button" class="btn btn-sm kd-btn-outline" onclick="kampu.applySavedAddress('Toul Kork', 'St. 315, No. 45')"><?= Yii::t('app', 'Toul Kork Home') ?></button>
                            <button type="button" class="btn btn-sm kd-btn-outline" onclick="kampu.applySavedAddress('Chroy Changvar', 'National Rd 6A')"><?= Yii::t('app', 'Chroy Changvar Hub') ?></button>
                            <button type="button" class="btn btn-sm kd-btn-outline" onclick="kampu.applySavedAddress('Russian Market', 'St. 155, Near Toul Tom Poung')"><?= Yii::t('app', 'Russian Market Shop') ?></button>
                        </div>
                    </div>

                    <?php ActiveForm::begin([
                        'id' => 'bookingForm',
                        'action' => Url::to(['/site/book']),
                        'method' => 'post',
                        'options' => ['class' => '', 'data-ajax' => 'true'],
                    ]); ?>
                    <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>
                    <input type="hidden" name="currency" value="USD" />
                    <!-- Mirrors the selected payment-method card (kept in sync by
                         kampu.selectPayment); actionBook records it in the order notes. -->
                    <input type="hidden" name="payment_method" id="paymentMethodInput" value="bakong_khqr" />

                    <!-- Sender & Pickup -->
                    <h2 class="h6 fw-bold mb-3 d-flex align-items-center gap-2">
                        <span class="badge rounded-pill" style="background:var(--kd-navy);">1</span>
                        <span data-i18n="sec_pickup"><?= Yii::t('app', 'Pickup details') ?></span>
                    </h2>
                    <div class="row g-3 mb-4">
                        <div class="col-sm-6">
                            <label class="form-label small fw-semibold" data-i18n="lbl_sender_name"><?= Yii::t('app', 'Sender name') ?></label>
                            <input type="text" class="form-control" id="senderName" name="sender_name" placeholder="e.g. Dara Sok" required value="Sreyneath Chan">
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label small fw-semibold" data-i18n="lbl_sender_phone"><?= Yii::t('app', 'Sender phone') ?></label>
                            <input type="tel" class="form-control font-mono" id="senderPhone" name="sender_phone" placeholder="012 345 678" required value="012 884 920">
                        </div>
                        <div class="col-sm-5">
                            <label class="form-label small fw-semibold" data-i18n="lbl_pickup_khan"><?= Yii::t('app', 'Pickup Khan') ?></label>
                            <select class="form-select" id="pickupKhan" name="pickup_khan" onchange="kampu.updateFeeEstimate()">
                                <?php foreach ($zoneOptions as $z): ?>
                                    <option value="<?= Html::encode($z['value']) ?>" <?= $z['value'] === 'BKK1' ? 'selected' : '' ?>>
                                        <?= Html::encode($z['label']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-sm-7">
                            <label class="form-label small fw-semibold" data-i18n="lbl_pickup_street"><?= Yii::t('app', 'Street & building') ?></label>
                            <input type="text" class="form-control" id="pickupStreet" name="pickup_street" placeholder="St. 278, House #12" required value="St. 302 #18">
                        </div>
                    </div>

                    <!-- Recipient & Dropoff -->
                    <h2 class="h6 fw-bold mb-3 d-flex align-items-center gap-2">
                        <span class="badge rounded-pill" style="background:var(--kd-teal);">2</span>
                        <span data-i18n="sec_dropoff"><?= Yii::t('app', 'Drop-off details') ?></span>
                    </h2>
                    <div class="row g-3 mb-4">
                        <div class="col-sm-6">
                            <label class="form-label small fw-semibold" data-i18n="lbl_recipient_name"><?= Yii::t('app', 'Recipient name') ?></label>
                            <input type="text" class="form-control" id="recipientName" name="recipient_name" placeholder="e.g. Bopha Lim" required value="Bopha Lim">
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label small fw-semibold" data-i18n="lbl_recipient_phone"><?= Yii::t('app', 'Recipient phone') ?></label>
                            <input type="tel" class="form-control font-mono" id="recipientPhone" name="recipient_phone" placeholder="098 765 432" required value="098 441 209">
                        </div>
                        <div class="col-sm-5">
                            <label class="form-label small fw-semibold" data-i18n="lbl_dropoff_khan"><?= Yii::t('app', 'Drop-off Khan') ?></label>
                            <select class="form-select" id="dropoffKhan" name="dropoff_khan" onchange="kampu.updateFeeEstimate()">
                                <?php foreach ($zoneOptions as $z): ?>
                                    <option value="<?= Html::encode($z['value']) ?>" <?= $z['value'] === 'Toul Kork' ? 'selected' : '' ?>>
                                        <?= Html::encode($z['label']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-sm-7">
                            <label class="form-label small fw-semibold" data-i18n="lbl_dropoff_street"><?= Yii::t('app', 'Street & landmark') ?></label>
                            <input type="text" class="form-control" id="dropoffStreet" name="dropoff_street" placeholder="St. 315, Near TK Avenue" required value="St. 315 #45">
                        </div>
                    </div>

                    <!-- Package Size & Delivery Speed -->
                    <h2 class="h6 fw-bold mb-3 d-flex align-items-center gap-2">
                        <span class="badge rounded-pill" style="background:var(--kd-navy);">3</span>
                        <span data-i18n="sec_package"><?= Yii::t('app', 'Package & speed') ?></span>
                    </h2>
                    <div class="row g-3 mb-4">
                        <div class="col-sm-6">
                            <label class="form-label small fw-semibold" data-i18n="lbl_pkg_size"><?= Yii::t('app', 'Package size') ?></label>
                            <select class="form-select" id="pkgSize" name="pkg_size" onchange="kampu.updateFeeEstimate()">
                                <option value="doc"><?= Yii::t('app', 'Document (up to 0.5 kg)') ?></option>
                                <option value="small" selected><?= Yii::t('app', 'Small Box (1–3 kg)') ?></option>
                                <option value="medium"><?= Yii::t('app', 'Medium Parcel (3–8 kg)') ?></option>
                                <option value="heavy"><?= Yii::t('app', 'Heavy Cargo (8–20 kg)') ?></option>
                            </select>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label small fw-semibold" data-i18n="lbl_speed"><?= Yii::t('app', 'Delivery speed') ?></label>
                            <select class="form-select" id="deliverySpeed" name="delivery_speed" onchange="kampu.updateFeeEstimate()">
                                <option value="express"><?= Yii::t('app', 'Express (1 hour)') ?></option>
                                <option value="sameday" selected><?= Yii::t('app', 'Same-Day (3–4 hours)') ?></option>
                                <option value="standard"><?= Yii::t('app', 'Standard (Next day)') ?></option>
                            </select>
                        </div>
                    </div>

                    <!-- Payment Method -->
                    <h2 class="h6 fw-bold mb-3 d-flex align-items-center gap-2">
                        <span class="badge rounded-pill" style="background:var(--kd-teal);">4</span>
                        <span data-i18n="sec_payment"><?= Yii::t('app', 'Payment method') ?></span>
                    </h2>
                    <div class="row g-2 mb-3">
                        <div class="col-6 col-sm-3">
                            <div class="kd-option-card selected text-center" data-pay="bakong_khqr" onclick="kampu.selectPayment('bakong_khqr', this)">
                                <i class="bi bi-qr-code-scan fs-5 d-block mb-1" style="color:var(--kd-red);"></i>
                                <div class="small fw-semibold" data-i18n="pay_bakong_khqr"><?= Yii::t('app', 'Bakong KHQR') ?></div>
                            </div>
                        </div>
                        <div class="col-6 col-sm-3">
                            <div class="kd-option-card text-center" data-pay="aba_payway" onclick="kampu.selectPayment('aba_payway', this)">
                                <i class="bi bi-credit-card-2-front fs-5 d-block mb-1" style="color:#005A8D;"></i>
                                <div class="small fw-semibold" data-i18n="pay_aba_payway"><?= Yii::t('app', 'ABA PayWay') ?></div>
                            </div>
                        </div>
                        <div class="col-6 col-sm-3">
                            <div class="kd-option-card text-center" data-pay="cod" onclick="kampu.selectPayment('cod', this)">
                                <i class="bi bi-cash-coin fs-5 d-block mb-1" style="color:var(--kd-amber);"></i>
                                <div class="small fw-semibold" data-i18n="pay_cod"><?= Yii::t('app', 'COD') ?></div>
                            </div>
                        </div>
                        <div class="col-6 col-sm-3">
                            <div class="kd-option-card text-center" data-pay="cash" onclick="kampu.selectPayment('cash', this)">
                                <i class="bi bi-wallet2 fs-5 d-block mb-1" style="color:var(--kd-green);"></i>
                                <div class="small fw-semibold" data-i18n="pay_cash"><?= Yii::t('app', 'Cash') ?></div>
                            </div>
                        </div>
                    </div>

                    <!-- COD Amount Input -->
                    <div id="codAmountWrap" class="mb-3 d-none">
                        <label class="form-label small fw-semibold" data-i18n="lbl_cod_amount"><?= Yii::t('app', 'COD amount to collect from recipient (USD)') ?></label>
                        <div class="input-group">
                            <span class="input-group-text font-mono">$</span>
                            <input type="number" step="0.50" min="0" class="form-control font-mono" id="codAmountInput" name="cod_amount" value="25.00">
                        </div>
                    </div>

                    <!-- Live Fee Calculator Bar & Submit -->
                    <div class="p-3 rounded-3 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3 mt-4"
                         style="background: var(--kd-bg); border: 1px solid var(--kd-border);">
                        <div>
                            <div class="small text-muted" data-i18n="lbl_est_fee"><?= Yii::t('app', 'Estimated delivery fee') ?></div>
                            <div class="d-flex align-items-baseline gap-2">
                                <span class="fs-4 fw-bold font-mono" id="liveFeeDisplay">$2.25</span>
                                <span class="small text-muted font-mono" id="liveFeeSub">(9,225 ៛)</span>
                            </div>
                        </div>
                        <button type="submit" class="btn kd-btn-teal px-4 py-2" data-i18n="btn_book_delivery">
                            <i class="bi bi-send-check me-1"></i><?= Yii::t('app', 'Book delivery') ?>
                        </button>
                    </div>
                    <?php ActiveForm::end(); ?>
                </div>
            </div>

            <!-- Right Column (5 cols): Live Shipment Tracking Panel -->
            <div class="col-lg-5">
                <div class="kd-card p-3 p-md-4">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <h2 class="h6 fw-bold mb-0 d-flex align-items-center gap-2">
                            <i class="bi bi-geo-alt-fill" style="color:var(--kd-teal);"></i>
                            <span data-i18n="track_title"><?= Yii::t('app', 'Live shipment tracking') ?></span>
                        </h2>
                        <span class="font-mono small text-muted">/track</span>
                    </div>

                    <!-- Search Input -->
                    <div class="input-group mb-2">
                        <input type="text" class="form-control font-mono" id="trackSearchInput" placeholder="KMP-2026-8401" value="KMP-2026-8401">
                        <button class="btn kd-btn-teal px-3" type="button" onclick="kampu.searchTracking()">
                            <i class="bi bi-search"></i>
                        </button>
                    </div>

                    <!-- Quick Demo Tracking Chips -->
                    <div class="d-flex flex-wrap gap-1 mb-3" id="demoTrackingChips"></div>

                    <!-- Dynamic Tracking Details Container -->
                    <div id="trackingResultBody"></div>
                </div>
            </div>

        </div>
    </div>
</section>

<!-- Bakong KHQR / ABA PayWay Payment Modal -->
<div class="modal fade" id="paymentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 400px;">
        <div class="modal-content border-0 rounded-4 overflow-hidden shadow">
            <div class="p-3 text-white d-flex align-items-center justify-content-between" id="payModalHeader" style="background: var(--kd-red);">
                <div class="fw-bold d-flex align-items-center gap-2">
                    <i class="bi bi-qr-code"></i>
                    <span id="payModalTitle" data-i18n="pay_bakong_khqr"><?= Yii::t('app', 'Bakong KHQR Payment') ?></span>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="<?= Yii::t('app', 'Close') ?>"></button>
            </div>
            <div class="modal-body text-center p-4">
                <div class="small text-muted mb-1">KampuDelivery Co., Ltd.</div>
                <div class="fs-3 fw-bold font-mono mb-3" id="payModalAmount">$2.25</div>
                <div class="d-inline-block p-3 border rounded-3 bg-white mb-3">
                    <svg width="160" height="160" viewBox="0 0 160 160" aria-label="KHQR Code">
                        <rect width="160" height="160" fill="#FFFFFF"/>
                        <g fill="#0F172A">
                            <rect x="10" y="10" width="38" height="38" rx="4"/>
                            <rect x="16" y="16" width="26" height="26" fill="#FFFFFF"/>
                            <rect x="22" y="22" width="14" height="14"/>
                            <rect x="112" y="10" width="38" height="38" rx="4"/>
                            <rect x="118" y="16" width="26" height="26" fill="#FFFFFF"/>
                            <rect x="124" y="22" width="14" height="14"/>
                            <rect x="10" y="112" width="38" height="38" rx="4"/>
                            <rect x="16" y="118" width="26" height="26" fill="#FFFFFF"/>
                            <rect x="22" y="124" width="14" height="14"/>
                            <rect x="58" y="12" width="10" height="10"/><rect x="76" y="12" width="10" height="10"/><rect x="94" y="22" width="10" height="10"/>
                            <rect x="58" y="34" width="10" height="10"/><rect x="84" y="34" width="10" height="10"/>
                            <rect x="12" y="58" width="10" height="10"/><rect x="34" y="68" width="10" height="10"/><rect x="58" y="58" width="10" height="10"/>
                            <rect x="112" y="58" width="10" height="10"/><rect x="136" y="68" width="10" height="10"/>
                            <rect x="12" y="88" width="10" height="10"/><rect x="34" y="88" width="10" height="10"/><rect x="112" y="88" width="10" height="10"/>
                            <rect x="136" y="96" width="10" height="10"/><rect x="58" y="114" width="10" height="10"/><rect x="84" y="114" width="10" height="10"/>
                            <rect x="112" y="114" width="14" height="14"/><rect x="134" y="134" width="14" height="14"/><rect x="68" y="136" width="14" height="14"/>
                        </g>
                        <circle cx="80" cy="80" r="16" fill="#DC2626"/>
                        <text x="80" y="85" text-anchor="middle" fill="#FFFFFF" font-size="13" font-weight="700" font-family="Plus Jakarta Sans">$</text>
                    </svg>
                </div>
                <div class="small text-muted mb-3">
                    <?= Yii::t('app', 'Scan with ABA Mobile, Acleda, or any Bakong app.') ?>
                    <br><span class="font-mono" id="payModalOrderCode">KMP-2026-XXXX</span>
                </div>
                <button type="button" class="btn kd-btn-teal w-100 py-2" onclick="kampu.confirmDigitalPayment()">
                    <i class="bi bi-check-circle me-1"></i>
                    <span data-i18n="btn_simulate_paid"><?= Yii::t('app', 'Simulate Payment Paid') ?></span>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Toast Container -->
<div class="toast-container position-fixed bottom-0 end-0 p-3" id="toastContainer" style="z-index: 1090;"></div>

<script>
/* Customer portal page JS — matches prototype behavior, wired to Yii2 CSRF/endpoints. */
(function () {
    const KHR_RATE = 4100;
    const baseFee = parseFloat('<?= $baseFee ?>');
    const perKm = parseFloat('<?= $perKm ?>');

    const kampu = {
        lang: 'en',
        currency: 'USD',
        customerMode: 'guest',
        selectedPayment: 'bakong_khqr',
        activeTrackCode: 'KMP-2026-8401',
        pendingPayOrderId: null,
    };

    function t(key) {
        const map = {
            'cust_title': '<?= Yii::t('app', 'Send a parcel across Phnom Penh') ?>',
            'cust_subtitle': '<?= Yii::t('app', 'Instant fee estimate, live driver tracking, and Bakong KHQR or COD payment.') ?>',
            'mode_guest': '<?= Yii::t('app', 'Continue as Guest') ?>',
            'mode_account': '<?= Yii::t('app', 'Customer Account') ?>',
            'guest_notice_title': '<?= Yii::t('app', 'No account required') ?>',
            'guest_notice_desc': '<?= Yii::t('app', 'You will receive a tracking number and a secure guest access token immediately after booking.') ?>',
            'saved_addr_hint': '<?= Yii::t('app', 'Quick-fill saved Phnom Penh address:') ?>',
            'sec_pickup': '<?= Yii::t('app', 'Pickup details') ?>',
            'sec_dropoff': '<?= Yii::t('app', 'Drop-off details') ?>',
            'sec_package': '<?= Yii::t('app', 'Package & speed') ?>',
            'sec_payment': '<?= Yii::t('app', 'Payment method') ?>',
            'lbl_sender_name': '<?= Yii::t('app', 'Sender name') ?>',
            'lbl_sender_phone': '<?= Yii::t('app', 'Sender phone') ?>',
            'lbl_pickup_khan': '<?= Yii::t('app', 'Pickup Khan') ?>',
            'lbl_pickup_street': '<?= Yii::t('app', 'Street & building') ?>',
            'lbl_recipient_name': '<?= Yii::t('app', 'Recipient name') ?>',
            'lbl_recipient_phone': '<?= Yii::t('app', 'Recipient phone') ?>',
            'lbl_dropoff_khan': '<?= Yii::t('app', 'Drop-off Khan') ?>',
            'lbl_dropoff_street': '<?= Yii::t('app', 'Street & landmark') ?>',
            'lbl_pkg_size': '<?= Yii::t('app', 'Package size') ?>',
            'lbl_speed': '<?= Yii::t('app', 'Delivery speed') ?>',
            'lbl_cod_amount': '<?= Yii::t('app', 'COD amount to collect from recipient (USD)') ?>',
            'lbl_est_fee': '<?= Yii::t('app', 'Estimated delivery fee') ?>',
            'btn_book_delivery': '<?= Yii::t('app', 'Book delivery') ?>',
            'track_title': '<?= Yii::t('app', 'Live shipment tracking') ?>',
            'pay_bakong_khqr': '<?= Yii::t('app', 'Bakong KHQR') ?>',
            'pay_aba_payway': '<?= Yii::t('app', 'ABA PayWay') ?>',
            'pay_cod': '<?= Yii::t('app', 'COD') ?>',
            'pay_cash': '<?= Yii::t('app', 'Cash') ?>',
            'btn_simulate_paid': '<?= Yii::t('app', 'Simulate Payment Paid') ?>',
        };
        return map[key] || key;
    }

    function formatMoney(usd) {
        if (kampu.currency === 'KHR') {
            const khr = Math.round(usd * KHR_RATE);
            return khr.toLocaleString('en-US') + ' ៛';
        }
        return '$' + Number(usd).toFixed(2);
    }

    function formatAltMoney(usd) {
        if (kampu.currency === 'KHR') {
            return '($' + Number(usd).toFixed(2) + ')';
        }
        return '(' + Math.round(usd * KHR_RATE).toLocaleString('en-US') + ' ៛)';
    }

    kampu.setLanguage = function (lang) {
        kampu.lang = lang;
        document.getElementById('langEnBtn').classList.toggle('active', lang === 'en');
        document.getElementById('langKmBtn').classList.toggle('active', lang === 'km');
        document.querySelectorAll('[data-i18n]').forEach(el => {
            el.textContent = t(el.dataset.i18n);
        });
    };

    kampu.setCurrency = function (cur) {
        kampu.currency = cur;
        document.getElementById('curUsdBtn').classList.toggle('active', cur === 'USD');
        document.getElementById('curKhrBtn').classList.toggle('active', cur === 'KHR');
        kampu.updateFeeEstimate();
    };

    kampu.setCustomerMode = function (mode) {
        kampu.customerMode = mode;
        document.getElementById('modeGuestBtn').classList.toggle('active', mode === 'guest');
        document.getElementById('modeAccountBtn').classList.toggle('active', mode === 'account');
        document.getElementById('guestNoticeBanner').classList.toggle('d-none', mode !== 'guest');
        document.getElementById('accountSavedBar').classList.toggle('d-none', mode !== 'account');
        if (mode === 'account') {
            document.getElementById('senderName').value = 'Sreyneath Chan';
            document.getElementById('senderPhone').value = '012 884 920';
        }
        const userName = document.getElementById('topbarUserName');
        const userRole = document.getElementById('topbarUserRole');
        if (userName) userName.textContent = mode === 'account' ? 'Sreyneath Chan' : 'Guest Visitor';
        if (userRole) userRole.textContent = mode === 'account' ? '<?= Yii::t('app', 'Customer') ?>' : '<?= Yii::t('app', 'Guest') ?>';
    };

    kampu.applySavedAddress = function (khan, street) {
        document.getElementById('pickupKhan').value = khan;
        document.getElementById('pickupStreet').value = street;
        kampu.updateFeeEstimate();
        kampu.showToast('Filled saved address: ' + khan);
    };

    kampu.selectPayment = function (method, el) {
        kampu.selectedPayment = method;
        document.querySelectorAll('.kd-option-card[data-pay]').forEach(c => c.classList.remove('selected'));
        el.classList.add('selected');
        document.getElementById('codAmountWrap').classList.toggle('d-none', method !== 'cod');
        // Keep the form's hidden field in sync so the server records the choice.
        const pmInput = document.getElementById('paymentMethodInput');
        if (pmInput) pmInput.value = method;
    };

    kampu.calculateFeeUsd = function () {
        const speedMap = { express: 3.00, sameday: 1.75, standard: 1.25 };
        const sizeMap = { doc: 0.00, small: 0.50, medium: 1.25, heavy: 3.00 };
        const pickup = document.getElementById('pickupKhan').value;
        const dropoff = document.getElementById('dropoffKhan').value;
        const zoneExtra = pickup === dropoff ? 0 : 0.50;
        return speedMap[document.getElementById('deliverySpeed').value] +
               sizeMap[document.getElementById('pkgSize').value] +
               zoneExtra;
    };

    kampu.updateFeeEstimate = function () {
        const fee = kampu.calculateFeeUsd();
        document.getElementById('liveFeeDisplay').textContent = formatMoney(fee);
        document.getElementById('liveFeeSub').textContent = formatAltMoney(fee);
    };

    kampu.showToast = function (message, type = 'teal') {
        const container = document.getElementById('toastContainer');
        const bg = type === 'danger' ? 'text-bg-danger' : (type === 'warning' ? 'text-bg-warning' : 'text-bg-dark');
        const el = document.createElement('div');
        el.className = `toast align-items-center ${bg} border-0 rounded-3`;
        el.setAttribute('role', 'alert');
        el.innerHTML = `
            <div class="d-flex">
                <div class="toast-body small fw-semibold">${message}</div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
            </div>`;
        container.appendChild(el);
        const toast = new bootstrap.Toast(el, { delay: 3200 });
        toast.show();
        el.addEventListener('hidden.bs.toast', () => el.remove());
    };

    kampu.handleCreateBooking = async function (e) {
        e.preventDefault();

        const form = e.target;
        const feeUsd = kampu.calculateFeeUsd();
        const paymentMethod = kampu.selectedPayment;

        // Build form payload
        const formData = new FormData(form);

        // Show booking in progress
        const submitBtn = form.querySelector('button[type="submit"]');
        const btnText = submitBtn.textContent;
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="bi bi-hourglass-split me-1"></i><?= Yii::t('app', 'Booking...') ?>';

        try {
            const response = await fetch(form.getAttribute('action'), {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
            });

            const data = await response.json();

            if (!response.ok || !data.ok) {
                throw new Error(data.message || '<?= Yii::t('app', 'Booking failed. Please try again.') ?>');
            }

            // Success: store tracking code and redirect to /track/{tracking}
            kampu.activeTrackCode = data.tracking;
            document.getElementById('trackSearchInput').value = data.tracking;

            if (paymentMethod === 'bakong_khqr' || paymentMethod === 'aba_payway') {
                // Show payment modal with real order details
                kampu.pendingPayOrderId = data.order_id;
                const isAba = paymentMethod === 'aba_payway';
                document.getElementById('payModalHeader').style.background = isAba ? '#005A8D' : 'var(--kd-red)';
                document.getElementById('payModalTitle').textContent = isAba ? '<?= Yii::t('app', 'ABA PayWay Checkout') ?>' : '<?= Yii::t('app', 'Bakong KHQR Payment') ?>';
                document.getElementById('payModalAmount').textContent = formatMoney(feeUsd);
                document.getElementById('payModalOrderCode').textContent = data.tracking;
                new bootstrap.Modal(document.getElementById('paymentModal')).show();
            } else {
                kampu.showToast('<?= Yii::t('app', 'Order booked!') ?> Tracking: ' + data.tracking + ' · <?= Yii::t('app', 'Go to Admin to assign a driver.') ?>');
            }

            form.reset();
            kampu.updateFeeEstimate();
        } catch (err) {
            kampu.showToast(err.message, 'danger');
            console.error(err);
        } finally {
            submitBtn.disabled = false;
            submitBtn.textContent = btnText;
        }

        return false;
    };

    kampu.confirmDigitalPayment = function () {
        bootstrap.Modal.getInstance(document.getElementById('paymentModal')).hide();
        kampu.showToast('Payment confirmed for order ' + kampu.activeTrackCode + '!');
    };

    kampu.searchTracking = function () {
        const code = document.getElementById('trackSearchInput').value.trim().toUpperCase();
        kampu.activeTrackCode = code;
        document.getElementById('trackSearchInput').value = code;
        const url = new URL(window.location.origin + '<?= Url::toRoute(['/track']) ?>');
        url.searchParams.set('t', code);
        window.location.href = url.toString();
    };

    function renderBarcodeSvg(code) {
        let bars = '';
        let x = 8;
        for (let i = 0; i < 42; i++) {
            const w = ((code.charCodeAt(i % code.length) + i) % 3 === 0) ? 3 : 1.5;
            bars += `<rect x="${x}" y="4" width="${w}" height="34" fill="#0F172A"/>`;
            x += w + (((i + 1) % 2 === 0) ? 2 : 1.5);
        }
        return `<svg viewBox="0 0 ${Math.max(x + 8, 180)} 42" class="w-100" style="max-height:42px;">${bars}</svg>`;
    }

    // Real tracking data passed from SiteController::actionIndex() (no mock arrays).
    const trackingChipsRaw = <?= $trackingChips !== null ? json_encode($trackingChips) : '[]' ?>;
    const trackingChipsByCode = {};
    trackingChipsRaw.forEach(c => { trackingChipsByCode[c.code] = c; });

    const statusLabelMap = {
        10: '<?= Yii::t('app', 'Order placed & confirmed') ?>',
        20: '<?= Yii::t('app', 'Confirmed') ?>',
        30: '<?= Yii::t('app', 'Ready for dispatch') ?>',
        40: '<?= Yii::t('app', 'Driver assigned') ?>',
        50: '<?= Yii::t('app', 'Driver accepted') ?>',
        60: '<?= Yii::t('app', 'Going to pickup') ?>',
        70: '<?= Yii::t('app', 'Picked up from sender') ?>',
        80: '<?= Yii::t('app', 'In transit across Phnom Penh') ?>',
        90: '<?= Yii::t('app', 'Arrived at customer') ?>',
        100: '<?= Yii::t('app', 'Delivered with POD') ?>',
        110: '<?= Yii::t('app', 'Failed') ?>',
        120: '<?= Yii::t('app', 'Returned to sender') ?>',
        130: '<?= Yii::t('app', 'Cancelled') ?>',
    };

    function renderTrackingPanel() {
        const chipsWrap = document.getElementById('demoTrackingChips');
        const container = document.getElementById('trackingResultBody');

        // Build chips from real data.
        chipsWrap.innerHTML = trackingChipsRaw.slice(0, 6).map(c => {
            const statusCls = c.status === 100 ? 'kd-badge-delivered' : (c.status === 110 ? 'kd-badge-failed' : 'kd-badge-pending');
            return `
                <button type="button" class="btn btn-sm font-mono py-0 px-2 border" style="font-size:0.74rem; opacity:0.85;" onclick="kampu.searchTrackingByCode('${c.code}')"
                    title="<?= Yii::t('app', 'Track') ?>: ${c.code}">
                    ${c.code}
                </button>`;
        }).join('') || `<span class="small text-muted"><?= Yii::t('app', 'No recent shipments') ?></span>`;

        const order = trackingChipsByCode[kampu.activeTrackCode] || null;

        if (!order) {
            container.innerHTML = `<div class="p-4 text-center text-muted small border rounded-3">
                <div class="mb-2">&#128680;</div>
                <div><?= Yii::t('app', 'No shipment found') ?></div>
                <div class="small mt-1"><?= Yii::t('app', 'Enter your waybill tracking number on /track') ?></div>
            </div>`;
            return;
        }

        const statusKey = (order.status || 10).toString();
        const statusLabel = statusLabelMap[statusKey] || '<?= Yii::t('app', 'Unknown') ?>';
        const statusCls = order.status === 100 ? 'status-delivered' : (order.status === 110 ? 'status-failed' : 'status-in_transit');

        container.innerHTML = `
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-3 mb-3 border-bottom">
                <div>
                    <div class="font-mono fw-bold">${order.code}</div>
                    <div class="small text-muted"><?= Yii::t('app', 'Customer') ?>: ${String(order.customer ?? '—')}</div>
                </div>
                <div class="d-flex flex-column align-items-end gap-1">
                    <span class="kd-status ${statusCls}"><span class="kd-status-dot"></span><?= Html::encode(Yii::t('app', 'Status')) ?>: ${statusLabel}</span>
                    <span class="badge rounded-pill" style="background:var(--kd-amber-soft);color:#B45309;"><?= Yii::t('app', 'COD') ?></span>
                </div>
            </div>

            <div class="rounded-3 overflow-hidden border mb-3 position-relative" style="background:#EFF6FF;">
                <svg viewBox="0 0 340 160" class="w-100 d-block" aria-label="Live Route Map">
                    <path d="M 275 0 Q 285 70 305 160 L 340 160 L 340 0 Z" fill="#BFDBFE"/>
                    <path d="M 65 120 Q 155 95 285 52" stroke="#0D9488" stroke-width="3" stroke-dasharray="6 4" fill="none"/>
                    <circle cx="65" cy="120" r="6" fill="#0F172A"/>
                    <circle cx="285" cy="52" r="6" fill="#16A34A"/>
                    <circle cx="225" cy="68" r="11" fill="#0D9488" class="map-pulse"/>
                    <circle cx="225" cy="68" r="6" fill="#0D9488" stroke="#FFFFFF" stroke-width="2"/>
                </svg>
                <div class="position-absolute bottom-0 start-0 m-2 px-2 py-1 rounded-2 bg-white border small fw-semibold" style="font-size:0.74rem;">
                    <i class="bi bi-clock text-teal me-1" style="color:var(--kd-teal);"></i>
                    <?= Yii::t('app', 'Route estimated') ?>
                </div>
            </div>

            <div class="kd-timeline mb-3">
                ${['<?= Yii::t('app', 'Order placed') ?>', '<?= Yii::t('app', 'Driver assigned') ?>', '<?= Yii::t('app', 'Picked up') ?>', '<?= Yii::t('app', 'In transit') ?>', '<?= Yii::t('app', 'Delivered') ?>'].map((s, idx) => {
                    const cls = idx < 3 ? 'done' : (idx === 3 ? 'current' : '');
                    return `
                        <div class="kd-timeline-step ${cls}">
                            <span class="kd-timeline-marker"><i class="bi bi-check"></i></span>
                            <div class="small fw-semibold">${s}</div>
                        </div>`;
                }).join('')}
            </div>

            <div class="p-3 rounded-3 border bg-light text-center">
                <div class="small text-muted mb-1"><?= Yii::t('app', 'Recipient pickup barcode') ?></div>
                ${renderBarcodeSvg(order.code)}
                <div class="font-mono small fw-semibold mt-1">${order.code}</div>
            </div>
        `;
    }

    kampu.searchTrackingByCode = function (code) {
        kampu.activeTrackCode = code;
        document.getElementById('trackSearchInput').value = code;
        renderTrackingPanel();
    };

    // Expose globally — merge with the shared kampu (from kampudispatch-shared.js)
    // to preserve shared helpers (formatMoney, openKhqrModal, initSignatureCanvas, etc.)
    if (window.kampu && typeof Object.assign === 'function') {
        Object.assign(window.kampu, kampu);
    } else {
        window.kampu = kampu;
    }

    document.addEventListener('DOMContentLoaded', () => {
        kampu.updateFeeEstimate();
        renderTrackingPanel();
    });
})();
</script>
