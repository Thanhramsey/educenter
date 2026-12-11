<?php

namespace App\Services;

use App\Policies\TrainingAccess;
use DomainException;

class ScheduleService
{
    public function replace(int $class, array $input, int $actor): void
    {
        if (! array_key_exists('weekdays', $input) && ! array_key_exists('schedule_present', $input)) { return; }
        $db = db_connect();
        $c = $db->table('classes')->where('id', $class)->get()->getRowArray();
        $days = $input['weekdays'] ?? [];
        if (! is_array($days) || count($days) > 7) { throw new DomainException('Ngày trong tuần không hợp lệ.'); }
        $days = array_unique(array_map(fn ($d) => PackageService::integer($d, 1, 7), $days)); sort($days);
        $old = $db->table('class_schedules')->where('class_id', $class)->where('effective_to', null)->orderBy('weekday')->get()->getResultArray();
        if (! $days && ! $old) { return; }
        $start = $input['starts_time'] ?? ''; $end = $input['ends_time'] ?? '';
        if ($days && (! is_string($start) || ! is_string($end) || ! preg_match('/^([01]\d|2[0-3]):[0-5]\d$/D', $start)
            || ! preg_match('/^([01]\d|2[0-3]):[0-5]\d$/D', $end) || $end <= $start)) { throw new DomainException('Giờ kết thúc phải sau giờ bắt đầu trong cùng ngày.'); }
        $from = PackageService::day($input['schedule_from'] ?? $c['starts_on']);
        if ($from < $c['starts_on'] || ($c['ends_on'] && $from > $c['ends_on'])) { throw new DomainException('Ngày áp dụng lịch phải nằm trong thời gian hoạt động của ca.'); }
        if (array_map('intval', array_column($old, 'weekday')) === $days && (! $days || (substr($old[0]['starts_time'], 0, 5) === $start && substr($old[0]['ends_time'], 0, 5) === $end))) { return; }
        foreach ($old as $o) { if ($from < $o['effective_from']) { throw new DomainException('Ngày áp dụng không được trước phiên bản lịch hiện tại.'); } }
        if ($old && $from < date('Y-m-d')) { throw new DomainException('Sửa lịch chỉ áp dụng từ hôm nay trở đi; các buổi đã tạo giữ nguyên.'); }
        foreach ($days as $day) { $this->teacherConflict($class, $day, $start, $end, $from, $c['ends_on']); }
        $db->table('class_schedules')->where('class_id', $class)->where('effective_to', null)->update(['effective_to' => $from]);
        foreach ($days as $day) {
            $db->table('class_schedules')->insert(['class_id' => $class, 'weekday' => $day, 'starts_time' => $start, 'ends_time' => $end,
                'effective_from' => $from, 'created_at' => gmdate('Y-m-d H:i:s'), 'created_by' => $actor]);
        }
        foreach ($db->table('enrollments')->where('class_id', $class)->groupStart()->where('ends_on', null)->orWhere('ends_on >', $from)->groupEnd()->get()->getResultArray() as $e) {
            $this->checkStudentSlots((int) $e['student_id'], [], max($from, $e['starts_on']));
        }
        (new AuditService())->record($actor, 'classes.schedule_changed', 'classes', $class, $old, ['weekdays' => $days, 'start' => $start, 'end' => $end, 'from' => $from]);
    }

    private function teacherConflict(int $class, int $weekday, string $start, string $end, string $from, ?string $until): void
    {
        $rows = db_connect()->query('SELECT s.*,c.ends_on,t.starts_on AS teacher_from,t.ends_on AS teacher_to, own.starts_on AS own_from,own.ends_on AS own_to
            FROM class_schedules s JOIN classes c ON c.id=s.class_id JOIN class_teachers t ON t.class_id=s.class_id
            JOIN class_teachers own ON own.user_id=t.user_id AND own.class_id=?
            WHERE s.class_id<>? AND c.deleted_at IS NULL AND c.status=\'active\' AND s.weekday=? AND s.starts_time<? AND s.ends_time>?', [$class, $class, $weekday, $end, $start])->getResultArray();
        foreach ($rows as $r) {
            $a = max($from, $r['effective_from'], $r['teacher_from'], $r['own_from']);
            $b = min($until ? date('Y-m-d', strtotime($until . ' +1 day')) : '9999-12-31', $r['effective_to'] ?? '9999-12-31', $r['teacher_to'] ?? '9999-12-31', $r['own_to'] ?? '9999-12-31', $r['ends_on'] ? date('Y-m-d', strtotime($r['ends_on'] . ' +1 day')) : '9999-12-31');
            if ($this->occurs($a, $b, $weekday)) { throw new DomainException('Giáo viên có ca khác trùng ngày và giờ. Chọn giờ khác hoặc đổi phân công giáo viên.'); }
        }
    }

