<?php
namespace App\Controllers\Admin;
use App\Controllers\BaseController;
use App\Services\{FeeReminderService,FinanceService,PackageService};
use DomainException;
class ReminderController extends BaseController
{
    public function index():string {
        $trash=$this->request->getGet('trash')==='1';$page=max(1,(int)$this->request->getGet('page'));$q=db_connect()->table('fee_reminders r')->select("r.*,s.full_name,(SELECT COUNT(*) FROM portal_reads pr WHERE pr.kind='reminder' AND pr.record_id=r.id AND pr.record_version=r.content_version) read_count,(SELECT COUNT(*) FROM reminder_recipients rr WHERE rr.reminder_id=r.id) recipient_count")->join('students s','s.id=r.student_id')->where($trash?'r.deleted_at !=':'r.deleted_at',null);$count=(clone $q)->countAllResults();
        return $this->page('reminders/index',['title'=>'Nhắc học phí','trash'=>$trash,'debts'=>(new FinanceService())->debts(),'rows'=>$q->orderBy('r.id','DESC')->get(15,($page-1)*15)->getResultArray(),'pager'=>service('pager')->makeLinks($page,15,$count)]);
    }
    public function form(int $student,?int $id=null):string {
        try{$svc=new FeeReminderService();$row=$id?$svc->row($id,(int)auth()->id()):$svc->compose($student,(int)auth()->id());if($id && (int)$row['student_id']!==$student)throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();$debt=$svc->debt($student);$credit=(new \App\Services\FeeSettlementService())->credit($student);$data=compact('row','id','student','debt','credit')+['modal'=>$this->request->isAJAX(),'title'=>'Soạn lời nhắc học phí'];return $this->request->isAJAX()?view('reminders/_form',$data):$this->page('reminders/form',$data);}catch(DomainException $e){return '<div class="alert alert-danger">'.esc($e->getMessage()).'</div>';}
    }
    public function save(int $student,?int $id=null){try{$in=$this->request->getPost();$in['student_id']=$student;(new FeeReminderService())->save($id,$in,(int)auth()->id());return $this->request->isAJAX()?$this->modalResponse():redirect()->to(site_url('admin/reminders'));}catch(DomainException $e){return $this->request->isAJAX()?$this->modalResponse($e->getMessage()):redirect()->back()->withInput()->with('error',$e->getMessage());}}
    public function sent(int $id):string {return view('reminders/_sent',['r'=>(new FeeReminderService())->row($id,(int)auth()->id())]);}
    public function action(int $id){try{(new FeeReminderService())->action($id,$this->postText('action'),(int)$this->postText('version'),$this->postText('reason'),(int)auth()->id());return $this->modalResponse();}catch(DomainException $e){return $this->modalResponse($e->getMessage());}}
}
