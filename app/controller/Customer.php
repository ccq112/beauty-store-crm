<?php

namespace app\controller;

use app\BaseController;
use think\facade\Db;

/**
 * 客户资料维护
 */
class Customer extends BaseController
{
    public function index()
    {
        $this->requirePermission('customer.view');

        $kw      = trim((string) $this->request->get('kw'));
        $source  = trim((string) $this->request->get('source'));
        $staffId = (int) $this->request->get('staff_id');
        $tag     = trim((string) $this->request->get('tag'));

        $query = Db::name('customers')->alias('c')
            ->field('c.*, s.name as preferred_staff_name, a.name as advisor_staff_name')
            ->leftJoin('staff s', 's.id = c.preferred_staff_id')
            ->leftJoin('staff a', 'a.id = c.advisor_staff_id');

        if ($kw !== '') {
            $query->whereLike('c.name|c.phone', '%' . $kw . '%');
        }
        if ($source !== '') {
            $query->where('c.source', $source);
        }
        if ($staffId > 0) {
            $query->where('c.preferred_staff_id', $staffId);
        }
        if ($tag !== '') {
            $query->whereLike('c.tags', '%' . $tag . '%');
        }

        $list = $query->order('c.id', 'desc')->select()->toArray();

        // 汇总：客户数 / 余额合计
        $stat = Db::name('customers')
            ->field('COUNT(*) as cnt, COALESCE(SUM(balance_cents),0) as total_balance')
            ->find();

        return view('customer/index', [
            'pageTitle' => '客户档案',
            'list'      => $list,
            'staffs'    => Db::name('staff')->where('status', 'active')->order('id')->select()->toArray(),
            'sources'   => $this->distinctSources(),
            'tags'      => $this->allTags(),
            'kw'        => $kw,
            'source'    => $source,
            'staffId'   => $staffId,
            'tag'       => $tag,
            'stat'      => $stat,
        ]);
    }

    public function create()
    {
        $this->requireAnyPermission(['customer.create', 'customer.edit']);
        return view('customer/form', [
            'pageTitle' => '新增客户',
            'item'      => null,
            'staffs'    => Db::name('staff')->where('status', 'active')->order('id')->select()->toArray(),
        ]);
    }

    public function edit($id)
    {
        $this->requirePermission('customer.edit');
        $item = Db::name('customers')->where('id', (int) $id)->find();
        if (!$item) {
            return $this->back('客户不存在');
        }
        return view('customer/form', [
            'pageTitle' => '编辑客户',
            'item'      => $item,
            'staffs'    => Db::name('staff')->where('status', 'active')->order('id')->select()->toArray(),
        ]);
    }

    /** 客户详情：档案 + 历史 */
    public function show($id)
    {
        $this->requirePermission('customer.view');
        $id   = (int) $id;
        $item = Db::name('customers')->where('id', $id)->find();
        if (!$item) {
            return $this->back('客户不存在');
        }

        $staffName  = Db::name('staff')->where('id', $item['preferred_staff_id'])->value('name');
        $advisorName = Db::name('staff')->where('id', $item['advisor_staff_id'] ?? 0)->value('name');

        // 历史服务单
        $bookings = Db::name('bookings')->alias('b')
            ->field('b.*, s.name as staff_name, r.name as room_name')
            ->leftJoin('staff s', 's.id = b.staff_id')
            ->leftJoin('rooms r', 'r.id = b.room_id')
            ->where('b.customer_id', $id)
            ->order('b.start_at', 'desc')
            ->limit(50)
            ->select()->toArray();

        foreach ($bookings as $k => $b) {
            $bookings[$k]['items'] = Db::name('booking_items')
                ->where('booking_id', $b['id'])->select()->toArray();
        }

        // 金额明细（钱包流水）
        $wallet = Db::name('wallet_transactions')
            ->where('customer_id', $id)
            ->order('id', 'desc')->limit(50)->select()->toArray();

        // 消费合计
        $consume = Db::name('bookings')
            ->where('customer_id', $id)
            ->where('status', 'done')
            ->sum('total_amount_cents') ?: 0;

        return view('customer/show', [
            'pageTitle' => '客户：' . $item['name'],
            'item'      => $item,
            'staffName' => $staffName,
            'advisorName' => $advisorName,
            'bookings'  => $bookings,
            'wallet'    => $wallet,
            'consume'   => (int) $consume,
            'visitCnt'  => Db::name('bookings')->where('customer_id', $id)->where('status', 'done')->count(),
        ]);
    }

