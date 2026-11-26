<?php

namespace app\service;

use think\facade\Db;

/**
 * 服务单（预约 / 到店 / 结账）
 *
 * 纪律：
 *  1. 房间排期冲突在这里做唯一校验：
 *     占用状态 = booked / arrived / serving，同一房间时间区间不得重叠
 *  2. 金额一律「分」，手改金额免审批但必须写 amount_logs
 *  3. 产品出库走 StockService（货账双权威），删行要回库
 *  4. 结账时才生成提成，退款时冲回
 */
class BookingService
{
    /** 占用房间的状态（这些状态参与排期冲突校验） */
    public const BUSY_STATUS = ['booked', 'arrived', 'serving'];

    public const STATUS_MAP = [
        'booked'   => ['已预约', 'badge-yellow'],
        'arrived'  => ['已到店', 'badge-gray'],
        'serving'  => ['服务中', 'badge-yellow'],
        'done'     => ['已完成', 'badge-green'],
        'canceled' => ['已取消', 'badge-gray'],
        'refunded' => ['已退款', 'badge-red'],
    ];

    /**
     * 房间排期冲突检查
     *
     * @return array|null 冲突的服务单，没冲突返回 null
     */
    public static function roomConflict(int $roomId, string $startAt, string $endAt, int $exceptId = 0): ?array
    {
        if ($roomId <= 0) {
            return null;
        }
        $row = Db::name('bookings')->alias('b')
            ->field('b.*, c.name as customer_name')
            ->leftJoin('customers c', 'c.id = b.customer_id')
            ->where('b.room_id', $roomId)
            ->whereIn('b.status', self::BUSY_STATUS)
            ->where('b.id', '<>', $exceptId)
            // 区间重叠：a.start < b.end AND b.start < a.end
            ->whereRaw('start_at < ? AND ? < end_at', [$endAt, $startAt])
            ->find();
        return $row ?: null;
    }

    /** 新建服务单（预约/直接开单） */
    public static function create(array $data): int
    {
        return Db::transaction(function () use ($data) {
            if ($conflict = self::roomConflict(
                (int) ($data['room_id'] ?? 0),
                (string) $data['start_at'],
                (string) $data['end_at']
            )) {
                throw new \RuntimeException(
                    '房间排期冲突：该房间 ' . $conflict['start_at'] . ' ~ ' . $conflict['end_at']
                    . ' 已被「' . ($conflict['customer_name'] ?? '') . '」占用（单号 #' . $conflict['id'] . '）'
                );
            }

            return Db::name('bookings')->insertGetId([
                'customer_id' => (int) $data['customer_id'],
                'staff_id'    => (int) ($data['staff_id'] ?? 0) ?: null,
                'room_id'     => (int) ($data['room_id'] ?? 0) ?: null,
                'start_at'    => (string) $data['start_at'],
                'end_at'      => (string) $data['end_at'],
                'status'      => (string) ($data['status'] ?? 'booked'),
                'note'        => (string) ($data['note'] ?? ''),
                'created_at'  => crm_now(),
            ]);
        });
    }

    /** 改房间：重校验冲突 */
    public static function changeRoom(int $bookingId, int $roomId): void
    {
        Db::transaction(function () use ($bookingId, $roomId) {
            $b = Db::name('bookings')->lock(true)->where('id', $bookingId)->find();
            if (!$b) {
                throw new \RuntimeException('服务单不存在');
            }
            if ($conflict = self::roomConflict($roomId, $b['start_at'], $b['end_at'], $bookingId)) {
                throw new \RuntimeException('房间排期冲突：目标房间已被单号 #' . $conflict['id'] . ' 占用');
            }
            Db::name('bookings')->where('id', $bookingId)->update(['room_id' => $roomId ?: null]);
        });
    }

    /** 加服务项目一行（可指定经手员工） */
    public static function addServiceItem(int $bookingId, int $serviceItemId, int $staffId, int $operatorId, $qty = 1): void
    {
        Db::transaction(function () use ($bookingId, $serviceItemId, $staffId, $qty) {
            $b = Db::name('bookings')->lock(true)->where('id', $bookingId)->find();
            if (!$b) {
                throw new \RuntimeException('服务单不存在');
            }
            if ($b['status'] === 'canceled' || $b['status'] === 'refunded') {
                throw new \RuntimeException('已取消/已退款的服务单不能加项目');
            }
            if ($b['status'] === 'done') {
                throw new \RuntimeException('已结账的服务单不能加项目');
            }
            $svc = Db::name('service_items')->where('id', $serviceItemId)->where('is_active', 1)->find();
            if (!$svc) {
                throw new \RuntimeException('服务项目不存在或已停用');
            }

            $qty    = $qty > 0 ? (float) $qty : 1;
            $amount = (int) round(((int) $svc['price_cents']) * $qty);

            Db::name('booking_items')->insert([
                'booking_id'       => $bookingId,
                'item_type'        => 'service',
                'service_item_id'  => $serviceItemId,
                'product_id'       => null,
                'staff_id'         => $staffId ?: $b['staff_id'],
                'item_name'        => $svc['name'],
                'unit_price_cents' => (int) $svc['price_cents'],
                'qty'              => $qty,
                'amount_cents'     => $amount,
                'refunded_qty'     => 0,
                'note'             => '',
            ]);

            self::recalc($bookingId);
            self::syncEndAt($bookingId);
        });
    }

