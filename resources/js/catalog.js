const catalog = document.getElementById('shop-products');

if (catalog) {
    const cart = window.WarbunCart;
    const form = document.querySelector('.catalog-filters');
    const search = form.elements.search;
    const category = form.elements.category;
    const content = document.getElementById('catalog-content');
    const status = document.getElementById('catalog-status');
    const pagination = content.querySelector('.catalog-pagination');
    const empty = content.querySelector('.catalog-empty');
    const clear = document.querySelector('.catalog-results [data-catalog-clear]');
    const viewSwitch = document.querySelector('.catalog-view-switch');
    const error = document.querySelector('[data-catalog-error]');
    const errorMessage = error.querySelector('[role=alert]');
    const template = document.getElementById('catalog-product-template');
    const messages = JSON.parse(document.getElementById('catalog-messages').textContent);
    const filterDelay = 350;
    let timer;
    let controller;
    let requestedSearch = location.search;

    function selectView(view) {
        const selected = view === 'list' ? 'list' : 'grid';
        catalog.dataset.view = selected;
        viewSwitch.querySelectorAll('[data-catalog-view]').forEach(button => {
            button.setAttribute('aria-pressed', String(button.dataset.catalogView === selected));
        });
    }

    try { selectView(localStorage.getItem('warbun_catalog_view')); }
    catch { selectView('grid'); }
    viewSwitch.addEventListener('click', event => {
        const button = event.target.closest('[data-catalog-view]');
        if (!button) return;
        selectView(button.dataset.catalogView);
        try { localStorage.setItem('warbun_catalog_view', catalog.dataset.view); }
        catch { /* The layout still works when browser storage is unavailable. */ }
    });

    function renderProduct(product) {
        const card = template.content.firstElementChild.cloneNode(true);
        const imageLink = card.querySelector('.catalog-product-image');
        imageLink.href = product.url;
        imageLink.setAttribute('aria-label', product.name);
        const image = imageLink.querySelector('img');
        if (product.image) {
            image.src = product.image;
            image.hidden = false;
            imageLink.querySelector('.product-type-placeholder').hidden = true;
        }

        card.querySelectorAll('[data-catalog-category]').forEach(label => { label.textContent = product.category ?? ''; });
        card.querySelector('.product-category').hidden = !product.category;
        card.querySelector('[data-catalog-unit]').textContent = product.unit ?? '';
        const productLink = card.querySelector('[data-catalog-product-link]');
        productLink.href = product.url;
        productLink.querySelector('h2').textContent = product.name;
        card.querySelector('[data-catalog-price]').textContent = product.priceLabel;
        const priceUnit = card.querySelector('[data-catalog-price-unit]');
        priceUnit.hidden = !product.unit;
        if (product.unit) priceUnit.textContent = '/ ' + product.unit;
        const stock = card.querySelector('.product-stock');
        stock.textContent = product.stockLabel;
        stock.classList.toggle('text-red-500', product.stock <= 0);

        const add = card.querySelector('[data-product]');
        add.dataset.product = JSON.stringify(product);
        add.disabled = product.stock <= 0;
        add.textContent = add.disabled ? messages.outOfStock : messages.add;
        return card;
    }

    function updateQuantities() {
        const items = cart.read();
        const focused = document.activeElement;
        catalog.querySelectorAll('[data-catalog-card]').forEach(card => {
            const add = card.querySelector('[data-product]');
            const product = JSON.parse(add.dataset.product);
            const quantity = cart.quantityFor(items, product.id);
            const remaining = cart.remaining(product, items);
            const stepper = card.querySelector('[data-catalog-quantity]');
            const input = stepper.querySelector('input');
            const minus = stepper.querySelector('[data-quantity-step="-1"]');
            const plus = stepper.querySelector('[data-quantity-step="1"]');

            add.hidden = quantity > 0;
            stepper.hidden = quantity === 0;
            input.value = quantity;
            input.max = quantity + remaining;
            input.setAttribute('aria-label', messages.quantity + ' · ' + product.name);
            minus.setAttribute('aria-label', messages.decrease + ' · ' + product.name);
            plus.setAttribute('aria-label', messages.increase + ' · ' + product.name);
            plus.disabled = remaining === 0;

            if ((focused === add && add.hidden) || (focused === plus && plus.disabled)) {
                minus.focus({ preventScroll: true });
            } else if (stepper.hidden && stepper.contains(focused)) {
                (add.disabled ? card.querySelector('.catalog-product-image') : add).focus({ preventScroll: true });
            }
        });
    }

    function changeQuantity(card, requested) {
        const product = JSON.parse(card.querySelector('[data-product]').dataset.product);
        const items = cart.read();
        const current = cart.quantityFor(items, product.id);
        if (!Number.isInteger(requested) || requested < 0 || requested === current) {
            updateQuantities();
        } else if (requested > current) {
            if (!cart.add([{ product, quantity: requested - current }])) updateQuantities();
        } else {
            const next = requested
                ? items.map(item => item.id === Number(product.id) ? { ...item, quantity: requested } : item)
                : items.filter(item => item.id !== Number(product.id));
            if (!cart.write(next)) updateQuantities();
        }
    }

    function revealQuantity(card) {
        requestAnimationFrame(() => {
            const stepper = card.querySelector('[data-catalog-quantity]');
            if (stepper.hidden || !card.isConnected) return;

            const control = stepper.getBoundingClientRect();
            let offset = 0;
            for (const overlay of document.querySelectorAll('#cart-notice:not(:empty), [data-store-dock]:not([hidden])')) {
                const bounds = overlay.getBoundingClientRect();
                if (control.right > bounds.left && control.left < bounds.right) {
                    offset = Math.max(offset, control.bottom - bounds.top + 8);
                }
            }
            if (offset > 0) window.scrollBy({ top: offset, behavior: 'auto' });
        });
    }

    catalog.addEventListener('click', event => {
        const control = event.target.closest('[data-quantity-step], button[data-product]');
        if (!control || control.disabled) return;

        const card = control.closest('[data-catalog-card]');
        if (control.hasAttribute('data-quantity-step')) {
            const input = card.querySelector('[data-catalog-quantity] input');
            if (input.validity.badInput) return;
            changeQuantity(card, Number(input.value) + Number(control.dataset.quantityStep));
        }
        revealQuantity(card);
    });
    catalog.addEventListener('change', event => {
        if (!event.target.matches('[data-catalog-quantity] input')) return;
        changeQuantity(event.target.closest('[data-catalog-card]'), event.target.valueAsNumber);
    });

    catalog.addEventListener('keydown', event => {
        if (event.key === 'Enter' && event.target.matches('[data-catalog-quantity] input')) {
            event.preventDefault();
            event.target.blur();
        }
    });

    updateQuantities();
    window.addEventListener('warbun:cartchange', updateQuantities);
    window.addEventListener('pageshow', updateQuantities);
    window.addEventListener('storage', event => {
        if (event.key === 'warbun_cart' || event.key === null) updateQuantities();
    });

    function urlFromForm() {
        const url = new URL(form.action);
        if (search.value.trim()) url.searchParams.set('search', search.value.trim());
        if (category.value) url.searchParams.set('category', category.value);
        return url;
    }

    async function load(url, { push = false, focusFrom } = {}) {
        clearTimeout(timer);
        controller?.abort();
        controller = new AbortController();
        const signal = controller.signal;
        requestedSearch = url.search;
        if (push && url.search !== location.search) history.pushState(null, '', url);

        content.setAttribute('aria-busy', 'true');
        error.hidden = true;
        errorMessage.textContent = '';
        status.textContent = messages.loading;
        clear.hidden = !url.searchParams.has('search') && !url.searchParams.has('category');
        try {
            const response = await fetch(url, { headers: { Accept: 'application/json' }, signal });
            if (!response.ok) throw new Error();
            const result = await response.json();
            if (signal.aborted) return;

            const moveFocus = focusFrom && (document.activeElement === focusFrom || document.activeElement === document.body);
            catalog.replaceChildren(...result.products.map(renderProduct));
            pagination.innerHTML = result.pagination;
            empty.hidden = result.products.length > 0;
            viewSwitch.hidden = !empty.hidden;
            status.textContent = result.resultCount;
            updateQuantities();
            if (moveFocus) status.focus();
        } catch {
            if (signal.aborted) return;
            status.textContent = '';
            error.hidden = false;
            errorMessage.textContent = messages.error;
        } finally {
            if (!signal.aborted) content.setAttribute('aria-busy', 'false');
        }
    }

    function scheduleSearch(event) {
        clearTimeout(timer);
        controller?.abort();
        content.setAttribute('aria-busy', 'false');
        if (event.isComposing) return;

        timer = setTimeout(() => load(urlFromForm(), { push: true }), filterDelay);
    }

    search.addEventListener('input', scheduleSearch);
    search.addEventListener('compositionend', scheduleSearch);
    category.addEventListener('change', () => load(urlFromForm(), { push: true }));
    form.addEventListener('submit', event => {
        event.preventDefault();
        load(urlFromForm(), { push: true });
    });

    error.querySelector('[data-catalog-retry]').addEventListener('click', event => {
        const link = new URL(location.href);
        load(link, { focusFrom: event.currentTarget });
    });

    document.addEventListener('click', event => {
        if (event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        const link = event.target.closest('.catalog-pagination a[href], a[data-catalog-clear]');
        if (!link) return;

        event.preventDefault();
        if (link.hasAttribute('data-catalog-clear')) {
            search.value = '';
            category.value = '';
        }
        load(new URL(link.href), { push: true, focusFrom: link });
    });

    window.addEventListener('popstate', () => {
        if (location.search === requestedSearch) return;
        const url = new URL(location.href);
        search.value = url.searchParams.get('search') ?? '';
        category.value = url.searchParams.get('category') ?? '';
        load(url);
    });
}
