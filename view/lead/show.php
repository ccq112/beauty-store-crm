<?php include __DIR__ . '/../layout/header.php'; ?>
<?php
$canEdit = in_array('lead.edit', $perms, true);
$st = $statusMap[$item['status']] ?? [$item['status'], 'badge-gray'];
$it = $intentMap[$item['intent_level']] ?? ['', 'badge-gray'];
?>
<div class="card">
    <div class="card-head">
        <h3><?= crm_escape($item['name']) ?> <?= crm_escape($item['phone']) ?></h3>
        <div>
            <span class="badge <?= $st[1] ?>"><?= $st[0] ?></span>
            <?php if ($it[0]): ?><span class="badge <?= $it[1] ?>">意向<?= $it[0] ?></span><?php endif; ?>
        </div>
    </div>
    <div class="card-body">
        <div class="form-row">
            <div class="field"><label>来源</label><div><?= crm_escape($item['source']) ?></div></div>
            <div class="field"><label>归属员工</label><div><?= crm_escape($ownerName ?? '未分配') ?></div></div>
            <div class="field"><label>建档时间</label><div><?= crm_escape($item['created_at']) ?></div></div>
            <div class="field"><label>关联客户</label>
                <div>
                    <?php if ((int) $item['customer_id'] > 0): ?>
                        <a href="/customer/show/<?= (int) $item['customer_id'] ?>">已转化 → 客户 #<?= (int) $item['customer_id'] ?></a>
                    <?php else: ?>未转化<?php endif; ?>
                </div>
            </div>
        </div>
        <div class="field"><label>备注</label><div><?= nl2br(crm_escape($item['note'])) ?></div></div>
        <?php if ($canEdit && (int) $item['customer_id'] === 0): ?>
        <div style="margin-top:10px;display:flex;gap:8px">
            <form method="post" action="/lead/convert/<?= (int) $item['id'] ?>" onsubmit="return confirm('转为正式客户？')">
                <button class="btn btn-success" type="submit">转为客户</button>
            </form>
            <form method="post" action="/lead/lose/<?= (int) $item['id'] ?>" style="display:flex;gap:4px"
                  onsubmit="return confirm('标记为流失？')">
                <input type="text" name="reason" placeholder="流失原因" style="width:150px">
                <button class="btn btn-danger" type="submit">标记流失</button>
            </form>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php if ($canEdit): ?>
<div class="card">
    <div class="card-head"><h3>记录跟进</h3></div>
    <div class="card-body">
        <form method="post" action="/lead/add-follow/<?= (int) $item['id'] ?>">
            <div class="form-row">
                <div class="field" style="flex:2">
                    <label>跟进内容 <span style="color:var(--danger)">*</span></label>
                    <input type="text" name="content" required placeholder="聊了什么、客户态度">
                </div>
                <div class="field" style="max-width:150px">
                    <label>跟进结果</label>
                    <input type="text" name="result" placeholder="如：待考虑">
                </div>
                <div class="field" style="max-width:200px">
                    <label>下次跟进时间</label>
                    <input type="datetime-local" name="next_follow_at">
                </div>
                <div class="field" style="max-width:160px">
                    <label>跟进人</label>
                    <select name="staff_id">
                        <option value="">我自己</option>
                        <?php foreach ($staffs as $s): ?>
                            <option value="<?= (int) $s['id'] ?>"><?= crm_escape($s['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field" style="max-width:90px"><button class="btn btn-success" type="submit">记录</button></div>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-head"><h3>跟进历史</h3></div>
    <?php if (empty($follows)): ?>
        <div class="empty">还没有跟进记录</div>
    <?php else: ?>
    <table class="grid">
        <thead><tr><th>时间</th><th>跟进人</th><th>内容</th><th>结果</th><th>下次跟进</th></tr></thead>
        <tbody>
        <?php foreach ($follows as $f):
            $overdue = $f['next_follow_at'] && $f['next_follow_at'] <= date('Y-m-d H:i:s');
        ?>
            <tr>
                <td><?= crm_escape($f['created_at']) ?></td>
                <td><?= crm_escape($f['staff_name'] ?? '') ?></td>
                <td><?= nl2br(crm_escape($f['content'])) ?></td>
                <td><?= crm_escape($f['result']) ?></td>
                <td>
                    <?php if ($f['next_follow_at']): ?>
                        <span style="color:<?= $overdue ? 'var(--danger)' : 'var(--muted)' ?>;font-weight:<?= $overdue ? '600' : '400' ?>">
                            <?= crm_escape($f['next_follow_at']) ?><?= $overdue ? '（已到期）' : '' ?>
                        </span>
                    <?php else: ?>—<?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>
<div style="margin:16px 0"><a class="btn btn-outline" href="/lead">返回线索列表</a></div>

<?php include __DIR__ . '/../layout/footer.php'; ?>
