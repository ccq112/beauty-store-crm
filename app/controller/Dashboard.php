<?php

namespace app\controller;

use app\BaseController;
use think\facade\Db;

/**
 * 工作台
 */
class Dashboard extends BaseController
{
    public function index()
    {
        $this->requirePermission('dashboard.view');

        $today     = date('Y-m-d');
        $dayStart  = $today . ' 00:00:00';
        $dayEnd    = $today . ' 23:59:59';

        $stats = [
            'customers' => $this->can('customer.view') ? Db::name('customers')->count() : null,
            'staff'     => $this->can('staff.view') ? Db::name('staff')->where('status', 'active')->count() : null,
            'rooms'     => $this->can('room.view') ? Db::name('rooms')->where('status', 'available')->count() : null,
            'products'  => $this->can('product.view') ? Db::name('products')->where('is_active', 1)->count() : null,
            'bookings'  => $this->can('booking.view')
                ? Db::name('bookings')->whereBetween('start_at', [$dayStart, $dayEnd])->count() : null,
            'balance'   => $this->can('wallet.view') ? (int) Db::name('customers')->sum('balance_cents') : null,
        ];

        // 今日房态（近预约）
        $todayBookings = $this->can('booking.view')
            ? Db::name('bookings')->alias('b')
                ->field('b.*, c.name as customer_name, s.name as staff_name, r.name as room_name')
                ->leftJoin('customers c', 'c.id = b.customer_id')
                ->leftJoin('staff s', 's.id = b.staff_id')
                ->leftJoin('rooms r', 'r.id = b.room_id')
                ->whereBetween('b.start_at', [$dayStart, $dayEnd])
                ->order('b.start_at', 'asc')
                ->select()->toArray()
            : [];

        // 库存预警
        $stockAlerts = $this->can('stock.view')
            ? Db::name('products')
                ->where('is_active', 1)
                ->where('stock_alert_qty', '>', 0)
                ->whereColumn('stock_qty', '<=', 'stock_alert_qty')
                ->select()->toArray()
            : [];

        // 今日待跟进的线索（带下次跟进时间且已到期）
        $followTodos = $this->can('lead.view')
            ? $this->pendingFollows()
            : [];

        // 今日业绩
        $todaySales = 0;
        if ($this->can('report.view')) {
            foreach (Db::name('bookings')->where('status', 'done')
                ->whereBetween('start_at', [$dayStart, $dayEnd])->column('total_amount_cents') as $v) {
                $todaySales += (int) $v;
            }
        }
        $stats['today_sales'] = $this->can('report.view') ? $todaySales : null;

        // 未处理的预约/到店/服务中
        $stats['pending'] = $this->can('booking.view')
            ? Db::name('bookings')->whereIn('status', ['booked', 'arrived', 'serving'])->count() : null;

        return view('dashboard/index', [
            'pageTitle'     => '工作台',
            'stats'         => $stats,
            'todayBookings' => $todayBookings,
            'stockAlerts'   => $stockAlerts,
            'followTodos'   => $followTodos,
        ]);
    }

    /** 已到期的待跟进线索（PHP 侧筛选，避免 SQL 方言） */
    private function pendingFollows(): array
    {
        $now  = date('Y-m-d H:i:s');
        $rows = Db::name('follow_ups')->alias('f')
            ->field('f.*, l.name as lead_name, l.phone, l.id as lead_id')
            ->join('leads l', 'l.id = f.lead_id')
            ->whereNotNull('f.next_follow_at')
            ->where('l.status', '<>', 'won')
            ->where('l.status', '<>', 'lost')
            ->order('f.next_follow_at', 'asc')
            ->select()->toArray();

        return array_values(array_filter($rows, fn($r) => $r['next_follow_at'] <= $now));
    }
}
