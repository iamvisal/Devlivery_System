<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var array $locations */
/** @var array $vehicleByDriver */
/** @var common\models\Driver[] $drivers */

use yii\bootstrap5\Html;
use yii\helpers\Json;
use yii\helpers\Url;

$this->title = 'GPS Location Map';

$this->registerCssFile('https://unpkg.com/leaflet@1.9.4/dist/leaflet.css');
$this->registerJsFile('https://unpkg.com/leaflet@1.9.4/dist/leaflet.js');

$fmt = Yii::$app->formatter;
$initial = static fn (string $name): string => mb_strtoupper(mb_substr($name, 0, 1));
?>

<div class="row g-3">

    <!-- Live map -->
    <div class="col-xl-8">
        <div class="card dms-panel">
            <div class="dms-panel-head">
                <h2 class="dms-panel-title">
                    Live driver positions
                    <span class="dms-live-badge" id="gpsLiveBadge"><span class="dms-live-pulse" aria-hidden="true"></span><span id="gpsLiveText">Live</span></span>
                </h2>
                <div class="dms-gps-controls">
                    <div class="form-check form-switch m-0">
                        <input class="form-check-input" type="checkbox" role="switch" id="gpsLive" checked>
                        <label class="form-check-label dms-muted-text" for="gpsLive">Auto-update</label>
                    </div>
                    <label class="visually-hidden" for="gpsInterval">Update every</label>
                    <select class="form-select form-select-sm" id="gpsInterval">
                        <option value="10">Every 10s</option>
                        <option value="15" selected>Every 15s</option>
                        <option value="30">Every 30s</option>
                        <option value="60">Every 60s</option>
                    </select>
                </div>
            </div>

            <div class="dms-map-wrap">
                <div id="driverMap" class="location-map dms-gps-map"></div>
                <div class="dms-map-tools">
                    <button class="btn btn-sm btn-light" id="gpsFit" type="button" title="Show all drivers"><i class="bi bi-arrows-fullscreen" aria-hidden="true"></i><span class="visually-hidden">Fit all</span></button>
                </div>
            </div>

            <div class="dms-map-footer">
                <span class="dms-muted-text" id="mapStatus" role="status" aria-live="polite">Loading…</span>
                <button class="btn btn-sm btn-primary" id="refreshMap" type="button"><i class="bi bi-arrow-clockwise" aria-hidden="true"></i> Refresh now</button>
            </div>
        </div>
    </div>

    <!-- Lists -->
    <div class="col-xl-4 d-flex flex-column gap-3">

        <div class="card dms-panel">
            <div class="dms-panel-head">
                <h2 class="dms-panel-title">
                    Drivers on the map
                    <span class="dms-panel-count"><?= count($locations) ?></span>
                </h2>
            </div>

            <?php if ($locations === []): ?>
                <div class="dms-empty">
                    <i class="bi bi-geo" aria-hidden="true"></i>
                    No GPS samples received yet.
                </div>
            <?php else: ?>
                <div class="dms-gps-list">
                    <?php foreach ($locations as $driverId => $row): ?>
                        <?php
                        $name = (string) $row['driver']->getDisplayName();
                        $trackUrl = Url::to(['track', 'driver_id' => $driverId]);
                        ?>
                        <div class="dms-gps-row" data-track-url="<?= Html::encode($trackUrl) ?>">
                            <span class="dms-person-avatar"><?= Html::encode($initial($name)) ?></span>
                            <div class="dms-gps-row-main">
                                <div class="dms-gps-row-name"><?= Html::encode($name) ?></div>
                                <div class="dms-meta">
                                    <?php if (!empty($vehicleByDriver[$driverId])): ?>
                                        <span class="dms-plate"><?= Html::encode($vehicleByDriver[$driverId]) ?></span>
                                    <?php else: ?>No vehicle<?php endif; ?>
                                    <span class="dms-meta-separator">·</span>
                                    <span data-recorded><?= Html::encode($fmt->asDatetime($row['location']->recorded_at)) ?></span>
                                </div>
                            </div>
                            <div class="dms-gps-row-actions">
                                <button type="button" class="btn btn-sm btn-light dms-btn-icon" data-locate title="Show on map" aria-label="Show <?= Html::encode($name) ?> on map"><i class="bi bi-crosshair" aria-hidden="true"></i></button>
                                <a class="btn btn-sm btn-light" href="<?= $trackUrl ?>">Track</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="card dms-panel">
            <div class="dms-panel-head">
                <h2 class="dms-panel-title">
                    All drivers
                    <span class="dms-panel-count"><?= count($drivers) ?></span>
                </h2>
            </div>
            <?php if ($drivers === []): ?>
                <div class="dms-empty">
                    <i class="bi bi-person-badge" aria-hidden="true"></i>
                    No active drivers.
                </div>
            <?php else: ?>
                <div class="dms-filter-bar py-2">
                    <label class="visually-hidden" for="gpsDriverSearch">Search drivers</label>
                    <div class="dms-input-icon">
                        <i class="bi bi-search" aria-hidden="true"></i>
                        <input type="search" class="form-control form-control-sm" id="gpsDriverSearch" placeholder="Search drivers">
                    </div>
                </div>
                <div class="dms-gps-all" id="gpsAllDrivers">
                    <?php foreach ($drivers as $driver): ?>
                        <?php $name = (string) $driver->getDisplayName(); ?>
                        <a class="dms-gps-all-row" href="<?= Url::to(['track', 'driver_id' => $driver->id]) ?>" data-name="<?= Html::encode(mb_strtolower($name)) ?>">
                            <span class="dms-person-avatar"><?= Html::encode($initial($name)) ?></span>
                            <span class="dms-person-name flex-grow-1"><?= Html::encode($name) ?></span>
                            <span class="dms-inline-link">History <i class="bi bi-chevron-right" aria-hidden="true"></i></span>
                        </a>
                    <?php endforeach; ?>
                    <div class="dms-empty py-3 d-none" id="gpsAllEmpty">No drivers match.</div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php
