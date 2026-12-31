export function mountMonitorArrivals(root, signal) {
    const indicator = root.querySelector('[data-monitor-arrivals]');
    if (!indicator) return;

    const seen = JSON.parse(indicator.dataset.monitorSeen);
    const onlineSeen = new Set(seen.online);
    const deliverySeen = new Set(seen.deliveries);
    let timer;
    let request;
    let expired = false;

    async function check() {
        clearTimeout(timer);
        if (document.hidden || expired || request || signal.aborted) return;

        request = new AbortController();
        const timeout = setTimeout(() => request.abort(), 8000);
        try {
            const response = await fetch(indicator.dataset.monitorArrivals, {
                signal: request.signal,
                headers: { Accept: 'application/json' },
                mode: 'same-origin', credentials: 'same-origin', redirect: 'error', cache: 'no-store',
            });
            expired = response.status === 401 || response.status === 403;
            if (!response.ok) return;
            const { online, deliveries } = await response.json();
            if (signal.aborted || !Array.isArray(online) || !Array.isArray(deliveries)) return;
            const count = online.filter(id => !onlineSeen.has(id)).length + deliveries.filter(id => !deliverySeen.has(id)).length;
            const message = count === 0 ? '' : count === 1 ? indicator.dataset.monitorSingle
                : indicator.dataset.monitorPlural.replace(':count', String(count));
            if (message !== indicator.textContent) indicator.textContent = message;
        } catch {
            // A failed background read leaves the queue and its manual refresh available.
        } finally {
            clearTimeout(timeout);
            request = null;
            if (!document.hidden && !expired && !signal.aborted) timer = setTimeout(check, 12000);
        }
    }

    document.addEventListener('visibilitychange', check, { signal });
    signal.addEventListener('abort', () => {
        clearTimeout(timer);
        request?.abort();
    }, { once: true });
    check();
}
