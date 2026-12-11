const {chromium} = require(process.env.PLAYWRIGHT_MODULE || 'playwright');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');

(async () => {
    const base = 'http://127.0.0.1:8089';
    const out = path.resolve('build/browser-modals');fs.mkdirSync(out,{recursive:true});
    const browser = await chromium.launch({headless:true});
    const page = await browser.newPage({viewport:{width:1366,height:900}});
    const errors=[];page.on('pageerror',e=>errors.push(e.message));
    page.on('dialog',async d=>{errors.push(d.message());await d.dismiss();});
    page.on('response',r=>{if(r.status()>=500)errors.push(`${r.status()} ${r.url()}`);});
    const modal=page.locator('#record-modal');
    const waitReload = async (button, url) => {
        await Promise.all([page.waitForEvent('load'),button.click()]);assert.equal(page.url(),url);
    };
    const reasonAndConfirm = async reason => {await page.locator('#swal2-textarea').fill(reason);await Promise.all([page.waitForEvent('load'),page.locator('.swal2-confirm').click()]);};
    try {
        await page.goto(base+'/login');await page.locator('#username').fill('owner.test');await page.locator('#password').fill('F4!mT9qR2#vK7sL5');
        await page.getByRole('button',{name:'Đăng nhập',exact:true}).click();await page.waitForURL(base+'/admin');
        for(const resource of ['classes','guardians','students']) {
            const url=base+'/admin/'+resource+'?q=modal';await page.goto(url);
            const prefix={classes:'Lớp modal',guardians:'Giám hộ modal',students:'Học sinh modal'}[resource];
            await page.locator('.list-toolbar [data-modal-url]').first().click();await modal.locator('form[data-modal-form]').waitFor();
            assert.equal(page.url(),url,'Opening modal preserves list URL');
            if(resource==='classes') {
                await modal.locator('#name').fill(prefix+' A');await modal.locator('#subject_name').fill('Tiếng Anh');await modal.locator('#starts_on').fill('2026-01-01');
            } else {
                await modal.locator('#full_name').fill(prefix+' A');
                if(resource==='guardians')await modal.locator('#phone').fill('0900000022');
                else {
                    await modal.locator('#started_on').fill('2026-01-01');await modal.locator('#birth_date').fill('2099-01-01');
                    await modal.getByRole('button',{name:'Lưu hồ sơ',exact:true}).click();
                    await modal.locator('[data-modal-error]:not(.d-none)').waitFor();
                    assert.equal(await modal.locator('#full_name').inputValue(),prefix+' A','Invalid input preserved');
                    await modal.locator('#birth_date').fill('2015-01-01');
                }
            }
            await waitReload(modal.getByRole('button',{name:'Lưu hồ sơ',exact:true}),url);
            let row=page.locator('tbody tr').filter({hasText:prefix+' A'});await row.getByRole('link',{name:'Sửa',exact:true}).click();
            await modal.locator('form[data-modal-form]').waitFor();
            const name=modal.locator(resource==='classes'?'#name':'#full_name');assert.equal(await name.inputValue(),prefix+' A');
            await name.fill(prefix+' B');
            if(resource==='students') {
                await page.screenshot({path:path.join(out,'student-edit-desktop.png'),fullPage:true,animations:'disabled'});
                await page.setViewportSize({width:360,height:844});
                assert.equal(await modal.evaluate(el=>el.getBoundingClientRect().width<=innerWidth),true);
                assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),true);
                await page.screenshot({path:path.join(out,'student-edit-mobile.png'),fullPage:true,animations:'disabled'});
                await page.setViewportSize({width:1366,height:900});
            }
            await waitReload(modal.getByRole('button',{name:'Lưu hồ sơ',exact:true}),url);
            row=page.locator('tbody tr').filter({hasText:prefix+' B'});await row.getByRole('button',{name:'Xóa',exact:true}).click();
            await reasonAndConfirm('Kiểm thử xóa từ danh sách');assert.equal(page.url(),url);
            assert.equal(await page.locator('tbody tr').filter({hasText:prefix+' B'}).count(),0);
            await page.getByRole('link',{name:'Khôi phục',exact:true}).click();assert.equal(page.url(),base+'/admin/trash?resource='+resource);
            const deleted=page.locator('tbody tr').filter({hasText:prefix+' B'});await deleted.getByRole('button',{name:'Khôi phục',exact:true}).click();
            await reasonAndConfirm('Kiểm thử khôi phục từ danh sách');assert.equal(page.url(),base+'/admin/trash?resource='+resource);
        }
        await page.goto(base+'/admin/users');await page.locator('.dt-container').waitFor();
        await page.getByRole('link',{name:'+ Thêm tài khoản',exact:true}).click();await modal.locator('#display_name').fill('Tài khoản modal A');
        await modal.locator('#username').fill('modal.teacher');await modal.locator('#role').selectOption('teacher');
        await waitReload(modal.getByRole('button',{name:'Tạo tài khoản',exact:true}),base+'/admin/users');
        let user=page.locator('tbody tr').filter({hasText:'modal.teacher'});await user.getByRole('link',{name:'Sửa',exact:true}).click();
        await modal.locator('#display_name').fill('Tài khoản modal B');await modal.locator('#edit_reason').fill('Sửa tên từ modal');
        await waitReload(modal.getByRole('button',{name:'Lưu tài khoản',exact:true}),base+'/admin/users');
        user=page.locator('tbody tr').filter({hasText:'modal.teacher'});assert.match(await user.innerText(),/Tài khoản modal B/);
        await page.screenshot({path:path.join(out,'accounts-list.png'),fullPage:true});
        await user.getByRole('button',{name:'Xóa',exact:true}).click();await reasonAndConfirm('Xóa tài khoản thử');
        await page.getByRole('link',{name:'Khôi phục',exact:true}).click();await page.locator('tbody tr').filter({hasText:'modal.teacher'}).getByRole('button',{name:'Khôi phục',exact:true}).click();
        await reasonAndConfirm('Khôi phục tài khoản thử');
        assert.deepEqual(errors,[]);
        console.log('PASS: all four lists add/edit in modal; row delete; restore beside Add and resource filtering; validation retains input/renews CSRF; list/filter URL preserved; account edit; desktop/mobile modals; no JS/server errors.');
    } catch(error) {await page.screenshot({path:path.join(out,'failure.png'),fullPage:true});console.error('URL:',page.url(),'JS:',errors);throw error;}
    finally {await browser.close();}
})().catch(error=>{console.error(error);process.exitCode=1;});
