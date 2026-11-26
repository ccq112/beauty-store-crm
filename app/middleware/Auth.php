<?php

namespace app\middleware;

use Closure;
use think\Request;
use think\facade\Session;

/**
 * 后台登录校验中间件
 * 未登录 → 跳登录页
 */
class Auth
{
    public function handle(Request $request, Closure $next)
    {
        if (!Session::has('user_id')) {
            return redirect('/login');
        }
        return $next($request);
    }
}
