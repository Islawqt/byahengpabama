/*
 * Survey guide: walks a passenger through the evaluation survey's tasks.
 * It starts only when the page is opened from the survey's "Open the system"
 * button (?guide=passenger&lang=..), and lives in that browser tab only
 * (sessionStorage), so people who open the site normally never see it.
 *
 * The page stays usable: the highlighted part can be tapped, and each step
 * moves on by itself once the person does it. Every step can be skipped.
 * Loaded on demand by ui.js.
 */

const KEY = 'bp-guide';
// The survey page that opened this tab; progress is sent to it only.
const SURVEY_ORIGIN = 'https://islawqt.github.io';
const SURVEY_URL = `${SURVEY_ORIGIN}/byahengpabama-demo/survey/`;
// How each task went, as saved in the survey: 1 done, 2 skipped, 3 not on this phone.
const RESULT = { done: 1, skipped: 2, na: 3 };

const TEXT = {
    en: {
        count: 'Step :n of :total', optional: 'Optional', skip: 'Skip this step', waiting: 'Waiting for you…', ok: 'Got it',
        s1: ['Find your bus and fare', 'Choose where you are waiting and where you are going.'],
        s1b: ['Here they are', 'The next bus is at the top of the list. The fare is shown with it.'],
        s2: ['Ask Ally', 'Tap Ask Ally and ask something, like "When is the next bus?"'],
        pill: 'Guide: send Ally a question',
        s3: ['Use my location', 'Tap it to find your stop by itself. You can skip this.'],
        s3b: ['Use my location', 'Tap Change first, then Use my location. You can skip this.'],
        s4: ['Open the News', 'Tap News to see notices from Pabama.'],
        away: ['Back to Track a bus', 'Tap Track a bus to go on with the guide.'],
        done: ['All done!', 'Go back to the survey and answer the questions.'], close: 'Back to the survey',
        code: 'Survey code', codeHint: 'Type this in the survey only if it is still locked.',
    },
    fil: {
        count: 'Hakbang :n sa :total', optional: 'Hindi kailangan', skip: 'Laktawan ito', waiting: 'Hinihintay ka…', ok: 'Sige',
        s1: ['Hanapin ang bus at pamasahe', 'Piliin kung saan ka naghihintay at kung saan ka pupunta.'],
        s1b: ['Heto na', 'Nasa itaas ng listahan ang susunod na bus. Kasama nito ang pamasahe.'],
        s2: ['Magtanong kay Ally', 'I-tap ang Magtanong kay Ally at magtanong, gaya ng "Kailan ang susunod na bus?"'],
        pill: 'Gabay: magpadala ng tanong kay Ally',
        s3: ['Gamitin ang lokasyon ko', 'I-tap ito para kusang mahanap ang hintayan mo. Puwede mo itong laktawan.'],
        s3b: ['Gamitin ang lokasyon ko', 'I-tap muna ang Palitan, saka ang Gamitin ang lokasyon ko. Puwede mo itong laktawan.'],
        s4: ['Buksan ang Balita', 'I-tap ang Balita para makita ang mga abiso ng Pabama.'],
        away: ['Bumalik sa I-track ang bus', 'I-tap ang I-track ang bus para ituloy ang gabay.'],
        done: ['Tapos na!', 'Bumalik sa survey at sagutan ang mga tanong.'], close: 'Bumalik sa survey',
        code: 'Code para sa survey', codeHint: 'I-type lang ito sa survey kung naka-lock pa ito.',
    },
    ceb: {
        count: 'Step :n sa :total', optional: 'Optional', skip: 'I-skip ni', waiting: 'Gihulat ka…', ok: 'Sige',
        s1: ['Pangita-a ang bus ug plete', 'Pili-a asa ka naghulat ug asa ka padulong.'],
        s1b: ['Mao ni sila', 'Naa sa taas sa lista ang sunod nga bus. Kauban niya ang plete.'],
        s2: ['Pangutana kay Ally', 'I-tap ang Ask Ally ug pangutana, pananglitan "Kanus-a ang sunod nga bus?"'],
        pill: 'Guide: pangutana kay Ally',
        s3: ['Use my location', 'I-tap ni para makita dayon imong stop. Pwede ra ni i-skip.'],
        s3b: ['Use my location', 'I-tap sa ang Change, dayon ang Use my location. Pwede ra ni i-skip.'],
        s4: ['Ablihi ang News', 'I-tap ang News para makita ang mga update gikan sa Pabama.'],
        away: ['Balik sa Track a bus', 'I-tap ang Track a bus para ipadayon ang guide.'],
        done: ['Human na!', 'Balik sa survey ug tubaga ang mga pangutana.'], close: 'Balik sa survey',
        code: 'Code para sa survey', codeHint: 'I-type ra ni sa survey kung naka-lock pa.',
    },
};

