import { productThumbnail } from './product-thumbnail';
import { afterLoadingDelay } from './loading-skeleton';

const configElement = document.getElementById('checkout-config');
if (configElement) {
    const config = JSON.parse(configElement.textContent);
    const text = config.messages;
    const {read, write, currency, checkoutKey, resetCheckoutKey, lineKey, maximum, configurationText} = window.WarbunCart;
    const form = document.getElementById('checkoutForm');
    const list = document.getElementById('cartItems');
    const status = document.getElementById('quote-status');
    const totals = form.querySelector('.checkout-totals');
    const errors = document.getElementById('quote-errors');
    const retry = document.getElementById('quote-retry');
    const submit = document.getElementById('checkoutBtn');
    const guestAction = document.querySelector('[data-checkout-action]');
    let items = read(); let controller; let ready = false;
    if (!config.hasOldInput) {
        try {
            const draft = JSON.parse(sessionStorage.getItem('warbun_checkout_draft') || '{}');
            if (['pickup','delivery'].includes(draft.delivery_type)) form.delivery_type.value = draft.delivery_type;
            if ([...form.payment_method.options].some(option => option.value === draft.payment_method)) form.payment_method.value = draft.payment_method;
            for (const name of ['address','notes']) if (typeof draft[name] === 'string') form.elements[name].value = draft[name].slice(0,2000);
            for (const name of ['shipping_latitude','shipping_longitude']) if (typeof draft[name] === 'string') form.elements[name].value = draft[name];
            if (draft.customerId === config.customerId && typeof draft.address_id === 'string') form.address_id.dataset.draft = draft.address_id;
        } catch { /* A damaged draft should not block checkout. */ }
    }
    const saveDraft = () => sessionStorage.setItem('warbun_checkout_draft', JSON.stringify({customerId:config.customerId, address_id:form.address_id.value, delivery_type:form.delivery_type.value, payment_method:form.payment_method.value,payment_channel:form.payment_channel.value, address:form.address.value, notes:form.notes.value, shipping_latitude:form.shipping_latitude.value, shipping_longitude:form.shipping_longitude.value}));
    form.addEventListener('input', saveDraft);
    form.addEventListener('change', saveDraft);
    const element = (tag, className, value) => {const node = document.createElement(tag); node.className = className; if (value !== undefined) node.textContent = value; return node;};
    function addressReady() { return form.delivery_type.value !== 'delivery' || Boolean(form.address_id.value); }
    function canSubmit(value) {ready = value; if (submit) submit.disabled = !value || !addressReady() || form.address_id.dataset.busy === 'true'; guestAction?.setAttribute('aria-disabled', String(!value));}
    function render(focus) {
        list.replaceChildren(); form.hidden = items.length === 0;
        if (!items.length) {
            const empty = element('div', 'cart-empty'); empty.append(element('h2', '', text.empty), element('p', '', text.emptyHelp));
            const link = element('a', 'button-primary', text.shop); link.href = text.shopUrl; empty.append(link); list.append(empty); return;
        }
        for (const item of items) {
            const row = element('article', 'cart-item');
            const key = lineKey(item);
            const details = element('div', 'cart-item-copy'); details.append(element('h2', '', item.name || text.unavailable), element('p', 'checkout-help', currency(item.price) + (item.unit ? ' / ' + item.unit : '')));
            for (const label of configurationText(item)) details.append(element('p', 'cart-configuration', label));
            if (item.available === false) details.append(element('p', 'field-error', text.unavailable));
            else if (item.stock !== undefined) details.append(element('p', 'checkout-help', text.available.replace(':count', item.stock)));
            const total = element('strong', 'cart-line-total', currency(item.price * item.quantity));
            const controls = element('div', 'quantity-controls');
            const change = quantity => {
                const updated = Math.max(1, Math.min(maximum(item, items), quantity));
                if (updated === item.quantity) return;
                const next = items.map(line => lineKey(line) === key ? {...line, quantity: updated} : line);
                if (write(next)) { items = next; render({id:key}); check(); }
            };
            const minus = element('button', '', '−'); minus.type = 'button'; minus.disabled = item.quantity <= 1; minus.setAttribute('aria-label', text.decrease + ' ' + item.name); minus.onclick = () => change(item.quantity - 1);
            const input = element('input', ''); input.type = 'number'; input.min = '1'; input.max = String(maximum(item, items)); input.value = item.quantity; input.setAttribute('aria-label', text.quantity + ' ' + item.name); input.dataset.quantityId = key; input.onchange = () => { change(Number.parseInt(input.value) || 1); input.value = item.quantity; };
            const plus = element('button', '', '+'); plus.type = 'button'; plus.disabled = item.available === false || item.quantity >= maximum(item, items); plus.setAttribute('aria-label', text.increase + ' ' + item.name); plus.onclick = () => change(item.quantity + 1);
            controls.append(minus, input, plus);
            const remove = element('button', 'cart-remove', text.remove); remove.type = 'button'; remove.setAttribute('aria-label', text.remove + ' ' + item.name); remove.onclick = () => {const next = items.filter(other => lineKey(other) !== key);
                if (!write(next)) return;
                const neighbor = next[items.indexOf(item)] ?? next[items.indexOf(item) - 1];
                items = next;
                render(neighbor ? {id:lineKey(neighbor)} : null);
                if (!neighbor) document.querySelector('.cart-empty a, .continue-shopping')?.focus();
                check();};
            const edit = element('button', 'button-secondary', text.edit);
            edit.dataset.editCartKey = key;
            edit.type = 'button';
            const actions = element('div', 'cart-line-actions');
            actions.append(edit, remove);
            const summary = element('div', 'product-with-thumbnail cart-item-details');
            summary.append(productThumbnail(item.image), details);
            row.append(summary, total, controls, actions); list.append(row);
        }
        if (focus) {
            const selector = focus.edit ? '[data-edit-cart-key]' : '[data-quantity-id]';
            Array.from(list.querySelectorAll(selector))
                .find(control => (control.dataset.editCartKey ?? control.dataset.quantityId) === focus.id)?.focus();
        }
    }
    function fulfillment() {
        const delivery = form.delivery_type.value === 'delivery';
        document.getElementById('shipping-address-field').hidden = !delivery;
        form.address.required = delivery; form.address.disabled = !delivery;
        form.shipping_latitude.disabled = !delivery; form.shipping_longitude.disabled = !delivery;
        form.address_id.disabled = !delivery;
        form.address_id.required = delivery && Boolean(submit);
        document.getElementById('fulfillment-help').textContent = delivery ? text.delivery : text.pickup;
        document.getElementById('payment-help').textContent = form.payment_method.value === 'cash' ? text.cash : (form.payment_method.value === 'online' ? text.online : text.manual);
    }
    const orderItems = () => items.map(item => ({
        product_id: item.id, quantity: item.quantity, choices: item.choices ?? [], note: item.note ?? null,
    }));
    async function check() {
        controller?.abort(); canSubmit(false); errors.textContent = ''; retry.hidden = true;
        if (!items.length) { status.textContent = ''; return; }
        controller = new AbortController(); const signal = controller.signal;
        status.textContent = text.checking;
        totals.setAttribute('aria-busy', 'true');
        const finishLoading = afterLoadingDelay(signal, () => {
            totals.setAttribute('data-skeleton', 'quote');
            return () => totals.removeAttribute('data-skeleton');
        }, () => totals.removeAttribute('aria-busy'));
        try {
            const response = await fetch(config.quoteUrl, {method:'POST', headers:{'Content-Type':'application/json', 'Accept':'application/json', 'X-CSRF-TOKEN':config.csrf}, body:JSON.stringify({items:orderItems(), delivery_type:form.delivery_type.value, payment_method:form.payment_method.value,payment_channel:form.payment_channel.value||null,address_id:form.address_id.value||null,shipping_latitude:form.shipping_latitude.value||null,shipping_longitude:form.shipping_longitude.value||null}), signal});
            if (!response.ok) { const failure=await response.json(); throw new Error(Object.values(failure.errors||{}).flat().join(' ') || text.error); }
            const quote = await response.json(); if (signal.aborted) return; form.querySelector('[name=quote_token]').value=quote.quote_token; document.getElementById('feeTotal').textContent=currency(quote.fee||0);document.getElementById('discountTotal').textContent=currency(quote.discount||0);
            const focused = document.activeElement?.dataset;
            const focusedId = focused?.editCartKey ?? focused?.quantityId;
            items = items.map((item, index) => ({...item, ...quote.items[index]}));
            localStorage.setItem('warbun_cart', JSON.stringify(items)); window.dispatchEvent(new Event('warbun:cartchange'));
            render(focusedId ? { id: focusedId, edit: Boolean(focused?.editCartKey) } : null);
            for (const [id, value] of [['cartTotal',quote.subtotal],['shippingTotal',quote.shipping],['orderTotal',quote.total]]) document.getElementById(id).textContent = currency(value);
            errors.textContent = quote.errors.join(' '); status.textContent = quote.errors.length ? '' : text.ready; canSubmit(quote.errors.length === 0);
        } catch (error) {
            if (error.name === 'AbortError') return;
            status.textContent = ''; errors.textContent = error.message || text.error; retry.hidden = false;
        } finally {
            finishLoading();
        }
    }
    form.querySelectorAll('[name=payment_choice]').forEach(radio=>radio.addEventListener('change',()=>{form.payment_method.value=radio.value;form.payment_channel.value=radio.dataset.channel;form.payment_method.dispatchEvent(new Event('change',{bubbles:true}));}));
    retry.addEventListener('click', check);
    form.delivery_type.addEventListener('change', () => {fulfillment(); check();});
    form.payment_method.addEventListener('change', () => {fulfillment(); check();});
    form.addEventListener('change', event => {
        if (event.target.matches('[name]')) resetCheckoutKey();
    });
    guestAction?.addEventListener('click', event => {if (!ready) event.preventDefault();});
    form.addEventListener('submit', event => {
        if (!ready || !items.length || !addressReady() || form.address_id.dataset.busy === 'true') {event.preventDefault(); return;}
        form.querySelectorAll('[data-cart]').forEach(input => input.remove());
        const hidden = (name, value) => {const input = element('input',''); input.type='hidden'; input.name=name; input.value=value; input.dataset.cart='true'; form.append(input);};
        try {
            hidden('request_key', checkoutKey());
        } catch {
            event.preventDefault();
            errors.textContent = text.saveFailed;
            return;
        }
        hidden('items_json', JSON.stringify(orderItems()));
        canSubmit(false); if (submit) submit.textContent = text.placing;
    });
    window.addEventListener('warbun:cart-edited', () => { items = read(); render(); check(); });
    window.addEventListener('storage', event => {if (event.key === 'warbun_cart' || event.key === null) {items = read(); render(); check();}});
    window.addEventListener('addressbook:change', () => {canSubmit(false); saveDraft(); check();});
    const initialChannel=[...form.querySelectorAll('[name=payment_choice]')].find(r=>r.value===form.payment_method.value);if(initialChannel){initialChannel.checked=true;form.payment_channel.value=initialChannel.dataset.channel;}
    fulfillment(); render(); check(); saveDraft();
}
