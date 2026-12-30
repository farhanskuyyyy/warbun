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
        const pendingOrder = page.locator('.monitor-orders [data-monitor-source="online"].status-tone-pending').first();
        const id = await pendingOrder.getAttribute('data-monitor-id');
        await pendingOrder.locator('[data-monitor-select]').click();
        const dialog = page.locator('#monitor-detail');
        await dialog.getByRole('button', { name: 'Konfirmasi pesanan', exact: true }).click();
        await dialog.getByRole('button', { name: 'Mulai siapkan', exact: true }).waitFor();
        assert.equal(await dialog.locator('.monitor-order').getAttribute('data-monitor-id'), id);
        await page.screenshot({ path: path.join(output, 'monitor-after-save-mobile.png') });
        await page.setViewportSize({ width: 320, height: 800 });
        assert(await dialog.locator('.monitor-order footer').evaluate(footer => footer.scrollWidth <= footer.clientWidth));
        await page.keyboard.press('Escape');
        await page.locator('.monitor-filters [name="status"]').selectOption('confirmed');
        await page.locator('.monitor-filters button').click();
        await page.waitForURL(url => url.searchParams.get('status') === 'confirmed');
        await page.goBack();
        await page.waitForFunction(() => document.querySelector('.monitor-filters select').value === 'active');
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
