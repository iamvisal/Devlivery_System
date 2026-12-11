(function () {
    'use strict';

    document.querySelectorAll('[data-ajax-verify]').forEach(function (btn) {
        var paymentId = btn.getAttribute('data-payment-id');
        var statusEl = document.getElementById('verify-status-' + paymentId);

        btn.addEventListener('click', function (e) {
            e.preventDefault();
            btn.disabled = true;
            if (statusEl) {
                statusEl.textContent = 'Verifying…';
                statusEl.className = 'ms-2 small text-muted';
            }

            fetch(window.SATYA_PAYMENT_VERIFY_URL, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').content,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: '_method=POST&Payment%5Bid%5D=' + encodeURIComponent(paymentId),
            }).then(function (res) { return res.json(); }).then(function (data) {
                btn.disabled = false;
                if (statusEl) {
                    statusEl.textContent = data.paid ? 'Paid ✓' : (data.verified ? 'Verified' : 'Not yet paid');
                    statusEl.className = 'ms-2 small ' + (data.paid ? 'text-success' : data.verified ? 'text-info' : 'text-warning');
                }
                if (data.paid) {
                    setTimeout(location.reload.bind(location), 800);
                }
            }).catch(function () {
                btn.disabled = false;
                if (statusEl) {
                    statusEl.textContent = 'Failed';
                    statusEl.className = 'ms-2 small text-danger';
                }
            });
        });
    });

    // Copy buttons: [data-copy] copies the element marked data-copy-source="<id>",
    // [data-copy-target] copies the given value directly.
    function copyText(value) {
        if (navigator.clipboard && window.isSecureContext) {
            return navigator.clipboard.writeText(value);
        }
        var ta = document.createElement('textarea');
        ta.value = value;
        ta.style.position = 'fixed';
        ta.style.opacity = '0';
        document.body.appendChild(ta);
        ta.select();
        var ok = false;
        try { ok = document.execCommand('copy'); } catch (e) { ok = false; }
        document.body.removeChild(ta);
        return Promise.resolve(ok);
    }

    document.querySelectorAll('[data-copy], [data-copy-target]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var value = '';
            var srcId = btn.getAttribute('data-copy');
            var target = btn.getAttribute('data-copy-target');
            if (target) {
                value = target;
            } else if (srcId) {
                var src = document.querySelector('[data-copy-source="' + srcId + '"]');
                value = src ? src.textContent : '';
            }
            copyText(value).then(function (ok) {
                var icon = btn.querySelector('i');
                if (icon) {
                    icon.className = ok ? 'bi bi-check-lg text-success' : 'bi bi-x-lg text-danger';
                    setTimeout(function () { icon.className = 'bi bi-clipboard'; }, 1500);
                }
            });
        });
    });
})();
