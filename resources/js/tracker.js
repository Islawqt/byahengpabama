/*
 * Track a bus: keeps the bus list fresh without reloading the page.
 * - Every 30 s while the tab is visible, fetch the same page and swap in
 *   the bus section only if the data changed (no flicker, pickers and
 *   scroll position untouched).
 * - Changing a picker loads the new results in place, with a skeleton.
 * - If a fetch fails, a banner says the info may be old; it keeps trying.
 * Without JavaScript the form still submits normally.
 */

const REFRESH_MS = 30000;

const form = document.querySelector('[data-tracker-form]');
let live = document.getElementById('live');
let lastSuccess = Date.now();
let timer = null;

async function fetchPage(url) {
    const response = await fetch(url, { headers: { 'X-Requested-With': 'fetch' }, credentials: 'same-origin' });
    if (!response.ok) throw new Error(`HTTP ${response.status}`);
    return new DOMParser().parseFromString(await response.text(), 'text/html');
}

function setStale(isStale) {
    const banner = live.querySelector('[data-stale]');
    if (banner) banner.hidden = !isStale;
}

async function refresh() {
    try {
        const doc = await fetchPage(location.href);
        const fresh = doc.getElementById('live');
        if (!fresh) throw new Error('No live section');

        if (fresh.dataset.version !== live.dataset.version) {
            live.replaceWith(fresh);
            live = fresh;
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
    live.setAttribute('aria-busy', 'true');

    try {
        const doc = await fetchPage(url);
        const freshForm = doc.querySelector('[data-tracker-form]');
        const freshLive = doc.getElementById('live');

        form.innerHTML = freshForm.innerHTML;
        live.replaceWith(freshLive);
        live = freshLive;

        const again = document.getElementById(focusedId) || form.querySelector(`[name="${focusedId}"]:checked`);
        again?.focus();

        lastSuccess = Date.now();
        setStale(false);
    } catch (e) {
        // Fall back to a normal page load.
        location.href = url;
    }
}

function schedule() {
    clearInterval(timer);
    timer = setInterval(() => {
        if (document.visibilityState === 'visible') refresh();
    }, REFRESH_MS);
}

if (form && live) {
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
