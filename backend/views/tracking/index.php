<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var array $drivers      normalized driver rows (see TrackingController) */
/** @var array $deliveries   active delivery rows (now incl. pickup/dropoff coords) */
/** @var array $trails       driver_id => [[lat,lng],...] last 30 fixes */
/** @var string $wsUrl       ws://... client URL (params: tracking.wsClientUrl) */
/** @var int $onlineWindow   seconds a driver counts as online */

use common\models\Driver;
use yii\helpers\Html;

$this->title = 'Live tracking';

$driverById = [];
foreach ($drivers as $d) {
    $driverById[$d['id']] = $d;
}

$this->registerJsFile('@web/js/live-map.js', ['position' => \yii\web\View::POS_HEAD]);
?>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<style>
    #track-map { height: calc(100vh - 170px); min-height: 480px; border-radius: .75rem; border: 1px solid var(--bs-border-color); }
    .track-side { width: 400px; flex-shrink: 0; }
    .track-row { display: flex; align-items: center; justify-content: space-between; gap: .5rem; padding: .55rem 0; border-bottom: 1px solid var(--bs-border-color); font-size: .85rem; cursor: pointer; }
    .track-row:last-child { border-bottom: 0; }
    .track-row:hover { background: rgba(13,110,253,.06); }
    .track-row.active { background: #e7f1ff; border-left: 3px solid #0d6efd; }
    .dot { width: .6rem; height: .6rem; border-radius: 50%; display: inline-block; }
    .dot.on { background: #198754; }
    .dot.off { background: #adb5bd; }
    .leaflet-div-pin { text-align: center; }
    .ws-state { font-size: .75rem; }
    .track-eta { font-size: .75rem; font-weight: 700; font-family: var(--bs-font-monospace); color: #0d6efd; background: #e7f1ff; border: 1px solid #bcd5ff; border-radius: .35rem; padding: .1rem .5rem; white-space: nowrap; }
</style>

<div class="d-flex gap-3" style="align-items: flex-start">
    <div class="flex-grow-1" style="min-width: 0">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h2 class="h4 fw-bold mb-0">Live tracking</h2>
            <span class="badge text-bg-light border ws-state" id="ws-state">connecting&hellip;</span>
        </div>
        <div id="track-map" aria-label="Dispatcher live map"></div>
        <p class="text-muted small mt-2 mb-0">
            Online = a GPS fix received within the last <?= (int) $onlineWindow ?>s &middot;
            tiles &copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors &middot;
            markers update over <code><?= Html::encode($wsUrl !== '' ? $wsUrl : 'ws server (not configured)') ?></code>
        </p>
    </div>

    <div class="track-side">
        <div class="border rounded-3 p-3 mb-3">
            <h2 class="h6 fw-bold text-muted text-uppercase mb-2">Active deliveries</h2>
            <div id="delivery-list">
                <?php if ($deliveries === []): ?>
                    <p class="text-muted small mb-0">Nothing out for delivery right now.</p>
                <?php endif; ?>
                <?php foreach ($deliveries as $dlv): ?>
                    <div class="track-row" data-delivery-code="<?= Html::encode($dlv['delivery_code']) ?>"
                         data-driver-id="<?= $dlv['driver_id'] !== null ? (int) $dlv['driver_id'] : '' ?>"
                         data-pickup-lat="<?= $dlv['pickup_lat'] !== null ? (float) $dlv['pickup_lat'] : '' ?>"
                         data-pickup-lng="<?= $dlv['pickup_lng'] !== null ? (float) $dlv['pickup_lng'] : '' ?>"
                         data-dropoff-lat="<?= $dlv['dropoff_lat'] !== null ? (float) $dlv['dropoff_lat'] : '' ?>"
                         data-dropoff-lng="<?= $dlv['dropoff_lng'] !== null ? (float) $dlv['dropoff_lng'] : '' ?>"
                         data-delivery-status="<?= (int) $dlv['status'] ?>">
                        <div class="d-flex align-items-center gap-2" style="min-width:0">
                            <span class="fw-bold" style="white-space: nowrap"><?= Html::encode($dlv['delivery_code']) ?></span>
                            <span class="badge text-bg-secondary" data-field="status"><?= Html::encode($dlv['status_label']) ?></span>
                        </div>
                        <span class="text-muted" style="white-space: nowrap">
                            <?= $dlv['driver_code'] !== null ? Html::encode($dlv['driver_code']) : 'unassigned' ?>
                        </span>
                        <span class="track-eta" data-field="eta" style="display:none">ETA — · km —</span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="border rounded-3 p-3">
            <h2 class="h6 fw-bold text-muted text-uppercase mb-2">Drivers</h2>
            <div id="driver-list">
                <?php foreach ($drivers as $d): ?>
                    <div class="track-row" data-driver-code="<?= Html::encode($d['driver_code']) ?>"
                         data-driver-id="<?= (int) $d['id'] ?>">
                        <div class="d-flex align-items-center gap-2">
                            <span class="dot <?= $d['online'] ? 'on' : 'off' ?>" data-field="dot"></span>
                            <span class="fw-bold"><?= Html::encode($d['driver_code']) ?></span>
                            <span class="text-muted"><?= Html::encode($d['availability']) ?></span>
                        </div>
                        <span class="text-muted small" data-field="seen">
                            <?= $d['last_seen_at'] !== null ? 'seen ' . Html::encode($d['last_seen_at']) : 'never seen' ?>
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
(function () {
    'use strict';

    var BOOT = <?= json_encode([
        'drivers' => $drivers,
        'deliveries' => $deliveries,
        'trails' => $trails,
        'wsUrl' => $wsUrl,
        'onlineWindow' => (int) $onlineWindow,
    ], JSON_UNESCAPED_SLASHES) ?>;
    var POLL_URL = '<?= \yii\helpers\Url::toRoute(['tracking/locations']) ?>';
    var state = { markers: {}, trails: {}, route: null, activeDelivery: null, map: null };

    var wsUrl = BOOT.wsUrl;
    var ws = null, wsReconnectDelay = 1000, wsClosed = false;
    var pollTimer = null;

    function el(tag, className, text) {
        var n = document.createElement(tag);
        if (className) { n.className = className; }
        if (text !== undefined) { n.textContent = text; }
        return n;
    }

    function nowLabel() {
        var d = new Date();
        var h = String(d.getHours()).padStart(2, '0');
        var m = String(d.getMinutes()).padStart(2, '0');
        var s = String(d.getSeconds()).padStart(2, '0');
        return d.toLocaleDateString(undefined, { month: 'short', day: 'numeric' }) + ', ' + h + ':' + m + ':' + s;
    }

    function ensureDriverRow(driverCode) {
        var row = document.querySelector('#driver-list [data-driver-code="' + driverCode + '"]');
        if (row) { return row; }
        row = el('div', 'track-row');
        row.setAttribute('data-driver-code', driverCode);
        row.setAttribute('data-driver-id', '');
        var left = el('div', 'd-flex align-items-center gap-2');
        var dot = el('span', 'dot on'); dot.setAttribute('data-field', 'dot');
        left.appendChild(dot);
        left.appendChild(el('span', 'fw-bold', driverCode));
        var seen = el('span', 'text-muted small', 'seen just now');
        seen.setAttribute('data-field', 'seen');
        row.appendChild(left);
        row.appendChild(seen);
        var list = document.getElementById('driver-list');
        var empty = list.querySelector('p.text-muted');
        if (empty) { empty.remove(); }
        list.appendChild(row);
        return row;
    }

    function ensureDeliveryRow(dlvCode, label, driverCode) {
        var row = document.querySelector('#delivery-list [data-delivery-code="' + dlvCode + '"]');
        if (row) {
            row.querySelector('[data-field="status"]').textContent = label;
            row.querySelector('.text-muted').textContent = driverCode || 'unassigned';
            return row;
        }
        row = el('div', 'track-row');
        row.setAttribute('data-delivery-code', dlvCode);
        var left = el('div', 'd-flex align-items-center gap-2');
        left.appendChild(el('span', 'fw-bold', dlvCode));
        var badge = el('span', 'badge text-bg-secondary', label);
        badge.setAttribute('data-field', 'status');
        left.appendChild(badge);
        var right = el('span', 'text-muted', driverCode || 'unassigned');
        row.appendChild(left);
        row.appendChild(right);
        var eta = el('span', 'track-eta', 'ETA — · km —');
        eta.setAttribute('data-field', 'eta');
        eta.style.display = 'none';
        row.appendChild(eta);
        var list = document.getElementById('delivery-list');
        var empty = list.querySelector('p.text-muted');
        if (empty) { empty.remove(); }
        list.appendChild(row);
        return row;
    }

    var map = null;
    function initMap() {
        if (!window.liveMap || !window.L) {
            var m = document.getElementById('track-map');
            if (m) {
                m.innerHTML = '<div class="p-5 text-muted">The map library could not be loaded (CDN unavailable). ' +
                              'The sidebar and updates still work.</div>';
            }
            return;
        }
        map = liveMap.init('track-map', { center: [11.5564, 104.9282], zoom: 13 });
        state.map = map;

        // Initial driver markers from bootstrap payload.
        BOOT.drivers.forEach(function (d) {
            if (d.last_latitude == null) { return; }
            var marker = liveMap.addDriverMarker('track-map', d.id, [d.last_latitude, d.last_longitude], {
                driverCode: d.driver_code,
                online: d.online,
                availability: d.availability,
            });
            state.markers[d.driver_code] = marker;
        });

        // GPS trails — road-snapped via OSRM match (falls back to straight).
        Object.keys(BOOT.trails).forEach(function (driverId) {
            var pts = BOOT.trails[driverId];
            if (pts.length >= 2) {
                liveMap.matchTrail('track-map', driverId, pts);
            }
        });

        // Initial pickup/dropoff markers + routes for active deliveries.
        BOOT.deliveries.forEach(function (dlv) {
            if (dlv.pickup_lat != null && dlv.pickup_lng != null) {
                liveMap.addPickupMarker('track-map', [dlv.pickup_lat, dlv.pickup_lng], dlv.delivery_code);
            }
            if (dlv.dropoff_lat != null && dlv.dropoff_lng != null) {
                liveMap.addDropoffMarker('track-map', [dlv.dropoff_lat, dlv.dropoff_lng], dlv.delivery_code);
            }
            if (dlv.pickup_lat != null && dlv.pickup_lng != null &&
                dlv.dropoff_lat != null && dlv.dropoff_lng != null &&
                dlv.driver_id) {
                var driverLoc = BOOT.drivers.find(function (d) { return d.id === dlv.driver_id; });
                var waypoints = [[dlv.pickup_lat, dlv.pickup_lng]];
                if (driverLoc && driverLoc.last_latitude != null) {
                    waypoints.push([driverLoc.last_latitude, driverLoc.last_longitude]);
                }
                waypoints.push([dlv.dropoff_lat, dlv.dropoff_lng]);
                liveMap.drawRoute('track-map', waypoints).then(function (info) {
                    var row = document.querySelector('#delivery-list [data-delivery-code="' + dlv.delivery_code + '"]');
                    if (row) {
                        var eta = row.querySelector('[data-field="eta"]');
                        if (eta) {
                            eta.textContent = 'ETA ' + info.etaMin + ' min · ' + info.distanceKm + ' km';
                            eta.style.display = '';
                        }
                    }
                });
            }
        });

        var pts = [];
        BOOT.drivers.forEach(function (d) {
            if (d.last_latitude != null) { pts.push([d.last_latitude, d.last_longitude]); }
        });
        if (pts.length) { map.fitBounds(pts, { padding: [40, 40] }); }
    }

    /** Redraw the road-snapped route for the currently selected delivery (if any). */
    function redrawSelectedRoute() {
        if (!state.activeDelivery || !map || !window.liveMap) return;
        var dlv = state.activeDelivery;
        if (dlv.pickup_lat === '' || dlv.pickup_lng === '' ||
            dlv.dropoff_lat === '' || dlv.dropoff_lng === '') return;

        var pickup = [parseFloat(dlv.pickup_lat), parseFloat(dlv.pickup_lng)];
        var dropoff = [parseFloat(dlv.dropoff_lat), parseFloat(dlv.dropoff_lng)];
        var waypoints = [pickup];

        var did = dlv.driver_id;
        if (did) {
            var driverRow = document.querySelector('#driver-list [data-driver-id="' + did + '"]');
            var marker = state.markers && state.markers[driverRow ? driverRow.querySelector('.fw-bold').textContent : null];
            if (marker) {
                var ll = marker.getLatLng();
                waypoints.push([ll.lat, ll.lng]);
            }
        }
        waypoints.push(dropoff);

        liveMap.drawRoute('track-map', waypoints).then(function (info) {
            var row = document.querySelector('#delivery-list [data-delivery-code="' + dlv.delivery_code + '"]');
            if (row) {
                var eta = row.querySelector('[data-field="eta"]');
                if (eta) {
                    eta.textContent = 'ETA ' + info.etaMin + ' min · ' + info.distanceKm + ' km';
                    eta.style.display = '';
                }
            }
            // Zoom to the route.
            setTimeout(function () {
                if (liveMap.maps['track-map']) {
                    var group = L.featureGroup([L.polyline(waypoints)]);
                    map.fitBounds(group.getBounds(), { padding: [70, 70] });
                }
            }, 100);
        });
    }

    function addDriverMarkerFromBoot(d) {
        if (!map || d.last_latitude == null) return;
        var marker = liveMap.addDriverMarker('track-map', d.id, [d.last_latitude, d.last_longitude], {
            driverCode: d.driver_code,
            online: d.online,
            availability: d.availability,
        });
        state.markers[d.driver_code] = marker;
    }

    function updateDriverMarker(driverId, latlng, online, availability) {
        var row = document.querySelector('#driver-list [data-driver-id="' + driverId + '"]');
        var driverCode = row ? row.querySelector('.fw-bold').textContent : null;
        var marker = liveMap.addDriverMarker('track-map', driverId, latlng, {
            driverCode: driverCode,
            online: online,
            availability: availability,
        });
        state.markers[driverCode] = marker;
        return driverCode;
    }

    function onEvent(ev) {
        if (!ev || typeof ev !== 'object') { return; }

        if (ev.type === 'driver-location') {
            var loc = ev.location || {};
            if (loc.latitude == null || loc.longitude == null) { return; }
            var latlng = [loc.latitude, loc.longitude];
            var driverCode = updateDriverMarker(ev.driver_id, latlng, true, null);
            var row = ensureDriverRow(driverCode);
            row.querySelector('[data-field="dot"]').className = 'dot on';
            row.querySelector('[data-field="seen"]').textContent = 'seen ' + nowLabel();

            // Redraw the selected delivery's road-snapped route so the line
            // follows the driver's new position (Pickup -> Driver -> Dropoff).
            if (state.activeDelivery && state.activeDelivery.driver_id &&
                String(state.activeDelivery.driver_id) === String(ev.driver_id)) {
                redrawSelectedRoute();
            }
        }

        if (ev.type === 'delivery-status') {
            if (!ev.delivery_code) { return; }
            var label = ev.status_label || ('status ' + ev.status);
            ensureDeliveryRow(ev.delivery_code, label, ev.driver_code || null);
            var terminal = [100, 110, 120, 130];
            if (terminal.indexOf(ev.status) !== -1 && ev.driver_code) {
                var dr = document.querySelector('#driver-list [data-driver-code="' + ev.driver_code + '"]');
                if (dr) {
                    dr.querySelector('[data-field="seen"]').textContent = 'delivery finished ' + nowLabel();
                }
            }
        }
    }

    function setWsState(text, live) {
        var badge = document.getElementById('ws-state');
        badge.textContent = text;
        badge.className = 'badge border ws-state ' + (live ? 'text-bg-success' : 'text-bg-light');
    }

    function connectWs() {
        if (!wsUrl) { setWsState('ws server not configured', false); startPolling(); return; }
        ws = new WebSocket(wsUrl);
        ws.onopen = function () {
            wsReconnectDelay = 1000;
            wsClosed = false;
            setWsState('live', true);
            ws.send(JSON.stringify({ type: 'subscribe', rooms: ['dispatch'] }));
        };
        ws.onmessage = function (msg) {
            try { onEvent(JSON.parse(msg.data)); } catch (e) { /* ignore bad frames */ }
        };
        ws.onclose = function () {
            if (wsClosed) { return; }
            setWsState('reconnecting…', false);
            startPolling();
            setTimeout(connectWs, wsReconnectDelay);
            wsReconnectDelay = Math.min(wsReconnectDelay * 2, 30000);
        };
        ws.onerror = function () { ws.close(); };
    }

    function startPolling() {
        if (pollTimer) return;
        pollTimer = setInterval(function () {
            fetch(POLL_URL, { cache: 'no-cache', credentials: 'same-origin' })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    if (!data || !Array.isArray(data.drivers)) return;
                    data.drivers.forEach(function (d) {
                        if (d.latitude == null || d.longitude == null) return;
                        var driverCode = updateDriverMarker(d.id, [d.latitude, d.longitude], d.online, null);
                        var row = document.querySelector('#driver-list [data-driver-id="' + d.id + '"]');
                        if (row) {
                            row.querySelector('[data-field="dot"]').className = 'dot ' + (d.online ? 'on' : 'off');
                            row.querySelector('[data-field="seen"]').textContent = 'seen ' + nowLabel();
                        }
                    });
                })
                .catch(function () { /* silent; retry next tick */ });
        }, 10000);
    }

    function stopPolling() {
        if (pollTimer) { clearInterval(pollTimer); pollTimer = null; }
    }

    // Click a delivery row -> highlight pickup -> driver -> dropoff route + ETA.
    document.getElementById('delivery-list').addEventListener('click', function (e) {
        var row = e.target.closest('[data-delivery-code]');
        if (!row) return;
        document.querySelectorAll('#delivery-list .track-row').forEach(function (r) { r.classList.remove('active'); });
        row.classList.add('active');

        var dlvCode = row.getAttribute('data-delivery-code');
        var pl = row.getAttribute('data-pickup-lat');
        var pg = row.getAttribute('data-pickup-lng');
        var dl = row.getAttribute('data-dropoff-lat');
        var dg = row.getAttribute('data-dropoff-lng');
        var did = row.getAttribute('data-driver-id');
        var status = parseInt(row.getAttribute('data-delivery-status') || '0', 10);

        if (!map || pl === '' || pg === '' || dl === '' || dg === '') {
            return;
        }

        // Remember the selected delivery so driver-location updates redraw its route.
        state.activeDelivery = {
            delivery_code: dlvCode,
            driver_id: did,
            pickup_lat: pl,
            pickup_lng: pg,
            dropoff_lat: dl,
            dropoff_lng: dg,
        };

        // Clear any previous route before drawing a new one (no overlapping lines).
        liveMap.clearRoute('track-map');

        var pickup = [parseFloat(pl), parseFloat(pg)];
        var dropoff = [parseFloat(dl), parseFloat(dg)];
        var waypoints = [pickup];

        // Insert driver position if online/active and in an active state.
        var activeStatuses = [40, 50, 60, 70, 80, 90];
        if (did && activeStatuses.indexOf(status) !== -1) {
            var driverRow = document.querySelector('#driver-list [data-driver-id="' + did + '"]');
            var marker = state.markers && state.markers[driverRow ? driverRow.querySelector('.fw-bold').textContent : null];
            if (marker) {
                var ll = marker.getLatLng();
                waypoints.push([ll.lat, ll.lng]);
            } else {
                // Fallback: use pickup->dropoff only.
            }
        }
        waypoints.push(dropoff);

        liveMap.drawRoute('track-map', waypoints).then(function (info) {
            var eta = row.querySelector('[data-field="eta"]');
            if (eta) {
                eta.textContent = 'ETA ' + info.etaMin + ' min · ' + info.distanceKm + ' km';
                eta.style.display = '';
            }
            // Zoom to the route.
            setTimeout(function () {
                if (liveMap.maps['track-map']) {
                    var group = L.featureGroup([L.polyline(waypoints)]);
                    map.fitBounds(group.getBounds(), { padding: [70, 70] });
                }
            }, 100);
        });
    });

    // Click a driver row -> center on that driver.
    document.getElementById('driver-list').addEventListener('click', function (e) {
        var row = e.target.closest('[data-driver-id]');
        if (!row || !map) return;
        var did = row.getAttribute('data-driver-id');
        var code = row.querySelector('.fw-bold').textContent;
        var marker = state.markers[code];
        if (marker) {
            map.setView(marker.getLatLng(), 15);
            marker.openPopup();
        }
    });

    function setActiveDeliveryMarker(driverId, latlng, deliveryCode) {
        // ensure a highlighted driver marker for the selected delivery
    }

    function start() {
        if (window.L) {
            initMap();
        }
        connectWs();
    }

    start();
})();
</script>
