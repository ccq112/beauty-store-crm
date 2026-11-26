<?php include __DIR__ . '/../layout/header.php'; ?>
<div class="card">
    <div class="card-head">
        <h3>服务项目价目表</h3>
        <?php if (in_array('service_item.edit', $perms, true)): ?>
            <a class="btn" href="/service-item/create">+ 新增项目</a>
        <?php endif; ?>
    </div>
    <div class="card-body" style="border-bottom:1px solid var(--border)">
        <form method="get" class="form-row" style="align-items:flex-end">
            <div class="field" style="max-width:240px"><label>名称 / 分类</label><input type="text" name="kw" value="<?= crm_escape($kw) ?>"></div>
            <div class="field" style="max-width:120px"><button class="btn" type="submit">搜索</button></div>
        </form>
    </div>
    <?php if (empty($list)): ?>
        <div class="empty">还没有服务项目</div>
    <?php else: ?>
    <table class="grid">
        <thead><tr><th>ID</th><th>项目名称</th><th>分类</th><th>时长(分)</th><th>价格</th><th>状态</th><th>操作</th></tr></thead>
        <tbody>
        <?php foreach ($list as $it): ?>
            <tr>
                <td><?= (int) $it['id'] ?></td>
                <td><?= crm_escape($it['name']) ?></td>
                <td><?= crm_escape($it['category']) ?></td>
                <td><?= (int) $it['duration_min'] ?></td>
                <td>￥<?= crm_money($it['price_cents']) ?></td>
                <td><span class="badge <?= $it['is_active'] ? 'badge-green' : 'badge-gray' ?>"><?= $it['is_active'] ? '在售' : '停用' ?></span></td>
                <td>
                    <?php if (in_array('service_item.edit', $perms, true)): ?>
                        <a class="btn btn-sm btn-outline" href="/service-item/edit/<?= (int) $it['id'] ?>">编辑</a>
                        <form method="post" action="/service-item/delete/<?= (int) $it['id'] ?>" style="display:inline"
                              onsubmit="return confirm('确认删除该项目？')">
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
