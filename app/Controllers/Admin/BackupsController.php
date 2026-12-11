<?php
namespace App\Controllers\Admin;
use App\Controllers\BaseController;
use App\Services\{BackupService,PackageService};
use DomainException;
class BackupsController extends BaseController
{
    public function index():string {$trash=$this->request->getGet('trash')==='1';$rows=(new BackupService())->listing((int)auth()->id(),$trash);$page=max(1,(int)$this->request->getGet('page'));return $this->page('backups/index',['title'=>'Sao lưu & Khôi phục','trash'=>$trash,'rows'=>array_slice($rows,($page-1)*10,10),'pager'=>service('pager')->makeLinks($page,10,count($rows))]);}
    public function form(string $kind):string {if(!in_array($kind,['create','restore'],true))throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();return view('backups/_form',['kind'=>$kind]);}
    public function create(){try{if($this->postText('password')!==$this->postText('password_confirm'))throw new DomainException('Hai mật khẩu không trùng nhau.');(new BackupService())->create($this->postText('password'),$this->postText('reason'),(int)auth()->id());session()->setFlashdata('message','Đã tạo bản sao lưu mã hóa. Hãy tải về và giữ mật khẩu riêng.');return $this->modalResponse();}catch(DomainException $e){return $this->modalResponse($e->getMessage());}}
    public function download(string $id){try{$path=(new BackupService())->download($id,(int)auth()->id());return $this->response->download($path,null)->setFileName('EduCenter-'.$id.'.ecbackup');}catch(DomainException $e){return $this->response->setStatusCode(404)->setBody(esc($e->getMessage()));}}
    public function action(string $id){try{(new BackupService())->action($id,$this->postText('action'),$this->postText('reason'),(int)auth()->id());return $this->modalResponse();}catch(DomainException $e){return $this->modalResponse($e->getMessage());}}
    public function restore(){try{
        $svc=new BackupService();$actor=(int)auth()->id();
        if($this->postText('confirm')==='1'){
            $token=$this->postText('restore_token');$stored=session('restore_preview');if(!$stored||!hash_equals($stored['token'],$token)||$stored['actor']!==$actor||time()-$stored['time']>600)throw new DomainException('Bản xem trước hết hạn, hãy mở lại.');
            if($this->postText('confirmation')!=='KHOI PHUC')throw new DomainException('Nhập chính xác KHOI PHUC để xác nhận thay dữ liệu.');$check=auth('session')->getAuthenticator()->check(['username'=>auth()->user()->username,'password'=>$this->postText('account_password')]);if(!$check->isOK())throw new DomainException('Mật khẩu tài khoản hiện tại không đúng.');
            $safety=$svc->restore($svc->staged($stored['staged']),$this->postText('password'),$stored['preview'],$this->postText('reason'),$actor);session()->remove('restore_preview');auth()->logout();session()->setFlashdata('message','Đã khôi phục dữ liệu. Hãy đăng nhập bằng tài khoản/mật khẩu tại thời điểm sao lưu. Bản sao trước phục hồi: '.$safety);return $this->modalResponse();
        }
        $file=$this->request->getFile('backup');if(!$file||!$file->isValid()||$file->getSize()>BackupService::LIMIT+100)throw new DomainException('Chọn tệp .ecbackup hợp lệ; giới hạn theo máy chủ và tối đa 64 MiB.');$staged=$svc->stage($file->getTempName(),$actor);$preview=$svc->preview($svc->staged($staged),$this->postText('password'),$actor);$token=bin2hex(random_bytes(16));session()->set('restore_preview',['actor'=>$actor,'time'=>time(),'staged'=>$staged,'preview'=>$preview,'token'=>$token]);return $this->response->setJSON(['ok'=>true,'previewHtml'=>view('backups/_preview',compact('preview','token')),'csrf'=>['name'=>csrf_token(),'hash'=>csrf_hash()]]);
    }catch(DomainException $e){return $this->modalResponse($e->getMessage());}}
}
