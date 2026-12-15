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
/** @var bool $isGuestAuthorized   session holds a guest grant for this order */
/** @var bool $isCustomerAuthorized logged-in customer owns this order */
/** @var bool $isAuthorized        guest or customer is authorized for this order */
/** @var string|null $guestError   guest verification error message */

use common\models\Delivery;
use common\models\Order;
use common\models\OrderAddress;
use common\models\OrderItem;
use common\widgets\EmptyStateWidget;
use common\widgets\StatusBadgeWidget;
use common\widgets\TrackingTimelineWidget;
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

// Authorized view: guest (via token) or registered customer (order owner).
$isAuthorized = $isGuestAuthorized || $isCustomerAuthorized;

$activeStatuses = [
    Delivery::STATUS_ACCEPTED,
    Delivery::STATUS_GOING_TO_PICKUP,
    Delivery::STATUS_PICKED_UP,
    Delivery::STATUS_IN_TRANSIT,
    Delivery::STATUS_ARRIVED,
];
$pickupCoords = null;
$dropoffCoords = null;
$showMap = false;
$showLiveDriver = false;
?>
<div class="kd-panel p-4 mb-4">
    <div class="row align-items-center g-3">
        <div class="col-lg-8">
            <h1 class="h4 fw-bold mb-1" data-i18n="cust_hero_title"><?= Yii::t('app', 'Track your Phnom Penh delivery') ?></h1>
            <p class="text-muted mb-0 small" data-i18n="cust_hero_sub"><?= Yii::t('app', 'Enter your waybill tracking number for real-time status updates and Proof of Delivery.') ?></p>
        </div>
        <div class="col-lg-4">
            <?php if (Yii::$app->user->isGuest): ?>
                <span class="badge text-bg-info small" data-i18n="track_guest_mode"><?= Yii::t('app', 'Guest mode') ?></span>
            <?php else: ?>
                <span class="badge text-bg-success small" data-i18n="track_logged_in"><?= Yii::t('app', 'Signed in') ?></span>
            <?php endif; ?>
        </div>
    </div>

    <?php if (Yii::$app->user->isGuest): ?>
        <!-- Guest Tracking form: tracking number + sender + recipient phone. -->
        <form id="guestTrackForm" class="row g-3 mt-3" novalidate>
            <?= \yii\helpers\Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->getCsrfToken()) ?>
            <div class="col-md-4">
                <label class="form-label small fw-semibold" data-i18n="lbl_tracking">
                    <?= Yii::t('app', 'Tracking number') ?>
                </label>
                <input type="text" name="tracking_number" id="guestTrackInput"
                       class="form-control font-mono-tabular fw-semibold"
                       value="<?= Html::encode($term) ?>" placeholder="e.g. TRK-8842K" required />
                <div class="invalid-feedback"><?= Yii::t('app', 'Enter your tracking number.') ?></div>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold" data-i18n="lbl_sender_phone">
                    <?= Yii::t('app', 'Sender phone') ?>
                </label>
                <input type="tel" name="sender_phone" id="guestSenderPhone"
                       class="form-control font-mono-tabular"
                       placeholder="e.g. +855 10 123 456" required />
                <div class="invalid-feedback"><?= Yii::t('app', 'Enter the sender phone on the order.') ?></div>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold" data-i18n="lbl_recipient_phone">
                    <?= Yii::t('app', 'Recipient phone') ?>
                </label>
                <input type="tel" name="recipient_phone" id="guestRecipientPhone"
                       class="form-control font-mono-tabular"
                       placeholder="e.g. +855 10 987 654" required />
                <div class="invalid-feedback"><?= Yii::t('app', 'Enter the recipient phone on the order.') ?></div>
            </div>
            <div class="col-12">
                <button type="submit" class="btn btn-primary px-4" id="guestTrackBtn">
                    <span data-i18n="btn_verify_track"><?= Yii::t('app', 'Verify &amp; track') ?></span>
                </button>
                <?php if ($guestError !== null): ?>
                    <div class="mt-2 alert alert-danger small" id="guestTrackError">
                        <?= Html::encode($guestError) ?>
                    </div>
                <?php endif; ?>
            </div>
        </form>

        <div class="mt-3">
            <p class="small text-muted" data-i18n="track_guest_note">
                <?= Yii::t('app', 'Don\'t have an account? Enter your tracking number plus the sender and recipient phone numbers from your order confirmation.') ?>
            </p>
            <a class="btn btn-outline-primary btn-sm mt-2" href="<?= Url::to(['/site/login']) ?>">
                <span data-i18n="btn_signin"><?= Yii::t('app', 'Sign in') ?></span>
            </a>
        </div>
    <?php else: ?>
        <!-- Login Tracking form: tracking number only (auth required). -->
        <form id="loginTrackForm" class="input-group mt-3" novalidate>
            <span class="input-group-text bg-white"><i class="bi bi-upc-scan text-muted"></i></span>
            <input type="text" id="customerTrackInput" name="tracking_number"
                   class="form-control font-mono-tabular fw-semibold"
                   value="<?= Html::encode($term) ?>" placeholder="e.g. TRK-8842K" required />
            <button class="btn btn-primary px-4" type="button" onclick="kampuTrackParcel()">
                <span data-i18n="btn_track"><?= Yii::t('app', 'Track parcel') ?></span>
            </button>
        </form>
        <div class="mt-2">
            <p class="small text-muted" data-i18n="track_login_note">
                <?= Yii::t('app', 'Signed in — enter your tracking number to see deliveries linked to your account.') ?>
            </p>
        </div>
    <?php endif; ?>