    /** 加产品一行（同时出库） */
    public static function addProductItem(int $bookingId, int $productId, int $staffId, int $operatorId, $qty = 1): void
    {
        Db::transaction(function () use ($bookingId, $productId, $staffId, $operatorId, $qty) {
            $b = Db::name('bookings')->lock(true)->where('id', $bookingId)->find();
            if (!$b) {
                throw new \RuntimeException('服务单不存在');
            }
            if ($b['status'] === 'canceled' || $b['status'] === 'refunded') {
                throw new \RuntimeException('已取消/已退款的服务单不能加产品');
            }
            if ($b['status'] === 'done') {
                throw new \RuntimeException('已结账的服务单不能加产品');
            }
            $p = Db::name('products')->where('id', $productId)->where('is_active', 1)->find();
            if (!$p) {
                throw new \RuntimeException('产品不存在或已停用');
            }
            $qty = $qty > 0 ? (float) $qty : 1;

            // 先扣库存（不足会抛异常回滚）
            StockService::change($productId, -$qty, 'outbound', [
                'source_type' => 'booking_item',
                'unit_cost_cents' => (int) $p['cost_price_cents'],
                'operator_id' => $operatorId,
                'reason'      => '服务单 #' . $bookingId . ' 使用产品',
            ]);

            Db::name('booking_items')->insert([
                'booking_id'       => $bookingId,
                'item_type'        => 'product',
                'service_item_id'  => null,
                'product_id'       => $productId,
                'staff_id'         => $staffId ?: $b['staff_id'],
                'item_name'        => $p['name'],
                'unit_price_cents' => (int) $p['price_cents'],
                'qty'              => $qty,
                'amount_cents'     => (int) round(((int) $p['price_cents']) * $qty),
                'refunded_qty'     => 0,
                'note'             => '',
            ]);

            self::recalc($bookingId);
        });
    }

    /** 删除一行：产品类自动回库 */
    public static function removeItem(int $itemId, int $operatorId): void
    {
        Db::transaction(function () use ($itemId, $operatorId) {
            $it = Db::name('booking_items')->lock(true)->where('id', $itemId)->find();
            if (!$it) {
                throw new \RuntimeException('明细不存在');
            }
            $b = Db::name('bookings')->where('id', $it['booking_id'])->find();
            if ($b && $b['status'] === 'done') {
                throw new \RuntimeException('已结账的服务单请先退款，不能直接删行');
            }

            if ($it['item_type'] === 'product' && (int) $it['product_id'] > 0) {
                StockService::change((int) $it['product_id'], (float) $it['qty'], 'outbound', [
                    'source_type' => 'booking_item_cancel',
                    'source_id'   => (string) $itemId,
                    'operator_id' => $operatorId,
                    'reason'      => '服务单删行回库',
                ]);
            }

            Db::name('booking_items')->where('id', $itemId)->delete();
            self::recalc((int) $it['booking_id']);
            self::syncEndAt((int) $it['booking_id']);
        });
    }

    /**
     * 手改金额（免审批，但要写日志）
     */
    public static function setItemAmount(int $itemId, int $newAmount, string $reason, int $operatorId): void
    {
        Db::transaction(function () use ($itemId, $newAmount, $reason, $operatorId) {
            $it = Db::name('booking_items')->lock(true)->where('id', $itemId)->find();
            if (!$it) {
                throw new \RuntimeException('明细不存在');
            }
            $old = (int) $it['amount_cents'];
            if ($old === $newAmount) {
                return;
            }
            if ($reason === '') {
                throw new \RuntimeException('修改金额必须填写原因（如：抹零 / 会员折扣 / 老板特批）');
            }

            Db::name('booking_items')->where('id', $itemId)->update(['amount_cents' => $newAmount]);
            Db::name('amount_logs')->insert([
                'entity_type' => 'booking_item',
                'entity_id'   => $itemId,
                'field_name'  => 'amount_cents',
                'old_value'   => $old,
                'new_value'   => $newAmount,
                'operator_id' => $operatorId,
                'reason'      => $reason,
                'created_at'  => crm_now(),
            ]);

            self::recalc((int) $it['booking_id']);
        });
    }

