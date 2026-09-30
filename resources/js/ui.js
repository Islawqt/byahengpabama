/*
 * Shared behaviour for every page: the Light / Dark / System theme menu.
 * The initial theme is set earlier by the inline script in layouts/base,
 * before the CSS paints, so there's no flash. This file only handles changes.
 */

const KEY = 'bp-theme';
const LABELS = { light: 'Light', dark: 'Dark', system: 'System' };
const CANVAS = { light: '#F4F3EF', dark: '#121212' };

const root = document.documentElement;
const media = window.matchMedia('(prefers-color-scheme: dark)');

function resolve(pref) {
    if (pref === 'system') {
        return media.matches ? 'dark' : 'light';
    }
    return pref;
}

function save(pref) {
    try {
        localStorage.setItem(KEY, pref);
    } catch (e) {
        // Private mode or storage blocked: the choice lasts for this page only.
    }
}

function syncMenu(menu) {
    const pref = root.dataset.themePref || 'system';
    menu.querySelectorAll('input[name="bp-theme"]').forEach((input) => {
        input.checked = input.value === pref;
    });
    menu.querySelector('summary')?.setAttribute('aria-label', `Theme: ${LABELS[pref]}. Change theme`);
}

function applyTheme(pref) {
    const theme = resolve(pref);
    root.dataset.themePref = pref;
    root.dataset.theme = theme;
    root.style.colorScheme = theme;
    document.querySelector('meta[name="theme-color"]')?.setAttribute('content', CANVAS[theme]);
    document.querySelectorAll('[data-theme-menu]').forEach(syncMenu);
}

document.querySelectorAll('[data-theme-menu]').forEach((menu) => {
    const summary = menu.querySelector('summary');
    syncMenu(menu);

    menu.addEventListener('change', (event) => {
        if (event.target.name !== 'bp-theme') return;
        save(event.target.value);
        applyTheme(event.target.value);
        menu.open = false;
        summary.focus();
    });

    menu.addEventListener('toggle', () => {
        if (menu.open) {
            (menu.querySelector('input:checked') || menu.querySelector('input'))?.focus();
        }
    });

    menu.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && menu.open) {
            menu.open = false;
            summary.focus();
        }
    });
});

// Close any open theme menu when tapping elsewhere.
document.addEventListener('click', (event) => {
    document.querySelectorAll('[data-theme-menu][open]').forEach((menu) => {
        if (!menu.contains(event.target)) menu.open = false;
    });
});

// "System" follows the phone switching between light and dark.
media.addEventListener('change', () => {
    if (root.dataset.themePref === 'system') applyTheme('system');
});

// Keep other open tabs in step.
window.addEventListener('storage', (event) => {
    if (event.key === KEY && LABELS[event.newValue]) applyTheme(event.newValue);
});

// Password fields: Show / Hide.
document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-reveal]');
    if (!button) return;
    const input = document.getElementById(button.dataset.reveal);
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    button.textContent = show ? 'Hide' : 'Show';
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
