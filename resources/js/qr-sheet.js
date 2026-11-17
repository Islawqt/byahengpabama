// Admin › Buses › Print QR stickers: draws each bus's QR code as crisp SVG.
import QRCode from 'qrcode';

document.querySelectorAll('[data-qr]').forEach(async (el) => {
    el.innerHTML = await QRCode.toString(el.dataset.qr, { type: 'svg', errorCorrectionLevel: 'M', margin: 1, color: { dark: '#111111', light: '#FFFFFF' } });
});

document.querySelector('[data-print]')?.addEventListener('click', () => window.print());
