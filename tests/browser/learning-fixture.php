<?php
require __DIR__.'/seed.php';
$t=new App\Services\TrainingService();$p=new App\Services\PackageService();$actor=(int)$owner->id;
$s=$t->create('students',['full_name'=>'Học sinh lifecycle browser','started_on'=>'2026-01-01','status'=>'active'],$actor)['id'];
$c=$t->create('classes',['name'=>'Ca lifecycle browser','subject_name'=>'Piano','learning_mode'=>'group','starts_on'=>'2026-01-01','status'=>'active','weekdays'=>[1,2,3,4,5,6,7],'starts_time'=>'23:00','ends_time'=>'23:45'],$actor)['id'];
$template=$p->save(null,['name'=>'Gói browser 8 buổi','price'=>800000,'total_sessions'=>8,'excused_allowance'=>0,'unexcused_allowance'=>0],$actor);
$p->register($s,['course_package_id'=>$template,'starts_on'=>'2026-01-01','approve_activation'=>'1','activation_reason'=>'Browser fixture','class_ids'=>[$c],'request_key'=>bin2hex(random_bytes(16))],$actor);
echo "Learning browser fixtures ready.\n";
