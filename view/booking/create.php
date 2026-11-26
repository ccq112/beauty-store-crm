<?php include __DIR__ . '/../layout/header.php'; ?>
<div class="card">
    <div class="card-head"><h3>新建服务单</h3></div>
    <div class="card-body">
        <form method="post" action="/booking/save">
            <div class="form-row">
                <div class="field">
                    <label>客户 <span style="color:var(--danger)">*</span></label>
                    <select name="customer_id" required>
                        <option value="">请选择</option>
                        <?php foreach ($customers as $c): ?>
                            <option value="<?= (int) $c['id'] ?>" <?= $customerId === (int) $c['id'] ? 'selected' : '' ?>>
                                <?= crm_escape($c['name']) ?><?= $c['phone'] ? '（' . crm_escape($c['phone']) . '）' : '' ?>
                                · 余额¥<?= crm_money($c['balance_cents']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (empty($customers)): ?>
                        <div class="hint" style="color:var(--danger)">还没有客户，先去客户档案新增</div>
                    <?php endif; ?>
                </div>
                <div class="field">
                    <label>主服务员工</label>
                    <select name="staff_id">
                        <option value="">未指定</option>
                        <?php foreach ($staffs as $s): ?>
                            <option value="<?= (int) $s['id'] ?>"><?= crm_escape($s['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label>房间</label>
                    <select name="room_id">
                        <option value="">不占房间</option>
                        <?php foreach ($rooms as $r): ?>
                            <option value="<?= (int) $r['id'] ?>">
                                <?= crm_escape($r['name']) ?><?= $r['type_name'] ? '（' . crm_escape($r['type_name']) . '）' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="hint">房间有排期冲突时会在提交时拦截并提示占用单号</div>
                </div>
                <div class="field">
                    <label>开始时间</label>
                    <input type="datetime-local" name="start_at" required value="<?= crm_escape(str_replace(' ', 'T', $defaultStart)) ?>">
                </div>
                <div class="field">
                    <label>状态</label>
                    <select name="status">
                        <option value="booked">已预约</option>
                        <option value="arrived">已到店</option>
                        <option value="serving">服务中</option>
                    </select>
                </div>
            </div>

            <div class="field">
                <label>服务项目（可多选，系统按总时长自动排结束时间）</label>
                <?php
                $curCat = null;
                foreach ($services as $sv):
                    if ($sv['category'] !== $curCat):
                        $curCat = $sv['category'];
                ?>
                    <div style="margin-top:8px;font-weight:600;color:var(--muted)"><?= crm_escape($curCat ?: '未分类') ?></div>
                <?php endif; ?>
                    <label style="display:inline-block;min-width:220px;font-weight:400">
                        <input type="checkbox" name="service_item_ids[]" value="<?= (int) $sv['id'] ?>">
                        <?= crm_escape($sv['name']) ?>
                        <span style="color:var(--muted)">¥<?= crm_money($sv['price_cents']) ?> / <?= (int) $sv['duration_min'] ?>分钟</span>
                    </label>
                <?php endforeach; ?>
                <?php if (empty($services)): ?>
                    <div class="hint" style="color:var(--danger)">还没有服务项目，先去「服务项目」添加</div>
                <?php endif; ?>
            </div>

            <div class="field">
                <label>备注</label>
                <textarea name="note" rows="2"></textarea>
            </div>

            <div style="margin-top:16px">
                <button class="btn btn-success" type="submit">创建</button>
                <a class="btn btn-outline" href="/booking">返回</a>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>
