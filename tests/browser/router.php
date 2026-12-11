<?php

// Only for the loopback test server. Never deploy this router to production.
// CI's testing environment disables real sessions; browser tests use development with an isolated DB.
$_ENV['CI_ENVIRONMENT'] = $_SERVER['CI_ENVIRONMENT'] = 'development';
$_ENV['app.baseURL'] = $_SERVER['app.baseURL'] = 'http://127.0.0.1:8089/';
$_ENV['database.defaultGroup'] = $_SERVER['database.defaultGroup'] = 'tests';
$_ENV['database.default.database'] = $_SERVER['database.default.database'] = 'educenter_test';
$_ENV['session.cookieName'] = $_SERVER['session.cookieName'] = 'educenter_browser';
return require dirname(__DIR__, 2) . '/system/rewrite.php';
