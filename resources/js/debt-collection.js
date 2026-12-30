const payAll = document.querySelector('[data-fill-debt-balance]');

if (payAll) {
    const amount = payAll.form.elements.amount;
    payAll.hidden = false;
    payAll.addEventListener('click', () => {
        amount.value = payAll.dataset.fillDebtBalance;
        amount.focus();
    });
}
