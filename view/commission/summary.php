<?php include __DIR__ . '/../layout/header.php'; ?>
<div class="card">
    <div class="card-head">
        <h3><?= crm_escape($period) ?> 提成汇总</h3>
        <div>
            <a class="btn btn-sm" href="/commission/export?period=<?= urlencode($period) ?>">导出 CSV</a>
            <a class="btn btn-sm btn-outline" href="/commission">规则配置</a>
        </div>
    </div>
    <div class="card-body" style="border-bottom:1px solid var(--border)">
        <form method="get" class="form-row" style="align-items:flex-end">
            <div class="field" style="max-width:170px">
                <label>月份</label>
                <select name="period">
                    <?php foreach ($periods as $p): ?>
                        <option value="<?= crm_escape($p) ?>" <?= $period === $p ? 'selected' : '' ?>><?= crm_escape($p) ?></option>
                    <?php endforeach; ?>
                    <option value="<?= date('Y-m') ?>" <?= in_array(date('Y-m'), $periods, true) ? '' : 'selected' ?>><?= date('Y-m') ?>（本月）</option>
                </select>
            </div>
            <div class="field" style="max-width:90px"><button class="btn" type="submit">查看</button></div>
        </form>
    </div>
    <?php if (empty($rows)): ?>
        <div class="empty">该月没有提成记录</div>
    <?php else: ?>
    <table class="grid">
        <thead>
            <tr><th>员工</th><th>提成基数</th><th>提成金额</th><th>正向条数</th><th>冲回条数</th></tr>
        </thead>
        <tbody>
        <?php
        $tBase = $tTotal = 0;
        foreach ($rows as $r):
            $tBase += (int) $r['base_cents'];
            $tTotal += (int) $r['total_cents'];
        ?>
            <tr>
                <td><?= crm_escape($r['staff_name']) ?></td>
                <td>¥<?= crm_money($r['base_cents']) ?></td>
                <td style="font-weight:600;color:<?= (int) $r['total_cents'] >= 0 ? 'var(--danger)' : 'var(--success)' ?>">
                    ¥<?= crm_money($r['total_cents']) ?>
                </td>
                <td><?= (int) $r['cnt'] ?></td>
                <td><?= (int) $r['reversal_cnt'] ?></td>
            </tr>
        <?php endforeach; ?>
        <tr style="font-weight:700;background:#fafbfc">
            <td>合计</td>
            <td>¥<?= crm_money($tBase) ?></td>
            <td>¥<?= crm_money($tTotal) ?></td>
            <td colspan="2"></td>
        </tr>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<?php if (!empty($detail)): ?>
<div class="card">
    <div class="card-head"><h3>明细</h3></div>
    <table class="grid">
        <thead>
            <tr><th>时间</th><th>员工</th><th>来源单</th><th>来源项目</th><th>基数</th><th>比例</th><th>提成</th><th>冲回</th></tr>
        </thead>
        <tbody>
        <?php foreach ($detail as $d): ?>
            <tr>
                <td><?= crm_escape($d['created_at']) ?></td>
                <td><?= crm_escape($d['staff_name']) ?></td>
                <td><a href="/booking/show/<?= (int) $d['booking_id'] ?>">#<?= (int) $d['booking_id'] ?></a></td>
                <td><?= crm_escape($d['item_name'] ?: '顾问提成') ?></td>
                <td>¥<?= crm_money(abs($d['base_amount_cents'])) ?></td>
                <td><?= number_format((float) $d['rate'] * 100, 2) ?>%</td>
                <td style="font-weight:600;color:<?= (int) $d['amount_cents'] < 0 ? 'var(--success)' : 'var(--danger)' ?>">
                    <?= (int) $d['amount_cents'] < 0 ? '-' : '' ?>¥<?= crm_money(abs($d['amount_cents'])) ?>
                </td>
                <td><?= $d['is_reversal'] ? '<span class="badge badge-red">冲回</span>' : '' ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../layout/footer.php'; ?>
