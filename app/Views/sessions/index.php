<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>
<section class="attendance-page">
<?php if(!empty($holidayNames)): ?><div class="alert alert-info">Lịch nghỉ: <?= esc(implode('; ',$holidayNames)) ?>. Các ca thuộc phạm vi nghỉ không mở điểm danh.</div><?php endif ?>
    <div class="attendance-filters card mb-3">
        <div class="card-body">
            <div class="attendance-filter-grid">
                <form method="get" action="<?= site_url('admin/sessions') ?>" class="attendance-date-form">
                    <div class="attendance-field"><label for="session-day" class="form-label">Ngày học</label><input id="session-day" name="day" type="date" required value="<?= esc($day, 'attr') ?>" class="form-control"></div>
                    <noscript><button class="btn btn-primary mt-2">Xem ngày</button></noscript>
                </form>
                <form method="get" action="<?= site_url('admin/sessions') ?>" class="attendance-class-form">
                    <input type="hidden" name="day" value="<?= esc($day, 'attr') ?>">
                    <div class="attendance-field"><label for="attendance-class" class="form-label">Ca học</label>
                        <select id="attendance-class" name="class_id" required class="form-select" data-searchable>
                            <option value="">Chọn ca học</option>
                            <?php foreach ($classes as $id => $c): $timeLabel = substr($c['starts_time'], 0, 5) . '–' . substr($c['ends_time'], 0, 5); $classLabel = $c['name']; if (! str_contains($classLabel, $timeLabel)) { $classLabel .= ' · ' . $timeLabel; } ?>
                                <option value="<?= (int) $id ?>" <?= (int) $selectedClassId === (int) $id ? 'selected' : '' ?>><?= esc($classLabel . ($c['session_status'] === 'cancelled' ? ' · Đã hủy' : (! empty($c['session_id']) ? ' · Đã mở' : ''))) ?></option>
                            <?php endforeach ?>
                        </select>
                    </div>
                    <noscript><button class="btn btn-primary">Xem lớp</button></noscript>
                </form>
            </div>
            <?php if (! $classes): ?><p class="attendance-empty-day mb-0">Ngày này chưa có ca theo lịch tuần.</p><?php endif ?>
        </div>
    </div>

    <?php if ($session): $total = count($rows); $attended = $counts['present'] + $counts['late']; $rate = $total ? (int) round($attended * 100 / $total) : 0; $selected = $classes[$selectedClassId]; ?>
    <div class="attendance-session card mb-3">
        <div class="attendance-session-heading">
            <div class="attendance-session-title"><span class="attendance-session-icon"><?= ec_icon('list-check') ?></span><div><h2><?= esc($selected['name']) ?></h2><p><?= esc(ec_day($day) . ' · ' . substr($selected['starts_time'], 0, 5) . '–' . substr($selected['ends_time'], 0, 5)) ?></p></div></div>
            <span class="badge <?= $session['status'] === 'cancelled' ? 'bg-warning text-dark' : (! empty($session['id']) ? 'bg-green-lt text-green' : 'bg-blue-lt text-blue') ?>"><?= $session['status'] === 'cancelled' ? 'Đã hủy' : (! empty($session['id']) ? 'Buổi đã mở' : 'Chưa lưu') ?></span>
        </div>
        <?php if ($session['status'] === 'cancelled'): ?><div class="card-body"><div class="alert alert-warning mb-0">Buổi đã hủy: <?= esc($session['cancel_reason']) ?>. Không tiêu hao gói hoặc hạn mức nghỉ.</div></div>
        <?php else: ?>
        <form method="post" action="<?= site_url('admin/sessions/attendance') ?>" data-attendance-form>
            <?= csrf_field() ?><input type="hidden" name="day" value="<?= esc($day, 'attr') ?>"><input type="hidden" name="class_id" value="<?= (int) $selectedClassId ?>"><input type="hidden" name="roster_count" value="<?= $total ?>">
            <div class="attendance-overview">
                <div class="attendance-count-main"><strong data-attendance-count="present"><?= $attended ?></strong><span> / <span data-attendance-count="total"><?= $total ?></span> có mặt</span><div class="attendance-progress"><span data-attendance-progress style="width:<?= $rate ?>%"></span></div></div>
                <div class="attendance-counts">
                    <div class="attendance-count-item"><span class="attendance-dot dot-present"></span><span>Có mặt</span><strong data-attendance-count="present"><?= $attended ?></strong></div>
                    <div class="attendance-count-item"><span class="attendance-dot dot-excused"></span><span>Vắng phép</span><strong data-attendance-count="excused"><?= $counts['excused'] ?></strong></div>
                    <div class="attendance-count-item"><span class="attendance-dot dot-unexcused"></span><span>Vắng KP</span><strong data-attendance-count="unexcused"><?= $counts['unexcused'] ?></strong></div>
                    <div class="attendance-count-item"><span class="attendance-dot dot-unmarked"></span><span>Chưa điểm danh</span><strong data-attendance-count="unmarked"><?= $counts['unmarked'] ?></strong></div>
                </div>
            </div>

            <div class="attendance-tools">
                <div class="attendance-search"><span><?= ec_icon('search') ?></span><input type="search" class="form-control" placeholder="Tìm học sinh trong lớp..." aria-label="Tìm học sinh" data-attendance-search></div>
                <div class="attendance-bulk" aria-label="Điểm danh nhanh">
                    <button type="button" class="btn btn-success" data-attendance-bulk="present"><?= ec_icon('check') ?><span>Cả lớp có mặt</span></button>
                    <button type="button" class="btn btn-outline-secondary" data-attendance-bulk="unmarked"><span>Bỏ chọn cả lớp</span></button>
                </div>
            </div>

            <div class="attendance-roster">
                <?php foreach ($rows as $r): $sid = (int) $r['id']; $availablePackages = array_values(array_filter($packages[$sid], fn ($p) => $p['starts_on'] <= $day && ($p['state']!=='transferred' || (!empty($r['attendance_id']) && (int)$p['id']===(int)$r['student_package_id'])) && (!empty($r['makeup_booking_id']) || !$p['closed_on'] || $day<$p['closed_on']) && (empty($r['makeup_booking_id']) || (int)$p['id']===(int)$r['student_package_id']))); $suggested = null; foreach ($availablePackages as $p) { if ((int) $p['remaining'] > 0) { $suggested = (int) $p['id']; break; } } $suggested ??= isset($availablePackages[0]) ? (int) $availablePackages[0]['id'] : null; $chosenPackage = old('rows.' . $sid . '.package_id', $r['student_package_id'] ?: $suggested); $savedState = in_array($r['status'], ['present', 'late', 'excused', 'unexcused'], true) ? $r['status'] : ''; $state = old('rows.' . $sid . '.status', $savedState); ?>
                    <article class="attendance-student" data-attendance-row data-saved="<?= $r['attendance_id'] ? '1' : '0' ?>" data-original-status="<?= esc($savedState, 'attr') ?>" data-original-package="<?= (int) ($r['student_package_id'] ?? 0) ?>" data-student-name="<?= esc(mb_strtolower($r['full_name']), 'attr') ?>">
                        <div class="attendance-student-info"><span class="attendance-avatar"><?= esc(mb_strtoupper(mb_substr($r['full_name'], 0, 1))) ?></span><div class="attendance-student-name"><strong><?= esc($r['full_name']) ?></strong><span><?= esc($r['code']) ?><?= !empty($r['makeup_booking_id'])?' · Học bù (không trừ thêm buổi)':'' ?></span><?php if($day<=date('Y-m-d') && auth()->user()->can('feedback.manage')): ?><a class="small d-inline-block mt-1" href="<?= site_url('admin/feedback/new?'.http_build_query(['student'=>$sid,'class'=>$session['class_id'],'session'=>$session['id']??'','day'=>$day])) ?>" data-modal-url data-modal-title="Nhận xét học tập">+ Nhận xét</a><?php endif ?></div><input type="hidden" name="rows[<?= $sid ?>][version]" value="<?= (int) $r['version'] ?>"></div>
                        <div class="attendance-choices" role="group" aria-label="Điểm danh <?= esc($r['full_name'], 'attr') ?>">
                            <input type="hidden" name="rows[<?= $sid ?>][status]" value="<?= esc($state, 'attr') ?>" data-attendance-status>
                            <?php foreach (['present' => ['Có mặt', 'success', 'check'], 'late' => ['Muộn', 'info', 'clock'], 'excused' => ['Vắng có phép', 'warning', 'calendar-x'], 'unexcused' => ['Vắng không phép', 'danger', 'x'] ] as $key => [$label, $color, $icon]): ?>
                                <button type="button" class="btn btn-sm <?= $state === $key ? 'btn-' . $color : 'btn-outline-' . $color ?>" data-attendance-choice="<?= $key ?>" aria-pressed="<?= $state === $key ? 'true' : 'false' ?>"><span class="attendance-choice-icon"><?= ec_icon($icon) ?></span><span><?= $label ?></span></button>
                            <?php endforeach ?>
                            <button type="button" class="attendance-clear" data-attendance-choice="unmarked" aria-pressed="<?= $state === '' ? 'true' : 'false' ?>" <?= $r['attendance_id'] ? '' : 'hidden' ?>>Đặt lại chưa điểm danh</button>
                        </div>
                        <div class="attendance-package">
                            <?php if (count($availablePackages) === 1): $p = $availablePackages[0]; ?>
                                <input type="hidden" name="rows[<?= $sid ?>][package_id]" value="<?= (int) $p['id'] ?>" data-package-input>
                                <span class="attendance-package-label"><?= esc($p['name']) ?></span><span class="attendance-package-balance">Còn <?= (int) $p['remaining'] ?>/<?= (int) $p['total_sessions'] ?> buổi</span>
                            <?php elseif (count($availablePackages) > 1): ?>
                                <label class="visually-hidden" for="credit-<?= $sid ?>">Gói của <?= esc($r['full_name']) ?></label>
                                <select id="credit-<?= $sid ?>" name="rows[<?= $sid ?>][package_id]" class="form-select" data-package-input>
                                    <?php foreach ($availablePackages as $p): ?><option value="<?= (int) $p['id'] ?>" <?= (string) $chosenPackage === (string) $p['id'] ? 'selected' : '' ?>><?= esc($p['name'] . ' · Còn ' . $p['remaining'] . '/' . $p['total_sessions']) ?></option><?php endforeach ?>
                                </select>
                            <?php else: ?><span class="attendance-no-package">Chưa có gói áp dụng</span><?php endif ?>
                            <span class="attendance-charged"><?= (int) $r['charged'] ?> buổi đã trừ</span>
                        </div>
                    </article>
                <?php endforeach ?>
                <?php if (! $rows): ?><div class="attendance-empty-roster"><span><?= ec_icon('users') ?></span><strong>Chưa có học sinh trong ca này</strong><p>Hãy xếp học sinh vào ca trước khi điểm danh.</p></div><?php endif ?>
                <div class="attendance-no-results" data-attendance-no-results hidden>Không tìm thấy học sinh phù hợp.</div>
            </div>

            <?php if ($total): ?><div class="attendance-savebar">
                <?php if ($owner || ! empty($session['id'])): ?>
                    <div class="attendance-save-reason" data-attendance-reason-wrap hidden><label for="attendance-reason" class="form-label">Lý do sửa điểm danh</label><input id="attendance-reason" name="reason" class="form-control" maxlength="1000" value="<?= esc(old('reason', ''), 'attr') ?>"></div>
                    <div class="attendance-save-actions"><span class="attendance-save-hint">Lần đầu lưu sẽ tự mở buổi học.</span><button type="submit" class="btn btn-primary"><?= ec_icon('device-floppy') ?><span>Lưu điểm danh</span></button></div>
                <?php else: ?><div class="alert alert-info mb-0">Chủ trung tâm sẽ mở buổi khi lưu điểm danh lần đầu.</div><?php endif ?>
            </div><?php endif ?>
            <p class="attendance-policy-note">Vắng trong hạn mức được miễn. Khi vượt một hạn mức, lần vắng vượt và các lần vắng sau đều trừ buổi.</p>
        </form>
        <?php if ($owner && ! empty($session['id'])): ?><details class="attendance-cancel"><summary>Hủy buổi do trung tâm</summary><form method="post" action="<?= site_url('admin/sessions/' . $session['id']) ?>" class="mt-3" data-confirm="Hủy buổi và hoàn lại các buổi đã trừ? Hệ thống sẽ tính lại hạn mức nghỉ các buổi sau."><?= csrf_field() ?><input type="hidden" name="action" value="cancel"><input type="hidden" name="version" value="<?= (int) $session['version'] ?>"><label for="cancel-reason" class="form-label">Lý do hủy</label><input id="cancel-reason" name="reason" required maxlength="1000" class="form-control mb-2"><button class="btn btn-outline-danger">Hủy buổi & Hoàn số buổi</button></form></details><?php endif ?>
        <?php endif ?>
    </div>
    <?php endif ?>
</section>
<?= $this->endSection() ?>
