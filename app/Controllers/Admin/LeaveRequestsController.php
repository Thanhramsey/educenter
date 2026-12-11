<?php
namespace App\Controllers\Admin;
use App\Controllers\BaseController;
use App\Policies\TrainingAccess;
use App\Services\{PackageService,AuditService};
use DomainException;
class LeaveRequestsController extends BaseController
{
    public function index():string {$a=(new TrainingAccess())->classQuery((int)auth()->id())->select('c.id');$page=max(1,(int)$this->request->getGet('page'));$q=db_connect()->table('leave_requests l')->select('l.*,s.full_name,c.name class_name')->join('students s','s.id=l.student_id')->join('classes c','c.id=l.class_id')->whereIn('l.class_id',$a);$count=(clone $q)->countAllResults();return $this->page('portal/requests',['title'=>'Xin nghỉ học','rows'=>$q->orderBy('l.id','DESC')->get(15,($page-1)*15)->getResultArray(),'pager'=>service('pager')->makeLinks($page,15,$count)]);}
    public function form(int $id):string {$r=db_connect()->table('leave_requests')->where('id',$id)->get()->getRowArray();if(!$r)throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();(new TrainingAccess())->classroom((int)$r['class_id'],(int)auth()->id());return view('portal/_response',['r'=>$r]);}
    public function respond(int $id){try{(new PackageService())->transaction((int)auth()->id(),function()use($id){$db=db_connect();$r=$db->table('leave_requests')->where('id',$id)->get()->getRowArray();if(!$r)throw new DomainException('Yêu cầu không còn tồn tại.');(new TrainingAccess())->classroom((int)$r['class_id'],(int)auth()->id());if((int)$r['version']!==(int)$this->postText('version'))throw new DomainException('Yêu cầu đã được phản hồi.');$state=$this->postText('state');if(!in_array($state,['approved','rejected'],true))throw new DomainException('Chọn phản hồi.');$response=PackageService::reason($this->postText('response'));$data=['state'=>$state,'response'=>$response,'responded_by'=>(int)auth()->id(),'responded_at'=>gmdate('Y-m-d H:i:s'),'version'=>(int)$r['version']+1];$db->table('leave_requests')->where('id',$id)->update($data);(new AuditService())->record((int)auth()->id(),'portal.leave.responded','leave_requests',$id,$r,$data,$response);},false);return $this->modalResponse();}catch(DomainException $e){return $this->modalResponse($e->getMessage());}}
}
