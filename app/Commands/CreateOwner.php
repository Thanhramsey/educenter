<?php

namespace App\Commands;

use App\Services\UserService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class CreateOwner extends BaseCommand
{
    protected $group = 'EduCenter';
    protected $name = 'educenter:owner';
    protected $description = 'Tạo chủ đầu tiên, chỉ chạy khi chưa có tài khoản. Mật khẩu tạm hiển thị một lần.';
    protected $usage = 'educenter:owner <username>';

    public function run(array $params)
    {
        $username = $params[0] ?? CLI::prompt('Tên đăng nhập chủ trung tâm', null, 'required');
        $password = bin2hex(random_bytes(12)) . '!A7';
        try {
            $user = (new UserService())->bootstrap($username, 'Chủ trung tâm', $password);
        } catch (\DomainException $e) {
            CLI::error($e->getMessage());
            return EXIT_ERROR;
        }
        CLI::write('Username: ' . $user->username);
        CLI::write('Temporary password: ' . $password);
        CLI::write('Đổi mật khẩu ngay lần đăng nhập đầu; không lưu thông tin này vào source hoặc log.');
        return EXIT_SUCCESS;
    }
}
