/*
 * Shared behaviour for every page.
 * The initial theme is set earlier by the inline script in layouts/base,
 * before the CSS paints, so there's no flash. This file handles changes.
 */

import { withTransition, swapLive, fetchDoc, fromSavedCopy } from './live.js';
import { revealPromos } from './app-promo.js';

const KEY = 'bp-theme';
const PREFS = ['light', 'dark', 'system'];
const CANVAS = { light: '#F4F3EF', dark: '#121212' };

const root = document.documentElement;
const media = window.matchMedia('(prefers-color-scheme: dark)');
const systemTheme = () => (media.matches ? 'dark' : 'light');

function save(pref) {
    try {
        sessionStorage.setItem(KEY, pref);
    } catch (e) {
        // Private mode or storage blocked: the choice lasts for this page only.
    }
}

function applyTheme(pref) {
    const theme = pref === 'system' ? systemTheme() : pref;
    root.dataset.themePref = pref;
    root.dataset.theme = theme;
    root.style.colorScheme = theme;
    document.querySelector('meta[name="theme-color"]')?.setAttribute('content', CANVAS[theme]);
    document.querySelectorAll('[data-theme-toggle]').forEach((b) => b.setAttribute('aria-checked', String(theme === 'dark')));
}

// Theme switch: one tap, light <-> dark. The page changes at once; only the
// switch itself animates (knob, sun and moon, the little bus and its lights).
document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
    button.setAttribute('aria-checked', String(root.dataset.theme === 'dark'));
    button.addEventListener('click', () => {
        const next = root.dataset.theme === 'dark' ? 'light' : 'dark';
        const pref = next === systemTheme() ? 'system' : next;
        save(pref);
        applyTheme(pref);
    });
});

// Settings › This device: theme (for this visit, like the switch) and text
// size (kept on this device). The buttons show which one is in use.
function markPrefs() {
    document.querySelectorAll('[data-pref-theme]').forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.prefTheme === (root.dataset.themePref || 'system'))));
    document.querySelectorAll('[data-pref-text]').forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.prefText === (root.dataset.text || 'm'))));
}
document.querySelectorAll('[data-pref-theme]').forEach((b) => b.addEventListener('click', () => {
    save(b.dataset.prefTheme);
    applyTheme(b.dataset.prefTheme);
    markPrefs();
}));
document.querySelectorAll('[data-pref-text]').forEach((b) => b.addEventListener('click', () => {
    const size = b.dataset.prefText;
    if (size === 'm') delete root.dataset.text; else root.dataset.text = size;
    try { if (size === 'm') localStorage.removeItem('bp-text'); else localStorage.setItem('bp-text', size); } catch (e) { /* this page only */ }
    markPrefs();
}));
markPrefs();

// Dialogs opened by a button (admin: Download report). Tap outside to close.
document.querySelectorAll('[data-open-dialog]').forEach((button) => button.addEventListener('click', () => {
    const dialog = document.getElementById(button.dataset.openDialog);
    if (!dialog?.showModal) return;
    dialog.showModal();
    dialog.addEventListener('click', (e) => { if (e.target === dialog) dialog.close(); }, { once: true });
}));
document.querySelectorAll('[data-close-dialog]').forEach((b) => b.addEventListener('click', () => b.closest('dialog')?.close()));
// A download starts the file and closes the dialog (the page stays).
document.querySelectorAll('dialog form[method="GET"]').forEach((f) => f.addEventListener('submit', () => setTimeout(() => f.closest('dialog')?.close(), 150)));

// Picking a file uploads it at once (profile picture).
document.querySelectorAll('input[type="file"][data-auto-submit]').forEach((input) => input.addEventListener('change', () => {
    if (input.files?.length) input.form.requestSubmit ? input.form.requestSubmit() : input.form.submit();
}));

// Forms with data-remember keep the last choice of their radio buttons on this device.
document.querySelectorAll('form[data-remember]').forEach((form) => {
    const key = form.dataset.remember;
    try {
        const saved = JSON.parse(localStorage.getItem(key) || '{}');
        Object.entries(saved).forEach(([name, value]) => {
            const input = form.querySelector(`input[type="radio"][name="${CSS.escape(name)}"][value="${CSS.escape(String(value))}"]`);
            if (input) input.checked = true;
        });
    } catch (e) { /* nothing saved */ }
    form.addEventListener('change', () => {
        const values = {};
        form.querySelectorAll('input[type="radio"]:checked').forEach((r) => { values[r.name] = r.value; });
        try { localStorage.setItem(key, JSON.stringify(values)); } catch (e) { /* this page only */ }
    });
});

// Language menu: one open at a time; tap outside or press Esc to close.
const picks = [...document.querySelectorAll('details[data-pick]')];
picks.forEach((pick) => pick.addEventListener('toggle', () => {
    if (pick.open) picks.forEach((other) => { if (other !== pick) other.open = false; });
}));
document.addEventListener('click', (event) => {
    picks.forEach((pick) => { if (pick.open && !pick.contains(event.target)) pick.open = false; });
});
document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;
    picks.forEach((pick) => {
        if (pick.open) { pick.open = false; pick.querySelector('summary')?.focus(); }
    });
});

// Follow the phone switching between light and dark.
media.addEventListener('change', () => {
    if (root.dataset.themePref === 'system') applyTheme('system');
});

