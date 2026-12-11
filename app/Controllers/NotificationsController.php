<?php
namespace App\Controllers;

class NotificationsController extends BaseController
{
    public function index()
    {
        $pages=[];
        foreach(['near','leave','payments'] as $key) $pages[$key]=$this->request->getGet($key.'_page')??1;
        $data=(new \App\Services\NotificationService())->feed((int)auth()->id(),$pages);
        return $this->response->setHeader('Cache-Control','private, no-store')->setJSON(['count'=>$data['total'],'html'=>view('components/notification_feed',$data)]);
    }
}
