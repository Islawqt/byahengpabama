/*
 * Landing page: a Pabama bus drives the route behind the page as you scroll.
 *
 * The road is the route's real shape (the same saved road line the map
 * draws), stretched to the page from below the hero to the bottom. The bus
 * stays near the middle of the screen; the road behind it turns red, and each
 * stop turns red as it passes. Cards stay solid; only the card the bus is
 * under turns see-through ("cloud") so the bus shows through it.
 *
 * Decorative only: aria-hidden, no clicks. "Reduce motion": road and stops,
 * no bus. Dark mode: headlights, tail lights, lit stops.
 */

const NS = 'http://www.w3.org/2000/svg';
const holder = document.querySelector('[data-route-map-data]');
const main = document.getElementById('main');
// The road starts below the hero: under the Track a bus button or the route strip,
// whichever is lower (computers put the button beside the bus, above the strip).
// Dec 2026 layout: under the search card ([data-road-start]).
const startEls = [...document.querySelectorAll('.stage-hero .stage-actions, .stage-hero .hero-strip, [data-road-start]')];
const start = startEls[0] || document.querySelector('.stage-hero');
const startBottom = () => Math.max(...(startEls.length ? startEls : [start]).map((e) => e.getBoundingClientRect().bottom));

const calm = matchMedia('(prefers-reduced-motion: reduce)').matches;

// Lite mode (little memory, Data Saver, or a phone that lagged): no road at all.
const lite = () => document.documentElement.classList.contains('lite');

if (holder && main && start && !lite()) {
    let data = null;
    try { data = JSON.parse(holder.textContent); } catch (e) { data = null; }
    if (data?.stops?.length >= 2) boot(data);
}

function el(name, attrs = {}, parent = null) {
    const node = document.createElementNS(NS, name);
    for (const [k, v] of Object.entries(attrs)) node.setAttribute(k, v);
    parent?.append(node);
    return node;
}

async function roadPoints(data) {
    try {
        const response = await fetch(data.road, { credentials: 'same-origin' });
        const points = response.ok ? ((await response.json()).points || []) : [];
        if (points.length >= 2) return points;
    } catch (e) {
        // falls back to the stops
    }
    return data.stops.map((s) => [s.lat, s.lng]);
}

