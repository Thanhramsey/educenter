<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Services\UserService;
use DomainException;

class UsersController extends BaseController
{
    public function form(?int $id = null): string
    {
        $row = [];
        if ($id) {
            $row = db_connect()->table('users u')->select('u.id,u.username,p.display_name,s.version,g.group AS role')
                ->join('staff_profiles p', 'p.user_id=u.id')->join('user_security s', 's.user_id=u.id')
                ->join('auth_groups_users g', 'g.user_id=u.id', 'left')->where('u.id', $id)->where('u.deleted_at', null)->get()->getRowArray();
            if (! $row) { throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound(); }
        }
        $data = ['title' => $id ? 'Sửa tài khoản' : 'Thêm tài khoản', 'row' => $row, 'modal' => $this->request->isAJAX()];
        return $this->request->isAJAX() ? view('users/_form', $data) : $this->page('users/form', $data);
    }
    public function index(): string
    {
        return $this->listing(false);
    }

    public function trash(): string
    {
        return $this->listing(true);
    }

    private function listing(bool $trash): string
    {
        $db = db_connect();
        $query = $db->table('users u')->select('u.id, u.username, u.status, u.active, u.deleted_at, u.delete_reason, p.display_name, s.version, g.group AS role')
            ->join('staff_profiles p', 'p.user_id=u.id', 'left')->join('user_security s', 's.user_id=u.id')
            ->join('auth_groups_users g', 'g.user_id=u.id', 'left')->where($trash ? 'u.deleted_at !=' : 'u.deleted_at', null);
        $q = mb_substr(trim((string) $this->request->getGet('q')), 0, 100);
        if ($q !== '') {
            $query->groupStart()->like('u.username', $q)->orLike('p.display_name', $q)->groupEnd();
        }
        $count = (clone $query)->countAllResults();
        $page = max(1, (int) $this->request->getGet('page'));
        return $this->page('users/index', ['title' => $trash ? 'Đã xóa' : 'Tài khoản', 'trash' => $trash,
            'rows' => $query->orderBy('u.id', 'DESC')->get()->getResultArray(),
            'pager' => '', 'q' => $q, 'count' => $count]);
    }

    public function create()
    {
        try {
            $result = (new UserService())->create($this->request->getPost(), (int) auth()->id());
        } catch (DomainException $e) {
            if ($this->request->isAJAX()) { return $this->modalResponse($e->getMessage()); }
            return redirect()->to(site_url('admin/users'))->with('error', $e->getMessage());
        }
        if ($this->request->isAJAX()) {
            session()->setFlashdata('message', 'Đã tạo tài khoản. Mật khẩu tạm chỉ hiển thị một lần.');
            session()->setFlashdata('credential', ['username' => $result['user']->username, 'password' => $result['password']]);
            return $this->modalResponse();
        }
        return redirect()->to(site_url('admin/users'))->with('message', 'Đã tạo tài khoản. Mật khẩu tạm chỉ hiển thị một lần, người nhận phải đổi khi đăng nhập.')
            ->with('credential', ['username' => $result['user']->username, 'password' => $result['password']]);
    }

    public function update(int $id)
    {
        $action = $this->postText('action');
        try {
            $password = (new UserService())->mutate($id, $action, (int) auth()->id(), (int) $this->postText('version'),
                $this->postText('reason'), $this->postText('role'), $this->postText('display_name'));
        } catch (DomainException $e) {
            if ($this->request->isAJAX()) { return $this->modalResponse($e->getMessage()); }
            return redirect()->to(site_url($action === 'restore' ? 'admin/trash?resource=accounts' : 'admin/users'))->with('error', $e->getMessage());
        }
        if ($this->request->isAJAX()) {
            session()->setFlashdata('message', 'Đã cập nhật tài khoản. Các phiên cũ đã bị thu hồi.');
            return $this->modalResponse();
        }
        $redirect = redirect()->to(site_url($action === 'restore' ? 'admin/trash?resource=accounts' : 'admin/users'))->with('message', 'Đã cập nhật tài khoản. Các phiên cũ đã bị thu hồi.');
        if ($password) {
            $name = db_connect()->table('users')->select('username')->where('id', $id)->get()->getRow('username');
            $redirect->with('credential', ['username' => $name, 'password' => $password]);
        }
        return $redirect;
    }
}
