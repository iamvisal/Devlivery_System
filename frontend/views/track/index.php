<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var string $term */
/** @var bool $rateLimited */
/** @var bool $notFound */
/** @var ?common\models\Order $order */
/** @var ?common\models\Delivery $delivery */
/** @var array $timeline   [{label, at}] */
/** @var common\models\OrderItem[] $items */
/** @var ?array $live      [delivery_code, driver_code, latitude, longitude, last_seen_at] */
/** @var string $wsUrl */

use common\models\Delivery;
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = Yii::t('app', 'Track your delivery');

$fmt = static function (?string $utc): string {
    if ($utc === null || $utc === '') {
        return '—';
    }
    $dt = \DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $utc, new \DateTimeZone('UTC'));
    return $dt !== null
        ? $dt->setTimezone(new \DateTimeZone(Yii::$app->timeZone))->format('M j, Y H:i')
        : $utc;
};

$badgeColor = static function (?int $status): string {
    return match (true) {
        $status === Delivery::STATUS_DELIVERED => 'success',
        in_array($status, [Delivery::STATUS_FAILED, Delivery::STATUS_CANCELLED], true) => 'danger',
        in_array($status, [Delivery::STATUS_IN_TRANSIT, Delivery::STATUS_ARRIVED], true) => 'warning',
        in_array($status, [Delivery::STATUS_ASSIGNED, Delivery::STATUS_ACCEPTED, Delivery::STATUS_GOING_TO_PICKUP, Delivery::STATUS_PICKED_UP], true) => 'primary',
        default => 'secondary',
    };
};
?>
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
                       value="<?= Html::encode($term) ?>" placeholder="e.g. TRK-8842K" required />
                <button class="btn btn-primary px-4" type="button" onclick="kampuTrackParcel()">
                    <span data-i18n="btn_track"><?= Yii::t('app', 'Track parcel') ?></span>
                </button>
            </div>
        </div>
    </div>
</div>

<?php if ($rateLimited): ?>
    <div class="alert alert-warning text-center">
        <?= Yii::t('app', 'Too many lookups from your connection — please wait a moment and try again.') ?>
    </div>
<?php elseif ($term !== '' && $notFound): ?>
    <div class="alert alert-secondary text-center">
        <?= Yii::t('app', 'No delivery found') ?> <strong><?= Html::encode($term) ?></strong>.
        <?= Yii::t('app', 'Double-check the tracking number (or use your delivery code).') ?>
    </div>
<?php endif; ?>

