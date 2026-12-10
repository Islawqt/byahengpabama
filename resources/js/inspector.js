/*
 * Line Inspector: scan a bus's QR sticker, check the screen, press Send.
 * Reports sent with no signal wait on the phone and go out by themselves.
 * A report just sent can be undone for a couple of minutes.
 */

const form = document.getElementById('report-form');
const $ = (id) => document.getElementById(id);
const screen = { bus: $('screen-bus'), way: $('screen-way'), status: $('screen-status'), count: $('screen-count'), box: document.querySelector('.remote-screen') };
const sendBtn = $('confirm-btn');
const undoBtn = $('undo-btn');
const picked = (name) => form?.querySelector(`input[name=${name}]:checked`);
const post = form?.querySelector('input[name=checkpoint_id]');
const QUEUE = 'bp-inspector-queue';
const tick = () => navigator.vibrate?.(12);

// ---------- The screen and the Send key ----------

function sync(message) {
    if (!form) return;
    const bus = picked('bus_id');
    const way = picked('bus_route_id');
    screen.bus.textContent = bus ? bus.dataset.label : 'Bus —';
    screen.way.hidden = !(bus && way);
    if (bus && way) screen.way.textContent = `→ ${way.dataset.name}`;
    document.querySelectorAll('.board-bus').forEach((el) => el.classList.toggle('is-picked', el.dataset.bus === bus?.value));
    if (message !== undefined) {
        screen.box.classList.remove('is-sent');
        status(message ?? (bus ? 'Ready. Press Send.' : 'Scan the QR sticker of the bus that is passing.'));
    }
    sendBtn.disabled = !bus;
    sendBtn.querySelector('span').textContent = bus ? `Send: ${bus.dataset.label} at ${post.dataset.name}` : 'Scan a bus';
    $('problem-btn').disabled = !bus;
    const title = $('problem-title');
    if (title && bus) title.textContent = `What happened to ${bus.dataset.label}?`;
}

function status(text, ok = false) {
    screen.status.innerHTML = '';
    if (ok) {
        screen.status.insertAdjacentHTML('beforeend', '<svg class="done-check" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="12"/><path d="m7 12.5 3.2 3.2L17 9"/></svg>');
    }
    const span = document.createElement('span');
    span.textContent = text;
    screen.status.append(span);
    screen.box.classList.toggle('is-sent', ok);
}

/** Picks a bus as if it were scanned; the direction follows its trip. */
function pickBus(number, routeId) {
    const input = form?.querySelector(`input[name=bus_id][data-number="${CSS.escape(String(number))}"]`);
    if (!input) return false;
    input.checked = true;
    const way = form.querySelector(`input[name=bus_route_id][value="${CSS.escape(String(routeId || input.dataset.route || ''))}"]`);
    if (way) way.checked = true;
    tick();
    sync(null);
    return true;
}

// Tap the direction on the screen to switch it (a bus with no recent trip).
screen.way?.addEventListener('click', () => {
    const ways = [...form.querySelectorAll('input[name=bus_route_id]')];
    const i = ways.findIndex((w) => w.checked);
    ways[(i + 1) % ways.length].checked = true;
    tick();
    sync(null);
});

/** The sticker holds https://<this site>/inspector?bus=101. Codes for other sites are refused. */
function busFromCode(text) {
    try {
        const url = new URL(text);
        return url.host === location.host ? url.searchParams.get('bus') : null;
    } catch {
        return /^[A-Za-z0-9-]{1,12}$/.test(text.trim()) ? text.trim() : null;
    }
}

// ---------- Sending, with a queue for no signal ----------

const readQueue = () => { try { return JSON.parse(localStorage.getItem(QUEUE) || '[]'); } catch { return []; } };
const writeQueue = (q) => { try { localStorage.setItem(QUEUE, JSON.stringify(q)); } catch { /* storage full or off */ } };

