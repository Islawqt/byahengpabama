// ByahengPabama Admin for Windows: a window that opens the admin pages of the
// website. Nothing is stored here but the sign-in cookie (like a browser).
// Pages outside the site open in the normal browser instead.
const { app, BrowserWindow, shell, Menu } = require('electron');
const path = require('path');
const config = require('./config.json'); // { name, url }

const home = new URL('/admin', config.url).toString();
const origin = new URL(config.url).origin;
const inSite = (u) => { try { return new URL(u).origin === origin; } catch { return false; } };

app.setName(config.name);
if (process.platform === 'win32') app.setAppUserModelId(config.id);

// One window only: opening the app again brings the open one forward.
if (!app.requestSingleInstanceLock()) app.quit();

let win;
function create() {
    win = new BrowserWindow({
        width: 1280, height: 820, minWidth: 900, minHeight: 600,
        title: config.name, icon: path.join(__dirname, 'icon.png'),
        backgroundColor: '#F4F3EF', autoHideMenuBar: true, show: false,
        webPreferences: { contextIsolation: true, nodeIntegration: false, sandbox: true, spellcheck: false },
    });
    win.once('ready-to-show', () => win.show());
    // Links to other sites (Google Maps, Facebook, mail) open in the browser.
    win.webContents.setWindowOpenHandler(({ url }) => {
        if (inSite(url)) return { action: 'allow' };
        if (/^(https?|mailto|tel):/.test(url)) shell.openExternal(url);
        return { action: 'deny' };
    });
    win.webContents.on('will-navigate', (e, url) => {
        if (inSite(url) || url.startsWith('file:')) return;
        e.preventDefault();
        if (/^(https?|mailto|tel):/.test(url)) shell.openExternal(url);
    });
    // No internet: a small page with Try again (instead of a blank window).
    win.webContents.on('did-fail-load', (e, code, desc, url, isMain) => {
        if (!isMain || code === -3) return; // -3: cancelled by a newer load
        win.loadFile(path.join(__dirname, 'offline.html'), { query: { to: inSite(url) ? url : home } });
    });
    // Never let a page ask for camera, location or notifications here.
    win.webContents.session.setPermissionRequestHandler((wc, perm, cb) => cb(perm === 'clipboard-sanitized-write'));
    win.loadURL(home);
}

app.on('second-instance', () => { if (win) { if (win.isMinimized()) win.restore(); win.focus(); } });
app.whenReady().then(() => {
    Menu.setApplicationMenu(Menu.buildFromTemplate([
        { label: 'View', submenu: [
            { label: 'Admin home', accelerator: 'Alt+Home', click: () => win?.loadURL(home) },
            { role: 'reload' }, { type: 'separator' },
            { role: 'resetZoom' }, { role: 'zoomIn' }, { role: 'zoomOut' }, { type: 'separator' },
            { role: 'togglefullscreen' },
        ] },
        { label: 'Edit', submenu: [{ role: 'undo' }, { role: 'redo' }, { type: 'separator' }, { role: 'cut' }, { role: 'copy' }, { role: 'paste' }, { role: 'selectAll' }] },
    ]));
    create();
});
app.on('window-all-closed', () => app.quit());
