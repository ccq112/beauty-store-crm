<?php

namespace app\controller;

use app\BaseController;
use think\facade\Db;

/**
 * 经营报表
 * 口径说明：钱以 wallet_transactions / bookings 为准，货以 stock_records 为准，不做推测
 */
class Report extends BaseController
{
    public function index()
    {
        $this->requirePermission('report.view');

        $dateFrom = trim((string) $this->request->get('date_from')) ?: date('Y-m-01');
        $dateTo   = trim((string) $this->request->get('date_to')) ?: date('Y-m-d');
        $from     = $dateFrom . ' 00:00:00';
        $to       = $dateTo . ' 23:59:59';

        // ---- 1. 营业概况：已结账服务单 ----
        $doneRows = Db::name('bookings')
            ->where('status', 'done')
            ->whereBetween('start_at', [$from, $to])
            ->select()->toArray();

        $totalSales = 0; $payBalance = 0; $payCash = 0; $payOther = 0;
        foreach ($doneRows as $b) {
            $totalSales += (int) $b['total_amount_cents'];
            $payBalance += (int) $b['paid_balance_cents'];
            $payCash    += (int) $b['paid_cash_cents'];
            $payOther   += (int) $b['paid_other_cents'];
        }

        // ---- 2. 充值情况 ----
        $rechargeRows = Db::name('recharge_orders')
            ->whereBetween('created_at', [$from, $to])->select()->toArray();
        $rechargePay = $rechargeGift = 0;
        foreach ($rechargeRows as $r) {
            $rechargePay  += (int) $r['pay_amount_cents'];
            $rechargeGift += (int) $r['gift_amount_cents'];
        }

        // ---- 3. 退款 ----
        $refundRows = Db::name('wallet_transactions')
            ->where('type', 'refund')->whereBetween('created_at', [$from, $to])->select()->toArray();
        $refundTotal = 0;
        foreach ($refundRows as $r) {
            $refundTotal += -((int) $r['amount_cents']);
        }

        // ---- 4. 项目销量 TOP ----
        $itemRows = Db::name('booking_items')->alias('bi')
            ->field('bi.item_type, bi.item_name, bi.qty, bi.amount_cents, b.status, b.start_at')
            ->join('bookings b', 'b.id = bi.booking_id')
            ->where('b.status', 'done')
            ->whereBetween('b.start_at', [$from, $to])
            ->select()->toArray();
        $byItem = [];
        foreach ($itemRows as $it) {
            $key = $it['item_name'];
            if (!isset($byItem[$key])) {
                $byItem[$key] = ['name' => $key, 'type' => $it['item_type'], 'qty' => 0, 'amount' => 0];
            }
            $byItem[$key]['qty']    += (float) $it['qty'];
            $byItem[$key]['amount'] += (int) $it['amount_cents'];
        }
        usort($byItem, fn($a, $b) => $b['amount'] <=> $a['amount']);

        // ---- 5. 员工业绩（按服务经手人） ----
        $staffRows = Db::name('booking_items')->alias('bi')
            ->field('bi.staff_id, bi.amount_cents, s.name as staff_name')
            ->join('bookings b', 'b.id = bi.booking_id')
            ->leftJoin('staff s', 's.id = bi.staff_id')
            ->where('b.status', 'done')
            ->whereBetween('b.start_at', [$from, $to])
            ->select()->toArray();
        $byStaff = [];
        foreach ($staffRows as $r) {
            $sid = (int) $r['staff_id'];
            if (!isset($byStaff[$sid])) {
                $byStaff[$sid] = ['id' => $sid, 'name' => $r['staff_name'] ?: '未指定', 'amount' => 0, 'cnt' => 0];
            }
            $byStaff[$sid]['amount'] += (int) $r['amount_cents'];
            $byStaff[$sid]['cnt']++;
        }
        usort($byStaff, fn($a, $b) => $b['amount'] <=> $a['amount']);

        // ---- 6. 每日营业额 ----
        $daily = [];
        foreach ($doneRows as $b) {
            $d = substr($b['start_at'], 0, 10);
            $daily[$d] = ($daily[$d] ?? 0) + (int) $b['total_amount_cents'];
        }
        ksort($daily);

        // ---- 7. 提成 ----
        $commissionRows = Db::name('commissions')
            ->whereBetween('created_at', [$from, $to])->where('is_reversal', 0)->select()->toArray();
        $commissionTotal = 0;
        foreach ($commissionRows as $c) {
            $commissionTotal += (int) $c['amount_cents'];
        }

        return view('report/index', [
            'pageTitle' => '经营报表',
            'dateFrom'  => $dateFrom,
            'dateTo'    => $dateTo,
            'orderCnt'  => count($doneRows),
            'customerCnt' => count(array_unique(array_column($doneRows, 'customer_id'))),
            'totalSales'  => $totalSales,
            'payBalance'  => $payBalance,
            'payCash'     => $payCash,
            'payOther'    => $payOther,
            'rechargePay' => $rechargePay,
            'rechargeGift' => $rechargeGift,
            'refundTotal' => $refundTotal,
            'byItem'      => array_slice($byItem, 0, 15),
            'byStaff'     => $byStaff,
            'daily'       => $daily,
            'commissionTotal' => $commissionTotal,
        ]);
    }
}