function paintCount() {
    const waiting = readQueue().length;
    const note = $('signal-note');
    note.hidden = navigator.onLine && !waiting;
    const reports = `${waiting} ${waiting === 1 ? 'report' : 'reports'}`;
    note.querySelector('span').innerHTML = !navigator.onLine
        ? `<strong>No signal.</strong> ${waiting ? `${reports} waiting to send. They` : 'Reports'} wait on this phone and send by themselves.`
        : `<strong>Sending…</strong> ${reports} waiting to send.`;
    screen.count.textContent = waiting ? `${reports} waiting to send` : `${screen.count.dataset.sent} sent today`;
    screen.count.classList.toggle('is-waiting', !!waiting);
}

async function post_(url, body, method = 'POST') {
    const res = await fetch(url, {
        method,
        headers: { Accept: 'application/json', 'X-CSRF-TOKEN': form.querySelector('input[name=_token]').value },
        body,
        credentials: 'same-origin',
    });
    const data = await res.json().catch(() => ({}));
    return { res, data };
}

async function send(confirmed = false) {
    const bus = picked('bus_id');
    if (!bus) return;
    const body = new FormData(form);
    body.set('confirmed', confirmed ? '1' : '0');
    sendBtn.disabled = true;
    try {
        const { res, data } = await post_(form.action, body);
        if (res.status === 409 && data.check) { showCheck(data.check); return; }
        if (!res.ok) { status(data.message || Object.values(data.errors || {})[0]?.[0] || 'Not sent. Try again.'); return; }
        sent(data, bus);
    } catch {
        // No signal: keep it on this phone with the time Send was pressed.
        const q = readQueue();
        q.push({ bus_id: bus.value, bus_route_id: picked('bus_route_id').value, checkpoint_id: post.value, pressed_at: new Date().toISOString(), label: bus.dataset.label });
        writeQueue(q);
        status(`${bus.dataset.label} saved on this phone. It sends by itself when there is signal.`, true);
        clearInterval(undoTimer);
        if (undoBtn) undoBtn.hidden = true;
        bus.checked = false;
        sync();
        paintCount();
    } finally {
        sendBtn.disabled = !picked('bus_id');
    }
}

function sent(data, bus) {
    screen.count.dataset.sent = Number(screen.count.dataset.sent) + 1;
    if (bus) bus.checked = false;
    sync();
    status(`${data.message} Passengers see it now.`, true);
    paintCount();
    if (data.report) startUndo(data.report.undo, Date.now() + Number(form.dataset.undoMinutes) * 60000);
}

async function flush() {
    const q = readQueue();
    if (!q.length || !navigator.onLine) { paintCount(); return; }
    const left = [];
    for (let i = 0; i < q.length; i++) {
        const item = q[i];
        const body = new FormData();
        body.set('_token', form.querySelector('input[name=_token]').value);
        Object.entries(item).forEach(([k, v]) => k !== 'label' && body.set(k, v));
        try {
            const { res } = await post_(form.action, body);
            if (res.ok) screen.count.dataset.sent = Number(screen.count.dataset.sent) + 1;
            else if (res.status >= 500 || res.status === 419 || res.status === 429) left.push(item);
            // 422: too old or no longer valid; dropped.
        } catch {
            left.push(...q.slice(i)); // still no signal: try the rest later
            break;
        }
    }
    writeQueue(left);
    paintCount();
}

form?.addEventListener('change', () => sync(null));

form?.addEventListener('submit', (event) => {
    if (event.submitter?.name === 'kind') return; // the problem sheet posts normally
    event.preventDefault();
    send(false);
});

// ---------- Undo ----------

let undoTimer = null;
function startUndo(url, until) {
    if (!undoBtn) return;
    clearInterval(undoTimer);
    undoBtn.dataset.url = url;
    undoBtn.hidden = false;
    const paint = () => {
        const left = Math.max(0, Math.round((until - Date.now()) / 1000));
        undoBtn.textContent = `Undo · ${Math.floor(left / 60)}:${String(left % 60).padStart(2, '0')}`;
        if (!left) { clearInterval(undoTimer); undoBtn.hidden = true; }
    };
    paint();
    undoTimer = setInterval(paint, 1000);
}