</div>

<?php if ($rateLimited): ?>
    <div class="alert alert-warning text-center">
        <?= Yii::t('app', 'Too many lookups from your connection — please wait a moment and try again.') ?>
    </div>
<?php elseif ($term !== '' && $notFound): ?>
    <?= EmptyStateWidget::widget([
        'icon' => 'bi-upc-scan',
        'message' => Yii::t('app', 'No delivery found') . ' ' . Html::encode($term),
        'hint' => Yii::t('app', 'Double-check the tracking number (or use your delivery code).'),
        'action' => [
            'label' => Yii::t('app', 'Track a parcel'),
            'url' => Url::to(['/track']),
        ],
    ]) ?>
<?php endif; ?>

<?php if ($delivery !== null && !$rateLimited): ?>
    <?php if ($isAuthorized): ?>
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
                    <div class="d-flex gap-2">
                        <?php if ($isGuestAuthorized): ?>
                            <a class="btn btn-outline-primary btn-sm" href="<?= Url::to(['/customer/view', 'id' => $order->id]) ?>">
                                <i class="bi bi-eye me-1"></i><?= Yii::t('app', 'Order details') ?>
                            </a>
                        <?php endif; ?>
                        <?php
                        $payment = $delivery !== null ? $delivery->payment : null;
                        $paymentMethod = $payment !== null ? $payment->payment_method : null;
                        if ($paymentMethod !== null): ?>
                            <?php
                            $payBadge = 'kd-pay-badge';
                            if ($paymentMethod === 'bakong_khqr') $payBadge .= ' kd-pay-khqr';
                            else $payBadge .= ' kd-pay-cod';
                            ?>
                            <span class="<?= $payBadge ?>"><?= Html::encode(ucfirst($paymentMethod)) ?></span>
                            <?php if ($order !== null): ?>
                                <span class="badge text-bg-secondary small">
                                    <i class="bi bi-currency-dollar me-1"></i><?= Yii::t('app', 'Pays') ?>: <?= Html::encode(Order::PAYMENT_RESPONSIBILITY_MAP[$order->payment_responsibility] ?? 'Sender') ?>
                                </span>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="kd-pay-badge">COD</span>
                            <?php if ($order !== null): ?>
                                <span class="badge text-bg-secondary small">
                                    <i class="bi bi-currency-dollar me-1"></i><?= Yii::t('app', 'Pays') ?>: <?= Html::encode(Order::PAYMENT_RESPONSIBILITY_MAP[$order->payment_responsibility] ?? 'Sender') ?>
                                </span>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="p-3">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="small text-muted"><?= Yii::t('app', 'Status') ?></span>
                    <?= StatusBadgeWidget::widget(['status' => (int) $delivery->status, 'htmlOptions' => ['id' => 'track-status-badge']]) ?>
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
                        $pickupAddress = $order !== null ? OrderAddress::find()
                            ->where(['order_id' => $order->id, 'address_type' => OrderAddress::TYPE_PICKUP])
                            ->one() : null;
                        $dropoffAddress = $order !== null ? OrderAddress::find()
                            ->where(['order_id' => $order->id, 'address_type' => OrderAddress::TYPE_DELIVERY])
                            ->one() : null;
                        ?>
                        <div class="fw-semibold small"><?= Html::encode($pickupAddress?->address_text ?? '—') ?></div>
                        <div class="small text-muted"><i class="bi bi-geo-alt-fill text-danger me-1"></i><?= Yii::t('app', 'Dropoff') ?></div>
                        <div class="fw-semibold small"><?= Html::encode($dropoffAddress?->address_text ?? '—') ?></div>
                    </div>
                </div>

                <?php
                // Pickup / dropoff coordinates (with lat/lng when available).
                $pickupCoords = $dropoffCoords = null;
                if ($pickupAddress !== null && $pickupAddress->latitude !== null && $pickupAddress->longitude !== null) {
                    $pickupCoords = [(float) $pickupAddress->latitude, (float) $pickupAddress->longitude];
                }
                if ($dropoffAddress !== null && $dropoffAddress->latitude !== null && $dropoffAddress->longitude !== null) {
                    $dropoffCoords = [(float) $dropoffAddress->latitude, (float) $dropoffAddress->longitude];
                }
                $showMap = ($delivery !== null) && ($pickupCoords !== null || $dropoffCoords !== null || $live !== null);
                $showLiveDriver = ($live !== null && in_array((int) $delivery->status, $activeStatuses, true));
                ?>

                <?php if ($showMap): ?>
                    <div class="border rounded-3 p-3 mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h2 class="h6 fw-bold mb-0"><?= Yii::t('app', 'Route &amp; live driver') ?></h2>
                            <?php if ($showLiveDriver): ?>
                                <span class="badge text-bg-success" id="track-live-badge"><?= Yii::t('app', 'Driver live') ?></span>
                            <?php else: ?>
                                <span class="badge text-bg-secondary" id="track-live-badge"><?= Yii::t('app', 'Route only') ?></span>
                            <?php endif; ?>
                        </div>
                        <div id="track-live-map" style="height: 340px; border-radius: .5rem; border: 1px solid var(--bs-border-color);"></div>
                        <p class="text-muted small mt-2 mb-0" id="track-live-note">
                            <?php if ($showLiveDriver && $live['last_seen_at'] !== null): ?>
                                <?= Yii::t('app', 'Last seen') ?> <?= Html::encode($live['last_seen_at']) ?> · <?= Yii::t('app', 'updates live') ?>.
                            <?php elseif ($showLiveDriver): ?>
                                <?= Yii::t('app', 'Waiting for the driver\'s first GPS fix…') ?>
                            <?php else: ?>
                                <?= Yii::t('app', 'Estimated route &amp; ETA (driving).') ?>
                            <?php endif; ?>
                        </p>
                        <div class="mt-1" id="track-eta" style="font-size:.8rem;font-family:var(--bs-font-monospace);color:#0d6efd"></div>
                    </div>
                <?php endif; ?>

                <div class="mb-3">
                    <div class="fw-semibold small mb-2" data-i18n="col_status"><?= Yii::t('app', 'Status audit trail') ?></div>
                    <?= TrackingTimelineWidget::widget([
                        'steps' => TrackingTimelineWidget::fromDelivery($delivery),
                    ]) ?>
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
    <?php else: ?>
        <!-- Lock screen: delivery exists but viewer is not authorized. -->
        <div class="kd-panel mb-4 text-center">
            <div class="p-4">
                <div class="fs-1 text-muted mb-3">🔒</div>
                <h3 class="h5 fw-bold mb-2"><?= Yii::t('app', 'Order details are private') ?></h3>
                <p class="text-muted mb-4">
                    <?= Yii::t('app', 'You found tracking {tracking}, but full details (addresses, payment, proof of delivery) require authorization.', [
                        'tracking' => Html::encode($term),
                    ]) ?>
                </p>
                <?php if (Yii::$app->user->isGuest): ?>
                    <p class="text-muted small mb-3"><?= Yii::t('app', 'Use the guest tracking form above with your tracking number and both phone numbers, or sign in if the order belongs to your account.') ?></p>
                    <div class="d-grid gap-2">
                        <a class="btn btn-primary w-100" href="<?= Url::to(['/site/login']) ?>">
                            <?= Yii::t('app', 'Sign in') ?>
                        </a>
                    </div>
                <?php else: ?>
                    <p class="text-muted small mb-3"><?= Yii::t('app', 'This order is not linked to your account.') ?></p>
                    <a class="btn btn-outline-primary w-100" href="<?= Url::to(['/site/logout']) ?>?<?= Yii::$app->request->csrfParam ?>=<?= Yii::$app->request->getCsrfToken() ?>">
                        <?= Yii::t('app', 'Sign in as another customer') ?>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