    public function save()
    {
        $this->requireAnyPermission(['customer.create', 'customer.edit']);

        $name  = trim((string) $this->request->post('name'));
        $phone = trim((string) $this->request->post('phone'));
        if ($name === '') {
            return $this->back('姓名必填');
        }
        if ($phone !== '' && $this->phoneExists($phone)) {
            return $this->back('手机号「' . $phone . '」已被其他客户使用');
        }

        Db::name('customers')->insert([
            'name'               => $name,
            'phone'              => $phone ?: null,
            'gender'             => trim((string) $this->request->post('gender')) ?: null,
            'birthday'           => trim((string) $this->request->post('birthday')) ?: null,
            'source'             => trim((string) $this->request->post('source')) ?: null,
            'tags'               => $this->normalizeTags((string) $this->request->post('tags')),
            'preferred_staff_id' => (int) $this->request->post('preferred_staff_id') ?: null,
            'advisor_staff_id'   => (int) $this->request->post('advisor_staff_id') ?: null,
            'note'               => trim((string) $this->request->post('note')),
            'created_at'         => crm_now(),
        ]);

        crm_flash('客户已新增');
        return redirect('/customer');
    }

    public function update($id)
    {
        $this->requirePermission('customer.edit');
        $id   = (int) $id;
        $old  = Db::name('customers')->where('id', $id)->find();
        if (!$old) {
            return $this->back('客户不存在');
        }

        $name  = trim((string) $this->request->post('name'));
        $phone = trim((string) $this->request->post('phone'));
        if ($name === '') {
            return $this->back('姓名必填');
        }
        if ($phone !== '' && $this->phoneExists($phone, $id)) {
            return $this->back('手机号「' . $phone . '」已被其他客户使用');
        }

        Db::name('customers')->where('id', $id)->update([
            'name'               => $name,
            'phone'              => $phone ?: null,
            'gender'             => trim((string) $this->request->post('gender')) ?: null,
            'birthday'           => trim((string) $this->request->post('birthday')) ?: null,
            'source'             => trim((string) $this->request->post('source')) ?: null,
            'tags'               => $this->normalizeTags((string) $this->request->post('tags')),
            'preferred_staff_id' => (int) $this->request->post('preferred_staff_id') ?: null,
            'advisor_staff_id'   => (int) $this->request->post('advisor_staff_id') ?: null,
            'note'               => trim((string) $this->request->post('note')),
        ]);

        crm_flash('客户已更新');
        return redirect('/customer');
    }

    public function delete($id)
    {
        $this->requirePermission('customer.edit');
        $id = (int) $id;

        $used = Db::name('bookings')->where('customer_id', $id)->count()
            + Db::name('wallet_transactions')->where('customer_id', $id)->count()
            + Db::name('recharge_orders')->where('customer_id', $id)->count();
        if ($used > 0) {
            return $this->back('该客户已有消费/充值记录，不能删除（可改为停用备注）');
        }

        Db::name('customers')->where('id', $id)->delete();
        crm_flash('客户已删除');
        return redirect('/customer');
    }

    /** 手机号是否已被占用 */
    private function phoneExists(string $phone, int $exceptId = 0): bool
    {
        $q = Db::name('customers')->where('phone', $phone);
        if ($exceptId > 0) {
            $q->where('id', '<>', $exceptId);
        }
        return (bool) $q->find();
    }

    /** 标签：逗号/空格分隔统一成英文逗号 */
    private function normalizeTags(string $tags): string
    {
        // 注意：必须带 /u，否则中文汉字尾字节（如「肌」的 0x8C）会被当成分隔符切坏
        $parts = preg_split('/[,，\s]+/u', trim($tags)) ?: [];
        $parts = array_values(array_filter($parts, fn($t) => $t !== ''));
        return implode(',', $parts);
    }

    private function distinctSources(): array
    {
        $rows = Db::name('customers')->distinct(true)->field('source')
            ->whereNotNull('source')->select()->toArray();
        return array_values(array_filter(array_column($rows, 'source')));
    }

    private function allTags(): array
    {
        $rows = Db::name('customers')->field('tags')->whereNotNull('tags')->select()->toArray();
        $all  = [];
        foreach ($rows as $r) {
            foreach (explode(',', (string) $r['tags']) as $t) {
                if ($t !== '') {
                    $all[$t] = true;
                }
            }
        }
        $tags = array_keys($all);
        sort($tags);
        return $tags;
    }

    private function back(string $msg)
    {
        crm_flash($msg, 'danger');
        return redirect($this->request->header('referer') ?: '/customer');
    }
}
