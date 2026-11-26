<?php

namespace app\controller;

use app\BaseController;
use app\service\BookingService;
use app\service\CommissionService;
use think\facade\Db;

/**
 * 预约 / 服务单 / 房态
 */
class Booking extends BaseController
{
    /** 房态看板 + 服务单列表 */
    public function index()
    {
        $this->requirePermission('booking.view');

        $date  = trim((string) $this->request->get('date')) ?: date('Y-m-d');
        $scope = trim((string) $this->request->get('scope')) ?: 'day';   // day | list

        $rooms = Db::name('rooms')->alias('r')
            ->field('r.*, rt.name as type_name')
            ->leftJoin('room_types rt', 'rt.id = r.room_type_id')
            ->where('r.status', '<>', 'disabled')
            ->order('rt.id')->order('r.name')
            ->select()->toArray();

        // 当天该房间的占用（含跨天边界）
        $dayStart = $date . ' 00:00:00';
        $dayEnd   = $date . ' 23:59:59';
        $all = Db::name('bookings')->alias('b')
            ->field('b.*, c.name as customer_name, c.phone as customer_phone, s.name as staff_name')
            ->leftJoin('customers c', 'c.id = b.customer_id')
            ->leftJoin('staff s', 's.id = b.staff_id')
            ->whereIn('b.status', BookingService::BUSY_STATUS)
            ->whereRaw('start_at <= ? AND end_at >= ?', [$dayEnd, $dayStart])
            ->order('b.start_at')
            ->select()->toArray();

        $byRoom = [];
        foreach ($all as $b) {
            $byRoom[(int) $b['room_id']][] = $b;
        }

        // 今日服务单列表
        $list = Db::name('bookings')->alias('b')
            ->field('b.*, c.name as customer_name, s.name as staff_name, r.name as room_name')
            ->leftJoin('customers c', 'c.id = b.customer_id')
            ->leftJoin('staff s', 's.id = b.staff_id')
            ->leftJoin('rooms r', 'r.id = b.room_id')
            ->whereLike('b.start_at', $date . '%')
            ->order('b.start_at', 'desc')
            ->select()->toArray();

        return view('booking/index', [
            'pageTitle'  => '房态 / 服务单',
            'date'       => $date,
            'scope'      => $scope,
            'rooms'      => $rooms,
            'byRoom'     => $byRoom,
            'list'       => $list,
            'statusMap'  => BookingService::STATUS_MAP,
            'hourStart'  => 9,
            'hourEnd'    => 21,
        ]);
    }

    public function create()
    {
        $this->requirePermission('booking.edit');
        return view('booking/create', [
            'pageTitle' => '新建服务单',
            'customers' => Db::name('customers')->order('id', 'desc')->select()->toArray(),
            'staffs'    => Db::name('staff')->where('status', 'active')->order('id')->select()->toArray(),
            'roomTypes' => Db::name('room_types')->order('id')->select()->toArray(),
            'rooms'     => Db::name('rooms')->alias('r')
                ->field('r.*, rt.name as type_name')
                ->leftJoin('room_types rt', 'rt.id = r.room_type_id')
                ->where('r.status', '<>', 'disabled')
                ->order('r.name')->select()->toArray(),
            'services'  => Db::name('service_items')->where('is_active', 1)->order('category')->order('name')->select()->toArray(),
            'customerId' => (int) $this->request->get('customer_id'),
            'defaultStart' => date('Y-m-d H:i', strtotime('+0 hour')),
        ]);
    }

    public function save()
    {
        $this->requirePermission('booking.edit');

        $customerId = (int) $this->request->post('customer_id');
        $roomId     = (int) $this->request->post('room_id');
        $startAt    = trim((string) $this->request->post('start_at'));
        $startAt    = str_replace('T', ' ', $startAt);
        if (strlen($startAt) === 16) {
            $startAt .= ':00';
        }

        if ($customerId <= 0) {
            return $this->back('请选择客户');
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $startAt)) {
            return $this->back('开始时间格式不正确');
        }

