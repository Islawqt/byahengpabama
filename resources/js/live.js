/*
 * Helpers for content that updates in place.
 * Where the browser supports view transitions, things that stay on screen
 * glide to their new place (a bus moving up the list or along the route
 * line) and values that changed are tinted for a moment. Elsewhere, and
 * under "reduce motion", the new content simply appears.
 */

const reducedMotion = () => matchMedia('(prefers-reduced-motion: reduce)').matches;

/** Run a change to the page inside a view transition when possible. */
export function withTransition(change) {
    if (document.startViewTransition && !reducedMotion() && document.visibilityState === 'visible') {
        return document.startViewTransition(change).finished.catch(() => {});
    }
    change();
    return Promise.resolve();
}

/**
 * This page came from the copy saved on the phone (sw.js marks it), or is
 * much older than now (a tab left open, Back): its live parts must refresh.
 */
export function fromSavedCopy() {
    const nav = performance.getEntriesByType?.('navigation')?.[0];
    if (nav?.serverTiming?.some((t) => t.name === 'saved')) return true;
    const made = Number(document.querySelector('meta[name="bp-made"]')?.content);
    return made > 0 && Date.now() / 1000 - made > 60;
}

/**
 * Fetch the page again for its live parts. With `version` (what the page shows
 * now), the server answers an empty 204 when nothing changed: then this
 * returns { same: true, updated } and nothing else is downloaded.
 */
export async function fetchDoc(url, version = null) {
    const headers = { 'X-Requested-With': 'refresh' };
    if (version) headers['X-Live-Version'] = version;
    const response = await fetch(url, { headers, credentials: 'same-origin', cache: 'no-store' });
    if (response.status === 204) {
        const updated = response.headers.get('X-Updated');
        return { same: true, updated: updated ? decodeURIComponent(updated) : null };
    }
    if (!response.ok || response.redirected) throw new Error(`HTTP ${response.status}`);
    return new DOMParser().parseFromString(await response.text(), 'text/html');
}

const watched = (root) => new Map([...root.querySelectorAll('[data-watch]')].map((el) => [el.dataset.watch, el.textContent.trim()]));

/** Replace a live section with its fresh copy and mark the values that changed. */
export function swapLive(old, fresh) {
    const before = watched(old);
    // Rows the passenger opened stay open after the update.
    const open = new Set([...old.querySelectorAll('details[data-keep][open]')].map((d) => d.dataset.keep));
    fresh.querySelectorAll('details[data-keep]').forEach((d) => { if (open.has(d.dataset.keep)) d.open = true; });
    return withTransition(() => {
        old.replaceWith(fresh);
        fresh.querySelectorAll('[data-watch]').forEach((el) => {
            const was = before.get(el.dataset.watch);
            if (was !== undefined && was !== el.textContent.trim()) el.classList.add('is-changed');
        });
    });
}
