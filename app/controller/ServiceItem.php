<?php

namespace app\controller;

use app\BaseController;
use think\facade\Db;

/**
 * 服务项目价目表
 */
class ServiceItem extends BaseController
{
    public function index()
    {
        $this->requirePermission('service_item.view');

        $kw = trim((string) $this->request->get('kw'));
        $query = Db::name('service_items');
        if ($kw !== '') {
            $query->whereLike('name|category', '%' . $kw . '%');
        }
        $list = $query->order('id', 'desc')->select()->toArray();

        return view('service_item/index', ['pageTitle' => '服务项目', 'list' => $list, 'kw' => $kw]);
    }

    public function create()
    {
        $this->requirePermission('service_item.edit');
        return view('service_item/form', ['pageTitle' => '新增服务项目', 'item' => null]);
    }

    public function edit($id)
    {
        $this->requirePermission('service_item.edit');
        $item = Db::name('service_items')->where('id', (int) $id)->find();
        if (!$item) {
            crm_flash('项目不存在', 'danger');
            return redirect('/service-item');
        }
        return view('service_item/form', ['pageTitle' => '编辑服务项目', 'item' => $item]);
    }

    public function save()
    {
        $this->requirePermission('service_item.edit');
        $name = trim((string) $this->request->post('name'));
        if ($name === '') {
            crm_flash('项目名称必填', 'danger');
            return redirect('/service-item/create');
        }

        Db::name('service_items')->insert([
            'name'         => $name,
            'category'     => trim((string) $this->request->post('category')),
            'duration_min' => (int) $this->request->post('duration_min', 0),
            'price_cents'  => crm_cents($this->request->post('price')),
            'is_active'    => (int) $this->request->post('is_active', 1),
        ]);
        crm_flash('服务项目已新增');
        return redirect('/service-item');
    }

    public function update($id)
    {
        $this->requirePermission('service_item.edit');
        $id   = (int) $id;
        $name = trim((string) $this->request->post('name'));
        if ($name === '') {
            crm_flash('项目名称必填', 'danger');
            return redirect('/service-item/edit/' . $id);
        }

        $old = Db::name('service_items')->where('id', $id)->find();
        $newPrice = crm_cents($this->request->post('price'));

        // 价目调整记日志（金额手改留痕规则）
        if ($old && (int) $old['price_cents'] !== $newPrice) {
            Db::name('amount_logs')->insert([
                'entity_type' => 'service_item',
                'entity_id'   => $id,
                'field_name'  => 'price_cents',
                'old_value'   => (int) $old['price_cents'],
                'new_value'   => $newPrice,
                'operator_id' => $this->operatorId(),
                'reason'      => '价目调整',
                'created_at'  => crm_now(),
            ]);
        }

        Db::name('service_items')->where('id', $id)->update([
            'name'         => $name,
            'category'     => trim((string) $this->request->post('category')),
            'duration_min' => (int) $this->request->post('duration_min', 0),
            'price_cents'  => $newPrice,
            'is_active'    => (int) $this->request->post('is_active', 1),
        ]);
        crm_flash('服务项目已更新（改价已记日志）');
        return redirect('/service-item');
    }

    public function delete($id)
    {
        $this->requirePermission('service_item.edit');
        $id   = (int) $id;
        $used = Db::name('booking_items')->where('service_item_id', $id)->count();
        if ($used > 0) {
            Db::name('service_items')->where('id', $id)->update(['is_active' => 0]);
            crm_flash('该项目已有服务记录，已停用而非删除');
            return redirect('/service-item');
        }
        Db::name('service_items')->where('id', $id)->delete();
        crm_flash('服务项目已删除');
        return redirect('/service-item');
    }
}