const TOTAL = 4;

function read() {
    try { return JSON.parse(sessionStorage.getItem(KEY) || 'null'); } catch (e) { return null; }
}
function write(state) {
    try {
        if (state) sessionStorage.setItem(KEY, JSON.stringify(state));
        else sessionStorage.removeItem(KEY);
    } catch (e) { /* storage blocked: the guide just ends with this page */ }
}

function visible(el) {
    return !!el && el.getClientRects().length > 0 && getComputedStyle(el).visibility !== 'hidden' && !el.closest('[hidden]');
}
function find(selectors) {
    for (const sel of [].concat(selectors)) {
        for (const el of document.querySelectorAll(sel)) if (visible(el) && !el.closest('.sg')) return el;
    }
    return null;
}
const onTrack = () => /^\/passenger\/?$/.test(location.pathname);
const onNews = () => location.pathname.startsWith('/announcements');
const helperOpen = () => !!document.querySelector('[data-helper].is-open');
const newsLink = () => find(['.tabbar a[href$="/announcements"]', 'a[href$="/announcements"]']);
const trackLink = () => find(['.tabbar a[href$="/passenger"]', 'a[href$="/passenger"]']);

let state = null;
let t = TEXT.en;
let ui = null;
let shownKey = '';

/*
 * What the current step shows: { key, title, text, target(s), ok (button), optional }.
 * Returns null when the step is done (and moves the state on).
 */
function current() {
    const s = state.step;
    if (s >= TOTAL) return { key: 'done' };

    // Steps 1–3 happen on Track a bus.
    if (s < 3 && !onTrack()) return { key: 'away', copy: t.away, target: trackLink() };

    if (s === 0) {
        if (state.sub === 'look') {
            const list = find(['[data-tour="buses"]']);
            const fare = find(['[data-tour="fare"]']);
            return { key: 's1b', copy: t.s1b, target: [list, fare].filter(Boolean), ok: true };
        }
        if (find(['.fare-list'])) {
            state.sub = 'look';
            mark(RESULT.done);
            write(state);
            return current();
        }
        return { key: 's1', copy: t.s1, target: find(['#trip']) };
    }
    if (s === 1) {
        if (helperOpen()) return { key: 'pill' };
        return { key: 's2', copy: t.s2, target: find(['[data-helper-open]']) };
    }
    if (s === 2) {
        const btn = find(['[data-locate]']);
        if (btn) return { key: 's3', copy: t.s3, target: btn, optional: true };
        const change = find(['[data-trip-edit]']);
        if (change) return { key: 's3b', copy: t.s3b, target: change, optional: true };
        // This phone or browser can't find its location: nothing to try here.
        return next(RESULT.na);
    }
    if (onNews()) return next(RESULT.done);
    return { key: 's4', copy: t.s4, target: newsLink() };
}

/** Saves how the current task went (the first result counts) and tells the survey. */
function mark(result) {
    state.res = state.res || [0, 0, 0, 0];
    if (state.step < TOTAL && !state.res[state.step]) state.res[state.step] = result;
    write(state);
    report();
}

function next(result = RESULT.skipped) {
    mark(result);
    state.step += 1;
    state.sub = null;
    write(state);
    report();
    return current();
}

/*
 * The code shown at the end, for when the survey tab can't hear this tab (some
 * in-app browsers open links without a link back). Four digits, one per task,
 * then two letters worked out from them and the survey's own random key, so a
 * code from another person's survey doesn't fit.
 */
export function code(res, key) {
    const digits = res.map((r) => r || RESULT.skipped).join('');
    let h = 5381;
    for (const ch of `${key}:${digits}`) h = ((h * 33) ^ ch.charCodeAt(0)) >>> 0;
    const A = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
    return `${digits}-${A[h % A.length]}${A[Math.floor(h / A.length) % A.length]}`;
}

/** Tells the survey tab that opened this one how far the person got. */
function report() {
    if (!state?.key || !window.opener) return;
    try {
        window.opener.postMessage({
            type: 'bp-guide', key: state.key, res: state.res || [0, 0, 0, 0], finished: state.step >= TOTAL,
        }, SURVEY_ORIGIN);
    } catch (e) { /* the survey tab was closed: the code still works */ }
}

