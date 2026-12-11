<?php
namespace App\Services;
use DomainException;
class LearningOperationsService
{
    public const ACTIONS=['renew'=>'Học tiếp khóa mới','adjust'=>'Điều chỉnh học phí','credit'=>'Dùng tiền dư đóng học phí','refund'=>'Hoàn tiền thực tế','hold'=>'Bảo lưu học sinh','resume'=>'Kết thúc bảo lưu','transfer'=>'Chuyển gói học','makeup'=>'Xếp học bù','cancel_makeup'=>'Hủy lịch học bù','holiday'=>'Ngày nghỉ trung tâm','delete_holiday'=>'Xóa ngày nghỉ','restore_holiday'=>'Khôi phục ngày nghỉ'];
    public function package(int $id): array
    {
        $db=db_connect();$row=$db->table('student_packages')->where('id',$id)->get()->getRowArray();if(!$row)throw new DomainException('Không tìm thấy gói.');$student=$this->student((int)$row['student_id']);
        $row['used']=(int)($db->table('package_entries')->selectSum('delta')->where('student_package_id',$id)->get()->getRow('delta')??0);$row['remaining']=(int)$row['total_sessions']-$row['used'];if($row['remaining']<0)throw new DomainException('Gói có số dư âm, cần đối soát.');$row['student_name']=$student['full_name'];return $row;
    }
    public function student(int $id): array { $s=db_connect()->table('students')->where(['id'=>$id,'deleted_at'=>null])->get()->getRowArray();if(!$s)throw new DomainException('Không tìm thấy học sinh.');return $s; }
    public function held(int $student,string $day): bool {return db_connect()->table('student_holds')->where('student_id',$student)->where('cancelled_at',null)->where('starts_on <=',$day)->where('ends_on >=',$day)->countAllResults()>0;}
    public function holiday(int $class,string $day): bool {return db_connect()->table('center_holidays')->where('deleted_at',null)->where('starts_on <=',$day)->where('ends_on >=',$day)->groupStart()->where('class_id',null)->orWhere('class_id',$class)->groupEnd()->countAllResults()>0;}
    private function currentPackage(array $p): void {if($p['state']!=='active')throw new DomainException('Gói đã kết thúc hoặc chuyển; không được tiếp tục thay đổi quyền học.');}
    private function integer(array $in,string $key,int $min=0,int $max=999999999999): int {return PackageService::integer($in[$key]??null,$min,$max);}
    private function roundRatio(int $amount,int $n,int $d): int {return intdiv($amount*$n+intdiv($d,2),$d);}
    public function plan(string $kind,int $id,array $in,int $actor): array
    {
        (new \App\Policies\TrainingAccess())->requireOwner($actor);if(!isset(self::ACTIONS[$kind]))throw new DomainException('Thao tác không hợp lệ.');
        $db=db_connect();$fee=new FeeSettlementService();$reason=PackageService::reason($in['reason']??null);$data=['reason'=>$reason];$details=[];$baseline=[];
        if(in_array($kind,['renew','adjust','credit','transfer'],true)){
            $p=$this->package($id);$r=$fee->invoice($p);$baseline=['package'=>$p,'invoice'=>$r,'credit'=>$fee->credit((int)$p['student_id'])];$details=['Học sinh'=>$p['student_name'],'Gói hiện tại'=>$p['name'],'Buổi đã dùng / còn lại'=>$p['used'].' / '.$p['remaining']];
            if($kind==='renew'||$kind==='transfer'){
                if($kind==='transfer')$this->currentPackage($p);
                $target=(new PackageService())->template($this->integer($in,'course_package_id',1));if((int)$target['total_sessions']>10000)throw new DomainException('Gói mới vượt giới hạn.');
                $day=PackageService::day($in['starts_on']??null);if($day<date('Y-m-d') || $day<$p['starts_on'])throw new DomainException('Ngày áp dụng phải từ hôm nay và không trước gói cũ.');
                if($kind==='transfer' && $day!==date('Y-m-d'))throw new DomainException('Chuyển gói áp dụng hôm nay để chốt đúng số buổi chưa dùng.');
                if($kind==='renew' && $p['state']==='transferred')throw new DomainException('Gói đã chuyển, hãy học tiếp từ gói đang sử dụng.');
                if($kind==='renew' && $p['remaining']>0 && ($in['approve_early']??'')!=='1')throw new DomainException('Gói cũ còn buổi. Cần xác nhận mua thêm gói, số buổi cũ vẫn giữ nguyên.');
                if($this->held((int)$p['student_id'],$day))throw new DomainException('Học sinh đang bảo lưu vào ngày áp dụng.');
                $baseline['target']=$target;$data+=['course_package_id'=>(int)$target['id'],'starts_on'=>$day];$details+=['Gói mới'=>$target['name'],'Học phí gói mới'=>(int)$target['price'].' đ','Số buổi mới'=>(int)$target['total_sessions'],'Hạn mức nghỉ gói mới'=>'Có phép: '.$target['excused_allowance'].' · Không phép: '.$target['unexcused_allowance'],'Cảnh báo từ buổi'=>(int)$target['warning_from_session'],'Áp dụng từ'=>$day];
                if($kind==='transfer'){
                    if($p['remaining']<=0)throw new DomainException('Gói đã hết buổi, hãy dùng Học tiếp.');
                    $unfinished=$db->query("SELECT COUNT(*) n FROM makeup_bookings WHERE student_package_id=? AND state IN ('scheduled','fulfilled')",[$id])->getRow('n');if($unfinished)throw new DomainException('Gói có lịch/quyền học bù đã xếp. Cần xử lý học bù trước khi chuyển.');
                    $future=$db->query("SELECT COUNT(*) n FROM attendance_records a JOIN teaching_sessions t ON t.id=a.session_id WHERE a.student_package_id=? AND t.session_date>=? AND a.status<>'unmarked' AND t.status<>'cancelled'",[$id,date('Y-m-d')])->getRow('n');if($future)throw new DomainException('Gói có điểm danh hôm nay hoặc tương lai. Chuyển sau ngày đó hoặc xử lý điểm danh trước.');
                    $unused=$this->roundRatio($r['total'],$p['remaining'],(int)$p['total_sessions']);$targetOld=$r['total']-$unused;$released=max(0,$r['allocated']-$targetOld);$apply=min($released,(int)$target['price']);$data+=['old_total'=>$targetOld,'credit_to_apply'=>$apply];
                    $details+=['Giá trị chưa dùng được giảm ở gói cũ'=>$unused.' đ ('.$r['total'].' × '.$p['remaining'].' / '.$p['total_sessions'].', làm tròn VNĐ)','Học phí giữ lại ở gói cũ'=>$targetOld.' đ','Tiền đã đóng được chuyển sang gói mới'=>$apply.' đ','Gói mới còn phải đóng'=>((int)$target['price']-$apply).' đ','Tiền dư còn lại sau chuyển'=>($baseline['credit']+$released-$apply).' đ','Lưu ý'=>'Gói cũ ngừng sử dụng từ hôm nay. Ca đang học giữ nguyên; hạn mức nghỉ gói mới bắt đầu lại.'];
                }else $details['Lưu ý']='Tạo đăng ký và khoản học phí mới, không tự ghi nhận tiền đã đóng; giữ ca và lịch sử gói cũ.';
            }elseif($kind==='adjust'){
                $target=$this->integer($in,'target_amount');$due=PackageService::day($in['due_on']??$r['due_on']??date('Y-m-d'));$data+=['target_amount'=>$target,'due_on'=>$due];$details+=['Học phí trước điều chỉnh'=>$r['total'].' đ','Học phí sau điều chỉnh'=>$target.' đ','Chênh lệch'=>($target-$r['total']).' đ','Đã thanh toán được giữ lại'=>min($target,$r['allocated']).' đ','Tiền giải phóng thành số dư'=>max(0,$r['allocated']-$target).' đ','Công nợ sau điều chỉnh'=>max(0,$target-$r['allocated']).' đ','Hạn đóng mới'=>$due,'Lưu ý'=>'Giảm học phí không phải hoàn tiền. Tiền dư được giữ riêng để dùng cho gói khác hoặc hoàn thực tế.'];
            }else{
                $amount=$this->integer($in,'amount',1);if($amount>$r['debt'] || $amount>$baseline['credit'])throw new DomainException('Số tiền vượt công nợ hoặc tiền dư hiện có.');$data['amount']=$amount;$details+=['Dùng tiền dư'=>$amount.' đ','Nợ sau phân bổ'=>($r['debt']-$amount).' đ','Lưu ý'=>'Không tạo phiếu thu mới vì trung tâm không nhận thêm tiền.'];
            }
        }elseif($kind==='refund'){
            $receipt=$db->table('cash_transactions')->where(['id'=>$id,'kind'=>'receipt'])->get()->getRowArray();if(!$receipt)throw new DomainException('Không tìm thấy phiếu thu.');$s=$this->student((int)$receipt['student_id']);$credit=null;foreach($fee->creditRows((int)$receipt['student_id']) as $c)if((int)$c['id']===$id)$credit=$c;
            $amount=$this->integer($in,'amount',1);$day=PackageService::day($in['occurred_on']??null);if($day>date('Y-m-d')||$day<substr($receipt['occurred_at'],0,10))throw new DomainException('Ngày hoàn không trước ngày thu và không sau hôm nay.');
            $method=$in['method']??'';if(!in_array($method,['cash','bank','card','other'],true))throw new DomainException('Chọn hình thức hoàn.');if(!$credit || $amount>(int)$credit['amount']-(int)$credit['refunded'])throw new DomainException('Hoàn vượt số tiền thu còn lại.');$data+=['amount'=>$amount,'occurred_on'=>$day,'method'=>$method];$baseline=$credit;$details=['Học sinh'=>$s['full_name'],'Phiếu thu'=>$receipt['receipt_no'],'Đã hoàn'=>(int)$credit['refunded'].' đ','Hoàn lần này'=>$amount.' đ','Phần học phí đã thanh toán sẽ được gỡ'=>max(0,$amount-$credit['credit']).' đ','Lưu ý'=>'Chỉ xác nhận khi trung tâm đã trả tiền thực tế. Hoàn tiền không tự giảm nghĩa vụ học phí; khoản còn phải đóng có thể tăng.'];
        }elseif($kind==='hold'){
            $s=$this->student($id);$start=PackageService::day($in['starts_on']??null);$end=PackageService::day($in['ends_on']??null);$max=(new CenterSettingsService())->get()['defaults']['max_hold_days'];
            if((int)$max<1||$start<date('Y-m-d')||$end<$start||strtotime($end)-strtotime($start)>max(0,(int)$max-1)*86400)throw new DomainException('Khoảng bảo lưu phải từ hôm nay, tối đa '.$max.' ngày.');
            if($db->table('student_holds')->where('student_id',$id)->where('cancelled_at',null)->where('starts_on <=',$end)->where('ends_on >=',$start)->countAllResults())throw new DomainException('Khoảng bảo lưu chồng với lịch bảo lưu hiện có.');
            if($db->query("SELECT COUNT(*) n FROM attendance_records a JOIN teaching_sessions t ON t.id=a.session_id WHERE a.student_id=? AND t.session_date BETWEEN ? AND ? AND a.status<>'unmarked' AND t.status<>'cancelled'",[$id,$start,$end])->getRow('n'))throw new DomainException('Khoảng bảo lưu có điểm danh đã ghi. Hãy sửa ngày bắt đầu.');
            if($db->query("SELECT COUNT(*) n FROM makeup_bookings m JOIN teaching_sessions t ON t.id=m.target_session_id WHERE m.student_id=? AND m.state='scheduled' AND t.session_date BETWEEN ? AND ?",[$id,$start,$end])->getRow('n'))throw new DomainException('Có lịch học bù trong thời gian bảo lưu. Cần hủy/đổi học bù trước.');
            $baseline=['student'=>$s,'packages'=>(new PackageService())->balances($id)];$data+=['starts_on'=>$start,'ends_on'=>$end];$details=['Học sinh'=>$s['full_name'],'Các ca áp dụng'=>implode('; ',array_column($db->query('SELECT DISTINCT c.name FROM enrollments e JOIN classes c ON c.id=e.class_id WHERE e.student_id=? AND e.starts_on<=? AND (e.ends_on IS NULL OR e.ends_on>?)',[$id,$end,$start])->getResultArray(),'name'))?:'Chưa xếp ca','Thời gian bảo lưu'=>$start.' → '.$end.' (gồm cả ngày cuối)','Áp dụng'=>'Tất cả ca của học sinh trong khoảng này. Không xuất hiện trong danh sách điểm danh, không bị tính vắng.','Học phí và số buổi'=>'Giữ nguyên số buổi còn lại và công nợ đã ghi sổ. Không tự hoàn tiền.'];
        }elseif($kind==='resume'){
            $hold=$db->table('student_holds')->where(['id'=>$id,'cancelled_at'=>null])->get()->getRowArray();if(!$hold||$hold['ends_on']<date('Y-m-d'))throw new DomainException('Bảo lưu đã kết thúc hoặc bị hủy.');$s=$this->student((int)$hold['student_id']);$baseline=$hold;$details=['Học sinh'=>$s['full_name'],'Bảo lưu hiện tại'=>$hold['starts_on'].' → '.$hold['ends_on'],'Kết quả'=>'Trở lại học từ hôm nay. Giai đoạn bảo lưu đã qua vẫn được giữ trong lịch sử.'];
        }elseif($kind==='makeup'){
            $a=$db->query("SELECT a.*,t.session_date,t.status session_status FROM attendance_records a JOIN teaching_sessions t ON t.id=a.session_id WHERE a.id=?",[$id])->getRowArray();
            if(!$a||$a['status']!=='excused'||(int)$a['charged']!==1||$a['makeup_booking_id']||$a['session_status']==='cancelled')throw new DomainException('Chỉ học bù miễn trừ cho buổi vắng có phép đã bị tính 1 buổi.');
            if($db->table('makeup_bookings')->where('active_source_id',$id)->countAllResults())throw new DomainException('Buổi này đã có lịch hoặc đã học bù.');
            $p=$this->package((int)$a['student_package_id']);if($p['state']==='transferred')throw new DomainException('Gói đã chuyển không thể xếp học bù.');$class=$this->integer($in,'class_id',1);$day=PackageService::day($in['day']??null);if($day<date('Y-m-d')||$day<=$a['session_date'])throw new DomainException('Chọn ngày học bù từ hôm nay và sau buổi gốc.');
            $limit=(int)(new CenterSettingsService())->get()['defaults']['makeup_days'];if($day>date('Y-m-d',strtotime($a['session_date'].' +'.$limit.' days')))throw new DomainException('Buổi học bù vượt hạn '.$limit.' ngày tính từ buổi vắng.');
            if($this->held((int)$a['student_id'],$day))throw new DomainException('Học sinh đang bảo lưu vào ngày học bù.');if($this->holiday($class,$day))throw new DomainException('Ngày học bù trùng ngày nghỉ.');
            $occ=(new ScheduleService())->occurrence($class,$day);if($occ['starts_at']<=gmdate('Y-m-d H:i:s'))throw new DomainException('Ca học bù phải chưa bắt đầu.');
            $c=$db->table('classes')->where(['id'=>$class,'deleted_at'=>null,'status'=>'active'])->get()->getRowArray();if(!$c)throw new DomainException('Ca học bù không tồn tại.');
            $session=$db->table('teaching_sessions')->where(['class_id'=>$class,'session_date'=>$day])->get()->getRowArray();$sessionId=$session?(int)$session['id']:0;
            if($sessionId){$targetAttendance=$db->table('attendance_records')->where(['session_id'=>$sessionId,'student_id'=>$a['student_id']])->get()->getRowArray();if($targetAttendance && ($targetAttendance['status']!=='unmarked' || !$targetAttendance['makeup_booking_id'] || !$db->table('makeup_bookings')->where(['id'=>$targetAttendance['makeup_booking_id'],'state'=>'cancelled'])->countAllResults()))throw new DomainException('Học sinh đã có điểm danh ở buổi đích.');}
            if($sessionId && $db->table('makeup_bookings')->where(['target_session_id'=>$sessionId,'student_id'=>$a['student_id']])->whereIn('state',['scheduled','fulfilled'])->countAllResults())throw new DomainException('Học sinh đã có lịch bù tại buổi đích.');
            $participants=$db->query('SELECT DISTINCT student_id FROM enrollments WHERE class_id=? AND starts_on<=? AND (ends_on IS NULL OR ends_on>?)',[$class,$day,$day])->getResultArray();$people=array_map('intval',array_column($participants,'student_id'));
            if($sessionId){foreach($db->table('makeup_bookings')->where('target_session_id',$sessionId)->whereIn('state',['scheduled','fulfilled'])->get()->getResultArray() as $m)$people[]=(int)$m['student_id'];}$people=array_unique($people);
            if($c['capacity']!==null && !in_array((int)$a['student_id'],$people,true) && count($people)>=(int)$c['capacity'])throw new DomainException('Ca học bù đã đầy.');
            $conflict=$db->query("SELECT t.id FROM teaching_sessions t WHERE t.status<>'cancelled' AND t.starts_at<? AND t.ends_at>? AND t.class_id<>? AND (EXISTS(SELECT 1 FROM enrollments e WHERE e.student_id=? AND e.class_id=t.class_id AND e.starts_on<=? AND (e.ends_on IS NULL OR e.ends_on>?)) OR EXISTS(SELECT 1 FROM makeup_bookings m WHERE m.target_session_id=t.id AND m.student_id=? AND m.state IN ('scheduled','fulfilled'))) LIMIT 1",[$occ['ends_at'],$occ['starts_at'],$class,$a['student_id'],$day,$day,$a['student_id']])->getRowArray();if($conflict)throw new DomainException('Học sinh có ca khác trùng giờ học bù.');
            $data+=['class_id'=>$class,'day'=>$day];$baseline=['source'=>$a,'package'=>$p,'target'=>$occ,'participants'=>$people];$details=['Học sinh'=>$p['student_name'],'Buổi vắng gốc'=>$a['session_date'],'Ca bù'=>$c['name'],'Ngày bù'=>$day,'Số buổi tính thêm'=>0,'Quy tắc'=>'Buổi gốc giữ nguyên vắng và đã trừ 1; buổi bù không trừ lần hai, không tăng hạn mức vắng.'];
        }elseif($kind==='cancel_makeup'){
            $m=$db->table('makeup_bookings')->where(['id'=>$id,'state'=>'scheduled'])->get()->getRowArray();if(!$m)throw new DomainException('Lịch bù đã hoàn thành hoặc đã hủy.');$a=$db->table('attendance_records')->where('makeup_booking_id',$id)->get()->getRowArray();if($a&&in_array($a['status'],['present','late'],true))throw new DomainException('Buổi bù đã có mặt; cần sửa điểm danh trước.');$baseline=['booking'=>$m,'attendance'=>$a];$details=['Lịch học bù'=>'#'.$id,'Kết quả'=>'Hủy lịch bù, có thể xếp lại nếu còn trong hạn; không thay đổi buổi gốc hoặc tiền.'];
        }else{
            $existing=$id?$db->table('center_holidays')->where('id',$id)->get()->getRowArray():null;
            if($id&&!$existing)throw new DomainException('Không có ngày nghỉ.');$baseline['holiday']=$existing;
            if($kind==='delete_holiday'){
                if($existing['deleted_at'])throw new DomainException('Ngày nghỉ đã xóa.');$details=['Ngày nghỉ'=>$existing['name'],'Kết quả'=>'Xóa mềm ngày nghỉ. Các buổi đã hủy vẫn giữ trạng thái hủy; không tự khôi phục buổi hoặc điểm danh.'];
            }else{
                if($kind==='restore_holiday'){
                    if(!$existing['deleted_at'])throw new DomainException('Ngày nghỉ đang hoạt động.');$name=$existing['name'];$start=$existing['starts_on'];$end=$existing['ends_on'];$class=$existing['class_id']?(int)$existing['class_id']:null;
                }else{
                    if($existing&&$existing['deleted_at'])throw new DomainException('Khôi phục trước khi sửa ngày nghỉ.');$name=trim((string)($in['name']??''));if($name===''||mb_strlen($name)>150)throw new DomainException('Tên ngày nghỉ bắt buộc, tối đa 150 ký tự.');$start=PackageService::day($in['starts_on']??null);$end=PackageService::day($in['ends_on']??null);$class=($in['class_id']??'')===''?null:$this->integer($in,'class_id',1);
                }
                if(($kind!=='restore_holiday' && $start<date('Y-m-d'))||$end<$start||strtotime($end)-strtotime($start)>365*86400)throw new DomainException('Ngày nghỉ phải từ hôm nay, khoảng tối đa 1 năm.');if($class&&!$db->table('classes')->where(['id'=>$class,'deleted_at'=>null])->countAllResults())throw new DomainException('Ca học không tồn tại.');
                $q=$db->table('teaching_sessions')->where('session_date >=',$start)->where('session_date <=',$end)->where('status !=','cancelled');if($class)$q->where('class_id',$class);$sessions=$q->orderBy('id')->get()->getResultArray();
                foreach($sessions as $s){if($db->table('attendance_records')->where('session_id',$s['id'])->where('status !=','unmarked')->countAllResults())throw new DomainException('Có buổi đã điểm danh ngày '.$s['session_date'].'. Hãy chọn khoảng khác hoặc xử lý điểm danh trước.');if($db->table('makeup_bookings')->where('target_session_id',$s['id'])->whereIn('state',['scheduled','fulfilled'])->countAllResults())throw new DomainException('Có lịch học bù trong khoảng nghỉ; cần hủy lịch bù trước.');}
                $baseline['sessions']=$sessions;$data+=['name'=>$name,'starts_on'=>$start,'ends_on'=>$end,'class_id'=>$class];$details=['Ngày nghỉ'=>$name,'Khoảng nghỉ'=>$start.' → '.$end,'Phạm vi'=>$class?'Ca #'.$class:'Toàn trung tâm','Buổi đã mở sẽ hủy'=>count($sessions),'Điểm danh và học phí'=>'Chặn mở ca mới trong khoảng nghỉ, không trừ buổi, không tự thay đổi công nợ.'];
            }
        }
        return ['kind'=>$kind,'id'=>$id,'data'=>$data,'details'=>$details,'baseline'=>$baseline];
    }
    public function execute(array $quote,string $key,int $actor): int
    {
        return (new PackageService())->transaction($actor,function()use($quote,$key,$actor){
            $db=db_connect();$kind=$quote['kind'];$id=$quote['id'];$in=$quote['data'];$hash=hash('sha256',json_encode($quote));
            $old=$db->table('operation_requests')->where(['actor_id'=>$actor,'operation'=>'learning.'.$kind,'request_key'=>$key])->get()->getRowArray();if($old){if($old['payload_hash']!==$hash)throw new DomainException('Mã thao tác đã dùng với nội dung khác.');return (int)$old['result_id'];}
            $check=$this->plan($kind,$id,$in+['approve_early'=>'1'],$actor);if($check!==$quote)throw new DomainException('Dữ liệu đã thay đổi sau khi xem trước. Đóng modal và mở lại để kiểm tra.');
            $fee=new FeeSettlementService();$now=gmdate('Y-m-d H:i:s');$reason=$in['reason'];$result=$id;
            if($kind==='adjust'){$p=$this->package($id);$r=$fee->adjust($p,$in['target_amount'],$key,$reason,$actor);$db->table('receivables')->where('id',$r['id'])->update(['due_on'=>$in['due_on']]);}
            elseif($kind==='credit')$fee->applyCredit($this->package($id),$in['amount'],$key,$reason,$actor);
            elseif($kind==='refund')$result=$fee->refund($id,$in['amount'],$in['occurred_on'],$in['method'],$key,$reason,$actor);
            elseif($kind==='renew'||$kind==='transfer'){
                $p=$this->package($id);$new=(new PackageService())->register((int)$p['student_id'],['request_key'=>$key,'course_package_id'=>$in['course_package_id'],'starts_on'=>$in['starts_on'],'approve_activation'=>'1','activation_reason'=>$reason,'class_ids'=>[]],$actor);$db->table('student_packages')->where('id',$new)->update(['renewed_from_id'=>$id]);$result=$new;
                if($kind==='transfer'){
                    $fee->adjust($p,$in['old_total'],$key.':old',$reason,$actor);$db->table('student_packages')->where('id',$id)->update(['state'=>'transferred','closed_on'=>$in['starts_on'],'version'=>(int)$p['version']+1]);$newPackage=$this->package($new);if($in['credit_to_apply'])$fee->applyCredit($newPackage,$in['credit_to_apply'],$key.':new',$reason,$actor);
                }elseif($p['remaining']===0)$db->table('student_packages')->where('id',$id)->update(['state'=>'completed','closed_on'=>$in['starts_on'],'version'=>(int)$p['version']+1]);
            }elseif($kind==='hold'){$db->table('student_holds')->insert(['student_id'=>$id,'starts_on'=>$in['starts_on'],'ends_on'=>$in['ends_on'],'reason'=>$reason,'created_at'=>$now,'created_by'=>$actor]);$result=(int)$db->insertID();}
            elseif($kind==='resume'){$h=$quote['baseline'];$db->table('student_holds')->where('id',$id)->update($h['starts_on']>=date('Y-m-d')?['cancelled_at'=>$now]:['ends_on'=>date('Y-m-d',strtotime('-1 day'))]);}
            elseif($kind==='makeup'){$a=$quote['baseline']['source'];$target=(new ScheduleService())->open($in['class_id'],$in['day'],$actor);$db->table('makeup_bookings')->insert(['original_attendance_id'=>$id,'active_source_id'=>$id,'student_id'=>$a['student_id'],'student_package_id'=>$a['student_package_id'],'target_session_id'=>$target,'state'=>'scheduled','reason'=>$reason,'created_at'=>$now,'created_by'=>$actor]);$result=(int)$db->insertID();}
            elseif($kind==='cancel_makeup'){ $db->table('makeup_bookings')->where('id',$id)->update(['state'=>'cancelled','active_source_id'=>null,'cancelled_at'=>$now]); if($quote['baseline']['attendance'])$db->table('attendance_records')->where('makeup_booking_id',$id)->update(['status'=>'unmarked','version'=>(int)$quote['baseline']['attendance']['version']+1,'reason'=>$reason,'updated_at'=>$now,'updated_by'=>$actor]); }
            elseif($kind==='delete_holiday')$db->table('center_holidays')->where('id',$id)->update(['deleted_at'=>$now,'deleted_by'=>$actor]);
            else{
                if($kind==='holiday'&& !$id){$db->table('center_holidays')->insert($in+['created_at'=>$now,'created_by'=>$actor]);$result=(int)$db->insertID();}
                else $db->table('center_holidays')->where('id',$id)->update($in+['deleted_at'=>null,'deleted_by'=>null]);
                foreach($quote['baseline']['sessions'] as $s){$db->table('teaching_sessions')->where('id',$s['id'])->update(['status'=>'cancelled','version'=>(int)$s['version']+1,'cancel_reason'=>'Ngày nghỉ: '.$in['name'],'cancelled_by'=>$actor]);(new AuditService())->record($actor,'sessions.cancelled','teaching_sessions',(int)$s['id'],$s,['status'=>'cancelled'],$reason);}
            }
            (new AuditService())->record($actor,'learning.'.$kind,'learning_operations',$result,$quote['baseline'],['details'=>$quote['details']],$reason);
            $db->table('operation_requests')->insert(['actor_id'=>$actor,'operation'=>'learning.'.$kind,'request_key'=>$key,'payload_hash'=>$hash,'result_type'=>'learning_operations','result_id'=>$result,'created_at'=>$now]);return $result;
        });
    }
}
