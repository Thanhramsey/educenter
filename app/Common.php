<?php

/**
 * The goal of this file is to allow developers a location
 * where they can overwrite core procedural functions and
 * replace them with their own. This file is loaded during
 * the bootstrap process and is called during the framework's
 * execution.
 *
 * This can be looked at as a `master helper` file that is
 * loaded early on, and may also contain additional functions
 * that you'd like to use throughout your entire application
 *
 * @see: https://codeigniter.com/user_guide/extending/common.html
 */

function ec_icon(string $name): string
{
    $allowed = ['home', 'settings', 'users', 'trash', 'list-details', 'user', 'school'];
    if (in_array($name, $allowed, true)) { return file_get_contents(FCPATH . 'assets/vendor/icons/' . $name . '.svg'); }
    $paths = [
        'calendar-time' => '<path d="M8 2v4m8-4v4M3 10h18M11 21H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v5"/><circle cx="17" cy="17" r="5"/><path d="M17 14v3l2 1"/>',
        'package' => '<path d="m12 3 9 5v8l-9 5-9-5V8l9-5zm0 10 9-5M12 13 3 8m9 5v8M7.5 5.5l9 5"/>',
        'clipboard-check' => '<rect x="8" y="3" width="8" height="4" rx="1"/><path d="M8 5H6a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2m-8 9 3 3 5-6"/>',
        'calendar-off' => '<path d="M8 2v4m8-4v4M3 10h7m4 0h7M3 3l18 18M6 4H5a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2h14m2-4V6a2 2 0 0 0-2-2h-9"/>',
        'message-star' => '<path d="M8 20 4 22V6a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H8z"/><path d="m13 7 1.5 3 3.5.5-2.5 2.4.6 3.4L13 14.7l-3.1 1.6.6-3.4L8 10.5l3.5-.5L13 7z"/>',
        'calendar-question' => '<path d="M8 2v4m8-4v4M3 10h18M11 21H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v5m-7 5a3 3 0 1 1 4 2.8V20m0 3h.01"/>',
        'bell-ringing' => '<path d="M9 18h6m-5 3h4M5 17h14l-2-3V9a5 5 0 0 0-10 0v5l-2 3zM3 8a9 9 0 0 1 2-4m16 4a9 9 0 0 0-2-4"/>',
        'user-heart' => '<circle cx="9" cy="7" r="4"/><path d="M3 21v-3a4 4 0 0 1 4-4h3m6.5 7L13 17.5a2.5 2.5 0 0 1 3.5-3.5 2.5 2.5 0 0 1 3.5 3.5L16.5 21z"/>',
        'device-mobile-heart' => '<rect x="5" y="2" width="14" height="20" rx="3"/><path d="M10 5h4m-3 14h2m-1-4-3-3a2.1 2.1 0 0 1 3-3 2.1 2.1 0 0 1 3 3l-3 3z"/>',
        'history' => '<path d="M3 11a9 9 0 1 1 2.6 7M3 4v7h7m2-4v5l3 2"/>',
        'database-backup' => '<ellipse cx="10" cy="5" rx="7" ry="3"/><path d="M3 5v13c0 1.7 3.1 3 7 3m7-16v5M3 11c0 1.7 3.1 3 7 3m11 0v4h-4m4-1a4 4 0 1 0-1 4"/>',
        'user-circle' => '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="9" r="3"/><path d="M6 18a6 6 0 0 1 12 0"/>',
        'check' => '<path d="M5 12l5 5L20 7"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'calendar-x' => '<rect x="3" y="4" width="18" height="17" rx="2"/><path d="M16 2v4M8 2v4M3 10h18m-10 3 5 5m0-5-5 5"/>',
        'x' => '<path d="m6 6 12 12M18 6 6 18"/>',
        'search' => '<circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/>',
        'list-check' => '<path d="M9 6h11M9 12h11M9 18h11M4 6l1 1 2-2M4 12l1 1 2-2M4 18l1 1 2-2"/>',
        'device-floppy' => '<path d="M5 3h12l4 4v14H3V3h2zm2 0v6h10V3M7 21v-8h10v8"/>',
        'currency-dollar' => '<path d="M12 2v20m5-16H9a3 3 0 0 0 0 6h6a3 3 0 0 1 0 6H6"/>',
        'file-invoice' => '<path d="M14 2H6a2 2 0 0 0-2 2v16l3-2 3 2 3-2 3 2 3-2V8zM14 2v6h6M8 13h8m-8 3h5"/>',
        'receipt' => '<path d="M4 2v20l4-2 4 2 4-2 4 2V2l-4 2-4-2-4 2zM8 9h8m-8 4h8"/>',
        'report-money' => '<path d="M3 3v18h18M7 14l4-4 3 3 6-7m-3 0h3v3"/>',
        'cash-banknote' => '<rect x="2" y="5" width="20" height="14" rx="2"/><circle cx="12" cy="12" r="3"/><path d="M6 9h.01M18 15h.01"/>',
    ];
    return isset($paths[$name]) ? '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $paths[$name] . '</svg>' : '';
}

