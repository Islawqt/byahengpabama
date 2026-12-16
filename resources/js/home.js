/*
 * Home on a computer (Dec 2026 layout):
 * - the search card's three tabs (Track a bus, Check fares, Route map),
 * - Use my location and the bus type chips in the Track a bus tab,
 * - Highlights: News and Tourism, switching every 6 seconds. It pauses while
 *   the mouse or keyboard focus is on it, and never switches by itself with
 *   "reduce motion" or in Lite mode.
 * Phones don't show these parts (.desk-only), so nothing here runs for them.
 */

import { canLocate, here, nearestStop } from './locate.js';

const calm = () => matchMedia('(prefers-reduced-motion: reduce)').matches
    || document.documentElement.classList.contains('lite');

// Tabs: click, or the arrow keys, as WAI-ARIA tabs work.
function tabs(list, onShow) {
    const buttons = [...list.querySelectorAll('[role="tab"]')];
    const show = (tab, focus = false) => {
        buttons.forEach((b) => {
            const on = b === tab;
            b.setAttribute('aria-selected', on ? 'true' : 'false');
            b.tabIndex = on ? 0 : -1;
            const panel = document.getElementById(b.getAttribute('aria-controls'));
            if (panel) panel.hidden = !on;
        });
        if (focus) tab.focus();
        onShow?.(tab, buttons.indexOf(tab));
    };
    buttons.forEach((b, i) => {
        b.addEventListener('click', () => show(b));
        b.addEventListener('keydown', (e) => {
            const step = { ArrowRight: 1, ArrowLeft: -1 }[e.key];
            if (!step) return;
            e.preventDefault();
            show(buttons[(i + step + buttons.length) % buttons.length], true);
        });
    });
    return { show: (i) => show(buttons[i]), count: buttons.length, current: () => buttons.findIndex((b) => b.getAttribute('aria-selected') === 'true') };
}

// Search card. The map was hidden, so it measures itself again once shown.
const search = document.querySelector('[data-home-tabs] [role="tablist"]');
if (search) {
    tabs(search, () => window.dispatchEvent(new Event('resize')));
}

// Use my location: From becomes the nearest stop (same as Track a bus and the fare calculator).
const track = document.querySelector('[data-home-track]');
const locateBtn = track?.querySelector('[data-home-locate]');
if (track && locateBtn && canLocate()) {
    locateBtn.hidden = false;
    const msg = JSON.parse(track.dataset.msg || '{}');
    const pins = JSON.parse(track.dataset.stops || '[]');
    const error = track.querySelector('[data-home-locate-error]');
    locateBtn.addEventListener('click', async () => {
        const label = locateBtn.querySelector('span');
        const was = label.textContent;
        error.hidden = true;
        locateBtn.disabled = true;
        label.textContent = msg.finding;
        try {
            const stop = nearestStop(await here(), pins);
            if (!stop) throw new Error('far');
            const from = track.querySelector('[data-home-from]');
            const to = track.querySelector('[data-home-to]');
            from.value = String(stop.id);
            if (to.value === from.value) to.value = '';
        } catch (e) {
            error.textContent = msg[e === 'denied' ? 'denied' : (e?.message === 'far' ? 'far' : 'failed')];
            error.hidden = false;
        } finally {
            locateBtn.disabled = false;
            label.textContent = was;
        }
    });
}

// From ⇄ To
document.querySelector('[data-home-swap]')?.addEventListener('click', () => {
    const from = document.querySelector('[data-home-from]');
    const to = document.querySelector('[data-home-to]');
    if (!from || !to) return;
    const a = from.value;
    from.value = to.value || '';
    to.value = a || '';
    if (!from.value) from.selectedIndex = 0;
});

// Highlights
const hl = document.querySelector('[data-highlights]');
const hlList = hl?.querySelector('[role="tablist"]');
if (hl && hlList) {
    const dots = [...hl.querySelectorAll('.hl-dots span')];
    const set = tabs(hlList, (tab, i) => dots.forEach((d, k) => d.classList.toggle('is-on', k === i)));
    // Paused while the mouse is over it or keyboard focus is inside it.
    let hover = false;
    hl.addEventListener('mouseenter', () => { hover = true; });
    hl.addEventListener('mouseleave', () => { hover = false; });
    const paused = () => hover || hl.contains(document.activeElement);
    setInterval(() => {
        if (paused() || calm() || document.hidden || !hl.getClientRects().length) return;
        set.show((set.current() + 1) % set.count);
    }, 6000);
}
