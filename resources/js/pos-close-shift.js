export function mountShiftClosure(root, navigate) {
    const form = root.querySelector('[data-pos-close-shift]');
    if (!form) return;
    const panel = form.closest('details');
    const cash = form.elements.closing_cash;
    const result = form.querySelector('[data-pos-shift-result]');
    const note = form.querySelector('[data-pos-shift-note]');
    const preview = form.querySelector('[data-pos-shift-preview]');
    const confirm = form.querySelector('[data-pos-shift-confirm]');
    const cancel = form.querySelector('[data-pos-shift-cancel]');
    const error = form.querySelector('[data-pos-shift-error]');

    function syncActions(pending = false) {
        const reviewed = !result.hidden;
        note.hidden = !reviewed;
        preview.hidden = reviewed;
        preview.disabled = pending || reviewed;
        confirm.hidden = !reviewed;
        confirm.disabled = pending || !reviewed;
        cancel.disabled = pending;
        cash.readOnly = pending;
        form.elements.shift_notes.readOnly = pending;
        form.setAttribute('aria-busy', String(pending));
    }

    function clearReview() {
        result.replaceChildren();
        result.hidden = true;
    }

    cancel.hidden = false;
    syncActions();
    root.addEventListener('warbun:before-navigate', event => {
        if (form.getAttribute('aria-busy') === 'true' && !event.detail.saved) event.preventDefault();
    });

    panel.addEventListener('toggle', () => {
        if (panel.open && result.hidden && error.hidden) cash.focus({ preventScroll: true });
    });

    cash.addEventListener('input', () => {
        clearReview();
        error.hidden = true;
        syncActions();
    });

    cancel.addEventListener('click', () => {
        clearReview();
        cash.value = '';
        form.elements.shift_notes.value = '';
        error.hidden = true;
        syncActions();
        panel.open = false;
        panel.querySelector('summary').focus();
    });

    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (form.getAttribute('aria-busy') === 'true') return;

        const submit = event.submitter ?? (result.hidden ? preview : confirm);
        const reviewing = submit === preview;
        const label = submit.textContent;
        error.hidden = true;
        syncActions(true);
        submit.textContent = reviewing ? form.dataset.loading : form.dataset.closing;
        try {
            const response = await fetch(reviewing ? preview.formAction : form.action, {
                method: 'POST',
                headers: { Accept: 'application/json' },
                body: new FormData(form),
                signal: AbortSignal.timeout(10000),
            });
            const data = await response.json();
            if (!response.ok) {
                if (!reviewing && response.status === 422) clearReview();
                error.textContent = Object.values(data.errors ?? {}).flat().join(' ')
                    || (reviewing ? form.dataset.reviewError : form.dataset.closeError);
                error.hidden = false;
            } else if (reviewing) {
                result.innerHTML = data.html;
                result.hidden = false;
            } else {
                if (await navigate(data.redirect, { saved: true })) return;
                clearReview();
                error.textContent = form.dataset.closeError;
                error.hidden = false;
            }
        } catch {
            error.textContent = reviewing ? form.dataset.reviewError : form.dataset.closeError;
            error.hidden = false;
        }
        submit.textContent = label;
        syncActions();
        if (!panel.open) return;
        if (!error.hidden) error.focus();
        else result.querySelector('[data-pos-shift-review-title]')?.focus();
    });
}