// Links marked data-swap="#id" (the direction switches on Home and the admin
// dashboard) load the new content into that element in place: no reload, no
// scroll jump, a short fade. If anything fails, the link works as a normal link.
// The other direction is fetched ahead (when idle, or on hover/touch), so a tap
// shows it at once; a copy is used for 30 seconds at most.
const ahead = new Map();
const AHEAD_MS = 30000;
function fetchAhead(href) {
    const hit = ahead.get(href);
    if (hit && Date.now() - hit.at < AHEAD_MS) return hit.page;
    const page = fetch(href, { headers: { 'X-Requested-With': 'fetch' }, credentials: 'same-origin' })
        .then((r) => (r.ok ? r.text() : Promise.reject(new Error(`HTTP ${r.status}`))));
    page.catch(() => ahead.delete(href));
    ahead.set(href, { at: Date.now(), page });
    return page;
}
function prefetchSwaps() {
    if (navigator.connection?.saveData) return;
    const idle = window.requestIdleCallback || ((f) => setTimeout(f, 1500));
    idle(() => document.querySelectorAll('a[data-swap]:not([aria-current])').forEach((a) => fetchAhead(a.href)));
}
prefetchSwaps();
['pointerenter', 'touchstart', 'focusin'].forEach((type) => document.addEventListener(type, (event) => {
    const link = event.target.closest?.('a[data-swap]:not([aria-current])');
    if (link) fetchAhead(link.href);
}, { capture: true, passive: true }));

document.addEventListener('click', async (event) => {
    const link = event.target.closest('a[data-swap]');
    if (!link || event.metaKey || event.ctrlKey || event.shiftKey || event.button !== 0) return;
    const target = document.querySelector(link.dataset.swap);
    if (!target) return;
    event.preventDefault();
    if (link.getAttribute('aria-current')) return;

    // The highlight slides to the tapped direction right away; the new
    // content waits until it has finished sliding, so it doesn't jump.
    link.parentElement.querySelectorAll('a[aria-current]').forEach((a) => a.removeAttribute('aria-current'));
    link.setAttribute('aria-current', 'true');
    const slid = new Promise((resolve) => { setTimeout(resolve, matchMedia('(prefers-reduced-motion: reduce)').matches ? 0 : 240); });

    target.setAttribute('aria-busy', 'true');
    try {
        const [html] = await Promise.all([fetchAhead(link.href), slid]);
        ahead.delete(link.href); // used: the next tap gets fresh numbers
        const fresh = new DOMParser().parseFromString(html, 'text/html').querySelector(link.dataset.swap);
        if (!fresh) throw new Error('Nothing to swap in');

        const href = link.getAttribute('href');
        const swap = () => {
            target.replaceWith(fresh);
            openWide(fresh);
            fresh.classList.add('is-swapped');
            fresh.querySelector(`a[data-swap][href="${CSS.escape(href)}"]`)?.focus({ preventScroll: true });
        };
        history.replaceState(null, '', link.href);
        setTimeout(prefetchSwaps, 0);
        if (document.startViewTransition && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
            document.startViewTransition(swap);
        } else {
            swap();
        }
    } catch (e) {
        location.href = link.href;
    }
});

// Password fields: Show / Hide.
document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-reveal]');
    if (!button) return;
    const input = document.getElementById(button.dataset.reveal);
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    button.textContent = show ? (button.dataset.hide || 'Hide') : (button.dataset.show || 'Show');
    button.setAttribute('aria-pressed', String(show));
    input.focus();
});

// Forms: disable the submit button after the first tap so a slow
// connection can't send the same form twice.
document.addEventListener('submit', (event) => {
    const button = event.target.querySelector('button[type="submit"][data-busy-label]');
    if (!button || event.defaultPrevented) return; // sent by script, which shows its own state
    if (!navigator.onLine) return; // no signal: the form stays (see the end of this file)
    button.disabled = true;
    button.setAttribute('aria-busy', 'true');
    button.innerHTML = `<span class="spinner" aria-hidden="true"></span><span>${button.dataset.busyLabel}</span>`;
});

// Toasts: fade out after a few seconds, or on the close button.
document.querySelectorAll('.toast').forEach((toast) => {
    const close = () => {
        toast.classList.add('is-leaving');
        setTimeout(() => toast.remove(), 200);
    };
    toast.querySelector('.toast-close')?.addEventListener('click', close);
    setTimeout(close, 6000);
});

// "Copy link" buttons (hidden when the browser can't copy).
document.querySelectorAll('[data-copy-link]').forEach((button) => {
    if (!navigator.clipboard) {
        button.hidden = true;
        return;
    }
    const label = button.querySelector('span');
    const original = label.textContent;
    let timer = null;
    button.addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(button.dataset.copyLink);
        } catch (e) {
            return; // copying was blocked; nothing else to do
        }
        // The check and "Link copied" show only now, then go back after 2 s.
        button.classList.add('is-copied');
        label.textContent = button.dataset.copiedLabel;
        clearTimeout(timer);
        timer = setTimeout(() => {
            button.classList.remove('is-copied');
            label.textContent = original;
        }, 2000);
    });
});

// ---------- Loading the next page ----------
// A bar along the top edge shows at once that the tap was received. If the
// next page takes long (weak signal), gray placeholders in the shape of a
// page replace the old content until it arrives.
const progress = document.createElement('div');
progress.className = 'nav-progress';
progress.setAttribute('aria-hidden', 'true');
document.body.append(progress);
let navTimers = [];
let lit = null; // menu item lit early: { now, before }

function showSkeleton() {
    const main = document.getElementById('main');
    if (!main || main.classList.contains('is-loading')) return;
    const wrap = main.querySelector(':scope > .wrap');
    const block = (height, width = '') => `<span class="skeleton" style="height:${height}px;${width && `width:${width}`}"></span>`;
    const skeleton = document.createElement('div');
    skeleton.className = `page-skeleton ${wrap ? wrap.className : ''}`;
    skeleton.setAttribute('aria-hidden', 'true');
    skeleton.innerHTML = block(36, 'min(60%, 320px)')
        + (wrap ? '' : `<div class="page-skeleton-row">${block(88).repeat(4)}</div>`)
        + block(200) + block(120) + block(120);
    main.prepend(skeleton);
    main.classList.add('is-loading');
    main.setAttribute('aria-busy', 'true');
}

