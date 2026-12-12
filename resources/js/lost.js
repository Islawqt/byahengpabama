// Lost something?: one step at a time, four-part progress, earlier answers
// as tags to tap and change. Without this script the form shows every step
// on one page and still works.
const form = document.querySelector('[data-lost-form]');

if (form) {
    const steps = [...form.querySelectorAll('[data-step]')];
    const total = steps.length;
    const back = form.querySelector('[data-lost-back]');
    const next = form.querySelector('[data-lost-next]');
    const send = form.querySelector('[data-lost-send]');
    const segs = [...form.querySelectorAll('.lost-seg i')];
    const count = form.querySelector('[data-lost-count]');
    const name = form.querySelector('[data-lost-name]');
    const tags = form.querySelector('[data-lost-tags]');
    let current = Math.min(Math.max(Number(form.dataset.start) || 1, 1), total);

    // Phone or email: show one box at a time; the hidden one isn't sent.
    const contactType = () => form.querySelector('[data-contact-type]:checked')?.value ?? 'phone';
    const showContact = () => {
        form.querySelectorAll('[data-contact]').forEach((box) => {
            const on = box.dataset.contact === contactType();
            box.hidden = !on;
            box.querySelector('input').disabled = !on;
        });
    };
    const contactOk = () => {
        const value = form.querySelector(`[data-contact="${contactType()}"] input`).value.trim();
        return contactType() === 'email' ? /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value) : value.replace(/\D/g, '').length >= 10;
    };

    // A step is done when each required choice is picked and each box filled.
    const done = (step) => {
        const groups = new Set([...step.querySelectorAll('input[type=radio]:not([data-optional])')].map((r) => r.name));
        const picked = [...groups].every((group) => step.querySelector(`input[name="${group}"]:checked`));
        const filled = [...step.querySelectorAll('[data-required]')].every((el) => el.value.trim().length >= 3);
        return picked && filled && (step.dataset.step !== String(total) || contactOk());
    };

    // Answers from earlier steps, as small tags; tap one to go back to it.
    const drawTags = () => {
        tags.replaceChildren();
        steps.slice(0, current - 1).forEach((step, i) => {
            const words = [...step.querySelectorAll('input:checked[data-tag]')].map((r) => r.dataset.tag);
            step.querySelectorAll('[data-tag-prefix]').forEach((box) => { if (box.value.trim()) words.push(`${box.dataset.tagPrefix} ${box.value.trim()}`); });
            const text = step.querySelector('textarea')?.value.trim();
            if (text) words.push(text.length > 24 ? `${text.slice(0, 24)}…` : text);
            if (!words.length) return;
            const tag = document.createElement('button');
            tag.type = 'button';
            tag.className = 'lost-tag';
            tag.textContent = words.join(' · ');
            tag.setAttribute('aria-label', `${words.join(', ')}. ${tags.dataset.edit ?? 'Change'}`);
            tag.addEventListener('click', () => show(i + 1));
            tags.append(tag);
        });
        tags.hidden = !tags.children.length;
    };

    const show = (n, focus = true) => {
        current = n;
        steps.forEach((step, i) => {
            step.hidden = i + 1 !== n;
            step.querySelector('[data-step-error]').hidden = true;
        });
        segs.forEach((seg, i) => seg.classList.toggle('on', i < n));
        count.textContent = count.dataset.template.replace(':step', n).replace(':total', total);
        name.textContent = steps[n - 1].dataset.name;
        back.hidden = n === 1;
        next.hidden = n === total;
        send.hidden = n !== total;
        drawTags();
        if (focus) {
            steps[n - 1].querySelector('input:checked, input:not([type=hidden]):not([disabled]), textarea, select')?.focus({ preventScroll: true });
            form.scrollIntoView({ block: 'start', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
        }
    };

    const tryNext = () => {
        const step = steps[current - 1];
        if (!done(step)) {
            step.querySelector('[data-step-error]').hidden = false;
            return;
        }
        show(current + 1);
    };

    form.classList.add('is-stepped');
    form.querySelector('[data-lost-progress]').hidden = false;
    next.addEventListener('click', tryNext);
    back.addEventListener('click', () => show(current - 1));
    form.querySelectorAll('[data-contact-type]').forEach((r) => r.addEventListener('change', showContact));
    showContact();

    // Enter in a one-line box goes to the next step instead of sending early.
    form.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && current < total && e.target.tagName === 'INPUT') {
            e.preventDefault();
            tryNext();
        }
    });

    // On step 1 one tap is the whole answer: move on by itself.
    form.querySelectorAll('[data-auto-next] input[type=radio]').forEach((radio) => {
        radio.addEventListener('change', () => setTimeout(() => { if (current === 1) tryNext(); }, 240));
    });

    // Picking or typing clears that step's warning.
    form.addEventListener('input', () => { steps[current - 1].querySelector('[data-step-error]').hidden = true; });

    form.addEventListener('submit', (e) => {
        const missing = steps.findIndex((step) => !done(step));
        if (missing !== -1) {
            e.preventDefault();
            show(missing + 1);
            steps[missing].querySelector('[data-step-error]').hidden = false;
        }
    });

    show(current, false);
}

/* ---------- Bus number: is it a Pabama bus? ----------
   Checked on the phone as the passenger types (the bus list comes with the
   page, so it works with weak signal). Never blocks sending: a passenger may
   misread the number, and the report is still useful. */
const busInput = document.querySelector('[data-bus-list]');
const busCheck = document.querySelector('[data-bus-check]');
if (busInput && busCheck) {
    let list = {};
    try { list = JSON.parse(busInput.dataset.busList || '{}'); } catch (e) { list = {}; }
    const numbers = Object.keys(list);
    const longest = Math.max(0, ...numbers.map((n) => n.length));
    const clean = (v) => v.replace(/^\s*(bus|#)\s*/i, '').trim().toUpperCase();
    let wait = null;
    const show = (done = false) => {
        const n = clean(busInput.value);
        let state = '';
        let text = '';
        if (n && list[n]) {
            state = 'ok';
            text = busInput.dataset.busOk.replace(':bus', n).replace(':class', list[n]);
        } else if (n && (done || !(n.length < longest && numbers.some((k) => k.startsWith(n))))) {
            // Still typing the start of a real number? Wait before saying it's unknown.
            state = 'unknown';
            text = busInput.dataset.busUnknown.replace(':bus', n);
        }
        busCheck.hidden = !state;
        busCheck.className = `lost-bus-check${state ? ` is-${state}` : ''}`;
        busCheck.textContent = text;
        busInput.classList.toggle('is-ok', state === 'ok');
        busInput.classList.toggle('is-unknown', state === 'unknown');
    };
    busInput.addEventListener('input', () => {
        clearTimeout(wait);
        wait = setTimeout(show, 300);
    });
    busInput.addEventListener('blur', () => { clearTimeout(wait); show(true); });
    if (busInput.value) show(true);
}
