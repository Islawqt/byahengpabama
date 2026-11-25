/*
 * Track a bus: keeps the bus list fresh without reloading the page.
 * - Every 30 s while the tab is visible, fetch the same page and swap in
 *   the bus section only if the data changed (pickers and scroll position
 *   untouched). Buses that moved glide to their new place.
 * - Changing a picker loads the new results in place, with a skeleton.
 * - If a fetch fails, a banner says the info may be old; it keeps trying.
 * Without JavaScript the form still submits normally.
 */

import { swapLive } from './live.js';

const REFRESH_MS = 30000;

const form = document.querySelector('[data-tracker-form]');
let live = document.getElementById('live');
let lastSuccess = Date.now();
let timer = null;

// kind: 'refresh' for the 30-second update, 'trip' when the passenger picks
// a new trip (the server counts only those as a lookup).
async function fetchPage(url, kind = 'refresh') {
    const response = await fetch(url, { headers: { 'X-Requested-With': kind }, credentials: 'same-origin' });
    if (!response.ok) throw new Error(`HTTP ${response.status}`);
    return new DOMParser().parseFromString(await response.text(), 'text/html');
}

function setStale(isStale) {
    const banner = live.querySelector('[data-stale]');
    if (banner) banner.hidden = !isStale;
    live.classList.toggle('is-stale', isStale);
}

async function refresh() {
    try {
        const doc = await fetchPage(location.href);
        const fresh = doc.getElementById('live');
        if (!fresh) throw new Error('No live section');

        if (fresh.dataset.version !== live.dataset.version) {
            // Buses glide to their new place; changed times are tinted briefly.
            const old = live;
            live = fresh;
            await swapLive(old, fresh);
        } else {
            // Same data: only the "Updated" time changes.
            live.querySelector('[data-updated]').textContent = fresh.querySelector('[data-updated]').textContent;
        }

        lastSuccess = Date.now();
        setStale(false);
    } catch (e) {
        setStale(true);
    }
}

async function loadTrip() {
    const params = new URLSearchParams(new FormData(form));
    const url = `${form.action}?${params}`;
    history.replaceState(null, '', url);

    const focusedId = document.activeElement?.id || document.activeElement?.name;
    const old = live;

    // Keep the current results on screen, dimmed, and hold their height so the
    // page doesn't jump. The gray placeholders only appear on a slow connection.
    old.style.minHeight = `${old.offsetHeight}px`;
    old.setAttribute('aria-busy', 'true');
    old.dataset.loading = '';
    const slow = setTimeout(() => { old.dataset.slow = ''; }, 400);

    try {
        const doc = await fetchPage(url, 'trip');
        const freshForm = doc.querySelector('[data-tracker-form]');
        const freshLive = doc.getElementById('live');
        if (old !== live) return; // a newer choice already replaced this one

        form.innerHTML = freshForm.innerHTML;
        form.className = freshForm.className;
        freshLive.classList.add('is-swapped');
        freshLive.style.minHeight = old.style.minHeight;
        old.replaceWith(freshLive);
        live = freshLive;
        // Let the height settle once the new results have faded in.
        setTimeout(() => { freshLive.style.minHeight = ''; }, 260);

        const again = document.getElementById(focusedId) || form.querySelector(`[name="${focusedId}"]:checked`);
        again?.focus({ preventScroll: true });

        lastSuccess = Date.now();
        setStale(false);
    } catch (e) {
        // Fall back to a normal page load.
        location.href = url;
    } finally {
        clearTimeout(slow);
    }
}

function schedule() {
    clearInterval(timer);
    timer = setInterval(() => {
        if (document.visibilityState === 'visible') refresh();
    }, REFRESH_MS);
}

if (form && live) {
    // "Change" on the folded trip line opens the form again.
    form.addEventListener('click', (event) => {
        if (!event.target.closest('[data-trip-edit]')) return;
        form.classList.remove('is-collapsed');
        form.querySelector('#from')?.focus({ preventScroll: true });
    });

    form.addEventListener('change', (event) => {
        // A new direction changes which stops can be picked.
        if (event.target.name === 'route') {
            form.querySelector('[name="to"]').value = '';
        }
        loadTrip();
    });

    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible' && Date.now() - lastSuccess > REFRESH_MS) refresh();
    });

    schedule();
}
