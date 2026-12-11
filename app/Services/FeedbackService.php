<?php
namespace App\Services;
use App\Policies\TrainingAccess;
use DomainException;
class FeedbackService
{
    public function row(int $id,int $actor):array {
        $r=db_connect()->table('student_feedback')->where('id',$id)->get()->getRowArray();if(!$r)throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();(new TrainingAccess())->classroom((int)$r['class_id'],$actor);return $r;
    }
    public function listing(int $actor,bool $trash=false,int $student=0,int $page=1):array {
        $classes=(new TrainingAccess())->classQuery($actor)->select('c.id');$q=db_connect()->table('student_feedback f')->select('f.*,s.full_name,c.name class_name')->join('students s','s.id=f.student_id')->join('classes c','c.id=f.class_id')->whereIn('f.class_id',$classes);
        $q->where($trash?'f.deleted_at !=':'f.deleted_at',null);if($student)$q->where('f.student_id',$student);$count=(clone $q)->countAllResults();return ['rows'=>$q->orderBy('f.report_on','DESC')->orderBy('f.id','DESC')->get(15,(max(1,$page)-1)*15)->getResultArray(),'count'=>$count];
    }
    public function save(?int $id,array $in,int $actor):int {
        return (new PackageService())->transaction($actor,function()use($id,$in,$actor){
            $db=db_connect();$before=$id?$this->row($id,$actor):null;if($before && ($before['deleted_at'] || (int)$before['version']!==PackageService::integer($in['version']??null,1,PHP_INT_MAX)))throw new DomainException('Nhận xét đã thay đổi. Hãy mở lại.');
            $class=PackageService::integer($in['class_id']??null,1,PHP_INT_MAX);(new TrainingAccess())->classroom($class,$actor);$student=PackageService::integer($in['student_id']??null,1,PHP_INT_MAX);(new TrainingAccess())->student($student,$actor);
            $session=($in['session_id']??'')===''?null:PackageService::integer($in['session_id'],1,PHP_INT_MAX);$day=PackageService::day($in['report_on']??null);
            if($session){$s=$db->table('teaching_sessions')->where(['id'=>$session,'class_id'=>$class])->get()->getRowArray();if(!$s||$s['status']==='cancelled')throw new DomainException('Buổi học không hợp lệ.');$day=$s['session_date'];}
            if($day>date('Y-m-d'))throw new DomainException('Không ghi nhận xét cho ngày chưa diễn ra.');
            $eligible=$db->query('SELECT id FROM enrollments WHERE student_id=? AND class_id=? AND starts_on<=? AND (ends_on IS NULL OR ends_on>?) LIMIT 1',[$student,$class,$day,$day])->getRowArray();
            if(!$eligible && !($session && $db->table('attendance_records')->where(['session_id'=>$session,'student_id'=>$student])->countAllResults()))throw new DomainException('Học sinh không thuộc ca vào ngày nhận xét.');
            $data=['student_id'=>$student,'class_id'=>$class,'session_id'=>$session,'report_on'=>$day];foreach(['title'=>200,'content'=>10000,'homework'=>5000,'next_lesson'=>5000,'internal_note'=>5000] as $field=>$max){$value=$in[$field]??'';if(!is_string($value)||mb_strlen($value)>$max||in_array($field,['title','content'])&&trim($value)==='')throw new DomainException('Nhập tiêu đề, nội dung và giữ độ dài hợp lệ.');$data[$field]=trim($value);}
            $score=$in['score']??'';if(!is_string($score)||($score!==''&&(!preg_match('/^(?:[0-9](?:\.[0-9]{1,2})?|10(?:\.0{1,2})?)$/D',$score))))throw new DomainException('Điểm tùy chọn từ 0 đến 10, tối đa 2 số lẻ.');$data['score']=$score!==''?$score:null;
            $state=$in['state']??'';if(!in_array($state,['draft','published'],true))throw new DomainException('Chọn Nháp hoặc Công bố.');$now=gmdate('Y-m-d H:i:s');$data+=['state'=>$state,'published_at'=>$state==='published'?($before['published_at']??$now):null,'updated_at'=>$now,'updated_by'=>$actor,'version'=>(int)($before['version']??0)+1];
            if($id){PackageService::reason($in['reason']??null);$db->table('student_feedback')->where('id',$id)->update($data);}else{$db->table('student_feedback')->insert($data+['created_at'=>$now,'created_by'=>$actor]);$id=(int)$db->insertID();}
            (new AuditService())->record($actor,'feedback.saved','student_feedback',$id,$before,$data,$in['reason']??null);return $id;
        },false);
    }
    public function action(int $id,string $action,int $version,string $reason,int $actor):void {
        (new PackageService())->transaction($actor,function()use($id,$action,$version,$reason,$actor){$r=$this->row($id,$actor);$reason=PackageService::reason($reason);if(!in_array($action,['delete','restore'],true)||(int)$r['version']!==$version||($action==='delete')===(bool)$r['deleted_at'])throw new DomainException('Nhận xét đã thay đổi.');if($action==='restore')(new TrainingAccess())->student((int)$r['student_id'],$actor);$data=['deleted_at'=>$action==='delete'?gmdate('Y-m-d H:i:s'):null,'deleted_by'=>$action==='delete'?$actor:null,'delete_reason'=>$action==='delete'?$reason:null,'version'=>$version+1,'updated_at'=>gmdate('Y-m-d H:i:s'),'updated_by'=>$actor];db_connect()->table('student_feedback')->where('id',$id)->update($data);(new AuditService())->record($actor,'feedback.'.$action,'student_feedback',$id,$r,$data,$reason);},false);
    }
}
