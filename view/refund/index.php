<?php include __DIR__ . '/../layout/header.php'; ?>
<div class="card">
    <div class="card-head">
        <h3>储值余额退现</h3>
        <span class="badge badge-red">仅总管理权限</span>
    </div>
    <div class="card-body">
        <form method="post" action="/refund/balance">
            <div class="form-row" style="align-items:flex-end">
                <div class="field" style="max-width:250px">
                    <label>客户（只有余额 &gt; 0 的才列出）</label>
                    <select name="customer_id" required>
                        <option value="">请选择</option>
                        <?php foreach ($customers as $c): ?>
                            <option value="<?= (int) $c['id'] ?>">
                                <?= crm_escape($c['name']) ?> · 余额 ¥<?= crm_money($c['balance_cents']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field" style="max-width:130px">
                    <label>退款金额（元）</label>
                    <input type="text" name="amount" required placeholder="0.00">
                </div>
                <div class="field" style="max-width:250px">
                    <label>退款原因</label>
                    <input type="text" name="reason" required placeholder="必填">
                </div>
                <div class="field" style="max-width:90px">
                    <button class="btn btn-danger" type="submit" onclick="return confirm('确认退款？')">退款</button>
                </div>
            </div>
            <div class="hint">会从该客户储值余额扣减并生成 refund 负向流水，余额不足会被拦截</div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-head"><h3>已结账服务单（可整单退款）</h3></div>
    <?php if (empty($done)): ?>
        <div class="empty">没有已结账的服务单</div>
    <?php else: ?>
    <table class="grid">
        <thead>
            <tr><th>单号</th><th>时间</th><th>客户</th><th>金额</th>
                <th>储值/现金/其他</th><th>退款去向</th><th>操作</th></tr>
        </thead>
        <tbody>
        <?php foreach ($done as $b): ?>
            <tr>
                <td><a href="/booking/show/<?= (int) $b['id'] ?>">#<?= (int) $b['id'] ?></a></td>
                <td><?= crm_escape($b['start_at']) ?></td>
                <td><?= crm_escape($b['customer_name']) ?></td>
                <td style="font-weight:600">¥<?= crm_money($b['total_amount_cents']) ?></td>
                <td>¥<?= crm_money($b['paid_balance_cents']) ?> / ¥<?= crm_money($b['paid_cash_cents']) ?> / ¥<?= crm_money($b['paid_other_cents']) ?></td>
                <td>
                    <form method="post" action="/refund/booking/<?= (int) $b['id'] ?>" style="display:flex;gap:4px;align-items:flex-end">
                        <select name="refund_method" style="width:130px">
                            <option value="balance">全额退回储值</option>
                            <option value="original">原路退回</option>
                        </select>
                        <input type="text" name="reason" placeholder="退款原因" style="width:130px" required>
                        <button class="btn btn-sm btn-danger" type="submit"
                                onclick="return confirm('确认整单退款？提成会冲回、产品会回库')">退款</button>
                    </form>
                </td>
                <td></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <div class="card-body" style="color:var(--muted);font-size:13px">
        「全额退回储值」= 整单金额退回会员余额；「原路退回」= 只退当初储值支付的部分，现金/其他由门店线下退给客人。
    </div>
    <?php endif; ?>
</div>

<div class="card">
    <div class="card-head"><h3>退款流水</h3></div>
    <?php if (empty($list)): ?>
        <div class="empty">暂无退款记录</div>
    <?php else: ?>
    <table class="grid">
        <thead><tr><th>时间</th><th>客户</th><th>退款金额</th><th>退款后余额</th><th>来源</th><th>经办</th><th>备注</th></tr></thead>
        <tbody>
        <?php foreach ($list as $r): ?>
            <tr>
                <td><?= crm_escape($r['created_at']) ?></td>
                <td><a href="/customer/show/<?= (int) $r['customer_id'] ?>"><?= crm_escape($r['customer_name']) ?></a></td>
                <td style="color:var(--success);font-weight:600">-¥<?= crm_money(abs($r['amount_cents'])) ?></td>
                <td>¥<?= crm_money($r['balance_after_cents']) ?></td>
                <td><?= crm_escape($r['source_type']) ?><?= $r['source_id'] !== '' ? ' #' . crm_escape($r['source_id']) : '' ?></td>
                <td><?= crm_escape($r['operator_name'] ?? '系统') ?></td>
                <td><?= crm_escape($r['note']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>
