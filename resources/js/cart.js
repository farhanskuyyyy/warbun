import { newRequestKey } from './request-key';
import { mountFeedbackToast } from './feedback-toast';

const cartKey = 'warbun_cart';
const requestKey = 'warbun_checkout_key';
const quantityLimit = 100000;
const messages = JSON.parse(document.getElementById('shopping-messages')?.textContent || '{}');
const toast = mountFeedbackToast(document.getElementById('cart-notice'));
const modalNotice = mountFeedbackToast(document.querySelector('[data-cart-dialog-notice]'));

function read() {
    try {
        const items = JSON.parse(localStorage.getItem(cartKey) || '[]');
        if (!Array.isArray(items)) return [];
        return items.filter(item => item && Number.isInteger(Number(item.id)) && Number(item.id) > 0 && Number(item.quantity) > 0)
            .map(item => ({ ...item, id: Number(item.id), name: String(item.name || ''), price: Number(item.price) || 0, quantity: Math.min(quantityLimit, Math.floor(Number(item.quantity))) }))
            .filter(item => item.quantity > 0);
    } catch { return []; }
}

function notify(text, tone = 'success', showAction = false) {
    const insideDialog = document.querySelector('#store-overlay[open]');
    const notice = insideDialog ? modalNotice : toast;
    (insideDialog ? toast : modalNotice)?.dismiss();
    notice?.show(text, { tone, showAction });
}

function dismissNotice(insideDialog = false) {
    (insideDialog ? modalNotice : toast)?.dismiss();
}

function resetCheckoutKey() {
    localStorage.removeItem(requestKey);
}

function checkoutKey() {
    const existing = localStorage.getItem(requestKey);
    if (existing) return existing;

    const key = newRequestKey();
    localStorage.setItem(requestKey, key);
    return key;
}

function write(items) {
    try {
        localStorage.setItem(cartKey, JSON.stringify(items));
        resetCheckoutKey();
    } catch {
        notify(messages.saveFailed, 'warning');
        return false;
    }

    window.dispatchEvent(new Event('warbun:cartchange'));
    return true;
}

function lineKey(item) {
    const choices = Array.isArray(item.choices) ? [...item.choices].sort() : [];
    return JSON.stringify([Number(item.id), choices, String(item.note ?? '').trim()]);
}

function quantityFor(items, id) {
    return items.filter(item => item.id === Number(id)).reduce((sum, item) => sum + item.quantity, 0);
}

function remaining(product, items = read(), excludedKey) {
    const stock = Math.max(0, Math.min(quantityLimit, Math.floor(Number(product.stock ?? quantityLimit) || 0)));
    const sku = Number(product.sku_id ?? product.id);
    const reserved = items.reduce((sum, item) => {
        return Number(item.sku_id ?? item.id) === sku && lineKey(item) !== excludedKey ? sum + item.quantity : sum;
    }, 0);
    return Math.max(0, stock - reserved);
}

function maximum(item, items) {
    return Math.max(item.quantity, remaining(item, items, lineKey(item)));
}

function replace(previous, product, quantity) {
    const items = read();
    const index = items.findIndex(item => lineKey(item) === lineKey(previous));
    if (index === -1 || quantity > remaining(product, items, lineKey(previous))) {
        notify(messages.limit, 'warning');
        return false;
    }
    items.splice(index, 1);
    const matching = items.find(item => lineKey(item) === lineKey(product));
    if (matching) Object.assign(matching, product, { quantity: matching.quantity + quantity, available: true });
    else items.splice(index, 0, { ...product, quantity, available: true });
    return write(items);
}

function configurationText(item) {
    const options = item.configuration?.choices?.map(choice => choice.group + ': ' + choice.name) ?? [];
    if (item.configuration?.note) options.push(item.configuration.note);
    return options;
}

function add(entries, onAdded) {
    const items = read();
    let added = 0;
    let limited = false;
    for (const { product, quantity } of entries) {
        const count = Math.max(0, Math.floor(Number(quantity) || 0));
        const toAdd = Math.min(remaining(product, items), count);
        limited ||= toAdd < count;
        if (!toAdd) continue;

        const id = Number(product.id);
        const existing = items.find(item => lineKey(item) === lineKey(product));
        const item = { ...product, id, available: true, quantity: (existing?.quantity || 0) + toAdd };
        if (existing) Object.assign(existing, item);
        else items.push(item);
        added += toAdd;
    }

    if (added && !write(items)) return 0;
    if (added) {
        onAdded?.();
        const message = entries.length === 1
            ? messages.addedProduct.replace(':count', added).replace(':product', () => entries[0].product.name)
            : messages.added.replace(':count', added);
        notify(limited ? message + ' ' + messages.limit : message, limited ? 'warning' : 'success', true);
    } else {
        notify(limited ? messages.limit : messages.chooseQuantity, 'warning');
    }
    return added;
}

const currency = value => new Intl.NumberFormat(document.documentElement.lang === 'id' ? 'id-ID' : 'en-US', {
    style: 'currency', currency: 'IDR', minimumFractionDigits: 0, maximumFractionDigits: 2,
}).format(value);

function updateShoppingControls() {
    const items = read();
    const count = items.reduce((sum, item) => sum + item.quantity, 0);
    document.querySelectorAll('[data-cart-count]').forEach(badge => { badge.textContent = count; });
    document.querySelectorAll('[data-product-quantity]').forEach(label => {
        const quantity = quantityFor(items, label.dataset.productQuantity);
        label.textContent = quantity ? messages.inCart.replace(':count', quantity) : '';
    });
}

document.addEventListener('click', event => {
    const button = event.target.closest('button[data-product]:not([data-open-product])');
    if (button && !button.disabled) add([{ product: JSON.parse(button.dataset.product), quantity: 1 }]);
});
window.WarbunCart = { read, write, add, currency, remaining, notify, dismissNotice, checkoutKey, resetCheckoutKey, quantityFor, lineKey, maximum, replace, configurationText };
updateShoppingControls();
window.addEventListener('warbun:cartchange', updateShoppingControls);
window.addEventListener('pageshow', updateShoppingControls);
window.addEventListener('storage', event => {
    if (event.key === cartKey || event.key === null) updateShoppingControls();
});
