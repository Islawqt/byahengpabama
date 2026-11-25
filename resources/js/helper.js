/*
 * Pabama Helper: a rule-based chat helper (no AI). Topic buttons lead through
 * short flows; typed questions are matched by keywords in English, Tagalog and
 * Bisaya. Answers come from the system itself: the latest checkpoint reports,
 * the fare matrix, announcements and the contacts set by the admin.
 * Loaded only when the Helper button is first tapped (see ui.js).
 */

// Checked in this order: an emergency always comes first.
const KEYWORDS = [
    ['urgent', ['911', 'emergency', 'emerhensya', 'emergensya', 'accident', 'aksidente', 'naaksidente', 'injured', 'nasamdan', 'samad', 'sugat', 'dugo', 'blood', 'fire', 'sunog', 'saklolo', 'holdap', 'hold-up', 'holdup', 'robbery', 'tulisan', 'harass', 'gihasi', 'danger', 'delikado kaayo']],
    ['ticket', ['bp-', 'ticket', 'tiket', 'status sa', 'status ng']],
    ['complaint', ['complaint', 'complain', 'reklamo', 'ireklamo', 'overcharg', 'sobra ang', 'sobra og', 'rude', 'bastos', 'reckless', 'kusog kaayo', 'wala mohunong', 'hindi huminto', 'did not stop', "didn't stop", 'abusado']],
    ['lost', ['lost', 'nawala', 'nawad-an', 'nabilin', 'naiwan', 'wallet', 'pitaka', 'bag ', 'cellphone', 'naiwala']],
    ['discount', ['discount', 'diskwento', 'student', 'estudyante', 'senior', 'pwd', 'tigulang']],
    ['fare', ['fare', 'plete', 'pliti', 'pamasahe', 'price', 'magkano', 'tagpila', 'pila ang', 'pila akong', 'how much', 'bayad']],
    ['bus', ['next bus', 'sunod nga bus', 'susunod na bus', 'asa na', 'nasaan', 'where is', 'kanus-a', 'kailan', 'when', 'arrive', 'moabot', 'darating', 'eta', 'track', 'bus']],
    ['news', ['announcement', 'news', 'balita', 'pahibalo', 'anunsyo', 'advisory', 'abiso', 'schedule']],
    ['contact', ['hotline', 'contact', 'number', 'numero', 'office', 'opisina', 'hours', 'oras', 'email', 'call', 'tawag', 'address']],
];

const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[c]));
const money = (n) => `₱${Number(n).toFixed(2)}`;
const fill = (s, vars) => s.replace(/:([a-z]+)/g, (m, k) => (k in vars ? vars[k] : m));
const tel = (n) => String(n || '').replace(/[^0-9+]/g, '');

let ui = null;

export function toggle(root, opener) {
    if (!ui) ui = build(root);
    if (root.classList.contains('is-open')) ui.hide();
    else ui.show(opener);
}

