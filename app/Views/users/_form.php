<?php $editing = ! empty($row['id']); ?>
<form method="post" action="<?= site_url('admin/users' . ($editing ? '/' . $row['id'] : '')) ?>" <?= ! empty($modal) ? 'data-modal-form' : '' ?>>
<?= csrf_field() ?><div class="alert alert-danger d-none" data-modal-error role="alert" tabindex="-1"></div>
<?php if ($editing): ?><input type="hidden" name="action" value="edit"><input type="hidden" name="version" value="<?= (int) $row['version'] ?>"><?php endif ?>
<div class="row g-3">
<div class="col-md-6"><label for="display_name" class="form-label">Họ tên *</label><input id="display_name" name="display_name" class="form-control" required maxlength="150" value="<?= esc($row['display_name'] ?? '', 'attr') ?>"></div>
<div class="col-md-6"><label for="username" class="form-label">Tên đăng nhập *</label><input id="username" name="username" class="form-control" required pattern="[a-zA-Z0-9.]{3,30}" maxlength="30" autocomplete="off" <?= $editing ? 'readonly' : '' ?> value="<?= esc($row['username'] ?? '', 'attr') ?>"><div class="form-hint"><?= $editing ? 'Tên đăng nhập được giữ nguyên.' : '3–30 ký tự chữ, số hoặc dấu chấm.' ?></div></div>
<div class="col-md-6"><label for="role" class="form-label">Vai trò *</label><select id="role" name="role" class="form-select"><?php foreach (config('AuthGroups')->groups as $key => $group): ?><option value="<?= esc($key) ?>" <?= ($row['role'] ?? 'teacher') === $key ? 'selected' : '' ?>><?= esc($group['title']) ?></option><?php endforeach ?></select></div>
<?php if ($editing): ?><div class="col-md-6"><label for="edit_reason" class="form-label">Lý do chỉnh sửa *</label><input id="edit_reason" name="reason" class="form-control" required maxlength="1000"></div><?php endif ?>
</div><p class="text-secondary small mt-3"><?= $editing ? 'Thay đổi sẽ kết thúc các phiên đăng nhập cũ của tài khoản này.' : 'Mật khẩu tạm được cấp và hiển thị một lần sau khi tạo. Người nhận phải đổi mật khẩu khi đăng nhập.' ?></p>
<div class="modal-form-footer d-flex gap-2"><button class="btn btn-primary" type="submit"><?= $editing ? 'Lưu tài khoản' : 'Tạo tài khoản' ?></button><?php if (! empty($modal)): ?><button class="btn" type="button" data-bs-dismiss="modal">Đóng</button><?php else: ?><a class="btn" href="<?= site_url('admin/users') ?>">Quay lại</a><?php endif ?></div>
</form>
