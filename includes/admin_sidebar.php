<?php
$activePage = current_page();
$account = user() ?? [];
$nameParts = preg_split('/\s+/u', trim((string) ($account['name'] ?? 'FoodGuard Admin')), -1, PREG_SPLIT_NO_EMPTY) ?: ['F'];
$initials = strtoupper(mb_substr($nameParts[0], 0, 1) . (count($nameParts) > 1 ? mb_substr($nameParts[count($nameParts) - 1], 0, 1) : ''));
?>
<aside class="sidebar admin-sidebar" id="app-sidebar">
    <a class="brand sidebar-brand" href="index.php?page=home"><span class="brand-mark">F</span>FoodGuard <span class="admin-label">ADMIN</span></a>
    <section class="sidebar-profile" aria-label="Administrator account"><span class="sidebar-avatar" aria-hidden="true"><?= h($initials) ?></span><div><strong><?= h($account['name'] ?? '') ?></strong><span>@<?= h($account['username'] ?? '') ?></span><small><?= h($account['user_category'] ?? 'Administrator') ?></small></div></section>
    <div class="sidebar-section">ADMINISTRATION</div>
    <nav class="sidebar-nav" aria-label="Admin navigation">
        <a class="<?= $activePage === 'admin' ? 'active' : '' ?>" href="index.php?page=admin"><span>⌂</span>Overview</a>
        <a class="<?= $activePage === 'admin-users' ? 'active' : '' ?>" href="index.php?page=admin-users"><span>♙</span>User Management</a>
        <a class="<?= $activePage === 'admin-library' ? 'active' : '' ?>" href="index.php?page=admin-library"><span>▤</span>Food Library</a>
        <a class="<?= $activePage === 'admin-posts' ? 'active' : '' ?>" href="index.php?page=admin-posts"><span>♧</span>Community Moderation</a>
        <a class="<?= $activePage === 'admin-alerts' ? 'active' : '' ?>" href="index.php?page=admin-alerts"><span>♢</span>Alerts Management</a>
        <a class="<?= $activePage === 'admin-reports' ? 'active' : '' ?>" href="index.php?page=admin-reports"><span>▥</span>Reports</a>
        <a class="<?= $activePage === 'admin-security' ? 'active' : '' ?>" href="index.php?page=admin-security"><span>⚿</span>Security Monitoring</a>
        <a class="<?= $activePage === 'admin-settings' ? 'active' : '' ?>" href="index.php?page=admin-settings"><span>⚙</span>Settings</a>
    </nav>
    <a class="sidebar-account-link" href="index.php?page=home">User home <span aria-hidden="true">›</span></a>
    <form class="sidebar-logout-form" method="post" action="index.php?page=logout"><?= csrf_field() ?><button class="sidebar-logout" type="submit" name="logout" value="1"><span aria-hidden="true">↪</span>Sign out</button></form>
</aside>
<div class="sidebar-scrim"></div>
