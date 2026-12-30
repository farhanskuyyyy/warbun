export function mountOpname(root) {
    const form = root.querySelector('#opname-form');
    const table = form?.querySelector('#opname-products');
    if (!table) return;
    const search = form.querySelector('[data-opname-search]');
    const filter = form.querySelector('[data-opname-filter]');
    const progress = form.querySelector('[data-opname-progress]');
    const format = new Intl.NumberFormat(document.documentElement.lang);
    const rows = [...table.querySelectorAll('[data-opname-row]')].map(row => ({
        row,
        input: row.querySelector('[data-opname-quantity]'),
        diff: row.querySelector('[data-opname-difference]'),
        term: (row.cells[0].textContent + ' ' + row.dataset.barcode).toLocaleLowerCase(),
    }));

    function render(editing = null) {
        const query = search.value.trim().toLocaleLowerCase();
        let counted = 0;
        let differences = 0;
        let shown = 0;
        for (const {row, input, diff, term} of rows) {
            const hasCount = input.value !== '' && input.validity.valid;
            const difference = hasCount ? input.valueAsNumber - Number(row.dataset.expected) : 0;
            if (hasCount) counted++;
            if (difference) differences++;
            diff.textContent = hasCount ? (difference > 0 ? '+' : '') + format.format(difference) : '—';
            diff.dataset.direction = Math.sign(difference);

            const matchesStatus = filter.value === 'all'
                || (filter.value === 'counted' && hasCount)
                || (filter.value === 'uncounted' && !hasCount)
                || (filter.value === 'different' && difference !== 0);
            row.hidden = input !== editing && !(term.includes(query) && matchesStatus);
            if (!row.hidden) shown++;
        }
        const summary = progress.dataset.progress.replace(':count', format.format(counted)).replace(':total', format.format(rows.length))
            + ' · ' + progress.dataset.differences.replace(':count', format.format(differences));
        if (progress.textContent !== summary) progress.textContent = summary;
        form.querySelector('[data-opname-empty]').hidden = shown > 0;
        form.querySelector('[data-opname-submit]').disabled = counted === 0;
    }

    search.addEventListener('input', () => render());
    filter.addEventListener('change', () => render());
    table.addEventListener('input', event => render(event.target));
    table.addEventListener('focusout', () => render());
    table.addEventListener('keydown', event => {
        if (event.key !== 'Enter' || !event.target.matches('[data-opname-quantity]')) return;
        event.preventDefault();
        if (!event.target.reportValidity()) return;
        const inputs = [...table.querySelectorAll('tr:not([hidden]) [data-opname-quantity]')];
        const next = inputs[inputs.indexOf(event.target) + 1];
        if (next) {
            next.focus();
            next.select();
        } else {
            const reason = form.elements.reason;
            (reason.value.trim() ? form.querySelector('[data-opname-submit]:enabled') : reason)?.focus();
        }
    });
    form.addEventListener('invalid', event => {
        if (!event.target.closest('tr[hidden]')) return;
        search.value = '';
        filter.value = 'all';
        render();
    }, true);
    form.addEventListener('formdata', event => {
        for (const {row, input} of rows) {
            if (input.value !== '') continue;
            event.formData.delete(input.name);
            event.formData.delete(row.querySelector('input[type="hidden"]').name);
        }
    });
    form.querySelectorAll('[data-opname-enhanced]').forEach(element => { element.hidden = false; });
    progress.hidden = false;
    render();
}
