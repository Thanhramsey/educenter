<?php

use App\Services\AttendanceService;
use App\Services\QuickScheduleService;
use App\Services\ScheduleService;
use App\Services\TrainingService;
use App\Services\UserService;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use CodeIgniter\Shield\Test\AuthenticationTesting;

final class FlexibleSchedulesTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;
    use AuthenticationTesting;
    protected $namespace = null;
    protected $DBGroup = 'tests';
    private int $owner;
    private int $student;
    private TrainingService $training;
    protected function setUp(): void
    {
        if (config('Database')->tests['database'] !== 'educenter_test') { throw new RuntimeException('Isolated DB required.'); }
        parent::setUp();
        $u = (new UserService())->bootstrap('owner.test', 'Chủ thử', 'F4!mT9qR2#vK7sL5'); $u->undoForcePasswordReset();
        $this->owner = (int) $u->id; $this->training = new TrainingService(); $this->student = $this->student();
    }
    private function student(): int
    {
        return $this->training->create('students', ['full_name' => 'HS lịch linh động', 'started_on' => '2026-01-01', 'status' => 'active'], $this->owner)['id'];
    }
    private function day(string $day = 'Monday'): string { return (new DateTimeImmutable('next ' . $day))->format('Y-m-d'); }
    private function payload(array $slots): array
    {
        return ['request_key' => bin2hex(random_bytes(16)), 'subject_name' => 'Mỹ thuật', 'starts_on' => date('Y-m-d'), 'capacity' => 1, 'slots' => $slots];
    }
    private function slot(string $start = '07:30', string $end = '09:00', int $weekday = 1): array { return ['weekday' => $weekday, 'starts_time' => $start, 'ends_time' => $end]; }
    private function create(string $start = '07:30', string $end = '09:00', int $weekday = 1): int
    {
        return (new QuickScheduleService())->create($this->payload([$this->slot($start, $end, $weekday)]), $this->owner)[0];
    }
    private function book(int $student, int $class, string $day): void
    {
        $this->training->bookDates($student, ['bookings' => [['day' => $day, 'class_ids' => [$class]]]], $this->owner);
    }
    private function rejects(callable $fn): void
    {
        try { $fn(); $this->fail('Must reject.'); } catch (DomainException $e) { $this->assertNotSame('', $e->getMessage()); }
    }
    public function testQuickNamesMultipleSlotsAndIdempotentBatch(): void
    {
        $input = $this->payload([$this->slot(), $this->slot('09:30', '11:00'), $this->slot('07:30', '09:00', 3), $this->slot('09:30', '11:00', 3) + ['name' => 'Tên tự chọn']]);
        $service = new QuickScheduleService(); $ids = $service->create($input, $this->owner);
        $this->assertCount(4, $ids); $this->assertSame($ids, $service->create($input, $this->owner));
        $rows = $this->db->table('classes')->orderBy('id')->get()->getResultArray();
        $this->assertSame('Mỹ thuật · Thứ 2 · 07:30–09:00', $rows[0]['name']); $this->assertSame('Tên tự chọn', $rows[3]['name']);
        $this->assertSame(4, $this->db->table('class_schedules')->countAllResults());
        $this->assertSame(1, $this->db->table('schedule_batches')->countAllResults());
        $input['slots'][0]['name'] = 'Đổi nội dung'; $this->rejects(fn () => $service->create($input, $this->owner));
        $this->assertSame(4, $this->db->table('classes')->countAllResults());
    }
    public function testQuickTeacherConflictRollsBackCodesAndAllRows(): void
    {
        $this->rejects(fn () => (new QuickScheduleService())->create($this->payload([$this->slot(), $this->slot('08:00', '10:00')]), $this->owner));
        $this->assertSame(0, $this->db->table('classes')->countAllResults()); $this->assertSame(0, $this->db->table('class_schedules')->countAllResults());
        $this->assertSame(0, $this->db->table('schedule_batches')->countAllResults());
        $this->assertSame(1, (int) $this->db->table('document_sequences')->where('key', 'LH')->get()->getRow('next_value'));
    }
    public function testQuickRejectsDuplicateDaysAndInvalidTimes(): void
    {
        $this->rejects(fn () => (new QuickScheduleService())->create($this->payload([$this->slot(), $this->slot()]), $this->owner));
        $this->rejects(fn () => (new QuickScheduleService())->create($this->payload([$this->slot('23:00', '01:00')]), $this->owner));
        $this->assertSame(0, $this->db->table('classes')->countAllResults());
    }
    public function testStudentBooksDifferentDaysWithoutRepeatingOrConsumingPackage(): void
    {
        $a = $this->create(); $b = $this->create('09:30', '11:00', 3);
        $input = ['bookings' => [['day' => $this->day(), 'class_ids' => [$a]], ['day' => $this->day('Wednesday'), 'class_ids' => [$b]]]];
        $this->training->bookDates($this->student, $input, $this->owner); $this->training->bookDates($this->student, $input, $this->owner);
        $this->assertSame(2, $this->db->table('enrollments')->countAllResults());
        $first = (new ScheduleService())->open($a, $this->day(), $this->owner);
        $next = (new ScheduleService())->open($a, date('Y-m-d', strtotime($this->day() . ' +7 days')), $this->owner);
        $this->assertCount(1, (new AttendanceService())->roster(['id' => $first, 'class_id' => $a, 'session_date' => $this->day()]));
        $this->assertCount(0, (new AttendanceService())->roster(['id' => $next, 'class_id' => $a, 'session_date' => date('Y-m-d', strtotime($this->day() . ' +7 days'))]));
        $this->assertSame(0, $this->db->table('student_packages')->countAllResults()); $this->assertSame(0, $this->db->table('package_entries')->countAllResults());
    }
    public function testCapacityAndAvailabilityArePerDate(): void
    {
        $c = $this->create(); $this->book($this->student, $c, $this->day()); $other = $this->student();
        $this->rejects(fn () => $this->book($other, $c, $this->day()));
        $this->book($other, $c, date('Y-m-d', strtotime($this->day() . ' +7 days')));
        $this->assertSame(0, (new ScheduleService())->available($this->day())[0]['remaining']);
        $this->assertSame(1, (new ScheduleService())->available(date('Y-m-d', strtotime($this->day() . ' +14 days')))[0]['remaining']);
    }
    public function testAtomicChangePreservesOldSeatIfNewSlotFullAndSupportsRetryAndRebook(): void
    {
        $a = $this->create(); $full = $this->create('09:30', '11:00'); $free = $this->create('11:30', '13:00');
        $this->book($this->student, $a, $this->day()); $this->book($this->student(), $full, $this->day());
        $old = $this->db->table('enrollments')->where('student_id', $this->student)->get()->getRowArray();
        $input = ['cancel' => [$old['id'] => $old['version']], 'reason' => 'Đổi giờ học', 'bookings' => [['day' => $this->day(), 'class_ids' => [$full]]]];
        $this->rejects(fn () => $this->training->bookDates($this->student, $input, $this->owner));
        $this->assertSame($old, $this->db->table('enrollments')->where('id', $old['id'])->get()->getRowArray());
        $input['bookings'][0]['class_ids'] = [$free]; $this->training->bookDates($this->student, $input, $this->owner); $this->training->bookDates($this->student, $input, $this->owner);
        $cancelled = $this->db->table('enrollments')->where('id', $old['id'])->get()->getRowArray();
        $this->assertSame('withdrawn', $cancelled['status']); $this->assertSame($cancelled['starts_on'], $cancelled['ends_on']);
        $this->book($this->student, $a, $this->day());
        $this->assertSame(3, $this->db->table('enrollments')->where('student_id', $this->student)->countAllResults());
        $this->assertSame(0, $this->db->table('package_entries')->countAllResults());
    }
    public function testWrongWeekdayPastDayAndNoSelectionAreRejected(): void
    {
        $c = $this->create();
        $this->rejects(fn () => $this->book($this->student, $c, $this->day('Tuesday')));
        $this->rejects(fn () => $this->book($this->student, $c, '2026-01-01'));
        $this->rejects(fn () => $this->training->bookDates($this->student, [], $this->owner));
        $this->assertSame(0, $this->db->table('enrollments')->countAllResults());
    }
    public function testExpiredOneDayDoesNotBlockSoftDeleteOrChangeHistory(): void
    {
        $c = $this->create(); $this->book($this->student, $c, $this->day());
        $this->db->table('enrollments')->update(['starts_on' => '2026-01-05', 'ends_on' => '2026-01-06']);
        $this->training->lifecycle('students', $this->student, 'delete', 1, 'Ngừng học', $this->owner);
        $this->assertSame(1, $this->db->table('enrollments')->countAllResults());
        $this->assertNotNull($this->db->table('students')->where('id', $this->student)->get()->getRow('deleted_at'));
    }
    public function testTeacherCannotCreateBatchesOrBookDatesAndOwnerRoutesWork(): void
    {
        $teacher = (new UserService())->create(['username' => 'teacher.flex', 'display_name' => 'GV', 'role' => 'teacher'], $this->owner)['user'];
        $this->rejects(fn () => (new QuickScheduleService())->create($this->payload([$this->slot()]), (int) $teacher->id));
        $this->rejects(fn () => $this->training->bookDates($this->student, ['bookings' => []], (int) $teacher->id));
        $this->actingAs((new \CodeIgniter\Shield\Models\UserModel())->find($this->owner));
        session()->set('auth_version', (int) $this->db->table('user_security')->where('user_id', $this->owner)->get()->getRow('version')); $this->withSession();
        $result = $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])->get('admin/classes/quick'); $result->assertStatus(200);
        $this->assertStringContainsString('data-quick-schedule', $result->response()->getBody());
        $this->create(); $result = $this->get('admin/slot-options?day=' . $this->day()); $result->assertStatus(200);
        $this->assertCount(1, json_decode($result->response()->getBody(), true)['rows']);
    }
    public function testStartedSessionCannotBeBookedOrCancelledToAvoidAttendance(): void
    {
        $c = $this->create(); $this->book($this->student, $c, $this->day());
        $e = $this->db->table('enrollments')->get()->getRowArray();
        $this->db->table('enrollments')->where('id', $e['id'])->update(['starts_on' => date('Y-m-d'), 'ends_on' => date('Y-m-d', strtotime('+1 day'))]);
        $this->db->table('teaching_sessions')->insert(['class_id' => $c, 'session_date' => date('Y-m-d'), 'starts_at' => gmdate('Y-m-d H:i:s', time()-3600),
            'ends_at' => gmdate('Y-m-d H:i:s', time()+1800), 'created_at' => gmdate('Y-m-d H:i:s'), 'created_by' => $this->owner]);
        $this->rejects(fn () => $this->book($this->student(), $c, date('Y-m-d')));
        $this->rejects(fn () => $this->training->bookDates($this->student, ['cancel' => [$e['id'] => 1], 'reason' => 'Hủy sau giờ học'], $this->owner));
        $this->assertSame('active', $this->db->table('enrollments')->where('id', $e['id'])->get()->getRow('status'));
    }
    public function testBookingUsesOpenedSessionSnapshotAfterWeeklyRuleChanged(): void
    {
        $a = $this->create(); $this->book($this->student, $a, $this->day()); (new ScheduleService())->open($a, $this->day(), $this->owner);
        $row = $this->db->table('classes')->where('id', $a)->get()->getRowArray();
        $this->training->update('classes', $a, $row + ['weekdays' => [1], 'starts_time' => '11:30', 'ends_time' => '13:00', 'schedule_from' => date('Y-m-d')], $this->owner);
        $b = $this->create('08:30', '10:00');
        $this->rejects(fn () => $this->book($this->student, $b, $this->day()));
        $options = array_column((new ScheduleService())->available($this->day()), null, 'id');
        $this->assertSame('07:30', $options[$a]['starts_time']);
    }
}
