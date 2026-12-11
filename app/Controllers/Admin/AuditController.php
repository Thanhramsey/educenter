<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class AuditController extends BaseController
{
    public function index(): string
    {
        $q = mb_substr(trim((string) $this->request->getGet('q')), 0, 80);
        $query = db_connect()->table('audit_logs a')->select('a.*, u.username')->join('users u', 'u.id=a.actor_id', 'left');
        if ($q !== '') {
            $query->groupStart()->like('a.action', $q)->orLike('u.username', $q)->orLike('a.target_type', $q)->groupEnd();
        }
        $count = (clone $query)->countAllResults();
        $page = max(1, (int) $this->request->getGet('page'));
        return $this->page('audit/index', ['title' => 'Nhật ký hoạt động', 'q' => $q,
            'rows' => $query->orderBy('a.id', 'DESC')->get(20, ($page - 1) * 20)->getResultArray(),
            'pager' => service('pager')->makeLinks($page, 20, $count)]);
    }
}
