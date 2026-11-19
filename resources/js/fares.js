/*
 * Fare calculator (home page and Fares page). The server sends every fare on
 * each route; this only looks them up as the passenger changes the pickers.
 */
const money = (n) => `₱${Number(n).toFixed(2)}`;

document.querySelectorAll('[data-fare-calc]').forEach((form) => {
    const data = JSON.parse(form.querySelector('[data-fare-data]').textContent);
    const field = (name) => form.querySelector(`[data-fc="${name}"]`);
    const result = field('result');

    const matrix = () => data.matrices.find((m) => String(m.id) === field('route').value) ?? data.matrices[0];

    function fillStops(keepFrom, keepTo) {
        const { stops } = matrix();
        const from = field('from');
        const to = field('to');
        from.innerHTML = stops.slice(0, -1).map((s) => `<option value="${s.id}">${s.name}</option>`).join('');
        if (keepFrom && stops.some((s) => String(s.id) === keepFrom)) from.value = keepFrom;
        const fromAt = stops.findIndex((s) => String(s.id) === from.value);
        to.innerHTML = stops.slice(fromAt + 1).map((s) => `<option value="${s.id}">${s.name}</option>`).join('');
        to.value = keepTo && stops.slice(fromAt + 1).some((s) => String(s.id) === keepTo) ? keepTo : String(stops[stops.length - 1].id);
    }

    function show() {
        const row = matrix().fares[`${field('from').value}-${field('to').value}`];
        if (!row) { result.innerHTML = ''; return; }
        const type = form.querySelector('[data-fc="type"]:checked')?.value ?? 'all';
        const classes = Object.keys(data.labels).filter((c) => row[c] && (type === 'all' || type === c));
        result.innerHTML = `<span class="fare-calc-km">${data.km.replace('__KM__', row.km)}</span>` + classes.map((c) => `
            <span class="fare-calc-row">
                <span class="fare-calc-class">${data.labels[c]}</span>
                <span class="fare-calc-amount num">${money(row[c][0])}</span>
                <span class="fare-calc-disc">${data.student.replace('__AMOUNT__', Number(row[c][1]).toFixed(2))}</span>
            </span>`).join('');
    }

    form.addEventListener('change', (event) => {
        const name = event.target.dataset.fc;
        if (name === 'route') fillStops();
        if (name === 'from') fillStops(field('from').value, field('to').value);
        if (name === 'type') document.cookie = `bus_type=${event.target.value}; path=/; max-age=31536000; samesite=lax`;
        show();
    });
    form.addEventListener('submit', (event) => event.preventDefault());

    fillStops(field('from').value, field('to').value);
    show();
});
