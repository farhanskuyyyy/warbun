export async function postPosSale(url, csrf, payload) {
    const controller = new AbortController();
    const timeout = setTimeout(() => controller.abort(), 15000);
    try {
        const response = await fetch(url, {
            method: 'POST', credentials: 'same-origin', mode: 'same-origin', redirect: 'error', signal: controller.signal,
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, Accept: 'application/json' },
            body: JSON.stringify(payload),
        });
        const data = await response.json().catch(() => null);
        return { ok: response.ok, status: response.status, data };
    } catch {
        return null;
    } finally {
        clearTimeout(timeout);
    }
}

export function posReceiptUrl(value) {
    if (typeof value !== 'string' || !value) return null;
    try {
        const url = new URL(value, location.href);
        if (url.origin === location.origin && !url.username && !url.password) return url;
    } catch {
        return null;
    }
    return null;
}

export function mountPosSaleRecovery(root, config, { onChange, onRecorded, onContinue }) {
    const panel = root.querySelector('#pos-sale-recovery');
    const heading = panel.querySelector('h2');
    const detail = panel.querySelector('[data-pos-recovery-total]');
    const notice = panel.querySelector('[data-pos-recovery-message]');
    const check = panel.querySelector('[data-pos-recovery-check]');
    const retry = panel.querySelector('[data-pos-recovery-retry]');
    const continueButton = panel.querySelector('[data-pos-recovery-continue]');
    const receipt = panel.querySelector('[data-pos-recovery-receipt]');
    const key = 'warbun_pos_pending_' + document.body.dataset.workspaceAccount;
    const labels = config.text;
    let pending;
    let busy = false;
    let stored = true;
    let receiptUrl;
    let refreshShift = false;
    try {
        const saved = JSON.parse(sessionStorage.getItem(key));
        if (typeof saved?.request_key === 'string' && Number.isInteger(saved.expected_shift_id) && Array.isArray(saved.items)) pending = saved;
    } catch { /* An unavailable store still allows recovery in the open page. */ }

    function remember(payload) {
        pending = payload;
        try {
            sessionStorage.setItem(key, JSON.stringify(payload));
            stored = true;
        } catch {
            stored = false;
        }
    }

    function clear() {
        pending = null;
        receiptUrl = null;
        panel.hidden = true;
        try { sessionStorage.removeItem(key); } catch {}
    }

    function show(message, { canCheck = true, canRetry = false, canContinue = false } = {}) {
        panel.hidden = false;
        detail.textContent = new Intl.NumberFormat(config.locale, { style: 'currency', currency: 'IDR' }).format(Number(pending.expected_total));
        notice.textContent = message;
        check.hidden = !canCheck;
        check.classList.toggle('button-primary', !canRetry);
        check.classList.toggle('button-secondary', canRetry);
        retry.hidden = !canRetry;
        continueButton.hidden = !canContinue;
        receipt.hidden = !receiptUrl;
        if (receiptUrl) receipt.href = receiptUrl;
        onChange();
    }

    function waitForCheck(focus = false) {
        if (!pending) return;
        show(stored ? labels.recoveryPending : labels.recoveryKeepTab);
        if (focus) heading.focus();
    }

    function recorded(value) {
        const url = posReceiptUrl(value);
        if (url) url.searchParams.delete('print');
        receiptUrl = url?.href ?? null;
        show(receiptUrl ? labels.recoveryRecorded : labels.recoveryReceiptUnavailable, { canCheck: false, canContinue: true });
        onRecorded(receiptUrl, pending.receipt_paper);
        (receiptUrl ? receipt : continueButton).focus();
    }

    async function run(button, action) {
        if (!pending || busy) return;
        busy = true;
        check.disabled = retry.disabled = true;
        notice.textContent = labels.recoveryChecking;
        try {
            await action();
        } finally {
            busy = false;
            check.disabled = retry.disabled = false;
            if (!button.hidden && document.activeElement === document.body) button.focus();
        }
    }

    function reportFailure(result) {
        show([401, 419].includes(result?.status) ? labels.recoverySignIn : labels.recoveryCheckFailed);
    }

    check.addEventListener('click', () => run(check, async () => {
        const { request_key, expected_shift_id, receipt_paper } = pending;
        const result = await postPosSale(config.saleStatusUrl, config.csrf, { request_key, expected_shift_id, receipt_paper });
        if (!result?.ok) return reportFailure(result);
        switch (result.data?.status) {
            case 'recorded':
                recorded(result.data.redirect);
                break;
            case 'not_found':
                show(result.data.can_retry ? labels.recoveryNotFound : labels.recoveryForbidden, { canRetry: result.data.can_retry === true });
                if (result.data.can_retry) heading.focus();
                break;
            case 'shift_closed':
                refreshShift = true;
                show(labels.recoveryShiftClosed, { canCheck: false, canContinue: true });
                continueButton.focus();
                break;
            default:
                reportFailure(result);
        }
    }));

    retry.addEventListener('click', () => run(retry, async () => {
        const result = await postPosSale(config.saleUrl, config.csrf, pending);
        if (result?.ok && posReceiptUrl(result.data?.redirect)) {
            recorded(result.data.redirect);
        } else if (result?.status === 422 && result.data?.errors) {
            show(Object.values(result.data.errors).flat().join(' '), { canContinue: true });
            heading.focus();
        } else {
            reportFailure(result);
        }
    }));
    continueButton.addEventListener('click', () => {
        const url = receiptUrl;
        clear();
        if (refreshShift) location.reload();
        else onContinue(url);
    });

    return { remember, clear, waitForCheck, get blocking() { return !panel.hidden; }, get busy() { return busy; } };
}
