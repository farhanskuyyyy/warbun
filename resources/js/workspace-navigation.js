import { monitorSkeleton, showSkeleton } from './loading-skeleton';
import { mountFeedbackToast } from './feedback-toast';

const workspacePaths = /^(?:\/(?:dashboard|categories|product-types|brands|units|suppliers|products|shelves|inventory|customers|pos|debt|orders|payments|reports|audit|stock-opnames|refunds|shifts|users|roles|settings|profile)(?:\/|$)|\/password$|\/email\/verification-notification$)/;
const standalonePaths = /^\/(?:pos\/receipt|payments\/webhook)(?:\/|$)/;
const headers = { Accept: 'text/html', 'X-Requested-With': 'XMLHttpRequest', 'X-Warbun-Workspace': '1' };

function sameOriginUrl(value, base = location.href) {
    try {
        const url = new URL(value, base);
        return url.origin === location.origin && url.protocol === location.protocol && !url.username && !url.password ? url : null;
    } catch {
        return null;
    }
}

function workspaceUrl(value) {
    const url = sameOriginUrl(value);
    return url && workspacePaths.test(url.pathname) && !standalonePaths.test(url.pathname) ? url : null;
}

export function mountWorkspaceNavigation(initial, mountPage) {
    let main = initial;
    let page = new AbortController();
    let displayed = new URL(location.href);
    let pending;
    let unconfirmed;
    let failedRead;
    const toast = mountFeedbackToast(document.querySelector('[data-workspace-toast]'));
    const notice = document.querySelector('[data-workspace-request]');
    const message = notice.querySelector('[data-workspace-request-message]');
    const recheck = notice.querySelector('[data-workspace-recheck]');
    const noticePosition = document.createComment('workspace request feedback');
    notice.before(noticePosition);
    const historyState = () => ({ ...history.state, warbunWorkspace: true });
    const samePage = (left, right) => left.pathname === right.pathname && left.search === right.search;

    function showSuccess() {
        const feedback = main.querySelector('[data-workspace-success]');
        if (!feedback) return;
        feedback.hidden = true;
        toast.show(feedback.textContent.trim());
    }

    function show(state, error = false) {
        const dialog = main.querySelector('dialog[open]');
        if (dialog) dialog.prepend(notice);
        else noticePosition.after(notice);
        notice.hidden = false;
        notice.classList.toggle('workspace-request-error', error);
        message.textContent = notice.dataset[state];
        const retryRead = state === 'failed' && !unconfirmed;
        recheck.textContent = retryRead ? notice.dataset.retry : notice.dataset.checkLatest;
        recheck.hidden = !retryRead && !unconfirmed && state !== 'expired' && state !== 'uncertain';
        if (error) message.focus();
    }

    function updateShell(next) {
        document.title = next.title;
        document.querySelector('[data-workspace-title]').textContent = next.querySelector('[data-workspace-title]').textContent;
        document.querySelector('.desktop-sidebar').replaceChildren(...next.querySelector('.desktop-sidebar').childNodes);
        const drawer = document.getElementById('workspace-menu');
        if (drawer.open) {
            drawer.dataset.workspaceNavigating = 'true';
            drawer.close();
        }
        drawer.replaceChildren(...next.getElementById('workspace-menu').childNodes);
        const name = document.querySelector('.workspace-header .account-name');
        if (name) name.textContent = next.querySelector('.workspace-header .account-name').textContent;
        const csrf = next.querySelector('meta[name="csrf-token"]').content;
        document.querySelector('meta[name="csrf-token"]').content = csrf;
        document.querySelectorAll('.workspace-header input[name="_token"]').forEach(field => { field.value = csrf; });
    }

    function updatePage(next, url, historyMode, mutating, returnId, liveFilter, acknowledgeArrivals) {
        const incoming = next.querySelector('main[data-workspace-page]');
        if (!incoming || next.body.dataset.workspaceAccount !== document.body.dataset.workspaceAccount
            || next.documentElement.lang !== document.documentElement.lang) {
            location.assign(url);
            return;
        }
        const openDetails = displayed.pathname === url.pathname
            ? new Set([...main.querySelectorAll('[data-workspace-disclosure][open]')].map(details => details.id))
            : new Set();
        const keepScroll = displayed.pathname === url.pathname && !url.hash;
        const scrollTop = window.scrollY;
        const active = document.activeElement;
        const filterFocus = liveFilter?.contains(active) ? active.id : '';
        const oldSearch = liveFilter?.querySelector('input[type="search"]');
        const newSearch = incoming.querySelector('[data-workspace-live-filter] input[type="search"]');
        const editedDuringRequest = oldSearch && newSearch && oldSearch.value !== url.searchParams.get(oldSearch.name);
        if (editedDuringRequest) newSearch.value = oldSearch.value;
        const selection = oldSearch && oldSearch === active ? [oldSearch.selectionStart, oldSearch.selectionEnd] : null;
        if (!acknowledgeArrivals) {
            const previousArrivals = main.querySelector('[data-monitor-arrivals]');
            const incomingArrivals = incoming.querySelector('[data-monitor-arrivals]');
            if (previousArrivals && incomingArrivals) {
                incomingArrivals.dataset.monitorSeen = previousArrivals.dataset.monitorSeen;
                incomingArrivals.textContent = previousArrivals.textContent;
            }
        }
        incoming.querySelectorAll('script:not([type="application/json"])').forEach(script => script.remove());
        noticePosition.after(notice);
        page.abort();
        page = new AbortController();
        if (historyMode === 'pop') history.replaceState(historyState(), '', url);
        else if (location.href !== url.href) history.pushState(historyState(), '', url);
        displayed = url;
        updateShell(next);
        main.replaceWith(incoming);
        main = incoming;
        unconfirmed = null;
        notice.hidden = true;
        for (const disclosure of main.querySelectorAll('[data-workspace-disclosure]')) {
            if (openDetails.has(disclosure.id)) disclosure.open = true;
        }
        mountPage(main, page.signal, navigate);
        if (editedDuringRequest) newSearch.dispatchEvent(new Event('input'));
        showSuccess();
        let anchor;
        if (url.hash) {
            try {
                anchor = document.getElementById(decodeURIComponent(url.hash.slice(1)));
                anchor?.scrollIntoView();
            } catch {}
        } else window.scrollTo(0, keepScroll ? scrollTop : 0);
        if (main.querySelector('dialog[open]')) return;
        const feedback = mutating && main.querySelector('[data-workspace-feedback]');
        const row = returnId && document.getElementById(returnId);
        const target = feedback || (row && (row.querySelector('[data-workspace-next]') ?? row))
            || (!mutating && anchor?.hasAttribute('tabindex') && anchor)
            || (filterFocus && document.getElementById(filterFocus)) || main;
        target.focus({ preventScroll: !feedback });
        if (selection && target === newSearch) newSearch.setSelectionRange(...selection);
    }

    async function navigate(url, options = {}) {
        url = workspaceUrl(url);
        if (!url || pending?.mutating) return false;
        if (!main.dispatchEvent(new CustomEvent('warbun:before-navigate', { cancelable: true, detail: { saved: options.saved } }))) return false;

        const { form, submitter, body, method = 'GET', historyMode, saved = false, liveFilter, acknowledgeArrivals } = options;
        const returnId = form?.dataset.workspaceReturn ?? options.returnId;
        const mutating = method !== 'GET';
        const requestedUrl = url;
        const action = mutating ? url.pathname : null;
        pending?.controller.abort();
        failedRead = null;
        const controller = new AbortController();
        const operation = { controller, mutating: mutating || saved };
        pending = operation;
        const timeout = setTimeout(() => controller.abort('timeout'), operation.mutating ? 60000 : 15000);
        const signal = controller.signal;
        let redirected = false;
        const disabled = submitter?.disabled;
        const buttonContent = mutating && submitter instanceof HTMLButtonElement && submitter.textContent.trim()
            ? [...submitter.childNodes] : null;
        if (submitter) submitter.disabled = true;
        if (buttonContent) submitter.textContent = notice.dataset.saving;
        form?.setAttribute('aria-busy', 'true');
        toast.dismiss();
        const monitor = !operation.mutating && url.pathname === displayed.pathname
            ? main.querySelector('[data-monitor-skeleton]') : null;
        const monitorStatus = monitor && main.querySelector('[data-monitor-loading]');
        let finishMonitor;
        function stopMonitor() {
            finishMonitor?.();
            monitor?.removeAttribute('aria-busy');
            if (monitorStatus) monitorStatus.textContent = '';
        }
        if (monitor) {
            notice.hidden = true;
            monitorStatus.textContent = monitorStatus.dataset.monitorLoading;
            monitor.setAttribute('aria-busy', 'true');
            finishMonitor = showSkeleton(monitor, monitorSkeleton, { signal, cover: monitor.firstElementChild });
            signal.addEventListener('abort', stopMonitor, { once: true });
        } else show(mutating ? 'saving' : 'loading');

        try {
            for (let redirects = 0; redirects < 5; redirects++) {
                const response = await fetch(url, {
                    method: redirected ? 'GET' : method,
                    body: redirected ? undefined : body,
                    headers,
                    signal,
                    mode: 'same-origin',
                    credentials: 'same-origin',
                    redirect: 'error',
                    referrerPolicy: 'same-origin',
                    cache: 'no-store',
                });
                signal.throwIfAborted();

                const destination = response.status === 204 && response.headers.get('X-Warbun-Location');
                if (destination) {
                    url = sameOriginUrl(destination, url);
                    if (!url) throw new Error('Unexpected workspace redirect');
                    if (!workspaceUrl(url)) {
                        location.assign(url);
                        return true;
                    }
                    redirected = true;
                    continue;
                }

                if (!response.ok && (saved || mutating && redirected)) throw new Error('Unable to read the outcome');
                if (response.status === 419 || response.status === 401) { show('expired', true); return false; }
                if (response.status === 403) { show('forbidden', true); return false; }
                if (response.status === 404) { show('unavailable', true); return false; }
                if (!response.ok || !response.headers.get('Content-Type')?.includes('text/html')) throw new Error('Workspace response unavailable');
                const html = await response.text();
                signal.throwIfAborted();
                updatePage(new DOMParser().parseFromString(html, 'text/html'), url, historyMode, operation.mutating, returnId, liveFilter, acknowledgeArrivals);
                return true;
            }
            throw new Error('Too many workspace redirects');
        } catch {
            if (pending !== operation) return false;
            if (operation.mutating) unconfirmed = { action, destination: redirected ? url : displayed };
            else failedRead = { url: requestedUrl, liveFilter, acknowledgeArrivals, returnId };
            show(operation.mutating ? 'uncertain' : 'failed', true);
            return false;
        } finally {
            signal.removeEventListener('abort', stopMonitor);
            if (!signal.aborted) stopMonitor();
            clearTimeout(timeout);
            if (pending === operation) pending = null;
            if (submitter) submitter.disabled = disabled;
            if (buttonContent) submitter.replaceChildren(...buttonContent);
            form?.removeAttribute('aria-busy');
        }
    }

    document.addEventListener('click', event => {
        if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        const link = event.target.closest('a[href]');
        if (!link?.closest('#main, .desktop-sidebar, #workspace-menu, .workspace-header') || link.target && link.target !== '_self'
            || link.hasAttribute('download') || link.closest('[data-workspace-native]')) return;
        const url = workspaceUrl(link.href);
        if (!url || samePage(url, location) && url.hash) return;
        event.preventDefault();
        if (link.id === 'monitor-refresh') navigate(url, { acknowledgeArrivals: true, returnId: link.id });
        else navigate(url);
    });

    document.addEventListener('submit', event => {
        const form = event.target;
        const submitter = event.submitter;
        if (event.defaultPrevented || !(form instanceof HTMLFormElement) || !main.contains(form) || form.closest('[data-workspace-native]')) return;
        const target = submitter?.getAttribute('formtarget') ?? form.getAttribute('target');
        const method = (submitter?.getAttribute('formmethod') ?? form.getAttribute('method') ?? 'GET').toUpperCase();
        const url = workspaceUrl(submitter?.getAttribute('formaction') ?? form.getAttribute('action') ?? location.href);
        if (!url || target && target !== '_self' || !['GET', 'POST'].includes(method)) return;

        event.preventDefault();
        if (pending?.mutating) return;
        if (method === 'POST' && unconfirmed?.action === url.pathname) { show('uncertain', true); return; }
        const data = new FormData(form, submitter ?? undefined);
        if (method === 'GET') {
            url.search = new URLSearchParams(data).toString();
            navigate(url, { liveFilter: form.matches('[data-workspace-live-filter]') ? form : null });
        } else if (data.get('_token')) {
            navigate(url, { form, submitter, method, body: data });
        } else {
            show('expired', true);
        }
    });

    history.replaceState(historyState(), '', location.href);
    window.addEventListener('popstate', async () => {
        const url = new URL(location.href);
        if (samePage(url, displayed)) { displayed = url; return; }
        if (!await navigate(url, { historyMode: 'pop' }) && !pending && location.href === url.href) history.pushState(historyState(), '', displayed);
    });
    document.addEventListener('warbun:table-url', () => { displayed = new URL(location.href); });
    document.addEventListener('close', event => {
        if (event.target instanceof HTMLDialogElement && event.target.contains(notice)) noticePosition.after(notice);
    }, true);
    recheck.addEventListener('click', () => {
        if (failedRead && !unconfirmed) navigate(failedRead.url, failedRead);
        else navigate(unconfirmed?.destination ?? displayed);
    });
    mountPage(main, page.signal, navigate);
    showSuccess();
}