    /**
     * 结账
     *
     * @param array $pay ['balance'=>int,'cash'=>int,'other'=>int]（分）
     */
    public static function checkout(int $bookingId, array $pay, int $operatorId, string $payNote = ''): void
    {
        Db::transaction(function () use ($bookingId, $pay, $operatorId, $payNote) {
            $b = Db::name('bookings')->lock(true)->where('id', $bookingId)->find();
            if (!$b) {
                throw new \RuntimeException('服务单不存在');
            }
            if ($b['status'] === 'done') {
                throw new \RuntimeException('该服务单已结账');
            }
            if ($b['status'] === 'canceled' || $b['status'] === 'refunded') {
                throw new \RuntimeException('已取消/已退款的服务单不能结账');
            }

            $total  = (int) $b['total_amount_cents'];
            $balance = (int) ($pay['balance'] ?? 0);
            $cash    = (int) ($pay['cash'] ?? 0);
            $other   = (int) ($pay['other'] ?? 0);

            if ($balance + $cash + $other !== $total) {
                throw new \RuntimeException(
                    '收付不平：应收 ¥' . crm_money($total) . '，实收 ¥' . crm_money($balance + $cash + $other)
                );
            }

            if ($balance > 0) {
                WalletService::adjust((int) $b['customer_id'], -$balance, 'consume', [
                    'source_type' => 'booking',
                    'source_id'   => (string) $bookingId,
                    'operator_id' => $operatorId,
                    'note'        => '服务单 #' . $bookingId . ' 储值扣款',
                ]);
            }

            Db::name('bookings')->where('id', $bookingId)->update([
                'status'             => 'done',
                'paid_balance_cents' => $balance,
                'paid_cash_cents'    => $cash,
                'paid_other_cents'   => $other,
                'pay_note'           => $payNote,
            ]);
            Db::name('customers')->where('id', $b['customer_id'])
                ->update(['last_visit_at' => crm_now()]);
        });

        // 提成在结账后生成（提成变动独立于结账事务，失败不影响已结账）
        CommissionService::generateForBooking($bookingId, ['operator_id' => $operatorId]);
    }

    /** 取消：产品回库，释放房间排期 */
    public static function cancel(int $bookingId, string $reason, int $operatorId): void
    {
        Db::transaction(function () use ($bookingId, $reason, $operatorId) {
            $b = Db::name('bookings')->lock(true)->where('id', $bookingId)->find();
            if (!$b) {
                throw new \RuntimeException('服务单不存在');
            }
            if ($b['status'] === 'done') {
                throw new \RuntimeException('已结账的服务单请走退款，不能直接取消');
            }
            if ($b['status'] === 'canceled') {
                return;
            }

            foreach (Db::name('booking_items')->where('booking_id', $bookingId)->select()->toArray() as $it) {
                if ($it['item_type'] === 'product' && (int) $it['product_id'] > 0) {
                    StockService::change((int) $it['product_id'], (float) $it['qty'], 'outbound', [
                        'source_type' => 'booking_cancel',
                        'source_id'   => (string) $bookingId,
                        'operator_id' => $operatorId,
                        'reason'      => '取消服务单回库',
                    ]);
                }
            }

            Db::name('bookings')->where('id', $bookingId)->update([
                'status' => 'canceled',
                'note'   => trim($b['note'] . ' [取消原因] ' . $reason),
            ]);
        });
    }

    /** 重算合计 */
    public static function recalc(int $bookingId): void
    {
        $sum = (int) Db::name('booking_items')->where('booking_id', $bookingId)->sum('amount_cents');
        Db::name('bookings')->where('id', $bookingId)->update(['total_amount_cents' => $sum]);
    }

    /** 结束时间 = 开始时间 + 所有服务项目时长合计（不足则按 60 分钟） */
    public static function syncEndAt(int $bookingId): void
    {
        $b = Db::name('bookings')->where('id', $bookingId)->find();
        if (!$b) {
            return;
        }
        // 自己取行来算，避免 sum 里写表达式（迁移 MySQL 时方言差异）
        $rows = Db::name('booking_items')->alias('bi')
            ->field('bi.qty, si.duration_min')
            ->join('service_items si', 'si.id = bi.service_item_id')
            ->where('bi.booking_id', $bookingId)
            ->select()->toArray();

        $minutes = 0;
        foreach ($rows as $r) {
            $minutes += (int) round(((float) $r['qty']) * ((int) $r['duration_min']));
        }
        $minutes = $minutes > 0 ? $minutes : 60;

        Db::name('bookings')->where('id', $bookingId)->update([
            'end_at' => date('Y-m-d H:i:s', strtotime($b['start_at']) + $minutes * 60),
        ]);
    }
}
