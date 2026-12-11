<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>
<p class="text-secondary">Khôi phục giữ nguyên mã và lịch sử. Việc khôi phục không tự mở lại ghi danh, phân công hay trạng thái đã kết thúc.</p>
<div class="d-flex flex-wrap gap-2 mb-3" role="group" aria-label="Lọc loại dữ liệu đã xóa">
<?php foreach ($labels as $key => $label): ?><a class="btn <?= $selected === $key ? 'btn-primary' : 'btn-outline-secondary' ?>" href="<?= site_url('admin/trash') . ($key === 'all' ? '' : '?resource=' . rawurlencode($key)) ?>" <?= $selected === $key ? 'aria-current="page"' : '' ?>><?= esc($label) ?></a><?php endforeach ?>
</div>
<div class="card"><div class="table-responsive"><table class="table card-table table-vcenter">
<thead><tr><th>Loại</th><th>Tên / Mã</th><th>Thời gian / Lý do xóa</th><th class="text-end">Thao tác</th></tr></thead>
<tbody>
<?php foreach ($rows as $row): ?>
<tr><td><?= esc($row['resource_label']) ?></td><td><?= esc($row['name']) ?><div class="small text-secondary"><?= esc($row['detail']) ?></div></td><td><?= esc(ec_time($row['deleted_at'])) ?><div class="text-break"><?= esc($row['delete_reason'] ?: 'Không có lý do') ?></div></td>
<td class="text-end"><button type="button" class="btn btn-sm btn-outline-primary" data-record-operation="restore" data-record-url="<?= esc($row['action_url'], 'attr') ?>" data-record-version="<?= (int) $row['version'] ?>" data-record-label="<?= esc($row['name'], 'attr') ?>">Khôi phục</button></td></tr>
<?php endforeach ?>
<?php if (! $rows): ?><tr><td colspan="4" class="text-center py-5 text-secondary">Không có mục nào trong danh sách đã xóa này.</td></tr><?php endif ?>
</tbody></table></div></div>
<?= $this->endSection() ?>
