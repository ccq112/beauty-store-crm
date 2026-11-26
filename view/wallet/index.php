<?php include __DIR__ . '/../layout/header.php'; ?>
<div class="stats">
    <div class="stat"><div class="label">全店储值余额</div><div class="value">¥<?= crm_money($balanceTotal) ?></div></div>
    <div class="stat"><div class="label">筛选结果·入账</div><div class="value" style="color:var(--danger)">+¥<?= crm_money($sumIn) ?></div></div>
    <div class="stat"><div class="label">筛选结果·出账</div><div class="value" style="color:var(--success)">-¥<?= crm_money($sumOut) ?></div></div>
    <div class="stat"><div class="label">流水笔数</div><div class="value"><?= count($list) ?></div></div>
</div>

<div class="card">
    <div class="card-head"><h3>金额流水</h3></div>
    <div class="card-body" style="border-bottom:1px solid var(--border)">
        <form method="get" class="form-row" style="align-items:flex-end">
            <div class="field" style="max-width:190px">
                <label>客户姓名 / 手机</label>
                <input type="text" name="kw" value="<?= crm_escape($kw) ?>" placeholder="搜索">
            </div>
            <div class="field" style="max-width:140px">
                <label>类型</label>
                <select name="type">
                    <option value="">全部</option>
                    <?php foreach ($typeMap as $k => $v): ?>
                        <option value="<?= crm_escape($k) ?>" <?= $type === $k ? 'selected' : '' ?>><?= crm_escape($v[0]) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field" style="max-width:150px">
                <label>起始日期</label>
                <input type="date" name="date_from" value="<?= crm_escape($dateFrom) ?>">
            </div>
            <div class="field" style="max-width:150px">
                <label>截止日期</label>
                <input type="date" name="date_to" value="<?= crm_escape($dateTo) ?>">
            </div>
            <div class="field" style="max-width:90px"><button class="btn" type="submit">筛选</button></div>
            <div class="field" style="max-width:90px"><a class="btn btn-outline" href="/wallet">重置</a></div>
        </form>
    </div>
    <?php if (empty($list)): ?>
        <div class="empty">暂无流水</div>
    <?php else: ?>
    <table class="grid">
        <thead>
            <tr><th>时间</th><th>客户</th><th>手机</th><th>类型</th><th>变动金额</th><th>变动后余额</th><th>来源</th><th>经办人</th><th>备注</th></tr>
        </thead>
        <tbody>
        <?php foreach ($list as $r):
            $t   = $typeMap[$r['type']] ?? [$r['type'], 'badge-gray'];
            $amt = (int) $r['amount_cents'];
        ?>
            <tr>
                <td><?= crm_escape($r['created_at']) ?></td>
                <td><a href="/customer/show/<?= (int) $r['customer_id'] ?>"><?= crm_escape($r['customer_name']) ?></a></td>
                <td><?= crm_escape($r['phone']) ?></td>
                <td><span class="badge <?= $t[1] ?>"><?= $t[0] ?></span></td>
                <td style="font-weight:600;color:<?= $amt >= 0 ? 'var(--danger)' : 'var(--success)' ?>">
                    <?= $amt >= 0 ? '+' : '-' ?>¥<?= crm_money(abs($amt)) ?>
                </td>
                <td>¥<?= crm_money($r['balance_after_cents']) ?></td>
                <td style="color:var(--muted);font-size:12px">
                    <?= crm_escape($r['source_type']) ?><?= $r['source_id'] !== '' ? ' #' . crm_escape($r['source_id']) : '' ?>
                </td>
                <td><?= crm_escape($r['operator_name'] ?? '系统') ?></td>
                <td><?= crm_escape($r['note']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>
