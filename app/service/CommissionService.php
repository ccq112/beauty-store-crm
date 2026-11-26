<?php

namespace app\service;

use think\facade\Db;

/**
 * 提成服务
 *
 * 纪律：
 *  1. 规则不写死在代码里，全部读 commission_rules（后台可配）
 *  2. 命中规则时把「规则内容 + 比例」快照进 commissions.rule_snapshot，以后改规则不影响历史数字
 *  3. 提成金额四舍五入到「分」，用整数运算
 *  4. 退款时用 is_reversal=1 的负向记录冲回，不删原记录
 *  5. 每条提成都带 booking_id，退款冲回才能捞全（项目提成 + 顾问提成）
 *  6. rate 存「分数」：15% 存 0.15，提成 = round(基数 × rate)
 */
class CommissionService
{
    /** scope：服务 service / 产品 product / 顾问(名下客户销售额) advisor */
    public const SCOPES = ['service', 'product', 'advisor'];

    /**
     * 为服务单生成提成
     *
     * @param int   $bookingId
     * @param array $ctx ['operator_id'=>int,'period'=>string]
     * @return int 生成的提成条数
     */
    public static function generateForBooking(int $bookingId, array $ctx = []): int
    {
        $operatorId = $ctx['operator_id'] ?? null;

        return Db::transaction(function () use ($bookingId, $operatorId, $ctx) {
            $booking = Db::name('bookings')->lock(true)->where('id', $bookingId)->find();
            if (!$booking) {
                throw new \RuntimeException('服务单不存在');
            }

            // 幂等：同一服务单不重复生成正向提成
            $exists = Db::name('commissions')->where('booking_id', $bookingId)
                ->where('is_reversal', 0)->count();
            if ($exists > 0) {
                return 0;
            }

            $period   = $ctx['period'] ?? date('Y-m', strtotime($booking['start_at']));
            $items    = Db::name('booking_items')->where('booking_id', $bookingId)->select()->toArray();
            $allRules = Db::name('commission_rules')->where('is_active', 1)->select()->toArray();
            $count    = 0;

            foreach ($items as $it) {
                $scope = $it['item_type'] === 'product' ? 'product' : 'service';
                $staff = (int) ($it['staff_id'] ?: $booking['staff_id']);
                if ($staff <= 0) {
                    continue;
                }

                $category = $it['item_type'] === 'product'
                    ? (string) Db::name('products')->where('id', $it['product_id'])->value('category')
                    : (string) Db::name('service_items')->where('id', $it['service_item_id'])->value('category');

                $rule = self::matchRule($allRules, $scope, $staff, [
                    'service_item_id' => (int) ($it['service_item_id'] ?? 0),
                    'category'        => $category,
                ]);
                if (!$rule) {
                    continue;
                }

                $base = (int) $it['amount_cents'];
                self::insertCommission([
                    'booking_id'        => $bookingId,
                    'booking_item_id'   => (int) $it['id'],
                    'staff_id'          => $staff,
                    'base_amount_cents' => $base,
                    'rate'              => (float) $rule['rate'],
                    'amount_cents'      => (int) round($base * (float) $rule['rate']),
                    'rule_snapshot'     => json_encode($rule, JSON_UNESCAPED_UNICODE),
                    'period'            => $period,
                ]);
                $count++;
            }

            // 顾问提成：按名下客户（customers.advisor_staff_id）的服务单实收金额
            $advisorId = (int) Db::name('customers')->where('id', $booking['customer_id'])->value('advisor_staff_id');
            $total     = (int) $booking['total_amount_cents'];
            if ($advisorId > 0 && $total > 0) {
                $rule = self::matchRule($allRules, 'advisor', $advisorId, []);
                if ($rule) {
                    self::insertCommission([
                        'booking_id'        => $bookingId,
                        'booking_item_id'   => 0,
                        'staff_id'          => $advisorId,
                        'base_amount_cents' => $total,
                        'rate'              => (float) $rule['rate'],
                        'amount_cents'      => (int) round($total * (float) $rule['rate']),
                        'rule_snapshot'     => json_encode($rule, JSON_UNESCAPED_UNICODE),
                        'period'            => $period,
                    ]);
                    $count++;
                }
            }

            return $count;
        });
    }

