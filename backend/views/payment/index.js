/**
 * Payments list page: apply the method/status filters.
 * Rewrites the current URL query string and reloads (server-side filtering).
 */
(function () {
    'use strict';

    var btn = document.getElementById('apply-filters');
    if (!btn) return;

    btn.addEventListener('click', function () {
        var method = document.getElementById('method-filter').value;
        var status = document.getElementById('status-filter').value;
        var params = new URLSearchParams(window.location.search);
        if (method) { params.set('method', method); } else { params.delete('method'); }
        if (status) { params.set('status', status); } else { params.delete('status'); }
        var qs = params.toString();
        window.location.href = window.location.pathname + (qs ? '?' + qs : '');
    });
})();
