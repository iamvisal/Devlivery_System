<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var common\models\Driver $driver */
/** @var common\models\Delivery[] $active */
/** @var common\models\Delivery[] $recent */
/** @var int[] $itemCounts */
/** @var common\models\Order[] $ordersById */
/** @var common\models\Payment[] $paymentsByDelivery */

use common\models\Delivery;
use common\models\Order;
use common\widgets\EmptyStateWidget;
use common\widgets\MoneyDisplayWidget;
use common\widgets\SignaturePadWidget;
use common\widgets\StatCardWidget;
use common\widgets\StatusBadgeWidget;
use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = Yii::t('app', 'My Jobs') . ' — ' . Html::encode($driver->driver_code);

$statusColor = static function (int $status): string {
    return match (true) {
        in_array($status, [Delivery::STATUS_ASSIGNED, Delivery::STATUS_ACCEPTED], true) => 'primary',
        in_array($status, [Delivery::STATUS_GOING_TO_PICKUP, Delivery::STATUS_PICKED_UP], true) => 'info',
        in_array($status, [Delivery::STATUS_IN_TRANSIT, Delivery::STATUS_ARRIVED], true) => 'warning',
        $status === Delivery::STATUS_DELIVERED => 'success',
        $status === Delivery::STATUS_FAILED => 'danger',
        $status === Delivery::STATUS_RETURNED => 'dark',
        $status === Delivery::STATUS_CANCELLED => 'light text-dark',
        default => 'secondary',
    };
};

?>
<!-- =========================================================================
     DRIVER MOBILE PORTAL — Matches prototype Portal 3 design tokens.
     ========================================================================= -->
