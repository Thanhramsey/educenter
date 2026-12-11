<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>
<?= $this->include('components/credential') ?>
<div class="list-toolbar d-flex justify-content-between align-items-center gap-2 flex-wrap mb-3">
    <p class="text-secondary mb-0"><?= (int) $count ?> tài khoản</p>
    <div class="d-flex gap-2 flex-wrap">
    <?php if (! $trash): ?>
        <a class="btn btn-primary" href="<?= site_url('admin/users/new') ?>" data-modal-url data-modal-title="Thêm tài khoản">+ Thêm tài khoản</a>
        <a class="btn btn-outline-secondary" href="<?= site_url('admin/trash?resource=accounts') ?>">Khôi phục</a>
    <?php else: ?>
        <a class="btn" href="<?= site_url('admin/users') ?>">← Quay lại danh sách</a>
    <?php endif ?>
    </div>
</div>
<div class="card">
<div class="card-header"><h2 class="card-title"><?= $trash ? 'Tài khoản đã xóa mềm' : 'Danh sách tài khoản' ?></h2></div>
<?php if ($trash): ?><div class="card-body border-bottom text-secondary">Khôi phục giữ nguyên tài khoản và lịch sử. Tài khoản vẫn bị khóa cho tới khi chủ chọn Mở khóa.</div><?php endif ?>
<div class="table-responsive"><table class="table table-vcenter card-table" data-datatable>
<thead><tr><th>Tài khoản</th><th>Vai trò</th><th>Trạng thái</th><th class="text-end">Thao tác</th></tr></thead>
<tbody>
<?php foreach ($rows as $row): ?>
<tr>
<td><div class="fw-medium"><?= esc($row['display_name'] ?? $row['username']) ?></div><div class="text-secondary small"><?= esc($row['username']) ?></div><?php if ($trash): ?><div class="small text-secondary">Lý do: <?= esc($row['delete_reason']) ?></div><?php endif ?></td>
<td><?= esc(config('AuthGroups')->groups[$row['role']]['title'] ?? 'Chưa gán') ?></td>
<td><span class="badge <?= $trash || $row['status'] === 'banned' ? 'bg-red-lt' : 'bg-green-lt' ?>"><?= $trash ? 'Đã xóa mềm' : ($row['status'] === 'banned' ? 'Đã khóa' : 'Hoạt động') ?></span></td>
<td>
<div class="row-actions d-flex justify-content-end gap-2">
<?php if ($trash): ?>
<button type="button" class="btn btn-sm btn-outline-primary" data-record-operation="restore" data-record-url="<?= site_url('admin/users/' . (int) $row['id']) ?>" data-record-version="<?= (int) $row['version'] ?>" data-record-label="<?= esc($row['username'], 'attr') ?>">Khôi phục</button>
<?php else: ?>
<a class="btn btn-sm btn-outline-primary" href="<?= site_url('admin/users/' . (int) $row['id'] . '/edit') ?>" data-modal-url data-modal-title="Sửa tài khoản">Sửa</a>
<button type="button" class="btn btn-sm btn-outline-danger" data-record-operation="delete" data-record-url="<?= site_url('admin/users/' . (int) $row['id']) ?>" data-record-version="<?= (int) $row['version'] ?>" data-record-label="<?= esc($row['username'], 'attr') ?>">Xóa</button>
<details><summary class="btn btn-sm">Khác</summary>
<form method="post" action="<?= site_url('admin/users/' . (int) $row['id']) ?>" class="action-form mt-2" data-confirm="Cập nhật tài khoản và kết thúc các phiên đăng nhập cũ?">
<?= csrf_field() ?><input type="hidden" name="version" value="<?= (int) $row['version'] ?>">
<label class="form-label" for="action-<?= $row['id'] ?>">Thao tác tài khoản</label>
<select id="action-<?= $row['id'] ?>" name="action" class="form-select mb-2">
<option value="<?= $row['status'] === 'banned' ? 'unlock' : 'lock' ?>"><?= $row['status'] === 'banned' ? 'Mở khóa' : 'Khóa tài khoản' ?></option>
<option value="reset">Cấp lại mật khẩu tạm</option>
</select>
<label class="form-label" for="reason-<?= $row['id'] ?>">Lý do</label><input id="reason-<?= $row['id'] ?>" name="reason" class="form-control mb-2" required maxlength="1000">
<button class="btn btn-primary btn-sm" type="submit">Xác nhận</button>
</form></details>
<?php endif ?>
</div>
</td>
</tr>
<?php endforeach ?>
</tbody></table></div>
</div>
<?= $this->endSection() ?>
