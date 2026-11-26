<?php

namespace app\controller;

use app\BaseController;
use app\service\CommissionService;
use app\service\StockService;
use app\service\WalletService;
use think\facade\Db;

/**
 * 退款（独立权限点 refund，默认只有总管理有）
 *
 * 两种退款：
 *  1) 服务单退款 → 已结账的服务单整单退：提成冲回、产品回库、款项按原支付方式退回
 *  2) 储值余额退款 → 直接退一笔余额到客户手上（负向流水）
 */
class Refund extends BaseController
{
    public function __construct(\think\App $app)
    {
        parent::__construct($app);
        // 整个控制器统一要求 refund 权限
        $this->requirePermission('refund');
    }

    public function index()
    {
        $list = Db::name('wallet_transactions')->alias('wt')
            ->field('wt.*, c.name as customer_name, c.phone, s.name as operator_name')
            ->leftJoin('customers c', 'c.id = wt.customer_id')
            ->leftJoin('staff s', 's.id = wt.operator_id')
            ->where('wt.type', 'refund')
            ->order('wt.id', 'desc')
            ->select()->toArray();

        // 已完成的服务单（可退）
        $done = Db::name('bookings')->alias('b')
            ->field('b.*, c.name as customer_name, c.balance_cents')
            ->leftJoin('customers c', 'c.id = b.customer_id')
            ->whereIn('b.status', ['done'])
            ->order('b.id', 'desc')
            ->limit(50)
            ->select()->toArray();

        return view('refund/index', [
            'pageTitle' => '退款',
            'list'      => $list,
            'done'      => $done,
            'customers' => Db::name('customers')->where('balance_cents', '>', 0)->order('id', 'desc')->select()->toArray(),
        ]);
    }

    /** 服务单整单退款 */
    public function bookingRefund($id)
    {
        $id     = (int) $id;
        $reason = trim((string) $this->request->post('reason'));
        $method = trim((string) $this->request->post('refund_method')) ?: 'balance';

        if ($reason === '') {
            crm_flash('退款必须填写原因', 'danger');
            return redirect('/refund');
        }

        try {
            Db::transaction(function () use ($id, $reason, $method) {
                $b = Db::name('bookings')->lock(true)->where('id', $id)->find();
                if (!$b) {
                    throw new \RuntimeException('服务单不存在');
                }
                if ($b['status'] !== 'done') {
                    throw new \RuntimeException('只有已结账的服务单才能退款');
                }

                $cid = (int) $b['customer_id'];

                // 1) 提成冲回（commission table 的操作独立于本事务，退出事务后统一处理）
                // 2) 产品回库
                foreach (Db::name('booking_items')->where('booking_id', $id)->select()->toArray() as $it) {
                    if ($it['item_type'] === 'product' && (int) $it['product_id'] > 0) {
                        StockService::change((int) $it['product_id'], (float) $it['qty'], 'outbound', [
                            'source_type' => 'booking_refund',
                            'source_id'   => (string) $id,
                            'operator_id' => $this->operatorId(),
                            'reason'      => '退款回库：' . $reason,
                        ]);
                    }
                }

                // 3) 退款
                $balancePart = (int) $b['paid_balance_cents'];
                if ($method === 'balance') {
                    // 全额退回储值
                    if ($balancePart + (int) $b['paid_cash_cents'] + (int) $b['paid_other_cents'] > 0) {
                        WalletService::adjust($cid, (int) $b['total_amount_cents'], 'refund', [
                            'source_type' => 'booking_refund',
                            'source_id'   => (string) $id,
                            'operator_id' => $this->operatorId(),
                            'note'        => '服务单 #' . $id . ' 退款：' . $reason,
                        ]);
                    }
                } else {
                    // 原路退回：只把储值支付部分退回余额，现金/其他由店内线下支付给他
                    if ($balancePart > 0) {
                        WalletService::adjust($cid, $balancePart, 'refund', [
                            'source_type' => 'booking_refund',
                            'source_id'   => (string) $id,
                            'operator_id' => $this->operatorId(),
                            'note'        => '服务单 #' . $id . ' 退款（储值部分）',
                        ]);
                    }
                }

                Db::name('bookings')->where('id', $id)->update([
                    'status' => 'refunded',
                    'pay_note' => trim($b['pay_note'] . ' [已退款/' . $method . '] ' . $reason),
                ]);
            });

            CommissionService::revertForBooking($id, ['operator_id' => $this->operatorId()]);

            crm_flash('服务单 #' . $id . ' 已退款，提成已冲回、产品已回库');
        } catch (\Throwable $e) {
            crm_flash('退款失败：' . $e->getMessage(), 'danger');
        }
        return redirect('/refund');
    }

    /** 储值余额提现/退现 */
    public function balanceRefund()
    {
        $cid    = (int) $this->request->post('customer_id');
        $amount = trim((string) $this->request->post('amount'));
        $reason = trim((string) $this->request->post('reason'));

        if ($cid <= 0 || $amount === '' || $reason === '') {
            crm_flash('客户、金额、原因都要填', 'danger');
            return redirect('/refund');
        }

        try {
            WalletService::adjust($cid, -crm_cents($amount), 'refund', [
                'source_type' => 'balance_refund',
                'operator_id' => $this->operatorId(),
                'note'        => '储值退现：' . $reason,
            ]);
            crm_flash('已退款 ¥' . crm_yuan(crm_cents($amount)));
        } catch (\Throwable $e) {
            crm_flash('退款失败：' . $e->getMessage(), 'danger');
        }
        return redirect('/refund');
    }
}
