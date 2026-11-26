/*
 * "Along the route" as a railway-style map (Track a bus page).
 * - A thick red line on a faded map, a dot and name for each station, and a
 *   red tag for each bus. The map cannot be dragged or zoomed by hand:
 *   tapping a station or a bus tag glides in; "Full route" glides back out.
 * - The red line follows the saved road (fetched once by the admin);
 *   without it, straight lines join the stations.
 * - Buses sit where the route line puts them: at the last reported station,
 *   or part of the way to the next one (the same estimate as the line view).
 * - Bus tags sit to the LEFT, station names to the RIGHT; a name that would
 *   overlap a tag or another name fades out until you zoom in.
 * - Falls back to the plain line diagram (no map pictures) when the phone
 *   saves data, is offline, or the map cannot load.
 * - The bus section is replaced every 30 s (tracker.js); the same map moves
 *   into the new section and only its buses are redrawn.
 */

const calm = () => matchMedia('(prefers-reduced-motion: reduce)').matches;
const dark = () => document.documentElement.getAttribute('data-theme') === 'dark';
const esc = (v) => String(v).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const BUS_ICON = '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="3" width="14" height="15" rx="3"/><path d="M5 11h14M8 21v-3M16 21v-3"/></svg>';

let L = null;           // Leaflet, loaded on first use
let loading = null;
let map = null;
let holder = null;      // the map's own element, moved into each new section
let tiles = null;       // current tile layer
const tileState = { loaded: 0, errors: 0, inverted: false };
let failed = false;     // the map could not load: show the line diagram
let data = null;        // the current section's JSON
let current = null;     // the section on screen now
let routeId = null;
let layers = null;      // { casing, line, stops: Marker[], chips: Marker[] }
let road = null;        // { points, cum, at: index of each station on the road }
let selected = null;    // checkpoint id
const roads = {};       // road line per url

function usable() {
    return !failed && navigator.onLine !== false && navigator.connection?.saveData !== true;
}

function fallBack() {
    failed = true;
    document.querySelectorAll('.route-card').forEach((c) => c.classList.add('is-fallback'));
}

function brand() {
    return getComputedStyle(document.documentElement).getPropertyValue('--brand').trim() || '#B00000';
}

async function loadLeaflet() {
    loading ??= Promise.all([import('leaflet'), import('leaflet/dist/leaflet.css')]).then(([mod]) => mod.default);
    L = await loading;
    return L;
}

async function roadFor(url) {
    if (roads[url]) return roads[url];
    try {
        const response = await fetch(url, { credentials: 'same-origin' });
        roads[url] = response.ok ? ((await response.json()).points || []) : [];
    } catch (e) {
        roads[url] = [];
    }
    return roads[url];
}

/* ---------- Map pictures: CARTO (clean) with its key, else OpenStreetMap ---------- */

function tileLayer() {
    const key = data.tiles?.key;
    const credit = '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors';
    if (!key) {
        return L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 18, attribution: credit });
    }
    // No place names on the map: the station names are the only labels, like a railway map.
    const style = dark() && !tileState.inverted ? 'dark_nolabels' : 'rastertiles/voyager_nolabels';
    return L.tileLayer(`https://basemaps.cartocdn.com/${style}/{z}/{x}/{y}{r}.png?key=${encodeURIComponent(key)}`, {
        maxZoom: 18,
        attribution: `${credit}, © <a href="https://carto.com/attribution/">CARTO</a>`,
    });
}

function setTiles() {
    tiles?.remove();
    tileState.loaded = 0;
    tileState.errors = 0;
    tiles = tileLayer().addTo(map);
    holder.classList.toggle('is-inverted', tileState.inverted && dark());
    tiles.on('tileload', () => { tileState.loaded++; });
    tiles.on('tileerror', () => {
        tileState.errors++;
        if (tileState.loaded) return;
        // The dark style failed: use the light one, darkened.
        if (dark() && !tileState.inverted && tileState.errors >= 3) {
            tileState.inverted = true;
            setTiles();
        } else if (tileState.errors >= 6) {
            fallBack();
        }
    });
}

/* ---------- Where things sit on the road ---------- */

function buildRoad(points) {
    const pts = points.length >= 2 ? points : data.stops.map((s) => [s.lat, s.lng]);
    const cum = [0];
    for (let i = 1; i < pts.length; i++) {
        cum.push(cum[i - 1] + Math.hypot(pts[i][0] - pts[i - 1][0], (pts[i][1] - pts[i - 1][1]) * Math.cos(pts[i][0] * Math.PI / 180)));
    }
    // Each station's place on the road: the nearest point, never going backwards.
    let from = 0;
    const at = data.stops.map((s) => {
        let best = from;
        let bestD = Infinity;
        for (let i = from; i < pts.length; i++) {
            const d = (pts[i][0] - s.lat) ** 2 + (pts[i][1] - s.lng) ** 2;
            if (d < bestD) { bestD = d; best = i; }
        }
        from = best;
        return best;
    });
    road = { points: pts, cum, at };
}

