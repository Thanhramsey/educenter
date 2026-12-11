<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\ClassModel;
use App\Models\GuardianModel;
use App\Models\StudentModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class TrashController extends BaseController
{
    private const LABELS = [
        'all' => 'Tất cả', 'accounts' => 'Tài khoản', 'students' => 'Học sinh',
        'guardians' => 'Phụ huynh / Giám hộ', 'classes' => 'Ca học', 'packages' => 'Gói học',
    ];

    public function index(): string
    {
        $selected = $this->request->getGet('resource') ?? 'all';
        if (! is_string($selected) || ! isset(self::LABELS[$selected])) {
            throw PageNotFoundException::forPageNotFound();
        }

        $rows = [];
        $include = static fn (string $resource): bool => $selected === 'all' || $selected === $resource;
        if ($include('accounts')) {
            $accounts = db_connect()->table('users u')->select('u.id,u.username,u.deleted_at,u.delete_reason,s.version,p.display_name,g.group AS role')
                ->join('user_security s', 's.user_id=u.id')->join('staff_profiles p', 'p.user_id=u.id', 'left')
                ->join('auth_groups_users g', 'g.user_id=u.id', 'left')->where('u.deleted_at !=', null)->orderBy('u.id', 'DESC')->get()->getResultArray();
            foreach ($accounts as $row) {
                $role = config('AuthGroups')->groups[$row['role'] ?? '']['title'] ?? 'Chưa gán vai trò';
                $rows[] = $this->item('accounts', 'Tài khoản', $row['display_name'] ?: $row['username'], $row['username'] . ' · ' . $role,
                    $row['deleted_at'], $row['delete_reason'], $row['version'], 'admin/users/' . $row['id']);
            }
        }

        foreach ([
            'students' => [StudentModel::class, 'Học sinh'],
            'guardians' => [GuardianModel::class, 'Phụ huynh / Giám hộ'],
            'classes' => [ClassModel::class, 'Ca học'],
        ] as $resource => [$model, $label]) {
            if (! $include($resource)) { continue; }
            foreach ((new $model())->onlyDeleted()->findAll() as $row) {
                $name = $row['full_name'] ?? $row['name'];
                $rows[] = $this->item($resource, $label, $name, $row['code'] ?? ('#' . $row['id']),
                    $row['deleted_at'], $row['delete_reason'], $row['version'], 'admin/' . $resource . '/' . $row['id'] . '/action');
            }
        }

        if ($include('packages')) {
            $packages = db_connect()->table('course_packages')->where('deleted_at !=', null)->orderBy('id', 'DESC')->get()->getResultArray();
            foreach ($packages as $row) {
                $rows[] = $this->item('packages', 'Gói học', $row['name'], $row['code'], $row['deleted_at'],
                    $row['delete_reason'], $row['version'], 'admin/packages/' . $row['id'] . '/action');
            }
        }

        usort($rows, static fn (array $a, array $b): int => strcmp((string) $b['deleted_at'], (string) $a['deleted_at']));
        return $this->page('trash/index', [
            'title' => 'Đã xóa', 'rows' => $rows, 'selected' => $selected,
            'labels' => self::LABELS,
        ]);
    }

    private function item(string $resource, string $label, string $name, string $detail, ?string $deletedAt, ?string $reason, int|string $version, string $url): array
    {
        return [
            'resource' => $resource, 'resource_label' => $label, 'name' => $name, 'detail' => $detail,
            'deleted_at' => $deletedAt, 'delete_reason' => $reason, 'version' => (int) $version,
            'action_url' => site_url($url),
        ];
    }
}
