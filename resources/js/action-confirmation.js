export function confirmAction({ title, label, record = '', detail = '', tone = 'danger', values = [] }) {
    const dialog = document.getElementById('action-confirmation');
    if (!dialog) return Promise.resolve(window.confirm(title));
    if (dialog.open) return Promise.resolve(false);

    dialog.querySelector('h2').textContent = title;
    const recordElement = dialog.querySelector('[data-confirm-record]');
    recordElement.textContent = record;
    recordElement.hidden = !record;
    const detailElement = dialog.querySelector('[data-confirm-detail]');
    detailElement.textContent = detail;
    detailElement.hidden = !detail;
    const valueList = dialog.querySelector('[data-confirm-values]');
    valueList.replaceChildren();
    for (const [name, value] of values) {
        const term = document.createElement('dt');
        term.textContent = name;
        const description = document.createElement('dd');
        description.textContent = value;
        valueList.append(term, description);
    }
    valueList.hidden = !values.length;
    const button = dialog.querySelector('[data-confirm-button]');
    button.textContent = label;
    button.classList.toggle('warbun-button-danger', tone === 'danger');
    dialog.returnValue = '';
    return new Promise(resolve => {
        dialog.addEventListener('close', () => resolve(dialog.returnValue === 'confirm'), { once: true });
        dialog.showModal();
    });
}

export function mountActionConfirmation() {
    if (!document.getElementById('action-confirmation')) return;
    const approved = new WeakSet();
    document.addEventListener('submit', async event => {
        const form = event.target;
        if (event.defaultPrevented || !(form instanceof HTMLFormElement) || !form.hasAttribute('data-confirm-title') || approved.has(form)) return;
        event.preventDefault();
        event.stopImmediatePropagation();

        const values = [...form.querySelectorAll('[data-confirm-value]')].map(field => [
            field.dataset.confirmValue,
            field instanceof HTMLSelectElement ? (field.selectedOptions[0]?.textContent.trim() ?? '') : field.value,
        ]);
        const accepted = await confirmAction({
            title: form.dataset.confirmTitle,
            label: form.dataset.confirmButtonLabel,
            record: form.dataset.confirmRecord,
            detail: form.dataset.confirmDetail,
            tone: form.dataset.confirmTone,
            values,
        });
        if (!accepted || !form.isConnected) return;
        approved.add(form);
        try {
            form.requestSubmit(event.submitter ?? undefined);
        } finally {
            approved.delete(form);
        }
    }, true);
    document.body.setAttribute('data-confirmation-enhanced', '');
}
