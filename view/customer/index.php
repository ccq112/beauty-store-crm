<?php include __DIR__ . '/../layout/header.php'; ?>

<div class="stats">
    <div class="stat"><div class="label">客户总数</div><div class="value"><?= (int) ($stat['cnt'] ?? 0) ?></div></div>
    <div class="stat"><div class="label">储值余额合计</div><div class="value">¥<?= crm_money($stat['total_balance'] ?? 0) ?></div></div>
    <div class="stat"><div class="label">当前筛选结果</div><div class="value"><?= count($list) ?></div></div>
</div>

<div class="card">
    <div class="card-head">
        <h3>客户列表</h3>
        <?php if (in_array('customer.create', $perms, true) || in_array('customer.edit', $perms, true)): ?>
            <a class="btn" href="/customer/create">+ 新增客户</a>
        <?php endif; ?>
    </div>
    <div class="card-body" style="border-bottom:1px solid var(--border)">
        <form method="get" class="form-row" style="align-items:flex-end">
            <div class="field" style="max-width:180px">
                <label>姓名 / 手机</label>
                <input type="text" name="kw" value="<?= crm_escape($kw) ?>" placeholder="搜索">
            </div>
            <div class="field" style="max-width:150px">
                <label>来源</label>
                <select name="source">
                    <option value="">全部</option>
                    <?php foreach ($sources as $s): ?>
                        <option value="<?= crm_escape($s) ?>" <?= $source === $s ? 'selected' : '' ?>><?= crm_escape($s) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field" style="max-width:150px">
                <label>标签</label>
                <select name="tag">
                    <option value="">全部</option>
                    <?php foreach ($tags as $t): ?>
                        <option value="<?= crm_escape($t) ?>" <?= $tag === $t ? 'selected' : '' ?>><?= crm_escape($t) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field" style="max-width:170px">
                <label>指定员工</label>
                <select name="staff_id">
                    <option value="">全部</option>
                    <?php foreach ($staffs as $st): ?>
                        <option value="<?= (int) $st['id'] ?>" <?= $staffId === (int) $st['id'] ? 'selected' : '' ?>><?= crm_escape($st['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field" style="max-width:100px">
                <button class="btn" type="submit">筛选</button>
            </div>
            <div class="field" style="max-width:100px">
                <a class="btn btn-outline" href="/customer">重置</a>
            </div>
        </form>
    </div>
    <?php if (empty($list)): ?>
        <div class="empty">暂无客户，点右上角「新增客户」开始</div>
    <?php else: ?>
    <table class="grid">
        <thead>
            <tr>
                <th>ID</th><th>姓名</th><th>手机</th><th>性别</th><th>生日</th>
                <th>归属顾问</th><th>指定美容师</th><th>标签</th><th>余额</th><th>最近到店</th><th>操作</th>
            </tr>
        </thead>
        <tbody>
        <?php
        $genderMap = ['female' => '女', 'male' => '男'];
        foreach ($list as $it):
            $tagsArr = array_filter(explode(',', (string) $it['tags']));
        ?>
            <tr>
                <td><?= (int) $it['id'] ?></td>
                <td><a href="/customer/show/<?= (int) $it['id'] ?>"><?= crm_escape($it['name']) ?></a></td>
                <td><?= crm_escape($it['phone']) ?></td>
                <td><?= crm_escape($genderMap[$it['gender']] ?? '') ?></td>
                <td><?= crm_escape($it['birthday']) ?></td>
                <td><?= crm_escape($it['advisor_staff_name'] ?? '') ?></td>
                <td><?= crm_escape($it['preferred_staff_name'] ?? '') ?></td>
                <td>
                    <?php foreach ($tagsArr as $t): ?><span class="badge badge-gray"><?= crm_escape($t) ?></span> <?php endforeach; ?>
                </td>
                <td>¥<?= crm_money($it['balance_cents']) ?></td>
                <td><?= crm_escape($it['last_visit_at'] ?? '') ?></td>
                <td>
                    <a class="btn btn-sm btn-outline" href="/customer/show/<?= (int) $it['id'] ?>">详情</a>
                    <?php if (in_array('customer.edit', $perms, true)): ?>
                        <a class="btn btn-sm btn-outline" href="/customer/edit/<?= (int) $it['id'] ?>">编辑</a>
                        <form method="post" action="/customer/delete/<?= (int) $it['id'] ?>" style="display:inline"
                              onsubmit="return confirm('确认删除客户「<?= crm_escape($it['name']) ?>」？删除后不可恢复')">
                            <button class="btn btn-sm btn-danger" type="submit">删除</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>
