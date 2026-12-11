/* ==========================================================================
   KampuDispatch — Live Map Helper (100% free, no API keys)
   Leaflet 1.9.4 + CARTO Voyager / OpenStreetMap tiles + OSRM road routing.
   Reusable across frontend (customer tracking) and backend (dispatch map).
   ========================================================================== */

(function (window, document) {
    'use strict';

    const DEFAULT_CENTER = [11.5564, 104.9282]; // Phnom Penh
    const DEFAULT_ZOOM = 13;

    const TILES = {
        voyager: {
            url: 'https://{s}.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}{r}.png',
            attribution: '&copy; OpenStreetMap contributors &copy; CARTO',
            maxZoom: 19,
        },
        osm: {
            url: 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
            attribution: '&copy; OpenStreetMap contributors',
            maxZoom: 19,
        },
    };

    const liveMap = {
        maps: {},      // containerId -> L.Map
        layers: {},    // containerId -> {voyager, osm}
        markers: {},   // containerId -> {pickup, dropoff, drivers: Map(id->marker)}
        routes: {},    // containerId -> L.Polyline|null
        trails: {},    // key 'trail_<driverId>' -> L.Polyline
    };

    // ------------------------------------------------------------------
    // 1. Map init + CARTO Voyager + OSM layer control
    // ------------------------------------------------------------------
    liveMap.init = function (containerId, options) {
        options = options || {};
        var center = options.center && options.center.length === 2
            ? [parseFloat(options.center[0]), parseFloat(options.center[1])]
            : DEFAULT_CENTER;
        var zoom = options.zoom != null ? parseInt(options.zoom, 10) : DEFAULT_ZOOM;

        if (!window.L) {
            console.warn('liveMap: Leaflet not loaded');
            return null;
        }

        if (liveMap.maps[containerId]) {
            try { liveMap.maps[containerId].remove(); } catch (e) {}
        }
        liveMap.layers[containerId] = {};
        liveMap.markers[containerId] = { drivers: new Map() };

        var map = L.map(containerId, { zoomControl: true }).setView(center, zoom);

        var voyager = L.tileLayer(TILES.voyager.url, {
            maxZoom: TILES.voyager.maxZoom,
            attribution: TILES.voyager.attribution,
        });
        var osm = L.tileLayer(TILES.osm.url, {
            maxZoom: TILES.osm.maxZoom,
            attribution: TILES.osm.attribution,
        });

        voyager.addTo(map);
        liveMap.layers[containerId].voyager = voyager;
        liveMap.layers[containerId].osm = osm;

        L.control.layers(
            { 'CARTO Voyager': voyager, 'OpenStreetMap': osm },
            {},
            { collapsed: false, position: 'topright' }
        ).addTo(map);

        liveMap.maps[containerId] = map;
        return map;
    };

    // ------------------------------------------------------------------
    // 2. Custom markers (Pickup / Dropoff / Driver Live)
    // ------------------------------------------------------------------
    function makeDivIcon(html, size, anchor) {
        return L.divIcon({
            className: 'leaflet-div-pin',
            html: html,
            iconSize: size || [24, 24],
            iconAnchor: anchor || [12, 12],
            popupAnchor: [0, -12],
        });
    }

    liveMap.addPickupMarker = function (containerId, latlng, label) {
        var map = liveMap.maps[containerId];
        if (!map) return null;
        var m = liveMap.markers[containerId];
        if (m.pickup) { m.pickup.remove(); }
        var html = '<div style="width:26px;height:26px;border-radius:50%;background:#198754;border:3px solid #fff;box-shadow:0 2px 6px rgba(0,0,0,.4);display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:11px">P</div>';
        m.pickup = L.marker(latlng, { icon: makeDivIcon(html, [26, 26], [13, 13]) })
            .addTo(map)
            .bindPopup('<strong>\ud83d\udccd Pickup</strong><br>' + (label || ''), { direction: 'top' });
        return m.pickup;
    };

    liveMap.addDropoffMarker = function (containerId, latlng, label) {
        var map = liveMap.maps[containerId];
        if (!map) return null;
        var m = liveMap.markers[containerId];
        if (m.dropoff) { m.dropoff.remove(); }
        var html = '<div style="width:26px;height:26px;border-radius:50%;background:#dc3545;border:3px solid #fff;box-shadow:0 2px 6px rgba(0,0,0,.4);display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:11px">D</div>';
        m.dropoff = L.marker(latlng, { icon: makeDivIcon(html, [26, 26], [13, 13]) })
            .addTo(map)
            .bindPopup('<strong>\ud83d\udcc1 Dropoff</strong><br>' + (label || ''), { direction: 'top' });
        return m.dropoff;
    };

    liveMap.addDriverMarker = function (containerId, driverId, latlng, opts) {
        opts = opts || {};
        var map = liveMap.maps[containerId];
        if (!map) return null;
        var m = liveMap.markers[containerId];
        var popupHtml = [];
        if (opts.driverCode) popupHtml.push('<strong>Driver:</strong> ' + escapeHtml(opts.driverCode));
        if (opts.vehicle) popupHtml.push('<strong>Vehicle:</strong> ' + escapeHtml(opts.vehicle));
        if (opts.deliveryCode) popupHtml.push('<strong>Delivery:</strong> ' + escapeHtml(opts.deliveryCode));
        if (opts.statusLabel) popupHtml.push('<strong>Status:</strong> ' + escapeHtml(opts.statusLabel));
        if (opts.lastSeen) popupHtml.push('<strong>Last seen:</strong> ' + escapeHtml(opts.lastSeen));

        if (m.drivers.has(driverId)) {
            var existing = m.drivers.get(driverId);
            existing.setLatLng(latlng);
            existing.setPopupContent(popupHtml.join('<br>'));
            return existing;
        }

        var color = opts.online ? '#198754' : '#6c757d';
        var html = '<div style="width:20px;height:20px;border-radius:50%;background:' + color +
            ';border:3px solid #fff;box-shadow:0 2px 6px rgba(0,0,0,.5)"></div>';
        var marker = L.marker(latlng, {
            icon: makeDivIcon(html, [20, 20], [10, 10]),
            title: opts.driverCode || 'Driver',
            zIndexOffset: 1000,
        }).addTo(map);
        marker.bindPopup(popupHtml.join('<br>'), { direction: 'top' });
        m.drivers.set(driverId, marker);
        return marker;
    };

    liveMap.removeDriverMarker = function (containerId, driverId) {
        var m = liveMap.markers[containerId];
        if (!m || !m.drivers) return;
        var marker = m.drivers.get(driverId);
        if (marker) {
            try { liveMap.maps[containerId].removeLayer(marker); } catch (e) {}
            m.drivers.delete(driverId);
        }
    };

    liveMap.addTrail = function (containerId, driverId, points) {
        if (!points || points.length < 2) return null;
        var map = liveMap.maps[containerId];
        if (!map) return null;
        var key = 'trail_' + driverId;
        if (liveMap.trails[key]) {
            try { map.removeLayer(liveMap.trails[key]); } catch (e) {}
        }
        liveMap.trails[key] = L.polyline(points, { color: '#0d6efd', weight: 3, opacity: 0.6 }).addTo(map);
        return liveMap.trails[key];
    };

    function escapeHtml(text) {
        if (text == null) return '';
        var div = document.createElement('div');
        div.textContent = String(text);
        return div.innerHTML;
    }

    // ------------------------------------------------------------------
    // 3. OSRM driving route + ETA, dashed straight-line fallback
    // ------------------------------------------------------------------
    liveMap.drawRoute = function (containerId, waypoints, options) {
        options = options || {};
        var map = liveMap.maps[containerId];
        if (!map) return Promise.reject(new Error('liveMap: no map for ' + containerId));

        if (liveMap.routes[containerId]) {
            try { map.removeLayer(liveMap.routes[containerId]); } catch (e) {}
            liveMap.routes[containerId] = null;
        }

        if (!waypoints || waypoints.length < 2) {
            return Promise.resolve({ distanceKm: '0.00', etaMin: '0', fallback: true });
        }

        // OSRM expects lng,lat pairs separated by ;
        var coordStr = waypoints.map(function (w) { return w[1] + ',' + w[0]; }).join(';');
        var url = 'https://router.project-osrm.org/route/v1/driving/' +
            encodeURIComponent(coordStr) + '?overview=full&geometries=geojson';

        var timeoutMs = options.timeoutMs != null ? options.timeoutMs : 8000;

        return new Promise(function (resolve) {
            var done = false;
            var timer = setTimeout(function () {
                if (!done) { done = true; resolve(liveMap._fallback(containerId, waypoints)); }
            }, timeoutMs);

            fetch(url, { mode: 'cors', cache: 'no-cache' })
                .then(function (r) {
                    if (!r.ok) throw new Error('OSRM HTTP ' + r.status);
                    return r.json();
                })
                .then(function (data) {
                    if (done) return;
                    done = true;
                    clearTimeout(timer);
                    if (!data || !data.routes || data.routes.length === 0) {
                        var reason = (data && data.code) ? data.code : 'no routes returned';
                        console.warn('liveMap: OSRM returned no route — ' + reason, data);
                        resolve(liveMap._fallback(containerId, waypoints, 'OSRM: ' + reason));
                        return;
                    }
                    var route = data.routes[0];
                    var distM = route.distance || 0;
                    var durS = route.duration || 0;
                    // Render the OSRM geometry via L.geoJSON so the line strictly
                    // follows real roads (not a straight line between points).
                    var geojson = {
                        type: 'FeatureCollection',
                        features: [{
                            type: 'Feature',
                            properties: {},
                            geometry: route.geometry, // already GeoJSON LineString
                        }],
                    };
                    var poly = L.geoJSON(geojson, {
                        style: { color: '#0d6efd', weight: 5, opacity: 0.85, lineJoin: 'round' },
                    }).addTo(map);
                    liveMap.routes[containerId] = poly;
                    map.fitBounds(poly.getBounds(), { padding: [60, 60] });
                    resolve({
                        distanceKm: (distM / 1000).toFixed(2),
                        etaMin: Math.max(1, Math.round(durS / 60)).toString(),
                        fallback: false,
                    });
                })
                .catch(function (e) {
                    if (done) return;
                    done = true;
                    clearTimeout(timer);
                    var reason = e && e.message ? e.message : String(e);
                    console.warn('liveMap: OSRM request failed — ' + reason + ', using dashed fallback');
                    resolve(liveMap._fallback(containerId, waypoints, 'OSRM request failed: ' + reason));
                });
        });
    };

    liveMap._fallback = function (containerId, waypoints, reason) {
        var map = liveMap.maps[containerId];
        var poly = L.polyline(waypoints, {
            color: '#6c757d', weight: 3, opacity: 0.6, dashArray: '8, 8',
        }).addTo(map);
        liveMap.routes[containerId] = poly;
        if (waypoints.length) {
            map.fitBounds(poly.getBounds(), { padding: [60, 60] });
        }
        if (reason) {
            console.warn('liveMap: straight-line fallback drawn — ' + reason);
        }
        return { distanceKm: '—', etaMin: '—', fallback: true };
    };

    // ------------------------------------------------------------------
    // 3b. OSRM map-matching for GPS trails (road-snapped trail)
    // ------------------------------------------------------------------
    liveMap.matchTrail = async function (containerId, driverId, points) {
        var map = liveMap.maps[containerId];
        if (!map) return null;
        if (!points || points.length < 2) return null;

        var key = 'trail_' + driverId;
        if (liveMap.trails[key]) {
            try { map.removeLayer(liveMap.trails[key]); } catch (e) {}
        }

        // OSRM match expects lng,lat pairs separated by ;
        var coordStr = points.map(function (p) { return p[1] + ',' + p[0]; }).join(';');
        var url = 'https://router.project-osrm.org/match/v1/driving/' +
            encodeURIComponent(coordStr) + '?overview=full&geometries=geojson';

        try {
            var r = await fetch(url, { mode: 'cors', cache: 'no-cache' });
            if (!r.ok) throw new Error('OSRM match HTTP ' + r.status);
            var data = await r.json();
            if (!data || !data.matchings || data.matchings.length === 0) {
                throw new Error('OSRM match returned no matchings');
            }
            var geom = data.matchings[0].geometry;
            var coords = [];
            if (geom && geom.coordinates) {
                geom.coordinates.forEach(function (c) {
                    coords.push([c[1], c[0]]); // lng,lat -> lat,lng
                });
            }
            if (coords.length < 2) coords = points;
            var poly = L.polyline(coords, { color: '#0d6efd', weight: 3, opacity: 0.6 }).addTo(map);
            liveMap.trails[key] = poly;
            return poly;
        } catch (e) {
            var reason = e && e.message ? e.message : String(e);
            console.warn('liveMap: OSRM match failed for driver ' + driverId + ' — ' + reason + ', drawing straight trail');
            // Straight-line fallback for the trail.
            var poly = L.polyline(points, { color: '#6c757d', weight: 3, opacity: 0.4, dashArray: '6, 6' }).addTo(map);
            liveMap.trails[key] = poly;
            return poly;
        }
    };

    // ------------------------------------------------------------------
    liveMap.clearRoute = function (containerId) {
        if (liveMap.routes[containerId]) {
            try { liveMap.maps[containerId].removeLayer(liveMap.routes[containerId]); } catch (e) {}
            liveMap.routes[containerId] = null;
        }
    };

    // ------------------------------------------------------------------
    // 4. Fit bounds to all markers
    // ------------------------------------------------------------------
    liveMap.fitToMarkers = function (containerId, padding) {
        var map = liveMap.maps[containerId];
        if (!map) return;
        var m = liveMap.markers[containerId];
        var group = L.featureGroup(Array.from(m.drivers.values()));
        if (m.pickup) group.addLayer(m.pickup);
        if (m.dropoff) group.addLayer(m.dropoff);
        if (group.getLayers().length) {
            map.fitBounds(group.getBounds(), { padding: padding || [50, 50] });
        }
    };

    // ------------------------------------------------------------------
    // 5. Expose
    // ------------------------------------------------------------------
    window.liveMap = liveMap;

})(window, document);