/** The spot on the road for a stop index with a fraction (2.4 = 40% from stop 3 to stop 4). */
function pointAt(progress) {
    const i = Math.max(0, Math.min(data.stops.length - 1, Math.floor(progress)));
    const f = progress - i;
    if (i >= data.stops.length - 1 || f <= 0) return road.points[road.at[i]];
    const target = road.cum[road.at[i]] + f * (road.cum[road.at[i + 1]] - road.cum[road.at[i]]);
    let k = road.at[i];
    while (k < road.at[i + 1] && road.cum[k + 1] < target) k++;
    const a = road.points[k];
    const b = road.points[Math.min(k + 1, road.points.length - 1)];
    const span = road.cum[k + 1] - road.cum[k] || 1;
    const t = Math.max(0, Math.min(1, (target - road.cum[k]) / span));
    return [a[0] + (b[0] - a[0]) * t, a[1] + (b[1] - a[1]) * t];
}

/* ---------- Drawing ---------- */

function bounds() {
    return L.latLngBounds(data.stops.map((s) => [s.lat, s.lng]));
}

// Room for bus tags on the left and station names on the right.
const FIT = { paddingTopLeft: [44, 24], paddingBottomRight: [118, 24] };

function drawInfo() {
    const box = current?.querySelector('[data-route-map-info]');
    if (!box) return;
    const stop = data.stops.find((s) => s.id === selected);
    if (!stop) {
        box.innerHTML = `<p class="muted text-sm">${esc(data.t.tap)}</p>`;
        return;
    }
    const origin = data.stops[0];
    const km = Math.round(Math.abs(stop.km - origin.km) * 10) / 10;
    const here = data.buses.filter((b) => b.stop === stop.id);
    const list = here.length
        ? `<ul class="route-map-buses">${here.map((b) => `<li><strong>${esc(b.label)}</strong><span class="muted">${esc(b.class)} · ${esc(b.ago)}</span></li>`).join('')}</ul>`
        : `<p class="muted text-sm">${esc(data.t.none)}</p>`;
    const from = document.querySelector('[data-tracker-form] #from');
    const canPick = from && stop.id !== data.here && [...from.options].some((o) => o.value === String(stop.id));
    box.innerHTML = `
        <p class="route-map-stop">${esc(stop.name)}${stop.id === data.here ? ` <span class="route-map-here">${esc(data.t.here)}</span>` : ''}</p>
        <p class="muted text-sm">${esc(data.t.km.replace(':km', km).replace(':stop', origin.name))}</p>
        <p class="field-label mt-3">${esc(data.t.buses)}</p>
        ${list}
        ${canPick ? `<button type="button" class="btn btn-secondary btn-sm mt-3" data-route-map-pick="${stop.id}">${esc(data.t.show)}</button>` : ''}`;
}

function declutter() {
    if (!layers) return;
    const taken = layers.chips.map((c) => c.getElement()?.firstElementChild?.getBoundingClientRect()).filter(Boolean);
    const hit = (a, b) => !(a.right + 4 < b.left || b.right + 4 < a.left || a.bottom + 2 < b.top || b.bottom + 2 < a.top);
    const last = data.stops.length - 1;
    const rank = (i) => (data.stops[i].id === selected ? 0 : (data.stops[i].id === data.here ? 1 : (i === 0 || i === last ? 2 : 3)));
    data.stops.map((_, i) => i).sort((a, b) => rank(a) - rank(b) || a - b).forEach((i) => {
        const el = layers.stops[i].getTooltip()?.getElement();
        if (!el) return;
        el.classList.remove('is-hidden');
        const r = el.getBoundingClientRect();
        if (taken.some((t) => hit(r, t))) el.classList.add('is-hidden');
        else taken.push(r);
    });
}

function markSelected() {
    layers.stops.forEach((m, i) => m.getElement()?.firstElementChild?.classList.toggle('is-selected', data.stops[i].id === selected));
    holder.querySelector('[data-route-map-full]').hidden = selected === null;
}

function select(id) {
    selected = id;
    const stop = data.stops.find((s) => s.id === id);
    markSelected();
    if (calm()) map.setView([stop.lat, stop.lng], 12);
    else map.flyTo([stop.lat, stop.lng], 12, { duration: 1.4, easeLinearity: 0.2 });
    drawInfo();
}

function full() {
    selected = null;
    markSelected();
    if (calm()) map.fitBounds(bounds(), FIT);
    else map.flyToBounds(bounds(), { ...FIT, duration: 1.2 });
    drawInfo();
}

function drawBuses() {
    layers.chips.forEach((c) => c.remove());
    layers.chips = [];
    // Buses at (nearly) the same spot share one tag.
    const groups = new Map();
    data.buses.forEach((b) => {
        const key = Math.round(b.at * 10);
        groups.set(key, [...(groups.get(key) || []), b]);
    });
    groups.forEach((group) => {
        const text = group.length === 1 ? group[0].number : `×${group.length}`;
        const stopId = group[0].stop;
        const icon = L.divIcon({ className: '', iconSize: [0, 0], iconAnchor: [0, 0], html: `<button type="button" class="route-map-chip" aria-label="${esc(group.map((b) => b.label).join(', '))}">${BUS_ICON}<span>${esc(text)}</span></button>` });
        layers.chips.push(L.marker(pointAt(group[0].at), { icon, zIndexOffset: 1000, keyboard: false }).addTo(map).on('click', () => select(stopId)));
    });
}

