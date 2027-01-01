const {chromium} = require(process.env.PLAYWRIGHT_MODULE || 'playwright');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const base = process.env.QA_BASE_URL;
const output = process.env.QA_OUTPUT;
assert(base && ['127.0.0.1', 'localhost'].includes(new URL(base).hostname));
assert(process.env.APP_ENV === 'testing' && process.env.DB_DATABASE?.includes('warbun-qa-'));
assert(output?.includes('warbun-qa-'));
fs.mkdirSync(output, { recursive: true });

(async () => {
    const browser = await chromium.launch({channel: 'chrome', headless: true});
    const context = await browser.newContext({viewport: {width: 1440, height: 1000}});
    await context.addInitScript(() => { window.print = () => { window.__printCalls = (window.__printCalls || 0) + 1; }; });
    const errors = [];
    const results = [];
    context.on('page', tab => tab.on('pageerror', error => errors.push(error.message)));
    const page = await context.newPage();
    async function go(path) {
        assert.ok((await page.goto(base + path)).status() < 400);
        await page.waitForLoadState('networkidle');
    }
    async function login(email) {
        await go('/login');
        const account = page.locator('.store-tools .account-menu');
        await account.locator(':scope > summary').click();
        await account.locator('.locale-switcher > summary').click();
        await account.locator('button[name=locale][value=en]').click();
        await page.waitForLoadState('networkidle');
        await page.locator('[name=email]').fill(email);
        await page.locator('[name=password]').fill('password');
        await page.locator('form[action$="/login"] button[type=submit]').click();
        await page.waitForURL(/dashboard/);
        if (await page.locator('html').getAttribute('data-workspace-mode') === 'simple') {
            await page.locator('[data-workspace-mode-switch] summary').click();
            await page.locator('[data-workspace-mode-choice=full]').click();
        }
    }
    const barcode = '0012345678905';
    async function scan(code = barcode) {
        await page.locator('#barcodeInput').fill(code);
        await page.locator('#barcodeInput').press('Enter');
    }
    async function quantity(expected) {
        await page.waitForFunction(value => document.querySelector('[data-pos-quantity]')?.textContent === String(value), expected);
    }
    const next = page.locator('[data-pos-checkout-next]');
    async function openPayment() {
        await page.locator('[data-pos-checkout-open]').click();
    }
    async function openReview() {
        await next.click();
        await next.click();
        await next.click();
    }
    try {
        await login('owner@warbun.local');
        await go('/products/1/edit');
        await page.locator('#field-barcode').fill(barcode);
        await page.locator('#field-barcode').press('Enter');
        assert.ok(page.url().endsWith('/products/1/edit'));
        await page.getByRole('button', {name: 'Update Product', exact: true}).click();
        await page.waitForURL(/products$/);
        await go('/products/1');
        assert.ok((await page.locator('main').innerText()).includes(barcode));
        results.push('Product barcode saves with leading zeroes; scanner Enter does not submit the product form');
        await context.clearCookies();
        await login('kasir@warbun.local');
        await go('/pos');
        assert.ok(await page.locator('#barcodeInput').isDisabled());
        await page.locator('[name=opening_cash]').fill('10000');
        await page.locator('form[action$="/pos/open-shift"] button').click();
        await page.waitForLoadState('networkidle');
        await scan(); await quantity(1);
        await scan(); await quantity(2);
        assert.equal(await page.locator('#barcodeInput').inputValue(), '');
        assert.ok(await page.locator('#barcodeInput').evaluate(element => element === document.activeElement));
        await scan(barcode.slice(1));
        await page.waitForFunction(() => document.getElementById('scanState').classList.contains('is-error'));
        assert.equal(await page.locator('[data-pos-quantity]').textContent(), '2');
        results.push('Shift gate, exact scan, repeated quantity, clear/refocus and unknown-barcode feedback');
        await page.route('**/pos/barcode?*', async route => {
            await new Promise(resolve => setTimeout(resolve, 150));
            await route.continue();
        });
        await scan();
        await page.waitForFunction(() => document.getElementById('scanState').textContent.includes('Looking up barcode'));
        assert.ok(await page.locator('#payBtn').isDisabled());
        await scan(); await scan(); await quantity(5);
        await page.unroute('**/pos/barcode?*');
        results.push('Rapid scans queue without lost quantities; payment stays disabled during lookups');
        const product = await (await page.request.get(base + '/pos/barcode?barcode=' + barcode)).json();
        await page.route('**/pos/barcode?*', route => route.fulfill({json: {...product, current_stock: 5}}));
        await scan();
        await page.waitForFunction(() => document.getElementById('scanState').classList.contains('is-error'));
        assert.equal(await page.locator('[data-pos-quantity]').textContent(), '5');
        await page.unroute('**/pos/barcode?*');
        await page.route('**/pos/barcode?*', route => route.abort());
        await scan();
        await page.waitForFunction(() => document.getElementById('scanState').textContent.includes('Try scanning again'));
        await page.unroute('**/pos/barcode?*');
        await page.locator('#barcodeInput').fill(barcode);
        await page.locator('#scanBtn').click(); await quantity(6);
        await page.getByRole('button', {name: 'Increase quantity Indomie Goreng', exact: true}).click(); await quantity(7);
        await page.getByRole('button', {name: 'Decrease quantity Indomie Goreng', exact: true}).click(); await quantity(6);
        await page.locator('#productSearch').fill('Indomie Goreng');
        await page.waitForFunction(() => document.querySelectorAll('#productList [data-pos-product-details]').length === 1);
        await page.locator('[data-pos-product-details]').filter({hasText: 'Indomie Goreng'}).click();
        await page.locator('#addProductBtn').click();
        await quantity(7);
        results.push('Stock limit and network failure preserve cart; next scan and manual search recover');
        for (const width of [320,375,768,1440]) {
            await page.setViewportSize({width, height: 1000});
            assert.equal(await page.evaluate(() => document.documentElement.scrollWidth > innerWidth), false);
        }
        await page.setViewportSize({width: 375, height: 900});
        await page.evaluate(() => new Promise(resolve => { window.scrollTo(0, 0); requestAnimationFrame(() => requestAnimationFrame(resolve)); }));
        await page.screenshot({path: path.join(output, 'barcode-pos-mobile.png'), fullPage: true});
        await page.setViewportSize({width: 1440, height: 1000});
        await page.evaluate(() => new Promise(resolve => { window.scrollTo(0, 0); requestAnimationFrame(() => requestAnimationFrame(resolve)); }));
        await page.screenshot({path: path.join(output, 'barcode-pos-desktop.png'), fullPage: true});
        await openPayment();
        await openReview();
        await page.locator('#paidAmount').fill('1');
        assert.match(await page.locator('#paymentHint').textContent(), /Payment is short/);
        assert(await page.locator('#payBtn').isDisabled());
        assert.equal(await page.locator('[data-pos-quantity]').textContent(), '7');
        await page.locator('#paidAmount').fill('100000');
        await page.locator('#posPaymentOptions summary').click();
        await page.locator('#receiptPaper').selectOption('58');
        const retryKeys = [];
        let releaseFailure;
        const holdFailure = new Promise(resolve => { releaseFailure = resolve; });
        await page.route('**/pos/process-sale', async route => {
            retryKeys.push(route.request().postDataJSON().request_key);
            if (retryKeys.length === 1) {
                await holdFailure;
                await route.abort();
            } else {
                await route.continue();
            }
        });
        const [failedTab] = await Promise.all([
            context.waitForEvent('page'),
            page.locator('#payBtn').click(),
        ]);
        await page.keyboard.press('Escape');
        assert(await page.locator('#pos-checkout-dialog').evaluate(dialog => dialog.open));
        const closed = failedTab.waitForEvent('close');
        releaseFailure();
        await closed;
        const recovery = page.locator('#pos-sale-recovery');
        await recovery.waitFor();
        assert.equal(context.pages().length, 1);
        assert.equal(await page.locator('[data-pos-quantity]').textContent(), '7');
        await recovery.locator('[data-pos-recovery-check]').click();
        await recovery.locator('[data-pos-recovery-retry]').click();
        const [receipt] = await Promise.all([
            context.waitForEvent('page'),
            recovery.locator('[data-pos-recovery-receipt]').click(),
        ]);
        await receipt.waitForURL(/pos\/receipt\/\d+/);
        assert.equal(retryKeys.length, 2);
        assert.equal(retryKeys[0], retryKeys[1]);
        await page.unroute('**/pos/process-sale');
        assert.equal(new URL(page.url()).pathname, '/pos');
        assert.equal(new URL(receipt.url()).searchParams.has('print'), false);
        assert.equal(await receipt.locator('body').getAttribute('data-paper'), '58');
        assert.ok((await receipt.locator('.receipt-items').innerText()).includes('7 ×'));
        assert.equal(await receipt.evaluate(() => window.opener), null);
        await recovery.locator('[data-pos-recovery-continue]').click();
        await page.locator('#lastReceiptLink').waitFor();
        assert.equal(await page.locator('[data-pos-quantity]').count(), 0);
        assert.equal(await page.locator('#receiptPaper').inputValue(), '58');
        results.push('Failed checkout closes the reserved tab; checking then retrying preserves the key and opens the recovered receipt on request');

        for (const paper of ['58', '80']) {
            await receipt.locator('#receiptWidth').selectOption(paper);
            await receipt.setViewportSize({width: 375, height: 900});
            await receipt.screenshot({path: path.join(output, `barcode-receipt-${paper}.png`), fullPage: true});
            await receipt.emulateMedia({media: 'print'});
            assert.equal(await receipt.locator('.receipt-toolbar').isVisible(), false);
            const width = await receipt.locator('.receipt-paper').evaluate(element => element.getBoundingClientRect().width);
            assert.ok(Math.abs(width - Number(paper) * 96 / 25.4) < 1);
            await receipt.pdf({path: path.join(output, `barcode-receipt-${paper}.pdf`), width: paper + 'mm', height: '200mm', margin: {top: 0,bottom: 0,left: 0,right: 0}});
            await receipt.emulateMedia({media: 'screen'});
        }
        const [reprint] = await Promise.all([
            context.waitForEvent('page'),
            receipt.locator('#printReceiptButton').click(),
        ]);
        await reprint.waitForURL(/pos\/receipt\/\d+/);
        await reprint.waitForFunction(() => window.__printCalls === 1);
        assert.equal(await reprint.locator('body').getAttribute('data-paper'), '80');
        assert.equal(await receipt.evaluate(() => window.__printCalls || 0), 0);
        await reprint.reload();
        await reprint.waitForLoadState('load');
        assert.equal(await reprint.evaluate(() => window.__printCalls || 0), 0);
        await reprint.close();
        await receipt.close();
        results.push('58/80mm print CSS and PDF export pass; manual print opens another tab with the selected width; reload does not repeat printing');

        await scan(); await quantity(1);
        await page.setViewportSize({width: 390, height: 844});
        await page.locator('[data-pos-cart-toggle]').click();
        await openPayment();
        const methods = page.locator('#paymentMethod');
        await methods.locator('label:has(input[value=qr]) span').click();
        assert(await methods.locator('input[value=qr]').isChecked());
        await methods.locator('label:has(input[value=cash]) span').click();
        assert(await methods.locator('input[value=cash]').isChecked());
        await openReview();
        assert(await page.locator('#paidAmount').evaluate(input => document.activeElement === input));
        await page.keyboard.type('5000');
        assert.equal(await page.locator('#paidAmount').inputValue(), '5000');
        const paymentSheet = await page.locator('#pos-checkout-dialog').boundingBox();
        assert(Math.abs(paymentSheet.width - 390) <= 1 && Math.abs(paymentSheet.y + paymentSheet.height - 844) <= 1);
        await page.screenshot({ path: path.join(output, 'pos-payment-mobile.png') });
        await page.locator('#exactAmount').click();
        const originalOpen = await page.evaluateHandle(() => window.open);
        await page.evaluate(() => { window.open = () => null; });
        await page.locator('#payBtn').click();
        await page.waitForFunction(() => document.getElementById('scanState').textContent.includes('Use Open receipt'));
        assert.equal(new URL(page.url()).pathname, '/pos');
        assert.equal(await page.locator('[data-pos-quantity]').count(), 0);
        const [fallback] = await Promise.all([
            context.waitForEvent('page'),
            page.locator('#lastReceiptLink').click(),
        ]);
        await fallback.waitForURL(/pos\/receipt\/\d+/);
        await fallback.waitForFunction(() => window.__printCalls === 1);
        await fallback.close();
        results.push('Mobile POS survives popup blocking and offers a new-tab print link without another payment');

        await page.setViewportSize({width: 1440, height: 1000});
        await scan(); await quantity(1);
        await page.locator('#cartItems [data-pos-action="remove"]').click();
        assert.equal(await page.locator('[data-pos-quantity]').count(), 0);
        assert.ok(await page.locator('#payBtn').isDisabled());
        await scan(); await quantity(1);
        await page.evaluate(open => { window.open = open; }, originalOpen);
        await openPayment();
        await openReview();
        await page.locator('#paidAmount').fill('5000');
        await page.locator('#printReceipt').uncheck();
        const [preview] = await Promise.all([context.waitForEvent('page'), page.locator('#payBtn').click()]);
        await preview.waitForURL(/pos\/receipt\/\d+/);
        assert.equal(new URL(preview.url()).searchParams.has('print'), false);
        assert.equal(await preview.evaluate(() => window.__printCalls || 0), 0);
        assert.equal(await page.locator('[data-pos-quantity]').count(), 0);
        results.push('Receipt preview remains available with automatic printing unchecked');
        assert.deepEqual(errors, []);
        fs.writeFileSync(path.join(output, 'barcode-results.json'), JSON.stringify({status: 'PASS', results, errors}, null, 2) + '\n');
        console.log(JSON.stringify({status: 'PASS', results, errors}, null, 2));
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
