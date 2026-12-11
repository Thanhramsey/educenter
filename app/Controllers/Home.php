<?php

namespace App\Controllers;

class Home extends BaseController
{
    public function index()
    {
        $user = auth()->user();
        if ($user->can('dashboard.view')) {
            return redirect()->to(site_url('admin'));
        }
        if($user->inGroup('parent'))return redirect()->to(site_url('portal'));
        return $this->page('dashboard/role', ['title' => $user->inGroup('teacher') ? 'Trang giáo viên' : 'Trang phụ huynh']);
    }
}
