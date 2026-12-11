<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>
<div class="row"><div class="col-lg-7"><div class="card"><div class="card-header"><h2 class="card-title">Đổi mật khẩu</h2></div><div class="card-body">
<?php if (auth()->user()->requiresPasswordReset()): ?><div class="alert alert-warning">Bạn đang dùng mật khẩu tạm thời. Hãy đổi mật khẩu để tiếp tục.</div><?php endif ?>
<form method="post" action="<?= site_url('account/password') ?>"><?= csrf_field() ?>
    <div class="mb-3"><label for="current_password" class="form-label">Mật khẩu hiện tại</label><input type="password" name="current_password" id="current_password" class="form-control" required maxlength="72" autocomplete="current-password"></div>
    <div class="mb-3"><label for="new_password" class="form-label">Mật khẩu mới</label><input type="password" name="password" id="new_password" class="form-control" required minlength="12" maxlength="72" autocomplete="new-password"><div class="form-hint">Ít nhất 12 ký tự. Tránh tên, số điện thoại hoặc mật khẩu phổ biến.</div></div>
    <div class="mb-3"><label for="password_confirm" class="form-label">Nhập lại mật khẩu mới</label><input type="password" name="password_confirm" id="password_confirm" class="form-control" required minlength="12" maxlength="72" autocomplete="new-password"></div>
    <button class="btn btn-primary" type="submit">Lưu mật khẩu và đăng nhập lại</button>
</form></div></div></div></div>
<?= $this->endSection() ?>
