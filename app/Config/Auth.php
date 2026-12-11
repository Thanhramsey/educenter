<?php

namespace Config;

class Auth extends \CodeIgniter\Shield\Config\Auth
{
    public bool $allowRegistration = false;
    public bool $allowMagicLinkLogins = false;
    public array $validFields = ['username'];
    public int $minimumPasswordLength = 12;
    public array $sessionConfig = [
        'field' => 'user', 'allowRemembering' => false,
        'rememberCookieName' => 'remember', 'rememberLength' => 2592000,
    ];
    public array $redirects = [
        'register' => '/', 'login' => '/', 'logout' => 'login',
        'force_reset' => 'account', 'permission_denied' => '/', 'group_denied' => '/',
    ];
}
