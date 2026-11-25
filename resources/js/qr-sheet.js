// Admin › Buses › Print QR stickers: draws each bus's QR code as crisp SVG,
// with the Pabama logo in the middle. High error correction (H, about 30%)
// keeps the code readable with the centre covered.
import QRCode from 'qrcode';

document.querySelectorAll('[data-qr]').forEach(async (el) => {
    const svg = await QRCode.toString(el.dataset.qr, { type: 'svg', errorCorrectionLevel: 'H', margin: 1, color: { dark: '#111111', light: '#FFFFFF' } });
    el.innerHTML = svg;
    const logo = el.dataset.qrLogo;
    const box = el.querySelector('svg');
    if (!logo || !box) return;

    // The logo and its white pad cover about 22% of the width (under 5% of the
    // area), well inside what level H can lose.
    const size = Number(box.getAttribute('viewBox').split(' ')[2]);
    const pad = size * 0.24;
    const at = (size - pad) / 2;
    const ns = 'http://www.w3.org/2000/svg';
    const bg = document.createElementNS(ns, 'rect');
    Object.entries({ x: at, y: at, width: pad, height: pad, rx: pad * 0.18, fill: '#FFFFFF' }).forEach(([k, v]) => bg.setAttribute(k, v));
    const img = document.createElementNS(ns, 'image');
    const inset = pad * 0.12;
    Object.entries({ href: logo, x: at + inset, y: at + inset, width: pad - inset * 2, height: pad - inset * 2, preserveAspectRatio: 'xMidYMid meet' }).forEach(([k, v]) => img.setAttribute(k, v));
    box.append(bg, img);
});

document.querySelector('[data-print]')?.addEventListener('click', () => window.print());
