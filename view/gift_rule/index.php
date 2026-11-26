<?php include __DIR__ . '/../layout/header.php'; ?>
<div class="card">
    <div class="card-head"><h3>新增赠送档位</h3></div>
    <div class="card-body">
        <form method="post" action="/gift-rule/save">
            <div class="form-row" style="align-items:flex-end">
                <div class="field" style="max-width:190px">
                    <label>档位名称 <span style="color:var(--danger)">*</span></label>
                    <input type="text" name="name" required placeholder="如：充1000送200">
                </div>
                <div class="field" style="max-width:150px">
                    <label>充值门槛（元）</label>
                    <input type="text" name="min_pay_amount" value="0" placeholder="0.00">
                </div>
                <div class="field" style="max-width:150px">
                    <label>固定赠送（元）</label>
                    <input type="text" name="gift_amount" placeholder="留空则按比例">
                </div>
                <div class="field" style="max-width:150px">
                    <label>比例赠送（%）</label>
                    <input type="text" name="gift_percent" placeholder="如 10 表示 10%">
                </div>
                <div class="field" style="max-width:110px">
                    <label>排序</label>
                    <input type="text" name="sort_order" value="0">
                </div>
                <div class="field" style="max-width:100px">
                    <button class="btn btn-success" type="submit">新增</button>
                </div>
            </div>
            <div class="hint">固定赠送优先级高于比例赠送；命中规则 = 在门槛 ≤ 实付金额的档位里取门槛最高的那一档</div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-head"><h3>已有档位</h3></div>
    <?php if (empty($list)): ?>
        <div class="empty">还没有配置档位</div>
    <?php else: ?>
    <div class="card-body">
        <?php foreach ($list as $r): ?>
        <form method="post" action="/gift-rule/update/<?= (int) $r['id'] ?>" class="form-row"
              style="align-items:flex-end;border-bottom:1px dashed var(--border);padding:10px 0">
            <div class="field" style="max-width:190px">
                <label>档位名称</label>
                <input type="text" name="name" value="<?= crm_escape($r['name']) ?>">
            </div>
            <div class="field" style="max-width:130px">
                <label>充值门槛（元）</label>
                <input type="text" name="min_pay_amount" value="<?= crm_yuan($r['min_pay_amount_cents']) ?>">
            </div>
            <div class="field" style="max-width:130px">
                <label>固定赠送（元）</label>
                <input type="text" name="gift_amount" placeholder="留空=按比例"
                       value="<?= $r['gift_amount_cents'] === null ? '' : crm_yuan($r['gift_amount_cents']) ?>">
            </div>
            <div class="field" style="max-width:130px">
                <label>比例赠送（%）</label>
                <input type="text" name="gift_percent" placeholder="%"
                       value="<?= $r['gift_percent'] === null ? '' : number_format((float) $r['gift_percent'] * 100, 2) ?>">
            </div>
            <div class="field" style="max-width:90px">
                <label>排序</label>
                <input type="text" name="sort_order" value="<?= (int) $r['sort_order'] ?>">
            </div>
            <div class="field" style="max-width:100px">
                <label>启用</label>
                <select name="is_active">
                    <option value="1" <?= $r['is_active'] ? 'selected' : '' ?>>启用</option>
                    <option value="0" <?= !$r['is_active'] ? 'selected' : '' ?>>停用</option>
                </select>
            </div>
            <div class="field" style="max-width:80px"><button class="btn btn-success btn-sm" type="submit">保存</button></div>
            <div class="field" style="max-width:80px">
                <button class="btn btn-danger btn-sm" type="submit" formaction="/gift-rule/delete/<?= (int) $r['id'] ?>"
                        formmethod="post" onclick="return confirm('删除该档位？已发生的充值不受影响')">删除</button>
            </div>
        </form>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>
<div style="margin:16px 0"><a class="btn btn-outline" href="/recharge">返回充值</a></div>

<?php include __DIR__ . '/../layout/footer.php'; ?>
