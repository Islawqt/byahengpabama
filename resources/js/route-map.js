/*
 * "Along the route" as a map (Track a bus page).
 * - Line view is the default; the map (and its pictures, which use mobile
 *   data) loads only when the passenger picks Map. The choice is remembered.
 * - The map cannot be dragged or zoomed by hand: tapping a stop, or a red bus
 *   tag, glides in to that stop; "Full route" glides back out.
 * - The red road line is the saved road (fetched once by the admin); without
 *   it, straight lines join the stops.
 * - Bus tags sit to the LEFT of their stop, km labels to the RIGHT; a km label
 *   that would overlap another label or a bus tag fades out.
 * - The bus section is replaced every 30 s (tracker.js); the same map moves
 *   into the new section and only its buses are redrawn.
 */

const KEY = 'bp-route-view';
const calm = () => matchMedia('(prefers-reduced-motion: reduce)').matches;
const esc = (v) => String(v).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

let L = null;           // Leaflet, loaded on first use
let map = null;
let holder = null;      // the map's own element, moved into each new section
let data = null;        // the current section's JSON
let routeId = null;
let layers = null;      // { line, stops: Marker[], chips: Marker[] }
let selected = null;    // checkpoint id
let roads = {};         // road line per route url
let loading = null;
let current = null;    // the section on screen now (replaced every update)

function remembered() {
    try { return localStorage.getItem(KEY) === 'map' ? 'map' : 'line'; } catch (e) { return 'line'; }
}
function remember(mode) {
    try { localStorage.setItem(KEY, mode); } catch (e) { /* private window */ }
}

function brand() {
    return getComputedStyle(document.documentElement).getPropertyValue('--brand').trim() || '#B00000';
}

async function loadLeaflet() {
    if (L) return L;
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

function bounds() {
    return L.latLngBounds(data.stops.map((s) => [s.lat, s.lng])).pad(0.12);
}

function busesAt(id) {
    return data.buses.filter((b) => b.stop === id);
}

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
    const here = busesAt(stop.id);
    const list = here.length
        ? `<ul class="route-map-buses">${here.map((b) => `<li><strong>${esc(b.label)}</strong><span class="muted">${esc(b.class)} · ${esc(b.ago)}</span></li>`).join('')}</ul>`
        : `<p class="muted text-sm">${esc(data.t.none)}</p>`;
    const form = document.querySelector('[data-tracker-form] #from');
    const canPick = form && stop.id !== data.here && [...form.options].some((o) => o.value === String(stop.id));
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
    const rank = (i) => (data.stops[i].id === selected ? 0 : (i === 0 || i === last ? 1 : 2));
    data.stops.map((_, i) => i).sort((a, b) => rank(a) - rank(b) || a - b).forEach((i) => {
        const el = layers.stops[i].getTooltip()?.getElement();
        if (!el) return;
        el.classList.remove('is-hidden');
        const r = el.getBoundingClientRect();
        if (taken.some((t) => hit(r, t))) el.classList.add('is-hidden');
        else taken.push(r);
    });
}

function select(id) {
    selected = id;
    const stop = data.stops.find((s) => s.id === id);
    layers.stops.forEach((m, i) => m.getElement()?.firstElementChild?.classList.toggle('is-selected', data.stops[i].id === id));
    holder.querySelector('[data-route-map-full]').hidden = false;
    if (calm()) map.setView([stop.lat, stop.lng], 13);
    else map.flyTo([stop.lat, stop.lng], 13, { duration: 1.4, easeLinearity: 0.2 });
    drawInfo();
}

function full() {
    selected = null;
    layers.stops.forEach((m) => m.getElement()?.firstElementChild?.classList.remove('is-selected'));
    holder.querySelector('[data-route-map-full]').hidden = true;
    if (calm()) map.fitBounds(bounds());
    else map.flyToBounds(bounds(), { duration: 1.2 });
    drawInfo();
}

