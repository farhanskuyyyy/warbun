

import Alpine from 'alpinejs';
import './cart';
import './checkout';
import './catalog';
import './workspace-mode';
import './receipt';
import './store-overlays';
import { mountAddressBook } from './address-book';
import { mountDeliveryMap } from './delivery-map';
import { mountWorkspaceNavigation } from './workspace-navigation';
import { mountWorkspacePage } from './workspace-page';
import { mountActionConfirmation } from './action-confirmation';

window.Alpine = Alpine;

Alpine.start();
mountActionConfirmation();

document.addEventListener('click', event => {
    const button = event.target.closest('[data-password-toggle]');
    if (!button) return;
    const input = document.getElementById(button.dataset.passwordToggle);
    const visible = input.type === 'password';
    input.type = visible ? 'text' : 'password';
    button.setAttribute('aria-pressed', String(visible));
    button.setAttribute('aria-label', visible ? button.dataset.hide : button.dataset.show);
    button.textContent = visible ? button.dataset.hideText : button.dataset.showText;
});

const drawer = document.getElementById('workspace-menu');
const drawerTrigger = document.querySelector('[data-open-menu]');
const desktopWorkspace = window.matchMedia('(min-width: 1200px)');
drawerTrigger?.addEventListener('click', () => {
    drawer.showModal();
    drawer.querySelector('[aria-current="page"]')?.scrollIntoView({ block: 'nearest' });
});
drawer?.addEventListener('click', event => {
    if (event.target.closest('[data-close-menu]')) drawer.close();
});
drawer?.addEventListener('close', () => {
    if (drawer.dataset.workspaceNavigating) {
        delete drawer.dataset.workspaceNavigating;
        return;
    }
    const current = [...document.querySelectorAll('.desktop-sidebar [aria-current="page"]')]
        .find(link => link.closest('nav')?.getClientRects().length);
    const focusTarget = desktopWorkspace.matches
        ? current?.closest('details:not([open])')?.querySelector('summary') ?? current ?? document.querySelector('.desktop-sidebar .workspace-brand')
        : drawerTrigger;
    focusTarget?.focus();
});
drawer?.addEventListener('click', event => {
    if (event.target === drawer && event.clientX > drawer.getBoundingClientRect().right) drawer.close();
});
desktopWorkspace.addEventListener('change', event => {
    if (event.matches && drawer?.open) drawer.close();
});
const openHeaderMenus = '.account-menu[open], .locale-switcher[open], .workspace-mode-switch[open]';
document.addEventListener('click', event => {
    document.querySelectorAll(openHeaderMenus).forEach(menu => {
        if (!menu.contains(event.target)) menu.open = false;
    });
});
document.addEventListener('keydown', event => {
    if (event.key !== 'Escape' || document.querySelector('dialog[open]')) return;

    const menu = event.target.closest(openHeaderMenus) ?? document.querySelector(openHeaderMenus);
    if (menu) {
        menu.open = false;
        menu.querySelector('summary').focus();
    }
});
const themeMedia = window.matchMedia('(prefers-color-scheme: dark)');
function applyTheme(dark) {
    document.documentElement.dataset.theme = dark ? 'dark' : 'light';
    document.documentElement.style.colorScheme = dark ? 'dark' : 'light';
    document.querySelectorAll('[data-theme-toggle]').forEach(button => button.setAttribute('aria-pressed', String(dark)));
}
applyTheme(document.documentElement.dataset.theme === 'dark');
document.querySelectorAll('[data-theme-toggle]').forEach(button => button.addEventListener('click', () => {
    const dark = document.documentElement.dataset.theme !== 'dark';
    try { localStorage.setItem('warbun_theme', dark ? 'dark' : 'light'); } catch {}
    applyTheme(dark);
}));
themeMedia.addEventListener('change', event => {
    let preference;
    try { preference = localStorage.getItem('warbun_theme'); } catch {}
    if (!['light', 'dark'].includes(preference)) applyTheme(event.matches);
});
window.addEventListener('storage', event => {
    if (event.key === 'warbun_theme') applyTheme(event.newValue === 'dark' || (event.newValue !== 'light' && themeMedia.matches));
});

function closeNamedModal(name) { document.querySelectorAll('[data-modal-name]').forEach(d => { if (d.dataset.modalName === name) d.close(); }); }
window.addEventListener('open-modal', event => { document.querySelectorAll('[data-modal-name]').forEach(d => { if (d.dataset.modalName === event.detail && !d.open) d.showModal(); }); });
window.addEventListener('close-modal', event => closeNamedModal(event.detail));

document.addEventListener('click', event => {
    const close = event.target.closest('[data-dialog-close]');
    if (close) close.closest('dialog')?.close();
    const open = event.target.closest('[data-open-named-modal]');
    if (open) {
        event.preventDefault();
        window.dispatchEvent(new CustomEvent('open-modal', { detail: open.dataset.openNamedModal }));
    }
});

const workspace = document.querySelector('[data-workspace-page]');
if (workspace) mountWorkspaceNavigation(workspace, mountWorkspacePage);
else {
    mountDeliveryMap(document);
    mountAddressBook(document);
}
