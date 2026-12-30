import { mountAddressBook } from './address-book';
import { mountBarcodeCamera } from './barcode-camera';
import { mountDebtCollection } from './debt-collection';
import { mountDeliveryMap } from './delivery-map';
import { mountOpname } from './opname';
import { mountPos } from './pos';
import { mountShiftClosure } from './pos-close-shift';
import { mountProductOptions } from './product-options';
import { mountShelfGrid } from './shelf-grid';

function mountNamedDialogs(root) {
    root.querySelectorAll('[data-modal-name]').forEach(dialog => {
        if (dialog.hasAttribute('data-initial-open')) dialog.showModal();
        dialog.addEventListener('close', event => { if (event.target !== dialog) dialog.close(); });
        dialog.addEventListener('click', event => {
            const bounds = dialog.getBoundingClientRect();
            if (event.target === dialog && (event.clientX < bounds.left || event.clientX > bounds.right
                || event.clientY < bounds.top || event.clientY > bounds.bottom)) dialog.close();
        });
    });
}

function mountMobileCart(root, signal) {
    const panel = root.querySelector('#pos-cart-panel');
    const dialog = root.querySelector('#pos-cart-dialog');
    if (!panel || !dialog) return;

    const toggle = root.querySelector('[data-pos-cart-toggle]');
    const parent = panel.parentElement;
    toggle.addEventListener('click', () => {
        dialog.querySelector('[data-pos-cart-body]').append(panel);
        panel.classList.add('is-mobile-open');
        toggle.setAttribute('aria-expanded', 'true');
        dialog.showModal();
    });
    dialog.addEventListener('close', () => {
        parent.append(panel);
        panel.classList.remove('is-mobile-open');
        toggle.setAttribute('aria-expanded', 'false');
    });
    dialog.querySelector('[data-pos-cart-close]').addEventListener('click', () => dialog.close());
    matchMedia('(min-width:768px)').addEventListener('change', event => {
        if (event.matches && dialog.open) dialog.close();
    }, { signal });
}

function mountMonitor(root, previous) {
    const dialog = root.querySelector('#monitor-detail');
    if (!dialog) return;
    const orders = [...root.querySelectorAll('.monitor-order')];
    const selected = root.querySelector('[data-monitor-selected]');
    const dialogBody = dialog.querySelector('[data-monitor-dialog-body]');
    function select(article, open = false) {
        const copy = article.cloneNode(true);
        copy.querySelector('[data-monitor-select]').remove();
        copy.classList.add('is-detail');
        selected.replaceChildren(copy.cloneNode(true));
        if (open && innerWidth < 1200) {
            dialogBody.replaceChildren(copy);
            dialog.showModal();
        }
    }

    for (const article of orders) article.querySelector('[data-monitor-select]').addEventListener('click', () => select(article, true));
    dialog.querySelector('[data-monitor-close]').addEventListener('click', () => dialog.close());
    const restored = previous && orders.find(article => article.dataset.monitorId === previous.monitorId && article.dataset.monitorSource === previous.monitorSource);
    if (restored) select(restored, previous.open);
    else if (orders.length) select(orders[0]);
}

function mountStockIn(root) {
    const dialog = root.querySelector('#stockInModal');
    if (!dialog) return;
    const form = dialog.querySelector('form');
    const product = form.elements.product_id;

    root.addEventListener('click', event => {
        const button = event.target.closest('[data-inventory-stock-in]');
        if (!button || dialog.open) return;

        for (const name of ['quantity', 'unit_cost', 'reason', 'notes']) form.elements.namedItem(name).value = '';
        const errors = form.querySelector('[data-stock-in-errors]');
        if (errors) errors.hidden = true;
        product.value = button.dataset.inventoryStockIn || '';
        dialog.showModal();
        (product.value ? form.elements.quantity : product).focus();
    });
    if (dialog.hasAttribute('data-restore-stock-in')) dialog.showModal();
}