function drawBuses() {
    layers.chips.forEach((c) => c.remove());
    layers.chips = [];
    data.stops.forEach((stop) => {
        const here = busesAt(stop.id);
        if (!here.length) return;
        const text = here.length === 1 ? here[0].number : `×${here.length}`;
        const icon = L.divIcon({ className: '', iconSize: [0, 0], iconAnchor: [0, 0], html: `<button type="button" class="route-map-chip" aria-label="${esc(here.map((b) => b.label).join(', '))}"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="3" width="14" height="15" rx="3"/><path d="M5 11h14M8 21v-3M16 21v-3"/></svg><span>${esc(text)}</span></button>` });
        layers.chips.push(L.marker([stop.lat, stop.lng], { icon, zIndexOffset: 1000, keyboard: false }).addTo(map).on('click', () => select(stop.id)));
    });
}

async function draw(newRoute) {
    if (newRoute) {
        layers?.line.remove();
        layers?.casing.remove();
        layers?.stops.forEach((m) => m.remove());
        selected = null;
        const color = brand();
        const straight = data.stops.map((s) => [s.lat, s.lng]);
        const casing = L.polyline(straight, { color: '#FFFFFF', weight: 9, opacity: 0.9, interactive: false }).addTo(map);
        const line = L.polyline(straight, { color, weight: 5, opacity: 0.95, interactive: false }).addTo(map);
        const stops = data.stops.map((stop) => {
            const icon = L.divIcon({ className: '', iconSize: [18, 18], iconAnchor: [9, 9], html: `<button type="button" class="route-map-stop-dot${stop.id === data.here ? ' is-here' : ''}" aria-label="${esc(stop.name)}"></button>` });
            const km = Math.round(Math.abs(stop.km - data.stops[0].km));
            return L.marker([stop.lat, stop.lng], { icon, keyboard: false }).addTo(map)
                .bindTooltip(`${km} km`, { permanent: true, direction: 'right', offset: [10, 0], className: 'route-map-km', interactive: false })
                .on('click', () => select(stop.id));
        });
        layers = { casing, line, stops, chips: layers?.chips || [] };
        holder.querySelector('[data-route-map-full]').hidden = true;
        map.invalidateSize();
        map.fitBounds(bounds());
        const url = data.road;
        roadFor(url).then((points) => {
            if (data.road !== url || points.length < 2) return;
            casing.setLatLngs(points);
            line.setLatLngs(points);
        });
    }
    drawBuses();
    drawInfo();
    requestAnimationFrame(declutter);
}

async function show(card) {
    const slot = card.querySelector('[data-route-map]');
    const json = card.querySelector('[data-route-map-data]');
    if (!slot || !json) return;
    data = JSON.parse(json.textContent);
    current = card;
    if (data.stops.length < 2) {
        slot.innerHTML = `<p class="route-map-note">${esc(data.t.nopins)}</p>`;
        card.querySelector('[data-route-map-info]').innerHTML = '';
        return;
    }
    try {
        await loadLeaflet();
    } catch (e) {
        slot.innerHTML = `<p class="route-map-note">${esc(data.t.failed)}</p>`;
        return;
    }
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
        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 18,
            attribution: '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
        }).addTo(map);
        map.on('zoomend moveend', declutter);
    } else if (holder.parentElement !== slot) {
        slot.append(holder);
    }
    holder.querySelector('[data-route-map-full]').onclick = () => full();
    const newRoute = routeId !== data.route;
    routeId = data.route;
    // A new section: keep the zoomed-in stop if it is still on the route.
    if (!newRoute && selected && !data.stops.some((s) => s.id === selected)) selected = null;
    map.invalidateSize();
    await draw(newRoute);
    if (!newRoute && selected) {
        layers.stops.forEach((m, i) => m.getElement()?.firstElementChild?.classList.toggle('is-selected', data.stops[i].id === selected));
        holder.querySelector('[data-route-map-full]').hidden = false;
    }
}

function setUp(card) {
    if (card.dataset.routeMapReady) return;
    card.dataset.routeMapReady = '1';
    const mode = remembered();
    const input = card.querySelector(`[data-route-view][value="${mode}"]`);
    if (input) input.checked = true;
    if (mode === 'map') show(card);
}

document.addEventListener('change', (event) => {
    const input = event.target.closest('[data-route-view]');
    if (!input) return;
    remember(input.value);
    if (input.value === 'map') show(input.closest('.route-card'));
});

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