// Phone tab bar: the red circle glides to a tab and takes its icon.
function placeBead(bar, tab) {
    const bead = bar.querySelector('[data-tab-bead]');
    bar.classList.toggle('has-current', Boolean(tab));
    if (!tab) return;
    bar.style.setProperty('--tab-at', [...bar.querySelectorAll('a.tab')].indexOf(tab));
    if (bead) bead.innerHTML = tab.querySelector('svg')?.outerHTML || '';
}

function endNav() {
    navTimers.forEach(clearTimeout);
    navTimers = [];
    progress.classList.remove('is-active');
    if (lit) { // back on this page (Back button): the menu shows this page again
        lit.now.removeAttribute('aria-current');
        lit.before.forEach((item) => item.setAttribute('aria-current', 'page'));
        const bar = lit.now.closest('.tabbar-meniscus');
        if (bar) placeBead(bar, lit.before[0]);
        lit = null;
    }
    const main = document.getElementById('main');
    main?.querySelector(':scope > .page-skeleton')?.remove();
    main?.classList.remove('is-loading');
    main?.removeAttribute('aria-busy');
}

function startNav(withSkeleton) {
    endNav();
    progress.classList.add('is-active');
    if (withSkeleton) navTimers.push(setTimeout(showSkeleton, 450));
    navTimers.push(setTimeout(endNav, 15000)); // the page never came (offline, or a file download)
}

document.addEventListener('click', (event) => {
    const link = event.target.closest('a[href]');
    if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    if (link.target || link.hasAttribute('download') || link.dataset.swap) return;
    const url = new URL(link.href, location.href);
    if (url.origin !== location.origin) return;
    if (url.pathname === location.pathname && url.search === location.search) return; // same page (#anchor)

    // A tapped menu item lights up at once, before the page arrives.
    const menu = link.closest('.tabbar, .app-nav, .admin-nav');
    startNav(true);
    if (menu) {
        lit = { now: link, before: [...menu.querySelectorAll('[aria-current]')] };
        lit.before.forEach((item) => item.removeAttribute('aria-current'));
        link.setAttribute('aria-current', 'page');
        // Phone tab bar: the red circle glides to the tapped tab and takes its icon.
        if (menu.classList.contains('tabbar-meniscus')) placeBead(menu, link);
    }
});

document.addEventListener('submit', (event) => {
    setTimeout(() => { if (!event.defaultPrevented) startNav(false); }, 0);
});

// Coming back with the Back button shows the page as it was.
window.addEventListener('pageshow', endNav);

// ---------- Sections folded on phones (details[data-fold-phone]) ----------
// They come closed; wider screens open them. A map inside needs a resize
// once it shows, or it draws at zero size.
const wideScreen = matchMedia('(min-width: 640px)');
function openWide(root = document) {
    if (wideScreen.matches) root.querySelectorAll('details[data-fold-phone]').forEach((d) => { d.open = true; });
}
openWide();
document.addEventListener('toggle', (event) => {
    if (event.target instanceof HTMLDetailsElement && event.target.matches('[data-fold-phone]') && event.target.open) {
        window.dispatchEvent(new Event('resize'));
    }
}, true);

// ---------- Sections that keep themselves up to date ----------
// <section id="..." data-live="30" data-version="..."> is fetched again every
// 30 seconds while the tab is visible, and swapped in only when it changed.
// All live parts of a page share ONE check (the same fetch), and while nothing
// changed the server answers with an empty 204, so no data is used.
const liveIds = [...document.querySelectorAll('[data-live][id]')].map((el) => el.id);
if (liveIds.length) {
    const every = (Number(document.getElementById(liveIds[0]).dataset.live) || 30) * 1000;
    const tick = async () => {
        if (document.visibilityState !== 'visible') return;
        const shown = liveIds.map((id) => document.getElementById(id)).filter(Boolean);
        if (!shown.length) return;
        try {
            const doc = await fetchDoc(location.href, shown[0].dataset.version);
            if (doc.same) {
                if (doc.updated) document.querySelectorAll('[data-updated]').forEach((el) => { el.textContent = doc.updated; });
            } else {
                for (const current of shown) {
                    const fresh = doc.getElementById(current.id);
                    if (!fresh) throw new Error('Section missing');
                    if (fresh.dataset.version !== current.dataset.version) {
                        fresh.classList.remove('route-intro');
                        fresh.querySelectorAll('.route-intro').forEach((el) => el.classList.remove('route-intro'));
                        await swapLive(current, fresh);
                        revealPromos(document.getElementById(current.id) ?? document);
                    } else {
                        current.querySelectorAll('[data-updated]').forEach((el, i) => {
                            el.textContent = fresh.querySelectorAll('[data-updated]')[i]?.textContent ?? el.textContent;
                        });
                    }
                }
            }
            liveIds.forEach((id) => document.getElementById(id)?.classList.remove('is-stale'));
            document.dispatchEvent(new Event('live:ok'));
        } catch (e) {
            shown.forEach((el) => el.classList.add('is-stale'));
            document.dispatchEvent(new Event('live:fail'));
        }
    };
    setInterval(tick, every);
    // Back on the page after a while (phone unlocked, tab switched): check now.
    document.addEventListener('visibilitychange', () => { if (document.visibilityState === 'visible') tick(); });
    // Opened from the phone's saved copy: the buses shown are old, so update now.
    if (fromSavedCopy()) tick();
}