    private function occurs(string $from, string $until, int $weekday): bool
    {
        $d = new \DateTimeImmutable($from);
        $first = $d->modify('+' . (($weekday - (int) $d->format('N') + 7) % 7) . ' days')->format('Y-m-d');
        return $first < $until;
    }

    public function checkTeacher(int $class): void
    {
        $c = db_connect()->table('classes')->where('id', $class)->get()->getRowArray();
        foreach (db_connect()->table('class_schedules')->where('class_id', $class)->where('effective_to', null)->get()->getResultArray() as $s) {
            $this->teacherConflict($class, (int) $s['weekday'], $s['starts_time'], $s['ends_time'], $s['effective_from'], $c['ends_on']);
        }
    }

    public function occurrence(int $class, string $day): array
    {
        PackageService::day($day); $db = db_connect();
        if((new LearningOperationsService())->holiday($class,$day))throw new DomainException('Ca học trùng ngày nghỉ đã công bố.');
        $c = $db->table('classes')->where(['id' => $class, 'deleted_at' => null, 'status' => 'active'])->get()->getRowArray();
        if (! $c || $day < $c['starts_on'] || ($c['ends_on'] && $day > $c['ends_on'])) { throw new DomainException('Ca không hoạt động vào ngày đã chọn.'); }
        $session = $db->table('teaching_sessions')->where(['class_id' => $class, 'session_date' => $day])->get()->getRowArray();
        if ($session) {
            if ($session['status'] === 'cancelled') { throw new DomainException('Buổi học ngày này đã hủy. Hãy chọn ca/ngày khác.'); }
            return $session;
        }
        $s = $db->table('class_schedules')->where(['class_id' => $class, 'weekday' => (int) date('N', strtotime($day))])->where('effective_from <=', $day)
            ->groupStart()->where('effective_to', null)->orWhere('effective_to >', $day)->groupEnd()->get()->getRowArray();
        if (! $s) { throw new DomainException('Ca không học vào thứ/ngày đã chọn.'); }
        $zone = new \DateTimeZone('Asia/Ho_Chi_Minh'); $utc = new \DateTimeZone('UTC');
        return ['starts_at' => (new \DateTimeImmutable($day . ' ' . $s['starts_time'], $zone))->setTimezone($utc)->format('Y-m-d H:i:s'),
            'ends_at' => (new \DateTimeImmutable($day . ' ' . $s['ends_time'], $zone))->setTimezone($utc)->format('Y-m-d H:i:s')];
    }

