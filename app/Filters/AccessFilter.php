<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AccessFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $user = auth()->user();
        if (! $user) {
            return redirect()->to(site_url('login'));
        }
        $row = db_connect()->table('user_security')->where('user_id', $user->id)->get()->getRowArray();
        if (! $user->active || $user->isBanned() || ! $row || (int) session('auth_version') !== (int) $row['version']) {
            auth()->logout();
            return redirect()->to(site_url('login'))->with('error', 'Phiên làm việc đã kết thúc. Vui lòng đăng nhập lại.');
        }
        if ($user->requiresPasswordReset() && ! in_array(uri_string(), ['account', 'account/password', 'logout'], true)) {
            return redirect()->to(site_url('account'))->with('message', 'Vui lòng đổi mật khẩu tạm thời trước khi tiếp tục.');
        }
        foreach ($arguments ?? [] as $permission) {
            if (! $user->can($permission)) {
                return service('response')->setStatusCode(403)->setBody(view('errors/access_denied'));
            }
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        $response->setHeader('Cache-Control', 'no-store, private');
    }
}
