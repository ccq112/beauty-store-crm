<?php

namespace app\controller;

use app\BaseController;
use think\facade\Db;

/**
 * 房间管理
 */
class Room extends BaseController
{
    public function index()
    {
        $this->requirePermission('room.view');

        $typeId = (int) $this->request->get('type_id');
        $query  = Db::name('rooms')->alias('r')
            ->field('r.*, rt.name as type_name')
            ->leftJoin('room_types rt', 'rt.id = r.room_type_id');
        if ($typeId) {
            $query->where('r.room_type_id', $typeId);
        }
        $list  = $query->order('r.id')->select()->toArray();
        $types = Db::name('room_types')->order('id')->select()->toArray();

        return view('room/index', [
            'pageTitle'  => '房间管理',
            'list'       => $list,
            'types'      => $types,
            'typeId'     => $typeId,
            'statusMap'  => ['available' => '可用', 'occupied' => '占用', 'cleaning' => '打扫', 'disabled' => '停用'],
        ]);
    }

    public function create()
    {
        $this->requirePermission('room.edit');
        return view('room/form', [
            'pageTitle' => '新增房间',
            'item'      => null,
            'types'     => Db::name('room_types')->where('is_active', 1)->order('id')->select()->toArray(),
        ]);
    }

    public function edit($id)
    {
        $this->requirePermission('room.edit');
        $item = Db::name('rooms')->where('id', (int) $id)->find();
        if (!$item) {
            crm_flash('房间不存在', 'danger');
            return redirect('/room');
        }
        return view('room/form', [
            'pageTitle' => '编辑房间',
            'item'      => $item,
            'types'     => Db::name('room_types')->order('id')->select()->toArray(),
        ]);
    }

    public function save()
    {
        $this->requirePermission('room.edit');

        $name = trim((string) $this->request->post('name'));
        if ($name === '') {
            crm_flash('房间名称必填', 'danger');
            return redirect('/room/create');
        }

        Db::name('rooms')->insert([
            'name'         => $name,
            'room_type_id' => (int) $this->request->post('room_type_id') ?: null,
            'capacity'     => (int) $this->request->post('capacity', 1),
            'status'       => (string) $this->request->post('status', 'available'),
            'note'         => trim((string) $this->request->post('note')),
        ]);
        crm_flash('房间已新增');
        return redirect('/room');
    }

    public function update($id)
    {
        $this->requirePermission('room.edit');
        $id   = (int) $id;
        $name = trim((string) $this->request->post('name'));
        if ($name === '') {
            crm_flash('房间名称必填', 'danger');
            return redirect('/room/edit/' . $id);
        }

        Db::name('rooms')->where('id', $id)->update([
            'name'         => $name,
            'room_type_id' => (int) $this->request->post('room_type_id') ?: null,
            'capacity'     => (int) $this->request->post('capacity', 1),
            'status'       => (string) $this->request->post('status', 'available'),
            'note'         => trim((string) $this->request->post('note')),
        ]);
        crm_flash('房间已更新');
        return redirect('/room');
    }

    public function delete($id)
    {
        $this->requirePermission('room.edit');
        $id   = (int) $id;
        $used = Db::name('bookings')->where('room_id', $id)->count();
        if ($used > 0) {
            Db::name('rooms')->where('id', $id)->update(['status' => 'disabled']);
            crm_flash('该房间有预约记录，已改为「停用」而非删除');
            return redirect('/room');
        }
        Db::name('rooms')->where('id', $id)->delete();
        crm_flash('房间已删除');
        return redirect('/room');
    }
}
