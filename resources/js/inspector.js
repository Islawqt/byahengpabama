/*
 * Line Inspector remote: scan a bus's QR sticker, mark a bus with a problem,
 * and install the remote as an app on the phone.
 */

const form = document.getElementById('report-form');

// ---------- Pick a bus (from a scan or a link) ----------

/** Selects a bus key as if it were tapped, so the screen and Send key update. */
function pickBus(number) {
    const input = form?.querySelector(`input[name=bus_id][data-number="${CSS.escape(String(number))}"]`);
    if (!input) return false;
    input.checked = true;
    input.dispatchEvent(new Event('change', { bubbles: true }));
    input.closest('label')?.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
    return true;
}

/** "https://site/inspector?bus=101" (the sticker) → "101". Plain "101" works too. */
function busFromCode(text) {
    try {
        const url = new URL(text);
        return url.searchParams.get('bus');
    } catch {
        return /^[A-Za-z0-9-]{1,12}$/.test(text.trim()) ? text.trim() : null;
    }
}

// ---------- QR scanner ----------

const scanSheet = document.getElementById('scan-sheet');
const scanVideo = document.getElementById('scan-video');
const scanNote = document.getElementById('scan-note');
let stream = null;
let scanning = false;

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
    stream?.getTracks().forEach((t) => t.stop());
    stream = null;
    if (scanSheet?.open) scanSheet.close();
}

async function startScan() {
    if (!navigator.mediaDevices?.getUserMedia) {
        alertNote('This phone cannot open the camera here. Tap the bus number instead.');
        return;
    }
    scanSheet.showModal();
    scanNote.textContent = 'Point the camera at the QR sticker inside the bus.';
    try {
        stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: 'environment' } }, audio: false });
    } catch {
        scanNote.textContent = 'Camera not allowed. Allow the camera for this site, or tap the bus number instead.';
        return;
    }
    scanVideo.srcObject = stream;
    await scanVideo.play().catch(() => {});
    const read = await detector();
    scanning = true;

    const tick = async () => {
        if (!scanning) return;
        const text = await read(scanVideo).catch(() => null);
        if (text) {
            const number = busFromCode(text);
            if (number && pickBus(number)) {
                if (navigator.vibrate) navigator.vibrate([20, 40, 20]);
                stopScan();
                return;
            }
            scanNote.textContent = number ? `Bus ${number} is not in service. Ask an admin.` : 'That QR code is not a ByahengPabama bus sticker.';
        }
        setTimeout(tick, 180);
    };
    tick();
}

function alertNote(message) {
    const status = document.getElementById('screen-status');
    if (status) status.textContent = message;
}

document.getElementById('scan-btn')?.addEventListener('click', startScan);
document.getElementById('scan-cancel')?.addEventListener('click', stopScan);
scanSheet?.addEventListener('close', stopScan);

// ---------- Problem sheet ----------

const problemSheet = document.getElementById('problem-sheet');
const problemBtn = document.getElementById('problem-btn');

function syncProblem() {
    const bus = form?.querySelector('input[name=bus_id]:checked');
    if (!problemBtn) return;
    problemBtn.disabled = !bus;
    const title = document.getElementById('problem-title');
    if (title && bus) title.textContent = `What happened to ${bus.dataset.label}?`;
}

problemBtn?.addEventListener('click', () => {
    syncProblem();
    problemSheet?.showModal();
});
document.getElementById('problem-cancel')?.addEventListener('click', () => problemSheet?.close());
form?.addEventListener('change', syncProblem);
syncProblem();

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
