#!/usr/bin/env node
/*
 * Visual QA gate for the redesign.
 *
 * For every page × width × theme it checks:
 *   - no horizontal scrolling
 *   - no requests to any host other than the app (the demo must work offline)
 *   - no console errors
 *   - server response under the time budget
 * and saves a full-page screenshot plus a contact sheet per page.
 *
 * Needs a running app (php artisan serve) with demo data, and Playwright:
 *   NODE_PATH=$(npm root -g) node tools/qa/check.cjs --pages=styleguide
 *
 * Options:
 *   --base=http://127.0.0.1:8000   app URL
 *   --pages=a,b                    page names from PAGES below (default: all)
 *   --widths=320,360,768,1280,1920
 *   --themes=light,dark
 *   --langs=en,fil                 language cookie (admin pages are English only)
 *   --out=storage/qa               where screenshots and sheets go
 *   --budget=200                   max server response time in ms
 *   --no-overflow                  skip the horizontal-scroll check (pages not yet redesigned)
 *   --no-theme                     skip the theme check (pages not yet redesigned)
 */
const fs = require('fs');
const path = require('path');
const { chromium } = require(process.env.PLAYWRIGHT_MODULE || 'playwright');

const args = Object.fromEntries(process.argv.slice(2).map((arg) => {
    const [key, ...value] = arg.replace(/^--/, '').split('=');
    return [key, value.length ? value.join('=') : true];
}));

const BASE = (args.base || 'http://127.0.0.1:8000').replace(/\/$/, '');
const WIDTHS = String(args.widths || '320,360,768,1280,1920').split(',').map(Number);
const THEMES = String(args.themes || 'light,dark').split(',');
const LANGS = String(args.langs || 'en').split(',');
const OUT = path.resolve(args.out || 'storage/qa');
const BUDGET = Number(args.budget || 200);
const CHECK_OVERFLOW = !args['no-overflow'];
const CHECK_THEME = !args['no-theme'];

// Accounts to log in with (create them in Admin → Accounts first).
const LOGINS = {
    admin: [process.env.QA_ADMIN_EMAIL, process.env.QA_ADMIN_PASSWORD],
    inspector: [process.env.QA_INSPECTOR_EMAIL, process.env.QA_INSPECTOR_PASSWORD],
};

/**
 * Every page the gate knows about. `as` logs in with that role first.
 * `legacy` pages are awaiting their redesign step: the width and theme
 * checks are skipped for them (offline, console and speed still apply).
 */
const PAGES = {
    styleguide: { path: '/styleguide' },
    welcome: { path: '/' },
    passenger: { path: '/passenger' },
    'passenger-trip': { path: '/passenger?route=1&from=4&to=6' },
    announcements: { path: '/announcements' },
    announcement: { path: '/announcements', follow: 'a.post-card' },
    login: { path: '/login' },
    'forgot-password': { path: '/forgot-password' },
    inspector: { path: '/inspector', as: 'inspector', legacy: true },
    profile: { path: '/profile', as: 'inspector' },
    admin: { path: '/admin', as: 'admin' },
    'admin-buses': { path: '/admin/buses', as: 'admin' },
    'admin-routes': { path: '/admin/routes', as: 'admin' },
    'admin-accounts': { path: '/admin/accounts', as: 'admin' },
    'admin-settings': { path: '/admin/settings', as: 'admin' },
    'admin-bulletins': { path: '/admin/bulletins', as: 'admin' },
    'admin-bulletin-form': { path: '/admin/bulletins/new', as: 'admin' },
    'admin-profile': { path: '/profile', as: 'admin' },
    'error-404': { path: '/this-page-does-not-exist', status: 404 },
};

const selected = args.pages ? String(args.pages).split(',') : Object.keys(PAGES);

async function login(browser, role) {
    const context = await browser.newContext();
    const page = await context.newPage();
    await page.goto(`${BASE}/login`);
    const [email, password] = LOGINS[role];
    if (!email || !password) {
        throw new Error(`Set QA_${role.toUpperCase()}_EMAIL and QA_${role.toUpperCase()}_PASSWORD to check pages that need a login.`);
    }
    await page.fill('input[name=email]', email);
    await page.fill('input[name=password]', password);
    await Promise.all([page.waitForURL((url) => !url.pathname.startsWith('/login')), page.click('button[type=submit]')]);
    const state = await context.storageState();
    await context.close();
    return state;
}

function sheetHtml(name, lang, shots) {
    const cols = WIDTHS.map((w) => `<th>${w}px</th>`).join('');
    const rows = THEMES.map((theme) => {
        const cells = WIDTHS.map((w) => {
            const shot = shots.find((s) => s.width === w && s.theme === theme);
            return `<td><img src="${path.basename(shot.file)}"></td>`;
        }).join('');
        return `<tr><th class="theme">${theme}</th>${cells}</tr>`;
    }).join('');
    return `<!doctype html><meta charset="utf-8"><style>
        body{margin:0;padding:16px;font:14px system-ui,sans-serif;background:#ddd;color:#111}
        h1{font-size:18px;margin:0 0 12px} table{border-collapse:separate;border-spacing:12px 8px}
        th{text-align:left;font-weight:600} th.theme{writing-mode:vertical-rl;transform:rotate(180deg)}
        td{vertical-align:top} img{width:280px;display:block;border:1px solid #888;background:#fff}
    </style><h1>${name} (${lang}): ${BASE}${PAGES[name].path}</h1><table><tr><th></th>${cols}</tr>${rows}</table>`;
}

