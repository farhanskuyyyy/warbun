const assert = require('node:assert/strict');
const path = require('node:path');
const { chromium } = require(process.env.PLAYWRIGHT_MODULE || 'playwright');

const baseURL = process.env.QA_BASE_URL;
const output = process.env.QA_OUTPUT;
assert(baseURL && ['127.0.0.1', 'localhost'].includes(new URL(baseURL).hostname));
assert(process.env.APP_ENV === 'testing' && process.env.DB_DATABASE?.includes('warbun-qa-'));
assert(output?.includes('warbun-qa-'));

async function holdRequest(page, matches, trigger, inspect, respond = route => route.continue()) {
    let release;
    const held = new Promise(resolve => { release = resolve; });
    const requests = [];
    const handler = route => {
        const request = held.then(() => respond(route));
        requests.push(request);
        return request;
    };
    await page.route(matches, handler);
    try {
        await trigger();
        await inspect();
    } finally {
        release();
        await Promise.all(requests);
        await page.unroute(matches, handler);
    }
}

(async () => {
    const browser = await chromium.launch({ channel: 'chrome' });
    const errors = [];
    try {
        const shop = await browser.newPage({ baseURL, viewport: { width: 390, height: 844 }, reducedMotion: 'reduce' });
        const staff = await browser.newPage({ baseURL, viewport: { width: 1440, height: 960 } });
        for (const page of [shop, staff]) page.on('pageerror', error => errors.push(error.message));

        const skeleton = (page, name) => page.locator('[data-skeleton="' + name + '"]');
        const capture = async (page, file) => {
            assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
            await page.screenshot({ path: path.join(output, file + '.png'), animations: 'disabled' });
        };
        async function login(page, email) {
            await page.goto('/login');
            await page.locator('[name=email]').fill(email);
            await page.locator('[name=password]').fill('password');
            await page.locator('form[action$="/login"] button[type=submit]').click();
            await page.waitForURL(url => url.pathname !== '/login');
        }

        await login(shop, 'customer@warbun.local');
        await shop.goto('/shop');
        const search = shop.locator('#product-search');
        const noMatches = 'qa-no-catalog-match';
        await holdRequest(shop, url => url.pathname === '/shop' && url.searchParams.get('search') === noMatches,
            () => search.fill(noMatches),
            async () => {
                await skeleton(shop, 'catalog').waitFor();
                assert.equal(await skeleton(shop, 'catalog').getAttribute('aria-hidden'), 'true');
                assert(await shop.locator('#shop-products').evaluate(products => products.closest('[data-skeleton-content]').inert));
                assert(await search.evaluate(input => input === document.activeElement));
                const animation = await skeleton(shop, 'catalog').locator('.skeleton-bar').first().evaluate(bar => getComputedStyle(bar).animationName);
                assert.equal(animation, 'none');
                await capture(shop, 'shop-list-loading');
            });
        await shop.locator('.catalog-empty').waitFor();
        assert.equal(await skeleton(shop, 'catalog').count(), 0);
        await shop.locator('.catalog-empty [data-catalog-clear]').click();
        const product = shop.locator('.catalog-product-image').first();
        await product.waitFor();
        const productPath = new URL(await product.getAttribute('href')).pathname;
        await holdRequest(shop, url => url.pathname === productPath, () => product.click(), async () => {
            await skeleton(shop, 'picker').waitFor();
            assert.equal(await shop.locator('[data-add-selection]').count(), 0);
            await capture(shop, 'product-picker-loading');
        });
        await shop.locator('[data-add-selection]').click();
        await shop.locator('#store-overlay').waitFor({ state: 'hidden' });
        await shop.waitForFunction(() => !history.state?.warbunOverlay);
        const toast = shop.locator('#cart-notice');
        await toast.getByRole('link', { name: 'Lihat keranjang' }).click();
        await shop.locator('#store-overlay[data-mode=cart]').waitFor();
        await shop.locator('[data-checkout-nav]').click();
        await shop.waitForFunction(() => document.getElementById('checkoutBtn')?.disabled === false);
        await holdRequest(shop, url => url.pathname === '/cart/quote',
            () => shop.locator('[name=delivery_type]').dispatchEvent('change'),
            async () => {
                await skeleton(shop, 'quote').waitFor();
                assert(await shop.locator('#checkoutBtn').isDisabled());
                await skeleton(shop, 'quote').scrollIntoViewIfNeeded();
                await capture(shop, 'cart-quote-loading');
            });
        await skeleton(shop, 'quote').waitFor({ state: 'detached' });
        await shop.waitForFunction(() => !document.getElementById('checkoutBtn').disabled);

        await login(staff, 'owner@warbun.local');
        await staff.evaluate(() => localStorage.setItem('warbun_theme', 'dark'));
        await staff.goto('/orders/monitor');
        const filter = staff.locator('.monitor-status-option[value=ready]');
        await holdRequest(staff, url => url.pathname === '/orders/monitor' && url.searchParams.get('status') === 'ready',
            () => filter.click(),
            async () => {
                await skeleton(staff, 'monitor').waitFor();
                assert(await filter.isVisible());
                assert(await staff.locator('[data-monitor-skeleton] [data-skeleton-content]').evaluate(region => region.inert));
                await capture(staff, 'monitor-loading-dark');
            });
        await staff.waitForURL(url => url.searchParams.get('status') === 'ready');
        assert.equal(await skeleton(staff, 'monitor').count(), 0);

        await staff.goto('/orders');
        const tableSearch = staff.locator('.dt-search input');
        await holdRequest(staff, url => url.pathname === '/orders' && url.searchParams.get('table_search') === 'Rani',
            () => tableSearch.fill('Rani'),
            async () => {
                await skeleton(staff, 'table').waitFor();
                assert(await staff.locator('table tbody').evaluate(body => body.inert));
                assert(await tableSearch.isVisible());
                await capture(staff, 'datatable-loading-dark');
            });
        await staff.waitForURL(url => url.searchParams.get('table_search') === 'Rani');
        await skeleton(staff, 'table').waitFor({ state: 'detached' });
        assert.equal(await staff.locator('table tbody').evaluate(body => body.inert), false);
        await holdRequest(staff, url => url.pathname === '/orders' && url.searchParams.get('table_search') === noMatches,
            () => tableSearch.fill(noMatches),
            () => skeleton(staff, 'table').waitFor(),
            route => route.fulfill({ status: 503, body: 'QA delayed failure' }));
        const tableError = staff.locator('.cms-table-error');
        await tableError.waitFor();
        assert(await staff.locator('table .dt-empty').isHidden());
        await tableError.getByRole('button').click();
        await tableError.waitFor({ state: 'hidden' });
        await staff.locator('table .dt-empty').waitFor();
        await staff.waitForURL(url => url.searchParams.get('table_search') === noMatches);

        await staff.setViewportSize({ width: 320, height: 720 });
        await staff.goto('/pos');
        const posSearch = staff.locator('#productSearch');
        await staff.locator('.pos-product-card').first().waitFor();
        await holdRequest(staff, url => url.pathname === '/pos/products' && url.searchParams.get('search') === noMatches,
            () => posSearch.fill(noMatches),
            async () => {
                await skeleton(staff, 'pos').waitFor();
                assert(await staff.locator('#productList').evaluate(list => list.inert));
                await capture(staff, 'pos-loading-dark');
            },
            route => route.fulfill({ status: 503, body: 'QA delayed failure' }));
        await staff.locator('#posCatalogError').waitFor();
        assert.equal(await skeleton(staff, 'pos').count(), 0);
        await staff.locator('#retryProductsBtn').click();
        await staff.locator('#posCatalogEmpty').waitFor();
        await staff.locator('#resetProductFilters').click();
        const posProduct = staff.locator('[data-pos-product-details]').first();
        await posProduct.click();
        const productDialog = staff.locator('#productDialog');
        assert(await productDialog.locator('footer button').isVisible());
        assert(await productDialog.locator('.dialog-content').evaluate(content => content.scrollHeight >= content.clientHeight));
        const photo = await productDialog.locator('#productDialogPhoto').boundingBox();
        const description = await productDialog.locator('#productDialogDescription').boundingBox();
        assert(photo.width > 0 && photo.x + photo.width < description.x);
        await capture(staff, 'pos-product-dialog-dark');
        await staff.keyboard.press('Escape');
        await productDialog.waitFor({ state: 'hidden' });
        assert(await posProduct.evaluate(button => button === document.activeElement));

        await staff.goto('/inventory');
        const stockOut = staff.locator('[data-open-named-modal="inventory-stock-out"]');
        await stockOut.click();
        const stockDialog = staff.locator('#stockOutModal');
        assert(await stockDialog.locator('footer button[type=submit]').isVisible());
        await capture(staff, 'stock-out-dialog-dark');
        await staff.keyboard.press('Escape');
        await stockDialog.waitFor({ state: 'hidden' });
        assert(await stockOut.evaluate(button => button === document.activeElement));

        await staff.goto('/products');
        const row = staff.locator('tbody tr').first();
        const name = await row.locator('.product-record-name .font-medium').innerText();
        const archive = row.locator('button.crud-action-delete');
        const confirmation = staff.locator('#action-confirmation');
        const mutations = [];
        staff.on('request', request => { if (request.method() === 'POST') mutations.push(request.url()); });
        await archive.click();
        assert.equal(await confirmation.locator('[data-confirm-record]').innerText(), name);
        assert(await confirmation.locator('button[value=cancel]').evaluate(button => button === document.activeElement));
        await capture(staff, 'archive-confirmation-dark');
        await confirmation.locator('button[value=cancel]').click();
        await confirmation.waitFor({ state: 'hidden' });
        assert.deepEqual(mutations, []);
        await archive.click();
        await confirmation.locator('[data-confirm-button]').click();
        await staff.locator('[data-workspace-toast]').waitFor();
        assert.equal(mutations.length, 1);

        assert.deepEqual(errors, []);
        console.log('PASS: delayed storefront and CMS skeletons, quote blocking, cart toast action, local failure and retry, mobile dialog focus, and archive cancel/confirm.');
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exitCode = 1; });
