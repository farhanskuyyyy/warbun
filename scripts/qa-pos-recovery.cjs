const assert = require('node:assert/strict');
const path = require('node:path');
const playwright = require(process.env.PLAYWRIGHT_MODULE || 'playwright');

const baseURL = process.env.QA_BASE_URL;
const output = process.env.QA_OUTPUT;
const engine = process.env.QA_BROWSER || 'chromium';
assert(baseURL && ['127.0.0.1', 'localhost'].includes(new URL(baseURL).hostname));
assert(process.env.APP_ENV === 'testing' && process.env.DB_DATABASE?.includes('warbun-qa-'));
assert(output?.includes('warbun-qa-') && ['chromium', 'webkit'].includes(engine));

(async () => {
    const browser = await playwright[engine].launch(engine === 'chromium' ? { channel: 'chrome' } : {});
    try {
        const context = await browser.newContext({ baseURL, viewport: { width: 390, height: 660 }, reducedMotion: 'reduce' });
        const page = await context.newPage();
        const errors = [];
        const submissions = [];
        page.on('pageerror', error => errors.push(error.message));
        page.on('request', request => {
            if (new URL(request.url()).pathname === '/pos/process-sale') submissions.push(request.postDataJSON());
        });
        const recovery = page.locator('#pos-sale-recovery');
        const check = recovery.locator('[data-pos-recovery-check]');
        const retry = recovery.locator('[data-pos-recovery-retry]');
        const receiptLink = recovery.locator('[data-pos-recovery-receipt]');
        const nextSale = recovery.locator('[data-pos-recovery-continue]');
        const bannerMessage = recovery.getByRole('status');
        const getStock = async () => {
            const response = await page.request.get('/pos/products?search=Energen');
            const [product] = await response.json();
            return product.current_stock;
        };
        async function screenshot(name) {
            assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
            await page.screenshot({ path: path.join(output, name + '.png'), animations: 'disabled' });
        }
        async function prepareSale() {
            await page.locator('#productSearch').fill('Energen');
            await page.waitForFunction(() => document.querySelectorAll('#productList [data-pos-quick-add]').length === 1);
            await page.locator('#productList [data-pos-quick-add]').click();
            await page.locator('[data-pos-cart-toggle]').click();
            await page.locator('[data-pos-checkout-open]').click();
            await page.locator('#pos-checkout-dialog [data-pos-guided-checkout]').waitFor();
            await page.locator('#paidAmount').fill('5000');
        }
        async function verifyReceipt() {
            const [receipt] = await Promise.all([context.waitForEvent('page'), receiptLink.click()]);
            await receipt.waitForURL(/\/pos\/receipt\/\d+/);
            assert.equal(new URL(receipt.url()).searchParams.has('print'), false);
            assert.match(await receipt.locator('.receipt-totals').innerText(), /Kembalian\s+Rp 2\.500/);
            await receipt.close();
        }

        await page.goto('/login');
        await page.locator('[name=email]').fill('kasir@warbun.local');
        await page.locator('[name=password]').fill('password');
        await page.locator('.auth-submit').click();
        await page.waitForURL('**/dashboard');
        await page.goto('/pos');
        await page.locator('[name=opening_cash]').fill('10000');
        await page.locator('form[action$="/pos/open-shift"] button').click();
        await page.locator('[name=opening_cash]').waitFor({ state: 'detached' });
        const stock = await getStock();

        await prepareSale();
        let committed = false;
        await page.route('**/pos/process-sale', async route => {
            const response = await route.fetch();
            committed = response.ok();
            await route.abort();
        }, { times: 1 });
        await page.locator('#payBtn').click();
        await recovery.waitFor();
        assert(committed);
        assert.equal(await getStock(), stock - 1);
        await page.reload();
        await recovery.waitFor();
        assert(await page.locator('.pos-workbench').evaluate(element => element.inert));
        assert(await page.locator('[data-pos-cart-toggle]').isHidden());
        await page.route('**/pos/sale-status', route => route.fulfill({ status: 503, json: {} }), { times: 1 });
        await check.click();
        await bannerMessage.filter({ hasText: /Periksa koneksi/ }).waitFor();
        assert(await retry.isHidden());
        await check.click();
        await receiptLink.waitFor();
        await screenshot('recovered-after-refresh');
        await verifyReceipt();
        assert.equal(submissions.length, 1, 'Recovery of a committed sale performs no further payment POST');
        assert.equal(await getStock(), stock - 1);
        await nextSale.click();
        assert(await recovery.isHidden());
        assert.equal(await page.locator('.pos-workbench').evaluate(element => element.inert), false);

        await prepareSale();
        await page.route('**/pos/process-sale', route => route.abort(), { times: 1 });
        await page.locator('#payBtn').click();
        await recovery.waitFor();
        assert.equal(await getStock(), stock - 1);
        await page.reload();
        await recovery.waitFor();
        await check.click();
        await retry.waitFor();
        await page.setViewportSize({ width: 320, height: 660 });
        await page.locator('.workspace-header [data-theme-toggle]').click();
        await screenshot('replay-after-refresh');
        await retry.click();
        await receiptLink.waitFor();
        await verifyReceipt();
        assert.equal(submissions.length, 3);
        assert.deepEqual(submissions[1], submissions[2]);
        assert.notEqual(submissions[0].request_key, submissions[1].request_key);
        assert.equal(await getStock(), stock - 2);
        await nextSale.click();
        await page.reload();
        assert(await recovery.isHidden());
        assert.deepEqual(errors, []);
        console.log(`PASS ${engine}: read-only recovery after a committed sale, failed status checks, and identical replay after a request failed before commit.`);
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exitCode = 1; });