        // 按所选服务项目的时长自动算结束时间
        $minutes = 0;
        foreach ((array) $this->request->post('service_item_ids', []) as $sid) {
            $minutes += (int) Db::name('service_items')->where('id', (int) $sid)->value('duration_min');
        }
        $minutes = $minutes > 0 ? $minutes : 60;
        $endAt   = date('Y-m-d H:i:s', strtotime($startAt) + $minutes * 60);

        try {
            $bookingId = BookingService::create([
                'customer_id' => $customerId,
                'staff_id'    => (int) $this->request->post('staff_id'),
                'room_id'     => $roomId,
                'start_at'    => $startAt,
                'end_at'      => $endAt,
                'status'      => (string) ($this->request->post('status') ?: 'booked'),
                'note'        => trim((string) $this->request->post('note')),
            ]);

            // 同时把勾选的服务项目写进明细
            foreach ((array) $this->request->post('service_item_ids', []) as $sid) {
                BookingService::addServiceItem(
                    $bookingId,
                    (int) $sid,
                    (int) $this->request->post('staff_id'),
                    $this->operatorId()
                );
            }

            crm_flash('服务单已创建（#' . $bookingId . '）');
            return redirect('/booking/show/' . $bookingId);
        } catch (\Throwable $e) {
            return $this->back($e->getMessage());
        }
    }

    /** 服务单详情（接单主界面） */
    public function show($id)
    {
        $this->requirePermission('booking.view');
        $id = (int) $id;

        $item = Db::name('bookings')->alias('b')
            ->field('b.*, c.name as customer_name, c.phone as customer_phone, c.balance_cents, s.name as staff_name, r.name as room_name')
            ->leftJoin('customers c', 'c.id = b.customer_id')
            ->leftJoin('staff s', 's.id = b.staff_id')
            ->leftJoin('rooms r', 'r.id = b.room_id')
            ->where('b.id', $id)->find();
        if (!$item) {
            return $this->back('服务单不存在');
        }

        $items = Db::name('booking_items')->alias('bi')
            ->field('bi.*, s.name as staff_name')
            ->leftJoin('staff s', 's.id = bi.staff_id')
            ->where('bi.booking_id', $id)->order('bi.id')->select()->toArray();

        $logs = Db::name('amount_logs')->alias('al')
            ->field('al.*, s.name as operator_name')
            ->leftJoin('staff s', 's.id = al.operator_id')
            ->where('al.entity_type', 'booking_item')
            ->whereIn('al.entity_id', array_column($items, 'id') ?: [0])
            ->order('al.id', 'desc')->select()->toArray();

        $commissions = Db::name('commissions')->alias('cm')
            ->field('cm.*, s.name as staff_name')
            ->leftJoin('staff s', 's.id = cm.staff_id')
            ->where('cm.booking_id', $id)->order('cm.id')->select()->toArray();

        return view('booking/show', [
            'pageTitle'   => '服务单 #' . $id,
            'item'        => $item,
            'items'       => $items,
            'logs'        => $logs,
            'commissions' => $commissions,
            'services'    => Db::name('service_items')->where('is_active', 1)->order('category')->order('name')->select()->toArray(),
            'products'    => Db::name('products')->where('is_active', 1)->where('stock_qty', '>', 0)->order('name')->select()->toArray(),
            'staffs'      => Db::name('staff')->where('status', 'active')->order('id')->select()->toArray(),
            'rooms'       => Db::name('rooms')->where('status', '<>', 'disabled')->order('name')->select()->toArray(),
            'statusMap'   => BookingService::STATUS_MAP,
        ]);
    }

    /** 添加服务项目 */
    public function addService($id)
    {
        $this->requirePermission('booking.edit');
        try {
            BookingService::addServiceItem(
                (int) $id,
                (int) $this->request->post('service_item_id'),
                (int) $this->request->post('staff_id'),
                $this->operatorId(),
                (float) ($this->request->post('qty') ?: 1)
            );
            crm_flash('已添加服务项目');
        } catch (\Throwable $e) {
            crm_flash($e->getMessage(), 'danger');
        }
        return redirect('/booking/show/' . (int) $id);
    }

    /** 添加产品（扣库存） */
    public function addProduct($id)
    {
        $this->requirePermission('booking.edit');
        try {
            BookingService::addProductItem(
                (int) $id,
                (int) $this->request->post('product_id'),
                (int) $this->request->post('staff_id'),
                $this->operatorId(),
                (float) ($this->request->post('qty') ?: 1)
            );
            crm_flash('已添加产品并出库');
        } catch (\Throwable $e) {
            crm_flash($e->getMessage(), 'danger');
        }
        return redirect('/booking/show/' . (int) $id);
    }

    /** 删除明细行 */
    public function removeItem($id)
    {
        $this->requirePermission('booking.edit');
        try {
            BookingService::removeItem((int) $id, $this->operatorId());
            crm_flash('已删除该行');
        } catch (\Throwable $e) {
            crm_flash($e->getMessage(), 'danger');
        }
        return redirect($this->request->header('referer') ?: '/booking');
    }

    /** 手改金额（免审批，记日志） */
    public function changeAmount($id)
    {
        $this->requirePermission('booking.edit');
        try {
            BookingService::setItemAmount(
                (int) $id,
                crm_cents($this->request->post('amount')),
                trim((string) $this->request->post('reason')),
                $this->operatorId()
            );
            crm_flash('金额已修改并记入日志');
        } catch (\Throwable $e) {
            crm_flash('修改失败：' . $e->getMessage(), 'danger');
        }
        return redirect($this->request->header('referer') ?: '/booking');
    }

    /** 状态流转：到店 / 开始服务 */
    public function mark($id)
    {
        $this->requirePermission('booking.edit');
        $status = trim((string) $this->request->post('status'));
        if (!in_array($status, ['booked', 'arrived', 'serving'], true)) {
            crm_flash('状态不合法', 'danger');
            return redirect('/booking/show/' . (int) $id);
        }
        Db::name('bookings')->where('id', (int) $id)->update(['status' => $status]);
        crm_flash('状态已更新');
        return redirect('/booking/show/' . (int) $id);
    }

    /** 换房间 */
    public function changeRoom($id)
    {
        $this->requirePermission('booking.edit');
        try {
            BookingService::changeRoom((int) $id, (int) $this->request->post('room_id'));
            crm_flash('房间已更换');
        } catch (\Throwable $e) {
            crm_flash($e->getMessage(), 'danger');
        }
        return redirect('/booking/show/' . (int) $id);
    }

    /** 结账 */
    public function checkout($id)
    {
        $this->requirePermission('booking.edit');
        try {
            BookingService::checkout(
                (int) $id,
                [
                    'balance' => crm_cents($this->request->post('pay_balance')),
                    'cash'    => crm_cents($this->request->post('pay_cash')),
                    'other'   => crm_cents($this->request->post('pay_other')),
                ],
                $this->operatorId(),
                trim((string) $this->request->post('pay_note'))
            );
            crm_flash('结账完成');
        } catch (\Throwable $e) {
            crm_flash('结账失败：' . $e->getMessage(), 'danger');
        }
        return redirect('/booking/show/' . (int) $id);
    }

    /** 取消 */
    public function cancel($id)
    {
        $this->requirePermission('booking.edit');
        $reason = trim((string) $this->request->post('reason'));
        if ($reason === '') {
            crm_flash('请填写取消原因', 'danger');
            return redirect('/booking/show/' . (int) $id);
        }
        try {
            BookingService::cancel((int) $id, $reason, $this->operatorId());
            crm_flash('服务单已取消（产品已回库）');
        } catch (\Throwable $e) {
            crm_flash($e->getMessage(), 'danger');
        }
        return redirect('/booking/show/' . (int) $id);
    }

    private function back(string $msg)
    {
        crm_flash($msg, 'danger');
        return redirect($this->request->header('referer') ?: '/booking');
    }
}
