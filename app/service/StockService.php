<?php

namespace app\service;

use think\facade\Db;

/**
 * 库存服务
 * 纪律：货以 stock_records 为权威台账，products.stock_qty 只是快照，两者同步更新
 */
class StockService
{
    /** 变更类型：初始录入 init / 入库 inbound / 出库 outbound / 盘点调整 adjust */
    public const TYPES = ['init', 'inbound', 'outbound', 'adjust'];

    /**
     * 变更库存并记台账
     *
     * @param int    $productId  产品ID
     * @param float  $qtyChange  变化量（正加负减）
     * @param string $changeType 变更类型
     * @param array  $ctx        ['source_type'=>..,'source_id'=>..,'unit_cost_cents'=>..,'operator_id'=>..,'reason'=>..]
     */
    public static function change(int $productId, float $qtyChange, string $changeType, array $ctx = []): void
    {
        if (!in_array($changeType, self::TYPES, true)) {
            throw new \InvalidArgumentException('未知库存变更类型：' . $changeType);
        }

        Db::transaction(function () use ($productId, $qtyChange, $changeType, $ctx) {
            $product = Db::name('products')->lock(true)->where('id', $productId)->find();
            if (!$product) {
                throw new \RuntimeException('产品不存在');
            }

            $after = (float) $product['stock_qty'] + $qtyChange;
            if ($after < 0) {
                throw new \RuntimeException('库存不足：' . $product['name'] . '，当前 ' . $product['stock_qty']);
            }

            Db::name('products')->where('id', $productId)->update(['stock_qty' => $after]);
            Db::name('stock_records')->insert([
                'product_id'      => $productId,
                'change_type'     => $changeType,
                'qty_change'      => $qtyChange,
                'stock_after'     => $after,
                'source_type'     => $ctx['source_type'] ?? 'manual',
                'source_id'       => (string) ($ctx['source_id'] ?? ''),
                'unit_cost_cents' => $ctx['unit_cost_cents'] ?? null,
                'operator_id'     => $ctx['operator_id'] ?? null,
                'reason'          => $ctx['reason'] ?? '',
                'created_at'      => crm_now(),
            ]);
        });
    }
}
