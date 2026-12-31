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
        const shop = await browser.newPage({ baseURL, viewport: { width: 390, height: 844 }, reducedMotion: 'reduce' });
        const staff = await browser.newPage({ baseURL, viewport: { width: 390, height: 844 }, reducedMotion: 'reduce' });
        const errors = [];
        for (const page of [shop, staff]) page.on('pageerror', error => errors.push(error.message));
        const capture = async (page, name) => {
            assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1), name);
            await page.screenshot({ path: path.join(output, name + '.png'), animations: 'disabled' });
        };
        async function login(page, email) {
            await page.goto('/login');
            await page.locator('[name=email]').fill(email);
            await page.locator('[name=password]').fill('password');
            await page.locator('.auth-submit').click();
            await page.waitForURL(url => url.pathname !== '/login');
        }

        for (const width of [320, 390, 1440]) {
            await shop.setViewportSize({ width, height: 844 });
            await shop.goto('/');
            const categories = shop.locator('.landing-categories li:visible');
            assert.equal(await categories.count(), width < 541 ? 4 : 9);
            assert.match(await categories.first().innerText(), /Sembako/);
            const firstProduct = await shop.locator('.landing-product').first().boundingBox();
            if (width < 541) assert(firstProduct.y + firstProduct.height < 760, 'The first product is visible at ' + width);
            assert(await shop.locator('#categories .landing-section-heading a').isVisible());
            await capture(shop, 'landing-' + width);
        }
        await shop.setViewportSize({ width: 390, height: 844 });
        await login(shop, 'customer@warbun.local');
        await shop.goto('/shop');
        await shop.locator('.catalog-product-image').first().click();
        await shop.locator('[data-add-selection]').click();
        await shop.locator('#store-overlay').waitFor({ state: 'hidden' });
        await shop.waitForFunction(() => !history.state?.warbunOverlay);
        await shop.goto('/cart');
        await shop.waitForFunction(() => document.getElementById('checkoutBtn')?.disabled === false);

        await login(staff, 'owner@warbun.local');
        const attention = await staff.locator('#dashboard-attention-title').boundingBox();
        const trend = await staff.locator('#dashboard-sales-trend').boundingBox();
        assert(attention.y < trend.y && attention.y < 600);
        await capture(staff, 'dashboard-390');
        await staff.goto('/orders/monitor?status=pending');
        const indicator = staff.locator('[data-monitor-arrivals]');
        const disclosure = staff.locator('.monitor-order details').first();
        const disclosureId = await disclosure.getAttribute('id');
        await disclosure.locator('summary').press('Enter');
        assert.equal(await indicator.textContent(), '');
        await staff.evaluate(() => { window.qaMonitorDocument = true; });
        await shop.locator('#checkoutBtn').click();
        await shop.waitForURL(/\/order-success\/\d+/);
        const orderId = new URL(shop.url()).pathname.split('/').at(-1);
        await staff.waitForFunction(() => document.querySelector('[data-monitor-arrivals]').textContent === '1 pesanan baru');
        assert.equal(await staff.locator('#monitor-online-' + orderId).count(), 0);
        assert(await disclosure.evaluate(element => element.open));
        assert(await disclosure.locator('summary').evaluate(element => element === document.activeElement));
        const notice = await indicator.boundingBox();
        assert(notice.y >= 0 && notice.y + notice.height < 160);
        await capture(staff, 'monitor-new-order');
        await staff.locator('#monitor-status-active').click();
        await staff.waitForURL(url => url.searchParams.get('status') === 'active');
        assert.equal(await indicator.textContent(), '1 pesanan baru');
        const refresh = staff.locator('#monitor-refresh');
        await refresh.press('Enter');
        await staff.waitForFunction(() => document.querySelector('[data-monitor-arrivals]').textContent === '');
        assert(await staff.evaluate(() => window.qaMonitorDocument));
        assert.equal(new URL(staff.url()).searchParams.get('status'), 'active');
        assert(await staff.locator('#' + disclosureId).evaluate(element => element.open));
        assert(await refresh.evaluate(element => element === document.activeElement));
        assert(await staff.locator('#monitor-online-' + orderId).isVisible());
        assert.equal((await shop.request.get('/orders/monitor/arrivals')).status(), 403);

        const mode = staff.locator('[data-workspace-mode-switch]');
        await mode.locator('summary').click();
        await mode.locator('[data-workspace-mode-choice=simple]').click();
        await staff.goto('/pos');
        await staff.locator('[name=opening_cash]').fill('10000');
        await staff.locator('form[action$="/pos/open-shift"] button').click();
        await staff.locator('[name=opening_cash]').waitFor({ state: 'detached' });
        await staff.locator('#productSearch').fill('Energen');
        const product = staff.locator('#productList [data-pos-quick-add]');
        await staff.waitForFunction(() => document.querySelectorAll('#productList [data-pos-quick-add]').length === 1);
        await product.click();
        await staff.locator('[data-pos-cart-toggle]').click();
        const payment = staff.locator('#pos-checkout-dialog');
        const openPayment = staff.locator('[data-pos-checkout-open]');
        const paid = payment.locator('#paidAmount');
        const submit = payment.locator('#payBtn');
        await openPayment.click();
        assert.equal(await payment.locator('h2').innerText(), 'Bayar tunai');
        assert(await payment.locator('.pos-checkout-steps').isHidden());
        assert(await paid.evaluate(input => input === document.activeElement));
        assert.equal(await payment.locator('#paidAmountLabel').innerText(), 'Uang diterima');
        assert(await submit.isDisabled());
        assert.equal(await payment.locator('#paymentHint').innerText(), 'Masukkan uang yang diterima.');
        await capture(staff, 'pos-cash-light');

        await payment.locator('[data-pos-guided-checkout]').click();
        assert(await payment.locator('.pos-checkout-steps').isVisible());
        const credit = payment.locator('input[name=payment_method][value=debt]');
        await credit.check();
        assert(await payment.locator('#posCustomerSearch').isVisible());
        assert(await payment.locator('[data-pos-checkout-next]').isDisabled());
        await payment.locator('input[name=payment_method][value=cash]').check();
        await staff.keyboard.press('Escape');
        await openPayment.click();
        await staff.evaluate(() => {
            document.documentElement.dataset.theme = 'dark';
            localStorage.setItem('warbun_theme', 'dark');
        });
        await staff.setViewportSize({ width: 320, height: 660 });
        await paid.fill('1000');
        assert(await submit.isDisabled());
        assert.match(await payment.locator('#paymentHint').innerText(), /1\.500/);
        await payment.getByRole('button', { name: 'Uang pas' }).click();
        assert.equal(Number(await paid.inputValue()), 2500);
        assert(await submit.isEnabled());
        await paid.fill('5000');
        assert.match(await payment.locator('#changeTotal').innerText(), /2\.500/);
        await payment.locator('#printReceipt').uncheck();
        await capture(staff, 'pos-cash-dark');
        const response = staff.waitForResponse(result => new URL(result.url()).pathname === '/pos/process-sale');
        const [receipt] = await Promise.all([staff.context().waitForEvent('page'), submit.click()]);
        const sale = await response;
        assert(sale.ok());
        const payload = sale.request().postDataJSON();
        assert.equal(payload.payment_method, 'cash');
        assert.equal(payload.customer_id, null);
        assert.equal(payload.fulfillment_type, 'in_store');
        await receipt.waitForURL(/\/pos\/receipt\/\d+/);
        await payment.waitFor({ state: 'hidden' });
        assert.equal(await staff.locator('[data-pos-quantity]').count(), 0);
        assert.deepEqual(errors, []);
        console.log('PASS: compact landing, mobile dashboard priority, live order arrival and manual refresh, quick cash, guided credit, and receipt tab.');
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exitCode = 1; });
