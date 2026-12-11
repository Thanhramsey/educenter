const {chromium}=require(process.env.PLAYWRIGHT_MODULE||'playwright');
const assert=require('node:assert/strict');const fs=require('node:fs');const path=require('node:path');
(async()=>{
 const base='http://127.0.0.1:8089',out=path.resolve('build/browser-quick-schedules');fs.mkdirSync(out,{recursive:true});
 const browser=await chromium.launch({headless:true});const page=await browser.newPage({viewport:{width:1366,height:900}});const errors=[];
 page.on('pageerror',e=>errors.push(e.message));page.on('response',r=>{if(r.status()>=500)errors.push(`${r.status()} ${r.url()}`);});
 const modal=page.locator('#record-modal');const reload=async b=>Promise.all([page.waitForEvent('load'),b.click()]);
 const set=async(selector,value)=>{await page.waitForFunction(s=>!!document.querySelector(s)?.tomselect,selector);await page.locator(selector).evaluate((el,v)=>el.tomselect.setValue(v),value);};
 const next=weekday=>{const d=new Date();const n=(weekday-d.getUTCDay()+7)%7||7;d.setUTCDate(d.getUTCDate()+n);return d.toISOString().slice(0,10);};
 const human=day=>day.split('-').reverse().join('/');const monday=next(1),wednesday=next(3);
 const chooseDay=async(index,day,id)=>{
  const group=modal.locator('[data-booking-day]').nth(index);await group.locator('[data-booking-date]').fill(day);await group.locator('[data-booking-date]').dispatchEvent('change');
  await page.waitForFunction(({i,id})=>{const s=document.querySelectorAll('[data-booking-day]')[i]?.querySelector('[data-booking-classes]');return s?.tomselect?.options[String(id)]&&!s.tomselect.isDisabled;},{i:index,id});
  await group.locator('[data-booking-classes]').evaluate((el,v)=>el.tomselect.setValue([String(v)]),id);
 };
 try{
  await page.goto(base+'/login');await page.locator('#username').fill('owner.test');await page.locator('#password').fill('F4!mT9qR2#vK7sL5');await page.locator('form button[type=submit]').click();await page.waitForURL(base+'/admin');
  await page.goto(base+'/admin/classes');await page.getByRole('link',{name:'+ Tạo nhiều ca',exact:true}).click();await modal.locator('[data-quick-schedule]').waitFor();
  await modal.locator('#quick-subject').fill('Vẽ linh động');await modal.locator('#quick-capacity').fill('1');await modal.locator('[data-quick-day][value="3"]').check();
  assert.equal(await modal.locator('[data-quick-preview] tr').count(),4);assert.match(await modal.locator('[data-preview-name]').first().inputValue(),/Thứ 2.*07:30/);
  await modal.locator('[data-preview-name]').first().fill('Ca sáng sớm tự chọn');await modal.locator('#quick-subject').fill('Mỹ thuật linh động');
  assert.equal(await modal.locator('[data-preview-name]').first().inputValue(),'Ca sáng sớm tự chọn');
  await modal.screenshot({path:path.join(out,'quick-preview-desktop.png'),animations:'disabled'});
  await reload(modal.getByRole('button',{name:'Tạo các ca đã chọn',exact:true}));assert.equal(await page.locator('tbody tr').count(),4);
  const slots=[];for(const row of await page.locator('tbody tr').all()){slots.push({id:(await row.getByRole('link',{name:'Xem hồ sơ',exact:true}).getAttribute('href')).match(/classes\/(\d+)/)[1],text:await row.innerText()});}
  const early=slots.find(s=>s.text.includes('T2')&&s.text.includes('07:30')),late=slots.find(s=>s.text.includes('T2')&&s.text.includes('09:30')),wed=slots.find(s=>s.text.includes('T4')&&s.text.includes('09:30'));
  assert.ok(early&&late&&wed);
  await page.locator('.list-toolbar a[href$="/new"]').click();await modal.locator('#subject_name').fill('Toán');await modal.locator('[name="weekdays[]"][value="5"]').check();
  assert.match(await modal.locator('#name').inputValue(),/Toán.*Thứ 6/);await modal.locator('.modal-footer').getByRole('button',{name:'Đóng',exact:true}).click();await modal.waitFor({state:'hidden'});
  await page.goto(base+'/admin/packages');await page.getByRole('link',{name:'+ Thêm gói học',exact:true}).click();await modal.locator('#package-name').fill('Gói linh động 24 buổi');await reload(modal.getByRole('button',{name:'Lưu gói học',exact:true}));
  await page.goto(base+'/admin/students');await page.locator('.list-toolbar a[href$="/new"]').click();await modal.locator('#full_name').fill('HS chọn ca linh động');
  await set('#course-package','1');await modal.locator('[name="approve_activation"]').check();await modal.locator('#activation-reason').fill('Cho phép học theo lịch tự chọn');await reload(modal.getByRole('button',{name:'Lưu hồ sơ',exact:true}));
  const studentRow=()=>page.locator('tbody tr').filter({hasText:'HS chọn ca linh động'});const profile=await studentRow().getByRole('link',{name:'Xem hồ sơ',exact:true}).getAttribute('href');
  await studentRow().getByRole('link',{name:'Xếp ca',exact:true}).click();await modal.locator('[data-flex-slots]').waitFor();assert.ok(await modal.locator('[name="schedule_mode"][value="weekly"]').isChecked());await modal.locator('[name="schedule_mode"][value="dates"]').check();
  await chooseDay(0,monday,early.id);await modal.locator('[data-add-booking-day]').click();await chooseDay(1,wednesday,wed.id);
  await modal.screenshot({path:path.join(out,'flexible-booking.png'),animations:'disabled'});await reload(modal.getByRole('button',{name:'Lưu ca học',exact:true}));
  await page.goto(profile);assert.equal(await page.locator('#enrollments tbody tr').count(),2);assert.match(await page.locator('#enrollments').innerText(),/Chỉ ngày này/);assert.match(await page.locator('#packages tbody').innerText(),/24\s*\/\s*24/);
  await page.locator('#enrollments a[data-modal-url]').first().click();await modal.locator('[data-flex-slots]').waitFor();await modal.locator('[name="schedule_mode"][value="dates"]').check();
  await modal.locator('details').first().locator('summary').click();
  const cancel=modal.locator('label.form-check').filter({hasText:'Bỏ '+human(monday)+' ·'});await cancel.locator('input[type=checkbox]').check();await modal.locator('#booking-reason').fill('Đổi sang ca muộn hơn');await chooseDay(0,monday,late.id);
  await reload(modal.getByRole('button',{name:'Lưu ca học',exact:true}));assert.equal(await page.locator('#enrollments tbody tr').count(),3);assert.match(await page.locator('#enrollments').innerText(),/Đã hủy lịch/);assert.match(await page.locator('#packages tbody').innerText(),/24\s*\/\s*24/);
  await page.screenshot({path:path.join(out,'changed-booking-history.png'),fullPage:true});
  await page.goto(base+'/admin/sessions?day='+monday);await set('#open-class',late.id);await page.getByRole('button',{name:'Mở buổi / Điểm danh',exact:true}).click();await page.waitForURL(/\/sessions\/\d+$/);assert.equal(await page.locator('tbody tr [name$="[status]"]').count(),1);
  const nextMonday=new Date(monday+'T12:00:00Z');nextMonday.setUTCDate(nextMonday.getUTCDate()+7);await page.goto(base+'/admin/sessions?day='+nextMonday.toISOString().slice(0,10));await set('#open-class',late.id);await page.getByRole('button',{name:'Mở buổi / Điểm danh',exact:true}).click();await page.waitForURL(/\/sessions\/\d+$/);assert.equal(await page.locator('tbody tr [name$="[status]"]').count(),0);
  await page.setViewportSize({width:360,height:800});await page.goto(base+'/admin/classes');await page.getByRole('link',{name:'+ Tạo nhiều ca',exact:true}).click();await modal.locator('#quick-subject').fill('Ca mobile');await modal.screenshot({path:path.join(out,'quick-mobile.png'),animations:'disabled'});assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth>innerWidth),false);
  assert.deepEqual(errors,[]);console.log('PASS: quick multi-day/time creation, editable suggested names, single-form name suggestion, flexible dates, atomic change/history, unchanged package, no next-week roster, 360px.');
 }catch(e){await page.screenshot({path:path.join(out,'failure.png'),fullPage:true,animations:'disabled'});throw e;}finally{await browser.close();}
})().catch(e=>{console.error(e);process.exit(1)});
