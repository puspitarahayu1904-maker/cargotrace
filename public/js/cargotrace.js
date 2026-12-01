/* CargoTrace front-end helpers: live clock, simulation speed, live map (ships + aircraft), weather pins. Vanilla JS + Fetch API. */
(function () {
    const CT = (window.CT = {});
    const t = (k) => (window.T && window.T[k]) || k;
    let speed = 1;
    let serverOffset = 0;                       // server time - browser time (ms)
    const real = () => Date.now() + serverOffset;
    let anchorReal = real();
    let anchorVirtual = real();

    CT.virtualNow = () => new Date(anchorVirtual + (real() - anchorReal) * speed);
    CT.setSpeed = (s) => { anchorVirtual = CT.virtualNow().getTime(); anchorReal = real(); speed = s; };
    CT.speed = () => speed;

    const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    CT.esc = esc;
    const fmtUtc = (d) => d.toISOString().replace('T', ' ').slice(0, 19) + ' UTC';
    CT.fmtUtc = fmtUtc;

    // ---- clocks (always ticking) ----
    setInterval(() => {
        const now = new Date(real());
        const u = document.getElementById('clock-utc');
        const l = document.getElementById('clock-local');
        if (u) u.textContent = fmtUtc(now);
        if (l) l.textContent = now.toLocaleString([], { hour12: false, timeZoneName: 'short' });
        const s = document.getElementById('sim-clock');
        if (s) s.textContent = speed > 1 ? t('Simulated time') + ': ' + fmtUtc(CT.virtualNow()) : t('Real time');
    }, 1000);

    CT.initSpeedControls = () => {
        const btns = document.querySelectorAll('[data-speed]');
        const mark = () => btns.forEach((b) => {
            const on = Number(b.dataset.speed) === speed;
            b.classList.toggle('bg-ink', on); b.classList.toggle('text-white', on);
        });
        btns.forEach((b) => b.addEventListener('click', () => { CT.setSpeed(Number(b.dataset.speed)); mark(); }));
        mark();
    };

    // ---- vehicle icons: ship (sea freight) and aircraft (air freight) ----
    const SHIP_SVG = '<svg viewBox="0 0 24 24" width="30" height="30"><g fill="currentColor" stroke="#fff" stroke-width="1.2" stroke-linejoin="round"><path d="M2 16h20l-3.2 5H5.2z"/><rect x="6" y="11" width="12" height="5"/><rect x="9" y="7" width="6" height="4"/><rect x="11" y="2.5" width="2" height="4.5"/></g></svg>';
    const PLANE_SVG = '<svg viewBox="0 0 24 24" width="32" height="32"><path fill="currentColor" stroke="#fff" stroke-width="1" stroke-linejoin="round" d="M21 16v-2l-8-5V3.5c0-.83-.67-1.5-1.5-1.5S10 2.67 10 3.5V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L13 19v-5.5l8 2.5z"/></svg>';
    CT.icons = { ship: SHIP_SVG, plane: PLANE_SVG };
    const COLORS = { LOW: '#d99a00', MEDIUM: '#d9730d', HIGH: '#c4372b' };
    const baseColor = (mode) => (mode === 'air' ? '#c08a5f' : '#3fae72');
    CT.vehicleColor = (it) => COLORS[it.severity] || baseColor(it.mode);

    const vehicleIcon = (it) => L.divIcon({
        className: 'ship', iconSize: [34, 34], iconAnchor: [17, 17],
        html: '<div class="rot" style="color:' + CT.vehicleColor(it) + '">' + (it.mode === 'air' ? PLANE_SVG : SHIP_SVG) + '</div>',
    });

    // Rotate aircraft towards the direction of travel (shortest turn, no spinning at 359 -> 1 degrees).
    function setHeading(m, it) {
        if (it.mode !== 'air' || it.heading == null) return;
        const el = m.getElement && m.getElement();
        const r = el && el.querySelector('.rot');
        if (!r) return;
        const prev = m._angle == null ? it.heading : m._angle;
        const d = ((it.heading - prev + 540) % 360) - 180;
        m._angle = prev + d;
        r.style.transform = 'rotate(' + m._angle + 'deg)';
    }

    // ---- live map (Leaflet + OpenStreetMap / Esri satellite) ----
    CT.liveMap = function (o) {
        const map = L.map(o.el, { worldCopyJump: true, minZoom: 2 }).setView(o.center || [12, 70], o.zoom || 3);

        // base layers
        const osm = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 18,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
        });
        const esriAttr = 'Tiles &copy; Esri &mdash; Source: Esri, Maxar, Earthstar Geographics, and the GIS User Community';
        const sat = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', { maxZoom: 18, attribution: esriAttr });
        const places = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/Reference/World_Boundaries_and_Places/MapServer/tile/{z}/{y}/{x}', { maxZoom: 18, attribution: esriAttr });
        const baseById = { osm: osm, sat: sat, hyb: L.layerGroup([sat, places]) };
        const names = { osm: t('Street map'), sat: t('Satellite'), hyb: t('Satellite + labels') };
        const cfg = window.CT_MAP || {};
        if (cfg.tomtomKey) {   // optional: street map with labels in the UI language (needs a TomTom API key)
            const lang = document.documentElement.lang === 'id' ? 'id-ID' : 'en-GB';
            baseById.tt = L.tileLayer('https://api.tomtom.com/map/1/tile/basic/main/{z}/{x}/{y}.png?key=' + encodeURIComponent(cfg.tomtomKey) + '&language=' + lang, {
                maxZoom: 18, attribution: '&copy; <a href="https://www.tomtom.com/">TomTom</a>, &copy; OpenStreetMap contributors',
            });
            names.tt = t('Street map') + ' (TomTom, ' + lang + ')';
        }
        const bases = {};
        Object.keys(baseById).forEach((k) => { bases[names[k]] = baseById[k]; });
        let saved = null;
        try { saved = localStorage.getItem('ct_base'); } catch (e) { /* storage may be blocked */ }
        (baseById[saved] || osm).addTo(map);
        L.control.layers(bases, null, { position: 'topright' }).addTo(map);
        map.on('baselayerchange', (e) => {
            const id = Object.keys(names).find((k) => names[k] === e.name);
            try { if (id) localStorage.setItem('ct_base', id); } catch (err) { /* ignore */ }
        });

        // legend: ship = sea freight, aircraft = air freight, colour = delay level
        const legend = L.control({ position: 'bottomleft' });
        legend.onAdd = () => {
            const d = L.DomUtil.create('div', 'map-legend');
            d.innerHTML =
                '<div><span style="color:#3fae72">' + SHIP_SVG + '</span> ' + esc(t('Sea freight')) + '</div>' +
                '<div><span style="color:#c08a5f">' + PLANE_SVG + '</span> ' + esc(t('Air freight')) + '</div>' +
                '<div>' + esc(t('Delay')) + ': <i style="background:#d99a00"></i>LOW <i style="background:#d9730d"></i>MEDIUM <i style="background:#c4372b"></i>HIGH</div>';
            return d;
        };
        legend.addTo(map);

        const markers = {}; const layers = L.layerGroup().addTo(map);
        let first = true; let asOf = new Date();

        const popup = (it) =>
            '<b>' + esc(it.shipment_number) + '</b> &middot; ' + esc(it.mode === 'air' ? t('Air freight') : t('Sea freight')) +
            '<br>' + esc(t('Origin')) + ': ' + esc(it.origin) + (it.origin_country ? ' (' + esc(it.origin_country) + ')' : '') +
            '<br><b>' + esc(t('Destination')) + ': ' + esc(it.destination) + (it.destination_country ? ' (' + esc(it.destination_country) + ')' : '') + '</b>' +
            '<br>' + esc(t('Status')) + ': ' + esc(it.status) + ' (' + Math.round(it.progress * 100) + '%)' +
            '<br>' + esc(t('Position')) + ': ' + it.lat.toFixed(2) + ', ' + it.lng.toFixed(2) +
            '<br>' + esc(t('Time')) + ': ' + esc(fmtUtc(asOf)) +
            '<br>' + esc(t('ETA')) + ': ' + esc(fmtUtc(new Date(it.eta))) +
            (it.delay_hours > 0 ? '<br><b>' + esc(t('Delay')) + ' +' + it.delay_hours + 'h (' + esc(it.severity) + ')</b>' : '') +
            (it.last_event ? '<br>' + esc(t('Last event')) + ': ' + esc(it.last_event.type) + (it.last_event.location ? ' @ ' + esc(it.last_event.location) : '') : '') +
            '<br><a href="/shipments/' + it.id + '">' + esc(t('Open shipment')) + '</a>';

        function drawRoute(it) {
            if (!it.route) return;
            const air = it.mode === 'air';
            L.polyline(it.route, { color: air ? '#c08a5f' : '#3fae72', weight: 2, opacity: .6, dashArray: air ? '2 8' : '6 6' }).addTo(layers);
            [it.route[0], it.route[it.route.length - 1]].forEach((p, i) => {
                const cm = L.circleMarker(p, { radius: 5, weight: 1.5, color: '#e6eee3', fillColor: i ? '#e6eee3' : '#16211a', fillOpacity: 1 })
                    .bindPopup(esc((i ? t('Destination') : t('Origin')) + ': ' + (i ? it.destination : it.origin))).addTo(layers);
                if (o.fit) {   // detail page: always show origin / destination names
                    cm.bindTooltip(esc((i ? t('Destination') : t('Origin')) + ': ' + (i ? it.destination : it.origin)), { permanent: true, direction: 'top', className: 'loc-label2' });
                }
            });
            if (o.fit) map.fitBounds(L.latLngBounds(it.route), { padding: [40, 40] });
        }

        async function tick() {
            const q = new URLSearchParams({ at: CT.virtualNow().toISOString() });
            if (first) q.set('routes', '1');
            if (o.shipment) q.set('shipment', o.shipment);
            try {
                const res = await fetch(o.url + '?' + q, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
                if (!res.ok) throw new Error(res.status);
                const j = await res.json();
                serverOffset = new Date(j.server_time).getTime() - Date.now();
                asOf = new Date(j.as_of);
                const seen = new Set();
                j.data.forEach((it) => {
                    seen.add(it.id);
                    if (first) drawRoute(it);
                    let m = markers[it.id];
                    if (!m) {
                        m = markers[it.id] = L.marker([it.lat, it.lng], { icon: vehicleIcon(it) }).addTo(map).bindPopup('');
                        m._sev = it.severity;
                    } else {
                        m.setLatLng([it.lat, it.lng]);
                        if (m._sev !== it.severity) { m.setIcon(vehicleIcon(it)); m._sev = it.severity; }
                    }
                    setHeading(m, it);
                    m.setPopupContent(popup(it));
                });
                Object.keys(markers).forEach((id) => { if (!seen.has(Number(id))) { map.removeLayer(markers[id]); delete markers[id]; } });
                first = false;
                const st = document.getElementById('map-status');
                if (st) st.textContent = j.data.length + ' ' + t('shipment(s) on the map');
                if (o.onData) o.onData(j);
            } catch (e) {
                const st = document.getElementById('map-status');
                if (st) st.textContent = t('Connection problem, retrying...');
            }
        }
        tick();
        setInterval(tick, o.interval || 3000);
        return map;
    };

    // Pins for every port / airport with live weather (labels appear when zoomed in; click for details).
    CT.addLocationPins = function (map, list) {
        const layer = L.layerGroup().addTo(map);
        list.forEach((w) => {
            const temp = w.temperature_c == null ? '' : Math.round(w.temperature_c) + '\u00b0C';
            const m = L.circleMarker([w.lat, w.lng], { radius: 5, weight: 2, color: '#e6eee3', fillColor: '#16211a', fillOpacity: 1 }).addTo(layer);
            m.bindTooltip('<b>' + esc(w.name) + '</b> ' + esc(w.icon) + ' ' + esc(temp), { permanent: true, direction: 'right', offset: [7, 0], className: 'loc-label' });
            m.bindPopup('<b>' + esc(w.name) + '</b> (' + esc(w.code) + ')<br>' + esc(w.country) +
                '<br>' + esc(w.icon) + ' ' + esc(w.text) + ', ' + esc(temp) +
                '<br>' + esc(t('Wind')) + ': ' + (w.wind_kmh == null ? '-' : esc(w.wind_kmh)) + ' km/h');
        });
        const toggle = () => map.getContainer().classList.toggle('labels-on', map.getZoom() >= 4);
        map.on('zoomend', toggle);
        toggle();
        return layer;
    };

    // Tracking-event markers for the shipment detail page.
    CT.addEventMarkers = function (map, events) {
        events.forEach((e) => {
            L.circleMarker([e.lat, e.lng], {
                radius: e.exc ? 7 : 5, weight: 2, color: e.exc ? '#e5564a' : '#e6eee3', fillColor: e.exc ? '#e5564a' : '#16211a', fillOpacity: 1,
            }).bindPopup('<b>' + esc(e.type) + '</b><br>' + esc(e.at) + '<br>' + esc(e.loc || '') + '<br>' + esc(e.desc || '')).addTo(map);
        });
    };
})();
