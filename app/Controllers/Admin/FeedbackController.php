<?php
namespace App\Controllers\Admin;
use App\Controllers\BaseController;
use App\Services\FeedbackService;
use App\Policies\TrainingAccess;
use DomainException;
class FeedbackController extends BaseController
{
    public function index():string {
        $trash=$this->request->getGet('trash')==='1';$student=(int)$this->request->getGet('student');$page=max(1,(int)$this->request->getGet('page'));$data=(new FeedbackService())->listing((int)auth()->id(),$trash,$student,$page);
        return $this->page('feedback/index',$data+['title'=>'Nhận xét học tập','trash'=>$trash,'student'=>$student,'pager'=>service('pager')->makeLinks($page,15,$data['count'])]);
    }
    public function form(?int $id=null):string {
        $actor=(int)auth()->id();$row=$id?(new FeedbackService())->row($id,$actor):['student_id'=>$this->request->getGet('student')??'','session_id'=>$this->request->getGet('session')??'','class_id'=>$this->request->getGet('class')??'','report_on'=>is_string($this->request->getGet('day'))?$this->request->getGet('day'):date('Y-m-d')];$a=new TrainingAccess();
        $classes=$a->classQuery($actor)->select('c.id,c.name')->orderBy('c.name')->get()->getResultArray();$students=$a->studentQuery($actor)->select('s.id,s.full_name,s.code')->orderBy('s.full_name')->get()->getResultArray();$ids=array_column($classes,'id');
        $sessions=$ids?db_connect()->table('teaching_sessions t')->select('t.id,t.class_id,t.session_date,c.name class_name')->join('classes c','c.id=t.class_id')->whereIn('t.class_id',$ids)->where('t.status !=','cancelled')->where('t.session_date <=',date('Y-m-d'))->orderBy('t.session_date','DESC')->limit(200)->get()->getResultArray():[];
        $data=compact('row','classes','students','sessions','id')+['modal'=>$this->request->isAJAX(),'title'=>$id?'Sửa nhận xét':'Thêm nhận xét'];return $this->request->isAJAX()?view('feedback/_form',$data):$this->page('feedback/form',$data);
    }
    public function save(?int $id=null){try{(new FeedbackService())->save($id,$this->request->getPost(),(int)auth()->id());return $this->request->isAJAX()?$this->modalResponse():redirect()->to(site_url('admin/feedback'))->with('message','Đã lưu nhận xét.');}catch(DomainException $e){return $this->request->isAJAX()?$this->modalResponse($e->getMessage()):redirect()->back()->withInput()->with('error',$e->getMessage());}}
    public function action(int $id){try{(new FeedbackService())->action($id,$this->postText('action'),(int)$this->postText('version'),$this->postText('reason'),(int)auth()->id());return $this->modalResponse();}catch(DomainException $e){return $this->modalResponse($e->getMessage());}}
}