<?php endif; ?>

<?php if ($showMap && $isAuthorized): ?>
    <?php $this->registerJsFile('@web/js/live-map.js', ['position' => \yii\web\View::POS_HEAD]); ?>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
    (function () {
        'use strict';

        var LIVE = <?= $live !== null ? json_encode([
            'deliveryCode' => $live['delivery_code'],
            'latitude' => $live['latitude'],
            'longitude' => $live['longitude'],
            'driverCode' => $live['driver_code'],
            'lastSeen' => $live['last_seen_at'],
        ], JSON_UNESCAPED_SLASHES) : 'null' ?>;
        var WS_URL = '<?= $wsUrl ?>';
        var PICKUP = <?= $pickupCoords !== null ? json_encode($pickupCoords) : 'null' ?>;
        var DROPOFF = <?= $dropoffCoords !== null ? json_encode($dropoffCoords) : 'null' ?>;
        var DELIVERY_CODE = <?= json_encode($delivery !== null ? $delivery->delivery_code : '') ?>;
        var SHOW_LIVE_DRIVER = <?= $showLiveDriver ? 'true' : 'false' ?>;
        var DELIVERY_STATUS = <?= $delivery !== null ? (int) $delivery->status : 'null' ?>;

        var map = null, pin = null;

        function note(text) {
            var el = document.getElementById('track-live-note');
            if (el) { el.textContent = text; }
        }
        function etaText(text) {
            var el = document.getElementById('track-eta');
            if (el) { el.textContent = text; }
        }

        /** Draw (or redraw) the OSRM road-snapped route: Pickup -> [driver if live] -> Dropoff. */
        function drawRouteNow() {
            if (!map || !window.liveMap) return;
            var waypoints = [];
            if (PICKUP) waypoints.push(PICKUP);
            if (SHOW_LIVE_DRIVER && LIVE && LIVE.latitude != null && LIVE.longitude != null) {
                waypoints.push([LIVE.latitude, LIVE.longitude]);
            }
            if (DROPOFF) waypoints.push(DROPOFF);

            if (waypoints.length >= 2) {
                liveMap.drawRoute('track-live-map', waypoints).then(function (info) {
                    if (info.fallback) {
                        etaText('Route (straight-line, OSRM unavailable): ' + info.distanceKm + ' km');
                    } else {
                        etaText('ETA ' + info.etaMin + ' min · ' + info.distanceKm + ' km');
                    }
                });
            }
        }

        function initMap() {
            if (!window.liveMap || !window.L) {
                var m = document.getElementById('track-live-map');
                if (m) { m.innerHTML = '<div class="p-4 text-muted small">Map library unavailable.</div>'; }
                return;
            }
            map = liveMap.init('track-live-map', { center: [11.5564, 104.9282], zoom: 13 });

            // Pickup marker
            if (PICKUP) {
                liveMap.addPickupMarker('track-live-map', PICKUP, '<?= Yii::t('app', 'Pickup') ?>');
            }
            // Dropoff marker
            if (DROPOFF) {
                liveMap.addDropoffMarker('track-live-map', DROPOFF, '<?= Yii::t('app', 'Dropoff') ?>');
            }

            // Draw route + ETA (pickup -> [driver if live] -> dropoff)
            drawRouteNow();

            // Live driver pin (only while active in-transit state).
            if (SHOW_LIVE_DRIVER && LIVE) {
                pin = liveMap.addDriverMarker('track-live-map', 'driver-' + DELIVERY_CODE,
                    [LIVE.latitude != null ? LIVE.latitude : (PICKUP ? PICKUP[0] : 11.5564),
                     LIVE.longitude != null ? LIVE.longitude : (PICKUP ? PICKUP[1] : 104.9282)],
                    { driverCode: LIVE.driverCode, online: true });
            }

            // Fit to markers
            setTimeout(function () { liveMap.fitToMarkers('track-live-map', [60, 60]); }, 100);
        }

        function onEvent(ev) {
            if (!ev || !ev.delivery_code || ev.delivery_code !== DELIVERY_CODE) { return; }

            if (ev.type === 'driver-location' && ev.location) {
                var p = [ev.location.latitude, ev.location.longitude];
                LIVE.latitude = p[0];
                LIVE.longitude = p[1];
                if (SHOW_LIVE_DRIVER) {
                    if (pin) {
                        pin.setLatLng(p);
                        if (map && !map.getBounds().contains(p)) { map.panTo(p); }
                    } else {
                        pin = liveMap.addDriverMarker('track-live-map', 'driver-' + DELIVERY_CODE, p,
                            { driverCode: ev.driver_code, online: true });
                    }
                }
                // Redraw the road-snapped route so the line follows the driver's new position.
                drawRouteNow();
                var when = new Date(ev.location.received_at.replace(' ', 'T') + 'Z').toLocaleTimeString();
                note('Driver last seen at ' + when + ' · updates live.');
            }

            if (ev.type === 'delivery-status') {
                var terminal = [100, 110, 120, 130];
                var b = document.getElementById('track-status-badge');
                if (b) {
                    var KD_CLASS = { 10: 'kd-status-pending', 20: 'kd-status-confirmed', 30: 'kd-status-ready_for_dispatch', 40: 'kd-status-assigned', 50: 'kd-status-accepted', 60: 'kd-status-going_to_pickup', 70: 'kd-status-picked_up', 80: 'kd-status-in_transit', 90: 'kd-status-arrived', 100: 'kd-status-delivered', 110: 'kd-status-failed', 120: 'kd-status-returned', 130: 'kd-status-cancelled' };
                    b.className = 'kd-status ' + (KD_CLASS[ev.status] || 'kd-status-pending');
                    var label = ev.status_label || ('status ' + ev.status);
                    var replaced = false;
                    for (var i = b.childNodes.length - 1; i >= 0; i--) {
                        if (b.childNodes[i].nodeType === 3) {
                            b.childNodes[i].nodeValue = label;
                            replaced = true;
                            break;
                        }
                    }
                    if (!replaced) { b.appendChild(document.createTextNode(label)); }
                }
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
                ws.send(JSON.stringify({ type: 'subscribe', delivery: DELIVERY_CODE }));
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
        var pollTimer = null;
        var POLL_INTERVAL_MS = 10000; // 10 second fallback polling

        initMap();
        if (SHOW_LIVE_DRIVER) {
            connect();
            // Fallback: poll the server every 10s if WebSocket cannot connect.
            // The server exposes driver live location via the track page data already loaded.
            pollTimer = setInterval(function () {
                if (ws && ws.readyState === WebSocket.OPEN) return; // WS is live, skip polling
                fetchLiveDriver();
            }, POLL_INTERVAL_MS);
        }

        /** Fetch latest driver location via a lightweight AJAX polling endpoint. */
        function fetchLiveDriver() {
            if (!SHOW_LIVE_DRIVER || !LIVE || !LIVE.deliveryCode) return;
            // Re-use the existing live-map route /track/live-location?delivery=... if available.
            // Fall back to re-fetching the track page (cheap, server-side computes live state).
            fetch('<?= Url::to(['/track']) ?>?t=' + encodeURIComponent(DELIVERY_CODE) + '&_live=1', {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            }).then(function (resp) {
                if (!resp.ok) return;
                return resp.json();
            }).then(function (data) {
                if (!data || !data.live) return;
                var loc = data.live;
                var p = [loc.latitude, loc.longitude];
                LIVE.latitude = p[0];
                LIVE.longitude = p[1];
                if (SHOW_LIVE_DRIVER) {
                    if (pin) {
                        pin.setLatLng(p);
                        if (map && !map.getBounds().contains(p)) { map.panTo(p); }
                    } else {
                        pin = liveMap.addDriverMarker('track-live-map', 'driver-' + DELIVERY_CODE, p,
                            { driverCode: loc.driverCode, online: true });
                    }
                }
                // Redraw the road-snapped route so the line follows the driver's new position.
                drawRouteNow();
                var when = new Date(loc.last_seen_at).toLocaleTimeString();
                note('Driver last seen at ' + when + ' · polling (WebSocket unavailable).');
            }).catch(function () {
                // Silent fail — polling is best-effort.
            });
        }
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

<script>
/* Guest tracking form: submit tracking + sender + recipient phone via AJAX. */
(function () {
    'use strict';
    const form = document.getElementById('guestTrackForm');
    if (!form) return;

    const btn     = document.getElementById('guestTrackBtn');
    const errorEl = document.getElementById('guestTrackError');
    const inputs  = form.querySelectorAll('input');

    function setLoading(loading) {
        if (btn) {
            btn.disabled = loading;
            btn.textContent = loading
                ? <?= json_encode(Yii::t('app', 'Verifying…')) ?>
                : <?= json_encode(Yii::t('app', 'Verify & track')) ?>;
        }
        inputs.forEach(i => i.disabled = loading);
        if (errorEl) errorEl.style.display = 'none';
        inputs.forEach(i => i.classList.remove('is-invalid'));
    }

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        setLoading(true);

        const params = new URLSearchParams(new FormData(form));

        fetch('<?= Url::to(['/track/guest-verify']) ?>', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
                '<?= Yii::$app->request->csrfParam ?>': '<?= Yii::$app->request->getCsrfToken() ?>',
            },
            body: params.toString(),
        })
        .then(function (resp) {
            if (!resp.ok) {
                return resp.json().then(function (json) {
                    throw new Error(json.error || 'Verification failed.');
                });
            }
            return resp.json();
        })
        .then(function (data) {
            if (data.success && data.redirect) {
                window.location.href = data.redirect;
            } else {
                throw new Error(data.error || 'Verification failed.');
            }
        })
        .catch(function (err) {
            setLoading(false);
            if (errorEl) {
                errorEl.textContent = err.message;
                errorEl.style.display = 'block';
            }
            // Shake inputs on failure.
            inputs.forEach(i => {
                i.classList.add('is-invalid');
                i.classList.remove('is-invalid');
                void i.offsetWidth; // force reflow
                i.classList.add('is-invalid');
            });
        });
    });
})();
</script>
