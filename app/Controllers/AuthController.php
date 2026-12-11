<?php

namespace App\Controllers;

use App\Services\AuditService;
use App\Services\UserService;
use DomainException;

class AuthController extends BaseController
{
    public function login()
    {
        if (auth()->loggedIn()) {
            return redirect()->to(site_url('/'));
        }
        return $this->page('auth/login', ['title' => 'Đăng nhập']);
    }

    public function attempt()
    {
        $name = trim($this->postText('username'));
        $password = $this->postText('password');
        if (strlen($name) > 30 || strlen($password) > 72 || $name === '' || $password === '') {
            return redirect()->to(site_url('login'))->with('error', 'Tên đăng nhập hoặc mật khẩu không chính xác.');
        }
        $result = auth('session')->attempt(['username' => $name, 'password' => $password]);
        if (! $result->isOK()) {
            return redirect()->to(site_url('login'))->with('error', 'Tên đăng nhập hoặc mật khẩu không chính xác.')->with('username', $name);
        }
        $user = auth()->user();
        $security = db_connect()->table('user_security')->where('user_id', $user->id)->get()->getRowArray();
        if (! $security || ! $user->active || $user->isBanned()) {
            auth()->logout();
            return redirect()->to(site_url('login'))->with('error', 'Tên đăng nhập hoặc mật khẩu không chính xác.');
        }
        session()->regenerate(true);
        session()->set('auth_version', (int) $security['version']);
        (new AuditService())->record((int) $user->id, 'account.login', 'users', (int) $user->id);
        return redirect()->to(site_url($user->requiresPasswordReset() ? 'account' : '/'));
    }

    public function logout()
    {
        auth()->logout();
        session()->destroy();
        return redirect()->to(site_url('login'));
    }

    public function account()
    {
        $profile=db_connect()->table('staff_profiles')->where('user_id',auth()->id())->get()->getRowArray();
        return $this->page('auth/account', ['title' => 'Tài khoản của tôi','profile'=>$profile]);
    }

    public function profile()
    {
        $name=trim($this->postText('display_name'));
        if($name===''||mb_strlen($name)>150) return $this->modalResponse('Tên hiển thị cần từ 1 đến 150 ký tự.');
        db_connect()->table('staff_profiles')->where('user_id',auth()->id())->update(['display_name'=>$name]);
        return $this->modalResponse();
    }

    public function profileForm() { $p=db_connect()->table('staff_profiles')->where('user_id',auth()->id())->get()->getRowArray(); return view('auth/_profile_form',['profile'=>$p]); }
    public function passwordForm() { return view('auth/_password_form'); }

    public function password()
    {
        try {
            (new UserService())->changePassword((int) auth()->id(), $this->postText('current_password'),
                $this->postText('password'), $this->postText('password_confirm'));
        } catch (DomainException $e) {
            return $this->modalResponse($e->getMessage());
        }
        auth()->logout();
        session()->regenerate(true);
        return $this->response->setJSON(['ok'=>true,'redirect'=>site_url('login')]);
    }
}