(async () => {
    fs.mkdirSync(OUT, { recursive: true });
    const browser = await chromium.launch();
    const sessions = {};
    const failures = [];
    const baseHost = new URL(BASE).host;

    for (const name of selected) {
        const spec = PAGES[name];
        if (!spec) {
            console.error(`Unknown page "${name}". Known: ${Object.keys(PAGES).join(', ')}`);
            process.exit(2);
        }
        if (spec.as && !sessions[spec.as]) {
            sessions[spec.as] = await login(browser, spec.as);
        }

        let target = spec.path;
        if (spec.follow) {
            const probe = await browser.newPage();
            await probe.goto(`${BASE}${spec.path}`);
            const href = await probe.getAttribute(spec.follow, 'href');
            await probe.close();
            if (!href) throw new Error(`${name}: nothing matches ${spec.follow} on ${spec.path}`);
            target = new URL(href, BASE).pathname;
        }

        const langs = spec.as === 'admin' ? ['en'] : LANGS;

        for (const lang of langs) {
        const shots = [];
        const tag = langs.length > 1 || lang !== 'en' ? `-${lang}` : '';

        for (const theme of THEMES) {
            for (const width of WIDTHS) {
                const label = `${name}${tag} @${width} ${theme}`;
                const context = await browser.newContext({
                    viewport: { width, height: 900 },
                    colorScheme: theme,
                    storageState: spec.as ? sessions[spec.as] : undefined,
                });
                await context.addInitScript((t) => {
                    try { localStorage.setItem('bp-theme', t); } catch (e) {}
                }, theme);
                await context.addCookies([{ name: 'bp_lang', value: lang, url: BASE }]);

                const page = await context.newPage();
                const external = [];
                const errors = [];

                page.on('request', (request) => {
                    const url = new URL(request.url());
                    if (['http:', 'https:', 'ws:', 'wss:'].includes(url.protocol) && url.host !== baseHost) {
                        external.push(request.url());
                    }
                });
                page.on('console', (message) => {
                    // The 404 page's own document request is logged as an error; that is expected.
                    if (message.type() === 'error' && !(spec.status && message.text().includes(`${spec.status}`))) {
                        errors.push(message.text());
                    }
                });
                page.on('pageerror', (error) => errors.push(error.message));

                const response = await page.goto(`${BASE}${target}`, { waitUntil: 'load' });
                const status = response ? response.status() : 0;
                const expected = spec.status || 200;

                const metrics = await page.evaluate(() => {
                    const nav = performance.getEntriesByType('navigation')[0];
                    const root = document.documentElement;
                    const wide = [...document.querySelectorAll('body *')]
                        .filter((el) => el.getBoundingClientRect().right > root.clientWidth + 1)
                        .slice(0, 3)
                        .map((el) => `${el.tagName.toLowerCase()}${el.className && typeof el.className === 'string' ? '.' + el.className.trim().split(/\s+/).join('.') : ''}`);
                    return {
                        ttfb: nav ? Math.round(nav.responseStart - nav.requestStart) : 0,
                        overflow: root.scrollWidth > root.clientWidth,
                        wide,
                        theme: root.dataset.theme || '(none)',
                        lang: root.lang,
                    };
                });

                const file = path.join(OUT, `${name}${tag}-${width}-${theme}.png`);
                await page.screenshot({ path: file, fullPage: true });
                shots.push({ width, theme, file });

                if (status !== expected) failures.push(`${label}: HTTP ${status}, expected ${expected}`);
                if (CHECK_OVERFLOW && !spec.legacy && metrics.overflow) failures.push(`${label}: scrolls sideways (too wide: ${metrics.wide.join(', ')})`);
                if (external.length) failures.push(`${label}: external requests: ${[...new Set(external)].join(', ')}`);
                if (errors.length) failures.push(`${label}: console errors: ${errors.join(' | ')}`);
                if (metrics.ttfb > BUDGET) failures.push(`${label}: server took ${metrics.ttfb} ms (budget ${BUDGET} ms)`);
                if (metrics.lang !== lang) failures.push(`${label}: <html lang="${metrics.lang}">, expected "${lang}"`);
                if (CHECK_THEME && !spec.legacy && metrics.theme !== theme) failures.push(`${label}: page theme is "${metrics.theme}", expected "${theme}"`);

                console.log(`  ${label.padEnd(40)} ${status}  ${String(metrics.ttfb).padStart(4)} ms  ${metrics.overflow ? 'OVERFLOW' : 'fits'}`);
                await context.close();
            }
        }

        const sheet = path.join(OUT, `sheet-${name}${tag}.html`);
        fs.writeFileSync(sheet, sheetHtml(name, lang, shots));
        const sheetPage = await browser.newPage({ viewport: { width: 1600, height: 900 } });
        await sheetPage.goto(`file://${sheet}`);
        await sheetPage.screenshot({ path: path.join(OUT, `sheet-${name}${tag}.png`), fullPage: true });
        await sheetPage.close();
        }
    }

    await browser.close();

    console.log('');
    if (failures.length) {
        console.log(`FAILED (${failures.length}):`);
        failures.forEach((f) => console.log(`  - ${f}`));
        process.exit(1);
    }
    console.log(`PASSED. Screenshots and contact sheets are in ${OUT}`);
})().catch((error) => {
    console.error(error);
    process.exit(1);
});
