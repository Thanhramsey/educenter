// Run only against the isolated test server after PHPUnit has seeded owner.test.
const { chromium } = require(process.env.PLAYWRIGHT_MODULE || 'playwright');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');

(async () => {
    const base = process.env.TEST_BASE_URL || 'http://127.0.0.1:8089';
    assert.equal(base, 'http://127.0.0.1:8089', 'Browser mutations must target the test server on 8089');
    const out = path.resolve('build/browser');
    fs.mkdirSync(out, { recursive: true });
    const browser = await chromium.launch({ headless: true });
    const page = await browser.newPage({ viewport: { width: 1366, height: 900 } });
    const errors = [];
    page.on('pageerror', err => errors.push(err.message));
    page.on('dialog', async dialog => { errors.push(dialog.message()); await dialog.dismiss(); });
    page.on('response', response => { if (response.status() >= 500) errors.push(`HTTP ${response.status()} ${response.url()}`); });
    try {
        await page.goto(`${base}/login`);
        await page.screenshot({ path: path.join(out, 'login-desktop.png'), fullPage: true });
        await page.getByLabel('Tên đăng nhập', { exact: true }).fill('owner.test');
        await page.getByLabel('Mật khẩu', { exact: true }).fill('F4!mT9qR2#vK7sL5');
        await page.getByRole('button', { name: 'Đăng nhập', exact: true }).click();
        await page.waitForURL(`${base}/admin`);
        await page.getByRole('heading', { name: 'Học sinh và ca học' }).waitFor();
        await page.screenshot({ path: path.join(out, 'dashboard-desktop.png'), fullPage: true });
        for (const route of ['admin/settings', 'admin/users', 'admin/trash', 'admin/audit']) {
            const response = await page.goto(`${base}/${route}`);
            assert.equal(response.status(), 200, route);
        }
        await page.goto(`${base}/admin/users`);
        await page.locator('.dt-container').waitFor();
        await page.getByRole('link', { name: '+ Thêm tài khoản', exact: true }).click();
        await page.locator('#record-modal.show #display_name').fill('Giáo viên kiểm thử trình duyệt');
        await page.locator('#record-modal #username').fill('browser.teacher');
        await page.locator('#record-modal #role').selectOption('teacher');
        await page.locator('#record-modal').getByRole('button', { name: 'Tạo tài khoản', exact: true }).click();
        await page.getByText('Thông tin cấp một lần', { exact: true }).waitFor();
        await page.locator('.dt-container').waitFor();
        const row = page.locator('tbody tr').filter({ hasText: 'browser.teacher' });
        await row.getByRole('button', { name: 'Xóa', exact: true }).click();
        await page.locator('#swal2-textarea').fill('Kiểm thử xóa mềm');
        await page.locator('.swal2-confirm').click();
        await page.getByText('Đã cập nhật tài khoản.', { exact: false }).waitFor();
        await page.goto(`${base}/admin/trash`);
        await page.locator('.dt-container').waitFor();
        const deleted = page.locator('tbody tr').filter({ hasText: 'browser.teacher' });
        await deleted.getByRole('button', { name: 'Khôi phục', exact: true }).click();
        await page.locator('#swal2-textarea').fill('Kiểm thử khôi phục');
        await page.locator('.swal2-confirm').click();
        await page.getByText('Đã cập nhật tài khoản.', { exact: false }).waitFor();
        await page.goto(`${base}/admin/users`);
        const restored = page.locator('tbody tr').filter({ hasText: 'browser.teacher' });
        assert.match(await restored.innerText(), /Đã khóa/);
        assert.equal(await page.locator('.dt-container').count(), 1, 'DataTables initialized');
        await page.screenshot({ path: path.join(out, 'users-desktop.png'), fullPage: true });
        await page.goto(`${base}/admin/settings`);
        await page.getByLabel('Tên trung tâm', { exact: true }).fill('Trung tâm kiểm thử');
        await page.getByRole('button', { name: 'Lưu cấu hình', exact: true }).click();
        await page.getByText('Đã lưu cấu hình trung tâm.', { exact: true }).waitFor();
        for (const route of ['admin', 'admin/settings', 'admin/users', 'admin/trash', 'account']) {
            await page.setViewportSize({ width: 360, height: 844 });
            await page.goto(`${base}/${route}`);
            const overflow = await page.evaluate(() => ({width: innerWidth, scroll: document.documentElement.scrollWidth,
                elements: [...document.querySelectorAll('body *')].filter(el => el.getBoundingClientRect().right > innerWidth + 1).map(el => [el.tagName, el.className, Math.round(el.getBoundingClientRect().right)]).slice(0, 10)}));
            assert.equal(overflow.scroll <= overflow.width, true, `No mobile overflow: ${route} ${JSON.stringify(overflow)}`);
            await page.screenshot({ path: path.join(out, `${route.replace('/', '-')}-mobile.png`), fullPage: true });
        }
        const noToken = await page.request.post(`${base}/admin/settings`, { form: { name: 'Must not save' }, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        assert.equal(noToken.status(), 403, 'CSRF rejected');
        assert.deepEqual(errors, []);
        console.log('PASS: login; desktop/mobile pages; local assets; DataTables; SweetAlert2; create/delete/restore locked account; settings save; CSRF 403; no JS/server errors.');
    } catch (error) {
        await page.screenshot({ path: path.join(out, 'failure.png'), fullPage: true });
        console.error('Browser URL:', page.url(), 'JS errors:', errors);
        throw error;
    } finally {
        await browser.close();
    }
})().catch(err => { console.error(err); process.exitCode = 1; });
