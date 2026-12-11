<?php

namespace App\Services;

use App\Models\StudentModel;
use App\Models\GuardianModel;
use App\Models\ClassModel;
use App\Policies\TrainingAccess;
use CodeIgniter\Shield\Models\UserModel;
use DomainException;

class TrainingService
{
    private const MODELS = ['students' => StudentModel::class, 'guardians' => GuardianModel::class, 'classes' => ClassModel::class];

    private function transaction(int $actor, callable $work): mixed
    {
        (new TrainingAccess())->requireOwner($actor);
        $db = db_connect();
        $db->transException(true)->transBegin();
        try {
            // Use the same account lock order as UserService, including optional parent account creation.
            $db->query('SELECT id FROM users ORDER BY id FOR UPDATE')->getResultArray();
            $result = $work();
            if (! $db->transStatus()) { throw new \RuntimeException('Không thể lưu dữ liệu đào tạo.'); }
            $db->transCommit();
            return $result;
        } catch (\Throwable $e) {
            $db->transRollback();
            $db->resetTransStatus();
            throw $e;
        }
    }
    private function rules(string $resource): array
    {
        return match ($resource) {
            'students' => ['full_name' => 'required|max_length[150]', 'birth_date' => 'permit_empty|valid_date[Y-m-d]',
                'school_name' => 'permit_empty|max_length[200]', 'grade' => 'permit_empty|max_length[30]',
                'started_on' => 'required|valid_date[Y-m-d]', 'status' => 'required|in_list[active,reserved,withdrawn]', 'notes' => 'permit_empty|max_length[3000]'],
            'guardians' => ['full_name' => 'required|max_length[150]', 'phone' => 'required|regex_match[/^\+?[0-9]{8,15}$/]', 'notes' => 'permit_empty|max_length[3000]'],
            'classes' => ['name' => 'required|max_length[150]', 'subject_name' => 'required|max_length[100]',
                'learning_mode' => 'required|in_list[individual,group]', 'starts_on' => 'required|valid_date[Y-m-d]',
                'ends_on' => 'permit_empty|valid_date[Y-m-d]', 'expected_sessions' => 'permit_empty|is_natural_no_zero|less_than_equal_to[10000]',
                'capacity' => 'permit_empty|is_natural_no_zero|less_than_equal_to[1000]',
                'status' => 'required|in_list[active,paused,completed]', 'notes' => 'permit_empty|max_length[3000]'],
            default => throw new DomainException('Phân hệ không hợp lệ.'),
        };
    }
    private function validated(string $resource, array $input): array
    {
        $rules = $this->rules($resource);
        $data = [];
        foreach ($rules as $key => $_) {
            $value = $input[$key] ?? '';
            if (! is_string($value) && ! is_int($value)) { throw new DomainException('Dữ liệu nhập không hợp lệ.'); }
            $data[$key] = trim((string) $value);
        }
        if ($resource === 'guardians') { $data['phone'] = preg_replace('/[\s().-]+/', '', $data['phone']); }
        $v = service('validation', null, false);
        if (! $v->setRules($rules)->run($data)) {
            throw new DomainException('Thông tin chưa hợp lệ. Kiểm tra các mục bắt buộc, ngày, số điện thoại và giới hạn độ dài.');
        }
        if ($resource === 'students' && $data['birth_date'] !== '' && ($data['birth_date'] > date('Y-m-d') || $data['birth_date'] > $data['started_on'])) {
            throw new DomainException('Ngày sinh phải trước ngày bắt đầu học và không ở tương lai.');
        }
        if ($resource === 'classes' && $data['ends_on'] !== '' && $data['ends_on'] < $data['starts_on']) {
            throw new DomainException('Ngày kết thúc lớp không được trước ngày bắt đầu.');
        }
        if ($resource === 'classes' && $data['learning_mode'] === 'individual') { $data['capacity'] = '1'; }
        foreach ($data as $key => $value) { if ($value === '' && ! str_contains($rules[$key], 'required')) { $data[$key] = null; } }
        return $data;
    }
    private function row(string $resource, int $id, ?int $version = null, bool $deleted = false): array
    {
        if (! isset(self::MODELS[$resource])) { throw new DomainException('Phân hệ không hợp lệ.'); }
        $row = db_connect()->query("SELECT * FROM {$resource} WHERE id = ? FOR UPDATE", [$id])->getRowArray();
        if (! $row || (! $deleted && $row['deleted_at']) || ($version !== null && (int) $row['version'] !== $version)) {
            throw new DomainException('Bản ghi đã thay đổi, đã xóa hoặc không tồn tại. Vui lòng tải lại.');
        }
        return $row;
    }
    private function nextCode(string $key): string
    {
        $db = db_connect();
        $row = $db->query('SELECT next_value FROM document_sequences WHERE `key` = ? FOR UPDATE', [$key])->getRowArray();
        $db->table('document_sequences')->where('key', $key)->set('next_value', 'next_value + 1', false)->update();
        return $key . str_pad((string) $row['next_value'], 6, '0', STR_PAD_LEFT);
    }
    private function insert(string $resource, array $input, int $actor): int
    {
        $data = $this->validated($resource, $input);
        if ($resource !== 'guardians') { $data['code'] = $this->nextCode($resource === 'students' ? 'HS' : 'LH'); }
        $data += ['created_by' => $actor, 'updated_by' => $actor, 'version' => 1];
        $model = new (self::MODELS[$resource])();
        $id = (int) $model->insert($data);
        (new AuditService())->record($actor, $resource . '.created', $resource, $id, null, ['version' => 1, 'code' => $data['code'] ?? null]);
        return $id;
    }
    public function create(string $resource, array $input, int $actor): array
    {
        return $this->transaction($actor, function () use ($resource, $input, $actor) {
            foreach (['relationship', 'parent_username'] as $key) {
                if (isset($input[$key]) && ! is_string($input[$key])) { throw new DomainException('Dữ liệu liên kết không hợp lệ.'); }
            }
            if ($resource === 'students' && ! empty($input['guardian_id']) && (! empty($input['guardian_name']) || ! empty($input['guardian_phone']) || ! empty($input['parent_username']))) {
                throw new DomainException('Chỉ chọn người giám hộ đã có hoặc tạo mới; không nhập đồng thời cả hai.');
            }
            $id = $this->insert($resource, $input, $actor);
            $credential = null;
            if ($resource === 'guardians' && ! empty($input['user_id'])) { $this->setGuardianUser($id, $this->inputId($input, 'user_id'), $actor); }
            if ($resource === 'students') {
                if (! empty($input['guardian_id'])) {
                    $this->linkInside($id, $this->inputId($input, 'guardian_id'), (string) ($input['relationship'] ?? ''), $actor);
                } elseif (! empty($input['guardian_name'])) {
                    $guardian = $this->insert('guardians', ['full_name' => $input['guardian_name'], 'phone' => $input['guardian_phone'] ?? ''], $actor);
                    if (! empty($input['parent_username'])) {
                        if (! is_string($input['parent_username'])) { throw new DomainException('Tên đăng nhập phụ huynh không hợp lệ.'); }
                        $result = (new UserService())->create(['username' => $input['parent_username'], 'display_name' => $input['guardian_name'], 'role' => 'parent'], $actor);
                        $this->setGuardianUser($guardian, (int) $result['user']->id, $actor);
                        $credential = ['username' => $result['user']->username, 'password' => $result['password']];
                    }
                    $this->linkInside($id, $guardian, (string) ($input['relationship'] ?? ''), $actor);
                } elseif (! empty($input['parent_username']) || ! empty($input['guardian_phone'])) {
                    throw new DomainException('Hãy nhập họ tên và số điện thoại người giám hộ trước.');
                }
                if (! empty($input['course_package_id'])) {
                    (new PackageService())->register($id, $input + ['starts_on' => $input['started_on']], $actor);
                } else {
                    $slots = $input['class_ids'] ?? (! empty($input['class_id']) ? [$input['class_id']] : []);
                    if (! is_array($slots) || count($slots) > 30) { throw new DomainException('Chọn tối đa 30 ca học.'); }
                    foreach (array_unique($slots) as $slot) { $this->enrollInside($id, PackageService::integer($slot, 1, PHP_INT_MAX), $input['started_on'], null, $actor); }
                }
            }
            if ($resource === 'classes') {
                $this->assignInside($id, empty($input['teacher_id']) ? $actor : $this->inputId($input, 'teacher_id'), $input['starts_on'], $actor);
                (new ScheduleService())->replace($id, $input, $actor);
            }
            return ['id' => $id, 'credential' => $credential];
        });
    }
    private function inputId(array $input, string $key): int
    {
        if (! isset($input[$key]) || (! is_string($input[$key]) && ! is_int($input[$key])) || ! ctype_digit((string) $input[$key]) || (int) $input[$key] <= 0) {
            throw new DomainException('Lựa chọn liên kết không hợp lệ.');
        }
        return (int) $input[$key];
    }
    public function update(string $resource, int $id, array $input, int $actor): void
    {
        $this->transaction($actor, function () use ($resource, $id, $input, $actor) {
            $before = $this->row($resource, $id, $this->inputId($input, 'version'));
            $data = $this->validated($resource, $input);
            if ($resource === 'classes' && ! array_key_exists('expected_sessions', $input)) { $data['expected_sessions'] = $before['expected_sessions']; }
            if ($resource === 'students' && $data['status'] !== 'active' && $this->hasActive('student_id', $id)) {
                throw new DomainException('Học sinh còn ghi danh đang học. Hãy rút/chốt ghi danh trước khi đổi trạng thái.');
            }
            if ($resource === 'students' && db_connect()->table('enrollments')->where('student_id', $id)->where('starts_on <', $data['started_on'])->countAllResults()) {
                throw new DomainException('Ngày bắt đầu học không được sau lịch sử ghi danh đã lưu.');
            }
            if ($resource === 'classes') {
                if ($data['status'] === 'completed' && $this->hasActive('class_id', $id)) { throw new DomainException('Hãy kết thúc các ghi danh trước khi kết thúc lớp.'); }
                $all = db_connect()->table('enrollments')->where('class_id', $id)->get()->getResultArray();
                foreach ($all as $e) {
                    if ($e['starts_on'] < $data['starts_on'] || ($data['ends_on'] && (! $e['ends_on'] || $e['ends_on'] > date('Y-m-d', strtotime($data['ends_on'] . ' +1 day'))))) {
                        throw new DomainException('Khoảng ngày mới không bao phủ lịch sử ghi danh của lớp.');
                    }
                }
                if ($data['capacity']) { $this->capacity($all, (int) $data['capacity']); }
            }
            $data += ['version' => (int) $before['version'] + 1, 'updated_by' => $actor];
            (new (self::MODELS[$resource])())->update($id, $data);
            if ($resource === 'classes') {
                (new ScheduleService())->replace($id, $input, $actor);
                if ($data['status'] === 'active') { (new ScheduleService())->checkTeacher($id); }
            }
            if ($resource === 'guardians') { $this->setGuardianUser($id, empty($input['user_id']) ? null : $this->inputId($input, 'user_id'), $actor); }
            (new AuditService())->record($actor, $resource . '.updated', $resource, $id, ['version' => $before['version']], ['version' => $data['version'], 'changed_fields' => array_keys($data)]);
        });
    }
    private function hasActive(string $key, int $id): bool
    {
        return db_connect()->table('enrollments')->where($key, $id)->where('status', 'active')
            ->groupStart()->where('ends_on', null)->orWhere('ends_on >', date('Y-m-d'))->groupEnd()->countAllResults() > 0;
    }
    public function lifecycle(string $resource, int $id, string $action, int $version, string $reason, int $actor): void
    {
        $this->transaction($actor, function () use ($resource, $id, $action, $version, $reason, $actor) {
            if (! in_array($action, ['delete', 'restore'], true) || trim($reason) === '' || mb_strlen($reason) > 1000) { throw new DomainException('Hãy nhập lý do hợp lệ (tối đa 1000 ký tự).'); }
            $row = $this->row($resource, $id, $version, true);
            if (($action === 'delete') === (bool) $row['deleted_at']) { throw new DomainException('Trạng thái bản ghi đã thay đổi.'); }
            if ($action === 'delete') {
                if (($resource === 'students' && $this->hasActive('student_id', $id)) || ($resource === 'classes' && $this->hasActive('class_id', $id))) {
                    throw new DomainException('Bản ghi còn ghi danh đang học. Hãy xử lý các ghi danh trước khi xóa mềm.');
                }
                if ($resource === 'guardians' && db_connect()->table('student_guardians')->where('guardian_id', $id)->where('revoked_at', null)->countAllResults()) {
                    throw new DomainException('Người giám hộ còn liên kết học sinh. Hãy hủy liên kết trước khi xóa mềm.');
                }
            }
            $data = ['deleted_at' => $action === 'delete' ? gmdate('Y-m-d H:i:s') : null, 'deleted_by' => $action === 'delete' ? $actor : null,
                'delete_reason' => $action === 'delete' ? $reason : null, 'version' => $version + 1, 'updated_by' => $actor];
            (new (self::MODELS[$resource])())->withDeleted()->update($id, $data);
            if ($resource === 'classes' && $action === 'restore' && $row['status'] === 'active') { (new ScheduleService())->checkTeacher($id); }
            (new AuditService())->record($actor, $resource . '.' . $action, $resource, $id, ['version' => $version], ['version' => $version + 1], $reason);
        });
    }
    private function setGuardianUser(int $id, ?int $userId, int $actor): void
    {
        $before = db_connect()->table('guardians')->where('id', $id)->get()->getRowArray();
        if (($before['user_id'] === null && $userId === null) || ($userId !== null && (int) $before['user_id'] === $userId)) { return; }
        if ($userId) {
            $user = (new UserModel())->find($userId);
            if (! $user || ! $user->active || $user->isBanned() || ! $user->inGroup('parent')) { throw new DomainException('Chỉ liên kết tài khoản phụ huynh đang hoạt động.'); }
            if (db_connect()->table('guardians')->where('user_id', $userId)->where('id !=', $id)->countAllResults()) { throw new DomainException('Tài khoản đã gắn với người giám hộ khác, kể cả trong Đã xóa.'); }
        }
        db_connect()->table('guardians')->where('id', $id)->update(['user_id' => $userId]);
        foreach (array_unique(array_filter([$before['user_id'], $userId])) as $uid) {
            db_connect()->table('user_security')->where('user_id', $uid)->set('version', 'version + 1', false)->update();
        }
        (new AuditService())->record($actor, 'guardians.account_linked', 'guardians', $id, ['user_id' => $before['user_id']], ['user_id' => $userId]);
    }
    private function linkInside(int $student, int $guardian, string $relationship, int $actor): void
    {
        $this->row('students', $student);
        $this->row('guardians', $guardian);
        if (trim($relationship) === '' || mb_strlen($relationship) > 50) { throw new DomainException('Hãy nhập quan hệ với học sinh (tối đa 50 ký tự).'); }
        $db = db_connect();
        $old = $db->table('student_guardians')->where(['student_id' => $student, 'guardian_id' => $guardian])->get()->getRowArray();
        if ($old && ! $old['revoked_at']) { throw new DomainException('Người giám hộ đã được liên kết với học sinh này.'); }
        $data = ['relationship' => trim($relationship), 'linked_at' => gmdate('Y-m-d H:i:s'), 'revoked_at' => null];
        if ($old) { $db->table('student_guardians')->where('id', $old['id'])->update($data); }
        else { $db->table('student_guardians')->insert($data + ['student_id' => $student, 'guardian_id' => $guardian, 'is_primary' => 0]); }
        (new AuditService())->record($actor, 'students.guardian_linked', 'students', $student, null, ['guardian_id' => $guardian]);
    }
    public function addStudentParent(int $student, array $input, int $actor): ?array
    {
        return $this->transaction($actor, function () use ($student, $input, $actor) {
            $this->row('students', $student);
            $guardian = empty($input['guardian_id']) ? 0 : $this->inputId($input, 'guardian_id');
            if ($guardian) {
                $g = $this->row('guardians', $guardian);
            } else {
                $phone = preg_replace('/[\s().-]+/', '', $input['phone'] ?? '');
                if (db_connect()->table('guardians')->where('phone', $phone)->where('deleted_at', null)->countAllResults()) {
                    throw new DomainException('Số điện thoại đã có hồ sơ. Hãy chọn phụ huynh đã có để tránh tạo trùng.');
                }
                $guardian = $this->insert('guardians', ['full_name' => $input['full_name'] ?? '', 'phone' => $phone], $actor);
                $g = $this->row('guardians', $guardian);
            }
            $credential = null;
            if (($input['create_account'] ?? '') === '1' && empty($g['user_id'])) {
                $username = trim($input['username'] ?? '');
                if ($username === '') $username = 'ph.' . preg_replace('/\D/', '', $g['phone']);
                $result = (new UserService())->create(['username' => $username, 'display_name' => $g['full_name'], 'role' => 'parent'], $actor);
                $this->setGuardianUser($guardian, (int) $result['user']->id, $actor);
                $credential = ['username' => $result['user']->username, 'password' => $result['password']];
            }
            $this->linkInside($student, $guardian, $input['relationship'] ?? '', $actor);
            return $credential;
        });
    }
    public function linkGuardian(int $student, int $guardian, string $relationship, bool $revoke, string $reason, int $actor): void
    {
        $this->transaction($actor, function () use ($student, $guardian, $relationship, $revoke, $reason, $actor) {
            if (! $revoke) { $this->linkInside($student, $guardian, $relationship, $actor); return; }
            $this->row('students', $student);
            $this->row('guardians', $guardian);
            if (trim($reason) === '' || mb_strlen($reason) > 1000) { throw new DomainException('Cần lý do hủy liên kết.'); }
            $db = db_connect();
            $row = $db->table('student_guardians')->where(['student_id' => $student, 'guardian_id' => $guardian, 'revoked_at' => null])->get()->getRowArray();
            if (! $row) { throw new DomainException('Liên kết không còn hiệu lực.'); }
            $db->table('student_guardians')->where('id', $row['id'])->update(['revoked_at' => gmdate('Y-m-d H:i:s')]);
            (new AuditService())->record($actor, 'students.guardian_revoked', 'students', $student, null, ['guardian_id' => $guardian], $reason);
        });
    }
    private function capacity(array $enrollments, int $limit): void
    {
        $events = [];
        foreach ($enrollments as $e) {
            if ($e['ends_on'] && $e['ends_on'] <= $e['starts_on']) { continue; }
            $events[] = [$e['starts_on'], 1]; if ($e['ends_on']) { $events[] = [$e['ends_on'], -1]; }
        }
        usort($events, static fn ($a, $b) => $a[0] <=> $b[0] ?: $a[1] <=> $b[1]);
        $count = 0;
        foreach ($events as [, $delta]) { $count += $delta; if ($count > $limit) { throw new DomainException('Khoảng ghi danh vượt sĩ số tối đa của lớp.'); } }
    }
    private function enrollInside(int $student, int $class, string $start, ?string $end, int $actor, bool $specificDay = false): int
    {
        $s = $this->row('students', $student);
        $c = $this->row('classes', $class);
        $v = service('validation', null, false);
        if (! $v->check($start, 'required|valid_date[Y-m-d]') || ($end && (! $v->check($end, 'valid_date[Y-m-d]') || $end <= $start))) {
            throw new DomainException('Khoảng ghi danh không hợp lệ. Ngày cuối phải từ ngày bắt đầu trở đi.');
        }
        if ($s['status'] !== 'active' || $c['status'] !== 'active' || $start < $s['started_on'] || $start < $c['starts_on']) { throw new DomainException('Học sinh/lớp phải đang hoạt động và ngày ghi danh phải thuộc thời gian học.'); }
        $classEnd = $c['ends_on'] ? date('Y-m-d', strtotime($c['ends_on'] . ' +1 day')) : null;
        $end ??= $classEnd;
        if ($classEnd && ($start >= $classEnd || ! $end || $end > $classEnd)) { throw new DomainException('Khoảng ghi danh nằm ngoài ngày học của lớp.'); }
        if ($specificDay) { $this->checkDayConflict($student, $class, $start, (new ScheduleService())->occurrence($class, $start)); }
        else { (new ScheduleService())->checkStudentSlots($student, [$class], $start, $end); }
        $all = db_connect()->table('enrollments')->where('class_id', $class)->get()->getResultArray();
        foreach ($all as $e) {
            if ($e['ends_on'] && $e['ends_on'] <= $e['starts_on']) { continue; }
            if ((int) $e['student_id'] === $student && (! $e['ends_on'] || $start < $e['ends_on']) && (! $end || $e['starts_on'] < $end)) { throw new DomainException('Học sinh đã có ghi danh trùng khoảng ngày trong lớp này.'); }
        }
        $data = ['student_id' => $student, 'class_id' => $class, 'starts_on' => $start, 'ends_on' => $end, 'status' => 'active',
            'created_at' => gmdate('Y-m-d H:i:s'), 'updated_at' => gmdate('Y-m-d H:i:s'), 'created_by' => $actor, 'updated_by' => $actor, 'version' => 1];
        if ($c['capacity']) { $this->capacity([...$all, $data], (int) $c['capacity']); }
        db_connect()->table('enrollments')->insert($data);
        $id = (int) db_connect()->insertID();
        (new AuditService())->record($actor, 'enrollments.created', 'enrollments', $id, null, ['student_id' => $student, 'class_id' => $class, 'starts_on' => $start, 'ends_on' => $end]);
        return $id;
    }
    public function enroll(int $student, int $class, string $start, ?string $lastDay, int $actor): int
    {
        if ($lastDay && ! service('validation', null, false)->check($lastDay, 'valid_date[Y-m-d]')) { throw new DomainException('Ngày học cuối không hợp lệ.'); }
        $end = $lastDay ? date('Y-m-d', strtotime($lastDay . ' +1 day')) : null;
        return $this->transaction($actor, fn () => $this->enrollInside($student, $class, $start, $end, $actor));
    }
    public function enrollMany(int $student, array $input, int $actor): void
    {
        $this->transaction($actor, function () use ($student, $input, $actor) {
            $start = PackageService::day($input['starts_on'] ?? null);
            $classes = $input['class_ids'] ?? null;
            if (! is_array($classes) || ! $classes || count($classes) > 30) { throw new DomainException('Chọn từ 1 đến 30 ca học.'); }
            $classes = array_unique(array_map(fn ($id) => PackageService::integer($id, 1, PHP_INT_MAX), $classes));
            $s = $this->row('students', $student);
            if ($s['status'] !== 'active' || $start < $s['started_on']) { throw new DomainException('Học sinh phải đang học; ngày xếp ca không trước ngày bắt đầu học.'); }
            (new ScheduleService())->checkStudentSlots($student, $classes, $start);
            foreach ($classes as $class) {
                $c = $this->row('classes', $class);
                if ($c['status'] !== 'active' || $start < $c['starts_on'] || ($c['ends_on'] && $start > $c['ends_on'])) { throw new DomainException('Ca chưa mở hoặc không hoạt động vào ngày đã chọn.'); }
                $exists = db_connect()->table('enrollments')->where(['student_id' => $student, 'class_id' => $class, 'status' => 'active'])
                    ->where('starts_on <=', $start)->groupStart()->where('ends_on', null)->orWhere('ends_on >', $start)->groupEnd()->countAllResults();
                if (! $exists) { $this->enrollInside($student, $class, $start, null, $actor); }
            }
        });
    }

