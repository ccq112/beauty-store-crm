<?php

namespace app\service;

use think\facade\Db;

/**
 * 钱包服务（会员储值）
 *
 * 纪律（钱账）：
 *  1. wallet_transactions 是权威账本，customers.balance_cents 只是快照，两者必须在同一事务里同步
 *  2. 每笔流水都带变动后余额 balance_after_cents，可逐笔核实
 *  3. 所有金额单位是「分」（整数），不用浮点 — 为将来迁 MySQL 做准备
 */
class WalletService
{
    /** 流水类型：充值 recharge / 赠送 gift / 消费 consume / 退款 refund / 调整 adjust */
    public const TYPES = ['recharge', 'gift', 'consume', 'refund', 'adjust'];

    /**
     * 记一笔钱包流水并同步余额
     *
     * @param int    $customerId
     * @param int    $amountCents 正数=增加余额，负数=扣减余额
     * @param string $type
     * @param array  $ctx         ['source_type','source_id','operator_id','note']
     * @return int 变动后余额（分）
     */
    public static function adjust(int $customerId, int $amountCents, string $type, array $ctx = []): int
    {
        if (!in_array($type, self::TYPES, true)) {
            throw new \InvalidArgumentException('未知流水类型：' . $type);
        }
        if ($amountCents === 0) {
            throw new \InvalidArgumentException('流水金额不能为 0');
        }

        return Db::transaction(function () use ($customerId, $amountCents, $type, $ctx) {
            $customer = Db::name('customers')->lock(true)->where('id', $customerId)->find();
            if (!$customer) {
                throw new \RuntimeException('客户不存在');
            }

            $after = (int) $customer['balance_cents'] + $amountCents;
            if ($after < 0) {
                throw new \RuntimeException(
                    '储值余额不足：当前 ¥' . crm_money($customer['balance_cents']) . '，本次扣减 ¥' . crm_money(-$amountCents)
                );
            }

            Db::name('customers')->where('id', $customerId)->update(['balance_cents' => $after]);
            Db::name('wallet_transactions')->insert([
                'customer_id'         => $customerId,
                'type'                => $type,
                'amount_cents'        => $amountCents,
                'balance_after_cents' => $after,
                'source_type'         => $ctx['source_type'] ?? 'manual',
                'source_id'           => (string) ($ctx['source_id'] ?? ''),
                'operator_id'         => $ctx['operator_id'] ?? null,
                'note'                => $ctx['note'] ?? '',
                'created_at'          => crm_now(),
            ]);

            return $after;
        });
    }

    /**
     * 按赠送规则算建议赠送金额（规则在后台配，这里不写死）
     *
     * 命中逻辑：实付金额 ≥ min_pay_amount_cents 的档位里，取门槛最高的那一档
     * 赠送 = gift_amount_cents（固定赠）或 实付 × gift_percent（比例赠）
     *
     * @return array ['gift'=>int,'rule'=>array|null,'tips'=>string]
     */
    public static function suggestGift(int $payCents): array
    {
        // 档位就几条，全取出来在 PHP 侧筛选 — 避免 COALESCE/绑定参数之类的方言坑
        $rules = Db::name('recharge_gift_rules')
            ->where('is_active', 1)
            ->select()->toArray();

        $hit = array_values(array_filter($rules, function ($r) use ($payCents) {
            return (int) ($r['min_pay_amount_cents'] ?? 0) <= $payCents;
        }));
        if (empty($hit)) {
            return ['gift' => 0, 'rule' => null, 'tips' => '未匹配到赠送档位'];
        }

        // 门槛最高的那一档优先
        usort($hit, fn($a, $b) => (int) ($b['min_pay_amount_cents'] ?? 0) <=> (int) ($a['min_pay_amount_cents'] ?? 0));
        $rule = $hit[0];
        $gift = $rule['gift_amount_cents'] !== null && (int) $rule['gift_amount_cents'] > 0
            ? (int) $rule['gift_amount_cents']
            : (int) round($payCents * (float) $rule['gift_percent']);

        return [
            'gift' => $gift,
            'rule' => $rule,
            'tips' => ($rule['name'] ? $rule['name'] . '：' : '') . '建议赠送 ¥' . crm_money($gift),
        ];
    }

    /**
     * 充值（实付 + 赠送）
     *
     * @return array ['order_id'=>int,'balance_after'=>int,'gift'=>int]
     */
    public static function recharge(int $customerId, int $payCents, int $giftCents, array $ctx = []): array
    {
        $giftRuleId = $ctx['gift_rule_id'] ?? null;
        $orderId    = 0;
        $balance    = 0;

        Db::transaction(function () use ($customerId, $payCents, $giftCents, &$orderId, &$balance, $ctx, $giftRuleId) {
            if ($payCents <= 0) {
                throw new \RuntimeException('实付金额必须大于 0');
            }

            $orderId = Db::name('recharge_orders')->insertGetId([
                'customer_id'       => $customerId,
                'pay_amount_cents'  => $payCents,
                'gift_amount_cents' => $giftCents,
                'gift_rule_id'      => $giftRuleId,
                'pay_method'        => $ctx['pay_method'] ?? 'cash',
                'staff_id'          => $ctx['staff_id'] ?? null,
                'note'              => $ctx['note'] ?? '',
                'created_at'        => crm_now(),
            ]);

            self::adjust($customerId, $payCents, 'recharge', [
                'source_type' => 'recharge_order',
                'source_id'   => (string) $orderId,
                'operator_id' => $ctx['operator_id'] ?? null,
                'note'        => '充值实付',
            ]);

            if ($giftCents > 0) {
                self::adjust($customerId, $giftCents, 'gift', [
                    'source_type' => 'recharge_order',
                    'source_id'   => (string) $orderId,
                    'operator_id' => $ctx['operator_id'] ?? null,
                    'note'        => '充值赠送',
                ]);
            }

            $balance = (int) Db::name('customers')->where('id', $customerId)->value('balance_cents');
        });

        return ['order_id' => $orderId, 'balance_after' => $balance, 'gift' => $giftCents];
    }
}