    /**
     * 退款冲回：对服务单已生成的正向提成，新增等额负向记录
     *
     * @return int 冲回条数
     */
    public static function revertForBooking(int $bookingId, array $ctx = []): int
    {
        $period = $ctx['period'] ?? date('Y-m');

        return Db::transaction(function () use ($bookingId, $period) {
            $rows = Db::name('commissions')
                ->where('booking_id', $bookingId)
                ->where('is_reversal', 0)
                ->select()->toArray();
            $count = 0;

            foreach ($rows as $r) {
                Db::name('commissions')->insert([
                    'booking_id'        => $bookingId,
                    'booking_item_id'   => (int) $r['booking_item_id'],
                    'staff_id'          => (int) $r['staff_id'],
                    'base_amount_cents' => -((int) $r['base_amount_cents']),
                    'rate'              => $r['rate'],
                    'amount_cents'      => -((int) $r['amount_cents']),
                    'rule_snapshot'     => $r['rule_snapshot'],
                    'status'            => 'reversed',
                    'is_reversal'       => 1,
                    'period'            => $period,
                    'created_at'        => crm_now(),
                ]);
                Db::name('commissions')->where('id', $r['id'])->update(['status' => 'reversed']);
                $count++;
            }

            return $count;
        });
    }

    /**
     * 规则匹配：priority 降序 → specificity 降序
     * specificity：员工+项目 > 员工+分类 > 项目 > 分类 > 角色 > 全局
     */
    public static function matchRule(array $rules, string $scope, int $staffId, array $ctx = []): ?array
    {
        $staff  = Db::name('staff')->where('id', $staffId)->find();
        $roleId = (int) ($staff['role_type_id'] ?? 0);

        $candidates = array_values(array_filter($rules, function ($r) use ($scope, $staffId, $roleId, $ctx) {
            if (($r['scope'] ?? '') !== $scope) {
                return false;
            }
            if (!empty($r['staff_id']) && (int) $r['staff_id'] !== $staffId) {
                return false;
            }
            if (!empty($r['role_type_id']) && (int) $r['role_type_id'] !== $roleId) {
                return false;
            }
            if (!empty($r['service_item_id']) && (int) $r['service_item_id'] !== (int) ($ctx['service_item_id'] ?? 0)) {
                return false;
            }
            if (!empty($r['category']) && $r['category'] !== (string) ($ctx['category'] ?? '')) {
                return false;
            }
            return true;
        }));

        if (empty($candidates)) {
            return null;
        }

        usort($candidates, function ($a, $b) {
            $p = (int) ($b['priority'] ?? 0) <=> (int) ($a['priority'] ?? 0);
            if ($p !== 0) {
                return $p;
            }
            return self::specificity($b) <=> self::specificity($a);
        });

        return $candidates[0];
    }

    private static function specificity(array $r): int
    {
        $s = 0;
        if (!empty($r['staff_id'])) {
            $s += 8;
        }
        if (!empty($r['service_item_id'])) {
            $s += 4;
        }
        if (!empty($r['category'])) {
            $s += 2;
        }
        if (!empty($r['role_type_id'])) {
            $s += 1;
        }
        return $s;
    }

    private static function insertCommission(array $data): void
    {
        Db::name('commissions')->insert([
            'booking_id'        => $data['booking_id'],
            'booking_item_id'   => $data['booking_item_id'],
            'staff_id'          => $data['staff_id'],
            'base_amount_cents' => $data['base_amount_cents'],
            'rate'              => $data['rate'],
            'amount_cents'      => $data['amount_cents'],
            'rule_snapshot'     => $data['rule_snapshot'],
            'status'            => 'pending',
            'is_reversal'       => 0,
            'period'            => $data['period'],
            'created_at'        => crm_now(),
        ]);
    }
}
