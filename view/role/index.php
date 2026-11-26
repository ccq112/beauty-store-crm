<?php include __DIR__ . '/../layout/header.php'; ?>
<div class="card" style="max-width:900px">
    <div class="card-head">
        <h3>角色列表</h3>
        <?php if (in_array('role.edit', $perms, true)): ?>
        <form method="post" action="/role/save" class="form-row" style="align-items:flex-end;margin:0">
            <div class="field" style="margin:0"><input type="text" name="name" placeholder="新角色名称" required></div>
            <div class="field" style="margin:0;max-width:100px"><button class="btn" type="submit">新增</button></div>
        </form>
        <?php endif; ?>
    </div>
    <div class="card-body">
        <?php if (empty($roles)): ?>
            <div class="empty">暂无角色</div>
        <?php else: ?>
            <div style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:14px">
                <?php foreach ($roles as $r): ?>
                    <a class="btn btn-sm <?= ($current && $current['id'] == $r['id']) ? '' : 'btn-outline' ?>"
                       href="/role/<?= (int) $r['id'] ?>">
                        <?= crm_escape($r['name']) ?><?= $r['is_system'] ? '（内置）' : '' ?>
                    </a>
                <?php endforeach; ?>
            </div>

            <?php if ($current): ?>
            <form method="post" action="/role/update/<?= (int) $current['id'] ?>">
                <div class="field">
                    <label>角色名称</label>
                    <input type="text" name="name" value="<?= crm_escape($current['name']) ?>" style="max-width:260px">
                </div>
                <div class="field">
                    <label>权限点</label>
                    <?php
                    $groups = [];
                    foreach ($dict as $key => $meta) {
                        $groups[$meta['group']][] = ['key' => $key, 'label' => $meta['label']];
                    }
                    foreach ($groups as $group => $items):
                    ?>
                        <div style="margin-bottom:10px">
                            <div style="font-size:13px;color:var(--muted);margin-bottom:4px"><?= crm_escape($group) ?></div>
                            <div class="perms">
                                <?php foreach ($items as $p): ?>
                                    <label>
                                        <input type="checkbox" name="perms[]" value="<?= crm_escape($p['key']) ?>"
                                            <?= in_array($p['key'], $current['permission_list'], true) ? 'checked' : '' ?>>
                                        <?= crm_escape($p['label']) ?>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php if (in_array('role.edit', $perms, true)): ?>
                    <button class="btn" type="submit">保存权限</button>
                <?php endif; ?>
                <?php if (!$current['is_system'] && in_array('role.edit', $perms, true)): ?>
                    <a class="btn btn-danger" href="javascript:void(0)"
                       onclick="if(confirm('确认删除该角色？')){document.getElementById('del-role').submit()}">删除角色</a>
                <?php endif; ?>
            </form>
            <?php if (!$current['is_system'] && in_array('role.edit', $perms, true)): ?>
                <form id="del-role" method="post" action="/role/delete/<?= (int) $current['id'] ?>" style="display:none"></form>
            <?php endif; ?>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>
<?php include __DIR__ . '/../layout/footer.php'; ?>
