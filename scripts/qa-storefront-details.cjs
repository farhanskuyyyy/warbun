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
        async function pageFor(email) {
            const page = await browser.newPage({ baseURL, viewport: { width: 390, height: 844 }, reducedMotion: 'reduce' });
            page.on('pageerror', error => errors.push(error.message));
            if (email) {
                await page.goto('/login');
                await page.locator('[name=email]').fill(email);
                await page.locator('[name=password]').fill('password');
                await page.locator('.auth-submit').click();
                await page.waitForURL(url => url.pathname !== '/login');
            }
            return page;
        }

        const shop = await pageFor();
        await shop.goto('/');
        const contact = shop.locator('#contact');
        const footer = shop.locator('.store-footer');
        const reviews = shop.locator('#reviews');
        assert.match(await contact.innerText(), /Informasi toko contoh[\s\S]*halo@warbun.example/);
        assert.equal(await contact.locator('a[href^="mailto:"]').count(), 0);
        assert.match(await footer.innerText(), /Jl\. Contoh No\. 12/);
        assert.match(await reviews.innerText(), /Belum ada ulasan/);

        const buyer = await pageFor('agus@warbun.local');
        await buyer.goto('/my-orders');
        await buyer.getByRole('link', { name: 'Beri ulasan' }).click();
        await buyer.waitForURL('**/order-success/*#order-review');
        const reviewForm = buyer.locator('#order-review form');
        const fifthStar = reviewForm.locator('[name=rating][value="5"]');
        await fifthStar.press('Space');
        assert(await fifthStar.isChecked());
        await fifthStar.press('ArrowLeft');
        assert(await reviewForm.locator('[name=rating][value="4"]').isChecked());
        const comment = 'Pesanan siap saat saya datang. Barangnya sesuai dan proses ambilnya cepat.';
        await reviewForm.locator('[name=comment]').fill(comment);
        await reviewForm.getByRole('button', { name: 'Kirim ulasan' }).click();
        await buyer.getByRole('heading', { name: 'Ulasanmu' }).waitFor();
        assert.match(await buyer.locator('#order-review').innerText(), /proses ambilnya cepat/);
        await shop.reload();
        assert(!(await reviews.innerText()).includes(comment));

        const owner = await pageFor('owner@warbun.local');
        await owner.goto('/settings');
        await owner.locator('[name=store_email]').fill('support@warbun.example');
        await owner.locator('[name=store_address]').fill('Jl. Uji Toko No. 12\nKota Contoh');
        await owner.locator('[name=store_contact]').fill('+62 21 555 0000');
        await owner.locator('[name=store_hours]').fill('Senin–Sabtu, 08.00–19.00');
        await owner.getByRole('button', { name: 'Simpan pengaturan' }).click();
        await owner.locator('[data-workspace-toast]:visible').waitFor();
        await owner.getByRole('link', { name: 'Ulasan pelanggan' }).click();
        await owner.waitForURL('**/settings/reviews');
        const moderation = owner.locator('tr').filter({ hasText: comment });
        await moderation.getByRole('button', { name: 'Terbitkan ulasan' }).click();
        await moderation.getByRole('button', { name: 'Sembunyikan ulasan' }).waitFor();

        await shop.reload();
        assert.equal(await reviews.getByRole('img', { name: '4 dari 5 bintang' }).count(), 1);
        assert.match(await reviews.innerText(), /Pembeli terverifikasi/);
        assert(!(await reviews.innerText()).includes('Demo Pak Agus'));
        assert.equal(await contact.getByRole('link', { name: 'support@warbun.example' }).getAttribute('href'), 'mailto:support@warbun.example');
        assert.equal(await contact.getByRole('link', { name: '+62 21 555 0000' }).getAttribute('href'), 'tel:+62215550000');
        assert.match(await footer.innerText(), /Jl\. Uji Toko No\. 12/);
        assert(!(await footer.innerText()).includes('Informasi toko contoh'));

        for (const width of [320, 390, 834, 1440]) {
            await shop.setViewportSize({ width, height: 844 });
            for (const theme of ['light', 'dark']) {
                await shop.emulateMedia({ colorScheme: theme });
                assert(await shop.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
                const searchBox = await shop.locator('#landing-search').boundingBox();
                assert(searchBox.y + searchBox.height < 425, `Search reaches ${searchBox.y + searchBox.height}px at ${width}px in ${theme}`);
                if (width <= 540) {
                    const card = shop.locator('.landing-popular-products .landing-product').first();
                    const thumbnail = await card.locator('.landing-product-photo').boundingBox();
                    assert(thumbnail.height >= 50 && thumbnail.width >= (await card.boundingBox()).width - 3);
                }
                assert.equal(await shop.locator('.landing-art > svg').evaluate(node => getComputedStyle(node).animationName), 'none');
                await shop.screenshot({ path: path.join(output, `landing-${width}-${theme}.png`), fullPage: true, animations: 'disabled' });
            }
        }

        await footer.getByRole('link', { name: 'Ulasan pelanggan' }).press('Enter');
        await shop.waitForURL('**/#reviews');
        await shop.getByRole('searchbox').fill('Indomie');
        await shop.getByRole('searchbox').press('Enter');
        await shop.waitForURL('**/shop?search=Indomie');
        assert.match(await shop.locator('.store-footer').innerText(), /support@warbun.example/);
        await moderation.getByRole('button', { name: 'Sembunyikan ulasan' }).click();
        await moderation.getByRole('button', { name: 'Terbitkan ulasan' }).waitFor();
        await shop.goto('/');
        assert(!(await reviews.innerText()).includes(comment));
        assert.deepEqual(errors, []);
        console.log('PASS: hero, contoh kontak, pengaturan publik, keyboard, ulasan pesanan, moderasi dan footer responsif.');
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exitCode = 1; });
