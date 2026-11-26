<?php

namespace app\controller;

use app\BaseController;
use app\service\StockService;
use think\facade\Db;

/**
 * 产品档案
 */
class Product extends BaseController
{
    public function index()
    {
        $this->requirePermission('product.view');

        $kw = trim((string) $this->request->get('kw'));
        $query = Db::name('products');
        if ($kw !== '') {
            $query->whereLike('name|category', '%' . $kw . '%');
        }
        $list = $query->order('id', 'desc')->select()->toArray();

        return view('product/index', ['pageTitle' => '产品档案', 'list' => $list, 'kw' => $kw]);
    }

    public function create()
    {
        $this->requirePermission('product.edit');
        return view('product/form', ['pageTitle' => '新增产品', 'item' => null]);
    }

    public function edit($id)
    {
        $this->requirePermission('product.edit');
        $item = Db::name('products')->where('id', (int) $id)->find();
        if (!$item) {
            crm_flash('产品不存在', 'danger');
            return redirect('/product');
        }
        return view('product/form', ['pageTitle' => '编辑产品', 'item' => $item]);
    }

    public function save()
    {
        $this->requirePermission('product.edit');
        $name = trim((string) $this->request->post('name'));
        if ($name === '') {
            crm_flash('产品名称必填', 'danger');
            return redirect('/product/create');
        }

        $initStock = (float) $this->request->post('stock_qty', 0);
        $productId = Db::name('products')->insertGetId([
            'name'            => $name,
            'category'        => trim((string) $this->request->post('category')),
            'spec'            => trim((string) $this->request->post('spec')),
            'price_cents'     => crm_cents($this->request->post('price')),
            'cost_price_cents'=> crm_cents($this->request->post('cost_price')),
            'stock_qty'       => 0,
            'stock_alert_qty' => (float) $this->request->post('stock_alert_qty', 0),
            'is_active'       => (int) $this->request->post('is_active', 1),
        ]);

        // 初始库存走台账（规划：录入产品时添加库存）
        if ($initStock > 0) {
            StockService::change($productId, $initStock, 'init', [
                'source_type'     => 'product_create',
                'source_id'       => (string) $productId,
                'unit_cost_cents' => crm_cents($this->request->post('cost_price')),
                'operator_id'     => $this->operatorId(),
                'reason'          => '产品录入初始库存',
            ]);
        }

        crm_flash('产品已新增' . ($initStock > 0 ? '，初始库存 ' . $initStock . ' 已入账' : ''));
        return redirect('/product');
    }

    public function update($id)
    {
        $this->requirePermission('product.edit');
        $id   = (int) $id;
        $name = trim((string) $this->request->post('name'));
        if ($name === '') {
            crm_flash('产品名称必填', 'danger');
            return redirect('/product/edit/' . $id);
        }

        $old = Db::name('products')->where('id', $id)->find();
        $newPrice = crm_cents($this->request->post('price'));
        if ($old && (int) $old['price_cents'] !== $newPrice) {
            Db::name('amount_logs')->insert([
                'entity_type' => 'product',
                'entity_id'   => $id,
                'field_name'  => 'price_cents',
                'old_value'   => (int) $old['price_cents'],
                'new_value'   => $newPrice,
                'operator_id' => $this->operatorId(),
                'reason'      => '产品调价',
                'created_at'  => crm_now(),
            ]);
        }

        Db::name('products')->where('id', $id)->update([
            'name'            => $name,
            'category'        => trim((string) $this->request->post('category')),
            'spec'            => trim((string) $this->request->post('spec')),
            'price_cents'     => $newPrice,
            'cost_price_cents'=> crm_cents($this->request->post('cost_price')),
            'stock_alert_qty' => (float) $this->request->post('stock_alert_qty', 0),
            'is_active'       => (int) $this->request->post('is_active', 1),
        ]);

        crm_flash('产品已更新（库存请走「库存台账」入/出库，不在此直接改）');
        return redirect('/product');
    }

    public function delete($id)
    {
        $this->requirePermission('product.edit');
        $id   = (int) $id;
        $used = Db::name('booking_items')->where('product_id', $id)->count()
            + Db::name('stock_records')->where('product_id', $id)
                ->where('change_type', '<>', 'init')->count();
        if ($used > 0) {
            Db::name('products')->where('id', $id)->update(['is_active' => 0]);
            crm_flash('该产品已有出入库或销售记录，已停用而非删除');
            return redirect('/product');
        }
        Db::name('stock_records')->where('product_id', $id)->delete();
        Db::name('products')->where('id', $id)->delete();
        crm_flash('产品已删除');
        return redirect('/product');
    }
}