<section id="portal-driver" class="py-4">
    <div class="container-xl px-3 px-lg-4">

        <!-- Desktop Frame Width Toggle -->
        <div class="d-none d-md-flex justify-content-center mb-3">
            <div class="kd-toggle-group">
                <button type="button" class="kd-toggle-btn active" id="driverMobileViewBtn" onclick="kampuDriver.toggleDriverWidth(false)">
                    <i class="bi bi-phone me-1"></i>
                    <span data-i18n="drv_mobile_view"><?= Yii::t('app', 'Mobile frame') ?></span>
                </button>
                <button type="button" class="kd-toggle-btn" id="driverWideViewBtn" onclick="kampuDriver.toggleDriverWidth(true)">
                    <i class="bi bi-tablet-landscape me-1"></i>
                    <span data-i18n="drv_wide_view"><?= Yii::t('app', 'Expanded view') ?></span>
                </button>
            </div>
        </div>

        <div class="kd-driver-frame" id="driverFrame">

            <!-- Driver Header Card -->
            <div class="kd-card p-3 mb-3"
                 style="background: var(--kd-navy); color: #FFFFFF; border-color: var(--kd-navy);">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <div class="d-flex align-items-center gap-2">
                        <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold"
                             style="width:42px;height:42px;background:var(--kd-teal);color:#fff;">
                            <?= strtoupper(substr(Html::encode($driver->driver_code), 0, 1)) ?>
                        </div>
                        <div>
                            <div class="fw-bold" style="font-size:0.95rem;">
                                <?= Html::encode($driver->user?->profile?->full_name ?? $driver->driver_code) ?>
                            </div>
                            <div class="small text-secondary font-mono">
                                <?= Html::encode($driver->license_number ?? '') ?>
                            </div>
                        </div>
                    </div>
                    <div class="form-check form-switch m-0">
                        <input class="form-check-input" type="checkbox" role="switch" id="driverOnlineSwitch" checked
                               onchange="kampuDriver.toggleDriverOnline(this.checked)"
                               style="width:2.6em;height:1.35em;cursor:pointer;">
                        <label class="form-check-label small fw-semibold ms-1" for="driverOnlineSwitch"
                               id="driverOnlineLabel">
                            <?= Yii::t('app', 'Online') ?>
                        </label>
                    </div>
                </div>

                <!-- Earnings & COD Summary (shared StatCardWidget, dark variant) -->
                <div class="row g-2">
                    <div class="col-6">
                        <?= StatCardWidget::widget([
                            'icon' => 'bi-cash-coin',
                            'label' => Yii::t('app', "Today's earnings"),
                            'value' => MoneyDisplayWidget::widget(['amount' => 0]),
                            'sub' => Yii::t('app', 'Collected today'),
                            'tone' => 'teal',
                            'htmlOptions' => ['class' => 'kd-stat-card--on-dark'],
                        ]) ?>
                    </div>
                    <div class="col-6">
                        <?= StatCardWidget::widget([
                            'icon' => 'bi-wallet2',
                            'label' => Yii::t('app', 'COD cash collected'),
                            'value' => MoneyDisplayWidget::widget(['amount' => 0]),
                            'sub' => Yii::t('app', 'Cash on delivery'),
                            'tone' => 'amber',
                            'htmlOptions' => ['class' => 'kd-stat-card--on-dark'],
                        ]) ?>
                    </div>
                </div>
            </div>

            <!-- Active Jobs Header -->
            <div class="d-flex align-items-center justify-content-between mb-2 px-1">
                <h2 class="h6 fw-bold mb-0" data-i18n="drv_assigned_jobs"><?= Yii::t('app', 'Assigned jobs') ?></h2>
                <span class="badge rounded-pill text-bg-dark font-mono" id="driverJobCountBadge">
                    <?= count($active) ?>
                </span>
            </div>

            <!-- Driver Job Cards List -->
            <div class="d-flex flex-column gap-3" id="driverJobsContainer">
                <?php $gpsActive = $active !== []; ?>
                <?php $gpsTitle = 'Live GPS'; ?>
                <?php require __DIR__ . '/_gps.php'; ?>

                <?php if ($active === []): ?>
                    <?= EmptyStateWidget::widget([
                        'icon' => 'bi-inbox',
                        'message' => Yii::t('app', 'No active jobs'),
                        'hint' => Yii::t('app', 'New dispatches will appear here. Open Admin Dispatch to assign a job.'),
                    ]) ?>
                <?php endif; ?>

                <?php foreach ($active as $delivery): ?>
                    <?php $status = (int) $delivery->status; ?>
                    <?php $orderId = (int) $delivery->order_id; ?>
                    <?php $itemCount = $itemCounts[$orderId] ?? 0; ?>
                    <?php $order = $ordersById[$orderId] ?? null; ?>
                    <?php $customer = $order !== null ? ($order->customer ?? null) : null; ?>
                    <?php $payment = $paymentsByDelivery[(int) $delivery->id] ?? null; ?>
                    <?php $paymentMethod = $payment !== null ? $payment->payment_method : 'cod'; ?>
                    <?php $paymentAmount = $payment !== null ? (float) $payment->amount : (float) ($delivery->fee ?? 0); ?>
                    <?php $codUsd = ($paymentMethod === 'cod') ? $paymentAmount : 0; ?>
                    <div class="kd-card p-3">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="font-mono fw-bold"><?= Html::encode($delivery->delivery_code) ?></span>
                            <span class="badge rounded-pill text-bg-dark font-mono" style="font-size:0.75rem;">
                                <?= (int) $itemCount ?> item<?= (int) $itemCount !== 1 ? 's' : '' ?>
                            </span>
                            <?= StatusBadgeWidget::widget([
                                'status' => $status,
                                'dot' => true,
                            ]) ?>
                        </div>

                        <div class="small mb-2">
                            <div class="d-flex gap-2 mb-1">
                                <i class="bi bi-circle-fill text-dark mt-1" style="font-size:0.55rem;"></i>
                                <div><strong><?= Yii::t('app', 'Pickup') ?>:</strong>
                                    <?= Html::encode($customer?->name ?? '') ?>
                                </div>
                            </div>
                            <div class="d-flex gap-2">
                                <i class="bi bi-geo-alt-fill mt-1" style="color:var(--kd-teal);font-size:0.8rem;"></i>
                                <div><strong><?= Yii::t('app', 'Drop-off') ?>:</strong>
                                    <?= Html::encode($customer?->name ?? '') ?>
                                </div>
                            </div>
                        </div>
                        <?php if ($codUsd > 0): ?>
                            <div class="p-2 rounded-3 mb-3 small fw-semibold d-flex align-items-center justify-content-between"
                                 style="background:var(--kd-amber-soft);color:#B45309;border:1px solid rgba(245,158,11,0.3);">
                                <span><i class="bi bi-cash-coin me-1"></i><?= Yii::t('app', 'Collect COD') ?></span>
                                <span class="font-mono"><?= MoneyDisplayWidget::widget(['amount' => $codUsd, 'prefix' => '', 'compact' => true]) ?></span>
                            </div>
                        <?php endif; ?>

                        <div class="d-flex flex-column flex-sm-row gap-2">
                            <a href="tel:<?= Html::encode($customer?->phone ?? '') ?>"
                               class="btn kd-btn-outline btn-sm px-3 py-2 d-inline-flex align-items-center justify-content-center"
                               style="min-height:44px;"
                               onclick="kampuDriver.showToast('Calling ...'); return false;">
                                <i class="bi bi-telephone"></i><span class="ms-2 d-sm-none"><?= Yii::t('app', 'Call') ?></span>
                            </a>
                            <?php
                            $nextAction = [
                                Delivery::STATUS_ASSIGNED => ['label' => 'Accept Job', 'next' => Delivery::STATUS_ACCEPTED, 'icon' => 'bi-check-lg'],
                                Delivery::STATUS_ACCEPTED => ['label' => 'Mark Picked Up', 'next' => Delivery::STATUS_PICKED_UP, 'icon' => 'bi-box-arrow-up'],
                                Delivery::STATUS_PICKED_UP => ['label' => 'Start Transit', 'next' => Delivery::STATUS_IN_TRANSIT, 'icon' => 'bi-scooter'],
                                Delivery::STATUS_IN_TRANSIT => ['label' => 'Complete Delivery / POD', 'next' => 'pod', 'icon' => 'bi-pen'],
                            ];
                            if (isset($nextAction[$status])): ?>
                                <?php if ($nextAction[$status]['next'] === 'pod'): ?>
                                    <button type="button" class="btn kd-btn-teal flex-grow-1 py-2 w-100"
                                            style="min-height:48px;"
                                            onclick="kampuDriver.openPodModal(<?= (int) $delivery->id ?>, '<?= Html::encode($delivery->delivery_code) ?>')">
                                        <i class="bi bi-pen me-1"></i>
                                        <?= Yii::t('app', 'Complete Delivery') ?>
                                    </button>
                                <?php else: ?>
                                    <?php ActiveForm::begin([
                                        'method' => 'post',
                                        'action' => Url::toRoute(['driver/status', 'id' => $delivery->id, 'to' => $nextAction[$status]['next']]),
                                        'options' => ['class' => 'm-0 flex-grow-1'],
                                    ]); ?>
                                    <button class="btn kd-btn-teal flex-grow-1 py-2 w-100" type="submit" style="min-height:48px;">
                                        <i class="bi <?= $nextAction[$status]['icon'] ?> me-1"></i>
                                        <?= Yii::t('app', $nextAction[$status]['label']) ?>
                                    </button>
                                    <?php ActiveForm::end(); ?>
                                <?php endif; ?>
                            <?php elseif ($status === Delivery::STATUS_ARRIVED): ?>
                                <a class="btn kd-btn-teal flex-grow-1 py-2 w-100 d-inline-flex align-items-center justify-content-center"
                                   style="min-height:48px;"
                                   href="<?= Url::toRoute(['driver/proof', 'id' => $delivery->id]) ?>">
                                    <i class="bi bi-pen me-1"></i>
                                    <?= Yii::t('app', 'Complete delivery') ?>
                                </a>
                            <?php else: ?>
                                <div class="flex-grow-1 text-center py-2 rounded-3 small fw-semibold">
                                    <?= StatusBadgeWidget::widget(['status' => Delivery::STATUS_DELIVERED]) ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>

                <?php if ($recent !== []): ?>
                    <h2 class="h6 fw-bold text-muted text-uppercase mt-4 mb-2"
                        data-i18n="drv_recent"><?= Yii::t('app', 'Recently finished') ?></h2>
                    <?php foreach ($recent as $delivery): ?>
                        <?php $status = (int) $delivery->status; ?>
                        <div class="border rounded-3 d-flex align-items-center gap-2 p-3 mb-2">
                            <span class="flex-grow-1 small">
                                <?= Html::encode($delivery->delivery_code) ?>
                                <?= StatusBadgeWidget::widget(['status' => $status, 'size' => 'sm']) ?>
                            </span>
                            <a class="btn btn-sm btn-outline-secondary" href="<?= Url::toRoute(['driver/job', 'id' => $delivery->id]) ?>">
                                <?= Yii::t('app', 'View') ?>
                            </a>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<!-- POD Modal (Signature Pad + Photo) -->
