const {chromium} = require(process.env.PLAYWRIGHT_MODULE || 'playwright');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const {execFileSync} = require('node:child_process');

(async () => {
    const base='http://127.0.0.1:8089'; const out=path.resolve('build/browser-packages');fs.mkdirSync(out,{recursive:true});
    const browser=await chromium.launch({headless:true});const page=await browser.newPage({viewport:{width:1366,height:900}});
    const errors=[];page.on('pageerror',e=>errors.push(e.message));page.on('response',r=>{if(r.status()>=500)errors.push(`${r.status()} ${r.url()}`);});
    const modal=page.locator('#record-modal');
    const select=async (id,value)=>{await page.waitForFunction(id=>!!document.querySelector(id)?.tomselect,id);await page.locator(id).evaluate((el,v)=>el.tomselect.setValue(v),value);};
    const reload=async button=>{await Promise.all([page.waitForEvent('load'),button.click()]);};
    try {
        await page.goto(base+'/login');await page.locator('#username').fill('owner.test');await page.locator('#password').fill('F4!mT9qR2#vK7sL5');
        await page.getByRole('button',{name:'Đăng nhập',exact:true}).click();await page.waitForURL(base+'/admin');
        await page.goto(base+'/admin/packages');await page.getByRole('link',{name:'+ Thêm gói học',exact:true}).click();
        await modal.locator('#package-name').fill('Gói trình duyệt 24 buổi');await reload(modal.getByRole('button',{name:'Lưu gói học',exact:true}));
        const pkgRow=page.locator('tbody tr').filter({hasText:'Gói trình duyệt 24 buổi'});const packageCode=await pkgRow.locator('td').first().locator('.small').innerText();
        const packageId=(await pkgRow.getByRole('link',{name:'Sửa',exact:true}).getAttribute('href')).match(/packages\/(\d+)/)[1];
        await page.screenshot({path:path.join(out,'packages-desktop.png'),fullPage:true});
        const classes=[];
        for (const [i,start,end] of [[1,'09:00','10:00'],[2,'10:00','11:00']]) {
            await page.goto(base+'/admin/classes');await page.locator('.list-toolbar [data-modal-url]').first().click();await modal.locator('#name').fill('Ca trình duyệt '+i);
            assert.equal(await modal.locator('[name="expected_sessions"], [name="total_sessions"], [name="price"]').count(),0,'Slot form only manages timetable');
            await modal.locator('#subject_name').fill('Tiếng Anh');await modal.locator('#starts_on').fill('2026-01-01');
            for(let d=1;d<=7;d++)await modal.locator(`input[name="weekdays[]"][value="${d}"]`).check();
            await modal.locator('#slot-start').fill(start);await modal.locator('#slot-end').fill(end);
            assert.equal(await modal.locator('#slot-from').inputValue(),'2026-01-01');
            await reload(modal.getByRole('button',{name:'Lưu hồ sơ',exact:true}));
            const row=page.locator('tbody tr').filter({hasText:'Ca trình duyệt '+i});
            classes.push({id:(await row.getByRole('link',{name:'Xem hồ sơ',exact:true}).getAttribute('href')).match(/classes\/(\d+)/)[1],code:await row.locator('td').first().locator('.small').innerText()});
        }
        await page.goto(base+'/admin/students');await page.locator('.list-toolbar [data-modal-url]').first().click();
        await modal.locator('[data-package-activation]').waitFor({state:'hidden'});
        await modal.locator('#full_name').fill('Học sinh gói trình duyệt');await modal.locator('#started_on').fill('2026-01-01');
        await select('#course-package',packageId);await select('#package-slots',classes.map(c=>c.id));
        await modal.locator('[name="approve_activation"]').check();await modal.locator('#activation-reason').fill('Chủ duyệt quyền học thử nghiệm');
        await modal.screenshot({path:path.join(out,'registration-modal.png'),animations:'disabled'});
        await reload(modal.getByRole('button',{name:'Lưu hồ sơ',exact:true}));
        await page.locator('tbody tr').filter({hasText:'Học sinh gói trình duyệt'}).getByRole('link',{name:'Xem hồ sơ',exact:true}).click();
        const profile=page.url();const studentId=profile.match(/students\/(\d+)/)[1];
        assert.equal(await page.locator('#enrollments tbody tr').count(),2);
        const sessions=[];
        for(const [day,status] of [[1,'unexcused'],[2,'unexcused'],[3,'unexcused'],[4,'excused']]) {
            await page.goto(`${base}/admin/sessions?day=2026-01-0${day}`);await select('#open-class',classes[0].id);
            await page.getByRole('button',{name:'Mở buổi / Điểm danh',exact:true}).click();await page.waitForURL(/\/sessions\/\d+$/);sessions.push(page.url());
            await page.locator(`#state-${studentId}`).selectOption(status);await reload(page.getByRole('button',{name:'Lưu điểm danh & Tính buổi',exact:true}));
            await page.locator('.alert-success').filter({hasText:'Đã lưu.'}).waitFor();
            assert.match(await page.locator('tbody tr').first().locator('td').last().innerText(),day<=2?/0 buổi/:/1 buổi/);
        }
        await page.screenshot({path:path.join(out,'attendance-desktop.png'),fullPage:true});
        await page.goto(profile);assert.match(await page.locator('#packages tbody').innerText(),/22\s*\/\s*24/);
        await page.screenshot({path:path.join(out,'student-balance.png'),fullPage:true});
        await page.goto(sessions[0]);await page.locator(`#state-${studentId}`).selectOption('present');await page.locator('#attendance-reason').fill('Sửa điểm danh cũ');
        await reload(page.getByRole('button',{name:'Lưu điểm danh & Tính buổi',exact:true}));
        await page.goto(profile);assert.match(await page.locator('#packages tbody').innerText(),/23\s*\/\s*24/);
        const file=path.join(out,'import.xlsx');execFileSync(process.env.EDUCENTER_PHP||'D:\\AI\\laragon\\bin\\php\\php-8.3.30-Win32-vs16-x64\\php.exe',['tests/browser/package-fixture.php',file,packageCode,classes[1].code]);
        await page.goto(base+'/admin/students/import');
        const downloadPromise=page.waitForEvent('download');await page.getByRole('link',{name:'Tải mẫu Excel',exact:true}).click();const download=await downloadPromise;
        assert.equal(download.suggestedFilename(),'mau-hoc-sinh.xlsx');
        await page.locator('#import-file').setInputFiles(file);await reload(page.getByRole('button',{name:'Xem trước & Kiểm tra',exact:true}));
        await page.getByText('Hợp lệ sơ bộ',{exact:true}).waitFor();await page.locator('[name="approve_activation"]').check();await page.locator('#import-reason').fill('Nhập học sinh có quyền học');
        await page.screenshot({path:path.join(out,'import-preview.png'),fullPage:true});
        await page.getByRole('button',{name:'Xác nhận nhập 1 học sinh',exact:true}).click();await page.waitForURL(base+'/admin/students');
        await page.locator('tbody tr').filter({hasText:'Học sinh Excel trình duyệt'}).waitFor();
        await page.goto(base+'/admin/classes');await page.locator('.list-toolbar [data-modal-url]').first().click();
        await modal.locator('#name').fill('Ca xếp thêm');await modal.locator('#subject_name').fill('Tiếng Anh');await modal.locator('#starts_on').fill('2026-01-01');
        await modal.locator('input[name="weekdays[]"][value="1"]').check();await modal.locator('#slot-start').fill('14:00');await modal.locator('#slot-end').fill('15:00');
        await reload(modal.getByRole('button',{name:'Lưu hồ sơ',exact:true}));
        const extraRow=page.locator('tbody tr').filter({hasText:'Ca xếp thêm'});
        const extraId=(await extraRow.getByRole('link',{name:'Xem hồ sơ',exact:true}).getAttribute('href')).match(/classes\/(\d+)/)[1];
        for(let attempt=0;attempt<2;attempt++) {
            await page.goto(base+'/admin/students');const row=page.locator('tbody tr').filter({hasText:'Học sinh gói trình duyệt'});
            await row.getByRole('link',{name:'Xếp ca',exact:true}).click();await modal.locator('[data-flex-slots]').waitFor();
            assert.equal(await modal.locator('[name="course_package_id"], [name="price"], [name="approve_activation"]').count(),0,'Adding slots does not require new package');
            await modal.locator('[name="schedule_mode"][value="weekly"]').check();await select('#student-slots',[extraId]);await modal.locator('#slot-enroll-start').fill('2026-01-01');
            if(!attempt)await modal.screenshot({path:path.join(out,'assign-slots-modal.png'),animations:'disabled'});
            await reload(modal.getByRole('button',{name:'Lưu ca học',exact:true}));
        }
        await page.goto(profile);assert.equal(await page.locator('#enrollments tbody tr').count(),3);assert.equal(await page.locator('#packages tbody tr').count(),1);
        assert.match(await page.locator('#packages tbody').innerText(),/23\s*\/\s*24/,'Slot assignment preserves package balance');
        await page.setViewportSize({width:360,height:800});
        for(const url of [base+'/admin/packages',base+'/admin/sessions',sessions[3],profile]) {
            await page.goto(url);assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth>innerWidth),false,'No page overflow '+url);
        }
        await page.goto(base+'/admin/classes');await page.locator('.list-toolbar [data-modal-url]').first().click();await modal.locator('#slot-start').waitFor();
        await page.screenshot({path:path.join(out,'slot-modal-mobile.png'),fullPage:true,animations:'disabled'});
        assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth>innerWidth),false);
        assert.deepEqual(errors,[]);console.log('Packages browser passed: separate package/slot forms, add slots without purchasing/consuming package, repeat safe, multi-slot registration, cross-type quota, correction, Excel, 360px.');
    } catch(e) {await page.screenshot({path:path.join(out,'failure.png'),fullPage:true,animations:'disabled'});throw e;}
    finally {await browser.close();}
})();
