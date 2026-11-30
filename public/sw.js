/*
 * ByahengPabama service worker: pages open instantly, even on weak signal.
 *
 * - Public pages (Home, Track a bus, Fares, News, Privacy, Get the app) open
 *   from the copy saved on the phone, and a fresh copy is fetched in the
 *   background for next time. A page opened from the saved copy says so
 *   (Server-Timing: saved), so its bus times refresh at once (ui.js,
 *   tracker.js) and Ally gets a fresh form token.
 * - Built CSS/JS (new name on every change) and the road line are kept;
 *   fonts and pictures are kept and refreshed in the background.
 * - Sign-in, admin, inspector and language pages always go to the network.
 *   Changing the language, signing in or out clears the saved pages, so
 *   they never show the old language or the wrong header.
 * - Offline with nothing saved: a short "No connection" page.
 * Map pictures (CARTO/OpenStreetMap) and live data are never kept here.
 */
const VERSION = 'v3'; // v3: road lines refresh (an old empty line was kept forever)
const PAGES = `bp-pages-${VERSION}`;
const FILES = `bp-files-${VERSION}`;
const MAX_PAGES = 40;

const SAVED_PAGES = [/^\/$/, /^\/passenger$/, /^\/fares$/, /^\/announcements(\/[^/]+)?$/, /^\/privacy$/, /^\/app$/];
const CLEARS_PAGES = /^\/(lang|login|logout|register|admin|inspector|password|profile|dashboard)(\/|$)/;

const OFFLINE = `<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Offline · ByahengPabama</title>
<body style="font-family:system-ui,sans-serif;margin:0;min-height:100vh;display:grid;place-items:center;background:#F4F3EF;color:#1A1A18;text-align:center;padding:24px">
<div><h1 style="font-size:22px;margin:0 0 8px">No connection</h1>
<p style="margin:0 0 20px;color:#55554F">This page can't load right now. Try again when you have signal.</p>
<button onclick="location.reload()" style="font:inherit;font-weight:700;padding:12px 20px;border:0;border-radius:10px;background:#B00000;color:#fff">Try again</button></div>`;

const offline = () => new Response(OFFLINE, { headers: { 'Content-Type': 'text/html; charset=utf-8' } });

self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', (event) => event.waitUntil((async () => {
    const keep = [PAGES, FILES];
    for (const name of await caches.keys()) {
        if (name.startsWith('bp-') && !keep.includes(name)) await caches.delete(name);
    }
    await self.clients.claim();
})()));

async function trim(cache) {
    const keys = await cache.keys();
    for (let i = 0; i < keys.length - MAX_PAGES; i++) await cache.delete(keys[i]);
}

function keepable(response) {
    return response && response.ok && response.type === 'basic' && !response.redirected
        && !(response.headers.get('Cache-Control') || '').includes('no-store');
}

/** The saved copy now (marked as saved), a fresh copy in the background. */
async function savedPage(event) {
    const cache = await caches.open(PAGES);
    const network = fetch(event.request).then(async (response) => {
        if (keepable(response)) {
            await cache.put(event.request, response.clone());
            await trim(cache);
        }
        return response;
    });
    const saved = await cache.match(event.request);
    if (!saved) return network.catch(offline);
    event.waitUntil(network.catch(() => {}));
    const headers = new Headers(saved.headers);
    headers.append('Server-Timing', 'saved');
    return new Response(saved.body, { status: saved.status, statusText: saved.statusText, headers });
}

/** Built files never change under the same name: saved copy first. */
async function savedFile(request) {
    const cache = await caches.open(FILES);
    const saved = await cache.match(request);
    if (saved) return saved;
    const response = await fetch(request);
    if (keepable(response)) cache.put(request, response.clone());
    return response;
}

/** Fonts and pictures: saved copy now, refreshed in the background. */
async function refreshedFile(event) {
    const cache = await caches.open(FILES);
    const saved = await cache.match(event.request);
    const network = fetch(event.request).then((response) => {
        if (keepable(response)) cache.put(event.request, response.clone());
        return response;
    });
    if (saved) {
        event.waitUntil(network.catch(() => {}));
        return saved;
    }
    return network;
}

self.addEventListener('fetch', (event) => {
    const request = event.request;
    const url = new URL(request.url);
    if (url.origin !== self.location.origin) return;
    const path = url.pathname;

    if (request.mode === 'navigate') {
        // Language, sign-in and staff pages: clear the saved pages, use the network.
        if (request.method !== 'GET' || CLEARS_PAGES.test(path)) {
            event.respondWith((async () => {
                await caches.delete(PAGES);
                try { return await fetch(request); } catch (e) { return offline(); }
            })());
            return;
        }
        if (SAVED_PAGES.some((re) => re.test(path))) {
            event.respondWith(savedPage(event));
            return;
        }
        event.respondWith(fetch(request).catch(offline));
        return;
    }

    if (request.method !== 'GET') return;
    if (path.startsWith('/build/')) {
        event.respondWith(savedFile(request));
    } else if (path.startsWith('/passenger/road/')) {
        event.respondWith(fetch(request).then((response) => {
            if (keepable(response)) {
                const copy = response.clone();
                caches.open(FILES).then((cache) => cache.put(request, copy));
            }
            return response;
        }).catch(async () => (await (await caches.open(FILES)).match(request)) || offline()));
    } else if (/^\/(fonts|images)\//.test(path) || /\.(png|svg|ico|webp|woff2?)$/.test(path)) {
        event.respondWith(refreshedFile(event));
    }
});
