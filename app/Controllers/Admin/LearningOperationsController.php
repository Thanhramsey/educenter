<?php
namespace App\Controllers\Admin;
use App\Controllers\BaseController;
use App\Services\LearningOperationsService;
use App\Services\FeeSettlementService;
use App\Services\PackageService;
use DomainException;
class LearningOperationsController extends BaseController
{
    public function manage(int $student): string
    {
        $ops=new LearningOperationsService();$s=$ops->student($student);$fee=new FeeSettlementService();$packages=(new PackageService())->balances($student);foreach($packages as &$p)$p['invoice']=$fee->invoice($p);unset($p);$db=db_connect();
        $holds=$db->table('student_holds')->where('student_id',$student)->orderBy('id','DESC')->limit(20)->get()->getResultArray();
        $makeups=$db->query('SELECT m.*,t.session_date,c.name class_name FROM makeup_bookings m JOIN teaching_sessions t ON t.id=m.target_session_id JOIN classes c ON c.id=t.class_id WHERE m.student_id=? ORDER BY m.id DESC LIMIT 30',[$student])->getResultArray();
        $days=(int)(new \App\Services\CenterSettingsService())->get()['defaults']['makeup_days'];$eligible=$db->query("SELECT a.id,t.session_date,c.name class_name FROM attendance_records a JOIN teaching_sessions t ON t.id=a.session_id JOIN classes c ON c.id=t.class_id JOIN student_packages p ON p.id=a.student_package_id WHERE a.student_id=? AND a.status='excused' AND a.charged=1 AND a.makeup_booking_id IS NULL AND t.status<>'cancelled' AND p.state<>'transferred' AND t.session_date>=? AND NOT EXISTS(SELECT 1 FROM makeup_bookings m WHERE m.active_source_id=a.id) ORDER BY t.session_date DESC",[$student,date('Y-m-d',strtotime('-'.$days.' days'))])->getResultArray();
        $data=compact('s','packages','holds','makeups','eligible')+['credits'=>$fee->creditRows($student),'credit'=>$fee->credit($student)];return $this->request->isAJAX()?view('operations/_manage',$data):$this->page('operations/manage',$data+['title'=>'Quản lý gói & học phí']);
    }
    public function form(string $kind,int $id=0): string
    {
        if(!isset(LearningOperationsService::ACTIONS[$kind]))throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        $ops=new LearningOperationsService();$db=db_connect();$data=['kind'=>$kind,'id'=>$id,'title'=>LearningOperationsService::ACTIONS[$kind],'key'=>bin2hex(random_bytes(16)),'modal'=>$this->request->isAJAX(),'classes'=>$db->table('classes')->where(['deleted_at'=>null,'status'=>'active'])->orderBy('name')->get()->getResultArray(),'templates'=>$db->table('course_packages')->where('deleted_at',null)->orderBy('name')->get()->getResultArray()];
        try{
            if(in_array($kind,['renew','adjust','credit','transfer'],true)){$data['p']=$ops->package($id);$data['invoice']=(new FeeSettlementService())->invoice($data['p']);$data['credit']=(new FeeSettlementService())->credit((int)$data['p']['student_id']);}
            if($kind==='hold')$data['student']=$ops->student($id);
            if($kind==='refund')$data['receipt']=(new \App\Services\FinanceService())->receipt($id);
            if($kind==='makeup')$data['source']=$db->query('SELECT a.*,t.session_date,s.full_name FROM attendance_records a JOIN teaching_sessions t ON t.id=a.session_id JOIN students s ON s.id=a.student_id WHERE a.id=?',[$id])->getRowArray();
            if(in_array($kind,['holiday','delete_holiday','restore_holiday'],true))$data['holiday']=$id?$db->table('center_holidays')->where('id',$id)->get()->getRowArray():null;
        }catch(DomainException $e){return '<div class="alert alert-danger">'.esc($e->getMessage()).'</div>';}
        return $this->request->isAJAX()?view('operations/_form',$data):$this->page('operations/form',$data);
    }
    public function save(string $kind,int $id=0)
    {
        try{
            $actor=(int)auth()->id();$key=$this->postText('request_key');if(!preg_match('/^[a-f0-9]{32}$/D',$key))throw new DomainException('Biểu mẫu hết hạn. Hãy mở lại.');$ops=new LearningOperationsService();
            if($this->postText('confirm')==='1'){
                $stored=session()->get('learning_preview_'.$key);if(!$stored || $stored['actor']!==$actor || $stored['kind']!==$kind || $stored['id']!==$id || time()-$stored['time']>1800)throw new DomainException('Bản xem trước hết hạn, đóng modal và mở lại.');
                $ops->execute($stored['quote'],$key,$actor);session()->setFlashdata('message','Đã thực hiện: '.LearningOperationsService::ACTIONS[$kind].'.');return $this->request->isAJAX()?$this->modalResponse():redirect()->to(site_url('admin/finance'));
            }
            $quote=$ops->plan($kind,$id,$this->request->getPost(),$actor);session()->set('learning_preview_'.$key,['actor'=>$actor,'kind'=>$kind,'id'=>$id,'quote'=>$quote,'time'=>time()]);$data=['quote'=>$quote,'key'=>$key,'modal'=>$this->request->isAJAX(),'title'=>'Xác nhận '.LearningOperationsService::ACTIONS[$kind]];
            if($this->request->isAJAX())return $this->response->setJSON(['ok'=>true,'previewHtml'=>view('operations/_preview',$data),'csrf'=>['name'=>csrf_token(),'hash'=>csrf_hash()]]);
            return $this->page('operations/preview',$data);
        }catch(DomainException $e){return $this->request->isAJAX()?$this->modalResponse($e->getMessage()):redirect()->back()->withInput()->with('error',$e->getMessage());}
    }
    public function holidays(): string
    {
        $trash=$this->request->getGet('trash')==='1';$q=db_connect()->table('center_holidays h')->select('h.*,c.name class_name')->join('classes c','c.id=h.class_id','left');if($trash)$q->where('h.deleted_at !=',null);else $q->where('h.deleted_at',null);
        return $this->page('operations/holidays',['title'=>'Ngày nghỉ trung tâm','trash'=>$trash,'rows'=>$q->orderBy('h.starts_on','DESC')->get()->getResultArray()]);
    }
}
