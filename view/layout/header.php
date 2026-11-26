<?php
/** @var string $pageTitle @var array $user @var array $nav @var array $flash */
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= crm_escape($pageTitle ?? '') ?> · 门店管理系统</title>
    <link rel="stylesheet" href="/assets/app.css">
    <script src="/assets/theme.js"></script>
</head>
<body>
<div class="nav-mask" id="navMask"></div>
<div class="wrap">
    <aside class="sidebar">
        <div class="brand">美容美发门店系统</div>
        <?php foreach ($nav as $group): ?>
            <div class="nav-group"><?= crm_escape($group['group']) ?></div>
            <?php foreach ($group['items'] as $navItem):
                $navUrl = $navItem['url'];
                $navActive = ($navUrl === $currentPath || ($navUrl !== '/' && str_starts_with($currentPath, $navUrl)));
            ?>
                <a class="nav-item <?= $navActive ? 'active' : '' ?>" href="<?= crm_escape($navUrl) ?>">
                    <?= crm_escape($navItem['name']) ?>
                </a>
            <?php endforeach; ?>
        <?php endforeach; ?>
    </aside>

    <main class="main">
        <div class="topbar">
            <div class="topbar-left">
                <button class="nav-toggle" id="navToggle" type="button" aria-label="打开菜单">☰</button>
                <span class="title"><?= crm_escape($pageTitle ?? '工作台') ?></span>
            </div>
            <div class="topbar-right">
                <button class="theme-toggle" type="button" title="换主题颜色" aria-label="换主题颜色">🎨</button>
                <span class="who">
                    <?= crm_escape($user['name'] ?? '') ?>
                    （<?= crm_escape($user['role'] ?? '') ?>）
                    <a href="/logout" style="margin-left:10px">退出</a>
                </span>
            </div>
        </div>
        <div class="content">
            <?php if (!empty($flash)): ?>
                <div class="alert alert-<?= ($flash['type'] ?? 'success') === 'danger' ? 'danger' : 'success' ?>">
                    <?= crm_escape($flash['msg']) ?>
                </div>
            <?php endif; ?>
