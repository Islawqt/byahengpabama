// Bus GPS tracker (proposal "Plan B"). Sends the bus's location every few
// seconds while a trip is running. With no signal, points wait in this
// browser and go out in one batch when the phone is back online.
const root = document.querySelector('[data-gps]');
if (root) {
    const $ = (s) => root.querySelector(s);
    const KEY = 'bp-gps-key';
    const QUEUE = 'bp-gps-queue';
    const TRIP = 'bp-gps-trip';
    const store = {
        get: (k, d) => { try { return JSON.parse(localStorage.getItem(k)) ?? d; } catch { return d; } },
        set: (k, v) => { try { localStorage.setItem(k, JSON.stringify(v)); } catch { /* full or blocked */ } },
    };

    // The link from Admin → Devices carries the key once: keep it, then hide it.
    const fromLink = new URLSearchParams(location.hash.slice(1)).get('key');
    if (fromLink) { store.set(KEY, fromLink); history.replaceState(null, '', location.pathname); }
    const key = store.get(KEY, null);

    let watch = null;
    let wake = null;
    let last = null;
    let sent = 0;
    let lastPush = 0;
    let trip = store.get(TRIP, null); // { route }

    const show = (el, on) => { el.hidden = !on; };
    const error = (msg) => { $('[data-gps-error]').textContent = msg; show($('[data-gps-error]'), !!msg); };
    const api = (url, body) => fetch(url, {
        method: body ? 'POST' : 'GET',
        headers: { Authorization: `Bearer ${key}`, Accept: 'application/json', ...(body ? { 'Content-Type': 'application/json' } : {}) },
        body: body ? JSON.stringify(body) : undefined,
    });

    const render = () => {
        $('[data-gps-toggle]').textContent = trip ? 'End trip' : 'Start trip';
        $('[data-gps-route]').disabled = !!trip;
        $('[data-gps-sent]').textContent = String(sent);
        $('[data-gps-queue]').textContent = String(store.get(QUEUE, []).length);
        $('[data-gps-last]').textContent = last ? `${new Date(last.at).toLocaleTimeString([], { hour: 'numeric', minute: '2-digit', second: '2-digit' })} · ±${Math.round(last.acc)} m` : '—';
        $('[data-gps-state]').textContent = trip ? 'On a trip. Sending the bus location.' : 'Not on a trip. Location is off.';
    };

    async function flush(force = false) {
        const queue = store.get(QUEUE, []);
        if (!queue.length || !navigator.onLine || (!force && Date.now() - lastPush < 10000)) return;
        lastPush = Date.now();
        const byRoute = queue[0].route;
        const batch = queue.filter((p) => p.route === byRoute).slice(0, 200);
        try {
            const res = await api(root.dataset.send, { route: byRoute, points: batch.map(({ route, acc, ...p }) => p) });
            if (res.ok) {
                sent += batch.length;
                store.set(QUEUE, store.get(QUEUE, []).slice(batch.length));
                error('');
            } else if (res.status === 401 || res.status === 409) {
                error((await res.json().catch(() => ({}))).message || 'This device can’t send right now. Ask the admin.');
            }
        } catch { /* offline: try again later */ }
        render();
    }

    function add(point) {
        store.set(QUEUE, [...store.get(QUEUE, []), point].slice(-5000));
        render();
        flush(point.end === true);
    }

    async function start() {
        trip = { route: Number($('[data-gps-route]').value) };
        store.set(TRIP, trip);
        try { wake = await navigator.wakeLock?.request('screen'); } catch { /* not allowed */ }
        watch = navigator.geolocation.watchPosition((pos) => {
            const c = pos.coords;
            last = { at: pos.timestamp, acc: c.accuracy };
            // Skip very rough fixes (indoors, no GPS lock yet).
            if (c.accuracy > 200) { render(); return; }
            add({ route: trip.route, lat: c.latitude, lng: c.longitude, speed: c.speed == null ? null : Math.round(c.speed * 36) / 10, at: pos.timestamp, acc: c.accuracy });
        }, (e) => error(e.code === 1 ? 'Location is blocked for this page. Allow it in the browser settings.' : 'Waiting for GPS…'), { enableHighAccuracy: true, maximumAge: 5000, timeout: 30000 });
        render();
    }

    function stop() {
        if (watch !== null) navigator.geolocation.clearWatch(watch);
        watch = null;
        wake?.release?.();
        if (trip && last) {
            const q = store.get(QUEUE, []);
            const lastPoint = q.at(-1);
            if (lastPoint) add({ ...lastPoint, end: true, at: Date.now() });
        }
        trip = null;
        store.set(TRIP, null);
        render();
    }

    $('[data-gps-toggle]').addEventListener('click', () => (trip ? stop() : start()));
    window.addEventListener('online', () => flush(true));
    setInterval(() => flush(), 15000);

    (async () => {
        if (!key) { $('[data-gps-who]').textContent = 'This phone isn’t set up. Open the link from Admin → Devices.'; return; }
        try {
            const res = await api(root.dataset.me);
            if (!res.ok) throw new Error(res.status === 401 ? 'This link is no longer valid. Ask the admin for a new one.' : 'Could not reach the server.');
            const me = await res.json();
            $('[data-gps-who]').textContent = me.bus ? `${me.device} · ${me.bus}` : `${me.device} · not linked to a bus yet`;
            $('[data-gps-route]').innerHTML = me.routes.map((r) => `<option value="${r.id}">${r.name.replace(/[<>&"]/g, '')}</option>`).join('');
            if (trip) $('[data-gps-route]').value = String(trip.route);
            show($('[data-gps-panel]'), true);
            if (trip) start();
            render();
            flush(true);
        } catch (e) {
            $('[data-gps-who]').textContent = e.message;
        }
    })();
}
