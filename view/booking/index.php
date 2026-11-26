<?php include __DIR__ . '/../layout/header.php'; ?>
<?php
$slots = [];
for ($h = (int) $hourStart; $h < (int) $hourEnd; $h++) {
    $slots[] = $h;
}
$dateStartTs = strtotime($date . ' ' . sprintf('%02d:00:00', (int) $hourStart));
$dateEndTs   = strtotime($date . ' ' . sprintf('%02d:00:00', (int) $hourEnd));

/** 房间在某时段上的占用块：返回 [['booking'=>..,'span'=>n], ...] */
function crm_blocks(array $bookings, string $date, int $hourStart, int $hourEnd): array
{
    $blocks = [];
    for ($h = $hourStart; $h < $hourEnd; $h++) {
        $slotStart = strtotime($date . ' ' . sprintf('%02d:00:00', $h));
        $slotEnd   = $slotStart + 3600;
        $found     = null;
        foreach ($bookings as $b) {
            $bs = strtotime($b['start_at']);
            $be = strtotime($b['end_at']) ?: $bs;
            if ($bs < $slotEnd && $slotStart < $be) {
                $found = $b;
                break;
            }
        }
        $prev = end($blocks);
        if ($found && $prev && $prev['bid'] === (int) $found['id']) {
            $blocks[count($blocks) - 1]['span']++;
        } else {
            $blocks[] = [
                'bid'  => $found ? (int) $found['id'] : 0,
                'booking' => $found,
                'span' => 1,
            ];
        }
    }
    return $blocks;
}
?>
<div class="card">
    <div class="card-head">
        <h3>房态看板</h3>
        <?php if (in_array('booking.edit', $perms, true)): ?>
            <a class="btn" href="/booking/create">+ 新建服务单</a>
        <?php endif; ?>
    </div>
    <div class="card-body" style="border-bottom:1px solid var(--border)">
        <form method="get" class="form-row" style="align-items:flex-end">
            <div class="field" style="max-width:170px">
                <label>日期</label>
                <input type="date" name="date" value="<?= crm_escape($date) ?>">
            </div>
            <div class="field" style="max-width:110px">
                <button class="btn" type="submit">查看</button>
            </div>
            <div class="field" style="max-width:110px">
                <a class="btn btn-outline" href="/booking?date=<?= date('Y-m-d') ?>">今天</a>
            </div>
        </form>
    </div>
    <?php if (empty($rooms)): ?>
        <div class="empty">还没有房间，先去「房间管理」添加</div>
    <?php else: ?>
    <!-- 桌面版：房间 × 时段网格 -->
    <div class="board-desktop">
    <table class="grid" style="table-layout:fixed">
        <thead>
            <tr>
                <th style="width:130px">房间</th>
                <?php foreach ($slots as $h): ?>
                    <th style="width:6.6%;text-align:center;font-size:12px"><?= sprintf('%02d', $h) ?>:00</th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($rooms as $rm):
            $blocks = crm_blocks($byRoom[(int) $rm['id']] ?? [], $date, (int) $hourStart, (int) $hourEnd);
        ?>
            <tr>
                <td>
                    <div style="font-weight:600"><?= crm_escape($rm['name']) ?></div>
                    <div style="color:var(--muted);font-size:12px"><?= crm_escape($rm['type_name'] ?? '未分类') ?></div>
                </td>
                <?php foreach ($blocks as $blk):
                    $b = $blk['booking'];
                    if (!$b): ?>
                        <td colspan="<?= (int) $blk['span'] ?>" style="background:#f8f9fa"></td>
                    <?php else:
                        $st = $statusMap[$b['status']] ?? [$b['status'], 'badge-gray'];
                    ?>
                        <td colspan="<?= (int) $blk['span'] ?>" style="background:#f0f6ff;vertical-align:middle">
                            <a href="/booking/show/<?= (int) $b['id'] ?>" style="display:block">
                                <div style="font-weight:600;font-size:13px"><?= crm_escape($b['customer_name']) ?></div>
                                <div style="color:var(--muted);font-size:12px">
                                    <?= substr($b['start_at'], 11, 5) ?>–<?= substr($b['end_at'], 11, 5) ?>
                                    · <?= crm_escape($b['staff_name'] ?? '') ?>
                                </div>
                                <span class="badge <?= $st[1] ?>"><?= $st[0] ?></span>
                            </a>
                        </td>
                    <?php endif; ?>
                <?php endforeach; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>

    <!-- 移动版：房间卡片 + 当日预约竖排 -->
    <div class="board-mobile">
        <?php
        $busyCnt = 0;
        foreach ($rooms as $rm):
            $dayBookings = $byRoom[(int) $rm['id']] ?? [];
            $busyCnt += $dayBookings ? 1 : 0;
        endforeach;
        ?>
        <div class="board-summary">
            共 <?= count($rooms) ?> 间 · <?= $busyCnt ?> 间在用 · <?= count($rooms) - $busyCnt ?> 间空闲
        </div>
        <?php foreach ($rooms as $rm):
            $dayBookings = $byRoom[(int) $rm['id']] ?? [];
            usort($dayBookings, fn($a, $b) => strcmp($a['start_at'], $b['start_at']));
        ?>
            <div class="room-card">
                <div class="room-card-head">
                    <div>
                        <span class="room-name"><?= crm_escape($rm['name']) ?></span>
                        <span class="room-type"><?= crm_escape($rm['type_name'] ?? '未分类') ?></span>
                    </div>
                    <?php if (empty($dayBookings)): ?>
                        <span class="badge badge-green">空闲</span>
                    <?php else: ?>
                        <span class="badge badge-gray"><?= count($dayBookings) ?> 单</span>
                    <?php endif; ?>
                </div>
                <?php if (empty($dayBookings)): ?>
                    <div class="room-free">今日暂无预约</div>
                <?php else: foreach ($dayBookings as $b):
                    $st = $statusMap[$b['status']] ?? [$b['status'], 'badge-gray'];
                ?>
                    <a class="room-bk" href="/booking/show/<?= (int) $b['id'] ?>">
                        <span class="bk-time"><?= substr($b['start_at'], 11, 5) ?>–<?= substr($b['end_at'], 11, 5) ?></span>
                        <span class="bk-cust"><?= crm_escape($b['customer_name']) ?></span>
                        <span class="bk-staff"><?= crm_escape($b['staff_name'] ?? '') ?></span>
                        <span class="badge <?= $st[1] ?>"><?= $st[0] ?></span>
                    </a>
                <?php endforeach; endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<div class="card">
    <div class="card-head"><h3><?= crm_escape($date) ?> 服务单</h3></div>
    <?php if (empty($list)): ?>
        <div class="empty">当天没有服务单</div>
    <?php else: ?>
    <table class="grid">
        <thead>
            <tr><th>ID</th><th>时间</th><th>客户</th><th>房间</th><th>主服务员工</th><th>金额</th><th>状态</th><th>操作</th></tr>
        </thead>
        <tbody>
        <?php foreach ($list as $b):
            $st = $statusMap[$b['status']] ?? [$b['status'], 'badge-gray'];
        ?>
            <tr>
                <td>#<?= (int) $b['id'] ?></td>
                <td><?= substr($b['start_at'], 11, 5) ?>–<?= substr($b['end_at'], 11, 5) ?></td>
                <td><a href="/customer/show/<?= (int) $b['customer_id'] ?>"><?= crm_escape($b['customer_name']) ?></a></td>
                <td><?= crm_escape($b['room_name'] ?? '') ?></td>
                <td><?= crm_escape($b['staff_name'] ?? '') ?></td>
                <td>¥<?= crm_money($b['total_amount_cents']) ?></td>
                <td><span class="badge <?= $st[1] ?>"><?= $st[0] ?></span></td>
                <td><a class="btn btn-sm btn-outline" href="/booking/show/<?= (int) $b['id'] ?>">处理</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>
