<?php
namespace App\Controllers;
use App\Services\ParentPortalService;
use DomainException;
class PortalController extends BaseController
{
    public function index():string {
        $svc=new ParentPortalService();$children=$svc->children((int)auth()->id());$id=$this->request->getGet('student');try{$student=$id===null?($children[0]['id']??null):\App\Services\PackageService::integer($id,1,PHP_INT_MAX);}catch(DomainException){throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();}$data=$student?$svc->data((int)$student,(int)auth()->id()):[];
        return $this->page('portal/index',$data+['title'=>'Cổng phụ huynh','children'=>$children,'selected'=>$student]);
    }
    public function read(string $kind,int $id){(new ParentPortalService())->read($kind,$id,(int)auth()->id());return $this->modalResponse();}
    public function leave(int $student){try{(new ParentPortalService())->leave($student,$this->request->getPost(),(int)auth()->id());return redirect()->to(site_url('portal?student='.$student.'#requests'))->with('message','Đã gửi xin nghỉ. Trung tâm sẽ phản hồi; yêu cầu không tự đổi điểm danh.');}catch(DomainException $e){return redirect()->to(site_url('portal?student='.$student.'#requests'))->with('error',$e->getMessage())->withInput();}}
}