// A page opened from the saved copy (or brought back with Back) is older
// than it looks: live sections refresh (above, tracker.js) and Ally gets a
// fresh form token for sending a complaint.
function freshenOldPage() {
    const helper = document.querySelector('[data-helper]');
    if (!helper?.dataset.token) return;
    fetch(helper.dataset.token, { headers: { Accept: 'application/json' }, cache: 'no-store', credentials: 'same-origin' })
        .then((r) => r.json())
        .then((d) => { if (d.token) helper.dataset.csrf = d.token; })
        .catch(() => {});
}
if (fromSavedCopy()) freshenOldPage();
window.addEventListener('pageshow', (event) => {
    if (!event.persisted) return;
    freshenOldPage();
    document.dispatchEvent(new Event('bp:old-page'));
});

// ---------- Card carousels (announcements on the landing page) ----------
// Swipe on a phone; on a wide screen, round arrow buttons page through.
document.querySelectorAll('[data-carousel]').forEach((carousel) => {
    const track = carousel.querySelector('[data-carousel-track]');
    const prev = carousel.querySelector('[data-carousel-prev]');
    const next = carousel.querySelector('[data-carousel-next]');
    if (!track || !prev || !next) return;

    const sync = () => {
        prev.hidden = track.scrollLeft <= 4;
        next.hidden = track.scrollLeft + track.clientWidth >= track.scrollWidth - 4;
    };
    const page = (direction) => track.scrollBy({ left: direction * track.clientWidth * 0.9, behavior: 'smooth' });

    prev.addEventListener('click', () => page(-1));
    next.addEventListener('click', () => page(1));
    track.addEventListener('scroll', sync, { passive: true });
    window.addEventListener('resize', sync);
    sync();
});

// EN | FIL: slide the thumb to the tapped language right away; the page then reloads in it.
document.addEventListener('click', (event) => {
    const link = event.target.closest('.lang-switch a');
    if (!link || link.hasAttribute('aria-current') || event.metaKey || event.ctrlKey || event.shiftKey) return;
    link.parentElement.querySelectorAll('[aria-current]').forEach((a) => a.removeAttribute('aria-current'));
    link.setAttribute('aria-current', 'true');
});

// Admin on phones and tablets: Menu / More slides up the sheet with every page.
const adminSide = document.querySelector('[data-admin-side]');
if (adminSide) {
    const scrim = document.querySelector('.admin-scrim');
    const toggles = document.querySelectorAll('button[data-admin-menu]');
    const setMenu = (open) => {
        adminSide.classList.toggle('is-open', open);
        if (scrim) scrim.hidden = !open;
        toggles.forEach((b) => b.setAttribute('aria-expanded', String(open)));
        if (open) adminSide.querySelector('.admin-nav a')?.focus({ preventScroll: true });
    };
    document.querySelectorAll('[data-admin-menu]').forEach((el) => el.addEventListener('click', () => setMenu(!adminSide.classList.contains('is-open') && el !== scrim)));
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && adminSide.classList.contains('is-open')) setMenu(false); });
}

// Help: a guided tour of the page, for people new to the system. Optional: it
// starts from the Help button, or after a new visitor says yes to the welcome
// question. Answers are kept in this browser only. tour.js is fetched only when
// a tour actually starts, so pages stay light.
const tourSteps = document.getElementById('tour-steps');
const helpButton = document.querySelector('[data-tour-start]');
const HELP = { never: 'bp-help-never', guided: 'bp-help-guided', seen: 'bp-help-seen', asked: 'bp-help-asked' };

function store(kind, key, value) {
    try {
        const s = kind === 'session' ? sessionStorage : localStorage;
        if (value === undefined) return s.getItem(key);
        if (value === null) s.removeItem(key);
        else s.setItem(key, value);
    } catch (e) {
        // Storage blocked: the welcome question may come back next time.
    }
    return null;
}

function seenPages() {
    try { return JSON.parse(store('local', HELP.seen) || '[]'); } catch (e) { return []; }
}

function startTour(opener) {
    const page = tourSteps?.dataset.page;
    import('./tour.js').then((tour) => tour.start(opener, (reason) => {
        if (page && !seenPages().includes(page)) store('local', HELP.seen, JSON.stringify([...seenPages(), page]));
        // Skipping a tour ends the guided first visit; Help still works anytime.
        if (reason === 'skip') store('local', HELP.guided, null);
    }));
}

function askNewVisitor() {
    const d = tourSteps.dataset;
    const box = document.createElement('div');
    box.className = 'help-prompt';
    box.setAttribute('role', 'dialog');
    box.setAttribute('aria-labelledby', 'help-prompt-title');

    const title = document.createElement('p');
    title.className = 'help-prompt-title';
    title.id = 'help-prompt-title';
    title.textContent = d.welcomeTitle;
    const text = document.createElement('p');
    text.className = 'help-prompt-text';
    text.textContent = d.welcomeText;

    const label = document.createElement('label');
    label.className = 'check help-prompt-check';
    const check = document.createElement('input');
    check.type = 'checkbox';
    const checkText = document.createElement('span');
    checkText.textContent = d.welcomeNever;
    label.append(check, checkText);

    const actions = document.createElement('div');
    actions.className = 'help-prompt-actions';
    const no = document.createElement('button');
    no.type = 'button';
    no.className = 'btn btn-quiet btn-sm';
    no.textContent = d.welcomeNo;
    const yes = document.createElement('button');
    yes.type = 'button';
    yes.className = 'btn btn-primary btn-sm';
    yes.textContent = d.welcomeYes;
    actions.append(no, yes);

    // Language first: the guide is shown in the language picked here.
    const langs = document.createElement('nav');
    langs.className = 'lang-seg';
    langs.setAttribute('aria-label', d.langLabel);
    [['en', 'English', d.langEn], ['fil', 'Tagalog', d.langFil], ['ceb', 'Cebuano', d.langCeb]].forEach(([code, name, href]) => {
        const a = document.createElement('a');
        a.href = href;
        a.lang = code;
        a.textContent = name;
        if (d.lang === code) a.setAttribute('aria-current', 'true');
        langs.append(a);
    });

    box.append(langs, title, text, label, actions);
    const close = (startIt) => {
        store('session', HELP.asked, '1');
        if (check.checked) store('local', HELP.never, '1');
        box.remove();
        if (startIt) {
            store('local', HELP.guided, '1');
            startTour(helpButton);
        }
    };
    no.addEventListener('click', () => close(false));
    yes.addEventListener('click', () => close(true));
    box.addEventListener('keydown', (e) => { if (e.key === 'Escape') close(false); });

    // Above the phone tab bar when it shows.
    const tabbar = document.querySelector('.tabbar');
    if (tabbar && tabbar.offsetHeight) box.style.bottom = `${tabbar.offsetHeight + (tabbar.classList.contains('tabbar-meniscus') ? 40 : 12)}px`;
    document.body.append(box);
}

