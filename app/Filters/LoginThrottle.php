<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class LoginThrottle implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $throttle = service('throttler');
        $value = $request->getPost('username');
        $name = is_string($value) ? mb_strtolower(trim($value)) : '';
        $ipOk = $throttle->check('login-ip-' . hash('sha256', $request->getIPAddress()), 20, 60);
        $userOk = $throttle->check('login-user-' . hash('sha256', $name), 10, 60);
        if (! $ipOk || ! $userOk) {
            return service('response')->setStatusCode(429)->setHeader('Retry-After', '60')
                ->setBody('Bạn đã thử quá nhiều lần. Vui lòng đợi một phút rồi thử lại.');
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null) {}
}
