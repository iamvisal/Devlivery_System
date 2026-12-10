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

$this->title = 'Track your delivery';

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
<style>
    .track-wrap { max-width: 680px; margin: 0 auto; }
    .track-timeline { list-style: none; margin: 0; padding: 0 0 0 1.25rem; border-left: 2px solid var(--bs-border-color); }
    .track-timeline li { position: relative; padding: 0 0 1rem 1rem; }
    .track-timeline li::before {
        content: ""; position: absolute; left: -1.55rem; top: .2rem;
        width: .8rem; height: .8rem; border-radius: 50%;
        background: var(--bs-primary); border: 2px solid var(--bs-body-bg);
        box-shadow: 0 0 0 2px var(--bs-primary);
    }
    #track-live-map { height: 320px; border-radius: .75rem; border: 1px solid var(--bs-border-color); }
</style>

<div class="track-wrap py-4">
    <div class="text-center mb-4">
        <h1 class="h3 fw-bold">Track your delivery</h1>
        <p class="text-muted">Enter the tracking number from your order confirmation.</p>
        <form action="<?= Url::toRoute('track/index') ?>" method="get" class="row g-2 justify-content-center mt-3">
            <div class="col-auto">
                <input type="text" name="t" class="form-control form-control-lg" style="width: 340px; max-width: 100%"
                       placeholder="TRK… or delivery code" value="<?= Html::encode($term) ?>" required>
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-primary btn-lg">Track</button>
            </div>
        </form>
    </div>

    <?php if ($rateLimited): ?>
        <div class="alert alert-warning text-center">
            Too many lookups from your connection — please wait a moment and try again.
        </div>
    <?php elseif ($term !== '' && $notFound): ?>
        <div class="alert alert-secondary text-center">
            No delivery found for <strong><?= Html::encode($term) ?></strong>.
            Double-check the tracking number (or use your delivery code).
        </div>
    <?php endif; ?>

    <?php if ($delivery !== null && !$rateLimited): ?>
        <div class="border rounded-3 p-3 mb-3">
            <div class="d-flex justify-content-between align-items-center gap-2 flex-wrap">
                <div>
                    <div class="fw-bold"><?= Html::encode($delivery->delivery_code) ?></div>
                    <div class="text-muted small">
                        <?= $order !== null ? Html::encode($order->order_number) : '' ?>
                        <?php if ($order !== null && $order->tracking_number !== null): ?>
                            &middot; <?= Html::encode($order->tracking_number) ?>
                        <?php endif; ?>
                    </div>
                </div>
                <span class="badge text-bg-<?= $badgeColor((int) $delivery->status) ?> fs-6" id="track-status-badge">
                    <?= Html::encode(Delivery::STATUS_MAP[(int) $delivery->status] ?? '?') ?>
                </span>
            </div>

            <div class="row text-center my-3 small">
                <div class="col-4">
                    <div class="fw-bold"><?= $fmt($delivery->scheduled_at) ?></div>
                    <div class="text-muted">Scheduled</div>
                </div>
                <div class="col-4">
                    <div class="fw-bold"><?= $fmt($delivery->delivered_at) ?></div>
                    <div class="text-muted">Completed</div>
                </div>
                <div class="col-4">
                    <div class="fw-bold"><?= $fmt($delivery->cancelled_at) ?></div>
                    <div class="text-muted">Cancelled</div>
                </div>
            </div>
        </div>

        <?php if ($live !== null): ?>
            <div class="border rounded-3 p-3 mb-3">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h2 class="h6 fw-bold mb-0">Live driver position</h2>
                    <span class="text-muted small" id="track-live-driver">
                        <?= $live['driver_code'] !== null ? 'Driver ' . Html::encode($live['driver_code']) : 'Driver assigned' ?>
                    </span>
                </div>
                <div id="track-live-map"></div>
                <p class="text-muted small mt-2 mb-0" id="track-live-note">
                    <?php if ($live['last_seen_at'] !== null): ?>
                        Last seen <?= Html::encode($live['last_seen_at']) ?> · updates live.
                    <?php else: ?>
                        Waiting for the driver's first GPS fix…
                    <?php endif; ?>
                </p>
            </div>
        <?php endif; ?>

        <div class="border rounded-3 p-3 mb-3">
            <h2 class="h6 fw-bold text-muted text-uppercase mb-2">Timeline</h2>
            <ol class="track-timeline">
                <?php foreach ($timeline as $row): ?>
                    <li>
                        <div class="fw-bold"><?= Html::encode($row['label']) ?></div>
                        <div class="text-muted small"><?= Html::encode($row['at']) ?></div>
                    </li>
                <?php endforeach; ?>
            </ol>
        </div>

        <?php if ($items !== []): ?>
            <div class="border rounded-3 p-3 mb-3">
                <h2 class="h6 fw-bold text-muted text-uppercase mb-2">In this delivery</h2>
                <ul class="mb-0 small">
                    <?php foreach ($items as $item): ?>
                        <li><?= Html::encode($item->product_name) ?> &times; <?= (int) $item->quantity ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <p class="text-muted small text-center mb-0">
            For your privacy we do not display customer or driver phone numbers, addresses or internal notes.
        </p>
    <?php endif; ?>
</div>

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
