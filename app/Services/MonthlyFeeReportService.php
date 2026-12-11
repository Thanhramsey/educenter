<?php
namespace App\Services;

class MonthlyFeeReportService
{
    public function summarize(array $packages, array $attendance): array
    {
        $result=[];
        foreach ($packages as $p) {
            $id=(int)$p['package_id']; $months=[];
            foreach ($attendance as $a) {
                if ((int)$a['student_package_id']!==$id) continue;
                $month=substr($a['session_date'],0,7);
                $months[$month] ??= ['sessions'=>0,'excused'=>0,'unexcused'=>0];
                $months[$month]['sessions']+=(int)$a['charged'];
                if (!$a['makeup_booking_id'] && in_array($a['status'],['excused','unexcused'],true)) $months[$month][$a['status']]++;
            }
            $fee=(int)($p['fee_total']??$p['price']); $total=(int)$p['total_sessions'];
            foreach ($months as &$m) {
                // Integer quotient/remainder avoids floating point money and rounds only the monthly total.
                $m['amount']=$total>0 ? intdiv($fee,$total)*$m['sessions']+intdiv(($fee%$total)*$m['sessions']+intdiv($total,2),$total) : 0;
            }
            unset($m);
            $result[$id]=$months;
        }
        return $result;
    }
}
