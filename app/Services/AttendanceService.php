<?php

namespace App\Services;

use App\Policies\TrainingAccess;
use DomainException;

class AttendanceService
{
    public const STATES = ['present' => 'Có mặt', 'late' => 'Đi muộn', 'excused' => 'Vắng có phép', 'unexcused' => 'Vắng không phép', 'unmarked' => 'Chưa điểm danh'];

    public function session(int $id, int $actor): array
    {
        $s = db_connect()->table('teaching_sessions t')->select('t.*,c.name,c.code')->join('classes c', 'c.id=t.class_id')->where('t.id', $id)->get()->getRowArray();
        if (! $s || ! (new TrainingAccess())->classroom((int) $s['class_id'], $actor)) { throw new DomainException('Bạn không có quyền truy cập buổi học này.'); }
        return $s;
    }

    public function roster(array $session): array
    {
        return db_connect()->query("SELECT s.id,s.code,s.full_name,a.id attendance_id,a.status,COALESCE(m.student_package_id,a.student_package_id) student_package_id,a.charged,COALESCE(a.version,0) version,m.id makeup_booking_id FROM students s LEFT JOIN attendance_records a ON a.student_id=s.id AND a.session_id=? LEFT JOIN makeup_bookings m ON m.student_id=s.id AND m.target_session_id=? AND m.state IN ('scheduled','fulfilled') WHERE s.deleted_at IS NULL AND (EXISTS(SELECT 1 FROM enrollments e WHERE e.student_id=s.id AND e.class_id=? AND e.starts_on<=? AND (e.ends_on IS NULL OR e.ends_on>?)) OR m.id IS NOT NULL OR (a.id IS NOT NULL AND a.makeup_booking_id IS NULL)) AND NOT EXISTS(SELECT 1 FROM student_holds h WHERE h.student_id=s.id AND h.cancelled_at IS NULL AND h.starts_on<=? AND h.ends_on>=?) ORDER BY s.full_name,s.id",[$session['id'],$session['id'],$session['class_id'],$session['session_date'],$session['session_date'],$session['session_date'],$session['session_date']])->getResultArray();
    }

    public function save(int $session, array $input, int $actor): void
    {
        (new PackageService())->transaction($actor, function () use ($session, $input, $actor) {
            $s = $this->session($session, $actor); $db = db_connect();
            if((new LearningOperationsService())->holiday((int)$s['class_id'],$s['session_date']))throw new DomainException('Buổi học trùng ngày nghỉ trung tâm.');
            if ($s['status'] === 'cancelled' || $s['starts_at'] > gmdate('Y-m-d H:i:s')) { throw new DomainException('Chỉ điểm danh buổi đã bắt đầu và chưa hủy.'); }
            $rows = $input['rows'] ?? null;
            if (! is_array($rows) || count($rows) > 1000) { throw new DomainException('Danh sách điểm danh không hợp lệ.'); }
            if (isset($input['roster_count']) && PackageService::integer($input['roster_count'], 0, 1000) !== count($rows)) {
                throw new DomainException('Biểu mẫu bị thiếu dòng. Chưa lưu; cần tăng max_input_vars trên máy chủ rồi tải lại.');
            }
            $roster = array_column($this->roster($s), null, 'id'); $affected = [];
            $reason = is_string($input['reason'] ?? null) ? trim($input['reason']) : '';
            foreach ($rows as $student => $r) {
                $student = PackageService::integer($student, 1, PHP_INT_MAX);
                if (! isset($roster[$student]) || ! is_array($r)) { throw new DomainException('Học sinh không thuộc ca tại ngày học.'); }
                $before = $roster[$student]; $status = $r['status'] ?? '';
                if ($status === '' && ! $before['attendance_id']) { continue; }
                if ($status === '' && $before['attendance_id']) { $status = 'unmarked'; }
                if (! is_string($status) || ! isset(self::STATES[$status])) { throw new DomainException('Trạng thái điểm danh chưa hợp lệ.'); }
                $package = PackageService::integer($r['package_id'] ?? null, 1, PHP_INT_MAX);
                if ($before['status'] === $status && (int) $before['student_package_id'] === $package) { continue; }
                if ((int) $before['version'] !== PackageService::integer($r['version'] ?? null, 0, PHP_INT_MAX)) { throw new DomainException('Điểm danh đã thay đổi. Hãy tải lại trước khi lưu.'); }
                if ($before['attendance_id']) { PackageService::reason($reason); }
                $p = $db->query('SELECT * FROM student_packages WHERE id=? AND student_id=? FOR UPDATE', [$package, $student])->getRowArray();
                if (! $p || $p['starts_on'] > $s['session_date']) { throw new DomainException('Gói không thuộc học sinh hoặc chưa áp dụng vào ngày học.'); }
                $makeup=!empty($before['makeup_booking_id'])?$db->table('makeup_bookings')->where('id',$before['makeup_booking_id'])->get()->getRowArray():null;
                if($p['state']==='transferred' || (!$makeup && $p['closed_on'] && $s['session_date']>=$p['closed_on']))throw new DomainException('Gói đã đóng/chuyển, hãy chọn gói đang áp dụng.');
                if($makeup && ($makeup['state']==='cancelled'||(int)$makeup['student_package_id']!==$package))throw new DomainException('Không được đổi gói của buổi học bù hoặc điểm danh lịch bù đã hủy.');
                $data = ['session_id' => $session, 'student_id' => $student, 'student_package_id' => $package, 'status' => $status,
                    'updated_at' => gmdate('Y-m-d H:i:s'), 'updated_by' => $actor, 'version' => (int) $before['version'] + 1, 'reason' => $reason ?: null];
                $data['makeup_booking_id']=$makeup?(int)$makeup['id']:null;
                if ($before['attendance_id']) {
                    if ((int) $before['student_package_id'] !== $package && (int) $before['charged'] !== 0) {
                        $this->entry((int) $before['student_package_id'], (int) $before['attendance_id'], -(int) $before['charged'], $actor, $reason);
                        $data['charged'] = 0;
                    }
                    $db->table('attendance_records')->where('id', $before['attendance_id'])->update($data); $id = (int) $before['attendance_id'];
                    $affected[] = (int) $before['student_package_id'];
                } else { $db->table('attendance_records')->insert($data); $id = (int) $db->insertID(); }
                $affected[] = $package;
                if($makeup)$db->table('makeup_bookings')->where('id',$makeup['id'])->update(['state'=>in_array($status,['present','late'],true)?'fulfilled':'scheduled']);
                (new AuditService())->record($actor, 'attendance.saved', 'attendance_records', $id, $before, $data, $reason ?: null);
            }
            $affected = array_unique($affected); sort($affected);
            foreach ($affected as $p) { $this->recalculate($p, $actor, $reason ?: 'Điểm danh buổi học'); }
        }, false);
    }

