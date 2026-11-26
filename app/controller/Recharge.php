<?php

namespace app\controller;

use app\BaseController;
use app\service\WalletService;
use think\facade\Db;

/**
 * 会员充值
 */
class Recharge extends BaseController
{
    public function index()
    {
        $this->requirePermission('recharge.view');

        $kw = trim((string) $this->request->get('kw'));
        $list = Db::name('recharge_orders')->alias('ro')
            ->field('ro.*, c.name as customer_name, c.phone, s.name as staff_name, gr.name as gift_rule_name')
            ->leftJoin('customers c', 'c.id = ro.customer_id')
            ->leftJoin('staff s', 's.id = ro.staff_id')
            ->leftJoin('recharge_gift_rules gr', 'gr.id = ro.gift_rule_id');
        if ($kw !== '') {
            $list->whereLike('c.name|c.phone', '%' . $kw . '%');
        }
        $rows = $list->order('ro.id', 'desc')->select()->toArray();

        $totalPay  = array_sum(array_column($rows, 'pay_amount_cents'));
        $totalGift = array_sum(array_column($rows, 'gift_amount_cents'));

        return view('recharge/index', [
            'pageTitle' => '会员充值',
            'list'      => $rows,
            'customers' => Db::name('customers')->order('id', 'desc')->select()->toArray(),
            'staffs'    => Db::name('staff')->where('status', 'active')->order('id')->select()->toArray(),
            'rules'     => Db::name('recharge_gift_rules')->where('is_active', 1)->order('min_pay_amount_cents')->select()->toArray(),
            'totalPay'  => $totalPay,
            'totalGift' => $totalGift,
            'kw'        => $kw,
            'customerId' => (int) $this->request->get('customer_id'),
        ]);
    }

    /** 办理充值 */
    public function save()
    {
        $this->requirePermission('recharge.edit');

        $customerId = (int) $this->request->post('customer_id');
        if ($customerId <= 0) {
            crm_flash('请选择客户', 'danger');
            return redirect('/recharge');
        }

        try {
            $pay  = crm_cents($this->request->post('pay_amount'));
            // 赠送金额：留空则按规则自动算，手填则以手填为准
            $rawGift = trim((string) $this->request->post('gift_amount'));
            if ($rawGift === '') {
                $suggest = WalletService::suggestGift($pay);
                $gift      = $suggest['gift'];
                $giftRule  = $suggest['rule']['id'] ?? null;
            } else {
                $gift     = crm_cents($rawGift);
                $giftRule = null;
            }
            if ($gift < 0) {
                throw new \InvalidArgumentException('赠送金额不能为负');
            }

            $r = WalletService::recharge($customerId, $pay, $gift, [
                'pay_method' => (string) ($this->request->post('pay_method') ?: 'cash'),
                'staff_id'   => (int) $this->request->post('staff_id') ?: null,
                'operator_id' => $this->operatorId(),
                'note'       => trim((string) $this->request->post('note')),
                'gift_rule_id' => $giftRule,
            ]);

            crm_flash(sprintf(
                '充值成功：实付 ¥%s，赠送 ¥%s，当前余额 ¥%s',
                crm_money($pay), crm_money($gift), crm_money($r['balance_after'])
            ));
        } catch (\Throwable $e) {
            crm_flash('充值失败：' . $e->getMessage(), 'danger');
        }
        return redirect('/recharge');
    }
}
