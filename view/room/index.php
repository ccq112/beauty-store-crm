<?php include __DIR__ . '/../layout/header.php'; ?>
<div class="card">
    <div class="card-head">
        <h3>房间列表</h3>
        <div style="display:flex;gap:8px">
            <?php if (in_array('room.edit', $perms, true)): ?>
                <a class="btn btn-outline btn-sm" href="/room-type">房间类型管理</a>
                <a class="btn" href="/room/create">+ 新增房间</a>
            <?php endif; ?>
        </div>
    </div>
    <div class="card-body" style="border-bottom:1px solid var(--border)">
        <form method="get" class="form-row" style="align-items:flex-end">
            <div class="field" style="max-width:200px">
                <label>按类型筛选</label>
                <select name="type_id">
                    <option value="">全部</option>
                    <?php foreach ($types as $t): ?>
                        <option value="<?= (int) $t['id'] ?>" <?= $typeId === (int) $t['id'] ? 'selected' : '' ?>><?= crm_escape($t['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field" style="max-width:120px"><button class="btn" type="submit">筛选</button></div>
        </form>
    </div>
    <?php if (empty($list)): ?>
        <div class="empty">暂无房间，先去「房间类型」建类型，再新增房间</div>
    <?php else: ?>
    <table class="grid">
        <thead><tr><th>ID</th><th>名称</th><th>类型</th><th>容纳人数</th><th>状态</th><th>备注</th><th>操作</th></tr></thead>
        <tbody>
        <?php
        $badge = ['available' => 'badge-green', 'occupied' => 'badge-yellow', 'cleaning' => 'badge-yellow', 'disabled' => 'badge-gray'];
        foreach ($list as $it): ?>
            <tr>
                <td><?= (int) $it['id'] ?></td>
                <td><?= crm_escape($it['name']) ?></td>
                <td><?= crm_escape($it['type_name'] ?? '-') ?></td>
                <td><?= (int) $it['capacity'] ?></td>
                <td><span class="badge <?= $badge[$it['status']] ?? 'badge-gray' ?>"><?= $statusMap[$it['status']] ?? $it['status'] ?></span></td>
                <td><?= crm_escape($it['note']) ?></td>
                <td>
                    <?php if (in_array('room.edit', $perms, true)): ?>
                        <a class="btn btn-sm btn-outline" href="/room/edit/<?= (int) $it['id'] ?>">编辑</a>
                        <form method="post" action="/room/delete/<?= (int) $it['id'] ?>" style="display:inline"
                              onsubmit="return confirm('确认删除该房间？')">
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