    private function entry(int $package, int $attendance, int $delta, int $actor, string $reason): void
    {
        db_connect()->table('package_entries')->insert(['student_package_id' => $package, 'attendance_id' => $attendance, 'delta' => $delta,
            'reason' => $reason, 'created_at' => gmdate('Y-m-d H:i:s'), 'created_by' => $actor]);
    }

    public function applyTempoStudent(int $student, int $actor): array
    {
        return (new PackageService())->transaction($actor,function()use($student,$actor){
            $db=db_connect();$affected=[];$count=0;$beforePackage=0;
            $history=$db->table('tempo_attendance_history')->where('student_id',$student)->where('attendance_id',null)->orderBy('session_date')->orderBy('id')->get()->getResultArray();
            foreach($history as $h){
                $package=$db->table('student_packages')->where('student_id',$student)->where('starts_on <=',$h['session_date'])->orderBy('starts_on','DESC')->orderBy('id','DESC')->get()->getRowArray();
                if(!$package){$beforePackage++;continue;}
                $session=$db->table('teaching_sessions')->where(['class_id'=>$h['class_id'],'session_date'=>$h['session_date']])->get()->getRowArray();
                if(!$session){
                    // Historic import uses the source date/time, including sessions before the class was recreated locally.
                    if(!preg_match('/(\d{2})h(\d{2})-(\d{2})h(\d{2})/u',$h['class_name'],$time))throw new DomainException('Thiếu giờ ca lịch sử.');
                    $zone=new \DateTimeZone('Asia/Ho_Chi_Minh');$utc=new \DateTimeZone('UTC');
                    $start=(new \DateTimeImmutable($h['session_date'].' '.$time[1].':'.$time[2],$zone))->setTimezone($utc)->format('Y-m-d H:i:s');
                    $end=(new \DateTimeImmutable($h['session_date'].' '.$time[3].':'.$time[4],$zone))->setTimezone($utc)->format('Y-m-d H:i:s');
                    $db->table('teaching_sessions')->insert(['class_id'=>$h['class_id'],'session_date'=>$h['session_date'],'starts_at'=>$start,'ends_at'=>$end,'status'=>'scheduled','version'=>1,'created_at'=>gmdate('Y-m-d H:i:s'),'created_by'=>$actor]);
                    $session=['id'=>(int)$db->insertID(),'status'=>'scheduled'];
                }
                if($session['status']==='cancelled')throw new DomainException('Có buổi đã hủy, cần đối soát trước.');
                $existing=$db->table('attendance_records')->where(['session_id'=>$session['id'],'student_id'=>$student])->get()->getRowArray();
                if($existing){if($existing['status']!==$h['status'] || (int)$existing['student_package_id']!==(int)$package['id'])throw new DomainException('Điểm danh trên web khác dữ liệu Tempo.');$id=(int)$existing['id'];}
                else {
                    $db->table('attendance_records')->insert(['session_id'=>$session['id'],'student_id'=>$student,'student_package_id'=>$package['id'],'status'=>$h['status'],'charged'=>0,'version'=>1,'updated_at'=>gmdate('Y-m-d H:i:s'),'updated_by'=>$actor,'reason'=>'Nhập lịch sử Tempo: '.$h['source_id']]);$id=(int)$db->insertID();
                }
                $db->table('tempo_attendance_history')->where('id',$h['id'])->update(['attendance_id'=>$id]);$affected[(int)$package['id']]=true;$count++;
            }
            foreach(array_keys($affected) as $packageId)$this->recalculate($packageId,$actor,'Tính lại số buổi từ lịch sử Tempo');
            if($count)(new AuditService())->record($actor,'tempo.history.applied','students',$student,null,['linked'=>$count,'before_package'=>$beforePackage],'Đối chiếu gói theo ngày áp dụng; không ghi học phí.');
            return ['linked'=>$count,'before_package'=>$beforePackage];
        });
    }

