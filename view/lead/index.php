<?php include __DIR__ . '/../layout/header.php'; ?>
<?php $canEdit = in_array('lead.edit', $perms, true); ?>
<div class="stats">
    <?php foreach ($statusMap as $k => $v): if ($k === 'contacted') { continue; } ?>
    <div class="stat">
        <div class="label"><?= $v[0] ?></div>
        <div class="value"><?= (int) ($funnel[$k] ?? 0) ?></div>
    </div>
    <?php endforeach; ?>
    <div class="stat"><div class="label">当前列表</div><div class="value"><?= count($rows) ?></div></div>
</div>

<div class="card">
    <div class="card-head">
        <h3>线索列表</h3>
        <div>
            <a class="btn btn-sm btn-outline" href="/lead?scope=todo">今日待跟进</a>
            <?php if ($canEdit): ?><a class="btn btn-sm" href="/lead/create">+ 新增线索</a><?php endif; ?>
        </div>
    </div>
    <div class="card-body" style="border-bottom:1px solid var(--border)">
        <form method="get" class="form-row" style="align-items:flex-end">
            <div class="field" style="max-width:180px">
                <label>姓名 / 手机</label>
                <input type="text" name="kw" value="<?= crm_escape($kw) ?>" placeholder="搜索">
            </div>
            <div class="field" style="max-width:140px">
                <label>状态</label>
                <select name="status">
                    <option value="">全部</option>
                    <?php foreach ($statusMap as $k => $v): ?>
                        <option value="<?= crm_escape($k) ?>" <?= $status === $k ? 'selected' : '' ?>><?= $v[0] ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <input type="hidden" name="scope" value="<?= crm_escape($scope) ?>">
            <div class="field" style="max-width:90px"><button class="btn" type="submit">筛选</button></div>
            <div class="field" style="max-width:90px"><a class="btn btn-outline" href="/lead">重置</a></div>
        </form>
    </div>
    <?php if (empty($rows)): ?>
        <div class="empty"><?= $scope === 'todo' ? '今天没有待跟进的线索' : '还没有线索，点右上角「新增线索」' ?></div>
    <?php else: ?>
    <table class="grid">
        <thead>
            <tr><th>ID</th><th>姓名</th><th>手机</th><th>来源</th><th>意向</th><th>状态</th>
                <th>归属</th><th>跟进次数</th><th>下次跟进</th><th>操作</th></tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $r):
            $st = $statusMap[$r['status']] ?? [$r['status'], 'badge-gray'];
            $it = $intentMap[$r['intent_level']] ?? ['', 'badge-gray'];
            $overdue = $r['next_follow_at'] && $r['next_follow_at'] <= date('Y-m-d H:i:s');
        ?>
            <tr>
                <td>#<?= (int) $r['id'] ?></td>
                <td><a href="/lead/show/<?= (int) $r['id'] ?>"><?= crm_escape($r['name']) ?></a></td>
                <td><?= crm_escape($r['phone']) ?></td>
                <td><?= crm_escape($r['source']) ?></td>
                <td><?php if ($it[0]): ?><span class="badge <?= $it[1] ?>"><?= $it[0] ?></span><?php endif; ?></td>
                <td><span class="badge <?= $st[1] ?>"><?= $st[0] ?></span></td>
                <td><?= crm_escape($r['owner_name'] ?? '未分配') ?></td>
                <td><?= (int) $r['follow_cnt'] ?></td>
                <td>
                    <?php if ($r['next_follow_at']): ?>
                        <span style="color:<?= $overdue ? 'var(--danger)' : 'var(--muted)' ?>;font-weight:<?= $overdue ? '600' : '400' ?>">
                            <?= crm_escape($r['next_follow_at']) ?><?= $overdue ? '（已到期）' : '' ?>
                        </span>
                    <?php else: ?><span style="color:var(--muted)">无</span><?php endif; ?>
                </td>
                <td>
                    <a class="btn btn-sm btn-outline" href="/lead/show/<?= (int) $r['id'] ?>">跟进</a>
                    <?php if ($canEdit && (int) $r['customer_id'] === 0): ?>
                        <form method="post" action="/lead/convert/<?= (int) $r['id'] ?>" style="display:inline"
                              onsubmit="return confirm('转为正式客户？')">
                            <button class="btn btn-sm btn-success" type="submit">转客户</button>
                        </form>
                    <?php elseif ((int) $r['customer_id'] > 0): ?>
                        <a class="btn btn-sm btn-outline" href="/customer/show/<?= (int) $r['customer_id'] ?>">看客户</a>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>