    public function bookDates(int $student, array $input, int $actor): void
    {
        $this->transaction($actor, function () use ($student, $input, $actor) {
            $s = $this->row('students', $student);
            if ($s['status'] !== 'active') { throw new DomainException('Học sinh phải đang học để xếp lịch.'); }
            $groups = $input['bookings'] ?? []; $cancel = $input['cancel'] ?? [];
            if (! is_array($groups) || count($groups) > 30 || ! is_array($cancel) || count($cancel) > 100) { throw new DomainException('Lượt xếp lịch quá lớn. Chọn tối đa 30 ngày / 100 ca.'); }
            $count = 0;
            foreach ($cancel as $id => $version) {
                $this->cancelBookingInside($student, PackageService::integer($id, 1, PHP_INT_MAX), PackageService::integer($version, 1, PHP_INT_MAX), PackageService::reason($input['reason'] ?? null), $actor);
                ++$count;
            }
            foreach ($groups as $g) {
                if (! is_array($g) || ! is_array($g['class_ids'] ?? [])) { throw new DomainException('Danh sách ca theo ngày không hợp lệ.'); }
                $classes = array_unique(array_map(fn ($id) => PackageService::integer($id, 1, PHP_INT_MAX), $g['class_ids'] ?? []));
                if (! $classes) { continue; }
                $day = PackageService::day($g['day'] ?? null);
                if ($day < date('Y-m-d') || $day < $s['started_on']) { throw new DomainException('Chỉ đặt lịch từ hôm nay và từ ngày bắt đầu học trở đi.'); }
                if ((new LearningOperationsService())->held($student,$day)) throw new DomainException('Học sinh đang bảo lưu vào ngày đã chọn.');
                foreach ($classes as $class) {
                    if (++$count > 100) { throw new DomainException('Chọn tối đa 100 ca mỗi lần.'); }
                    $slot = (new ScheduleService())->occurrence($class, $day);
                    $existing = db_connect()->table('enrollments')->where(['student_id' => $student, 'class_id' => $class])->where('starts_on <=', $day)
                        ->groupStart()->where('ends_on', null)->orWhere('ends_on >', $day)->groupEnd()->countAllResults();
                    if ($existing) { continue; }
                    if ($slot['starts_at'] <= gmdate('Y-m-d H:i:s')) { throw new DomainException('Ca đã bắt đầu. Hãy chọn khung giờ/ngày khác.'); }
                    $this->enrollInside($student, $class, $day, date('Y-m-d', strtotime($day . ' +1 day')), $actor, true);
                }
            }
            if (! $count) { throw new DomainException('Chọn ít nhất một ca để đặt, hoặc chọn lịch cần hủy.'); }
        });
    }

