<!doctype html>
<html lang="vi" data-bs-theme="light">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-field" content="<?= csrf_token() ?>"><meta name="csrf-value" content="<?= csrf_hash() ?>">
    <title><?= esc($title ?? 'EduCenter') ?> · <?= esc($center['name']) ?></title>
    <?php if (! empty($center['logo_file_id'])): ?>
    <link rel="icon" type="image/png" href="<?= site_url('center-logo') ?>?v=<?= (int) $center['logo_file_id'] ?>">
    <link rel="apple-touch-icon" href="<?= site_url('center-logo') ?>?v=<?= (int) $center['logo_file_id'] ?>">
    <?php else: ?>
    <link rel="icon" type="image/svg+xml" href="<?= base_url('favicon.svg') ?>">
    <link rel="icon" type="image/x-icon" href="<?= base_url('favicon.ico') ?>">
    <link rel="apple-touch-icon" href="<?= base_url('apple-touch-icon.png') ?>">
    <?php endif ?>
    <link rel="stylesheet" href="<?= base_url('assets/vendor/tabler/tabler.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/vendor/fonts/be-vietnam-pro.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/vendor/flatpickr/flatpickr.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/vendor/flatpickr/plugins/monthSelect/style.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/app.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/vendor/tom-select/tom-select.bootstrap5.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/vendor/datatables/dataTables.bootstrap5.min.css') ?>">
    <meta name="theme-color" content="<?= esc($center['brand_color'], 'attr') ?>">
    <script {csp-script-nonce}>
        try {
            const savedTheme = localStorage.getItem('educenter.theme');
            document.documentElement.dataset.bsTheme = savedTheme === 'dark' ? 'dark' : 'light';
            if (localStorage.getItem('educenter.sidebar.collapsed') === '1') document.documentElement.classList.add('sidebar-collapsed');
        } catch (_) {}
    </script>
