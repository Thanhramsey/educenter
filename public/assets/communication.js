(() => {
 const token = () => ({name:document.querySelector('meta[name="csrf-field"]').content,hash:document.querySelector('meta[name="csrf-value"]').content});
 const updateToken = csrf => {if(!csrf)return;document.querySelector('meta[name="csrf-value"]').content=csrf.hash;document.querySelectorAll('input[type="hidden"]').forEach(i=>{if(i.name===csrf.name)i.value=csrf.hash;});};
 document.addEventListener('change',event=>{
  const el=event.target;
  if(el.matches('[data-portal-child]'))el.form.requestSubmit();
  if(el.matches('[data-leave-slot]')){const [id,day]=el.value.split('|');el.form.querySelector('[data-leave-class]').value=id||'';el.form.querySelector('[data-leave-day]').value=day||'';}
  if(el.matches('[data-reminder-student]')){const link=document.querySelector('[data-reminder-create]');link.classList.toggle('disabled',!el.value);link.setAttribute('aria-disabled',el.value?'false':'true');link.setAttribute('tabindex',el.value?'0':'-1');link.href=el.value?new URL('admin/reminders/student/'+encodeURIComponent(el.value)+'/new',document.baseURI.replace(/admin\/reminders.*$/,'')).href:'#';}
  if(el.matches('[data-feedback-session]')){const option=el.options[el.selectedIndex];if(!option?.dataset.class)return;const form=el.form,select=form.querySelector('[name="class_id"]');if(select.tomselect)select.tomselect.setValue(option.dataset.class);else select.value=option.dataset.class;const date=form.querySelector('[name="report_on"]');if(date._flatpickr)date._flatpickr.setDate(option.dataset.day,true);else date.value=option.dataset.day;}
 });
 document.addEventListener('click',async event=>{
  if(event.target.closest('[data-reminder-create][aria-disabled="true"]')){event.preventDefault();event.stopImmediatePropagation();return;}
  const copy=event.target.closest('[data-copy-target]');if(copy){try{const text=document.getElementById(copy.dataset.copyTarget)?.textContent||'';if(navigator.clipboard)await navigator.clipboard.writeText(text);else{const input=document.createElement('textarea');input.value=text;document.body.append(input);input.select();if(!document.execCommand('copy'))throw new Error('Copy failed');input.remove();}copy.textContent='Đã sao chép';}catch{copy.textContent='Mở nội dung và sao chép thủ công';}return;}
  const read=event.target.closest('[data-portal-read]');if(read&&!read.disabled){read.disabled=true;try{const csrf=token(),body=new FormData();body.set(csrf.name,csrf.hash);const response=await fetch(read.dataset.portalRead,{method:'POST',body,headers:{'X-Requested-With':'XMLHttpRequest','Accept':'application/json'}});const result=await response.json();updateToken(result.csrf);if(!response.ok||!result.ok)throw new Error('Không cập nhật được');read.textContent='Đã đọc';}catch{read.disabled=false;read.textContent='Thử đánh dấu lại';}return;}
  if(event.target.closest('[data-portal-print]'))window.print();
 });
 if(['#requests','#portal-fees'].includes(location.hash)){const target=location.hash==='#requests'?'#portal-requests':'#portal-fees';const button=document.querySelector('[data-bs-target="'+target+'"]');if(button)tabler.Tab.getOrCreateInstance(button).show();}
})();
