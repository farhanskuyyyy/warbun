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
    const device = playwright.devices[engine === 'chromium' ? 'Pixel 7' : 'iPhone 13'];
    const errors = [];
    try {
        async function session(email) {
            const context = await browser.newContext({ ...device, baseURL, reducedMotion: 'reduce' });
            context.on('page', page => page.on('pageerror', error => errors.push(error.message)));
            await context.addInitScript(() => { window.print = () => { window.qaPrintCalls = (window.qaPrintCalls || 0) + 1; }; });
            const page = await context.newPage();
            await page.goto('/login');
            await page.locator('[name=email]').fill(email);
            await page.locator('[name=password]').fill('password');
            await page.locator('.auth-submit').tap();
            await page.waitForURL(url => url.pathname !== '/login');
            return page;
        }

        async function screenshot(page, name) {
            assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
            await page.screenshot({ path: path.join(output, name + '.png'), animations: 'disabled' });
        }

        const cashier = await session('kasir@warbun.local');
        assert.equal(await cashier.locator('html').getAttribute('data-workspace-mode'), 'simple');
        await cashier.locator('.workspace-task-list').getByRole('link', { name: /Jual barang/ }).tap();
        await cashier.locator('[name=opening_cash]').fill('10000');
        await cashier.locator('form[action$="/pos/open-shift"] button').tap();
        await cashier.locator('[name=opening_cash]').waitFor({ state: 'detached' });
        await cashier.locator('#productSearch').fill('Energen');
        const product = cashier.locator('#productList [data-pos-quick-add]');
        await cashier.waitForFunction(() => document.querySelectorAll('#productList [data-pos-quick-add]').length === 1);
        await product.tap();
        await cashier.locator('[data-pos-cart-toggle]').tap();
        await cashier.locator('[data-pos-checkout-open]').tap();
        const payment = cashier.locator('#pos-checkout-dialog');
        const amount = payment.locator('#paidAmount');
        assert.equal(await payment.locator('h2').innerText(), 'Bayar tunai');
        assert(await amount.evaluate(input => input === document.activeElement));
        await amount.fill('5000');
        assert.match(await payment.locator('#changeTotal').innerText(), /2\.500/);
        await screenshot(cashier, 'pos-cash');
        const [receipt] = await Promise.all([cashier.context().waitForEvent('page'), payment.locator('#payBtn').tap()]);
        await receipt.waitForURL(/\/pos\/receipt\/\d+/);
        await receipt.waitForFunction(() => window.qaPrintCalls === 1);
        assert.equal(await receipt.evaluate(() => window.opener), null);
        assert.match(await receipt.locator('.receipt-items').innerText(), /Energen/);
        assert.match(await receipt.locator('.receipt-totals').innerText(), /Kembalian\s+Rp 2\.500/);
        if (engine === 'chromium') {
            for (const paper of ['58', '80']) {
                await receipt.locator('#receiptWidth').selectOption(paper);
                await receipt.emulateMedia({ media: 'print' });
                assert(await receipt.locator('.receipt-toolbar').isHidden());
                const width = await receipt.locator('.receipt-paper').evaluate(element => element.getBoundingClientRect().width);
                assert(Math.abs(width - Number(paper) * 96 / 25.4) < 1);
                await receipt.pdf({ path: path.join(output, `struk-demo-${paper}mm.pdf`), width: paper + 'mm', height: '200mm' });
                await receipt.emulateMedia({ media: 'screen' });
            }
        }
        await receipt.close();
        await payment.waitFor({ state: 'hidden' });
        assert.equal(await cashier.locator('[data-pos-quantity]').count(), 0);
        console.log('PASS: buka shift, tunai, kembalian, dan tab struk.');

        const buyer = await session('customer@warbun.local');
        await buyer.goto('/shop');
        await buyer.locator('.catalog-product-image').first().tap();
        await buyer.locator('[data-add-selection]').tap();
        await buyer.waitForFunction(() => !document.querySelector('#store-overlay').open && !history.state?.warbunOverlay);
        await buyer.goto('/cart');
        await buyer.locator('.payment-accordions summary').filter({ hasText: 'QRIS' }).tap();
        await buyer.locator('input[name=payment_choice][value=qr]').first().check();
        await buyer.waitForFunction(() => document.getElementById('checkoutBtn')?.disabled === false);
        await cashier.goto('/orders/monitor');
        await buyer.locator('#checkoutBtn').tap();
        await buyer.waitForURL(/\/order-success\/\d+/);
        const orderId = new URL(buyer.url()).pathname.split('/').at(-1);
        await buyer.close();
        await cashier.waitForFunction(() => document.querySelector('[data-monitor-arrivals]').textContent === '1 pesanan baru');
        await cashier.locator('#monitor-refresh').tap();
        const order = cashier.locator('#monitor-online-' + orderId);
        await order.waitFor();
        assert.equal(await order.locator('[data-workspace-next]').count(), 0);
        assert.equal(await order.locator('.monitor-notice').innerText(), 'Menunggu konfirmasi penanggung jawab.');
        await screenshot(cashier, 'monitor-cashier-pending');

        const manager = await session('manager@warbun.local');
        await manager.goto('/orders/monitor');
        const managerOrder = manager.locator('#monitor-online-' + orderId);
        await managerOrder.getByRole('button', { name: 'Konfirmasi pesanan' }).tap();
        await managerOrder.getByRole('button', { name: 'Mulai siapkan' }).waitFor();
        await cashier.locator('#monitor-refresh').tap();
        await order.getByRole('button', { name: 'Mulai siapkan' }).tap();
        await order.getByRole('button', { name: 'Tandai siap' }).tap();
        await order.getByRole('link', { name: 'Catat pembayaran' }).tap();
        const orderPayment = cashier.locator('#order-payment');
        await orderPayment.locator('[name=method]').selectOption('qr');
        await orderPayment.getByRole('button', { name: 'Catat pembayaran' }).tap();
        await cashier.locator('[data-workspace-toast]').filter({ hasText: 'Pembayaran dicatat' }).waitFor();
        await cashier.goto('/orders/monitor');
        assert.equal(await order.locator('.monitor-notice').innerText(), 'Menunggu penanggung jawab menyelesaikan pesanan.');
        await manager.locator('#monitor-refresh').tap();
        await managerOrder.getByRole('button', { name: 'Selesaikan pesanan' }).tap();
        await managerOrder.waitFor({ state: 'detached' });
        await manager.close();
        console.log('PASS: pesanan terdeteksi, serah terima kasir dan manajer, dan pencatatan QR demo.');

        await cashier.goto('/debt/collect');
        const debtor = cashier.locator('.easy-debt-list').getByRole('link', { name: /Demo Bu Sari/ });
        const phone = await debtor.locator('.easy-debt-person > span').first().textContent();
        await cashier.getByRole('searchbox', { name: 'Cari pelanggan' }).fill(phone.trim());
        await cashier.getByRole('searchbox', { name: 'Cari pelanggan' }).press('Enter');
        await cashier.waitForURL(url => url.searchParams.has('q'));
        await debtor.tap();
        await cashier.getByLabel('Uang diterima (Rp)').fill('1500');
        await cashier.getByRole('radio', { name: 'Tunai', exact: true }).check();
        await cashier.getByRole('button', { name: 'Simpan pembayaran' }).tap();
        await cashier.locator('.easy-debt-receipt').waitFor();
        assert.match(await cashier.locator('.easy-debt-receipt').innerText(), /Demo Bu Sari[\s\S]*Rp 1\.500/);
        await cashier.goto('/pos');
        await cashier.locator('.pos-shift > summary').tap();
        await cashier.locator('[name=closing_cash]').fill('14000');
        await cashier.locator('[data-pos-shift-preview]').tap();
        const summary = cashier.locator('[data-pos-shift-result]');
        await summary.waitFor();
        const totals = await summary.innerText();
        assert.match(totals, /Kas awal\s+Rp 10\.000/);
        assert.match(totals, /Penerimaan tunai\s+Rp 4\.000/);
        assert.match(totals, /Kas seharusnya\s+Rp 14\.000/);
        assert.match(totals, /Kas cocok\s+Rp 0/);
        await screenshot(cashier, 'close-shift');
        await cashier.locator('[data-pos-shift-confirm]').tap();
        await cashier.locator('.pos-shift-receipt').waitFor();
        assert.equal(await cashier.locator('.pos-shift-receipt strong').innerText(), 'Rp 0');
        assert(await cashier.locator('[name=opening_cash]').isVisible());
        assert.deepEqual(errors, []);
        console.log(`PASS: satu shift di ${engine} (${device.viewport.width} px) dengan cicilan tunai dan selisih Rp 0.`);
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exitCode = 1; });
