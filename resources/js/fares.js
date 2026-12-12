/*
 * Fare calculator (home page and Fares page). The passenger only says where
 * they get on and off; the direction is the route on which the first stop
 * comes before the second. The server sends every fare; this looks them up.
 */
import { canLocate, here, nearestStop } from './locate.js';

const money = (n) => `₱${Number(n).toFixed(2)}`;
const esc = (v) => String(v).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[c]));

document.querySelectorAll('[data-fare-calc]').forEach((form) => {
    const data = JSON.parse(form.querySelector('[data-fare-data]').textContent);
    const field = (name) => form.querySelector(`[data-fc="${name}"]`);
    const result = field('result');
    const swap = field('swap');
    if (swap) swap.hidden = false;

    // How many are riding (1 regular to start). Never fewer than 1 person in all.
    const count = { regular: 1, discount: 0 };
    const people = field('people');
    if (people) {
        people.hidden = false;
        people.addEventListener('click', (event) => {
            const button = event.target.closest('[data-step]');
            if (!button) return;
            const key = button.dataset.for;
            count[key] = Math.min(20, Math.max(0, count[key] + Number(button.dataset.step)));
            if (count.regular + count.discount === 0) count[key] = 1;
            people.querySelectorAll('[data-count]').forEach((out) => { out.textContent = count[out.dataset.count]; });
            show();
        });
    }

    // The direction in which "from" comes before "to".
    function routeFor(from, to) {
        return data.matrices.find((m) => {
            const ids = m.stops.map((s) => String(s.id));
            const a = ids.indexOf(from);
            const b = ids.indexOf(to);
            return a > -1 && b > -1 && a < b;
        });
    }

    function show() {
        const from = field('from').value;
        const to = field('to').value;
        if (!from || !to) {
            result.innerHTML = `<p class="fare-calc-note">${esc(data.pick)}</p>`;
            list();
            return;
        }
        if (from === to) {
            result.innerHTML = `<p class="fare-calc-note">${esc(data.same)}</p>`;
            return;
        }
        const m = routeFor(from, to);
        const row = m?.fares[`${from}-${to}`];
        if (!row) { result.innerHTML = ''; return; }
        field('route').value = m.id;

        const type = form.querySelector('[data-fc="type"]:checked')?.value ?? 'all';
        const classes = Object.keys(data.labels).filter((c) => row[c] && (type === 'all' || type === c));
        const name = (id) => m.stops.find((s) => String(s.id) === id)?.name ?? '';
        result.innerHTML = `<p class="fare-calc-trip">${esc(name(from))} → ${esc(name(to))} · ${esc(data.km.replace('__KM__', row.km))}</p>` + classes.map((c) => `
            <div class="fare-calc-row">
                <div class="fare-calc-main">
                    <span class="fare-calc-class">${esc(data.labels[c])}</span>
                    <span class="fare-calc-amount num">${money(row[c][0])}</span>
                </div>
                <div class="fare-calc-disc">
                    <span>${esc(data.discount)}</span>
                    <strong class="num">${money(row[c][1])}</strong>
                </div>${total(row[c])}
            </div>`).join('');
        list();
    }

    // "Total for 3 people  ₱101.36", with how it adds up (2 × ₱36.20 + 1 × ₱28.96).
    function total([regular, discounted]) {
        const n = count.regular + count.discount;
        if (n === 1 && count.regular === 1) return '';
        const parts = [];
        if (count.regular) parts.push(`${count.regular} × ${money(regular)}`);
        if (count.discount) parts.push(`${count.discount} × ${money(discounted)}`);
        const sum = count.regular * regular + count.discount * discounted;
        return `<div class="fare-calc-total"><span>${esc(data.total.replace(':count', n))}<small>${esc(parts.join(' + '))}</small></span><strong class="num">${money(sum)}</strong></div>`;
    }

    // Phones (Fares page): every fare from the stop where they get on, as a
    // short list instead of the wide table. Follows "Where will you get on?".
    function list() {
        const box = document.querySelector('[data-fare-list]');
        if (!box) return;
        const m = data.matrices.find((x) => String(x.id) === box.dataset.route);
        if (!m) return;
        const ids = m.stops.map((s) => String(s.id));
        let from = field('from').value;
        if (ids.indexOf(from) < 0 || ids.indexOf(from) === ids.length - 1) from = ids[0];
        const cls = box.dataset.class;
        const name = m.stops.find((s) => String(s.id) === from)?.name ?? '';
        const rows = m.stops.slice(ids.indexOf(from) + 1).map((s) => {
            const fare = m.fares[`${from}-${s.id}`]?.[cls];
            return fare ? `<li><span>${esc(s.name)}</span><span class="fares-from-price"><strong class="num">${money(fare[0])}</strong><small class="num">${money(fare[1])}</small></span></li>` : '';
        }).join('');
        box.innerHTML = `<p class="fares-from-title">${esc(data.listFrom.replace(':stop', name))}</p>
            <p class="field-hint">${esc(data.listHint)}</p>
            <ul class="fares-from-list card"><li class="fares-from-head" aria-hidden="true"><span>${esc(data.listHead)}</span><span class="fares-from-price"><span>${esc(data.listRegular)}</span><small>${esc(data.listDiscount)}</small></span></li>${rows}</ul>`;
    }

    swap?.addEventListener('click', () => {
        const from = field('from');
        const to = field('to');
        [from.value, to.value] = [to.value, from.value];
        show();
    });

    form.addEventListener('change', (event) => {
        if (event.target.dataset.fc === 'type') document.cookie = `bus_type=${event.target.value}; path=/; max-age=31536000; samesite=lax`;
        show();
    });
    form.addEventListener('submit', (event) => event.preventDefault());

    // Use my location: "Where will you get on?" becomes the nearest stop.
    const locate = field('locate');
    if (locate && canLocate()) {
        locate.hidden = false;
        locate.addEventListener('click', async () => {
            const error = field('locate-error');
            const label = locate.querySelector('span');
            const was = label.textContent;
            error.hidden = true;
            locate.disabled = true;
            label.textContent = data.finding;
            try {
                const stop = nearestStop(await here(), data.matrices[0]?.stops || []);
                if (!stop) throw new Error('far');
                field('from').value = String(stop.id);
                if (field('to').value === field('from').value) field('to').value = '';
                show();
            } catch (e) {
                error.textContent = data[e === 'denied' ? 'denied' : (e?.message === 'far' ? 'far' : 'failed')];
                error.hidden = false;
            } finally {
                locate.disabled = false;
                label.textContent = was;
            }
        });
    }

    show();
});
