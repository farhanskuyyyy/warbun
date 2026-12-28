import { newRequestKey } from './request-key';
import { productThumbnail, setProductThumbnailImage } from './product-thumbnail';

const configElement = document.getElementById('pos-config');
if (configElement) {
    const config = JSON.parse(configElement.textContent);
    const labels = config.text;
    const field = id => document.getElementById(id);
    const checkout = field('pos-checkout-dialog');
    const checkoutButton = document.querySelector('[data-pos-checkout-open]');
    const money = value => new Intl.NumberFormat(config.locale, {style: 'currency', currency: 'IDR', maximumFractionDigits: 2}).format(value);
    const cart = [];
    let requestKey = newRequestKey();
    let loading = false;
    let pendingScans = 0;
    let scanQueue = Promise.resolve();
    let productsController;
    let deliveryController; let deliveryReady=true;
    let searchTimer;
    let selectedCategory = '';
    let selectedShelf = '';
    let productsPage = 1;
    let dialogProduct;
    const customers = new Map(config.customers.map(customer => [String(customer.id), customer]));
    const isDelivery = () => field('saleForm').querySelector('[name="fulfillment_type"]:checked').value === 'delivery';
    const paymentMethod = () => field('paymentMethod').querySelector('input:checked').value;
    let savingCustomer = false;

    function text(tag, value, classes = '') {
        const element = document.createElement(tag);
        element.textContent = value;
        element.className = classes;
        return element;
    }

    function scanStatus(message, error = false) {
        field('scanState').textContent = message;
        field('scanState').classList.toggle('is-error', error);
    }

    function add(product) {
        if (loading || !config.activeShift) { scanStatus(labels.shift, true); return false; }
        const existing = cart.find(item => item.product_id === product.id);
        if ((existing?.quantity || 0) >= product.current_stock) { scanStatus(labels.stockLimit + ' ' + product.name, true); return false; }
        if (!existing && cart.length >= 100) { scanStatus(labels.tooMany, true); return false; }
        if (existing) {
            Object.assign(existing, {name: product.name, image: product.image, max: product.current_stock, unit_price: product.selling_price, quantity: existing.quantity + 1});
        } else {
            cart.push({product_id: product.id, name: product.name, image: product.image, quantity: 1, unit_price: product.selling_price, max: product.current_stock});
        }
        requestKey = newRequestKey();
        render();
        scanStatus(labels.added + ': ' + product.name);
        return true;
    }

    function amounts() {
        const subtotal = cart.reduce((sum, item) => sum + Math.round(Number(item.unit_price) * 100) * item.quantity, 0);
        const discount = Math.round(Number(field('discount')?.value || 0) * 100);
        const shipping = isDelivery() ? Math.round(Number(config.shippingCost) * 100) : 0;
        const paid = Math.round(Number(field('paidAmount').value || 0) * 100);
        return { subtotal, discount, total: subtotal - discount + shipping, paid };
    }

    function syncProductActions() {
        for (const button of field('productList').querySelectorAll('[data-pos-quick-add]')) {
            const quantity = cart.find(item => item.product_id === Number(button.dataset.posQuickAdd))?.quantity || 0;
            button.querySelector('[data-pos-in-cart]').textContent = quantity ? labels.inCart.replace(':count', quantity) : '';
            button.disabled = loading || !config.activeShift || quantity >= Number(button.dataset.stock);
        }
    }

    function render() {
        const list = field('cartItems');
        const focusedControl = list.contains(document.activeElement) ? document.activeElement : null;
        const focusedProduct = focusedControl?.closest('[data-product-id]')?.dataset.productId;
        list.replaceChildren();
        if (!cart.length) list.append(text('p', labels.emptyCart, 'pos-empty-cart'));
        for (const [index, item] of cart.entries()) {
            const row = text('div', '', 'pos-cart-item');
            row.dataset.productId = item.product_id;
            const summary = text('div', '', 'product-with-thumbnail');
            const details = text('div', '');
            details.append(text('strong', item.name, 'block'), text('span', money(item.unit_price), 'block text-sm'));
            summary.append(productThumbnail(item.image), details);
            row.append(summary);
            const actions = text('div', '', 'pos-line-actions');
            const controls = text('div', '', 'pos-stepper');
            const quantity = text('span', item.quantity);
            quantity.dataset.posQuantity = '';
            for (const delta of [-1, 1]) {
                const action = delta === 1 ? 'increase' : 'decrease';
                const button = text('button', delta === 1 ? '+' : '−');
                button.type = 'button';
                button.dataset.posAction = action;
                button.disabled = loading || item.quantity + delta < 1 || item.quantity + delta > item.max;
                button.setAttribute('aria-label', labels[action] + ' ' + item.name);
                button.addEventListener('click', () => {
                    if (loading) return;
                    if (item.quantity + delta <= 0 || item.quantity + delta > item.max) return;
                    item.quantity += delta;
                    requestKey = newRequestKey();
                    render();
                });
                controls.append(button);
                if (delta === -1) controls.append(quantity);
            }
            const remove = text('button', labels.remove, 'pos-remove-line');
            remove.type = 'button';
            remove.disabled = loading;
            remove.dataset.posAction = 'remove';
            remove.setAttribute('aria-label', labels.remove + ' ' + item.name);
            remove.addEventListener('click', () => {
                if (loading) return;
                cart.splice(index, 1);
                requestKey = newRequestKey();
                render();
            });
            actions.append(controls, remove);
            const lineTotal = Math.round(Number(item.unit_price) * 100) * item.quantity;
            row.append(actions, text('strong', money(lineTotal / 100), 'pos-line-total'));
            list.append(row);
        }
        if (focusedProduct) {
            const row = [...list.children].find(element => element.dataset.productId === focusedProduct);
            const target = row?.querySelector(`[data-pos-action="${focusedControl.dataset.posAction}"]:enabled`)
                || row?.querySelector('button:enabled') || list.querySelector('button:enabled');
            (target || document.querySelector('#pos-cart-dialog[open] [data-pos-cart-close]') || field('productSearch')).focus({preventScroll: true});
        }
        const { subtotal, discount, total, paid } = amounts();
        const customer = customers.get(field('customerId').value);
        const debt = paymentMethod() === 'debt';
        const remaining = Math.max(0, total - paid);
        const deliveryPending = isDelivery() && (!deliveryReady || !field('shippingAddressId').value || field('shippingAddressId').dataset.busy === 'true');
        let issue = '';
        if (cart.length && !deliveryPending) {
            if (discount > subtotal) issue = labels.discountAboveSubtotal;
            else if (total <= 0) issue = labels.zeroTotal;
            else if (debt && customer?.eligible && paid >= total) issue = labels.depositTooHigh;
            else if (!debt && remaining > 0) issue = labels.shortfall.replace(':amount', money(remaining / 100));
        }
        field('deliveryFields').hidden = !isDelivery();
        field('shippingAddress').required = isDelivery();
        field('customerId').required = isDelivery() || debt;
        field('shippingFee').textContent = deliveryPending ? '…' : money(config.shippingCost);
        field('creditInfo').textContent = debt ? (customer?.eligible ? labels.availableCredit + ': ' + money(customer.available) : labels.notEligible) : '';
        field('creditInfo').classList.toggle('is-error', debt && !customer?.eligible);
        field('chooseCreditCustomer').hidden = !debt || Boolean(customer?.eligible);
        field('paidAmountLabel').textContent = debt ? labels.deposit : labels.paidAmount;
        field('depositHelp').hidden = !debt;
        field('debtPreview').hidden = !debt;
        field('debtPreview').textContent = labels.debtRemaining + ': ' + money(remaining / 100) + (customer?.eligible && remaining > Math.round(Number(customer.available) * 100) ? ' · ' + labels.creditExceeded : '');
        const units = cart.reduce((quantity, item) => quantity + item.quantity, 0);
        const count = (units === 1 ? labels.singleItemCount : labels.itemCount).replace(':count', units);
        if (field('posCartCount').textContent !== count) field('posCartCount').textContent = count;
        field('posDockCount').textContent = '· ' + count;
        field('total').textContent = field('posDockTotal').textContent = deliveryPending ? '…' : money(total / 100);
        field('paymentTotal').textContent = deliveryPending ? '…' : money(total / 100);
        field('paymentHint').textContent = issue;
        field('paymentChange').hidden = debt;
        field('changeTotal').textContent = money(debt || deliveryPending ? 0 : Math.max(0, paid - total) / 100);
        field('exactAmount').hidden = debt;
        field('exactAmount').disabled = loading || !cart.length || deliveryPending || total <= 0 || discount > subtotal;
        field('payBtn').disabled = loading || savingCustomer || pendingScans > 0 || !cart.length || !config.activeShift
            || deliveryPending || Boolean(issue) || (debt && (!customer?.eligible || remaining > Math.round(Number(customer.available) * 100)));
        checkoutButton.disabled = loading || pendingScans > 0 || !cart.length || !config.activeShift || deliveryPending;
        syncProductActions();
        if (field('newCustomerBtn')) field('newCustomerBtn').disabled = loading || savingCustomer;
        field('barcodeInput').disabled = loading || !config.activeShift;
        field('scanBtn').disabled = loading || !config.activeShift;
        document.querySelectorAll('[data-camera-target="barcodeInput"], [data-barcode-focus="barcodeInput"]').forEach(button => { button.disabled = loading || !config.activeShift; });
        field('saleForm').querySelectorAll('input, select').forEach(input => { input.disabled = loading; });
        field('saleForm').querySelectorAll('[data-location-open], [data-location-clear]').forEach(button => { button.disabled = loading || savingCustomer; });
        field('shippingAddressId').disabled = loading || field('shippingAddressId').dataset.busy === 'true' || !isDelivery();
        field('shippingAddressId').required = isDelivery();
        field('saleForm').querySelectorAll('[data-address-add]').forEach(button => { button.disabled = loading || savingCustomer || !field('customerId').value; });
    }

    function showProduct(product) {
        if (loading) return;
        dialogProduct = product;
        field('productDialogTitle').textContent = product.name;
        setProductThumbnailImage(field('productDialogPhoto'), product.image);
        field('productDialogPrice').textContent = money(product.selling_price);
        field('productDialogDescription').textContent = product.description || '';
        for (const [suffix, value] of Object.entries({Sku: product.sku, Barcode: product.barcode, Category: product.category, Stock: product.current_stock + (product.unit ? ' ' + product.unit : ''), Location: product.location || labels.unassigned})) {
            field('productDialog' + suffix).textContent = value || labels.unavailable;
        }
        field('productDialogError').textContent = config.activeShift ? '' : labels.shift;
        field('addProductBtn').disabled = !config.activeShift;
        field('productDialog').showModal();
    }

    field('closeProductBtn').addEventListener('click', () => field('productDialog').close());
    field('addProductBtn').addEventListener('click', () => {
        if (dialogProduct && add(dialogProduct)) field('productDialog').close();
        else field('productDialogError').textContent = field('scanState').textContent;
    });

    async function loadProducts(search = field('productSearch').value, append = false) {
        productsController?.abort();
        const controller = new AbortController();
        productsController = controller;
        field('productState').textContent = labels.loading;
        field('productList').setAttribute('aria-busy', 'true');
        field('moreProductsBtn').disabled = true;
        field('retryProductsBtn').hidden = true;
        if (!append) { productsPage = 1; field('productList').replaceChildren(); field('moreProductsBtn').hidden = true; }
        try {
            const query = new URLSearchParams({search, category_id: selectedCategory, page: append ? productsPage + 1 : 1});
            if (selectedShelf === 'unassigned') query.set('unassigned', '1');
            else if (selectedShelf) query.set('shelf_id', selectedShelf);
            const response = await fetch(config.productsUrl + '?' + query, {signal: controller.signal, headers: {Accept: 'application/json'}});
            if (!response.ok) throw new Error();
            const products = await response.json();
            const list = field('productList');
            if (controller !== productsController) return;
            if (append) productsPage++;
            for (const product of products) {
                const card = text('article', '', 'pos-product-card');
                const button = text('button', '', 'pos-product-details');
                button.type = 'button';
                button.dataset.posProductDetails = '';
                const summary = text('span', '', 'product-with-thumbnail');
                const details = text('span', '');
                details.append(text('strong', product.name), text('span', product.sku, 'pos-product-meta'));
                summary.append(productThumbnail(product.image), details);
                const meta = text('span', '', 'pos-product-meta');
                meta.append(text('span', labels.stock + ': ' + product.current_stock), text('span', labels.viewDetails, 'pos-product-detail-link'));
                button.append(summary, meta);
                button.addEventListener('click', () => showProduct(product));
                const footer = text('div', '', 'pos-product-footer');
                const addButton = text('button', '+ ' + labels.add, 'button-secondary');
                addButton.type = 'button';
                addButton.dataset.posQuickAdd = product.id;
                addButton.dataset.stock = product.current_stock;
                const inCart = text('small', '', 'pos-product-in-cart');
                inCart.dataset.posInCart = '';
                addButton.append(inCart);
                addButton.setAttribute('aria-label', labels.addProduct.replace(':product', product.name));
                addButton.addEventListener('click', () => add(product));
                footer.append(text('strong', money(product.selling_price)), addButton);
                card.append(button, footer);
                list.append(card);
            }
            syncProductActions();
            field('productState').textContent = list.children.length ? '' : labels.empty;
            field('moreProductsBtn').hidden = response.headers.get('X-Has-More') !== '1';
        } catch (error) {
            if (error.name !== 'AbortError' && controller === productsController) {
                field('productState').textContent = labels.error;
                field('retryProductsBtn').hidden = false;
                field('retryProductsBtn').onclick = () => loadProducts(search, append);
            }
        } finally {
            if (controller === productsController) { field('productList').setAttribute('aria-busy', 'false'); field('moreProductsBtn').disabled = false; }
        }
    }

    field('moreProductsBtn').addEventListener('click', () => loadProducts(field('productSearch').value, true));
    document.querySelectorAll('[data-pos-shelf]').forEach(button => button.addEventListener('click', () => {
        clearTimeout(searchTimer);
        selectedShelf = button.dataset.posShelf;
        field('productSearch').value = '';
        selectedCategory = '';
        document.querySelectorAll('[data-pos-category]').forEach(control => control.setAttribute('aria-pressed', String(control.dataset.posCategory === '')));
        document.querySelectorAll('[data-pos-shelf]').forEach(control => control.setAttribute('aria-pressed', String(control === button)));
        loadProducts();
    }));

    document.querySelectorAll('[data-pos-category]').forEach(button => button.addEventListener('click', () => {
        clearTimeout(searchTimer);
        selectedCategory = button.dataset.posCategory;
        document.querySelectorAll('[data-pos-category]').forEach(control => control.setAttribute('aria-pressed', String(control === button)));
        button.scrollIntoView({block: 'nearest', inline: 'nearest'});
        loadProducts();
    }));

    field('barcodeForm').addEventListener('submit', event => {
        event.preventDefault();
        const barcode = field('barcodeInput').value.trim();
        if (!barcode || loading || !config.activeShift) return;
        field('barcodeInput').value = '';
        field('barcodeInput').focus();
        pendingScans++;
        render();
        scanQueue = scanQueue.then(async () => {
            scanStatus(labels.scanning);
            const controller = new AbortController();
            const timeout = setTimeout(() => controller.abort(), 10000);
            try {
                const response = await fetch(config.barcodeUrl + '?barcode=' + encodeURIComponent(barcode), {signal: controller.signal, headers: {Accept: 'application/json'}});
                const data = await response.json();
                if (!response.ok) { scanStatus(data.message || labels.scanFailed, true); return; }
                add(data);
            } catch { scanStatus(labels.scanFailed, true); }
            finally { clearTimeout(timeout); pendingScans--; render(); }
        });
    });

    function reserveReceiptTab() {
        let tab;
        try {
            tab = window.open('about:blank', '_blank');
            if (tab) {
                tab.opener = null;
                tab.document.title = labels.processing;
                if (tab.document.body) tab.document.body.textContent = labels.processing;
            }
            return tab;
        } catch {
            tab?.close();
            return null;
        }
    }

    function finishPrintedSale(receiptTab, receiptUrl, paper) {
        let receiptOpened = false;
        if (receiptTab && !receiptTab.closed) {
            try {
                receiptTab.location.replace(receiptUrl);
                receiptOpened = true;
            } catch {
                receiptTab.close();
            }
        }

        field('lastReceiptLink').href = receiptUrl;
        field('lastReceiptLink').hidden = false;
        checkout.close();
        field('pos-cart-dialog').close();
        cart.length = 0;
        field('saleForm').reset();
        field('posPaymentOptions').open = false;
        field('receiptPaper').value = paper;
        field('customerId').dispatchEvent(new Event('change'));
        checkDelivery();
        loadProducts();
        scanStatus(receiptOpened ? labels.saleComplete : labels.receiptTabBlocked);
    }

    field('saleForm').addEventListener('submit', async event => {
        event.preventDefault();
        if (field('payBtn').disabled) return;
        const payload = {
            address_id: isDelivery() ? field('shippingAddressId').value || null : null,
            shipping_latitude: isDelivery() ? field('posDelivery-latitude').value || null : null,
            shipping_longitude: isDelivery() ? field('posDelivery-longitude').value || null : null,
            fulfillment_type: isDelivery() ? 'delivery' : 'in_store', shipping_address: isDelivery() ? field('shippingAddress').value : null, notes: field('saleNotes').value,
            request_key: requestKey, items: cart.map(({product_id, quantity}) => ({product_id, quantity})),
            customer_id: field('customerId').value || null, payment_method: paymentMethod(),
            paid_amount: field('paidAmount').value, discount: field('discount')?.value || 0,
            print_receipt: field('printReceipt').checked, receipt_paper: field('receiptPaper').value,
        };
        // Reserve the tab during the submit gesture, before awaiting the sale response.
        const receiptTab = payload.print_receipt ? reserveReceiptTab() : null;
        let receiptUrl;
        loading = true;
        render();
        field('payBtn').textContent = labels.processing;
        field('saleError').textContent = '';
        try {
            const response = await fetch(config.saleUrl, {method: 'POST', headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': config.csrf, Accept: 'application/json'}, body: JSON.stringify(payload)});
            const data = await response.json();
            if (!response.ok) {
                field('saleError').textContent = data.errors ? Object.values(data.errors).flat().join(' ') : labels.failed;
                return;
            }
            receiptUrl = data.redirect;
        } catch {
            field('saleError').textContent = labels.failed;
            return;
        } finally {
            if (!receiptUrl) receiptTab?.close();
            loading = false;
            field('payBtn').textContent = labels.pay;
            render();
        }

        if (payload.print_receipt) {
            finishPrintedSale(receiptTab, receiptUrl, payload.receipt_paper);
            field('barcodeInput').focus();
        } else {
            window.location.assign(receiptUrl);
        }
    });

    function focusPaidAmount() {
        const input = field('paidAmount');
        input.focus();
        input.select();
    }

    checkoutButton.addEventListener('click', () => {
        checkout.showModal();
        focusPaidAmount();
    });
    checkout.querySelector('[data-pos-checkout-close]').addEventListener('click', () => checkout.close());
    field('chooseCreditCustomer').addEventListener('click', () => {
        checkout.close();
        field('customerId').focus();
    });

    field('exactAmount').addEventListener('click', () => {
        const input = field('paidAmount');
        input.value = (amounts().total / 100).toFixed(2);
        input.dispatchEvent(new Event('input'));
        focusPaidAmount();
    });

    field('productSearch').addEventListener('input', event => {
        clearTimeout(searchTimer);
        productsController?.abort();
        searchTimer = setTimeout(() => loadProducts(event.target.value), 200);
    });
    for (const id of ['discount', 'customerId', 'paymentMethod', 'paidAmount', 'shippingAddress', 'saleNotes', 'posDelivery-latitude', 'posDelivery-longitude']) {
        field(id)?.addEventListener('input', () => {
            if (loading) return;
            requestKey = newRequestKey();
            field('saleError').textContent = '';
            render();
        });
    }
    field('customerId').addEventListener('change', () => {
        requestKey = newRequestKey();
        render();
    });
    document.querySelectorAll('[name="fulfillment_type"]').forEach(input => input.addEventListener('change', () => {
        requestKey = newRequestKey();
        render();
    }));
    if (field('customerDialog')) {
        const dialog = field('customerDialog');
        field('newCustomerBtn').addEventListener('click', () => { if (!loading) dialog.showModal(); });
        field('closeCustomerBtn').addEventListener('click', () => { if (!savingCustomer) dialog.close(); });
        dialog.addEventListener('cancel', event => { if (savingCustomer) event.preventDefault(); });
        field('createCustomerAccount').addEventListener('change', event => {
            field('customerAccountFields').hidden = !event.target.checked;
            field('customerAccountFields').querySelectorAll('input').forEach(input => { input.required = event.target.checked; input.disabled = !event.target.checked; });
        });
        field('customerAccountFields').querySelectorAll('input').forEach(input => { input.disabled = true; });
        field('customerForm').addEventListener('submit', async event => {
            event.preventDefault();
            if (savingCustomer || loading) return;
            const payload = Object.fromEntries(new FormData(event.target));
            payload.create_account = field('createCustomerAccount').checked;
            savingCustomer = true;
            field('customerError').textContent = '';
            field('saveCustomerBtn').textContent = labels.processing;
            field('customerForm').querySelectorAll('input, textarea, button').forEach(input => { input.disabled = true; });
            field('closeCustomerBtn').disabled = true;
            render();
            try {
                const response = await fetch(config.customerUrl, {method: 'POST', headers: {'Content-Type':'application/json','X-CSRF-TOKEN':config.csrf,Accept:'application/json'},body:JSON.stringify(payload)});
                const customer = await response.json();
                if (!response.ok) {
                    field('customerError').textContent = customer.errors ? Object.values(customer.errors).flat().join(' ') : labels.customerFailed;
                    return;
                }
                customers.set(String(customer.id), {...customer, eligible:false, available:0});
                window.dispatchEvent(new CustomEvent('pos:customer-created', {detail:customer}));
                field('customerId').append(new Option(customer.name + ' · ' + customer.phone, customer.id));
                field('customerId').value = String(customer.id);
                field('customerId').dispatchEvent(new Event('change', {bubbles:true}));
                requestKey = newRequestKey();
                dialog.close();
                event.target.reset();
                field('newCustomerDelivery-latitude').dispatchEvent(new Event('change', {bubbles:true}));
                field('customerAccountFields').hidden = true;
                scanStatus(labels.savedCustomer);
            } catch { field('customerError').textContent = labels.customerFailed; }
            finally {
                savingCustomer = false;
                field('customerForm').querySelectorAll('input, textarea, button').forEach(input => { input.disabled = false; });
                field('customerAccountFields').querySelectorAll('input').forEach(input => { input.disabled = !field('createCustomerAccount').checked; input.required = field('createCustomerAccount').checked; });
                field('saveCustomerBtn').textContent = labels.saveCustomer;
                field('closeCustomerBtn').disabled = false;
                render();
            }
        });
    }
    try { field('receiptPaper').value = localStorage.getItem('warbun_receipt_paper') === '58' ? '58' : '80'; } catch { /* Paper selection works without browser storage. */ }
    field('receiptPaper').addEventListener('change', () => {
        try { localStorage.setItem('warbun_receipt_paper', field('receiptPaper').value); } catch { /* The selected width is still included in checkout. */ }
    });
    scanStatus(config.activeShift ? labels.scanReady : labels.shift);
    render();
    async function checkDelivery() {
        deliveryController?.abort();
        const errorMessage = field('posDeliveryError');
        const retry = field('posDeliveryRetry');
        const customer = field('customerId').value;
        const address = field('shippingAddressId').value;
        errorMessage.textContent = '';
        retry.hidden = true;
        deliveryReady = !isDelivery();
        render();
        if (deliveryReady || !customer || !address) return;
        deliveryController = new AbortController();
        const controller = deliveryController;
        const { signal } = controller;
        let timedOut = false;
        const timeout = setTimeout(() => {
            timedOut = true;
            controller.abort();
        }, 10000);
        try {
            const response = await fetch(config.deliveryQuoteUrl, {
                method: 'POST', signal,
                headers: {'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': config.csrf},
                body: JSON.stringify({customer_id: customer, address_id: address}),
            });
            const quote = await response.json();
            if (signal.aborted) return;
            if (!response.ok) {
                errorMessage.textContent = Object.values(quote.errors || {}).flat().join(' ') || labels.deliveryFailed;
            } else {
                config.shippingCost = quote.shipping;
                deliveryReady = true;
            }
        } catch {
            if (signal.aborted && !timedOut) return;
            errorMessage.textContent = labels.deliveryFailed;
        } finally {
            clearTimeout(timeout);
        }
        retry.hidden = !errorMessage.textContent;
        render();
    }
    field('posDeliveryRetry').addEventListener('click', checkDelivery);
    window.addEventListener('addressbook:change', () => { if (!loading) {requestKey = newRequestKey(); checkDelivery();} });
    document.querySelectorAll('[name="fulfillment_type"]').forEach(input=>input.addEventListener('change',checkDelivery));

    loadProducts();
}
