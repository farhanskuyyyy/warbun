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
        const page = await browser.newPage({ baseURL, viewport: { width: 390, height: 844 }, colorScheme: 'dark', reducedMotion: 'reduce' });
        const errors = [];
        page.on('pageerror', error => errors.push(error.message));
        await page.goto('/login');
        await page.locator('[name=email]').fill('manager@warbun.local');
        await page.locator('[name=password]').fill('password');
        await page.locator('.auth-submit').click();
        await page.waitForURL(url => url.pathname !== '/login');
        const barcode = '0012345678905';
        const lookup = await page.request.get('/pos/products?search=IND-001', { headers: { Accept: 'application/json' } });
        assert(lookup.ok());
        const products = await lookup.json();
        assert.equal(products.length, 1);
        await page.goto(`/products/${products[0].id}/edit`);
        const barcodeField = page.locator('#field-barcode');
        await barcodeField.fill(barcode);
        await page.locator('form').filter({ has: barcodeField }).locator('button[type=submit]').click();
        await page.waitForURL('**/products');
        await page.goto('/inventory');
        await page.evaluate(() => { window.receivingDocument = true; });
        await page.getByRole('link', { name: 'Terima barang' }).click();
        await page.waitForURL('**/inventory/receipts/create?key=*');
        assert(await page.evaluate(() => window.receivingDocument));

        const form = page.locator('[data-stock-receipt-form]');
        const search = page.locator('#receipt-product-search');
        const lines = form.locator('.stock-receipt-line');
        const save = form.locator('[data-receipt-save]');
        assert(await save.isDisabled());
        await search.fill('Produk yang tidak ada QA');
        assert.match(await form.locator('[data-receipt-search-status]').textContent(), /Tidak ada produk/);

        await search.fill(barcode);
        await search.press('Enter');
        const first = lines.filter({ hasText: 'IND-001' });
        const firstQty = first.locator('[data-line-quantity]');
        assert(await firstQty.evaluate(input => input === document.activeElement));
        assert.equal(await firstQty.inputValue(), '');
        await firstQty.fill('4');
        await firstQty.press('Enter');
        assert(await search.evaluate(input => input === document.activeElement));
        await search.fill('IND-001');
        await search.press('Enter');
        assert.equal(await lines.count(), 1);
        assert.equal(await firstQty.inputValue(), '4');
        await first.locator('[data-line-cost]').fill('1980.25');
        await search.fill('Indomie Kuah Soto');
        await page.locator('#receipt-product-results button').filter({ hasText: 'IND-002' }).click();
        const second = lines.filter({ hasText: 'IND-002' });
        await second.locator('[data-line-quantity]').fill('7');
        await search.fill('Aqua 600ml');
        await search.press('Enter');
        await lines.filter({ hasText: 'AQU-001' }).getByRole('button', { name: /Hapus Aqua/ }).click();
        assert.equal(await lines.count(), 2);
        assert(await search.evaluate(input => input === document.activeElement));
        const supplier = page.locator('#receipt-supplier');
        const supplierId = await supplier.locator('option').nth(1).getAttribute('value');
        await supplier.selectOption(supplierId);
        await page.locator('#receipt-reference').fill('QA-MULTI-001');
        await page.locator('#receipt-notes').fill('Dua barang dari satu nota.');
        const createUrl = page.url();
        await page.reload();
        assert.equal(await firstQty.inputValue(), '4');
        assert.equal(await second.locator('[data-line-quantity]').inputValue(), '7');
        assert.equal(await supplier.inputValue(), supplierId);
        assert.equal(await page.locator('#receipt-reference').inputValue(), 'QA-MULTI-001');

        for (const [width, theme] of [[320, 'dark'], [390, 'dark'], [834, 'light'], [1440, 'light']]) {
            await page.setViewportSize({ width, height: 844 });
            await page.emulateMedia({ colorScheme: theme });
            assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
            const remove = await first.locator('[data-line-remove]').boundingBox();
            assert(remove.width >= 44 && remove.height >= 44);
            const icon = await first.locator('[data-line-remove] svg').evaluate(element => element.getBBox().width);
            assert(icon > 0);
            await page.screenshot({ path: path.join(output, `receive-${width}-${theme}.png`), fullPage: true, animations: 'disabled' });
        }

        await second.locator('[data-line-quantity]').fill('0');
        await form.evaluate(element => { element.noValidate = true; });
        await save.click();
        await page.locator('[data-workspace-feedback]').waitFor();
        assert.equal(page.url(), createUrl);
        assert.equal(await firstQty.inputValue(), '4');
        assert.equal(await second.locator('[data-line-quantity]').inputValue(), '0');
        assert.equal(await page.locator('#receipt-notes').inputValue(), 'Dua barang dari satu nota.');
        await second.locator('[data-line-quantity]').fill('7');

        await page.setViewportSize({ width: 390, height: 844 });
        await page.emulateMedia({ colorScheme: 'dark' });
        let receivingRequests = 0;
        await page.route('**/inventory/receipts', async route => {
            receivingRequests++;
            if (receivingRequests === 1) {
                await route.abort('failed');
                return;
            }
            const response = await route.fetch();
            assert.equal(response.status(), 204);
            await route.abort('failed');
        });
        await save.click();
        const recheck = page.locator('[data-workspace-recheck]');
        await recheck.waitFor();
        await form.evaluate(element => { element.dataset.qaDraft = 'before-recheck'; });
        await recheck.click();
        await page.waitForFunction(() => !document.querySelector('[data-stock-receipt-form]')?.dataset.qaDraft);
        await recheck.waitFor({ state: 'hidden' });
        assert.equal(page.url(), createUrl);
        assert.equal(await firstQty.inputValue(), '4');
        assert.equal(await second.locator('[data-line-quantity]').inputValue(), '7');
        await save.click();
        await recheck.waitFor();
        await recheck.click();
        await page.waitForURL(/\/inventory\/receipts\/\d+$/);
        const receiptUrl = page.url();
        const receipt = page.locator('.stock-receipt-record');
        assert.equal(receivingRequests, 2);
        assert.match(await receipt.textContent(), /QA-MULTI-001/);
        const movements = receipt.locator('tbody tr');
        assert.equal(await movements.count(), 2);
        assert.match(await movements.filter({ hasText: 'IND-001' }).innerText(), /\+4[\s\S]*1\.980,25/);
        assert.match(await movements.filter({ hasText: 'IND-002' }).innerText(), /\+7/);
        assert(await page.evaluate(() => !Object.keys(sessionStorage).some(key => key.startsWith('warbun_stock_receipt_'))));
        await page.locator('[data-workspace-toast] button').click();
        await page.screenshot({ path: path.join(output, 'receipt-390-dark.png'), fullPage: true, animations: 'disabled' });
        await page.goto('/inventory');
        const historyLink = page.locator(`a[href="${receiptUrl}"]`).first();
        await historyLink.waitFor();
        await historyLink.click();
        await page.waitForURL(receiptUrl);
        assert.deepEqual(errors, []);
        console.log('PASS: pencarian dan keyboard, draft, validasi, dua produk, satu simpan saat respons terputus, dan riwayat penerimaan.');
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exitCode = 1; });