function build() {
    const layer = document.createElement('div');
    layer.className = 'sg';
    layer.innerHTML = `
        <div class="sg-hole" hidden></div>
        <div class="sg-card" role="region" aria-live="polite">
            <p class="sg-count"></p>
            <div class="sg-dots" aria-hidden="true">${'<i></i>'.repeat(TOTAL)}</div>
            <h2 class="sg-title"></h2>
            <p class="sg-text"></p>
            <div class="sg-actions">
                <button type="button" class="sg-skip" data-sg="skip"></button>
                <span class="sg-wait"></span>
                <button type="button" class="btn btn-primary btn-sm" data-sg="ok"></button>
            </div>
        </div>
        <p class="sg-pill" hidden></p>
        <div class="sg-done" hidden>
            <div class="sg-done-card" role="dialog" aria-modal="true" aria-labelledby="sg-done-title">
                <svg viewBox="0 0 24 24" width="44" height="44" aria-hidden="true"><circle cx="12" cy="12" r="11" fill="currentColor"/><path d="M7 12.5l3.2 3.2L17 9" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                <h2 id="sg-done-title"></h2>
                <p></p>
                <div class="sg-code" hidden><span></span><strong></strong><small></small></div>
                <button type="button" class="btn btn-primary" data-sg="close"></button>
            </div>
        </div>`;
    document.body.append(layer);
    const q = (s) => layer.querySelector(s);
    return {
        layer, hole: q('.sg-hole'), card: q('.sg-card'), count: q('.sg-count'), dots: [...layer.querySelectorAll('.sg-dots i')],
        title: q('.sg-title'), text: q('.sg-text'), skip: q('[data-sg="skip"]'), wait: q('.sg-wait'), ok: q('[data-sg="ok"]'),
        pill: q('.sg-pill'), done: q('.sg-done'), doneTitle: q('.sg-done h2'), doneText: q('.sg-done p'), close: q('[data-sg="close"]'),
        code: q('.sg-code'),
    };
}

function placeHole(targets) {
    const els = [].concat(targets || []).filter(Boolean);
    if (!els.length) { ui.hole.hidden = true; return; }
    const vh = window.innerHeight;
    let rects = els.map((el) => el.getBoundingClientRect());
    // Two parts together only if they fit on the screen; else just the first.
    const union = (rs) => ({
        top: Math.min(...rs.map((r) => r.top)), left: Math.min(...rs.map((r) => r.left)),
        bottom: Math.max(...rs.map((r) => r.bottom)), right: Math.max(...rs.map((r) => r.right)),
    });
    let r = union(rects);
    if (rects.length > 1 && r.bottom - r.top > vh * 0.7) r = union(rects = rects.slice(0, 1));
    const pad = 6;
    Object.assign(ui.hole.style, {
        top: `${r.top - pad}px`, left: `${r.left - pad}px`,
        width: `${r.right - r.left + pad * 2}px`, height: `${r.bottom - r.top + pad * 2}px`,
    });
    ui.hole.hidden = false;

    // The note sits at the bottom, or at the top when the part is down there.
    const tabbar = document.querySelector('.tabbar');
    const low = tabbar && tabbar.offsetHeight ? tabbar.offsetHeight + 12 : 16;
    const cardH = ui.card.offsetHeight;
    const coversPart = r.bottom + pad > vh - low - cardH - 8;
    ui.card.classList.toggle('is-top', coversPart && r.top > cardH + 90);
    ui.card.style.setProperty('--sg-low', `${low}px`);
}

