<?php include __DIR__ . '/../layout/header.php'; ?>
<?php $canEdit = in_array('commission.edit', $perms, true); ?>

<?php if ($canEdit): ?>
<div class="card">
    <div class="card-head"><h3>新增规则</h3></div>
    <div class="card-body">
        <form method="post" action="/commission/save">
            <div class="form-row" style="align-items:flex-end">
                <div class="field" style="max-width:190px">
                    <label>适用场景 <span style="color:var(--danger)">*</span></label>
                    <select name="scope" required>
                        <?php foreach ($scopeMap as $k => $v): ?>
                            <option value="<?= crm_escape($k) ?>"><?= crm_escape($v) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field" style="max-width:120px">
                    <label>提成比例（%）</label>
                    <input type="text" name="rate" required placeholder="如 15 表示 15%">
                </div>
                <div class="field" style="max-width:140px">
                    <label>指定员工</label>
                    <select name="staff_id">
                        <option value="">不限</option>
                        <?php foreach ($staffs as $s): ?>
                            <option value="<?= (int) $s['id'] ?>"><?= crm_escape($s['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field" style="max-width:140px">
                    <label>适用角色</label>
                    <select name="role_type_id">
                        <option value="">不限</option>
                        <?php foreach ($roles as $r): ?>
                            <option value="<?= (int) $r['id'] ?>"><?= crm_escape($r['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field" style="max-width:150px">
                    <label>指定服务项目</label>
                    <select name="service_item_id">
                        <option value="">不限</option>
                        <?php foreach ($services as $sv): ?>
                            <option value="<?= (int) $sv['id'] ?>"><?= crm_escape($sv['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field" style="max-width:140px">
                    <label>适用分类</label>
                    <select name="category">
                        <option value="">不限</option>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= crm_escape($c) ?>"><?= crm_escape($c) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field" style="max-width:100px">
                    <label>优先级</label>
                    <input type="text" name="priority" value="0">
                </div>
                <div class="field" style="max-width:90px">
                    <button class="btn btn-success" type="submit">新增</button>
                </div>
            </div>
            <div class="hint">
                匹配顺序：优先级降序 → 具体程度降序（员工+项目 &gt; 员工+分类 &gt; 项目 &gt; 分类 &gt; 角色 &gt; 全局）。
                新规则只对之后的服务单生效，历史提成按当初的规则快照，不受影响。
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-head">
        <h3>现有规则</h3>
        <a class="btn btn-sm btn-outline" href="/commission/summary">月度汇总 / 导出</a>
    </div>
    <?php if (empty($rules)): ?>
        <div class="empty">还没有配置规则</div>
    <?php else: ?>
    <div class="card-body">
        <?php foreach ($rules as $r): ?>
        <form method="post" action="/commission/update/<?= (int) $r['id'] ?>" class="form-row"
              style="align-items:flex-end;border-bottom:1px dashed var(--border);padding:10px 0">
            <div class="field" style="max-width:180px">
                <label>场景</label>
                <select name="scope">
                    <?php foreach ($scopeMap as $k => $v): ?>
                        <option value="<?= crm_escape($k) ?>" <?= $r['scope'] === $k ? 'selected' : '' ?>><?= crm_escape($v) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field" style="max-width:100px">
                <label>比例%</label>
                <input type="text" name="rate" value="<?= number_format((float) $r['rate'] * 100, 2) ?>">
            </div>
            <div class="field" style="max-width:130px">
                <label>员工</label>
                <select name="staff_id">
                    <option value="">不限</option>
                    <?php foreach ($staffs as $s): ?>
                        <option value="<?= (int) $s['id'] ?>" <?= (int) $r['staff_id'] === (int) $s['id'] ? 'selected' : '' ?>><?= crm_escape($s['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field" style="max-width:130px">
                <label>角色</label>
                <select name="role_type_id">
                    <option value="">不限</option>
                    <?php foreach ($roles as $ro): ?>
                        <option value="<?= (int) $ro['id'] ?>" <?= (int) $r['role_type_id'] === (int) $ro['id'] ? 'selected' : '' ?>><?= crm_escape($ro['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field" style="max-width:140px">
                <label>服务项目</label>
                <select name="service_item_id">
                    <option value="">不限</option>
                    <?php foreach ($services as $sv): ?>
                        <option value="<?= (int) $sv['id'] ?>" <?= (int) $r['service_item_id'] === (int) $sv['id'] ? 'selected' : '' ?>><?= crm_escape($sv['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field" style="max-width:120px">
                <label>分类</label>
                <select name="category">
                    <option value="">不限</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= crm_escape($c) ?>" <?= (string) $r['category'] === (string) $c ? 'selected' : '' ?>><?= crm_escape($c) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field" style="max-width:80px">
                <label>优先级</label>
                <input type="text" name="priority" value="<?= (int) $r['priority'] ?>">
            </div>
            <div class="field" style="max-width:90px">
                <label>启用</label>
                <select name="is_active">
                    <option value="1" <?= $r['is_active'] ? 'selected' : '' ?>>启用</option>
                    <option value="0" <?= !$r['is_active'] ? 'selected' : '' ?>>停用</option>
                </select>
            </div>
            <?php if ($canEdit): ?>
            <div class="field" style="max-width:70px"><button class="btn btn-success btn-sm" type="submit">保存</button></div>
            <div class="field" style="max-width:70px">
                <button class="btn btn-danger btn-sm" type="submit" formaction="/commission/delete/<?= (int) $r['id'] ?>"
                        formmethod="post" onclick="return confirm('删除该规则？历史提成不受影响')">删除</button>
            </div>
            <?php endif; ?>
        </form>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>
