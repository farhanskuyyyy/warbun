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
    const errors = [];
    try {
        const shop = await browser.newPage({ baseURL, reducedMotion: 'reduce' });
        shop.on('pageerror', error => errors.push(error.message));
        for (const width of [320, 390, 1440]) {
            await shop.setViewportSize({ width, height: 844 });
            for (const theme of ['light', 'dark']) {
                await shop.emulateMedia({ colorScheme: theme });
                await shop.goto('/');
                assert.equal(await shop.locator('html').getAttribute('data-theme'), theme);
                assert(await shop.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
                const firstProduct = await shop.locator('.landing-product').first().boundingBox();
                if (width < 541) assert(firstProduct.y + firstProduct.height < 760);
                const products = await shop.locator('.landing-product').evaluateAll(links => links.map(link => link.href));
                assert.equal(products.length, 8);
                assert.equal(new Set(products).size, products.length);
                await shop.screenshot({ path: path.join(output, `landing-${width}-${theme}.png`), fullPage: true, animations: 'disabled' });
            }
        }

        await shop.setViewportSize({ width: 390, height: 844 });
        await shop.locator('.landing-fulfillment').press('Enter');
        await shop.waitForURL('**/#fulfillment');
        const help = shop.locator('.landing-help details').last();
        const summary = help.locator('summary');
        await summary.press('Enter');
        assert(await help.locator('a[href$="/my-orders"]').isVisible());
        assert(await summary.evaluate(element => element === document.activeElement));
        await summary.press('Enter');
        assert(await help.locator('a').isHidden());
        const popular = shop.locator('.landing-popular-products a').first();
        await popular.focus();
        await shop.keyboard.press('Enter');
        await shop.locator('[data-add-selection]').click();
        await shop.locator('#store-overlay').waitFor({ state: 'hidden' });
        await shop.waitForFunction(() => !history.state?.warbunOverlay);
        assert.match(await popular.locator('[data-product-quantity]').textContent(), /1/);
        await shop.waitForFunction(() => document.activeElement?.matches('.landing-popular-products a'), { }, { timeout: 4000 });
        assert(await popular.evaluate(element => element === document.activeElement));
        console.log('PASS: landing di tiga lebar dan dua tema, pintasan ambil/antar, bantuan, pemilih produk, keranjang, dan fokus keyboard.');

        const staff = await browser.newPage({ baseURL, viewport: { width: 390, height: 844 }, colorScheme: 'dark', reducedMotion: 'reduce' });
        staff.on('pageerror', error => errors.push(error.message));
        await staff.addInitScript(() => { window.print = () => {}; });
        await staff.goto('/login');
        await staff.locator('[name=email]').fill('kasir@warbun.local');
        await staff.locator('[name=password]').fill('password');
        await staff.locator('.auth-submit').click();
        await staff.waitForURL(url => url.pathname !== '/login');

        let shortcutFailure = true;
        let frequentRequests = 0;
        await staff.route('**/pos/products/frequent', async route => {
            frequentRequests++;
            if (shortcutFailure) {
                shortcutFailure = false;
                await route.fulfill({ status: 503 });
            } else {
                await route.continue();
            }
        });
        await staff.goto('/pos');
        const frequent = staff.locator('#posFrequent');
        assert(await frequent.isHidden());
        assert.equal(frequentRequests, 0);
        await staff.locator('[name=opening_cash]').fill('10000');
        const failed = staff.waitForResponse(response => response.url().endsWith('/pos/products/frequent') && response.status() === 503);
        await staff.locator('form[action$="/pos/open-shift"] button').click();
        await failed;
        assert(await frequent.isHidden());
        await staff.locator('#productList [data-pos-quick-add]').first().waitFor();

        async function mode(value) {
            await staff.locator('[data-workspace-mode-switch] > summary').click();
            await staff.locator(`[data-workspace-mode-choice=${value}]`).click();
        }
        await mode('full');
        assert(await frequent.isHidden());
        await mode('simple');
        await frequent.waitFor();
        const actions = frequent.locator('[data-pos-frequent-add]');
        assert.equal(await actions.count(), 6);
        assert(await staff.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
        await frequent.screenshot({ path: path.join(output, 'pos-frequent-390-dark.png'), animations: 'disabled' });
        await staff.setViewportSize({ width: 320, height: 844 });
        assert(await staff.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
        const addTarget = await actions.first().boundingBox();
        assert(addTarget.width >= 44 && addTarget.height >= 44);
        await frequent.screenshot({ path: path.join(output, 'pos-frequent-320-dark.png'), animations: 'disabled' });
        await staff.setViewportSize({ width: 1440, height: 900 });
        await staff.emulateMedia({ colorScheme: 'light' });
        await frequent.screenshot({ path: path.join(output, 'pos-frequent-desktop-light.png'), animations: 'disabled' });
        await staff.setViewportSize({ width: 390, height: 844 });

        const first = actions.first();
        const productId = await first.getAttribute('data-pos-frequent-add');
        const stock = Number(await first.getAttribute('data-stock'));
        const details = frequent.locator('.pos-frequent-details').first();
        const name = await details.locator('strong').textContent();
        await details.press('Enter');
        await staff.locator('#productDialog').waitFor();
        assert.equal(await staff.locator('#productDialogTitle').textContent(), name);
        await staff.keyboard.press('Escape');
        await staff.locator('#productDialog').waitFor({ state: 'hidden' });
        await first.press('Enter');
        assert.match(await staff.locator('#scanState').textContent(), /keranjang/i);
        assert.match(await first.locator('[data-pos-in-cart]').textContent(), /1/);
        const search = staff.locator('#productSearch');
        await search.fill(name);
        assert(await frequent.isHidden());
        await staff.waitForFunction(() => document.querySelectorAll('#productList > article').length === 1);
        assert.match(await staff.locator(`[data-pos-quick-add="${productId}"] [data-pos-in-cart]`).textContent(), /1/);
        await search.fill('');
        await frequent.waitFor();
        await staff.locator('[data-pos-category]:not([data-pos-category=""])').first().click();
        assert(await frequent.isHidden());
        await staff.locator('[data-pos-category=""]').click();
        await frequent.waitFor();
        await staff.locator('.shelf-overview > summary').click();
        await staff.locator('[data-pos-shelf="unassigned"]').click();
        assert(await frequent.isHidden());
        await staff.locator('[data-pos-shelf=""]').click();
        await frequent.waitFor();
        await staff.locator('.shelf-overview > summary').click();
        await staff.locator('#barcodeInput').fill('0000000000000');
        assert(await frequent.isHidden());
        await staff.locator('#barcodeInput').press('Enter');
        await frequent.waitFor();

        await staff.locator('[data-pos-cart-toggle]').click();
        await staff.locator('[data-pos-checkout-open]').click();
        await staff.locator('#exactAmount').click();
        const refresh = staff.waitForResponse(response => response.url().endsWith('/pos/products/frequent') && response.ok());
        const [receipt] = await Promise.all([staff.context().waitForEvent('page'), staff.locator('#payBtn').click()]);
        await receipt.waitForURL(/\/pos\/receipt\/\d+/);
        assert((await receipt.locator('.receipt-items').innerText()).includes(name));
        await receipt.close();
        await refresh;
        await frequent.waitFor();
        const refreshed = frequent.locator(`[data-pos-frequent-add="${productId}"]`);
        assert.equal(Number(await refreshed.getAttribute('data-stock')), stock - 1);
        assert.equal(await refreshed.locator('[data-pos-in-cart]').textContent(), '');
        assert.deepEqual(errors, []);
        console.log('PASS: Mode Mudah, kegagalan endpoint, tambah cepat, sinkron keranjang, filter, scan, pembayaran, dan stok setelah penjualan.');
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exitCode = 1; });