function build(root) {
    const T = JSON.parse(root.querySelector('[data-helper-text]').textContent);
    const ep = root.dataset;
    let info = null;
    let pending = null; // what the next typed message answers (a step of a flow)

    const panel = document.createElement('section');
    panel.className = 'helper-panel';
    panel.setAttribute('role', 'dialog');
    panel.setAttribute('aria-label', T.title);
    panel.innerHTML = `
        <header class="helper-head">
            <span class="helper-avatar" aria-hidden="true">P</span>
            <div class="helper-who"><p class="helper-name">${esc(T.title)}</p><p class="helper-sub">${esc(T.bot)}</p></div>
            <button type="button" class="helper-close" data-close aria-label="${esc(T.close)}">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
            </button>
        </header>
        <div class="helper-log" aria-live="polite"></div>
        <form class="helper-input">
            <input type="text" maxlength="1000" autocomplete="off" placeholder="${esc(T.placeholder)}" aria-label="${esc(T.placeholder)}">
            <button type="submit" class="btn btn-primary btn-sm">${esc(T.send)}</button>
        </form>`;
    root.append(panel);

    const log = panel.querySelector('.helper-log');
    const form = panel.querySelector('.helper-input');
    const input = form.querySelector('input');
    let opener = null;

    // ------------------------------------------------------------ messages

    function say(html, who = 'bot') {
        const msg = document.createElement('div');
        msg.className = `helper-msg from-${who}`;
        msg.innerHTML = html;
        log.append(msg);
        log.scrollTop = log.scrollHeight;
        return msg;
    }

    function choices(items) {
        // items: [label, handler] pairs. Old buttons stay visible but stop working.
        log.querySelectorAll('.helper-choices button').forEach((b) => { b.disabled = true; });
        const box = document.createElement('div');
        box.className = 'helper-choices';
        items.forEach(([label, handler]) => {
            const b = document.createElement('button');
            b.type = 'button';
            b.className = 'helper-chip';
            b.textContent = label;
            b.addEventListener('click', () => {
                say(esc(label), 'me');
                handler();
            });
            box.append(b);
        });
        log.append(box);
        log.scrollTop = log.scrollHeight;
    }

    function menu(intro = T.more) {
        pending = null;
        say(esc(intro));
        choices(Object.entries(T.topics).map(([key, label]) => [label, () => topic(key)]));
    }

    const backChoice = () => [T.back, () => menu()];

    async function load() {
        if (info) return info;
        const r = await fetch(ep.info, { headers: { Accept: 'application/json' } });
        if (!r.ok) throw new Error('info');
        info = await r.json();
        return info;
    }

    async function withInfo(next) {
        try {
            next(await load());
        } catch (e) {
            say(esc(T.offline));
            menu();
        }
    }

    // ------------------------------------------------------------ topics

    function topic(key) {
        ({
            bus: askBus, fare: askFare, news: showNews, lost: showLost, contact: showContacts,
            discount: showDiscount, complaint: startComplaint, ticket: askTicket, urgent: showUrgent,
        })[key]?.();
    }

    // Next bus: the stop, then the direction (terminals have only one).
    function askBus() {
        withInfo((data) => {
            const stops = data.routes[0]?.stops ?? [];
            say(esc(T.waiting));
            choices(stops.map((s) => [s.name, () => {
                const ways = data.routes.filter((r) => r.stops.findIndex((x) => x.id === s.id) < r.stops.length - 1);
                if (ways.length === 1) return showBuses(ways[0], s);
                say(esc(T.direction));
                choices(ways.map((r) => [fill(T.goingTo, { stop: r.to }), () => showBuses(r, s)]));
            }]).concat([backChoice()]));
        });
    }

    async function showBuses(route, stop) {
        const wait = say(esc(T.checking));
        try {
            const r = await fetch(`${ep.buses}?route=${route.id}&stop=${stop.id}`, { headers: { Accept: 'application/json' } });
            if (!r.ok) throw new Error('buses');
            const data = await r.json();
            wait.remove();
            if (!data.buses.length) {
                say(`${esc(fill(T.noBuses, { stop: data.stop }))}<br><a href="${esc(data.link)}">${esc(T.track)}</a>`);
            } else {
                say(`<strong>${esc(fill(T.busesTo, { stop: data.stop }))}</strong><ul class="helper-list">${data.buses.map((b) => `
                    <li><span class="helper-row"><strong>${esc(b.bus)}</strong> <span class="helper-eta">${esc(b.eta ?? b.status)}</span></span>
                    <span class="helper-small">${esc(b.class)} · ${esc(b.status)}${b.seen ? ` · ${esc(b.seen)}` : ''}</span>
                    ${b.problem ? `<span class="helper-alert">${esc(b.problem)}</span>` : ''}</li>`).join('')}</ul>
                    <a href="${esc(data.link)}">${esc(T.track)}</a>`);
            }
        } catch (e) {
            wait.remove();
            say(esc(T.offline));
        }
        menu();
    }

    // Fare: where they get on and off; the direction is worked out.
    function askFare() {
        withInfo((data) => {
            const stops = data.routes[0]?.stops ?? [];
            say(esc(T.getOn));
            choices(stops.map((from) => [from.name, () => {
                say(esc(T.getOff));
                choices(stops.filter((s) => s.id !== from.id).map((to) => [to.name, () => showFare(data, from, to)]).concat([backChoice()]));
            }]).concat([backChoice()]));
        });
    }

    function showFare(data, from, to) {
        const m = data.fares.find((f) => {
            const ids = f.stops.map((s) => s.id);
            return ids.indexOf(from.id) > -1 && ids.indexOf(from.id) < ids.indexOf(to.id);
        });
        const row = m?.fares[`${from.id}-${to.id}`];
        if (!row) { say(esc(T.same)); menu(); return; }
        const lines = Object.entries(T.classes).filter(([c]) => row[c]).map(([c, label]) => `
            <li><span class="helper-row"><strong>${esc(label)}</strong> <span class="helper-eta">${money(row[c][0])}</span></span>
            <span class="helper-row helper-small">${esc(T.discountLabel)} <strong>${money(row[c][1])}</strong></span></li>`).join('');
        say(`<strong>${esc(fill(T.fareFor, { from: from.name, to: to.name }))}</strong><ul class="helper-list">${lines}</ul>
            <a href="${esc(ep.fares)}">${esc(T.fullMatrix)}</a>`);
        menu();
    }

    function showNews() {
        withInfo((data) => {
            say(data.posts.length
                ? `${esc(T.latest)}<ul class="helper-list">${data.posts.map((p) => `<li><a href="${esc(p.url)}">${esc(p.title)}</a></li>`).join('')}</ul><a href="/announcements">${esc(T.allPosts)}</a>`
                : esc(T.noPosts));
            menu();
        });
    }

    const contactCard = (c) => `<dl class="helper-contacts">${Object.entries(T.labels).filter(([k]) => c[k]).map(([k, label]) => `
        <div><dt>${esc(label)}</dt><dd>${k === 'hotline' && tel(c[k]).length > 6 ? `<a href="tel:${esc(tel(c[k]))}">${esc(c[k])}</a>` : esc(c[k])}</dd></div>`).join('')}</dl>`;

    function showLost() {
        withInfo((data) => { say(`${esc(T.lostText)}${contactCard({ hotline: data.contacts.hotline })}`); menu(); });
    }

    function showContacts() {
        withInfo((data) => { say(contactCard(data.contacts)); menu(); });
    }

    function showDiscount() {
        say(esc(T.discountText));
        menu();
    }

    function showUrgent() {
        withInfo((data) => {
            const hot = tel(data.contacts.hotline);
            say(`<p class="helper-urgent">${esc(T.urgentText)}</p>
                <a class="btn btn-primary btn-sm helper-call" href="tel:911">${esc(T.call911)}</a>
                ${hot.length > 6 ? `<a class="btn btn-secondary btn-sm helper-call" href="tel:${esc(hot)}">${esc(T.callHotline)}: ${esc(data.contacts.hotline)}</a>` : `<p>${esc(T.labels.hotline)}: ${esc(data.contacts.hotline)}</p>`}`);
            menu();
        });
    }

    // Complaint: what happened, bus number, when, details, contact, then a ticket.
    function startComplaint() {
        const c = {};
        say(esc(T.whatHappened));
        choices(Object.entries(T.categories).map(([key, label]) => [label, () => {
            c.category = key;
            ask(T.busNumber, true, (v) => {
                c.bus_number = v;
                ask(T.when, true, (w) => {
                    c.when = w;
                    ask(T.details, false, (d) => {
                        c.details = d;
                        ask(T.contact, true, (k) => { c.contact = k; sendComplaint(c); });
                    }, 5);
                });
            });
        }]).concat([backChoice()]));
    }

    // A question answered by typing; optional ones get a Skip button.
    function ask(question, optional, done, min = 0) {
        say(esc(question));
        pending = (text) => {
            if (text.trim().length < min) { say(esc(T.tooShort)); return; }
            pending = null;
            done(text.trim());
        };
        if (optional) choices([[T.skip, () => { pending = null; done(''); }]]);
        input.focus();
    }

    async function sendComplaint(c) {
        try {
            const r = await fetch(ep.complaints, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': ep.csrf },
                body: JSON.stringify(c),
            });
            if (!r.ok) throw new Error(String(r.status));
            const { ticket } = await r.json();
            say(`<p class="helper-ticket">${esc(fill(T.sent, { ticket }))}</p>`);
        } catch (e) {
            say(esc(T.failed));
        }
        menu();
    }

    function askTicket() {
        say(esc(T.askTicket));
        pending = (text) => { pending = null; checkTicket(text); };
        choices([backChoice()]);
        input.focus();
    }

    async function checkTicket(text) {
        const ticket = (text.match(/bp-\d{4}-\d{1,4}/i)?.[0] ?? text).trim().toUpperCase();
        try {
            const r = await fetch(`${ep.ticket}/${encodeURIComponent(ticket)}`, { headers: { Accept: 'application/json' } });
            if (r.status === 404) { say(esc(T.noTicket)); menu(); return; }
            if (!r.ok) throw new Error('ticket');
            const d = await r.json();
            say(esc(fill(T.ticketStatus, { ticket: d.ticket, status: d.status, time: d.filed })));
        } catch (e) {
            say(esc(T.offline));
        }
        menu();
    }

    // ------------------------------------------------------------ typing

    function match(text) {
        const t = ` ${text.toLowerCase()} `;
        if (/bp-\d{4}-\d{1,4}/i.test(text)) return 'ticket';
        return KEYWORDS.find(([, words]) => words.some((w) => t.includes(w)))?.[0] ?? null;
    }

    form.addEventListener('submit', (e) => {
        e.preventDefault();
        const text = input.value.trim();
        if (!text) return;
        input.value = '';
        say(esc(text), 'me');
        if (pending) { pending(text); return; }
        const key = match(text);
        if (key === 'ticket' && /bp-\d{4}-\d{1,4}/i.test(text)) { checkTicket(text); return; }
        if (key) topic(key);
        else menu(T.notGot);
    });

    // ------------------------------------------------------------ open / close

    function show(from) {
        opener = from ?? null;
        root.classList.add('is-open');
        document.querySelectorAll('[data-helper-open]').forEach((b) => b.setAttribute('aria-expanded', 'true'));
        if (!log.childElementCount) menu(T.hello);
        setTimeout(() => input.focus({ preventScroll: true }), 50);
    }

    function hide() {
        root.classList.remove('is-open');
        document.querySelectorAll('[data-helper-open]').forEach((b) => b.setAttribute('aria-expanded', 'false'));
        opener?.focus({ preventScroll: true });
    }

    panel.querySelector('[data-close]').addEventListener('click', hide);
    panel.addEventListener('keydown', (e) => { if (e.key === 'Escape') hide(); });

    return { show, hide };
}
