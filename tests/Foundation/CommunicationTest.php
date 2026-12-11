<?php
use App\Services\{UserService,TrainingService,PackageService,ParentPortalService,FeedbackService,FeeReminderService,FinanceService,ScheduleService};
use CodeIgniter\Test\{CIUnitTestCase,DatabaseTestTrait,FeatureTestTrait};
use CodeIgniter\Shield\Test\AuthenticationTesting;
final class CommunicationTest extends CIUnitTestCase {
 use DatabaseTestTrait,FeatureTestTrait,AuthenticationTesting;
 protected $namespace=null;protected $DBGroup='tests';
 private int $owner,$parent,$student,$other,$class,$guardian,$package;
 protected function setUp():void {
  if(config('Database')->tests['database']!=='educenter_test')throw new RuntimeException('Isolated DB required');parent::setUp();
  $u=(new UserService())->bootstrap('owner.test','Test owner','F4!mT9qR2#vK7sL5');$u->undoForcePasswordReset();$this->owner=(int)$u->id;$r=(new UserService())->create(['username'=>'parent.test','display_name'=>'Fixture parent','role'=>'parent'],$this->owner);$r['user']->undoForcePasswordReset();$this->parent=(int)$r['user']->id;
  $t=new TrainingService();$this->student=$t->create('students',['full_name'=>'Visible Child','started_on'=>'2026-01-01','status'=>'active','notes'=>'INTERNAL-STUDENT-NOTE'],$this->owner)['id'];$this->other=$t->create('students',['full_name'=>'PRIVATE-OTHER-CHILD','started_on'=>'2026-01-01','status'=>'active'],$this->owner)['id'];
  $this->guardian=$t->create('guardians',['full_name'=>'Fixture parent','phone'=>'0900000091','user_id'=>$this->parent,'notes'=>'INTERNAL-GUARDIAN-NOTE'],$this->owner)['id'];$t->linkGuardian($this->student,$this->guardian,'Mẹ',false,'Fixture',$this->owner);
  $this->class=$t->create('classes',['name'=>'Fixture class','subject_name'=>'Piano','learning_mode'=>'group','starts_on'=>'2026-01-01','status'=>'active','weekdays'=>[1,2,3,4,5,6,7],'starts_time'=>'23:00','ends_time'=>'23:45','notes'=>'INTERNAL-CLASS-NOTE'],$this->owner)['id'];
  $p=new PackageService();$template=$p->save(null,['name'=>'Fixture package','price'=>800000,'total_sessions'=>8,'excused_allowance'=>2,'unexcused_allowance'=>1],$this->owner);$this->package=$p->register($this->student,['course_package_id'=>$template,'starts_on'=>'2026-01-01','approve_activation'=>'1','activation_reason'=>'INTERNAL-ACTIVATION','class_ids'=>[$this->class],'request_key'=>bin2hex(random_bytes(16))],$this->owner);
 }
 private function login(int $actor):void {$this->actingAs((new \CodeIgniter\Shield\Models\UserModel())->find($actor));session()->set('auth_version',(int)$this->db->table('user_security')->where('user_id',$actor)->get()->getRow('version'));$this->withSession();}
 private function feedback(string $state):int {return (new FeedbackService())->save(null,['student_id'=>$this->student,'class_id'=>$this->class,'report_on'=>date('Y-m-d'),'title'=>'Nhận xét '.$state,'content'=>'PUBLIC-'.$state,'homework'=>'Luyện tập','next_lesson'=>'Bài tiếp','score'=>'8.5','internal_note'=>'PRIVATE-FEEDBACK','state'=>$state],$this->owner);}
 private function reminder(string $state):int {$s=new FeeReminderService();$in=$s->compose($this->student,$this->owner);return $s->save(null,$in+['expected_debt'=>800000]+[], $this->owner);}
 private function reject(callable $f):void {try{$f();$this->fail('Must reject');}catch(DomainException|\CodeIgniter\Exceptions\PageNotFoundException $e){$this->assertNotSame('',$e->getMessage());}}
 public function testParentsOnlySeeLinkedChildrenAndPublishedContent():void {
  $this->feedback('draft');$published=$this->feedback('published');$p=new ParentPortalService();$this->assertCount(1,$p->children($this->parent));$this->reject(fn()=>$p->child($this->other,$this->parent));$this->assertCount(1,$p->data($this->student,$this->parent)['feedback']);
  $this->login($this->parent);$result=$this->get('portal?student='.$this->student);$result->assertOK();$body=$result->response()->getBody();$this->assertStringContainsString('PUBLIC-published',$body);foreach(['PRIVATE-OTHER-CHILD','PRIVATE-FEEDBACK','PUBLIC-draft','INTERNAL-STUDENT-NOTE','INTERNAL-GUARDIAN-NOTE','INTERNAL-CLASS-NOTE','INTERNAL-ACTIVATION'] as $secret)$this->assertStringNotContainsString($secret,$body);
  (new TrainingService())->linkGuardian($this->student,$this->guardian,'Mẹ',true,'Revoke test',$this->owner);$this->reject(fn()=>$p->data($this->student,$this->parent));$this->reject(fn()=>$p->read('feedback',$published,$this->parent));
 }
 public function testTeacherCannotWriteOutsideAssignedClass():void {
  $r=(new UserService())->create(['username'=>'teacher.test','display_name'=>'Fixture teacher','role'=>'teacher'],$this->owner);$teacher=(int)$r['user']->id;$this->reject(fn()=>(new FeedbackService())->save(null,['student_id'=>$this->student,'class_id'=>$this->class,'report_on'=>date('Y-m-d')],$teacher));
  $id=$this->feedback('published');(new FeedbackService())->action($id,'delete',1,'Soft delete',$this->owner);$this->assertCount(0,(new ParentPortalService())->feedback($this->student));(new FeedbackService())->action($id,'restore',2,'Restore',$this->owner);$this->assertCount(1,(new ParentPortalService())->feedback($this->student));
 }
 public function testReminderSnapshotsRecipientsTracksReadAndDoesNotChangeMoney():void {
  $svc=new FeeReminderService();$in=$svc->compose($this->student,$this->owner);$in['state']='published';$in['expected_debt']=800000;$id=$svc->save(null,$in,$this->owner);$this->assertSame($id,$svc->save(null,$in,$this->owner));$p=new ParentPortalService();$this->assertCount(1,$p->data($this->student,$this->parent)['reminders']);$this->assertSame(800000,$svc->debt($this->student));
  $p->read('reminder',$id,$this->parent);$p->read('reminder',$id,$this->parent);$this->assertSame(1,$this->db->table('portal_reads')->countAllResults());$svc->action($id,'sent',1,'Sent manually',$this->owner);$r=$p->data($this->student,$this->parent)['reminders'][0];$this->assertNotNull($r['read_at']);
  $svc->action($id,'delete',2,'Hide',$this->owner);$this->assertCount(0,$p->data($this->student,$this->parent)['reminders']);$svc->action($id,'restore',3,'Recover',$this->owner);$this->assertCount(1,$p->data($this->student,$this->parent)['reminders']);
 }
 public function testPaidOrStaleReminderCannotBePublished():void {
  $svc=new FeeReminderService();$in=$svc->compose($this->student,$this->owner);$in['state']='published';$in['expected_debt']=800000;(new FinanceService())->receive(['student_id'=>$this->student,'package_id'=>$this->package,'auto_allocate'=>'1','amount'=>800000,'method'=>'cash','occurred_on'=>date('Y-m-d')],$this->owner);$this->reject(fn()=>$svc->save(null,$in,$this->owner));$this->assertSame(0,$this->db->table('fee_reminders')->countAllResults());
 }
 public function testUnallocatedCreditIsExplainedInReminderAndParentPortal():void {
  (new FinanceService())->receive(['student_id'=>$this->student,'amount'=>200000,'method'=>'cash','occurred_on'=>date('Y-m-d')],$this->owner);$svc=new FeeReminderService();$in=$svc->compose($this->student,$this->owner);$this->assertSame(200000,$in['expected_credit']);$this->assertStringContainsString('600.000',$in['content']);$in['state']='published';$in['expected_debt']=800000;$svc->save(null,$in,$this->owner);$this->assertSame(200000,(new ParentPortalService())->data($this->student,$this->parent)['credit']);$this->assertSame(800000,$svc->debt($this->student));
 }
 public function testLeaveRequestDoesNotChangeAttendanceOrMoneyAndRejectsOtherChild():void {
  $p=new ParentPortalService();$in=['class_id'=>$this->class,'day'=>date('Y-m-d',strtotime('+1 day')),'reason'=>'Fixture leave','request_key'=>bin2hex(random_bytes(16))];$id=$p->leave($this->student,$in,$this->parent);$this->assertSame($id,$p->leave($this->student,$in,$this->parent));$this->assertSame(0,$this->db->table('attendance_records')->countAllResults());$this->assertSame(800000,(new FeeReminderService())->debt($this->student));$this->reject(fn()=>$p->leave($this->other,$in,$this->parent));
 }
 public function testParentCannotAccessAdministrativeFinanceFeedbackOrBackups():void {
  $this->login($this->parent);foreach(['admin/finance','admin/feedback','admin/reminders','admin/backups'] as $path){$this->withSession();$this->get($path)->assertStatus(403);}
 }
 public function testOwnerCanIssueParentAccountForVerifiedGuardian():void {
  $g=(new TrainingService())->create('guardians',['full_name'=>'New verified guardian','phone'=>'0900000092'],$this->owner)['id'];(new TrainingService())->linkGuardian($this->student,$g,'Bố',false,'Fixture link',$this->owner);$this->login($this->owner);$this->withSession();$result=$this->withHeaders(['X-Requested-With'=>'XMLHttpRequest'])->post('admin/guardians/'.$g.'/account',[csrf_token()=>csrf_hash(),'username'=>'new.parent','version'=>'1','reason'=>'Verified manually']);$result->assertOK();$this->assertTrue(json_decode($result->response()->getBody(),true)['ok']);$uid=(int)$this->db->table('guardians')->where('id',$g)->get()->getRow('user_id');$user=(new \CodeIgniter\Shield\Models\UserModel())->find($uid);$this->assertTrue($user->inGroup('parent'));$this->assertTrue($user->requiresPasswordReset());$this->assertCount(1,(new ParentPortalService())->children($uid));
 }
 public function testOneStepParentCreatesAccountAndReusesItForSibling():void {
  $svc=new TrainingService();$input=['guardian_id'=>'','full_name'=>'One step parent','phone'=>'0900000095','relationship'=>'Mẹ','create_account'=>'1','username'=>''];
  $credential=$svc->addStudentParent($this->student,$input,$this->owner);
  $this->assertSame('ph.0900000095',$credential['username']);
  $g=$this->db->table('guardians')->where('phone','0900000095')->get()->getRowArray();
  $this->assertCount(1,(new ParentPortalService())->children((int)$g['user_id']));
  $this->assertNull($svc->addStudentParent($this->other,['guardian_id'=>(string)$g['id'],'relationship'=>'Mẹ','create_account'=>'1'],$this->owner));
  $this->assertCount(2,(new ParentPortalService())->children((int)$g['user_id']));
  $this->reject(fn()=>$svc->addStudentParent($this->other,$input,$this->owner));
  $this->assertSame(1,$this->db->table('guardians')->where('phone','0900000095')->countAllResults());
  $this->reject(fn()=>$svc->addStudentParent($this->student,array_replace($input,['phone'=>'0900000096','relationship'=>'']),$this->owner));
  $this->assertSame(0,$this->db->table('guardians')->where('phone','0900000096')->countAllResults());
  $this->assertSame(0,$this->db->table('users')->where('username','ph.0900000096')->countAllResults());
 }
 public function testPaymentCanContinueToUpdatedStudentReport():void {
  $this->login($this->owner);$this->withSession();
  $result=$this->withHeaders(['X-Requested-With'=>'XMLHttpRequest'])->post('admin/payments',[csrf_token()=>csrf_hash(),'student_id'=>(string)$this->student,'package_id'=>(string)$this->package,'auto_allocate'=>'1','amount'=>'200000','method'=>'cash','occurred_on'=>date('Y-m-d'),'after_save'=>'report','fee_month'=>'2026-11']);
  $result->assertOK();$body=json_decode($result->response()->getBody(),true);
  $this->assertTrue($body['ok']);$this->assertStringContainsString('admin/finance/students/'.$this->student.'/report?package='.$this->package,$body['nextModalUrl']);
  $this->assertSame(1,$this->db->table('cash_transactions')->where('kind','receipt')->countAllResults());
  $this->assertSame(600000,(new FeeReminderService())->debt($this->student));
  $this->assertStringContainsString('month=2026-11',$body['nextModalUrl']);
  $receiptId=(int)$this->db->table('cash_transactions')->where('kind','receipt')->get()->getRow('id');
  $this->withSession();$report=$this->get('admin/finance/students/'.$this->student.'/report?package='.$this->package.'&month=2026-11&receipt='.$receiptId);$report->assertOK();
  $this->assertStringContainsString('200.000',$report->response()->getBody());
  $this->assertStringContainsString('value="month" selected',$report->response()->getBody());
  $this->assertStringContainsString('data-report-month value="2026-11"',$report->response()->getBody());
  $this->assertStringContainsString('Đã nhận thanh toán',$report->response()->getBody());
  $this->withSession();
  $full=$this->withHeaders(['X-Requested-With'=>'XMLHttpRequest'])->post('admin/payments',[csrf_token()=>csrf_hash(),'student_id'=>(string)$this->student,'package_id'=>(string)$this->package,'auto_allocate'=>'1','amount'=>'600000','method'=>'cash','occurred_on'=>date('Y-m-d'),'after_save'=>'report','payment_scope'=>'package','fee_month'=>'2026-11']);
  $full->assertOK();$response=json_decode($full->response()->getBody(),true);
  $this->assertStringContainsString('month=&',$response['nextModalUrl']);
  $this->assertSame(0,(new FeeReminderService())->debt($this->student));
  $last=$this->db->table('cash_transactions')->where('kind','receipt')->orderBy('id','DESC')->get()->getRowArray();
  $this->assertSame('{}',$last['receipt_snapshot']);
 }
 public function testNotificationsAreScopedAndUseRecordedPaymentsAndPendingLeave():void {
  $svc=new \App\Services\NotificationService();
  $leave=(new ParentPortalService())->leave($this->student,['class_id'=>$this->class,'day'=>date('Y-m-d',strtotime('+1 day')),'reason'=>'Fixture leave','request_key'=>bin2hex(random_bytes(16))],$this->parent);
  (new FinanceService())->receive(['student_id'=>$this->student,'amount'=>200000,'method'=>'cash','occurred_on'=>date('Y-m-d')],$this->owner);
  (new FinanceService())->receive(['student_id'=>$this->other,'amount'=>300000,'method'=>'cash','occurred_on'=>date('Y-m-d')],$this->owner);
  $owner=$svc->feed($this->owner);$this->assertSame(3,$owner['total']);
  $parent=$svc->feed($this->parent);$this->assertSame(1,$parent['total']);
  $this->assertStringNotContainsString('PRIVATE-OTHER-CHILD',json_encode($parent));
  $teacher=(new UserService())->create(['username'=>'notify.teacher','display_name'=>'Teacher','role'=>'teacher'],$this->owner);
  $this->assertSame(0,$svc->feed((int)$teacher['user']->id)['total']);
  (new TrainingService())->assignTeacher($this->class,(int)$teacher['user']->id,'2026-01-01',$this->owner);
  $assigned=$svc->feed((int)$teacher['user']->id);$this->assertSame(1,$assigned['total']);
  $this->assertSame('Xin nghỉ học chờ xử lý',$assigned['groups'][0]['title']);
  $this->login($this->owner);$this->withSession();$result=$this->get('notifications');$result->assertOK();$this->assertSame(3,json_decode($result->response()->getBody(),true)['count']);
  $this->db->table('student_guardians')->where('guardian_id',$this->guardian)->update(['revoked_at'=>gmdate('Y-m-d H:i:s')]);
  $this->assertSame(0,$svc->feed($this->parent)['total']);
 }
 public function testNotificationWarningUsesPackageThresholdAndDisappearsWhenPackageInactive():void {
  $this->db->table('student_packages')->where('id',$this->package)->update(['warning_from_session'=>1]);
  $session=(new ScheduleService())->open($this->class,'2026-01-02',$this->owner);
  (new \App\Services\AttendanceService())->save($session,['rows'=>[$this->student=>['status'=>'present','package_id'=>$this->package,'version'=>0]]],$this->owner);
  $svc=new \App\Services\NotificationService();$feed=$svc->feed($this->owner);
  $this->assertSame(1,$feed['total']);$this->assertSame(1,$feed['groups'][0]['count']);
  $this->assertStringContainsString('7 buổi',$feed['groups'][0]['items'][0]['detail']);
  $this->assertSame(1,$svc->feed($this->parent)['total']);
  $this->db->table('student_packages')->where('id',$this->package)->update(['state'=>'completed']);
  $this->assertSame(0,$svc->feed($this->owner)['total']);
 }
 public function testNotificationPaginationReachesRemainingItemsAndKeepsScope():void {
  for($i=0;$i<6;$i++) (new FinanceService())->receive(['student_id'=>$this->student,'amount'=>100000+$i,'method'=>'cash','occurred_on'=>date('Y-m-d')],$this->owner);
  $svc=new \App\Services\NotificationService();$first=$svc->feed($this->owner)['groups'][0];$second=$svc->feed($this->owner,['payments'=>2])['groups'][0];
  $this->assertCount(5,$first['items']);$this->assertCount(1,$second['items']);
  $this->assertSame(6,$second['count']);$this->assertSame(2,$second['page']);
  $this->assertNotContains($second['items'][0]['detail'],array_column($first['items'],'detail'));
  $this->assertSame(2,$svc->feed($this->parent,['payments'=>999])['groups'][0]['page']);
  $this->login($this->owner);$this->withSession();$response=$this->get('notifications?payments_page=2');$response->assertOK();
  $html=json_decode($response->response()->getBody(),true)['html'];$this->assertStringContainsString('6–6 / 6',$html);
 }
 public function testAdminFormsAndAjaxReminderSaveRender():void {
  $this->login($this->owner);foreach(['admin/feedback','admin/reminders','admin/backups','admin/leave-requests'] as $path){$this->withSession();$result=$this->get($path);$result->assertOK();$this->assertNotEmpty($result->response()->getBody());}
  $this->withSession();$result=$this->withHeaders(['X-Requested-With'=>'XMLHttpRequest'])->get('admin/feedback/new?student='.$this->student);$result->assertOK();$this->assertStringContainsString('data-modal-form',$result->response()->getBody());
  $this->withSession();$result=$this->withHeaders(['X-Requested-With'=>'XMLHttpRequest'])->get('admin/reminders/student/'.$this->student.'/new');$result->assertOK();$this->assertStringContainsString('800.000',$result->response()->getBody());
 }
}
