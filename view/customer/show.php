<?php include __DIR__ . '/../layout/header.php'; ?>
<?php
$genderMap = ['female' => '女', 'male' => '男'];
$typeMap = [
    'recharge' => ['充值', 'badge-green'],
    'gift'     => ['赠送', 'badge-green'],
    'consume'  => ['消费', 'badge-yellow'],
    'refund'   => ['退款', 'badge-red'],
    'adjust'   => ['调整', 'badge-gray'],
];
$statusMap = [
    'booked'    => ['已预约', 'badge-yellow'],
    'arrived'   => ['已到店', 'badge-gray'],
    'serving'   => ['服务中', 'badge-yellow'],
    'done'      => ['已完成', 'badge-green'],
    'canceled'  => ['已取消', 'badge-gray'],
    'refunded'  => ['已退款', 'badge-red'],
];
$tagArr = array_filter(explode(',', (string) $item['tags']));
?>
<div class="stats">
    <div class="stat"><div class="label">储值余额</div><div class="value">¥<?= crm_money($item['balance_cents']) ?></div></div>
    <div class="stat"><div class="label">累计消费</div><div class="value">¥<?= crm_money($consume) ?></div></div>
    <div class="stat"><div class="label">到店次数</div><div class="value"><?= (int) $visitCnt ?></div></div>
</div>

<div class="card">
    <div class="card-head">
        <h3>基本资料</h3>
        <div>
            <?php if (in_array('customer.edit', $perms, true)): ?>
                <a class="btn btn-sm btn-outline" href="/customer/edit/<?= (int) $item['id'] ?>">编辑</a>
            <?php endif; ?>
            <?php if (in_array('recharge.edit', $perms, true)): ?>
                <a class="btn btn-sm btn-success" href="/recharge?customer_id=<?= (int) $item['id'] ?>">充值</a>
            <?php endif; ?>
            <?php if (in_array('booking.edit', $perms, true)): ?>
                <a class="btn btn-sm" href="/booking/create?customer_id=<?= (int) $item['id'] ?>">开单</a>
            <?php endif; ?>
        </div>
    </div>
    <div class="card-body">
        <table class="grid" style="width:auto;min-width:520px">
            <tbody>
                <tr><th style="width:110px">姓名</th><td><?= crm_escape($item['name']) ?></td></tr>
                <tr><th>手机</th><td><?= crm_escape($item['phone']) ?></td></tr>
                <tr><th>性别</th><td><?= crm_escape($genderMap[$item['gender']] ?? '未填') ?></td></tr>
                <tr><th>生日</th><td><?= crm_escape($item['birthday']) ?></td></tr>
                <tr><th>来源</th><td><?= crm_escape($item['source']) ?></td></tr>
                <tr><th>指定美容师</th><td><?= crm_escape($staffName ?: '未指定') ?></td></tr>
                <tr><th>归属顾问</th><td><?= crm_escape($advisorName ?: '未指定') ?></td></tr>
                <tr><th>标签</th><td><?php foreach ($tagArr as $t): ?><span class="badge badge-gray"><?= crm_escape($t) ?></span> <?php endforeach; ?></td></tr>
                <tr><th>建档时间</th><td><?= crm_escape($item['created_at']) ?></td></tr>
                <tr><th>最近到店</th><td><?= crm_escape($item['last_visit_at'] ?? '未到店') ?></td></tr>
                <tr><th>备注</th><td><?= nl2br(crm_escape($item['note'])) ?></td></tr>
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <div class="card-head"><h3>历史服务单</h3></div>
    <?php if (empty($bookings)): ?>
        <div class="empty">暂无服务记录</div>
    <?php else: ?>
    <table class="grid">
        <thead>
            <tr><th>时间</th><th>状态</th><th>房间</th><th>主服务员工</th><th>项目 / 产品</th><th>金额</th><th>操作</th></tr>
        </thead>
        <tbody>
        <?php foreach ($bookings as $b):
            $st = $statusMap[$b['status']] ?? [$b['status'], 'badge-gray'];
        ?>
            <tr>
                <td><?= crm_escape($b['start_at']) ?></td>
                <td><span class="badge <?= $st[1] ?>"><?= $st[0] ?></span></td>
                <td><?= crm_escape($b['room_name'] ?? '') ?></td>
                <td><?= crm_escape($b['staff_name'] ?? '') ?></td>
                <td>
                    <?php foreach ($b['items'] as $bi): ?>
                        <div><?= crm_escape($bi['item_name']) ?>
                            <span style="color:var(--muted)">×<?= rtrim(rtrim(number_format((float) $bi['qty'], 2), '0'), '.') ?> ¥<?= crm_money($bi['amount_cents']) ?></span>
                        </div>
                    <?php endforeach; ?>
                </td>
                <td>¥<?= crm_money($b['total_amount_cents']) ?></td>
                <td>
                    <?php if (in_array('booking.view', $perms, true)): ?>
                        <a class="btn btn-sm btn-outline" href="/booking/show/<?= (int) $b['id'] ?>">查看</a>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<div class="card">
    <div class="card-head"><h3>金额明细（储值流水）</h3></div>
    <?php if (empty($wallet)): ?>
        <div class="empty">暂无金额流水</div>
    <?php else: ?>
    <table class="grid">
        <thead>
            <tr><th>时间</th><th>类型</th><th>变动金额</th><th>变动后余额</th><th>来源</th><th>备注</th></tr>
        </thead>
        <tbody>
        <?php foreach ($wallet as $w):
            $t = $typeMap[$w['type']] ?? [$w['type'], 'badge-gray'];
            $amt = (int) $w['amount_cents'];
        ?>
            <tr>
                <td><?= crm_escape($w['created_at']) ?></td>
                <td><span class="badge <?= $t[1] ?>"><?= $t[0] ?></span></td>
                <td style="color:<?= $amt >= 0 ? 'var(--danger)' : 'var(--success)' ?>;font-weight:600">
                    <?= $amt >= 0 ? '+' : '-' ?>¥<?= crm_money(abs($amt)) ?>
                </td>
                <td>¥<?= crm_money($w['balance_after_cents']) ?></td>
                <td><?= crm_escape($w['source_type']) ?><?= $w['source_id'] !== '' ? ' #' . crm_escape($w['source_id']) : '' ?></td>
                <td><?= crm_escape($w['note']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<div style="margin:16px 0">
    <a class="btn btn-outline" href="/customer">返回客户列表</a>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>
