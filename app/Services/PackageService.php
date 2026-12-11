<?php

namespace App\Services;

use App\Policies\TrainingAccess;
use DomainException;

class PackageService
{
    public function transaction(int $actor, callable $work, bool $owner = true): mixed
    {
        if ($owner) { (new TrainingAccess())->requireOwner($actor); }
        $db = db_connect();
        $db->transException(true)->transBegin();
        try {
            // Keep the account lock order shared with TrainingService and UserService.
            $db->query('SELECT id FROM users ORDER BY id FOR UPDATE')->getResultArray();
            if ($owner) { (new TrainingAccess())->requireOwner($actor); }
            $result = $work();
            if (! $db->transStatus()) { throw new \RuntimeException('Không thể lưu dữ liệu.'); }
            $db->transCommit();
            return $result;
        } catch (\Throwable $e) {
            $db->transRollback(); $db->resetTransStatus(); throw $e;
        }
    }

    public static function integer(mixed $value, int $min, int $max): int
    {
        if ((! is_int($value) && ! is_string($value)) || ! preg_match('/^\d{1,12}$/D', (string) $value) || (int) $value < $min || (int) $value > $max) {
            throw new DomainException('Số nhập hoặc lựa chọn không hợp lệ.');
        }
        return (int) $value;
    }

    public static function day(mixed $day): string
    {
        if (! is_string($day) || ! service('validation', null, false)->check($day, 'required|valid_date[Y-m-d]')) {
            throw new DomainException('Ngày chưa hợp lệ.');
        }
        return $day;
    }

    public static function reason(mixed $reason): string
    {
        if (! is_string($reason) || trim($reason) === '' || mb_strlen($reason) > 1000) { throw new DomainException('Cần nhập lý do (tối đa 1.000 ký tự).'); }
        return trim($reason);
    }

    public function save(?int $id, array $input, int $actor): int
    {
        return $this->transaction($actor, function () use ($id, $input, $actor) {
            $name = $input['name'] ?? null;
            if (! is_string($name) || trim($name) === '' || mb_strlen($name) > 150) { throw new DomainException('Tên gói bắt buộc, tối đa 150 ký tự.'); }
            $data = ['name' => trim($name), 'price' => self::integer($input['price'] ?? null, 0, 999999999999),
                'total_sessions' => self::integer($input['total_sessions'] ?? null, 1, 10000),
                'excused_allowance' => self::integer($input['excused_allowance'] ?? null, 0, 10000),
                'unexcused_allowance' => self::integer($input['unexcused_allowance'] ?? null, 0, 10000),
                'warning_from_session' => self::integer($input['warning_from_session'] ?? 0, 0, 10000),
                'updated_at' => gmdate('Y-m-d H:i:s'), 'updated_by' => $actor];
            if ($data['warning_from_session'] > $data['total_sessions']) { throw new DomainException('Buổi cảnh báo không được vượt tổng số buổi của gói.'); }
            $db = db_connect(); $before = null;
            if ($id) {
                $before = $this->template($id, true);
                if ((int) $before['version'] !== self::integer($input['version'] ?? null, 1, PHP_INT_MAX)) { throw new DomainException('Gói đã thay đổi. Hãy tải lại.'); }
                $data['version'] = (int) $before['version'] + 1;
                $db->table('course_packages')->where('id', $id)->update($data);
            } else {
                $seq = $db->query("SELECT next_value FROM document_sequences WHERE `key`='KH' FOR UPDATE")->getRow('next_value');
                $db->table('document_sequences')->where('key', 'KH')->set('next_value', 'next_value+1', false)->update();
                $data += ['code' => 'KH' . str_pad((string) $seq, 6, '0', STR_PAD_LEFT), 'created_at' => gmdate('Y-m-d H:i:s'), 'created_by' => $actor];
                $db->table('course_packages')->insert($data); $id = (int) $db->insertID();
            }
            (new AuditService())->record($actor, $before ? 'packages.updated' : 'packages.created', 'course_packages', $id, $before, $data);
            return $id;
        });
    }

    public function template(int $id, bool $lock = false): array
    {
        $row = db_connect()->query('SELECT * FROM course_packages WHERE id=? AND deleted_at IS NULL' . ($lock ? ' FOR UPDATE' : ''), [$id])->getRowArray();
        if (! $row) { throw new DomainException('Gói không tồn tại hoặc đã xóa.'); }
        return $row;
    }

    public function lifecycle(int $id, string $action, int $version, string $reason, int $actor): void
    {
        $this->transaction($actor, function () use ($id, $action, $version, $reason, $actor) {
            $reason = self::reason($reason);
            $db = db_connect();
            $row = $db->query('SELECT * FROM course_packages WHERE id=? FOR UPDATE', [$id])->getRowArray();
            if (! $row || (int) $row['version'] !== $version || ! in_array($action, ['delete', 'restore'], true)
                || ($action === 'delete') === (bool) $row['deleted_at']) { throw new DomainException('Gói đã thay đổi. Hãy tải lại.'); }
            $data = ['deleted_at' => $action === 'delete' ? gmdate('Y-m-d H:i:s') : null, 'deleted_by' => $action === 'delete' ? $actor : null,
                'delete_reason' => $action === 'delete' ? $reason : null, 'version' => $version + 1, 'updated_by' => $actor, 'updated_at' => gmdate('Y-m-d H:i:s')];
            $db->table('course_packages')->where('id', $id)->update($data);
            (new AuditService())->record($actor, 'packages.' . $action, 'course_packages', $id, $row, $data, $reason);
        });
    }

