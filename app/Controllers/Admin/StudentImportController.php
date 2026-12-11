<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Services\StudentImportService;
use DomainException;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class StudentImportController extends BaseController
{
    public function index(): string
    {
        $batch = null; $token = $this->request->getGet('token');
        if (is_string($token)) {
            try { $batch = (new StudentImportService())->get($token, (int) auth()->id()); }
            catch (DomainException $e) { session()->setFlashdata('error', $e->getMessage()); }
        }
        return $this->page('training/import', ['title' => 'Nhập học sinh từ Excel', 'batch' => $batch]);
    }
    public function template()
    {
        $book = (new StudentImportService())->template();
        $path = tempnam(WRITEPATH . 'uploads', 'student-template-');
        try { (new Xlsx($book))->save($path); $data = file_get_contents($path); }
        finally { $book->disconnectWorksheets(); if (is_file($path)) { unlink($path); } }
        return $this->response->download('mau-hoc-sinh.xlsx', $data)->setContentType('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }
    public function preview()
    {
        $file = $this->request->getFile('file');
        try {
            if (! $file || ! $file->isValid() || $file->getSize() > 2 * 1024 * 1024 || strtolower($file->getClientExtension()) !== 'xlsx') { throw new DomainException('Chọn tệp XLSX hợp lệ tối đa 2 MB.'); }
            $batch = (new StudentImportService())->preview($file->getTempName(), (int) auth()->id());
        } catch (DomainException $e) { return redirect()->to(site_url('admin/students/import'))->with('error', $e->getMessage()); }
        return redirect()->to(site_url('admin/students/import?token=' . $batch['token']));
    }
    public function confirm()
    {
        $token = $this->postText('token');
        try { $count = (new StudentImportService())->confirm($token, $this->postText('approve_activation') === '1', $this->postText('activation_reason'), (int) auth()->id()); }
        catch (DomainException $e) { return redirect()->to(site_url('admin/students/import?token=' . urlencode($token)))->with('error', $e->getMessage()); }
        return redirect()->to(site_url('admin/students'))->with('message', 'Đã nhập ' . $count . ' học sinh. Gửi lại xác nhận không tạo trùng.');
    }
}
