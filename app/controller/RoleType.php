<?php

namespace app\controller;

use app\BaseController;
use think\facade\Db;

/**
 * 员工类型（角色权限）管理
 */
class RoleType extends BaseController
{
    /** 权限点字典 */
    private function permissionDict(): array
    {
        return config('crm.permissions', []);
    }

    public function index($id = null)
    {
        $this->requirePermission('role.view');

        $roles = Db::name('role_types')->order('id')->select()->toArray();
        foreach ($roles as $i => $r) {
            $roles[$i]['permission_list'] = json_decode((string) $r['permissions'], true) ?: [];
        }

        $current = null;
        if ($id) {
            $current = Db::name('role_types')->where('id', (int) $id)->find();
            if ($current) {
                $current['permission_list'] = json_decode((string) $current['permissions'], true) ?: [];
            }
        } else {
            $current = $roles[0] ?? null;
        }

        return view('role/index', [
            'pageTitle' => '角色权限',
            'roles'     => $roles,
            'current'   => $current,
            'dict'      => $this->permissionDict(),
        ]);
    }

    public function save()
    {
        $this->requirePermission('role.edit');

        $name = trim((string) $this->request->post('name'));
        if ($name === '') {
            crm_flash('角色名称必填', 'danger');
            return redirect('/role');
        }
        $perms = (array) $this->request->post('perms', []);

        Db::name('role_types')->insert([
            'name'        => $name,
            'permissions' => json_encode(array_values($perms), JSON_UNESCAPED_UNICODE),
            'is_system'   => 0,
        ]);
        crm_flash('角色已新增');
        return redirect('/role');
    }

    public function update($id)
    {
        $this->requirePermission('role.edit');
        $id = (int) $id;
        $role = Db::name('role_types')->where('id', $id)->find();
        if (!$role) {
            crm_flash('角色不存在', 'danger');
            return redirect('/role');
        }

        $name  = trim((string) $this->request->post('name'));
        $perms = (array) $this->request->post('perms', []);
        if ($name === '') {
            crm_flash('角色名称必填', 'danger');
            return redirect('/role/' . $id);
        }

        Db::name('role_types')->where('id', $id)->update([
            'name'        => $name,
            'permissions' => json_encode(array_values($perms), JSON_UNESCAPED_UNICODE),
        ]);

        // 权限变更 → 在线用户下次请求自动失效（提示重新登录）
        crm_flash('角色权限已保存；已登录用户需重新登录生效');
        return redirect('/role/' . $id);
    }

    public function delete($id)
    {
        $this->requirePermission('role.edit');
        $id   = (int) $id;
        $role = Db::name('role_types')->where('id', $id)->find();
        if (!$role) {
            crm_flash('角色不存在', 'danger');
            return redirect('/role');
        }
        if ($role['is_system']) {
            crm_flash('内置角色不可删除', 'danger');
            return redirect('/role');
        }

        $used = Db::name('staff')->where('role_type_id', $id)->count();
        if ($used > 0) {
            crm_flash('该角色下还有 ' . $used . ' 名员工，不能删除', 'danger');
            return redirect('/role');
        }

        Db::name('role_types')->where('id', $id)->delete();
        crm_flash('角色已删除');
        return redirect('/role');
    }
}
