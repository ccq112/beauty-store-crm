<?php
// +----------------------------------------------------------------------
// | PHP 内置服务器路由脚本（php think run / php -S 使用）
// | 1) 静态文件直接交回内置服务器处理
// | 2) 界面目录索引：/admin/ → /admin/index.html，/user/ → /user/index.html
// | 3) 其余请求交给入口文件（ThinkPHP 路由）
// +----------------------------------------------------------------------

$path    = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$docRoot = $_SERVER['DOCUMENT_ROOT'];

// 1) 静态文件
if (is_file($docRoot . $path)) {
    return false;
}

// 2) 界面目录索引
$dir   = rtrim($docRoot . $path, '/');
$index = $dir . '/index.html';

if ($path !== '/' && is_dir($dir) && is_file($index)) {
    header('Content-Type: text/html; charset=utf-8');
    readfile($index);
    return true;
}

// 3) 交给 ThinkPHP
$_SERVER['SCRIPT_FILENAME'] = __DIR__ . '/index.php';

require __DIR__ . '/index.php';
