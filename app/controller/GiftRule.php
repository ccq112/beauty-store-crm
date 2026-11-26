<?php

namespace app\controller;

use app\BaseController;
use think\facade\Db;

/**
 * 充值赠送档位后台配置（不写死在代码里）
 */
class GiftRule extends BaseController
{
    public function index()
    {
        $this->requirePermission('settings.edit');

        return view('gift_rule/index', [
            'pageTitle' => '充值赠送档位',
            'list'      => Db::name('recharge_gift_rules')->order('sort_order')->order('min_pay_amount_cents')->select()->toArray(),
        ]);
    }

    public function save()
    {
        $this->requirePermission('settings.edit');

        $name = trim((string) $this->request->post('name'));
        if ($name === '') {
            crm_flash('档位名称必填', 'danger');
            return redirect('/gift-rule');
        }

        Db::name('recharge_gift_rules')->insert([
            'name'                => $name,
            'min_pay_amount_cents' => crm_cents($this->request->post('min_pay_amount')),
            'gift_amount_cents'   => trim((string) $this->request->post('gift_amount')) !== ''
                ? crm_cents($this->request->post('gift_amount')) : null,
            'gift_percent'         => trim((string) $this->request->post('gift_percent')) !== ''
                ? ((float) $this->request->post('gift_percent') / 100) : null,
            'sort_order'           => (int) $this->request->post('sort_order'),
            'is_active'            => 1,
        ]);
        crm_flash('档位已新增');
        return redirect('/gift-rule');
    }

    public function update($id)
    {
        $this->requirePermission('settings.edit');
        $id = (int) $id;

        Db::name('recharge_gift_rules')->where('id', $id)->update([
            'name'     => trim((string) $this->request->post('name')),
            'min_pay_amount_cents' => crm_cents($this->request->post('min_pay_amount')),
            'gift_amount_cents'    => trim((string) $this->request->post('gift_amount')) !== ''
                ? crm_cents($this->request->post('gift_amount')) : null,
            'gift_percent'         => trim((string) $this->request->post('gift_percent')) !== ''
                ? ((float) $this->request->post('gift_percent') / 100) : null,
            'sort_order'           => (int) $this->request->post('sort_order'),
            'is_active'            => (int) $this->request->post('is_active', 0),
        ]);
        crm_flash('档位已更新');
        return redirect('/gift-rule');
    }

    public function delete($id)
    {
        $this->requirePermission('settings.edit');
        Db::name('recharge_gift_rules')->where('id', (int) $id)->delete();
        crm_flash('档位已删除');
        return redirect('/gift-rule');
    }
}
