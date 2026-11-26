<?php

namespace app\controller;

use app\BaseController;
use think\facade\Db;

/**
 * 客户开发：线索 → 跟进 → 转化
 */
class Lead extends BaseController
{
    public const STATUS_MAP = [
        'new'      => ['新建', 'badge-yellow'],
        'contacted'=> ['已联系', 'badge-gray'],
        'following'=> ['跟进中', 'badge-yellow'],
        'won'      => ['已转化', 'badge-green'],
        'lost'     => ['已流失', 'badge-red'],
    ];

    public const INTENT_MAP = [
        'high'   => ['高', 'badge-red'],
        'middle' => ['中', 'badge-yellow'],
        'low'    => ['低', 'badge-gray'],
    ];

    public function index()
    {
        $this->requirePermission('lead.view');

        $kw     = trim((string) $this->request->get('kw'));
        $status = trim((string) $this->request->get('status'));
        $scope  = trim((string) $this->request->get('scope'));   // todo = 今天该跟进

        $query = Db::name('leads')->alias('l')
            ->field('l.*, s.name as owner_name,
                     (SELECT COUNT(*) FROM follow_ups f WHERE f.lead_id = l.id) as follow_cnt')
            ->leftJoin('staff s', 's.id = l.owner_staff_id');
        if ($kw !== '') {
            $query->whereLike('l.name|l.phone', '%' . $kw . '%');
        }
        if ($status !== '') {
            $query->where('l.status', $status);
        }

        // 用子查询拿「最近的待跟进时间」：避免 SQL 方言，PHP 侧处理更稳
        $rows = $query->orderRaw(
            "CASE l.status WHEN 'new' THEN 0 WHEN 'following' THEN 1 WHEN 'contacted' THEN 2 WHEN 'won' THEN 3 ELSE 4 END"
        )->order('l.id', 'desc')->select()->toArray();

        foreach ($rows as $k => $r) {
            $last = Db::name('follow_ups')->where('lead_id', $r['id'])
                ->whereNotNull('next_follow_at')->order('next_follow_at', 'asc')->find();
            $rows[$k]['next_follow_at'] = $last['next_follow_at'] ?? null;
            $rows[$k]['last_follow']    = Db::name('follow_ups')->where('lead_id', $r['id'])
                ->order('id', 'desc')->find();
        }

        if ($scope === 'todo') {
            $today = date('Y-m-d');
            $rows = array_values(array_filter($rows, fn($r) => $r['next_follow_at'] && $r['next_follow_at'] <= $today . ' 23:59:59'));
        }

        // 漏斗统计
        $funnel = [];
        foreach (self::STATUS_MAP as $k => $v) {
            $funnel[$k] = Db::name('leads')->where('status', $k)->count();
        }

        return view('lead/index', [
            'pageTitle' => '客户开发',
            'rows'      => $rows,
            'statusMap' => self::STATUS_MAP,
            'intentMap' => self::INTENT_MAP,
            'funnel'    => $funnel,
            'staffs'    => Db::name('staff')->where('status', 'active')->order('id')->select()->toArray(),
            'kw'        => $kw,
            'status'    => $status,
            'scope'     => $scope,
        ]);
    }

    public function create()
    {
        $this->requirePermission('lead.edit');
        return view('lead/create', [
            'pageTitle' => '新增线索',
            'staffs'    => Db::name('staff')->where('status', 'active')->order('id')->select()->toArray(),
            'statusMap' => self::STATUS_MAP,
            'intentMap' => self::INTENT_MAP,
        ]);
    }

    public function save()
    {
        $this->requirePermission('lead.edit');
        $name = trim((string) $this->request->post('name'));
        if ($name === '') {
            return $this->back('线索姓名必填');
        }

        $leadId = Db::name('leads')->insertGetId([
            'name'            => $name,
            'phone'           => trim((string) $this->request->post('phone')) ?: null,
            'source'          => trim((string) $this->request->post('source')) ?: null,
            'intent_level'    => trim((string) $this->request->post('intent_level')) ?: 'middle',
            'status'          => (string) ($this->request->post('status') ?: 'new'),
            'owner_staff_id'  => (int) $this->request->post('owner_staff_id') ?: null,
            'note'            => trim((string) $this->request->post('note')),
            'created_at'      => crm_now(),
        ]);

        crm_flash('线索已新增，记得录第一条跟进');
        return redirect('/lead/show/' . $leadId);
    }

    public function show($id)
    {
        $this->requirePermission('lead.view');
        $id   = (int) $id;
        $item = Db::name('leads')->where('id', $id)->find();
        if (!$item) {
            return $this->back('线索不存在');
        }

        $follows = Db::name('follow_ups')->alias('f')
            ->field('f.*, s.name as staff_name')
            ->leftJoin('staff s', 's.id = f.staff_id')
            ->where('f.lead_id', $id)->order('f.id', 'desc')->select()->toArray();

        return view('lead/show', [
            'pageTitle' => '线索：' . $item['name'],
            'item'      => $item,
            'follows'   => $follows,
            'staffs'    => Db::name('staff')->where('status', 'active')->order('id')->select()->toArray(),
            'statusMap' => self::STATUS_MAP,
            'intentMap' => self::INTENT_MAP,
            'ownerName' => Db::name('staff')->where('id', $item['owner_staff_id'])->value('name'),
        ]);
    }

    /** 新增跟进记录 */
    public function addFollow($id)
    {
        $this->requirePermission('lead.edit');
        $content = trim((string) $this->request->post('content'));
        if ($content === '') {
            return $this->back('跟进内容必填');
        }
        $nextAt = trim((string) $this->request->post('next_follow_at'));

        Db::name('follow_ups')->insert([
            'lead_id'        => (int) $id,
            'staff_id'       => (int) $this->request->post('staff_id') ?: $this->operatorId(),
            'content'        => $content,
            'result'         => trim((string) $this->request->post('result')),
            'next_follow_at' => $nextAt !== '' ? str_replace('T', ' ', $nextAt) . ':00' : null,
            'created_at'     => crm_now(),
        ]);

        // 有跟进内容 → 自动进入跟进中
        $lead = Db::name('leads')->where('id', (int) $id)->find();
        if ($lead && in_array($lead['status'], ['new', 'contacted'], true)) {
            Db::name('leads')->where('id', (int) $id)->update(['status' => 'following']);
        }

        crm_flash('跟进已记录');
        return redirect('/lead/show/' . (int) $id);
    }

    /** 标记为流失 */
    public function lose($id)
    {
        $this->requirePermission('lead.edit');
        $reason = trim((string) $this->request->post('reason'));
        Db::name('leads')->where('id', (int) $id)->update([
            'status' => 'lost',
            'note'   => trim(Db::name('leads')->where('id', (int) $id)->value('note') . ' [流失] ' . $reason),
        ]);
        crm_flash('已标记为流失');
        return redirect('/lead/show/' . (int) $id);
    }

    /** 一键转客户 */
    public function convert($id)
    {
        $this->requirePermission('lead.edit');
        $id   = (int) $id;
        $lead = Db::name('leads')->where('id', $id)->find();
        if (!$lead) {
            return $this->back('线索不存在');
        }
        if ((int) $lead['customer_id'] > 0) {
            crm_flash('该线索已转化过');
            return redirect('/customer/show/' . (int) $lead['customer_id']);
        }

        $phone = trim((string) $lead['phone']);
        if ($phone !== '' && Db::name('customers')->where('phone', $phone)->find()) {
            return $this->back('手机号「' . $phone . '」已存在客户档案，请从客户页面关联');
        }

        try {
            $customerId = Db::transaction(function () use ($lead, $id) {
                $cid = Db::name('customers')->insertGetId([
                    'name'               => $lead['name'],
                    'phone'              => $lead['phone'],
                    'source'             => $lead['source'],
                    'tags'               => '',
                    // 线索跟进人（销售）转为该客户的归属顾问，顾问提成挂他
                    'advisor_staff_id'   => $lead['owner_staff_id'],
                    'note'               => '由线索 #' . $id . ' 转入。' . (string) $lead['note'],
                    'created_at'         => crm_now(),
                ]);
                Db::name('leads')->where('id', $id)->update([
                    'status'      => 'won',
                    'customer_id' => $cid,
                ]);
                return $cid;
            });
            crm_flash('已转为客户，记得补全客户资料');
            return redirect('/customer/edit/' . $customerId);
        } catch (\Throwable $e) {
            return $this->back('转化失败：' . $e->getMessage());
        }
    }

    public function delete($id)
    {
        $this->requirePermission('lead.edit');
        Db::name('follow_ups')->where('lead_id', (int) $id)->delete();
        Db::name('leads')->where('id', (int) $id)->delete();
        crm_flash('线索已删除');
        return redirect('/lead');
    }

    private function back(string $msg)
    {
        crm_flash($msg, 'danger');
        return redirect($this->request->header('referer') ?: '/lead');
    }
}