<div class="modal fade" id="podModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 shadow">
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold" data-i18n="pod_title"><?= Yii::t('app', 'Proof of Delivery (POD)') ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?= Yii::t('app', 'Close') ?>"></button>
            </div>
            <div class="modal-body">
                <div class="small text-muted mb-3">
                    <?= Yii::t('app', 'Order') ?> <strong class="font-mono text-dark" id="podOrderCode">KMP-XXXX</strong>
                </div>

                <!-- Photo Upload -->
                <div class="mb-3">
                    <label class="form-label small fw-semibold" data-i18n="pod_photo"><?= Yii::t('app', 'Delivery photo') ?></label>
                    <input type="file" class="form-control form-control-sm" id="podPhotoInput" accept="image/*"
                           onchange="kampuDriver.previewPodPhoto(event)">
                    <div id="podPhotoPreviewWrap" class="mt-2 d-none">
                        <img id="podPhotoPreview" alt="POD Preview" class="img-fluid rounded-3 border"
                             style="max-height:130px; object-fit:cover;">
                    </div>
                </div>

                <!-- Signature Pad -->
                <div class="mb-2">
                    <div class="d-flex align-items-center justify-content-between mb-1">
                        <label class="form-label small fw-semibold mb-0" data-i18n="pod_signature"><?= Yii::t('app', 'Recipient signature') ?></label>
                        <button type="button" class="btn btn-link btn-sm text-decoration-none p-0 text-danger"
                                onclick="kampuDriver.clearSignaturePad()">
                            <?= Yii::t('app', 'Clear') ?>
                        </button>
                    </div>
                    <canvas id="podSignatureCanvas"></canvas>
                    <div class="form-text"><?= Yii::t('app', 'Sign with mouse or finger inside the box.') ?></div>
                </div>
            </div>
            <div class="modal-footer border-top">
                <button type="button" class="btn kd-btn-outline" data-bs-dismiss="modal">
                    <?= Yii::t('app', 'Cancel') ?>
                </button>
                <button type="button" class="btn kd-btn-teal" onclick="kampuDriver.submitPodDelivery()">
                    <i class="bi bi-check2-circle me-1"></i>
                    <span data-i18n="pod_confirm"><?= Yii::t('app', 'Confirm Delivery') ?></span>
                </button>
            </div>
        </div>
    </div>
