const assert = require('node:assert/strict');
const path = require('node:path');
const { chromium } = require(process.env.PLAYWRIGHT_MODULE || 'playwright');

const baseURL = process.env.QA_BASE_URL;
const output = process.env.QA_OUTPUT;
assert(baseURL && ['127.0.0.1', 'localhost'].includes(new URL(baseURL).hostname));
assert(process.env.APP_ENV === 'testing' && process.env.DB_DATABASE?.includes('warbun-qa-'));
assert(output?.includes('warbun-qa-'));

(async () => {
    const browser = await chromium.launch({ channel: 'chrome' });
    try {
        const context = await browser.newContext({ baseURL, viewport: { width: 1440, height: 960 } });
        const page = await context.newPage();
        const errors = [];
        page.on('pageerror', error => errors.push(error.message));

        async function login(email) {
            await context.clearCookies();
            await page.goto('/login');
            await page.locator('[name="email"]').fill(email);
            await page.locator('[name="password"]').fill('password');
            await page.locator('form[action$="/login"] button[type=submit]').click();
            await page.waitForURL('**/dashboard');
        }

        const switcher = page.locator('[data-workspace-mode-switch]');
        const trigger = switcher.locator('summary');
        const simple = switcher.locator('[data-workspace-mode-choice="simple"]');
        const full = switcher.locator('[data-workspace-mode-choice="full"]');
        const tasks = page.locator('.workspace-task-list');
        const settingsGroup = page.locator('.desktop-sidebar [data-nav-group="management"]');

        await login('owner@warbun.local');
        await trigger.waitFor();
        assert.match(await trigger.innerText(), /Mode Lengkap/);
        assert(await full.isHidden());
        await trigger.press('Enter');
        await full.waitFor();
        assert.equal(await full.getAttribute('aria-pressed'), 'true');
        await page.screenshot({ path: path.join(output, 'workspace-mode-1440-light.png') });
        await full.press('Escape');
        await full.waitFor({ state: 'hidden' });
        assert(await trigger.evaluate(button => button === document.activeElement));
        await trigger.press('Enter');
        await simple.press('Enter');
        assert(await full.isHidden());
        assert(await trigger.evaluate(button => button === document.activeElement));
        assert.match(await trigger.innerText(), /Mode Mudah/);
        assert(await tasks.isVisible());
        assert(await settingsGroup.isHidden());
        assert.equal(await simple.getAttribute('aria-pressed'), 'true');
        assert.equal(await tasks.locator('a').count(), 4);
        for (const task of await tasks.locator('a').all()) assert((await task.boundingBox()).height >= 48);
        await page.screenshot({ path: path.join(output, 'easy-home-desktop.png') });
        await page.reload();
        await tasks.waitFor();
        await trigger.waitFor();
        assert.equal(await simple.getAttribute('aria-pressed'), 'true');

        await tasks.getByRole('link', { name: /Jual barang/ }).click();
        await page.locator('[name="opening_cash"]').fill('10000');
        await page.locator('form[action$="/pos/open-shift"] button').click();
        await page.locator('#productSearch').fill('Energen');
        await page.locator('[data-pos-quick-add]').first().click();
        const qty = page.locator('[data-pos-quantity]');
        assert.equal(await qty.textContent(), '1');
        await trigger.click();
        await full.click();
        assert.equal(await qty.textContent(), '1');
        assert(await settingsGroup.isVisible());

        await page.setViewportSize({ width: 320, height: 844 });
        await page.evaluate(() => localStorage.setItem('warbun_theme', 'dark'));
        await login('kasir@warbun.local');
        await trigger.waitFor();
        assert.equal(await simple.getAttribute('aria-pressed'), 'true');
        assert((await trigger.boundingBox()).height >= 44);
        await trigger.click();
        await simple.waitFor();
        assert((await simple.boundingBox()).height >= 44);
        assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
        const popover = await switcher.locator('.workspace-mode-popover').boundingBox();
        assert(popover.x >= 0 && popover.x + popover.width <= 320);
        await page.screenshot({ path: path.join(output, 'workspace-mode-320-dark.png') });
        const account = page.locator('.workspace-header .account-menu');
        await account.locator(':scope > summary').click();
        assert(await simple.isHidden());
        assert(await account.getByRole('link', { name: 'Lihat toko' }).isVisible());
        await page.keyboard.press('Escape');
        await page.getByRole('button', { name: 'Menu', exact: true }).click();
        const drawer = page.locator('#workspace-menu');
        assert(await drawer.getByRole('link', { name: 'Catat cicilan' }).isVisible());
        assert(await drawer.locator('[data-nav-group="reports"]').isHidden());
        await page.keyboard.press('Escape');
        assert(await drawer.isHidden());
        await tasks.getByRole('link', { name: /Catat cicilan/ }).click();

        const list = page.locator('.easy-debt-list');
        const search = page.getByRole('searchbox', { name: 'Cari pelanggan' });
        const debtor = list.getByRole('link', { name: /Demo Bu Sari/ });
        const phone = await debtor.locator('.easy-debt-person > span').first().textContent();
        await search.fill(`${phone.slice(0, 4)} ${phone.slice(4)}`);
        await search.press('Enter');
        await page.waitForURL(url => url.searchParams.has('q'));
        assert.equal(await list.locator('li').count(), 1);
        assert.match(await debtor.innerText(), /Lewat jatuh tempo/);
        assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
        await page.screenshot({ path: path.join(output, 'easy-debt-search-320-dark.png') });
        await debtor.press('Enter');

        const amount = page.getByLabel('Uang diterima (Rp)', { exact: true });
        const fillBalance = page.getByRole('button', { name: 'Isi jumlah untuk lunas' });
        assert(await page.getByRole('radio', { name: 'Tunai', exact: true }).isDisabled());
        await fillBalance.press('Enter');
        assert.equal(await amount.inputValue(), await amount.getAttribute('max'));
        assert(await amount.evaluate(element => element === document.activeElement));
        await amount.fill('1500');
        const transfer = page.getByRole('radio', { name: 'Transfer', exact: true });
        await transfer.check();
        assert(await transfer.isChecked());
        assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
        await page.screenshot({ path: path.join(output, 'easy-debt-pay-320-dark.png'), fullPage: true });
        await page.getByRole('button', { name: 'Simpan pembayaran', exact: true }).click();
        const receipt = page.locator('.easy-debt-receipt');
        await receipt.waitFor();
        assert.match(await receipt.innerText(), /Demo Bu Sari[\s\S]*Rp 1\.500[\s\S]*Sisa utang/);

        await page.setViewportSize({ width: 390, height: 844 });
        await page.locator('.workspace-header [data-theme-toggle]').click();
        await debtor.click();
        await fillBalance.click();
        await transfer.check();
        await page.getByRole('button', { name: 'Simpan pembayaran', exact: true }).click();
        await receipt.waitFor();
        assert.match(await receipt.innerText(), /Sisa utang\s+Lunas/);
        assert.equal(await debtor.count(), 0);
        assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
        await page.screenshot({ path: path.join(output, 'easy-debt-receipt-390-light.png') });
        assert.equal((await page.request.get('/users')).status(), 403);
        assert.deepEqual(errors, []);
        console.log('PASS: role defaults, mode persistence, keyboard navigation, POS cart preservation, and partial and full debt payments on mobile.');
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exitCode = 1; });
