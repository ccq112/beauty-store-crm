<?php

namespace app\controller;

use app\BaseController;
use think\facade\Db;

/**
 * 会员金额明细（钱包账本）
 */
class Wallet extends BaseController
{
    public function index()
    {
        $this->requirePermission('wallet.view');

        $kw        = trim((string) $this->request->get('kw'));
        $type      = trim((string) $this->request->get('type'));
        $dateFrom  = trim((string) $this->request->get('date_from'));
        $dateTo    = trim((string) $this->request->get('date_to'));

        $query = Db::name('wallet_transactions')->alias('wt')
            ->field('wt.*, c.name as customer_name, c.phone, s.name as operator_name')
            ->leftJoin('customers c', 'c.id = wt.customer_id')
            ->leftJoin('staff s', 's.id = wt.operator_id');

        if ($kw !== '') {
            $query->whereLike('c.name|c.phone', '%' . $kw . '%');
        }
        if ($type !== '') {
            $query->where('wt.type', $type);
        }
        if ($dateFrom !== '') {
            $query->where('wt.created_at', '>=', $dateFrom . ' 00:00:00');
        }
        if ($dateTo !== '') {
            $query->where('wt.created_at', '<=', $dateTo . ' 23:59:59');
        }

        $rows = $query->order('wt.id', 'desc')->select()->toArray();

        // 汇总（SQL 里不要写方言，取行后在 PHP 侧算）
        $sumIn = $sumOut = 0;
        foreach ($rows as $r) {
            if ((int) $r['amount_cents'] >= 0) {
                $sumIn += (int) $r['amount_cents'];
            } else {
                $sumOut += -((int) $r['amount_cents']);
            }
        }

        return view('wallet/index', [
            'pageTitle' => '金额明细',
            'list'      => $rows,
            'typeMap'   => self::TYPE_MAP,
            'kw'        => $kw,
            'type'      => $type,
            'dateFrom'  => $dateFrom,
            'dateTo'    => $dateTo,
            'sumIn'     => $sumIn,
            'sumOut'    => $sumOut,
            'balanceTotal' => (int) Db::name('customers')->sum('balance_cents'),
        ]);
    }

    public const TYPE_MAP = [
        'recharge' => ['充值', 'badge-green'],
        'gift'     => ['赠送', 'badge-green'],
        'consume'  => ['消费', 'badge-yellow'],
        'refund'   => ['退款', 'badge-red'],
        'adjust'   => ['调整', 'badge-gray'],
    ];
}
