(() => {
    const days = {1:'Thứ 2',2:'Thứ 3',3:'Thứ 4',4:'Thứ 5',5:'Thứ 6',6:'Thứ 7',7:'Chủ nhật'};
    const suggest = (subject, day, start, end) => [...`${subject ? subject.trim()+' · ' : ''}${day} · ${start}–${end}`].slice(0,150).join('');

    function singleName(form) {
        const name = form.querySelector('input[name="name"]');
        const use = form.querySelector('[data-use-suggested-name]');
        if (!name || !use || use.dataset.ready) return;
        use.dataset.ready='1';
        const subject=form.querySelector('[name="subject_name"]'), start=form.querySelector('[name="starts_time"]'), end=form.querySelector('[name="ends_time"]');
        let automatic=!name.value, value='';
        name.addEventListener('input',()=>{automatic=!name.value.trim();});
        const update=()=>{
            const selected=[...form.querySelectorAll('[name="weekdays[]"]:checked')].map(el=>days[el.value]);
            value=selected.length && start.value && end.value ? suggest(subject.value,selected.join(', '),start.value,end.value) : '';
            form.querySelector('[data-suggested-name]').textContent=value || 'Chọn thứ và giờ để gợi ý tên ca.';
            use.disabled=!value;
            if(automatic && value)name.value=value;
        };
        [subject,start,end,...form.querySelectorAll('[name="weekdays[]"]')].forEach(el=>el.addEventListener('input',update));
        use.addEventListener('click',()=>{if(value){name.value=value;automatic=true;}});update();
    }

    function quick(form) {
        if(form.dataset.ready)return;form.dataset.ready='1';
        const intervals=form.querySelector('[data-quick-intervals]'), preview=form.querySelector('[data-quick-preview]'), subject=form.querySelector('[name="subject_name"]');
        const names=new Map();
        const render=()=>{
            preview.querySelectorAll('tr').forEach(row=>{const name=row.querySelector('[data-preview-name]');if(name.dataset.edited)names.set(row.dataset.key,name.value);});
            preview.replaceChildren();
            const weekdays=[...form.querySelectorAll('[data-quick-day]:checked')].map(el=>el.value);
            const times=[...intervals.children].map(row=>[row.querySelector('[data-interval-start]').value,row.querySelector('[data-interval-end]').value]);
            let count=0;
            for(const day of weekdays)for(const [start,end]of times){
                if(!start||!end)continue;
                if(++count>100)continue;
                const row=form.querySelector('[data-preview-template]').content.firstElementChild.cloneNode(true), key=`${day}|${start}|${end}`;
                row.dataset.key=key;row.querySelector('[data-preview-day]').textContent=days[day];row.querySelector('[data-preview-time]').textContent=`${start}–${end}`;
                for(const [selector,field,value]of [['weekday','weekday',day],['start','starts_time',start],['end','ends_time',end]]){
                    const input=row.querySelector(`[data-preview-${selector}]`);input.name=`slots[${count-1}][${field}]`;input.value=value;
                }
                const name=row.querySelector('[data-preview-name]');name.name=`slots[${count-1}][name]`;name.value=names.get(key)??suggest(subject.value,days[day],start,end);
                if(names.has(key))name.dataset.edited='1';name.addEventListener('input',()=>name.dataset.edited='1');preview.append(row);
            }
            form.querySelector('[data-quick-count]').textContent=count;
            const warning=form.querySelector('[data-quick-warning]');warning.textContent=count>100?'Vượt 100 ca. Giảm số thứ hoặc khung giờ trước khi tạo.':!count?'Chọn ít nhất một thứ và khung giờ.':'';warning.classList.toggle('d-none',!warning.textContent);
        };
        const add=(start='07:30',end='09:00')=>{
            const row=form.querySelector('[data-interval-template]').content.firstElementChild.cloneNode(true);
            row.querySelector('[data-interval-start]').value=start;row.querySelector('[data-interval-end]').value=end;
            row.addEventListener('input',render);row.querySelector('[data-remove-interval]').addEventListener('click',()=>{window.destroyDatePickers?.(row);row.remove();render();});intervals.append(row);window.initDatePickers?.(row);
        };
        let initial=[];try{initial=JSON.parse(form.dataset.initialSlots||'[]');}catch{}
        if(Array.isArray(initial)&&initial.length){
            form.querySelectorAll('[data-quick-day]').forEach(el=>el.checked=initial.some(s=>String(s.weekday)===el.value));
            const unique=new Set();for(const s of initial){const k=`${s.starts_time}|${s.ends_time}`;if(!unique.has(k)){add(s.starts_time,s.ends_time);unique.add(k);}if(s.name)names.set(`${s.weekday}|${s.starts_time}|${s.ends_time}`,s.name);}
        }else{add();add('09:30','11:00');}
        form.querySelector('[data-add-interval]').addEventListener('click',()=>{add();render();});
        form.querySelectorAll('[data-quick-day]').forEach(el=>el.addEventListener('change',render));subject.addEventListener('input',render);render();
        form.addEventListener('submit',event=>{
            const count=Number(form.querySelector('[data-quick-count]').textContent);
            if(count<1||count>100){event.preventDefault();event.stopImmediatePropagation();form.querySelector('[data-quick-warning]').scrollIntoView({block:'center'});}
        });
    }

    function flexible(form) {
        if(form.dataset.ready)return;form.dataset.ready='1';
        const container=form.querySelector('[data-date-groups]');let next=0,pending=0;
        const loading=delta=>{
            pending+=delta;
            const buttons=[...form.querySelectorAll('button[type="submit"]'),...document.querySelectorAll('button[form]')].filter(b=>b.form===form);
            buttons.forEach(b=>b.disabled=pending>0);
        };
        const add=(initial={})=>{
            const row=form.querySelector('[data-booking-day-template]').content.firstElementChild.cloneNode(true), index=next++;
            const date=row.querySelector('[data-booking-date]'),select=row.querySelector('[data-booking-classes]'),hint=row.querySelector('[data-booking-hint]');
            date.name=`bookings[${index}][day]`;select.name=`bookings[${index}][class_ids][]`;date.value=initial.day||date.min;
            const ts=new TomSelect(select,{create:false,maxOptions:300,placeholder:'Chọn ca trong ngày',dropdownParent:'body'});let controller,serial=0;
            const load=async(selected=[])=>{
                const generation=++serial;controller?.abort();controller=new AbortController();ts.clear();ts.clearOptions();ts.disable();hint.textContent='Đang tải ca học…';loading(1);
                try{
                    if(!date.value){hint.textContent='Chọn ngày học để xem các ca.';return;}
                    const url=new URL(form.dataset.availabilityUrl,location.href);url.searchParams.set('day',date.value);
                    const response=await fetch(url,{headers:{'X-Requested-With':'XMLHttpRequest','Accept':'application/json'},signal:controller.signal,cache:'no-store'});
                    if(!response.ok||!(response.headers.get('content-type')||'').includes('application/json'))throw new Error('Không tải được danh sách ca. Kiểm tra ngày hoặc tải lại trang.');
                    const result=await response.json();if(generation!==serial||!row.isConnected)return;
                    if(!result.ok)throw new Error(result.error);
                    ts.addOptions(result.rows.map(s=>({value:String(s.id),text:`${s.starts_time}–${s.ends_time} · ${s.name} · ${s.remaining===null?'Không giới hạn':s.remaining===0?'Đã đủ sĩ số':'Còn '+s.remaining+' chỗ'}`,disabled:s.started||s.remaining===0})));
                    ts.setValue((Array.isArray(selected)?selected:[]).map(String));ts.enable();
                    hint.textContent=result.rows.length?'Chọn một hoặc nhiều ca; hệ thống kiểm tra lại chỗ và giờ khi lưu.':'Ngày này chưa có ca. Hãy chọn ngày khác hoặc tạo thêm ca.';
                }catch(error){if(error.name!=='AbortError')hint.textContent=error.message;}
                finally{loading(-1);}
            };
            date.addEventListener('change',()=>load());row.querySelector('[data-remove-booking-day]').addEventListener('click',()=>{controller?.abort();ts.destroy();window.destroyDatePickers?.(row);row.remove();});container.append(row);window.initDatePickers?.(row);load(initial.class_ids);
        };
        let initial=[];try{initial=JSON.parse(form.dataset.initialBookings||'[]');}catch{}
        (Array.isArray(initial)&&initial.length?initial:[{}]).forEach(add);
        form.querySelector('[data-add-booking-day]').addEventListener('click',()=>{if(container.children.length<30)add();});
        const mode=()=>{const weekly=form.querySelector('[name="schedule_mode"]:checked').value==='weekly';for(const [selector,off]of [['dates',weekly],['weekly',!weekly]]){const fieldset=form.querySelector(`[data-schedule-${selector}]`);fieldset.hidden=off;fieldset.disabled=off;}};
        form.querySelectorAll('[name="schedule_mode"]').forEach(el=>el.addEventListener('change',mode));mode();
        form.addEventListener('submit',event=>{
            if(pending){event.preventDefault();event.stopImmediatePropagation();}
        });
    }
    window.initScheduling=(root=document)=>{
        root.querySelectorAll('form').forEach(singleName);
        root.querySelectorAll('form[data-quick-schedule]').forEach(quick);
        root.querySelectorAll('form[data-flex-slots]').forEach(flexible);
    };
    window.initScheduling();
})();
