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
        const page = await browser.newPage({ baseURL, viewport: { width: 1440, height: 960 } });
        const errors = [];
        page.on('pageerror', error => errors.push(error.message));
        const headers = { Accept: 'text/html', 'X-Requested-With': 'XMLHttpRequest', 'X-Warbun-Workspace': '1' };

        async function login(tab, email) {
            await tab.goto('/login');
            await tab.locator('[name=email]').fill(email);
            await tab.locator('[name=password]').fill('password');
            await tab.locator('form[action$="/login"] button[type=submit]').click();
            await tab.waitForURL('**/dashboard');
        }

        await login(page, 'owner@warbun.local');
        await page.evaluate(() => { window.workspaceDocument = true; });
        const checkDocument = async () => assert.equal(await page.evaluate(() => window.workspaceDocument), true);
        await page.locator('.dashboard-attention a[href*="status=pending"]').click();
        await page.waitForURL('**/orders?status=pending');
        await page.locator('.page-heading a[href$="/orders/monitor"]').click();
        await page.waitForURL('**/orders/monitor');

        await page.setViewportSize({ width: 390, height: 844 });
        const pendingOrder = page.locator('.monitor-order[data-monitor-source="online"]').filter({
            has: page.locator('.monitor-order-info [data-transaction-status="pending"]'),
        }).first();
        const row = page.locator('#' + await pendingOrder.getAttribute('id'));
        const details = row.locator('details');
        const prepare = row.getByRole('button', { name: 'Mulai siapkan', exact: true });
        const toast = page.locator('[data-workspace-toast]');
        assert.equal(await details.evaluate(element => element.open), false);
        await row.getByRole('button', { name: 'Konfirmasi pesanan', exact: true }).click();
        await prepare.waitFor();
        assert(await prepare.evaluate(element => element === document.activeElement));
        await toast.waitFor();
        assert.match(await toast.innerText(), /Status pesanan diperbarui/);
        await page.screenshot({ path: path.join(output, 'monitor-toast-light-mobile.png'), animations: 'disabled' });
        await toast.getByRole('button', { name: 'Tutup notifikasi' }).click();
        assert(await toast.isHidden());
        await details.locator('summary').press('Enter');
        assert(await details.evaluate(element => element.open));
        await prepare.click();
        const ready = row.getByRole('button', { name: 'Tandai siap', exact: true });
        await ready.waitFor();
        assert(await details.evaluate(element => element.open));
        await ready.click();
        const recordPayment = row.locator('a[href$="#order-payment"]');
        await recordPayment.waitFor();
        assert.equal(await row.locator('input[name=status][value=completed]').count(), 0);
        await recordPayment.click();
        await page.waitForURL('**/orders/*#order-payment');
        assert(await page.locator('#order-payment').evaluate(form => document.activeElement === form));
        await page.goBack();
        await row.waitFor();
        for (const width of [320, 390, 834, 1440]) {
            await page.setViewportSize({ width, height: 880 });
            for (const theme of ['light', 'dark']) {
                await page.locator('html').evaluate((html, theme) => { html.dataset.theme = theme; }, theme);
                assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth));
                await page.evaluate(() => window.scrollTo(0, 0));
                const visibleOptions = await page.locator('.monitor-status-option').evaluateAll(options => options.filter(option => {
                    const bounds = option.getBoundingClientRect();
                    return bounds.top >= 0 && bounds.bottom <= innerHeight && bounds.left >= 0 && bounds.right <= innerWidth;
                }).length);
                assert.equal(visibleOptions, 8, `Status filters fit at ${width}px in ${theme} mode`);
                if ([320, 1440].includes(width)) {
                    await page.screenshot({ path: path.join(output, `monitor-${theme}-${width}.png`), animations: 'disabled', fullPage: true });
                }
            }
        }
        const customer = await row.locator('h2').innerText();
        const search = page.locator('#monitor-search');
        const readyFilter = page.locator('.monitor-status-option[value="ready"]');
        assert.equal(await page.locator('.monitor-filters button:visible').count(), 8);
        assert.equal(await page.locator('.monitor-filters input[type=radio]').count(), 0);
        await search.fill(customer);
        await readyFilter.click();
        await page.waitForURL(url => url.searchParams.get('status') === 'ready' && url.searchParams.get('search') === customer);
        await row.waitFor();
        assert.equal(await readyFilter.getAttribute('aria-pressed'), 'true');
        await page.goBack();
        await page.locator('.monitor-status-option[value="active"][aria-pressed="true"]').waitFor();
        await search.fill('no-monitor-order-matches');
        await page.waitForURL(url => url.searchParams.get('search') === 'no-monitor-order-matches');
        await page.locator('.monitor-empty').waitFor();
        assert(await search.evaluate(input => input === document.activeElement));
        await search.clear();
        await search.press('Enter');
        await page.waitForURL(url => url.searchParams.get('search') === '');
        await row.waitFor();

        const delayedSearch = url => url.searchParams.get('search') === 'initial-lookup';
        let releaseSearch;
        const heldSearch = new Promise(resolve => { releaseSearch = resolve; });
        await page.route(delayedSearch, async route => {
            await heldSearch;
            await route.continue();
        }, { times: 1 });
        const requested = page.waitForRequest(request => delayedSearch(new URL(request.url())));
        await search.fill('initial-lookup');
        try {
            await requested;
            await search.fill(customer);
        } finally {
            releaseSearch();
        }
        await page.waitForURL(url => url.searchParams.get('search') === customer);
        assert.equal(await search.inputValue(), customer);
        assert(await search.evaluate(input => input === document.activeElement));
        await checkDocument();

        await page.setViewportSize({ width: 1440, height: 960 });
        const brandsGroup = page.locator('.desktop-sidebar [data-nav-group="master-data"]');
        await brandsGroup.locator(':scope > summary').click();
        await brandsGroup.locator('a[href$="/brands"]').click();
        await page.waitForURL('**/brands');
        const refused = await page.request.post('/brands', {
            headers,
            form: { name: 'Missing token fixture', is_active: '1' },
            maxRedirects: 0,
        });
        assert.equal(refused.status(), 419, 'Browser QA must exercise the real CSRF middleware');

        const addBrand = page.locator('main a[href$="/brands/create"]');
        await addBrand.click();
        const brandForm = page.locator('form[action$="/brands"][method="POST"]');
        const name = brandForm.locator('[name="name"]');
        const save = brandForm.locator('button[type="submit"]');
        await name.fill('Workspace QA brand');
        let posts = 0;
        let release;
        const hold = new Promise(resolve => { release = resolve; });
        const delayPost = async route => {
            if (route.request().method() === 'POST') { posts++; await hold; }
            await route.continue();
        };
        await page.route('**/brands', delayPost);
        try {
            await save.click();
            assert(await save.isDisabled());
            await brandForm.evaluate(form => form.requestSubmit());
        } finally { release(); }
        await page.waitForURL('**/brands');
        await page.locator('tbody tr').filter({ hasText: 'Workspace QA brand' }).waitFor();
        await toast.filter({ hasText: 'Merek' }).waitFor();
        assert.equal(posts, 1);
        await page.unroute('**/brands', delayPost);
        await checkDocument();

        await addBrand.click();
        await name.fill('Workspace QA brand');
        await save.click();
        await page.locator('[data-workspace-feedback][role="alert"]').waitFor();
        assert.equal(await name.inputValue(), 'Workspace QA brand');

        await name.fill('Interrupted QA brand');
        let attempts = 0;
        const failedPost = async route => {
            if (route.request().method() !== 'POST') return route.continue();
            attempts++;
            const saved = await route.fetch({ maxRedirects: 0 });
            assert.equal(saved.status(), 204);
            await route.abort();
        };
        await page.route('**/brands', failedPost);
        await save.click();
        const banner = page.locator('.workspace-request-error');
        await banner.waitFor();
        assert.match(await banner.innerText(), /Cek data terbaru/);
        assert.equal(await name.inputValue(), 'Interrupted QA brand');
        await save.click();
        assert.equal(attempts, 1);
        await page.screenshot({ path: path.join(output, 'workspace-uncertain-write-desktop.png') });
        await page.unroute('**/brands', failedPost);
        await checkDocument();

        await page.locator('[data-workspace-recheck]').click();
        await page.locator('[data-workspace-request]').waitFor({ state: 'hidden' });
        await name.fill('QA brand with unavailable result');
        let followupFailed = false;
        const failResult = async route => {
            if (route.request().method() === 'POST') {
                const response = await route.fetch({ maxRedirects: 0 });
                assert.equal(response.status(), 204);
                return route.fulfill({ response });
            }
            if (!followupFailed && route.request().headers()['x-warbun-workspace'] === '1') {
                followupFailed = true;
                return route.fulfill({ status: 503, body: 'Temporarily unavailable' });
            }
            return route.continue();
        };
        await page.route('**/brands', failResult);
        const unavailable = page.waitForResponse(response => new URL(response.url()).pathname === '/brands' && response.status() === 503);
        await save.click();
        await unavailable;
        await banner.waitFor();
        assert.match(await banner.innerText(), /Cek data terbaru/);
        await page.locator('[data-workspace-recheck]').click();
        await page.waitForURL('**/brands');
        await page.locator('tbody tr').filter({ hasText: 'QA brand with unavailable result' }).waitFor();
        await checkDocument();
        await page.unroute('**/brands', failResult);

        const cashier = await browser.newPage({ baseURL });
        await login(cashier, 'kasir@warbun.local');
        const token = await cashier.locator('meta[name="csrf-token"]').getAttribute('content');
        const denied = await cashier.request.post('/brands', {
            headers,
            form: { _token: token, name: 'Unauthorized QA brand', is_active: '1' },
        });
        assert.equal(denied.status(), 403);
        const afterInterruption = await page.request.get('/brands?table_search=Interrupted+QA+brand', { headers: { 'X-Warbun-Table': '1' } });
        assert.match(await afterInterruption.text(), /data-table-total="1"/);
        const noUnauthorizedWrite = await page.request.get('/brands?table_search=Unauthorized+QA+brand', { headers: { 'X-Warbun-Table': '1' } });
        assert.match(await noUnauthorizedWrite.text(), /data-table-total="0"/);
        await page.context().clearCookies();
        await page.locator('.desktop-sidebar .workspace-brand').click();
        await page.waitForURL('**/login');
        assert.deepEqual(errors, []);
        console.log('PASS: same-document navigation, order actions and history, native CSRF, role checks, validation, and duplicate-action guards.');
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exitCode = 1; });
