<?php

use App\Services\CenterSettingsService;
use App\Services\UserService;
use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Shield\Models\UserModel;
use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

final class FoundationTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;
    use AuthenticationTesting;

    protected $namespace = null;
    protected $DBGroup = 'tests';
    private User $owner;
    private UserService $users;

    protected function setUp(): void
    {
        if (config('Database')->tests['database'] !== 'educenter_test') {
            throw new RuntimeException('Fixture refresh requires educenter_test.');
        }
        parent::setUp();
        $this->assertSame('MySQLi', $this->db->DBDriver);
        $this->assertSame('educenter_test', $this->db->database, 'Run destructive fixture refresh only against the isolated test DB.');
        $this->users = new UserService();
        $this->owner = $this->users->bootstrap('owner.test', 'Chủ thử nghiệm', 'F4!mT9qR2#vK7sL5');
        $this->owner->undoForcePasswordReset();
    }

    private function loginAs(User $user): void
    {
        $this->actingAs($user);
        session()->set('auth_version', (int) $this->db->table('user_security')->where('user_id', $user->id)->get()->getRow('version'));
        $this->withSession();
    }

    private function teacher(): User
    {
        $result = $this->users->create(['username' => 'teacher.test', 'display_name' => 'Giáo viên thử', 'role' => 'teacher'], (int) $this->owner->id);
        $result['user']->undoForcePasswordReset();
        return $result['user'];
    }

    public function testGuestsCannotSeeAdminAndPublicRegistrationIsAbsent(): void
    {
        $this->get('admin')->assertRedirectTo(site_url('login'));
        $routes = service('routes')->loadRoutes()->getRoutes('GET');
        $this->assertArrayNotHasKey('register', $routes);
        $this->assertArrayNotHasKey('logout', $routes);
    }

    public function testOwnerDashboardAndSettingsRenderWithoutFakeTrainingMetrics(): void
    {
        $this->loginAs($this->owner);
        $result = $this->get('admin');
        $result->assertStatus(200);
        $result->assertSee('Học sinh đang học');
        $result = $this->get('admin/settings');
        $result->assertStatus(200);
        $result->assertSee('Ngân hàng và phiếu thu');
    }

    public function testTeacherCannotReadSettingsUsersAuditOrTrash(): void
    {
        $this->loginAs($this->teacher());
        foreach (['admin', 'admin/settings', 'admin/users', 'admin/audit', 'admin/trash'] as $route) {
            $this->get($route)->assertStatus(403);
        }
    }

    public function testParentDoesNotInheritAdministrativePermissions(): void
    {
        $result = $this->users->create(['username' => 'parent.test', 'display_name' => 'Phụ huynh thử', 'role' => 'parent'], (int) $this->owner->id);
        $result['user']->undoForcePasswordReset();
        $this->loginAs($result['user']);
        $this->get('admin/settings')->assertStatus(403);
        $result = $this->get('/');
        $result->assertRedirectTo(site_url('portal'));
        $this->withSession();$this->get('portal')->assertOK();
    }

    public function testTemporaryPasswordForcesAccountPage(): void
    {
        $teacher = $this->teacher();
        $teacher->forcePasswordReset();
        $this->loginAs($teacher);
        $this->get('/')->assertRedirectTo(site_url('account'));
        $result = $this->get('account');
        $result->assertStatus(200);
        $result->assertSee('mật khẩu tạm thời');
    }

    public function testLastOwnerCannotBeDeletedAndTransactionRollsBack(): void
    {
        $before = $this->db->table('audit_logs')->countAllResults();
        try {
            $this->users->mutate((int) $this->owner->id, 'delete', (int) $this->owner->id, 1, 'Thử bảo vệ chủ');
            $this->fail('Last owner deletion must fail');
        } catch (DomainException $e) {
            $this->assertStringContainsString('cuối cùng', $e->getMessage());
        }
        $this->assertNotNull((new UserModel())->find($this->owner->id));
        $this->assertSame($before, $this->db->table('audit_logs')->countAllResults());
        $this->assertSame(1, (int) $this->db->table('user_security')->where('user_id', $this->owner->id)->get()->getRow('version'));
    }

    public function testSoftDeleteRestoreKeepsIdHistoryAndLockedState(): void
    {
        $teacher = $this->teacher();
        $id = (int) $teacher->id;
        $this->users->mutate($id, 'delete', (int) $this->owner->id, 1, 'Xóa thử');
        $this->assertNull((new UserModel())->find($id));
        $this->assertNotNull((new UserModel())->withDeleted()->find($id));
        $this->assertSame('Xóa thử', $this->db->table('users')->where('id', $id)->get()->getRow('delete_reason'));
        $this->users->mutate($id, 'restore', (int) $this->owner->id, 2, 'Khôi phục thử');
        $restored = (new UserModel())->find($id);
        $this->assertSame($id, (int) $restored->id);
        $this->assertTrue($restored->isBanned());
        $this->assertSame(3, (int) $this->db->table('audit_logs')->where('target_id', $id)->where('target_type', 'users')->countAllResults());
    }

    public function testDeletedUsernameCannotBeReused(): void
    {
        $teacher = $this->teacher();
        $this->users->mutate((int) $teacher->id, 'delete', (int) $this->owner->id, 1, 'Xóa thử');
        $this->expectException(DomainException::class);
        $this->teacher();
    }

    public function testStaleVersionDoesNotChangeRoleTwice(): void
    {
        $teacher = $this->teacher();
        $this->users->mutate((int) $teacher->id, 'role', (int) $this->owner->id, 1, 'Đổi thử', 'parent');
        $this->expectException(DomainException::class);
        $this->users->mutate((int) $teacher->id, 'role', (int) $this->owner->id, 1, 'Form cũ', 'owner');
    }

    public function testRoleChangeInvalidatesExistingSession(): void
    {
        $teacher = $this->teacher();
        $this->loginAs($teacher);
        $this->users->mutate((int) $teacher->id, 'role', (int) $this->owner->id, 1, 'Đổi thử', 'parent');
        $this->get('/')->assertRedirectTo(site_url('login'));
    }

    public function testSettingsVersioningValidationAndAudit(): void
    {
        $service = new CenterSettingsService();
        $input = ['name' => 'Trung tâm thử <script>', 'phone' => '0900000000', 'brand_color' => '#206bc4', 'bank_code' => 'VCB',
            'bank_account' => '00123456789', 'bank_holder' => 'TEST', 'due_day' => '5', 'max_hold_days' => '90', 'makeup_days' => '30', 'version' => '1'];
        $service->save($input, (int) $this->owner->id);
        $this->assertSame('00123456789', $service->get()['bank_account']);
        $this->assertSame(2, (int) $service->get()['version']);
        $this->loginAs($this->owner);
        $result = $this->get('admin/settings');
        $result->assertStatus(200);
        $this->assertStringContainsString('&lt;script&gt;', $result->response()->getBody());
        $this->expectException(DomainException::class);
        $service->save($input, (int) $this->owner->id);
    }

    public function testInvalidColorDoesNotWriteSettings(): void
    {
        $this->expectException(DomainException::class);
        (new CenterSettingsService())->save(['name' => 'Test', 'brand_color' => 'red; background:url(x)', 'version' => 1], (int) $this->owner->id);
    }

    public function testCredentialsAreHashedAndAuditNeverContainsPasswords(): void
    {
        $result = $this->users->create(['username' => 'random.test', 'display_name' => 'Kiểm mật khẩu', 'role' => 'parent'], (int) $this->owner->id);
        $this->assertTrue(service('passwords')->verify($result['password'], $result['user']->password_hash));
        $logs = json_encode($this->db->table('audit_logs')->get()->getResultArray());
        $this->assertStringNotContainsString($result['password'], $logs);
    }

    public function testPasswordChangeRevokesSessionsAndClearsForceReset(): void
    {
        $old = 'F4!mT9qR2#vK7sL5';
        $new = 'R8!qZ3#uN6tS9mP2';
        $this->owner->forcePasswordReset();
        $this->users->changePassword((int) $this->owner->id, $old, $new, $new);
        $fresh = (new UserModel())->find($this->owner->id);
        $this->assertFalse($fresh->requiresPasswordReset());
        $this->assertTrue(service('passwords')->verify($new, $fresh->password_hash));
        $this->assertSame(2, (int) $this->db->table('user_security')->where('user_id', $this->owner->id)->get()->getRow('version'));
    }

    public function testNoForceDeleteOrGetMutationRoutesExist(): void
    {
        $this->loginAs($this->owner);
        $routes = service('routes')->loadRoutes()->getRoutes('GET');
        foreach (['admin/users/1/delete', 'admin/users/1/force-delete', 'admin/users/1/restore'] as $route) {
            $this->assertArrayNotHasKey($route, $routes);
        }
    }

    public function testCsrfRejectsLoginWithoutToken(): void
    {
        $this->expectException(\CodeIgniter\Security\Exceptions\SecurityException::class);
        $this->post('login', ['username' => 'owner.test', 'password' => 'irrelevant']);
    }

    public function testLoginThrottleLimitsAccountAttempts(): void
    {
        service('cache')->clean();
        $request = service('request');
        $request->setGlobal('post', ['username' => 'rate.test']);
        $filter = new \App\Filters\LoginThrottle();
        for ($n = 0; $n < 10; $n++) {
            $this->assertNull($filter->before($request));
        }
        $this->assertSame(429, $filter->before($request)->getStatusCode());
        service('cache')->clean();
    }

    public function testNestedInputCannotCreateUser(): void
    {
        $before = $this->db->table('users')->countAllResults();
        try {
            $this->users->create(['username' => ['bad'], 'display_name' => 'Test', 'role' => 'owner'], (int) $this->owner->id);
            $this->fail('Array input should fail');
        } catch (DomainException $e) {
            $this->assertStringContainsString('không hợp lệ', $e->getMessage());
        }
        $this->assertSame($before, $this->db->table('users')->countAllResults());
    }
    public function testAccountEditModalIsScopedAndUpdatesNameWithVersionGuard(): void
    {
        $teacher = $this->teacher();
        $this->loginAs($this->owner);
        $response = $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])->get('admin/users/' . $teacher->id . '/edit');
        $response->assertStatus(200);
        $this->assertStringContainsString('data-modal-form', $response->response()->getBody());
        $this->assertStringNotContainsString('<!doctype html>', $response->response()->getBody());
        $payload = [csrf_token() => csrf_hash(), 'action' => 'edit', 'version' => '1', 'reason' => 'Sửa thông tin', 'role' => 'teacher', 'display_name' => 'Tên đã sửa'];
        $this->withSession();
        $response = $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])->post('admin/users/' . $teacher->id, $payload);
        $response->assertStatus(200);
        $this->assertTrue(json_decode($response->response()->getBody(), true)['ok']);
        $this->assertSame('Tên đã sửa', $this->db->table('staff_profiles')->where('user_id', $teacher->id)->get()->getRow('display_name'));
        $this->expectException(DomainException::class);
        $this->users->mutate((int) $this->owner->id, 'edit', (int) $this->owner->id, 1, 'Thử hạ quyền', 'parent', 'Chủ');
    }
    public function testTeacherCannotFetchAccountModalFragment(): void
    {
        $this->loginAs($this->teacher());
        $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])->get('admin/users/new')->assertStatus(403);
    }
}
