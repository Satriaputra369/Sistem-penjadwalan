const { chromium } = require(process.env.PLAYWRIGHT_CORE_PATH || 'playwright-core');
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');
const root = path.resolve(__dirname, '..');
const fixtures = path.join(root, 'storage/app/responsive-preview');

(async () => {
    const browser = await chromium.launch({ headless: true });
    const failures = [];
    let checks = 0;
    try {
        for (const width of [320, 360, 390, 430, 768, 1366]) {
            const context = await browser.newContext({ viewport: { width, height: 800 }, isMobile: width < 768, hasTouch: width < 768 });
            const page = await context.newPage();
            let fixture;
            let interactive = false;
            const errors = [];
            page.on('pageerror', error => errors.push(error.message));
            await page.route('**/*', async route => {
                const url = new URL(route.request().url());
                if (!['localhost', '127.0.0.1'].includes(url.hostname)) return route.abort();
                if (route.request().isNavigationRequest()) {
                    let targetFixture = fixture;
                    if (interactive) {
                        const view = url.searchParams.get('view') || 'kalender';
                        const mode = view === 'kalender' && url.searchParams.get('skala') === 'minggu' ? 'minggu' : view;
                        targetFixture = 'asesor-assigned-' + mode + (url.searchParams.has('detail') ? '-detail' : '') + '.html';
                    }
                    return route.fulfill({ contentType: 'text/html', body: fs.readFileSync(path.join(fixtures, targetFixture), 'utf8') });
                }
                const file = path.resolve(root, 'public', '.' + url.pathname);
                if (file.startsWith(path.join(root, 'public') + path.sep) && fs.existsSync(file) && fs.statSync(file).isFile()) {
                    return route.fulfill({ path: file });
                }
                return route.abort();
            });
            for (fixture of fs.readdirSync(fixtures).filter(file => file.endsWith('.html'))) {
                await page.goto('http://localhost:8000/jadwal-petugas', { waitUntil: 'load' });
                const metrics = await page.evaluate(() => {
                    const panel = document.querySelector('.staff-program-detail');
                    const card = document.querySelector('.staff-schedule-card');
                    const controls = [...document.querySelectorAll('.staff-page-header .sg a, .calendar-scale a, .calendar-nav a, .staff-filters button, .staff-calendar-scroll .bar')];
                    return {
                        viewport: innerWidth, pageWidth: document.documentElement.scrollWidth,
                        panelPosition: panel && getComputedStyle(panel).position,
                        panelWidth: panel?.getBoundingClientRect().width,
                        overlap: !!panel && panel.getBoundingClientRect().top < card.getBoundingClientRect().bottom && panel.getBoundingClientRect().bottom > card.getBoundingClientRect().top && panel.getBoundingClientRect().left < card.getBoundingClientRect().right,
                        smallControls: controls.filter(control => control.getBoundingClientRect().height < 44).length,
                    };
                });
                checks++;
                if (metrics.pageWidth > width + 1 || (width <= 600 && (metrics.overlap || metrics.smallControls))) failures.push({ width, fixture, ...metrics });
                for (const selector of ['.staff-calendar-scroll', '.staff-board', '.table-wrap']) {
                    const region = page.locator(selector).first();
                    if (await region.count()) {
                        const scroll = await region.evaluate(el => { el.scrollLeft = 200; return { required: el.scrollWidth > el.clientWidth + 1, moved: el.scrollLeft }; });
                        if (scroll.required && scroll.moved === 0) failures.push({ width, fixture, unscrollable: selector });
                    }
                }
                if (width === 320 && fixture === 'asesor-assigned-kalender-detail.html') {
                    await page.locator('.staff-schedule-layout').scrollIntoViewIfNeeded();
                    await page.screenshot({ path: path.join(fixtures, 'mobile-detail.png'), fullPage: true });
                }
            }
            interactive = true;
            await page.goto('http://localhost:8000/jadwal-petugas?view=kalender&skala=bulan&bulan=2027-01&tanggal=2027-01-11', { waitUntil: 'load' });
            await page.locator('.staff-next a').scrollIntoViewIfNeeded();
            const scrollBeforeDetail = await page.evaluate(() => scrollY);
            await page.locator('.staff-next a').click();
            await page.waitForLoadState('load');
            assert.equal(await page.locator('.staff-program-detail').count(), 1);
            if (scrollBeforeDetail > 0) {
                assert.ok(await page.evaluate(() => scrollY > 0), 'Opening details must not reset to page top');
            }
            await page.locator('.staff-program-detail .bar-color-dot').click();
            assert.equal(await page.locator('.staff-program-detail .bar-color-dot').getAttribute('aria-expanded'), 'true');
            const swatches = await page.locator('.bar-color-popover').boundingBox();
            assert.ok(swatches.x >= 0 && swatches.x + swatches.width <= width + 1, 'Color picker must stay inside viewport');
            await page.keyboard.press('Escape');
            await page.getByRole('link', { name: 'Tutup detail', exact: true }).click();
            await page.waitForLoadState('load');
            assert.equal(await page.locator('.staff-program-detail').count(), 0);
            await page.getByRole('link', { name: 'Status', exact: true }).click();
            await page.waitForLoadState('load');
            assert.equal(await page.locator('.staff-status-table').count(), 1);
            await page.getByRole('link', { name: 'Board', exact: true }).click();
            await page.waitForLoadState('load');
            assert.equal(await page.locator('.staff-board').count(), 1);
            await page.locator('.admin-account-menu summary').click();
            const account = await page.locator('.admin-account-popover').boundingBox();
            assert.ok(account.x >= 0 && account.x + account.width <= width + 1, 'Account menu must stay inside viewport');
            assert.deepEqual(errors, [], 'No browser JavaScript errors');
            await context.close();
            console.log(`Completed ${width}px`);
        }
        fs.writeFileSync(path.join(fixtures, 'results.json'), JSON.stringify({ checks, failures }, null, 2));
        console.log(JSON.stringify({ checks, failures }, null, 2));
        assert.equal(failures.length, 0, 'Responsive layout regressions');
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error.message); process.exitCode = 1; });
