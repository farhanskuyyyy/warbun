export function mountProductOptions(root) {
    root.querySelectorAll('[data-option-editor]').forEach(mountEditor);
}

function mountEditor(editor) {
    const config = editor.querySelector('[name=option_config]');
    const groups = editor.querySelector('[data-option-groups]');
    const field = (root, name) => root.querySelector(`[data-field="${name}"]`);
    const clone = selector => editor.querySelector(selector).content.firstElementChild.cloneNode(true);

    function populate(root, data) {
        root.dataset.id = data.id ?? '';
        for (const input of root.querySelectorAll('[data-field]')) {
            const value = data[input.dataset.field];
            if (input.type === 'checkbox') input.checked = Boolean(value);
            else input.value = value ?? '';
        }
    }

    function read(root) {
        const data = {};
        if (root.dataset.id) data.id = root.dataset.id;
        for (const input of root.querySelectorAll('[data-field]')) {
            if (input.closest('fieldset') !== root) continue;
            data[input.dataset.field] = input.type === 'checkbox' ? input.checked : input.value;
        }
        return data;
    }

    function addGroup(data, focus = false) {
        const group = clone('[data-group-template]');
        const choices = group.querySelector('[data-option-choices]');
        populate(group, data);
        const variant = field(group, 'variant');

        function sync() {
            for (const name of ['min', 'max']) {
                const input = field(group, name);
                input.readOnly = variant.checked;
                if (variant.checked) input.value = '1';
            }
            for (const choice of choices.children) {
                for (const [name, visible] of [['delta', !variant.checked], ['default', !variant.checked], ['variant_product_id', variant.checked]]) {
                    const input = field(choice, name);
                    input.closest('label').hidden = !visible;
                    input.disabled = !visible;
                }
                field(choice, 'variant_product_id').required = variant.checked;
                choice.querySelector('[data-remove-choice]').disabled = choices.children.length <= 1;
            }
        }

        function addChoice(data, focus = false) {
            const choice = clone('[data-choice-template]');
            const sku = field(choice, 'variant_product_id');
            if (data.variant_product_id && !Array.from(sku.options).some(option => option.value === String(data.variant_product_id))) {
                sku.add(new Option('#' + data.variant_product_id, data.variant_product_id));
            }
            populate(choice, data);
            choice.querySelector('[data-remove-choice]').onclick = () => {
                choice.remove();
                sync();
                group.querySelector('[data-new-choice]').focus();
            };
            choices.append(choice);
            sync();
            if (focus) field(choice, 'name').focus();
        }

        variant.addEventListener('change', sync);
        choices.addEventListener('change', sync);
        group.querySelector('[data-new-choice]').onclick = () => addChoice({ active: true, delta: '0' }, true);
        group.querySelector('[data-remove-group]').onclick = () => {
            group.remove();
            editor.querySelector('[data-new-group]').focus();
        };
        groups.append(group);
        (data.choices?.length ? data.choices : [{ active: true, delta: '0' }]).forEach(choice => addChoice(choice));
        if (focus) field(group, 'name').focus();
    }

    editor.addEventListener('click', event => {
        const button = event.target.closest('[data-move-earlier], [data-move-later]');
        if (!button) return;
        const row = button.closest('fieldset');
        if (button.hasAttribute('data-move-earlier') && row.previousElementSibling) row.previousElementSibling.before(row);
        if (button.hasAttribute('data-move-later') && row.nextElementSibling) row.nextElementSibling.after(row);
        button.focus();
    });

    try { JSON.parse(config.value).forEach(group => addGroup(group)); } catch {}
    editor.querySelector('[data-new-group]').onclick = () => addGroup({ active: true, min: '0', max: '1' }, true);
    editor.closest('form').addEventListener('submit', () => {
        config.value = JSON.stringify(Array.from(groups.children, group => {
            const data = read(group);
            data.choices = Array.from(group.querySelector('[data-option-choices]').children, choice => {
                const values = read(choice);
                values.variant_product_id = data.variant ? Number(values.variant_product_id) || null : null;
                if (data.variant) {
                    values.delta = '0';
                    values.default = false;
                }
                return values;
            });
            return data;
        }));
    });
}
