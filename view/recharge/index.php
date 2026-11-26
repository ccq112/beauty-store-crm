<?php include __DIR__ . '/../layout/header.php'; ?>
<?php $canEdit = in_array('recharge.edit', $perms, true); ?>
<div class="stats">
    <div class="stat"><div class="label">充值笔数</div><div class="value"><?= count($list) ?></div></div>
    <div class="stat"><div class="label">实付合计</div><div class="value">¥<?= crm_money($totalPay) ?></div></div>
    <div class="stat"><div class="label">赠送合计</div><div class="value">¥<?= crm_money($totalGift) ?></div></div>
</div>

<?php if ($canEdit): ?>
<div class="card">
    <div class="card-head"><h3>办理充值</h3></div>
    <div class="card-body">
        <form method="post" action="/recharge/save">
            <div class="form-row">
                <div class="field" style="max-width:230px">
                    <label>客户 <span style="color:var(--danger)">*</span></label>
                    <select name="customer_id" required>
                        <option value="">请选择</option>
                        <?php foreach ($customers as $c): ?>
                            <option value="<?= (int) $c['id'] ?>" <?= $customerId === (int) $c['id'] ? 'selected' : '' ?>>
                                <?= crm_escape($c['name']) ?><?= $c['phone'] ? '（' . crm_escape($c['phone']) . '）' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field" style="max-width:150px">
                    <label>实付金额（元）</label>
                    <input type="text" name="pay_amount" required placeholder="0.00">
                </div>
                <div class="field" style="max-width:170px">
                    <label>赠送金额（元）</label>
                    <input type="text" name="gift_amount" placeholder="留空按规则自动算">
                    <div class="hint">手填优先；留空自动匹配赠送档位</div>
                </div>
                <div class="field" style="max-width:150px">
                    <label>支付方式</label>
                    <select name="pay_method">
                        <option value="cash">现金</option>
                        <option value="wechat">微信</option>
                        <option value="alipay">支付宝</option>
                        <option value="card">银行卡</option>
                        <option value="other">其他</option>
                    </select>
                </div>
                <div class="field" style="max-width:160px">
                    <label>经手员工</label>
                    <select name="staff_id">
                        <option value="">未指定</option>
                        <?php foreach ($staffs as $s): ?>
                            <option value="<?= (int) $s['id'] ?>"><?= crm_escape($s['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field" style="max-width:180px">
                    <label>备注</label>
                    <input type="text" name="note">
                </div>
                <div class="field" style="max-width:100px">
                    <button class="btn btn-success" type="submit">确认充值</button>
                </div>
            </div>
        </form>
        <?php if (!empty($rules)): ?>
        <div class="hint" style="margin-top:6px">
            当前赠送档位（后台可改）：
            <?php $t = [];
            foreach ($rules as $r) {
                $t[] = crm_escape($r['name'] ?: ('满' . crm_money($r['min_pay_amount_cents'])))
                    . '→赠¥' . ($r['gift_amount_cents'] ? crm_money($r['gift_amount_cents'])
                        : (number_format((float) $r['gift_percent'] * 100, 2) . '%'));
            }
            echo implode('　|　', $t); ?>
        </div>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-head">
        <h3>充值记录</h3>
        <?php if (in_array('settings.edit', $perms, true)): ?>
            <a class="btn btn-sm btn-outline" href="/gift-rule">配置赠送档位</a>
        <?php endif; ?>
    </div>
    <div class="card-body" style="border-bottom:1px solid var(--border)">
        <form method="get" class="form-row" style="align-items:flex-end">
            <div class="field" style="max-width:200px">
                <label>客户姓名 / 手机</label>
                <input type="text" name="kw" value="<?= crm_escape($kw) ?>" placeholder="搜索">
            </div>
            <div class="field" style="max-width:100px"><button class="btn" type="submit">搜索</button></div>
        </form>
    </div>
    <?php if (empty($list)): ?>
        <div class="empty">还没有充值记录</div>
    <?php else: ?>
    <table class="grid">
        <thead>
            <tr><th>单号</th><th>时间</th><th>客户</th><th>手机</th><th>实付</th><th>赠送</th><th>赠送档位</th><th>支付</th><th>经手</th><th>备注</th></tr>
        </thead>
        <tbody>
        <?php foreach ($list as $r): ?>
            <tr>
                <td>#<?= (int) $r['id'] ?></td>
                <td><?= crm_escape($r['created_at']) ?></td>
                <td><a href="/customer/show/<?= (int) $r['customer_id'] ?>"><?= crm_escape($r['customer_name']) ?></a></td>
                <td><?= crm_escape($r['phone']) ?></td>
                <td style="font-weight:600">¥<?= crm_money($r['pay_amount_cents']) ?></td>
                <td style="color:var(--danger)">¥<?= crm_money($r['gift_amount_cents']) ?></td>
                <td><?= crm_escape($r['gift_rule_name'] ?? '') ?></td>
                <td><?= crm_escape($r['pay_method']) ?></td>
                <td><?= crm_escape($r['staff_name'] ?? '') ?></td>
                <td><?= crm_escape($r['note']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>
