/*
 * ByahengPabama service worker. It only steps in for page loads: when the
 * phone is offline it shows a short "you're offline" page instead of the
 * browser's error. Everything else goes to the network as usual. (Chrome
 * also needs a worker like this before it offers "Install app".)
 */
const OFFLINE = `<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Offline · ByahengPabama</title>
<body style="font-family:system-ui,sans-serif;margin:0;min-height:100vh;display:grid;place-items:center;background:#F4F3EF;color:#1A1A18;text-align:center;padding:24px">
<div><h1 style="font-size:22px;margin:0 0 8px">No connection</h1>
<p style="margin:0 0 20px;color:#55554F">Reports can't be sent right now. Try again when you have signal.</p>
<button onclick="location.reload()" style="font:inherit;font-weight:700;padding:12px 20px;border:0;border-radius:10px;background:#B00000;color:#fff">Try again</button></div>`;

self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', (event) => event.waitUntil(self.clients.claim()));

self.addEventListener('fetch', (event) => {
    if (event.request.mode !== 'navigate') return;
    event.respondWith(
        fetch(event.request).catch(() => new Response(OFFLINE, { headers: { 'Content-Type': 'text/html; charset=utf-8' } })),
    );
});
