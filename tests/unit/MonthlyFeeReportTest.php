<?php
use App\Services\MonthlyFeeReportService;
use CodeIgniter\Test\CIUnitTestCase;

final class MonthlyFeeReportTest extends CIUnitTestCase
{
    public function testMonthlyTotalsUseChargedSessionsAndRoundOnce(): void
    {
        $packages=[['package_id'=>1,'price'=>1000000,'total_sessions'=>3],['package_id'=>2,'price'=>800000,'fee_total'=>600000,'total_sessions'=>8]];
        $row=static fn($id,$date,$charged,$status='present',$makeup=null)=>['student_package_id'=>$id,'session_date'=>$date,'charged'=>$charged,'status'=>$status,'makeup_booking_id'=>$makeup];
        $data=(new MonthlyFeeReportService())->summarize($packages,[
            $row(1,'2026-12-01',1),$row(1,'2026-12-02',1,'unexcused'),
            $row(1,'2026-12-03',0,'excused'),$row(1,'2026-12-04',0,'present',9),
            $row(1,'2027-01-01',1),$row(2,'2026-12-01',1),$row(99,'2026-12-01',1),
        ]);
        $this->assertSame(['sessions'=>2,'excused'=>1,'unexcused'=>1,'amount'=>666667],$data[1]['2026-12']);
        $this->assertSame(333333,$data[1]['2027-01']['amount']);
        $this->assertSame(75000,$data[2]['2026-12']['amount']);
        $this->assertArrayNotHasKey(99,$data);
    }
}
