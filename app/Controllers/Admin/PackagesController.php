<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Policies\TrainingAccess;
use App\Services\PackageService;
use CodeIgniter\Exceptions\PageNotFoundException;
use DomainException;

class PackagesController extends BaseController
{
    public function index()
    {
        $trash = $this->request->getGet('trash') === '1';
        if ($trash) { return redirect()->to(site_url('admin/trash?resource=packages')); }
        $q = $this->request->getGet('q'); $q = is_string($q) ? mb_substr(trim($q), 0, 100) : '';
        $query = db_connect()->table('course_packages')->select('course_packages.*, (SELECT COUNT(*) FROM student_packages sp WHERE sp.course_package_id = course_packages.id) AS student_count');
        if ($trash) { $query->where('deleted_at !=', null); } else { $query->where('deleted_at', null); }
        if ($q !== '') { $query->groupStart()->like('name', $q)->orLike('code', $q)->groupEnd(); }
        $count = (clone $query)->countAllResults(); $page = max(1, min(100000, (int) $this->request->getGet('page')));
        return $this->page('packages/index', ['title' => $trash ? 'Khôi phục gói học' : 'Gói học', 'trash' => $trash, 'q' => $q,
            'rows' => $query->orderBy('id', 'DESC')->get(20, ($page - 1) * 20)->getResultArray(), 'count' => $count, 'pager' => service('pager')->makeLinks($page, 20, $count)]);
    }
    public function form(?int $id = null): string
    {
        try { $row = $id ? (new PackageService())->template($id) : []; }
        catch (DomainException) { throw PageNotFoundException::forPageNotFound(); }
        $data = ['title' => $id ? 'Sửa gói học' : 'Thêm gói học', 'row' => $row, 'modal' => $this->request->isAJAX()];
        return $this->request->isAJAX() ? view('packages/_form', $data) : $this->page('packages/form', $data);
    }
    public function save(?int $id = null)
    {
        try { (new PackageService())->save($id, $this->request->getPost(), (int) auth()->id()); }
        catch (DomainException $e) {
            if ($this->request->isAJAX()) { return $this->modalResponse($e->getMessage()); }
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
        session()->setFlashdata('message', 'Đã lưu mẫu gói. Các gói đã đăng ký giữ nguyên giá và quy tắc.');
        return $this->request->isAJAX() ? $this->modalResponse() : redirect()->to(site_url('admin/packages'));
    }
    public function action(int $id)
    {
        try { (new PackageService())->lifecycle($id, $this->postText('action'), (int) $this->postText('version'), $this->postText('reason'), (int) auth()->id()); }
        catch (DomainException $e) { return $this->modalResponse($e->getMessage()); }
        session()->setFlashdata('message', 'Đã cập nhật mẫu gói; lịch sử học sinh được giữ nguyên.');
        return $this->modalResponse();
    }
    public function registration(int $student): string
    {
        $s = (new TrainingAccess())->student($student, (int) auth()->id());
        if (! $s) { throw PageNotFoundException::forPageNotFound(); }
        $data = ['title' => 'Đăng ký gói học · ' . $s['full_name'], 'student' => $s,
            'packages' => db_connect()->table('course_packages')->where('deleted_at', null)->orderBy('name')->get()->getResultArray(),
            'classes' => db_connect()->table('classes')->where(['deleted_at' => null, 'status' => 'active'])->orderBy('name')->get()->getResultArray(),
            'modal' => $this->request->isAJAX()];
        return $this->request->isAJAX() ? view('packages/_registration', $data) : $this->page('packages/registration', $data);
    }
    public function register(int $student)
    {
        try { (new PackageService())->register($student, $this->request->getPost(), (int) auth()->id()); }
        catch (DomainException $e) {
            if ($this->request->isAJAX()) { return $this->modalResponse($e->getMessage()); }
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
        session()->setFlashdata('message', 'Đã đăng ký gói học. Đây là cấp quyền học, chưa phải xác nhận thu tiền.');
        return $this->request->isAJAX() ? $this->modalResponse() : redirect()->to(site_url('admin/students/' . $student));
    }
}
