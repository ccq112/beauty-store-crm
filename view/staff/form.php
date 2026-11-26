<?php include __DIR__ . '/../layout/header.php';
$isEdit = !empty($item);
$action = $isEdit ? '/staff/update/' . (int) $item['id'] : '/staff/save';
$account = $account ?? null;
?>
<div class="card">
    <div class="card-head"><h3><?= $isEdit ? '编辑员工' : '新增员工' ?></h3></div>
    <div class="card-body">
        <form method="post" action="<?= $action ?>">
            <div class="form-row">
                <div class="field"><label>姓名 *</label><input type="text" name="name" value="<?= crm_escape($item['name'] ?? '') ?>" required></div>
                <div class="field"><label>手机</label><input type="text" name="phone" value="<?= crm_escape($item['phone'] ?? '') ?>"></div>
                <div class="field">
                    <label>员工类型</label>
                    <select name="role_type_id">
                        <option value="">未分配</option>
                        <?php foreach ($roles as $r): ?>
                            <option value="<?= (int) $r['id'] ?>" <?= (int) ($item['role_type_id'] ?? 0) === (int) $r['id'] ? 'selected' : '' ?>>
                                <?= crm_escape($r['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label>状态</label>
                    <select name="status">
                        <?php foreach (['active' => '在职', 'leave' => '休假', 'left' => '离职'] as $k => $v): ?>
                            <option value="<?= $k ?>" <?= ($item['status'] ?? 'active') === $k ? 'selected' : '' ?>><?= $v ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-row">
                <div class="field"><label>入职日期</label><input type="date" name="hire_date" value="<?= crm_escape($item['hire_date'] ?? '') ?>"></div>
                <div class="field"><label>备注</label><textarea name="note"><?= crm_escape($item['note'] ?? '') ?></textarea></div>
            </div>

            <div class="card-head" style="margin:0 0 14px;border-bottom:1px solid var(--border);padding-left:0">
                <h3 style="font-size:14px">登录账号（可选）</h3>
            </div>
            <div class="form-row">
                <div class="field">
                    <label>登录用户名</label>
                    <input type="text" name="account_username" value="<?= crm_escape($account['username'] ?? '') ?>">
                    <div class="hint">留空=不创建登录账号</div>
                </div>
                <div class="field">
                    <label>登录密码</label>
                    <input type="password" name="account_password">
                    <div class="hint"><?= $account ? '留空=不修改密码' : '新建账号必填' ?></div>
                </div>
            </div>

            <button class="btn" type="submit">保存</button>
            <a class="btn btn-outline" href="/staff">返回</a>
        </form>
    </div>
</div>
<?php include __DIR__ . '/../layout/footer.php'; ?>
