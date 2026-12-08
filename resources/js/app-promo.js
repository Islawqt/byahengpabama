/*
 * "Get the app" spots (Home card, footer link, the hint after a few
 * lookups, Ally's chip). Shown only on phones and never inside the app:
 * - Android: the APK download (the server leaves it out until uploaded).
 * - iPhone: how to add the site to the Home Screen.
 * - Inside the app: the app opens /?source=app; that tab remembers it.
 *   A site already added to the Home Screen counts as the app too.
 */

const IN_APP = 'bp-in-app';
const HINT_OFF = 'bp-app-hint-off';
const LOOKUPS = 'bp-lookups';
const CARD_OFF = 'bp-app-card-off';
const DAY = 24 * 60 * 60 * 1000;

const get = (store, key) => { try { return store.getItem(key); } catch (e) { return null; } };
const set = (store, key, value) => { try { store.setItem(key, value); } catch (e) { /* storage off */ } };

export function inApp() {
    if (new URLSearchParams(location.search).get('source') === 'app') set(sessionStorage, IN_APP, '1');
    return get(sessionStorage, IN_APP) === '1'
        || matchMedia('(display-mode: standalone)').matches
        || navigator.standalone === true
        || document.referrer.startsWith('android-app://');
}

/** 'android', 'ios' or null (computers, and inside the app). */
export function appKind() {
    if (inApp()) return null;
    const ua = navigator.userAgent;
    if (/Android/i.test(ua)) return 'android';
    if (/iPhone|iPad|iPod/i.test(ua) || (/Macintosh/.test(ua) && navigator.maxTouchPoints > 1)) return 'ios';
    return null;
}

/** A trip was looked up (Track a bus with a stop picked). */
export function countLookup() {
    set(localStorage, LOOKUPS, String((Number(get(localStorage, LOOKUPS)) || 0) + 1));
}

function hintWanted() {
    return (Number(get(localStorage, LOOKUPS)) || 0) >= 2 && Date.now() > (Number(get(localStorage, HINT_OFF)) || 0);
}

/** Show the spots meant for this phone, inside `root` (the page, or a fresh section). */
export function revealPromos(root = document) {
    const kind = appKind();
    root.querySelectorAll('[data-app-for]').forEach((el) => {
        el.hidden = !kind || !el.dataset.appFor.split(' ').includes(kind);
    });
    // The Home card, unless closed in the last 30 days.
    root.querySelectorAll('[data-app-card]').forEach((card) => {
        if (Date.now() < (Number(get(localStorage, CARD_OFF)) || 0)) card.hidden = true;
    });
    root.querySelectorAll('[data-app-hint]').forEach((hint) => {
        const offer = kind && hint.querySelector(`[data-app-for~="${kind}"]`);
        hint.hidden = !offer || !hintWanted();
    });
}

// Closing the hint or the Home card: gone for 30 days.
document.addEventListener('click', (event) => {
    const hint = event.target.closest('[data-app-hint-close]');
    const card = event.target.closest('[data-app-card-close]');
    if (!hint && !card) return;
    set(localStorage, hint ? HINT_OFF : CARD_OFF, String(Date.now() + 30 * DAY));
    (hint ? hint.closest('[data-app-hint]') : card.closest('[data-app-card]')).hidden = true;
});
