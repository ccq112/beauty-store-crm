<?php

namespace app\controller;

use app\BaseController;
use app\service\StockService;
use think\facade\Db;

/**
 * 库存管理：台账 / 入库 / 盘点调整
 */
class Stock extends BaseController
{
    public function index()
    {
        $this->requirePermission('stock.view');

        $productId = (int) $this->request->get('product_id');
        $type      = trim((string) $this->request->get('type'));

        $query = Db::name('stock_records')->alias('sr')
            ->field('sr.*, p.name as product_name, s.name as operator_name')
            ->leftJoin('products p', 'p.id = sr.product_id')
            ->leftJoin('staff s', 's.id = sr.operator_id');
        if ($productId) {
            $query->where('sr.product_id', $productId);
        }
        if ($type !== '') {
            $query->where('sr.change_type', $type);
        }
        $list = $query->order('sr.id', 'desc')->paginate(['list_rows' => 30, 'query' => request()->get()]);

        return view('stock/index', [
            'pageTitle' => '库存台账',
            'list'      => $list,
            'products'  => Db::name('products')->order('name')->select()->toArray(),
            'productId' => $productId,
            'type'      => $type,
        ]);
    }

    /** 入库 */
    public function inbound($id)
    {
        $this->requirePermission('stock.edit');
        $id  = (int) $id;
        $qty = (float) $this->request->post('qty', 0);
        if ($qty <= 0) {
            crm_flash('入库数量必须大于 0', 'danger');
            return redirect('/stock');
        }

        try {
            StockService::change($id, $qty, 'inbound', [
                'source_type'     => 'stock_inbound',
                'unit_cost_cents' => crm_cents($this->request->post('unit_cost')),
                'operator_id'     => $this->operatorId(),
                'reason'          => trim((string) $this->request->post('reason')) ?: '采购入库',
            ]);
            crm_flash('入库成功');
        } catch (\Throwable $e) {
            crm_flash('入库失败：' . $e->getMessage(), 'danger');
        }
        return redirect('/stock');
    }

    /** 盘点调整：直接校准到指定数量 */
    public function adjust($id)
    {
        $this->requirePermission('stock.edit');
        $id     = (int) $id;
        $target = (float) $this->request->post('target_qty', 0);
        $reason = trim((string) $this->request->post('reason'));

        $product = Db::name('products')->where('id', $id)->find();
        if (!$product) {
            crm_flash('产品不存在', 'danger');
            return redirect('/stock');
        }
        if ($reason === '') {
            crm_flash('盘点调整必须填写差异原因', 'danger');
            return redirect('/stock');
        }

        $diff = $target - (float) $product['stock_qty'];
        if (abs($diff) < 0.000001) {
            crm_flash('数量未变化，无需调整');
            return redirect('/stock');
        }

        try {
            StockService::change($id, $diff, 'adjust', [
                'source_type' => 'stock_adjust',
                'operator_id' => $this->operatorId(),
                'reason'      => '盘点：' . $reason,
            ]);
            crm_flash('盘点调整成功（差异 ' . $diff . '）');
        } catch (\Throwable $e) {
            crm_flash('调整失败：' . $e->getMessage(), 'danger');
        }
        return redirect('/stock');
    }
}
