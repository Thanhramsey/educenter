(() => {
    const element = document.getElementById('record-modal');
    if (! element) return;
    const body = element.querySelector('.modal-body');
    const footer = element.querySelector('.modal-footer');
    const title = element.querySelector('.modal-title');
    const modal = tabler.Modal.getOrCreateInstance(element);
    let trigger, loadController, saving = false, refreshOnClose = false;
    const csrf = () => ({name: document.querySelector('meta[name="csrf-field"]').content, hash: document.querySelector('meta[name="csrf-value"]').content});
    function updateCsrf(value) {
        if (! value) return;
        document.querySelector('meta[name="csrf-value"]').content = value.hash;
        document.querySelectorAll('input[type="hidden"]').forEach(input => { if (input.name === value.name) input.value = value.hash; });
    }
    async function submit(url, data) {
        const token = csrf(); data.set(token.name, token.hash);
        const response = await fetch(url, {method: 'POST', body: data, headers: {'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json'}});
        if (response.redirected && new URL(response.url).pathname.endsWith('/login')) {
            window.location.assign(response.url); throw new Error('Phiên đăng nhập đã kết thúc.');
        }
        if (! (response.headers.get('content-type') || '').includes('application/json')) {
            throw new Error(response.status === 403 ? 'Biểu mẫu đã hết hạn hoặc bạn không có quyền. Vui lòng tải lại trang.' : 'Không xác định được kết quả lưu. Hãy tải lại danh sách để kiểm tra trước khi thử lại.');
        }
        const result = await response.json(); updateCsrf(result.csrf);
        if (! response.ok || ! result.ok) throw new Error(result.error || 'Không thể lưu thay đổi.');
        if (result.redirect) { window.location.assign(result.redirect); return; }
        if (result.nextModalUrl) {
            // Payment is committed; replace its form before loading the report so a report error cannot resubmit it.
            refreshOnClose = true; saving = false; title.textContent = result.nextModalTitle || 'Tạo phiếu thu';
            clearBody(); body.textContent = 'Đã lưu khoản thu. Đang mở phiếu…';
            element.querySelectorAll('button').forEach(button => button.disabled = false);
            try {
                const report = await fetch(result.nextModalUrl, {headers: {'X-Requested-With':'XMLHttpRequest'}, cache:'no-store'});
                if (!report.ok || report.redirected) throw new Error();
                renderContent(await report.text());
                body.querySelector('[data-report-package]')?.dispatchEvent(new Event('input',{bubbles:true}));
                const notice=document.createElement('div'); notice.className='alert alert-success'; notice.textContent='Đã ghi nhận khoản thu. Bạn có thể tải phiếu PNG hoặc PDF bên dưới.'; body.prepend(notice);
            } catch (_) {
                body.textContent='Khoản thu đã lưu thành công. Chưa mở được phiếu; hãy đóng cửa sổ rồi chọn Tạo phiếu thu trong menu thao tác.';
            }
            return;
        }
        if (result.previewHtml) { renderContent(result.previewHtml); saving = false; element.querySelectorAll("button").forEach(button => button.disabled = false); return; }
        window.location.reload();
    }
    function clearBody() {
        window.destroyDatePickers?.(body);
        body.querySelectorAll('select').forEach(select => select.tomselect?.destroy());
        body.replaceChildren();
        footer.replaceChildren(); footer.classList.add('d-none');
    }
    function renderContent(html) {
        clearBody(); body.innerHTML = html;
        // GET may renew an expired CSRF session token; use the form's current token.
        const token = csrf(); const field = [...body.querySelectorAll('input')].find(input => input.name === token.name);
        if (field) updateCsrf({name: token.name, hash: field.value});
        const form = body.querySelector('form[data-modal-form]');
        const actions = form?.querySelector('.modal-form-footer');
        if (actions) {
            form.id = 'record-modal-form';
            actions.querySelectorAll('button[type="submit"]').forEach(button => button.setAttribute('form', form.id));
            footer.append(...actions.children); actions.remove(); footer.classList.remove('d-none');
        }
        window.initTrainingSelects?.(body);
        window.initDatePickers?.(body);
        body.querySelector('input:not([type="hidden"]):not([readonly]),select,textarea')?.focus();
    }
    element.addEventListener('hide.bs.modal', event => { if (saving) event.preventDefault(); });
    element.addEventListener('shown.bs.modal', () => body.querySelector('input:not([type="hidden"]):not([readonly]),select,textarea')?.focus());
    element.addEventListener('hidden.bs.modal', () => { loadController?.abort(); clearBody(); if (refreshOnClose) { window.location.reload(); return; } trigger?.focus(); });
    document.addEventListener('click', async event => {
        const link = event.target.closest('a[data-modal-url]');
        if (link && ! event.ctrlKey && ! event.metaKey && ! event.shiftKey) {
            event.preventDefault(); if (saving) return; trigger = link; loadController?.abort(); loadController = new AbortController();
            title.textContent = link.dataset.modalTitle || 'Hồ sơ'; clearBody();
            body.innerHTML = '<p class="text-secondary" role="status">Đang tải biểu mẫu…</p>';
            modal.show(link);
            try {
                const response = await fetch(link.href, {headers: {'X-Requested-With': 'XMLHttpRequest'}, cache: 'no-store', signal: loadController.signal});
                if (response.redirected) { window.location.assign(response.url); return; }
                if (! response.ok) throw new Error('Không thể mở biểu mẫu. Vui lòng kiểm tra quyền truy cập hoặc tải lại trang.');
                renderContent(await response.text());
            } catch (error) {
                if (error.name === 'AbortError') return;
                const message = document.createElement('div'); message.className = 'alert alert-danger'; message.setAttribute('role', 'alert'); message.textContent = error.message;
                body.replaceChildren(message);
            }
            return;
        }
        const button = event.target.closest('button[data-record-operation]');
        if (! button || button.disabled) return;
        const restore = button.dataset.recordOperation === 'restore';
        const result = await Swal.fire({title: restore ? 'Khôi phục hồ sơ?' : 'Xóa mềm hồ sơ?',
            text: (button.dataset.recordLabel || '') + (restore ? ' — giữ nguyên lịch sử và trạng thái nghiệp vụ.' : ' — chuyển vào Đã xóa và có thể khôi phục. Không xóa vĩnh viễn.'),
            icon: restore ? 'question' : 'warning', input: 'textarea', inputLabel: restore ? 'Lý do khôi phục' : 'Lý do xóa', inputAttributes: {maxlength: '1000'},
            showCancelButton: true, confirmButtonText: restore ? 'Khôi phục' : 'Xóa mềm', cancelButtonText: 'Hủy',
            inputValidator: value => ! value?.trim() ? 'Vui lòng nhập lý do.' : undefined});
        if (! result.isConfirmed) return;
        button.disabled = true;
        const data = new FormData(); data.set('action', button.dataset.recordOperation); data.set('version', button.dataset.recordVersion); data.set('reason', result.value);
        try { await submit(button.dataset.recordUrl, data); }
        catch (error) { button.disabled = false; await Swal.fire({title: 'Chưa thể thực hiện', text: error.message, icon: 'error', confirmButtonText: 'Đóng'}); }
    });
    document.addEventListener('submit', async event => {
        const form = event.target.closest('form[data-modal-form]');
        if (! form) return;
        event.preventDefault(); if (saving) return;
        saving = true;
        const errorBox = form.querySelector('[data-modal-error]'); errorBox?.classList.add('d-none');
        const buttons = [...element.querySelectorAll('button')]; buttons.forEach(button => button.disabled = true);
        const saveButton = event.submitter || footer.querySelector('button[type="submit"]') || form.querySelector('button[type="submit"]'); const label = saveButton.textContent; saveButton.textContent = 'Đang lưu…';
        const data = new FormData(form);
        if (event.submitter?.name) data.set(event.submitter.name,event.submitter.value);
        try { await submit(form.getAttribute('action'), data); }
        catch (error) {
            errorBox.textContent = error.message; errorBox.classList.remove('d-none'); errorBox.focus();
            saveButton.textContent = label; buttons.forEach(button => button.disabled = false); saving = false;
        }
    });
})();
