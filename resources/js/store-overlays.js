const configNode = document.getElementById('store-overlay-config');
if (configNode) {
    const cfg = JSON.parse(configNode.textContent);
    const cart = window.WarbunCart;
    const dialog = document.getElementById('store-overlay');
    const body = dialog.querySelector('[data-store-body]');
    const footer = dialog.querySelector('footer');
    const title = dialog.querySelector('h2');
    const notice = dialog.querySelector('[data-cart-dialog-notice]');
    const dock = document.querySelector('[data-store-dock]');
    const node = (tag, text, cls = '') => { const e = document.createElement(tag); e.textContent = text; e.className = cls; return e; };
    const button = (text, fn, cls = 'button-secondary') => { const b = node('button', text, cls); b.type = 'button'; b.addEventListener('click', fn); return b; };
    let mode = '', controller, pendingHistory=false, queuedOpen=null, generation=0;
    function open(name) { title.textContent = name; if(pendingHistory){queuedOpen=name;return;} if (!dialog.open) { history.pushState({...history.state,warbunOverlay:true},'',location.href); dialog.showModal(); } }
    function updateDock() {
        const items = cart.read();
        dock.hidden = !items.length || location.pathname === new URL(cfg.cartUrl).pathname;
        document.querySelector('[data-dock-count]').textContent = items.reduce((n, i) => n + i.quantity, 0) + ' · ' + cfg.cart;
        document.querySelector('[data-dock-total]').textContent = cart.currency(items.reduce((n, i) => n + i.quantity * i.price, 0));
    }
    function renderCart(focus) {
        mode = 'cart';
        body.replaceChildren();
        footer.replaceChildren();
        const items = cart.read();
        if (!items.length) body.append(node('p', cfg.empty));

        for (const item of items) {
            const row = node('article', '', 'overlay-cart-row');
            row.dataset.cartItem = item.id;
            const lineTotal = node('strong', cart.currency(item.price * item.quantity));
            row.append(node('h3', item.name), lineTotal);
            const controls = node('div', '', 'quantity-controls');
            const maximum = () => Math.min(100000, Math.max(item.quantity, Number(item.stock ?? 100000)));
            const input = document.createElement('input');
            input.type = 'number';
            input.min = '1';
            input.max = String(maximum());
            input.value = item.quantity;
            input.setAttribute('aria-label', cfg.quantity + ' ' + item.name);
            input.dataset.cartControl = 'quantity';

            function set(quantity) {
                const next = cart.read();
                const found = next.find(line => line.id === item.id);
                if (!found) return;

                found.quantity = Math.max(1, Math.min(maximum(), quantity));
                if (found.quantity !== item.quantity && cart.write(next)) {
                    item.quantity = found.quantity;
                    input.max = String(maximum());
                    lineTotal.textContent = cart.currency(item.price * item.quantity);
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
                const next = cart.read().filter(line => line.id !== item.id);
                if (!cart.write(next)) return;
                const index = items.indexOf(item);
                const neighbor = next[index] ?? next[index - 1];
                renderCart({ id: neighbor?.id, action: 'remove' });
                cart.notify(cfg.removed);
            });
            remove.dataset.cartControl = 'remove';
            remove.setAttribute('aria-label', cfg.remove + ' ' + item.name);
            row.append(controls, remove);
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

        if (focus) {
            const row = body.querySelector(`[data-cart-item="${focus.id}"]`);
            const control = row?.querySelector(`[data-cart-control="${focus.action}"]:not(:disabled)`);
            (control ?? row?.querySelector('input') ?? dialog.querySelector('[data-store-close]')).focus();
        }
    }

    async function picker(url) {
        mode = 'product';
        controller?.abort();
        controller = new AbortController();
        const signal = controller.signal;
        notice.textContent = '';
        const loading = node('p', cfg.loading);
        loading.setAttribute('role', 'status');
        body.replaceChildren(loading);
        footer.replaceChildren();
        open(cfg.quantity);

        try {
            const response = await fetch(url, { headers: { Accept: 'application/json' }, signal });
            if (!response.ok) throw new Error();
            const product = await response.json();
            if (signal.aborted) return;

            title.textContent = product.name;
            body.replaceChildren();
            if (product.image) {
                const img = document.createElement('img');
                img.src = product.image;
                img.alt = product.name;
                body.append(img);
            }
            if (product.description) body.append(node('p', product.description));
            body.append(node('strong', cart.currency(product.price)));

            if (product.stock <= 0) {
                body.append(node('p', cfg.unavailable, 'checkout-help'));
                return;
            }

            const label = node('label', cfg.quantity);
            const quantity = document.createElement('input');
            quantity.type = 'number';
            quantity.min = '1';
            quantity.max = String(cart.remaining(product));
            quantity.required = true;
            quantity.value = '1';
            quantity.disabled = quantity.max === '0';
            label.append(quantity);
            body.append(label);
            const hint = node('p', '', 'checkout-help');
            hint.dataset.productQuantity = product.id;
            const inCart = cart.read().find(item => item.id === Number(product.id));
            if (inCart) hint.textContent = cfg.inCart.replace(':count', inCart.quantity);
            body.append(hint);

            const add = button(cfg.add, () => {
                const available = cart.remaining(product);
                quantity.max = String(available);
                if (available === 0) {
                    quantity.disabled = true;
                    add.disabled = true;
                    cart.notify(cfg.limit, 'warning');
                    dialog.querySelector('[data-store-close]').focus();
                    return;
                }
                if (quantity.reportValidity() && cart.add([{ product, quantity: quantity.valueAsNumber }])) {
                    renderCart({ id: product.id, action: 'quantity' });
                }
            }, 'button-primary');
            add.disabled = quantity.disabled;
            footer.append(add);
            if (add.disabled) cart.notify(cfg.limit, 'warning');
        } catch (error) {
            if (error.name !== 'AbortError') {
                body.replaceChildren(node('p', cfg.error), button(cfg.retry, () => picker(url)));
            }
        }
    }
    document.addEventListener('click', event => {
        const receipt=event.target.closest('[data-order-receipt]');
        if(receipt){mode='receipt';body.replaceChildren(document.getElementById('order-receipt-'+receipt.dataset.orderReceipt).content.cloneNode(true));footer.replaceChildren();open(receipt.textContent);return;}
        const reorder=event.target.closest('[data-reorder]');
        if(reorder){
            mode='reorder';const currentGeneration=++generation;body.replaceChildren();footer.replaceChildren();open(reorder.textContent);
            body.append(node('p',cfg.review));const lines=JSON.parse(reorder.dataset.reorder), approved=[];
            Promise.all(lines.map(async line=>{const p=node('p',line.name);body.append(p);try{const response=await fetch(cfg.shopUrl+'/'+line.id,{headers:{Accept:'application/json'}});if(!response.ok)throw Error();const product=await response.json();const qty=document.createElement('input');qty.type='number';qty.min='0';qty.max=product.stock;qty.value=Math.min(line.quantity,product.stock);qty.setAttribute('aria-label',cfg.quantity+' '+product.name);p.textContent=product.name+' · '+cart.currency(product.price)+(Number(line.price)!==Number(product.price)?' · '+cfg.changed:'');p.append(qty);approved.push({product,qty});}catch{p.textContent=line.name+' · '+cfg.unavailable;}})).then(()=>{if(currentGeneration!==generation||mode!=='reorder')return;footer.append(button(cfg.add,()=>{if (cart.add(approved.map(({product, qty}) => ({product, quantity: qty.value})))) renderCart({});},'button-primary'));});return;
        }
        const link = event.target.closest('a[href]');
        if (event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        if (event.target.closest('[data-open-cart]') || (link && !link.dataset.checkoutNav && link.href === cfg.cartUrl && location.pathname !== new URL(cfg.cartUrl).pathname)) { event.preventDefault(); notice.textContent = ''; renderCart(); return; }
        if (link && new URL(link.href).origin === location.origin && /^\/shop\/\d+$/.test(new URL(link.href).pathname)) { event.preventDefault(); picker(link.href); }
    });
    dialog.querySelector('[data-store-close]').onclick = () => dialog.close();
    dialog.addEventListener('close', () => { mode = ''; notice.textContent = ''; generation++; controller?.abort(); if(history.state?.warbunOverlay){pendingHistory=true;history.back();} });
    window.addEventListener('popstate',()=>{if(pendingHistory){pendingHistory=false;if(queuedOpen){const name=queuedOpen;queuedOpen=null;open(name);}return;}if(dialog.open)dialog.close();});
    dialog.addEventListener('click', event => { const b = dialog.getBoundingClientRect(); if (event.target === dialog && (event.clientX < b.left || event.clientX > b.right || event.clientY < b.top || event.clientY > b.bottom)) dialog.close(); });
    window.addEventListener('warbun:cartchange', updateDock);
    window.addEventListener('pageshow', updateDock);
    window.addEventListener('storage', event => {
        if (event.key !== 'warbun_cart' && event.key !== null) return;
        updateDock();
        if (dialog.open && mode === 'cart') {
            const active = document.activeElement;
            const row = active?.closest('[data-cart-item]');
            renderCart(row ? { id: row.dataset.cartItem, action: active.dataset.cartControl } : undefined);
        }
    });
    updateDock();
}
