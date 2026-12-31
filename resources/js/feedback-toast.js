export function mountFeedbackToast(element) {
    if (!element) return null;
    const message = element.querySelector('[data-feedback-message]');
    const action = element.querySelector('[data-feedback-action]');
    const announcement = element.nextElementSibling;
    let timer;
    let focusOrigin;

    function dismiss() {
        clearTimeout(timer);
        element.hidden = true;
        message.textContent = '';
        announcement.textContent = '';
    }

    function schedule() {
        clearTimeout(timer);
        if (!element.hidden && element.dataset.tone === 'success' && !element.matches(':hover, :focus-within')) {
            timer = setTimeout(dismiss, 7000);
        }
    }

    element.querySelector('[data-feedback-dismiss]').addEventListener('click', () => {
        if (element.contains(document.activeElement)) {
            const fallback = element.closest('dialog')?.querySelector('header button') ?? document.getElementById('main');
            const target = focusOrigin?.isConnected && focusOrigin.getClientRects().length ? focusOrigin : fallback;
            target?.focus({ preventScroll: true });
        }
        dismiss();
    });
    for (const event of ['pointerenter', 'pointerleave', 'focusin', 'focusout']) {
        element.addEventListener(event, () => requestAnimationFrame(schedule));
    }

    return {
        dismiss,
        show(text, { tone = 'success', showAction = false } = {}) {
            if (!element.contains(document.activeElement)) focusOrigin = document.activeElement;
            if (action) action.hidden = !showAction;
            element.dataset.tone = tone;
            message.textContent = text;
            element.hidden = false;
            announcement.textContent = text;
            schedule();
        },
    };
}
