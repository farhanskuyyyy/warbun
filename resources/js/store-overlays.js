import { mountOptions } from './option-picker';
import { productThumbnail, setProductThumbnailImage } from './product-thumbnail';
import { pickerSkeleton, showSkeleton } from './loading-skeleton';

const configNode = document.getElementById('store-overlay-config');
if (configNode) {
    const cfg = JSON.parse(configNode.textContent);
    const cart = window.WarbunCart;
    const dialog = document.getElementById('store-overlay');
    const body = dialog.querySelector('[data-store-body]');
    const footer = dialog.querySelector('footer');
    const title = dialog.querySelector('h2');
    const dock = document.querySelector('[data-store-dock]');
    const node = (tag, text, cls = '') => { const e = document.createElement(tag); e.textContent = text; e.className = cls; return e; };
    const button = (text, fn, cls = 'button-secondary') => { const b = node('button', text, cls); b.type = 'button'; b.addEventListener('click', fn); return b; };
    const shopPath = new URL(cfg.shopUrl).pathname.replace(/\/$/, '');
    const pickerHash = '#add-menu';
    let mode = '';
    let controller;
    let cartImagesController;
    let activeProduct;
    let refreshPicker;
    let pendingHistory = false;
    let closingFromHistory = false;
    let focusAfterHistory = null;
    let queuedOpen = null;
    let generation = 0;

    function productIdFromPage() {
        const url = new URL(location.href);
        const id = url.searchParams.get('product');
        return url.hash === pickerHash && /^[1-9]\d*$/.test(id ?? '') ? id : null;
    }

    function pickerPage(id) {
        const url = new URL(location.href);
        url.searchParams.set('product', id);
        url.hash = pickerHash;
        return url;
    }

    function open(name, url = location.href, fromHistory = false) {
        title.textContent = name;
        if (pendingHistory) {
            queuedOpen = { name, url, fromHistory };
            return;
        }
        if (!dialog.open) {
            if (!fromHistory) history.pushState({ ...history.state, warbunOverlay: true }, '', url);
            dialog.showModal();
        }
    }
    function updateDock() {
        const items = cart.read();
        dock.hidden = !items.length || location.pathname === new URL(cfg.cartUrl).pathname;
        document.querySelector('[data-dock-count]').textContent = items.reduce((n, i) => n + i.quantity, 0) + ' · ' + cfg.cart;
        document.querySelector('[data-dock-total]').textContent = cart.currency(items.reduce((n, i) => n + i.quantity * i.price, 0));
    }

    async function refreshCartImages(thumbnails) {
        cartImagesController?.abort();
        if (!thumbnails.length) return;

        cartImagesController = new AbortController();
        const { signal } = cartImagesController;
        const url = new URL(cfg.cartImagesUrl);
        const ids = new Set(thumbnails.map(({ id }) => id));
        ids.forEach(id => url.searchParams.append('products[]', id));
        try {
            const response = await fetch(url, { headers: { Accept: 'application/json' }, signal });
            if (!response.ok) return;
            const images = await response.json();
            if (signal.aborted) return;
            for (const { id, thumbnail } of thumbnails) setProductThumbnailImage(thumbnail, images[id]);
        } catch {
            // The cart remains usable with the saved image or placeholder.
        }
    }

    function renderCart(focus) {
        mode = 'cart';
        dialog.dataset.mode = mode;
        body.replaceChildren();
        footer.replaceChildren();
        const items = cart.read();
        const thumbnails = [];
        if (!items.length) body.append(node('p', cfg.empty));

        for (const item of items) {
            const row = node('article', '', 'overlay-cart-row');
            const key = cart.lineKey(item);
            row.dataset.cartItem = key;
            const lineTotal = node('strong', cart.currency(item.price * item.quantity));
            const details = node('div', '');
            details.append(node('h3', item.name));
            for (const label of cart.configurationText(item)) details.append(node('p', label, 'cart-configuration'));
            const thumbnail = productThumbnail(item.image);
            thumbnails.push({ id: item.id, thumbnail });
            const summary = node('div', '', 'product-with-thumbnail');
            summary.append(thumbnail, details);
            row.append(summary, lineTotal);
            const controls = node('div', '', 'quantity-controls');
            const maximum = () => cart.maximum(item, cart.read());
            const input = document.createElement('input');
            input.type = 'number';
            input.min = '1';
            input.max = String(maximum());
            input.value = item.quantity;
            input.setAttribute('aria-label', cfg.quantity + ' ' + item.name);
            input.dataset.cartControl = 'quantity';

            function set(quantity) {
                const next = cart.read();
                const found = next.find(line => cart.lineKey(line) === key);
                if (!found) return;

                found.quantity = Math.max(1, Math.min(maximum(), quantity));
                if (found.quantity !== item.quantity && cart.write(next)) {
                    item.quantity = found.quantity;
                    input.max = String(maximum());
                    lineTotal.textContent = cart.currency(item.price * item.quantity);
                    for (const other of body.querySelectorAll('[data-cart-item]')) {
                        const line = next.find(value => cart.lineKey(value) === other.dataset.cartItem);
                        other.querySelector('input').max = cart.maximum(line, next);
                        other.querySelector('[data-cart-control="increase"]').disabled = line.quantity >= cart.maximum(line, next);
                    }
                    footer.querySelector('[data-cart-subtotal]').textContent = cart.currency(next.reduce((sum, line) => sum + line.price * line.quantity, 0));
                    const focus = document.activeElement;
                    minus.disabled = item.quantity <= 1;
                    plus.disabled = item.quantity >= maximum();
                    if ((focus === minus && minus.disabled) || (focus === plus && plus.disabled)) input.focus();
                }
                input.value = item.quantity;
            }
            input.addEventListener('change', () => {
                if (input.checkValidity() && input.value !== '') set(input.valueAsNumber);
                else input.value = item.quantity;
            });

            const minus = button('−', () => set(item.quantity - 1));
            minus.disabled = item.quantity <= 1;
            minus.dataset.cartControl = 'decrease';
            minus.setAttribute('aria-label', cfg.decrease + ' ' + item.name);
            const plus = button('+', () => set(item.quantity + 1));
            plus.disabled = item.quantity >= maximum();
            plus.dataset.cartControl = 'increase';
            plus.setAttribute('aria-label', cfg.increase + ' ' + item.name);
            controls.append(minus, input, plus);

            const remove = button(cfg.remove, () => {
                const next = cart.read().filter(line => cart.lineKey(line) !== key);
                if (!cart.write(next)) return;
                const index = items.indexOf(item);
                const neighbor = next[index] ?? next[index - 1];
                renderCart({ id: neighbor && cart.lineKey(neighbor), action: 'remove' });
                cart.notify(cfg.removed);
            });
            remove.dataset.cartControl = 'remove';
            remove.setAttribute('aria-label', cfg.remove + ' ' + item.name);
            const actions = node('div', '', 'cart-line-actions');
            const edit = button(cfg.edit, () => picker(String(item.id), { editItem: item, returnToCart: true }));
            edit.dataset.cartControl = 'edit';
            actions.append(edit, remove);
            const rowControls = node('div', '', 'overlay-cart-controls');
            rowControls.append(controls, actions);
            row.append(rowControls);
            body.append(row);
        }

        if (items.length) {
            const total = node('strong', cart.currency(items.reduce((sum, item) => sum + item.price * item.quantity, 0)));
            total.dataset.cartSubtotal = '';
            const link = node('a', cfg.checkout, 'button-primary');
            link.href = cfg.cartUrl;
            link.dataset.checkoutNav = 'true';
            footer.append(total, link);
        }
        open(cfg.cart);
        refreshCartImages(thumbnails);

        if (focus) {
            const row = Array.from(body.querySelectorAll('[data-cart-item]')).find(row => row.dataset.cartItem === focus.id);
            const control = row?.querySelector(`[data-cart-control="${focus.action}"]:not(:disabled)`);
            (control ?? row?.querySelector('input') ?? dialog.querySelector('[data-store-close]')).focus();
        }
    }

    async function picker(id, { trigger, fromHistory = false, editItem, previous, returnToCart = false } = {}) {
        mode = 'product';
        dialog.dataset.mode = mode;
        activeProduct = id;
        refreshPicker = null;
        controller?.abort();
        controller = new AbortController();
        const signal = controller.signal;
        cart.dismissNotice(true);

        const loading = node('p', cfg.loading, 'picker-loading');
        loading.setAttribute('role', 'status');
        body.replaceChildren(loading);
        footer.replaceChildren();
        open(cfg.productDetails, pickerPage(id), fromHistory || Boolean(editItem && !returnToCart));
        const finishLoading = showSkeleton(body, pickerSkeleton, { signal });

        try {
            const response = await fetch(`${shopPath}/${id}`, { headers: { Accept: 'application/json' }, signal });
            if (!response.ok) throw new Error();
            const product = await response.json();
            if (signal.aborted) return;

            title.textContent = product.name;
            body.replaceChildren();
            const productInfo = node('div', '', 'picker-product');
            const artwork = node('div', '', 'picker-artwork');
            if (product.image) {
                const img = document.createElement('img');
                img.src = product.image;
                img.alt = '';
                artwork.append(img);
            } else {
                artwork.append(document.getElementById('store-product-placeholder').content.cloneNode(true));
            }

            const info = node('div', '', 'picker-info');
            if (product.category) info.append(node('p', product.category, 'picker-muted'));
            const price = node('strong', '', 'picker-price');
            const availability = node('p', '', 'picker-muted');
            info.append(price, availability);
            productInfo.append(artwork, info);
            body.append(productInfo);
            if (product.description) body.append(node('p', product.description, 'picker-description'));

            const selection = mountOptions({ product, existing: editItem ?? previous, body, cfg, cart, refresh: () => refreshPicker() });
            const inCart = node('p', '', 'picker-in-cart');
            body.append(inCart);

            const quantity = document.createElement('input');
            quantity.type = 'number';
            quantity.min = '1';
            quantity.step = '1';
            quantity.inputMode = 'numeric';
            quantity.required = true;
            quantity.value = editItem?.quantity ?? previous?.quantity ?? 1;
            quantity.setAttribute('aria-label', cfg.quantity);

            const minus = button('−', () => selectQuantity(quantity.valueAsNumber - 1));
            const plus = button('+', () => selectQuantity(quantity.valueAsNumber + 1));
            minus.setAttribute('aria-label', cfg.decrease);
            plus.setAttribute('aria-label', cfg.increase);

            const controls = node('div', '', 'quantity-controls picker-quantity');
            controls.append(minus, quantity, plus);
            const amount = node('strong', '');
            amount.dataset.pickerTotal = '';
            amount.setAttribute('aria-live', 'polite');
            const total = node('div', '', 'picker-subtotal');
            total.append(node('span', cfg.subtotal), amount);
            const summary = node('div', '', 'picker-summary');
            summary.append(controls, total);

            const add = button(editItem ? cfg.save : cfg.add, () => {
                if (!quantity.reportValidity()) return;
                const selected = selection().product;
                if (editItem) {
                    if (!cart.replace(editItem, selected, quantity.valueAsNumber)) return;
                    window.dispatchEvent(new CustomEvent('warbun:cart-edited', { detail: cart.lineKey(selected) }));
                    if (returnToCart) renderCart({ id: cart.lineKey(selected), action: 'edit' });
                    else {
                        dialog.close();
                        Array.from(document.querySelectorAll('[data-edit-cart-key]'))
                            .find(button => button.dataset.editCartKey === cart.lineKey(selected))?.focus();
                    }
                    cart.notify(cfg.saved);
                    return;
                }
                cart.add([{ product: selected, quantity: quantity.valueAsNumber }], () => {
                    dialog.close();
                    const card = trigger?.closest('[data-catalog-card]');
                    const focus = card?.querySelector('[data-catalog-quantity]:not([hidden]) [data-quantity-step="-1"]') ?? trigger;
                    const nextFocus = focus?.isConnected ? focus : document.getElementById('catalog-status');
                    if (history.state?.warbunOverlay) focusAfterHistory = nextFocus;
                    nextFocus?.focus({ preventScroll: true });
                });
            }, 'button-primary');
            add.dataset.addSelection = '';

            function updateSubtotal() {
                const available = Number(quantity.max);
                const choice = selection();
                const valid = available > 0 && quantity.checkValidity();
                minus.disabled = !valid || quantity.valueAsNumber <= 1;
                plus.disabled = !valid || quantity.valueAsNumber >= available;
                add.disabled = !valid || !choice.valid;
                const focused = document.activeElement;
                if ((focused === minus && minus.disabled) || (focused === plus && plus.disabled)) {
                    quantity.focus({ preventScroll: true });
                }
                amount.textContent = cart.currency(valid && choice.valid ? choice.product.priceMinor * quantity.valueAsNumber / 100 : 0);
            }

            function selectQuantity(value) {
                const available = Number(quantity.max);
                quantity.value = available > 0 ? Math.min(available, Math.max(1, value || 1)) : '';
                updateSubtotal();
            }

            refreshPicker = () => {
                const items = cart.read();
                const current = cart.quantityFor(items, product.id);
                const choice = selection();
                const remaining = choice.selected ? cart.remaining(choice.product, items, editItem && cart.lineKey(editItem)) : 0;
                price.textContent = choice.selected ? cart.currency(choice.product.priceMinor / 100)
                    + (choice.product.unit ? ' / ' + choice.product.unit : '') : '';
                availability.textContent = !choice.selected ? cfg.choose : remaining > 0 ? cfg.available.replace(':count', remaining)
                    : choice.product.stock > 0 ? cfg.limit : cfg.unavailable;
                inCart.textContent = current ? cfg.inCart.replace(':count', current) : '';
                quantity.max = remaining;
                quantity.disabled = remaining === 0;
                selectQuantity(quantity.valueAsNumber);
            };

            quantity.addEventListener('input', updateSubtotal);
            quantity.addEventListener('change', () => selectQuantity(quantity.valueAsNumber));
            footer.append(summary, add);
            refreshPicker();
        } catch (error) {
            if (error.name !== 'AbortError') {
                const failure = node('p', cfg.error, 'picker-loading');
                failure.setAttribute('role', 'alert');
                body.replaceChildren(failure, button(cfg.retry, () => picker(id, { trigger, fromHistory: true, editItem, previous, returnToCart })));
            }
        } finally {
            finishLoading();
        }
    }
    document.addEventListener('click', event => {
        const receipt=event.target.closest('[data-order-receipt]');
        if(receipt){mode='receipt'; dialog.dataset.mode=mode;body.replaceChildren(document.getElementById('order-receipt-'+receipt.dataset.orderReceipt).content.cloneNode(true));footer.replaceChildren();open(receipt.textContent);return;}
        const edit = event.target.closest('[data-edit-cart-key]');
        if (edit) {
            const item = cart.read().find(line => cart.lineKey(line) === edit.dataset.editCartKey);
            if (item) picker(String(item.id), { trigger: edit, editItem: item });
            return;
        }
        const reorder = event.target.closest('[data-reorder]');
        if (reorder) {
            mode = 'reorder';
            dialog.dataset.mode = mode;
            const current = ++generation;
            body.replaceChildren(node('p', cfg.review));
            footer.replaceChildren();
            open(reorder.textContent);
            const lines = JSON.parse(reorder.dataset.reorder);
            Promise.all(lines.map(async line => {
                const row = node('p', line.name);
                body.append(row);
                try {
                    const response = await fetch(cfg.shopUrl + '/' + line.id, { headers: { Accept: 'application/json' } });
                    if (!response.ok) throw new Error();
                    const product = await response.json();
                    if (product.optionGroups?.length || line.choices?.length || line.note) {
                        row.append(' ', button(cfg.choose, () => picker(String(line.id), { trigger: reorder, previous: line })));
                        return null;
                    }
                    const qty = document.createElement('input');
                    qty.type = 'number';
                    qty.min = '0';
                    qty.max = product.stock;
                    qty.value = Math.min(line.quantity, product.stock);
                    qty.setAttribute('aria-label', cfg.quantity + ' ' + product.name);
                    row.textContent = product.name + ' · ' + cart.currency(product.price)
                        + (Number(line.price) !== Number(product.price) ? ' · ' + cfg.changed : '');
                    row.append(qty);
                    return { product, qty };
                } catch {
                    row.textContent = line.name + ' · ' + cfg.unavailable;
                    return null;
                }
            })).then(results => {
                const approved = results.filter(Boolean);
                if (current !== generation || mode !== 'reorder' || !approved.length) return;
                footer.append(button(cfg.add, () => {
                    if (cart.add(approved.map(({ product, qty }) => ({ product, quantity: qty.value })))) renderCart({});
                }, 'button-primary'));
            });
            return;
        }
        const link = event.target.closest('a[href]');
        if (event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        if (event.target.closest('[data-open-cart]') || (link && !link.dataset.checkoutNav && link.href === cfg.cartUrl && location.pathname !== new URL(cfg.cartUrl).pathname)) {
            event.preventDefault();
            cart.dismissNotice();
            cart.dismissNotice(true);
            renderCart();
            return;
        }
        const addProduct = event.target.closest('button[data-open-product]:not(:disabled)');
        const target = link && new URL(link.href);
        const productPath = target?.origin === location.origin && target.pathname.startsWith(shopPath + '/')
            ? target.pathname.slice(shopPath.length + 1) : '';
        const id = addProduct ? String(JSON.parse(addProduct.dataset.product).id) : productPath;
        if (/^[1-9]\d*$/.test(id)) {
            event.preventDefault();
            picker(id, { trigger: addProduct ?? link });
        }
    });
    dialog.querySelector('[data-store-close]').onclick = () => dialog.close();
    dialog.addEventListener('close', () => {
        // Back and Forward can reopen the picker before the previous close event fires.
        if (dialog.open) {
            closingFromHistory = false;
            return;
        }
        mode = '';
        delete dialog.dataset.mode;
        activeProduct = null;
        refreshPicker = null;
        cart.dismissNotice(true);
        generation++;
        controller?.abort();
        cartImagesController?.abort();
        if (closingFromHistory) {
            closingFromHistory = false;
        } else if (history.state?.warbunOverlay) {
            pendingHistory = true;
            history.back();
            return;
        } else if (productIdFromPage()) {
            const url = new URL(location.href);
            url.searchParams.delete('product');
            url.hash = '';
            history.replaceState(history.state, '', url);
        }
        window.dispatchEvent(new Event('warbun:overlayclosed'));
    });
    window.addEventListener('popstate', () => {
        if (pendingHistory) {
            pendingHistory = false;
            const target = focusAfterHistory;
            focusAfterHistory = null;
            if (queuedOpen) {
                const { name, url, fromHistory } = queuedOpen;
                queuedOpen = null;
                open(name, url, fromHistory);
                return;
            }
            // Fragment history can move focus again after closing the picker.
            if (target) requestAnimationFrame(() => {
                if (!dialog.open && target.isConnected && document.activeElement !== target) target.focus();
            });
            window.dispatchEvent(new Event('warbun:overlayclosed'));
        }
        const id = productIdFromPage();
        if (id) {
            if (!dialog.open || activeProduct !== id) picker(id, { fromHistory: true });
        } else if (dialog.open) {
            closingFromHistory = true;
            dialog.close();
        }
    });
    dialog.addEventListener('click', event => { const b = dialog.getBoundingClientRect(); if (event.target === dialog && (event.clientX < b.left || event.clientX > b.right || event.clientY < b.top || event.clientY > b.bottom)) dialog.close(); });
    window.addEventListener('warbun:cartchange', updateDock);
    window.addEventListener('pageshow', updateDock);
    window.addEventListener('storage', event => {
        if (event.key !== 'warbun_cart' && event.key !== null) return;
        updateDock();
        if (mode === 'product') refreshPicker?.();
        if (dialog.open && mode === 'cart') {
            const active = document.activeElement;
            const row = active?.closest('[data-cart-item]');
            renderCart(row ? { id: row.dataset.cartItem, action: active.dataset.cartControl } : undefined);
        }
    });
    updateDock();
    const initialProduct = productIdFromPage();
    if (initialProduct) picker(initialProduct, { fromHistory: true });
}
