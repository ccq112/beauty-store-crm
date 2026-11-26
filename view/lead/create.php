<?php include __DIR__ . '/../layout/header.php'; ?>
<div class="card">
    <div class="card-head"><h3>新增线索</h3></div>
    <div class="card-body">
        <form method="post" action="/lead/save">
            <div class="form-row">
                <div class="field">
                    <label>姓名 <span style="color:var(--danger)">*</span></label>
                    <input type="text" name="name" required>
                </div>
                <div class="field">
                    <label>手机号</label>
                    <input type="text" name="phone">
                </div>
                <div class="field">
                    <label>来源</label>
                    <input type="text" name="source" placeholder="如：美团 / 老客介绍 / 路过">
                </div>
                <div class="field">
                    <label>意向等级</label>
                    <select name="intent_level">
                        <?php foreach ($intentMap as $k => $v): ?>
                            <option value="<?= crm_escape($k) ?>" <?= $k === 'middle' ? 'selected' : '' ?>><?= $v[0] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label>状态</label>
                    <select name="status">
                        <?php foreach ($statusMap as $k => $v): ?>
                            <option value="<?= crm_escape($k) ?>" <?= $k === 'new' ? 'selected' : '' ?>><?= $v[0] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label>归属员工</label>
                    <select name="owner_staff_id">
                        <option value="">未分配</option>
                        <?php foreach ($staffs as $s): ?>
                            <option value="<?= (int) $s['id'] ?>"><?= crm_escape($s['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="field">
                <label>备注</label>
                <textarea name="note" rows="3" placeholder="需求、预算、顾虑……"></textarea>
            </div>
            <div style="margin-top:16px">
                <button class="btn btn-success" type="submit">保存</button>
                <a class="btn btn-outline" href="/lead">返回</a>
            </div>
        </form>
    </div>
</div>
<?php include __DIR__ . '/../layout/footer.php'; ?>
