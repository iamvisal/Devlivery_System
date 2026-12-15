<?php

declare(strict_types=1);

/** @var yii\web\View $this */

use common\models\DeliveryZone;
use common\models\PricingRule;
use common\widgets\MoneyDisplayWidget;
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
                                <span class="badge text-bg-dark"><?= Yii::t('app', 'Saved account') ?></span>
                                <span class="fw-semibold" style="font-size:0.88rem;"><?= Yii::$app->user->isGuest ? Yii::t('app', 'Customer') : Html::encode(Yii::$app->user->identity->username ?? Yii::t('app', 'Customer')) ?></span>
                            </div>
                            <span class="text-muted" style="font-size:0.78rem;" data-i18n="saved_addr_hint"><?= Yii::t('app', 'Quick-fill a Phnom Penh address:') ?></span>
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
                        <span class="badge rounded-pill" style="background:var(--kd-teal);">1</span>
                        <span data-i18n="sec_pickup"><?= Yii::t('app', 'Pickup details') ?></span>
                    </h2>
                    <div class="row g-3 mb-4">
                        <div class="col-sm-6">
                            <?= \common\widgets\FormInputWidget::widget([
                                'name' => 'sender_name', 'value' => 'Sreyneath Chan',
                                'type' => 'text', 'label' => Yii::t('app', 'Sender name'),
                                'icon' => 'bi-person', 'placeholder' => Yii::t('app', 'e.g. Dara Sok'),
                                'required' => true,
                                'options' => ['id' => 'senderName'],
                            ]) ?>
                        </div>
                        <div class="col-sm-6">
                            <?= \common\widgets\FormInputWidget::widget([
                                'name' => 'sender_phone', 'value' => '012 884 920',
                                'type' => 'tel', 'label' => Yii::t('app', 'Sender phone'),
                                'icon' => 'bi-telephone', 'placeholder' => Yii::t('app', '012 345 678'),
                                'required' => true,
                                'options' => ['id' => 'senderPhone', 'class' => 'form-control font-mono'],
                            ]) ?>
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
                            <?= \common\widgets\FormInputWidget::widget([
                                'name' => 'pickup_street', 'value' => 'St. 302 #18',
                                'type' => 'text', 'label' => Yii::t('app', 'Street & building'),
                                'icon' => 'bi-geo-alt', 'placeholder' => Yii::t('app', 'St. 278, House #12'),
                                'required' => true,
                                'options' => ['id' => 'pickupStreet'],
                            ]) ?>
                        </div>
                    </div>

                    <!-- Recipient & Dropoff -->
                    <h2 class="h6 fw-bold mb-3 d-flex align-items-center gap-2">
                        <span class="badge rounded-pill" style="background:var(--kd-teal);">2</span>
                        <span data-i18n="sec_dropoff"><?= Yii::t('app', 'Drop-off details') ?></span>
                    </h2>
                    <div class="row g-3 mb-4">
                        <div class="col-sm-6">
                            <?= \common\widgets\FormInputWidget::widget([
                                'name' => 'recipient_name', 'value' => 'Bopha Lim',
                                'type' => 'text', 'label' => Yii::t('app', 'Recipient name'),
                                'icon' => 'bi-person', 'placeholder' => Yii::t('app', 'e.g. Bopha Lim'),
                                'required' => true,
                                'options' => ['id' => 'recipientName'],
                            ]) ?>
                        </div>
                        <div class="col-sm-6">
                            <?= \common\widgets\FormInputWidget::widget([
                                'name' => 'recipient_phone', 'value' => '098 441 209',
                                'type' => 'tel', 'label' => Yii::t('app', 'Recipient phone'),
                                'icon' => 'bi-telephone', 'placeholder' => Yii::t('app', '098 765 432'),
                                'required' => true,
                                'options' => ['id' => 'recipientPhone', 'class' => 'form-control font-mono'],
                            ]) ?>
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
                            <?= \common\widgets\FormInputWidget::widget([
                                'name' => 'dropoff_street', 'value' => 'St. 315 #45',
                                'type' => 'text', 'label' => Yii::t('app', 'Street & landmark'),
                                'icon' => 'bi-geo-alt', 'placeholder' => Yii::t('app', 'St. 315, Near TK Avenue'),
                                'required' => true,
                                'options' => ['id' => 'dropoffStreet'],
                            ]) ?>
                        </div>
                    </div>

                    <!-- Package Size & Delivery Speed -->
                    <h2 class="h6 fw-bold mb-3 d-flex align-items-center gap-2">
                        <span class="badge rounded-pill" style="background:var(--kd-teal);">3</span>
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
                        <?= \common\widgets\FormInputWidget::widget([
                            'name' => 'cod_amount', 'value' => '25.00',
                            'type' => 'number', 'label' => Yii::t('app', 'COD amount to collect from recipient (USD)'),
                            'suffix' => 'USD',
                            'options' => ['id' => 'codAmountInput', 'step' => '0.50', 'min' => '0', 'class' => 'form-control font-mono'],
                        ]) ?>
                    </div>

                    <!-- Live Fee Calculator Bar & Submit -->
                    <div class="p-3 rounded-3 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3 mt-4"
                         style="background: var(--kd-bg); border: 1px solid var(--kd-border);">
                        <div>
                            <div class="small text-muted" data-i18n="lbl_est_fee"><?= Yii::t('app', 'Estimated delivery fee') ?></div>
                            <div class="d-flex align-items-baseline gap-2">
                                <?= MoneyDisplayWidget::widget([
                                    'amount' => 2.25,
                                    'htmlOptions' => ['id' => 'liveFeeDisplay', 'class' => 'fs-4 fw-bold'],
                                ]) ?>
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
                        <input type="text" class="form-control font-mono" id="trackSearchInput" placeholder="<?= Yii::t('app', 'Enter tracking number') ?>" value="<?= Html::encode($trackingChips[0]['code'] ?? '') ?>">
                        <button class="btn kd-btn-teal px-3" type="button" onclick="kampu.searchTracking()">
                            <i class="bi bi-search"></i>
                        </button>
                    </div>

                    <!-- Recent tracking chips -->
                    <div class="d-flex flex-wrap gap-1 mb-3" id="demoTrackingChips"></div>

                    <!-- Dynamic Tracking Details Container -->
                    <div id="trackingResultBody"></div>
                </div>
            </div>

        </div>
    </div>