function ec_time(string $utc): string
{
    return (new \DateTimeImmutable($utc, new \DateTimeZone('UTC')))->setTimezone(new \DateTimeZone('Asia/Ho_Chi_Minh'))->format('d/m/Y H:i');
}

function ec_action(string $action): string
{
    $parts = explode('.', $action, 2);
    $names = ['students' => 'học sinh', 'guardians' => 'người giám hộ', 'classes' => 'ca học', 'enrollments' => 'ghi danh'];
    $verbs = ['created' => 'Thêm', 'updated' => 'Cập nhật', 'delete' => 'Xóa mềm', 'restore' => 'Khôi phục'];
    if (isset($names[$parts[0]], $verbs[$parts[1] ?? ''])) { return $verbs[$parts[1]] . ' ' . $names[$parts[0]]; }
    $training = ['students.guardian_linked' => 'Liên kết giám hộ', 'students.guardian_revoked' => 'Hủy liên kết giám hộ', 'guardians.account_linked' => 'Liên kết tài khoản phụ huynh', 'enrollments.withdrawn' => 'Ngừng ca của học sinh', 'classes.teacher_assigned' => 'Phân công giáo viên', 'classes.teacher_unassigned' => 'Kết thúc phân công giáo viên'];
    if (isset($training[$action])) { return $training[$action]; }
    if ($action === 'users.edit') { return 'Chỉnh sửa tài khoản'; }
    return ['account.login' => 'Đăng nhập', 'account.password_changed' => 'Đổi mật khẩu', 'settings.updated' => 'Cập nhật cấu hình', 'users.created' => 'Tạo tài khoản', 'users.role' => 'Đổi vai trò', 'users.lock' => 'Khóa tài khoản', 'users.unlock' => 'Mở khóa tài khoản', 'users.reset' => 'Cấp lại mật khẩu', 'users.delete' => 'Xóa mềm tài khoản', 'users.restore' => 'Khôi phục tài khoản'][$action] ?? $action;
}

function ec_day(?string $day): string
{
    return $day ? (new \DateTimeImmutable($day))->format('d/m/Y') : 'Chưa khai báo';
}

function ec_training_states(string $resource): array
{
    return $resource === 'classes' ? ['active' => 'Đang mở', 'paused' => 'Tạm ngừng', 'completed' => 'Đã đóng']
        : ['active' => 'Đang học', 'reserved' => 'Bảo lưu', 'withdrawn' => 'Nghỉ học'];
}

function ec_slot_label(array $class): string
{
    return $class['code'] . ' · ' . $class['name'] . ' · ' . ec_slot_schedule((int) $class['id']);
}

function ec_enrollment_period(array $e): string
{
    if ($e['ends_on'] && $e['ends_on'] <= $e['starts_on']) { return ec_day($e['starts_on']) . ' · Đã hủy lịch'; }
    if ($e['ends_on'] === date('Y-m-d', strtotime($e['starts_on'] . ' +1 day'))) { return ec_day($e['starts_on']) . ' · Chỉ ngày này'; }
    return ec_day($e['starts_on']) . ' → ' . ($e['ends_on'] ? ec_day(date('Y-m-d', strtotime($e['ends_on'] . ' -1 day'))) : 'Lặp hằng tuần');
}

function ec_slot_schedule(int $class): string
{
    $days = [1 => 'T2', 2 => 'T3', 3 => 'T4', 4 => 'T5', 5 => 'T6', 6 => 'T7', 7 => 'CN'];
    $rows = db_connect()->table('class_schedules')->where('class_id', $class)->where('effective_to', null)->orderBy('weekday')->get()->getResultArray();
    $groups = [];
    foreach ($rows as $s) { $groups[substr($s['starts_time'], 0, 5) . '–' . substr($s['ends_time'], 0, 5)][] = $days[$s['weekday']]; }
    $labels = [];
    foreach ($groups as $time => $weekdays) { $labels[] = (count($weekdays) === 7 ? 'Hằng ngày' : implode(', ', $weekdays)) . ' · ' . $time; }
    return $labels ? implode('; ', $labels) : 'Chưa xếp lịch';
}