    private function checkDayConflict(int $student, int $class, string $day, array $slot): void
    {
        $db = db_connect();
        $other = $db->table('enrollments')->select('class_id')->where('student_id', $student)->where('class_id !=', $class)->where('starts_on <=', $day)
            ->groupStart()->where('ends_on', null)->orWhere('ends_on >', $day)->groupEnd()->distinct()->get()->getResultArray();
        foreach ($other as $e) {
            $actual = $db->table('teaching_sessions')->where(['class_id' => $e['class_id'], 'session_date' => $day])->get()->getRowArray();
            if ($actual && $actual['status'] === 'cancelled') { continue; }
            if (! $actual) {
                try { $actual = (new ScheduleService())->occurrence((int) $e['class_id'], $day); }
                catch (DomainException) { continue; }
            }
            if ($slot['starts_at'] < $actual['ends_at'] && $slot['ends_at'] > $actual['starts_at']) { throw new DomainException('Học sinh đã có ca khác trùng giờ vào ngày ' . ec_day($day) . '.'); }
        }
    }

    private function cancelBookingInside(int $student, int $id, int $version, string $reason, int $actor): void
    {
        $db = db_connect();
        $e = $db->query('SELECT * FROM enrollments WHERE id=? AND student_id=? FOR UPDATE', [$id, $student])->getRowArray();
        if ($e && $e['status'] === 'withdrawn' && $e['ends_on'] === $e['starts_on'] && (int) $e['version'] === $version + 1 && (int) $e['updated_by'] === $actor && $e['notes'] === $reason) { return; }
        if (! $e || $e['status'] !== 'active' || (int) $e['version'] !== $version || $e['ends_on'] !== date('Y-m-d', strtotime($e['starts_on'] . ' +1 day')) || $e['starts_on'] < date('Y-m-d')) {
            throw new DomainException('Lịch đã thay đổi hoặc không phải lịch một ngày còn hiệu lực. Lịch lặp tuần dùng thao tác Ngừng ca tại hồ sơ.');
        }
        $session = $db->table('teaching_sessions')->where(['class_id' => $e['class_id'], 'session_date' => $e['starts_on']])->get()->getRowArray();
        $slot = $session ?? (new ScheduleService())->occurrence((int) $e['class_id'], $e['starts_on']);
        if (($slot['status'] ?? '') !== 'cancelled' && $slot['starts_at'] <= gmdate('Y-m-d H:i:s')) { throw new DomainException('Ca đã bắt đầu, không thể hủy lịch để thay đổi điểm danh.'); }
        if ($session && $db->table('attendance_records')->where(['session_id' => $session['id'], 'student_id' => $student])->countAllResults()) { throw new DomainException('Lịch đã có điểm danh; hãy xử lý điểm danh, không hủy ghi danh.'); }
        $data = ['status' => 'withdrawn', 'ends_on' => $e['starts_on'], 'version' => $version + 1, 'notes' => $reason, 'updated_by' => $actor, 'updated_at' => gmdate('Y-m-d H:i:s')];
        $db->table('enrollments')->where('id', $id)->update($data);
        (new AuditService())->record($actor, 'enrollments.booking_cancelled', 'enrollments', $id, $e, $data, $reason);
    }

