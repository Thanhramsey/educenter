<?php
namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Services\DashboardService;

class DashboardController extends BaseController
{
    public function index(): string
    {
        return $this->page('dashboard/index',(new DashboardService())->data()+['title'=>'Tổng quan']);
    }
}
