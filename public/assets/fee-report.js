(() => {
    function update(root) {
        const paper = root.querySelector('[data-report-paper]');
        root.querySelector('[data-report-heading]').textContent = root.querySelector('[data-report-title]').value;
        paper.style.setProperty('--report-accent', root.querySelector('[data-report-color]').value);
        const extra = root.querySelector('[data-report-extra]');
        extra.textContent = root.querySelector('[data-report-note]').value;
        extra.style.color = root.querySelector('[data-report-note-color]').value;
        extra.hidden = !extra.textContent.trim();
        root.querySelectorAll('[data-report-toggle]').forEach(input => {
            root.querySelectorAll(`[data-report-section="${input.dataset.reportToggle}"]`).forEach(section => section.hidden = !input.checked);
        });
        const selected = root.querySelector('[data-report-package]').value;
        root.querySelectorAll('[data-report-package-block]').forEach(section => section.hidden = selected !== 'all' && section.dataset.reportPackageBlock !== selected);
        const byMonth = root.querySelector('[data-report-mode]').value === 'month';
        const month = root.querySelector('[data-report-month]').value;
        const invalidMonth = byMonth && !/^\d{4}-\d{2}$/.test(month);
        root.querySelector('[data-report-error]').textContent = invalidMonth ? 'Vui lòng chọn tháng học trước khi xuất phiếu.' : '';
        root.querySelectorAll('[data-report-export]').forEach(button => button.disabled = invalidMonth || !!root.dataset.exporting);
        root.querySelector('[data-report-month-control]').hidden = !byMonth;
        const period = root.querySelector('[data-report-period]');
        period.hidden = !byMonth;
        period.textContent = byMonth && month ? 'Kỳ học phí: ' + month.slice(5) + '/' + month.slice(0,4) : '';
        root.querySelectorAll('[data-report-package-block]').forEach(section => {
            const data = JSON.parse(section.dataset.reportMonths)[month] || {sessions:0,excused:0,unexcused:0,amount:0};
            section.querySelectorAll('[data-report-whole]').forEach(block => block.hidden = byMonth || !root.querySelector(`[data-report-toggle="${block.dataset.reportSection}"]`).checked);
            section.querySelector('[data-report-monthly]').hidden = !byMonth;
            section.querySelector('[data-month-sessions]').textContent = data.sessions + ' buổi';
            section.querySelector('[data-month-excused]').textContent = data.excused + ' lần';
            section.querySelector('[data-month-unexcused]').textContent = data.unexcused + ' lần';
            section.querySelector('[data-month-amount]').textContent = new Intl.NumberFormat('vi-VN').format(data.amount) + ' đ';
            let count = 0;
            section.querySelectorAll('[data-report-day]').forEach(row => { row.hidden = byMonth && (invalidMonth || !row.dataset.reportDay.startsWith(month)); if (!row.hidden) count++; });
            section.querySelector('[data-report-empty]').hidden = count > 0;
        });
        let receipts = 0;
        root.querySelectorAll('[data-report-receipt-day]').forEach(row => { row.hidden = byMonth && (invalidMonth || !(row.dataset.reportReceiptMonth || row.dataset.reportReceiptDay).startsWith(month)); if (!row.hidden) receipts++; });
        root.querySelector('[data-report-receipt-empty]').hidden = receipts > 0;
    }
    document.addEventListener('input', event => {
        const root = event.target.closest('[data-fee-report]');
        if (root && event.target.closest('.report-controls')) update(root);
    });
    document.addEventListener('change', event => {
        if (event.target.matches('[data-payment-scope]')) {
            const field=event.target.closest('form').querySelector('[data-payment-month]');
            const monthly=event.target.value==='month';
            field.hidden=!monthly;
            const monthInput=field.querySelector('input[name="fee_month"]');
            monthInput.disabled=!monthly;
            monthInput.required=monthly;
            if(monthInput._flatpickr?.altInput) monthInput._flatpickr.altInput.disabled=!monthly;
            const form=event.target.closest('form'),amount=form.querySelector('[name="amount"]');
            if(!monthly) { form.dataset.monthAmount=amount.value; amount.value=form.dataset.paymentFullPrice; }
            else if(form.dataset.monthAmount!==undefined) amount.value=form.dataset.monthAmount;
        }
        const root = event.target.closest('[data-fee-report]');
        if (root && event.target.closest('.report-controls')) update(root);
    });
    document.addEventListener('click', async event => {
        const button = event.target.closest('[data-report-export]');
        if (!button) return;
        const root = button.closest('[data-fee-report]');
        if (root.dataset.exporting) return;
        root.dataset.exporting = '1';
        const buttons = [...root.querySelectorAll('[data-report-export]')];
        buttons.forEach(b => b.disabled = true);
        const error = root.querySelector('[data-report-error]'); error.textContent = '';
        let holder;
        try {
            update(root);
            await document.fonts.ready;
            holder = document.createElement('div');
            holder.style.cssText = 'position:absolute;left:-20000px;top:0;width:794px;background:white;';
            const copy = root.querySelector('[data-report-paper]').cloneNode(true);
            copy.style.width = '794px'; copy.style.minWidth = '794px';
            holder.append(copy); document.body.append(holder);
            await Promise.all([...copy.querySelectorAll('img')].map(img => img.decode()));
            const canvas = await html2canvas(copy, {scale:2, backgroundColor:'#ffffff', logging:false, windowWidth:1200});
            const filename = 'Hoc-phi-' + root.dataset.filename + (root.querySelector('[data-report-mode]').value === 'month' ? '-' + root.querySelector('[data-report-month]').value : '');
            if (button.dataset.reportExport === 'png') {
                const blob = await new Promise(resolve => canvas.toBlob(resolve, 'image/png'));
                if (!blob) throw new Error('Không thể tạo ảnh.');
                const url = URL.createObjectURL(blob); const link = document.createElement('a');
                link.href = url; link.download = filename + '.png'; link.click(); setTimeout(() => URL.revokeObjectURL(url), 10000);
            } else {
                const pdf = new jspdf.jsPDF({unit:'mm',format:'a4'});
                // Slice into A4 pages rather than shrinking a long report onto one page.
                const pagePixels = Math.floor(canvas.width * 277 / 190);
                for (let y=0, page=0; y<canvas.height; y+=pagePixels,page++) {
                    const slice = document.createElement('canvas'); slice.width=canvas.width; slice.height=Math.min(pagePixels,canvas.height-y);
                    slice.getContext('2d').drawImage(canvas,0,y,canvas.width,slice.height,0,0,slice.width,slice.height);
                    if (page) pdf.addPage();
                    pdf.addImage(slice.toDataURL('image/png'),'PNG',10,10,190,slice.height*190/slice.width);
                }
                pdf.save(filename+'.pdf');
            }
        } catch (e) { error.textContent = 'Chưa thể xuất file: ' + e.message; }
        finally { holder?.remove(); buttons.forEach(b => b.disabled = false); delete root.dataset.exporting; }
    });
})();
