<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var common\models\Driver $driver */
/** @var common\models\DriverLocation[] $samples */

use yii\bootstrap5\Html;
use yii\helpers\Json;
use yii\helpers\Url;

$this->title = 'Track: ' . $driver->getDisplayName();

$this->registerCssFile('https://unpkg.com/leaflet@1.9.4/dist/leaflet.css');
$this->registerJsFile('https://unpkg.com/leaflet@1.9.4/dist/leaflet.js');

$fmt = Yii::$app->formatter;
$chronological = array_reverse($samples);
$points = [];
foreach ($chronological as $sample) {
    $points[] = [
        'lat' => (float) $sample->latitude,
        'lng' => (float) $sample->longitude,
        'recorded' => $fmt->asDatetime($sample->recorded_at),
        'speed' => $sample->speed !== null ? (float) $sample->speed : null,
        'accuracy' => $sample->accuracy !== null ? (float) $sample->accuracy : null,
    ];
}
$latest = $samples[0] ?? null;
$name = (string) $driver->getDisplayName();

// Display-only route stats from the samples already loaded.
$distanceKm = 0.0;
for ($i = 1, $n = count($points); $i < $n; $i++) {
    $a = $points[$i - 1];
    $b = $points[$i];
    $dLat = deg2rad($b['lat'] - $a['lat']);
    $dLng = deg2rad($b['lng'] - $a['lng']);
    $h = sin($dLat / 2) ** 2 + cos(deg2rad($a['lat'])) * cos(deg2rad($b['lat'])) * sin($dLng / 2) ** 2;
    $distanceKm += 6371 * 2 * atan2(sqrt($h), sqrt(1 - $h));
}
$speeds = array_filter(array_column($points, 'speed'), static fn ($s) => $s !== null);
$maxSpeed = $speeds !== [] ? max($speeds) : null;
$first = $chronological[0] ?? null;
$spanText = '—';
if ($first !== null && $latest !== null) {
    $secs = abs(strtotime((string) $latest->recorded_at) - strtotime((string) $first->recorded_at));
    $spanText = $secs >= 3600
        ? floor($secs / 3600) . 'h ' . floor(($secs % 3600) / 60) . 'm'
        : max(0, (int) floor($secs / 60)) . 'm';
}

$availabilityLabel = \common\enums\DriverAvailability::labels()[$driver->availability_status] ?? $driver->availability_status;
?>

<!-- Header -->
<div class="dms-order-head">
    <div class="dms-order-head-meta">
        <span class="dms-person">
            <span class="dms-person-avatar"><?= Html::encode(mb_strtoupper(mb_substr($name, 0, 1))) ?></span>
            <span class="fw-semibold"><?= Html::encode($name) ?></span>
        </span>
        <span class="badge text-bg-secondary"><?= Html::encode($availabilityLabel) ?></span>
    </div>
    <div class="d-flex gap-2">
        <a class="btn btn-light" href="<?= Url::to(['index']) ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i> Back to map</a>
    </div>
</div>

<!-- Route stats -->
<div class="dms-board-stats">
    <div class="dms-board-stat">
        <span class="dms-kpi-icon tone-primary"><i class="bi bi-geo-alt" aria-hidden="true"></i></span>
        <div><div class="dms-kpi-label mb-1">Samples</div><div class="dms-board-stat-value"><?= count($points) ?></div></div>
    </div>
    <div class="dms-board-stat">
        <span class="dms-kpi-icon tone-info"><i class="bi bi-signpost-split" aria-hidden="true"></i></span>
        <div><div class="dms-kpi-label mb-1">Route distance (approx.)</div><div class="dms-board-stat-value"><?= number_format($distanceKm, $distanceKm < 10 ? 2 : 1) ?> <small class="dms-unit">km</small></div></div>
    </div>
    <div class="dms-board-stat">
        <span class="dms-kpi-icon tone-neutral"><i class="bi bi-clock-history" aria-hidden="true"></i></span>
        <div><div class="dms-kpi-label mb-1">Time span</div><div class="dms-board-stat-value"><?= Html::encode($spanText) ?></div></div>
    </div>
    <div class="dms-board-stat">
        <span class="dms-kpi-icon tone-success"><i class="bi bi-speedometer2" aria-hidden="true"></i></span>
        <div><div class="dms-kpi-label mb-1">Top speed</div><div class="dms-board-stat-value"><?= $maxSpeed !== null ? number_format((float) $maxSpeed, 1) : '—' ?></div></div>
    </div>
</div>

