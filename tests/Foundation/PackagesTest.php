<?php

use App\Services\AttendanceService;
use App\Services\PackageService;
use App\Services\ScheduleService;
use App\Services\StudentImportService;
use App\Services\TrainingService;
use App\Services\UserService;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

final class PackagesTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    protected $namespace = null;
    protected $DBGroup = 'tests';
    private int $owner;
    private int $student;
    private int $class;
    private int $template;
    private int $package;
    private PackageService $packages;

    protected function setUp(): void
    {
        if (config('Database')->tests['database'] !== 'educenter_test') { throw new RuntimeException('Isolated DB required.'); }
        parent::setUp();
        $user = (new UserService())->bootstrap('owner.test', 'Chủ thử', 'F4!mT9qR2#vK7sL5');
        $this->owner = (int) $user->id;
        $this->packages = new PackageService();
        $t = new TrainingService();
        $this->class = $t->create('classes', ['name' => 'Ca mỗi ngày', 'subject_name' => 'Anh', 'learning_mode' => 'group', 'starts_on' => '2026-01-01', 'status' => 'active',
            'weekdays' => [1,2,3,4,5,6,7], 'starts_time' => '09:00', 'ends_time' => '10:00'], $this->owner)['id'];
        $this->student = $t->create('students', ['full_name' => 'Học sinh A', 'started_on' => '2026-01-01', 'status' => 'active'], $this->owner)['id'];
        $this->template = $this->packages->save(null, ['name' => '24 buổi', 'price' => '2400000', 'total_sessions' => 24, 'excused_allowance' => 3, 'unexcused_allowance' => 2], $this->owner);
        $this->package = $this->packages->register($this->student, $this->registration(), $this->owner);
    }

    private function registration(array $extra = []): array
    {
        return $extra + ['course_package_id' => $this->template, 'starts_on' => '2026-01-01', 'approve_activation' => '1', 'activation_reason' => 'Cho học trước',
            'class_ids' => [$this->class], 'request_key' => bin2hex(random_bytes(16))];
    }
    private function session(int $day): int { return (new ScheduleService())->open($this->class, '2026-01-' . str_pad((string) $day, 2, '0', STR_PAD_LEFT), $this->owner); }
    private function mark(int $day, string $status, ?int $package = null, string $reason = '', ?int $actor = null): int
    {
        $id = $this->session($day);
        $v = $this->db->table('attendance_records')->where(['session_id' => $id, 'student_id' => $this->student])->get()->getRow('version') ?? 0;
        (new AttendanceService())->save($id, ['reason' => $reason, 'rows' => [$this->student => ['status' => $status, 'package_id' => $package ?? $this->package, 'version' => $v]]], $actor ?? $this->owner);
        return $id;
    }
    private function remaining(?int $p = null): int
    {
        $rows = array_column($this->packages->balances($this->student), null, 'id');
        return (int) $rows[$p ?? $this->package]['remaining'];
    }
    private function rejects(callable $fn): void
    {
        try { $fn(); $this->fail('Must reject invalid operation.'); } catch (DomainException $e) { $this->assertNotSame('', $e->getMessage()); }
    }
    public function testCrossTypeViolationLatchesAcrossAllFollowingAbsences(): void
    {
        $this->mark(1, 'unexcused'); $this->mark(2, 'unexcused'); $this->mark(3, 'unexcused'); $this->mark(4, 'excused');
        $this->assertSame(22, $this->remaining());
        $this->assertSame(['0','0','1','1'], array_map('strval', array_column($this->db->table('attendance_records')->orderBy('id')->get()->getResultArray(), 'charged')));
        $this->assertSame('excused', $this->db->table('attendance_records')->orderBy('id', 'DESC')->get()->getRow('status'));
    }
    public function testChronologyAndCorrectionsAppendLedgerDifferences(): void
    {
        $this->mark(4, 'excused'); $this->mark(3, 'unexcused'); $this->mark(1, 'unexcused'); $this->mark(2, 'unexcused');
        $this->assertSame(22, $this->remaining());
        $before = $this->db->table('package_entries')->countAllResults();
        $this->mark(1, 'present', null, 'Sửa nhầm loại nghỉ');
        $this->assertSame(23, $this->remaining());
        $this->assertGreaterThan($before, $this->db->table('package_entries')->countAllResults());
        $this->assertSame(2, $this->db->table('package_entries')->where('delta', -1)->countAllResults());
    }
    public function testZeroAllowanceTriggersAtFirstAbsenceAndPackagesRemainIndependent(): void
    {
        $this->packages->save($this->template, ['version' => 1, 'name' => '8 buổi', 'price' => 800000, 'total_sessions' => 8, 'excused_allowance' => 0, 'unexcused_allowance' => 0], $this->owner);
        $p = $this->packages->register($this->student, $this->registration(), $this->owner);
        $this->mark(1, 'excused', $p); $this->mark(2, 'excused');
        $this->assertSame(7, $this->remaining($p)); $this->assertSame(24, $this->remaining());
        $snap = $this->db->table('student_packages')->where('id', $this->package)->get()->getRowArray();
        $this->assertSame(2400000, (int) $snap['price']); $this->assertSame(3, (int) $snap['excused_allowance']);
    }
    public function testSaveRetryDoesNotDoubleChargeAndVersionConflictRejects(): void
    {
        $id = $this->mark(1, 'present'); $this->mark(1, 'present');
        $this->assertSame(23, $this->remaining());
        $this->assertSame(1, $this->db->table('package_entries')->countAllResults());
        $this->rejects(fn () => (new AttendanceService())->save($id, ['reason' => 'Sửa', 'rows' => [$this->student => ['status' => 'late', 'package_id' => $this->package, 'version' => 0]]], $this->owner));
        $this->assertSame('present', $this->db->table('attendance_records')->get()->getRow('status'));
    }
    public function testExhaustedPackageRollsBackAllAttendanceAndAudit(): void
    {
        $this->packages->save($this->template, ['version' => 1, 'name' => '1 buổi', 'price' => 100000, 'total_sessions' => 1, 'excused_allowance' => 0, 'unexcused_allowance' => 0], $this->owner);
        $p = $this->packages->register($this->student, $this->registration(), $this->owner);
        $this->mark(1, 'present', $p);
        $before = $this->db->table('audit_logs')->countAllResults();
        $id = $this->session(2); $before = $this->db->table('audit_logs')->countAllResults();
        $this->rejects(fn () => $this->mark(2, 'unexcused', $p));
        $this->assertSame(0, $this->remaining($p));
        $this->assertSame(0, $this->db->table('attendance_records')->where('session_id', $id)->countAllResults());
        $this->assertSame($before, $this->db->table('audit_logs')->countAllResults());
    }
    public function testCancellationRestoresCreditAndAbsenceQuota(): void
    {
        $id = $this->mark(1, 'unexcused'); $this->mark(2, 'unexcused'); $this->mark(3, 'unexcused'); $this->mark(4, 'excused');
        (new AttendanceService())->cancel($id, 1, 'Trung tâm nghỉ', $this->owner);
        $this->assertSame(24, $this->remaining());
        $this->rejects(fn () => $this->mark(1, 'present', null, 'Thử sửa buổi hủy'));
    }
    public function testChangingPackageRestoresOldLedgerAndChargesNewPackage(): void
    {
        $this->mark(1, 'present'); $p = $this->packages->register($this->student, $this->registration(), $this->owner);
        $this->mark(1, 'present', $p, 'Chọn sai gói');
        $this->assertSame(24, $this->remaining()); $this->assertSame(23, $this->remaining($p));
    }
    public function testRegistrationIsIdempotentAndRequiresExplicitActivation(): void
    {
        $r = $this->registration(); $a = $this->packages->register($this->student, $r, $this->owner);
        $this->assertSame($a, $this->packages->register($this->student, $r, $this->owner));
        $this->assertSame(1, $this->db->table('enrollments')->countAllResults());
        $this->rejects(fn () => $this->packages->register($this->student, $this->registration(['approve_activation' => '']), $this->owner));
    }
    public function testTemplateSoftDeleteKeepsIssuedPackagesAndRestoresSameCode(): void
    {
        $this->packages->lifecycle($this->template, 'delete', 1, 'Ngừng bán', $this->owner);
        $this->rejects(fn () => $this->packages->register($this->student, $this->registration(), $this->owner));
        $this->mark(1, 'present'); $this->assertSame(23, $this->remaining());
        $this->packages->lifecycle($this->template, 'restore', 2, 'Bán lại', $this->owner);
        $this->assertSame('KH000001', $this->packages->template($this->template)['code']);
    }
    public function testWeeklySlotsRejectTeacherConflictAndAllowAdjacentTime(): void
    {
        $t = new TrainingService();
        $this->rejects(fn () => $t->create('classes', ['name' => 'Trùng ca', 'subject_name' => 'Anh', 'learning_mode' => 'group', 'starts_on' => '2026-01-01', 'status' => 'active', 'weekdays' => [1], 'starts_time' => '09:30', 'ends_time' => '10:30'], $this->owner));
        $c = $t->create('classes', ['name' => 'Ca tiếp', 'subject_name' => 'Anh', 'learning_mode' => 'group', 'starts_on' => '2026-01-01', 'status' => 'active', 'weekdays' => [1], 'starts_time' => '10:00', 'ends_time' => '11:00'], $this->owner)['id'];
        $this->packages->register($this->student, $this->registration(['class_ids' => [$this->class, $c]]), $this->owner);
        $this->assertSame(2, $this->db->table('enrollments')->countAllResults());
        $this->assertSame($this->session(1), $this->session(1));
        $this->assertSame('2026-01-01 02:00:00', $this->db->table('teaching_sessions')->get()->getRow('starts_at'));
    }
    public function testDifferentTeachersStillCannotDoubleBookStudent(): void
    {
        $teacher = (new UserService())->create(['username' => 'teacher.other', 'display_name' => 'GV khác', 'role' => 'teacher'], $this->owner)['user'];
        $c = (new TrainingService())->create('classes', ['teacher_id' => $teacher->id, 'name' => 'Ca khác', 'subject_name' => 'Toán', 'learning_mode' => 'group', 'starts_on' => '2026-01-01', 'status' => 'active', 'weekdays' => [1], 'starts_time' => '09:30', 'ends_time' => '10:30'], $this->owner)['id'];
        $before = $this->db->table('student_packages')->countAllResults();
        $this->rejects(fn () => $this->packages->register($this->student, $this->registration(['class_ids' => [$c]]), $this->owner));
        $this->assertSame($before, $this->db->table('student_packages')->countAllResults());
    }
    private function excel(array $rows): string
    {
        $book = new Spreadsheet(); $s = $book->getActiveSheet(); $s->fromArray(StudentImportService::HEADERS, null, 'A1');
        foreach ($rows as $i => $row) { foreach ($row as $j => $v) { $s->setCellValueExplicit([$j+1,$i+2], $v, str_starts_with((string) $v, '=') ? DataType::TYPE_FORMULA : DataType::TYPE_STRING); } }
        $path = tempnam(WRITEPATH . 'uploads', 'test-import-'); (new Xlsx($book))->save($path); $book->disconnectWorksheets(); return $path;
    }
    public function testExcelPreviewConfirmAndRetryCreateStudentPackageAndSlots(): void
    {
        $path = $this->excel([['Học sinh Excel', '2015-01-01', 'Trường mẫu', '6', '2026-01-01', 'Mẹ mẫu', '0900000001', 'Mẹ', 'KH000001', 'LH000001']]);
        try {
            $s = new StudentImportService(); $batch = $s->preview($path, $this->owner);
            $this->assertSame([], $batch['rows'][0]['errors']);
            $this->assertSame(1, $this->db->table('students')->countAllResults());
            $this->assertSame(1, $s->confirm($batch['token'], true, 'Nhập quyền học', $this->owner));
            $this->assertSame(1, $s->confirm($batch['token'], true, 'Gửi lại', $this->owner));
            $this->assertSame(2, $this->db->table('students')->countAllResults());
            $this->assertSame(2, $this->db->table('student_packages')->countAllResults());
            $this->assertSame('0900000001', $this->db->table('guardians')->get()->getRow('phone'));
        } finally { unlink($path); }
    }
    public function testExcelFormulaAndDuplicateRowsCannotConfirm(): void
    {
        $r = ['HS Excel', '2015-01-01', '', '', '2026-01-01', '', '', '', '', ''];
        $path = $this->excel([$r, $r, ['=1+1', '', '', '', '2026-01-01']]);
        try {
            $s = new StudentImportService(); $batch = $s->preview($path, $this->owner);
            $this->assertNotEmpty($batch['rows'][1]['errors']); $this->assertNotEmpty($batch['rows'][2]['errors']);
            $this->rejects(fn () => $s->confirm($batch['token'], true, 'Thử', $this->owner));
            $this->assertSame(1, $this->db->table('students')->countAllResults());
        } finally { unlink($path); }
    }
    public function testExcelRechecksCapacityAndRollsBackWholeBatch(): void
    {
        $this->db->table('classes')->where('id', $this->class)->update(['capacity' => 2]);
        $r = ['', '', '', '', '2026-01-01', '', '', '', '', 'LH000001'];
        $a = $r; $a[0] = 'HS Excel 1'; $b = $r; $b[0] = 'HS Excel 2'; $path = $this->excel([$a,$b]);
        try {
            $s = new StudentImportService(); $batch = $s->preview($path, $this->owner);
            $this->rejects(fn () => $s->confirm($batch['token'], false, '', $this->owner));
            $this->assertSame(1, $this->db->table('students')->countAllResults());
            $this->assertNull($s->get($batch['token'], $this->owner)['completed_at']);
        } finally { unlink($path); }
    }
    public function testScheduleRevisionKeepsOpenedSessionTimeAndRetainsOldRules(): void
    {
        $id = $this->session(1);
        (new TrainingService())->update('classes', $this->class, ['version' => 1, 'name' => 'Ca mới', 'subject_name' => 'Anh', 'learning_mode' => 'group',
            'starts_on' => '2026-01-01', 'status' => 'active', 'weekdays' => [1,3,5], 'starts_time' => '11:00', 'ends_time' => '12:00', 'schedule_from' => date('Y-m-d')], $this->owner);
        $this->assertSame('2026-01-01 02:00:00', $this->db->table('teaching_sessions')->where('id', $id)->get()->getRow('starts_at'));
        $this->assertSame(7, $this->db->table('class_schedules')->where('class_id', $this->class)->where('effective_to !=', null)->countAllResults());
        $this->assertSame(3, $this->db->table('class_schedules')->where('class_id', $this->class)->where('effective_to', null)->countAllResults());
    }
    public function testTeacherCanMarkOnlyAssignedClassAndCannotActivatePackages(): void
    {
        $teacher = (new UserService())->create(['username' => 'teacher.mark', 'display_name' => 'GV', 'role' => 'teacher'], $this->owner)['user'];
        (new TrainingService())->assignTeacher($this->class, (int) $teacher->id, '2026-01-01', $this->owner);
        $this->mark(1, 'present', null, '', (int) $teacher->id);
        $this->assertSame(23, $this->remaining());
        $this->rejects(fn () => $this->packages->register($this->student, $this->registration(), (int) $teacher->id));
        $other = (new UserService())->create(['username' => 'teacher.denied', 'display_name' => 'GV khác', 'role' => 'teacher'], $this->owner)['user'];
        try { $this->mark(2, 'present', null, '', (int) $other->id); $this->fail('Other class must be inaccessible.'); }
        catch (\CodeIgniter\Exceptions\PageNotFoundException) { $this->assertSame(23, $this->remaining()); }
    }
    public function testCannotWithdrawBeforeAttendanceOrSaveTruncatedForm(): void
    {
        $id = $this->mark(3, 'present');
        $e = $this->db->table('enrollments')->get()->getRowArray();
        $this->rejects(fn () => (new TrainingService())->withdraw((int) $e['id'], $this->student, (int) $e['version'], '2026-01-02', 'Rút lùi ngày', $this->owner));
        $this->rejects(fn () => (new AttendanceService())->save($id, ['roster_count' => 2, 'rows' => []], $this->owner));
        $this->assertSame(23, $this->remaining());
    }
    public function testOpenedSessionConflictStillBlocksAfterWeeklyScheduleChanges(): void
    {
        (new ScheduleService())->open($this->class, date('Y-m-d'), $this->owner);
        (new TrainingService())->update('classes', $this->class, ['version' => 1, 'name' => 'Ca đổi giờ', 'subject_name' => 'Anh', 'learning_mode' => 'group',
            'starts_on' => '2026-01-01', 'status' => 'active', 'weekdays' => [1,2,3,4,5,6,7], 'starts_time' => '11:00', 'ends_time' => '12:00', 'schedule_from' => date('Y-m-d')], $this->owner);
        $c = (new TrainingService())->create('classes', ['name' => 'Ca trùng buổi cũ', 'subject_name' => 'Anh', 'learning_mode' => 'group', 'starts_on' => date('Y-m-d'), 'status' => 'active',
            'weekdays' => [1,2,3,4,5,6,7], 'starts_time' => '09:30', 'ends_time' => '10:30'], $this->owner)['id'];
        $this->rejects(fn () => (new ScheduleService())->open($c, date('Y-m-d'), $this->owner));
        $this->assertSame(1, $this->db->table('teaching_sessions')->countAllResults());
    }
}