undoBtn?.addEventListener('click', async () => {
    const body = new FormData();
    body.set('_method', 'DELETE');
    try {
        const { res, data } = await post_(undoBtn.dataset.url, body);
        status(data.message || (res.ok ? 'Undone.' : 'Could not undo.'));
        if (res.ok) {
            screen.count.dataset.sent = Math.max(0, Number(screen.count.dataset.sent) - 1);
            paintCount();
        }
    } catch {
        status('No signal. Could not undo.');
    }
    clearInterval(undoTimer);
    undoBtn.hidden = true;
});

if (undoBtn?.dataset.until) startUndo(undoBtn.dataset.url, Number(undoBtn.dataset.until));

// ---------- "Is this the right bus?" ----------

const checkSheet = $('check-sheet');
function showCheck(check) {
    $('check-title').textContent = `Is this ${check.bus}?`;
    $('check-text').textContent = check.reason;
    $('check-send').textContent = `It's ${check.bus}: send it`;
    $('check-send').dataset.bus = check.bus_id;
    $('check-send').dataset.route = check.route_id;
    checkSheet.showModal();
}
$('check-other')?.addEventListener('click', () => {
    checkSheet.close();
    const bus = picked('bus_id');
    if (bus) bus.checked = false;
    sync(undefined);
    startScan();
});
$('check-send')?.addEventListener('click', () => {
    const { bus, route } = $('check-send').dataset;
    const input = form.querySelector(`input[name=bus_id][value="${CSS.escape(bus)}"]`);
    if (input) input.checked = true;
    const way = form.querySelector(`input[name=bus_route_id][value="${CSS.escape(route)}"]`);
    if (way) way.checked = true;
    checkSheet.close();
    send(true);
});
if (checkSheet?.hasAttribute('data-open')) {
    // After a page load (no JS fetch): the bus from the check is still picked.
    const b = $('check-send').dataset.bus;
    const input = form.querySelector(`input[name=bus_id][value="${CSS.escape(b)}"]`);
    if (input) input.checked = true;
    checkSheet.showModal();
}

// ---------- QR scanner ----------

const scanSheet = $('scan-sheet');
const scanVideo = $('scan-video');
const scanNote = $('scan-note');
const scanSlow = $('scan-slow');
let stream = null;
let scanning = false;
let slowTimer = null;

async function detector() {
    if ('BarcodeDetector' in window) {
        try {
            const formats = await window.BarcodeDetector.getSupportedFormats();
            if (formats.includes('qr_code')) {
                const native = new window.BarcodeDetector({ formats: ['qr_code'] });
                return async (video) => (await native.detect(video))[0]?.rawValue ?? null;
            }
        } catch { /* fall through to jsQR */ }
    }

    // Phones without a built-in detector (iPhone Safari): decode frames in JS.
    const { default: jsQR } = await import('jsqr');
    const canvas = document.createElement('canvas');
    const ctx = canvas.getContext('2d', { willReadFrequently: true });
    return async (video) => {
        const w = video.videoWidth;
        const h = video.videoHeight;
        if (!w || !h) return null;
        const scale = Math.min(1, 640 / Math.max(w, h));
        canvas.width = Math.round(w * scale);
        canvas.height = Math.round(h * scale);
        ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
        const img = ctx.getImageData(0, 0, canvas.width, canvas.height);
        return jsQR(img.data, img.width, img.height, { inversionAttempts: 'dontInvert' })?.data ?? null;
    };
}

function stopScan() {
    scanning = false;
    clearTimeout(slowTimer);
    stream?.getTracks().forEach((t) => t.stop());
    stream = null;
    if (scanSheet?.open) scanSheet.close();
}

// Scanning slow (dark, rain, dirty sticker) or no camera: offer the buses due here.
const slow = () => { if (scanSlow) scanSlow.hidden = false; };