$dataUrlJson = Json::htmlEncode(Url::to(['data']));
$js = <<<JS
(function () {
    var statusEl = document.getElementById('mapStatus');
    if (typeof L === 'undefined') {
        if (statusEl) { statusEl.textContent = 'Map library failed to load.'; }
        return;
    }

    var DATA_URL = {$dataUrlJson};
    var STORE_KEY = 'dms.gps.live';
    var map = L.map('driverMap').setView([11.5564, 104.9282], 12);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);

    var layer = L.layerGroup().addTo(map);
    var markers = {};
    var timer = null;
    var loading = false;
    var fitted = false;

    var liveToggle = document.getElementById('gpsLive');
    var intervalSel = document.getElementById('gpsInterval');
    var liveBadge = document.getElementById('gpsLiveBadge');
    var liveText = document.getElementById('gpsLiveText');

    function esc(v) {
        return String(v === null || v === undefined ? '' : v)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function initial(name) {
        var s = String(name || '?').trim();
        return s ? s.charAt(0).toUpperCase() : '?';
    }

    function pinIcon(name) {
        return L.divIcon({
            className: 'dms-map-pin',
            html: '<span>' + esc(initial(name)) + '</span>',
            iconSize: [32, 32],
            iconAnchor: [16, 16],
            popupAnchor: [0, -16]
        });
    }

    function popupHtml(m) {
        var plate = m.plate ? '<div class="dms-pop-meta">Vehicle ' + esc(m.plate) + '</div>' : '';
        var link = m.track_url ? '<a href="' + esc(m.track_url) + '">View history</a>' : '';
        return '<div class="dms-pop"><strong>' + esc(m.name) + '</strong>' + plate
            + '<div class="dms-pop-meta">' + esc(m.recorded_display) + '</div>' + link + '</div>';
    }

    function flash(marker) {
        var el = marker.getElement && marker.getElement();
        if (!el) { return; }
        el.classList.remove('is-moved');
        void el.offsetWidth;
        el.classList.add('is-moved');
    }

    function updateRow(key, m) {
        var rows = document.querySelectorAll('.dms-gps-row');
        for (var i = 0; i < rows.length; i++) {
            if (rows[i].getAttribute('data-track-url') === key) {
                var rec = rows[i].querySelector('[data-recorded]');
                if (rec && m.recorded_display) { rec.textContent = m.recorded_display; }
            }
        }
    }

    function fitAll() {
        var pts = [];
        Object.keys(markers).forEach(function (k) { pts.push(markers[k].getLatLng()); });
        if (pts.length) { map.fitBounds(pts, { padding: [40, 40], maxZoom: 15 }); }
    }

    function load() {
        if (loading) { return; }
        loading = true;
        statusEl.textContent = 'Updating…';
        fetch(DATA_URL, { headers: { 'Accept': 'application/json' }, cache: 'no-store', credentials: 'same-origin' })
            .then(function (r) {
                if (!r.ok) { throw new Error('HTTP ' + r.status); }
                return r.json();
            })
            .then(function (payload) {
                var list = (payload && payload.markers) || [];
                var seen = {};
                var moved = 0;

                list.forEach(function (m) {
                    var lat = parseFloat(m.latitude);
                    var lng = parseFloat(m.longitude);
                    if (!isFinite(lat) || !isFinite(lng)) { return; }
                    var key = m.track_url || m.name;
                    seen[key] = true;
                    var mk = markers[key];
                    if (mk) {
                        var old = mk.getLatLng();
                        if (old.lat !== lat || old.lng !== lng) {
                            mk.setLatLng([lat, lng]);
                            flash(mk);
                            moved++;
                        }
                        mk.setPopupContent(popupHtml(m));
                    } else {
                        mk = L.marker([lat, lng], { icon: pinIcon(m.name), title: String(m.name || '') })
                            .bindPopup(popupHtml(m))
                            .addTo(layer);
                        markers[key] = mk;
                    }
                    updateRow(key, m);
                });

                Object.keys(markers).forEach(function (k) {
                    if (!seen[k]) { layer.removeLayer(markers[k]); delete markers[k]; }
                });

                var count = Object.keys(markers).length;
                if (!count) {
                    statusEl.textContent = 'No GPS samples yet.';
                } else {
                    if (!fitted) { fitAll(); fitted = true; }
                    statusEl.textContent = count + (count === 1 ? ' driver' : ' drivers')
                        + (moved ? ' · ' + moved + ' moved' : '')
                        + ' · updated ' + new Date().toLocaleTimeString();
                }
            })
            .catch(function () {
                statusEl.textContent = 'Unable to load GPS data.' + (timer ? ' Retrying automatically.' : '');
            })
            .then(function () { loading = false; });
    }

    function tick() {
        if (document.hidden) { return; }
        load();
    }

    function setLiveUi(on) {
        liveBadge.classList.toggle('is-off', !on);
        liveText.textContent = on ? 'Live' : 'Paused';
        intervalSel.disabled = !on;
    }

    function startLive() {
        stopLive();
        timer = setInterval(tick, (parseInt(intervalSel.value, 10) || 15) * 1000);
        setLiveUi(true);
    }

    function stopLive() {
        if (timer) { clearInterval(timer); timer = null; }
        setLiveUi(false);
    }

    function save() {
        try { localStorage.setItem(STORE_KEY, JSON.stringify({ on: liveToggle.checked, every: intervalSel.value })); } catch (e) {}
    }

    try {
        var saved = JSON.parse(localStorage.getItem(STORE_KEY) || 'null');
        if (saved) {
            liveToggle.checked = !!saved.on;
            if (saved.every && intervalSel.querySelector('option[value="' + saved.every + '"]')) { intervalSel.value = saved.every; }
        }
    } catch (e) {}

    liveToggle.addEventListener('change', function () { if (liveToggle.checked) { startLive(); load(); } else { stopLive(); } save(); });
    intervalSel.addEventListener('change', function () { if (liveToggle.checked) { startLive(); } save(); });
    document.getElementById('refreshMap').addEventListener('click', load);
    document.getElementById('gpsFit').addEventListener('click', fitAll);
    document.addEventListener('visibilitychange', function () { if (!document.hidden && timer) { load(); } });

    document.querySelectorAll('[data-locate]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var row = btn.closest('.dms-gps-row');
            var mk = row && markers[row.getAttribute('data-track-url')];
            if (mk) {
                map.setView(mk.getLatLng(), Math.max(map.getZoom(), 15));
                mk.openPopup();
                document.getElementById('driverMap').scrollIntoView({ behavior: 'smooth', block: 'center' });
            } else {
                statusEl.textContent = 'That driver is not on the map right now.';
            }
        });
    });

    var search = document.getElementById('gpsDriverSearch');
    if (search) {
        search.addEventListener('input', function () {
            var q = search.value.trim().toLowerCase();
            var shown = 0;
            document.querySelectorAll('#gpsAllDrivers [data-name]').forEach(function (a) {
                var hit = !q || a.getAttribute('data-name').indexOf(q) !== -1;
                a.classList.toggle('d-none', !hit);
                if (hit) { shown++; }
            });
            document.getElementById('gpsAllEmpty').classList.toggle('d-none', shown !== 0);
        });
    }

    if (liveToggle.checked) { startLive(); } else { stopLive(); }
    load();
})();
JS;
$this->registerJs($js);
?>