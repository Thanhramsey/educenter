<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Services\QuickScheduleService;
use App\Services\ScheduleService;
use DomainException;

class QuickScheduleController extends BaseController
{
    public function form(): string
    {
        $teachers = db_connect()->table('users u')->select('u.id,u.username,p.display_name')->join('auth_groups_users g', 'g.user_id=u.id')
            ->join('staff_profiles p', 'p.user_id=u.id', 'left')->whereIn('g.group', ['owner', 'teacher'])->where('u.deleted_at', null)->where('u.active', 1)
            ->groupStart()->where('u.status', null)->orWhere('u.status !=', 'banned')->groupEnd()->distinct()->get()->getResultArray();
        $data = ['title' => 'Tạo nhanh nhiều ca', 'teachers' => $teachers, 'days' => QuickScheduleService::DAYS, 'modal' => $this->request->isAJAX()];
        return $this->request->isAJAX() ? view('training/_quick_schedule', $data) : $this->page('training/quick_schedule', $data);
    }
    public function save()
    {
        try { $ids = (new QuickScheduleService())->create($this->request->getPost(), (int) auth()->id()); }
        catch (DomainException $e) {
            if ($this->request->isAJAX()) { return $this->modalResponse($e->getMessage()); }
            return redirect()->to(site_url('admin/classes/quick'))->withInput()->with('error', $e->getMessage());
        }
        session()->setFlashdata('message', 'Đã tạo ' . count($ids) . ' ca học. Có thể xếp học sinh theo từng ngày.');
        return $this->request->isAJAX() ? $this->modalResponse() : redirect()->to(site_url('admin/classes'));
    }
    public function available()
    {
        $day = $this->request->getGet('day');
        try {
            if (! is_string($day)) { throw new DomainException('Chọn ngày học.'); }
            return $this->response->setJSON(['ok' => true, 'rows' => (new ScheduleService())->available($day)]);
        } catch (DomainException $e) { return $this->response->setStatusCode(422)->setJSON(['ok' => false, 'error' => $e->getMessage()]); }
    }
}
