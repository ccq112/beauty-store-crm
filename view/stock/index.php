<?php include __DIR__ . '/../layout/header.php';
$typeMap = ['init' => ['初始录入', 'badge-gray'], 'inbound' => ['入库', 'badge-green'], 'outbound' => ['出库', 'badge-yellow'], 'adjust' => ['盘点调整', 'badge-red']];
$canEdit = in_array('stock.edit', $perms, true);
?>
<div class="card" style="margin-bottom:18px">
    <div class="card-head"><h3>出库 / 入库作业</h3></div>
    <div class="card-body">
        <form method="post" action="" id="stock-form" class="form-row" style="align-items:flex-end">
            <div class="field" style="max-width:220px">
                <label>产品</label>
                <select name="product_sel" id="product_sel">
                    <?php foreach ($products as $p): ?>
                        <option value="<?= (int) $p['id'] ?>"><?= crm_escape($p['name']) ?>（库存 <?= $p['stock_qty'] ?>）</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field" style="max-width:140px"><label>入库数量</label><input type="number" step="0.01" id="in_qty" value="0"></div>
            <div class="field" style="max-width:140px"><label>入库单价（元）</label><input type="text" id="in_cost" value="0.00"></div>
            <div class="field" style="max-width:140px"><label>盘点目标库存</label><input type="number" step="0.01" id="adj_qty" value="0"></div>
            <div class="field" style="max-width:200px"><label>原因</label><input type="text" id="reason" placeholder="入库原因/盘点差异说明"></div>
            <div class="field" style="max-width:260px">
                <?php if ($canEdit): ?>
                    <button class="btn btn-success btn-sm" type="button" onclick="doStock('inbound')">入库</button>
                    <button class="btn btn-outline btn-sm" type="button" onclick="doStock('adjust')">盘点调整</button>
                <?php else: ?>
                    <span class="badge badge-gray">无入库权限</span>
                <?php endif; ?>
            </div>
        </form>
        <div class="hint">出货（服务用料/零售）在服务单登记时自动出库，不在这里操作。</div>
    </div>
</div>

<div class="card">
    <div class="card-head"><h3>库存台账</h3></div>
    <div class="card-body" style="border-bottom:1px solid var(--border)">
        <form method="get" class="form-row" style="align-items:flex-end">
            <div class="field" style="max-width:220px">
                <label>产品</label>
                <select name="product_id">
                    <option value="">全部</option>
                    <?php foreach ($products as $p): ?>
                        <option value="<?= (int) $p['id'] ?>" <?= $productId === (int) $p['id'] ? 'selected' : '' ?>><?= crm_escape($p['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field" style="max-width:160px">
                <label>类型</label>
                <select name="type">
                    <option value="">全部</option>
                    <?php foreach ($typeMap as $k => $v): ?>
                        <option value="<?= $k ?>" <?= $type === $k ? 'selected' : '' ?>><?= $v[0] ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field" style="max-width:120px"><button class="btn" type="submit">筛选</button></div>
        </form>
    </div>
    <?php if ($list->isEmpty()): ?>
        <div class="empty">暂无库存记录</div>
    <?php else: ?>
    <table class="grid">
        <thead><tr><th>时间</th><th>产品</th><th>类型</th><th>变化量</th><th>变更后</th><th>单价</th><th>经办</th><th>原因</th></tr></thead>
        <tbody>
        <?php foreach ($list as $it): ?>
            <tr>
                <td><?= crm_escape($it['created_at']) ?></td>
                <td><?= crm_escape($it['product_name']) ?></td>
                <td><span class="badge <?= $typeMap[$it['change_type']][1] ?? 'badge-gray' ?>"><?= $typeMap[$it['change_type']][0] ?? $it['change_type'] ?></span></td>
                <td><?= $it['qty_change'] > 0 ? '+' . $it['qty_change'] : $it['qty_change'] ?></td>
                <td><?= $it['stock_after'] ?></td>
                <td><?= $it['unit_cost_cents'] !== null ? '￥' . crm_money($it['unit_cost_cents']) : '-' ?></td>
                <td><?= crm_escape($it['operator_name'] ?? '-') ?></td>
                <td><?= crm_escape($it['reason']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <div class="card-body"><?= $list->render() ?></div>
    <?php endif; ?>
</div>

<script>
function doStock(kind) {
    const pid = document.getElementById('product_sel').value;
    const f = document.createElement('form');
    f.method = 'post';
    f.action = kind === 'inbound' ? '/stock/inbound/' + pid : '/stock/adjust/' + pid;
    const add = (n, v) => { const i = document.createElement('input'); i.name = n; i.value = v; f.appendChild(i); };
    if (kind === 'inbound') {
        add('qty', document.getElementById('in_qty').value);
        add('unit_cost', document.getElementById('in_cost').value);
    } else {
        add('target_qty', document.getElementById('adj_qty').value);
    }
    add('reason', document.getElementById('reason').value);
    document.body.appendChild(f);
    f.submit();
}
</script>
<?php include __DIR__ . '/../layout/footer.php'; ?>
