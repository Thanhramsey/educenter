<?php

use App\Models\StudentModel;
use App\Models\GuardianModel;
use App\Models\ClassModel;
use App\Policies\TrainingAccess;
use App\Services\TrainingService;
use App\Services\UserService;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use CodeIgniter\Shield\Test\AuthenticationTesting;

final class TrainingTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;
    use AuthenticationTesting;
    protected $namespace = null;
    protected $DBGroup = 'tests';
    private int $owner;
    private TrainingService $training;
    protected function setUp(): void
    {
        if (config('Database')->tests['database'] !== 'educenter_test') { throw new RuntimeException('Isolated DB required.'); }
        parent::setUp();
        $user = (new UserService())->bootstrap('owner.test', 'Chủ thử', 'F4!mT9qR2#vK7sL5');
        $user->undoForcePasswordReset();
        $this->owner = (int) $user->id;
        $this->training = new TrainingService();
    }
    private function student(array $extra = []): int
    {
        return $this->training->create('students', $extra + ['full_name' => 'Học sinh thử', 'started_on' => '2026-01-01', 'status' => 'active'], $this->owner)['id'];
    }
    private function classroom(array $extra = []): int
    {
        return $this->training->create('classes', $extra + ['name' => 'Lớp thử', 'subject_name' => 'Tiếng Anh', 'learning_mode' => 'group', 'starts_on' => '2026-01-01', 'status' => 'active'], $this->owner)['id'];
    }
    private function teacher(string $name): \CodeIgniter\Shield\Entities\User
    {
        $result = (new UserService())->create(['username' => $name, 'display_name' => 'Giáo viên thử', 'role' => 'teacher'], $this->owner);
        $result['user']->undoForcePasswordReset();
        return $result['user'];
    }
    private function login(int $id): void
    {
        $this->actingAs((new \CodeIgniter\Shield\Models\UserModel())->find($id));
        session()->set('auth_version', (int) $this->db->table('user_security')->where('user_id', $id)->get()->getRow('version'));
        $this->withSession();
    }
    public function testMinimalStudentAndClassHaveUniqueCodesAndNoCourseDependency(): void
    {
        $a = $this->student(); $b = $this->student(); $c = $this->classroom();
        $this->assertNotSame((new StudentModel())->find($a)['code'], (new StudentModel())->find($b)['code']);
        $this->assertNull((new ClassModel())->find($c)['ends_on']);
        $this->assertSame(1, $this->db->table('class_teachers')->where('class_id', $c)->countAllResults());
    }
    public function testStudentCreationCanCreateParentAndEnrollAtomically(): void
    {
        $class = $this->classroom();
        $result = $this->training->create('students', ['full_name' => 'Học sinh A', 'started_on' => '2026-01-01', 'status' => 'active',
            'guardian_name' => 'Giám hộ A', 'guardian_phone' => '0900 000 001', 'relationship' => 'Mẹ', 'parent_username' => 'parent.new', 'class_id' => (string) $class], $this->owner);
        $this->assertSame('parent.new', $result['credential']['username']);
        $this->assertSame(1, $this->db->table('student_guardians')->where('student_id', $result['id'])->countAllResults());
        $this->assertSame(1, $this->db->table('enrollments')->where('student_id', $result['id'])->countAllResults());
        $this->assertStringNotContainsString($result['credential']['password'], json_encode($this->db->table('audit_logs')->get()->getResultArray()));
    }
    public function testDuplicateParentUsernameRollsBackStudentGuardianAndCodeSequence(): void
    {
        $count = $this->db->table('users')->countAllResults();
        try {
            $this->student(['guardian_name' => 'Giám hộ', 'guardian_phone' => '0900000001', 'relationship' => 'Mẹ', 'parent_username' => 'owner.test']);
            $this->fail('Duplicate account must reject');
        } catch (DomainException) {}
        $this->assertSame(0, $this->db->table('students')->countAllResults());
        $this->assertSame(0, $this->db->table('guardians')->countAllResults());
        $this->assertSame($count, $this->db->table('users')->countAllResults());
        $this->assertSame('HS000001', (new StudentModel())->find($this->student())['code']);
    }
    public function testGuardiansAreManyToManyAndSamePhoneDoesNotMergePeople(): void
    {
        $s1 = $this->student(); $s2 = $this->student();
        foreach (['Giám hộ A', 'Giám hộ B'] as $name) {
            $g = $this->training->create('guardians', ['full_name' => $name, 'phone' => '0900000001'], $this->owner)['id'];
            $this->training->linkGuardian($s1, $g, 'Giám hộ', false, '', $this->owner);
            $this->training->linkGuardian($s2, $g, 'Giám hộ', false, '', $this->owner);
        }
        $this->assertSame(2, $this->db->table('guardians')->countAllResults());
        $this->assertSame(4, $this->db->table('student_guardians')->where('revoked_at', null)->countAllResults());
    }
    public function testOneStudentCanJoinTwoClassesButNotOverlapSameClass(): void
    {
        $s = $this->student(); $c1 = $this->classroom(); $c2 = $this->classroom();
        $this->training->enroll($s, $c1, '2026-01-01', null, $this->owner);
        $this->training->enroll($s, $c2, '2026-01-01', null, $this->owner);
        $this->assertSame(2, $this->db->table('enrollments')->countAllResults());
        $this->expectException(DomainException::class);
        $this->training->enroll($s, $c1, '2026-02-01', null, $this->owner);
    }
    public function testIndividualCapacityAndDateRangesAreEnforced(): void
    {
        $c = $this->classroom(['learning_mode' => 'individual']);
        $s1 = $this->student(); $s2 = $this->student();
        $this->training->enroll($s1, $c, '2026-01-01', '2026-01-31', $this->owner);
        $this->training->enroll($s2, $c, '2026-02-01', null, $this->owner);
        $this->expectException(DomainException::class);
        $this->training->enroll($this->student(), $c, '2026-01-20', '2026-01-25', $this->owner);
    }
    public function testWithdrawKeepsHistoryAndReentryAfterLastDayIsValid(): void
    {
        $s = $this->student(); $c = $this->classroom();
        $e = $this->training->enroll($s, $c, '2026-01-01', null, $this->owner);
        $this->training->withdraw($e, $s, 1, '2026-01-31', 'Tạm nghỉ', $this->owner);
        $this->training->enroll($s, $c, '2026-02-01', null, $this->owner);
        $this->assertSame(2, $this->db->table('enrollments')->where('student_id', $s)->countAllResults());
        $this->assertSame('2026-02-01', $this->db->table('enrollments')->where('id', $e)->get()->getRow('ends_on'));
    }
    public function testDeleteActiveStudentIsBlockedAndRestoreKeepsIdentity(): void
    {
        $s = $this->student(); $c = $this->classroom();
        $e = $this->training->enroll($s, $c, '2026-01-01', null, $this->owner);
        try { $this->training->lifecycle('students', $s, 'delete', 1, 'Thử xóa', $this->owner); $this->fail('Active enrollment must block delete'); } catch (DomainException) {}
        $this->training->withdraw($e, $s, 1, '2026-01-31', 'Kết thúc', $this->owner);
        $code = (new StudentModel())->find($s)['code'];
        $this->training->lifecycle('students', $s, 'delete', 1, 'Xóa thử', $this->owner);
        $this->assertNull((new StudentModel())->find($s));
        $this->assertNotNull((new StudentModel())->withDeleted()->find($s));
        $this->training->lifecycle('students', $s, 'restore', 2, 'Khôi phục thử', $this->owner);
        $this->assertSame($code, (new StudentModel())->find($s)['code']);
        $this->assertSame('withdrawn', $this->db->table('enrollments')->where('id', $e)->get()->getRow('status'));
    }
    public function testGuardianDeleteRequiresRevocationAndRelinkKeepsOnePair(): void
    {
        $s = $this->student();
        $g = $this->training->create('guardians', ['full_name' => 'Giám hộ', 'phone' => '0900000001'], $this->owner)['id'];
        $this->training->linkGuardian($s, $g, 'Mẹ', false, '', $this->owner);
        try { $this->training->lifecycle('guardians', $g, 'delete', 1, 'Thử', $this->owner); $this->fail('Live link must block delete'); } catch (DomainException) {}
        $this->training->linkGuardian($s, $g, '', true, 'Thay đổi giám hộ', $this->owner);
        $this->training->linkGuardian($s, $g, 'Mẹ', false, '', $this->owner);
        $this->assertSame(1, $this->db->table('student_guardians')->countAllResults());
    }
    public function testTeacherCannotSeeOtherClassStudentOrInternalData(): void
    {
        $a = $this->teacher('teacher.a'); $b = $this->teacher('teacher.b');
        $ca = $this->classroom(['teacher_id' => $a->id]); $cb = $this->classroom(['teacher_id' => $b->id]);
        $sa = $this->student(['class_id' => $ca, 'notes' => 'PRIVATE-NOTE', 'guardian_name' => 'PRIVATE-GUARDIAN', 'guardian_phone' => '0900000001', 'relationship' => 'Mẹ']);
        $sb = $this->student(['class_id' => $cb, 'full_name' => 'PRIVATE-OTHER-STUDENT']);
        $this->login((int) $a->id);
        $response = $this->get('admin/students/' . $sa); $response->assertStatus(200);
        $body = $response->response()->getBody();
        $this->assertStringNotContainsString('PRIVATE-NOTE', $body);
        $this->assertStringNotContainsString('PRIVATE-GUARDIAN', $body);
        $response = $this->get('admin/students'); $response->assertStatus(200);
        $this->assertStringNotContainsString('PRIVATE-OTHER-STUDENT', $response->response()->getBody());
        $this->get('admin/students/new')->assertStatus(403);
        $this->expectException(\CodeIgniter\Exceptions\PageNotFoundException::class);
        (new TrainingAccess())->student($sb, (int) $a->id);
    }
    public function testTeacherServiceMutationIsRejected(): void
    {
        $teacher = $this->teacher('teacher.a');
        $this->expectException(DomainException::class);
        $this->training->create('students', ['full_name' => 'Not allowed'], (int) $teacher->id);
    }
    public function testExpiredAssignmentAndParentRoleCannotReadRoster(): void
    {
        $teacher = $this->teacher('teacher.a');
        $c = $this->classroom(['teacher_id' => $teacher->id]); $s = $this->student(['class_id' => $c]);
        $assignment = $this->db->table('class_teachers')->where(['class_id' => $c, 'user_id' => $teacher->id])->get()->getRowArray();
        $this->training->unassignTeacher($c, (int) $assignment['id'], '2026-01-31', 'Kết thúc', $this->owner);
        $this->assertSame([], (new TrainingAccess())->studentQuery((int) $teacher->id)->get()->getResultArray());
        (new UserService())->mutate((int) $teacher->id, 'role', $this->owner, 1, 'Đổi vai trò', 'parent');
        $this->assertSame([], (new TrainingAccess())->classQuery((int) $teacher->id)->get()->getResultArray());
    }
    public function testAllOwnerPagesRenderAndSearchWorksByPhone(): void
    {
        $s = $this->student(['guardian_name' => 'Giám hộ', 'guardian_phone' => '0900000001', 'relationship' => 'Cha']);
        $c = $this->classroom();
        $this->login($this->owner);
        foreach (['admin/students', 'admin/students/new', 'admin/students/' . $s, 'admin/students/' . $s . '/edit', 'admin/classes', 'admin/classes/' . $c,
            'admin/classes/new', 'admin/guardians', 'admin/guardians/new', 'admin/training-trash'] as $url) { $this->get($url)->assertStatus(200); }
        $result = $this->get('admin/students?q=0900000001');
        $result->assertStatus(200); $result->assertSee('Học sinh thử');
    }
    public function testStaleStudentUpdateDoesNotOverwriteOrChangeActor(): void
    {
        $s = $this->student();
        $input = ['full_name' => 'Cập nhật', 'started_on' => '2026-01-01', 'status' => 'active', 'version' => '1', 'created_by' => '9999'];
        $this->training->update('students', $s, $input, $this->owner);
        $this->assertSame($this->owner, (int) (new StudentModel())->find($s)['created_by']);
        $this->expectException(DomainException::class);
        $this->training->update('students', $s, $input, $this->owner);
    }
    public function testFutureBirthdayAndInvalidPhoneDoNotPersist(): void
    {
        try { $this->student(['birth_date' => '2099-01-01']); $this->fail('Future birthday invalid'); } catch (DomainException) {}
        try { $this->training->create('guardians', ['full_name' => 'Test', 'phone' => '<script>'], $this->owner); $this->fail('Phone invalid'); } catch (DomainException) {}
        $this->assertSame(0, $this->db->table('students')->countAllResults());
        $this->assertSame(0, $this->db->table('guardians')->countAllResults());
    }
    public function testStudentStartCannotBeMovedPastEnrollmentHistory(): void
    {
        $s = $this->student(['class_id' => $this->classroom()]);
        $this->expectException(DomainException::class);
        $this->training->update('students', $s, ['version' => '1', 'full_name' => 'Test', 'started_on' => '2026-02-01', 'status' => 'active'], $this->owner);
    }
    public function testReassignmentCannotOverlapClosedAssignmentHistory(): void
    {
        $teacher = $this->teacher('teacher.a');
        $c = $this->classroom(['teacher_id' => $teacher->id]);
        $assignment = $this->db->table('class_teachers')->where('class_id', $c)->get()->getRowArray();
        $this->training->unassignTeacher($c, (int) $assignment['id'], '2026-01-31', 'Kết thúc', $this->owner);
        $this->training->assignTeacher($c, (int) $teacher->id, '2026-02-01', $this->owner);
        $this->assertSame(2, $this->db->table('class_teachers')->where('class_id', $c)->countAllResults());
        $this->expectException(DomainException::class);
        $this->training->assignTeacher($c, (int) $teacher->id, '2026-01-15', $this->owner);
    }
    public function testNestedGuardianRelationshipRollsBackBeforePersistence(): void
    {
        $this->expectException(DomainException::class);
        $this->student(['guardian_name' => 'Test', 'guardian_phone' => '0900000001', 'relationship' => ['bad']]);
    }
    public function testModalFragmentAndAjaxValidationDoNotRedirectOrPersistInvalidData(): void
    {
        $this->login($this->owner);
        $headers = ['X-Requested-With' => 'XMLHttpRequest'];
        $response = $this->withHeaders($headers)->get('admin/students/new');
        $response->assertStatus(200);
        $body = $response->response()->getBody();
        $this->assertStringContainsString('data-modal-form', $body);
        $this->assertStringNotContainsString('<!doctype html>', $body);
        $token = csrf_token(); $hash = csrf_hash();
        $this->withSession();
        $response = $this->withHeaders($headers)->post('admin/students', [$token => $hash, 'full_name' => '', 'started_on' => '2026-01-01', 'status' => 'active']);
        $response->assertStatus(422);
        $data = json_decode($response->response()->getBody(), true);
        $this->assertFalse($data['ok']); $this->assertNotEmpty($data['csrf']['hash']);
        $this->assertSame(0, $this->db->table('students')->countAllResults());
    }
    public function testFilteredRestorePageDoesNotIncludeOtherResource(): void
    {
        $student = $this->student();
        $class = $this->classroom(['name' => 'CLASS-ONLY-TRASH']);
        $this->training->lifecycle('students', $student, 'delete', 1, 'Thử xóa', $this->owner);
        $this->training->lifecycle('classes', $class, 'delete', 1, 'Thử xóa', $this->owner);
        $this->login($this->owner);
        $response = $this->get('admin/training-trash?resource=students'); $response->assertStatus(200);
        $this->assertStringContainsString('Học sinh thử', $response->response()->getBody());
        $this->assertStringNotContainsString('CLASS-ONLY-TRASH', $response->response()->getBody());
        $response = $this->get('admin/students'); $response->assertStatus(200);
        $this->assertStringContainsString('data-modal-url', $response->response()->getBody());
    }
    public function testAssigningMultipleSlotsDoesNotCreatePackagesAndRetryDoesNotDuplicate(): void
    {
        $s = $this->student(); $a = $this->classroom(); $b = $this->classroom();
        $input = ['starts_on' => '2026-01-01', 'class_ids' => [$a, $b, $a]];
        $this->training->enrollMany($s, $input, $this->owner);
        $this->training->enrollMany($s, $input, $this->owner);
        $this->assertSame(2, $this->db->table('enrollments')->where('student_id', $s)->countAllResults());
        $this->assertSame(0, $this->db->table('student_packages')->countAllResults());
        $this->assertSame(0, $this->db->table('package_entries')->countAllResults());
    }
    public function testSlotAssignmentRollsBackWholeSelectionIfOneSlotIsFull(): void
    {
        $s = $this->student(); $a = $this->classroom(); $full = $this->classroom(['capacity' => 1]);
        $this->training->enroll($this->student(), $full, '2026-01-01', null, $this->owner);
        try {
            $this->training->enrollMany($s, ['starts_on' => '2026-01-01', 'class_ids' => [$a, $full]], $this->owner);
            $this->fail('Full slot must reject whole selection.');
        } catch (DomainException) {
            $this->assertSame(0, $this->db->table('enrollments')->where('student_id', $s)->countAllResults());
        }
    }
    public function testRemovingLegacySessionCountFromSlotFormDoesNotEraseStoredValue(): void
    {
        $c = $this->classroom(['expected_sessions' => 24]);
        $input = (new ClassModel())->find($c); unset($input['expected_sessions']); $input['name'] = 'Ca đã đổi tên';
        $this->training->update('classes', $c, $input, $this->owner);
        $this->assertSame(24, (int) (new ClassModel())->find($c)['expected_sessions']);
    }
    public function testSlotModalIsIndependentFromPackageRegistrationAndOwnerOnly(): void
    {
        $s = $this->student(); $this->classroom();
        $this->login($this->owner);
        $response = $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])->get('admin/students/' . $s . '/slots');
        $response->assertStatus(200); $body = $response->response()->getBody();
        $this->assertStringContainsString('data-modal-form', $body);
        $this->assertStringContainsString('name="class_ids[]"', $body);
        $this->assertStringNotContainsString('name="course_package_id"', $body);
        $this->assertStringNotContainsString('name="price"', $body);
        $teacher = $this->teacher('teacher.noenroll');
        $this->expectException(DomainException::class);
        $this->training->enrollMany($s, ['starts_on' => '2026-01-01', 'class_ids' => [1]], (int) $teacher->id);
    }
}
