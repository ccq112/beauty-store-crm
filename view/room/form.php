<?php include __DIR__ . '/../layout/header.php';
$isEdit = !empty($item);
$action = $isEdit ? '/room/update/' . (int) $item['id'] : '/room/save';
?>
<div class="card" style="max-width:720px">
    <div class="card-head"><h3><?= $isEdit ? '编辑房间' : '新增房间' ?></h3></div>
    <div class="card-body">
        <form method="post" action="<?= $action ?>">
            <div class="form-row">
                <div class="field"><label>房间名称 *</label><input type="text" name="name" value="<?= crm_escape($item['name'] ?? '') ?>" required placeholder="如 向阳01"></div>
                <div class="field">
                    <label>房间类型</label>
                    <select name="room_type_id">
                        <option value="">未指定</option>
                        <?php foreach ($types as $t): ?>
                            <option value="<?= (int) $t['id'] ?>" <?= (int) ($item['room_type_id'] ?? 0) === (int) $t['id'] ? 'selected' : '' ?>><?= crm_escape($t['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (empty($types)): ?><div class="hint">还没有房间类型，<a href="/room-type">先去建一个</a></div><?php endif; ?>
                </div>
                <div class="field"><label>容纳人数</label><input type="number" name="capacity" min="1" value="<?= (int) ($item['capacity'] ?? 1) ?>"></div>
                <div class="field">
                    <label>状态</label>
                    <select name="status">
                        <?php foreach (['available' => '可用', 'occupied' => '占用', 'cleaning' => '打扫', 'disabled' => '停用'] as $k => $v): ?>
                            <option value="<?= $k ?>" <?= ($item['status'] ?? 'available') === $k ? 'selected' : '' ?>><?= $v ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="field"><label>备注</label><textarea name="note"><?= crm_escape($item['note'] ?? '') ?></textarea></div>
            <button class="btn" type="submit">保存</button>
            <a class="btn btn-outline" href="/room">返回</a>
        </form>
    </div>
</div>
<?php include __DIR__ . '/../layout/footer.php'; ?>