// Survey guide: only for a tab opened from the evaluation survey's link
// (survey-guide.js). While it runs, the Help welcome and tours stay quiet.
let surveyGuide = false;
try { surveyGuide = /[?&]guide=passenger\b/.test(location.search) || !!sessionStorage.getItem('bp-guide'); } catch (e) { /* storage blocked */ }
if (surveyGuide) import('./survey-guide.js').then((m) => m.boot()).catch(() => {});

if (tourSteps) {
    document.querySelectorAll('[data-tour-start]').forEach((button) => {
        button.hidden = false;
        button.addEventListener('click', () => startTour(button));
    });

    const page = tourSteps.dataset.page;
    const firstTimeHere = page && !seenPages().includes(page) && !surveyGuide;
    if (store('local', HELP.guided) && firstTimeHere) {
        // A new visitor who said yes: show each page's tour the first time they open it.
        setTimeout(() => startTour(helpButton), 600);
    } else if (!store('local', HELP.never) && !store('local', HELP.guided) && !store('session', HELP.asked) && firstTimeHere) {
        // Ask once the visitor has had a look: after they scroll a little, or
        // after a few seconds. Never straight away over the page they came to see.
        let asked = false;
        // One question at a time: wait while the privacy question is still on
        // screen, or while the visitor is typing or picking a stop.
        const busy = () => !!document.querySelector('[data-consent]')
            || !!document.activeElement?.closest?.('input, textarea, select, [data-pick][open]');
        const ask = () => {
            if (asked) return;
            if (busy()) { setTimeout(ask, 3000); return; }
            asked = true;
            removeEventListener('scroll', onScroll);
            askNewVisitor();
        };
        const onScroll = () => { if (scrollY > innerHeight * 0.4) ask(); };
        addEventListener('scroll', onScroll, { passive: true });
        setTimeout(ask, 8000);
    }
}

// Ally, the chat helper: the chat button shows on public pages; the chat itself loads
// on the first tap.
const helper = document.querySelector('[data-helper]');
if (helper) {
    document.querySelectorAll('[data-helper-open]').forEach((button) => {
        button.hidden = false;
        button.addEventListener('click', () => import('./helper.js').then((m) => m.toggle(helper, button)));
    });
    // Phones: while the passenger scrolls or taps the page, the round chat
    // button tucks into the edge so it doesn't cover what they are reading,
    // then comes back once they stop.
    const fab = helper.querySelector('.helper-fab');
    // Phones: the tab bar's real height, so the button floats just above it.
    const bar = document.querySelector('.tabbar');
    if (fab && bar && 'ResizeObserver' in window) {
        new ResizeObserver(() => document.documentElement.style.setProperty('--tabbar-h', `${bar.offsetHeight}px`)).observe(bar);
    }
    if (fab) {
        let idle;
        const tuck = (event) => {
            if (event?.target?.closest?.('.helper')) return;
            fab.classList.add('is-mini');
            clearTimeout(idle);
            idle = setTimeout(() => fab.classList.remove('is-mini'), 1400);
        };
        window.addEventListener('scroll', tuck, { passive: true });
        document.addEventListener('pointerdown', tuck, { passive: true });
    }

    // Ally sent the passenger here to see something: point at it.
    try {
        const show = sessionStorage.getItem('bp-kondi-show');
        if (show) {
            sessionStorage.removeItem('bp-kondi-show');
            import('./helper.js').then((m) => setTimeout(() => m.spotlight(show), 300));
        }
    } catch (e) { /* storage off */ }
    // Left open on the last page: open it again here, conversation and all.
    try {
        if (sessionStorage.getItem('bp-kondi-open') === '1') import('./helper.js').then((m) => m.resume(helper));
    } catch (e) { /* nothing saved */ }
}

// "Get the app" spots: Android or iPhone only, never inside the app.
revealPromos();

// Pages saved on the phone, offline page, "Install app" (public/sw.js).
if ('serviceWorker' in navigator && window.isSecureContext) {
    window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js').catch(() => {}));
}

