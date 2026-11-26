<?php include __DIR__ . '/../layout/header.php';
$isEdit = !empty($item);
$action = $isEdit ? '/product/update/' . (int) $item['id'] : '/product/save';
?>
<div class="card" style="max-width:720px">
    <div class="card-head"><h3><?= $isEdit ? '编辑产品' : '新增产品' ?></h3></div>
    <div class="card-body">
        <form method="post" action="<?= $action ?>">
            <div class="form-row">
                <div class="field"><label>产品名称 *</label><input type="text" name="name" value="<?= crm_escape($item['name'] ?? '') ?>" required></div>
                <div class="field"><label>分类</label><input type="text" name="category" value="<?= crm_escape($item['category'] ?? '') ?>" placeholder="如 洗护 / 染膏"></div>
                <div class="field"><label>规格</label><input type="text" name="spec" value="<?= crm_escape($item['spec'] ?? '') ?>" placeholder="如 500ml"></div>
            </div>
            <div class="form-row">
                <div class="field"><label>售价（元）</label><input type="text" name="price" value="<?= crm_yuan($item['price_cents'] ?? 0) ?>"></div>
                <div class="field"><label>成本价（元）</label><input type="text" name="cost_price" value="<?= crm_yuan($item['cost_price_cents'] ?? 0) ?>"></div>
                <div class="field">
                    <label><?= $isEdit ? '当前库存' : '初始库存' ?></label>
                    <input type="number" step="0.01" name="stock_qty"
                           value="<?= $isEdit ? $item['stock_qty'] : 0 ?>" <?= $isEdit ? 'disabled' : '' ?>>
                    <div class="hint"><?= $isEdit ? '编辑时不可改，请走「库存台账」入/出库' : '录入后自动生成一条入库台账' ?></div>
                </div>
                <div class="field"><label>库存预警值</label><input type="number" step="0.01" name="stock_alert_qty" value="<?= $item['stock_alert_qty'] ?? 0 ?>"></div>
            </div>
            <div class="field">
                <label>状态</label>
                <select name="is_active">
                    <option value="1" <?= ($item['is_active'] ?? 1) ? 'selected' : '' ?>>启用</option>
                    <option value="0" <?= isset($item['is_active']) && !$item['is_active'] ? 'selected' : '' ?>>停用</option>
                </select>
            </div>
            <button class="btn" type="submit">保存</button>
            <a class="btn btn-outline" href="/product">返回</a>
        </form>
    </div>
</div>
<?php include __DIR__ . '/../layout/footer.php'; ?>
