/*
 * "Along the route" as a railway-style map (Track a bus page).
 * - A thick red line on a Google-style map, a dot for each station, and a
 *   red tag for each bus. The map itself stays still (no dragging or
 *   zooming by hand); tapping a station or a bus tag glides in; "Full route"
 *   glides back out.
 * - The red line follows the saved road (fetched once by the admin);
 *   without it, straight lines join the stations.
 * - Buses sit where the route line puts them: at the last reported station,
 *   or part of the way to the next one (the same estimate as the line view).
 * - Home shows every bus on the road. Track a bus, once a stop is picked,
 *   shows only the next bus to that stop (with its ETA) and the stop as a
 *   blue dot, like a map app's "you are here".
 * - A plain, light map without place names, so the route stands out. Each
 *   stop gets a short horizontal line with its name: checkpoints to the left
 *   (a dot on the red line), waiting sheds to the right (a green square at
 *   the end of a dashed line), terminals named beside their ring. Names that
 *   would overlap get a longer line, or only the line if still crowded.
 * - Falls back to the plain line diagram (no map pictures) when the phone
 *   saves data, is offline, or the map cannot load.
 * - The bus section is replaced every 30 s (tracker.js); the same map moves
 *   into the new section and only its buses are redrawn.
 */

// Reduce motion, or Lite mode (slow phones): the route shows at once, no drawing in.
const calm = () => matchMedia('(prefers-reduced-motion: reduce)').matches || document.documentElement.classList.contains('lite');
const esc = (v) => String(v).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const BUS_ICON = '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="3" width="14" height="15" rx="3"/><path d="M5 11h14M8 21v-3M16 21v-3"/></svg>';

let L = null;           // Leaflet, loaded on first use
let loading = null;
let map = null;
let holder = null;      // the map's own element, moved into each new section
let tiles = null;       // current tile layers (map, and CARTO's names on top)
const tileState = { loaded: 0, errors: 0 };
let failed = false;     // the map could not load: show the line diagram
let data = null;        // the current section's JSON
let current = null;     // the section on screen now
let routeId = null;
let layers = null;      // { casing, line, stops: Marker[], chips: Marker[] }
let road = null;        // { points, cum, at: index of each station on the road }
let selected = null;    // checkpoint id
const roads = {};       // road line per url
let renderer = null;    // draws the red line (redrawn on every frame of a zoom)
let lastHere;           // the stop picked on the last section (Track a bus)
let me = null;          // where the phone says you are ("Use my location"); never sent anywhere
let meShown = false;    // the blue dot has been revealed for this position
let meLayers = null;    // { dot, ring }
let intro = null;       // the line drawing itself: { raf, seen }

function usable() {
    return !failed && navigator.onLine !== false && navigator.connection?.saveData !== true;
}

function fallBack() {
    failed = true;
    document.querySelectorAll('.route-card').forEach((c) => c.classList.add('is-fallback'));
}

// Phones: a thinner red line, so the small map isn't all line.
function weights() {
    const narrow = (holder?.offsetWidth || innerWidth) < 600;
    return narrow ? { line: 4, casing: 7, trip: 6 } : { line: 7, casing: 12, trip: 9 };
}

// The map is light in both themes, so the line stays deep Pabama red (dark mode's lighter red looks pale pink on it).
function brand() {
    return '#B00000';
}

async function loadLeaflet() {
    loading ??= Promise.all([import('leaflet'), import('leaflet/dist/leaflet.css')]).then(([mod]) => mod.default);
    L = await loading;
    return L;
}

