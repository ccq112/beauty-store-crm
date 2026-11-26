<?php

namespace app\controller;

use app\BaseController;
use think\facade\Db;

/**
 * 员工管理
 */
class Staff extends BaseController
{
    public function index()
    {
        $this->requirePermission('staff.view');

        $kw = trim((string) $this->request->get('kw'));
        $query = Db::name('staff')->alias('s')
            ->field('s.*, rt.name as role_name, u.username, u.is_active as user_active')
            ->leftJoin('role_types rt', 'rt.id = s.role_type_id')
            ->leftJoin('users u', 'u.staff_id = s.id');
        if ($kw !== '') {
            $query->whereLike('s.name|s.phone', '%' . $kw . '%');
        }
        $list = $query->order('s.id', 'desc')->select()->toArray();
        $roles = Db::name('role_types')->order('id')->select()->toArray();

        return view('staff/index', [
            'pageTitle' => '员工管理',
            'list'      => $list,
            'roles'     => $roles,
            'kw'        => $kw,
        ]);
    }

    public function create()
    {
        $this->requirePermission('staff.edit');
        return view('staff/form', [
            'pageTitle' => '新增员工',
            'item'      => null,
            'roles'     => Db::name('role_types')->order('id')->select()->toArray(),
        ]);
    }

    public function edit($id)
    {
        $this->requirePermission('staff.edit');
        $item = Db::name('staff')->where('id', (int) $id)->find();
        if (!$item) {
            return $this->back('员工不存在');
        }
        $account = Db::name('users')->where('staff_id', $item['id'])->find();

        return view('staff/form', [
            'pageTitle' => '编辑员工',
            'item'      => $item,
            'account'   => $account,
            'roles'     => Db::name('role_types')->order('id')->select()->toArray(),
        ]);
    }

    public function save()
    {
        $this->requirePermission('staff.edit');

        $name = trim((string) $this->request->post('name'));
        if ($name === '') {
            return $this->back('姓名必填');
        }

        $staffId = Db::name('staff')->insertGetId([
            'name'         => $name,
            'phone'        => trim((string) $this->request->post('phone')),
            'role_type_id' => (int) $this->request->post('role_type_id') ?: null,
            'status'       => (string) $this->request->post('status', 'active'),
            'hire_date'    => trim((string) $this->request->post('hire_date')) ?: null,
            'note'         => trim((string) $this->request->post('note')),
            'created_at'   => crm_now(),
        ]);

        $this->syncAccount($staffId);

        crm_flash('员工已新增');
        return redirect('/staff');
    }

    public function update($id)
    {
        $this->requirePermission('staff.edit');
        $id   = (int) $id;
        $name = trim((string) $this->request->post('name'));
        if ($name === '') {
            return $this->back('姓名必填');
        }

        $old = Db::name('staff')->where('id', $id)->find();
        if (!$old) {
            return $this->back('员工不存在');
        }

        Db::name('staff')->where('id', $id)->update([
            'name'         => $name,
            'phone'        => trim((string) $this->request->post('phone')),
            'role_type_id' => (int) $this->request->post('role_type_id') ?: null,
            'status'       => (string) $this->request->post('status', 'active'),
            'hire_date'    => trim((string) $this->request->post('hire_date')) ?: null,
            'note'         => trim((string) $this->request->post('note')),
        ]);

        // 离职/休假 → 同步停用账号
        if ($this->request->post('status') !== 'active') {
            Db::name('users')->where('staff_id', $id)->update(['is_active' => 0]);
        }

        $this->syncAccount($id);

        crm_flash('员工已更新');
        return redirect('/staff');
    }

    public function delete($id)
    {
        $this->requirePermission('staff.edit');
        $id = (int) $id;

        // 有服务记录/提成记录的员工不允许删除，改为离职状态
        $used = Db::name('bookings')->where('staff_id', $id)->count()
            + Db::name('booking_items')->where('staff_id', $id)->count()
            + Db::name('commissions')->where('staff_id', $id)->count();
        if ($used > 0) {
            Db::name('staff')->where('id', $id)->update(['status' => 'left']);
            Db::name('users')->where('staff_id', $id)->update(['is_active' => 0]);
            crm_flash('该员工有业务记录，已改为「离职」状态而非删除');
            return redirect('/staff');
        }

        Db::name('users')->where('staff_id', $id)->delete();
        Db::name('staff')->where('id', $id)->delete();
        crm_flash('员工已删除');
        return redirect('/staff');
    }

    /** 同步登录账号（可选） */
    private function syncAccount(int $staffId): void
    {
        $username = trim((string) $this->request->post('account_username'));
        $password = trim((string) $this->request->post('account_password'));
        if ($username === '') {
            return;
        }

        $existsByUsername = Db::name('users')->where('username', $username)
            ->where('staff_id', '<>', $staffId)->find();
        if ($existsByUsername) {
            crm_flash('登录账号「' . $username . '」已被占用，账号未修改', 'danger');
            return;
        }

        $account = Db::name('users')->where('staff_id', $staffId)->find();
        $data = ['username' => $username, 'is_active' => 1];
        if ($password !== '') {
            $data['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
        }

        if ($account) {
            Db::name('users')->where('id', $account['id'])->update($data);
        } else {
            if ($password === '') {
                crm_flash('新建登录账号必须填密码', 'danger');
                return;
            }
            $data['staff_id']   = $staffId;
            $data['created_at'] = crm_now();
            Db::name('users')->insert($data);
        }
    }

    private function back(string $msg)
    {
        crm_flash($msg, 'danger');
        return redirect($this->request->header('referer') ?: '/staff');
    }
}
