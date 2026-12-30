const assert = require('node:assert/strict');
const path = require('node:path');
const { chromium } = require(process.env.PLAYWRIGHT_MODULE || 'playwright');

const baseURL = process.env.QA_BASE_URL;
const output = process.env.QA_OUTPUT;
assert(baseURL && ['127.0.0.1', 'localhost'].includes(new URL(baseURL).hostname));
assert(process.env.APP_ENV === 'testing' && process.env.DB_DATABASE?.includes('warbun-qa-'));
assert(output?.includes('warbun-qa-'));

const routes = {
    '/dashboard': 1, '/pos/history': 1, '/orders': 1, '/payments': 1, '/refunds': 1, '/shifts': 1,
    '/products': 1, '/categories': 1, '/product-types': 1, '/brands': 1, '/units': 1, '/suppliers': 1,
    '/inventory': 2, '/stock-opnames': 1, '/customers': 1, '/customers/1': 2, '/debt': 1, '/users': 1, '/audit': 1,
    '/reports/sales': 2, '/reports/inventory': 1, '/reports/debt': 1, '/reports/payments': 1, '/reports/staff': 2,
};

(async () => {
    const browser = await chromium.launch({ channel: 'chrome' });
    try {
        const page = await browser.newPage({ baseURL, viewport: { width: 1440, height: 960 } });
        const errors = [];
        page.on('pageerror', error => errors.push(error.message));
        page.on('dialog', async dialog => { errors.push(dialog.message()); await dialog.dismiss(); });
        await page.goto('/login');
        await page.locator('[name=email]').fill('owner@warbun.local');
        await page.locator('[name=password]').fill('password');
        await page.locator('form[action$="/login"] button[type=submit]').click();
        await page.waitForURL('**/dashboard');

        for (const [url, count] of Object.entries(routes)) {
            assert.equal((await page.goto(url)).status(), 200, url);
            await page.locator('.dt-container').nth(count - 1).waitFor();
            assert.equal(await page.locator('main .dt-container').count(), count, url);
            for (const width of [1440, 390]) {
                await page.setViewportSize({ width, height: 960 });
                assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1), `${url} at ${width}px`);
            }
        }

        await page.setViewportSize({ width: 1440, height: 960 });
        await page.goto('/products');
        const products = page.locator('main .dt-container');
        await products.waitFor();
        const search = page.locator('main form input[name="search"]');
        const rows = products.locator('tbody tr');
        await page.screenshot({ path: path.join(output, 'cms-products-datatable.png') });
        await products.locator('.dt-paging-button.next').click();
        await page.waitForURL(url => url.searchParams.get('page') === '2');
        const sellPrice = products.locator('thead th').nth(4);
        await sellPrice.locator('[tabindex="0"]').press('Enter');
        await page.waitForURL(url => url.searchParams.get('table_column') === '4' && url.searchParams.get('table_order') === 'asc');
        const prices = await rows.locator('td:nth-child(5)').allTextContents();
        const amounts = prices.map(price => Number(price.replace(/[^0-9]/g, '')));
        assert.deepEqual(amounts, [...amounts].sort((a, b) => a - b));
        await search.fill('Indomie');
        await page.waitForURL(url => url.searchParams.get('table_search') === 'Indomie');
        assert((await rows.allTextContents()).every(row => /Indomie/.test(row)));
        assert.match(await page.locator('[data-cms-table-count]').innerText(), new RegExp(`^${await rows.count()} `));
        await page.reload();
        assert.equal(await search.inputValue(), 'Indomie');
        await rows.first().locator('a[href*="/edit"]').click();
        await page.waitForURL('**/edit');

        await page.evaluate(() => localStorage.setItem('warbun_theme', 'dark'));
        await page.setViewportSize({ width: 390, height: 844 });
        await page.goto('/products');
        await products.waitFor();
        await products.locator('.cms-table-sort select').selectOption('0:asc');
        await page.waitForURL(url => url.searchParams.get('table_column') === '0');
        await page.screenshot({ path: path.join(output, 'cms-products-datatable-mobile-dark.png') });
        await search.fill('no-such-product-in-fixture');
        await products.locator('.dt-empty').waitFor();
        assert.equal(await rows.count(), 1);

        await page.route('**/products?*', route => {
            if (route.request().headers()['x-warbun-table'] === '1') return route.abort();
            return route.continue();
        });
        await search.fill('Kapal Api');
        await page.getByRole('alert').filter({ hasText: /Tabel gagal|Could not load/ }).waitFor();
        await page.unroute('**/products?*');
        await page.locator('.cms-table-error button').click();
        await page.waitForURL(url => url.searchParams.get('table_search') === 'Kapal Api');
        assert.match(await rows.first().innerText(), /Kapal Api/);

        await page.setViewportSize({ width: 1440, height: 960 });
        await page.evaluate(() => localStorage.setItem('warbun_theme', 'light'));
        await page.goto('/inventory');
        const stockProduct = await page.locator('#adjustModal-product_id option').filter({ hasText: /\(IND-001\)/ }).getAttribute('value');
        const stockCsrf = await page.locator('#adjustModal [name=_token]').inputValue();
        const adjustment = await page.request.post('/inventory/adjust', {
            form: { _token: stockCsrf, product_id: stockProduct, new_quantity: '0', reason: 'QA empty stock' },
            maxRedirects: 0,
        });
        assert.equal(adjustment.status(), 302);
        await page.goto('/dashboard');
        await page.locator('a[href$="stock_status=restock#stock-summary"]').click();
        assert.equal(new URL(page.url()).searchParams.get('stock_status'), 'restock');
        const restock = page.locator('#stock-summary');
        await restock.locator('.dt-container').waitFor();
        const restockRow = restock.locator(`[data-stock-product="${stockProduct}"]`);
        assert.match(await restockRow.innerText(), /Indomie Goreng/);
        await page.screenshot({ path: path.join(output, 'inventory-restock-light.png') });

        await page.locator('.inventory-stock-filters a[href$="stock_status=out#stock-summary"]').click();
        assert.equal(new URL(page.url()).searchParams.get('stock_status'), 'out');
        const stockLink = restockRow.locator('[data-inventory-stock-in]');
        await stockLink.press('Enter');
        const receive = page.locator('#stockInModal');
        assert(await receive.isVisible());
        assert.equal(await receive.locator('[name=product_id]').inputValue(), stockProduct);
        assert(await receive.locator('[name=quantity]').evaluate(field => field === document.activeElement));
        await page.keyboard.press('Escape');
        await receive.waitFor({ state: 'hidden' });
        assert(await stockLink.evaluate(button => button === document.activeElement));

        await page.evaluate(() => localStorage.setItem('warbun_theme', 'dark'));
        await page.setViewportSize({ width: 390, height: 844 });
        await page.reload();
        await stockLink.click();
        await receive.locator('[name=quantity]').fill('0');
        await receive.locator('[name=reason]').fill('QA restock receipt');
        await receive.locator('form').evaluate(form => { form.noValidate = true; });
        await receive.locator('button[type=submit]').click();
        await receive.locator('[data-stock-in-errors]').waitFor();
        assert.equal(await receive.locator('[name=product_id]').inputValue(), stockProduct);
        assert.equal(await receive.locator('[name=reason]').inputValue(), 'QA restock receipt');
        await page.screenshot({ path: path.join(output, 'inventory-restock-correction-dark-mobile.png') });
        await receive.locator('[name=quantity]').fill('500');
        await receive.locator('[name=unit_cost]').fill('2500.25');
        await receive.locator('button[type=submit]').click();
        await receive.waitFor({ state: 'hidden' });
        assert.equal(new URL(page.url()).searchParams.get('stock_status'), 'out');
        assert.equal(await restockRow.count(), 0);
        await page.locator('main [role=status]').filter({ hasText: /Stok/ }).waitFor();

        await page.setViewportSize({ width: 1440, height: 960 });
        await page.goto('/stock-opnames');
        const stockTable = page.locator('.dt-container');
        const form = page.locator('form').filter({ has: stockTable });
        const payload = () => form.evaluate(form => Array.from(new FormData(form).entries()).sort());
        const row = stockTable.locator('[data-opname-row]').filter({hasText: 'Indomie Goreng'});
        const physicalStock = row.locator('[data-opname-quantity]');
        const productSku = await row.locator('.opname-product small').innerText();
        const recordedStock = Number(await row.getAttribute('data-expected'));
        const findProduct = form.locator('[data-opname-search]');
        const submit = form.locator('[data-opname-submit]');
        assert.equal(await physicalStock.inputValue(), '');
        assert(await submit.isDisabled());
        await findProduct.fill('no-stocktake-match');
        assert(await form.locator('[data-opname-empty]').isVisible());
        await findProduct.fill(productSku);
        assert.equal(await stockTable.locator('[data-opname-row]:visible').count(), 1);
        await physicalStock.fill('0');
        assert.equal(Number(await row.locator('[data-opname-difference]').textContent()), -recordedStock);
        await findProduct.clear();
        const beforeSort = await payload();
        assert.equal(beforeSort.filter(([name]) => name.endsWith('[physical_stock]')).length, 1);
        await stockTable.locator('thead th').first().click();
        assert.deepEqual(await payload(), beforeSort);
        assert.equal(await stockTable.locator('.dt-search, .dt-paging').count(), 0);

        await page.setViewportSize({ width: 390, height: 844 });
        await form.locator('[data-opname-filter]').selectOption('different');
        assert.equal(await stockTable.locator('[data-opname-row]:visible').count(), 1);
        await physicalStock.press('Enter');
        const reason = form.locator('[name=reason]');
        assert(await reason.evaluate(input => input === document.activeElement));
        await page.screenshot({ path: path.join(output, 'stock-opname-mobile-dark.png') });
        await reason.fill('QA partial stock count');
        await submit.click();
        await page.waitForURL('**/stock-opnames#opname-history');
        const record = page.locator('.opname-record').filter({hasText: 'QA partial stock count'});
        assert.equal(await record.getAttribute('open'), null);
        await record.locator('summary').click();
        assert.equal(await record.locator('.opname-record-lines li').count(), 1);
        assert.match(await record.locator('.opname-record-lines li').innerText(), /Indomie Goreng/);
        assert.equal(Number(await row.getAttribute('data-expected')), recordedStock);
        await record.locator('form button').click();
        await page.waitForURL('**/stock-opnames?*#opname-*');
        assert.equal(Number(await row.getAttribute('data-expected')), 0);
        assert(await record.locator('[data-transaction-status=completed]').isVisible());

        const noScript = await browser.newContext({
            baseURL, javaScriptEnabled: false, storageState: await page.context().storageState(),
        });
        const fallback = await noScript.newPage();
        await fallback.goto('/products');
        await fallback.locator('[data-table-fallback] a[href*="page=2"]:visible').first().click();
        assert.match(fallback.url(), /page=2/);
        assert.equal(await fallback.locator('table[data-table-page="2"]').count(), 1);
        assert.deepEqual(errors, []);
        const tableCount = Object.values(routes).reduce((total, count) => total + count, 0);
        console.log(`PASS: ${Object.keys(routes).length} CMS routes, ${tableCount} DataTables, server search and sorting, mobile ordering, error recovery, and partial stock count search, keyboard, submission, and approval.`);
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exitCode = 1; });