async function startScan() {
    if (!scanSheet) return;
    scanSlow.hidden = true;
    scanSheet.showModal();
    scanNote.textContent = 'Point the camera at the QR sticker inside the bus.';
    if (!navigator.mediaDevices?.getUserMedia) {
        scanNote.textContent = 'This phone cannot open the camera here.';
        slow();
        return;
    }
    try {
        stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: 'environment' } }, audio: false });
    } catch {
        scanNote.textContent = 'Camera not allowed. Allow the camera for this site.';
        slow();
        return;
    }
    slowTimer = setTimeout(slow, 8000);
    scanVideo.srcObject = stream;
    await scanVideo.play().catch(() => {});
    const read = await detector();
    scanning = true;

    const loop = async () => {
        if (!scanning) return;
        const text = await read(scanVideo).catch(() => null);
        if (text) {
            const number = busFromCode(text);
            if (number && pickBus(number)) {
                navigator.vibrate?.([20, 40, 20]);
                stopScan();
                return;
            }
            scanNote.textContent = number ? `Bus ${number} is not in service. Ask an admin.` : 'That QR code is not a ByahengPabama bus sticker.';
        }
        setTimeout(loop, 180);
    };
    loop();
}

scanSlow?.addEventListener('click', (event) => {
    const key = event.target.closest('[data-pick]');
    if (key && pickBus(key.dataset.pick)) stopScan();
});
$('scan-btn')?.addEventListener('click', startScan);
$('scan-cancel')?.addEventListener('click', stopScan);
scanSheet?.addEventListener('close', stopScan);

// ---------- Problem and post sheets ----------

const problemSheet = $('problem-sheet');
$('problem-btn')?.addEventListener('click', () => problemSheet?.showModal());
$('problem-cancel')?.addEventListener('click', () => problemSheet?.close());
const postSheet = $('post-sheet');
$('post-btn')?.addEventListener('click', () => postSheet?.showModal());
postSheet?.querySelector('[data-close-sheet]')?.addEventListener('click', () => postSheet.close());

// ---------- Keep the board fresh ----------

async function refreshBoard() {
    if (document.hidden || document.querySelector('dialog[open]')) return;
    try {
        const html = await (await fetch(location.pathname + location.search, { headers: { 'X-Requested-With': 'refresh' } })).text();
        const fresh = new DOMParser().parseFromString(html, 'text/html').getElementById('board');
        const board = $('board');
        if (fresh && board) { board.innerHTML = fresh.innerHTML; sync(); }
    } catch { /* no signal: keep the old board */ }
}

if (form) {
    // Opened from a sticker link (?bus=101) or after a page load.
    const bus = picked('bus_id');
    if (bus) pickBus(bus.dataset.number);
    sync();
    paintCount();
    window.addEventListener('online', flush);
    window.addEventListener('offline', paintCount);
    setInterval(flush, 20000);
    setInterval(refreshBoard, 60000);
    flush();
}

// ---------- Install as an app ----------

const install = document.getElementById('install-card');
const standalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
let deferred = null;

if (install && !standalone) {
    window.addEventListener('beforeinstallprompt', (event) => {
        event.preventDefault();
        deferred = event;
        install.hidden = false;
        install.querySelector('[data-install]').hidden = false;
    });

    // iPhone: no install prompt, only Share → Add to Home Screen.
    if (/iphone|ipad|ipod/i.test(navigator.userAgent)) {
        install.hidden = false;
        install.querySelector('[data-ios]').hidden = false;
    }

    install.querySelector('[data-install]')?.addEventListener('click', async () => {
        if (!deferred) return;
        deferred.prompt();
        const { outcome } = await deferred.userChoice;
        deferred = null;
        if (outcome === 'accepted') install.hidden = true;
    });

    window.addEventListener('appinstalled', () => { install.hidden = true; });
}

if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('/sw.js').catch(() => {});
}
