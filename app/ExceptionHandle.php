<?php

namespace app;

use think\db\exception\DataNotFoundException;
use think\db\exception\ModelNotFoundException;
use think\exception\Handle;
use think\exception\HttpException;
use think\exception\HttpResponseException;
use think\exception\ValidateException;
use think\Response;
use Throwable;

/**
 * 应用异常处理：校验失败回退并提示，其余走框架异常页
 */
class ExceptionHandle extends Handle
{
    protected $ignoreReport = [
        HttpException::class,
        HttpResponseException::class,
        ModelNotFoundException::class,
        DataNotFoundException::class,
        ValidateException::class,
    ];

    public function render($request, Throwable $e): Response
    {
        if ($e instanceof ValidateException) {
            crm_flash($e->getError(), 'danger');
            return redirect($request->header('referer') ?: '/')->code(302);
        }

        return parent::render($request, $e);
    }
}
