<?php
namespace App\Services;

use App\Policies\TrainingAccess;
use CodeIgniter\Shield\Models\UserModel;

class NotificationService
{
    private function paging(string $key, int $count, array $requested): array
    {
        $pages=(int)ceil($count/5);
        $value=$requested[$key]??1;
        $page=is_scalar($value)?filter_var($value,FILTER_VALIDATE_INT):false;
        return ['key'=>$key,'page'=>max(1,min($pages,$page?:1)),'pages'=>$pages];
    }

    public function feed(int $actor, array $pages = []): array
    {
        $user=(new UserModel())->find($actor);
        if(!$user || !$user->active || $user->isBanned()) throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        $db=db_connect(); $parent=$user->inGroup('parent'); $access=new TrainingAccess();
        $students=$parent?array_column((new ParentPortalService())->children($actor),'id'):$access->studentQuery($actor)->select('s.id');
        if($parent&&!$students) return ['total'=>0,'groups'=>[]];
        $studentLink=static fn($id)=>site_url($parent?'portal?student='.$id:'admin/students/'.$id);
        $groups=[];
        $near=$db->table('student_packages p')->select('s.id,s.full_name,MIN(GREATEST(0,p.total_sessions-COALESCE(e.used,0))) remaining',false)
            ->join('students s','s.id=p.student_id')->join('(SELECT student_package_id,SUM(delta) used FROM package_entries GROUP BY student_package_id) e','e.student_package_id=p.id','left')
            ->whereIn('s.id',$students)->where('s.status','active')->where('p.state','active')->where('p.starts_on <=',date('Y-m-d'))
            ->groupStart()->where('COALESCE(e.used,0)>=p.total_sessions',null,false)->orGroupStart()->where('p.warning_from_session >',0)->where('COALESCE(e.used,0)>=p.warning_from_session',null,false)->groupEnd()->groupEnd()->groupBy('s.id,s.full_name');
        $count=(clone $near)->countAllResults();
        if($count) {
            $paging=$this->paging('near',$count,$pages);
            $items=[]; foreach($near->orderBy('remaining','ASC')->orderBy('s.id','ASC')->get(5,($paging['page']-1)*5)->getResultArray() as $r) $items[]=['title'=>$r['full_name'],'detail'=>(int)$r['remaining']>0?'Còn '.$r['remaining'].' buổi trong gói':'Gói đã hết buổi','url'=>$studentLink($r['id'])];
            $groups[]=['title'=>'Học sinh sắp hết / đã hết buổi','count'=>$count,'icon'=>'package','tone'=>'amber','items'=>$items]+$paging;
        }
        $since=gmdate('Y-m-d H:i:s',time()-7*86400);
        $leave=$db->table('leave_requests l')->select('l.id,l.student_id,l.day,l.state,s.full_name,c.name class_name')->join('students s','s.id=l.student_id')->join('classes c','c.id=l.class_id')->where('s.deleted_at',null);
        if($parent) $leave->whereIn('l.student_id',$students)->whereIn('l.state',['approved','rejected'])->where('l.responded_at >=',$since);
        else $leave->whereIn('l.class_id',$access->classQuery($actor)->select('c.id'))->where('l.state','pending');
        if($parent||$user->can('feedback.manage')) {
            $count=(clone $leave)->countAllResults();
            if($count) {
                $paging=$this->paging('leave',$count,$pages);
                $items=[]; foreach($leave->orderBy('l.id','DESC')->get(5,($paging['page']-1)*5)->getResultArray() as $r) $items[]=['title'=>$r['full_name'].' · '.ec_day($r['day']),'detail'=>$r['class_name'].($parent?($r['state']==='approved'?' · Đã chấp thuận':' · Không chấp thuận'):' · Chờ phản hồi'),'url'=>$parent?$studentLink($r['student_id']).'#requests':site_url('admin/leave-requests')];
                $groups[]=['title'=>$parent?'Phản hồi xin nghỉ · 7 ngày qua':'Xin nghỉ học chờ xử lý','count'=>$count,'icon'=>'calendar-question','tone'=>'purple','items'=>$items]+$paging;
            }
        }
        if($parent||$user->can('finance.view')) {
            $payments=$db->table('cash_transactions t')->select('t.id,t.student_id,t.amount,t.receipt_no,t.occurred_at,s.full_name')->join('students s','s.id=t.student_id')->where('s.deleted_at',null)
                ->where('t.kind','receipt')->where('t.created_at >=',$since)
                ->where("NOT EXISTS (SELECT 1 FROM cash_transactions x WHERE x.parent_receipt_id=t.id AND x.refund_type IN ('correction','cancellation'))",null,false);
            if($parent) $payments->whereIn('t.student_id',$students);
            $count=(clone $payments)->countAllResults();
            if($count) {
                $paging=$this->paging('payments',$count,$pages);
                $items=[]; foreach($payments->orderBy('t.id','DESC')->get(5,($paging['page']-1)*5)->getResultArray() as $r) $items[]=['title'=>$r['full_name'].' · '.number_format((int)$r['amount'],0,',','.').' đ','detail'=>$r['receipt_no'].' · Nhận ngày '.ec_day(substr($r['occurred_at'],0,10)),'url'=>$parent?$studentLink($r['student_id']).'#portal-fees':site_url('admin/finance?q='.rawurlencode($r['full_name']))];
                $groups[]=['title'=>'Học phí đã ghi nhận · 7 ngày qua','count'=>$count,'icon'=>'receipt','tone'=>'green','items'=>$items]+$paging;
            }
        }
        return ['total'=>array_sum(array_column($groups,'count')),'groups'=>$groups];
    }
}