<div class="row g-3">

    <!-- Map -->
    <div class="col-xl-8">
        <div class="card dms-panel">
            <div class="dms-panel-head">
                <h2 class="dms-panel-title">
                    Recent route
                    <span class="dms-live-badge is-off" id="trackLiveBadge"><span class="dms-live-pulse" aria-hidden="true"></span><span id="trackLiveText">Paused</span></span>
                </h2>
                <div class="form-check form-switch m-0">
                    <input class="form-check-input" type="checkbox" role="switch" id="trackLive" checked>
                    <label class="form-check-label dms-muted-text" for="trackLive">Follow live</label>
                </div>
            </div>
            <div class="dms-map-wrap">
                <div id="trackMap" class="location-map dms-gps-map"></div>
                <?php if ($points === []): ?>
                    <div class="dms-map-overlay" id="trackEmpty">
                        <i class="bi bi-geo" aria-hidden="true"></i>
                        No GPS samples recorded for this driver yet.
                        <span class="dms-meta">New positions will appear here while "Follow live" is on.</span>
                    </div>
                <?php endif; ?>
            </div>
            <div class="dms-map-footer">
                <span class="dms-map-legend">
                    <span><i class="dms-legend-swatch is-route" aria-hidden="true"></i> Route</span>
                    <span><i class="dms-legend-swatch is-point" aria-hidden="true"></i> Sample</span>
                    <span><i class="dms-legend-swatch is-latest" aria-hidden="true"></i> Latest</span>
                </span>
                <span class="dms-muted-text" id="trackStatus" role="status" aria-live="polite"></span>
            </div>
        </div>
    </div>

    <!-- Side -->
    <div class="col-xl-4 d-flex flex-column gap-3">

        <div class="card dms-panel">
            <div class="dms-panel-head">
                <h2 class="dms-panel-title">Driver</h2>
            </div>
            <div class="card-body">
                <div class="d-flex flex-column gap-3">
                    <div>
                        <div class="detail-label">License</div>
                        <div class="detail-value copy-value"><?= Html::encode($driver->license_number) ?></div>
                    </div>
                    <div>
                        <div class="detail-label">Latest position</div>
                        <div class="detail-value">
                            <span class="copy-value" id="trackLatestCoords"><?= $latest !== null ? Html::encode($latest->latitude . ', ' . $latest->longitude) : '—' ?></span>
                            <div class="dms-meta" id="trackLatestTime"><?= $latest !== null ? Html::encode($fmt->asDatetime($latest->recorded_at)) : '' ?></div>
                        </div>
                    </div>
                    <div>
                        <div class="detail-label">Availability</div>
                        <div class="detail-value"><?= Html::encode($availabilityLabel) ?></div>
                    </div>
                </div>
            </div>
        </div>

        <?php if ($samples !== []): ?>
            <div class="card dms-panel">
                <div class="dms-panel-head">
                    <h2 class="dms-panel-title">Samples <span class="dms-panel-count"><?= count($samples) ?></span></h2>
                </div>
                <div class="table-responsive dms-scroll-table">
                    <table class="table table-hover dms-table dms-list-table">
                        <thead>
                        <tr>
                            <th scope="col">Recorded</th>
                            <th scope="col" class="text-end">Speed</th>
                            <th scope="col" class="text-end">Accuracy</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($samples as $i => $sample): ?>
                            <tr class="dms-sample-row" data-index="<?= count($samples) - 1 - $i ?>" tabindex="0" title="Show on map">
                                <td class="text-nowrap">
                                    <?= Html::encode($fmt->asDate($sample->recorded_at)) ?>
                                    <div class="dms-meta"><?= Html::encode($fmt->asTime($sample->recorded_at, 'medium')) ?></div>
                                </td>
                                <td class="text-end dms-num"><?= Html::encode($sample->speed !== null ? number_format((float) $sample->speed, 1) : '—') ?></td>
                                <td class="text-end dms-num"><?= Html::encode($sample->accuracy !== null ? number_format((float) $sample->accuracy, 0) . ' m' : '—') ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
