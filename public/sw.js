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
// sw v4.1: a built file that can't load falls back to the last saved copy.
const VERSION = 'v4'; // v4: animated offline page. v3: road lines refresh
const PAGES = `bp-pages-${VERSION}`;
const FILES = `bp-files-${VERSION}`;
const MAX_PAGES = 40;

const SAVED_PAGES = [/^\/$/, /^\/passenger$/, /^\/fares$/, /^\/announcements(\/[^/]+)?$/, /^\/privacy$/, /^\/app$/];
const CLEARS_PAGES = /^\/(lang|login|logout|register|admin|inspector|password|profile|dashboard)(\/|$)/;

// The page shown when there is no signal and no saved copy: the little bus
// that won't start (same drawing as the error pages). It checks the signal
// every few seconds; when it's back, the bus starts, drives off and the page
// reloads by itself. Words follow the language picked on the site.
const OFFLINE = `<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Offline · ByahengPabama</title>
<style>
:root{color-scheme:light dark;--bg:#F4F3EF;--ink:#111;--ink2:#4A4A45;--line:#D6D4CE;--puff:#8C8A83}
@media (prefers-color-scheme:dark){:root{--bg:#121212;--ink:#F4F3EF;--ink2:#C4C2BB;--line:#33322F;--puff:#7A7872}}
body{margin:0;min-height:100vh;display:grid;place-items:center;background:var(--bg);color:var(--ink);font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;text-align:center;padding:24px;box-sizing:border-box}
svg{display:block;width:100%;max-width:440px;height:auto;margin:0 auto}
h1{font-size:24px;margin:8px 0}p{margin:0 0 20px;color:var(--ink2)}
button{font:inherit;font-weight:700;padding:12px 22px;border:0;border-radius:999px;background:#B00000;color:#fff;cursor:pointer}
.wifi{width:56px;height:56px}
.bars rect{fill:var(--line)}.ok .bars rect{fill:#0E8A4F;transition:fill .3s}
.puff{fill:var(--puff);opacity:0;transform-box:fill-box;transform-origin:center}
.x{stroke:#B00000}.ok .x{display:none}
.dots::after{content:"";animation:dots 1.5s steps(4) infinite}
@keyframes dots{0%{content:""}25%{content:"."}50%{content:".."}75%{content:"..."}}
@media (prefers-reduced-motion:no-preference){
.bus{animation:cough 4s infinite}.p1{animation:puff 4s infinite}.p2{animation:puff 4s .25s infinite}.x{animation:blink 1s steps(2) infinite}
.ok .bus{animation:drive 1.4s cubic-bezier(.5,0,.8,.4) forwards}.ok .puff{animation:none}
}
@keyframes cough{0%,14%,30%,54%,70%,100%{transform:translate(0,0)}16%,20%,24%,56%,60%,64%{transform:translate(-2px,-2px)}18%,22%,26%,58%,62%,66%{transform:translate(2px,1px)}}
@keyframes puff{0%,14%{opacity:0;transform:translate(0,0) scale(.3)}18%{opacity:.9}34%{opacity:0;transform:translate(-50px,-20px) scale(2)}54%{opacity:0;transform:translate(0,0) scale(.3)}58%{opacity:.9}74%,100%{opacity:0;transform:translate(-50px,-20px) scale(2)}}
@keyframes blink{50%{opacity:0}}
@keyframes drive{to{transform:translateX(420px)}}
</style>
<body><main>
<svg class="wifi" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M2 8.8a15 15 0 0 1 20 0"/><path d="M5 12.6a10 10 0 0 1 14 0"/><path d="M8.5 16.4a5 5 0 0 1 7 0"/><path d="M12 20h.01"/><path class="x" d="M3 3l18 18"/></svg>
<svg viewBox="0 0 480 200" aria-hidden="true">
<line x1="0" y1="181" x2="480" y2="181" stroke="var(--line)" stroke-width="2"/>
<g fill="#7CB342"><path d="M30 181q4-14 8 0z"/><path d="M38 181q5-18 9 0z"/><path d="M430 181q4-12 8 0z"/><path d="M439 181q5-16 9 0z"/></g>
<g class="bars" transform="translate(222,8)"><rect x="0" y="22" width="8" height="10" rx="2"/><rect x="12" y="14" width="8" height="18" rx="2"/><rect x="24" y="4" width="8" height="28" rx="2"/></g>
<circle class="puff p1" cx="112" cy="150" r="12"/><circle class="puff p2" cx="112" cy="150" r="10"/>
<g transform="translate(95,40)"><g class="bus">
<path d="M20 46a16 16 0 0 1 16-16h214a20 20 0 0 1 20 20v62a10 10 0 0 1-10 10H30a10 10 0 0 1-10-10z" fill="#B00000"/>
<path d="M36 30h214a20 20 0 0 1 20 20v-2H20v-2a16 16 0 0 1 16-16z" fill="#8F0000"/><rect x="20" y="92" width="250" height="7" fill="#fff"/>
<rect x="32" y="52" width="36" height="30" rx="6" fill="#2A2A2A"/><rect x="74" y="52" width="36" height="30" rx="6" fill="#2A2A2A"/><rect x="116" y="52" width="36" height="30" rx="6" fill="#2A2A2A"/><rect x="158" y="52" width="26" height="30" rx="6" fill="#2A2A2A"/>
<rect x="190" y="52" width="24" height="62" rx="4" fill="#3B3B3B"/><path d="M222 52h30a12 12 0 0 1 12 12v18h-42z" fill="#3B4A55"/>
<rect x="256" y="102" width="12" height="8" rx="3" fill="#FFE08A"/><rect x="21" y="102" width="7" height="8" rx="2" fill="#FF8A80"/>
<text x="145" y="113" font-family="system-ui,sans-serif" font-weight="800" font-size="13" fill="#fff" text-anchor="middle" letter-spacing="2">PABAMA</text>
<path d="M48 122a22 22 0 0 1 44 0M198 122a22 22 0 0 1 44 0" fill="#7A0000"/>
<circle cx="70" cy="124" r="17" fill="#1E1E1E"/><circle cx="70" cy="124" r="7" fill="#BDBBB4"/><circle cx="220" cy="124" r="17" fill="#1E1E1E"/><circle cx="220" cy="124" r="7" fill="#BDBBB4"/>
</g></g></svg>
<h1 id="t">No connection</h1>
<p id="s"><span id="m">The page can't load without signal.</span> <span id="w" class="dots">Trying again</span></p>
<button id="b" type="button">Try again</button>
</main>
<script>
(function () {
  var words = {
    fil: ['Walang koneksyon', 'Hindi mabuksan ang page nang walang signal.', 'Sinusubukan ulit', 'Subukan ulit', 'May signal na!'],
    ceb: ['Walay koneksyon', 'Dili maabli ang page kung walay signal.', 'Gisulayan pag-usab', 'Sulayi pag-usab', 'Naa nay signal!'],
    en: ['No connection', "The page can't load without signal.", 'Trying again', 'Try again', 'Back online!']
  };
  var m = document.cookie.match(/(?:^|; )bp_lang=([a-z]+)/), lang = m && words[m[1]] ? m[1] : 'en', w = words[lang];
  document.documentElement.lang = lang === 'fil' ? 'tl' : lang;
  document.getElementById('t').textContent = w[0];
  document.getElementById('m').textContent = w[1];
  document.getElementById('w').textContent = w[2];
  document.getElementById('b').textContent = w[3];
  var done = false;
  function back() {
    if (done) return; done = true;
    document.body.classList.add('ok');
    document.getElementById('t').textContent = w[4];
    document.getElementById('w').textContent = '';
    setTimeout(function () { location.reload(); }, matchMedia('(prefers-reduced-motion: reduce)').matches ? 300 : 1300);
  }
  function check() {
    fetch('/up', { cache: 'no-store' }).then(function (r) { if (r.ok) back(); }).catch(function () {});
  }
  document.getElementById('b').addEventListener('click', check);
  addEventListener('online', check);
  setInterval(check, 5000);
})();
</script>`;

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
    let response = null;
    try { response = await fetch(request); } catch (e) { response = null; }
    if (keepable(response)) {
        cache.put(request, response.clone());
        return response;
    }
    // Weak signal or a file from an older update: use the last saved copy of
    // the same file (app-*.css, ui-*.js), so the page never shows unstyled.
    return (await olderCopy(cache, request)) || response || Response.error();
}

/** The newest saved file with the same name before its version code. */
async function olderCopy(cache, request) {
    const base = new URL(request.url).pathname.match(/^(\/build\/assets\/[^/]+)-[\w-]{8}\.(css|js)$/);
    if (!base) return null;
    const keys = await cache.keys();
    for (let i = keys.length - 1; i >= 0; i--) {
        const path = new URL(keys[i].url).pathname;
        if (path.startsWith(base[1] + '-') && path.endsWith('.' + base[2])) return cache.match(keys[i]);
    }
    return null;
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
