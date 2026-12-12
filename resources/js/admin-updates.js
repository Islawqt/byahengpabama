/*
 * Admin updates (the bell, top right; phones: top bar).
 * - The list comes with the page; while a page is open it is asked again
 *   every minute (almost nothing comes back when nothing changed).
 * - Overdue: a complaint still New or In progress, or a lost item still
 *   Looking, after 3 days. They stay at the top until handled.
 * - New: blue dot until "Mark all as seen".
 * - Something new while you work: the bell rings once and a card pops up,
 *   the way Ally's chat bubbles pop in. Reduce motion: no ringing or popping.
 */

const panel = document.querySelector('[data-updates-panel]');

if (panel) {
    const bells = [...document.querySelectorAll('[data-updates-bell]')];
    const scrim = document.querySelector('.updates-scrim');
    const listBox = panel.querySelector('[data-updates-list]');
    const toast = document.querySelector('[data-updates-toast]');
    const calm = () => matchMedia('(prefers-reduced-motion: reduce)').matches;
    const esc = (v) => String(v).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const ICON = {
        complaint: '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
        lost: '<circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/>',
    };
    const icon = (kind) => `<span class="updates-icon is-${kind}" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">${ICON[kind]}</svg></span>`;

    let data = JSON.parse(panel.querySelector('[data-updates-data]').textContent);
    let tab = 'all';
    let known = new Set(data.items.map((i) => i.key));
    let lastBell = null;

    function row(i) {
        const age = i.overdue ? `<span class="updates-pill">${esc(i.age)}</span>` : `<span class="updates-age">${esc(i.age)}</span>`;
        return `<a class="updates-item${i.overdue ? ' is-overdue' : ''}${i.unread ? ' is-unread' : ''}" href="${esc(i.url)}">
            ${icon(i.kind)}
            <span class="updates-text"><span class="updates-title">${esc(i.title)}<span class="updates-ticket">${esc(i.ticket)}</span></span>
            <span class="updates-detail">${esc(i.detail)}</span></span>${age}</a>`;
    }

    function render() {
        const shown = data.items.filter((i) => tab === 'all' || i.kind === tab);
        const late = shown.filter((i) => i.overdue);
        const fresh = shown.filter((i) => !i.overdue);
        listBox.innerHTML = shown.length
            ? (late.length ? `<p class="updates-group">Overdue · over 3 days</p>${late.map(row).join('')}` : '')
              + (fresh.length ? `<p class="updates-group">New</p>${fresh.map(row).join('')}` : '')
            : '<p class="updates-empty">All caught up. New complaints and lost item reports show here.</p>';
        panel.querySelectorAll('[data-updates-n]').forEach((n) => {
            const k = n.dataset.updatesN;
            n.textContent = String(data.items.filter((i) => k === 'all' || i.kind === k).length);
        });
        panel.querySelectorAll('[data-updates-tab]').forEach((b) => b.setAttribute('aria-selected', String(b.dataset.updatesTab === tab)));
        panel.querySelector('[data-updates-seen]').hidden = !data.unread;
        document.querySelectorAll('[data-updates-count]').forEach((c) => {
            c.textContent = String(data.count);
            c.hidden = !data.count;
        });
        bells.forEach((b) => b.setAttribute('aria-label', data.count ? `Updates, ${data.count} need attention` : 'Updates'));
    }

    const isOpen = () => !panel.hidden;

    function open(bell) {
        lastBell = bell;
        panel.hidden = false;
        scrim.hidden = false;
        // Pops out from the bell, like Ally's chat opening from its button.
        panel.classList.remove('is-popping');
        void panel.offsetWidth;
        if (!calm()) panel.classList.add('is-popping');
        bells.forEach((b) => b.setAttribute('aria-expanded', 'true'));
        hideToast();
        panel.querySelector('[data-updates-tab][aria-selected="true"]')?.focus({ preventScroll: true });
    }

    function close() {
        if (!isOpen()) return;
        panel.hidden = true;
        scrim.hidden = true;
        bells.forEach((b) => b.setAttribute('aria-expanded', 'false'));
        lastBell?.focus({ preventScroll: true });
    }

    bells.forEach((bell) => bell.addEventListener('click', (e) => {
        e.stopPropagation();
        if (isOpen()) close();
        else open(bell);
    }));
    scrim.addEventListener('click', close);
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') close(); });
    document.addEventListener('click', (e) => {
        if (isOpen() && !panel.contains(e.target) && !e.target.closest('[data-updates-bell]')) close();
    });
    panel.addEventListener('click', (e) => {
        const t = e.target.closest('[data-updates-tab]');
        if (!t) return;
        tab = t.dataset.updatesTab;
        render();
    });

    panel.querySelector('[data-updates-seen]').addEventListener('click', async () => {
        try {
            const res = await fetch(panel.dataset.seenUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': panel.dataset.csrf },
            });
            if (res.ok) {
                data = await res.json();
                render();
            }
        } catch (e) { /* no signal: try again later */ }
    });

    /* ---------- Something new while you work ---------- */

    let toastTimer = null;
    function hideToast() {
        clearTimeout(toastTimer);
        toast.classList.remove('is-shown');
        toastTimer = setTimeout(() => { toast.hidden = true; }, 220);
    }

    function announce(items) {
        const first = items[0];
        const more = items.length > 1 ? ` and ${items.length - 1} more` : '';
        toast.innerHTML = `${icon(first.kind)}
            <span class="updates-text"><span class="updates-title">${first.kind === 'lost' ? 'New lost item report' : 'New complaint'}<span class="updates-ticket">${esc(first.ticket)}</span></span>
            <span class="updates-detail">${esc(first.title)}${esc(more)}</span></span>
            <a class="updates-link" href="${esc(first.url)}">View</a>
            <span class="updates-timer" aria-hidden="true"></span>`;
        clearTimeout(toastTimer);
        toast.hidden = false;
        toast.classList.remove('is-shown');
        void toast.offsetWidth;
        toast.classList.add('is-shown');
        toastTimer = setTimeout(hideToast, 5000);
        if (!calm()) {
            bells.forEach((b) => {
                b.classList.remove('is-ringing');
                void b.offsetWidth;
                b.classList.add('is-ringing');
            });
        }
    }
    toast.addEventListener('mouseenter', () => clearTimeout(toastTimer));
    toast.addEventListener('mouseleave', () => { toastTimer = setTimeout(hideToast, 2500); });

    async function check() {
        if (document.hidden || navigator.onLine === false) return;
        try {
            const res = await fetch(`${panel.dataset.url}?v=${encodeURIComponent(data.version)}`, { credentials: 'same-origin', headers: { Accept: 'application/json' } });
            if (res.status !== 200) return; // 204: nothing changed
            data = await res.json();
            const arrived = data.items.filter((i) => !i.overdue && i.unread && !known.has(i.key));
            data.items.forEach((i) => known.add(i.key));
            render();
            if (arrived.length && !isOpen()) announce(arrived.sort((a, b) => b.at - a.at));
        } catch (e) { /* no signal: the next check tries again */ }
    }

    render();
    setInterval(check, 60000);
    // Back to the tab after a while: check at once.
    document.addEventListener('visibilitychange', () => { if (!document.hidden) check(); });
}

