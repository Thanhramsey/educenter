<?php

namespace Config;

class AuthGroups extends \CodeIgniter\Shield\Config\AuthGroups
{
    public string $defaultGroup = 'parent';
    public array $groups = [
        'owner' => ['title' => 'Chủ trung tâm', 'description' => 'Quản lý trung tâm'],
        'teacher' => ['title' => 'Giáo viên', 'description' => 'Lớp và lịch được giao'],
        'parent' => ['title' => 'Phụ huynh', 'description' => 'Thông tin con được liên kết'],
    ];
    public array $permissions = [
        'feedback.manage'=>'Nhận xét học tập',
        'reminders.manage'=>'Nhắc học phí',
        'backups.manage'=>'Sao lưu và khôi phục',
        'students.view' => 'Xem học sinh theo phạm vi',
        'students.manage' => 'Quản lý học sinh',
        'guardians.manage' => 'Quản lý phụ huynh và liên kết',
        'classes.view' => 'Xem lớp theo phạm vi',
        'classes.manage' => 'Quản lý lớp và ghi danh',
        'dashboard.view' => 'Tổng quan trung tâm',
        'settings.manage' => 'Cấu hình trung tâm',
        'users.manage' => 'Quản lý tài khoản và vai trò',
        'audit.view' => 'Xem nhật ký',
        'trash.view' => 'Xem đã xóa',
        'records.delete' => 'Xóa mềm',
        'records.restore' => 'Khôi phục',
        'teacher.dashboard' => 'Trang giáo viên',
        'portal.student.view' => 'Trang phụ huynh',
        'finance.view' => 'Xem thu chi và công nợ',
        'finance.receivables.manage' => 'Quản lý khoản phải thu',
        'finance.payments.post' => 'Ghi nhận thu tiền',
        'finance.refunds.post' => 'Ghi nhận hoàn tiền',
    ];
    public array $matrix = [
        'owner' => ['feedback.manage','reminders.manage','backups.manage','dashboard.view', 'settings.manage', 'users.manage', 'audit.view', 'trash.view', 'records.delete', 'records.restore', 'students.view', 'students.manage', 'guardians.manage', 'classes.view', 'classes.manage', 'finance.view', 'finance.receivables.manage', 'finance.payments.post', 'finance.refunds.post'],
        'teacher' => ['feedback.manage','teacher.dashboard', 'students.view', 'classes.view'],
        'parent' => ['portal.student.view'],
    ];
}
