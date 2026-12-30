const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { chromium } = require(process.env.PLAYWRIGHT_MODULE || 'playwright');

const baseURL = process.env.QA_BASE_URL;
const output = process.env.QA_OUTPUT;
assert(baseURL && ['127.0.0.1', 'localhost'].includes(new URL(baseURL).hostname));
assert(process.env.APP_ENV === 'testing' && process.env.DB_DATABASE?.includes('warbun-qa-'));
assert(output?.includes('warbun-qa-'));

const masters = ['categories', 'product-types', 'brands', 'units', 'suppliers'];
const indexes = [...masters, 'customers', 'debt', 'debt/dashboard'];
const routes = [
    ...masters.flatMap(resource => [resource, resource + '/create', resource + '/1/edit']),
    'customers', 'customers/create', 'customers/1', 'customers/1/edit', 'debt', 'debt/create', 'debt/dashboard',
];

async function login(page, email) {
    await page.goto('/login');
    await page.locator('[name=email]').fill(email);
    await page.locator('[name=password]').fill('password');
    await page.locator('form[action$="/login"] button[type=submit]').click();
    await page.waitForURL('**/dashboard');
}

(async () => {
    fs.mkdirSync(output, { recursive: true });
    const browser = await chromium.launch({ channel: 'chrome' });
    try {
        const page = await browser.newPage({ baseURL });
        const errors = [];
        page.on('pageerror', error => errors.push(error.message));
        await login(page, 'owner@warbun.local');
        for (const theme of ['light', 'dark']) {
            await page.evaluate(theme => localStorage.setItem('warbun_theme', theme), theme);
            for (const width of [390, 834, 1440]) {
                await page.setViewportSize({ width, height: 900 });
                for (const route of routes) {
                    assert.equal((await page.goto('/' + route)).status(), 200, route);
                    assert.equal(await page.locator('html').getAttribute('data-theme'), theme);
                    if (indexes.includes(route) || route === 'customers/1') {
                        await page.locator('.record-table-frame .dt-container').first().waitFor();
                    }
                    if (indexes.includes(route)) {
                        assert.equal(await page.locator('main input[type="search"]').count(), 1);
                        const tableSearch = page.locator('.record-table-frame .dt-search input');
                        assert(await tableSearch.isVisible());
                        if (width >= 834) {
                            assert(await tableSearch.evaluate(input => {
                                const frame = input.closest('.record-table-frame');
                                return Math.abs(frame.getBoundingClientRect().right - input.getBoundingClientRect().right) <= 24;
                            }), `Search aligns to the right on ${route} at ${width}px`);
                        }
                    }
                    assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), `${route} overflows at ${width}px`);
                    if (route === 'debt' && width === 834) {
                        assert.equal(await page.locator('.debt-ledger tbody td.record-number').first()
                            .evaluate(cell => getComputedStyle(cell).whiteSpace), 'nowrap');
                    }
                    await page.screenshot({ path: path.join(output, `${route.replaceAll('/', '-')}-${theme}-${width}.png`) });
                }
            }
        }

        for (const resource of masters) {
            const name = 'QA record ' + resource;
            await page.goto('/' + resource);
            await page.locator(`main a[href$="/${resource}/create"]`).click();
            const form = page.locator('.record-form');
            await form.locator('[name=name]').fill(name);
            await form.locator('input[type=checkbox][name=is_active]').uncheck();
            await form.locator('button[type=submit]').click();
            await page.waitForURL('**/' + resource);
            const row = page.locator('.record-table tbody tr').filter({ hasText: name });
            assert(await row.locator('.record-status--muted').isVisible());
            const search = page.locator('.record-table-frame .dt-search input');
            await search.fill(name);
            await page.waitForURL(url => url.searchParams.get('table_search') === name);
            await row.locator('.crud-action-edit').press('Enter');
            assert.equal(await form.locator('[name=name]').inputValue(), name);
            await form.locator('[name=name]').fill(name + ' revised');
            await form.locator('input[type=checkbox][name=is_active]').check();
            await form.locator('button[type=submit]').click();
            await page.waitForURL('**/' + resource);
            assert(await row.locator('.record-status--active').isVisible());
        }

        await page.setViewportSize({ width: 390, height: 900 });
        await page.goto('/product-types?search=Other');
        const tableSearch = page.locator('.record-table-frame .dt-search input');
        assert.equal(await tableSearch.inputValue(), 'Other');
        await tableSearch.clear();
        await page.waitForURL(url => !url.searchParams.has('search') && !url.searchParams.has('table_search'));

        await page.goto('/customers');
        await tableSearch.fill('Demo');
        await page.locator('select[name=has_debt]').selectOption('yes');
        await page.locator('.customer-filters button[type=submit]').click();
        await page.waitForURL(url => url.searchParams.get('has_debt') === 'yes' && url.searchParams.get('table_search') === 'Demo');
        assert.equal(await tableSearch.inputValue(), 'Demo');

        await page.goto('/customers/1/edit');
        const edit = page.locator('[data-customer-form]');
        assert.equal(await edit.locator('input[name=_method]').getAttribute('value'), 'PUT');
        assert.notEqual(await edit.locator('[name=name]').inputValue(), '');
        await edit.locator('[name=name]').fill('QA existing customer');
        await edit.locator('button[type=submit]').click();
        await page.waitForURL('**/customers');
        await page.goto('/customers/1');
        assert.equal(await page.locator('h1').innerText(), 'QA existing customer');

        await page.goto('/customers/create');
        const customerName = 'QA Credit Customer';
        const customerEmail = 'credit-review@example.com';
        const creditToggle = edit.locator('input[type=checkbox][name=can_use_debt]');
        assert(await creditToggle.isDisabled());
        await edit.locator('[name=name]').fill(customerName);
        await edit.locator('[name=email]').fill(customerEmail);
        await edit.locator('[name=phone]').fill('082001234567');
        await edit.locator('button[type=submit]').click();
        await page.waitForURL('**/customers');
        await tableSearch.fill(customerName);
        const creditCustomer = page.locator('.record-table tbody tr').filter({ hasText: customerName });
        await creditCustomer.locator('.crud-action-edit').click();
        await page.waitForURL('**/customers/*/edit');
        const creditEditURL = page.url();
        assert(await creditToggle.isDisabled());
        assert(await edit.locator('[name=password]').isHidden());
        const createAccount = edit.locator('[name=create_account]');
        await createAccount.press('Space');
        assert(await createAccount.isChecked());
        assert(await creditToggle.isEnabled());
        assert(await edit.locator('#customer-credit-rule').isHidden());
        await creditToggle.check();
        await edit.locator('[name=credit_limit]').fill('50000');
        const formArea = edit.locator('#customer-account-fields');
        for (const theme of ['light', 'dark']) {
            await page.evaluate(theme => localStorage.setItem('warbun_theme', theme), theme);
            await page.locator('html').evaluate((html, theme) => { html.dataset.theme = theme; }, theme);
            for (const width of [320, 390, 834, 1440]) {
                await page.setViewportSize({ width, height: 900 });
                assert(await formArea.isVisible());
                assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth));
                if ([390, 1440].includes(width)) {
                    await page.evaluate(() => new Promise(resolve => {
                        window.scrollTo(0, 0);
                        requestAnimationFrame(() => requestAnimationFrame(resolve));
                    }));
                    await page.screenshot({ path: path.join(output, `customer-credit-${theme}-${width}.png`), fullPage: true });
                }
            }
        }
        await page.setViewportSize({ width: 390, height: 900 });
        await formArea.locator('[name=password]').fill('qa-customer-password');
        await formArea.locator('[name=password_confirmation]').fill('another-password');
        await edit.locator('button[type=submit]').click();
        await page.locator('#customer-password-error').waitFor();
        assert(await createAccount.isChecked());
        assert(await creditToggle.isChecked());
        assert.equal(await formArea.locator('[name=password]').inputValue(), '');
        assert.equal(await edit.locator('[name=credit_limit]').inputValue(), '50000');
        await formArea.locator('[name=password]').fill('qa-customer-password');
        await formArea.locator('[name=password_confirmation]').fill('qa-customer-password');
        await edit.locator('button[type=submit]').click();
        await page.waitForURL('**/customers');
        await page.goto(creditEditURL);
        assert.equal(await edit.locator('.record-account dd').innerText(), customerEmail);
        assert.equal(await createAccount.count(), 0);
        assert(await creditToggle.isChecked());

        await page.setViewportSize({ width: 1440, height: 900 });
        await page.goto('/pos');
        const customers = await page.locator('#pos-config').evaluate(element => JSON.parse(element.textContent).customers);
        const creditProfile = customers.find(customer => customer.name === customerName);
        assert.equal(creditProfile.eligible, true);
        assert.equal(Number(creditProfile.available), 50000);
        await page.setViewportSize({ width: 390, height: 900 });

        await page.goto('/debt/dashboard');
        assert(await page.locator('.debt-balances').isVisible());
        await tableSearch.fill('Sari');
        await page.locator('select[name=status]').selectOption('overdue');
        await page.locator('.debt-filters button[type=submit]').click();
        await page.waitForURL(url => url.searchParams.get('status') === 'overdue' && url.searchParams.get('table_search') === 'Sari');
        const overdue = page.locator('.debt-ledger tbody tr');
        assert(await overdue.count() > 0);
        assert.equal(await overdue.locator('.debt-overdue').count(), await overdue.count());
        const payment = page.locator('#paymentModal');
        const open = page.locator('[data-open-named-modal=debt-payment]');
        await open.press('Enter');
        await payment.waitFor();
        assert(await payment.locator('[name=customer_id]').evaluate(select => select === document.activeElement));
        await page.keyboard.press('Escape');
        assert(await payment.isHidden());
        assert(await open.evaluate(button => button === document.activeElement));
        await open.click();
        const pay = payment.locator('button[type=submit]');
        assert.equal(await payment.locator('[name=payment_method]').inputValue(), 'transfer');
        assert(await payment.locator('option[value=cash]').isDisabled());
        await payment.locator('[name=customer_id]').selectOption({ index: 1 });
        await payment.locator('[name=amount]').fill('999999999');
        await pay.click();
        await payment.locator('.record-dialog-errors').waitFor();
        assert.equal(await payment.locator('[name=amount]').inputValue(), '999999999');
        await payment.locator('[name=amount]').fill('500.25');
        const saved = page.waitForResponse(response => new URL(response.url()).pathname === '/debt/payment' && response.request().method() === 'POST');
        await pay.click();
        const paymentResponse = await saved;
        assert.equal(paymentResponse.status(), 204);
        assert.equal(new URL(paymentResponse.headers()['x-warbun-location']).pathname, '/debt/dashboard');
        await payment.waitFor({ state: 'hidden' });
        await page.locator('[data-workspace-toast]').waitFor();
        await page.locator('.debt-correction summary').press('Enter');
        assert(await page.locator('.debt-correction input[name=reason]').isVisible());

        const cashier = await browser.newPage({ baseURL });
        await login(cashier, 'kasir@warbun.local');
        await cashier.goto('/categories');
        assert.equal(await cashier.locator('main a[href$="/categories/create"], main .crud-action').count(), 0);
        assert.equal((await cashier.request.get('/categories/create')).status(), 403);
        await cashier.goto('/customers/1');
        assert.equal(await cashier.locator('main a[href$="/edit"]').count(), 0);
        assert.equal((await cashier.request.get('/customers/1/edit')).status(), 403);
        await cashier.goto('/debt');
        assert.equal(await cashier.locator('.debt-correction').count(), 0);
        assert(await cashier.locator('[data-open-named-modal=debt-payment]').isVisible());

        assert.deepEqual(errors, []);
        console.log(`PASS: ${routes.length * 6} record renders, master create/edit/search, customer login and POS credit eligibility, overdue filtering, payment retry and cashier permissions.`);
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exitCode = 1; });
