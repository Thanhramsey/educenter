<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require dirname(__DIR__, 2) . '/system/Test/bootstrap.php';
$db = db_connect('tests');
if ($db->database !== 'educenter_test' || $db->DBDriver !== 'MySQLi') {
    throw new RuntimeException('Browser fixtures require the isolated educenter_test MySQL database.');
}
$runner = service('migrations');
$runner->setNamespace(null)->regress(0, 'tests');
$runner->setNamespace(null)->latest('tests');
$owner = (new \App\Services\UserService())->bootstrap('owner.test', 'Chủ thử nghiệm', 'F4!mT9qR2#vK7sL5');
$owner->undoForcePasswordReset();
service('cache')->clean();
echo "Browser test fixtures ready in educenter_test.\n";
