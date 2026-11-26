<?php
// +----------------------------------------------------------------------
// | 公共函数（框架自动加载）
// +----------------------------------------------------------------------

use think\facade\Session;

if (!function_exists('crm_now')) {
    /** 当前时间字符串 */
    function crm_now(): string
    {
        return date('Y-m-d H:i:s');
    }
}

if (!function_exists('crm_money')) {
    /**
     * 金额展示：分 → 元字符串
     * 约定：DB 里所有 *_cents 字段单位是「分」
     */
    function crm_money($cents): string
    {
        return number_format(((int) $cents) / 100, 2, '.', ',');
    }
}

if (!function_exists('crm_yuan')) {
    /** 分 → 元（不带千分位，用于 input value） */
    function crm_yuan($cents): string
    {
        return sprintf('%.2f', ((int) $cents) / 100);
    }
}

if (!function_exists('crm_cents')) {
    /**
     * 用户输入（元） → 分
     * 例：'15.9' → 1590
     */
    function crm_cents($yuan): int
    {
        $yuan = trim((string) $yuan);
        if ($yuan === '') {
            return 0;
        }
        // 纯字符串运算，避免浮点误差
        if (!preg_match('/^-?\d+(\.\d{1,2})?$/', $yuan)) {
            throw new \InvalidArgumentException('金额格式不正确：' . $yuan);
        }
        $neg   = str_starts_with($yuan, '-');
        $yuan  = ltrim($yuan, '-');
        [$int, $dec] = array_pad(explode('.', $yuan, 2), 2, '');
        $cents = ((int) $int) * 100 + (int) str_pad($dec, 2, '0');
        return $neg ? -$cents : $cents;
    }
}

if (!function_exists('crm_flash')) {
    /** 一次性提示消息 */
    function crm_flash(?string $msg = null, ?string $type = null): ?array
    {
        if ($msg !== null) {
            Session::set('flash', ['msg' => $msg, 'type' => $type ?: 'success']);
            return null;
        }
        $f = Session::get('flash');
        if ($f) {
            Session::delete('flash');
        }
        return $f;
    }
}

if (!function_exists('crm_escape')) {
    /** HTML 转义 */
    function crm_escape(?string $s): string
    {
        return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
    }
}
