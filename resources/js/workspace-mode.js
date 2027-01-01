const switcher = document.querySelector('[data-workspace-mode-switch]');

if (switcher) {
    const page = document.documentElement;
    const trigger = switcher.querySelector('summary');
    const buttons = switcher.querySelectorAll('[data-workspace-mode-choice]');
    function apply(mode) {
        page.dataset.workspaceMode = mode;
        for (const button of buttons) {
            button.setAttribute('aria-pressed', String(button.dataset.workspaceModeChoice === mode));
        }
    }

    apply(page.dataset.workspaceMode || 'full');
    switcher.hidden = false;
    for (const button of buttons) {
        button.addEventListener('click', () => {
            const mode = button.dataset.workspaceModeChoice;
            apply(mode);
            try { localStorage.setItem(page.dataset.workspacePreference, mode); } catch {}
            switcher.open = false;
            trigger.focus();
            window.dispatchEvent(new Event('warbun:workspace-mode'));
        });
    }
}
