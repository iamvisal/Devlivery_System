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
})();