// ---------------------------------------------------------------- swipe tabs
// Phones: a sideways swipe on the page moves to the next or previous tab in
// the bottom bar (Home, Track a bus, Fares, News). Built to avoid accidents:
// - only a clear, mostly sideways swipe counts (long enough, not diagonal);
// - swipes that start at the screen edge are left to the phone's own Back gesture;
// - never on things that scroll sideways or take input: the fare table, the
//   news carousel, the direction and bus-type buttons, forms, the chat, menus,
//   the guided tour, or a zoomed-in page;
// - the page follows the finger a little, so a half swipe can be dropped
//   by letting go early, and nothing happens.
(() => {
    const bar = document.querySelector('.tabbar:not(.admin-tabbar)');
    const main = document.getElementById('main');
    if (!bar || !main || !window.matchMedia('(pointer: coarse)').matches) return;

    const EDGE = 28; // px left to the phone's own back/forward gestures
    const calm = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const tabs = [...bar.querySelectorAll('a.tab')];
    const here = tabs.findIndex((t) => t.getAttribute('aria-current') === 'page');
    if (here < 0) return;

    const blocked = (el) => {
        if (el.closest('input, select, textarea, button, [contenteditable], .segmented, .route-map, .helper, .pick, .tour-pop, .tour-spot, .carousel-track, .matrix-wrap, dialog')) return true;
        // Anything that scrolls sideways keeps its own swipe.
        for (let n = el; n && n !== document.body; n = n.parentElement) {
            const o = getComputedStyle(n).overflowX;
            if ((o === 'auto' || o === 'scroll') && n.scrollWidth > n.clientWidth + 4) return true;
        }
        return false;
    };

    let start = null;
    let dx = 0;
    let decided = null; // 'x' once it is clearly sideways, 'y' once it is a scroll

    const reset = () => {
        main.style.transition = calm ? '' : 'transform 200ms ease';
        main.style.transform = '';
        setTimeout(() => { main.style.transition = ''; }, 220);
        start = null; dx = 0; decided = null;
    };

    document.addEventListener('touchstart', (e) => {
        start = null;
        if (e.touches.length !== 1 || window.innerWidth >= 768) return;
        if ((window.visualViewport?.scale ?? 1) > 1.01) return; // zoomed in: panning, not swiping
        if (document.querySelector('.helper.is-open, .tour-pop, details.pick[open]')) return;
        const t = e.touches[0];
        if (t.clientX < EDGE || t.clientX > window.innerWidth - EDGE) return;
        if (!main.contains(e.target) || blocked(e.target)) return;
        start = { x: t.clientX, y: t.clientY, at: Date.now() };
        dx = 0; decided = null;
    }, { passive: true });

    document.addEventListener('touchmove', (e) => {
        if (!start) return;
        const t = e.touches[0];
        dx = t.clientX - start.x;
        const dy = t.clientY - start.y;
        if (!decided && (Math.abs(dx) > 12 || Math.abs(dy) > 12)) {
            decided = Math.abs(dx) > Math.abs(dy) * 2 ? 'x' : 'y';
        }
        if (decided === 'y') { start = null; return; }
        if (decided === 'x' && !calm) {
            const target = tabs[here + (dx < 0 ? 1 : -1)];
            const pull = target ? dx * 0.35 : dx * 0.1; // barely moves where there is no tab
            main.style.transform = `translateX(${Math.max(-70, Math.min(70, pull))}px)`;
        }
    }, { passive: true });

    document.addEventListener('touchend', () => {
        if (!start || decided !== 'x') { if (start) reset(); return; }
        const quick = Date.now() - start.at < 450;
        const far = Math.abs(dx) > Math.max(90, window.innerWidth * 0.3);
        const target = tabs[here + (dx < 0 ? 1 : -1)];
        if (target && (far || (quick && Math.abs(dx) > 70))) {
            start = null;
            main.style.transform = ''; // let the page transition start from a still page
            target.click();
            return;
        }
        reset();
    }, { passive: true });

    document.addEventListener('touchcancel', () => { if (start) reset(); }, { passive: true });
    // Coming back with the browser's Back button: put the page straight.
    window.addEventListener('pageshow', () => { main.style.transform = ''; });
})();

// PulsoIcon motion for Home's big buttons and the chat button. Only loaded
// where such an icon is on the page, not under reduced motion, and only once
// the page has finished loading and the phone is idle, so it never slows
// the page down.
if (document.querySelector('svg[data-icon-play]') && !matchMedia('(prefers-reduced-motion: reduce)').matches && !document.documentElement.classList.contains('lite')) {
    const later = window.requestIdleCallback || ((fn) => setTimeout(fn, 600));
    const start = () => later(() => import('./icon-motion.js').catch(() => {}), { timeout: 2500 });
    if (document.readyState === 'complete') start();
    else window.addEventListener('load', start, { once: true });
}

// ---------- Pictures: fade in over their skeleton once loaded ----------
document.querySelectorAll('.stage-photo').forEach((box) => {
    const img = box.querySelector('.stage-bus-photo') || box.querySelector('img');
    const done = () => box.classList.add('is-loaded');
    if (!img || (img.complete && img.naturalWidth)) { done(); return; }
    img.addEventListener('load', done, { once: true });
    img.addEventListener('error', done, { once: true });
    setTimeout(done, 4000); // never hide a picture for long on a slow phone
});

// ---------- Privacy choice: count trips or not (asked once, kept a year) ----------
document.addEventListener('click', (event) => {
    const answer = event.target.closest('[data-consent-answer]');
    if (!answer) return;
    const value = answer.dataset.consentAnswer === 'yes' ? 'yes' : 'no';
    document.cookie = `bp_consent=${value}; Max-Age=${60 * 60 * 24 * 365}; Path=/; SameSite=Lax${location.protocol === 'https:' ? '; Secure' : ''}`;
    const box = answer.closest('[data-consent]');
    box?.classList.add('is-leaving');
    setTimeout(() => box?.remove(), 250);
    document.querySelectorAll('[data-consent-now]').forEach((el) => { el.textContent = el.dataset[value === 'yes' ? 'yes' : 'no']; });
    // The Data Privacy page: show only the button that changes the answer.
    document.querySelectorAll('[data-consent-state]').forEach((el) => { el.dataset.consentState = value; });
});

