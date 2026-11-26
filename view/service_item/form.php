<?php include __DIR__ . '/../layout/header.php';
$isEdit = !empty($item);
$action = $isEdit ? '/service-item/update/' . (int) $item['id'] : '/service-item/save';
?>
<div class="card" style="max-width:640px">
    <div class="card-head"><h3><?= $isEdit ? '编辑服务项目' : '新增服务项目' ?></h3></div>
    <div class="card-body">
        <form method="post" action="<?= $action ?>">
            <div class="form-row">
                <div class="field"><label>项目名称 *</label><input type="text" name="name" value="<?= crm_escape($item['name'] ?? '') ?>" required placeholder="如 深层清洁"></div>
                <div class="field"><label>分类</label><input type="text" name="category" value="<?= crm_escape($item['category'] ?? '') ?>" placeholder="如 美容 / 美发"></div>
            </div>
            <div class="form-row">
                <div class="field"><label>时长（分钟）</label><input type="number" name="duration_min" min="0" value="<?= (int) ($item['duration_min'] ?? 0) ?>"></div>
                <div class="field">
                    <label>价格（元）*</label>
                    <input type="text" name="price" value="<?= crm_yuan($item['price_cents'] ?? 0) ?>" required>
                    <div class="hint">改价会写金额修改日志</div>
                </div>
                <div class="field">
                    <label>状态</label>
                    <select name="is_active">
                        <option value="1" <?= ($item['is_active'] ?? 1) ? 'selected' : '' ?>>在售</option>
                        <option value="0" <?= isset($item['is_active']) && !$item['is_active'] ? 'selected' : '' ?>>停用</option>
                    </select>
                </div>
            </div>
            <button class="btn" type="submit">保存</button>
            <a class="btn btn-outline" href="/service-item">返回</a>
        </form>
    </div>
</div>
<?php include __DIR__ . '/../layout/footer.php'; ?>
