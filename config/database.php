<?php
// +----------------------------------------------------------------------
// | 数据库设置（SQLite 本地单文件）
// +----------------------------------------------------------------------

return [
    // 默认数据连接标识
    'default'         => env('database.driver', 'sqlite'),
    // 自动时间戳
    'auto_timestamp'  => true,
    'datetime_format' => 'Y-m-d H:i:s',

    'time_query_rule' => [],

    // 数据库连接配置信息
    'connections'     => [
        'sqlite' => [
            // 数据库类型
            'type'            => 'sqlite',
            // 数据库文件路径
            'database'        => env('database.database', root_path() . 'data/crm.db'),
            // 前缀
            'prefix'          => env('database.prefix', ''),
            // 连接参数：ATTR_TIMEOUT 映射到 SQLite busy_timeout（秒）
            // 缓解「前台多人同时结账 → database is locked」
            'params'          => [
                \PDO::ATTR_TIMEOUT => 5,
            ],
            // 部署方式:0 集中式(单一服务器)
            'deploy'          => 0,
            // 是否严格检查字段是否存在
            'fields_strict'   => true,
            // 是否需要断线重连
            'break_reconnect' => true,
            // 监听SQL
            'trigger_sql'     => env('app_debug', false),
            // 开启字段缓存
            'fields_cache'    => false,
        ],
    ],
];
