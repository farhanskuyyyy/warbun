const draftKey = key => `warbun_stock_receipt_${document.body.dataset.workspaceAccount}_${key}`;

export function mountStockReceipt(root) {
    const saved = root.querySelector('[data-stock-receipt-key]');
    if (saved) {
        try { sessionStorage.removeItem(draftKey(saved.dataset.stockReceiptKey)); } catch {}
    }

    const form = root.querySelector('[data-stock-receipt-form]');
    if (!form) return;
    const key = draftKey(form.elements.request_key.value);
    const { products, oldLines } = JSON.parse(form.querySelector('[data-receipt-data]').textContent);
    const catalog = new Map(products.map(product => [String(product.id), product]));
    const search = form.querySelector('#receipt-product-search');
    const results = form.querySelector('#receipt-product-results');
    const status = form.querySelector('[data-receipt-search-status]');
    const empty = form.querySelector('[data-receipt-empty]');
    const count = form.querySelector('[data-receipt-count]');
    const emptyLabel = count.textContent;
    const lines = form.querySelector('[data-receipt-lines]');
    const template = form.querySelector('[data-receipt-line]');
    const save = form.querySelector('[data-receipt-save]');
    const fields = ['supplier_id', 'supplier_reference', 'notes'];
    const selected = new Map();
    const format = new Intl.NumberFormat(document.documentElement.lang);
    let nextIndex = 0;
    let matches = [];

    function saveDraft() {
        const draft = Object.fromEntries(fields.map(name => [name, form.elements[name].value]));
        draft.items = [...selected.entries()].map(([product_id, line]) => ({
            product_id, quantity: line.quantity.value, unit_cost: line.cost.value,
        }));
        try { sessionStorage.setItem(key, JSON.stringify(draft)); } catch {}
    }

    function updateCount() {
        empty.hidden = selected.size > 0;
        save.disabled = selected.size === 0;
        count.textContent = selected.size ? form.dataset.count.replace(':count', format.format(selected.size)) : emptyLabel;
    }

    function addLine(product, values = {}) {
        const id = String(product.id);
        const previous = selected.get(id);
        if (previous) return previous.quantity;
        if (selected.size >= 50) return null;

        const row = template.content.firstElementChild.cloneNode(true);
        const field = name => row.querySelector(`[data-line-${name}]`);
        const quantity = field('quantity');
        const cost = field('cost');
        const prefix = `items[${nextIndex++}]`;
        field('name').textContent = product.name;
        field('stock').textContent = `${product.sku} · ${form.dataset.current} ${format.format(product.current_stock)} ${product.unit ?? ''}`.trim();
        field('id').name = `${prefix}[product_id]`;
        field('id').value = id;
        quantity.name = `${prefix}[quantity]`;
        quantity.value = values.quantity ?? '';
        cost.name = `${prefix}[unit_cost]`;
        cost.value = values.unit_cost ?? '';
        field('quantity-label').textContent = ` · ${product.name}`;
        field('cost-label').textContent = ` · ${product.name}`;
        const remove = field('remove');
        remove.setAttribute('aria-label', form.dataset.remove.replace(':product', () => product.name));
        remove.addEventListener('click', () => {
            const focus = row.nextElementSibling?.querySelector('[data-line-remove]') ?? search;
            selected.delete(id);
            row.remove();
            updateCount();
            saveDraft();
            focus.focus();
        });
        selected.set(id, { quantity, cost });
        lines.append(row);
        return quantity;
    }

    function choose(product) {
        const quantity = addLine(product);
        if (!quantity) {
            status.textContent = form.dataset.limit;
            return;
        }
        search.value = '';
        findProducts();
        updateCount();
        saveDraft();
        quantity.focus();
        quantity.select();
    }

    function findProducts() {
        const query = search.value.trim().toLocaleLowerCase();
        matches = query ? products.filter(product => [product.name, product.sku, product.barcode].some(value => value?.toLocaleLowerCase().includes(query))) : [];
        const exact = matches.find(product => product.barcode?.toLocaleLowerCase() === query || product.sku?.toLocaleLowerCase() === query);
        if (exact) matches = [exact, ...matches.filter(product => product !== exact)];
        results.replaceChildren();
        for (const product of matches.slice(0, 6)) {
            const row = document.createElement('li');
            const button = document.createElement('button');
            const code = document.createElement('small');
            button.type = 'button';
            code.textContent = product.sku;
            button.append(product.name, code);
            button.addEventListener('click', () => choose(product));
            row.append(button);
            results.append(row);
        }
        results.hidden = matches.length === 0;
        status.textContent = query && !matches.length ? form.dataset.empty : '';
        return exact;
    }

    let draft;
    try { draft = JSON.parse(sessionStorage.getItem(key)); } catch {}
    if (!oldLines && draft) {
        for (const name of fields) form.elements[name].value = draft[name] ?? '';
    }
    const savedLines = oldLines ?? draft?.items;
    if (Array.isArray(savedLines)) {
        for (const item of savedLines) {
            const product = catalog.get(String(item?.product_id));
            if (product) addLine(product, item);
            else status.textContent = form.dataset.unavailable;
        }
    }
    updateCount();
    form.addEventListener('input', event => { if (event.target !== search) saveDraft(); });
    search.addEventListener('input', findProducts);
    search.addEventListener('keydown', event => {
        if (event.key !== 'Enter' || event.isComposing) return;
        event.preventDefault();
        const exact = findProducts();
        if (exact || matches.length === 1) choose(exact ?? matches[0]);
        else results.querySelector('button')?.focus();
    });
    lines.addEventListener('keydown', event => {
        if (event.key !== 'Enter' || !event.target.matches('[data-line-quantity], [data-line-cost]')) return;
        event.preventDefault();
        if (event.target.reportValidity()) search.focus();
    });
}
