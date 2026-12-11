<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>
<div class="card"><div class="card-body empty-state py-5"><?= ec_icon('school') ?><h2 class="mt-3">Chào <?= esc(auth()->user()->username) ?></h2>
<p class="text-secondary"><?= auth()->user()->inGroup('teacher') ? 'Mở Ca học hoặc Học sinh trong menu để xem các ca được phân công. Liên hệ chủ trung tâm nếu chưa thấy ca.' : 'Thông tin con sẽ hiển thị khi trung tâm triển khai cổng phụ huynh và xác nhận liên kết.' ?></p>
<a class="btn" href="<?= site_url('account') ?>">Quản lý mật khẩu</a></div></div>
<?= $this->endSection() ?>
