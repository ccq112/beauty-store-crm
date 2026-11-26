<?php
/** @var string|null $error @var string|null $username */
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>登录 · 门店管理系统</title>
    <link rel="stylesheet" href="/assets/app.css">
    <script src="/assets/theme.js"></script>
</head>
<body>
<button class="theme-toggle theme-toggle-float" type="button" title="换主题颜色" aria-label="换主题颜色">🎨</button>
<div class="login-page">
    <div class="login-card">
        <h2>门店管理系统</h2>
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger"><?= crm_escape($error) ?></div>
        <?php endif; ?>
        <form method="post" action="/login">
            <div class="field">
                <label>用户名</label>
                <input type="text" name="username" value="<?= crm_escape($username ?? '') ?>" autofocus>
            </div>
            <div class="field">
                <label>密码</label>
                <input type="password" name="password">
            </div>
            <button type="submit" class="btn" style="width:100%">登 录</button>
        </form>
        <?php if (!empty($demo) && !empty($demo['enabled'])): ?>
            <div class="login-demo">
                <div class="demo-title"><?= crm_escape($demo['label'] ?? '测试账号') ?></div>
                <div class="demo-row"><span class="demo-key">账号</span><code><?= crm_escape($demo['username']) ?></code></div>
                <div class="demo-row"><span class="demo-key">密码</span><code><?= crm_escape($demo['password']) ?></code></div>
                <button type="button" class="demo-fill" id="demoFill">一键填入并登录</button>
                <div class="demo-tip">此账号为管理员权限，请勿修改密码或删除数据</div>
            </div>
            <script>
            (function () {
                var btn = document.getElementById('demoFill');
                if (!btn) return;
                btn.addEventListener('click', function () {
                    var f = document.querySelector('.login-card form');
                    f.elements['username'].value = <?= json_encode($demo['username'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
                    f.elements['password'].value = <?= json_encode($demo['password'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
                    f.submit();
                });
            })();
            </script>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
