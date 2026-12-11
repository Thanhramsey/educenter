<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Policies\TrainingAccess;
use App\Services\AttendanceService;
use App\Services\PackageService;
use App\Services\ScheduleService;
use CodeIgniter\Exceptions\PageNotFoundException;
use DomainException;

class SessionsController extends BaseController
{
    public function index(): string
    {
        $day = $this->request->getGet('day') ?? date('Y-m-d');
        try { PackageService::day($day); } catch (DomainException) { throw PageNotFoundException::forPageNotFound(); }
        $classId = $this->request->getGet('class_id');
        try { $classId = $classId === null || $classId === '' ? null : PackageService::integer($classId, 1, PHP_INT_MAX); }
        catch (DomainException) { throw PageNotFoundException::forPageNotFound(); }
        return $this->attendancePage($day, $classId);
    }
    public function open()
    {
        try { $id = (new ScheduleService())->open((int) $this->postText('class_id'), $this->postText('day'), (int) auth()->id()); }
        catch (DomainException $e) { return redirect()->back()->with('error', $e->getMessage()); }
        return redirect()->to(site_url('admin/sessions?day=' . rawurlencode($this->postText('day')) . '&class_id=' . $this->postText('class_id')));
    }
    public function show(int $id): string
    {
        try { $s = (new AttendanceService())->session($id, (int) auth()->id()); }
        catch (DomainException) { throw PageNotFoundException::forPageNotFound(); }
        return $this->attendancePage($s['session_date'], (int) $s['class_id']);
    }
    private function attendancePage(string $day, ?int $selectedClassId): string
    {
        $actor = (int) auth()->id(); $access = new TrainingAccess(); $db = db_connect();
        $accessible = $access->classQuery($actor)->select('c.id')->where('c.status', 'active')->get()->getResultArray();
        $ids = array_map('intval', array_column($accessible, 'id')); $options = [];
        if ($ids) {
            $weekday = (int) date('N', strtotime($day));
            $scheduled = $access->classQuery($actor)->select('c.id,c.name,c.code,c.subject_name,s.starts_time,s.ends_time')
                ->join('class_schedules s', 's.class_id=c.id')->where('c.status', 'active')->whereIn('c.id', $ids)
                ->where('c.starts_on <=', $day)->groupStart()->where('c.ends_on', null)->orWhere('c.ends_on >=', $day)->groupEnd()
                ->where('s.weekday', $weekday)->where('s.effective_from <=', $day)
                ->groupStart()->where('s.effective_to', null)->orWhere('s.effective_to >', $day)->groupEnd()
                ->orderBy('s.starts_time')->get()->getResultArray();
            foreach ($scheduled as $c) { $options[(int) $c['id']] = $c + ['session_id' => null, 'session_status' => null]; }
            $sessions = $db->table('teaching_sessions t')->select('t.id,t.class_id,t.status,t.starts_at,t.ends_at,c.name,c.code,c.subject_name')
                ->join('classes c', 'c.id=t.class_id')->whereIn('t.class_id', $ids)->where('t.session_date', $day)->get()->getResultArray();
            foreach ($sessions as $s) {
                $start = (new \DateTimeImmutable($s['starts_at'], new \DateTimeZone('UTC')))->setTimezone(new \DateTimeZone('Asia/Ho_Chi_Minh'))->format('H:i:s');
                $end = (new \DateTimeImmutable($s['ends_at'], new \DateTimeZone('UTC')))->setTimezone(new \DateTimeZone('Asia/Ho_Chi_Minh'))->format('H:i:s');
                $id = (int) $s['class_id'];
                $options[$id] = ['id' => $id, 'name' => $s['name'], 'code' => $s['code'], 'subject_name' => $s['subject_name'],
                    'starts_time' => $start, 'ends_time' => $end, 'session_id' => (int) $s['id'], 'session_status' => $s['status']];
            }
        }
        uasort($options, fn ($a, $b) => $a['starts_time'] <=> $b['starts_time'] ?: $a['name'] <=> $b['name']);
        foreach($options as $id=>$option){if((new \App\Services\LearningOperationsService())->holiday((int)$id,$day)){unset($options[$id]);if($selectedClassId===(int)$id)$selectedClassId=null;}}
        if ($selectedClassId !== null && ! isset($options[$selectedClassId])) { throw PageNotFoundException::forPageNotFound(); }
        if ($selectedClassId === null && $options) {
            foreach ($options as $id => $option) {
                if ($option['session_status'] !== 'cancelled') { $selectedClassId = (int) $id; break; }
            }
            $selectedClassId ??= (int) array_key_first($options);
        }
        $session = null; $rows = []; $packages = [];
        if ($selectedClassId !== null) {
            if (! empty($options[$selectedClassId]['session_id'])) {
                try { $session = (new AttendanceService())->session((int) $options[$selectedClassId]['session_id'], $actor); }
                catch (DomainException) { throw PageNotFoundException::forPageNotFound(); }
            } else {
                try { $occurrence = (new ScheduleService())->occurrence($selectedClassId, $day); }
                catch (DomainException) { throw PageNotFoundException::forPageNotFound(); }
                $session = ['id' => null, 'class_id' => $selectedClassId, 'name' => $options[$selectedClassId]['name'], 'session_date' => $day,
                    'starts_at' => $occurrence['starts_at'], 'ends_at' => $occurrence['ends_at'], 'status' => 'scheduled', 'version' => 1, 'cancel_reason' => null];
            }
            $rows = (new AttendanceService())->roster($session);
            foreach ($rows as $r) { $packages[$r['id']] = (new PackageService())->balances((int) $r['id']); }
        }
        $counts = ['present' => 0, 'late' => 0, 'excused' => 0, 'unexcused' => 0, 'unmarked' => 0];
        foreach ($rows as $r) { $state = $r['status'] ?: 'unmarked'; if (isset($counts[$state])) { ++$counts[$state]; } }
        $holidayNames=$db->table('center_holidays')->select('name')->where('deleted_at',null)->where('starts_on <=',$day)->where('ends_on >=',$day)->groupStart()->where('class_id',null)->orWhereIn('class_id',$ids?:[0])->groupEnd()->get()->getResultArray();
        return $this->page('sessions/index', ['title' => 'Lịch ca & Điểm danh', 'day' => $day, 'classes' => $options,
            'selectedClassId' => $selectedClassId, 'session' => $session, 'rows' => $rows, 'packages' => $packages,
            'holidayNames'=>array_unique(array_column($holidayNames,'name')), 'counts' => $counts, 'owner' => $access->owner($actor)]);
    }
    public function saveSelected()
    {
        $actor = (int) auth()->id(); $day = $this->postText('day'); $db = db_connect();
        try {
            $class = PackageService::integer($this->postText('class_id'), 1, PHP_INT_MAX); PackageService::day($day);
            $db->transException(true)->transBegin();
            $existing = $db->table('teaching_sessions')->where(['class_id' => $class, 'session_date' => $day])->get()->getRowArray();
            $rows = $this->request->getPost('rows');
            $hasMarked = is_array($rows) && array_filter($rows, static fn ($r) => is_array($r) && ($r['status'] ?? '') !== '');
            if (! $existing && ! $hasMarked) { throw new DomainException('Chọn trạng thái cho ít nhất một học sinh rồi lưu.'); }
            if (! $existing && ! (new TrainingAccess())->owner($actor)) { throw new DomainException('Chủ trung tâm cần mở buổi điểm danh lần đầu.'); }
            $id = $existing ? (int) $existing['id'] : (new ScheduleService())->open($class, $day, $actor);
            (new AttendanceService())->save($id, $this->request->getPost(), $actor);
            if (! $db->transStatus()) { throw new DomainException('Không lưu được bảng điểm danh.'); }
            $db->transCommit();
        } catch (DomainException $e) {
            $db->transRollback(); $db->resetTransStatus();
            return redirect()->to(site_url('admin/sessions?day=' . rawurlencode($day) . '&class_id=' . (int) ($this->request->getPost('class_id') ?? 0)))->withInput()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            $db->transRollback(); $db->resetTransStatus(); throw $e;
        }
        return redirect()->to(site_url('admin/sessions?day=' . rawurlencode($day) . '&class_id=' . $class))->with('message', 'Đã lưu điểm danh và cập nhật số buổi của gói.');
    }
    public function save(int $id)
    {
        try {
            if ($this->postText('action') === 'cancel') {
                (new AttendanceService())->cancel($id, (int) $this->postText('version'), $this->postText('reason'), (int) auth()->id());
            } else { (new AttendanceService())->save($id, $this->request->getPost(), (int) auth()->id()); }
        } catch (DomainException $e) { return redirect()->to(site_url('admin/sessions/' . $id))->withInput()->with('error', $e->getMessage()); }
        return redirect()->to(site_url('admin/sessions/' . $id))->with('message', 'Đã lưu. Số dư gói đã được tính lại theo thứ tự buổi học.');
    }
}