/* Map key: which kinds of marks are hidden (remembered on this phone). */
const HIDE_KEY = 'route-map-hide';
function hiddenKinds() {
    try { return JSON.parse(localStorage.getItem(HIDE_KEY) || '[]'); } catch (e) { return []; }
}
/** A stop whose kind is hidden takes no room when names are placed. */
function kindHidden(btn) {
    if (!holder || btn.classList.contains('is-here')) return false;
    const k = btn.classList.contains('is-end') ? 'end' : btn.classList.contains('is-shed') ? 'shed' : 'stop';
    return holder.classList.contains(`hide-${k}`);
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

/* ---------- Map pictures: CARTO Voyager with its key, else OpenStreetMap ---------- */

// CARTO "light" without place names: our own stop names are the only names,
// so nothing fights with them.
function cartoUrl(style, key) {
    return `https://basemaps.cartocdn.com/rastertiles/${style}/{z}/{x}/{y}{r}.png?key=${encodeURIComponent(key)}`;
}

function setTiles() {
    tiles?.forEach((t) => t.remove());
    tileState.loaded = 0;
    tileState.errors = 0;
    // After CARTO refuses once, this page keeps to the OpenStreetMap pictures.
    const key = tileState.osm ? null : data.tiles?.key;
    const credit = '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors';
    if (key) {
        tiles = [
            L.tileLayer(cartoUrl('light_nolabels', key), { maxZoom: 18, attribution: `${credit}, © <a href="https://carto.com/attribution/">CARTO</a>` }),
        ];
    } else {
        tiles = [L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 18, attribution: credit })];
    }
    tiles.forEach((t) => {
        t.addTo(map);
        t.on('tileload', () => { tileState.loaded++; map.getContainer().closest('.route-map-slot')?.classList.add('is-ready'); });
        t.on('tileerror', () => {
            tileState.errors++;
            if (tileState.loaded || tileState.errors < 6) return;
            // CARTO refused the pictures (for example a web address its key doesn't
            // allow): try the OpenStreetMap pictures once before showing the plain line.
            if (key && !tileState.osm) {
                tileState.osm = true;
                setTiles();
                return;
            }
            fallBack();
        });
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

// Room on both sides for the stop names (checkpoints left, sheds right).
const FIT = { paddingTopLeft: [104, 30], paddingBottomRight: [96, 30] };

function drawInfo() {
    const box = current?.querySelector('[data-route-map-info]');
    if (!box) return;
    const stop = data.stops.find((s) => s.id === selected);
    if (!stop) {
        // Track a bus: one card for the next bus to your stop. Home: a short hint.
        if (data.mode === 'next') {
            const b = data.next;
            box.innerHTML = b
                ? `<div class="route-map-next"><div><p class="route-map-stop">${esc(data.t.next.replace(':bus', b.number))}</p>
                   <p class="muted text-sm">${esc(b.class)} · ${esc(data.t.seen.replace(':stop', b.seen).replace(':ago', b.ago))}</p></div>
                   <span class="route-map-eta num">${esc(b.eta)}</span></div>`
                : `<p class="muted text-sm">${esc(data.t.nobus)}</p>`;
        } else {
            box.innerHTML = `<p class="muted text-sm">${esc(data.t.tap)}</p>`;
        }
        return;
    }
    const here = data.buses.filter((b) => b.stop === stop.id);
    const list = data.mode === 'next' ? '' : (here.length
        ? `<ul class="route-map-buses">${here.map((b) => `<li><strong>${esc(b.label)}</strong><span class="muted">${esc(b.class)} · ${esc(b.ago)}</span></li>`).join('')}</ul>`
        : `<p class="muted text-sm mt-1">${esc(data.t.none)}</p>`);
    const from = document.querySelector('[data-tracker-form] #from');
    const canPick = from && stop.id !== data.here && [...from.options].some((o) => o.value === String(stop.id));
    box.innerHTML = `
        <p class="route-map-stop">${esc(stop.name)}${stop.id === data.here ? ` <span class="route-map-here">${esc(data.t.here)}</span>` : ''}</p>
        ${list}
        ${canPick ? `<button type="button" class="btn btn-secondary btn-sm mt-3" data-route-map-pick="${stop.id}">${esc(data.t.show)}</button>` : ''}`;
}

/** Stop names that overlap: a longer line first, then only the line. */
// Measured without transforms, so it also works while the names are still hidden for the intro.
function box(rib) {
    const name = rib.querySelector('.route-map-name');
    const btn = rib.parentElement;
    const at = btn.parentElement.getBoundingClientRect();
    const left = at.left + btn.offsetLeft + Number(btn.dataset.aside || 0) + rib.offsetLeft + name.offsetLeft;
    const top = at.top + btn.offsetTop + rib.offsetTop + name.offsetTop;
    return { left, top, right: left + name.offsetWidth, bottom: top + name.offsetHeight };
}

function declutterNames() {
    const kept = { left: [], right: [] };
    const hit = (a, b) => !(a.right + 3 < b.left || b.right + 3 < a.left || a.bottom + 1 < b.top || b.bottom + 1 < a.top);
    // Terminals always keep their names, then checkpoints, then waiting sheds.
    const rank = (rib) => (rib.classList.contains('is-end') ? 0 : rib.classList.contains('is-left') ? 1 : 2);
    const ribs = layers.stops.map((m) => m.getElement()?.querySelector('.route-map-rib')).filter((r) => r && !kindHidden(r.parentElement))
        .sort((a, b) => rank(a) - rank(b));
    ribs.forEach((rib) => {
        rib.classList.remove('is-long', 'is-quiet');
        const swapped = rib.parentElement.classList.contains('is-swap');
        const side = rib.classList.contains('is-left') !== swapped ? 'left' : 'right';
        if (rank(rib) === 0) {
            kept.right.push(box(rib));
            kept.left.push(box(rib));
            return;
        }
        if (kept[side].some((k) => hit(box(rib), k))) {
            rib.classList.add('is-long');
            if (kept[side].some((k) => hit(box(rib), k))) {
                rib.classList.remove('is-long');
                rib.classList.add('is-quiet');
                return;
            }
        }
        kept[side].push(box(rib));
    });
}

/*
 * A bus tag never covers a stop: the stop (its dot, line and name) slides
 * sideways on a longer line until it clears the tag, and slides back when the
 * bus leaves. Checkpoints and terminals slide left (a terminal's name flips to
 * the left too), sheds slide right; at the edge of the map, the other way.
 */
function stepAside() {
    const holderBox = map.getContainer().getBoundingClientRect();
    const tags = layers.chips.map((c) => c.getElement()?.firstElementChild)
        .filter((el) => el && !el.classList.contains('is-hidden') && !holder.classList.contains('hide-bus'))
        .map((el) => el.getBoundingClientRect());
    layers.stops.forEach((m) => {
        const btn = m.getElement()?.firstElementChild;
        const rib = btn?.querySelector('.route-map-rib');
        if (!btn || !rib) return;
        const at = m.getElement().getBoundingClientRect();
        const cx = at.left + at.width / 2;
        const cy = at.top + at.height / 2;
        const end = rib.classList.contains('is-end');
        const shed = rib.classList.contains('is-right');
        const w = rib.offsetWidth;
        // What the stop covers when it sits in its own spot.
        const span = shed ? [cx - 6, cx + 6 + w] : end ? [cx - 10, cx + 10 + w] : [cx - 10 - w, cx + 10];
        const covering = tags.filter((t) => t.bottom > cy - 10 && t.top < cy + 10 && t.right > span[0] && t.left < span[1]);
        let shift = 0;
        let swap = false;
        if (covering.length) {
            const leftNeed = Math.max(...covering.map((t) => cx - t.left + 12));
            const rightNeed = Math.max(...covering.map((t) => t.right + 12 - cx));
            // Room left over on each side once the dot and its name have moved that way.
            const roomLeft = cx - leftNeed - (shed ? 8 : w + 10) - (holderBox.left + 4);
            const roomRight = holderBox.right - 4 - (cx + rightNeed + (shed ? w + 8 : w + 10));
            // Its own side when the name fits there, else whichever side has more room.
            const fitsLeft = roomLeft >= 0 || (roomRight < 0 && roomLeft >= roomRight);
            const fitsRight = roomRight >= 0 || (roomLeft < 0 && roomRight > roomLeft);
            if (shed) {
                if (fitsRight || !fitsLeft) shift = rightNeed;
                else { shift = -leftNeed; swap = true; }
            } else if (fitsLeft || !fitsRight) {
                shift = -leftNeed;
            } else {
                shift = rightNeed;
                swap = !end;
            }
        }
        shift = Math.round(shift);
        btn.dataset.aside = String(shift);
        btn.style.setProperty('--aside', `${shift}px`);
        btn.style.setProperty('--aside-w', `${Math.max(0, Math.abs(shift) - (end ? 9 : 7))}px`);
        btn.classList.toggle('is-aside-l', shift < 0);
        btn.classList.toggle('is-aside-r', shift > 0);
        btn.classList.toggle('is-swap', swap);
    });
}

function declutter() {
    if (!layers) return;
    declutterChips();
    stepAside();
    declutterNames();
}

function declutterChips() {
    // Bus tags that overlap each other: keep the first, fade the rest until you zoom in.
    const kept = [];
    const hit = (a, b) => !(a.right + 2 < b.left || b.right + 2 < a.left || a.bottom + 2 < b.top || b.bottom + 2 < a.top);
    layers.chips.forEach((c) => {
        const el = c.getElement()?.firstElementChild;
        if (!el) return;
        el.classList.remove('is-hidden');
        const r = el.getBoundingClientRect();
        if (kept.some((k) => hit(r, k))) el.classList.add('is-hidden');
        else kept.push(r);
    });
}

/** With your own spot on the map, your stop is a blue ring instead of a blue dot. */
function markMine() {
    layers?.stops.forEach((m) => m.getElement()?.firstElementChild?.classList.toggle('has-me', !!me));
}

function markSelected() {
    layers.stops.forEach((m, i) => m.getElement()?.firstElementChild?.classList.toggle('is-selected', data.stops[i].id === selected));
    showFull();
}

/** "Full route" shows whenever part of the route is off screen. */
function showFull() {
    // Before the first fit the map has no view yet.
    if (!map || !holder || !data || !map._loaded) return;
    holder.querySelector('[data-route-map-full]').hidden = selected === null && map.getBounds().pad(0.05).contains(bounds());
}

/* ---------- Motion: the red line draws itself ---------- */

// From the first station to the last, then the stations pop up as the line
// reaches them and the bus tags land. Plays when the map first shows, when
// the direction changes and when a stop is picked; never on the 30-second
// refresh. Waits until the map is on screen. Reduced motion: no drawing.

// The first draw takes its time; a direction switch is quick, so it feels instant.
const DRAW_MS = 1500;
const SWITCH_MS = 600;
let drawMs = DRAW_MS;
const ease = (t) => (t < 0.5 ? 4 * t * t * t : 1 - (-2 * t + 2) ** 3 / 2);

function routePaths() {
    return [layers.casing, layers.line].map((l) => l.getElement()).filter(Boolean);
}

function stopIntro() {
    if (!intro) return;
    cancelAnimationFrame(intro.raf);
    intro.seen?.disconnect();
    intro = null;
    if (!layers) return;
    routePaths().forEach((p) => { p.style.visibility = ''; p.style.strokeDasharray = ''; p.style.strokeDashoffset = ''; });
    layers.stops.forEach((m) => m.getElement()?.firstElementChild?.classList.remove('is-waiting'));
    holder?.classList.remove('is-drawing');
}

/** Hide the line, the dots and the bus tags until they are drawn in. */
function hideRoute() {
    stopIntro();
    if (calm() || !layers) return false;
    intro = {};
    holder.classList.add('is-drawing');
    routePaths().forEach((p) => { p.style.visibility = 'hidden'; });
    layers.stops.forEach((m) => {
        const dot = m.getElement()?.firstElementChild;
        dot?.classList.remove('is-popping');
        dot?.classList.add('is-waiting');
    });
    return true;
}

/** Draw the route in once the map is on screen, then run `then`. */
function drawIn(then) {
    if (!hideRoute()) { then?.(); return; }
    const mine = intro;
    mine.seen = new IntersectionObserver((entries) => {
        if (!entries.some((e) => e.isIntersecting) || intro !== mine) return;
        mine.seen.disconnect();
        play(mine, then);
    }, { threshold: 0.4 });
    mine.seen.observe(holder);
}

function play(mine, then) {
    const paths = routePaths();
    const dots = layers.stops.map((m) => m.getElement()?.firstElementChild);
    const total = road.cum[road.cum.length - 1] || 1;
    const reach = data.stops.map((_, i) => road.cum[road.at[i]] / total);
    const start = performance.now();
    const frame = (now) => {
        if (intro !== mine) return;
        const t = Math.min(1, (now - start) / drawMs);
        const done = ease(t);
        // Measured every frame: the line's length on screen changes if the map zooms meanwhile.
        paths.forEach((p) => {
            const len = p.getTotalLength();
            p.style.strokeDasharray = `${len} ${len}`;
            p.style.strokeDashoffset = String(len * (1 - done));
            p.style.visibility = '';
        });
        dots.forEach((dot, i) => {
            if (dot?.classList.contains('is-waiting') && done >= reach[i] - 0.005) {
                dot.classList.remove('is-waiting');
                dot.classList.add('is-popping');
            }
        });
        if (t < 1) {
            mine.raf = requestAnimationFrame(frame);
            return;
        }
        stopIntro();
        // The bus tags land one after another.
        holder.classList.add('is-landing');
        setTimeout(() => holder.classList.remove('is-landing'), 900);
        then?.();
    };
    mine.raf = requestAnimationFrame(frame);
}

/* ---------- You are here ("Use my location") ---------- */

// Called by the tracker when the phone has found you. Your exact spot stays
// on the phone: only the stop goes to the server. The map shows you as a
// blue dot (a soft circle shows how sure the phone is), and your stop
// becomes a blue ring.
export function showMe(point) {
    me = point && Number.isFinite(point.lat) ? point : null;
    meShown = false;
}

function placeMe(hidden) {
    if (!me || !map || !L) return;
    const acc = Math.min(me.acc || 0, 1500);
    if (!meLayers) {
        const icon = L.divIcon({ className: '', iconSize: [22, 22], iconAnchor: [11, 11], html: '<span class="route-map-me"><span></span></span>' });
        meLayers = {
            ring: L.circle([me.lat, me.lng], { renderer, radius: acc, stroke: false, fillColor: '#1A73E8', fillOpacity: 0.12, interactive: false }).addTo(map),
            dot: L.marker([me.lat, me.lng], { icon, keyboard: false, interactive: false, zIndexOffset: 500 }).addTo(map),
        };
    } else {
        meLayers.ring.setLatLng([me.lat, me.lng]).setRadius(acc);
        meLayers.dot.setLatLng([me.lat, me.lng]);
    }
    meLayers.dot.getElement()?.firstElementChild?.classList.toggle('is-waiting', !!hidden);
    meLayers.ring.getElement()?.classList.toggle('is-waiting', !!hidden);
    meLayers.ring.getElement()?.classList.add('route-map-accuracy');
}

function revealMe() {
    if (!meLayers) return;
    const dot = meLayers.dot.getElement()?.firstElementChild;
    meLayers.ring.getElement()?.classList.remove('is-waiting');
    if (!dot) return;
    dot.classList.remove('is-waiting', 'is-found');
    void dot.offsetWidth;
    dot.classList.add('is-found');
    meShown = true;
}

/** Track a bus: after the line is drawn, glide in to your stop and the next bus (and you). */
/* ---------- Your trip: the part of the road you'll ride, drawn on top ---------- */
function drawTrip() {
    if (!layers || !map) return;
    layers.trip.forEach((l) => l.remove());
    layers.trip = [];
    const a = data.stops.findIndex((x) => x.id === data.here);
    const b = data.stops.findIndex((x) => x.id === data.to);
    holder?.classList.toggle('has-trip', a >= 0 && b >= 0 && !!road);
    if (a < 0 || b < 0 || !road) return;
    const seg = road.points.slice(road.at[Math.min(a, b)], road.at[Math.max(a, b)] + 1);
    if (seg.length < 2) return;
    layers.trip = [
        L.polyline(seg, { renderer, className: 'route-map-trip', weight: weights().trip, interactive: false, lineJoin: 'round' }).addTo(map),
    ];
    // Stops on the trip stay strong; the rest fade back.
    layers.stops.forEach((m, i) => m.getElement()?.firstElementChild?.classList.toggle('is-off-trip', i < Math.min(a, b) || i > Math.max(a, b)));
}

function focusTrip() {
    if (data.mode !== 'next' || !data.here) return;
    const stop = data.stops.find((s) => s.id === data.here);
    if (!stop) return;
    const spots = [[stop.lat, stop.lng]];
    const goal = data.stops.find((s) => s.id === data.to);
    if (goal) {
        // Your whole trip in view: both ends and the road between them.
        spots.push([goal.lat, goal.lng]);
        const a = data.stops.indexOf(stop);
        const b = data.stops.indexOf(goal);
        if (road) road.points.slice(road.at[Math.min(a, b)], road.at[Math.max(a, b)] + 1).forEach((p) => spots.push(p));
    } else if (data.buses[0] && road) {
        spots.push(pointAt(data.buses[0].at));
    }
    const reveal = me && !meShown;
    if (me) {
        spots.push([me.lat, me.lng]);
        placeMe(reveal);
    }
    // More room at the top: the next-bus tag stands above the line like a pin.
    const fit = { paddingTopLeft: [40, 84], paddingBottomRight: [40, 40], maxZoom: goal ? 12 : 13 };
    const target = L.latLngBounds(spots);
    if (calm()) {
        map.fitBounds(target, fit);
        if (reveal) revealMe();
        return;
    }
    map.flyToBounds(target, { ...fit, duration: 1.3, easeLinearity: 0.2 });
    map.once('moveend', () => {
        if (reveal) revealMe();
        const dot = layers.stops.find((m, i) => data.stops[i].id === data.here)?.getElement()?.firstElementChild;
        if (!dot) return;
        dot.classList.remove('is-pulsing');
        void dot.offsetWidth;
        dot.classList.add('is-pulsing');
        setTimeout(() => dot.classList.remove('is-pulsing'), 2600);
    });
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
    [...groups.values()].forEach((group, n) => {
        const one = group.length === 1;
        const text = one ? group[0].number : `×${group.length}`;
        const eta = one && group[0].eta ? `<em>${esc(group[0].eta)}</em>` : '';
        const stopId = group[0].stop;
        const icon = L.divIcon({ className: '', iconSize: [0, 0], iconAnchor: [0, 0], html: `<button type="button" class="route-map-chip${data.mode === 'next' ? ' is-next' : ''}" style="--i: ${n}" aria-label="${esc(group.map((b) => b.label).join(', '))}">${BUS_ICON}<span>${esc(text)}</span>${eta}</button>` });
        layers.chips.push(L.marker(pointAt(group[0].at), { icon, zIndexOffset: 1000, keyboard: false }).addTo(map).on('click', () => select(stopId)));
    });
}

function drawRoute() {
    stopIntro();
    layers?.casing.remove();
    layers?.line.remove();
    layers?.stops.forEach((m) => m.remove());
    layers?.chips.forEach((c) => c.remove());
    layers?.trip?.forEach((l) => l.remove());
    selected = null;
    buildRoad([]);
    const w = weights();
    const casing = L.polyline(road.points, { renderer, className: 'route-map-casing', weight: w.casing, opacity: 1, interactive: false }).addTo(map);
    const line = L.polyline(road.points, { renderer, className: 'route-map-line', color: brand(), weight: w.line, opacity: 1, interactive: false, lineJoin: 'round' }).addTo(map);
    const last = data.stops.length - 1;
    const stops = data.stops.map((stop, i) => {
        const end = i === 0 || i === last;
        // The name on a short horizontal line: sheds right, checkpoints left, terminals beside the ring.
        const side = stop.shed ? 'is-right' : (end ? 'is-end' : 'is-left');
        const name = stop.shed ? stop.name.replace(/\s+waiting shed$/i, '') : stop.name;
        const rib = `<span class="route-map-con" aria-hidden="true"></span><span class="route-map-rib ${side}" aria-hidden="true"><i></i><b></b><span class="route-map-name">${esc(name)}</span></span>`;
        const icon = L.divIcon({ className: '', iconSize: [16, 16], iconAnchor: [8, 8], html: `<button type="button" class="route-map-stop-dot${end ? ' is-end' : ''}${stop.shed ? ' is-shed' : ''}${stop.id === data.here ? ' is-here' : ''}" aria-label="${esc(stop.name)}">${rib}</button>` });
        return L.marker([stop.lat, stop.lng], { icon, keyboard: false, title: stop.name }).addTo(map)
            .on('click', () => select(stop.id));
    });
    layers = { casing, line, stops, chips: [], trip: [] };
    markSelected();
    markMine();
    map.invalidateSize();
    map.fitBounds(bounds(), FIT);
    // Hidden until the road arrives, then drawn from the first station.
    hideRoute();

    const url = data.road;
    roadFor(url).then((points) => {
        if (layers?.line !== line) return; // another direction was picked meanwhile
        if (points.length >= 2) {
            buildRoad(points);
            casing.setLatLngs(points);
            line.setLatLngs(points);
            drawBuses();
            requestAnimationFrame(declutter);
        }
        drawTrip(); // on the saved road, or on the straight lines between stops
        drawIn(focusTrip);
        // Fetch the other direction's road while idle, so switching is instant.
        (window.requestIdleCallback || ((f) => setTimeout(f, 800)))(() => (data.roads || []).forEach(roadFor));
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
        // Map key: what each mark means (same marks as on the map).
        // Each entry also hides or shows its marks on the map (remembered on this phone).
        const shown = (k) => !hiddenKinds().includes(k);
        const entry = (k, mark, label) => `<li><button type="button" class="route-map-key-btn" data-route-map-kind="${k}" aria-pressed="${shown(k)}">${mark}${esc(label)}</button></li>`;
        const key = [['end', 'is-end', data.t.lTerminal], ['stop', 'is-stop', data.t.lStop], ['shed', 'is-shed', data.t.lShed]]
            .map(([k, cls, label]) => entry(k, `<span class="route-map-key-mark ${cls}" aria-hidden="true"><i></i><b></b></span>`, label)).join('')
            + entry('bus', `<span class="route-map-key-bus" aria-hidden="true">${BUS_ICON}</span>`, data.t.lBus);
        holder.innerHTML = `<div class="route-map-canvas"></div><button type="button" class="route-map-full" data-route-map-full hidden>← ${esc(data.t.full)}</button>`
            + `<ul class="route-map-key" aria-label="${esc(data.t.legend)}">${key}</ul>`;
        slot.append(holder);
        hiddenKinds().forEach((k) => holder.classList.add(`hide-${k}`));
        holder.querySelector('.route-map-key').addEventListener('click', (e) => {
            const btn = e.target.closest('[data-route-map-kind]');
            if (!btn) return;
            const k = btn.dataset.routeMapKind;
            const show = btn.getAttribute('aria-pressed') !== 'true';
            btn.setAttribute('aria-pressed', String(show));
            holder.classList.toggle(`hide-${k}`, !show);
            const kinds = hiddenKinds().filter((x) => x !== k).concat(show ? [] : [k]);
            try { localStorage.setItem(HIDE_KEY, JSON.stringify(kinds)); } catch (err) { /* private mode */ }
            declutter();
        });
        // A still picture: no dragging, pinching or zoom buttons, so it never
        // gets in the way of scrolling the page. Tapping a stop or a bus tag
        // still glides in, and "Full route" glides back out.
        map = L.map(holder.firstElementChild, {
            dragging: false, touchZoom: false, scrollWheelZoom: false, doubleClickZoom: false,
            boxZoom: false, keyboard: false, zoomControl: false, zoomSnap: 0.25, minZoom: 6, maxZoom: 17,
        });
        map.attributionControl.setPrefix(false);
        setTiles();
        // While the map glides or a pinch zooms, Leaflet only stretches the
        // line's picture and redraws it at the end, so the red line swells and
        // then shrinks. Redraw it on every frame instead: it keeps its width.
        renderer = L.svg({ padding: 0.3 });
        map.on('zoom', () => {
            if (!map._animatingZoom && typeof renderer._reset === 'function' && renderer._map) renderer._reset();
        });
        map.on('zoomend moveend', () => { declutter(); showFull(); });
        holder.querySelector('[data-route-map-full]').addEventListener('click', full);
    } else if (holder.parentElement !== slot) {
        slot.append(holder);
    }

    const newRoute = routeId !== data.route;
    drawMs = newRoute && routeId !== null ? SWITCH_MS : DRAW_MS;
    const picked = !newRoute && data.here && data.here !== lastHere;
    routeId = data.route;
    lastHere = data.here;
    if (newRoute) {
        drawRoute();
    } else {
        if (picked || (selected && !data.stops.some((s) => s.id === selected))) selected = null;
        // Stations keep their markers; refresh the "you are here" ring.
        layers.stops.forEach((m, i) => m.getElement()?.firstElementChild?.classList.toggle('is-here', data.stops[i].id === data.here));
        markMine();
        markSelected();
        drawTrip();
        map.invalidateSize();
    }
    if (road && road.at.length === data.stops.length) drawBuses();
    if (picked) {
        // A stop was picked: the whole route again, the line draws itself,
        // then the map glides in to your stop and the next bus.
        map.stop();
        map.fitBounds(bounds(), { ...FIT, animate: false });
        drawIn(focusTrip);
    } else if (!newRoute && me && !meShown && data.mode === 'next') {
        // "Use my location" found the stop that was already picked: just show you.
        focusTrip();
    }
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
    // The map (Leaflet and its pictures) loads only when it is about to come
    // on screen, so the top of the page is ready sooner. Once loaded, fresh
    // sections get it at once.
    // Folded away (Home on a phone): load nothing until it is opened.
    const fold = card.querySelector('[data-route-map]')?.closest('details:not([open])');
    if (fold) {
        fold.addEventListener('toggle', () => { if (fold.open) show(card); }, { once: true });
        return;
    }
    if (L || !('IntersectionObserver' in window)) {
        show(card);
        return;
    }
    const near = new IntersectionObserver((entries) => {
        if (!entries.some((e) => e.isIntersecting)) return;
        near.disconnect();
        show(card);
    }, { rootMargin: '1200px 0px' }); // starts early, so it's ready by the time you scroll to it
    near.observe(card);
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
