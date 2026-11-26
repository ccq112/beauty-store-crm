<?php
// +----------------------------------------------------------------------
// | 门店管理系统 · 业务常量（权限点字典）
// +----------------------------------------------------------------------

return [
    'permissions' => [
        'dashboard.view'     => ['group' => '概览', 'label' => '工作台'],
        'customer.view'      => ['group' => '客户', 'label' => '查看客户'],
        'customer.create'    => ['group' => '客户', 'label' => '新增客户'],
        'customer.edit'      => ['group' => '客户', 'label' => '编辑/删除客户'],
        'lead.view'          => ['group' => '客户', 'label' => '查看线索'],
        'lead.edit'          => ['group' => '客户', 'label' => '编辑线索'],
        'booking.view'       => ['group' => '服务', 'label' => '查看预约/服务单'],
        'booking.edit'       => ['group' => '服务', 'label' => '编辑预约/服务单'],
        'room.view'          => ['group' => '服务', 'label' => '查看房间/房态'],
        'room.edit'          => ['group' => '服务', 'label' => '房间及类型管理'],
        'service_item.view'  => ['group' => '服务', 'label' => '查看服务项目'],
        'service_item.edit'  => ['group' => '服务', 'label' => '编辑服务项目'],
        'product.view'       => ['group' => '商品', 'label' => '查看产品'],
        'product.edit'       => ['group' => '商品', 'label' => '编辑产品'],
        'stock.view'         => ['group' => '商品', 'label' => '查看库存台账'],
        'stock.edit'         => ['group' => '商品', 'label' => '入库/库存调整'],
        'staff.view'         => ['group' => '系统', 'label' => '查看员工'],
        'staff.edit'         => ['group' => '系统', 'label' => '编辑员工'],
        'role.view'          => ['group' => '系统', 'label' => '查看角色'],
        'role.edit'          => ['group' => '系统', 'label' => '编辑角色权限'],
        'recharge.view'      => ['group' => '钱', 'label' => '查看充值'],
        'recharge.edit'      => ['group' => '钱', 'label' => '办理充值'],
        'wallet.view'        => ['group' => '钱', 'label' => '查看金额明细'],
        'commission.view'    => ['group' => '钱', 'label' => '查看提成'],
        'commission.edit'    => ['group' => '钱', 'label' => '配置提成规则'],
        'report.view'        => ['group' => '概览', 'label' => '经营报表'],
        'refund'             => ['group' => '钱', 'label' => '退款（仅总管理）'],
        'settings.edit'      => ['group' => '系统', 'label' => '系统设置'],
    ],

    // 登录页「测试账号」提示：方便把系统发给别人直接体验。
    // ⚠️ 这里展示的是总管理账号，看到的人都能登录并操作全部数据（含退款、删除、改金额）。
    //   正式对外使用前：把 enabled 改成 false 即可一键隐藏；或改用一个权限受限的演示账号。
    //   若已在「员工管理」改过密码，请同步修改 password；校验不通过时登录页会自动隐藏，
    //   避免页面上挂着已经失效的旧密码。
    'demo_account' => [
        'enabled'  => true,
        'username' => 'admin',
        'password' => 'admin123',
        'label'    => '测试账号（总管理）',
    ],
];