function scrollTo(targets) {
    const el = [].concat(targets || []).filter(Boolean)[0];
    if (!el) return;
    const r = el.getBoundingClientRect();
    if (r.top < 70 || r.bottom > window.innerHeight - 220) {
        el.scrollIntoView({ block: 'center', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
    }
}

function render() {
    if (!state) return;
    const view = current();
    const key = view.key;
    // Keep the Ask Ally button full size (it shrinks while scrolling) during its step.
    document.documentElement.classList.toggle('sg-ally', key === 's2');

    ui.done.hidden = key !== 'done';
    ui.card.hidden = key === 'done' || key === 'pill';
    ui.pill.hidden = key !== 'pill';
    if (key === 'done' || key === 'pill') ui.hole.hidden = true;

    if (key === 'done') {
        if (shownKey !== key) {
            ui.doneTitle.textContent = t.done[0];
            ui.doneText.textContent = t.done[1];
            ui.close.textContent = t.close;
            if (state.key) {
                ui.code.hidden = false;
                ui.code.children[0].textContent = t.code;
                ui.code.children[1].textContent = code(state.res || [], state.key);
                ui.code.children[2].textContent = t.codeHint;
            }
            ui.close.focus({ preventScroll: true });
        }
    } else if (key === 'pill') {
        ui.pill.textContent = t.pill;
    } else {
        if (shownKey !== key) {
            const n = Math.min(state.step, TOTAL - 1);
            ui.count.textContent = t.count.replace(':n', n + 1).replace(':total', TOTAL) + (view.optional ? ` · ${t.optional}` : '');
            ui.dots.forEach((d, i) => d.classList.toggle('is-on', i <= n));
            ui.title.textContent = view.copy[0];
            ui.text.textContent = view.copy[1];
            ui.skip.textContent = t.skip;
            ui.wait.textContent = view.ok ? '' : t.waiting;
            ui.ok.textContent = t.ok;
            ui.ok.hidden = !view.ok;
            ui.skip.hidden = !!view.ok || key === 'away';
            ui.card.classList.remove('is-new');
            void ui.card.offsetWidth;
            ui.card.classList.add('is-new');
            scrollTo(view.target);
        }
        placeHole(view.target);
    }
    shownKey = key;
}

function skip(result) {
    if (!state) return;
    next(typeof result === 'number' ? result : RESULT.skipped);
    shownKey = '';
    render();
}

function stop() {
    write(null);
    state = null;
    ui.layer.remove();
    clearInterval(timer);
    document.documentElement.classList.remove('sg-ally');
}

/*
 * "Back to the survey": closes this tab when the browser allows it (the survey
 * tab is still open behind it and already has the progress). Most phones don't
 * let a page close a tab it didn't open itself, so then this tab opens the
 * survey again, which picks up the saved answers and the guide's result.
 */
function backToSurvey() {
    const s = state;
    if (!s) return;
    report();
    const back = s.key
        ? `${SURVEY_URL}?role=passenger&k=${encodeURIComponent(s.key)}&code=${encodeURIComponent(code(s.res || [], s.key))}`
        : SURVEY_URL;
    stop();
    try { window.close(); } catch (e) { /* not allowed */ }
    setTimeout(() => { if (!window.closed) location.href = back; }, 300);
}

let timer = 0;
let frame = 0;

export function start() {
    state = read();
    if (!state) return;
    t = TEXT[state.lang] || TEXT.en;
    ui = build();

    ui.skip.addEventListener('click', () => skip(RESULT.skipped));
    // "Got it" after the bus and fare showed: that task is already marked done.
    ui.ok.addEventListener('click', () => skip(RESULT.done));
    ui.close.addEventListener('click', backToSurvey);

    // Ally: sending a question (typed or a quick choice) finishes step 2.
    document.addEventListener('submit', (e) => {
        if (state?.step === 1 && e.target.closest('[data-helper]')) skip(RESULT.done);
    }, true);
    document.addEventListener('click', (e) => {
        if (!state) return;
        if (state.step === 1 && e.target.closest('[data-helper] .helper-choices button, [data-helper] .helper-tile')) skip(RESULT.done);
        // Tapping Use my location counts, whether the phone finds it or not.
        else if (state.step === 2 && e.target.closest('[data-locate]')) setTimeout(() => skip(RESULT.done), 400);
    }, true);

    const follow = () => { cancelAnimationFrame(frame); frame = requestAnimationFrame(render); };
    window.addEventListener('scroll', follow, { passive: true, capture: true });
    window.addEventListener('resize', follow);
    // Pages swap parts in place (live updates, the trip form), so check again now and then.
    timer = setInterval(render, 400);
    // Leaving the page: stop moving things, so the page-change animation isn't cut short.
    window.addEventListener('pageswap', () => { clearInterval(timer); cancelAnimationFrame(frame); });
    render();
    report();
}

/*
 * Called by ui.js on every page. Starts the guide from the survey link, or goes
 * on with one already running in this tab. Returns true when a guide is on.
 */
export function boot() {
    const url = new URL(location.href);
    if (url.searchParams.get('guide') === 'passenger') {
        const lang = TEXT[url.searchParams.get('lang')] ? url.searchParams.get('lang') : 'en';
        const key = /^[A-Za-z0-9]{6,32}$/.test(url.searchParams.get('k') || '') ? url.searchParams.get('k') : null;
        write({ step: 0, sub: null, lang, key, res: [0, 0, 0, 0] });
        url.searchParams.delete('guide');
        url.searchParams.delete('lang');
        url.searchParams.delete('k');
        history.replaceState(history.state, '', url.pathname + url.search + url.hash);
        // The site in the survey's language too.
        const htmlLang = document.documentElement.lang || 'en';
        const want = lang === 'fil' ? 'fil' : lang;
        if (!htmlLang.startsWith(want)) {
            document.cookie = `bp_lang=${want}; path=/; max-age=31536000; samesite=lax`;
            location.reload();
            return true;
        }
    }
    if (!read()) return false;
    start();
    return true;
}
