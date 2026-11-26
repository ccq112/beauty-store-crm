<?php

namespace app\command;

use think\console\Command;
use think\console\Input;
use think\console\Output;
use think\facade\Db;

/**
 * 初始化数据库：建表 + 初始数据
 * 用法：php think db:init
 */
class DbInit extends Command
{
    protected function configure()
    {
        $this->setName('db:init')->setDescription('初始化 SQLite 数据库（建表+初始数据）');
    }

    protected function execute(Input $input, Output $output)
    {
        $dbFile = root_path() . 'data/crm.db';
        if (!is_dir(dirname($dbFile))) {
            mkdir(dirname($dbFile), 0755, true);
        }

        $pdo = Db::connect()->connect();
        if (!$pdo instanceof \PDO) {
            $output->error('数据库连接失败');
            return;
        }

        $sql = file_get_contents(root_path() . 'schema.sql');
        if ($sql === false) {
            $output->error('schema.sql 不存在');
            return;
        }
        $pdo->exec($sql);
        $output->info('表结构已就绪');

        // 初始角色与权限
        if (Db::name('role_types')->count() === 0) {
            $all = [
                'dashboard.view', 'customer.view', 'customer.create', 'customer.edit', 'lead.view', 'lead.edit',
                'booking.view', 'booking.edit', 'room.view', 'room.edit', 'service_item.view',
                'service_item.edit', 'product.view', 'product.edit', 'stock.view', 'stock.edit',
                'staff.view', 'staff.edit', 'role.view', 'role.edit', 'recharge.view',
                'recharge.edit', 'wallet.view', 'commission.view', 'commission.edit',
                'report.view', 'refund', 'settings.edit',
            ];
            $roles = [
                ['总管理', json_encode($all, JSON_UNESCAPED_UNICODE), 1],
                ['店长', json_encode(array_values(array_filter($all, fn($p) => !in_array($p, ['refund', 'role.edit', 'settings.edit']))), JSON_UNESCAPED_UNICODE), 1],
                ['顾问', json_encode(['dashboard.view', 'customer.view', 'customer.create', 'customer.edit', 'lead.view', 'lead.edit', 'booking.view', 'booking.edit', 'wallet.view', 'commission.view', 'room.view'], JSON_UNESCAPED_UNICODE), 1],
                ['美容师', json_encode(['dashboard.view', 'customer.view', 'customer.create', 'booking.view', 'booking.edit', 'room.view', 'commission.view'], JSON_UNESCAPED_UNICODE), 1],
                ['普通员工', json_encode(['dashboard.view', 'booking.view', 'room.view'], JSON_UNESCAPED_UNICODE), 1],
            ];
            foreach ($roles as $r) {
                Db::name('role_types')->insert(['name' => $r[0], 'permissions' => $r[1], 'is_system' => $r[2]]);
            }
            $output->info('角色已初始化：' . implode('、', array_column($roles, 0)));
        }

        // 管理员账号
        if (Db::name('users')->count() === 0) {
            Db::name('staff')->insert([
                'name' => '管理员', 'role_type_id' => 1, 'status' => 'active', 'created_at' => crm_now(),
            ]);
            $staffId = Db::name('staff')->getLastInsID();
            Db::name('users')->insert([
                'username' => 'admin',
                'password_hash' => password_hash('admin123', PASSWORD_DEFAULT),
                'staff_id' => $staffId,
                'is_active' => 1,
                'created_at' => crm_now(),
            ]);
            $output->info('管理员账号已创建：admin / admin123（请尽快改密）');
        }

        // 提成规则默认
        if (Db::name('commission_rules')->count() === 0) {
            Db::name('commission_rules')->insertAll([
                // 口径统一：rate 存「分数」，15% 存 0.15（后台配置页输入百分比，保存时除以 100）
                ['priority' => 1, 'scope' => 'service', 'rate' => 0.15, 'is_active' => 1],
                ['priority' => 1, 'scope' => 'product', 'rate' => 0.05, 'is_active' => 1],
                ['priority' => 1, 'scope' => 'advisor', 'rate' => 0.03, 'is_active' => 1],
            ]);
            $output->info('默认提成规则：服务 15% / 产品 5% / 顾问 3%（后台可改）');
        }

        // 充值赠送规则示例
        if (Db::name('recharge_gift_rules')->count() === 0) {
            Db::name('recharge_gift_rules')->insertAll([
                ['name' => '充500送50', 'min_pay_amount_cents' => 50000, 'gift_amount_cents' => 5000, 'sort_order' => 1, 'is_active' => 1],
                ['name' => '充1000送200', 'min_pay_amount_cents' => 100000, 'gift_amount_cents' => 20000, 'sort_order' => 2, 'is_active' => 1],
                ['name' => '充2000送500', 'min_pay_amount_cents' => 200000, 'gift_amount_cents' => 50000, 'sort_order' => 3, 'is_active' => 1],
            ]);
            $output->info('默认充值赠送规则已创建（后台可改）');
        }

        $output->info('初始化完成');
    }
}
