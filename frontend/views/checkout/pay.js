/**
 * Checkout page behavior (Step 6).
 *
 * - Method toggle: Bakong KHQR shows a "USD only" badge; amount input stays USD.
 * - Bakong KHQR: QRCode canvas, ABA Mobile deeplink button, 15-minute countdown,
 *   verify button calling /checkout/verify.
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
        return method === 'bakong_khqr';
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
            if (currencyHint) currencyHint.textContent = 'Bakong KHQR is USD-only (ISO 840).';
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

    // ---- Bakong KHQR: QRCode canvas + countdown ----
    var canvas = document.getElementById('khqr-canvas');
    if (canvas && cfg.khqrPayload) {
        try {
            new QRCode(canvas, {
                text: cfg.khqrPayload,
                width: 256,
                height: 256,
                colorDark: '#000000',
                colorLight: '#ffffff',
                correctLevel: QRCode.CorrectLevel.H,
            });
        } catch (e) {
            console.warn('QRCode render failed', e);
        }
    }

    var abamobileBtn = document.getElementById('abamobile-btn');
    if (abamobileBtn && cfg.abaDeeplink) {
        abamobileBtn.href = cfg.abaDeeplink;
    }

    // 15-minute countdown from qrExpiresAt.
    var expiresAt = cfg.qrExpiresAt ? new Date(cfg.qrExpiresAt).getTime() : 0;
    var countdownEl = document.getElementById('qr-countdown');
    var countdownText = document.getElementById('qr-countdown-text');
    var progress = document.getElementById('qr-countdown-progress');
    var progressBar = document.getElementById('qr-countdown-bar');

    if (countdownEl && expiresAt > 0) {
        if (countdownText) countdownText.classList.remove('d-none');
        if (progress) progress.classList.remove('d-none');

        var totalMs = 15 * 60 * 1000;
        function tick() {
            var now = Date.now();
            var remaining = expiresAt - now;
            if (remaining <= 0) {
                countdownEl.textContent = 'Expired';
                if (progressBar) progressBar.style.width = '0%';
                return;
            }
            var sec = Math.floor(remaining / 1000);
            var m = Math.floor(sec / 60);
            var s = sec % 60;
            countdownEl.textContent = String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
            var pct = Math.max(0, Math.min(100, (remaining / totalMs) * 100));
            if (progressBar) progressBar.style.width = pct + '%';
        }
        tick();
        setInterval(tick, 1000);
    }

    // Verify KHQR payment.
    var verifyKhqr = document.getElementById('verify-khqr');
    var verifyStatus = document.getElementById('verify-status');
    if (verifyKhqr && cfg.khqrMd5) {
        verifyKhqr.addEventListener('click', function () {
            verifyKhqr.disabled = true;
            verifyKhqr.textContent = 'Verifying…';
            verifyStatus.textContent = '';

            fetch(cfg.verifyUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-CSRF-Token': cfg.csrf,
                },
                body: 'payment_id=' + encodeURIComponent(cfg.khqrMd5 && document.querySelector('input[name="payment_id"]') ? document.querySelector('input[name="payment_id"]').value : ''),
            }).then(function (res) { return res.json(); }).then(function (data) {
                verifyKhqr.disabled = false;
                verifyKhqr.textContent = 'Re-verify';
                if (data.ok && data.paid) {
                    verifyStatus.className = 'text-success';
                    verifyStatus.textContent = 'Paid ✓';
                    location.reload();
                } else {
                    verifyStatus.className = 'text-warning';
                    verifyStatus.textContent = 'Not yet paid — try again shortly.';
                }
            }).catch(function () {
                verifyKhqr.disabled = false;
                verifyKhqr.textContent = 'Re-verify';
                verifyStatus.className = 'text-danger';
                verifyStatus.textContent = 'Verification request failed.';
            });
        });
    }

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
        if (isUsdOnly(method.value)) {
            currency = 'USD';
        }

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
