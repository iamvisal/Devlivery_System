<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var array $drivers      normalized driver rows (see TrackingController) */
/** @var array $deliveries   active delivery rows */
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
?>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
      integrity="sha256-p4NxAoJBhIIN+npNHjT+kijJmr0BD1fzOqjwIIfs5bc=" crossorigin="">
<style>
    #track-map { height: calc(100vh - 170px); min-height: 480px; border-radius: .75rem; border: 1px solid var(--bs-border-color); }
    .track-side { width: 400px; flex-shrink: 0; }
    .track-row { display: flex; align-items: center; justify-content: space-between; gap: .5rem; padding: .55rem 0; border-bottom: 1px solid var(--bs-border-color); font-size: .85rem; }
    .track-row:last-child { border-bottom: 0; }
    .dot { width: .6rem; height: .6rem; border-radius: 50%; display: inline-block; }
    .dot.on { background: #198754; }
    .dot.off { background: #adb5bd; }
    .leaflet-div-pin { text-align: center; }
    .ws-state { font-size: .75rem; }
</style>

<div class="d-flex gap-3" style="align-items: flex-start">
    <div class="flex-grow-1" style="min-width: 0">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h1 class="h4 fw-bold mb-0">Live tracking</h1>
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
                    <div class="track-row" data-delivery-code="<?= Html::encode($dlv['delivery_code']) ?>">
                        <div class="d-flex align-items-center gap-2" style="min-width:0">
                            <span class="fw-bold" style="white-space: nowrap"><?= Html::encode($dlv['delivery_code']) ?></span>
                            <span class="badge text-bg-secondary" data-field="status"><?= Html::encode($dlv['status_label']) ?></span>
                        </div>
                        <span class="text-muted" style="white-space: nowrap">
                            <?= $dlv['driver_code'] !== null ? Html::encode($dlv['driver_code']) : 'unassigned' ?>
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="border rounded-3 p-3">
            <h2 class="h6 fw-bold text-muted text-uppercase mb-2">Drivers</h2>
            <div id="driver-list">
                <?php foreach ($drivers as $d): ?>
                    <div class="track-row" data-driver-code="<?= Html::encode($d['driver_code']) ?>">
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

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
        integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV4lvTmcZB=" crossorigin=""></script>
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
    var state = { markers: {}, trails: {} };

    var wsUrl = BOOT.wsUrl;
    var ws = null, wsReconnectDelay = 1000, wsClosed = false;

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
        var list = document.getElementById('delivery-list');
        var empty = list.querySelector('p.text-muted');
        if (empty) { empty.remove(); }
        list.appendChild(row);
    }

    var map = null;
    function initMap() {
        map = L.map('track-map').setView([11.55, 104.92], 12); // Phnom Penh default
        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);

        // Initial markers from the bootstrap payload.
        BOOT.drivers.forEach(function (d) {
            if (d.last_latitude == null) { return; }
            addMarker(d.driver_code, [d.last_latitude, d.last_longitude], d.online, d.availability);
        });
        Object.keys(BOOT.trails).forEach(function (driverId) {
            addTrail(driverId, BOOT.trails[driverId]);
        });

        var pts = [];
        BOOT.drivers.forEach(function (d) {
            if (d.last_latitude != null) { pts.push([d.last_latitude, d.last_longitude]); }
        });
        if (pts.length) { map.fitBounds(pts, { padding: [40, 40] }); }
    }

    function addMarker(driverCode, latlng, online, availability) {
        var color = online ? '#198754' : '#6c757d';
        var icon = L.divIcon({
            className: 'leaflet-div-pin',
            html: '<div style="width:18px;height:18px;border-radius:50%;background:' + color +
                  ';border:3px solid #fff;box-shadow:0 1px 4px rgba(0,0,0,.4)"></div>',
            iconSize: [18, 18],
            iconAnchor: [9, 9]
        });
        if (!state.markers[driverCode]) {
            state.markers[driverCode] = L.marker(latlng, { icon: icon }).addTo(map)
                .bindTooltip(driverCode, { permanent: false, direction: 'top' });
        } else {
            state.markers[driverCode].setLatLng(latlng);
            state.markers[driverCode].setIcon(icon);
        }
        state.markers[driverCode].setTooltipContent(driverCode + (availability ? ' · ' + availability : ''));
    }

    function addTrail(driverId, points) {
        if (points.length < 2) { return; }
        if (state.trails[driverId]) { state.trails[driverId].remove(); }
        state.trails[driverId] = L.polyline(points, { color: '#0d6efd', weight: 3, opacity: 0.6 }).addTo(map);
    }

    function onEvent(ev) {
        if (!ev || typeof ev !== 'object') { return; }

        if (ev.type === 'driver-location') {
            var loc = ev.location || {};
            if (loc.latitude == null || loc.longitude == null) { return; }
            var latlng = [loc.latitude, loc.longitude];
            addMarker(ev.driver_code, latlng, true, null);
            var key = String(ev.driver_id);
            var trail = (state.trailData && state.trailData[key]) || [];
            trail.push(latlng);
            if (trail.length > 30) { trail = trail.slice(trail.length - 30); }
            state.trailData = state.trailData || {};
            state.trailData[key] = trail;
            if (trail.length >= 2) { addTrail(key, trail); }
            var row = ensureDriverRow(ev.driver_code);
            row.querySelector('[data-field="dot"]').className = 'dot on';
            row.querySelector('[data-field="seen"]').textContent = 'seen ' + nowLabel();
        }

        if (ev.type === 'delivery-status') {
            if (!ev.delivery_code) { return; }
            var label = ev.status_label || ('status ' + ev.status);
            ensureDeliveryRow(ev.delivery_code, label, ev.driver_code || null);
            // Terminal status: the driver is free, drop its trail highlight.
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
        if (!wsUrl) { setWsState('ws server not configured', false); return; }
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
            setTimeout(connectWs, wsReconnectDelay);
            wsReconnectDelay = Math.min(wsReconnectDelay * 2, 30000);
        };
        ws.onerror = function () { ws.close(); };
    }

    function start() {
        if (window.L) {
            initMap();
        } else {
            var m = document.getElementById('track-map');
            if (m) {
                m.innerHTML = '<div class="p-5 text-muted">The map library could not be loaded (CDN unavailable). ' +
                              'The sidebar and WebSocket updates still work.</div>';
            }
        }
        connectWs();
    }

    start();
})();
</script>
