/*
 * Shared behaviour for every page.
 * The initial theme is set earlier by the inline script in layouts/base,
 * before the CSS paints, so there's no flash. This file handles changes.
 */

const KEY = 'bp-theme';
const PREFS = ['light', 'dark', 'system'];
const CANVAS = { light: '#F4F3EF', dark: '#121212' };

const root = document.documentElement;
const media = window.matchMedia('(prefers-color-scheme: dark)');
const systemTheme = () => (media.matches ? 'dark' : 'light');

function save(pref) {
    try {
        localStorage.setItem(KEY, pref);
    } catch (e) {
        // Private mode or storage blocked: the choice lasts for this page only.
    }
}

function syncToggle(button) {
    const next = root.dataset.theme === 'dark' ? 'light' : 'dark';
    button.setAttribute('aria-label', next === 'dark' ? button.dataset.toDark : button.dataset.toLight);
    button.title = button.getAttribute('aria-label');
}

function applyTheme(pref) {
    const theme = pref === 'system' ? systemTheme() : pref;
    root.dataset.themePref = pref;
    root.dataset.theme = theme;
    root.style.colorScheme = theme;
    document.querySelector('meta[name="theme-color"]')?.setAttribute('content', CANVAS[theme]);
    document.querySelectorAll('[data-theme-toggle]').forEach(syncToggle);
}

// One tap: light <-> dark. Tapping back to what the phone itself uses means
// "follow the phone" again, so a later change of the phone's setting applies.
document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
    syncToggle(button);
    button.addEventListener('click', () => {
        const next = root.dataset.theme === 'dark' ? 'light' : 'dark';
        const pref = next === systemTheme() ? 'system' : next;
        save(pref);
        applyTheme(pref);
    });
});

// Follow the phone switching between light and dark.
media.addEventListener('change', () => {
    if (root.dataset.themePref === 'system') applyTheme('system');
});

// Keep other open tabs in step.
window.addEventListener('storage', (event) => {
    if (event.key === KEY && PREFS.includes(event.newValue)) applyTheme(event.newValue);
});

// Links marked data-swap="#id" (the direction switch on the landing page)
// load the new content into that element in place: no reload, no scroll
// jump, a short fade. If anything fails, the link works as a normal link.
document.addEventListener('click', async (event) => {
    const link = event.target.closest('a[data-swap]');
    if (!link || event.metaKey || event.ctrlKey || event.shiftKey || event.button !== 0) return;
    const target = document.querySelector(link.dataset.swap);
    if (!target) return;
    event.preventDefault();
    if (link.getAttribute('aria-current')) return;

    target.setAttribute('aria-busy', 'true');
    try {
        const response = await fetch(link.href, { headers: { 'X-Requested-With': 'fetch' }, credentials: 'same-origin' });
        if (!response.ok) throw new Error(`HTTP ${response.status}`);
        const fresh = new DOMParser().parseFromString(await response.text(), 'text/html').querySelector(link.dataset.swap);
        if (!fresh) throw new Error('Nothing to swap in');

        const href = link.getAttribute('href');
        const swap = () => {
            target.replaceWith(fresh);
            fresh.classList.add('is-swapped');
            fresh.querySelector(`a[data-swap][href="${CSS.escape(href)}"]`)?.focus({ preventScroll: true });
        };
        history.replaceState(null, '', link.href);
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
    if (!button) return;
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
    button.addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(button.dataset.copyLink);
            button.querySelector('span').textContent = button.dataset.copiedLabel;
        } catch (e) {
            // Copying was blocked; nothing else to do.
        }
    });
});
