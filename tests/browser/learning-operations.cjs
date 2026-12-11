const {chromium}=require(process.env.PLAYWRIGHT_MODULE || 'playwright');
const assert=require('node:assert/strict');
const fs=require('node:fs');
(async()=>{
 const base='http://127.0.0.1:8089';const browser=await chromium.launch({headless:true,channel:process.env.TEST_BROWSER_CHANNEL || 'chrome'});const page=await browser.newPage({viewport:{width:1366,height:900}});const errors=[];
 page.on('pageerror',e=>errors.push(e.message));page.on('response',r=>{if(r.status()>=500)errors.push(`${r.status()} ${r.url()}`)});
 const modal=page.locator('#record-modal');fs.mkdirSync('build/browser-learning',{recursive:true});
 const confirm=async()=>{await modal.getByRole('button',{name:'Xem trước tác động',exact:true}).click();await modal.getByRole('button',{name:'Xác nhận thực hiện',exact:true}).waitFor();assert.equal(await modal.locator('[data-modal-error]:visible').count(),0);await Promise.all([page.waitForEvent('load'),modal.getByRole('button',{name:'Xác nhận thực hiện',exact:true}).click()]);};
 const manage=async()=>{await page.getByRole('link',{name:'Quản lý gói',exact:true}).first().click();await modal.getByRole('link',{name:'Học tiếp khóa mới',exact:true}).first().waitFor();await page.waitForFunction(()=>getComputedStyle(document.querySelector('#record-modal')).opacity==='1' && getComputedStyle(document.querySelector('#record-modal .modal-dialog')).transform==='none');};
 try {
  await page.goto(base+'/login');await page.locator('#username').fill('owner.test');await page.locator('#password').fill('F4!mT9qR2#vK7sL5');await page.getByRole('button',{name:'Đăng nhập',exact:true}).click();await page.waitForURL(base+'/admin');
  await page.goto(base+'/admin/finance?q=lifecycle');await manage();await modal.getByRole('link',{name:'Học tiếp khóa mới',exact:true}).first().click();await modal.locator('[name="reason"]').fill('Browser renew');await modal.locator('[name="approve_early"]').check();await confirm();
  assert.equal(await page.locator('.finance-directory-table tbody tr').count(),2,'Renew creates a distinct package');
  await manage();await modal.getByRole('link',{name:'Điều chỉnh học phí',exact:true}).first().click();await modal.locator('[name="target_amount"]').fill('700000');await modal.locator('[name="reason"]').fill('Browser discount');await modal.getByRole('button',{name:'Xem trước tác động',exact:true}).click();await modal.getByRole('button',{name:'Xác nhận thực hiện',exact:true}).waitFor();await page.screenshot({path:'build/browser-learning/fee-preview-desktop.png'});
  await Promise.all([page.waitForEvent('load'),modal.getByRole('button',{name:'Xác nhận thực hiện',exact:true}).click()]);assert.ok((await page.locator('.finance-directory-table').innerText()).includes('700.000'));
  await manage();await modal.getByRole('link',{name:'Bảo lưu',exact:true}).click();await modal.locator('[name="reason"]').fill('Browser hold');await confirm();
  await page.goto(base+'/admin/students?q=lifecycle');assert.ok((await page.locator('tbody').innerText()).includes('Đang bảo lưu'));
  await page.goto(base+'/admin/finance?q=lifecycle');await manage();await modal.getByRole('link',{name:'Trở lại học',exact:true}).click();await modal.locator('[name="reason"]').fill('Browser resume');await confirm();
  await page.goto(base+'/admin/holidays');await page.getByRole('link',{name:'+ Ngày nghỉ',exact:true}).click();await modal.locator('[name="name"]').fill('Nghỉ browser');await modal.locator('[name="reason"]').fill('Browser holiday');await confirm();assert.ok((await page.locator('tbody').innerText()).includes('Nghỉ browser'));
  await page.getByRole('link',{name:'Xóa',exact:true}).first().click();await modal.locator('[name="reason"]').fill('Browser soft deletion');await confirm();assert.ok(!(await page.locator('tbody').innerText()).includes('Nghỉ browser'));
  await page.getByRole('link',{name:'Khôi phục',exact:true}).click();await page.locator('tbody').getByRole('link',{name:'Khôi phục',exact:true}).click();await modal.locator('[name="reason"]').fill('Browser restore');await confirm();
  await page.setViewportSize({width:390,height:844});await page.goto(base+'/admin/finance?q=lifecycle');await manage();await page.screenshot({path:'build/browser-learning/manage-mobile.png'});assert.ok(await modal.locator('.modal-dialog').evaluate(el=>el.getBoundingClientRect().width)<=390,'Mobile modal fits viewport');
  await modal.getByRole('link',{name:'Điều chỉnh học phí',exact:true}).first().click();await modal.locator('[name="target_amount"]').fill('650000');await modal.locator('[name="reason"]').fill('Mobile preview');await modal.getByRole('button',{name:'Xem trước tác động',exact:true}).click();await modal.getByRole('button',{name:'Xác nhận thực hiện',exact:true}).waitFor();await page.screenshot({path:'build/browser-learning/fee-preview-mobile.png'});
  assert.deepEqual(errors,[]);console.log('Browser lifecycle passed: renew, fee adjustment preview/confirm, hold/resume, holiday soft delete/restore, desktop/mobile, no JS/500 errors.');
 }finally{await browser.close();}
})().catch(e=>{console.error(e);process.exitCode=1});
