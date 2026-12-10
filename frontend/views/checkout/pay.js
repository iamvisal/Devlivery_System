/**
 * Checkout page behavior (Step 6).
 *
 * - Method toggle: PayWay / KHQR show a "USD only" badge; amount input stays USD.
 * - Bakong KHQR: QRCode canvas, ABA Mobile deeplink button, 15-minute countdown,
 *   verify button calling /checkout/verify.
 * - ABA PayWay: server-side purchase hash from /api/v1/payway/prepare-checkout,
 *   then checkout2-0.js modal.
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
        return method === 'bakong_khqr' || method === 'aba_payway_modal' || method === 'aba_payway_link';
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
            if (currencyHint) currencyHint.textContent = 'PayWay and Bakong KHQR are USD-only (ISO 840).';
            if (amountUsd) amountUsd.required = true;
        } else {
            if (amountKhrRow) amountKhrRow.classList.remove('d-none');
            if (currencyHint) currencyHint.textContent = 'Cash / COD accept USD or KHR.';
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

    // ---- ABA PayWay: prepare-checkout (server HMAC) + checkout2-0 modal ----
    var openPayWay = document.getElementById('open-payway-modal');
    var paywayStatus = document.getElementById('payway-status');
    var payWayApiBase = cfg.payWayApiBase || 'https://merchant.aba-dkh.kh/api';

    if (openPayWay && cfg.isPayWay) {
        openPayWay.addEventListener('click', function () {
            openPayWay.disabled = true;
            openPayWay.textContent = 'Preparing checkout…';
            paywayStatus.textContent = '';

            var amount = amountUsd ? amountUsd.value : cfg.amountUsd;
            var orderRef = cfg.deliveryCode;

            fetch(payWayApiBase.replace(/\/api$/, '') + '/api/v1/payway/prepare-checkout', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': cfg.csrf,
                },
                body: JSON.stringify({
                    delivery_id: cfg.deliveryId,
                    amount: amount,
                    currency: 'USD',
                    order_reference: orderRef,
                }),
            }).then(function (res) { return res.json(); }).then(function (data) {
                openPayWay.disabled = false;
                openPayWay.textContent = 'Open PayWay Checkout modal';
                if (!data.purchaseHash) {
                    paywayStatus.className = 'text-danger';
                    paywayStatus.textContent = 'Checkout preparation failed.';
                    return;
                }

                paywayStatus.className = 'text-success';
                paywayStatus.textContent = 'Checkout ready.';

                // Render the PayWay Checkout 2.0 modal via checkout2-0.js.
                var container = document.getElementById('payway-checkout-container');
                if (typeof PayWayCheckout !== 'undefined' && container) {
                    container.innerHTML = '';
                    PayWayCheckout.render(container, {
                        purchaseHash: data.purchaseHash,
                        timestamp: data.timestamp,
                        amount: data.amount,
                        currency: data.currency,
                        orderReference: data.orderReference,
                        paymentLink: data.paymentLink,
                        onSuccess: function () {
                            paywayStatus.className = 'text-success';
                            paywayStatus.textContent = 'Payment completed ✓';
                            setTimeout(location.reload.bind(location), 1500);
                        },
                        onCancel: function () {
                            paywayStatus.className = 'text-warning';
                            paywayStatus.textContent = 'Checkout cancelled.';
                        },
                    });
                } else {
                    // Fallback: open the exclusive payment link.
                    window.open(data.paymentLink, '_blank');
                }
            }).catch(function () {
                openPayWay.disabled = false;
                openPayWay.textContent = 'Open PayWay Checkout modal';
                paywayStatus.className = 'text-danger';
                paywayStatus.textContent = 'Checkout preparation failed.';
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
                // Reload to show QR / PayWay sections.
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
