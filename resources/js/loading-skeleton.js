const displayDelay = 250;

export function afterLoadingDelay(signal, reveal, complete) {
    let cleanup;
    let stopped = false;
    const timer = setTimeout(() => { cleanup = reveal(); }, displayDelay);

    function stop() {
        if (stopped) return;
        stopped = true;
        clearTimeout(timer);
        signal?.removeEventListener('abort', stop);
        cleanup?.();
        complete?.();
    }

    if (signal?.aborted) stop();
    else signal?.addEventListener('abort', stop, { once: true });
    return stop;
}

export function showSkeleton(host, build, { signal, cover } = {}) {
    const wasInert = cover?.inert;
    if (cover) cover.inert = true;

    return afterLoadingDelay(signal, () => {
        const placeholder = build();
        host.append(placeholder);
        if (cover) {
            host.classList.add('skeleton-layer');
            cover.classList.add('skeleton-covered');
        }

        return () => {
            placeholder.remove();
            host.classList.remove('skeleton-layer');
            cover?.classList.remove('skeleton-covered');
        };
    }, () => { if (cover) cover.inert = wasInert; });
}

function container(classes, children = []) {
    const element = document.createElement('div');
    element.className = classes;
    element.append(...children);
    return element;
}

function bar(kind = '') {
    return container(`skeleton-bar ${kind}`);
}

function region(name, classes, children) {
    const element = container(`request-skeleton ${classes}`, children);
    element.dataset.skeleton = name;
    element.setAttribute('aria-hidden', 'true');
    return element;
}

export function catalogSkeleton(view) {
    const grid = region('catalog', 'catalog-grid', Array.from({ length: view === 'list' ? 3 : 8 }, () =>
        container('skeleton-catalog-card', [
            bar('skeleton-catalog-image'),
            container('skeleton-catalog-copy skeleton-lines', [bar('skeleton-short'), bar(), bar('skeleton-medium')]),
            container('skeleton-catalog-action', [bar('skeleton-control')]),
        ])
    ));
    grid.dataset.view = view;
    return grid;
}

export function posSkeleton(append) {
    return region('pos', 'pos-product-grid', Array.from({ length: append ? 3 : 8 }, () =>
        container('skeleton-pos-card', [
            container('skeleton-pos-heading', [bar('skeleton-thumb'), container('skeleton-lines', [bar(), bar('skeleton-short')])]),
            bar('skeleton-medium'),
            bar('skeleton-control'),
        ])
    ));
}

export function pickerSkeleton() {
    return region('picker', 'skeleton-picker', [
        container('skeleton-picker-heading', [bar('skeleton-picker-image'), container('skeleton-lines', [bar(), bar('skeleton-medium'), bar('skeleton-short')])]),
        container('skeleton-picker-options skeleton-lines', [bar('skeleton-medium'), bar('skeleton-control'), bar('skeleton-control')]),
    ]);
}

export function monitorSkeleton() {
    return region('monitor', 'skeleton-monitor', [
        container('skeleton-monitor-heading', [bar('skeleton-short')]),
        ...Array.from({ length: 4 }, () => container('skeleton-monitor-row', [
            container('skeleton-lines', [bar('skeleton-medium'), bar(), bar('skeleton-short')]),
            container('skeleton-lines', [bar('skeleton-medium'), bar('skeleton-short')]),
            bar('skeleton-control'),
        ])),
    ]);
}

export function tableSkeleton(table, length) {
    const widths = [...table.tHead.rows[0].cells].map(cell => cell.getBoundingClientRect().width);
    const element = region('table', 'skeleton-table', Array.from({ length: Math.min(length, 5) }, () =>
        container('skeleton-table-row', widths.map((_width, index) => bar(index % 2 ? 'skeleton-medium' : '')))
    ));
    element.style.setProperty('--skeleton-columns', widths.map(width => `minmax(0, ${width || 1}fr)`).join(' '));
    element.style.setProperty('--skeleton-header-height', `${table.tHead.getBoundingClientRect().height}px`);
    return element;
}