$pointsJson = Json::htmlEncode($points);
$dataUrlJson = Json::htmlEncode(Url::to(['data']));
$trackUrlJson = Json::htmlEncode(Url::to(['track', 'driver_id' => $driver->id]));
$js = <<<JS
(function () {
    var statusEl = document.getElementById('trackStatus');
    if (typeof L === 'undefined') {
        if (statusEl) { statusEl.textContent = 'Map library failed to load.'; }
        return;
    }

    var points = {$pointsJson};
    var DATA_URL = {$dataUrlJson};
    var TRACK_URL = {$trackUrlJson};
    var ROUTE = '#315CF5', LATEST = '#16A36A';

    var map = L.map('trackMap');
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);

    function popup(p) {
        var html = String(p.recorded || '');
        if (p.speed !== null && p.speed !== undefined) { html += '<br>Speed: ' + p.speed; }
        if (p.accuracy !== null && p.accuracy !== undefined) { html += '<br>Accuracy: ' + p.accuracy + ' m'; }
        return html;
    }

    var latlngs = points.map(function (p) { return [p.lat, p.lng]; });
    var line = L.polyline(latlngs, { color: ROUTE, weight: 4, opacity: 0.8 }).addTo(map);
    var dots = [];
    var latestMarker = null;

    function pointMarker(p) {
        return L.circleMarker([p.lat, p.lng], {
            radius: 4, color: ROUTE, fillColor: '#A9BAFA', fillOpacity: 0.9, weight: 2
        }).bindPopup(popup(p)).addTo(map);
    }

    function setLatest(p) {
        if (latestMarker) {
            latestMarker.setStyle({ radius: 4, color: ROUTE, fillColor: '#A9BAFA' });
        }
        latestMarker = L.circleMarker([p.lat, p.lng], {
            radius: 8, color: LATEST, fillColor: '#3CC88A', fillOpacity: 0.95, weight: 3
        }).bindPopup(popup(p)).addTo(map);
        dots.push(latestMarker);
    }

    points.forEach(function (p, i) {
        if (i === points.length - 1) { setLatest(p); } else { dots.push(pointMarker(p)); }
    });

    if (latlngs.length) {
        map.fitBounds(latlngs, { padding: [30, 30], maxZoom: 16 });
    } else {
        map.setView([11.5564, 104.9282], 12);
    }

    // Clicking a sample row focuses that point.
    document.querySelectorAll('.dms-sample-row').forEach(function (row) {
        function go() {
            var idx = parseInt(row.getAttribute('data-index'), 10);
            var mk = dots[idx];
            if (mk) { map.setView(mk.getLatLng(), Math.max(map.getZoom(), 16)); mk.openPopup(); }
        }
        row.addEventListener('click', go);
        row.addEventListener('keydown', function (e) { if (e.key === 'Enter') { go(); } });
    });

    // Follow live: poll the existing map endpoint and append this driver's newest position.
    var toggle = document.getElementById('trackLive');
    var badge = document.getElementById('trackLiveBadge');
    var badgeText = document.getElementById('trackLiveText');
    var timer = null, loading = false, added = 0;

    function sameDriver(m) {
        if (!m || !m.track_url) { return false; }
        var a = String(m.track_url), b = String(TRACK_URL);
        return a === b || a.split('#')[0] === b.split('#')[0];
    }

    function poll() {
        if (loading || document.hidden) { return; }
        loading = true;
        fetch(DATA_URL, { headers: { 'Accept': 'application/json' }, cache: 'no-store', credentials: 'same-origin' })
            .then(function (r) { if (!r.ok) { throw new Error('HTTP ' + r.status); } return r.json(); })
            .then(function (payload) {
                var list = (payload && payload.markers) || [];
                var m = null;
                for (var i = 0; i < list.length; i++) { if (sameDriver(list[i])) { m = list[i]; break; } }
                if (!m) { statusEl.textContent = 'Watching · no live position yet · ' + new Date().toLocaleTimeString(); return; }

                var lat = parseFloat(m.latitude), lng = parseFloat(m.longitude);
                if (!isFinite(lat) || !isFinite(lng)) { return; }
                var last = latlngs[latlngs.length - 1];
                if (!last || last[0] !== lat || last[1] !== lng) {
                    var p = { lat: lat, lng: lng, recorded: m.recorded_display || '', speed: null, accuracy: null };
                    latlngs.push([lat, lng]);
                    line.setLatLngs(latlngs);
                    setLatest(p);
                    added++;
                    map.panTo([lat, lng]);
                    var empty = document.getElementById('trackEmpty');
                    if (empty) { empty.remove(); }
                    var coords = document.getElementById('trackLatestCoords');
                    var time = document.getElementById('trackLatestTime');
                    if (coords) { coords.textContent = lat + ', ' + lng; }
                    if (time) { time.textContent = m.recorded_display || ''; }
                }
                statusEl.textContent = (added ? added + ' new ' + (added === 1 ? 'position' : 'positions') + ' · ' : '')
                    + 'checked ' + new Date().toLocaleTimeString();
            })
            .catch(function () { statusEl.textContent = 'Live update failed. Retrying.'; })
            .then(function () { loading = false; });
    }

    function setUi(on) {
        badge.classList.toggle('is-off', !on);
        badgeText.textContent = on ? 'Live' : 'Paused';
    }

    function start() { stop(); timer = setInterval(poll, 15000); setUi(true); poll(); }
    function stop() { if (timer) { clearInterval(timer); timer = null; } setUi(false); }

    toggle.addEventListener('change', function () { if (toggle.checked) { start(); } else { stop(); } });
    document.addEventListener('visibilitychange', function () { if (!document.hidden && timer) { poll(); } });
    if (toggle.checked) { start(); }
})();
JS;
$this->registerJs($js);
?>
