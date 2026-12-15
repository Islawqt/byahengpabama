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

/* ---------- Log out from the folded sidebar: two taps ---------- */
// Folded, the door alone is easy to hit by mistake. The first tap opens the
// sidebar and lights up "Log out"; a second tap (within 6 s) logs out.
const logout = document.querySelector('[data-admin-logout]');
if (logout) {
    const root = document.documentElement;
    const btn = logout.querySelector('button[type=submit]');
    const hint = logout.querySelector('[data-admin-logout-hint]');
    let armed = false; let calmDown = null;
    const disarm = () => { armed = false; clearTimeout(calmDown); btn.classList.remove('is-armed'); if (hint) hint.textContent = ''; };
    logout.addEventListener('submit', (e) => {
        const isFolded = root.classList.contains('admin-mini') && matchMedia('(min-width: 1024px)').matches;
        if (armed || !isFolded) return;
        e.preventDefault();
        document.querySelector('[data-admin-fold]')?.click();
        armed = true;
        btn.classList.add('is-armed');
        if (hint) hint.textContent = 'Tap again to log out';
        btn.focus({ preventScroll: true });
        calmDown = setTimeout(disarm, 6000);
    });
    document.addEventListener('pointerdown', (e) => { if (armed && !logout.contains(e.target)) disarm(); });
    document.addEventListener('keydown', (e) => { if (armed && e.key === 'Escape') disarm(); });
}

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

/* ---------- Forward a complaint, lost item or bus problem to HR or the mechanic ----------
   Opens the admin's own email, text or call app with the details filled in
   (never the passenger's contact), and notes it in Activity. */
const sheet = document.querySelector('[data-forward-sheet]');
if (sheet) {
    const scrim = document.querySelector('.fwd-scrim');
    const textBox = sheet.querySelector('[data-forward-text]');
    const missing = sheet.querySelector('[data-forward-missing]');
    const calmF = () => matchMedia('(prefers-reduced-motion: reduce)').matches;
    let job = null;
    let opener = null;
    const contact = (who, what) => (sheet.dataset[`${who}${what}`] || '').trim();
    const digits = (p) => p.replace(/[^\d+]/g, '');

    function paint() {
        sheet.querySelectorAll('[data-forward-who]').forEach((b) => b.setAttribute('aria-checked', String(b.dataset.forwardWho === job.to)));
        const name = job.to === 'hr' ? 'HR' : 'the mechanic';
        const email = contact(job.to, 'Email');
        const phone = contact(job.to, 'Phone');
        const subject = job.text.split('\n')[0];
        const links = {
            email: email ? `mailto:${email}?subject=${encodeURIComponent(subject)}&body=${encodeURIComponent(job.text)}` : null,
            text: phone ? `sms:${digits(phone)}?body=${encodeURIComponent(job.text)}` : null,
            call: phone ? `tel:${digits(phone)}` : null,
        };
        sheet.querySelectorAll('[data-forward-via]').forEach((a) => {
            const href = links[a.dataset.forwardVia];
            a.toggleAttribute('aria-disabled', !href);
            a.classList.toggle('is-off', !href);
            a.href = href || '#';
        });
        const lacking = [!email && 'email', !phone && 'mobile number'].filter(Boolean);
        missing.hidden = !lacking.length;
        missing.innerHTML = lacking.length
            ? `No ${lacking.join(' or ')} for ${name} yet. <a href="${sheet.dataset.settings}">Add it in Settings</a>.`
            : '';
    }

    function openSheet(button) {
        opener = button;
        job = { kind: button.dataset.kind, id: button.dataset.id, to: button.dataset.to || 'hr', text: button.dataset.text || '' };
        textBox.textContent = job.text;
        paint();
        sheet.hidden = false;
        scrim.hidden = false;
        sheet.classList.remove('is-popping');
        void sheet.offsetWidth;
        if (!calmF()) sheet.classList.add('is-popping');
        sheet.querySelector('[data-forward-who][aria-checked="true"]')?.focus({ preventScroll: true });
    }

    function closeSheet() {
        if (sheet.hidden) return;
        sheet.hidden = true;
        scrim.hidden = true;
        opener?.focus({ preventScroll: true });
    }

    document.addEventListener('click', (e) => {
        const button = e.target.closest('[data-forward]');
        if (button) { e.preventDefault(); openSheet(button); return; }
        if (e.target.closest('[data-forward-close]')) closeSheet();
        const who = e.target.closest('[data-forward-who]');
        if (who && job) { job.to = who.dataset.forwardWho; paint(); }
        const via = e.target.closest('[data-forward-via]');
        if (via && job) {
            if (via.classList.contains('is-off')) { e.preventDefault(); return; }
            // Note it in Activity, then let the phone open its app.
            const body = new FormData();
            body.append('_token', sheet.dataset.csrf);
            Object.entries({ kind: job.kind, id: job.id, to: job.to, via: via.dataset.forwardVia }).forEach(([k, v]) => body.append(k, v));
            navigator.sendBeacon?.(sheet.dataset.log, body);
            setTimeout(closeSheet, 400);
        }
    });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeSheet(); });
}