    private function recalculate(int $package, int $actor, string $reason): void
    {
        $db = db_connect();
        $p = $db->query('SELECT * FROM student_packages WHERE id=? FOR UPDATE', [$package])->getRowArray();
        $rows = $db->query('SELECT a.*,t.status AS session_status FROM attendance_records a JOIN teaching_sessions t ON t.id=a.session_id WHERE a.student_package_id=? ORDER BY t.starts_at,t.id,a.id', [$package])->getResultArray();
        $excused = 0; $unexcused = 0; $violated = false; $used = 0;
        foreach ($rows as $r) {
            $charge = 0;
            if ($r['session_status'] !== 'cancelled' && !$r['makeup_booking_id']) {
                if ($r['status'] === 'excused') { ++$excused; }
                if ($r['status'] === 'unexcused') { ++$unexcused; }
                $violated = $violated || $excused > (int) $p['excused_allowance'] || $unexcused > (int) $p['unexcused_allowance'];
                $charge = in_array($r['status'], ['present', 'late'], true)
                    || ($violated && in_array($r['status'], ['excused', 'unexcused'], true)) ? 1 : 0;
            }
            $used += $charge;
            if ($charge !== (int) $r['charged']) {
                if($p['state']==='transferred')throw new DomainException('Không thể thay đổi số buổi gói đã chuyển. Cần đối soát quyết toán trước.');
                $this->entry($package, (int) $r['id'], $charge - (int) $r['charged'], $actor, $reason);
                $db->table('attendance_records')->where('id', $r['id'])->update(['charged' => $charge, 'version' => (int) $r['version'] + 1]);
            }
        }
        if ($used > (int) $p['total_sessions']) { throw new DomainException('Gói ' . $p['name'] . ' không đủ buổi. Đăng ký gói mới hoặc chọn lại gói; chưa lưu thay đổi nào.'); }
        $invalid=$db->query("SELECT m.id FROM makeup_bookings m JOIN attendance_records a ON a.id=m.original_attendance_id JOIN teaching_sessions t ON t.id=a.session_id WHERE m.student_package_id=? AND m.state IN ('scheduled','fulfilled') AND (a.status<>'excused' OR a.charged<>1 OR t.status='cancelled') LIMIT 1",[$package])->getRowArray();
        if($invalid)throw new DomainException('Buổi vắng đã có quyền học bù. Hãy xử lý/hủy lịch bù trước khi sửa buổi gốc.');
    }

    public function cancel(int $id, int $version, string $reason, int $actor): void
    {
        (new PackageService())->transaction($actor, function () use ($id, $version, $reason, $actor) {
            $reason = PackageService::reason($reason); $s = $this->session($id, $actor); $db = db_connect();
            if($db->table('makeup_bookings')->where('target_session_id',$id)->whereIn('state',['scheduled','fulfilled'])->countAllResults())throw new DomainException('Buổi này có học bù; cần xử lý/hủy lịch bù trước khi hủy buổi.');
            if ((int) $s['version'] !== $version || $s['status'] === 'cancelled') { throw new DomainException('Buổi đã hủy hoặc đã thay đổi.'); }
            $db->table('teaching_sessions')->where('id', $id)->update(['status' => 'cancelled', 'version' => $version + 1, 'cancel_reason' => $reason, 'cancelled_by' => $actor]);
            foreach ($db->table('attendance_records')->select('student_package_id')->where('session_id', $id)->distinct()->get()->getResultArray() as $p) {
                $this->recalculate((int) $p['student_package_id'], $actor, $reason);
            }
            (new AuditService())->record($actor, 'sessions.cancelled', 'teaching_sessions', $id, $s, ['status' => 'cancelled'], $reason);
        });
    }
}
