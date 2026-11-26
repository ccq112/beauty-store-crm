<?php include __DIR__ . '/../layout/header.php'; ?>
<?php
$maxDaily = empty($daily) ? 1 : max($daily);
?>
<div class="card">
    <div class="card-head"><h3>营业概况</h3></div>
    <div class="card-body" style="border-bottom:1px solid var(--border)">
        <form method="get" class="form-row" style="align-items:flex-end">
            <div class="field" style="max-width:160px">
                <label>起始日期</label>
                <input type="date" name="date_from" value="<?= crm_escape($dateFrom) ?>">
            </div>
            <div class="field" style="max-width:160px">
                <label>截止日期</label>
                <input type="date" name="date_to" value="<?= crm_escape($dateTo) ?>">
            </div>
            <div class="field" style="max-width:90px"><button class="btn" type="submit">统计</button></div>
            <div class="field" style="max-width:110px"><a class="btn btn-outline" href="/report?date_from=<?= date('Y-m-01') ?>&date_to=<?= date('Y-m-d') ?>">本月</a></div>
        </form>
    </div>
    <div class="stats" style="margin:0;padding:16px">
        <div class="stat"><div class="label">营业额（已结账）</div><div class="value">¥<?= crm_money($totalSales) ?></div></div>
        <div class="stat"><div class="label">服务单 / 客次</div><div class="value"><?= (int) $orderCnt ?> / <?= (int) $customerCnt ?></div></div>
        <div class="stat"><div class="label">充值实付 / 赠送</div><div class="value">¥<?= crm_money($rechargePay) ?> / ¥<?= crm_money($rechargeGift) ?></div></div>
        <div class="stat"><div class="label">退款</div><div class="value" style="color:var(--success)">¥<?= crm_money($refundTotal) ?></div></div>
        <div class="stat"><div class="label">提成成本</div><div class="value">¥<?= crm_money($commissionTotal) ?></div></div>
    </div>
    <div class="card-body" style="border-top:1px solid var(--border)">
        <div class="form-row">
            <div class="field"><label>储值支付</label><div>¥<?= crm_money($payBalance) ?></div></div>
            <div class="field"><label>现金</label><div>¥<?= crm_money($payCash) ?></div></div>
            <div class="field"><label>其他支付</label><div>¥<?= crm_money($payOther) ?></div></div>
            <div class="field"><label>客单价</label>
                <div><?= $orderCnt > 0 ? '¥' . crm_money((int) round($totalSales / $orderCnt)) : '—' ?></div>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-head"><h3>每日营业额</h3></div>
    <?php if (empty($daily)): ?>
        <div class="empty">该区间没有已结账的服务单</div>
    <?php else: ?>
    <div class="card-body">
        <?php foreach ($daily as $d => $amt):
            $pct = $maxDaily > 0 ? round(((float) $amt) / ((float) $maxDaily) * 100) : 0;
        ?>
            <div style="display:flex;align-items:center;gap:10px;margin-bottom:6px">
                <span style="width:100px;color:var(--muted);font-size:13px"><?= crm_escape($d) ?></span>
                <div style="flex:1;background:#f1f3f5;border-radius:4px;height:18px;overflow:hidden">
                    <div style="width:<?= $pct ?>%;background:var(--primary);height:100%"></div>
                </div>
                <span style="width:100px;text-align:right;font-weight:600">¥<?= crm_money($amt) ?></span>
            </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
    <div class="card">
        <div class="card-head"><h3>项目 / 产品销售 TOP</h3></div>
        <?php if (empty($byItem)): ?>
            <div class="empty">暂无数据</div>
        <?php else: ?>
        <table class="grid">
            <thead><tr><th>名称</th><th>类型</th><th>销量</th><th>销售额</th></tr></thead>
            <tbody>
            <?php foreach ($byItem as $it): ?>
                <tr>
                    <td><?= crm_escape($it['name']) ?></td>
                    <td><span class="badge <?= $it['type'] === 'product' ? 'badge-yellow' : 'badge-gray' ?>"><?= $it['type'] === 'product' ? '产品' : '服务' ?></span></td>
                    <td><?= rtrim(rtrim(number_format($it['qty'], 2), '0'), '.') ?></td>
                    <td style="font-weight:600">¥<?= crm_money($it['amount']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>

    <div class="card">
        <div class="card-head"><h3>员工业绩（经手金额）</h3></div>
        <?php if (empty($byStaff)): ?>
            <div class="empty">暂无数据</div>
        <?php else: ?>
        <table class="grid">
            <thead><tr><th>员工</th><th>行数</th><th>业绩金额</th></tr></thead>
            <tbody>
            <?php foreach ($byStaff as $s): ?>
                <tr>
                    <td><?= crm_escape($s['name']) ?></td>
                    <td><?= (int) $s['cnt'] ?></td>
                    <td style="font-weight:600">¥<?= crm_money($s['amount']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>
