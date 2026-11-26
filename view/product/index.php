<?php include __DIR__ . '/../layout/header.php'; ?>
<div class="card">
    <div class="card-head">
        <h3>产品档案</h3>
        <div style="display:flex;gap:8px">
            <?php if (in_array('stock.view', $perms, true)): ?>
                <a class="btn btn-outline btn-sm" href="/stock">库存台账</a>
            <?php endif; ?>
            <?php if (in_array('product.edit', $perms, true)): ?>
                <a class="btn" href="/product/create">+ 新增产品</a>
            <?php endif; ?>
        </div>
    </div>
    <div class="card-body" style="border-bottom:1px solid var(--border)">
        <form method="get" class="form-row" style="align-items:flex-end">
            <div class="field" style="max-width:240px"><label>名称 / 分类</label><input type="text" name="kw" value="<?= crm_escape($kw) ?>"></div>
            <div class="field" style="max-width:120px"><button class="btn" type="submit">搜索</button></div>
        </form>
    </div>
    <?php if (empty($list)): ?>
        <div class="empty">还没有产品</div>
    <?php else: ?>
    <table class="grid">
        <thead><tr><th>ID</th><th>产品名称</th><th>分类</th><th>规格</th><th>售价</th><th>成本</th><th>库存</th><th>状态</th><th>操作</th></tr></thead>
        <tbody>
        <?php foreach ($list as $it):
            $low = $it['stock_alert_qty'] > 0 && $it['stock_qty'] <= $it['stock_alert_qty'];
        ?>
            <tr>
                <td><?= (int) $it['id'] ?></td>
                <td><?= crm_escape($it['name']) ?></td>
                <td><?= crm_escape($it['category']) ?></td>
                <td><?= crm_escape($it['spec']) ?></td>
                <td>￥<?= crm_money($it['price_cents']) ?></td>
                <td>￥<?= crm_money($it['cost_price_cents'] ?? 0) ?></td>
                <td><span class="badge <?= $low ? 'badge-red' : 'badge-gray' ?>"><?= $it['stock_qty'] ?></span></td>
                <td><span class="badge <?= $it['is_active'] ? 'badge-green' : 'badge-gray' ?>"><?= $it['is_active'] ? '启用' : '停用' ?></span></td>
                <td>
                    <?php if (in_array('product.edit', $perms, true)): ?>
                        <a class="btn btn-sm btn-outline" href="/product/edit/<?= (int) $it['id'] ?>">编辑</a>
                        <form method="post" action="/product/delete/<?= (int) $it['id'] ?>" style="display:inline"
                              onsubmit="return confirm('确认删除该产品？')">
                            <button class="btn btn-sm btn-danger" type="submit">删除</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/../layout/footer.php'; ?>
