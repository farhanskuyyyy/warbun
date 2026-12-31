const playwright = require(process.env.PLAYWRIGHT_MODULE || 'playwright');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const base = process.env.QA_BASE_URL;
assert(base && ['127.0.0.1', 'localhost'].includes(new URL(base).hostname), 'Set a disposable local QA_BASE_URL');
assert(process.env.APP_ENV === 'testing' && (process.env.DB_DATABASE || '').includes('warbun-qa-'), 'Use the disposable browser QA environment');
const output = process.env.QA_OUTPUT || '/tmp/warbun-qa-final-results';
assert(output.includes('warbun-qa-'), 'Use a QA output directory');
fs.mkdirSync(output, { recursive: true });
const paths = ['/dashboard','/products','/products/create','/products/1','/products/1/edit','/categories','/categories/create','/categories/1/edit','/product-types','/product-types/create','/product-types/1/edit','/brands','/brands/create','/brands/1/edit','/units','/units/create','/units/1/edit','/suppliers','/suppliers/create','/suppliers/1/edit','/inventory','/stock-opnames','/customers','/customers/create','/customers/1','/customers/1/edit','/pos','/pos/history','/debt','/debt/create','/debt/dashboard','/orders','/orders/1','/orders/monitor','/payments','/payments/create','/payments/1','/refunds','/shifts','/reports','/reports/sales','/reports/inventory','/reports/payments','/reports/staff','/reports/debt','/users','/settings','/audit','/audit/1','/profile','/shelves','/','/shop','/cart'];
(async () => {
    const engine=process.env.QA_BROWSER||'chromium';
    assert(['chromium','webkit','firefox'].includes(engine));
    const launch={headless:true};
    if(process.env.QA_BROWSER_EXECUTABLE)launch.executablePath=process.env.QA_BROWSER_EXECUTABLE;else if(engine==='chromium')launch.channel='chrome';
    const browser = await playwright[engine].launch(launch);
    const context = await browser.newContext({ baseURL: base, reducedMotion: 'reduce' });
    await context.addInitScript(() => {
        if (/^\/(?:$|shop(?:\/|$)|cart$|pos(?:\/|$))/.test(location.pathname)) {
            Object.defineProperty(window.crypto, 'randomUUID', { value: undefined });
        }
    });
    const page = await context.newPage();
    const errors = [], results = [];
    page.on('pageerror', e => errors.push(e.message));
    const go = async url => { await page.waitForFunction(()=>!(history.state?.warbunOverlay && !document.querySelector('#store-overlay')?.open)); const r = await page.goto(url); assert.equal(r.status(), 200, url); await page.waitForLoadState('networkidle'); };
    const picker = page.locator('#store-overlay');
    const confirmProduct = async () => {
        await picker.locator('[data-add-selection]').click();
        await picker.waitFor({ state: 'hidden' });
        await page.waitForFunction(() => !history.state?.warbunOverlay && location.hash !== '#add-menu');
    };
    const login = async email => {
        await context.clearCookies(); await go('/login');
        await page.locator('[name=email]').fill(email);
        await page.locator('[name=password]').fill('password');
        await page.locator('form[action$="/login"] button[type=submit]').click();
        await page.waitForURL(/dashboard|my-orders|profile/);
    };
    const checkMobileNavbar = async (signedIn, screen = 'store') => {
        for (const width of [320, 390]) {
            await page.setViewportSize({ width, height: 844 });
            const account = page.locator('.store-tools .account-menu');
            assert(await account.isVisible());
            assert.equal(await page.locator('.store-tools > a[href$="/login"]').count(), 0);
            const nav = page.locator('.store-nav');
            const controls = nav.locator('.store-tools > :visible');
            assert.equal(await controls.count(), 2);
            assert.equal(await nav.locator('.store-tools > [data-theme-toggle]').count(), 0);
            assert.equal(await account.locator('.account-settings [data-theme-toggle]').count(), 1);
            assert(await nav.evaluate(element => element.scrollWidth <= element.clientWidth));
            for (const control of await controls.all()) {
                const bounds = await control.boundingBox();
                assert(bounds.width >= 44 && bounds.height >= 44, `Storefront tap target at ${width}px`);
                assert(bounds.x + bounds.width <= width);
            }
            await page.screenshot({ path: path.join(output, `mobile-nav-${width}-${signedIn ? 'customer' : 'guest'}-${screen}.png`) });
        }
    };
    try {
        await go('/');
        for (const width of [320, 390, 834, 1440]) {
            await page.setViewportSize({ width, height: 960 });
            for (const theme of ['light', 'dark']) {
                await page.evaluate(t => localStorage.setItem('warbun_theme', t), theme);
                for (const [url, screen] of [['/', 'landing'], ['/login', 'login'], ['/register', 'register'], ['/forgot-password', 'forgot-password'], ['/reset-password/ui-qa-token', 'reset-password'], ['/shop', 'shop']]) {
                    await go(url);
                    assert.equal(await page.locator('html').getAttribute('data-theme'), theme);
                    assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), `${url} ${width} ${theme}`);
                    if (await page.locator('.auth-main').count()) {
                        assert.equal(await page.locator('main h1').count(), 1);
                        assert.equal(await page.locator('.auth-story').isVisible(), width >= 768);
                        const submit = await page.locator('.auth-submit').boundingBox();
                        assert(submit.height >= 44 && submit.y + submit.height < 960, `${url} submit ${width}px`);
                    }
                    await page.screenshot({ path: path.join(output, `guest-${width}-${theme}-${screen}.png`), animations: 'disabled' });
                }
            }
        }
        await page.setViewportSize({ width: 390, height: 844 });
        await go('/');
        const storeIcon = page.locator('.landing-art > svg');
        const canopy = storeIcon.locator('.storefront-canopy');
        assert(await storeIcon.isVisible());
        assert.equal(await storeIcon.evaluate(element => getComputedStyle(element).animationName), 'none');
        assert.equal(await canopy.evaluate(element => getComputedStyle(element).animationName), 'none');
        await page.emulateMedia({ reducedMotion: 'no-preference' });
        await go('/');
        await storeIcon.evaluate(element => Promise.all(element.getAnimations().map(animation => animation.finished)));
        assert.equal(await storeIcon.evaluate(element => getComputedStyle(element).animationName), 'storefront-arrive');
        assert.equal(await storeIcon.evaluate(element => getComputedStyle(element).animationIterationCount), '1');
        assert.equal(await canopy.evaluate(element => getComputedStyle(element).animationName), 'storefront-canopy-settle');
        await page.emulateMedia({ reducedMotion: 'reduce' });
        const search = page.getByRole('searchbox');
        await search.fill('Indomie');
        await search.press('Enter');
        await page.waitForURL('**/shop?search=Indomie');
        const matchingProducts = await page.locator('.catalog-product h2').allTextContents();
        assert(matchingProducts.length > 0 && matchingProducts.every(name => name.includes('Indomie')));
        await go('/');
        await page.locator('.landing-shortcuts a[href="#categories"]').click();
        await page.waitForURL('**/#categories');
        const category = page.locator('.landing-categories a[href*="category="]').first();
        const categoryUrl = await category.getAttribute('href');
        await category.click();
        await page.waitForURL(categoryUrl);
        assert.equal(await page.locator('#category-filter').inputValue(), new URL(categoryUrl).searchParams.get('category'));
        await go('/');
        const featured = page.locator('.landing-product').first();
        await featured.focus();
        await page.keyboard.press('Enter');
        await picker.locator('.picker-quantity input').waitFor({ state: 'visible' });
        const initialSubtotal = await picker.locator('[data-picker-total]').textContent();
        await picker.locator('.picker-quantity').getByRole('button', { name: 'Tambah jumlah' }).click();
        assert.equal(await picker.locator('.picker-quantity input').inputValue(), '2');
        assert.notEqual(await picker.locator('[data-picker-total]').textContent(), initialSubtotal);
        assert.equal(new URL(page.url()).hash, '#add-menu');
        await confirmProduct();
        assert.equal(await page.locator('[data-cart-count]').textContent(), '2');
        assert.match(await page.locator('#cart-notice').textContent(), /2 ×/);
        assert.match(await featured.locator('[data-product-quantity]').textContent(), /2/);
        assert(await featured.evaluate(element => element === document.activeElement));
        results.push('Landing storefront motion, search, category navigation and keyboard product picker with live subtotal');
        await go('/');
        await checkMobileNavbar(false);
        await page.setViewportSize({ width: 1024, height: 844 });
        const account = page.locator('.store-tools .account-menu');
        const accountTrigger = account.locator(':scope > summary');
        await accountTrigger.focus();
        await page.keyboard.press('Enter');
        const accountLanguage = account.locator('.locale-switcher');
        const accountLanguageTrigger = accountLanguage.locator('summary');
        await accountLanguageTrigger.focus();
        await page.keyboard.press('Enter');
        await page.keyboard.press('Tab');
        await page.keyboard.press('Escape');
        assert(await account.evaluate(element => element.open));
        assert(await accountLanguage.evaluate(element => !element.open));
        assert(await accountLanguageTrigger.evaluate(element => element === document.activeElement));
        await page.keyboard.press('Escape');
        assert(await accountTrigger.evaluate(element => element === document.activeElement));
        await page.setViewportSize({ width: 390, height: 844 });
        await accountTrigger.click();
        assert(await account.locator('a[href$="/register"]').isVisible());
        assert(await account.locator('.account-shop-link').isVisible());
        await account.locator('a[href$="/login"]').click();
        await page.waitForURL('**/login');
        assert.equal(await page.locator('.store-nav [data-cart-count]').textContent(), '2');
        assert.equal(await page.locator('.auth-story svg').getAttribute('viewBox'), '56 53 408 280');
        await checkMobileNavbar(false, 'auth');

        const language = account.locator('.locale-switcher');
        const languageTrigger = language.locator('summary');
        await accountTrigger.click();
        await languageTrigger.focus();
        await page.keyboard.press('Enter');
        await page.keyboard.press('Tab');
        await page.keyboard.press('Escape');
        assert(await languageTrigger.evaluate(element => element === document.activeElement && !element.parentElement.open));
        for (const locale of ['en', 'id']) {
            if (!(await languageTrigger.isVisible())) await accountTrigger.click();
            await languageTrigger.click();
            await Promise.all([
                page.waitForNavigation(),
                language.locator(`button[value="${locale}"]`).click(),
            ]);
            assert.equal(await page.locator('html').getAttribute('lang'), locale);
        }
        const toggleTheme = account.locator('.account-settings [data-theme-toggle]');
        await accountTrigger.click();
        await toggleTheme.focus();
        await page.keyboard.press('Space');
        assert(await account.evaluate(element => element.open));
        assert.equal(await toggleTheme.getAttribute('aria-pressed'), 'false');
        await page.reload();
        assert.equal(await page.locator('html').getAttribute('data-theme'), 'light');
        await accountTrigger.click();
        assert.equal(await toggleTheme.getAttribute('aria-pressed'), 'false');
        await page.keyboard.press('Escape');
        assert.equal(await page.locator('html').getAttribute('lang'), 'id');
        const remember = page.locator('.auth-options label');
        await remember.click();
        assert(await remember.locator('input').isChecked());
        await remember.click();
        assert(!(await remember.locator('input').isChecked()));
        const passwordField = page.locator('input[name=password]');
        const passwordToggle = page.locator('[data-password-toggle]');
        await passwordField.fill('invalid-qa-password');
        await passwordToggle.click();
        assert.equal(await passwordField.getAttribute('type'), 'text');
        await passwordToggle.click();
        assert.equal(await passwordField.getAttribute('type'), 'password');
        await page.locator('[name=email]').fill('missing@warbun.local');
        await page.locator('.auth-submit').click();
        await page.locator('#error-email').waitFor({ state: 'visible' });
        assert.equal(await page.locator('#field-email').getAttribute('aria-invalid'), 'true');
        assert.equal(await page.locator('.auth-form-section [role=alert]').count(), 0);
        assert.equal(await page.locator('#field-email').getAttribute('aria-describedby'), 'error-email');
        results.push('48 guest renders at 320/390/834/1440px in light and dark, keyboard account/language controls, ID/EN and theme persistence, password visibility and inline login error');

        await page.locator('.auth-options a').press('Enter');
        await page.waitForURL('**/forgot-password');
        await page.locator('#field-email').fill('customer@warbun.local');
        await page.locator('.auth-submit').click();
        await page.locator('.auth-session-status').waitFor();
        await page.locator('.auth-alternative a').click();
        await page.waitForURL('**/login');
        await go('/reset-password/ui-qa-token?email=customer@warbun.local');
        await page.locator('#field-password').fill('QA-new-password');
        await page.locator('#field-password_confirmation').fill('QA-new-password');
        await page.locator('.auth-submit').click();
        await page.locator('#error-email').waitFor();
        assert.equal(await page.locator('#field-email').getAttribute('aria-describedby'), 'error-email');
        await go('/register');
        assert.equal(await page.locator('#field-password').getAttribute('aria-describedby'), 'help-password');
        await page.locator('#field-name').fill('QA Auth');
        await page.locator('#field-email').fill('qa-auth@warbun.local');
        await page.locator('#field-password').fill('QA-register-password');
        await page.locator('#field-password_confirmation').fill('QA-register-password');
        await page.locator('.auth-submit').click();
        await page.waitForURL('**/my-orders');
        for (const width of [320, 1440]) {
            await page.setViewportSize({ width, height: 844 });
            for (const theme of ['light', 'dark']) {
                await page.evaluate(value => localStorage.setItem('warbun_theme', value), theme);
                for (const screen of ['confirm-password', 'verify-email']) {
                    await go('/' + screen);
                    assert(await page.locator('.auth-submit').isVisible());
                    assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth));
                    await page.screenshot({ path: path.join(output, `auth-${width}-${theme}-${screen}.png`), animations: 'disabled' });
                }
            }
        }
        await page.locator('.auth-submit').click();
        await page.locator('.auth-session-status').waitFor();
        await page.locator('.auth-alternative button').click();
        await page.waitForURL('**/');
        await page.setViewportSize({ width: 390, height: 844 });
        results.push('Reset link request, invalid reset link inline error, registration, responsive password confirmation and verification prompt, resend and sign out');

        await page.evaluate(() => {
            localStorage.removeItem('warbun_cart');
            window.dispatchEvent(new Event('warbun:cartchange'));
        });
        const savedTheme = await page.evaluate(() => localStorage.getItem('warbun_theme'));
        const catalogViewport = page.viewportSize();
        await page.setViewportSize({ width: 1440, height: 900 });
        for (const theme of ['light', 'dark']) {
            await page.emulateMedia({ colorScheme: theme === 'light' ? 'dark' : 'light' });
            await page.evaluate(value => localStorage.setItem('warbun_theme', value), theme);
            await go('/shop');
            assert.equal(await page.locator('html').getAttribute('data-theme'), theme);
            for (const [control, token] of [['[rel=next]', '--surface'], ['[aria-current=page]:visible', '--action']]) {
                const { actual, expected } = await page.locator('.shop-pagination ' + control).evaluate((element, name) => {
                    const style = getComputedStyle(element);
                    const color = document.createElement('span').style;
                    color.backgroundColor = style.getPropertyValue(name).trim();
                    return { actual: style.backgroundColor, expected: color.backgroundColor };
                }, token);
                assert.equal(actual, expected, `Pagination respects the Warbun ${theme} theme`);
            }
        }
        await page.emulateMedia({ colorScheme: null });
        await page.evaluate(value => {
            if (value) localStorage.setItem('warbun_theme', value);
            else localStorage.removeItem('warbun_theme');
        }, savedTheme);
        await page.setViewportSize(catalogViewport);
        await go('/shop');
        assert(await page.locator('.catalog-pagination nav a[href*="page=2"]:visible').first().isVisible());
        assert(!(await page.locator('.catalog-pagination').textContent()).includes('<nav'));
        await page.evaluate(() => { window.catalogDocument = true; });
        const catalogSearch = page.locator('#product-search');
        const catalogRequests = [];
        const collectSearch = request => {
            const url = new URL(request.url());
            if (request.resourceType() === 'fetch' && url.pathname === '/shop' && url.searchParams.has('search')) {
                catalogRequests.push(url.searchParams.get('search'));
            }
        };
        page.on('request', collectSearch);
        assert.equal(await page.locator('.catalog-filters button').count(), 0);
        await catalogSearch.fill('In');
        await page.waitForTimeout(100);
        await catalogSearch.fill('Indomie');
        await page.waitForURL('**/shop?search=Indomie');
        await page.waitForFunction(() => document.querySelector('#catalog-content').getAttribute('aria-busy') === 'false');
        assert.deepEqual(catalogRequests, ['Indomie']);
        assert((await page.locator('.catalog-product h2').allTextContents()).every(name => name.includes('Indomie')));
        page.off('request', collectSearch);

        await page.locator('[data-catalog-category-filter="makanan"]').click();
        await page.waitForURL('**/shop?search=Indomie&category=makanan');
        await page.waitForFunction(() => document.querySelector('#catalog-content').getAttribute('aria-busy') === 'false');
        assert(await page.locator('.catalog-product').count());
        assert.equal(await page.locator('[data-catalog-category-filter="makanan"]').getAttribute('aria-current'), 'true');
        await page.goBack();
        assert.equal(await page.locator('#category-filter').inputValue(), '');
        await page.locator('.catalog-results [data-catalog-clear]').click();
        await page.waitForURL('**/shop');
        const nextPage = page.locator('.catalog-pagination a[href*="page=2"]:visible').first();
        await nextPage.click();
        await page.waitForURL('**/shop?page=2');
        await page.waitForFunction(() => document.querySelector('#catalog-content').getAttribute('aria-busy') === 'false');
        const activePage = page.locator('.shop-pagination [aria-current=page]:visible');
        assert.match(await activePage.getAttribute('aria-label') ?? await activePage.textContent(), /2/);

        const offline = '**/shop?search=zz-no-product-zz';
        await page.route(offline, route => route.abort());
        await catalogSearch.fill('zz-no-product-zz');
        await page.locator('[data-catalog-error]').waitFor({ state: 'visible' });
        await page.unroute(offline);
        await page.locator('[data-catalog-retry]').click();
        await page.locator('.catalog-empty').waitFor({ state: 'visible' });
        assert(await page.evaluate(() => window.catalogDocument));
        results.push('Catalog debounce, category, Back, themed pagination and retry update the same document');

        await go('/shop?search=Indomie');
        assert.equal(await page.evaluate(() => typeof crypto.randomUUID), 'undefined');
        const productCard = page.locator('.catalog-product').first();
        const addToCart = productCard.locator('[data-product]');
        const product = JSON.parse(await addToCart.getAttribute('data-product'));
        const detailUrl = await productCard.locator('.catalog-product-image').getAttribute('href');
        const secondTab = await context.newPage();
        try {
            await secondTab.goto('/');
            await addToCart.click();
            await picker.locator('.picker-quantity input').waitFor({ state: 'visible' });
            const selectionUrl = new URL(page.url());
            assert.equal(selectionUrl.searchParams.get('product'), String(product.id));
            assert.equal(selectionUrl.searchParams.get('search'), 'Indomie');
            assert.equal(selectionUrl.hash, '#add-menu');
            assert.equal(await picker.locator('h2').textContent(), product.name);
            await page.goBack();
            await picker.waitFor({ state: 'hidden' });
            assert.equal(new URL(page.url()).searchParams.get('product'), null);
            await page.goForward();
            await picker.locator('.picker-quantity input').waitFor({ state: 'visible' });
            await secondTab.goto(selectionUrl.href);
            await secondTab.locator('#store-overlay .picker-quantity input').waitFor({ state: 'visible' });
            assert.equal(await secondTab.locator('#store-overlay h2').textContent(), product.name);
            await secondTab.reload();
            await secondTab.locator('#store-overlay .picker-quantity input').waitFor({ state: 'visible' });
            assert.equal(await secondTab.locator('#store-overlay h2').textContent(), product.name);
            await secondTab.locator('[data-store-close]').click();
            await secondTab.waitForURL('**/shop?search=Indomie');
            await page.screenshot({ path: path.join(output, 'add-menu-sheet.png') });
            await confirmProduct();
            assert((await page.locator('#cart-notice').textContent()).includes(`1 × ${product.name}`));
            assert.equal(await page.locator('[data-cart-count]').textContent(), '1');
            const stepper = productCard.locator('[data-catalog-quantity]');
            const quantity = stepper.locator('input');
            assert.equal(await quantity.inputValue(), '1');
            assert(!(await addToCart.isVisible()));
            await stepper.locator('[data-quantity-step="1"]').click();
            assert.equal(await quantity.inputValue(), '2');
            await quantity.fill('1');
            await quantity.press('Enter');
            assert.equal(await page.locator('[data-cart-count]').textContent(), '1');
            await stepper.locator('[data-quantity-step="-1"]').click();
            assert(await addToCart.isVisible());
            assert.equal(await page.locator('[data-cart-count]').textContent(), '0');
            await addToCart.click();
            await confirmProduct();
            assert.match(await page.locator('[data-dock-count]').textContent(), /^1/);
            await secondTab.waitForFunction(() => document.querySelector('[data-cart-count]').textContent === '1');
            await page.screenshot({ path: path.join(output, 'cart-add-toast.png') });

            await go(detailUrl);
            await page.locator('[data-product]').click();
            assert.equal(page.url(), detailUrl);
            assert.equal(await page.locator('[data-cart-count]').textContent(), '2');
            assert((await page.locator('#cart-notice').textContent()).includes(`1 × ${product.name}`));
            await page.setViewportSize({ width: 320, height: 720 });
            await page.locator('[data-open-cart]').click();
            const cartDialog = page.locator('#store-overlay');
            assert.equal(Math.round((await cartDialog.boundingBox()).width), 320);
            assert(await cartDialog.locator('[data-store-body]').evaluate(element => element.scrollWidth <= element.clientWidth));
            const plus = cartDialog.locator('[data-cart-control=increase]');
            await plus.focus();
            await page.keyboard.press('Enter');
            assert(await plus.evaluate(element => element === document.activeElement));
            assert.equal(await page.locator('[data-cart-count]').textContent(), '3');
            await cartDialog.locator('[data-cart-control=remove]').click();
            assert.equal(await page.locator('[data-cart-count]').textContent(), '0');
            assert.match(await cartDialog.locator('[data-cart-dialog-notice]').textContent(), /dihapus/);
            await secondTab.waitForFunction(() => document.querySelector('[data-cart-count]').textContent === '0');
            await page.keyboard.press('Escape');
            await page.waitForFunction(() => !history.state?.warbunOverlay);
            await page.setViewportSize({ width: 390, height: 844 });

            await go('/shop?search=Indomie');
            await page.evaluate(product => {
                localStorage.setItem('warbun_cart', JSON.stringify([{ ...product, quantity: product.stock }]));
                window.dispatchEvent(new Event('warbun:cartchange'));
            }, product);
            assert(await stepper.locator('[data-quantity-step="1"]').isDisabled());
            await quantity.fill(String(Number(product.stock) + 1));
            await quantity.press('Enter');
            assert.match(await page.locator('#cart-notice').textContent(), /mencapai stok/);
            assert.equal(await page.locator('[data-cart-count]').textContent(), String(product.stock));
            await page.evaluate(() => {
                localStorage.removeItem('warbun_cart');
                window.dispatchEvent(new Event('warbun:cartchange'));
            });
            results.push('Product picker deep-link, refreshable selection, Back/Forward, controls, cart badge, cross-tab updates, and stock cap');
        } finally {
            await secondTab.close();
        }

        await login('owner@warbun.local');
        await page.setViewportSize({ width: 1440, height: 960 });
        await go('/dashboard');
        const desktopReports = page.locator('.desktop-sidebar [data-nav-group="reports"]');
        const desktopReportSummary = desktopReports.locator('summary');
        const reportLink = desktopReports.locator('a[href$="/reports/sales"]');
        assert(!(await reportLink.isVisible()));
        await desktopReportSummary.press('Enter');
        assert(await reportLink.isVisible());
        await desktopReportSummary.press('Space');
        assert(!(await reportLink.isVisible()));
        await desktopReportSummary.click();
        await reportLink.click();
        await page.waitForURL('**/reports/sales');
        assert(await desktopReports.evaluate(group => group.open));
        assert.equal(await reportLink.getAttribute('aria-current'), 'page');
        await page.setViewportSize({ width: 390, height: 844 });
        await page.locator('[data-open-menu]').click();
        const mobileReports = page.locator('#workspace-menu [data-nav-group="reports"]');
        assert(await mobileReports.evaluate(group => group.open));
        await mobileReports.locator('summary').click();
        assert(!(await mobileReports.locator('a').first().isVisible()));
        await page.keyboard.press('Escape');
        await page.locator('#workspace-menu').waitFor({ state: 'hidden' });
        assert(await page.locator('[data-open-menu]').evaluate(element => element === document.activeElement));
        results.push('Report menu expands by keyboard on desktop, follows the active route, and collapses in the mobile drawer');

        await page.setViewportSize({ width: 1440, height: 960 });
        const previousTableTheme = await page.evaluate(() => localStorage.getItem('warbun_theme'));
        for (const theme of ['light', 'dark']) {
            await page.evaluate(theme => localStorage.setItem('warbun_theme', theme), theme);
            for (const url of ['/pos/history', '/audit']) {
                await go(url);
                assert.equal(await page.locator('html').getAttribute('data-theme'), theme);
                const cell = page.locator('main tbody tr').first().locator('td').first();
                const initial = await cell.evaluate(element => getComputedStyle(element).backgroundColor);
                await cell.hover();
                await page.waitForFunction(initial => {
                    const element = document.querySelector('main tbody tr:first-child td');
                    const reference = document.createElement('span');
                    reference.style.backgroundColor = 'var(--cms-record-hover)';
                    element.append(reference);
                    const expected = getComputedStyle(reference).backgroundColor;
                    const background = getComputedStyle(element).backgroundColor;
                    reference.remove();
                    return background !== initial && background === expected;
                }, initial);
            }
        }
        await page.evaluate(theme => {
            if (theme === null) localStorage.removeItem('warbun_theme');
            else localStorage.setItem('warbun_theme', theme);
        }, previousTableTheme);
        results.push('Sales history and audit table hover follow the Warbun theme tokens');
        for (const width of (process.env.QA_INTERACTIONS_ONLY ? [] : [390, 834, 1440])) {
            await page.setViewportSize({ width, height: 1000 });
            for (const theme of ['light', 'dark']) {
                await page.evaluate(t => localStorage.setItem('warbun_theme', t), theme);
                for (let i = 0; i < paths.length; i++) {
                    await go(paths[i]);
                    assert.equal(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1), true, `${paths[i]} ${width} ${theme}`);
                    assert.equal(await page.locator('html').getAttribute('data-theme'), theme);
                    await page.screenshot({ path: path.join(output, `${width}-${theme}-${i}.png`), animations: 'disabled' });
                }
                results.push(`${paths.length} owner pages: ${width}px ${theme}`);
            }
        }
        await page.setViewportSize({ width: 390, height: 844 });
        await go('/products');
        const productFilters = page.getByRole('search');
        await productFilters.getByRole('searchbox').fill('zz-no-product-zz');
        await productFilters.getByRole('button', { name: 'Filter' }).click();
        await page.waitForURL('**/products?search=*');
        assert.equal(await page.locator('tbody td[colspan="8"]').count(), 1);
        await productFilters.locator('a[href$="/products"]').click();
        await page.waitForURL('**/products');
        assert(await page.locator('tbody .crud-action').count());
        const drawer = page.locator('#workspace-menu');
        const menuTrigger = page.locator('[data-open-menu]');
        await menuTrigger.click();
        await page.keyboard.press('Escape');
        await drawer.waitFor({ state: 'hidden' });
        assert(await menuTrigger.evaluate(element => element === document.activeElement));
        await page.setViewportSize({ width: 1000, height: 844 });
        await menuTrigger.click();
        await page.setViewportSize({ width: 1100, height: 844 });
        assert(await drawer.isVisible());
        await page.setViewportSize({ width: 1200, height: 844 });
        await drawer.waitFor({ state: 'hidden' });
        await page.waitForFunction(() => document.activeElement.matches('.desktop-sidebar [aria-current="page"]'));
        results.push('Admin product filter and reset, drawer Escape and focus across tablet/desktop breakpoint');

        await page.setViewportSize({ width: 390, height: 844 });
        await go('/profile');
        const deleteTrigger = page.locator('[data-open-named-modal]');
        await deleteTrigger.click();
        const confirmation = page.locator('[data-modal-name]');
        await assert.doesNotReject(() => confirmation.waitFor({ state: 'visible' }));
        await page.keyboard.press('Tab');
        assert(await confirmation.evaluate(e => e.contains(document.activeElement)));
        await page.keyboard.press('Escape');
        await confirmation.waitFor({ state: 'hidden' });
        assert(await deleteTrigger.evaluate(e => e === document.activeElement));
        results.push('Trusted pointer and keyboard: modal open, focus containment, Escape and focus return');

        await go('/shop');
        await page.evaluate(() => { localStorage.removeItem('warbun_cart'); window.dispatchEvent(new Event('warbun:cartchange')); });
        await page.locator('.catalog-product-image').first().click();
        const overlay = page.locator('#store-overlay');
        await overlay.waitFor({ state: 'visible' });
        await confirmProduct();
        assert(await page.locator('[data-dock-count]').textContent());
        await page.screenshot({path:path.join(output,'add-menu-confirmation.png')});
        const footerLink = page.locator('.store-footer a').last();
        await footerLink.focus();
        await page.evaluate(() => window.scrollTo(0, document.documentElement.scrollHeight));
        const footerBounds = await footerLink.boundingBox();
        const dockBounds = await page.locator('[data-store-dock]').boundingBox();
        assert(footerBounds.y + footerBounds.height < dockBounds.y, 'Cart dock leaves footer links reachable');
        await page.locator('[data-open-cart]').click();
        await overlay.waitFor({state:'visible'});
        assert.equal(await overlay.evaluate(e => e.open), true);
        await page.keyboard.press('Escape');
        await page.waitForTimeout(100);
        await page.locator('[data-open-cart]').click();
        await page.locator('[data-checkout-nav]').click();
        await page.waitForURL('**/cart');
        results.push('Product picker → add → cart dock → cart sheet');

        await page.setViewportSize({ width: 1440, height: 1000 });
        await go('/shelves');
        await page.locator('[data-layout-edit]').click();
        const previousSavedY=Number(await page.locator('[data-layout-field=y]').inputValue());
        for(const [key,value] of [['width','2'],['height','2'],['x','0']]){await page.locator('[data-layout-field='+key+']').fill(value);await page.locator('[data-layout-field='+key+']').dispatchEvent('change');}
        await page.locator('[data-layout-field=y]').fill('0');
        await page.locator('[data-layout-field=y]').dispatchEvent('change');
        const first = page.locator('.floor-rack').first();
        const box = await first.boundingBox();
        const initialY = Number(await page.locator('[data-layout-field=y]').inputValue());
        await page.mouse.move(box.x + 10, box.y + 10);
        await page.mouse.down();
        await page.mouse.move(box.x + 10, box.y + (previousSavedY===4 ? 250 : 170), { steps: 10 });
        await page.mouse.up();
        await page.waitForTimeout(100);
        assert.notEqual(Number(await page.locator('[data-layout-field=y]').inputValue()), initialY, 'Pointer drag changes logical geometry');
        await page.locator('.floor-rack').first().focus();
        assert(await page.locator('.floor-rack').first().evaluate(e=>e===document.activeElement));
        await page.keyboard.press('ArrowRight');
        assert.equal(await page.locator('[data-layout-field=x]').inputValue(),'1');
        await page.keyboard.press('Shift+ArrowRight');
        assert.equal(await page.locator('[data-layout-field=width]').inputValue(),'3');
        await page.screenshot({path:path.join(output,'shelf-editor.png')});
        await page.locator('[data-layout-save]').click();
        await page.waitForFunction(() => document.querySelector('[data-layout-save]').disabled);
        await page.reload(); await page.waitForLoadState('networkidle');
        assert(await page.locator('.floor-rack').count());
        await page.locator('.floor-rack').first().click();
        await page.locator('#shelf-products-dialog').waitFor({ state: 'visible' });
        await page.waitForFunction(() => document.querySelector('[data-shelf-detail]').textContent.includes('IND-'));
        await page.keyboard.press('Escape');
        results.push('Shelf drag, save/reload and live product detail');

        await login('customer@warbun.local');
        await go('/');
        await checkMobileNavbar(true);
        await page.locator('.store-tools .account-menu > summary').focus();
        await page.keyboard.press('Enter');
        const customerMenu = page.locator('.store-tools .account-popover');
        assert(await customerMenu.locator('a[href$="/profile"]').isVisible());
        assert(await customerMenu.locator('form[action$="/logout"] button').isVisible());
        assert.equal(await customerMenu.locator('a[href$="/login"], a[href$="/register"]').count(), 0);
        const customerTheme = customerMenu.locator('[data-theme-toggle]');
        const priorTheme = await customerTheme.getAttribute('aria-pressed');
        await customerTheme.click();
        assert.equal(await customerTheme.getAttribute('aria-pressed'), priorTheme === 'true' ? 'false' : 'true');
        await customerTheme.click();
        assert.equal(await customerTheme.getAttribute('aria-pressed'), priorTheme);
        const menuBounds = await customerMenu.boundingBox();
        assert(menuBounds.x >= 0 && menuBounds.x + menuBounds.width <= 390);
        await page.keyboard.press('Escape');
        assert(!(await customerMenu.isVisible()));
        results.push('Landing and auth use one mobile header with persistent cart count, guest sign-in/register in Account, signed-in profile/logout, and theme switching inside Account');
        await go('/cart');
        await page.waitForFunction(() => !document.querySelector('#checkoutBtn').disabled);
        await page.locator('#checkoutBtn').click();
        await page.waitForURL(/order-success\/\d+/);
        await go('/my-orders');
        await page.locator('[data-order-receipt]').first().click();
        await page.screenshot({path:path.join(output,'receipt-sheet.png')});
        assert(await page.locator('#store-overlay').evaluate(e => e.open));
        await page.keyboard.press('Escape');
        assert.equal((await page.request.get('/users')).status(),403);
        results.push('Customer checkout, saved receipt and CMS denial');
        await go('/shop');
        await page.locator('.catalog-product-image').first().click();
        await confirmProduct();
        await go('/cart');
        await page.route('**/cart/quote', route=>route.abort());
        await page.reload(); await page.waitForLoadState('networkidle');
        assert(await page.locator('#quote-retry').isVisible());
        assert(await page.locator('#checkoutBtn').isDisabled());
        await page.unroute('**/cart/quote'); await page.locator('#quote-retry').click();
        await page.waitForFunction(()=>!document.querySelector('#checkoutBtn').disabled);
        results.push('Quote network failure disables checkout; retry recovers');
        await login('owner@warbun.local');
        await page.setViewportSize({width:1440,height:1000});
        await go('/pos');
        if(await page.locator('[name=opening_cash]').count()){
            await page.locator('[name=opening_cash]').fill('10000');
            await page.locator('form[action$="/pos/open-shift"] button').click();
            await page.waitForLoadState('networkidle');
        }
        const posTheme = await page.locator('html').getAttribute('data-theme');
        const nextPaymentStep = page.locator('[data-pos-checkout-next]');
        const previousPaymentStep = page.locator('[data-pos-checkout-back]');
        const orderType = page.locator('.pos-fulfillment');
        const selectedType = orderType.locator('label:has(input:checked)');
        const selectedTypeContrast = () => selectedType.evaluate(label => {
            const luminance = color => {
                const [red, green, blue] = color.match(/\d+(?:\.\d+)?/g).slice(0, 3).map(channel => {
                    const srgb = Number(channel) / 255;
                    return srgb <= 0.04045 ? srgb / 12.92 : ((srgb + 0.055) / 1.055) ** 2.4;
                });
                return 0.2126 * red + 0.7152 * green + 0.0722 * blue;
            };
            const text = luminance(getComputedStyle(label.querySelector('span')).color);
            const background = luminance(getComputedStyle(label).backgroundColor);
            return (Math.max(text, background) + 0.05) / (Math.min(text, background) + 0.05);
        });
        for (const width of [1440, 390]) {
            await page.setViewportSize({ width, height: 844 });
            for (const theme of ['light', 'dark']) {
                await page.evaluate(value => localStorage.setItem('warbun_theme', value), theme);
                await go('/pos');
                assert.equal(await page.locator('html').getAttribute('data-theme'), theme);
                await page.locator('[data-pos-quick-add]:enabled').first().click();
                if (width === 390) await page.locator('[data-pos-cart-toggle]').click();
                await page.locator('[data-pos-checkout-open]').click();
                await nextPaymentStep.click();
                await nextPaymentStep.click();
                const direct = orderType.locator('input[value="in_store"]');
                const delivery = orderType.locator('input[value="delivery"]');
                const deliveryCustomerRequired = page.locator('#posDeliveryCustomerRequired');
                assert(await direct.isChecked());
                assert(await deliveryCustomerRequired.isHidden());
                const radioBounds = await direct.boundingBox();
                const textBounds = await selectedType.locator('span').boundingBox();
                assert(radioBounds.x + radioBounds.width < textBounds.x && Math.abs(
                    radioBounds.y + radioBounds.height / 2 - textBounds.y - textBounds.height / 2
                ) <= 1, `Selected radio and label align at ${width}px in ${theme} mode`);
                assert(await selectedTypeContrast() >= 4.5, `Direct sale label contrast at ${width}px in ${theme} mode`);
                await orderType.locator('label:has(input[value="delivery"]) span').click();
                assert(await delivery.isChecked());
                assert(await deliveryCustomerRequired.isVisible());
                assert(await selectedTypeContrast() >= 4.5, `Delivery label contrast at ${width}px in ${theme} mode`);
                await delivery.press('ArrowLeft');
                assert(await direct.isChecked());
                assert(await direct.evaluate(input => input.matches(':focus-visible')));
                assert(await deliveryCustomerRequired.isHidden());
                await orderType.screenshot({ path: path.join(output, `pos-order-type-${width}-${theme}.png`) });
            }
        }
        results.push('Selected POS order type is readable in both themes on desktop and mobile and works by label click and keyboard');
        await page.setViewportSize({ width: 1440, height: 1000 });
        await page.evaluate(value => localStorage.setItem('warbun_theme', value), posTheme);
        await go('/pos');
        assert(await page.locator('[name=closing_cash]').isHidden());
        assert(await page.locator('[data-pos-checkout-open]').isDisabled());
        await page.locator('.pos-shift > summary').press('Enter');
        assert(await page.locator('[name=closing_cash]').isVisible());
        await page.locator('.pos-shift > summary').press('Enter');
        await page.route('**/pos/products?*', route => route.abort(), { times: 1 });
        await page.locator('#productSearch').fill('Indomie Goreng');
        await page.locator('#retryProductsBtn').waitFor();
        await page.locator('#retryProductsBtn').click();
        await page.waitForFunction(()=>document.querySelectorAll('#productList [data-pos-product-details]').length===1);
        const quickAdd = page.locator('[data-pos-quick-add]');
        await quickAdd.press('Enter');
        assert(await page.locator('#productDialog').isHidden());
        assert.equal(await page.locator('[data-pos-quantity]').textContent(), '1');
        assert.match(await quickAdd.textContent(), /1/);
        const increase = page.locator('[data-pos-action="increase"]');
        await increase.press('Enter');
        assert.equal(await page.locator('[data-pos-quantity]').textContent(), '2');
        assert(await increase.evaluate(button => button === document.activeElement));
        await page.setViewportSize({ width: 390, height: 844 });
        assert.match(await page.locator('#posDockCount').innerText(), /2/);
        assert.match(await page.locator('#posDockTotal').innerText(), /7[.,]000/);
        await page.locator('[data-pos-cart-toggle]').click();
        await page.locator('[data-pos-action="remove"]').click();
        assert(await page.locator('[data-pos-checkout-open]').isDisabled());
        await page.keyboard.press('Escape');
        await page.setViewportSize({ width: 1440, height: 1000 });
        results.push('POS close-shift disclosure, catalog retry, keyboard quick add, cart focus, mobile dock quantity and total, and empty payment gate');
        await page.locator('#productList [data-pos-product-details]').first().click();
        await page.locator('#addProductBtn').click();
        await page.locator('[data-pos-checkout-open]').click();
        await page.route('**/pos/delivery-quote', route => route.abort());
        await page.locator('#posDiscountOptions summary').click();
        await page.locator('#discount').fill('99999');
        assert((await page.locator('#posDiscountError').innerText()).length > 0);
        assert(await nextPaymentStep.isDisabled());
        await page.locator('#discount').fill('0');
        await nextPaymentStep.click();
        await nextPaymentStep.click();
        await page.locator('input[value="delivery"]').check();
        assert(await nextPaymentStep.isDisabled());
        assert(await page.locator('#deliveryFields').isHidden());
        await page.locator('[data-pos-choose-delivery-customer]').click();
        assert(await page.locator('#posCustomerSearch').evaluate(input => input === document.activeElement));
        await page.locator('#newCustomerBtn').click();
        assert(await page.locator('#customerDialog').isVisible());
        await page.keyboard.press('Escape');
        await page.locator('#customerDialog').waitFor({state: 'hidden'});
        assert(await page.locator('#newCustomerBtn').evaluate(button => document.activeElement === button));
        await page.locator('#posCustomerSearch').fill('Sari');
        await page.locator('#posCustomerResults').getByRole('button', {name: /Demo Bu Sari/}).click();
        await nextPaymentStep.click();
        await page.locator('#posDeliveryRetry').waitFor();
        assert(await nextPaymentStep.isDisabled());
        await page.unroute('**/pos/delivery-quote');
        await page.locator('#posDeliveryRetry').click();
        await page.waitForFunction(() => !document.querySelector('[data-pos-checkout-next]').disabled);
        assert.match(await page.locator('#total').innerText(), /13[.,]500/);
        await nextPaymentStep.click();
        assert(await page.locator('#paidAmount').evaluate(input => document.activeElement === input));
        assert.match(await page.locator('#posReviewTotal').innerText(), /13[.,]500/);
        results.push('POS delivery holds review until a shipping estimate is available, then focuses the amount with the full total');
        await page.locator('#exactAmount').click();
        await page.locator('#printReceipt').uncheck();
        const [deliveryReceipt] = await Promise.all([
            context.waitForEvent('page'),
            page.locator('#payBtn').click(),
        ]);
        await deliveryReceipt.waitForURL(/pos\/receipt\/\d+/);
        assert.match(await deliveryReceipt.locator('.receipt-reference').innerText(), /Alamat demo Demo Bu Sari/);
        assert.match(await deliveryReceipt.locator('.receipt-totals').innerText(), /10[.,]000/);
        await deliveryReceipt.close();
        await page.locator('#pos-checkout-dialog').waitFor({state: 'hidden'});
        assert.equal(await page.locator('[data-pos-quantity]').count(), 0);
        results.push('POS delivery receipt includes the saved address and shipping fee');

        await go('/pos');
        await page.locator('#productSearch').fill('Indomie Goreng');
        await page.waitForFunction(() => document.querySelectorAll('#productList [data-pos-quick-add]').length === 1);
        await page.locator('#productList [data-pos-quick-add]').click();
        await page.locator('[data-pos-checkout-open]').click();
        const pay = page.locator('#payBtn');
        const paid = page.locator('#paidAmount');
        const hint = page.locator('#paymentHint');
        const methods = page.locator('#paymentMethod');
        const method = value => methods.locator(`input[value="${value}"]`);
        assert.equal(await methods.getByRole('radio').count(), 5);
        assert(await method('cash').isChecked());
        assert(await method('cash').evaluate(input => document.activeElement === input));
        assert(await paid.isHidden());
        await methods.locator('label:has(input[value=debt]) span').click();
        assert(await method('debt').isChecked());
        assert(await nextPaymentStep.isDisabled());
        const phone = await page.locator('#pos-config').evaluate(element => JSON.parse(element.textContent).customers
            .find(customer => customer.name === 'Demo Bu Sari').phone);
        await page.locator('#posCustomerSearch').fill(phone);
        await page.locator('#posCustomerResults').getByRole('button', {name: /Demo Bu Sari/}).click();
        assert(await nextPaymentStep.isEnabled());
        await nextPaymentStep.click();
        assert.match(await page.locator('#posCustomerSelection').innerText(), /Demo Bu Sari/);
        await previousPaymentStep.click();
        await methods.locator('label:has(input[value=transfer]) span').click();
        assert(await method('transfer').isChecked());
        await method('transfer').press('ArrowLeft');
        assert(await method('cash').isChecked());
        await nextPaymentStep.click();
        await page.locator('#posCustomerSearch').clear();
        await page.locator('#posCustomerResults [aria-pressed="false"]').first().click();
        await nextPaymentStep.click();
        assert(await page.locator('[name=fulfillment_type][value=in_store]').isChecked());
        await nextPaymentStep.click();
        assert(await paid.evaluate(input => document.activeElement === input));
        assert.equal(await paid.getAttribute('inputmode'), 'decimal');
        assert.equal(await page.locator('#posPaymentOptions').getAttribute('open'), null);
        assert(await pay.isDisabled());
        assert((await hint.textContent()).includes('3.500'));
        await page.keyboard.type('1000');
        assert.equal(await paid.inputValue(), '1000');
        assert(await pay.isDisabled());
        assert((await hint.textContent()).includes('2.500'));
        await page.keyboard.press('Escape');
        await page.locator('[data-pos-checkout-open]').press('Enter');
        await page.keyboard.type('2000');
        assert.equal(await paid.inputValue(), '2000');
        await page.locator('#exactAmount').click();
        assert.equal(Number(await paid.inputValue()), 3500);
        assert.equal(await hint.textContent(), '');
        await paid.fill('5000');
        assert((await page.locator('#changeTotal').textContent()).includes('1.500'));
        assert(await pay.isEnabled());
        await page.screenshot({ path: path.join(output, 'pos-payment-desktop.png') });
        await page.locator('#printReceipt').uncheck();
        const [posReceipt] = await Promise.all([context.waitForEvent('page'), pay.click()]);
        await posReceipt.waitForURL(/pos\/receipt\/\d+/);
        assert((await posReceipt.locator('body').innerText()).includes('1.500'));
        await posReceipt.close();
        await page.locator('#pos-checkout-dialog').waitFor({state: 'hidden'});
        assert.equal(await page.locator('[data-pos-quantity]').count(), 0);
        results.push('POS four steps, keyboard methods, credit customer by phone, optional walk-in, and a new-tab receipt with the sale cleared');
        await page.setViewportSize({width:320,height:560});
        await page.locator('#productList [data-pos-quick-add]').click();
        await page.locator('[data-pos-cart-toggle]').click();
        await page.locator('[data-pos-checkout-open]').click();
        assert.equal(await page.locator('[data-pos-step-indicator][aria-current="step"]').getAttribute('data-pos-step-indicator'), '1');
        await methods.locator('label:has(input[value=debt]) span').click();
        assert(await nextPaymentStep.isDisabled());
        await page.locator('#posCustomerSearch').fill('Dewi');
        assert.equal(await page.locator('#posCustomerResults button').count(), 0);
        const formattedPhone = phone.replace(/^(\d{4})(\d{3})(\d+)$/, '$1-$2-$3');
        await page.locator('#posCustomerSearch').fill(formattedPhone);
        await page.locator('#posCustomerResults').getByRole('button', {name: /Demo Bu Sari/}).click();
        assert(await nextPaymentStep.isEnabled());
        await page.locator('#posDiscountOptions summary').click();
        await page.locator('#discount').fill('500');
        await page.locator('#posDiscountOptions summary').click();
        assert(await page.locator('#pos-checkout-dialog').evaluate(dialog => dialog.scrollWidth === dialog.clientWidth));
        assert(await page.locator('.pos-checkout-steps li').evaluateAll(steps => steps.every(step => step.scrollWidth <= step.clientWidth)));
        await page.screenshot({ path: path.join(output, 'pos-payment-credit-mobile.png') });
        await nextPaymentStep.click();
        assert.match(await page.locator('#posCustomerSelection').innerText(), /Demo Bu Sari/);
        await nextPaymentStep.click();
        await nextPaymentStep.click();
        assert.equal(await paid.inputValue(), '0');
        assert(await paid.evaluate(input => document.activeElement === input));
        assert(await page.locator('#exactAmount').isHidden());
        assert(await page.locator('#paymentChange').isHidden());
        assert.match(await page.locator('#posReviewCustomer').innerText(), /Demo Bu Sari/);
        assert.match(await page.locator('#posReviewTotal').innerText(), /3[.,]000/);
        await page.locator('#printReceipt').uncheck();
        const [creditReceipt] = await Promise.all([context.waitForEvent('page'), pay.click()]);
        await creditReceipt.waitForURL(/pos\/receipt\/\d+/);
        assert.match(await creditReceipt.locator('.receipt-totals').innerText(), /Utang/);
        assert.match(await creditReceipt.locator('.receipt-totals').innerText(), /3[.,]000/);
        assert.match(await creditReceipt.locator('.receipt-reference').innerText(), /Demo Bu Sari/);
        await creditReceipt.close();
        await page.locator('#pos-checkout-dialog').waitFor({state: 'hidden'});
        assert.equal(await page.locator('#pos-cart-dialog').evaluate(dialog => dialog.open), false);
        assert.equal(await page.locator('[data-pos-quantity]').count(), 0);
        results.push('POS mobile credit requires an eligible customer, keeps the choice through review, records debt, and closes both dialogs');
        await page.setViewportSize({width:390,height:844});
        await go('/orders/monitor');
        const orderDetails = page.locator('.monitor-order details').first();
        await orderDetails.locator('summary').press('Enter');
        assert(await orderDetails.evaluate(element => element.open));
        await orderDetails.locator('summary').press('Space');
        assert.equal(await orderDetails.evaluate(element => element.open), false);
        results.push('Mobile monitor details expand inline and close by keyboard');
        assert.deepEqual(errors, []);
        fs.writeFileSync(path.join(output,'results.json'), JSON.stringify({ status:'PASS', results, errors }, null,2));
        console.log(JSON.stringify({ status:'PASS', results }));
    } catch(error) {
        await page.screenshot({ path:path.join(output,'failure.png') }).catch(()=>{});
        fs.writeFileSync(path.join(output,'results.json'),JSON.stringify({status:'FAIL',results,errors,error:error.message,url:page.url()},null,2));
        throw error;
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode=1; });
