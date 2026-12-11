<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>
<div class="card"><div class="card-header"><form method="get" class="d-flex gap-2 w-100"><label for="q" class="visually-hidden">Tìm nhật ký</label><input id="q" name="q" class="form-control" placeholder="Thao tác, tên đăng nhập hoặc đối tượng" value="<?= esc($q, 'attr') ?>"><button class="btn" type="submit">Lọc</button></form></div>
<div class="table-responsive"><table class="table table-vcenter card-table"><thead><tr><th>Thời gian</th><th>Người thực hiện</th><th>Thao tác</th><th>Chi tiết</th></tr></thead><tbody>
<?php foreach ($rows as $row): ?><tr><td class="text-nowrap"><?= esc(ec_time($row['created_at'])) ?></td><td><?= esc($row['username'] ?? 'Khởi tạo hệ thống') ?></td><td><?= esc(ec_action($row['action'])) ?><div class="text-secondary small"><?= esc($row['target_type']) ?> #<?= (int) $row['target_id'] ?></div></td><td><?php if ($row['reason']): ?><div><?= esc($row['reason']) ?></div><?php endif ?><details><summary>Trước / Sau</summary><pre class="audit-json"><?= esc($row['before_data'] ?? '—') ?>
→ <?= esc($row['after_data'] ?? '—') ?></pre></details></td></tr><?php endforeach ?>
<?php if (! $rows): ?><tr><td colspan="4" class="text-center py-4 text-secondary">Không có nhật ký phù hợp.</td></tr><?php endif ?>
</tbody></table></div><div class="card-footer"><?= $pager ?></div></div>
<?= $this->endSection() ?>
