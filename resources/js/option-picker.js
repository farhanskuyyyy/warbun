export function mountOptions({ product, existing, body, cfg, cart, refresh }) {
    const groups = product.optionGroups ?? [];
    if (!groups.length && !existing?.note && !existing?.choices?.length) {
        return () => ({ product, valid: true, selected: true });
    }

    const wrap = document.createElement('div');
    wrap.className = 'picker-options';
    const requested = new Set(existing?.choices ?? []);
    const create = (tag, text = '') => {
        const el = document.createElement(tag);
        el.textContent = text;
        return el;
    };
    const rows = groups.map(group => {
        const box = create('fieldset');
        box.append(create('legend', group.name), create('p', cfg.rule.replace(':min', group.min).replace(':max', group.max)));
        const choices = group.min === 0 && group.max === 1
            ? [{ id: '', name: cfg.noOption }, ...group.choices]
            : group.choices;
        const entries = choices.map(choice => {
            const label = create('label');
            label.className = 'picker-option';
            const input = create('input');
            input.type = group.max === 1 ? 'radio' : 'checkbox';
            input.name = 'option-' + group.id;
            input.value = choice.id;
            input.disabled = choice.available === false;
            input.checked = !input.disabled && (existing ? requested.has(choice.id) : Boolean(choice.default));
            const amount = input.disabled ? cfg.unavailable
                : group.variant ? cart.currency(choice.priceMinor / 100)
                    : choice.priceMinor > 0 ? '+ ' + cart.currency(choice.priceMinor / 100) : '';
            label.append(input, create('span', choice.name));
            if (amount) label.append(create('small', amount));
            box.append(label);
            return { input, choice };
        });
        if (!entries.some(({ input }) => input.checked) && entries[0]?.input.value === '') {
            entries[0].input.checked = true;
        }
        box.addEventListener('change', event => {
            if (group.max > 1 && entries.filter(({ input }) => input.checked).length > group.max) {
                event.target.checked = false;
                cart.notify(cfg.maximumOptions.replace(':max', group.max), 'warning');
            }
            refresh();
        });
        wrap.append(box);
        return { group, entries };
    });

    const noteLabel = create('label', cfg.itemNote);
    noteLabel.className = 'picker-note';
    const note = create('textarea');
    note.rows = 2;
    note.maxLength = 300;
    note.value = existing?.note ?? '';
    noteLabel.append(note);
    note.addEventListener('input', refresh);
    wrap.append(noteLabel);
    body.append(wrap);

    if (existing && [...requested].some(id => !rows.some(({ entries }) => entries.some(({ input }) => input.value === id && !input.disabled)))) {
        const warning = create('p', cfg.reviewOptions);
        warning.setAttribute('role', 'alert');
        wrap.prepend(warning);
    }

    return () => {
        let valid = true;
        let selected = true;
        let variant;
        let extra = 0;
        const choices = [];
        for (const { group, entries } of rows) {
            const checked = entries.filter(({ input }) => input.checked && input.value);
            valid &&= checked.length >= group.min && checked.length <= group.max;
            if (group.variant) {
                variant = checked[0]?.choice;
                selected = Boolean(variant);
            }
            for (const { choice } of checked) {
                if (!group.variant) extra += choice.priceMinor;
                choices.push({ id: choice.id, group: group.name, name: choice.name });
            }
        }
        const priceMinor = (variant?.priceMinor ?? product.priceMinor) + extra;
        const item = {
            id: product.id, name: product.name, image: product.image, configurable: groups.length > 0,
            sku_id: variant?.variant_product_id ?? product.id,
            price: priceMinor / 100, priceMinor,
            stock: variant?.stock ?? product.stock, unit: variant?.unit ?? product.unit,
            choices: choices.map(choice => choice.id), note: note.value.trim(),
            configuration: groups.length || note.value.trim() ? { choices, note: note.value.trim() } : null,
        };
        return { product: item, valid, selected };
    };
}
