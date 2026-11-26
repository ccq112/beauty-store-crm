<?php

namespace app;

use think\App;
use think\facade\Session;
use think\facade\View;

/**
 * 控制器基础类
 */
abstract class BaseController
{
    protected App $app;

    protected \think\Request $request;

    /** 当前登录用户 session 数组 */
    protected array $user = [];

    /** 当前用户权限点 */
    protected array $perms = [];

    public function __construct(App $app)
    {
        $this->app     = $app;
        $this->request = $this->app->request;
        $this->user    = (array) Session::get('user');
        $this->perms   = (array) ($this->user['perms'] ?? []);

        $this->initialize();
    }

    protected function initialize(): void
    {
        View::assign([
            'user'  => $this->user,
            'perms' => $this->perms,
            'flash' => crm_flash(),
            'nav'   => $this->buildNav(),
        ]);
    }

    /** 是否有某权限 */
    protected function can(string $key): bool
    {
        return in_array($key, $this->perms, true);
    }

    /** 校验权限，无权限则跳回首页并提示 */
    protected function requirePermission(string $key): void
    {
        if (!$this->can($key)) {
            crm_flash('没有权限：' . $key, 'danger');
            redirect('/')->send();
            exit;
        }
    }

    /** 命中任一权限点即放行（用于「新建」这类可从多个权限进入的操作） */
    protected function requireAnyPermission(array $keys): void
    {
        foreach ($keys as $key) {
            if ($this->can($key)) {
                return;
            }
        }
        crm_flash('没有权限：' . implode(' / ', $keys), 'danger');
        redirect('/')->send();
        exit;
    }

    /** 操作人ID */
    protected function operatorId(): int
    {
        return (int) ($this->user['id'] ?? 0);
    }

    /**
     * 侧边菜单：按权限点过滤
     */
    protected function buildNav(): array
    {
        $nav = [
            ['group' => '概览', 'items' => [
                ['name' => '工作台', 'url' => '/', 'perm' => 'dashboard.view'],
                ['name' => '经营报表', 'url' => '/report', 'perm' => 'report.view'],
            ]],
            ['group' => '客户', 'items' => [
                ['name' => '客户档案', 'url' => '/customer', 'perm' => 'customer.view'],
                ['name' => '客户开发', 'url' => '/lead', 'perm' => 'lead.view'],
            ]],
            ['group' => '钱', 'items' => [
                ['name' => '会员充值', 'url' => '/recharge', 'perm' => 'recharge.view'],
                ['name' => '赠送档位', 'url' => '/gift-rule', 'perm' => 'settings.edit'],
                ['name' => '金额明细', 'url' => '/wallet', 'perm' => 'wallet.view'],
                ['name' => '提成规则', 'url' => '/commission', 'perm' => 'commission.view'],
                ['name' => '退款', 'url' => '/refund', 'perm' => 'refund'],
            ]],
            ['group' => '服务', 'items' => [
                ['name' => '房态/服务单', 'url' => '/booking', 'perm' => 'booking.view'],
                ['name' => '房间管理', 'url' => '/room', 'perm' => 'room.view'],
                ['name' => '房间类型', 'url' => '/room-type', 'perm' => 'room.edit'],
                ['name' => '服务项目', 'url' => '/service-item', 'perm' => 'service_item.view'],
            ]],
            ['group' => '商品', 'items' => [
                ['name' => '产品档案', 'url' => '/product', 'perm' => 'product.view'],
                ['name' => '库存台账', 'url' => '/stock', 'perm' => 'stock.view'],
            ]],
            ['group' => '系统', 'items' => [
                ['name' => '员工管理', 'url' => '/staff', 'perm' => 'staff.view'],
                ['name' => '角色权限', 'url' => '/role', 'perm' => 'role.view'],
            ]],
        ];

        foreach ($nav as $gi => $group) {
            $nav[$gi]['items'] = array_values(array_filter(
                $group['items'],
                fn($it) => $this->can($it['perm'])
            ));
        }
        return array_values(array_filter($nav, fn($g) => !empty($g['items'])));
    }
}
