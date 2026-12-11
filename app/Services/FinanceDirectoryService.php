<?php
namespace App\Services;

class FinanceDirectoryService
{
    public const FILTERS=['all'=>'Tất cả','debt'=>'Còn nợ','paid'=>'Đóng đủ','unknown'=>'Chưa có dữ liệu thanh toán','near_end'=>'Sắp hết gói'];
    public const SORTS=['name'=>'Tên học sinh A–Z','debt_desc'=>'Nợ nhiều nhất','remaining_asc'=>'Gần hết buổi nhất'];

    public function filters(array $input): array
    {
        $q=is_string($input['q']??null)?mb_substr(trim($input['q']),0,100):'';
        $filter=is_string($input['filter']??null)&&isset(self::FILTERS[$input['filter']])?$input['filter']:'all';
        $sort=is_string($input['sort']??null)&&isset(self::SORTS[$input['sort']])?$input['sort']:'name';
        return compact('q','filter','sort');
    }

    public function groups(array $ledger,array $filters): array
    {
        $db=db_connect();$contacts=[];$packageMeta=[];$groups=[];
        foreach($db->query('SELECT sg.student_id,g.phone FROM student_guardians sg JOIN guardians g ON g.id=sg.guardian_id WHERE sg.revoked_at IS NULL AND g.deleted_at IS NULL ORDER BY sg.is_primary DESC,sg.id')->getResultArray() as $r) if($r['phone'])$contacts[$r['student_id']][]=$r['phone'];
        foreach($db->table('student_packages')->select('id,starts_on,warning_from_session')->get()->getResultArray() as $r)$packageMeta[$r['id']]=$r;
        $receipts=$db->query("SELECT t.id,t.student_id,t.receipt_no,t.occurred_at,t.method,t.amount FROM cash_transactions t WHERE t.kind='receipt' AND NOT EXISTS(SELECT 1 FROM cash_transactions x WHERE x.parent_receipt_id=t.id AND x.refund_type IN ('correction','cancellation')) ORDER BY t.occurred_at DESC,t.id DESC")->getResultArray();
        $latest=[];$receiptCounts=[];
        foreach($receipts as $r){$sid=(int)$r['student_id'];$latest[$sid]??=$r;$receiptCounts[$sid]=($receiptCounts[$sid]??0)+1;}
        foreach($ledger as $r){
            $sid=(int)$r['student_id'];
            if(!isset($groups[$sid]))$groups[$sid]=['id'=>$sid,'name'=>$r['student_name'],'code'=>$r['code'],'phones'=>array_values(array_unique($contacts[$sid]??[])),'packages'=>[],'latest'=>$latest[$sid]??null,'receipt_count'=>$receiptCounts[$sid]??0,'debt'=>0,'unknown'=>false,'near_end'=>false,'nearest'=>PHP_INT_MAX];
            if(!$r['package_id'])continue;
            $r['starts_on']=$packageMeta[$r['package_id']]['starts_on'];$r['warning_from_session']=(int)$packageMeta[$r['package_id']]['warning_from_session'];
            $r['remaining_sessions']=$r['state']==='active'?max(0,(int)$r['total_sessions']-(int)$r['used']):0;
            $r['near_end']=$r['remaining_sessions']>0 && $r['warning_from_session']>0 && (int)$r['used']>=$r['warning_from_session'];
            $groups[$sid]['packages'][]=$r;
            $groups[$sid]['unknown']=$groups[$sid]['unknown']||$r['remaining']===null;
            $groups[$sid]['debt']+=max(0,(int)$r['remaining']);
            $groups[$sid]['near_end']=$groups[$sid]['near_end']||$r['near_end'];
            $groups[$sid]['nearest']=min($groups[$sid]['nearest'],$r['remaining_sessions']);
        }
        $q=mb_strtolower($filters['q']);$phoneQuery=preg_replace('/[\s().+-]/','',$q);
        $groups=array_values(array_filter($groups,static function($g)use($filters,$q,$phoneQuery){
            if($q!=='' && !str_contains(mb_strtolower($g['name'].' '.$g['code'].' '.implode(' ',$g['phones'])),$q) && !($phoneQuery!=='' && preg_match('/^\d+$/',$phoneQuery) && str_contains(preg_replace('/\D/','',implode(' ',$g['phones'])),$phoneQuery)))return false;
            return match($filters['filter']){'debt'=>$g['debt']>0,'paid'=>count($g['packages'])>0 && !$g['unknown'] && $g['debt']===0,'unknown'=>$g['unknown'],'near_end'=>$g['near_end'],default=>true};
        }));
        usort($groups,static function($a,$b)use($filters){
            $order=match($filters['sort']){'debt_desc'=>$b['debt']<=>$a['debt'],'remaining_asc'=>$a['nearest']<=>$b['nearest'],default=>0};
            return $order?:strnatcasecmp($a['name'],$b['name'])?:($a['id']<=>$b['id']);
        });
        return $groups;
    }
}