</head>
<body class="<?= auth()->user()->inGroup('parent')?'parent-portal':'' ?>" style="--brand-color: <?= esc($center['brand_color'], 'attr') ?>">
<div class="page">
    <aside class="navbar navbar-vertical navbar-expand-lg">
        <div class="container-fluid">
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#sidebar-menu" aria-controls="sidebar-menu" aria-expanded="false" aria-label="Mở menu"><span class="navbar-toggler-icon"></span></button>
            <div class="sidebar-brand-header">
                <a class="navbar-brand brand" href="<?= site_url('/') ?>">
                    <?php if ($center['logo_file_id']): ?><img src="<?= site_url('center-logo') ?>" alt="Logo" width="36" height="36"><?php else: ?><span class="brand-mark">E</span><?php endif ?>
                    <span class="brand-name"><?= esc($center['name']) ?></span>
                </a>
                <button class="sidebar-collapse-toggle" type="button" id="sidebar-collapse-toggle" aria-label="Thu gọn thanh menu" title="Thu gọn thanh menu" aria-expanded="true"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg></button>
            </div>
            <div class="collapse navbar-collapse" id="sidebar-menu">
                <?php $navGroups = [
                    ['title' => 'Tổng quan', 'items' => [['/', 'Tổng quan', 'home', null]]],
                    ['title' => 'Đào tạo', 'items' => [['admin/students', 'Học sinh', 'school', 'students.view'], ['admin/classes', 'Ca học', 'calendar-time', 'classes.view'], ['admin/packages', 'Gói học', 'package', 'students.manage'], ['admin/sessions', 'Lịch ca & Điểm danh', 'clipboard-check', 'classes.view'], ['admin/holidays', 'Ngày nghỉ', 'calendar-off', 'classes.manage'], ['admin/feedback', 'Nhận xét học tập', 'message-star', 'feedback.manage'], ['admin/leave-requests', 'Xin nghỉ học', 'calendar-question', 'feedback.manage']]],
                    ['title' => 'Tài chính', 'items' => [['admin/finance', 'Học phí & Công nợ', 'receipt', 'finance.view'], ['admin/reminders', 'Nhắc học phí', 'bell-ringing', 'reminders.manage']]],
                    ['title' => 'Gia đình', 'items' => [['admin/guardians', 'Phụ huynh / Giám hộ', 'user-heart', 'guardians.manage'], ['portal', 'Cổng phụ huynh', 'device-mobile-heart', 'portal.student.view']]],
                    ['title' => 'Quản trị', 'items' => [['admin/settings', 'Cấu hình trung tâm', 'settings', 'settings.manage'], ['admin/users', 'Tài khoản', 'users', 'users.manage'], ['admin/trash', 'Đã xóa', 'trash', 'trash.view'], ['admin/audit', 'Nhật ký hoạt động', 'history', 'audit.view'], ['admin/backups', 'Sao lưu & Khôi phục', 'database-backup', 'backups.manage']]],
                    ['title' => 'Tài khoản', 'items' => [['account', 'Tài khoản của tôi', 'user-circle', null]]],
                ]; ?>
                <nav class="sidebar-nav" aria-label="Điều hướng chính">
                    <?php foreach ($navGroups as $group): ?>
                        <?php $visibleItems = array_filter($group['items'], static fn ($item) => ! $item[3] || auth()->user()->can($item[3])); ?>
                        <?php if ($visibleItems): ?><section class="sidebar-nav-group"><div class="sidebar-group-title"><?= esc($group['title']) ?></div><ul class="navbar-nav">
                            <?php foreach ($visibleItems as [$path, $label, $icon, $permission]): ?>
                                <?php $route = trim($path, '/'); $currentRoute = uri_string(); $active = $path === '/' ? $currentRoute === 'admin' : ($currentRoute === $route || str_starts_with($currentRoute, $route . '/')); ?>
                                <li class="nav-item"><a class="nav-link <?= $active ? 'active' : '' ?>" href="<?= site_url($path) ?>" title="<?= esc($label, 'attr') ?>"><span class="nav-link-icon"><?= ec_icon($icon) ?></span><span class="nav-link-title"><?= esc($label) ?></span></a></li>
                            <?php endforeach ?>
                        </ul></section><?php endif ?>
                    <?php endforeach ?>
                </nav>
            </div>
        </div>
    </aside>
    <div class="page-wrapper">
        <header class="navbar navbar-expand-md d-print-none topbar">
            <div class="container-xl"><span class="text-secondary">EduCenter</span>
                <?php $accountProfile=db_connect()->table('staff_profiles')->where('user_id',auth()->id())->get()->getRowArray(); $accountName=$accountProfile['display_name']??auth()->user()->username; ?>
                <div class="dropdown notification-bell ms-auto me-2" data-notifications-url="<?= site_url('notifications') ?>"><button type="button" class="notification-trigger" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" aria-label="Thông báo"><span><?= ec_icon('bell-ringing') ?></span><span class="notification-count" data-notification-count hidden></span></button><div class="dropdown-menu dropdown-menu-end notification-dropdown"><div class="notification-heading"><strong>Thông báo</strong><small></small></div><div class="notification-feed" data-notification-feed><div class="notification-empty">Đang tải thông báo…</div></div><div class="notification-footnote">Tự cập nhật mỗi phút</div></div></div>
                <div class="dropdown account-menu"><button class="btn account-menu-trigger dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false"><span class="account-avatar"><?= esc(mb_strtoupper(mb_substr($accountName,0,1))) ?></span><span class="account-trigger-name"><?= esc($accountName) ?></span></button><div class="dropdown-menu dropdown-menu-end account-dropdown">
                    <div class="account-dropdown-person"><span class="account-avatar account-avatar-large"><?= esc(mb_strtoupper(mb_substr($accountName,0,1))) ?></span><span><strong><?= esc($accountName) ?></strong><small><?= esc(auth()->user()->username) ?> · <?= auth()->user()->inGroup('parent')?'Phụ huynh':'Tài khoản trung tâm' ?></small></span></div>
                    <button class="dropdown-item account-dropdown-item" type="button" id="theme-toggle"><span class="account-menu-icon"><svg viewBox="0 0 24 24"><path d="M20.9 13A9 9 0 0 1 11 3.1 9 9 0 1 0 20.9 13Z"/></svg></span><span><strong class="theme-toggle-label">Giao diện tối</strong><small>Đổi theme hiển thị</small></span></button>
                    <a class="dropdown-item account-dropdown-item" href="<?= site_url('account/profile-form') ?>" data-modal-url data-modal-title="Cập nhật thông tin"><span class="account-menu-icon"><svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M5 21a7 7 0 0 1 14 0"/></svg></span><span><strong>Thông tin tài khoản</strong><small>Cập nhật tên hiển thị</small></span></a>
                    <a class="dropdown-item account-dropdown-item" href="<?= site_url('account/password-form') ?>" data-modal-url data-modal-title="Đổi mật khẩu"><span class="account-menu-icon"><svg viewBox="0 0 24 24"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 1 1 8 0v3m-4 4v3"/></svg></span><span><strong>Đổi mật khẩu</strong><small>Cập nhật mật khẩu</small></span></a>
                    <form method="post" action="<?= site_url('logout') ?>" class="account-logout-form"><?= csrf_field() ?><button class="dropdown-item account-dropdown-item text-danger" type="submit"><span class="account-menu-icon"><svg viewBox="0 0 24 24"><path d="M10 17l5-5-5-5m5 5H3m9-9h7a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-7"/></svg></span><span><strong>Đăng xuất</strong><small>Kết thúc phiên làm việc</small></span></button></form>
                </div></div>
            </div>
        </header>
        <main id="main-content" class="page-body"><div class="container-xl">
            <div class="page-header mb-4"><div><div class="page-pretitle"><?= isset($resource, $row) && $resource === 'students' ? 'Hồ sơ học sinh' : '' ?></div><h1 class="page-title"><?= isset($resource, $row) && $resource === 'students' ? 'Thông tin học sinh' : esc($title) ?></h1></div></div>
            <?= $this->include('components/alerts') ?>
            <?= $this->renderSection('content') ?>
        </div></main>
        <footer class="footer footer-transparent"><div class="container-xl text-secondary small"></div></footer>
    </div>
