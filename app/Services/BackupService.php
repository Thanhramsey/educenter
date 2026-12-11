<?php
namespace App\Services;
use App\Policies\TrainingAccess;
use DomainException;
use ZipArchive;
class BackupService
{
    // shortcut: bounded in-memory archives suit small centers; use streaming backups above 64 MiB.
    public const LIMIT=67108864;
    private const MAGIC="EDUCENTER-BACKUP-1\n";
    public function root():string {$dir=WRITEPATH.(db_connect()->database==='educenter_test'?'backups-testing/':'backups/');if(!is_dir($dir)&&!mkdir($dir,0700,true))throw new DomainException('Không tạo được thư mục sao lưu.');return $dir;}
    private function owner(int $actor):void {(new TrainingAccess())->requireOwner($actor);}
    private function password(string $password):void {if(strlen($password)<12||strlen($password)>200)throw new DomainException('Mật khẩu bản sao lưu cần 12–200 ký tự.');}
    private function identifier(string $s):string {if(!preg_match('/^[a-zA-Z0-9_]+$/D',$s))throw new DomainException('Tên bảng/cột không hợp lệ.');return '`'.$s.'`';}
    private function schema():array {
        $db=db_connect();$tables=$db->listTables();sort($tables);$schema=[];
        foreach($tables as $t){$create=array_values($db->query('SHOW CREATE TABLE '.$this->identifier($t))->getRowArray())[1];if(!str_contains($create,'ENGINE=InnoDB'))throw new DomainException('Sao lưu nhất quán yêu cầu toàn bộ bảng InnoDB.');$schema[$t]=hash('sha256',preg_replace('/AUTO_INCREMENT=\d+ /','',$create));}return $schema;
    }
    private function snapshot():array {
        $db=db_connect();$schema=$this->schema();$data=[];$count=0;$size=0;
        foreach($schema as $table=>$hash){$q=$db->table($table);$fields=$db->getFieldData($table);foreach($fields as $f)if($f->primary_key)$q->orderBy($f->name);$rows=$q->get()->getResultArray();$count+=count($rows);$size+=strlen(json_encode($rows,JSON_THROW_ON_ERROR));if($count>500000||$size>self::LIMIT)throw new DomainException('Dữ liệu vượt giới hạn sao lưu web 64 MiB/500.000 dòng.');$data[$table]=$rows;}
        return ['format'=>1,'created_at'=>gmdate('Y-m-d H:i:s'),'database'=>$db->database,'schema'=>$schema,'tables'=>$data];
    }
    public function fingerprint():string { $s=$this->snapshot();unset($s['created_at']);return hash('sha256',json_encode($s,JSON_THROW_ON_ERROR)); }
    private function filePath(string $key):string {
        $root=realpath(WRITEPATH.'uploads');$path=realpath(WRITEPATH.'uploads/'.$key);if(!$root||!$path||!is_file($path)||!str_starts_with(str_replace('\\','/',$path),str_replace('\\','/',$root).'/'))throw new DomainException('Thiếu hoặc sai đường dẫn tệp đính kèm.');return $path;
    }
    public function create(string $password,string $note,int $actor):string {
        $this->owner($actor);$this->password($password);$note=PackageService::reason($note);
        return (new PackageService())->transaction($actor,function()use($password,$note,$actor){
            $snapshot=$this->snapshot();$id=bin2hex(random_bytes(16));$tmp=$this->root().$id.'.zip.tmp';$zip=new ZipArchive();if($zip->open($tmp,ZipArchive::CREATE|ZipArchive::OVERWRITE)!==true)throw new DomainException('Không tạo được bản sao lưu.');$size=0;
            try{
                if(!$zip->addFromString('database.json',json_encode($snapshot,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)))throw new DomainException('Không ghi được dữ liệu vào bản sao.');$files=[];
                foreach($snapshot['tables']['files']??[] as $file){$path=$this->filePath($file['storage_key']);$length=filesize($path);$size+=$length;if($size>self::LIMIT)throw new DomainException('Tệp đính kèm vượt giới hạn sao lưu web 64 MiB.');if(hash_file('sha256',$path)!==$file['sha256']||(int)$file['size_bytes']!==$length)throw new DomainException('Tệp đính kèm thay đổi hoặc hỏng, cần kiểm tra trước khi sao lưu.');if(!$zip->addFile($path,'files/'.$file['id']))throw new DomainException('Không thêm được tệp vào bản sao.');$files[(string)$file['id']]=['sha256'=>$file['sha256'],'size'=>$length];}
                if(!$zip->addFromString('files.json',json_encode($files,JSON_THROW_ON_ERROR))||!$zip->close())throw new DomainException('Không hoàn tất được tệp sao lưu.');$plain=file_get_contents($tmp);if(strlen($plain)>self::LIMIT)throw new DomainException('Bản sao lưu vượt 64 MiB.');
                $salt=random_bytes(16);$iv=random_bytes(12);$key=hash_pbkdf2('sha256',$password,$salt,200000,32,true);$tag='';$cipher=openssl_encrypt($plain,'aes-256-gcm',$key,OPENSSL_RAW_DATA,$iv,$tag,self::MAGIC);if($cipher===false)throw new DomainException('Không mã hóa được bản sao lưu.');
                $path=$this->root().$id.'.ecbackup';$encrypted=self::MAGIC.$salt.$iv.$tag.$cipher;if(file_put_contents($path,$encrypted,LOCK_EX)!==strlen($encrypted))throw new DomainException('Không lưu được bản sao lưu.');chmod($path,0600);
                $meta=['id'=>$id,'created_at'=>gmdate('Y-m-d H:i:s'),'note'=>$note,'size'=>filesize($path),'sha256'=>hash_file('sha256',$path),'tables'=>count($snapshot['tables']),'rows'=>array_sum(array_map('count',$snapshot['tables'])),'files'=>count($files),'deleted_at'=>null];$this->writeMeta($id,$meta);
                (new AuditService())->record($actor,'backup.created','backups',null,null,['id'=>$id,'tables'=>$meta['tables'],'rows'=>$meta['rows']],$note);return $id;
            }finally{try{$zip->close();}catch(\Throwable){}if(is_file($tmp))unlink($tmp);}
        });
    }
    private function validId(string $id):void {if(!preg_match('/^[a-f0-9]{32}$/D',$id))throw new DomainException('Mã bản sao lưu không hợp lệ.');}
    private function writeMeta(string $id,array $meta):void {if(file_put_contents($this->root().$id.'.json',json_encode($meta,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),LOCK_EX)===false)throw new DomainException('Không lưu được thông tin bản sao lưu.');}
    public function listing(int $actor,bool $trash=false):array {$this->owner($actor);$out=[];foreach(glob($this->root().'*.json') as $path){$m=json_decode(file_get_contents($path),true);if(is_array($m)&&isset($m['id'])&&(bool)($m['deleted_at']??null)===$trash)$out[]=$m;}usort($out,fn($a,$b)=>strcmp($b['created_at'],$a['created_at']));return $out;}
    public function download(string $id,int $actor):string {$this->owner($actor);$this->validId($id);$meta=$this->metadata($id);$path=$this->root().$id.'.ecbackup';if($meta['deleted_at']||!is_file($path)||!hash_equals($meta['sha256'],hash_file('sha256',$path)))throw new DomainException('Bản sao lưu không khả dụng hoặc không còn nguyên vẹn.');return $path;}
    public function metadata(string $id):array {$this->validId($id);$path=$this->root().$id.'.json';$m=is_file($path)?json_decode(file_get_contents($path),true):null;if(!$m)throw new DomainException('Không tìm thấy bản sao lưu.');return $m;}
    public function action(string $id,string $action,string $reason,int $actor):void {
        (new PackageService())->transaction($actor,function()use($id,$action,$reason,$actor){$reason=PackageService::reason($reason);$m=$this->metadata($id);if(!in_array($action,['delete','restore'],true)||($action==='delete')===(bool)$m['deleted_at'])throw new DomainException('Trạng thái bản sao lưu đã thay đổi.');$m['deleted_at']=$action==='delete'?gmdate('Y-m-d H:i:s'):null;$m['deleted_by']=$action==='delete'?$actor:null;$m['delete_reason']=$action==='delete'?$reason:null;$this->writeMeta($id,$m);(new AuditService())->record($actor,'backup.'.$action,'backups',null,null,['id'=>$id],$reason);});
    }
    public function stage(string $source,int $actor):string {$this->owner($actor);if(!is_file($source)||filesize($source)>self::LIMIT+100)throw new DomainException('Tệp sao lưu không hợp lệ, tối đa 64 MiB.');$id=bin2hex(random_bytes(16));$dir=$this->root().'incoming/';if(!is_dir($dir))mkdir($dir,0700,true);if(!copy($source,$dir.$id.'.ecbackup'))throw new DomainException('Không lưu được tệp chờ khôi phục.');chmod($dir.$id.'.ecbackup',0600);return $id;}
    public function staged(string $id):string {$this->validId($id);return $this->root().'incoming/'.$id.'.ecbackup';}
    private function unpack(string $path,string $password):array {
        $this->password($password);if(!is_file($path)||filesize($path)>self::LIMIT+100)throw new DomainException('Tệp sao lưu thiếu hoặc quá lớn.');$raw=file_get_contents($path);$n=strlen(self::MAGIC);if(strlen($raw)<$n+44||substr($raw,0,$n)!==self::MAGIC)throw new DomainException('Không đúng định dạng sao lưu EduCenter.');$key=hash_pbkdf2('sha256',$password,substr($raw,$n,16),200000,32,true);$plain=openssl_decrypt(substr($raw,$n+44),'aes-256-gcm',$key,OPENSSL_RAW_DATA,substr($raw,$n+16,12),substr($raw,$n+28,16),self::MAGIC);if($plain===false)throw new DomainException('Sai mật khẩu hoặc bản sao lưu đã bị thay đổi/hỏng.');
        $tmp=tempnam($this->root(),'inspect-');file_put_contents($tmp,$plain);$zip=new ZipArchive();$opened=false;
        try{
            if($zip->open($tmp)!==true)throw new DomainException('Dữ liệu sao lưu hỏng.');$opened=true;$total=0;if($zip->numFiles>20002)throw new DomainException('Bản sao lưu quá nhiều tệp.');$names=[];
            for($i=0;$i<$zip->numFiles;$i++){$st=$zip->statIndex($i);$name=$st['name'];if(isset($names[$name])||!preg_match('~^(database\.json|files\.json|files/[0-9]+)$~D',$name))throw new DomainException('Tệp có cấu trúc không an toàn.');$names[$name]=true;$total+=$st['size'];if($total>self::LIMIT*2)throw new DomainException('Dữ liệu giải nén quá lớn.');}
            $s=json_decode($zip->getFromName('database.json')?:'',true,512,JSON_THROW_ON_ERROR);$files=json_decode($zip->getFromName('files.json')?:'',true,512,JSON_THROW_ON_ERROR);if(!is_array($s)||($s['format']??0)!==1||!is_array($files)||!isset($s['schema'],$s['tables'])||$s['schema']!==$this->schema()||array_keys($s['tables'])!==array_keys($s['schema']))throw new DomainException('Bản sao lưu khác phiên bản cấu trúc cơ sở dữ liệu.');
            $count=0;foreach($s['tables'] as $table=>$rows){if(!is_array($rows))throw new DomainException('Dữ liệu bảng không hợp lệ.');$count+=count($rows);if($count>500000)throw new DomainException('Quá nhiều dòng dữ liệu.');$fields=db_connect()->getFieldNames($table);sort($fields);foreach($rows as $r){if(!is_array($r))throw new DomainException('Dòng dữ liệu không hợp lệ.');$keys=array_keys($r);sort($keys);if($keys!==$fields)throw new DomainException('Cột dữ liệu không khớp.');foreach($r as $v)if(!is_null($v)&&!is_scalar($v))throw new DomainException('Giá trị cột không hợp lệ.');}}
            $payload=[];foreach($s['tables']['files']??[] as $r){$key=(string)$r['id'];$entry=$files[$key]??null;$body=$zip->getFromName('files/'.$key);if(!$entry||$body===false||strlen($body)!==(int)$r['size_bytes']||!hash_equals($r['sha256'],hash('sha256',$body))||$entry['sha256']!==$r['sha256'])throw new DomainException('Tệp đính kèm bị thiếu hoặc hỏng.');$payload[$key]=$body;}if(count($payload)!==count($files)||count($names)!==count($files)+2)throw new DomainException('Danh mục tệp không khớp.');return ['snapshot'=>$s,'files'=>$payload,'sha256'=>hash_file('sha256',$path)];
        }catch(\JsonException){throw new DomainException('Không đọc được dữ liệu sao lưu.');}finally{if($opened)$zip->close();unlink($tmp);}
    }
    public function preview(string $path,string $password,int $actor):array {
        $this->owner($actor);$data=$this->unpack($path,$password);$s=$data['snapshot'];$rows=[];foreach($s['tables'] as $t=>$r)$rows[$t]=count($r);$now=[];foreach($s['tables'] as $t=>$r)$now[$t]=db_connect()->table($t)->countAllResults();
        return ['created_at'=>$s['created_at'],'sha256'=>$data['sha256'],'tables'=>$rows,'current'=>$now,'files'=>count($data['files']),'baseline'=>$this->fingerprint()];
    }
    private function verifyForeignKeys():void {
        $db=db_connect();foreach($db->query('SELECT TABLE_NAME,COLUMN_NAME,REFERENCED_TABLE_NAME,REFERENCED_COLUMN_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA=? AND REFERENCED_TABLE_NAME IS NOT NULL',[$db->database])->getResultArray() as $fk){$t=$this->identifier($fk['TABLE_NAME']);$c=$this->identifier($fk['COLUMN_NAME']);$p=$this->identifier($fk['REFERENCED_TABLE_NAME']);$k=$this->identifier($fk['REFERENCED_COLUMN_NAME']);if($db->query("SELECT 1 FROM $t c LEFT JOIN $p p ON c.$c=p.$k WHERE c.$c IS NOT NULL AND p.$k IS NULL LIMIT 1")->getRowArray())throw new DomainException('Bản sao lưu có liên kết dữ liệu không hợp lệ.');}
        if(!$db->query("SELECT u.id FROM users u JOIN auth_groups_users g ON g.user_id=u.id WHERE g.group='owner' AND u.deleted_at IS NULL AND u.active=1 AND (u.status IS NULL OR u.status<>'banned') LIMIT 1")->getRowArray())throw new DomainException('Bản sao lưu không còn tài khoản chủ trung tâm hợp lệ.');
        foreach((new FinanceService())->receivables() as $r)if((int)$r['total']<0||(int)$r['allocated']<0||(int)$r['allocated']>(int)$r['total'])throw new DomainException('Sổ công nợ không cân đối.');
        foreach($db->table('students')->select('id')->get()->getResultArray() as $r)(new FeeSettlementService())->credit((int)$r['id']);
        foreach($db->query('SELECT p.id,p.total_sessions,COALESCE(SUM(e.delta),0) used FROM student_packages p LEFT JOIN package_entries e ON e.student_package_id=p.id GROUP BY p.id')->getResultArray() as $r)if((int)$r['used']<0||(int)$r['used']>(int)$r['total_sessions'])throw new DomainException('Sổ buổi học không cân đối.');
    }
    public function restore(string $path,string $password,array $preview,string $reason,int $actor):string {
        $this->owner($actor);$reason=PackageService::reason($reason);$data=$this->unpack($path,$password);if(!hash_equals($preview['sha256'],$data['sha256']))throw new DomainException('Tệp khôi phục đã thay đổi.');$db=db_connect();$files=$data['files'];$folder='restored/'.bin2hex(random_bytes(16)).'/';$dir=WRITEPATH.'uploads/'.$folder;if($files&&!is_dir($dir)&&!mkdir($dir,0700,true))throw new DomainException('Không chuẩn bị được tệp phục hồi.');
        foreach($data['snapshot']['tables']['files']??[] as $i=>$r){$key=$folder.$r['id'].'.bin';if(file_put_contents(WRITEPATH.'uploads/'.$key,$files[(string)$r['id']],LOCK_EX)===false)throw new DomainException('Không ghi được tệp phục hồi.');$data['snapshot']['tables']['files'][$i]['storage_key']=$key;}
        $safety='';$operator=(new \CodeIgniter\Shield\Models\UserModel())->find($actor)->username;
        try{
            $safety=(new PackageService())->transaction($actor,function()use($data,$preview,$password,$reason,$actor,$db,$operator){
                if(!hash_equals($preview['baseline'],$this->fingerprint()))throw new DomainException('Dữ liệu đã thay đổi sau bước xem trước. Vui lòng xem trước lại.');$previousVersion=(int)($db->table('user_security')->selectMax('version')->get()->getRow('version')??0);$safety=$this->create($password,'Tự động trước khôi phục: '.$reason,$actor);$db->query('SET FOREIGN_KEY_CHECKS=0');
                foreach($data['snapshot']['tables'] as $table=>$rows)$db->table($table)->emptyTable();
                foreach($data['snapshot']['tables'] as $table=>$rows)foreach(array_chunk($rows,100) as $batch)if($batch)$db->table($table)->insertBatch($batch);
                $this->verifyForeignKeys();$newVersion=max($previousVersion,(int)($db->table('user_security')->selectMax('version')->get()->getRow('version')??0))+1;if($newVersion>2147483647)throw new DomainException('Không cấp được phiên bảo mật mới.');$db->table('user_security')->set('version',$newVersion)->update();$db->table('auth_remember_tokens')->emptyTable();
                // Restoring older account data can remove the initiating owner; keep attribution in the audit payload.
                $auditActor=$db->table('users')->where('id',$actor)->countAllResults()?$actor:null;(new AuditService())->record($auditActor,'backup.restored','backups',null,null,['operator'=>$operator,'source'=>$preview['sha256'],'safety_backup'=>$safety],$reason);return $safety;
            });
        }catch(DomainException $e){throw $e;}catch(\Throwable $e){log_message('error','Backup restore stopped: {class}',['class'=>get_class($e)]);throw new DomainException('Dừng khôi phục do dữ liệu không hợp lệ hoặc lỗi ghi. Kiểm tra bản sao an toàn và tải lại trang trước khi thử tiếp.');}finally{$db->query('SET FOREIGN_KEY_CHECKS=1');}service('cache')->clean();return $safety;
    }
}
