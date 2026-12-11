<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\StudentModel;
use App\Models\GuardianModel;
use App\Models\ClassModel;
use App\Policies\TrainingAccess;
use App\Services\TrainingService;
use CodeIgniter\Exceptions\PageNotFoundException;
use DomainException;

class TrainingController extends BaseController
{
    private const TITLES = ['students' => 'Học sinh', 'guardians' => 'Phụ huynh / Giám hộ', 'classes' => 'Ca học'];
    private const MODELS = ['students' => StudentModel::class, 'guardians' => GuardianModel::class, 'classes' => ClassModel::class];
    private function validResource(string $resource): void
    {
        if (! isset(self::TITLES[$resource])) { throw PageNotFoundException::forPageNotFound(); }
    }
    public function index(string $resource): string
    {
        $this->validResource($resource);
        $actor = (int) auth()->id();
        $owner = (new TrainingAccess())->owner($actor);
        $q = $this->request->getGet('q');
        $q = is_string($q) ? mb_substr(trim($q), 0, 100) : '';
        $state = $this->request->getGet('status');
        if (! is_string($state)) { $state = ''; }
        if ($resource === 'students') {
            $query = (new TrainingAccess())->studentQuery($actor)->select($owner ? 's.*' : 's.id,s.code,s.full_name,s.status,s.started_on');
            if ($q !== '') {
                $query->groupStart()->like('s.full_name', $q)->orLike('s.code', $q);
                if ($owner) {
                    $phones = db_connect()->table('student_guardians sg')->select('sg.student_id')->join('guardians g', 'g.id=sg.guardian_id')
                        ->where('sg.revoked_at', null)->where('g.deleted_at', null)->like('g.phone', preg_replace('/[\s().-]+/', '', $q));
                    $query->orWhereIn('s.id', $phones);
                }
                $query->groupEnd();
            }
            if (in_array($state, ['active', 'reserved', 'withdrawn'], true)) { $query->where('s.status', $state); }
            $query->orderBy('s.id', 'DESC');
        } elseif ($resource === 'classes') {
            $query = (new TrainingAccess())->classQuery($actor)->select('c.id,c.code,c.name,c.subject_name,c.starts_on,c.status,c.version');
            if ($q !== '') { $query->groupStart()->like('c.name', $q)->orLike('c.code', $q)->orLike('c.subject_name', $q)->groupEnd(); }
            if (in_array($state, ['active', 'paused', 'completed'], true)) { $query->where('c.status', $state); }
            $query->orderBy('c.id', 'DESC');
        } else {
            $query = db_connect()->table('guardians g')->select('g.id,g.full_name,g.phone,g.user_id,g.version,u.username')->join('users u', 'u.id=g.user_id', 'left')->where('g.deleted_at', null);
            if ($q !== '') { $query->groupStart()->like('g.full_name', $q)->orLike('g.phone', preg_replace('/[\s().-]+/', '', $q))->groupEnd(); }
            $query->orderBy('g.id', 'DESC');
        }
        $count = (clone $query)->countAllResults();
        $page = max(1, min(100000, (int) $this->request->getGet('page')));
        $rows = $query->get(20, ($page - 1) * 20)->getResultArray();
        if($resource==='students')foreach($rows as &$item)$item['on_hold']=(new \App\Services\LearningOperationsService())->held((int)$item['id'],date('Y-m-d'));unset($item);
        $studentClasses = [];
        $studentPackages = [];
        if ($resource === 'students' && $owner && $rows) {
            $studentIds = array_map('intval', array_column($rows, 'id'));
            $today = date('Y-m-d');
            $enrollments = db_connect()->table('enrollments e')->select('e.student_id,c.id AS class_id,c.name AS class_name')
                ->join('classes c', 'c.id=e.class_id')->whereIn('e.student_id', $studentIds)->where('e.status', 'active')
                ->where('e.starts_on <=', $today)->groupStart()->where('e.ends_on', null)->orWhere('e.ends_on >', $today)->groupEnd()
                ->where('c.status', 'active')->where('c.deleted_at', null)->orderBy('c.name')->get()->getResultArray();
            $classIds = array_values(array_unique(array_map('intval', array_column($enrollments, 'class_id'))));
            $classSchedules = [];
            if ($classIds) {
                $classSchedules = db_connect()->table('class_schedules')->whereIn('class_id', $classIds)->where('effective_from <=', $today)
                    ->groupStart()->where('effective_to', null)->orWhere('effective_to >=', $today)->groupEnd()
                    ->orderBy('weekday')->orderBy('starts_time')->get()->getResultArray();
            }
            $weekdayLabels = [1 => 'T2', 2 => 'T3', 3 => 'T4', 4 => 'T5', 5 => 'T6', 6 => 'T7', 7 => 'CN'];
            $scheduleByClass = [];
            foreach ($classSchedules as $schedule) {
                $time = substr($schedule['starts_time'], 0, 5) . '–' . substr($schedule['ends_time'], 0, 5);
                $scheduleByClass[$schedule['class_id']][$time][] = $weekdayLabels[(int) $schedule['weekday']] ?? '';
            }
            foreach ($enrollments as $enrollment) {
                $scheduleLabels = [];
                foreach ($scheduleByClass[$enrollment['class_id']] ?? [] as $time => $days) {
                    $days = array_values(array_unique(array_filter($days)));
                    $scheduleLabels[] = (count($days) === 7 ? 'Hằng ngày' : implode(', ', $days)) . ' · ' . $time;
                }
                $studentClasses[$enrollment['student_id']][] = [
                    'name' => $enrollment['class_name'],
                    'schedule' => $scheduleLabels ? implode('; ', $scheduleLabels) : 'Chưa có lịch định kỳ',
                ];
            }
            $packages = db_connect()->table('student_packages p')->select('p.id,p.student_id,p.name,p.state,p.total_sessions,p.warning_from_session,p.excused_allowance,p.unexcused_allowance,COALESCE(SUM(pe.delta),0) AS used,p.total_sessions-COALESCE(SUM(pe.delta),0) AS remaining')
                ->join('package_entries pe', 'pe.student_package_id=p.id', 'left')->whereIn('p.student_id', $studentIds)
                ->groupBy('p.id')->orderBy('p.id', 'DESC')->get()->getResultArray();
            $absenceCounts=[];
            $packageIds=array_column($packages,'id');
            if($packageIds) {
                $absences=db_connect()->table('attendance_records a')->select('a.student_package_id,a.status,COUNT(*) AS total')
                    ->join('teaching_sessions t','t.id=a.session_id')->whereIn('a.student_package_id',$packageIds)
                    ->where('a.makeup_booking_id',null)->whereIn('a.status',['excused','unexcused'])->where('t.status !=','cancelled')->groupBy(['a.student_package_id','a.status'])->get()->getResultArray();
                foreach($absences as $absence) $absenceCounts[$absence['student_package_id']][$absence['status']]=(int)$absence['total'];
            }
            foreach ($packages as $package) {
                if ($package['state']==='transferred') continue;
                $package['excused_used']=$absenceCounts[$package['id']]['excused']??0;
                $package['unexcused_used']=$absenceCounts[$package['id']]['unexcused']??0;
                $studentPackages[$package['student_id']][] = $package;
            }
        }
        return $this->page('training/index', ['title' => self::TITLES[$resource], 'resource' => $resource, 'owner' => $owner,
            'rows' => $rows, 'studentClasses' => $studentClasses, 'studentPackages' => $studentPackages, 'q' => $q, 'state' => $state,
            'count' => $count, 'pager' => service('pager')->makeLinks($page, 20, $count)]);
    }
    private function options(): array
    {
        $db = db_connect();
        return [
            'packages' => $db->table('course_packages')->where('deleted_at', null)->orderBy('name')->get()->getResultArray(),
            'guardians' => (new GuardianModel())->orderBy('full_name')->findAll(),
            'classes' => (new ClassModel())->where('status', 'active')->orderBy('name')->findAll(),
            'students' => (new StudentModel())->where('status', 'active')->orderBy('full_name')->findAll(),
            'teachers' => $db->table('users u')->select('u.id,u.username,p.display_name')->join('auth_groups_users g', 'g.user_id=u.id')->join('staff_profiles p', 'p.user_id=u.id', 'left')
                ->whereIn('g.group', ['owner', 'teacher'])->where('u.deleted_at', null)->where('u.active', 1)->groupStart()->where('u.status', null)->orWhere('u.status !=', 'banned')->groupEnd()->distinct()->get()->getResultArray(),
            'parents' => $db->table('users u')->select('u.id,u.username')->join('auth_groups_users g', 'g.user_id=u.id')->where('g.group', 'parent')->where('u.deleted_at', null)->where('u.active', 1)
                ->groupStart()->where('u.status', null)->orWhere('u.status !=', 'banned')->groupEnd()->get()->getResultArray(),
        ];
    }
    public function form(string $resource, ?int $id = null): string
    {
        $this->validResource($resource);
        $row = $id ? (new (self::MODELS[$resource])())->find($id) : [];
        if ($id && ! $row) { throw PageNotFoundException::forPageNotFound(); }
        $options = $this->options();
        if ($resource === 'guardians' && ! empty($row['user_id']) && ! in_array((int) $row['user_id'], array_map('intval', array_column($options['parents'], 'id')), true)) {
            $linked = db_connect()->table('users')->select('id,username')->where('id', $row['user_id'])->get()->getRowArray();
            if ($linked) { $linked['username'] .= ' (liên kết hiện tại, tài khoản tạm ngưng)'; $options['parents'][] = $linked; }
        }
        $data = ['title' => ($id ? 'Sửa ' : 'Thêm ') . self::TITLES[$resource], 'resource' => $resource, 'row' => $row, 'options' => $options, 'modal' => $this->request->isAJAX()];
        return $this->request->isAJAX() ? view('training/_form', $data) : $this->page('training/form', $data);
    }
    public function slots(int $student): string
    {
        $row = (new TrainingAccess())->student($student, (int) auth()->id());
        $db = db_connect();
        $data = ['title' => 'Xếp ca · ' . $row['full_name'], 'student' => $row, 'modal' => $this->request->isAJAX(),
            'classes' => (new ClassModel())->where('status', 'active')->orderBy('name')->findAll(),
            'enrollments' => $db->table('enrollments e')->select('e.*,c.name,c.code,c.id AS slot_id')->join('classes c', 'c.id=e.class_id')
                ->where('e.student_id', $student)->where('e.status', 'active')->groupStart()->where('e.ends_on', null)->orWhere('e.ends_on >', date('Y-m-d'))->groupEnd()
                ->orderBy('e.starts_on')->get()->getResultArray()];
        return $this->request->isAJAX() ? view('training/_slots', $data) : $this->page('training/slots', $data);
    }
    public function saveSlots(int $student)
    {
        try {
            $service = new TrainingService();
            if ($this->postText('schedule_mode') === 'dates') { $service->bookDates($student, $this->request->getPost(), (int) auth()->id()); }
            else { $service->enrollMany($student, $this->request->getPost(), (int) auth()->id()); }
        }
        catch (DomainException $e) {
            if ($this->request->isAJAX()) { return $this->modalResponse($e->getMessage()); }
            return redirect()->to(site_url('admin/students/' . $student . '/slots'))->withInput()->with('error', $e->getMessage());
        }
        session()->setFlashdata('message', 'Đã xếp ca. Gói và số buổi còn lại được giữ nguyên.');
        return $this->request->isAJAX() ? $this->modalResponse() : redirect()->to(site_url('admin/students/' . $student));
    }
    public function save(string $resource, ?int $id = null)
    {
        $this->validResource($resource);
        $service = new TrainingService();
        try {
            if ($id) { $service->update($resource, $id, $this->request->getPost(), (int) auth()->id()); $credential = null; }
            else { $result = $service->create($resource, $this->request->getPost(), (int) auth()->id()); $id = $result['id']; $credential = $result['credential']; }
        } catch (DomainException $e) {
            if ($this->request->isAJAX()) { return $this->modalResponse($e->getMessage()); }
            return redirect()->to(site_url('admin/' . $resource . ($id ? '/' . $id . '/edit' : '/new')))->withInput()->with('error', $e->getMessage());
        }
        if ($this->request->isAJAX()) {
            session()->setFlashdata('message', 'Đã lưu hồ sơ.');
            if ($credential) { session()->setFlashdata('credential', $credential); }
            return $this->modalResponse();
        }
        $redirect = redirect()->to(site_url('admin/' . $resource . '/' . $id))->with('message', 'Đã lưu hồ sơ.');
        if ($credential) { $redirect->with('credential', $credential); }
        return $redirect;
    }
    public function show(string $resource, int $id): string
    {
        $this->validResource($resource);
        $owner = (new TrainingAccess())->owner((int) auth()->id());
        $db = db_connect();
        if ($resource === 'students') { $row = (new TrainingAccess())->student($id, (int) auth()->id()); }
        elseif ($resource === 'classes') { $row = (new TrainingAccess())->classroom($id, (int) auth()->id()); }
        else { $row = (new GuardianModel())->find($id); }
        if (! $row) { throw PageNotFoundException::forPageNotFound(); }
        $enrollments = [];
        $guardians = [];
        $teachers = [];
        $children = [];
        if ($resource === 'students' || $resource === 'classes') {
            $query = $db->table('enrollments e')->select('e.*,s.full_name,s.code AS student_code,c.name AS class_name,c.deleted_at AS class_deleted,s.deleted_at AS student_deleted')
                ->join('students s', 's.id=e.student_id')->join('classes c', 'c.id=e.class_id')->where($resource === 'students' ? 'e.student_id' : 'e.class_id', $id);
            if (! $owner) {
                $allowed = (new TrainingAccess())->classQuery((int) auth()->id())->select('c.id');
                $query->whereIn('e.class_id', $allowed)->where('s.deleted_at', null)->where('c.deleted_at', null)
                    ->where('e.status', 'active')->where('e.starts_on <=', date('Y-m-d'))->groupStart()->where('e.ends_on', null)->orWhere('e.ends_on >', date('Y-m-d'))->groupEnd();
            }
            $enrollments = $query->orderBy('e.starts_on', 'DESC')->get()->getResultArray();
            if (! $owner) { foreach ($enrollments as &$e) { unset($e['notes']); } unset($e); }
        }
        if ($resource === 'students' && $owner) {
            $guardians = $db->table('student_guardians sg')->select('sg.*,g.full_name,g.phone,g.deleted_at,g.user_id')->join('guardians g', 'g.id=sg.guardian_id')->where('sg.student_id', $id)->get()->getResultArray();
        }
        if ($resource === 'classes') {
            $teachers = $db->table('class_teachers ct')->select('ct.*,u.username,p.display_name')->join('users u', 'u.id=ct.user_id')->join('staff_profiles p', 'p.user_id=u.id', 'left')->where('ct.class_id', $id)->get()->getResultArray();
        }
        if ($resource === 'guardians') {
            $children = $db->table('student_guardians sg')->select('sg.*,s.full_name,s.code,s.deleted_at')->join('students s', 's.id=sg.student_id')->where('sg.guardian_id', $id)->get()->getResultArray();
        }
        $balances = $resource === 'students' && $owner ? (new \App\Services\PackageService())->balances($id) : [];
        $attendanceHistory = $resource === 'students' && $owner ? $db->table('attendance_records a')->select('a.*,t.starts_at,t.status AS session_status,c.name AS class_name,p.name AS package_name')
            ->join('teaching_sessions t', 't.id=a.session_id')->join('classes c', 'c.id=t.class_id')->join('student_packages p', 'p.id=a.student_package_id')
            ->where('a.student_id', $id)->orderBy('t.starts_at', 'DESC')->limit(100)->get()->getResultArray() : [];
        $tempoHistory=$resource==='students' && $owner ? $db->table('tempo_attendance_history')->where('student_id',$id)->orderBy('session_date','DESC')->orderBy('id','DESC')->get()->getResultArray() : [];
        return $this->page('training/show', ['title' => $row['full_name'] ?? $row['name'], 'resource' => $resource, 'row' => $row, 'owner' => $owner, 'balances' => $balances, 'attendanceHistory' => $attendanceHistory, 'tempoHistory'=>$tempoHistory,
            'enrollments' => $enrollments, 'guardians' => $guardians, 'teachers' => $teachers, 'children' => $children, 'options' => $owner ? $this->options() : []]);
    }
    public function action(string $resource, int $id)
    {
        $this->validResource($resource);
        $service = new TrainingService();
        $action = $this->postText('action');
        try {
            match ($action) {
                'delete', 'restore' => $service->lifecycle($resource, $id, $action, (int) $this->postText('version'), $this->postText('reason'), (int) auth()->id()),
                'link', 'unlink' => $resource === 'students' ? $service->linkGuardian($id, (int) $this->postText('guardian_id'), $this->postText('relationship'), $action === 'unlink', $this->postText('reason'), (int) auth()->id()) : throw new DomainException('Thao tác không phù hợp.'),
                'enroll' => $resource === 'students' ? $service->enroll($id, (int) $this->postText('class_id'), $this->postText('starts_on'), $this->postText('last_day') ?: null, (int) auth()->id()) : throw new DomainException('Thao tác không phù hợp.'),
                'withdraw' => $resource === 'students' ? $service->withdraw((int) $this->postText('enrollment_id'), $id, (int) $this->postText('version'), $this->postText('last_day'), $this->postText('reason'), (int) auth()->id()) : throw new DomainException('Thao tác không phù hợp.'),
                'assign' => $resource === 'classes' ? $service->assignTeacher($id, (int) $this->postText('teacher_id'), $this->postText('starts_on'), (int) auth()->id()) : throw new DomainException('Thao tác không phù hợp.'),
                'unassign' => $resource === 'classes' ? $service->unassignTeacher($id, (int) $this->postText('assignment_id'), $this->postText('last_day'), $this->postText('reason'), (int) auth()->id()) : throw new DomainException('Thao tác không phù hợp.'),
                default => throw new DomainException('Thao tác không hợp lệ.'),
            };
        } catch (DomainException $e) {
            if ($this->request->isAJAX()) { return $this->modalResponse($e->getMessage()); }
            return redirect()->to(site_url($action === 'restore' ? 'admin/trash?resource=' . $resource : 'admin/' . $resource . '/' . $id))->with('error', $e->getMessage());
        }
        if ($this->request->isAJAX()) {
            session()->setFlashdata('message', 'Đã cập nhật hồ sơ.');
            return $this->modalResponse();
        }
        return redirect()->to(site_url(in_array($action, ['delete', 'restore'], true) ? 'admin/trash?resource=' . $resource : 'admin/' . $resource . '/' . $id))->with('message', 'Đã cập nhật hồ sơ.');
    }
    public function trash(): string
    {
        $selected = $this->request->getGet('resource');
        if ($selected !== null && (! is_string($selected) || ! isset(self::MODELS[$selected]))) { throw PageNotFoundException::forPageNotFound(); }
        $rows = [];
        foreach (self::MODELS as $resource => $model) {
            if ($selected !== null && $resource !== $selected) { continue; }
            foreach ((new $model())->onlyDeleted()->findAll() as $row) { $rows[] = $row + ['resource' => $resource, 'resource_label' => self::TITLES[$resource]]; }
        }
        return $this->page('training/trash', ['title' => 'Đã xóa — ' . ($selected ? self::TITLES[$selected] : 'hồ sơ đào tạo'), 'rows' => $rows, 'selected' => $selected]);
    }
}
