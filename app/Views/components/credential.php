<?php if ($credential = session()->getFlashdata('credential')): ?>
<div class="alert alert-warning" role="status"><strong>Thông tin cấp một lần</strong><div>Tên đăng nhập: <code><?= esc($credential['username']) ?></code></div><div>Mật khẩu tạm: <code><?= esc($credential['password']) ?></code></div><p class="mb-0 small">Giao cho đúng người nhận đã xác minh. Bắt buộc đổi mật khẩu lần đầu.</p></div>
<?php endif ?>
