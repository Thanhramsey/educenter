const {chromium} = require(process.env.PLAYWRIGHT_MODULE || 'playwright');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');

(async () => {
    const base = 'http://127.0.0.1:8089';
    const out = path.resolve('build/browser-training'); fs.mkdirSync(out, {recursive:true});
    const browser = await chromium.launch({headless:true});
    const page = await browser.newPage({viewport:{width:1366,height:900}});
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    page.on('dialog', async dialog => {errors.push(dialog.message());await dialog.dismiss();});
    page.on('response', response => {if(response.status()>=500) errors.push(`${response.status()} ${response.url()}`);});
    const select = async (id, value) => {
        await page.waitForFunction(id => Boolean(document.querySelector(id)?.tomselect), id);
        await page.locator(id).evaluate((el,value)=>el.tomselect.setValue(value),String(value));
    };
    const save = async url => {await page.getByRole('button',{name:'Lưu hồ sơ',exact:true}).click();await page.waitForURL(url);};
    try {
        await page.goto(`${base}/login`);
        await page.locator('#username').fill('owner.test');await page.locator('#password').fill('F4!mT9qR2#vK7sL5');
        await page.getByRole('button',{name:'Đăng nhập',exact:true}).click();await page.waitForURL(`${base}/admin`);
        await page.goto(`${base}/admin/classes/new`);
        await page.locator('#name').fill('Lớp tiếng Anh kiểm thử');await page.locator('#subject_name').fill('Tiếng Anh');
        await page.locator('#starts_on').fill('2026-01-01');await page.locator('#capacity').fill('2');
        await save(/\/admin\/classes\/\d+$/);const classId=page.url().split('/').pop();
        await page.goto(`${base}/admin/students/new`);
        await page.locator('#full_name').fill('Học sinh kiểm thử trình duyệt');await page.locator('#started_on').fill('2026-01-01');
        await page.locator('#birth_date').fill('2015-02-03');await page.locator('#school_name').fill('Trường thử nghiệm');
        await page.locator('#guardian_name').fill('Giám hộ kiểm thử');await page.locator('#guardian_phone').fill('0900000001');
        await page.locator('#relationship').fill('Mẹ');await page.locator('#parent_username').fill('family.browser');
        await select('#package-slots',classId);await save(/\/admin\/students\/\d+$/);
        const studentId=page.url().split('/').pop();
        await page.getByText('Tài khoản phụ huynh vừa tạo — thông tin cấp một lần').waitFor();
        const credential = await page.locator('.alert-warning code').allTextContents();
        assert.equal(credential[0],'family.browser');
        await page.reload();await page.screenshot({path:path.join(out,'student-desktop.png'),fullPage:true});
        await page.goto(`${base}/admin/students?q=0900000001`);
        await page.getByRole('link',{name:'Xem hồ sơ',exact:true}).click();await page.waitForURL(`${base}/admin/students/${studentId}`);
        await page.getByText('Xóa mềm hồ sơ',{exact:true}).click();await page.locator('#delete-reason').fill('Thử xóa khi còn ghi danh');
        await page.getByRole('button',{name:'Xóa mềm',exact:true}).click();await page.locator('.swal2-confirm').click();
        await page.getByRole('alert').filter({hasText:'còn ghi danh'}).waitFor();
        const enrollment=page.locator('#enrollments tbody tr').first();await enrollment.getByText('Ngừng ca',{exact:true}).click();
        await enrollment.locator('input[name="last_day"]').fill('2026-01-31');await enrollment.locator('input[name="reason"]').fill('Hoàn thành học thử');
        await enrollment.getByRole('button',{name:'Xác nhận rút',exact:true}).click();await page.locator('.swal2-confirm').click();
        await page.getByText('Đã cập nhật hồ sơ.',{exact:true}).waitFor();
        await page.getByText('Xóa mềm hồ sơ',{exact:true}).click();await page.locator('#delete-reason').fill('Kiểm thử xóa mềm');
        await page.getByRole('button',{name:'Xóa mềm',exact:true}).click();await page.locator('.swal2-confirm').click();
        await page.waitForURL(`${base}/admin/trash?resource=students`);
        const deleted=page.locator('tbody tr').filter({hasText:'Học sinh kiểm thử trình duyệt'});
        await deleted.getByRole('button',{name:'Khôi phục',exact:true}).click();await page.locator('#swal2-textarea').fill('Kiểm thử khôi phục');
        await Promise.all([page.waitForEvent('load'),page.locator('.swal2-confirm').click()]);await page.getByText('Đã cập nhật hồ sơ.',{exact:true}).waitFor();
        await page.goto(`${base}/admin/students/${studentId}`);await page.getByText('Đã ngừng',{exact:true}).waitFor();
        for(const route of ['admin/students','admin/students/new',`admin/students/${studentId}`,`admin/classes/${classId}`,'admin/guardians/new','admin/trash?resource=students']) {
            await page.setViewportSize({width:360,height:844});await page.goto(`${base}/${route}`);
            assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),true,`Mobile overflow ${route}`);
        }
        await page.screenshot({path:path.join(out,'trash-mobile.png'),fullPage:true});
        await page.goto(`${base}/admin/students/${studentId}`);await page.screenshot({path:path.join(out,'student-mobile.png'),fullPage:true});
        const parent = await browser.newPage();await parent.goto(`${base}/login`);
        await parent.locator('#username').fill(credential[0]);await parent.locator('#password').fill(credential[1]);
        await parent.getByRole('button',{name:'Đăng nhập',exact:true}).click();await parent.waitForURL(`${base}/account`);
        await parent.locator('#current_password').fill(credential[1]);await parent.locator('#new_password').fill('Z9!rX6#uK3tN8mQ2');await parent.locator('#password_confirm').fill('Z9!rX6#uK3tN8mQ2');
        await parent.getByRole('button',{name:'Lưu mật khẩu và đăng nhập lại',exact:true}).click();await parent.waitForURL(`${base}/login`);
        await parent.locator('#username').fill('family.browser');await parent.locator('#password').fill('Z9!rX6#uK3tN8mQ2');await parent.getByRole('button',{name:'Đăng nhập',exact:true}).click();
        await parent.waitForURL(`${base}/`);const denied=await parent.goto(`${base}/admin/students`);assert.equal(denied.status(),403);
        assert.deepEqual(errors,[]);
        console.log('PASS: class/student/guardian/parent account + enrollment; phone search; dependency guard; withdraw; soft delete/restore history; 360px layouts; parent forced password change and admin denial; no JS/server errors.');
    } catch(error) {await page.screenshot({path:path.join(out,'failure.png'),fullPage:true});console.error('URL:',page.url(),'JS:',errors);throw error;}
    finally {await browser.close();}
})().catch(error=>{console.error(error);process.exitCode=1;});
