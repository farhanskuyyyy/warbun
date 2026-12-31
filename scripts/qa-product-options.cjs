const { chromium } = require(process.env.PLAYWRIGHT_MODULE || 'playwright');
const assert = require('node:assert/strict');

const baseURL = process.env.QA_BASE_URL;
assert(baseURL && ['127.0.0.1', 'localhost'].includes(new URL(baseURL).hostname));
assert(process.env.APP_ENV === 'testing' && /warbun-qa-/.test(process.env.DB_DATABASE));

(async () => {
    const browser = await chromium.launch({ channel: 'chrome' });
    const customer = await browser.newContext({ baseURL, viewport: { width: 360, height: 800 } });
    const staff = await browser.newContext({ baseURL, viewport: { width: 1250, height: 850 } });
    const shop = await customer.newPage();
    const admin = await staff.newPage();
    const errors = [];
    for (const page of [shop, admin]) page.on('pageerror', error => errors.push(error.message));
    const go = async (page, url) => {
        await page.waitForFunction(() => !(history.state?.warbunOverlay && !document.querySelector('#store-overlay')?.open));
        assert.equal((await page.goto(url)).status(), 200, url);
    };
    const login = async (page, email) => {
        await go(page, '/login');
        await page.locator('[name=email]').fill(email);
        await page.locator('[name=password]').fill('password');
        await page.locator('form[action$="/login"] button[type=submit]').click();
        await page.waitForURL(url => url.pathname !== '/login');
    };
    try {
        await login(admin, 'owner@warbun.local');
        await go(admin, '/products/1/edit');
        const editor = admin.locator('[data-option-editor]');
        while (await editor.locator('[data-remove-group]').count()) await editor.locator('[data-remove-group]').first().click();
        await editor.locator('[data-new-group]').click();
        const groups = editor.locator('[data-option-groups] > fieldset');
        await groups.nth(0).locator(':scope > div [data-field=name]').first().fill('Ukuran QA');
        await groups.nth(0).locator('[data-field=variant]').check();
        const sku = groups.nth(0).locator('[data-field=variant_product_id]');
        const selectedSku = await sku.locator('option').nth(1).getAttribute('value');
        await sku.selectOption(selectedSku);
        await groups.nth(0).locator('[data-option-choices] [data-field=name]').fill('Besar QA');
        await editor.locator('[data-new-group]').click();
        await groups.nth(1).locator(':scope > div [data-field=name]').first().fill('Tambahan QA');
        await groups.nth(1).locator('[data-field=max]').fill('2');
        await groups.nth(1).locator('[data-new-choice]').click();
        const choices = groups.nth(1).locator('[data-option-choices] > fieldset');
        await choices.nth(0).locator('[data-field=name]').fill('Saus QA');
        await choices.nth(0).locator('[data-field=delta]').fill('700');
        await choices.nth(1).locator('[data-field=name]').fill('Garam QA');
        await admin.locator('form[action$="/products/1"] button[type=submit]').click();
        await admin.waitForURL('**/products');
        await go(admin, '/products/1');
        assert(await admin.getByText('Ukuran QA', { exact: false }).isVisible());

        await shop.addInitScript(() => {
            if (!localStorage.getItem('warbun_theme')) localStorage.setItem('warbun_theme', 'dark');
        });
        await go(shop, '/shop?product=1#add-menu');
        const sheet = shop.locator('#store-overlay');
        await sheet.getByText('Besar QA', { exact: true }).waitFor();
        const confirm = sheet.locator('[data-add-selection]');
        assert(await confirm.isDisabled(), 'A variant must be chosen');
        await sheet.getByRole('radio', { name: /Besar QA/ }).focus();
        await shop.keyboard.press('Space');
        const base = await sheet.locator('[data-picker-total]').textContent();
        await sheet.getByRole('checkbox', { name: /Saus QA/ }).check();
        assert.notEqual(await sheet.locator('[data-picker-total]').textContent(), base);
        await sheet.locator('textarea').fill('Pisahkan pesanan QA');
        assert(await shop.evaluate(() => document.documentElement.scrollWidth <= innerWidth));
        if (process.env.QA_OUTPUT) await shop.screenshot({ path: process.env.QA_OUTPUT + '/picker-dark-360.png' });
        await confirm.click();
        await sheet.waitFor({ state: 'hidden' });
        await shop.waitForURL(url => !url.hash);

        await shop.evaluate(() => localStorage.setItem('warbun_theme', 'light'));
        await go(shop, '/shop?product=1#add-menu');
        assert.equal(await shop.locator('html').getAttribute('data-theme'), 'light');
        await sheet.getByRole('radio', { name: /Besar QA/ }).check();
        if (process.env.QA_OUTPUT) await shop.screenshot({ path: process.env.QA_OUTPUT + '/picker-light-360.png' });
        await confirm.click();
        await sheet.waitFor({ state: 'hidden' });
        await shop.waitForURL(url => !url.hash);
        await go(shop, '/cart');
        assert.equal(await shop.locator('.cart-item').count(), 2);
        await shop.locator('[data-edit-cart-key]').last().click();
        assert(await sheet.getByRole('radio', { name: /Besar QA/ }).isChecked());
        await sheet.getByRole('checkbox', { name: /Garam QA/ }).check();
        await confirm.click();
        await sheet.waitFor({ state: 'hidden' });
        assert(await shop.locator('.cart-item').last().getByText('Tambahan QA: Garam QA').isVisible());
        await login(shop, 'customer@warbun.local');
        await go(shop, '/cart');
        const transfer = shop.locator('[name=payment_choice][value=transfer]');
        if (await transfer.count()) {
            await transfer.first().locator('xpath=ancestor::details').locator('summary').click();
            await transfer.first().check();
        }
        await shop.locator('#checkoutBtn').click();
        await shop.waitForURL(url => url.pathname.includes('/order-success') || /^\/order\/\d+/.test(url.pathname));
        assert(await shop.getByText(/Pisahkan pesanan QA/).isVisible());
        const orderId = new URL(shop.url()).pathname.match(/\d+/)[0];

        await go(admin, '/orders/' + orderId);
        assert(await admin.getByText(/Pisahkan pesanan QA/).isVisible());
        await admin.evaluate(() => { window.orderDocument = true; });
        await admin.locator('select[name=method]').selectOption('transfer');
        await admin.locator('form[action$="/payments"] button').click();
        const feedback = admin.locator('[data-workspace-toast]');
        await feedback.filter({ hasText: 'Pembayaran dicatat' }).waitFor();
        for (const status of ['confirmed', 'preparing', 'ready']) {
            const transition = admin.locator('form').filter({ has: admin.locator(`[name=status][value=${status}]`) });
            await transition.locator('button').click();
            await transition.waitFor({ state: 'detached' });
        }
        assert.equal(await admin.evaluate(() => window.orderDocument), true);
        await go(admin, '/orders/monitor');
        assert((await admin.getByText(/Pisahkan pesanan QA/).count()) > 0);
        await go(admin, '/orders/' + orderId);
        await admin.locator('form').filter({ has: admin.locator('[name=status][value=completed]') }).locator('button').click();
        await feedback.filter({ hasText: 'Status pesanan diperbarui' }).waitFor();
        await go(shop, '/my-orders');
        const recentOrder = shop.locator('[data-reorder]').first();
        await recentOrder.click();
        await sheet.getByRole('button', { name: 'Pilih opsi' }).first().click();
        await sheet.getByRole('checkbox', { name: /Saus QA/ }).waitFor();
        assert(await sheet.getByRole('checkbox', { name: /Saus QA/ }).isChecked());
        assert.equal(await sheet.locator('textarea').inputValue(), 'Pisahkan pesanan QA');
        await shop.keyboard.press('Escape');
        const refund = admin.locator('form[action$="/refunds"]').first();
        await refund.locator('..').locator('summary').click();
        await refund.locator('[name=reason]').fill('Retur browser QA');
        await refund.locator('button').click();
        await admin.locator('#action-confirmation [data-confirm-button]').click();
        await feedback.filter({ hasText: 'Pengembalian dicatat' }).waitFor();
        await go(admin, '/reports/sales?channel=online&option=Saus%20QA');
        assert(await admin.getByRole('cell', { name: 'Saus QA' }).isVisible());
        assert.equal(await admin.getByRole('cell', { name: 'Saus QA' }).locator('..').locator('td').nth(7).textContent(), '1');
        assert.deepEqual(errors, []);
        console.log('PASS: CMS → guest mobile picker → edit cart → customer checkout → monitor and partial refund → option report');
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exitCode = 1; });
