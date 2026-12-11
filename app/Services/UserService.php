<?php

namespace App\Services;

use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Shield\Models\UserModel;
use DomainException;

class UserService
{
    private function transaction(callable $work): mixed
    {
        $db = db_connect();
        $db->transException(true)->transBegin();
        try {
            // Account management is small; serialize changes to protect the last owner.
            $db->query('SELECT id FROM users ORDER BY id FOR UPDATE')->getResultArray();
            $result = $work();
            if (! $db->transStatus()) {
                throw new \RuntimeException('Không thể lưu tài khoản.');
            }
            $db->transCommit();
            return $result;
        } catch (\Throwable $e) {
            $db->transRollback();
            $db->resetTransStatus();
            throw $e;
        }
    }

    public function bootstrap(string $username, string $displayName, string $password): User
    {
        return $this->transaction(function () use ($username, $displayName, $password) {
            if (db_connect()->table('users')->countAllResults() !== 0) {
                throw new DomainException('Đã có tài khoản. Không chạy lại khởi tạo chủ đầu tiên.');
            }
            return $this->insert(['username' => $username, 'display_name' => $displayName, 'role' => 'owner'], $password, null);
        });
    }

    public function create(array $input, int $actor): array
    {
        return $this->transaction(function () use ($input, $actor) {
            $this->requireOwner($actor);
            $password = bin2hex(random_bytes(12)) . '!A7';
            return ['user' => $this->insert($input, $password, $actor), 'password' => $password];
        });
    }

    private function insert(array $input, string $password, ?int $actor): User
    {
        foreach (['username', 'display_name', 'role'] as $field) {
            if (isset($input[$field]) && ! is_string($input[$field])) {
                throw new DomainException('Dữ liệu tài khoản không hợp lệ.');
            }
        }
        $username = (string) ($input['username'] ?? '');
        $name = trim((string) ($input['display_name'] ?? ''));
        $role = (string) ($input['role'] ?? '');
        if (! preg_match('/\A[a-zA-Z0-9.]{3,30}\z/', $username) || $name === '' || mb_strlen($name) > 150 || ! isset(config('AuthGroups')->groups[$role])) {
            throw new DomainException('Nhập họ tên, tên đăng nhập 3–30 ký tự chữ/số/dấu chấm và vai trò hợp lệ.');
        }
        $model = new UserModel();
        if ($model->withDeleted()->where('username', $username)->first()) {
            throw new DomainException('Tên đăng nhập đã tồn tại, kể cả trong Đã xóa.');
        }
        // Shield requires a unique email-password identity; no email delivery is enabled.
        $user = new User(['username' => $username, 'email' => bin2hex(random_bytes(16)) . '@accounts.invalid', 'password' => $password, 'active' => 1]);
        $model->save($user);
        $user = $model->findById($model->getInsertID());
        $user->syncGroups($role);
        $user->forcePasswordReset();
        db_connect()->table('staff_profiles')->insert(['user_id' => $user->id, 'display_name' => $name]);
        db_connect()->table('user_security')->insert(['user_id' => $user->id, 'version' => 1]);
        (new AuditService())->record($actor, 'users.created', 'users', (int) $user->id, null, ['username' => $username, 'role' => $role]);
        return $user;
    }

    private function requireOwner(int $actor): void
    {
        $user = (new UserModel())->findById($actor);
        if (! $user || ! $user->active || $user->isBanned() || ! $user->can('users.manage')) {
            throw new DomainException('Bạn không có quyền quản lý tài khoản.');
        }
    }

