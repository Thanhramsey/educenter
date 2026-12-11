<?php
require __DIR__.'/seed.php';
$t=new App\Services\TrainingService();$p=new App\Services\PackageService();$actor=(int)$owner->id;$s=$t->create('students',['full_name'=>'Portal browser child','started_on'=>'2026-01-01','status'=>'active','notes'=>'PRIVATE-STUDENT-BROWSER'],$actor)['id'];
$other=$t->create('students',['full_name'=>'PRIVATE-OTHER-BROWSER','started_on'=>'2026-01-01','status'=>'active'],$actor)['id'];
$r=(new App\Services\UserService())->create(['username'=>'parent.browser','display_name'=>'Browser parent','role'=>'parent'],$actor);$parent=$r['user'];$parent->password='ParentBrowser!12345';(new CodeIgniter\Shield\Models\UserModel())->save($parent);$parent->undoForcePasswordReset();
$g=$t->create('guardians',['full_name'=>'Browser parent','phone'=>'0900000085','user_id'=>(int)$parent->id],$actor)['id'];$t->linkGuardian($s,$g,'Mẹ',false,'Browser fixture',$actor);
$c=$t->create('classes',['name'=>'Portal browser class','subject_name'=>'Piano','learning_mode'=>'group','starts_on'=>'2026-01-01','status'=>'active','weekdays'=>[1,2,3,4,5,6,7],'starts_time'=>'23:00','ends_time'=>'23:45'],$actor)['id'];
$template=$p->save(null,['name'=>'Portal browser package','price'=>800000,'total_sessions'=>8,'excused_allowance'=>2,'unexcused_allowance'=>1],$actor);$p->register($s,['course_package_id'=>$template,'starts_on'=>'2026-01-01','approve_activation'=>'1','activation_reason'=>'Browser fixture','class_ids'=>[$c],'request_key'=>bin2hex(random_bytes(16))],$actor);
$dir=ROOTPATH.'build/browser-communication/';if(!is_dir($dir))mkdir($dir,0700,true);file_put_contents($dir.'fixture.json',json_encode(['student'=>$s,'class'=>$c,'other'=>$other]));echo "Communication browser fixtures ready.\n";
