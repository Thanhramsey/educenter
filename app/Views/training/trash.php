<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>
<div class="mb-3"><a class="btn" href="<?= site_url('admin/' . ($selected ?? 'students')) ?>">← Quay lại danh sách</a></div>
<p class="text-secondary">Khôi phục giữ nguyên mã và lịch sử; không tự mở lại ghi danh hoặc phân công đã kết thúc.</p>
<div class="card"><div class="table-responsive"><table class="table card-table">
<thead><tr><th>Loại hồ sơ</th><th>Tên / Mã</th><th>Thời gian / Lý do xóa</th><th class="text-end">Thao tác</th></tr></thead>
<tbody>
<?php foreach ($rows as $r): ?>
<tr><td><?= esc($r['resource_label']) ?></td><td><?= esc($r['full_name'] ?? $r['name']) ?><div class="small text-secondary"><?= esc($r['code'] ?? '#' . $r['id']) ?></div></td><td><?= esc(ec_time($r['deleted_at'])) ?><div class="text-break"><?= esc($r['delete_reason']) ?></div></td>
<td class="text-end"><button type="button" class="btn btn-sm btn-outline-primary" data-record-operation="restore" data-record-url="<?= site_url('admin/' . $r['resource'] . '/' . $r['id'] . '/action') ?>" data-record-version="<?= (int) $r['version'] ?>" data-record-label="<?= esc($r['full_name'] ?? $r['name'], 'attr') ?>">Khôi phục</button></td></tr>
<?php endforeach ?>
<?php if (! $rows): ?><tr><td colspan="4" class="text-center py-5 text-secondary">Chưa có hồ sơ đã xóa.</td></tr><?php endif ?>
</tbody></table></div></div>
<?= $this->endSection() ?>
