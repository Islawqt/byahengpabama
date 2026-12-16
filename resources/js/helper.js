/*
 * Ally, the chat helper: a rule-based chat helper (no AI). Topic tiles
 * and chips lead through short flows; typed questions are matched by keywords in
 * English, Tagalog and Bisaya. Answers come from the system itself: the latest
 * checkpoint reports, the fare matrix, announcements and the contacts set by
 * the admin. Loaded only when the chat button is first tapped (see ui.js).
 */

import { appKind } from './app-promo.js';

// Checked in this order: an emergency always comes first.
const KEYWORDS = [
    ['urgent', ['911', 'emergency', 'emerhensya', 'emergensya', 'accident', 'aksidente', 'naaksidente', 'injured', 'nasamdan', 'samad', 'sugat', 'dugo', 'blood', 'fire', 'sunog', 'saklolo', 'holdap', 'hold-up', 'holdup', 'robbery', 'tulisan', 'harass', 'gihasi', 'danger', 'delikado kaayo']],
    ['ticket', ['bp-', 'lf-', 'ticket', 'tiket', 'status sa', 'status ng']],
    ['complaint', ['complaint', 'complain', 'reklamo', 'ireklamo', 'overcharg', 'sobra ang', 'sobra og', 'rude', 'bastos', 'reckless', 'kusog kaayo', 'wala mohunong', 'hindi huminto', 'did not stop', "didn't stop", 'abusado']],
    ['lost', ['lost', 'nawala', 'nawad-an', 'nabilin', 'naiwan', 'wallet', 'pitaka', 'bag ', 'cellphone', 'naiwala']],
    // A fare question that mentions students still wants the fare (the card shows the discount).
    // Questions about ByahengPabama itself, before fare/bus so "is it free" or "how do you know" are not read as a trip.
    ['whoMade', ['who made', 'who created', 'who built', 'who developed', 'sino gumawa', 'sino ang gumawa', 'kinsa naghimo', 'kinsay naghimo', 'capstone']],
    ['whatIs', ['what is byahengpabama', 'what is this', 'what\'s this', 'ano ito', 'ano ba ito', 'ano ang byahengpabama', 'unsa ni', 'unsa ning', 'unsa ang byahengpabama']],
    ['privacy', ['privacy', 'my data', 'personal info', 'track me', 'tracking me', 'datos', 'impormasyon ko', 'akong impormasyon', 'safe ba']],
    ['app', ['apk', 'download', 'install', 'android app', 'the app', 'an app', 'app ba', 'app sa', 'app ng', 'app nyo', 'app ninyo', 'home screen', 'homescreen']],
    ['free', ['free', 'libre', 'walay bayad', 'walang bayad', 'account', 'sign up', 'signup', 'register']],
    ['howWorks', ['how does it work', 'how does this work', 'how do you know', 'paano gumagana', 'paano mo nalalaman', 'paano mo alam', 'unsaon pagtrabaho', 'unsaon nimo pagkahibalo', 'accurate', 'tama ba', 'sakto ba', 'gps']],
    ['fare', ['fare', 'plete', 'pliti', 'pamasahe', 'price', 'magkano', 'tagpila', 'pila ang', 'pila akong', 'how much', 'bayad']],
    ['discount', ['discount', 'diskwento', 'student', 'estudyante', 'senior', 'pwd', 'tigulang']],
    // Trip words ("naa pay byahe karong gabii?", "may biyahe pa?", "last trip") are bus questions too.
    ['bus', ['next bus', 'sunod nga bus', 'susunod na bus', 'asa na', 'nasaan', 'where is', 'kanus-a', 'kailan', 'when', 'arrive', 'moabot', 'abot', 'darating', 'dating', 'unsa oras', 'anong oras', 'what time', 'eta', 'track', 'bus',
        'byahe', 'biyahe', 'trip', 'last bus', 'ulahing', 'katapusang', 'huling', 'naa pay', 'may bus pa', 'meron pa', 'mayroon pa', 'mobiya', 'molarga', 'aalis', 'lalarga', 'leave', 'depart', 'tonight', 'gabii', 'ngayong gabi', 'mamaya', 'unya']],
    ['news', ['announcement', 'news', 'balita', 'pahibalo', 'anunsyo', 'advisory', 'abiso', 'schedule']],
    ['contact', ['hotline', 'contact', 'number', 'numero', 'office', 'opisina', 'hours', 'oras', 'email', 'call', 'tawag', 'address']],
    ['thanks', ['thank', 'salamat', 'tenkyu', 'thx', ' ty ']],
    ['about', ['who are you', 'what are you', 'sino ka', 'ano ka', 'kinsa ka', 'unsa ka', 'what can you do', 'ano kaya mo', 'ano ang kaya', 'unsa imong mahimo', 'unsay imong mahimo', 'your name', 'pangalan mo', 'imong ngalan', 'robot', 'bot ka', 'tao ka', 'tawo ka', 'real person']],
    ['howareyou', ['how are you', 'kumusta ka', 'kamusta ka', 'musta ka', 'kumusta ikaw', 'kamusta ikaw', 'okay ka lang', 'ok ra ka']],
    ['hello', ['hello', 'hi ', 'hey', 'kumusta', 'kamusta', 'maayong', 'magandang', 'kuya', 'ate ally']],
];

// Questions about the site itself ("where is the bus tracking", "language").
// Only passenger pages: staff areas get a polite no. `page` is the page the
// part lives on (a key of T.pages); null = on every page.
const PLACES = {
    track: { page: 'passenger', sel: ['[data-tour="direction"]', '[data-tour="buses"]', '.tabbar a[data-place="track"]'], words: ['bus tracking', 'track a bus', 'tracking', 'track the bus', 'i-track', 'tracker'] },
    route: { page: 'passenger', sel: ['[data-tour="route"]'], words: ['route map', 'mapa', ' map '] },
    fare: { page: 'fares', sel: ['[data-tour="calc"]'], words: ['fare calculator', 'calculator', 'calculate', 'kalkulator'] },
    matrix: { page: 'fares', sel: ['[data-tour="matrix-options"]', '.matrix-wrap'], words: ['fare matrix', 'matrix', 'fare table', 'fare list'] },
    news: { page: 'announcements', sel: ['[data-tour="categories"]', '.post-card'], words: ['announcement page', 'announcements page', 'news page', 'where are the announcements', 'asa ang pahibalo', 'nasaan ang anunsyo'] },
    lost: { page: 'passenger', sel: ['.help-box'], words: ['lost and found', 'lost-and-found', 'lost & found'] },
    lang: { page: null, sel: ['.pick-lang'], words: ['language', 'lengguahe', 'lenguahe', 'linggwahe', 'wika', 'pinulongan', 'tagalog', 'bisaya', 'cebuano', 'english', 'translate', 'filipino'] },
    theme: { page: null, sel: ['.theme-switch'], words: ['dark mode', 'light mode', 'night mode', 'dark theme', 'light theme', 'theme', 'tema'] },
    help: { page: null, sel: ['.help-btn'], words: ['help tour', 'tour', 'tutorial', 'guide me', 'how to use', 'paano gamitin', 'unsaon paggamit', 'unsaon pag gamit', 'giya', 'gabay'] },
    privacy: { page: null, sel: ['.app-footer a[href$="/privacy"]', 'a[href$="/privacy"]'], words: ['privacy', 'personal data', 'my data'] },
};
const RESTRICTED = ['admin', 'dashboard', 'log in', 'login', 'mag login', 'sign in', 'inspector', 'password', 'staff page', 'staff account', 'complaints list', 'backend'];
const SHOW_KEY = 'bp-kondi-show';

function visible(el) {
    if (!el) return false;
    const r = el.getBoundingClientRect();
    return r.width > 0 && r.height > 0 && getComputedStyle(el).visibility !== 'hidden';
}

// Point at a part of the page: scroll to it and ring it for a few seconds.
export function spotlight(key) {
    const place = PLACES[key];
    const el = place?.sel.map((q) => [...document.querySelectorAll(q)].find(visible)).find(Boolean);
    if (!el) return false;
    document.querySelectorAll('.kondi-spot').forEach((x) => x.classList.remove('kondi-spot'));
    el.scrollIntoView({ behavior: calmMotion() ? 'auto' : 'smooth', block: 'center' });
    el.classList.add('kondi-spot');
    const end = () => { el.classList.remove('kondi-spot'); document.removeEventListener('pointerdown', end, true); };
    setTimeout(end, 6000);
    setTimeout(() => document.addEventListener('pointerdown', end, true), 300);
    return true;
}
const calmMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches || document.documentElement.classList.contains('lite'); // Lite mode too

