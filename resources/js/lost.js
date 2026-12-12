// Lost something?: show one step at a time with a progress bar. Without this
// script the form shows every step on one page and still works.
const form = document.querySelector('[data-lost-form]');

if (form) {
    const steps = [...form.querySelectorAll('[data-step]')];
    const total = steps.length;
    const back = form.querySelector('[data-lost-back]');
    const next = form.querySelector('[data-lost-next]');
    const send = form.querySelector('[data-lost-send]');
    const bar = form.querySelector('[data-lost-bar]');
    const count = form.querySelector('[data-lost-count]');
    let current = Math.min(Math.max(Number(form.dataset.start) || 1, 1), total);

    // A step is done when every radio group in it has a pick and every
    // required box has text.
    const done = (step) => {
        const groups = new Set([...step.querySelectorAll('input[type=radio]')].map((r) => r.name));
        const picked = [...groups].every((name) => step.querySelector(`input[name="${name}"]:checked`));
        const filled = [...step.querySelectorAll('[data-required]')].every((el) => el.value.trim().length >= 3);
        return picked && filled;
    };

    const show = (n, focus = true) => {
        current = n;
        steps.forEach((step, i) => {
            step.hidden = i + 1 !== n;
            step.querySelector('[data-step-error]').hidden = true;
        });
        bar.style.width = `${(n / total) * 100}%`;
        count.textContent = count.dataset.template.replace(':step', n).replace(':total', total);
        back.hidden = n === 1;
        next.hidden = n === total;
        send.hidden = n !== total;
        if (focus) {
            const first = steps[n - 1].querySelector('input:checked, input:not([type=hidden]):not([tabindex="-1"]), textarea, select');
            first?.focus({ preventScroll: true });
            form.scrollIntoView({ block: 'start', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
        }
    };

    const tryNext = () => {
        const step = steps[current - 1];
        if (!done(step)) {
            step.querySelector('[data-step-error]').hidden = false;
            return false;
        }
        show(current + 1);
        return true;
    };

    form.classList.add('is-stepped');
    form.querySelector('[data-lost-progress]').hidden = false;
    next.addEventListener('click', tryNext);
    back.addEventListener('click', () => show(current - 1));

    // Enter in a box goes to the next step instead of sending early.
    form.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && current < total && e.target.tagName === 'INPUT') {
            e.preventDefault();
            tryNext();
        }
    });

    // One tap is the whole answer on step 1: move on by itself.
    form.querySelectorAll('[data-auto-next] input[type=radio]').forEach((radio) => {
        radio.addEventListener('change', () => setTimeout(() => { if (current === 1) tryNext(); }, 220));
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
