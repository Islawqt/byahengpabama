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
    const headers = { 'X-Requested-With': kind };
    // The 30-second check says what it shows; nothing changed = empty answer (204).
    if (kind === 'refresh' && live?.dataset.version) headers['X-Live-Version'] = live.dataset.version;
    const response = await fetch(url, { headers, credentials: 'same-origin', cache: 'no-store' });
    if (response.status === 204) {
        const updated = response.headers.get('X-Updated');
        return { same: true, updated: updated ? decodeURIComponent(updated) : null };
    }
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
        if (doc.same) {
            const label = live.querySelector('[data-updated]');
            if (label && doc.updated) label.textContent = doc.updated;
            lastSuccess = Date.now();
            setStale(false);
            document.dispatchEvent(new Event('live:ok'));
            return;
        }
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
        document.dispatchEvent(new Event('live:ok'));
    } catch (e) {
        setStale(true);
        document.dispatchEvent(new Event('live:fail'));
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

// ---------- Trip: set From/To and load it; direction is automatic ----------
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
    closeSuggest();
    loadTrip();
}

// ---------- Search like a map app: "Your location" and "Where to?" ----------
const fold = (text) => String(text || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');

function enhanceTrip() {
    const box = form.querySelector('[data-trip-search]');
    if (!box) return;
    box.hidden = false;
    // Phones: the first tap shows the list of places without the keyboard
    // (most people just pick one); tapping the box again opens the keyboard.
    if (matchMedia('(pointer: coarse)').matches) {
        box.querySelectorAll('[data-trip-q]').forEach((input) => { input.readOnly = true; });
    }
    form.classList.add('has-card');
    const d = box.dataset;

    // Remember this stop and this trip on the phone (never sent anywhere).
    if (d.from) save(LAST, { r: d.route, id: d.from, name: d.fromName });
    if (d.from && d.to) {
        save(TRIPS, [{ r: d.route, f: d.from, t: d.to, fn: d.fromName, tn: d.toName },
            ...read(TRIPS, []).filter((x) => !(x.f === d.from && x.t === d.to))].slice(0, 4));
    }
    showRecent(d);
}

// Recent trips as chips under the bus type (not in the search list).
function showRecent(d) {
    const wrap = form.querySelector('[data-recent-trips]');
    if (!wrap) return;
    const trips = read(TRIPS, []).filter((x) => x && x.f && x.t && !(x.f === d.from && x.t === d.to)).slice(0, 3);
    const chips = wrap.querySelector('.recent-trips-chips');
    chips.replaceChildren(...trips.map((x) => {
        const b = document.createElement('button');
        b.type = 'button';
        b.className = 'recent-trip';
        b.setAttribute('role', 'listitem');
        // Short names so two or three chips fit: "CDO Agora → CMU Gate".
        const short = (n) => String(n || '').replace(/ (Waiting Shed|Terminal)$/i, '');
        b.textContent = `${short(x.fn)} → ${short(x.tn)}`;
        b.title = `${x.fn} → ${x.tn}`;
        b.addEventListener('click', () => setTrip({ route: x.r, from: x.f, to: x.t }));
        return b;
    }));
    chips.setAttribute('aria-label', wrap.dataset.label);
    wrap.hidden = !trips.length;
}

function suggest(input) {
    const box = form.querySelector('[data-trip-search]');
    const list = form.querySelector('#trip-suggest');
    if (!box || !list) return;
    const places = JSON.parse(box.querySelector('[data-trip-places]').textContent);
    const t = places.t;
    const which = input.dataset.tripQ;
    const d = box.dataset;
    const other = which === 'from' ? d.to : d.from;
    const q = fold(input.value);
    // Typing the name it already shows (or nothing) lists everything.
    const shown = which === 'from' ? fold(d.fromName) : fold(d.toName);
    const words = q && q !== shown && !q.startsWith(fold(t.near.replace('__S__', ''))) ? q.split(/\s+/) : [];

    // Stops whose own name matches come first, then ones matched by a nearby place.
    const score = (s) => (fold(s.name).startsWith(q) ? 0 : words.every((w) => fold(s.name).includes(w)) ? 1 : 2);
    const matches = places.stops.filter((s) => String(s.id) !== String(other)
        && words.every((w) => fold(`${s.name} ${s.also}`).includes(w)))
        .sort((a, b) => (words.length ? score(a) - score(b) : 0));

    const rows = [];
    if (input.readOnly) rows.push({ hint: true, html: `<span class="trip-suggest-hint">${esc(t.type)}</span>` });
    // Only stops here: no saved trips, so a stray tap can't jump to another trip.
    const row = (s) => {
        const meta = [t[s.kind], t.km.replace('__KM__', s.km)].concat(s.next ? [t.next.replace('__T__', s.next)] : []).join(' · ');
        rows.push({ stop: s, html: `<span class="trip-suggest-icon is-${s.kind}" aria-hidden="true"></span><span><b>${esc(s.name)}</b><small>${esc(meta)}</small></span>` });
    };
    if (words.length) {
        matches.slice(0, 8).forEach(row);
    } else {
        // Empty box: every stop, in two groups (each in route order).
        const main = matches.filter((s) => s.kind !== 'shed');
        const sheds = matches.filter((s) => s.kind === 'shed');
        [[t.gMain, main], [t.gSheds, sheds]].forEach(([title, list]) => {
            if (!list.length) return;
            rows.push({ hint: true, group: true, html: `<span class="trip-suggest-group">${esc(title)}</span>` });
            list.forEach(row);
        });
    }

    list.replaceChildren(...(rows.length ? rows : [{ none: true, html: `<span><b>${esc(t.none)}</b><small>${esc(t.try)}</small></span>` }]).map((row, i) => {
        const li = document.createElement('li');
        li.id = `trip-opt-${i}`;
        li.className = row.group ? 'trip-suggest-item is-group' : 'trip-suggest-item';
        li.setAttribute('role', row.none || row.hint ? 'presentation' : 'option');
        li.innerHTML = row.html;
        if (row.stop) li.dataset.stop = row.stop.id;
        return li;
    }));
    list.dataset.for = which;
    list.hidden = false;
    input.setAttribute('aria-expanded', 'true');
    input.removeAttribute('aria-activedescendant');
}

function closeSuggest() {
    const list = form.querySelector('#trip-suggest');
    if (!list || list.hidden) return;
    list.hidden = true;
    form.querySelectorAll('[data-trip-q]').forEach((i) => { i.setAttribute('aria-expanded', 'false'); i.removeAttribute('aria-activedescendant'); });
}

function choose(li) {
    const d = form.querySelector('[data-trip-search]').dataset;
    const which = form.querySelector('#trip-suggest').dataset.for;
    closeSuggest();
    // Let go of the box, so the list doesn't open again when the trip loads.
    if (document.activeElement?.matches('[data-trip-q]')) document.activeElement.blur();
    if (!li.dataset.stop) return;
    if (which === 'from') setTrip({ from: li.dataset.stop, to: d.to !== li.dataset.stop ? d.to : '' });
    else setTrip({ from: d.from, to: li.dataset.stop });
}

function esc(text) {
    return String(text ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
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

    // A page the phone had saved can show the bus type from before; the
    // passenger's latest choice is in the bus_type cookie, so follow that.
    const savedType = (document.cookie.match(/(?:^|; )bus_type=([a-z]+)/) || [])[1];
    const shownType = form.querySelector('[name="type"]:checked');
    if (savedType && shownType && shownType.value !== savedType) {
        const radio = form.querySelector(`[name="type"][value="${savedType}"]`);
        if (radio) { radio.checked = true; loadTrip(); }
    }

    // The search: suggestions as you type; arrows, Enter and Esc work too.
    form.addEventListener('focusin', (event) => {
        const input = event.target.closest('[data-trip-q]');
        if (input) { input.select(); suggest(input); }
    });
    form.addEventListener('input', (event) => {
        const input = event.target.closest('[data-trip-q]');
        if (input) suggest(input);
    });
    form.addEventListener('keydown', (event) => {
        const input = event.target.closest('[data-trip-q]');
        const list = form.querySelector('#trip-suggest');
        if (!input || !list || list.hidden) return;
        const items = [...list.querySelectorAll('[role="option"]')];
        const at = items.findIndex((li) => li.id === input.getAttribute('aria-activedescendant'));
        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            const next = items[(at + (event.key === 'ArrowDown' ? 1 : -1) + items.length) % items.length];
            items.forEach((li) => li.classList.toggle('is-active', li === next));
            if (next) { input.setAttribute('aria-activedescendant', next.id); next.scrollIntoView({ block: 'nearest' }); }
        } else if (event.key === 'Enter') {
            event.preventDefault();
            const pick = items[at] || items[0]; // Enter takes the top match
            if (pick) choose(pick);
        } else if (event.key === 'Escape') {
            closeSuggest();
        }
    });
    form.addEventListener('mousedown', (event) => {
        // Pick before the input loses focus (a tap on the list).
        const li = event.target.closest('#trip-suggest [role="option"]');
        if (li) { event.preventDefault(); choose(li); }
    });
    document.addEventListener('click', (event) => {
        if (!event.target.closest('[data-trip-search]')) closeSuggest();
    });
    // Second tap on a search box (its list is already open): now the keyboard.
    // "Already open" is decided when the finger lands, before this tap focuses it.
    form.addEventListener('pointerdown', (event) => {
        const input = event.target.closest('[data-trip-q]');
        if (input) input.dataset.again = input.matches(':focus') ? '1' : '';
    });
    form.addEventListener('click', (event) => {
        const input = event.target.closest('[data-trip-q]');
        if (!input || !input.readOnly || input.dataset.again !== '1') return;
        if (form.querySelector('#trip-suggest')?.dataset.for !== input.dataset.tripQ) return;
        input.readOnly = false;
        input.blur();
        input.focus();
        input.select();
    });
    form.addEventListener('focusout', (event) => {
        const input = event.target.closest('[data-trip-q]');
        if (input && matchMedia('(pointer: coarse)').matches) setTimeout(() => { if (!input.matches(':focus')) input.readOnly = true; }, 0);
    });
    form.addEventListener('click', (event) => {
        if (event.target.closest('[data-trip-clear]')) setTrip({ from: '', to: '' });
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
            closeSuggest();
            loadTrip();
        } catch (e) {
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
        // The search boxes fire "change" when they lose focus; they load the
        // trip themselves when a place is picked, so ignore that.
        if (event.target.matches('[data-trip-q]')) return;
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
