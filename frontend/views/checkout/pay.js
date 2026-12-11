/**
 * Checkout page behavior (Step 6).
 *
 * - Method toggle: Bakong KHQR / ABA PayWay Link show a "USD only" badge.
 * - Bakong KHQR: QRCode canvas, ABA Mobile deeplink button, 15-minute countdown,
 *   verify button calling /checkout/verify.
 * - ABA PayWay Link: KHQR canvas, ABA Mobile deeplink button, 15-minute countdown,
 *   verify button calling /checkout/verify. Falls back to PayWay Link deeplink
 *   when no live QR is generated.
 * - Create payment POST to /checkout/create-payment (JSON).
 */

(function () {
    'use strict';

    var cfg = window.SATYA_CHECKOUT || {};

    var methodRadios = document.querySelectorAll('.method-radio');
    var amountUsd = document.getElementById('amount');
    var amountKhrRow = document.getElementById('currency-khr');
    var currencyHint = document.getElementById('currency-hint');
    var createBtn = document.getElementById('create-payment-btn');
    var form = document.getElementById('checkout-form');

    function isUsdOnly(method) {
        return method === 'bakong_khqr' || method === 'payway_link';
    }

    function refreshAmounts() {
        var selected = document.querySelector('.method-radio:checked');
        if (!selected) {
            return;
        }
        var method = selected.value;
        var usdOnly = isUsdOnly(method);

        if (usdOnly) {
            if (amountKhrRow) amountKhrRow.classList.add('d-none');
            if (currencyHint) currencyHint.textContent = method === 'payway_link'
                ? 'ABA PayWay Link is USD-only (ISO 840).'
                : 'Bakong KHQR is USD-only (ISO 840).';
            if (amountUsd) amountUsd.required = true;
        } else {
            if (amountKhrRow) amountKhrRow.classList.remove('d-none');
            if (currencyHint) currencyHint.textContent = 'Cash on Delivery accepts USD or KHR.';
            if (amountUsd) amountUsd.required = true;
        }
    }

    methodRadios.forEach(function (radio) {
        radio.addEventListener('change', refreshAmounts);
    });
    refreshAmounts();

    // ---- Generic QR canvas renderer ----
    function renderQr(canvasId, payload) {
        var canvas = document.getElementById(canvasId);
        if (!canvas || !payload) return;
        try {
            new QRCode(canvas, {
                text: payload,
                width: 256,
                height: 256,
                colorDark: '#000000',
                colorLight: '#ffffff',
                correctLevel: QRCode.CorrectLevel.H,
            });
        } catch (e) {
            console.warn('QRCode render failed (' + canvasId + ')', e);
        }
    }

    // ---- Bakong KHQR: QRCode canvas + countdown ----
    renderQr('khqr-canvas', cfg.khqrPayload);

    var abamobileBtn = document.getElementById('abamobile-btn');
    if (abamobileBtn && cfg.abaDeeplink) {
        abamobileBtn.href = cfg.abaDeeplink;
    }

    // ---- ABA PayWay Link: QR canvas + deeplink ----
    renderQr('payway-canvas', cfg.paywayQrString);

    var abamobilePaywayBtn = document.getElementById('abamobile-payway-btn');
    if (abamobilePaywayBtn && cfg.paywayDeeplink) {
        abamobilePaywayBtn.href = cfg.paywayDeeplink;
    }

    // ---- Countdown (shared by KHQR and PayWay Link) ----
    function setupCountdown(expiresAt, prefix) {
        var el = document.getElementById(prefix + '-countdown');
        var text = document.getElementById(prefix + '-countdown-text');
        var progress = document.getElementById(prefix + '-countdown-progress');
        var bar = document.getElementById(prefix + '-countdown-bar');
        var expiresLabel = document.getElementById(prefix + '-expires');

        if (!el || expiresAt <= 0) return;

        if (text) text.classList.remove('d-none');
        if (progress) progress.classList.remove('d-none');

        var totalMs = 15 * 60 * 1000;
        function tick() {
            var now = Date.now();
            var remaining = expiresAt - now;
            if (remaining <= 0) {
                el.textContent = 'Expired';
                if (bar) bar.style.width = '0%';
                return;
            }
            var sec = Math.floor(remaining / 1000);
            var m = Math.floor(sec / 60);
            var s = sec % 60;
            el.textContent = String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
            if (bar) bar.style.width = Math.max(0, Math.min(100, (remaining / totalMs) * 100)) + '%';
        }
        tick();
        setInterval(tick, 1000);
    }

    var khqrExpiresAt = cfg.qrExpiresAt ? new Date(cfg.qrExpiresAt).getTime() : 0;
    setupCountdown(khqrExpiresAt, 'qr');

    var paywayExpiresAt = cfg.paywayExpiresAt ? new Date(cfg.paywayExpiresAt).getTime() : 0;
    setupCountdown(paywayExpiresAt, 'payway');

    // ---- Verify payment (shared by KHQR and PayWay Link) ----
    function setupVerify(btnId, statusId, md5Key, label) {
        var btn = document.getElementById(btnId);
        var status = document.getElementById(statusId);
        if (!btn) return;

        btn.addEventListener('click', function () {
            btn.disabled = true;
            btn.textContent = 'Verifying…';
            if (status) status.textContent = '';

            var paymentIdInput = document.querySelector('input[name="payment_id"]');
            var paymentId = paymentIdInput ? paymentIdInput.value : '';

            fetch(cfg.verifyUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-CSRF-Token': cfg.csrf,
                },
                body: 'payment_id=' + encodeURIComponent(paymentId),
            }).then(function (res) { return res.json(); }).then(function (data) {
                btn.disabled = false;
                btn.textContent = 'Re-verify';
                if (data.ok && data.paid) {
                    if (status) {
                        status.className = 'text-success';
                        status.textContent = 'Paid ✓';
                    }
                    location.reload();
                } else {
                    if (status) {
                        status.className = 'text-warning';
                        status.textContent = 'Not yet paid — try again shortly.';
                    }
                }
            }).catch(function () {
                btn.disabled = false;
                btn.textContent = 'Re-verify';
                if (status) {
                    status.className = 'text-danger';
                    status.textContent = 'Verification request failed.';
                }
            });
        });
    }

    setupVerify('verify-khqr', 'verify-status', 'khqrMd5', 'KHQR');
    setupVerify('verify-payway', 'verify-payway-status', 'khqrMd5', 'PayWay Link');

    // ---- Create payment (AJAX) ----
    form.addEventListener('submit', function (e) {
        e.preventDefault();

        var method = document.querySelector('.method-radio:checked');
        if (!method) {
            var err = document.getElementById('method-error');
            if (err) err.classList.remove('d-none');
            return;
        }
        var err = document.getElementById('method-error');
        if (err) err.classList.add('d-none');

        var deliveryId = form.querySelector('input[name="delivery_id"]').value;
        var amount = amountUsd ? amountUsd.value : '0';
        var currency = 'USD';

        createBtn.disabled = true;
        createBtn.textContent = 'Creating…';

        fetch(cfg.createPaymentUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-CSRF-Token': cfg.csrf,
            },
            body: 'delivery_id=' + encodeURIComponent(deliveryId)
                + '&method=' + encodeURIComponent(method.value)
                + '&amount=' + encodeURIComponent(amount)
                + '&currency=' + encodeURIComponent(currency),
        }).then(function (res) { return res.json(); }).then(function (data) {
            createBtn.disabled = false;
            createBtn.textContent = 'Create payment';
            if (data.ok) {
                // Reload to show QR section.
                location.reload();
            } else {
                var errEl = document.getElementById('method-error');
                if (errEl) {
                    errEl.textContent = data.error || 'Could not create payment.';
                    errEl.classList.remove('d-none');
                }
            }
        }).catch(function () {
            createBtn.disabled = false;
            createBtn.textContent = 'Create payment';
        });
    });
})();