    public function mutate(int $id, string $action, int $actor, int $expectedVersion, string $reason, ?string $role = null, ?string $displayName = null): ?string
    {
        return $this->transaction(function () use ($id, $action, $actor, $expectedVersion, $reason, $role, $displayName) {
            $this->requireOwner($actor);
            $operator = (new UserModel())->findById($actor);
            if (($action === 'delete' && ! $operator->can('records.delete')) || ($action === 'restore' && (! $operator->can('records.restore') || ! $operator->can('trash.view')))) {
                throw new DomainException('Bạn không có quyền xóa hoặc khôi phục.');
            }
            if (! in_array($action, ['edit', 'role', 'lock', 'unlock', 'reset', 'delete', 'restore'], true) || trim($reason) === '' || mb_strlen($reason) > 1000) {
                throw new DomainException('Thao tác không hợp lệ hoặc thiếu lý do (tối đa 1000 ký tự).');
            }
            $db = db_connect();
            $model = new UserModel();
            $user = $model->withDeleted()->find($id);
            $security = $db->table('user_security')->where('user_id', $id)->get()->getRowArray();
            if (! $user || ! $security || (int) $security['version'] !== $expectedVersion) {
                throw new DomainException('Tài khoản đã thay đổi hoặc không tồn tại. Vui lòng tải lại.');
            }
            if ($user->deleted_at && $action !== 'restore') {
                throw new DomainException('Hãy khôi phục tài khoản trước khi thao tác.');
            }
            $ownerCount = $db->table('users u')->join('auth_groups_users g', 'g.user_id=u.id')
                ->where('g.group', 'owner')->where('u.deleted_at', null)->where('u.active', 1)
                ->groupStart()->where('u.status !=', 'banned')->orWhere('u.status', null)->groupEnd()->countAllResults();
            if ($user->inGroup('owner') && ! $user->deleted_at && ! $user->isBanned() && $user->active && $ownerCount <= 1
                && (in_array($action, ['lock', 'delete'], true) || (in_array($action, ['edit', 'role'], true) && $role !== 'owner'))) {
                throw new DomainException('Không thể khóa, xóa hoặc hạ quyền chủ trung tâm cuối cùng.');
            }
            $before = ['role' => $user->getGroups(), 'active' => $user->active, 'status' => $user->status, 'deleted_at' => $user->deleted_at ? (string) $user->deleted_at : null];
            $password = null;
            switch ($action) {
                case 'edit':
                    $name = trim($displayName ?? '');
                    if ($name === '' || mb_strlen($name) > 150 || ! isset(config('AuthGroups')->groups[$role ?? ''])) {
                        throw new DomainException('Nhập họ tên (tối đa 150 ký tự) và vai trò hợp lệ.');
                    }
                    $db->table('staff_profiles')->where('user_id', $id)->update(['display_name' => $name]);
                    $user->syncGroups($role);
                    break;
                case 'role':
                    if (! isset(config('AuthGroups')->groups[$role ?? ''])) {
                        throw new DomainException('Vai trò không hợp lệ.');
                    }
                    $user->syncGroups($role);
                    break;
                case 'lock': $user->ban('Tài khoản đã được chủ trung tâm khóa.'); break;
                case 'unlock': $user->unBan(); break;
                case 'reset':
                    $password = bin2hex(random_bytes(12)) . '!A7';
                    $user->password = $password;
                    $model->save($user);
                    $user->forcePasswordReset();
                    break;
                case 'delete':
                    $user->ban('Tài khoản đã xóa mềm.');
                    $model->delete($id);
                    $db->table('users')->where('id', $id)->update(['deleted_by' => $actor, 'delete_reason' => $reason]);
                    break;
                case 'restore':
                    if (! $user->deleted_at) {
                        throw new DomainException('Tài khoản không ở trong Đã xóa.');
                    }
                    // Restore visibility only; unlocking remains an explicit owner action.
                    $db->table('users')->where('id', $id)->update(['deleted_at' => null, 'deleted_by' => null, 'delete_reason' => null]);
                    break;
            }
            $db->table('user_security')->where('user_id', $id)->set('version', 'version + 1', false)->update();
            $db->table('auth_remember_tokens')->where('user_id', $id)->delete();
            (new AuditService())->record($actor, 'users.' . $action, 'users', $id, $before, ['role' => $role, 'session_version' => $expectedVersion + 1], $reason);
            return $password;
        });
    }

    public function changePassword(int $id, string $current, string $password, string $confirm): void
    {
        $this->transaction(function () use ($id, $current, $password, $confirm) {
            $model = new UserModel();
            $user = $model->findById($id);
            if (! $user || ! $user->active || $user->isBanned() || ! auth('session')->getAuthenticator()->check(['username' => $user->username, 'password' => $current])->isOK()) {
                throw new DomainException('Mật khẩu hiện tại không chính xác hoặc tài khoản không còn hoạt động.');
            }
            if ($password !== $confirm || $password === $current || strlen($password) > 72 || ! service('passwords')->check($password, $user)->isOK()) {
                throw new DomainException('Mật khẩu mới cần ít nhất 12 ký tự, đủ mạnh, khác mật khẩu cũ và khớp xác nhận.');
            }
            $user->password = $password;
            $model->save($user);
            $user->undoForcePasswordReset();
            db_connect()->table('user_security')->where('user_id', $id)->set('version', 'version + 1', false)->update();
            db_connect()->table('auth_remember_tokens')->where('user_id', $id)->delete();
            (new AuditService())->record($id, 'account.password_changed', 'users', $id);
        });
    }
}
