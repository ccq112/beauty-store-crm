<?php
// +----------------------------------------------------------------------
// | 路由定义
// +----------------------------------------------------------------------

use think\facade\Route;

// ===== 登录 / 退出 =====
Route::get('login', 'AuthController/index');
Route::post('login', 'AuthController/login');
Route::get('logout', 'AuthController/logout');

    // ===== 登录后可访问 =====
    Route::group(function () {
        Route::get('/', 'Dashboard/index');

    // 经营报表
    Route::group('report', function () {
        Route::get('', 'Report/index');
    });

        // 客户档案
        Route::group('customer', function () {
            Route::get('', 'Customer/index');
            Route::get('create', 'Customer/create');
            Route::post('save', 'Customer/save');
            Route::get('edit/<id>', 'Customer/edit');
            Route::post('update/<id>', 'Customer/update');
            Route::get('show/<id>', 'Customer/show');
            Route::post('delete/<id>', 'Customer/delete');
        });

        // 提成
        Route::group('commission', function () {
            Route::get('', 'Commission/index');
            Route::post('save', 'Commission/save');
            Route::post('update/<id>', 'Commission/update');
            Route::post('delete/<id>', 'Commission/delete');
            Route::get('summary', 'Commission/summary');
            Route::get('export', 'Commission/export');
        });

        // 退款（refund 权限，仅总管理）
        Route::group('refund', function () {
            Route::get('', 'Refund/index');
            Route::post('balance', 'Refund/balanceRefund');
            Route::post('booking/<id>', 'Refund/bookingRefund');
        });

        // 钱：充值 / 赠送档位 / 金额明细
        Route::group('recharge', function () {
            Route::get('', 'Recharge/index');
            Route::post('save', 'Recharge/save');
        });
        Route::group('gift-rule', function () {
            Route::get('', 'GiftRule/index');
            Route::post('save', 'GiftRule/save');
            Route::post('update/<id>', 'GiftRule/update');
            Route::post('delete/<id>', 'GiftRule/delete');
        });
        Route::group('wallet', function () {
            Route::get('', 'Wallet/index');
        });

        // 预约 / 服务单 / 房态
        Route::group('booking', function () {
            Route::get('', 'Booking/index');
            Route::get('create', 'Booking/create');
            Route::post('save', 'Booking/save');
            Route::get('show/<id>', 'Booking/show');
            Route::post('add-service/<id>', 'Booking/addService');
            Route::post('add-product/<id>', 'Booking/addProduct');
            Route::post('remove-item/<id>', 'Booking/removeItem');
            Route::post('change-amount/<id>', 'Booking/changeAmount');
            Route::post('change-room/<id>', 'Booking/changeRoom');
            Route::post('mark/<id>', 'Booking/mark');
            Route::post('checkout/<id>', 'Booking/checkout');
            Route::post('cancel/<id>', 'Booking/cancel');
        });

        // 客户开发：线索 / 跟进
        Route::group('lead', function () {
            Route::get('', 'Lead/index');
            Route::get('create', 'Lead/create');
            Route::post('save', 'Lead/save');
            Route::get('show/<id>', 'Lead/show');
            Route::post('add-follow/<id>', 'Lead/addFollow');
            Route::post('lose/<id>', 'Lead/lose');
            Route::post('convert/<id>', 'Lead/convert');
            Route::post('delete/<id>', 'Lead/delete');
        });

        // 员工 / 角色
    Route::group('staff', function () {
        Route::get('', 'Staff/index');
        Route::get('create', 'Staff/create');
        Route::post('save', 'Staff/save');
        Route::get('edit/<id>', 'Staff/edit');
        Route::post('update/<id>', 'Staff/update');
        Route::post('delete/<id>', 'Staff/delete');
    });
    Route::group('role', function () {
        Route::get('', 'RoleType/index');
        Route::get('/<id>', 'RoleType/index');
        Route::post('save', 'RoleType/save');
        Route::post('update/<id>', 'RoleType/update');
        Route::post('delete/<id>', 'RoleType/delete');
    });

    // 房间 / 房间类型
    Route::group('room', function () {
        Route::get('', 'Room/index');
        Route::get('create', 'Room/create');
        Route::post('save', 'Room/save');
        Route::get('edit/<id>', 'Room/edit');
        Route::post('update/<id>', 'Room/update');
        Route::post('delete/<id>', 'Room/delete');
    });
    Route::group('room-type', function () {
        Route::get('', 'RoomType/index');
        Route::get('create', 'RoomType/create');
        Route::post('save', 'RoomType/save');
        Route::get('edit/<id>', 'RoomType/edit');
        Route::post('update/<id>', 'RoomType/update');
        Route::post('delete/<id>', 'RoomType/delete');
    });

    // 服务项目 / 产品 / 库存
    Route::group('service-item', function () {
        Route::get('', 'ServiceItem/index');
        Route::get('create', 'ServiceItem/create');
        Route::post('save', 'ServiceItem/save');
        Route::get('edit/<id>', 'ServiceItem/edit');
        Route::post('update/<id>', 'ServiceItem/update');
        Route::post('delete/<id>', 'ServiceItem/delete');
    });
    Route::group('product', function () {
        Route::get('', 'Product/index');
        Route::get('create', 'Product/create');
        Route::post('save', 'Product/save');
        Route::get('edit/<id>', 'Product/edit');
        Route::post('update/<id>', 'Product/update');
        Route::post('delete/<id>', 'Product/delete');
    });
    Route::group('stock', function () {
        Route::get('', 'Stock/index');
        Route::post('inbound/<id>', 'Stock/inbound');
        Route::post('adjust/<id>', 'Stock/adjust');
    });
})->middleware(\app\middleware\Auth::class);