// ---------- Slow phone check (once): turn off decorative animation if frames lag ----------
// After the page has loaded and gone quiet, time 45 frames. If they average
// slower than about 30 per second, this phone gets "lite" from now on (no
// moving bus, no pulsing buttons, no shimmer). Checked again after 2 weeks.
(() => {
    const root = document.documentElement;
    let saved = null;
    try { saved = JSON.parse(localStorage.getItem('bp-lite-at') || 'null'); } catch (e) { saved = null; }
    // Phones only, never the admin pages, and never once the person chose with the switch.
    if (!matchMedia('(pointer: coarse)').matches || /^\/admin(\/|$)/.test(location.pathname)) return;
    try { if (localStorage.getItem('bp-lite-user') !== null) return; } catch (e) { /* private mode */ }
    if (root.classList.contains('lite') && !saved) return; // memory or Data Saver already decided
    if (saved && Date.now() - saved < 14 * 864e5) return;
    const measure = () => {
        if (document.hidden) return;
        let n = 0; let slow = 0; let last = performance.now();
        const frame = (t) => {
            if (t - last > 34) slow++;
            last = t;
            if (++n < 45) { requestAnimationFrame(frame); return; }
            const lag = slow > 12;
            try {
                localStorage.setItem('bp-lite', lag ? '1' : '0');
                localStorage.setItem('bp-lite-at', JSON.stringify(Date.now()));
            } catch (e) { /* private mode */ }
            if (lag) root.classList.add('lite');
        };
        requestAnimationFrame(frame);
    };
    const later = window.requestIdleCallback || ((fn) => setTimeout(fn, 1500));
    addEventListener('load', () => later(measure, { timeout: 4000 }), { once: true });
})();

// ---------- Lite mode switch (Home and Get the app; phones only) ----------
// On: fewer animations. The choice is kept on the phone and wins over the
// automatic check. Most of it takes effect right away (CSS reads html.lite).
(() => {
    const root = document.documentElement;
    const switches = document.querySelectorAll('[data-lite-toggle]');
    if (!switches.length || !matchMedia('(pointer: coarse)').matches) return;
    const sync = () => switches.forEach((b) => b.setAttribute('aria-checked', String(root.classList.contains('lite'))));
    document.querySelectorAll('[data-lite-row]').forEach((row) => { row.hidden = false; });
    sync();
    switches.forEach((b) => b.addEventListener('click', () => {
        const on = !root.classList.contains('lite');
        root.classList.toggle('lite', on);
        try { localStorage.setItem('bp-lite-user', on ? '1' : '0'); } catch (e) { /* private mode */ }
        sync();
    }));
})();

// ---------- Home: soft blur at the bottom of the screen while scrolling ----------
// Shown once the page is scrolled a little, hidden at the very end so the
// footer reads clearly. One passive listener, work done once per frame.
(() => {
    const blur = document.querySelector('[data-scroll-blur]');
    if (!blur) return;
    let ticking = false;
    const update = () => {
        ticking = false;
        const end = document.documentElement.scrollHeight - innerHeight - 40;
        blur.classList.toggle('is-on', scrollY > 60 && scrollY < end);
    };
    addEventListener('scroll', () => { if (!ticking) { ticking = true; requestAnimationFrame(update); } }, { passive: true });
    update();
})();

// ---------- No signal: one strip on every page ----------
// Keeps what is on screen, says how old it is, and clears when signal returns.
// The inspector page has its own note (with the reports waiting), so not there.
if (!document.getElementById('signal-note')) {
    const strip = document.createElement('div');
    strip.className = 'offline-strip';
    strip.setAttribute('role', 'status');
    strip.hidden = true;
    document.body.prepend(strip);
    // When the server made this page: for a saved copy, that is how old it is.
    const made = Number(document.querySelector('meta[name="bp-made"]')?.content) * 1000;
    let lastGood = made > 0 && made < Date.now() ? made : Date.now();
    const words = document.documentElement.dataset;
    // Pages with bus times warn that times may be off; the rest just say "saved copy".
    const hasTimes = !!document.querySelector('[data-live], [data-eta]');
    const clock = (ms) => new Date(ms).toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' });
    const render = () => {
        const mins = Math.max(0, Math.round((Date.now() - lastGood) / 60000));
        strip.textContent = ((hasTimes ? words.offlineText : words.offlineSaved) || 'No signal. Last update :time (:min min ago).')
            .replace(':time', clock(lastGood)).replace(':min', mins);
    };
    let timer = null;
    const show = () => {
        document.documentElement.classList.add('is-offline');
        strip.hidden = false;
        render();
        timer ??= setInterval(render, 30000);
    };
    const hide = () => {
        document.documentElement.classList.remove('is-offline');
        strip.hidden = true;
        clearInterval(timer); timer = null;
    };
    addEventListener('offline', show);
    addEventListener('online', () => { hide(); document.dispatchEvent(new Event('visibilitychange')); });
    // Live checks report here: fail = show (with the last good time), success = hide.
    document.addEventListener('live:ok', () => { lastGood = Date.now(); hide(); });
    document.addEventListener('live:fail', show);
    if (!navigator.onLine) show();
}

// ---------- No signal: forms never send into nothing ----------
// A form sent with no signal would leave a browser error page and lose what
// was typed. Instead the page stays, the button says so, and the text stays.
// Forms that handle no signal themselves (inspector reports, Ally) stop the
// send first, so they are left alone.
document.addEventListener('submit', (event) => {
    if (event.defaultPrevented || navigator.onLine) return;
    const form = event.target;
    if ((form.getAttribute('method') || 'get').toLowerCase() === 'get' && !form.closest('[data-needs-signal]')) return;
    event.preventDefault();
    const button = event.submitter || form.querySelector('[type=submit]');
    const label = button?.querySelector('span') || button;
    if (!label || label.dataset.busy) return;
    const was = label.innerHTML;
    label.dataset.busy = '1';
    label.textContent = document.documentElement.dataset.offlineSend || 'No signal. Try again.';
    button.classList.add('is-no-signal');
    const back = () => { label.innerHTML = was; delete label.dataset.busy; button.classList.remove('is-no-signal'); };
    setTimeout(back, 3500);
});