</section>

<!-- Digital payments (Bakong KHQR / ABA PayWay) now go through the real
     /checkout/pay page instead of a fake on-page "Simulate Payment Paid" modal. -->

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
        activeTrackCode: <?= json_encode($trackingChips[0]['code'] ?? '') ?>,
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
            'saved_addr_hint': '<?= Yii::t('app', 'Quick-fill a Phnom Penh address:') ?>',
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
        const root = document.getElementById('liveFeeDisplay');
        const usdText = '$' + Number(fee).toFixed(2);
        const khrText = Math.round(fee * KHR_RATE).toLocaleString('en-US') + ' ៛';
        root.dataset.usd = usdText;
        root.dataset.khr = khrText;
        root.querySelector('.kd-money-base').textContent = usdText;
        root.querySelector('.kd-money-alt').textContent = khrText;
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
        e.stopImmediatePropagation();

        const form = e.target;
        const feeUsd = kampu.calculateFeeUsd();
        const paymentMethod = kampu.selectedPayment;

        // Build form payload.
        // NOTE: send urlencoded (not multipart FormData) — Yii2 does not parse
        // multipart bodies into $_POST, so CSRF validation would fail with 400.
        const params = new URLSearchParams(new FormData(form));

        // Show booking in progress
        const submitBtn = form.querySelector('button[type="submit"]');
        const btnText = submitBtn.textContent;
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="bi bi-hourglass-split me-1"></i><?= Yii::t('app', 'Booking...') ?>';

        try {
            const response = await fetch(form.getAttribute('action'), {
                method: 'POST',
                body: params.toString(),
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                    '<?= Yii::$app->request->csrfParam ?>': '<?= Yii::$app->request->getCsrfToken() ?>',
                },
            });

            const data = await response.json();

            if (!response.ok || !data.ok) {
                throw new Error(data.message || '<?= Yii::t('app', 'Booking failed. Please try again.') ?>');
            }

            // Success: store tracking code and redirect to /track/{tracking}
            kampu.activeTrackCode = data.tracking;
            document.getElementById('trackSearchInput').value = data.tracking;

            // For guest bookings, the server authorizes this browser session for the created order.
            // Send the user to real checkout so payment is created/verified by backend (no fake modal confirmation).
            const checkoutUrl = '<?= Url::toRoute(['checkout/pay']) ?>' + '?order_id=' + encodeURIComponent(data.order_id);
            const trackUrl = '<?= Url::toRoute(['/track']) ?>' + '?t=' + encodeURIComponent(data.tracking);
            kampu.showToast('<?= Yii::t('app', 'Order booked!') ?> Tracking: ' + data.tracking);
            window.location.href = checkoutUrl;
            return false;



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

        // Wire the AJAX booking handler (urlencoded fetch) in the CAPTURE phase.
        // Attaching in capture lets the handler's e.preventDefault() reliably
        // cancel the browser's implicit (native) form submission; a bubble-phase
        // listener does not, which otherwise races a native document POST.
        // The hidden CSRF input still makes the native POST a valid JS-disabled
        // fallback.
        const bookingForm = document.getElementById('bookingForm');
        if (bookingForm) {
            bookingForm.addEventListener('submit', kampu.handleCreateBooking, true);
        }
    });
})();
</script>