/* Sidebar dropdown groups (computers): tap a group to open or close it. */
document.querySelectorAll('[data-admin-group]').forEach((group) => {
    const head = group.querySelector('.admin-group-head');
    head.addEventListener('click', () => {
        const open = !group.classList.contains('is-open');
        group.classList.toggle('is-open', open);
        head.setAttribute('aria-expanded', String(open));
    });
});

/* ---------- Computers: fold the sidebar to icons (the droplet) ---------- */
const fold = document.querySelector('[data-admin-fold]');
if (fold) {
    const root = document.documentElement;
    const tip = document.querySelector('[data-admin-tip]');
    const label = () => {
        const mini = root.classList.contains('admin-mini');
        fold.setAttribute('aria-label', mini ? 'Show sidebar labels' : 'Hide sidebar labels');
        fold.title = mini ? 'Show sidebar' : 'Hide sidebar';
        fold.setAttribute('aria-expanded', String(!mini));
    };
    label();
    let done = null;
    fold.addEventListener('click', () => {
        clearTimeout(done);
        root.classList.add('admin-anim');
        const mini = root.classList.toggle('admin-mini');
        try { localStorage.setItem('admin-mini', mini ? '1' : '0'); } catch (e) { /* private mode */ }
        label();
        closeFlyouts();
        tip.hidden = true;
        // After the slide: maps and charts take the new width once (not every frame).
        done = setTimeout(() => {
            root.classList.remove('admin-anim');
            window.dispatchEvent(new Event('resize'));
        }, 380);
    });

    const folded = () => root.classList.contains('admin-mini') && matchMedia('(min-width: 1024px)').matches;
    const middle = (el) => { const r = el.getBoundingClientRect(); return r.top + r.height / 2; };

    // Folded: a page's name shows beside its icon.
    document.querySelectorAll('.admin-nav > a, .admin-theme, .admin-user .btn').forEach((el) => {
        const show = () => {
            if (!folded()) return;
            tip.textContent = el.querySelector('span:not(.admin-count)')?.textContent.trim() || el.getAttribute('aria-label') || '';
            if (!tip.textContent) return;
            tip.style.top = `${middle(el)}px`;
            tip.hidden = false;
        };
        el.addEventListener('mouseenter', show);
        el.addEventListener('focusin', show);
        el.addEventListener('mouseleave', () => { tip.hidden = true; });
        el.addEventListener('focusout', () => { tip.hidden = true; });
    });

    // Folded: a group's pages pop out beside its icon (hover, focus, or tap).
    let shut = null;
    function closeFlyouts(except) {
        document.querySelectorAll('.admin-group.is-flying').forEach((g) => { if (g !== except) g.classList.remove('is-flying'); });
    }
    document.querySelectorAll('[data-admin-group]').forEach((group) => {
        const head = group.querySelector('.admin-group-head');
        const sub = group.querySelector('.admin-sub');
        sub.dataset.title = head.querySelector('span')?.textContent.trim() || '';
        const open = () => {
            if (!folded()) return;
            clearTimeout(shut);
            closeFlyouts(group);
            tip.hidden = true;
            group.style.setProperty('--fly-top', `${Math.max(8, head.getBoundingClientRect().top - 30)}px`);
            group.classList.add('is-flying');
        };
        const later = () => { shut = setTimeout(() => group.classList.remove('is-flying'), 200); };
        group.addEventListener('mouseenter', open);
        group.addEventListener('mouseleave', later);
        group.addEventListener('focusin', open);
        group.addEventListener('focusout', (e) => { if (!group.contains(e.relatedTarget)) later(); });
        // A tap on the folded icon opens the pop-out instead of the (hidden) list.
        head.addEventListener('click', (e) => {
            if (!folded()) return;
            e.stopImmediatePropagation();
            if (group.classList.contains('is-flying')) group.classList.remove('is-flying');
            else open();
        }, true);
    });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeFlyouts(); });
}
