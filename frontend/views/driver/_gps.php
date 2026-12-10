<?php

declare(strict_types=1);

/**
 * Browser GPS watcher (Step 5). Included by the driver dashboard/job
 * views; pushes the device position to `driver/gps` on an interval:
 *
 *   - active delivery (status 40..90) -> every 8s (spec: 5-10s)
 *   - idle                             -> every 60s
 *
 * Failed sends land in a localStorage queue (last 100 fixes) and are
 * retried with exponential backoff (1.5s -> 3s -> ... -> 60s cap).
 *
 * @var bool   $gpsActive whether the driver has a live delivery right now
 * @var string $gpsTitle  short label shown in the status pill
 */

use yii\helpers\Url;

$gpsActive = isset($gpsActive) ? (bool) $gpsActive : true;
$gpsTitle = isset($gpsTitle) && $gpsTitle !== '' ? $gpsTitle : 'GPS tracking';
?>
<style>
    .gps-pill {
        display: inline-flex;
        align-items: center;
        gap: .5rem;
        border: 1px solid var(--bs-border-color);
        border-radius: 2rem;
        padding: .35rem .9rem;
        background: var(--bs-body-bg);
        font-size: .8rem;
        min-height: 40px;
    }
    .gps-dot {
        width: .65rem;
        height: .65rem;
        border-radius: 50%;
        background: #adb5bd;
        flex: none;
    }
    .gps-pill[data-mode="live"] .gps-dot { background: #198754; }
    .gps-pill[data-mode="offline"] .gps-dot { background: #fd7e14; }
    .gps-pill[data-mode="denied"] .gps-dot,
    .gps-pill[data-mode="unsupported"] .gps-dot { background: #6c757d; }
</style>
<div class="mb-3">
    <div class="gps-pill" id="gps-pill" data-mode="idle" role="status">
        <span class="gps-dot"></span>
        <span id="gps-status">GPS: starting&hellip;</span>
    </div>
</div>
<script>
(function () {
    'use strict';

    var CFG = {
        endpoint: <?= json_encode(Url::toRoute('driver/gps')) ?>,
        csrf: <?= json_encode(Yii::$app->request->csrfToken) ?>,
        active: <?= $gpsActive ? 'true' : 'false' ?>,
        intervalMs: <?= $gpsActive ? 8000 : 60000 ?>,
        queueKey: 'satya-gps-queue',
        maxQueue: 100,
        baseRetryMs: 1500,
        maxRetryMs: 60000,
        title: <?= json_encode($gpsTitle) ?>
    };

    var pill = document.getElementById('gps-pill');
    var statusEl = document.getElementById('gps-status');
    var queue = loadQueue();
    var lastFix = null;         // a fresh fix waiting to be sent
    var lastSentAt = 0;
    var retryDelay = CFG.baseRetryMs;
    var retryTimer = null;
    var sending = false;

    function loadQueue() {
        try {
            var raw = localStorage.getItem(CFG.queueKey);
            var parsed = raw ? JSON.parse(raw) : [];
            return Array.isArray(parsed) ? parsed : [];
        } catch (e) {
            return [];
        }
    }

    function saveQueue() {
        try {
            localStorage.setItem(CFG.queueKey, JSON.stringify(queue.slice(0, CFG.maxQueue)));
        } catch (e) {
            /* storage full/blocked: keep the in-memory copy only */
        }
    }

    function paint() {
        if (!statusEl || !pill) {
            return;
        }
        var mode = pill.getAttribute('data-mode');
        var text = CFG.title + ': ';
        if (mode === 'live') {
            text += 'on - sending every ' + Math.round(CFG.intervalMs / 1000) + 's';
        } else if (mode === 'offline') {
            text += 'offline - ' + queue.length + ' queued' + (queue.length ? ', retry in ' + Math.round(retryDelay / 1000) + 's' : '');
        } else if (mode === 'denied') {
            text += 'location permission denied';
        } else if (mode === 'unsupported') {
            text += 'geolocation not available';
        } else {
            text += 'waiting for a position fix\u2026';
        }
        statusEl.textContent = text;
    }

    function setMode(mode) {
        pill.setAttribute('data-mode', mode);
        paint();
    }

    /** One browser fix -> the wire payload shape the server stores. */
    function toPayload(pos) {
        return {
            latitude: +pos.coords.latitude.toFixed(7),
            longitude: +pos.coords.longitude.toFixed(7),
            accuracy: pos.coords.accuracy != null ? +pos.coords.accuracy.toFixed(1) : null,
            speed_kmh: pos.coords.speed != null ? +(pos.coords.speed * 3.6).toFixed(1) : null,
            heading: pos.coords.heading != null ? Math.round(pos.coords.heading) : null,
            recorded_at: new Date(pos.timestamp).toISOString(),
            device_id: 'web-browser'
        };
    }

    function onFix(pos) {
        lastFix = toPayload(pos);
        setMode('live');
        if (Date.now() - lastSentAt >= CFG.intervalMs) {
            sendNow();
        }
    }

    function onGeoError(err) {
        // 1 = permission denied, 2/3 = unavailable/timeout: keep the
        // queue alive (it may be a flaky fix, not a hard denial).
        if (err && err.code === 1) {
            setMode('denied');
        } else {
            setMode('idle');
        }
    }

    function sendNow() {
        if (sending || !lastFix) {
            return;
        }
        var payload = lastFix;
        lastFix = null;
        post(payload, true);
    }

    /** Retry the offline queue, one fix at a time, preserving order. */
    function drainQueue() {
        if (queue.length === 0 || sending) {
            return;
        }
        post(queue[0], false);
    }

    function post(payload, fromLiveFix) {
        sending = true;
        fetch(CFG.endpoint, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': CFG.csrf
            },
            body: JSON.stringify(payload),
            keepalive: true,
            credentials: 'same-origin'
        }).then(function (res) {
            sending = false;
            if (!res.ok) {
                // 400-series: the server rejected the payload shape; do not
                // loop on it - drop the item, keep the rest.
                if (res.status >= 400 && res.status < 500) {
                    if (fromLiveFix) {
                        lastSentAt = Date.now();
                    } else {
                        queue.shift();
                        saveQueue();
                    }
                    setMode(queue.length ? 'offline' : 'live');
                    return;
                }
                throw new Error('HTTP ' + res.status);
            }
            lastSentAt = Date.now();
            retryDelay = CFG.baseRetryMs;
            if (!fromLiveFix) {
                queue.shift();
                saveQueue();
            }
            if (queue.length) {
                setTimeout(drainQueue, 250);
            }
            setMode('live');
        }).catch(function () {
            sending = false;
            if (fromLiveFix) {
                queue.push(payload); // fresh fix joins the tail
            }
            // drain items stay at the head (queue[0] is untouched)
            saveQueue();
            setMode('offline');
            clearTimeout(retryTimer);
            retryTimer = setTimeout(drainQueue, retryDelay);
            retryDelay = Math.min(retryDelay * 2, CFG.maxRetryMs);
        });
    }

    function start() {
        if (!('geolocation' in navigator)) {
            setMode('unsupported');
            return;
        }
        navigator.geolocation.watchPosition(onFix, onGeoError, {
            enableHighAccuracy: true,
            maximumAge: 5000,
            timeout: 15000
        });
        if (queue.length) {
            drainQueue(); // flush anything left over from a prior offline spell
        } else {
            setMode('idle');
        }
    }

    start();
})();
</script>
