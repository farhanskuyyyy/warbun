export function mountDebtCollection(root) {
    const payAll = root.querySelector('[data-fill-debt-balance]');
    if (!payAll) return;
    const amount = payAll.form.elements.amount;
    payAll.hidden = false;
    payAll.addEventListener('click', () => {
        amount.value = payAll.dataset.fillDebtBalance;
        amount.focus();
    });
}
