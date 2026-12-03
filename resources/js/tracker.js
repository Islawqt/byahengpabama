/*
 * Track a bus: keeps the bus list fresh without reloading the page.
 * - Every 30 s while the tab is visible, fetch the same page and swap in
 *   the bus section only if the data changed (pickers and scroll position
 *   untouched). Buses that moved glide to their new place.
 * - Changing a picker loads the new results in place, with a skeleton.
 * - If a fetch fails, a banner says the info may be old; it keeps trying.
 * Without JavaScript the form still submits normally.
 */

import { swapLive, fromSavedCopy } from './live.js';
import { countLookup, revealPromos } from './app-promo.js';
import { canLocate, here, placeOnRoute } from './locate.js';
import { showMe } from './route-map.js';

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
            revealPromos(fresh);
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

// Swap in the new copy of the form, except the switches (Direction, Bus
// type): those stay in the page untouched, so the sliding highlight the
// passenger just set off finishes its slide. (Taking an element out of the
// page, even for a moment, stops its slide.)
function refreshForm(fresh) {
    const kept = new Map([...form.querySelectorAll(':scope > fieldset[data-tour]')]
        .filter((f) => f.querySelector('.segmented'))
        .map((f) => [f.dataset.tour, f]));
    const wanted = [...fresh.children].map((child) => {
        const old = child.matches('fieldset[data-tour]') ? kept.get(child.dataset.tour) : null;
        if (!old) return document.adoptNode(child);
        const on = [...child.querySelectorAll('input')].map((input) => input.checked);
        old.querySelectorAll('input').forEach((input, k) => { input.checked = on[k] ?? input.checked; });
        return old;
    });
    [...form.childNodes].forEach((node) => { if (!wanted.includes(node)) node.remove(); });
    let ref = form.firstChild;
    wanted.forEach((node) => {
        if (node === ref) { ref = node.nextSibling; return; }
        form.insertBefore(node, ref);
    });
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

        refreshForm(freshForm);
        form.className = freshForm.className;
        showLocate();
        enhanceTrip();
        freshLive.classList.add('is-swapped');
        freshLive.style.minHeight = old.style.minHeight;
        old.replaceWith(freshLive);
        live = freshLive;
        if (params.get('from')) countLookup();
        revealPromos(freshLive);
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

// "Use my location" shows only where the phone can find it. (Module level:
// loadTrip calls it too, after each new copy of the form.)
function showLocate() {
    form?.querySelectorAll('[data-locate]').forEach((btn) => { btn.hidden = !canLocate(); });
}

// ---------- The trip card: From, To, saved trips (J), with panels (G); direction is automatic ----------
// The plain lists stay in the form (no JavaScript, screen readers); the card
// and its panels only set their values and load the trip like any choice.
const TRIPS = 'bp-trips';
const LAST = 'bp-last-stop';
const read = (key, fallback) => { try { return JSON.parse(localStorage.getItem(key)) ?? fallback; } catch (e) { return fallback; } };
const save = (key, value) => { try { localStorage.setItem(key, JSON.stringify(value)); } catch (e) { /* private mode */ } };

function setTrip({ route, from, to = '' }) {
    if (route) {
        const radio = form.querySelector(`[name="route"][value="${route}"]`);
        if (radio) radio.checked = true;
    }
    const pick = (name, value) => {
        // Picking the same stop for both: keep it as From only.
        if (name === 'to' && value && String(value) === String(from)) value = '';
        const select = form.querySelector(`[name="${name}"]`);
        if (!select) return;
        select.disabled = false;
        if (value && !select.querySelector(`option[value="${value}"]`)) select.add(new Option('', value));
        select.value = value ? String(value) : '';
    };
    pick('from', from);
    pick('to', to);
    const at = form.querySelector('[data-at]');
    if (at) at.value = '';
    form.querySelectorAll('dialog[open]').forEach((d) => d.close());
    loadTrip();
}

function enhanceTrip() {
    const card = form.querySelector('[data-trip-card]');
    if (!card) return;
    card.hidden = false;
    form.classList.add('has-card');
    const d = card.dataset;

    // Remember this stop and this trip on the phone (never sent anywhere).
    if (d.from) save(LAST, { r: d.route, id: d.from, name: d.fromName });
    let trips = read(TRIPS, []);
    if (d.from && d.to) {
        trips = [{ r: d.route, f: d.from, t: d.to, fn: d.fromName, tn: d.toName },
            ...trips.filter((x) => !(x.r === d.route && x.f === d.from && x.t === d.to))].slice(0, 4);
        save(TRIPS, trips);
    }

    // "Your trips": one tap for the rides you take often. Hidden until there is one.
    const chips = form.querySelector('[data-trip-chips]');
    const row = form.querySelector('[data-trip-chips-row]');
    const others = trips.filter((x) => !(x.r === d.route && x.f === d.from && x.t === d.to)).slice(0, 3);
    if (chips && row) {
        row.replaceChildren(...others.map((x) => {
            const b = document.createElement('button');
            b.type = 'button';
            b.className = 'trip-chip';
            b.textContent = `${x.fn} → ${x.tn}`;
            b.addEventListener('click', () => setTrip({ route: x.r, from: x.f, to: x.t }));
            return b;
        }));
        chips.hidden = others.length === 0;
    }

    // "Your last stop" in the From panel, with its next bus time.
    const last = read(LAST, null);
    const lastBtn = form.querySelector('[data-trip-last]');
    if (lastBtn && last && last.r === d.route && last.id !== d.from) {
        lastBtn.hidden = false;
        lastBtn.dataset.tripStop = last.id;
        lastBtn.querySelector('[data-trip-last-name]').textContent = last.name;
        const time = form.querySelector(`.trip-line [data-trip-stop="${last.id}"] .trip-stop-time`);
        lastBtn.querySelector('[data-trip-last-time]').innerHTML = time ? time.innerHTML : '';
    }
    // Quick actions: My location shows only where the phone can find it.
    const qa = form.querySelector('[data-qa]');
    if (qa) {
        const near = qa.querySelector('[data-qa-act="near"]');
        if (near) near.hidden = !canLocate();
        qaState(qa, null);
        if (qaDone) { qaFinish(qa, qaDone); qaDone = ''; }
    }

    // With no smart picks to show, open the full list straight away.
    const picks = [...form.querySelectorAll('.trip-picks > button')].filter((b) => !b.hidden);
    const all = form.querySelector('[data-trip-all]');
    if (all && picks.length === 0) all.open = true;
}

// ---------- Quick actions on the trip card ----------
let qaDone = ''; // a confirmation to show once the new trip has loaded
const QA_ANGLES = [95, 145, 195]; // a half circle to the left of the button

function qaState(qa, state, text) {
    qa.classList.remove('is-open', 'is-busy', 'is-done');
    if (state) qa.classList.add(state);
    const main = qa.querySelector('[data-qa-main]');
    main.setAttribute('aria-expanded', String(state === 'is-open'));
    const items = [...qa.querySelectorAll('.qa-item:not([hidden])')];
    items.forEach((item, i) => {
        const a = (QA_ANGLES[i] ?? 95 + i * 50) * Math.PI / 180;
        item.style.setProperty('--qx', `${Math.round(Math.cos(a) * 92)}px`);
        item.style.setProperty('--qy', `${Math.round(-Math.sin(a) * 92)}px`);
        item.tabIndex = state === 'is-open' ? 0 : -1;
    });
    const label = qa.querySelector('[data-qa-label]');
    label.textContent = text ?? (state === 'is-open' ? label.dataset.pick : label.dataset.idle);
}

function qaFinish(qa, text) {
    qaState(qa, 'is-done', text);
    setTimeout(() => { if (qa.isConnected) qaState(qa, null); }, 1600);
}

function openSheet(name) {
    const sheet = form.querySelector(`[data-trip-sheet="${name}"]`);
    if (!sheet?.showModal) return;
    sheet.showModal();
    sheet.querySelector('[aria-current="true"]')?.scrollIntoView({ block: 'center' });
}

function schedule() {
    clearInterval(timer);
    timer = setInterval(() => {
        if (document.visibilityState === 'visible') refresh();
    }, REFRESH_MS);
}

if (form && live) {
    // Use my location: find the stop (or the spot between two stops) on the
    // phone, then load that trip like any other choice.
    const PIN = JSON.parse(document.getElementById('stop-pins')?.textContent || '{"pins":{}}');
    showLocate();
    enhanceTrip();

    form.addEventListener('keydown', (event) => {
        const qa = form.querySelector('[data-qa].is-open');
        if (event.key === 'Escape' && qa) { qaState(qa, null); qa.querySelector('[data-qa-main]').focus(); }
    });
    document.addEventListener('click', (event) => {
        const qa = form.querySelector('[data-qa].is-open');
        if (qa && !form.contains(event.target)) qaState(qa, null);
    });

    form.addEventListener('click', (event) => {
        const t = event.target;
        const qa = form.querySelector('[data-qa]');
        if (qa) {
            if (t.closest('[data-qa-main]')) {
                if (!qa.matches('.is-busy, .is-done')) qaState(qa, qa.classList.contains('is-open') ? null : 'is-open');
                return;
            }
            const act = t.closest('[data-qa-act]');
            if (act && !act.disabled) {
                const label = qa.querySelector('[data-qa-label]').dataset;
                const d = form.querySelector('[data-trip-card]').dataset;
                if (act.dataset.qaAct === 'near') {
                    qaState(qa, 'is-busy', label.finding);
                    form.querySelector('.trip-native [data-locate]')?.click();
                } else if (act.dataset.qaAct === 'switch') {
                    qaState(qa, 'is-busy');
                    qaDone = label.switched;
                    setTrip({ from: d.to, to: d.from });
                } else {
                    qaState(qa, 'is-busy');
                    qaDone = label.reset;
                    setTrip({ from: '', to: '' });
                }
                return;
            }
            if (qa.classList.contains('is-open') && !t.closest('[data-qa]')) qaState(qa, null);
        }
        const sheet = t.closest('dialog');
        if (t.matches('dialog')) { t.close(); return; } // tap outside the panel
        if (t.closest('[data-sheet-close]')) { sheet?.close(); return; }
        const pick = t.closest('[data-trip-pick]');
        if (pick && !pick.disabled) { openSheet(pick.dataset.tripPick); return; }
        const stop = t.closest('[data-trip-stop]');
        if (stop && !stop.disabled) {
            // Keep where they're going; the server picks the direction that fits.
            const d = form.querySelector('[data-trip-card]').dataset;
            setTrip({ from: stop.dataset.tripStop, to: d.to !== stop.dataset.tripStop ? d.to : '' });
            return;
        }
        const to = t.closest('[data-trip-to]');
        if (to && !to.disabled) {
            const d = form.querySelector('[data-trip-card]').dataset;
            setTrip({ from: d.from, to: to.dataset.tripTo });
            return;
        }
    });

    form.addEventListener('click', async (event) => {
        const btn = event.target.closest('[data-locate]');
        if (!btn) return;
        const error = form.querySelector('[data-locate-error]');
        const label = btn.querySelector('[data-locate-label]') || btn.querySelector('span');
        const was = label.textContent;
        error.hidden = true;
        btn.disabled = true;
        label.textContent = PIN.finding;
        try {
            const route = form.querySelector('[name="route"]:checked')?.value;
            const point = await here();
            const placed = placeOnRoute(point, PIN.pins[route] || []);
            if (!placed) throw new Error('far');
            // The map shows you as a blue dot (on this phone only).
            showMe(point);
            form.querySelector('#from').value = String(placed.stop.id);
            form.querySelector('[data-at]').value = placed.along ? String(placed.along) : '';
            // Keep where they're going, unless it's the stop they're at.
            const to = form.querySelector('[name="to"]');
            if (to && to.value === String(placed.stop.id)) to.value = '';
            form.querySelectorAll('dialog[open]').forEach((d) => d.close());
            const found = form.querySelector('[data-qa-label]')?.dataset.found;
            if (found) qaDone = found.replace('__STOP__', placed.stop.name);
            loadTrip();
        } catch (e) {
            const qa = form.querySelector('[data-qa]');
            if (qa) qaState(qa, null);
            error.textContent = PIN[e === 'denied' ? 'denied' : (e?.message === 'far' ? 'far' : 'failed')];
            error.hidden = false;
            btn.disabled = false;
            label.textContent = was;
        }
    });

    // "Change" on the folded trip line opens the form again.
    form.addEventListener('click', (event) => {
        if (!event.target.closest('[data-trip-edit]') || form.classList.contains('has-card')) return;
        form.classList.remove('is-collapsed');
        form.querySelector('#from')?.focus({ preventScroll: true });
    });

    form.addEventListener('change', (event) => {
        // A new direction changes which stops can be picked.
        if (event.target.name === 'route') {
            form.querySelector('[name="to"]').value = '';
        }
        // Picking a stop by hand replaces "between two stops".
        if (event.target.name === 'route' || event.target.name === 'from') {
            const at = form.querySelector('[data-at]');
            if (at) at.value = '';
        }
        loadTrip();
    });

    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible' && Date.now() - lastSuccess > REFRESH_MS) refresh();
    });

    schedule();
    // A trip on screen counts as a lookup (the "Get the app" hint comes after two).
    if (new URLSearchParams(location.search).get('from')) countLookup();
    revealPromos(live);
    // Opened from the phone's saved copy (or Back): the times shown are old.
    if (fromSavedCopy()) refresh();
    document.addEventListener('bp:old-page', refresh);
}
