<?php include __DIR__ . '/../layout/header.php'; ?>

<div class="card">
    <div class="card-head">
        <h3>员工列表</h3>
        <?php if (in_array('staff.edit', $perms, true)): ?>
            <a class="btn" href="/staff/create">+ 新增员工</a>
        <?php endif; ?>
    </div>
    <div class="card-body" style="border-bottom:1px solid var(--border)">
        <form method="get" class="form-row" style="align-items:flex-end">
            <div class="field" style="max-width:220px">
                <label>姓名 / 手机</label>
                <input type="text" name="kw" value="<?= crm_escape($kw) ?>" placeholder="搜索">
            </div>
            <div class="field" style="max-width:120px">
                <button class="btn" type="submit">搜索</button>
            </div>
        </form>
    </div>
    <?php if (empty($list)): ?>
        <div class="empty">暂无员工，点右上角「新增员工」开始</div>
    <?php else: ?>
    <table class="grid">
        <thead>
            <tr><th>ID</th><th>姓名</th><th>手机</th><th>类型</th><th>状态</th><th>登录账号</th><th>操作</th></tr>
        </thead>
        <tbody>
        <?php
        $statusMap = ['active' => ['在职', 'badge-green'], 'leave' => ['休假', 'badge-yellow'], 'left' => ['离职', 'badge-gray']];
        foreach ($list as $it):
            $s = $statusMap[$it['status']] ?? [$it['status'], 'badge-gray'];
        ?>
            <tr>
                <td><?= (int) $it['id'] ?></td>
                <td><?= crm_escape($it['name']) ?></td>
                <td><?= crm_escape($it['phone']) ?></td>
                <td><?= crm_escape($it['role_name'] ?? '未分配') ?></td>
                <td><span class="badge <?= $s[1] ?>"><?= $s[0] ?></span></td>
                <td>
                    <?php if ($it['username']): ?>
                        <?= crm_escape($it['username']) ?>
                        <?php if (!$it['user_active']): ?><span class="badge badge-gray">停用</span><?php endif; ?>
                    <?php else: ?><span class="badge badge-gray">无账号</span><?php endif; ?>
                </td>
                <td>
                    <?php if (in_array('staff.edit', $perms, true)): ?>
                        <a class="btn btn-sm btn-outline" href="/staff/edit/<?= (int) $it['id'] ?>">编辑</a>
                        <form method="post" action="/staff/delete/<?= (int) $it['id'] ?>" style="display:inline"
                              onsubmit="return confirm('确认删除该员工？')">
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