    public function register(int $student, array $input, int $actor): int
    {
        return $this->transaction($actor, function () use ($student, $input, $actor) {
            $key = $input['request_key'] ?? '';
            if (! is_string($key) || ! preg_match('/^[a-f0-9]{32}$/D', $key)) { throw new DomainException('Phiên đăng ký không hợp lệ. Hãy mở lại biểu mẫu.'); }
            $db = db_connect();
            $old = $db->table('student_packages')->where('request_key', $key)->get()->getRowArray();
            if ($old) {
                if ((int) $old['student_id'] !== $student || (int) $old['created_by'] !== $actor) { throw new DomainException('Phiên đăng ký đã dùng.'); }
                return (int) $old['id'];
            }
            $s = $db->query('SELECT * FROM students WHERE id=? AND deleted_at IS NULL FOR UPDATE', [$student])->getRowArray();
            $start = self::day($input['starts_on'] ?? null);
            if (! $s || $s['status'] !== 'active' || $start < $s['started_on']) { throw new DomainException('Học sinh phải đang học; ngày áp dụng không trước ngày bắt đầu học.'); }
            $p = $this->template(self::integer($input['course_package_id'] ?? null, 1, PHP_INT_MAX), true);
            if (($input['approve_activation'] ?? '') !== '1') { throw new DomainException('Chủ trung tâm cần xác nhận cho phép sử dụng gói.'); }
            $data = array_intersect_key($p, array_flip(['name', 'price', 'total_sessions', 'excused_allowance', 'unexcused_allowance', 'warning_from_session']));
            $data += ['student_id' => $student, 'course_package_id' => $p['id'], 'starts_on' => $start,
                'activation_reason' => self::reason($input['activation_reason'] ?? null), 'request_key' => $key,
                'created_at' => gmdate('Y-m-d H:i:s'), 'created_by' => $actor];
            $db->table('student_packages')->insert($data); $id = (int) $db->insertID();
            // A paid package creates its receivable in the same transaction as the entitlement.
            // Older registrations are left untouched because their historic payments are unknown.
            if ((int) $data['price'] > 0) {
                $seq = $db->query("SELECT next_value FROM document_sequences WHERE `key`='PTT' FOR UPDATE")->getRow('next_value');
                if (! $seq) { throw new \RuntimeException('Thiếu bộ cấp số khoản phải thu.'); }
                $db->table('document_sequences')->where('key', 'PTT')->set('next_value', 'next_value+1', false)->update();
                $now = gmdate('Y-m-d H:i:s');
                $db->table('receivables')->insert(['student_id'=>$student,'document_no'=>'PTT'.str_pad((string)$seq,7,'0',STR_PAD_LEFT),
                    'generation_key'=>'student-package:'.$id,'due_on'=>$start,'state'=>'posted','snapshot'=>json_encode(['package_id'=>$id,'package_name'=>$data['name'],'price'=>(int)$data['price']],JSON_UNESCAPED_UNICODE),
                    'created_at'=>$now,'created_by'=>$actor,'posted_at'=>$now,'posted_by'=>$actor]);
                $receivable = (int) $db->insertID();
                $db->table('receivable_lines')->insert(['receivable_id'=>$receivable,'student_package_id'=>$id,'description'=>'Gói học · '.$data['name'],
                    'method'=>'package','quantity'=>1,'unit_price'=>$data['price'],'amount'=>$data['price'],'calculation_snapshot'=>json_encode(['student_package_id'=>$id],JSON_UNESCAPED_UNICODE),'created_at'=>$now]);
            }
            $classes = $input['class_ids'] ?? [];
            if (! is_array($classes) || count($classes) > 30) { throw new DomainException('Chọn tối đa 30 ca học.'); }
            $ids = array_unique(array_map(fn ($v) => self::integer($v, 1, PHP_INT_MAX), $classes));
            (new ScheduleService())->checkStudentSlots($student, $ids, $start);
            foreach ($ids as $class) {
                $existing = $db->table('enrollments')->where(['student_id' => $student, 'class_id' => $class, 'status' => 'active'])
                    ->where('starts_on <=', $start)->groupStart()->where('ends_on', null)->orWhere('ends_on >', $start)->groupEnd()->countAllResults();
                if (! $existing) { (new TrainingService())->enroll($student, $class, $start, null, $actor); }
            }
            (new AuditService())->record($actor, 'student_packages.activated', 'student_packages', $id, null, $data, $data['activation_reason']);
            return $id;
        });
    }

    public function balances(int $student): array
    {
        return db_connect()->query('SELECT p.*, p.total_sessions-COALESCE((SELECT SUM(e.delta) FROM package_entries e WHERE e.student_package_id=p.id),0) AS remaining,
            COALESCE((SELECT SUM(e.delta) FROM package_entries e WHERE e.student_package_id=p.id),0) AS used,
            (SELECT COUNT(*) FROM attendance_records a JOIN teaching_sessions t ON t.id=a.session_id WHERE a.student_package_id=p.id AND a.makeup_booking_id IS NULL AND a.status=\'excused\' AND t.status<>\'cancelled\') AS excused_used,
            (SELECT COUNT(*) FROM attendance_records a JOIN teaching_sessions t ON t.id=a.session_id WHERE a.student_package_id=p.id AND a.makeup_booking_id IS NULL AND a.status=\'unexcused\' AND t.status<>\'cancelled\') AS unexcused_used
            FROM student_packages p WHERE p.student_id=? ORDER BY p.id DESC', [$student])->getResultArray();
    }
}
