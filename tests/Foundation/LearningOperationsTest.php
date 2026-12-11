<?php
use App\Services\{LearningOperationsService,FeeSettlementService,PackageService,FinanceService,TrainingService,UserService,ScheduleService,AttendanceService};
use CodeIgniter\Test\{CIUnitTestCase,DatabaseTestTrait,FeatureTestTrait};
use CodeIgniter\Shield\Test\AuthenticationTesting;
final class LearningOperationsTest extends CIUnitTestCase
{
    use DatabaseTestTrait,FeatureTestTrait,AuthenticationTesting;
    protected $namespace=null;
    protected $DBGroup='tests';
    private int $actor,$student,$template,$package,$class;
    private LearningOperationsService $ops;
    private FeeSettlementService $fee;
    protected function setUp():void {
        if(config('Database')->tests['database']!=='educenter_test')throw new RuntimeException('Isolated test database required.');
        parent::setUp();
        $u=(new UserService())->bootstrap('owner.test','Test Owner','F4!mT9qR2#vK7sL5');$u->undoForcePasswordReset();$this->actor=(int)$u->id;
        $t=new TrainingService();$this->student=$t->create('students',['full_name'=>'Fixture student','started_on'=>'2026-01-01','status'=>'active'],$this->actor)['id'];
        $this->class=$t->create('classes',['name'=>'Daily fixture','subject_name'=>'Piano','learning_mode'=>'group','starts_on'=>'2026-01-01','status'=>'active','weekdays'=>[1,2,3,4,5,6,7],'starts_time'=>'23:00','ends_time'=>'23:45'],$this->actor)['id'];
        $p=new PackageService();$this->template=$p->save(null,['name'=>'8 sessions','price'=>800000,'total_sessions'=>8,'excused_allowance'=>0,'unexcused_allowance'=>0],$this->actor);
        $this->package=$p->register($this->student,['course_package_id'=>$this->template,'starts_on'=>'2026-01-01','approve_activation'=>'1','activation_reason'=>'Test fixture','class_ids'=>[$this->class],'request_key'=>bin2hex(random_bytes(16))],$this->actor);
        $this->ops=new LearningOperationsService();$this->fee=new FeeSettlementService();
    }
    private function runOp(string $kind,int $id,array $data=[]):int {return $this->ops->execute($this->ops->plan($kind,$id,$data+['reason'=>'Fixture operation'],$this->actor),bin2hex(random_bytes(16)),$this->actor);}
    private function invoice(?int $id=null):array{return $this->fee->invoice($this->ops->package($id??$this->package));}
    private function pay(int $amount=800000):int {return (new FinanceService())->receive(['student_id'=>$this->student,'package_id'=>$this->package,'auto_allocate'=>'1','amount'=>$amount,'method'=>'cash','occurred_on'=>date('Y-m-d')],$this->actor);}
    private function reject(callable $fn):void {try{$fn();$this->fail('Operation must be rejected');}catch(DomainException $e){$this->assertNotSame('',$e->getMessage());}}
    public function testAdjustmentCreditRenewalAndRefundBalance():void {
        $receipt=$this->pay();$this->runOp('adjust',$this->package,['target_amount'=>700000,'due_on'=>date('Y-m-d')]);
        $this->assertSame(700000,$this->invoice()['total']);$this->assertSame(700000,$this->invoice()['allocated']);$this->assertSame(100000,$this->fee->credit($this->student));
        $quote=$this->ops->plan('renew',$this->package,['course_package_id'=>$this->template,'starts_on'=>date('Y-m-d'),'approve_early'=>'1','reason'=>'Renew fixture'],$this->actor);$key=bin2hex(random_bytes(16));$new=$this->ops->execute($quote,$key,$this->actor);$this->assertSame($new,$this->ops->execute($quote,$key,$this->actor));
        $this->assertSame(800000,$this->invoice($new)['debt']);$this->runOp('credit',$new,['amount'=>100000]);$this->assertSame(700000,$this->invoice($new)['debt']);$this->assertSame(0,$this->fee->credit($this->student));
        $this->runOp('refund',$receipt,['amount'=>50000,'method'=>'cash','occurred_on'=>date('Y-m-d')]);$this->assertSame(750000,$this->invoice($new)['debt']);
        $this->reject(fn()=>$this->runOp('refund',$receipt,['amount'=>800000,'method'=>'cash','occurred_on'=>date('Y-m-d')]));
        $this->assertSame(800000,(int)$this->ops->package($this->package)['price']);
    }
    public function testTransferConvertsOnlyUnusedValue():void {
        $this->pay();$s=new ScheduleService();$a=new AttendanceService();
        foreach([2,3] as $d){$session=$s->open($this->class,'2026-01-0'.$d,$this->actor);$a->save($session,['rows'=>[$this->student=>['status'=>'present','package_id'=>$this->package,'version'=>0]]],$this->actor);}
        $new=$this->runOp('transfer',$this->package,['course_package_id'=>$this->template,'starts_on'=>date('Y-m-d')]);
        $this->assertSame('transferred',$this->ops->package($this->package)['state']);$this->assertSame(200000,$this->invoice()['total']);$this->assertSame(200000,$this->invoice()['allocated']);$this->assertSame(600000,$this->invoice($new)['allocated']);$this->assertSame(200000,$this->invoice($new)['debt']);
        $this->assertSame(8,$this->ops->package($new)['remaining']);$this->reject(fn()=>$this->runOp('transfer',$this->package,['course_package_id'=>$this->template,'starts_on'=>date('Y-m-d')]));
    }
    public function testHoldRosterResumeAndHolidayProtection():void {
        $day=date('Y-m-d',strtotime('+1 day'));$session=(new ScheduleService())->open($this->class,$day,$this->actor);$a=new AttendanceService();$row=$a->session($session,$this->actor);$this->assertCount(1,$a->roster($row));
        $hold=$this->runOp('hold',$this->student,['starts_on'=>$day,'ends_on'=>$day]);$this->assertCount(0,$a->roster($row));$this->assertSame(8,$this->ops->package($this->package)['remaining']);$this->runOp('resume',$hold);$this->assertCount(1,$a->roster($row));
        $holiday=$this->runOp('holiday',0,['name'=>'Fixture holiday','starts_on'=>$day,'ends_on'=>$day,'class_id'=>'']);$this->assertTrue($this->ops->holiday($this->class,$day));$this->assertSame('cancelled',$a->session($session,$this->actor)['status']);$this->reject(fn()=>(new ScheduleService())->open($this->class,$day,$this->actor));
        $this->runOp('delete_holiday',$holiday);$this->assertFalse($this->ops->holiday($this->class,$day));$this->runOp('restore_holiday',$holiday);$this->assertTrue($this->ops->holiday($this->class,$day));
    }
    public function testMakeupDoesNotConsumeSecondSession():void {
        $sourceDay=date('Y-m-d',strtotime('-1 day'));$s=new ScheduleService();$a=new AttendanceService();$source=$s->open($this->class,$sourceDay,$this->actor);$a->save($source,['rows'=>[$this->student=>['status'=>'excused','package_id'=>$this->package,'version'=>0]]],$this->actor);
        $sourceId=(int)$this->db->table('attendance_records')->where('session_id',$source)->get()->getRow('id');$day=date('Y-m-d',strtotime('+1 day'));$booking=$this->runOp('makeup',$sourceId,['class_id'=>$this->class,'day'=>$day]);
        $this->reject(fn()=>$this->runOp('makeup',$sourceId,['class_id'=>$this->class,'day'=>$day]));
        $target=(int)$this->db->table('makeup_bookings')->where('id',$booking)->get()->getRow('target_session_id');
        // Simulate reaching the booked session time without changing the system clock.
        $this->db->table('teaching_sessions')->where('id',$target)->update(['starts_at'=>gmdate('Y-m-d H:i:s',time()-60)]);
        $a->save($target,['rows'=>[$this->student=>['status'=>'present','package_id'=>$this->package,'version'=>0]]],$this->actor);
        $this->assertSame(7,$this->ops->package($this->package)['remaining']);$this->assertSame('fulfilled',$this->db->table('makeup_bookings')->where('id',$booking)->get()->getRow('state'));$this->assertSame(0,(int)$this->db->table('attendance_records')->where('session_id',$target)->get()->getRow('charged'));
    }
    public function testStalePreviewCannotOverwriteNewerFinancialState():void {
        $quote=$this->ops->plan('adjust',$this->package,['target_amount'=>700000,'due_on'=>date('Y-m-d'),'reason'=>'Preview first'],$this->actor);
        $this->runOp('adjust',$this->package,['target_amount'=>600000,'due_on'=>date('Y-m-d')]);
        $this->reject(fn()=>$this->ops->execute($quote,bin2hex(random_bytes(16)),$this->actor));$this->assertSame(600000,$this->invoice()['total']);
    }
    public function testCanceledMakeupCanBeBookedAgainAndOldPackageCanMakeupAfterRenewal():void {
        $day=date('Y-m-d',strtotime('-1 day'));$a=new AttendanceService();$source=(new ScheduleService())->open($this->class,$day,$this->actor);$a->save($source,['rows'=>[$this->student=>['status'=>'excused','package_id'=>$this->package,'version'=>0]]],$this->actor);
        $id=(int)$this->db->table('attendance_records')->where('session_id',$source)->get()->getRow('id');$input=['class_id'=>$this->class,'day'=>date('Y-m-d',strtotime('+1 day'))];
        $booking=$this->runOp('makeup',$id,$input);$this->runOp('cancel_makeup',$booking);$new=$this->runOp('makeup',$id,$input);$this->assertNotSame($booking,$new);
        $this->db->table('student_packages')->where('id',$this->package)->update(['state'=>'completed','closed_on'=>date('Y-m-d')]);
        $target=(int)$this->db->table('makeup_bookings')->where('id',$new)->get()->getRow('target_session_id');$this->db->table('teaching_sessions')->where('id',$target)->update(['starts_at'=>gmdate('Y-m-d H:i:s',time()-60)]);
        $a->save($target,['rows'=>[$this->student=>['status'=>'present','package_id'=>$this->package,'version'=>0]]],$this->actor);$this->assertSame(7,$this->ops->package($this->package)['remaining']);
    }
    public function testModalFormAndPreviewResponse():void {
        $this->actingAs((new \CodeIgniter\Shield\Models\UserModel())->find($this->actor));session()->set('auth_version',(int)$this->db->table('user_security')->where('user_id',$this->actor)->get()->getRow('version'));$this->withSession();
        $result=$this->withHeaders(['X-Requested-With'=>'XMLHttpRequest'])->get('admin/students/'.$this->student.'/manage');$result->assertOK();$this->assertStringContainsString('admin/operations/renew/',$result->response()->getBody());
        $result=$this->withHeaders(['X-Requested-With'=>'XMLHttpRequest'])->get('admin/operations/adjust/'.$this->package);$result->assertOK();$result->assertSee('Xem trước tác động');
        $this->withSession();$result=$this->withHeaders(['X-Requested-With'=>'XMLHttpRequest'])->post('admin/operations/adjust/'.$this->package,[csrf_token()=>csrf_hash(),'request_key'=>bin2hex(random_bytes(16)),'target_amount'=>'700000','due_on'=>date('Y-m-d'),'reason'=>'Fixture preview']);$result->assertOK();$this->assertArrayHasKey('previewHtml',json_decode($result->response()->getBody(),true));$this->assertSame(800000,$this->invoice()['total']);
        $data=json_decode($result->response()->getBody(),true);$this->assertStringContainsString('Xác nhận thực hiện',$data['previewHtml']);
        preg_match('/name="request_key" value="([a-f0-9]+)"/',$data['previewHtml'],$keys);$this->withSession();
        $confirmed=$this->withHeaders(['X-Requested-With'=>'XMLHttpRequest'])->post('admin/operations/adjust/'.$this->package,[$data['csrf']['name']=>$data['csrf']['hash'],'request_key'=>$keys[1],'confirm'=>'1']);$confirmed->assertOK();$this->assertTrue(json_decode($confirmed->response()->getBody(),true)['ok']);$this->assertSame(700000,$this->invoice()['total']);
    }
}