</div>
<?= $this->include('components/record_modal') ?>
<script src="<?= base_url('assets/vendor/tabler/tabler.min.js') ?>" defer></script>
<script src="<?= base_url('assets/vendor/jquery/jquery.min.js') ?>" defer></script>
<script src="<?= base_url('assets/vendor/datatables/dataTables.min.js') ?>" defer></script>
<script src="<?= base_url('assets/vendor/datatables/dataTables.bootstrap5.min.js') ?>" defer></script>
<script src="<?= base_url('assets/vendor/sweetalert2/sweetalert2.all.min.js') ?>" defer></script>
<script src="<?= base_url('assets/app.js') ?>" defer></script>
<script src="<?= base_url('assets/vendor/tom-select/tom-select.complete.min.js') ?>" defer></script>
<script src="<?= base_url('assets/vendor/flatpickr/flatpickr.min.js') ?>" defer></script>
<script src="<?= base_url('assets/vendor/flatpickr/l10n/vn.js') ?>" defer></script>
<script src="<?= base_url('assets/vendor/flatpickr/plugins/monthSelect/index.js') ?>" defer></script>
<script src="<?= base_url('assets/date-pickers.js') ?>" defer></script>
<script src="<?= base_url('assets/training.js') ?>" defer></script>
<script src="<?= base_url('assets/communication.js') ?>" defer></script>
<script src="<?= base_url('assets/notifications.js') ?>" defer></script>
<script src="<?= base_url('assets/scheduling.js') ?>" defer></script>
<script src="<?= base_url('assets/attendance.js') ?>" defer></script>
<script src="<?= base_url('assets/record-modal.js') ?>" defer></script>
<script src="<?= base_url('assets/vendor/export/html2canvas.min.js') ?>" defer></script>
<script src="<?= base_url('assets/vendor/export/jspdf.umd.min.js') ?>" defer></script>
<script src="<?= base_url('assets/fee-report.js') ?>" defer></script>
</body></html>