    public function available(string $day): array
    {
        PackageService::day($day);
        $rows = db_connect()->query('SELECT c.id,c.code,c.name,c.subject_name,c.capacity,s.starts_time,s.ends_time,t.starts_at,t.ends_at,
            (SELECT COUNT(DISTINCT e.student_id) FROM enrollments e JOIN students p ON p.id=e.student_id
             WHERE e.class_id=c.id AND e.starts_on<=? AND (e.ends_on IS NULL OR e.ends_on>?) AND p.deleted_at IS NULL) AS occupied
            FROM classes c LEFT JOIN class_schedules s ON s.class_id=c.id AND s.weekday=? AND s.effective_from<=? AND (s.effective_to IS NULL OR s.effective_to>?)
            LEFT JOIN teaching_sessions t ON t.class_id=c.id AND t.session_date=?
            WHERE c.deleted_at IS NULL AND c.status=\'active\' AND c.starts_on<=? AND (c.ends_on IS NULL OR c.ends_on>=?)
            AND (s.id IS NOT NULL OR t.id IS NOT NULL) AND (t.id IS NULL OR t.status<>\'cancelled\')',
            [$day, $day, (int) date('N', strtotime($day)), $day, $day, $day, $day, $day])->getResultArray();
        $rows=array_values(array_filter($rows,fn($r)=>!(new LearningOperationsService())->holiday((int)$r['id'],$day)));
        foreach ($rows as &$r) {
            $existing=db_connect()->table('teaching_sessions')->select('id')->where(['class_id'=>$r['id'],'session_date'=>$day])->get()->getRowArray();
            $r['occupied']=count((new AttendanceService())->roster(['id'=>$existing['id']??null,'class_id'=>$r['id'],'session_date'=>$day]));
            $r['starts_time'] = $r['starts_at'] ? (new \DateTimeImmutable($r['starts_at'], new \DateTimeZone('UTC')))->setTimezone(new \DateTimeZone('Asia/Ho_Chi_Minh'))->format('H:i') : substr($r['starts_time'], 0, 5);
            $r['ends_time'] = $r['ends_at'] ? (new \DateTimeImmutable($r['ends_at'], new \DateTimeZone('UTC')))->setTimezone(new \DateTimeZone('Asia/Ho_Chi_Minh'))->format('H:i') : substr($r['ends_time'], 0, 5);
            $r['remaining'] = $r['capacity'] === null ? null : max(0, (int) $r['capacity'] - (int) $r['occupied']);
            $r['started'] = $day . ' ' . $r['starts_time'] <= (new \DateTimeImmutable('now', new \DateTimeZone('Asia/Ho_Chi_Minh')))->format('Y-m-d H:i');
            unset($r['starts_at'], $r['ends_at']);
        } unset($r);
        usort($rows, fn ($a, $b) => $a['starts_time'] <=> $b['starts_time'] ?: (int) $a['id'] <=> (int) $b['id']);
        return $rows;
    }

    public function checkStudentSlots(int $student, array $classes, string $from, ?string $until = null): void
    {
        $db = db_connect();
        $existing = $db->table('enrollments')->where('student_id', $student)->groupStart()->where('ends_on', null)->orWhere('ends_on >', $from)->groupEnd()->get()->getResultArray();
        $ids = array_values(array_unique([...$classes, ...array_map('intval', array_column($existing, 'class_id'))]));
        if (! $ids) { return; }
        $rows = $db->table('class_schedules s')->select('s.*,c.starts_on AS class_start,c.ends_on AS class_end')->join('classes c', 'c.id=s.class_id')->whereIn('s.class_id', $ids)
            ->where('c.deleted_at', null)->where('c.status', 'active')->groupStart()->where('s.effective_to', null)->orWhere('s.effective_to >', $from)->groupEnd()->get()->getResultArray();
        $ranges = [];
        foreach ($rows as $s) {
            $periods = array_values(array_filter($existing, fn ($e) => (int) $e['class_id'] === (int) $s['class_id']));
            if (in_array((int) $s['class_id'], $classes, true)) { $periods[] = ['starts_on' => $from, 'ends_on' => $until]; }
            foreach ($periods as $e) {
                $start = max($from, $e['starts_on'], $s['effective_from'], $s['class_start']);
                $end = min($e['ends_on'] ?? '9999-12-31', $s['effective_to'] ?? '9999-12-31', $s['class_end'] ? date('Y-m-d', strtotime($s['class_end'] . ' +1 day')) : '9999-12-31');
                if ($start < $end) { $ranges[] = $s + ['range_start' => $start, 'range_end' => $end]; }
            }
        }
        foreach ($ranges as $i => $a) {
            foreach (array_slice($ranges, $i + 1) as $b) {
                if ($a['class_id'] === $b['class_id'] || $a['weekday'] !== $b['weekday'] || $a['starts_time'] >= $b['ends_time'] || $a['ends_time'] <= $b['starts_time']) { continue; }
                $start = max($a['range_start'], $b['range_start']);
                $end = min($a['range_end'], $b['range_end']);
                if ($this->occurs($start, $end, (int) $a['weekday'])) { throw new DomainException('Các ca đã chọn bị trùng giờ với nhau hoặc với ca học sinh đã đăng ký.'); }
            }
        }
    }

    public function open(int $class, string $day, int $actor): int
    {
        return (new PackageService())->transaction($actor, function () use ($class, $day, $actor) {
            PackageService::day($day); $db = db_connect();
            if((new LearningOperationsService())->holiday($class,$day))throw new DomainException('Không thể mở buổi trong ngày nghỉ của trung tâm/ca.');
            $c = $db->query('SELECT * FROM classes WHERE id=? AND deleted_at IS NULL FOR UPDATE', [$class])->getRowArray();
            if (! $c || $c['status'] !== 'active' || $day < $c['starts_on'] || ($c['ends_on'] && $day > $c['ends_on'])) { throw new DomainException('Ca không hoạt động vào ngày này.'); }
            $existing = $db->table('teaching_sessions')->where(['class_id' => $class, 'session_date' => $day])->get()->getRowArray();
            if ($existing) { return (int) $existing['id']; }
            $s = $db->table('class_schedules')->where(['class_id' => $class, 'weekday' => (int) date('N', strtotime($day))])->where('effective_from <=', $day)
                ->groupStart()->where('effective_to', null)->orWhere('effective_to >', $day)->groupEnd()->get()->getRowArray();
            if (! $s) { throw new DomainException('Không có lịch ca vào ngày đã chọn. Hãy cấu hình thứ và giờ trong Sửa ca học.'); }
            $zone = new \DateTimeZone('Asia/Ho_Chi_Minh'); $utc = new \DateTimeZone('UTC');
            $start = (new \DateTimeImmutable($day . ' ' . $s['starts_time'], $zone))->setTimezone($utc)->format('Y-m-d H:i:s');
            $end = (new \DateTimeImmutable($day . ' ' . $s['ends_time'], $zone))->setTimezone($utc)->format('Y-m-d H:i:s');
            $conflict = $db->query('SELECT t.id FROM teaching_sessions t
                JOIN class_teachers a ON a.class_id=t.class_id JOIN class_teachers b ON b.user_id=a.user_id AND b.class_id=?
                WHERE t.status<>\'cancelled\' AND t.starts_at<? AND t.ends_at>?
                AND a.starts_on<=t.session_date AND (a.ends_on IS NULL OR a.ends_on>t.session_date)
                AND b.starts_on<=? AND (b.ends_on IS NULL OR b.ends_on>?) LIMIT 1', [$class, $end, $start, $day, $day])->getRowArray();
            if ($conflict) { throw new DomainException('Giáo viên bị trùng giờ với buổi đã mở. Kiểm tra lịch thực tế trước khi mở buổi mới.'); }
            $conflict = $db->query('SELECT t.id FROM teaching_sessions t JOIN enrollments a ON a.class_id=t.class_id
                JOIN enrollments b ON b.student_id=a.student_id AND b.class_id=?
                WHERE t.status<>\'cancelled\' AND t.starts_at<? AND t.ends_at>?
                AND a.starts_on<=t.session_date AND (a.ends_on IS NULL OR a.ends_on>t.session_date)
                AND b.starts_on<=? AND (b.ends_on IS NULL OR b.ends_on>?) LIMIT 1', [$class, $end, $start, $day, $day])->getRowArray();
            if ($conflict) { throw new DomainException('Học sinh bị trùng giờ với buổi đã mở. Kiểm tra lịch thực tế trước khi mở buổi mới.'); }
            $db->table('teaching_sessions')->insert(['class_id' => $class, 'session_date' => $day, 'starts_at' => $start, 'ends_at' => $end, 'created_at' => gmdate('Y-m-d H:i:s'), 'created_by' => $actor]);
            $id = (int) $db->insertID();
            (new AuditService())->record($actor, 'sessions.created', 'teaching_sessions', $id, null, ['class_id' => $class, 'day' => $day, 'starts_at' => $start]);
            return $id;
        });
    }
}