    public function withdraw(int $enrollment, int $student, int $version, string $lastDay, string $reason, int $actor): void
    {
        // shortcut: GĐ2a chưa có chứng từ; GĐ3 phải nối quyết toán trước khi rút/chuyển/bảo lưu.
        $this->transaction($actor, function () use ($enrollment, $student, $version, $lastDay, $reason, $actor) {
            $this->row('students', $student);
            $db = db_connect();
            $e = $db->query('SELECT * FROM enrollments WHERE id = ? AND student_id = ? FOR UPDATE', [$enrollment, $student])->getRowArray();
            if (! $e || $e['status'] !== 'active' || (int) $e['version'] !== $version || ! service('validation', null, false)->check($lastDay, 'required|valid_date[Y-m-d]')
                || $lastDay < $e['starts_on'] || trim($reason) === '' || mb_strlen($reason) > 1000) { throw new DomainException('Ghi danh đã thay đổi hoặc ngày/lý do rút không hợp lệ.'); }
            $end = date('Y-m-d', strtotime($lastDay . ' +1 day'));
            if ($db->table('attendance_records a')->join('teaching_sessions t', 't.id=a.session_id')->where('a.student_id', $student)->where('t.class_id', $e['class_id'])->where('t.session_date >', $lastDay)->countAllResults()) {
                throw new DomainException('Không thể rút trước ngày đã điểm danh. Hãy kiểm tra lại lịch sử buổi học.');
            }
            if ($e['ends_on'] && $end > $e['ends_on']) { throw new DomainException('Ngày rút không được sau ngày học cuối đã đăng ký.'); }
            $db->table('enrollments')->where('id', $enrollment)->update(['status' => 'withdrawn', 'ends_on' => $end, 'notes' => $reason, 'version' => $version + 1, 'updated_by' => $actor, 'updated_at' => gmdate('Y-m-d H:i:s')]);
            (new AuditService())->record($actor, 'enrollments.withdrawn', 'enrollments', $enrollment, ['ends_on' => $e['ends_on']], ['ends_on' => $end], $reason);
        });
    }
    private function assignInside(int $class, int $userId, string $start, int $actor): void
    {
        $c = $this->row('classes', $class);
        $user = (new UserModel())->find($userId);
        if (! $user || ! $user->active || $user->isBanned() || ! $user->inGroup('owner', 'teacher') || ! service('validation', null, false)->check($start, 'required|valid_date[Y-m-d]') || $start < $c['starts_on'] || ($c['ends_on'] && $start > $c['ends_on'])) {
            throw new DomainException('Giáo viên hoặc ngày phân công không hợp lệ.');
        }
        if (db_connect()->table('class_teachers')->where(['class_id' => $class, 'user_id' => $userId])->groupStart()->where('ends_on', null)->orWhere('ends_on >', $start)->groupEnd()->countAllResults()) { throw new DomainException('Giáo viên đã có phân công trùng khoảng ngày trong lớp.'); }
        db_connect()->table('class_teachers')->insert(['class_id' => $class, 'user_id' => $userId, 'starts_on' => $start, 'ends_on' => null, 'is_primary' => 1]);
        (new ScheduleService())->checkTeacher($class);
        (new AuditService())->record($actor, 'classes.teacher_assigned', 'classes', $class, null, ['user_id' => $userId]);
    }
    public function assignTeacher(int $class, int $userId, string $start, int $actor): void
    {
        $this->transaction($actor, fn () => $this->assignInside($class, $userId, $start, $actor));
    }
    public function unassignTeacher(int $class, int $assignment, string $lastDay, string $reason, int $actor): void
    {
        $this->transaction($actor, function () use ($class, $assignment, $lastDay, $reason, $actor) {
            $this->row('classes', $class);
            $db = db_connect();
            $row = $db->table('class_teachers')->where(['id' => $assignment, 'class_id' => $class])->get()->getRowArray();
            if (! $row || $row['ends_on'] || ! service('validation', null, false)->check($lastDay, 'required|valid_date[Y-m-d]') || $lastDay < $row['starts_on'] || trim($reason) === '' || mb_strlen($reason) > 1000) {
                throw new DomainException('Ngày kết thúc phân công hoặc lý do chưa hợp lệ.');
            }
            $db->table('class_teachers')->where('id', $assignment)->update(['ends_on' => date('Y-m-d', strtotime($lastDay . ' +1 day'))]);
            (new AuditService())->record($actor, 'classes.teacher_unassigned', 'classes', $class, null, ['assignment_id' => $assignment], $reason);
        });
    }
}
