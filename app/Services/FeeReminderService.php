<?php
namespace App\Services;
use App\Policies\TrainingAccess;
use DomainException;
class FeeReminderService
{
    public function debt(int $student):int {foreach((new FinanceService())->debts() as $r)if((int)$r['student_id']===$student)return (int)$r['balance'];return 0;}
    public function compose(int $student,int $actor):array {
        (new TrainingAccess())->requireOwner($actor);$s=(new LearningOperationsService())->student($student);$debt=$this->debt($student);$center=(new CenterSettingsService())->get();$due=date('Y-m-d',strtotime('+7 days'));$credit=(new FeeSettlementService())->credit($student);$amount=number_format(max(0,$debt-$credit),0,',','.').' đ';
        $content=implode(PHP_EOL,['Kính gửi phụ huynh em '.$s['full_name'].'.',$center['name'].' xin thông báo học phí dự kiến cần đóng thêm: '.$amount.'.'.($credit>0?' Công nợ ghi sổ '.number_format($debt,0,',','.').' đ, tiền dư chờ phân bổ '.number_format($credit,0,',','.').' đ; trung tâm sẽ đối chiếu trước khi thu.':''),'Kính mong phụ huynh sắp xếp thanh toán và liên hệ trung tâm nếu cần đối chiếu.','Xin cảm ơn phụ huynh!']);
        return ['student_id'=>$student,'subject'=>'Nhắc học phí · '.$s['full_name'],'content'=>$content,'due_on'=>$due,'debt_snapshot'=>$debt,'expected_credit'=>$credit,'state'=>'draft','request_key'=>bin2hex(random_bytes(16)),'student_name'=>$s['full_name']];
    }
    public function row(int $id,int $actor):array {(new TrainingAccess())->requireOwner($actor);$r=db_connect()->table('fee_reminders')->where('id',$id)->get()->getRowArray();if(!$r)throw new DomainException('Không có lời nhắc.');return $r;}
    public function save(?int $id,array $in,int $actor):int {
        return (new PackageService())->transaction($actor,function()use($id,$in,$actor){
            $db=db_connect();$old=$id?$this->row($id,$actor):null;$student=PackageService::integer($in['student_id']??null,1,PHP_INT_MAX);(new LearningOperationsService())->student($student);
            $key=$in['request_key']??'';if(!is_string($key)||!preg_match('/^[a-f0-9]{32}$/D',$key))throw new DomainException('Mở lại biểu mẫu.');
            if(!$id && ($existing=$db->table('fee_reminders')->where('request_key',$key)->get()->getRowArray())){if((int)$existing['created_by']!==$actor||(int)$existing['student_id']!==$student)throw new DomainException('Mã đã dùng.');return (int)$existing['id'];}
            if($old && ($old['deleted_at'] || (int)$old['version']!==PackageService::integer($in['version']??null,1,PHP_INT_MAX) || (int)$old['student_id']!==$student))throw new DomainException('Lời nhắc đã thay đổi.');
            $debt=$this->debt($student);if($debt<=0)throw new DomainException('Học sinh hiện không còn nợ. Không phát hành lời nhắc mới.');if($debt!==PackageService::integer($in['expected_debt']??null,0,999999999999))throw new DomainException('Công nợ vừa thay đổi. Mở lại để soạn theo số mới.');
            if((new FeeSettlementService())->credit($student)!==PackageService::integer($in['expected_credit']??0,0,999999999999))throw new DomainException('Tiền dư vừa thay đổi, hãy mở lại lời nhắc.');
            $subject=$in['subject']??'';$content=$in['content']??'';if(!is_string($subject)||trim($subject)===''||mb_strlen($subject)>200||!is_string($content)||trim($content)===''||mb_strlen($content)>10000)throw new DomainException('Nhập tiêu đề và nội dung hợp lệ.');$state=$in['state']??'';if(!in_array($state,['draft','published'],true))throw new DomainException('Chọn Nháp hoặc Hiện trên cổng phụ huynh.');$due=PackageService::day($in['due_on']??null);$now=gmdate('Y-m-d H:i:s');
            $data=['student_id'=>$student,'subject'=>trim($subject),'content'=>trim($content),'due_on'=>$due,'debt_snapshot'=>$debt,'state'=>$state,'published_at'=>$state==='published'?($old['published_at']??$now):null,'updated_at'=>$now,'version'=>(int)($old['version']??0)+1,'content_version'=>(int)($old['content_version']??0)+1];
            if($id){$reason=PackageService::reason($in['reason']??null);$db->table('fee_reminders')->where('id',$id)->update($data);}else{$reason=null;$db->table('fee_reminders')->insert($data+['request_key'=>$key,'created_at'=>$now,'created_by'=>$actor]);$id=(int)$db->insertID();}
            if($state==='published' && (!$old || $old['state']==='draft'))foreach($db->query("SELECT DISTINCT g.user_id FROM guardians g JOIN student_guardians sg ON sg.guardian_id=g.id JOIN users u ON u.id=g.user_id JOIN auth_groups_users a ON a.user_id=u.id AND a.group='parent' WHERE sg.student_id=? AND sg.revoked_at IS NULL AND g.deleted_at IS NULL AND u.deleted_at IS NULL AND u.active=1 AND (u.status IS NULL OR u.status<>'banned')",[$student])->getResultArray() as $r)$db->table('reminder_recipients')->ignore(true)->insert(['reminder_id'=>$id,'user_id'=>$r['user_id']]);
            (new AuditService())->record($actor,'reminders.saved','fee_reminders',$id,$old,$data,$reason);return $id;
        });
    }
    public function action(int $id,string $action,int $version,string $reason,int $actor):void {
        (new PackageService())->transaction($actor,function()use($id,$action,$version,$reason,$actor){$r=$this->row($id,$actor);$reason=PackageService::reason($reason);if((int)$r['version']!==$version)throw new DomainException('Lời nhắc đã thay đổi.');$now=gmdate('Y-m-d H:i:s');
            if(in_array($action,['delete','restore'],true)){if(($action==='delete')===(bool)$r['deleted_at'])throw new DomainException('Trạng thái đã thay đổi.');$data=['deleted_at'=>$action==='delete'?$now:null,'deleted_by'=>$action==='delete'?$actor:null,'delete_reason'=>$action==='delete'?$reason:null];}
            elseif($action==='sent'&&!$r['deleted_at'])$data=['manual_sent_at'=>$now,'manual_sent_by'=>$actor];else throw new DomainException('Thao tác không hợp lệ.');
            $data+=['version'=>$version+1,'updated_at'=>$now];db_connect()->table('fee_reminders')->where('id',$id)->update($data);(new AuditService())->record($actor,'reminders.'.$action,'fee_reminders',$id,$r,$data,$reason);
        });
    }
}
