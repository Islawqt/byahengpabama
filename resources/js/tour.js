/*
 * Guided tour ("Help"): dims the page and highlights one part at a time with a
 * short note. Optional: it only starts when someone taps Help, and Skip ends it.
 * Loaded on demand by ui.js, so pages pay nothing until Help is tapped.
 *
 * Each page lists its steps in <script type="application/json" id="tour-steps">
 * (see components/tour.blade.php): [{ el, title, text }], where el is a CSS
 * selector or a list of them (the first visible match is used). Steps whose
 * part is not on the page right now are left out.
 */

let tour = null;

const reduced = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

function visible(el) {
    return !!el && el.getClientRects().length > 0 && getComputedStyle(el).visibility !== 'hidden';
}

function find(selectors) {
    for (const sel of [].concat(selectors || [])) {
        for (const el of document.querySelectorAll(sel)) {
            if (visible(el) && !el.closest('.tour')) return el;
        }
    }
    return null;
}

function button(kind, variant) {
    const b = document.createElement('button');
    b.type = 'button';
    b.className = `btn btn-sm ${variant}`;
    b.dataset.tour = kind;
    return b;
}

function build(labels) {
    const layer = document.createElement('div');
    layer.className = 'tour';

    const block = document.createElement('div');
    block.className = 'tour-block';

    const spot = document.createElement('div');
    spot.className = 'tour-spot';

    const pop = document.createElement('div');
    pop.className = 'tour-pop';
    pop.setAttribute('role', 'dialog');
    pop.setAttribute('aria-modal', 'true');
    pop.setAttribute('aria-labelledby', 'tour-title');
    pop.setAttribute('aria-describedby', 'tour-text');

    const count = document.createElement('p');
    count.className = 'tour-count';
    const title = document.createElement('h2');
    title.className = 'tour-title';
    title.id = 'tour-title';
    const text = document.createElement('p');
    text.className = 'tour-text';
    text.id = 'tour-text';

    const actions = document.createElement('div');
    actions.className = 'tour-actions';
    const skip = button('skip', 'btn-quiet');
    skip.textContent = labels.skip;
    const gap = document.createElement('span');
    gap.className = 'tour-gap';
    const back = button('back', 'btn-secondary');
    back.textContent = labels.back;
    const next = button('next', 'btn-primary');

    actions.append(skip, gap, back, next);
    pop.append(count, title, text, actions);
    layer.append(block, spot, pop);
    return { layer, spot, pop, count, title, text, skip, back, next };
}

function place() {
    if (!tour) return;
    const { spot, pop } = tour.ui;
    const step = tour.steps[tour.i];
    const el = find(step.el);
    const vw = document.documentElement.clientWidth;
    const vh = window.innerHeight;
    const pad = 6;
    const gap = 12;
    const w = pop.offsetWidth;
    const h = pop.offsetHeight;

    if (!el) {
        // A note with nothing to point at sits in the middle of the screen.
        spot.classList.add('is-empty');
        pop.style.left = `${Math.max(12, (vw - w) / 2)}px`;
        pop.style.top = `${Math.max(12, (vh - h) / 2)}px`;
        return;
    }

    spot.classList.remove('is-empty');
    const r = el.getBoundingClientRect();
    const top = Math.max(r.top - pad, 4);
    const bottom = Math.min(r.bottom + pad, vh - 4);
    const left = Math.max(r.left - pad, 4);
    const right = Math.min(r.right + pad, vw - 4);
    Object.assign(spot.style, {
        top: `${top}px`,
        left: `${left}px`,
        width: `${Math.max(right - left, 0)}px`,
        height: `${Math.max(bottom - top, 0)}px`,
    });

    // Below the part if it fits, else above, else at the bottom of the screen.
    let y;
    if (bottom + gap + h <= vh - 8) y = bottom + gap;
    else if (top - gap - h >= 8) y = top - gap - h;
    else y = vh - h - 12;
    const x = Math.min(Math.max(r.left + r.width / 2 - w / 2, 12), vw - w - 12);
    pop.style.left = `${Math.max(x, 12)}px`;
    pop.style.top = `${Math.max(y, 12)}px`;
}

function show(i) {
    tour.i = i;
    const { ui, steps, labels } = tour;
    const step = steps[i];
    ui.count.textContent = labels.count.replace(':n', i + 1).replace(':total', steps.length);
    ui.title.textContent = step.title;
    ui.text.textContent = step.text;
    ui.back.hidden = i === 0;
    ui.next.textContent = i === steps.length - 1 ? labels.done : labels.next;
    ui.skip.hidden = i === steps.length - 1;

    const el = find(step.el);
    if (el) {
        const r = el.getBoundingClientRect();
        const vh = window.innerHeight;
        if (r.top < 70 || r.bottom > vh - 200) {
            el.scrollIntoView({ block: r.height > vh * 0.5 ? 'start' : 'center', behavior: reduced() ? 'auto' : 'smooth' });
        }
    }
    place();
    // Smooth scrolling moves the part after this; follow it until it settles.
    setTimeout(place, 350);
    ui.next.focus({ preventScroll: true });
}

function onKey(e) {
    if (!tour) return;
    if (e.key === 'Escape') { e.preventDefault(); end('skip'); }
    else if (e.key === 'ArrowRight') { e.preventDefault(); go(1); }
    else if (e.key === 'ArrowLeft') { e.preventDefault(); go(-1); }
    else if (e.key === 'Tab') {
        // Keep the keyboard inside the note while the tour is open.
        const items = [...tour.ui.pop.querySelectorAll('button:not([hidden])')];
        const first = items[0];
        const last = items[items.length - 1];
        if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
        else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
    }
}

let frame = 0;
function onMove() {
    cancelAnimationFrame(frame);
    frame = requestAnimationFrame(place);
}

function go(delta) {
    const i = tour.i + delta;
    if (i < 0) return;
    if (i >= tour.steps.length) end('done');
    else show(i);
}

export function end(reason = 'skip') {
    if (!tour) return;
    const onEnd = tour.onEnd;
    tour.ui.layer.remove();
    document.removeEventListener('keydown', onKey, true);
    window.removeEventListener('scroll', onMove, true);
    window.removeEventListener('resize', onMove);
    const opener = tour.opener;
    tour = null;
    document.documentElement.classList.remove('tour-open');
    opener?.focus({ preventScroll: true });
    onEnd?.(reason);
}

export function start(opener = null, onEnd = null) {
    const data = document.getElementById('tour-steps');
    if (!data || tour) return false;
    let steps;
    try {
        steps = JSON.parse(data.textContent);
    } catch {
        return false;
    }
    steps = steps.filter((s) => !s.el || find(s.el));
    if (!steps.length) return false;

    const labels = {
        next: data.dataset.next || 'Next',
        back: data.dataset.back || 'Back',
        skip: data.dataset.skip || 'Skip',
        done: data.dataset.done || 'Done',
        count: data.dataset.count || ':n of :total',
    };
    const ui = build(labels);
    tour = { steps, labels, ui, i: 0, opener, onEnd };

    ui.next.addEventListener('click', () => go(1));
    ui.back.addEventListener('click', () => go(-1));
    ui.skip.addEventListener('click', () => end('skip'));
    document.addEventListener('keydown', onKey, true);
    window.addEventListener('scroll', onMove, { capture: true, passive: true });
    window.addEventListener('resize', onMove);

    document.body.append(ui.layer);
    document.documentElement.classList.add('tour-open');
    show(0);
    return true;
}
