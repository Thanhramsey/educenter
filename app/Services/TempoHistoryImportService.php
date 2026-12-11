<?php
namespace App\Services;

use DomainException;

class TempoHistoryImportService
{
    private function normalized(string $value): string
    {
        return mb_strtolower(preg_replace('/\s+/u',' ',trim($value)));
    }

    public function run(string $path,int $actor,bool $apply=false): array
    {
        (new \App\Policies\TrainingAccess())->requireOwner($actor);
        $source=json_decode(file_get_contents($path),true,512,JSON_THROW_ON_ERROR);
        foreach(['students','shifts','attendances'] as $key) if(!isset($source[$key]) || !is_array($source[$key])) throw new DomainException('File Tempo thiếu '.$key);
        return (new PackageService())->transaction($actor,function()use($source,$actor,$apply){
            $db=db_connect();$students=[];$classes=[];$studentMap=[];$shiftMap=[];
            foreach($db->table('students')->where('deleted_at',null)->get()->getResultArray() as $s) $students[$this->normalized($s['full_name'])][]=(int)$s['id'];
            foreach($db->query('SELECT c.id,c.subject_name,cs.weekday,cs.starts_time,cs.ends_time FROM classes c JOIN class_schedules cs ON cs.class_id=c.id WHERE c.deleted_at IS NULL')->getResultArray() as $c){
                $key=$this->normalized($c['subject_name']).'|'.$c['weekday'].'|'.substr($c['starts_time'],0,5).'|'.substr($c['ends_time'],0,5);
                $classes[$key][(int)$c['id']]=(int)$c['id'];
            }
            foreach($source['students'] as $s){$ids=$students[$this->normalized($s['name'])]??[];if(count($ids)===1)$studentMap[$s['id']]=$ids[0];}
            foreach($source['shifts'] as $shift){
                $day=$this->normalized($shift['weekday']??'');$weekday=$day==='chủ nhật'?7:(preg_match('/thứ ([2-7])/u',$day,$m)?(int)$m[1]-1:0);
                if(!preg_match('/^(\d{1,2})[h:](\d{2})\s*[-–]\s*(\d{1,2})[h:](\d{2})$/u',$shift['time']??'',$t))continue;
                $key=$this->normalized($shift['course']??'').'|'.$weekday.'|'.sprintf('%02d:%02d',(int)$t[1],(int)$t[2]).'|'.sprintf('%02d:%02d',(int)$t[3],(int)$t[4]);
                $ids=array_values($classes[$key]??[]);if(count($ids)===1)$shiftMap[$shift['id']]=['id'=>$ids[0],'name'=>$shift['name']];
            }
            $result=['source_total'=>count($source['attendances']),'matched'=>0,'unmatched'=>0,'inserted'=>0,'existing'=>0,'students'=>0,'statuses'=>[]];$rows=[];$seen=[];$people=[];
            $statuses=['present'=>'present','absent_excused'=>'excused','absent_unexcused'=>'unexcused'];
            foreach($source['attendances'] as $a){
                $student=$studentMap[$a['studentId']??'']??null;$shift=$shiftMap[$a['shiftId']??'']??null;
                if(!$student || !$shift){$result['unmatched']++;continue;}
                $id=$a['id']??'';if(!is_string($id)||$id===''||strlen($id)>200||isset($seen[$id]))throw new DomainException('ID điểm danh Tempo không hợp lệ hoặc bị trùng.');$seen[$id]=true;
                $status=$statuses[$a['status']??'']??null;if(!$status)throw new DomainException('Trạng thái Tempo không được hỗ trợ.');
                $date=PackageService::day($a['date']??null);
                $payload=json_encode($a,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);$hash=hash('sha256',$payload);
                $existing=$db->table('tempo_attendance_history')->where('source_id',$id)->get()->getRowArray();
                if($existing && ($existing['source_hash']!==$hash || (int)$existing['student_id']!==$student || (int)$existing['class_id']!==$shift['id']))throw new DomainException('Dữ liệu đã nhập thay đổi, cần đối soát: '.$id);
                $result['matched']++;$result['statuses'][$status]=($result['statuses'][$status]??0)+1;$people[$student]=true;
                if($existing){$result['existing']++;continue;}
                $rows[]=['source_id'=>$id,'student_id'=>$student,'class_id'=>$shift['id'],'session_date'=>$date,'status'=>$status,'class_name'=>$shift['name'],'note'=>(string)($a['note']??''),'source_payload'=>$payload,'source_hash'=>$hash,'imported_at'=>gmdate('Y-m-d H:i:s'),'imported_by'=>$actor];
            }
            $result['students']=count($people);$result['pending']=count($rows);
            if($apply && $rows){$db->table('tempo_attendance_history')->insertBatch($rows);$result['inserted']=count($rows);(new AuditService())->record($actor,'tempo.history.imported','tempo_attendance_history',null,null,$result,'Nhập các lượt khớp học sinh và ca; lưu lịch sử cũ, không tính vào gói hiện tại.');}
            return $result;
        });
    }
}
