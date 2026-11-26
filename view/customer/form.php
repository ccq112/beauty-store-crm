<?php include __DIR__ . '/../layout/header.php'; ?>
<?php
$isEdit = !empty($item);
$action = $isEdit ? '/customer/update/' . (int) $item['id'] : '/customer/save';
$gender = $isEdit ? (string) $item['gender'] : '';
$tagArr = $isEdit ? array_filter(explode(',', (string) $item['tags'])) : [];
?>
<div class="card">
    <div class="card-head"><h3><?= $isEdit ? '编辑客户' : '新增客户' ?></h3></div>
    <div class="card-body">
        <form method="post" action="<?= $action ?>">
            <div class="form-row">
                <div class="field">
                    <label>姓名 <span style="color:var(--danger)">*</span></label>
                    <input type="text" name="name" required value="<?= crm_escape($item['name'] ?? '') ?>">
                </div>
                <div class="field">
                    <label>手机号</label>
                    <input type="text" name="phone" value="<?= crm_escape($item['phone'] ?? '') ?>" placeholder="留空表示未登记">
                    <div class="hint">手机号在客户中唯一，重复会被拦截</div>
                </div>
                <div class="field">
                    <label>性别</label>
                    <select name="gender">
                        <option value="">未填</option>
                        <option value="female" <?= $gender === 'female' ? 'selected' : '' ?>>女</option>
                        <option value="male" <?= $gender === 'male' ? 'selected' : '' ?>>男</option>
                    </select>
                </div>
                <div class="field">
                    <label>生日</label>
                    <input type="date" name="birthday" value="<?= crm_escape($item['birthday'] ?? '') ?>">
                </div>
            </div>
            <div class="form-row">
                <div class="field">
                    <label>来源</label>
                    <input type="text" name="source" value="<?= crm_escape($item['source'] ?? '') ?>" placeholder="如：美团/老客介绍/路过">
                </div>
                <div class="field">
                    <label>归属顾问（销售归属，按此记顾问提成）</label>
                    <select name="advisor_staff_id">
                        <option value="">未指定</option>
                        <?php foreach ($staffs as $st): ?>
                            <option value="<?= (int) $st['id'] ?>"
                                <?= (int) ($item['advisor_staff_id'] ?? 0) === (int) $st['id'] ? 'selected' : '' ?>>
                                <?= crm_escape($st['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label>指定美容师（服务偏好）</label>
                    <select name="preferred_staff_id">
                        <option value="">未指定</option>
                        <?php foreach ($staffs as $st): ?>
                            <option value="<?= (int) $st['id'] ?>"
                                <?= (int) ($item['preferred_staff_id'] ?? 0) === (int) $st['id'] ? 'selected' : '' ?>>
                                <?= crm_escape($st['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label>标签</label>
                    <input type="text" name="tags" value="<?= crm_escape(implode(',', $tagArr)) ?>" placeholder="逗号分隔，如：敏感肌,高消费">
                </div>
            </div>
            <div class="field">
                <label>备注</label>
                <textarea name="note" rows="3" placeholder="肤质/发质、禁忌、偏好等"><?= crm_escape($item['note'] ?? '') ?></textarea>
            </div>
            <div style="margin-top:16px">
                <button class="btn btn-success" type="submit">保存</button>
                <a class="btn btn-outline" href="/customer">返回</a>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>