// Words that give away the language of a typed message. Words Tagalog and
// Bisaya share (salamat, gusto, mga, sa, ko, mo, wala, pila, lagi, nako, nag)
// are left out, so a Tagalog question is never answered in Bisaya.
const LANG_WORDS = {
    ceb: ['tabang', 'tabangi', 'naaksidente', 'nabilin', 'kaayo', 'unsa', 'unsay', 'asa', 'tagpila', 'pilay', 'nimo', 'imong', 'akong', 'karon', 'gikan', 'padung', 'padulong', 'naa', 'kanus-a', 'unsaon', 'ganina', 'ugma', 'diri', 'didto', 'plete', 'pliti', 'nganong', 'ngano', 'dili', 'mosakay', 'manaog', 'moabot', 'kaayo', 'ug', 'hangtod', 'nabilin', 'kinsa', 'sab', 'pud', 'bitaw', 'unta', 'kini', 'kana', 'adto', 'muabot', 'mohawa', 'molarga', 'mao', 'gyud', 'jud', 'atong'],
    fil: ['ano', 'anong', 'saan', 'saang', 'nasaan', 'nasa', 'magkano', 'ikaw', 'ngayon', 'galing', 'papunta', 'pupunta', 'mayroon', 'meron', 'kailan', 'ng', 'po', 'opo', 'pamasahe', 'dito', 'doon', 'diyan', 'dyan', 'bukas', 'kanina', 'paano', 'hindi', 'sasakay', 'bababa', 'darating', 'dadaan', 'aalis', 'naman', 'ba', 'hanggang', 'naiwan', 'sino', 'yung', 'iyong', 'nang', 'kasi', 'talaga', 'ito', 'iyan', 'yan', 'kayo', 'natin', 'namin', 'gaano', 'ilan', 'alin', 'muna', 'sana', 'nawala', 'nakita', 'bang', 'papuntang', 'pauwi', 'nandito', 'nandiyan'],
    en: ['the', 'what', 'where', 'how', 'much', 'when', 'is', 'are', 'from', 'please', 'next', 'my', 'can', 'i', 'does', 'will', 'thanks', 'which', 'going', 'left', 'there', 'you', 'your', 'who'],
};

export function detectLang(text) {
    const words = String(text).toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').split(/[^a-z-]+/).filter(Boolean);
    const score = Object.fromEntries(Object.entries(LANG_WORDS).map(([code, list]) => [code, words.filter((w) => list.includes(w)).length]));
    const [best, second] = Object.entries(score).sort((a, b) => b[1] - a[1]);
    return best[1] >= 1 && best[1] > second[1] ? best[0] : null;
}

// Small line icons for the four tiles.
const ICONS = {
    bus: '<path d="M6 17h12M5 6.5A2.5 2.5 0 0 1 7.5 4h9A2.5 2.5 0 0 1 19 6.5V17H5Z"/><path d="M5 11h14M7.5 20v-3M16.5 20v-3"/><circle cx="8" cy="14" r=".6"/><circle cx="16" cy="14" r=".6"/>',
    fare: '<path d="M4 7.5A1.5 1.5 0 0 1 5.5 6h13A1.5 1.5 0 0 1 20 7.5V10a2 2 0 0 0 0 4v2.5a1.5 1.5 0 0 1-1.5 1.5h-13A1.5 1.5 0 0 1 4 16.5V14a2 2 0 0 0 0-4Z"/><path d="M14 6v12" stroke-dasharray="2 2"/>',
    news: '<path d="M4 10v4a1 1 0 0 0 1 1h2l6 4V5L7 9H5a1 1 0 0 0-1 1Z"/><path d="M17 9a4 4 0 0 1 0 6"/>',
    complaint: '<path d="M4 5.5A1.5 1.5 0 0 1 5.5 4h13A1.5 1.5 0 0 1 20 5.5v9a1.5 1.5 0 0 1-1.5 1.5H10l-4 4v-4h-.5A1.5 1.5 0 0 1 4 14.5Z"/><path d="M12 7.5v3.5M12 13.5h.01"/>',
};
const svg = (d) => `<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">${d}</svg>`;

// A text, or one of a few versions of it.
const pick = (v) => (Array.isArray(v) ? v[Math.floor(Math.random() * v.length)] : v);
const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[c]));
const money = (n) => `₱${Number(n).toFixed(2)}`;
const fill = (s, vars) => s.replace(/:([a-z]+)/g, (m, k) => (k in vars ? vars[k] : m));
const tel = (n) => String(n || '').replace(/[^0-9+]/g, '');
const calm = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches || document.documentElement.classList.contains('lite'); // Lite mode too
const pause = (ms) => new Promise((r) => { setTimeout(r, calm() ? 0 : ms); });

let ui = null;

// The conversation is kept on this phone only (localStorage) for a day, so it
// survives page changes and closing the browser. Whether the chat was left
// open is kept per tab (sessionStorage), so a new visit starts with it closed.
const STORE = 'bp-kondi-chat';
const OPEN = 'bp-kondi-open';
const KEEP_MS = 24 * 60 * 60 * 1000;
const stored = () => {
    try {
        const data = JSON.parse(localStorage.getItem(STORE));
        return data && Date.now() - data.at < KEEP_MS ? data : null;
    } catch (e) { return null; }
};
const wasOpen = () => { try { return sessionStorage.getItem(OPEN) === '1'; } catch (e) { return false; } };

export function toggle(root, opener) {
    if (!ui) ui = build(root);
    if (root.classList.contains('is-open')) ui.hide();
    else ui.show(opener);
}

// On page load: reopen the chat if it was open on the previous page.
export function resume(root) {
    if (!wasOpen() || root.classList.contains('is-open')) return;
    if (!ui) ui = build(root);
    ui.show(null, false);
}