function drawRoute() {
    layers?.casing.remove();
    layers?.line.remove();
    layers?.stops.forEach((m) => m.remove());
    layers?.chips.forEach((c) => c.remove());
    selected = null;
    buildRoad([]);
    const casing = L.polyline(road.points, { className: 'route-map-casing', weight: 12, opacity: 1, interactive: false }).addTo(map);
    const line = L.polyline(road.points, { color: brand(), weight: 7, opacity: 1, interactive: false, lineJoin: 'round' }).addTo(map);
    const last = data.stops.length - 1;
    const stops = data.stops.map((stop, i) => {
        const end = i === 0 || i === last;
        const icon = L.divIcon({ className: '', iconSize: [20, 20], iconAnchor: [10, 10], html: `<button type="button" class="route-map-stop-dot${end ? ' is-end' : ''}${stop.id === data.here ? ' is-here' : ''}" aria-label="${esc(stop.name)}"></button>` });
        return L.marker([stop.lat, stop.lng], { icon, keyboard: false }).addTo(map)
            .bindTooltip(esc(stop.name), { permanent: true, direction: 'right', offset: [12, 0], className: `route-map-name${end ? ' is-end' : ''}`, interactive: false })
            .on('click', () => select(stop.id));
    });
    layers = { casing, line, stops, chips: [] };
    markSelected();
    map.invalidateSize();
    map.fitBounds(bounds(), FIT);

    const url = data.road;
    roadFor(url).then((points) => {
        if (data.road !== url || points.length < 2) return;
        buildRoad(points);
        casing.setLatLngs(points);
        line.setLatLngs(points);
        drawBuses();
        requestAnimationFrame(declutter);
    });
}

async function show(card) {
    const json = card.querySelector('[data-route-map-data]');
    const slot = card.querySelector('[data-route-map]');
    if (!json || !slot) return;
    data = JSON.parse(json.textContent);
    current = card;
    if (data.stops.length < 2) {
        card.classList.add('is-fallback');
        return;
    }
    try {
        await loadLeaflet();
    } catch (e) {
        fallBack();
        return;
    }
    if (current !== card) return; // a newer section arrived while loading

    if (!holder) {
        holder = document.createElement('div');
        holder.className = 'route-map';
        holder.innerHTML = `<div class="route-map-canvas"></div><button type="button" class="route-map-full" data-route-map-full hidden>← ${esc(data.t.full)}</button>`;
        slot.append(holder);
        map = L.map(holder.firstElementChild, {
            dragging: false, touchZoom: false, scrollWheelZoom: false, doubleClickZoom: false,
            boxZoom: false, keyboard: false, zoomControl: false, zoomSnap: 0.25,
        });
        map.attributionControl.setPrefix(false);
        setTiles();
        map.on('zoomend moveend', declutter);
        holder.querySelector('[data-route-map-full]').addEventListener('click', full);
        // Light or dark map with the page's theme.
        new MutationObserver(() => { if (map) setTiles(); })
            .observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme'] });
    } else if (holder.parentElement !== slot) {
        slot.append(holder);
    }

    const newRoute = routeId !== data.route;
    routeId = data.route;
    if (newRoute) {
        drawRoute();
    } else {
        if (selected && !data.stops.some((s) => s.id === selected)) selected = null;
        // Stations keep their markers; refresh the "you are here" ring.
        layers.stops.forEach((m, i) => m.getElement()?.firstElementChild?.classList.toggle('is-here', data.stops[i].id === data.here));
        markSelected();
        map.invalidateSize();
    }
    if (road && road.at.length === data.stops.length) drawBuses();
    drawInfo();
    requestAnimationFrame(declutter);
}

function setUp(card) {
    if (card.dataset.routeMapReady) return;
    card.dataset.routeMapReady = '1';
    if (!usable()) {
        card.classList.add('is-fallback');
        return;
    }
    show(card);
}

document.addEventListener('click', (event) => {
    const pick = event.target.closest('[data-route-map-pick]');
    if (!pick) return;
    const from = document.querySelector('[data-tracker-form] #from');
    if (!from) return;
    from.value = pick.dataset.routeMapPick;
    from.dispatchEvent(new Event('change', { bubbles: true }));
    document.getElementById('trip')?.scrollIntoView({ behavior: calm() ? 'auto' : 'smooth', block: 'start' });
});

// The first section, and each fresh one the tracker swaps in.
document.querySelectorAll('.route-card').forEach(setUp);
new MutationObserver((records) => {
    for (const record of records) {
        for (const node of record.addedNodes) {
            if (node.nodeType !== 1) continue;
            (node.matches('.route-card') ? [node] : node.querySelectorAll('.route-card')).forEach(setUp);
        }
    }
}).observe(document.body, { childList: true, subtree: true });

window.addEventListener('resize', () => { if (map && holder?.isConnected) { map.invalidateSize(); declutter(); } });
