<?php
namespace App\Services;

class DashboardService
{
    public function data(): array
    {
        $db=db_connect();$today=date('Y-m-d');$finance=new FinanceService();$ledger=$finance->studentLedger();
        $first=(new \DateTimeImmutable('first day of this month'))->modify('-5 months')->format('Y-m-d');
        $stats=$finance->statistics($first,$today,$ledger);$month=end($stats['months']);
        $slots=(new ScheduleService())->available($today);
        $marked=$db->query("SELECT t.class_id,COUNT(DISTINCT a.student_id) total FROM attendance_records a JOIN teaching_sessions t ON t.id=a.session_id JOIN students s ON s.id=a.student_id WHERE t.session_date=? AND t.status<>'cancelled' AND s.deleted_at IS NULL AND a.status IN ('present','late','excused','unexcused') AND (EXISTS(SELECT 1 FROM enrollments e WHERE e.class_id=t.class_id AND e.student_id=a.student_id AND e.starts_on<=? AND (e.ends_on IS NULL OR e.ends_on>?)) OR EXISTS(SELECT 1 FROM makeup_bookings m WHERE m.id=a.makeup_booking_id AND m.state IN ('scheduled','fulfilled'))) GROUP BY t.class_id",[$today,$today,$today])->getResultArray();
        $marked=array_column($marked,'total','class_id');$pending=0;$participants=0;
        foreach($slots as &$slot){$slot['marked']=(int)($marked[$slot['id']]??0);$slot['unmarked']=max(0,(int)$slot['occupied']-$slot['marked']);$pending+=$slot['unmarked'];$participants+=(int)$slot['occupied'];}unset($slot);
        $groups=(new FinanceDirectoryService())->groups($ledger,['q'=>'','filter'=>'all','sort'=>'debt_desc']);$warnings=[];
        foreach($groups as $g){foreach($g['packages'] as $p){if($p['state']==='active' && ($p['remaining_sessions']===0||$p['near_end']))$warnings[]=['id'=>$g['id'],'name'=>$g['name'],'package'=>$p['package_name'],'remaining'=>$p['remaining_sessions'],'used'=>$p['used'],'total'=>$p['total_sessions']];}}
        usort($warnings,static fn($a,$b)=>$a['remaining']<=>$b['remaining']?:strcmp($a['name'],$b['name']));
        $debts=$finance->debts();
        $violations=$db->query("SELECT s.id,s.full_name,p.name package_name,COALESCE(a.cp,0) cp,COALESCE(a.kp,0) kp,p.excused_allowance,p.unexcused_allowance FROM student_packages p JOIN students s ON s.id=p.student_id JOIN (SELECT a.student_package_id,SUM(a.status='excused') cp,SUM(a.status='unexcused') kp FROM attendance_records a JOIN teaching_sessions t ON t.id=a.session_id WHERE t.status<>'cancelled' AND a.makeup_booking_id IS NULL GROUP BY a.student_package_id) a ON a.student_package_id=p.id WHERE s.deleted_at IS NULL AND s.status='active' AND p.state='active' AND (a.cp>p.excused_allowance OR a.kp>p.unexcused_allowance) ORDER BY p.id DESC")->getResultArray();
        return ['today'=>$today,'stats'=>$stats,'monthReceived'=>(int)($month['received']??0),'monthRefunded'=>(int)($month['refunded']??0),'slots'=>$slots,'pending'=>$pending,'participants'=>$participants,'warnings'=>array_slice($warnings,0,6),'warningCount'=>count($warnings),'debtors'=>array_slice($debts,0,5),'violations'=>array_slice($violations,0,5),'violationCount'=>count($violations),'newStudents'=>$db->table('students')->where('deleted_at',null)->where('started_on >=',date('Y-m-01'))->where('started_on <=',$today)->countAllResults()];
    }
}