<?php if ($delivery !== null && !$rateLimited): ?>
    <div class="kd-panel mb-4">
        <div class="kd-panel-header">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="font-mono-tabular fw-bold"><?= Html::encode($delivery->delivery_code) ?></div>
                    <div class="text-muted small">
                        <?= $order !== null ? Html::encode($order->order_number) : '' ?>
                        <?php if ($order !== null && $order->tracking_number !== null): ?>
                            &middot; <?= Html::encode($order->tracking_number) ?>
                        <?php endif; ?>
                    </div>
                </div>
                <?php
                $payment = $delivery !== null ? $delivery->payment : null;
                $paymentMethod = $payment !== null ? $payment->payment_method : null;
                if ($paymentMethod !== null): ?>
                    <?php
                    $payBadge = 'kd-pay-badge';
                    if ($paymentMethod === 'bakong_khqr') $payBadge .= ' kd-pay-khqr';
                    elseif ($paymentMethod === 'aba_payway_modal' || $paymentMethod === 'aba_payway_link') $payBadge .= ' kd-pay-aba';
                    else $payBadge .= ' kd-pay-cod';
                    ?>
                    <span class="<?= $payBadge ?>"><?= Html::encode(ucfirst($paymentMethod)) ?></span>
                <?php else: ?>
                    <span class="kd-pay-badge">COD</span>
                <?php endif; ?>
            </div>
        </div>
        <div class="p-3">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <span class="small text-muted"><?= Yii::t('app', 'Status') ?></span>
                <span class="badge text-bg-<?= $badgeColor((int) $delivery->status) ?> fs-6" id="track-status-badge">
                    <?= Html::encode(Delivery::STATUS_MAP[(int) $delivery->status] ?? '?') ?>
                </span>
            </div>

            <div class="row text-center my-3 small">
                <div class="col-4">
                    <div class="fw-bold font-mono-tabular"><?= $fmt($delivery->scheduled_at) ?></div>
                    <div class="text-muted"><?= Yii::t('app', 'Scheduled') ?></div>
                </div>
                <div class="col-4">
                    <div class="fw-bold font-mono-tabular"><?= $fmt($delivery->delivered_at) ?></div>
                    <div class="text-muted"><?= Yii::t('app', 'Completed') ?></div>
                </div>
                <div class="col-4">
                    <div class="fw-bold font-mono-tabular"><?= $fmt($delivery->cancelled_at) ?></div>
                    <div class="text-muted"><?= Yii::t('app', 'Cancelled') ?></div>
                </div>
            </div>

            <div class="mb-3">
                <div class="fw-semibold small mb-2" data-i18n="col_route"><?= Yii::t('app', 'Pickup → Dropoff') ?></div>
                <div class="p-2 rounded border" style="background: var(--kd-canvas);">
                    <div class="small text-muted"><i class="bi bi-record-circle text-primary me-1"></i><?= Yii::t('app', 'Pickup') ?></div>
                    <?php
                    $pickupAddress = $order !== null ? \common\models\OrderAddress::find()
                        ->where(['order_id' => $order->id, 'address_type' => \common\models\OrderAddress::TYPE_PICKUP])
                        ->one() : null;
                    $dropoffAddress = $order !== null ? \common\models\OrderAddress::find()
                        ->where(['order_id' => $order->id, 'address_type' => \common\models\OrderAddress::TYPE_DELIVERY])
                        ->one() : null;
                    ?>
                    <div class="fw-semibold small"><?= Html::encode($pickupAddress?->address_text ?? '—') ?></div>
                    <div class="small text-muted"><i class="bi bi-geo-alt-fill text-danger me-1"></i><?= Yii::t('app', 'Dropoff') ?></div>
                    <div class="fw-semibold small"><?= Html::encode($dropoffAddress?->address_text ?? '—') ?></div>
                </div>
            </div>

            <?php if ($live !== null): ?>
                <div class="border rounded-3 p-3 mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h2 class="h6 fw-bold mb-0"><?= Yii::t('app', 'Live driver position') ?></h2>
                        <span class="text-muted small" id="track-live-driver">
                            <?= $live['driver_code'] !== null ? Yii::t('app', 'Driver') . ' ' . Html::encode($live['driver_code']) : Yii::t('app', 'Driver assigned') ?>
                        </span>
                    </div>
                    <div id="track-live-map"></div>
                    <p class="text-muted small mt-2 mb-0" id="track-live-note">
                        <?php if ($live['last_seen_at'] !== null): ?>
                            <?= Yii::t('app', 'Last seen') ?> <?= Html::encode($live['last_seen_at']) ?> · <?= Yii::t('app', 'updates live') ?>.
                        <?php else: ?>
                            <?= Yii::t('app', 'Waiting for the driver\'s first GPS fix…') ?>
                        <?php endif; ?>
                    </p>
                </div>
            <?php endif; ?>

            <div class="mb-3">
                <div class="fw-semibold small mb-2" data-i18n="col_status"><?= Yii::t('app', 'Status audit trail') ?></div>
                <div class="kd-timeline mb-3">
                    <?php foreach ($timeline as $row): ?>
                        <div class="kd-timeline-item completed">
                            <span class="kd-timeline-dot"></span>
                            <div class="small fw-semibold text-capitalize"><?= Html::encode($row['label']) ?></div>
                            <div class="small text-muted"><?= Html::encode($row['at']) ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <?php if ($items !== []): ?>
                <div class="border rounded-3 p-3">
                    <div class="fw-semibold small mb-2" data-i18n="col_fee"><?= Yii::t('app', 'In this delivery') ?></div>
                    <ul class="mb-0 small">
                        <?php foreach ($items as $item): ?>
                            <li><?= Html::encode($item->product_name) ?> &times; <?= (int) $item->quantity ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<?php if ($live !== null): ?>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
          integrity="sha256-p4NxAoJBhIIN+npNHjT+kijJmr0BD1fzOqjwIIfs5bc=" crossorigin="">
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
            integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV4lvTmcZB=" crossorigin=""></script>
    <script>
    (function () {
        'use strict';

        var LIVE = <?= json_encode([
            'deliveryCode' => $live['delivery_code'],
            'latitude' => $live['latitude'],
            'longitude' => $live['longitude'],
            'driverCode' => $live['driver_code'],
            'lastSeen' => $live['last_seen_at'],
        ], JSON_UNESCAPED_SLASHES) ?>;
        var WS_URL = '<?= $wsUrl ?>';

        var map = null, pin = null;

        function initMap() {
            if (!window.L) {
                var m = document.getElementById('track-live-map');
                if (m) { m.innerHTML = '<div class="p-4 text-muted small">Map library unavailable; live status still updates above.</div>'; }
                return;
            }
            map = L.map('track-live-map');
            var center = (LIVE.latitude != null) ? [LIVE.latitude, LIVE.longitude] : [11.55, 104.92];
            map.setView(center, LIVE.latitude != null ? 15 : 12);
            L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19, attribution: '&copy; OpenStreetMap contributors'
            }).addTo(map);
            pin = L.circleMarker(LIVE.latitude != null ? center : center, {
                radius: 9, color: '#0d6efd', fillColor: '#0d6efd', fillOpacity: 0.75
            }).addTo(map);
        }

        function note(text) {
            var el = document.getElementById('track-live-note');
            if (el) { el.textContent = text; }
        }

        function setBadge(label, color) {
            var b = document.getElementById('track-status-badge');
            if (b) { b.textContent = label; b.className = 'badge text-bg-' + color + ' fs-6'; }
        }

        function onEvent(ev) {
            if (!ev || !ev.delivery_code || ev.delivery_code !== LIVE.deliveryCode) { return; }

            if (ev.type === 'driver-location' && ev.location) {
                var p = [ev.location.latitude, ev.location.longitude];
                if (pin) {
                    pin.setLatLng(p);
                    if (map && !map.getBounds().contains(p)) { map.panTo(p); }
                }
                var when = new Date(ev.location.received_at.replace(' ', 'T') + 'Z').toLocaleTimeString();
                note('Driver last seen at ' + when + ' · updates live.');
            }

            if (ev.type === 'delivery-status') {
                var terminal = [100, 110, 120, 130];
                setBadge(ev.status_label || ('status ' + ev.status),
                    ev.status === 100 ? 'success' : (terminal.indexOf(ev.status) !== -1 ? 'danger' : 'primary'));
                if (terminal.indexOf(ev.status) !== -1) {
                    note('This delivery is finished — live tracking closed.');
                    if (ws) { ws.close(); }
                }
            }
        }

        function connect() {
            if (!WS_URL || ws) { return; }
            ws = new WebSocket(WS_URL);
            ws.onopen = function () {
                ws.send(JSON.stringify({ type: 'subscribe', delivery: LIVE.deliveryCode }));
            };
            ws.onmessage = function (msg) {
                try { onEvent(JSON.parse(msg.data)); } catch (e) { /* ignore */ }
            };
            ws.onclose = function () {
                ws = null;
                note('Live connection lost — waiting to reconnect…');
                setTimeout(connect, 5000);
            };
            ws.onerror = function () { ws.close(); };
        }

        var ws = null;
        initMap();
        connect();
    })();
    </script>
<?php endif; ?>

<!-- Toast Container -->
<div class="toast-container position-fixed bottom-0 end-0 p-3" id="toastContainer"></div>

<script>
/* Customer track page JS — uses shared kampu helpers. */
(function () {
    window.kampuTrackParcel = function () {
        const code = document.getElementById('customerTrackInput').value.trim();
        if (!code) return;
        const url = new URL(window.location.origin + '<?= Url::toRoute(['/track']) ?>');
        url.searchParams.set('t', code);
        window.location.href = url.toString();
    };
})();
</script>
