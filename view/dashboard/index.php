<?php
include __DIR__ . '/../layout/header.php';
?>
<div class="stats">
    <?php if (isset($stats['today_sales'])): ?>
    <div class="stat"><div class="label">今日营业额</div><div class="value">¥<?= crm_money($stats['today_sales']) ?></div></div>
    <?php endif; ?>
    <?php if (isset($stats['customers'])): ?>
    <div class="stat"><div class="label">客户总数</div><div class="value"><?= (int) $stats['customers'] ?></div></div>
    <?php endif; ?>
    <?php if (isset($stats['pending'])): ?>
    <div class="stat"><div class="label">未完结服务单</div><div class="value"><?= (int) $stats['pending'] ?></div></div>
    <?php endif; ?>
    <?php if (isset($stats['staff'])): ?>
    <div class="stat"><div class="label">在职员工</div><div class="value"><?= (int) $stats['staff'] ?></div></div>
    <?php endif; ?>
    <?php if (isset($stats['rooms'])): ?>
    <div class="stat"><div class="label">可用房间</div><div class="value"><?= (int) $stats['rooms'] ?></div></div>
    <?php endif; ?>
    <?php if (isset($stats['products'])): ?>
    <div class="stat"><div class="label">在售产品</div><div class="value"><?= (int) $stats['products'] ?></div></div>
    <?php endif; ?>
    <?php if (isset($stats['bookings'])): ?>
    <div class="stat"><div class="label">今日服务单</div><div class="value"><?= (int) $stats['bookings'] ?></div></div>
    <?php endif; ?>
    <?php if (isset($stats['balance'])): ?>
    <div class="stat"><div class="label">会员储值余额</div><div class="value">¥<?= crm_money($stats['balance']) ?></div></div>
    <?php endif; ?>
</div>

<?php if (!empty($followTodos)): ?>
<div class="card">
    <div class="card-head">
        <h3>待跟进线索</h3>
        <span class="badge badge-red"><?= count($followTodos) ?> 条已到期</span>
    </div>
    <div class="card-body">
        <?php foreach ($followTodos as $f): ?>
            <div style="display:flex;gap:10px;align-items:center;padding:6px 0;border-bottom:1px dashed var(--border)">
                <a href="/lead/show/<?= (int) $f['lead_id'] ?>" style="width:150px;font-weight:600">
                    <?= crm_escape($f['lead_name']) ?> <?= crm_escape($f['phone']) ?>
                </a>
                <span style="width:160px;color:var(--danger);font-size:13px">应跟进 <?= crm_escape($f['next_follow_at']) ?></span>
                <span style="flex:1;color:var(--muted)"><?= crm_escape(mb_substr((string) $f['content'], 0, 40)) ?></span>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<?php if (!empty($stockAlerts)): ?>
<div class="card">
    <div class="card-head">
        <h3>库存预警</h3>
        <a class="btn btn-sm btn-outline" href="/stock">看台账</a>
    </div>
    <div class="card-body">
        <?php foreach ($stockAlerts as $p): ?>
            <span class="badge badge-red" style="margin-right:8px">
                <?= crm_escape($p['name']) ?>　库存 <?= rtrim(rtrim(number_format((float) $p['stock_qty'], 2), '0'), '.') ?> / 预警 <?= rtrim(rtrim(number_format((float) $p['stock_alert_qty'], 2), '0'), '.') ?>
            </span>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-head">
        <h3>今日预约 / 到店</h3>
        <a class="btn btn-sm btn-outline" href="/booking">房态看板</a>
    </div>
    <?php if (empty($todayBookings)): ?>
        <div class="empty">今天还没有预约或服务单</div>
    <?php else: ?>
    <table class="grid">
        <thead>
        <tr><th>时间</th><th>客户</th><th>房间</th><th>员工</th><th>金额</th><th>状态</th><th>操作</th></tr>
        </thead>
        <tbody>
        <?php foreach ($todayBookings as $b):
            $st = \app\service\BookingService::STATUS_MAP[$b['status']] ?? [$b['status'], 'badge-gray'];
        ?>
            <tr>
                <td><?= crm_escape(substr((string) $b['start_at'], 11, 5)) ?></td>
                <td><?= crm_escape($b['customer_name'] ?? '') ?></td>
                <td><?= crm_escape($b['room_name'] ?? '') ?></td>
                <td><?= crm_escape($b['staff_name'] ?? '') ?></td>
                <td>¥<?= crm_money($b['total_amount_cents'] ?? 0) ?></td>
                <td><span class="badge <?= $st[1] ?>"><?= $st[0] ?></span></td>
                <td><a class="btn btn-sm btn-outline" href="/booking/show/<?= (int) $b['id'] ?>">处理</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<?php if (in_array('report.view', $perms, true)): ?>
<div style="margin-top:16px"><a class="btn" href="/report">经营报表</a></div>
<?php endif; ?>
<?php include __DIR__ . '/../layout/footer.php'; ?>
