<form method="post" action="<?= site_url('admin/students/' . $student['id'] . '/packages') ?>" <?= $modal ? 'data-modal-form' : '' ?>>
<?= csrf_field() ?><input type="hidden" name="request_key" value="<?= bin2hex(random_bytes(16)) ?>"><div class="alert alert-danger d-none" data-modal-error role="alert" tabindex="-1"></div>
<p>Đăng ký cho <strong><?= esc($student['full_name']) ?></strong> · <?= esc($student['code']) ?></p>
<div class="alert alert-info">Đăng ký gói mới sẽ cấp thêm quyền học: số buổi, giá và hạn mức nghỉ. Nếu chỉ muốn bổ sung ca cho gói đang có, hãy dùng “Xếp ca”.</div>
<?= view('packages/_selection', ['packages' => $packages, 'classes' => $classes, 'required' => true]) ?>
<div class="mb-3"><label for="package-start" class="form-label">Áp dụng từ ngày *</label><input id="package-start" type="date" name="starts_on" required class="form-control" value="<?= esc(old('starts_on', date('Y-m-d')), 'attr') ?>" min="<?= esc($student['started_on'], 'attr') ?>"></div>
<div class="modal-form-footer d-flex gap-2"><button type="submit" class="btn btn-primary">Đăng ký gói học</button><?php if ($modal): ?><button type="button" class="btn" data-bs-dismiss="modal">Đóng</button><?php else: ?><a class="btn" href="<?= site_url('admin/students/' . $student['id']) ?>">Quay lại</a><?php endif ?></div></form>
