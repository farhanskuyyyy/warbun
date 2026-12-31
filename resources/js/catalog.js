import { catalogSkeleton, showSkeleton } from './loading-skeleton';

const catalog = document.getElementById('shop-products');

if (catalog) {
    const cart = window.WarbunCart;
    const form = document.querySelector('.catalog-filters');
    const categoryRail = document.querySelector('.catalog-categories');
    const search = form.elements.search;
    const category = form.elements.category;
    const content = document.getElementById('catalog-content');
    const loadingArea = content.querySelector('[data-catalog-loading]');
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
    let requestedSearch = filterUrl(location.href).search;
    const narrowCatalog = matchMedia('(max-width: 767px)');
    let viewPreference;

    function filterUrl(value) {
        const url = new URL(value);
        url.searchParams.delete('product');
        url.hash = '';
        return url;
    }

    function selectView(view) {
        const selected = view === 'list' ? 'list' : 'grid';
        catalog.dataset.view = selected;
        viewSwitch.querySelectorAll('[data-catalog-view]').forEach(button => {
            button.setAttribute('aria-pressed', String(button.dataset.catalogView === selected));
        });
    }

    try { viewPreference = localStorage.getItem('warbun_catalog_view'); }
    catch { /* Use the screen size when browser storage is unavailable. */ }
    const applyView = () => selectView(viewPreference || (narrowCatalog.matches ? 'list' : 'grid'));
    applyView();
    narrowCatalog.addEventListener('change', applyView);
    viewSwitch.addEventListener('click', event => {
        const button = event.target.closest('[data-catalog-view]');
        if (!button) return;
        viewPreference = button.dataset.catalogView;
        selectView(viewPreference);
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
        stock.classList.toggle('text-red-500', !product.configurable && product.stock <= 0);

        const add = card.querySelector('[data-product]');
        add.dataset.product = JSON.stringify(product);
        add.disabled = !product.configurable && product.stock <= 0;
        add.textContent = add.disabled ? messages.outOfStock : product.configurable ? messages.chooseOptions : messages.add;
        return card;
    }

    function updateQuantities() {
        const items = cart.read();
        const focused = document.activeElement;
        catalog.querySelectorAll('[data-catalog-card]').forEach(card => {
            const add = card.querySelector('[data-product]');
            const product = JSON.parse(add.dataset.product);
            const quantity = items.find(item => cart.lineKey(item) === cart.lineKey(product))?.quantity || 0;
            const remaining = cart.remaining(product, items);
            const stepper = card.querySelector('[data-catalog-quantity]');
            const input = stepper.querySelector('input');
            const minus = stepper.querySelector('[data-quantity-step="-1"]');
            const plus = stepper.querySelector('[data-quantity-step="1"]');

            add.hidden = !product.configurable && quantity > 0;
            stepper.hidden = product.configurable || quantity === 0;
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
        const current = items.find(item => cart.lineKey(item) === cart.lineKey(product))?.quantity || 0;
        if (!Number.isInteger(requested) || requested < 0 || requested === current) {
            updateQuantities();
        } else if (requested > current) {
            if (!cart.add([{ product, quantity: requested - current }])) updateQuantities();
        } else {
            const next = requested
                ? items.map(item => cart.lineKey(item) === cart.lineKey(product) ? { ...item, quantity: requested } : item)
                : items.filter(item => cart.lineKey(item) !== cart.lineKey(product));
            if (!cart.write(next)) updateQuantities();
        }
    }

    function revealQuantity(card) {
        requestAnimationFrame(() => {
            const stepper = card.querySelector('[data-catalog-quantity]');
            if (stepper.hidden || !card.isConnected) return;

            const control = stepper.getBoundingClientRect();
            let offset = 0;
            for (const overlay of document.querySelectorAll('#cart-notice:not([hidden]), [data-store-dock]:not([hidden])')) {
                const bounds = overlay.getBoundingClientRect();
                if (control.right > bounds.left && control.left < bounds.right) {
                    offset = Math.max(offset, control.bottom - bounds.top + 8);
                }
            }
            if (offset > 0) window.scrollBy({ top: offset, behavior: 'auto' });
        });
    }

    catalog.addEventListener('click', event => {
        const control = event.target.closest('[data-quantity-step]');
        if (!control || control.disabled) return;

        const card = control.closest('[data-catalog-card]');
        const input = card.querySelector('[data-catalog-quantity] input');
        if (input.validity.badInput) return;
        changeQuantity(card, Number(input.value) + Number(control.dataset.quantityStep));
        revealQuantity(card);
    });
    catalog.addEventListener('focusin', event => {
        const stepper = event.target.closest('[data-catalog-quantity]');
        if (stepper) revealQuantity(stepper.closest('[data-catalog-card]'));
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

    function updateCategories(url) {
        const selected = url.searchParams.get('category') ?? '';
        let active;
        for (const link of categoryRail.querySelectorAll('[data-catalog-category-filter]')) {
            const slug = link.dataset.catalogCategoryFilter;
            const target = new URL(form.action);
            const term = url.searchParams.get('search');
            if (term) target.searchParams.set('search', term);
            if (slug) target.searchParams.set('category', slug);
            link.href = target;
            if (slug === selected) {
                active = link;
                link.setAttribute('aria-current', 'true');
            } else link.removeAttribute('aria-current');
        }
        if (active) {
            const rail = categoryRail.getBoundingClientRect();
            const chip = active.getBoundingClientRect();
            if (chip.left < rail.left) categoryRail.scrollLeft += chip.left - rail.left - 4;
            else if (chip.right > rail.right) categoryRail.scrollLeft += chip.right - rail.right + 4;
        }
    }

    updateCategories(filterUrl(location.href));

    async function load(value, { push = false, focusFrom } = {}) {
        const url = filterUrl(value);
        clearTimeout(timer);
        controller?.abort();
        controller = new AbortController();
        const signal = controller.signal;
        requestedSearch = url.search;
        if (push && url.search !== location.search) history.pushState(null, '', url);

        content.setAttribute('aria-busy', 'true');
        const finishLoading = showSkeleton(loadingArea, () => catalogSkeleton(catalog.dataset.view), {
            signal, cover: loadingArea.querySelector('[data-skeleton-content]'),
        });
        error.hidden = true;
        errorMessage.textContent = '';
        status.textContent = messages.loading;
        updateCategories(url);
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
            if (!empty.hidden) {
                const filtered = url.searchParams.has('search') || url.searchParams.has('category');
                for (const label of empty.querySelectorAll('[data-filter-empty]')) {
                    label.textContent = filtered ? label.dataset.filterEmpty : label.dataset.catalogEmpty;
                }
                empty.querySelector('[data-catalog-clear]').hidden = !filtered;
            }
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
            finishLoading();
            if (!signal.aborted) content.setAttribute('aria-busy', 'false');
        }
    }

    function scheduleSearch(event) {
        clearTimeout(timer);
        controller?.abort();
        content.setAttribute('aria-busy', 'false');
        if (event.isComposing) return;

        timer = setTimeout(function applySearch() {
            if (document.querySelector('#store-overlay[open]') || history.state?.warbunOverlay) {
                window.addEventListener('warbun:overlayclosed', applySearch, { once: true });
                return;
            }
            load(urlFromForm(), { push: true });
        }, filterDelay);
    }

    search.addEventListener('input', scheduleSearch);
    search.addEventListener('compositionend', scheduleSearch);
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
        const link = event.target.closest('.catalog-pagination a[href], a[data-catalog-clear], a[data-catalog-category-filter]');
        if (!link) return;

        event.preventDefault();
        if (link.hasAttribute('data-catalog-category-filter')) {
            category.value = link.dataset.catalogCategoryFilter;
            load(urlFromForm(), { push: true });
            return;
        }
        if (link.hasAttribute('data-catalog-clear')) {
            search.value = '';
            category.value = '';
        }
        load(new URL(link.href), { push: true, focusFrom: link });
    });

    window.addEventListener('popstate', () => {
        const url = filterUrl(location.href);
        if (url.search === requestedSearch) return;
        search.value = url.searchParams.get('search') ?? '';
        category.value = url.searchParams.get('category') ?? '';
        load(url);
    });
}