// ---------- Arriving: cards fade up once ----------
// <html class="fx-first"> lets the page's cards fade up in order when it
// opens (motion.css). After that, live updates redraw lists without replaying it.
setTimeout(() => document.documentElement.classList.remove('fx-first'), 1200);

// A link to one part of a page (privacy#lost): phones can jump there before
// fonts and banners finish loading, then drift. Once the page has settled,
// bring that part back to the top, unless the reader already scrolled.
if (location.hash.length > 1) {
    const spot = document.getElementById(decodeURIComponent(location.hash.slice(1)));
    if (spot) {
        let touched = false;
        ['touchstart', 'wheel', 'keydown'].forEach((type) => addEventListener(type, () => { touched = true; }, { once: true, passive: true }));
        const again = () => { if (!touched) spot.scrollIntoView({ block: 'start' }); };
        document.fonts?.ready.then(again);
        addEventListener('load', () => { again(); setTimeout(again, 400); }, { once: true });
    }
}

/* ---------- Home "Track a bus" (phones and computers): a little ride while the next page loads ----------
   A plain button until tapped. Then the label squishes away and a road scene
   glides up: the bus pulls away fast and slows as the wait goes on (it never
   loops or stops), trees, sheds and terminals pass, and the sun or moon follows
   the phone's clock. Navigation starts at once; the ride only fills the wait. */
document.querySelectorAll('[data-cta-ride]').forEach((ride) => {
    const box = ride.querySelector('.cta-ride');
    const hour = new Date().getHours();
    const time = hour >= 5 && hour < 10 ? 'morning' : hour >= 10 && hour < 15 ? 'noon' : hour >= 15 && hour < 18 ? 'afternoon' : 'night';
    // [start height, end height] of the sun or moon (px from the top), and its glow.
    const SKY = {
        morning: [30, 10, 'rgb(255 200 120 / .35)'],
        noon: [6, 5, 'rgb(255 240 190 / .3)'],
        afternoon: [10, 30, 'rgb(255 170 90 / .4)'],
        night: [8, 7, 'rgb(200 215 255 / .16)'],
    }[time];
    let built = false;
    let raf = 0;
    const parts = {};

    const build = () => {
        if (built) return;
        built = true;
        box.classList.toggle('is-night', time === 'night');
        const strip = ['b', 't', 't big', 's', 't', 't big', 't', 's', 'b', 't big', 't', 's', 't', 't big', 's', 't']
            .concat(['b', 't', 't big', 's', 't', 't big', 't', 's', 'b', 't big', 't', 's', 't', 't big', 's', 't'])
            .map((k) => `<i class="${k}"></i>`).join('');
        const stars = time === 'night'
            ? Array.from({ length: 10 }, (_, i) => `<i class="cta-ride-star" style="left:${8 + ((i * 37) % 88)}%;top:${4 + ((i * 13) % 18)}px"></i>`).join('')
            : '';
        box.innerHTML = `<span class="cta-ride-sky"></span>${stars}<span class="cta-ride-orb ${time === 'night' ? 'is-moon' : 'is-sun'}"></span>
            <span class="cta-ride-ground"><span class="cta-ride-strip">${strip}</span><span class="cta-ride-road"><span class="cta-ride-lane"></span></span>
            <span class="cta-ride-beam"></span><span class="cta-ride-bus"></span></span>`;
        ['sky', 'orb', 'strip', 'lane', 'bus', 'beam'].forEach((k) => { parts[k] = box.querySelector(`.cta-ride-${k}`); });
    };

    const paint = (busX, travelled, k) => {
        const w = ride.clientWidth;
        const x = 22 + k * (w - 56);
        const y = SKY[0] + (SKY[1] - SKY[0]) * k;
        parts.orb.style.transform = `translate(${x}px, ${y}px)`;
        parts.sky.style.background = `radial-gradient(130px 56px at ${x + 7}px ${y + 7}px, ${SKY[2]}, transparent 70%)`;
        const loop = parts.strip.scrollWidth / 2 || 1;
        parts.strip.style.transform = `translateX(${-(travelled % loop)}px)`;
        parts.lane.style.transform = `translateX(${-((travelled * 1.6) % 14)}px)`;
        const bx = busX * (w - 28 - 40);
        parts.bus.style.transform = `translateX(${bx}px)`;
        parts.beam.style.transform = `translateX(${bx}px)`;
    };

    ride.addEventListener('click', (e) => {
        if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        build();
        ride.classList.add('is-riding');
        paint(0, 0, 0);
        if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;
        const start = performance.now();
        let last = start;
        let busX = 0;
        let travelled = 0;
        const frame = (now) => {
            const t = (now - start) / 1000;
            const dt = (now - last) / 1000;
            last = now;
            // Pulls away fast, then slows the longer the wait: never stops, never loops.
            const target = 0.75 * (1 - Math.exp(-t / 1.6));
            const speed = Math.max(0, target - busX);
            busX = target;
            travelled += (45 + speed * 2600) * dt + 25 * dt;
            paint(busX, travelled, Math.min(1, t / 6));
            raf = requestAnimationFrame(frame);
        };
        raf = requestAnimationFrame(frame);
    });

    // Back to Home from the next page: a plain button again.
    window.addEventListener('pageshow', (e) => {
        if (!e.persisted) return;
        cancelAnimationFrame(raf);
        ride.classList.remove('is-riding');
    });
});
