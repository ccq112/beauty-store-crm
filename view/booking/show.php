<?php include __DIR__ . '/../layout/header.php'; ?>
<?php
$st = $statusMap[$item['status']] ?? [$item['status'], 'badge-gray'];
$done = $item['status'] === 'done';
$paidTotal = (int) $item['paid_balance_cents'] + (int) $item['paid_cash_cents'] + (int) $item['paid_other_cents'];
?>
<div class="stats">
    <div class="stat"><div class="label">应收金额</div><div class="value">¥<?= crm_money($item['total_amount_cents']) ?></div></div>
    <div class="stat"><div class="label">客户储值余额</div><div class="value">¥<?= crm_money($item['balance_cents']) ?></div></div>
    <div class="stat"><div class="label">状态</div><div class="value"><span class="badge <?= $st[1] ?>"><?= $st[0] ?></span></div></div>
    <div class="stat"><div class="label">时间</div><div class="value" style="font-size:15px"><?= crm_escape($item['start_at']) ?> ~ <?= crm_escape(substr((string) $item['end_at'], 11, 5)) ?></div></div>
</div>

<div class="card">
    <div class="card-head">
        <h3>#<?= (int) $item['id'] ?> <?= crm_escape($item['customer_name']) ?> <?= crm_escape($item['customer_phone']) ?></h3>
        <div>
            <a class="btn btn-sm btn-outline" href="/customer/show/<?= (int) $item['customer_id'] ?>">客户档案</a>
            <a class="btn btn-sm btn-outline" href="/booking">返回看板</a>
        </div>
    </div>
    <div class="card-body">
        <div class="form-row">
            <div class="field"><label>房间</label>
                <div><?= crm_escape($item['room_name'] ?? '未占用') ?></div>
            </div>
            <div class="field"><label>主服务员工</label>
                <div><?= crm_escape($item['staff_name'] ?? '未指定') ?></div>
            </div>
            <div class="field"><label>备注</label>
                <div><?= nl2br(crm_escape($item['note'])) ?></div>
            </div>
        </div>

        <?php if (in_array('booking.edit', $perms, true) && !$done && $item['status'] !== 'canceled'): ?>
        <div class="form-row" style="margin-top:10px;align-items:flex-end">
            <form method="post" action="/booking/mark/<?= (int) $item['id'] ?>" style="display:contents">
                <div class="field" style="max-width:150px">
                    <label>状态流转</label>
                    <select name="status">
                        <option value="booked" <?= $item['status'] === 'booked' ? 'selected' : '' ?>>已预约</option>
                        <option value="arrived" <?= $item['status'] === 'arrived' ? 'selected' : '' ?>>已到店</option>
                        <option value="serving" <?= $item['status'] === 'serving' ? 'selected' : '' ?>>服务中</option>
                    </select>
                </div>
                <div class="field" style="max-width:90px"><button class="btn" type="submit">更新</button></div>
            </form>
            <form method="post" action="/booking/change-room/<?= (int) $item['id'] ?>" style="display:contents">
                <div class="field" style="max-width:170px">
                    <label>换房间</label>
                    <select name="room_id">
                        <option value="">不占房间</option>
                        <?php foreach ($rooms as $r): ?>
                            <option value="<?= (int) $r['id'] ?>" <?= (int) $item['room_id'] === (int) $r['id'] ? 'selected' : '' ?>><?= crm_escape($r['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field" style="max-width:90px"><button class="btn btn-outline" type="submit">更换</button></div>
            </form>
        </div>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <div class="card-head"><h3>消费明细</h3></div>
    <?php if (empty($items)): ?>
        <div class="empty">还没有消费明细，从下面加服务项目或产品</div>
    <?php else: ?>
    <table class="grid">
        <thead>
            <tr>
                <th>类型</th><th>名称</th><th>经手员工</th><th>单价</th><th>数量</th>
                <th>小计</th>
                <?php if (in_array('booking.edit', $perms, true) && !$done): ?><th>改金额</th><th>操作</th><?php endif; ?>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($items as $it): ?>
            <tr>
                <td><span class="badge <?= $it['item_type'] === 'product' ? 'badge-yellow' : 'badge-gray' ?>">
                    <?= $it['item_type'] === 'product' ? '产品' : '服务' ?></span></td>
                <td><?= crm_escape($it['item_name']) ?></td>
                <td><?= crm_escape($it['staff_name'] ?? '') ?></td>
                <td>¥<?= crm_money($it['unit_price_cents']) ?></td>
                <td><?= rtrim(rtrim(number_format((float) $it['qty'], 2), '0'), '.') ?></td>
                <td style="font-weight:600">¥<?= crm_money($it['amount_cents']) ?></td>
                <?php if (in_array('booking.edit', $perms, true) && !$done): ?>
                <td>
                    <form method="post" action="/booking/change-amount/<?= (int) $it['id'] ?>" style="display:flex;gap:4px">
                        <input type="text" name="amount" value="<?= crm_yuan($it['amount_cents']) ?>" style="width:80px" title="新的小计金额">
                        <input type="text" name="reason" placeholder="原因" style="width:90px" required>
                        <button class="btn btn-sm btn-outline" type="submit">改</button>
                    </form>
                </td>
                <td>
                    <form method="post" action="/booking/remove-item/<?= (int) $it['id'] ?>" style="display:inline"
                          onsubmit="return confirm('删除该行？产品会自动回库')">
                        <button class="btn btn-sm btn-danger" type="submit">删除</button>
                    </form>
                </td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
        <tr>
            <td colspan="5" style="text-align:right;font-weight:600">合计</td>
            <td colspan="3" style="font-weight:700;font-size:16px">¥<?= crm_money($item['total_amount_cents']) ?></td>
        </tr>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<?php if (in_array('booking.edit', $perms, true) && !$done && $item['status'] !== 'canceled' && $item['status'] !== 'refunded'): ?>
<div class="card">
    <div class="card-head"><h3>加项目 / 加产品</h3></div>
    <div class="card-body">
        <div class="form-row" style="align-items:flex-end">
            <form method="post" action="/booking/add-service/<?= (int) $item['id'] ?>" style="display:contents">
                <div class="field" style="max-width:220px">
                    <label>服务项目</label>
                    <select name="service_item_id">
                        <?php foreach ($services as $sv): ?>
                            <option value="<?= (int) $sv['id'] ?>"><?= crm_escape($sv['name']) ?> ¥<?= crm_money($sv['price_cents']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field" style="max-width:150px">
                    <label>经手员工</label>
                    <select name="staff_id">
                        <option value="">用主服务员工</option>
                        <?php foreach ($staffs as $s): ?>
                            <option value="<?= (int) $s['id'] ?>"><?= crm_escape($s['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field" style="max-width:90px">
                    <label>数量</label>
                    <input type="text" name="qty" value="1">
                </div>
                <div class="field" style="max-width:90px"><button class="btn" type="submit">添加服务</button></div>
            </form>
        </div>
        <div class="form-row" style="align-items:flex-end;margin-top:8px">
            <form method="post" action="/booking/add-product/<?= (int) $item['id'] ?>" style="display:contents">
                <div class="field" style="max-width:220px">
                    <label>产品（加入即出库）</label>
                    <select name="product_id">
                        <?php foreach ($products as $p): ?>
                            <option value="<?= (int) $p['id'] ?>">
                                <?= crm_escape($p['name']) ?> ¥<?= crm_money($p['price_cents']) ?> 库存<?= rtrim(rtrim(number_format((float) $p['stock_qty'], 2), '0'), '.') ?>
                            </option>
                        <?php endforeach; ?>
                        <?php if (empty($products)): ?><option value="">（无可用产品）</option><?php endif; ?>
                    </select>
                </div>
                <div class="field" style="max-width:150px">
                    <label>经手员工</label>
                    <select name="staff_id">
                        <option value="">用主服务员工</option>
                        <?php foreach ($staffs as $s): ?>
                            <option value="<?= (int) $s['id'] ?>"><?= crm_escape($s['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field" style="max-width:90px">
                    <label>数量</label>
                    <input type="text" name="qty" value="1">
                </div>
                <div class="field" style="max-width:90px"><button class="btn btn-outline" type="submit">添加产品</button></div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if ($done): ?>
<div class="card">
    <div class="card-head"><h3>收款方式</h3></div>
    <div class="card-body">
        <div class="form-row">
            <div class="field"><label>储值支付</label><div>¥<?= crm_money($item['paid_balance_cents']) ?></div></div>
            <div class="field"><label>现金</label><div>¥<?= crm_money($item['paid_cash_cents']) ?></div></div>
            <div class="field"><label>其他（微信/支付宝等）</label><div>¥<?= crm_money($item['paid_other_cents']) ?></div></div>
            <div class="field"><label>备注</label><div><?= crm_escape($item['pay_note']) ?></div></div>
        </div>
    </div>
</div>
<?php elseif (in_array('booking.edit', $perms, true) && $item['status'] !== 'canceled'): ?>
<div class="card">
    <div class="card-head"><h3>结账</h3></div>
    <div class="card-body">
        <form method="post" action="/booking/checkout/<?= (int) $item['id'] ?>" onsubmit="return confirm('确认结账？结账后不能再改明细')">
            <div class="form-row">
                <div class="field" style="max-width:170px">
                    <label>储值支付（可用 ¥<?= crm_money($item['balance_cents']) ?>）</label>
                    <input type="text" name="pay_balance" value="0" placeholder="0.00">
                </div>
                <div class="field" style="max-width:150px">
                    <label>现金</label>
                    <input type="text" name="pay_cash" value="0" placeholder="0.00">
                </div>
                <div class="field" style="max-width:170px">
                    <label>其他支付</label>
                    <input type="text" name="pay_other" value="0" placeholder="0.00">
                </div>
                <div class="field" style="max-width:220px">
                    <label>收款备注</label>
                    <input type="text" name="pay_note" placeholder="如：微信收款码">
                </div>
                <div class="field" style="max-width:110px">
                    <button class="btn btn-success" type="submit">结账</button>
                </div>
            </div>
            <div class="hint">三项之和必须等于应收 ¥<?= crm_money($item['total_amount_cents']) ?>，储值余额不足会拦截</div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php if (!empty($commissions)): ?>
<div class="card">
    <div class="card-head"><h3>本单提成</h3></div>
    <table class="grid">
        <thead><tr><th>员工</th><th>基数</th><th>比例</th><th>提成金额</th><th>规则快照</th><th>状态</th></tr></thead>
        <tbody>
        <?php foreach ($commissions as $cm):
            $snap = json_decode((string) $cm['rule_snapshot'], true) ?: [];
        ?>
            <tr>
                <td><?= crm_escape($cm['staff_name']) ?></td>
                <td>¥<?= crm_money(abs($cm['base_amount_cents'])) ?></td>
                <td><?= number_format((float) $cm['rate'] * 100, 2) ?>%</td>                <td style="font-weight:600;color:<?= (int) $cm['amount_cents'] < 0 ? 'var(--success)' : 'var(--danger)' ?>">
                    <?= (int) $cm['amount_cents'] < 0 ? '-' : '' ?>¥<?= crm_money(abs($cm['amount_cents'])) ?>
                </td>
                <td style="color:var(--muted);font-size:12px">
                    规则#<?= (int) ($snap['id'] ?? 0) ?> scope=<?= crm_escape($snap['scope'] ?? '') ?>
                    <?= $snap['category'] ? ' · ' . crm_escape($snap['category']) : '' ?>
                </td>
                <td>
                    <span class="badge <?= $cm['is_reversal'] ? 'badge-red' : 'badge-gray' ?>">
                        <?= $cm['is_reversal'] ? '已冲回' : '待结算' ?>
                    </span>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<?php if (!empty($logs)): ?>
<div class="card">
    <div class="card-head"><h3>金额修改日志</h3></div>
    <table class="grid">
        <thead><tr><th>时间</th><th>操作人</th><th>原值</th><th>新值</th><th>原因</th></tr></thead>
        <tbody>
        <?php foreach ($logs as $l): ?>
            <tr>
                <td><?= crm_escape($l['created_at']) ?></td>
                <td><?= crm_escape($l['operator_name'] ?? '系统') ?></td>
                <td>¥<?= crm_money($l['old_value']) ?></td>
                <td>¥<?= crm_money($l['new_value']) ?></td>
                <td><?= crm_escape($l['reason']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<?php if (!$done && in_array('booking.edit', $perms, true) && $item['status'] !== 'canceled'): ?>
<div class="card">
    <div class="card-body">
        <form method="post" action="/booking/cancel/<?= (int) $item['id'] ?>" style="display:flex;gap:8px;align-items:flex-end"
              onsubmit="return confirm('确认取消该服务单？产品会自动回库')">
            <div class="field" style="max-width:260px">
                <label>取消原因</label>
                <input type="text" name="reason" placeholder="必填，如：客户临时有事" required>
            </div>
            <button class="btn btn-danger" type="submit">取消服务单</button>
        </form>
    </div>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../layout/footer.php'; ?>