function mountCustomerForm(root) {
    const form = root.querySelector('[data-customer-form]');
    if (!form) return;
    const creditToggle = form.querySelector('input[type="checkbox"][name="can_use_debt"]');
    const creditLimit = form.querySelector('#creditLimitField');
    const createAccount = form.querySelector('#customer-create-account');
    const accountFields = form.querySelector('#customer-account-fields');
    const accountSelect = form.querySelector('#field-user_id');
    const creditHint = form.querySelector('#customer-credit-rule');

    function sync() {
        const creating = createAccount?.checked ?? false;
        if (accountFields) {
            accountFields.hidden = !creating;
            accountFields.querySelectorAll('input').forEach(input => {
                input.disabled = !creating;
                input.required = creating;
            });
            form.querySelector('#field-email').required = creating;
            creditHint.hidden = creating;
            if (creating) creditToggle.removeAttribute('aria-describedby');
            else creditToggle.setAttribute('aria-describedby', creditHint.id);
        }
        creditToggle.disabled = form.dataset.linkedAccount !== 'true' && !creating && !accountSelect?.value;
        if (creditToggle.disabled) creditToggle.checked = false;
        creditLimit.hidden = !creditToggle.checked;
        creditLimit.querySelector('input').disabled = !creditToggle.checked;
    }

    for (const input of [creditToggle, createAccount, accountSelect]) input?.addEventListener('change', sync);
    sync();
}

function mountPermissionFilter(root) {
    const filter = root.querySelector('[data-permission-filter]');
    if (!filter) return;
    const input = filter.querySelector('input');
    const groups = root.querySelectorAll('[data-permission-group]');
    const empty = root.querySelector('[data-permissions-empty]');
    filter.hidden = false;
    input.addEventListener('keydown', event => { if (event.key === 'Enter') event.preventDefault(); });
    input.addEventListener('input', () => {
        const query = input.value.trim().toLocaleLowerCase();
        let anyMatch = false;
        for (const group of groups) {
            const groupMatches = group.querySelector('legend').textContent.toLocaleLowerCase().includes(query);
            let hasMatch = false;
            for (const option of group.querySelectorAll('[data-permission-option]')) {
                option.hidden = !groupMatches && !option.textContent.toLocaleLowerCase().includes(query);
                hasMatch ||= !option.hidden;
            }
            group.hidden = !hasMatch;
            anyMatch ||= hasMatch;
        }
        empty.hidden = anyMatch;
    });
}

export function mountWorkspacePage(root, signal, monitorState, navigate) {
    mountBarcodeCamera(root, signal);
    mountDeliveryMap(root, signal);
    mountAddressBook(root, signal);
    mountProductOptions(root);
    mountDebtCollection(root);
    mountShelfGrid(root, signal);
    mountOpname(root);
    mountPos(root, signal);
    mountShiftClosure(root, navigate);
    mountMobileCart(root, signal);
    mountMonitor(root, monitorState);
    mountStockIn(root);
    mountCustomerForm(root);
    mountPermissionFilter(root);
    mountNamedDialogs(root);

    root.querySelectorAll('[data-barcode-field]').forEach(input => input.addEventListener('keydown', event => {
        if (event.key === 'Enter') event.preventDefault();
    }));

    if (!location.pathname.startsWith('/reports')) root.querySelectorAll('table').forEach(table => {
        const labels = [...table.querySelectorAll('thead th')].map(header => header.textContent.trim());
        if (!labels.length) return;
        table.classList.add('responsive-records');
        table.querySelectorAll('tbody tr').forEach(row => [...row.children].forEach((cell, index) => {
            if (cell.colSpan === 1) cell.dataset.columnLabel = labels[index] || '';
        }));
    });
    if (root.querySelector('[data-cms-table]')) {
        import('./cms-tables').then(({ mountCmsTables }) => {
            if (!signal.aborted) mountCmsTables(root, signal);
        }).catch(error => {
            // The Blade table and its original pagination stay available if the chunk cannot load.
            if (!signal.aborted) console.error('Could not initialize workspace tables.', error);
        });
    }
}