</div>

<style>
    .job-btn { min-height: 56px; font-size: 1.05rem; }
</style>

<script>
/* Driver portal page JS — prototype behavior wired to Yii2 endpoints. */
(function () {
    const KHR_RATE = 4100;

    const kampuDriver = {
        lang: 'en',
        currency: 'USD',
        driverOnline: true,
        podOrderId: null,
        podHasSignature: false,
    };

    function t(key) {
        const map = {
            'drv_mobile_view': '<?= Yii::t('app', 'Mobile frame') ?>',
            'drv_wide_view': '<?= Yii::t('app', 'Expanded view') ?>',
            'drv_earnings': <?= \yii\helpers\Json::encode(Yii::t('app', "Today's earnings")) ?>,
            'drv_cod': '<?= Yii::t('app', 'COD cash collected') ?>',
            'drv_assigned_jobs': '<?= Yii::t('app', 'Assigned jobs') ?>',
            'drv_recent': '<?= Yii::t('app', 'Recently finished') ?>',
            'pod_title': '<?= Yii::t('app', 'Proof of Delivery (POD)') ?>',
            'pod_photo': '<?= Yii::t('app', 'Delivery photo') ?>',
            'pod_signature': '<?= Yii::t('app', 'Recipient signature') ?>',
            'pod_confirm': '<?= Yii::t('app', 'Confirm Delivery') ?>',
            'accept_job': '<?= Yii::t('app', 'Accept Job') ?>',
            'mark_picked_up': '<?= Yii::t('app', 'Mark Picked Up') ?>',
            'start_transit': '<?= Yii::t('app', 'Start Transit') ?>',
            'complete_delivery': '<?= Yii::t('app', 'Complete Delivery') ?>',
        };
        return map[key] || key;
    }

    function formatMoney(usd) {
        if (kampuDriver.currency === 'KHR') {
            const khr = Math.round(usd * KHR_RATE);
            return khr.toLocaleString('en-US') + ' ៛';
        }
        return '$' + Number(usd).toFixed(2);
    }

    kampuDriver.toggleDriverWidth = function (expanded) {
        document.getElementById('driverFrame').classList.toggle('expanded', expanded);
        document.getElementById('driverMobileViewBtn').classList.toggle('active', !expanded);
        document.getElementById('driverWideViewBtn').classList.toggle('active', expanded);
    };

    kampuDriver.toggleDriverOnline = function (isOnline) {
        kampuDriver.driverOnline = isOnline;
        const label = document.getElementById('driverOnlineLabel');
        label.textContent = isOnline ? '<?= Yii::t('app', 'Online') ?>' : '<?= Yii::t('app', 'Offline') ?>';
        label.style.color = isOnline ? '#34D399' : '#94A3B8';
        kampuDriver.showToast(isOnline ? '<?= Yii::t('app', 'Driver online') ?>' : '<?= Yii::t('app', 'Driver offline') ?>');
    };

    kampuDriver.showToast = function (message, type = 'teal') {
        const container = document.getElementById('toastContainer') ||
            (() => { const c = document.createElement('div'); c.id = 'toastContainer'; c.className = 'toast-container position-fixed bottom-0 end-0 p-3'; c.style.zIndex = 1090; document.body.appendChild(c); return c; })();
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

    kampuDriver.openPodModal = function (orderId, orderCode) {
        kampuDriver.podOrderId = orderId;
        kampuDriver.podHasSignature = false;
        document.getElementById('podOrderCode').textContent = orderCode;
        document.getElementById('podPhotoInput').value = '';
        document.getElementById('podPhotoPreviewWrap').classList.add('d-none');
        const modalEl = document.getElementById('podModal');
        const modal = new bootstrap.Modal(modalEl);
        modal.show();
        modalEl.addEventListener('shown.bs.modal', kampuDriver.initSignatureCanvas, { once: true });
    };

    /* HTML5 Canvas Signature Pad */
    let sigCanvas, sigCtx, isDrawing = false;

    kampuDriver.initSignatureCanvas = function () {
        sigCanvas = document.getElementById('podSignatureCanvas');
        const rect = sigCanvas.getBoundingClientRect();
        sigCanvas.width = rect.width;
        sigCanvas.height = rect.height;
        sigCtx = sigCanvas.getContext('2d');
        sigCtx.lineWidth = 2.4;
        sigCtx.lineCap = 'round';
        sigCtx.strokeStyle = '#0F172A';
        kampuDriver.podHasSignature = false;

        const getPos = (e) => {
            const r = sigCanvas.getBoundingClientRect();
            return { x: e.clientX - r.left, y: e.clientY - r.top };
        };

        sigCanvas.onpointerdown = (e) => {
            isDrawing = true;
            kampuDriver.podHasSignature = true;
            sigCanvas.setPointerCapture(e.pointerId);
            const p = getPos(e);
            sigCtx.beginPath();
            sigCtx.moveTo(p.x, p.y);
        };
        sigCanvas.onpointermove = (e) => {
            if (!isDrawing) return;
            const p = getPos(e);
            sigCtx.lineTo(p.x, p.y);
            sigCtx.stroke();
        };
        sigCanvas.onpointerup = () => { isDrawing = false; };
        sigCanvas.onpointercancel = () => { isDrawing = false; };
    };

    kampuDriver.clearSignaturePad = function () {
        if (sigCtx && sigCanvas) {
            sigCtx.clearRect(0, 0, sigCanvas.width, sigCanvas.height);
            kampuDriver.podHasSignature = false;
        }
    };

    kampuDriver.previewPodPhoto = function (e) {
        const file = e.target.files[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = (ev) => {
            document.getElementById('podPhotoPreview').src = ev.target.result;
            document.getElementById('podPhotoPreviewWrap').classList.remove('d-none');
        };
        reader.readAsDataURL(file);
    };

    kampuDriver.submitPodDelivery = function () {
        if (!kampuDriver.podHasSignature) {
            kampuDriver.showToast('<?= Yii::t('app', 'Please capture the recipient signature first.') ?>', 'warning');
            return;
        }
        const deliveryId = kampuDriver.podOrderId;
        const sigData = sigCanvas.toDataURL('image/png');

        const formData = new FormData();
        formData.append('<?= Yii::$app->request->csrfParam ?>', '<?= Yii::$app->request->csrfToken ?>');
        formData.append('signature', sigData);
        formData.append('photo', document.getElementById('podPhotoInput').files[0] || '');

        // Latitude/longitude optional; try geolocation if available.
        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(function (pos) {
                formData.append('proof[latitude]', pos.coords.latitude.toFixed(7));
                formData.append('proof[longitude]', pos.coords.longitude.toFixed(7));
                kampuDriver.doSubmitPod(deliveryId, formData);
            }, function () {
                kampuDriver.doSubmitPod(deliveryId, formData);
            });
        } else {
            kampuDriver.doSubmitPod(deliveryId, formData);
        }
    };

    kampuDriver.doSubmitPod = function (deliveryId, formData) {
        fetch('<?= Url::toRoute(['driver/proof-submit', 'id' => 0]) ?>'.replace('/0', '/' + deliveryId), {
            method: 'POST',
            body: formData,
        }).then(async (resp) => {
            const data = await resp.json().catch(() => ({}));
            if (!resp.ok || !data.ok) throw new Error(data.error || 'Server error');
            bootstrap.Modal.getInstance(document.getElementById('podModal')).hide();
            kampuDriver.showToast(data.message || '<?= Yii::t('app', 'Delivery confirmed with POD signature!') ?>');
            location.reload();
        }).catch((err) => {
            kampuDriver.showToast(err.message || '<?= Yii::t('app', 'Failed to submit POD.') ?>', 'danger');
            console.error(err);
        });
    };

    window.kampuDriver = kampuDriver;

    document.addEventListener('DOMContentLoaded', () => {});
})();
</script>