function build(root) {
    // Ally's words. They switch to the language the passenger writes
    // in (Tagalog, Bisaya or English), even if the site is in another one.
    let T = JSON.parse(root.querySelector('[data-helper-text]').textContent);
    const SITE = T.lang;
    const texts = { [SITE]: T };
    async function useLang(code) {
        if (!code || code === T.lang) return;
        try {
            texts[code] ??= await fetch(`${ep.text}/${code}`, { headers: { Accept: 'application/json' } }).then((r) => (r.ok ? r.json() : Promise.reject()));
            T = texts[code];
            input.placeholder = T.placeholder;
        } catch (e) { /* keep the current language */ }
    }
    const ep = root.dataset;
    let info = null;
    // What the chat last answered, so a follow-up ("how about Valencia?",
    // "aircon?") is understood. Kept only while the chat is open.
    let ctx = { topic: null, from: null, to: null, cls: null, disc: false };
    const said = []; // the passenger's last messages (sent to the AI as context)
    let pending = null; // what the next typed message answers (a step of a flow)
    let queue = Promise.resolve(); // bot replies come out one at a time
    let lastBot = 0;

    // A complaint or ticket question in progress is remembered for this tab.
    const DRAFT = 'bp-kondi-draft';
    function readDraft() { try { return JSON.parse(sessionStorage.getItem(DRAFT)); } catch (e) { return null; } }
    function writeDraft(d) { try { if (d) sessionStorage.setItem(DRAFT, JSON.stringify(d)); else sessionStorage.removeItem(DRAFT); } catch (e) { /* off */ } }
    const STEPS = [['bus_number', 'busNumber', true, 0], ['when', 'when', true, 0], ['details', 'details', false, 5], ['contact', 'contact', true, 0]];


    const logo = `<span class="helper-avatar" aria-hidden="true"><img src="${esc(T.logo)}" alt=""></span>`;

    // Voice input: passengers can say their question (speech recognition),
    // where the browser supports it. Screen readers read the replies, since the
    // conversation is a live region.
    const Hear = window.SpeechRecognition || window.webkitSpeechRecognition || null;

    const panel = document.createElement('section');
    panel.className = 'helper-panel';
    panel.setAttribute('role', 'dialog');
    panel.setAttribute('aria-label', T.title);
    panel.innerHTML = `
        <header class="helper-head">
            ${logo}
            <div class="helper-who"><p class="helper-name">${esc(T.title)}</p><p class="helper-sub">${esc(T.bot)}</p></div>
            <button type="button" class="helper-icon-btn" data-home aria-label="${esc(T.home)}" title="${esc(T.home)}">
                ${svg('<rect x="4" y="4" width="6.5" height="6.5" rx="1.5"/><rect x="13.5" y="4" width="6.5" height="6.5" rx="1.5"/><rect x="4" y="13.5" width="6.5" height="6.5" rx="1.5"/><rect x="13.5" y="13.5" width="6.5" height="6.5" rx="1.5"/>')}
            </button>
            <button type="button" class="helper-icon-btn" data-close aria-label="${esc(T.close)}" title="${esc(T.close)}">
                ${svg('<path d="M6 6l12 12M18 6 6 18"/>')}
            </button>
            <dl class="helper-stats" hidden></dl>
        </header>
        <div class="helper-banner" hidden></div>
        <div class="helper-log" aria-live="polite"></div>
        <form class="helper-input">
            <input type="text" maxlength="1000" autocomplete="off" enterkeyhint="send" placeholder="${esc(T.placeholder)}" aria-label="${esc(T.placeholder)}">
            ${Hear ? `<button type="button" class="helper-mic" data-mic aria-pressed="false" aria-label="${esc(T.speak)}" title="${esc(T.speak)}">
                ${svg('<rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5.5 11a6.5 6.5 0 0 0 13 0M12 17.5V21"/>')}
            </button>` : ''}
            <button type="submit" class="helper-send" aria-label="${esc(T.send)}" title="${esc(T.send)}">
                ${svg('<path d="M5 12h13M13 6l6 6-6 6"/>')}
            </button>
        </form>`;
    root.append(panel);

    const log = panel.querySelector('.helper-log');
    const stats = panel.querySelector('.helper-stats');
    const banner = panel.querySelector('.helper-banner');
    const STOP = 'bp-ally-stop';
    const HIDE = 'bp-ally-banner';
    const today = () => new Date().toISOString().slice(0, 10);
    let myStop = (() => { try { return sessionStorage.getItem(STOP) || ''; } catch (e) { return ''; } })();

    // Header numbers (buses on the road, your stop once chosen, new news) and
    // the newest news as a banner the passenger can hide for the day.
    function paintHeader(data = info) {
        if (!data) return;
        const n = data.onRoad ?? 0;
        const box = (label, value, cls = '') => `<div class="helper-stat ${cls}"><dt>${esc(label)}</dt><dd>${esc(value)}</dd></div>`;
        stats.innerHTML = box(T.onRoad, `${n} ${n === 1 ? T.busOne : T.busMany}`)
            + (myStop ? box(T.yourStop, myStop) : '')
            + box(T.newsLabel, data.newNews ? fill(T.newCount, { n: data.newNews }) : T.noneNew, data.newNews ? 'is-new' : '');
        stats.hidden = false;
        let hidden = '';
        try { hidden = localStorage.getItem(HIDE) || ''; } catch (e) { /* private mode */ }
        const b = data.banner;
        if (b && hidden !== `${b.id}:${today()}`) {
            banner.innerHTML = `${svg('<path d="M12 4 2.8 19.5h18.4Z"/><path d="M12 10v4M12 17h.01"/>')}
                <a href="${esc(b.url)}"><strong>${esc(b.title)}</strong> ${esc(b.text)}</a>
                <button type="button" data-hide-banner aria-label="${esc(T.hideToday)}" title="${esc(T.hideToday)}">${svg('<path d="M6 6l12 12M18 6 6 18"/>')}</button>`;
            banner.hidden = false;
            banner.querySelector('[data-hide-banner]').addEventListener('click', () => {
                try { localStorage.setItem(HIDE, `${b.id}:${today()}`); } catch (e) { /* private mode */ }
                banner.hidden = true;
            });
        } else {
            banner.hidden = true;
        }
    }

    function setStop(name) {
        myStop = name;
        try { sessionStorage.setItem(STOP, name); } catch (e) { /* private mode */ }
        paintHeader();
    }
    const form = panel.querySelector('.helper-input');
    const input = form.querySelector('input');
    let opener = null;
    // Phones: no automatic typing focus (the keyboard would jump up and hide
    // the chat); the passenger taps the box when they want to type.
    const touch = window.matchMedia('(pointer: coarse)').matches;

    // Keep the chat above the on-screen keyboard: size it to the part of the
    // screen that is still visible (visualViewport), on phones that need it.
    const vv = window.visualViewport;
    function fitKeyboard() {
        if (!vv || !root.classList.contains('is-open')) return;
        const hidden = Math.max(0, window.innerHeight - vv.height - vv.offsetTop);
        panel.style.setProperty('--kb', `${hidden}px`);
        panel.style.setProperty('--vh', `${vv.height}px`);
        scroll();
    }
    vv?.addEventListener('resize', fitKeyboard);
    vv?.addEventListener('scroll', fitKeyboard);
    input.addEventListener('focus', () => setTimeout(fitKeyboard, 250));

    function save() {
        const msgs = [...log.querySelectorAll('.helper-msg')].slice(-60).map((m) => ({
            who: m.classList.contains('from-me') ? 'me' : 'bot',
            html: m.classList.contains('is-private') ? '•••' : m.querySelector('.helper-bubble').innerHTML,
            extra: ['is-card', 'is-urgent'].filter((c) => m.classList.contains(c)).join(' '),
        }));
        try {
            localStorage.setItem(STORE, JSON.stringify({ lang: T.lang, site: SITE, at: Date.now(), msgs }));
            sessionStorage.setItem(OPEN, root.classList.contains('is-open') ? '1' : '0');
        } catch (e) { /* storage full or off */ }
    }

    // Bring back the conversation. A complaint or ticket question left
    // half-answered (page change, phone reloaded the tab) picks up where it was.
    const before = stored();
    // The passenger's chat language carries over, unless they changed the
    // site's language since (then the chat follows the site).
    if (before?.site === SITE && before.lang && before.lang !== SITE) useLang(before.lang);
    if (before?.msgs?.length) {
        // Brought back as they were: no pop.
        before.msgs.forEach((m) => { const msg = bubble(m.html, m.who, m.extra); msg.classList.remove('is-arriving'); log.append(msg); });
        const draft = readDraft();
        if (draft?.kind === 'complaint') complaintStep(draft.c, draft.i, true);
        else if (draft?.kind === 'ticket') { awaitTicket(); }
        else if (draft?.kind === 'unsent') { say(esc(T.keptOffline)); next([[T.sendAgain, () => { writeDraft(null); sendComplaint(draft.c); }]]); }
        else next();
    }

    // ------------------------------------------------------------ messages

    const scroll = () => { log.scrollTop = log.scrollHeight; };

    // A bot bubble, after a short "typing" moment. Consecutive bot bubbles
    // share one avatar, like a messaging app.
    function say(html, who = 'bot', extra = '') {
        if (who === 'me') {
            clearChoices();
            // Complaint answers (details, phone, email) are not kept on the phone.
            log.append(bubble(html, 'me', pending ? `${extra} is-private`.trim() : extra));
            scroll();
            save();
            return Promise.resolve();
        }
        queue = queue.then(async () => {
            // A short "typing" moment so replies don't snap in; the first
            // message of a reply waits a little, the ones after it barely.
            const dots = typing();
            await pause(lastBot && Date.now() - lastBot < 1500 ? 160 : Math.min(520, 220 + html.length));
            lastBot = Date.now();
            dots.remove();
            log.append(bubble(html, 'bot', extra));
            scroll();
            save();
        });
        return queue;
    }

    function bubble(html, who, extra) {
        const prev = log.lastElementChild;
        const msg = document.createElement('div');
        msg.className = `helper-msg from-${who} ${extra}`.trim();
        if (who === 'bot' && !(prev && prev.classList.contains('from-bot'))) msg.classList.add('is-first');
        msg.innerHTML = (msg.classList.contains('is-first') ? logo : '') + `<div class="helper-bubble">${html}</div>`;
        // Pops in from its own side, once (helper-bubble in the stylesheet).
        msg.classList.add('is-arriving');
        msg.addEventListener('animationend', () => msg.classList.remove('is-arriving'), { once: true });
        return msg;
    }

    function typing() {
        const dots = document.createElement('div');
        dots.className = 'helper-typing';
        dots.setAttribute('aria-label', T.typing);
        dots.innerHTML = '<span></span><span></span><span></span>';
        log.append(dots);
        scroll();
        return dots;
    }

    // Old choices disappear once one is picked; the pick shows as the passenger's message.
    function clearChoices() {
        log.querySelectorAll('.helper-choices, .helper-tiles').forEach((el) => el.remove());
    }

    function choices(items, cls = '') {
        queue = queue.then(() => {
            const box = document.createElement('div');
            box.className = `helper-choices ${cls}`.trim();
            items.forEach(([label, handler, tone]) => {
                const b = document.createElement('button');
                b.type = 'button';
                b.className = `helper-chip${tone ? ` is-${tone}` : ''}`;
                b.textContent = label;
                b.addEventListener('click', () => { say(esc(label), 'me'); handler(); });
                box.append(b);
            });
            log.append(box);
            scroll();
        });
    }

    // The home screen: four tiles, then the smaller topics.
    function menu(intro = T.more) {
        pending = null;
        writeDraft(null);
        say(esc(intro));
        queue = queue.then(() => {
            const tiles = document.createElement('div');
            tiles.className = 'helper-tiles';
            Object.entries(T.tiles).forEach(([key, [title, sub]]) => {
                const b = document.createElement('button');
                b.type = 'button';
                b.className = 'helper-tile';
                b.innerHTML = `<span class="helper-tile-icon">${svg(ICONS[key])}</span><span class="helper-tile-title">${esc(title)}</span><span class="helper-tile-sub">${esc(sub)}</span>`;
                b.addEventListener('click', () => { say(esc(title), 'me'); topic(key); });
                tiles.append(b);
            });
            log.append(tiles);
        });
        // "Get the app" only on a phone, and not inside the app.
        const topics = Object.entries(T.topics).filter(([key]) => key !== 'app' || appWanted());
        choices(topics.map(([key, label]) => [label, () => topic(key), key === 'urgent' ? 'urgent' : '']), 'is-topics');
    }

    // After an answer: a few next steps instead of the whole menu again.
    function next(items = []) {
        pending = null;
        // Emergency stays one tap away at the end of every row.
        choices([...items, [T.all, () => menu()], [T.topics.urgent, () => topic('urgent'), 'urgent']], 'is-next');
    }

    async function load() {
        if (info) return info;
        const r = await fetch(ep.info, { headers: { Accept: 'application/json', 'X-Chat-Lang': T.lang } });
        if (!r.ok) throw new Error('info');
        info = await r.json();
        // Fetch Ally's words in the other languages now, so a passenger who
        // writes in another language gets the reply without a wait.
        for (const code of ['en', 'fil', 'ceb']) {
            if (!texts[code]) fetch(`${ep.text}/${code}`, { headers: { Accept: 'application/json' } }).then((r) => (r.ok ? r.json() : null)).then((t) => { if (t) texts[code] ??= t; }).catch(() => {});
        }
        return info;
    }

    async function withInfo(then) {
        try {
            then(await load());
        } catch (e) {
            say(esc(T.offline));
            next();
        }
    }

    // ------------------------------------------------------------ topics

    function topic(key) {
        if (key) ctx.topic = key;
        ({
            bus: askBus, fare: askFare, news: showNews, lost: showLost, contact: showContacts,
            discount: showDiscount, complaint: startComplaint, ticket: askTicket, urgent: showUrgent,
            hello: () => menu(pick(T.hello)),
            app: showApp,
            // A little small talk, always steered back to the trip. Fixed
            // replies only: the helper never makes up an answer.
            // Answers end without "anything else?": the chips below are enough.
            about: () => { say(esc(pick(T.about))); next(); },
            thanks: () => { say(esc(pick(T.thanks))); next(); },
            howareyou: () => { say(esc(pick(T.howAreYou))); next(); },
            offtopic: () => { say(esc(pick(T.offTopic))); next(); },
            whatIs: () => { say(esc(pick(T.whatIs))); next([[T.places.track[0], () => guide('track')]]); },
            howWorks: () => { say(esc(pick(T.howWorks))); next([[T.places.track[0], () => guide('track')]]); },
            free: () => { say(esc(pick(T.free))); next(); },
            privacy: () => { say(esc(pick(T.privacy))); next([[T.places.privacy[0], () => guide('privacy')]]); },
            whoMade: () => { say(esc(pick(T.whoMade))); next(); },
            restricted: () => { say(esc(T.restricted)); next([[T.places.track[0], () => guide('track')], [T.places.fare[0], () => guide('fare')]]); },
        })[key]?.();
    }

    // Get the app: the Android download, or the iPhone Home Screen steps.
    function appWanted() {
        const kind = appKind();
        return kind === 'ios' || (kind === 'android' && !!T.app.apk);
    }
    function showApp() {
        const kind = appKind();
        if (kind === 'android' && T.app.apk) {
            say(`${esc(T.app.android)}<a class="helper-link" href="${esc(T.app.apk)}" download>${esc(T.app.download)}</a><a class="helper-link" href="${esc(T.app.page)}">${esc(T.app.how)}</a>`);
        } else if (kind === 'ios') {
            say(`${esc(T.app.ios)}<a class="helper-link" href="${esc(T.app.page)}#iphone">${esc(T.app.how)}</a>`);
        } else {
            say(`${esc(T.app.elsewhere)}<a class="helper-link" href="${esc(T.app.page)}">${esc(T.app.how)}</a>`);
        }
        next();
    }

    // Next bus: the stop, then the direction (terminals have only one).
    function askBus() {
        withInfo((data) => {
            const stops = data.routes[0]?.stops ?? [];
            say(esc(T.waiting));
            choices([...locateChoice((point) => busNear(data, point)), ...stops.map((s) => [s.name, () => busFrom(data, s)])], 'is-stops');
        });
    }

    // "Use my location" as the first choice, where the phone can do it. The
    // location is worked out on the phone (locate.js) and never sent.
    function locateChoice(then) {
        if (!('geolocation' in navigator) || !window.isSecureContext) return [];
        return [[T.useLocation, async () => {
            await say(esc(T.finding));
            try {
                const { here } = await import('./locate.js');
                then(await here());
            } catch (e) {
                say(esc(e === 'denied' ? T.locDenied : T.locFailed));
                next([[T.tiles.bus[0], askBus]]);
            }
        }, 'locate']];
    }

    // Between two stops the direction matters: ask it, then place the
    // passenger along that direction's stops.
    async function busNear(data, point) {
        const { placeOnRoute } = await import('./locate.js');
        const first = placeOnRoute(point, data.routes[0]?.stops ?? []);
        if (!first) { say(esc(T.locFar)); next([[T.tiles.bus[0], askBus]]); return; }
        if (!first.next) { say(esc(fill(T.nearStop, { stop: first.stop.name }))); busFrom(data, first.stop); return; }
        say(esc(fill(T.between, { a: first.stop.name, b: first.next.name })));
        say(esc(T.direction));
        choices(data.routes.map((r) => [fill(T.goingTo, { stop: r.to }), () => {
            const placed = placeOnRoute(point, r.stops);
            showBuses(r, placed.stop, placed.along);
        }]));
    }

    // Buses to a stop; with a destination the direction is worked out.
    function busFrom(data, stop, to = null) {
        const index = (r, id) => r.stops.findIndex((x) => x.id === id);
        const ways = data.routes.filter((r) => index(r, stop.id) > -1 && index(r, stop.id) < r.stops.length - 1);
        const toward = to && ways.find((r) => index(r, to.id) > index(r, stop.id));
        if (toward) { ctx.to = to.id; return showBuses(toward, stop); }
        if (ways.length === 1) return showBuses(ways[0], stop);
        say(esc(T.direction));
        choices(ways.map((r) => [fill(T.goingTo, { stop: r.to }), () => showBuses(r, stop)]));
    }

    async function showBuses(route, stop, along = 0) {
        ctx = { ...ctx, topic: 'bus', from: stop.id, to: route.stops.find((s) => s.id === ctx.to && s.id !== stop.id) ? ctx.to : null };
        setStop(stop.name);
        // Typing dots while the reports load, instead of a leftover "Checking..." bubble.
        await queue;
        const dots = typing();
        try {
            const r = await fetch(`${ep.buses}?route=${route.id}&stop=${stop.id}${along ? `&at=${along}` : ''}`, { headers: { Accept: 'application/json', 'X-Chat-Lang': T.lang } }).finally(() => dots.remove());
            if (!r.ok) throw new Error('buses');
            const data = await r.json();
            if (!data.buses.length) {
                say(`${esc(fill(T.noBuses, { stop: data.stop }))}<a class="helper-link" href="${esc(data.link)}">${esc(T.track)}</a>`);
            } else {
                // A big minutes block when the bus is coming, a bar from where it
                // was last seen to this stop, and the plain status otherwise.
                const block = (b) => (b.minutes !== null && b.minutes > 0 && b.minutes < 100 && b.progress !== null
                    ? `<span class="helper-eta-block"><strong>${b.minutes}</strong><small>${esc(T.minShort)}</small></span>`
                    : '');
                say(`<p class="helper-card-title">${esc(along ? T.busesToYou : fill(T.busesTo, { stop: data.stop }))}</p>
                    <ul class="helper-buses">${data.buses.map((b) => `
                    <li class="helper-bus tone-${esc(b.tone)}${block(b) ? ' has-block' : ''}">
                        ${block(b)}
                        <span class="helper-bus-no">${esc(b.bus)}<small>${esc(b.class)}</small></span>
                        ${block(b) ? '' : `<span class="helper-bus-eta">${esc(b.eta ?? b.status)}${b.eta && b.eta !== b.status ? `<small>${esc(b.status)}</small>` : ''}</span>`}
                        ${b.progress !== null && b.from ? `<span class="helper-progress"><span>${esc(b.from)}</span><span class="helper-progress-bar"><i style="width:${Math.round(b.progress * 100)}%"></i></span><span>${esc(data.stop)}</span></span>` : ''}
                        ${block(b) ? `<span class="helper-bus-seen">${esc(fill(T.seenAgo, { ago: b.ago }))} · ${esc(T.estimate)}</span>` : (b.seen ? `<span class="helper-bus-seen">${esc(b.seen)}</span>` : '')}
                        ${b.problem ? `<span class="helper-bus-problem">${esc(b.problem)}</span>` : ''}
                    </li>`).join('')}</ul>
                    <a class="helper-link" href="${esc(data.link)}">${esc(T.track)}</a>`, 'bot', 'is-card');
            }
        } catch (e) {
            say(esc(T.offline));
        }
        next([[T.anotherStop, askBus], [T.tiles.fare[0], askFare]]);
    }

    // Fare: where they get on and off; the direction is worked out.
    // Fare: where they get on and off. A stop already named in the question
    // ("pamasahe sa Maramag" = going to Maramag) is not asked again.
    function askFare(knownTo = null, knownFrom = null) {
        withInfo((data) => {
            const stops = data.routes[0]?.stops ?? [];
            const getOff = (from) => {
                if (knownTo && knownTo.id !== from.id) { showFare(data, from, knownTo); return; }
                say(esc(T.getOff));
                choices(stops.filter((s) => s.id !== from.id).map((to) => [to.name, () => showFare(data, from, to)]), 'is-stops');
            };
            if (knownFrom) { getOff(knownFrom); return; }
            say(esc(knownTo ? fill(T.getOnTo, { stop: knownTo.name }) : T.getOn));
            choices([...locateChoice(async (point) => {
                const { nearestStop } = await import('./locate.js');
                const from = nearestStop(point, stops);
                if (!from) { say(esc(T.locFar)); next([[T.tiles.fare[0], askFare]]); return; }
                say(esc(fill(T.nearStop, { stop: from.name })));
                getOff(from);
            }), ...stops.filter((st) => st.id !== knownTo?.id).map((from) => [from.name, () => getOff(from)])], 'is-stops');
        });
    }

    // The answer looks like a bus ticket: route on top, a tear line, then the prices.
    function showFare(data, from, to, opts = {}) {
        ctx = { topic: 'fare', from: from.id, to: to.id, cls: opts.cls ?? null, disc: !!opts.disc };
        const m = data.fares.find((f) => {
            const ids = f.stops.map((s) => s.id);
            return ids.indexOf(from.id) > -1 && ids.indexOf(from.id) < ids.indexOf(to.id);
        });
        const row = m?.fares[`${from.id}-${to.id}`];
        if (!row) { say(esc(T.same)); next([[T.anotherTrip, askFare]]); return; }
        setStop(from.name);
        // Most comfortable class first, ordinary last; regular and discounted side
        // by side. Only the classes Pabama runs are in the row. A class or discount
        // named in the question is marked on the card.
        const rows = ['luxury', 'super_deluxe', 'deluxe', 'aircon', 'ordinary'].filter((c) => row[c]).map((c) => `
            <tr class="${opts.cls === c ? 'is-asked' : ''}"><th scope="row">${esc(T.classShort[c])}</th><td class="${opts.disc ? '' : (opts.cls === c ? 'is-asked-cell' : '')}">${money(row[c][0])}</td><td class="is-disc${opts.disc && (!opts.cls || opts.cls === c) ? ' is-asked-cell' : ''}">${money(row[c][1])}</td></tr>`).join('');
        say(`<div class="helper-fare-card">
                <p class="helper-fare-head"><strong>${esc(fill(T.fareFor, { from: from.name, to: to.name }))}</strong>${row.km ? `<small>${esc(fill(T.aboutKm, { km: Math.round(row.km) }))}</small>` : ''}</p>
                <table class="helper-fare-table">
                    <thead><tr><td></td><th scope="col">${esc(T.regular)}</th><th scope="col">${esc(T.discounted)}</th></tr></thead>
                    <tbody>${rows}</tbody>
                </table>
                <p class="helper-fare-note">${esc(T.discountNote)} ${esc(T.roundNote)}</p>
            </div>
            <a class="helper-link" href="${esc(ep.fares)}">${esc(T.fullMatrix)}</a>`, 'bot', 'is-card');
        next([[T.anotherTrip, askFare], [T.tiles.bus[0], askBus]]);
    }

    function showNews() {
        withInfo((data) => {
            say(data.posts.length
                ? `${esc(T.latest)}<ul class="helper-posts">${data.posts.map((p) => `<li><a href="${esc(p.url)}">${esc(p.title)}</a></li>`).join('')}</ul><a class="helper-link" href="/announcements">${esc(T.allPosts)}</a>`
                : esc(T.noPosts));
            next([[T.tiles.bus[0], askBus]]);
        });
    }

    const contactCard = (c) => `<dl class="helper-contacts">${Object.entries(T.labels).filter(([k]) => c[k]).map(([k, label]) => `
        <div><dt>${esc(label)}</dt><dd>${k === 'hotline' && tel(c[k]).length > 6 ? `<a href="tel:${esc(tel(c[k]))}">${esc(c[k])}</a>` : esc(c[k])}</dd></div>`).join('')}</dl>`;

    // Lost item: the Report a lost item form first, the hotline second.
    function showLost() {
        withInfo((data) => {
            say(`${esc(T.lostText)}<a class="btn btn-primary btn-sm helper-cta" href="${esc(T.pages.lost)}">${esc(T.reportLost)}</a>`);
            if (data.contacts.hotline) say(`${esc(T.orCall)}${contactCard({ hotline: data.contacts.hotline })}`);
            next([[T.topics.ticket, askTicket], [T.topics.contact, showContacts]]);
        });
    }

    function showContacts() {
        withInfo((data) => {
            say(Object.values(data.contacts).some(Boolean) ? contactCard(data.contacts) : esc(T.noContacts));
            next([[T.topics.lost, showLost]]);
        });
    }

    function showDiscount() {
        say(esc(T.discountText));
        next([[T.tiles.fare[0], askFare]]);
    }

    // Emergency: 911 and the Red Cross 143 come first, at once, even without
    // a connection to the site. Then the passenger's town: their location (or
    // the stop they are near) picks the local police, rescue, fire and
    // hospital numbers the admin saved for that stop.
    const callBtn = (number, label, sub = '', cls = '') => `<a class="helper-call ${cls}" href="tel:${esc(tel(number))}">${esc(label)}${sub ? `<small>${esc(sub)}</small>` : ''}</a>`;

    async function showUrgent() {
        say(`<p>${esc(T.urgentOnly)}</p>
            <div class="helper-calls">
                ${callBtn('911', T.call911, '', 'is-911')}
                ${callBtn('143', T.callRedCross, '143')}
            </div>`, 'bot', 'is-urgent');
        let data = null;
        try { data = await load(); } catch (e) { next(); return; }
        const hot = tel(data.contacts.hotline);
        if (hot.length > 6) say(`<div class="helper-calls">${callBtn(hot, T.callHotline, data.contacts.hotline)}</div>`, 'bot', 'is-urgent');
        const stops = data.routes[0]?.stops ?? [];
        if (!stops.some((st) => Object.keys(st.hotlines || {}).length)) { next(); return; }
        say(esc(T.whereAccident));
        choices([...locateChoice(async (point) => {
            const { nearestStop } = await import('./locate.js');
            const stop = nearestStop(point, stops);
            if (!stop) { say(esc(T.locFar)); next(); return; }
            localHotlines(stop);
        }), ...stops.map((st) => [st.name, () => localHotlines(st)])], 'is-stops');
    }

    function localHotlines(stop) {
        const numbers = Object.entries(T.hotlineKinds).filter(([kind]) => stop.hotlines?.[kind]);
        if (!numbers.length) {
            say(esc(fill(T.noLocalHotlines, { stop: stop.name })));
        } else {
            say(`<p class="helper-card-title">${esc(fill(T.localHotlines, { stop: stop.name }))}</p>
                <div class="helper-calls">${numbers.map(([kind, label]) => callBtn(stop.hotlines[kind], label, stop.hotlines[kind])).join('')}</div>`, 'bot', 'is-urgent');
        }
        next();
    }

    // Complaint: what happened, bus number, when, details, contact, then a ticket.
    // Each step is remembered for this tab (sessionStorage) until it is sent.
    function startComplaint() {
        say(esc(T.whatHappened));
        choices(Object.entries(T.categories).map(([key, label]) => [label, () => complaintStep({ category: key }, 0)]));
    }

    function complaintStep(c, i, resumed = false) {
        if (i >= STEPS.length) { writeDraft(null); sendComplaint(c); return; }
        const [field, text, optional, min] = STEPS[i];
        writeDraft({ kind: 'complaint', c, i });
        const done = (v) => { c[field] = v; complaintStep(c, i + 1); };
        if (resumed) awaitAnswer(optional, done, min); // the question is already on screen
        else ask(T[text], optional, done, min);
    }

    // A question answered by typing; optional ones get a Skip button.
    function ask(question, optional, done, min = 0) {
        say(esc(question));
        awaitAnswer(optional, done, min);
    }

    function awaitAnswer(optional, done, min = 0) {
        pending = (text) => {
            if (text.trim().length < min) { say(esc(T.tooShort)); return; }
            pending = null;
            done(text.trim());
        };
        choices(optional ? [[T.skip, () => { pending = null; done(''); }], [T.cancel, cancelFlow]] : [[T.cancel, cancelFlow]]);
        queue.then(() => { if (!touch) input.focus({ preventScroll: true }); });
    }

    function cancelFlow() {
        writeDraft(null);
        menu();
    }

    // A page opened from the phone's saved copy can carry an old form token:
    // on "page expired" (419), get a fresh one and send again once.
    async function postJson(url, body) {
        const send = () => fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': ep.csrf, 'X-Chat-Lang': T.lang },
            body: JSON.stringify(body),
        });
        let r = await send();
        if (r.status === 419 && ep.token) {
            try {
                const fresh = await fetch(ep.token, { headers: { Accept: 'application/json' }, cache: 'no-store' }).then((x) => x.json());
                if (fresh.token) { root.dataset.csrf = fresh.token; r = await send(); }
            } catch (e) { /* keep the first answer */ }
        }
        return r;
    }

    async function sendComplaint(c) {
        try {
            const r = await postJson(ep.complaints, c);
            if (!r.ok) throw new Error(String(r.status));
            const { ticket } = await r.json();
            say(`<div class="helper-ticket-card is-complaint">
                    <p class="helper-ticket-head">${esc(T.sent)}</p>
                    <div class="helper-ticket-body"><span class="helper-muted">${esc(T.ticketLabel)}</span><strong class="helper-ticket-no">${esc(ticket)}</strong></div>
                </div><p class="helper-muted">${esc(T.keep)}</p>`, 'bot', 'is-card');
        } catch (e) {
            // No signal (or the server could not take it): keep every answer,
            // offer Send again, and send by itself when signal returns.
            writeDraft({ kind: 'unsent', c });
            say(esc(navigator.onLine ? T.failed : T.keptOffline));
            next([[T.sendAgain, () => { writeDraft(null); sendComplaint(c); }]]);
            addEventListener('online', () => { if (readDraft()?.kind === 'unsent') { writeDraft(null); sendComplaint(c); } }, { once: true });
            return;
        }
        next([[T.topics.ticket, askTicket]]);
    }

    function askTicket() {
        say(esc(T.askTicket));
        awaitTicket();
    }

    function awaitTicket() {
        writeDraft({ kind: 'ticket' });
        next();
        pending = (text) => { pending = null; writeDraft(null); checkTicket(text); };
        queue.then(() => { if (!touch) input.focus({ preventScroll: true }); });
    }

    async function checkTicket(text) {
        const ticket = (text.match(/(bp|lf)-\d{4}-[a-z0-9]{1,6}/i)?.[0] ?? text).trim().toUpperCase();
        try {
            const r = await fetch(`${ep.ticket}/${encodeURIComponent(ticket)}`, { headers: { Accept: 'application/json', 'X-Chat-Lang': T.lang } });
            if (r.status === 404) { say(esc(T.noTicket)); next([[T.topics.ticket, askTicket]]); return; }
            if (!r.ok) throw new Error('ticket');
            const d = await r.json();
            say(esc(fill(T.ticketStatus, { ticket: d.ticket, status: d.status, time: d.filed })));
        } catch (e) {
            say(esc(T.offline));
        }
        next();
    }

    // ------------------------------------------------------------ guiding

    // Where something is on the site, with a "Show me" that rings it on the
    // page. Language and light/dark can be switched right in the chat.
    function guide(key) {
        const place = PLACES[key];
        if (!place) { menu(T.notGot); return; }
        say(esc(T.places[key][1]));
        const items = [[T.showMe, () => showPlace(key)]];
        if (key === 'lang') {
            items.unshift(...Object.entries(T.langs).filter(([code]) => code !== T.lang)
                .map(([code, name]) => [name, () => { location.href = `${T.langUrl}/${code}`; }]));
        }
        if (key === 'theme') {
            const dark = document.documentElement.dataset.theme === 'dark';
            items.unshift([dark ? T.light : T.dark, () => {
                document.querySelector('[data-theme-toggle]')?.click();
                say(esc(dark ? T.nowLight : T.nowDark));
                next();
            }]);
        }
        next(items);
    }

    function showPlace(key) {
        const place = PLACES[key];
        // On this page: close the chat (the conversation stays) and point at it.
        hide(false);
        if (spotlight(key)) return;
        // On another page: go there; that page points at it when it loads.
        if (place.page && T.pages[place.page]) {
            try { sessionStorage.setItem(SHOW_KEY, key); } catch (e) { /* off */ }
            location.href = T.pages[place.page];
        }
    }

    function guideOrRestricted(text) {
        const t = ` ${norm(text)} `;
        if (RESTRICTED.some((w) => t.includes(` ${w} `) || t.includes(w))) return 'restricted';
        const hit = Object.entries(PLACES).find(([, p]) => p.words.some((w) => t.includes(w.trim().length < 6 ? ` ${w.trim()} ` : w)));
        return hit ? hit[0] : null;
    }

    // ------------------------------------------------------------ voice

    const micBtn = panel.querySelector('[data-mic]');
    let hearing = null;
    micBtn?.addEventListener('click', () => {
        if (hearing) { hearing.stop(); return; }
        hearing = new Hear();
        hearing.lang = T.speech;
        hearing.interimResults = true;
        hearing.maxAlternatives = 1;
        micBtn.setAttribute('aria-pressed', 'true');
        input.placeholder = T.listening;
        let heard = '';
        hearing.onresult = (e) => {
            heard = [...e.results].map((r) => r[0].transcript).join(' ');
            input.value = heard;
        };
        hearing.onerror = (e) => { if (e.error !== 'aborted' && e.error !== 'no-speech') say(esc(T.noMic)); };
        hearing.onend = () => {
            hearing = null;
            micBtn.setAttribute('aria-pressed', 'false');
            input.placeholder = T.placeholder;
            if (heard.trim()) form.requestSubmit();
        };
        hearing.start();
    });

    // ------------------------------------------------------------ typing

    function match(text) {
        const t = ` ${text.toLowerCase()} `;
        if (/(bp|lf)-\d{4}-[a-z0-9]{1,6}/i.test(text)) return 'ticket';
        return KEYWORDS.find(([, words]) => words.some((w) => t.includes(w)))?.[0] ?? null;
    }

    // Typed or spoken text that names one of the buttons on screen ("valencia",
    // "Valencia City", "fare") works like tapping it.
    const norm = (v) => ` ${String(v).toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[^a-z0-9ñ]+/g, ' ').replace(/\b(city|terminal|po|lang|nga|na|the)\b/g, ' ').replace(/\s+/g, ' ').trim()} `;
    // While a typed answer is awaited (complaint details), only an exact match
    // counts, so "I skipped my stop" is not read as Skip. Longer sentences go to
    // the keyword matcher instead.
    function onScreen(text) {
        const t = norm(text);
        if (t.trim().length < 3) return null;
        const exactOnly = pending || t.trim().split(' ').length > 4;
        const buttons = [...log.querySelectorAll('.helper-choices button, .helper-tile')];
        const label = (b) => norm(b.querySelector('.helper-tile-title')?.textContent ?? b.textContent);
        return buttons.find((b) => label(b) === t)
            ?? (exactOnly ? null : buttons.filter((b) => label(b).trim().length >= 3 && (t.includes(label(b)) || label(b).includes(t)))
                .sort((x, y) => label(y).length - label(x).length)[0])
            ?? null;
    }

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const text = input.value.trim();
        if (!text) return;
        input.value = '';
        const button = onScreen(text);
        if (button) { button.click(); return; }
        say(esc(text), 'me');
        // Answer in the passenger's language (the site's stays as it is).
        await useLang(detectLang(text));
        if (pending) { pending(text); return; }
        const earlier = said.slice(-2);
        said.push(text);
        if (said.length > 4) said.shift();
        const key = match(text);
        if (key !== 'urgent') {
            const place = guideOrRestricted(text);
            if (place === 'restricted') { topic('restricted'); return; }
            if (place) { guide(place); return; }
        }
        if (key === 'ticket' && /(bp|lf)-\d{4}-[a-z0-9]{1,6}/i.test(text)) { checkTicket(text); return; }
        // Emergencies and short questions: the rules answer at once. A full
        // sentence goes to the AI first when it is on (rules can misread long
        // Bisaya or Taglish), and the rules are the fallback.
        if ((key === null || key === 'discount') && followUp(text)) return;
        // No topic word, but two stops ("pila sumilao malaybalay", "cdo to valencia"):
        // that is a fare question.
        if (key === null && info && stopsIn(text, info).length >= 2 && withStops('fare', text)) return;
        if (key !== 'urgent' && info?.ai && norm(text).trim().split(' ').length >= 5) { understand(text, key, earlier); return; }
        if ((key === 'fare' || key === 'bus') && withStops(key, text)) return;
        if (key) topic(key);
        else understand(text, null, earlier);
    });

    // Rules first: stop names in the question ("pila plete valencia to kibawe")
    // answer straight away, in the order they were typed.
    const ALIASES = { cdo: 'cdo', cagayan: 'cdo', 'cagayan de oro': 'cdo', agora: 'cdo' };
    function stopsIn(text, data) {
        const t = norm(text);
        const all = data.routes[0]?.stops ?? [];
        const found = [];
        all.forEach((s) => {
            const name = norm(s.name);
            const first = name.trim().split(' ')[0];
            const keys = [name, first.length >= 5 ? ` ${first} ` : null,
                ...Object.entries(ALIASES).filter(([, v]) => name.includes(` ${v} `)).map(([k]) => ` ${k} `)].filter(Boolean);
            const at = Math.min(...keys.map((k) => t.indexOf(k)).filter((i) => i > -1));
            if (Number.isFinite(at)) found.push([at, s]);
        });
        // Towns and landmarks near a stop ("Sumilao" = Manolo Fortich): used when
        // that stop is not named itself, and remembered so Ally can say so.
        Object.entries(data.near ?? {}).forEach(([town, stopName]) => {
            const at = t.indexOf(norm(town));
            const s = all.find((x) => x.name === stopName);
            if (at > -1 && s && !found.some(([, f]) => f.id === s.id)) found.push([at, { ...s, via: town }]);
        });
        return found.sort((a, b) => a[0] - b[0]).map(([, s]) => s);
    }

    // One stop in a fare question: "from/gikan/mula/galing X" is where they get
    // on; otherwise ("sa X", "to X", "padung X") it is where they are going.
    // "taga Don Carlos ko" (I'm from), "naa ko sa Valencia" (I'm at) also say where they are.
    const FROM_WORDS = ['from', 'gikan', 'mula', 'galing', 'sakay', 'mosakay', 'sumakay', 'sasakay', 'taga', 'nasa', 'andito', 'nandito'];
    const AT_PHRASE = /\b(naa|ari|diri|dri|ania|nia|andito|nandito|nasa) (ko|ako|kami|mi)?\s*(dri |diri |dito )?(sa )?$/;
    const TO_WORDS = ['to', 'padung', 'padulong', 'paingon', 'papunta', 'papuntang', 'going', 'hangtod', 'hanggang', 'towards'];
    const wordsBefore = (text, stop) => {
        const t = norm(text);
        const at = t.indexOf(norm(stop.name).trim().split(' ')[0]);
        return t.slice(0, Math.max(0, at)).trim();
    };
    function startsHere(text, stop) {
        const before = wordsBefore(text, stop);
        return FROM_WORDS.some((w) => before.split(' ').slice(-2).includes(w)) || AT_PHRASE.test(`${before} `.replace(/\s+$/, ' '));
    }
    const goesHere = (text, stop) => TO_WORDS.some((w) => wordsBefore(text, stop).split(' ').slice(-2).includes(w));
    // Two stops in the order the trip goes, not the order they were typed:
    // "padung Kibawe, taga Don Carlos ko" is Don Carlos → Kibawe.
    function tripOrder(text, [a, b]) {
        if (!a || !b) return [a, b];
        return goesHere(text, a) || startsHere(text, b) ? [b, a] : [a, b];
    }

    // A bus class and the student, senior or PWD fare, when named. Longer names
    // first, so "super deluxe" isn't read as "deluxe".
    const CLASS_WORDS = { super_deluxe: ['super deluxe', 'superdeluxe', 'super-deluxe', 'double decker', 'double-decker'], luxury: ['luxury', 'premium'], deluxe: ['deluxe', 'de luxe'], aircon: ['aircon', 'air con', 'aircondition', 'de aircon', 'ac bus', 'naay aircon'], ordinary: ['ordinary', 'ordinaryo', 'non aircon', 'non-aircon', 'walay aircon', 'walang aircon', 'regular bus'] };
    const DISC_WORDS = ['student', 'estudyante', 'senior', 'pwd', 'tigulang', 'discount', 'diskwento', 'discounted'];
    function farePick(text) {
        const t = ` ${text.toLowerCase()} `;
        const cls = Object.keys(CLASS_WORDS).find((c) => CLASS_WORDS[c].some((w) => t.includes(w))) ?? null;
        return { cls, disc: DISC_WORDS.some((w) => t.includes(w)) };
    }
    const stopById = (data, id) => data.routes.flatMap((r) => r.stops).find((s) => s.id === id) ?? null;
    // "Sumilao is near Manolo Fortich, so I used that stop."
    function nearNote(...stops) {
        stops.filter((s) => s?.via).forEach((s) => say(esc(fill(T.nearest, { place: s.via, stop: s.name }))));
    }

    function withStops(key, text) {
        if (!info) return false; // stop names are known once the chat has loaded them
        const [from, to] = tripOrder(text, stopsIn(text, info));
        if (!from) return false;
        nearNote(from, to);
        const pick = farePick(text);
        // One stop in a fare question right after a fare: keep the other end.
        const before = ctx.topic === 'fare' ? { from: stopById(info, ctx.from), to: stopById(info, ctx.to) } : {};
        if (key === 'fare' && to) showFare(info, from, to, pick);
        else if (key === 'fare' && startsHere(text, from)) { if (before.to && before.to.id !== from.id) showFare(info, from, before.to, pick); else askFare(null, from); }
        else if (key === 'fare') { if (before.from && before.from.id !== from.id) showFare(info, before.from, from, pick); else askFare(from); }
        else if (key === 'bus') busFrom(info, from, to);
        else return false;
        return true;
    }

    // A short follow-up after a fare or bus answer: "how about Valencia?",
    // "aircon?", "sa student?", "ug sa Maramag?". Answered from the last answer.
    function followUp(text) {
        if (!info || !['fare', 'bus'].includes(ctx.topic)) return false;
        if (norm(text).trim().split(' ').length > 7) return false;
        const pick = farePick(text);
        const named = stopsIn(text, info);
        if (ctx.topic === 'fare') {
            if (named.length || pick.cls || pick.disc) return withStops('fare', text) || (ctx.from && ctx.to && (showFare(info, stopById(info, ctx.from), stopById(info, ctx.to), { cls: pick.cls ?? ctx.cls, disc: pick.disc || ctx.disc }), true));
            return false;
        }
        if (named.length) { const [a, b] = tripOrder(text, named); nearNote(a); busFrom(info, a, b ?? null); return true; }
        return false;
    }

    // AI sorting (when an admin turned it on): it picks the topic and stops;
    // the answer still comes from this system's own data. If it cannot tell,
    // the rules' guess (fallback) or the menu is used.
    async function understand(text, fallback = null, earlier = []) {
        let data = null;
        try { data = await load(); } catch (e) { /* offline: show the menu */ }
        if (!data?.ai) { if (fallback) topic(fallback); else menu(T.notGot); return; }
        await queue;
        const dots = typing();
        let sorted = {};
        try {
            const r = await postJson(ep.understand, { text, context: { topic: ctx.topic, from: ctx.from, to: ctx.to, recent: earlier } });
            if (r.ok) sorted = await r.json();
        } catch (e) { /* treated as not understood */ }
        dots.remove();
        // The keyword rules found a topic but the AI called it off-topic: trust the rules.
        if (sorted.topic === 'offtopic' && fallback) sorted.topic = null;

        const stop = (id) => data.routes.flatMap((r) => r.stops).find((s) => s.id === id) ?? null;
        const from = stop(sorted.from);
        const to = stop(sorted.to);
        const pick = { cls: sorted.cls ?? null, disc: !!sorted.disc };
        // A town or landmark that is not a stop: say which stop was used.
        if (sorted.near) {
            const used = [from, to].find((s) => s && data.near?.[sorted.near] === s.name);
            if (used) say(esc(fill(T.nearest, { place: sorted.near, stop: used.name })));
        }
        // Two questions in one ("next bus and how much?"): the bus first, then the fare.
        if (sorted.topic === 'bus' && sorted.also === 'fare' && from && to) {
            await busFrom(data, from, to);
            showFare(data, from, to, pick);
            return;
        }
        if (sorted.topic === 'fare' && sorted.also === 'bus' && from && to) {
            showFare(data, from, to, pick);
            busFrom(data, from, to);
            return;
        }
        if (sorted.topic === 'bus' && from) busFrom(data, from, to);
        else if (sorted.topic === 'fare' && from && to) showFare(data, from, to, pick);
        else if (sorted.topic === 'fare' && from) askFare(null, from);
        else if (sorted.topic === 'fare' && to) askFare(to);
        else if (sorted.topic === 'guide' && sorted.place) guide(sorted.place);
        else if (sorted.topic && sorted.topic !== 'guide') topic(sorted.topic);
        else if (fallback && ((fallback !== 'fare' && fallback !== 'bus') || !withStops(fallback, text))) topic(fallback);
        else if (!fallback) menu(T.notGot);
    }

    // ------------------------------------------------------------ open / close

    // Opens like a Messenger chat head: the chat springs out of the round
    // button (a little overshoot, then it settles) and the conversation pops
    // in bubble by bubble. Closing shrinks it back into the button, which
    // pops back. Reduced motion: it just appears.
    let morph = null; // { anims, token, closing }
    const fab = root.querySelector('.helper-fab');

    // `keep`: leave is-springing on while the chat stays open (taking it off would
    // restart the plain fade-in from the stylesheet).
    function stopMorph(keep = false) {
        morph?.anims.forEach((a) => a.cancel());
        morph = null;
        panel.style.transformOrigin = '';
        if (!keep) root.classList.remove('is-springing');
    }

    /** Spring the chat out of the button (or back in). Resolves true when it ran to the end. */
    function pop(opening, button) {
        if (!button || !panel.animate) return null;
        const b = button.getBoundingClientRect();
        const p = panel.getBoundingClientRect();
        if (!b.width || !p.width) return null;
        // Grow from the button's centre.
        panel.style.transformOrigin = `${b.left + b.width / 2 - p.left}px ${b.top + b.height / 2 - p.top}px`;
        const small = `scale(${Math.max(0.08, b.width / p.width).toFixed(3)})`;
        const anim = panel.animate(opening
            ? [
                { transform: small, opacity: 0 },
                { transform: 'scale(1.03)', opacity: 1, offset: 0.55 },
                { transform: 'scale(0.992)', offset: 0.8 },
                { transform: 'scale(1)', opacity: 1 },
            ]
            : [
                { transform: 'scale(1)', opacity: 1 },
                { transform: small, opacity: 0 },
            ], { duration: opening ? 480 : 220, easing: opening ? 'cubic-bezier(.25,.8,.35,1)' : 'cubic-bezier(.5,0,.9,.4)', fill: 'forwards' });
        const token = {};
        morph = { anims: [anim], token, closing: !opening };
        if (opening) setTimeout(() => { if (morph?.token === token) popConversation(); }, 160);
        return anim.finished.then(() => morph?.token === token, () => false);
    }

    // The last few messages pop in one after another, each from its own side.
    function popConversation() {
        const items = [...log.querySelectorAll(':scope > *')].slice(-6);
        items.forEach((el, i) => {
            el.style.transformOrigin = el.classList.contains('from-me') ? '100% 100%' : '0 100%';
            el.animate(
                [{ opacity: 0, transform: 'scale(.6)' }, { opacity: 1, transform: 'scale(1.04)', offset: 0.6 }, { opacity: 1, transform: 'scale(1)' }],
                { duration: 340, delay: i * 60, easing: 'ease-out', fill: 'backwards' },
            );
        });
    }

    // The round button pops back once the chat is closed.
    function popButton() {
        if (calm() || !fab?.animate) return;
        fab.animate(
            [{ opacity: 0, transform: 'scale(.4)' }, { opacity: 1, transform: 'scale(1.12)', offset: 0.6 }, { transform: 'scale(1)' }],
            { duration: 360, easing: 'ease-out' },
        );
    }

    function show(from, focus = true) {
        opener = from ?? null;
        // On desktop the panel stops below the site header, never over it.
        const head = document.querySelector('.app-header');
        if (head) root.style.setProperty('--k-top', `${Math.max(0, head.getBoundingClientRect().bottom) + 12}px`);
        // Grows out of the button that was tapped (not when the chat reopens on a new page).
        const grow = !!from && !calm() && !(root.classList.contains('is-open') && !morph);
        if (morph) stopMorph(true);
        if (grow) root.classList.add('is-springing');
        root.classList.add('is-open');
        document.querySelectorAll('[data-helper-open]').forEach((b) => b.setAttribute('aria-expanded', 'true'));
        if (!log.querySelector('.helper-msg')) menu(pick(T.hello));
        load().then(paintHeader).catch(() => {});
        save();
        scroll();
        fitKeyboard();
        // It always springs out of the round chat button, where the chat lives.
        const growing = grow ? pop(true, fab) : null;
        if (!growing && grow) root.classList.remove('is-springing');
        else growing?.then((mine) => { if (mine) stopMorph(true); });
        if (focus && !touch) setTimeout(() => input.focus({ preventScroll: true }), 50);
    }

    function hide(refocus = true) {
        if (!root.classList.contains('is-open') || morph?.closing) return;
        hearing?.abort();
        input.blur();
        const done = (animated = false) => {
            root.classList.remove('is-open');
            stopMorph();
            if (animated) popButton();
            save();
            document.querySelectorAll('[data-helper-open]').forEach((b) => b.setAttribute('aria-expanded', 'false'));
            if (refocus) opener?.focus({ preventScroll: true });
        };
        stopMorph(true);
        if (calm()) { done(); return; }
        // Shrinks back into the round button, which lives where the chat does.
        root.classList.add('is-springing');
        const shrinking = pop(false, fab);
        if (!shrinking) { done(); return; }
        shrinking.then((mine) => { if (mine) done(true); });
    }

    panel.querySelector('[data-close]').addEventListener('click', () => hide());
    panel.querySelector('[data-home]').addEventListener('click', () => { clearChoices(); menu(); });
    panel.addEventListener('keydown', (e) => { if (e.key === 'Escape') hide(); });
    // A tap anywhere outside the chat minimizes it (the conversation stays).
    document.addEventListener('pointerdown', (e) => {
        if (!root.classList.contains('is-open') || e.target.closest('.helper-panel, [data-helper-open]')) return;
        hide(false);
    });

    return { show, hide };
}
