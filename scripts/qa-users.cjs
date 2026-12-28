const assert = require('node:assert/strict');
const path = require('node:path');
const fs = require('node:fs');
const { chromium } = require(process.env.PLAYWRIGHT_MODULE || 'playwright');

const baseURL = process.env.QA_BASE_URL;
const output = process.env.QA_OUTPUT;
assert(baseURL && ['127.0.0.1', 'localhost'].includes(new URL(baseURL).hostname));
assert(process.env.APP_ENV === 'testing' && process.env.DB_DATABASE?.includes('warbun-qa-'));
assert(output?.includes('warbun-qa-'));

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
        const page = await browser.newPage({ baseURL, viewport: { width: 1440, height: 900 } });
        const errors = [];
        page.on('pageerror', error => errors.push(error.message));
        await login(page, 'owner@warbun.local');
        await page.goto('/users');
        const createLink = page.locator('main a[href$="/users/create"]');
        const cashierPermissions = page.locator('.management-role-list li').filter({ hasText: 'cashier' }).locator('a');
        const roleUrl = await cashierPermissions.getAttribute('href');
        assert.equal(await page.locator('main form[method="POST"]').count(), 0);
        assert.equal(await page.locator('tbody tr').filter({ hasText: 'owner@warbun.local' }).locator('.crud-action-edit').count(), 0);

        await createLink.click();
        const create = page.locator('main form');
        const password = create.locator('[name=password]');
        assert.equal(await create.locator('[name=role]').inputValue(), '');
        assert.equal(await password.getAttribute('minlength'), '12');
        await create.locator('[name=name]').fill('QA Staff Account');
        await create.locator('[name=email]').fill('owner@warbun.local');
        await password.fill('qa-demo-staff-password');
        await page.locator('[data-password-toggle]').click();
        assert.equal(await password.getAttribute('type'), 'text');
        await page.locator('[data-password-toggle]').click();
        await create.locator('[name=role]').selectOption('cashier');
        await create.locator('button[type=submit]').click();
        await page.locator('main > [role=alert]').waitFor();
        assert.equal(await create.locator('[name=name]').inputValue(), 'QA Staff Account');
        assert.equal(await create.locator('[name=role]').inputValue(), 'cashier');
        assert.equal(await password.inputValue(), '');
        await create.locator('[name=email]').fill('qa-staff@warbun.local');
        await password.fill('qa-demo-staff-password');
        await create.locator('button[type=submit]').click();
        await page.waitForURL('**/users');

        const search = page.locator('.record-table-frame .dt-search input');
        await search.fill('qa-staff@warbun.local');
        await page.waitForURL(url => url.searchParams.get('table_search') === 'qa-staff@warbun.local');
        const staffRow = page.locator('.record-table tbody tr').filter({ hasText: 'qa-staff@warbun.local' });
        assert(await staffRow.locator('.record-status--active').isVisible());
        const edit = staffRow.locator('.crud-action-edit');
        const editUrl = await edit.getAttribute('href');
        await edit.press('Enter');
        const form = page.locator('main form');
        assert.equal(await form.locator('[name=role]').inputValue(), 'cashier');
        await form.locator('[name=role]').selectOption('manager');
        await form.locator('input[type=checkbox][name=is_active]').uncheck();
        await form.locator('button[type=submit]').click();
        await page.waitForURL('**/users');
        assert(await staffRow.locator('.record-status--muted').isVisible());
        assert.match(await staffRow.innerText(), /manager/);

        await page.goto(roleUrl);
        const permissionSearch = page.locator('[data-permission-filter] input');
        await permissionSearch.fill('no-matching-permission');
        assert(await page.locator('[data-permissions-empty]').isVisible());
        await permissionSearch.fill('reports.staff');
        const report = page.locator('input[value="reports.staff"]');
        const originalPosAccess = await page.locator('input[value="pos.access"]').isChecked();
        assert(await report.isVisible());
        assert(!(await report.isChecked()));
        await report.check();
        await page.locator('main form button[type=submit]').click();
        await page.waitForURL('**/users#role-permissions');
        await page.goto(roleUrl);
        assert(await report.isChecked());
        assert.equal(await page.locator('input[value="pos.access"]').isChecked(), originalPosAccess);

        const routes = ['/users', '/users/create', new URL(editUrl).pathname, new URL(roleUrl).pathname];
        for (const theme of ['light', 'dark']) {
            await page.evaluate(theme => localStorage.setItem('warbun_theme', theme), theme);
            for (const width of [320, 390, 834, 1440]) {
                await page.setViewportSize({ width, height: 900 });
                for (const route of routes) {
                    assert.equal((await page.goto(route)).status(), 200);
                    assert.equal(await page.locator('html').getAttribute('data-theme'), theme);
                    if (route === '/users') await page.locator('.dt-container').waitFor();
                    assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), `${route} at ${width}px`);
                    if ([390, 1440].includes(width)) {
                        await page.screenshot({ path: path.join(output, `${route.slice(1).replaceAll('/', '-')}-${theme}-${width}.png`) });
                    }
                }
            }
        }

        const manager = await browser.newPage({ baseURL });
        await login(manager, 'manager@warbun.local');
        await manager.goto('/users');
        assert.equal(await manager.locator('main a[href$="/users/create"], main .crud-action-edit, .management-role-list').count(), 0);
        for (const url of routes.slice(1)) assert.equal((await manager.request.get(url)).status(), 403, url);
        assert.deepEqual(errors, []);
        console.log('PASS: 32 staff and role renders, staff creation and validation, DataTables search, role/status edits, permission filter and save, and read-only access.');
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exitCode = 1; });
