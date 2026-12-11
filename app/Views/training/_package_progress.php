<?php
$total=(int)$package['total_sessions'];$used=(int)$package['used'];$remaining=(int)$package['remaining'];
$progress=$total>0?max(0,min(100,(int)round($used*100/$total))):0;
$cp=(int)$package['excused_used'];$kp=(int)$package['unexcused_used'];
$cpMax=(int)$package['excused_allowance'];$kpMax=(int)$package['unexcused_allowance'];
$violated=$cp>$cpMax || $kp>$kpMax;
$atLimit=!$violated && (($cp>0 && $cp===$cpMax)||($kp>0 && $kp===$kpMax));
$closed=($package['state']??'active')!=='active';
if(($package['state']??'active')==='transferred')$remaining=0;
$nearEnd=!$closed && $remaining>0 && (int)$package['warning_from_session']>0 && $used>=(int)$package['warning_from_session'];
?>
<div class="student-row-package <?= $violated?'package-has-violation':'' ?> <?= $nearEnd?'package-near-end':'' ?> <?= $remaining<=0?'package-exhausted':'' ?>">
    <div class="student-row-package-name"><?= esc($package['name']) ?></div>
    <div class="student-row-package-counts"><span>Đã dùng <strong><?= $used ?></strong> / <?= $total ?></span><span>Còn <strong><?= max(0,$remaining) ?></strong></span></div>
    <div class="student-row-progress" role="progressbar" aria-label="Tiến độ gói <?= esc($package['name'],'attr') ?>" aria-valuenow="<?= $progress ?>" aria-valuemin="0" aria-valuemax="100"><span style="width:<?= $progress ?>%"></span></div>
    <div class="package-absence-counts"><span class="<?= $cp>$cpMax?'text-danger fw-bold':'' ?>">Nghỉ có phép: <?= $cp ?>/<?= $cpMax ?></span><span class="<?= $kp>$kpMax?'text-danger fw-bold':'' ?>">Không phép: <?= $kp ?>/<?= $kpMax ?></span></div>
    <div class="package-alerts" role="status">
    <?php if($violated): ?><span class="package-alert package-alert-danger" title="Đã vượt hạn mức nghỉ. Các lần vắng tiếp theo đều bị tính buổi theo quy tắc gói.">⚠ Vượt hạn mức nghỉ<?= $cp>$cpMax?' có phép':'' ?><?= $cp>$cpMax && $kp>$kpMax?' &':'' ?><?= $kp>$kpMax?' không phép':'' ?></span>
    <?php elseif($atLimit): ?><span class="package-alert package-alert-warning">Đã chạm hạn mức nghỉ</span><?php endif ?>
    <?php if(($package['state']??'active')==='transferred'): ?><span class="badge bg-secondary-lt">Đã chuyển gói · Giữ lịch sử buổi cũ</span><?php elseif($remaining<=0): ?><span class="package-alert package-alert-danger">Đã hết buổi · Cần đăng ký gói mới</span>
    <?php elseif($nearEnd): ?><span class="package-alert package-alert-warning package-alert-pulse">Sắp hết gói · Còn <?= $remaining ?> buổi</span><?php endif ?>
    </div>
</div>
