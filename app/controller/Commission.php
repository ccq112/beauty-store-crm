<?php

namespace app\controller;

use app\BaseController;
use think\facade\Db;

/**
 * 提成规则配置 + 月度汇总
 * 规则全部存库、后台可改；历史提成靠 rule_snapshot 不受影响
 */
class Commission extends BaseController
{
    /** scope 中文名 */
    public const SCOPE_MAP = [
        'service' => '服务项目',
        'product' => '产品销售',
        'advisor' => '顾问（名下客户销售额）',
    ];

    public function index()
    {
        $this->requirePermission('commission.view');

        $rules = Db::name('commission_rules')->alias('cr')
            ->field('cr.*, s.name as staff_name, rt.name as role_name, si.name as service_name')
            ->leftJoin('staff s', 's.id = cr.staff_id')
            ->leftJoin('role_types rt', 'rt.id = cr.role_type_id')
            ->leftJoin('service_items si', 'si.id = cr.service_item_id')
            ->order('cr.scope')->order('cr.priority', 'desc')->order('cr.id')
            ->select()->toArray();

        return view('commission/index', [
            'pageTitle' => '提成规则',
            'rules'     => $rules,
            'scopeMap'  => self::SCOPE_MAP,
            'staffs'    => Db::name('staff')->where('status', 'active')->order('id')->select()->toArray(),
            'roles'     => Db::name('role_types')->order('id')->select()->toArray(),
            'services'  => Db::name('service_items')->where('is_active', 1)->order('name')->select()->toArray(),
            'categories' => $this->categories(),
        ]);
    }

    public function save()
    {
        $this->requirePermission('commission.edit');

        $rateInput = trim((string) $this->request->post('rate'));
        if ($rateInput === '') {
            crm_flash('提成比例必填', 'danger');
            return redirect('/commission');
        }

        Db::name('commission_rules')->insert([
            'priority'        => (int) $this->request->post('priority'),
            'staff_id'        => (int) $this->request->post('staff_id') ?: null,
            'role_type_id'    => (int) $this->request->post('role_type_id') ?: null,
            'service_item_id' => (int) $this->request->post('service_item_id') ?: null,
            'category'        => trim((string) $this->request->post('category')) ?: null,
            'scope'           => (string) $this->request->post('scope', 'service'),
            // 界面填百分比，库里存分数：15% → 0.15
            'rate'            => (float) $rateInput / 100,
            'is_active'       => 1,
        ]);
        crm_flash('规则已新增（新开的服务单才适用，已结算的不受影响）');
        return redirect('/commission');
    }

    public function update($id)
    {
        $this->requirePermission('commission.edit');
        $id = (int) $id;

        Db::name('commission_rules')->where('id', $id)->update([
            'priority'        => (int) $this->request->post('priority'),
            'staff_id'        => (int) $this->request->post('staff_id') ?: null,
            'role_type_id'    => (int) $this->request->post('role_type_id') ?: null,
            'service_item_id' => (int) $this->request->post('service_item_id') ?: null,
            'category'        => trim((string) $this->request->post('category')) ?: null,
            'scope'           => (string) $this->request->post('scope', 'service'),
            'rate'            => (float) $this->request->post('rate') / 100,
            'is_active'       => (int) $this->request->post('is_active', 0),
        ]);
        crm_flash('规则已更新（历史提成按快照，不受影响）');
        return redirect('/commission');
    }

    public function delete($id)
    {
        $this->requirePermission('commission.edit');
        Db::name('commission_rules')->where('id', (int) $id)->delete();
        crm_flash('规则已删除');
        return redirect('/commission');
    }

    /** 月度汇总：按员工 / 月份统计提成，可导出 CSV */
    public function summary()
    {
        $this->requirePermission('commission.view');

        $period = trim((string) $this->request->get('period')) ?: date('Y-m');

        $rows = Db::name('commissions')->alias('cm')
            ->field('cm.staff_id, cm.period, s.name as staff_name,
                     SUM(CASE WHEN cm.is_reversal=0 THEN cm.base_amount_cents ELSE 0 END) as base_cents,
                     SUM(cm.amount_cents) as total_cents,
                     SUM(CASE WHEN cm.is_reversal=0 THEN 1 ELSE 0 END) as cnt,
                     SUM(CASE WHEN cm.is_reversal=1 THEN 1 ELSE 0 END) as reversal_cnt')
            ->leftJoin('staff s', 's.id = cm.staff_id')
            ->where('cm.period', $period)
            ->group('cm.staff_id, cm.period, s.name')
            ->order('total_cents', 'desc')
            ->select()->toArray();

        // 明细
        $detail = Db::name('commissions')->alias('cm')
            ->field('cm.*, s.name as staff_name, bi.item_name')
            ->leftJoin('staff s', 's.id = cm.staff_id')
            ->leftJoin('booking_items bi', 'bi.id = cm.booking_item_id')
            ->where('cm.period', $period)
            ->order('cm.id', 'desc')
            ->select()->toArray();

        return view('commission/summary', [
            'pageTitle' => '提成汇总 · ' . $period,
            'period'    => $period,
            'rows'      => $rows,
            'detail'    => $detail,
            'periods'   => Db::name('commissions')->distinct(true)->order('period', 'desc')->column('period'),
        ]);
    }

    /** 导出月度汇总 CSV */
    public function export()
    {
        $this->requirePermission('commission.view');
        $period = trim((string) $this->request->get('period')) ?: date('Y-m');

        $rows = Db::name('commissions')->alias('cm')
            ->field('cm.*, s.name as staff_name, bi.item_name')
            ->leftJoin('staff s', 's.id = cm.staff_id')
            ->leftJoin('booking_items bi', 'bi.id = cm.booking_item_id')
            ->where('cm.period', $period)
            ->order('cm.staff_id')->order('cm.id')
            ->select()->toArray();

        $filename = 'commission-' . $period . '.csv';
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        // 自己写 CSV：PHP 8.4 起 fputcsv 的 escape 参数默认行为有变（会抛 deprecated），干脆不依赖它
        echo "\xEF\xBB\xBF";   // UTF-8 BOM，Excel 直接打开不乱码
        $csvLine = function (array $fields): string {
            $out = [];
            foreach ($fields as $f) {
                $f = (string) $f;
                $out[] = (strpbrk($f, ",\"\r\n") !== false)
                    ? '"' . str_replace('"', '""', $f) . '"'
                    : $f;
            }
            return implode(',', $out) . "\r\n";
        };

        echo $csvLine(['月份', '员工', '来源服务单', '来源项目', '提成基数(元)', '比例', '提成金额(元)', '是否冲回']);
        foreach ($rows as $r) {
            echo $csvLine([
                $r['period'],
                $r['staff_name'],
                '#' . $r['booking_id'],
                $r['item_name'] ?: '顾问提成',
                crm_yuan(abs($r['base_amount_cents'])),
                number_format((float) $r['rate'] * 100, 2) . '%',
                crm_yuan($r['amount_cents']),
                $r['is_reversal'] ? '是' : '否',
            ]);
        }
        exit;
    }

    /** 现存的分类（服务项目 + 产品） */
    private function categories(): array
    {
        $a = Db::name('service_items')->distinct(true)->column('category');
        $b = Db::name('products')->distinct(true)->column('category');
        $all = array_values(array_unique(array_filter(array_merge($a, $b))));
        sort($all);
        return $all;
    }
}
