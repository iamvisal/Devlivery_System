<?php

declare(strict_types=1);

/** @var yii\web\View $this */

use common\models\DeliveryZone;
use common\models\PricingRule;
use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = Yii::t('app', 'Satya Delivery') . ' | ' . Yii::t('app', 'Track your delivery');

$zones = DeliveryZone::find()->where(['status' => DeliveryZone::STATUS_ACTIVE])->orderBy(['zone_code' => SORT_ASC])->all();
$zoneOptions = [];
foreach ($zones as $z) {
    $zoneOptions[] = ['value' => $z->zone_code, 'label' => $z->name];
}
if ($zoneOptions === []) {
    $zoneOptions = [
        ['value' => 'BKK1', 'label' => 'BKK1'],
        ['value' => 'Daun Penh', 'label' => 'Daun Penh'],
        ['value' => 'Toul Kork', 'label' => 'Toul Kork'],
        ['value' => 'Sen Sok', 'label' => 'Sen Sok'],
        ['value' => 'Mean Chey', 'label' => 'Mean Chey'],
        ['value' => 'Chroy Changvar', 'label' => 'Chroy Changvar'],
    ];
}

$baseFee = 2.50;
$perKm = 0.35;

?>
<!-- Public Hero: Tracking Lookup -->
<div class="kd-panel p-4 mb-4">
    <div class="row align-items-center g-3">
        <div class="col-lg-6">
            <h1 class="h4 fw-bold mb-1" data-i18n="cust_hero_title"><?= Yii::t('app', 'Track your Phnom Penh delivery') ?></h1>
            <p class="text-muted mb-0 small" data-i18n="cust_hero_sub"><?= Yii::t('app', 'Enter your waybill tracking number for real-time status updates and Proof of Delivery.') ?></p>
        </div>
        <div class="col-lg-6">
            <div class="input-group">
                <span class="input-group-text bg-white"><i class="bi bi-upc-scan text-muted"></i></span>
                <input type="text" id="customerTrackInput" class="form-control font-mono-tabular fw-semibold"
                       value="<?= Html::encode(Yii::$app->request->get('t', 'TRK-8842K')) ?>"
                       placeholder="e.g. TRK-8842K" />
                <button class="btn btn-primary px-4" type="button" onclick="kampuTrackParcel()">
                    <span data-i18n="btn_track"><?= Yii::t('app', 'Track parcel') ?></span>
                </button>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2 mt-2 small">
                <span class="text-muted"><?= Yii::t('app', 'Sample waybills') ?>:</span>
                <?php foreach (['TRK-8842K', 'TRK-9015M', 'TRK-7721P'] as $code): ?>
                    <button type="button" class="btn btn-sm btn-default-waybill font-mono-tabular py-0 px-2"
                            onclick="kampuQuickTrack('<?= $code ?>')"><?= $code ?></button>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Left: Live Tracking Result Card -->
    <div class="col-lg-7">
        <div class="kd-panel h-100" id="customerTrackResult">
            <!-- Populated dynamically via JS -->
        </div>
    </div>

    <!-- Right: Estimate Fee & Book Delivery -->
    <div class="col-lg-5">
        <div class="kd-panel">
            <div class="kd-panel-header">
                <span class="fw-semibold" data-i18n="book_title"><?= Yii::t('app', 'Estimate fee & book delivery') ?></span>
                <span class="badge bg-light text-dark border font-mono-tabular">USD / KHR</span>
            </div>
            <form class="p-3" id="quickBookForm" onsubmit="return kampuHandleCreateOrder(event)">
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small fw-medium mb-1"><?= Yii::t('app', 'Pickup district') ?></label>
                        <select class="form-select form-select-sm" id="bookPickupDistrict" onchange="kampuUpdateFeeEstimate()">
                            <?php foreach ($zoneOptions as $z): ?>
                                <option value="<?= Html::encode($z['value']) ?>" <?= $z['value'] === 'BKK1' ? 'selected' : '' ?>>
                                    <?= Html::encode($z['label']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-medium mb-1"><?= Yii::t('app', 'Dropoff district') ?></label>
                        <select class="form-select form-select-sm" id="bookDropoffDistrict" onchange="kampuUpdateFeeEstimate()">
                            <?php foreach ($zoneOptions as $z): ?>
                                <option value="<?= Html::encode($z['value']) ?>" <?= $z['value'] === 'Toul Kork' ? 'selected' : '' ?>>
                                    <?= Html::encode($z['label']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="mb-2">
                    <label class="form-label small fw-medium mb-1"><?= Yii::t('app', 'Sender / Customer name') ?></label>
                    <input type="text" class="form-control form-control-sm" id="bookCustomerName"
                           placeholder="e.g. Vanna Boutique" required value="Sovannara Coffee" />
                </div>

                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small fw-medium mb-1"><?= Yii::t('app', 'Weight (kg)') ?></label>
                        <input type="number" step="0.5" min="0.5" max="50" class="form-control form-control-sm font-mono-tabular"
                               id="bookWeight" value="2.0" oninput="kampuUpdateFeeEstimate()" />
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-medium mb-1"><?= Yii::t('app', 'Vehicle type') ?></label>
                        <select class="form-select form-select-sm" id="bookVehicle" onchange="kampuUpdateFeeEstimate()">
                            <option value="Moto"><?= Yii::t('app', 'Moto (up to 15kg)') ?></option>
                            <option value="TukTuk"><?= Yii::t('app', 'TukTuk (up to 80kg)') ?></option>
                            <option value="Van"><?= Yii::t('app', 'Van (bulk)') ?></option>
                        </select>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-medium mb-1"><?= Yii::t('app', 'Payment method') ?></label>
                    <select class="form-select form-select-sm" id="bookPaymentMethod">
                        <option value="bakong_khqr"><?= Yii::t('app', 'Bakong KHQR (Instant USD)') ?></option>
                        <option value="aba_payway_modal"><?= Yii::t('app', 'ABA PayWay Checkout 2.0') ?></option>
                        <option value="cod"><?= Yii::t('app', 'Cash on Delivery (COD)') ?></option>
                    </select>
                </div>

                <!-- Live Fee Estimate Box -->
                <div class="p-3 rounded border mb-3" style="background: var(--kd-canvas);">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="small text-muted"><?= Yii::t('app', 'Estimated delivery fee') ?></span>
                        <div class="text-end">
                            <div class="fw-bold font-mono-tabular fs-5 text-dark" id="estimateUsd">$2.50</div>
                            <div class="small text-muted font-mono-tabular" id="estimateKhr">10,250 ៛</div>
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-send-check me-1"></i><span data-i18n="btn_create_order"><?= Yii::t('app', 'Create order') ?></span>
                </button>
            </form>
        </div>
    </div>
</div>

<!-- Bakong KHQR Payment Modal -->
<div class="modal fade" id="khqrModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow overflow-hidden">
            <div class="kd-khqr-card border-0">
                <div class="kd-khqr-header">
                    <span class="fw-bold">KHQR</span>
                    <span class="small font-mono-tabular">ABA PayWay · USD</span>
                </div>
                <div class="p-3 text-center">
                    <div class="small text-muted mb-1"><?= Yii::t('app', 'KampuDispatch Logistics Co.') ?></div>
                    <div class="h4 fw-bold font-mono-tabular mb-0" id="khqrAmountUsd">$2.50</div>
                    <div class="small text-muted font-mono-tabular mb-3" id="khqrAmountKhr">10,250 ៛</div>

                    <!-- Stylized SVG QR Code -->
                    <div class="d-inline-block p-2 border rounded bg-white mb-2">
                        <svg width="150" height="150" viewBox="0 0 100 100">
                            <rect width="100" height="100" fill="#FFFFFF" />
                            <rect x="6" y="6" width="24" height="24" fill="none" stroke="#0F1C2E" stroke-width="4" />
                            <rect x="13" y="13" width="10" height="10" fill="#0F1C2E" />
                            <rect x="70" y="6" width="24" height="24" fill="none" stroke="#0F1C2E" stroke-width="4" />
                            <rect x="77" y="13" width="10" height="10" fill="#0F1C2E" />
                            <rect x="6" y="70" width="24" height="24" fill="none" stroke="#0F1C2E" stroke-width="4" />
                            <rect x="13" y="77" width="10" height="10" fill="#0F1C2E" />
                            <path d="M38 8h6v6h-6zM50 8h10v6H50zM38 20h12v6H38zM56 20h6v10h-6zM8 38h10v6H8zM24 38h8v12h-8zM66 38h10v6H66zM82 38h12v10H82zM8 54h14v8H8zM38 66h12v6H38zM58 62h8v14h-8zM74 62h16v6H74zM38 80h18v12H38zM64 82h10v10H64zM82 76h12v16H82z" fill="#0F1C2E"/>
                            <circle cx="50" cy="50" r="11" fill="#C81E3A" />
                            <text x="50" y="54" text-anchor="middle" fill="#FFFFFF" font-size="11" font-weight="700">$</text>
                        </svg>
                    </div>
                    <div class="small font-mono-tabular text-muted mb-3" id="khqrRefCode">Ref: TRK-0000X</div>
                    <button type="button" class="btn btn-primary btn-sm w-100" data-bs-dismiss="modal">
                        <?= Yii::t('app', 'Done & Track Order') ?>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Toast Container -->
<div class="toast-container position-fixed bottom-0 end-0 p-3" id="toastContainer"></div>

<script>
/* Customer portal page JS — booking fee estimate, KHQR modal, tracking. */
(function () {
    const KHR_RATE = 4100;
    const baseFee = parseFloat('<?= $baseFee ?>');
    const perKm = parseFloat('<?= $perKm ?>');

    function formatMoney(usd) {
        return kampu.formatMoney(usd);
    }

    function kampuUpdateFeeEstimate() {
        const weight = parseFloat(document.getElementById('bookWeight').value) || 0.5;
        // Simple estimate: base + per-kg + per-km proxy
        const usd = baseFee + (weight - 0.5) * 0.50 + 1.00;
        document.getElementById('estimateUsd').textContent = formatMoney(usd);
        document.getElementById('estimateKhr').textContent = formatMoney(usd); // KHR conversion handled by kampu
    }

    window.kampuUpdateFeeEstimate = kampuUpdateFeeEstimate;

    window.kampuHandleCreateOrder = function (e) {
        e.preventDefault();
        const name = document.getElementById('bookCustomerName').value.trim();
        const method = document.getElementById('bookPaymentMethod').value;
        const usd = parseFloat(document.getElementById('estimateUsd').textContent.replace('$', '')) || 0;
        const ref = 'TRK-' + Math.floor(10000 + Math.random() * 90000);

        if (method === 'bakong_khqr' || method === 'aba_payway_modal') {
            kampu.openKhqrModal('khqrModal', usd, ref);
            return false;
        }
        kampu.toast('Order created (' + ref + ') — ' + name + '. Payment: Cash on Delivery.', 'success');
        return false;
    };

    window.kampuTrackParcel = function () {
        const code = document.getElementById('customerTrackInput').value.trim();
        if (!code) return;
        // Reuse the public track endpoint via a client-side navigate with the code.
        const url = new URL(window.location.origin + '<?= Url::toRoute(['/track']) ?>');
        url.searchParams.set('t', code);
        window.location.href = url.toString();
    };

    window.kampuQuickTrack = function (code) {
        document.getElementById('customerTrackInput').value = code;
        kampuTrackParcel();
    };

    // Init fee estimate on load
    document.addEventListener('DOMContentLoaded', function () {
        kampuUpdateFeeEstimate();
    });
})();
</script>
