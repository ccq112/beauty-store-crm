<?php
// +----------------------------------------------------------------------
// | 会话设置
// +----------------------------------------------------------------------

return [
    'name'           => 'STORECRMSESSID',
    'type'           => env('session.type', 'file'),
    'store'          => null,
    'expire'         => 7200,
    'prefix'         => '',
    'var_session_id' => '',
    'serialize'      => [],
    'httponly'       => true,
    'secure'         => false,
];
