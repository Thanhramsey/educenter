<?php
namespace App\Controllers\Admin;
use App\Controllers\BaseController;
use App\Services\{PackageService,UserService,TrainingService};
use DomainException;
class ParentAccountsController extends BaseController
{
    public function studentForm(int $id): string
    {
        $student=(new \App\Models\StudentModel())->find($id);
        if(!$student) throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        $guardians=db_connect()->table('guardians')->where('deleted_at',null)->orderBy('full_name')->get()->getResultArray();
        return view('portal/_student_parent_form',['student'=>$student,'guardians'=>$guardians]);
    }
    public function studentSave(int $id)
    {
        try {
            $input=[];
            foreach(['guardian_id','full_name','phone','relationship','create_account','username'] as $key) $input[$key]=$this->postText($key);
            $credential=(new TrainingService())->addStudentParent($id,$input,(int)auth()->id());
            if($credential) session()->setFlashdata('credential',$credential);
            session()->setFlashdata('message','Đã thêm phụ huynh vào học sinh.'.($credential?' Tài khoản và mật khẩu tạm hiển thị bên dưới.':''));
            return $this->modalResponse();
        } catch(DomainException $e) {return $this->modalResponse($e->getMessage());}
    }
    public function form(int $id):string {$g=db_connect()->table('guardians')->where(['id'=>$id,'deleted_at'=>null])->get()->getRowArray();if(!$g)throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();return view('portal/_account_form',['g'=>$g]);}
    public function save(int $id){try{
        $result=(new PackageService())->transaction((int)auth()->id(),function()use($id){$g=db_connect()->table('guardians')->where(['id'=>$id,'deleted_at'=>null])->get()->getRowArray();if(!$g||$g['user_id']||(int)$g['version']!==(int)$this->postText('version'))throw new DomainException('Hồ sơ đã có tài khoản hoặc đã thay đổi.');PackageService::reason($this->postText('reason'));$result=(new UserService())->create(['username'=>$this->postText('username'),'display_name'=>$g['full_name'],'role'=>'parent'],(int)auth()->id());$g['user_id']=(int)$result['user']->id;(new TrainingService())->update('guardians',$id,$g,(int)auth()->id());return $result;});
        session()->setFlashdata('credential',['username'=>$result['user']->username,'password'=>$result['password']]);session()->setFlashdata('message','Đã cấp tài khoản phụ huynh. Mật khẩu tạm chỉ hiện một lần; phụ huynh phải đổi khi đăng nhập.');return $this->modalResponse();
    }catch(DomainException $e){return $this->modalResponse($e->getMessage());}}
}
