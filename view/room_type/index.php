<?php include __DIR__ . '/../layout/header.php'; ?>
<div class="card" style="max-width:720px">
    <div class="card-head">
        <h3>房间类型</h3>
        <a class="btn btn-outline btn-sm" href="/room-type/create">+ 新增类型</a>
    </div>
    <div class="card-body" style="padding-bottom:6px;border-bottom:1px solid var(--border)">
        <div class="hint">类型名称自由配置，如：大包、中包、向阳、双人雅座、VIP室……</div>
    </div>
    <?php if (empty($list)): ?>
        <div class="empty">暂无房间类型</div>
    <?php else: ?>
    <table class="grid">
        <thead><tr><th>ID</th><th>类型名称</th><th>房间数</th><th>状态</th><th>备注</th><th>操作</th></tr></thead>
        <tbody>
        <?php foreach ($list as $it): ?>
            <tr>
                <td><?= (int) $it['id'] ?></td>
                <td><?= crm_escape($it['name']) ?></td>
                <td><?= (int) $it['room_count'] ?></td>
                <td><span class="badge <?= $it['is_active'] ? 'badge-green' : 'badge-gray' ?>"><?= $it['is_active'] ? '启用' : '停用' ?></span></td>
                <td><?= crm_escape($it['note']) ?></td>
                <td>
                    <a class="btn btn-sm btn-outline" href="/room-type/edit/<?= (int) $it['id'] ?>">编辑</a>
                    <form method="post" action="/room-type/delete/<?= (int) $it['id'] ?>" style="display:inline"
                          onsubmit="return confirm('确认删除该类型？')">
                        <button class="btn btn-sm btn-danger" type="submit">删除</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/../layout/footer.php'; ?>
