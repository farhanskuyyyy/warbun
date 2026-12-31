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
const actionRoutes = {
    '/pos/history': 'a.table-action[href*="/pos/receipt/"]',
    '/orders': '.crud-action-view',
    '/payments': '.crud-action-view',
    '/products': '.crud-action-view, .crud-action-edit, .crud-action-delete',
    '/categories': '.crud-action-edit, .crud-action-delete',
    '/product-types': '.crud-action-edit, .crud-action-delete',
    '/brands': '.crud-action-edit, .crud-action-delete',
    '/units': '.crud-action-edit, .crud-action-delete',
    '/suppliers': '.crud-action-edit, .crud-action-delete',
    '/inventory': '[data-inventory-stock-in].table-action',
    '/customers': '.crud-action-view, .crud-action-edit',
    '/users': '.crud-action-edit',
    '/audit': '.crud-action-view',
};

async function actionStyles(actions) {
    return actions.evaluateAll(elements => {
        const context = document.createElement('canvas').getContext('2d');
        function luminance(color) {
            context.fillStyle = color;
            context.fillRect(0, 0, 1, 1);
            const channels = [...context.getImageData(0, 0, 1, 1).data].slice(0, 3).map(channel => {
                const value = channel / 255;
                return value <= 0.04045 ? value / 12.92 : ((value + 0.055) / 1.055) ** 2.4;
            });
            return channels[0] * 0.2126 + channels[1] * 0.7152 + channels[2] * 0.0722;
        }
        return elements.map(element => {
            const { width, height } = element.getBoundingClientRect();
            const styles = getComputedStyle(element);
            const border = luminance(styles.borderTopColor);
            const background = luminance(styles.backgroundColor);
            const ratio = (Math.max(border, background) + 0.05) / (Math.min(border, background) + 0.05);
            return { width, height, ratio, border: styles.borderTopWidth, color: styles.color };
        });
    });
}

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

        const trend = page.locator('.dashboard-trend');
        await trend.waitFor();
        assert.equal(await trend.locator('li').count(), 7);
        assert.equal(await page.locator('.dashboard-today-sales dd').innerText(), await trend.locator('li').last().locator('strong').innerText());
        assert.match(await page.locator('.dashboard-attention a[href*="status=pending"]').getAttribute('href'), /orders\?status=pending/);
        await page.screenshot({ path: path.join(output, 'dashboard-overview-1440-light.png'), fullPage: true });

        await page.goto('/orders');
        await page.locator('.dt-container').waitFor();
        const orderRows = page.locator('.cms-data-table tbody tr');
        const orderRow = orderRows.first();
        const orderCell = orderRow.locator('td').first();
        const tableFooter = page.locator('.dt-layout-row').filter({ has: page.locator('.dt-info') });
        assert(await tableFooter.locator('.dt-length').isVisible());
        await page.screenshot({ path: path.join(output, 'cms-orders-1440-light.png') });
        await page.locator('.dt-search input').fill('rani');
        await page.waitForURL(url => url.searchParams.get('table_search') === 'rani');
        await page.locator('select[name="status"]').selectOption('ready');
        await page.locator('form.record-filters button[type=submit]').click();
        await page.waitForURL(url => url.searchParams.get('status') === 'ready' && url.searchParams.get('table_search') === 'rani');
        assert.match(await orderRow.innerText(), /Demo Mbak Rani/);
        await page.evaluate(() => localStorage.setItem('warbun_theme', 'dark'));
        await page.goto('/orders');
        await page.locator('.dt-container').waitFor();
        const normalColor = await orderCell.evaluate(cell => getComputedStyle(cell).backgroundColor);
        await orderRow.hover();
        const hovered = await orderCell.evaluate(cell => {
            const { backgroundColor, color } = getComputedStyle(cell);
            const canvas = document.createElement('canvas');
            const ctx = canvas.getContext('2d');
            const luminance = color => {
                ctx.clearRect(0, 0, 1, 1);
                ctx.fillStyle = color;
                ctx.fillRect(0, 0, 1, 1);
                const rgb = Array.from(ctx.getImageData(0, 0, 1, 1).data).slice(0, 3).map(channel => {
                    const value = channel / 255;
                    return value <= 0.04045 ? value / 12.92 : ((value + 0.055) / 1.055) ** 2.4;
                });
                return rgb[0] * 0.2126 + rgb[1] * 0.7152 + rgb[2] * 0.0722;
            };
            const background = luminance(backgroundColor);
            const foreground = luminance(color);
            return { backgroundColor, contrast: (foreground + 0.05) / (background + 0.05) };
        });
        assert.notEqual(normalColor, hovered.backgroundColor);
        assert(hovered.contrast >= 4.5, 'Dark-mode table hover must keep text legible');
        await page.screenshot({ path: path.join(output, 'cms-orders-hover-1440-dark.png') });

        await page.setViewportSize({ width: 320, height: 844 });
        assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
        const menu = await page.locator('.mobile-menu-button').boundingBox();
        const mode = await page.locator('.workspace-mode-switch > summary').boundingBox();
        assert(menu.x + menu.width + 4 <= mode.x, 'Menu and display mode must have separate tap targets at 320px');
        assert.equal(await orderRow.evaluate(row => getComputedStyle(row).display), 'grid');
        await page.screenshot({ path: path.join(output, 'cms-orders-320-dark.png') });
        await page.goto('/dashboard');
        assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
        await page.screenshot({ path: path.join(output, 'dashboard-overview-320-dark.png'), fullPage: true });

        await page.setViewportSize({ width: 1440, height: 960 });
        await page.goto('/pos/history');
        const history = page.locator('.sales-history-frame');
        const historyFilters = history.locator('[data-cms-table-filters]');
        const historySearch = history.locator('.dt-search input');
        await historySearch.waitFor();
        const historyToolbar = history.locator('.dt-layout-row').filter({ has: page.locator('[data-cms-table-filters]') });
        assert.equal(await historyToolbar.locator('.dt-search').count(), 1);
        assert.equal(await history.evaluate(frame => getComputedStyle(frame).borderTopWidth), '0px');
        const historyCells = history.locator('tbody tr').first().locator('td');
        assert.equal(await historyCells.first().evaluate(cell => getComputedStyle(cell).borderInlineStartWidth), '0px');
        assert.equal(await historyCells.last().evaluate(cell => getComputedStyle(cell).borderInlineEndWidth), '0px');
        const date = (await history.locator('tbody time').first().getAttribute('datetime')).slice(0, 10);
        await historySearch.fill('Demo Kasir');
        await page.waitForURL(url => url.searchParams.get('table_search') === 'Demo Kasir');
        await historyFilters.locator('[name="date_from"]').fill(date);
        await historyFilters.locator('[name="date_to"]').fill(date);
        await historyFilters.locator('button[type=submit]').click();
        await page.waitForURL(url => url.searchParams.get('date_from') === date && url.searchParams.get('date_to') === date && url.searchParams.get('table_search') === 'Demo Kasir');
        await historySearch.waitFor();
        assert((await history.locator('tbody time').count()) > 0);
        assert(await history.locator('tbody time').evaluateAll((times, date) => times.every(time => time.dateTime.startsWith(date)), date));
        await page.screenshot({ path: path.join(output, 'cms-sales-history-1440-dark.png') });
        await page.setViewportSize({ width: 320, height: 844 });
        assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
        await page.screenshot({ path: path.join(output, 'cms-sales-history-320-dark.png') });
        await page.evaluate(() => localStorage.setItem('warbun_theme', 'light'));

        for (const [url, count] of Object.entries(routes)) {
            assert.equal((await page.goto(url)).status(), 200, url);
            await page.locator('.dt-container').nth(count - 1).waitFor();
            assert.equal(await page.locator('main .dt-container').count(), count, url);
            for (const width of [1440, 390]) {
                await page.setViewportSize({ width, height: 960 });
                assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1), `${url} at ${width}px`);
            }
            if (actionRoutes[url]) {
                const table = page.locator('main .cms-data-table');
                const selectors = actionRoutes[url].split(', ');
                const actions = table.locator('tbody').locator(actionRoutes[url]);
                for (const selector of selectors) await table.locator('tbody').locator(selector).first().waitFor();
                for (const theme of ['light', 'dark']) {
                    await page.locator('html').evaluate((html, theme) => { html.dataset.theme = theme; }, theme);
                    const styles = await actionStyles(actions);
                    for (const action of styles) {
                        assert.equal(action.border, '1px', `${url} ${theme} action border`);
                        assert(action.width >= 44 && action.height >= 44, `${url} ${theme} action target`);
                        assert(action.ratio >= 3, `${url} ${theme} action border contrast ${action.ratio}`);
                    }
                    if (url === '/products') assert.equal(new Set(styles.map(action => action.color)).size, 3);
                }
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
        await page.evaluate(() => { window.workspaceDocument = true; });
        await page.locator('a[href$="stock_status=restock#stock-summary"]').click();
        await page.waitForURL('**/inventory?stock_status=restock#stock-summary');
        assert.equal(await page.evaluate(() => window.workspaceDocument), true);
        assert.equal(new URL(page.url()).searchParams.get('stock_status'), 'restock');
        const restock = page.locator('#stock-summary');
        await restock.locator('.dt-container').waitFor();
        const restockRow = restock.locator(`[data-stock-product="${stockProduct}"]`);
        assert.match(await restockRow.innerText(), /Indomie Goreng/);
        await page.screenshot({ path: path.join(output, 'inventory-restock-light.png') });

        await page.locator('.inventory-stock-filters a[href$="stock_status=out#stock-summary"]').click();
        await page.waitForURL('**/inventory?stock_status=out#stock-summary');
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
        await page.locator('[data-workspace-toast]').filter({ hasText: /Stok/ }).waitFor();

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

        await page.evaluate(() => localStorage.setItem('warbun_theme', 'light'));
        await page.setViewportSize({ width: 1440, height: 960 });
        await page.goto('/pos');
        await page.locator('[name="opening_cash"]').fill('10000');
        await page.locator('form[action$="/pos/open-shift"] button').click();
        const shiftToggle = page.locator('.pos-shift > summary');
        const closingCash = page.locator('[name="closing_cash"]');
        await shiftToggle.press('Enter');
        await page.waitForFunction(() => document.activeElement?.name === 'closing_cash');
        const previewCash = page.locator('[data-pos-shift-preview]');
        const confirmClose = page.locator('[data-pos-shift-confirm]');
        const cashSummary = page.locator('[data-pos-shift-result]');
        const shiftNote = page.locator('[name="shift_notes"]');
        await closingCash.fill('9000');
        assert(await cashSummary.isHidden());
        assert(await confirmClose.isHidden());
        await page.route('**/pos/close-shift/preview', route => route.abort(), { times: 1 });
        await previewCash.press('Enter');
        const closeError = page.locator('[data-pos-shift-error]');
        await closeError.waitFor();
        assert.equal(await closingCash.inputValue(), '9000');
        await previewCash.press('Enter');
        await cashSummary.waitFor();
        assert(await cashSummary.locator('h2').evaluate(element => element === document.activeElement));
        assert.match(await cashSummary.innerText(), /Kas kurang\s+Rp 1\.000/);
        await page.locator('[data-pos-shift-cancel]').press('Enter');
        await closingCash.waitFor({ state: 'hidden' });
        assert(await shiftToggle.evaluate(element => element === document.activeElement));
        await shiftToggle.click();
        await closingCash.fill('10000');
        await previewCash.click();
        await cashSummary.waitFor();
        assert.match(await cashSummary.innerText(), /Kas cocok\s+Rp 0/);
        assert.equal(await page.locator('html').getAttribute('data-theme'), 'light');
        await page.screenshot({ path: path.join(output, 'shift-review-desktop-light.png') });

        await closingCash.fill('9000');
        assert(await confirmClose.isHidden());
        await previewCash.click();
        await cashSummary.waitFor();
        await shiftNote.fill('QA cash recount');
        const csrf = await page.locator('[data-pos-close-shift] [name="_token"]').inputValue();
        const catalog = await page.request.get('/pos/products?search=Energen');
        const [cashSaleProduct] = await catalog.json();
        assert(cashSaleProduct?.id, 'A stocked product is required to change the shift total');
        const sale = await page.request.post('/pos/process-sale', {
            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
            data: { request_key: 'qa-shift-cash-sale', items: [{ product_id: cashSaleProduct.id, quantity: 1 }], payment_method: 'cash', paid_amount: '100000' },
        });
        assert.equal(sale.status(), 200, await sale.text());
        await confirmClose.click();
        await closeError.waitFor();
        assert.match(await closeError.innerText(), /total transaksi berubah/);
        assert.equal(await closingCash.inputValue(), '9000');
        assert.equal(await shiftNote.inputValue(), 'QA cash recount');
        assert(await confirmClose.isHidden());
        await page.locator('.workspace-header [data-theme-toggle]').click();
        await page.setViewportSize({ width: 390, height: 844 });
        await previewCash.click();
        await cashSummary.waitFor();
        assert.match(await cashSummary.innerText(), /Penerimaan tunai/);
        assert.doesNotMatch(await cashSummary.innerText(), /Penerimaan tunai\s+Rp 0\b/);
        assert.equal(await page.locator('html').getAttribute('data-theme'), 'dark');
        const mobileCart = page.locator('[data-pos-cart-toggle]');
        for (const width of [390, 320]) {
            await page.setViewportSize({ width, height: 844 });
            assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
            assert.equal(await mobileCart.evaluate(cart => getComputedStyle(cart).position), 'static');
            const cartBounds = await mobileCart.boundingBox();
            const confirmBounds = await confirmClose.boundingBox();
            assert(confirmBounds.y + confirmBounds.height <= cartBounds.y, 'The cart must leave the close-shift action reachable');
            await page.locator('.pos-shift').screenshot({ path: path.join(output, `shift-review-${width}-dark.png`) });
        }
        await confirmClose.click();
        await page.locator('.pos-shift-receipt').waitFor();
        assert(await page.locator('[name="opening_cash"]').isVisible());
        assert.equal(await mobileCart.evaluate(cart => getComputedStyle(cart).position), 'fixed');
        await page.locator('.pos-shift-receipt a').click();
        await page.locator('.shift-history-note').filter({ hasText: 'QA cash recount' }).waitFor();

        const noScript = await browser.newContext({
            baseURL, javaScriptEnabled: false, storageState: await page.context().storageState(),
        });
        const fallback = await noScript.newPage();
        await fallback.goto('/products');
        await fallback.locator('[data-table-fallback] a[href*="page=2"]:visible').first().click();
        assert.match(fallback.url(), /page=2/);
        assert.equal(await fallback.locator('table[data-table-page="2"]').count(), 1);
        await fallback.goto('/pos');
        await fallback.locator('[name="opening_cash"]').fill('0');
        await fallback.locator('form[action$="/pos/open-shift"] button').click();
        await fallback.locator('.pos-shift > summary').click();
        await fallback.locator('[name="closing_cash"]').fill('0');
        await fallback.locator('[data-pos-shift-preview]').click();
        await fallback.locator('[data-pos-shift-review-title]').waitFor();
        await fallback.locator('[data-pos-shift-confirm]').click();
        await fallback.locator('.pos-shift-receipt').waitFor();
        assert.equal(await fallback.locator('.pos-shift-receipt strong').innerText(), 'Rp 0');
        assert.deepEqual(errors, []);
        const tableCount = Object.values(routes).reduce((total, count) => total + count, 0);
        console.log(`PASS: dashboard overview, ${Object.keys(routes).length} CMS routes, ${tableCount} DataTables, dark hover, restock, partial stock count, and shift closure review.`);
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exitCode = 1; });
