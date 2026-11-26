<?php include __DIR__ . '/../layout/header.php';
$isEdit = !empty($item);
$action = $isEdit ? '/room-type/update/' . (int) $item['id'] : '/room-type/save';
?>
<div class="card" style="max-width:560px">
    <div class="card-head"><h3><?= $isEdit ? '编辑房间类型' : '新增房间类型' ?></h3></div>
    <div class="card-body">
        <form method="post" action="<?= $action ?>">
            <div class="field"><label>类型名称 *</label><input type="text" name="name" value="<?= crm_escape($item['name'] ?? '') ?>" required placeholder="如 大包"></div>
            <div class="field"><label>备注</label><textarea name="note"><?= crm_escape($item['note'] ?? '') ?></textarea></div>
            <div class="field">
                <label>状态</label>
                <select name="is_active">
                    <option value="1" <?= ($item['is_active'] ?? 1) ? 'selected' : '' ?>>启用</option>
                    <option value="0" <?= isset($item['is_active']) && !$item['is_active'] ? 'selected' : '' ?>>停用</option>
                </select>
            </div>
            <button class="btn" type="submit">保存</button>
            <a class="btn btn-outline" href="/room-type">返回</a>
        </form>
    </div>
</div>
<?php include __DIR__ . '/../layout/footer.php'; ?>
