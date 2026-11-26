<?php

namespace app\controller;

use app\BaseController;
use think\facade\Db;
use think\facade\Session;

/**
 * 登录 / 退出
 */
class AuthController extends BaseController
{
    /** 登录页 */
    public function index()
    {
        if (Session::has('user_id')) {
            return redirect('/');
        }
        return view('auth/login', ['demo' => $this->demoAccount()]);
    }

    /** 登录提交 */
    public function login()
    {
        $username = trim((string) $this->request->post('username'));
        $password = (string) $this->request->post('password');

        if ($username === '' || $password === '') {
            return $this->failLogin('请输入用户名和密码');
        }

        $user = Db::name('users')->where('username', $username)->find();
        if (!$user || !$user['is_active']) {
            return $this->failLogin('账号不存在或已停用');
        }
        if (!password_verify($password, $user['password_hash'])) {
            return $this->failLogin('密码错误');
        }

        $staff = $user['staff_id'] ? Db::name('staff')->where('id', $user['staff_id'])->find() : null;
        $role  = null;
        $perms = [];
        if ($staff && $staff['role_type_id']) {
            $role = Db::name('role_types')->where('id', $staff['role_type_id'])->find();
        }
        if ($role) {
            $perms = json_decode((string) $role['permissions'], true) ?: [];
        }

        Session::set('user_id', $user['id']);
        Session::set('user', [
            'id'       => $user['id'],
            'username' => $user['username'],
            'name'     => $staff['name'] ?? $user['username'],
            'staff_id' => $user['staff_id'],
            'role'     => $role['name'] ?? '未分配角色',
            'perms'    => $perms,
        ]);

        return redirect('/')->code(302);
    }

    /** 退出 */
    public function logout()
    {
        Session::clear();
        return redirect('/login');
    }

    private function failLogin(string $msg)
    {
        return view('auth/login', [
            'error'    => $msg,
            'username' => $this->request->post('username'),
            'demo'     => $this->demoAccount(),
        ]);
    }

    /**
     * 登录页要展示的测试账号。
     * 配置里的密码必须和库中真实 hash 对得上才展示，避免改密后页面挂着过期密码误导人。
     */
    private function demoAccount(): array
    {
        $cfg = (array) config('crm.demo_account');
        if (empty($cfg['enabled']) || empty($cfg['username']) || empty($cfg['password'])) {
            return [];
        }
        $user = Db::name('users')->where('username', $cfg['username'])->find();
        if (!$user || !$user['is_active']) {
            return [];
        }
        if (!password_verify((string) $cfg['password'], (string) $user['password_hash'])) {
            return [];
        }
        return $cfg;
    }
}