async function boot(data) {
    const latlng = await roadPoints(data);

    const layer = document.createElement('div');
    layer.className = 'scroll-road';
    layer.setAttribute('aria-hidden', 'true');
    main.classList.add('has-road');
    main.prepend(layer);

    const svg = el('svg', { class: 'sr-svg', focusable: 'false' }, layer);
    const defs = el('defs', {}, svg);
    defs.innerHTML = `
        <radialGradient id="sr-glow"><stop offset="0" stop-color="#FFE6A0" stop-opacity=".5"/><stop offset="1" stop-color="#FFE6A0" stop-opacity="0"/></radialGradient>
        <linearGradient id="sr-beam-b" x1="0" y1="1" x2="0" y2="0"><stop offset="0" stop-color="#FFF3C4" stop-opacity=".65"/><stop offset="1" stop-color="#FFF3C4" stop-opacity="0"/></linearGradient>
        <linearGradient id="sr-beam" x1="0" y1="1" x2="0" y2="0"><stop offset="0" stop-color="#FFF3C4" stop-opacity=".65"/><stop offset="1" stop-color="#FFF3C4" stop-opacity="0"/></linearGradient>`;
    const scenery = el('g', {}, svg);
    const verge = el('path', { class: 'sr-verge' }, svg);
    const road = el('path', { class: 'sr-road' }, svg);
    const done = el('path', { class: 'sr-done' }, svg);
    const lane = el('path', { class: 'sr-lane' }, svg);
    const glows = el('g', {}, svg);
    const stopsG = el('g', {}, svg);
    // The bus is its own small layer on top of the road picture: moving it
    // never makes the phone redraw the whole (page-tall) road.
    const bus = document.createElement('div');
    bus.className = 'sr-bus';
    layer.append(bus);
    bus.innerHTML = `<svg viewBox="-38 -110 76 190" width="76" height="190" focusable="false"><g transform="translate(-14,-38)">
        <path class="sr-beam" d="M4 2 L-14 -70 L42 -70 L24 2 Z" fill="url(#sr-beam-b)"/>
        <rect width="28" height="76" rx="7" fill="#B00000"/>
        <rect x="3" y="3" width="22" height="9" rx="3" fill="#2E3A44"/>
        <rect x="3" y="15" width="22" height="52" rx="4" fill="#FFFFFF"/>
        <rect x="8" y="27" width="12" height="16" rx="2" fill="#D9D6CF"/>
        <rect x="9.5" y="29" width="9" height="12" rx="1.5" fill="#BDBAB2"/>
        <rect x="3" y="50" width="22" height="3" fill="#B00000"/>
        <rect class="sr-tail" x="3" y="71" width="5" height="3" rx="1"/>
        <rect class="sr-tail" x="20" y="71" width="5" height="3" rx="1"/>
        <circle cx="6" cy="2.8" r="1.5" fill="#FFE08A"/><circle cx="22" cy="2.8" r="1.5" fill="#FFE08A"/>
    </g></svg>`;
    bus.querySelector('svg').prepend(defs.cloneNode(true));
    // Phones that ask for less motion, save data, or have little memory: road
    // and stops only, no moving bus.
    const light = calm || document.documentElement.classList.contains('lite');
    if (light) bus.style.display = 'none';

    let L = 0;
    let samples = []; // {y, len} along the road, y never going back
    let pointAt = () => ({ x: 0, y: 0 });
    let top = 0;
    let bottom = 0;
    let stops = [];
    let clouds = [];

    function build() {
        const W = main.clientWidth;
        const mainTop = main.getBoundingClientRect().top + scrollY;
        const H = main.offsetHeight;
        const vh = innerHeight;
        const maxScroll = document.documentElement.scrollHeight - vh;
        top = startBottom() + scrollY - mainTop + 24;
        // The end must be reachable: the bus sits ~60% down the screen.
        bottom = Math.min(H - 40, maxScroll + vh * 0.6 - mainTop);
        if (bottom - top < 300) { layer.hidden = true; return; }
        layer.hidden = false;

        svg.setAttribute('viewBox', `0 0 ${W} ${H}`);
        svg.setAttribute('width', W);
        svg.setAttribute('height', H);

        // Wide screens: keep the road to the middle column so it stays a road, not a scribble.
        const span = Math.min(W - 68, 760);
        const left = (W - span) / 2;
        const lats = latlng.map((p) => p[0]);
        const lngs = latlng.map((p) => p[1]);
        const la0 = Math.max(...lats); const la1 = Math.min(...lats);
        const lo0 = Math.min(...lngs); const lo1 = Math.max(...lngs);
        const pts = [];
        for (const [a, b] of latlng) {
            const p = [left + ((b - lo0) / ((lo1 - lo0) || 1)) * span, top + ((la0 - a) / ((la0 - la1) || 1)) * (bottom - top)];
            const last = pts[pts.length - 1];
            if (!last || Math.hypot(p[0] - last[0], p[1] - last[1]) > 14) pts.push(p);
        }
        // Smooth corners (Catmull-Rom → Bézier), so it reads like a road. The
        // curves are also flattened here into short straight pieces, so finding
        // a spot on the road is plain arithmetic: asking the browser to measure
        // a long SVG path thousands of times froze slow phones for seconds.
        let d = `M ${pts[0][0]} ${pts[0][1]}`;
        const flat = [pts[0]];
        for (let i = 0; i < pts.length - 1; i++) {
            const p0 = pts[i - 1] || pts[i]; const p1 = pts[i]; const p2 = pts[i + 1]; const p3 = pts[i + 2] || p2;
            const c1 = [p1[0] + (p2[0] - p0[0]) / 6, p1[1] + (p2[1] - p0[1]) / 6];
            const c2 = [p2[0] - (p3[0] - p1[0]) / 6, p2[1] - (p3[1] - p1[1]) / 6];
            d += ` C ${c1[0]} ${c1[1]}, ${c2[0]} ${c2[1]}, ${p2[0]} ${p2[1]}`;
            for (let k = 1; k <= 8; k++) {
                const t = k / 8; const u = 1 - t;
                flat.push([
                    u * u * u * p1[0] + 3 * u * u * t * c1[0] + 3 * u * t * t * c2[0] + t * t * t * p2[0],
                    u * u * u * p1[1] + 3 * u * u * t * c1[1] + 3 * u * t * t * c2[1] + t * t * t * p2[1],
                ]);
            }
        }
        const cum = [0];
        for (let i = 1; i < flat.length; i++) cum.push(cum[i - 1] + Math.hypot(flat[i][0] - flat[i - 1][0], flat[i][1] - flat[i - 1][1]));
        L = cum[cum.length - 1];
        pointAt = (len) => {
            const l = Math.max(0, Math.min(L, len));
            let lo = 0; let hi = cum.length - 1;
            while (lo < hi - 1) { const mid = (lo + hi) >> 1; if (cum[mid] <= l) lo = mid; else hi = mid; }
            const f = (l - cum[lo]) / ((cum[hi] - cum[lo]) || 1);
            return { x: flat[lo][0] + (flat[hi][0] - flat[lo][0]) * f, y: flat[lo][1] + (flat[hi][1] - flat[lo][1]) * f };
        };
        [verge, road, done, lane].forEach((p) => p.setAttribute('d', d));
        done.style.strokeDasharray = L;
        done.setAttribute('pathLength', L); // so the red part matches our own measure

        // One table, made once: where the bus is and which way it faces at
        // every 4 px of road. Scrolling then only looks things up.
        samples = [];
        let maxY = -Infinity;
        let prev = pointAt(0);
        for (let len = 0; len <= L + 4; len += 4) {
            const at = Math.min(len, L);
            const p = pointAt(at);
            const q = pointAt(at + 4);
            const dx = q.x - p.x || p.x - prev.x; const dy = q.y - p.y || p.y - prev.y;
            maxY = Math.max(maxY, p.y);
            samples.push({ y: maxY, len: at, x: p.x, py: p.y, a: Math.atan2(dy, dx) * 180 / Math.PI + 90 });
            prev = p;
        }

        // Stops: by km along the road, names toward the middle of the screen.
        const km = data.stops.map((s) => s.km);
        const kmEnd = Math.max(...km) || 1;
        stopsG.replaceChildren();
        glows.replaceChildren();
        // The cards on the page, in the road's coordinates. A stop name never sits
        // half under a card's edge ("Mala…"): it moves to the other side of its
        // dot, or, with a card on both sides, shows only the dot.
        const mainLeft0 = main.getBoundingClientRect().left;
        const boxes = [...main.querySelectorAll('.card, .quick-tile, .news-card, .section-header')].map((c) => {
            const r = c.getBoundingClientRect();
            return { x: r.left - mainLeft0, y: r.top + scrollY - mainTop, w: r.width, h: r.height };
        });
        const covered = (x, y, w, h) => boxes.some((b) => x < b.x + b.w && x + w > b.x && y < b.y + b.h && y + h > b.y);
        stops = data.stops.map((s, i) => {
            const len = (s.km / kmEnd) * L;
            const p = pointAt(len);
            const name = s.shed ? '' : s.name;
            const width = name.length * 6.6 + 8; // 11px bold, roughly
            const box = (side) => [side > 0 ? p.x + 12 : p.x - 12 - width, p.y - 10, width, 18];
            let side = p.x < W / 2 ? 1 : -1;
            if (name && covered(...box(side))) side = -side;
            const hidden = !name || covered(...box(side));
            const g = el('g', { class: 'sr-stop' }, stopsG);
            el('circle', { cx: p.x, cy: p.y, r: 7 }, g);
            const t = el('text', { x: p.x + side * 16, y: p.y + 4, 'text-anchor': side > 0 ? 'start' : 'end' }, g);
            // Sheds get a dot only: fewer names behind the page text.
            t.textContent = hidden ? '' : name;
            el('circle', { class: 'sr-glow', cx: p.x + side * 22, cy: p.y - 12, r: i === 0 || i === data.stops.length - 1 ? 34 : 26 }, glows);
            return { len, g, on: null };
        });

        // A little roadside life: trees and houses, the same every visit.
        let seed = 7;
        const rnd = () => (seed = (seed * 16807) % 2147483647) / 2147483647;
        let out = '';
        const count = Math.round((bottom - top) / 120);
        for (let k = 0; k < count; k++) {
            const at = rnd() * L;
            const p = pointAt(at);
            const q = pointAt(Math.min(L, at + 2));
            const nx = -(q.y - p.y); const ny = q.x - p.x; const n = Math.hypot(nx, ny) || 1;
            const s = rnd() < 0.5 ? -1 : 1; const off = 34 + rnd() * 18;
            const x = p.x + (nx / n) * off * s; const y = p.y + (ny / n) * off * s;
            if (x < 8 || x > W - 8) continue;
            if (rnd() < 0.2) out += `<rect class="sr-house" x="${x - 7}" y="${y - 5}" width="14" height="11" rx="2"/>`;
            else out += `<circle class="sr-tree2" cx="${x + 2}" cy="${y + 2}" r="${7 + rnd() * 3}"/><circle class="sr-tree" cx="${x}" cy="${y}" r="${6 + rnd() * 3}"/>`;
        }
        // The river between the 3rd and 4th stops from the end (Valencia–Maramag).
        if (stops.length >= 5) {
            const a = stops[stops.length - 4].len; const b = stops[stops.length - 3].len;
            const rv = pointAt((a + b) / 2);
            out = `<path class="sr-river" d="M -10 ${rv.y - 40} C ${W * 0.3} ${rv.y - 10}, ${W * 0.6} ${rv.y + 30}, ${W + 10} ${rv.y + 10}"/>` + out;
        }
        scenery.innerHTML = out;

        // Cards that go cloudy, in the road's coordinates.
        const mainLeft = main.getBoundingClientRect().left;
        clouds = [...main.querySelectorAll('.card, .quick-tile, .news-card')].map((c) => {
            const r = c.getBoundingClientRect();
            return { c, x: r.left - mainLeft, y: r.top + scrollY - mainTop, w: r.width, h: r.height, on: false };
        });
        offset = mainTop;
        shown = -1;
        move(true);
    }

    let offset = 0;   // where the road starts on the page (set in build)
    let shown = -1;   // the sample the bus is drawn at now
    let goal = 0;     // the sample the scroll asks for
    let running = false;

    function sampleFor(target) {
        if (target <= samples[0].y) return 0;
        if (target >= samples[samples.length - 1].y) return samples.length - 1;
        let lo = 0; let hi = samples.length - 1;
        while (lo < hi) { const mid = (lo + hi) >> 1; if (samples[mid].y < target) lo = mid + 1; else hi = mid; }
        return lo;
    }

    let paintedLen = -1;
    let paintedAt = 0;
    function draw(i, settle = false) {
        const s = samples[i];
        // The red road behind the bus repaints the whole road picture, so it
        // catches up at most ~6 times a second, and exactly when the bus stops.
        const t = performance.now();
        if (settle || Math.abs(s.len - paintedLen) > 400 || (t - paintedAt > 160 && s.len !== paintedLen)) {
            done.style.strokeDashoffset = L - s.len;
            paintedLen = s.len;
            paintedAt = t;
            stops.forEach((st) => {
                const on = st.len <= s.len + 1;
                if (on !== st.on) { st.on = on; st.g.classList.toggle('is-passed', on); }
            });
        }
        if (light) return;
        bus.style.transform = `translate3d(${s.x - 38}px, ${s.py - 110}px, 0) rotate(${s.a}deg)`;
        const bx = s.x - 20; const by = s.py - 40;
        clouds.forEach((k) => {
            const hit = bx < k.x + k.w && bx + 40 > k.x && by < k.y + k.h && by + 80 > k.y;
            if (hit !== k.on) { k.on = hit; k.c.classList.toggle('is-cloud', hit); }
        });
    }

    // The bus eases toward where the scroll says, so a quick flick or a
    // jumpy phone scroll still looks like driving, not teleporting.
    function step() {
        const gap = goal - shown;
        if (Math.abs(gap) < 1) { shown = goal; draw(shown, true); running = false; return; }
        shown += Math.sign(gap) * Math.max(1, Math.round(Math.abs(gap) * 0.22));
        draw(shown);
        requestAnimationFrame(step);
    }

    function move(now = false) {
        if (!L || !samples.length) return;
        goal = sampleFor(scrollY + innerHeight * 0.6 - offset);
        if (now || light || shown < 0) { shown = goal; draw(shown, true); return; }
        if (!running) { running = true; requestAnimationFrame(step); }
    }

    addEventListener('scroll', () => move(), { passive: true });

    let timer = 0;
    // Rebuild only when the page size really changed (pictures and fonts
    // arriving nudge it a little many times while the page loads).
    let size = '';
    const rebuild = () => {
        clearTimeout(timer);
        timer = setTimeout(() => {
            const now = `${main.clientWidth}x${Math.round(main.offsetHeight / 40)}`;
            if (now !== size) { size = now; build(); }
        }, 300);
    };
    new ResizeObserver(rebuild).observe(main);
    addEventListener('resize', rebuild);
    // First draw when the phone is idle, so the page can scroll right away.
    (window.requestIdleCallback || ((fn) => setTimeout(fn, 200)))(() => { if (lite()) return; size = `${main.clientWidth}x${Math.round(main.offsetHeight / 40)}`; build(); }, { timeout: 1200 });
}
