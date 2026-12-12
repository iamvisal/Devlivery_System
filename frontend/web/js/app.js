(function () {
    'use strict';

    function csrfToken() {
        var meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : '';
    }

    function csrfParam() {
        var meta = document.querySelector('meta[name="csrf-param"]');
        return meta ? meta.getAttribute('content') : '_csrf-frontend';
    }

    function setStatus(el, text, isError) {
        if (!el) { return; }
        el.textContent = text;
        el.classList.toggle('text-danger', !!isError);
        el.classList.toggle('text-success', !isError);
    }

    function shareLocation(url, statusEl) {
        if (!navigator.geolocation) {
            setStatus(statusEl, 'Geolocation is not supported by this device.', true);
            return;
        }
        setStatus(statusEl, 'Reading your location…', false);

        navigator.geolocation.getCurrentPosition(function (position) {
            var body = new FormData();
            body.append('latitude', position.coords.latitude.toFixed(7));
            body.append('longitude', position.coords.longitude.toFixed(7));
            if (position.coords.accuracy !== null) { body.append('accuracy', String(position.coords.accuracy)); }
            if (position.coords.speed !== null && !isNaN(position.coords.speed)) { body.append('speed', String(position.coords.speed)); }
            if (position.coords.heading !== null && !isNaN(position.coords.heading)) { body.append('heading', String(position.coords.heading)); }
            body.append(csrfParam(), csrfToken());

            fetch(url, {
                method: 'POST',
                body: body,
                headers: { 'Accept': 'application/json' },
                credentials: 'same-origin'
            })
                .then(function (response) { return response.json().then(function (data) { return { ok: response.ok, data: data }; }); })
                .then(function (result) {
                    if (result.ok && result.data.ok) {
                        setStatus(statusEl, 'Location shared at ' + new Date().toLocaleTimeString() + '.', false);
                    } else {
                        setStatus(statusEl, (result.data && result.data.error) || 'Unable to share location.', true);
                    }
                })
                .catch(function () { setStatus(statusEl, 'Network error while sharing location.', true); });
        }, function (error) {
            setStatus(statusEl, 'Location permission denied or unavailable (' + error.message + ').', true);
        }, { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 });
    }

    var gpsButton = document.getElementById('shareGpsButton');
    if (gpsButton) {
        gpsButton.addEventListener('click', function () {
            shareLocation(gpsButton.getAttribute('data-gps-url'), document.getElementById('gpsStatus'));
        });
    }

    var navGpsButton = document.getElementById('gpsShareButton');
    if (navGpsButton) {
        navGpsButton.addEventListener('click', function () {
            var status = document.getElementById('gpsStatus') || document.body.appendChild(document.createElement('div'));
            shareLocation(navGpsButton.getAttribute('data-gps-url'), status);
        });
    }
})();
