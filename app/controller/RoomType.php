<?php

namespace app\controller;

use app\BaseController;
use think\facade\Db;

/**
 * 房间类型管理（大包 / 中包 / 向阳 …）
 */
class RoomType extends BaseController
{
    public function index()
    {
        $this->requirePermission('room.edit');

        $list = Db::name('room_types')->alias('rt')
            ->field('rt.*, (select count(*) from rooms r where r.room_type_id = rt.id) as room_count')
            ->order('rt.id')->select()->toArray();

        return view('room_type/index', ['pageTitle' => '房间类型', 'list' => $list]);
    }

    public function create()
    {
        $this->requirePermission('room.edit');
        return view('room_type/form', ['pageTitle' => '新增房间类型', 'item' => null]);
    }

    public function edit($id)
    {
        $this->requirePermission('room.edit');
        $item = Db::name('room_types')->where('id', (int) $id)->find();
        if (!$item) {
            crm_flash('类型不存在', 'danger');
            return redirect('/room-type');
        }
        return view('room_type/form', ['pageTitle' => '编辑房间类型', 'item' => $item]);
    }

    public function save()
    {
        $this->requirePermission('room.edit');
        $name = trim((string) $this->request->post('name'));
        if ($name === '') {
            crm_flash('类型名称必填', 'danger');
            return redirect('/room-type/create');
        }
        Db::name('room_types')->insert([
            'name'      => $name,
            'note'      => trim((string) $this->request->post('note')),
            'is_active' => (int) $this->request->post('is_active', 1),
        ]);
        crm_flash('房间类型已新增');
        return redirect('/room-type');
    }

    public function update($id)
    {
        $this->requirePermission('room.edit');
        $id   = (int) $id;
        $name = trim((string) $this->request->post('name'));
        if ($name === '') {
            crm_flash('类型名称必填', 'danger');
            return redirect('/room-type/edit/' . $id);
        }
        Db::name('room_types')->where('id', $id)->update([
            'name'      => $name,
            'note'      => trim((string) $this->request->post('note')),
            'is_active' => (int) $this->request->post('is_active', 1),
        ]);
        crm_flash('房间类型已更新');
        return redirect('/room-type');
    }

    public function delete($id)
    {
        $this->requirePermission('room.edit');
        $id   = (int) $id;
        $used = Db::name('rooms')->where('room_type_id', $id)->count();
        if ($used > 0) {
            crm_flash('该类型下还有 ' . $used . ' 个房间，不能删除', 'danger');
            return redirect('/room-type');
        }
        Db::name('room_types')->where('id', $id)->delete();
        crm_flash('房间类型已删除');
        return redirect('/room-type');
    }
}
