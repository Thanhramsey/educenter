<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Services\CenterSettingsService;
use DomainException;

class SettingsController extends BaseController
{
    public function index(): string
    {
        return $this->page('settings/index', ['title' => 'Cấu hình trung tâm']);
    }

    public function save()
    {
        try {
            (new CenterSettingsService())->save($this->request->getPost(), (int) auth()->id(), $this->request->getFile('logo'), $this->request->getFile('payment_qr'));
        } catch (DomainException $e) {
            return redirect()->to(site_url('admin/settings'))->withInput()->with('error', $e->getMessage());
        }
        return redirect()->to(site_url('admin/settings'))->with('message', 'Đã lưu cấu hình trung tâm.');
    }

    public function logo()
    {
        $center = (new CenterSettingsService())->get();
        $file = $center['logo_file_id'] ? db_connect()->table('files')->where('id', $center['logo_file_id'])->where('visibility', 'public_brand')->get()->getRowArray() : null;
        if (! $file || ! is_file(WRITEPATH . 'uploads/' . $file['storage_key'])) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        return $this->response->setHeader('Content-Type', 'image/png')->setHeader('Cache-Control', 'public, max-age=0, must-revalidate')->setHeader('X-Content-Type-Options', 'nosniff')
            ->setBody(file_get_contents(WRITEPATH . 'uploads/' . $file['storage_key']));
    }
    public function paymentQr()
    {
        $center=(new CenterSettingsService())->get();
        $id=$center['receipt_template']['qr_file_id']??0;
        $file=$id?db_connect()->table('files')->where('id',$id)->get()->getRowArray():null;
        if(!$file || !is_file(WRITEPATH.'uploads/'.$file['storage_key'])) throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        return $this->response->setHeader('Content-Type','image/png')->setHeader('Cache-Control','private, no-store')->setHeader('X-Content-Type-Options','nosniff')->setBody(file_get_contents(WRITEPATH.'uploads/'.$file['storage_key']));
    }
}
