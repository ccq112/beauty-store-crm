<?php
// +----------------------------------------------------------------------
// | 日志设置
// | 约定：分站 API 全量写 api_log 表；状态变更写 order_status_log 表（01 文档 §7）
// | 本配置仅用于框架运行日志
// +----------------------------------------------------------------------

return [
    'default'  => env('log.channel', 'file'),
    'level'    => [],
    'type_channel' => [],

    'channels' => [
        'file' => [
            'type'           => 'File',
            'path'           => '',
            'single'         => false,
            'apart_level'    => [],
            'max_files'      => 30,
            'json'           => false,
            'processor'      => null,
            'close'          => false,
            'format'         => '[%s][%s] %s',
            'realtime_write' => false,
            'time_format'    => 'c',
        ],
    ],
];
