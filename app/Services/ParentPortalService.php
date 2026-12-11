<?php
namespace App\Services;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\Shield\Models\UserModel;
use DomainException;
class ParentPortalService
{
    public function children(int $actor):array {
        if((int)auth()->id()===$actor && session('auth_version')!==null && (int)session('auth_version')!==(int)db_connect()->table('user_security')->where('user_id',$actor)->get()->getRow('version'))throw PageNotFoundException::forPageNotFound();
        $u=(new UserModel())->find($actor);if(!$u || !$u->active || $u->isBanned() || !$u->inGroup('parent'))throw PageNotFoundException::forPageNotFound();
        return db_connect()->query('SELECT DISTINCT s.id,s.code,s.full_name,s.started_on,s.status FROM students s JOIN student_guardians sg ON sg.student_id=s.id JOIN guardians g ON g.id=sg.guardian_id WHERE g.user_id=? AND g.deleted_at IS NULL AND sg.revoked_at IS NULL AND s.deleted_at IS NULL ORDER BY s.full_name',[$actor])->getResultArray();
    }
    public function child(int $student,int $actor):array {
        foreach($this->children($actor) as $s)if((int)$s['id']===$student)return $s;
        throw PageNotFoundException::forPageNotFound();
    }
    public function feedback(int $student):array {
        return db_connect()->query("SELECT f.id,f.title,f.report_on,f.content,f.homework,f.next_lesson,f.score,f.published_at,c.name class_name FROM student_feedback f JOIN classes c ON c.id=f.class_id WHERE f.student_id=? AND f.state='published' AND f.deleted_at IS NULL ORDER BY f.report_on DESC,f.id DESC LIMIT 100",[$student])->getResultArray();
    }
    public function data(int $student,int $actor):array {return (new PackageService())->transaction($actor,fn()=>$this->dataInside($student,$actor),false);}
    private function dataInside(int $student,int $actor):array {
        $s=$this->child($student,$actor);$db=db_connect();$today=date('Y-m-d');$until=date('Y-m-d',strtotime('+13 days'));$schedule=[];
        foreach($db->query('SELECT DISTINCT c.id,c.name FROM classes c JOIN enrollments e ON e.class_id=c.id WHERE e.student_id=? AND e.starts_on<=? AND (e.ends_on IS NULL OR e.ends_on>?) AND c.deleted_at IS NULL',[$student,$until,$today])->getResultArray() as $c){
            for($i=0;$i<14;$i++){$day=date('Y-m-d',strtotime($today.' +'.$i.' days'));if((new LearningOperationsService())->held($student,$day))continue;
                if(!$db->table('enrollments')->where(['student_id'=>$student,'class_id'=>$c['id']])->where('starts_on <=',$day)->groupStart()->where('ends_on',null)->orWhere('ends_on >',$day)->groupEnd()->countAllResults())continue;
                try{$o=(new ScheduleService())->occurrence((int)$c['id'],$day);$schedule[$c['id'].':'.$day]=['class_id'=>$c['id'],'class_name'=>$c['name'],'day'=>$day,'starts_at'=>$o['starts_at'],'ends_at'=>$o['ends_at'],'makeup'=>false];}catch(DomainException){}
            }
        }
        foreach($db->query("SELECT t.class_id,t.session_date day,t.starts_at,t.ends_at,c.name class_name FROM makeup_bookings m JOIN teaching_sessions t ON t.id=m.target_session_id JOIN classes c ON c.id=t.class_id WHERE m.student_id=? AND m.state='scheduled' AND t.status<>'cancelled' AND t.session_date BETWEEN ? AND ?",[$student,$today,$until])->getResultArray() as $r){$r['makeup']=true;$schedule[$r['class_id'].':'.$r['day']]=$r;}
        $schedule=array_values($schedule);usort($schedule,fn($a,$b)=>strcmp($a['starts_at'],$b['starts_at']));
        $attendance=$db->query("SELECT a.id,a.status,a.charged,a.makeup_booking_id,t.session_date,t.starts_at,c.name class_name,p.name package_name FROM attendance_records a JOIN teaching_sessions t ON t.id=a.session_id JOIN classes c ON c.id=t.class_id JOIN student_packages p ON p.id=a.student_package_id WHERE a.student_id=? AND t.status<>'cancelled' ORDER BY t.starts_at DESC,a.id DESC LIMIT 100",[$student])->getResultArray();
        $fees=array_values(array_filter((new FinanceService())->studentLedger(),fn($p)=>(int)$p['student_id']===$student && $p['package_id']));
        // Explicit projections keep receipt references, payer information and internal notes private.
        $receipts=$db->query("SELECT t.id,t.receipt_no,t.amount,t.method,t.occurred_at,COALESCE(f.amount,0) refunded FROM cash_transactions t LEFT JOIN(SELECT parent_receipt_id,SUM(amount) amount FROM cash_transactions WHERE kind='refund' AND refund_type='refund' GROUP BY parent_receipt_id) f ON f.parent_receipt_id=t.id WHERE t.student_id=? AND t.kind='receipt' AND NOT EXISTS(SELECT 1 FROM cash_transactions x WHERE x.parent_receipt_id=t.id AND x.refund_type IN ('correction','cancellation')) ORDER BY t.occurred_at DESC LIMIT 100",[$student])->getResultArray();
        $reminders=$db->query("SELECT r.id,r.subject,r.content,r.due_on,r.published_at,p.read_at FROM fee_reminders r LEFT JOIN portal_reads p ON p.kind='reminder' AND p.record_id=r.id AND p.record_version=r.content_version AND p.user_id=? WHERE EXISTS(SELECT 1 FROM reminder_recipients rr WHERE rr.reminder_id=r.id AND rr.user_id=?) AND r.student_id=? AND r.state='published' AND r.deleted_at IS NULL ORDER BY r.id DESC LIMIT 50",[$actor,$actor,$student])->getResultArray();
        $leaves=$db->table('leave_requests l')->select('l.id,l.day,l.reason,l.state,l.response,c.name class_name')->join('classes c','c.id=l.class_id')->where('student_id',$student)->orderBy('l.id','DESC')->limit(30)->get()->getResultArray();
        $holds=$db->table('student_holds')->select('starts_on,ends_on')->where(['student_id'=>$student,'cancelled_at'=>null])->where('ends_on >=',$today)->get()->getResultArray();
        $bills=array_values(array_map(static fn($r)=>array_intersect_key($r,array_flip(['document_no','due_on','total','allocated'])),array_filter((new FinanceService())->receivables(),fn($r)=>(int)$r['student_id']===$student && $r['state']==='posted')));
        return compact('bills','s','schedule','attendance','fees','receipts','reminders','leaves','holds')+['credit'=>(new FeeSettlementService())->credit($student),'feedback'=>$this->feedback($student),'balances'=>(new PackageService())->balances($student)];
    }
    public function read(string $kind,int $id,int $actor):void {(new PackageService())->transaction($actor,fn()=>$this->readInside($kind,$id,$actor),false);}
    private function readInside(string $kind,int $id,int $actor):void {
        if(!in_array($kind,['feedback','reminder'],true))throw PageNotFoundException::forPageNotFound();$table=$kind==='feedback'?'student_feedback':'fee_reminders';$db=db_connect();
        $r=$db->table($table)->where(['id'=>$id,'state'=>'published','deleted_at'=>null])->get()->getRowArray();if(!$r)throw PageNotFoundException::forPageNotFound();$this->child((int)$r['student_id'],$actor);if($kind==='reminder'&&!$db->table('reminder_recipients')->where(['reminder_id'=>$id,'user_id'=>$actor])->countAllResults())throw PageNotFoundException::forPageNotFound();
        $db->table('portal_reads')->ignore(true)->insert(['user_id'=>$actor,'kind'=>$kind,'record_id'=>$id,'record_version'=>$kind==='reminder'?$r['content_version']:$r['version'],'read_at'=>gmdate('Y-m-d H:i:s')]);
    }
    public function leave(int $student,array $in,int $actor):int {
        return (new PackageService())->transaction($actor,function()use($student,$in,$actor){
            $this->child($student,$actor);$db=db_connect();$key=$in['request_key']??'';if(!is_string($key)||!preg_match('/^[a-f0-9]{32}$/D',$key))throw new DomainException('Mở lại biểu mẫu xin nghỉ.');
            $class=PackageService::integer($in['class_id']??null,1,PHP_INT_MAX);$day=PackageService::day($in['day']??null);$reason=PackageService::reason($in['reason']??null);
            $old=$db->table('leave_requests')->where('request_key',$key)->get()->getRowArray();if($old){if((int)$old['student_id']!==$student||(int)$old['requested_by']!==$actor||$old['reason']!==$reason||$old['day']!==$day||(int)$old['class_id']!==$class)throw new DomainException('Mã yêu cầu đã sử dụng.');return (int)$old['id'];}
            if($day<date('Y-m-d')||$day>date('Y-m-d',strtotime('+90 days')))throw new DomainException('Chỉ xin nghỉ từ hôm nay, tối đa trước 90 ngày.');
            $occ=(new ScheduleService())->occurrence($class,$day);if($occ['starts_at']<=gmdate('Y-m-d H:i:s'))throw new DomainException('Buổi đã bắt đầu; vui lòng liên hệ trung tâm.');
            $session=['id'=>$db->table('teaching_sessions')->where(['class_id'=>$class,'session_date'=>$day])->get()->getRow('id'),'class_id'=>$class,'session_date'=>$day];
            if(!in_array($student,array_map('intval',array_column((new AttendanceService())->roster($session),'id')),true))throw new DomainException('Học sinh không có ca học vào ngày này.');
            if($db->table('leave_requests')->where(['student_id'=>$student,'class_id'=>$class,'day'=>$day])->whereIn('state',['pending','approved'])->countAllResults())throw new DomainException('Đã có yêu cầu xin nghỉ cho buổi này.');
            $db->table('leave_requests')->insert(['student_id'=>$student,'class_id'=>$class,'day'=>$day,'reason'=>$reason,'requested_by'=>$actor,'created_at'=>gmdate('Y-m-d H:i:s'),'request_key'=>$key]);$id=(int)$db->insertID();(new AuditService())->record($actor,'portal.leave.requested','leave_requests',$id,null,['student_id'=>$student,'day'=>$day]);return $id;
        },false);
    }
}
