document.querySelectorAll('form').forEach(form => {
    form.addEventListener('submit', event => {
        if (form.matches('.finance-directory-filters')) {
            event.preventDefault();
            const url = new URL(form.action, window.location.href);
            url.search = new URLSearchParams(new FormData(form)).toString();
            window.location.assign(url.href);
            return;
        }
        const message = form.dataset.confirm;
        if (message && ! form.dataset.confirmed) {
            event.preventDefault();
            Swal.fire({title: 'Xác nhận thao tác', text: message, icon: 'question', showCancelButton: true,
                confirmButtonText: 'Xác nhận', cancelButtonText: 'Quay lại'}).then(result => {
                if (result.isConfirmed) { form.dataset.confirmed = '1'; form.requestSubmit(); }
            });
            return;
        }
        form.querySelectorAll('button[type="submit"]').forEach(button => {
            button.disabled = true;
            button.dataset.label = button.textContent;
            button.textContent = 'Đang xử lý…';
        });
    });
});
const rootElement = document.documentElement;
const themeButton = document.getElementById('theme-toggle');
const updateThemeButton = () => {
    if (! themeButton) return;
    const isDark = rootElement.dataset.bsTheme === 'dark';
    const label = isDark ? 'Giao diện sáng' : 'Giao diện tối';
    themeButton.querySelector('.theme-toggle-label').textContent = label;
    themeButton.setAttribute('aria-label', `Chuyển sang ${label.toLowerCase()}`);
};
updateThemeButton();
themeButton?.addEventListener('click', () => {
    const nextTheme = rootElement.dataset.bsTheme === 'dark' ? 'light' : 'dark';
    rootElement.dataset.bsTheme = nextTheme;
    try { localStorage.setItem('educenter.theme', nextTheme); } catch (_) {}
    updateThemeButton();
});

const sidebarButton = document.getElementById('sidebar-collapse-toggle');
const updateSidebarButton = () => {
    if (! sidebarButton) return;
    const expanded = ! rootElement.classList.contains('sidebar-collapsed');
    sidebarButton.setAttribute('aria-expanded', expanded ? 'true' : 'false');
    sidebarButton.setAttribute('aria-label', expanded ? 'Thu gọn thanh menu' : 'Mở rộng thanh menu');
    sidebarButton.title = expanded ? 'Thu gọn thanh menu' : 'Mở rộng thanh menu';
};
updateSidebarButton();
sidebarButton?.addEventListener('click', () => {
    rootElement.classList.toggle('sidebar-collapsed');
    try { localStorage.setItem('educenter.sidebar.collapsed', rootElement.classList.contains('sidebar-collapsed') ? '1' : '0'); } catch (_) {}
    updateSidebarButton();
});
window.addEventListener('pageshow', () => document.querySelectorAll('button[data-label]').forEach(button => {
    button.disabled = false;
    button.textContent = button.dataset.label;
}));
if (typeof DataTable !== 'undefined') {
    document.querySelectorAll('table[data-datatable]').forEach(table => new DataTable(table, {
        pageLength: 15, lengthMenu: [15, 30, 50, 100], order: [], columnDefs: [{targets: -1, orderable: false}],
        language: {search: 'Tìm nhanh:', lengthMenu: 'Hiển thị _MENU_ dòng', info: '_START_–_END_ / _TOTAL_ tài khoản',
            infoEmpty: 'Chưa có dữ liệu', infoFiltered: '(lọc từ _MAX_ tài khoản)', zeroRecords: 'Không có kết quả phù hợp',
            emptyTable: 'Chưa có tài khoản', paginate: {first: 'Đầu', last: 'Cuối', next: 'Sau', previous: 'Trước'}}
    }));
}
