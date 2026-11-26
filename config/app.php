<?php
// +----------------------------------------------------------------------
// | 应用设置（约定：单应用模式，控制器按 api / user / admin 分级）
// +----------------------------------------------------------------------

return [
    // 应用地址
    'app_host'         => env('app.host', ''),
    // 应用的命名空间
    'app_namespace'    => '',
    // 是否启用路由
    'with_route'       => true,
    // 是否开启多应用（本项目不使用，见 docs/01-architecture.md §6）
    'auto_multi_app'   => false,
    // 默认时区（全系统 Asia/Shanghai，见 01 文档 §7）
    'default_timezone' => env('app.default_timezone', 'Asia/Shanghai'),

    // 异常页面的模板文件
    'exception_tmpl'   => app()->getThinkPath() . 'tpl/think_exception.tpl',
    // 错误显示信息（非调试模式）
    'error_message'    => '系统繁忙，请稍后再试',
    // 显示错误信息
    'show_error_msg'   => env('app_debug', false),
];
