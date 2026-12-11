<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>
<form action="<?= site_url('admin/settings') ?>" method="post" enctype="multipart/form-data">
<?= csrf_field() ?><input type="hidden" name="version" value="<?= (int) $center['version'] ?>">
<div class="row g-4"><div class="col-lg-8"><div class="card mb-4"><div class="card-header"><h2 class="card-title">Thông tin trung tâm</h2></div><div class="card-body row g-3">
<?php foreach (['name' => 'Tên trung tâm', 'phone' => 'Số điện thoại', 'address' => 'Địa chỉ', 'contact' => 'Thông tin liên hệ'] as $key => $label): ?>
<div class="<?= $key === 'name' || $key === 'phone' ? 'col-md-6' : 'col-12' ?>"><label class="form-label" for="<?= $key ?>"><?= $label ?></label><input class="form-control" id="<?= $key ?>" name="<?= $key ?>" maxlength="<?= $key === 'name' ? 200 : ($key === 'phone' ? 20 : 1000) ?>" <?= $key === 'name' ? 'required' : '' ?> value="<?= esc(old($key, $center[$key] ?? ''), 'attr') ?>"></div>
<?php endforeach ?>
<div class="col-md-8"><label class="form-label" for="logo">Logo trung tâm</label><input type="file" class="form-control" id="logo" name="logo" accept="image/png,image/jpeg"><div class="form-hint">JPEG/PNG, tối đa 2 MB và 3000 × 3000 pixel.</div></div>
<div class="col-md-4"><label class="form-label" for="brand_color">Màu thương hiệu</label><input type="color" class="form-control form-control-color" id="brand_color" name="brand_color" value="<?= esc(old('brand_color', $center['brand_color']), 'attr') ?>"></div>
</div></div>
<div class="card"><div class="card-header"><h2 class="card-title">Ngân hàng và phiếu thu</h2></div><div class="card-body row g-3">
<div class="col-12"><label class="form-label" for="payment_qr">Ảnh QR chuyển tiền</label><input type="file" class="form-control" id="payment_qr" name="payment_qr" accept="image/png,image/jpeg"><div class="form-hint">PNG/JPEG, tối đa 2 MB và 3000 × 3000 pixel. Ảnh được dùng trên phiếu học phí gửi phụ huynh.</div><?php if(!empty($center['receipt_template']['qr_file_id'])): ?><img src="<?= site_url('admin/payment-qr') ?>" alt="QR chuyển tiền hiện tại" class="mt-3 border rounded" style="max-width:200px;max-height:240px;object-fit:contain"><label class="form-check mt-2"><input class="form-check-input" type="checkbox" name="remove_payment_qr" value="1"><span class="form-check-label">Gỡ ảnh QR hiện tại</span></label><?php endif ?></div>
<?php foreach (['bank_code' => 'Mã ngân hàng', 'bank_account' => 'Số tài khoản', 'bank_holder' => 'Chủ tài khoản'] as $key => $label): ?><div class="col-md-<?= $key === 'bank_holder' ? '12' : '6' ?>"><label class="form-label" for="<?= $key ?>"><?= $label ?></label><input class="form-control" id="<?= $key ?>" name="<?= $key ?>" maxlength="<?= $key === 'bank_code' ? 20 : ($key === 'bank_account' ? 40 : 150) ?>" value="<?= esc(old($key, $center[$key] ?? ''), 'attr') ?>"></div><?php endforeach ?>
<div class="col-12"><label for="receipt_footer" class="form-label">Lời nhắn cuối phiếu thu</label><textarea class="form-control" id="receipt_footer" name="receipt_footer" rows="3" maxlength="1000"><?= esc(old('receipt_footer', $center['receipt_template']['footer'] ?? '')) ?></textarea><div class="form-hint">Thông tin được lưu để sử dụng khi triển khai học phí và phiếu thu.</div></div>
</div></div></div>
<div class="col-lg-4"><div class="card"><div class="card-header"><h2 class="card-title">Mặc định nghiệp vụ</h2></div><div class="card-body">
<?php foreach (['due_day' => ['Ngày đến hạn hàng tháng', 1, 31], 'max_hold_days' => ['Số ngày bảo lưu tối đa', 0, 365], 'makeup_days' => ['Thời hạn học bù (ngày)', 0, 365]] as $key => [$label, $min, $max]): ?><div class="mb-3"><label class="form-label" for="<?= $key ?>"><?= $label ?></label><input type="number" class="form-control" name="<?= $key ?>" id="<?= $key ?>" required min="<?= $min ?>" max="<?= $max ?>" value="<?= esc(old($key, $center['defaults'][$key]), 'attr') ?>"></div><?php endforeach ?>
<p class="text-secondary small">Giá trị mặc định áp dụng cho nghiệp vụ mới khi phân hệ được triển khai. Gói đã bán giữ chính sách tại thời điểm mua.</p>
<button type="submit" class="btn btn-primary w-100">Lưu cấu hình</button></div></div></div></div>
</form>
<?= $this->endSection() ?>
